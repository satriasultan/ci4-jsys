-- =============================================================================
-- ONE SHOT REBUILD: MODUL RETUR PEMBELIAN (RETURBELI) + STOCK & JURNAL
-- =============================================================================
-- PENTING: Script ini akan menghapus tabel returbeli lama. Backup jika perlu!

-- 1. DROP OBJECTS LAMA
DROP TRIGGER IF EXISTS tr_returbeli_finalize ON sc_tmp.returbeli;
DROP TRIGGER IF EXISTS tr_returbeli ON sc_trx.returbeli;
DROP FUNCTION IF EXISTS sc_tmp.tr_returbeli_finalize();
DROP FUNCTION IF EXISTS sc_trx.tr_returbeli();
DROP TABLE IF EXISTS sc_tmp.returbeli_dtl CASCADE;
DROP TABLE IF EXISTS sc_trx.returbeli_dtl CASCADE;
DROP TABLE IF EXISTS sc_tmp.returbeli CASCADE;
DROP TABLE IF EXISTS sc_trx.returbeli CASCADE;

-- =============================================================================
-- 2. CREATE TABLES (STAGING & FINAL)
-- =============================================================================

-- 2A. Tabel Header TMP
CREATE TABLE sc_tmp.returbeli (
    idurut SERIAL NOT NULL,
    docno CHARACTER(30) NOT NULL,
    docdate DATE,
    cabang CHARACTER(30),
    pemohon CHARACTER(100),
    kdsupplier CHARACTER(30),
    nmsupplier CHARACTER(250),
    alamatsupplier TEXT,
    jthtempo NUMERIC(18,2),
    idtax CHARACTER(20),
    isinclusive CHARACTER(6),
    currcode CHARACTER(3),
    kurs NUMERIC(18,6),
    dpp NUMERIC(18,6),
    jumlahpajak NUMERIC(18,6),
    total NUMERIC(18,6),
    status CHARACTER(6),
    keterangan TEXT,
    complain CHARACTER(20),
    inputby VARCHAR(50),
    inputdate TIMESTAMP WITHOUT TIME ZONE,
    updateby VARCHAR(50),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    printby VARCHAR(50),
    printdate TIMESTAMP WITHOUT TIME ZONE,
    printcount INTEGER DEFAULT 0,
    docnotmp CHARACTER(30),
    CONSTRAINT pk_tmp_returbeli PRIMARY KEY (docno)
);

-- 2B. Tabel Detail TMP
CREATE TABLE sc_tmp.returbeli_dtl (
    idurut SERIAL PRIMARY KEY,
    docno CHARACTER(30) NOT NULL,
    docnolpb CHARACTER(30) NOT NULL,
    uniqueid VARCHAR(64),
    idbarang CHARACTER(20),
    nmbarang CHARACTER(150),
    idgudang CHARACTER(30),
    idspec CHARACTER(30),
    unit CHARACTER(20),
    qty NUMERIC(18,6),
    harga NUMERIC(18,6),
    multidisc NUMERIC(18,6),
    nilai NUMERIC(18,6),
    descriptionpo TEXT,
    descriptionpp TEXT,
    status CHARACTER(6),
    inputby VARCHAR(50),
    inputdate TIMESTAMP WITHOUT TIME ZONE,
    updateby VARCHAR(50),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    docnotmp CHARACTER(30),
    idtax CHARACTER(20),
    currcode CHARACTER(3),
    kurs NUMERIC(18,6),
    nilaikonversi NUMERIC(18,6),
    nilaipajak NUMERIC(18,6),
    capexno CHARACTER(30)
);

-- 2C. Tabel Header FINAL
CREATE TABLE sc_trx.returbeli (
    idurut SERIAL NOT NULL,
    docno CHARACTER(30) NOT NULL,
    docdate DATE,
    cabang CHARACTER(30),
    pemohon CHARACTER(100),
    kdsupplier CHARACTER(30),
    nmsupplier CHARACTER(250),
    alamatsupplier TEXT,
    jthtempo NUMERIC(18,2),
    idtax CHARACTER(20),
    isinclusive CHARACTER(6),
    currcode CHARACTER(3),
    kurs NUMERIC(18,6),
    dpp NUMERIC(18,6),
    jumlahpajak NUMERIC(18,6),
    total NUMERIC(18,6),
    status CHARACTER(6),
    keterangan TEXT,
    complain CHARACTER(20),
    inputby VARCHAR(50),
    inputdate TIMESTAMP WITHOUT TIME ZONE,
    updateby VARCHAR(50),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    printby VARCHAR(50),
    printdate TIMESTAMP WITHOUT TIME ZONE,
    printcount INTEGER DEFAULT 0,
    docnotmp CHARACTER(30),
    CONSTRAINT pk_trx_returbeli PRIMARY KEY (docno)
);

