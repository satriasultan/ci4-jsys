/*
===============================================================================
JSYS ERP - PATCH lpb.sql
  - Precision NUMERIC(18,4) untuk qty/harga/nilai/pajak/diskon
  - Kurs -> NUMERIC(18,6)
  - Tambah kolom paymenttype CHAR(20), polokal CHAR(20)
    di header & detail (tmp & trx) mengacu pada po.sql

Target : PostgreSQL / schema sc_tmp & sc_trx
Safety :
  - Satu transaksi, error rollback seluruhnya.
  - Non-destruktif: ALTER COLUMN TYPE + ADD COLUMN IF NOT EXISTS.
  - View yang bergantung pada kolom target otomatis di-DROP & CREATE ulang.
  - Function lpb.sql TIDAK di-recompile (hanya INSERT...SELECT, otomatis cast).
  - Rerun-safe: kolom yang sudah sesuai di-skip.
===============================================================================
*/

BEGIN;

SET LOCAL lock_timeout = '30s';
SET LOCAL statement_timeout = '0';

SELECT pg_advisory_xact_lock(hashtext('JSYS_PATCH_LPB_PRECISION_AND_COLS'));

-------------------------------------------------------------------------------
-- 1. DEPENDENCY CHECK
-------------------------------------------------------------------------------
DO $$
DECLARE
    v_table TEXT;
BEGIN
    FOREACH v_table IN ARRAY ARRAY[
        'sc_tmp.lpb','sc_trx.lpb',
        'sc_tmp.lpb_dtl','sc_trx.lpb_dtl'
    ]
    LOOP
        IF to_regclass(v_table) IS NULL THEN
            RAISE EXCEPTION
                'PATCH DIBATALKAN: tabel % tidak ditemukan. Jalankan lpb.sql dulu.',
                v_table;
        END IF;
    END LOOP;
END;
$$;

-------------------------------------------------------------------------------
-- 2. ADD KOLOM BARU (paymenttype, polokal) -- SEBELUM ALTER TIPE
--    Agar view yang SELECT * otomatis ikut, urutan: add kolom dulu,
--    baru drop view, alter tipe, restore view.
-------------------------------------------------------------------------------
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb'), ('sc_trx','lpb'),
            ('sc_tmp','lpb_dtl'), ('sc_trx','lpb_dtl')
        ) AS x(schema_name, table_name)
    LOOP
        EXECUTE format(
            'ALTER TABLE %I.%I
             ADD COLUMN IF NOT EXISTS paymenttype CHAR(20),
             ADD COLUMN IF NOT EXISTS polokal     CHAR(20)',
            r.schema_name, r.table_name
        );
        RAISE NOTICE 'Kolom paymenttype/polokal siap: %.%',
            r.schema_name, r.table_name;
    END LOOP;
END;
$$;

-------------------------------------------------------------------------------
-- 3. DROP VIEW BERGANTUNG -> ALTER TIPE -> RESTORE VIEW
-------------------------------------------------------------------------------
DO $$
DECLARE
    r RECORD;

    v_view_schema TEXT;
    v_view_name   TEXT;
    v_view_def    TEXT;
    v_view_names  TEXT[] := ARRAY[]::TEXT[];
    v_view_defs   TEXT[] := ARRAY[]::TEXT[];

    v_type        TEXT;
    v_scale       INTEGER;
    v_count       INTEGER := 0;
    v_target_type TEXT;
    v_target_scale INTEGER;
