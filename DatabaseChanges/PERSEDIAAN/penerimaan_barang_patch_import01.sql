/* ==========================================================================
   JSYS ERP
   IMPORT PENERIMAAN BARANG (PNM) VIA EXCEL
   Schema : sc_im
   Tabel  : sc_im.pnm_brng_mst_imp  (header)
            sc_im.pnm_brng_dtl_imp  (detail — yang diimport)
   ==========================================================================

   Padanan struktur: sc_trx.pnm_brng_mst / sc_trx.pnm_brng_dtl
   (versi setelah PATCH 02, sudah ada kolom idurut_view)

   Prinsip:
   - Hanya 2 tabel.
   - Import cukup ke detail; header otomatis dibuat/di-refresh
     oleh trigger dari kombinasi unik (docno, cabang).
   - Tidak menyentuh sc_trx / sc_tmp.
   - Rerun-safe: CREATE TABLE IF NOT EXISTS, CREATE OR REPLACE,
     trigger dipasang dengan guard.
   ========================================================================== */


/* ==========================================================================
   1. TABEL HEADER IMPORT
   ==========================================================================
   Padanan sc_trx.pnm_brng_mst.
   Unik: (docno, cabang).
   ========================================================================== 
   
   CLine
   
   prompt 


buatkan mekanisme import data modul jurnal umum perkiraan di menu http://localhost:85/ci4-85/persediaan/trans/pnm_barang 
tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url

http://localhost:85/ci4-85/persediaan/trans/import_penerimaan_brg buatkan karena belum ada di routes, referensi http://localhost:85/ci4-85/ka/accounting/importdataJup detail staggingya
meniru docno bisa di klik header muncul detailnya

mekanisme importnya seperti biasa, template nya di C:\Users\fiki\Documents\UNTUK ANALISA121226\inq_penerimaan_brg_lengkap.xls

copy kan ke directory assets D:\XAMPP85\htdocs\ci4-85\assets\files\template_import_jaccounting dari C:\Users\fiki\Documents\UNTUK ANALISA121226\inq_penerimaan_brg_lengkap.xls untuk button unduh template dengan nama file yang sama.

gunakan tabel  sc_im.pnm_brng_dtl_imp,sc_im.pnm_brng_mst_imp, berikan validasi jika dokumen sudah ada di 

sc_trx.pnm_brng_dtl / sc_trx.pnm_brng_mst  jika docno sama, ada proses kroscek sebelum simpan final data yang nanti menambahkan data di sc_trx.pnm_brng_mst dan sc_trx.pnm_brng_dtl
pastikan juga ketika sudah klik simpan final dan selesai stagging

jangan berikan nama tabel di interface 

pastikan juga di sc_im dihapus setelah simpan final sukses ikuti alur trigger sc_trx.pnm_brng_dtl / sc_trx.pnm_brng_mst dan sc_tmpnya agar tidak salah

jangan ubah modul lain, tambahkan di md jika ada perubahan di script
      
   
   
   
   
   
   
*/

CREATE TABLE IF NOT EXISTS sc_im.pnm_brng_mst_imp
(
    idurut              BIGSERIAL PRIMARY KEY,

    docno               VARCHAR(30) NOT NULL,
    doctype             VARCHAR(20) DEFAULT 'PNMBRG',
    docdate             VARCHAR(20),
    docref              VARCHAR(30),
    cabang              VARCHAR(30),
    cabang_sent         VARCHAR(30),
    pemohon             VARCHAR(100),
    estpakai            VARCHAR(20),
    idlocation_from     VARCHAR(30),
    idlocation_to       VARCHAR(30),
    idlocation_transit  VARCHAR(30),
    status              CHAR(6) DEFAULT 'E',
    description         TEXT,

    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE,

    printby             VARCHAR(50),
    printdate           TIMESTAMP WITHOUT TIME ZONE,
    docnotmp            VARCHAR(30),

    idcostcenter        VARCHAR(10),

    total_item          INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT uq_pnm_brng_mst_imp
        UNIQUE (docno, cabang)
);


