<?php

namespace App\Models\Pajak;

use CodeIgniter\Model;

class M_Pajak extends Model
{
    /**
     * LAPORAN PAJAK TRANSAKSI (Pajak Masukan / Pajak Keluaran)
     *
     * Kaidah ERP perpajakan yang diterapkan:
     *  1. Hanya dokumen POSTED/FINAL (status A = approved, F = final user,
     *     P = cetak/print). Draft (E/I) dan batal (C/D) tidak diakui karena
     *     belum/tidak menimbulkan kewajiban pajak.
     *  2. Hanya baris yang benar-benar mengandung pajak
     *     (idtax tidak kosong / bukan NON dan nilaipajak <> 0).
     *  3. DPP = nilaikonversi (nilai barang/jasa setelah diskon, sebelum pajak, dalam IDR).
     *  4. Pajak = nilaipajak (DPP x total tarif kelompok pajak / 100).
     *  5. Kelompok pajak & tarif diambil dari master sc_mst.tax_dtl (PPN, PPH22, dst).
     *  6. Nilai dilaporkan dalam IDR; mata uang asli & kurs tetap ditampilkan.
     */

    /* Urutan kolom laporan = urutan kolom DataTables (index 0 = No. Dokumen) */
    var $t_front_pajak_view_column = array(
        'docno',            // 0  No. Dokumen
        'docdate',          // 1  Tanggal
        'jthtempo',         // 2  Jatuh Tempo
        'kdperusahaan',     // 3  Kode Perusahaan
        'nmperusahaan',     // 4  Nama Perusahaan
        'npwp',             // 5  NPWP
        'alamat',           // 6  Alamat
        'idbarang',         // 7  ID Barang
        'nmbarang',         // 8  Nama Barang
        'qty',              // 9  Qty
        'unit',             // 10 Unit
        'idtax',            // 11 Kode Pajak
        'nmgrouptax',       // 12 Kelompok Pajak
        'percentation',     // 13 Tarif (%)
        'currcode',         // 14 Currency
        'kurs',             // 15 Kurs
        'harga',            // 16 Harga Satuan
        'nilaikonversi',    // 17 DPP (IDR)
        'nilaipajak',       // 18 Pajak (IDR)
        'totalpajak',       // 19 Total (IDR)
        'nofaktur',         // 20 No. Faktur Pajak
    );

    /* Kolom yang ikut pencarian bebas (global search DataTables) */
    var $t_front_pajak_search_column = array(
        'docno', 'nmperusahaan', 'npwp', 'idbarang', 'nmbarang',
        'idtax', 'nmgrouptax', 'nofaktur', 'keterangan',
    );

    /* Pengurutan default */
    var $t_front_pajak_view_order = array('docdate' => 'DESC', 'docno' => 'ASC');

    /* Kolom yang pengurutannya memakai ekspresi khusus */
    var $t_front_pajak_order_expr = array(
        'jthtempo'   => '(x.docdate + CAST(x.jthtempo AS INTEGER))',
        'totalpajak' => '(x.nilaikonversi + x.nilaipajak)',
    );

    private function _request()
    {
        return \Config\Services::request();
    }

