--##############################################################################
-- PATCH SALES ORDER - POSTGRESQL  (REV 5)
-- ONE-SHOT EXECUTION: DROP + CREATE ULANG + TRIGGER + FUNCTION
--
-- PERINGATAN:
--   Script ini MENGHAPUS seluruh data:
--     - sc_tmp.salesorder, sc_tmp.salesorder_dtl
--     - sc_trx.salesorder, sc_trx.salesorder_dtl
--   Jalankan HANYA pada database DEVELOPMENT / hasil backup.
--   WAJIB backup sebelum eksekusi.
--
-- Perubahan REV 5 (dibanding REV 4):
--   - Kolom detail `nameitem` DIGANTI NAMA menjadi `nameitemcust` CHAR(100)
--     di sc_tmp.salesorder_dtl dan sc_trx.salesorder_dtl.
--   - Semua INSERT...SELECT di function disesuaikan.
--   - Header tetap: customerdestination, customerdestination_addr,
--     trader, trader_addr, enduser, enduser_addr, ordernumber, ordernumber_ref
--   - Detail tetap: grade, sizes, cutlhmm, unitlh, nameitemcust
--
-- Prasyarat object yang HARUS sudah ada:
--   - sc_log.fn_get_user_ip(text)         -> text
--   - sc_log.fn_log_transaction(...)      -> sesuai signature existing
--##############################################################################

BEGIN;

-- ============================================================================
-- 0. DROP OBJECTS
-- ============================================================================
DROP TRIGGER IF EXISTS tr_salesorder_finalize ON sc_tmp.salesorder;
DROP TRIGGER IF EXISTS tr_salesorder          ON sc_trx.salesorder;

DROP FUNCTION IF EXISTS sc_tmp.tr_salesorder_finalize();
DROP FUNCTION IF EXISTS sc_trx.tr_salesorder();

DROP TABLE IF EXISTS sc_tmp.salesorder_dtl CASCADE;
DROP TABLE IF EXISTS sc_tmp.salesorder     CASCADE;
DROP TABLE IF EXISTS sc_trx.salesorder_dtl CASCADE;
DROP TABLE IF EXISTS sc_trx.salesorder     CASCADE;

-- ============================================================================
-- 1. HEADER TEMPORARY
-- ============================================================================
CREATE TABLE sc_tmp.salesorder (
    idurut                      SERIAL PRIMARY KEY,
    idurut_view                 INTEGER,
    docno                       VARCHAR(30) NOT NULL,
    cabang                      VARCHAR(10),
    docdate                     DATE,
    pemohon                     VARCHAR(50),
    kdcustomer                  VARCHAR(20),
    nmcustomer                  VARCHAR(100),
    alamatcustomer              TEXT,
    customerdestination         CHARACTER(150),
    customerdestination_addr    TEXT,
    trader                      CHARACTER(150),
    trader_addr                 TEXT,
    enduser                     CHARACTER(150),
    enduser_addr                TEXT,
    jthtempo                    NUMERIC(18,4),
    delivdate                   DATE,
    isopenprice                 BOOLEAN DEFAULT FALSE,
    pocust                      VARCHAR(50),
    nodp                        VARCHAR(50),
    ordernumber                 CHARACTER(20),
    ordernumber_ref             CHARACTER(20),
    kdsalesman                  VARCHAR(20),
    gradecustomer               VARCHAR(20),
    idtax                       VARCHAR(20),
    isinclusive                 BOOLEAN DEFAULT FALSE,
    currcode                    VARCHAR(10),
    kurs                        NUMERIC(18,4),
    dpp                         NUMERIC(18,4),
    jumlahpajak                 NUMERIC(18,4),
    total                       NUMERIC(18,4),
    keterangan                  TEXT,
    status                      CHAR(1) DEFAULT 'E',
    inputby                     VARCHAR(50),
    inputdate                   TIMESTAMP DEFAULT now(),
    updateby                    VARCHAR(50),
    updatedate                  TIMESTAMP,
    printby                     VARCHAR(50),
    printdate                   TIMESTAMP,
    printcount                  INTEGER DEFAULT 0,
    docnotmp                    VARCHAR(30),
    CONSTRAINT uq_tmp_salesorder_docno UNIQUE (docno)
);