/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ==========================================================================
   Padanan sc_trx.pnm_brng_dtl (versi PATCH 02, termasuk idurut_view).
   Unik: (docno, iduniq).
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.pnm_brng_dtl_imp
(
    id                  BIGSERIAL PRIMARY KEY,

    idurut              INTEGER,
    idurut_view         INTEGER,

    docno               VARCHAR(30) NOT NULL,
    docref              VARCHAR(30),
    doctype             VARCHAR(20) DEFAULT 'PNMBRG',

    idbarang            VARCHAR(20),
    nmbarang            VARCHAR(150),
    unit                VARCHAR(20),

    qtystock            NUMERIC(18,2) DEFAULT 0,
    qty                 NUMERIC(18,2) DEFAULT 0,
    description         TEXT,
    status              CHAR(6) DEFAULT 'E',
    val                 NUMERIC(18,4) DEFAULT 0,
    valsum              NUMERIC(18,4) DEFAULT 0,

    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE,

    iduniq              TEXT,
    docnotmp            VARCHAR(30),

    idcostcenter        VARCHAR(10),
    batch               VARCHAR(100),
    idlocation          VARCHAR(10),
    idcoa               VARCHAR(20),

    CONSTRAINT uq_pnm_brng_dtl_imp
        UNIQUE (docno, iduniq)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_pnm_brng_dtl_imp_docno
    ON sc_im.pnm_brng_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_pnm_brng_dtl_imp_idbarang
    ON sc_im.pnm_brng_dtl_imp(idbarang);

CREATE INDEX IF NOT EXISTS idx_pnm_brng_dtl_imp_iduniq
    ON sc_im.pnm_brng_dtl_imp(iduniq);

CREATE INDEX IF NOT EXISTS idx_pnm_brng_mst_imp_docno
    ON sc_im.pnm_brng_mst_imp(docno);


/* ==========================================================================
   4. FUNCTION: REFRESH HEADER DARI DETAIL
   ==========================================================================
   Membuat / meng-update header per (docno, cabang) berdasarkan isi
   detail saat ini. Idempoten.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_pnm_brng_refresh_header(
    p_docno  VARCHAR,
    p_cabang VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
DECLARE
    v_total INTEGER;
BEGIN
    SELECT COUNT(*)
    INTO v_total
    FROM sc_im.pnm_brng_dtl_imp
    WHERE BTRIM(docno) = BTRIM(p_docno);

    IF v_total = 0 THEN
        DELETE FROM sc_im.pnm_brng_mst_imp
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND BTRIM(COALESCE(cabang, '')) = BTRIM(COALESCE(p_cabang, ''));
        RETURN;
    END IF;

    INSERT INTO sc_im.pnm_brng_mst_imp
    (
        docno, doctype, cabang, status, total_item,
        inputby, inputdate
    )
    VALUES
    (
        p_docno, 'PNMBRG', p_cabang, 'E', v_total,
        'IMPORT', CURRENT_TIMESTAMP
    )
    ON CONFLICT (docno, cabang)
    DO UPDATE SET
        total_item = EXCLUDED.total_item,
        updateby   = 'IMPORT',
        updatedate = CURRENT_TIMESTAMP;
END;
$$;


/* ==========================================================================
   5. TRIGGER: HEADER OTOMATIS DARI DETAIL
   ==========================================================================
   Setiap INSERT/UPDATE/DELETE di detail -> refresh header terkait.
   Cabang header default '' (bisa di-update manual).
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_pnm_brng_dtl_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_pnm_brng_refresh_header(NEW.docno, '');
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_pnm_brng_refresh_header(OLD.docno, '');
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_pnm_brng_dtl_imp_sync_header
    ON sc_im.pnm_brng_dtl_imp;

CREATE TRIGGER trg_pnm_brng_dtl_imp_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.pnm_brng_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_pnm_brng_dtl_sync_header();


/* ==========================================================================
   6. VIEW BANTU IMPORT
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_pnm_brng_import AS
SELECT
    d.idurut_view,
    d.docno,
    d.idbarang,
    d.nmbarang,
    d.unit,
    d.qty,
    d.val,
    d.valsum,
    d.batch,
    d.idlocation,
    d.idcostcenter,
    d.idcoa,
    d.status        AS detail_status,
    h.status        AS header_status,
    h.cabang,
    h.total_item
FROM sc_im.pnm_brng_dtl_imp d
LEFT JOIN sc_im.pnm_brng_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND BTRIM(COALESCE(h.cabang, '')) = '';


/* ==========================================================================
   7. CONTOH IMPORT DARI EXCEL
   ==========================================================================
   Import HANYA ke sc_im.pnm_brng_dtl_imp.
   Header otomatis dibuat oleh trigger.

   Kolom Excel yang diharapkan:
     docno | idurut_view | idbarang | nmbarang | unit | qty | val |
     batch | idlocation | idcostcenter | description

   iduniq wajib unik per (docno). Jika Excel tidak punya, isi otomatis
   dengan md5(docno || '|' || idurut_view).
   ========================================================================== */

INSERT INTO sc_im.pnm_brng_dtl_imp
(
    idurut, idurut_view, docno, doctype,
    idbarang, nmbarang, unit,
    qty, val, valsum,
    batch, idlocation,
    idcostcenter,
    description, status, iduniq
)
VALUES
(1, 1, 'PNM/2612/PT0001', 'PNMBRG',
 '01040401000066', 'CONSUMABLE PROSES POTONG', 'PCS',
 25, 936000, 23400000,
 '', '16401',
 'CC001',
 'Penerimaan sample QC', 'E',
 md5('PNM/2612/PT0001' || '|' || '1')),

(2, 2, 'PNM/2612/PT0001', 'PNMBRG',
 '01040403000077', 'CONSUMABLE PROSES POTONG', 'PCS',
 10, 545000, 5450000,
 '', '16401',
 'CC001',
 'Penerimaan sample QC', 'E',
 md5('PNM/2612/PT0001' || '|' || '2'))
ON CONFLICT (docno, iduniq)
DO UPDATE SET
    idurut_view  = EXCLUDED.idurut_view,
    idbarang     = EXCLUDED.idbarang,
    nmbarang     = EXCLUDED.nmbarang,
    unit         = EXCLUDED.unit,
    qty          = EXCLUDED.qty,
    val          = EXCLUDED.val,
    valsum       = EXCLUDED.valsum,
    batch        = EXCLUDED.batch,
    idlocation   = EXCLUDED.idlocation,
    idcostcenter = EXCLUDED.idcostcenter,
    description  = EXCLUDED.description,
    updateby     = 'IMPORT',
    updatedate   = CURRENT_TIMESTAMP;


/* ==========================================================================
   8. VERIFIKASI
   ========================================================================== */

/* 8.1 Header otomatis terbentuk */
SELECT
    docno, cabang, status, total_item, inputby, inputdate
FROM sc_im.pnm_brng_mst_imp
ORDER BY docno;

/* 8.2 Detail + header */
SELECT *
FROM sc_im.v_pnm_brng_import
ORDER BY docno, idurut_view;

/* 8.3 Konsistensi total_item vs count detail */
SELECT
    h.docno, h.cabang, h.total_item,
    COUNT(d.id) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.id) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.pnm_brng_mst_imp h
LEFT JOIN sc_im.pnm_brng_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
GROUP BY h.docno, h.cabang, h.total_item
ORDER BY h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Import cukup ke sc_im.pnm_brng_dtl_imp.
   - Header sc_im.pnm_brng_mst_imp dibuat/di-refresh otomatis.
   - Cabang header default '' (bisa di-update manual).
   - iduniq wajib unik per docno; jika Excel tidak menyediakan,
     gunakan md5(docno || '|' || idurut_view).
   - Tidak menyentuh sc_trx / sc_tmp.
   - Untuk memindahkan hasil import ke sc_trx, gunakan proses
     "posting" terpisah yang membaca sc_im lalu insert ke
     sc_trx.pnm_brng_mst / sc_trx.pnm_brng_dtl (di luar cakupan patch ini).
   ========================================================================== */