-- ============================================================================
-- REPAIR JURNAL PENJUALAN YANG SUDAH TERLANJUR POSTED
-- ----------------------------------------------------------------------------
-- File    : assets/sql/repair_jurnal_penjualan_existing.sql
-- Modul   : Sales > Penjualan (jurnal akuntansi dokumen yang sudah ada)
-- Sifat   : idempoten (aman dijalankan berulang; hasil akhir sama)
-- Prasyarat:
--   1. assets/sql/patch_coa_penjualan_v2.sql      -> SUDAH dijalankan
--   2. assets/sql/patch_trigger_transaction_dt_hd.sql -> opsional (disarankan)
--
-- APA YANG DILAKUKAN
--   fn_post_accounting_transaction(uniqueid) bersifat idempotent:
--     - jurnal lama di-CANCELLED (tetap tersimpan sebagai jejak audit),
--     - jurnal dibentuk ulang dengan status POSTED memakai mapping +
--       resolver COA + nilai HPP versi terbaru.
--   Script ini memanggil fungsi tersebut untuk setiap baris transaction_dt
--   penjualan (SALESX / SALRET), sehingga:
--     - jurnal yang COA-nya masih 411101 semua  -> dibetulkan,
--     - jurnal yang HPP-nya memakai nilai jual  -> dibetulkan,
--     - transaksi yang jurnalnya belum terbentuk-> dibuatkan.
--
-- CATATAN PENTING
--   * Script TIDAK mengubah dokumen penjualan (sc_trx.penjualan / transaction_dt).
--     Yang berubah hanya sc_trx.jurnal_hd / jurnal_dt.
--   * Jurnal CANCELLED tidak muncul di laporan (laporan hanya membaca
--     status POSTED), jadi laporan otomatis bersih.
--   * Re-post DITOLAK bila tanggal dokumen masuk periode CLOSED
--     (sc_trx.fn_assert_period_open). Buka/reopen periode dulu.
--   * Backup kondisi lama dicatat ke sc_trx.patch_log dalam bentuk JSON
--     (patch_name = 'repair_jurnal_penjualan_backup').
--   * Alternatif bila ingin mem-posting ulang SELURUH journal type pada
--     satu periode (bukan hanya penjualan):
--        SELECT sc_trx.procedure_rebalance_jurnal_periode('<yyyymm>', 'APPLY');
--     atau menu Tools > Rebalance Jurnal Periode.
--
-- ALUR
--   0. Diagnosa        (read-only)
--   1. Backup jurnal   (ke sc_trx.patch_log)
--   2. Cek periode     (batalkan bila periode CLOSED)
--   3. Re-post         (per baris transaksi, error per dokumen diisolasi)
--   4. Refresh header  (sc_trx.fn_recalculate_transaction_hd)
--   5. Verifikasi
--   6. Jurnal yatim    (opsional, blok komentar)
--   7. Rollback        (petunjuk)
-- ============================================================================

-- ---------------------------------------------------------------------------
-- 0. DIAGNOSA (read-only) — kondisi sebelum repair
-- ---------------------------------------------------------------------------
-- 0.a Jurnal penjualan POSTED yang masih salah (1 COA / HPP = AR)
SELECT jh.id,
       TRIM(jh.docno)                  AS docno,
       TRIM(jh.journal_type)           AS journal_type,
       jh.trxdate,
       COUNT(jd.id)                    AS jml_baris,
       COUNT(DISTINCT TRIM(jd.idcoa))  AS jml_coa,
       MAX(CASE WHEN jd.account_role = 'AR'   THEN jd.debet END) AS ar_debet,
       MAX(CASE WHEN jd.account_role = 'COGS' THEN jd.debet END) AS hpp
FROM sc_trx.jurnal_hd jh
JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id AND jd.status = 'POSTED'
WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
  AND jh.status = 'POSTED'
GROUP BY jh.id, jh.docno, jh.journal_type, jh.trxdate
HAVING COUNT(DISTINCT TRIM(jd.idcoa)) <= 1
    OR MAX(CASE WHEN jd.account_role = 'COGS' THEN jd.debet END)
       = MAX(CASE WHEN jd.account_role = 'AR'   THEN jd.debet END)