-- ============================================================================
-- 2. DETAIL TEMPORARY
-- ============================================================================
CREATE TABLE sc_tmp.salesorder_dtl (
    idurut              SERIAL PRIMARY KEY,
    idurut_view         INTEGER,
    docno               VARCHAR(30) NOT NULL,
    idbarang            VARCHAR(30),
    uniqueid            VARCHAR(50),
    nmbarang            VARCHAR(150),
    nameitemcust        CHAR(100),                  -- REV 5 (rename dari nameitem)
    idprincipal         VARCHAR(20),
    idgudang            VARCHAR(20),
    idspec              VARCHAR(50),
    unit                VARCHAR(20),
    grade               CHAR(50),
    sizes               CHAR(50),
    cutlhmm             NUMERIC(18,4),
    unitlh              CHAR(20) DEFAULT 'MM',
    qty                 NUMERIC(18,4),
    harga               NUMERIC(18,4),
    nilai               NUMERIC(18,4),
    nilaikonversi       NUMERIC(18,4),
    nilaipajak          NUMERIC(18,4),
    qtypenjualan        NUMERIC(18,4),
    qtyretur            NUMERIC(18,4),
    qtydo               NUMERIC(18,4),
    kurs                NUMERIC(18,4),
    idtax               VARCHAR(20),
    currcode            VARCHAR(10),
    bomdesc             TEXT,
    multidisc           NUMERIC(18,4),
    inputby             VARCHAR(50),
    inputdate           TIMESTAMP DEFAULT now(),
    status              CHAR(1) DEFAULT 'F',
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP,
    docnotmp            VARCHAR(30),
    etd                 DATE,
    eta                 DATE,
    description         TEXT
);

-- ============================================================================
-- 3. HEADER TRANSAKSI
-- ============================================================================
CREATE TABLE sc_trx.salesorder (
    idurut                      SERIAL PRIMARY KEY,
    idurut_view                 INTEGER,
    docno                       VARCHAR(30) NOT NULL,
    cabang                      VARCHAR(10),
    docdate                     DATE,
    pemohon                     VARCHAR(50),
    kdcustomer                  VARCHAR(20),
    nmcustomer                  VARCHAR(100),
    alamatcustomer              TEXT,
    customerdestination         CHARACTER(150),
    customerdestination_addr    TEXT,
    trader                      CHARACTER(150),
    trader_addr                 TEXT,
    enduser                     CHARACTER(150),
    enduser_addr                TEXT,
    jthtempo                    NUMERIC(18,4),
    delivdate                   DATE,
    isopenprice                 BOOLEAN DEFAULT FALSE,
    pocust                      VARCHAR(50),
    nodp                        VARCHAR(50),
    ordernumber                 CHARACTER(20),
    ordernumber_ref             CHARACTER(20),
    kdsalesman                  VARCHAR(20),
    gradecustomer               VARCHAR(20),
    idtax                       VARCHAR(20),
    isinclusive                 BOOLEAN DEFAULT FALSE,
    currcode                    VARCHAR(10),
    kurs                        NUMERIC(18,4),
    dpp                         NUMERIC(18,4),
    jumlahpajak                 NUMERIC(18,4),
    total                       NUMERIC(18,4),
    keterangan                  TEXT,
    status                      CHAR(1) DEFAULT 'F',
    inputby                     VARCHAR(50),
    inputdate                   TIMESTAMP DEFAULT now(),
    updateby                    VARCHAR(50),
    updatedate                  TIMESTAMP,
    printby                     VARCHAR(50),
    printdate                   TIMESTAMP,
    printcount                  INTEGER DEFAULT 0,
    docnotmp                    VARCHAR(30),
    CONSTRAINT uq_trx_salesorder_docno UNIQUE (docno)
);

