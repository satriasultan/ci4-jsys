-- ============================================================================
-- PATCH 01 - PROFORMA / INVOICE
-- File    : assets/sql/proforma_patch_01.sql
-- Modul   : Sales > Pre Sales > Invoicing (menu I.S.A.3)
-- Sifat   : IDEMPOTENT (aman dijalankan berulang)
-- Database: DB_Jaccounting_After_Migrate (PostgreSQL)
--
-- Script ini HANYA disimpan sebagai file patch. Aplikasi TIDAK menjalankannya
-- otomatis. Jalankan manual (psql / pgAdmin) bila kolom & trigger ingin
-- diterapkan.
--
-- ISI PATCH
--   1. Kolom audit approval pada sc_trx.proforma:
--        approvedby, approveddate, disapprovedby, disapproveddate, revno
--   2. Index tambahan untuk daftar & approval.
--   3. Pembenahan sc_tmp.tr_proforma_finalize()  (E -> F / E -> D)
--      a) PATH B (revisi) HANYA dipakai bila docnotmp menunjuk header
--         sc_trx.proforma yang BENAR-BENAR ADA.
--         Sebelumnya finalEntryProforma selalu mengisi docnotmp = docno,
--         sehingga dokumen BARU masuk PATH B (UPDATE) dan gagal dengan
--         "Header transaksi Proforma tidak ditemukan untuk update: ...".
--      b) Detail hasil finalisasi disimpan dengan status 'F' (sebelumnya
--         ikut status 'E' dari sc_tmp.proformadtl).
--      c) Header baru disimpan dengan docnotmp = NULL.
--      d) Guard: finalisasi ditolak bila detail kosong.
--      e) Log transaksi memakai kodemenu I.S.A.3 (sebelumnya I.S.B.5).
--      f) Nomor dokumen tidak lagi di-increment pada digit terakhir (pola
--         nomor berakhir di TAHUN). Bila nomor sudah ada di sc_trx, proses
--         finalisasi dihentikan dengan pesan jelas.
--      g) VERIFIKASI: setelah simpan final, status header sc_trx WAJIB 'F'
--         (detail juga 'F'); bila tidak sesuai transaksi di-rollback.
--   4. Pembenahan sc_trx.tr_proforma():
--      - log memakai kodemenu I.S.A.3 (sebelumnya I.S.B.5)
--      - menambah log APPROVE (A), DISAPPROVE (D), PRINT (P)
--   5. Trigger audit approval BEFORE UPDATE:
--      - isi approvedby/approveddate saat F/D -> A
--      - isi disapprovedby/disapproveddate saat A -> D
--      - naikkan revno saat D/F/P -> E (mulai revisi)
--   6. (OPSIONAL, dikomentari) backfill data lama.
--
-- CATATAN APLIKASI
--   Setelah patch ini, PreSales::finalEntryProforma() boleh tetap mengisi
--   docnotmp = docno; trigger mendeteksi bahwa dokumen belum ada di sc_trx
--   dan memakai jalur INSERT (status F).
-- ============================================================================

BEGIN;

-- ----------------------------------------------------------------------------
-- 0. PRE-CHECK (jalankan manual bila ingin melihat dulu)
-- ----------------------------------------------------------------------------
-- Kolom yang dibandingkan sc_tmp vs sc_trx (hasil: TIDAK ADA perbedaan kolom
-- pada proforma / proformadtl saat patch ini dibuat).
--
-- SELECT column_name FROM information_schema.columns
--  WHERE table_schema='sc_trx' AND table_name='proforma'
--  EXCEPT
-- SELECT column_name FROM information_schema.columns
--  WHERE table_schema='sc_tmp' AND table_name='proforma';
--
-- SELECT column_name FROM information_schema.columns
--  WHERE table_schema='sc_trx' AND table_name='proformadtl'
--  EXCEPT
-- SELECT column_name FROM information_schema.columns
--  WHERE table_schema='sc_tmp' AND table_name='proformadtl';

-- ----------------------------------------------------------------------------
-- 1. KOLOM AUDIT APPROVAL (HEADER TRX)
-- ----------------------------------------------------------------------------
ALTER TABLE sc_trx.proforma ADD COLUMN IF NOT EXISTS approvedby       varchar(50);
ALTER TABLE sc_trx.proforma ADD COLUMN IF NOT EXISTS approveddate     timestamp without time zone;
ALTER TABLE sc_trx.proforma ADD COLUMN IF NOT EXISTS disapprovedby    varchar(50);
ALTER TABLE sc_trx.proforma ADD COLUMN IF NOT EXISTS disapproveddate  timestamp without time zone;
ALTER TABLE sc_trx.proforma ADD COLUMN IF NOT EXISTS revno            integer NOT NULL DEFAULT 0;