BEGIN

    -- ============================================================
    -- FASE A: Deteksi & DROP view yang bergantung pada kolom target
    -- ============================================================
    FOR r IN
        SELECT DISTINCT
            n.nspname AS view_schema,
            c.relname AS view_name
        FROM pg_depend d
        JOIN pg_rewrite rw ON rw.oid = d.objid
        JOIN pg_class c ON c.oid = rw.ev_class
        JOIN pg_namespace n ON n.oid = c.relnamespace
        JOIN pg_class tbl ON tbl.oid = d.refobjid
        JOIN pg_namespace tnsp ON tnsp.oid = tbl.relnamespace
        JOIN pg_attribute a ON a.attrelid = tbl.oid AND a.attnum = d.refobjsubid
        WHERE d.classid = 'pg_rewrite'::regclass
          AND d.refclassid = 'pg_class'::regclass
          AND c.relkind = 'v'
          AND (
              (tnsp.nspname = 'sc_tmp' AND tbl.relname = 'lpb'
                  AND a.attname IN ('jthtempo','biayavol','biayavol2','kurs',
                                    'dpp','jumlahpajak','total'))
              OR
              (tnsp.nspname = 'sc_trx' AND tbl.relname = 'lpb'
                  AND a.attname IN ('jthtempo','biayavol','biayavol2','kurs',
                                    'dpp','jumlahpajak','total'))
              OR
              (tnsp.nspname = 'sc_tmp' AND tbl.relname = 'lpb_dtl'
                  AND a.attname IN ('qty','qtybonus','qtyretur',
                                    'harga','multidisc','volitem','biaya','biaya2',
                                    'nilai','nilaikonversi','nilaipajak',
                                    'totaldiscount','kurs'))
              OR
              (tnsp.nspname = 'sc_trx' AND tbl.relname = 'lpb_dtl'
                  AND a.attname IN ('qty','qtybonus','qtyretur',
                                    'harga','multidisc','volitem','biaya','biaya2',
                                    'nilai','nilaikonversi','nilaipajak',
                                    'totaldiscount','kurs'))
          )
    LOOP
        v_view_def := pg_get_viewdef(
            format('%I.%I', r.view_schema, r.view_name)::regclass, true
        );
        v_view_names := array_append(v_view_names,
            format('%I.%I', r.view_schema, r.view_name));
        v_view_defs := array_append(v_view_defs, v_view_def);

        RAISE NOTICE 'DROP view sementara: %',
            format('%I.%I', r.view_schema, r.view_name);
        EXECUTE format('DROP VIEW IF EXISTS %I.%I',
            r.view_schema, r.view_name);
    END LOOP;

    -- ============================================================
    -- FASE B: ALTER kolom ke tipe target
    -- ============================================================
    FOR r IN
        SELECT * FROM (VALUES
            -- HEADER TMP
            ('sc_tmp','lpb','jthtempo',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','biayavol',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','biayavol2',     'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','kurs',          'NUMERIC(18,6)', 6),
            ('sc_tmp','lpb','dpp',           'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','jumlahpajak',   'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','total',         'NUMERIC(18,4)', 4),

            -- HEADER TRX
            ('sc_trx','lpb','jthtempo',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','biayavol',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','biayavol2',     'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','kurs',          'NUMERIC(18,6)', 6),
            ('sc_trx','lpb','dpp',           'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','jumlahpajak',   'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','total',         'NUMERIC(18,4)', 4),

            -- DETAIL TMP
            ('sc_tmp','lpb_dtl','qty',           'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','qtybonus',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','qtyretur',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','harga',         'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','multidisc',     'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','volitem',       'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','biaya',         'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','biaya2',        'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','nilai',         'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','nilaikonversi', 'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','nilaipajak',    'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','totaldiscount', 'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','kurs',          'NUMERIC(18,6)', 6),

            -- DETAIL TRX
            ('sc_trx','lpb_dtl','qty',           'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','qtybonus',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','qtyretur',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','harga',         'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','multidisc',     'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','volitem',       'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','biaya',         'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','biaya2',        'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','nilai',         'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','nilaikonversi', 'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','nilaipajak',    'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','totaldiscount', 'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','kurs',          'NUMERIC(18,6)', 6)
        ) AS x(schema_name, table_name, column_name, target_type, target_scale)
    LOOP
        v_target_type  := r.target_type;
        v_target_scale := r.target_scale;

        SELECT c.data_type, c.numeric_scale
        INTO v_type, v_scale
        FROM information_schema.columns c
        WHERE c.table_schema = r.schema_name
          AND c.table_name   = r.table_name
          AND c.column_name  = r.column_name;

        IF v_type IS NULL THEN
            RAISE NOTICE 'Skip (kolom tidak ada): %.%.%',
                r.schema_name, r.table_name, r.column_name;
            CONTINUE;
        END IF;

        IF v_type <> 'numeric' THEN
            RAISE EXCEPTION
                'Kolom %.%.% bertipe %, bukan numeric.',
                r.schema_name, r.table_name, r.column_name, v_type;
        END IF;

        IF v_scale = v_target_scale THEN
            RAISE NOTICE 'Skip (sudah %): %.%.%',
                v_target_type, r.schema_name, r.table_name, r.column_name;
            CONTINUE;
        END IF;

        EXECUTE format(
            'ALTER TABLE %I.%I ALTER COLUMN %I TYPE %s USING %I::%s',
            r.schema_name, r.table_name, r.column_name,
            v_target_type, r.column_name, v_target_type
        );

        v_count := v_count + 1;
        RAISE NOTICE 'Altered: %.%.% -> %',
            r.schema_name, r.table_name, r.column_name, v_target_type;
    END LOOP;

    -- ============================================================
    -- FASE C: Restore semua view
    -- ============================================================
    FOR i IN 1 .. COALESCE(array_length(v_view_defs, 1), 0) LOOP
        EXECUTE format('CREATE OR REPLACE VIEW %s AS %s',
                       v_view_names[i], v_view_defs[i]);
        RAISE NOTICE 'View dipulihkan: %', v_view_names[i];
    END LOOP;

    RAISE NOTICE 'Total kolom diubah: %, view dipulihkan: %',
        v_count, COALESCE(array_length(v_view_defs, 1), 0);
END;
$$;

-------------------------------------------------------------------------------
-- 4. VALIDASI TIPE KOLOM
-------------------------------------------------------------------------------
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb','jthtempo',      18, 4),
            ('sc_tmp','lpb','biayavol',      18, 4),
            ('sc_tmp','lpb','biayavol2',     18, 4),
            ('sc_tmp','lpb','kurs',          18, 6),
            ('sc_tmp','lpb','dpp',           18, 4),
            ('sc_tmp','lpb','jumlahpajak',   18, 4),
            ('sc_tmp','lpb','total',         18, 4),
            ('sc_trx','lpb','jthtempo',      18, 4),
            ('sc_trx','lpb','biayavol',      18, 4),
            ('sc_trx','lpb','biayavol2',     18, 4),
            ('sc_trx','lpb','kurs',          18, 6),
            ('sc_trx','lpb','dpp',           18, 4),
            ('sc_trx','lpb','jumlahpajak',   18, 4),
            ('sc_trx','lpb','total',         18, 4),

            ('sc_tmp','lpb_dtl','qty',           18, 4),
            ('sc_tmp','lpb_dtl','qtybonus',      18, 4),
            ('sc_tmp','lpb_dtl','qtyretur',      18, 4),
            ('sc_tmp','lpb_dtl','harga',         18, 4),
            ('sc_tmp','lpb_dtl','multidisc',     18, 4),
            ('sc_tmp','lpb_dtl','volitem',       18, 4),
            ('sc_tmp','lpb_dtl','biaya',         18, 4),
            ('sc_tmp','lpb_dtl','biaya2',        18, 4),
            ('sc_tmp','lpb_dtl','nilai',         18, 4),
            ('sc_tmp','lpb_dtl','nilaikonversi', 18, 4),
            ('sc_tmp','lpb_dtl','nilaipajak',    18, 4),
            ('sc_tmp','lpb_dtl','totaldiscount', 18, 4),
            ('sc_tmp','lpb_dtl','kurs',          18, 6),

            ('sc_trx','lpb_dtl','qty',           18, 4),
            ('sc_trx','lpb_dtl','qtybonus',      18, 4),
            ('sc_trx','lpb_dtl','qtyretur',      18, 4),
            ('sc_trx','lpb_dtl','harga',         18, 4),
            ('sc_trx','lpb_dtl','multidisc',     18, 4),
            ('sc_trx','lpb_dtl','volitem',       18, 4),
            ('sc_trx','lpb_dtl','biaya',         18, 4),
            ('sc_trx','lpb_dtl','biaya2',        18, 4),
            ('sc_trx','lpb_dtl','nilai',         18, 4),
            ('sc_trx','lpb_dtl','nilaikonversi', 18, 4),
            ('sc_trx','lpb_dtl','nilaipajak',    18, 4),
            ('sc_trx','lpb_dtl','totaldiscount', 18, 4),
            ('sc_trx','lpb_dtl','kurs',          18, 6)
        ) AS x(schema_name, table_name, column_name, exp_precision, exp_scale)
    LOOP
        IF EXISTS (
            SELECT 1 FROM information_schema.columns c
            WHERE c.table_schema = r.schema_name
              AND c.table_name   = r.table_name
              AND c.column_name  = r.column_name
              AND (
                  c.data_type <> 'numeric'
                  OR c.numeric_precision <> r.exp_precision
                  OR c.numeric_scale     <> r.exp_scale
              )
        ) THEN
            RAISE EXCEPTION
                'Validasi gagal: %.%.% bukan NUMERIC(%,%)',
                r.schema_name, r.table_name, r.column_name,
                r.exp_precision, r.exp_scale;
        END IF;
    END LOOP;

    RAISE NOTICE 'Validasi tipe kolom: LULUS';
