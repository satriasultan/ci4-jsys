/* ==========================================================================
   JSYS ERP
   IMPORT MATERIAL RELEASE (I.R.A.8) VIA EXCEL / CSV
   Schema : sc_im
   Tabel  : sc_im.materialrelease_mst_imp  (header)
            sc_im.materialrelease_dtl_imp  (detail — yang diimport)

   Padanan struktur: sc_tmp.materialrelease_mst / sc_tmp.materialrelease_dtl
   ==========================================================================

   Prompt requirement:

   buatkan mekanisme import data modul material release di menu
   http://localhost/ci4-jsys/production/trans/materialrelease
   tambahkan menu "Import Data" dibawah "Input" button dropdown lalu redirect ke url

   http://localhost/ci4-jsys/production/trans/import_materialrelease

   - Template CSV : assets/files/template_import_jaccounting/
                    template_import_materialrelease.csv
   - Staging      : sc_im.materialrelease_mst_imp / sc_im.materialrelease_dtl_imp
   - Validasi     : WO / BOM / barang jadi / build for harus sesuai,
                    idbarang + nama barang + satuan harus sesuai master,
                    stok per gudang (+ batch bila batch ada) dan tanggal harus
                    cukup, periode tutup diblokir, nomor dokumen tidak boleh
                    dobel terhadap sc_trx.materialrelease_mst / _dtl.
   - Final        : aplikasi menulis draft sc_tmp.materialrelease_mst / _dtl
                    (status E) lalu E -> F sehingga trigger existing
                    sc_tmp.tr_tmp_materialrelease_mst() memposting ke
                    sc_trx.materialrelease_mst / _dtl + transaction_dt WOISSU.
                    Trigger TIDAK diubah oleh patch ini.

   Prinsip:
   - Patch ini HANYA membuat tabel staging + index + view bantu.
   - Tidak membuat / mengubah trigger, function, maupun tabel sc_tmp/sc_trx.
   - Rerun-safe: CREATE TABLE IF NOT EXISTS, CREATE OR REPLACE VIEW.
   - Header staging diisi oleh aplikasi (tidak memakai trigger sinkronisasi),
     sehingga tidak ada trigger baru yang dipasang pada tabel staging.
   ========================================================================== */


CREATE SCHEMA IF NOT EXISTS sc_im;


