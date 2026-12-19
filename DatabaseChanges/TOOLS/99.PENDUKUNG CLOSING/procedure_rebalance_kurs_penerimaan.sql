/* =====================================================================================
   FILE   : assets/sql/procedure_rebalance_kurs_penerimaan.sql
   DB     : PostgreSQL - schema sc_trx
   TOPIK  : PENYESUAIAN KURS PENERIMAAN BARANG (LPB) KE KURS TERAKHIR
            DARI sc_mst.exchangerate - MENU I.T.D.99 (REBALANCE TOOLS)

   OBJEK  : PROCEDURE sc_trx.procedure_rebalance_kurs_penerimaan(
                p_periode VARCHAR,          -- 'YYYYMM' atau 'YYMM'
                p_mode    VARCHAR DEFAULT 'PREVIEW')

   -------------------------------------------------------------------------------------
   DASAR KOREKSI
   -------------------------------------------------------------------------------------
   - Sumber dokumen : sc_trx.lpb (status F) dengan currcode <> IDR.
   - Kurs baru      : sc_mst.exchangerate.nilai TERAKHIR untuk currency tersebut dengan
                      exchangedate <= lpb.docdate (join sc_mst.currency.id = idcurr).
                      Bila tidak ada rate sebelum tanggal dokumen -> dilewati (TANPA_KURS).
   - Nilai valas    : sc_trx.lpb.dpp / total / lpb_dtl.nilai / harga TIDAK diubah
                      (tetap dalam mata uang asing).
   - Nilai IDR      : dihitung ulang:
                        lpb_dtl.nilaikonversi = ROUND(lpb_dtl.nilai * kurs_baru, 4)
                        transaction_dt.dpp    = ROUND(lpb_dtl.nilai * kurs_baru, 4)
                        transaction_dt.pajak  = ROUND(lpb_dtl.nilaipajak * kurs_baru, 4)
                        transaction_dt.nilai  = dpp + pajak
                        transaction_dt.total  = dpp + pajak
                        transaction_dt.nilai_trans = dpp + pajak (mengikuti pola data)
   - Kartu stok     : sc_trx.stkblc dihitung ulang otomatis oleh trigger
                      fn_transaction_stock -> fn_post_stkblc_from_transaction
                      (totalcost = transaction_dt.nilai, unitcost = nilai / qty).
   - Jurnal         : trigger fn_transaction_accounting pada UPDATE transaction_dt
                      otomatis membatalkan jurnal lama (fn_reverse_accounting_transaction)
                      lalu memposting ulang (fn_post_accounting_transaction).
                      Mapping GRNREC : INVENTORY = DPP, TAX = PAJAK, AP = TOTAL.
   - Hutang         : sc_trx.ap_hd di-refresh dengan CALL sc_trx.sp_ap_sync_lpb()
                      (nilai_hutang = SUM(transaction_dt.total), kurs = MAX(kurs)).
   - Rata-rata stok : sc_trx.stkblc_avgcost + sc_trx.stkblc_snapshot periode di-refresh
                      untuk kunci barang/gudang/batch yang dokumennya dikoreksi.
   - Setelah APPLY kurs, jalankan menu Koreksi Nilai Persediaan (HPP) pada periode yang
     sama untuk menyesuaikan nilai pemakaian/pengeluaran turunan dan snapshot final.

   -------------------------------------------------------------------------------------
   PENGAMAN
   -------------------------------------------------------------------------------------
   - Periode tertutup (closeperiod flagproses='TUTUP' / status CLOSED) DITOLAK.
   - Dokumen tanpa baris GRNREC di transaction_dt dilewati (TANPA_TRANSAKSI_DT).
   - Dokumen tanpa exchange rate sebelum docdate dilewati (TANPA_KURS).
   - Dokumen yang kurs & nilainya sudah sesuai dilewati (SESUAI).
   - Prosedur TIDAK COMMIT -> satu transaksi atomik dari pemanggil.

   -------------------------------------------------------------------------------------
   CARA PAKAI
   -------------------------------------------------------------------------------------
   -- 1) PREVIEW
   CALL sc_trx.procedure_rebalance_kurs_penerimaan('202612');
   -- 2) BACKUP (bagian 4 file ini)
   -- 3) APPLY
   CALL sc_trx.procedure_rebalance_kurs_penerimaan('202612', 'APPLY');
   -- 4) VERIFIKASI (bagian 3) -> sisa beda 0
   -- 5) Jalankan koreksi HPP periode yang sama (menu I.T.D.99 / prosedur HPP)
   ===================================================================================== */