COMMENT ON COLUMN sc_trx.proforma.approvedby      IS 'User yang meng-approve invoice (status A)';
COMMENT ON COLUMN sc_trx.proforma.approveddate    IS 'Waktu approve invoice (status A)';
COMMENT ON COLUMN sc_trx.proforma.disapprovedby   IS 'User yang men-disapprove invoice (status D)';
COMMENT ON COLUMN sc_trx.proforma.disapproveddate IS 'Waktu disapprove invoice (status D)';
COMMENT ON COLUMN sc_trx.proforma.revno           IS 'Jumlah revisi (D/F/P -> E)';

-- Default status detail transaksi = F (detail final). Insert dari trigger
-- tetap menuliskan 'F' secara eksplisit; default ini hanya pengaman.
ALTER TABLE sc_trx.proformadtl ALTER COLUMN status SET DEFAULT 'F';


-- ----------------------------------------------------------------------------
-- 2. INDEX PENDUKUNG DAFTAR & APPROVAL
-- ----------------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_trx_proforma_status
    ON sc_trx.proforma ((btrim(status)));

CREATE INDEX IF NOT EXISTS idx_trx_proforma_docdate
    ON sc_trx.proforma (docdate);

CREATE INDEX IF NOT EXISTS idx_trx_proforma_docnopjo_bt
    ON sc_trx.proforma ((btrim(docnopjo)));

CREATE INDEX IF NOT EXISTS idx_trx_proformadtl_docno_bt
    ON sc_trx.proformadtl ((btrim(docno)));

CREATE INDEX IF NOT EXISTS idx_tmp_proforma_inputby_bt
    ON sc_tmp.proforma ((btrim(inputby)));

CREATE INDEX IF NOT EXISTS idx_tmp_proformadtl_docno_bt
    ON sc_tmp.proformadtl ((btrim(docno)));

-- ----------------------------------------------------------------------------
-- 3. (OPSIONAL) BACKFILL DATA LAMA - hapus tanda komentar bila diperlukan
-- ----------------------------------------------------------------------------
-- 3a. Detail dokumen final yang masih berstatus E/I -> F
-- UPDATE sc_trx.proformadtl d
--    SET status = 'F'
--   FROM sc_trx.proforma h
--  WHERE btrim(d.docno) = btrim(h.docno)
--    AND btrim(h.status) IN ('F','A','P')
--    AND coalesce(btrim(d.status), '') IN ('', 'E', 'I');
--
-- 3b. docnotmp yang menunjuk dirinya sendiri (dokumen baru) -> NULL
-- UPDATE sc_trx.proforma
--    SET docnotmp = NULL
--  WHERE btrim(coalesce(docnotmp, '')) = btrim(docno);
--
-- 3c. Approval lama (status A) tanpa audit -> isi dari updateby/updatedate
-- UPDATE sc_trx.proforma
--    SET approvedby   = coalesce(nullif(btrim(coalesce(updateby, '')), ''), inputby),
--        approveddate = coalesce(updatedate, now())
--  WHERE btrim(status) = 'A'
--    AND approvedby IS NULL;


-- ----------------------------------------------------------------------------
-- 4. FUNGSI FINALIZE HEADER TEMP -> HEADER TRX (status F / D)
--    sc_tmp.tr_proforma_finalize()
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_tmp.tr_proforma_finalize()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_docno        TEXT;
    v_inputby      TEXT;
    v_actor        TEXT;
    v_idurut       INTEGER;
    v_client_ip    TEXT;
    v_docnotmp     TEXT;
    v_trx_docno    TEXT;
    v_new_view     INTEGER;
    v_new_status   CHAR(6);
    v_detail_count INTEGER := 0;
    v_is_revision  BOOLEAN := FALSE;
