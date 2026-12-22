-- ============================================================================
-- PATCH 01 - PENJUALAN (PJO)
-- File    : assets/sql/patch_01_penjualan.sql
-- Modul   : Sales > Post Sales > Penjualan (menu I.S.B.4)
-- Sifat   : IDEMPOTENT (aman dijalankan berulang)
-- Database: DB_Jaccounting_After_Migrate (PostgreSQL)
--
-- Script ini HANYA disimpan sebagai file patch. Aplikasi TIDAK menjalankannya
-- otomatis. Jalankan manual (psql / pgAdmin) bila kolom & trigger ingin
-- diterapkan.
--
-- ISI PATCH
--   1. Penambahan kolom referensi Sales Order pada header Penjualan
--      (sc_tmp.penjualan dan sc_trx.penjualan):
--        pocust, ordernumber, nodp, delivdate,
--        customerdestination, trader, enduser
--   2. Pembenahan trigger/fungsi penjualan:
--      a) sc_tmp.tr_penjualan_finalize()
--         - ikut memindahkan kolom referensi SO dari sc_tmp.penjualan ke
--           sc_trx.penjualan (alur normal E->F dan alur DOCNOTMP E->F)
--         - FIX cabang CANCEL E->C: target dokumen final memakai
--           COALESCE(docnotmp, docno). Sebelumnya memakai docnotmp saja,
--           sehingga bila docnotmp NULL, WHERE docno = NULL tidak pernah
--           match dan status dokumen final tidak ikut berubah.
--      b) sc_trx.tr_penjualan()
--         - ikut mengembalikan kolom referensi SO saat revisi F->E
--      c) Trigger dipastikan ada (CREATE TRIGGER hanya bila belum ada)
--   3. (OPSIONAL, dikomentari) backfill nilai referensi dari SO asal.
--
-- TIDAK DIUBAH (sengaja):
--   sc_trx.tr_penjualan_dtl_to_transaction
--   sc_trx.fn_sync_penjualan_dtl_to_delivr
--   sc_trx.fn_sync_penjualan_dtl_to_salesx
--   sc_trx.fn_penjualan_dtl_to_transaction()
-- ============================================================================

BEGIN;

-- ----------------------------------------------------------------------------
-- 1. KOLOM REFERENSI SALES ORDER (HEADER PENJUALAN)
-- ----------------------------------------------------------------------------
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS pocust              varchar(50);
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS ordernumber         varchar(20);
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS nodp                varchar(50);
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS delivdate           date;
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS customerdestination varchar(150);
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS trader              varchar(150);
ALTER TABLE sc_tmp.penjualan ADD COLUMN IF NOT EXISTS enduser             varchar(150);

ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS pocust              varchar(50);
ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS ordernumber         varchar(20);
ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS nodp                varchar(50);
ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS delivdate           date;
ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS customerdestination varchar(150);
ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS trader              varchar(150);
ALTER TABLE sc_trx.penjualan ADD COLUMN IF NOT EXISTS enduser             varchar(150);

