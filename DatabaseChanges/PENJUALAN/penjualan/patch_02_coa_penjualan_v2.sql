-- ============================================================================
-- PATCH COA JURNAL PENJUALAN (SALESX / SALRET) — v2
-- ----------------------------------------------------------------------------
-- File    : assets/sql/patch_coa_penjualan_v2.sql
-- Modul   : Sales > Posting Penjualan, Laporan Jurnal Transaksi Penjualan
-- Sifat   : idempoten (aman dijalankan berulang)
-- Prasyarat (sudah ada):
--   sc_trx.fn_post_accounting_transaction(text)
--   sc_trx.fn_resolve_accounting_coa(text, character, character, varchar)
--   sc_trx.fn_get_transaction_tax_accounts(character, character)
--
-- ACUAN JURNAL YANG BENAR
--   Dr  113101 PIUTANG DAGANG DN - RUPIAH      (AR        = TOTAL)
--   Dr  5511   HARGA POKOK PENJUALAN           (COGS      = COST)
--   Cr  115103 BARANG JADI ...                 (INVENTORY = COST)
--   Cr  214116 HUTANG PPN BELUM DIFAKTURKAN    (TAX       = PAJAK)
--   Cr  411101 [DN] PENDAPATAN                 (SALES     = DPP)
--
-- MASALAH
--   1. journal_type_coa SALESX/SALRET seluruhnya role-based (idcoa kosong),
--      tetapi fn_post_accounting_transaction() selalu memakai
--      transaction_dt.idcoa / counter_idcoa ketika idcoa mapping kosong.
--      Akibatnya seluruh baris jurnal memakai COA yang sama (411101).
--   2. value_source COST dihitung dari stkblc milik transaksi SALESX/SALRET
--      itu sendiri. SALESX/SALRET ber-stock_effect NONE sehingga tidak punya
--      stkblc, lalu COALESCE jatuh ke v_trx.nilai = NILAI JUAL.
--      Akibatnya HPP dan Persediaan sama besar dengan nilai penjualan (salah).
--      HPP yang benar ada pada stkblc transaksi stok dokumen yang sama
--      (DELIVR untuk SALESX, DELRET untuk SALRET).
--
-- ISI PATCH
--   A. Resolusi COA per account_role untuk module SALES:
--        AR        -> sc_mst.currency.ppiutang
--        SALES     -> sc_mst.currency.ppendapatan
--        SALES_RETURN -> sc_mst.currency.pretur
--        TAX       -> sc_mst.tax_dtl.prk_keluaran
--        COGS      -> sc_mst.mbarang.pcogs        / konfigurasi_umum.hpp
--        INVENTORY -> sc_mst.mbarang.ppersediaan  / konfigurasi_umum.ppersediaan
--      COA eksplisit pada journal_type_coa tetap diutamakan; bila role tidak
--      dikenal, logika lama (idcoa / counter_idcoa) dipakai sebagai fallback.
--   B. Nilai COST (HPP) untuk module SALES diambil dari stkblc
--      DELIVR/DELRET dokumen yang sama (match line_no, fallback idbarang).
--      Baris jasa / tanpa stok -> COST 0 -> baris COGS & INVENTORY dilewati
--      oleh aturan "v_amount <= 0" (jurnal tetap balance).
--
--   Patch ini menggantikan assets/sql/fix_jurnal_penjualan_currency_coa.sql.
--   Bila patch lama sudah terpasang, bagian A otomatis dilewati.
--
-- CARA PAKAI
--   1. Backup database.
--   2. Jalankan bagian 0 - 3 (hanya mengubah definisi fungsi).
--   3. Jalankan bagian 4 untuk re-post jurnal penjualan yang sudah POSTED.
--   4. Cek hasil dengan query bagian 5.
-- ============================================================================

BEGIN;

