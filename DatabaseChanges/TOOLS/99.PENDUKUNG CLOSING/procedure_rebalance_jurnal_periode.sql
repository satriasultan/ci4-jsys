/* =====================================================================================
   FILE   : assets/sql/procedure_rebalance_jurnal_periode.sql
   DB     : PostgreSQL - schema sc_trx
   TOPIK  : HITUNG ULANG JURNAL BUKU BESAR DETAIL PER PERIODE + PENGECEKAN
            (MENU I.T.D.99 - REBALANCE TOOLS)

   OBJEK  : PROCEDURE sc_trx.procedure_rebalance_jurnal_periode(
                p_periode VARCHAR,          -- 'YYYYMM' atau 'YYMM'
                p_mode    VARCHAR DEFAULT 'PREVIEW')

   -------------------------------------------------------------------------------------
   DASAR KERJA
   -------------------------------------------------------------------------------------
   Sumber data : sc_trx.transaction_dt (tanggal dokumen) untuk periode berjalan.
   Target      : sc_trx.jurnal_hd + sc_trx.jurnal_dt (buku besar detail).
   Periode     : jurnal_hd.trxdate >= awal bulan dan < awal bulan berikutnya.

   Untuk setiap baris transaction_dt non-JVGENL pada periode:
        PERFORM sc_trx.fn_post_accounting_transaction(uniqueid);
     Fungsi tersebut bersifat idempotent: jurnal POSTED/DRAFT lama dibatalkan
     (fn_cancel_accounting_transaction) lalu diposting ulang sesuai data
     transaction_dt + mapping sc_mst.journal_type_coa saat ini.
     Baris dengan accounting_effect <> 'YES' otomatis dibatalkan dan tidak
     diposting ulang.

   Untuk jurnal manual JVGENL (per dokumen JUP):
        PERFORM sc_trx.fn_reverse_jvgenl_document(docno, doctype, idbranch);
        PERFORM sc_trx.fn_post_jvgenl_document(docno, doctype, idbranch);
     Hanya diproses bila total debet = kredit > 0 dan (untuk doctype JUP)
     status sc_trx.jup = 'F'.

   Jurnal POSTED yang tidak punya lagi baris transaction_dt (orphan, selain
   JVGENL) dibatalkan dengan sc_trx.fn_cancel_journal(jurnal_id).

   -------------------------------------------------------------------------------------
   PENGECEKAN (sebelum & sesudah APPLY, dilaporkan lewat NOTICE)
   -------------------------------------------------------------------------------------
   1. Jumlah POSTED (hd/detail), total debet, total kredit, selisih.
   2. Jurnal tidak seimbang (SUM(debet) <> SUM(kredit)).
   3. Total jurnal_hd.total_debet/total_kredit tidak sama dengan SUM detail.
   4. Status jurnal_dt berbeda dengan status jurnal_hd.
   5. Duplikat POSTED untuk satu source_uniqueid (selain JVGENL).
   6. Orphan : POSTED tanpa transaction_dt (selain JVGENL).
   7. Belum posting : transaction_dt accounting_effect='YES', nilai <> 0,
      non-JVGENL, tetapi tidak punya jurnal POSTED.
   8. JVGENL belum posting : dokumen JUP status F, debet = kredit > 0,
      tetapi tidak punya jurnal JVGENL POSTED.

   -------------------------------------------------------------------------------------
   PENGAMAN
   -------------------------------------------------------------------------------------
   - Periode tertutup (closeperiod flagproses='TUTUP' / status CLOSED) DITOLAK.
   - Prosedur TIDAK COMMIT -> satu transaksi atomik dari pemanggil.
   - Jalankan PREVIEW & BACKUP (bagian 4) sebelum APPLY.

   CARA PAKAI
   -------------------------------------------------------------------------------------
   CALL sc_trx.procedure_rebalance_jurnal_periode('202612');            -- preview
   CALL sc_trx.procedure_rebalance_jurnal_periode('202612', 'APPLY');   -- hitung ulang
   ===================================================================================== */


/* =====================================================================================
   1. PROCEDURE UTAMA
   ===================================================================================== */

