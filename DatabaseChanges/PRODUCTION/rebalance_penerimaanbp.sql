-- ============================================================================
-- rebalance_penerimaanbp.sql
--
-- Rekonsiliasi & perbaikan Penerimaan Barang Produksi per RENTANG TANGGAL.
--
--   sc_trx.fn_recon_penerimaanbp(p_date_from date [, p_date_to date]) -> READ-ONLY
--   sc_trx.sp_fix_recon_penerimaanbp(p_date_from date, p_dryrun boolean) -> perbaikan
--
-- p_date_from = tanggal AWAL (docdate) yang dicek; batas akhir = HARI INI.
-- Contoh : CALL sc_trx.sp_fix_recon_penerimaanbp(to_date('20261201','YYYYMMDD'));
--          CALL sc_trx.sp_fix_recon_penerimaanbp(to_date('20261201','YYYYMMDD'), true); -- dry run
--
-- Yang diperiksa/diperbaiki:
--   1. HARGA        : detail.harga vs workingorder_bom_mst.ttlprice/buildfor
--   2. NILAI        : detail.nilai vs qty x harga
--   3. TRANSAKSI_DT : transaction_dt (WORECV) vs detail
--   4. STOK         : stkblc.totalcost vs nilai detail
--   5. JURNAL       : total POSTED vs total nilai detail
--   6. JURNAL_BALANCE / JURNAL_GANDA
--   7. AVGCOST      : refresh stkblc_avgcost item terdampak
--
-- CATATAN
--   - File ini HANYA teks SQL. Pembuatan function/procedure adalah DDL;
--     jalankan sendiri oleh DBA (tidak dieksekusi otomatis oleh tool).
--   - Uji dulu di DB salinan. Prosedur TIDAK COMMIT; caller yang mengatur.
--   - fn_recon aman dipanggil kapan saja (read-only).
-- ============================================================================

-- ---------------------------------------------------------------------------
-- 1) Harga acuan satu baris BP (ttlprice / buildfor)
-- ---------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_trx.fn_bp_expected_harga(p_docno text, p_idbarang text)
RETURNS numeric
LANGUAGE sql
STABLE
AS $$
    SELECT b.ttlprice / NULLIF(b.buildfor, 0)
      FROM sc_trx.penerimaanbp_mst m
      JOIN sc_trx.workingorder_bom_mst b
        ON BTRIM(b.docref)        = BTRIM(m.wono)
       AND BTRIM(b.idbarang_jadi) = BTRIM(p_idbarang)
     WHERE BTRIM(m.docno) = BTRIM(p_docno)
       AND NULLIF(b.buildfor, 0) IS NOT NULL
     ORDER BY b.docno
     LIMIT 1
$$;

-- ---------------------------------------------------------------------------
-- 2) Daftar selisih per tanggal (READ-ONLY)
-- ---------------------------------------------------------------------------
DROP FUNCTION IF EXISTS sc_trx.fn_recon_penerimaanbp(date);
DROP FUNCTION IF EXISTS sc_trx.fn_recon_penerimaanbp(date, date);

