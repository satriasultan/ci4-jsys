/* ==========================================================================
   JSYS ERP
   IMPORT TRANSFER ANTAR LOKASI (TRFWHS) VIA EXCEL
   Schema : sc_im
   Tabel  : sc_im.transfer_location_mst_imp  (header)
            sc_im.transfer_location_dtl_imp  (detail — yang diimport)
   ==========================================================================

   Padanan struktur: sc_trx.transfer_location_mst / sc_trx.transfer_location_dtl
   (versi final, sudah ada kolom idurut_view)

   Prinsip:
   - Hanya 2 tabel.
   - Import cukup ke detail; header otomatis dibuat/di-refresh
     oleh trigger dari kombinasi unik (docno, inputby).
   - val dan valsum READ-ONLY: dihitung dari avg cost gudang asal,
     user TIDAK bisa override lewat Excel.
   - Tidak menyentuh sc_trx / sc_tmp.
   - Rerun-safe: CREATE TABLE IF NOT EXISTS, CREATE OR REPLACE,
     trigger dipasang dengan guard.
   ========================================================================== */


/* ==========================================================================
   1. TABEL HEADER IMPORT
   ==========================================================================
   Padanan sc_trx.transfer_location_mst.
   Unik: (docno, inputby) — mengikuti PK tmp.
   
   
      prompt   

buatkan mekanisme import data modul transfer lokasi di menu http://localhost:85/ci4-85/persediaan/trans/transfer_lokasi
tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url

http://localhost:85/ci4-85/persediaan/trans/import_transfer_lokasi buatkan karena belum ada di routes, referensi http://localhost:85/ci4-85/ka/accounting/importdataJup detail staggingya
meniru docno bisa di klik header muncul detailnya

mekanisme importnya seperti biasa, template nya di C:\Users\fiki\Documents\UNTUK ANALISA121226\template_import_transfer_lokasi.xlsx

copy kan ke directory assets D:\XAMPP85\htdocs\ci4-85\assets\files\template_import_jaccounting dari C:\Users\fiki\Documents\UNTUK ANALISA121226\template_import_transfer_lokasi.xlsx untuk button unduh template dengan nama file yang sama.

gunakan tabel  sc_im.transfer_location_dtl_imp,sc_im.transfer_location_mst_imp, berikan validasi jika dokumen sudah ada di 

sc_trx.transfer_location_dtl / sc_trx.transfer_location_mst jika docno sama, ada proses kroscek sebelum simpan final data yang nanti menambahkan data di sc_trx.transfer_location_mst dan sc_trx.transfer_location_dtl
pastikan juga ketika sudah klik simpan final dan selesai stagging

jangan berikan nama tabel di interface 

pastikan juga di sc_im dihapus setelah simpan final sukses ikuti alur trigger sc_trx.transfer_location_dtl / sc_trx.transfer_location_mst dan sc_tmpnya agar tidak salah
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.transfer_location_mst_imp
(
    docno              VARCHAR(30)   NOT NULL,
    doctype            VARCHAR(20)   DEFAULT 'TRFWHS',
    docdate            VARCHAR(20),
    docref             VARCHAR(30),
    cabang             VARCHAR(30),
    cabang_sent        VARCHAR(30),
    pemohon            VARCHAR(100),
    estpakai           VARCHAR(20),
    idlocation_from    VARCHAR(30),
    idlocation_to      VARCHAR(30),
    idlocation_transit VARCHAR(30),
    status             VARCHAR(6)    DEFAULT 'E',
    description        TEXT,

    inputby            VARCHAR(50)   NOT NULL DEFAULT 'IMPORT',
    inputdate          TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby           VARCHAR(50),
    updatedate         TIMESTAMP WITHOUT TIME ZONE,
    printby            VARCHAR(50),
    printdate          TIMESTAMP WITHOUT TIME ZONE,
    docnotmp           VARCHAR(30),

    total_item         INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT pk_transfer_location_mst_imp
        PRIMARY KEY (docno, inputby)
);


/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ==========================================================================
   Padanan sc_trx.transfer_location_dtl.
   Unik: (docno, iduniq) — mengikuti PK.
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.transfer_location_dtl_imp
(
    idurut            BIGSERIAL       NOT NULL,
    docno             VARCHAR(30)     NOT NULL,
    iduniq            TEXT            NOT NULL,
    docref            VARCHAR(30),
    doctype           VARCHAR(20)     DEFAULT 'TRFWHS',

    idbarang          VARCHAR(20),
    nmbarang          VARCHAR(150),

    unit              VARCHAR(20),
    unit_default      VARCHAR(20),
    conversion_factor NUMERIC(18,6)   DEFAULT 1,
    qty               NUMERIC(18,2),
    qty_base          NUMERIC(18,2),
    qtystock          NUMERIC(18,2),

    batch             VARCHAR(100),
    lotno             VARCHAR(100),

    /* val dan valsum READ-ONLY: dihitung trigger dari avg cost */
    val               NUMERIC(18,2),
    valsum            NUMERIC(18,2),

    description       TEXT,
    status            VARCHAR(6)      DEFAULT 'E',

    inputby           VARCHAR(50)     NOT NULL DEFAULT 'IMPORT',
    inputdate         TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby          VARCHAR(50),
    updatedate        TIMESTAMP WITHOUT TIME ZONE,

    docnotmp          VARCHAR(30),

    idurut_view       INTEGER,

    CONSTRAINT pk_transfer_location_dtl_imp
        PRIMARY KEY (docno, iduniq)
);


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_tl_dtl_imp_docno
    ON sc_im.transfer_location_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_tl_dtl_imp_idbarang
    ON sc_im.transfer_location_dtl_imp(idbarang, batch, lotno);