BEGIN
    IF NOT (
        (OLD.status = 'E' AND NEW.status = 'D') OR
        (OLD.status = 'E' AND NEW.status = 'F') OR
        (OLD.status = 'E' AND NEW.status = 'C')
    ) THEN
        RETURN NEW;
    END IF;

    v_inputby   := NEW.inputby;
    v_actor     := COALESCE(NULLIF(BTRIM(COALESCE(NEW.updateby, '')), ''), v_inputby);
    v_idurut    := NEW.idurut;
    v_docno     := BTRIM(NEW.docno);
    v_docnotmp  := NULLIF(BTRIM(COALESCE(NEW.docnotmp, '')), '');
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    -- ===================== E -> C (BATAL) =====================
    IF NEW.status = 'C' THEN
        DELETE FROM sc_tmp.proformadtl
         WHERE BTRIM(docno) = BTRIM(NEW.docno)
           AND COALESCE(BTRIM(inputby), '') = COALESCE(BTRIM(v_inputby), '');

        DELETE FROM sc_tmp.proforma
         WHERE BTRIM(docno) = BTRIM(NEW.docno)
           AND idurut = v_idurut;

        RETURN NEW;
    END IF;

    v_new_status := CASE WHEN NEW.status = 'D' THEN 'D'::CHAR(6)
                         ELSE 'F'::CHAR(6) END;

    IF v_docno IS NULL OR v_docno = '' THEN
        RAISE EXCEPTION 'Nomor Proforma tidak boleh kosong';
    END IF;

    -- Guard: tidak boleh finalisasi tanpa detail
    SELECT COUNT(*) INTO v_detail_count
      FROM sc_tmp.proformadtl d
     WHERE BTRIM(d.docno) = BTRIM(NEW.docno)
       AND COALESCE(BTRIM(d.inputby), '') = COALESCE(BTRIM(v_inputby), '');

    IF v_detail_count <= 0 THEN
        RAISE EXCEPTION 'Detail Proforma % kosong. Finalisasi dibatalkan.', v_docno;
    END IF;

    /* PATH B (revisi) HANYA bila docnotmp menunjuk header sc_trx yang ADA.
       Dokumen baru dipaksa ke PATH A (INSERT). */
    IF v_docnotmp IS NOT NULL THEN
        SELECT EXISTS (
            SELECT 1 FROM sc_trx.proforma h
             WHERE BTRIM(h.docno) = BTRIM(v_docnotmp)
        ) INTO v_is_revision;

        IF NOT v_is_revision THEN
            v_docnotmp := NULL;
        END IF;
    END IF;

    -- ============================ PATH A: NORMAL =========================
    IF v_docnotmp IS NULL THEN

        IF v_docno !~ '[0-9]+$' THEN
            RAISE EXCEPTION
                'Format nomor Proforma tidak valid (harus diakhiri angka): %',
                v_docno;
        END IF;

        /* Nomor wajib unik di sc_trx.
           JANGAN menaikkan digit terakhir dokumen: pola nomor berakhir pada
           TAHUN (mis. JTS/INVC/0001/XII/2026), sehingga increment akan
           menghasilkan nomor yang salah. Bila bentrok, minta user memakai
           nomor lain / generate ulang. */
        PERFORM pg_advisory_xact_lock(hashtextextended(v_docno, 0));

        IF EXISTS (
            SELECT 1 FROM sc_trx.proforma px
             WHERE BTRIM(px.docno) = v_docno
        ) THEN
            RAISE EXCEPTION
                'Nomor Proforma % sudah ada di sc_trx. Gunakan nomor dokumen lain.',
                v_docno;
        END IF;

        IF length(v_docno) > 30 THEN
            RAISE EXCEPTION 'Nomor Proforma melebihi 30 karakter: %', v_docno;
        END IF;

        v_trx_docno := v_docno;

        SELECT COALESCE(MAX(idurut_view), 0) + 1 INTO v_new_view
        FROM sc_trx.proforma;

        -- INSERT HEADER (status F / D), docnotmp selalu NULL untuk dokumen baru
        INSERT INTO sc_trx.proforma (
            idurut_view, docno, invmode, docnopjo, docnodo, docnoso, idrev,
            rolejob, docdate, pono, podate, jnsinvoice, doctype,
            kdcustomer, nmcustomer, cust, address, phone, fax,
            alamatcustomer, gradecustomer,
            kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            cabang, pemohon, kdsalesman,
            facrisk, shipper, consignee, shippingmark, notifyparty,
            paymentmethod, bank, carabayar, jthtempo,
            idtax, isinclusive, isopenprice, currcode, kurs,
            grosssales, downpayment, netsales, taxbasis, vat, pph22,
            dpp, jumlahpajak, total, ttlprice,
            nmbank, alamatbank, kodeposbank, accname, accno, swiftcode,
            description, keterangan, brand, size, qty, pembayaran, pengiriman,
            expdate, ketentuan, status, jurnalno,
            inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, docnotmp
        )
        SELECT
            v_new_view, v_docno, invmode, docnopjo, docnodo, docnoso, idrev,
            rolejob, docdate, pono, podate, jnsinvoice, COALESCE(doctype, 'SALES'),
            kdcustomer, nmcustomer, cust, address, phone, fax,
            alamatcustomer, gradecustomer,
            kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            cabang, pemohon, kdsalesman,
            facrisk, shipper, consignee, shippingmark, notifyparty,
            paymentmethod, bank, carabayar, jthtempo,
            idtax, isinclusive, isopenprice, currcode, kurs,
            grosssales, downpayment, netsales, taxbasis, vat, pph22,
            dpp, jumlahpajak, total, ttlprice,
            nmbank, alamatbank, kodeposbank, accname, accno, swiftcode,
            description, keterangan, brand, size, qty, pembayaran, pengiriman,
            expdate, ketentuan, v_new_status, jurnalno,
            inputby, inputdate, updateby, updatedate,
            printby, printdate, COALESCE(printcount, 0), NULL
        FROM sc_tmp.proforma
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND COALESCE(BTRIM(inputby), '') = COALESCE(BTRIM(v_inputby), '')
          AND idurut = v_idurut;

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Header temporary Proforma tidak ditemukan. docno=%, inputby=%, idurut=%',
                OLD.docno, v_inputby, v_idurut;
        END IF;


        -- INSERT DETAIL (status detail final = F, bukan E)
        INSERT INTO sc_trx.proformadtl (
            idurut_view, docno, invmode,
            docnopjo, idurutpjo, uniqueidpjo, uniqueid,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, discount,
            usdmt, exchange, nilai, amount,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, qtyretur,
            stokakhir, bomdesc, description,
            status, inputby, inputdate, updateby, updatedate,
            doctype, docnotmp
        )
        SELECT
            ROW_NUMBER() OVER (ORDER BY COALESCE(idurut_view, idurut), idurut)::INTEGER,
            v_docno, invmode,
            docnopjo, idurutpjo, uniqueidpjo, uniqueid,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, discount,
            usdmt, exchange, nilai, amount,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, COALESCE(qtyretur, 0),
            stokakhir, bomdesc, description,
            v_new_status, inputby, inputdate, updateby, updatedate,
            COALESCE(doctype, 'SALES'), docnotmp
        FROM sc_tmp.proformadtl
        WHERE BTRIM(docno) = BTRIM(OLD.docno)
          AND COALESCE(BTRIM(inputby), '') = COALESCE(BTRIM(v_inputby), '');

        PERFORM sc_log.fn_log_transaction(
            v_docno::CHAR(30), NULL, 'I.S', 'I.S.A.3',
            CASE WHEN v_new_status = 'D' THEN 'D' ELSE 'I' END,
            v_actor, v_client_ip, v_actor
        );

    -- ============================ PATH B: REVISI (UPDATE EXISTING) =======
    ELSE

        v_trx_docno := v_docnotmp;


        -- 1) Update HEADER sc_trx (status F / D)
        UPDATE sc_trx.proforma h
           SET invmode                  = t.invmode,
               docnopjo                 = t.docnopjo,
               docnodo                  = t.docnodo,
               docnoso                  = t.docnoso,
               idrev                    = t.idrev,
               rolejob                  = t.rolejob,
               docdate                  = t.docdate,
               pono                     = t.pono,
               podate                   = t.podate,
               jnsinvoice               = t.jnsinvoice,
               doctype                  = t.doctype,
               kdcustomer               = t.kdcustomer,
               nmcustomer               = t.nmcustomer,
               cust                     = t.cust,
               address                  = t.address,
               phone                    = t.phone,
               fax                      = t.fax,
               alamatcustomer           = t.alamatcustomer,
               gradecustomer            = t.gradecustomer,
               kdcustomerdeliv          = t.kdcustomerdeliv,
               nmcustomerdeliv          = t.nmcustomerdeliv,
               alamatcustomerdeliv      = t.alamatcustomerdeliv,
               customerdestination      = t.customerdestination,
               customerdestination_addr = t.customerdestination_addr,
               trader                   = t.trader,
               trader_addr              = t.trader_addr,
               enduser                  = t.enduser,
               enduser_addr             = t.enduser_addr,
               cabang                   = t.cabang,
               pemohon                  = t.pemohon,
               kdsalesman               = t.kdsalesman,
               facrisk                  = t.facrisk,
               shipper                  = t.shipper,
               consignee                = t.consignee,
               shippingmark             = t.shippingmark,
               notifyparty              = t.notifyparty,
               paymentmethod            = t.paymentmethod,
               bank                     = t.bank,
               carabayar                = t.carabayar,
               jthtempo                 = t.jthtempo,
               idtax                    = t.idtax,
               isinclusive              = t.isinclusive,
               isopenprice              = t.isopenprice,
               currcode                 = t.currcode,
               kurs                     = t.kurs,
               grosssales               = t.grosssales,
               downpayment              = t.downpayment,
               netsales                 = t.netsales,
               taxbasis                 = t.taxbasis,
               vat                      = t.vat,
               pph22                    = t.pph22,
               dpp                      = t.dpp,
               jumlahpajak              = t.jumlahpajak,
               total                    = t.total,
               ttlprice                 = t.ttlprice,
               nmbank                   = t.nmbank,
               alamatbank               = t.alamatbank,
               kodeposbank              = t.kodeposbank,
               accname                  = t.accname,
               accno                    = t.accno,
               swiftcode                = t.swiftcode,
               description              = t.description,
               keterangan               = t.keterangan,
               brand                    = t.brand,
               size                     = t.size,
               qty                      = t.qty,
               pembayaran               = t.pembayaran,
               pengiriman               = t.pengiriman,
               expdate                  = t.expdate,
               ketentuan                = t.ketentuan,
               status                   = v_new_status,
               jurnalno                 = t.jurnalno,
               updateby                 = t.updateby,
               updatedate               = t.updatedate,
               printby                  = t.printby,
               printdate                = t.printdate,
               printcount               = COALESCE(t.printcount, 0)
          FROM sc_tmp.proforma t
         WHERE BTRIM(h.docno) = BTRIM(v_docnotmp)
           AND BTRIM(t.docno) = BTRIM(NEW.docno)
           AND t.idurut = v_idurut;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'Header transaksi Proforma tidak ditemukan untuk update: %', v_docnotmp;
        END IF;

        -- 2) Hapus detail lama di sc_trx
        DELETE FROM sc_trx.proformadtl
         WHERE BTRIM(docno) = BTRIM(v_docnotmp);


        -- 3) Insert ulang detail dari sc_tmp (status F)
        INSERT INTO sc_trx.proformadtl (
            idurut_view, docno, invmode,
            docnopjo, idurutpjo, uniqueidpjo, uniqueid,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, discount,
            usdmt, exchange, nilai, amount,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, qtyretur,
            stokakhir, bomdesc, description,
            status, inputby, inputdate, updateby, updatedate,
            doctype, docnotmp
        )
        SELECT
            ROW_NUMBER() OVER (ORDER BY COALESCE(idurut_view, idurut), idurut)::INTEGER,
            v_docnotmp, invmode,
            docnopjo, idurutpjo, uniqueidpjo, uniqueid,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, discount,
            usdmt, exchange, nilai, amount,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, COALESCE(qtyretur, 0),
            stokakhir, bomdesc, description,
            v_new_status, inputby, inputdate, updateby, updatedate,
            COALESCE(doctype, 'SALES'), docnotmp
        FROM sc_tmp.proformadtl
        WHERE BTRIM(docno) = BTRIM(NEW.docno)
          AND COALESCE(BTRIM(inputby), '') = COALESCE(BTRIM(v_inputby), '');

        PERFORM sc_log.fn_log_transaction(
            v_docnotmp::CHAR(30), NULL, 'I.S', 'I.S.A.3',
            CASE WHEN v_new_status = 'D' THEN 'D' ELSE 'U' END,
            v_actor, v_client_ip, v_actor
        );

    END IF;

    /* ============ VERIFIKASI STATUS FINAL (F) DI sc_trx ============

       Permintaan: setelah simpan final, header transaksi WAJIB berstatus F

       (D untuk draft/disapprove). Bila tidak sesuai, transaksi di-rollback. */

    IF v_trx_docno IS NULL OR BTRIM(v_trx_docno) = '' THEN

        RAISE EXCEPTION 'Dokumen transaksi Proforma tidak terbentuk (v_trx_docno kosong).';

    END IF;



    PERFORM 1

       FROM sc_trx.proforma h

      WHERE BTRIM(h.docno) = BTRIM(v_trx_docno)

        AND BTRIM(h.status) = BTRIM(v_new_status)

      LIMIT 1;



    IF NOT FOUND THEN

        RAISE EXCEPTION

            'Status transaksi Proforma % tidak berhasil di-set ke %.',

            v_trx_docno, BTRIM(v_new_status);

    END IF;



    /* Untuk dokumen FINAL, pastikan seluruh detail transaksi berstatus F. */

    IF v_new_status = 'F' THEN

        UPDATE sc_trx.proformadtl d

           SET status = 'F'

         WHERE BTRIM(d.docno) = BTRIM(v_trx_docno)

           AND COALESCE(BTRIM(d.status), '') IN ('', 'E', 'I');

    END IF;



    -- Bersihkan draft temporary (dokumen sudah dipindahkan ke sc_trx)
    DELETE FROM sc_tmp.proformadtl
     WHERE BTRIM(docno) = BTRIM(OLD.docno)
       AND COALESCE(BTRIM(inputby), '') = COALESCE(BTRIM(v_inputby), '');

    DELETE FROM sc_tmp.proforma
     WHERE BTRIM(docno) = BTRIM(OLD.docno)
       AND idurut = v_idurut;

    RETURN NEW;
