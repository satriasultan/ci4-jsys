-- ============================================================================
-- PATCH ACCOUNTING POSTING (VERSI LENGKAP - SEMUA JOURNAL TYPE)
--
-- Perbaikan:
--   1. STKINX / STKOUT / ADJINX / ADJOUT / OPNSTR / OPENST:
--      - Fallback COA dari konfigurasi_umum + mbarang
--      - Mapping on-the-fly: D=persediaan, K=counter
--   2. QREJCT (QUALITY, INOUT, accounting=YES):
--      - Fallback COA dari mbarang.ppersediaan + konfigurasi
--   3. WORECV / WORETN / WOISSU / WORETR / WOADJX / SCRAPP / SCRREV /
--      WASTEX / REWORK / RWISSU / RWRECV / BYPROD / COPROD / BYRETN:
--      - COA dari mbarang.ppersediaan / pcogs / pproduksi / pwaste
--   4. SBISSU / SBRETN / SBRECV (SUBCONTRACT):
--      - COA dari mbarang.ppersediaan
--   5. COSTAD / COSTRV (COSTING):
--      - COA dari mbarang.pcogs / pppersediaan
--   6. TRFWHS / BINMOV / BRNTRF / DELIVR / DELRET / QHOLDX / QRELSX:
--      - accounting_effect = NO -> SKIP (stock only, handled TAHAP 06)
--   7. Hybrid multi-barang 1 DOCNO dengan JSA:
--      - JSA tidak masuk stkblc (stock_effect = NONE)
--      - JSA tetap masuk jurnal (accounting_effect = YES)
--
-- Catatan:
--   - Script aman dijalankan berulang.
--   - Tidak ada perubahan struktur tabel / trigger / data master.
-- ============================================================================

BEGIN;

CREATE OR REPLACE FUNCTION sc_trx.fn_post_accounting_transaction(p_uniqueid TEXT)
RETURNS VOID
LANGUAGE plpgsql
AS $function$
DECLARE
    v_trx       sc_trx.transaction_dt%ROWTYPE;
    v_jt        sc_mst.journal_type%ROWTYPE;

    v_map       RECORD;
    v_value     NUMERIC(18,6);
    v_amount    NUMERIC(18,4);
    v_coa       TEXT;
    v_tx_dc     CHAR(1);
    v_hd_uid    TEXT;
    v_jurnal_id BIGINT;
    v_total_d   NUMERIC(18,4) := 0;
    v_total_k   NUMERIC(18,4) := 0;
    v_baris     INTEGER := 0;
    v_cost      NUMERIC(18,4);

    /* INVENTORY / STOCK / QUALITY / MANUFACTURING / SUBCONTRACT / COSTING */
    v_is_stock_module BOOLEAN := FALSE;
    v_is_jasa         BOOLEAN := FALSE;

    v_cfg             JSONB;
    v_cfg_persediaan  TEXT;
    v_cfg_pselisih    TEXT;
    v_cfg_pkas        TEXT;
    v_cfg_kaskecil    TEXT;
    v_cfg_pcogs       TEXT;
    v_cfg_pjasa       TEXT;
    v_cfg_pwaste      TEXT;

    v_coa_debit       TEXT;
    v_coa_kredit      TEXT;
    v_nilai_stock     NUMERIC(18,6);
    v_idgroup         TEXT;
    v_ppersediaan     TEXT;
    v_pcogs           TEXT;
    v_pjasa           TEXT;
    v_pwaste          TEXT;