CREATE INDEX IF NOT EXISTS idx_tl_dtl_imp_iduniq
    ON sc_im.transfer_location_dtl_imp(iduniq);


/* ==========================================================================
   4. TRIGGER: AUTO-ISI iduniq + VAL/VALSUM DARI AVG COST
   ==========================================================================
   Padanan sc_trx.fn_trx_transfer_location_dtl_calc.
   - iduniq otomatis jika kosong.
   - conversion_factor & unit_default default.
   - qty_base = qty × conversion_factor.
   - val = avg cost gudang asal (READ-ONLY, override input Excel).
   - valsum = qty_base × val.
   - idurut_view = idurut jika NULL.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_tl_dtl_imp_calc()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_hdr             sc_im.transfer_location_mst_imp%ROWTYPE;
    v_idlocation_from TEXT;
    v_avg_cost        NUMERIC(18,6);
    v_stk_unitcost    NUMERIC(18,6);
BEGIN

    /* 1. AUTO iduniq */
    IF NEW.iduniq IS NULL OR BTRIM(NEW.iduniq) = '' THEN
        NEW.iduniq := md5(
            'TRFWHS-IMP|'
            || COALESCE(rtrim(NEW.docno), '')     || '|'
            || COALESCE(NEW.inputby, '')          || '|'
            || COALESCE(rtrim(NEW.idbarang), '')  || '|'
            || COALESCE(rtrim(NEW.batch), '')     || '|'
            || COALESCE(rtrim(NEW.lotno), '')     || '|'
            || COALESCE(rtrim(NEW.unit), '')      || '|'
            || COALESCE(NEW.idurut::TEXT, '')
        );
    END IF;

    /* 2. Default conversion_factor & unit_default */
    IF NEW.conversion_factor IS NULL OR NEW.conversion_factor <= 0 THEN
        NEW.conversion_factor := 1;
    END IF;

    IF NEW.unit_default IS NULL OR BTRIM(NEW.unit_default) = '' THEN
        NEW.unit_default := NEW.unit;
    END IF;

    /* 3. qty_base */
    IF NEW.qty IS NOT NULL THEN
        NEW.qty_base := ROUND(NEW.qty * NEW.conversion_factor, 2);
    END IF;

    /* 4. val = avg cost gudang asal (SELALU override) */
    SELECT * INTO v_hdr
    FROM sc_im.transfer_location_mst_imp
    WHERE BTRIM(docno) = BTRIM(NEW.docno)
      AND inputby      = NEW.inputby;

    IF FOUND THEN
        v_idlocation_from := BTRIM(COALESCE(v_hdr.idlocation_from, ''));

        IF v_idlocation_from <> ''
           AND NEW.idbarang IS NOT NULL
           AND BTRIM(NEW.idbarang) <> ''
        THEN
            SELECT ac.avg_cost
            INTO v_avg_cost
            FROM sc_trx.stkblc_avgcost ac
            WHERE BTRIM(ac.idbarang::TEXT)   = BTRIM(NEW.idbarang::TEXT)
              AND BTRIM(ac.idlocation::TEXT) = BTRIM(v_idlocation_from)
              AND BTRIM(COALESCE(ac.batch::TEXT,'')) = BTRIM(COALESCE(NEW.batch::TEXT,''))
            LIMIT 1;

            IF v_avg_cost IS NULL OR v_avg_cost <= 0 THEN
                SELECT sb.unitcost
                INTO v_stk_unitcost
                FROM sc_trx.stkblc sb
                WHERE BTRIM(sb.idbarang::TEXT)   = BTRIM(NEW.idbarang::TEXT)
                  AND BTRIM(sb.idlocation::TEXT) = BTRIM(v_idlocation_from)
                  AND BTRIM(COALESCE(sb.batch::TEXT,'')) = BTRIM(COALESCE(NEW.batch::TEXT,''))
                  AND sb.type_in_out = 'IN'
                  AND sb.unitcost > 0
                ORDER BY sb.docdate DESC, sb.id DESC
                LIMIT 1;

                v_avg_cost := COALESCE(v_stk_unitcost, 0);
            END IF;

            NEW.val := ROUND(COALESCE(v_avg_cost, 0), 2);
        ELSE
            NEW.val := 0;
        END IF;
    ELSE
        NEW.val := 0;
    END IF;

    /* 5. valsum = qty_base × val */
    IF NEW.qty_base IS NOT NULL AND NEW.val IS NOT NULL THEN
        NEW.valsum := ROUND(NEW.qty_base * NEW.val, 2);
    ELSE
        NEW.valsum := 0;
    END IF;

    /* 6. idurut_view */
    IF NEW.idurut_view IS NULL THEN
        NEW.idurut_view := NEW.idurut;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_tl_dtl_imp_calc
    ON sc_im.transfer_location_dtl_imp;