-- ============================================================================
-- 4. DETAIL TRANSAKSI
-- ============================================================================
CREATE TABLE sc_trx.salesorder_dtl (
    idurut              SERIAL PRIMARY KEY,
    idurut_view         INTEGER,
    docno               VARCHAR(30) NOT NULL,
    idbarang            VARCHAR(30),
    uniqueid            VARCHAR(50),
    nmbarang            VARCHAR(150),
    nameitemcust        CHAR(100),                  -- REV 5 (rename dari nameitem)
    idprincipal         VARCHAR(20),
    idgudang            VARCHAR(20),
    idspec              VARCHAR(50),
    unit                VARCHAR(20),
    grade               CHAR(50),
    sizes               CHAR(50),
    cutlhmm             NUMERIC(18,4),
    unitlh              CHAR(20) DEFAULT 'MM',
    qty                 NUMERIC(18,4),
    harga               NUMERIC(18,4),
    nilai               NUMERIC(18,4),
    nilaikonversi       NUMERIC(18,4),
    nilaipajak          NUMERIC(18,4),
    qtypenjualan        NUMERIC(18,4),
    qtyretur            NUMERIC(18,4),
    qtydo               NUMERIC(18,4),
    kurs                NUMERIC(18,4),
    idtax               VARCHAR(20),
    currcode            VARCHAR(10),
    bomdesc             TEXT,
    multidisc           NUMERIC(18,4),
    inputby             VARCHAR(50),
    inputdate           TIMESTAMP DEFAULT now(),
    status              CHAR(1) DEFAULT 'F',
    updateby            VARCHAR(50),
    updatedate          TIMESTAMP,
    docnotmp            VARCHAR(30),
    etd                 DATE,
    eta                 DATE,
    description         TEXT
);

-- ============================================================================
-- 5. INDEX
-- ============================================================================
CREATE INDEX idx_tmp_so_view     ON sc_tmp.salesorder     (idurut_view);
CREATE INDEX idx_tmp_so_dtl_view ON sc_tmp.salesorder_dtl (docno, idurut_view);
CREATE INDEX idx_trx_so_view     ON sc_trx.salesorder     (idurut_view);
CREATE INDEX idx_trx_so_dtl_view ON sc_trx.salesorder_dtl (docno, idurut_view);

-- ============================================================================
-- 6. FUNCTION: sc_tmp.tr_salesorder_finalize()
-- ============================================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_salesorder_finalize()
RETURNS trigger
LANGUAGE plpgsql
AS $BODY$
DECLARE
    v_docno       TEXT;
    v_inputby     TEXT;
    v_idurut      INTEGER;
    v_num         TEXT;
    v_num_int     BIGINT;
    v_base_docno  TEXT;
    v_new_docno   TEXT;
    v_client_ip   TEXT;
    v_docnotmp    TEXT;
    v_new_view    INTEGER;
