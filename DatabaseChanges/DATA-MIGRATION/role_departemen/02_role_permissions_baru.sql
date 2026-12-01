-- ============================================================
-- 02. ROLE PERMISSIONS ROLE BARU (36 role)
-- Sumber role lama per departemen (eksplisit, hasil kesepakatan):
--   QC : PCHUM                          SH : PCHUM
--   FA : ADM2 + ADMLTD                  M1 : PCHUM
--   M2 : PCHUM                          SM : PCHUM + SPVPRD
--   RM : PCHUM + SPVPRD                 PP : GDG + SPVPRD
--   PC : PCH                            MK : PJL
--   GA : PCHUM                          SO : ADMLTD + SPVPRD
--   D1 : SPVPRD                         D2 : SPVPRD
--   EV : PCHUM                          HC : PCHUM
--   EN : PCHUM                          IT : ADMNEW + ADMTEK
-- ADMPRD dan PRD TIDAK dipakai (ADMPRD terlalu kuat).
-- KHUSUS MK : menu I.M.B.9 (MASTER COST CENTER) diganti
--             I.M.B.1 (MASTER CUSTOMER), flag mengikuti I.M.B.9.
-- Flag : OR antar role lama (t jika salah satu role lama t).
--         Pengecualian / override (lihat flag_override):
--           SM, RM, D1, D2          -> I.P.A.6 = VIEW ONLY
--           SM, RM, D1, D2, PP      -> I.R.A.1 & I.R.A.2 = VIEW ONLY
--           MK                      -> I.M.B.1 = boleh input/update/delete
--         VIEW ONLY = view/filter/report t; input/update/delete/approve1-3 f.
-- Menu approval per departemen (lihat approval_menu):
--   default I.P.A.1 (PERMINTAAN PEMBELIAN / PP), PC -> I.P.A.3 (PO).
--   UMUM (*U) = a_approve1 'f' ; MANAGER (*M) = a_approve1 't'.
-- Perkiraan baris: 1058  (529 menu union x 2 tier)
-- Bila 02 pernah dijalankan dengan versi sebelumnya (daftar role/dept
-- berubah), jalankan 02a_reset_permission_baru.sql DULU agar tidak ada
-- sisa baris lama (karena ON CONFLICT DO NOTHING tidak menghapusnya).
-- ============================================================

BEGIN;

-- RESET permission 36 role baru agar hasil selalu sama (idempoten).
-- Hanya menyentuh role baru; role lama & sc_mst.user tidak diubah.
DELETE FROM sc_mst.role_permissions
 WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M',
                        'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM',
                        'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM',
                        'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM');

