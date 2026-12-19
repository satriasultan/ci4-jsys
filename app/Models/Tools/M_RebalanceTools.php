<?php

namespace App\Models\Tools;

use CodeIgniter\Model;

/**
 * Model halaman Rebalance Tools (menu I.T.D.99).
 *
 * - q_preview()      : simulasi rata-rata bergerak (READ ONLY, tanpa prosedur DB)
 * - q_scope_summary(): rekap baris/qty/nilai per kategori periode
 * - exe_rebalance()  : CALL sc_trx.procedure_rebalance_persediaan(...)
 * - q_post_check()   : sisa beda setelah APPLY (verifikasi)
 */
class M_RebalanceTools extends Model
{
    /** Pilihan scope yang dikenal prosedur (harus sama dengan assets/sql). */
    public const SCOPE_OPTIONS = [
        'PENERIMAAN'  => 'Penerimaan (LPB / GR / Saldo Awal)',
        'PENGELUARAN' => 'Pengeluaran Barang',
        'PEMAKAIAN'   => 'Pemakaian Barang (STKOUT / PMKBRG)',
        'PRODUKSI'    => 'Penggunaan Barang Produksi (WOISSU / MR)',
    ];

    private const PROC_NAME   = 'sc_trx.procedure_rebalance_persediaan';
    private const PROC_SIG    = 'sc_trx.procedure_rebalance_persediaan(character varying,character varying,character varying)';
    private const PROC_KURS_NAME = 'sc_trx.procedure_rebalance_kurs_penerimaan';
    private const PROC_JURNAL_NAME = 'sc_trx.procedure_rebalance_jurnal_periode';
    private const SCOPE_ALL   = 'ALL';

    /** doctype untuk kategori pemakaian / produksi (UPPER, BTRIM). */
    private const DOCTYPE_PEMAKAIAN = "('PMKBRG','PEMAKAIAN','PEMAKAIANBRG','BKUAR','BONKELUAR')";
    private const DOCTYPE_PRODUKSI  = "('MATERIALRELEASE','WORKORDERISSUE','WORKORDER','PRODUKSI','MR','WIPISSUE')";
    private const JTYPE_TRANSFER    = "('TRFWHS','BINMOV','BRNTRF')";

    /* =====================================================================
     * STATUS OBJEK PROCEDURE
     * ===================================================================== */
    public function procedure_info(): array
    {
        $row = $this->query_row(
            "SELECT n.nspname || '.' || p.proname AS name,
                    pg_get_function_arguments(p.oid) AS args
               FROM pg_proc p
               JOIN pg_namespace n ON n.oid = p.pronamespace
              WHERE n.nspname = 'sc_trx'
                AND p.proname = 'procedure_rebalance_persediaan'
              LIMIT 1"
        );

        return [
            'ready' => $row !== [],
            'name'  => $row['name'] ?? self::PROC_NAME,
            'args'  => $row['args'] ?? '',
            'signature' => self::PROC_SIG,
        ];
    }

    /* =====================================================================
     * DAFTAR PERIODE (dari sc_trx.stkblc)
     * ===================================================================== */
    /* =====================================================================
     * STATUS OBJEK PROCEDURE KURS PENERIMAAN
     * ===================================================================== */
    public function procedure_kurs_info(): array
    {
        $row = $this->query_row(
            "SELECT n.nspname || '.' || p.proname AS name,
                    pg_get_function_arguments(p.oid) AS args
               FROM pg_proc p
               JOIN pg_namespace n ON n.oid = p.pronamespace
              WHERE n.nspname = 'sc_trx'
                AND p.proname = 'procedure_rebalance_kurs_penerimaan'
              LIMIT 1"
        );

        return [
            'ready'     => $row !== [],
            'name'      => $row['name'] ?? 'sc_trx.procedure_rebalance_kurs_penerimaan',
            'args'      => $row['args'] ?? '',
            'signature' => 'sc_trx.procedure_rebalance_kurs_penerimaan(character varying,character varying)',
        ];
    }

    public function q_periode_list(int $limit = 18): array
    {
        $limit = max(1, min(60, $limit));

        return $this->query_rows(
            "SELECT to_char(docdate, 'YYYYMM')              AS periode,
                    min(docdate)                            AS tgl_awal,
                    max(docdate)                            AS tgl_akhir,
                    count(*)                                AS baris
               FROM sc_trx.stkblc
              WHERE UPPER(BTRIM(COALESCE(grouptype, 'STOCK'))) = 'STOCK'
              GROUP BY 1
              ORDER BY 1 DESC
              LIMIT {$limit}"
        );
    }