BEGIN
    IF NOT (
        (OLD.status = 'E' AND NEW.status = 'F') OR
        (OLD.status = 'E' AND NEW.status = 'C')
    ) THEN
        RETURN NEW;
    END IF;

    v_inputby   := NEW.inputby;
    v_idurut    := NEW.idurut;
    v_docno     := BTRIM(NEW.docno);
    v_docnotmp  := NULLIF(BTRIM(NEW.docnotmp), '');
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    -- ===================== NORMAL FINALIZE E -> F ========================
    IF OLD.status = 'E' AND NEW.status = 'F' AND v_docnotmp IS NULL THEN

        IF v_docno IS NULL OR v_docno = '' THEN
            RAISE EXCEPTION 'Nomor Sales Order tidak boleh kosong';
        END IF;

        IF v_docno !~ '[0-9]+$' THEN
            RAISE EXCEPTION
                'Format nomor Sales Order tidak valid (harus diakhiri angka): %',
                v_docno;
        END IF;

        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        v_num        := substring(v_docno FROM '([0-9]+)$');

        PERFORM pg_advisory_xact_lock(hashtextextended(v_base_docno, 0));

        v_new_docno := v_docno;

        LOOP
            EXIT WHEN NOT EXISTS (
                SELECT 1 FROM sc_trx.salesorder so
                WHERE BTRIM(so.docno) = v_new_docno
            );

            v_num := substring(v_new_docno FROM '([0-9]+)$');
            IF v_num IS NULL OR v_num = '' THEN
                RAISE EXCEPTION 'Tidak dapat membaca nomor urut dari dokumen: %', v_new_docno;
            END IF;

            v_num_int   := v_num::BIGINT + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');

            IF length(v_new_docno) > 30 THEN
                RAISE EXCEPTION 'Nomor Sales Order melebihi 30 karakter: %', v_new_docno;
            END IF;
        END LOOP;

        v_docno := v_new_docno;

        SELECT COALESCE(MAX(idurut_view), 0) + 1 INTO v_new_view
        FROM sc_trx.salesorder;

        INSERT INTO sc_trx.salesorder (
            idurut_view, docno, cabang, docdate, pemohon, kdcustomer,
            nmcustomer, alamatcustomer,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            jthtempo, delivdate, isopenprice, pocust, nodp,
            ordernumber, ordernumber_ref,
            kdsalesman, gradecustomer, idtax, isinclusive,
            currcode, kurs, dpp, jumlahpajak, total, keterangan,
            status, inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, docnotmp
        )
        SELECT
            v_new_view, v_docno, cabang, docdate, pemohon, kdcustomer,
            nmcustomer, alamatcustomer,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            jthtempo, delivdate, isopenprice, pocust, nodp,
            ordernumber, ordernumber_ref,
            kdsalesman, gradecustomer, idtax, isinclusive,
            currcode, kurs, dpp, jumlahpajak, total, keterangan,
            'F', inputby, inputdate, updateby, updatedate,
            printby, printdate, COALESCE(printcount, 0), docnotmp
        FROM sc_tmp.salesorder
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Header temporary SO tidak ditemukan. docno=%, inputby=%, idurut=%',
                OLD.docno, v_inputby, v_idurut;
        END IF;

        INSERT INTO sc_trx.salesorder_dtl (
            idurut_view, docno, idbarang, uniqueid, nmbarang, nameitemcust,
            idprincipal, idgudang, idspec, unit,
            grade, sizes, cutlhmm, unitlh,
            qty, harga, nilai, nilaikonversi, nilaipajak,
            qtypenjualan, qtyretur, qtydo,
            kurs, idtax, currcode,
            bomdesc, multidisc,
            inputby, inputdate, status, updateby, updatedate,
            etd, eta, description
        )
        SELECT
            ROW_NUMBER() OVER (
                ORDER BY COALESCE(idurut_view, idurut), idurut
            )::INTEGER,
            v_docno, idbarang, uniqueid, nmbarang, nameitemcust,
            idprincipal, idgudang, idspec, unit,
            grade, sizes, cutlhmm, COALESCE(unitlh, 'MM'),
            qty, harga, nilai, nilaikonversi, nilaipajak,
            qtypenjualan, qtyretur, qtydo,
            kurs, idtax, currcode,
            bomdesc, multidisc,
            inputby, inputdate, COALESCE(status, 'F'),
            updateby, updatedate,
            etd, eta, description
        FROM sc_tmp.salesorder_dtl
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND inputby = v_inputby;

        PERFORM sc_log.fn_log_transaction(
            v_docno::CHAR(30), NULL, 'I.S', 'I.S.B.1', 'I',
            v_inputby, v_client_ip, v_inputby
        );

        DELETE FROM sc_tmp.salesorder_dtl
        WHERE BTRIM(docno) = BTRIM(OLD.docno) AND inputby = v_inputby;

        DELETE FROM sc_tmp.salesorder
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

    -- ===================== DOCNOTMP FLOW E -> F =========================
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND v_docnotmp IS NOT NULL THEN

        DELETE FROM sc_trx.salesorder_dtl WHERE BTRIM(docno) = v_docnotmp;
        DELETE FROM sc_trx.salesorder     WHERE BTRIM(docno) = v_docnotmp;

        SELECT COALESCE(MAX(idurut_view), 0) + 1 INTO v_new_view
        FROM sc_trx.salesorder;

        INSERT INTO sc_trx.salesorder (
            idurut_view, docno, cabang, docdate, pemohon, kdcustomer,
            nmcustomer, alamatcustomer,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            jthtempo, delivdate, isopenprice, pocust, nodp,
            ordernumber, ordernumber_ref,
            kdsalesman, gradecustomer, idtax, isinclusive,
            currcode, kurs, dpp, jumlahpajak, total, keterangan,
            status, inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, docnotmp
        )
        SELECT
            v_new_view, v_docnotmp, cabang, docdate, pemohon, kdcustomer,
            nmcustomer, alamatcustomer,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            jthtempo, delivdate, isopenprice, pocust, nodp,
            ordernumber, ordernumber_ref,
            kdsalesman, gradecustomer, idtax, isinclusive,
            currcode, kurs, dpp, jumlahpajak, total, keterangan,
            status, inputby, inputdate, updateby, updatedate,
            printby, printdate, COALESCE(printcount, 0), docnotmp
        FROM sc_tmp.salesorder
        WHERE BTRIM(docno) = BTRIM(NEW.docno);

        IF NOT FOUND THEN
            RAISE EXCEPTION 'Header temporary SO DOCNOTMP tidak ditemukan: %', NEW.docno;
        END IF;

        INSERT INTO sc_trx.salesorder_dtl (
            idurut_view, docno, idbarang, uniqueid, nmbarang, nameitemcust,
            idprincipal, idgudang, idspec, unit,
            grade, sizes, cutlhmm, unitlh,
            qty, harga, nilai, nilaikonversi, nilaipajak,
            qtypenjualan, qtyretur, qtydo,
            kurs, idtax, currcode,
            bomdesc, multidisc,
            inputby, inputdate, status, updateby, updatedate,
            docnotmp, etd, eta, description
        )
        SELECT
            ROW_NUMBER() OVER (
                ORDER BY COALESCE(idurut_view, idurut), idurut
            )::INTEGER,
            v_docnotmp, idbarang, uniqueid, nmbarang, nameitemcust,
            idprincipal, idgudang, idspec, unit,
            grade, sizes, cutlhmm, COALESCE(unitlh, 'MM'),
            qty, harga, nilai, nilaikonversi, nilaipajak,
            qtypenjualan, qtyretur, qtydo,
            kurs, idtax, currcode,
            bomdesc, multidisc,
            inputby, inputdate, COALESCE(status, 'F'),
            updateby, updatedate,
            docnotmp, etd, eta, description
        FROM sc_tmp.salesorder_dtl
        WHERE BTRIM(docno) = BTRIM(NEW.docno);

        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.B.1', 'U',
            COALESCE(NEW.updateby, NEW.inputby),
            v_client_ip,
            COALESCE(NEW.updateby, NEW.inputby)
        );

        DELETE FROM sc_tmp.salesorder_dtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.salesorder     WHERE BTRIM(docno) = BTRIM(NEW.docno);

    -- ============================ CANCEL E -> C =========================
    ELSIF OLD.status = 'E' AND NEW.status = 'C' THEN

        IF NEW.printby IS NOT NULL
           AND BTRIM(NEW.printby) <> ''
           AND NEW.printdate IS NOT NULL THEN
            UPDATE sc_trx.salesorder SET status = 'P' WHERE BTRIM(docno) = v_docnotmp;
        ELSE
            UPDATE sc_trx.salesorder SET status = 'F' WHERE BTRIM(docno) = v_docnotmp;
        END IF;

        DELETE FROM sc_tmp.salesorder_dtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.salesorder     WHERE BTRIM(docno) = BTRIM(NEW.docno);
    END IF;

    RETURN NEW;