/* =====================================================================================
   1. PROCEDURE UTAMA
   ===================================================================================== */

CREATE OR REPLACE PROCEDURE sc_trx.procedure_rebalance_kurs_penerimaan(
    p_periode VARCHAR,
    p_mode    VARCHAR DEFAULT 'PREVIEW'
)
LANGUAGE plpgsql
AS $procedure$
DECLARE
    c_tol_kurs  CONSTANT NUMERIC(18,6) := 0.000001;
    c_tol_nilai CONSTANT NUMERIC(18,4) := 0.01;

    v_periode      TEXT;
    v_mode         TEXT;
    v_tgl_awal     DATE;
    v_tgl_akhir    DATE;
    v_n_data       BIGINT;
    v_flagproses   TEXT;
    v_statusclose  TEXT;

    v_n_doc        INTEGER := 0;
    v_n_fix        INTEGER := 0;
    v_n_sesuai     INTEGER := 0;
    v_n_tanpa_kurs INTEGER := 0;
    v_n_tanpa_dt   INTEGER := 0;
    v_nilai_lama   NUMERIC(18,2) := 0;
    v_nilai_baru   NUMERIC(18,2) := 0;

    v_fix          JSONB := '[]'::JSONB;
    v_n_row        INTEGER;
    r              RECORD;