END;
$$;

-------------------------------------------------------------------------------
-- 5. VALIDASI KOLOM BARU (paymenttype, polokal) DI 4 TABEL
-------------------------------------------------------------------------------
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb'),
            ('sc_trx','lpb'),
            ('sc_tmp','lpb_dtl'),
            ('sc_trx','lpb_dtl')
        ) AS x(schema_name, table_name)
    LOOP
        IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = r.schema_name
              AND table_name   = r.table_name
              AND column_name  = 'paymenttype'
              AND data_type    = 'character'
              AND character_maximum_length = 20
        ) THEN
            RAISE EXCEPTION
                'Validasi gagal: %.%.paymenttype bukan CHAR(20)',
                r.schema_name, r.table_name;
        END IF;

        IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = r.schema_name
              AND table_name   = r.table_name
              AND column_name  = 'polokal'
              AND data_type    = 'character'
              AND character_maximum_length = 20
        ) THEN
            RAISE EXCEPTION
                'Validasi gagal: %.%.polokal bukan CHAR(20)',
                r.schema_name, r.table_name;
        END IF;
    END LOOP;

    RAISE NOTICE 'Validasi kolom paymenttype/polokal: LULUS';
END;
$$;

-------------------------------------------------------------------------------
-- 6. RESULT
-------------------------------------------------------------------------------
DO $$
BEGIN
    RAISE NOTICE '=============================================================';
    RAISE NOTICE 'PATCH lpb.sql BERHASIL';
    RAISE NOTICE 'qty/harga/nilai/dpp/pajak/total/biaya/diskon : 4 dec';
    RAISE NOTICE 'kurs                                          : 6 dec';
    RAISE NOTICE 'jthtempo                                      : 4 dec';
    RAISE NOTICE 'paymenttype, polokal CHAR(20)                 : ditambahkan';
    RAISE NOTICE '  -> sc_tmp.lpb, sc_trx.lpb';
    RAISE NOTICE '  -> sc_tmp.lpb_dtl, sc_trx.lpb_dtl';
    RAISE NOTICE '=============================================================';
END;
$$;

COMMIT;






/************************ LPB PATCH 2 *********************************************************/

-- ============================================================
-- LPB.SQL - FULL PATCH
-- (idurut_view + precision + paymenttype/polokal + trigger fix)
-- Target: PostgreSQL / schema sc_tmp & sc_trx
-- Sifat : Non-destruktif, idempotent, rerun-safe
-- Perubahan:
--   [A] Tambah kolom idurut_view INTEGER di lpb_dtl (tmp & trx)
--   [B] Trigger BEFORE INSERT auto-fill idurut_view = idurut
--   [C] Fix tr_lpb_finalize() & tr_lpb(): copy idurut_view di
--       semua INSERT ... SELECT lpb_dtl
--   [D] Patch precision numeric:
--         qty/harga/nilai/pajak/diskon/biaya/volitem -> 18,4
--         kurs                                        -> 18,6
--         jthtempo                                    -> 18,4
--       + auto drop/recreate view dependen
--   [E] Tambah paymenttype CHAR(20), polokal CHAR(20) di
--       sc_tmp.lpb, sc_trx.lpb, sc_tmp.lpb_dtl, sc_trx.lpb_dtl
--   [F] Backfill idurut_view + index ORDER BY
--   [G] Pastikan tr_lpb_dtl_transaction_dt() versi patch
--       (validasi master barang) tetap terpasang
-- ============================================================

BEGIN;

SET LOCAL lock_timeout = '30s';
SET LOCAL statement_timeout = '0';

SELECT pg_advisory_xact_lock(hashtext('JSYS_PATCH_LPB_IDURUT_VIEW_AND_PRECISION'));

-- ============================================================
-- 0. DEPENDENCY CHECK
-- ============================================================
DO $$
DECLARE
    v_table TEXT;
BEGIN
    FOREACH v_table IN ARRAY ARRAY[
        'sc_tmp.lpb','sc_trx.lpb',
        'sc_tmp.lpb_dtl','sc_trx.lpb_dtl'
    ]
    LOOP
        IF to_regclass(v_table) IS NULL THEN
            RAISE EXCEPTION
                'PATCH DIBATALKAN: tabel % tidak ditemukan. Jalankan lpb.sql dulu.',
                v_table;
        END IF;
    END LOOP;
END;
$$;

-- ============================================================
-- 1. [A] TAMBAH KOLOM idurut_view
-- ============================================================
ALTER TABLE sc_tmp.lpb_dtl
    ADD COLUMN IF NOT EXISTS idurut_view INTEGER;

ALTER TABLE sc_trx.lpb_dtl
    ADD COLUMN IF NOT EXISTS idurut_view INTEGER;

CREATE INDEX IF NOT EXISTS idx_tmp_lpb_dtl_view
    ON sc_tmp.lpb_dtl (docno, idurut_view);