END;
$BODY$;

-- ============================================================================
-- 7. FUNCTION: sc_trx.tr_salesorder()
-- ============================================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_salesorder()
RETURNS trigger
LANGUAGE plpgsql
COST 100
VOLATILE
AS $BODY$
DECLARE
    v_client_ip TEXT;
    v_inputby   TEXT;
BEGIN
    IF OLD.status IS NOT DISTINCT FROM NEW.status THEN
        RETURN NEW;
    END IF;

    v_inputby   := COALESCE(NEW.updateby, NEW.inputby);
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    IF OLD.status = 'F' AND NEW.status = 'C' THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.B.1', 'C',
            v_inputby, v_client_ip, v_inputby
        );
    END IF;

    IF OLD.status = 'F' AND NEW.status = 'E' THEN

        DELETE FROM sc_tmp.salesorder_dtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.salesorder     WHERE BTRIM(docno) = BTRIM(NEW.docno);

        INSERT INTO sc_tmp.salesorder (
            idurut_view, docno, cabang, docdate, pemohon, kdcustomer,
            nmcustomer, alamatcustomer,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            jthtempo, delivdate, isopenprice, pocust, nodp,
            ordernumber, ordernumber_ref,
            kdsalesman, gradecustomer, idtax, isinclusive,
            currcode, kurs, dpp, jumlahpajak, total, keterangan,
            status, inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, docnotmp
        )
        SELECT
            COALESCE(so.idurut_view, so.idurut),
            so.docno, so.cabang, so.docdate, so.pemohon, so.kdcustomer,
            so.nmcustomer, so.alamatcustomer,
            so.customerdestination, so.customerdestination_addr,
            so.trader, so.trader_addr, so.enduser, so.enduser_addr,
            so.jthtempo, so.delivdate, so.isopenprice, so.pocust, so.nodp,
            so.ordernumber, so.ordernumber_ref,
            so.kdsalesman, so.gradecustomer, so.idtax, so.isinclusive,
            so.currcode, so.kurs, so.dpp, so.jumlahpajak, so.total, so.keterangan,
            so.status, so.inputby, so.inputdate, so.updateby, so.updatedate,
            so.printby, so.printdate, COALESCE(so.printcount, 0),
            COALESCE(NULLIF(BTRIM(so.docnotmp), ''), NEW.docno)
        FROM sc_trx.salesorder so
        WHERE BTRIM(so.docno) = BTRIM(NEW.docno);

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Header transaksi SO tidak ditemukan saat revisi F->E: %',
                NEW.docno;
        END IF;

        INSERT INTO sc_tmp.salesorder_dtl (
            idurut_view, docno, idbarang, uniqueid, nmbarang, nameitemcust,
            idprincipal, idgudang, idspec, unit,
            grade, sizes, cutlhmm, unitlh,
            qty, harga, nilai, nilaikonversi, nilaipajak,
            qtypenjualan, qtyretur, qtydo,
            kurs, idtax, currcode,
            bomdesc, multidisc,
            inputby, inputdate, status, updateby, updatedate,
            docnotmp, etd, eta, description
        )
        SELECT
            ROW_NUMBER() OVER (
                ORDER BY COALESCE(d.idurut_view, d.idurut), d.idurut
            )::INTEGER,
            NEW.docno, d.idbarang, d.uniqueid, d.nmbarang, d.nameitemcust,
            d.idprincipal, d.idgudang, d.idspec, d.unit,
            d.grade, d.sizes, d.cutlhmm, COALESCE(d.unitlh, 'MM'),
            d.qty, d.harga, d.nilai, d.nilaikonversi, d.nilaipajak,
            d.qtypenjualan, d.qtyretur, d.qtydo,
            d.kurs, d.idtax, d.currcode,
            d.bomdesc, d.multidisc,
            d.inputby, d.inputdate, COALESCE(d.status, 'F'),
            d.updateby, d.updatedate,
            COALESCE(NULLIF(BTRIM(d.docnotmp), ''), NEW.docno),
            d.etd, d.eta, d.description
        FROM sc_trx.salesorder_dtl d
        WHERE BTRIM(d.docno) = BTRIM(NEW.docno);

    END IF;

    RETURN NEW;
