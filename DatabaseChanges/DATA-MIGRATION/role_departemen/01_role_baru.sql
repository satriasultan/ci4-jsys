-- ============================================================
-- 01. ROLE DEPARTEMEN BARU (18 departemen x 2 tingkatan = 36 role)
-- Nama role mengikuti sc_mst.departmen.nmdept + " UMUM" / " MANAGER"
-- Target  : sc_mst.role
-- Sifat   : idempoten (NOT EXISTS) + sinkronisasi rolename; aman
--           dijalankan ulang, termasuk bila versi nama lama sudah masuk.
-- Jalankan: pgAdmin Query Tool, role postgres, DB DB_JACC_TRIAL_NEW
-- ============================================================

BEGIN;

INSERT INTO sc_mst.role (roleid, rolename, chold, inputby, inputdate)
SELECT v.roleid, v.rolename, 'NO', 'MIGRASI', now()
  FROM (VALUES
        ('QCU', 'QC & LAB UMUM'),
        ('QCM', 'QC & LAB MANAGER'),
        ('SHU', 'SAFETY & HEALTH UMUM'),
        ('SHM', 'SAFETY & HEALTH MANAGER'),
        ('FAU', 'FINANCE & ACC UMUM'),
        ('FAM', 'FINANCE & ACC MANAGER'),
        ('M1U', 'P1 MAINTENANCE UMUM'),
        ('M1M', 'P1 MAINTENANCE MANAGER'),
        ('M2U', 'P2 MAINTENANCE UMUM'),
        ('M2M', 'P2 MAINTENANCE MANAGER'),
        ('SMU', 'STEEL MAKING UMUM'),
        ('SMM', 'STEEL MAKING MANAGER'),
        ('RMU', 'ROLLING MILL UMUM'),
        ('RMM', 'ROLLING MILL MANAGER'),
        ('PPICU', 'PPIC UMUM'),
        ('PPICM', 'PPIC MANAGER'),
        ('PCU', 'PURCHASING UMUM'),
        ('PCM', 'PURCHASING MANAGER'),
        ('MKU', 'SALES UMUM'),
        ('MKM', 'SALES MANAGER'),
        ('IRGAU', 'IR & GA UMUM'),
        ('IRGAM', 'IR & GA MANAGER'),
        ('SOU', 'STRATEGIC COST PLANNING UMUM'),
        ('SOM', 'STRATEGIC COST PLANNING MANAGER'),
        ('D1U', 'P1 PRODUCTION MANAGEMENT CONTROL UMUM'),
        ('D1M', 'P1 PRODUCTION MANAGEMENT CONTROL MANAGER'),
        ('D2U', 'P2 PRODUCTION MANAGEMENT CONTROL UMUM'),
        ('D2M', 'P2 PRODUCTION MANAGEMENT CONTROL MANAGER'),
        ('EVU', 'ENVIRONMENT UMUM'),
        ('EVM', 'ENVIRONMENT MANAGER'),
        ('HCU', 'HUMAN CAPITAL UMUM'),
        ('HCM', 'HUMAN CAPITAL MANAGER'),
        ('ENU', 'PRODUCTION ENGINEERING UMUM'),
        ('ENM', 'PRODUCTION ENGINEERING MANAGER'),
        ('ITU', 'IT UMUM'),
        ('ITM', 'IT MANAGER')
       ) AS v(roleid, rolename)
 WHERE NOT EXISTS (SELECT 1 FROM sc_mst.role r WHERE TRIM(r.roleid) = v.roleid);

-- SINKRONISASI NAMA ROLE
-- (dipakai bila 01 sudah pernah dijalankan dengan nama lama; roleid tetap)
UPDATE sc_mst.role r
   SET rolename   = v.rolename,
       updateby   = 'MIGRASI',
       updatedate = now()
  FROM (VALUES
        ('QCU', 'QC & LAB UMUM'),
        ('QCM', 'QC & LAB MANAGER'),
        ('SHU', 'SAFETY & HEALTH UMUM'),
        ('SHM', 'SAFETY & HEALTH MANAGER'),
        ('FAU', 'FINANCE & ACC UMUM'),
        ('FAM', 'FINANCE & ACC MANAGER'),
        ('M1U', 'P1 MAINTENANCE UMUM'),
        ('M1M', 'P1 MAINTENANCE MANAGER'),
        ('M2U', 'P2 MAINTENANCE UMUM'),
        ('M2M', 'P2 MAINTENANCE MANAGER'),
        ('SMU', 'STEEL MAKING UMUM'),
        ('SMM', 'STEEL MAKING MANAGER'),
        ('RMU', 'ROLLING MILL UMUM'),
        ('RMM', 'ROLLING MILL MANAGER'),
        ('PPICU', 'PPIC UMUM'),
        ('PPICM', 'PPIC MANAGER'),
        ('PCU', 'PURCHASING UMUM'),
        ('PCM', 'PURCHASING MANAGER'),
        ('MKU', 'SALES UMUM'),
        ('MKM', 'SALES MANAGER'),
        ('IRGAU', 'IR & GA UMUM'),
        ('IRGAM', 'IR & GA MANAGER'),
        ('SOU', 'STRATEGIC COST PLANNING UMUM'),
        ('SOM', 'STRATEGIC COST PLANNING MANAGER'),
        ('D1U', 'P1 PRODUCTION MANAGEMENT CONTROL UMUM'),
        ('D1M', 'P1 PRODUCTION MANAGEMENT CONTROL MANAGER'),
        ('D2U', 'P2 PRODUCTION MANAGEMENT CONTROL UMUM'),
        ('D2M', 'P2 PRODUCTION MANAGEMENT CONTROL MANAGER'),
        ('EVU', 'ENVIRONMENT UMUM'),
        ('EVM', 'ENVIRONMENT MANAGER'),
        ('HCU', 'HUMAN CAPITAL UMUM'),
        ('HCM', 'HUMAN CAPITAL MANAGER'),
        ('ENU', 'PRODUCTION ENGINEERING UMUM'),
        ('ENM', 'PRODUCTION ENGINEERING MANAGER'),
        ('ITU', 'IT UMUM'),
        ('ITM', 'IT MANAGER')
       ) AS v(roleid, rolename)
 WHERE TRIM(r.roleid) = v.roleid
   AND TRIM(r.rolename) <> v.rolename;

COMMIT;

-- VERIFIKASI: harus 36
SELECT COUNT(*) AS role_baru FROM sc_mst.role WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M', 'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM', 'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM', 'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM');

-- daftar role baru
SELECT id, TRIM(roleid) AS roleid, TRIM(rolename) AS rolename
  FROM sc_mst.role WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M', 'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM', 'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM', 'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM') ORDER BY id;