CREATE INDEX IF NOT EXISTS idx_trx_lpb_dtl_view
    ON sc_trx.lpb_dtl (docno, idurut_view);

-- ============================================================
-- 2. [F] BACKFILL data lama
-- ============================================================
UPDATE sc_tmp.lpb_dtl SET idurut_view = idurut WHERE idurut_view IS NULL;
UPDATE sc_trx.lpb_dtl SET idurut_view = idurut WHERE idurut_view IS NULL;

-- ============================================================
-- 3. [B] TRIGGER AUTO-FILL idurut_view
-- ============================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_lpb_dtl_set_view()
RETURNS trigger
LANGUAGE plpgsql
AS $BODY$
BEGIN
    IF NEW.idurut_view IS NULL THEN
        NEW.idurut_view := NEW.idurut;
    END IF;
    RETURN NEW;
END;
$BODY$;

CREATE OR REPLACE FUNCTION sc_trx.tr_lpb_dtl_set_view()
RETURNS trigger
LANGUAGE plpgsql
AS $BODY$
BEGIN
    IF NEW.idurut_view IS NULL THEN
        NEW.idurut_view := NEW.idurut;
    END IF;
    RETURN NEW;
END;
$BODY$;

DROP TRIGGER IF EXISTS tr_lpb_dtl_set_view ON sc_tmp.lpb_dtl;
CREATE TRIGGER tr_lpb_dtl_set_view
    BEFORE INSERT ON sc_tmp.lpb_dtl
    FOR EACH ROW
    EXECUTE FUNCTION sc_tmp.tr_lpb_dtl_set_view();

DROP TRIGGER IF EXISTS tr_lpb_dtl_set_view ON sc_trx.lpb_dtl;
CREATE TRIGGER tr_lpb_dtl_set_view
    BEFORE INSERT ON sc_trx.lpb_dtl
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_lpb_dtl_set_view();

-- ============================================================
-- 4. [E] TAMBAH KOLOM paymenttype, polokal (header & detail)
-- ============================================================
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb'), ('sc_trx','lpb'),
            ('sc_tmp','lpb_dtl'), ('sc_trx','lpb_dtl')
        ) AS x(schema_name, table_name)
    LOOP
        EXECUTE format(
            'ALTER TABLE %I.%I
             ADD COLUMN IF NOT EXISTS paymenttype CHAR(20),
             ADD COLUMN IF NOT EXISTS polokal     CHAR(20)',
            r.schema_name, r.table_name
        );
        RAISE NOTICE 'Kolom paymenttype/polokal siap: %.%',
            r.schema_name, r.table_name;
    END LOOP;
END;
$$;

-- ============================================================
-- 5. [C] FIX FUNCTION: sc_tmp.tr_lpb_finalize()
--     Semua INSERT ... SELECT lpb_dtl ditambah idurut_view,
--     header ditambah paymenttype & polokal.
-- ============================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_lpb_finalize()
RETURNS trigger
LANGUAGE plpgsql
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

        -- INSERT HEADER (+ paymenttype, polokal)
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

        -- INSERT DETAIL (+ idurut_view, paymenttype, polokal)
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
            SELECT uniqueid, SUM(qty) as qty_used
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

    -- ===============================
    -- DOCNOTMP FLOW
    -- ===============================
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') <> '' THEN

        UPDATE sc_trx.po_dtl ppd
        SET qtylpb = COALESCE(ppd.qtylpb, 0) - pod_lama.qty_lpb_lama
        FROM (
            SELECT uniqueid, SUM(qty) as qty_lpb_lama
            FROM sc_trx.lpb_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
              AND inputby = NEW.inputby
              AND uniqueid IS NOT NULL AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod_lama
        WHERE ppd.uniqueid = pod_lama.uniqueid;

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

        UPDATE sc_trx.po_dtl ppd
        SET qtylpb = COALESCE(ppd.qtylpb, 0) + pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) as qty_used
            FROM sc_tmp.lpb_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
              AND inputby = v_inputby
              AND uniqueid IS NOT NULL AND uniqueid <> ''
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

-- ============================================================
-- 6. [C] FIX FUNCTION: sc_trx.tr_lpb()
-- ============================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_lpb()
    RETURNS trigger
    LANGUAGE 'plpgsql'
    COST 100
    VOLATILE NOT LEAKPROOF
AS $BODY$

DECLARE
    v_docno      TEXT;
    v_client_ip  TEXT;
    v_inputby    TEXT;