    /**
     * Sub-query kelompok pajak & total tarif per kode pajak.
     * Satu kode pajak dapat terdiri dari beberapa kelompok (mis. BBB11 = PPH22 + PPN).
     */
    private function _tax_group_source()
    {
        return "(SELECT BTRIM(idtax) AS idtax,
                        STRING_AGG(DISTINCT BTRIM(nmgrouptax), '+' ORDER BY BTRIM(nmgrouptax)) AS nmgrouptax,
                        SUM(COALESCE(percentation, 0)) AS percentation
                   FROM sc_mst.tax_dtl
                  WHERE COALESCE(BTRIM(status), '') <> 'C'
                  GROUP BY BTRIM(idtax))";
    }

    /**
     * Sumber data laporan per tipe transaksi.
     * PEMBELIAN = Pajak Masukan (LPB), selain itu PENJUALAN = Pajak Keluaran (Invoice).
     */
    private function _front_pajak_source($type)
    {
        $tax = $this->_tax_group_source();

        if (strtoupper(trim((string) $type)) === 'PEMBELIAN') {

            return "(
                SELECT
                    BTRIM(a.docno)                                     AS docno,
                    l.docdate                                          AS docdate,
                    COALESCE(l.jthtempo, 0)                            AS jthtempo,
                    BTRIM(l.kdsupplier)                                AS kdperusahaan,
                    COALESCE(NULLIF(BTRIM(s.nmsupplier), ''),
                             NULLIF(BTRIM(l.nmsupplier), ''))           AS nmperusahaan,
                    COALESCE(NULLIF(BTRIM(s.npwp), ''), '-')            AS npwp,
                    COALESCE(NULLIF(BTRIM(l.alamatsupplier), ''),
                             BTRIM(s.alamat))                           AS alamat,
                    BTRIM(a.idbarang)                                   AS idbarang,
                    BTRIM(a.nmbarang)                                   AS nmbarang,
                    COALESCE(BTRIM(a.descriptionpo), '')                 AS keterangan,
                    COALESCE(a.qty, 0)                                  AS qty,
                    BTRIM(a.unit)                                       AS unit,
                    BTRIM(a.idtax)                                      AS idtax,
                    COALESCE(NULLIF(BTRIM(tx.nmgrouptax), ''), '-')     AS nmgrouptax,
                    COALESCE(tx.percentation, 0)                        AS percentation,
                    COALESCE(NULLIF(BTRIM(a.currcode), ''), 'IDR')      AS currcode,
                    COALESCE(a.kurs, 1)                                 AS kurs,
                    COALESCE(a.harga, 0)                                AS harga,
                    COALESCE(a.nilaikonversi, 0)                        AS nilaikonversi,
                    COALESCE(a.nilaipajak, 0)                           AS nilaipajak,
                    COALESCE(a.nilaikonversi, 0) + COALESCE(a.nilaipajak, 0) AS totalpajak,
                    COALESCE(BTRIM(l.nofaktur), '')                     AS nofaktur
                FROM sc_trx.lpb_dtl a
                INNER JOIN sc_trx.lpb l ON BTRIM(l.docno) = BTRIM(a.docno)
                LEFT JOIN sc_mst.mstsupplier s ON BTRIM(s.kdsupplier) = BTRIM(l.kdsupplier)
                LEFT JOIN {$tax} tx ON tx.idtax = BTRIM(a.idtax)
                WHERE UPPER(BTRIM(l.status)) IN ('A', 'F', 'P')
                  AND COALESCE(BTRIM(a.idtax), '') NOT IN ('', 'NON')
                  AND COALESCE(a.nilaipajak, 0) <> 0
            ) as x";
        }

        return "(
            SELECT
                BTRIM(a.docno)                                       AS docno,
                p.docdate                                            AS docdate,
                COALESCE(p.jthtempo, 0)                              AS jthtempo,
                BTRIM(p.kdcustomer)                                  AS kdperusahaan,
                COALESCE(NULLIF(BTRIM(c.nmcustomer), ''),
                         NULLIF(BTRIM(p.nmcustomer), ''))             AS nmperusahaan,
                COALESCE(NULLIF(BTRIM(c.npwp), ''), '-')              AS npwp,
                COALESCE(NULLIF(BTRIM(p.alamatcustomer), ''),
                         BTRIM(c.alamat_kantor))                      AS alamat,
                BTRIM(a.idbarang)                                     AS idbarang,
                BTRIM(a.nmbarang)                                     AS nmbarang,
                COALESCE(BTRIM(a.description), '')                     AS keterangan,
                COALESCE(a.qty, 0)                                    AS qty,
                BTRIM(a.unit)                                         AS unit,
                BTRIM(a.idtax)                                        AS idtax,
                COALESCE(NULLIF(BTRIM(tx.nmgrouptax), ''), '-')       AS nmgrouptax,
                COALESCE(tx.percentation, 0)                          AS percentation,
                COALESCE(NULLIF(BTRIM(a.currcode), ''), 'IDR')        AS currcode,
                COALESCE(a.kurs, 1)                                   AS kurs,
                COALESCE(a.harga, 0)                                  AS harga,
                COALESCE(a.nilaikonversi, 0)                          AS nilaikonversi,
                COALESCE(a.nilaipajak, 0)                             AS nilaipajak,
                COALESCE(a.nilaikonversi, 0) + COALESCE(a.nilaipajak, 0) AS totalpajak,
                ''                                                    AS nofaktur
            FROM sc_trx.penjualan_dtl a
            INNER JOIN sc_trx.penjualan p ON BTRIM(p.docno) = BTRIM(a.docno)
            LEFT JOIN sc_mst.customer c ON BTRIM(c.kdcustomer) = BTRIM(p.kdcustomer)
            LEFT JOIN {$tax} tx ON tx.idtax = BTRIM(a.idtax)
            WHERE UPPER(BTRIM(p.status)) IN ('A', 'F', 'P')
              AND COALESCE(BTRIM(a.idtax), '') NOT IN ('', 'NON')
              AND COALESCE(a.nilaipajak, 0) <> 0
        ) as x";
    }

    /** Rentang tanggal dokumen dari filter (format dd-mm-yyyy) */
    private function _period()
    {
        $start = null;
        $end   = null;

        $tglrange = trim((string) $this->_request()->getPost('tglrange'));

        if ($tglrange !== '') {
            $dates = array_map('trim', explode(' - ', $tglrange));
            if (count($dates) === 2) {
                $sd = \DateTime::createFromFormat('d-m-Y', $dates[0]);
                $ed = \DateTime::createFromFormat('d-m-Y', $dates[1]);
                if ($sd !== false && $ed !== false) {
                    $start = $sd->format('Y-m-d');
                    $end   = $ed->format('Y-m-d');
                }
            }
        }

        return array($start, $end);
    }

    /**
     * Builder dasar laporan.
     * @param bool $withSearch terapkan pencarian bebas DataTables
     * @param bool $withOrder  terapkan pengurutan DataTables
     */
    private function _get_query_front_pajak($withSearch = true, $withOrder = true)
    {
        $request = $this->_request();
        $type    = $request->getPost('typefilter');

        $builder = $this->db->table($this->_front_pajak_source($type));

        list($start, $end) = $this->_period();
        if ($start !== null) {
            $builder->where('x.docdate >=', $start);
            $builder->where('x.docdate <=', $end);
        }

        if ($withSearch) {
            $search  = $request->getPost('search');
            $keyword = is_array($search) ? trim((string) ($search['value'] ?? '')) : '';

            if ($keyword !== '') {
                $i = 0;
                foreach ($this->t_front_pajak_search_column as $column) {
                    $expr = "UPPER(CAST(x." . $column . " AS VARCHAR))";
                    if ($i === 0) {
                        $builder->groupStart();
                        $builder->like($expr, strtoupper($keyword));
                    } else {
                        $builder->orLike($expr, strtoupper($keyword));
                    }
                    $i++;
                }
                $builder->groupEnd();
            }
        }

        $ordered = false;
        if ($withOrder) {
            $order = $request->getPost('order');
            if (is_array($order) && isset($order[0]['column'])) {
                $index = (int) $order[0]['column'];
                $dir   = strtolower((string) ($order[0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
                if (isset($this->t_front_pajak_view_column[$index])) {
                    $column = $this->t_front_pajak_view_column[$index];

                    if (isset($this->t_front_pajak_order_expr[$column])) {
                        $builder->orderBy($this->t_front_pajak_order_expr[$column], $dir, false);
                    } else {
                        $builder->orderBy('x.' . $column, $dir);
                    }
                    $ordered = true;
                }
            }
        }

        if (!$ordered && $withOrder) {
            foreach ($this->t_front_pajak_view_order as $key => $dir) {
                $builder->orderBy('x.' . $key, $dir);
            }
        }

        return $builder;
    }

    function get_t_front_pajak_view()
    {
        $builder = $this->_get_query_front_pajak(true, true);
        $builder->select('x.*');

        $length = isset($_POST['length']) ? (int) $_POST['length'] : -1;
        $start  = isset($_POST['start']) ? (int) $_POST['start'] : 0;
        if ($length > 0) {
            $builder->limit($length, $start);
        }

        return $builder->get()->getResult();
    }

    /** Jumlah baris pada periode terpilih, tanpa filter pencarian */
    function t_front_pajak_view_count_all()
    {
        return $this->_get_query_front_pajak(false, false)->countAllResults();
    }

    /** Jumlah baris setelah filter pencarian */
    function t_front_pajak_view_count_filtered()
    {
        return $this->_get_query_front_pajak(true, false)->countAllResults();
    }

    /**
     * Rekap pajak per kelompok pajak untuk periode & filter yang sedang aktif.
     * Dipakai untuk kartu ringkasan dan tabel rekap.
     *
     * Catatan perbaikan:
     *  - Total keseluruhan dihitung langsung dari baris transaksi (tidak dijumlahkan
     *    dari rekap kelompok) supaya DPP tidak double-count saat satu kode pajak
     *    mengandung beberapa kelompok (mis. BBB11 = PPH22 + PPN).
     *  - Nilai pajak per kelompok dipecah proporsional terhadap tarif masing-masing
     *    kelompok, sehingga PPH22 dan PPN pada kode pajak gabungan tampil terpisah
     *    dan akurat.
     *  - Ditambahkan jumlah dokumen (distinct docno).
     */
    public function get_pajak_summary()
    {
        $totals = $this->_get_query_front_pajak(true, false)
            ->select(
                "COALESCE(SUM(x.nilaikonversi), 0) AS dpp,
                 COALESCE(SUM(x.nilaipajak), 0) AS pajak,
                 COUNT(*) AS baris,
                 COUNT(DISTINCT BTRIM(x.docno)) AS dokumen",
                false
            )
            ->get()
            ->getRowArray();

        $dpp     = (float) ($totals['dpp'] ?? 0);
        $pajak   = (float) ($totals['pajak'] ?? 0);
        $baris   = (int) ($totals['baris'] ?? 0);
        $dokumen = (int) ($totals['dokumen'] ?? 0);

        /* Rekap per kelompok pajak: pecah nilai pajak sesuai tarif tiap kelompok. */
        $sub = $this->_get_query_front_pajak(true, false)
            ->select('x.*')
            ->getCompiledSelect(false);

        $rekapSql = "
            SELECT td.nmgrouptax AS nmgrouptax,
                   COUNT(*) AS baris,
                   COALESCE(SUM(l.nilaikonversi), 0) AS dpp,
                   COALESCE(SUM(
                       CASE WHEN COALESCE(tp.totpercent, 0) = 0 THEN 0
                            ELSE l.nilaipajak * COALESCE(td.percentation, 0) / tp.totpercent
                       END
                   ), 0) AS pajak
              FROM ({$sub}) l
              INNER JOIN (
                    SELECT BTRIM(idtax) AS idtax,
                           BTRIM(nmgrouptax) AS nmgrouptax,
                           SUM(COALESCE(percentation, 0)) AS percentation
                      FROM sc_mst.tax_dtl
                     WHERE COALESCE(BTRIM(status), '') <> 'C'
                     GROUP BY BTRIM(idtax), BTRIM(nmgrouptax)
              ) td ON td.idtax = BTRIM(l.idtax)
              LEFT JOIN (
                    SELECT BTRIM(idtax) AS idtax,
                           SUM(COALESCE(percentation, 0)) AS totpercent
                      FROM sc_mst.tax_dtl
                     WHERE COALESCE(BTRIM(status), '') <> 'C'
                     GROUP BY BTRIM(idtax)
              ) tp ON tp.idtax = BTRIM(l.idtax)
             GROUP BY td.nmgrouptax
             ORDER BY td.nmgrouptax ASC";

        $rows = $this->db->query($rekapSql)->getResultArray();

        foreach ($rows as $key => $row) {
            $rows[$key]['nmgrouptax'] = trim((string) $row['nmgrouptax']);
            $rows[$key]['baris']      = (int) $row['baris'];
            $rows[$key]['dpp']        = (float) $row['dpp'];
            $rows[$key]['pajak']      = (float) $row['pajak'];
            $rows[$key]['total']      = $rows[$key]['dpp'] + $rows[$key]['pajak'];
        }

        return array(
            'rekap'   => $rows,
            'dpp'     => $dpp,
            'pajak'   => $pajak,
            'total'   => $dpp + $pajak,
            'baris'   => $baris,
            'dokumen' => $dokumen,
            'posisi'  => $this->get_posisi_ppn(),
        );
    }

    /**
     * Posisi PPN masa: PPN Keluaran (penjualan) dikurangi PPN Masukan (pembelian).
     * Pajak per kelompok dihitung proporsional terhadap tarif kode pajak
     * sehingga kode pajak gabungan (mis. PPH22 + PPN) tidak salah kelompok.
     */
    public function get_posisi_ppn()
    {
        list($start, $end) = $this->_period();

        $dateSql = '';
        $binds   = array();
        if ($start !== null) {
            $dateSql .= " AND h.docdate >= ? ";
        }
        if ($end !== null) {
            $dateSql .= " AND h.docdate <= ? ";
        }
        // parameter diulang karena klausa tanggal dipakai pada 2 sumber (UNION ALL)
        for ($i = 0; $i < 2; $i++) {
            if ($start !== null) {
                $binds[] = $start;
            }
            if ($end !== null) {
                $binds[] = $end;
            }
        }

        $sql = "
            WITH taxpct AS (
                SELECT BTRIM(idtax) AS idtax,
                       SUM(COALESCE(percentation, 0)) AS totpercent
                  FROM sc_mst.tax_dtl
                 WHERE COALESCE(BTRIM(status), '') <> 'C'
                 GROUP BY BTRIM(idtax)
            ),
            lines AS (
                SELECT 'PENJUALAN' AS jenis,
                       BTRIM(d.idtax) AS idtax,
                       COALESCE(d.nilaikonversi, 0) AS dpp,
                       COALESCE(d.nilaipajak, 0) AS pajak,
                       COALESCE(t.totpercent, 0) AS totpercent
                  FROM sc_trx.penjualan_dtl d
                  INNER JOIN sc_trx.penjualan h ON BTRIM(h.docno) = BTRIM(d.docno)
                  LEFT JOIN taxpct t ON t.idtax = BTRIM(d.idtax)
                 WHERE UPPER(BTRIM(h.status)) IN ('A', 'F', 'P')
                   AND COALESCE(BTRIM(d.idtax), '') NOT IN ('', 'NON')
                   AND COALESCE(d.nilaipajak, 0) <> 0
                   {$dateSql}
                UNION ALL
                SELECT 'PEMBELIAN',
                       BTRIM(d.idtax),
                       COALESCE(d.nilaikonversi, 0),
                       COALESCE(d.nilaipajak, 0),
                       COALESCE(t.totpercent, 0)
                  FROM sc_trx.lpb_dtl d
                  INNER JOIN sc_trx.lpb h ON BTRIM(h.docno) = BTRIM(d.docno)
                  LEFT JOIN taxpct t ON t.idtax = BTRIM(d.idtax)
                 WHERE UPPER(BTRIM(h.status)) IN ('A', 'F', 'P')
                   AND COALESCE(BTRIM(d.idtax), '') NOT IN ('', 'NON')
                   AND COALESCE(d.nilaipajak, 0) <> 0
                   {$dateSql}
            )
            SELECT l.jenis AS jenis,
                   BTRIM(td.idgrouptax) AS idgrouptax,
                   COALESCE(SUM(l.dpp), 0) AS dpp,
                   COALESCE(SUM(
                       CASE WHEN l.totpercent = 0 THEN 0
                            ELSE l.pajak * (COALESCE(td.percentation, 0) / l.totpercent)
                       END
                   ), 0) AS pajak
              FROM lines l
              INNER JOIN sc_mst.tax_dtl td ON BTRIM(td.idtax) = l.idtax
             WHERE COALESCE(BTRIM(td.status), '') <> 'C'
             GROUP BY 1, 2
             ORDER BY 1, 2";

        $rows = $this->db->query($sql, $binds)->getResultArray();

        $posisi = array(
            'keluaran' => array('dpp' => 0, 'pajak' => 0),
            'masukan'  => array('dpp' => 0, 'pajak' => 0),
            'lain'     => array(),
        );

        foreach ($rows as $row) {
            $group = strtoupper(trim((string) $row['idgrouptax']));
            $jenis = strtoupper(trim((string) $row['jenis']));

            $leg = null;
            if (strpos($group, 'PPN') !== false) {
                $leg = ($jenis === 'PENJUALAN') ? 'keluaran' : 'masukan';
            }

            if ($leg !== null) {
                $posisi[$leg]['dpp']   += (float) $row['dpp'];
                $posisi[$leg]['pajak'] += (float) $row['pajak'];
            } else {
                $posisi['lain'][] = array(
                    'jenis'      => $jenis,
                    'idgrouptax' => trim((string) $row['idgrouptax']),
                    'dpp'        => (float) $row['dpp'],
                    'pajak'      => (float) $row['pajak'],
                );
            }
        }

        $posisi['selisih'] = $posisi['keluaran']['pajak'] - $posisi['masukan']['pajak'];

        return $posisi;
    }

}
