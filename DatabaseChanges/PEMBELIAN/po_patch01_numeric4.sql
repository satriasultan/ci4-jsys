/*
===============================================================================
JSYS ERP - PATCH PRECISION FOR po.sql
Target : PostgreSQL / schema sc_tmp & sc_trx
Purpose:
  - qty, harga, nilai, dpp, pajak, total, diskon, konversi, qtylpb/qtyvoid
    -> NUMERIC(18,4)
  - kurs -> NUMERIC(18,6)  (exchange rate harus 6 desimal)
  - jthtempo -> NUMERIC(18,4)
Safety:
  - Satu transaksi; error rollback seluruh patch.
  - Non-destruktif: hanya ALTER COLUMN TYPE.
  - View yang bergantung pada kolom target otomatis di-DROP dan
    di-CREATE ulang di dalam transaksi yang sama.
  - Tidak mengubah function/trigger po.sql (hanya tipe kolom).
  - Rerun-safe: kolom yang sudah 18,4 di-skip.
===============================================================================
*/

BEGIN;

SET LOCAL lock_timeout = '30s';
SET LOCAL statement_timeout = '0';

SELECT pg_advisory_xact_lock(hashtext('JSYS_PATCH_PO_PRECISION'));

-------------------------------------------------------------------------------
-- 1. DEPENDENCY CHECK
-------------------------------------------------------------------------------
DO $$
DECLARE
    v_table TEXT;
BEGIN
    FOREACH v_table IN ARRAY ARRAY[
        'sc_tmp.po',
        'sc_trx.po',
        'sc_tmp.po_dtl',
        'sc_trx.po_dtl'
    ]
    LOOP
        IF to_regclass(v_table) IS NULL THEN
            RAISE EXCEPTION
                'PATCH DIBATALKAN: tabel % tidak ditemukan. Jalankan po.sql dulu.',
                v_table;
        END IF;
    END LOOP;
END;
$$;