BEGIN
    v_docno   := rtrim(NEW.docno);
    v_inputby := NEW.inputby;
    v_client_ip := sc_log.fn_get_user_ip(v_inputby);

    PERFORM pg_advisory_xact_lock(hashtext(NEW.docno));

    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'C') THEN
        UPDATE sc_trx.po_dtl ppd
        SET qtylpb = COALESCE(ppd.qtylpb, 0) - pod.qty_used
        FROM (
            SELECT uniqueid, SUM(qty) as qty_used
            FROM sc_trx.lpb_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
              AND uniqueid IS NOT NULL AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        UPDATE sc_trx.po_dtl ppd
        SET status = CASE
            WHEN ppd.qty = COALESCE(ppd.qtylpb, 0) THEN 'LPB'
            ELSE 'F'
        END
        FROM sc_trx.lpb_dtl vd
        WHERE ppd.uniqueid = vd.uniqueid
          AND rtrim(vd.docno) = rtrim(NEW.docno);

        UPDATE sc_trx.po po
        SET status = CASE
            WHEN EXISTS (
                SELECT 1 FROM sc_trx.po_dtl ppd
                WHERE rtrim(ppd.docno) = rtrim(po.docno)
                  AND COALESCE(ppd.qtylpb, 0) > 0
            ) THEN 'LPB'
            ELSE 'P'
        END
        WHERE EXISTS (
            SELECT 1 FROM sc_trx.lpb_dtl vd
            WHERE rtrim(vd.docno) = rtrim(NEW.docno)
              AND vd.uniqueid IN (
                  SELECT uniqueid FROM sc_trx.po_dtl
                  WHERE rtrim(docno) = rtrim(po.docno)
              )
        );

        PERFORM sc_log.fn_log_transaction(
            NEW.docno, NULL, 'I.P', 'I.P.A.6', 'C',
            COALESCE(NEW.updateby, NEW.inputby),
            v_client_ip,
            COALESCE(NEW.updateby, NEW.inputby)
        );
    END IF;

    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'E') THEN
        -- Insert into lpb_dtl (+ idurut_view, paymenttype, polokal)
        INSERT INTO sc_tmp.lpb_dtl
        (idurut, docno, docnopo, idbarang, capexno, uniqueid, uniqueidpo, uniqueidlpb,
         nmbarang, idprincipal, idgudang, volitem, biaya, biaya2, unit, qty,
         harga, nilai, descriptionpo, descriptionpp, multidisc,
         inputby, inputdate, status, updateby, updatedate, docnotmp,
         idtax, currcode, kurs, nilaikonversi, nilaipajak,
         qtyretur, idhistory_price, multidisctype, totaldiscount, batch,
         etd, etdnotes, idurut_view, paymenttype, polokal)
        SELECT
            idurut, NEW.docno, docnopo, idbarang, capexno, uniqueid, uniqueidpo, uniqueidlpb,
            nmbarang, idprincipal, idgudang, volitem, biaya, biaya2, unit, qty,
            harga, nilai, descriptionpo, descriptionpp, multidisc,
            inputby, inputdate, status, updateby, updatedate, NEW.docno,
            idtax, currcode, kurs, nilaikonversi, nilaipajak,
            qtyretur, idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view, paymenttype, polokal
        FROM sc_trx.lpb_dtl
        WHERE docno = NEW.docno;

        INSERT INTO sc_tmp.lpb
        (idurut, docno, cabang, docdate, pemohon, kdsupplier,
         nmsupplier, alamatsupplier, jthtempo,
         biayavol, biayavol2, nosj, nofaktur,
         idtax, isinclusive, currcode, kurs, dpp,
         jumlahpajak, total,
         keterangan, status, inputby, inputdate, updateby, updatedate,
         printby, printdate, printcount, docnotmp,
         paymenttype, polokal)
        SELECT
            idurut, NEW.docno, cabang, docdate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, jthtempo,
            biayavol, biayavol2, nosj, nofaktur,
            idtax, isinclusive, currcode, kurs, dpp,
            jumlahpajak, total,
            keterangan, status, inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, NEW.docno,
            paymenttype, polokal
        FROM sc_trx.lpb
        WHERE docno = NEW.docno;
    END IF;

    RETURN NEW;
END;
$BODY$;

ALTER FUNCTION sc_trx.tr_lpb() OWNER TO postgres;

-- ============================================================
-- 7. [D] PATCH PRECISION (drop/recreate view dependen otomatis)
-- ============================================================
DO $$
DECLARE
    r RECORD;

    v_view_schema TEXT;
    v_view_name   TEXT;
    v_view_def    TEXT;
    v_view_names  TEXT[] := ARRAY[]::TEXT[];
    v_view_defs   TEXT[] := ARRAY[]::TEXT[];

    v_type        TEXT;
    v_scale       INTEGER;
    v_count       INTEGER := 0;
    v_target_type TEXT;
    v_target_scale INTEGER;
