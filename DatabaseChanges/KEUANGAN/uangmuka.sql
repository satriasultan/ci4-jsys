-- =============================================================================
-- ONE SHOT REBUILD: MODUL UANG MUKA (PEMBELIAN & PENJUALAN) - FIXED
-- =============================================================================
-- PENTING: Script ini akan menghapus tabel lama.

-- 1. DROP OBJECTS LAMA
DROP TRIGGER IF EXISTS tr_umt_finalize ON sc_tmp.umt;
DROP TRIGGER IF EXISTS tr_umt ON sc_trx.umt;
DROP FUNCTION IF EXISTS sc_tmp.tr_umt_finalize();
DROP FUNCTION IF EXISTS sc_trx.tr_umt();
DROP TABLE IF EXISTS sc_tmp.umt CASCADE;
DROP TABLE IF EXISTS sc_trx.umt CASCADE;

-- =============================================================================
-- 2. CREATE TABLE TMP (STAGING AREA)
-- =============================================================================
CREATE TABLE sc_tmp.umt
(
    idurut SERIAL NOT NULL,
    docno CHARACTER(30) NOT NULL,
    docdate DATE, -- FIX: Ubah ke DATE agar tidak perlu cast manual dan aman
    tipe_um CHARACTER(1) NOT NULL DEFAULT 'P',
    cabang CHARACTER(30),
    pemohon CHARACTER(100),
    kdsupplier CHARACTER(30),
    nmsupplier CHARACTER(250),
    kdcustomer CHARACTER(30),
    nmcustomer CHARACTER(250),
    prkkas CHARACTER(20),
    prkum CHARACTER(20),
    idtax CHARACTER(20),
    isinclusive CHARACTER(6),
    currcode CHARACTER(3),
    kurs NUMERIC(18,6),
    dpp NUMERIC(18,6),
    jumlahpajak NUMERIC(18,6),
    total NUMERIC(18,6),
    jthtempo DATE, -- FIX: Ubah ke DATE
    keterangan TEXT,
    status CHARACTER(6),
    inputby VARCHAR(50),
    inputdate TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby VARCHAR(50),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    docnotmp CHARACTER(30),
    CONSTRAINT pk_tmp_umt PRIMARY KEY (docno)
);

-- =============================================================================
-- 3. CREATE TABLE TRX (FINAL AREA)
-- =============================================================================
CREATE TABLE sc_trx.umt
(
    idurut SERIAL NOT NULL,
    docno CHARACTER(30) NOT NULL,
    docdate DATE, -- FIX: Ubah ke DATE
    tipe_um CHARACTER(1) NOT NULL DEFAULT 'P',
    cabang CHARACTER(30),
    pemohon CHARACTER(100),
    kdsupplier CHARACTER(30),
    nmsupplier CHARACTER(250),
    kdcustomer CHARACTER(30),
    nmcustomer CHARACTER(250),
    prkkas CHARACTER(20),
    prkum CHARACTER(20),
    idtax CHARACTER(20),
    isinclusive CHARACTER(6),
    currcode CHARACTER(3),
    kurs NUMERIC(18,6),
    dpp NUMERIC(18,6),
    jumlahpajak NUMERIC(18,6),
    total NUMERIC(18,6),
    jthtempo DATE, -- FIX: Ubah ke DATE
    keterangan TEXT,
    status CHARACTER(6),
    inputby VARCHAR(50),
    inputdate TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updateby VARCHAR(50),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    docnotmp CHARACTER(30),
    CONSTRAINT pk_trx_umt PRIMARY KEY (docno)
);

-- =============================================================================
-- 4. TRIGGER FINALIZE TMP -> TRX & POSTING KE TRANSACTION_DT (JURNAL)
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_umt_finalize()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_docno      TEXT;
    v_base_docno TEXT;
    v_new_docno  TEXT;
    v_num        TEXT;
    v_num_int    INTEGER;
    v_journal_type CHAR(6) := 'UMTITP';
    v_uniqueid   TEXT;
