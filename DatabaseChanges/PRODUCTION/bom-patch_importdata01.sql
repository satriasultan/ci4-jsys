/* ==========================================================================
   JSYS ERP
   IMPORT BOM (BILL OF MATERIAL) VIA EXCEL
   Schema : sc_im
   Tabel  : sc_im.bom_mst_imp  (header)
            sc_im.bom_dtl_imp  (detail — yang diimport)
   ==========================================================================

   Padanan struktur: sc_trx.bom_mst / sc_trx.bom_dtl

   Prinsip:
   - Hanya 2 tabel.
   - Import cukup ke detail; header otomatis dibuat/di-refresh
     oleh trigger dari kombinasi unik (docno, cabang, idbarang_jadi).
   - doctype_detail memisahkan baris MATERIAL / COST / WIP.
   - Tidak menyentuh sc_trx / sc_tmp.
   - Rerun-safe: CREATE TABLE IF NOT EXISTS, CREATE OR REPLACE,
     trigger dipasang dengan guard.
   ========================================================================== */


/* ==========================================================================
   1. TABEL HEADER IMPORT
   ==========================================================================
   Padanan sc_trx.bom_mst.
   Unik: (docno, cabang, idbarang_jadi).
   
   
   prompt   

buatkan mekanisme import data modul bom di menu http://localhost:85/ci4-85/production/trans/bom
tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url

http://localhost:85/ci4-85/production/trans/import_bom_prd buatkan karena belum ada di routes, referensi http://localhost:85/ci4-85/ka/accounting/importdataJup detail staggingya
meniru docno bisa di klik header muncul detailnya

mekanisme importnya seperti biasa, template nya di C:\Users\fiki\Documents\UNTUK ANALISA121226\template_import_bom_prd.xlsx

copy kan ke directory assets D:\XAMPP85\htdocs\ci4-85\assets\files\template_import_jaccounting dari C:\Users\fiki\Documents\UNTUK ANALISA121226\template_import_bom_prd.xlsx untuk button unduh template dengan nama file yang sama.

gunakan tabel  sc_im.bom_dtl_imp,sc_im.bom_mst_imp, berikan validasi jika dokumen sudah ada di 

sc_trx.bom_dtl / sc_trx.bom_mst jika docno sama, ada proses kroscek sebelum simpan final data yang nanti menambahkan data di sc_trx.bom_mst dan sc_trx.bom_dtl
pastikan juga ketika sudah klik simpan final dan selesai stagging

jangan berikan nama tabel di interface 

pastikan juga di sc_im dihapus setelah simpan final sukses ikuti alur trigger sc_trx.bom_dtl / sc_trx.bom_mst dan sc_tmpnya agar tidak salah

jangan ubah modul lain, tambahkan di md jika ada perubahan di script
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.bom_mst_imp
(
    idurut          BIGSERIAL PRIMARY KEY,

    docno           CHARACTER(30) NOT NULL,
    doctype         CHARACTER(20) DEFAULT 'BOM',
    cabang          CHARACTER(30),
    pemohon         CHARACTER(100),
    docdate         DATE,

    idbarang_jadi   CHARACTER(50),
    nmbarang_jadi   TEXT,
    docref          CHARACTER(30),

    status          CHARACTER(6) DEFAULT 'E',
    keterangan      TEXT,

    buildfor        NUMERIC(18,2),
    ttlmaterial     NUMERIC(18,2),
    ttlcost         NUMERIC(18,2),
    ttlwip          NUMERIC(18,2),
    ttlprice        NUMERIC(18,2),
    buildunit       CHARACTER(30),
    minimumqty      NUMERIC(18,2),

    dari_bagian     CHARACTER(30),
    inactive        BOOLEAN DEFAULT FALSE,

    inputby         VARCHAR(50),
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,
    docnotmp        CHARACTER(30),

    total_item      INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT uq_bom_mst_imp
        UNIQUE (docno, cabang, idbarang_jadi)
);


/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ==========================================================================
   Padanan sc_trx.bom_dtl.
   Unik: (docno, uniqueid).
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.bom_dtl_imp
(
    idurut          BIGSERIAL PRIMARY KEY,

    docno           CHARACTER(30) NOT NULL,
    doctype         CHARACTER(20) DEFAULT 'BOM',
    doctype_detail  CHARACTER(20) DEFAULT 'MATERIAL',
    cabang          CHARACTER(30),
    pemohon         CHARACTER(100),
    docdate         DATE,

    idbarang        CHARACTER(50),
    nmbarang        TEXT,
    description     TEXT,

    qty             NUMERIC(18,2) DEFAULT 0,
    unit            CHAR(20),
    standartcost    NUMERIC(18,2) DEFAULT 0,
    totalcost       NUMERIC(18,2) DEFAULT 0,
    newcost         NUMERIC(18,2) DEFAULT 0,
    currcode        CHAR(3) DEFAULT 'IDR',

    idbagian        CHAR(20),
    nmbagian        CHAR(100),

    status          CHARACTER(6) DEFAULT 'E',
    inputby         CHARACTER(50),
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,
    docnotmp        CHARACTER(30),

    uniqueid        TEXT,

    CONSTRAINT uq_bom_dtl_imp
        UNIQUE (docno, uniqueid)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_bom_dtl_imp_docno
    ON sc_im.bom_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_bom_dtl_imp_idbarang
    ON sc_im.bom_dtl_imp(idbarang);

CREATE INDEX IF NOT EXISTS idx_bom_dtl_imp_doctype_detail
    ON sc_im.bom_dtl_imp(docno, doctype_detail);

CREATE INDEX IF NOT EXISTS idx_bom_mst_imp_docno
    ON sc_im.bom_mst_imp(docno);


/* ==========================================================================
   4. TRIGGER: AUTO-ISI uniqueid JIKA KOSONG
   ==========================================================================
   uniqueid = md5(docno||idbarang||doctype_detail||idurut)
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.tr_bom_dtl_imp_set_uniqueid()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.uniqueid IS NULL OR BTRIM(NEW.uniqueid) = '' THEN
        NEW.uniqueid := md5(
            COALESCE(NEW.docno, '')
            || '|' || COALESCE(NEW.idbarang, '')
            || '|' || COALESCE(NEW.doctype_detail, '')
            || '|' || COALESCE(NEW.idurut::TEXT, '')
        );
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_bom_dtl_imp_set_uniqueid
    ON sc_im.bom_dtl_imp;

CREATE TRIGGER trg_bom_dtl_imp_set_uniqueid
BEFORE INSERT OR UPDATE
ON sc_im.bom_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.tr_bom_dtl_imp_set_uniqueid();


/* ==========================================================================
   5. FUNCTION: REFRESH HEADER DARI DETAIL
   ==========================================================================
   Membuat / meng-update header per (docno, cabang, idbarang_jadi)
   berdasarkan isi detail saat ini. Idempoten.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_bom_refresh_header(
    p_docno         VARCHAR,
    p_cabang        VARCHAR,
    p_idbarang_jadi VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
DECLARE
    v_total INTEGER;
BEGIN
    SELECT COUNT(*)
    INTO v_total
    FROM sc_im.bom_dtl_imp
    WHERE BTRIM(docno) = BTRIM(p_docno);

    IF v_total = 0 THEN
        DELETE FROM sc_im.bom_mst_imp
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND BTRIM(COALESCE(cabang, '')) = BTRIM(COALESCE(p_cabang, ''))
          AND BTRIM(COALESCE(idbarang_jadi, '')) = BTRIM(COALESCE(p_idbarang_jadi, ''));
        RETURN;
    END IF;

    INSERT INTO sc_im.bom_mst_imp
    (
        docno, doctype, cabang, idbarang_jadi, status, total_item,
        inputby, inputdate
    )
    VALUES
    (
        p_docno, 'BOM', p_cabang, p_idbarang_jadi, 'E', v_total,
        'IMPORT', CURRENT_TIMESTAMP
    )
    ON CONFLICT (docno, cabang, idbarang_jadi)
    DO UPDATE SET
        total_item = EXCLUDED.total_item,
        updateby   = 'IMPORT',
        updatedate = CURRENT_TIMESTAMP;
END;
$$;


/* ==========================================================================
   6. TRIGGER: HEADER OTOMATIS DARI DETAIL
   ==========================================================================
   idbarang_jadi di header diambil dari detail? Detail BOM tidak punya
   kolom idbarang_jadi, jadi header dibuat dengan idbarang_jadi = ''
   dan di-update manual lewat header / UPDATE.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_bom_dtl_imp_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_bom_refresh_header(NEW.docno, '', '');
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_bom_refresh_header(OLD.docno, '', '');
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_bom_dtl_imp_sync_header
    ON sc_im.bom_dtl_imp;

CREATE TRIGGER trg_bom_dtl_imp_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.bom_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_bom_dtl_imp_sync_header();


/* ==========================================================================
   7. VIEW BANTU IMPORT
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_bom_import AS
SELECT
    d.idurut,
    d.docno,
    d.doctype_detail,
    d.idbarang,
    d.nmbarang,
    d.qty,
    d.unit,
    d.standartcost,
    d.totalcost,
    d.newcost,
    d.currcode,
    d.idbagian,
    d.nmbagian,
    d.status        AS detail_status,
    h.status        AS header_status,
    h.cabang,
    h.idbarang_jadi,
    h.total_item
FROM sc_im.bom_dtl_imp d
LEFT JOIN sc_im.bom_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND BTRIM(COALESCE(h.cabang, '')) = ''
      AND BTRIM(COALESCE(h.idbarang_jadi, '')) = '';


/* ==========================================================================
   8. CONTOH IMPORT DARI EXCEL
   ==========================================================================
   Import HANYA ke sc_im.bom_dtl_imp.
   Header otomatis dibuat oleh trigger.

   Kolom Excel yang diharapkan:
     docno | doctype_detail | idbarang | nmbarang | qty | unit |
     standartcost | totalcost | newcost | currcode | idbagian |
     nmbagian | description
   ========================================================================== */