-------------------------------------------------------------------------------
-- 2. DROP VIEW YANG BERGANTUNG (AUTO-DETECT) LALU ALTER COLUMN LALU RE-CREATE
-------------------------------------------------------------------------------
DO $$
DECLARE
    -- Daftar kolom target: (schema, table, column, tipe_target)
    r RECORD;

    -- Simpan view yang bergantung
    v_view_schema TEXT;
    v_view_name   TEXT;
    v_view_def    TEXT;
    v_view_names  TEXT[] := ARRAY[]::TEXT[];
    v_view_defs   TEXT[] := ARRAY[]::TEXT[];

    v_type        TEXT;
    v_scale       INTEGER;
    v_count       INTEGER := 0;
    v_target_type TEXT;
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
              (tnsp.nspname = 'sc_tmp' AND tbl.relname IN ('po','po_dtl')
                  AND a.attname IN ('jthtempo','kurs','dpp','jumlahpajak','total'))
              OR
              (tnsp.nspname = 'sc_trx' AND tbl.relname IN ('po','po_dtl')
                  AND a.attname IN ('jthtempo','kurs','dpp','jumlahpajak','total'))
          )
    LOOP
        v_view_def := pg_get_viewdef(
            format('%I.%I', r.view_schema, r.view_name)::regclass, true
        );
        v_view_names := array_append(v_view_names, format('%I.%I', r.view_schema, r.view_name));
        v_view_defs  := array_append(v_view_defs, v_view_def);

        RAISE NOTICE 'DROP view sementara: %', format('%I.%I', r.view_schema, r.view_name);
        EXECUTE format('DROP VIEW IF EXISTS %I.%I', r.view_schema, r.view_name);
    END LOOP;

    -- ============================================================
    -- FASE B: ALTER kolom
    -- ============================================================
    FOR r IN
        SELECT *
        FROM (VALUES
            -- HEADER TMP
            ('sc_tmp', 'po', 'jthtempo',      'NUMERIC(18,4)'),
            ('sc_tmp', 'po', 'kurs',          'NUMERIC(18,6)'),
            ('sc_tmp', 'po', 'dpp',           'NUMERIC(18,4)'),
            ('sc_tmp', 'po', 'jumlahpajak',   'NUMERIC(18,4)'),
            ('sc_tmp', 'po', 'total',         'NUMERIC(18,4)'),

            -- HEADER TRX
            ('sc_trx', 'po', 'jthtempo',      'NUMERIC(18,4)'),
            ('sc_trx', 'po', 'kurs',          'NUMERIC(18,6)'),
            ('sc_trx', 'po', 'dpp',           'NUMERIC(18,4)'),
            ('sc_trx', 'po', 'jumlahpajak',   'NUMERIC(18,4)'),
            ('sc_trx', 'po', 'total',         'NUMERIC(18,4)'),

            -- DETAIL TMP
            ('sc_tmp', 'po_dtl', 'qty',           'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'qtybonus',      'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'harga',         'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'multidisc',     'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'nilai',         'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'kurs',          'NUMERIC(18,6)'),
            ('sc_tmp', 'po_dtl', 'nilaikonversi', 'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'nilaipajak',    'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'qtylpb',        'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'qtyvoid',       'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'totaldiscount', 'NUMERIC(18,4)'),

            -- DETAIL TRX
            ('sc_trx', 'po_dtl', 'qty',           'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'qtybonus',      'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'harga',         'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'multidisc',     'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'nilai',         'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'kurs',          'NUMERIC(18,6)'),
            ('sc_trx', 'po_dtl', 'nilaikonversi', 'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'nilaipajak',    'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'qtylpb',        'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'qtyvoid',       'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'totaldiscount', 'NUMERIC(18,4)')
        ) AS x(schema_name, table_name, column_name, target_type)
    LOOP
        v_target_type := r.target_type;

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

        -- Skip jika sudah sesuai target
        IF (v_target_type = 'NUMERIC(18,4)' AND v_scale = 4)
           OR (v_target_type = 'NUMERIC(18,6)' AND v_scale = 6) THEN
            RAISE NOTICE 'Skip (sudah sesuai): %.%.% = %',
                r.schema_name, r.table_name, r.column_name, v_target_type;
            CONTINUE;
        END IF;

        EXECUTE format(
            'ALTER TABLE %I.%I ALTER COLUMN %I TYPE %s USING %I::%s',
            r.schema_name, r.table_name, r.column_name,
            v_target_type,
            r.column_name, v_target_type
        );

        v_count := v_count + 1;
        RAISE NOTICE 'Altered: %.%.% -> %',
            r.schema_name, r.table_name, r.column_name, v_target_type;
    END LOOP;

    -- ============================================================
    -- FASE C: Re-CREATE semua view yang sebelumnya di-DROP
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
-- 3. VALIDASI TIPE AKHIR
-------------------------------------------------------------------------------
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT *
        FROM (VALUES
            ('sc_tmp', 'po', 'jthtempo',      18, 4),
            ('sc_tmp', 'po', 'kurs',          18, 6),
            ('sc_tmp', 'po', 'dpp',           18, 4),
            ('sc_tmp', 'po', 'jumlahpajak',   18, 4),
            ('sc_tmp', 'po', 'total',         18, 4),

            ('sc_trx', 'po', 'jthtempo',      18, 4),
            ('sc_trx', 'po', 'kurs',          18, 6),
            ('sc_trx', 'po', 'dpp',           18, 4),
            ('sc_trx', 'po', 'jumlahpajak',   18, 4),
            ('sc_trx', 'po', 'total',         18, 4),

            ('sc_tmp', 'po_dtl', 'qty',           18, 4),
            ('sc_tmp', 'po_dtl', 'qtybonus',      18, 4),
            ('sc_tmp', 'po_dtl', 'harga',         18, 4),
            ('sc_tmp', 'po_dtl', 'multidisc',     18, 4),
            ('sc_tmp', 'po_dtl', 'nilai',         18, 4),
            ('sc_tmp', 'po_dtl', 'kurs',          18, 6),
            ('sc_tmp', 'po_dtl', 'nilaikonversi', 18, 4),
            ('sc_tmp', 'po_dtl', 'nilaipajak',    18, 4),
            ('sc_tmp', 'po_dtl', 'qtylpb',        18, 4),
            ('sc_tmp', 'po_dtl', 'qtyvoid',       18, 4),
            ('sc_tmp', 'po_dtl', 'totaldiscount', 18, 4),

            ('sc_trx', 'po_dtl', 'qty',           18, 4),
            ('sc_trx', 'po_dtl', 'qtybonus',      18, 4),
            ('sc_trx', 'po_dtl', 'harga',         18, 4),
            ('sc_trx', 'po_dtl', 'multidisc',     18, 4),
            ('sc_trx', 'po_dtl', 'nilai',         18, 4),
            ('sc_trx', 'po_dtl', 'kurs',          18, 6),
            ('sc_trx', 'po_dtl', 'nilaikonversi', 18, 4),
            ('sc_trx', 'po_dtl', 'nilaipajak',    18, 4),
            ('sc_trx', 'po_dtl', 'qtylpb',        18, 4),
            ('sc_trx', 'po_dtl', 'qtyvoid',       18, 4),
            ('sc_trx', 'po_dtl', 'totaldiscount', 18, 4)
        ) AS x(schema_name, table_name, column_name, expected_precision, expected_scale)
    LOOP
        IF EXISTS (
            SELECT 1 FROM information_schema.columns c
            WHERE c.table_schema = r.schema_name
              AND c.table_name   = r.table_name
              AND c.column_name  = r.column_name
              AND (
                  c.data_type <> 'numeric'
                  OR c.numeric_precision <> r.expected_precision
                  OR c.numeric_scale     <> r.expected_scale
              )
        ) THEN
            RAISE EXCEPTION
                'Validasi gagal: %.%.% bukan NUMERIC(%,%)',
                r.schema_name, r.table_name, r.column_name,
                r.expected_precision, r.expected_scale;
        END IF;
    END LOOP;

    RAISE NOTICE 'Validasi tipe kolom: LULUS';
END;
$$;

-------------------------------------------------------------------------------
-- 4. RESULT
-------------------------------------------------------------------------------
DO $$
BEGIN
    RAISE NOTICE '=============================================================';
    RAISE NOTICE 'PATCH PRECISION po.sql BERHASIL';
    RAISE NOTICE 'qty / harga / nilai / dpp / pajak / total / diskon : 4 dec';
    RAISE NOTICE 'kurs                                                : 6 dec';
    RAISE NOTICE 'jthtempo                                            : 4 dec';
    RAISE NOTICE '=============================================================';
END;
$$;

COMMIT;

-------------------------------------------------------------------------------
-- 5. POST-RUN INSPECTION (OPSIONAL)
-------------------------------------------------------------------------------
-- SELECT table_schema, table_name, column_name,
--        numeric_precision, numeric_scale
-- FROM information_schema.columns
-- WHERE table_schema IN ('sc_tmp','sc_trx')
--   AND table_name IN ('po','po_dtl')
--   AND data_type = 'numeric'
-- ORDER BY table_schema, table_name, ordinal_position;




/*            #patch tambahan 02    */

-- ============================================================
-- PO.SQL - FULL PATCH (idurut_view + precision + trigger fix)
-- Target: PostgreSQL / schema sc_tmp & sc_trx
-- Sifat : Non-destruktif, idempotent, rerun-safe
-- Perubahan:
--   [A] Tambah kolom idurut_view INTEGER di po_dtl (tmp & trx)
--   [B] Trigger BEFORE INSERT auto-fill idurut_view = idurut
--   [C] Fix tr_po_finalize() & tr_po(): copy idurut_view di semua
--       INSERT ... SELECT po_dtl
--   [D] Patch precision numeric (qty/harga/nilai/dpp/pajak/total/
--       diskon -> 18,4 ; kurs -> 18,6 ; jthtempo -> 18,4)
--       dengan auto-drop/recreate view dependen
--   [E] Backfill idurut_view + index untuk ORDER BY
-- ============================================================

BEGIN;

SET LOCAL lock_timeout = '30s';
SET LOCAL statement_timeout = '0';

-- Lock global agar tidak ada patch paralel
SELECT pg_advisory_xact_lock(hashtext('JSYS_PATCH_PO_IDURUT_VIEW_AND_PRECISION'));

-- ============================================================
-- 0. DEPENDENCY CHECK
-- ============================================================
DO $$
DECLARE
    v_table TEXT;
BEGIN
    FOREACH v_table IN ARRAY ARRAY[
        'sc_tmp.po',
        'sc_trx.po',
        'sc_tmp.po_dtl',
        'sc_trx.po_dtl'
    ]
    LOOP
        IF to_regclass(v_table) IS NULL THEN
            RAISE EXCEPTION
                'PATCH DIBATALKAN: tabel % tidak ditemukan. Jalankan po.sql dulu.',
                v_table;
        END IF;
    END LOOP;
END;
$$;

-- ============================================================
-- 1. [A] TAMBAH KOLOM idurut_view
-- ============================================================
ALTER TABLE sc_tmp.po_dtl
    ADD COLUMN IF NOT EXISTS idurut_view INTEGER;

ALTER TABLE sc_trx.po_dtl
    ADD COLUMN IF NOT EXISTS idurut_view INTEGER;

-- Index untuk ORDER BY idurut_view per dokumen
CREATE INDEX IF NOT EXISTS idx_tmp_po_dtl_view
    ON sc_tmp.po_dtl (docno, idurut_view);

CREATE INDEX IF NOT EXISTS idx_trx_po_dtl_view
    ON sc_trx.po_dtl (docno, idurut_view);

-- ============================================================
-- 2. [E] BACKFILL data lama
-- ============================================================
UPDATE sc_tmp.po_dtl SET idurut_view = idurut WHERE idurut_view IS NULL;
UPDATE sc_trx.po_dtl SET idurut_view = idurut WHERE idurut_view IS NULL;

-- ============================================================
-- 3. [B] TRIGGER AUTO-FILL idurut_view
-- ============================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_po_dtl_set_view()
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

CREATE OR REPLACE FUNCTION sc_trx.tr_po_dtl_set_view()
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

DROP TRIGGER IF EXISTS tr_po_dtl_set_view ON sc_tmp.po_dtl;
CREATE TRIGGER tr_po_dtl_set_view
    BEFORE INSERT ON sc_tmp.po_dtl
    FOR EACH ROW
    EXECUTE FUNCTION sc_tmp.tr_po_dtl_set_view();

DROP TRIGGER IF EXISTS tr_po_dtl_set_view ON sc_trx.po_dtl;
CREATE TRIGGER tr_po_dtl_set_view
    BEFORE INSERT ON sc_trx.po_dtl
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.tr_po_dtl_set_view();

-- ============================================================
-- 4. [C] FIX FUNCTION: sc_tmp.tr_po_finalize()
--     Semua INSERT ... SELECT po_dtl ditambah idurut_view
-- ============================================================
CREATE OR REPLACE FUNCTION sc_tmp.tr_po_finalize()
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

    v_client_ip := sc_log.fn_get_user_ip(NEW.inputby);

    IF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') = '' THEN

        v_docno   := rtrim(NEW.docno);
        v_inputby := NEW.inputby;
        v_idurut  := NEW.idurut;

        IF EXISTS (
            SELECT 1
            FROM sc_trx.po
            WHERE idurut = v_idurut
                AND TRIM(COALESCE(inputby, '')) = TRIM(COALESCE(v_inputby, ''))
        ) THEN

            DELETE FROM sc_tmp.po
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
                SELECT 1
                FROM sc_trx.po
                WHERE TRIM(docno) = TRIM(v_new_docno)
            );

            v_num := regexp_replace(
                v_new_docno,
                '.*?([0-9]+)$',
                '\1'
            );

            IF COALESCE(v_num, '') = '' THEN
                RAISE EXCEPTION
                    'Format DOCNO PO tidak valid: %',
                    v_new_docno;
            END IF;

            v_num_int := v_num::INTEGER + 1;

            v_new_docno :=
                v_base_docno ||
                lpad(
                    v_num_int::TEXT,
                    length(v_num),
                    '0'
                );

        END LOOP;

        v_docno := v_new_docno;

        -- ===============================
        -- INSERT HEADER
        -- ===============================
        INSERT INTO sc_trx.po (
            idurut, docno, cabang, docdate, senddate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, alamatkirim, jthtempo,
            idtax, isinclusive, currcode, kurs, dpp, docnoumb,
            jumlahpajak, total, syarat,
            keterangan, status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            paymenttype, polokal
        )
        SELECT
            idurut, v_docno, cabang, docdate, senddate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, alamatkirim, jthtempo,
            idtax, isinclusive, currcode, kurs, dpp, docnoumb,
            jumlahpajak, total, syarat,
            keterangan, 'F', inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount,
            paymenttype, polokal
        FROM sc_tmp.po
        WHERE rtrim(docno) = rtrim(OLD.docno)
            AND inputby = v_inputby
            AND idurut = v_idurut;

        -- ===============================
        -- INSERT DETAIL (+ idurut_view)
        -- ===============================
        INSERT INTO sc_trx.po_dtl (
            idurut, docno, docnopp, idbarang, capexno, uniqueid, uniqueidpo,
            nmbarang, unit, qty, qtybonus,
            harga, multidisc, nilai, nilaipajak, nilaikonversi, currcode, idtax, kurs,
            descriptionpo, descriptionpp,
            inputby, inputdate, status, updateby, updatedate,
            idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view
        )
        SELECT
            idurut, v_docno, docnopp, idbarang, capexno, uniqueid, uniqueidpo,
            nmbarang, unit, qty, qtybonus,
            harga, multidisc, nilai, nilaipajak, nilaikonversi, currcode, idtax, kurs,
            descriptionpo, descriptionpp,
            inputby, inputdate, status, updateby, updatedate,
            idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view
        FROM sc_tmp.po_dtl
        WHERE rtrim(docno) = rtrim(OLD.docno)
            AND inputby = v_inputby;

        -- ===============================
        -- UPDATE QTYPO DI PP_DTL (TAMBAH)
        -- ===============================
        UPDATE sc_trx.pp_dtl ppd
        SET qtypo = COALESCE(ppd.qtypo, 0) + pod.qty_used
        FROM (
            SELECT
                uniqueid,
                SUM(qty) as qty_used
            FROM sc_tmp.po_dtl
            WHERE rtrim(docno) = rtrim(OLD.docno)
                AND inputby = v_inputby
                AND uniqueid IS NOT NULL
                AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        -- ===============================
        -- UPDATE STATUS PP_DTL BERDASARKAN QTYPO
        -- ===============================
        UPDATE sc_trx.pp_dtl ppd
        SET status = CASE
            WHEN ppd.qty = COALESCE(ppd.qtypo, 0) THEN 'PO'
            ELSE 'F'
        END
        FROM sc_tmp.po_dtl t
        WHERE rtrim(t.docno) = rtrim(OLD.docno)
            AND t.inputby = v_inputby
            AND ppd.uniqueid = t.uniqueid;

        -- ===============================
        -- UPDATE STATUS PP HEADER MENJADI 'PO'
        -- ===============================
        UPDATE sc_trx.pp pp
        SET status = 'PO'
        WHERE pp.docno IN (
            SELECT DISTINCT t.docnopp
            FROM sc_tmp.po_dtl t
            WHERE rtrim(t.docno) = rtrim(OLD.docno)
                AND t.inputby = v_inputby
                AND t.docnopp IS NOT NULL
                AND t.docnopp <> ''
        );

        -- ===============================
        -- LOG: INSERT HEADER PO
        -- ===============================
        PERFORM sc_log.fn_log_transaction(
            v_docno::CHAR(30),
            NULL,
            'I.P',
            'I.P.A.3',
            'I',
            v_inputby,
            v_client_ip,
            v_inputby
        );

        -- ===============================
        -- CLEANUP TMP
        -- ===============================
        DELETE FROM sc_tmp.po
        WHERE rtrim(docno) = rtrim(OLD.docno)
            AND inputby = v_inputby
            AND idurut = v_idurut;

        DELETE FROM sc_tmp.po_dtl
        WHERE rtrim(docno) = rtrim(OLD.docno)
            AND inputby = v_inputby;

    -- ===============================
    -- DOCNOTMP FLOW
    -- ===============================
    ELSIF OLD.status = 'E' AND NEW.status = 'F' AND COALESCE(NEW.docnotmp, '') <> '' THEN

        -- STEP 1: REVERT QTYPO
        UPDATE sc_trx.pp_dtl ppd
        SET qtypo = COALESCE(ppd.qtypo, 0) - pod_lama.qty_po_lama
        FROM (
            SELECT
                uniqueid,
                SUM(qty) as qty_po_lama
            FROM sc_trx.po_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
                AND inputby = NEW.inputby
                AND uniqueid IS NOT NULL
                AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod_lama
        WHERE ppd.uniqueid = pod_lama.uniqueid;

        DELETE FROM sc_trx.po     WHERE docno = NEW.docnotmp;
        DELETE FROM sc_trx.po_dtl WHERE docno = NEW.docnotmp;

        -- INSERT DETAIL (+ idurut_view)
        INSERT INTO sc_trx.po_dtl
        (idurut, docno, docnopp, idbarang, capexno, uniqueid, uniqueidpo,
         nmbarang, unit, qty, qtybonus,
         harga, multidisc, nilai, nilaipajak, nilaikonversi, currcode, idtax, kurs,
         descriptionpo, descriptionpp,
         inputby, inputdate, status, updateby, updatedate, docnotmp,
         idhistory_price, multidisctype, totaldiscount, batch,
         etd, etdnotes, idurut_view)
        SELECT
            idurut, NEW.docnotmp, docnopp, idbarang, capexno, uniqueid, uniqueidpo,
            nmbarang, unit, qty, qtybonus,
            harga, multidisc, nilai, nilaipajak, nilaikonversi, currcode, idtax, kurs,
            descriptionpo, descriptionpp,
            inputby, inputdate, status, updateby, updatedate, docnotmp,
            idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view
        FROM sc_tmp.po_dtl
        WHERE rtrim(docno) = rtrim(NEW.docno);

        INSERT INTO sc_trx.po
        (idurut, docno, cabang, docdate, senddate, pemohon, kdsupplier,
         nmsupplier, alamatsupplier, alamatkirim, jthtempo,
         idtax, isinclusive, currcode, kurs, dpp, docnoumb,
         jumlahpajak, total, syarat,
         keterangan, status, inputby, inputdate,
         updateby, updatedate, printby, printdate, printcount, docnotmp,
         paymenttype, polokal)
        SELECT
            idurut, NEW.docnotmp, cabang, docdate, senddate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, alamatkirim, jthtempo,
            idtax, isinclusive, currcode, kurs, dpp, docnoumb,
            jumlahpajak, total, syarat,
            keterangan, status, inputby, inputdate,
            updateby, updatedate, printby, printdate, printcount, docnotmp,
            paymenttype, polokal
        FROM sc_tmp.po
        WHERE rtrim(docno) = rtrim(NEW.docno);

        UPDATE sc_trx.pp_dtl ppd
        SET qtypo = COALESCE(ppd.qtypo, 0) + pod.qty_used
        FROM (
            SELECT
                uniqueid,
                SUM(qty) as qty_used
            FROM sc_tmp.po_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
                AND inputby = NEW.inputby
                AND uniqueid IS NOT NULL
                AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        UPDATE sc_trx.pp_dtl ppd
        SET status = CASE
            WHEN ppd.qty = COALESCE(ppd.qtypo, 0) THEN 'PO'
            ELSE 'F'
        END
        FROM sc_tmp.po_dtl t
        WHERE rtrim(t.docno) = rtrim(NEW.docno)
            AND t.inputby = v_inputby
            AND ppd.uniqueid = t.uniqueid;

        UPDATE sc_trx.pp pp
        SET status = 'PO'
        WHERE pp.docno IN (
            SELECT DISTINCT t.docnopp
            FROM sc_tmp.po_dtl t
            WHERE rtrim(t.docno) = rtrim(NEW.docno)
                AND t.docnopp IS NOT NULL
                AND t.docnopp <> ''
        );

        PERFORM sc_log.fn_log_transaction(
            NEW.docno,
            NULL,
            'I.P',
            'I.P.A.3',
            'U',
            v_inputby,
            v_client_ip,
            v_inputby
        );

        DELETE FROM sc_tmp.po     WHERE rtrim(docno) = rtrim(NEW.docno);
        DELETE FROM sc_tmp.po_dtl WHERE rtrim(docno) = rtrim(NEW.docno);

    ELSIF (OLD.STATUS = 'E' AND NEW.STATUS = 'C') THEN

        IF NEW.printby IS NOT NULL AND NEW.printby <> '' AND NEW.printdate IS NOT NULL THEN
            UPDATE sc_trx.po SET status = 'P' WHERE docno = NEW.docnotmp;
        ELSE
            UPDATE sc_trx.po SET status = 'F' WHERE docno = NEW.docnotmp;
        END IF;

        DELETE FROM sc_tmp.po     WHERE docno = NEW.docno;
        DELETE FROM sc_tmp.po_dtl WHERE docno = NEW.docno;

    END IF;

    RETURN NEW;
END;
$BODY$;

-- ============================================================
-- 5. [C] FIX FUNCTION: sc_trx.tr_po()
-- ============================================================
CREATE OR REPLACE FUNCTION sc_trx.tr_po()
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

        UPDATE sc_trx.pp_dtl ppd
        SET qtypo = COALESCE(ppd.qtypo, 0) - pod.qty_used
        FROM (
            SELECT
                uniqueid,
                SUM(qty) as qty_used
            FROM sc_trx.po_dtl
            WHERE rtrim(docno) = rtrim(NEW.docno)
                AND uniqueid IS NOT NULL
                AND uniqueid <> ''
            GROUP BY uniqueid
        ) pod
        WHERE ppd.uniqueid = pod.uniqueid;

        UPDATE sc_trx.pp pp
        SET status = CASE
            WHEN EXISTS (
                SELECT 1
                FROM sc_trx.pp_dtl ppd
                WHERE rtrim(ppd.docno) = rtrim(pp.docno)
                    AND COALESCE(ppd.qtypo, 0) > 0
            ) THEN 'PO'
            ELSE 'P'
        END
        WHERE EXISTS (
            SELECT 1
            FROM sc_trx.po_dtl pd
            WHERE rtrim(pd.docno) = rtrim(NEW.docno)
                AND pd.uniqueid IN (
                    SELECT uniqueid
                    FROM sc_trx.pp_dtl
                    WHERE rtrim(docno) = rtrim(pp.docno)
                )
        );

        UPDATE sc_trx.pp_dtl ppd
        SET status = CASE
            WHEN ppd.qty = COALESCE(ppd.qtypo, 0) THEN 'PO'
            ELSE 'F'
        END
        FROM sc_trx.po_dtl pd
        WHERE ppd.uniqueid = pd.uniqueid
            AND rtrim(pd.docno) = rtrim(NEW.docno);

        PERFORM sc_log.fn_log_transaction(
            NEW.docno,
            NULL,
            'I.P',
            'I.P.A.3',
            'C',
            COALESCE(NEW.updateby, NEW.inputby),
            v_client_ip,
            COALESCE(NEW.updateby, NEW.inputby)
        );

    END IF;

    IF (OLD.STATUS = 'F' AND NEW.STATUS = 'E') THEN
        -- Insert into po_dtl (+ idurut_view)
        INSERT INTO sc_tmp.po_dtl
        (idurut, docno, docnopp, idbarang, capexno, uniqueid, uniqueidpo,
         nmbarang, unit, qty, qtybonus,
         harga, multidisc, nilai, nilaipajak, nilaikonversi, currcode, idtax, kurs,
         descriptionpo, descriptionpp,
         inputby, inputdate, status, updateby, updatedate, docnotmp,
         idhistory_price, multidisctype, totaldiscount, batch,
         etd, etdnotes, idurut_view)
        SELECT
            idurut, NEW.docno, docnopp, idbarang, capexno, uniqueid, uniqueidpo,
            nmbarang, unit, qty, qtybonus,
            harga, multidisc, nilai, nilaipajak, nilaikonversi, currcode, idtax, kurs,
            descriptionpo, descriptionpp,
            inputby, inputdate, status, updateby, updatedate, NEW.docno,
            idhistory_price, multidisctype, totaldiscount, batch,
            etd, etdnotes, idurut_view
        FROM sc_trx.po_dtl
        WHERE docno = NEW.docno;

        INSERT INTO sc_tmp.po
        (
            idurut, docno, cabang, docdate, senddate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, alamatkirim, jthtempo,
            idtax, isinclusive, currcode, kurs, dpp, docnoumb,
            jumlahpajak, total, syarat,
            keterangan, status, inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, docnotmp,
            paymenttype, polokal
        )
        SELECT
            idurut, NEW.docno, cabang, docdate, senddate, pemohon, kdsupplier,
            nmsupplier, alamatsupplier, alamatkirim, jthtempo,
            idtax, isinclusive, currcode, kurs, dpp, docnoumb,
            jumlahpajak, total, syarat,
            keterangan, status, inputby, inputdate, updateby, updatedate,
            printby, printdate, printcount, NEW.docno,
            paymenttype, polokal
        FROM sc_trx.po
        WHERE docno = NEW.docno;
    END IF;

    RETURN NEW;

END;
$BODY$;

ALTER FUNCTION sc_trx.tr_po()
    OWNER TO postgres;

-- ============================================================
-- 6. [D] PATCH PRECISION (drop/recreate view dependen otomatis)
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
              (tnsp.nspname = 'sc_tmp' AND tbl.relname IN ('po','po_dtl')
                  AND a.attname IN ('jthtempo','kurs','dpp','jumlahpajak','total'))
              OR
              (tnsp.nspname = 'sc_trx' AND tbl.relname IN ('po','po_dtl')
                  AND a.attname IN ('jthtempo','kurs','dpp','jumlahpajak','total'))
          )
    LOOP
        v_view_def := pg_get_viewdef(
            format('%I.%I', r.view_schema, r.view_name)::regclass, true
        );
        v_view_names := array_append(v_view_names, format('%I.%I', r.view_schema, r.view_name));
        v_view_defs  := array_append(v_view_defs, v_view_def);

        RAISE NOTICE 'DROP view sementara: %', format('%I.%I', r.view_schema, r.view_name);
        EXECUTE format('DROP VIEW IF EXISTS %I.%I', r.view_schema, r.view_name);
    END LOOP;

    -- FASE B: ALTER kolom
    FOR r IN
        SELECT *
        FROM (VALUES
            ('sc_tmp', 'po', 'jthtempo',      'NUMERIC(18,4)'),
            ('sc_tmp', 'po', 'kurs',          'NUMERIC(18,6)'),
            ('sc_tmp', 'po', 'dpp',           'NUMERIC(18,4)'),
            ('sc_tmp', 'po', 'jumlahpajak',   'NUMERIC(18,4)'),
            ('sc_tmp', 'po', 'total',         'NUMERIC(18,4)'),

            ('sc_trx', 'po', 'jthtempo',      'NUMERIC(18,4)'),
            ('sc_trx', 'po', 'kurs',          'NUMERIC(18,6)'),
            ('sc_trx', 'po', 'dpp',           'NUMERIC(18,4)'),
            ('sc_trx', 'po', 'jumlahpajak',   'NUMERIC(18,4)'),
            ('sc_trx', 'po', 'total',         'NUMERIC(18,4)'),

            ('sc_tmp', 'po_dtl', 'qty',           'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'qtybonus',      'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'harga',         'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'multidisc',     'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'nilai',         'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'kurs',          'NUMERIC(18,6)'),
            ('sc_tmp', 'po_dtl', 'nilaikonversi', 'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'nilaipajak',    'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'qtylpb',        'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'qtyvoid',       'NUMERIC(18,4)'),
            ('sc_tmp', 'po_dtl', 'totaldiscount', 'NUMERIC(18,4)'),

            ('sc_trx', 'po_dtl', 'qty',           'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'qtybonus',      'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'harga',         'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'multidisc',     'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'nilai',         'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'kurs',          'NUMERIC(18,6)'),
            ('sc_trx', 'po_dtl', 'nilaikonversi', 'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'nilaipajak',    'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'qtylpb',        'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'qtyvoid',       'NUMERIC(18,4)'),
            ('sc_trx', 'po_dtl', 'totaldiscount', 'NUMERIC(18,4)')
        ) AS x(schema_name, table_name, column_name, target_type)
    LOOP
        v_target_type := r.target_type;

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

        IF (v_target_type = 'NUMERIC(18,4)' AND v_scale = 4)
           OR (v_target_type = 'NUMERIC(18,6)' AND v_scale = 6) THEN
            RAISE NOTICE 'Skip (sudah sesuai): %.%.% = %',
                r.schema_name, r.table_name, r.column_name, v_target_type;
            CONTINUE;
        END IF;

        EXECUTE format(
            'ALTER TABLE %I.%I ALTER COLUMN %I TYPE %s USING %I::%s',
            r.schema_name, r.table_name, r.column_name,
            v_target_type,
            r.column_name, v_target_type
        );

        v_count := v_count + 1;
        RAISE NOTICE 'Altered: %.%.% -> %',
            r.schema_name, r.table_name, r.column_name, v_target_type;
    END LOOP;

    -- FASE C: re-create view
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
-- 7. VALIDASI TIPE AKHIR (precision)
-- ============================================================
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT *
        FROM (VALUES
            ('sc_tmp', 'po', 'jthtempo',      18, 4),
            ('sc_tmp', 'po', 'kurs',          18, 6),
            ('sc_tmp', 'po', 'dpp',           18, 4),
            ('sc_tmp', 'po', 'jumlahpajak',   18, 4),
            ('sc_tmp', 'po', 'total',         18, 4),

            ('sc_trx', 'po', 'jthtempo',      18, 4),
            ('sc_trx', 'po', 'kurs',          18, 6),
            ('sc_trx', 'po', 'dpp',           18, 4),
            ('sc_trx', 'po', 'jumlahpajak',   18, 4),
            ('sc_trx', 'po', 'total',         18, 4),

            ('sc_tmp', 'po_dtl', 'qty',           18, 4),
            ('sc_tmp', 'po_dtl', 'qtybonus',      18, 4),
            ('sc_tmp', 'po_dtl', 'harga',         18, 4),
            ('sc_tmp', 'po_dtl', 'multidisc',     18, 4),
            ('sc_tmp', 'po_dtl', 'nilai',         18, 4),
            ('sc_tmp', 'po_dtl', 'kurs',          18, 6),
            ('sc_tmp', 'po_dtl', 'nilaikonversi', 18, 4),
            ('sc_tmp', 'po_dtl', 'nilaipajak',    18, 4),
            ('sc_tmp', 'po_dtl', 'qtylpb',        18, 4),
            ('sc_tmp', 'po_dtl', 'qtyvoid',       18, 4),
            ('sc_tmp', 'po_dtl', 'totaldiscount', 18, 4),

            ('sc_trx', 'po_dtl', 'qty',           18, 4),
            ('sc_trx', 'po_dtl', 'qtybonus',      18, 4),
            ('sc_trx', 'po_dtl', 'harga',         18, 4),
            ('sc_trx', 'po_dtl', 'multidisc',     18, 4),
            ('sc_trx', 'po_dtl', 'nilai',         18, 4),
            ('sc_trx', 'po_dtl', 'kurs',          18, 6),
            ('sc_trx', 'po_dtl', 'nilaikonversi', 18, 4),
            ('sc_trx', 'po_dtl', 'nilaipajak',    18, 4),
            ('sc_trx', 'po_dtl', 'qtylpb',        18, 4),
            ('sc_trx', 'po_dtl', 'qtyvoid',       18, 4),
            ('sc_trx', 'po_dtl', 'totaldiscount', 18, 4)
        ) AS x(schema_name, table_name, column_name, expected_precision, expected_scale)
    LOOP
        IF EXISTS (
            SELECT 1 FROM information_schema.columns c
            WHERE c.table_schema = r.schema_name
              AND c.table_name   = r.table_name
              AND c.column_name  = r.column_name
              AND (
                  c.data_type <> 'numeric'
                  OR c.numeric_precision <> r.expected_precision
                  OR c.numeric_scale     <> r.expected_scale
              )
        ) THEN
            RAISE EXCEPTION
                'Validasi precision gagal: %.%.% bukan NUMERIC(%,%)',
                r.schema_name, r.table_name, r.column_name,
                r.expected_precision, r.expected_scale;
        END IF;
    END LOOP;

    RAISE NOTICE 'Validasi precision: LULUS';
END;
$$;

-- ============================================================
-- 8. VALIDASI idurut_view & TRIGGER
-- ============================================================
DO $$
DECLARE
    v_ok INT;
BEGIN
    -- Kolom idurut_view harus ada di kedua tabel
    SELECT count(*) INTO v_ok
    FROM information_schema.columns
    WHERE table_name = 'po_dtl'
      AND column_name = 'idurut_view'
      AND table_schema IN ('sc_tmp','sc_trx');

    IF v_ok <> 2 THEN
        RAISE EXCEPTION 'Kolom idurut_view tidak lengkap (found=%)', v_ok;
    END IF;

    -- Trigger auto-fill ada
    SELECT count(*) INTO v_ok
    FROM information_schema.triggers
    WHERE trigger_name = 'tr_po_dtl_set_view';

    IF v_ok < 2 THEN
        RAISE EXCEPTION 'Trigger tr_po_dtl_set_view tidak lengkap (found=%)', v_ok;
    END IF;

    -- Function finalize & tr_po memuat idurut_view
    IF pg_get_functiondef('sc_tmp.tr_po_finalize()'::regprocedure)
       NOT LIKE '%idurut_view%' THEN
        RAISE EXCEPTION 'sc_tmp.tr_po_finalize() belum memuat idurut_view';
    END IF;

    IF pg_get_functiondef('sc_trx.tr_po()'::regprocedure)
       NOT LIKE '%idurut_view%' THEN
        RAISE EXCEPTION 'sc_trx.tr_po() belum memuat idurut_view';
    END IF;

    RAISE NOTICE 'Validasi idurut_view + trigger: LULUS';
END;
$$;

-- ============================================================
-- 9. RESULT
-- ============================================================
DO $$
BEGIN
    RAISE NOTICE '=============================================================';
    RAISE NOTICE 'PATCH PO (idurut_view + precision) BERHASIL';
    RAISE NOTICE '  - idurut_view     : sc_tmp.po_dtl, sc_trx.po_dtl';
    RAISE NOTICE '  - Auto-fill       : tr_po_dtl_set_view';
    RAISE NOTICE '  - Trigger finalize: ikut copy idurut_view';
    RAISE NOTICE '  - Precision       : qty/harga/nilai/dpp/pajak/total/';
    RAISE NOTICE '                      diskon = 18,4 ; kurs = 18,6 ;';
    RAISE NOTICE '                      jthtempo = 18,4';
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
--   AND table_name = 'po_dtl'
--   AND column_name = 'idurut_view';

-- SELECT event_object_schema, event_object_table, trigger_name
-- FROM information_schema.triggers
-- WHERE trigger_name = 'tr_po_dtl_set_view';

-- SELECT table_schema, table_name, column_name,
--        numeric_precision, numeric_scale
-- FROM information_schema.columns
-- WHERE table_schema IN ('sc_tmp','sc_trx')
--   AND table_name IN ('po','po_dtl')
--   AND data_type = 'numeric'
-- ORDER BY table_schema, table_name, ordinal_position;


ALTER TABLE IF EXISTS sc_tmp.po_dtl DROP CONSTRAINT IF EXISTS po_dtl_pkey;

ALTER TABLE IF EXISTS sc_tmp.po_dtl
    ADD CONSTRAINT po_dtl_pkey PRIMARY KEY (idurut,idurut_view,docno,idbarang,uniqueidpo);
-- Constraint: po_dtl_pkey

ALTER TABLE IF EXISTS sc_trx.po_dtl DROP CONSTRAINT IF EXISTS po_dtl_pkey;

ALTER TABLE IF EXISTS sc_trx.po_dtl
    ADD CONSTRAINT po_dtl_pkey PRIMARY KEY (idurut,idurut_view,docno,idbarang,uniqueidpo);