CREATE OR REPLACE PROCEDURE sc_trx.procedure_rebalance_jurnal_periode(
    p_periode VARCHAR,
    p_mode    VARCHAR DEFAULT 'PREVIEW'
)
LANGUAGE plpgsql
AS $procedure$
DECLARE
    c_tol CONSTANT NUMERIC(18,4) := 0.01;

    v_periode      TEXT;
    v_mode         TEXT;
    v_tgl_awal     DATE;
    v_tgl_akhir    DATE;
    v_flagproses   TEXT;
    v_statusclose  TEXT;

    v_target_dt    INTEGER := 0;
    v_target_jv    INTEGER := 0;
    v_n_rep_dt     INTEGER := 0;
    v_n_rep_jv     INTEGER := 0;
    v_n_orphan_off INTEGER := 0;

    v_hd_posted    INTEGER := 0;
    v_dt_posted    INTEGER := 0;
    v_debet        NUMERIC(18,2) := 0;
    v_kredit       NUMERIC(18,2) := 0;
    v_tidak_seimbang INTEGER := 0;
    v_hd_mismatch  INTEGER := 0;
    v_status_beda  INTEGER := 0;
    v_duplikat     INTEGER := 0;
    v_orphan       INTEGER := 0;
    v_belum        INTEGER := 0;
    v_jv_belum     INTEGER := 0;

    r              RECORD;