-- ----------------------------------------------------------------------------
-- 2a. FUNGSI FINALIZE HEADER TEMP -> HEADER TRX
--     sc_tmp.tr_penjualan_finalize()
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_tmp.tr_penjualan_finalize()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_docno        TEXT;
    v_inputby      TEXT;
    v_idurut       INTEGER;
    v_num          TEXT;
    v_num_int      BIGINT;
    v_base_docno   TEXT;
    v_new_docno    TEXT;
    v_client_ip    TEXT;
    v_docnotmp     TEXT;
    v_new_view     INTEGER;
    v_target_docno TEXT;   -- PATCH: target dokumen final saat CANCEL E -> C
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
            RAISE EXCEPTION 'Nomor Penjualan tidak boleh kosong';
        END IF;

        IF v_docno !~ '[0-9]+$' THEN
            RAISE EXCEPTION
                'Format nomor Penjualan tidak valid (harus diakhiri angka): %',
                v_docno;
        END IF;

        v_base_docno := regexp_replace(v_docno, '[0-9]+$', '');
        v_num        := substring(v_docno FROM '([0-9]+)$');

        PERFORM pg_advisory_xact_lock(hashtextextended(v_base_docno, 0));

        v_new_docno := v_docno;

        LOOP
            EXIT WHEN NOT EXISTS (
                SELECT 1 FROM sc_trx.penjualan pj
                WHERE BTRIM(pj.docno) = v_new_docno
            );

            v_num := substring(v_new_docno FROM '([0-9]+)$');
            IF v_num IS NULL OR v_num = '' THEN
                RAISE EXCEPTION 'Tidak dapat membaca nomor urut dari dokumen: %', v_new_docno;
            END IF;

            v_num_int   := v_num::BIGINT + 1;
            v_new_docno := v_base_docno || lpad(v_num_int::TEXT, length(v_num), '0');

            IF length(v_new_docno) > 30 THEN
                RAISE EXCEPTION 'Nomor Penjualan melebihi 30 karakter: %', v_new_docno;
            END IF;
        END LOOP;

        v_docno := v_new_docno;

        SELECT COALESCE(MAX(idurut_view), 0) + 1 INTO v_new_view
        FROM sc_trx.penjualan;

        -- Insert HEADER (termasuk kolom referensi SO - PATCH)
        INSERT INTO sc_trx.penjualan (
            idurut_view, docno, docnoso, docnodo, idrev, cabang, docdate,
            pemohon, kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            carabayar, kdcustomer, nmcustomer, alamatcustomer, jthtempo,
            isopenprice, kdsalesman, gradecustomer,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total, keterangan,
            pocust, ordernumber, nodp, delivdate,
            customerdestination, trader, enduser,
            status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            docnotmp, doctype
        )
        SELECT
            v_new_view, v_docno, docnoso, docnodo, idrev, cabang, docdate,
            pemohon, kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            carabayar, kdcustomer, nmcustomer, alamatcustomer, jthtempo,
            isopenprice, kdsalesman, gradecustomer,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total, keterangan,
            pocust, ordernumber, nodp, delivdate,
            customerdestination, trader, enduser,
            'F', inputby, inputdate,
            updateby, updatedate, printby, printdate,
            COALESCE(printcount, 0), docnotmp,
            COALESCE(doctype, 'SALES')
        FROM sc_tmp.penjualan
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Header temporary PJO tidak ditemukan. docno=%, inputby=%, idurut=%',
                OLD.docno, v_inputby, v_idurut;
        END IF;

        -- Insert DETAIL
        INSERT INTO sc_trx.penjualan_dtl (
            idurut_view, docno,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            uniqueid,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, nilai,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, qtyretur,
            stokakhir, bomdesc, description, etd, eta,
            inputby, inputdate, status, updateby, updatedate,
            doctype, docnotmp
        )
        SELECT
            ROW_NUMBER() OVER (ORDER BY COALESCE(idurut_view, idurut), idurut)::INTEGER,
            v_docno,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            uniqueid,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, nilai,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, COALESCE(qtyretur, 0),
            stokakhir, bomdesc, description, etd, eta,
            inputby, inputdate, status, updateby, updatedate,
            COALESCE(doctype, 'SALES'), docnotmp
        FROM sc_tmp.penjualan_dtl
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND inputby = v_inputby;

        -- *** TIDAK ADA UPDATE KE sc_trx.salesorder / salesorder_dtl ***
        -- Outstanding SO dihitung via view/query terpisah.

        PERFORM sc_log.fn_log_transaction(
            v_docno::CHAR(30), NULL, 'I.S', 'I.S.B.4', 'I',
            v_inputby, v_client_ip, v_inputby
        );

        DELETE FROM sc_tmp.penjualan_dtl
        WHERE BTRIM(docno) = BTRIM(OLD.docno) AND inputby = v_inputby;

        DELETE FROM sc_tmp.penjualan
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND inputby = v_inputby
          AND idurut = v_idurut;

    -- ===================== DOCNOTMP FLOW E -> F =========================
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND v_docnotmp IS NOT NULL THEN

        -- Hapus transaction_dt lama (DELIVR + SALESX)
        DELETE FROM sc_trx.transaction_dt
        WHERE BTRIM(docno) = v_docnotmp
          AND journal_type IN ('DELIVR', 'SALESX');

        DELETE FROM sc_trx.penjualan_dtl WHERE BTRIM(docno) = v_docnotmp;
        DELETE FROM sc_trx.penjualan     WHERE BTRIM(docno) = v_docnotmp;

        SELECT COALESCE(MAX(idurut_view), 0) + 1 INTO v_new_view
        FROM sc_trx.penjualan;

        INSERT INTO sc_trx.penjualan (
            idurut_view, docno, docnoso, docnodo, idrev, cabang, docdate,
            pemohon, kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            carabayar, kdcustomer, nmcustomer, alamatcustomer, jthtempo,
            isopenprice, kdsalesman, gradecustomer,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total, keterangan,
            pocust, ordernumber, nodp, delivdate,
            customerdestination, trader, enduser,
            status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            docnotmp, doctype
        )
        SELECT
            v_new_view, v_docnotmp, docnoso, docnodo, idrev, cabang, docdate,
            pemohon, kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            carabayar, kdcustomer, nmcustomer, alamatcustomer, jthtempo,
            isopenprice, kdsalesman, gradecustomer,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total, keterangan,
            pocust, ordernumber, nodp, delivdate,
            customerdestination, trader, enduser,
            status, inputby, inputdate,
            updateby, updatedate, printby, printdate,
            COALESCE(printcount, 0), docnotmp,
            COALESCE(doctype, 'SALES')
        FROM sc_tmp.penjualan
        WHERE BTRIM(docno) = BTRIM(NEW.docno);

        IF NOT FOUND THEN
            RAISE EXCEPTION 'Header temporary PJO DOCNOTMP tidak ditemukan: %', NEW.docno;
        END IF;

        INSERT INTO sc_trx.penjualan_dtl (
            idurut_view, docno,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            uniqueid,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, nilai,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, qtyretur,
            stokakhir, bomdesc, description, etd, eta,
            inputby, inputdate, status, updateby, updatedate,
            doctype, docnotmp
        )
        SELECT
            ROW_NUMBER() OVER (ORDER BY COALESCE(idurut_view, idurut), idurut)::INTEGER,
            v_docnotmp,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            uniqueid,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, nilai,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, COALESCE(qtyretur, 0),
            stokakhir, bomdesc, description, etd, eta,
            inputby, inputdate, status, updateby, updatedate,
            COALESCE(doctype, 'SALES'), docnotmp
        FROM sc_tmp.penjualan_dtl
        WHERE BTRIM(docno) = BTRIM(NEW.docno);

        -- *** TIDAK ADA UPDATE KE sc_trx.salesorder / salesorder_dtl ***

        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.B.4', 'U',
            COALESCE(NEW.updateby, NEW.inputby),
            v_client_ip,
            COALESCE(NEW.updateby, NEW.inputby)
        );

        DELETE FROM sc_tmp.penjualan_dtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.penjualan     WHERE BTRIM(docno) = BTRIM(NEW.docno);

    -- ============================ CANCEL E -> C =========================
    ELSIF OLD.status = 'E' AND NEW.status = 'C' THEN

        -- PATCH: dokumen final bisa dikenali lewat docnotmp ATAU docno.
        v_target_docno := BTRIM(COALESCE(v_docnotmp, NEW.docno));

        IF NEW.printby IS NOT NULL
           AND BTRIM(NEW.printby) <> ''
           AND NEW.printdate IS NOT NULL THEN
            UPDATE sc_trx.penjualan
               SET status = 'P'
             WHERE BTRIM(docno) = v_target_docno;
        ELSE
            UPDATE sc_trx.penjualan
               SET status = 'F'
             WHERE BTRIM(docno) = v_target_docno;
        END IF;

        DELETE FROM sc_tmp.penjualan_dtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.penjualan     WHERE BTRIM(docno) = BTRIM(NEW.docno);
    END IF;

    RETURN NEW;