-- ---------------------------------------------------------------------------
-- 0. BACKUP DEFINISI FUNGSI
-- ---------------------------------------------------------------------------
DO $patch$
BEGIN
    CREATE TABLE IF NOT EXISTS sc_trx.patch_log (
        id          BIGSERIAL PRIMARY KEY,
        patch_name  TEXT NOT NULL,
        object_name TEXT NOT NULL,
        old_def     TEXT,
        logged_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        logged_by   TEXT DEFAULT CURRENT_USER
    );

    INSERT INTO sc_trx.patch_log (patch_name, object_name, old_def)
    SELECT 'patch_coa_penjualan_v2',
           p.oid::regprocedure::TEXT,
           pg_get_functiondef(p.oid)
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname = 'fn_post_accounting_transaction'
      AND p.pronargs = 1
      AND p.proargtypes[0] = 'text'::regtype
    LIMIT 1;

    RAISE NOTICE 'Backup fn_post_accounting_transaction tersimpan di sc_trx.patch_log';
END;
$patch$;

-- ---------------------------------------------------------------------------
-- 1. PATCH A — RESOLUSI COA PER ACCOUNT ROLE (MODULE SALES)
--    Disisipkan pada blok 5.2 (mapping loop) sebelum fallback
--    transaction_dt.idcoa / counter_idcoa.
-- ---------------------------------------------------------------------------
DO $patch$
DECLARE
    v_def    TEXT;
    v_pos    INTEGER;
    v_anchor TEXT := 'IF v_coa IS NULL THEN';
    v_new    TEXT;
BEGIN
    SELECT pg_get_functiondef(p.oid)
    INTO v_def
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname = 'fn_post_accounting_transaction'
      AND p.pronargs = 1
      AND p.proargtypes[0] = 'text'::regtype
    LIMIT 1;

    IF v_def IS NULL THEN
        RAISE EXCEPTION 'Fungsi sc_trx.fn_post_accounting_transaction(text) tidak ditemukan';
    END IF;

    IF position('5.2.0 RESOLVE COA PER ACCOUNT ROLE' IN v_def) > 0 THEN
        RAISE NOTICE 'PATCH A: resolusi COA per account_role sudah terpasang, dilewati';
    ELSE
        v_pos := position(v_anchor IN v_def);

        IF v_pos = 0 THEN
            RAISE EXCEPTION 'PATCH A: anchor % tidak ditemukan', v_anchor;
        END IF;

        IF position('v_tx_dc' IN substring(v_def FROM v_pos FOR 300)) = 0 THEN
            RAISE EXCEPTION 'PATCH A: anchor 5.2 (fallback COA mapping) tidak valid';
        END IF;

        v_new := $new_code$/* ---- 5.2.0 RESOLVE COA PER ACCOUNT ROLE (SALES) ---- */
IF v_coa IS NULL
   AND UPPER(BTRIM(COALESCE(v_jt.module::TEXT, ''))) = 'SALES' THEN

    /* PAJAK: ikuti tax_dtl (prk_keluaran untuk penjualan). */
    IF UPPER(BTRIM(COALESCE(v_map.account_role::TEXT, ''))) IN ('TAX', 'PAJAK')
       OR UPPER(BTRIM(COALESCE(v_map.value_source::TEXT, ''))) = 'PAJAK' THEN

        SELECT x.idcoa_tax::TEXT
        INTO v_coa
        FROM sc_trx.fn_get_transaction_tax_accounts(
                 COALESCE(
                     NULLIF(BTRIM(v_trx.idtax::TEXT), ''),
                     NULLIF((SELECT BTRIM(k.idtax::TEXT)
                               FROM sc_mst.konfigurasi_umum k
                              LIMIT 1), ''),
                     'NON'
                 ),
                 v_trx.journal_type) x
        WHERE NULLIF(BTRIM(x.idcoa_tax::TEXT), '') IS NOT NULL
        ORDER BY x.idgrouptax
        LIMIT 1;

    END IF;

    /* ROLE LAIN: currency / mbarang / konfigurasi umum. */
    IF v_coa IS NULL THEN
        v_coa := sc_trx.fn_resolve_accounting_coa(
                     COALESCE(v_map.account_role, ''),
                     v_trx.idbarang,
                     v_trx.currcode,
                     CASE
                         WHEN UPPER(BTRIM(COALESCE(v_map.debit_credit::TEXT, 'D'))) = v_tx_dc
                             THEN NULLIF(BTRIM(COALESCE(v_trx.idcoa::TEXT, '')), '')
                         ELSE COALESCE(
                                  NULLIF(BTRIM(COALESCE(v_trx.counter_idcoa::TEXT, '')), ''),
                                  NULLIF(BTRIM(COALESCE(v_trx.idcoa::TEXT, '')), '')
                              )
                     END);
    END IF;