BEGIN

    /* ===============================================================
       0. VALIDASI MODE
       =============================================================== */
    v_mode := UPPER(BTRIM(COALESCE(p_mode, 'PREVIEW')));
    IF v_mode NOT IN ('PREVIEW','APPLY') THEN
        RAISE EXCEPTION 'p_mode harus PREVIEW atau APPLY (dikirim: %)', p_mode;
    END IF;

    /* ===============================================================
       1. VALIDASI PERIODE
       =============================================================== */
    v_periode := BTRIM(COALESCE(p_periode, ''));

    IF v_periode ~ '^[0-9]{6}$' THEN
        v_tgl_awal := to_date(v_periode || '01', 'YYYYMMDD');
    ELSIF v_periode ~ '^[0-9]{4}$' THEN
        v_periode  := '20' || v_periode;
        v_tgl_awal := to_date(v_periode || '01', 'YYYYMMDD');
    ELSE
        RAISE EXCEPTION 'Format periode harus YYYYMM (contoh 202612) atau YYMM (contoh 2612). Dikirim: %', p_periode;
    END IF;

    IF to_char(v_tgl_awal, 'YYYYMM') <> v_periode THEN
        RAISE EXCEPTION 'Periode tidak valid: % (bulan harus 01-12)', p_periode;
    END IF;

    v_tgl_akhir := (v_tgl_awal + INTERVAL '1 month')::DATE;

    /* ===============================================================
       2. PENGAMAN : PERIODE SUDAH DITUTUP
       =============================================================== */
    SELECT BTRIM(cp.flagproses),
           BTRIM(COALESCE(cp.status_closing, ''))
      INTO v_flagproses, v_statusclose
      FROM sc_trx.closeperiod cp
     WHERE BTRIM(cp.periode) IN (v_periode, RIGHT(v_periode, 4))
     ORDER BY cp.idurut DESC
     LIMIT 1;

    IF COALESCE(v_flagproses, '') = 'TUTUP'
       OR COALESCE(v_statusclose, '') = 'CLOSED' THEN
        RAISE EXCEPTION
            'Periode % sudah ditutup (flagproses=%, status=%). Buka kembali periode sebelum menghitung ulang jurnal.',
            v_periode, v_flagproses, v_statusclose;
    END IF;

    RAISE NOTICE '=== REBALANCE JURNAL BUKU BESAR periode % (% s/d %) mode % ===',
        v_periode, v_tgl_awal, (v_tgl_akhir - 1), v_mode;

    /* ===============================================================
       3. TARGET HITUNG ULANG
       =============================================================== */
    SELECT
        (SELECT count(DISTINCT d.uniqueid)
           FROM sc_trx.transaction_dt d
          WHERE d.docdate >= v_tgl_awal
            AND d.docdate <  v_tgl_akhir
            AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
            AND (UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
                 OR EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                             WHERE jh.source_uniqueid = d.uniqueid
                               AND BTRIM(jh.status) = 'POSTED'))),
        (SELECT count(*)
           FROM (
                SELECT BTRIM(d.docno) docno, BTRIM(d.doctype) doctype, BTRIM(d.idbranch) idbranch
                  FROM sc_trx.transaction_dt d
                 WHERE d.docdate >= v_tgl_awal
                   AND d.docdate <  v_tgl_akhir
                   AND BTRIM(d.journal_type::TEXT) = 'JVGENL'
                   AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
                 GROUP BY 1, 2, 3
                HAVING SUM(COALESCE(d.debet, 0)) > 0
                   AND SUM(COALESCE(d.kredit, 0)) > 0
                   AND ABS(SUM(COALESCE(d.debet, 0)) - SUM(COALESCE(d.kredit, 0))) <= c_tol
           ) x
          WHERE (x.doctype <> 'JUP'
                 OR EXISTS (SELECT 1 FROM sc_trx.jup j
                             WHERE BTRIM(j.docno) = x.docno
                               AND BTRIM(j.status) = 'F')))
      INTO v_target_dt, v_target_jv;

    RAISE NOTICE 'target : % baris transaction_dt, % dokumen JVGENL', v_target_dt, v_target_jv;

    /* ===============================================================
       4. PENGECEKAN PERIODE
       =============================================================== */
    SELECT
        (SELECT count(*) FROM sc_trx.jurnal_hd jh
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'),
        (SELECT count(*) FROM sc_trx.jurnal_dt jd
           JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'),
        (SELECT COALESCE(SUM(jd.debet), 0) FROM sc_trx.jurnal_dt jd
           JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'),
        (SELECT COALESCE(SUM(jd.kredit), 0) FROM sc_trx.jurnal_dt jd
           JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'),
        (SELECT count(*) FROM (
              SELECT jh.id
                FROM sc_trx.jurnal_hd jh
                JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
               WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
                 AND BTRIM(jh.status) = 'POSTED'
               GROUP BY jh.id
              HAVING ABS(SUM(COALESCE(jd.debet, 0)) - SUM(COALESCE(jd.kredit, 0))) > c_tol
         ) x),
        (SELECT count(*) FROM (
              SELECT jh.id
                FROM sc_trx.jurnal_hd jh
                JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
               WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
                 AND BTRIM(jh.status) = 'POSTED'
               GROUP BY jh.id
              HAVING ABS(COALESCE(MAX(jh.total_debet), 0) - SUM(COALESCE(jd.debet, 0))) > c_tol
                  OR ABS(COALESCE(MAX(jh.total_kredit), 0) - SUM(COALESCE(jd.kredit, 0))) > c_tol
         ) x),
        (SELECT count(*) FROM sc_trx.jurnal_hd jh
           JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) <> BTRIM(jd.status)),
        (SELECT count(*) FROM (
              SELECT jh.source_uniqueid
                FROM sc_trx.jurnal_hd jh
               WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
                 AND BTRIM(jh.status) = 'POSTED'
                 AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
                 AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
               GROUP BY jh.source_uniqueid
              HAVING count(*) > 1
         ) x),
        (SELECT count(*) FROM sc_trx.jurnal_hd jh
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'
            AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
            AND NOT EXISTS (SELECT 1 FROM sc_trx.transaction_dt d
                             WHERE d.uniqueid = jh.source_uniqueid)),
        (SELECT count(*) FROM sc_trx.transaction_dt d
          WHERE d.docdate >= v_tgl_awal AND d.docdate < v_tgl_akhir
            AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
            AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
            AND (COALESCE(d.total, 0) <> 0 OR COALESCE(d.nilai, 0) <> 0 OR COALESCE(d.dpp, 0) <> 0)
            AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                             WHERE jh.source_uniqueid = d.uniqueid
                               AND BTRIM(jh.status) = 'POSTED')),
        (SELECT count(*) FROM (
              SELECT BTRIM(d.docno) docno, BTRIM(d.doctype) doctype
                FROM sc_trx.transaction_dt d
               WHERE d.docdate >= v_tgl_awal AND d.docdate < v_tgl_akhir
                 AND BTRIM(d.journal_type::TEXT) = 'JVGENL'
                 AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
               GROUP BY 1, 2
              HAVING SUM(COALESCE(d.debet, 0)) > 0
                 AND SUM(COALESCE(d.kredit, 0)) > 0
                 AND ABS(SUM(COALESCE(d.debet, 0)) - SUM(COALESCE(d.kredit, 0))) <= c_tol
         ) x
         WHERE (x.doctype <> 'JUP'
                OR EXISTS (SELECT 1 FROM sc_trx.jup j
                            WHERE BTRIM(j.docno) = x.docno
                              AND BTRIM(j.status) = 'F'))
           AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                            WHERE BTRIM(jh.docno) = x.docno
                              AND BTRIM(jh.doctype) = x.doctype
                              AND BTRIM(jh.journal_type::TEXT) = 'JVGENL'
                              AND BTRIM(jh.status) = 'POSTED'))
      INTO v_hd_posted, v_dt_posted, v_debet, v_kredit,
           v_tidak_seimbang, v_hd_mismatch, v_status_beda, v_duplikat, v_orphan, v_belum, v_jv_belum;

    RAISE NOTICE 'POSTED : hd=% detail=% debet=% kredit=% selisih=%',
        v_hd_posted, v_dt_posted, v_debet, v_kredit, (v_debet - v_kredit);
    RAISE NOTICE 'masalah : belum_posting=% jvgenl_belum=% tidak_seimbang=% hd_beda=% status_beda=% duplikat=% orphan=%',
        v_belum, v_jv_belum, v_tidak_seimbang, v_hd_mismatch, v_status_beda, v_duplikat, v_orphan;

    IF v_mode <> 'APPLY' THEN
        RAISE NOTICE 'MODE PREVIEW : tidak ada data yang diubah.';
        RAISE NOTICE 'Jalankan ulang dengan mode APPLY untuk menghitung ulang jurnal periode.';
        RETURN;
    END IF;

    /* ===============================================================
       5. APPLY : HITUNG ULANG JURNAL
       =============================================================== */

    /* 5.1. Transaksi non-JVGENL : fn_post_accounting_transaction
            otomatis membatalkan jurnal lama lalu posting ulang. */
    FOR r IN
        SELECT DISTINCT d.uniqueid
          FROM sc_trx.transaction_dt d
         WHERE d.docdate >= v_tgl_awal
           AND d.docdate <  v_tgl_akhir
           AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
           AND (UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
                OR EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                            WHERE jh.source_uniqueid = d.uniqueid
                              AND BTRIM(jh.status) = 'POSTED'))
         ORDER BY 1
    LOOP
        PERFORM sc_trx.fn_post_accounting_transaction(r.uniqueid);
        v_n_rep_dt := v_n_rep_dt + 1;
    END LOOP;

    RAISE NOTICE '5.1 transaction_dt diposting ulang : % baris', v_n_rep_dt;

    /* 5.2. Jurnal manual JVGENL : reverse + post per dokumen */
    FOR r IN
        SELECT BTRIM(d.docno)    AS docno,
               BTRIM(d.doctype)  AS doctype,
               BTRIM(d.idbranch) AS idbranch
          FROM sc_trx.transaction_dt d
         WHERE d.docdate >= v_tgl_awal
           AND d.docdate <  v_tgl_akhir
           AND BTRIM(d.journal_type::TEXT) = 'JVGENL'
           AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
           AND (BTRIM(d.doctype) <> 'JUP'
                OR EXISTS (SELECT 1 FROM sc_trx.jup j
                            WHERE BTRIM(j.docno) = BTRIM(d.docno)
                              AND BTRIM(j.status) = 'F'))
         GROUP BY BTRIM(d.docno), BTRIM(d.doctype), BTRIM(d.idbranch)
        HAVING SUM(COALESCE(d.debet, 0)) > 0
           AND SUM(COALESCE(d.kredit, 0)) > 0
           AND ABS(SUM(COALESCE(d.debet, 0)) - SUM(COALESCE(d.kredit, 0))) <= c_tol
         ORDER BY 1, 2, 3
    LOOP
        PERFORM sc_trx.fn_reverse_jvgenl_document(r.docno, r.doctype, r.idbranch);
        PERFORM sc_trx.fn_post_jvgenl_document(r.docno, r.doctype, r.idbranch);
        v_n_rep_jv := v_n_rep_jv + 1;
    END LOOP;

    RAISE NOTICE '5.2 JVGENL diposting ulang : % dokumen', v_n_rep_jv;

    /* 5.3. Jurnal orphan (POSTED tanpa transaction_dt) dibatalkan */
    FOR r IN
        SELECT jh.id
          FROM sc_trx.jurnal_hd jh
         WHERE jh.trxdate >= v_tgl_awal
           AND jh.trxdate <  v_tgl_akhir
           AND BTRIM(jh.status) = 'POSTED'
           AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
           AND NOT EXISTS (SELECT 1 FROM sc_trx.transaction_dt d
                            WHERE d.uniqueid = jh.source_uniqueid)
         ORDER BY jh.id
    LOOP
        PERFORM sc_trx.fn_cancel_journal(r.id);
        v_n_orphan_off := v_n_orphan_off + 1;
    END LOOP;

    RAISE NOTICE '5.3 jurnal orphan dibatalkan : % header', v_n_orphan_off;

    /* ===============================================================
       6. PENGECEKAN SETELAH APPLY
       =============================================================== */
    SELECT
        (SELECT COALESCE(SUM(jd.debet), 0) FROM sc_trx.jurnal_dt jd
           JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'),
        (SELECT COALESCE(SUM(jd.kredit), 0) FROM sc_trx.jurnal_dt jd
           JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'),
        (SELECT count(*) FROM (
              SELECT jh.id FROM sc_trx.jurnal_hd jh
                JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
               WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
                 AND BTRIM(jh.status) = 'POSTED'
               GROUP BY jh.id
              HAVING ABS(SUM(COALESCE(jd.debet, 0)) - SUM(COALESCE(jd.kredit, 0))) > c_tol
         ) x),
        (SELECT count(*) FROM (
              SELECT jh.source_uniqueid FROM sc_trx.jurnal_hd jh
               WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
                 AND BTRIM(jh.status) = 'POSTED'
                 AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
                 AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
               GROUP BY jh.source_uniqueid HAVING count(*) > 1
         ) x),
        (SELECT count(*) FROM sc_trx.jurnal_hd jh
          WHERE jh.trxdate >= v_tgl_awal AND jh.trxdate < v_tgl_akhir
            AND BTRIM(jh.status) = 'POSTED'
            AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
            AND NOT EXISTS (SELECT 1 FROM sc_trx.transaction_dt d
                             WHERE d.uniqueid = jh.source_uniqueid)),
        (SELECT count(*) FROM sc_trx.transaction_dt d
          WHERE d.docdate >= v_tgl_awal AND d.docdate < v_tgl_akhir
            AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
            AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
            AND (COALESCE(d.total, 0) <> 0 OR COALESCE(d.nilai, 0) <> 0 OR COALESCE(d.dpp, 0) <> 0)
            AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                             WHERE jh.source_uniqueid = d.uniqueid
                               AND BTRIM(jh.status) = 'POSTED'))
      INTO v_debet, v_kredit, v_tidak_seimbang, v_duplikat, v_orphan, v_belum;

    RAISE NOTICE '6 POSTED setelah hitung ulang : debet=% kredit=% selisih=%',
        v_debet, v_kredit, (v_debet - v_kredit);
    RAISE NOTICE '6 sisa masalah : tidak_seimbang=% duplikat=% orphan=% belum_posting=%',
        v_tidak_seimbang, v_duplikat, v_orphan, v_belum;

    IF ABS(v_debet - v_kredit) > c_tol
       OR v_tidak_seimbang > 0
       OR v_duplikat > 0
       OR v_orphan > 0
       OR v_belum > 0 THEN
        RAISE WARNING
            'Jurnal periode % masih memiliki masalah (tidak_seimbang=%, duplikat=%, orphan=%, belum_posting=%). Periksa mapping COA / status dokumen.',
            v_periode, v_tidak_seimbang, v_duplikat, v_orphan, v_belum;
    ELSE
        RAISE NOTICE '=== SELESAI : jurnal periode % seimbang & lengkap ===', v_periode;
    END IF;

END;
$procedure$;


/* =====================================================================================
   2. PREVIEW PER DOKUMEN + JENIS JURNAL (READ ONLY)
      Ganti tanggal periode di dua tempat pada dtg/jg.
   ===================================================================================== */
WITH dtg AS (
    SELECT BTRIM(d.docno)              AS docno,
           BTRIM(d.doctype)            AS doctype,
           BTRIM(d.journal_type::TEXT) AS jt,
           MIN(d.docdate)              AS trxdate,
           COUNT(*)                    AS n_dt,
           COUNT(*) FILTER (
                WHERE BTRIM(d.journal_type::TEXT) <> 'JVGENL'
                  AND (COALESCE(d.total, 0) <> 0
                       OR COALESCE(d.nilai, 0) <> 0
                       OR COALESCE(d.dpp, 0) <> 0)
           )                           AS n_dt_val,
           SUM(CASE WHEN BTRIM(d.journal_type::TEXT) = 'JVGENL'
                    THEN COALESCE(d.debet, 0)
                    ELSE COALESCE(d.total, 0) END) AS expected
      FROM sc_trx.transaction_dt d
     WHERE d.docdate >= DATE '2026-12-01'
       AND d.docdate <  DATE '2027-01-01'
       AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
     GROUP BY 1, 2, 3
), jg AS (
    SELECT BTRIM(jh.docno)              AS docno,
           BTRIM(jh.doctype)            AS doctype,
           BTRIM(jh.journal_type::TEXT) AS jt,
           COUNT(*) FILTER (WHERE BTRIM(jh.status) = 'POSTED')    AS n_posted,
           COUNT(*) FILTER (WHERE BTRIM(jh.status) = 'CANCELLED') AS n_cancelled,
           ROUND(SUM(COALESCE(jh.total_debet, 0))
                 FILTER (WHERE BTRIM(jh.status) = 'POSTED'), 2)   AS debet,
           ROUND(SUM(COALESCE(jh.total_kredit, 0))
                 FILTER (WHERE BTRIM(jh.status) = 'POSTED'), 2)   AS kredit
      FROM sc_trx.jurnal_hd jh
     WHERE jh.trxdate >= DATE '2026-12-01'
       AND jh.trxdate <  DATE '2027-01-01'
     GROUP BY 1, 2, 3
), keys AS (
    SELECT docno, doctype, jt FROM dtg
    UNION
    SELECT docno, doctype, jt FROM jg
)
SELECT k.docno,
       k.doctype,
       k.jt,
       d.trxdate,
       COALESCE(d.n_dt, 0)               AS n_dt,
       COALESCE(d.expected, 0)           AS expected,
       CASE WHEN k.jt = 'JVGENL' THEN 1 ELSE COALESCE(d.n_dt_val, 0) END AS expected_post,
       COALESCE(g.n_posted, 0)           AS n_posted,
       COALESCE(g.n_cancelled, 0)        AS n_cancelled,
       COALESCE(g.debet, 0)              AS debet,
       COALESCE(g.kredit, 0)             AS kredit,
       ROUND(COALESCE(g.debet, 0) - COALESCE(g.kredit, 0), 2) AS balance,
       ROUND(COALESCE(d.expected, 0) - COALESCE(g.debet, 0), 2) AS selisih,
       CASE
           WHEN COALESCE(g.n_posted, 0) > 0 AND COALESCE(d.n_dt, 0) = 0 THEN 'ORPHAN'
           WHEN COALESCE(g.n_posted, 0) = 0 AND COALESCE(d.n_dt, 0) = 0
                AND COALESCE(g.n_cancelled, 0) > 0 THEN 'DIBATALKAN'
           WHEN COALESCE(d.n_dt, 0) > 0
                AND (CASE WHEN k.jt = 'JVGENL' THEN 1 ELSE COALESCE(d.n_dt_val, 0) END) = 0
                AND COALESCE(g.n_posted, 0) = 0 THEN 'TANPA_NILAI'
           WHEN COALESCE(g.n_posted, 0) <
                (CASE WHEN k.jt = 'JVGENL' THEN 1 ELSE COALESCE(d.n_dt_val, 0) END) THEN 'BELUM_POSTING'
           WHEN COALESCE(g.n_posted, 0) >
                (CASE WHEN k.jt = 'JVGENL' THEN 1 ELSE COALESCE(d.n_dt_val, 0) END) THEN 'BANYAK_POSTED'
           WHEN ABS(COALESCE(g.debet, 0) - COALESCE(g.kredit, 0)) > 0.01 THEN 'TIDAK_SEIMBANG'
           WHEN ABS(COALESCE(d.expected, 0) - COALESCE(g.debet, 0)) > 0.01
                AND NOT EXISTS (
                    SELECT 1 FROM sc_mst.journal_type_coa m
                     WHERE BTRIM(m.journal_type::TEXT) = k.jt
                       AND UPPER(BTRIM(COALESCE(m.value_source, ''))) = 'COST'
                       AND BTRIM(COALESCE(m.active, '')) = 'YES'
                ) THEN 'SELISIH_NILAI'
           ELSE 'OK'
       END AS status_aksi
  FROM keys k
  LEFT JOIN dtg d ON d.docno = k.docno AND d.doctype = k.doctype AND d.jt = k.jt
  LEFT JOIN jg  g ON g.docno = k.docno AND g.doctype = k.doctype AND g.jt = k.jt
 ORDER BY CASE
              WHEN COALESCE(g.n_posted, 0) = 0 THEN 0
              WHEN ABS(COALESCE(g.debet, 0) - COALESCE(g.kredit, 0)) > 0.01 THEN 1
              ELSE 2
          END,
          k.docno, k.jt;


/* =====================================================================================
   3. PENGECEKAN PERIODE (READ ONLY)
   ===================================================================================== */

/* 3.1. Keseimbangan total periode. Harus selisih = 0. */
SELECT count(*)                                AS n_posted_dt,
       ROUND(SUM(COALESCE(jd.debet, 0)), 2)   AS debet,
       ROUND(SUM(COALESCE(jd.kredit, 0)), 2)  AS kredit,
       ROUND(SUM(COALESCE(jd.debet, 0)) - SUM(COALESCE(jd.kredit, 0)), 2) AS selisih
  FROM sc_trx.jurnal_dt jd
  JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
 WHERE jh.trxdate >= DATE '2026-12-01'
   AND jh.trxdate <  DATE '2027-01-01'
   AND BTRIM(jh.status) = 'POSTED';

/* 3.2. Header tidak seimbang / total header beda dengan detail. Harus 0 baris. */
SELECT jh.id, BTRIM(jh.docno) docno, BTRIM(jh.doctype) doctype,
       BTRIM(jh.journal_type::TEXT) jt, jh.trxdate,
       jh.total_debet, jh.total_kredit,
       ROUND(SUM(COALESCE(jd.debet, 0)), 2)  AS detail_debet,
       ROUND(SUM(COALESCE(jd.kredit, 0)), 2) AS detail_kredit
  FROM sc_trx.jurnal_hd jh
  JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
 WHERE jh.trxdate >= DATE '2026-12-01'
   AND jh.trxdate <  DATE '2027-01-01'
   AND BTRIM(jh.status) = 'POSTED'
 GROUP BY jh.id, jh.docno, jh.doctype, jh.journal_type, jh.trxdate,
          jh.total_debet, jh.total_kredit
HAVING ABS(SUM(COALESCE(jd.debet, 0)) - SUM(COALESCE(jd.kredit, 0))) > 0.01
    OR ABS(COALESCE(jh.total_debet, 0) - SUM(COALESCE(jd.debet, 0))) > 0.01
    OR ABS(COALESCE(jh.total_kredit, 0) - SUM(COALESCE(jd.kredit, 0))) > 0.01;

/* 3.3. Status detail berbeda dengan status header. Harus 0 baris. */
SELECT count(*) AS n
  FROM sc_trx.jurnal_hd jh
  JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
 WHERE jh.trxdate >= DATE '2026-12-01'
   AND jh.trxdate <  DATE '2027-01-01'
   AND BTRIM(jh.status) <> BTRIM(jd.status);

/* 3.4. Duplikat POSTED per source_uniqueid (selain JVGENL). Harus 0 baris. */
SELECT jh.source_uniqueid, count(*) AS n, MIN(BTRIM(jh.docno)) docno
  FROM sc_trx.jurnal_hd jh
 WHERE jh.trxdate >= DATE '2026-12-01'
   AND jh.trxdate <  DATE '2027-01-01'
   AND BTRIM(jh.status) = 'POSTED'
   AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
   AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
 GROUP BY jh.source_uniqueid
HAVING count(*) > 1;

/* 3.5. Orphan : POSTED tanpa transaction_dt (selain JVGENL). Harus 0 baris. */
SELECT jh.id, jh.uniqueid, BTRIM(jh.docno) docno, BTRIM(jh.doctype) doctype,
       BTRIM(jh.journal_type::TEXT) jt, jh.trxdate, jh.total_debet, jh.total_kredit
  FROM sc_trx.jurnal_hd jh
 WHERE jh.trxdate >= DATE '2026-12-01'
   AND jh.trxdate <  DATE '2027-01-01'
   AND BTRIM(jh.status) = 'POSTED'
   AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
   AND NOT EXISTS (SELECT 1 FROM sc_trx.transaction_dt d
                    WHERE d.uniqueid = jh.source_uniqueid);

/* 3.6. Belum posting : transaction_dt bernilai & accounting_effect YES tanpa jurnal POSTED. */
SELECT BTRIM(d.docno) docno, BTRIM(d.doctype) doctype, BTRIM(d.journal_type::TEXT) jt,
       MIN(d.docdate) tgl, count(*) n_baris,
       ROUND(SUM(COALESCE(d.total, 0)), 2) total
  FROM sc_trx.transaction_dt d
 WHERE d.docdate >= DATE '2026-12-01'
   AND d.docdate <  DATE '2027-01-01'
   AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
   AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
   AND (COALESCE(d.total, 0) <> 0 OR COALESCE(d.nilai, 0) <> 0 OR COALESCE(d.dpp, 0) <> 0)
   AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                    WHERE jh.source_uniqueid = d.uniqueid
                      AND BTRIM(jh.status) = 'POSTED')
 GROUP BY BTRIM(d.docno), BTRIM(d.doctype), BTRIM(d.journal_type::TEXT)
 ORDER BY 1;