END;
$BODY$;

ALTER FUNCTION sc_trx.tr_salesorder() OWNER TO postgres;

-- ============================================================================
-- 8. PASANG TRIGGER
-- ============================================================================
CREATE TRIGGER tr_salesorder_finalize
    AFTER UPDATE ON sc_tmp.salesorder
    FOR EACH ROW
    EXECUTE FUNCTION sc_tmp.tr_salesorder_finalize();

CREATE TRIGGER tr_salesorder
    AFTER UPDATE ON sc_trx.salesorder
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_salesorder();

COMMIT;

-- ============================================================================
-- 9. VERIFIKASI
-- ============================================================================
-- SELECT table_schema, table_name, column_name, data_type, column_default
-- FROM information_schema.columns
-- WHERE column_name IN (
--     'customerdestination','customerdestination_addr',
--     'trader','trader_addr','enduser','enduser_addr',
--     'ordernumber','ordernumber_ref')
--   AND table_schema IN ('sc_tmp','sc_trx')
--   AND table_name = 'salesorder'
-- ORDER BY table_schema, column_name;
--
-- SELECT table_schema, table_name, column_name, data_type, column_default
-- FROM information_schema.columns
-- WHERE column_name IN ('grade','sizes','cutlhmm','unitlh','nameitemcust')
--   AND table_schema IN ('sc_tmp','sc_trx')
--   AND table_name = 'salesorder_dtl'
-- ORDER BY table_schema, column_name;