END;
$function$;

-- ----------------------------------------------------------------------------
-- 2b. FUNGSI REVISI HEADER TRX -> HEADER TEMP
--     sc_trx.tr_penjualan()
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_trx.tr_penjualan()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_client_ip TEXT;
    v_inputby   TEXT;
BEGIN
    IF OLD.status IS NOT DISTINCT FROM NEW.status THEN
        RETURN NEW;
    END IF;

    v_inputby   := COALESCE(NEW.updateby, NEW.inputby);
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    -- ============================ F -> C ================================
    IF OLD.status = 'F' AND NEW.status = 'C' THEN

        -- *** TIDAK ADA UPDATE KE sc_trx.salesorder / salesorder_dtl ***

        -- Hapus transaction_dt (DELIVR + SALESX)
        DELETE FROM sc_trx.transaction_dt
        WHERE BTRIM(docno) = BTRIM(NEW.docno)
          AND journal_type IN ('DELIVR', 'SALESX');

        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.B.4', 'C',
            v_inputby, v_client_ip, v_inputby
        );
    END IF;

    -- ============================ F -> E ================================
    IF OLD.status = 'F' AND NEW.status = 'E' THEN

        -- Hapus transaction_dt lama (DELIVR + SALESX)
        DELETE FROM sc_trx.transaction_dt
        WHERE BTRIM(docno) = BTRIM(NEW.docno)
          AND journal_type IN ('DELIVR', 'SALESX');

        DELETE FROM sc_tmp.penjualan_dtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.penjualan     WHERE BTRIM(docno) = BTRIM(NEW.docno);

        -- PATCH: kolom referensi SO ikut dikembalikan ke header temporary
        INSERT INTO sc_tmp.penjualan (
            idurut_view, docno, docnoso, docnodo, idrev, cabang, docdate,
            pemohon, kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            carabayar, kdcustomer, nmcustomer, alamatcustomer, jthtempo,
            isopenprice, kdsalesman, gradecustomer,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total, keterangan,
            pocust, ordernumber, nodp, delivdate,
            customerdestination, trader, enduser,
            status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            docnotmp, doctype
        )
        SELECT
            COALESCE(h.idurut_view, h.idurut),
            h.docno, h.docnoso, h.docnodo, h.idrev, h.cabang, h.docdate,
            h.pemohon, h.kdcustomerdeliv, h.nmcustomerdeliv, h.alamatcustomerdeliv,
            h.carabayar, h.kdcustomer, h.nmcustomer, h.alamatcustomer, h.jthtempo,
            h.isopenprice, h.kdsalesman, h.gradecustomer,
            h.idtax, h.isinclusive, h.currcode, h.kurs, h.dpp,
            h.jumlahpajak, h.total, h.keterangan,
            h.pocust, h.ordernumber, h.nodp, h.delivdate,
            h.customerdestination, h.trader, h.enduser,
            h.status, h.inputby, h.inputdate,
            h.updateby, h.updatedate, h.printby, h.printdate,
            COALESCE(h.printcount, 0), h.docnotmp,
            COALESCE(h.doctype, 'SALES')
        FROM sc_trx.penjualan h
        WHERE BTRIM(h.docno) = BTRIM(NEW.docno);

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Header transaksi PJO tidak ditemukan saat revisi F->E: %',
                NEW.docno;
        END IF;

        INSERT INTO sc_tmp.penjualan_dtl (
            idurut_view, docno,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            uniqueid,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, nilai,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, qtyretur,
            stokakhir, bomdesc, description, etd, eta,
            inputby, inputdate, status, updateby, updatedate,
            doctype, docnotmp
        )
        SELECT
            ROW_NUMBER() OVER (ORDER BY COALESCE(d.idurut_view, d.idurut), d.idurut)::INTEGER,
            NEW.docno,
            d.docnoso, d.idrev, d.idurutso, d.uniqueidso,
            d.docnodo, d.idurutdo, d.uniqueiddo,
            d.uniqueid,
            d.idbarangref, d.nmbarangref, d.idbarang, d.nmbarang,
            d.idprincipal, d.idgudang, d.idspec, d.unit,
            d.qtyref, d.hargasatuanref,
            d.qty, d.harga, d.hargasatuan, d.multidisc, d.nilai,
            d.idtax, d.currcode, d.kurs, d.nilaikonversi, d.nilaipajak,
            COALESCE(d.qtyretur, 0),
            d.stokakhir, d.bomdesc, d.description, d.etd, d.eta,
            d.inputby, d.inputdate, COALESCE(d.status, 'F'),
            d.updateby, d.updatedate,
            COALESCE(d.doctype, 'SALES'),
            COALESCE(NULLIF(BTRIM(d.docnotmp), ''), NEW.docno)
        FROM sc_trx.penjualan_dtl d
        WHERE BTRIM(d.docno) = BTRIM(NEW.docno);
    END IF;

    RETURN NEW;
