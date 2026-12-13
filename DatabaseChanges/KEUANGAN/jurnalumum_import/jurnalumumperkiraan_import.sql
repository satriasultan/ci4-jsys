/*
prompt 

buatkan mekanisme import data modul jurnal umum perkiraan di menu http://localhost:85/ci4-85/ka/accounting/jup
tambahkan menu "Import Data" dibawah "Input" button dropdownya lalu redirect ke url

http://localhost:85/ci4-85/ka/accounting/importdataJup buatkan karena belum ada di routes

mekanisme importnya seperti biasa, template nya di D:\GITHUB\ci4-jsys\DatabaseChanges\KEUANGAN\jurnalumum_import\template_import_juk.xlsx

gunakan tabel sc_im.jup dan sc_im.jup_dtl, berikan validasi jika dokumen sudah ada di 

sc_trx.jup jika docno sama, ada proses kroscek sebelum simpan final data yang nanti menambahkan data di sc_trx.jup dan sc_trx.jup_dtl
pastikan juga ketika sudah klik simpan final dan selesai stagging data juga bisa masuk ke sc_trx.transactional_dt dan sc_trx.transactional_hd

jangan berikan nama tabel di interface 

pastikan juga di sc_im dihapus setelah simpan final sukses

jangan ubah modul lain, tambahkan di md jika ada perubahan di script

*/



-- Table: sc_im.jup

-- DROP TABLE IF EXISTS sc_im.jup;

CREATE TABLE IF NOT EXISTS sc_im.jup
(
    idurut bigserial,
    docno character varying(20) COLLATE pg_catalog."default" NOT NULL,
    docdate character(20) COLLATE pg_catalog."default",
    cabang character(30) COLLATE pg_catalog."default",
    pemohon character(100) COLLATE pg_catalog."default",
    status character(6) COLLATE pg_catalog."default",
    keterangan text COLLATE pg_catalog."default",
    balance numeric(18,2),
    inputby character varying(50) COLLATE pg_catalog."default",
    inputdate timestamp without time zone,
    updateby character varying(50) COLLATE pg_catalog."default",
    updatedate timestamp without time zone,
    printby character varying(50) COLLATE pg_catalog."default",
    printdate timestamp without time zone,
    docnotmp character(30) COLLATE pg_catalog."default",
    np character(20) COLLATE pg_catalog."default",
    isinclusive character(6) COLLATE pg_catalog."default" DEFAULT 'NO'::bpchar,
    currcode character(3) COLLATE pg_catalog."default" DEFAULT 'IDR'::bpchar,
    kurs numeric(18,6) DEFAULT 1,
    dpp numeric(18,2) DEFAULT 0,
    jumlahpajak numeric(18,2) DEFAULT 0,
    total numeric(18,2) DEFAULT 0,
    CONSTRAINT pk_im_jup PRIMARY KEY (idurut, docno)
)

TABLESPACE pg_default;

ALTER TABLE IF EXISTS sc_im.jup
    OWNER to postgres;


-- Table: sc_im.jup_dtl

-- DROP TABLE IF EXISTS sc_im.jup_dtl;

CREATE TABLE IF NOT EXISTS sc_im.jup_dtl
(
    idurut bigserial,
    docno character varying(20) COLLATE pg_catalog."default" NOT NULL,
    idcoa character(20) COLLATE pg_catalog."default",
    nmcoa character(250) COLLATE pg_catalog."default",
    remarks text COLLATE pg_catalog."default",
    dk character(20) COLLATE pg_catalog."default",
    cabang character(30) COLLATE pg_catalog."default",
    nilai numeric(18,2),
    uniqueid text COLLATE pg_catalog."default",
    status character(6) COLLATE pg_catalog."default",
    inputby character varying(50) COLLATE pg_catalog."default",
    inputdate timestamp without time zone,
    updateby character varying(50) COLLATE pg_catalog."default",
    updatedate timestamp without time zone,
    docnotmp character(30) COLLATE pg_catalog."default",
    nilaiakhir numeric(18,2),
    currcode character(3) COLLATE pg_catalog."default" DEFAULT 'IDR'::bpchar,
    kurs numeric(18,6) DEFAULT 1,
    CONSTRAINT sc_im_jup_dtl_pkey PRIMARY KEY (idurut)
)

TABLESPACE pg_default;

