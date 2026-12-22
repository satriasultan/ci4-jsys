-- ============================================================================
-- PATCH TRIGGER TRANSACTION_DT / TRANSACTION_HD
-- ----------------------------------------------------------------------------
-- File    : assets/sql/patch_trigger_transaction_dt_hd.sql
-- Modul   : Sales > Posting Penjualan (transaction_dt -> transaction_hd)
-- Sifat   : idempoten (aman dijalankan berulang)
-- Server  : PostgreSQL 14+ (memakai CREATE OR REPLACE TRIGGER; server uji 18)
--
-- MASALAH YANG DIPERBAIKI
--   1. transaction_dt tidak pernah menyimpan PERKIRAAN LAWAN (counter_idcoa)
--      untuk transaksi otomatis. Pada penjualan, idcoa hanya berisi COA
--      primer hasil fn_resolve_transaction_coa():
--          SALESX -> sc_mst.currency.ppendapatan
--          SALRET -> sc_mst.currency.pretur
--      Sisi piutang tidak tersimpan sehingga pengaturan currency tidak
--      tercermin pada transaction_dt, dan tidak ada COA cadangan yang benar
--      bila mapping journal_type_coa berbasis role.
--   2. fn_transaction_dt_sync_hd() hanya membangun ulang transaction_hd untuk
--      pasangan (docno, doctype) dari NEW. Jika dokumen di-UPDATE dan
--      docno/doctype berubah, header dokumen lama tertinggal (yatim).
--
-- PERBAIKAN
--   A. fn_prepare_transaction_dt()  [trigger trg_01_transaction_prepare,
--      BEFORE INSERT OR UPDATE]
--      Menambahkan blok 10.0: untuk module SALES, Perkiraan Lawan
--      (counter_idcoa) diisi dari sc_mst.currency.ppiutang (role AR)
--      sesuai currcode dokumen bila belum diisi, sehingga transaction_dt
--      memuat Perkiraan Asal + Perkiraan Lawan mengikuti currency.
--
--   B. fn_transaction_dt_sync_hd()  [trigger tr_transaction_dt_sync_hd,
--      AFTER INSERT OR DELETE OR UPDATE]
--      Dibangun ulang: agregasi & upsert sama seperti sebelumnya, tetapi
--      rebuild dilakukan untuk pasangan (docno, doctype) NEW dan OLD
--      (UPDATE pindah dokumen tidak meninggalkan header yatim), dan docno
--      kosong dilewati.
--
--   C. Trigger dibuat ulang dengan definisi yang sama (self-contained)
--      agar patch dapat dipakai pada database baru.
--
-- HUBUNGAN DENGAN PATCH LAIN
--   Jalankan assets/sql/patch_coa_penjualan_v2.sql lebih dahulu (COA +
--   nilai HPP jurnal penjualan), lalu patch trigger ini.
--
-- CARA PAKAI
--   1. Backup database.
--   2. Jalankan seluruh file ini.
--   3. Cek bagian 4 (verifikasi).
-- ============================================================================

BEGIN;

-- ---------------------------------------------------------------------------
-- 0. BACKUP DEFINISI FUNGSI YANG DIUBAH
-- ---------------------------------------------------------------------------
DO $patch$
BEGIN
    CREATE TABLE IF NOT EXISTS sc_trx.patch_log (
        id          BIGSERIAL PRIMARY KEY,
        patch_name  TEXT NOT NULL,
        object_name TEXT NOT NULL,
        old_def     TEXT,
        logged_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        logged_by   TEXT DEFAULT CURRENT_USER
    );

    INSERT INTO sc_trx.patch_log (patch_name, object_name, old_def)
    SELECT 'patch_trigger_transaction_dt_hd',
           p.oid::regprocedure::TEXT,
           pg_get_functiondef(p.oid)
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname IN ('fn_prepare_transaction_dt',
                        'fn_transaction_dt_sync_hd',
                        'fn_transaction_accounting');

    RAISE NOTICE 'Backup definisi trigger function tersimpan di sc_trx.patch_log';
