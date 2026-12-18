-- 00_add_mr_harga.sql
-- Migrasi kolom harga MR + copy trigger trx<->tmp + guard backfill.
-- Jalankan SEBELUM 01-05. Backup terlebih dahulu.

ALTER TABLE sc_trx.materialrelease_dtl ADD COLUMN IF NOT EXISTS harga numeric(18,6);
ALTER TABLE sc_tmp.materialrelease_dtl  ADD COLUMN IF NOT EXISTS harga numeric(18,6);

COMMENT ON COLUMN sc_trx.materialrelease_dtl.harga IS 'Snapshot harga persediaan per unit pada saat MR'; 
COMMENT ON COLUMN sc_tmp.materialrelease_dtl.harga  IS 'Snapshot harga persediaan per unit pada saat MR'; 

CREATE OR REPLACE FUNCTION sc_trx.tr_mst_materialrelease_mst()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$

DECLARE
    v_docno     TEXT;
    v_inputby   TEXT;
    v_client_ip TEXT;

BEGIN

    -- ===============================
    -- GUARD: hanya proses kalau status berubah
    -- ===============================
    IF UPPER(TRIM(OLD.status)) = UPPER(TRIM(NEW.status)) THEN
        RETURN NEW;
    END IF;

    -- ===============================
    -- AMBIL IP
    -- ===============================
    v_docno     := RTRIM(NEW.docno);
    v_inputby   := COALESCE(NEW.updateby, NEW.inputby);
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    -- ===============================
    -- ADVISORY LOCK
    -- ===============================
    PERFORM pg_advisory_xact_lock(hashtext(v_docno));

    -- =====================================================
    -- MATERIAL RELEASE DIBATALKAN (F -> C)
    -- =====================================================
    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'C') THEN

        PERFORM sc_log.fn_log_transaction(
            NEW.docno,
            NULL,
            'I.R',
            'I.R.A.8',
            'C',
            v_inputby,
            v_client_ip,
            v_inputby
        );

    END IF;

    -- =====================================================
    -- MATERIAL RELEASE DIEDIT (F -> E)
    -- =====================================================
    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'E') THEN

        -- INSERT TMP MASTER
        INSERT INTO sc_tmp.materialrelease_mst (
            docno, doctype, cabang, pemohon, docdate,
            idlocation, nmlocation, tabno, woeno, wono, bomno,
            desc_bom, idbarang_jadi, nmbarang_jadi,
            docref, status, keterangan, batchno, buildfor, buildunit,
            bagian, inputby, inputdate, updateby, updatedate, docnotmp
        )
        SELECT
            docno, doctype, cabang, pemohon, docdate,
            idlocation, nmlocation, tabno, woeno, wono, bomno,
            desc_bom, idbarang_jadi, nmbarang_jadi,
            docref, 'E', keterangan, batchno, buildfor, buildunit,
            bagian, inputby, inputdate, updateby, updatedate, v_docno
        FROM sc_trx.materialrelease_mst
        WHERE TRIM(docno) = TRIM(NEW.docno);

        -- INSERT TMP DETAIL
        INSERT INTO sc_tmp.materialrelease_dtl (
            docno, doctype, doctype_detail, cabang, pemohon, docdate,
            docref, idbarang, nmbarang, idbarang_bom, nmbarang_bom,
            description, qty, unit, spec, issub, harga, status,
            inputby, inputdate, updateby, updatedate, docnotmp,
            uniqueid
        )
        SELECT
            docno, doctype, doctype_detail, cabang, pemohon, docdate,
            docref, idbarang, nmbarang, idbarang_bom, nmbarang_bom,
            description, qty, unit, spec, issub, harga, 'E',
            inputby, inputdate, updateby, updatedate, docno,
            uniqueid
        FROM sc_trx.materialrelease_dtl
        WHERE TRIM(docno) = TRIM(NEW.docno);

    END IF;

    RETURN NEW;

END;
$function$


CREATE OR REPLACE FUNCTION sc_tmp.tr_tmp_materialrelease_mst()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_docno        TEXT;
    v_inputby      TEXT;
    v_idurut       BIGINT;
    v_base_docno   TEXT;
    v_new_docno    TEXT;
    v_num          TEXT;
    v_num_int      BIGINT;
    v_lock_key     BIGINT;
    v_client_ip    TEXT;