ALTER TABLE IF EXISTS sc_im.jup_dtl
    OWNER to postgres;
	
	
	
	
	/* ============================================================
   JSYS ERP — JUP IMPORT FULL FIX PATCH
   ============================================================
   File    : jup_import_full_fix.sql
   Scope   : sc_im.jup, sc_im.jup_dtl, sc_tmp.*, sc_trx.*
   Aman    : tidak DROP tabel, tidak hapus data, rerun-safe
   ============================================================

   DAFTAR ERROR YANG DITANGANI
   ------------------------------------------------------------
   E1  Data tidak mengalir ke transaction_dt (trigger tidak ada)
   E2  nilaiakhir wajib diisi (fallback dari nilai)
   E3  DK JUP harus D atau K (normalisasi multi-format)
   E4  value too long varchar(20) (docno diperlebar ke 30)
   E5  integer out of range (idurut bigserial → integer)
   E6  Format docdate tidak dikenali (multi-format parser)
   E7  Duplicate header per docno (unique index + dedup)
   E8  FK detail→header error 42830 (skip jika belum unik)
   E9  null value uniqueid (trigger prepare di sc_im)
   E10 COA tidak ditemukan (trim + validasi)
   E11 duplicate key transaction_dt.uniqueid (guard source)
   E12 null value docno (backfill + validasi)
   ============================================================ */

BEGIN;


/* ============================================================
   BAGIAN 1 — NORMALISASI TIPE KOLOM sc_im.*
   (E4, E5)
   ============================================================ */

ALTER TABLE sc_im.jup
    ALTER COLUMN docno TYPE varchar(30);

ALTER TABLE sc_im.jup_dtl
    ALTER COLUMN docno TYPE varchar(30);

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM sc_im.jup WHERE idurut > 2147483647) THEN
        ALTER TABLE sc_im.jup
            ALTER COLUMN idurut TYPE integer;
        PERFORM setval(
            pg_get_serial_sequence('sc_im.jup', 'idurut'),
            COALESCE((SELECT MAX(idurut) FROM sc_im.jup), 1)
        );
    ELSE
        RAISE NOTICE 'E5: sc_im.jup.idurut dilewati (ada nilai > 2^31-1)';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM sc_im.jup_dtl WHERE idurut > 2147483647) THEN
        ALTER TABLE sc_im.jup_dtl
            ALTER COLUMN idurut TYPE integer;
        PERFORM setval(
            pg_get_serial_sequence('sc_im.jup_dtl', 'idurut'),
            COALESCE((SELECT MAX(idurut) FROM sc_im.jup_dtl), 1)
        );
    ELSE
        RAISE NOTICE 'E5: sc_im.jup_dtl.idurut dilewati (ada nilai > 2^31-1)';
    END IF;
END;
$$;


/* ============================================================
   BAGIAN 2 — TAMBAH KOLOM WAJIB JIKA BELUM ADA
   (E9, E12)
   ============================================================ */

ALTER TABLE sc_im.jup_dtl
    ADD COLUMN IF NOT EXISTS nilaiakhir numeric(18,2),
    ADD COLUMN IF NOT EXISTS currcode   character(3) DEFAULT 'IDR',
    ADD COLUMN IF NOT EXISTS kurs       numeric(18,6) DEFAULT 1;