END;
$function$;

-- ----------------------------------------------------------------------------
-- 2c. PASTIKAN TRIGGER TERPASANG (hanya dibuat bila belum ada)
-- ----------------------------------------------------------------------------
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
          FROM pg_trigger t
          JOIN pg_class c     ON c.oid = t.tgrelid
          JOIN pg_namespace n ON n.oid = c.relnamespace
         WHERE n.nspname = 'sc_tmp'
           AND c.relname = 'penjualan'
           AND t.tgname  = 'tr_penjualan_finalize'
           AND NOT t.tgisinternal
    ) THEN
        CREATE TRIGGER tr_penjualan_finalize
            AFTER UPDATE ON sc_tmp.penjualan
            FOR EACH ROW EXECUTE FUNCTION sc_tmp.tr_penjualan_finalize();
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM pg_trigger t
          JOIN pg_class c     ON c.oid = t.tgrelid
          JOIN pg_namespace n ON n.oid = c.relnamespace
         WHERE n.nspname = 'sc_trx'
           AND c.relname = 'penjualan'
           AND t.tgname  = 'tr_penjualan'
           AND NOT t.tgisinternal
    ) THEN
        CREATE TRIGGER tr_penjualan
            AFTER UPDATE ON sc_trx.penjualan
            FOR EACH ROW EXECUTE FUNCTION sc_trx.tr_penjualan();
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM pg_trigger t
          JOIN pg_class c     ON c.oid = t.tgrelid
          JOIN pg_namespace n ON n.oid = c.relnamespace
         WHERE n.nspname = 'sc_trx'
           AND c.relname = 'penjualan_dtl'
           AND t.tgname  = 'tr_penjualan_dtl_to_transaction'
           AND NOT t.tgisinternal
    ) THEN
        CREATE TRIGGER tr_penjualan_dtl_to_transaction
            AFTER INSERT OR UPDATE ON sc_trx.penjualan_dtl
            FOR EACH ROW EXECUTE FUNCTION sc_trx.fn_penjualan_dtl_to_transaction();
    END IF;