-- 2D. Tabel Detail FINAL
CREATE TABLE sc_trx.returbeli_dtl (
    idurut SERIAL PRIMARY KEY,
    docno CHARACTER(30) NOT NULL,
    docnolpb CHARACTER(30) NOT NULL,
    uniqueid VARCHAR(64),
    idbarang CHARACTER(20),
    nmbarang CHARACTER(150),
    idgudang CHARACTER(30),
    idspec CHARACTER(30),
    unit CHARACTER(20),
    qty NUMERIC(18,6),
    harga NUMERIC(18,6),
    multidisc NUMERIC(18,6),
    nilai NUMERIC(18,6),
    descriptionpo TEXT,
    descriptionpp TEXT,
    status CHARACTER(6),
    inputby VARCHAR(50),
    inputdate TIMESTAMP WITHOUT TIME ZONE,
    updateby VARCHAR(50),
    updatedate TIMESTAMP WITHOUT TIME ZONE,
    docnotmp CHARACTER(30),
    idtax CHARACTER(20),
    currcode CHARACTER(3),
    kurs NUMERIC(18,6),
    nilaikonversi NUMERIC(18,6),
    nilaipajak NUMERIC(18,6),
    capexno CHARACTER(30)
);

-- =============================================================================
-- 3. TRIGGER FINALIZE TMP -> TRX (STOCK & JURNAL INTEGRATION)
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_returbeli_finalize()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_docno      TEXT;
    v_inputby    TEXT;
    v_idurut     INTEGER;
    v_base_docno TEXT;
    v_new_docno  TEXT;
    v_num        TEXT;
    v_num_int    INTEGER;
    v_client_ip  TEXT;
    r_dtl        RECORD;