BEGIN
    -- Hanya proses jika status berubah dari 'E' (Entry) ke 'F' (Final)
    IF OLD.status = 'E' AND NEW.status = 'F' THEN
        
        v_docno := rtrim(NEW.docno);
        
        -- 1. GENERATE NOMOR DOKUMEN BARU (Anti Race Condition)
        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        PERFORM pg_advisory_xact_lock(hashtext(v_base_docno));
        
        v_new_docno := v_docno;
        LOOP
            EXIT WHEN NOT EXISTS (SELECT 1 FROM sc_trx.umt WHERE rtrim(docno) = v_new_docno);
            v_num := regexp_replace(v_new_docno, '.*?([0-9]+)$', '\1');
            v_num_int := v_num::INTEGER + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');
        END LOOP;

        -- Buat uniqueid untuk transaction_dt
        v_uniqueid := md5(v_new_docno || '|UMT|' || clock_timestamp()::text);

        -- 2. INSERT KE TABEL FINAL (sc_trx.umt)
        INSERT INTO sc_trx.umt (
            idurut, docno, docdate, tipe_um, cabang, pemohon, 
            kdsupplier, nmsupplier, kdcustomer, nmcustomer,
            prkkas, prkum, idtax, isinclusive, currcode, kurs, 
            dpp, jumlahpajak, total, jthtempo, keterangan, status, 
            inputby, inputdate, updateby, updatedate, docnotmp
        ) VALUES (
            NEW.idurut, v_new_docno, NEW.docdate, NEW.tipe_um, NEW.cabang, NEW.pemohon,
            NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
            NEW.prkkas, NEW.prkum, NEW.idtax, NEW.isinclusive, NEW.currcode, NEW.kurs,
            NEW.dpp, NEW.jumlahpajak, NEW.total, NEW.jthtempo, NEW.keterangan, 'F',
            NEW.inputby, NEW.inputdate, NEW.updateby, NEW.updatedate, NEW.docnotmp
        );

        -- 3. POSTING KE TRANSACTION_DT (Untuk Jurnal)
        BEGIN
            INSERT INTO sc_trx.transaction_dt (
                uniqueid, docno, doctype, journal_type, docdate, idbranch, cabang,
                type_in_out, kdsupplier, nsupplier, kdcustomer, ncustomer,
                idcoa, counter_idcoa, debet_kredit, dpp, pajak, total, 
                currcode, kurs, nilai, keterangan, createdby, createddate
            ) VALUES (
                v_uniqueid, v_new_docno, 'UMT', v_journal_type, NEW.docdate, 
                COALESCE(NEW.cabang, ''), COALESCE(NEW.cabang, ''),
                CASE WHEN NEW.tipe_um = 'P' THEN 'OUT' ELSE 'IN' END, 
                NEW.kdsupplier, NEW.nmsupplier, NEW.kdcustomer, NEW.nmcustomer,
                NEW.prkum,    
                NEW.prkkas,   
                CASE WHEN NEW.tipe_um = 'P' THEN 'D' ELSE 'K' END, 
                NEW.dpp, NEW.jumlahpajak, NEW.total,
                COALESCE(NEW.currcode, 'IDR'), COALESCE(NEW.kurs, 1), COALESCE(NEW.total, 0), 
                NEW.keterangan, NEW.inputby, CURRENT_TIMESTAMP
            );
        EXCEPTION WHEN OTHERS THEN
            -- Jika gagal insert ke jurnal, batalkan semua dan beri pesan error yang jelas
            RAISE EXCEPTION 'Gagal posting ke transaction_dt: % (SQLSTATE: %)', SQLERRM, SQLSTATE;
        END;

        -- 4. CLEANUP TMP
        DELETE FROM sc_tmp.umt WHERE rtrim(docno) = rtrim(OLD.docno) AND idurut = NEW.idurut;

    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER tr_umt_finalize
    AFTER UPDATE ON sc_tmp.umt
    FOR EACH ROW
    EXECUTE FUNCTION sc_tmp.tr_umt_finalize();