CREATE OR REPLACE FUNCTION sc_trx.fn_recon_penerimaanbp(
    p_date_from date,
    p_date_to   date DEFAULT CURRENT_DATE
)
RETURNS TABLE (
    docno        text,
    idbarang     text,
    jenis        text,
    nilai_now    numeric,
    nilai_should numeric,
    selisih      numeric
)
LANGUAGE sql
STABLE
AS $$
    WITH d AS (
        SELECT BTRIM(dt.docno)    AS docno,
               BTRIM(dt.idbarang) AS idbarang,
               dt.qty, dt.harga, dt.nilai,
               sc_trx.fn_bp_expected_harga(dt.docno, dt.idbarang) AS h
          FROM sc_trx.penerimaanbp_dtl dt
          JOIN sc_trx.penerimaanbp_mst m
            ON BTRIM(m.docno) = BTRIM(dt.docno)
         WHERE m.docdate::date BETWEEN p_date_from AND p_date_to
    )
    SELECT d.docno, d.idbarang, 'HARGA'::text, d.harga, ROUND(d.h, 4),
           ROUND(d.harga - ROUND(d.h, 4), 4)
      FROM d
     WHERE d.h IS NOT NULL
       AND ROUND(d.harga - ROUND(d.h, 4), 4) IS DISTINCT FROM 0

    UNION ALL
    SELECT d.docno, d.idbarang, 'NILAI'::text, d.nilai, ROUND(d.qty * ROUND(d.h, 4), 2),
           ROUND(d.nilai - ROUND(d.qty * ROUND(d.h, 4), 2), 2)
      FROM d
     WHERE d.h IS NOT NULL
       AND ROUND(d.nilai - ROUND(d.qty * ROUND(d.h, 4), 2), 2) IS DISTINCT FROM 0

    UNION ALL
    SELECT BTRIM(dt.docno), BTRIM(dt.idbarang), 'TRANSAKSI_DT'::text,
           COALESCE(t.nilai, 0), dt.nilai, ROUND(COALESCE(t.nilai, 0) - dt.nilai, 2)
      FROM sc_trx.penerimaanbp_dtl dt
      JOIN sc_trx.penerimaanbp_mst m ON BTRIM(m.docno) = BTRIM(dt.docno)
      LEFT JOIN sc_trx.transaction_dt t
             ON BTRIM(t.docno) = BTRIM(dt.docno)
            AND BTRIM(t.source_uniqueid) = BTRIM(dt.uniqueid)
            AND BTRIM(t.doctype) = 'PENERIMAANBP'
     WHERE m.docdate::date BETWEEN p_date_from AND p_date_to
       AND (t.uniqueid IS NULL
            OR ROUND(COALESCE(t.harga, 0) - dt.harga, 4) IS DISTINCT FROM 0
            OR ROUND(COALESCE(t.nilai, 0) - dt.nilai, 2) IS DISTINCT FROM 0)

    UNION ALL
    SELECT BTRIM(dt.docno), BTRIM(dt.idbarang), 'STOK'::text,
           COALESCE(s.totalcost, 0), dt.nilai, ROUND(COALESCE(s.totalcost, 0) - dt.nilai, 2)
      FROM sc_trx.penerimaanbp_dtl dt
      JOIN sc_trx.penerimaanbp_mst m ON BTRIM(m.docno) = BTRIM(dt.docno)
      LEFT JOIN sc_trx.stkblc s
             ON BTRIM(s.docno) = BTRIM(dt.docno)
            AND BTRIM(s.source_uniqueid) = BTRIM(dt.uniqueid)
            AND BTRIM(s.doctype) = 'PENERIMAANBP'
     WHERE m.docdate::date BETWEEN p_date_from AND p_date_to
       AND (s.uniqueid IS NULL
            OR ROUND(COALESCE(s.totalcost, 0) - dt.nilai, 2) IS DISTINCT FROM 0)

    UNION ALL
    SELECT BTRIM(m.docno), ''::text, 'JURNAL'::text,
           COALESCE(SUM(h2.total_debet), 0), COALESCE(MAX(dtl.nilai), 0),
           ROUND(COALESCE(SUM(h2.total_debet), 0) - COALESCE(MAX(dtl.nilai), 0), 2)
      FROM sc_trx.penerimaanbp_mst m
      LEFT JOIN sc_trx.jurnal_hd h2
             ON BTRIM(h2.docno) = BTRIM(m.docno)
            AND BTRIM(h2.status) = 'POSTED'
      LEFT JOIN LATERAL (
            SELECT SUM(x.nilai) AS nilai
              FROM sc_trx.penerimaanbp_dtl x
             WHERE BTRIM(x.docno) = BTRIM(m.docno)) dtl ON TRUE
     WHERE m.docdate::date BETWEEN p_date_from AND p_date_to
     GROUP BY m.docno
    HAVING ROUND(COALESCE(SUM(h2.total_debet), 0) - COALESCE(MAX(dtl.nilai), 0), 2) IS DISTINCT FROM 0

    UNION ALL
    SELECT BTRIM(h.docno), ''::text, 'JURNAL_BALANCE'::text,
           h.total_debet, h.total_kredit, ROUND(h.total_debet - h.total_kredit, 2)
      FROM sc_trx.jurnal_hd h
      JOIN sc_trx.penerimaanbp_mst m ON BTRIM(m.docno) = BTRIM(h.docno)
     WHERE m.docdate::date BETWEEN p_date_from AND p_date_to
       AND BTRIM(h.status) = 'POSTED'
       AND ROUND(h.total_debet - h.total_kredit, 2) IS DISTINCT FROM 0

    UNION ALL
    SELECT BTRIM(h.docno), ''::text, 'JURNAL_GANDA'::text,
           COUNT(*)::numeric, 1::numeric, (COUNT(*) - 1)::numeric
      FROM sc_trx.jurnal_hd h
      JOIN sc_trx.penerimaanbp_mst m ON BTRIM(m.docno) = BTRIM(h.docno)
     WHERE m.docdate::date BETWEEN p_date_from AND p_date_to
       AND BTRIM(h.status) = 'POSTED'
     GROUP BY h.docno
    HAVING COUNT(*) IS DISTINCT FROM 1