BEGIN
    /* ------------------------------------------------------------------
       1. AMBIL BARIS TRANSAKSI
       ------------------------------------------------------------------ */
    SELECT *
    INTO v_trx
    FROM sc_trx.transaction_dt
    WHERE uniqueid = p_uniqueid;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'transaction_dt uniqueid % tidak ditemukan', p_uniqueid;
    END IF;

    SELECT *
    INTO v_jt
    FROM sc_mst.journal_type
    WHERE BTRIM(journal_type::TEXT) = BTRIM(v_trx.journal_type::TEXT);

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Journal type % tidak ditemukan', BTRIM(v_trx.journal_type::TEXT);
    END IF;

    /* ------------------------------------------------------------------
       2. BATALKAN POSTING LAMA (idempotent)
       ------------------------------------------------------------------ */
    PERFORM sc_trx.fn_cancel_accounting_transaction(p_uniqueid);

    IF UPPER(BTRIM(COALESCE(v_jt.accounting_effect::TEXT, 'NO'))) <> 'YES' THEN
        RAISE NOTICE 'SKIP accounting: uniqueid % (accounting_effect = %)',
            p_uniqueid, BTRIM(v_jt.accounting_effect::TEXT);
        RETURN;
    END IF;

    /* ------------------------------------------------------------------
       2.1 DETEKSI MODULE & JASA
       ------------------------------------------------------------------ */
    v_is_stock_module :=
        UPPER(BTRIM(COALESCE(v_trx.module::TEXT, ''))) IN
        ('INVENTORY','MANUFACTURING','SUBCONTRACT','COSTING','QUALITY','OPENING');

    /* Deteksi JSA: dari idbarang -> mbarang.idgroup = 'JSA' / grouptype = 'JASA' */
    IF NULLIF(BTRIM(COALESCE(v_trx.idbarang::TEXT, '')), '') IS NOT NULL THEN
        SELECT
            UPPER(BTRIM(COALESCE(to_jsonb(b)->>'idgroup', ''))),
            NULLIF(BTRIM(COALESCE(to_jsonb(b)->>'ppersediaan', '')), ''),
            NULLIF(BTRIM(COALESCE(to_jsonb(b)->>'pcogs', '')), ''),
            NULLIF(BTRIM(COALESCE(to_jsonb(b)->>'pjasa', '')), ''),
            NULLIF(BTRIM(COALESCE(to_jsonb(b)->>'pwaste', '')), '')
        INTO v_idgroup, v_ppersediaan, v_pcogs, v_pjasa, v_pwaste
        FROM sc_mst.mbarang b
        WHERE BTRIM(to_jsonb(b)->>'idbarang') = BTRIM(v_trx.idbarang::TEXT)
        LIMIT 1;

        -- Deteksi JSA: idgroup = 'JSA' ATAU grouptype = 'JASA'
        IF v_idgroup = 'JSA' THEN
            v_is_jasa := TRUE;
        ELSE
            -- cek grouptype
            SELECT UPPER(BTRIM(COALESCE(to_jsonb(b)->>'grouptype', '')))
            INTO v_idgroup
            FROM sc_mst.mbarang b
            WHERE BTRIM(to_jsonb(b)->>'idbarang') = BTRIM(v_trx.idbarang::TEXT)
            LIMIT 1;

            IF v_idgroup = 'JASA' THEN
                v_is_jasa := TRUE;
            END IF;
        END IF;
    END IF;


    /* ------------------------------------------------------------------
       3. SIAPKAN HEADER JURNAL
       ------------------------------------------------------------------ */
    v_hd_uid := sc_trx.fn_journal_uniqueid(
                    v_trx.docno::TEXT,
                    v_trx.doctype::TEXT,
                    v_trx.journal_type::TEXT,
                    v_trx.idbranch::TEXT,
                    v_trx.uniqueid::TEXT);

    v_tx_dc := COALESCE(NULLIF(UPPER(BTRIM(COALESCE(v_trx.debet_kredit::TEXT, ''))), ''), 'D');

    /* Untuk stock module: arah default DEBIT (stock masuk = tambah persediaan) */
    IF v_is_stock_module AND v_tx_dc IS NULL THEN
        v_tx_dc := 'D';
    END IF;

    SELECT id
    INTO v_jurnal_id
    FROM sc_trx.jurnal_hd
    WHERE uniqueid = v_hd_uid;

    IF v_jurnal_id IS NULL THEN

        INSERT INTO sc_trx.jurnal_hd
            (uniqueid, source_uniqueid, docno, doctype, trxdate,
             journal_type, type_in_out, ref_docno, ref_doctype,
             idbranch, cabang, module, accounting_effect,
             currcode, kurs, total_debet, total_kredit, balance,
             status, keterangan, createdby, createddate, updatedby, updateddate)
        VALUES
            (v_hd_uid,
             v_trx.uniqueid,
             v_trx.docno,
             v_trx.doctype,
             v_trx.docdate,
             v_trx.journal_type,
             v_trx.type_in_out,
             COALESCE(v_trx.ref_docno, ''),
             COALESCE(v_trx.ref_doctype, ''),
             COALESCE(v_trx.idbranch, ''),
             COALESCE(v_trx.cabang, ''),
             LEFT(COALESCE(v_trx.module, ''), 20),
             COALESCE(v_trx.accounting_effect, 'YES'),
             COALESCE(v_trx.currcode, ''),
             COALESCE(v_trx.kurs, 1),
             0, 0, 0,
             'DRAFT',
             COALESCE(v_trx.keterangan, ''),
             LEFT(COALESCE(v_trx.createdby, 'SYSTEM'), 20),
             COALESCE(v_trx.createddate, CURRENT_TIMESTAMP),
             'SYSTEM',
             CURRENT_TIMESTAMP)
        RETURNING id INTO v_jurnal_id;

    ELSE

        UPDATE sc_trx.jurnal_hd
        SET status      = 'DRAFT',
            updatedby   = 'SYSTEM',
            updateddate = CURRENT_TIMESTAMP
        WHERE id = v_jurnal_id;

        DELETE FROM sc_trx.jurnal_dt
        WHERE jurnal_id = v_jurnal_id;

        UPDATE sc_trx.jurnal_hd
        SET docno             = v_trx.docno,
            doctype           = v_trx.doctype,
            trxdate           = v_trx.docdate,
            journal_type      = v_trx.journal_type,
            type_in_out       = v_trx.type_in_out,
            ref_docno         = COALESCE(v_trx.ref_docno, ''),
            ref_doctype       = COALESCE(v_trx.ref_doctype, ''),
            idbranch          = COALESCE(v_trx.idbranch, ''),
            cabang            = COALESCE(v_trx.cabang, ''),
            module            = LEFT(COALESCE(v_trx.module, ''), 20),
            accounting_effect = COALESCE(v_trx.accounting_effect, 'YES'),
            currcode          = COALESCE(v_trx.currcode, ''),
            kurs              = COALESCE(v_trx.kurs, 1),
            total_debet       = 0,
            total_kredit      = 0,
            balance           = 0,
            keterangan        = COALESCE(v_trx.keterangan, ''),
            updatedby         = 'SYSTEM',
            updateddate       = CURRENT_TIMESTAMP
        WHERE id = v_jurnal_id;

    END IF;


    /* ==================================================================
       4. KHUSUS STOCK MODULE / INVENTORY / MANUFACTURING / QUALITY /
          SUBCONTRACT / COSTING / OPENING (STOCK)
       ==================================================================
       Journal type yang masuk sini:
         STKINX, STKOUT, ADJINX, ADJOUT, OPNSTR, OPENST
         WORECV, WORETN, WOISSU, WORETR, WOADJX
         SCRAPP, SCRREV, WASTEX, REWORK, RWISSU, RWRECV
         BYPROD, COPROD, BYRETN
         SBISSU, SBRETN, SBRECV
         QREJCT
         COSTAD, COSTRV
       ================================================================== */
    IF v_is_stock_module THEN

        /* --- 4.1 Load konfigurasi umum --- */
        SELECT to_jsonb(k)
        INTO v_cfg
        FROM sc_mst.konfigurasi_umum k
        LIMIT 1;

        v_cfg_persediaan := NULLIF(BTRIM(COALESCE(v_cfg->>'ppersediaan', '')), '');
        v_cfg_pselisih   := NULLIF(BTRIM(COALESCE(v_cfg->>'pselisih',   '')), '');
        v_cfg_pkas       := NULLIF(BTRIM(COALESCE(v_cfg->>'pkas',       '')), '');
        v_cfg_kaskecil   := NULLIF(BTRIM(COALESCE(v_cfg->>'kaskecil',   '')), '');
        v_cfg_pcogs      := NULLIF(BTRIM(COALESCE(v_cfg->>'pcogs',      '')), '');
        v_cfg_pjasa      := NULLIF(BTRIM(COALESCE(v_cfg->>'pjasa',      '')), '');
        v_cfg_pwaste     := NULLIF(BTRIM(COALESCE(v_cfg->>'pwaste',     '')), '');

        /* --- 4.2 Nilai --- */
        v_nilai_stock := COALESCE(
            NULLIF(v_trx.nilai, 0),
            NULLIF(v_trx.nilai_trans, 0),
            NULLIF(v_trx.dpp, 0),
            NULLIF(v_trx.total, 0),
            NULLIF(v_trx.bruto, 0),
            0
        );

        v_amount := ROUND(COALESCE(v_nilai_stock, 0), 4);

        IF v_amount <= 0 THEN
            RAISE NOTICE 'SKIP STOCK: docno % journal_type % uniqueid % (nilai 0)',
                COALESCE(v_trx.docno, ''),
                BTRIM(v_trx.journal_type::TEXT),
                TRIM(p_uniqueid);
            DELETE FROM sc_trx.jurnal_hd WHERE id = v_jurnal_id;
            RETURN;
        END IF;

        /* --- 4.3 Resolve COA DEBIT --- */
        v_coa_debit := NULLIF(BTRIM(COALESCE(v_trx.idcoa::TEXT, '')), '');

        IF v_coa_debit IS NULL THEN
            -- Fallback dari mbarang berdasarkan module / journal_type
            IF v_is_jasa THEN
                v_coa_debit := COALESCE(v_pjasa, v_cfg_pjasa);
            ELSIF UPPER(BTRIM(v_trx.journal_type::TEXT)) IN ('SCRAPP','WASTEX') THEN
                v_coa_debit := COALESCE(v_pwaste, v_cfg_pwaste, v_ppersediaan, v_cfg_persediaan);
            ELSIF UPPER(BTRIM(v_trx.journal_type::TEXT)) IN ('COSTAD','COSTRV') THEN
                v_coa_debit := COALESCE(v_pcogs, v_cfg_pcogs, v_ppersediaan, v_cfg_persediaan);
            ELSE
                v_coa_debit := COALESCE(v_ppersediaan, v_cfg_persediaan);
            END IF;
        END IF;

        /* --- 4.4 Resolve COA KREDIT (lawan) --- */
        v_coa_kredit := NULLIF(BTRIM(COALESCE(v_trx.counter_idcoa::TEXT, '')), '');

        IF v_coa_kredit IS NULL THEN
            v_coa_kredit := COALESCE(
                v_cfg_pselisih,
                v_cfg_pkas,
                v_cfg_kaskecil,
                v_coa_debit
            );
        END IF;

        /* --- 4.5 Validasi COA --- */
        IF v_coa_debit IS NULL THEN
            RAISE EXCEPTION
                'STOCK % : COA DEBIT tidak ter-resolve. journal_type=% idbarang=% '
                'Isi idcoa transaksi, mbarang.ppersediaan/pcogs/pwaste/pjasa, '
                'atau konfigurasi_umum.ppersediaan',
                TRIM(p_uniqueid),
                BTRIM(v_trx.journal_type::TEXT),
                COALESCE(BTRIM(v_trx.idbarang::TEXT), '-');
        END IF;

        IF v_coa_kredit IS NULL THEN
            RAISE EXCEPTION
                'STOCK % : COA KREDIT tidak ter-resolve. journal_type=% '
                'Isi counter_idcoa transaksi, atau konfigurasi_umum.pselisih/pkas/kaskecil',
                TRIM(p_uniqueid),
                BTRIM(v_trx.journal_type::TEXT);
        END IF;

        IF NOT EXISTS (SELECT 1 FROM sc_mst.coa WHERE BTRIM(idcoa::TEXT) = BTRIM(v_coa_debit)) THEN
            RAISE EXCEPTION 'STOCK % : COA DEBIT % tidak ada di sc_mst.coa',
                TRIM(p_uniqueid), v_coa_debit;
        END IF;

        IF NOT EXISTS (SELECT 1 FROM sc_mst.coa WHERE BTRIM(idcoa::TEXT) = BTRIM(v_coa_kredit)) THEN
            RAISE EXCEPTION 'STOCK % : COA KREDIT % tidak ada di sc_mst.coa',
                TRIM(p_uniqueid), v_coa_kredit;
        END IF;

        /* --- 4.6 Insert baris DEBIT --- */
        INSERT INTO sc_trx.jurnal_dt
            (jurnal_id, journal_type, status,
             source_uniqueid, source_line_no, seq,
             account_role, value_source, idcoa,
             debet, kredit, ref_docno, ref_doctype,
             keterangan, source_description,
             currcode, kurs, createdby, createddate)
        VALUES
            (v_jurnal_id, v_trx.journal_type, 'DRAFT',
             v_trx.uniqueid, v_trx.line_no, 1,
             'INVENTORY', 'NILAI', v_coa_debit,
             v_amount, 0, COALESCE(v_trx.docno, ''), COALESCE(v_trx.doctype, ''),
             BTRIM(v_trx.journal_type::TEXT) || ' - Persediaan',
             COALESCE(v_trx.keterangan, ''),
             COALESCE(v_trx.currcode, ''), COALESCE(v_trx.kurs, 1),
             COALESCE(v_trx.createdby, 'SYSTEM'), CURRENT_TIMESTAMP);

        v_total_d := v_total_d + v_amount;

        /* --- 4.7 Insert baris KREDIT --- */
        INSERT INTO sc_trx.jurnal_dt
            (jurnal_id, journal_type, status,
             source_uniqueid, source_line_no, seq,
             account_role, value_source, idcoa,
             debet, kredit, ref_docno, ref_doctype,
             keterangan, source_description,
             currcode, kurs, createdby, createddate)
        VALUES
            (v_jurnal_id, v_trx.journal_type, 'DRAFT',
             v_trx.uniqueid, v_trx.line_no, 2,
             'COUNTER', 'NILAI', v_coa_kredit,
             0, v_amount, COALESCE(v_trx.docno, ''), COALESCE(v_trx.doctype, ''),
             BTRIM(v_trx.journal_type::TEXT) || ' - Lawan',
             COALESCE(v_trx.keterangan, ''),
             COALESCE(v_trx.currcode, ''), COALESCE(v_trx.kurs, 1),
             COALESCE(v_trx.createdby, 'SYSTEM'), CURRENT_TIMESTAMP);

        v_total_k := v_total_k + v_amount;

        v_baris := 2;

    ELSE

        /* ==============================================================
           5. POSTING DETAIL JURNAL PER BARIS MAPPING (NON-STOCK MODULE)
           ==============================================================
           Journal type yang masuk sini:
             PURCHASE (GRNREC, GRNRET, LANDCS, ...)
             SALES    (SALESX, SALRET)
             FINANCE  (CASHIN, PAYMNT, ...)
             TAX      (TAXINX, TAXOUT, TAXADJ)
             ASSET    (ASSETI, ASSETD, DEPREC, ASSETX)
             ACCOUNTING (JVGENL, UMTITP, NDKAPD, ...)
             OPENING non-stock (OPENGL, OPENAP, OPENAR, ...)
           ============================================================== */
        FOR v_map IN
            SELECT m.seq,
                   m.account_role,
                   m.idcoa,
                   m.debit_credit,
                   m.value_source,
                   m.description
            FROM sc_mst.journal_type_coa m
            WHERE BTRIM(m.journal_type::TEXT) = BTRIM(v_trx.journal_type::TEXT)
              AND m.active = 'YES'
            ORDER BY m.seq
        LOOP
            /* ---- 5.1 NILAI ---- */
            v_value := 0;

            CASE UPPER(BTRIM(COALESCE(v_map.value_source, '')))
                WHEN 'NILAI' THEN
                    v_value := COALESCE(NULLIF(v_trx.nilai, 0),
                                        NULLIF(v_trx.nilai_trans, 0),
                                        0);

                WHEN 'DPP' THEN
                    v_value := COALESCE(v_trx.dpp, 0);

                WHEN 'PAJAK' THEN
                    v_value := COALESCE(v_trx.pajak, 0);

                WHEN 'TOTAL' THEN
                    v_value := COALESCE(NULLIF(v_trx.total, 0),
                                        NULLIF(v_trx.nilai, 0),
                                        0);

                WHEN 'QTY' THEN
                    v_value := COALESCE(v_trx.qty, 0);

                WHEN 'COST' THEN
                    /* Baris stock: totalcost dari kartu stok.
                       Baris JSA / non stock: tidak ada stkblc -> fallback nilai. */
                    SELECT COALESCE(SUM(sb.totalcost), 0)
                    INTO v_cost
                    FROM sc_trx.stkblc sb
                    WHERE sb.uniqueid = p_uniqueid
                      AND sb.journal_type = v_trx.journal_type
                      AND sb.type_in_out = v_trx.type_in_out
                      AND BTRIM(sb.idbarang::TEXT) = BTRIM(v_trx.idbarang::TEXT);

                    v_value := COALESCE(NULLIF(v_cost, 0),
                                        NULLIF(v_trx.nilai, 0),
                                        NULLIF(v_trx.nilai_trans, 0),
                                        NULLIF(v_trx.dpp, 0),
                                        0);

                ELSE
                    v_value := 0;
            END CASE;

            v_amount := ROUND(COALESCE(v_value, 0), 4);

            IF v_amount <= 0 THEN
                RAISE NOTICE 'SKIP baris: journal_type % seq % (value_source %, nilai 0)',
                    BTRIM(v_trx.journal_type::TEXT), v_map.seq, v_map.value_source;
                CONTINUE;
            END IF;

            /* ---- 5.2 COA ---- */
            v_coa := NULLIF(BTRIM(COALESCE(v_map.idcoa::TEXT, '')), '');

            IF v_coa IS NULL THEN
                IF UPPER(BTRIM(COALESCE(v_map.debit_credit::TEXT, 'D'))) = v_tx_dc THEN
                    v_coa := NULLIF(BTRIM(COALESCE(v_trx.idcoa::TEXT, '')), '');
                ELSE
                    v_coa := COALESCE(NULLIF(BTRIM(COALESCE(v_trx.counter_idcoa::TEXT, '')), ''),
                                      NULLIF(BTRIM(COALESCE(v_trx.idcoa::TEXT, '')), ''));
                END IF;
            END IF;

            IF v_coa IS NULL THEN
                RAISE EXCEPTION
                    'Journal type % seq %: COA belum ter-resolve '
                    '(idcoa / counter_idcoa transaksi % kosong)',
                    BTRIM(v_trx.journal_type::TEXT), v_map.seq, TRIM(p_uniqueid);
            END IF;

            /* ---- 5.3 INSERT DETAIL ---- */
            IF UPPER(BTRIM(COALESCE(v_map.debit_credit::TEXT, 'D'))) = 'D' THEN

                INSERT INTO sc_trx.jurnal_dt
                    (jurnal_id, journal_type, status,
                     source_uniqueid, source_line_no, seq,
                     account_role, value_source, idcoa,
                     debet, kredit, ref_docno, ref_doctype,
                     keterangan, source_description,
                     currcode, kurs, createdby, createddate)
                VALUES
                    (v_jurnal_id, v_trx.journal_type, 'DRAFT',
                     v_trx.uniqueid, v_trx.line_no, v_map.seq,
                     COALESCE(v_map.account_role, ''), COALESCE(v_map.value_source, ''), v_coa,
                     v_amount, 0, COALESCE(v_trx.docno, ''), COALESCE(v_trx.doctype, ''),
                     COALESCE(v_map.description, ''), COALESCE(v_trx.keterangan, ''),
                     COALESCE(v_trx.currcode, ''), COALESCE(v_trx.kurs, 1),
                     COALESCE(v_trx.createdby, 'SYSTEM'), CURRENT_TIMESTAMP);

                v_total_d := v_total_d + v_amount;

            ELSE

                INSERT INTO sc_trx.jurnal_dt
                    (jurnal_id, journal_type, status,
                     source_uniqueid, source_line_no, seq,
                     account_role, value_source, idcoa,
                     debet, kredit, ref_docno, ref_doctype,
                     keterangan, source_description,
                     currcode, kurs, createdby, createddate)
                VALUES
                    (v_jurnal_id, v_trx.journal_type, 'DRAFT',
                     v_trx.uniqueid, v_trx.line_no, v_map.seq,
                     COALESCE(v_map.account_role, ''), COALESCE(v_map.value_source, ''), v_coa,
                     0, v_amount, COALESCE(v_trx.docno, ''), COALESCE(v_trx.doctype, ''),
                     COALESCE(v_map.description, ''), COALESCE(v_trx.keterangan, ''),
                     COALESCE(v_trx.currcode, ''), COALESCE(v_trx.kurs, 1),
                     COALESCE(v_trx.createdby, 'SYSTEM'), CURRENT_TIMESTAMP);

                v_total_k := v_total_k + v_amount;

            END IF;

            v_baris := v_baris + 1;
        END LOOP;

    END IF;


    /* ------------------------------------------------------------------
       6. TUTUP HEADER
       ------------------------------------------------------------------ */
    IF v_baris = 0 THEN
        DELETE FROM sc_trx.jurnal_hd
        WHERE id = v_jurnal_id;

        RAISE NOTICE 'TIDAK ADA JURNAL: docno % journal_type % (semua nilai mapping 0)',
            BTRIM(COALESCE(v_trx.docno::TEXT, '')), BTRIM(v_trx.journal_type::TEXT);
        RETURN;
    END IF;

    IF v_total_d <> v_total_k THEN
        RAISE EXCEPTION 'JURNAL TIDAK BALANCE: docno % journal_type % debet=% kredit=%',
            BTRIM(COALESCE(v_trx.docno::TEXT, '')),
            BTRIM(v_trx.journal_type::TEXT),
            v_total_d,
            v_total_k;
    END IF;

    UPDATE sc_trx.jurnal_hd
    SET total_debet  = v_total_d,
        total_kredit = v_total_k,
        balance      = ROUND(v_total_d - v_total_k, 4),
        status       = 'POSTED',
        updatedby    = 'SYSTEM',
        updateddate  = CURRENT_TIMESTAMP
    WHERE id = v_jurnal_id;

