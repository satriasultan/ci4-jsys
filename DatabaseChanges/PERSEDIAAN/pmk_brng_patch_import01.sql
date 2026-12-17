/* ==========================================================================
   JSYS ERP
   IMPORT PEMAKAIAN BARANG (PMK) VIA EXCEL
   Schema : sc_im
   Tabel  : sc_im.pmk_brng_mst_imp  (header)
            sc_im.pmk_brng_dtl_imp  (detail — yang diimport)
   ==========================================================================

   Padanan struktur: sc_trx.pmk_brng_mst / sc_trx.pmk_brng_dtl
   (versi setelah PATCH 02, sudah ada kolom idurut_view)

   Prinsip:
   - Hanya 2 tabel.
   - Import cukup ke detail; header otomatis dibuat/di-refresh
     oleh trigger dari kombinasi unik (docno, cabang).
   - Tidak menyentuh sc_trx / sc_tmp.
   - Rerun-safe: CREATE TABLE IF NOT EXISTS, CREATE OR REPLACE,
     trigger dipasang dengan guard.
   - Kolom yang tidak relevan untuk import (printby, docnotmp, dsb)
     tetap ada agar struktur padan, tetapi boleh NULL.
   ========================================================================== */


/* ==========================================================================
   1. TABEL HEADER IMPORT
   ==========================================================================
   Padanan sc_trx.pmk_brng_mst.
   Unik: (docno, cabang).
   
   
   
   CLine
   
   prompt 

buatkan mekanisme import data modul jurnal umum perkiraan di menu http://localhost:85/ci4-85/persediaan/trans/pmk_brng
tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url

http://localhost:85/ci4-85/persediaan/trans/import_pemakaian_brg buatkan karena belum ada di routes, referensi http://localhost:85/ci4-85/ka/accounting/importdataJup

mekanisme importnya seperti biasa, template nya di C:\Users\fiki\Documents\UNTUK ANALISA121226\inq_pemakaian_brg_lengkap.xlsx
lalu copy kan ke directory assets D:\XAMPP85\htdocs\ci4-85\assets\files\template_import_jaccounting untuk button unduh template dengan nama file yang sama.

gunakan tabel sc_im.pmk_brng_mst_imp dan sc_im.pmk_brng_dtl_imp, berikan validasi jika dokumen sudah ada di 

sc_trx.pmk_brng_dtl / sc_trx.pmk_brng_mst  jika docno sama, ada proses kroscek sebelum simpan final data yang nanti menambahkan data di sc_trx.pmk_brng_mst dan sc_trx.pmk_brng_dtl
pastikan juga ketika sudah klik simpan final dan selesai stagging data juga bisa masuk ke sc_trx.transactional_dt dan sc_trx.transactional_hd

jangan berikan nama tabel di interface 

pastikan juga di sc_im dihapus setelah simpan final sukses 

jangan ubah modul lain, tambahkan di md jika ada perubahan di script
   
   
   
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.pmk_brng_mst_imp
(
    idurut              BIGSERIAL PRIMARY KEY,

    docno               CHARACTER(30) NOT NULL,
    doctype             CHARACTER(20) DEFAULT 'PMKBRG',
    docdate             CHARACTER(20),
    docref              CHARACTER(30),
    cabang              CHARACTER(30),
    cabang_sent         CHARACTER(30),
    pemohon             CHARACTER(100),
    estpakai            CHARACTER(20),
    idlocation_from     CHARACTER(30),
    idlocation_to       CHARACTER(30),
    idlocation_transit  CHARACTER(30),
    status              CHARACTER(6) DEFAULT 'E',
    description         TEXT,

    inputby             VARCHAR(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE,

    printby             VARCHAR(50),
    printdate           TIMESTAMP WITHOUT TIME ZONE,
    docnotmp            CHARACTER(30),

    idcostcenter        CHARACTER(10),
    nmcostcenter        CHARACTER(100),

    total_item          INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT uq_pmk_brng_mst_imp
        UNIQUE (docno, cabang)
);


/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ==========================================================================
   Padanan sc_trx.pmk_brng_dtl (versi PATCH 02, termasuk idurut_view).
   Unik: (docno, iduniq).
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.pmk_brng_dtl_imp
(
    id                  BIGSERIAL PRIMARY KEY,

    idurut              INTEGER,
    idurut_view         INTEGER,

    docno               CHARACTER(30) NOT NULL,
    docref              CHARACTER(30),
    doctype             CHARACTER(20) DEFAULT 'PMKBRG',

    idbarang            CHARACTER(20),
    nmbarang            CHARACTER(150),
    unit                CHARACTER(20),

    qtystock            NUMERIC(18,2),
    qty                 NUMERIC(18,2),
    description         TEXT,
    status              CHARACTER(6) DEFAULT 'E',
    val                 NUMERIC(18,2),
    valsum              NUMERIC(18,2),

    inputby             CHARACTER(50),
    inputdate           TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby            CHARACTER(50),
    updatedate          TIMESTAMP WITHOUT TIME ZONE,

    iduniq              TEXT,
    docnotmp            CHARACTER(30),

    idcostcenter        CHARACTER(10),
    nmcostcenter        CHARACTER(100),
    pbiaya              CHARACTER(30),

    batch               CHARACTER(100),
    idlocation          CHARACTER(10),
    idcoa               CHARACTER(20),
    counter_idcoa       CHARACTER(20),

    conversion_factor   NUMERIC(18,2) DEFAULT 1,
    unit_default        CHARACTER(20),
    qty_base            NUMERIC(18,6) DEFAULT 0,

    CONSTRAINT uq_pmk_brng_dtl_imp
        UNIQUE (docno, iduniq)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_pmk_brng_dtl_imp_docno
    ON sc_im.pmk_brng_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_pmk_brng_dtl_imp_idbarang
    ON sc_im.pmk_brng_dtl_imp(idbarang);

CREATE INDEX IF NOT EXISTS idx_pmk_brng_dtl_imp_iduniq
    ON sc_im.pmk_brng_dtl_imp(iduniq);

CREATE INDEX IF NOT EXISTS idx_pmk_brng_mst_imp_docno
    ON sc_im.pmk_brng_mst_imp(docno);


/* ==========================================================================
   4. FUNCTION: REFRESH HEADER DARI DETAIL
   ==========================================================================
   Membuat / meng-update header per (docno, cabang) berdasarkan isi
   detail saat ini. Idempoten.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_pmk_brng_refresh_header(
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
    FROM sc_im.pmk_brng_dtl_imp
    WHERE BTRIM(docno) = BTRIM(p_docno);

    IF v_total = 0 THEN
        DELETE FROM sc_im.pmk_brng_mst_imp
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND BTRIM(COALESCE(cabang, '')) = BTRIM(COALESCE(p_cabang, ''));
        RETURN;
    END IF;

    INSERT INTO sc_im.pmk_brng_mst_imp
    (
        docno, doctype, cabang, status, total_item,
        inputby, inputdate
    )
    VALUES
    (
        p_docno, 'PMKBRG', p_cabang, 'E', v_total,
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
   Cabang header diambil dari detail? Detail tidak punya kolom cabang,
   jadi header dibuat dengan cabang = '' (bisa di-update manual nanti
   via Excel header atau UPDATE).
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_pmk_brng_dtl_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_pmk_brng_refresh_header(
            NEW.docno,
            ''  -- cabang diisi manual lewat header / UPDATE
        );
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_pmk_brng_refresh_header(
            OLD.docno,
            ''
        );
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_pmk_brng_dtl_imp_sync_header
    ON sc_im.pmk_brng_dtl_imp;

CREATE TRIGGER trg_pmk_brng_dtl_imp_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.pmk_brng_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_pmk_brng_dtl_sync_header();


/* ==========================================================================
   6. VIEW BANTU IMPORT
   ==========================================================================
   Detail + header, untuk verifikasi.
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_pmk_brng_import AS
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
    d.nmcostcenter,
    d.idcoa,
    d.counter_idcoa,
    d.status        AS detail_status,
    h.status        AS header_status,
    h.cabang,
    h.total_item
FROM sc_im.pmk_brng_dtl_imp d
LEFT JOIN sc_im.pmk_brng_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND BTRIM(COALESCE(h.cabang, '')) = '';


/* ==========================================================================
   7. CONTOH IMPORT DARI EXCEL
   ==========================================================================
   Anda import HANYA ke sc_im.pmk_brng_dtl_imp.
   Header dibuat otomatis oleh trigger.

   Kolom Excel yang diharapkan (sesuai form PMK):
     docno | idurut_view | idbarang | nmbarang | unit | qty | val |
     batch | idlocation | idcostcenter | nmcostcenter | description

   iduniq wajib unik per (docno). Jika Excel tidak punya, isi otomatis
   dengan md5(docno||idbarang||idurut_view).
   ========================================================================== */

