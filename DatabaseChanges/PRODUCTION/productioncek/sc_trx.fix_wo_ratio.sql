/* =====================================================================================
   FILE   : writable/sql/sc_trx.fix_wo_ratio.sql
   DB     : PostgreSQL - schema sc_trx
   TOPIK  : perbaikan qty/totalcost detail + summary BOM pada WORKING ORDER (WO)
            yang rasio buildfor (WO vs BOM) tidak konsisten.

   -------------------------------------------------------------------------------------
   AKAR MASALAH PADA PROCEDURE LAMA
   -------------------------------------------------------------------------------------
   1. KUNCI RELASI SALAH (fatal).
      Pada sc_trx.workingorder_bom_mst :
          docno  = nomor BOM    (contoh BOM/2612/PT0001)
          docref = nomor WO     (contoh WO/2612/PA0001)
      Pada sc_trx.workingorder_bom_dtl :
          docref = nomor WO    (contoh WO/2612/PA0001)
          docno  = nomor BOM   (contoh BOM/2612/PT0001)
      Procedure lama memakai wd.docno = docno WO, sehingga :
          - STEP 1 (update detail)     -> 0 baris (tidak ada yang ter-update)
          - STEP 2 (subquery summary)  -> kosong    (header tidak ter-update)
      Procedure tetap menulis "WO difix" walau tidak ada data yang berubah.

      Catatan kolom docnotmp : pada data periode 202612 diisi sama dengan docno,
      tetapi KOSONG pada 10 dari 25 WO (WO/2612/PA0014..PA0021, WO3/2612/PB0001,
      PB0002). Report aplikasi sendiri (M_Report) menghubungkan header WO ke BOM
      lewat docno, jadi procedure ini memakai docno sebagai kunci utama dan
      docnotmp hanya sebagai cadangan bila docno bukan nomor BOM terdaftar.

   2. Join BOM detail tidak memakai UPPER(BTRIM(...)) di semua kolom kunci,
      sehingga baris dengan spasi / beda huruf bisa terlewat.

   3. Tidak ada validasi struktur (jumlah & isi detail WO vs BOM) dan tidak ada
      transaction / verifikasi ulang.

   -------------------------------------------------------------------------------------
   DEFINISI VALID (sama dengan query pengecekan)
   -------------------------------------------------------------------------------------
   rasio             = wo.buildfor / bom.buildfor
   expected_ttlprice = ROUND(bom.ttlprice * rasio, 4)
   VALID   bila |wo.ttlprice - expected_ttlprice| <  0.01
   INVALID bila |wo.ttlprice - expected_ttlprice| >= 0.01  (buildfor WO <> buildfor BOM)

   Kaidah hitung yang dipakai (proportional, sesuai maksud procedure lama) :
       qty       = ROUND(COALESCE(bom.qty,0)       * rasio, 4)
       totalcost = ROUND(COALESCE(bom.totalcost,0) * rasio, 4)
   Kolom qty numeric(18,4) memaksa pembulatan 4 desimal. Sisa pembulatan
   (maks 0.01 x jumlah baris) dibebankan ke satu baris terbesar agar
   SUM(detail.totalcost) = ROUND(bom.ttlprice * rasio, 4) persis, sehingga
   header ttlprice dan total detail tetap rekonsiliasi.

   Catatan hasil pemeriksaan data (periode 202612) - 25 WO :
   24 WO berstatus FIX, 1 WO sudah valid (WO/2612/PA0022 dengan rasio 2).
   - Baris workingorder_bom_dtl sudah terskala (selisih qty maks 0.0001), tetapi
     totalcost hasil hitungan aplikasi melenceng dari bom.totalcost x rasio :
     maks 1,5439 per baris (WO2/2612/PA0001) dan maks 0,4007 per WO
     (WO/2612/PA0008). STEP 1 menyeragamkan kembali ke nilai BOM x rasio.
   - Yang paling rusak adalah HEADER :
       a. 10 WO (WO/2612/PA0014..PA0021 dan WO3/2612/PB0001..PB0002) :
          ttlprice = bom.ttlprice apa adanya (belum dikali rasio) dan ttlcost
          berisi total seluruh detail (bukan hanya kategori COST).
          Contoh WO3/2612/PB0001 : ttlprice 613.954,11 -> 7.158.704,92 dan
          ttlcost 7.158.704,92 -> 0,00 (seluruh detailnya kategori MATERIAL).
       b. 14 WO lain hanya selisih pembulatan (maks 1,5598 pada WO2) dari
          expected_ttlprice.
   - Sisa pembulatan per WO dari metode di atas maks 0.0002 (jauh di bawah
     0.01 x jumlah baris), sehingga STEP 2 cukup menyesuaikan pecahan
     0.0001-0.0002 saja.
   - Header selalu dihitung ulang dari detail (STEP 3), jadi kasus (a) dan (b)
     sama-sama beres dan total detail = header = expected_ttlprice.

   -------------------------------------------------------------------------------------
   PENGAMAN (SKIP)
   -------------------------------------------------------------------------------------
   WO dilewati (tidak diubah sama sekali) dan dilaporkan lewat NOTICE bila :
   - buildfor BOM/WO = 0                     -> rasio tidak terdefinisi
   - bom.ttlprice = 0                        -> hasil rasio selalu 0
   - detail WO kosong                        -> tidak ada yang bisa dihitung
   - jumlah/relasi baris WO <> BOM           -> struktur tidak sebanding
   - |SUM(bom_dtl.totalcost x rasio) - ROUND(bom.ttlprice x rasio,4)|
     > 0.01 x jumlah baris                   -> header BOM sendiri tidak
                                                konsisten; perbaiki BOM dulu
   WO seperti ini TIDAK bisa dibuat VALID hanya dengan rasio, jadi lebih aman
   dibiarkan dan direview manual daripada menghasilkan angka yang salah.

   -------------------------------------------------------------------------------------
   CATATAN PEMAKAIAN
   -------------------------------------------------------------------------------------
   - Jalankan di DB TEST dahulu.
   - Backup manual (opsional, jalankan sendiri bila perlu) :
        CREATE TABLE sc_trx.bak_wobom_dtl_202612 AS
        SELECT * FROM sc_trx.workingorder_bom_dtl
         WHERE docdate >= TO_DATE('202612','YYYYMM')
           AND docdate <  (TO_DATE('202612','YYYYMM') + INTERVAL '1 month');

        CREATE TABLE sc_trx.bak_wobom_mst_202612 AS
        SELECT * FROM sc_trx.workingorder_bom_mst
         WHERE docdate >= TO_DATE('202612','YYYYMM')
           AND docdate <  (TO_DATE('202612','YYYYMM') + INTERVAL '1 month');
   - Trigger sc_trx.tr_mst_bom_mst hanya ada di sc_trx.bom_mst (status F->C / F->E),
     tidak menyentuh workingorder_bom_mst / workingorder_bom_dtl, jadi aman.
   - Procedure idempoten: dijalankan 2x, run kedua tidak mengubah baris apa pun
     (WO yang sudah VALID berstatus OK).
   ===================================================================================== */