END;
$patch$;

-- ---------------------------------------------------------------------------
-- 1. PATCH A — fn_prepare_transaction_dt()
--    Blok 10.0 : Perkiraan Lawan (counter_idcoa) mengikuti currency.
--    Disisipkan tepat sebelum validasi snapshot routing (blok 10.1).
-- ---------------------------------------------------------------------------
DO $patch$
DECLARE
    v_def    TEXT;
    v_pos    INTEGER;
    v_anchor TEXT := 'IF NULLIF(BTRIM(COALESCE(NEW.module,'''')), '''') IS NULL';
    v_new    TEXT;
BEGIN
    SELECT pg_get_functiondef(p.oid)
    INTO v_def
    FROM pg_proc p
    JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx'
      AND p.proname = 'fn_prepare_transaction_dt'
    LIMIT 1;

    IF v_def IS NULL THEN
        RAISE EXCEPTION 'Fungsi sc_trx.fn_prepare_transaction_dt() tidak ditemukan';
    END IF;

    IF position('10.0 PERKIRAAN LAWAN MENGIKUTI CURRENCY' IN v_def) > 0 THEN
        RAISE NOTICE 'PATCH A: blok 10.0 (counter_idcoa dari currency) sudah terpasang, dilewati';
    ELSE
        v_pos := position(v_anchor IN v_def);

        IF v_pos = 0 THEN
            RAISE EXCEPTION 'PATCH A: anchor validasi snapshot routing (NEW.module) tidak ditemukan';
        END IF;

        v_new := $new_code$/* ========================================================
       10.0 PERKIRAAN LAWAN MENGIKUTI CURRENCY (SALES)

       Perkiraan Asal (idcoa) sudah di-resolve pada blok 10:
           SALESX -> sc_mst.currency.ppendapatan
           SALRET -> sc_mst.currency.pretur

       Perkiraan Lawan penjualan = piutang dagang
       (sc_mst.currency.ppiutang) sesuai currcode dokumen,
       sehingga transaction_dt memuat kedua sisi COA currency.
       ======================================================== */

    IF NOT v_is_manual
       AND UPPER(BTRIM(COALESCE(NEW.module::TEXT, ''))) = 'SALES'
       AND NULLIF(BTRIM(COALESCE(NEW.idcoa::TEXT, '')), '') IS NOT NULL
    THEN

        NEW.idcoa := BTRIM(NEW.idcoa);

        IF NULLIF(BTRIM(COALESCE(NEW.counter_idcoa::TEXT, '')), '') IS NULL
        THEN

            v_coa := sc_trx.fn_resolve_accounting_coa(
                         'AR',
                         NEW.idbarang,
                         NEW.currcode,
                         NULLIF(BTRIM(COALESCE(NEW.counter_idcoa::TEXT, '')), '')
                     );

            IF NULLIF(BTRIM(COALESCE(v_coa, '')), '') IS NOT NULL
            THEN
                NEW.counter_idcoa := BTRIM(v_coa);
            END IF;

        END IF;

    END IF;

    $new_code$;

        v_def := overlay(v_def placing v_new from v_pos for 0);

        EXECUTE v_def;

        RAISE NOTICE 'PATCH A: fn_prepare_transaction_dt() mengisi counter_idcoa dari currency (SALES)';
    END IF;
END;
$patch$;


-- ---------------------------------------------------------------------------
-- 2. PATCH B — fn_transaction_dt_sync_hd() (fungsi trigger transaction_hd)
--    Rebuild header untuk (docno, doctype) NEW dan OLD.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_trx.fn_transaction_dt_sync_hd()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_docno_new   TEXT;
    v_doctype_new TEXT;
    v_docno_old   TEXT;
    v_doctype_old TEXT;
    r_doc         RECORD;
    r             RECORD;