BEGIN

    /* ===============================================================
       0. VALIDASI MODE
       =============================================================== */
    v_mode := UPPER(BTRIM(COALESCE(p_mode, 'PREVIEW')));
    IF v_mode NOT IN ('PREVIEW','APPLY') THEN
        RAISE EXCEPTION 'p_mode harus PREVIEW atau APPLY (dikirim: %)', p_mode;
    END IF;

    /* ===============================================================
       1. VALIDASI PERIODE
       =============================================================== */
    v_periode := BTRIM(COALESCE(p_periode, ''));

    IF v_periode ~ '^[0-9]{6}$' THEN
        v_tgl_awal := to_date(v_periode || '01', 'YYYYMMDD');
    ELSIF v_periode ~ '^[0-9]{4}$' THEN
        v_periode  := '20' || v_periode;
        v_tgl_awal := to_date(v_periode || '01', 'YYYYMMDD');
    ELSE
        RAISE EXCEPTION 'Format periode harus YYYYMM (contoh 202612) atau YYMM (contoh 2612). Dikirim: %', p_periode;
    END IF;

    IF to_char(v_tgl_awal, 'YYYYMM') <> v_periode THEN
        RAISE EXCEPTION 'Periode tidak valid: % (bulan harus 01-12)', p_periode;
    END IF;

    v_tgl_akhir := (v_tgl_awal + INTERVAL '1 month')::DATE;

    /* ===============================================================
       2. PENGAMAN : PERIODE SUDAH DITUTUP
       =============================================================== */
    SELECT BTRIM(cp.flagproses),
           BTRIM(COALESCE(cp.status_closing, ''))
      INTO v_flagproses, v_statusclose
      FROM sc_trx.closeperiod cp
     WHERE BTRIM(cp.periode) IN (v_periode, RIGHT(v_periode, 4))
     ORDER BY cp.idurut DESC
     LIMIT 1;

    IF COALESCE(v_flagproses, '') = 'TUTUP'
       OR COALESCE(v_statusclose, '') = 'CLOSED' THEN
        RAISE EXCEPTION
            'Periode % sudah ditutup (flagproses=%, status=%). Buka kembali periode sebelum menyesuaikan kurs.',
            v_periode, v_flagproses, v_statusclose;
    END IF;

    /* ===============================================================
       3. PENGAMAN : ADA DOKUMEN LPB VALAS
       =============================================================== */
    SELECT count(*)
      INTO v_n_data
      FROM sc_trx.lpb h
     WHERE h.docdate >= v_tgl_awal
       AND h.docdate <  v_tgl_akhir
       AND UPPER(BTRIM(COALESCE(h.currcode, 'IDR'))) <> 'IDR'
       AND UPPER(BTRIM(COALESCE(h.status, 'F'))) = 'F';

    IF COALESCE(v_n_data, 0) = 0 THEN
        RAISE NOTICE 'Tidak ada dokumen LPB valas (currcode <> IDR) pada periode % (% s/d %).',
            v_periode, v_tgl_awal, (v_tgl_akhir - 1);
    END IF;

    RAISE NOTICE '=== REBALANCE KURS PENERIMAAN periode % (% s/d %) mode % ===',
        v_periode, v_tgl_awal, (v_tgl_akhir - 1), v_mode;

    /* ===============================================================
       4. HITUNG KURS BARU PER DOKUMEN
       =============================================================== */
    FOR r IN
        WITH lpbx AS (
            SELECT BTRIM(h.docno)                              AS docno,
                   h.docdate,
                   UPPER(BTRIM(h.currcode))                    AS currcode,
                   COALESCE(h.kurs, 0)                         AS kurs_lama,
                   er.nilai                                    AS kurs_baru
              FROM sc_trx.lpb h
              LEFT JOIN LATERAL (
                   SELECT e.nilai
                     FROM sc_mst.exchangerate e
                     JOIN sc_mst.currency c ON c.id = e.idcurr
                    WHERE UPPER(BTRIM(c.currcode)) = UPPER(BTRIM(h.currcode))
                      AND e.exchangedate::date <= h.docdate
                    ORDER BY e.exchangedate DESC, e.id DESC
                    LIMIT 1
              ) er ON TRUE
             WHERE h.docdate >= v_tgl_awal
               AND h.docdate <  v_tgl_akhir
               AND UPPER(BTRIM(COALESCE(h.currcode, 'IDR'))) <> 'IDR'
               AND UPPER(BTRIM(COALESCE(h.status, 'F'))) = 'F'
        ), agg AS (
            SELECT l.docno,
                   count(dt.uniqueid)                    AS n_dt,
                   COALESCE(SUM(dt.total), 0)            AS total_dt_lama,
                   COALESCE(SUM(
                       ROUND(COALESCE(d.nilai, 0) * l.kurs_baru, 4)
                     + ROUND(COALESCE(d.nilaipajak, 0) * l.kurs_baru, 4)
                   ), 0)                                 AS total_baru
              FROM lpbx l
              JOIN sc_trx.lpb_dtl d
                ON BTRIM(d.docno) = l.docno
               AND UPPER(BTRIM(COALESCE(d.currcode, l.currcode))) = l.currcode
              LEFT JOIN sc_trx.transaction_dt dt
                     ON BTRIM(dt.docno) = l.docno
                    AND BTRIM(dt.source_uniqueid) = BTRIM(d.uniqueid)
                    AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
                    AND UPPER(BTRIM(COALESCE(dt.currcode, l.currcode))) = l.currcode
             GROUP BY l.docno
        )
        SELECT l.docno,
               l.docdate,
               l.currcode,
               l.kurs_lama,
               l.kurs_baru,
               a.n_dt,
               a.total_dt_lama,
               a.total_baru
          FROM lpbx l
          JOIN agg a ON a.docno = l.docno
         ORDER BY l.docno
    LOOP
        v_n_doc := v_n_doc + 1;

        IF r.kurs_baru IS NULL THEN
            v_n_tanpa_kurs := v_n_tanpa_kurs + 1;
            RAISE NOTICE 'LEWATI TANPA_KURS % (%)', r.docno, r.currcode;

        ELSIF r.n_dt = 0 THEN
            v_n_tanpa_dt := v_n_tanpa_dt + 1;
            RAISE NOTICE 'LEWATI TANPA_TRANSAKSI_DT %', r.docno;

        ELSIF ABS(r.kurs_lama - r.kurs_baru) <= c_tol_kurs
          AND ABS(r.total_baru - r.total_dt_lama) <= c_tol_nilai THEN
            v_n_sesuai := v_n_sesuai + 1;

        ELSE
            v_n_fix      := v_n_fix + 1;
            v_nilai_lama := v_nilai_lama + r.total_dt_lama;
            v_nilai_baru := v_nilai_baru + r.total_baru;

            v_fix := v_fix || jsonb_build_object(
                'docno',      r.docno,
                'docdate',    r.docdate,
                'currcode',   r.currcode,
                'kurs_lama',  r.kurs_lama,
                'kurs_baru',  r.kurs_baru,
                'nilai_lama', r.total_dt_lama,
                'nilai_baru', r.total_baru
            );
        END IF;
    END LOOP;

    /* ===============================================================
       5. RINGKASAN
       =============================================================== */
    RAISE NOTICE 'dokumen=% | perlu koreksi=% sesuai=% tanpa_kurs=% tanpa_dt=%',
        v_n_doc, v_n_fix, v_n_sesuai, v_n_tanpa_kurs, v_n_tanpa_dt;
    RAISE NOTICE 'nilai IDR dokumen dikoreksi : lama=% -> baru=% (selisih=%)',
        v_nilai_lama, v_nilai_baru, (v_nilai_baru - v_nilai_lama);

    IF v_mode <> 'APPLY' THEN
        RAISE NOTICE 'MODE PREVIEW : tidak ada data yang diubah.';
        RAISE NOTICE 'Jalankan ulang dengan mode APPLY untuk menyimpan koreksi.';
        RETURN;
    END IF;

    IF v_n_fix = 0 THEN
        RAISE NOTICE 'Tidak ada dokumen yang perlu diubah.';
        RETURN;
    END IF;

    /* ===============================================================
       6. APPLY : PERUBAHAN DATA
       =============================================================== */

    /* 6.1. HEADER LPB : kurs baru (dpp/total header tetap mata uang asing) */
    UPDATE sc_trx.lpb h
       SET kurs       = f.kurs_baru,
           updateby   = 'SYS-KURS',
           updatedate = CURRENT_TIMESTAMP
      FROM jsonb_to_recordset(v_fix) AS f(docno TEXT, kurs_baru NUMERIC)
     WHERE BTRIM(h.docno) = BTRIM(f.docno);
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '6.1 header lpb diperbarui : % dokumen', v_n_row;

    /* 6.2. DETAIL LPB : kurs + nilai konversi IDR */
    UPDATE sc_trx.lpb_dtl d
       SET kurs          = f.kurs_baru,
           nilaikonversi = ROUND(COALESCE(d.nilai, 0) * f.kurs_baru, 4),
           updateby      = 'SYS-KURS',
           updatedate    = CURRENT_TIMESTAMP
      FROM jsonb_to_recordset(v_fix) AS f(docno TEXT, currcode TEXT, kurs_baru NUMERIC)
     WHERE BTRIM(d.docno) = BTRIM(f.docno)
       AND UPPER(BTRIM(COALESCE(d.currcode, f.currcode))) = UPPER(BTRIM(f.currcode));
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '6.2 detail lpb diperbarui : % baris', v_n_row;

    /* 6.3. TRANSAKSI GRNREC : nilai IDR baru.
            Trigger lama akan :
              - trg_transaction_stock : bangun ulang sc_trx.stkblc
                (totalcost = nilai, unitcost = nilai / qty)
              - trg_zz_transaction_accounting : reverse + posting ulang jurnal
                (GRNREC : INVENTORY = DPP, TAX = PAJAK, AP = TOTAL)
              - tr_transaction_dt_sync_hd : recalculation transaction_hd
       =============================================================== */
    UPDATE sc_trx.transaction_dt dt
       SET kurs        = f.kurs_baru,
           kurs_trans  = f.kurs_baru,
           dpp         = ROUND(COALESCE(d.nilai, 0) * f.kurs_baru, 4),
           pajak       = ROUND(COALESCE(d.nilaipajak, 0) * f.kurs_baru, 4),
           nilai       = ROUND(COALESCE(d.nilai, 0) * f.kurs_baru, 4)
                       + ROUND(COALESCE(d.nilaipajak, 0) * f.kurs_baru, 4),
           total       = ROUND(COALESCE(d.nilai, 0) * f.kurs_baru, 4)
                       + ROUND(COALESCE(d.nilaipajak, 0) * f.kurs_baru, 4),
           nilai_trans = ROUND(COALESCE(d.nilai, 0) * f.kurs_baru, 4)
                       + ROUND(COALESCE(d.nilaipajak, 0) * f.kurs_baru, 4),
           updatedby   = 'SYS-KURS',
           updateddate = CURRENT_TIMESTAMP
      FROM sc_trx.lpb_dtl d
      JOIN jsonb_to_recordset(v_fix) AS f(docno TEXT, currcode TEXT, kurs_baru NUMERIC)
        ON BTRIM(d.docno) = BTRIM(f.docno)
       AND UPPER(BTRIM(COALESCE(d.currcode, f.currcode))) = UPPER(BTRIM(f.currcode))
     WHERE BTRIM(dt.docno) = BTRIM(d.docno)
       AND BTRIM(dt.source_uniqueid) = BTRIM(d.uniqueid)
       AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
       AND UPPER(BTRIM(COALESCE(dt.currcode, f.currcode))) = UPPER(BTRIM(f.currcode));
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '6.3 transaction_dt GRNREC diperbarui : % baris', v_n_row;

    /* 6.4. REFRESH RATA-RATA STOK (sc_trx.stkblc_avgcost)
            Kunci = barang/gudang/batch yang dokumennya dikoreksi.
            Saldo dihitung dari seluruh stkblc s/d akhir periode. */
    WITH fixdocs AS (
        SELECT BTRIM(f ->> 'docno') AS docno
          FROM jsonb_array_elements(v_fix) f
    ), keys AS (
        SELECT DISTINCT s.idbarang, s.idlocation, COALESCE(s.batch, '') AS batch
          FROM sc_trx.stkblc s
          JOIN fixdocs f ON BTRIM(s.docno) = f.docno
    ), agg AS (
        SELECT s.idbarang,
               s.idlocation,
               COALESCE(s.batch, '') AS batch,
               SUM(COALESCE(s.qty_in, 0) - COALESCE(s.qty_out, 0)) AS qty,
               SUM(CASE WHEN UPPER(BTRIM(s.type_in_out)) = 'IN'
                        THEN COALESCE(s.totalcost, 0)
                        ELSE -COALESCE(s.totalcost, 0) END)        AS nilai,
               MAX(s.idunit) AS unit
          FROM sc_trx.stkblc s
          JOIN keys k
            ON k.idbarang   = s.idbarang
           AND k.idlocation = s.idlocation
           AND k.batch      = COALESCE(s.batch, '')
         WHERE s.docdate < v_tgl_akhir
           AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
           AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
         GROUP BY s.idbarang, s.idlocation, COALESCE(s.batch, '')
    )
    INSERT INTO sc_trx.stkblc_avgcost
        (idbarang, idlocation, batch, qty, total_value, avg_cost, unit, updated_at)
    SELECT a.idbarang,
           a.idlocation,
           a.batch,
           a.qty,
           a.nilai,
           CASE WHEN a.qty > 0 THEN ROUND(a.nilai / a.qty, 4) ELSE 0 END,
           COALESCE(a.unit, ''),
           CURRENT_TIMESTAMP
      FROM agg a
    ON CONFLICT (idbarang, idlocation, batch) DO UPDATE
       SET qty         = EXCLUDED.qty,
           total_value = EXCLUDED.total_value,
           avg_cost    = EXCLUDED.avg_cost,
           unit        = COALESCE(NULLIF(EXCLUDED.unit, ''), stkblc_avgcost.unit),
           updated_at  = EXCLUDED.updated_at;
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '6.4 stkblc_avgcost di-refresh : % kunci', v_n_row;

    /* 6.5. SNAPSHOT AKHIR PERIODE (saldo awal bulan berikutnya) */
    WITH fixdocs AS (
        SELECT BTRIM(f ->> 'docno') AS docno
          FROM jsonb_array_elements(v_fix) f
    ), keys AS (
        SELECT DISTINCT s.idbarang, s.idlocation, COALESCE(s.batch, '') AS batch
          FROM sc_trx.stkblc s
          JOIN fixdocs f ON BTRIM(s.docno) = f.docno
    ), agg AS (
        SELECT s.idbarang,
               s.idlocation,
               COALESCE(s.batch, '') AS batch,
               SUM(COALESCE(s.qty_in, 0) - COALESCE(s.qty_out, 0)) AS qty,
               SUM(CASE WHEN UPPER(BTRIM(s.type_in_out)) = 'IN'
                        THEN COALESCE(s.totalcost, 0)
                        ELSE -COALESCE(s.totalcost, 0) END)        AS nilai
          FROM sc_trx.stkblc s
          JOIN keys k
            ON k.idbarang   = s.idbarang
           AND k.idlocation = s.idlocation
           AND k.batch      = COALESCE(s.batch, '')
         WHERE s.docdate < v_tgl_akhir
           AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
           AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
         GROUP BY s.idbarang, s.idlocation, COALESCE(s.batch, '')
    )
    INSERT INTO sc_trx.stkblc_snapshot
        (periode, idbarang, idlocation, batch, qty, total_value, avg_cost, created_at)
    SELECT v_periode,
           a.idbarang,
           a.idlocation,
           a.batch,
           a.qty,
           a.nilai,
           CASE WHEN a.qty > 0 THEN ROUND(a.nilai / a.qty, 4) ELSE 0 END,
           CURRENT_TIMESTAMP
      FROM agg a
    ON CONFLICT (periode, idbarang, idlocation, batch) DO UPDATE
       SET qty         = EXCLUDED.qty,
           total_value = EXCLUDED.total_value,
           avg_cost    = EXCLUDED.avg_cost,
           created_at  = EXCLUDED.created_at;
    GET DIAGNOSTICS v_n_row = ROW_COUNT;
    RAISE NOTICE '6.5 stkblc_snapshot % di-refresh : % kunci', v_periode, v_n_row;

    /* 6.6. HUTANG SUPPLIER : refresh sc_trx.ap_hd dari GRNREC */
    CALL sc_trx.sp_ap_sync_lpb();
    RAISE NOTICE '6.6 sc_trx.ap_hd di-refresh (sp_ap_sync_lpb)';

    /* 6.7. VERIFIKASI : transaction_dt vs lpb_dtl untuk dokumen yang dikoreksi */
    SELECT count(*)
      INTO v_n_row
      FROM sc_trx.transaction_dt dt
      JOIN sc_trx.lpb_dtl d
        ON BTRIM(dt.docno) = BTRIM(d.docno)
       AND BTRIM(dt.source_uniqueid) = BTRIM(d.uniqueid)
      JOIN jsonb_array_elements(v_fix) f
        ON BTRIM(f ->> 'docno') = BTRIM(dt.docno)
     WHERE BTRIM(dt.journal_type::TEXT) = 'GRNREC'
       AND (
            ABS(dt.dpp - ROUND(COALESCE(d.nilai, 0) * dt.kurs, 4)) > c_tol_nilai
         OR ABS(dt.total - (ROUND(COALESCE(d.nilai, 0) * dt.kurs, 4)
                          + ROUND(COALESCE(d.nilaipajak, 0) * dt.kurs, 4))) > c_tol_nilai
         OR ABS(dt.kurs - (SELECT (f2 ->> 'kurs_baru')::NUMERIC
                             FROM jsonb_array_elements(v_fix) f2
                            WHERE BTRIM(f2 ->> 'docno') = BTRIM(dt.docno)
                            LIMIT 1)) > c_tol_kurs
       );
    RAISE NOTICE '6.7 verifikasi transaction_dt : % baris masih beda', v_n_row;

    IF COALESCE(v_n_row, 0) > 0 THEN
        RAISE WARNING
            '6.7 : % baris GRNREC belum sesuai setelah koreksi kurs. Periksa lpb_dtl/transaction_dt.',
            v_n_row;
    END IF;

    RAISE NOTICE '=== SELESAI koreksi kurs periode % : % dokumen dikoreksi ===',
        v_periode, v_n_fix;