ORDER BY jh.id DESC;

-- 0.b Transaksi penjualan yang belum punya jurnal POSTED (jurnal tertinggal)
SELECT TRIM(td.docno) AS docno,
       TRIM(td.journal_type) AS journal_type,
       td.docdate,
       td.uniqueid
FROM sc_trx.transaction_dt td
WHERE BTRIM(td.journal_type::TEXT) IN ('SALESX', 'SALRET')
  AND UPPER(BTRIM(COALESCE(td.accounting_effect::TEXT, ''))) = 'YES'
  AND NOT EXISTS (
        SELECT 1 FROM sc_trx.jurnal_hd jh
        WHERE jh.source_uniqueid = td.uniqueid
          AND jh.status = 'POSTED'
      )
ORDER BY td.docdate, td.docno;

-- 0.c Dokumen penjualan yang periodenya CLOSED (harus direopen dulu)
SELECT DISTINCT TRIM(cp.periode)       AS periode,
       cp.tanggal_mulai,
       cp.tanggal_akhir,
       TRIM(jh.docno)                  AS docno,
       cp.status_closing
FROM sc_trx.jurnal_hd jh
JOIN sc_trx.closeperiod cp
     ON cp.tanggal_mulai IS NOT NULL
    AND cp.tanggal_akhir IS NOT NULL
    AND jh.trxdate BETWEEN cp.tanggal_mulai AND cp.tanggal_akhir
    AND cp.status_closing = 'CLOSED'
WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
ORDER BY 1, 4;

-- ============================================================================
-- MULAI PROSES REPAIR (satu transaksi)
-- ============================================================================
BEGIN;

-- ---------------------------------------------------------------------------
-- 1. BACKUP — simpan kondisi jurnal lama sebagai JSON di sc_trx.patch_log
-- ---------------------------------------------------------------------------
DO $backup$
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
    SELECT 'repair_jurnal_penjualan_backup',
           'jurnal_hd:' || jh.id::TEXT,
           to_jsonb(jh)::TEXT || E'\n' ||
           COALESCE(
               (SELECT jsonb_agg(to_jsonb(jd) ORDER BY jd.id)::TEXT
                FROM sc_trx.jurnal_dt jd
                WHERE jd.jurnal_id = jh.id),
               '[]'
           )
    FROM sc_trx.jurnal_hd jh
    WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
      AND jh.status = 'POSTED'
      AND NOT EXISTS (
            SELECT 1 FROM sc_trx.patch_log pl
            WHERE pl.patch_name = 'repair_jurnal_penjualan_backup'
              AND pl.object_name = 'jurnal_hd:' || jh.id::TEXT
          );

    RAISE NOTICE 'Backup jurnal penjualan tersimpan di sc_trx.patch_log';
END;
$backup$;

-- ---------------------------------------------------------------------------
-- 2. CEK PERIODE — batalkan seluruh transaksi bila ada periode CLOSED
-- ---------------------------------------------------------------------------
DO $period$
DECLARE
    r     RECORD;
    v_def TEXT;
BEGIN
    FOR r IN
        SELECT DISTINCT TRIM(cp.periode) AS periode, cp.tanggal_mulai, cp.tanggal_akhir
        FROM sc_trx.jurnal_hd jh
        JOIN sc_trx.closeperiod cp
             ON cp.tanggal_mulai IS NOT NULL
            AND cp.tanggal_akhir IS NOT NULL
            AND jh.trxdate BETWEEN cp.tanggal_mulai AND cp.tanggal_akhir
            AND cp.status_closing = 'CLOSED'
        WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
    LOOP
        RAISE EXCEPTION
            'Periode % (%,%) masih CLOSED. Reopen periode terlebih dahulu, lalu jalankan ulang script ini.',
            r.periode, r.tanggal_mulai, r.tanggal_akhir;
    END LOOP;

    /* Pastikan patch COA + HPP penjualan sudah terpasang.
       Tanpa patch, re-post hanya akan menghasilkan jurnal yang sama salahnya. */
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

    IF position('5.2.0 RESOLVE COA PER ACCOUNT ROLE' IN v_def) = 0
       OR position('5.1.0 HPP PENJUALAN' IN v_def) = 0 THEN
        RAISE EXCEPTION
            'Patch COA/HPP penjualan BELUM terpasang. Jalankan assets/sql/patch_coa_penjualan_v2.sql terlebih dahulu.';
    END IF;

    RAISE NOTICE 'Cek periode & patch: OK';
