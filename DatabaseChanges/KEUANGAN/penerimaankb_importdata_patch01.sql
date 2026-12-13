/* ==========================================================================
   JSYS ERP
   IMPORT PENERIMAAN KAS/BANK (BANKIN) VIA EXCEL — FIXED
   Schema : sc_im
   Tabel  : sc_im.penerimaankb_mst_imp  (header)
            sc_im.penerimaankb_dtl_imp  (detail — yang diimport)
   ==========================================================================

   Perbaikan dari versi sebelumnya:
   - PK ganda dihapus. idurut = PK tunggal, (docno, inputby) = UNIQUE.
   - Blok migrasi untuk tabel yang terlanjur dibuat dengan PK ganda.
   - Semua ALTER TABLE ADD COLUMN IF NOT EXISTS untuk kolom yang
     mungkin belum ada di database lama.
   - Rerun-safe.

   Padanan: sc_trx.penerimaankb / sc_trx.penerimaankb_dtl versi revisi
   (nilaiakhir, currcode, kurs, nmprkkas, kdcustomer, nmcustomer,
    alamatcustomer)

   Prinsip:
   - Hanya 2 tabel.
   - Import cukup ke detail; header otomatis dibuat/di-refresh.
   - nilaiakhir = COALESCE(nilaiakhir, nilai) dipaksa trigger.
   - Tidak menyentuh sc_trx / sc_tmp.
   
   
prompt   

1) buatkan mekanisme import data modul penerimaan kas bank di menu http://localhost:85/ci4-85/ka/finance/penerimaankb
2) tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url: http://localhost:85/ci4-85/ka/finance/importPenerimaanKB buatkan karena belum ada di routes, 
referensi menu tampilan card dan metode import di  http://localhost:85/ci4-85/ka/accounting/importdataJup detail staggingya meniru docno bisa di klik header muncul detailnya
3) mekanisme importnya template nya di C:\Users\fiki\Documents\UNTUK ANALISA121226\template_import_penerimaan_kasbank.xlsx lalu copy kan ke directory assets 
D:\XAMPP85\htdocs\ci4-85\assets\files\template_import_jaccounting untuk button unduh template dengan nama file yang sama.
4) gunakan tabel  sc_im.penerimaankb_mst_imp,sc_im.penerimaankb_dtl_imp berikan validasi jika dokumen sudah ada di sc_trx.penerimaankb_dtl, sc_trx.penerimaankb 
jika docno sama, ada proses kroscek sebelum simpan final data pastikan juga ketika sudah klik simpan final dan selesai stagging cek jurnal,
jangan berikan nama tabel di interface tampilan dan keterangan, pastikan juga di sc_im dihapus setelah simpan final sukses ikuti alur trigger sc_trx.penerimaankb_dtl, sc_trx.penerimaankb dan sc_tmpnya agar tidak salah
jangan ubah modul lain, tambahkan di md jika ada perubahan di script, perbaiki logout ketika klik menu
   ========================================================================== */

BEGIN;


/* ==========================================================================
   0. MIGRASI: perbaiki tabel header yang terlanjur dibuat dengan PK ganda
   ==========================================================================
   Jika tabel sudah ada dan punya lebih dari satu PK, hapus PK lama
   dan pasang PK tunggal idurut. Aman dijalankan berulang.
   
   
 
 
   ========================================================================== */

DO $$
DECLARE
    v_pk_count INTEGER;
    v_pk_name  TEXT;