BEGIN;

/* =====================================================================================
   1. PROCEDURE PERBAIKAN
   ===================================================================================== */
CREATE OR REPLACE PROCEDURE sc_trx.fix_wo_ratio(
    p_periode VARCHAR DEFAULT TO_CHAR(CURRENT_DATE, 'YYYYMM')
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_tgl_awal      DATE;
    v_tgl_akhir     DATE;
    v_cnt_target    INTEGER := 0;   -- WO yang akan diperbaiki
    v_cnt_ok        INTEGER := 0;   -- WO yang sudah valid
    v_cnt_skip      INTEGER := 0;   -- WO yang dilewati (perlu review manual)
    v_cnt_wo        INTEGER := 0;   -- WO yang ter-update
    v_cnt_dtl       INTEGER := 0;   -- baris detail ter-update
    v_cnt_bal       INTEGER := 0;   -- baris penyeimbang pembulatan
    v_cnt_mst       INTEGER := 0;   -- header ter-update
    v_cnt_tanpa_bom INTEGER := 0;   -- WO periode tanpa docnotmp / BOM tidak ada
    v_cnt_after     INTEGER := 0;   -- WO yang masih INVALID setelah proses
    v_rec           RECORD;
BEGIN
    /* ---------------------------------------------------------------
       VALIDASI PARAMETER
       --------------------------------------------------------------- */
    IF p_periode IS NULL OR BTRIM(p_periode) !~ '^[0-9]{6}$' THEN
        RAISE EXCEPTION
            'Parameter p_periode harus format YYYYMM (contoh 202612). Diterima: %',
            COALESCE(p_periode, 'NULL');
    END IF;

    v_tgl_awal  := TO_DATE(p_periode, 'YYYYMM');
    v_tgl_akhir := (v_tgl_awal + INTERVAL '1 month')::date;

    /* ---------------------------------------------------------------
       TEMP TABLE DAFTAR TARGET + HASIL VALIDASI STRUKTUR
       --------------------------------------------------------------- */
    DROP TABLE IF EXISTS tmp_wo_ratio_fix;

    CREATE TEMP TABLE tmp_wo_ratio_fix (
        bom_docno         VARCHAR(40),
        wo_docno          VARCHAR(40),
        rasio             NUMERIC,
        bom_buildfor      NUMERIC,
        wo_buildfor       NUMERIC,
        bom_ttlprice      NUMERIC,
        wo_ttlprice       NUMERIC,
        expected_ttlprice NUMERIC,
        n_dtl             INTEGER,
        status            VARCHAR(10),   -- FIX / OK / SKIP
        keterangan        TEXT
    ) ON COMMIT DROP;

    /* ---------------------------------------------------------------
       STEP 0 : DAFTAR WO PERIODE + VALIDASI STRUKTUR DETAIL
       --------------------------------------------------------------- */
    INSERT INTO tmp_wo_ratio_fix (
        bom_docno, wo_docno, rasio, bom_buildfor, wo_buildfor,
        bom_ttlprice, wo_ttlprice, expected_ttlprice, n_dtl, status, keterangan
    )
    WITH wsrc AS (
        /* KUNCI RELASI : docno = nomor BOM (dipakai report & master),
                          docnotmp = legacy, hanya dipakai bila docno bukan
                          nomor BOM yang terdaftar. */
        SELECT BTRIM(w.docref)     AS wo_docno,
               CASE WHEN EXISTS (SELECT 1
                                   FROM sc_trx.bom_mst bx
                                  WHERE BTRIM(bx.docno) = BTRIM(w.docno))
                    THEN BTRIM(w.docno)
                    ELSE BTRIM(w.docnotmp)
               END                 AS bom_docno,
               w.buildfor::numeric AS wo_buildfor,
               w.ttlprice::numeric AS wo_ttlprice
          FROM sc_trx.workingorder_bom_mst w
         WHERE w.docdate >= v_tgl_awal
           AND w.docdate <  v_tgl_akhir
    ),
    base AS (
        SELECT s.wo_docno,
               s.bom_docno,
               s.wo_buildfor,
               s.wo_ttlprice,
               b.buildfor::numeric AS bom_buildfor,
               b.ttlprice::numeric AS bom_ttlprice
          FROM wsrc s
          JOIN sc_trx.bom_mst b
            ON BTRIM(b.docno) = s.bom_docno
    ),
    calc AS (
        SELECT base.*,
               CASE WHEN COALESCE(wo_buildfor, 0)  <> 0
                     AND COALESCE(bom_buildfor, 0) <> 0
                    THEN wo_buildfor / bom_buildfor
               END AS rasio
          FROM base
    ),
    cek AS (
        SELECT c.*,
               ROUND(c.bom_ttlprice * c.wo_buildfor / NULLIF(c.bom_buildfor, 0), 4) AS expected_ttlprice,
               (SELECT COALESCE(SUM(ROUND(COALESCE(bd.totalcost, 0)::numeric
                                         * (c.wo_buildfor / NULLIF(c.bom_buildfor, 0)), 4)), 0)
                  FROM sc_trx.bom_dtl bd
                 WHERE BTRIM(bd.docno) = c.bom_docno) AS sum_m1,
               (SELECT COUNT(*)
                  FROM sc_trx.workingorder_bom_dtl d
                 WHERE BTRIM(d.docref) = c.wo_docno
                   AND BTRIM(d.docno)  = c.bom_docno) AS n_dtl,
               (SELECT COUNT(*)
                  FROM sc_trx.bom_dtl bd
                 WHERE BTRIM(bd.docno) = c.bom_docno) AS n_bom_dtl,
               (SELECT COUNT(*)
                  FROM sc_trx.workingorder_bom_dtl d
                  JOIN sc_trx.bom_dtl bd
                    ON BTRIM(bd.docno) = c.bom_docno
                   AND UPPER(BTRIM(bd.doctype))        = UPPER(BTRIM(d.doctype))
                   AND UPPER(BTRIM(bd.doctype_detail)) = UPPER(BTRIM(d.doctype_detail))
                   AND BTRIM(bd.idbarang)              = BTRIM(d.idbarang)
                 WHERE BTRIM(d.docref) = c.wo_docno
                   AND BTRIM(d.docno)  = c.bom_docno) AS n_match
          FROM calc c
    )
    SELECT c.bom_docno,
           c.wo_docno,
           c.rasio,
           c.bom_buildfor,
           c.wo_buildfor,
           c.bom_ttlprice,
           c.wo_ttlprice,
           c.expected_ttlprice,
           c.n_dtl,
           CASE
               WHEN c.rasio IS NULL                             THEN 'SKIP'
               WHEN COALESCE(c.bom_ttlprice, 0) = 0             THEN 'SKIP'
               WHEN COALESCE(c.n_dtl, 0) = 0                    THEN 'SKIP'
               WHEN c.n_dtl <> c.n_match
                 OR c.n_bom_dtl <> c.n_match                    THEN 'SKIP'
               WHEN ABS(c.sum_m1 - c.expected_ttlprice)
                    > 0.01 * GREATEST(c.n_dtl, 1)               THEN 'SKIP'
               WHEN ABS(c.wo_ttlprice - c.expected_ttlprice) < 0.01 THEN 'OK'
               ELSE 'FIX'
           END,
           CASE
               WHEN c.rasio IS NULL THEN
                    'buildfor BOM/WO = 0, rasio tidak dapat dihitung'
               WHEN COALESCE(c.bom_ttlprice, 0) = 0 THEN
                    'bom.ttlprice = 0'
               WHEN COALESCE(c.n_dtl, 0) = 0 THEN
                    'detail WO kosong'
               WHEN c.n_dtl <> c.n_match OR c.n_bom_dtl <> c.n_match THEN
                    'struktur detail WO <> BOM (WO=' || COALESCE(c.n_dtl, 0)::text ||
                    ', BOM=' || COALESCE(c.n_bom_dtl, 0)::text ||
                    ', match=' || COALESCE(c.n_match, 0)::text || ')'
               WHEN ABS(c.sum_m1 - c.expected_ttlprice)
                    > 0.01 * GREATEST(c.n_dtl, 1) THEN
                    'bom header <> SUM(bom_dtl x rasio): selisih ' ||
                    ROUND(c.sum_m1 - c.expected_ttlprice, 4)::text ||
                    ' - perbaiki BOM dulu'
               WHEN ABS(c.wo_ttlprice - c.expected_ttlprice) < 0.01 THEN
                    'sudah valid'
               ELSE
                    'selisih ' || ROUND(c.wo_ttlprice - c.expected_ttlprice, 4)::text ||
                    ' | rasio ' || ROUND(c.rasio, 8)::text
           END
      FROM cek c;

    SELECT COUNT(*) FILTER (WHERE status = 'FIX'),
           COUNT(*) FILTER (WHERE status = 'OK'),
           COUNT(*) FILTER (WHERE status = 'SKIP')
      INTO v_cnt_target, v_cnt_ok, v_cnt_skip
      FROM tmp_wo_ratio_fix;

    /* WO periode yang tidak bisa diperiksa karena BOM-nya tidak ada */
    SELECT COUNT(*)
      INTO v_cnt_tanpa_bom
      FROM sc_trx.workingorder_bom_mst w
     WHERE w.docdate >= v_tgl_awal
       AND w.docdate <  v_tgl_akhir
       AND NOT EXISTS (SELECT 1
                         FROM sc_trx.bom_mst b
                        WHERE BTRIM(b.docno) IN (BTRIM(w.docno), BTRIM(w.docnotmp)));

    FOR v_rec IN
        SELECT wo_docno, bom_docno, keterangan
          FROM tmp_wo_ratio_fix
         WHERE status = 'SKIP'
         ORDER BY wo_docno
    LOOP
        RAISE NOTICE 'SKIP WO % (BOM %) : %',
            v_rec.wo_docno, v_rec.bom_docno, v_rec.keterangan;
    END LOOP;

    IF v_cnt_target = 0 THEN
        RAISE NOTICE '====================================================';
        RAISE NOTICE 'TIDAK ADA WO YANG PERLU DIPERBAIKI';
        RAISE NOTICE 'PERIODE          : %', p_periode;
        RAISE NOTICE 'WO sudah valid   : %', v_cnt_ok;
        RAISE NOTICE 'WO dilewati      : %', v_cnt_skip;
        RAISE NOTICE 'WO tanpa BOM     : %', v_cnt_tanpa_bom;
        RAISE NOTICE '====================================================';
        RETURN;
    END IF;

    /* ---------------------------------------------------------------
       STEP 1 : UPDATE DETAIL WORKING ORDER
                qty       = bom.qty       x rasio
                totalcost = bom.totalcost x rasio

       KUNCI  : wd.docref = nomor WO, wd.docno = nomor BOM
       --------------------------------------------------------------- */
    UPDATE sc_trx.workingorder_bom_dtl wd
       SET qty        = ROUND(COALESCE(bd.qty, 0)::numeric       * t.rasio, 4),
           totalcost  = ROUND(COALESCE(bd.totalcost, 0)::numeric * t.rasio, 4),
           updateby   = COALESCE(NULLIF(BTRIM(wd.updateby), ''), 'SYSTEM-FIX'),
           updatedate = NOW()
      FROM sc_trx.bom_dtl bd
      JOIN tmp_wo_ratio_fix t
        ON t.status = 'FIX'
       AND BTRIM(bd.docno) = t.bom_docno
     WHERE BTRIM(wd.docref) = t.wo_docno
       AND BTRIM(wd.docno)  = t.bom_docno
       AND UPPER(BTRIM(bd.doctype))        = UPPER(BTRIM(wd.doctype))
       AND UPPER(BTRIM(bd.doctype_detail)) = UPPER(BTRIM(wd.doctype_detail))
       AND BTRIM(bd.idbarang)              = BTRIM(wd.idbarang);

    GET DIAGNOSTICS v_cnt_dtl = ROW_COUNT;

    /* ---------------------------------------------------------------
       STEP 2 : PENYEBAB PEMBULATAN (BALANCING)
                Selisih sisa pembulatan 4 desimal (maks 0.01 x jumlah baris)
                dibebankan ke satu baris dengan totalcost terbesar, supaya
                SUM(detail.totalcost) = expected_ttlprice persis.
                Selisih yang lebih besar TIDAK diadjust (itu bukan pembulatan,
                tetapi data yang harus direview manual).
       --------------------------------------------------------------- */
    WITH sums AS (
        SELECT BTRIM(d.docref) AS wo_docno,
               BTRIM(d.docno)  AS bom_docno,
               SUM(COALESCE(d.totalcost, 0)) AS ttl,
               COUNT(*) AS n
          FROM sc_trx.workingorder_bom_dtl d
          JOIN tmp_wo_ratio_fix t
            ON t.status = 'FIX'
           AND t.wo_docno  = BTRIM(d.docref)
           AND t.bom_docno = BTRIM(d.docno)
         GROUP BY 1, 2
    ),
    sel AS (
        SELECT t.wo_docno,
               t.bom_docno,
               t.expected_ttlprice,
               s.ttl,
               s.n,
               ROUND(t.expected_ttlprice - s.ttl, 4) AS diff
          FROM tmp_wo_ratio_fix t
          JOIN sums s
            ON s.wo_docno  = t.wo_docno
           AND s.bom_docno = t.bom_docno
         WHERE t.status = 'FIX'
           AND ABS(ROUND(t.expected_ttlprice - s.ttl, 4)) >= 0.0001
           AND ABS(t.expected_ttlprice - s.ttl) <= 0.01 * GREATEST(s.n, 1)
    ),
    pick AS (
        SELECT sel.*, d0.uniqueid, d0.idurut
          FROM sel
          CROSS JOIN LATERAL (
                SELECT d1.uniqueid, d1.idurut
                  FROM sc_trx.workingorder_bom_dtl d1
                 WHERE BTRIM(d1.docref) = sel.wo_docno
                   AND BTRIM(d1.docno)  = sel.bom_docno
                 ORDER BY COALESCE(d1.totalcost, 0) DESC, d1.idurut
                 LIMIT 1
          ) d0
    )
    UPDATE sc_trx.workingorder_bom_dtl d
       SET totalcost  = ROUND(COALESCE(d.totalcost, 0) + pick.diff, 4),
           updateby   = COALESCE(NULLIF(BTRIM(d.updateby), ''), 'SYSTEM-FIX'),
           updatedate = NOW()
      FROM pick
     WHERE BTRIM(d.docref) = pick.wo_docno
       AND BTRIM(d.docno)  = pick.bom_docno
       AND d.uniqueid      = pick.uniqueid
       AND d.idurut        = pick.idurut;

    GET DIAGNOSTICS v_cnt_bal = ROW_COUNT;

    /* ---------------------------------------------------------------
       STEP 3 : HITUNG ULANG HEADER (SUMMARY) DARI DETAIL
                ttlmaterial = SUM(totalcost) MATERIAL
                ttlcost     = SUM(totalcost) COST
                ttlwip      = SUM(totalcost) WIP
                ttlprice    = ttlmaterial + ttlcost + ttlwip
       KUNCI : wm.docno = nomor BOM, wm.docref = nomor WO
       --------------------------------------------------------------- */
    WITH sums AS (
        SELECT BTRIM(d.docref) AS wo_docno,
               BTRIM(d.docno)  AS bom_docno,
               COALESCE(SUM(d.totalcost) FILTER (
                   WHERE UPPER(BTRIM(d.doctype_detail)) = 'MATERIAL'), 0) AS ttl_material,
               COALESCE(SUM(d.totalcost) FILTER (
                   WHERE UPPER(BTRIM(d.doctype_detail)) = 'COST'), 0)     AS ttl_cost,
               COALESCE(SUM(d.totalcost) FILTER (
                   WHERE UPPER(BTRIM(d.doctype_detail)) = 'WIP'), 0)      AS ttl_wip
          FROM sc_trx.workingorder_bom_dtl d
          JOIN tmp_wo_ratio_fix t
            ON t.status = 'FIX'
           AND t.wo_docno  = BTRIM(d.docref)
           AND t.bom_docno = BTRIM(d.docno)
         GROUP BY 1, 2
    )
    UPDATE sc_trx.workingorder_bom_mst wm
       SET ttlmaterial = s.ttl_material,
           ttlcost     = s.ttl_cost,
           ttlwip      = s.ttl_wip,
           ttlprice    = s.ttl_material + s.ttl_cost + s.ttl_wip,
           updateby    = COALESCE(NULLIF(BTRIM(wm.updateby), ''), 'SYSTEM-FIX'),
           updatedate  = NOW()
      FROM sums s
     WHERE BTRIM(wm.docref) = s.wo_docno
       AND BTRIM(wm.docno)  = s.bom_docno;

    GET DIAGNOSTICS v_cnt_mst = ROW_COUNT;
    v_cnt_wo := v_cnt_target;

    /* ---------------------------------------------------------------
       STEP 4 : VERIFIKASI ULANG (definisi INVALID yang sama)
       --------------------------------------------------------------- */
    WITH wsrc AS (
        SELECT BTRIM(w.docref)     AS wo_docno,
               CASE WHEN EXISTS (SELECT 1
                                   FROM sc_trx.bom_mst bx
                                  WHERE BTRIM(bx.docno) = BTRIM(w.docno))
                    THEN BTRIM(w.docno)
                    ELSE BTRIM(w.docnotmp)
               END                 AS bom_docno,
               w.buildfor::numeric AS wo_buildfor,
               w.ttlprice::numeric AS wo_ttlprice
          FROM sc_trx.workingorder_bom_mst w
         WHERE w.docdate >= v_tgl_awal
           AND w.docdate <  v_tgl_akhir
    ),
    base AS (
        SELECT s.wo_docno,
               s.wo_buildfor,
               s.wo_ttlprice,
               b.buildfor::numeric AS bom_buildfor,
               b.ttlprice::numeric AS bom_ttlprice
          FROM wsrc s
          JOIN sc_trx.bom_mst b
            ON BTRIM(b.docno) = s.bom_docno
         WHERE COALESCE(b.buildfor, 0) <> 0
           AND COALESCE(s.wo_buildfor, 0) <> 0
    )
    SELECT COUNT(*)
      INTO v_cnt_after
      FROM base
     WHERE ABS(wo_ttlprice -
               ROUND(bom_ttlprice * wo_buildfor / bom_buildfor, 4)) >= 0.01;

    /* ---------------------------------------------------------------
       STEP 5 : LOG RINGKASAN
       --------------------------------------------------------------- */
    RAISE NOTICE '====================================================';
    RAISE NOTICE 'PERIODE             : %', p_periode;
    RAISE NOTICE 'WO target (FIX)     : %', v_cnt_target;
    RAISE NOTICE 'WO sudah valid (OK) : %', v_cnt_ok;
    RAISE NOTICE 'WO dilewati (SKIP)  : %', v_cnt_skip;
    RAISE NOTICE 'WO tanpa BOM        : %', v_cnt_tanpa_bom;
    RAISE NOTICE 'WO diproses         : %', v_cnt_wo;
    RAISE NOTICE 'detail ter-update   : % baris', v_cnt_dtl;
    RAISE NOTICE 'baris penyeimbang   : % baris', v_cnt_bal;
    RAISE NOTICE 'header ter-update   : % baris', v_cnt_mst;
    RAISE NOTICE 'WO INVALID sisa     : %', v_cnt_after;
    RAISE NOTICE 'STATUS              : %',
        CASE WHEN v_cnt_after = 0
             THEN 'SUKSES'
             ELSE 'CEK-LOG (ada WO dilewati / perlu review manual)'
        END;
    RAISE NOTICE '====================================================';

    IF v_cnt_mst <> v_cnt_wo THEN
        RAISE WARNING
            'Header ter-update (%) tidak sama dengan WO diproses (%). Cek LOG.',
            v_cnt_mst, v_cnt_wo;
    END IF;

END;
$$;

COMMIT;

/* =====================================================================================
   2. QUERY PENGECEKAN  (ganti '202612' sesuai periode yang diuji)
   ===================================================================================== */

/* -------------------------------------------------------------------------------------
   2.1. PENGECEKAN UTAMA - WO VALID / INVALID
        VALID bila |wo.ttlprice - ROUND(bom.ttlprice x rasio, 4)| < 0.01
   ------------------------------------------------------------------------------------- */
WITH wsrc AS (
    SELECT
        BTRIM(w.docref)        AS docno_wo,
        w.docdate,
        BTRIM(w.idbarang_jadi) AS idbarang_jadi,
        w.nmbarang_jadi,
        w.buildfor             AS wo_buildfor,
        w.ttlprice             AS wo_ttlprice,
        CASE WHEN EXISTS (SELECT 1 FROM sc_trx.bom_mst bx
                           WHERE BTRIM(bx.docno) = BTRIM(w.docno))
             THEN BTRIM(w.docno)
             ELSE BTRIM(w.docnotmp)
        END                    AS docno_bom
    FROM sc_trx.workingorder_bom_mst w
    WHERE w.docdate >= TO_DATE('202612', 'YYYYMM')
      AND w.docdate <  (TO_DATE('202612', 'YYYYMM') + INTERVAL '1 month')
),
base AS (
    SELECT
        s.docno_wo,
        s.docno_bom,
        s.docdate,
        s.idbarang_jadi,
        s.nmbarang_jadi,
        s.wo_buildfor,
        b.buildfor             AS bom_buildfor,
        s.wo_ttlprice,
        b.ttlprice             AS bom_ttlprice,
        (SELECT COUNT(*)
           FROM sc_trx.workingorder_bom_dtl d
          WHERE BTRIM(d.docref) = s.docno_wo
            AND BTRIM(d.docno)  = s.docno_bom) AS n_dtl
    FROM wsrc s
    JOIN sc_trx.bom_mst b
      ON BTRIM(b.docno) = s.docno_bom
    WHERE COALESCE(b.buildfor, 0) <> 0
      AND COALESCE(s.wo_buildfor, 0) <> 0
),
calc AS (
    SELECT
        *,
        wo_buildfor::numeric / bom_buildfor::numeric AS rasio_buildfor,
        ROUND((wo_buildfor::numeric / bom_buildfor::numeric - 1) * 100, 4) AS persen_perubahan,
        ROUND(bom_ttlprice::numeric * (wo_buildfor::numeric / bom_buildfor::numeric), 4) AS expected_ttlprice
    FROM base
)
SELECT
    docno_wo,
    docno_bom,
    docdate,
    idbarang_jadi,
    nmbarang_jadi,
    n_dtl,
    bom_buildfor,
    wo_buildfor,
    rasio_buildfor,
    persen_perubahan,
    bom_ttlprice,
    wo_ttlprice,
    expected_ttlprice,
    ROUND(wo_ttlprice::numeric - expected_ttlprice, 4) AS selisih_ttlprice,
    CASE
        WHEN ABS(wo_ttlprice::numeric - expected_ttlprice) < 0.01 THEN 'VALID'
        ELSE 'INVALID'
    END AS status
FROM calc
WHERE ROUND(wo_buildfor::numeric, 4) <> ROUND(bom_buildfor::numeric, 4)
ORDER BY docno_wo;

/* -------------------------------------------------------------------------------------
   2.2. WO PERIODE YANG TIDAK IKUT DIPERIKSA (BOM tidak ditemukan)
        WO ini tidak bisa divalidasi dengan rumus rasio karena tidak punya BOM acuan.
        Perlu review manual. Setelah procedure dijalankan, query ini harus KOSONG
        untuk periode 202612 (semua WO punya BOM).
   ------------------------------------------------------------------------------------- */
SELECT
    BTRIM(w.docref)        AS docno_wo,
    w.docdate,
    BTRIM(w.idbarang_jadi) AS idbarang_jadi,
    w.buildfor,
    w.ttlprice,
    'BOM ' || COALESCE(NULLIF(BTRIM(w.docno), ''), '(kosong)') ||
    ' / ' || COALESCE(NULLIF(BTRIM(w.docnotmp), ''), '(kosong)') ||
    ' TIDAK ADA' AS keterangan
FROM sc_trx.workingorder_bom_mst w
WHERE w.docdate >= TO_DATE('202612', 'YYYYMM')
  AND w.docdate <  (TO_DATE('202612', 'YYYYMM') + INTERVAL '1 month')
  AND NOT EXISTS (SELECT 1 FROM sc_trx.bom_mst b
                   WHERE BTRIM(b.docno) IN (BTRIM(w.docno), BTRIM(w.docnotmp)))
ORDER BY docno_wo;

/* -------------------------------------------------------------------------------------
   2.3. REKONSILIASI HEADER vs DETAIL
        Selisih harus 0 (kecuali WO yang masih SKIP / belum diproses).
   ------------------------------------------------------------------------------------- */
SELECT
    BTRIM(w.docref) AS docno_wo,
    BTRIM(w.docno)  AS docno_bom,
    w.ttlprice,
    d.ttl_detail,
    ROUND(w.ttlprice::numeric - d.ttl_detail, 4) AS selisih_header_detail,
    d.n_dtl
FROM sc_trx.workingorder_bom_mst w
LEFT JOIN (
    SELECT BTRIM(docref) AS wo_docno,
           BTRIM(docno)  AS bom_docno,
           SUM(COALESCE(totalcost, 0)) AS ttl_detail,
           COUNT(*) AS n_dtl
      FROM sc_trx.workingorder_bom_dtl
     GROUP BY 1, 2
) d ON d.wo_docno = BTRIM(w.docref) AND d.bom_docno = BTRIM(w.docno)
WHERE w.docdate >= TO_DATE('202612', 'YYYYMM')
  AND w.docdate <  (TO_DATE('202612', 'YYYYMM') + INTERVAL '1 month')
ORDER BY docno_wo;

/* -------------------------------------------------------------------------------------
   2.4. CEK DETAIL TERHADAP BOM
        qty       harus = ROUND(bom.qty       x rasio, 4)
        totalcost harus = ROUND(bom.totalcost x rasio, 4)
        (toleransi 0.01 untuk baris penyeimbang pembulatan)
        Kolom *_beda harus 0 dan max_qty_selisih harus 0.000000.
        max_tc_selisih boleh sampai 0.0002, hanya pada 1 baris penyeimbang
        pembulatan per WO (di bawah toleransi 0.01).
   ------------------------------------------------------------------------------------- */
WITH wsrc AS (
    SELECT BTRIM(w.docref) AS wo_docno,
           CASE WHEN EXISTS (SELECT 1 FROM sc_trx.bom_mst bx
                              WHERE BTRIM(bx.docno) = BTRIM(w.docno))
                THEN BTRIM(w.docno)
                ELSE BTRIM(w.docnotmp)
           END             AS bom_docno,
           w.buildfor::numeric AS wo_buildfor
      FROM sc_trx.workingorder_bom_mst w
     WHERE w.docdate >= TO_DATE('202612', 'YYYYMM')
       AND w.docdate <  (TO_DATE('202612', 'YYYYMM') + INTERVAL '1 month')
),
base AS (
    SELECT s.wo_docno,
           s.bom_docno,
           s.wo_buildfor / NULLIF(b.buildfor::numeric, 0) AS rasio
      FROM wsrc s
      JOIN sc_trx.bom_mst b
        ON BTRIM(b.docno) = s.bom_docno
     WHERE COALESCE(b.buildfor, 0) <> 0
       AND COALESCE(s.wo_buildfor, 0) <> 0
)
SELECT
    b.wo_docno,
    COUNT(*) AS n_dtl,
    COUNT(*) FILTER (
        WHERE ABS(COALESCE(d.qty, 0) - ROUND(COALESCE(bd.qty, 0) * b.rasio, 4)) > 0.0001
    ) AS qty_beda,
    COUNT(*) FILTER (
        WHERE ABS(COALESCE(d.totalcost, 0) - ROUND(COALESCE(bd.totalcost, 0) * b.rasio, 4)) > 0.01
    ) AS totalcost_beda,
    ROUND(MAX(ABS(COALESCE(d.qty, 0) - ROUND(COALESCE(bd.qty, 0) * b.rasio, 4))), 6) AS max_qty_selisih,
    ROUND(MAX(ABS(COALESCE(d.totalcost, 0) - ROUND(COALESCE(bd.totalcost, 0) * b.rasio, 4))), 4) AS max_tc_selisih
FROM base b
JOIN sc_trx.workingorder_bom_dtl d
  ON BTRIM(d.docref) = b.wo_docno
 AND BTRIM(d.docno)  = b.bom_docno
JOIN sc_trx.bom_dtl bd
  ON BTRIM(bd.docno) = b.bom_docno
 AND UPPER(BTRIM(bd.doctype))        = UPPER(BTRIM(d.doctype))
 AND UPPER(BTRIM(bd.doctype_detail)) = UPPER(BTRIM(d.doctype_detail))
 AND BTRIM(bd.idbarang)              = BTRIM(d.idbarang)
GROUP BY b.wo_docno
ORDER BY b.wo_docno;

/* =====================================================================================
   3. EKSEKUSI PERBAIKAN
      Idempoten: WO yang sudah VALID berstatus OK dan tidak disentuh lagi.
      Perhatikan NOTICE: detail ter-update, header ter-update, WO INVALID sisa.
   ===================================================================================== */
CALL sc_trx.fix_wo_ratio('202612');

/* Setelah CALL, jalankan ulang query 2.1 - seluruh WO harus berstatus VALID.
   WO yang muncul di query 2.2 (nomor BOM di docno maupun docnotmp tidak ada di
   sc_trx.bom_mst) tidak akan pernah VALID karena tidak punya BOM acuan, dan
   harus diperbaiki di data master. */