-- Contoh insert 2 baris
INSERT INTO sc_im.pmk_brng_dtl_imp
(
    idurut, idurut_view, docno, doctype,
    idbarang, nmbarang, unit,
    qty, val, valsum,
    batch, idlocation,
    idcostcenter, nmcostcenter,
    description, status, iduniq
)
VALUES
(1, 1, 'PMK/2612/PT0001', 'PMKBRG',
 '01040401000066', 'CONSUMABLE PROSES POTONG', 'PCS',
 25, 936000, 23400000,
 '', '16401',
 'CC001', 'PRODUKSI',
 'Pemakaian sample QC', 'E',
 md5('PMK/2612/PT0001' || '|' || '1')),

(2, 2, 'PMK/2612/PT0001', 'PMKBRG',
 '01040403000077', 'CONSUMABLE PROSES POTONG', 'PCS',
 10, 545000, 5450000,
 '', '16401',
 'CC001', 'PRODUKSI',
 'Pemakaian sample QC', 'E',
 md5('PMK/2612/PT0001' || '|' || '2'))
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
    nmcostcenter = EXCLUDED.nmcostcenter,
    description  = EXCLUDED.description,
    updateby     = 'IMPORT',
    updatedate   = CURRENT_TIMESTAMP;


/* ==========================================================================
   8. VERIFIKASI
   ========================================================================== */

