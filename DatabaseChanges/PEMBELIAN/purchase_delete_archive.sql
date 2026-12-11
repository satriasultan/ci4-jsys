/* ============================================================================
   ARSIP HAPUS DOKUMEN PEMBELIAN (HARD DELETE)
   Menu: PP (I.P.A.1), VOID PP (I.P.A.2), PO (I.P.A.3), VOID PO (I.P.A.4)
   ----------------------------------------------------------------------------
   Dibuat OTOMATIS mengikuti struktur tabel sumber (LIKE ... INCLUDING DEFAULTS)
   sehingga nama/tipe kolom tidak mungkin salah.

   Tambahan kolom pada setiap tabel arsip:
     archive_id  BIGSERIAL  (PK)
     deletedby   VARCHAR(50)
     deleteddate TIMESTAMP

   CATATAN
   - Skrip ini hanya MEMBUAT tabel arsip baru.
   - Tidak mengubah tabel/trigger/fungsi yang sudah berjalan.
   - Jalankan manual oleh admin. Bila belum dijalankan, aplikasi memberi pesan
     "Tabel arsip belum tersedia" dan TIDAK menghapus data apa pun.
   ============================================================================ */

/* ---------- PP (PERMINTAAN PEMBELIAN) ---------- */
CREATE TABLE IF NOT EXISTS sc_his.pp_del_mst (LIKE sc_trx.pp INCLUDING DEFAULTS);
ALTER TABLE sc_his.pp_del_mst
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_pp_dm_docno ON sc_his.pp_del_mst (docno);

CREATE TABLE IF NOT EXISTS sc_his.pp_del_dtl (LIKE sc_trx.pp_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.pp_del_dtl
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_pp_dd_docno ON sc_his.pp_del_dtl (docno);

/* ---------- VOID PP ---------- */
CREATE TABLE IF NOT EXISTS sc_his.voidpp_del_mst (LIKE sc_trx.voidpp INCLUDING DEFAULTS);
ALTER TABLE sc_his.voidpp_del_mst
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_vpp_dm_docno ON sc_his.voidpp_del_mst (docno);

CREATE TABLE IF NOT EXISTS sc_his.voidpp_del_dtl (LIKE sc_trx.voidpp_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.voidpp_del_dtl
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_vpp_dd_docno ON sc_his.voidpp_del_dtl (docno);

/* ---------- PO (PURCHASE ORDER) ---------- */
CREATE TABLE IF NOT EXISTS sc_his.po_del_mst (LIKE sc_trx.po INCLUDING DEFAULTS);
ALTER TABLE sc_his.po_del_mst
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_po_dm_docno ON sc_his.po_del_mst (docno);

CREATE TABLE IF NOT EXISTS sc_his.po_del_dtl (LIKE sc_trx.po_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.po_del_dtl
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_po_dd_docno ON sc_his.po_del_dtl (docno);

/* ---------- VOID PO ---------- */
CREATE TABLE IF NOT EXISTS sc_his.voidpo_del_mst (LIKE sc_trx.voidpo INCLUDING DEFAULTS);
ALTER TABLE sc_his.voidpo_del_mst
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_vpo_dm_docno ON sc_his.voidpo_del_mst (docno);

CREATE TABLE IF NOT EXISTS sc_his.voidpo_del_dtl (LIKE sc_trx.voidpo_dtl INCLUDING DEFAULTS);
ALTER TABLE sc_his.voidpo_del_dtl
    ADD COLUMN IF NOT EXISTS archive_id  BIGSERIAL PRIMARY KEY,
    ADD COLUMN IF NOT EXISTS deletedby   VARCHAR(50),
    ADD COLUMN IF NOT EXISTS deleteddate TIMESTAMP;
CREATE INDEX IF NOT EXISTS ix_vpo_dd_docno ON sc_his.voidpo_del_dtl (docno);

COMMENT ON TABLE sc_his.pp_del_mst     IS 'Arsip header PP yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.pp_del_dtl     IS 'Arsip detail PP yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.voidpp_del_mst IS 'Arsip header VOID PP yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.voidpp_del_dtl IS 'Arsip detail VOID PP yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.po_del_mst     IS 'Arsip header PO yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.po_del_dtl     IS 'Arsip detail PO yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.voidpo_del_mst IS 'Arsip header VOID PO yang dihapus (hard delete)';
COMMENT ON TABLE sc_his.voidpo_del_dtl IS 'Arsip detail VOID PO yang dihapus (hard delete)';