BEGIN
    IF to_regclass('sc_im.penerimaankb_mst_imp') IS NULL THEN
        RETURN;
    END IF;

    SELECT COUNT(*) INTO v_pk_count
    FROM pg_constraint con
    WHERE con.conrelid = 'sc_im.penerimaankb_mst_imp'::regclass
      AND con.contype = 'p';

    IF v_pk_count > 1 THEN
        -- Drop semua PK lama
        FOR v_pk_name IN
            SELECT con.conname
            FROM pg_constraint con
            WHERE con.conrelid = 'sc_im.penerimaankb_mst_imp'::regclass
              AND con.contype = 'p'
        LOOP
            EXECUTE format(
                'ALTER TABLE sc_im.penerimaankb_mst_imp DROP CONSTRAINT %I',
                v_pk_name
            );
            RAISE NOTICE 'Dropped old PK: %', v_pk_name;
        END LOOP;

        -- Pasang PK tunggal idurut jika belum ada
        IF NOT EXISTS (
            SELECT 1 FROM pg_constraint
            WHERE conrelid = 'sc_im.penerimaankb_mst_imp'::regclass
              AND contype = 'p'
        ) THEN
            ALTER TABLE sc_im.penerimaankb_mst_imp
                ADD CONSTRAINT pk_penerimaankb_mst_imp
                PRIMARY KEY (idurut);
            RAISE NOTICE 'Added PK: pk_penerimaankb_mst_imp (idurut)';
        END IF;
    ELSIF v_pk_count = 0 THEN
        -- Tabel ada tapi belum punya PK (mis. sempat dibuat tanpa PK)
        ALTER TABLE sc_im.penerimaankb_mst_imp
            ADD CONSTRAINT pk_penerimaankb_mst_imp
            PRIMARY KEY (idurut);
        RAISE NOTICE 'Added missing PK: pk_penerimaankb_mst_imp (idurut)';
    END IF;
END;
$$;


/* ==========================================================================
   1. TABEL HEADER IMPORT
   ==========================================================================
   PK    : idurut (surrogate)
   Unik  : (docno, inputby)
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.penerimaankb_mst_imp
(
    idurut          SERIAL PRIMARY KEY,

    docno           CHARACTER(30) NOT NULL,
    docdate         CHARACTER(20),
    cabang          CHARACTER(30),
    pemohon         CHARACTER(100),

    kdcustomer      CHARACTER(30),
    nmcustomer      CHARACTER(250),
    alamatcustomer  TEXT,

    prkkas          CHARACTER(20),
    nmprkkas        CHARACTER(100),
    np              CHARACTER(20),

    jthtempo        NUMERIC(18,2),
    isinclusive     CHARACTER(6),
    currcode        CHARACTER(3),
    kurs            NUMERIC(18,6),

    dpp             NUMERIC(18,2),
    jumlahpajak     NUMERIC(18,2),
    total           NUMERIC(18,2),

    status          CHARACTER(6) DEFAULT 'E',
    keterangan      TEXT,
    balance         NUMERIC(18,2),

    inputby         VARCHAR(50) NOT NULL DEFAULT 'IMPORT',
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,
    printby         VARCHAR(50),
    printdate       TIMESTAMP WITHOUT TIME ZONE,
    docnotmp        CHARACTER(30),

    total_item      INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT uq_penerimaankb_mst_imp
        UNIQUE (docno, inputby)
);

-- Pastikan kolom baru ada jika tabel sudah terlanjur dibuat (versi lama)
ALTER TABLE sc_im.penerimaankb_mst_imp
    ADD COLUMN IF NOT EXISTS nmprkkas        CHARACTER(100),
    ADD COLUMN IF NOT EXISTS kdcustomer      CHARACTER(30),
    ADD COLUMN IF NOT EXISTS nmcustomer      CHARACTER(250),
    ADD COLUMN IF NOT EXISTS alamatcustomer  TEXT,
    ADD COLUMN IF NOT EXISTS total_item      INTEGER NOT NULL DEFAULT 0;

-- Pastikan UNIQUE (docno, inputby) ada (idempoten)
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conrelid = 'sc_im.penerimaankb_mst_imp'::regclass
          AND conname  = 'uq_penerimaankb_mst_imp'
    ) THEN
        ALTER TABLE sc_im.penerimaankb_mst_imp
            ADD CONSTRAINT uq_penerimaankb_mst_imp
            UNIQUE (docno, inputby);
    END IF;
END;
$$;


/* ==========================================================================
   2. TABEL DETAIL IMPORT
   ==========================================================================
   PK    : idurut (surrogate)
   Unik  : (docno, uniqueid)
   ========================================================================== */