END;
$function$;


-- ----------------------------------------------------------------------------
-- 5. FUNGSI TRIGGER HEADER TRX (log approve / disapprove / print / revisi)
--    sc_trx.tr_proforma()
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_trx.tr_proforma()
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

    -- ============================ D -> F (Finalize Draft) ===============
    IF OLD.status = 'D' AND NEW.status = 'F' THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'U',
            v_inputby, v_client_ip, v_inputby
        );
        RETURN NEW;
    END IF;

    -- ============================ D -> C (Cancel Draft) =================
    IF OLD.status = 'D' AND NEW.status = 'C' THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'C',
            v_inputby, v_client_ip, v_inputby
        );
        RETURN NEW;
    END IF;

    -- ============================ F -> C (Cancel Final) =================
    IF OLD.status = 'F' AND NEW.status = 'C' THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'C',
            v_inputby, v_client_ip, v_inputby
        );
        RETURN NEW;
    END IF;

    -- ============================ F/D -> A (APPROVE) ====================
    IF NEW.status = 'A' AND OLD.status IN ('D', 'F') THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'A',
            v_inputby, v_client_ip, v_inputby
        );
        RETURN NEW;
    END IF;

    -- ============================ A -> D (DISAPPROVE) ===================
    IF OLD.status = 'A' AND NEW.status = 'D' THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'D',
            v_inputby, v_client_ip, v_inputby
        );
        RETURN NEW;
    END IF;

    -- ============================ A/F -> P (CETAK / PRINT) ==============
    IF NEW.status = 'P' AND OLD.status IN ('A', 'F') THEN
        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'P',
            v_inputby, v_client_ip, v_inputby
        );
        RETURN NEW;
    END IF;


    -- ============================ D/F/P -> E (REVISI) ===================
    -- PENTING: JANGAN hapus sc_trx. Cukup COPY ke sc_tmp.
    IF NEW.status = 'E' AND OLD.status IN ('D', 'F', 'P') THEN

        DELETE FROM sc_tmp.proformadtl WHERE BTRIM(docno) = BTRIM(NEW.docno);
        DELETE FROM sc_tmp.proforma     WHERE BTRIM(docno) = BTRIM(NEW.docno);

        INSERT INTO sc_tmp.proforma (
            idurut_view, docno, invmode, docnopjo, docnodo, docnoso, idrev,
            rolejob, docdate, pono, podate, jnsinvoice, doctype,
            kdcustomer, nmcustomer, cust, address, phone, fax,
            alamatcustomer, gradecustomer,
            kdcustomerdeliv, nmcustomerdeliv, alamatcustomerdeliv,
            customerdestination, customerdestination_addr,
            trader, trader_addr, enduser, enduser_addr,
            cabang, pemohon, kdsalesman,
            facrisk, shipper, consignee, shippingmark, notifyparty,
            paymentmethod, bank, carabayar, jthtempo,
            idtax, isinclusive, isopenprice, currcode, kurs,
            grosssales, downpayment, netsales, taxbasis, vat, pph22,
            dpp, jumlahpajak, total, ttlprice,
            nmbank, alamatbank, kodeposbank, accname, accno, swiftcode,
            description, keterangan, brand, size, qty, pembayaran, pengiriman,
            expdate, ketentuan, status, jurnalno,
            inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, docnotmp
        )
        SELECT
            COALESCE(h.idurut_view, h.idurut),
            h.docno, h.invmode, h.docnopjo, h.docnodo, h.docnoso, h.idrev,
            h.rolejob, h.docdate, h.pono, h.podate, h.jnsinvoice, h.doctype,
            h.kdcustomer, h.nmcustomer, h.cust, h.address, h.phone, h.fax,
            h.alamatcustomer, h.gradecustomer,
            h.kdcustomerdeliv, h.nmcustomerdeliv, h.alamatcustomerdeliv,
            h.customerdestination, h.customerdestination_addr,
            h.trader, h.trader_addr, h.enduser, h.enduser_addr,
            h.cabang, h.pemohon, h.kdsalesman,
            h.facrisk, h.shipper, h.consignee, h.shippingmark, h.notifyparty,
            h.paymentmethod, h.bank, h.carabayar, h.jthtempo,
            h.idtax, h.isinclusive, h.isopenprice, h.currcode, h.kurs,
            h.grosssales, h.downpayment, h.netsales, h.taxbasis, h.vat, h.pph22,
            h.dpp, h.jumlahpajak, h.total, h.ttlprice,
            h.nmbank, h.alamatbank, h.kodeposbank, h.accname, h.accno, h.swiftcode,
            h.description, h.keterangan, h.brand, h.size, h.qty, h.pembayaran, h.pengiriman,
            h.expdate, h.ketentuan, 'E', h.jurnalno,
            h.inputby, h.inputdate, h.updateby, h.updatedate,
            h.printby, h.printdate, COALESCE(h.printcount, 0),
            h.docno
        FROM sc_trx.proforma h
        WHERE BTRIM(h.docno) = BTRIM(NEW.docno);

        IF NOT FOUND THEN
            RAISE EXCEPTION
                'Header transaksi Proforma tidak ditemukan saat revisi ->E: %',
                NEW.docno;
        END IF;

        INSERT INTO sc_tmp.proformadtl (
            idurut_view, docno, invmode,
            docnopjo, idurutpjo, uniqueidpjo, uniqueid,
            docnoso, idrev, idurutso, uniqueidso,
            docnodo, idurutdo, uniqueiddo,
            idbarangref, nmbarangref, idbarang, nmbarang,
            idprincipal, idgudang, idspec, unit,
            qtyref, hargasatuanref,
            qty, harga, hargasatuan, multidisc, discount,
            usdmt, exchange, nilai, amount,
            idtax, currcode, kurs, nilaikonversi, nilaipajak, qtyretur,
            stokakhir, bomdesc, description,
            status, inputby, inputdate, updateby, updatedate,
            doctype, docnotmp
        )
        SELECT
            ROW_NUMBER() OVER (
                ORDER BY COALESCE(d.idurut_view, d.idurut), d.idurut
            )::INTEGER,
            NEW.docno, d.invmode,
            d.docnopjo, d.idurutpjo, d.uniqueidpjo, d.uniqueid,
            d.docnoso, d.idrev, d.idurutso, d.uniqueidso,
            d.docnodo, d.idurutdo, d.uniqueiddo,
            d.idbarangref, d.nmbarangref, d.idbarang, d.nmbarang,
            d.idprincipal, d.idgudang, d.idspec, d.unit,
            d.qtyref, d.hargasatuanref,
            d.qty, d.harga, d.hargasatuan, d.multidisc, d.discount,
            d.usdmt, d.exchange, d.nilai, d.amount,
            d.idtax, d.currcode, d.kurs, d.nilaikonversi, d.nilaipajak, COALESCE(d.qtyretur, 0),
            d.stokakhir, d.bomdesc, d.description,
            COALESCE(d.status, 'F'), d.inputby, d.inputdate, d.updateby, d.updatedate,
            COALESCE(d.doctype, 'SALES'), NEW.docno
        FROM sc_trx.proformadtl d
        WHERE BTRIM(d.docno) = BTRIM(NEW.docno);

        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.S', 'I.S.A.3', 'U',
            v_inputby, v_client_ip, v_inputby
        );
    END IF;

    RETURN NEW;