END $$;

-- ----------------------------------------------------------------------------
-- 3. (OPSIONAL) BACKFILL REFERENSI SO UNTUK DOKUMEN YANG SUDAH ADA
-- ----------------------------------------------------------------------------
-- Blok ini TIDAK dijalankan selama tetap dikomentari.
-- Isi hanya bila nilai referensi dokumen lama ingin diisi dari SO asal
-- (dicocokkan melalui header.docnoso).
--
-- UPDATE sc_trx.penjualan p
--    SET pocust              = COALESCE(NULLIF(BTRIM(p.pocust), ''), BTRIM(so.pocust)),
--        ordernumber         = COALESCE(NULLIF(BTRIM(p.ordernumber), ''), BTRIM(so.ordernumber)),
--        nodp                = COALESCE(NULLIF(BTRIM(p.nodp), ''), BTRIM(so.nodp)),
--        delivdate           = COALESCE(p.delivdate, so.delivdate),
--        customerdestination = COALESCE(NULLIF(BTRIM(p.customerdestination), ''), BTRIM(so.customerdestination)),
--        trader              = COALESCE(NULLIF(BTRIM(p.trader), ''), BTRIM(so.trader)),
--        enduser             = COALESCE(NULLIF(BTRIM(p.enduser), ''), BTRIM(so.enduser))
--   FROM sc_trx.salesorder so
--  WHERE BTRIM(p.docnoso) = BTRIM(so.docno);
--
-- UPDATE sc_tmp.penjualan p
--    SET pocust              = COALESCE(NULLIF(BTRIM(p.pocust), ''), BTRIM(so.pocust)),
--        ordernumber         = COALESCE(NULLIF(BTRIM(p.ordernumber), ''), BTRIM(so.ordernumber)),
--        nodp                = COALESCE(NULLIF(BTRIM(p.nodp), ''), BTRIM(so.nodp)),
--        delivdate           = COALESCE(p.delivdate, so.delivdate),
--        customerdestination = COALESCE(NULLIF(BTRIM(p.customerdestination), ''), BTRIM(so.customerdestination)),
--        trader              = COALESCE(NULLIF(BTRIM(p.trader), ''), BTRIM(so.trader)),
--        enduser             = COALESCE(NULLIF(BTRIM(p.enduser), ''), BTRIM(so.enduser))
--   FROM sc_trx.salesorder so
--  WHERE BTRIM(p.docnoso) = BTRIM(so.docno);