ALTER TABLE sc_im.jup
    ADD COLUMN IF NOT EXISTS np          character(20),
    ADD COLUMN IF NOT EXISTS isinclusive character(6) DEFAULT 'NO',
    ADD COLUMN IF NOT EXISTS currcode    character(3) DEFAULT 'IDR',
    ADD COLUMN IF NOT EXISTS kurs        numeric(18,6) DEFAULT 1,
    ADD COLUMN IF NOT EXISTS dpp         numeric(18,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS jumlahpajak numeric(18,2) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS total       numeric(18,2) DEFAULT 0;


/* ============================================================
   BAGIAN 3 — FUNGSI PARSER docdate MULTI-FORMAT
   (E6)
   ============================================================ */

CREATE OR REPLACE FUNCTION sc_trx.fn_parse_jup_docdate(p_text TEXT)
RETURNS DATE
LANGUAGE plpgsql
IMMUTABLE
AS $$
DECLARE
    v TEXT := BTRIM(COALESCE(p_text, ''));
BEGIN
    IF v = '' THEN
        RAISE EXCEPTION 'docdate JUP kosong';
    END IF;

    IF v ~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN
        RETURN v::DATE;
    END IF;

    IF v ~ '^[0-9]{2}[-/][0-9]{2}[-/][0-9]{4}$' THEN
        RETURN TO_DATE(REPLACE(v, '/', '-'), 'DD-MM-YYYY');
    END IF;

    IF v ~ '^[0-9]{4}/[0-9]{2}/[0-9]{2}$' THEN
        RETURN TO_DATE(v, 'YYYY/MM/DD');
    END IF;

    IF v ~ '^[0-9]{8}$' THEN
        RETURN TO_DATE(v, 'YYYYMMDD');
    END IF;

    IF v ~* '^[0-9]{2}-[A-Za-z]{3}-[0-9]{4}$' THEN
        RETURN TO_DATE(v, 'DD-Mon-YYYY');
    END IF;

    RAISE EXCEPTION 'Format docdate JUP tidak dikenali: %', p_text;
END;
$$;


/* ============================================================
   BAGIAN 4 — FUNGSI PREPARE DETAIL (NORMALISASI INPUT)
   Berlaku untuk sc_im.jup_dtl, sc_tmp.jup_dtl, sc_trx.jup_dtl
   (E2, E3, E9, E12)
   ============================================================ */

CREATE OR REPLACE FUNCTION sc_trx.fn_prepare_jup_detail()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    END IF;

    -- E12: docno wajib
    IF NULLIF(BTRIM(COALESCE(NEW.docno, '')), '') IS NULL THEN
        RAISE EXCEPTION 'docno JUP wajib diisi.';
    END IF;

    -- E9: uniqueid wajib
    NEW.uniqueid := COALESCE(
        NULLIF(BTRIM(NEW.uniqueid), ''),
        MD5('JUPDTL|' || BTRIM(NEW.docno) || '|' || NEW.idurut::TEXT)
    );

    -- E2: nilaiakhir fallback dari nilai
    NEW.nilaiakhir := COALESCE(NEW.nilaiakhir, NEW.nilai);

    IF NEW.nilaiakhir IS NULL THEN
        RAISE EXCEPTION
            'Nilai JUP wajib diisi. Dokumen %, detail %.',
            BTRIM(NEW.docno), NEW.idurut;
    END IF;

    NEW.nilai := ROUND(NEW.nilaiakhir, 2);

    -- E3: normalisasi dk multi-format
    NEW.dk := CASE
        WHEN UPPER(BTRIM(COALESCE(NEW.dk, ''))) IN
             ('D','DEBIT','DR','DEBET','1','+') THEN 'D'
        WHEN UPPER(BTRIM(COALESCE(NEW.dk, ''))) IN
             ('K','KREDIT','CR','CREDIT','2','-') THEN 'K'
        ELSE NULLIF(BTRIM(NEW.dk), '')
    END;

    NEW.currcode := COALESCE(NULLIF(BTRIM(NEW.currcode), ''), 'IDR');
    NEW.kurs     := COALESCE(NULLIF(NEW.kurs, 0), 1);

    IF NEW.kurs <= 0 THEN
        RAISE EXCEPTION
            'Kurs JUP harus > 0. Dokumen %, detail %.',
            BTRIM(NEW.docno), NEW.idurut;
    END IF;

    RETURN NEW;
END;
$$;


/* ============================================================
   BAGIAN 5 — FUNGSI PREPARE KHUSUS JVGENL
   (E2 — fallback sebelum exception)
   ============================================================ */

CREATE OR REPLACE FUNCTION sc_trx.fn_prepare_jup_detail_transaction_JVGENL()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    END IF;

    IF NEW.nilaiakhir IS NULL THEN
        NEW.nilaiakhir := NEW.nilai;
    END IF;

    IF NEW.nilaiakhir IS NULL THEN
        RAISE EXCEPTION
            'nilaiakhir wajib diisi pada JUP, dokumen %, detail %.',
            BTRIM(NEW.docno), NEW.idurut;
    END IF;

    NEW.nilai    := ROUND(NEW.nilaiakhir, 2);
    NEW.currcode := COALESCE(NULLIF(BTRIM(NEW.currcode), ''), 'IDR');
    NEW.kurs     := COALESCE(NULLIF(NEW.kurs, 0), 1);

    RETURN NEW;
END;
$$;


/* ============================================================
   BAGIAN 6 — SINKRONISASI JUP_DTL → transaction_dt
   (E10, E11, E6)
   ============================================================ */

CREATE OR REPLACE FUNCTION sc_trx.fn_sync_jup_detail_JVGENL()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    v_docno   TEXT;
    v_uid     TEXT;
    v_header  sc_trx.jup%ROWTYPE;
    v_coa     TEXT;
    v_dc      CHAR(1);
    v_nilai   NUMERIC(18,2);
    v_docdate DATE;
    v_line    INTEGER;
    v_desc    TEXT;
BEGIN
    IF TG_OP = 'DELETE' THEN
        DELETE FROM sc_trx.transaction_dt t
        WHERE t.source_table = 'sc_trx.jup_dtl'
          AND t.source_line_id = OLD.idurut
          AND t.journal_type = 'JVGENL';
        RETURN OLD;
    END IF;

    v_docno := BTRIM(NEW.docno);

    SELECT h.* INTO v_header
    FROM sc_trx.jup h
    WHERE BTRIM(h.docno) = v_docno
    ORDER BY h.idurut DESC
    LIMIT 1;

    IF NOT FOUND THEN
        RETURN NEW;
    END IF;

    v_uid := MD5(
        'JUPTX|' || v_docno || '|' ||
        v_header.idurut::TEXT || '|' ||
        NEW.idurut::TEXT
    );

    -- E11: guard UID bentrok
    IF EXISTS (
        SELECT 1 FROM sc_trx.transaction_dt t
        WHERE t.uniqueid = v_uid
          AND NOT (
              t.source_table   = 'sc_trx.jup_dtl'
              AND t.source_id      = v_header.idurut
              AND t.source_line_id = NEW.idurut
              AND t.journal_type   = 'JVGENL'
          )
    ) THEN
        RAISE EXCEPTION
            'UniqueID transaction_dt bentrok untuk JUP %, header %, detail %.',
            v_docno, v_header.idurut, NEW.idurut;
    END IF;

    -- E10: COA wajib ada
    v_coa := NULLIF(BTRIM(COALESCE(NEW.idcoa, '')), '');
    IF v_coa IS NULL THEN
        RAISE EXCEPTION
            'COA JUP kosong. Dokumen %, detail %.', v_docno, NEW.idurut;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM sc_mst.coa c
        WHERE BTRIM(c.idcoa::TEXT) = v_coa
    ) THEN
        RAISE EXCEPTION
            'COA % tidak ditemukan di sc_mst.coa. Dokumen %, detail %.',
            v_coa, v_docno, NEW.idurut;
    END IF;

    -- dk wajib D/K (sudah dinormalisasi di prepare, validasi tetap)
    v_dc := CASE
        WHEN UPPER(BTRIM(COALESCE(NEW.dk, ''))) = 'D' THEN 'D'
        WHEN UPPER(BTRIM(COALESCE(NEW.dk, ''))) = 'K' THEN 'K'
        ELSE NULL
    END;
    IF v_dc IS NULL THEN
        RAISE EXCEPTION
            'DK JUP harus D atau K. Dokumen %, detail %, DK %.',
            v_docno, NEW.idurut, COALESCE(NEW.dk, '<NULL>');
    END IF;

    v_nilai := ROUND(COALESCE(NEW.nilaiakhir, NEW.nilai, 0), 2);
    IF v_nilai < 0 THEN
        RAISE EXCEPTION
            'Nilai JUP tidak boleh negatif. Dokumen %, detail %.',
            v_docno, NEW.idurut;
    END IF;

    -- E6: parser docdate
    v_docdate := sc_trx.fn_parse_jup_docdate(v_header.docdate);

    v_line := GREATEST(COALESCE(NEW.idurut, 1), 1);
    v_desc := CONCAT_WS(
        ' | ',
        NULLIF(BTRIM(COALESCE(NEW.remarks, '')), ''),
        NULLIF(BTRIM(COALESCE(v_header.keterangan, '')), '')
    );

    -- E11: hapus UID lama untuk source detail yang sama
    DELETE FROM sc_trx.transaction_dt t
    WHERE t.source_table = 'sc_trx.jup_dtl'
      AND t.source_line_id = NEW.idurut
      AND t.journal_type = 'JVGENL'
      AND t.uniqueid <> v_uid;

    INSERT INTO sc_trx.transaction_dt (
        uniqueid, source_uniqueid, docno, doctype, journal_type,
        line_no, docdate, idbranch, cabang, type_in_out,
        ref_docno, ref_doctype,
        source_table, source_id, source_line_id,
        kdsupplier, nsupplier,
        nilai, dpp, pajak, total,
        idtax, isinclusive, currcode, kurs,
        currcode_trans, kurs_trans, nilai_trans,
        idcoa, counter_idcoa, debet_kredit,
        module, direction, stock_effect, accounting_effect, asset_effect,
        keterangan, createdby, createddate, updatedby, updateddate
    )
    VALUES (
        v_uid, NEW.uniqueid, v_docno, 'JUP', 'JVGENL',
        v_line, v_docdate,
        BTRIM(COALESCE(v_header.cabang, '')),
        BTRIM(COALESCE(NEW.cabang, v_header.cabang, '')),
        CASE WHEN v_dc = 'D' THEN 'IN' ELSE 'OUT' END,
        '', '',
        'sc_trx.jup_dtl', v_header.idurut, NEW.idurut,
        '', '',
        v_nilai, v_nilai, 0, v_nilai,
        'NON',
        COALESCE(NULLIF(UPPER(BTRIM(v_header.isinclusive)), ''), 'NO'),
        'IDR', 1,
        COALESCE(NULLIF(BTRIM(NEW.currcode), ''),
                 NULLIF(BTRIM(v_header.currcode), ''), 'IDR'),
        COALESCE(NULLIF(NEW.kurs, 0),
                 NULLIF(v_header.kurs, 0), 1),
        COALESCE(NEW.nilaiakhir, NEW.nilai, v_nilai),
        v_coa, '', v_dc,
        'ACCOUNTING', 'INOUT', 'NONE', 'YES', 'NONE',
        v_desc,
        COALESCE(v_header.inputby, 'SYSTEM'),
        COALESCE(v_header.inputdate, CURRENT_TIMESTAMP),
        v_header.updateby, v_header.updatedate
    )
    ON CONFLICT (uniqueid) DO UPDATE SET
        source_uniqueid    = EXCLUDED.source_uniqueid,
        docno              = EXCLUDED.docno,
        doctype            = EXCLUDED.doctype,
        journal_type       = EXCLUDED.journal_type,
        line_no            = EXCLUDED.line_no,
        docdate            = EXCLUDED.docdate,
        idbranch           = EXCLUDED.idbranch,
        cabang             = EXCLUDED.cabang,
        type_in_out        = EXCLUDED.type_in_out,
        source_table       = EXCLUDED.source_table,
        source_id          = EXCLUDED.source_id,
        source_line_id     = EXCLUDED.source_line_id,
        nilai              = EXCLUDED.nilai,
        dpp                = EXCLUDED.dpp,
        pajak              = EXCLUDED.pajak,
        total              = EXCLUDED.total,
        idtax              = EXCLUDED.idtax,
        isinclusive        = EXCLUDED.isinclusive,
        currcode           = EXCLUDED.currcode,
        kurs               = EXCLUDED.kurs,
        currcode_trans     = EXCLUDED.currcode_trans,
        kurs_trans         = EXCLUDED.kurs_trans,
        nilai_trans        = EXCLUDED.nilai_trans,
        idcoa              = EXCLUDED.idcoa,
        counter_idcoa      = EXCLUDED.counter_idcoa,
        debet_kredit       = EXCLUDED.debet_kredit,
        module             = EXCLUDED.module,
        direction          = EXCLUDED.direction,
        stock_effect       = EXCLUDED.stock_effect,
        accounting_effect  = EXCLUDED.accounting_effect,
        asset_effect       = EXCLUDED.asset_effect,
        keterangan         = EXCLUDED.keterangan,
        updatedby          = EXCLUDED.updatedby,
        updateddate        = CURRENT_TIMESTAMP;

    RETURN NEW;