BEGIN
    v_inputby := NEW.inputby;
    v_idurut  := NEW.idurut;
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    -- ==========================================================
    -- FLOW 1: FINALISASI BARU (Tanpa docnotmp)
    -- ==========================================================
    IF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') = '' THEN
        
        v_docno := rtrim(NEW.docno);

        -- Cek duplikasi finalisasi
        IF EXISTS (SELECT 1 FROM sc_trx.returbeli WHERE idurut = v_idurut AND TRIM(inputby) = TRIM(v_inputby)) THEN
            DELETE FROM sc_tmp.returbeli WHERE TRIM(docno) = TRIM(OLD.docno) AND idurut = v_idurut;
            DELETE FROM sc_tmp.returbeli_dtl WHERE TRIM(docno) = TRIM(OLD.docno);
            RETURN NEW;
        END IF;

        -- Generate Docno Baru (Anti Race Condition)
        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        PERFORM pg_advisory_xact_lock(hashtext(v_base_docno));
        
        v_new_docno := v_docno;
        LOOP
            EXIT WHEN NOT EXISTS (SELECT 1 FROM sc_trx.returbeli WHERE TRIM(docno) = TRIM(v_new_docno));
            v_num := regexp_replace(v_new_docno, '.*?([0-9]+)$', '\1');
            IF COALESCE(v_num, '') = '' THEN
                RAISE EXCEPTION 'Format DOCNO Retur Beli tidak valid: %', v_new_docno;
            END IF;
            v_num_int := v_num::INTEGER + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');
        END LOOP;
        v_docno := v_new_docno;

        -- Insert Header
        INSERT INTO sc_trx.returbeli (
            idurut, docno, cabang, docdate, pemohon, kdsupplier, nmsupplier, alamatsupplier,
            jthtempo, idtax, isinclusive, currcode, kurs, dpp, jumlahpajak, total,
            keterangan, complain, status, inputby, inputdate, updateby, updatedate, printby, printdate, printcount
        )
        SELECT 
            idurut, v_docno, cabang, docdate, pemohon, kdsupplier, nmsupplier, alamatsupplier,
            jthtempo, idtax, isinclusive, currcode, kurs, dpp, jumlahpajak, total,
            keterangan, complain, 'F', inputby, inputdate, updateby, updatedate, printby, printdate, COALESCE(printcount,0)
        FROM sc_tmp.returbeli
        WHERE rtrim(docno) = rtrim(OLD.docno) AND inputby = v_inputby AND idurut = v_idurut;

        -- Insert Detail
        INSERT INTO sc_trx.returbeli_dtl (
            idurut, docno, docnolpb, idbarang, capexno, uniqueid, nmbarang,
            idgudang, idspec, unit, qty, harga, multidisc, nilai, 
            descriptionpo, descriptionpp, inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak
        )
        SELECT 
            idurut, v_docno, docnolpb, idbarang, capexno, uniqueid, nmbarang,
            idgudang, idspec, unit, qty, harga, multidisc, nilai, 
            descriptionpo, descriptionpp, inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak
        FROM sc_tmp.returbeli_dtl
        WHERE rtrim(docno) = rtrim(OLD.docno) AND inputby = v_inputby;

        -- ==========================================================
        -- 🔥 POSTING STOCK & JURNAL KE TRANSACTION_DT
        -- ==========================================================
        FOR r_dtl IN 
            SELECT * FROM sc_tmp.returbeli_dtl 
            WHERE rtrim(docno) = rtrim(OLD.docno) AND inputby = v_inputby
        LOOP
            INSERT INTO sc_trx.transaction_dt (
                uniqueid, source_uniqueid, docno, doctype, journal_type, docdate, 
                idbranch, cabang, type_in_out, ref_docno, ref_doctype,
                kdsupplier, nsupplier, idbarang, namabarang, idunit,
                warehouse, bin, batch, lotno, qty, harga, nilai, dpp, pajak, total,
                idtax, isinclusive, currcode, kurs, nilai_trans,
                keterangan, createdby, createddate
            ) VALUES (
                md5(v_docno || '|' || r_dtl.uniqueid || '|GRNRET'), -- uniqueid unik per baris
                r_dtl.uniqueid,
                v_docno, 'RETURBELI', 'GRNRET', NEW.docdate, -- GRNRET sesuai TAHAP 02
                COALESCE(NEW.cabang, ''), COALESCE(NEW.cabang, ''),
                'OUT', -- Retur Pembelian = Stock Keluar
                r_dtl.docnolpb, 'LPB',
                NEW.kdsupplier, NEW.nmsupplier, 
                r_dtl.idbarang, r_dtl.nmbarang, r_dtl.unit,
                COALESCE(r_dtl.idgudang, ''), '', '', '', 
                r_dtl.qty, r_dtl.harga, r_dtl.nilai, r_dtl.nilai, r_dtl.nilaipajak, r_dtl.nilai + r_dtl.nilaipajak,
                COALESCE(r_dtl.idtax, NEW.idtax), NEW.isinclusive, 
                COALESCE(r_dtl.currcode, NEW.currcode), COALESCE(r_dtl.kurs, NEW.kurs, 1), COALESCE(r_dtl.nilai, 0),
                'RETUR BELI: ' || COALESCE(NEW.keterangan, ''), v_inputby, CURRENT_TIMESTAMP
            );
        END LOOP;

        -- Update Qty Retur di LPB DTL
        UPDATE sc_trx.lpb_dtl ppd
        SET qtyretur = COALESCE(ppd.qtyretur, 0) + pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) as qty_used
            FROM sc_tmp.returbeli_dtl
            WHERE rtrim(docno) = rtrim(OLD.docno) AND inputby = v_inputby
              AND uniqueid IS NOT NULL AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        -- Update Status LPB DTL
        UPDATE sc_trx.lpb_dtl ppd
        SET status = CASE WHEN ppd.qty = COALESCE(ppd.qtyretur, 0) THEN 'RTR' ELSE 'F' END
        FROM sc_tmp.returbeli_dtl t
        WHERE rtrim(t.docno) = rtrim(OLD.docno) AND t.inputby = v_inputby AND ppd.uniqueid = t.uniqueid;

        -- Update Status LPB Header
        UPDATE sc_trx.lpb lpb
        SET status = 'RTR'
        WHERE EXISTS (
            SELECT 1 FROM sc_tmp.returbeli_dtl t
            WHERE rtrim(t.docno) = rtrim(OLD.docno) AND t.inputby = v_inputby
              AND t.uniqueid IN (SELECT uniqueid FROM sc_trx.lpb_dtl WHERE rtrim(docno) = rtrim(lpb.docno))
        )
        AND NOT EXISTS (
            SELECT 1 FROM sc_trx.lpb_dtl ppd
            WHERE rtrim(ppd.docno) = rtrim(lpb.docno) AND ppd.qty != COALESCE(ppd.qtyretur, 0)
        );

        -- Log
        PERFORM sc_log.fn_log_transaction(v_docno::CHAR(30), NULL, 'I.P', 'I.P.A.7', 'I', v_inputby, v_client_ip, v_inputby);

        -- Cleanup
        DELETE FROM sc_tmp.returbeli WHERE rtrim(docno) = rtrim(OLD.docno) AND inputby = v_inputby AND idurut = v_idurut;
        DELETE FROM sc_tmp.returbeli_dtl WHERE rtrim(docno) = rtrim(OLD.docno) AND inputby = v_inputby;

    -- ==========================================================
    -- FLOW 2: EDIT DATA YANG SUDAH FINAL (Ada docnotmp)
    -- ==========================================================
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') <> '' THEN

        -- 1. Hapus dulu transaksi lama dari transaction_dt
        DELETE FROM sc_trx.transaction_dt WHERE docno = NEW.docnotmp AND doctype = 'RETURBELI';

        -- 2. Revert Qty Retur Lama (Kurangi dulu)
        UPDATE sc_trx.lpb_dtl ppd
        SET qtyretur = COALESCE(ppd.qtyretur, 0) - pod_lama.qty_retur_lama
        FROM (
            SELECT uniqueid, SUM(qty) as qty_retur_lama
            FROM sc_trx.returbeli_dtl
            WHERE rtrim(docno) = rtrim(NEW.docnotmp) AND inputby = NEW.inputby
              AND uniqueid IS NOT NULL AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod_lama
        WHERE ppd.uniqueid = pod_lama.uniqueid;

        -- 3. Hapus data lama di TRX
        DELETE FROM sc_trx.returbeli WHERE docno = NEW.docnotmp;
        DELETE FROM sc_trx.returbeli_dtl WHERE docno = NEW.docnotmp;

        -- 4. Insert Header Baru (dengan docnotmp)
        INSERT INTO sc_trx.returbeli (
            idurut, docno, cabang, docdate, pemohon, kdsupplier, nmsupplier, alamatsupplier,
            jthtempo, idtax, isinclusive, currcode, kurs, dpp, jumlahpajak, total,
            keterangan, complain, status, inputby, inputdate, updateby, updatedate, printby, printdate, printcount, docnotmp
        )
        SELECT 
            idurut, NEW.docnotmp, cabang, docdate, pemohon, kdsupplier, nmsupplier, alamatsupplier,
            jthtempo, idtax, isinclusive, currcode, kurs, dpp, jumlahpajak, total,
            keterangan, complain, status, inputby, inputdate, updateby, updatedate, printby, printdate, COALESCE(printcount,0), docnotmp
        FROM sc_tmp.returbeli WHERE rtrim(docno) = rtrim(NEW.docno);

        -- 5. Insert Detail Baru (dengan docnotmp)
        INSERT INTO sc_trx.returbeli_dtl (
            idurut, docno, docnolpb, idbarang, capexno, uniqueid, nmbarang,
            idgudang, idspec, unit, qty, harga, multidisc, nilai, 
            descriptionpo, descriptionpp, inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, docnotmp
        )
        SELECT 
            idurut, NEW.docnotmp, docnolpb, idbarang, capexno, uniqueid, nmbarang,
            idgudang, idspec, unit, qty, harga, multidisc, nilai, 
            descriptionpo, descriptionpp, inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, docnotmp
        FROM sc_tmp.returbeli_dtl WHERE rtrim(docno) = rtrim(NEW.docno);

        -- ==========================================================
        -- 🔥 POSTING ULANG STOCK & JURNAL KE TRANSACTION_DT
        -- ==========================================================
        FOR r_dtl IN 
            SELECT * FROM sc_tmp.returbeli_dtl 
            WHERE rtrim(docno) = rtrim(NEW.docno) AND inputby = v_inputby
        LOOP
            INSERT INTO sc_trx.transaction_dt (
                uniqueid, source_uniqueid, docno, doctype, journal_type, docdate, 
                idbranch, cabang, type_in_out, ref_docno, ref_doctype,
                kdsupplier, nsupplier, idbarang, namabarang, idunit,
                warehouse, bin, batch, lotno, qty, harga, nilai, dpp, pajak, total,
                idtax, isinclusive, currcode, kurs, nilai_trans,
                keterangan, createdby, createddate
            ) VALUES (
                md5(NEW.docnotmp || '|' || r_dtl.uniqueid || '|GRNRET'), 
                r_dtl.uniqueid,
                NEW.docnotmp, 'RETURBELI', 'GRNRET', NEW.docdate,
                COALESCE(NEW.cabang, ''), COALESCE(NEW.cabang, ''),
                'OUT',
                r_dtl.docnolpb, 'LPB',
                NEW.kdsupplier, NEW.nmsupplier, 
                r_dtl.idbarang, r_dtl.nmbarang, r_dtl.unit,
                COALESCE(r_dtl.idgudang, ''), '', '', '', 
                r_dtl.qty, r_dtl.harga, r_dtl.nilai, r_dtl.nilai, r_dtl.nilaipajak, r_dtl.nilai + r_dtl.nilaipajak,
                COALESCE(r_dtl.idtax, NEW.idtax), NEW.isinclusive, 
                COALESCE(r_dtl.currcode, NEW.currcode), COALESCE(r_dtl.kurs, NEW.kurs, 1), COALESCE(r_dtl.nilai, 0),
                'RETUR BELI: ' || COALESCE(NEW.keterangan, ''), v_inputby, CURRENT_TIMESTAMP
            );
        END LOOP;

        -- 6. Tambah Qty Retur Baru (Gunakan data TMP returbeli_dtl)
        UPDATE sc_trx.lpb_dtl ppd
        SET qtyretur = COALESCE(ppd.qtyretur, 0) + pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) as qty_used
            FROM sc_tmp.returbeli_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno) AND inputby = v_inputby
              AND uniqueid IS NOT NULL AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        -- 7. Update Status LPB DTL
        UPDATE sc_trx.lpb_dtl ppd
        SET status = CASE WHEN ppd.qty = COALESCE(ppd.qtyretur, 0) THEN 'RTR' ELSE 'F' END
        FROM sc_tmp.returbeli_dtl t
        WHERE rtrim(t.docno) = rtrim(NEW.docno) AND t.inputby = v_inputby AND ppd.uniqueid = t.uniqueid;

        -- 8. Update Status LPB Header
        UPDATE sc_trx.lpb lpb
        SET status = 'RTR'
        WHERE EXISTS (
            SELECT 1 FROM sc_tmp.returbeli_dtl t
            WHERE rtrim(t.docno) = rtrim(NEW.docno) AND t.inputby = v_inputby
              AND t.uniqueid IN (SELECT uniqueid FROM sc_trx.lpb_dtl WHERE rtrim(docno) = rtrim(lpb.docno))
        )
        AND NOT EXISTS (
            SELECT 1 FROM sc_trx.lpb_dtl ppd
            WHERE rtrim(ppd.docno) = rtrim(lpb.docno) AND ppd.qty != COALESCE(ppd.qtyretur, 0)
        );

        -- Log
        PERFORM sc_log.fn_log_transaction(NEW.docno, NULL, 'I.P', 'I.P.A.7', 'U', COALESCE(NEW.updateby, NEW.inputby), v_client_ip, COALESCE(NEW.updateby, NEW.inputby));

        -- Cleanup
        DELETE FROM sc_tmp.returbeli WHERE rtrim(docno) = rtrim(NEW.docno);
        DELETE FROM sc_tmp.returbeli_dtl WHERE rtrim(docno) = rtrim(NEW.docno);
    ELSIF (OLD.status = 'E' AND NEW.status = 'C') THEN
        DELETE FROM sc_tmp.returbeli
        WHERE TRIM(docno) = TRIM(NEW.docno)
        AND TRIM(COALESCE(inputby,'')) = TRIM(COALESCE(NEW.inputby,''));

        DELETE FROM sc_tmp.returbeli_dtl
        WHERE TRIM(docno) = TRIM(NEW.docno)
        AND TRIM(COALESCE(inputby,'')) = TRIM(COALESCE(NEW.inputby,''));


    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER tr_returbeli_finalize
    AFTER UPDATE ON sc_tmp.returbeli
    FOR EACH ROW
    EXECUTE FUNCTION sc_tmp.tr_returbeli_finalize();