/* ==========================================================================
   1. TABEL HEADER IMPORT
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.materialrelease_mst_imp
(
    idurut              BIGSERIAL PRIMARY KEY,

    docno               VARCHAR(30) NOT NULL,
    doctype             VARCHAR(20) DEFAULT 'materialrelease',
    cabang              VARCHAR(30) DEFAULT '',
    pemohon             VARCHAR(100) DEFAULT '',
    docdate             VARCHAR(20) DEFAULT '',
    idlocation          VARCHAR(12) DEFAULT '',
    nmlocation          VARCHAR(50) DEFAULT '',
    woeno               VARCHAR(30) DEFAULT '',
    wono                VARCHAR(30) DEFAULT '',
    bomno               VARCHAR(30) DEFAULT '',
    idbarang_jadi       VARCHAR(50) DEFAULT '',
    nmbarang_jadi       TEXT,
    buildfor            NUMERIC(18,2) DEFAULT 0,
    buildunit           VARCHAR(30) DEFAULT '',
    batchno             VARCHAR(50) DEFAULT '',
    bagian              VARCHAR(30) DEFAULT '',
    keterangan          TEXT,
    status              CHAR(6) DEFAULT 'E',
    total_item          INTEGER NOT NULL DEFAULT 0,
    source_row          INTEGER,

    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE);



/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.materialrelease_dtl_imp
(
    id                  BIGSERIAL PRIMARY KEY,

    docno               VARCHAR(30) NOT NULL,
    idurut_view         INTEGER,
    source_row          INTEGER,

    idbarang            VARCHAR(50) DEFAULT '',
    nmbarang            TEXT,
    unit                VARCHAR(20) DEFAULT '',
    qty                 NUMERIC(18,4) DEFAULT 0,
    spec                VARCHAR(100) DEFAULT '',
    description         TEXT,
    issub               CHAR(6) DEFAULT 'F',
    doctype_detail      VARCHAR(20) DEFAULT 'MATERIAL',
    idbarang_bom        VARCHAR(50) DEFAULT '',
    status              CHAR(6) DEFAULT 'E',
    harga               NUMERIC(18,6) DEFAULT 0,

    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    iduniq              TEXT,

    CONSTRAINT uq_mr_dtl_imp UNIQUE (docno, iduniq)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_mr_mst_imp_docno
    ON sc_im.materialrelease_mst_imp(docno);

CREATE INDEX IF NOT EXISTS idx_mr_dtl_imp_docno
    ON sc_im.materialrelease_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_mr_dtl_imp_idbarang
    ON sc_im.materialrelease_dtl_imp(idbarang);

CREATE INDEX IF NOT EXISTS idx_mr_dtl_imp_iduniq
    ON sc_im.materialrelease_dtl_imp(iduniq);


/* ==========================================================================
   4. VIEW BANTU KROSCEK IMPORT
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_materialrelease_import AS
SELECT
    h.docno,
    h.docdate,
    h.cabang,
    h.idlocation,
    h.nmlocation,
    h.woeno,
    h.wono,
    h.bomno,
    h.idbarang_jadi,
    h.nmbarang_jadi,
    h.buildfor,
    h.buildunit,
    h.batchno,
    h.bagian,
    h.keterangan          AS keterangan_header,
    h.status              AS header_status,
    h.total_item,

    d.idurut_view,
    d.source_row,
    d.idbarang,
    d.nmbarang,
    d.unit,
    d.doctype_detail,
    d.qty,
    d.spec,
    d.description,
    d.harga,
    d.status              AS detail_status
FROM sc_im.materialrelease_mst_imp h
LEFT JOIN sc_im.materialrelease_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno);


/* ==========================================================================
   5. VERIFIKASI
   ========================================================================== */

/* 5.1 Header staging */
SELECT docno, cabang, docdate, idlocation, woeno, wono, bomno,
       idbarang_jadi, buildfor, bagian, total_item, status, inputby
FROM sc_im.materialrelease_mst_imp
ORDER BY docno;

/* 5.2 Detail staging */
SELECT docno, idurut_view, idbarang, nmbarang, doctype_detail,
       qty, unit, spec, harga
FROM sc_im.materialrelease_dtl_imp
ORDER BY docno, COALESCE(idurut_view, 0), id;

/* 5.3 Konsistensi total_item vs jumlah detail */
SELECT h.docno, h.total_item,
       COUNT(d.id) AS detail_count,
       CASE WHEN h.total_item = COUNT(d.id) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.materialrelease_mst_imp h
LEFT JOIN sc_im.materialrelease_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
GROUP BY h.docno, h.total_item
ORDER BY h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Jalankan script ini SEKALI sebelum memakai menu Import Data Material
     Release. Tanpa tabel staging, halaman import menampilkan pesan bahwa
     tabel staging belum tersedia (tidak error fatal).
   - Import hanya menulis ke sc_im. Pemindahan ke sc_trx dilakukan saat
     "Simpan Final" melalui draft sc_tmp + trigger yang SUDAH ADA.
   - Jangan mengubah trigger sc_tmp.tr_tmp_materialrelease_mst().
   - Hapus staging otomatis dilakukan aplikasi setelah simpan final sukses:
       DELETE FROM sc_im.materialrelease_dtl_imp WHERE BTRIM(docno) IN (...);
       DELETE FROM sc_im.materialrelease_mst_imp WHERE BTRIM(docno) IN (...);
   ========================================================================== */
