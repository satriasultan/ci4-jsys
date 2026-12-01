-- ============================================================
-- 04. INSERT 8 USER GA YANG BELUM ADA
-- username = NIK, password awal = NIK (md5 x3, sama dengan login),
-- role & dept sesuai peta final (7 x IRGAU + 1 x IRGAM).
-- Sifat: idempoten (NOT EXISTS per NIK). Aman diulang.
-- ============================================================

INSERT INTO sc_mst.user
      (branch, nik, username, passwordweb, expdate, hold_id, inputby, inputdate,
       roleid, lang, kddept, nmlengkap, idbranchjob, nmbranchjob)
SELECT v.branch, v.nik, v.nik, v.pwd, '2055-10-22', 'NO', 'MIGRATION', now(),
       v.roleid, 'english', 'GA', v.nm, v.brjob, v.nmbr
  FROM (VALUES
    ('01','05697', 'f600d0cb4e6a812a89861438f53efe3b','IRGAU','FINA ROKHIMAH',            '01',   'PT JATIM TAMAN STEEL MFG'),
    ('01','05667', '8272ae56cdbe72e1717d18d0245b401d','IRGAU','INTAN LIANNA ALIFATMAYA',   '01.02','PLANT II'),
    ('01','04615', '8889c4361b85b4d72d4ea1ca5d4fa827','IRGAU','ZAINAL KHARIS',             '01.01','PLANT I'),
    ('01','100351','91352648d0492c6e69a74d9a65dc3230','IRGAU','ATHALLAH NABIL FAWWAZ',    '01.01','PLANT I'),
    ('01','05457', '065497a31758eca2251aa42d3fa574e7','IRGAU','AHMAD SAIFUDDIN',           '01.01','PLANT I'),
    ('01','05085', 'c3f2121ff56ba75110bcec92d9645f02','IRGAM','ANANTO ADIWIRAWAN',         '01',   'PT JATIM TAMAN STEEL MFG'),
    ('01','05613', '4d7c246dcbd962919c7159129c64a1fa','IRGAU','IDO NUGROHO WAHYU CAHYONO', '01.02','PLANT II'),
    ('01','05272', '834ac35ea0e4555384c342e50ba5a034','IRGAU','IDA KUSNIATI',              '01.02','PLANT II')
  ) AS v(branch, nik, pwd, roleid, nm, brjob, nmbr)
 WHERE NOT EXISTS (SELECT 1 FROM sc_mst.user u WHERE TRIM(u.nik) = v.nik);

-- VERIFIKASI: total user harus 107; 8 user GA di atas harus muncul
SELECT COUNT(*) AS total_user FROM sc_mst.user;

SELECT TRIM(nik) AS nik, TRIM(roleid) AS roleid, TRIM(kddept) AS kddept, TRIM(nmlengkap) AS nama
  FROM sc_mst.user
 WHERE TRIM(nik) IN ('05697', '05667', '04615', '100351', '05457', '05085', '05613', '05272')
 ORDER BY nik;