END IF;

            
$new_code$;

        v_def := overlay(v_def placing v_new from v_pos for 0);

        EXECUTE v_def;

        RAISE NOTICE 'PATCH A: resolusi COA per account_role (module SALES) dipasang';
    END IF;
END;
$patch$;


-- ---------------------------------------------------------------------------
-- 2. PATCH B — NILAI HPP (value_source = COST) UNTUK MODULE SALES
--    B.1  Query cost milik transaksi sendiri + fallback stok dokumen
--         (DELIVR / DELRET) untuk SALESX / SALRET.
--    B.2  Fallback nilai hanya untuk modul non-SALES; module SALES memakai
--         cost murni (jasa / tanpa stok -> 0, baris COGS & INVENTORY dilewati).
-- ---------------------------------------------------------------------------
DO $patch$
DECLARE
    v_def   TEXT;
    v_start INTEGER;
    v_idx   INTEGER;
    v_new   TEXT;
BEGIN
    SELECT pg_get_functiondef(p.oid)
    INTO v_def
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname = 'fn_post_accounting_transaction'
      AND p.pronargs = 1
      AND p.proargtypes[0] = 'text'::regtype
    LIMIT 1;

    IF v_def IS NULL THEN
        RAISE EXCEPTION 'Fungsi sc_trx.fn_post_accounting_transaction(text) tidak ditemukan';
    END IF;

    IF position('5.1.0 HPP PENJUALAN' IN v_def) > 0 THEN
        RAISE NOTICE 'PATCH B: perhitungan HPP penjualan sudah terpasang, dilewati';
    ELSE
        /* ---------------- B.1 : query cost ---------------- */
        v_start := position('SELECT COALESCE(SUM(sb.totalcost), 0)' IN v_def);

        IF v_start = 0 THEN
            RAISE EXCEPTION 'PATCH B: query cost (SELECT COALESCE(SUM(sb.totalcost), 0)) tidak ditemukan';
        END IF;

        v_idx := position(';' IN substring(v_def FROM v_start));

        v_new := $cost$
