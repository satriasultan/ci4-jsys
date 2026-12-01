-- ============================================================
-- 03. SET ROLE & DEPARTEMEN USER (PETA FINAL 107 NIK)
-- Sumber peta U/M dari tim. Koreksi yang sudah disepakati:
--   05616 -> kddept SM, role SMU   (sebelumnya tercatat SO)
--   200362 -> kddept RM, role RMU  (sebelumnya tercatat GA)
-- Efek : sc_mst.user.roleid dan sc_mst.user.kddept di-set per NIK.
--        roleid lama dibackup untuk rollback (file 99).
-- Sifat: idempoten (aman dijalankan ulang).
-- Perkiraan: UPDATE 99 (8 NIK GA belum ada; diinsert oleh file 04).
-- ============================================================

BEGIN;

CREATE TABLE IF NOT EXISTS sc_mst.user_roleid_bak_role_departemen (
    nik         varchar(12) PRIMARY KEY,
    roleid_lama varchar(8),
    created_at  timestamp DEFAULT now()
);

INSERT INTO sc_mst.user_roleid_bak_role_departemen (nik, roleid_lama)
SELECT TRIM(u.nik), TRIM(u.roleid)
  FROM sc_mst.user u
 WHERE TRIM(COALESCE(u.nik, '')) <> ''
ON CONFLICT (nik) DO NOTHING;

WITH peta(nik, dept, roleid_baru) AS (VALUES
    ('04064','QC','QCU'),   ('05361','SH','SHM'),   ('04157','FA','FAU'),
    ('04551','M1','M1M'),   ('04564','M1','M1M'),   ('04698','SM','SMM'),
    ('04761','SM','SMM'),   ('04764','M1','M1M'),   ('04769','SM','SMM'),
    ('04778','M1','M1M'),   ('04787','SM','SMU'),   ('04817','SM','SMM'),
    ('04836','QC','QCM'),   ('04881','FA','FAU'),   ('04883','PC','PCM'),
    ('04903','IT','ITU'),   ('04905','PP','PPICU'), ('04911','PP','PPICU'),
    ('04938','SM','SMU'),   ('05023','PP','PPICU'), ('05024','SM','SMU'),
    ('05025','SM','SMU'),   ('05057','MK','MKM'),   ('05068','PP','PPICM'),
    ('05076','QC','QCM'),   ('05084','SM','SMU'),   ('05098','FA','FAU'),
    ('05101','GA','IRGAM'), ('05114','M2','M2M'),   ('05121','MK','MKM'),
    ('05122','M2','M2M'),   ('05170','RM','RMU'),   ('05172','PP','PPICU'),
    ('05177','QC','QCU'),   ('05193','RM','RMU'),   ('05218','RM','RMM'),
    ('05240','FA','FAM'),   ('05359','PP','PPICU'), ('05362','RM','RMU'),
    ('05370','SO','SOM'),   ('05405','SO','SOM'),   ('05406','SM','SMM'),
    ('05452','D1','D1M'),   ('05456','PC','PCU'),   ('05476','QC','QCU'),
    ('05480','IT','ITM'),   ('05481','FA','FAU'),   ('05489','EV','EVU'),
    ('05490','RM','RMU'),   ('05491','PC','PCU'),   ('05495','IT','ITM'),
    ('05498','PC','PCM'),   ('05515','PC','PCM'),   ('05516','FA','FAM'),
    ('05517','FA','FAU'),   ('05526','SM','SMU'),   ('05584','PP','PPICU'),
    ('05607','FA','FAM'),   ('05611','PP','PPICM'), ('05616','SM','SMU'),
    ('05619','D1','D1U'),   ('05621','PC','PCU'),   ('05623','SM','SMU'),
    ('05628','PP','PPICU'), ('05655','PP','PPICU'), ('05656','PP','PPICU'),
    ('05657','FA','FAU'),   ('100118','PP','PPICU'),('100134','PP','PPICU'),
    ('100284','SM','SMU'),  ('100285','PC','PCU'),  ('100313','M1','M1U'),
    ('200108','PP','PPICU'),('200169','PP','PPICU'),('200362','RM','RMU'),
    ('300325','SM','SMU'),  ('100347','SM','SMU'),  ('05690','HC','HCU'),
    ('05699','PC','PCU'),   ('05066','D2','D2M'),   ('04828','PC','PCU'),
    ('05672','SH','SHU'),   ('05685','RM','RMU'),   ('100322','PC','PCU'),
    ('05513','EN','ENU'),   ('05698','IT','ITU'),   ('05661','FA','FAU'),
    ('04145','SH','SHU'),   ('05568','PP','PPICU'), ('05582','QC','QCU'),
    ('05724','HC','HCU'),   ('100335','PP','PPICU'),('05348','RM','RMU'),
    ('05663','IT','ITU'),   ('200432','PP','PPICU'),('05021','SM','SMU'),
    ('05493','RM','RMU'),   ('05127','PP','PPICU'), ('05208','PP','PPICU'),
    ('05697','GA','IRGAU'), ('05667','GA','IRGAU'), ('04615','GA','IRGAU'),
    ('100351','GA','IRGAU'),('05457','GA','IRGAU'), ('05085','GA','IRGAM'),
    ('05613','GA','IRGAU'), ('05272','GA','IRGAU')
)
UPDATE sc_mst.user u
   SET roleid = p.roleid_baru,
       kddept = p.dept
  FROM peta p
 WHERE TRIM(u.nik) = p.nik;

COMMIT;

-- VERIFIKASI 1: total user & jumlah per departemen/role
SELECT COUNT(*) AS total_user FROM sc_mst.user;                     -- 99 sebelum 04, 107 sesudah 04

SELECT TRIM(kddept) AS dept, TRIM(roleid) AS roleid, COUNT(*) AS jml
  FROM sc_mst.user
 GROUP BY 1, 2
 ORDER BY 1, 2;

-- VERIFIKASI 2: role yang seharusnya kosong (sesuai peta)
SELECT r.roleid, COUNT(u.nik) AS jml
  FROM (VALUES ('M2U'), ('MKU'), ('SOU'), ('D2U'), ('EVM'), ('HCM'), ('ENM')) AS r(roleid)
  LEFT JOIN sc_mst.user u ON TRIM(u.roleid) = r.roleid
 GROUP BY r.roleid
 ORDER BY r.roleid;
-- harapan: seluruhnya 0

