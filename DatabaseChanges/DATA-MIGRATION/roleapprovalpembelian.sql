BEGIN;

/* ============================================================
   1. CLONE ROLE
   ============================================================ */
INSERT INTO sc_mst.role (roleid, rolename, chold, inputby, inputdate)
SELECT 'APCH', 'APPROVAL PEMBELIAN', r.chold, 'system', now()
FROM sc_mst.role r
WHERE TRIM(r.roleid) = 'PCH'
  AND NOT EXISTS (
      SELECT 1 FROM sc_mst.role x WHERE TRIM(x.roleid) = 'APCH'
  );

INSERT INTO sc_mst.role (roleid, rolename, chold, inputby, inputdate)
SELECT 'APCHUM', 'APPROVAL PEMBELIAN UMUM', r.chold, 'system', now()
FROM sc_mst.role r
WHERE TRIM(r.roleid) = 'PCHUM'
  AND NOT EXISTS (
      SELECT 1 FROM sc_mst.role x WHERE TRIM(x.roleid) = 'APCHUM'
  );

/* ============================================================
   2. CLONE ROLE PERMISSIONS
   ============================================================ */
INSERT INTO sc_mst.role_permissions
    (roleid, kodemenu, chold, a_view, a_input, a_update, a_delete,
     a_approve1, a_approve2, a_approve3, a_filter, a_report)
SELECT
    'APCH', p.kodemenu, p.chold, p.a_view, p.a_input, p.a_update, p.a_delete,
    p.a_approve1, p.a_approve2, p.a_approve3, p.a_filter, p.a_report
FROM sc_mst.role_permissions p
WHERE TRIM(p.roleid) = 'PCH'
  AND NOT EXISTS (
      SELECT 1
      FROM sc_mst.role_permissions x
      WHERE TRIM(x.roleid) = 'APCH'
        AND TRIM(x.kodemenu) = TRIM(p.kodemenu)
  );

INSERT INTO sc_mst.role_permissions
    (roleid, kodemenu, chold, a_view, a_input, a_update, a_delete,
     a_approve1, a_approve2, a_approve3, a_filter, a_report)
SELECT
    'APCHUM', p.kodemenu, p.chold, p.a_view, p.a_input, p.a_update, p.a_delete,
    p.a_approve1, p.a_approve2, p.a_approve3, p.a_filter, p.a_report
FROM sc_mst.role_permissions p
WHERE TRIM(p.roleid) = 'PCHUM'
  AND NOT EXISTS (
      SELECT 1
      FROM sc_mst.role_permissions x
      WHERE TRIM(x.roleid) = 'APCHUM'
        AND TRIM(x.kodemenu) = TRIM(p.kodemenu)
  );

/* ============================================================
   3. I.P.A.1 — APPROVE HANYA APCHUM
   ============================================================ */
UPDATE sc_mst.role_permissions
SET a_approve1 = 'f'
WHERE TRIM(kodemenu) = 'I.P.A.1'
  AND TRIM(a_approve1) = 't'
  AND TRIM(roleid) <> 'APCHUM';

UPDATE sc_mst.role_permissions
SET a_approve1 = 't'
WHERE TRIM(kodemenu) = 'I.P.A.1'
  AND TRIM(roleid) = 'APCHUM';

/* ============================================================
   4. I.P.A.3 — APPROVE HANYA APCH
   ============================================================ */
UPDATE sc_mst.role_permissions
SET a_approve1 = 'f'
WHERE TRIM(kodemenu) = 'I.P.A.3'
  AND TRIM(a_approve1) = 't'
  AND TRIM(roleid) <> 'APCH';

UPDATE sc_mst.role_permissions
SET a_approve1 = 't'
WHERE TRIM(kodemenu) = 'I.P.A.3'
  AND TRIM(roleid) = 'APCH';

/* ============================================================
   5. VERIFIKASI
   ============================================================ */
SELECT roleid, kodemenu, a_approve1
FROM sc_mst.role_permissions
WHERE TRIM(kodemenu) IN ('I.P.A.1', 'I.P.A.3')
ORDER BY kodemenu, roleid;

SELECT r.roleid, r.rolename, COUNT(p.kodemenu) AS jumlah_menu
FROM sc_mst.role r
LEFT JOIN sc_mst.role_permissions p ON TRIM(p.roleid) = TRIM(r.roleid)
WHERE TRIM(r.roleid) IN ('APCH', 'APCHUM')
GROUP BY r.roleid, r.rolename
ORDER BY r.roleid;

COMMIT;
