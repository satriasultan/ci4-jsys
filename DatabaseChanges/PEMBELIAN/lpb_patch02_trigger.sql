CREATE OR REPLACE FUNCTION sc_tmp.tr_lpb_finalize()
    RETURNS trigger
    LANGUAGE 'plpgsql'
    COST 100
    VOLATILE NOT LEAKPROOF
AS $BODY$
DECLARE
    v_docno      TEXT;
    v_inputby    TEXT;
    v_idurut     INTEGER;
    v_num        TEXT;
    v_num_int    INTEGER;
    v_lock_key   BIGINT;
    v_base_docno TEXT;
    v_new_docno  TEXT;

    v_client_ip  TEXT;
BEGIN

    -- =====================================================================
    -- FLOW 1: E -> F tanpa docnotmp (publish baru)
    -- TIDAK ADA PERUBAHAN
    -- =====================================================================
    IF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') = '' THEN

        v_docno   := rtrim(NEW.docno);
        v_inputby := NEW.inputby;
        v_idurut  := NEW.idurut;

        IF EXISTS (
            SELECT 1 FROM sc_trx.lpb
            WHERE idurut = v_idurut
              AND TRIM(COALESCE(inputby, '')) = TRIM(COALESCE(v_inputby, ''))
        ) THEN
            DELETE FROM sc_tmp.lpb
            WHERE TRIM(docno) = TRIM(OLD.docno)
              AND idurut = v_idurut;
            RETURN NEW;
        END IF;

        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        v_lock_key   := hashtext(v_base_docno);
        PERFORM pg_advisory_xact_lock(v_lock_key);

        v_new_docno := v_docno;
        LOOP
            EXIT WHEN NOT EXISTS (
                SELECT 1 FROM sc_trx.lpb
                WHERE TRIM(docno) = TRIM(v_new_docno)
            );
            v_num := regexp_replace(v_new_docno, '.*?([0-9]+)$', '\1');
            IF COALESCE(v_num, '') = '' THEN
                RAISE EXCEPTION 'Format DOCNO LPB tidak valid: %', v_new_docno;
            END IF;
            v_num_int := v_num::INTEGER + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');
        END LOOP;

        v_docno := v_new_docno;

        INSERT INTO sc_trx.lpb (
            idurut, docno, cabang, docdate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, jthtempo,
            biayavol, biayavol2, nosj, nofaktur,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total,
            keterangan, status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            paymenttype, polokal
        )
        SELECT
            idurut, v_docno, cabang, docdate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, jthtempo,
            biayavol, biayavol2, nosj, nofaktur,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total,
            keterangan, 'F', inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            paymenttype, polokal
        FROM sc_tmp.lpb
        WHERE rtrim(docno) = rtrim(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

        INSERT INTO sc_trx.lpb_dtl (
            idurut, docno, docnopo, idbarang, capexno, uniqueid, uniqueidpo, uniqueidlpb,
            nmbarang, idprincipal, idgudang, volitem, biaya, biaya2, unit, qty,
            harga, nilai, descriptionpo, descriptionpp, multidisc,
            inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak,
            qtyretur, idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view, paymenttype, polokal
        )
        SELECT
            idurut, v_docno, docnopo, idbarang, capexno, uniqueid, uniqueidpo, uniqueidlpb,
            nmbarang, idprincipal, idgudang, volitem, biaya, biaya2, unit, qty,
            harga, nilai, descriptionpo, descriptionpp, multidisc,
            inputby, inputdate, status, updateby, updatedate,
            idtax, currcode, kurs, nilaikonversi, nilaipajak,
            qtyretur, idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view, paymenttype, polokal
        FROM sc_tmp.lpb_dtl
        WHERE rtrim(docno) = rtrim(OLD.docno)
          AND inputby = v_inputby;

        UPDATE sc_trx.po_dtl ppd
        SET qtylpb = COALESCE(ppd.qtylpb, 0) + pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) AS qty_used
            FROM sc_tmp.lpb_dtl
            WHERE rtrim(docno) = rtrim(OLD.docno)
              AND inputby = v_inputby
              AND uniqueid IS NOT NULL
              AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        UPDATE sc_trx.po_dtl ppd
        SET status = CASE
            WHEN ppd.qty = COALESCE(ppd.qtylpb, 0) THEN 'LPB'
            ELSE 'F'
        END
        FROM sc_tmp.lpb_dtl t
        WHERE rtrim(t.docno) = rtrim(OLD.docno)
          AND t.inputby = v_inputby
          AND ppd.uniqueid = t.uniqueid;

        UPDATE sc_trx.po po
        SET status = 'LPB'
        WHERE po.docno IN (
            SELECT DISTINCT t.docnopo
            FROM sc_tmp.lpb_dtl t
            WHERE rtrim(t.docno) = rtrim(OLD.docno)
              AND t.inputby = v_inputby
              AND t.docnopo IS NOT NULL
              AND t.docnopo <> ''
        );

        PERFORM sc_log.fn_log_transaction(
            v_docno::CHAR(30), NULL, 'I.P', 'I.P.A.6', 'I',
            v_inputby, v_client_ip, v_inputby
        );

        DELETE FROM sc_tmp.lpb
        WHERE rtrim(docno) = rtrim(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

        DELETE FROM sc_tmp.lpb_dtl
        WHERE rtrim(docno) = rtrim(OLD.docno)
          AND inputby = v_inputby;

    -- =====================================================================
    -- FLOW 2: E -> F dengan docnotmp (republish / edit)
    -- =====================================================================
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') <> '' THEN

        -- -----------------------------------------------------------------
        -- FIX #1: Inisiasi v_inputby
        -- DULU : tidak ada (v_inputby hanya di-set di FLOW 1)
        --        -> di flow ini v_inputby NULL
        --        -> semua UPDATE yang pakai v_inputby TIDAK JALAN,
        --           termasuk Update #2 "tambah qtylpb" dan update status
        --        -> qtylpb hanya berkurang, tidak pernah ditambah -> MINUS
        -- SEKARANG: v_inputby := NEW.inputby
        -- -----------------------------------------------------------------
        v_inputby := NEW.inputby;

        -- -----------------------------------------------------------------
        -- FIX #2: Guard inputby kosong
        -- DULU : tidak ada
        --        -> kalau inputby kosong, UPDATE dengan "inputby = NULL"
        --           tidak match -> update massal tidak jalan diam-diam
        -- SEKARANG: raise exception supaya error-nya kelihatan
        -- -----------------------------------------------------------------
        IF COALESCE(TRIM(v_inputby), '') = '' THEN
            RAISE EXCEPTION 'inputby kosong pada flow docnotmp, docno=%', NEW.docno;
        END IF;

        -- -----------------------------------------------------------------
        -- FIX #3: Kurangi qtylpb berdasarkan LPB LAMA (docnotmp)
        -- DULU :
        --     WHERE rtrim(docno) = rtrim(NEW.docno)     -- docno BARU
        --       AND inputby = NEW.inputby
        -- KARENA: docnotmp = docno LPB lama (snapshot dari tr_lpb saat F->E).
        --         Kalau pakai NEW.docno, di kasus normal (docno = docnotmp)
        --         kebetulan benar. Tapi kalau docno berubah / tabrakan /
        --         trailing space -> qty_lpb_lama bisa 0 atau salah
        --         -> qtylpb bisa DOBEL PLUS atau berkurang salah.
        -- SEKARANG:
        --   - rtrim(docno) = rtrim(NEW.docnotmp)   (selalu docno LPB lama)
        --   - AND inputby = v_inputby              (TETAP, hanya konsisten)
        -- CATATAN: filter inputby dipertahankan karena LPB hanya bisa
        --          diedit oleh pembuatnya (inputby tidak berubah).
        -- -----------------------------------------------------------------
        UPDATE sc_trx.po_dtl ppd
        SET qtylpb = COALESCE(ppd.qtylpb, 0) - pod_lama.qty_lpb_lama
        FROM (
            SELECT uniqueid, SUM(qty) AS qty_lpb_lama
            FROM sc_trx.lpb_dtl
            WHERE rtrim(docno) = rtrim(NEW.docnotmp)   -- FIX: docnotmp, dulu NEW.docno
              AND inputby = v_inputby                   -- TETAP: dulu NEW.inputby
              AND uniqueid IS NOT NULL
              AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod_lama
        WHERE ppd.uniqueid = pod_lama.uniqueid;

        -- Hapus LPB baru (jika ada) yang pakai docno sama
        DELETE FROM sc_trx.lpb     WHERE docno = NEW.docnotmp;
        DELETE FROM sc_trx.lpb_dtl WHERE docno = NEW.docnotmp;

        INSERT INTO sc_trx.lpb
        (idurut, docno, cabang, docdate, pemohon, kdsupplier,
         nmsupplier, alamatsupplier, jthtempo,
         biayavol, biayavol2, nosj, nofaktur,
         idtax, isinclusive, currcode, kurs, dpp,
         jumlahpajak, total,
         keterangan, status, inputby, inputdate,
         updateby, updatedate, printby, printdate, printcount, docnotmp,
         paymenttype, polokal)
        SELECT
            idurut, NEW.docnotmp, cabang, docdate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, jthtempo,
            biayavol, biayavol2, nosj, nofaktur,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total,
            keterangan, status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount, docnotmp,
            paymenttype, polokal
        FROM sc_tmp.lpb
        WHERE rtrim(docno) = rtrim(NEW.docno);

        INSERT INTO sc_trx.lpb_dtl
        (idurut, docno, docnopo, idbarang, capexno, uniqueid, uniqueidpo, uniqueidlpb,
         nmbarang, idprincipal, idgudang, volitem, biaya, biaya2, unit, qty,
         harga, nilai, descriptionpo, descriptionpp, multidisc,
         inputby, inputdate, status, updateby, updatedate, docnotmp,
         idtax, currcode, kurs, nilaikonversi, nilaipajak,
         qtyretur, idhistory_price, multidisctype, totaldiscount, batch,
         etd, etdnotes, idurut_view, paymenttype, polokal)
        SELECT
            idurut, NEW.docnotmp, docnopo, idbarang, capexno, uniqueid, uniqueidpo, uniqueidlpb,
            nmbarang, idprincipal, idgudang, volitem, biaya, biaya2, unit, qty,
            harga, nilai, descriptionpo, descriptionpp, multidisc,
            inputby, inputdate, status, updateby, updatedate, docnotmp,
            idtax, currcode, kurs, nilaikonversi, nilaipajak,
            qtyretur, idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view, paymenttype, polokal
        FROM sc_tmp.lpb_dtl
        WHERE rtrim(docno) = rtrim(NEW.docno);

        DELETE FROM sc_trx.transaction_dt td
        WHERE rtrim(td.docno) = rtrim(NEW.docnotmp)
          AND td.doctype IN ('GR', 'GRRET')
          AND NOT EXISTS (
              SELECT 1 FROM sc_trx.lpb_dtl d
              WHERE rtrim(d.docno) = rtrim(NEW.docnotmp)
                AND d.uniqueid = td.source_uniqueid
          );

        -- -----------------------------------------------------------------
        -- FIX #4: Tambah qtylpb dari LPB baru (tmp)
        -- DULU : WHERE ... AND inputby = v_inputby  (v_inputby NULL -> tidak jalan)
        -- KARENA: v_inputby sekarang sudah di-set (FIX #1), jadi jalan.
        --         Ini bagian "tambah" yang dulu tidak pernah jalan
        --         -> itulah sebab qtylpb hanya berkurang dan jadi MINUS.
        -- SEKARANG: query SAMA, hanya efek dari FIX #1
        -- -----------------------------------------------------------------
        UPDATE sc_trx.po_dtl ppd
        SET qtylpb = COALESCE(ppd.qtylpb, 0) + pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) AS qty_used
            FROM sc_tmp.lpb_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
              AND inputby = v_inputby                    -- sekarang terisi (FIX #1)
              AND uniqueid IS NOT NULL
              AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        UPDATE sc_trx.po_dtl ppd
        SET status = CASE
            WHEN ppd.qty = COALESCE(ppd.qtylpb, 0) THEN 'LPB'
            ELSE 'F'
        END
        FROM sc_tmp.lpb_dtl t
        WHERE rtrim(t.docno) = rtrim(NEW.docno)
          AND t.inputby = v_inputby
          AND ppd.uniqueid = t.uniqueid;

        UPDATE sc_trx.po po
        SET status = 'LPB'
        WHERE po.docno IN (
            SELECT DISTINCT t.docnopo
            FROM sc_tmp.lpb_dtl t
            WHERE rtrim(t.docno) = rtrim(NEW.docno)
              AND t.inputby = v_inputby
              AND t.docnopo IS NOT NULL
              AND t.docnopo <> ''
        );

        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.P', 'I.P.A.6', 'U',
            v_inputby, v_client_ip, v_inputby
        );

        DELETE FROM sc_tmp.lpb     WHERE rtrim(docno) = rtrim(NEW.docno);
        DELETE FROM sc_tmp.lpb_dtl WHERE rtrim(docno) = rtrim(NEW.docno);

    -- =====================================================================
    -- FLOW 3: E -> C (cancel)
    -- TIDAK ADA PERUBAHAN
    -- =====================================================================
    ELSIF (OLD.STATUS = 'E' AND NEW.STATUS = 'C') THEN
        IF NEW.printby IS NOT NULL AND NEW.printby <> '' AND NEW.printdate IS NOT NULL THEN
            UPDATE sc_trx.lpb SET status = 'P' WHERE docno = NEW.docnotmp;
        ELSE
            UPDATE sc_trx.lpb SET status = 'F' WHERE docno = NEW.docnotmp;
        END IF;

        DELETE FROM sc_tmp.lpb     WHERE docno = NEW.docno;
        DELETE FROM sc_tmp.lpb_dtl WHERE docno = NEW.docno;
    END IF;

    RETURN NEW;
END;
$BODY$;