INSERT INTO sc_im.bom_dtl_imp
(
    docno, doctype, doctype_detail,
    idbarang, nmbarang, description,
    qty, unit, standartcost, totalcost, newcost, currcode,
    idbagian, nmbagian, status
)
VALUES
('BOM/2612/PT0001', 'BOM', 'MATERIAL',
 '01040401000066', 'CONSUMABLE PROSES POTONG', 'Material utama',
 2, 'PCS', 936000, 1872000, 1872000, 'IDR',
 'BAG01', 'PRODUKSI', 'E'),

('BOM/2612/PT0001', 'BOM', 'MATERIAL',
 '01040403000077', 'CONSUMABLE PROSES POTONG', 'Material pendukung',
 1, 'PCS', 545000, 545000, 545000, 'IDR',
 'BAG01', 'PRODUKSI', 'E'),

('BOM/2612/PT0001', 'BOM', 'COST',
 '', 'BIAYA TENAGA KERJA', 'Cost tenaga kerja langsung',
 1, 'JAM', 50000, 50000, 50000, 'IDR',
 'BAG01', 'PRODUKSI', 'E'),

('BOM/2612/PT0001', 'BOM', 'WIP',
 '', 'WIP OVERHEAD', 'WIP overhead pabrik',
 1, 'JAM', 25000, 25000, 25000, 'IDR',
 'BAG01', 'PRODUKSI', 'E')