END;
$function$;

-- ============================================================================
-- VERIFIKASI PASCA PATCH
-- ============================================================================
DO $$
DECLARE
    v_def TEXT;
BEGIN
    SELECT pg_get_functiondef(p.oid)
    INTO v_def
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname = 'fn_post_accounting_transaction'
    LIMIT 1;

    IF v_def IS NULL THEN
        RAISE EXCEPTION 'Fungsi sc_trx.fn_post_accounting_transaction() tidak ditemukan';
    END IF;

    IF position('source_line_no' IN v_def) = 0
       OR position('value_source' IN v_def) = 0
       OR position('jurnal_id' IN v_def) = 0 THEN
        RAISE EXCEPTION 'Patch fn_post_accounting_transaction BELUM terpasang dengan benar';
    END IF;

    IF position('v_is_stock_module' IN v_def) = 0 THEN
        RAISE EXCEPTION 'Patch STOCK MODULE BELUM terpasang';
    END IF;

    IF position('v_is_jasa' IN v_def) = 0 THEN
        RAISE EXCEPTION 'Patch JASA detection BELUM terpasang';
    END IF;

    RAISE NOTICE 'OK: fn_post_accounting_transaction sudah sesuai skema + STOCK MODULE + JASA';
END;
$$;

COMMIT;