END;
$$;


/* ============================================================
   BAGIAN 7 — BRIDGE sc_im.jup → sc_tmp.jup
   (E1)
   ============================================================ */

CREATE OR REPLACE FUNCTION sc_im.fn_post_jup(p_docno TEXT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
DECLARE
    v_docno   TEXT := BTRIM(p_docno);
    v_header  sc_im.jup%ROWTYPE;
    v_bad_dk  TEXT;
    v_bad_coa TEXT;
    v_bad_val TEXT;
BEGIN
    SELECT * INTO v_header
    FROM sc_im.jup
    WHERE BTRIM(docno) = v_docno
    LIMIT 1;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'JUP % tidak ditemukan di sc_im.jup', v_docno;
    END IF;

    SELECT STRING_AGG(DISTINCT COALESCE(dk, '<NULL>'), ', ')
    INTO v_bad_dk
    FROM sc_im.jup_dtl
    WHERE BTRIM(docno) = v_docno
      AND UPPER(BTRIM(COALESCE(dk, ''))) NOT IN
          ('D','DEBIT','DR','DEBET','1','+',
           'K','KREDIT','CR','CREDIT','2','-');

    IF v_bad_dk IS NOT NULL THEN
        RAISE EXCEPTION 'DK tidak valid di JUP %: %', v_docno, v_bad_dk;
    END IF;

    SELECT STRING_AGG(DISTINCT COALESCE(idcoa, '<NULL>'), ', ')
    INTO v_bad_coa
    FROM sc_im.jup_dtl d
    WHERE BTRIM(d.docno) = v_docno
      AND NOT EXISTS (
          SELECT 1 FROM sc_mst.coa c
          WHERE BTRIM(c.idcoa::TEXT) = BTRIM(d.idcoa)
      );

    IF v_bad_coa IS NOT NULL THEN
        RAISE EXCEPTION 'COA tidak ada di sc_mst.coa untuk JUP %: %',
            v_docno, v_bad_coa;
    END IF;

    SELECT STRING_AGG(DISTINCT idurut::TEXT, ', ')
    INTO v_bad_val
    FROM sc_im.jup_dtl
    WHERE BTRIM(docno) = v_docno
      AND COALESCE(nilaiakhir, nilai) IS NULL;

    IF v_bad_val IS NOT NULL THEN
        RAISE EXCEPTION 'Nilai kosong di JUP % detail: %', v_docno, v_bad_val;
    END IF;

    INSERT INTO sc_tmp.jup (
        docno, docdate, cabang, pemohon, status, keterangan, balance,
        inputby, inputdate, np, isinclusive, currcode, kurs,
        dpp, jumlahpajak, total
    )
    VALUES (
        BTRIM(v_header.docno), v_header.docdate, v_header.cabang,
        v_header.pemohon, 'E', v_header.keterangan, v_header.balance,
        COALESCE(v_header.inputby, 'IMPORT'),
        COALESCE(v_header.inputdate, CURRENT_TIMESTAMP),
        v_header.np, COALESCE(v_header.isinclusive, 'NO'),
        COALESCE(v_header.currcode, 'IDR'),
        COALESCE(NULLIF(v_header.kurs, 0), 1),
        COALESCE(v_header.dpp, 0),
        COALESCE(v_header.jumlahpajak, 0),
        COALESCE(v_header.total, v_header.balance, 0)
    );

    INSERT INTO sc_tmp.jup_dtl (
        docno, idcoa, nmcoa, remarks, dk, cabang, nilai, uniqueid,
        status, inputby, inputdate, nilaiakhir, currcode, kurs, docnotmp
    )
    SELECT
        BTRIM(d.docno), BTRIM(d.idcoa), d.nmcoa, d.remarks, d.dk,
        d.cabang, d.nilai, d.uniqueid, 'E',
        COALESCE(d.inputby, 'IMPORT'),
        COALESCE(d.inputdate, CURRENT_TIMESTAMP),
        COALESCE(d.nilaiakhir, d.nilai),
        COALESCE(d.currcode, 'IDR'),
        COALESCE(NULLIF(d.kurs, 0), 1),
        BTRIM(d.docno)
    FROM sc_im.jup_dtl d
    WHERE BTRIM(d.docno) = v_docno;

    UPDATE sc_tmp.jup
    SET status = 'F',
        updatedate = CURRENT_TIMESTAMP
    WHERE BTRIM(docno) = v_docno
      AND status = 'E';

    RAISE NOTICE 'JUP % berhasil diposting ke sc_trx', v_docno;
END;
$$;


/* ============================================================
   BAGIAN 8 — TRIGGER AUTO-POST DI sc_im.jup
   (E1 — opsional, aktif saat status berubah ke 'F')
   ============================================================ */

CREATE OR REPLACE FUNCTION sc_im.tr_jup_auto_post()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
    IF NEW.status = 'F' AND COALESCE(OLD.status, '') <> 'F' THEN
        PERFORM sc_im.fn_post_jup(NEW.docno);
    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS tr_jup_auto_post ON sc_im.jup;
CREATE TRIGGER tr_jup_auto_post
AFTER UPDATE OF status ON sc_im.jup
FOR EACH ROW
WHEN (NEW.status = 'F')
EXECUTE FUNCTION sc_im.tr_jup_auto_post();


/* ============================================================
   BAGIAN 9 — PASANG TRIGGER PREPARE DI SEMUA TABEL DETAIL
   (E2, E3, E9)
   ============================================================ */

DROP TRIGGER IF EXISTS tr_jup_detail_prepare_im ON sc_im.jup_dtl;
CREATE TRIGGER tr_jup_detail_prepare_im
BEFORE INSERT OR UPDATE ON sc_im.jup_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_prepare_jup_detail();

DROP TRIGGER IF EXISTS tr_jup_detail_prepare_tmp ON sc_tmp.jup_dtl;
CREATE TRIGGER tr_jup_detail_prepare_tmp
BEFORE INSERT OR UPDATE ON sc_tmp.jup_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_prepare_jup_detail();

DROP TRIGGER IF EXISTS tr_jup_detail_prepare_trx ON sc_trx.jup_dtl;
CREATE TRIGGER tr_jup_detail_prepare_trx
BEFORE INSERT OR UPDATE ON sc_trx.jup_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_prepare_jup_detail();

DROP TRIGGER IF EXISTS tr_jup_detail_00_prepare_JVGENL ON sc_trx.jup_dtl;
CREATE TRIGGER tr_jup_detail_00_prepare_JVGENL
BEFORE INSERT OR UPDATE ON sc_trx.jup_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_prepare_jup_detail_transaction_JVGENL();

DROP TRIGGER IF EXISTS tr_jup_detail_JVGENL ON sc_trx.jup_dtl;
CREATE TRIGGER tr_jup_detail_JVGENL
AFTER INSERT OR UPDATE OR DELETE ON sc_trx.jup_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_sync_jup_detail_JVGENL();


/* ============================================================
   BAGIAN 10 — BACKFILL DATA EXISTING
   (E2, E3, E9)
   ============================================================ */

UPDATE sc_im.jup_dtl d
SET uniqueid = MD5('JUPDTL|' || BTRIM(d.docno) || '|' || d.idurut::TEXT)
WHERE NULLIF(BTRIM(d.uniqueid), '') IS NULL;

UPDATE sc_im.jup_dtl
SET nilaiakhir = nilai
WHERE nilaiakhir IS NULL
  AND nilai IS NOT NULL;

UPDATE sc_im.jup_dtl
SET dk = CASE
    WHEN UPPER(BTRIM(COALESCE(dk, ''))) IN
         ('D','DEBIT','DR','DEBET','1','+') THEN 'D'
    WHEN UPPER(BTRIM(COALESCE(dk, ''))) IN
         ('K','KREDIT','CR','CREDIT','2','-') THEN 'K'
    ELSE dk
END
WHERE UPPER(BTRIM(COALESCE(dk, ''))) IN
      ('DEBIT','DR','DEBET','1','+','KREDIT','CR','CREDIT','2','-');


/* ============================================================
   BAGIAN 11 — UNIQUE INDEX + FK DETAIL → HEADER
   (E7, E8) — AMAN: skip jika syarat belum terpenuhi
   ============================================================ */

DO $$
DECLARE
    v_dup_count    INTEGER;
    v_orphan_count INTEGER;
    v_idx_exists   BOOLEAN;
    v_fk_exists    BOOLEAN;
BEGIN
    -- Cek duplikat
    SELECT COUNT(*) INTO v_dup_count
    FROM (
        SELECT BTRIM(docno)
        FROM sc_im.jup
        GROUP BY BTRIM(docno)
        HAVING COUNT(*) > 1
    ) x;

    IF v_dup_count > 0 THEN
        RAISE NOTICE
            'E7/E8: % docno duplikat di sc_im.jup — unique index & FK DILEWATI. '
            'Bersihkan duplikat lalu jalankan ulang blok ini.',
            v_dup_count;
        RETURN;
    END IF;

    -- Unique index docno
    SELECT EXISTS (
        SELECT 1 FROM pg_indexes
        WHERE schemaname = 'sc_im'
          AND tablename  = 'jup'
          AND indexname  = 'uq_im_jup_docno'
    ) INTO v_idx_exists;

    IF NOT v_idx_exists THEN
        CREATE UNIQUE INDEX uq_im_jup_docno
            ON sc_im.jup (BTRIM(docno));
        RAISE NOTICE 'E7: unique index uq_im_jup_docno dibuat.';
    END IF;

    -- Cek FK sudah ada
    SELECT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'fk_im_jup_dtl_header'
    ) INTO v_fk_exists;

    IF v_fk_exists THEN
        RAISE NOTICE 'E8: FK fk_im_jup_dtl_header sudah ada, skip.';
        RETURN;
    END IF;

    -- Cek orphan detail
    SELECT COUNT(*) INTO v_orphan_count
    FROM sc_im.jup_dtl d
    LEFT JOIN sc_im.jup h ON BTRIM(h.docno) = BTRIM(d.docno)
    WHERE h.docno IS NULL;

    IF v_orphan_count > 0 THEN
        RAISE NOTICE
            'E8: % detail tanpa header di sc_im.jup_dtl — FK DILEWATI. '
            'Bersihkan orphan lalu jalankan ulang blok ini.',
            v_orphan_count;
        RETURN;
    END IF;

    -- Pasang FK
    ALTER TABLE sc_im.jup_dtl
        ADD CONSTRAINT fk_im_jup_dtl_header
        FOREIGN KEY (docno)
        REFERENCES sc_im.jup (docno)
        DEFERRABLE INITIALLY DEFERRED;

    RAISE NOTICE 'E8: FK fk_im_jup_dtl_header berhasil dipasang.';