CREATE TABLE IF NOT EXISTS sc_im.penerimaankb_dtl_imp
(
    idurut          SERIAL PRIMARY KEY,

    docno           CHARACTER(30) NOT NULL,
    nobukti         CHARACTER(30),

    idcoa           CHARACTER(20),
    nmcoa           CHARACTER(250),
    remarks         TEXT,
    dk              CHARACTER(20),
    cabang          CHARACTER(30),

    nilai           NUMERIC(18,2) DEFAULT 0,
    nilaiakhir      NUMERIC(18,2),
    currcode        CHARACTER(3) DEFAULT 'IDR',
    kurs            NUMERIC(18,6) DEFAULT 1,

    uniqueid        VARCHAR(64),
    status          CHARACTER(6) DEFAULT 'E',

    inputby         VARCHAR(50) NOT NULL DEFAULT 'IMPORT',
    inputdate       TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby        VARCHAR(50),
    updatedate      TIMESTAMP WITHOUT TIME ZONE,
    docnotmp        CHARACTER(30),

    jurnalref       VARCHAR(30) DEFAULT 'NO',
    nilai_ref       NUMERIC(18,2) DEFAULT 0,

    CONSTRAINT uq_penerimaankb_dtl_imp
        UNIQUE (docno, uniqueid)
);

-- Pastikan kolom baru ada jika tabel sudah terlanjur dibuat (versi lama)
ALTER TABLE sc_im.penerimaankb_dtl_imp
    ADD COLUMN IF NOT EXISTS nilaiakhir   NUMERIC(18,2),
    ADD COLUMN IF NOT EXISTS currcode     CHARACTER(3) DEFAULT 'IDR',
    ADD COLUMN IF NOT EXISTS kurs         NUMERIC(18,6) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS jurnalref    VARCHAR(30) DEFAULT 'NO',
    ADD COLUMN IF NOT EXISTS nilai_ref    NUMERIC(18,2) DEFAULT 0;

-- Pastikan UNIQUE (docno, uniqueid) ada (idempoten)
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conrelid = 'sc_im.penerimaankb_dtl_imp'::regclass
          AND conname  = 'uq_penerimaankb_dtl_imp'
    ) THEN
        ALTER TABLE sc_im.penerimaankb_dtl_imp
            ADD CONSTRAINT uq_penerimaankb_dtl_imp
            UNIQUE (docno, uniqueid);
    END IF;
END;
$$;


/* ==========================================================================
   3. INDEX
   ========================================================================== */

CREATE INDEX IF NOT EXISTS idx_penerimaankb_dtl_imp_docno
    ON sc_im.penerimaankb_dtl_imp(docno);

CREATE INDEX IF NOT EXISTS idx_penerimaankb_dtl_imp_idcoa
    ON sc_im.penerimaankb_dtl_imp(idcoa);

CREATE INDEX IF NOT EXISTS idx_penerimaankb_dtl_imp_uniqueid
    ON sc_im.penerimaankb_dtl_imp(uniqueid);


/* ==========================================================================
   4. TRIGGER: AUTO-ISI uniqueid + nilaiakhir + dk
   ==========================================================================
   - uniqueid otomatis jika kosong.
   - nilaiakhir = COALESCE(nilaiakhir, nilai) — padanan penerimaankb_finalize.
   - dk default 'D' jika kosong.
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.tr_penerimaankb_dtl_imp_prepare()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    /* 1. AUTO uniqueid */
    IF NEW.uniqueid IS NULL OR BTRIM(NEW.uniqueid) = '' THEN
        NEW.uniqueid := md5(
            COALESCE(NEW.docno, '')
            || '|' || COALESCE(NEW.idcoa, '')
            || '|' || COALESCE(NEW.nobukti, '')
            || '|' || COALESCE(NEW.idurut::TEXT, '')
        );
    END IF;

    /* 2. nilaiakhir = COALESCE(nilaiakhir, nilai) */
    IF NEW.nilaiakhir IS NULL THEN
        NEW.nilaiakhir := COALESCE(NEW.nilai, 0);
    END IF;

    /* 3. Default dk */
    IF NEW.dk IS NULL OR BTRIM(NEW.dk) = '' THEN
        NEW.dk := 'D';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_penerimaankb_dtl_imp_prepare
    ON sc_im.penerimaankb_dtl_imp;

CREATE TRIGGER trg_penerimaankb_dtl_imp_prepare
BEFORE INSERT OR UPDATE
ON sc_im.penerimaankb_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.tr_penerimaankb_dtl_imp_prepare();


/* ==========================================================================
   5. FUNCTION: REFRESH HEADER DARI DETAIL
   ========================================================================== */