END;
$procedure$;


/* =====================================================================================
   2. PREVIEW PER DOKUMEN (READ ONLY) - ganti tanggal di blok par (2 tempat)
   ===================================================================================== */
WITH par AS (
    SELECT DATE '2026-12-01' AS tgl_awal,
           DATE '2027-01-01' AS tgl_akhir
), lpbx AS (
    SELECT BTRIM(h.docno)             AS docno,
           h.docdate,
           UPPER(BTRIM(h.currcode))   AS currcode,
           COALESCE(h.kurs, 0)        AS kurs_lama,
           er.nilai                   AS kurs_baru
      FROM sc_trx.lpb h
      LEFT JOIN LATERAL (
           SELECT e.nilai
             FROM sc_mst.exchangerate e
             JOIN sc_mst.currency c ON c.id = e.idcurr
            WHERE UPPER(BTRIM(c.currcode)) = UPPER(BTRIM(h.currcode))
              AND e.exchangedate::date <= h.docdate
            ORDER BY e.exchangedate DESC, e.id DESC
            LIMIT 1
      ) er ON TRUE
      CROSS JOIN par p
     WHERE h.docdate >= p.tgl_awal
       AND h.docdate <  p.tgl_akhir
       AND UPPER(BTRIM(COALESCE(h.currcode, 'IDR'))) <> 'IDR'
       AND UPPER(BTRIM(COALESCE(h.status, 'F'))) = 'F'
), agg AS (
    SELECT l.docno,
           count(dt.uniqueid)            AS n_dt,
           COALESCE(SUM(dt.total), 0)    AS total_dt_lama,
           COALESCE(SUM(ROUND(COALESCE(d.nilai, 0) * l.kurs_baru, 4)
                      + ROUND(COALESCE(d.nilaipajak, 0) * l.kurs_baru, 4)), 0) AS total_baru
      FROM lpbx l
      JOIN sc_trx.lpb_dtl d ON BTRIM(d.docno) = l.docno
      LEFT JOIN sc_trx.transaction_dt dt
             ON BTRIM(dt.docno) = l.docno
            AND BTRIM(dt.source_uniqueid) = BTRIM(d.uniqueid)
            AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
     GROUP BY l.docno
)
SELECT l.docno,
       l.docdate,
       l.currcode,
       l.kurs_lama,
       l.kurs_baru,
       ROUND(l.kurs_baru - l.kurs_lama, 6)               AS selisih_kurs,
       a.n_dt,
       a.total_dt_lama,
       a.total_baru,
       ROUND(a.total_baru - a.total_dt_lama, 2)          AS selisih_nilai,
       CASE
           WHEN l.kurs_baru IS NULL THEN 'TANPA_KURS'
           WHEN a.n_dt = 0 THEN 'TANPA_TRANSAKSI_DT'
           WHEN ABS(l.kurs_lama - l.kurs_baru) <= 0.000001
            AND ABS(a.total_baru - a.total_dt_lama) <= 0.01 THEN 'SESUAI'
           ELSE 'BEDA_KURS'
       END                                               AS status_aksi
  FROM lpbx l
  JOIN agg a ON a.docno = l.docno
 ORDER BY ABS(a.total_baru - a.total_dt_lama) DESC, l.docno;


