/* ==========================================================================
   JSYS ERP
   IMPORT LPB (PENERIMAAN BARANG DARI PO) VIA EXCEL
   Schema : sc_im
   Tabel  : sc_im.lpb_mst_imp  (header)
            sc_im.lpb_dtl_imp  (detail — yang diimport)
   ==========================================================================

   Padanan struktur: sc_trx.lpb / sc_trx.lpb_dtl versi terbaru
   (idspec dihapus; batch / etd / etdnotes / uniqueidpo / uniqueidlpb ada)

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
   Padanan sc_trx.lpb.
   Unik: (docno, cabang).
   
   
prompt   

buatkan mekanisme import data modul jurnal umum perkiraan di menu http://localhost:85/ci4-85/purchase/trans/lpb
tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url

http://localhost:85/ci4-85/purchase/trans/import_lpb buatkan karena belum ada di routes, referensi http://localhost:85/ci4-85/ka/accounting/importdataJup detail staggingya
meniru docno bisa di klik header muncul detailnya

mekanisme importnya seperti biasa, template nya di C:\Users\fiki\Documents\UNTUK ANALISA121226\inq_penerimaan_brg_lengkap.xls

copy kan ke directory assets D:\XAMPP85\htdocs\ci4-85\assets\files\template_import_jaccounting dari C:\Users\fiki\Documents\UNTUK ANALISA121226\Template_lap_Pembelian_penerimaan_brng.XLS untuk button unduh template dengan nama file yang sama.

gunakan tabel  sc_im.lpb_dtl_imp,sc_im.lpb_mst_imp, berikan validasi jika dokumen sudah ada di 

sc_trx.lpb_dtl / sc_trx.lpb jika docno sama, ada proses kroscek sebelum simpan final data yang nanti menambahkan data di sc_trx.lpb dan sc_trx.lpb_dtl
pastikan juga ketika sudah klik simpan final dan selesai stagging

jangan berikan nama tabel di interface 

pastikan juga di sc_im dihapus setelah simpan final sukses ikuti alur trigger sc_trx.lpb_dtl / sc_trx.lpb dan sc_tmpnya agar tidak salah

jangan ubah modul lain, tambahkan di md jika ada perubahan di script
      
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.lpb_mst_imp
(
    idurut          SERIAL PRIMARY KEY,

    docno           CHARACTER(30) NOT NULL,
    docdate         DATE,
    cabang          CHARACTER(30),
    pemohon         CHARACTER(100),

    kdsupplier      CHARACTER(30),
    nmsupplier      CHARACTER(250),
    alamatsupplier  TEXT,
    jthtempo        NUMERIC(18,2),

    biayavol        NUMERIC(18,2),
    biayavol2       NUMERIC(18,2),

    idtax           CHARACTER(20),
    isinclusive     CHARACTER(6),
    currcode        CHARACTER(3),
    kurs            NUMERIC(18,2),

    nofaktur        CHARACTER(30),
    nosj            CHARACTER(30),

    dpp             NUMERIC(18,2),
    jumlahpajak     NUMERIC(18,2),
    total           NUMERIC(18,2),

    status          CHARACTER(6) DEFAULT 'E',
    keterangan      TEXT,

    inputby         VARCHAR(50),
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,
    printby         VARCHAR(50),
    printdate       TIMESTAMP WITHOUT TIME ZONE,
    printcount      INTEGER,
    docnotmp        CHARACTER(30),
    doctype         CHARACTER(10) DEFAULT 'GR',

    total_item      INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT uq_lpb_mst_imp
        UNIQUE (docno, cabang)
);


/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ==========================================================================
   Padanan sc_trx.lpb_dtl versi terbaru.
   Unik: (docno, uniqueidlpb) — menggunakan uniqueidlpb sebagai identitas baris.
   Jika Excel tidak menyediakan uniqueidlpb, isi otomatis dari
   md5(docno||uniqueid||idurut).
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.lpb_dtl_imp
(
    idurut          SERIAL PRIMARY KEY,

    docno           CHARACTER(30) NOT NULL,
    docnopo         CHARACTER(30) NOT NULL,

    uniqueid        VARCHAR(64),
    uniqueidpo      TEXT,
    uniqueidlpb     TEXT,

    idbarang        CHARACTER(20),
    nmbarang        CHARACTER(150),
    idprincipal     CHARACTER(20),
    idgudang        CHARACTER(30),

    unit            CHARACTER(20),
    qty             NUMERIC(18,2) DEFAULT 0,
    qtybonus        NUMERIC(18,2) DEFAULT 0,
    harga           NUMERIC(18,2) DEFAULT 0,
    multidisc       NUMERIC(18,2) DEFAULT 0,
    volitem         NUMERIC(18,2),
    biaya           NUMERIC(18,2),
    biaya2          NUMERIC(18,2),
    nilai           NUMERIC(18,2) DEFAULT 0,

    descriptionpo   TEXT,
    descriptionpp   TEXT,

    status          CHARACTER(6) DEFAULT 'E',
    inputby         VARCHAR(50),
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,
    docnotmp        CHARACTER(30),
    capexno         CHARACTER(30),
    doctype         CHARACTER(10) DEFAULT 'GR',

    idtax           CHARACTER(20),
    currcode        CHARACTER(3) DEFAULT 'IDR',
    kurs            NUMERIC(18,2) DEFAULT 1,

    nilaikonversi   NUMERIC(18,2),
    nilaipajak      NUMERIC(18,2),
    qtyretur        NUMERIC(18,2) DEFAULT 0,

    idhistory_price CHAR(30),
    multidisctype   CHAR(30),
    totaldiscount   NUMERIC(18,2),

    batch           CHARACTER(100),
    etd             DATE,
    etdnotes        CHARACTER(100),

    CONSTRAINT uq_lpb_dtl_imp
        UNIQUE (docno, uniqueidlpb)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_lpb_dtl_imp_docno
    ON sc_im.lpb_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_lpb_dtl_imp_docnopo
    ON sc_im.lpb_dtl_imp(docnopo);

CREATE INDEX IF NOT EXISTS idx_lpb_dtl_imp_uniqueid
    ON sc_im.lpb_dtl_imp(uniqueid);

CREATE INDEX IF NOT EXISTS idx_lpb_dtl_imp_idbarang
    ON sc_im.lpb_dtl_imp(idbarang);

CREATE INDEX IF NOT EXISTS idx_lpb_mst_imp_docno
    ON sc_im.lpb_mst_imp(docno);


/* ==========================================================================
   4. TRIGGER: AUTO-ISI uniqueidlpb (padanan sc_tmp.tr_lpb_dtl_set_uniqueidlpb)
   ==========================================================================
   Jika uniqueidlpb kosong, isi dengan md5(docno||uniqueid||idbarang||batch||idurut).
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.tr_lpb_dtl_imp_set_uniqueidlpb()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.uniqueidlpb IS NULL OR BTRIM(NEW.uniqueidlpb) = '' THEN
        NEW.uniqueidlpb := md5(
            COALESCE(NEW.docno, '')
            || '|' || COALESCE(NEW.uniqueid, '')
            || '|' || COALESCE(NEW.idbarang, '')
            || '|' || COALESCE(NEW.batch, '')
            || '|' || COALESCE(NEW.idurut::TEXT, '')
        );
    END IF;

    IF NEW.uniqueidpo IS NULL OR BTRIM(NEW.uniqueidpo) = '' THEN
        NEW.uniqueidpo := NEW.uniqueid;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_lpb_dtl_imp_set_uniqueidlpb
    ON sc_im.lpb_dtl_imp;

CREATE TRIGGER trg_lpb_dtl_imp_set_uniqueidlpb
BEFORE INSERT OR UPDATE
ON sc_im.lpb_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.tr_lpb_dtl_imp_set_uniqueidlpb();


/* ==========================================================================
   5. FUNCTION: REFRESH HEADER DARI DETAIL
   ==========================================================================
   Membuat / meng-update header per (docno, cabang) berdasarkan isi
   detail saat ini. Idempoten.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_lpb_refresh_header(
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
    FROM sc_im.lpb_dtl_imp
    WHERE BTRIM(docno) = BTRIM(p_docno);

    IF v_total = 0 THEN
        DELETE FROM sc_im.lpb_mst_imp
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND BTRIM(COALESCE(cabang, '')) = BTRIM(COALESCE(p_cabang, ''));
        RETURN;
    END IF;

    INSERT INTO sc_im.lpb_mst_imp
    (
        docno, doctype, cabang, status, total_item,
        inputby, inputdate
    )
    VALUES
    (
        p_docno, 'GR', p_cabang, 'E', v_total,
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
   6. TRIGGER: HEADER OTOMATIS DARI DETAIL
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_lpb_dtl_imp_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_lpb_refresh_header(NEW.docno, '');
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_lpb_refresh_header(OLD.docno, '');
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_lpb_dtl_imp_sync_header
    ON sc_im.lpb_dtl_imp;

CREATE TRIGGER trg_lpb_dtl_imp_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.lpb_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_lpb_dtl_imp_sync_header();


/* ==========================================================================
   7. VIEW BANTU IMPORT
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_lpb_import AS
SELECT
    d.idurut,
    d.docno,
    d.docnopo,
    d.uniqueidlpb,
    d.idbarang,
    d.nmbarang,
    d.unit,
    d.qty,
    d.harga,
    d.nilai,
    d.batch,
    d.etd,
    d.etdnotes,
    d.idgudang,
    d.status        AS detail_status,
    h.status        AS header_status,
    h.cabang,
    h.total_item
FROM sc_im.lpb_dtl_imp d
LEFT JOIN sc_im.lpb_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND BTRIM(COALESCE(h.cabang, '')) = '';


/* ==========================================================================
   8. CONTOH IMPORT DARI EXCEL
   ==========================================================================
   Import HANYA ke sc_im.lpb_dtl_imp.
   Header otomatis dibuat oleh trigger.

   Kolom Excel yang diharapkan:
     docno | docnopo | uniqueid | idbarang | nmbarang | unit | qty |
     harga | nilai | batch | etd | etdnotes | idgudang | idtax |
     currcode | kurs | nilaikonversi | nilaipajak | totaldiscount |
     descriptionpo | descriptionpp

   uniqueid wajib (uniqueid PO). Jika tidak ada, isi dengan
   md5(docnopo||idbarang||idurut).
   ========================================================================== */