ON CONFLICT (docno, uniqueid)
DO UPDATE SET
    doctype_detail = EXCLUDED.doctype_detail,
    idbarang       = EXCLUDED.idbarang,
    nmbarang       = EXCLUDED.nmbarang,
    description    = EXCLUDED.description,
    qty            = EXCLUDED.qty,
    unit           = EXCLUDED.unit,
    standartcost   = EXCLUDED.standartcost,
    totalcost      = EXCLUDED.totalcost,
    newcost        = EXCLUDED.newcost,
    currcode       = EXCLUDED.currcode,
    idbagian       = EXCLUDED.idbagian,
    nmbagian       = EXCLUDED.nmbagian,
    updateby       = 'IMPORT',
    updatedate     = CURRENT_TIMESTAMP;


/* ==========================================================================
   9. VERIFIKASI
   ========================================================================== */

/* 9.1 Header otomatis terbentuk */
SELECT
    docno, cabang, idbarang_jadi, status, total_item, inputby, inputdate
FROM sc_im.bom_mst_imp
ORDER BY docno;

/* 9.2 Detail + header */
SELECT *
FROM sc_im.v_bom_import
ORDER BY docno, doctype_detail, idurut;

/* 9.3 Rekap per doctype_detail */
SELECT
    docno, doctype_detail,
    COUNT(*)                    AS jumlah_baris,
    SUM(totalcost)              AS total_cost,
    SUM(newcost)                AS total_newcost
FROM sc_im.bom_dtl_imp
GROUP BY docno, doctype_detail
ORDER BY docno, doctype_detail;

/* 9.4 Konsistensi total_item vs count detail */
SELECT
    h.docno, h.cabang, h.idbarang_jadi, h.total_item,
    COUNT(d.idurut) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.idurut) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.bom_mst_imp h
LEFT JOIN sc_im.bom_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
GROUP BY h.docno, h.cabang, h.idbarang_jadi, h.total_item
ORDER BY h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Import cukup ke sc_im.bom_dtl_imp.
   - Header sc_im.bom_mst_imp dibuat/di-refresh otomatis.
   - uniqueid diisi otomatis jika kosong (BEFORE INSERT trigger).
   - doctype_detail memisahkan baris MATERIAL / COST / WIP.
   - idbarang_jadi di header default '' (bisa di-update manual).
   - Cabang header default '' (bisa di-update manual).
   - Tidak menyentuh sc_trx / sc_tmp.
   - Untuk memindahkan hasil import ke sc_trx, gunakan proses "posting"
     terpisah yang membaca sc_im lalu insert ke sc_trx.bom_mst / sc_trx.bom_dtl
     (di luar cakupan patch ini). Trigger existing (tr_tmp_bom_mst)
     yang akan menangani E→F.
   ========================================================================== */