/* ---- 5.1.0 HPP PENJUALAN (module SALES) ----
   SALESX/SALRET ber-stock_effect NONE sehingga tidak punya stkblc sendiri.
   HPP diambil dari stkblc transaksi stok dokumen yang sama (DELIVR/DELRET). */
                    SELECT COALESCE(SUM(sb.totalcost), 0)
                    INTO v_cost
                    FROM sc_trx.stkblc sb
                    WHERE sb.uniqueid = p_uniqueid
                      AND sb.journal_type = v_trx.journal_type
                      AND sb.type_in_out = v_trx.type_in_out
                      AND BTRIM(sb.idbarang::TEXT) = BTRIM(v_trx.idbarang::TEXT);

                    IF COALESCE(v_cost, 0) <= 0
                       AND UPPER(BTRIM(COALESCE(v_jt.module::TEXT, ''))) = 'SALES'
                    THEN
                        SELECT COALESCE(SUM(sb.totalcost), 0)
                        INTO v_cost
                        FROM sc_trx.stkblc sb
                        WHERE BTRIM(sb.docno::TEXT)   = BTRIM(v_trx.docno::TEXT)
                          AND BTRIM(sb.doctype::TEXT) = BTRIM(v_trx.doctype::TEXT)
                          AND BTRIM(sb.journal_type::TEXT) IN ('DELIVR', 'DELRET')
                          AND sb.line_no = v_trx.line_no;

                        IF COALESCE(v_cost, 0) <= 0 THEN
                            SELECT COALESCE(SUM(sb.totalcost), 0)
                            INTO v_cost
                            FROM sc_trx.stkblc sb
                            WHERE BTRIM(sb.docno::TEXT)   = BTRIM(v_trx.docno::TEXT)
                              AND BTRIM(sb.doctype::TEXT) = BTRIM(v_trx.doctype::TEXT)
                              AND BTRIM(sb.journal_type::TEXT) IN ('DELIVR', 'DELRET')
                              AND BTRIM(sb.idbarang::TEXT) = BTRIM(v_trx.idbarang::TEXT);
                        END IF;
                    END IF;$cost$;

        v_def := overlay(v_def placing v_new from v_start for v_idx);

        /* ---------------- B.2 : fallback nilai ---------------- */
        v_start := position('v_value := COALESCE(NULLIF(v_cost, 0),' IN v_def);

        IF v_start = 0 THEN
            RAISE EXCEPTION 'PATCH B: statement v_value := COALESCE(NULLIF(v_cost, 0), ...) tidak ditemukan';
        END IF;

        v_idx := position(';' IN substring(v_def FROM v_start));

        v_new := $val$v_value := CASE
                        WHEN UPPER(BTRIM(COALESCE(v_jt.module::TEXT, ''))) = 'SALES'
                            THEN COALESCE(v_cost, 0)
                        ELSE COALESCE(NULLIF(v_cost, 0),
                                      NULLIF(v_trx.nilai, 0),
                                      NULLIF(v_trx.nilai_trans, 0),
                                      NULLIF(v_trx.dpp, 0),
                                      0)
                    END;$val$;

        v_def := overlay(v_def placing v_new from v_start for v_idx);

        EXECUTE v_def;

        RAISE NOTICE 'PATCH B: nilai HPP penjualan memakai stok DELIVR/DELRET dipasang';
    END IF;
END;
$patch$;


-- ---------------------------------------------------------------------------
-- 3. VERIFIKASI STATIS (membaca definisi fungsi saja)
-- ---------------------------------------------------------------------------
DO $verif$
DECLARE
    v_def TEXT;
BEGIN
    SELECT pg_get_functiondef(p.oid)
    INTO v_def
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname = 'fn_post_accounting_transaction'
      AND p.pronargs = 1
      AND p.proargtypes[0] = 'text'::regtype
    LIMIT 1;

    IF v_def IS NULL THEN
        RAISE EXCEPTION 'fn_post_accounting_transaction(text) tidak ditemukan setelah patch';
    END IF;

    IF position('5.2.0 RESOLVE COA PER ACCOUNT ROLE' IN v_def) = 0 THEN
        RAISE EXCEPTION 'PATCH A belum terpasang (resolusi COA per account_role)';
    END IF;

    IF position('5.1.0 HPP PENJUALAN' IN v_def) = 0 THEN
        RAISE EXCEPTION 'PATCH B belum terpasang (nilai HPP penjualan)';
    END IF;

    IF position('fn_resolve_accounting_coa' IN v_def) = 0
       OR position('fn_get_transaction_tax_accounts' IN v_def) = 0 THEN
        RAISE EXCEPTION 'PATCH A tidak lengkap (resolver COA/pajak tidak terpanggil)';
    END IF;

    RAISE NOTICE 'OK: patch COA + HPP penjualan (v2) terpasang';
END;
$verif$;

COMMIT;

