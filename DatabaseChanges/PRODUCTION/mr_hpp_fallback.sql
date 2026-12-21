-- =====================================================================
-- MATERIAL RELEASE : FALLBACK HPP SAAT SIMPAN FINAL
-- ---------------------------------------------------------------------
-- Masalah yang diselesaikan
--   MR dengan docdate lebih awal daripada ketersediaan stok (data awal
--   DB baru masih minus) menghasilkan nilai persediaan 0, sehingga
--   trigger sc_trx.fn_sync_materialrelease_dtl_to_transaction menolak
--   posting :
--     "MATERIAL RELEASE ... : nilai persediaan barang ... tidak
--      ditemukan/0. Periksa stok sebelum posting."
--
-- Prinsip solusi (SESUAI KESEPAKATAN)
--   * docdate header MAUPUN detail TIDAK diubah sama sekali.
--   * Yang dibuat fleksibel hanya HARGA (harga = HPP terakhir yang
--     tersedia) dan HANYA bila HPP pada tanggal dokumen = 0.
--   * Sifat script ADDITIVE : hanya MENAMBAH fungsi + trigger baru.
--     Tidak ada CREATE OR REPLACE / DROP terhadap fungsi atau trigger
--     yang sudah ada. (CREATE OR REPLACE di bawah hanya untuk fungsi
--     BARU ini, agar script aman dijalankan ulang.)
--
-- Cara kerja
--   Trigger BEFORE INSERT bernama "aa_mr_harga_fallback" pada
--   sc_trx.materialrelease_dtl. PostgreSQL menjalankan trigger BEFORE
--   sesuai urutan abjad nama trigger, sehingga "aa_..." berjalan
--   SEBELUM "trg_fill_mr_harga_trx".
--
--   Urutan saat final (status tmp E -> F) :
--     1. sc_tmp.tr_tmp_materialrelease_mst  : copy detail ke sc_trx
--        (harga bisa 0 karena dihitung pada docdate).
--     2. aa_mr_harga_fallback (BEFORE INSERT) : bila harga masih 0,
--        hitung HPP pada docdate; bila tetap 0 pakai HPP terakhir
--        (CURRENT_DATE). docdate tidak disentuh.
--     3. trg_fill_mr_harga_trx : harga sudah <> 0 -> dilewati.
--     4. fn_sync_materialrelease_dtl_to_transaction : memakai harga
--        snapshot (> 0) -> posting + jurnal WOISSU berhasil.
--
-- CATATAN PENTING
--   Nilai MR yang memakai fallback BELUM mencerminkan HPP historis.
--   Setelah data awal (saldo awal / penerimaan) diperbaiki, jalankan
--   rebalance persediaan (DatabaseChanges/REBALANCE) untuk menilai
--   ulang dokumen-dokumen tersebut.
--
-- EKSEKUSI : jalankan SEKALI oleh DBA (psql / pgAdmin).
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- 1. Fungsi fallback harga MR (baru)
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION sc_trx.fn_mr_harga_fallback()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_loc text;
    v_hpp numeric;