/* =====================================================================================
   3. VERIFIKASI SETELAH APPLY
   ===================================================================================== */

/* 3.1. Dokumen yang kursnya belum sama dengan rate terakhir. Harus 0 baris. */
WITH lpbx AS (
    SELECT BTRIM(h.docno) docno, h.docdate, UPPER(BTRIM(h.currcode)) currcode,
           COALESCE(h.kurs, 0) kurs_lama,
           er.nilai kurs_baru
      FROM sc_trx.lpb h
      LEFT JOIN LATERAL (
           SELECT e.nilai
             FROM sc_mst.exchangerate e
             JOIN sc_mst.currency c ON c.id = e.idcurr
            WHERE UPPER(BTRIM(c.currcode)) = UPPER(BTRIM(h.currcode))
              AND e.exchangedate::date <= h.docdate
            ORDER BY e.exchangedate DESC, e.id DESC
            LIMIT 1
      ) er ON TRUE
     WHERE h.docdate >= DATE '2026-12-01'
       AND h.docdate <  DATE '2027-01-01'
       AND UPPER(BTRIM(COALESCE(h.currcode, 'IDR'))) <> 'IDR'
       AND UPPER(BTRIM(COALESCE(h.status, 'F'))) = 'F'
)
SELECT count(*) AS n_beda_kurs
  FROM lpbx
 WHERE kurs_baru IS NOT NULL
   AND ABS(kurs_lama - kurs_baru) > 0.000001;