    /* =====================================================================
     * RINGKASAN PER KATEGORI (cepat, tanpa simulasi HPP)
     * ===================================================================== */
    /* =====================================================================
     * PREVIEW PENYESUAIAN KURS PENERIMAAN (LPB) - READ ONLY
     * ---------------------------------------------------------------------
     * Kurs baru = rate terakhir sc_mst.exchangerate (join sc_mst.currency)
     * dengan exchangedate <= lpb.docdate.
     * ===================================================================== */
    public function q_kurs_preview(string $periode): array
    {
        [$awal, $akhir] = $this->periode_bounds($periode);

        $sql = <<<SQL
WITH lpbx AS (
    SELECT BTRIM(h.docno)             AS docno,
           h.docdate,
           UPPER(BTRIM(h.currcode))   AS currcode,
           COALESCE(h.kurs, 0)        AS kurs_lama,
           er.nilai                   AS kurs_baru
      FROM sc_trx.lpb h
      LEFT JOIN LATERAL (
           SELECT e.nilai
             FROM sc_mst.exchangerate e
             JOIN sc_mst.currency c ON c.id = e.idcurr
            WHERE UPPER(BTRIM(c.currcode)) = UPPER(BTRIM(h.currcode))
              AND e.exchangedate::date <= h.docdate
            ORDER BY e.exchangedate DESC, e.id DESC
            LIMIT 1
      ) er ON TRUE
     WHERE h.docdate >= ?
       AND h.docdate <  ?
       AND UPPER(BTRIM(COALESCE(h.currcode, 'IDR'))) <> 'IDR'
       AND UPPER(BTRIM(COALESCE(h.status, 'F'))) = 'F'
), agg AS (
    SELECT l.docno,
           count(dt.uniqueid)            AS n_dt,
           COALESCE(SUM(dt.total), 0)    AS total_dt_lama,
           COALESCE(SUM(ROUND(COALESCE(d.nilai, 0) * l.kurs_baru, 4)
                      + ROUND(COALESCE(d.nilaipajak, 0) * l.kurs_baru, 4)), 0) AS total_baru
      FROM lpbx l
      JOIN sc_trx.lpb_dtl d
        ON BTRIM(d.docno) = l.docno
       AND UPPER(BTRIM(COALESCE(d.currcode, l.currcode))) = l.currcode
      LEFT JOIN sc_trx.transaction_dt dt
             ON BTRIM(dt.docno) = l.docno
            AND BTRIM(dt.source_uniqueid) = BTRIM(d.uniqueid)
            AND BTRIM(dt.journal_type::TEXT) = 'GRNREC'
            AND UPPER(BTRIM(COALESCE(dt.currcode, l.currcode))) = l.currcode
     GROUP BY l.docno
)
SELECT l.docno,
       l.docdate,
       l.currcode,
       l.kurs_lama,
       l.kurs_baru,
       ROUND(l.kurs_baru - l.kurs_lama, 6)      AS selisih_kurs,
       a.n_dt,
       a.total_dt_lama,
       a.total_baru,
       ROUND(a.total_baru - a.total_dt_lama, 2) AS selisih_nilai,
       CASE
           WHEN l.kurs_baru IS NULL THEN 'TANPA_KURS'
           WHEN a.n_dt = 0 THEN 'TANPA_TRANSAKSI_DT'
           WHEN ABS(l.kurs_lama - l.kurs_baru) <= 0.000001
            AND ABS(a.total_baru - a.total_dt_lama) <= 0.01 THEN 'SESUAI'
           ELSE 'BEDA_KURS'
       END                                      AS status_aksi
  FROM lpbx l
  JOIN agg a ON a.docno = l.docno
 ORDER BY ABS(a.total_baru - a.total_dt_lama) DESC, l.docno
SQL;

        return $this->query_rows($sql, [$awal, $akhir]);
    }

    /* =====================================================================
     * STATUS OBJEK PROCEDURE JURNAL BUKU BESAR
     * ===================================================================== */
    public function procedure_jurnal_info(): array
    {
        $row = $this->query_row(
            "SELECT n.nspname || '.' || p.proname AS name,
                    pg_get_function_arguments(p.oid) AS args
               FROM pg_proc p
               JOIN pg_namespace n ON n.oid = p.pronamespace
              WHERE n.nspname = 'sc_trx'
                AND p.proname = 'procedure_rebalance_jurnal_periode'
              LIMIT 1"
        );

        return [
            'ready'     => $row !== [],
            'name'      => $row['name'] ?? 'sc_trx.procedure_rebalance_jurnal_periode',
            'args'      => $row['args'] ?? '',
            'signature' => 'sc_trx.procedure_rebalance_jurnal_periode(character varying,character varying)',
        ];
    }