-- =============================================================================
-- 4. TRIGGER UNPOST / PEMBATALAN (TRX -> TMP) + HAPUS STOCK & JURNAL
-- =============================================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_returbeli()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_docno     TEXT;
    v_inputby   TEXT;
    v_client_ip TEXT;
BEGIN
    v_docno := rtrim(NEW.docno);
    v_inputby := NEW.inputby;
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    PERFORM pg_advisory_xact_lock(hashtext(NEW.docno));

    -- FLOW 1: PEMBATALAN (F -> C)
    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'C') THEN
        
        -- 🔥 HAPUS STOCK & JURNAL DARI TRANSACTION_DT
        DELETE FROM sc_trx.transaction_dt WHERE docno = NEW.docno AND doctype = 'RETURBELI';

        -- Revert Qty Retur
        UPDATE sc_trx.lpb_dtl ppd
        SET qtyretur = COALESCE(ppd.qtyretur, 0) - pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) as qty_used
            FROM sc_trx.returbeli_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno) AND uniqueid IS NOT NULL AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        -- Update Status LPB DTL
        UPDATE sc_trx.lpb_dtl ppd
        SET status = CASE WHEN ppd.qty = COALESCE(ppd.qtyretur, 0) THEN 'RTR' ELSE 'F' END
        FROM sc_trx.returbeli_dtl vd
        WHERE ppd.uniqueid = vd.uniqueid AND rtrim(vd.docno) = rtrim(NEW.docno);

        -- Update Status LPB Header
        UPDATE sc_trx.lpb lpb
        SET status = CASE 
            WHEN EXISTS (
                SELECT 1 FROM sc_trx.lpb_dtl ppd
                WHERE rtrim(ppd.docno) = rtrim(lpb.docno) AND ppd.qty != COALESCE(ppd.qtyretur, 0)
            ) THEN 'F' ELSE 'RTR' 
        END
        WHERE EXISTS (
            SELECT 1 FROM sc_trx.returbeli_dtl vd
            WHERE rtrim(vd.docno) = rtrim(NEW.docno)
              AND vd.uniqueid IN (SELECT uniqueid FROM sc_trx.lpb_dtl WHERE rtrim(docno) = rtrim(lpb.docno))
        );

        -- Log
        PERFORM sc_log.fn_log_transaction(NEW.docno, NULL, 'I.P', 'I.P.A.7', 'C', COALESCE(NEW.updateby, NEW.inputby), v_client_ip, COALESCE(NEW.updateby, NEW.inputby));
        
    END IF;

    -- FLOW 2: UNPOST (F -> E)
    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'E') THEN
        
        -- 🔥 HAPUS STOCK & JURNAL DARI TRANSACTION_DT (Karena akan diinput ulang)
        DELETE FROM sc_trx.transaction_dt WHERE docno = NEW.docno AND doctype = 'RETURBELI';

        -- Pindahkan Header ke TMP
        INSERT INTO sc_tmp.returbeli (
            idurut, docno, cabang, docdate, pemohon, kdsupplier, nmsupplier, alamatsupplier,
            jthtempo, idtax, isinclusive, currcode, kurs, dpp, jumlahpajak, total,
            keterangan, complain, status, inputby, inputdate, updateby, updatedate, printby, printdate, printcount, docnotmp
        )
        SELECT 
            idurut, NEW.docno, cabang, docdate, pemohon, kdsupplier, nmsupplier, alamatsupplier,
            jthtempo, idtax, isinclusive, currcode, kurs, dpp, jumlahpajak, total,
            keterangan, complain, status, inputby, inputdate, updateby, updatedate, printby, printdate, COALESCE(printcount,0), NEW.docno
        FROM sc_trx.returbeli WHERE docno = NEW.docno;

        -- Pindahkan Detail ke TMP
        INSERT INTO sc_tmp.returbeli_dtl (
            idurut, docno, docnolpb, idbarang, capexno, uniqueid, nmbarang,
            idgudang, idspec, unit, qty, harga, multidisc, nilai, 
            descriptionpo, descriptionpp, inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, docnotmp
        )
        SELECT 
            idurut, NEW.docno, docnolpb, idbarang, capexno, uniqueid, nmbarang,
            idgudang, idspec, unit, qty, harga, multidisc, nilai, 
            descriptionpo, descriptionpp, inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, NEW.docno
        FROM sc_trx.returbeli_dtl WHERE docno = NEW.docno;

    END IF;
    
    RETURN NEW;
END;
$$;

CREATE TRIGGER tr_returbeli
    AFTER UPDATE ON sc_trx.returbeli
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_returbeli();