BEGIN
    -- jangan ganggu proses rebalance yang sedang berjalan
    IF current_setting('app.mr_rebalance', true) = 'on' THEN
        RETURN NEW;
    END IF;

    -- harga sudah terisi (manual / snapshot) -> hormati
    IF COALESCE(NEW.harga, 0) <> 0 THEN
        RETURN NEW;
    END IF;

    IF NEW.idbarang IS NULL OR btrim(NEW.idbarang) = '' THEN
        RETURN NEW;
    END IF;

    SELECT btrim(idlocation)
      INTO v_loc
      FROM sc_trx.materialrelease_mst
     WHERE btrim(docno) = btrim(NEW.docno)
     LIMIT 1;

    -- 1) HPP pada tanggal dokumen (perilaku normal)
    v_hpp := sc_trx.fn_inventory_avg_before(
        NEW.idbarang,
        COALESCE(v_loc, ''),
        btrim(COALESCE(NEW.spec, '')),      -- spec char(100) -> wajib btrim
        COALESCE(NEW.docdate, CURRENT_DATE),
        CURRENT_TIMESTAMP::timestamp,
        NEW.uniqueid
    );

    -- 2) HPP pada tanggal dokumen 0 (stok minus) -> pakai HPP terakhir
    --    yang tersedia. docdate TIDAK diubah.
    IF COALESCE(v_hpp, 0) <= 0 THEN
        v_hpp := sc_trx.fn_inventory_avg_before(
            NEW.idbarang,
            COALESCE(v_loc, ''),
            btrim(COALESCE(NEW.spec, '')),
            CURRENT_DATE,
            CURRENT_TIMESTAMP::timestamp,
            NEW.uniqueid
        );

        IF COALESCE(v_hpp, 0) > 0 THEN
            RAISE NOTICE 'MR HPP fallback: docno=% item=% docdate=% harga=%',
                btrim(NEW.docno), btrim(NEW.idbarang), NEW.docdate, v_hpp;
        END IF;
    END IF;

    NEW.harga := COALESCE(v_hpp, 0);

    RETURN NEW;
END;
$function$;

-- ---------------------------------------------------------------------
-- 2. Trigger BEFORE INSERT (baru, nama "aa_" agar jalan lebih dulu
--    daripada "trg_fill_mr_harga_trx")
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS aa_mr_harga_fallback ON sc_trx.materialrelease_dtl;

CREATE TRIGGER aa_mr_harga_fallback
BEFORE INSERT ON sc_trx.materialrelease_dtl
FOR EACH ROW
EXECUTE FUNCTION sc_trx.fn_mr_harga_fallback();

COMMIT;


-- =====================================================================
-- 3. OPSIONAL : lengkapi tabel arsip agar harga ikut terarsip.
--    (Aplikasi sudah aman tanpa ini karena archiveProductionDoc()
--     memakai irisan kolom. Jalankan bila riwayat harga ingin tersimpan.)
-- =====================================================================
ALTER TABLE sc_his.materialrelease_del_dtl
    ADD COLUMN IF NOT EXISTS harga numeric(18,6);

-- =====================================================================
-- VERIFIKASI (jalankan setelah commit)
-- =====================================================================
-- a) trigger baru terdaftar & urutannya sebelum trg_fill_mr_harga_trx
--    SELECT t.tgname, pg_get_triggerdef(t.oid)
--      FROM pg_trigger t
--      JOIN pg_class c     ON c.oid = t.tgrelid
--      JOIN pg_namespace n ON n.oid = c.relnamespace
--     WHERE n.nspname = 'sc_trx'
--       AND c.relname = 'materialrelease_dtl'
--       AND NOT t.tgisinternal
--     ORDER BY t.tgname;
--
-- b) contoh HPP pada docdate vs HPP terakhir (dokumen PLF/2612/PA0064)
--    SELECT sc_trx.fn_inventory_avg_before('01040203000033','16902','',
--               DATE '2026-12-04', CURRENT_TIMESTAMP::timestamp, NULL) AS hpp_04des,
--           sc_trx.fn_inventory_avg_before('01040203000033','16902','',
--               CURRENT_DATE, CURRENT_TIMESTAMP::timestamp, NULL) AS hpp_terakhir;
--
-- c) setelah final input, pastikan harga MR terisi:
--    SELECT btrim(docno) docno, btrim(idbarang) idbarang, qty, harga, docdate
--      FROM sc_trx.materialrelease_dtl
--     WHERE btrim(docno) = 'PLF/2612/PA0064'
--     ORDER BY idurut;

-- =====================================================================
-- ROLLBACK (bila diperlukan)
-- =====================================================================
-- DROP TRIGGER IF EXISTS aa_mr_harga_fallback ON sc_trx.materialrelease_dtl;
-- DROP FUNCTION IF EXISTS sc_trx.fn_mr_harga_fallback();