-- ============================================================================
-- VERIFIKASI JOURNAL TYPE vs MODULE
-- ============================================================================
DO $$
DECLARE
    r RECORD;
    v_bad INTEGER := 0;
BEGIN
    FOR r IN
        SELECT journal_type, journal_name, module, stock_effect, accounting_effect
        FROM sc_mst.journal_type
        WHERE UPPER(BTRIM(module::TEXT)) IN
              ('INVENTORY','MANUFACTURING','SUBCONTRACT','COSTING','QUALITY','OPENING')
          AND UPPER(BTRIM(accounting_effect::TEXT)) = 'YES'
        ORDER BY journal_type
    LOOP
        IF UPPER(BTRIM(r.stock_effect::TEXT)) = 'NONE' THEN
            RAISE NOTICE 'INFO: journal_type % (%) module % stock_effect=NONE accounting=YES '
                         '(hanya jurnal, tidak stkblc)',
                         r.journal_type, r.journal_name, r.module;
        END IF;
    END LOOP;

    FOR r IN
        SELECT journal_type, journal_name, module, stock_effect, accounting_effect
        FROM sc_mst.journal_type
        WHERE UPPER(BTRIM(module::TEXT)) IN
              ('INVENTORY','MANUFACTURING','SUBCONTRACT','COSTING','QUALITY','OPENING')
          AND UPPER(BTRIM(stock_effect::TEXT)) <> 'NONE'
          AND UPPER(BTRIM(accounting_effect::TEXT)) <> 'YES'
        ORDER BY journal_type
    LOOP
        RAISE NOTICE 'INFO: journal_type % (%) module % stock=% accounting=% '
                     '(stock only, tidak jurnal)',
                     r.journal_type, r.journal_name, r.module,
                     r.stock_effect, r.accounting_effect;
    END LOOP;

    RAISE NOTICE 'Verifikasi journal_type selesai.';