BEGIN

    -- FASE A: deteksi & drop view dependen
    FOR r IN
        SELECT DISTINCT
            n.nspname AS view_schema,
            c.relname AS view_name
        FROM pg_depend d
        JOIN pg_rewrite rw ON rw.oid = d.objid
        JOIN pg_class c ON c.oid = rw.ev_class
        JOIN pg_namespace n ON n.oid = c.relnamespace
        JOIN pg_class tbl ON tbl.oid = d.refobjid
        JOIN pg_namespace tnsp ON tnsp.oid = tbl.relnamespace
        JOIN pg_attribute a ON a.attrelid = tbl.oid AND a.attnum = d.refobjsubid
        WHERE d.classid = 'pg_rewrite'::regclass
          AND d.refclassid = 'pg_class'::regclass
          AND c.relkind = 'v'
          AND (
              (tnsp.nspname = 'sc_tmp' AND tbl.relname = 'lpb'
                  AND a.attname IN ('jthtempo','biayavol','biayavol2','kurs',
                                    'dpp','jumlahpajak','total'))
              OR
              (tnsp.nspname = 'sc_trx' AND tbl.relname = 'lpb'
                  AND a.attname IN ('jthtempo','biayavol','biayavol2','kurs',
                                    'dpp','jumlahpajak','total'))
              OR
              (tnsp.nspname = 'sc_tmp' AND tbl.relname = 'lpb_dtl'
                  AND a.attname IN ('qty','qtybonus','qtyretur',
                                    'harga','multidisc','volitem','biaya','biaya2',
                                    'nilai','nilaikonversi','nilaipajak',
                                    'totaldiscount','kurs'))
              OR
              (tnsp.nspname = 'sc_trx' AND tbl.relname = 'lpb_dtl'
                  AND a.attname IN ('qty','qtybonus','qtyretur',
                                    'harga','multidisc','volitem','biaya','biaya2',
                                    'nilai','nilaikonversi','nilaipajak',
                                    'totaldiscount','kurs'))
          )
    LOOP
        v_view_def := pg_get_viewdef(
            format('%I.%I', r.view_schema, r.view_name)::regclass, true
        );
        v_view_names := array_append(v_view_names,
            format('%I.%I', r.view_schema, r.view_name));
        v_view_defs := array_append(v_view_defs, v_view_def);

        RAISE NOTICE 'DROP view sementara: %',
            format('%I.%I', r.view_schema, r.view_name);
        EXECUTE format('DROP VIEW IF EXISTS %I.%I',
            r.view_schema, r.view_name);
    END LOOP;

    -- FASE B: ALTER kolom
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb','jthtempo',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','biayavol',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','biayavol2',     'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','kurs',          'NUMERIC(18,6)', 6),
            ('sc_tmp','lpb','dpp',           'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','jumlahpajak',   'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb','total',         'NUMERIC(18,4)', 4),

            ('sc_trx','lpb','jthtempo',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','biayavol',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','biayavol2',     'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','kurs',          'NUMERIC(18,6)', 6),
            ('sc_trx','lpb','dpp',           'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','jumlahpajak',   'NUMERIC(18,4)', 4),
            ('sc_trx','lpb','total',         'NUMERIC(18,4)', 4),

            ('sc_tmp','lpb_dtl','qty',           'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','qtybonus',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','qtyretur',      'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','harga',         'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','multidisc',     'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','volitem',       'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','biaya',         'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','biaya2',        'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','nilai',         'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','nilaikonversi', 'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','nilaipajak',    'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','totaldiscount', 'NUMERIC(18,4)', 4),
            ('sc_tmp','lpb_dtl','kurs',          'NUMERIC(18,6)', 6),

            ('sc_trx','lpb_dtl','qty',           'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','qtybonus',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','qtyretur',      'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','harga',         'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','multidisc',     'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','volitem',       'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','biaya',         'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','biaya2',        'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','nilai',         'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','nilaikonversi', 'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','nilaipajak',    'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','totaldiscount', 'NUMERIC(18,4)', 4),
            ('sc_trx','lpb_dtl','kurs',          'NUMERIC(18,6)', 6)
        ) AS x(schema_name, table_name, column_name, target_type, target_scale)
    LOOP
        v_target_type  := r.target_type;
        v_target_scale := r.target_scale;

        SELECT c.data_type, c.numeric_scale
        INTO v_type, v_scale
        FROM information_schema.columns c
        WHERE c.table_schema = r.schema_name
          AND c.table_name   = r.table_name
          AND c.column_name  = r.column_name;

        IF v_type IS NULL THEN
            RAISE NOTICE 'Skip (kolom tidak ada): %.%.%',
                r.schema_name, r.table_name, r.column_name;
            CONTINUE;
        END IF;

        IF v_type <> 'numeric' THEN
            RAISE EXCEPTION
                'Kolom %.%.% bertipe %, bukan numeric.',
                r.schema_name, r.table_name, r.column_name, v_type;
        END IF;

        IF v_scale = v_target_scale THEN
            RAISE NOTICE 'Skip (sudah %): %.%.%',
                v_target_type, r.schema_name, r.table_name, r.column_name;
            CONTINUE;
        END IF;

        EXECUTE format(
            'ALTER TABLE %I.%I ALTER COLUMN %I TYPE %s USING %I::%s',
            r.schema_name, r.table_name, r.column_name,
            v_target_type, r.column_name, v_target_type
        );

        v_count := v_count + 1;
        RAISE NOTICE 'Altered: %.%.% -> %',
            r.schema_name, r.table_name, r.column_name, v_target_type;
    END LOOP;

    -- FASE C: restore view
    FOR i IN 1 .. COALESCE(array_length(v_view_defs, 1), 0) LOOP
        EXECUTE format('CREATE OR REPLACE VIEW %s AS %s',
                       v_view_names[i], v_view_defs[i]);
        RAISE NOTICE 'View dipulihkan: %', v_view_names[i];
    END LOOP;

    RAISE NOTICE 'Total kolom diubah: %, view dipulihkan: %',
        v_count, COALESCE(array_length(v_view_defs, 1), 0);
END;
$$;

-- ============================================================
-- 8. [G] PASTIKAN tr_lpb_dtl_transaction_dt() versi PATCH
--     (validasi master barang) tetap terpasang
--     — fungsi ini tidak memakai idurut_view, jadi tidak berubah
-- ============================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_lpb_dtl_transaction_dt()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $BODY$
DECLARE
    v_docno       TEXT;
    v_tx_uniqueid TEXT;
    v_header      sc_trx.lpb%ROWTYPE;
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF NULLIF(BTRIM(OLD.uniqueid), '') IS NOT NULL THEN
            DELETE FROM sc_trx.transaction_dt
            WHERE uniqueid = md5('LPB|GRNREC|' || BTRIM(OLD.docno) || '|' || BTRIM(OLD.uniqueid));

            DELETE FROM sc_trx.transaction_dt
            WHERE BTRIM(source_uniqueid) = BTRIM(OLD.uniqueid)
              AND BTRIM(docno) = BTRIM(OLD.docno)
              AND BTRIM(doctype) = 'GR'
              AND BTRIM(journal_type) = 'GRNREC';
        END IF;
        RETURN OLD;
    END IF;

    IF NULLIF(BTRIM(NEW.uniqueid), '') IS NULL THEN
        RAISE EXCEPTION
            'LPB detail % tidak mempunyai uniqueid PO. Transaction_dt tidak dapat dibuat.',
            BTRIM(NEW.docno);
    END IF;

    v_docno := BTRIM(NEW.docno);

    -- PATCH: validasi master barang
    IF NOT EXISTS
    (
        SELECT 1
        FROM sc_mst.mbarang b
        WHERE BTRIM(to_jsonb(b)->>'idbarang')
              = BTRIM(COALESCE(NEW.idbarang, ''))
          AND NULLIF(BTRIM(to_jsonb(b)->>'idgroup'), '') IS NOT NULL
    )
    THEN
        RAISE EXCEPTION
            'Barang % pada LPB % tidak ditemukan di sc_mst.mbarang atau idgroup kosong. Transaction_dt dibatalkan.',
            BTRIM(COALESCE(NEW.idbarang, '')),
            v_docno;
    END IF;

    SELECT h.* INTO v_header
    FROM sc_trx.lpb h
    WHERE BTRIM(h.docno) = v_docno
    LIMIT 1;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'Header LPB % tidak ditemukan saat membuat transaction_dt.',
            v_docno;
    END IF;

    v_tx_uniqueid := md5('LPB|GRNREC|' || v_docno || '|' || BTRIM(NEW.uniqueid));

    DELETE FROM sc_trx.transaction_dt WHERE uniqueid = v_tx_uniqueid;

    INSERT INTO sc_trx.transaction_dt
    (
        uniqueid, source_uniqueid, docno, doctype, journal_type, line_no, docdate,
        idbranch, cabang, type_in_out,
        ref_docno, ref_doctype,
        source_table, source_id, source_line_id,
        kdsupplier, nsupplier,
        idbarang, namabarang, idunit,
        idarea, warehouse, bin, batch, lotno,
        qty, harga, bruto, discount, nilai, dpp, pajak, total,
        idtax, isinclusive, currcode, kurs,
        keterangan, createdby, createddate
    )
    VALUES
    (
        v_tx_uniqueid, BTRIM(NEW.uniqueid),
        v_docno, 'GR', 'GRNREC',
        GREATEST(COALESCE(NEW.idurut, 1), 1),
        v_header.docdate,
        COALESCE(BTRIM(v_header.cabang), ''),
        COALESCE(BTRIM(v_header.cabang), ''),
        'IN',
        COALESCE(BTRIM(NEW.docnopo), ''), 'PO',
        'sc_trx.lpb_dtl', NEW.idurut, NEW.idurut,
        COALESCE(BTRIM(v_header.kdsupplier), ''),
        COALESCE(BTRIM(v_header.nmsupplier), ''),
        COALESCE(BTRIM(NEW.idbarang), ''),
        COALESCE(BTRIM(NEW.nmbarang), ''),
        COALESCE(BTRIM(NEW.unit), ''),
        '', COALESCE(BTRIM(NEW.idgudang), ''), '',
        COALESCE(BTRIM(NEW.batch), ''), '',
        COALESCE(NEW.qty, 0),
        COALESCE(NEW.harga, 0),
        COALESCE(NEW.harga, 0) * COALESCE(NEW.qty, 0),
        COALESCE(NEW.totaldiscount, 0),
        COALESCE(NULLIF(NEW.nilaikonversi, 0), COALESCE(NEW.nilai, 0)),
        COALESCE(NULLIF(NEW.nilaikonversi, 0), COALESCE(NEW.nilai, 0)),
        COALESCE(NEW.nilaipajak, 0),
        COALESCE(NULLIF(NEW.nilaikonversi, 0), COALESCE(NEW.nilai, 0))
            + COALESCE(NEW.nilaipajak, 0),
        COALESCE(NULLIF(BTRIM(NEW.idtax), ''), NULLIF(BTRIM(v_header.idtax), ''), 'NON'),
        COALESCE(NULLIF(BTRIM(v_header.isinclusive), ''), 'NO'),
        COALESCE(NULLIF(BTRIM(NEW.currcode), ''), NULLIF(BTRIM(v_header.currcode), ''), 'IDR'),
        COALESCE(NULLIF(NEW.kurs, 0), NULLIF(v_header.kurs, 0), 1),
        COALESCE(
            NULLIF(BTRIM(NEW.descriptionpp), ''),
            NULLIF(BTRIM(NEW.descriptionpo), ''),
            'LPB ' || v_docno
        ),
        COALESCE(BTRIM(NEW.inputby), BTRIM(v_header.inputby), ''),
        COALESCE(NEW.inputdate, v_header.inputdate, CURRENT_TIMESTAMP)
    );

    RETURN NEW;
END;
$BODY$;

ALTER FUNCTION sc_trx.tr_lpb_dtl_transaction_dt() OWNER TO postgres;

DROP TRIGGER IF EXISTS tr_lpb_dtl_transaction_dt ON sc_trx.lpb_dtl;
CREATE TRIGGER tr_lpb_dtl_transaction_dt
    AFTER INSERT OR DELETE
    ON sc_trx.lpb_dtl
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_lpb_dtl_transaction_dt();

-- ============================================================
-- 9. VALIDASI
-- ============================================================
DO $$
DECLARE
    v_ok INT;
    r    RECORD;
BEGIN
    -- idurut_view harus ada di kedua tabel
    SELECT count(*) INTO v_ok
    FROM information_schema.columns
    WHERE table_name = 'lpb_dtl'
      AND column_name = 'idurut_view'
      AND table_schema IN ('sc_tmp','sc_trx');

    IF v_ok <> 2 THEN
        RAISE EXCEPTION 'Kolom idurut_view tidak lengkap (found=%)', v_ok;
    END IF;

    -- Trigger auto-fill ada
    SELECT count(*) INTO v_ok
    FROM information_schema.triggers
    WHERE trigger_name = 'tr_lpb_dtl_set_view';

    IF v_ok < 2 THEN
        RAISE EXCEPTION 'Trigger tr_lpb_dtl_set_view tidak lengkap (found=%)', v_ok;
    END IF;

    -- Function finalize & tr_lpb memuat idurut_view
    IF pg_get_functiondef('sc_tmp.tr_lpb_finalize()'::regprocedure)
       NOT LIKE '%idurut_view%' THEN
        RAISE EXCEPTION 'sc_tmp.tr_lpb_finalize() belum memuat idurut_view';
    END IF;

    IF pg_get_functiondef('sc_trx.tr_lpb()'::regprocedure)
       NOT LIKE '%idurut_view%' THEN
        RAISE EXCEPTION 'sc_trx.tr_lpb() belum memuat idurut_view';
    END IF;

    -- paymenttype & polokal harus ada di 4 tabel
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb'), ('sc_trx','lpb'),
            ('sc_tmp','lpb_dtl'), ('sc_trx','lpb_dtl')
        ) AS x(schema_name, table_name)
    LOOP
        IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = r.schema_name
              AND table_name   = r.table_name
              AND column_name  = 'paymenttype'
              AND data_type    = 'character'
              AND character_maximum_length = 20
        ) THEN
            RAISE EXCEPTION 'Validasi gagal: %.%.paymenttype bukan CHAR(20)',
                r.schema_name, r.table_name;
        END IF;

        IF NOT EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = r.schema_name
              AND table_name   = r.table_name
              AND column_name  = 'polokal'
              AND data_type    = 'character'
              AND character_maximum_length = 20
        ) THEN
            RAISE EXCEPTION 'Validasi gagal: %.%.polokal bukan CHAR(20)',
                r.schema_name, r.table_name;
        END IF;
    END LOOP;

    RAISE NOTICE 'Validasi idurut_view + trigger + paymenttype/polokal: LULUS';