END;
$function$;


-- ----------------------------------------------------------------------------
-- 6. TRIGGER AUDIT APPROVAL (BEFORE UPDATE)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_trx.tr_proforma_approval_audit()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_actor TEXT;
BEGIN
    IF NEW.status IS NOT DISTINCT FROM OLD.status THEN
        RETURN NEW;
    END IF;

    v_actor := COALESCE(NULLIF(BTRIM(COALESCE(NEW.updateby, '')), ''), NEW.inputby);

    -- F/D -> A : APPROVED
    IF NEW.status = 'A' AND OLD.status IN ('D', 'F') THEN
        NEW.approvedby      := v_actor;
        NEW.approveddate    := now();
        NEW.disapprovedby   := NULL;
        NEW.disapproveddate := NULL;

    -- A -> D : DISAPPROVED
    ELSIF NEW.status = 'D' AND OLD.status = 'A' THEN
        NEW.disapprovedby   := v_actor;
        NEW.disapproveddate := now();
        NEW.approvedby      := NULL;
        NEW.approveddate    := NULL;

    -- D/F/P -> E : mulai revisi baru -> approval lama tidak berlaku
    ELSIF NEW.status = 'E' AND OLD.status IN ('D', 'F', 'P') THEN
        NEW.revno           := COALESCE(OLD.revno, 0) + 1;
        NEW.approvedby      := NULL;
        NEW.approveddate    := NULL;
        NEW.disapprovedby   := NULL;
        NEW.disapproveddate := NULL;
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tr_proforma_approval_audit ON sc_trx.proforma;
CREATE TRIGGER tr_proforma_approval_audit
    BEFORE UPDATE ON sc_trx.proforma
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_proforma_approval_audit();