WITH dept_role(dept, roleid) AS (
    VALUES
        ('QC', 'PCHUM'),
        ('SH', 'PCHUM'),
        ('FA', 'ADM2'),
        ('FA', 'ADMLTD'),
        ('M1', 'PCHUM'),
        ('M2', 'PCHUM'),
        ('SM', 'PCHUM'),
        ('SM', 'SPVPRD'),
        ('RM', 'PCHUM'),
        ('RM', 'SPVPRD'),
        ('PP', 'GDG'),
        ('PP', 'SPVPRD'),
        ('PC', 'PCH'),
        ('MK', 'PJL'),
        ('GA', 'PCHUM'),
        ('SO', 'ADMLTD'),
        ('SO', 'SPVPRD'),
        ('D1', 'SPVPRD'),
        ('D2', 'SPVPRD'),
        ('EV', 'PCHUM'),
        ('HC', 'PCHUM'),
        ('EN', 'PCHUM'),
        ('IT', 'ADMNEW'),
        ('IT', 'ADMTEK')
),
approval_menu(base, kodemenu) AS (
    VALUES
        ('QC',   'I.P.A.1'), ('SH', 'I.P.A.1'), ('FA', 'I.P.A.1'), ('M1', 'I.P.A.1'),
        ('M2',   'I.P.A.1'), ('SM', 'I.P.A.1'), ('RM', 'I.P.A.1'), ('PPIC', 'I.P.A.1'),
        ('PC',   'I.P.A.3'), ('MK', 'I.P.A.1'), ('IRGA', 'I.P.A.1'), ('SO', 'I.P.A.1'),
        ('D1',   'I.P.A.1'), ('D2', 'I.P.A.1'), ('EV', 'I.P.A.1'), ('HC', 'I.P.A.1'),
        ('EN',   'I.P.A.1'), ('IT', 'I.P.A.1')
),
menu_map(dept, from_menu, to_menu) AS (
    VALUES
        -- MK: MASTER COST CENTER -> MASTER CUSTOMER
        ('MK', 'I.M.B.9', 'I.M.B.1')
),
flag_override(dept, kodemenu, a_view, a_input, a_update, a_delete,
              a_approve1, a_approve2, a_approve3, a_filter, a_report) AS (
    VALUES
        -- SM, RM, D1, D2 : I.P.A.6 (PENERIMAAN PEMBELIAN) = VIEW ONLY
        ('SM', 'I.P.A.6', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('RM', 'I.P.A.6', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('D1', 'I.P.A.6', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('D2', 'I.P.A.6', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        -- SM, RM, D1, D2, PP : I.R.A.1 (STANDART COST) = VIEW ONLY
        ('SM', 'I.R.A.1', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('RM', 'I.R.A.1', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('D1', 'I.R.A.1', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('D2', 'I.R.A.1', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('PP', 'I.R.A.1', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        -- SM, RM, D1, D2, PP : I.R.A.2 (BIAYA STANDART COST) = VIEW ONLY
        ('SM', 'I.R.A.2', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('RM', 'I.R.A.2', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('D1', 'I.R.A.2', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('D2', 'I.R.A.2', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        ('PP', 'I.R.A.2', 't', 'f', 'f', 'f', 'f', 'f', 'f', 't', 't'),
        -- MK (SALES) : I.M.B.1 (MASTER CUSTOMER) = boleh input/update/delete
        ('MK', 'I.M.B.1', 't', 't', 't', 't', 'f', 'f', 'f', 't', 't')
),
union_perm AS (
    SELECT dr.dept, p.kodemenu,
           bool_or(p.a_view     = 't') AS v,
           bool_or(p.a_input    = 't') AS i,
           bool_or(p.a_update   = 't') AS u_,
           bool_or(p.a_delete   = 't') AS d_,
           bool_or(p.a_approve1 = 't') AS ap1,
           bool_or(p.a_approve2 = 't') AS ap2,
           bool_or(p.a_approve3 = 't') AS ap3,
           bool_or(p.a_filter   = 't') AS flt,
           bool_or(p.a_report   = 't') AS rep
      FROM dept_role dr
      JOIN sc_mst.role_permissions p ON TRIM(p.roleid) = dr.roleid
     GROUP BY dr.dept, p.kodemenu
)
INSERT INTO sc_mst.role_permissions
      (roleid, kodemenu, chold, a_view, a_input, a_update, a_delete,
       a_approve1, a_approve2, a_approve3, a_filter, a_report)
SELECT m.base || t.tier,
       COALESCE(mm.to_menu, up.kodemenu),
       'f',
       COALESCE(fo.a_view,     CASE WHEN up.v   THEN 't' ELSE 'f' END),
       COALESCE(fo.a_input,    CASE WHEN up.i   THEN 't' ELSE 'f' END),
       COALESCE(fo.a_update,   CASE WHEN up.u_  THEN 't' ELSE 'f' END),
       COALESCE(fo.a_delete,   CASE WHEN up.d_  THEN 't' ELSE 'f' END),
       COALESCE(fo.a_approve1,
                CASE WHEN COALESCE(mm.to_menu, up.kodemenu) = am.kodemenu
                     THEN (CASE WHEN t.tier = 'M' THEN 't' ELSE 'f' END)
                     ELSE (CASE WHEN up.ap1 THEN 't' ELSE 'f' END)
                END),
       COALESCE(fo.a_approve2, CASE WHEN up.ap2 THEN 't' ELSE 'f' END),
       COALESCE(fo.a_approve3, CASE WHEN up.ap3 THEN 't' ELSE 'f' END),
       COALESCE(fo.a_filter,   CASE WHEN up.flt THEN 't' ELSE 'f' END),
       COALESCE(fo.a_report,   CASE WHEN up.rep THEN 't' ELSE 'f' END)
  FROM union_perm up
  JOIN (VALUES
        ('QC', 'QC'), ('SH', 'SH'), ('FA', 'FA'), ('M1', 'M1'), ('M2', 'M2'),
        ('SM', 'SM'), ('RM', 'RM'), ('PP', 'PPIC'), ('PC', 'PC'), ('MK', 'MK'),
        ('GA', 'IRGA'), ('SO', 'SO'), ('D1', 'D1'), ('D2', 'D2'), ('EV', 'EV'),
        ('HC', 'HC'), ('EN', 'EN'), ('IT', 'IT')
       ) AS m(dept, base) ON m.dept = up.dept
  LEFT JOIN approval_menu am ON am.base = m.base
  LEFT JOIN menu_map mm ON mm.dept = up.dept AND mm.from_menu = up.kodemenu
  LEFT JOIN flag_override fo
         ON fo.dept = up.dept
        AND fo.kodemenu = COALESCE(mm.to_menu, up.kodemenu)
  CROSS JOIN (VALUES ('U'), ('M')) AS t(tier)
ON CONFLICT (roleid, kodemenu) DO NOTHING;

COMMIT;

-- VERIFIKASI 1: total baris permission baru (harus 1058)
SELECT COUNT(*) AS total_permission_baru
  FROM sc_mst.role_permissions
 WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M', 'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM', 'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM', 'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM');

-- VERIFIKASI 2: jumlah menu per role (UMUM dan MANAGER tiap dept harus sama)
SELECT TRIM(roleid) AS roleid, COUNT(*) AS jml_menu
  FROM sc_mst.role_permissions
 WHERE TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M', 'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM', 'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM', 'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM')
 GROUP BY 1 ORDER BY 1;

-- VERIFIKASI 3: menu approval per departemen
--   default I.P.A.1 : *U = 'f', *M = 't'
--   PC (I.P.A.3)    : PCU = 'f', PCM = 't'
SELECT TRIM(roleid) AS roleid, TRIM(kodemenu) AS kodemenu, a_approve1
  FROM sc_mst.role_permissions
 WHERE TRIM(kodemenu) IN ('I.P.A.1', 'I.P.A.3')
   AND TRIM(roleid) IN ('QCU', 'QCM', 'SHU', 'SHM', 'FAU', 'FAM', 'M1U', 'M1M', 'M2U', 'M2M', 'SMU', 'SMM', 'RMU', 'RMM', 'PPICU', 'PPICM', 'PCU', 'PCM', 'MKU', 'MKM', 'IRGAU', 'IRGAM', 'SOU', 'SOM', 'D1U', 'D1M', 'D2U', 'D2M', 'EVU', 'EVM', 'HCU', 'HCM', 'ENU', 'ENM', 'ITU', 'ITM')
 ORDER BY kodemenu, roleid;

-- VERIFIKASI 4: MK harus punya I.M.B.1 (MASTER CUSTOMER), tanpa I.M.B.9
SELECT TRIM(roleid) AS roleid, TRIM(kodemenu) AS kodemenu,
       a_view, a_input, a_update, a_delete, a_filter, a_report
  FROM sc_mst.role_permissions
 WHERE TRIM(roleid) IN ('MKU', 'MKM')
   AND TRIM(kodemenu) IN ('I.M.B.1', 'I.M.B.9')
 ORDER BY roleid, kodemenu;

-- VERIFIKASI 5: SM, RM, D1, D2 -> I.P.A.6 VIEW ONLY
--   harus: a_view='t', a_input/a_update/a_delete/a_approve1='f',
--          a_filter='t', a_report='t'
SELECT TRIM(roleid) AS roleid, TRIM(kodemenu) AS kodemenu,
       a_view, a_input, a_update, a_delete, a_approve1, a_approve2, a_approve3,
       a_filter, a_report
  FROM sc_mst.role_permissions
 WHERE TRIM(kodemenu) = 'I.P.A.6'
   AND TRIM(roleid) IN ('SMU', 'SMM', 'RMU', 'RMM', 'D1U', 'D1M', 'D2U', 'D2M')
 ORDER BY roleid;

-- VERIFIKASI 6: SM, RM, D1, D2, PP -> I.R.A.1 & I.R.A.2 VIEW ONLY
SELECT TRIM(roleid) AS roleid, TRIM(kodemenu) AS kodemenu,
       a_view, a_input, a_update, a_delete, a_approve1, a_filter, a_report
  FROM sc_mst.role_permissions
 WHERE TRIM(kodemenu) IN ('I.R.A.1', 'I.R.A.2')
   AND TRIM(roleid) IN ('SMU', 'SMM', 'RMU', 'RMM', 'D1U', 'D1M', 'D2U', 'D2M', 'PPICU', 'PPICM')
 ORDER BY kodemenu, roleid;

-- VERIFIKASI 7: MK (SALES) -> I.M.B.1 MASTER CUSTOMER boleh input/update/delete
SELECT TRIM(roleid) AS roleid, TRIM(kodemenu) AS kodemenu,
       a_view, a_input, a_update, a_delete, a_approve1, a_filter, a_report
  FROM sc_mst.role_permissions
 WHERE TRIM(roleid) IN ('MKU', 'MKM')
   AND TRIM(kodemenu) = 'I.M.B.1'
 ORDER BY roleid;