INSERT INTO sc_im.lpb_dtl_imp
(
    docno, docnopo, uniqueid, idbarang, nmbarang, unit,
    qty, harga, nilai, batch, etd, etdnotes,
    idgudang, idtax, currcode, kurs,
    nilaikonversi, nilaipajak, totaldiscount,
    descriptionpo, descriptionpp, status
)
VALUES
('LPB/2612/PA0001', '03H/2608/PA0004', '9355c26e3ec731bcd00773150b7812b4',
 '01040401000066', 'CONSUMABLE PROSES POTONG', 'PCS',
 25, 936000, 23400000, '', '2026-12-01', '',
 '16401', 'NON', 'IDR', 1,
 23400000, 0, 0,
 'CONSUMABLE PROSES POTONG SAMPLE DI LAB QC', '', 'E'),

('LPB/2612/PA0001', '03H/2608/PA0004', '8915857cf682e6cf2cb4b7140eac4451',
 '01040403000077', 'CONSUMABLE PROSES POTONG', 'PCS',
 55, 545000, 29975000, '', '2026-12-01', '',
 '16401', 'NON', 'IDR', 1,
 29975000, 0, 0,
 'CONSUMABLE PROSES POTONG SAMPLE DI LAB QC', '', 'E')
ON CONFLICT (docno, uniqueidlpb)
DO UPDATE SET
    docnopo        = EXCLUDED.docnopo,
    uniqueid       = EXCLUDED.uniqueid,
    uniqueidpo     = EXCLUDED.uniqueidpo,
    idbarang       = EXCLUDED.idbarang,
    nmbarang       = EXCLUDED.nmbarang,
    unit           = EXCLUDED.unit,
    qty            = EXCLUDED.qty,
    harga          = EXCLUDED.harga,
    nilai          = EXCLUDED.nilai,
    batch          = EXCLUDED.batch,
    etd            = EXCLUDED.etd,
    etdnotes       = EXCLUDED.etdnotes,
    idgudang       = EXCLUDED.idgudang,
    idtax          = EXCLUDED.idtax,
    currcode       = EXCLUDED.currcode,
    kurs           = EXCLUDED.kurs,
    nilaikonversi  = EXCLUDED.nilaikonversi,
    nilaipajak     = EXCLUDED.nilaipajak,
    totaldiscount  = EXCLUDED.totaldiscount,
    descriptionpo  = EXCLUDED.descriptionpo,
    descriptionpp  = EXCLUDED.descriptionpp,
    updateby       = 'IMPORT',
    updatedate     = CURRENT_TIMESTAMP;