    /* =====================================================================
     * PENGECEKAN JURNAL PERIODE (READ ONLY)
     * ===================================================================== */
    public function q_jurnal_summary(string $periode): array
    {
        [$awal, $akhir] = $this->periode_bounds($periode);

        $sql = <<<SQL
SELECT
    (SELECT count(*) FROM sc_trx.jurnal_hd jh
      WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
        AND BTRIM(jh.status) = 'POSTED') AS hd_posted,
    (SELECT count(*) FROM sc_trx.jurnal_dt jd
       JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
      WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
        AND BTRIM(jh.status) = 'POSTED') AS dt_posted,
    (SELECT COALESCE(SUM(jd.debet), 0) FROM sc_trx.jurnal_dt jd
       JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
      WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
        AND BTRIM(jh.status) = 'POSTED') AS debet,
    (SELECT COALESCE(SUM(jd.kredit), 0) FROM sc_trx.jurnal_dt jd
       JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
      WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
        AND BTRIM(jh.status) = 'POSTED') AS kredit,
    (SELECT count(*) FROM (
          SELECT jh.id FROM sc_trx.jurnal_hd jh
            JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
           WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
             AND BTRIM(jh.status) = 'POSTED'
           GROUP BY jh.id
          HAVING ABS(SUM(COALESCE(jd.debet,0)) - SUM(COALESCE(jd.kredit,0))) > 0.01
     ) x) AS tidak_seimbang,
    (SELECT count(*) FROM (
          SELECT jh.id FROM sc_trx.jurnal_hd jh
            JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
           WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
             AND BTRIM(jh.status) = 'POSTED'
           GROUP BY jh.id
          HAVING ABS(COALESCE(MAX(jh.total_debet),0) - SUM(COALESCE(jd.debet,0))) > 0.01
              OR ABS(COALESCE(MAX(jh.total_kredit),0) - SUM(COALESCE(jd.kredit,0))) > 0.01
     ) x) AS hd_beda,
    (SELECT count(*) FROM sc_trx.jurnal_hd jh
       JOIN sc_trx.jurnal_dt jd ON jd.jurnal_id = jh.id
      WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
        AND BTRIM(jh.status) <> BTRIM(jd.status)) AS status_beda,
    (SELECT count(*) FROM (
          SELECT jh.source_uniqueid FROM sc_trx.jurnal_hd jh
           WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
             AND BTRIM(jh.status) = 'POSTED'
             AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
             AND jh.uniqueid NOT LIKE 'JRNL-REV-%'
           GROUP BY jh.source_uniqueid HAVING count(*) > 1
     ) x) AS duplikat,
    (SELECT count(*) FROM sc_trx.jurnal_hd jh
      WHERE jh.trxdate >= DATE '{$awal}' AND jh.trxdate < DATE '{$akhir}'
        AND BTRIM(jh.status) = 'POSTED'
        AND BTRIM(jh.journal_type::TEXT) <> 'JVGENL'
        AND NOT EXISTS (SELECT 1 FROM sc_trx.transaction_dt d
                         WHERE d.uniqueid = jh.source_uniqueid)) AS orphan,
    (SELECT count(*) FROM sc_trx.transaction_dt d
      WHERE d.docdate >= DATE '{$awal}' AND d.docdate < DATE '{$akhir}'
        AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
        AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
        AND (COALESCE(d.total,0) <> 0 OR COALESCE(d.nilai,0) <> 0 OR COALESCE(d.dpp,0) <> 0)
        AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                         WHERE jh.source_uniqueid = d.uniqueid
                           AND BTRIM(jh.status) = 'POSTED')) AS belum,
    (SELECT count(*) FROM (
          SELECT BTRIM(d.docno) docno, BTRIM(d.doctype) doctype
            FROM sc_trx.transaction_dt d
           WHERE d.docdate >= DATE '{$awal}' AND d.docdate < DATE '{$akhir}'
             AND BTRIM(d.journal_type::TEXT) = 'JVGENL'
             AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
           GROUP BY 1, 2
          HAVING SUM(COALESCE(d.debet,0)) > 0
             AND SUM(COALESCE(d.kredit,0)) > 0
             AND ABS(SUM(COALESCE(d.debet,0)) - SUM(COALESCE(d.kredit,0))) <= 0.01
     ) x
     WHERE (x.doctype <> 'JUP'
            OR EXISTS (SELECT 1 FROM sc_trx.jup j
                        WHERE BTRIM(j.docno) = x.docno AND BTRIM(j.status) = 'F'))
       AND NOT EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                        WHERE BTRIM(jh.docno) = x.docno
                          AND BTRIM(jh.doctype) = x.doctype
                          AND BTRIM(jh.journal_type::TEXT) = 'JVGENL'
                          AND BTRIM(jh.status) = 'POSTED')) AS jv_belum,
    (SELECT count(DISTINCT d.uniqueid) FROM sc_trx.transaction_dt d
      WHERE d.docdate >= DATE '{$awal}' AND d.docdate < DATE '{$akhir}'
        AND BTRIM(d.journal_type::TEXT) <> 'JVGENL'
        AND (UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
             OR EXISTS (SELECT 1 FROM sc_trx.jurnal_hd jh
                         WHERE jh.source_uniqueid = d.uniqueid
                           AND BTRIM(jh.status) = 'POSTED'))) AS target_dt,
    (SELECT count(*) FROM (
          SELECT BTRIM(d.docno) docno, BTRIM(d.doctype) doctype
            FROM sc_trx.transaction_dt d
           WHERE d.docdate >= DATE '{$awal}' AND d.docdate < DATE '{$akhir}'
             AND BTRIM(d.journal_type::TEXT) = 'JVGENL'
             AND UPPER(BTRIM(COALESCE(d.accounting_effect, ''))) = 'YES'
           GROUP BY 1, 2
          HAVING SUM(COALESCE(d.debet,0)) > 0
             AND SUM(COALESCE(d.kredit,0)) > 0
             AND ABS(SUM(COALESCE(d.debet,0)) - SUM(COALESCE(d.kredit,0))) <= 0.01
     ) x
     WHERE (x.doctype <> 'JUP'
            OR EXISTS (SELECT 1 FROM sc_trx.jup j
                        WHERE BTRIM(j.docno) = x.docno AND BTRIM(j.status) = 'F'))) AS target_jv