CREATE OR REPLACE FUNCTION sc_im.fn_penerimaankb_refresh_header(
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
    FROM sc_im.penerimaankb_dtl_imp
    WHERE BTRIM(docno) = BTRIM(p_docno)
      AND inputby = p_inputby;

    IF v_total = 0 THEN
        DELETE FROM sc_im.penerimaankb_mst_imp
        WHERE BTRIM(docno) = BTRIM(p_docno)
          AND inputby = p_inputby;
        RETURN;
    END IF;

    INSERT INTO sc_im.penerimaankb_mst_imp
    (
        docno, status, total_item, inputby, inputdate
    )
    VALUES
    (
        p_docno, 'E', v_total, p_inputby, CURRENT_TIMESTAMP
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

CREATE OR REPLACE FUNCTION sc_im.fn_penerimaankb_dtl_imp_sync_header()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP IN ('INSERT','UPDATE') THEN
        PERFORM sc_im.fn_penerimaankb_refresh_header(NEW.docno, NEW.inputby);
    END IF;

    IF TG_OP IN ('UPDATE','DELETE') THEN
        PERFORM sc_im.fn_penerimaankb_refresh_header(OLD.docno, OLD.inputby);
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$;

DROP TRIGGER IF EXISTS trg_penerimaankb_dtl_imp_sync_header
    ON sc_im.penerimaankb_dtl_imp;

CREATE TRIGGER trg_penerimaankb_dtl_imp_sync_header
AFTER INSERT OR UPDATE OR DELETE
ON sc_im.penerimaankb_dtl_imp
FOR EACH ROW
EXECUTE FUNCTION sc_im.fn_penerimaankb_dtl_imp_sync_header();


/* ==========================================================================
   7. VIEW BANTU IMPORT
   ========================================================================== */

CREATE OR REPLACE VIEW sc_im.v_penerimaankb_import AS
SELECT
    d.idurut,
    d.docno,
    d.nobukti,
    d.idcoa,
    d.nmcoa,
    d.dk,
    d.nilai,
    d.nilaiakhir,
    d.currcode,
    d.kurs,
    d.status        AS detail_status,
    h.status        AS header_status,
    h.cabang,
    h.prkkas,
    h.kdcustomer,
    h.nmcustomer,
    h.total_item
FROM sc_im.penerimaankb_dtl_imp d
LEFT JOIN sc_im.penerimaankb_mst_imp h
       ON BTRIM(h.docno) = BTRIM(d.docno)
      AND h.inputby = d.inputby;


/* ==========================================================================
   8. CONTOH IMPORT
   ========================================================================== */

INSERT INTO sc_im.penerimaankb_mst_imp
(
    docno, docdate, cabang, pemohon,
    kdcustomer, nmcustomer, alamatcustomer,
    prkkas, nmprkkas, np,
    jthtempo, isinclusive, currcode, kurs,
    dpp, jumlahpajak, total,
    status, keterangan, balance, inputby
)
VALUES
(
    'BKM/2612/PT0001', '2026-12-12', 'JTS1', 'ADMIN',
    'CUST001', 'PT CUSTOMER ABC', 'Jl. Contoh No. 1',
    '1111001', 'BANK MANDIRI', '1234567890',
    30, 'NO', 'IDR', 1,
    10000000, 0, 10000000,
    'E', 'Penerimaan dari customer', 10000000, 'IMPORT'
)
ON CONFLICT (docno, inputby)
DO UPDATE SET
    docdate         = EXCLUDED.docdate,
    cabang          = EXCLUDED.cabang,
    pemohon         = EXCLUDED.pemohon,
    kdcustomer      = EXCLUDED.kdcustomer,
    nmcustomer      = EXCLUDED.nmcustomer,
    alamatcustomer  = EXCLUDED.alamatcustomer,
    prkkas          = EXCLUDED.prkkas,
    nmprkkas        = EXCLUDED.nmprkkas,
    np              = EXCLUDED.np,
    jthtempo        = EXCLUDED.jthtempo,
    isinclusive     = EXCLUDED.isinclusive,
    currcode        = EXCLUDED.currcode,
    kurs            = EXCLUDED.kurs,
    dpp             = EXCLUDED.dpp,
    jumlahpajak     = EXCLUDED.jumlahpajak,
    total           = EXCLUDED.total,
    keterangan      = EXCLUDED.keterangan,
    balance         = EXCLUDED.balance,
    updatedate      = CURRENT_TIMESTAMP;

INSERT INTO sc_im.penerimaankb_dtl_imp
(
    docno, nobukti, idcoa, nmcoa, remarks, dk, cabang,
    nilai, nilaiakhir, currcode, kurs,
    status, inputby
)
VALUES
(
    'BKM/2612/PT0001', 'BKM/2612/PT0001-01',
    '1111001', 'BANK MANDIRI', 'Penerimaan transfer', 'D', 'JTS1',
    10000000, 10000000, 'IDR', 1,
    'E', 'IMPORT'
),
(
    'BKM/2612/PT0001', 'BKM/2612/PT0001-02',
    '1122001', 'PIUTANG USAHA', 'Pelunasan piutang', 'K', 'JTS1',
    10000000, 10000000, 'IDR', 1,
    'E', 'IMPORT'
)
ON CONFLICT (docno, uniqueid)
DO UPDATE SET
    nobukti     = EXCLUDED.nobukti,
    idcoa       = EXCLUDED.idcoa,
    nmcoa       = EXCLUDED.nmcoa,
    remarks     = EXCLUDED.remarks,
    dk          = EXCLUDED.dk,
    cabang      = EXCLUDED.cabang,
    nilai       = EXCLUDED.nilai,
    nilaiakhir  = EXCLUDED.nilaiakhir,
    currcode    = EXCLUDED.currcode,
    kurs        = EXCLUDED.kurs,
    updatedate  = CURRENT_TIMESTAMP;


/* ==========================================================================
   9. VERIFIKASI
   ========================================================================== */

/* 9.1 Cek PK tunggal — harus 1 baris per tabel */
SELECT
    c.relname AS table_name,
    con.conname AS constraint_name,
    con.contype AS type
FROM pg_constraint con
JOIN pg_class c ON c.oid = con.conrelid
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'sc_im'
  AND c.relname IN ('penerimaankb_mst_imp','penerimaankb_dtl_imp')
  AND con.contype = 'p'
ORDER BY c.relname;

/* 9.2 Header otomatis terbentuk */
SELECT
    docno, inputby, status, total_item, cabang, prkkas, kdcustomer
FROM sc_im.penerimaankb_mst_imp
ORDER BY docno;

/* 9.3 Detail + header */
SELECT *
FROM sc_im.v_penerimaankb_import
ORDER BY docno, idurut;

/* 9.4 Pastikan nilaiakhir terisi */
SELECT
    docno, idurut, nobukti, idcoa, dk, nilai, nilaiakhir,
    CASE WHEN nilaiakhir IS NULL THEN 'MISSING' ELSE 'OK' END AS status_nilaiakhir
FROM sc_im.penerimaankb_dtl_imp
ORDER BY docno, idurut;

/* 9.5 Konsistensi total_item vs count detail */
SELECT
    h.docno, h.inputby, h.total_item,
    COUNT(d.idurut) AS detail_count,
    CASE WHEN h.total_item = COUNT(d.idurut) THEN 'OK' ELSE 'MISMATCH' END AS status
FROM sc_im.penerimaankb_mst_imp h
LEFT JOIN sc_im.penerimaankb_dtl_imp d
       ON BTRIM(d.docno) = BTRIM(h.docno)
      AND d.inputby = h.inputby
GROUP BY h.docno, h.inputby, h.total_item
ORDER BY h.docno;


COMMIT;


/* ==========================================================================
   SELESAI
   ==========================================================================
   Perbaikan utama:
   - PK ganda dihapus. idurut = PK tunggal, (docno, inputby) = UNIQUE.
   - Blok migrasi (Bagian 0) memperbaiki tabel yang terlanjur dibuat
     dengan PK ganda.
   - ALTER TABLE ADD COLUMN IF NOT EXISTS untuk kolom yang mungkin
     belum ada di tabel versi lama.
   - UNIQUE constraint dipasang dengan guard (idempoten).

   Catatan:
   - Import 2 tahap: header dulu, detail kemudian.
   - nilaiakhir otomatis = COALESCE(nilaiakhir, nilai) oleh trigger.
   - uniqueid otomatis = md5(docno||idcoa||nobukti||idurut) jika kosong.
   - dk default 'D' jika kosong.
   - status default 'E' (draft).
   - Tidak menyentuh sc_trx / sc_tmp.
   ========================================================================== */