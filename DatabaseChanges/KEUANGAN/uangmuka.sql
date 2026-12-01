-- =============================================================================
-- ONE SHOT REBUILD: MODUL UANG MUKA (UMT) - FINAL & AMAN
-- Alur: sc_trx(status F) --unpost--> sc_tmp(status E) --finalize--> sc_trx(status F)
-- =============================================================================
BEGIN;

-- =============================================================================
-- 1. DROP OBJECTS LAMA (idempotent)
-- =============================================================================
DROP TRIGGER  IF EXISTS tr_umt_finalize ON sc_tmp.umt;
DROP TRIGGER  IF EXISTS tr_umt          ON sc_trx.umt;
DROP FUNCTION IF EXISTS sc_tmp.tr_umt_finalize();
DROP FUNCTION IF EXISTS sc_trx.tr_umt();

-- =============================================================================
-- 2. TABEL STAGING (sc_tmp.umt) — status E (entry / belum final)
-- =============================================================================
CREATE TABLE IF NOT EXISTS sc_tmp.umt
(
    idurut       SERIAL       NOT NULL,
    docno        CHARACTER(30) NOT NULL,
    docdate      DATE,
    tipe_um      CHARACTER(1) NOT NULL DEFAULT 'P',
    cabang       CHARACTER(30),
    pemohon      CHARACTER(100),
    kdsupplier   CHARACTER(30),
    nmsupplier   CHARACTER(250),
    kdcustomer   CHARACTER(30),
    nmcustomer   CHARACTER(250),
    prkkas       CHARACTER(20),
    prkum        CHARACTER(20),
    idtax        CHARACTER(20),
    isinclusive  CHARACTER(6),
    currcode     CHARACTER(3),
    kurs         NUMERIC(18,6),
    dpp          NUMERIC(18,6),
    jumlahpajak  NUMERIC(18,6),
    total        NUMERIC(18,6),
    jthtempo     DATE,
    keterangan   TEXT,
    status       CHARACTER(6),
    inputby      VARCHAR(50),
    inputdate    TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby     VARCHAR(50),
    updatedate   TIMESTAMP WITHOUT TIME ZONE,
    docnotmp     CHARACTER(30),
    CONSTRAINT pk_tmp_umt PRIMARY KEY (docno)
);

-- =============================================================================
-- 3. TABEL FINAL (sc_trx.umt) — status F (sudah final / posted)
-- =============================================================================
CREATE TABLE IF NOT EXISTS sc_trx.umt
(
    idurut       SERIAL       NOT NULL,
    docno        CHARACTER(30) NOT NULL,
    docdate      DATE,
    tipe_um      CHARACTER(1) NOT NULL DEFAULT 'P',
    cabang       CHARACTER(30),
    pemohon      CHARACTER(100),
    kdsupplier   CHARACTER(30),
    nmsupplier   CHARACTER(250),
    kdcustomer   CHARACTER(30),
    nmcustomer   CHARACTER(250),
    prkkas       CHARACTER(20),
    prkum        CHARACTER(20),
    idtax        CHARACTER(20),
    isinclusive  CHARACTER(6),
    currcode     CHARACTER(3),
    kurs         NUMERIC(18,6),
    dpp          NUMERIC(18,6),
    jumlahpajak  NUMERIC(18,6),
    total        NUMERIC(18,6),
    jthtempo     DATE,
    keterangan   TEXT,
    status       CHARACTER(6),
    inputby      VARCHAR(50),
    inputdate    TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby     VARCHAR(50),
    updatedate   TIMESTAMP WITHOUT TIME ZONE,
    docnotmp     CHARACTER(30),
    CONSTRAINT pk_trx_umt PRIMARY KEY (docno)
);

-- =============================================================================
-- 4. FUNCTION FINALIZE (TMP -> TRX + JURNAL)
--    Flow 1: New Final (E -> F, docnotmp NULL)
--    Flow 2: Edit Existing (E -> F, docnotmp terisi)
--    Flow 3: Cancel Entry (E -> C)
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_umt_finalize()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_docno       TEXT;
    v_inputby     TEXT;
    v_idurut      INTEGER;
    v_base_docno  TEXT;
    v_new_docno   TEXT;
    v_num         TEXT;
    v_num_int     INTEGER;
    v_journal_type CHAR(6) := 'UMTITP';
    v_uniqueid    TEXT;
    v_target_doc  TEXT;
