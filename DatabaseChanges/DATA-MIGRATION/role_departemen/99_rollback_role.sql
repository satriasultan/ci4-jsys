-- ============================================================
-- 99. ROLLBACK MIGRASI ROLE DEPARTEMEN
-- (a) kembalikan roleid user dari tabel backup (dibuat oleh 03)
-- (b) hapus permission + 36 role baru
-- Aman walau 03 belum pernah dijalankan (backup belum ada).
-- ============================================================

BEGIN;

DO $$
BEGIN
    IF to_regclass('sc_mst.user_roleid_bak_role_departemen') IS NOT NULL THEN
        UPDATE sc_mst.user u
           SET roleid = b.roleid_lama
          FROM sc_mst.user_roleid_bak_role_departemen b
         WHERE TRIM(u.nik) = b.nik
           AND b.roleid_lama IS NOT NULL;
    END IF;
END;
$$;

DELETE FROM sc_mst.role_permissions
 WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M',
                        'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM',
                        'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM',
                        'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM');

DELETE FROM sc_mst.role
 WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M',
                        'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM',
                        'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM',
                        'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM');

COMMIT;

-- VERIFIKASI (kondisi sebelum migrasi): 20 role / 779 permission
SELECT COUNT(*) AS total_role FROM sc_mst.role;
SELECT COUNT(*) AS total_permission FROM sc_mst.role_permissions;
SELECT TRIM(roleid) AS roleid, COUNT(*) AS jml_user
  FROM sc_mst.user GROUP BY 1 ORDER BY 1;

-- Setelah semua yakin, tabel backup boleh dihapus:
-- DROP TABLE sc_mst.user_roleid_bak_role_departemen;