BEGIN
    -- Recalculate snapshot harga sebelum finalisasi/copy ke trx.
    -- Ini memastikan harga mengikuti average terbaru pada tanggal final.
    UPDATE sc_tmp.materialrelease_dtl d
       SET harga = sc_trx.fn_inventory_avg_before(
                       d.idbarang,
                       coalesce(h.idlocation, ''),
                       coalesce(d.spec, ''),
                       coalesce(d.docdate, h.docdate, CURRENT_DATE),
                       CURRENT_TIMESTAMP::timestamp,
                       NULL
                   )
      FROM sc_tmp.materialrelease_mst h
     WHERE btrim(h.docno) = btrim(d.docno)
       AND btrim(h.inputby) = btrim(d.inputby)
       AND btrim(d.docno) = btrim(OLD.docno);



    -- ===============================
    -- AMBIL IP DARI sc_log.useronline
    -- ===============================
    v_client_ip := sc_log.fn_get_user_ip(NEW.inputby);

    -- ===============================
    -- FINAL INSERT (tmp kosong)
    -- ===============================
    IF UPPER(TRIM(OLD.status)) = 'E' AND UPPER(TRIM(NEW.status)) = 'F' AND COALESCE(TRIM(NEW.docnotmp), '') = '' THEN

        v_docno   := RTRIM(NEW.docno);
        v_inputby := NEW.inputby;
        v_idurut  := NEW.idurut;

        -- ================================================
        -- GENERATE DOCNO
        -- ================================================
        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        v_lock_key   := hashtext(v_base_docno);

        PERFORM pg_advisory_xact_lock(v_lock_key);

        v_new_docno := v_docno;

        LOOP
            EXIT WHEN NOT EXISTS (
                SELECT 1 FROM sc_trx.materialrelease_mst
                WHERE TRIM(docno) = TRIM(v_new_docno)
            );

            IF v_new_docno !~ '[0-9]+$' THEN
                RAISE EXCEPTION 'Format DOCNO Material Release harus diakhiri angka: %', v_new_docno;
            END IF;

            v_num := regexp_replace(v_new_docno, '.*?([0-9]+)$', '\\1');
            v_num_int := v_num::BIGINT + 1;

            v_new_docno :=
                v_base_docno ||
                lpad(
                    v_num_int::TEXT,
                    GREATEST(length(v_num), length(v_num_int::TEXT)),
                    '0'
                );
        END LOOP;

        v_docno := v_new_docno;

        -- ================================================
        -- INSERT HEADER
        -- ================================================
        INSERT INTO sc_trx.materialrelease_mst (
            docno, doctype, cabang, pemohon, docdate,
            idlocation, nmlocation, tabno, woeno, wono, bomno,
            desc_bom, idbarang_jadi, nmbarang_jadi,
            docref, status, keterangan, batchno, buildfor, buildunit,
            bagian, inputby, inputdate, updateby, updatedate, docnotmp
        )
        SELECT
            v_docno, doctype, cabang, pemohon, docdate,
            idlocation, nmlocation, tabno, woeno, wono, bomno,
            desc_bom, idbarang_jadi, nmbarang_jadi,
            docref, 'F', keterangan, batchno, buildfor, buildunit,
            bagian, inputby, inputdate, updateby, updatedate, docnotmp
        FROM sc_tmp.materialrelease_mst
        WHERE TRIM(docno) = TRIM(OLD.docno)
          AND inputby = v_inputby
          AND idurut  = v_idurut;

        -- ================================================
        -- INSERT DETAIL
        -- ================================================
        INSERT INTO sc_trx.materialrelease_dtl (
            docno, doctype, doctype_detail, cabang, pemohon, docdate,
            docref, idbarang, nmbarang, idbarang_bom, nmbarang_bom,
            description, qty, unit, spec, issub, harga, status,
            inputby, inputdate, updateby, updatedate, docnotmp,
            idurut, uniqueid
        )
        SELECT
            v_docno, doctype, doctype_detail, cabang, pemohon, docdate,
            docref, idbarang, nmbarang, idbarang_bom, nmbarang_bom,
            description, qty, unit, spec, issub, harga, 'F',
            inputby, inputdate, updateby, updatedate, docnotmp,
            idurut, uniqueid
        FROM sc_tmp.materialrelease_dtl
        WHERE TRIM(docno) = TRIM(OLD.docno)
          AND inputby = v_inputby;

        -- ================================================
        -- LOG: INSERT HEADER
        -- ================================================
        PERFORM sc_log.fn_log_transaction(
            v_docno::CHAR(30),
            NULL,
            'I.R',                 
            'I.R.A.8',             
            'I',
            v_inputby,
            v_client_ip,
            v_inputby
        );

        -- ================================================
        -- CLEANUP TMP
        -- ================================================
        DELETE FROM sc_tmp.materialrelease_dtl
        WHERE TRIM(docno) = TRIM(OLD.docno)
          AND inputby = v_inputby;

        DELETE FROM sc_tmp.materialrelease_mst
        WHERE TRIM(docno) = TRIM(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

    -- ================================================
    -- FINAL EDIT (docnotmp terisi)
    -- ================================================
    ELSIF UPPER(TRIM(OLD.status)) = 'E'
          AND UPPER(TRIM(NEW.status)) = 'F'
          AND COALESCE(TRIM(NEW.docnotmp), '') <> '' THEN

        v_inputby := NEW.inputby;

        -- DELETE OLD TRX
        DELETE FROM sc_trx.materialrelease_dtl
        WHERE TRIM(docno) = TRIM(NEW.docnotmp);

        DELETE FROM sc_trx.materialrelease_mst
        WHERE TRIM(docno) = TRIM(NEW.docnotmp);

        -- INSERT MASTER (pakai docnotmp = docno lama)
        INSERT INTO sc_trx.materialrelease_mst (
            docno, doctype, cabang, pemohon, docdate,
            idlocation, nmlocation, tabno, woeno, wono, bomno,
            desc_bom, idbarang_jadi, nmbarang_jadi,
            docref, status, keterangan, batchno, buildfor, buildunit,
            bagian, inputby, inputdate, updateby, updatedate, docnotmp
        )
        SELECT
            NEW.docnotmp, doctype, cabang, pemohon, docdate,
            idlocation, nmlocation, tabno, woeno, wono, bomno,
            desc_bom, idbarang_jadi, nmbarang_jadi,
            docref, 'F', keterangan, batchno, buildfor, buildunit,
            bagian, inputby, inputdate, updateby, updatedate, docnotmp
        FROM sc_tmp.materialrelease_mst
        WHERE TRIM(docno) = TRIM(NEW.docno)
          AND inputby = v_inputby;

        -- INSERT DETAIL
        INSERT INTO sc_trx.materialrelease_dtl (
            docno, doctype, doctype_detail, cabang, pemohon, docdate,
            docref, idbarang, nmbarang, idbarang_bom, nmbarang_bom,
            description, qty, unit, spec, issub, harga, status,
            inputby, inputdate, updateby, updatedate, docnotmp,
            idurut, uniqueid
        )
        SELECT
            NEW.docnotmp, doctype, doctype_detail, cabang, pemohon, docdate,
            docref, idbarang, nmbarang, idbarang_bom, nmbarang_bom,
            description, qty, unit, spec, issub, harga, 'F',
            inputby, inputdate, updateby, updatedate, docnotmp,
            idurut, uniqueid
        FROM sc_tmp.materialrelease_dtl
        WHERE TRIM(docno) = TRIM(NEW.docno)
          AND inputby = v_inputby;

        -- ================================================
        -- LOG: UPDATE HEADER
        -- ================================================
        PERFORM sc_log.fn_log_transaction(
            NEW.docnotmp::CHAR(30),
            NULL,
            'I.R',
            'I.R.A.8',
            'U',
            v_inputby,
            v_client_ip,
            v_inputby
        );

        -- CLEANUP TMP
        DELETE FROM sc_tmp.materialrelease_dtl
        WHERE TRIM(docno) = TRIM(NEW.docno)
          AND inputby = v_inputby;

        DELETE FROM sc_tmp.materialrelease_mst
        WHERE TRIM(docno) = TRIM(NEW.docno)
          AND inputby = v_inputby;

    -- ================================================
    -- CANCEL EDIT
    -- ================================================
    ELSIF UPPER(TRIM(OLD.status))='E'
        AND UPPER(TRIM(NEW.status))='C' THEN

        UPDATE sc_trx.materialrelease_mst
        SET status='F'
        WHERE TRIM(docno)=TRIM(NEW.docnotmp);

        DELETE FROM sc_tmp.materialrelease_dtl
        WHERE TRIM(docno)=TRIM(NEW.docno);

        DELETE FROM sc_tmp.materialrelease_mst
        WHERE TRIM(docno)=TRIM(NEW.docno);

    END IF;

    RETURN NEW;

END;
$function$


CREATE OR REPLACE FUNCTION sc_trx.fn_materialrelease_dtl_to_transaction()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
BEGIN

    IF current_setting('app.mr_rebalance', true) = 'on' THEN
        RETURN NEW;
    END IF;
    IF TG_OP = 'INSERT' THEN
        PERFORM sc_trx.fn_sync_materialrelease_dtl_to_transaction(NEW.docno, NEW.uniqueid);
        RETURN NEW;
    ELSIF TG_OP = 'UPDATE' THEN
        PERFORM sc_trx.fn_sync_materialrelease_dtl_to_transaction(NEW.docno, NEW.uniqueid);
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        DELETE FROM sc_trx.transaction_dt
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND uniqueid = MD5(BTRIM(OLD.docno)||'|'||COALESCE(OLD.uniqueid,'')||'|mr');
        RETURN OLD;
    END IF;
    RETURN NEW;
END; $function$