END;
$$;

-- ============================================================
-- 10. VALIDASI PRECISION
-- ============================================================
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT * FROM (VALUES
            ('sc_tmp','lpb','jthtempo',      18, 4),
            ('sc_tmp','lpb','biayavol',      18, 4),
            ('sc_tmp','lpb','biayavol2',     18, 4),
            ('sc_tmp','lpb','kurs',          18, 6),
            ('sc_tmp','lpb','dpp',           18, 4),
            ('sc_tmp','lpb','jumlahpajak',   18, 4),
            ('sc_tmp','lpb','total',         18, 4),
            ('sc_trx','lpb','jthtempo',      18, 4),
            ('sc_trx','lpb','biayavol',      18, 4),
            ('sc_trx','lpb','biayavol2',     18, 4),
            ('sc_trx','lpb','kurs',          18, 6),
            ('sc_trx','lpb','dpp',           18, 4),
            ('sc_trx','lpb','jumlahpajak',   18, 4),
            ('sc_trx','lpb','total',         18, 4),

            ('sc_tmp','lpb_dtl','qty',           18, 4),
            ('sc_tmp','lpb_dtl','qtybonus',      18, 4),
            ('sc_tmp','lpb_dtl','qtyretur',      18, 4),
            ('sc_tmp','lpb_dtl','harga',         18, 4),
            ('sc_tmp','lpb_dtl','multidisc',     18, 4),
            ('sc_tmp','lpb_dtl','volitem',       18, 4),
            ('sc_tmp','lpb_dtl','biaya',         18, 4),
            ('sc_tmp','lpb_dtl','biaya2',        18, 4),
            ('sc_tmp','lpb_dtl','nilai',         18, 4),
            ('sc_tmp','lpb_dtl','nilaikonversi', 18, 4),
            ('sc_tmp','lpb_dtl','nilaipajak',    18, 4),
            ('sc_tmp','lpb_dtl','totaldiscount', 18, 4),
            ('sc_tmp','lpb_dtl','kurs',          18, 6),

            ('sc_trx','lpb_dtl','qty',           18, 4),
            ('sc_trx','lpb_dtl','qtybonus',      18, 4),
            ('sc_trx','lpb_dtl','qtyretur',      18, 4),
            ('sc_trx','lpb_dtl','harga',         18, 4),
            ('sc_trx','lpb_dtl','multidisc',     18, 4),
            ('sc_trx','lpb_dtl','volitem',       18, 4),
            ('sc_trx','lpb_dtl','biaya',         18, 4),
            ('sc_trx','lpb_dtl','biaya2',        18, 4),
            ('sc_trx','lpb_dtl','nilai',         18, 4),
            ('sc_trx','lpb_dtl','nilaikonversi', 18, 4),
            ('sc_trx','lpb_dtl','nilaipajak',    18, 4),
            ('sc_trx','lpb_dtl','totaldiscount', 18, 4),
            ('sc_trx','lpb_dtl','kurs',          18, 6)
        ) AS x(schema_name, table_name, column_name, exp_precision, exp_scale)
    LOOP
        IF EXISTS (
            SELECT 1 FROM information_schema.columns c
            WHERE c.table_schema = r.schema_name
              AND c.table_name   = r.table_name
              AND c.column_name  = r.column_name
              AND (
                  c.data_type <> 'numeric'
                  OR c.numeric_precision <> r.exp_precision
                  OR c.numeric_scale     <> r.exp_scale
              )
        ) THEN
            RAISE EXCEPTION
                'Validasi precision gagal: %.%.% bukan NUMERIC(%,%)',
                r.schema_name, r.table_name, r.column_name,
                r.exp_precision, r.exp_scale;
        END IF;
    END LOOP;

    RAISE NOTICE 'Validasi precision: LULUS';