BEGIN
    /* Pasangan dokumen yang harus dibangun ulang:
       INSERT  -> NEW
       UPDATE  -> NEW dan OLD (bila docno/doctype berubah)
       DELETE  -> OLD */
    IF TG_OP = 'DELETE' THEN
        v_docno_old   := BTRIM(OLD.docno);
        v_doctype_old := BTRIM(OLD.doctype);
        v_docno_new   := NULL;
        v_doctype_new := NULL;
    ELSE
        v_docno_new   := BTRIM(NEW.docno);
        v_doctype_new := BTRIM(NEW.doctype);

        IF TG_OP = 'UPDATE' THEN
            v_docno_old   := BTRIM(OLD.docno);
            v_doctype_old := BTRIM(OLD.doctype);
        ELSE
            v_docno_old   := NULL;
            v_doctype_old := NULL;
        END IF;
    END IF;

    FOR r_doc IN
        SELECT DISTINCT v.docno, v.doctype
        FROM (
            VALUES (v_docno_new, v_doctype_new),
                   (v_docno_old, v_doctype_old)
        ) AS v(docno, doctype)
        WHERE NULLIF(BTRIM(COALESCE(v.docno, '')), '') IS NOT NULL
    LOOP
        -- Kunci per dokumen agar rebuild header tidak berjalan bersamaan.
        PERFORM pg_advisory_xact_lock(
            hashtext(COALESCE(r_doc.doctype, '')),
            hashtext(COALESCE(r_doc.docno, ''))
        );

        DELETE FROM sc_trx.transaction_hd
        WHERE BTRIM(docno) = r_doc.docno
          AND BTRIM(doctype) = r_doc.doctype;

        FOR r IN
            SELECT
                d.docno, d.doctype, d.journal_type, d.type_in_out,
                d.idbranch, d.cabang, d.ref_docno, d.ref_doctype, d.docdate,
                MIN(d.module)::VARCHAR(30) AS module,
                MIN(d.direction)::CHAR(5) AS direction,
                MIN(d.stock_effect)::CHAR(5) AS stock_effect,
                MIN(d.accounting_effect)::CHAR(3) AS accounting_effect,
                MIN(d.asset_effect)::CHAR(5) AS asset_effect,
                SUM(COALESCE(d.qty, 0)) AS total_qty,
                SUM(CASE WHEN d.type_in_out = 'IN' THEN COALESCE(d.qty, 0) ELSE 0 END) AS total_qty_in,
                SUM(CASE WHEN d.type_in_out = 'OUT' THEN COALESCE(d.qty, 0) ELSE 0 END) AS total_qty_out,
                SUM(COALESCE(d.bruto, 0)) AS total_bruto,
                SUM(COALESCE(d.discount, 0)) AS total_discount,
                SUM(COALESCE(d.nilai, 0)) AS total_nilai,
                SUM(COALESCE(d.dpp, 0)) AS total_dpp,
                SUM(COALESCE(d.pajak, 0)) AS total_pajak,
                SUM(COALESCE(d.total, 0)) AS total_total,
                SUM(COALESCE(d.debet, 0)) AS total_debet,
                SUM(COALESCE(d.kredit, 0)) AS total_kredit,
                COUNT(*) AS total_line,
                MAX(d.createdby) AS createdby,
                MIN(d.createddate) AS createddate
            FROM sc_trx.transaction_dt d
            WHERE BTRIM(d.docno) = r_doc.docno
              AND BTRIM(d.doctype) = r_doc.doctype
            GROUP BY
                d.docno, d.doctype, d.journal_type, d.type_in_out,
                d.idbranch, d.cabang, d.ref_docno, d.ref_doctype, d.docdate
        LOOP

            INSERT INTO sc_trx.transaction_hd (
                docno, doctype, journal_type, type_in_out, docdate,
                idbranch, cabang, ref_docno, ref_doctype,
                module, direction, stock_effect, accounting_effect, asset_effect,
                total_qty, total_qty_in, total_qty_out,
                total_bruto, total_discount, total_nilai,
                total_dpp, total_pajak, total_total,
                total_debet, total_kredit, balance,
                total_line, createdby, createddate, updateddate
            )
            VALUES (
                r.docno, r.doctype, r.journal_type, r.type_in_out, r.docdate,
                r.idbranch, r.cabang, r.ref_docno, r.ref_doctype,
                COALESCE(r.module, ''),
                COALESCE(r.direction, ''),
                COALESCE(r.stock_effect, 'NONE'),
                COALESCE(r.accounting_effect, 'NO'),
                COALESCE(r.asset_effect, 'NONE'),
                COALESCE(r.total_qty, 0),
                COALESCE(r.total_qty_in, 0),
                COALESCE(r.total_qty_out, 0),
                COALESCE(r.total_bruto, 0),
                COALESCE(r.total_discount, 0),
                COALESCE(r.total_nilai, 0),
                COALESCE(r.total_dpp, 0),
                COALESCE(r.total_pajak, 0),
                COALESCE(r.total_total, 0),
                COALESCE(r.total_debet, 0),
                COALESCE(r.total_kredit, 0),
                ABS(COALESCE(r.total_debet, 0) - COALESCE(r.total_kredit, 0)),
                COALESCE(r.total_line, 0),
                r.createdby,
                COALESCE(r.createddate, CURRENT_TIMESTAMP),
                CURRENT_TIMESTAMP
            )
            ON CONFLICT ON CONSTRAINT uq_transaction_hd
            DO UPDATE SET
                docdate = EXCLUDED.docdate,
                idbranch = EXCLUDED.idbranch,
                cabang = EXCLUDED.cabang,
                module = EXCLUDED.module,
                direction = EXCLUDED.direction,
                stock_effect = EXCLUDED.stock_effect,
                accounting_effect = EXCLUDED.accounting_effect,
                asset_effect = EXCLUDED.asset_effect,
                total_qty = EXCLUDED.total_qty,
                total_qty_in = EXCLUDED.total_qty_in,
                total_qty_out = EXCLUDED.total_qty_out,
                total_bruto = EXCLUDED.total_bruto,
                total_discount = EXCLUDED.total_discount,
                total_nilai = EXCLUDED.total_nilai,
                total_dpp = EXCLUDED.total_dpp,
                total_pajak = EXCLUDED.total_pajak,
                total_total = EXCLUDED.total_total,
                total_debet = EXCLUDED.total_debet,
                total_kredit = EXCLUDED.total_kredit,
                balance = EXCLUDED.balance,
                total_line = EXCLUDED.total_line,
                updateddate = CURRENT_TIMESTAMP;
        END LOOP;
    END LOOP;

    IF TG_OP = 'DELETE' THEN
        RETURN OLD;
    END IF;

    RETURN NEW;