--##############################################################################
-- OPSI B (ALTER, TANPA DROP) - DATA AMAN
-- Pakai blok ini HANYA jika tidak mau kehilangan data existing.
-- Setelah ALTER, WAJIB replace kedua function di atas (bagian 6 & 7)
-- agar kolom baru ikut ter-copy saat E->F / F->E.
--##############################################################################
/*
BEGIN;

ALTER TABLE sc_tmp.salesorder
    ADD COLUMN IF NOT EXISTS customerdestination      CHARACTER(150),
    ADD COLUMN IF NOT EXISTS customerdestination_addr TEXT,
    ADD COLUMN IF NOT EXISTS trader                   CHARACTER(150),
    ADD COLUMN IF NOT EXISTS trader_addr              TEXT,
    ADD COLUMN IF NOT EXISTS enduser                  CHARACTER(150),
    ADD COLUMN IF NOT EXISTS enduser_addr             TEXT,
    ADD COLUMN IF NOT EXISTS ordernumber              CHARACTER(20),
    ADD COLUMN IF NOT EXISTS ordernumber_ref          CHARACTER(20);

ALTER TABLE sc_trx.salesorder
    ADD COLUMN IF NOT EXISTS customerdestination      CHARACTER(150),
    ADD COLUMN IF NOT EXISTS customerdestination_addr TEXT,
    ADD COLUMN IF NOT EXISTS trader                   CHARACTER(150),
    ADD COLUMN IF NOT EXISTS trader_addr              TEXT,
    ADD COLUMN IF NOT EXISTS enduser                  CHARACTER(150),
    ADD COLUMN IF NOT EXISTS enduser_addr             TEXT,
    ADD COLUMN IF NOT EXISTS ordernumber              CHARACTER(20),
    ADD COLUMN IF NOT EXISTS ordernumber_ref          CHARACTER(20);

ALTER TABLE sc_tmp.salesorder_dtl
    ADD COLUMN IF NOT EXISTS grade        CHAR(50),
    ADD COLUMN IF NOT EXISTS sizes        CHAR(50),
    ADD COLUMN IF NOT EXISTS cutlhmm      NUMERIC(18,4),
    ADD COLUMN IF NOT EXISTS unitlh       CHAR(20) DEFAULT 'MM',
    ADD COLUMN IF NOT EXISTS nameitemcust CHAR(100);

ALTER TABLE sc_trx.salesorder_dtl
    ADD COLUMN IF NOT EXISTS grade        CHAR(50),
    ADD COLUMN IF NOT EXISTS sizes        CHAR(50),
    ADD COLUMN IF NOT EXISTS cutlhmm      NUMERIC(18,4),
    ADD COLUMN IF NOT EXISTS unitlh       CHAR(20) DEFAULT 'MM',
    ADD COLUMN IF NOT EXISTS nameitemcust CHAR(100);

COMMIT;
*/