/* 3.7. JVGENL belum posting (dokumen JUP status F, debet = kredit > 0). */
SELECT x.docno, x.doctype, x.debet, x.kredit
  FROM (
       SELECT BTRIM(d.docno) docno, BTRIM(d.doctype) doctype,
              ROUND(SUM(COALESCE(d.debet, 0)), 2)  debet,
              ROUND(SUM(COALESCE(d.kredit, 0)), 2) kredit
         FROM sc_trx.transaction_dt d
        WHERE d.docdate >= DATE '2026-12-01'
          AND d.docdate <  DATE '2027-01-01'
          AND BTRIM(d.journal_type::TEXT) = 'JVGENL'
          AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
        GROUP BY 1, 2
       HAVING SUM(COALESCE(d.debet, 0)) > 0
          AND SUM(COALESCE(d.kredit, 0)) > 0
          AND ABS(SUM(COALESCE(d.debet, 0)) - SUM(COALESCE(d.kredit, 0))) <= 0.01
  ) x
 WHERE (x.doctype <> 'JUP'
        OR EXISTS (SELECT 1 FROM sc_trx.jup j
                    WHERE BTRIM(j.docno) = x.docno AND BTRIM(j.status) = 'F'))
   AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                    WHERE BTRIM(jh.docno) = x.docno
                      AND BTRIM(jh.doctype) = x.doctype
                      AND BTRIM(jh.journal_type::TEXT) = 'JVGENL'
                      AND BTRIM(jh.status) = 'POSTED');