$$;

-- ---------------------------------------------------------------------------
-- 3) Prosedur perbaikan per tanggal (repost + refresh avg cost)
--    Tidak melakukan COMMIT; caller yang mengatur transaksi.
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sc_trx.sp_fix_recon_penerimaanbp(date);
DROP PROCEDURE IF EXISTS sc_trx.sp_fix_recon_penerimaanbp(date, boolean);
DROP PROCEDURE IF EXISTS sc_trx.sp_fix_recon_penerimaanbp(date, boolean, date);
DROP PROCEDURE IF EXISTS sc_trx.sp_fix_recon_penerimaanbp(date, text, boolean);
DROP PROCEDURE IF EXISTS sc_trx.sp_fix_recon_penerimaanbp(date, text, boolean, date);

CREATE OR REPLACE PROCEDURE sc_trx.sp_fix_recon_penerimaanbp(
    p_date_from date,
    p_dryrun    boolean DEFAULT false
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_doc      record;
    v_uid      record;
    v_n        integer := 0;
    v_review   integer := 0;
    v_detail   integer := 0;
    v_docs     integer := 0;
    v_avg_upd  integer := 0;
    v_avg_ins  integer := 0;
    v_sisa     integer := 0;
    v_ringkas  text := '';
    v_review_t text := '';
BEGIN
    IF p_date_from IS NULL THEN
        RAISE EXCEPTION 'Parameter tanggal awal (p_date_from) wajib diisi.';
    END IF;

    IF p_date_from > CURRENT_DATE THEN
        RAISE EXCEPTION 'Tanggal awal (%) melebihi hari ini (%).', p_date_from, CURRENT_DATE;
    END IF;

    /* 1) Dokumen yang BISA diperbaiki
          (JURNAL_GANDA / JURNAL_BALANCE hanya dilaporkan) */
    DROP TABLE IF EXISTS tmp_bp_review_doc;
    CREATE TEMP TABLE tmp_bp_review_doc AS
    SELECT DISTINCT r.docno, r.jenis
      FROM sc_trx.fn_recon_penerimaanbp(p_date_from) r
     WHERE r.jenis IN ('JURNAL_GANDA','JURNAL_BALANCE')
       AND COALESCE(r.docno, '') IS DISTINCT FROM '';

    DROP TABLE IF EXISTS tmp_bp_fix_doc;
    CREATE TEMP TABLE tmp_bp_fix_doc AS
    SELECT DISTINCT r.docno
      FROM sc_trx.fn_recon_penerimaanbp(p_date_from) r
     WHERE r.jenis IN ('HARGA','NILAI','TRANSAKSI_DT','STOK','JURNAL')
       AND COALESCE(r.docno, '') IS DISTINCT FROM ''
       AND r.docno NOT IN (SELECT docno FROM tmp_bp_review_doc);

    SELECT COUNT(*) INTO v_n FROM tmp_bp_fix_doc;

    SELECT COUNT(DISTINCT docno) INTO v_review FROM tmp_bp_review_doc;

    SELECT string_agg(r.docno || '(' || r.jenis || ')', ', ')
      INTO v_review_t
      FROM (SELECT DISTINCT docno, jenis FROM tmp_bp_review_doc) r;

    SELECT string_agg(x.jenis || '=' || x.cnt, ', ' ORDER BY x.jenis)
      INTO v_ringkas
      FROM (SELECT r.jenis, COUNT(*) AS cnt
              FROM sc_trx.fn_recon_penerimaanbp(p_date_from) r
             WHERE r.jenis IN ('HARGA','NILAI','TRANSAKSI_DT','STOK','JURNAL')
             GROUP BY r.jenis) x;

    RAISE NOTICE 'Sejak % s.d. hari ini : dokumen perlu diperbaiki = %, perlu review manual = %', p_date_from, v_n, v_review;

    IF v_ringkas IS NOT NULL THEN
        RAISE NOTICE 'Rincian selisih: %', v_ringkas;
    END IF;

    IF v_review > 0 THEN
        RAISE NOTICE 'Perlu review manual (tidak diproses otomatis): %', v_review_t;
    END IF;

    /* 2) Tidak ada yang salah -> berhenti tanpa mengubah apa pun */
    IF v_n = 0 THEN
        RAISE NOTICE 'TIDAK ADA DATA YANG DIUPDATE. Data sejak % s.d. hari ini sudah benar.', p_date_from;
        RETURN;
    END IF;

    IF p_dryrun THEN
        RAISE NOTICE 'DRY RUN: % dokumen akan diproses (sejak %): %', v_n, p_date_from,
            (SELECT string_agg(docno, ', ') FROM tmp_bp_fix_doc);
        RETURN;
    END IF;

    -- a) perbaiki harga & nilai detail
    UPDATE sc_trx.penerimaanbp_dtl d
       SET harga = ROUND(mp.h, 4),
           nilai = ROUND(d.qty * ROUND(mp.h, 4), 2)
      FROM (
            SELECT BTRIM(x.docno)    AS docno,
                   BTRIM(x.idbarang) AS idbarang,
                   sc_trx.fn_bp_expected_harga(x.docno, x.idbarang) AS h
              FROM sc_trx.penerimaanbp_dtl x
              JOIN sc_trx.penerimaanbp_mst m ON BTRIM(m.docno) = BTRIM(x.docno)
             WHERE m.docdate::date BETWEEN p_date_from AND CURRENT_DATE
           ) mp
     WHERE BTRIM(d.docno)    = mp.docno
       AND BTRIM(d.idbarang) = mp.idbarang
       AND mp.h IS NOT NULL
       AND BTRIM(d.docno) IN (SELECT docno FROM tmp_bp_fix_doc)
       AND ROUND(d.harga - ROUND(mp.h, 4), 4) IS DISTINCT FROM 0;

    GET DIAGNOSTICS v_detail = ROW_COUNT;
    RAISE NOTICE 'Harga/nilai detail diupdate: % baris', v_detail;

    -- b) repost per dokumen (delete transaction_dt -> sync ulang)
    FOR v_doc IN SELECT docno FROM tmp_bp_fix_doc ORDER BY docno LOOP
        DELETE FROM sc_trx.transaction_dt
         WHERE BTRIM(docno) = v_doc.docno
           AND BTRIM(doctype) = 'PENERIMAANBP';

        FOR v_uid IN
            SELECT BTRIM(uniqueid) AS uid
              FROM sc_trx.penerimaanbp_dtl
             WHERE BTRIM(docno) = v_doc.docno
             ORDER BY idurut
        LOOP
            PERFORM sc_trx.fn_sync_penerimaanbp_dtl_to_transaction(v_doc.docno, v_uid.uid);
        END LOOP;

        v_docs := v_docs + 1;
    END LOOP;

    RAISE NOTICE 'Dokumen direpost: % dokumen', v_docs;

    -- c) refresh avg cost item terdampak
    DROP TABLE IF EXISTS tmp_avg_new;
    CREATE TEMP TABLE tmp_avg_new AS
    SELECT BTRIM(s.idbarang)            AS idbarang,
           BTRIM(s.idlocation)          AS idlocation,
           COALESCE(BTRIM(s.batch), '') AS batch,
           SUM(COALESCE(s.qty_in, 0) - COALESCE(s.qty_out, 0)) AS qty,
           SUM(CASE
                   WHEN COALESCE(s.qty_in, 0) IS DISTINCT FROM 0 THEN COALESCE(s.totalcost, 0)
                   WHEN COALESCE(s.qty_out, 0) IS DISTINCT FROM 0 THEN -COALESCE(s.totalcost, 0)
                   ELSE 0
               END) AS total_value
      FROM sc_trx.stkblc s
     WHERE BTRIM(s.idbarang) IN (
            SELECT DISTINCT BTRIM(d.idbarang)
              FROM sc_trx.penerimaanbp_dtl d
             WHERE BTRIM(d.docno) IN (SELECT docno FROM tmp_bp_fix_doc))
     GROUP BY 1, 2, 3;

    UPDATE sc_trx.stkblc_avgcost a
       SET qty         = t.qty,
           total_value = t.total_value,
           avg_cost    = CASE WHEN t.qty IS DISTINCT FROM 0
                              THEN ROUND(t.total_value / t.qty, 4)
                              ELSE a.avg_cost END
      FROM tmp_avg_new t
     WHERE BTRIM(a.idbarang)   = t.idbarang
       AND BTRIM(a.idlocation) = t.idlocation
       AND COALESCE(BTRIM(a.batch), '') = t.batch;

    GET DIAGNOSTICS v_avg_upd = ROW_COUNT;

    INSERT INTO sc_trx.stkblc_avgcost (idbarang, idlocation, batch, qty, total_value, avg_cost, unit)
    SELECT t.idbarang, t.idlocation, t.batch, t.qty, t.total_value,
           CASE WHEN t.qty IS DISTINCT FROM 0 THEN ROUND(t.total_value / t.qty, 4) ELSE 0 END,
           ''
      FROM tmp_avg_new t
     WHERE NOT EXISTS (
            SELECT 1
              FROM sc_trx.stkblc_avgcost a
             WHERE BTRIM(a.idbarang)   = t.idbarang
               AND BTRIM(a.idlocation) = t.idlocation
               AND COALESCE(BTRIM(a.batch), '') = t.batch);

    GET DIAGNOSTICS v_avg_ins = ROW_COUNT;
    RAISE NOTICE 'Avg cost: % baris diupdate, % baris ditambah', v_avg_upd, v_avg_ins;

    SELECT COUNT(*)
      INTO v_sisa
      FROM sc_trx.fn_recon_penerimaanbp(p_date_from) r
     WHERE r.jenis IN ('HARGA','NILAI','TRANSAKSI_DT','STOK','JURNAL');

    IF v_sisa = 0 THEN
        RAISE NOTICE 'SELESAI (%): detail diupdate=%, dokumen direpost=%, avgcost diupdate=%, avgcost ditambah=%. Semua selisih sejak % s.d. hari ini sudah 0.',
            CURRENT_USER, v_detail, v_docs, v_avg_upd, v_avg_ins, p_date_from;
    ELSE
        RAISE WARNING 'Masih ada % selisih setelah perbaikan (sejak % s.d. hari ini). Perlu diperiksa manual.', v_sisa, p_date_from;
    END IF;
