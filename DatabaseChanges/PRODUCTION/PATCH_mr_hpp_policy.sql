-- =====================================================================
-- MATERIAL RELEASE - POLICY HARGA (HPP)
-- ---------------------------------------------------------------------
-- Policy:
--   1) average per tanggal dari sc_trx.stkblc (fn_avgcost_stkblc;
--      journal transfer TRFWHS/BINMOV/BRNTRF dikecualikan sehingga
--      transfer bernilai 0 tidak lagi menggeser HPP)
--   2) fallback stkblc_avgcost pada barang + batch + gudang
--   3) fallback agregat stkblc_avgcost pada barang + batch
--
-- Perubahan:
--   * Fungsi BARU  : sc_trx.fn_mr_hpp_price(...)
--   * Trigger tmp header (sc_tmp.tr_tmp_materialrelease_mst):
--     harga yang sudah terisi TIDAK lagi ditimpa saat header di-update
--     (simpan keterangan / final). Hanya diisi bila masih 0 / NULL.
--     Dengan begitu harga yang dihitung aplikasi saat input/edit
--     (dan divalidasi sebelum final) tetap dipakai saat posting.
--
-- Jalankan SEKALI oleh DBA (psql / pgAdmin). Rerun-safe.
-- Tidak mengubah data dan tidak men-drop objek apa pun.
-- =====================================================================

CREATE OR REPLACE FUNCTION sc_trx.fn_mr_hpp_price(
    p_idbarang   text,
    p_batch      text,
    p_idunit     text,
    p_docdate    date,
    p_idlocation text
)
RETURNS numeric
LANGUAGE sql
STABLE
AS $function$
    SELECT COALESCE(
        NULLIF(sc_trx.fn_avgcost_stkblc(
            BTRIM(p_idbarang),
            BTRIM(COALESCE(p_batch, '')),
            BTRIM(COALESCE(p_idunit, '')),
            COALESCE(p_docdate, CURRENT_DATE)
        ), 0),
        (SELECT NULLIF(ac.avg_cost, 0)
           FROM sc_trx.stkblc_avgcost ac
          WHERE BTRIM(ac.idbarang) = BTRIM(p_idbarang)
            AND BTRIM(COALESCE(ac.batch, '')) = BTRIM(COALESCE(p_batch, ''))
            AND BTRIM(ac.idlocation) = BTRIM(COALESCE(p_idlocation, ''))
            AND COALESCE(ac.avg_cost, 0) <> 0
          ORDER BY ac.updated_at DESC NULLS LAST
          LIMIT 1),
        (SELECT CASE WHEN COALESCE(SUM(ac.qty), 0) <> 0
                     THEN SUM(ac.total_value) / SUM(ac.qty)
                     ELSE MAX(NULLIF(ac.avg_cost, 0)) END
           FROM sc_trx.stkblc_avgcost ac
          WHERE BTRIM(ac.idbarang) = BTRIM(p_idbarang)
            AND BTRIM(COALESCE(ac.batch, '')) = BTRIM(COALESCE(p_batch, ''))),
        0
    );
$function$;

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
       SET harga = CASE
                       WHEN COALESCE(d.harga, 0) <> 0 THEN d.harga
                       ELSE sc_trx.fn_mr_hpp_price(
                                d.idbarang::text,
                                btrim(coalesce(d.spec, ''))::text,
                                btrim(coalesce(d.unit, ''))::text,
                                coalesce(d.docdate, h.docdate, CURRENT_DATE),
                                coalesce(h.idlocation, '')
                            )
                   END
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


-- =====================================================================
-- VERIFIKASI (hanya SELECT, aman)
-- =====================================================================
-- a) contoh policy (harus sama dengan UI Material Release):
--    SELECT sc_trx.fn_mr_hpp_price('BLB-DDE-160B3L3', '', 'KG',
--                                  DATE '2026-12-02', '16506');
--
-- b) pastikan trigger tmp header sudah versi baru:
--    SELECT pg_get_functiondef('sc_tmp.tr_tmp_materialrelease_mst()'::regprocedure);
-- =====================================================================