END;
$function$;


-- ---------------------------------------------------------------------------
-- 3. PATCH C — DEFINISI TRIGGER (self-contained, PostgreSQL 14+)
--    Definisi sama dengan yang sudah ada; dipakai untuk memastikan trigger
--    menunjuk ke fungsi versi terbaru pada database baru.
-- ---------------------------------------------------------------------------
CREATE OR REPLACE TRIGGER trg_01_transaction_prepare
    BEFORE INSERT OR UPDATE ON sc_trx.transaction_dt
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.fn_prepare_transaction_dt();

CREATE OR REPLACE TRIGGER tr_transaction_dt_sync_hd
    AFTER INSERT OR DELETE OR UPDATE ON sc_trx.transaction_dt
    FOR EACH ROW
    EXECUTE FUNCTION sc_trx.fn_transaction_dt_sync_hd();

-- ---------------------------------------------------------------------------
-- 4. VERIFIKASI STATIS
-- ---------------------------------------------------------------------------
DO $verif$
DECLARE
    v_def_prep  TEXT;
    v_def_sync  TEXT;
    v_trg_prep  INTEGER;
    v_trg_sync  INTEGER;
BEGIN
    SELECT pg_get_functiondef(p.oid) INTO v_def_prep
    FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx' AND p.proname = 'fn_prepare_transaction_dt'
    LIMIT 1;

    SELECT pg_get_functiondef(p.oid) INTO v_def_sync
    FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'sc_trx' AND p.proname = 'fn_transaction_dt_sync_hd'
    LIMIT 1;

    IF v_def_prep IS NULL OR v_def_sync IS NULL THEN
        RAISE EXCEPTION 'Fungsi trigger transaction_dt tidak lengkap';
    END IF;

    IF position('10.0 PERKIRAAN LAWAN MENGIKUTI CURRENCY' IN v_def_prep) = 0 THEN
        RAISE EXCEPTION 'PATCH A belum terpasang pada fn_prepare_transaction_dt()';
    END IF;

    IF position('v_docno_old' IN v_def_sync) = 0 THEN
        RAISE EXCEPTION 'PATCH B belum terpasang pada fn_transaction_dt_sync_hd()';
    END IF;

    SELECT COUNT(*) INTO v_trg_prep
    FROM pg_trigger t
    JOIN pg_class c ON c.oid = t.tgrelid
    JOIN pg_namespace n ON n.oid = c.relnamespace
    WHERE n.nspname = 'sc_trx'
      AND c.relname = 'transaction_dt'
      AND t.tgname = 'trg_01_transaction_prepare'
      AND NOT t.tgisinternal;

    SELECT COUNT(*) INTO v_trg_sync
    FROM pg_trigger t
    JOIN pg_class c ON c.oid = t.tgrelid
    JOIN pg_namespace n ON n.oid = c.relnamespace
    WHERE n.nspname = 'sc_trx'
      AND c.relname = 'transaction_dt'
      AND t.tgname = 'tr_transaction_dt_sync_hd'
      AND NOT t.tgisinternal;

    IF v_trg_prep = 0 OR v_trg_sync = 0 THEN
        RAISE EXCEPTION 'Trigger transaction_dt tidak lengkap (prepare=%, sync_hd=%)',
            v_trg_prep, v_trg_sync;
    END IF;

    RAISE NOTICE 'OK: trigger transaction_dt / transaction_hd sudah dipatch';