END;
$period$;

-- ---------------------------------------------------------------------------
-- 3. RE-POST — jurnal penjualan dibentuk ulang sesuai patch terbaru
--    Error pada satu dokumen diisolasi (tidak menggagalkan dokumen lain)
--    dan dicatat ke sc_trx.patch_log.
-- ---------------------------------------------------------------------------
DO $repair$
DECLARE
    r        RECORD;
    v_ok     INTEGER := 0;
    v_gagal  INTEGER := 0;
BEGIN
    FOR r IN
        SELECT DISTINCT ON (td.uniqueid)
               td.uniqueid,
               TRIM(td.docno)        AS docno,
               TRIM(td.journal_type) AS journal_type,
               td.docdate
        FROM sc_trx.transaction_dt td
        WHERE BTRIM(td.journal_type::TEXT) IN ('SALESX', 'SALRET')
          AND UPPER(BTRIM(COALESCE(td.accounting_effect::TEXT, ''))) = 'YES'
        ORDER BY td.uniqueid, td.docdate, td.line_no
    LOOP
        BEGIN
            PERFORM sc_trx.fn_post_accounting_transaction(r.uniqueid);
            v_ok := v_ok + 1;

        EXCEPTION WHEN OTHERS THEN
            v_gagal := v_gagal + 1;

            INSERT INTO sc_trx.patch_log (patch_name, object_name, old_def)
            VALUES (
                'repair_jurnal_penjualan_error',
                COALESCE(r.docno, '') || ' / ' || COALESCE(r.journal_type, ''),
                SQLERRM
            );

            RAISE WARNING 'GAGAL re-post % (%): %',
                r.docno, r.journal_type, SQLERRM;
        END;
    END LOOP;

    RAISE NOTICE 'Re-post jurnal penjualan selesai: sukses %, gagal %', v_ok, v_gagal;
END;
$repair$;

-- ---------------------------------------------------------------------------
-- 4. REFRESH transaction_hd untuk dokumen penjualan (header konsisten)
-- ---------------------------------------------------------------------------
DO $hd$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT DISTINCT BTRIM(td.docno) AS docno
        FROM sc_trx.transaction_dt td
        WHERE BTRIM(td.journal_type::TEXT) IN ('SALESX', 'SALRET')
          AND NULLIF(BTRIM(td.docno), '') IS NOT NULL
    LOOP
        PERFORM sc_trx.fn_recalculate_transaction_hd(r.docno);
    END LOOP;

    RAISE NOTICE 'Refresh transaction_hd dokumen penjualan selesai';
END;
$hd$;

COMMIT;


-- ---------------------------------------------------------------------------
-- 5. VERIFIKASI HASIL
-- ---------------------------------------------------------------------------
-- 5.a Jurnal penjualan POSTED terakhir per dokumen (harus 5 baris COA beda)
SELECT jh.id,
       TRIM(jh.docno)        AS docno,
       TRIM(jh.journal_type) AS journal_type,
       jh.trxdate,
       jd.seq,
       jd.account_role,
       jd.value_source,
       TRIM(jd.idcoa)        AS idcoa,
       TRIM(c.nmcoa)         AS nmcoa,
       jd.debet,
       jd.kredit
FROM sc_trx.jurnal_hd jh
JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
LEFT JOIN sc_mst.coa c ON TRIM(c.idcoa) = TRIM(jd.idcoa)
WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
  AND jh.status = 'POSTED'
ORDER BY jh.id DESC, jd.seq
LIMIT 40;

-- ---------------------------------------------------------------------------
-- 5.b Sisa jurnal penjualan yang masih salah (hasil HARUS kosong)
-- ---------------------------------------------------------------------------
SELECT jh.id,
       TRIM(jh.docno)                  AS docno,
       COUNT(jd.id)                    AS jml_baris,
       COUNT(DISTINCT TRIM(jd.idcoa))  AS jml_coa,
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