/* 3.2. transaction_dt vs lpb_dtl. Harus 0 baris. */
SELECT count(*) AS n_beda
  FROM sc_trx.transaction_dt dt
  JOIN sc_trx.lpb_dtl d
    ON BTRIM(dt.docno) = BTRIM(d.docno)
   AND BTRIM(dt.source_uniqueid) = BTRIM(d.uniqueid)
 WHERE dt.docdate >= DATE '2026-12-01'
   AND dt.docdate <  DATE '2027-01-01'
   AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
   AND (
        ABS(dt.dpp - ROUND(COALESCE(d.nilai, 0) * dt.kurs, 4)) > 0.01
     OR ABS(dt.total - (ROUND(COALESCE(d.nilai, 0) * dt.kurs, 4)
                      + ROUND(COALESCE(d.nilaipajak, 0) * dt.kurs, 4))) > 0.01
   );

/* 3.3. Jurnal POSTED vs transaction_dt per dokumen.
       inv harus = dpp, tax harus = pajak, ap harus = total. */
WITH j AS (
    SELECT jh.source_uniqueid,
           SUM(jd.debet)  FILTER (WHERE UPPER(BTRIM(jd.account_role::TEXT)) = 'INVENTORY') AS inv,
           SUM(jd.debet)  FILTER (WHERE UPPER(BTRIM(jd.account_role::TEXT)) = 'TAX')       AS tax,
           SUM(jd.kredit) FILTER (WHERE UPPER(BTRIM(jd.account_role::TEXT)) = 'AP')        AS ap
      FROM sc_trx.jurnal_hd jh
      JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
     WHERE jh.status = 'POSTED'
       AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
     GROUP BY jh.source_uniqueid
)
SELECT BTRIM(dt.docno)                         AS docno,
       ROUND(SUM(COALESCE(dt.dpp, 0)), 2)      AS dpp,
       ROUND(SUM(COALESCE(dt.pajak, 0)), 2)    AS pajak,
       ROUND(SUM(COALESCE(dt.total, 0)), 2)    AS total,
       ROUND(SUM(COALESCE(j.inv, 0)), 2)       AS jurnal_inventory,
       ROUND(SUM(COALESCE(j.tax, 0)), 2)       AS jurnal_tax,
       ROUND(SUM(COALESCE(j.ap, 0)), 2)        AS jurnal_ap
  FROM sc_trx.transaction_dt dt
  LEFT JOIN j ON j.source_uniqueid = dt.uniqueid
 WHERE dt.docdate >= DATE '2026-12-01'
   AND dt.docdate <  DATE '2027-01-01'
   AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
 GROUP BY BTRIM(dt.docno)
 ORDER BY BTRIM(dt.docno);