END;
$verif$;

COMMIT;

-- ============================================================================
-- 5. VERIFIKASI HASIL (read-only — jalankan setelah transaksi penjualan baru,
--    atau setelah re-post dari assets/sql/patch_coa_penjualan_v2.sql)
-- ----------------------------------------------------------------------------
-- 5.a transaction_dt penjualan harus memuat idcoa (asal) + counter_idcoa (AR).
-- ----------------------------------------------------------------------------
SELECT TRIM(td.docno)        AS docno,
       TRIM(td.journal_type) AS journal_type,
       td.line_no,
       TRIM(td.idcoa)        AS idcoa_asal,
       TRIM(td.counter_idcoa) AS idcoa_lawan,
       TRIM(td.currcode)     AS currcode,
       td.nilai, td.dpp, td.pajak, td.total
FROM sc_trx.transaction_dt td
WHERE BTRIM(td.journal_type::TEXT) IN ('SALESX', 'SALRET')
ORDER BY td.id DESC
LIMIT 20;

-- ----------------------------------------------------------------------------
-- 5.b transaction_hd tidak boleh menyimpan header yatim
--     (docno/doctype yang sudah tidak punya baris transaction_dt).
--     Hasil harus kosong.
-- ----------------------------------------------------------------------------
SELECT h.docno, h.doctype, h.journal_type, h.total_line
FROM sc_trx.transaction_hd h
WHERE NOT EXISTS (
    SELECT 1
    FROM sc_trx.transaction_dt d
    WHERE BTRIM(d.docno) = BTRIM(h.docno)
      AND BTRIM(d.doctype) = BTRIM(h.doctype)
);

-- ============================================================================
-- ROLLBACK PATCH
-- ----------------------------------------------------------------------------
--   SELECT object_name, old_def
--   FROM sc_trx.patch_log
--   WHERE patch_name = 'patch_trigger_transaction_dt_hd'
--   ORDER BY id DESC;
--
-- Salin old_def masing-masing fungsi lalu EXECUTE untuk mengembalikan.
-- Definisi trigger tidak berubah, sehingga tidak perlu di-rollback.
-- ============================================================================