-- ---------------------------------------------------------------------------
-- 5.c Error yang tercatat saat re-post (hasil HARUS kosong)
-- ---------------------------------------------------------------------------
SELECT id, object_name, old_def AS pesan_error, logged_at
FROM sc_trx.patch_log
WHERE patch_name = 'repair_jurnal_penjualan_error'
ORDER BY id DESC;

-- ---------------------------------------------------------------------------
-- 5.d Ringkasan status jurnal per dokumen
--     (jurnal lama muncul sebagai CANCELLED = jejak audit, tidak masuk laporan)
-- ---------------------------------------------------------------------------
SELECT TRIM(jh.docno)        AS docno,
       TRIM(jh.journal_type) AS journal_type,
       jh.status,
       COUNT(DISTINCT jh.id) AS jml_jurnal,
       MIN(jh.trxdate)       AS trxdate
FROM sc_trx.jurnal_hd jh
WHERE BTRIM(jh.journal_type::TEXT) IN ('SALESX', 'SALRET')
GROUP BY 1, 2, 3
ORDER BY 1, 2, 3;

-- ============================================================================
-- 6. JURNAL YATIM (opsional) — POSTED tetapi transaction_dt-nya sudah tidak ada
-- ----------------------------------------------------------------------------
-- Preview dahulu; bila daftarnya sesuai, jalankan blok pembatalan.
-- ============================================================================
/*
SELECT jh.id, TRIM(jh.docno) AS docno, TRIM(jh.journal_type) AS journal_type,
       jh.trxdate, jh.total_debet, jh.total_kredit
FROM sc_trx.jurnal_hd jh
WHERE jh.status = 'POSTED'
  AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
  AND jh.source_uniqueid IS NOT NULL
  AND NOT EXISTS (
        SELECT 1 FROM sc_trx.transaction_dt td
        WHERE td.uniqueid = jh.source_uniqueid
      )
ORDER BY jh.id DESC;

-- Batalkan jurnal yatim (status -> CANCELLED, data tetap tersimpan)
DO $orphan$
DECLARE
    r RECORD;
    v_n INTEGER := 0;
BEGIN
    FOR r IN
        SELECT jh.id, jh.docno
        FROM sc_trx.jurnal_hd jh
        WHERE jh.status = 'POSTED'
          AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
          AND jh.source_uniqueid IS NOT NULL
          AND NOT EXISTS (
                SELECT 1 FROM sc_trx.transaction_dt td
                WHERE td.uniqueid = jh.source_uniqueid
              )
    LOOP
        PERFORM sc_trx.fn_cancel_journal(r.id);
        v_n := v_n + 1;
        RAISE NOTICE 'Jurnal yatim dibatalkan: id % docno %', r.id, r.docno;
    END LOOP;

    RAISE NOTICE 'Total jurnal yatim dibatalkan: %', v_n;
END;
$orphan$;
*/

-- ============================================================================
-- 7. ROLLBACK / PENGEMBALIAN
-- ----------------------------------------------------------------------------
-- A. Kembalikan fungsi pembentuk jurnal (bukan data jurnal):
--      SELECT old_def FROM sc_trx.patch_log
--      WHERE patch_name = 'patch_coa_penjualan_v2'
--      ORDER BY id DESC LIMIT 1;
--    Salin hasil old_def lalu EXECUTE, kemudian jalankan ulang bagian 3 agar
--    jurnal terbentuk dengan aturan lama.
--
-- B. Kondisi jurnal sebelum repair tersimpan sebagai JSON:
--      SELECT object_name, old_def
--      FROM sc_trx.patch_log
--      WHERE patch_name = 'repair_jurnal_penjualan_backup'
--      ORDER BY id DESC;
--    Gunakan untuk audit / rekonstruksi manual bila diperlukan.
--
-- C. Jurnal lama TIDAK dihapus. Setelah re-post, jurnal lama berstatus
--    CANCELLED sehingga laporan (yang hanya membaca POSTED) sudah bersih.
-- ============================================================================