END;
$$;

-- ============================================================
-- 11. RESULT
-- ============================================================
DO $$
BEGIN
    RAISE NOTICE '=============================================================';
    RAISE NOTICE 'PATCH LPB (idurut_view + precision + paymenttype) BERHASIL';
    RAISE NOTICE '  - idurut_view            : sc_tmp.lpb_dtl, sc_trx.lpb_dtl';
    RAISE NOTICE '  - Auto-fill              : tr_lpb_dtl_set_view';
    RAISE NOTICE '  - Trigger finalize/edit  : ikut copy idurut_view,';
    RAISE NOTICE '                             paymenttype, polokal';
    RAISE NOTICE '  - Precision              : qty/harga/nilai/dpp/pajak/';
    RAISE NOTICE '                             total/biaya/diskon/volitem=18,4';
    RAISE NOTICE '                             kurs=18,6 ; jthtempo=18,4';
    RAISE NOTICE '  - paymenttype, polokal   : CHAR(20) di 4 tabel';
    RAISE NOTICE '  - transaction_dt         : versi patch (validasi master';
    RAISE NOTICE '                             barang) tetap terpasang';
    RAISE NOTICE '=============================================================';
END;
$$;

COMMIT;

-- ============================================================
-- POST-RUN INSPECTION (opsional)
-- ============================================================
-- SELECT table_schema, table_name, column_name, data_type
-- FROM information_schema.columns
-- WHERE table_schema IN ('sc_tmp','sc_trx')
--   AND table_name = 'lpb_dtl'
--   AND column_name = 'idurut_view';

-- SELECT table_schema, table_name, column_name, data_type, character_maximum_length
-- FROM information_schema.columns
-- WHERE table_schema IN ('sc_tmp','sc_trx')
--   AND table_name IN ('lpb','lpb_dtl')
--   AND column_name IN ('paymenttype','polokal')
-- ORDER BY table_schema, table_name, column_name;

-- SELECT event_object_schema, event_object_table, trigger_name
-- FROM information_schema.triggers
-- WHERE trigger_name IN (
--     'tr_lpb_finalize','tr_lpb',
--     'tr_lpb_dtl_set_uniqueidlpb',
--     'tr_lpb_dtl_set_view',
--     'tr_lpb_dtl_transaction_dt')
-- ORDER BY trigger_name;