/* ==========================================================================
   9. VERIFIKASI
   ========================================================================== */

/* 9.1 Header otomatis terbentuk */
SELECT
    docno, cabang, status, total_item, inputby, inputdate
FROM sc_im.lpb_mst_imp
ORDER BY docno;

/* 9.2 Detail + header */
SELECT *
FROM sc_im.v_lpb_import
ORDER BY docno, idurut;

/* 9.3 Konsistensi total_item vs count detail */
SELECT
    h.docno, h.cabang, h.total_item,
    COUNT(d.idurut) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.idurut) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.lpb_mst_imp h
LEFT JOIN sc_im.lpb_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
GROUP BY h.docno, h.cabang, h.total_item
ORDER BY h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Import cukup ke sc_im.lpb_dtl_imp.
   - Header sc_im.lpb_mst_imp dibuat/di-refresh otomatis.
   - uniqueidlpb diisi otomatis jika kosong (BEFORE INSERT trigger).
   - uniqueid (uniqueid PO) wajib; jika Excel tidak menyediakan, isi
     dengan md5(docnopo||idbarang||idurut).
   - Cabang header default '' (bisa di-update manual).
   - Tidak menyentuh sc_trx / sc_tmp.
   - Untuk memindahkan hasil import ke sc_trx, gunakan proses "posting"
     terpisah yang membaca sc_im lalu insert ke sc_trx.lpb / sc_trx.lpb_dtl
     (di luar cakupan patch ini). Trigger existing (tr_lpb_finalize)
     yang akan menangani E→F dan sync ke transaction_dt.
   ========================================================================== */