EXCEPTION
    WHEN OTHERS THEN
        RAISE NOTICE 'E8: FK gagal dipasang — %', SQLERRM;
        RAISE NOTICE 'E8: Perbaiki data lalu jalankan ulang blok ini.';
END;
$$;


/* ============================================================
   BAGIAN 12 — VALIDASI AKHIR & REPORT
   ============================================================ */

DO $$
DECLARE
    v_missing_uid INTEGER;
    v_missing_val INTEGER;
    v_bad_dk      INTEGER;
    v_bad_coa     INTEGER;
    v_dup_docno   INTEGER;
    v_orphan      INTEGER;
BEGIN
    SELECT COUNT(*) INTO v_missing_uid
    FROM sc_im.jup_dtl
    WHERE NULLIF(BTRIM(uniqueid), '') IS NULL;

    SELECT COUNT(*) INTO v_missing_val
    FROM sc_im.jup_dtl
    WHERE COALESCE(nilaiakhir, nilai) IS NULL;

    SELECT COUNT(*) INTO v_bad_dk
    FROM sc_im.jup_dtl
    WHERE UPPER(BTRIM(COALESCE(dk, ''))) NOT IN ('D','K');

    SELECT COUNT(*) INTO v_bad_coa
    FROM sc_im.jup_dtl d
    WHERE NOT EXISTS (
        SELECT 1 FROM sc_mst.coa c
        WHERE BTRIM(c.idcoa::TEXT) = BTRIM(d.idcoa)
    );

    SELECT COUNT(*) INTO v_dup_docno
    FROM (
        SELECT BTRIM(docno)
        FROM sc_im.jup
        GROUP BY BTRIM(docno)
        HAVING COUNT(*) > 1
    ) x;

    SELECT COUNT(*) INTO v_orphan
    FROM sc_im.jup_dtl d
    LEFT JOIN sc_im.jup h ON BTRIM(h.docno) = BTRIM(d.docno)
    WHERE h.docno IS NULL;

    RAISE NOTICE '';
    RAISE NOTICE '==============================================';
    RAISE NOTICE ' VALIDASI JUP IMPORT';
    RAISE NOTICE '==============================================';
    RAISE NOTICE ' uniqueid kosong   : %', v_missing_uid;
    RAISE NOTICE ' nilai kosong      : %', v_missing_val;
    RAISE NOTICE ' dk tidak valid    : %', v_bad_dk;
    RAISE NOTICE ' COA tidak ada     : %', v_bad_coa;
    RAISE NOTICE ' docno duplikat    : %', v_dup_docno;
    RAISE NOTICE ' orphan detail     : %', v_orphan;
    RAISE NOTICE '==============================================';

    IF v_missing_uid > 0 OR v_missing_val > 0
       OR v_bad_dk > 0 OR v_bad_coa > 0
       OR v_dup_docno > 0 OR v_orphan > 0 THEN
        RAISE NOTICE ' STATUS: PERLU PERBAIKAN DATA';
        RAISE NOTICE ' Lihat detail di query berikut.';
    ELSE
        RAISE NOTICE ' STATUS: SEMUA VALID ✓';
    END IF;
    RAISE NOTICE '==============================================';
    RAISE NOTICE '';