END;
$$;

-- ============================================================================
-- VERIFIKASI KONFIGURASI WAJIB
-- ============================================================================
DO $$
DECLARE
    v_ppersediaan TEXT;
    v_pcogs TEXT;
    v_pjasa TEXT;
    v_pwaste TEXT;
    v_pselisih TEXT;
BEGIN
    SELECT NULLIF(BTRIM(COALESCE(to_jsonb(k)->>'ppersediaan','')), ''),
           NULLIF(BTRIM(COALESCE(to_jsonb(k)->>'pcogs','')), ''),
           NULLIF(BTRIM(COALESCE(to_jsonb(k)->>'pjasa','')), ''),
           NULLIF(BTRIM(COALESCE(to_jsonb(k)->>'pwaste','')), ''),
           NULLIF(BTRIM(COALESCE(to_jsonb(k)->>'pselisih','')), '')
    INTO v_ppersediaan, v_pcogs, v_pjasa, v_pwaste, v_pselisih
    FROM sc_mst.konfigurasi_umum k
    LIMIT 1;

    IF v_ppersediaan IS NULL THEN
        RAISE NOTICE 'WARNING: konfigurasi_umum.ppersediaan KOSONG! '
                     'STKINX/STKOUT/ADJINX/ADJOUT/OPNSTR/OPENST/GRNREC/GRNRET '
                     'dengan idbarang kosong akan gagal resolve COA debit.';
    ELSE
        RAISE NOTICE 'OK: konfigurasi_umum.ppersediaan = %', v_ppersediaan;
    END IF;

    IF v_pselisih IS NULL THEN
        RAISE NOTICE 'WARNING: konfigurasi_umum.pselisih KOSONG! '
                     'COA kredit (lawan) untuk STKINX/STKOUT/ADJINX/ADJOUT '
                     'tanpa counter_idcoa akan fallback ke pkas/kaskecil. '
                     'Sebaiknya isi pselisih.';
    ELSE
        RAISE NOTICE 'OK: konfigurasi_umum.pselisih = %', v_pselisih;
    END IF;

    IF v_pcogs IS NULL THEN
        RAISE NOTICE 'INFO: konfigurasi_umum.pcogs KOSONG (fallback ke mbarang.pcogs)';
    END IF;

    IF v_pjasa IS NULL THEN
        RAISE NOTICE 'INFO: konfigurasi_umum.pjasa KOSONG (fallback ke mbarang.pjasa)';
    END IF;

    IF v_pwaste IS NULL THEN
        RAISE NOTICE 'INFO: konfigurasi_umum.pwaste KOSONG (fallback ke mbarang.pwaste)';
    END IF;