COMMIT;

-- ----------------------------------------------------------------------------
-- 4. VERIFIKASI (jalankan manual, read-only)
-- ----------------------------------------------------------------------------
-- Kolom baru header:
--   SELECT table_schema, table_name, column_name, data_type
--     FROM information_schema.columns
--    WHERE table_name = 'penjualan'
--      AND table_schema IN ('sc_tmp','sc_trx')
--      AND column_name IN ('pocust','ordernumber','nodp','delivdate',
--                          'customerdestination','trader','enduser')
-- ORDER BY 1,2,3;
--
-- Trigger terpasang:
--   SELECT n.nspname || '.' || c.relname AS tabel,
--          t.tgname,
--          pg_get_triggerdef(t.oid)      AS definisi
--     FROM pg_trigger t
--     JOIN pg_class c     ON c.oid = t.tgrelid
--     JOIN pg_namespace n ON n.oid = c.relnamespace
--    WHERE NOT t.tgisinternal
--      AND c.relname IN ('penjualan','penjualan_dtl')
--      AND n.nspname IN ('sc_tmp','sc_trx')
-- ORDER BY 1,2;
--
-- Uji cepat (rollback, tidak menyimpan):
--   BEGIN;
--     UPDATE sc_tmp.penjualan SET status = status WHERE FALSE;  -- no-op
--   ROLLBACK;
--
-- ROLLBACK PATCH (bila perlu membatalkan):
--   PENTING: fungsi trigger versi baru WAJIB kolom referensi di atas ada.
--   Jadi drop kolom hanya boleh dilakukan bersamaan dengan restore kedua
--   fungsi trigger ke versi lama (backup pg_dump / definisi lama), yaitu:
--     - sc_tmp.tr_penjualan_finalize()
--     - sc_trx.tr_penjualan()
--   Baru setelah fungsi lama di-restore, kolom boleh dihapus:
--
--   ALTER TABLE sc_tmp.penjualan
--     DROP COLUMN IF EXISTS pocust,
--     DROP COLUMN IF EXISTS ordernumber,
--     DROP COLUMN IF EXISTS nodp,
--     DROP COLUMN IF EXISTS delivdate,
--     DROP COLUMN IF EXISTS customerdestination,
--     DROP COLUMN IF EXISTS trader,
--     DROP COLUMN IF EXISTS enduser;
--
--   ALTER TABLE sc_trx.penjualan
--     DROP COLUMN IF EXISTS pocust,
--     DROP COLUMN IF EXISTS ordernumber,
--     DROP COLUMN IF EXISTS nodp,
--     DROP COLUMN IF EXISTS delivdate,
--     DROP COLUMN IF EXISTS customerdestination,
--     DROP COLUMN IF EXISTS trader,
--     DROP COLUMN IF EXISTS enduser;
-- ============================================================================
-- END OF PATCH 01 PENJUALAN
-- ============================================================================