-- Pastikan trigger utama tetap terpasang (idempotent)
DROP TRIGGER IF EXISTS tr_proforma_finalize ON sc_tmp.proforma;
CREATE TRIGGER tr_proforma_finalize
    AFTER UPDATE ON sc_tmp.proforma
    FOR EACH ROW
    EXECUTE FUNCTION sc_tmp.tr_proforma_finalize();

DROP TRIGGER IF EXISTS tr_proforma ON sc_trx.proforma;
CREATE TRIGGER tr_proforma
    AFTER UPDATE ON sc_trx.proforma
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_proforma();

COMMIT;

-- ----------------------------------------------------------------------------
-- 7. VERIFIKASI (jalankan setelah COMMIT)
-- ----------------------------------------------------------------------------
-- 7a. Kolom audit
-- SELECT column_name, data_type
--   FROM information_schema.columns
--  WHERE table_schema='sc_trx' AND table_name='proforma'
--    AND column_name IN ('approvedby','approveddate','disapprovedby','disapproveddate','revno')
--  ORDER BY column_name;

-- 7b. Trigger terpasang
-- SELECT c.relname AS tabel, t.tgname, pg_get_triggerdef(t.oid) AS definisi
--   FROM pg_trigger t
--   JOIN pg_class c ON c.oid = t.tgrelid
--   JOIN pg_namespace n ON n.oid = c.relnamespace
--  WHERE n.nspname IN ('sc_tmp','sc_trx')
--    AND c.relname IN ('proforma','proformadtl')
--    AND NOT t.tgisinternal
--  ORDER BY 1,2;

-- 7c. Dokumen final yang detailnya masih E/I (idealnya kosong setelah 3a)
-- SELECT h.docno, h.status AS status_header, d.status AS status_detail, COUNT(*) AS jml
--   FROM sc_trx.proforma h
--   JOIN sc_trx.proformadtl d ON BTRIM(d.docno) = BTRIM(h.docno)
--  WHERE BTRIM(h.status) IN ('F','A','P')
--    AND COALESCE(BTRIM(d.status), '') IN ('', 'E', 'I')
--  GROUP BY h.docno, h.status, d.status
--  ORDER BY h.docno;

-- 7d. Jejak approval
-- SELECT docno, status, approvedby, approveddate, disapprovedby, disapproveddate, revno
--   FROM sc_trx.proforma
--  ORDER BY docno;

-- ============================================================================
-- SELESAI
-- ============================================================================

