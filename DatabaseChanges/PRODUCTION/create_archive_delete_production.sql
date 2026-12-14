-- ============================================================================
-- create_archive_delete_production.sql
-- Tabel arsip untuk fitur HAPUS DOKUMEN PRODUKSI
--   WO (I.R.A.4), WOE (I.R.A.5), Material Release (I.R.A.8),
--   Penerimaan Barang Produksi (I.R.A.9), Biaya Produksi Non Material (I.R.A.10)
--
-- Jalankan SEKALI di database (prod & lokal) sebelum tombol Hapus dipakai.
-- Struktur kolom mengikuti tabel sumber (LIKE) + deletedby & deleteddate,
-- sehingga fungsi arsip di controller bisa menyalin semua kolom.
-- Aman diulang (IF NOT EXISTS).
-- ============================================================================

/* ---------- WORKING ORDER ---------- */
CREATE TABLE IF NOT EXISTS sc_his.workingorder_del_mst      (LIKE sc_trx.workingorder_mst     INCLUDING DEFAULTS);
CREATE TABLE IF NOT EXISTS sc_his.workingorder_bom_del_mst  (LIKE sc_trx.workingorder_bom_mst INCLUDING DEFAULTS);
CREATE TABLE IF NOT EXISTS sc_his.workingorder_bom_dtl_del  (LIKE sc_trx.workingorder_bom_dtl INCLUDING DEFAULTS);

ALTER TABLE sc_his.workingorder_del_mst     ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.workingorder_del_mst     ADD COLUMN IF NOT EXISTS deleteddate timestamp;
ALTER TABLE sc_his.workingorder_bom_del_mst ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.workingorder_bom_del_mst ADD COLUMN IF NOT EXISTS deleteddate timestamp;
ALTER TABLE sc_his.workingorder_bom_dtl_del ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.workingorder_bom_dtl_del ADD COLUMN IF NOT EXISTS deleteddate timestamp;

CREATE INDEX IF NOT EXISTS idx_wo_del_docno      ON sc_his.workingorder_del_mst (docno);
CREATE INDEX IF NOT EXISTS idx_wo_bom_del_docref ON sc_his.workingorder_bom_del_mst (docref);
CREATE INDEX IF NOT EXISTS idx_wo_bom_dtl_del_docref ON sc_his.workingorder_bom_dtl_del (docref);

/* ---------- WORK ORDER EXECUTION ---------- */
CREATE TABLE IF NOT EXISTS sc_his.woe_del (LIKE sc_trx.woe INCLUDING DEFAULTS);
ALTER TABLE sc_his.woe_del ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.woe_del ADD COLUMN IF NOT EXISTS deleteddate timestamp;
CREATE INDEX IF NOT EXISTS idx_woe_del_docno ON sc_his.woe_del (docno);

/* ---------- MATERIAL RELEASE ---------- */
CREATE TABLE IF NOT EXISTS sc_his.materialrelease_del_mst (LIKE sc_trx.materialrelease_mst INCLUDING DEFAULTS);
CREATE TABLE IF NOT EXISTS sc_his.materialrelease_del_dtl (LIKE sc_trx.materialrelease_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.materialrelease_del_mst ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.materialrelease_del_mst ADD COLUMN IF NOT EXISTS deleteddate timestamp;
ALTER TABLE sc_his.materialrelease_del_dtl ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.materialrelease_del_dtl ADD COLUMN IF NOT EXISTS deleteddate timestamp;
CREATE INDEX IF NOT EXISTS idx_mr_del_docno     ON sc_his.materialrelease_del_mst (docno);
CREATE INDEX IF NOT EXISTS idx_mr_dtl_del_docno ON sc_his.materialrelease_del_dtl (docno);

/* ---------- PENERIMAAN BARANG PRODUKSI ---------- */
CREATE TABLE IF NOT EXISTS sc_his.penerimaanbp_del_mst (LIKE sc_trx.penerimaanbp_mst INCLUDING DEFAULTS);
CREATE TABLE IF NOT EXISTS sc_his.penerimaanbp_del_dtl (LIKE sc_trx.penerimaanbp_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.penerimaanbp_del_mst ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.penerimaanbp_del_mst ADD COLUMN IF NOT EXISTS deleteddate timestamp;
ALTER TABLE sc_his.penerimaanbp_del_dtl ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.penerimaanbp_del_dtl ADD COLUMN IF NOT EXISTS deleteddate timestamp;
CREATE INDEX IF NOT EXISTS idx_bp_del_docno     ON sc_his.penerimaanbp_del_mst (docno);
CREATE INDEX IF NOT EXISTS idx_bp_dtl_del_docno ON sc_his.penerimaanbp_del_dtl (docno);

/* ---------- BIAYA PRODUKSI NON MATERIAL ---------- */
CREATE TABLE IF NOT EXISTS sc_his.bpnm_del_mst (LIKE sc_trx.bpnm_mst INCLUDING DEFAULTS);
CREATE TABLE IF NOT EXISTS sc_his.bpnm_del_dtl (LIKE sc_trx.bpnm_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.bpnm_del_mst ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.bpnm_del_mst ADD COLUMN IF NOT EXISTS deleteddate timestamp;
ALTER TABLE sc_his.bpnm_del_dtl ADD COLUMN IF NOT EXISTS deletedby varchar(50);
ALTER TABLE sc_his.bpnm_del_dtl ADD COLUMN IF NOT EXISTS deleteddate timestamp;
CREATE INDEX IF NOT EXISTS idx_bpnm_del_docno     ON sc_his.bpnm_del_mst (docno);
CREATE INDEX IF NOT EXISTS idx_bpnm_dtl_del_docno ON sc_his.bpnm_del_dtl (docno);

/* ---------- VERIFIKASI ---------- */
SELECT t AS tabel_arsip
  FROM unnest(ARRAY[
        'sc_his.workingorder_del_mst',
        'sc_his.workingorder_bom_del_mst',
        'sc_his.workingorder_bom_dtl_del',
        'sc_his.woe_del',
        'sc_his.materialrelease_del_mst',
        'sc_his.materialrelease_del_dtl',
        'sc_his.penerimaanbp_del_mst',
        'sc_his.penerimaanbp_del_dtl',
        'sc_his.bpnm_del_mst',
        'sc_his.bpnm_del_dtl'
      ]) AS t
 WHERE to_regclass(t) IS NOT NULL;