END $$;

-- ============================================================================
-- CONTOH PEMAKAIAN
-- ============================================================================
-- 1) Lihat selisih (read-only):
--    SELECT * FROM sc_trx.fn_recon_penerimaanbp(DATE '2026-12-01');              -- s.d. hari ini
-- SELECT * FROM sc_trx.fn_recon_penerimaanbp(DATE '2026-12-01', DATE '2026-12-31');
--
-- 2) Uji tanpa mengubah (dry run):
--    CALL sc_trx.sp_fix_recon_penerimaanbp(DATE '2026-12-01', true);   -- dry run, s.d. hari ini
--
-- 3) Perbaiki (dalam transaksi; cek NOTICE lalu COMMIT/ROLLBACK):
--    BEGIN;
--    CALL sc_trx.sp_fix_recon_penerimaanbp(DATE '2026-12-01');         -- perbaiki, s.d. hari ini
--    SELECT * FROM sc_trx.fn_recon_penerimaanbp(DATE '2026-12-01');              -- s.d. hari ini
-- SELECT * FROM sc_trx.fn_recon_penerimaanbp(DATE '2026-12-01', DATE '2026-12-31');  -- harus kosong
--    COMMIT;   -- atau ROLLBACK;
--
-- 4) Kalau parameter berupa YYYYMMDD:
--    SELECT * FROM sc_trx.fn_recon_penerimaanbp(to_date('20261201','YYYYMMDD'));
--
-- CATATAN
--   - AMAN DIJALANKAN BERULANG (idempotent). Pada pemanggilan kedua dst,
--     daftar dokumen bermasalah = 0 sehingga prosedur berhenti TANPA DML dan
--     hanya mengeluarkan pesan:
--       "TIDAK ADA DATA YANG DIUPDATE. Data tanggal ... sudah benar."
--   - Hanya dokumen dengan selisih yang diproses; data yang sudah benar
--     tidak disentuh (WHERE ... IS DISTINCT FROM 0).
--   - Pesan yang dikeluarkan saat ada perbaikan:
--       Tanggal ... : dokumen perlu diperbaiki = N, perlu review manual = M
--       Rincian selisih: HARGA=n, NILAI=n, TRANSAKSI_DT=n, STOK=n, JURNAL=n
--       Harga/nilai detail diupdate: N baris
--       Dokumen direpost: N dokumen
--       Avg cost: N baris diupdate, M baris ditambah
--       SELESAI oleh <user>: detail diupdate=..., dokumen direpost=...,
--       avgcost diupdate=..., avgcost ditambah=... Semua selisih ... sudah 0.
--   - JURNAL_GANDA / JURNAL_BALANCE hanya DILAPORKAN (tidak diproses otomatis;
--     tidak memengaruhi idempotensi karena tidak masuk daftar perbaikan).
--   - Perubahan harga/nilai dokumen lama mengubah nilai persediaan periode tsb;
--     pastikan periode tidak TUTUP dan sudah disetujui accounting.
--   - Uji dulu di DB salinan: pembuatan function/procedure adalah DDL.
-- ============================================================================