BEGIN
    v_inputby := NEW.inputby;
    v_idurut  := NEW.idurut;

    -- -------------------------------------------------------------------------
    -- FLOW 1: FINALISASI BARU (status E -> F, tanpa docnotmp)
    -- -------------------------------------------------------------------------
    IF OLD.status = 'E' AND NEW.status = 'F'
       AND COALESCE(BTRIM(NEW.docnotmp), '') = '' THEN

        v_docno := TRIM(NEW.docno);

        -- Anti duplikasi (idurut + inputby yang sama)
        IF EXISTS (
            SELECT 1 FROM sc_trx.umt
            WHERE idurut = v_idurut
              AND TRIM(COALESCE(inputby, '')) = TRIM(COALESCE(v_inputby, ''))
        ) THEN
            DELETE FROM sc_tmp.umt
            WHERE TRIM(docno) = TRIM(OLD.docno) AND idurut = v_idurut;
            RETURN NEW;
        END IF;

        -- Generate nomor dokumen baru (anti race condition)
        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        PERFORM pg_advisory_xact_lock(hashtext(v_base_docno));

        v_new_docno := v_docno;
        LOOP
            EXIT WHEN NOT EXISTS (
                SELECT 1 FROM sc_trx.umt WHERE TRIM(docno) = TRIM(v_new_docno)
            );
            v_num := regexp_replace(v_new_docno, '.*?([0-9]+)$', '\1');
            IF COALESCE(v_num, '') = '' THEN
                RAISE EXCEPTION 'Format DOCNO UMT tidak valid: %', v_new_docno;
            END IF;
            v_num_int   := v_num::INTEGER + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');
        END LOOP;
        v_docno := v_new_docno;

        v_uniqueid := md5(v_docno || '|UMT|' || clock_timestamp()::text);

        -- Insert header final
        INSERT INTO sc_trx.umt (
            idurut, docno, docdate, tipe_um, cabang, pemohon,
            kdsupplier, nmsupplier, kdcustomer, nmcustomer,
            prkkas, prkum, idtax, isinclusive, currcode, kurs,
            dpp, jumlahpajak, total, jthtempo, keterangan, status,
            inputby, inputdate, updateby, updatedate, docnotmp
        ) VALUES (
            NEW.idurut, v_docno, NEW.docdate, NEW.tipe_um, NEW.cabang, NEW.pemohon,
            NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
            NEW.prkkas, NEW.prkum, NEW.idtax, NEW.isinclusive, NEW.currcode, NEW.kurs,
            NEW.dpp, NEW.jumlahpajak, NEW.total, NEW.jthtempo, NEW.keterangan, 'F',
            NEW.inputby, NEW.inputdate, NEW.updateby, NEW.updatedate, NEW.docnotmp
        );

        -- Posting jurnal
        INSERT INTO sc_trx.transaction_dt (
            uniqueid, docno, doctype, journal_type, docdate, idbranch, cabang,
            type_in_out, kdsupplier, nsupplier, kdcustomer, ncustomer,
            idcoa, counter_idcoa, debet_kredit, dpp, pajak, total,
            currcode, kurs, nilai, keterangan, createdby, createddate
        ) VALUES (
            v_uniqueid, v_docno, 'UMT', v_journal_type,
            COALESCE(NEW.docdate, CURRENT_DATE),
            COALESCE(NEW.cabang, ''), COALESCE(NEW.cabang, ''),
            CASE WHEN NEW.tipe_um = 'P' THEN 'OUT' ELSE 'IN' END,
            NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
            NEW.prkum, NEW.prkkas,
            CASE WHEN NEW.tipe_um = 'P' THEN 'D' ELSE 'K' END,
            NEW.dpp, NEW.jumlahpajak, NEW.total,
            COALESCE(NEW.currcode, 'IDR'), COALESCE(NEW.kurs, 1), COALESCE(NEW.total, 0),
            NEW.keterangan, NEW.inputby, CURRENT_TIMESTAMP
        );

        -- Cleanup TMP
        DELETE FROM sc_tmp.umt
        WHERE TRIM(docno) = TRIM(OLD.docno) AND idurut = v_idurut;

    -- -------------------------------------------------------------------------
    -- FLOW 2: EDIT DATA YANG SUDAH FINAL (docnotmp terisi)
    --          docnotmp = nomor dokumen lama di sc_trx
    -- -------------------------------------------------------------------------
    ELSIF OLD.status = 'E' AND NEW.status = 'F'
          AND COALESCE(BTRIM(NEW.docnotmp), '') <> '' THEN

        v_target_doc := TRIM(NEW.docnotmp);

        -- 1. Hapus jurnal lama
        DELETE FROM sc_trx.transaction_dt
        WHERE TRIM(docno) = v_target_doc AND doctype = 'UMT';

        -- 2. Hapus header lama
        DELETE FROM sc_trx.umt WHERE TRIM(docno) = v_target_doc;

        -- 3. Insert header BARU menggunakan NEW.* (bukan SELECT dari sc_tmp)
        --    agar tidak terjadi race / baca baris yang sedang diupdate.
        INSERT INTO sc_trx.umt (
            idurut, docno, docdate, tipe_um, cabang, pemohon,
            kdsupplier, nmsupplier, kdcustomer, nmcustomer,
            prkkas, prkum, idtax, isinclusive, currcode, kurs,
            dpp, jumlahpajak, total, jthtempo, keterangan, status,
            inputby, inputdate, updateby, updatedate, docnotmp
        ) VALUES (
            NEW.idurut, v_target_doc, NEW.docdate, NEW.tipe_um, NEW.cabang, NEW.pemohon,
            NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
            NEW.prkkas, NEW.prkum, NEW.idtax, NEW.isinclusive, NEW.currcode, NEW.kurs,
            NEW.dpp, NEW.jumlahpajak, NEW.total, NEW.jthtempo, NEW.keterangan, 'F',
            NEW.inputby, NEW.inputdate, NEW.updateby, NEW.updatedate, NEW.docnotmp
        );

        -- 4. Posting jurnal baru (pakai docnotmp)
        INSERT INTO sc_trx.transaction_dt (
            uniqueid, docno, doctype, journal_type, docdate, idbranch, cabang,
            type_in_out, kdsupplier, nsupplier, kdcustomer, ncustomer,
            idcoa, counter_idcoa, debet_kredit, dpp, pajak, total,
            currcode, kurs, nilai, keterangan, createdby, createddate
        ) VALUES (
            md5(v_target_doc || '|UMT|' || clock_timestamp()::text),
            v_target_doc, 'UMT', v_journal_type,
            COALESCE(NEW.docdate, CURRENT_DATE),
            COALESCE(NEW.cabang, ''), COALESCE(NEW.cabang, ''),
            CASE WHEN NEW.tipe_um = 'P' THEN 'OUT' ELSE 'IN' END,
            NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
            NEW.prkum, NEW.prkkas,
            CASE WHEN NEW.tipe_um = 'P' THEN 'D' ELSE 'K' END,
            NEW.dpp, NEW.jumlahpajak, NEW.total,
            COALESCE(NEW.currcode, 'IDR'), COALESCE(NEW.kurs, 1), COALESCE(NEW.total, 0),
            NEW.keterangan, NEW.inputby, CURRENT_TIMESTAMP
        );

        -- 5. Cleanup TMP
        DELETE FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(NEW.docno);

    -- -------------------------------------------------------------------------
    -- FLOW 3: PEMBATALAN ENTRY (E -> C)
    -- -------------------------------------------------------------------------
    ELSIF OLD.status = 'E' AND NEW.status = 'C' THEN
        DELETE FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(NEW.docno);
    END IF;

    RETURN NEW;