SQL;

        $row = $this->query_row($sql);

        return $this->jurnalSummaryMap($row);
    }

    /**
     * Normalisasi hasil q_jurnal_summary().
     */
    private function jurnalSummaryMap(array $row): array
    {
        $num = static fn ($v) => (float) ($v ?? 0);

        return [
            'hd_posted'      => (int) ($row['hd_posted'] ?? 0),
            'dt_posted'      => (int) ($row['dt_posted'] ?? 0),
            'debet'          => $num($row['debet'] ?? 0),
            'kredit'         => $num($row['kredit'] ?? 0),
            'selisih'        => $num($row['debet'] ?? 0) - $num($row['kredit'] ?? 0),
            'tidak_seimbang' => (int) ($row['tidak_seimbang'] ?? 0),
            'hd_beda'        => (int) ($row['hd_beda'] ?? 0),
            'status_beda'    => (int) ($row['status_beda'] ?? 0),
            'duplikat'       => (int) ($row['duplikat'] ?? 0),
            'orphan'         => (int) ($row['orphan'] ?? 0),
            'belum'          => (int) ($row['belum'] ?? 0),
            'jv_belum'       => (int) ($row['jv_belum'] ?? 0),
            'target_dt'      => (int) ($row['target_dt'] ?? 0),
            'target_jv'      => (int) ($row['target_jv'] ?? 0),
            'masalah'        => (int) ($row['tidak_seimbang'] ?? 0)
                              + (int) ($row['hd_beda'] ?? 0)
                              + (int) ($row['status_beda'] ?? 0)
                              + (int) ($row['duplikat'] ?? 0)
                              + (int) ($row['orphan'] ?? 0)
                              + (int) ($row['belum'] ?? 0)
                              + (int) ($row['jv_belum'] ?? 0),
        ];
    }

    /* =====================================================================
     * PREVIEW JURNAL PER DOKUMEN + JENIS JURNAL (READ ONLY)
     * ===================================================================== */
    public function q_jurnal_preview(string $periode, int $limit = 500): array
    {
        [$awal, $akhir] = $this->periode_bounds($periode);
        $limit = max(1, min(5000, $limit));

        $sql = <<<SQL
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
     WHERE d.docdate >= DATE '{$awal}'
       AND d.docdate <  DATE '{$akhir}'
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
     WHERE jh.trxdate >= DATE '{$awal}'
       AND jh.trxdate <  DATE '{$akhir}'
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
       COALESCE(d.n_dt, 0)              AS n_dt,
       COALESCE(d.expected, 0)          AS expected,
       CASE WHEN k.jt = 'JVGENL' THEN 1 ELSE COALESCE(d.n_dt_val, 0) END AS expected_post,
       COALESCE(g.n_posted, 0)          AS n_posted,
       COALESCE(g.n_cancelled, 0)       AS n_cancelled,
       COALESCE(g.debet, 0)             AS debet,
       COALESCE(g.kredit, 0)            AS kredit,
       ROUND(COALESCE(g.debet, 0) - COALESCE(g.kredit, 0), 2)     AS balance,
       ROUND(COALESCE(d.expected, 0) - COALESCE(g.debet, 0), 2)   AS selisih,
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
          k.docno, k.jt
 LIMIT {$limit}
SQL;

        return $this->query_rows($sql);
    }

    public function q_scope_summary(string $periode): array
    {
        [$awal, $akhir] = $this->periode_bounds($periode);
        $kategori = $this->kategori_sql('s');

        return $this->query_rows(
            "SELECT kategori,
                    count(*)                                    AS baris,
                    count(*) FILTER (WHERE tio = 'IN')          AS baris_in,
                    count(*) FILTER (WHERE tio = 'OUT')         AS baris_out,
                    count(DISTINCT docno)                       AS dokumen,
                    COALESCE(SUM(qty_in), 0)                    AS qty_in,
                    COALESCE(SUM(qty_out), 0)                   AS qty_out,
                    COALESCE(SUM(nilai_stok), 0)                AS nilai_stok,
                    COALESCE(SUM(nilai_dok), 0)                 AS nilai_dok
               FROM (
                    SELECT {$kategori}                          AS kategori,
                           UPPER(BTRIM(s.type_in_out))          AS tio,
                           s.docno,
                           COALESCE(s.qty_in, 0)                AS qty_in,
                           COALESCE(s.qty_out, 0)               AS qty_out,
                           COALESCE(s.totalcost, 0)             AS nilai_stok,
                           COALESCE(dt.nilai, 0)                AS nilai_dok
                      FROM sc_trx.stkblc s
                      LEFT JOIN sc_trx.transaction_dt dt ON dt.uniqueid = s.uniqueid
                     WHERE s.docdate >= DATE '{$awal}'
                       AND s.docdate <  DATE '{$akhir}'
                       AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
                       AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
               ) x
              GROUP BY kategori
              ORDER BY kategori"
        );
    }

    /* =====================================================================
     * PREVIEW / SIMULASI (READ ONLY)
     * ---------------------------------------------------------------------
     * Meniru algoritma prosedur: saldo awal snapshot/ledger, rata-rata
     * bergerak, kategori scope. Baris di luar scope memakai nilai tersimpan
     * sehingga proyeksi saldo sama dengan hasil APPLY untuk scope terpilih.
     * ===================================================================== */
    public function q_preview(string $periode, array $scopes, int $limit = 6000): array
    {
        [$awal, $akhir, $prev] = $this->periode_bounds($periode);
        $limit  = max(1, min(20000, $limit));
        $scopes = $this->normalize_scopes($scopes);
        $all    = in_array(self::SCOPE_ALL, $scopes, true);

        /* Saldo awal per kunci: snapshot bulan sebelumnya menang atas agregasi ledger. */
        $saldoAwal = [];

        foreach ($this->query_rows(
            "SELECT UPPER(BTRIM(idbarang)) || '|' || UPPER(BTRIM(idlocation)) || '|' || UPPER(BTRIM(COALESCE(batch, ''))) AS k,
                    COALESCE(qty, 0)         AS qty_awal,
                    COALESCE(total_value, 0) AS nilai_awal
               FROM sc_trx.stkblc_snapshot
              WHERE BTRIM(periode) = ?",
            [$prev]
        ) as $row) {
            $saldoAwal[$row['k']] = [
                'qty'   => (float) $row['qty_awal'],
                'nilai' => (float) $row['nilai_awal'],
            ];
        }

        foreach ($this->query_rows(
            "SELECT UPPER(BTRIM(idbarang)) || '|' || UPPER(BTRIM(idlocation)) || '|' || UPPER(BTRIM(COALESCE(batch, ''))) AS k,
                    COALESCE(SUM(COALESCE(qty_in, 0) - COALESCE(qty_out, 0)), 0) AS qty_awal,
                    COALESCE(SUM(CASE
                        WHEN UPPER(BTRIM(type_in_out)) = 'IN'
                            THEN COALESCE(NULLIF(totalcost, 0), COALESCE(qty_in, 0) * COALESCE(unitcost, 0), 0)
                        ELSE -COALESCE(NULLIF(totalcost, 0), COALESCE(qty_out, 0) * COALESCE(unitcost, 0), 0)
                    END), 0) AS nilai_awal
               FROM sc_trx.stkblc
              WHERE docdate < ?
                AND UPPER(BTRIM(COALESCE(status, 'F'))) = 'F'
                AND UPPER(BTRIM(COALESCE(grouptype, 'STOCK'))) = 'STOCK'
              GROUP BY 1",
            [$awal]
        ) as $row) {
            if (! isset($saldoAwal[$row['k']])) {
                $saldoAwal[$row['k']] = [
                    'qty'   => (float) $row['qty_awal'],
                    'nilai' => (float) $row['nilai_awal'],
                ];
            }
        }

        $kategori = $this->kategori_sql('s');

        $rows = $this->query_rows(
            "SELECT s.id, s.uniqueid, s.docno, s.docdate,
                    UPPER(BTRIM(COALESCE(s.doctype::TEXT, '')))      AS doctype,
                    UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) AS jtype,
                    UPPER(BTRIM(s.type_in_out))                      AS tio,
                    COALESCE(s.qty_in, 0)                            AS qty_in,
                    COALESCE(s.qty_out, 0)                           AS qty_out,
                    COALESCE(s.unitcost, 0)                          AS unitcost,
                    COALESCE(s.totalcost, 0)                         AS totalcost,
                    BTRIM(COALESCE(s.currcode, 'IDR'))               AS currcode,
                    COALESCE(s.kurs, 1)                              AS kurs,
                    s.idbarang,
                    s.idlocation,
                    COALESCE(s.batch, '')                            AS batch,
                    UPPER(BTRIM(s.idbarang)) || '|' || UPPER(BTRIM(s.idlocation)) || '|'
                        || UPPER(BTRIM(COALESCE(s.batch, '')))       AS k,
                    dt.uniqueid                                      AS dt_uniqueid,
                    dt.harga                                         AS dt_harga,
                    dt.nilai                                         AS dt_nilai,
                    {$kategori}                                      AS kategori
               FROM sc_trx.stkblc s
               LEFT JOIN LATERAL (
                    SELECT d.uniqueid, d.harga, d.nilai
                      FROM sc_trx.transaction_dt d
                     WHERE d.uniqueid = s.uniqueid
                     ORDER BY d.id
                     LIMIT 1
               ) dt ON TRUE
              WHERE s.docdate >= ?
                AND s.docdate <  ?
                AND UPPER(BTRIM(COALESCE(s.status, 'F'))) = 'F'
                AND UPPER(BTRIM(COALESCE(s.grouptype, 'STOCK'))) = 'STOCK'
              ORDER BY k, s.docdate, s.trxdate, s.idsort, s.id",
            [$awal, $akhir]
        );

        $preview    = [];
        $keyPrev    = null;
        $qty        = 0.0;
        $nilai      = 0.0;
        $avgRef     = 0.0;
        $transfers  = ['TRFWHS', 'BINMOV', 'BRNTRF'];

        foreach ($rows as $row) {
            $key = (string) $row['k'];

            if ($key !== $keyPrev) {
                $keyPrev = $key;
                $qty     = $saldoAwal[$key]['qty'] ?? 0.0;
                $nilai   = $saldoAwal[$key]['nilai'] ?? 0.0;
                $avgRef  = ($qty > 0 && $nilai > 0) ? round($nilai / $qty, 6) : 0.0;
            }

            $avg = $qty > 0
                ? round($nilai / $qty, 6)
                : ($avgRef > 0 ? $avgRef : null);

            $tio        = (string) $row['tio'];
            $jtype      = (string) $row['jtype'];
            $kategoriR  = (string) $row['kategori'];
            $inScope    = ($all && $tio === 'OUT') || in_array($kategoriR, $scopes, true);
            $isTransfer = in_array($jtype, $transfers, true);

            if ($tio === 'IN') {
                $qtyIn  = (float) $row['qty_in'];
                $stored = (float) $row['totalcost'];

                if ($stored == 0.0) {
                    $stored = $qtyIn * (float) $row['unitcost'];
                }

                $masuk = $stored;

                if ($isTransfer) {
                    if ($avg !== null) {
                        $masuk = round(round($avg, 4) * $qtyIn, 2);
                    }
                } elseif ($inScope) {
                    $dtNilai = $row['dt_nilai'] !== null ? (float) $row['dt_nilai'] : 0.0;
                    $dtHarga = $row['dt_harga'] !== null ? (float) $row['dt_harga'] : 0.0;

                    $hargaBaru = null;
                    $nilaiBaru = null;
                    $selisih   = null;

                    if ($row['dt_uniqueid'] === null) {
                        $status = 'TANPA_TRANSAKSI_DT';
                    } elseif ($dtNilai <= 0) {
                        $status = 'TANPA_NILAI_DOKUMEN';
                    } else {
                        $hargaBaru = $dtHarga > 0
                            ? $dtHarga
                            : round($dtNilai / max($qtyIn, 0.0001), 4);
                        $nilaiBaru = round($dtNilai, 2);
                        $selisih   = round($nilaiBaru - $stored, 2);

                        $status = (abs($nilaiBaru - $stored) <= 0.01
                            && abs($hargaBaru - (float) $row['unitcost']) <= 0.01)
                            ? 'SESUAI'
                            : 'BEDA_PENERIMAAN';

                        $masuk = $nilaiBaru;
                    }

                    $preview[] = $this->previewRow($row, $status, $hargaBaru, $nilaiBaru, $selisih);
                }

                $qty   += $qtyIn;
                $nilai += $masuk;
            } else {
                $qtyOut = (float) $row['qty_out'];
                $stored = (float) $row['totalcost'];

                if ($stored == 0.0) {
                    $stored = $qtyOut * (float) $row['unitcost'];
                }

                $keluar = $stored;

                if ($qtyOut <= 0) {
                    if ($inScope) {
                        $preview[] = $this->previewRow($row, 'LEWATI_QTY_NOL', null, null, null);
                    }
                } elseif ($isTransfer) {
                    if ($avg !== null) {
                        $keluar = round(round($avg, 4) * $qtyOut, 2);
                    }
                } elseif ((string) $row['currcode'] !== 'IDR' || (float) $row['kurs'] != 1.0) {
                    if ($inScope) {
                        $preview[] = $this->previewRow($row, 'LEWATI_VALAS', null, null, null);
                    }
                } elseif (! $inScope) {
                    /* di luar scope: saldo memakai nilai tersimpan */
                } elseif ($avg === null) {
                    $preview[] = $this->previewRow($row, 'LEWATI_STOK_MINUS', null, null, null);
                } else {
                    $hargaBaru = round($avg, 4);
                    $nilaiBaru = round($hargaBaru * $qtyOut, 2);
                    $dtNilai   = $row['dt_nilai'] !== null ? (float) $row['dt_nilai'] : 0.0;
                    $dtHarga   = $row['dt_harga'] !== null ? (float) $row['dt_harga'] : 0.0;

                    if ($row['dt_uniqueid'] === null) {
                        $preview[] = $this->previewRow(
                            $row,
                            'TANPA_TRANSAKSI_DT',
                            $hargaBaru,
                            $nilaiBaru,
                            round($nilaiBaru - $stored, 2)
                        );
                    } else {
                        $sesuai = abs($nilaiBaru - $dtNilai) <= 0.01
                            && abs($hargaBaru - $dtHarga) <= 0.01
                            && abs($nilaiBaru - $stored) <= 0.01;

                        $keluar = $nilaiBaru;

                        $preview[] = $this->previewRow(
                            $row,
                            $sesuai ? 'SESUAI' : 'BEDA_HPP',
                            $hargaBaru,
                            $nilaiBaru,
                            round($nilaiBaru - $dtNilai, 2)
                        );
                    }
                }

                $qty   -= $qtyOut;
                $nilai -= $keluar;
            }

            if ($qty > 0 && $nilai > 0) {
                $avgRef = round($nilai / $qty, 6);
            }
        }

        usort($preview, static function (array $a, array $b): int {
            return abs((float) $b['selisih']) <=> abs((float) $a['selisih']);
        });

        return array_slice($preview, 0, $limit);
    }

    /**
     * Satu baris preview untuk view (kolom sama dengan tabel hasil preview).
     */
    private function previewRow(array $row, string $status, ?float $hargaBaru, ?float $nilaiBaru, ?float $selisih): array
    {
        return [
            'docdate'     => $row['docdate'],
            'docno'       => $row['docno'],
            'doctype'     => $row['doctype'],
            'jtype'       => $row['jtype'],
            'tio'         => $row['tio'],
            'kategori'    => $row['kategori'],
            'idbarang'    => $row['idbarang'],
            'idlocation'  => $row['idlocation'],
            'batch'       => $row['batch'],
            'qty_in'      => $row['qty_in'],
            'qty_out'     => $row['qty_out'],
            'harga_lama'  => $row['unitcost'],
            'nilai_lama'  => $row['totalcost'],
            'harga_baru'  => $hargaBaru,
            'nilai_baru'  => $nilaiBaru,
            'selisih'     => $selisih,
            'status_aksi' => $status,
        ];
    }

    /* =====================================================================
     * EKSEKUSI PROSEDUR (PREVIEW / APPLY)
     * ---------------------------------------------------------------------
     * Satu transaksi: bila prosedur gagal, seluruh perubahan dibatalkan.
     * NOTICE prosedur diambil lewat pg_last_notice() untuk ditampilkan.
     * ===================================================================== */
    public function exe_rebalance(string $periode, array $scopes, string $mode = 'PREVIEW'): array
    {
        $info = $this->procedure_info();

        if (! $info['ready']) {
            throw new \RuntimeException(
                'Procedure ' . self::PROC_NAME . ' belum ada di database. '
                . 'Jalankan assets/sql/procedure_rebalance_persediaan.sql terlebih dahulu.'
            );
        }

        $this->periode_bounds($periode);

        $mode = strtoupper(trim($mode));
        if (! in_array($mode, ['PREVIEW', 'APPLY'], true)) {
            throw new \InvalidArgumentException('Mode harus PREVIEW atau APPLY.');
        }

        $scopes     = $this->normalize_scopes($scopes);
        $scopeParam = implode(',', $scopes);
        $started    = microtime(true);

        $conn    = $this->db->connID ?? null;
        $notices = [];

        if ($conn && function_exists('pg_last_notice') && defined('PGSQL_NOTICE_CLEAR')) {
            @pg_last_notice($conn, PGSQL_NOTICE_CLEAR);
        }

        $this->db->transStrict(false);
        $this->db->transBegin();

        try {
            $query = $this->db->query(
                'CALL ' . self::PROC_NAME . '(?, ?, ?)',
                [$periode, $scopeParam, $mode]
            );

            if ($query === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Prosedur dibatalkan (rollback) oleh database.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        if ($conn && function_exists('pg_last_notice') && defined('PGSQL_NOTICE_ALL')) {
            $raw = @pg_last_notice($conn, PGSQL_NOTICE_ALL);

            if (is_array($raw)) {
                $notices = array_values(array_filter(array_map('strval', $raw), static fn ($n) => trim($n) !== ''));
            } elseif (is_string($raw) && trim($raw) !== '') {
                $notices = [trim($raw)];
            }
        }

        return [
            'periode'    => $periode,
            'scope'      => $scopeParam,
            'mode'       => $mode,
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
            'notices'    => $notices,
        ];
    }

    /* =====================================================================
     * VERIFIKASI SETELAH APPLY (sisa beda transaction_dt vs stkblc)
     * ===================================================================== */
    /* =====================================================================
     * EKSEKUSI PENYESUAIAN KURS PENERIMAAN (PREVIEW / APPLY)
     * ===================================================================== */
    public function exe_kurs_rebalance(string $periode, string $mode = 'PREVIEW'): array
    {
        $info = $this->procedure_kurs_info();

        if (! $info['ready']) {
            throw new \RuntimeException(
                'Procedure ' . self::PROC_KURS_NAME . ' belum ada di database. '
                . 'Jalankan assets/sql/procedure_rebalance_kurs_penerimaan.sql terlebih dahulu.'
            );
        }

        $this->periode_bounds($periode);

        $mode = strtoupper(trim($mode));
        if (! in_array($mode, ['PREVIEW', 'APPLY'], true)) {
            throw new \InvalidArgumentException('Mode harus PREVIEW atau APPLY.');
        }

        $started = microtime(true);
        $conn    = $this->db->connID ?? null;
        $notices = [];

        if ($conn && function_exists('pg_last_notice') && defined('PGSQL_NOTICE_CLEAR')) {
            @pg_last_notice($conn, PGSQL_NOTICE_CLEAR);
        }

        $this->db->transStrict(false);
        $this->db->transBegin();

        try {
            $query = $this->db->query(
                'CALL ' . self::PROC_KURS_NAME . '(?, ?)',
                [$periode, $mode]
            );

            if ($query === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Prosedur kurs dibatalkan (rollback) oleh database.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        if ($conn && function_exists('pg_last_notice') && defined('PGSQL_NOTICE_ALL')) {
            $raw = @pg_last_notice($conn, PGSQL_NOTICE_ALL);

            if (is_array($raw)) {
                $notices = array_values(array_filter(array_map('strval', $raw), static fn ($n) => trim($n) !== ''));
            } elseif (is_string($raw) && trim($raw) !== '') {
                $notices = [trim($raw)];
            }
        }

        return [
            'periode'    => $periode,
            'mode'       => $mode,
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
            'notices'    => $notices,
        ];
    }

    /* =====================================================================
     * EKSEKUSI HITUNG ULANG JURNAL PERIODE (PREVIEW / APPLY)
     * ===================================================================== */
    public function exe_jurnal_rebalance(string $periode, string $mode = 'PREVIEW'): array
    {
        $info = $this->procedure_jurnal_info();

        if (! $info['ready']) {
            throw new \RuntimeException(
                'Procedure ' . self::PROC_JURNAL_NAME . ' belum ada di database. '
                . 'Jalankan assets/sql/procedure_rebalance_jurnal_periode.sql terlebih dahulu.'
            );
        }

        $this->periode_bounds($periode);

        $mode = strtoupper(trim($mode));
        if (! in_array($mode, ['PREVIEW', 'APPLY'], true)) {
            throw new \InvalidArgumentException('Mode harus PREVIEW atau APPLY.');
        }

        $started = microtime(true);
        $conn    = $this->db->connID ?? null;
        $notices = [];

        if ($conn && function_exists('pg_last_notice') && defined('PGSQL_NOTICE_CLEAR')) {
            @pg_last_notice($conn, PGSQL_NOTICE_CLEAR);
        }

        $this->db->transStrict(false);
        $this->db->transBegin();

        try {
            $query = $this->db->query(
                'CALL ' . self::PROC_JURNAL_NAME . '(?, ?)',
                [$periode, $mode]
            );

            if ($query === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Prosedur jurnal dibatalkan (rollback) oleh database.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        if ($conn && function_exists('pg_last_notice') && defined('PGSQL_NOTICE_ALL')) {
            $raw = @pg_last_notice($conn, PGSQL_NOTICE_ALL);

            if (is_array($raw)) {
                $notices = array_values(array_filter(array_map('strval', $raw), static fn ($n) => trim($n) !== ''));
            } elseif (is_string($raw) && trim($raw) !== '') {
                $notices = [trim($raw)];
            }
        }

        return [
            'periode'    => $periode,
            'mode'       => $mode,
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
            'notices'    => $notices,
        ];
    }

    public function q_post_check(string $periode): array
    {
        [$awal, $akhir] = $this->periode_bounds($periode);

        $out = $this->query_row(
            "SELECT count(*)                                                              AS n_baris,
                    count(*) FILTER (WHERE ABS(COALESCE(dt.nilai, 0) - s.totalcost) > 0.01) AS n_beda_nilai,
                    count(*) FILTER (WHERE ABS(COALESCE(dt.harga, 0) - s.unitcost) > 0.01)  AS n_beda_harga,
                    COALESCE(ROUND(SUM(COALESCE(dt.nilai, 0) - s.totalcost), 2), 0)        AS selisih
               FROM sc_trx.stkblc s
               JOIN sc_trx.transaction_dt dt ON dt.uniqueid = s.uniqueid
              WHERE s.docdate >= DATE '{$awal}'
                AND s.docdate <  DATE '{$akhir}'
                AND UPPER(BTRIM(COALESCE(s.type_in_out, ''))) = 'OUT'
                AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) NOT IN ('TRFWHS','BINMOV','BRNTRF')"
        );

        $in = $this->query_row(
            "SELECT count(*)                                                              AS n_baris,
                    count(*) FILTER (WHERE ABS(COALESCE(dt.nilai, 0) - s.totalcost) > 0.01) AS n_beda_nilai,
                    count(*) FILTER (WHERE ABS(COALESCE(dt.harga, 0) - s.unitcost) > 0.01)  AS n_beda_harga,
                    COALESCE(ROUND(SUM(COALESCE(dt.nilai, 0) - s.totalcost), 2), 0)        AS selisih
               FROM sc_trx.stkblc s
               JOIN sc_trx.transaction_dt dt ON dt.uniqueid = s.uniqueid
              WHERE s.docdate >= DATE '{$awal}'
                AND s.docdate <  DATE '{$akhir}'
                AND UPPER(BTRIM(COALESCE(s.type_in_out, ''))) = 'IN'
                AND UPPER(BTRIM(COALESCE(s.journal_type::TEXT, ''))) NOT IN ('TRFWHS','BINMOV','BRNTRF')"
        );

        return [
            'out' => [
                'n_baris'     => (int) ($out['n_baris'] ?? 0),
                'n_beda_nilai'=> (int) ($out['n_beda_nilai'] ?? 0),
                'n_beda_harga'=> (int) ($out['n_beda_harga'] ?? 0),
                'selisih'     => (float) ($out['selisih'] ?? 0),
            ],
            'in' => [
                'n_baris'     => (int) ($in['n_baris'] ?? 0),
                'n_beda_nilai'=> (int) ($in['n_beda_nilai'] ?? 0),
                'n_beda_harga'=> (int) ($in['n_beda_harga'] ?? 0),
                'selisih'     => (float) ($in['selisih'] ?? 0),
            ],
        ];
    }

    /* =====================================================================
     * HELPER: PERIODE -> [tgl_awal, tgl_akhir(exclusive), periode_prev]
     * ===================================================================== */
    public function periode_bounds(string $periode): array
    {
        $periode = strtoupper(trim($periode));

        if (preg_match('/^[0-9]{4}$/', $periode)) {
            $periode = '20' . $periode;
        }

        if (! preg_match('/^[0-9]{6}$/', $periode)) {
            throw new \InvalidArgumentException(
                'Format periode harus YYYYMM (contoh 202612) atau YYMM (contoh 2612).'
            );
        }

        $tahun = (int) substr($periode, 0, 4);
        $bulan = (int) substr($periode, 4, 2);

        if ($bulan < 1 || $bulan > 12) {
            throw new \InvalidArgumentException('Periode tidak valid: bulan harus 01-12.');
        }

        $awal  = new \DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan));
        $akhir = $awal->modify('+1 month');
        $prev  = $awal->modify('-1 month');

        return [$awal->format('Y-m-d'), $akhir->format('Y-m-d'), $prev->format('Ym')];
    }

    /**
     * Bersihkan pilihan scope: hanya nilai yang dikenal, ALL menang.
     *
     * @param array<int, mixed> $scopes
     * @return array<int, string>
     */
    public function normalize_scopes(array $scopes): array
    {
        $clean = [];
        $known = array_merge([self::SCOPE_ALL], array_keys(self::SCOPE_OPTIONS));

        foreach ($scopes as $scope) {
            $scope = strtoupper(trim((string) $scope));

            if ($scope === self::SCOPE_ALL) {
                $clean[] = self::SCOPE_ALL;
                continue;
            }

            if ($scope !== '' && in_array($scope, $known, true) && ! in_array($scope, $clean, true)) {
                $clean[] = $scope;
            }
        }

        if ($clean === []) {
            return [self::SCOPE_ALL];
        }

        usort($clean, static function ($a, $b) use ($known) {
            return array_search($a, $known, true) <=> array_search($b, $known, true);
        });

        return $clean;
    }

    /**
     * Ekspresi SQL kategori transaksi (harus sama dengan prosedur).
     */
    private function kategori_sql(string $alias = 's'): string
    {
        $a = preg_replace('/[^a-z0-9_]/i', '', $alias);
        $j = "UPPER(BTRIM(COALESCE({$a}.journal_type::TEXT, '')))";
        $d = "UPPER(BTRIM(COALESCE({$a}.doctype::TEXT, '')))";
        $t = "UPPER(BTRIM({$a}.type_in_out))";

        return "CASE"
            . " WHEN {$j} IN " . self::JTYPE_TRANSFER . " THEN 'TRANSFER'"
            . " WHEN {$t} = 'IN' THEN 'PENERIMAAN'"
            . " WHEN {$j} = 'WOISSU' OR {$d} IN " . self::DOCTYPE_PRODUKSI . " THEN 'PRODUKSI'"
            . " WHEN {$j} = 'STKOUT' OR {$d} IN " . self::DOCTYPE_PEMAKAIAN . " THEN 'PEMAKAIAN'"
            . " ELSE 'PENGELUARAN' END";
    }

    /**
     * Jalankan query yang mengembalikan satu baris (driver Postgre mengembalikan
     * FALSE bila gagal dan DBDebug = false; error asli diangkat di sini).
     *
     * @param  array<int, mixed> $binds
     * @return array<string, mixed>
     */
    private function query_row(string $sql, array $binds = []): array
    {
        $query = $this->db->query($sql, $binds);

        if ($query === false) {
            throw new \RuntimeException($this->db_error_message());
        }

        $row = $query->getRowArray();

        return is_array($row) ? $row : [];
    }

    /**
     * Jalankan query yang mengembalikan banyak baris.
     *
     * @param  array<int, mixed> $binds
     * @return array<int, array<string, mixed>>
     */
    private function query_rows(string $sql, array $binds = []): array
    {
        $query = $this->db->query($sql, $binds);

        if ($query === false) {
            throw new \RuntimeException($this->db_error_message());
        }

        $rows = $query->getResultArray();

        return is_array($rows) ? $rows : [];
    }

    /**
     * Pesan error database terakhir dalam satu baris.
     */
    private function db_error_message(): string
    {
        $error   = $this->db->error();
        $message = trim((string) preg_replace('/\s+/', ' ', (string) ($error['message'] ?? '')));

        return $message !== '' ? $message : 'Query database gagal dijalankan (pesan driver kosong).';
    }
}