END;
$$;

-- ============================================================================
-- UJI MANUAL
-- ============================================================================
-- 1. Cek semua transaksi STOCK MODULE yang baru:
--
--    SELECT d.uniqueid, d.journal_type, d.module, d.idbarang, d.idcoa,
--           d.counter_idcoa, d.nilai, d.accounting_effect, d.stock_effect
--    FROM sc_trx.transaction_dt d
--    WHERE UPPER(BTRIM(d.module::TEXT)) IN
--          ('INVENTORY','MANUFACTURING','SUBCONTRACT','COSTING','QUALITY','OPENING')
--      AND UPPER(BTRIM(d.accounting_effect::TEXT)) = 'YES'
--    ORDER BY d.id DESC LIMIT 20;
--
-- 2. Cek jurnal yang terbentuk:
--
--    SELECT h.docno, h.journal_type, h.status,
--           h.total_debet, h.total_kredit, h.balance
--    FROM sc_trx.jurnal_hd h
--    WHERE h.journal_type IN (
--          'STKINX','STKOUT','ADJINX','ADJOUT','OPNSTR','OPENST',
--          'WORECV','WOISSU','WORETN','WORETR','WOADJX',
--          'SCRAPP','SCRREV','WASTEX','REWORK','RWISSU','RWRECV',
--          'BYPROD','COPROD','BYRETN',
--          'SBISSU','SBRETN','SBRECV',
--          'QREJCT','COSTAD','COSTRV'
--    )
--    ORDER BY h.id DESC LIMIT 20;
--
-- 3. Cek hybrid multi-barang JSA (1 DOCNO, beberapa barang):
--
--    SELECT docno, idbarang, journal_type, stock_effect, accounting_effect
--    FROM sc_trx.transaction_dt
--    WHERE docno IN (
--        SELECT docno
--        FROM sc_trx.transaction_dt
--        WHERE idbarang IN (
--            SELECT BTRIM(to_jsonb(b)->>'idbarang')
--            FROM sc_mst.mbarang b
--            WHERE UPPER(BTRIM(COALESCE(to_jsonb(b)->>'idgroup',''))) = 'JSA'
--               OR UPPER(BTRIM(COALESCE(to_jsonb(b)->>'grouptype',''))) = 'JASA'
--        )
--    )
--    ORDER BY docno, line_no;
--
--    Hasil yang diharapkan:
--    - Baris JSA: stock_effect = 'NONE' (TIDAK masuk stkblc)
--    - Baris JSA: accounting_effect = 'YES' (tetap masuk jurnal)
--    - Baris non-JSA (BRG): stock_effect = 'IN'/'OUT' (masuk stkblc)
-- ============================================================================