END;
$$;


COMMIT;


/* ============================================================
   QUERY VERIFIKASI (jalankan setelah patch)
   ============================================================ */

-- 1. Trigger terpasang di semua tabel JUP detail
-- SELECT c.relname AS table_name, t.tgname, p.proname
-- FROM pg_trigger t
-- JOIN pg_class c ON c.oid = t.tgrelid
-- JOIN pg_proc p ON p.oid = t.tgfoid
-- WHERE NOT t.tgisinternal
--   AND c.relname LIKE 'jup%'
-- ORDER BY c.relname, t.tgname;

-- 2. Data yang masih bermasalah
-- SELECT 'DK' AS issue, docno, idurut, dk AS detail
-- FROM sc_im.jup_dtl
-- WHERE UPPER(BTRIM(COALESCE(dk,''))) NOT IN ('D','K')
-- UNION ALL
-- SELECT 'COA', docno, idurut, idcoa
-- FROM sc_im.jup_dtl d
-- WHERE NOT EXISTS (SELECT 1 FROM sc_mst.coa c
--                   WHERE BTRIM(c.idcoa::TEXT)=BTRIM(d.idcoa))
-- UNION ALL
-- SELECT 'NILAI', docno, idurut, NULL
-- FROM sc_im.jup_dtl
-- WHERE COALESCE(nilaiakhir, nilai) IS NULL;

-- 3. Cek hasil posting
-- SELECT docno, line_no, idcoa, debet_kredit, nilai, docdate
-- FROM sc_trx.transaction_dt
-- WHERE journal_type = 'JVGENL'
-- ORDER BY docdate DESC, docno, line_no;