/* 3.4. AP (hutang) vs LPB setelah sp_ap_sync_lpb.
       kurs_ap harus = kurs_lpb dan nilai_hutang = SUM(transaction_dt.total). */
SELECT BTRIM(h.docno)          AS docno,
       BTRIM(h.currcode)       AS currcode,
       h.kurs                  AS kurs_lpb,
       a.kurs                  AS kurs_ap,
       ROUND(SUM(dt.total), 2) AS total_dt,
       a.nilai_hutang          AS nilai_hutang_ap
  FROM sc_trx.lpb h
  JOIN sc_trx.ap_hd a
    ON BTRIM(a.source_docno) = BTRIM(h.docno)
   AND a.source_doctype = 'GRNREC'
  JOIN sc_trx.transaction_dt dt
    ON BTRIM(dt.docno) = BTRIM(h.docno)
   AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
 WHERE h.docdate >= DATE '2026-12-01'
   AND h.docdate <  DATE '2027-01-01'
   AND UPPER(BTRIM(COALESCE(h.currcode, 'IDR'))) <> 'IDR'
 GROUP BY BTRIM(h.docno), BTRIM(h.currcode), h.kurs, a.kurs, a.nilai_hutang
 ORDER BY BTRIM(h.docno);


/* =====================================================================================
   4. BACKUP & ROLLBACK (jalankan MANUAL, bukan bagian APPLY)
   -------------------------------------------------------------------------------------
   -- BACKUP (WAJIB sebelum APPLY; ganti tanggal bila perlu)
   CREATE TABLE sc_trx.bak_lpb_kurs AS
   SELECT * FROM sc_trx.lpb WHERE docdate < DATE '2027-01-01';

   CREATE TABLE sc_trx.bak_lpb_dtl_kurs AS
   SELECT * FROM sc_trx.lpb_dtl;

   CREATE TABLE sc_trx.bak_trxdt_kurs AS
   SELECT * FROM sc_trx.transaction_dt WHERE docdate < DATE '2027-01-01';

   CREATE TABLE sc_trx.bak_stkblc_kurs AS
   SELECT * FROM sc_trx.stkblc WHERE docdate < DATE '2027-01-01';

   CREATE TABLE sc_trx.bak_avgcost_kurs AS
   SELECT * FROM sc_trx.stkblc_avgcost;

   CREATE TABLE sc_trx.bak_snapshot_kurs AS
   SELECT * FROM sc_trx.stkblc_snapshot;

   CREATE TABLE sc_trx.bak_ap_hd_kurs AS
   SELECT * FROM sc_trx.ap_hd;

   -- ROLLBACK (trigger stok/jurnal aktif saat UPDATE)
   UPDATE sc_trx.lpb h
      SET kurs = b.kurs, updateby = b.updateby, updatedate = b.updatedate
     FROM sc_trx.bak_lpb_kurs b
    WHERE h.docno = b.docno;

   UPDATE sc_trx.lpb_dtl d
      SET kurs = b.kurs, nilaikonversi = b.nilaikonversi,
          updateby = b.updateby, updatedate = b.updatedate
     FROM sc_trx.bak_lpb_dtl_kurs b
    WHERE d.idurut = b.idurut;

   UPDATE sc_trx.transaction_dt t
      SET dpp = b.dpp, pajak = b.pajak, nilai = b.nilai, total = b.total,
          kurs = b.kurs, kurs_trans = b.kurs_trans, nilai_trans = b.nilai_trans
     FROM sc_trx.bak_trxdt_kurs b
    WHERE t.id = b.id;

   -- Setelah rollback, jalankan ulang koreksi HPP periode tersebut agar
   -- stkblc_avgcost / snapshot / jurnal turunan kembali konsisten.
   ===================================================================================== */
