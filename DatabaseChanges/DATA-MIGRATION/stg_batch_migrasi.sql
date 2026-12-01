-- ============================================================
-- MIGRASI sc_mst.batch
-- Sumber : DatabaseChanges/DATA-MIGRATION/Migrasi_detail_mbarang.XLS
--          sheet "BATCH1" (kolom A = Kode Barang, kolom C = No.Batch/Spec)
-- CSV    : DatabaseChanges/DATA-MIGRATION/batch_migrasi.csv
--          (3.941 baris, header: idbarang,batch ; UTF-8, delimiter koma)
-- Target : sc_mst.batch (idurut otomatis dari sequence,
--          status default 'A', created_at default CURRENT_TIMESTAMP)
--
-- Perkiraan hasil INSERT : 3.921 baris
--   3.941 baris CSV
--   -  19 baris untuk 15 item yang belum ada di sc_mst.mbarang
--   -   1 baris yang sudah ada di sc_mst.batch
--
-- Catatan : script ini TIDAK dijalankan otomatis; jalankan manual
--           di pgAdmin Query Tool (schema sc_tmp harus bisa ditulis).
--           Boleh dieksekusi SEKALIGUS dari atas ke bawah (1 file):
--           [1] DROP+CREATE staging -> [2a] COPY CSV (aktif)
--           -> [3] cek 3941 -> [4] INSERT 3921 -> [5] verifikasi.
--           Blok [2b], [2c], [6] dan ROLLBACK hanya komentar (tidak dieksekusi).
-- ============================================================

-- ------------------------------------------------------------
-- [1] TABEL STAGING
-- ------------------------------------------------------------
DROP TABLE IF EXISTS sc_tmp.stg_batch_migrasi;

CREATE TABLE sc_tmp.stg_batch_migrasi (
    idbarang varchar(50),
    batch    varchar(100)
);

-- ------------------------------------------------------------
-- [2] MASUKKAN CSV KE STAGING  (pilih salah satu)
--
-- (2a) LEWAT QUERY — server-side COPY
--      Syarat: role superuser / anggota pg_read_server_files,
--      dan file harus bisa dibaca oleh proses server PostgreSQL.
--      Sudah diverifikasi: server PostgreSQL 18 (port 5433, data di
--      D:/Program Files/PostgreSQL/18/data) BISA membaca file CSV ini
--      (114.334 bytes).
-- ------------------------------------------------------------
COPY sc_tmp.stg_batch_migrasi (idbarang, batch)
FROM 'C:/xampp/htdocs/ci4-jsys/DatabaseChanges/DATA-MIGRATION/batch_migrasi.csv'
WITH (FORMAT csv, HEADER true, DELIMITER ',', QUOTE '"', ENCODING 'UTF8');

-- ------------------------------------------------------------
-- (2b) LEWAT pgAdmin (bila COPY ditolak hak akses atau server remote)
--     Klik kanan sc_tmp.stg_batch_migrasi > Import/Export Data...
--       - Import/Export : Import
--       - Filename      : batch_migrasi.csv
--       - Format        : csv
--       - Header        : Yes
--       - Delimiter     : ,
--       - Quote         : "
--       - Escape        : "
--
-- (2c) LEWAT psql (bila CSV ada di mesin berbeda dengan server DB):
--     \copy sc_tmp.stg_batch_migrasi FROM 'C:\xampp\htdocs\ci4-jsys\DatabaseChanges\DATA-MIGRATION\batch_migrasi.csv' WITH (FORMAT csv, HEADER true)
-- ------------------------------------------------------------

-- ------------------------------------------------------------
-- [3] CEK HASIL IMPORT (harus 3941)
-- ------------------------------------------------------------
SELECT COUNT(*) AS baris_staging FROM sc_tmp.stg_batch_migrasi;

-- ------------------------------------------------------------
-- [4] QUERY INTI MIGRASI
--     - hanya item yang ada di sc_mst.mbarang
--     - batch kosong diabaikan
--     - anti duplikat (idbarang + batch, case-insensitive)
--     - DISTINCT agar aman bila CSV ter-import dua kali
-- ------------------------------------------------------------
BEGIN;

INSERT INTO sc_mst.batch (idbarang, batch, status, created_by)
SELECT DISTINCT TRIM(s.idbarang), UPPER(TRIM(s.batch)), 'A', 'MIGRASI'
  FROM sc_tmp.stg_batch_migrasi s
 WHERE TRIM(COALESCE(s.batch, '')) <> ''
   AND EXISTS (
           SELECT 1
             FROM sc_mst.mbarang m
            WHERE TRIM(m.idbarang) = TRIM(s.idbarang)
       )
   AND NOT EXISTS (
           SELECT 1
             FROM sc_mst.batch b
            WHERE TRIM(b.idbarang) = TRIM(s.idbarang)
              AND UPPER(TRIM(b.batch)) = UPPER(TRIM(s.batch))
       );

COMMIT;

-- ------------------------------------------------------------
-- [5] VERIFIKASI
--     total_migrasi harus 3921
--     duplikat      harus 0
--     batch > 100   harus 0 (varchar(100))
-- ------------------------------------------------------------
SELECT COUNT(*) AS total_migrasi
  FROM sc_mst.batch
 WHERE created_by = 'MIGRASI';

SELECT COUNT(*) AS duplikat
  FROM (
        SELECT idbarang, UPPER(TRIM(batch))
          FROM sc_mst.batch
         GROUP BY 1, 2
        HAVING COUNT(*) > 1
       ) x;

SELECT COUNT(*) AS batch_melebihi_100
  FROM sc_mst.batch
 WHERE LENGTH(batch) > 100;

-- ------------------------------------------------------------
-- [6] BERISHKAN STAGING (opsional, setelah semua yakin)
-- ------------------------------------------------------------
-- DROP TABLE sc_tmp.stg_batch_migrasi;

-- ------------------------------------------------------------
-- ROLLBACK (bila hasil migrasi harus dibatalkan)
-- ------------------------------------------------------------
-- DELETE FROM sc_mst.batch WHERE created_by = 'MIGRASI';

-- ------------------------------------------------------------
-- 15 ITEM YANG DILEWATI (batch-nya tidak masuk karena belum ada
-- di sc_mst.mbarang; lengkapi master item lalu jalankan ulang [4]):
--   010104A0000476  SCANNER ADF
--   010104A0000478  INSTA 360
--   01040300004352  RODA CROSS TRAVEL CRANE 10 T
--   010403A0001896  SPRING BALANCER; LADLE
--   010403A0001903  GIGI TIMING; DUMP TRUCK
--   01050A00002909  PIPA AKRILIK
--   01050A00002914  DOORPRIZE / COFFEE MAKER
--   01050A00002915  KAPAS
--   01050A00002919  DOORPRIZE / ALAT PIJAT
--   01050A00002920  DOORPRIZE / HUMIDIFIER
--   01050A00002921  DOORPRIZE / AIR COOLER
--   01050A00002922  DOORPRIZE / KOPER
--   01050A00002923  DOORPRIZE / TAS/BAG
--   01050A00002931  BOX PLASTIK ELEKTRONIKA
-- ============================================================