CREATE TRIGGER trg_tl_dtl_imp_calc
BEFORE INSERT OR UPDATE
ON sc_im.transfer_location_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_tl_dtl_imp_calc();


/* ==========================================================================
   5. FUNCTION: REFRESH HEADER DARI DETAIL
   ==========================================================================
   Membuat / meng-update header per (docno, inputby) berdasarkan isi
   detail saat ini. Idempoten.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_tl_refresh_header(
    p_docno   VARCHAR,
    p_inputby VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
DECLARE
    v_total INTEGER;
BEGIN
    SELECT COUNT(*)
    INTO v_total
    FROM sc_im.transfer_location_dtl_imp
    WHERE BTRIM(docno) = BTRIM(p_docno)
      AND inputby = p_inputby;

    IF v_total = 0 THEN
        DELETE FROM sc_im.transfer_location_mst_imp
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND inputby = p_inputby;
        RETURN;
    END IF;

    INSERT INTO sc_im.transfer_location_mst_imp
    (
        docno, doctype, inputby, status, total_item,
        inputdate
    )
    VALUES
    (
        p_docno, 'TRFWHS', p_inputby, 'E', v_total,
        CURRENT_TIMESTAMP
    )
    ON CONFLICT (docno, inputby)
    DO UPDATE SET
        total_item = EXCLUDED.total_item,
        updatedate = CURRENT_TIMESTAMP;
END;
$$;


/* ==========================================================================
   6. TRIGGER: HEADER OTOMATIS DARI DETAIL
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_tl_dtl_imp_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_tl_refresh_header(NEW.docno, NEW.inputby);
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_tl_refresh_header(OLD.docno, OLD.inputby);
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_tl_dtl_imp_sync_header
    ON sc_im.transfer_location_dtl_imp;

CREATE TRIGGER trg_tl_dtl_imp_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.transfer_location_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_tl_dtl_imp_sync_header();


/* ==========================================================================
   7. VIEW BANTU IMPORT
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_transfer_location_import AS
SELECT
    d.idurut,
    d.idurut_view,
    d.docno,
    d.idbarang,
    d.nmbarang,
    d.qty,
    d.unit,
    d.qty_base,
    d.batch,
    d.lotno,
    d.val,
    d.valsum,
    d.status        AS detail_status,
    h.status        AS header_status,
    h.idlocation_from,
    h.idlocation_to,
    h.total_item
FROM sc_im.transfer_location_dtl_imp d
LEFT JOIN sc_im.transfer_location_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND h.inputby = d.inputby;


/* ==========================================================================
   8. CONTOH IMPORT DARI EXCEL
   ==========================================================================
   Urutan import:
     1. Insert header (idlocation_from, idlocation_to WAJIB)
     2. Insert detail (val/valsum TIDAK perlu diisi — dihitung trigger)

   Jika header belum ada saat detail di-insert, val = 0.
   ========================================================================== */