END;
$$;

-- =============================================================================
-- 5. FUNCTION UNPOST / CANCEL (TRX -> TMP)
--    Flow 1: Unpost F -> E (untuk revisi)
--    Flow 2: Cancel Final F -> C (hapus jurnal)
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_umt()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    -- FLOW 1: UNPOST (F -> E) => pindahkan ke sc_tmp
    IF (OLD.status = 'F' AND NEW.status = 'E') THEN

        -- Hapus jurnal lama agar tidak double saat disimpan ulang
        DELETE FROM sc_trx.transaction_dt
        WHERE TRIM(docno) = TRIM(NEW.docno) AND doctype = 'UMT';

        -- Cegah duplicate di TMP (misal unpost dua kali)
        IF NOT EXISTS (
            SELECT 1 FROM sc_tmp.umt
            WHERE TRIM(docno) = TRIM(NEW.docno) AND idurut = NEW.idurut
        ) THEN
            INSERT INTO sc_tmp.umt (
                idurut, docno, docdate, tipe_um, cabang, pemohon,
                kdsupplier, nmsupplier, kdcustomer, nmcustomer,
                prkkas, prkum, idtax, isinclusive, currcode, kurs,
                dpp, jumlahpajak, total, jthtempo, keterangan, status,
                inputby, inputdate, updateby, updatedate, docnotmp
            ) VALUES (
                NEW.idurut, NEW.docno, NEW.docdate, NEW.tipe_um, NEW.cabang, NEW.pemohon,
                NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
                NEW.prkkas, NEW.prkum, NEW.idtax, NEW.isinclusive, NEW.currcode, NEW.kurs,
                NEW.dpp, NEW.jumlahpajak, NEW.total, NEW.jthtempo, NEW.keterangan, 'E',
                NEW.inputby, NEW.inputdate, NEW.updateby, NEW.updatedate, NEW.docno
            );
        END IF;

        -- Hapus header final (sudah dipindah ke TMP)
        DELETE FROM sc_trx.umt WHERE TRIM(docno) = TRIM(NEW.docno);

    -- FLOW 2: CANCEL FINAL (F -> C)
    ELSIF (OLD.status = 'F' AND NEW.status = 'C') THEN
        DELETE FROM sc_trx.transaction_dt
        WHERE TRIM(docno) = TRIM(NEW.docno) AND doctype = 'UMT';
    END IF;

    RETURN NEW;