/* 8.1 Header otomatis terbentuk */
SELECT
    docno, cabang, status, total_item, inputby, inputdate
FROM sc_im.pmk_brng_mst_imp
ORDER BY docno;

/* 8.2 Detail + header */
SELECT *
FROM sc_im.v_pmk_brng_import
ORDER BY docno, idurut_view;

/* 8.3 Konsistensi total_item vs count detail */
SELECT
    h.docno, h.cabang, h.total_item,
    COUNT(d.id) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.id) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.pmk_brng_mst_imp h
LEFT JOIN sc_im.pmk_brng_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
GROUP BY h.docno, h.cabang, h.total_item
ORDER BY h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Import cukup ke sc_im.pmk_brng_dtl_imp.
   - Header sc_im.pmk_brng_mst_imp dibuat/di-refresh otomatis.
   - Cabang header default '' (bisa di-update manual).
   - iduniq wajib unik per docno; jika Excel tidak menyediakan,
     gunakan md5(docno || '|' || idurut_view).
   - Tidak menyentuh sc_trx / sc_tmp.
   - Untuk memindahkan hasil import ke sc_trx, gunakan proses
     "posting" terpisah yang membaca dari sc_im lalu insert ke
     sc_trx.pmk_brng_mst / sc_trx.pmk_brng_dtl (di luar cakupan patch ini).
   ========================================================================== */