/* 8.1 Header */
INSERT INTO sc_im.transfer_location_mst_imp
(
    docno, doctype, docdate, cabang, cabang_sent,
    pemohon, idlocation_from, idlocation_to,
    status, description, inputby
)
VALUES
(
    'TRF/2612/PT0001', 'TRFWHS', '2026-12-12', 'JTS1', 'JTS1',
    'ADMIN', '16401', '16504',
    'E', 'Transfer antar lokasi', 'IMPORT'
)
ON CONFLICT (docno, inputby)
DO UPDATE SET
    docdate          = EXCLUDED.docdate,
    cabang           = EXCLUDED.cabang,
    cabang_sent      = EXCLUDED.cabang_sent,
    pemohon          = EXCLUDED.pemohon,
    idlocation_from  = EXCLUDED.idlocation_from,
    idlocation_to    = EXCLUDED.idlocation_to,
    description      = EXCLUDED.description,
    updatedate       = CURRENT_TIMESTAMP;

/* 8.2 Detail (val & valsum TIDAK diisi — trigger menghitung dari avg cost) */
INSERT INTO sc_im.transfer_location_dtl_imp
(
    docno, iduniq, docref, doctype,
    idbarang, nmbarang,
    unit, unit_default, conversion_factor,
    qty, qty_base, qtystock,
    batch, lotno,
    description, status, inputby
)
VALUES
(
    'TRF/2612/PT0001', '', '', 'TRFWHS',
    '01040401000066', 'CONSUMABLE PROSES POTONG',
    'PCS', 'PCS', 1,
    10, 10, 10,
    '', '',
    'Transfer sample', 'E', 'IMPORT'
),
(
    'TRF/2612/PT0001', '', '', 'TRFWHS',
    '01040403000077', 'CONSUMABLE PROSES POTONG',
    'PCS', 'PCS', 1,
    5, 5, 5,
    '', '',
    'Transfer sample', 'E', 'IMPORT'
)
ON CONFLICT (docno, iduniq)
DO UPDATE SET
    idbarang          = EXCLUDED.idbarang,
    nmbarang          = EXCLUDED.nmbarang,
    unit              = EXCLUDED.unit,
    unit_default      = EXCLUDED.unit_default,
    conversion_factor = EXCLUDED.conversion_factor,
    qty               = EXCLUDED.qty,
    qty_base          = EXCLUDED.qty_base,
    qtystock          = EXCLUDED.qtystock,
    batch             = EXCLUDED.batch,
    lotno             = EXCLUDED.lotno,
    description       = EXCLUDED.description,
    updatedate        = CURRENT_TIMESTAMP;


/* ==========================================================================
   9. VERIFIKASI
   ========================================================================== */

/* 9.1 Header otomatis terbentuk */
SELECT
    docno, inputby, status, total_item, idlocation_from, idlocation_to
FROM sc_im.transfer_location_mst_imp
ORDER BY docno;

/* 9.2 Detail + header */
SELECT *
FROM sc_im.v_transfer_location_import
ORDER BY docno, idurut;

/* 9.3 Pastikan val/valsum terisi dari avg cost (bukan input Excel) */
SELECT
    d.docno, d.idbarang, d.batch, d.qty, d.qty_base, d.val, d.valsum,
    h.idlocation_from
FROM sc_im.transfer_location_dtl_imp d
LEFT JOIN sc_im.transfer_location_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND h.inputby = d.inputby
ORDER BY d.docno, d.idurut;

/* 9.4 Konsistensi total_item vs count detail */
SELECT
    h.docno, h.inputby, h.total_item,
    COUNT(d.idurut) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.idurut) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.transfer_location_mst_imp h
LEFT JOIN sc_im.transfer_location_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
      AND d.inputby = h.inputby
GROUP BY h.docno, h.inputby, h.total_item
ORDER BY h.docno;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Catatan:
   - Import 2 tahap: header dulu (idlocation_from/to wajib), baru detail.
   - val dan valsum READ-ONLY: dihitung trigger dari avg cost gudang asal.
     Jika Excel mengisi val, nilainya akan DI-OVERRIDE oleh trigger.
   - iduniq otomatis jika kosong.
   - idurut_view otomatis = idurut jika NULL.
   - Status default 'E' (draft). Untuk finalisasi, proses posting terpisah
     yang membaca sc_im lalu insert ke sc_trx dengan status E→F.
   - Tidak menyentuh sc_trx / sc_tmp.
   ========================================================================== */