END;
$$;

-- =============================================================================
-- 6. PASANG TRIGGER (GUARD — aman dijalankan berulang)
-- =============================================================================
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_trigger
        WHERE tgname = 'tr_umt_finalize'
          AND tgrelid = 'sc_tmp.umt'::regclass
    ) THEN
        CREATE TRIGGER tr_umt_finalize
        AFTER UPDATE ON sc_tmp.umt
        FOR EACH ROW
        EXECUTE FUNCTION sc_tmp.tr_umt_finalize();
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_trigger
        WHERE tgname = 'tr_umt'
          AND tgrelid = 'sc_trx.umt'::regclass
    ) THEN
        CREATE TRIGGER tr_umt
        AFTER UPDATE ON sc_trx.umt
        FOR EACH ROW
        EXECUTE FUNCTION sc_trx.tr_umt();
    END IF;
END;
$$;

-- =============================================================================
-- 7. VERIFIKASI
-- =============================================================================
DO $$
DECLARE
    v_ok INTEGER := 0;
BEGIN
    IF to_regprocedure('sc_tmp.tr_umt_finalize()') IS NOT NULL THEN v_ok := v_ok + 1; END IF;
    IF to_regprocedure('sc_trx.tr_umt()')             IS NOT NULL THEN v_ok := v_ok + 1; END IF;

    RAISE NOTICE '=========================================================';
    RAISE NOTICE 'MODUL UANG MUKA (UMT) : REBUILD SELESAI';
    RAISE NOTICE '  Fungsi terpasang : % / 2', v_ok;
    RAISE NOTICE '  Flow : Add, Edit (docnotmp), Cancel, Unpost';
    RAISE NOTICE '  Arah : sc_trx(F) --unpost--> sc_tmp(E) --finalize--> sc_trx(F)';
    RAISE NOTICE '=========================================================';
END;
$$;

COMMIT;