-- =============================================================================
-- 5. TRIGGER UNPOST (REVERSAL) DARI TRX KE TMP
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_umt()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF (OLD.status = 'F' AND NEW.status = 'E') THEN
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
        
        -- Hapus jurnal jika di-unpost agar tidak double
        DELETE FROM sc_trx.transaction_dt WHERE docno = rtrim(NEW.docno) AND doctype = 'UMT';
    END IF;
    
    RETURN NEW;
END;
$$;

CREATE TRIGGER tr_umt
    AFTER UPDATE ON sc_trx.umt
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_umt();
	
	
	
/* PATCH 2 */	

-- =============================================================================
-- PATCH MODUL UANG MUKA (UMT) - FINAL
-- Mengadopsi pola PMK BRNG: Guard Trigger, Edit (docnotmp), Cancel, Unpost
-- =============================================================================

BEGIN;

-- =============================================================================
-- 1. FUNCTION FINALIZE (TMP -> TRX + POSTING JURNAL)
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
    v_doctype     TEXT;
BEGIN
    v_doctype := UPPER(TRIM(COALESCE(NEW.tipe_um, 'UMT')));
    v_inputby := NEW.inputby;
    v_idurut  := NEW.idurut;

    -- FLOW 1: FINALISASI BARU (Tanpa docnotmp)
    IF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(BTRIM(NEW.docnotmp), '') = '' THEN
        
        v_docno := TRIM(NEW.docno);

        -- Cek duplikasi
        IF EXISTS (
            SELECT 1 FROM sc_trx.umt
            WHERE idurut = v_idurut AND TRIM(COALESCE(inputby, '')) = TRIM(COALESCE(v_inputby, ''))
        ) THEN
            DELETE FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(OLD.docno) AND idurut = v_idurut;
            RETURN NEW;
        END IF;

        -- Generate Docno
        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        PERFORM pg_advisory_xact_lock(hashtext(v_base_docno));
        
        v_new_docno := v_docno;
        LOOP
            EXIT WHEN NOT EXISTS (SELECT 1 FROM sc_trx.umt WHERE TRIM(docno) = TRIM(v_new_docno));
            v_num := regexp_replace(v_new_docno, '.*?([0-9]+)$', '\1');
            IF COALESCE(v_num, '') = '' THEN
                RAISE EXCEPTION 'Format DOCNO UMT tidak valid: %', v_new_docno;
            END IF;
            v_num_int := v_num::INTEGER + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');
        END LOOP;
        v_docno := v_new_docno;

        v_uniqueid := md5(v_docno || '|UMT|' || clock_timestamp()::text);

        -- Insert Header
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

        -- Posting Jurnal
        INSERT INTO sc_trx.transaction_dt (
            uniqueid, docno, doctype, journal_type, docdate, idbranch, cabang,
            type_in_out, kdsupplier, nsupplier, kdcustomer, ncustomer,
            idcoa, counter_idcoa, debet_kredit, dpp, pajak, total, 
            currcode, kurs, nilai, keterangan, createdby, createddate
        ) VALUES (
            v_uniqueid, v_docno, 'UMT', v_journal_type, COALESCE(NEW.docdate, CURRENT_DATE), 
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
        DELETE FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(OLD.docno) AND idurut = v_idurut;

    -- FLOW 2: EDIT DATA YANG SUDAH FINAL (Ada docnotmp)
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(BTRIM(NEW.docnotmp), '') <> '' THEN

        -- 1. Hapus jurnal lama
        DELETE FROM sc_trx.transaction_dt WHERE TRIM(docno) = TRIM(NEW.docnotmp) AND doctype = 'UMT';

        -- 2. Hapus header lama
        DELETE FROM sc_trx.umt WHERE TRIM(docno) = TRIM(NEW.docnotmp);

        -- 3. Insert Header Baru (dengan docnotmp)
        INSERT INTO sc_trx.umt (
            idurut, docno, docdate, tipe_um, cabang, pemohon, 
            kdsupplier, nmsupplier, kdcustomer, nmcustomer,
            prkkas, prkum, idtax, isinclusive, currcode, kurs, 
            dpp, jumlahpajak, total, jthtempo, keterangan, status, 
            inputby, inputdate, updateby, updatedate, docnotmp
        )
        SELECT 
            idurut, NEW.docnotmp, docdate, tipe_um, cabang, pemohon, 
            kdsupplier, nmsupplier, kdcustomer, nmcustomer,
            prkkas, prkum, idtax, isinclusive, currcode, kurs, 
            dpp, jumlahpajak, total, jthtempo, keterangan, 'F', 
            inputby, inputdate, updateby, updatedate, docnotmp
        FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(NEW.docno);

        -- 4. Posting Jurnal Baru
        INSERT INTO sc_trx.transaction_dt (
            uniqueid, docno, doctype, journal_type, docdate, idbranch, cabang,
            type_in_out, kdsupplier, nsupplier, kdcustomer, ncustomer,
            idcoa, counter_idcoa, debet_kredit, dpp, pajak, total, 
            currcode, kurs, nilai, keterangan, createdby, createddate
        ) VALUES (
            md5(NEW.docnotmp || '|UMT|' || clock_timestamp()::text), 
            NEW.docnotmp, 'UMT', v_journal_type, COALESCE(NEW.docdate, CURRENT_DATE), 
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
        DELETE FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(NEW.docno);

    -- FLOW 3: PEMBATALAN ENTRY (E -> C)
    ELSIF OLD.status = 'E' AND NEW.status = 'C' THEN
        DELETE FROM sc_tmp.umt WHERE TRIM(docno) = TRIM(NEW.docno);
    END IF;

    RETURN NEW;
END;
$$;

-- =============================================================================
-- 2. FUNCTION UNPOST / PEMBATALAN (TRX -> TMP)
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_umt()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    -- FLOW 1: UNPOST (F -> E) - Untuk Revisi
    IF (OLD.status = 'F' AND NEW.status = 'E') THEN
        
        -- Hapus jurnal lama agar tidak double saat disimpan ulang
        DELETE FROM sc_trx.transaction_dt WHERE TRIM(docno) = TRIM(NEW.docno) AND doctype = 'UMT';

        -- Pindahkan Header ke TMP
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

    -- FLOW 2: PEMBATALAN FINAL (F -> C)
    IF (OLD.status = 'F' AND NEW.status = 'C') THEN
        -- Hapus jurnal jika dokumen dibatalkan
        DELETE FROM sc_trx.transaction_dt WHERE TRIM(docno) = TRIM(NEW.docno) AND doctype = 'UMT';
    END IF;
    
    RETURN NEW;
END;
$$;

-- =============================================================================
-- 3. PASANG TRIGGER DENGAN GUARD (Aman dijalankan berulang)
-- =============================================================================
DO $$
BEGIN
    -- Trigger TMP -> TRX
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

    -- Trigger TRX -> TMP (Unpost/Batal)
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
-- 4. VERIFIKASI
-- =============================================================================
DO $$
DECLARE
    v_ok INTEGER := 0;
BEGIN
    IF to_regprocedure('sc_tmp.tr_umt_finalize()') IS NOT NULL THEN v_ok := v_ok + 1; END IF;
    IF to_regprocedure('sc_trx.tr_umt()') IS NOT NULL THEN v_ok := v_ok + 1; END IF;

    RAISE NOTICE '=========================================================';
    RAISE NOTICE 'MODUL UANG MUKA (UMT) : PATCH SELESAI';
    RAISE NOTICE '  Fungsi terpasang : % / 2', v_ok;
    RAISE NOTICE '  Fitur: Add, Edit (docnotmp), Cancel, Unpost';
    RAISE NOTICE '=========================================================';
END;
$$;

COMMIT;