/* =====================================================================================
   4. BACKUP & ROLLBACK (jalankan MANUAL sebelum APPLY)
   -------------------------------------------------------------------------------------
   Prosedur ini idempotent: bila hasil dianggap salah, perbaiki sumber
   (transaction_dt / mapping sc_mst.journal_type_coa) lalu jalankan ulang APPLY.
   Backup berikut disediakan untuk kondisi darurat.
   ===================================================================================== */

/* 4.1. BACKUP jurnal periode (ganti tanggal 2 tempat) */
CREATE TABLE sc_trx.bak_jurnal_hd_periode AS
SELECT * FROM sc_trx.jurnal_hd
 WHERE trxdate >= DATE '2026-12-01'
   AND trxdate <  DATE '2027-01-01';

CREATE TABLE sc_trx.bak_jurnal_dt_periode AS
SELECT jd.*
  FROM sc_trx.jurnal_dt jd
  JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
 WHERE jh.trxdate >= DATE '2026-12-01'
   AND jh.trxdate <  DATE '2027-01-01';

/* 4.2. ROLLBACK (hati-hati; jalankan dalam satu transaksi)
   BEGIN;
   DELETE FROM sc_trx.jurnal_dt jd
    USING sc_trx.jurnal_hd jh
    WHERE jh.id = jd.jurnal_id
      AND jh.trxdate >= DATE '2026-12-01'
      AND jh.trxdate <  DATE '2027-01-01';

   DELETE FROM sc_trx.jurnal_hd
    WHERE trxdate >= DATE '2026-12-01'
      AND trxdate <  DATE '2027-01-01';

   INSERT INTO sc_trx.jurnal_hd SELECT * FROM sc_trx.bak_jurnal_hd_periode;
   INSERT INTO sc_trx.jurnal_dt SELECT * FROM sc_trx.bak_jurnal_dt_periode;
   COMMIT;

   Setelah rollback, jalankan ulang PREVIEW untuk memastikan kondisi jurnal.
*/

-- 4.3. Bersihkan backup setelah yakin (opsional, manual)
-- DROP TABLE sc_trx.bak_jurnal_hd_periode;
-- DROP TABLE sc_trx.bak_jurnal_dt_periode;