-- ============================================================================
-- 4. RE-POST JURNAL PENJUALAN YANG SUDAH POSTED
-- ----------------------------------------------------------------------------
-- fn_post_accounting_transaction() membatalkan jurnal lama lalu membentuk
-- ulang dengan patch terbaru. Jalankan SATU KALI setelah patch.
-- (Bila periode akuntansi sudah ditutup, buka periode terlebih dahulu.)
-- ============================================================================
/*
-- 4.a PREVIEW dokumen yang akan di-posting ulang
SELECT DISTINCT TRIM(td.docno) AS docno,
       TRIM(td.journal_type)   AS journal_type,
       td.docdate,
       TRIM(td.currcode)       AS currcode,
       td.uniqueid
FROM sc_trx.transaction_dt td
WHERE BTRIM(td.journal_type::TEXT) IN ('SALESX', 'SALRET')
ORDER BY td.docdate, docno;

-- 4.b RE-POST
DO $repost$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT DISTINCT td.uniqueid
        FROM sc_trx.transaction_dt td
        WHERE BTRIM(td.journal_type::TEXT) IN ('SALESX', 'SALRET')
    LOOP
        PERFORM sc_trx.fn_post_accounting_transaction(r.uniqueid);
    END LOOP;

    RAISE NOTICE 'Re-post jurnal penjualan (SALESX/SALRET) selesai';
END;
$repost$;
*/

-- ============================================================================
-- 5. VERIFIKASI HASIL (read-only)
-- ----------------------------------------------------------------------------
-- 5.a Jurnal penjualan terakhir: harus 5 baris dengan COA berbeda dan
--     nilai HPP = nilai Persediaan (bukan nilai jual).
-- ----------------------------------------------------------------------------
SELECT jh.docno,
       jh.trxdate,
       jd.seq,
       jd.account_role,
       jd.value_source,
       TRIM(jd.idcoa) AS idcoa,
       TRIM(c.nmcoa)  AS nmcoa,
       jd.debet,
       jd.kredit
FROM sc_trx.jurnal_hd jh
JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
LEFT JOIN sc_mst.coa c ON TRIM(c.idcoa) = TRIM(jd.idcoa)
WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
  AND jh.id = (SELECT MAX(id) FROM sc_trx.jurnal_hd
               WHERE BTRIM(journal_type::TEXT) IN ('SALESX', 'SALRET')
                 AND status = 'POSTED')
ORDER BY jd.seq;

-- ----------------------------------------------------------------------------
-- 5.b Deteksi jurnal penjualan yang masih salah:
--     - hanya memakai 1 COA, atau
--     - HPP (COGS) sama dengan nilai jual / TOTAL.
--     Hasil harus kosong setelah re-post.
-- ----------------------------------------------------------------------------
SELECT jh.id,
       jh.docno,
       COUNT(*)                       AS jml_baris,
       COUNT(DISTINCT TRIM(jd.idcoa)) AS jml_coa,
       MAX(CASE WHEN jd.account_role = 'AR'   THEN jd.debet END) AS ar_debet,
       MAX(CASE WHEN jd.account_role = 'COGS' THEN jd.debet END) AS hpp
FROM sc_trx.jurnal_hd jh
JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id AND jd.status = 'POSTED'
WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
  AND jh.status = 'POSTED'
GROUP BY jh.id, jh.docno
HAVING COUNT(DISTINCT TRIM(jd.idcoa)) <= 1
    OR MAX(CASE WHEN jd.account_role = 'COGS' THEN jd.debet END)
       = MAX(CASE WHEN jd.account_role = 'AR'   THEN jd.debet END)
ORDER BY jh.id DESC;

-- ============================================================================
-- ROLLBACK PATCH
-- ----------------------------------------------------------------------------
--   SELECT old_def FROM sc_trx.patch_log
--   WHERE patch_name = 'patch_coa_penjualan_v2'
--   ORDER BY id DESC LIMIT 1;
--
-- Salin old_def lalu EXECUTE untuk mengembalikan fungsi lama.
-- ============================================================================

