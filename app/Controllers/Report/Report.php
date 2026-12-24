<?php

namespace App\Controllers\Report;

use App\Controllers\BaseController;

class Report extends BaseController
{

    /* =========================================================
    LAPORAN MASTER BARANG
    ========================================================= */
    public function masterbarang()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Master Barang";
        $data['jenisLaporan'] = 'masterbarang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_mbarang', $data);
    }

    /* =========================================================
    PREVIEW DATA MASTER BARANG — AJAX pagination
    ========================================================= */
    public function previewLaporanMasterBarang()
    {
        $idbarang = $this->request->getPost('idbarang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $offset = ($page - 1) * $perpage;

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($idbarang)) {
            $where[] = "TRIM(idbarang) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($idbarang)) . '%';
        }

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        /* ====== DATA (tanpa LIMIT; dipakai hitung total & filter header) ====== */
        $sqlData = "
            SELECT
                TRIM(idbarang)          AS idbarang,
                TRIM(nmbarang)          AS nmbarang,
                minstock                AS minstock,
                ppersediaan             AS ppersediaan,
                TRIM(unit)              AS unit,
                TRIM(description)       AS description,
                TRIM(discontinue)       AS discontinue,
                TRIM(inputby)           AS inputby,
                TO_CHAR(inputdate, 'DD/MM/YYYY HH24:MI:SS') AS inputdate,
                TRIM(idgroup)           AS idgroup,
                berat                   AS berat,
                lsize                   AS lsize,
                psize                   AS psize,
                tsize                   AS tsize,
                TRIM(idtype)            AS idtype,
                TRIM(idgolonganbarang)  AS idgolonganbarang,
                TRIM(idjenisproduk)     AS idjenisproduk,
                TRIM(idkelompokbarang)  AS idkelompokbarang,
                ''                      AS launchingdate,
                TRIM(deflocation)       AS deflocation,
                TRIM(grade)             AS batch,
                TRIM(idprincipal)       AS idprincipal,
                0                       AS batasexpdate,
                ''                      AS fastmoving,
                ''                      AS withserialno,
                psj                      AS prksuratjalan,
                volume                  AS volume,
                TRIM(lokasireff)        AS lokasireff,
                ''                      AS satuandinkes,
                ''                      AS konversidinkes,
                '01'                    AS job,
                'Approval'              AS approval,
                ''                      AS tglapproved,
                ''                      AS approvedby,
                ''                      AS prkrevenue,
                ''                      AS prkhpp,
                ''                      AS prkproduksi,
                ''                      AS kategoribarang,
                gw                      AS gw,
                TRIM(kdtax)             AS kdtax,
                TRIM(satuantax)         AS satuantax
            FROM sc_mst.mbarang
            $whereSql
            ORDER BY idbarang
        ";

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;

        $sqlData  = $cfData['sql'];
        $bindData = $cfData['binds'];

        /* ====== COUNT ====== */
        $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* ====== DATA HALAMAN INI ====== */
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    /* =========================================================
    DOWNLOAD EXCEL — MASTER BARANG
    ========================================================= */
    public function downloadLaporanMasterBarang()
    {
        $idbarang = $this->request->getPost('idbarang');

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($idbarang)) {
            $where[] = "TRIM(idbarang) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($idbarang)) . '%';
        }

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        /* ====== SQL ====== */
        $sql = "
            SELECT
                TRIM(idbarang)          AS idbarang,
                TRIM(nmbarang)          AS nmbarang,
                minstock                AS minstock,
                ppersediaan             AS ppersediaan,
                TRIM(unit)              AS unit,
                TRIM(description)       AS description,
                TRIM(discontinue)       AS discontinue,
                TRIM(inputby)           AS inputby,
                TO_CHAR(inputdate, 'DD/MM/YYYY HH24:MI:SS') AS inputdate,
                TRIM(idgroup)           AS idgroup,
                berat                   AS berat,
                lsize                   AS lsize,
                psize                   AS psize,
                tsize                   AS tsize,
                TRIM(idtype)            AS idtype,
                TRIM(idgolonganbarang)  AS idgolonganbarang,
                TRIM(idjenisproduk)     AS idjenisproduk,
                TRIM(idkelompokbarang)  AS idkelompokbarang,
                ''                      AS launchingdate,
                TRIM(deflocation)       AS deflocation,
                TRIM(grade)             AS batch,
                TRIM(idprincipal)       AS idprincipal,
                0                       AS batasexpdate,
                ''                      AS fastmoving,
                ''                      AS withserialno,
                psj                      AS prksuratjalan,
                volume                  AS volume,
                TRIM(lokasireff)        AS lokasireff,
                ''                      AS satuandinkes,
                ''                      AS konversidinkes,
                '01'                    AS job,
                'Approval'              AS approval,
                ''                      AS tglapproved,
                ''                      AS approvedby,
                ''                      AS prkrevenue,
                ''                      AS prkhpp,
                ''                      AS prkproduksi,
                ''                      AS kategoribarang,
                gw                      AS gw,
                TRIM(kdtax)             AS kdtax,
                TRIM(satuantax)         AS satuantax
            FROM sc_mst.mbarang
            $whereSql
            ORDER BY idbarang
        ";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Laporan Master Barang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $judulLaporan = 'LAPORAN MASTER BARANG';

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->mergeCells('A1:AO1');   // 41 kolom
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        /* --- Header: 41 kolom --- */
        $headers = [
            'Kode', 'Nama', 'Qty Minimum', 'Prk Persediaan', 'Satuan', 'Keterangan',
            'Discontinue', 'Create By', 'Terakhir Simpan', 'Group_',
            'Berat', 'Panjang', 'Lebar', 'Tinggi',
            'Jenis Barang', 'Golongan', 'Jenis Produk', 'Kelompok Barang',
            'Launching Date', 'Gudang Default', 'Spec', 'Principal',
            'Batas Expired Date', 'Fast Moving', 'With Serial No.', 'Prk Surat Jalan',
            'Volume', 'Lokasi Reff', 'Satuan DinKes', 'Konversi Dinkes',
            'JOB', 'Approval', 'Tgl Approved', 'Approved by',
            'Prk Revenue', 'Prk HPP', 'Prk Produksi', 'Kategori Barang',
            'Gross Weight', 'Kode Barang Tax', 'Satuan Tax'
        ]; // 41 kolom
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'AO';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, count($headers), 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $rowData = [
                $r['idbarang'], $r['nmbarang'], $r['minstock'], $r['ppersediaan'], $r['unit'], $r['description'],
                $r['discontinue'], $r['inputby'], $r['inputdate'], $r['idgroup'],
                $r['berat'], $r['lsize'], $r['psize'], $r['tsize'],
                $r['idtype'], $r['idgolonganbarang'], $r['idjenisproduk'], $r['idkelompokbarang'],
                $r['launchingdate'], $r['deflocation'], $r['batch'], $r['idprincipal'],
                $r['batasexpdate'], $r['fastmoving'], $r['withserialno'], $r['prksuratjalan'],
                $r['volume'], $r['lokasireff'], $r['satuandinkes'], $r['konversidinkes'],
                $r['job'], $r['approval'], $r['tglapproved'], $r['approvedby'],
                $r['prkrevenue'], $r['prkhpp'], $r['prkproduksi'], $r['kategoribarang'],
                $r['gw'], $r['kdtax'], $r['satuantax']
            ];

            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        /* ====== AUTO-WIDTH ====== */
        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        /* ====== FORMAT ANGKA ====== */
        // C=Qty Min, D=Prk Persediaan, K=Berat, L=Panjang, M=Lebar, N=Tinggi,
        // AA=Volume, AM=Gross Weight
        $firstDataRow = 4;
        $lastDataRow  = max(4, $rowNum - 1);
        foreach (['C','D','K','L','M','N','AA','AM'] as $col) {
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        /* ====== OUTPUT ====== */
        $namaFile = 'Laporan_MasterBarang_' . date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
    LAPORAN MASTER CUSTOMER
    ========================================================= */
    public function mastercustomer()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Master Customer";
        $data['jenisLaporan'] = 'mastercustomer';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_mcustomer', $data);
    }

    private function buildQueryMasterCustomer()
    {
        $sql = "SELECT
                    TRIM(c.kdcustomer)              AS kdcustomer,
                    TRIM(c.nmcustomer)              AS nmcustomer,
                    TRIM(c.cp)                      AS cp,
                    TRIM(c.phone)                   AS phone,
                    TRIM(c.fax)                     AS fax,
                    TRIM(c.alamat_kantor)           AS alamat,
                    TRIM(c.kodepos_kantor)          AS kodepos,
                    TRIM(c.npwp)                    AS npwp,
                    TRIM(c.keterangan)              AS keterangan,
                    c.plafon                        AS plafon,
                    TRIM(k.namakotakab)             AS nmkota,
                    TRIM(m.nmmarket)                AS nmmarket,
                    TRIM(c.blacklist)               AS blacklist,
                    TRIM(c.namanpwp)                AS namanpwp,
                    TRIM(c.alamatnpwp)              AS alamatnpwp,
                    TRIM(kn.namakotakab)            AS nmkotanpwp,
                    TRIM(c.email)                   AS email,
                    TRIM(c.jabatan)                 AS jabatan,
                    TRIM(c.npkp)                    AS npkp,
                    TRIM(c.grade)                   AS grade,
                    TRIM(c.koderetur)               AS koderetur,
                    TRIM(c.salesman)                AS salesman,
                    TRIM(c.kolektor)                AS kolektor,
                    ''                              AS billto,
                    ''                              AS sendto,
                    TRIM(c.isfaktur)                AS statusfpj,
                    c.jthtempo                      AS jthtempo,
                    TRIM(c.idcoretax)               AS jenisidpembeli,
                    TRIM(c.idtku)                   AS idtkupembeli,
                    '' AS namapsa, '' AS emailpsa, '' AS telppsa, '' AS noijinpsa,
                    '' AS namaapoteker, '' AS kodestra, '' AS nosipa,
                    '' AS telpapoteker, '' AS emailapoteker, '' AS alamatapoteker,
                    '' AS masaberlakusipa, '' AS masaberlakupsa
                FROM sc_mst.customer c
                LEFT JOIN sc_mst.kotakab k  ON TRIM(k.kodekotakab)  = TRIM(c.kota_kantor)
                LEFT JOIN sc_mst.kotakab kn ON TRIM(kn.kodekotakab) = TRIM(c.idkotanpwp)
                LEFT JOIN sc_mst.market  m  ON TRIM(m.idmarket)     = TRIM(c.idmarket)";
        return $sql;
    }

    public function previewLaporanMasterCustomer()
    {
        $kdcustomer = $this->request->getPost('kdcustomer');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $where = []; $bind = [];
        if (!empty($kdcustomer)) {
            $where[] = "(TRIM(c.kdcustomer) ILIKE ? OR TRIM(c.nmcustomer) ILIKE ?)";
            $bind[]  = '%' . trim($kdcustomer) . '%';
            $bind[]  = '%' . trim($kdcustomer) . '%';
        }
        $whereSql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';

        $sqlBase = $this->buildQueryMasterCustomer() . $whereSql;

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlBase, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;
        $sqlBase = $cfData['sql'];
        $bind    = $cfData['binds'];

        $offset  = ($page - 1) * $perpage;

        $totalRow = $this->db->query(
            "SELECT COUNT(*) AS total FROM (" . $sqlBase . ") x", $bind
        )->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $rows = $this->db->query(
            $sqlBase . " ORDER BY kdcustomer LIMIT ? OFFSET ?",
            array_merge($bind, [$perpage, $offset])
        )->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanMasterCustomer()
    {
        $kdcustomer = $this->request->getPost('kdcustomer');

        $where = []; $bind = [];
        if (!empty($kdcustomer)) {
            $where[] = "(TRIM(c.kdcustomer) ILIKE ? OR TRIM(c.nmcustomer) ILIKE ?)";
            $bind[]  = '%' . trim($kdcustomer) . '%';
            $bind[]  = '%' . trim($kdcustomer) . '%';
        }
        $whereSql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql = $this->buildQueryMasterCustomer() . $whereSql . " ORDER BY kdcustomer";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) exit('Query gagal.');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN MASTER CUSTOMER');
        $sheet->mergeCells('A1:AO1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $headers = [
            'Kode', 'Nama', 'CP', 'Phone', 'Fax', 'Alamat', 'Kode Post', 'NPWP',
            'Keterangan', 'Max Plafon', 'Kota', 'Market', 'BlackList',
            'Nama NPWP', 'Alamat NPWP', 'Kota NPWP', 'Email', 'Jabatan', 'NPKP',
            'Grade', 'Kode Retur', 'Salesman', 'Kolektor', 'Bill To', 'Send To',
            'Status FPJ', 'Periode Jatuh Tempo', 'Jenis ID Pembeli', 'ID TKU Pembeli',
            'Nama PSA', 'Email PSA', 'Telp PSA', 'No.Ijin PSA',
            'Nama Apoteker', 'Kode STRA Apoteker', 'No.SIPA/SIKA Apoteker',
            'Telp Apoteker', 'Email Apoteker', 'Alamat Apoteker',
            'Masa Berlaku No.SIPA/SIKA', 'Masa Berlaku PSA'
        ];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:AO3')->getFont()->setBold(true);
        $sheet->getStyle('A3:AO3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4; $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['kdcustomer'], $r['nmcustomer'], $r['cp'], $r['phone'], $r['fax'],
                $r['alamat'], $r['kodepos'], $r['npwp'], $r['keterangan'], $r['plafon'],
                $r['nmkota'], $r['nmmarket'], $r['blacklist'],
                $r['namanpwp'], $r['alamatnpwp'], $r['nmkotanpwp'],
                $r['email'], $r['jabatan'], $r['npkp'], $r['grade'],
                $r['koderetur'], $r['salesman'], $r['kolektor'],
                $r['billto'], $r['sendto'], $r['statusfpj'], $r['jthtempo'],
                $r['jenisidpembeli'], $r['idtkupembeli'],
                $r['namapsa'], $r['emailpsa'], $r['telppsa'], $r['noijinpsa'],
                $r['namaapoteker'], $r['kodestra'], $r['nosipa'],
                $r['telpapoteker'], $r['emailapoteker'], $r['alamatapoteker'],
                $r['masaberlakusipa'], $r['masaberlakupsa']
            ], null, 'A' . $rowNum);
            $rowNum++; $rowCount++;
        }
        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data.');
            $sheet->mergeCells('A4:AO4');
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }
        // Format plafon sebagai angka
        $firstData = 4; $lastData = max(4, $rowNum - 1);
        $sheet->getStyle("J{$firstData}:J{$lastData}")
            ->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->freezePane('A4');

        $namaFile = 'Laporan_MasterCustomer_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }


    /* =========================================================
    LAPORAN MASTER SUPPLIER
    ========================================================= */
    public function mastersupplier()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Master Supplier";
        $data['jenisLaporan'] = 'mastersupplier';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_msupplier', $data);
    }

    private function buildQueryMasterSupplier()
    {
        $sql = "SELECT
                    TRIM(s.kdsupplier)              AS kdsupplier,
                    TRIM(s.nmsupplier)              AS nmsupplier,
                    TRIM(s.cp)                      AS cp,
                    TRIM(s.phone)                   AS phone,
                    TRIM(s.fax)                     AS fax,
                    TRIM(s.alamat)                  AS alamat,
                    ''                              AS kodepos,
                    TRIM(s.npwp)                    AS npwp,
                    TRIM(s.keterangan)              AS keterangan,
                    TRIM(k.namakotakab)             AS nmkota,
                    TRIM(m.nmmarket)                AS nmmarket,
                    TRIM(s.email)                   AS email,
                    TRIM(s.jabatan)                 AS jabatan,
                    TRIM(s.npkp)                    AS npkp,
                    s.jthtempo                      AS jthtempo
                FROM sc_mst.mstsupplier s
                LEFT JOIN sc_mst.kotakab k ON TRIM(k.kodekotakab) = TRIM(s.idkota)
                LEFT JOIN sc_mst.market  m ON TRIM(m.idmarket)    = TRIM(s.idmarket)";
        return $sql;
    }

    public function previewLaporanMasterSupplier()
    {
        $kdsupplier = $this->request->getPost('kdsupplier');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $where = []; $bind = [];
        if (!empty($kdsupplier)) {
            $where[] = "(TRIM(s.kdsupplier) ILIKE ? OR TRIM(s.nmsupplier) ILIKE ?)";
            $bind[]  = '%' . trim($kdsupplier) . '%';
            $bind[]  = '%' . trim($kdsupplier) . '%';
        }
        $whereSql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';

        $sqlBase = $this->buildQueryMasterSupplier() . $whereSql;

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlBase, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;
        $sqlBase = $cfData['sql'];
        $bind    = $cfData['binds'];

        $offset  = ($page - 1) * $perpage;

        $totalRow = $this->db->query(
            "SELECT COUNT(*) AS total FROM (" . $sqlBase . ") x", $bind
        )->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $rows = $this->db->query(
            $sqlBase . " ORDER BY kdsupplier LIMIT ? OFFSET ?",
            array_merge($bind, [$perpage, $offset])
        )->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanMasterSupplier()
    {
        $kdsupplier = $this->request->getPost('kdsupplier');

        $where = []; $bind = [];
        if (!empty($kdsupplier)) {
            $where[] = "(TRIM(s.kdsupplier) ILIKE ? OR TRIM(s.nmsupplier) ILIKE ?)";
            $bind[]  = '%' . trim($kdsupplier) . '%';
            $bind[]  = '%' . trim($kdsupplier) . '%';
        }
        $whereSql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql = $this->buildQueryMasterSupplier() . $whereSql . " ORDER BY kdsupplier";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) exit('Query gagal.');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN MASTER SUPPLIER');
        $sheet->mergeCells('A1:O1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $headers = [
            'Kode', 'Nama', 'CP', 'Phone', 'Fax', 'Alamat', 'Kode Post', 'NPWP',
            'Keterangan', 'Kota', 'Market', 'Email', 'Jabatan', 'NPKP', 'Periode Jatuh Tempo'
        ];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:O3')->getFont()->setBold(true);
        $sheet->getStyle('A3:O3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4; $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['kdsupplier'], $r['nmsupplier'], $r['cp'], $r['phone'], $r['fax'],
                $r['alamat'], $r['kodepos'], $r['npwp'], $r['keterangan'],
                $r['nmkota'], $r['nmmarket'], $r['email'], $r['jabatan'],
                $r['npkp'], $r['jthtempo']
            ], null, 'A' . $rowNum);
            $rowNum++; $rowCount++;
        }
        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data.');
            $sheet->mergeCells('A4:O4');
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }
        $sheet->freezePane('A4');

        $namaFile = 'Laporan_MasterSupplier_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }





    /* =========================================================
    LAPORAN OUTSTANDING PP
    ========================================================= */
    public function outspp()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Outstanding PP";
        $data['jenisLaporan'] = 'outstanding';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_outspp', $data);
    }

    /* =========================================================
    LAPORAN PP HISTORY
    ========================================================= */
    public function pphistory()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan PP History";
        $data['jenisLaporan'] = 'history';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_pphistory', $data);
    }

    /* =========================================================
    COMMON DATA — dipakai kedua view
    ========================================================= */
    private function commonData($kodemenu = 'I.H.B', $versirelease = 'I.H.B/01', $releasedate = '2025-04-12 00:00:00')
    {
        $dtlbranch = $this->m_global->q_branch()->getRowArray();
        $data['branch'] = $dtlbranch['branch'];

        $nama         = trim($this->session->get('nama'));
        $kodemenu     = trim($kodemenu);
        $versirelease = trim($versirelease);

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x       = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);

        $data['x']         = $x['rows'];
        $data['y']         = $x['res'];
        $data['t']         = $x['xn'];
        $data['kodemenu']  = $kodemenu;
        $data['version']   = $versidb;
        $data['nama']      = $nama;

        /* error handling */
        $paramerror = " and userid='$nama' and modul='" . $kodemenu . "'";
        $dtlerror   = $this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err  = $this->m_trxerror->q_trxerror($paramerror)->getNumRows();

        $errordesc   = isset($dtlerror['description'])  ? trim($dtlerror['description'])  : '';
        $nomorakhir1 = isset($dtlerror['nomorakhir1'])  ? trim($dtlerror['nomorakhir1'])  : '';
        $errorcode   = isset($dtlerror['errorcode'])    ? trim($dtlerror['errorcode'])    : '';

        if ($count_err > 0 && $errordesc <> '') {
            if ($dtlerror['errorcode'] == 0) {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "<div class='alert alert-info'>$errordesc</div>";
            }
        } else {
            $data['message'] = ($errorcode == '0')
                ? "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>"
                : "";
        }

        /* akses */
        $role = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        return $data;
    }


    /* =========================================================
    PREVIEW DATA PP — AJAX, server-side pagination
    ========================================================= */
    public function previewLaporanPP()
    {
        $jenis    = $this->request->getPost('jenisLaporan');
        $tglrange = $this->request->getPost('tglrange');
        $docno    = $this->request->getPost('docno');
        $idbarang = $this->request->getPost('idbarang');
        $cabang   = $this->request->getPost('cabang');
        $pemohon  = trim((string) $this->request->getPost('pemohon'));

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $offset = ($page - 1) * $perpage;

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "pp.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($idbarang)) {
            $where[] = "TRIM(dtl.idbarang) = ?";
            $bind[]  = trim(strtoupper($idbarang));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(pp.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }
        if ($pemohon !== '') {
            $where[] = "(TRIM(pp.pemohon) ILIKE ? OR TRIM(pp.inputby) ILIKE ?)";
            $bind[]  = '%' . strtoupper($pemohon) . '%';
            $bind[]  = '%' . strtoupper($pemohon) . '%';
        }

        /* =========================================================
        OUTSTANDING — logika LAMA (tidak diubah)
        ========================================================= */
        if ($jenis !== 'history') {
            $whereOut   = $where;
            $whereOut[] = "(COALESCE(dtl.qtypo,0) + COALESCE(dtl.qtyvoid,0)) <> dtl.qty";
            $whereOut[] = "TRIM(pp.status) <> 'C'";
            $whereSql   = ' WHERE ' . implode(' AND ', $whereOut);

            $sqlData = "
                SELECT
                    TRIM(dtl.docno)                      AS docno,
                    TO_CHAR(pp.docdate, 'DD/MM/YYYY')    AS docdate,
                    TRIM(pp.cabang)                      AS cabang,
                    TRIM(pp.pemohon)                     AS pemohon,
                    TRIM(dtl.idbarang)                   AS idbarang,
                    TRIM(dtl.nmbarang)                   AS nmbarang,
                    TRIM(dtl.unit)                       AS unit,
                    dtl.qty                              AS qty,
                    dtl.qtypo                            AS qtypo,
                    dtl.qtyvoid                          AS qtyvoid,
                    (COALESCE(dtl.qtypo,0) + COALESCE(dtl.qtyvoid,0)) AS qty_proses,
                    dtl.description                      AS description,
                    TRIM(dtl.capexno)                    AS capexno,
                    pp.keterangan                        AS keterangan_pp
                FROM sc_trx.pp_dtl dtl
                INNER JOIN sc_trx.pp pp ON TRIM(pp.docno) = TRIM(dtl.docno)
                $whereSql
                ORDER BY pp.docdate DESC, dtl.docno, dtl.idurut
            ";

            // Filter header (Excel-style) dari tabel preview
            $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
            if ($cfResp !== null) return $cfResp;

            $sqlData  = $cfData['sql'];
            $bindData = $cfData['binds'];

            $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
            $total     = (int)($totalRow['total'] ?? 0);
            $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

            $bindData[] = $perpage;
            $bindData[] = $offset;

            $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

            return $this->response->setJSON([
                'status'     => 'ok',
                'data'       => $rows,
                'page'       => $page,
                'perpage'    => $perpage,
                'total'      => $total,
                'total_page' => $totalPage,
            ]);
        }

        /* =========================================================
        HISTORY — UNION PP Detail + PO Detail
        ========================================================= */
        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        $unionSql = "
            /* --- Bagian 1: baris PP --- */
            SELECT
                TRIM(dtl.docno)                     AS docno_pp,
                ''                                  AS jurnal,
                TO_CHAR(pp.docdate, 'DD/MM/YYYY')   AS docdate,
                TRIM(pp.inputby)                    AS userid,
                TRIM(dtl.idbarang)                  AS idbarang,
                dtl.qty                             AS qty,
                0                                   AS qty_realisasi,
                TRIM(pp.pemohon)                    AS nama_user,
                TRIM(dtl.nmbarang)                  AS nmbarang,
                TRIM(dtl.unit)                      AS unit,
                dtl.description                     AS spec,
                pp.keterangan                       AS ket_pp_header,
                dtl.description                     AS ket_detail,
                TO_CHAR(pp.estpakai, 'DD/MM/YYYY')  AS tglpakai,
                TRIM(pp.cabang)                     AS job,
                1                                   AS src_order,
                CASE
                    WHEN TRIM(pp.status) = 'C'                                       THEN 'CANCEL'
                    WHEN COALESCE(agg.total_po, 0) >= dtl.qty                        THEN 'FINISH'
                    WHEN COALESCE(agg.total_po, 0) > 0 AND agg.total_po < dtl.qty    THEN 'OUTSTANDING'
                    ELSE                                                                  'OUTSTANDING'
                END                                 AS status_outstanding,
                COALESCE(agg.total_po, 0)           AS total_realisasi
            FROM sc_trx.pp_dtl dtl
            INNER JOIN sc_trx.pp pp ON TRIM(pp.docno) = TRIM(dtl.docno)
            LEFT JOIN (
                SELECT TRIM(docnopp) AS docnopp, SUM(qty) AS total_po
                FROM sc_trx.po_dtl
                GROUP BY TRIM(docnopp)
            ) agg ON agg.docnopp = TRIM(dtl.docno)
            $whereSql

            UNION ALL

            /* --- Bagian 2: baris PO --- */
            SELECT
                TRIM(dtl.docno)                     AS docno_pp,
                TRIM(pod.docno)                     AS jurnal,
                TO_CHAR(pp.docdate, 'DD/MM/YYYY')   AS docdate,
                TRIM(pp.inputby)                    AS userid,
                TRIM(dtl.idbarang)                  AS idbarang,
                0                                   AS qty,
                pod.qty                             AS qty_realisasi,
                TRIM(pp.pemohon)                    AS nama_user,
                TRIM(dtl.nmbarang)                  AS nmbarang,
                TRIM(dtl.unit)                      AS unit,
                dtl.description                     AS spec,
                pp.keterangan                       AS ket_pp_header,
                dtl.description                     AS ket_detail,
                TO_CHAR(pp.estpakai, 'DD/MM/YYYY')  AS tglpakai,
                TRIM(pp.cabang)                     AS job,
                2                                   AS src_order,
                CASE
                    WHEN TRIM(pp.status) = 'C'                                       THEN 'CANCEL'
                    WHEN COALESCE(agg.total_po, 0) >= dtl.qty                        THEN 'FINISH'
                    WHEN COALESCE(agg.total_po, 0) > 0 AND agg.total_po < dtl.qty    THEN 'OUTSTANDING'
                    ELSE                                                                  'OUTSTANDING'
                END                                 AS status_outstanding,
                COALESCE(agg.total_po, 0)           AS total_realisasi
            FROM sc_trx.pp_dtl dtl
            INNER JOIN sc_trx.pp pp       ON TRIM(pp.docno)    = TRIM(dtl.docno)
            INNER JOIN sc_trx.po_dtl pod  ON TRIM(pod.docnopp)  = TRIM(dtl.docno)
            LEFT JOIN (
                SELECT TRIM(docnopp) AS docnopp, SUM(qty) AS total_po
                FROM sc_trx.po_dtl
                GROUP BY TRIM(docnopp)
            ) agg ON agg.docnopp = TRIM(dtl.docno)
            $whereSql
        ";

        /* Filter header (Excel-style) dihitung pada hasil union */
        $cfUnion = $this->headerColFilterApplyTo($unionSql, array_merge($bind, $bind), $cfResp);
        if ($cfResp !== null) return $cfResp;
        $unionSql  = $cfUnion['sql'];
        $bindUnion = $cfUnion['binds'];

        /* COUNT */
        $sqlCount  = "SELECT COUNT(*) AS total FROM ($unionSql) x";
        $totalRow  = $this->db->query($sqlCount, $bindUnion)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* DATA */
        $sqlData = "SELECT * FROM ($unionSql) z
                    ORDER BY docdate DESC, docno_pp, idbarang
                    LIMIT ? OFFSET ?";
        $bindData   = $bindUnion;
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData, $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPP()
    {
        $jenis    = $this->request->getPost('jenisLaporan');
        $tglrange = $this->request->getPost('tglrange');
        $docno    = $this->request->getPost('docno');
        $idbarang = $this->request->getPost('idbarang');
        $cabang   = $this->request->getPost('cabang');
        $pemohon  = trim((string) $this->request->getPost('pemohon'));

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "pp.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($idbarang)) {
            $where[] = "TRIM(dtl.idbarang) = ?";
            $bind[]  = trim(strtoupper($idbarang));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(pp.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }
        if ($pemohon !== '') {
            $where[] = "(TRIM(pp.pemohon) ILIKE ? OR TRIM(pp.inputby) ILIKE ?)";
            $bind[]  = '%' . strtoupper($pemohon) . '%';
            $bind[]  = '%' . strtoupper($pemohon) . '%';
        }

        /* =========================================================
        TENTUKAN QUERY & HEADER
        ========================================================= */
        if ($jenis !== 'history') {
            /* ---- OUTSTANDING (logika lama) ---- */
            $where[]    = "(COALESCE(dtl.qtypo,0) + COALESCE(dtl.qtyvoid,0)) <> dtl.qty";
            $where[]    = "TRIM(pp.status) <> 'C'";
            $whereSql   = ' WHERE ' . implode(' AND ', $where);
            $bindData   = $bind;

            $sql = "
                SELECT
                    TRIM(dtl.docno)                      AS docno,
                    TO_CHAR(pp.docdate, 'DD/MM/YYYY')    AS docdate,
                    TRIM(pp.cabang)                      AS cabang,
                    TRIM(pp.pemohon)                     AS pemohon,
                    TRIM(dtl.idbarang)                   AS idbarang,
                    TRIM(dtl.nmbarang)                   AS nmbarang,
                    TRIM(dtl.unit)                       AS unit,
                    dtl.qty                              AS qty,
                    dtl.qtypo                            AS qtypo,
                    dtl.qtyvoid                          AS qtyvoid,
                    (COALESCE(dtl.qtypo,0) + COALESCE(dtl.qtyvoid,0)) AS qty_proses,
                    dtl.description                      AS description,
                    TRIM(dtl.capexno)                    AS capexno,
                    pp.keterangan                        AS keterangan_pp
                FROM sc_trx.pp_dtl dtl
                INNER JOIN sc_trx.pp pp ON TRIM(pp.docno) = TRIM(dtl.docno)
                $whereSql
                ORDER BY pp.docdate DESC, dtl.docno, dtl.idurut
            ";

            $judulLaporan = 'LAPORAN OUTSTANDING PP';
            $headers      = [
                'No. Dokumen','Tanggal','Cabang','Pemohon','ID Barang','Nama Barang',
                'Satuan','Qty','Qty PO','Qty Void','Qty Proses',
                'Keterangan','No. Capex','Keterangan PP'
            ];
        } else {
            /* ---- HISTORY (UNION PP + PO) ---- */
            $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

            $unionSql = "
            SELECT
                TRIM(dtl.docno)                     AS docno_pp,
                ''                                  AS jurnal,
                TO_CHAR(pp.docdate, 'DD/MM/YYYY')   AS docdate,
                TRIM(pp.inputby)                    AS userid,
                TRIM(dtl.idbarang)                  AS idbarang,
                dtl.qty                             AS qty,
                0                                   AS qty_realisasi,
                TRIM(pp.pemohon)                    AS nama_user,
                TRIM(dtl.nmbarang)                  AS nmbarang,
                TRIM(dtl.unit)                      AS unit,
                dtl.description                     AS spec,
                pp.keterangan                       AS ket_pp_header,
                dtl.description                     AS ket_detail,
                TO_CHAR(pp.estpakai, 'DD/MM/YYYY')  AS tglpakai,
                TRIM(pp.cabang)                     AS job,
                1                                   AS src_order,
                CASE
                    WHEN TRIM(pp.status) = 'C'                                 THEN 'CANCEL'
                    WHEN COALESCE(agg.total_po, 0) >= dtl.qty                  THEN 'FINISH'
                    ELSE                                                            'OUTSTANDING'
                END                                 AS status_outstanding,
                COALESCE(agg.total_po, 0)           AS total_realisasi
            FROM sc_trx.pp_dtl dtl
            INNER JOIN sc_trx.pp pp ON TRIM(pp.docno) = TRIM(dtl.docno)
            LEFT JOIN (
                SELECT TRIM(docnopp) AS docnopp,
                    TRIM(idbarang) AS idbarang,
                    SUM(qty) AS total_po
                FROM sc_trx.po_dtl
                GROUP BY TRIM(docnopp), TRIM(idbarang)
            ) agg
                ON  agg.docnopp  = TRIM(dtl.docno)
                AND agg.idbarang = TRIM(dtl.idbarang)
            $whereSql

            UNION ALL

            SELECT
                TRIM(dtl.docno)                     AS docno_pp,
                TRIM(pod.docno)                     AS jurnal,
                TO_CHAR(pp.docdate, 'DD/MM/YYYY')   AS docdate,
                TRIM(pp.inputby)                    AS userid,
                TRIM(dtl.idbarang)                  AS idbarang,
                0                                   AS qty,
                pod.qty                             AS qty_realisasi,
                TRIM(pp.pemohon)                    AS nama_user,
                TRIM(dtl.nmbarang)                  AS nmbarang,
                TRIM(dtl.unit)                      AS unit,
                dtl.description                     AS spec,
                pp.keterangan                       AS ket_pp_header,
                dtl.description                     AS ket_detail,
                TO_CHAR(pp.estpakai, 'DD/MM/YYYY')  AS tglpakai,
                TRIM(pp.cabang)                     AS job,
                2                                   AS src_order,
                CASE
                    WHEN TRIM(pp.status) = 'C'                                 THEN 'CANCEL'
                    WHEN COALESCE(agg.total_po, 0) >= dtl.qty                  THEN 'FINISH'
                    ELSE                                                            'OUTSTANDING'
                END                                 AS status_outstanding,
                COALESCE(agg.total_po, 0)           AS total_realisasi
            FROM sc_trx.pp_dtl dtl
            INNER JOIN sc_trx.pp pp ON TRIM(pp.docno) = TRIM(dtl.docno)
            INNER JOIN sc_trx.po_dtl pod
                ON  TRIM(pod.docnopp)  = TRIM(dtl.docno)
                AND TRIM(pod.idbarang) = TRIM(dtl.idbarang)
            LEFT JOIN (
                SELECT TRIM(docnopp) AS docnopp,
                    TRIM(idbarang) AS idbarang,
                    SUM(qty) AS total_po
                FROM sc_trx.po_dtl
                GROUP BY TRIM(docnopp), TRIM(idbarang)
            ) agg
                ON  agg.docnopp  = TRIM(dtl.docno)
                AND agg.idbarang = TRIM(dtl.idbarang)
            $whereSql
        ";

            $sql      = "SELECT docno_pp, jurnal, docdate, userid, idbarang, qty, qty_realisasi,
                            nama_user, nmbarang, unit, spec, ket_pp_header, ket_detail,
                            tglpakai, job, status_outstanding
                    FROM ($unionSql) z
                    ORDER BY docdate DESC, docno_pp, idbarang, src_order, jurnal";
            $bindData = array_merge($bind, $bind);

            $judulLaporan = 'LAPORAN PP HISTORY';
            $headers = [
                'No. PP','Jurnal','Tanggal','UserID','Kode Barang','Qty',
                'Qty Realisasi','Nama User','Nama Barang','Satuan','Spec',
                'Keterangan PP Header','Keterangan Detail','Tanggal Pakai','Job','Status'
            ];
        }

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bindData);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bindData);
        if ($query === false) {
            log_message('error', 'Laporan PP query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $colCount = count($headers);
        $lastCol  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, $colCount, 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $rowData = array_values($r);
            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }
            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_PP_' . ucfirst($jenis) . '_' . date('Ymd_His') . '.xlsx';
        $writer   = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }





    // ========================== PO SECTION =====================================



    /* =========================================================
    LAPORAN OUTSTANDING PO
    ========================================================= */
    public function outspo()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Outstanding PO";
        $data['jenisLaporan'] = 'outstanding_po';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_outspo', $data);
    }

    /* =========================================================
    LAPORAN PO HISTORY
    ========================================================= */
    public function pohistory()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan PO History";
        $data['jenisLaporan'] = 'history_po';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_pohistory', $data);
    }

    /* =========================================================
   PREVIEW DATA PO — AJAX, server-side pagination
   ========================================================= */
    public function previewLaporanPO()
    {
        $jenis    = $this->request->getPost('jenisLaporan');   // outstanding_po | history_po
        $tglrange = $this->request->getPost('tglrange');
        $docno    = $this->request->getPost('docno');
        $kdsupp   = $this->request->getPost('kdsupplier');
        $cabang   = $this->request->getPost('cabang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;
        $offset = ($page - 1) * $perpage;

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "po.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(pod.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdsupp)) {
            $where[] = "TRIM(po.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupp));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(po.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        /* =========================================================
        OUTSTANDING PO — logika lama (tidak diubah)
        ========================================================= */
        if ($jenis !== 'history_po') {
            $whereOut   = $where;
            $whereOut[] = "COALESCE(pod.qtylpb,0) < pod.qty";
            $whereOut[] = "TRIM(po.status) <> 'C'";
            $whereSql   = ' WHERE ' . implode(' AND ', $whereOut);

            /* --- DATA (tanpa LIMIT; dipakai hitung total & filter header) --- */
            $sqlData = "
                SELECT
                    TRIM(pod.docno)                       AS docno,
                    TO_CHAR(po.docdate, 'DD/MM/YYYY')     AS docdate,
                    TRIM(po.cabang)                       AS cabang,
                    TRIM(po.kdsupplier)                   AS kdsupplier,
                    TRIM(po.nmsupplier)                   AS nmsupplier,
                    TRIM(po.pemohon)                      AS pemohon,
                    TRIM(pod.idbarang)                    AS idbarang,
                    TRIM(pod.nmbarang)                    AS nmbarang,
                    TRIM(pod.unit)                        AS unit,
                    pod.qty                               AS qty,
                    pod.qtybonus                          AS qtybonus,
                    pod.qtylpb                            AS qtylpb,
                    pod.qtyvoid                           AS qtyvoid,
                    (COALESCE(pod.qtylpb,0) + COALESCE(pod.qtyvoid,0)) AS qty_proses,
                    pod.harga                             AS harga,
                    pod.nilai                             AS nilai,
                    pod.multidisc                         AS multidisc,
                    pod.totaldiscount                     AS totaldiscount,
                    pod.nilaipajak                        AS nilaipajak,
                    pod.descriptionpo                     AS descriptionpo,
                    pod.descriptionpp                     AS descriptionpp,
                    TRIM(pod.status)                      AS status_dtl,
                    TRIM(po.status)                       AS status_po,
                    po.keterangan                         AS keterangan_po
                FROM sc_trx.po_dtl pod
                INNER JOIN sc_trx.po po ON TRIM(po.docno) = TRIM(pod.docno)
                $whereSql
                ORDER BY po.docdate DESC, pod.docno, pod.idurut
            ";

            // Filter header (Excel-style) dari tabel preview
            $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
            if ($cfResp !== null) return $cfResp;

            $sqlData  = $cfData['sql'];
            $bindData = $cfData['binds'];

            $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
            $total     = (int)($totalRow['total'] ?? 0);
            $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

            $bindData[] = $perpage;
            $bindData[] = $offset;

            $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

            return $this->response->setJSON([
                'status'     => 'ok',
                'data'       => $rows,
                'page'       => $page,
                'perpage'    => $perpage,
                'total'      => $total,
                'total_page' => $totalPage,
            ]);
        }

        /* =========================================================
        HISTORY PO — UNION PO Detail + LPB Detail
        ========================================================= */
        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        $unionSql = "
            SELECT
                TRIM(pod.docno)                         AS docno_po,
                ''                                      AS jurnal,
                TO_CHAR(po.docdate, 'DD/MM/YYYY')       AS docdate,
                TRIM(po.kdsupplier)                     AS kdsupplier,
                TRIM(po.nmsupplier)                     AS nmsupplier,
                TRIM(pod.idbarang)                      AS idbarang,
                TRIM(pod.nmbarang)                      AS nmbarang,
                pod.qty                                 AS qty,
                0                                       AS qty_realisasi,
                TRIM(pod.unit)                          AS unit,
                pod.nilai                               AS nilai,
                TRIM(po.cabang)                         AS job,
                TRIM(po.cabang)                         AS nama_job,
                pod.harga                               AS harga_po,
                pod.descriptionpp                       AS ket_item_pp,
                TO_CHAR(po.senddate, 'DD/MM/YYYY')      AS tgl_kirim,
                1                                       AS src_order,
                CASE
                    WHEN TRIM(po.status) = 'C'                                 THEN 'CANCEL'
                    WHEN COALESCE(agg.total_lpb, 0) >= pod.qty                 THEN 'FINISH'
                    ELSE                                                            'OUTSTANDING'
                END                                     AS status_outstanding,
                COALESCE(agg.total_lpb, 0)              AS total_realisasi
            FROM sc_trx.po_dtl pod
            INNER JOIN sc_trx.po po ON TRIM(po.docno) = TRIM(pod.docno)
            LEFT JOIN (
                SELECT TRIM(docnopo)  AS docnopo,
                       TRIM(uniqueid) AS uniqueid,
                       SUM(qty)       AS total_lpb
                FROM sc_trx.lpb_dtl
                WHERE COALESCE(TRIM(docnopo), '') <> ''
                  AND uniqueid IS NOT NULL
                  AND TRIM(uniqueid) <> ''
                GROUP BY TRIM(docnopo), TRIM(uniqueid)
            ) agg ON agg.uniqueid = TRIM(pod.uniqueid)
                 AND agg.docnopo  = TRIM(pod.docno)
            $whereSql

            UNION ALL

            SELECT
                TRIM(pod.docno)                         AS docno_po,
                TRIM(lpb.docno)                         AS jurnal,
                TO_CHAR(po.docdate, 'DD/MM/YYYY')       AS docdate,
                TRIM(po.kdsupplier)                     AS kdsupplier,
                TRIM(po.nmsupplier)                     AS nmsupplier,
                TRIM(pod.idbarang)                      AS idbarang,
                TRIM(pod.nmbarang)                      AS nmbarang,
                0                                       AS qty,
                lpb.qty                                 AS qty_realisasi,
                TRIM(pod.unit)                          AS unit,
                pod.nilai                               AS nilai,
                TRIM(po.cabang)                         AS job,
                TRIM(po.cabang)                         AS nama_job,
                pod.harga                               AS harga_po,
                pod.descriptionpp                       AS ket_item_pp,
                TO_CHAR(po.senddate, 'DD/MM/YYYY')      AS tgl_kirim,
                2                                       AS src_order,
                CASE
                    WHEN TRIM(po.status) = 'C'                                 THEN 'CANCEL'
                    WHEN COALESCE(agg.total_lpb, 0) >= pod.qty                 THEN 'FINISH'
                    ELSE                                                            'OUTSTANDING'
                END                                     AS status_outstanding,
                COALESCE(agg.total_lpb, 0)              AS total_realisasi
            FROM sc_trx.po_dtl pod
            INNER JOIN sc_trx.po po       ON TRIM(po.docno)     = TRIM(pod.docno)
            INNER JOIN sc_trx.lpb_dtl lpb ON TRIM(lpb.uniqueid) = TRIM(pod.uniqueid)
                                         AND TRIM(lpb.docnopo)  = TRIM(pod.docno)
            LEFT JOIN (
                SELECT TRIM(docnopo)  AS docnopo,
                       TRIM(uniqueid) AS uniqueid,
                       SUM(qty)       AS total_lpb
                FROM sc_trx.lpb_dtl
                WHERE COALESCE(TRIM(docnopo), '') <> ''
                  AND uniqueid IS NOT NULL
                  AND TRIM(uniqueid) <> ''
                GROUP BY TRIM(docnopo), TRIM(uniqueid)
            ) agg ON agg.uniqueid = TRIM(pod.uniqueid)
                 AND agg.docnopo  = TRIM(pod.docno)
            $whereSql
        ";

        /* Filter header (Excel-style) dihitung pada hasil union */
        $cfUnion = $this->headerColFilterApplyTo($unionSql, array_merge($bind, $bind), $cfResp);
        if ($cfResp !== null) return $cfResp;
        $unionSql  = $cfUnion['sql'];
        $bindUnion = $cfUnion['binds'];

        /* --- COUNT --- */
        $sqlCount  = "SELECT COUNT(*) AS total FROM ($unionSql) x";
        $totalRow  = $this->db->query($sqlCount, $bindUnion)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* --- DATA --- */
        $sqlData = "SELECT * FROM ($unionSql) z
                    ORDER BY docdate DESC, docno_po, idbarang, src_order, jurnal
                    LIMIT ? OFFSET ?";
        $bindData   = $bindUnion;
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData, $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }



    /* =========================================================
    DOWNLOAD EXCEL — PO (Outstanding & History)
    ========================================================= */
    public function downloadLaporanPO()
    {
        $jenis    = $this->request->getPost('jenisLaporan');
        $tglrange = $this->request->getPost('tglrange');
        $docno    = $this->request->getPost('docno');
        $kdsupp   = $this->request->getPost('kdsupplier');
        $cabang   = $this->request->getPost('cabang');

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "po.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(pod.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdsupp)) {
            $where[] = "TRIM(po.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupp));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(po.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        /* =========================================================
        TENTUKAN QUERY & HEADER
        ========================================================= */
        if ($jenis !== 'history_po') {
            /* ---- OUTSTANDING PO (logika lama) ---- */
            $where[]    = "COALESCE(pod.qtylpb,0) < pod.qty";
            $where[]    = "TRIM(po.status) <> 'C'";
            $whereSql   = ' WHERE ' . implode(' AND ', $where);
            $bindData   = $bind;

            $sql = "
                SELECT
                    TRIM(pod.docno)                       AS docno,
                    TO_CHAR(po.docdate, 'DD/MM/YYYY')     AS docdate,
                    TRIM(po.cabang)                       AS cabang,
                    TRIM(po.kdsupplier)                   AS kdsupplier,
                    TRIM(po.nmsupplier)                   AS nmsupplier,
                    TRIM(po.pemohon)                      AS pemohon,
                    TRIM(pod.idbarang)                    AS idbarang,
                    TRIM(pod.nmbarang)                    AS nmbarang,
                    TRIM(pod.unit)                        AS unit,
                    pod.qty                               AS qty,
                    pod.qtybonus                          AS qtybonus,
                    pod.qtylpb                            AS qtylpb,
                    pod.qtyvoid                           AS qtyvoid,
                    (COALESCE(pod.qtylpb,0) + COALESCE(pod.qtyvoid,0)) AS qty_proses,
                    pod.harga                             AS harga,
                    pod.nilai                             AS nilai,
                    pod.multidisc                         AS multidisc,
                    pod.totaldiscount                     AS totaldiscount,
                    pod.nilaipajak                        AS nilaipajak,
                    pod.descriptionpo                     AS descriptionpo,
                    pod.descriptionpp                     AS descriptionpp,
                    TRIM(pod.status)                      AS status_dtl,
                    TRIM(po.status)                       AS status_po,
                    po.keterangan                         AS keterangan_po
                FROM sc_trx.po_dtl pod
                INNER JOIN sc_trx.po po ON TRIM(po.docno) = TRIM(pod.docno)
                $whereSql
                ORDER BY po.docdate DESC, pod.docno, pod.idurut
            ";

            $judulLaporan = 'LAPORAN OUTSTANDING PO';
            $headers      = [
                'No. Dokumen','Tanggal','Cabang','Kode Supplier','Nama Supplier','Pemohon',
                'ID Barang','Nama Barang','Satuan','Qty','Qty Bonus','Qty LPB','Qty Void',
                'Qty Proses','Harga','Nilai','Multidisc','Total Discount','Nilai Pajak',
                'Description PO','Description PP','Status Dtl','Status PO','Keterangan PO'
            ];
        } else {
            /* ---- HISTORY PO (UNION PO + LPB) ---- */
            $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

            $unionSql = "
                SELECT
                    TRIM(pod.docno)                         AS docno_po,
                    ''                                      AS jurnal,
                    TO_CHAR(po.docdate, 'DD/MM/YYYY')       AS docdate,
                    TRIM(po.kdsupplier)                     AS kdsupplier,
                    TRIM(po.nmsupplier)                     AS nmsupplier,
                    TRIM(pod.idbarang)                      AS idbarang,
                    TRIM(pod.nmbarang)                      AS nmbarang,
                    pod.qty                                 AS qty,
                    0                                       AS qty_realisasi,
                    TRIM(pod.unit)                          AS unit,
                    pod.nilai                               AS nilai,
                    TRIM(po.cabang)                         AS job,
                    TRIM(po.cabang)                         AS nama_job,
                    pod.harga                               AS harga_po,
                    pod.descriptionpp                       AS ket_item_pp,
                    TO_CHAR(po.senddate, 'DD/MM/YYYY')      AS tgl_kirim,
                    1                                       AS src_order,
                    CASE
                        WHEN TRIM(po.status) = 'C'                                 THEN 'CANCEL'
                        WHEN COALESCE(agg.total_lpb, 0) >= pod.qty                 THEN 'FINISH'
                        ELSE                                                            'OUTSTANDING'
                    END                                     AS status_outstanding,
                    COALESCE(agg.total_lpb, 0)              AS total_realisasi
                FROM sc_trx.po_dtl pod
                INNER JOIN sc_trx.po po ON TRIM(po.docno) = TRIM(pod.docno)
                LEFT JOIN (
                    SELECT TRIM(docnopo)  AS docnopo,
                           TRIM(uniqueid) AS uniqueid,
                           SUM(qty)       AS total_lpb
                    FROM sc_trx.lpb_dtl
                    WHERE COALESCE(TRIM(docnopo), '') <> ''
                      AND uniqueid IS NOT NULL
                      AND TRIM(uniqueid) <> ''
                    GROUP BY TRIM(docnopo), TRIM(uniqueid)
                ) agg ON agg.uniqueid = TRIM(pod.uniqueid)
                     AND agg.docnopo  = TRIM(pod.docno)
                $whereSql

                UNION ALL

                SELECT
                    TRIM(pod.docno)                         AS docno_po,
                    TRIM(lpb.docno)                         AS jurnal,
                    TO_CHAR(po.docdate, 'DD/MM/YYYY')       AS docdate,
                    TRIM(po.kdsupplier)                     AS kdsupplier,
                    TRIM(po.nmsupplier)                     AS nmsupplier,
                    TRIM(pod.idbarang)                      AS idbarang,
                    TRIM(pod.nmbarang)                      AS nmbarang,
                    0                                       AS qty,
                    lpb.qty                                 AS qty_realisasi,
                    TRIM(pod.unit)                          AS unit,
                    pod.nilai                               AS nilai,
                    TRIM(po.cabang)                         AS job,
                    TRIM(po.cabang)                         AS nama_job,
                    pod.harga                               AS harga_po,
                    pod.descriptionpp                       AS ket_item_pp,
                    TO_CHAR(po.senddate, 'DD/MM/YYYY')      AS tgl_kirim,
                    2                                       AS src_order,
                    CASE
                        WHEN TRIM(po.status) = 'C'                                 THEN 'CANCEL'
                        WHEN COALESCE(agg.total_lpb, 0) >= pod.qty                 THEN 'FINISH'
                        ELSE                                                            'OUTSTANDING'
                    END                                     AS status_outstanding,
                    COALESCE(agg.total_lpb, 0)              AS total_realisasi
                FROM sc_trx.po_dtl pod
                INNER JOIN sc_trx.po po       ON TRIM(po.docno)     = TRIM(pod.docno)
                INNER JOIN sc_trx.lpb_dtl lpb ON TRIM(lpb.uniqueid) = TRIM(pod.uniqueid)
                                             AND TRIM(lpb.docnopo)  = TRIM(pod.docno)
                LEFT JOIN (
                    SELECT TRIM(docnopo)  AS docnopo,
                           TRIM(uniqueid) AS uniqueid,
                           SUM(qty)       AS total_lpb
                    FROM sc_trx.lpb_dtl
                    WHERE COALESCE(TRIM(docnopo), '') <> ''
                      AND uniqueid IS NOT NULL
                      AND TRIM(uniqueid) <> ''
                    GROUP BY TRIM(docnopo), TRIM(uniqueid)
                ) agg ON agg.uniqueid = TRIM(pod.uniqueid)
                     AND agg.docnopo  = TRIM(pod.docno)
                $whereSql
            ";

            $sql      = "SELECT docno_po, jurnal, docdate, kdsupplier, nmsupplier, idbarang,
                                nmbarang, qty, qty_realisasi, unit, nilai, job, nama_job,
                                harga_po, ket_item_pp, tgl_kirim, status_outstanding
                        FROM ($unionSql) z
                        ORDER BY docdate DESC, docno_po, idbarang, src_order, jurnal";
            $bindData = array_merge($bind, $bind);

            $judulLaporan = 'LAPORAN PO HISTORY';
            $headers      = [
                'No. PO','Jurnal','Tanggal','Kode Supplier','Nama Supplier','Kode Barang',
                'Nama Barang','Qty','Qty Realisasi','Satuan','Nilai','Job','Nama Job',
                'Harga PO','Keterangan Item PP','Tgl Kirim','Status'
            ];
        }

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bindData);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bindData);
        if ($query === false) {
            log_message('error', 'Laporan PO query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $colCount = count($headers);
        $lastCol  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, $colCount, 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $rowData = array_values($r);
            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }
            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_PO_' . ucfirst($jenis) . '_' . date('Ymd_His') . '.xlsx';
        $writer   = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }





    /* =========================================================
   LAPORAN VOID PO
   ========================================================= */
    public function voidpo()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Void PO";
        $data['jenisLaporan'] = 'void_po';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_voidpo', $data);
    }

    /* =========================================================
    PREVIEW DATA VOID PO — AJAX pagination
    ========================================================= */
    public function previewLaporanVoidPO()
    {
        $jenis      = $this->request->getPost('jenisLaporan');   // 'void_po'
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdsupplier = $this->request->getPost('kdsupplier');
        $cabang     = $this->request->getPost('cabang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $offset = ($page - 1) * $perpage;

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "vp.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdsupplier)) {
            $where[] = "TRIM(vp.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupplier));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(vp.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        // WAJIB: status bukan C
        $where[] = "TRIM(vp.status) <> 'C'";

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        /* ====== DATA (tanpa LIMIT; dipakai hitung total & filter header) ====== */
        $sqlData = "
            SELECT
                TRIM(dtl.docno)                       AS docno,
                TO_CHAR(vp.docdate, 'DD/MM/YYYY')     AS docdate,
                TRIM(vp.cabang)                       AS cabang,
                TRIM(vp.kdsupplier)                   AS kdsupplier,
                TRIM(vp.nmsupplier)                   AS nmsupplier,
                TRIM(dtl.docnopo)                     AS docnopo,
                TRIM(dtl.idbarang)                    AS idbarang,
                TRIM(dtl.nmbarang)                    AS nmbarang,
                TRIM(dtl.unit)                        AS unit,
                dtl.qty                               AS qty,
                dtl.harga                             AS harga,
                dtl.nilai                             AS nilai,
                dtl.descriptionpo                     AS descriptionpo,
                dtl.descriptionpp                     AS descriptionpp,
                TRIM(dtl.capexno)                     AS capexno,
                vp.keterangan                         AS keterangan_vp,
                vp.currcode                           AS currcode
            FROM sc_trx.voidpo_dtl dtl
            INNER JOIN sc_trx.voidpo vp ON TRIM(vp.docno) = TRIM(dtl.docno)
            $whereSql
            ORDER BY vp.docdate DESC, dtl.docno, dtl.idurut
        ";

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;

        $sqlData  = $cfData['sql'];
        $bindData = $cfData['binds'];

        /* ====== COUNT ====== */
        $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* ====== DATA HALAMAN INI ====== */
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    /* =========================================================
    DOWNLOAD EXCEL — VOID PO
    ========================================================= */
    public function downloadLaporanVoidPO()
    {
        $jenis      = $this->request->getPost('jenisLaporan');
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdsupplier = $this->request->getPost('kdsupplier');
        $cabang     = $this->request->getPost('cabang');

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "vp.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdsupplier)) {
            $where[] = "TRIM(vp.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupplier));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(vp.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        // WAJIB: status bukan C
        $where[] = "TRIM(vp.status) <> 'C'";

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        /* ====== SQL ====== */
        $sql = "
            SELECT
                TRIM(dtl.docno)                       AS docno,
                TO_CHAR(vp.docdate, 'DD/MM/YYYY')     AS docdate,
                TRIM(vp.cabang)                       AS cabang,
                TRIM(vp.kdsupplier)                   AS kdsupplier,
                TRIM(vp.nmsupplier)                   AS nmsupplier,
                TRIM(dtl.docnopo)                     AS docnopo,
                TRIM(dtl.idbarang)                    AS idbarang,
                TRIM(dtl.nmbarang)                    AS nmbarang,
                TRIM(dtl.unit)                        AS unit,
                dtl.qty                               AS qty,
                dtl.harga                             AS harga,
                dtl.nilai                             AS nilai,
                dtl.descriptionpo                     AS descriptionpo,
                dtl.descriptionpp                     AS descriptionpp,
                TRIM(dtl.capexno)                     AS capexno,
                
                vp.keterangan                         AS keterangan_vp,
                vp.currcode                           AS currcode
            FROM sc_trx.voidpo_dtl dtl
            INNER JOIN sc_trx.voidpo vp ON TRIM(vp.docno) = TRIM(dtl.docno)
            $whereSql
            ORDER BY vp.docdate DESC, dtl.docno, dtl.idurut
        ";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Laporan VoidPO query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $judulLaporan = 'LAPORAN VOID PO';

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->mergeCells('A1:R1');   // 18 kolom (A..R)
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        /* --- Header: 18 kolom --- */
        $headers = [
            'No. VPO', 'Tanggal', 'Cabang',
            'Kode Supplier', 'Nama Supplier', 'No. PO',
            'ID Barang', 'Nama Barang', 'Satuan',
            'Qty', 'Harga', 'Jumlah',
            'Keterangan PO', 'Keterangan PP',
            'No. Capex', 'Keterangan', 'Currency'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'R'; // 18 kolom
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, count($headers), 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $rowData = [
                $r['docno'],
                $r['docdate'],
                $r['cabang'],
                $r['kdsupplier'],
                $r['nmsupplier'],
                $r['docnopo'],
                $r['idbarang'],
                $r['nmbarang'],
                $r['unit'],
                $r['qty'],
                $r['harga'],
                $r['nilai'],
                $r['descriptionpo'],
                $r['descriptionpp'],
                $r['capexno'],
                $r['keterangan_vp'],
                $r['currcode']
            ];  // 18 kolom ✅

            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        /* ====== AUTO-WIDTH ====== */
        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        /* ====== FORMAT ANGKA ====== */
        // Kolom J, K, L = Qty, Harga, Jumlah
        $firstDataRow = 4;
        $lastDataRow  = max(4, $rowNum - 1);
        foreach (['J','K','L'] as $col) {
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        /* ====== OUTPUT ====== */
        $namaFile = 'Laporan_VoidPO_' . date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }




    /* =========================================================
    LAPORAN LPB
    ========================================================= */
    public function lpb()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Pembelian (Penerimaan Barang / LPB)";
        $data['jenisLaporan'] = 'lpb';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_lpb', $data);
    }

    /* =========================================================
    HELPER — LAPORAN PEMBELIAN (PENERIMAAN BARANG / LPB)
    ---------------------------------------------------------
    Sumber utama : sc_trx.lpb_dtl + sc_trx.lpb
    Outer join   : PO (po_dtl), PP (pp_dtl / pp),
                   master barang (mbarang), principal, jenis produk,
                   supplier (mstsupplier / msupplier), dan jurnal hutang.
    Jurnal hutang (ERP) terbentuk saat LPB diterima :
      - sc_trx.jurnal_hd journal_type 'GRNREC', status POSTED
      - sc_trx.jurnal_dt account_role 'AP', sisi KREDIT, status POSTED
      - jurnal_dt.source_uniqueid -> transaction_dt.uniqueid
        -> transaction_dt.source_uniqueid = lpb_dtl.uniqueid
    Laporan hanya menampilkan LPB yang jurnal hutangnya POSTED.
    Jurnal dicocokkan per dokumen LPB (transaction_dt.docno) karena
    lpb_dtl.uniqueid dapat terpakai ulang di lebih dari satu dokumen LPB.
    Header laporan (46 kolom) :
      No. Jurnal, Tanggal, Tgl JT, Mata Uang, Kurs, Kode/Nama Supplier,
      Alamat, Kota, Kode Salesman, Salesman, Kode/Nama Barang, Satuan,
      Qty, Qty Bonus, Nilai Bonus, Nilai Bruto, Nilai Disc, Nilai Pajak,
      PPN/Non, No Capex, Kode/Nama Job, No. Faktur, Biaya 1, Biaya 2,
      Kode Principal, Principal, Keterangan LPB, NPWP, No.Batch/Spec,
      Expired Date, Kadar, Tgl Lulus (inputdate), Penanggung Jawab,
      No. PO, No. PP, Kode Jenis Produk, Jenis Produk, Keterangan Detail,
      Keterangan PP, Akun Hutang, Nama Akun Hutang, Tgl Jurnal, Nilai Hutang.
    Catatan : kolom Kode Salesman / Salesman / Kadar belum tersedia pada
    tabel LPB (tidak ada relasi pembelian -> salesman dan tidak ada kolom
    kadar), sehingga dikirim kosong agar struktur laporan tetap sesuai.
    PP (Permintaan Pembelian) di-resolve berurutan :
      1. sc_trx.pp.docno = po_dtl.docnopp (PO yang dibuat dari PP)
      2. sc_trx.pp.docno = po_dtl.docno   (PO legacy: nomor PP = nomor PO)
      3. bila PP tidak ada, No. PP memakai nomor PO (satu seri penomoran)
    Keterangan PP : pp.keterangan, fallback descriptionpp PO/LPB bila PP
    tidak tersedia, sehingga kolom tidak kosong.
    ========================================================= */
    private function lpbCteSql()
    {
        return "
            WITH jurnal_ap AS (
                SELECT TRIM(td.docno)                          AS docno,
                       TRIM(td.source_uniqueid)               AS uniqueidlpbdtl,
                       STRING_AGG(DISTINCT NULLIF(TRIM(jh.docno), ''), ', ') AS no_jurnal,
                       MIN(jh.trxdate)                        AS tgl_jurnal,
                       STRING_AGG(DISTINCT TRIM(jd.idcoa), ', ') AS idcoa_hutang,
                       STRING_AGG(DISTINCT TRIM(c.nmcoa), ', ')  AS nmcoa_hutang,
                       SUM(COALESCE(jd.kredit, 0))            AS nilai_hutang
                FROM sc_trx.jurnal_dt jd
                INNER JOIN sc_trx.jurnal_hd jh
                    ON jh.id = jd.jurnal_id
                INNER JOIN sc_trx.transaction_dt td
                    ON td.uniqueid = jd.source_uniqueid
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(jd.idcoa)
                WHERE TRIM(jh.status) = 'POSTED'
                  AND TRIM(jd.status) = 'POSTED'
                  AND TRIM(jh.journal_type) = 'GRNREC'
                  AND TRIM(jd.journal_type) = 'GRNREC'
                  AND TRIM(td.source_table) = 'sc_trx.lpb_dtl'
                  AND TRIM(jd.account_role) = 'AP'
                  AND COALESCE(jd.kredit, 0) > 0
                GROUP BY TRIM(td.docno), TRIM(td.source_uniqueid)
            ),
            supplier_alt AS (
                SELECT DISTINCT ON (TRIM(idsupplier))
                       TRIM(idsupplier) AS idsupplier,
                       addsupplier,
                       npwp
                FROM sc_mst.msupplier
                ORDER BY TRIM(idsupplier), id DESC
            )
        ";
    }


    private function lpbFromSql()
    {
        return "
            FROM sc_trx.lpb_dtl ld
            INNER JOIN sc_trx.lpb lh
                ON TRIM(lh.docno) = TRIM(ld.docno)
            LEFT JOIN sc_trx.po_dtl pod
                ON TRIM(pod.uniqueidpo) = TRIM(ld.uniqueidpo)
            LEFT JOIN sc_trx.pp pph
                ON TRIM(pph.docno) = COALESCE(NULLIF(TRIM(pod.docnopp), ''), NULLIF(TRIM(pod.docno), ''))
            LEFT JOIN sc_mst.branchjob b
                ON TRIM(b.idbranch) = TRIM(lh.cabang)
            LEFT JOIN sc_mst.mbarang mb
                ON TRIM(mb.idbarang) = TRIM(ld.idbarang)
            LEFT JOIN sc_mst.principal pr
                ON TRIM(pr.idprincipal) = COALESCE(NULLIF(TRIM(ld.idprincipal), ''), NULLIF(TRIM(mb.idprincipal), ''))
            LEFT JOIN sc_mst.jenisproduk jp
                ON TRIM(jp.idjenisproduk) = TRIM(mb.idjenisproduk)
            LEFT JOIN sc_mst.mstsupplier ms
                ON TRIM(ms.kdsupplier) = TRIM(lh.kdsupplier)
            LEFT JOIN supplier_alt msp
                ON msp.idsupplier = TRIM(lh.kdsupplier)
            LEFT JOIN jurnal_ap ja
                ON ja.uniqueidlpbdtl = TRIM(ld.uniqueid)
               AND ja.docno          = TRIM(ld.docno)
        ";
    }

    private function lpbSelectSql()
    {
        return "
            SELECT
                TRIM(COALESCE(ja.no_jurnal, ''))             AS no_jurnal,
                TO_CHAR(lh.docdate, 'DD/MM/YYYY')            AS tgl_lpb,
                TO_CHAR(lh.docdate + ROUND(COALESCE(lh.jthtempo, 0))::int, 'DD/MM/YYYY') AS tgl_jt,
                TRIM(COALESCE(NULLIF(TRIM(ld.currcode), ''), NULLIF(TRIM(lh.currcode), ''), '')) AS currcode,
                COALESCE(NULLIF(ld.kurs, 0), NULLIF(lh.kurs, 0), 1) AS kurs,
                TRIM(lh.kdsupplier)                          AS kdsupplier,
                TRIM(lh.nmsupplier)                          AS nmsupplier,
                TRIM(COALESCE(NULLIF(TRIM(lh.alamatsupplier), ''),
                              NULLIF(TRIM(ms.alamat), ''),
                              NULLIF(TRIM(msp.addsupplier), ''), '')) AS alamat,
                TRIM(COALESCE(ms.idkota, ''))                AS kota,
                ''::text                                     AS kdsalesman,
                ''::text                                     AS nmsalesman,
                TRIM(ld.idbarang)                            AS idbarang,
                TRIM(ld.nmbarang)                            AS nmbarang,
                TRIM(ld.unit)                                AS unit,
                COALESCE(ld.qty, 0)                          AS qty_lpb,
                COALESCE(ld.qtybonus, 0)                     AS qty_bonus,
                (COALESCE(ld.qtybonus, 0) * COALESCE(ld.harga, 0)) AS nilai_bonus,
                (COALESCE(ld.nilai, 0) + COALESCE(ld.totaldiscount, 0)) AS nilai_bruto,
                COALESCE(ld.totaldiscount, 0)                AS nilai_disc,
                COALESCE(ld.nilaipajak, 0)                   AS nilai_pajak,
                TRIM(COALESCE(NULLIF(TRIM(ld.idtax), ''), NULLIF(TRIM(lh.idtax), ''), '')) AS ppn_non,
                TRIM(COALESCE(ld.capexno, ''))               AS capexno,
                TRIM(lh.cabang)                              AS job,
                TRIM(COALESCE(b.nmbranch, ''))               AS nmjob,
                TRIM(COALESCE(lh.nofaktur, ''))              AS nofaktur,
                COALESCE(ld.biaya, 0)                        AS biaya1,
                COALESCE(ld.biaya2, 0)                       AS biaya2,
                TRIM(COALESCE(NULLIF(TRIM(ld.idprincipal), ''), NULLIF(TRIM(mb.idprincipal), ''), '')) AS idprincipal,
                TRIM(COALESCE(pr.nmprincipal, ''))           AS nmprincipal,
                TRIM(COALESCE(lh.keterangan, ''))            AS ket_lpb,
                TRIM(COALESCE(NULLIF(TRIM(ms.npwp), ''), NULLIF(TRIM(msp.npwp), ''), '')) AS npwp,
                TRIM(COALESCE(ld.batch, ''))                 AS batch,
                TO_CHAR(ld.etd, 'DD/MM/YYYY')                AS tgl_expired,
                ''::text                                     AS kadar,
                TO_CHAR(ld.inputdate, 'DD/MM/YYYY')          AS tgl_lulus,
                TRIM(COALESCE(lh.pemohon, ''))               AS penanggung_jawab,
                TRIM(COALESCE(NULLIF(TRIM(ld.docnopo), ''), NULLIF(TRIM(pod.docno), ''), '')) AS docnopo,
                TRIM(COALESCE(pph.docno, NULLIF(TRIM(pod.docnopp), ''), NULLIF(TRIM(pod.docno), ''))) AS docnopp,
                TRIM(COALESCE(mb.idjenisproduk, ''))         AS idjenisproduk,
                TRIM(COALESCE(jp.nmjenisproduk, ''))         AS nmjenisproduk,
                TRIM(COALESCE(NULLIF(TRIM(ld.descriptionpo), ''),
                              NULLIF(TRIM(pod.descriptionpo), ''),
                              NULLIF(TRIM(ld.descriptionpp), ''), '')) AS ket_lpbdtl,
                TRIM(COALESCE(NULLIF(TRIM(pph.keterangan), ''),
                              NULLIF(TRIM(pod.descriptionpp), ''),
                              NULLIF(TRIM(ld.descriptionpp), ''), '')) AS ket_pp,
                TRIM(COALESCE(ja.idcoa_hutang, ''))          AS idcoa_hutang,
                TRIM(COALESCE(ja.nmcoa_hutang, ''))          AS nmcoa_hutang,
                TO_CHAR(ja.tgl_jurnal, 'DD/MM/YYYY')         AS tgl_jurnal,
                COALESCE(ja.nilai_hutang, 0)                 AS nilai_hutang
        ";
    }

    private function lpbWhereSql(&$bind)
    {
        $tglrange     = $this->request->getPost('tglrange');
        $docno        = $this->request->getPost('docno');
        $kdsupplier   = $this->request->getPost('kdsupplier');
        $cabang       = $this->request->getPost('cabang');

        /* LPB yang dibatalkan tidak pernah masuk laporan */
        $where = ["COALESCE(TRIM(lh.status), '') <> 'C'"];

        /* Laporan pembelian hanya menampilkan jurnal hutang yang sudah POSTED */
        $where[] = "ja.uniqueidlpbdtl IS NOT NULL";

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "lh.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $like    = '%' . trim(strtoupper($docno)) . '%';
            $where[] = "(TRIM(lh.docno) LIKE ?
                         OR TRIM(COALESCE(ld.docnopo, '')) LIKE ?
                         OR TRIM(COALESCE(pod.docnopp, '')) LIKE ?
                         OR TRIM(COALESCE(pph.docno, '')) LIKE ?)";
            $bind[]  = $like;
            $bind[]  = $like;
            $bind[]  = $like;
            $bind[]  = $like;
        }
        if (!empty($kdsupplier)) {
            $where[] = "TRIM(lh.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupplier));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(lh.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        return ' WHERE ' . implode(' AND ', $where);
    }

    /* =========================================================
    PREVIEW DATA LPB — AJAX pagination
    ========================================================= */
    public function previewLaporanLPB()
    {
        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $offset = ($page - 1) * $perpage;

        /* ====== FILTER ====== */
        $bind     = [];
        $whereSql = $this->lpbWhereSql($bind);

        /* ====== DATA (tanpa LIMIT; dipakai hitung total & filter header) ====== */
        $sqlData = $this->lpbCteSql()
                 . $this->lpbSelectSql()
                 . $this->lpbFromSql()
                 . $whereSql
                 . " ORDER BY lh.docdate DESC, TRIM(lh.docno), ld.idurut";

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;

        $sqlData  = $cfData['sql'];
        $bindData = $cfData['binds'];

        /* ====== COUNT ====== */
        $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* ====== DATA HALAMAN INI ====== */
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }


    /* =========================================================
    DOWNLOAD EXCEL — LPB
    ========================================================= */
    public function downloadLaporanLPB()
    {
        /* ====== FILTER ====== */
        $bind     = [];
        $whereSql = $this->lpbWhereSql($bind);

        /* ====== SQL (sumber utama LPB) ====== */
        $sql = $this->lpbCteSql()
             . $this->lpbSelectSql()
             . $this->lpbFromSql()
             . $whereSql
             . " ORDER BY lh.docdate DESC, TRIM(lh.docno), ld.idurut";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Laporan LPB query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $judulLaporan = 'LAPORAN PEMBELIAN (PENERIMAAN BARANG / LPB)';

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        /* --- Header: 46 kolom (LPB + master supplier/barang + jurnal hutang) --- */
        $headers = [
            'No. Jurnal', 'Tanggal', 'Tgl JT',
            'Mata Uang', 'Kurs',
            'Kode Supplier', 'Nama Supplier', 'Alamat', 'Kota',
            'Kode Salesman', 'Salesman',
            'Kode Barang', 'Nama Barang', 'Satuan',
            'Qty', 'Qty Bonus', 'Nilai Bonus', 'Nilai Bruto', 'Nilai Disc', 'Nilai Pajak',
            'PPN/Non', 'No Capex', 'Kode Job', 'Nama Job', 'No. Faktur',
            'Biaya 1', 'Biaya 2',
            'Kode Principal', 'Principal',
            'Keterangan LPB', 'NPWP', 'No.Batch/Spec', 'Expired Date', 'Kadar',
            'Tgl Lulus', 'Penanggung Jawab',
            'No. PO', 'No. PP',
            'Kode Jenis Produk', 'Jenis Produk',
            'Keterangan Detail', 'Keterangan PP',
            'Akun Hutang', 'Nama Akun Hutang', 'Tgl Jurnal', 'Nilai Hutang'
        ];  // 46 kolom ✅
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->mergeCells("A1:{$lastCol}1");

        /* kolom angka */
        $numericHeaders = [
            'Kurs', 'Qty', 'Qty Bonus', 'Nilai Bonus', 'Nilai Bruto',
            'Nilai Disc', 'Nilai Pajak', 'Biaya 1', 'Biaya 2', 'Nilai Hutang'
        ];
        $numericCols    = [];
        foreach ($headers as $i => $h) {
            if (in_array($h, $numericHeaders, true)) {
                $numericCols[] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            }
        }

        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');


        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, count($headers), 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $rowData = [
                $r['no_jurnal'], $r['tgl_lpb'], $r['tgl_jt'],
                $r['currcode'], $r['kurs'],
                $r['kdsupplier'], $r['nmsupplier'], $r['alamat'], $r['kota'],
                $r['kdsalesman'], $r['nmsalesman'],
                $r['idbarang'], $r['nmbarang'], $r['unit'],
                $r['qty_lpb'], $r['qty_bonus'], $r['nilai_bonus'], $r['nilai_bruto'],
                $r['nilai_disc'], $r['nilai_pajak'],
                $r['ppn_non'], $r['capexno'], $r['job'], $r['nmjob'], $r['nofaktur'],
                $r['biaya1'], $r['biaya2'],
                $r['idprincipal'], $r['nmprincipal'],
                $r['ket_lpb'], $r['npwp'], $r['batch'], $r['tgl_expired'], $r['kadar'],
                $r['tgl_lulus'], $r['penanggung_jawab'],
                $r['docnopo'], $r['docnopp'],
                $r['idjenisproduk'], $r['nmjenisproduk'],
                $r['ket_lpbdtl'], $r['ket_pp'],
                $r['idcoa_hutang'], $r['nmcoa_hutang'], $r['tgl_jurnal'], $r['nilai_hutang']
            ];  // 46 kolom ✅ — MATCH dengan header

            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        /* ====== AUTO-WIDTH ====== */
        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        /* ====== FORMAT ANGKA ====== */
        $firstDataRow = 4;
        $lastDataRow  = max(4, $rowNum - 1);
        foreach ($numericCols as $col) {
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        /* ====== OUTPUT ====== */
        $namaFile = 'Laporan_Pembelian_' . date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }



    /* =========================================================
    LAPORAN PO HARIAN
    ========================================================= */
    public function poharian()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan PO Harian";
        $data['jenisLaporan'] = 'poharian';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_poharian', $data);
    }

    private function buildQueryPOHarian()
    {
        $sql = "SELECT
                    TO_CHAR(p.docdate, 'DD/MM/YYYY')     AS docdate,
                    TRIM(d.docno)                        AS docno,
                    TRIM(d.nmbarang)                     AS nmbarang,
                    TRIM(p.nmsupplier)                   AS nmsupplier,
                    d.qty                                AS qty,
                    TRIM(d.unit)                         AS unit,
                    d.harga                              AS harga,
                    TRIM(d.currcode)                     AS currcode,
                    d.kurs                               AS kurs,
                    TRIM(d.descriptionpo)                AS keterangan,
                    TO_CHAR(p.senddate, 'DD/MM/YYYY')    AS senddate
                FROM sc_trx.po_dtl d
                INNER JOIN sc_trx.po p ON TRIM(p.docno) = TRIM(d.docno)";
        return $sql;
    }

    public function previewLaporanPOHarian()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdsupplier = $this->request->getPost('kdsupplier');
        $cabang     = $this->request->getPost('cabang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "p.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(d.docno) ILIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdsupplier)) {
            $where[] = "TRIM(p.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupplier));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(p.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        $whereSql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';

        $sqlBase = $this->buildQueryPOHarian() . $whereSql
                 . " ORDER BY p.docdate ASC, d.docno, d.idurut";

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlBase, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;
        $sqlBase = $cfData['sql'];
        $bind    = $cfData['binds'];

        $offset  = ($page - 1) * $perpage;

        $totalRow = $this->db->query(
            "SELECT COUNT(*) AS total FROM (" . $sqlBase . ") x", $bind
        )->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $rows = $this->db->query(
            $sqlBase . " LIMIT ? OFFSET ?",
            array_merge($bind, [$perpage, $offset])
        )->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPOHarian()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdsupplier = $this->request->getPost('kdsupplier');
        $cabang     = $this->request->getPost('cabang');

        $where = []; $bind = [];
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "p.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(d.docno) ILIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdsupplier)) {
            $where[] = "TRIM(p.kdsupplier) = ?";
            $bind[]  = trim(strtoupper($kdsupplier));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(p.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }
        $whereSql = count($where) ? ' WHERE ' . implode(' AND ', $where) : '';

        $sql = $this->buildQueryPOHarian() . $whereSql . " ORDER BY p.docdate ASC, d.docno, d.idurut";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'PO Harian query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN PO HARIAN');
        $sheet->mergeCells('A1:K1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $headers = [
            'Tanggal', 'No.PO', 'Nama Barang', 'Nama Supplier',
            'Qty', 'Satuan', 'Harga', 'Mata Uang', 'Kurs',
            'Keterangan', 'Tgl Kirim'
        ];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:K3')->getFont()->setBold(true);
        $sheet->getStyle('A3:K3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4; $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['docdate'], $r['docno'], $r['nmbarang'], $r['nmsupplier'],
                $r['qty'], $r['unit'], $r['harga'], $r['currcode'], $r['kurs'],
                $r['keterangan'], $r['senddate']
            ], null, 'A' . $rowNum);
            $rowNum++; $rowCount++;
        }
        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data.');
            $sheet->mergeCells('A4:K4');
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }
        // Format angka: E=Qty, G=Harga, I=Kurs
        $firstData = 4; $lastData = max(4, $rowNum - 1);
        foreach (['E','G','I'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->freezePane('A4');

        $namaFile = 'Laporan_POHarian_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }



    /* =========================================================
    LAPORAN SALES ORDER
    ========================================================= */
    public function salesorder()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Balance Order Sales Order";
        $data['jenisLaporan'] = 'salesorder';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_salesorder', $data);
    }

    /* =========================================================
    PREVIEW DATA SALES ORDER — AJAX pagination
    ========================================================= */
    public function previewLaporanSalesOrder()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdcustomer = $this->request->getPost('kdcustomer');
        $cabang     = $this->request->getPost('cabang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $offset = ($page - 1) * $perpage;

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "so.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdcustomer)) {
            $where[] = "TRIM(so.kdcustomer) = ?";
            $bind[]  = trim(strtoupper($kdcustomer));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(so.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        /* ====== DATA (tanpa LIMIT; dipakai hitung total & filter header) ====== */
        $sqlData = "
            SELECT
                TRIM(dtl.docno)                         AS docno,
                TO_CHAR(so.docdate, 'DD/MM/YYYY')       AS docdate,

                TRIM(c.nmcustomer)                      AS nmcustomer,
                TRIM(so.customerdestination)            AS customerdestination,
                TRIM(so.trader)                         AS trader,
                TRIM(so.enduser)                        AS enduser,
                TRIM(so.pocust)                         AS pocust,
                TRIM(so.ordernumber)                    AS ordernumber,

                TRIM(dtl.idbarang)                      AS idbarang,
                TRIM(dtl.nmbarang)                      AS nmbarang,
                TRIM(dtl.grade)                         AS grade,
                TRIM(dtl.sizes)                         AS sizes,
                dtl.cutlhmm                             AS cutlhmm,
                TRIM(dtl.unit)                          AS unit,

                dtl.qty                                 AS qty_so,
                COALESCE(doq.qty_do, 0)                 AS qty_do,
                COALESCE(pjq.qty_pjo, 0)                AS qty_pjo,
                (COALESCE(doq.qty_do, 0) + COALESCE(pjq.qty_pjo, 0))           AS qty_realisasi,
                (dtl.qty - (COALESCE(doq.qty_do, 0) + COALESCE(pjq.qty_pjo, 0))) AS balance,

                dtl.harga                               AS harga,
                dtl.nilai                               AS nilai,

                TRIM(b.idbranch)                        AS job,
                TRIM(b.nmbranch)                        AS namajob
            FROM sc_trx.salesorder_dtl dtl
            INNER JOIN sc_trx.salesorder so ON TRIM(so.docno) = TRIM(dtl.docno)
            LEFT JOIN sc_mst.customer c     ON TRIM(c.kdcustomer) = TRIM(so.kdcustomer)
            LEFT JOIN sc_mst.branchjob b    ON TRIM(b.idbranch) = TRIM(so.cabang)
            LEFT JOIN (
                SELECT TRIM(d.docnoso) AS docnoso, TRIM(d.idbarang) AS idbarang, SUM(d.qty) AS qty_do
                FROM sc_trx.deliveryorder_dtl d
                LEFT JOIN sc_trx.deliveryorder dh ON TRIM(dh.docno) = TRIM(d.docno)
                WHERE COALESCE(BTRIM(d.docnoso), '') <> ''
                  AND COALESCE(TRIM(dh.status), '') <> 'C'
                GROUP BY TRIM(d.docnoso), TRIM(d.idbarang)
            ) doq ON doq.docnoso = TRIM(dtl.docno) AND doq.idbarang = TRIM(dtl.idbarang)
            LEFT JOIN (
                SELECT TRIM(p.docnoso) AS docnoso, TRIM(p.idbarang) AS idbarang, SUM(p.qty) AS qty_pjo
                FROM sc_trx.penjualan_dtl p
                LEFT JOIN sc_trx.penjualan ph ON TRIM(ph.docno) = TRIM(p.docno)
                WHERE COALESCE(BTRIM(p.docnoso), '') <> ''
                  AND COALESCE(TRIM(ph.status), '') <> 'C'
                GROUP BY TRIM(p.docnoso), TRIM(p.idbarang)
            ) pjq ON pjq.docnoso = TRIM(dtl.docno) AND pjq.idbarang = TRIM(dtl.idbarang)
            $whereSql
            ORDER BY so.docdate DESC, dtl.docno, dtl.idurut
        ";

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;

        $sqlData  = $cfData['sql'];
        $bindData = $cfData['binds'];

        /* ====== COUNT ====== */
        $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* ====== DATA HALAMAN INI ====== */
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    /* =========================================================
    DOWNLOAD EXCEL — SALES ORDER
    ========================================================= */
    public function downloadLaporanSalesOrder()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdcustomer = $this->request->getPost('kdcustomer');
        $cabang     = $this->request->getPost('cabang');

        /* ====== BUILD WHERE ====== */
        $where = []; $bind = [];

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "so.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdcustomer)) {
            $where[] = "TRIM(so.kdcustomer) = ?";
            $bind[]  = trim(strtoupper($kdcustomer));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(so.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

        /* ====== SQL ====== */
        $sql = "
            SELECT
                TRIM(dtl.docno)                         AS docno,
                TO_CHAR(so.docdate, 'DD/MM/YYYY')       AS docdate,

                TRIM(c.nmcustomer)                      AS nmcustomer,
                TRIM(so.customerdestination)            AS customerdestination,
                TRIM(so.trader)                         AS trader,
                TRIM(so.enduser)                        AS enduser,
                TRIM(so.pocust)                         AS pocust,
                TRIM(so.ordernumber)                    AS ordernumber,

                TRIM(dtl.idbarang)                      AS idbarang,
                TRIM(dtl.nmbarang)                      AS nmbarang,
                TRIM(dtl.grade)                         AS grade,
                TRIM(dtl.sizes)                         AS sizes,
                dtl.cutlhmm                             AS cutlhmm,
                TRIM(dtl.unit)                          AS unit,

                dtl.qty                                 AS qty_so,
                COALESCE(doq.qty_do, 0)                 AS qty_do,
                COALESCE(pjq.qty_pjo, 0)                AS qty_pjo,
                (COALESCE(doq.qty_do, 0) + COALESCE(pjq.qty_pjo, 0))           AS qty_realisasi,
                (dtl.qty - (COALESCE(doq.qty_do, 0) + COALESCE(pjq.qty_pjo, 0))) AS balance,

                dtl.harga                               AS harga,
                dtl.nilai                               AS nilai,

                TRIM(b.idbranch)                        AS job,
                TRIM(b.nmbranch)                        AS namajob
            FROM sc_trx.salesorder_dtl dtl
            INNER JOIN sc_trx.salesorder so ON TRIM(so.docno) = TRIM(dtl.docno)
            LEFT JOIN sc_mst.customer c     ON TRIM(c.kdcustomer) = TRIM(so.kdcustomer)
            LEFT JOIN sc_mst.branchjob b    ON TRIM(b.idbranch) = TRIM(so.cabang)
            LEFT JOIN (
                SELECT TRIM(d.docnoso) AS docnoso, TRIM(d.idbarang) AS idbarang, SUM(d.qty) AS qty_do
                FROM sc_trx.deliveryorder_dtl d
                LEFT JOIN sc_trx.deliveryorder dh ON TRIM(dh.docno) = TRIM(d.docno)
                WHERE COALESCE(BTRIM(d.docnoso), '') <> ''
                  AND COALESCE(TRIM(dh.status), '') <> 'C'
                GROUP BY TRIM(d.docnoso), TRIM(d.idbarang)
            ) doq ON doq.docnoso = TRIM(dtl.docno) AND doq.idbarang = TRIM(dtl.idbarang)
            LEFT JOIN (
                SELECT TRIM(p.docnoso) AS docnoso, TRIM(p.idbarang) AS idbarang, SUM(p.qty) AS qty_pjo
                FROM sc_trx.penjualan_dtl p
                LEFT JOIN sc_trx.penjualan ph ON TRIM(ph.docno) = TRIM(p.docno)
                WHERE COALESCE(BTRIM(p.docnoso), '') <> ''
                  AND COALESCE(TRIM(ph.status), '') <> 'C'
                GROUP BY TRIM(p.docnoso), TRIM(p.idbarang)
            ) pjq ON pjq.docnoso = TRIM(dtl.docno) AND pjq.idbarang = TRIM(dtl.idbarang)
            $whereSql
            ORDER BY so.docdate DESC, dtl.docno, dtl.idurut
        ";

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Laporan SO query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $judulLaporan = 'LAPORAN BALANCE ORDER SALES ORDER';

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->mergeCells('A1:V1');   // 22 kolom (A..V)
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        /* --- Header: 22 kolom --- */
        $headers = [
            'No. SO', 'Tanggal', 'Customer/Destination', 'Trader', 'End User',
            'PO No.', 'Order Number', 'Kode Barang', 'Nama Barang',
            'Grade', 'Size', 'Cut Length (MM)', 'Satuan',
            'Qty SO', 'Qty DO', 'Qty Penjualan', 'Qty Realisasi', 'Balance',
            'Harga', 'Nilai', 'Job', 'Nama Job'
        ]; // 22 kolom ✅
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'V';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, count($headers), 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $custDest = trim((string) $r['nmcustomer']);
            $destName = trim((string) $r['customerdestination']);

            if ($destName !== '' && strtoupper($destName) !== strtoupper($custDest)) {
                $custDest .= ' / ' . $destName;
            }

            $rowData = [
                $r['docno'], $r['docdate'], $custDest, $r['trader'], $r['enduser'],
                $r['pocust'], $r['ordernumber'], $r['idbarang'], $r['nmbarang'],
                $r['grade'], $r['sizes'], $r['cutlhmm'], $r['unit'],
                $r['qty_so'], $r['qty_do'], $r['qty_pjo'], $r['qty_realisasi'], $r['balance'],
                $r['harga'], $r['nilai'], $r['job'], $r['namajob']
            ];

            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        /* ====== AUTO-WIDTH ====== */
        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        /* ====== FORMAT ANGKA ====== */
        // Kolom L (Cut Length), N-R (Qty SO/DO/Penjualan/Realisasi/Balance), S (Harga), T (Nilai)
        $firstDataRow = 4;
        $lastDataRow  = max(4, $rowNum - 1);
        foreach (['L','N','O','P','Q','R','S','T'] as $col) {
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        /* ====== OUTPUT ====== */
        $namaFile = 'Laporan_BalanceOrderSO_' . date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }


    /* =========================================================
    LAPORAN PENJUALAN
    ========================================================= */
    public function penjualan()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Penjualan";
        $data['jenisLaporan'] = 'penjualan';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_penjualan', $data);
    }
    /* =========================================================
    FILTER LAPORAN PENJUALAN (dipakai preview & excel)
    ---------------------------------------------------------
    Sumber baris = PENJUALAN (PJO) yang benar-benar terinput di
    menu sales/postsales/penjualan beserta detailnya, lalu
    direlasikan ke Sales Order, Delivery Order dan Penerimaan
    Kas/Bank sesuai alur ERP:
        Sales Order -> DO -> Penjualan -> Penerimaan KB
    Status E (REVISION/EDITING) bukan penjualan final, sehingga
    tidak ditampilkan agar nilai penjualan tidak dobel.
    ========================================================= */
    private function penjualanFilter()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $docno      = $this->request->getPost('docno');
        $kdcustomer = $this->request->getPost('kdcustomer');
        $cabang     = $this->request->getPost('cabang');

        $where = []; $bind = [];

        /* Hanya penjualan final (F) / final cetak (P) yang sudah terinput */
        $where[] = "UPPER(TRIM(COALESCE(pj.status, ''))) IN ('F', 'P')";

        /* Baris detail yang sudah dibatalkan tidak ikut dihitung */
        $where[] = "UPPER(TRIM(COALESCE(dtl.status, ''))) <> 'C'";

        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $where[] = "pj.docdate BETWEEN ? AND ?";
                $bind[]  = date('Y-m-d', strtotime($parts[0]));
                $bind[]  = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (!empty($docno)) {
            $where[] = "TRIM(dtl.docno) LIKE ?";
            $bind[]  = '%' . trim(strtoupper($docno)) . '%';
        }
        if (!empty($kdcustomer)) {
            $where[] = "TRIM(pj.kdcustomer) = ?";
            $bind[]  = trim(strtoupper($kdcustomer));
        }
        if (!empty($cabang)) {
            $where[] = "TRIM(pj.cabang) = ?";
            $bind[]  = trim(strtoupper($cabang));
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);

        return [$whereSql, $bind];
    }

    private function buildQueryPenjualan($whereSql)
    {
        $sql = "
            SELECT
                TRIM(dtl.docno)                       AS docno,
                TO_CHAR(pj.docdate, 'DD/MM/YYYY')     AS docdate,

                /* Relasi Sales Order */
                TRIM(COALESCE(pj.docnoso, ''))        AS docnoso,
                TO_CHAR(so.docdate, 'DD/MM/YYYY')     AS docdate_so,

                /* Relasi Delivery Order */
                TRIM(COALESCE(pj.docnodo, ''))        AS docnodo,
                TO_CHAR(doh.docdate, 'DD/MM/YYYY')    AS docdate_do,

                /* Relasi Penerimaan Kas/Bank (AR receipt) */
                COALESCE(rk.docno_penerimaan, '')     AS docno_penerimaan,
                COALESCE(rk.tgl_penerimaan, '')       AS tgl_penerimaan,
                COALESCE(rk.nilai_penerimaan, 0)      AS nilai_penerimaan,

                COALESCE(TRIM(st.uraian), '')         AS status,

                TO_CHAR(pj.docdate + COALESCE(pj.jthtempo,0)::int, 'DD/MM/YYYY') AS tgljt,
                TRIM(pj.currcode)                     AS currcode,
                pj.kurs                               AS kurs,

                TRIM(pj.kdcustomer)                   AS kdcustomer,
                TRIM(c.nmcustomer)                    AS nmcustomer,
                TRIM(c.alamat_kantor)                 AS alamatcustomer,
                TRIM(kot.namakotakab)                 AS nmkota,

                TRIM(pj.kdsalesman)                   AS kdsalesman,
                TRIM(s.nmsalesman)                    AS nmsalesman,

                TRIM(dtl.idbarang)                    AS idbarang,
                TRIM(dtl.nmbarang)                    AS nmbarang,
                dtl.qty                               AS qty,
                TRIM(dtl.unit)                        AS unit,
                dtl.harga                             AS harga,
                COALESCE(dtl.multidisc, 0)            AS nilaidisc,
                (dtl.qty * dtl.harga)                 AS nilaibruto,
                COALESCE(dtl.nilaipajak, 0)           AS nilaipajak,
                COALESCE(dtl.nilai, (dtl.qty * dtl.harga) - COALESCE(dtl.multidisc,0)) AS nilai,

                TRIM(pj.cabang)                       AS job,
                TRIM(b.nmbranch)                      AS namajob,

                TRIM(c.npwp)                          AS npwp,
                TRIM(mk.nmmarket)                     AS market,
                TRIM(prov.namaprov)                   AS region,
                TRIM(dtl.idgudang)                    AS idgudang,
                TRIM(loc.nmlocation)                  AS nmgudang,
                TRIM(dtl.idspec)                      AS idspec,
                TRIM(dtl.description)                 AS keteranganbarang,
                TRIM(dtl.bomdesc)                     AS specbarang,

                TRIM(dtl.idprincipal)                 AS idprincipal,
                TRIM(pr.nmprincipal)                  AS nmprincipal,
                TRIM(gb.nmgolonganbarang)             AS golongan,
                TRIM(jp.nmjenisproduk)                AS jenisproduk,
                TRIM(kb.nmkelompokbarang)             AS kelompokbarang,

                TRIM(kel.namakeldesa)                 AS desa,
                TRIM(kec.namakec)                     AS kecamatan,
                TRIM(prov.namaprov)                   AS wilayah,
                TRIM(pj.keterangan)                   AS keteranganpenjualan
            FROM sc_trx.penjualan_dtl dtl
            INNER JOIN sc_trx.penjualan pj ON TRIM(pj.docno) = TRIM(dtl.docno)
            LEFT JOIN sc_trx.salesorder so ON TRIM(so.docno) = TRIM(pj.docnoso)
            LEFT JOIN sc_trx.deliveryorder doh ON TRIM(doh.docno) = TRIM(pj.docnodo)
            LEFT JOIN sc_mst.customer c    ON TRIM(c.kdcustomer) = TRIM(pj.kdcustomer)
            LEFT JOIN sc_mst.salesman s    ON TRIM(s.kdsalesman) = TRIM(pj.kdsalesman)
            LEFT JOIN sc_mst.branchjob b   ON TRIM(b.idbranch) = TRIM(pj.cabang)
            LEFT JOIN sc_mst.provinsi prov ON TRIM(prov.kodeprov) = TRIM(c.provinsi_kantor)
            LEFT JOIN sc_mst.kotakab kot   ON TRIM(kot.kodekotakab) = TRIM(c.kota_kantor)
            LEFT JOIN sc_mst.kec kec       ON TRIM(kec.kodekec) = TRIM(c.kec_kantor)
            LEFT JOIN sc_mst.keldesa kel   ON TRIM(kel.kodekeldesa) = TRIM(c.kel_kantor)
            LEFT JOIN sc_mst.market mk     ON TRIM(mk.idmarket) = TRIM(c.idmarket)
            LEFT JOIN sc_mst.principal pr  ON TRIM(pr.idprincipal) = TRIM(dtl.idprincipal)
            LEFT JOIN sc_mst.mbarang mb    ON TRIM(mb.idbarang) = TRIM(dtl.idbarang)
            LEFT JOIN sc_mst.golonganbarang gb ON TRIM(gb.idgolonganbarang) = TRIM(mb.idgolonganbarang)
            LEFT JOIN sc_mst.jenisproduk jp    ON TRIM(jp.idjenisproduk) = TRIM(mb.idjenisproduk)
            LEFT JOIN sc_mst.kelompokbarang kb ON TRIM(kb.idkelompokbarang) = TRIM(mb.idkelompokbarang)
            LEFT JOIN sc_mst.mlocation loc ON TRIM(loc.idlocation) = TRIM(dtl.idgudang)
            LEFT JOIN sc_mst.trxtype st    ON TRIM(st.kdtrx) = TRIM(pj.status) AND TRIM(st.jenistrx) = 'I.S.B.1'
            LEFT JOIN (
                SELECT UPPER(TRIM(d.nobukti)) AS nobukti,
                       STRING_AGG(DISTINCT TRIM(d.docno), ', ' ORDER BY TRIM(d.docno)) AS docno_penerimaan,
                       TO_CHAR(MAX(CASE
                           WHEN TRIM(COALESCE(h.docdate,'')) ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                           THEN TO_DATE(TRIM(h.docdate), 'DD-MM-YYYY')
                       END), 'DD/MM/YYYY') AS tgl_penerimaan,
                       SUM(COALESCE(d.nilai, 0)) AS nilai_penerimaan
                FROM sc_trx.penerimaankb_dtl d
                INNER JOIN sc_trx.penerimaankb h ON TRIM(h.docno) = TRIM(d.docno)
                WHERE COALESCE(TRIM(d.nobukti), '') <> ''
                  AND UPPER(TRIM(COALESCE(d.dk, ''))) IN ('KREDIT', 'K')
                  AND UPPER(TRIM(COALESCE(d.status, ''))) <> 'C'
                  AND UPPER(TRIM(COALESCE(h.status, ''))) <> 'C'
                GROUP BY UPPER(TRIM(d.nobukti))
            ) rk ON rk.nobukti = UPPER(TRIM(pj.docno))
            $whereSql
            ORDER BY pj.docdate DESC, dtl.docno, dtl.idurut
        ";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }





    /* =========================================================
    PREVIEW DATA PENJUALAN — AJAX pagination
    ========================================================= */
    public function previewLaporanPenjualan()
    {
        /* ====== BUILD WHERE (hanya penjualan final yang terinput) ====== */
        [$whereSql, $bind] = $this->penjualanFilter();

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $offset = ($page - 1) * $perpage;

        /* ====== DATA (tanpa LIMIT; dipakai hitung total & filter header) ====== */
        $sqlData = $this->buildQueryPenjualan($whereSql);

        // Filter header (Excel-style) dari tabel preview
        $cfData = $this->headerColFilterApplyTo($sqlData, $bind, $cfResp);
        if ($cfResp !== null) return $cfResp;

        $sqlData  = $cfData['sql'];
        $bindData = $cfData['binds'];

        /* ====== COUNT ====== */
        $totalRow  = $this->db->query("SELECT COUNT(*) AS total FROM (" . $sqlData . ") x", $bindData)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        /* ====== DATA HALAMAN INI ====== */
        $bindData[] = $perpage;
        $bindData[] = $offset;

        $rows = $this->db->query($sqlData . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }


    /* =========================================================
    DOWNLOAD EXCEL — PENJUALAN
    ========================================================= */
    public function downloadLaporanPenjualan()
    {
        [$whereSql, $bind] = $this->penjualanFilter();

        /* ====== SQL ====== */
        $sql = $this->buildQueryPenjualan($whereSql);

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        /* ====== SETUP ====== */
        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Laporan Penjualan query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        /* ====== EXCEL ====== */
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $judulLaporan = 'LAPORAN PENJUALAN';

        $sheet->setCellValue('A1', $judulLaporan);
        $sheet->mergeCells('A1:AU1');   // 47 kolom (A..AU)
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        /* --- Header: 47 kolom (SO -> DO -> Penjualan -> Penerimaan KB) --- */
        $headers = [
            'No Invoice', 'Tanggal',
            'No. SO', 'Tgl SO', 'No. DO', 'Tgl DO',
            'No. Penerimaan', 'Tgl Penerimaan', 'Nilai Penerimaan', 'Status',
            'Tgl JT', 'Mata Uang', 'Kurs',
            'Kode Customer', 'Nama Customer', 'Alamat Customer', 'Kota Customer',
            'Kode Salesman', 'Nama Salesman',
            'Kode Barang', 'Nama Barang', 'Qty', 'Satuan',
            'Harga', 'Disc', 'Nilai Bruto', 'Nilai Pajak', 'Nilai Neto',
            'Kode Job', 'Nama Job', 'NPWP',
            'Market', 'Region',
            'Kode Gudang', 'Nama Gudang', 'No.Batch/Spec',
            'Keterangan Barang', 'Spec Barang',
            'Kode Principal', 'Nama Principal',
            'Golongan', 'Jenis Produk', 'Kelompok Barang',
            'Desa', 'Kecamatan', 'Wilayah', 'Keterangan Penjualan'
        ]; // 47 kolom ✅
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'AU';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum      = 4;
        $rowCount    = 0;
        $sampleWidth = array_fill(0, count($headers), 0);
        $sampleMax   = 100;
        $sampleCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $rowData = [
                $r['docno'], $r['docdate'],
                $r['docnoso'], $r['docdate_so'], $r['docnodo'], $r['docdate_do'],
                $r['docno_penerimaan'], $r['tgl_penerimaan'], $r['nilai_penerimaan'], $r['status'],
                $r['tgljt'], $r['currcode'], $r['kurs'],
                $r['kdcustomer'], $r['nmcustomer'], $r['alamatcustomer'], $r['nmkota'],
                $r['kdsalesman'], $r['nmsalesman'],
                $r['idbarang'], $r['nmbarang'], $r['qty'], $r['unit'],
                $r['harga'], $r['nilaidisc'], $r['nilaibruto'], $r['nilaipajak'], $r['nilai'],
                $r['job'], $r['namajob'], $r['npwp'],
                $r['market'], $r['region'],
                $r['idgudang'], $r['nmgudang'], $r['idspec'],
                $r['keteranganbarang'], $r['specbarang'],
                $r['idprincipal'], $r['nmprincipal'],
                $r['golongan'], $r['jenisproduk'], $r['kelompokbarang'],
                $r['desa'], $r['kecamatan'], $r['wilayah'], $r['keteranganpenjualan']
            ]; // 47 kolom ✅

            $sheet->fromArray($rowData, null, 'A' . $rowNum);

            if ($sampleCount < $sampleMax) {
                foreach ($rowData as $i => $val) {
                    $len = mb_strlen((string)$val);
                    if ($len > $sampleWidth[$i]) $sampleWidth[$i] = $len;
                }
                $sampleCount++;
            }

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        /* ====== AUTO-WIDTH ====== */
        $colLetter = 'A';
        foreach ($headers as $i => $h) {
            $width = max(mb_strlen($h), $sampleWidth[$i]) + 2;
            if ($width > 40) $width = 40;
            if ($width < 8)  $width = 8;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
            $colLetter++;
        }

        /* ====== FORMAT ANGKA ====== */
        // I=Nilai Penerimaan, M=Kurs, V=Qty, X=Harga, Y=Disc, Z=Bruto, AA=Pajak, AB=Neto
        $firstDataRow = 4;
        $lastDataRow  = max(4, $rowNum - 1);
        foreach (['I','M','V','X','Y','Z','AA','AB'] as $col) {
            $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        /* ====== OUTPUT ====== */
        $namaFile = 'Laporan_Penjualan_' . date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }







    /* =========================================================
    LAPORAN ANALISA MUTASI STOCK
    ========================================================= */
    public function analisamutasi()
    {
        $data = $this->commonData();
        $data['title']        = "Analisa Mutasi Stock";
        $data['jenisLaporan'] = 'analisamutasi';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_analisamutasi', $data);
    }

    private function buildQueryAnalisaMutasi($filterSql = '')
    {
        /* ============================================================
           ANALISA MUTASI STOCK (RENEWAL)
           ------------------------------------------------------------
           Nilai mengikuti mekanisme avg cost baru:
             sc_trx.fn_avgcost_stkblc / sc_trx.fn_hpp_transaction_line
             (view: sc_trx.v_avgcost_snapshot)

           Aturan:
             - Key dinormalisasi : sc_trx.fn_norm_text (BTRIM + COALESCE)
             - Kunci agregasi    : idbarang, batch, idunit SAJA
                                   (cabang / job / gudang tidak dipakai)
             - Nilai IN          : totalcost, fallback qty_in * unitcost
             - Nilai OUT         : qty_out * avg cost berjalan
                                   (moving average rekursif, avg sebelum baris)
             - Kolom nilai       : Nilai Saldo     = saldo nilai berjalan
                                   Nilai Per Item = saldo nilai / saldo qty
                                   HPP            = nilai keluar baris (cost OUT)
             - Filter            : type_in_out IN ('IN','OUT')
                                   journal_type NOT IN ('TRFWHS','BINMOV','BRNTRF')
                                   status = 'F'
             - is_posted tidak dipakai
             - Read-only terhadap sc_trx.stkblc
           ============================================================ */
        $sql = "WITH RECURSIVE parameter AS (
    SELECT
        ?::date AS tanggal_awal,
        ?::date AS tanggal_akhir,
        ?       AS idbarang
),

/* ============================================================
   BASIS: seluruh histori s/d tanggal akhir, dinilai avg cost
   ============================================================ */
base AS (
    SELECT
        sc_trx.fn_norm_text(s.idbarang)           AS idbarang,
        sc_trx.fn_norm_text(s.batch)              AS batch,
        sc_trx.fn_norm_text(s.idunit)             AS idunit,
        s.docdate,
        s.trxdate,
        s.id,
        UPPER(sc_trx.fn_norm_text(s.type_in_out)) AS type_in_out,
        COALESCE(s.qty_in, 0)                     AS qty_in,
        COALESCE(s.qty_out, 0)                    AS qty_out,
        TRIM(COALESCE(s.docno, ''))               AS docno,
        TRIM(COALESCE(s.keterangan, ''))          AS keterangan,
        CASE
            WHEN UPPER(sc_trx.fn_norm_text(s.type_in_out)) = 'IN' THEN
                COALESCE(
                    NULLIF(s.totalcost, 0),
                    COALESCE(s.qty_in, 0) * COALESCE(s.unitcost, 0),
                    0
                )
            ELSE 0
        END AS nilai_in
    FROM sc_trx.stkblc s
    CROSS JOIN parameter p
    WHERE UPPER(sc_trx.fn_norm_text(s.type_in_out)) IN ('IN','OUT')
      AND sc_trx.fn_norm_text(s.journal_type) NOT IN
          ('TRFWHS','BINMOV','BRNTRF')
      AND sc_trx.fn_norm_text(s.status) = 'F'
      AND s.docdate <= p.tanggal_akhir
      AND (
            p.idbarang IS NULL
            OR sc_trx.fn_norm_text(p.idbarang) = ''
            OR sc_trx.fn_norm_text(s.idbarang) = sc_trx.fn_norm_text(p.idbarang)
          )
),

/* ============================================================
   MOVING AVERAGE BERJALAN (RECURSIVE)
   - IN  : saldo nilai bertambah sebesar nilai_in
   - OUT : saldo nilai berkurang sebesar qty_out * avg berjalan
           (avg sebelum baris berjalan) => HPP baris tersebut
   ============================================================ */
base_rn AS (
    SELECT
        b.*,
        ROW_NUMBER() OVER (
            PARTITION BY b.idbarang, b.batch, b.idunit
            /* tanggal sama: baris IN (debet) didahulukan,
               sisanya urut tanggal, jam, detik (trxdate, id) */
            ORDER BY b.docdate,
                     CASE WHEN b.type_in_out = 'IN' THEN 0 ELSE 1 END,
                     b.trxdate, b.id
        ) AS rn
    FROM base b
),

running AS (
    /* baris pertama setiap partisi */
    SELECT
        r.idbarang,
        r.batch,
        r.idunit,
        r.rn,
        r.docdate,
        r.trxdate,
        r.id,
        r.type_in_out,
        r.qty_in,
        r.qty_out,
        r.docno,
        r.keterangan,
        r.nilai_in,
        CASE WHEN r.type_in_out = 'IN' THEN r.qty_in ELSE -r.qty_out END AS qty_mutasi,
        CASE WHEN r.type_in_out = 'IN' THEN r.nilai_in ELSE 0 END       AS nilai_mutasi,
        0::numeric                                                      AS hpp,
        CASE WHEN r.type_in_out = 'IN' THEN r.qty_in ELSE -r.qty_out END AS saldo_qty,
        CASE WHEN r.type_in_out = 'IN' THEN r.nilai_in ELSE 0 END       AS saldo_nilai
    FROM base_rn r
    WHERE r.rn = 1

    UNION ALL

    /* baris berikutnya: avg diambil dari saldo sebelum baris */
    SELECT
        r.idbarang,
        r.batch,
        r.idunit,
        r.rn,
        r.docdate,
        r.trxdate,
        r.id,
        r.type_in_out,
        r.qty_in,
        r.qty_out,
        r.docno,
        r.keterangan,
        r.nilai_in,
        CASE WHEN r.type_in_out = 'IN' THEN r.qty_in ELSE -r.qty_out END AS qty_mutasi,
        CASE
            WHEN r.type_in_out = 'IN' THEN r.nilai_in
            ELSE -(r.qty_out * CASE WHEN w.saldo_qty > 0
                                    THEN w.saldo_nilai / w.saldo_qty
                                    ELSE 0 END)
        END AS nilai_mutasi,
        CASE
            WHEN r.type_in_out = 'OUT' THEN
                r.qty_out * CASE WHEN w.saldo_qty > 0
                                 THEN w.saldo_nilai / w.saldo_qty
                                 ELSE 0 END
            ELSE 0
        END AS hpp,
        w.saldo_qty + CASE WHEN r.type_in_out = 'IN' THEN r.qty_in ELSE -r.qty_out END AS saldo_qty,
        w.saldo_nilai + CASE
            WHEN r.type_in_out = 'IN' THEN r.nilai_in
            ELSE -(r.qty_out * CASE WHEN w.saldo_qty > 0
                                    THEN w.saldo_nilai / w.saldo_qty
                                    ELSE 0 END)
        END AS saldo_nilai
    FROM running w
    JOIN base_rn r
      ON r.idbarang = w.idbarang
     AND r.batch    = w.batch
     AND r.idunit   = w.idunit
     AND r.rn       = w.rn + 1
),

/* saldo sebelum periode (dinilai dengan avg berjalan) */
saldo_awal AS (
    SELECT
        r.idbarang,
        r.batch,
        r.idunit,
        SUM(r.qty_mutasi)   AS qty_awal,
        SUM(r.nilai_mutasi) AS nilai_awal
    FROM running r
    CROSS JOIN parameter p
    WHERE r.docdate < p.tanggal_awal
    GROUP BY r.idbarang, r.batch, r.idunit
),

/* mutasi dalam periode */
mutasi AS (
    SELECT r.*
    FROM running r
    CROSS JOIN parameter p
    WHERE r.docdate >= p.tanggal_awal
      AND r.docdate <= p.tanggal_akhir
),

stock_list AS (
    SELECT idbarang, batch, idunit FROM saldo_awal
    UNION
    SELECT idbarang, batch, idunit FROM mutasi
),

gabung AS (
    SELECT
        1 AS urut,
        sl.idbarang,
        sl.batch,
        sl.idunit,
        p.tanggal_awal             AS docdate,
        NULL::timestamp            AS trxdate,
        ''::varchar                AS docno,
        'SALDO AWAL'::text         AS keterangan,
        COALESCE(sa.qty_awal, 0)   AS qty_debet,
        0::numeric                 AS qty_kredit,
        COALESCE(sa.nilai_awal, 0) AS nilai_debet,
        0::numeric                 AS nilai_kredit,
        COALESCE(sa.qty_awal, 0)   AS saldo_qty_akhir,
        COALESCE(sa.nilai_awal, 0) AS saldo_nilai_akhir,
        NULL::bigint               AS trx_id,
        0::integer                 AS urut_tipe
    FROM stock_list sl
    CROSS JOIN parameter p
    LEFT JOIN saldo_awal sa
           ON sa.idbarang = sl.idbarang
          AND sa.batch    = sl.batch
          AND sa.idunit   = sl.idunit

    UNION ALL

    SELECT
        2 AS urut,
        m.idbarang,
        m.batch,
        m.idunit,
        m.docdate,
        m.trxdate,
        m.docno,
        m.keterangan,
        CASE WHEN m.type_in_out = 'IN'  THEN m.qty_in  ELSE 0 END,
        CASE WHEN m.type_in_out = 'OUT' THEN m.qty_out ELSE 0 END,
        CASE WHEN m.type_in_out = 'IN'  THEN m.nilai_in ELSE 0 END,
        CASE WHEN m.type_in_out = 'OUT' THEN m.hpp ELSE 0 END,
        m.saldo_qty,
        m.saldo_nilai,
        m.id AS trx_id,
        CASE WHEN m.type_in_out = 'IN' THEN 0 ELSE 1 END AS urut_tipe
    FROM mutasi m
),

detail AS (
    SELECT
        g.idbarang,
        TRIM(mb.nmbarang) AS nmbarang,
        g.batch,
        g.idunit AS unit,
        g.docdate,
        g.trxdate,
        g.docno,
        g.keterangan,
        g.qty_debet,
        g.qty_kredit,
        g.nilai_debet,
        g.nilai_kredit,
        g.saldo_qty_akhir,
        CASE WHEN g.saldo_qty_akhir > 0
             THEN g.saldo_nilai_akhir / g.saldo_qty_akhir
             ELSE 0 END AS nilai_per_item,
        g.saldo_nilai_akhir AS saldo_cost_akhir,
        g.nilai_kredit      AS hpp,
        COALESCE(NULLIF(TRIM(pr.nmprincipal), ''), TRIM(mb.idprincipal), '') AS principal,
        TRIM(mb.ppersediaan)          AS perkiraan,
        COALESCE(TRIM(coa.nmcoa), '') AS nama_perkiraan,
        0 AS is_total,
        g.urut,
        g.trx_id,
        g.urut_tipe
    FROM gabung g
    LEFT JOIN sc_mst.mbarang   mb  ON TRIM(mb.idbarang)    = g.idbarang
    LEFT JOIN sc_mst.principal pr  ON TRIM(pr.idprincipal) = TRIM(mb.idprincipal)
    LEFT JOIN sc_mst.coa       coa ON TRIM(coa.idcoa)      = TRIM(mb.ppersediaan)
    WHERE 1 = 1 {$filterSql}
)

/* ============================================================
   HASIL: detail + baris TOTAL per idbarang + batch + idunit
   ============================================================ */
SELECT
    x.idbarang,
    x.nmbarang,
    x.batch,
    x.unit,
    TO_CHAR(x.docdate, 'DD/MM/YYYY') AS trxdate,
    x.docno,
    x.keterangan,
    x.qty_debet,
    x.nilai_debet,
    x.qty_kredit,
    x.nilai_kredit,
    x.saldo_qty_akhir,
    x.saldo_cost_akhir,
    x.nilai_per_item,
    x.hpp,
    x.principal,
    x.perkiraan,
    x.nama_perkiraan,
    x.is_total
FROM (
    SELECT d.* FROM detail d

    UNION ALL

    SELECT
        d.idbarang,
        MAX(d.nmbarang)  AS nmbarang,
        d.batch,
        d.unit,
        NULL::date       AS docdate,
        NULL::timestamp  AS trxdate,
        ''::varchar      AS docno,
        'TOTAL'::text    AS keterangan,
        SUM(d.qty_debet),
        SUM(d.qty_kredit),
        SUM(d.nilai_debet),
        SUM(d.nilai_kredit),
        SUM(d.qty_debet) - SUM(d.qty_kredit) AS saldo_qty_akhir,
        CASE WHEN SUM(d.qty_debet) - SUM(d.qty_kredit) > 0
             THEN (SUM(d.nilai_debet) - SUM(d.nilai_kredit))
                  / (SUM(d.qty_debet) - SUM(d.qty_kredit))
             ELSE 0 END AS nilai_per_item,
        SUM(d.nilai_debet) - SUM(d.nilai_kredit) AS saldo_cost_akhir,
        SUM(d.hpp) AS hpp,
        MAX(d.principal)      AS principal,
        MAX(d.perkiraan)      AS perkiraan,
        MAX(d.nama_perkiraan) AS nama_perkiraan,
        1 AS is_total,
        NULL::integer AS urut,
        NULL::bigint  AS trx_id,
        NULL::integer AS urut_tipe
    FROM detail d
    GROUP BY d.idbarang, d.batch, d.unit
) x
ORDER BY
    x.idbarang, x.batch, x.unit, x.is_total,
    x.urut, x.docdate, x.urut_tipe, x.trxdate, x.trx_id, x.docno";

        return $sql;
    }

    /* =========================================================
       FILTER HEADER (EXCEL-STYLE) ANALISA MUTASI STOCK
       ---------------------------------------------------------
       Kolom yang diizinkan untuk filter header tabel preview.
       Nilai filter dikirim dari frontend dalam bentuk JSON:
       { "idbarang": ["A001"], "nmbarang": ["Besi"] }
       ========================================================= */
    private function analisaMutasiFilterColumns()
    {
        $nilaiPerItem = "CASE WHEN g.saldo_qty_akhir > 0
                              THEN g.saldo_nilai_akhir / g.saldo_qty_akhir
                              ELSE 0 END";

        // 'expr'    : ekspresi pada level detail (dipakai di WHERE)
        // 'alias'   : nama kolom pada hasil query (dipakai distinct options)
        // 'numeric' : true jika nilai dinormalisasi sebagai angka
        return [
            'idbarang'         => ['expr' => "TRIM(COALESCE(g.idbarang::text, ''))",   'alias' => 'idbarang',         'numeric' => false],
            'nmbarang'         => ['expr' => "TRIM(COALESCE(mb.nmbarang::text, ''))",  'alias' => 'nmbarang',         'numeric' => false],
            'batch'            => ['expr' => "TRIM(COALESCE(g.batch::text, ''))",      'alias' => 'batch',            'numeric' => false],
            'unit'             => ['expr' => "TRIM(COALESCE(g.idunit::text, ''))",     'alias' => 'unit',             'numeric' => false],
            'trxdate'          => ['expr' => "COALESCE(TO_CHAR(g.docdate, 'DD/MM/YYYY'), '')", 'alias' => 'trxdate',  'numeric' => false],
            'docno'            => ['expr' => "TRIM(COALESCE(g.docno::text, ''))",      'alias' => 'docno',            'numeric' => false],
            'keterangan'       => ['expr' => "TRIM(COALESCE(g.keterangan::text, ''))", 'alias' => 'keterangan',       'numeric' => false],
            'qty_debet'        => ['expr' => "TRIM(COALESCE(CAST(CAST(g.qty_debet AS NUMERIC(30,6)) AS TEXT), ''))",        'alias' => 'qty_debet',        'numeric' => true],
            'nilai_debet'      => ['expr' => "TRIM(COALESCE(CAST(CAST(g.nilai_debet AS NUMERIC(30,6)) AS TEXT), ''))",      'alias' => 'nilai_debet',      'numeric' => true],
            'qty_kredit'       => ['expr' => "TRIM(COALESCE(CAST(CAST(g.qty_kredit AS NUMERIC(30,6)) AS TEXT), ''))",       'alias' => 'qty_kredit',       'numeric' => true],
            'nilai_kredit'     => ['expr' => "TRIM(COALESCE(CAST(CAST(g.nilai_kredit AS NUMERIC(30,6)) AS TEXT), ''))",     'alias' => 'nilai_kredit',     'numeric' => true],
            'saldo_qty_akhir'  => ['expr' => "TRIM(COALESCE(CAST(CAST(g.saldo_qty_akhir AS NUMERIC(30,6)) AS TEXT), ''))",  'alias' => 'saldo_qty_akhir',  'numeric' => true],
            'saldo_cost_akhir' => ['expr' => "TRIM(COALESCE(CAST(CAST(g.saldo_nilai_akhir AS NUMERIC(30,6)) AS TEXT), ''))", 'alias' => 'saldo_cost_akhir', 'numeric' => true],
            'nilai_per_item'   => ['expr' => "TRIM(COALESCE(CAST(CAST(({$nilaiPerItem}) AS NUMERIC(30,6)) AS TEXT), ''))",   'alias' => 'nilai_per_item',   'numeric' => true],
            'hpp'              => ['expr' => "TRIM(COALESCE(CAST(CAST(g.nilai_kredit AS NUMERIC(30,6)) AS TEXT), ''))",     'alias' => 'hpp',              'numeric' => true],
            'principal'        => ['expr' => "TRIM(COALESCE(NULLIF(TRIM(pr.nmprincipal), ''), TRIM(mb.idprincipal), ''))",  'alias' => 'principal',        'numeric' => false],
            'perkiraan'        => ['expr' => "TRIM(COALESCE(mb.ppersediaan::text, ''))", 'alias' => 'perkiraan',       'numeric' => false],
            'nama_perkiraan'   => ['expr' => "TRIM(COALESCE(coa.nmcoa::text, ''))",      'alias' => 'nama_perkiraan',  'numeric' => false],
        ];
    }

    /* Normalisasi filter kolom dari request (whitelist kolom + nilai unik) */
    private function parseAnalisaMutasiColFilters($raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) return [];
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            return [];
        }

        $allowed = $this->analisaMutasiFilterColumns();
        $result  = [];
        foreach ($decoded as $col => $values) {
            if (!isset($allowed[$col]) || !is_array($values)) continue;
            $clean = [];
            foreach ($values as $v) {
                if (is_scalar($v)) $clean[] = (string) $v;
            }
            $clean = array_values(array_unique($clean));
            if (!empty($clean)) $result[$col] = $clean;
        }

        return $result;
    }

    /* Bangun potongan WHERE + bind untuk filter kolom (opsional kecualikan 1 kolom) */
    private function buildAnalisaMutasiColFilterSql(array $filters, $excludeColumn = null)
    {
        $allowed = $this->analisaMutasiFilterColumns();
        $sql     = '';
        $binds   = [];

        foreach ($filters as $col => $values) {
            if ($excludeColumn !== null && $col === $excludeColumn) continue;
            if (!isset($allowed[$col]) || empty($values)) continue;

            $placeholders = implode(',', array_fill(0, count($values), '?'));
            $sql .= " AND {$allowed[$col]['expr']} IN ({$placeholders})";
            foreach ($values as $v) $binds[] = $v;
        }

        return ['sql' => $sql, 'binds' => $binds];
    }

    /* Ambil daftar nilai DISTINCT satu kolom untuk dropdown filter header */
    public function filterOptionsLaporanAnalisaMutasi()
    {
        $tglrange = $this->request->getPost('tglrange');
        $idbarang = $this->request->getPost('idbarang');
        $column   = trim((string) ($this->request->getPost('column') ?? ''));

        $allowed = $this->analisaMutasiFilterColumns();
        if (!isset($allowed[$column])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kolom filter tidak valid.',
            ]);
        }

        $tglAwal  = null;
        $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal wajib diisi.',
            ]);
        }

        $colFilters = $this->parseAnalisaMutasiColFilters($this->request->getPost('colfilters'));
        // Nilai distinct kolom ini dihitung tanpa filter kolom itu sendiri
        $filterSql = $this->buildAnalisaMutasiColFilterSql($colFilters, $column);

        $bind = array_merge([$tglAwal, $tglAkhir, $idbarang ?: null], $filterSql['binds']);
        $sql  = $this->buildQueryAnalisaMutasi($filterSql['sql']);

        $alias = $allowed[$column]['alias'];
        $isNum = !empty($allowed[$column]['numeric']);

        $valExpr = $isNum
            ? "TRIM(COALESCE(CAST(CAST(q.{$alias} AS NUMERIC(30,6)) AS TEXT), ''))"
            : "TRIM(COALESCE(CAST(q.{$alias} AS TEXT), ''))";

        if ($isNum) {
            $orderBy = "ORDER BY NULLIF(val, '')::numeric";
        } elseif ($column === 'trxdate') {
            $orderBy = "ORDER BY TO_DATE(val, 'DD/MM/YYYY')";
        } else {
            $orderBy = "ORDER BY val";
        }

        $sqlDistinct = "
            SELECT val FROM (
                SELECT DISTINCT {$valExpr} AS val
                FROM ({$sql}) q
                WHERE q.is_total = 0
            ) d
            {$orderBy}
            LIMIT 501";

        try {
            $rows = $this->db->query($sqlDistinct, $bind)->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Filter options Analisa Mutasi gagal: ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memuat pilihan filter.',
            ]);
        }

        $options = [];
        foreach ($rows as $r) {
            $options[] = (string) ($r['val'] ?? '');
        }
        $truncated = count($options) > 500;
        if ($truncated) $options = array_slice($options, 0, 500);

        return $this->response->setJSON([
            'status'    => 'ok',
            'column'    => $column,
            'options'   => $options,
            'truncated' => $truncated,
        ]);
    }

    /* =========================================================
    PREVIEW
    ========================================================= */
    public function previewLaporanAnalisaMutasi()
    {
        $tglrange = $this->request->getPost('tglrange');
        $idbarang = $this->request->getPost('idbarang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal  = null;
        $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        // WAJIB ada tanggal
        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal wajib diisi.',
            ]);
        }

        // Filter kolom (Excel-style header filter) dari tabel preview
        $colFilters = $this->parseAnalisaMutasiColFilters($this->request->getPost('colfilters'));
        $filterSql  = $this->buildAnalisaMutasiColFilterSql($colFilters);

        $sql = $this->buildQueryAnalisaMutasi($filterSql['sql']);

        // --- HITUNG TOTAL BARIS ---
        $sqlCount = "SELECT COUNT(*) AS total FROM (" . rtrim($sql, ';') . ") x";
        $bindBase = array_merge([$tglAwal, $tglAkhir, $idbarang ?: null], $filterSql['binds']);

        $totalRow  = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        // --- DATA HALAMAN INI ---
        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);

        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    /* =========================================================
    DOWNLOAD EXCEL
    ========================================================= */
    public function downloadLaporanAnalisaMutasi()
    {
        $tglrange = $this->request->getPost('tglrange');
        $idbarang = $this->request->getPost('idbarang');

        $tglAwal  = null;
        $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            exit('Tanggal wajib diisi.');
        }

        // Filter kolom (Excel-style header filter) agar hasil Excel sama dengan preview
        $colFilters = $this->parseAnalisaMutasiColFilters($this->request->getPost('colfilters'));
        $filterSql  = $this->buildAnalisaMutasiColFilterSql($colFilters);

        $sql  = $this->buildQueryAnalisaMutasi($filterSql['sql']);
        $bind = array_merge([$tglAwal, $tglAkhir, $idbarang ?: null], $filterSql['binds']);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Analisa Mutasi query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN ANALISA MUTASI STOCK');
        $sheet->mergeCells('A1:R1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // ✅ Kolom mengikuti urutan baru: Batch & Principal (Job dihapus)
        //    + Nilai Saldo, Nilai Per Item, HPP
        $headers = [
            'Kode Barang', 'Nama Barang', 'Batch', 'Satuan', 'Tanggal', 'No. Jurnal',
            'Keterangan', 'Qty Debet', 'Nilai Debet', 'Qty Kredit', 'Nilai Kredit',
            'Saldo Qty', 'Nilai Saldo', 'Nilai Per Item', 'HPP', 'Principal',
            'Perkiraan', 'Nama Perkiraan'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'R';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum   = 4;
        $rowCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $isTotal = ((int) ($r['is_total'] ?? 0)) === 1;

            if ($isTotal) {
                /* baris TOTAL per barang (dari UNION di query) */
                $sheet->setCellValue('A' . $rowNum, 'TOTAL');
                $sheet->setCellValue('B' . $rowNum, $r['nmbarang']);
                $sheet->setCellValue('C' . $rowNum, $r['batch']);
                $sheet->setCellValue('D' . $rowNum, $r['unit']);
                $sheet->setCellValue('G' . $rowNum, 'TOTAL');
                $sheet->setCellValue('H' . $rowNum, (float) $r['qty_debet']);
                $sheet->setCellValue('I' . $rowNum, (float) $r['nilai_debet']);
                $sheet->setCellValue('J' . $rowNum, (float) $r['qty_kredit']);
                $sheet->setCellValue('K' . $rowNum, (float) $r['nilai_kredit']);
                $sheet->setCellValue('L' . $rowNum, (float) $r['saldo_qty_akhir']);
                $sheet->setCellValue('M' . $rowNum, (float) $r['saldo_cost_akhir']);
                $sheet->setCellValue('N' . $rowNum, (float) $r['nilai_per_item']);
                $sheet->setCellValue('O' . $rowNum, (float) $r['hpp']);
                $sheet->setCellValue('P' . $rowNum, $r['principal']);
                $sheet->setCellValue('Q' . $rowNum, $r['perkiraan']);
                $sheet->setCellValue('R' . $rowNum, $r['nama_perkiraan']);

                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->getFont()->setBold(true);
                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFFF00');
                foreach (['H','I','J','K','L','M','N','O'] as $col) {
                    $sheet->getStyle($col . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
                }

                $rowNum++;
                continue;
            }

            $sheet->fromArray([
                $r['idbarang'],
                $r['nmbarang'],
                $r['batch'],
                $r['unit'],
                $r['trxdate'],
                $r['docno'],
                $r['keterangan'],
                (float) $r['qty_debet'],
                (float) $r['nilai_debet'],
                (float) $r['qty_kredit'],
                (float) $r['nilai_kredit'],
                (float) $r['saldo_qty_akhir'],
                (float) $r['saldo_cost_akhir'],
                (float) $r['nilai_per_item'],
                (float) $r['hpp'],
                $r['principal'],
                $r['perkiraan'],
                $r['nama_perkiraan'],
            ], null, 'A' . $rowNum);
            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        // auto width
        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        // format angka — kolom H sampai O (qty/nilai/saldo/per item/HPP)
        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['H','I','J','K','L','M','N','O'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_AnalisaMutasiStock_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }



    /* =========================================================
    LAPORAN KARTU STOCK PER GUDANG & BATCH
    Saldo awal + mutasi dipecah per barang + gudang + batch
    (bukan per barang+gudang saja)
    ========================================================= */
    public function kartustock()
    {
        $data = $this->commonData();
        $data['title']        = "Kartu Stock Per Gudang";
        $data['jenisLaporan'] = 'kartustock';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_kartustock', $data);
    }

    private function buildQueryKartuStock($filterSql = '')
    {
        $sql = "WITH RECURSIVE parameter AS (
            SELECT
                ?::date  AS tanggal_awal,
                ?::date  AS tanggal_akhir,
                ?        AS cabang,
                ?        AS idlocation,
                ?        AS idbarang
        ),

        /* cabang terpilih + seluruh turunannya (parent = ALL) */
        cabang_filter AS (
            SELECT TRIM(b.idbranch) AS idbranch
            FROM sc_mst.branchjob b
            CROSS JOIN parameter p
            WHERE TRIM(COALESCE(p.cabang, '')) <> ''
              AND ( TRIM(b.idbranch) = TRIM(p.cabang)
                 OR UPPER(TRIM(b.nmbranch)) = UPPER(TRIM(p.cabang)) )
            UNION
            SELECT TRIM(c.idbranch)
            FROM sc_mst.branchjob c
            JOIN cabang_filter f ON TRIM(c.induk) = f.idbranch
        ),

        /* Saldo awal diagregasi pada level yang SAMA dengan pengelompokan laporan
           (kodegudang + kodebarang + satuan + batch). Sebelumnya dipecah per
           idarea/warehouse/subunit/cabang sehingga satu grup bisa muncul beberapa
           baris SALDO AWAL dan saldo berjalan terpecah (saldo bisa minus). */
        saldo_sebelumnya AS (
            SELECT
                COALESCE(TRIM(s.idlocation), '')   AS idlocation,
                COALESCE(TRIM(s.idbarang), '')     AS idbarang,
                COALESCE(TRIM(s.unit), '')         AS unit,
                COALESCE(TRIM(s.batch), '')        AS batch,
                COALESCE(TRIM(ml.idbranchjob), '') AS idbranch,
                SUM(COALESCE(s.qty_in, 0)) - SUM(COALESCE(s.qty_out, 0)) AS saldo_qty
            FROM sc_trx.stkblc s
            CROSS JOIN parameter p
            LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation) = TRIM(s.idlocation)
            WHERE s.trxdate::date < p.tanggal_awal
            AND (p.cabang     IS NULL OR TRIM(p.cabang)     = '' OR TRIM(ml.idbranchjob) IN (SELECT idbranch FROM cabang_filter))
            AND (p.idlocation IS NULL OR TRIM(p.idlocation) = '' OR TRIM(s.idlocation) = TRIM(p.idlocation))
            AND (p.idbarang   IS NULL OR TRIM(p.idbarang)   = '' OR TRIM(s.idbarang)   = TRIM(p.idbarang))
            GROUP BY
                COALESCE(TRIM(s.idlocation), ''), COALESCE(TRIM(s.idbarang), ''),
                COALESCE(TRIM(s.unit), ''), COALESCE(TRIM(s.batch), ''),
                COALESCE(TRIM(ml.idbranchjob), '')
        ),

        transaksi AS (
            SELECT
                s.*,
                CASE WHEN COALESCE(s.qty_in, 0)  > 0 THEN COALESCE(s.totalcost, 0) ELSE 0 END AS cost_in,
                CASE WHEN COALESCE(s.qty_out, 0) > 0 THEN COALESCE(s.totalcost, 0) ELSE 0 END AS cost_out
            FROM sc_trx.stkblc s
            CROSS JOIN parameter p
            LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation) = TRIM(s.idlocation)
            WHERE s.trxdate::date >= p.tanggal_awal
            AND s.trxdate::date <= p.tanggal_akhir
            AND (p.cabang     IS NULL OR TRIM(p.cabang)     = '' OR TRIM(ml.idbranchjob) IN (SELECT idbranch FROM cabang_filter))
            AND (p.idlocation IS NULL OR TRIM(p.idlocation) = '' OR TRIM(s.idlocation) = TRIM(p.idlocation))
            AND (p.idbarang   IS NULL OR TRIM(p.idbarang)   = '' OR TRIM(s.idbarang)   = TRIM(p.idbarang))
        ),

        stock_list AS (
            SELECT idlocation, idbarang, unit, batch, idbranch
            FROM saldo_sebelumnya
            UNION
            SELECT COALESCE(TRIM(t.idlocation), '')   AS idlocation,
                   COALESCE(TRIM(t.idbarang), '')     AS idbarang,
                   COALESCE(TRIM(t.unit), '')         AS unit,
                   COALESCE(TRIM(t.batch), '')        AS batch,
                   COALESCE(TRIM(ml.idbranchjob), '') AS idbranch
            FROM transaksi t
            LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation) = TRIM(t.idlocation)
        ),

        saldo_awal AS (
            SELECT
                1 AS urut,
                sl.idlocation, sl.idbarang, sl.unit, sl.batch, sl.idbranch,
                p.tanggal_awal AS trxdate,
                'SALDO AWAL'::varchar AS doctype,
                NULL::varchar AS docno,
                NULL::varchar AS docref,
                COALESCE(ss.saldo_qty, 0) AS qty_in,
                0::numeric                AS qty_out,
                0::integer                AS is_debet,
                'SALDO AWAL'::text        AS keterangan,
                NULL::timestamp           AS createddate,
                NULL::bigint              AS idsort,
                NULL::bigint              AS stkid
            FROM stock_list sl
            CROSS JOIN parameter p
            LEFT JOIN saldo_sebelumnya ss
                ON  ss.idlocation = sl.idlocation
                AND ss.idbarang   = sl.idbarang
                AND ss.unit       = sl.unit
                AND ss.batch      = sl.batch
                AND ss.idbranch   = sl.idbranch
        ),

        trx AS (
            SELECT
                2 AS urut,
                t.idlocation, t.idbarang, t.unit, t.batch, t.idbranch,
                t.trxdate,
                t.doctype, t.docno,
                TRIM(COALESCE(t.docref, ''))::varchar AS docref,
                COALESCE(t.qty_in, 0)  AS qty_in,
                COALESCE(t.qty_out, 0) AS qty_out,
                /* 0 = debet (qty masuk) tampil lebih dulu pada tanggal yang sama */
                CASE WHEN COALESCE(t.qty_in, 0) > 0 THEN 0 ELSE 1 END AS is_debet,
                t.keterangan,
                t.createddate,
                t.idsort,
                t.id                   AS stkid
            FROM transaksi t
        ),

        gabung AS (
            SELECT * FROM saldo_awal
            UNION ALL
            SELECT * FROM trx
        ),

        /* Saldo berjalan (running balance) dihitung per grup laporan:
           kodegudang + kodebarang + satuan + batch (idarea tidak lagi memecah
           grup, karena laporan tidak menampilkan area -> dulu saldo jadi
           terpecah/restart sehingga tampak minus selisih).
           Urutan: saldo awal dulu, lalu tanggal transaksi naik.
           Bila tanggal sama, baris DEBET (qty masuk) selalu di atas baris
           KREDIT (mekanisme sama dengan Analisa Mutasi), setelah itu baru
           urutan tanggal + jam + detik posting sebenarnya (trxdate),
           lalu createddate, idsort, id baris. */
        final AS (
            SELECT
                g.*,
                SUM(COALESCE(g.qty_in, 0) - COALESCE(g.qty_out, 0)) OVER (
                    PARTITION BY g.idlocation, g.idbarang, g.unit, g.batch
                    ORDER BY g.urut, g.trxdate::date, g.is_debet,
                             g.trxdate,
                             g.createddate NULLS FIRST, g.idsort NULLS LAST,
                             g.stkid NULLS LAST,
                             g.docno NULLS FIRST, g.docref NULLS FIRST, g.doctype
                    ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
                ) AS saldo_qty
            FROM gabung g
        ),

        /* detail per baris kartu stock (saldo berjalan sudah dihitung di final) */
        detail AS (
            SELECT
                TRIM(f.idlocation)               AS idlocation,
                TRIM(ml.nmlocation)              AS nmgudang,
                TRIM(f.idbarang)                 AS idbarang,
                TRIM(mb.nmbarang)                AS nmbarang,
                TRIM(f.unit)                     AS unit,
                -- ✅ FORMAT TANGGAL DD/MM/YYYY
                TO_CHAR(f.trxdate, 'DD/MM/YYYY') AS trxdate,
                TRIM(f.docno)                    AS docno,
                TRIM(f.keterangan)               AS keterangan,
                COALESCE(f.qty_in, 0)            AS qty_debet,
                COALESCE(f.qty_out, 0)           AS qty_kredit,
                COALESCE(f.saldo_qty, 0)         AS qty_saldo,
                TRIM(ml.idbranchjob)             AS job,
                COALESCE(NULLIF(TRIM(pr.nmprincipal), ''), TRIM(mb.idprincipal), '') AS principal,
                COALESCE(TRIM(f.batch), '')      AS batch,
                COALESCE(TO_CHAR(bt.expired_date, 'DD/MM/YYYY'), '') AS expdate,
                0                                AS is_total,
                /* kolom bantu urutan (tidak ditampilkan) */
                f.is_debet                       AS is_debet,
                f.urut                           AS urut,
                f.trxdate                        AS trxdate_ts,
                f.createddate                    AS createddate,
                f.idsort                         AS idsort,
                f.stkid                          AS stkid,
                TRIM(f.docref)                   AS docref,
                f.doctype                        AS doctype
            FROM final f
            LEFT JOIN sc_mst.mbarang   mb ON TRIM(mb.idbarang)    = TRIM(f.idbarang)
            LEFT JOIN sc_mst.principal pr ON TRIM(pr.idprincipal) = TRIM(mb.idprincipal)
            LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation)  = TRIM(f.idlocation)
            LEFT JOIN (
                SELECT TRIM(b2.idbarang) AS idbarang, TRIM(b2.batch) AS batch,
                       MAX(b2.expired_date) AS expired_date
                FROM sc_mst.batch b2
                GROUP BY TRIM(b2.idbarang), TRIM(b2.batch)
            ) bt ON bt.idbarang = TRIM(f.idbarang) AND bt.batch = COALESCE(TRIM(f.batch), '')
            /* filter header (Excel-style) — diterapkan sebelum baris TOTAL dihitung */
            WHERE 1=1 {$filterSql}
        )

        /* detail + baris TOTAL per gudang (UNION), dikelompokkan per gudang */
        SELECT
            x.idlocation, x.nmgudang, x.idbarang, x.nmbarang, x.unit,
            x.trxdate, x.docno, x.keterangan,
            x.qty_debet, x.qty_kredit, x.qty_saldo,
            x.job, x.principal, x.batch, x.expdate, x.is_total
        FROM (
            SELECT d.* FROM detail d

            UNION ALL

            SELECT
                d.idlocation,
                MAX(d.nmgudang)                                 AS nmgudang,
                'TOTAL'::varchar                                AS idbarang,
                ''::varchar                                     AS nmbarang,
                ''::varchar                                     AS unit,
                ''::varchar                                     AS trxdate,
                ''::varchar                                     AS docno,
                'TOTAL'::varchar                                AS keterangan,
                SUM(d.qty_debet)                                AS qty_debet,
                SUM(d.qty_kredit)                               AS qty_kredit,
                SUM(d.qty_debet) - SUM(d.qty_kredit)            AS qty_saldo,
                d.job,
                ''::varchar                                     AS principal,
                ''::varchar                                     AS batch,
                ''::varchar                                     AS expdate,
                1                                               AS is_total,
                NULL::integer                                   AS is_debet,
                NULL::integer                                   AS urut,
                NULL::timestamp                                 AS trxdate_ts,
                NULL::timestamp                                 AS createddate,
                NULL::bigint                                    AS idsort,
                NULL::bigint                                    AS stkid,
                ''::varchar                                     AS docref,
                ''::varchar                                     AS doctype
            FROM detail d
            GROUP BY d.idlocation, d.job
        ) x
        /* urutan akhir: grup gudang+barang+satuan+batch, lalu tanggal naik,
           pada tanggal yang sama debet tampil lebih dulu (mekanisme sama
           dengan Analisa Mutasi), baru kemudian urutan tanggal+jam+detik
           transaksi (trxdate), createddate, idsort, id baris */
        ORDER BY
            x.idlocation, x.is_total, x.idbarang, x.unit, x.batch,
            x.urut, x.trxdate_ts::date, x.is_debet,
            x.trxdate_ts,
            x.createddate, x.idsort, x.stkid,
            x.docno, x.docref, x.doctype";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanKartuStock()
    {
        $tglrange  = $this->request->getPost('tglrange');
        $cabang    = $this->request->getPost('cabang');
        $idlocation= $this->request->getPost('idlocation');
        $idbarang  = $this->request->getPost('idbarang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        // Filter kolom (Excel-style header filter) dari tabel preview
        $allowed    = $this->kartuStockFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bindBase = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryKartuStock($filterSql['sql']);

        $sqlCount  = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow  = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanKartuStock()
    {
        $tglrange  = $this->request->getPost('tglrange');
        $cabang    = $this->request->getPost('cabang');
        $idlocation= $this->request->getPost('idlocation');
        $idbarang  = $this->request->getPost('idbarang');

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) exit('Tanggal wajib diisi.');

        // Filter kolom (Excel-style) agar hasil Excel sama dengan preview
        $allowed    = $this->kartuStockFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bind = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql  = $this->buildQueryKartuStock($filterSql['sql']);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Kartu Stock query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN KARTU STOCK PER GUDANG & BATCH');
        $sheet->mergeCells('A1:O1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $headers = [
            'Kode Gudang', 'Gudang', 'Kode Barang', 'Nama Barang', 'Satuan',
            'Tanggal', 'No. Jurnal', 'Keterangan', 'Qty Debet', 'Qty Kredit',
            'Qty Saldo', 'Job', 'Principal', 'No. Batch/Spec', 'Expired Date'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'O';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4;
        $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $isTotal = ((int) ($r['is_total'] ?? 0)) === 1;

            if ($isTotal) {
                /* baris TOTAL per gudang (dari UNION di query) */
                $sheet->setCellValue('A' . $rowNum, $r['idlocation']);
                $sheet->setCellValue('B' . $rowNum, $r['nmgudang']);
                $sheet->setCellValue('C' . $rowNum, 'TOTAL');
                $sheet->setCellValue('H' . $rowNum, 'TOTAL');
                $sheet->setCellValue('I' . $rowNum, $r['qty_debet']);
                $sheet->setCellValue('J' . $rowNum, $r['qty_kredit']);
                $sheet->setCellValue('K' . $rowNum, $r['qty_saldo']);
                $sheet->setCellValue('L' . $rowNum, $r['job']);

                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->getFont()->setBold(true);
                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFFF00');
                foreach (['I','J','K'] as $col) {
                    $sheet->getStyle($col . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
                }

                $rowNum++;
                continue;
            }

            $sheet->fromArray([
                $r['idlocation'], $r['nmgudang'], $r['idbarang'], $r['nmbarang'], $r['unit'],
                $r['trxdate'], $r['docno'], $r['keterangan'], $r['qty_debet'], $r['qty_kredit'],
                $r['qty_saldo'],
                $r['job'], $r['principal'], $r['batch'], $r['expdate']
            ], null, 'A' . $rowNum);
            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['I','J','K'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_KartuStock_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }


    /* =========================================================
    LAPORAN POSISI BARANG PER GUDANG & BATCH
    Agregrasi saldo awal / debet / kredit / saldo akhir
    per barang + gudang + batch (bukan per barang+gudang saja)
    ========================================================= */
    public function posisibrg()
    {
        $data = $this->commonData();
        $data['title']        = "Posisi Barang Per Gudang";
        $data['jenisLaporan'] = 'posisibrg';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_posisibrg', $data);
    }

    private function buildQueryPosisiBrg($filterSql = '')
    {
        $sql = "WITH RECURSIVE parameter AS (
                SELECT
                    ?::date  AS tanggal_awal,
                    ?::date  AS tanggal_akhir,
                    ?        AS cabang,
                    ?        AS idlocation,
                    ?        AS idbarang
            ),

            /* cabang terpilih + seluruh turunannya (parent = ALL) */
            cabang_filter AS (
                SELECT TRIM(b.idbranch) AS idbranch
                FROM sc_mst.branchjob b
                CROSS JOIN parameter p
                WHERE TRIM(COALESCE(p.cabang, '')) <> ''
                  AND ( TRIM(b.idbranch) = TRIM(p.cabang)
                     OR UPPER(TRIM(b.nmbranch)) = UPPER(TRIM(p.cabang)) )
                UNION
                SELECT TRIM(c.idbranch)
                FROM sc_mst.branchjob c
                JOIN cabang_filter f ON TRIM(c.induk) = f.idbranch
            ),

            saldo_awal AS (
                SELECT
                    COALESCE(TRIM(s.idbarang), '')     AS idbarang,
                    COALESCE(TRIM(s.idlocation), '')   AS idlocation,
                    COALESCE(TRIM(s.batch), '')        AS batch,
                    COALESCE(TRIM(ml.idbranchjob), '') AS cabang,
                    COALESCE(TRIM(ml.idbranchjob), '') AS idbranch,
                    SUM(COALESCE(s.qty_in, 0)) - SUM(COALESCE(s.qty_out, 0)) AS saldo_awal
                FROM sc_trx.stkblc s
                CROSS JOIN parameter p
                LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation) = TRIM(s.idlocation)
                WHERE s.trxdate::date < p.tanggal_awal
                AND (p.cabang     IS NULL OR TRIM(p.cabang)     = '' OR TRIM(ml.idbranchjob) IN (SELECT idbranch FROM cabang_filter))
                AND (p.idlocation IS NULL OR TRIM(p.idlocation) = '' OR TRIM(s.idlocation) = TRIM(p.idlocation))
                AND (p.idbarang   IS NULL OR TRIM(p.idbarang)   = '' OR TRIM(s.idbarang)   = TRIM(p.idbarang))
                GROUP BY
                    COALESCE(TRIM(s.idbarang), ''),
                    COALESCE(TRIM(s.idlocation), ''),
                    COALESCE(TRIM(s.batch), ''),
                    COALESCE(TRIM(ml.idbranchjob), '')
            ),

            mutasi AS (
                SELECT
                    COALESCE(TRIM(s.idbarang), '')     AS idbarang,
                    COALESCE(TRIM(s.idlocation), '')   AS idlocation,
                    COALESCE(TRIM(s.batch), '')        AS batch,
                    COALESCE(TRIM(ml.idbranchjob), '') AS cabang,
                    COALESCE(TRIM(ml.idbranchjob), '') AS idbranch,
                    SUM(COALESCE(s.qty_in, 0))  AS debet,
                    SUM(COALESCE(s.qty_out, 0)) AS kredit
                FROM sc_trx.stkblc s
                CROSS JOIN parameter p
                LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation) = TRIM(s.idlocation)
                WHERE s.trxdate::date >= p.tanggal_awal
                AND s.trxdate::date <= p.tanggal_akhir
                AND (p.cabang     IS NULL OR TRIM(p.cabang)     = '' OR TRIM(ml.idbranchjob) IN (SELECT idbranch FROM cabang_filter))
                AND (p.idlocation IS NULL OR TRIM(p.idlocation) = '' OR TRIM(s.idlocation) = TRIM(p.idlocation))
                AND (p.idbarang   IS NULL OR TRIM(p.idbarang)   = '' OR TRIM(s.idbarang)   = TRIM(p.idbarang))
                GROUP BY
                    COALESCE(TRIM(s.idbarang), ''),
                    COALESCE(TRIM(s.idlocation), ''),
                    COALESCE(TRIM(s.batch), ''),
                    COALESCE(TRIM(ml.idbranchjob), '')
            ),

            stock_list AS (
                SELECT idbarang, idlocation, batch, cabang, idbranch FROM saldo_awal
                UNION
                SELECT idbarang, idlocation, batch, cabang, idbranch FROM mutasi
            ),

            final AS (
                SELECT
                    sl.idbarang, sl.idlocation, sl.batch,
                    sl.cabang, sl.idbranch,
                    COALESCE(sa.saldo_awal, 0) AS saldo_awal,
                    COALESCE(m.debet, 0)       AS debet,
                    COALESCE(m.kredit, 0)      AS kredit,
                    COALESCE(sa.saldo_awal, 0) + COALESCE(m.debet, 0) - COALESCE(m.kredit, 0) AS saldo_akhir
                FROM stock_list sl
                LEFT JOIN saldo_awal sa
                    ON  sa.idbarang   = sl.idbarang
                    AND sa.idlocation = sl.idlocation
                    AND sa.batch      = sl.batch
                    AND sa.cabang     = sl.cabang
                    AND sa.idbranch   = sl.idbranch
                LEFT JOIN mutasi m
                    ON  m.idbarang   = sl.idbarang
                    AND m.idlocation = sl.idlocation
                    AND m.batch      = sl.batch
                    AND m.cabang     = sl.cabang
                    AND m.idbranch   = sl.idbranch
            ),

            /* detail per barang + gudang + batch */
            detail AS (
                SELECT
                    TRIM(f.idbarang)                      AS idbarang,
                    TRIM(mb.nmbarang)                     AS nmbarang,
                    f.batch                               AS batch,
                    /* expired date 0001-01-01 (default lama) dianggap kosong */
                    CASE WHEN bt.expired_date IS NULL OR bt.expired_date <= DATE '1900-01-01'
                         THEN ''::text
                         ELSE TO_CHAR(bt.expired_date, 'DD/MM/YYYY')
                    END                                   AS expdate,
                    TRIM(f.idlocation)                    AS idlocation,
                    TRIM(ml.nmlocation)                   AS nmlocation,
                    TRIM(mb.unit)                         AS unit,
                    COALESCE(f.saldo_awal, 0)             AS saldo_awal,
                    COALESCE(f.debet, 0)                  AS debet,
                    COALESCE(f.kredit, 0)                 AS kredit,
                    COALESCE(f.saldo_akhir, 0)            AS saldo_akhir,
                    TRIM(f.cabang)                        AS job_kode,
                    TRIM(b.nmbranch)                      AS namajob,
                    TRIM(mb.idgolonganbarang)             AS golongan,
                    TRIM(mb.idjenisproduk)                AS jenisproduk,
                    TRIM(mb.idkelompokbarang)             AS kelompok,
                    COALESCE(NULLIF(TRIM(pr.nmprincipal), ''), TRIM(mb.idprincipal), '') AS principal,
                    TRIM(mb.description)                  AS keteranganbarang,
                    TRIM(mb.nmbarang)                     AS bomdesc,
                    0                                     AS is_total
                FROM final f
                LEFT JOIN sc_mst.mbarang   mb ON TRIM(mb.idbarang)    = TRIM(f.idbarang)
                LEFT JOIN sc_mst.mlocation ml ON TRIM(ml.idlocation)  = TRIM(f.idlocation)
                LEFT JOIN sc_mst.principal pr ON TRIM(pr.idprincipal) = TRIM(mb.idprincipal)
                LEFT JOIN sc_mst.branchjob b  ON TRIM(b.idbranch)     = TRIM(f.idbranch)
                LEFT JOIN (
                    SELECT TRIM(b2.idbarang) AS idbarang, TRIM(b2.batch) AS batch,
                           MAX(b2.expired_date) AS expired_date
                    FROM sc_mst.batch b2
                    GROUP BY TRIM(b2.idbarang), TRIM(b2.batch)
                ) bt ON bt.idbarang = f.idbarang AND bt.batch = f.batch
                /* filter header (Excel-style) — diterapkan sebelum baris TOTAL dihitung */
                WHERE 1=1 {$filterSql}
            )

            /* detail + baris TOTAL per gudang (UNION), diurutkan per gudang */
            SELECT
                d.idbarang, d.nmbarang, d.batch, d.expdate,
                d.idlocation, d.nmlocation, d.unit,
                d.saldo_awal, d.debet, d.kredit, d.saldo_akhir,
                d.job_kode, d.namajob, d.golongan, d.jenisproduk, d.kelompok,
                d.principal, d.keteranganbarang, d.bomdesc,
                d.is_total
            FROM detail d

            UNION ALL

            SELECT
                'TOTAL'::varchar                      AS idbarang,
                ''::varchar                           AS nmbarang,
                ''::varchar                           AS batch,
                ''::text                              AS expdate,
                d.idlocation                          AS idlocation,
                MAX(d.nmlocation)                     AS nmlocation,
                ''::varchar                           AS unit,
                SUM(d.saldo_awal)                     AS saldo_awal,
                SUM(d.debet)                          AS debet,
                SUM(d.kredit)                         AS kredit,
                SUM(d.saldo_akhir)                    AS saldo_akhir,
                ''::varchar                           AS job_kode,
                ''::varchar                           AS namajob,
                ''::varchar                           AS golongan,
                ''::varchar                           AS jenisproduk,
                ''::varchar                           AS kelompok,
                ''::varchar                           AS principal,
                ''::varchar                           AS keteranganbarang,
                ''::varchar                           AS bomdesc,
                1                                     AS is_total
            FROM detail d
            GROUP BY d.idlocation

            ORDER BY
                idlocation, is_total, idbarang, batch";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanPosisiBrg()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        // Filter kolom (Excel-style header filter) dari tabel preview
        $allowed    = $this->posisiBrgFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bindBase = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryPosisiBrg($filterSql['sql']);

        $sqlCount  = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow  = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPosisiBrg()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) exit('Tanggal wajib diisi.');

        // Filter kolom (Excel-style) agar hasil Excel sama dengan preview
        $allowed    = $this->posisiBrgFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bind = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql  = $this->buildQueryPosisiBrg($filterSql['sql']);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Posisi Barang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN POSISI BARANG PER GUDANG & BATCH');
        $sheet->mergeCells('A1:S1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        /* info cetak (dipindah ke atas, karena total di bawah grid dihilangkan) */
        $sheet->setCellValue('A2', 'Tgl Cetak : ' . date('d/m/Y H:i:s')
            . '   Oleh : ' . trim((string) $this->session->get('nama')));
        $sheet->mergeCells('A2:S2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);

        $headers = [
            'Kode', 'Nama Barang', 'No.Batch', 'Expired Date',
            'Kode Gudang', 'Nama Gudang', 'Satuan',
            'Saldo Awal', 'Debet', 'Kredit', 'Saldo Akhir',
            'Job', 'Nama Job',
            'Golongan', 'Jenis Produk', 'Kelompok', 'Principal',
            'Keterangan Barang', 'BOM Deskripsi'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'S';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4;
        $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $isTotal = ((int) ($r['is_total'] ?? 0)) === 1;

            if ($isTotal) {
                /* baris summary per gudang (dari UNION di query) */
                $sheet->setCellValue('A' . $rowNum, 'TOTAL');
                $sheet->setCellValue('E' . $rowNum, $r['nmlocation']);
                $sheet->mergeCells('E' . $rowNum . ':F' . $rowNum);
                $sheet->setCellValue('H' . $rowNum, $r['saldo_awal']);
                $sheet->setCellValue('I' . $rowNum, $r['debet']);
                $sheet->setCellValue('J' . $rowNum, $r['kredit']);
                $sheet->setCellValue('K' . $rowNum, $r['saldo_akhir']);

                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->getFont()->setBold(true);
                $sheet->getStyle('A' . $rowNum . ':' . $lastCol . $rowNum)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFFF00');
                foreach (['H','I','J','K'] as $col) {
                    $sheet->getStyle($col . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
                }

                $rowNum++;
                continue;   // baris total tidak ikut dihitung ke grand total
            }

            $sheet->fromArray([
                $r['idbarang'], $r['nmbarang'], $r['batch'], $r['expdate'],
                $r['idlocation'], $r['nmlocation'], $r['unit'],
                $r['saldo_awal'], $r['debet'], $r['kredit'], $r['saldo_akhir'],
                $r['job_kode'], $r['namajob'],
                $r['golongan'], $r['jenisproduk'], $r['kelompok'], $r['principal'],
                $r['keteranganbarang'], $r['bomdesc']
            ], null, 'A' . $rowNum);

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['H','I','J','K'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_PosisiBarangPerGudang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }







    /* =========================================================
    LAPORAN PENERIMAAN BARANG (menu I.H.D.4)
    Sumber : sc_trx.pnm_brng_dtl (detail) + sc_trx.pnm_brng_mst (header)
    ========================================================= */
    public function pnmbrng()
    {
        $data = $this->commonData('I.H.D.4', 'I.H.D.4/01');
        $data['title']        = "Laporan Penerimaan Barang";
        $data['jenisLaporan'] = 'pnmbrng';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_pnmbrng', $data);
    }

    private function buildQueryPenerimaanBrg($filterSql = '')
    {
        $sql = "WITH RECURSIVE parameter AS (
                SELECT
                    ?::date  AS tanggal_awal,
                    ?::date  AS tanggal_akhir,
                    ?        AS cabang,
                    ?        AS idlocation,
                    ?        AS idbarang
            ),

            /* cabang terpilih + seluruh turunannya (parent = ALL) */
            cabang_filter AS (
                SELECT TRIM(b.idbranch) AS idbranch
                FROM sc_mst.branchjob b
                CROSS JOIN parameter p
                WHERE TRIM(COALESCE(p.cabang, '')) <> ''
                  AND ( TRIM(b.idbranch) = TRIM(p.cabang)
                     OR UPPER(TRIM(b.nmbranch)) = UPPER(TRIM(p.cabang)) )
                UNION
                SELECT TRIM(c.idbranch)
                FROM sc_mst.branchjob c
                JOIN cabang_filter f ON TRIM(c.induk) = f.idbranch
            ),

            /* expired date per barang + batch */
            batch_exp AS (
                SELECT TRIM(b2.idbarang) AS idbarang, TRIM(b2.batch) AS batch,
                       MAX(b2.expired_date) AS expired_date
                FROM sc_mst.batch b2
                GROUP BY TRIM(b2.idbarang), TRIM(b2.batch)
            )

            SELECT
                TRIM(d.docno)                       AS docno,
                REPLACE(TRIM(m.docdate), '-', '/')  AS tanggal,
                COALESCE(TRIM(m.description), '')   AS keterangan,
                TRIM(m.cabang)                      AS job_kode,
                COALESCE(TRIM(bj.nmbranch), '')     AS namajob,
                TRIM(d.idlocation)                  AS idlocation,
                COALESCE(TRIM(ml.nmlocation), '')   AS nmlocation,
                TRIM(d.idcostcenter)                AS idcostcenter,
                COALESCE(TRIM(cc.nmcostcenter), '') AS nmcostcenter,
                TRIM(d.idbarang)                    AS idbarang,
                COALESCE(TRIM(d.nmbarang), '')      AS nmbarang,
                COALESCE(d.qty, 0)                  AS qty,
                'D'::text                           AS dk,
                COALESCE(TRIM(d.unit), '')          AS unit,
                COALESCE(TRIM(d.batch), '')         AS batch,
                COALESCE(TO_CHAR(bx.expired_date, 'DD/MM/YYYY'), '') AS expdate,
                COALESCE(d.val, 0)                  AS price,
                COALESCE(d.valsum, 0)               AS nilai,
                COALESCE(NULLIF(TRIM(mg.nmgroup), ''), TRIM(mb.idgroup), '') AS groupbrg
            FROM sc_trx.pnm_brng_dtl d
            JOIN sc_trx.pnm_brng_mst m ON TRIM(m.docno) = TRIM(d.docno)
            CROSS JOIN parameter p
            LEFT JOIN sc_mst.mlocation ml  ON TRIM(ml.idlocation)   = TRIM(d.idlocation)
            LEFT JOIN sc_mst.costcenter cc ON TRIM(cc.idcostcenter) = TRIM(d.idcostcenter)
            LEFT JOIN sc_mst.mbarang mb    ON TRIM(mb.idbarang)     = TRIM(d.idbarang)
            LEFT JOIN sc_mst.mgroup mg     ON TRIM(mg.idgroup)      = TRIM(mb.idgroup)
            LEFT JOIN sc_mst.branchjob bj  ON TRIM(bj.idbranch)     = TRIM(m.cabang)
            LEFT JOIN batch_exp bx         ON bx.idbarang = TRIM(d.idbarang) AND bx.batch = TRIM(d.batch)
            WHERE (CASE WHEN TRIM(m.docdate) ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                        THEN TO_DATE(TRIM(m.docdate), 'DD-MM-YYYY') END)
                  BETWEEN p.tanggal_awal AND p.tanggal_akhir
              AND (TRIM(COALESCE(p.cabang, ''))     = '' OR TRIM(m.cabang)     IN (SELECT idbranch FROM cabang_filter))
              AND (TRIM(COALESCE(p.idlocation, '')) = '' OR TRIM(d.idlocation) = TRIM(p.idlocation))
              AND (TRIM(COALESCE(p.idbarang, ''))   = '' OR TRIM(d.idbarang)   = TRIM(p.idbarang))
              /* filter header (Excel-style) dari tabel preview */
              {$filterSql}
            ORDER BY
                (CASE WHEN TRIM(m.docdate) ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                      THEN TO_DATE(TRIM(m.docdate), 'DD-MM-YYYY') END),
                TRIM(m.docno), d.idurut";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanPenerimaanBrg()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        // Filter kolom (Excel-style header filter) dari tabel preview
        $allowed    = $this->penerimaanBrgFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bindBase = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryPenerimaanBrg($filterSql['sql']);

        $sqlCount  = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow  = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPenerimaanBrg()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) exit('Tanggal wajib diisi.');

        // Filter kolom (Excel-style) agar hasil Excel sama dengan preview
        $allowed    = $this->penerimaanBrgFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bind = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql  = $this->buildQueryPenerimaanBrg($filterSql['sql']);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Penerimaan Barang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN PENERIMAAN BARANG');
        $sheet->mergeCells('A1:R1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Tgl Cetak : ' . date('d/m/Y H:i:s')
            . '   Oleh : ' . trim((string) $this->session->get('nama')));
        $sheet->mergeCells('A2:R2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);

        $headers = [
            'No.Bukti', 'Tanggal', 'Keterangan', 'Kode Job',
            'Kode Gdg', 'Kode Bag', 'Gudang', 'Bagian',
            'Kode Bahan', 'Nama Bahan', 'Qty Bahan', 'DK', 'Satuan',
            'No.Batch', 'Expired Date', 'Price', 'Nilai', 'Group Brg'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'R';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum   = 4;
        $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['docno'], $r['tanggal'], $r['keterangan'], $r['job_kode'],
                $r['idlocation'], $r['idcostcenter'], $r['nmlocation'], $r['nmcostcenter'],
                $r['idbarang'], $r['nmbarang'], (float) $r['qty'], $r['dk'], $r['unit'],
                $r['batch'], $r['expdate'], (float) $r['price'], (float) $r['nilai'], $r['groupbrg']
            ], null, 'A' . $rowNum);

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['K', 'P', 'Q'] as $col) {
            // Format 2-4 desimal agar harga/nilai kecil (0,0001) tidak tampil 0,00
            // pada dokumen selisih konversi.
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00##');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_PenerimaanBarang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
    LAPORAN PEMAKAIAN BARANG (menu I.H.D.5)
    Sumber : sc_trx.pmk_brng_dtl (detail) + sc_trx.pmk_brng_mst (header)
    ========================================================= */
    public function pmkbrng()
    {
        $data = $this->commonData('I.H.D.5', 'I.H.D.5/01');
        $data['title']        = "Laporan Pemakaian Barang";
        $data['jenisLaporan'] = 'pmkbrng';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_pmkbrng', $data);
    }

    private function buildQueryPemakaianBrg($filterSql = '')
    {
        $sql = "WITH RECURSIVE parameter AS (
                SELECT
                    ?::date  AS tanggal_awal,
                    ?::date  AS tanggal_akhir,
                    ?        AS cabang,
                    ?        AS idlocation,
                    ?        AS idbarang
            ),

            /* cabang terpilih + seluruh turunannya (parent = ALL) */
            cabang_filter AS (
                SELECT TRIM(b.idbranch) AS idbranch
                FROM sc_mst.branchjob b
                CROSS JOIN parameter p
                WHERE TRIM(COALESCE(p.cabang, '')) <> ''
                  AND ( TRIM(b.idbranch) = TRIM(p.cabang)
                     OR UPPER(TRIM(b.nmbranch)) = UPPER(TRIM(p.cabang)) )
                UNION
                SELECT TRIM(c.idbranch)
                FROM sc_mst.branchjob c
                JOIN cabang_filter f ON TRIM(c.induk) = f.idbranch
            ),

            /* expired date per barang + batch */
            batch_exp AS (
                SELECT TRIM(b2.idbarang) AS idbarang, TRIM(b2.batch) AS batch,
                       MAX(b2.expired_date) AS expired_date
                FROM sc_mst.batch b2
                GROUP BY TRIM(b2.idbarang), TRIM(b2.batch)
            )

            SELECT
                TRIM(d.docno)                       AS docno,
                REPLACE(TRIM(m.docdate), '-', '/')  AS tanggal,
                COALESCE(TRIM(m.description), '')   AS keterangan,
                TRIM(m.cabang)                      AS job_kode,
                COALESCE(TRIM(bj.nmbranch), '')     AS namajob,
                TRIM(d.idlocation)                  AS idlocation,
                COALESCE(TRIM(ml.nmlocation), '')   AS nmlocation,
                TRIM(d.idcostcenter)                AS idcostcenter,
                COALESCE(NULLIF(TRIM(cc.nmcostcenter), ''), TRIM(d.nmcostcenter), '') AS nmcostcenter,
                TRIM(d.idbarang)                    AS idbarang,
                COALESCE(TRIM(d.nmbarang), '')      AS nmbarang,
                COALESCE(d.qty, 0)                  AS qty,
                'K'::text                           AS dk,
                COALESCE(TRIM(d.unit), '')          AS unit,
                COALESCE(TRIM(d.batch), '')         AS batch,
                COALESCE(TO_CHAR(bx.expired_date, 'DD/MM/YYYY'), '') AS expdate,
                COALESCE(d.val, 0)                  AS price,
                COALESCE(d.valsum, 0)               AS nilai,
                COALESCE(NULLIF(TRIM(mg.nmgroup), ''), TRIM(mb.idgroup), '') AS groupbrg
            FROM sc_trx.pmk_brng_dtl d
            JOIN sc_trx.pmk_brng_mst m ON TRIM(m.docno) = TRIM(d.docno)
            CROSS JOIN parameter p
            LEFT JOIN sc_mst.mlocation ml  ON TRIM(ml.idlocation)   = TRIM(d.idlocation)
            LEFT JOIN sc_mst.costcenter cc ON TRIM(cc.idcostcenter) = TRIM(d.idcostcenter)
            LEFT JOIN sc_mst.mbarang mb    ON TRIM(mb.idbarang)     = TRIM(d.idbarang)
            LEFT JOIN sc_mst.mgroup mg     ON TRIM(mg.idgroup)      = TRIM(mb.idgroup)
            LEFT JOIN sc_mst.branchjob bj  ON TRIM(bj.idbranch)     = TRIM(m.cabang)
            LEFT JOIN batch_exp bx         ON bx.idbarang = TRIM(d.idbarang) AND bx.batch = TRIM(d.batch)
            WHERE (CASE WHEN TRIM(m.docdate) ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                        THEN TO_DATE(TRIM(m.docdate), 'DD-MM-YYYY') END)
                  BETWEEN p.tanggal_awal AND p.tanggal_akhir
              AND (TRIM(COALESCE(p.cabang, ''))     = '' OR TRIM(m.cabang)     IN (SELECT idbranch FROM cabang_filter))
              AND (TRIM(COALESCE(p.idlocation, '')) = '' OR TRIM(d.idlocation) = TRIM(p.idlocation))
              AND (TRIM(COALESCE(p.idbarang, ''))   = '' OR TRIM(d.idbarang)   = TRIM(p.idbarang))
              /* filter header (Excel-style) dari tabel preview */
              {$filterSql}
            ORDER BY
                (CASE WHEN TRIM(m.docdate) ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                      THEN TO_DATE(TRIM(m.docdate), 'DD-MM-YYYY') END),
                TRIM(m.docno), d.idurut";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanPemakaianBrg()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        // Filter kolom (Excel-style header filter) dari tabel preview
        $allowed    = $this->pemakaianBrgFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bindBase = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryPemakaianBrg($filterSql['sql']);

        $sqlCount  = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow  = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status' => 'ok', 'data' => $rows,
            'page' => $page, 'perpage' => $perpage,
            'total' => $total, 'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPemakaianBrg()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) exit('Tanggal wajib diisi.');

        // Filter kolom (Excel-style) agar hasil Excel sama dengan preview
        $allowed    = $this->pemakaianBrgFilterColumns();
        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters);

        $bind = array_merge(
            [$tglAwal, $tglAkhir, $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql  = $this->buildQueryPemakaianBrg($filterSql['sql']);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Pemakaian Barang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN PEMAKAIAN BARANG');
        $sheet->mergeCells('A1:R1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Tgl Cetak : ' . date('d/m/Y H:i:s')
            . '   Oleh : ' . trim((string) $this->session->get('nama')));
        $sheet->mergeCells('A2:R2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);

        $headers = [
            'No.Bukti', 'Tanggal', 'Keterangan', 'Kode Job',
            'Kode Gdg', 'Kode Bag', 'Gudang', 'Bagian',
            'Kode Bahan', 'Nama Bahan', 'Qty Bahan', 'DK', 'Satuan',
            'No.Batch', 'Expired Date', 'Price', 'Nilai', 'Group Brg'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'R';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum   = 4;
        $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['docno'], $r['tanggal'], $r['keterangan'], $r['job_kode'],
                $r['idlocation'], $r['idcostcenter'], $r['nmlocation'], $r['nmcostcenter'],
                $r['idbarang'], $r['nmbarang'], (float) $r['qty'], $r['dk'], $r['unit'],
                $r['batch'], $r['expdate'], (float) $r['price'], (float) $r['nilai'], $r['groupbrg']
            ], null, 'A' . $rowNum);

            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['K', 'P', 'Q'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_PemakaianBarang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
       FILTER HEADER (EXCEL-STYLE) — HELPER BERSAMA
       ---------------------------------------------------------
       Dipakai oleh: Kartu Stock, Posisi Barang, Penerimaan Barang,
       dan Pemakaian Barang (pola sama dengan Analisa Mutasi / Buku
       Besar). Nilai filter dikirim frontend dalam bentuk JSON:
         { "idbarang": ["A001"], "qty_debet": ["0.000000"] }
       ========================================================= */

    /* Normalisasi filter kolom dari request (whitelist kolom + nilai unik) */
    private function parseColFilters(array $allowed, $raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) return [];
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            return [];
        }

        $result = [];
        foreach ($decoded as $col => $values) {
            if (!isset($allowed[$col]) || !is_array($values)) continue;
            $clean = [];
            foreach ($values as $v) {
                if (is_scalar($v)) $clean[] = (string) $v;
            }
            $clean = array_values(array_unique($clean));
            if (!empty($clean)) $result[$col] = $clean;
        }

        return $result;
    }

    /* Bangun potongan WHERE + bind filter kolom (opsional kecualikan 1 kolom) */
    private function buildColFilterSql(array $allowed, array $filters, $excludeColumn = null)
    {
        $sql   = '';
        $binds = [];

        foreach ($filters as $col => $values) {
            if ($excludeColumn !== null && $col === $excludeColumn) continue;
            if (!isset($allowed[$col]) || empty($values)) continue;

            $placeholders = implode(',', array_fill(0, count($values), '?'));
            $sql .= " AND {$allowed[$col]['expr']} IN ({$placeholders})";
            foreach ($values as $v) $binds[] = $v;
        }

        return ['sql' => $sql, 'binds' => $binds];
    }

    /* Rentang tanggal dari POST; null bila tidak valid */
    private function colFilterRentangTanggal()
    {
        $tglrange = $this->request->getPost('tglrange');
        if (empty($tglrange)) return null;

        $parts = explode(' - ', $tglrange);
        if (count($parts) != 2) return null;

        $awal  = date('Y-m-d', strtotime($parts[0]));
        $akhir = date('Y-m-d', strtotime($parts[1]));
        if (empty($awal) || empty($akhir)) return null;

        return [$awal, $akhir];
    }

    /* Response JSON daftar nilai DISTINCT satu kolom (maks 500) */
    private function colFilterOptionsResponse(array $allowed, $column, $sql, array $bind, $excludeTotalRows = false)
    {
        $alias = $allowed[$column]['alias'];
        $isNum = !empty($allowed[$column]['numeric']);

        $valExpr = $isNum
            ? "TRIM(COALESCE(CAST(CAST(q.{$alias} AS NUMERIC(30,6)) AS TEXT), ''))"
            : "TRIM(COALESCE(CAST(q.{$alias} AS TEXT), ''))";

        if ($isNum) {
            $orderBy = "ORDER BY NULLIF(val, '')::numeric";
        } elseif (!empty($allowed[$column]['date'])) {
            $fmt     = $allowed[$column]['date'];
            $orderBy = "ORDER BY CASE WHEN val = '' THEN NULL ELSE TO_DATE(val, '{$fmt}') END NULLS LAST";
        } else {
            $orderBy = "ORDER BY val";
        }

        $whereTotal = $excludeTotalRows ? "WHERE q.is_total = 0" : '';

        $sqlDistinct = "
            SELECT val FROM (
                SELECT DISTINCT {$valExpr} AS val
                FROM ({$sql}) q
                {$whereTotal}
            ) d
            {$orderBy}
            LIMIT 501";

        try {
            $rows = $this->db->query($sqlDistinct, $bind)->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Filter options ' . $column . ' gagal: ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memuat pilihan filter.',
            ]);
        }

        $options = [];
        foreach ($rows as $r) {
            $options[] = (string) ($r['val'] ?? '');
        }
        $truncated = count($options) > 500;
        if ($truncated) $options = array_slice($options, 0, 500);

        return $this->response->setJSON([
            'status'    => 'ok',
            'column'    => $column,
            'options'   => $options,
            'truncated' => $truncated,
        ]);
    }

    /* =========================================================
       FILTER HEADER GENERIK (EXCEL-STYLE) — LAPORAN LAIN
       ---------------------------------------------------------
       Dipakai laporan yang belum memiliki definisi kolom filter
       khusus. Filter bekerja pada LEVEL HASIL QUERY: SQL laporan
       yang sudah jadi dibungkus menjadi subquery (alias q),
       lalu kolom filter = nama alias pada baris JSON preview.

       Frontend mengirim:
         column     : nama kolom yang diminta daftar pilihannya
         colfilters : JSON { "kdprk": ["6110"], "currcode": ["IDR"] }
       ========================================================= */

    /* Nama kolom yang diminta daftar pilihannya ('' bila bukan permintaan opsi) */
    private function headerColFilterColumn()
    {
        return trim((string) ($this->request->getPost('column') ?? ''));
    }

    /* Normalisasi filter header: key harus identifier aman, value array scalar */
    private function parseHeaderColFilters($raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) return [];
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            return [];
        }

        $result = [];
        foreach ($decoded as $col => $values) {
            if (!is_string($col) || !preg_match('/^[a-z_][a-z0-9_]*$/i', $col)) continue;
            if (!is_array($values)) continue;

            $clean = [];
            foreach ($values as $v) {
                if (is_scalar($v)) $clean[] = (string) $v;
            }
            $clean = array_values(array_unique($clean));
            if (!empty($clean)) $result[$col] = $clean;
        }

        return $result;
    }

    /* Ekspresi nilai kolom yang dinormalisasi sebagai teks (dipakai filter & distinct) */
    private function headerColFilterValueExpr($col)
    {
        return "TRIM(COALESCE(CAST(q.{$col} AS TEXT), ''))";
    }

    /* Potongan WHERE filter header pada hasil query terbungkus (alias q) */
    private function buildHeaderColFilterSql(array $filters, $excludeColumn = null)
    {
        $sql   = '';
        $binds = [];

        foreach ($filters as $col => $values) {
            if ($excludeColumn !== null && $col === $excludeColumn) continue;
            if (empty($values)) continue;

            $placeholders = implode(',', array_fill(0, count($values), '?'));
            $sql .= ' AND ' . $this->headerColFilterValueExpr($col) . " IN ({$placeholders})";
            foreach ($values as $v) $binds[] = $v;
        }

        return ['sql' => $sql, 'binds' => $binds];
    }

    /* Bungkus SQL laporan dengan filter header.
       Mengembalikan Response bila request = minta daftar pilihan (dropdown),
       atau null bila bukan (SQL + bind dimodifikasi by reference). */
    private function applyHeaderColFilters(string &$sql, array &$bind)
    {
        $column  = $this->headerColFilterColumn();
        $filters = $this->parseHeaderColFilters($this->request->getPost('colfilters'));

        if ($column === '') {
            if (empty($filters)) return null;

            $where = $this->buildHeaderColFilterSql($filters);
            $sql   = "SELECT * FROM (\n{$sql}\n) q WHERE 1 = 1{$where['sql']}";
            $bind  = array_merge($bind, $where['binds']);

            return null;
        }

        return $this->headerColFilterOptionsResponse($sql, $bind, $column, $filters);
    }

    /* Variasi tanpa by-reference: mengembalikan ['sql' => .., 'binds' => ..].
       Bila request = minta daftar pilihan, $response diisi Response dan null dikembalikan. */
    private function headerColFilterApplyTo($sql, array $bind, &$response)
    {
        $response = null;

        $column  = $this->headerColFilterColumn();
        $filters = $this->parseHeaderColFilters($this->request->getPost('colfilters'));

        if ($column !== '') {
            $response = $this->headerColFilterOptionsResponse($sql, $bind, $column, $filters);
            return null;
        }

        if (empty($filters)) {
            return ['sql' => $sql, 'binds' => $bind];
        }

        $where = $this->buildHeaderColFilterSql($filters);

        return [
            'sql'   => "SELECT * FROM (\n{$sql}\n) q WHERE 1 = 1{$where['sql']}",
            'binds' => array_merge($bind, $where['binds']),
        ];
    }

    /* Response JSON daftar nilai DISTINCT satu kolom hasil laporan (maks 500) */
    private function headerColFilterOptionsResponse($sql, array $bind, $column, array $filters)
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $column)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kolom filter tidak valid.',
            ]);
        }

        /* Pastikan kolom benar ada pada hasil query (hindari error SQL) */
        $fields = [];
        try {
            $probe  = $this->db->query("SELECT * FROM (\n{$sql}\n) q LIMIT 0", $bind);
            $fields = $probe ? array_map('strtolower', $probe->getFieldNames()) : [];
        } catch (\Throwable $e) {
            $fields = [];
        }

        if (!in_array(strtolower($column), $fields, true)) {
            return $this->response->setJSON([
                'status'    => 'ok',
                'column'    => $column,
                'options'   => [],
                'truncated' => false,
            ]);
        }

        /* Nilai distinct kolom ini dihitung tanpa filter kolom itu sendiri */
        $where  = $this->buildHeaderColFilterSql($filters, $column);
        $expr   = $this->headerColFilterValueExpr($column);
        $bilang = '^[0-9]+(\.[0-9]+)?$';

        $sqlDistinct = "
            SELECT val FROM (
                SELECT DISTINCT {$expr} AS val
                FROM (\n{$sql}\n) q
                WHERE 1 = 1{$where['sql']}
            ) d
            ORDER BY CASE WHEN val ~ '{$bilang}' THEN 0 ELSE 1 END,
                     CASE WHEN val ~ '{$bilang}' THEN val::numeric END,
                     val
            LIMIT 501";

        try {
            $rows = $this->db->query($sqlDistinct, array_merge($bind, $where['binds']))->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Filter header options ' . $column . ' gagal: ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memuat pilihan filter.',
            ]);
        }

        $options = [];
        foreach ($rows as $r) {
            $options[] = (string) ($r['val'] ?? '');
        }
        $truncated = count($options) > 500;
        if ($truncated) $options = array_slice($options, 0, 500);

        return $this->response->setJSON([
            'status'    => 'ok',
            'column'    => $column,
            'options'   => $options,
            'truncated' => $truncated,
        ]);
    }

    /* =========================================================
       DEFINISI KOLOM FILTER PER LAPORAN
       ---------------------------------------------------------
       'expr'    : ekspresi SQL pada level detail (dipakai di WHERE)
       'alias'   : nama kolom hasil SELECT luar (dipakai distinct)
       'numeric' : true bila nilai dinormalisasi sebagai angka
       'date'    : format tanggal untuk ORDER BY distinct (opsional)
       ========================================================= */

    /* KARTU STOCK — 15 kolom data (kolom No tidak difilter) */
    private function kartuStockFilterColumns()
    {
        $num = function ($expr) {
            return "TRIM(COALESCE(CAST(CAST({$expr} AS NUMERIC(30,6)) AS TEXT), ''))";
        };

        return [
            'idlocation' => ['expr' => "TRIM(COALESCE(f.idlocation::text, ''))", 'alias' => 'idlocation', 'numeric' => false],
            'nmgudang'   => ['expr' => "TRIM(COALESCE(ml.nmlocation::text, ''))", 'alias' => 'nmgudang', 'numeric' => false],
            'idbarang'   => ['expr' => "TRIM(COALESCE(f.idbarang::text, ''))", 'alias' => 'idbarang', 'numeric' => false],
            'nmbarang'   => ['expr' => "TRIM(COALESCE(mb.nmbarang::text, ''))", 'alias' => 'nmbarang', 'numeric' => false],
            'unit'       => ['expr' => "TRIM(COALESCE(f.unit::text, ''))", 'alias' => 'unit', 'numeric' => false],
            'trxdate'    => ['expr' => "COALESCE(TO_CHAR(f.trxdate, 'DD/MM/YYYY'), '')", 'alias' => 'trxdate', 'numeric' => false, 'date' => 'DD/MM/YYYY'],
            'docno'      => ['expr' => "TRIM(COALESCE(f.docno::text, ''))", 'alias' => 'docno', 'numeric' => false],
            'keterangan' => ['expr' => "TRIM(COALESCE(f.keterangan::text, ''))", 'alias' => 'keterangan', 'numeric' => false],
            'qty_debet'  => ['expr' => $num('COALESCE(f.qty_in, 0)'), 'alias' => 'qty_debet', 'numeric' => true],
            'qty_kredit' => ['expr' => $num('COALESCE(f.qty_out, 0)'), 'alias' => 'qty_kredit', 'numeric' => true],
            'qty_saldo'  => ['expr' => $num('COALESCE(f.saldo_qty, 0)'), 'alias' => 'qty_saldo', 'numeric' => true],
            'job'        => ['expr' => "TRIM(COALESCE(ml.idbranchjob::text, ''))", 'alias' => 'job', 'numeric' => false],
            'principal'  => ['expr' => "TRIM(COALESCE(NULLIF(TRIM(pr.nmprincipal), ''), TRIM(mb.idprincipal), ''))", 'alias' => 'principal', 'numeric' => false],
            'batch'      => ['expr' => "TRIM(COALESCE(f.batch::text, ''))", 'alias' => 'batch', 'numeric' => false],
            'expdate'    => ['expr' => "COALESCE(TO_CHAR(bt.expired_date, 'DD/MM/YYYY'), '')", 'alias' => 'expdate', 'numeric' => false, 'date' => 'DD/MM/YYYY'],
        ];
    }

    /* POSISI BARANG — 19 kolom data (kolom No tidak difilter) */
    private function posisiBrgFilterColumns()
    {
        $num = function ($expr) {
            return "TRIM(COALESCE(CAST(CAST({$expr} AS NUMERIC(30,6)) AS TEXT), ''))";
        };

        $expdateExpr = "CASE WHEN bt.expired_date IS NULL OR bt.expired_date <= DATE '1900-01-01'"
                     . " THEN '' ELSE TO_CHAR(bt.expired_date, 'DD/MM/YYYY') END";

        return [
            'idbarang'         => ['expr' => "TRIM(COALESCE(f.idbarang::text, ''))", 'alias' => 'idbarang', 'numeric' => false],
            'nmbarang'         => ['expr' => "TRIM(COALESCE(mb.nmbarang::text, ''))", 'alias' => 'nmbarang', 'numeric' => false],
            'batch'            => ['expr' => "TRIM(COALESCE(f.batch::text, ''))", 'alias' => 'batch', 'numeric' => false],
            'expdate'          => ['expr' => $expdateExpr, 'alias' => 'expdate', 'numeric' => false, 'date' => 'DD/MM/YYYY'],
            'idlocation'       => ['expr' => "TRIM(COALESCE(f.idlocation::text, ''))", 'alias' => 'idlocation', 'numeric' => false],
            'nmlocation'       => ['expr' => "TRIM(COALESCE(ml.nmlocation::text, ''))", 'alias' => 'nmlocation', 'numeric' => false],
            'unit'             => ['expr' => "TRIM(COALESCE(mb.unit::text, ''))", 'alias' => 'unit', 'numeric' => false],
            'saldo_awal'       => ['expr' => $num('COALESCE(f.saldo_awal, 0)'), 'alias' => 'saldo_awal', 'numeric' => true],
            'debet'            => ['expr' => $num('COALESCE(f.debet, 0)'), 'alias' => 'debet', 'numeric' => true],
            'kredit'           => ['expr' => $num('COALESCE(f.kredit, 0)'), 'alias' => 'kredit', 'numeric' => true],
            'saldo_akhir'      => ['expr' => $num('COALESCE(f.saldo_akhir, 0)'), 'alias' => 'saldo_akhir', 'numeric' => true],
            'job_kode'         => ['expr' => "TRIM(COALESCE(f.cabang::text, ''))", 'alias' => 'job_kode', 'numeric' => false],
            'namajob'          => ['expr' => "TRIM(COALESCE(b.nmbranch::text, ''))", 'alias' => 'namajob', 'numeric' => false],
            'golongan'         => ['expr' => "TRIM(COALESCE(mb.idgolonganbarang::text, ''))", 'alias' => 'golongan', 'numeric' => false],
            'jenisproduk'      => ['expr' => "TRIM(COALESCE(mb.idjenisproduk::text, ''))", 'alias' => 'jenisproduk', 'numeric' => false],
            'kelompok'         => ['expr' => "TRIM(COALESCE(mb.idkelompokbarang::text, ''))", 'alias' => 'kelompok', 'numeric' => false],
            'principal'        => ['expr' => "TRIM(COALESCE(NULLIF(TRIM(pr.nmprincipal), ''), TRIM(mb.idprincipal), ''))", 'alias' => 'principal', 'numeric' => false],
            'keteranganbarang' => ['expr' => "TRIM(COALESCE(mb.description::text, ''))", 'alias' => 'keteranganbarang', 'numeric' => false],
            'bomdesc'          => ['expr' => "TRIM(COALESCE(mb.nmbarang::text, ''))", 'alias' => 'bomdesc', 'numeric' => false],
        ];
    }


    /* PENERIMAAN BARANG (I.H.D.4) — 18 kolom data */
    private function penerimaanBrgFilterColumns()
    {
        return $this->penerimaanPemakaianFilterColumns(
            'D',
            "COALESCE(TRIM(cc.nmcostcenter::text), '')"
        );
    }

    /* PEMAKAIAN BARANG (I.H.D.5) — 18 kolom data */
    private function pemakaianBrgFilterColumns()
    {
        return $this->penerimaanPemakaianFilterColumns(
            'K',
            "COALESCE(NULLIF(TRIM(cc.nmcostcenter), ''), TRIM(d.nmcostcenter), '')"
        );
    }

    /* Kolom filter bersama Penerimaan & Pemakaian Barang */
    private function penerimaanPemakaianFilterColumns($dk, $nmCostCenterExpr)
    {
        $num = function ($expr) {
            return "TRIM(COALESCE(CAST(CAST({$expr} AS NUMERIC(30,6)) AS TEXT), ''))";
        };

        return [
            'docno'        => ['expr' => "TRIM(COALESCE(d.docno::text, ''))", 'alias' => 'docno', 'numeric' => false],
            'tanggal'      => ['expr' => "REPLACE(TRIM(COALESCE(m.docdate::text, '')), '-', '/')", 'alias' => 'tanggal', 'numeric' => false, 'date' => 'DD/MM/YYYY'],
            'keterangan'   => ['expr' => "COALESCE(TRIM(m.description::text), '')", 'alias' => 'keterangan', 'numeric' => false],
            'job_kode'     => ['expr' => "TRIM(COALESCE(m.cabang::text, ''))", 'alias' => 'job_kode', 'numeric' => false],
            'idlocation'   => ['expr' => "TRIM(COALESCE(d.idlocation::text, ''))", 'alias' => 'idlocation', 'numeric' => false],
            'idcostcenter' => ['expr' => "TRIM(COALESCE(d.idcostcenter::text, ''))", 'alias' => 'idcostcenter', 'numeric' => false],
            'nmlocation'   => ['expr' => "COALESCE(TRIM(ml.nmlocation::text), '')", 'alias' => 'nmlocation', 'numeric' => false],
            'nmcostcenter' => ['expr' => $nmCostCenterExpr, 'alias' => 'nmcostcenter', 'numeric' => false],
            'idbarang'     => ['expr' => "TRIM(COALESCE(d.idbarang::text, ''))", 'alias' => 'idbarang', 'numeric' => false],
            'nmbarang'     => ['expr' => "COALESCE(TRIM(d.nmbarang::text), '')", 'alias' => 'nmbarang', 'numeric' => false],
            'qty'          => ['expr' => $num('COALESCE(d.qty, 0)'), 'alias' => 'qty', 'numeric' => true],
            'dk'           => ['expr' => "'{$dk}'::text", 'alias' => 'dk', 'numeric' => false],
            'unit'         => ['expr' => "COALESCE(TRIM(d.unit::text), '')", 'alias' => 'unit', 'numeric' => false],
            'batch'        => ['expr' => "COALESCE(TRIM(d.batch::text), '')", 'alias' => 'batch', 'numeric' => false],
            'expdate'      => ['expr' => "COALESCE(TO_CHAR(bx.expired_date, 'DD/MM/YYYY'), '')", 'alias' => 'expdate', 'numeric' => false, 'date' => 'DD/MM/YYYY'],
            'price'        => ['expr' => $num('COALESCE(d.val, 0)'), 'alias' => 'price', 'numeric' => true],
            'nilai'        => ['expr' => $num('COALESCE(d.valsum, 0)'), 'alias' => 'nilai', 'numeric' => true],
            'groupbrg'     => ['expr' => "COALESCE(NULLIF(TRIM(mg.nmgroup), ''), TRIM(mb.idgroup), '')", 'alias' => 'groupbrg', 'numeric' => false],
        ];
    }

    /* =========================================================
       FILTER OPTIONS (DISTINCT) — KARTU STOCK
       ========================================================= */
    public function filterOptionsLaporanKartuStock()
    {
        $allowed = $this->kartuStockFilterColumns();
        $column  = trim((string) ($this->request->getPost('column') ?? ''));

        if (!isset($allowed[$column])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Kolom filter tidak valid.']);
        }

        $tgl = $this->colFilterRentangTanggal();
        if ($tgl === null) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        // Nilai distinct kolom ini dihitung tanpa filter kolom itu sendiri
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters, $column);

        $bind = array_merge(
            [$tgl[0], $tgl[1], $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryKartuStock($filterSql['sql']);

        return $this->colFilterOptionsResponse($allowed, $column, $sql, $bind, true);
    }

    /* =========================================================
       FILTER OPTIONS (DISTINCT) — POSISI BARANG
       ========================================================= */
    public function filterOptionsLaporanPosisiBrg()
    {
        $allowed = $this->posisiBrgFilterColumns();
        $column  = trim((string) ($this->request->getPost('column') ?? ''));

        if (!isset($allowed[$column])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Kolom filter tidak valid.']);
        }

        $tgl = $this->colFilterRentangTanggal();
        if ($tgl === null) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters, $column);

        $bind = array_merge(
            [$tgl[0], $tgl[1], $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryPosisiBrg($filterSql['sql']);

        return $this->colFilterOptionsResponse($allowed, $column, $sql, $bind, true);
    }

    /* =========================================================
       FILTER OPTIONS (DISTINCT) — PENERIMAAN BARANG
       ========================================================= */
    public function filterOptionsLaporanPenerimaanBrg()
    {
        $allowed = $this->penerimaanBrgFilterColumns();
        $column  = trim((string) ($this->request->getPost('column') ?? ''));

        if (!isset($allowed[$column])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Kolom filter tidak valid.']);
        }

        $tgl = $this->colFilterRentangTanggal();
        if ($tgl === null) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        // Nilai distinct kolom ini dihitung tanpa filter kolom itu sendiri
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters, $column);

        $bind = array_merge(
            [$tgl[0], $tgl[1], $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryPenerimaanBrg($filterSql['sql']);

        return $this->colFilterOptionsResponse($allowed, $column, $sql, $bind);
    }

    /* =========================================================
       FILTER OPTIONS (DISTINCT) — PEMAKAIAN BARANG
       ========================================================= */
    public function filterOptionsLaporanPemakaianBrg()
    {
        $allowed = $this->pemakaianBrgFilterColumns();
        $column  = trim((string) ($this->request->getPost('column') ?? ''));

        if (!isset($allowed[$column])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Kolom filter tidak valid.']);
        }

        $tgl = $this->colFilterRentangTanggal();
        if ($tgl === null) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        $cabang     = $this->request->getPost('cabang');
        $idlocation = $this->request->getPost('idlocation');
        $idbarang   = $this->request->getPost('idbarang');

        $colFilters = $this->parseColFilters($allowed, $this->request->getPost('colfilters'));
        $filterSql  = $this->buildColFilterSql($allowed, $colFilters, $column);

        $bind = array_merge(
            [$tgl[0], $tgl[1], $cabang ?: null, $idlocation ?: null, $idbarang ?: null],
            $filterSql['binds']
        );
        $sql = $this->buildQueryPemakaianBrg($filterSql['sql']);

        return $this->colFilterOptionsResponse($allowed, $column, $sql, $bind);
    }

    /* =========================================================
    LAPORAN POSISI HUTANG
    ========================================================= */
    public function posisihutang()
    {
        /* Sumber hutang: Daftar Hutang (sc_trx.ap_hd + sc_trx.ap_allocation) */
        $data = $this->commonData();
        $data['title']        = "Laporan Posisi Hutang";
        $data['jenisLaporan'] = 'posisihutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_posisihutang', $data);
    }

    /* =========================================================
       LAPORAN POSISI HUTANG (ERP / AP POSITION)
       ---------------------------------------------------------
       Sumber data sama dengan menu Daftar Hutang (AP outstanding):
       1. sc_trx.ap_hd
          Nota hutang supplier hasil sinkronisasi GRNREC (LPB diterima)
          dan import saldo awal AP (OPENING_AP). Status aktif = 'A'.
       2. sc_trx.ap_allocation
          Pelunasan hutang per nota dari buku keluar bank (status 'A'),
          dipakai sebagai sisi DEBET.
       3. sc_mst.currency.phutang
          Akun AP per mata uang (sama dengan konfigurasi posting GRNREC).
       4. sc_trx.lpb
          Tanggal LPB, no faktur, jatuh tempo dan cabang.

       Saldo normal hutang = KREDIT, sehingga :
          Saldo Akhir = Saldo Awal + Kredit - Debet

       Data ditampilkan per supplier dari nota terbaru yang masih
       outstanding (jumlah nota, tgl nota terakhir, jatuh tempo terdekat).
    ========================================================= */
    private function ctePosisiHutang()
    {
        return "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           ?::date AS tgl_akhir,
                           ?       AS cabang,
                           ?       AS kdprk,
                           ?       AS kdsupplier
                ),

                /* ---------- 1. NOTA HUTANG DARI DAFTAR HUTANG ---------- */
                nota_base AS (
                    SELECT
                        TRIM(h.ap_uniqueid)                          AS ap_uniqueid,
                        TRIM(h.source_docno)                         AS nobukti,
                        TRIM(h.kdsupplier)                           AS kdsupplier,
                        COALESCE(NULLIF(TRIM(h.nsupplier), ''),
                                 NULLIF(TRIM(s.nmsupplier), ''), '') AS nmsupplier,
                        /* COA hutang = akun AP per mata uang (currency.phutang) */
                        TRIM(COALESCE(cur.phutang, ''))              AS idcoa,
                        h.docdate                                    AS tgl_nota,
                        COALESCE(
                            h.duedate,
                            (h.docdate
                                + (COALESCE(lp.jthtempo, 30) || ' day')::interval)::date
                        )                                            AS tgl_jt,
                        lp.docdate                                   AS tgl_lpb,
                        COALESCE(TRIM(lp.nofaktur), '')              AS nofaktur,
                        COALESCE(lp.jthtempo, 30)                    AS jthtempo,
                        COALESCE(h.nilai_hutang, 0)                  AS nilai_nota,
                        COALESCE(
                            NULLIF(TRIM(lp.cabang), ''),
                            (SELECT TRIM(ch.cabang)
                             FROM sc_trx.jurnal_hd ch
                             WHERE TRIM(ch.docno) = TRIM(h.source_docno)
                             ORDER BY ch.trxdate DESC, ch.id DESC
                             LIMIT 1),
                            ''
                        )                                            AS cabang
                    FROM sc_trx.ap_hd h
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(h.source_docno)
                    LEFT JOIN sc_mst.mstsupplier s
                        ON TRIM(s.kdsupplier) = TRIM(h.kdsupplier)
                    LEFT JOIN sc_mst.currency cur
                        ON TRIM(cur.currcode) = TRIM(COALESCE(h.currcode, ''))
                    WHERE TRIM(h.status) = 'A'
                ),

                /* ---------- 2. FILTER PERIODE / CABANG / COA / SUPPLIER ---------- */
                nota AS (
                    SELECT n.*
                    FROM nota_base n
                    CROSS JOIN parameter p
                    WHERE n.tgl_nota <= p.tgl_akhir
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR n.cabang = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR n.idcoa = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR n.kdsupplier = TRIM(p.kdsupplier))
                ),


                /* ---------- 3. PEMBAYARAN HUTANG (AP ALLOCATION) ----------
                   Pelunasan per nota (buku keluar bank, status 'A') s/d tgl_akhir,
                   dipisah sebelum periode (saldo awal) dan dalam periode (debet). */
                bayar AS (
                    SELECT
                        TRIM(a.ap_uniqueid)                             AS ap_uniqueid,
                        SUM(CASE WHEN a.payment_date < p.tgl_awal
                                 THEN a.nilai_alokasi ELSE 0 END)      AS bayar_lalu,
                        SUM(CASE WHEN a.payment_date >= p.tgl_awal
                                  AND a.payment_date <= p.tgl_akhir
                                 THEN a.nilai_alokasi ELSE 0 END)      AS bayar_periode
                    FROM sc_trx.ap_allocation a
                    CROSS JOIN parameter p
                    WHERE TRIM(a.status) = 'A'
                      AND (a.payment_date IS NULL OR a.payment_date <= p.tgl_akhir)
                    GROUP BY TRIM(a.ap_uniqueid)
                ),

                /* ---------- 4. SALDO PER NOTA ---------- */
                hitung AS (
                    SELECT
                        n.*,
                        CASE WHEN n.tgl_nota <  p.tgl_awal
                             THEN n.nilai_nota ELSE 0 END               AS nota_lalu,
                        CASE WHEN n.tgl_nota >= p.tgl_awal
                             THEN n.nilai_nota ELSE 0 END               AS nota_periode,
                        COALESCE(b.bayar_lalu, 0)                       AS bayar_lalu,
                        COALESCE(b.bayar_periode, 0)                    AS bayar_periode,
                        n.nilai_nota - COALESCE(b.bayar_lalu, 0)
                                     - COALESCE(b.bayar_periode, 0)     AS sisa
                    FROM nota n
                    CROSS JOIN parameter p
                    LEFT JOIN bayar b
                        ON b.ap_uniqueid = n.ap_uniqueid
                )";

    }

    /* Rekap posisi hutang per perkiraan + supplier (preview & sheet 1 Excel) */
    private function buildQueryPosisiHutang()
    {
        $sql = $this->ctePosisiHutang() . ",

                /* ---------- 5. REKAP POSISI PER PERKIRAAN + SUPPLIER ---------- */
                rekap AS (
                    SELECT
                        h.idcoa,
                        h.kdsupplier,
                        MAX(h.nmsupplier)                                AS nmsupplier,
                        COUNT(*) FILTER (WHERE h.sisa > 0.005)           AS jml_nota,
                        MAX(h.tgl_nota) FILTER (WHERE h.sisa > 0.005)    AS tgl_nota_terakhir,
                        MIN(h.tgl_jt)   FILTER (WHERE h.sisa > 0.005)    AS tgl_jt_terdekat,
                        SUM(h.nota_lalu) - SUM(h.bayar_lalu)             AS saldo_awal,
                        SUM(h.bayar_periode)                             AS debet,
                        SUM(h.nota_periode)                              AS kredit,
                        SUM(h.nota_lalu) - SUM(h.bayar_lalu)
                            + SUM(h.nota_periode) - SUM(h.bayar_periode) AS saldo_akhir
                    FROM hitung h
                    GROUP BY h.idcoa, h.kdsupplier
                ),

                hasil AS (
                    SELECT
                        r.idcoa,
                        r.kdsupplier,
                        r.nmsupplier,
                        r.jml_nota,
                        r.tgl_nota_terakhir,
                        r.tgl_jt_terdekat,
                        r.saldo_awal,
                        r.debet,
                        r.kredit,
                        r.saldo_akhir
                    FROM rekap r
                )

                SELECT
                    TRIM(h.idcoa)                               AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                 AS nmprk,
                    TRIM(h.kdsupplier)                          AS kdsupplier,
                    COALESCE(NULLIF(TRIM(s.nmsupplier), ''),
                             NULLIF(TRIM(h.nmsupplier), ''), '') AS nmsupplier,
                    COALESCE(h.jml_nota, 0)                     AS jml_nota,
                    h.tgl_nota_terakhir,
                    h.tgl_jt_terdekat,
                    COALESCE(h.saldo_awal, 0)                   AS saldo_awal,
                    COALESCE(h.debet, 0)                        AS debet,
                    COALESCE(h.kredit, 0)                       AS kredit,
                    COALESCE(h.saldo_akhir, 0)                  AS saldo_akhir
                FROM hasil h
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(h.idcoa)
                LEFT JOIN sc_mst.mstsupplier s
                    ON TRIM(s.kdsupplier) = TRIM(h.kdsupplier)
                WHERE h.saldo_awal <> 0
                   OR h.debet <> 0
                   OR h.kredit <> 0
                   OR h.saldo_akhir <> 0
                ORDER BY h.idcoa, h.kdsupplier";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Detail hutang per buku LPB (dipakai sheet 2 pada cetak Excel) */
    private function buildQueryPosisiHutangDetail()
    {
        $sql = $this->ctePosisiHutang() . "

                SELECT
                    TRIM(h.idcoa)                               AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                 AS nmprk,
                    TRIM(h.kdsupplier)                          AS kdsupplier,
                    COALESCE(NULLIF(TRIM(s.nmsupplier), ''),
                             NULLIF(TRIM(h.nmsupplier), ''), '') AS nmsupplier,
                    TRIM(h.nobukti)                             AS nobukti,
                    h.tgl_lpb                                   AS tgl_lpb,
                    TRIM(h.nofaktur)                            AS nofaktur,
                    COALESCE(h.jthtempo, 30)                    AS jthtempo,
                    h.tgl_jt                                    AS tgl_jt,
                    COALESCE(h.nilai_nota, 0)                   AS nilai_hutang,
                    COALESCE(h.bayar_lalu, 0)
                        + COALESCE(h.bayar_periode, 0)          AS nilai_pakai,
                    COALESCE(h.sisa, 0)                         AS sisa_hutang,
                    ((SELECT tgl_akhir FROM parameter)
                        - COALESCE(h.tgl_lpb, h.tgl_nota))      AS umur
                FROM hitung h
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(h.idcoa)
                LEFT JOIN sc_mst.mstsupplier s
                    ON TRIM(s.kdsupplier) = TRIM(h.kdsupplier)
                WHERE h.sisa <> 0
                ORDER BY h.kdsupplier, h.nobukti, h.idcoa";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanPosisiHutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdsupplier = trim((string) $this->request->getPost('kdsupplier'));

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Tanggal wajib diisi.']);
        }

        $bindBase = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdsupplier ?: null];

        $sql = $this->buildQueryPosisiHutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bindBase);
        if ($cfResp !== null) return $cfResp;

        // COUNT
        $sqlCount = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total    = (int) ($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        // DATA
        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows     = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPosisiHutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdsupplier = trim((string) $this->request->getPost('kdsupplier'));

        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (empty($tglAwal) || empty($tglAkhir)) exit('Tanggal wajib diisi.');

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdsupplier ?: null];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        // Filter header (Excel-style) — samakan dengan preview
        $bindAwal = $bind;
        $sqlPosisiHutang = $this->buildQueryPosisiHutang();
        $cfResp = $this->applyHeaderColFilters($sqlPosisiHutang, $bind);
        if ($cfResp !== null) return $cfResp;

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        $periode = date('d/m/Y', strtotime($tglAwal))
                 . ' s/d ' . date('d/m/Y', strtotime($tglAkhir));
        $infoFilter = 'Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Supplier : ' . ($kdsupplier !== '' ? $kdsupplier : 'SEMUA');

        /* ================= SHEET 1 : POSISI HUTANG ================= */
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Posisi Hutang');

        $sheet->setCellValue('A1', 'LAPORAN POSISI HUTANG');
        $sheet->mergeCells('A1:L1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periode);
        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:L3');
        $sheet->setCellValue('A4', 'Dicetak : ' . date('d/m/Y H:i:s')
            . '   |   Sumber : Daftar Hutang (AP outstanding) + pelunasan AP');
        $sheet->mergeCells('A4:L4');

        $headers = ['No', 'Kode Prk', 'Nama Prk', 'Kode Supplier', 'Nama Supplier',
            'Jml Nota', 'Tgl Nota Terakhir', 'Jatuh Tempo',
            'Saldo Awal', 'Debet', 'Kredit', 'Saldo Akhir'];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:L6')->getFont()->setBold(true);
        $sheet->getStyle('A6:L6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:L6')->getAlignment()
            ->setHorizontal('center')->setVertical('center');

        $query = $this->db->query($sqlPosisiHutang, $bind);
        if ($query === false) {
            log_message('error', 'Posisi Hutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;
        $coaKey = null;
        $coaNm  = '';
        $sub    = ['n' => 0, 'sa' => 0, 'd' => 0, 'k' => 0, 'akhir' => 0];
        $grand  = ['n' => 0, 'sa' => 0, 'd' => 0, 'k' => 0, 'akhir' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $rowCoa = trim((string) ($r['kdprk'] ?? ''));

            /* subtotal perkiraan sebelumnya */
            if ($coaKey !== null && $coaKey !== $rowCoa) {
                $sheet->fromArray(['', '', '', '', 'TOTAL ' . $coaKey . ' - ' . $coaNm,
                    $sub['n'], '', '', $sub['sa'], $sub['d'], $sub['k'], $sub['akhir']],
                    null, 'A' . $rowNum, true);
                $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF2F2F2');
                $rowNum++;
                $sub = ['n' => 0, 'sa' => 0, 'd' => 0, 'k' => 0, 'akhir' => 0];
            }

            $coaKey = $rowCoa;
            $coaNm  = trim((string) ($r['nmprk'] ?? ''));
            $no++;

            $jmlNota    = (int) ($r['jml_nota'] ?? 0);
            $tglNota    = !empty($r['tgl_nota_terakhir'])
                ? date('d/m/Y', strtotime($r['tgl_nota_terakhir'])) : '';
            $tglJt      = !empty($r['tgl_jt_terdekat'])
                ? date('d/m/Y', strtotime($r['tgl_jt_terdekat'])) : '';
            $saldoAwal  = (float) ($r['saldo_awal'] ?? 0);
            $debet      = (float) ($r['debet'] ?? 0);
            $kredit     = (float) ($r['kredit'] ?? 0);
            $saldoAkhir = (float) ($r['saldo_akhir'] ?? 0);

            $sheet->fromArray([$no, $rowCoa, $coaNm,
                trim((string) ($r['kdsupplier'] ?? '')),
                trim((string) ($r['nmsupplier'] ?? '')),
                $jmlNota, $tglNota, $tglJt,
                $saldoAwal, $debet, $kredit, $saldoAkhir], null, 'A' . $rowNum, true);

            $sub['n']       += $jmlNota;
            $sub['sa']      += $saldoAwal;
            $sub['d']       += $debet;
            $sub['k']       += $kredit;
            $sub['akhir']   += $saldoAkhir;
            $grand['n']     += $jmlNota;
            $grand['sa']    += $saldoAwal;
            $grand['d']     += $debet;
            $grand['k']     += $kredit;
            $grand['akhir'] += $saldoAkhir;

            $rowNum++;
        }

        /* subtotal perkiraan terakhir */
        if ($coaKey !== null) {
            $sheet->fromArray(['', '', '', '', 'TOTAL ' . $coaKey . ' - ' . $coaNm,
                $sub['n'], '', '', $sub['sa'], $sub['d'], $sub['k'], $sub['akhir']],
                null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFF2F2F2');
            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A7:L7');
            $rowNum = 8;
        } else {
            $sheet->fromArray(['', '', '', '', 'GRAND TOTAL',
                $grand['n'], '', '', $grand['sa'], $grand['d'], $grand['k'], $grand['akhir']],
                null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:L{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['I', 'J', 'K', 'L'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = ['A' => 6, 'B' => 14, 'C' => 34, 'D' => 16, 'E' => 34,
            'F' => 10, 'G' => 16, 'H' => 14, 'I' => 16, 'J' => 16,
            'K' => 16, 'L' => 16];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : DETAIL HUTANG PER LPB ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Detail Hutang');

        $sheet2->setCellValue('A1', 'DETAIL POSISI HUTANG PER NOTA');
        $sheet2->mergeCells('A1:N1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet2->setCellValue('A2', 'Periode : ' . $periode);
        $sheet2->mergeCells('A2:N2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:N3');

        $headers2 = ['No', 'No. Buku (LPB)', 'Tgl LPB', 'No. Faktur',
            'Kode Supplier', 'Nama Supplier', 'Kode Prk', 'Nama Prk',
            'Jth Tempo (Hari)', 'Tgl Jatuh Tempo', 'Nilai Hutang',
            'Sudah Dibayar', 'Sisa Hutang', 'Umur (Hari)'];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:N5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:N5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:N5')->getAlignment()
            ->setHorizontal('center')->setVertical('center');

        $query2 = $this->db->query($this->buildQueryPosisiHutangDetail(), $bindAwal);
        if ($query2 === false) {
            log_message('error', 'Posisi Hutang detail query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2   = 6;
        $no2    = 0;
        $tot2   = ['hutang' => 0, 'pakai' => 0, 'sisa' => 0];

        while ($d = $query2->getUnbufferedRow('array')) {
            $no2++;

            $tglLpb = !empty($d['tgl_lpb']) ? date('d/m/Y', strtotime($d['tgl_lpb'])) : '';
            $tglJt  = !empty($d['tgl_jt'])  ? date('d/m/Y', strtotime($d['tgl_jt']))  : '';

            $nilaiHutang = (float) ($d['nilai_hutang'] ?? 0);
            $nilaiPakai  = (float) ($d['nilai_pakai'] ?? 0);
            $sisa        = (float) ($d['sisa_hutang'] ?? 0);

            $sheet2->fromArray([$no2,
                trim((string) ($d['nobukti'] ?? '')),
                $tglLpb,
                trim((string) ($d['nofaktur'] ?? '')),
                trim((string) ($d['kdsupplier'] ?? '')),
                trim((string) ($d['nmsupplier'] ?? '')),
                trim((string) ($d['kdprk'] ?? '')),
                trim((string) ($d['nmprk'] ?? '')),
                (float) ($d['jthtempo'] ?? 0),
                $tglJt,
                $nilaiHutang,
                $nilaiPakai,
                $sisa,
                (int) ($d['umur'] ?? 0)
            ], null, 'A' . $row2, true);

            $tot2['hutang'] += $nilaiHutang;
            $tot2['pakai']  += $nilaiPakai;
            $tot2['sisa']   += $sisa;

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada hutang outstanding untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:N6');
            $row2 = 7;
        } else {
            $sheet2->fromArray(['', '', '', '', '', '', '', '', '', 'TOTAL',
                $tot2['hutang'], $tot2['pakai'], $tot2['sisa'], ''], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:N{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:N{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('K6:M' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $widths2 = ['A' => 6, 'B' => 22, 'C' => 13, 'D' => 18, 'E' => 16, 'F' => 30,
            'G' => 12, 'H' => 32, 'I' => 12, 'J' => 15, 'K' => 16, 'L' => 16,
            'M' => 16, 'N' => 10];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_PosisiHutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }




    /* =========================================================
    LAPORAN UMUR HUTANG (AP AGING)
    ========================================================= */
    public function umurhutang()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Umur Hutang";
        $data['jenisLaporan'] = 'umurhutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_umurhutang', $data);
    }

    /* =========================================================
       PEMBANTU LAPORAN UMUR HUTANG (AP AGING / REMINDER)
       ---------------------------------------------------------
       Sumber data (konsisten dengan Laporan Posisi Hutang):
       1. Jurnal hutang yang terbentuk saat LPB diterima
          (sc_trx.jurnal_dt/jurnal_hd, journal_type GRNREC,
           account_role 'AP', sisi KREDIT).
       2. Saldo awal hutang (sc_trx.transaction_dt, journal_type OPENAP).
       3. Pelunasan/pemakaian hutang per buku LPB
          (sc_trx.jurnal_hd_penggunaan: TTS / BKK / BKT), plus debet AP
          pada jurnal pelunasan bila buku belum ada di tabel pemakaian.
       4. Jatuh tempo: sc_trx.lpb.jthtempo / sc_mst.mstsupplier.jthtempo
          dan sc_trx.tterima_hd.tgljthtempo (bila tanda terima sudah ada).

       Aging dihitung terhadap TANGGAL CUT-OFF (tgl_akhir), bukan
       CURRENT_DATE, sehingga laporan bisa dipakai untuk periode lampau.
    ========================================================= */
    private function cteUmurHutang()
    {
        return "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           ?::date AS tgl_akhir,
                           ?       AS cabang,
                           ?       AS kdprk,
                           ?       AS kdsupplier,
                           ?::int  AS interval_hari,
                           UPPER(COALESCE(?, 'OUTSTANDING')) AS status_hutang
                ),

                /* ---------- 1. JURNAL HUTANG DARI LPB ---------- */
                jurnal_ap AS (
                    SELECT
                        TRIM(jd.idcoa)                              AS idcoa,
                        COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                 NULLIF(TRIM(td.kdsupplier), ''),
                                 NULLIF(TRIM(ph.kdsupplier), ''),
                                 '')                                AS kdsupplier,
                        COALESCE(NULLIF(TRIM(lp.nmsupplier), ''),
                                 NULLIF(TRIM(td.nsupplier), ''),
                                 NULLIF(TRIM(ph.nmsupplier), ''),
                                 '')                                AS nmsupplier,
                        TRIM(COALESCE(NULLIF(TRIM(jd.ref_docno), ''), jh.docno))
                                                                    AS nobukti,
                        jh.trxdate                                  AS tgl,
                        COALESCE(jd.kredit, 0)                      AS kredit,
                        TRIM(COALESCE(jh.cabang, ''))               AS cabang,
                        TRIM(COALESCE(jh.currcode, 'IDR'))          AS currcode,
                        COALESCE(NULLIF(jh.kurs, 0), 1)             AS kurs
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(jd.ref_docno)
                    LEFT JOIN sc_trx.pengeluarankb ph
                        ON TRIM(ph.docno) = TRIM(jh.docno)
                    LEFT JOIN sc_trx.transaction_dt td
                        ON td.uniqueid            = jd.source_uniqueid
                       AND TRIM(td.journal_type)  = 'GRNREC'
                    CROSS JOIN parameter p
                    WHERE TRIM(jd.account_role) = 'AP'
                      AND COALESCE(jd.kredit, 0) > 0
                      AND TRIM(jh.status) = 'POSTED'
                      AND TRIM(jd.status) = 'POSTED'
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                       NULLIF(TRIM(td.kdsupplier), ''),
                                       NULLIF(TRIM(ph.kdsupplier), ''),
                                       '') = TRIM(p.kdsupplier))
                ),


                /* ---------- 2. SALDO AWAL HUTANG (OPENAP) ---------- */
                saldo_awal_ap AS (
                    SELECT
                        TRIM(td.idcoa)         AS idcoa,
                        TRIM(td.kdsupplier)    AS kdsupplier,
                        TRIM(td.nsupplier)     AS nmsupplier,
                        TRIM(td.docno)         AS nobukti,
                        td.docdate             AS tgl,
                        COALESCE(td.kredit, 0) AS kredit,
                        TRIM(COALESCE(td.cabang, ''))      AS cabang,
                        TRIM(COALESCE(td.currcode, 'IDR')) AS currcode,
                        COALESCE(NULLIF(td.kurs, 0), 1)    AS kurs
                    FROM sc_trx.transaction_dt td
                    CROSS JOIN parameter p
                    WHERE TRIM(td.journal_type) = 'OPENAP'
                      AND COALESCE(td.kredit, 0) > 0
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(td.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(td.idcoa) = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR TRIM(td.kdsupplier) = TRIM(p.kdsupplier))
                ),

                hutang_line AS (
                    SELECT idcoa, kdsupplier, nmsupplier, nobukti, tgl, kredit,
                           cabang, currcode, kurs
                    FROM jurnal_ap
                    UNION ALL
                    SELECT idcoa, kdsupplier, nmsupplier, nobukti, tgl, kredit,
                           cabang, currcode, kurs
                    FROM saldo_awal_ap
                ),

                /* ---------- 3. HUTANG PER BUKU (LPB / OPENAP) ---------- */
                hutang_doc AS (
                    SELECT
                        h.idcoa,
                        h.kdsupplier,
                        MAX(h.nmsupplier) AS nmsupplier,
                        h.nobukti,
                        MIN(h.tgl)        AS tgl_hutang,
                        SUM(h.kredit)     AS nilai_hutang,
                        MAX(h.cabang)     AS cabang,
                        MAX(h.currcode)   AS currcode,
                        MAX(h.kurs)       AS kurs
                    FROM hutang_line h
                    CROSS JOIN parameter p
                    WHERE h.tgl <= p.tgl_akhir
                      AND (p.tgl_awal IS NULL OR h.tgl >= p.tgl_awal)
                    GROUP BY h.idcoa, h.kdsupplier, h.nobukti
                ),

                /* ---------- 4. PEMAKAIAN / PELUNASAN HUTANG ---------- */
                pemakaian_line AS (
                    SELECT
                        TRIM(u.noperkiraan)                       AS idcoa,
                        TRIM(u.nobukti)                           AS nobukti,
                        COALESCE(u.inputdate::date, CURRENT_DATE) AS tgl,
                        TRIM(COALESCE(u.docno, ''))               AS docno,
                        CASE WHEN UPPER(TRIM(COALESCE(u.dk, ''))) = 'K'
                             THEN - COALESCE(u.nilai, 0)
                             ELSE COALESCE(u.nilai, 0) END        AS nilai
                    FROM sc_trx.jurnal_hd_penggunaan u
                    WHERE COALESCE(TRIM(u.nobukti), '') <> ''
                      AND UPPER(TRIM(COALESCE(u.status, 'P')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                ),

                jurnal_debet AS (
                    SELECT
                        TRIM(jd.idcoa)        AS idcoa,
                        TRIM(jd.ref_docno)    AS nobukti,
                        jh.trxdate            AS tgl,
                        TRIM(jh.docno)        AS docno,
                        COALESCE(jd.debet, 0) AS nilai
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    CROSS JOIN parameter p
                    WHERE TRIM(jd.account_role) = 'AP'
                      AND COALESCE(jd.debet, 0) > 0
                      AND TRIM(jh.status) = 'POSTED'
                      AND TRIM(jd.status) = 'POSTED'
                      AND COALESCE(TRIM(jd.ref_docno), '') <> ''
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                ),

                pemakaian_gab AS (
                    SELECT idcoa, nobukti, tgl, docno, nilai FROM pemakaian_line
                    UNION ALL
                    SELECT d.idcoa, d.nobukti, d.tgl, d.docno, d.nilai
                    FROM jurnal_debet d
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM pemakaian_line u
                        WHERE u.nobukti = d.nobukti
                          AND u.idcoa   = d.idcoa
                    )
                ),


                bayar_doc AS (
                    SELECT
                        hd.idcoa,
                        hd.kdsupplier,
                        hd.nobukti,
                        SUM(u.nilai)   AS nilai_bayar,
                        MIN(u.tgl)     AS tgl_bayar,
                        STRING_AGG(DISTINCT NULLIF(TRIM(u.docno), ''), ', ')
                                       AS no_bukti
                    FROM pemakaian_gab u
                    INNER JOIN hutang_doc hd
                        ON hd.nobukti = u.nobukti
                       AND hd.idcoa   = u.idcoa
                    CROSS JOIN parameter p
                    WHERE u.tgl <= p.tgl_akhir
                    GROUP BY hd.idcoa, hd.kdsupplier, hd.nobukti
                ),

                /* ---------- 5. HITUNG AGING & STATUS ---------- */
                hitung AS (
                    SELECT
                        hd.idcoa,
                        hd.kdsupplier,
                        hd.nmsupplier,
                        hd.nobukti,
                        hd.cabang,
                        hd.currcode,
                        hd.kurs,
                        COALESCE(lp.docdate, hd.tgl_hutang)              AS tgl_doc,
                        COALESCE(TRIM(lp.nofaktur), '')                  AS nofaktur,
                        COALESCE(lp.jthtempo, ms.jthtempo, 30)           AS jthtempo,
                        (COALESCE(lp.docdate, hd.tgl_hutang)
                            + (COALESCE(lp.jthtempo, ms.jthtempo, 30) || ' day')::interval)::date
                                                                         AS tgl_jt_supplier,
                        COALESCE(th.tgljthtempo,
                            (COALESCE(lp.docdate, hd.tgl_hutang)
                                + (COALESCE(lp.jthtempo, ms.jthtempo, 30) || ' day')::interval)::date)
                                                                         AS tgl_jt,
                        COALESCE(NULLIF(TRIM(lp.alamatsupplier), ''),
                                 NULLIF(TRIM(ms.alamat), ''), '')        AS alamatsupplier,
                        COALESCE(NULLIF(TRIM(ms.cp), ''),
                                 NULLIF(TRIM(ms.phone), ''),
                                 NULLIF(TRIM(ms.email), ''), '')         AS kontak,
                        COALESCE(TRIM(lp.keterangan), '')                AS keterangan,
                        hd.nilai_hutang,
                        COALESCE(bd.nilai_bayar, 0)                      AS nilai_bayar,
                        COALESCE(bd.no_bukti, '')                        AS no_bukti,
                        bd.tgl_bayar,
                        (hd.nilai_hutang - COALESCE(bd.nilai_bayar, 0))  AS sisa,
                        p.tgl_akhir,
                        p.interval_hari,
                        p.status_hutang
                    FROM hutang_doc hd
                    CROSS JOIN parameter p
                    LEFT JOIN bayar_doc bd
                        ON bd.nobukti    = hd.nobukti
                       AND bd.idcoa      = hd.idcoa
                       AND bd.kdsupplier = hd.kdsupplier
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(hd.nobukti)
                    LEFT JOIN sc_mst.mstsupplier ms
                        ON TRIM(ms.kdsupplier) = TRIM(hd.kdsupplier)
                    LEFT JOIN sc_trx.tterima_hd th
                        ON TRIM(th.docno) = (
                            SELECT TRIM(td_inner.docno)
                            FROM sc_trx.tterima_dt td_inner
                            WHERE TRIM(td_inner.nobukti)     = TRIM(hd.nobukti)
                              AND TRIM(td_inner.noperkiraan) = TRIM(hd.idcoa)
                            LIMIT 1
                        )
                ),

                umur_doc AS (
                    SELECT h.*, (h.tgl_akhir - h.tgl_jt) AS umur
                    FROM hitung h
                )";
    }

    /* Detail umur hutang per buku (LPB / OPENAP) + status & bucket aging */
    private function buildQueryUmurHutang()
    {
        $sql = $this->cteUmurHutang() . "

                SELECT
                    TRIM(u.idcoa)                                       AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                         AS nmprk,
                    TRIM(u.kdsupplier)                                  AS kdsupplier,
                    COALESCE(NULLIF(TRIM(s.nmsupplier), ''),
                             NULLIF(TRIM(u.nmsupplier), ''), '')        AS nmsupplier,
                    TRIM(REPLACE(REPLACE(u.alamatsupplier, CHR(13), ' '), CHR(10), ' '))
                                                                        AS alamatsupplier,
                    TRIM(u.kontak)                                      AS kontak,
                    TRIM(u.nobukti)                                     AS nobukti,
                    u.tgl_doc                                           AS tgl_doc,
                    TRIM(u.nofaktur)                                    AS nofaktur,
                    TRIM(u.cabang)                                      AS cabang,
                    TRIM(u.currcode)                                    AS currcode,
                    u.kurs                                              AS kurs,
                    u.nilai_hutang                                      AS nilai_hutang,
                    u.nilai_bayar                                       AS nilai_bayar,
                    u.sisa                                              AS sisa,
                    CASE WHEN u.nilai_hutang > 0
                         THEN ROUND(u.nilai_bayar / u.nilai_hutang * 100, 2)
                         ELSE 0 END                                     AS progress,
                    u.jthtempo                                          AS jthtempo,
                    u.tgl_jt_supplier                                   AS tgl_jt_supplier,
                    u.tgl_jt                                            AS tgl_jt,
                    CASE WHEN u.sisa <= 0.005 THEN 'LUNAS'
                         WHEN u.nilai_bayar > 0 THEN 'SEBAGIAN'
                         ELSE 'BELUM BAYAR' END                         AS status_bayar,
                    CASE WHEN u.sisa <= 0.005 THEN 'LUNAS'
                         WHEN u.umur > 0 THEN 'TERLAMBAT ' || u.umur || ' HARI'
                         WHEN u.umur = 0 THEN 'JATUH TEMPO HARI INI'
                         ELSE 'BELUM JT' END                            AS status_jt,
                    CASE WHEN u.sisa <= 0.005 THEN 'SELESAI'
                         WHEN u.umur > u.interval_hari * 3 THEN 'KRITIS'
                         WHEN u.umur > 0 THEN 'TINGGI'
                         WHEN u.umur >= -7 THEN 'SEGERA'
                         ELSE 'AMAN' END                                AS prioritas,
                    u.umur                                              AS umur,
                    CASE WHEN u.sisa > 0 AND u.umur <= 0
                         THEN u.sisa ELSE 0 END                         AS belum_jt,
                    CASE WHEN u.sisa > 0 AND u.umur > 0
                              AND u.umur <= u.interval_hari
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_1,
                    CASE WHEN u.sisa > 0 AND u.umur > u.interval_hari
                              AND u.umur <= u.interval_hari * 2
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_2,
                    CASE WHEN u.sisa > 0 AND u.umur > u.interval_hari * 2
                              AND u.umur <= u.interval_hari * 3
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_3,
                    CASE WHEN u.sisa > 0 AND u.umur > u.interval_hari * 3
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_4,
                    TRIM(u.no_bukti)                                    AS no_bukti,
                    u.tgl_bayar                                         AS tgl_bayar,
                    TRIM(REPLACE(REPLACE(u.keterangan, CHR(13), ' '), CHR(10), ' '))
                                                                        AS keterangan
                FROM umur_doc u
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(u.idcoa)
                LEFT JOIN sc_mst.mstsupplier s
                    ON TRIM(s.kdsupplier) = TRIM(u.kdsupplier)
                WHERE u.status_hutang = 'SEMUA'
                   OR (u.status_hutang = 'LUNAS'  AND u.sisa <= 0.005)
                   OR (u.status_hutang NOT IN ('SEMUA', 'LUNAS') AND u.sisa > 0.005)
                ORDER BY CASE WHEN u.umur > 0 THEN 0 ELSE 1 END,
                         u.umur DESC, u.sisa DESC, u.kdsupplier";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan (KPI) umur hutang untuk preview & Excel */
    private function buildRingkasanUmurHutang($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                                    AS jml_buku,
                    SUM(CASE WHEN x.umur > 0 THEN 1 ELSE 0 END)                  AS jml_terlambat,
                    SUM(CASE WHEN x.sisa <= 0.005 THEN 1 ELSE 0 END)             AS jml_lunas,
                    SUM(x.nilai_hutang)                                          AS total_hutang,
                    SUM(x.nilai_bayar)                                           AS total_bayar,
                    SUM(x.sisa)                                                  AS total_sisa,
                    SUM(x.nilai_hutang * x.kurs)                                 AS total_hutang_idr,
                    SUM(x.nilai_bayar * x.kurs)                                  AS total_bayar_idr,
                    SUM(x.sisa * x.kurs)                                         AS total_sisa_idr,
                    SUM(CASE WHEN x.umur > 0 AND x.sisa > 0
                             THEN x.sisa ELSE 0 END)                             AS total_terlambat,
                    SUM(x.belum_jt)                                              AS total_belum_jt,
                    SUM(x.nilai_jt_1)                                            AS total_jt_1,
                    SUM(x.nilai_jt_2)                                            AS total_jt_2,
                    SUM(x.nilai_jt_3)                                            AS total_jt_3,
                    SUM(x.nilai_jt_4)                                            AS total_jt_4,
                    MAX(x.umur)                                                  AS umur_maks
                FROM (" . $sqlDetail . ") x";
    }

    /* Rekap umur hutang per supplier (sheet rekap / reminder Excel) */
    private function buildQueryUmurHutangRekapSupplier($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdsupplier)                                   AS kdsupplier,
                    COALESCE(NULLIF(TRIM(x.nmsupplier), ''), '')         AS nmsupplier,
                    COALESCE(MAX(TRIM(x.kontak)), '')                    AS kontak,
                    COUNT(*)                                             AS jml_buku,
                    SUM(x.nilai_hutang)                                  AS nilai_hutang,
                    SUM(x.nilai_bayar)                                   AS nilai_bayar,
                    SUM(x.sisa)                                          AS sisa,
                    SUM(CASE WHEN x.umur > 0 AND x.sisa > 0
                             THEN x.sisa ELSE 0 END)                     AS terlambat,
                    SUM(CASE WHEN x.umur > 0 THEN 1 ELSE 0 END)          AS jml_terlambat,
                    MAX(x.umur)                                          AS umur_maks
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdsupplier, x.nmsupplier
                ORDER BY MAX(x.umur) DESC, SUM(x.sisa) DESC";
    }

    /* Normalisasi hasil agregat menjadi angka untuk KPI / card */
    private function normalisasiRingkasanUmurHutang($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        $totalHutang = $f('total_hutang');
        $totalBayar  = $f('total_bayar');

        return [
            'jml_buku'         => $i('jml_buku'),
            'jml_terlambat'    => $i('jml_terlambat'),
            'jml_lunas'        => $i('jml_lunas'),
            'total_hutang'     => $totalHutang,
            'total_bayar'      => $totalBayar,
            'total_sisa'       => $f('total_sisa'),
            'total_hutang_idr' => $f('total_hutang_idr'),
            'total_bayar_idr'  => $f('total_bayar_idr'),
            'total_sisa_idr'   => $f('total_sisa_idr'),
            'total_terlambat'  => $f('total_terlambat'),
            'total_belum_jt'   => $f('total_belum_jt'),
            'total_jt_1'       => $f('total_jt_1'),
            'total_jt_2'       => $f('total_jt_2'),
            'total_jt_3'       => $f('total_jt_3'),
            'total_jt_4'       => $f('total_jt_4'),
            'umur_maks'        => $i('umur_maks'),
            'progress'         => $totalHutang > 0
                ? round($totalBayar / $totalHutang * 100, 2)
                : 0,
        ];
    }

    public function previewLaporanUmurHutang()
    {
        $tglrange     = $this->request->getPost('tglrange');
        $kdsupplier   = trim((string) $this->request->getPost('kdsupplier'));
        $kdprk        = trim((string) $this->request->getPost('kdprk'));
        $cabang       = trim((string) $this->request->getPost('cabang'));
        $interval     = (int) ($this->request->getPost('interval') ?: 30);
        if ($interval < 1) $interval = 30;
        $statusHutang = strtoupper(trim((string) $this->request->getPost('status_hutang')));
        if (!in_array($statusHutang, ['OUTSTANDING', 'LUNAS', 'SEMUA'], true)) {
            $statusHutang = 'OUTSTANDING';
        }

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        /* ---------- Parse tglrange (tanggal akhir = cut-off aging) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $bind = [
            $tglAwal, $tglAkhir,
            $cabang ?: null, $kdprk ?: null, $kdsupplier ?: null,
            $interval, $statusHutang,
        ];

        $sql   = $this->buildQueryUmurHutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanUmurHutang($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_buku'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanUmurHutang($rekap),
            'filter'     => [
                'tgl_awal'      => $tglAwal,
                'tgl_akhir'     => $tglAkhir,
                'cabang'        => $cabang,
                'kdsupplier'    => $kdsupplier,
                'kdprk'         => $kdprk,
                'interval'      => $interval,
                'status_hutang' => $statusHutang,
            ],
        ]);
    }

    public function downloadLaporanUmurHutang()
    {
        $tglrange     = $this->request->getPost('tglrange');
        $kdsupplier   = trim((string) $this->request->getPost('kdsupplier'));
        $kdprk        = trim((string) $this->request->getPost('kdprk'));
        $cabang       = trim((string) $this->request->getPost('cabang'));
        $interval     = (int) ($this->request->getPost('interval') ?: 30);
        if ($interval < 1) $interval = 30;
        $statusHutang = strtoupper(trim((string) $this->request->getPost('status_hutang')));
        if (!in_array($statusHutang, ['OUTSTANDING', 'LUNAS', 'SEMUA'], true)) {
            $statusHutang = 'OUTSTANDING';
        }

        /* ---------- Parse tglrange (tanggal akhir = cut-off aging) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $bind = [
            $tglAwal, $tglAkhir,
            $cabang ?: null, $kdprk ?: null, $kdsupplier ?: null,
            $interval, $statusHutang,
        ];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql   = $this->buildQueryUmurHutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi   = $this->normalisasiRingkasanUmurHutang(
            $this->db->query($this->buildRingkasanUmurHutang($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Umur Hutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAkhir));
        if (!empty($tglAwal)) {
            $periodeInfo = date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . $periodeInfo;
        } else {
            $periodeInfo = 's/d ' . $periodeInfo;
        }
        $infoFilter = 'Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Supplier : ' . ($kdsupplier !== '' ? $kdsupplier : 'SEMUA')
                    . '   |   Interval : ' . $interval . ' hari'
                    . '   |   Status : ' . $statusHutang;

        $sheet->setCellValue('A1', 'LAPORAN UMUR HUTANG (AP AGING & PROGRESS PEMBAYARAN)');
        $sheet->mergeCells('A1:AB1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periodeInfo . '   (aging dihitung s/d tanggal cut-off)');
        $sheet->mergeCells('A2:AB2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:AB3');
        $sheet->setCellValue('A4', 'Total Hutang : ' . number_format($kpi['total_hutang'], 2, ',', '.')
            . '   |   Sudah Dibayar : ' . number_format($kpi['total_bayar'], 2, ',', '.')
            . ' (' . number_format($kpi['progress'], 2, ',', '.') . '%)'
            . '   |   Sisa Hutang : ' . number_format($kpi['total_sisa'], 2, ',', '.')
            . '   |   Terlambat : ' . number_format($kpi['total_terlambat'], 2, ',', '.')
            . ' (' . $kpi['jml_terlambat'] . ' buku)'
            . '   |   Jumlah Buku : ' . $kpi['jml_buku']);
        $sheet->mergeCells('A4:AB4');
        $sheet->setCellValue('A5', 'Aging Sisa : Belum JT = ' . number_format($kpi['total_belum_jt'], 2, ',', '.')
            . '   |   JT 1 = ' . number_format($kpi['total_jt_1'], 2, ',', '.')
            . '   |   JT 2 = ' . number_format($kpi['total_jt_2'], 2, ',', '.')
            . '   |   JT 3 = ' . number_format($kpi['total_jt_3'], 2, ',', '.')
            . '   |   JT 4 = ' . number_format($kpi['total_jt_4'], 2, ',', '.'));
        $sheet->mergeCells('A5:AB5');
        $sheet->getStyle('A4:A5')->getFont()->setBold(true);

        $headers = [
            'No', 'No. Buku (LPB)', 'Tgl LPB', 'No. Faktur', 'Kode Supplier',
            'Nama Supplier', 'Alamat Supplier', 'Kode Prk', 'Nama Prk',
            'Mata Uang', 'Kurs', 'Nilai Hutang', 'Sudah Dibayar', 'Sisa Hutang',
            'Progress (%)', 'Tgl JT Supplier', 'Tgl JT', 'Status Bayar',
            'Status Jatuh Tempo', 'Umur (Hari)', 'Belum JT',
            'Nilai JT 1', 'Nilai JT 2', 'Nilai JT 3', 'Nilai JT 4',
            'No. TT / Bukti Bayar', 'Tgl TT / Bayar', 'Keterangan'
        ];
        $sheet->fromArray($headers, null, 'A7');
        $sheet->getStyle('A7:AB7')->getFont()->setBold(true);
        $sheet->getStyle('A7:AB7')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A7:AB7')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Umur Hutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 8;
        $no     = 0;
        $tot    = [
            'hutang' => 0, 'bayar' => 0, 'sisa' => 0,
            'belum_jt' => 0, 'jt1' => 0, 'jt2' => 0, 'jt3' => 0, 'jt4' => 0,
        ];

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;

            $tglLpb = !empty($r['tgl_doc']) ? date('d/m/Y', strtotime($r['tgl_doc'])) : '';
            $tglJts = !empty($r['tgl_jt_supplier']) ? date('d/m/Y', strtotime($r['tgl_jt_supplier'])) : '';
            $tglJt  = !empty($r['tgl_jt']) ? date('d/m/Y', strtotime($r['tgl_jt'])) : '';
            $tglTt  = !empty($r['tgl_bayar']) ? date('d/m/Y', strtotime($r['tgl_bayar'])) : '';

            $nilaiHutang = (float) ($r['nilai_hutang'] ?? 0);
            $nilaiBayar  = (float) ($r['nilai_bayar'] ?? 0);
            $sisa        = (float) ($r['sisa'] ?? 0);
            $belumJt     = (float) ($r['belum_jt'] ?? 0);
            $jt1         = (float) ($r['nilai_jt_1'] ?? 0);
            $jt2         = (float) ($r['nilai_jt_2'] ?? 0);
            $jt3         = (float) ($r['nilai_jt_3'] ?? 0);
            $jt4         = (float) ($r['nilai_jt_4'] ?? 0);

            $sheet->fromArray([
                $no,
                trim((string) ($r['nobukti'] ?? '')),
                $tglLpb,
                trim((string) ($r['nofaktur'] ?? '')),
                trim((string) ($r['kdsupplier'] ?? '')),
                trim((string) ($r['nmsupplier'] ?? '')),
                trim((string) ($r['alamatsupplier'] ?? '')),
                trim((string) ($r['kdprk'] ?? '')),
                trim((string) ($r['nmprk'] ?? '')),
                trim((string) ($r['currcode'] ?? '')),
                (float) ($r['kurs'] ?? 0),
                $nilaiHutang,
                $nilaiBayar,
                $sisa,
                (float) ($r['progress'] ?? 0),
                $tglJts,
                $tglJt,
                trim((string) ($r['status_bayar'] ?? '')),
                trim((string) ($r['status_jt'] ?? '')),
                (int) ($r['umur'] ?? 0),
                $belumJt, $jt1, $jt2, $jt3, $jt4,
                trim((string) ($r['no_bukti'] ?? '')),
                $tglTt,
                trim((string) ($r['keterangan'] ?? '')),
            ], null, 'A' . $rowNum, true);

            $tot['hutang']   += $nilaiHutang;
            $tot['bayar']    += $nilaiBayar;
            $tot['sisa']     += $sisa;
            $tot['belum_jt'] += $belumJt;
            $tot['jt1']      += $jt1;
            $tot['jt2']      += $jt2;
            $tot['jt3']      += $jt3;
            $tot['jt4']      += $jt4;

            /* baris terlambat diberi warna */
            if ($sisa > 0.005 && (int) ($r['umur'] ?? 0) > 0) {
                $sheet->getStyle("A{$rowNum}:AB{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            } elseif ($sisa <= 0.005) {
                $sheet->getStyle("A{$rowNum}:AB{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE8F5E9');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A8', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A8:AB8');
            $rowNum = 9;
        } else {
            $sheet->fromArray([
                '', '', '', '', '', '', '', '', 'TOTAL', '', '',
                $tot['hutang'], $tot['bayar'], $tot['sisa'],
                '', '', '', '', '', '',
                $tot['belum_jt'], $tot['jt1'], $tot['jt2'], $tot['jt3'], $tot['jt4'],
                '', '', '',
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:AB{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:AB{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 8;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['K', 'L', 'M', 'N', 'U', 'V', 'W', 'X', 'Y'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->getStyle("O{$firstData}:O{$lastData}")
            ->getNumberFormat()->setFormatCode('#,##0.00"%"');

        $widths = [
            'A' => 6, 'B' => 22, 'C' => 12, 'D' => 18, 'E' => 15, 'F' => 30, 'G' => 34,
            'H' => 12, 'I' => 30, 'J' => 9, 'K' => 12, 'L' => 16, 'M' => 16, 'N' => 16,
            'O' => 12, 'P' => 14, 'Q' => 14, 'R' => 14, 'S' => 22, 'T' => 11,
            'U' => 15, 'V' => 15, 'W' => 15, 'X' => 15, 'Y' => 15,
            'Z' => 24, 'AA' => 14, 'AB' => 30,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A8');

        /* ================= SHEET 2 : REKAP / REMINDER SUPPLIER ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Supplier');

        $sheet2->setCellValue('A1', 'REKAP UMUR HUTANG PER SUPPLIER (REMINDER)');
        $sheet2->mergeCells('A1:K1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet2->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet2->mergeCells('A2:K2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:K3');

        $headers2 = ['No', 'Kode Supplier', 'Nama Supplier', 'Kontak / CP',
            'Jumlah Buku', 'Nilai Hutang', 'Sudah Dibayar', 'Sisa Hutang',
            'Terlambat', 'Umur Maks (Hari)', 'Status'];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:K5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:K5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:K5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryUmurHutangRekapSupplier($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Umur Hutang rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2    = 6;
        $no2     = 0;
        $tot2    = ['hutang' => 0, 'bayar' => 0, 'sisa' => 0, 'terlambat' => 0, 'buku' => 0];

        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;

            $nilaiHutang = (float) ($s['nilai_hutang'] ?? 0);
            $nilaiBayar  = (float) ($s['nilai_bayar'] ?? 0);
            $sisa        = (float) ($s['sisa'] ?? 0);
            $terlambat   = (float) ($s['terlambat'] ?? 0);
            $umurMaks    = (int) ($s['umur_maks'] ?? 0);

            if ($sisa <= 0.005) {
                $status = 'LUNAS';
            } elseif ($terlambat > 0) {
                $status = 'TERLAMBAT ' . $umurMaks . ' HARI';
            } else {
                $status = 'BELUM JT';
            }

            $sheet2->fromArray([
                $no2,
                trim((string) ($s['kdsupplier'] ?? '')),
                trim((string) ($s['nmsupplier'] ?? '')),
                trim((string) ($s['kontak'] ?? '')),
                (int) ($s['jml_buku'] ?? 0),
                $nilaiHutang,
                $nilaiBayar,
                $sisa,
                $terlambat,
                $umurMaks,
                $status,
            ], null, 'A' . $row2, true);

            $tot2['buku']      += (int) ($s['jml_buku'] ?? 0);
            $tot2['hutang']    += $nilaiHutang;
            $tot2['bayar']     += $nilaiBayar;
            $tot2['sisa']      += $sisa;
            $tot2['terlambat'] += $terlambat;

            if ($terlambat > 0) {
                $sheet2->getStyle("A{$row2}:K{$row2}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            }

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:K6');
            $row2 = 7;
        } else {
            $sheet2->fromArray([
                '', '', '', 'TOTAL', $tot2['buku'],
                $tot2['hutang'], $tot2['bayar'], $tot2['sisa'],
                $tot2['terlambat'], '', '',
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:K{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:K{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('F6:I' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $widths2 = ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 28, 'E' => 12,
            'F' => 16, 'G' => 16, 'H' => 16, 'I' => 16, 'J' => 14, 'K' => 22];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_UmurHutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }












    /* =========================================================
    LAPORAN POSISI PIUTANG (AR POSITION)
    ========================================================= */
    public function posisipiutang()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Posisi Piutang";
        $data['jenisLaporan'] = 'posisipiutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_posisipiutang', $data);
    }

    private function buildQueryPosisiPiutang()
    {
        $sql = "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           ?::date AS tgl_akhir,
                           ?       AS cabang,
                           ?       AS kdprk,
                           ?       AS kdcustomer
                ),

                /* ---------- PERKIRAAN PIUTANG (AR) ----------
                   Sumber COA piutang = sc_mst.currency.ppiutang,
                   dipakai juga oleh modul penjualan & penerimaan KB. */
                ar_account AS (
                    SELECT DISTINCT TRIM(cu.ppiutang) AS idcoa
                    FROM sc_mst.currency cu
                    WHERE COALESCE(TRIM(cu.ppiutang), '') <> ''
                ),

                /* ---------- 1. BUKU BESAR AR (JURNAL POSTED) ----------
                   SALESX  : debit  AR (penjualan)
                   BANKIN  : kredit AR (penerimaan kas/bank)
                   JVGENL  : jurnal umum yang menyentuh akun AR
                   Jurnal CANCELLED tidak dihitung. */
                jurnal_ar AS (
                    SELECT
                        TRIM(jd.idcoa)                                  AS idcoa,
                        COALESCE(NULLIF(TRIM(jd.currcode), ''), 'IDR')  AS currcode,
                        /* jurnal_dt tidak menyimpan customer: ambil dari
                           dokumen sumber (penjualan / penerimaan KB) */
                        COALESCE(NULLIF(TRIM(pjd.kdcustomer), ''),
                                 NULLIF(TRIM(pjh.kdcustomer), ''),
                                 NULLIF(TRIM(kbh.kdcustomer), ''), '')  AS kdcustomer,
                        jh.trxdate                                      AS tgl,
                        COALESCE(jd.debet, 0)                           AS debet,
                        COALESCE(jd.kredit, 0)                          AS kredit,
                        TRIM(COALESCE(jh.cabang, ''))                   AS cabang
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    INNER JOIN ar_account aa
                        ON aa.idcoa = TRIM(jd.idcoa)
                    LEFT JOIN sc_trx.penjualan pjd
                        ON TRIM(pjd.docno) = TRIM(jd.ref_docno)
                    LEFT JOIN sc_trx.penjualan pjh
                        ON TRIM(pjh.docno) = TRIM(jh.docno)
                    LEFT JOIN sc_trx.penerimaankb kbh
                        ON TRIM(kbh.docno) = TRIM(jh.docno)
                    WHERE UPPER(TRIM(jh.status)) = 'POSTED'
                      AND UPPER(TRIM(jd.status)) = 'POSTED'
                ),
                /* ---------- 2. SALDO AWAL AR (OPENAR) ----------
                   Hasil Tools > Saldo Awal AR ditulis ke
                   sc_trx.transaction_dt (journal_type OPENAR). */
                saldo_awal_ar AS (
                    SELECT
                        TRIM(td.idcoa)                                  AS idcoa,
                        COALESCE(NULLIF(TRIM(td.currcode), ''), 'IDR')  AS currcode,
                        COALESCE(TRIM(td.kdcustomer), '')               AS kdcustomer,
                        td.docdate                                      AS tgl,
                        COALESCE(td.debet, 0)                           AS debet,
                        COALESCE(td.kredit, 0)                          AS kredit,
                        TRIM(COALESCE(td.cabang, ''))                   AS cabang
                    FROM sc_trx.transaction_dt td
                    INNER JOIN ar_account aa
                        ON aa.idcoa = TRIM(td.idcoa)
                    WHERE UPPER(TRIM(td.journal_type)) = 'OPENAR'
                      AND (COALESCE(td.debet, 0) <> 0 OR COALESCE(td.kredit, 0) <> 0)
                ),

                buku_ar AS (
                    SELECT idcoa, currcode, kdcustomer, tgl, debet, kredit, cabang FROM jurnal_ar
                    UNION ALL
                    SELECT idcoa, currcode, kdcustomer, tgl, debet, kredit, cabang FROM saldo_awal_ar
                ),
                /* ---------- 3. SALDO AWAL + MUTASI PERIODE ----------
                   Saldo normal piutang = DEBET, sehingga:
                   Saldo Akhir = Saldo Awal + Debet - Kredit */
                mutasi AS (
                    SELECT
                        b.idcoa,
                        b.currcode,
                        b.kdcustomer,
                        SUM(CASE WHEN b.tgl <  p.tgl_awal
                                 THEN b.debet - b.kredit ELSE 0 END) AS saldo_awal,
                        SUM(CASE WHEN b.tgl >= p.tgl_awal
                                  AND b.tgl <= p.tgl_akhir
                                 THEN b.debet ELSE 0 END)           AS debet,
                        SUM(CASE WHEN b.tgl >= p.tgl_awal
                                  AND b.tgl <= p.tgl_akhir
                                 THEN b.kredit ELSE 0 END)          AS kredit
                    FROM buku_ar b
                    CROSS JOIN parameter p
                    WHERE b.tgl <= p.tgl_akhir
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(b.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR b.idcoa = TRIM(p.kdprk))
                      AND (p.kdcustomer IS NULL OR TRIM(p.kdcustomer) = ''
                           OR b.kdcustomer = TRIM(p.kdcustomer))
                    GROUP BY b.idcoa, b.currcode, b.kdcustomer
                ),

                hasil AS (
                    SELECT
                        m.idcoa,
                        m.currcode,
                        m.kdcustomer,
                        m.saldo_awal,
                        m.debet,
                        m.kredit,
                        (m.saldo_awal + m.debet - m.kredit) AS saldo_akhir
                    FROM mutasi m
                )

                SELECT
                    TRIM(h.idcoa)               AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '') AS nmprk,
                    TRIM(h.currcode)            AS currcode,
                    TRIM(h.kdcustomer)          AS kdcustomer,
                    COALESCE(TRIM(cu.nmcustomer), '') AS nmcustomer,
                    COALESCE(h.saldo_awal, 0)   AS saldo_awal,
                    COALESCE(h.debet, 0)        AS debet,
                    COALESCE(h.kredit, 0)       AS kredit,
                    COALESCE(h.saldo_akhir, 0)  AS saldo_akhir
                FROM hasil h
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(h.idcoa)
                LEFT JOIN sc_mst.customer cu
                    ON TRIM(cu.kdcustomer) = TRIM(h.kdcustomer)
                WHERE h.saldo_awal <> 0
                   OR h.debet <> 0
                   OR h.kredit <> 0
                   OR h.saldo_akhir <> 0
                ORDER BY h.idcoa, h.currcode, h.kdcustomer";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanPosisiPiutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $kdprk      = $this->request->getPost('kdprk');
        $kdcustomer = $this->request->getPost('kdcustomer');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        // ---- Tanggal ----
        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal wajib diisi.',
            ]);
        }

        $bindBase = [
            $tglAwal,
            $tglAkhir,
            $cabang     ?: null,
            $kdprk      ?: null,
            $kdcustomer ?: null,
        ];

        $sql = $this->buildQueryPosisiPiutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bindBase);
        if ($cfResp !== null) return $cfResp;

        // ---- COUNT ----
        $sqlCount = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total    = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        // ---- DATA ----
        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanPosisiPiutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = $this->request->getPost('cabang');
        $kdprk      = $this->request->getPost('kdprk');
        $kdcustomer = $this->request->getPost('kdcustomer');

        // ---- Tanggal ----
        $tglAwal = $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }
        if (empty($tglAwal) || empty($tglAkhir)) {
            exit('Tanggal wajib diisi.');
        }

        $bind = [
            $tglAwal,
            $tglAkhir,
            $cabang     ?: null,
            $kdprk      ?: null,
            $kdcustomer ?: null,
        ];

        $sql = $this->buildQueryPosisiPiutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Posisi Piutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'LAPORAN POSISI PIUTANG');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // Header (No dihilangkan di Excel, nomor urut tidak perlu)
        $headers = [
            'Kode Prk', 'Nama Prk', 'Mata Uang',
            'Kode Customer', 'Nama Customer',
            'Saldo Awal', 'Debet', 'Kredit', 'Saldo Akhir'
        ];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:I3')->getFont()->setBold(true);
        $sheet->getStyle('A3:I3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum   = 4;
        $rowCount = 0;
        $lastCoa  = null;
        $subtotal = ['sa' => 0, 'd' => 0, 'k' => 0, 'akhir' => 0];
        $grand    = ['sa' => 0, 'd' => 0, 'k' => 0, 'akhir' => 0];

        while ($r = $query->getUnbufferedRow('array')) {

            // Ketika COA berubah → tulis TOTAL COA sebelumnya
            if ($lastCoa !== null && $lastCoa !== $r['kdprk']) {
                $sheet->fromArray(
                    ['TOTAL ' . $lastCoa, '', '', '', '',
                        $subtotal['sa'], $subtotal['d'], $subtotal['k'], $subtotal['akhir']],
                    null, 'A' . $rowNum
                );
                $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFont()->setBold(true);
                $rowNum++;
                $subtotal = ['sa' => 0, 'd' => 0, 'k' => 0, 'akhir' => 0];
            }

            $sheet->fromArray([
                $r['kdprk'],
                $r['nmprk'],
                $r['currcode'],
                $r['kdcustomer'],
                $r['nmcustomer'],
                $r['saldo_awal'],
                $r['debet'],
                $r['kredit'],
                $r['saldo_akhir'],
            ], null, 'A' . $rowNum);

            $subtotal['sa']    += (float)$r['saldo_awal'];
            $subtotal['d']     += (float)$r['debet'];
            $subtotal['k']     += (float)$r['kredit'];
            $subtotal['akhir'] += (float)$r['saldo_akhir'];

            $grand['sa']    += (float)$r['saldo_awal'];
            $grand['d']     += (float)$r['debet'];
            $grand['k']     += (float)$r['kredit'];
            $grand['akhir'] += (float)$r['saldo_akhir'];

            $lastCoa = $r['kdprk'];

            $rowNum++;
            $rowCount++;
        }

        // Total COA terakhir
        if ($lastCoa !== null) {
            $sheet->fromArray(
                ['TOTAL ' . $lastCoa, '', '', '', '',
                    $subtotal['sa'], $subtotal['d'], $subtotal['k'], $subtotal['akhir']],
                null, 'A' . $rowNum
            );
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFont()->setBold(true);
            $rowNum++;
        }

        // Grand total seluruh perkiraan piutang
        if ($rowCount > 0) {
            $sheet->fromArray(
                ['TOTAL KESELURUHAN', '', '', '', '',
                    $grand['sa'], $grand['d'], $grand['k'], $grand['akhir']],
                null, 'A' . $rowNum
            );
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data.');
            $sheet->mergeCells('A4:I4');
        }

        // Auto-width
        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        // Format angka: F=Saldo Awal, G=Debet, H=Kredit, I=Saldo Akhir
        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['F','G','H','I'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_PosisiPiutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
       BUKU PEMBANTU PIUTANG (AR SUBSIDIARY LEDGER)
       Menu : I.H.F.2 (sc_mst.menuprg -> report/trans/bukupiutang)
       ---------------------------------------------------------
       Sumber mutasi piutang sesuai jurnal accounting ERP:
       1. sc_trx.jurnal_hd + sc_trx.jurnal_dt status POSTED
          pada akun piutang (sc_mst.currency.ppiutang):
            SALESX -> DEBET  AR (penjualan)
            BANKIN -> KREDIT AR (penerimaan kas/bank)
            JVGENL -> jurnal umum yang menyentuh akun AR
       2. sc_trx.transaction_dt journal_type OPENAR
          (Tools > Saldo Awal AR) sebagai saldo awal.
       jurnal_dt tidak menyimpan customer, sehingga customer diambil
       dari dokumen sumber (penjualan / penerimaan kas/bank).
       Keterangan untuk transaksi penjualan (SALESX) diambil dari
       header penjualan (sc_trx.penjualan.keterangan), bukan dari
       transaction_dt / keterangan jurnal.
       Saldo normal piutang = DEBET:
          Saldo Berjalan = Saldo Awal + Debet - Kredit
       Yang ditampilkan di laporan hanya baris jenis PENJUALAN;
       mutasi lain (penerimaan / jurnal umum) dan baris saldo awal
       tetap dipakai untuk menghitung saldo berjalan.
    ========================================================= */
    public function bukupiutang()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.F.2 */
        $data = $this->commonData('I.H.F.2', 'I.H.F.2/01');
        $data['title']        = "Laporan Piutang";
        $data['jenisLaporan'] = 'bukupiutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_bukupiutang', $data);
    }

    private function cteBukuPiutang()
    {
        return "WITH parameter AS (
                    SELECT COALESCE(?::date, DATE '1900-01-01') AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE)      AS tgl_akhir,
                           ? AS cabang,
                           ? AS kdprk,
                           ? AS kdcustomer
                ),

                /* ---------- PERKIRAAN PIUTANG (AR) ---------- */
                ar_account AS (
                    SELECT DISTINCT TRIM(cu.ppiutang) AS idcoa
                    FROM sc_mst.currency cu
                    WHERE COALESCE(TRIM(cu.ppiutang), '') <> ''
                ),

                /* ---------- 1. MUTASI DARI JURNAL AR (POSTED) ---------- */
                jurnal_ar AS (
                    SELECT
                        TRIM(jd.idcoa)                                  AS idcoa,
                        COALESCE(NULLIF(TRIM(pjd.kdcustomer), ''),
                                 NULLIF(TRIM(pjh.kdcustomer), ''),
                                 NULLIF(TRIM(kbh.kdcustomer), ''), '')  AS kdcustomer,
                        COALESCE(NULLIF(TRIM(pjd.nmcustomer), ''),
                                 NULLIF(TRIM(pjh.nmcustomer), ''),
                                 NULLIF(TRIM(kbh.nmcustomer), ''), '')  AS nmcustomer,
                        TRIM(COALESCE(NULLIF(TRIM(jd.ref_docno), ''), jh.docno))
                                                                    AS bukti,
                        jh.trxdate                                      AS tgl,
                        CASE UPPER(TRIM(jh.journal_type))
                            WHEN 'SALESX' THEN 'PENJUALAN'
                            WHEN 'BANKIN' THEN 'PENERIMAAN'
                            WHEN 'JVGENL' THEN 'JURNAL UMUM'
                            ELSE UPPER(TRIM(jh.journal_type))
                        END                                             AS jenis,
                        CASE WHEN UPPER(TRIM(jh.journal_type)) = 'SALESX'
                             THEN TRIM(jh.docno)
                             ELSE COALESCE(TRIM(kf.nofaktur), '')
                        END                                             AS nofaktur,
                        CASE WHEN UPPER(TRIM(jh.journal_type)) = 'SALESX'
                             THEN COALESCE(NULLIF(TRIM(pjh.keterangan), ''),
                                           NULLIF(TRIM(pjd.keterangan), ''), '')
                             ELSE COALESCE(NULLIF(TRIM(jd.keterangan), ''),
                                           NULLIF(TRIM(kbh.keterangan), ''), '')
                        END                                             AS keterangan,
                        CASE WHEN COALESCE(pjd.docdate, pjh.docdate) IS NOT NULL
                             THEN (COALESCE(pjd.docdate, pjh.docdate)
                                   + (COALESCE(pjd.jthtempo, pjh.jthtempo, 0) || ' day')::interval)::date
                        END                                             AS tgl_jt,
                        TRIM(COALESCE(jh.cabang, ''))                   AS cabang,
                        TRIM(COALESCE(jd.currcode, jh.currcode, 'IDR')) AS currcode,
                        COALESCE(NULLIF(jd.kurs, 0), NULLIF(jh.kurs, 0), 1) AS kurs,
                        COALESCE(jd.debet, 0)                           AS debet,
                        COALESCE(jd.kredit, 0)                          AS kredit
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    INNER JOIN ar_account aa
                        ON aa.idcoa = TRIM(jd.idcoa)
                    LEFT JOIN sc_trx.penjualan pjd
                        ON TRIM(pjd.docno) = TRIM(jd.ref_docno)
                    LEFT JOIN sc_trx.penjualan pjh
                        ON TRIM(pjh.docno) = TRIM(jh.docno)
                    LEFT JOIN sc_trx.penerimaankb kbh
                        ON TRIM(kbh.docno) = TRIM(jh.docno)
                    LEFT JOIN (
                        SELECT TRIM(d.docno) AS docno,
                               STRING_AGG(DISTINCT TRIM(d.nobukti), ', ' ORDER BY TRIM(d.nobukti)) AS nofaktur
                        FROM sc_trx.penerimaankb_dtl d
                        WHERE COALESCE(TRIM(d.nobukti), '') <> ''
                          AND UPPER(TRIM(COALESCE(d.dk, ''))) IN ('KREDIT', 'K')
                        GROUP BY TRIM(d.docno)
                    ) kf ON TRIM(kf.docno) = TRIM(jh.docno)
                    CROSS JOIN parameter p
                    WHERE UPPER(TRIM(jh.status)) = 'POSTED'
                      AND UPPER(TRIM(jd.status)) = 'POSTED'
                      AND jh.trxdate <= p.tgl_akhir
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                      AND (p.kdcustomer IS NULL OR TRIM(p.kdcustomer) = ''
                           OR COALESCE(NULLIF(TRIM(pjd.kdcustomer), ''),
                                       NULLIF(TRIM(pjh.kdcustomer), ''),
                                       NULLIF(TRIM(kbh.kdcustomer), ''), '') = TRIM(p.kdcustomer))
                ),

                /* ---------- 2. SALDO AWAL AR (OPENAR) ---------- */
                openar AS (
                    SELECT
                        TRIM(td.idcoa)                                  AS idcoa,
                        TRIM(td.kdcustomer)                             AS kdcustomer,
                        COALESCE(TRIM(td.ncustomer), '')                AS nmcustomer,
                        TRIM(td.docno)                                  AS bukti,
                        td.docdate                                      AS tgl,
                        'SALDO AWAL'::varchar                           AS jenis,
                        ''::varchar                                     AS nofaktur,
                        COALESCE(NULLIF(TRIM(td.keterangan), ''),
                                 'Saldo awal piutang (OPENAR)')         AS keterangan,
                        NULL::date                                      AS tgl_jt,
                        TRIM(COALESCE(td.cabang, ''))                   AS cabang,
                        TRIM(COALESCE(td.currcode, 'IDR'))              AS currcode,
                        COALESCE(NULLIF(td.kurs, 0), 1)                 AS kurs,
                        COALESCE(td.debet, 0)                           AS debet,
                        COALESCE(td.kredit, 0)                          AS kredit
                    FROM sc_trx.transaction_dt td
                    INNER JOIN ar_account aa
                        ON aa.idcoa = TRIM(td.idcoa)
                    CROSS JOIN parameter p
                    WHERE UPPER(TRIM(td.journal_type)) = 'OPENAR'
                      AND (COALESCE(td.debet, 0) <> 0 OR COALESCE(td.kredit, 0) <> 0)
                      AND td.docdate <= p.tgl_akhir
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(td.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(td.idcoa) = TRIM(p.kdprk))
                      AND (p.kdcustomer IS NULL OR TRIM(p.kdcustomer) = ''
                           OR TRIM(td.kdcustomer) = TRIM(p.kdcustomer))
                ),

                mutasi_raw AS (
                    SELECT idcoa, kdcustomer, nmcustomer, bukti, tgl, jenis,
                           nofaktur, keterangan, tgl_jt, cabang, currcode, kurs,
                           debet, kredit
                    FROM jurnal_ar
                    UNION ALL
                    SELECT idcoa, kdcustomer, nmcustomer, bukti, tgl, jenis,
                           nofaktur, keterangan, tgl_jt, cabang, currcode, kurs,
                           debet, kredit
                    FROM openar
                ),

                /* satu baris per dokumen (beberapa baris jurnal digabung) */
                mutasi AS (
                    SELECT
                        m.idcoa,
                        m.kdcustomer,
                        MAX(m.nmcustomer) AS nmcustomer,
                        m.bukti,
                        m.tgl,
                        m.jenis,
                        m.nofaktur,
                        MAX(m.keterangan) AS keterangan,
                        MAX(m.tgl_jt)     AS tgl_jt,
                        MAX(m.cabang)     AS cabang,
                        m.currcode,
                        MAX(m.kurs)       AS kurs,
                        SUM(m.debet)      AS debet,
                        SUM(m.kredit)     AS kredit
                    FROM mutasi_raw m
                    GROUP BY m.idcoa, m.kdcustomer, m.bukti, m.tgl,
                             m.jenis, m.nofaktur, m.currcode
                ),
                kunci AS (
                    SELECT
                        m.idcoa,
                        m.kdcustomer,
                        m.currcode,
                        MAX(m.nmcustomer) AS nmcustomer,
                        MAX(m.kurs)       AS kurs,
                        MAX(m.cabang)     AS cabang
                    FROM mutasi m
                    GROUP BY m.idcoa, m.kdcustomer, m.currcode
                ),

                saldo_lalu AS (
                    SELECT
                        m.idcoa,
                        m.kdcustomer,
                        m.currcode,
                        SUM(m.debet - m.kredit) AS saldo
                    FROM mutasi m
                    CROSS JOIN parameter p
                    WHERE m.tgl < p.tgl_awal
                    GROUP BY m.idcoa, m.kdcustomer, m.currcode
                ),

                /* baris saldo awal + baris mutasi (running saldo) */
                baris AS (
                    SELECT
                        k.idcoa,
                        k.kdcustomer,
                        k.nmcustomer,
                        CASE WHEN p.tgl_awal <= DATE '1900-01-02' THEN NULL::date
                             ELSE p.tgl_awal END                 AS tgl,
                        NULL::date                               AS tgl_jt,
                        0                                        AS is_awal,
                        'SALDO AWAL'::varchar                    AS jenis,
                        ''::varchar                              AS bukti,
                        ''::varchar                              AS nofaktur,
                        'Saldo awal periode'::text               AS keterangan,
                        k.cabang, k.currcode, k.kurs,
                        0::numeric                               AS debet,
                        0::numeric                               AS kredit,
                        COALESCE(sl.saldo, 0)                    AS nilai_saldo,
                        0                                        AS urutan
                    FROM kunci k
                    CROSS JOIN parameter p
                    LEFT JOIN saldo_lalu sl
                        ON sl.idcoa = k.idcoa
                       AND sl.kdcustomer = k.kdcustomer
                       AND sl.currcode = k.currcode
                    UNION ALL
                    SELECT
                        m.idcoa,
                        m.kdcustomer,
                        m.nmcustomer,
                        m.tgl,
                        m.tgl_jt,
                        1                                        AS is_awal,
                        m.jenis,
                        m.bukti,
                        m.nofaktur,
                        m.keterangan,
                        m.cabang, m.currcode, m.kurs,
                        m.debet,
                        m.kredit,
                        (m.debet - m.kredit)                     AS nilai_saldo,
                        1                                        AS urutan
                    FROM mutasi m
                    CROSS JOIN parameter p
                    WHERE m.tgl >= p.tgl_awal
                ),

                final AS (
                    SELECT
                        b.*,
                        SUM(b.nilai_saldo) OVER (
                            PARTITION BY b.idcoa, b.kdcustomer, b.currcode
                            ORDER BY b.is_awal, b.tgl, b.urutan, b.bukti, b.jenis
                            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
                        ) AS saldo
                    FROM baris b
                )";
    }

    /* Detail buku pembantu piutang (saldo awal + mutasi + saldo berjalan) */
    private function buildQueryBukuPiutang()
    {
        $sql = $this->cteBukuPiutang() . "

                SELECT
                    TRIM(f.idcoa)                                AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                  AS nmprk,
                    TRIM(f.kdcustomer)                           AS kdcustomer,
                    COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                             NULLIF(TRIM(f.nmcustomer), ''), '') AS nmcustomer,
                    f.tgl                                        AS tgl,
                    f.is_awal                                    AS is_awal,
                    f.jenis                                      AS jenis,
                    TRIM(f.bukti)                                AS bukti,
                    TRIM(f.nofaktur)                             AS nofaktur,
                    TRIM(REPLACE(REPLACE(f.keterangan, CHR(13), ' '), CHR(10), ' '))
                                                                 AS keterangan,
                    TRIM(f.currcode)                             AS currcode,
                    f.kurs                                       AS kurs,
                    f.tgl_jt                                     AS tgl_jt,
                    f.debet                                      AS debet,
                    f.kredit                                     AS kredit,
                    f.saldo                                      AS saldo,
                    f.nilai_saldo                                AS mutasi_nilai,
                    TRIM(f.cabang)                               AS cabang
                FROM final f
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(f.idcoa)
                LEFT JOIN sc_mst.customer cu
                    ON TRIM(cu.kdcustomer) = TRIM(f.kdcustomer)
                /* laporan piutang hanya menampilkan mutasi PENJUALAN;
                   saldo berjalan tetap dihitung dari seluruh mutasi
                   (penjualan, penerimaan, jurnal umum, saldo awal) */
                WHERE (f.is_awal = 1 OR f.saldo <> 0)
                  AND TRIM(f.jenis) = 'PENJUALAN'
                ORDER BY f.kdcustomer, f.idcoa, f.currcode,
                         f.is_awal, f.tgl, f.bukti, f.jenis";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan (KPI) buku pembantu piutang */
    private function buildRingkasanBukuPiutang($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                                      AS jml_tampil,
                    COUNT(*) FILTER (WHERE x.is_awal = 1)                         AS jml_baris,
                    COUNT(DISTINCT x.kdcustomer)                                  AS jml_customer,
                    SUM(CASE WHEN x.is_awal = 0
                             THEN x.mutasi_nilai ELSE 0 END)                      AS total_saldo_awal,
                    SUM(x.debet)                                                  AS total_debet,
                    SUM(x.kredit)                                                 AS total_kredit,
                    SUM(x.mutasi_nilai)                                           AS total_saldo_akhir
                FROM (" . $sqlDetail . ") x";
    }

    /* Rekap buku pembantu per customer (sheet 2 Excel) */
    private function buildQueryBukuPiutangRekap($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdcustomer)                                    AS kdcustomer,
                    COALESCE(NULLIF(TRIM(x.nmcustomer), ''), '')          AS nmcustomer,
                    SUM(CASE WHEN x.is_awal = 0
                             THEN x.mutasi_nilai ELSE 0 END)               AS saldo_awal,
                    SUM(x.debet)                                          AS debet,
                    SUM(x.kredit)                                         AS kredit,
                    SUM(x.mutasi_nilai)                                    AS saldo_akhir,
                    COUNT(*) FILTER (WHERE x.is_awal = 1)                  AS jml_baris
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdcustomer, x.nmcustomer
                ORDER BY x.kdcustomer";
    }

    /* Normalisasi ringkasan menjadi angka */
    private function normalisasiRingkasanBukuPiutang($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_tampil'         => $i('jml_tampil'),
            'jml_baris'          => $i('jml_baris'),
            'jml_customer'       => $i('jml_customer'),
            'total_saldo_awal'   => $f('total_saldo_awal'),
            'total_debet'        => $f('total_debet'),
            'total_kredit'       => $f('total_kredit'),
            'total_saldo_akhir'  => $f('total_saldo_akhir'),
        ];
    }

    /* Periode laporan piutang mengikuti laporan hutang: format YYYYMM
       (default bulan berjalan s/d tanggal login). Fallback tglrange
       dd-mm-yyyy - dd-mm-yyyy tetap diterima untuk kompatibilitas. */
    private function parsePeriodeBukuPiutang()
    {
        return $this->parsePeriodeBukuHutang();
    }

    public function previewLaporanBukuPiutang()
    {
        [$tglAwal, $tglAkhir] = $this->parsePeriodeBukuPiutang();

        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        /* filter cabang/perkiraan/customer opsional;
           periode selalu terisi (default bulan berjalan) */

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null];

        $sql   = $this->buildQueryBukuPiutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanBukuPiutang($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_tampil'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanBukuPiutang($rekap),
            'filter'     => [
                'tgl_awal'   => $tglAwal,
                'tgl_akhir'  => $tglAkhir,
                'periode'    => substr($tglAwal, 0, 7),
                'cabang'     => $cabang,
                'kdprk'      => $kdprk,
                'kdcustomer' => $kdcustomer,
            ],
        ]);
    }


    public function downloadLaporanBukuPiutang()
    {
        [$tglAwal, $tglAkhir] = $this->parsePeriodeBukuPiutang();

        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryBukuPiutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanBukuPiutang(
            $this->db->query($this->buildRingkasanBukuPiutang($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku Pembantu Piutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAkhir));
        if (!empty($tglAwal)) {
            $periodeInfo = date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . $periodeInfo;
        } else {
            $periodeInfo = 's/d ' . $periodeInfo;
        }
        $infoFilter = 'Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Customer : ' . ($kdcustomer !== '' ? $kdcustomer : 'SEMUA');

        $sheet->setCellValue('A1', 'BUKU PEMBANTU PIUTANG (AR SUBSIDIARY LEDGER)');
        $sheet->mergeCells('A1:Q1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet->mergeCells('A2:Q2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:Q3');
        $sheet->setCellValue('A4', 'Saldo Awal : ' . number_format($kpi['total_saldo_awal'], 2, ',', '.')
            . '   |   Total Debet (Penjualan/Koreksi) : ' . number_format($kpi['total_debet'], 2, ',', '.')
            . '   |   Total Kredit (Penerimaan/Koreksi) : ' . number_format($kpi['total_kredit'], 2, ',', '.')
            . '   |   Saldo Akhir : ' . number_format($kpi['total_saldo_akhir'], 2, ',', '.')
            . '   |   Customer : ' . $kpi['jml_customer']
            . '   |   Baris Mutasi : ' . $kpi['jml_baris']);
        $sheet->mergeCells('A4:Q4');
        $sheet->getStyle('A4')->getFont()->setBold(true);

        $headers = [
            'No', 'Tanggal', 'Kode Customer', 'Nama Customer', 'Kode Prk', 'Nama Prk',
            'Jenis', 'No. Bukti', 'No. Faktur', 'Keterangan', 'Mata Uang', 'Kurs',
            'Tgl JT', 'Debet', 'Kredit', 'Saldo', 'Cabang'
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:Q6')->getFont()->setBold(true);
        $sheet->getStyle('A6:Q6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:Q6')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Buku Piutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;
        $tot    = ['debet' => 0, 'kredit' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;

            $tgl   = !empty($r['tgl']) ? date('d/m/Y', strtotime($r['tgl'])) : '';
            $tglJt = !empty($r['tgl_jt']) ? date('d/m/Y', strtotime($r['tgl_jt'])) : '';

            $debet  = (float) ($r['debet'] ?? 0);
            $kredit = (float) ($r['kredit'] ?? 0);
            $saldo  = (float) ($r['saldo'] ?? 0);

            $sheet->fromArray([
                $no,
                $tgl,
                trim((string) ($r['kdcustomer'] ?? '')),
                trim((string) ($r['nmcustomer'] ?? '')),
                trim((string) ($r['kdprk'] ?? '')),
                trim((string) ($r['nmprk'] ?? '')),
                trim((string) ($r['jenis'] ?? '')),
                trim((string) ($r['bukti'] ?? '')),
                trim((string) ($r['nofaktur'] ?? '')),
                trim((string) ($r['keterangan'] ?? '')),
                trim((string) ($r['currcode'] ?? '')),
                (float) ($r['kurs'] ?? 0),
                $tglJt,
                $debet,
                $kredit,
                $saldo,
                trim((string) ($r['cabang'] ?? '')),
            ], null, 'A' . $rowNum, true);

            $tot['debet']  += $debet;
            $tot['kredit'] += $kredit;

            /* pewarnaan: baris saldo awal & penerimaan */
            if ((int) ($r['is_awal'] ?? 1) === 0) {
                $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF2F2F2');
            } elseif (strtoupper(trim((string) ($r['jenis'] ?? ''))) === 'PENERIMAAN') {
                $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFE8F5E9');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A7:Q7');
            $rowNum = 8;
        } else {
            $sheet->fromArray([
                '', '', '', '', '', '', '', '', '', 'TOTAL', '', '', '',
                $tot['debet'], $tot['kredit'], $kpi['total_saldo_akhir'], '',
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['L', 'N', 'O', 'P'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 6, 'B' => 12, 'C' => 15, 'D' => 30, 'E' => 12, 'F' => 30,
            'G' => 12, 'H' => 20, 'I' => 18, 'J' => 38, 'K' => 9, 'L' => 12,
            'M' => 12, 'N' => 15, 'O' => 15, 'P' => 15, 'Q' => 10,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : REKAP PER CUSTOMER ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Customer');

        $sheet2->setCellValue('A1', 'REKAP BUKU PEMBANTU PIUTANG PER CUSTOMER');
        $sheet2->mergeCells('A1:H1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet2->mergeCells('A2:H2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:H3');

        $headers2 = ['No', 'Kode Customer', 'Nama Customer',
            'Saldo Awal', 'Debet (Penjualan/Koreksi)', 'Kredit (Penerimaan/Koreksi)',
            'Saldo Akhir', 'Baris Mutasi'];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:H5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:H5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:H5')->getAlignment()
            ->setHorizontal('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryBukuPiutangRekap($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Buku Piutang rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 6;
        $no2  = 0;
        $tot2 = ['awal' => 0, 'debet' => 0, 'kredit' => 0, 'akhir' => 0, 'baris' => 0];

        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;

            $saldoAwal  = (float) ($s['saldo_awal'] ?? 0);
            $debet      = (float) ($s['debet'] ?? 0);
            $kredit     = (float) ($s['kredit'] ?? 0);
            $saldoAkhir = (float) ($s['saldo_akhir'] ?? 0);
            $jmlBaris   = (int) ($s['jml_baris'] ?? 0);

            $sheet2->fromArray([
                $no2,
                trim((string) ($s['kdcustomer'] ?? '')),
                trim((string) ($s['nmcustomer'] ?? '')),
                $saldoAwal, $debet, $kredit, $saldoAkhir, $jmlBaris,
            ], null, 'A' . $row2, true);

            $tot2['awal']   += $saldoAwal;
            $tot2['debet']  += $debet;
            $tot2['kredit'] += $kredit;
            $tot2['akhir']  += $saldoAkhir;
            $tot2['baris']  += $jmlBaris;

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:H6');
            $row2 = 7;
        } else {
            $sheet2->fromArray([
                '', '', 'TOTAL',
                $tot2['awal'], $tot2['debet'], $tot2['kredit'], $tot2['akhir'], $tot2['baris'],
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:H{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:H{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('D6:G' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $widths2 = ['A' => 6, 'B' => 16, 'C' => 40, 'D' => 16,
            'E' => 18, 'F' => 20, 'G' => 16, 'H' => 13];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_BukuPembantuPiutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }






    /* =========================================================
    LAPORAN UMUR PIUTANG (AR AGING)
   ========================================================= */
    public function umurpiutang()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.F.4 */
        $data = $this->commonData('I.H.F.4', 'I.H.F.4/01');
        $data['title']        = "Laporan Umur Piutang";
        $data['jenisLaporan'] = 'umurpiutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_umurpiutang', $data);
    }

    private function cteUmurPiutang()
    {
        return "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE) AS tgl_akhir,
                           ? AS cabang,
                           ? AS kdprk,
                           ? AS kdcustomer,
                           ?::int AS interval_hari
                ),

                /* ---------- PERKIRAAN PIUTANG (AR) ---------- */
                ar_account AS (
                    SELECT DISTINCT TRIM(cu.ppiutang) AS idcoa
                    FROM sc_mst.currency cu
                    WHERE COALESCE(TRIM(cu.ppiutang), '') <> ''
                ),

                /* ---------- 1. PIUTANG PER INVOICE (FINAL + JURNAL SALESX POSTED) ---------- */
                invoice_ar AS (
                    SELECT
                        TRIM(p.docno)                               AS nobukti,
                        TRIM(cur.ppiutang)                          AS idcoa,
                        TRIM(p.kdcustomer)                          AS kdcustomer,
                        COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                                 NULLIF(TRIM(p.nmcustomer), ''), '') AS nmcustomer,
                        p.docdate                                   AS tgl_doc,
                        (p.docdate + (COALESCE(p.jthtempo, 30) || ' day')::interval)::date
                                                                    AS tgl_jt,
                        TRIM(COALESCE(p.cabang, ''))                AS cabang,
                        TRIM(COALESCE(p.kdsalesman, ''))            AS kdsalesman,
                        TRIM(COALESCE(p.keterangan, ''))            AS keterangan,
                        TRIM(COALESCE(p.currcode, 'IDR'))           AS currcode,
                        COALESCE(NULLIF(p.kurs, 0), 1)              AS kurs,
                        COALESCE(p.total, 0)                        AS nilai_piutang
                    FROM sc_trx.penjualan p
                    INNER JOIN sc_mst.currency cur
                        ON TRIM(cur.currcode) = TRIM(COALESCE(p.currcode, ''))
                    LEFT JOIN sc_mst.customer cu
                        ON TRIM(cu.kdcustomer) = TRIM(p.kdcustomer)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(COALESCE(p.status, ''))) IN ('F', 'P')
                      AND COALESCE(TRIM(cur.ppiutang), '') <> ''
                      AND p.docdate <= par.tgl_akhir
                      AND (par.tgl_awal IS NULL OR p.docdate >= par.tgl_awal)
                      AND (par.cabang IS NULL OR TRIM(par.cabang) = ''
                           OR TRIM(p.cabang) = TRIM(par.cabang))
                      AND (par.kdprk IS NULL OR TRIM(par.kdprk) = ''
                           OR TRIM(cur.ppiutang) = TRIM(par.kdprk))
                      AND (par.kdcustomer IS NULL OR TRIM(par.kdcustomer) = ''
                           OR TRIM(p.kdcustomer) = TRIM(par.kdcustomer))
                      AND EXISTS (
                          SELECT 1
                          FROM sc_trx.jurnal_hd jh
                          WHERE TRIM(jh.docno) = TRIM(p.docno)
                            AND UPPER(TRIM(jh.journal_type)) = 'SALESX'
                            AND UPPER(TRIM(jh.status)) = 'POSTED'
                      )
                ),
                /* ---------- 2. SALDO AWAL PIUTANG (OPENAR) ---------- */
                openar AS (
                    SELECT
                        TRIM(td.docno)                              AS nobukti,
                        TRIM(td.idcoa)                              AS idcoa,
                        TRIM(td.kdcustomer)                         AS kdcustomer,
                        COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                                 NULLIF(TRIM(td.ncustomer), ''), '') AS nmcustomer,
                        td.docdate                                  AS tgl_doc,
                        COALESCE(
                            CASE WHEN TRIM(COALESCE(td.keterangan, ''))
                                      ~ 'Tgl jatuh tempo: [0-9]{4}-[0-9]{2}-[0-9]{2}'
                                 THEN substring(TRIM(td.keterangan)
                                      from 'Tgl jatuh tempo: ([0-9]{4}-[0-9]{2}-[0-9]{2})')::date
                            END,
                            (td.docdate + 30)
                        )                                           AS tgl_jt,
                        TRIM(COALESCE(td.cabang, ''))               AS cabang,
                        ''::varchar                                 AS kdsalesman,
                        TRIM(COALESCE(td.keterangan, ''))           AS keterangan,
                        TRIM(COALESCE(td.currcode, 'IDR'))          AS currcode,
                        COALESCE(NULLIF(td.kurs, 0), 1)             AS kurs,
                        COALESCE(td.debet, 0)                       AS nilai_piutang
                    FROM sc_trx.transaction_dt td
                    INNER JOIN ar_account aa
                        ON aa.idcoa = TRIM(td.idcoa)
                    LEFT JOIN sc_mst.customer cu
                        ON TRIM(cu.kdcustomer) = TRIM(td.kdcustomer)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(td.journal_type)) = 'OPENAR'
                      AND COALESCE(td.debet, 0) > 0
                      AND td.docdate <= par.tgl_akhir
                      AND (par.tgl_awal IS NULL OR td.docdate >= par.tgl_awal)
                      AND (par.cabang IS NULL OR TRIM(par.cabang) = ''
                           OR TRIM(td.cabang) = TRIM(par.cabang))
                      AND (par.kdprk IS NULL OR TRIM(par.kdprk) = ''
                           OR TRIM(td.idcoa) = TRIM(par.kdprk))
                      AND (par.kdcustomer IS NULL OR TRIM(par.kdcustomer) = ''
                           OR TRIM(td.kdcustomer) = TRIM(par.kdcustomer))
                ),

                piutang_line AS (
                    SELECT nobukti, idcoa, kdcustomer, nmcustomer, tgl_doc, tgl_jt,
                           cabang, kdsalesman, keterangan, currcode, kurs, nilai_piutang
                    FROM invoice_ar
                    UNION ALL
                    SELECT nobukti, idcoa, kdcustomer, nmcustomer, tgl_doc, tgl_jt,
                           cabang, kdsalesman, keterangan, currcode, kurs, nilai_piutang
                    FROM openar
                ),
                piutang_doc AS (
                    SELECT
                        h.idcoa,
                        h.kdcustomer,
                        MAX(h.nmcustomer) AS nmcustomer,
                        h.nobukti,
                        MIN(h.tgl_doc)    AS tgl_doc,
                        MAX(h.tgl_jt)     AS tgl_jt,
                        MAX(h.cabang)     AS cabang,
                        MAX(h.kdsalesman) AS kdsalesman,
                        MAX(h.keterangan) AS keterangan,
                        MAX(h.currcode)   AS currcode,
                        MAX(h.kurs)       AS kurs,
                        SUM(h.nilai_piutang) AS nilai_piutang
                    FROM piutang_line h
                    GROUP BY h.idcoa, h.kdcustomer, h.nobukti
                ),

                /* ---------- 3. PENERIMAAN PIUTANG (ALOKASI INVOICE) ---------- */
                terima_doc AS (
                    SELECT
                        TRIM(d.nobukti)             AS nobukti,
                        SUM(COALESCE(d.nilai, 0))   AS nilai_terima
                    FROM sc_trx.penerimaankb_dtl d
                    INNER JOIN sc_trx.penerimaankb kb
                        ON TRIM(kb.docno) = TRIM(d.docno)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(COALESCE(d.dk, ''))) IN ('KREDIT', 'K')
                      AND UPPER(TRIM(COALESCE(d.status, ''))) IN ('F', 'P')
                      AND UPPER(TRIM(COALESCE(kb.status, '')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                      AND COALESCE(TRIM(d.nobukti), '') <> ''
                      AND COALESCE(
                              CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                        ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                   THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                              END,
                              kb.inputdate::date
                          ) <= par.tgl_akhir
                    GROUP BY TRIM(d.nobukti)
                ),

                /* ---------- 4. SISA & UMUR ---------- */
                hitung AS (
                    SELECT
                        pd.idcoa,
                        pd.kdcustomer,
                        pd.nmcustomer,
                        pd.nobukti,
                        pd.tgl_doc,
                        pd.tgl_jt,
                        pd.cabang,
                        pd.kdsalesman,
                        pd.keterangan,
                        pd.currcode,
                        pd.kurs,
                        pd.nilai_piutang,
                        COALESCE(td.nilai_terima, 0) AS nilai_bayar,
                        (pd.nilai_piutang - COALESCE(td.nilai_terima, 0)) AS sisa,
                        par.tgl_akhir,
                        par.interval_hari
                    FROM piutang_doc pd
                    CROSS JOIN parameter par
                    LEFT JOIN terima_doc td
                        ON td.nobukti = pd.nobukti
                ),

                umur_doc AS (
                    SELECT h.*, (h.tgl_akhir - h.tgl_jt) AS umur
                    FROM hitung h
                )";
    }

    /* Detail umur piutang per invoice + bucket aging */
    private function buildQueryUmurPiutang()
    {
        $sql = $this->cteUmurPiutang() . "

                SELECT
                    TRIM(u.nobukti)                                     AS docno,
                    TRIM(u.kdcustomer)                                  AS kdcustomer,
                    COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                             NULLIF(TRIM(u.nmcustomer), ''), '')        AS nmcustomer,
                    TRIM(u.idcoa)                                       AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                         AS nmprk,
                    u.tgl_doc                                           AS docdate,
                    u.tgl_jt                                            AS tgljt,
                    'D'::varchar                                        AS dk,
                    TRIM(REPLACE(REPLACE(u.keterangan, CHR(13), ' '), CHR(10), ' '))
                                                                        AS keterangan,
                    TRIM(u.currcode)                                    AS currcode,
                    u.kurs                                              AS kurs,
                    u.sisa                                              AS nilai,
                    CASE WHEN u.sisa > 0 AND u.umur <= 0
                         THEN u.sisa ELSE 0 END                         AS nilai_belum_jt,
                    CASE WHEN u.sisa > 0 AND u.umur > 0
                              AND u.umur <= u.interval_hari
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_1,
                    CASE WHEN u.sisa > 0 AND u.umur > u.interval_hari
                              AND u.umur <= u.interval_hari * 2
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_2,
                    CASE WHEN u.sisa > 0 AND u.umur > u.interval_hari * 2
                              AND u.umur <= u.interval_hari * 3
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_3,
                    CASE WHEN u.sisa > 0 AND u.umur > u.interval_hari * 3
                         THEN u.sisa ELSE 0 END                         AS nilai_jt_4,
                    u.umur                                              AS umur,
                    TRIM(u.cabang)                                      AS kodejob,
                    COALESCE(TRIM(b.nmbranch), '')                      AS namajob,
                    COALESCE(TRIM(cu.alamat_kantor), '')                AS alamatcustomer,
                    COALESCE(TRIM(kot.namakotakab), '')                 AS kotacustomer,
                    TRIM(u.kdsalesman)                                  AS kdsalesman,
                    COALESCE(TRIM(s.nmsalesman), '')                    AS nmsalesman
                FROM umur_doc u
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(u.idcoa)
                LEFT JOIN sc_mst.customer cu
                    ON TRIM(cu.kdcustomer) = TRIM(u.kdcustomer)
                LEFT JOIN sc_mst.branchjob b
                    ON TRIM(b.idbranch) = TRIM(u.cabang)
                LEFT JOIN sc_mst.kotakab kot
                    ON TRIM(kot.kodekotakab) = TRIM(cu.kota_kantor)
                LEFT JOIN sc_mst.salesman s
                    ON TRIM(s.kdsalesman) = TRIM(u.kdsalesman)
                WHERE u.sisa > 0.005
                ORDER BY CASE WHEN u.umur > 0 THEN 0 ELSE 1 END,
                         u.umur DESC, u.sisa DESC, u.kdcustomer, u.nobukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan (KPI) umur piutang */
    private function buildRingkasanUmurPiutang($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                                    AS jml_invoice,
                    COUNT(DISTINCT x.kdcustomer)                                AS jml_customer,
                    SUM(CASE WHEN x.umur > 0 THEN 1 ELSE 0 END)                 AS jml_terlambat,
                    SUM(x.nilai)                                                AS total_sisa,
                    SUM(x.nilai_belum_jt)                                       AS total_belum_jt,
                    SUM(x.nilai_jt_1)                                           AS total_jt_1,
                    SUM(x.nilai_jt_2)                                           AS total_jt_2,
                    SUM(x.nilai_jt_3)                                           AS total_jt_3,
                    SUM(x.nilai_jt_4)                                           AS total_jt_4,
                    SUM(CASE WHEN x.umur > 0 AND x.nilai > 0
                             THEN x.nilai ELSE 0 END)                           AS total_terlambat,
                    MAX(x.umur)                                                 AS umur_maks
                FROM (" . $sqlDetail . ") x";
    }

    /* Rekap umur piutang per customer */
    private function buildQueryUmurPiutangRekapCustomer($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdcustomer)                                   AS kdcustomer,
                    COALESCE(NULLIF(TRIM(x.nmcustomer), ''), '')         AS nmcustomer,
                    COUNT(*)                                             AS jml_invoice,
                    SUM(x.nilai)                                         AS sisa,
                    SUM(x.nilai_belum_jt)                                AS belum_jt,
                    SUM(x.nilai_jt_1)                                    AS jt_1,
                    SUM(x.nilai_jt_2)                                    AS jt_2,
                    SUM(x.nilai_jt_3)                                    AS jt_3,
                    SUM(x.nilai_jt_4)                                    AS jt_4,
                    SUM(CASE WHEN x.umur > 0 THEN x.nilai ELSE 0 END)    AS terlambat,
                    MAX(x.umur)                                          AS umur_maks
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdcustomer, x.nmcustomer
                ORDER BY MAX(x.umur) DESC, SUM(x.nilai) DESC";
    }

    private function normalisasiRingkasanUmurPiutang($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_invoice'      => $i('jml_invoice'),
            'jml_customer'     => $i('jml_customer'),
            'jml_terlambat'    => $i('jml_terlambat'),
            'total_sisa'       => $f('total_sisa'),
            'total_belum_jt'   => $f('total_belum_jt'),
            'total_jt_1'       => $f('total_jt_1'),
            'total_jt_2'       => $f('total_jt_2'),
            'total_jt_3'       => $f('total_jt_3'),
            'total_jt_4'       => $f('total_jt_4'),
            'total_terlambat'  => $f('total_terlambat'),
            'umur_maks'        => $i('umur_maks'),
        ];
    }

    public function previewLaporanUmurPiutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $interval   = (int) ($this->request->getPost('interval') ?: 30);
        if ($interval < 1) $interval = 30;
        if ($interval > 365) $interval = 365;

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        /* ---------- Parse tglrange (tanggal akhir = cut-off aging) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null, $interval];

        $sql   = $this->buildQueryUmurPiutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanUmurPiutang($sql), $bind)->getRowArray();

        $total     = (int)($rekap['jml_invoice'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        $offset   = ($page - 1) * $perpage;
        $rows = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanUmurPiutang($rekap),
            'filter'     => [
                'tgl_awal'   => $tglAwal,
                'tgl_akhir'  => $tglAkhir,
                'cabang'     => $cabang,
                'kdprk'      => $kdprk,
                'kdcustomer' => $kdcustomer,
                'interval'   => $interval,
            ],
        ]);
    }

    public function downloadLaporanUmurPiutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $interval   = (int) ($this->request->getPost('interval') ?: 30);
        if ($interval < 1) $interval = 30;
        if ($interval > 365) $interval = 365;

        /* ---------- Parse tglrange (tanggal akhir = cut-off aging) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null, $interval];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryUmurPiutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanUmurPiutang(
            $this->db->query($this->buildRingkasanUmurPiutang($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Umur Piutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAkhir));
        $infoFilter = 'Cut-off : ' . $periodeInfo
                    . '   |   Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Customer : ' . ($kdcustomer !== '' ? $kdcustomer : 'SEMUA')
                    . '   |   Interval : ' . $interval . ' hari';

        $sheet->setCellValue('A1', 'LAPORAN UMUR PIUTANG (AR AGING)');
        $sheet->mergeCells('A1:X1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->setCellValue('A2', $infoFilter);
        $sheet->mergeCells('A2:X2');
        $sheet->setCellValue('A3', 'Total Sisa Piutang : ' . number_format($kpi['total_sisa'], 2, ',', '.')
            . '   |   Belum JT : ' . number_format($kpi['total_belum_jt'], 2, ',', '.')
            . '   |   JT 1 : ' . number_format($kpi['total_jt_1'], 2, ',', '.')
            . '   |   JT 2 : ' . number_format($kpi['total_jt_2'], 2, ',', '.')
            . '   |   JT 3 : ' . number_format($kpi['total_jt_3'], 2, ',', '.')
            . '   |   JT 4 : ' . number_format($kpi['total_jt_4'], 2, ',', '.')
            . '   |   Terlambat : ' . number_format($kpi['total_terlambat'], 2, ',', '.')
            . '   |   Customer : ' . $kpi['jml_customer']
            . '   |   Invoice : ' . $kpi['jml_invoice']);
        $sheet->mergeCells('A3:X3');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $headers = [
            'No.Jurnal', 'Kode Customer', 'Nama Customer', 'Kode Prk', 'Nama Prk',
            'Tanggal', 'Tgl JT', 'DK', 'Keterangan', 'Mata Uang', 'Kurs',
            'Nilai', 'Nilai Belum JT',
            'Nilai JT 1', 'Nilai JT 2', 'Nilai JT 3', 'Nilai JT 4',
            'Umur', 'Kode Job', 'Nama Job',
            'Alamat Customer', 'Kota Customer',
            'Kode Salesman', 'Nama Salesman'
        ];
        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle('A5:X5')->getFont()->setBold(true);
        $sheet->getStyle('A5:X5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A5:X5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Umur Piutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 6;
        $rowCount = 0;
        $tot = ['nilai' => 0, 'belum' => 0, 'jt1' => 0, 'jt2' => 0, 'jt3' => 0, 'jt4' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $tglDoc = !empty($r['docdate']) ? date('d/m/Y', strtotime($r['docdate'])) : '';
            $tglJt  = !empty($r['tgljt']) ? date('d/m/Y', strtotime($r['tgljt'])) : '';

            $nilai = (float) ($r['nilai'] ?? 0);
            $belum = (float) ($r['nilai_belum_jt'] ?? 0);
            $jt1   = (float) ($r['nilai_jt_1'] ?? 0);
            $jt2   = (float) ($r['nilai_jt_2'] ?? 0);
            $jt3   = (float) ($r['nilai_jt_3'] ?? 0);
            $jt4   = (float) ($r['nilai_jt_4'] ?? 0);

            $sheet->fromArray([
                $r['docno'], $r['kdcustomer'], $r['nmcustomer'], $r['kdprk'], $r['nmprk'],
                $tglDoc, $tglJt, $r['dk'], $r['keterangan'],
                $r['currcode'], (float) ($r['kurs'] ?? 0),
                $nilai, $belum, $jt1, $jt2, $jt3, $jt4,
                (int) ($r['umur'] ?? 0), $r['kodejob'], $r['namajob'],
                $r['alamatcustomer'], $r['kotacustomer'],
                $r['kdsalesman'], $r['nmsalesman']
            ], null, 'A' . $rowNum, true);

            $tot['nilai'] += $nilai;
            $tot['belum'] += $belum;
            $tot['jt1']   += $jt1;
            $tot['jt2']   += $jt2;
            $tot['jt3']   += $jt3;
            $tot['jt4']   += $jt4;

            $sheet->getStyle("A{$rowNum}:X{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB((int) ($r['umur'] ?? 0) > 0 ? 'FFFDE2E2' : 'FFFFFFFF');

            $rowNum++; $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A6', 'Tidak ada piutang outstanding untuk filter yang dipilih.');
            $sheet->mergeCells('A6:X6');
            $rowNum = 7;
        } else {
            $sheet->fromArray([
                '', '', 'TOTAL', '', '', '', '', '', '', '', '',
                $tot['nilai'], $tot['belum'], $tot['jt1'], $tot['jt2'], $tot['jt3'], $tot['jt4'],
                '', '', '', '', '', '', ''
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:X{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:X{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(40, mb_strlen($h) + 4)));
            $colLetter++;
        }

        // Format angka: K=Kurs, L=Nilai, M=Belum JT, N-Q=JT1..4, R=Umur
        $firstData = 6; $lastData = max(6, $rowNum - 1);
        foreach (['K','L','M','N','O','P','Q'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->freezePane('A6');

        /* ================= SHEET 2 : REKAP PER CUSTOMER ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Customer');

        $sheet2->setCellValue('A1', 'REKAP UMUR PIUTANG PER CUSTOMER');
        $sheet2->mergeCells('A1:L1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', $infoFilter);
        $sheet2->mergeCells('A2:L2');

        $headers2 = ['No', 'Kode Customer', 'Nama Customer', 'Jumlah Invoice',
            'Total Sisa', 'Belum JT', 'JT 1', 'JT 2', 'JT 3', 'JT 4',
            'Terlambat', 'Umur Maks (Hari)'];
        $sheet2->fromArray($headers2, null, 'A4');
        $sheet2->getStyle('A4:L4')->getFont()->setBold(true);
        $sheet2->getStyle('A4:L4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A4:L4')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryUmurPiutangRekapCustomer($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Umur Piutang rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 5;
        $no2 = 0;
        $tot2 = ['invoice' => 0, 'sisa' => 0, 'belum' => 0, 'jt1' => 0, 'jt2' => 0,
            'jt3' => 0, 'jt4' => 0, 'terlambat' => 0];

        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;

            $sisa = (float) ($s['sisa'] ?? 0);
            $belum = (float) ($s['belum_jt'] ?? 0);
            $jt1 = (float) ($s['jt_1'] ?? 0);
            $jt2 = (float) ($s['jt_2'] ?? 0);
            $jt3 = (float) ($s['jt_3'] ?? 0);
            $jt4 = (float) ($s['jt_4'] ?? 0);
            $terlambat = (float) ($s['terlambat'] ?? 0);

            $sheet2->fromArray([
                $no2,
                $s['kdcustomer'], $s['nmcustomer'],
                (int) ($s['jml_invoice'] ?? 0),
                $sisa, $belum, $jt1, $jt2, $jt3, $jt4, $terlambat,
                (int) ($s['umur_maks'] ?? 0),
            ], null, 'A' . $row2, true);

            $tot2['invoice']   += (int) ($s['jml_invoice'] ?? 0);
            $tot2['sisa']      += $sisa;
            $tot2['belum']     += $belum;
            $tot2['jt1']       += $jt1;
            $tot2['jt2']       += $jt2;
            $tot2['jt3']       += $jt3;
            $tot2['jt4']       += $jt4;
            $tot2['terlambat'] += $terlambat;

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A5', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A5:L5');
            $row2 = 6;
        } else {
            $sheet2->fromArray([
                '', 'TOTAL', '', $tot2['invoice'],
                $tot2['sisa'], $tot2['belum'], $tot2['jt1'], $tot2['jt2'],
                $tot2['jt3'], $tot2['jt4'], $tot2['terlambat'], '',
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:L{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:L{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('E5:K' . max(5, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');
        $widths2 = ['A' => 6, 'B' => 16, 'C' => 36, 'D' => 12, 'E' => 16,
            'F' => 15, 'G' => 14, 'H' => 14, 'I' => 14, 'J' => 14,
            'K' => 16, 'L' => 13];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A5');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_UmurPiutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }







    /* =========================================================
    LAPORAN BUKU BESAR DETAIL
    ========================================================= */
    public function bukubesar()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Buku Besar Detail";
        $data['jenisLaporan'] = 'bukubesar';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_bukubesar', $data);
    }

    private function buildQueryBukuBesarDetail($filterSql = '')
    {
        $sql = "
        WITH parameter AS (
            SELECT
                ?::DATE AS tgl_mulai,
                ?::DATE AS tgl_akhir,
                ?::VARCHAR AS cabang,
                ?::VARCHAR AS kode_akun
        ),
        /* Batas saldo awal: transaksi tanggal 01 jam 00:00 s/d 04:00
           dianggap saldo awal (bukan mutasi periode).
           Untuk tgl_mulai selain tanggal 01 berlaku aturan lama
           (trxdate < tgl_mulai). */
        batas AS (
            SELECT
                CASE
                    WHEN EXTRACT(DAY FROM tgl_mulai) = 1
                        THEN tgl_mulai::TIMESTAMP + TIME '04:00'
                    ELSE tgl_mulai::TIMESTAMP - INTERVAL '1 microsecond'
                END AS batas_saldo_awal
            FROM parameter
        ),
        saldo_awal AS (
            SELECT
                jd.idcoa,
                SUM(jd.debet - jd.kredit) AS saldo_awal
            FROM sc_trx.jurnal_dt jd
            JOIN sc_trx.jurnal_hd jh
                ON jh.id = jd.jurnal_id
            WHERE jd.status = 'POSTED'
              AND jh.trxdate::TIMESTAMP <= (
                  SELECT batas_saldo_awal FROM batas
              )
              AND (
                  (SELECT cabang FROM parameter) = ''
                  OR TRIM(jh.idbranch) = TRIM(
                      (SELECT cabang FROM parameter)
                  )
              )
              AND (
                  (SELECT kode_akun FROM parameter) = ''
                  OR TRIM(jd.idcoa) = TRIM(
                      (SELECT kode_akun FROM parameter)
                  )
              )
            GROUP BY jd.idcoa
        ),
        mutasi_summary AS (
            SELECT
                jd.idcoa,
                jh.trxdate,
                jh.docno,
                COALESCE(jd.source_description, '') AS keterangan,
                SUM(jd.debet) AS debet,
                SUM(jd.kredit) AS kredit,
                COALESCE(
                    NULLIF(TRIM(b.nmbranch), ''),
                    NULLIF(TRIM(jh.cabang), ''),
                    '-'
                ) AS namajobchild
            FROM sc_trx.jurnal_dt jd
            JOIN sc_trx.jurnal_hd jh
                ON jh.id = jd.jurnal_id
            LEFT JOIN sc_trx.transaction_dt td
                ON TRIM(td.uniqueid) = TRIM(jd.source_uniqueid)
            LEFT JOIN sc_mst.mbarang mb
                ON TRIM(mb.idbarang) = TRIM(td.idbarang)
            LEFT JOIN sc_mst.branchjob b
                ON TRIM(b.idbranch) = TRIM(jh.idbranch)
            WHERE jd.status = 'POSTED'
              AND jh.trxdate::TIMESTAMP > (
                  SELECT batas_saldo_awal FROM batas
              )
              AND jh.trxdate BETWEEN
                  (SELECT tgl_mulai FROM parameter)
                  AND (SELECT tgl_akhir FROM parameter)
              AND (
                  (SELECT cabang FROM parameter) = ''
                  OR TRIM(jh.idbranch) = TRIM(
                      (SELECT cabang FROM parameter)
                  )
              )
              AND (
                  (SELECT kode_akun FROM parameter) = ''
                  OR TRIM(jd.idcoa) = TRIM(
                      (SELECT kode_akun FROM parameter)
                  )
              )
            GROUP BY
                jd.idcoa,
                jh.trxdate,
                jh.docno,
                COALESCE(jd.source_description, ''),
                COALESCE(
                    NULLIF(TRIM(b.nmbranch), ''),
                    NULLIF(TRIM(jh.cabang), ''),
                    '-'
                )
        ),
        coa_yang_muncul AS (
            SELECT idcoa FROM saldo_awal

            UNION

            SELECT idcoa FROM mutasi_summary
        ),
        gabungan AS (
            SELECT
                cy.idcoa,
                c.nmcoa,
                (SELECT tgl_mulai FROM parameter) AS trxdate,
                ''::TEXT AS docno,
                'SALDO AWAL'::TEXT AS keterangan,
                CASE
                    WHEN COALESCE(sa.saldo_awal, 0) > 0
                    THEN sa.saldo_awal
                    ELSE 0
                END AS debet,
                CASE
                    WHEN COALESCE(sa.saldo_awal, 0) < 0
                    THEN ABS(sa.saldo_awal)
                    ELSE 0
                END AS kredit,
                'PT JATIM TAMAN STEEL MFG'::TEXT AS namajobchild,
                0 AS is_saldo_awal
            FROM coa_yang_muncul cy
            JOIN sc_mst.coa c
                ON TRIM(c.idcoa) = TRIM(cy.idcoa)
            LEFT JOIN saldo_awal sa
                ON TRIM(sa.idcoa) = TRIM(cy.idcoa)

            UNION ALL

            SELECT
                m.idcoa,
                c.nmcoa,
                m.trxdate,
                m.docno,
                m.keterangan,
                m.debet,
                m.kredit,
                m.namajobchild,
                1 AS is_saldo_awal
            FROM mutasi_summary m
            JOIN sc_mst.coa c
                ON TRIM(c.idcoa) = TRIM(m.idcoa)
        ),
        final_result AS (
            SELECT
                g.*,
                ROW_NUMBER() OVER (
                    PARTITION BY g.idcoa
                    ORDER BY
                        g.is_saldo_awal ASC,
                        g.trxdate ASC,

                        -- Prefix dokumen
                        COALESCE(
                            SUBSTRING(
                                TRIM(g.docno)
                                FROM '^([^0-9]+)'
                            ),
                            TRIM(g.docno)
                        ) ASC,

                        -- Angka terakhir diurutkan secara numerik
                        COALESCE(
                            NULLIF(
                                SUBSTRING(
                                    TRIM(g.docno)
                                    FROM '([0-9]+)$'
                                ),
                                ''
                            )::BIGINT,
                            0
                        ) ASC,

                        TRIM(g.docno) ASC
                ) AS urutan
            FROM gabungan g
        )
        SELECT
            nmcoa AS nmprk,
            idcoa AS kdprk,
            TO_CHAR(trxdate, 'DD/MM/YYYY') AS docdate,
            docno,
            keterangan,
            debet,
            kredit,
            namajobchild
        FROM final_result
        WHERE 1 = 1 {$filterSql}
        ORDER BY
            kdprk ASC,
            urutan ASC
    ";

        return $sql;
    }

    /* =========================================================
       FILTER HEADER (EXCEL-STYLE) BUKU BESAR DETAIL
       ---------------------------------------------------------
       Kolom yang diizinkan untuk filter header tabel preview.
       Nilai filter dikirim dari frontend dalam bentuk JSON:
       { "kdprk": ["111100","111200"], "nmprk": ["Kas"] }
       ========================================================= */
    private function bukuBesarFilterColumns()
    {
        // 'expr'  : ekspresi pada level final_result (dipakai di WHERE)
        // 'alias' : nama kolom pada hasil query (dipakai untuk distinct options)
        return [
            'nmprk'        => ['expr' => "TRIM(COALESCE(nmcoa::text, ''))",        'alias' => 'nmprk'],
            'kdprk'        => ['expr' => "TRIM(COALESCE(idcoa::text, ''))",        'alias' => 'kdprk'],
            'docdate'      => ['expr' => "TO_CHAR(trxdate, 'DD/MM/YYYY')",         'alias' => 'docdate'],
            'docno'        => ['expr' => "TRIM(COALESCE(docno::text, ''))",        'alias' => 'docno'],
            'keterangan'   => ['expr' => "TRIM(COALESCE(keterangan::text, ''))",   'alias' => 'keterangan'],
            'debet'        => ['expr' => "TRIM(COALESCE(debet::text, ''))",        'alias' => 'debet'],
            'kredit'       => ['expr' => "TRIM(COALESCE(kredit::text, ''))",       'alias' => 'kredit'],
            'namajobchild' => ['expr' => "TRIM(COALESCE(namajobchild::text, ''))", 'alias' => 'namajobchild'],
        ];
    }

    /* Normalisasi filter kolom dari request (whitelist kolom + nilai unik) */
    private function parseBukuBesarColFilters($raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) return [];
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            return [];
        }

        $allowed = $this->bukuBesarFilterColumns();
        $result  = [];
        foreach ($decoded as $col => $values) {
            if (!isset($allowed[$col]) || !is_array($values)) continue;
            $clean = [];
            foreach ($values as $v) {
                if (is_scalar($v)) $clean[] = (string) $v;
            }
            $clean = array_values(array_unique($clean));
            if (!empty($clean)) $result[$col] = $clean;
        }

        return $result;
    }

    /* Bangun potongan WHERE + bind untuk filter kolom (opsional kecualikan 1 kolom) */
    private function buildBukuBesarColFilterSql(array $filters, $excludeColumn = null)
    {
        $allowed = $this->bukuBesarFilterColumns();
        $sql     = '';
        $binds   = [];

        foreach ($filters as $col => $values) {
            if ($excludeColumn !== null && $col === $excludeColumn) continue;
            if (!isset($allowed[$col]) || empty($values)) continue;

            $placeholders = implode(',', array_fill(0, count($values), '?'));
            $sql .= " AND {$allowed[$col]['expr']} IN ({$placeholders})";
            foreach ($values as $v) $binds[] = $v;
        }

        return ['sql' => $sql, 'binds' => $binds];
    }

    /* Ambil daftar nilai DISTINCT satu kolom untuk dropdown filter header */
    public function filterOptionsLaporanBukuBesarDetail()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang') ?? '';
        $kdprk    = $this->request->getPost('kdprk') ?? '';
        $column   = trim((string) ($this->request->getPost('column') ?? ''));

        $allowed = $this->bukuBesarFilterColumns();
        if (!isset($allowed[$column])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kolom filter tidak valid.',
            ]);
        }

        // Pecah tanggal (format frontend: 'DD-MM-YYYY - DD-MM-YYYY')
        $dates    = explode(' - ', (string) $tglrange);
        $tglAwal  = !empty($dates[0]) ? date('Y-m-d', strtotime($dates[0])) : date('Y-m-01');
        $tglAkhir = !empty($dates[1]) ? date('Y-m-d', strtotime($dates[1])) : date('Y-m-t');

        $colFilters = $this->parseBukuBesarColFilters($this->request->getPost('colfilters'));
        // Nilai distinct kolom ini dihitung tanpa filter kolom itu sendiri
        $filterSql = $this->buildBukuBesarColFilterSql($colFilters, $column);

        $bind = array_merge([$tglAwal, $tglAkhir, $cabang, $kdprk], $filterSql['binds']);
        $sql  = $this->buildQueryBukuBesarDetail($filterSql['sql']);

        $orderBy = in_array($column, ['debet', 'kredit'], true)
            ? "ORDER BY NULLIF(val, '')::numeric"
            : ($column === 'docdate'
                ? "ORDER BY CASE WHEN val = '' THEN NULL ELSE TO_DATE(val, 'DD/MM/YYYY') END NULLS LAST"
                : "ORDER BY val");

        $sqlDistinct = "
            SELECT val FROM (
                SELECT DISTINCT TRIM(COALESCE(CAST(x.{$allowed[$column]['alias']} AS TEXT), '')) AS val
                FROM ({$sql}) x
            ) d
            {$orderBy}
            LIMIT 501";

        try {
            $rows = $this->db->query($sqlDistinct, $bind)->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Filter options Buku Besar gagal: ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memuat pilihan filter.',
            ]);
        }

        $options   = [];
        foreach ($rows as $r) {
            $options[] = (string) ($r['val'] ?? '');
        }
        $truncated = count($options) > 500;
        if ($truncated) $options = array_slice($options, 0, 500);

        return $this->response->setJSON([
            'status'    => 'ok',
            'column'    => $column,
            'options'   => $options,
            'truncated' => $truncated,
        ]);
    }

    public function previewLaporanBukuBesarDetail()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang') ?? '';
        $kdprk    = $this->request->getPost('kdprk') ?? '';

        // Pecah tanggal (Asumsi format dari frontend: 'DD-MM-YYYY - DD-MM-YYYY')
        $dates = explode(' - ', $tglrange);
        $tglAwal = !empty($dates[0]) ? date('Y-m-d', strtotime($dates[0])) : date('Y-m-01');
        $tglAkhir = !empty($dates[1]) ? date('Y-m-d', strtotime($dates[1])) : date('Y-m-t');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        // Filter kolom (Excel-style header filter) dari tabel preview
        $colFilters = $this->parseBukuBesarColFilters($this->request->getPost('colfilters'));
        $filterSql  = $this->buildBukuBesarColFilterSql($colFilters);

        // Bind parameter sesuai urutan di Query: Tgl Awal, Tgl Akhir, Cabang, Kd Prk, filter kolom
        $bindBase = array_merge([$tglAwal, $tglAkhir, $cabang, $kdprk], $filterSql['binds']);

        $sql = $this->buildQueryBukuBesarDetail($filterSql['sql']);

        // COUNT
        $sqlCount = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $totalRow = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total    = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        // DATA
        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);
        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanBukuBesarDetail()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang') ?? '';
        $kdprk    = $this->request->getPost('kdprk') ?? '';

        // Pecah tanggal
        $dates = explode(' - ', $tglrange);
        $tglAwal = !empty($dates[0]) ? date('Y-m-d', strtotime($dates[0])) : date('Y-m-01');
        $tglAkhir = !empty($dates[1]) ? date('Y-m-d', strtotime($dates[1])) : date('Y-m-t');

        // Filter kolom (Excel-style header filter) agar hasil Excel sama dengan preview
        $colFilters = $this->parseBukuBesarColFilters($this->request->getPost('colfilters'));
        $filterSql  = $this->buildBukuBesarColFilterSql($colFilters);

        // Bind parameter
        $bind = array_merge([$tglAwal, $tglAkhir, $cabang, $kdprk], $filterSql['binds']);

        $sql = $this->buildQueryBukuBesarDetail($filterSql['sql']);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Buku Besar Detail query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN BUKU BESAR DETAIL');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // Header
        $headers = [
            'Nama Akun', 'Kode Akun', 'Tanggal', 'No.Jurnal',
            'Keterangan', 'Debet', 'Kredit', 'Nama JobChild'
        ];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:H3')->getFont()->setBold(true);
        $sheet->getStyle('A3:H3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4; $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['nmprk'],
                $r['kdprk'],
                $r['docdate'],
                $r['docno'],
                $r['keterangan'],
                $r['debet'],
                $r['kredit'],
                $r['namajobchild']
            ], null, 'A' . $rowNum);
            $rowNum++; $rowCount++;
        }
        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data.');
            $sheet->mergeCells('A4:H4');
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(40, mb_strlen($h) + 4)));
            $colLetter++;
        }

        // Format angka: F=Debet, G=Kredit
        $firstData = 4; $lastData = max(4, $rowNum - 1);
        foreach (['F','G'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->freezePane('A4');

        $namaFile = 'Laporan_BukuBesarDetail_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }




    /* =========================================================
    LAPORAN KAS & BANK DETAIL (menu I.H.G.5)
    ---------------------------------------------------------
    Standar ERP accounting — Cash & Bank Detail / Cash Book:
      * Saldo awal per akun kas/bank (mutasi sebelum tgl awal)
      * Mutasi periode (debet = penerimaan, kredit = pengeluaran)
      * Saldo berjalan (running balance) per akun
      * Rekap per akun kas/bank (sheet 2 Excel)
    Akun kas/bank = COA level detail (6 digit) dengan prefix:
      1111% = KAS, 1112% = BANK, 1113% = DEPOSITO
    ========================================================= */
    public function kasbankdetail()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.G.5 */
        $data = $this->commonData('I.H.G.5', 'I.H.G.5/01');
        $data['title']        = "Laporan Kas Bank Detail";
        $data['jenisLaporan'] = 'kasbankdetail';
        $data['pagejs']       = 'report/report.js';

        /* default periode: awal s/d akhir bulan tanggal login */
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));
        $data['tglRangeDefault'] = date('d-m-Y', strtotime($tglAwal))
                                 . ' - ' . date('d-m-Y', strtotime($tglAkhir));

        return $this->template->render('report/trans/v_kasbankdetail', $data);
    }

    /* CTE dasar kas & bank detail (parameter: tgl_awal, tgl_akhir, cabang, kdprk, jenis) */
    private function cteKasBankDetail()
    {
        return "WITH parameter AS (
                    SELECT COALESCE(?::date, DATE '1900-01-01') AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE)      AS tgl_akhir,
                           ?::varchar AS cabang,
                           ?::varchar AS kdprk,
                           ?::varchar AS jenis
                ),

                /* Batas saldo awal: transaksi tanggal 01 jam 00:00 s/d 04:00
                   dianggap saldo awal (bukan mutasi periode).
                   Untuk tgl_awal selain tanggal 01 berlaku aturan lama
                   (trxdate < tgl_awal). */
                batas AS (
                    SELECT
                        CASE
                            WHEN EXTRACT(DAY FROM tgl_awal) = 1
                                THEN tgl_awal::TIMESTAMP + TIME '04:00'
                            ELSE tgl_awal::TIMESTAMP - INTERVAL '1 microsecond'
                        END AS batas_saldo_awal
                    FROM parameter
                ),

                /* ---------- 1. MASTER AKUN KAS / BANK ---------- */
                akun AS (
                    SELECT
                        TRIM(c.idcoa)                AS idcoa,
                        COALESCE(TRIM(c.nmcoa), '')  AS nmcoa
                    FROM sc_mst.coa c
                    CROSS JOIN parameter p
                    WHERE LENGTH(TRIM(c.idcoa)) = 6
                      AND (   TRIM(c.idcoa) LIKE '1111%'
                           OR TRIM(c.idcoa) LIKE '1112%'
                           OR TRIM(c.idcoa) LIKE '1113%')
                      AND (   COALESCE(TRIM(p.jenis), '') = ''
                           OR (TRIM(p.jenis) = 'KAS'      AND TRIM(c.idcoa) LIKE '1111%')
                           OR (TRIM(p.jenis) = 'BANK'     AND TRIM(c.idcoa) LIKE '1112%')
                           OR (TRIM(p.jenis) = 'DEPOSITO' AND TRIM(c.idcoa) LIKE '1113%'))
                      AND (   COALESCE(TRIM(p.kdprk), '') = ''
                           OR TRIM(c.idcoa) = TRIM(p.kdprk))
                ),

                /* ---------- 2. SEMUA MUTASI JURNAL s/d TGL AKHIR ---------- */
                mutasi_all AS (
                    SELECT
                        TRIM(d.idcoa)                        AS idcoa,
                        h.trxdate                             AS tgl,
                        TRIM(COALESCE(h.docno, ''))           AS docno,
                        TRIM(COALESCE(h.journal_type, ''))    AS journal_type,
                        TRIM(COALESCE(d.ref_docno, ''))       AS ref_docno,
                        TRIM(REPLACE(REPLACE(
                            COALESCE(
                                NULLIF(TRIM(d.keterangan), ''),
                                NULLIF(TRIM(d.source_description), ''),
                                NULLIF(TRIM(h.keterangan), ''),
                                ''
                            ), CHR(13), ' '), CHR(10), ' '))   AS keterangan,
                        COALESCE(d.debet, 0)                  AS debet,
                        COALESCE(d.kredit, 0)                 AS kredit,
                        TRIM(COALESCE(
                            NULLIF(TRIM(b.nmbranch), ''),
                            NULLIF(TRIM(h.cabang), ''),
                            ''
                        ))                                    AS cabang,
                        TRIM(COALESCE(NULLIF(TRIM(h.currcode), ''), 'IDR')) AS currcode
                    FROM sc_trx.jurnal_dt d
                    INNER JOIN sc_trx.jurnal_hd h
                        ON h.id = d.jurnal_id
                    INNER JOIN akun a
                        ON a.idcoa = TRIM(d.idcoa)
                    LEFT JOIN sc_mst.branchjob b
                        ON TRIM(b.idbranch) = TRIM(h.idbranch)
                    CROSS JOIN parameter p
                    WHERE TRIM(COALESCE(d.status, '')) = 'POSTED'
                      AND TRIM(COALESCE(h.status, '')) = 'POSTED'
                      AND h.trxdate <= p.tgl_akhir
                      AND (   COALESCE(TRIM(p.cabang), '') = ''
                           OR TRIM(h.idbranch) = TRIM(p.cabang))
                ),

                /* ---------- 3. SALDO AWAL (s/d batas tgl awal) ---------- */
                saldo_lalu AS (
                    SELECT
                        m.idcoa,
                        SUM(m.debet - m.kredit) AS saldo
                    FROM mutasi_all m
                    CROSS JOIN batas b
                    WHERE m.tgl::TIMESTAMP <= b.batas_saldo_awal
                    GROUP BY m.idcoa
                ),

                /* ---------- 4. KUNCI AKUN + MATA UANG ---------- */
                kunci AS (
                    SELECT
                        a.idcoa,
                        a.nmcoa,
                        COALESCE(MAX(m.currcode), 'IDR') AS currcode,
                        COUNT(m.idcoa)                   AS jml_mutasi
                    FROM akun a
                    LEFT JOIN mutasi_all m
                        ON m.idcoa = a.idcoa
                    GROUP BY a.idcoa, a.nmcoa
                ),

                /* ---------- 5. BARIS SALDO AWAL + BARIS MUTASI ---------- */
                baris AS (
                    SELECT
                        k.idcoa,
                        k.nmcoa,
                        k.currcode,
                        k.jml_mutasi,
                        CASE WHEN p.tgl_awal <= DATE '1900-01-02' THEN NULL::date
                             ELSE p.tgl_awal END                       AS tgl,
                        0                                          AS is_awal,
                        ''::varchar                                AS docno,
                        ''::varchar                                AS journal_type,
                        ''::varchar                                AS ref_docno,
                        'SALDO AWAL'::varchar                      AS keterangan,
                        CASE WHEN COALESCE(sl.saldo, 0) > 0
                             THEN COALESCE(sl.saldo, 0) ELSE 0 END AS debet,
                        CASE WHEN COALESCE(sl.saldo, 0) < 0
                             THEN ABS(COALESCE(sl.saldo, 0)) ELSE 0 END AS kredit,
                        ''::varchar                                AS cabang,
                        COALESCE(sl.saldo, 0)                      AS nilai_saldo,
                        0                                          AS urutan
                    FROM kunci k
                    CROSS JOIN parameter p
                    LEFT JOIN saldo_lalu sl
                        ON sl.idcoa = k.idcoa

                    UNION ALL

                    SELECT
                        m.idcoa,
                        k.nmcoa,
                        m.currcode,
                        k.jml_mutasi,
                        m.tgl,
                        1                                          AS is_awal,
                        m.docno,
                        m.journal_type,
                        m.ref_docno,
                        m.keterangan,
                        m.debet,
                        m.kredit,
                        m.cabang,
                        (m.debet - m.kredit)                       AS nilai_saldo,
                        1                                          AS urutan
                    FROM mutasi_all m
                    INNER JOIN kunci k
                        ON k.idcoa = m.idcoa
                    CROSS JOIN batas b
                    WHERE m.tgl::TIMESTAMP > b.batas_saldo_awal
                ),

                /* ---------- 6. SALDO BERJALAN PER AKUN ---------- */
                final AS (
                    SELECT
                        b.*,
                        SUM(b.nilai_saldo) OVER (
                            PARTITION BY b.idcoa
                            ORDER BY b.is_awal, b.tgl NULLS FIRST,
                                     b.docno, b.journal_type, b.ref_docno
                            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
                        ) AS saldo
                    FROM baris b
                )";
    }

    /* Detail kas & bank (saldo awal + mutasi + saldo berjalan) */
    private function buildQueryKasBankDetail()
    {
        $sql = $this->cteKasBankDetail() . "

                SELECT
                    TRIM(f.idcoa)            AS kdprk,
                    COALESCE(f.nmcoa, '')    AS nmprk,
                    TRIM(f.currcode)         AS currcode,
                    f.tgl                    AS tgl,
                    f.is_awal                AS is_awal,
                    TRIM(f.docno)            AS docno,
                    TRIM(f.journal_type)     AS journal_type,
                    TRIM(f.ref_docno)        AS ref_docno,
                    TRIM(f.keterangan)       AS keterangan,
                    f.debet                  AS debet,
                    f.kredit                 AS kredit,
                    f.saldo                  AS saldo,
                    f.nilai_saldo            AS mutasi_nilai,
                    TRIM(f.cabang)           AS cabang
                FROM final f
                CROSS JOIN parameter p
                WHERE f.is_awal = 1
                   OR f.saldo <> 0
                   OR f.jml_mutasi > 0
                   OR (f.is_awal = 0 AND COALESCE(TRIM(p.kdprk), '') <> '')
                ORDER BY f.idcoa, f.is_awal, f.tgl NULLS FIRST,
                         f.docno, f.journal_type";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan (KPI) kas & bank detail */
    private function buildRingkasanKasBankDetail($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                      AS jml_tampil,
                    COUNT(*) FILTER (WHERE x.is_awal = 1)         AS jml_baris,
                    COUNT(DISTINCT x.kdprk)                       AS jml_akun,
                    SUM(CASE WHEN x.is_awal = 0
                             THEN x.mutasi_nilai ELSE 0 END)      AS total_saldo_awal,
                    SUM(CASE WHEN x.is_awal = 1
                             THEN x.debet ELSE 0 END)             AS total_debet,
                    SUM(CASE WHEN x.is_awal = 1
                             THEN x.kredit ELSE 0 END)            AS total_kredit,
                    SUM(x.mutasi_nilai)                           AS total_saldo_akhir
                FROM (" . $sqlDetail . ") x";
    }

    /* Rekap kas & bank per akun (sheet 2 Excel) */
    private function buildQueryKasBankDetailRekap($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdprk)                                 AS kdprk,
                    COALESCE(x.nmprk, '')                         AS nmprk,
                    COALESCE(MAX(x.currcode), 'IDR')              AS currcode,
                    SUM(CASE WHEN x.is_awal = 0
                             THEN x.mutasi_nilai ELSE 0 END)      AS saldo_awal,
                    SUM(CASE WHEN x.is_awal = 1
                             THEN x.debet ELSE 0 END)             AS debet,
                    SUM(CASE WHEN x.is_awal = 1
                             THEN x.kredit ELSE 0 END)            AS kredit,
                    SUM(x.mutasi_nilai)                           AS saldo_akhir,
                    COUNT(*) FILTER (WHERE x.is_awal = 1)         AS jml_baris
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdprk, x.nmprk
                ORDER BY x.kdprk";
    }

    /* Normalisasi ringkasan menjadi angka */
    private function normalisasiRingkasanKasBankDetail($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_tampil'        => $i('jml_tampil'),
            'jml_baris'         => $i('jml_baris'),
            'jml_akun'          => $i('jml_akun'),
            'total_saldo_awal'  => $f('total_saldo_awal'),
            'total_debet'       => $f('total_debet'),
            'total_kredit'      => $f('total_kredit'),
            'total_saldo_akhir' => $f('total_saldo_akhir'),
        ];
    }

    /* Parse filter tanggal + filter kas/bank dari POST */
    private function parseFilterKasBankDetail()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = trim((string) $this->request->getPost('cabang'));
        $kdprk    = trim((string) $this->request->getPost('kdprk'));
        $jenis    = strtoupper(trim((string) $this->request->getPost('jenisKasBank')));

        if (!in_array($jenis, ['KAS', 'BANK', 'DEPOSITO'], true)) {
            $jenis = '';
        }

        /* default periode: bulan berjalan dari tanggal login */
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));

        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta && $ta !== '1970-01-01') $tglAwal  = $ta;
            if ($tb && $tb !== '1970-01-01') $tglAkhir = $tb;
        }

        /* pastikan urutan tanggal benar */
        if (strtotime($tglAwal) > strtotime($tglAkhir)) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }

        return [
            'tgl_awal'  => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'cabang'    => $cabang,
            'kdprk'     => $kdprk,
            'jenis'     => $jenis,
        ];
    }

    public function previewLaporanKasBankDetail()
    {
        $f = $this->parseFilterKasBankDetail();

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $bind = [
            $f['tgl_awal'],
            $f['tgl_akhir'],
            $f['cabang'] ?: null,
            $f['kdprk'] ?: null,
            $f['jenis'] ?: null,
        ];

        $sql   = $this->buildQueryKasBankDetail();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanKasBankDetail($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_tampil'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanKasBankDetail($rekap),
            'filter'     => $f,
        ]);
    }

    public function downloadLaporanKasBankDetail()
    {
        $f = $this->parseFilterKasBankDetail();
        $bind = [
            $f['tgl_awal'],
            $f['tgl_akhir'],
            $f['cabang'] ?: null,
            $f['kdprk'] ?: null,
            $f['jenis'] ?: null,
        ];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryKasBankDetail();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanKasBankDetail(
            $this->db->query($this->buildRingkasanKasBankDetail($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kas Bank Detail');

        $periodeInfo = date('d/m/Y', strtotime($f['tgl_awal'])) . ' s/d '
                     . date('d/m/Y', strtotime($f['tgl_akhir']));
        $infoFilter  = 'Cabang : ' . ($f['cabang'] !== '' ? $f['cabang'] : 'SEMUA')
                     . '   |   Perkiraan : ' . ($f['kdprk'] !== '' ? $f['kdprk'] : 'SEMUA KAS/BANK')
                     . '   |   Jenis : ' . ($f['jenis'] !== '' ? $f['jenis'] : 'SEMUA');

        $sheet->setCellValue('A1', 'LAPORAN KAS & BANK DETAIL (CASH & BANK BOOK)');
        $sheet->mergeCells('A1:M1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet->mergeCells('A2:M2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:M3');
        $sheet->setCellValue('A4', 'Saldo Awal : ' . number_format($kpi['total_saldo_awal'], 2, ',', '.')
            . '   |   Total Penerimaan (Debet) : ' . number_format($kpi['total_debet'], 2, ',', '.')
            . '   |   Total Pengeluaran (Kredit) : ' . number_format($kpi['total_kredit'], 2, ',', '.')
            . '   |   Saldo Akhir : ' . number_format($kpi['total_saldo_akhir'], 2, ',', '.')
            . '   |   Akun : ' . $kpi['jml_akun']
            . '   |   Baris Mutasi : ' . $kpi['jml_baris']);
        $sheet->mergeCells('A4:M4');
        $sheet->getStyle('A4')->getFont()->setBold(true);

        $headers = [
            'No', 'Kode Akun', 'Nama Akun', 'Mata Uang', 'Tanggal',
            'No. Bukti', 'Tipe Jurnal', 'No. Referensi', 'Keterangan',
            'Penerimaan (Debet)', 'Pengeluaran (Kredit)', 'Saldo', 'Cabang',
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:M6')->getFont()->setBold(true);
        $sheet->getStyle('A6:M6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:M6')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Kas Bank Detail query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;
        $tot    = ['debet' => 0, 'kredit' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $isAwal = ((int) ($r['is_awal'] ?? 1) === 0);
            if (!$isAwal) {
                $no++;
            }

            $tgl    = !empty($r['tgl']) ? date('d/m/Y', strtotime($r['tgl'])) : '';
            $debet  = (float) ($r['debet'] ?? 0);
            $kredit = (float) ($r['kredit'] ?? 0);
            $saldo  = (float) ($r['saldo'] ?? 0);

            $sheet->fromArray([
                $isAwal ? '' : $no,
                trim((string) ($r['kdprk'] ?? '')),
                trim((string) ($r['nmprk'] ?? '')),
                trim((string) ($r['currcode'] ?? '')),
                $tgl,
                trim((string) ($r['docno'] ?? '')),
                trim((string) ($r['journal_type'] ?? '')),
                trim((string) ($r['ref_docno'] ?? '')),
                trim((string) ($r['keterangan'] ?? '')),
                $debet,
                $kredit,
                $saldo,
                trim((string) ($r['cabang'] ?? '')),
            ], null, 'A' . $rowNum, true);

            if (!$isAwal) {
                $tot['debet']  += $debet;
                $tot['kredit'] += $kredit;
            } else {
                $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF2F2F2');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A7:M7');
            $rowNum = 8;
        } else {
            $sheet->fromArray([
                '', '', '', '', '', '', '', '', 'TOTAL',
                $tot['debet'], $tot['kredit'], $kpi['total_saldo_akhir'], '',
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:M{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['J', 'K', 'L'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 6, 'B' => 12, 'C' => 40, 'D' => 10, 'E' => 12, 'F' => 20,
            'G' => 14, 'H' => 24, 'I' => 45, 'J' => 18, 'K' => 20, 'L' => 18, 'M' => 12,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : REKAP PER AKUN KAS/BANK ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Kas Bank');

        $sheet2->setCellValue('A1', 'REKAP SALDO KAS & BANK PER AKUN');
        $sheet2->mergeCells('A1:I1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet2->mergeCells('A2:I2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:I3');

        $headers2 = [
            'No', 'Kode Akun', 'Nama Akun', 'Mata Uang',
            'Saldo Awal', 'Penerimaan (Debet)', 'Pengeluaran (Kredit)',
            'Saldo Akhir', 'Baris Mutasi',
        ];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:I5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:I5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:I5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryKasBankDetailRekap($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Kas Bank Detail rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 6;
        $no2  = 0;
        $tot2 = ['awal' => 0, 'debet' => 0, 'kredit' => 0, 'akhir' => 0, 'baris' => 0];

        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;

            $saldoAwal  = (float) ($s['saldo_awal'] ?? 0);
            $debet      = (float) ($s['debet'] ?? 0);
            $kredit     = (float) ($s['kredit'] ?? 0);
            $saldoAkhir = (float) ($s['saldo_akhir'] ?? 0);
            $jmlBaris   = (int) ($s['jml_baris'] ?? 0);

            $sheet2->fromArray([
                $no2,
                trim((string) ($s['kdprk'] ?? '')),
                trim((string) ($s['nmprk'] ?? '')),
                trim((string) ($s['currcode'] ?? '')),
                $saldoAwal, $debet, $kredit, $saldoAkhir, $jmlBaris,
            ], null, 'A' . $row2, true);

            $tot2['awal']   += $saldoAwal;
            $tot2['debet']  += $debet;
            $tot2['kredit'] += $kredit;
            $tot2['akhir']  += $saldoAkhir;
            $tot2['baris']  += $jmlBaris;

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:I6');
            $row2 = 7;
        } else {
            $sheet2->fromArray([
                '', '', 'TOTAL', '',
                $tot2['awal'], $tot2['debet'], $tot2['kredit'], $tot2['akhir'], $tot2['baris'],
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('E6:H' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $widths2 = ['A' => 6, 'B' => 12, 'C' => 42, 'D' => 10,
            'E' => 18, 'F' => 20, 'G' => 22, 'H' => 18, 'I' => 13];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_KasBankDetail_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
    LAPORAN NERACA SALDO - LEVEL (menu I.H.G.3)
    ---------------------------------------------------------
    Kaidah ERP accounting (Trial Balance):
      * Saldo awal  = akumulasi jurnal POSTED sebelum tanggal awal
      * Mutasi      = jurnal POSTED di dalam periode (debet / kredit)
      * Saldo akhir = saldo awal + mutasi debet - mutasi kredit
      * Saldo disajikan net per akun pada sisi DEBET atau KREDIT
      * Level laporan = kedalaman COA. Seluruh akun transaksi dipetakan
        ke akun terdekat pada level <= level laporan, sehingga setiap
        rupiah jurnal dihitung satu kali dan TOTAL DEBET = TOTAL KREDIT
        (balance) tanpa double counting.
      * Cabang induk mencakup seluruh sub-cabang (branchjob.induk).
    ========================================================= */
    public function neracasaldo()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.G.3 */
        $data = $this->commonData('I.H.G.3', 'I.H.G.3/01');
        $data['title']        = "Laporan Neraca Saldo - Level";
        $data['jenisLaporan'] = 'neracasaldo';
        $data['pagejs']       = 'report/report.js';

        /* default periode: awal s/d akhir bulan tanggal login */
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));
        $data['tglRangeDefault'] = date('d-m-Y', strtotime($tglAwal))
                                 . ' - ' . date('d-m-Y', strtotime($tglAkhir));
        $data['levelDefault']    = 5;

        return $this->template->render('report/trans/v_neracasaldo', $data);
    }

    /* Parse filter tanggal / cabang / level neraca saldo dari POST */
    private function parseFilterNeracaSaldo()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = trim((string) $this->request->getPost('cabang'));
        $level    = (int) ($this->request->getPost('levelNeraca') ?? 5);
        if ($level < 1 || $level > 7) {
            $level = 5;
        }

        /* default periode: bulan berjalan dari tanggal login */
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));

        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta && $ta !== '1970-01-01') $tglAwal  = $ta;
            if ($tb && $tb !== '1970-01-01') $tglAkhir = $tb;
        }

        /* pastikan urutan tanggal benar */
        if (strtotime($tglAwal) > strtotime($tglAkhir)) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }

        return [
            'tgl_awal'  => $tglAwal,
            'tgl_akhir' => $tglAkhir,
            'cabang'    => $cabang,
            'level'     => $level,
        ];
    }

    /* Bind parameter query neraca saldo (urutan harus sama dengan ? di SQL) */
    private function bindNeracaSaldo($f)
    {
        return [
            $f['tgl_awal'],
            $f['tgl_akhir'],
            $f['cabang'] !== '' ? $f['cabang'] : null,
            (int) $f['level'],
        ];
    }

    /* CTE dasar neraca saldo (parameter: tgl_awal, tgl_akhir, cabang, level) */
    private function buildQueryNeracaSaldo()
    {
        return "
        WITH RECURSIVE parameter AS (
            SELECT ?::date    AS tgl_awal,
                   ?::date    AS tgl_akhir,
                   COALESCE(?::varchar, '') AS cabang,
                   LEAST(GREATEST(COALESCE(?::int, 5), 1), 7) AS level
        ),

        /* Batas saldo awal: transaksi tanggal 01 jam 00:00 s/d 04:00
           dianggap saldo awal (bukan mutasi periode).
           Untuk tgl_awal selain tanggal 01 berlaku aturan lama
           (trxdate < tgl_awal). */
        batas AS (
            SELECT
                CASE
                    WHEN EXTRACT(DAY FROM tgl_awal) = 1
                        THEN tgl_awal::TIMESTAMP + TIME '04:00'
                    ELSE tgl_awal::TIMESTAMP - INTERVAL '1 microsecond'
                END AS batas_saldo_awal
            FROM parameter
        ),

        /* ---------- 1. CAKUPAN CABANG (INDUK + SUB CABANG) ---------- */
        cabang_cakupan AS (
            SELECT TRIM(b.idbranch) AS idbranch
            FROM sc_mst.branchjob b
            CROSS JOIN parameter p
            WHERE p.cabang <> ''
              AND TRIM(b.idbranch) = p.cabang
            UNION ALL
            SELECT TRIM(b.idbranch)
            FROM sc_mst.branchjob b
            INNER JOIN cabang_cakupan cc
                ON TRIM(b.induk) = cc.idbranch
        ),

        /* ---------- 2. MUTASI JURNAL POSTED s/d TGL AKHIR ---------- */
        jurnal AS (
            SELECT TRIM(d.idcoa)               AS idcoa,
                   h.trxdate                    AS tgl,
                   COALESCE(d.debet, 0)         AS debet,
                   COALESCE(d.kredit, 0)        AS kredit,
                   TRIM(COALESCE(h.idbranch, '')) AS job
            FROM sc_trx.jurnal_dt d
            INNER JOIN sc_trx.jurnal_hd h
                ON h.id = d.jurnal_id
            CROSS JOIN parameter p
            WHERE TRIM(COALESCE(h.status, '')) = 'POSTED'
              AND TRIM(COALESCE(d.status, '')) = 'POSTED'
              AND COALESCE(TRIM(h.accounting_effect), 'YES') <> 'NO'
              AND h.trxdate <= p.tgl_akhir
              AND (   p.cabang = ''
                   OR TRIM(h.idbranch) = p.cabang
                   OR TRIM(h.idbranch) IN (SELECT idbranch FROM cabang_cakupan))
        ),

        /* ---------- 3. SALDO AWAL & MUTASI PER AKUN ---------- */
        mutasi AS (
            SELECT j.idcoa,
                   SUM(CASE WHEN j.tgl::TIMESTAMP <= b.batas_saldo_awal THEN j.debet  ELSE 0 END) AS debet_lalu,
                   SUM(CASE WHEN j.tgl::TIMESTAMP <= b.batas_saldo_awal THEN j.kredit ELSE 0 END) AS kredit_lalu,
                   SUM(CASE WHEN j.tgl::TIMESTAMP >  b.batas_saldo_awal THEN j.debet  ELSE 0 END) AS debet_periode,
                   SUM(CASE WHEN j.tgl::TIMESTAMP >  b.batas_saldo_awal THEN j.kredit ELSE 0 END) AS kredit_periode
            FROM jurnal j
            CROSS JOIN batas b
            GROUP BY j.idcoa
        ),

        /* ---------- 4. MASTER COA ---------- */
        coa AS (
            SELECT TRIM(c.idcoa)                     AS idcoa,
                   TRIM(c.nmcoa)                     AS nmcoa,
                   TRIM(COALESCE(c.induk, ''))       AS induk,
                   COALESCE(NULLIF(TRIM(c.level), ''),
                            LENGTH(TRIM(c.idcoa))::text)::int AS level,
                   UPPER(TRIM(COALESCE(c.groupcoa, ''))) AS groupcoa,
                   COALESCE(c.urut, 0)               AS urut
            FROM sc_mst.coa c
        ),

        /* ---------- 5. JALUR AKUN TRANSAKSI KE ATAS (PARENT) ---------- */
        jalur AS (
            SELECT m.idcoa  AS akun,
                   c.idcoa  AS node,
                   c.level  AS node_level,
                   0        AS depth
            FROM mutasi m
            INNER JOIN coa c
                ON c.idcoa = m.idcoa
            UNION ALL
            SELECT j.akun,
                   pt.idcoa,
                   pt.level,
                   j.depth + 1
            FROM jalur j
            INNER JOIN coa anak
                ON anak.idcoa = j.node
            INNER JOIN coa pt
                ON pt.idcoa = anak.induk
            CROSS JOIN parameter prm
            WHERE j.node_level > prm.level
              AND j.depth < 12
        ),

        /* ---------- 6. PEMETAAN KE AKUN LEVEL LAPORAN ---------- */
        petakan AS (
            SELECT j.akun,
                   COALESCE(
                       (ARRAY_AGG(j.node ORDER BY j.node_level DESC)
                            FILTER (WHERE j.node_level <= prm.level))[1],
                       (ARRAY_AGG(j.node ORDER BY j.node_level ASC))[1]
                   ) AS node
            FROM jalur j
            CROSS JOIN parameter prm
            GROUP BY j.akun
        ),

        /* ---------- 7. AGREGASI SALDO PER AKUN LEVEL LAPORAN ---------- */
        tb AS (
            SELECT pm.node                         AS idcoa,
                   ROUND(SUM(m.debet_lalu), 2)     AS debet_lalu,
                   ROUND(SUM(m.kredit_lalu), 2)    AS kredit_lalu,
                   ROUND(SUM(m.debet_periode), 2)  AS debet_periode,
                   ROUND(SUM(m.kredit_periode), 2) AS kredit_periode
            FROM petakan pm
            INNER JOIN mutasi m
                ON m.idcoa = pm.akun
            GROUP BY pm.node
        ),

        /* ---------- 7B. JOB / COST CENTER PER AKUN LEVEL LAPORAN ---------- */
        job_map AS (
            SELECT pm.node AS idcoa,
                   STRING_AGG(DISTINCT NULLIF(TRIM(j.job), ''), ', '
                              ORDER BY NULLIF(TRIM(j.job), '')) AS job
            FROM jurnal j
            INNER JOIN petakan pm
                ON pm.akun = j.idcoa
            WHERE TRIM(COALESCE(j.job, '')) <> ''
            GROUP BY pm.node
        )

        /* ---------- 8. PENYAJIAN NERACA SALDO ---------- */
        SELECT
            n.idcoa,
            n.nmcoa,
            TRIM(COALESCE(n.induk, '')) AS induk,
            n.level,
            n.groupcoa,
            CASE
                WHEN n.groupcoa IN ('AKTIVA', 'PASIVA', 'MODAL', 'LAIN-LAIN')
                    THEN 'NERACA'
                WHEN n.groupcoa IN ('PENDAPATAN', 'BIAYA',
                                    'PENDAPATAN DI LUAR USAHA', 'BIAYA DI LUAR USAHA')
                    THEN 'LABA RUGI'
                ELSE 'BELUM TERKLASIFIKASI'
            END AS kelompok,
            CASE WHEN ROUND(t.debet_lalu - t.kredit_lalu, 2) > 0
                 THEN ROUND(t.debet_lalu - t.kredit_lalu, 2) ELSE 0 END AS saldo_awal_debet,
            CASE WHEN ROUND(t.debet_lalu - t.kredit_lalu, 2) < 0
                 THEN ABS(ROUND(t.debet_lalu - t.kredit_lalu, 2)) ELSE 0 END AS saldo_awal_kredit,
            t.debet_periode   AS mutasi_debet,
            t.kredit_periode  AS mutasi_kredit,
            CASE WHEN ROUND(t.debet_lalu - t.kredit_lalu
                          + t.debet_periode - t.kredit_periode, 2) > 0
                 THEN ROUND(t.debet_lalu - t.kredit_lalu
                          + t.debet_periode - t.kredit_periode, 2) ELSE 0 END AS saldo_akhir_debet,
            CASE WHEN ROUND(t.debet_lalu - t.kredit_lalu
                          + t.debet_periode - t.kredit_periode, 2) < 0
                 THEN ABS(ROUND(t.debet_lalu - t.kredit_lalu
                          + t.debet_periode - t.kredit_periode, 2)) ELSE 0 END AS saldo_akhir_kredit,
            ROUND(t.debet_lalu - t.kredit_lalu, 2) AS saldo_awal_net,
            ROUND(t.debet_lalu - t.kredit_lalu
                + t.debet_periode - t.kredit_periode, 2) AS saldo_akhir_net,
            COALESCE(jb.job, '') AS job
        FROM tb t
        INNER JOIN coa n
            ON n.idcoa = t.idcoa
        LEFT JOIN job_map jb
            ON jb.idcoa = t.idcoa
        WHERE (   t.debet_lalu      <> 0
               OR t.kredit_lalu     <> 0
               OR t.debet_periode   <> 0
               OR t.kredit_periode  <> 0)
        ORDER BY TRIM(n.idcoa)";
    }

    /* Ringkasan (KPI + cek balance) dari query neraca saldo */
    private function buildRingkasanNeracaSaldo($sql)
    {
        return "SELECT
                    COUNT(*)                                            AS jml_akun,
                    COUNT(*) FILTER (WHERE x.kelompok = 'NERACA')       AS jml_neraca,
                    COUNT(*) FILTER (WHERE x.kelompok = 'LABA RUGI')    AS jml_laba_rugi,
                    COUNT(*) FILTER (WHERE x.kelompok = 'BELUM TERKLASIFIKASI')
                                                                        AS jml_belum_klasifikasi,
                    ROUND(COALESCE(SUM(x.saldo_awal_debet), 0), 2)      AS total_saldo_awal_debet,
                    ROUND(COALESCE(SUM(x.saldo_awal_kredit), 0), 2)     AS total_saldo_awal_kredit,
                    ROUND(COALESCE(SUM(x.mutasi_debet), 0), 2)          AS total_mutasi_debet,
                    ROUND(COALESCE(SUM(x.mutasi_kredit), 0), 2)         AS total_mutasi_kredit,
                    ROUND(COALESCE(SUM(x.saldo_akhir_debet), 0), 2)     AS total_saldo_akhir_debet,
                    ROUND(COALESCE(SUM(x.saldo_akhir_kredit), 0), 2)    AS total_saldo_akhir_kredit,
                    ROUND(COALESCE(SUM(x.saldo_awal_net), 0), 2)        AS total_saldo_awal_net,
                    ROUND(COALESCE(SUM(x.saldo_akhir_net), 0), 2)       AS total_saldo_akhir_net
                FROM (" . $sql . ") x";
    }

    /* Rekap per kelompok (sheet 2 Excel) */
    private function buildRekapKelompokNeracaSaldo($sql)
    {
        return "SELECT
                    x.kelompok,
                    COUNT(*)                                            AS jml_akun,
                    ROUND(COALESCE(SUM(x.saldo_awal_debet), 0), 2)      AS saldo_awal_debet,
                    ROUND(COALESCE(SUM(x.saldo_awal_kredit), 0), 2)     AS saldo_awal_kredit,
                    ROUND(COALESCE(SUM(x.mutasi_debet), 0), 2)          AS mutasi_debet,
                    ROUND(COALESCE(SUM(x.mutasi_kredit), 0), 2)         AS mutasi_kredit,
                    ROUND(COALESCE(SUM(x.saldo_akhir_debet), 0), 2)     AS saldo_akhir_debet,
                    ROUND(COALESCE(SUM(x.saldo_akhir_kredit), 0), 2)    AS saldo_akhir_kredit
                FROM (" . $sql . ") x
                GROUP BY x.kelompok
                ORDER BY CASE x.kelompok
                            WHEN 'NERACA' THEN 1
                            WHEN 'LABA RUGI' THEN 2
                            ELSE 3
                         END";
    }

    /* Normalisasi ringkasan menjadi angka + status balance */
    private function normalisasiRingkasanNeracaSaldo($row)
    {
        $row = is_array($row) ? $row : [];
        $f = static function ($key) use ($row) { return (float) ($row[$key] ?? 0); };
        $i = static function ($key) use ($row) { return (int) ($row[$key] ?? 0); };

        $selisih = round($f('total_saldo_akhir_debet') - $f('total_saldo_akhir_kredit'), 2);

        return [
            'jml_akun'                 => $i('jml_akun'),
            'jml_neraca'               => $i('jml_neraca'),
            'jml_laba_rugi'            => $i('jml_laba_rugi'),
            'jml_belum_klasifikasi'    => $i('jml_belum_klasifikasi'),
            'total_saldo_awal_debet'   => $f('total_saldo_awal_debet'),
            'total_saldo_awal_kredit'  => $f('total_saldo_awal_kredit'),
            'total_mutasi_debet'       => $f('total_mutasi_debet'),
            'total_mutasi_kredit'      => $f('total_mutasi_kredit'),
            'total_saldo_akhir_debet'  => $f('total_saldo_akhir_debet'),
            'total_saldo_akhir_kredit' => $f('total_saldo_akhir_kredit'),
            'total_saldo_awal_net'     => $f('total_saldo_awal_net'),
            'total_saldo_akhir_net'    => $f('total_saldo_akhir_net'),
            'selisih_akhir'            => $selisih,
            'balance'                  => (abs($selisih) < 0.005),
        ];
    }

    public function previewLaporanNeracaSaldo()
    {
        $f    = $this->parseFilterNeracaSaldo();
        $bind = $this->bindNeracaSaldo($f);

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $sql = $this->buildQueryNeracaSaldo();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanNeracaSaldo($sql), $bind);
        if ($rekap === false) {
            log_message('error', 'Neraca Saldo ringkasan gagal: ' . print_r($this->db->error(), true));
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Query ringkasan gagal.',
            ]);
        }
        $rekap = $rekap->getRowArray();

        $ringkasan = $this->normalisasiRingkasanNeracaSaldo($rekap);
        $total     = $ringkasan['jml_akun'];
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $data   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind);
        if ($data === false) {
            log_message('error', 'Neraca Saldo data gagal: ' . print_r($this->db->error(), true));
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Query data gagal.',
            ]);
        }

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $data->getResultArray(),
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $ringkasan,
            'filter'     => $f,
        ]);
    }

    public function downloadLaporanNeracaSaldo()
    {
        $f    = $this->parseFilterNeracaSaldo();
        $bind = $this->bindNeracaSaldo($f);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryNeracaSaldo();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanNeracaSaldo(
            $this->db->query($this->buildRingkasanNeracaSaldo($sql), $bind)->getRowArray()
        );

        $periodeInfo = date('d/m/Y', strtotime($f['tgl_awal'])) . ' s/d '
                     . date('d/m/Y', strtotime($f['tgl_akhir']));
        $infoFilter  = 'Cabang : ' . ($f['cabang'] !== '' ? $f['cabang'] : 'SEMUA')
                     . '   |   Level COA : ' . (int) $f['level'];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Neraca Saldo');

        $sheet->setCellValue('A1', 'LAPORAN NERACA SALDO (TRIAL BALANCE) - LEVEL ' . (int) $f['level']);
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:I3');
        $sheet->setCellValue('A4',
            'Saldo Awal : ' . number_format($kpi['total_saldo_awal_net'], 2, ',', '.')
            . '   |   Mutasi Debet : ' . number_format($kpi['total_mutasi_debet'], 2, ',', '.')
            . '   |   Mutasi Kredit : ' . number_format($kpi['total_mutasi_kredit'], 2, ',', '.')
            . '   |   Saldo Akhir : ' . number_format($kpi['total_saldo_akhir_net'], 2, ',', '.')
            . '   |   Selisih : ' . number_format($kpi['selisih_akhir'], 2, ',', '.')
            . '   |   Status : ' . ($kpi['balance'] ? 'BALANCE' : 'TIDAK BALANCE')
            . '   |   Jumlah Akun : ' . $kpi['jml_akun']);
        $sheet->mergeCells('A4:I4');
        $sheet->getStyle('A4')->getFont()->setBold(true);
        $sheet->getStyle('A4')->getFont()->setColor(
            new \PhpOffice\PhpSpreadsheet\Style\Color(
                $kpi['balance'] ? 'FF059669' : 'FFDC2626'
            )
        );

        $headers = [
            'COA', 'Nama', 'Induk',
            'Saldo Awal', 'Debet', 'Kredit', 'Saldo Akhir',
            'LEVEL_', 'Job',
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:I6')->getFont()->setBold(true);
        $sheet->getStyle('A6:I6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:I6')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Neraca Saldo query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;
            $level = (int) ($r['level'] ?? 0);

            $sheet->fromArray([
                trim((string) ($r['idcoa'] ?? '')),
                trim((string) ($r['nmcoa'] ?? '')),
                trim((string) ($r['induk'] ?? '')),
                (float) ($r['saldo_awal_net'] ?? 0),
                (float) ($r['mutasi_debet'] ?? 0),
                (float) ($r['mutasi_kredit'] ?? 0),
                (float) ($r['saldo_akhir_net'] ?? 0),
                $level,
                trim((string) ($r['job'] ?? '')),
            ], null, 'A' . $rowNum, true);

            if ($level <= 2) {
                $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF2F2F2');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A7:I7');
            $rowNum = 8;
        } else {
            $sheet->fromArray([
                '', 'TOTAL', '',
                $kpi['total_saldo_awal_net'],
                $kpi['total_mutasi_debet'], $kpi['total_mutasi_kredit'],
                $kpi['total_saldo_akhir_net'],
                '', '',
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['D', 'E', 'F', 'G'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 18, 'B' => 48, 'C' => 12,
            'D' => 18, 'E' => 18, 'F' => 18, 'G' => 18,
            'H' => 8, 'I' => 18,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : REKAP PER KELOMPOK ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Kelompok');

        $sheet2->setCellValue('A1', 'REKAP NERACA SALDO PER KELOMPOK');
        $sheet2->mergeCells('A1:I1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet2->mergeCells('A2:I2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:I3');

        $headers2 = [
            'No', 'Kelompok', 'Jumlah Akun',
            'Saldo Awal Debet', 'Saldo Awal Kredit',
            'Mutasi Debet', 'Mutasi Kredit',
            'Saldo Akhir Debet', 'Saldo Akhir Kredit',
        ];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:I5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:I5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:I5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildRekapKelompokNeracaSaldo($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Neraca Saldo rekap gagal: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 6;
        $no2  = 0;
        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;
            $sheet2->fromArray([
                $no2,
                trim((string) ($s['kelompok'] ?? '')),
                (int) ($s['jml_akun'] ?? 0),
                (float) ($s['saldo_awal_debet'] ?? 0),
                (float) ($s['saldo_awal_kredit'] ?? 0),
                (float) ($s['mutasi_debet'] ?? 0),
                (float) ($s['mutasi_kredit'] ?? 0),
                (float) ($s['saldo_akhir_debet'] ?? 0),
                (float) ($s['saldo_akhir_kredit'] ?? 0),
            ], null, 'A' . $row2, true);
            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:I6');
            $row2 = 7;
        } else {
            $sheet2->fromArray([
                '', 'TOTAL', $kpi['jml_akun'],
                $kpi['total_saldo_awal_debet'], $kpi['total_saldo_awal_kredit'],
                $kpi['total_mutasi_debet'], $kpi['total_mutasi_kredit'],
                $kpi['total_saldo_akhir_debet'], $kpi['total_saldo_akhir_kredit'],
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        foreach (['D', 'E', 'F', 'G', 'H', 'I'] as $col) {
            $sheet2->getStyle("{$col}6:{$col}" . max(6, $row2 - 1))
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths2 = [
            'A' => 6, 'B' => 24, 'C' => 14, 'D' => 18, 'E' => 18,
            'F' => 18, 'G' => 18, 'H' => 18, 'I' => 18,
        ];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_NeracaSaldo_Level' . (int) $f['level'] . '_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
    LAPORAN JURNAL TRANSAKSI (menu I.H.G.2)
    ---------------------------------------------------------
    Kaidah ERP accounting (General Journal / Journal Listing):
      * Menampilkan jurnal beserta baris detail (COA, debet, kredit)
      * Filter periode, cabang (induk + sub-cabang), status jurnal,
        tipe jurnal, nomor bukti, dan kode akun
      * Setiap jurnal divalidasi balance: SUM(debet-kredit) = 0
        dihitung dari SELURUH baris jurnal (bukan hanya baris
        hasil filter), sehingga cek balance tetap sahih
      * Status efektif mengikuti status header & baris jurnal;
        jurnal dengan accounting_effect = 'NO' tidak dihitung
      * Hanya jurnal POSTED yang masuk laporan default
        (CANCELLED dapat ditampilkan melalui filter status)
      * Ringkasan: total debet, total kredit, selisih, jumlah jurnal,
        jumlah baris dan jumlah jurnal tidak balance
    ========================================================= */
    public function jurnaltransaksi()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.G.2 */
        $data = $this->commonData('I.H.G.2', 'I.H.G.2/01');
        $data['title']        = "Laporan Jurnal Transaksi";
        $data['jenisLaporan'] = 'jurnaltransaksi';
        $data['pagejs']       = 'report/report.js';

        /* default periode: awal s/d akhir bulan tanggal login */
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));
        $data['tglRangeDefault'] = date('d-m-Y', strtotime($tglAwal))
                                 . ' - ' . date('d-m-Y', strtotime($tglAkhir));
        $data['statusDefault']   = 'POSTED';

        /* daftar tipe jurnal untuk filter */
        $data['journalTypes'] = $this->db
            ->query("SELECT DISTINCT TRIM(journal_type) AS jt
                     FROM sc_trx.jurnal_hd
                     WHERE TRIM(COALESCE(journal_type, '')) <> ''
                     ORDER BY 1")
            ->getResultArray();

        return $this->template->render('report/trans/v_jurnaltransaksi', $data);
    }

    /* Parse filter jurnal transaksi dari POST */
    private function parseFilterJurnalTransaksi()
    {
        $tglrange    = $this->request->getPost('tglrange');
        $cabang      = trim((string) $this->request->getPost('cabang'));
        $status      = strtoupper(trim((string) $this->request->getPost('statusJurnal')));
        $journalType = strtoupper(trim((string) $this->request->getPost('journalType')));
        $docno       = trim((string) $this->request->getPost('docno'));
        $kdprk       = trim((string) $this->request->getPost('kdprk'));

        if (!in_array($status, ['POSTED', 'CANCELLED', 'ALL', 'SEMUA'], true)) {
            $status = 'POSTED';
        }
        if ($status === 'SEMUA') $status = 'ALL';

        /* default periode: bulan berjalan dari tanggal login */
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));

        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta && $ta !== '1970-01-01') $tglAwal  = $ta;
            if ($tb && $tb !== '1970-01-01') $tglAkhir = $tb;
        }

        if (strtotime($tglAwal) > strtotime($tglAkhir)) {
            [$tglAwal, $tglAkhir] = [$tglAkhir, $tglAwal];
        }

        return [
            'tgl_awal'     => $tglAwal,
            'tgl_akhir'    => $tglAkhir,
            'cabang'       => $cabang,
            'status'       => $status,
            'journal_type' => $journalType,
            'docno'        => $docno,
            'kdprk'        => $kdprk,
        ];
    }

    /* Bind parameter jurnal transaksi (urutan sesuai ? pada SQL) */
    private function bindJurnalTransaksi($f)
    {
        return [
            $f['tgl_awal'],
            $f['tgl_akhir'],
            $f['cabang'] !== '' ? $f['cabang'] : null,
            in_array($f['status'], ['', 'ALL'], true) ? null : $f['status'],
            $f['journal_type'] !== '' ? $f['journal_type'] : null,
            $f['docno'] !== '' ? $f['docno'] : null,
            $f['kdprk'] !== '' ? $f['kdprk'] : null,
        ];
    }

    /* CTE dasar jurnal transaksi (7 parameter ? berurutan) */
    private function buildQueryJurnalTransaksi()
    {
        return "
        WITH RECURSIVE parameter AS (
            SELECT ?::date AS tgl_awal,
                   ?::date AS tgl_akhir,
                   COALESCE(?::varchar, '') AS cabang,
                   COALESCE(?::varchar, '') AS status_jurnal,
                   COALESCE(?::varchar, '') AS journal_type,
                   COALESCE(?::varchar, '') AS docno,
                   COALESCE(?::varchar, '') AS kdprk
        ),

        /* ---------- 1. CAKUPAN CABANG (INDUK + SUB CABANG) ---------- */
        cabang_cakupan AS (
            SELECT TRIM(b.idbranch) AS idbranch
            FROM sc_mst.branchjob b
            CROSS JOIN parameter p
            WHERE p.cabang <> ''
              AND TRIM(b.idbranch) = p.cabang
            UNION ALL
            SELECT TRIM(b.idbranch)
            FROM sc_mst.branchjob b
            INNER JOIN cabang_cakupan cc
                ON TRIM(b.induk) = cc.idbranch
        ),

        /* ---------- 2. BARIS JURNAL (FILTER HEADER) ---------- */
        baris AS (
            SELECT
                h.id                                        AS jurnal_id,
                d.id                                        AS baris_id,
                h.trxdate                                   AS tgl,
                TRIM(COALESCE(h.docno, ''))                 AS docno,
                TRIM(COALESCE(h.journal_type, ''))          AS journal_type,
                TRIM(COALESCE(h.module, ''))                AS module,
                TRIM(COALESCE(d.ref_docno, ''))             AS ref_docno,
                TRIM(COALESCE(d.idcoa, ''))                 AS idcoa,
                TRIM(COALESCE(c.nmcoa, ''))                 AS nmcoa,
                TRIM(REPLACE(REPLACE(
                    COALESCE(
                        NULLIF(TRIM(d.keterangan), ''),
                        NULLIF(TRIM(d.source_description), ''),
                        NULLIF(TRIM(h.keterangan), ''),
                        ''
                    ), CHR(13), ' '), CHR(10), ' '))        AS keterangan,
                COALESCE(d.debet, 0)                        AS debet,
                COALESCE(d.kredit, 0)                       AS kredit,
                TRIM(COALESCE(
                    NULLIF(TRIM(b.nmbranch), ''),
                    NULLIF(TRIM(h.cabang), ''),
                    NULLIF(TRIM(h.idbranch), ''),
                    ''
                ))                                          AS cabang,
                TRIM(COALESCE(NULLIF(TRIM(d.currcode), ''),
                              NULLIF(TRIM(h.currcode), ''), 'IDR')) AS currcode,
                TRIM(COALESCE(h.status, ''))                AS status,
                COALESCE(d.seq, 0)                          AS seq
            FROM sc_trx.jurnal_dt d
            INNER JOIN sc_trx.jurnal_hd h
                ON h.id = d.jurnal_id
            LEFT JOIN sc_mst.coa c
                ON TRIM(c.idcoa) = TRIM(d.idcoa)
            LEFT JOIN sc_mst.branchjob b
                ON TRIM(b.idbranch) = TRIM(h.idbranch)
            CROSS JOIN parameter p
            WHERE h.trxdate BETWEEN p.tgl_awal AND p.tgl_akhir
              AND (   p.status_jurnal = ''
                   OR TRIM(COALESCE(NULLIF(TRIM(d.status), ''), h.status, ''))
                        = p.status_jurnal)
              AND COALESCE(TRIM(h.accounting_effect), 'YES') <> 'NO'
              AND (   p.journal_type = ''
                   OR TRIM(COALESCE(h.journal_type, '')) = p.journal_type)
              AND (   p.cabang = ''
                   OR TRIM(h.idbranch) = p.cabang
                   OR TRIM(h.idbranch) IN (SELECT idbranch FROM cabang_cakupan))
        ),

        /* ---------- 3. CEK BALANCE PER JURNAL (SELURUH BARIS) ---------- */
        cek AS (
            SELECT b.jurnal_id,
                   ROUND(SUM(b.debet - b.kredit), 2) AS selisih
            FROM baris b
            GROUP BY b.jurnal_id
        )

        /* ---------- 4. PENYAJIAN JURNAL TRANSAKSI ---------- */
        SELECT
            b.jurnal_id,
            b.baris_id,
            b.tgl,
            b.docno,
            b.journal_type,
            b.module,
            b.ref_docno,
            b.idcoa,
            b.nmcoa,
            b.keterangan,
            b.debet,
            b.kredit,
            b.cabang,
            b.currcode,
            b.status,
            c.selisih AS selisih_jurnal,
            CASE WHEN ABS(c.selisih) < 0.005
                 THEN 'BALANCE' ELSE 'TIDAK BALANCE' END AS cek_balance
        FROM baris b
        INNER JOIN cek c
            ON c.jurnal_id = b.jurnal_id
        CROSS JOIN parameter p
        WHERE (   p.docno = ''
               OR b.docno ILIKE '%' || p.docno || '%')
          AND (   p.kdprk = ''
               OR b.idcoa = p.kdprk)
        ORDER BY b.tgl, CONVERT_TO(b.docno, 'UTF8'), b.jurnal_id, b.seq, b.baris_id";
    }

    /* Ringkasan jurnal transaksi (KPI + cek balance) */
    private function buildRingkasanJurnalTransaksi($sql)
    {
        return "SELECT
                    COUNT(*)                                            AS jml_baris,
                    COUNT(DISTINCT x.jurnal_id)                         AS jml_jurnal,
                    COUNT(DISTINCT x.jurnal_id) FILTER (
                        WHERE x.cek_balance = 'TIDAK BALANCE')          AS jml_tidak_balance,
                    ROUND(COALESCE(SUM(x.debet), 0), 2)                 AS total_debet,
                    ROUND(COALESCE(SUM(x.kredit), 0), 2)                AS total_kredit,
                    ROUND(COALESCE(SUM(x.debet), 0)
                        - COALESCE(SUM(x.kredit), 0), 2)                AS selisih
                FROM (" . $sql . ") x";
    }

    /* Rekap per tipe jurnal (sheet 2 Excel) */
    private function buildRekapTipeJurnalTransaksi($sql)
    {
        return "SELECT
                    COALESCE(NULLIF(x.journal_type, ''), '(TANPA TIPE)') AS journal_type,
                    COUNT(DISTINCT x.jurnal_id)                          AS jml_jurnal,
                    COUNT(*)                                             AS jml_baris,
                    ROUND(COALESCE(SUM(x.debet), 0), 2)                  AS debet,
                    ROUND(COALESCE(SUM(x.kredit), 0), 2)                 AS kredit,
                    ROUND(COALESCE(SUM(x.debet), 0)
                        - COALESCE(SUM(x.kredit), 0), 2)                 AS selisih
                FROM (" . $sql . ") x
                GROUP BY 1
                ORDER BY 1";
    }

    /* Rekap per akun (sheet 3 Excel) */
    private function buildRekapAkunJurnalTransaksi($sql)
    {
        return "SELECT
                    x.idcoa,
                    MAX(x.nmcoa)                                        AS nmcoa,
                    COUNT(*)                                            AS jml_baris,
                    ROUND(COALESCE(SUM(x.debet), 0), 2)                 AS debet,
                    ROUND(COALESCE(SUM(x.kredit), 0), 2)                AS kredit,
                    ROUND(COALESCE(SUM(x.debet), 0)
                        - COALESCE(SUM(x.kredit), 0), 2)                AS saldo
                FROM (" . $sql . ") x
                GROUP BY x.idcoa
                ORDER BY CONVERT_TO(x.idcoa, 'UTF8')";
    }

    /* Normalisasi ringkasan jurnal transaksi */
    private function normalisasiRingkasanJurnalTransaksi($row)
    {
        $row = is_array($row) ? $row : [];
        $f = static function ($key) use ($row) { return (float) ($row[$key] ?? 0); };
        $i = static function ($key) use ($row) { return (int) ($row[$key] ?? 0); };

        $selisih = round($f('total_debet') - $f('total_kredit'), 2);

        return [
            'jml_baris'         => $i('jml_baris'),
            'jml_jurnal'        => $i('jml_jurnal'),
            'jml_tidak_balance' => $i('jml_tidak_balance'),
            'total_debet'       => $f('total_debet'),
            'total_kredit'      => $f('total_kredit'),
            'selisih'           => $selisih,
            'balance'           => (abs($selisih) < 0.005),
            'jurnal_balance'    => ($i('jml_tidak_balance') === 0),
        ];
    }

    public function previewLaporanJurnalTransaksi()
    {
        $f    = $this->parseFilterJurnalTransaksi();
        $bind = $this->bindJurnalTransaksi($f);

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $sql = $this->buildQueryJurnalTransaksi();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanJurnalTransaksi($sql), $bind);
        if ($rekap === false) {
            log_message('error', 'Jurnal Transaksi ringkasan gagal: ' . print_r($this->db->error(), true));
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Query ringkasan gagal.',
            ]);
        }
        $ringkasan = $this->normalisasiRingkasanJurnalTransaksi($rekap->getRowArray());

        $total     = $ringkasan['jml_baris'];
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $data   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind);
        if ($data === false) {
            log_message('error', 'Jurnal Transaksi data gagal: ' . print_r($this->db->error(), true));
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Query data gagal.',
            ]);
        }

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $data->getResultArray(),
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $ringkasan,
            'filter'     => $f,
        ]);
    }

    public function downloadLaporanJurnalTransaksi()
    {
        $f    = $this->parseFilterJurnalTransaksi();
        $bind = $this->bindJurnalTransaksi($f);

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryJurnalTransaksi();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanJurnalTransaksi(
            $this->db->query($this->buildRingkasanJurnalTransaksi($sql), $bind)->getRowArray()
        );

        $periodeInfo = date('d/m/Y', strtotime($f['tgl_awal'])) . ' s/d '
                     . date('d/m/Y', strtotime($f['tgl_akhir']));
        $infoFilter  = 'Cabang : ' . ($f['cabang'] !== '' ? $f['cabang'] : 'SEMUA')
                     . '   |   Status : ' . (in_array($f['status'], ['', 'ALL'], true) ? 'SEMUA' : $f['status'])
                     . '   |   Tipe Jurnal : ' . ($f['journal_type'] !== '' ? $f['journal_type'] : 'SEMUA')
                     . '   |   No. Bukti : ' . ($f['docno'] !== '' ? $f['docno'] : 'SEMUA')
                     . '   |   Akun : ' . ($f['kdprk'] !== '' ? $f['kdprk'] : 'SEMUA');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jurnal Transaksi');

        $sheet->setCellValue('A1', 'LAPORAN JURNAL TRANSAKSI (GENERAL JOURNAL)');
        $sheet->mergeCells('A1:P1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:P3');
        $sheet->setCellValue('A4',
            'Total Debet : ' . number_format($kpi['total_debet'], 2, ',', '.')
            . '   |   Total Kredit : ' . number_format($kpi['total_kredit'], 2, ',', '.')
            . '   |   Selisih : ' . number_format($kpi['selisih'], 2, ',', '.')
            . '   |   Status : ' . ($kpi['jurnal_balance'] ? 'SEMUA JURNAL BALANCE' : 'ADA JURNAL TIDAK BALANCE')
            . '   |   Jurnal : ' . $kpi['jml_jurnal']
            . '   |   Baris : ' . $kpi['jml_baris']
            . '   |   Jurnal Tidak Balance : ' . $kpi['jml_tidak_balance']);
        $sheet->mergeCells('A4:P4');
        $sheet->getStyle('A4')->getFont()->setBold(true);
        $sheet->getStyle('A4')->getFont()->setColor(
            new \PhpOffice\PhpSpreadsheet\Style\Color(
                $kpi['jurnal_balance'] ? 'FF059669' : 'FFDC2626'
            )
        );

        $headers = [
            'No', 'ID Jurnal', 'Tanggal', 'No. Bukti', 'Tipe Jurnal', 'Modul',
            'No. Referensi', 'Kode Akun', 'Nama Akun', 'Keterangan',
            'Debet', 'Kredit', 'Cabang', 'Mata Uang', 'Status', 'Cek Balance',
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:P6')->getFont()->setBold(true);
        $sheet->getStyle('A6:P6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:P6')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Jurnal Transaksi query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;
            $tgl = !empty($r['tgl']) ? date('d/m/Y', strtotime($r['tgl'])) : '';

            $sheet->fromArray([
                $no,
                (int) ($r['jurnal_id'] ?? 0),
                $tgl,
                trim((string) ($r['docno'] ?? '')),
                trim((string) ($r['journal_type'] ?? '')),
                trim((string) ($r['module'] ?? '')),
                trim((string) ($r['ref_docno'] ?? '')),
                trim((string) ($r['idcoa'] ?? '')),
                trim((string) ($r['nmcoa'] ?? '')),
                trim((string) ($r['keterangan'] ?? '')),
                (float) ($r['debet'] ?? 0),
                (float) ($r['kredit'] ?? 0),
                trim((string) ($r['cabang'] ?? '')),
                trim((string) ($r['currcode'] ?? '')),
                trim((string) ($r['status'] ?? '')),
                trim((string) ($r['cek_balance'] ?? '')),
            ], null, 'A' . $rowNum, true);

            if (($r['cek_balance'] ?? '') !== 'BALANCE'
                || strtoupper(trim((string) ($r['status'] ?? ''))) !== 'POSTED') {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFont()
                    ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFDC2626'));
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada data untuk filter yang dipilih.');
            $sheet->mergeCells('A7:P7');
            $rowNum = 8;
        } else {
            $sheet->fromArray([
                '', '', '', '', '', '', '', '', 'TOTAL', '',
                $kpi['total_debet'], $kpi['total_kredit'],
                '', '', '', ($kpi['jurnal_balance'] ? 'BALANCE' : 'TIDAK BALANCE'),
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['K', 'L'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 6, 'B' => 10, 'C' => 12, 'D' => 22, 'E' => 13, 'F' => 14,
            'G' => 22, 'H' => 12, 'I' => 38, 'J' => 45,
            'K' => 18, 'L' => 18, 'M' => 26, 'N' => 9, 'O' => 12, 'P' => 14,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : REKAP TIPE JURNAL ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Tipe Jurnal');

        $sheet2->setCellValue('A1', 'REKAP JURNAL TRANSAKSI PER TIPE JURNAL');
        $sheet2->mergeCells('A1:G1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet2->mergeCells('A2:G2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:G3');

        $headers2 = [
            'No', 'Tipe Jurnal', 'Jumlah Jurnal', 'Jumlah Baris',
            'Debet', 'Kredit', 'Selisih',
        ];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:G5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:G5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:G5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildRekapTipeJurnalTransaksi($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Jurnal Transaksi rekap tipe gagal: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 6;
        $no2  = 0;
        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;
            $sheet2->fromArray([
                $no2,
                trim((string) ($s['journal_type'] ?? '')),
                (int) ($s['jml_jurnal'] ?? 0),
                (int) ($s['jml_baris'] ?? 0),
                (float) ($s['debet'] ?? 0),
                (float) ($s['kredit'] ?? 0),
                (float) ($s['selisih'] ?? 0),
            ], null, 'A' . $row2, true);
            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:G6');
            $row2 = 7;
        } else {
            $sheet2->fromArray([
                '', 'TOTAL', $kpi['jml_jurnal'], $kpi['jml_baris'],
                $kpi['total_debet'], $kpi['total_kredit'], $kpi['selisih'],
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:G{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:G{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        foreach (['E', 'F', 'G'] as $col) {
            $sheet2->getStyle("{$col}6:{$col}" . max(6, $row2 - 1))
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths2 = ['A' => 6, 'B' => 20, 'C' => 15, 'D' => 14, 'E' => 18, 'F' => 18, 'G' => 16];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= SHEET 3 : REKAP PER AKUN ================= */
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Rekap Akun');

        $sheet3->setCellValue('A1', 'REKAP JURNAL TRANSAKSI PER AKUN (COA)');
        $sheet3->mergeCells('A1:G1');
        $sheet3->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet3->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet3->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet3->mergeCells('A2:G2');
        $sheet3->setCellValue('A3', $infoFilter);
        $sheet3->mergeCells('A3:G3');

        $headers3 = [
            'No', 'Kode Akun', 'Nama Akun', 'Jumlah Baris',
            'Debet', 'Kredit', 'Saldo (D - K)',
        ];
        $sheet3->fromArray($headers3, null, 'A5');
        $sheet3->getStyle('A5:G5')->getFont()->setBold(true);
        $sheet3->getStyle('A5:G5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet3->getStyle('A5:G5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query3 = $this->db->query($this->buildRekapAkunJurnalTransaksi($sql), $bind);
        if ($query3 === false) {
            log_message('error', 'Jurnal Transaksi rekap akun gagal: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row3 = 6;
        $no3  = 0;
        $tot3 = ['baris' => 0, 'debet' => 0, 'kredit' => 0, 'saldo' => 0];
        while ($a = $query3->getUnbufferedRow('array')) {
            $no3++;
            $debet  = (float) ($a['debet'] ?? 0);
            $kredit = (float) ($a['kredit'] ?? 0);
            $saldo  = (float) ($a['saldo'] ?? 0);
            $baris  = (int) ($a['jml_baris'] ?? 0);

            $sheet3->fromArray([
                $no3,
                trim((string) ($a['idcoa'] ?? '')),
                trim((string) ($a['nmcoa'] ?? '')),
                $baris,
                $debet,
                $kredit,
                $saldo,
            ], null, 'A' . $row3, true);

            $tot3['baris']  += $baris;
            $tot3['debet']  += $debet;
            $tot3['kredit'] += $kredit;
            $tot3['saldo']  += $saldo;

            $row3++;
        }

        if ($no3 === 0) {
            $sheet3->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet3->mergeCells('A6:G6');
            $row3 = 7;
        } else {
            $sheet3->fromArray([
                '', 'TOTAL', '', $tot3['baris'],
                $tot3['debet'], $tot3['kredit'], $tot3['saldo'],
            ], null, 'A' . $row3, true);
            $sheet3->getStyle("A{$row3}:G{$row3}")->getFont()->setBold(true);
            $sheet3->getStyle("A{$row3}:G{$row3}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row3++;
        }

        foreach (['E', 'F', 'G'] as $col) {
            $sheet3->getStyle("{$col}6:{$col}" . max(6, $row3 - 1))
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths3 = ['A' => 6, 'B' => 12, 'C' => 45, 'D' => 13, 'E' => 18, 'F' => 18, 'G' => 18];
        foreach ($widths3 as $col => $w) {
            $sheet3->getColumnDimension($col)->setWidth($w);
        }
        $sheet3->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_JurnalTransaksi_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
    LAPORAN LABA RUGI
    ========================================================= */
    public function labarugi()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Laba Rugi";
        $data['jenisLaporan'] = 'labarugi';
        $data['pagejs']       = 'report/report.js';

        // =========================
        // AUTO-FILL: tanggal akhir bulan dari logindate
        // =========================
        $logindate = session()->get('logindate') ?? date('Y-m-d');
        $tglAkhirBulan = date('Y-m-t', strtotime($logindate));  // 'Y-m-t' = last day of month
        $data['tglAkhirBulan'] = $tglAkhirBulan;

        return $this->template->render('report/trans/v_labarugi', $data);
    }

    private function buildQueryLabaRugi($tgl, $cabang)
    {
        // Escape nilai string dengan helper CI4 (aman dari SQL injection)
        $tglEsc    = $this->db->escape($tgl);       // → "'2026-10-31'"
        $cabangEsc = $this->db->escape($cabang);    // → "''" atau "'CBG01'"

        $sql = "
        WITH parameter AS (
            SELECT
                CAST({$tglEsc} AS date)    AS tgl_laporan,
                CAST({$cabangEsc} AS varchar) AS cabang
        ),
        mutasi AS (
            SELECT
                jd.idcoa,
                jh.trxdate,
                COALESCE(TRIM(jh.idbranch), 'PUSAT') AS job,
                SUM(jd.debet - jd.kredit) AS saldo
            FROM sc_trx.jurnal_dt jd
            JOIN sc_trx.jurnal_hd jh ON jh.id = jd.jurnal_id
            WHERE jd.status = 'POSTED'
              AND (
                  (SELECT cabang FROM parameter) = ''
                  OR TRIM(jh.idbranch) = TRIM((SELECT cabang FROM parameter))
              )
              AND jh.trxdate <= (SELECT tgl_laporan FROM parameter)
            GROUP BY jd.idcoa, jh.trxdate, TRIM(jh.idbranch)
        ),
        rekap AS (
            SELECT
                m.idcoa,
                m.job,
                SUM(CASE
                    WHEN m.trxdate BETWEEN
                        (DATE_TRUNC('month', (SELECT tgl_laporan FROM parameter)) - INTERVAL '1 year')
                        AND
                        ((SELECT tgl_laporan FROM parameter) - INTERVAL '1 year')
                    THEN m.saldo ELSE 0 END) AS bulan_lalu,
                SUM(CASE
                    WHEN m.trxdate BETWEEN
                        DATE_TRUNC('month', (SELECT tgl_laporan FROM parameter))
                        AND
                        (SELECT tgl_laporan FROM parameter)
                    THEN m.saldo ELSE 0 END) AS bulan_berjalan,
                SUM(CASE
                    WHEN m.trxdate BETWEEN
                        DATE_TRUNC('year', (SELECT tgl_laporan FROM parameter))
                        AND
                        (SELECT tgl_laporan FROM parameter)
                    THEN m.saldo ELSE 0 END) AS tahun_berjalan
            FROM mutasi m
            GROUP BY m.idcoa, m.job
        )
        SELECT
            CASE
                WHEN TRIM(c.groupcoa) = 'PENDAPATAN' THEN 'PENDAPATAN'
                WHEN TRIM(c.groupcoa) = 'BIAYA' THEN 'HARGA POKOK PENJUALAN'
                WHEN TRIM(c.groupcoa) = 'PENDAPATAN DI LUAR USAHA' THEN 'BEBAN OPERASIONAL'
                WHEN TRIM(c.groupcoa) = 'BIAYA DI LUAR USAHA' THEN 'PENDAPATAN / BIAYA LAIN-LAIN'
                ELSE 'LAIN-LAIN'
            END AS parent,
            TRIM(c.nmcoa) AS description,
            COALESCE(r.bulan_lalu, 0)     AS bulan_lalu,
            COALESCE(r.bulan_berjalan, 0) AS bulan_berjalan,
            COALESCE(r.tahun_berjalan, 0) AS tahun_berjalan,
            COALESCE(r.job, '-')          AS job
        FROM rekap r
        JOIN sc_mst.coa c ON TRIM(c.idcoa) = TRIM(r.idcoa)
        WHERE TRIM(c.groupcoa) IN (
            'PENDAPATAN',
            'BIAYA',
            'PENDAPATAN DI LUAR USAHA',
            'BIAYA DI LUAR USAHA'
        )
        ORDER BY
            CASE TRIM(c.groupcoa)
                WHEN 'PENDAPATAN' THEN 1
                WHEN 'BIAYA' THEN 2
                WHEN 'PENDAPATAN DI LUAR USAHA' THEN 3
                WHEN 'BIAYA DI LUAR USAHA' THEN 4
                ELSE 5
            END,
            TRIM(c.idcoa),
            r.job,
            TRIM(c.nmcoa)
    ";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    public function previewLaporanLabaRugi()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang');

        // Normalisasi tanggal
        $tgl = null;
        if (!empty($tglrange)) {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $tglrange)) {
                $dt = \DateTime::createFromFormat('d-m-Y', $tglrange);
                if ($dt !== false) $tgl = $dt->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglrange)) {
                $tgl = $tglrange;
            }
        }

        if (empty($tgl)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal wajib diisi.',
            ]);
        }

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $cabang = $cabang ?? '';

        // Build SQL dengan parameter sudah di-escape
        $sql = $this->buildQueryLabaRugi($tgl, $cabang);

        // Filter header (Excel-style) dari tabel preview
        $cfBind = [];
        $cfResp = $this->applyHeaderColFilters($sql, $cfBind);
        if ($cfResp !== null) return $cfResp;

        // ---- COUNT ----
        $sqlCount   = "SELECT COUNT(*) AS total FROM (" . $sql . ") x";
        $queryCount = $this->db->query($sqlCount, $cfBind);
        if ($queryCount === false) {
            log_message('error', 'LR count gagal: ' . print_r($this->db->error(), true));
            log_message('error', 'SQL: ' . $sqlCount);
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Query count gagal.',
            ]);
        }
        $totalRow  = $queryCount->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        // ---- DATA (LIMIT/OFFSET inline, sudah di-cast int) ----
        $offset    = ($page - 1) * $perpage;
        $sqlData   = $sql . " LIMIT " . (int)$perpage . " OFFSET " . (int)$offset;
        $queryData = $this->db->query($sqlData, $cfBind);
        if ($queryData === false) {
            log_message('error', 'LR data gagal: ' . print_r($this->db->error(), true));
            log_message('error', 'SQL: ' . $sqlData);
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Query data gagal.',
            ]);
        }
        $rows = $queryData->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }

    public function downloadLaporanLabaRugi()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang');

        $tgl = null;
        if (!empty($tglrange)) {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $tglrange)) {
                $dt = \DateTime::createFromFormat('d-m-Y', $tglrange);
                if ($dt !== false) $tgl = $dt->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglrange)) {
                $tgl = $tglrange;
            }
        }

        if (empty($tgl)) {
            exit('Tanggal wajib diisi.');
        }

        $cabang = $cabang ?? '';

        // Build SQL — parameter sudah di-escape di dalam fungsi
        $sql = $this->buildQueryLabaRugi($tgl, $cabang);

        // Filter header (Excel-style) — samakan dengan preview
        $cfBind = [];
        $cfResp = $this->applyHeaderColFilters($sql, $cfBind);
        if ($cfResp !== null) return $cfResp;

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $cfBind);
        if ($query === false) {
            log_message('error', 'Laba Rugi query failed: ' . print_r($this->db->error(), true));
            log_message('error', 'SQL: ' . $sql);
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN LABA RUGI');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        // Info tanggal & cabang
        $sheet->setCellValue('A2', 'Per Tanggal: ' . date('d/m/Y', strtotime($tgl)) . '   |   Cabang: ' . ($cabang !== '' ? $cabang : 'SEMUA'));
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2')->getFont()->setItalic(true);

        $headers = ['Parent', 'Description', 'Bulan Lalu', 'Bulan Berjalan', 'Tahun Berjalan', 'Job'];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:F3')->getFont()->setBold(true);
        $sheet->getStyle('A3:F3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum = 4; $rowCount = 0;
        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['parent'],
                $r['description'],
                $r['bulan_lalu'],
                $r['bulan_berjalan'],
                $r['tahun_berjalan'],
                $r['job'],
            ], null, 'A' . $rowNum);
            $rowNum++; $rowCount++;
        }
        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data.');
            $sheet->mergeCells('A4:F4');
        }

        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(45, mb_strlen($h) + 4)));
            $colLetter++;
        }

        $firstData = 4; $lastData = max(4, $rowNum - 1);
        foreach (['C','D','E'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->freezePane('A4');

        $namaFile = 'Laporan_LabaRugi_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }




    // ========================= LAPORAN WO ==========================


    public function wo()
    {
        $data = $this->commonData();
        $data['title']        = "Laporan Working Order";
        $data['jenisLaporan'] = 'laporanwo';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_laporanwo', $data);
    }

    public function previewLaporanWO()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang');
        $wono     = $this->request->getPost('wono');
        $statusWo = $this->request->getPost('status_wo');

        $page    = max(1, (int)($this->request->getPost('page') ?? 1));
        $perpage = (int)($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        // --- parse tanggal ---
        $tglAwal  = null;
        $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Tanggal wajib diisi.',
            ]);
        }

        $sql = $this->m_report->buildQueryLaporanWO();
        $bindBase = [$tglAwal, $tglAkhir, $cabang ?: null, $wono ?: null, $statusWo ?: null];

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bindBase);
        if ($cfResp !== null) return $cfResp;

        // --- hitung total ---
        $sqlCount = "SELECT COUNT(*) AS total FROM (" . rtrim($sql, ';') . ") x";

        $totalRow  = $this->db->query($sqlCount, $bindBase)->getRowArray();
        $total     = (int)($totalRow['total'] ?? 0);
        $totalPage = $perpage > 0 ? (int)ceil($total / $perpage) : 0;

        // --- data halaman ini ---
        $offset   = ($page - 1) * $perpage;
        $bindData = array_merge($bindBase, [$perpage, $offset]);

        $rows = $this->db->query($sql . " LIMIT ? OFFSET ?", $bindData)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
        ]);
    }


    /* =========================================================
    DOWNLOAD EXCEL — LAPORAN WO
   ========================================================= */
    public function downloadLaporanWO()
    {
        $tglrange = $this->request->getPost('tglrange');
        $cabang   = $this->request->getPost('cabang');
        $wono     = $this->request->getPost('wono');
        $statusWo = $this->request->getPost('status_wo');

        $tglAwal  = null;
        $tglAkhir = null;
        if (!empty($tglrange)) {
            $parts = explode(' - ', $tglrange);
            if (count($parts) == 2) {
                $tglAwal  = date('Y-m-d', strtotime($parts[0]));
                $tglAkhir = date('Y-m-d', strtotime($parts[1]));
            }
        }

        if (empty($tglAwal) || empty($tglAkhir)) {
            exit('Tanggal wajib diisi.');
        }

        $sql  = $this->m_report->buildQueryLaporanWO();
        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $wono ?: null, $statusWo ?: null];

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Laporan WO query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'LAPORAN WORKING ORDER (WO)');
        $sheet->mergeCells('A1:P1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $headers = [
            'No.WO', 'No.BOM', 'Keterangan BOM', 'Spec/No.Batch',
            'Kode Barang', 'Nama Barang', 'Qty', 'DK', 'Satuan',
            'Hrg StdCost', 'JNS', 'Finish Date', 'Status WO',
            'Jenis Transaksi', 'No. Realisasi', 'Input By'
        ];
        $sheet->fromArray($headers, null, 'A3');

        $lastCol = 'P';
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
        $sheet->getStyle("A3:{$lastCol}3")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');

        $rowNum   = 4;
        $rowCount = 0;

        while ($r = $query->getUnbufferedRow('array')) {
            $sheet->fromArray([
                $r['wono'],
                $r['bomno'],
                $r['keterangan_bom'],
                $r['batchno'] ?: $r['spec'],
                $r['idbarang'],
                $r['nmbarang'],
                $r['qty'],
                $r['dk'],
                $r['unit'],
                $r['hrg_stdcost'],
                $r['jns'],
                $r['finish_date'],
                $r['status_wo'],
                $r['jenis_transaksi'],
                $r['docno_realisasi'],
                $r['inputby'],
            ], null, 'A' . $rowNum);
            $rowNum++;
            $rowCount++;
        }

        if ($rowCount === 0) {
            $sheet->setCellValue('A4', 'Tidak ada data sesuai filter.');
            $sheet->mergeCells("A4:{$lastCol}4");
        }

        // auto width
        $colLetter = 'A';
        foreach ($headers as $h) {
            $sheet->getColumnDimension($colLetter)->setWidth(max(12, min(35, mb_strlen($h) + 4)));
            $colLetter++;
        }

        // format angka
        $firstData = 4;
        $lastData  = max(4, $rowNum - 1);
        foreach (['G','J'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $sheet->freezePane('A4');

        $namaFile = 'Laporan_WO_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
       LAPORAN BUKU PEMBANTU HUTANG (AP SUBSIDIARY LEDGER)
       Menu : I.H.E.2 (sc_mst.menuprg -> report/trans/bukuhutang)
       ---------------------------------------------------------
       Kartu hutang per supplier + perkiraan hutang, berisi
       saldo awal, mutasi (debet = pelunasan, kredit = hutang LPB)
       dan saldo berjalan (running balance).

       Sumber data (sama dengan Posisi/Umur Hutang):
       1. Jurnal hutang saat LPB diterima (GRNREC / account_role AP).
       2. Saldo awal AP (sc_trx.transaction_dt journal_type OPENAP).
       3. Pelunasan dari sc_trx.jurnal_hd_penggunaan (TTS/BKK/BKT),
          plus debet AP jurnal bila buku belum ada di pemakaian.
    ========================================================= */
    public function bukuhutang()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.E.2 */
        $data = $this->commonData('I.H.E.2', 'I.H.E.2/01');
        $data['title']        = "Laporan Hutang";
        $data['jenisLaporan'] = 'bukuhutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_bukuhutang', $data);
    }

    private function cteBukuHutang()
    {
        return "WITH parameter AS (
                    SELECT COALESCE(?::date, DATE '1900-01-01') AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE)      AS tgl_akhir,
                           ? AS cabang,
                           ? AS kdprk,
                           ? AS kdsupplier
                ),

                /* ---------- 1A. HUTANG DARI JURNAL LPB (GRNREC) ---------- */
                hutang_jurnal AS (
                    SELECT
                        TRIM(jd.idcoa)                              AS idcoa,
                        COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                 NULLIF(TRIM(td.kdsupplier), ''),
                                 NULLIF(TRIM(ph.kdsupplier), ''),
                                 '')                                AS kdsupplier,
                        COALESCE(NULLIF(TRIM(lp.nmsupplier), ''),
                                 NULLIF(TRIM(td.nsupplier), ''),
                                 NULLIF(TRIM(ph.nmsupplier), ''),
                                 '')                                AS nmsupplier,
                        TRIM(COALESCE(NULLIF(TRIM(jd.ref_docno), ''), jh.docno))
                                                                    AS bukti,
                        jh.trxdate                                  AS tgl,
                        COALESCE(jd.kredit, 0)                      AS kredit,
                        'LPB'::varchar                              AS jenis,
                        COALESCE(TRIM(lp.nofaktur), '')             AS nofaktur,
                        COALESCE(NULLIF(TRIM(jd.keterangan), ''),
                                 NULLIF(TRIM(lp.keterangan), ''),
                                 'Hutang dari penerimaan barang (LPB)') AS keterangan,
                        (COALESCE(lp.docdate, jh.trxdate)
                            + (COALESCE(lp.jthtempo, ms.jthtempo, 30) || ' day')::interval)::date
                                                                    AS tgl_jt,
                        TRIM(COALESCE(jh.cabang, ''))               AS cabang,
                        TRIM(COALESCE(jh.currcode, 'IDR'))          AS currcode,
                        COALESCE(NULLIF(jh.kurs, 0), 1)             AS kurs
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(jd.ref_docno)
                    LEFT JOIN sc_trx.pengeluarankb ph
                        ON TRIM(ph.docno) = TRIM(jh.docno)
                    LEFT JOIN sc_trx.transaction_dt td
                        ON td.uniqueid            = jd.source_uniqueid
                       AND TRIM(td.journal_type)  = 'GRNREC'
                    LEFT JOIN sc_mst.mstsupplier ms
                        ON TRIM(ms.kdsupplier) = COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                                          NULLIF(TRIM(td.kdsupplier), ''),
                                                          NULLIF(TRIM(ph.kdsupplier), ''), '')
                    CROSS JOIN parameter p
                    WHERE TRIM(jd.account_role) = 'AP'
                      AND COALESCE(jd.kredit, 0) > 0
                      AND TRIM(jh.status) = 'POSTED'
                      AND TRIM(jd.status) = 'POSTED'
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                       NULLIF(TRIM(td.kdsupplier), ''),
                                       NULLIF(TRIM(ph.kdsupplier), ''),
                                       '') = TRIM(p.kdsupplier))
                ),

                /* ---------- 1B. SALDO AWAL HUTANG (OPENAP) ---------- */
                hutang_openap AS (
                    SELECT
                        TRIM(td.idcoa)         AS idcoa,
                        TRIM(td.kdsupplier)    AS kdsupplier,
                        TRIM(td.nsupplier)     AS nmsupplier,
                        TRIM(td.docno)         AS bukti,
                        td.docdate             AS tgl,
                        COALESCE(td.kredit, 0) AS kredit,
                        'SALDO AWAL'::varchar  AS jenis,
                        ''::varchar            AS nofaktur,
                        COALESCE(NULLIF(TRIM(td.keterangan), ''),
                                 'Saldo awal hutang (OPENAP)') AS keterangan,
                        NULL::date             AS tgl_jt,
                        TRIM(COALESCE(td.cabang, ''))      AS cabang,
                        TRIM(COALESCE(td.currcode, 'IDR')) AS currcode,
                        COALESCE(NULLIF(td.kurs, 0), 1)    AS kurs
                    FROM sc_trx.transaction_dt td
                    CROSS JOIN parameter p
                    WHERE TRIM(td.journal_type) = 'OPENAP'
                      AND COALESCE(td.kredit, 0) > 0
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(td.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(td.idcoa) = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR TRIM(td.kdsupplier) = TRIM(p.kdsupplier))
                ),

                /* satu baris per buku LPB (gabung beberapa baris jurnal) */
                hutang_agg AS (
                    SELECT
                        h.idcoa,
                        h.kdsupplier,
                        MAX(h.nmsupplier) AS nmsupplier,
                        h.bukti,
                        h.tgl,
                        SUM(h.kredit)     AS kredit,
                        MAX(h.jenis)      AS jenis,
                        MAX(h.nofaktur)   AS nofaktur,
                        MAX(h.keterangan) AS keterangan,
                        MAX(h.tgl_jt)     AS tgl_jt,
                        MAX(h.cabang)     AS cabang,
                        MAX(h.currcode)   AS currcode,
                        MAX(h.kurs)       AS kurs
                    FROM hutang_jurnal h
                    GROUP BY h.idcoa, h.kdsupplier, h.bukti, h.tgl
                ),

                hutang_line AS (
                    SELECT idcoa, kdsupplier, nmsupplier, bukti, tgl, kredit,
                           jenis, nofaktur, keterangan, tgl_jt, cabang, currcode, kurs
                    FROM hutang_agg
                    UNION ALL
                    SELECT idcoa, kdsupplier, nmsupplier, bukti, tgl, kredit,
                           jenis, nofaktur, keterangan, tgl_jt, cabang, currcode, kurs
                    FROM hutang_openap
                ),

                hutang_doc AS (
                    SELECT
                        h.idcoa,
                        h.kdsupplier,
                        MAX(h.nmsupplier) AS nmsupplier,
                        h.bukti,
                        MAX(h.tgl_jt)     AS tgl_jt,
                        MAX(h.cabang)     AS cabang,
                        MAX(h.currcode)   AS currcode,
                        MAX(h.kurs)       AS kurs
                    FROM hutang_line h
                    GROUP BY h.idcoa, h.kdsupplier, h.bukti
                ),


                /* ---------- 2. PELUNASAN / PEMAKAIAN HUTANG ---------- */
                pemakaian_line AS (
                    SELECT
                        TRIM(u.noperkiraan)                       AS idcoa,
                        TRIM(u.nobukti)                           AS nobukti,
                        COALESCE(u.inputdate::date, CURRENT_DATE) AS tgl,
                        TRIM(COALESCE(u.docno, ''))               AS docno,
                        CASE WHEN UPPER(TRIM(COALESCE(u.dk, ''))) = 'K'
                             THEN - COALESCE(u.nilai, 0)
                             ELSE COALESCE(u.nilai, 0) END        AS nilai
                    FROM sc_trx.jurnal_hd_penggunaan u
                    WHERE COALESCE(TRIM(u.nobukti), '') <> ''
                      AND UPPER(TRIM(COALESCE(u.status, 'P')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                ),

                jurnal_debet AS (
                    SELECT
                        TRIM(jd.idcoa)        AS idcoa,
                        TRIM(jd.ref_docno)    AS nobukti,
                        jh.trxdate            AS tgl,
                        TRIM(jh.docno)        AS docno,
                        COALESCE(jd.debet, 0) AS nilai
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    CROSS JOIN parameter p
                    WHERE TRIM(jd.account_role) = 'AP'
                      AND COALESCE(jd.debet, 0) > 0
                      AND TRIM(jh.status) = 'POSTED'
                      AND TRIM(jd.status) = 'POSTED'
                      AND COALESCE(TRIM(jd.ref_docno), '') <> ''
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                ),

                pemakaian_gab AS (
                    SELECT idcoa, nobukti, tgl, docno, nilai FROM pemakaian_line
                    UNION ALL
                    SELECT d.idcoa, d.nobukti, d.tgl, d.docno, d.nilai
                    FROM jurnal_debet d
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM pemakaian_line u
                        WHERE u.nobukti = d.nobukti
                          AND u.idcoa   = d.idcoa
                    )
                ),

                bayar_line AS (
                    SELECT
                        hd.idcoa,
                        hd.kdsupplier,
                        hd.nmsupplier,
                        TRIM(u.docno)                        AS bukti,
                        u.tgl                                AS tgl,
                        0::numeric                           AS kredit,
                        COALESCE(u.nilai, 0)                 AS debet,
                        'PELUNASAN'::varchar                 AS jenis,
                        ''::varchar                          AS nofaktur,
                        'Pelunasan buku ' || hd.bukti        AS keterangan,
                        hd.tgl_jt                            AS tgl_jt,
                        hd.cabang                            AS cabang,
                        hd.currcode                          AS currcode,
                        hd.kurs                              AS kurs
                    FROM pemakaian_gab u
                    INNER JOIN hutang_doc hd
                        ON hd.bukti = u.nobukti
                       AND hd.idcoa = u.idcoa
                    CROSS JOIN parameter p
                    WHERE u.tgl <= p.tgl_akhir
                ),


                /* ---------- 3. GABUNGKAN MUTASI (KREDIT - DEBET) ---------- */
                mutasi AS (
                    SELECT h.idcoa, h.kdsupplier, h.nmsupplier, h.bukti, h.tgl,
                           h.kredit, 0::numeric AS debet, h.jenis, h.nofaktur,
                           h.keterangan, h.tgl_jt, h.cabang, h.currcode, h.kurs
                    FROM hutang_line h
                    CROSS JOIN parameter p
                    WHERE h.tgl <= p.tgl_akhir
                    UNION ALL
                    SELECT b.idcoa, b.kdsupplier, b.nmsupplier, b.bukti, b.tgl,
                           b.kredit, b.debet, b.jenis, b.nofaktur,
                           b.keterangan, b.tgl_jt, b.cabang, b.currcode, b.kurs
                    FROM bayar_line b
                ),

                /* ---------- 3B. AGING PER LPB (UMUR HUTANG PER BUKU) ----------
                   Aging dihitung per buku hutang (LPB / OPENAP), bukan
                   per periode: nilai hutang buku dikurangi pelunasan buku
                   tersebut s/d HARI INI, umur = tanggal kedatangan LPB
                   (sc_trx.lpb.docdate) s/d hari ini. Buku yang belum datang
                   atau sudah lunas / minus tidak dihitung, lalu sisanya
                   dijumlahkan per supplier. */
                nilai_doc AS (
                    SELECT
                        h.idcoa,
                        h.kdsupplier,
                        MAX(h.nmsupplier)                AS nmsupplier,
                        h.bukti,
                        MIN(COALESCE(lp.docdate, h.tgl)) AS tgl_datang,
                        SUM(h.kredit)                    AS nilai_hutang
                    FROM hutang_line h
                    LEFT JOIN (
                        /* 1 baris per dokumen LPB agar nilai hutang tidak dobel */
                        SELECT TRIM(docno) AS docno, MIN(docdate) AS docdate
                        FROM sc_trx.lpb
                        GROUP BY TRIM(docno)
                    ) lp
                        ON lp.docno = TRIM(h.bukti)
                    WHERE COALESCE(lp.docdate, h.tgl) <= CURRENT_DATE
                    GROUP BY h.idcoa, h.kdsupplier, h.bukti
                ),

                bayar_semua_doc AS (
                    SELECT
                        u.idcoa,
                        u.nobukti,
                        SUM(u.nilai) AS nilai_bayar
                    FROM pemakaian_gab u
                    WHERE u.tgl <= CURRENT_DATE
                    GROUP BY u.idcoa, u.nobukti
                ),

                sisa_doc AS (
                    SELECT
                        d.kdsupplier,
                        d.nmsupplier,
                        d.bukti,
                        d.tgl_datang,
                        (CURRENT_DATE - d.tgl_datang)                 AS umur_hari,
                        d.nilai_hutang,
                        COALESCE(b.nilai_bayar, 0)                    AS nilai_bayar,
                        (d.nilai_hutang - COALESCE(b.nilai_bayar, 0)) AS sisa_doc
                    FROM nilai_doc d
                    LEFT JOIN bayar_semua_doc b
                        ON b.idcoa   = d.idcoa
                       AND b.nobukti = d.bukti
                ),

                /* Aging = UMUR HUTANG (hari), bukan nilai rupiah: umur tiap
                   LPB/buku yang masih bersisa (umur = tanggal kedatangan LPB
                   s/d hari ini) direkap per LPB lalu dijumlahkan per supplier. */
                umur_aging AS (
                    SELECT
                        d.kdsupplier,
                        SUM(CASE WHEN d.sisa_doc > 0.005 THEN d.umur_hari ELSE 0 END)
                                                AS umur_aging
                    FROM sisa_doc d
                    GROUP BY d.kdsupplier
                ),

                kunci AS (
                    SELECT
                        m.idcoa,
                        m.kdsupplier,
                        MAX(m.nmsupplier) AS nmsupplier,
                        MAX(m.currcode)   AS currcode,
                        MAX(m.kurs)       AS kurs,
                        MAX(m.cabang)     AS cabang
                    FROM mutasi m
                    GROUP BY m.idcoa, m.kdsupplier
                ),

                saldo_lalu AS (
                    SELECT
                        m.idcoa,
                        m.kdsupplier,
                        SUM(m.kredit - m.debet) AS saldo
                    FROM mutasi m
                    CROSS JOIN parameter p
                    WHERE m.tgl < p.tgl_awal
                    GROUP BY m.idcoa, m.kdsupplier
                ),

                /* baris saldo awal + baris mutasi (berurutan untuk running saldo) */
                baris AS (
                    SELECT
                        k.idcoa,
                        k.kdsupplier,
                        k.nmsupplier,
                        CASE WHEN p.tgl_awal <= DATE '1900-01-02' THEN NULL::date
                             ELSE p.tgl_awal END                 AS tgl,
                        NULL::date                               AS tgl_jt,
                        0                                        AS is_awal,
                        'SALDO AWAL'::varchar                    AS jenis,
                        ''::varchar                              AS bukti,
                        ''::varchar                              AS nofaktur,
                        'Saldo awal periode'::text               AS keterangan,
                        k.cabang, k.currcode, k.kurs,
                        0::numeric                               AS debet,
                        0::numeric                               AS kredit,
                        COALESCE(sl.saldo, 0)                    AS nilai_saldo,
                        0                                        AS urutan
                    FROM kunci k
                    CROSS JOIN parameter p
                    LEFT JOIN saldo_lalu sl
                        ON sl.idcoa = k.idcoa
                       AND sl.kdsupplier = k.kdsupplier
                    UNION ALL
                    SELECT
                        m.idcoa,
                        m.kdsupplier,
                        m.nmsupplier,
                        m.tgl,
                        m.tgl_jt,
                        1                                        AS is_awal,
                        m.jenis,
                        m.bukti,
                        m.nofaktur,
                        m.keterangan,
                        m.cabang, m.currcode, m.kurs,
                        m.debet,
                        m.kredit,
                        (m.kredit - m.debet)                     AS nilai_saldo,
                        1                                        AS urutan
                    FROM mutasi m
                    CROSS JOIN parameter p
                    WHERE m.tgl >= p.tgl_awal
                ),

                final AS (
                    SELECT
                        b.*,
                        SUM(b.nilai_saldo) OVER (
                            PARTITION BY b.idcoa, b.kdsupplier
                            ORDER BY b.is_awal, b.tgl, b.urutan, b.bukti, b.jenis
                            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
                        ) AS saldo
                    FROM baris b
                )";
    }

    /* Rekap buku pembantu hutang PER SUPPLIER:
       saldo awal periode + akumulasi penambahan (LPB yang terbit sebagai hutang)
       - pembayaran/pelunasan = saldo akhir hutang supplier.
       Kolom umur_aging = AGING / UMUR HUTANG (dalam hari), bukan nilai rupiah:
       umur tiap LPB/buku yang masih bersisa (umur = tanggal kedatangan LPB s/d
       hari ini) direkap per LPB lalu dijumlahkan per supplier.
       Rincian tiap LPB tersedia pada sheet "Aging per LPB" file Excel. */
    private function buildQueryBukuHutang()
    {
        $sql = $this->cteBukuHutang() . "

                SELECT
                    TRIM(x.kdsupplier)                  AS kdsupplier,
                    COALESCE(x.nmsupplier, '')          AS nmsupplier,
                    COALESCE(x.currcode, 'IDR')         AS currcode,
                    x.saldo_awal                        AS saldo_awal,
                    x.penambahan                        AS penambahan,
                    x.pembayaran                        AS pembayaran,
                    x.saldo_akhir                       AS saldo_akhir,
                    COALESCE(ua.umur_aging, 0)          AS umur_aging
                FROM (
                    SELECT
                        TRIM(f.kdsupplier)                  AS kdsupplier,
                        MAX(COALESCE(NULLIF(TRIM(s.nmsupplier), ''),
                                     NULLIF(TRIM(f.nmsupplier), ''), ''))
                                                            AS nmsupplier,
                        /* Curr: kode mata uang buku hutang supplier
                           (bila supplier punya lebih dari satu mata uang,
                           ditampilkan dipisah koma, mis. IDR, USD) */
                        COALESCE(NULLIF(TRIM(STRING_AGG(
                                     DISTINCT NULLIF(TRIM(f.currcode), ''), ', '
                                     ORDER BY NULLIF(TRIM(f.currcode), '')
                                 )), ''), 'IDR')             AS currcode,
                        SUM(CASE WHEN f.is_awal = 0
                                 THEN f.nilai_saldo ELSE 0 END)
                                                            AS saldo_awal,
                        SUM(f.kredit)                       AS penambahan,
                        SUM(f.debet)                        AS pembayaran,
                        SUM(f.nilai_saldo)                  AS saldo_akhir
                    FROM final f
                    LEFT JOIN sc_mst.mstsupplier s
                        ON TRIM(s.kdsupplier) = TRIM(f.kdsupplier)
                    GROUP BY TRIM(f.kdsupplier)
                ) x
                LEFT JOIN umur_aging ua
                    ON TRIM(ua.kdsupplier) = TRIM(x.kdsupplier)
                WHERE x.saldo_awal <> 0
                   OR x.penambahan <> 0
                   OR x.pembayaran <> 0
                   OR x.saldo_akhir <> 0
                ORDER BY x.kdsupplier";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Rincian aging per buku hutang (LPB / OPENAP) untuk sheet "Aging per LPB":
       umur dihitung dari tanggal kedatangan LPB s/d hari ini, hanya buku yang
       masih bersisa (belum lunas) yang ditampilkan. */
    private function buildQueryBukuHutangAgingDetail()
    {
        $sql = $this->cteBukuHutang() . "

                SELECT
                    TRIM(d.kdsupplier)          AS kdsupplier,
                    COALESCE(d.nmsupplier, '')  AS nmsupplier,
                    TRIM(d.bukti)               AS bukti,
                    d.tgl_datang                AS tgl_datang,
                    d.umur_hari                 AS umur_hari,
                    d.nilai_hutang              AS nilai_hutang,
                    d.nilai_bayar               AS nilai_bayar,
                    d.sisa_doc                  AS sisa
                FROM sisa_doc d
                WHERE d.sisa_doc > 0.005
                ORDER BY TRIM(d.kdsupplier), d.tgl_datang, TRIM(d.bukti)";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan (KPI) buku pembantu hutang */
    private function buildRingkasanBukuHutang($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                AS jml_tampil,
                    COUNT(*)                AS jml_supplier,
                    COUNT(*)                AS jml_baris,
                    SUM(x.saldo_awal)       AS total_saldo_awal,
                    SUM(x.penambahan)       AS total_penambahan,
                    SUM(x.pembayaran)       AS total_pembayaran,
                    SUM(x.saldo_akhir)      AS total_saldo_akhir,
                    SUM(x.umur_aging)       AS total_umur_aging
                FROM (" . $sqlDetail . ") x";
    }

    /* Normalisasi ringkasan menjadi angka */
    private function normalisasiRingkasanBukuHutang($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_tampil'         => $i('jml_tampil'),
            'jml_baris'          => $i('jml_baris'),
            'jml_supplier'       => $i('jml_supplier'),
            'total_saldo_awal'   => $f('total_saldo_awal'),
            'total_penambahan'   => $f('total_penambahan'),
            'total_pembayaran'   => $f('total_pembayaran'),
            'total_saldo_akhir'  => $f('total_saldo_akhir'),
            'total_umur_aging'   => $i('total_umur_aging'),
        ];
    }

    /* Periode laporan hutang.
       Menerima format dari date picker (YYYYMM / 202612) maupun YYYY-MM / YYYY/MM.
       Default: bulan berjalan s/d tanggal login. */
    private function parsePeriodeBukuHutang()
    {
        $periode = trim((string) $this->request->getPost('periode'));

        if ($periode !== '' && preg_match('/^(\d{4})\D?(\d{1,2})$/', $periode, $m)) {
            $bulan = (int) $m[2];

            if ($bulan >= 1 && $bulan <= 12) {
                $awal  = sprintf('%04d-%02d-01', (int) $m[1], $bulan);
                $akhir = date('Y-m-t', strtotime($awal));
                if ($akhir > date('Y-m-d')) {
                    $akhir = date('Y-m-d');
                }
                return [$awal, $akhir];
            }
        }

        /* kompatibilitas: terima tglrange dd-mm-yyyy - dd-mm-yyyy */
        $tglrange = (string) $this->request->getPost('tglrange');
        if ($tglrange !== '' && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta && $tb) {
                return [$ta, $tb];
            }
        }

        return [date('Y-m-01'), date('Y-m-d')];
    }

    public function previewLaporanBukuHutang()
    {
        [$tglAwal, $tglAkhir] = $this->parsePeriodeBukuHutang();

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $bind = [$tglAwal, $tglAkhir, null, null, null];

        $sql   = $this->buildQueryBukuHutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanBukuHutang($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_tampil'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanBukuHutang($rekap),
            'filter'     => [
                'tgl_awal'  => $tglAwal,
                'tgl_akhir' => $tglAkhir,
                'periode'   => substr($tglAwal, 0, 7),
            ],
        ]);
    }

    public function downloadLaporanBukuHutang()
    {
        [$tglAwal, $tglAkhir] = $this->parsePeriodeBukuHutang();

        $bind = [$tglAwal, $tglAkhir, null, null, null];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryBukuHutang();

        // Filter header (Excel-style) — samakan dengan preview
        $bindAwal = $bind;
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanBukuHutang(
            $this->db->query($this->buildRingkasanBukuHutang($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Hutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . date('d/m/Y', strtotime($tglAkhir));

        $sheet->setCellValue('A1', 'LAPORAN HUTANG PER SUPPLIER');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Periode : ' . $periodeInfo);
        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A3', 'Saldo Awal : ' . number_format($kpi['total_saldo_awal'], 2, ',', '.')
            . '   |   Penambahan : ' . number_format($kpi['total_penambahan'], 2, ',', '.')
            . '   |   Pembayaran : ' . number_format($kpi['total_pembayaran'], 2, ',', '.')
            . '   |   Saldo Akhir : ' . number_format($kpi['total_saldo_akhir'], 2, ',', '.')
            . '   |   Aging / Umur Hutang s/d ' . date('d/m/Y') . ' (hari) : ' . number_format($kpi['total_umur_aging'], 0, ',', '.')
            . '   |   Supplier : ' . $kpi['jml_supplier']);
        $sheet->mergeCells('A3:I3');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $headers = ['No', 'Kode Supplier', 'Nama Supplier', 'Curr',
            'Saldo Awal Hutang', 'Penambahan', 'Pembayaran', 'Saldo Akhir',
            'Aging (Umur Hutang - Hari)'];
        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle('A5:I5')->getFont()->setBold(true);
        $sheet->getStyle('A5:I5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A5:I5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Buku Hutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 6;
        $no     = 0;
        $tot    = ['awal' => 0, 'tambah' => 0, 'bayar' => 0, 'akhir' => 0, 'umur' => 0];
        $supplierTampil = [];

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;

            $saldoAwal = (float) ($r['saldo_awal'] ?? 0);
            $tambah    = (float) ($r['penambahan'] ?? 0);
            $bayar     = (float) ($r['pembayaran'] ?? 0);
            $akhir     = (float) ($r['saldo_akhir'] ?? 0);
            $umurAging = (int) round((float) ($r['umur_aging'] ?? 0));

            $supplierTampil[trim((string) ($r['kdsupplier'] ?? ''))] = true;

            $sheet->fromArray([
                $no,
                trim((string) ($r['kdsupplier'] ?? '')),
                trim((string) ($r['nmsupplier'] ?? '')),
                trim((string) ($r['currcode'] ?? '')) ?: 'IDR',
                $saldoAwal, $tambah, $bayar, $akhir, $umurAging,
            ], null, 'A' . $rowNum, true);

            $tot['awal']   += $saldoAwal;
            $tot['tambah'] += $tambah;
            $tot['bayar']  += $bayar;
            $tot['akhir']  += $akhir;
            $tot['umur']   += $umurAging;

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A6', 'Tidak ada data untuk periode yang dipilih.');
            $sheet->mergeCells('A6:I6');
            $rowNum = 7;
        } else {
            $sheet->fromArray([
                '', '', 'TOTAL', '',
                $tot['awal'], $tot['tambah'], $tot['bayar'], $tot['akhir'], $tot['umur'],
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 6;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['E', 'F', 'G', 'H'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        /* kolom I = aging/umur hutang dalam hari (bilangan bulat) */
        $sheet->getStyle("I{$firstData}:I{$lastData}")
            ->getNumberFormat()->setFormatCode('0');

        $widths = [
            'A' => 6, 'B' => 15, 'C' => 40, 'D' => 9, 'E' => 18, 'F' => 16, 'G' => 16,
            'H' => 16, 'I' => 20,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A6');

        /* ============ SHEET 2 : AGING PER LPB (BUKU HUTANG) ============
           Aging = umur hutang per dokumen/buku: umur = tanggal kedatangan LPB
           s/d hari ini. Kolom Aging (Umur Hutang - Hari) pada sheet 1 adalah
           jumlah kolom Umur (Hari) sheet ini per supplier. */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Aging per LPB');

        $sheet2->setCellValue('A1', 'AGING HUTANG PER LPB (UMUR DARI TANGGAL KEDATANGAN S/D HARI INI)');
        $sheet2->mergeCells('A1:I1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet2->setCellValue('A2', 'Periode laporan : ' . $periodeInfo
            . '   |   Cut-off aging : ' . date('d/m/Y')
            . '   |   Hanya LPB/buku yang masih bersisa'
            . '   |   Jumlah kolom Umur (Hari) = kolom Aging pada sheet Laporan Hutang');
        $sheet2->mergeCells('A2:I2');

        $headers2 = ['No', 'Kode Supplier', 'Nama Supplier', 'No Buku (LPB)',
            'Tgl Kedatangan', 'Umur (Hari)', 'Nilai Hutang', 'Sudah Dibayar', 'Sisa Hutang'];
        $sheet2->fromArray($headers2, null, 'A4');
        $sheet2->getStyle('A4:I4')->getFont()->setBold(true);
        $sheet2->getStyle('A4:I4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A4:I4')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryBukuHutangAgingDetail(), $bindAwal);
        if ($query2 === false) {
            log_message('error', 'Buku Hutang aging per LPB query failed: '
                . print_r($this->db->error(), true));
        } else {
            $rowNum2 = 5;
            $no2     = 0;
            $tot2    = ['umur' => 0, 'nilai' => 0, 'bayar' => 0, 'sisa' => 0];

            while ($d = $query2->getUnbufferedRow('array')) {
                /* hanya supplier yang tampil pada sheet 1 (punya mutasi periode) */
                if (!isset($supplierTampil[trim((string) ($d['kdsupplier'] ?? ''))])) {
                    continue;
                }

                $no2++;

                $nilai = (float) ($d['nilai_hutang'] ?? 0);
                $bayar = (float) ($d['nilai_bayar'] ?? 0);
                $sisa  = (float) ($d['sisa'] ?? 0);
                $umur  = (int) ($d['umur_hari'] ?? 0);
                $tglDt = !empty($d['tgl_datang'])
                    ? date('d/m/Y', strtotime((string) $d['tgl_datang'])) : '';

                $sheet2->fromArray([
                    $no2,
                    trim((string) ($d['kdsupplier'] ?? '')),
                    trim((string) ($d['nmsupplier'] ?? '')),
                    trim((string) ($d['bukti'] ?? '')),
                    $tglDt,
                    $umur,
                    $nilai, $bayar, $sisa,
                ], null, 'A' . $rowNum2, true);

                $tot2['umur']  += $umur;
                $tot2['nilai'] += $nilai;
                $tot2['bayar'] += $bayar;
                $tot2['sisa']  += $sisa;

                $rowNum2++;
            }

            if ($no2 === 0) {
                $sheet2->setCellValue('A5', 'Tidak ada buku hutang yang masih bersisa.');
                $sheet2->mergeCells('A5:I5');
                $rowNum2 = 6;
            } else {
                $sheet2->fromArray([
                    '', '', 'TOTAL', '', '',
                    $tot2['umur'],
                    $tot2['nilai'], $tot2['bayar'], $tot2['sisa'],
                ], null, 'A' . $rowNum2, true);
                $sheet2->getStyle("A{$rowNum2}:I{$rowNum2}")->getFont()->setBold(true);
                $sheet2->getStyle("A{$rowNum2}:I{$rowNum2}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFF2CC');
                $rowNum2++;
            }

            $last2 = max(5, $rowNum2 - 1);
            foreach (['G', 'H', 'I'] as $col) {
                $sheet2->getStyle("{$col}5:{$col}{$last2}")
                    ->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $sheet2->getStyle("F5:F{$last2}")->getNumberFormat()->setFormatCode('0');
            $sheet2->getStyle("E5:F{$last2}")->getAlignment()->setHorizontal('center');

            $widths2 = [
                'A' => 6, 'B' => 15, 'C' => 40, 'D' => 18, 'E' => 15,
                'F' => 11, 'G' => 18, 'H' => 18, 'I' => 18,
            ];
            foreach ($widths2 as $col => $w) {
                $sheet2->getColumnDimension($col)->setWidth($w);
            }
            $sheet2->freezePane('A5');
        }

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_Hutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
       LAPORAN PROYEKSI HUTANG (AP PAYMENT / CASH PROJECTION)
       Menu : I.H.E.3 (sc_mst.menuprg -> report/trans/proyeksihutang)
       ---------------------------------------------------------
       Untuk accounting: memproyeksikan kewajiban pembayaran hutang
       ke depan per periode (mingguan / per interval hari), sehingga
       bisa dipakai menyusun rencana pembayaran & kebutuhan kas.

       Sumber data (sama dengan Posisi / Buku Pembantu / Umur Hutang):
       1. Jurnal hutang saat LPB diterima (GRNREC / account_role AP).
       2. Saldo awal AP (transaction_dt journal_type OPENAP).
       3. Pelunasan dari sc_trx.jurnal_hd_penggunaan (TTS/BKK/BKT),
          plus debet AP jurnal bila buku belum ada di pemakaian.

       Periode proyeksi (terhadap tanggal cut-off = tgl_akhir):
         - TERLAMBAT       : tgl_jt < cut-off (harus segera dibayar)
         - PERIODE 1..N    : tgl_jt pada cut-off+(k-1)*interval .. +k*interval
         - DI LUAR HORIZON : tgl_jt melewati horizon proyeksi
    ========================================================= */
    public function proyeksihutang()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.E.3 */
        $data = $this->commonData('I.H.E.3', 'I.H.E.3/01');
        $data['title']        = "Proyeksi Hutang";
        $data['jenisLaporan'] = 'proyeksihutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_proyeksihutang', $data);
    }

    private function cteProyeksiHutang()
    {
        return "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE) AS tgl_akhir,
                           ?       AS cabang,
                           ?       AS kdprk,
                           ?       AS kdsupplier,
                           ?::int  AS interval_hari,
                           ?::int  AS horizon_hari
                ),

                /* ---------- 1. JURNAL HUTANG DARI LPB ---------- */
                jurnal_ap AS (
                    SELECT
                        TRIM(jd.idcoa)                              AS idcoa,
                        COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                 NULLIF(TRIM(td.kdsupplier), ''),
                                 NULLIF(TRIM(ph.kdsupplier), ''),
                                 '')                                AS kdsupplier,
                        COALESCE(NULLIF(TRIM(lp.nmsupplier), ''),
                                 NULLIF(TRIM(td.nsupplier), ''),
                                 NULLIF(TRIM(ph.nmsupplier), ''),
                                 '')                                AS nmsupplier,
                        TRIM(COALESCE(NULLIF(TRIM(jd.ref_docno), ''), jh.docno))
                                                                    AS nobukti,
                        jh.trxdate                                  AS tgl,
                        COALESCE(jd.kredit, 0)                      AS kredit,
                        TRIM(COALESCE(jh.cabang, ''))               AS cabang,
                        TRIM(COALESCE(jh.currcode, 'IDR'))          AS currcode,
                        COALESCE(NULLIF(jh.kurs, 0), 1)             AS kurs
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(jd.ref_docno)
                    LEFT JOIN sc_trx.pengeluarankb ph
                        ON TRIM(ph.docno) = TRIM(jh.docno)
                    LEFT JOIN sc_trx.transaction_dt td
                        ON td.uniqueid            = jd.source_uniqueid
                       AND TRIM(td.journal_type)  = 'GRNREC'
                    CROSS JOIN parameter p
                    WHERE TRIM(jd.account_role) = 'AP'
                      AND COALESCE(jd.kredit, 0) > 0
                      AND TRIM(jh.status) = 'POSTED'
                      AND TRIM(jd.status) = 'POSTED'
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR COALESCE(NULLIF(TRIM(lp.kdsupplier), ''),
                                       NULLIF(TRIM(td.kdsupplier), ''),
                                       NULLIF(TRIM(ph.kdsupplier), ''),
                                       '') = TRIM(p.kdsupplier))
                ),

                /* ---------- 2. SALDO AWAL HUTANG (OPENAP) ---------- */
                saldo_awal_ap AS (
                    SELECT
                        TRIM(td.idcoa)         AS idcoa,
                        TRIM(td.kdsupplier)    AS kdsupplier,
                        TRIM(td.nsupplier)     AS nmsupplier,
                        TRIM(td.docno)         AS nobukti,
                        td.docdate             AS tgl,
                        COALESCE(td.kredit, 0) AS kredit,
                        TRIM(COALESCE(td.cabang, ''))      AS cabang,
                        TRIM(COALESCE(td.currcode, 'IDR')) AS currcode,
                        COALESCE(NULLIF(td.kurs, 0), 1)    AS kurs
                    FROM sc_trx.transaction_dt td
                    CROSS JOIN parameter p
                    WHERE TRIM(td.journal_type) = 'OPENAP'
                      AND COALESCE(td.kredit, 0) > 0
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(td.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(td.idcoa) = TRIM(p.kdprk))
                      AND (p.kdsupplier IS NULL OR TRIM(p.kdsupplier) = ''
                           OR TRIM(td.kdsupplier) = TRIM(p.kdsupplier))
                ),

                hutang_line AS (
                    SELECT idcoa, kdsupplier, nmsupplier, nobukti, tgl, kredit,
                           cabang, currcode, kurs
                    FROM jurnal_ap
                    UNION ALL
                    SELECT idcoa, kdsupplier, nmsupplier, nobukti, tgl, kredit,
                           cabang, currcode, kurs
                    FROM saldo_awal_ap
                ),

                hutang_doc AS (
                    SELECT
                        h.idcoa,
                        h.kdsupplier,
                        MAX(h.nmsupplier) AS nmsupplier,
                        h.nobukti,
                        MIN(h.tgl)        AS tgl_hutang,
                        SUM(h.kredit)     AS nilai_hutang,
                        MAX(h.cabang)     AS cabang,
                        MAX(h.currcode)   AS currcode,
                        MAX(h.kurs)       AS kurs
                    FROM hutang_line h
                    CROSS JOIN parameter p
                    WHERE h.tgl <= p.tgl_akhir
                      AND (p.tgl_awal IS NULL OR h.tgl >= p.tgl_awal)
                    GROUP BY h.idcoa, h.kdsupplier, h.nobukti
                ),


                /* ---------- 3. PEMAKAIAN / PELUNASAN HUTANG ---------- */
                pemakaian_line AS (
                    SELECT
                        TRIM(u.noperkiraan)                       AS idcoa,
                        TRIM(u.nobukti)                           AS nobukti,
                        COALESCE(u.inputdate::date, CURRENT_DATE) AS tgl,
                        CASE WHEN UPPER(TRIM(COALESCE(u.dk, ''))) = 'K'
                             THEN - COALESCE(u.nilai, 0)
                             ELSE COALESCE(u.nilai, 0) END        AS nilai
                    FROM sc_trx.jurnal_hd_penggunaan u
                    WHERE COALESCE(TRIM(u.nobukti), '') <> ''
                      AND UPPER(TRIM(COALESCE(u.status, 'P')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                ),

                jurnal_debet AS (
                    SELECT
                        TRIM(jd.idcoa)        AS idcoa,
                        TRIM(jd.ref_docno)    AS nobukti,
                        jh.trxdate            AS tgl,
                        COALESCE(jd.debet, 0) AS nilai
                    FROM sc_trx.jurnal_dt jd
                    INNER JOIN sc_trx.jurnal_hd jh
                        ON jh.id = jd.jurnal_id
                    CROSS JOIN parameter p
                    WHERE TRIM(jd.account_role) = 'AP'
                      AND COALESCE(jd.debet, 0) > 0
                      AND TRIM(jh.status) = 'POSTED'
                      AND TRIM(jd.status) = 'POSTED'
                      AND COALESCE(TRIM(jd.ref_docno), '') <> ''
                      AND (p.cabang IS NULL OR TRIM(p.cabang) = ''
                           OR TRIM(jh.cabang) = TRIM(p.cabang))
                      AND (p.kdprk IS NULL OR TRIM(p.kdprk) = ''
                           OR TRIM(jd.idcoa) = TRIM(p.kdprk))
                ),

                pemakaian_gab AS (
                    SELECT idcoa, nobukti, tgl, nilai FROM pemakaian_line
                    UNION ALL
                    SELECT d.idcoa, d.nobukti, d.tgl, d.nilai
                    FROM jurnal_debet d
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM pemakaian_line u
                        WHERE u.nobukti = d.nobukti
                          AND u.idcoa   = d.idcoa
                    )
                ),

                bayar_doc AS (
                    SELECT
                        hd.idcoa,
                        hd.kdsupplier,
                        hd.nobukti,
                        SUM(u.nilai) AS nilai_bayar
                    FROM pemakaian_gab u
                    INNER JOIN hutang_doc hd
                        ON hd.nobukti = u.nobukti
                       AND hd.idcoa   = u.idcoa
                    CROSS JOIN parameter p
                    WHERE u.tgl <= p.tgl_akhir
                    GROUP BY hd.idcoa, hd.kdsupplier, hd.nobukti
                ),


                /* ---------- 4. DASAR PROYEKSI (SISA + JATUH TEMPO) ---------- */
                hitung AS (
                    SELECT
                        hd.idcoa,
                        hd.kdsupplier,
                        hd.nmsupplier,
                        hd.nobukti,
                        COALESCE(lp.docdate, hd.tgl_hutang) AS tgl_doc,
                        COALESCE(TRIM(lp.nofaktur), '')     AS nofaktur,
                        COALESCE(th.tgljthtempo,
                            (COALESCE(lp.docdate, hd.tgl_hutang)
                                + (COALESCE(lp.jthtempo, ms.jthtempo, 30) || ' day')::interval)::date)
                                                            AS tgl_jt,
                        hd.cabang,
                        hd.currcode,
                        hd.kurs,
                        hd.nilai_hutang,
                        COALESCE(bd.nilai_bayar, 0)         AS nilai_bayar,
                        (hd.nilai_hutang - COALESCE(bd.nilai_bayar, 0)) AS sisa,
                        p.tgl_akhir,
                        p.interval_hari,
                        p.horizon_hari
                    FROM hutang_doc hd
                    CROSS JOIN parameter p
                    LEFT JOIN bayar_doc bd
                        ON bd.nobukti    = hd.nobukti
                       AND bd.idcoa      = hd.idcoa
                       AND bd.kdsupplier = hd.kdsupplier
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(hd.nobukti)
                    LEFT JOIN sc_mst.mstsupplier ms
                        ON TRIM(ms.kdsupplier) = TRIM(hd.kdsupplier)
                    LEFT JOIN sc_trx.tterima_hd th
                        ON TRIM(th.docno) = (
                            SELECT TRIM(td_inner.docno)
                            FROM sc_trx.tterima_dt td_inner
                            WHERE TRIM(td_inner.nobukti)     = TRIM(hd.nobukti)
                              AND TRIM(td_inner.noperkiraan) = TRIM(hd.idcoa)
                            LIMIT 1
                        )
                ),

                hitung2 AS (
                    SELECT
                        h.*,
                        (h.tgl_akhir - h.tgl_jt) AS umur,
                        CEIL(h.horizon_hari::numeric / h.interval_hari)::int AS jml_periode
                    FROM hitung h
                ),

                /* ---------- 5. PEMETAAN PERIODE PROYEKSI ---------- */
                proyeksi AS (
                    SELECT
                        h.*,
                        CASE WHEN h.umur > 0 THEN 0
                             ELSE GREATEST(
                                      FLOOR((h.tgl_jt - h.tgl_akhir)::numeric
                                            / h.interval_hari)::int + 1,
                                      1)
                        END AS periode_ke
                    FROM hitung2 h
                ),

                berlabel AS (
                    SELECT
                        p.*,
                        CASE WHEN p.periode_ke = 0 THEN NULL::date
                             ELSE (p.tgl_akhir + ((p.periode_ke - 1) * p.interval_hari)) END
                                                                        AS periode_mulai,
                        CASE WHEN p.periode_ke = 0 THEN p.tgl_akhir
                             ELSE (p.tgl_akhir + ((p.periode_ke * p.interval_hari) - 1)) END
                                                                        AS periode_selesai,
                        CASE WHEN p.periode_ke = 0 THEN 'TERLAMBAT'
                             WHEN p.periode_ke > p.jml_periode
                                  THEN 'DI LUAR HORIZON'
                             ELSE 'PERIODE ' || p.periode_ke END AS periode_label
                    FROM proyeksi p
                )";
    }

    /* Detail proyeksi hutang per buku (outstanding) */
    private function buildQueryProyeksiHutang()
    {
        $sql = $this->cteProyeksiHutang() . "

                SELECT
                    TRIM(b.idcoa)                                AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                  AS nmprk,
                    TRIM(b.kdsupplier)                           AS kdsupplier,
                    COALESCE(NULLIF(TRIM(s.nmsupplier), ''),
                             NULLIF(TRIM(b.nmsupplier), ''), '') AS nmsupplier,
                    TRIM(b.nobukti)                              AS nobukti,
                    b.tgl_doc                                    AS tgl_doc,
                    TRIM(b.nofaktur)                             AS nofaktur,
                    b.tgl_jt                                     AS tgl_jt,
                    b.umur                                       AS umur,
                    b.nilai_hutang                               AS nilai_hutang,
                    b.nilai_bayar                                AS nilai_bayar,
                    b.sisa                                       AS sisa,
                    (b.sisa * b.kurs)                            AS sisa_idr,
                    b.periode_ke                                 AS periode_ke,
                    b.periode_label                              AS periode_label,
                    b.periode_mulai                              AS periode_mulai,
                    b.periode_selesai                            AS periode_selesai,
                    b.jml_periode                                AS jml_periode,
                    CASE WHEN b.periode_ke = 0
                              AND b.umur > (b.interval_hari * 2) THEN 'KRITIS'
                         WHEN b.periode_ke = 0              THEN 'TINGGI'
                         WHEN b.periode_ke <= 1             THEN 'SEGERA'
                         ELSE 'RENCANA' END                  AS prioritas,
                    TRIM(b.currcode)                             AS currcode,
                    b.kurs                                       AS kurs,
                    TRIM(b.cabang)                               AS cabang
                FROM berlabel b
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(b.idcoa)
                LEFT JOIN sc_mst.mstsupplier s
                    ON TRIM(s.kdsupplier) = TRIM(b.kdsupplier)
                WHERE b.sisa > 0.005
                ORDER BY b.periode_ke, b.tgl_jt, b.sisa DESC,
                         b.kdsupplier, b.nobukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan proyeksi (KPI) */
    private function buildRingkasanProyeksiHutang($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                                AS jml_buku,
                    COUNT(DISTINCT x.kdsupplier)                            AS jml_supplier,
                    SUM(x.nilai_hutang)                                     AS total_hutang,
                    SUM(x.nilai_bayar)                                      AS total_bayar,
                    SUM(x.sisa)                                             AS total_sisa,
                    SUM(x.sisa_idr)                                         AS total_sisa_idr,
                    SUM(CASE WHEN x.periode_ke = 0
                             THEN x.sisa ELSE 0 END)                        AS total_terlambat,
                    SUM(CASE WHEN x.periode_ke > 0
                              AND x.periode_ke <= x.jml_periode
                             THEN x.sisa ELSE 0 END)                        AS total_dalam_horizon,
                    SUM(CASE WHEN x.periode_ke > x.jml_periode
                             THEN x.sisa ELSE 0 END)                        AS total_luar_horizon,
                    MIN(CASE WHEN x.periode_ke > 0 THEN x.tgl_jt END)       AS jt_terdekat,
                    MAX(x.umur)                                             AS umur_maks
                FROM (" . $sqlDetail . ") x";
    }

    /* Proyeksi per periode (cash requirement per interval) */
    private function buildPeriodeProyeksiHutang($sqlDetail)
    {
        return "SELECT
                    x.periode_ke            AS periode_ke,
                    MIN(x.periode_label)    AS periode_label,
                    MIN(x.periode_mulai)    AS periode_mulai,
                    MAX(x.periode_selesai)  AS periode_selesai,
                    COUNT(*)                AS jml_buku,
                    SUM(x.sisa)             AS sisa,
                    SUM(x.sisa_idr)         AS sisa_idr
                FROM (" . $sqlDetail . ") x
                GROUP BY x.periode_ke
                ORDER BY x.periode_ke";
    }

    /* Rekap proyeksi per supplier (rencana pembayaran) */
    private function buildRekapSupplierProyeksi($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdsupplier)                                     AS kdsupplier,
                    COALESCE(NULLIF(TRIM(x.nmsupplier), ''), '')           AS nmsupplier,
                    COUNT(*)                                               AS jml_buku,
                    SUM(x.sisa)                                            AS sisa,
                    SUM(x.sisa_idr)                                        AS sisa_idr,
                    SUM(CASE WHEN x.periode_ke = 0
                             THEN x.sisa ELSE 0 END)                       AS terlambat,
                    SUM(CASE WHEN x.periode_ke = 1
                             THEN x.sisa ELSE 0 END)                       AS periode_1,
                    SUM(CASE WHEN x.periode_ke > x.jml_periode
                             THEN x.sisa ELSE 0 END)                       AS luar_horizon,
                    MIN(CASE WHEN x.periode_ke > 0 THEN x.tgl_jt END)      AS jt_terdekat,
                    MAX(x.umur)                                            AS umur_maks
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdsupplier, x.nmsupplier
                ORDER BY SUM(x.sisa) DESC";
    }

    private function normalisasiRingkasanProyeksi($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_buku'            => $i('jml_buku'),
            'jml_supplier'        => $i('jml_supplier'),
            'total_hutang'        => $f('total_hutang'),
            'total_bayar'         => $f('total_bayar'),
            'total_sisa'          => $f('total_sisa'),
            'total_sisa_idr'      => $f('total_sisa_idr'),
            'total_terlambat'     => $f('total_terlambat'),
            'total_dalam_horizon' => $f('total_dalam_horizon'),
            'total_luar_horizon'  => $f('total_luar_horizon'),
            'umur_maks'           => $i('umur_maks'),
            'jt_terdekat'         => $rekap['jt_terdekat'] ?? null,
        ];
    }

    public function previewLaporanProyeksiHutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdsupplier = trim((string) $this->request->getPost('kdsupplier'));
        $interval   = (int) ($this->request->getPost('interval') ?: 7);
        if ($interval < 1) $interval = 7;
        $horizon    = (int) ($this->request->getPost('horizon') ?: 30);
        if ($horizon < $interval) $horizon = $interval;
        if ($horizon > 365) $horizon = 365;

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        /* ---------- Parse tglrange (tanggal akhir = cut-off proyeksi) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        if (empty($tglAwal) && $cabang === '' && $kdprk === '' && $kdsupplier === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Minimal isi salah satu filter: Tanggal, Cabang, Perkiraan, atau Supplier.',
            ]);
        }

        $bind = [
            $tglAwal, $tglAkhir,
            $cabang ?: null, $kdprk ?: null, $kdsupplier ?: null,
            $interval, $horizon,
        ];

        $sql   = $this->buildQueryProyeksiHutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanProyeksiHutang($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_buku'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        $periodeRows = $this->db->query($this->buildPeriodeProyeksiHutang($sql), $bind)->getResultArray();
        $periode = [];
        foreach ($periodeRows as $p) {
            $periode[] = [
                'periode_ke'      => (int) ($p['periode_ke'] ?? 0),
                'periode_label'   => (string) ($p['periode_label'] ?? ''),
                'periode_mulai'   => $p['periode_mulai'] ?? null,
                'periode_selesai' => $p['periode_selesai'] ?? null,
                'jml_buku'        => (int) ($p['jml_buku'] ?? 0),
                'sisa'            => (float) ($p['sisa'] ?? 0),
                'sisa_idr'        => (float) ($p['sisa_idr'] ?? 0),
            ];
        }

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanProyeksi($rekap),
            'periode'    => $periode,
            'filter'     => [
                'tgl_awal'   => $tglAwal,
                'tgl_akhir'  => $tglAkhir,
                'cabang'     => $cabang,
                'kdprk'      => $kdprk,
                'kdsupplier' => $kdsupplier,
                'interval'   => $interval,
                'horizon'    => $horizon,
            ],
        ]);
    }

    public function downloadLaporanProyeksiHutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdsupplier = trim((string) $this->request->getPost('kdsupplier'));
        $interval   = (int) ($this->request->getPost('interval') ?: 7);
        if ($interval < 1) $interval = 7;
        $horizon    = (int) ($this->request->getPost('horizon') ?: 30);
        if ($horizon < $interval) $horizon = $interval;
        if ($horizon > 365) $horizon = 365;

        /* ---------- Parse tglrange (tanggal akhir = cut-off proyeksi) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        if (empty($tglAwal) && $cabang === '' && $kdprk === '' && $kdsupplier === '') {
            exit('Minimal isi salah satu filter: Tanggal, Cabang, Perkiraan, atau Supplier.');
        }

        $bind = [
            $tglAwal, $tglAkhir,
            $cabang ?: null, $kdprk ?: null, $kdsupplier ?: null,
            $interval, $horizon,
        ];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryProyeksiHutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanProyeksi(
            $this->db->query($this->buildRingkasanProyeksiHutang($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Proyeksi Hutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAkhir));
        if (!empty($tglAwal)) {
            $periodeInfo = date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . $periodeInfo;
        } else {
            $periodeInfo = 's/d ' . $periodeInfo;
        }
        $infoFilter = 'Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Supplier : ' . ($kdsupplier !== '' ? $kdsupplier : 'SEMUA')
                    . '   |   Interval : ' . $interval . ' hari'
                    . '   |   Horizon : ' . $horizon . ' hari';

        $sheet->setCellValue('A1', 'LAPORAN PROYEKSI HUTANG (RENCANA PEMBAYARAN & KEBUTUHAN KAS)');
        $sheet->mergeCells('A1:P1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Cut-off proyeksi : ' . $periodeInfo);
        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:P3');
        $sheet->setCellValue('A4', 'Total Sisa Hutang : ' . number_format($kpi['total_sisa'], 2, ',', '.')
            . '  (IDR ' . number_format($kpi['total_sisa_idr'], 2, ',', '.') . ')'
            . '   |   Terlambat : ' . number_format($kpi['total_terlambat'], 2, ',', '.')
            . '   |   Dalam Horizon : ' . number_format($kpi['total_dalam_horizon'], 2, ',', '.')
            . '   |   Di Luar Horizon : ' . number_format($kpi['total_luar_horizon'], 2, ',', '.')
            . '   |   Supplier : ' . $kpi['jml_supplier']
            . '   |   Buku : ' . $kpi['jml_buku']);
        $sheet->mergeCells('A4:P4');
        $sheet->getStyle('A4')->getFont()->setBold(true);

        $headers = [
            'No', 'Kode Supplier', 'Nama Supplier', 'No. Bukti (LPB)', 'No. Faktur',
            'Tgl LPB', 'Tgl JT', 'Umur (Hari)', 'Nilai Hutang', 'Sudah Dibayar',
            'Sisa Hutang', 'Sisa (IDR)', 'Proyeksi Bayar', 'Rentang Periode',
            'Prioritas', 'Cabang'
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:P6')->getFont()->setBold(true);
        $sheet->getStyle('A6:P6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:P6')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Proyeksi Hutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;
        $tot    = ['hutang' => 0, 'bayar' => 0, 'sisa' => 0, 'sisa_idr' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;

            $tglLpb = !empty($r['tgl_doc']) ? date('d/m/Y', strtotime($r['tgl_doc'])) : '';
            $tglJt  = !empty($r['tgl_jt']) ? date('d/m/Y', strtotime($r['tgl_jt'])) : '';

            $pm = !empty($r['periode_mulai']) ? date('d/m/Y', strtotime($r['periode_mulai'])) : '';
            $ps = !empty($r['periode_selesai']) ? date('d/m/Y', strtotime($r['periode_selesai'])) : '';
            $rentang = '';
            if ($pm !== '' && $ps !== '') {
                $rentang = $pm . ' s/d ' . $ps;
            } elseif ($ps !== '') {
                $rentang = 's/d ' . $ps;
            }

            $nilaiHutang = (float) ($r['nilai_hutang'] ?? 0);
            $nilaiBayar  = (float) ($r['nilai_bayar'] ?? 0);
            $sisa        = (float) ($r['sisa'] ?? 0);
            $sisaIdr     = (float) ($r['sisa_idr'] ?? 0);

            $sheet->fromArray([
                $no,
                trim((string) ($r['kdsupplier'] ?? '')),
                trim((string) ($r['nmsupplier'] ?? '')),
                trim((string) ($r['nobukti'] ?? '')),
                trim((string) ($r['nofaktur'] ?? '')),
                $tglLpb,
                $tglJt,
                (int) ($r['umur'] ?? 0),
                $nilaiHutang,
                $nilaiBayar,
                $sisa,
                $sisaIdr,
                trim((string) ($r['periode_label'] ?? '')),
                $rentang,
                trim((string) ($r['prioritas'] ?? '')),
                trim((string) ($r['cabang'] ?? '')),
            ], null, 'A' . $rowNum, true);

            $tot['hutang']   += $nilaiHutang;
            $tot['bayar']    += $nilaiBayar;
            $tot['sisa']     += $sisa;
            $tot['sisa_idr'] += $sisaIdr;

            /* pewarnaan: terlambat merah, periode 1 kuning */
            $pke = (int) ($r['periode_ke'] ?? 99);
            if ($pke === 0) {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            } elseif ($pke === 1) {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFFBEB');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada hutang outstanding untuk filter yang dipilih.');
            $sheet->mergeCells('A7:P7');
            $rowNum = 8;
        } else {
            $sheet->fromArray([
                '', '', 'TOTAL', '', '', '', '', '',
                $tot['hutang'], $tot['bayar'], $tot['sisa'], $tot['sisa_idr'], '', '', '', '',
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['I', 'J', 'K', 'L'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = ['A' => 6, 'B' => 15, 'C' => 30, 'D' => 22, 'E' => 18, 'F' => 12,
            'G' => 12, 'H' => 11, 'I' => 16, 'J' => 16, 'K' => 16, 'L' => 16,
            'M' => 20, 'N' => 26, 'O' => 12, 'P' => 10];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : PROYEKSI PER PERIODE ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Proyeksi per Periode');

        $sheet2->setCellValue('A1', 'PROYEKSI KEBUTUHAN KAS PER PERIODE');
        $sheet2->mergeCells('A1:I1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', 'Cut-off proyeksi : ' . $periodeInfo . '   |   Interval : '
            . $interval . ' hari   |   Horizon : ' . $horizon . ' hari');
        $sheet2->mergeCells('A2:I2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:I3');

        $headers2 = ['No', 'Periode', 'Kode', 'Mulai', 'Selesai',
            'Jumlah Buku', 'Total Sisa', 'Total Sisa (IDR)', '% dari Total'];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:I5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:I5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:I5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildPeriodeProyeksiHutang($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Proyeksi Hutang periode query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 6;
        $no2  = 0;
        $tot2 = ['buku' => 0, 'sisa' => 0, 'sisa_idr' => 0];

        while ($p = $query2->getUnbufferedRow('array')) {
            $no2++;

            $mulai   = !empty($p['periode_mulai']) ? date('d/m/Y', strtotime($p['periode_mulai'])) : '';
            $selesai = !empty($p['periode_selesai']) ? date('d/m/Y', strtotime($p['periode_selesai'])) : '';

            $sisa    = (float) ($p['sisa'] ?? 0);
            $sisaIdr = (float) ($p['sisa_idr'] ?? 0);
            $pct     = $kpi['total_sisa'] > 0 ? round($sisa / $kpi['total_sisa'] * 100, 2) : 0;

            $sheet2->fromArray([
                $no2,
                trim((string) ($p['periode_label'] ?? '')),
                (int) ($p['periode_ke'] ?? 0),
                $mulai,
                $selesai,
                (int) ($p['jml_buku'] ?? 0),
                $sisa,
                $sisaIdr,
                $pct,
            ], null, 'A' . $row2, true);

            $tot2['buku']     += (int) ($p['jml_buku'] ?? 0);
            $tot2['sisa']     += $sisa;
            $tot2['sisa_idr'] += $sisaIdr;

            if ((int) ($p['periode_ke'] ?? 99) === 0) {
                $sheet2->getStyle("A{$row2}:I{$row2}")->getFont()->setBold(true);
                $sheet2->getStyle("A{$row2}:I{$row2}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            }

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:I6');
            $row2 = 7;
        } else {
            $sheet2->fromArray(['', 'TOTAL', '', '', '', $tot2['buku'],
                $tot2['sisa'], $tot2['sisa_idr'], 100], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('G6:H' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet2->getStyle('I6:I' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00"%"');
        $widths2 = ['A' => 6, 'B' => 26, 'C' => 8, 'D' => 13, 'E' => 13,
            'F' => 13, 'G' => 18, 'H' => 20, 'I' => 13];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');

        /* ================= SHEET 3 : REKAP SUPPLIER (RENCANA BAYAR) ================= */
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Rekap Supplier');

        $sheet3->setCellValue('A1', 'REKAP PROYEKSI HUTANG PER SUPPLIER');
        $sheet3->mergeCells('A1:K1');
        $sheet3->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet3->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet3->setCellValue('A2', 'Cut-off proyeksi : ' . $periodeInfo);
        $sheet3->mergeCells('A2:K2');
        $sheet3->setCellValue('A3', $infoFilter);
        $sheet3->mergeCells('A3:K3');

        $headers3 = ['No', 'Kode Supplier', 'Nama Supplier', 'Jumlah Buku',
            'Total Sisa', 'Total Sisa (IDR)', 'Terlambat', 'Periode 1',
            'Di Luar Horizon', 'JT Terdekat', 'Umur Maks (Hari)'];
        $sheet3->fromArray($headers3, null, 'A5');
        $sheet3->getStyle('A5:K5')->getFont()->setBold(true);
        $sheet3->getStyle('A5:K5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet3->getStyle('A5:K5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query3 = $this->db->query($this->buildRekapSupplierProyeksi($sql), $bind);
        if ($query3 === false) {
            log_message('error', 'Proyeksi Hutang rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row3 = 6;
        $no3  = 0;
        $tot3 = ['buku' => 0, 'sisa' => 0, 'sisa_idr' => 0,
            'terlambat' => 0, 'periode_1' => 0, 'luar' => 0];

        while ($s = $query3->getUnbufferedRow('array')) {
            $no3++;

            $sisa      = (float) ($s['sisa'] ?? 0);
            $sisaIdr   = (float) ($s['sisa_idr'] ?? 0);
            $terlambat = (float) ($s['terlambat'] ?? 0);
            $periode1  = (float) ($s['periode_1'] ?? 0);
            $luar      = (float) ($s['luar_horizon'] ?? 0);

            $jtTerdekat = !empty($s['jt_terdekat'])
                ? date('d/m/Y', strtotime($s['jt_terdekat'])) : '';

            $sheet3->fromArray([
                $no3,
                trim((string) ($s['kdsupplier'] ?? '')),
                trim((string) ($s['nmsupplier'] ?? '')),
                (int) ($s['jml_buku'] ?? 0),
                $sisa,
                $sisaIdr,
                $terlambat,
                $periode1,
                $luar,
                $jtTerdekat,
                (int) ($s['umur_maks'] ?? 0),
            ], null, 'A' . $row3, true);

            $tot3['buku']      += (int) ($s['jml_buku'] ?? 0);
            $tot3['sisa']      += $sisa;
            $tot3['sisa_idr']  += $sisaIdr;
            $tot3['terlambat'] += $terlambat;
            $tot3['periode_1'] += $periode1;
            $tot3['luar']      += $luar;

            if ($terlambat > 0) {
                $sheet3->getStyle("A{$row3}:K{$row3}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            }

            $row3++;
        }

        if ($no3 === 0) {
            $sheet3->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet3->mergeCells('A6:K6');
            $row3 = 7;
        } else {
            $sheet3->fromArray(['', '', 'TOTAL', $tot3['buku'],
                $tot3['sisa'], $tot3['sisa_idr'], $tot3['terlambat'],
                $tot3['periode_1'], $tot3['luar'], '', ''], null, 'A' . $row3, true);
            $sheet3->getStyle("A{$row3}:K{$row3}")->getFont()->setBold(true);
            $sheet3->getStyle("A{$row3}:K{$row3}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row3++;
        }

        $sheet3->getStyle('E6:I' . max(6, $row3 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $widths3 = ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 12, 'E' => 17, 'F' => 19,
            'G' => 15, 'H' => 15, 'I' => 16, 'J' => 13, 'K' => 12];
        foreach ($widths3 as $col => $w) {
            $sheet3->getColumnDimension($col)->setWidth($w);
        }
        $sheet3->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_ProyeksiHutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
       PROYEKSI PIUTANG (AR COLLECTION / CASH INFLOW PROJECTION)
       Menu : I.H.F.3 (sc_mst.menuprg -> report/trans/proyeksipiutang)
       ---------------------------------------------------------
       Untuk accounting: memproyeksikan penerimaan kas dari piutang
       outstanding per invoice/faktur berdasarkan jatuh tempo.

       Sumber data:
       1. sc_trx.penjualan status FINAL (F/P) yang jurnal AR-nya
          sudah POSTED (SALESX) -> nilai piutang per invoice.
          Akun piutang = sc_mst.currency.ppiutang.
       2. sc_trx.penerimaankb_dtl (status F, dk KREDIT/K) yang
          mengalokasikan pembayaran ke nomor invoice (nobukti)
          -> sudah diterima.
       3. sc_trx.transaction_dt journal_type OPENAR
          (Tools > Saldo Awal AR) -> saldo awal piutang.

       Periode proyeksi (terhadap cut-off = tgl_akhir):
         - TERLAMBAT       : tgl_jt < cut-off (segera ditagih)
         - PERIODE 1..N    : tgl_jt pada cut-off+(k-1)*interval .. +k*interval
         - DI LUAR HORIZON : melewati horizon proyeksi
    ========================================================= */
    public function proyeksipiutang()
    {
        /* kode menu mengikuti sc_mst.menuprg : I.H.F.3 */
        $data = $this->commonData('I.H.F.3', 'I.H.F.3/01');
        $data['title']        = "Proyeksi Piutang";
        $data['jenisLaporan'] = 'proyeksipiutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_proyeksipiutang', $data);
    }

    private function cteProyeksiPiutang()
    {
        return "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE) AS tgl_akhir,
                           ?       AS cabang,
                           ?       AS kdprk,
                           ?       AS kdcustomer,
                           ?::int  AS interval_hari,
                           ?::int  AS horizon_hari
                ),

                /* ---------- PERKIRAAN PIUTANG (AR) ---------- */
                ar_account AS (
                    SELECT DISTINCT TRIM(cu.ppiutang) AS idcoa
                    FROM sc_mst.currency cu
                    WHERE COALESCE(TRIM(cu.ppiutang), '') <> ''
                ),

                /* ---------- 1. PIUTANG PER INVOICE (FINAL + POSTED) ---------- */
                invoice_ar AS (
                    SELECT
                        TRIM(p.docno)                               AS nobukti,
                        TRIM(cur.ppiutang)                          AS idcoa,
                        TRIM(p.kdcustomer)                          AS kdcustomer,
                        COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                                 NULLIF(TRIM(p.nmcustomer), ''), '') AS nmcustomer,
                        TRIM(COALESCE(so.pocust, p.docnoso, ''))    AS nofaktur,
                        p.docdate                                   AS tgl_doc,
                        (p.docdate + (COALESCE(p.jthtempo, 30) || ' day')::interval)::date
                                                                    AS tgl_jt,
                        TRIM(COALESCE(p.cabang, ''))                AS cabang,
                        TRIM(COALESCE(p.currcode, 'IDR'))           AS currcode,
                        COALESCE(NULLIF(p.kurs, 0), 1)              AS kurs,
                        COALESCE(p.total, 0)                        AS nilai_piutang
                    FROM sc_trx.penjualan p
                    INNER JOIN sc_mst.currency cur
                        ON TRIM(cur.currcode) = TRIM(COALESCE(p.currcode, ''))
                    LEFT JOIN sc_mst.customer cu
                        ON TRIM(cu.kdcustomer) = TRIM(p.kdcustomer)
                    LEFT JOIN sc_trx.salesorder so
                        ON TRIM(so.docno) = TRIM(p.docnoso)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(COALESCE(p.status, ''))) IN ('F', 'P')
                      AND COALESCE(TRIM(cur.ppiutang), '') <> ''
                      AND p.docdate <= par.tgl_akhir
                      AND (par.tgl_awal IS NULL OR p.docdate >= par.tgl_awal)
                      AND (par.cabang IS NULL OR TRIM(par.cabang) = ''
                           OR TRIM(p.cabang) = TRIM(par.cabang))
                      AND (par.kdprk IS NULL OR TRIM(par.kdprk) = ''
                           OR TRIM(cur.ppiutang) = TRIM(par.kdprk))
                      AND (par.kdcustomer IS NULL OR TRIM(par.kdcustomer) = ''
                           OR TRIM(p.kdcustomer) = TRIM(par.kdcustomer))
                      AND EXISTS (
                          SELECT 1
                          FROM sc_trx.jurnal_hd jh
                          WHERE TRIM(jh.docno) = TRIM(p.docno)
                            AND UPPER(TRIM(jh.journal_type)) = 'SALESX'
                            AND UPPER(TRIM(jh.status)) = 'POSTED'
                      )
                ),
                /* ---------- 2. SALDO AWAL PIUTANG (OPENAR) ---------- */
                openar AS (
                    SELECT
                        TRIM(td.docno)                              AS nobukti,
                        TRIM(td.idcoa)                              AS idcoa,
                        TRIM(td.kdcustomer)                         AS kdcustomer,
                        COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                                 NULLIF(TRIM(td.ncustomer), ''), '') AS nmcustomer,
                        ''::varchar                                 AS nofaktur,
                        td.docdate                                  AS tgl_doc,
                        COALESCE(
                            CASE WHEN TRIM(COALESCE(td.keterangan, ''))
                                      ~ 'Tgl jatuh tempo: [0-9]{4}-[0-9]{2}-[0-9]{2}'
                                 THEN substring(TRIM(td.keterangan)
                                      from 'Tgl jatuh tempo: ([0-9]{4}-[0-9]{2}-[0-9]{2})')::date
                            END,
                            (td.docdate + 30)
                        )                                           AS tgl_jt,
                        TRIM(COALESCE(td.cabang, ''))               AS cabang,
                        TRIM(COALESCE(td.currcode, 'IDR'))          AS currcode,
                        COALESCE(NULLIF(td.kurs, 0), 1)             AS kurs,
                        COALESCE(td.debet, 0)                       AS nilai_piutang
                    FROM sc_trx.transaction_dt td
                    INNER JOIN ar_account aa
                        ON aa.idcoa = TRIM(td.idcoa)
                    LEFT JOIN sc_mst.customer cu
                        ON TRIM(cu.kdcustomer) = TRIM(td.kdcustomer)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(td.journal_type)) = 'OPENAR'
                      AND COALESCE(td.debet, 0) > 0
                      AND td.docdate <= par.tgl_akhir
                      AND (par.tgl_awal IS NULL OR td.docdate >= par.tgl_awal)
                      AND (par.cabang IS NULL OR TRIM(par.cabang) = ''
                           OR TRIM(td.cabang) = TRIM(par.cabang))
                      AND (par.kdprk IS NULL OR TRIM(par.kdprk) = ''
                           OR TRIM(td.idcoa) = TRIM(par.kdprk))
                      AND (par.kdcustomer IS NULL OR TRIM(par.kdcustomer) = ''
                           OR TRIM(td.kdcustomer) = TRIM(par.kdcustomer))
                ),

                piutang_line AS (
                    SELECT nobukti, idcoa, kdcustomer, nmcustomer, nofaktur,
                           tgl_doc, tgl_jt, cabang, currcode, kurs, nilai_piutang
                    FROM invoice_ar
                    UNION ALL
                    SELECT nobukti, idcoa, kdcustomer, nmcustomer, nofaktur,
                           tgl_doc, tgl_jt, cabang, currcode, kurs, nilai_piutang
                    FROM openar
                ),

                piutang_doc AS (
                    SELECT
                        h.idcoa,
                        h.kdcustomer,
                        MAX(h.nmcustomer) AS nmcustomer,
                        h.nobukti,
                        MIN(h.tgl_doc)    AS tgl_doc,
                        MAX(h.nofaktur)   AS nofaktur,
                        MAX(h.tgl_jt)     AS tgl_jt,
                        MAX(h.cabang)     AS cabang,
                        MAX(h.currcode)   AS currcode,
                        MAX(h.kurs)       AS kurs,
                        SUM(h.nilai_piutang) AS nilai_piutang
                    FROM piutang_line h
                    GROUP BY h.idcoa, h.kdcustomer, h.nobukti
                ),
                /* ---------- 3. PENERIMAAN PIUTANG (ALOKASI PER INVOICE) ----------
                   Sumber: penerimaankb_dtl (status F, dk KREDIT/K) dengan
                   nobukti = nomor invoice. Nilai dalam mata uang invoice. */
                terima_doc AS (
                    SELECT
                        TRIM(d.nobukti)             AS nobukti,
                        SUM(COALESCE(d.nilai, 0))   AS nilai_terima
                    FROM sc_trx.penerimaankb_dtl d
                    INNER JOIN sc_trx.penerimaankb h
                        ON TRIM(h.docno) = TRIM(d.docno)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(COALESCE(d.dk, ''))) IN ('KREDIT', 'K')
                      AND UPPER(TRIM(COALESCE(d.status, ''))) IN ('F', 'P')
                      AND UPPER(TRIM(COALESCE(h.status, '')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                      AND COALESCE(TRIM(d.nobukti), '') <> ''
                      AND COALESCE(
                              CASE WHEN TRIM(COALESCE(h.docdate, ''))
                                        ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                   THEN TO_DATE(TRIM(h.docdate), 'DD-MM-YYYY')
                              END,
                              h.inputdate::date
                          ) <= par.tgl_akhir
                    GROUP BY TRIM(d.nobukti)
                ),

                /* ---------- 4. DASAR PROYEKSI (SISA + JATUH TEMPO) ---------- */
                hitung AS (
                    SELECT
                        pd.idcoa,
                        pd.kdcustomer,
                        pd.nmcustomer,
                        pd.nobukti,
                        pd.tgl_doc,
                        pd.nofaktur,
                        pd.tgl_jt,
                        pd.cabang,
                        pd.currcode,
                        pd.kurs,
                        pd.nilai_piutang,
                        COALESCE(td.nilai_terima, 0)                     AS nilai_bayar,
                        (pd.nilai_piutang - COALESCE(td.nilai_terima, 0)) AS sisa,
                        par.tgl_akhir,
                        par.interval_hari,
                        par.horizon_hari
                    FROM piutang_doc pd
                    CROSS JOIN parameter par
                    LEFT JOIN terima_doc td
                        ON td.nobukti = pd.nobukti
                ),

                hitung2 AS (
                    SELECT
                        h.*,
                        (h.tgl_akhir - h.tgl_jt) AS umur,
                        CEIL(h.horizon_hari::numeric / h.interval_hari)::int AS jml_periode
                    FROM hitung h
                ),

                /* ---------- 5. PEMETAAN PERIODE PROYEKSI ---------- */
                proyeksi AS (
                    SELECT
                        h.*,
                        CASE WHEN h.umur > 0 THEN 0
                             ELSE GREATEST(
                                      FLOOR((h.tgl_jt - h.tgl_akhir)::numeric
                                            / h.interval_hari)::int + 1,
                                      1)
                        END AS periode_ke
                    FROM hitung2 h
                ),

                berlabel AS (
                    SELECT
                        p.*,
                        CASE WHEN p.periode_ke = 0 THEN NULL::date
                             ELSE (p.tgl_akhir + ((p.periode_ke - 1) * p.interval_hari)) END
                                                                        AS periode_mulai,
                        CASE WHEN p.periode_ke = 0 THEN p.tgl_akhir
                             ELSE (p.tgl_akhir + ((p.periode_ke * p.interval_hari) - 1)) END
                                                                        AS periode_selesai,
                        CASE WHEN p.periode_ke = 0 THEN 'TERLAMBAT'
                             WHEN p.periode_ke > p.jml_periode
                                  THEN 'DI LUAR HORIZON'
                             ELSE 'PERIODE ' || p.periode_ke END AS periode_label
                    FROM proyeksi p
                )";
    }


    /* Detail proyeksi piutang per invoice (outstanding) */
    private function buildQueryProyeksiPiutang()
    {
        $sql = $this->cteProyeksiPiutang() . "

                SELECT
                    TRIM(b.idcoa)                                AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '')                  AS nmprk,
                    TRIM(b.kdcustomer)                           AS kdcustomer,
                    COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                             NULLIF(TRIM(b.nmcustomer), ''), '') AS nmcustomer,
                    TRIM(b.nobukti)                              AS nobukti,
                    b.tgl_doc                                    AS tgl_doc,
                    TRIM(b.nofaktur)                             AS nofaktur,
                    b.tgl_jt                                     AS tgl_jt,
                    b.umur                                       AS umur,
                    b.nilai_piutang                              AS nilai_piutang,
                    b.nilai_bayar                                AS nilai_bayar,
                    b.sisa                                       AS sisa,
                    (b.sisa * b.kurs)                            AS sisa_idr,
                    b.periode_ke                                 AS periode_ke,
                    b.periode_label                              AS periode_label,
                    b.periode_mulai                              AS periode_mulai,
                    b.periode_selesai                            AS periode_selesai,
                    b.jml_periode                                AS jml_periode,
                    CASE WHEN b.periode_ke = 0
                              AND b.umur > (b.interval_hari * 2) THEN 'KRITIS'
                         WHEN b.periode_ke = 0              THEN 'TINGGI'
                         WHEN b.periode_ke <= 1             THEN 'SEGERA'
                         ELSE 'RENCANA' END                  AS prioritas,
                    TRIM(b.currcode)                             AS currcode,
                    b.kurs                                       AS kurs,
                    TRIM(b.cabang)                               AS cabang
                FROM berlabel b
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(b.idcoa)
                LEFT JOIN sc_mst.customer cu
                    ON TRIM(cu.kdcustomer) = TRIM(b.kdcustomer)
                WHERE b.sisa > 0.005
                ORDER BY b.periode_ke, b.tgl_jt, b.sisa DESC,
                         b.kdcustomer, b.nobukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Ringkasan proyeksi piutang (KPI) */
    private function buildRingkasanProyeksiPiutang($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                                AS jml_invoice,
                    COUNT(DISTINCT x.kdcustomer)                            AS jml_customer,
                    SUM(x.nilai_piutang)                                    AS total_piutang,
                    SUM(x.nilai_bayar)                                      AS total_terima,
                    SUM(x.sisa)                                             AS total_sisa,
                    SUM(x.sisa_idr)                                         AS total_sisa_idr,
                    SUM(CASE WHEN x.periode_ke = 0
                             THEN x.sisa ELSE 0 END)                        AS total_terlambat,
                    SUM(CASE WHEN x.periode_ke > 0
                              AND x.periode_ke <= x.jml_periode
                             THEN x.sisa ELSE 0 END)                        AS total_dalam_horizon,
                    SUM(CASE WHEN x.periode_ke > x.jml_periode
                             THEN x.sisa ELSE 0 END)                        AS total_luar_horizon,
                    MIN(CASE WHEN x.periode_ke > 0 THEN x.tgl_jt END)       AS jt_terdekat,
                    MAX(x.umur)                                             AS umur_maks
                FROM (" . $sqlDetail . ") x";
    }

    /* Proyeksi penerimaan per periode */
    private function buildPeriodeProyeksiPiutang($sqlDetail)
    {
        return "SELECT
                    x.periode_ke            AS periode_ke,
                    MIN(x.periode_label)    AS periode_label,
                    MIN(x.periode_mulai)    AS periode_mulai,
                    MAX(x.periode_selesai)  AS periode_selesai,
                    COUNT(*)                AS jml_invoice,
                    SUM(x.sisa)             AS sisa,
                    SUM(x.sisa_idr)         AS sisa_idr
                FROM (" . $sqlDetail . ") x
                GROUP BY x.periode_ke
                ORDER BY x.periode_ke";
    }

    /* Rekap proyeksi per customer (rencana penerimaan) */
    private function buildRekapCustomerProyeksiPiutang($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdcustomer)                                     AS kdcustomer,
                    COALESCE(NULLIF(TRIM(x.nmcustomer), ''), '')           AS nmcustomer,
                    COUNT(*)                                               AS jml_invoice,
                    SUM(x.sisa)                                            AS sisa,
                    SUM(x.sisa_idr)                                        AS sisa_idr,
                    SUM(CASE WHEN x.periode_ke = 0
                             THEN x.sisa ELSE 0 END)                       AS terlambat,
                    SUM(CASE WHEN x.periode_ke = 1
                             THEN x.sisa ELSE 0 END)                       AS periode_1,
                    SUM(CASE WHEN x.periode_ke > x.jml_periode
                             THEN x.sisa ELSE 0 END)                       AS luar_horizon,
                    MIN(CASE WHEN x.periode_ke > 0 THEN x.tgl_jt END)      AS jt_terdekat,
                    MAX(x.umur)                                            AS umur_maks
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdcustomer, x.nmcustomer
                ORDER BY SUM(x.sisa) DESC";
    }

    private function normalisasiRingkasanProyeksiPiutang($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_invoice'         => $i('jml_invoice'),
            'jml_customer'        => $i('jml_customer'),
            'total_piutang'       => $f('total_piutang'),
            'total_terima'        => $f('total_terima'),
            'total_sisa'          => $f('total_sisa'),
            'total_sisa_idr'      => $f('total_sisa_idr'),
            'total_terlambat'     => $f('total_terlambat'),
            'total_dalam_horizon' => $f('total_dalam_horizon'),
            'total_luar_horizon'  => $f('total_luar_horizon'),
            'umur_maks'           => $i('umur_maks'),
            'jt_terdekat'         => $rekap['jt_terdekat'] ?? null,
        ];
    }





    public function previewLaporanProyeksiPiutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $interval   = (int) ($this->request->getPost('interval') ?: 7);
        if ($interval < 1) $interval = 7;
        $horizon    = (int) ($this->request->getPost('horizon') ?: 30);
        if ($horizon < $interval) $horizon = $interval;
        if ($horizon > 365) $horizon = 365;

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        /* ---------- Parse tglrange (tanggal akhir = cut-off proyeksi) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        if (empty($tglAwal) && $cabang === '' && $kdprk === '' && $kdcustomer === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Minimal isi salah satu filter: Tanggal, Cabang, Perkiraan, atau Customer.',
            ]);
        }

        $bind = [
            $tglAwal, $tglAkhir,
            $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null,
            $interval, $horizon,
        ];

        $sql   = $this->buildQueryProyeksiPiutang();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanProyeksiPiutang($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_invoice'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        $periodeRows = $this->db->query($this->buildPeriodeProyeksiPiutang($sql), $bind)->getResultArray();
        $periode = [];
        foreach ($periodeRows as $p) {
            $periode[] = [
                'periode_ke'      => (int) ($p['periode_ke'] ?? 0),
                'periode_label'   => (string) ($p['periode_label'] ?? ''),
                'periode_mulai'   => $p['periode_mulai'] ?? null,
                'periode_selesai' => $p['periode_selesai'] ?? null,
                'jml_buku'        => (int) ($p['jml_invoice'] ?? 0),
                'sisa'            => (float) ($p['sisa'] ?? 0),
                'sisa_idr'        => (float) ($p['sisa_idr'] ?? 0),
            ];
        }

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanProyeksiPiutang($rekap),
            'periode'    => $periode,
            'filter'     => [
                'tgl_awal'   => $tglAwal,
                'tgl_akhir'  => $tglAkhir,
                'cabang'     => $cabang,
                'kdprk'      => $kdprk,
                'kdcustomer' => $kdcustomer,
                'interval'   => $interval,
                'horizon'    => $horizon,
            ],
        ]);
    }


    public function downloadLaporanProyeksiPiutang()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $interval   = (int) ($this->request->getPost('interval') ?: 7);
        if ($interval < 1) $interval = 7;
        $horizon    = (int) ($this->request->getPost('horizon') ?: 30);
        if ($horizon < $interval) $horizon = $interval;
        if ($horizon > 365) $horizon = 365;

        /* ---------- Parse tglrange (tanggal akhir = cut-off proyeksi) ---------- */
        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        if (empty($tglAwal) && $cabang === '' && $kdprk === '' && $kdcustomer === '') {
            exit('Minimal isi salah satu filter: Tanggal, Cabang, Perkiraan, atau Customer.');
        }

        $bind = [
            $tglAwal, $tglAkhir,
            $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null,
            $interval, $horizon,
        ];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryProyeksiPiutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanProyeksiPiutang(
            $this->db->query($this->buildRingkasanProyeksiPiutang($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Proyeksi Piutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAkhir));
        if (!empty($tglAwal)) {
            $periodeInfo = date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . $periodeInfo;
        } else {
            $periodeInfo = 's/d ' . $periodeInfo;
        }
        $infoFilter = 'Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Customer : ' . ($kdcustomer !== '' ? $kdcustomer : 'SEMUA')
                    . '   |   Interval : ' . $interval . ' hari'
                    . '   |   Horizon : ' . $horizon . ' hari';

        $sheet->setCellValue('A1', 'LAPORAN PROYEKSI PIUTANG (RENCANA PENERIMAAN KAS)');
        $sheet->mergeCells('A1:P1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', 'Cut-off proyeksi : ' . $periodeInfo);
        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A3', $infoFilter);
        $sheet->mergeCells('A3:P3');
        $sheet->setCellValue('A4', 'Total Sisa Piutang : ' . number_format($kpi['total_sisa'], 2, ',', '.')
            . '  (IDR ' . number_format($kpi['total_sisa_idr'], 2, ',', '.') . ')'
            . '   |   Terlambat : ' . number_format($kpi['total_terlambat'], 2, ',', '.')
            . '   |   Dalam Horizon : ' . number_format($kpi['total_dalam_horizon'], 2, ',', '.')
            . '   |   Di Luar Horizon : ' . number_format($kpi['total_luar_horizon'], 2, ',', '.')
            . '   |   Customer : ' . $kpi['jml_customer']
            . '   |   Invoice : ' . $kpi['jml_invoice']);
        $sheet->mergeCells('A4:P4');
        $sheet->getStyle('A4')->getFont()->setBold(true);

        $headers = [
            'No', 'Kode Customer', 'Nama Customer', 'No. Bukti (Invoice)', 'No. PO / SO',
            'Tgl Invoice', 'Tgl JT', 'Umur (Hari)', 'Nilai Piutang', 'Sudah Diterima',
            'Sisa Piutang', 'Sisa (IDR)', 'Proyeksi Terima', 'Rentang Periode',
            'Prioritas', 'Cabang'
        ];
        $sheet->fromArray($headers, null, 'A6');
        $sheet->getStyle('A6:P6')->getFont()->setBold(true);
        $sheet->getStyle('A6:P6')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A6:P6')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Proyeksi Piutang query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 7;
        $no     = 0;
        $tot    = ['piutang' => 0, 'terima' => 0, 'sisa' => 0, 'sisa_idr' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;

            $tglDoc = !empty($r['tgl_doc']) ? date('d/m/Y', strtotime($r['tgl_doc'])) : '';
            $tglJt  = !empty($r['tgl_jt']) ? date('d/m/Y', strtotime($r['tgl_jt'])) : '';

            $pm = !empty($r['periode_mulai']) ? date('d/m/Y', strtotime($r['periode_mulai'])) : '';
            $ps = !empty($r['periode_selesai']) ? date('d/m/Y', strtotime($r['periode_selesai'])) : '';
            $rentang = '';
            if ($pm !== '' && $ps !== '') {
                $rentang = $pm . ' s/d ' . $ps;
            } elseif ($ps !== '') {
                $rentang = 's/d ' . $ps;
            }

            $nilaiPiutang = (float) ($r['nilai_piutang'] ?? 0);
            $nilaiTerima  = (float) ($r['nilai_bayar'] ?? 0);
            $sisa         = (float) ($r['sisa'] ?? 0);
            $sisaIdr      = (float) ($r['sisa_idr'] ?? 0);

            $sheet->fromArray([
                $no,
                trim((string) ($r['kdcustomer'] ?? '')),
                trim((string) ($r['nmcustomer'] ?? '')),
                trim((string) ($r['nobukti'] ?? '')),
                trim((string) ($r['nofaktur'] ?? '')),
                $tglDoc,
                $tglJt,
                (int) ($r['umur'] ?? 0),
                $nilaiPiutang,
                $nilaiTerima,
                $sisa,
                $sisaIdr,
                trim((string) ($r['periode_label'] ?? '')),
                $rentang,
                trim((string) ($r['prioritas'] ?? '')),
                trim((string) ($r['cabang'] ?? '')),
            ], null, 'A' . $rowNum, true);

            $tot['piutang']  += $nilaiPiutang;
            $tot['terima']   += $nilaiTerima;
            $tot['sisa']     += $sisa;
            $tot['sisa_idr'] += $sisaIdr;

            /* pewarnaan: terlambat merah, periode 1 kuning */
            $pke = (int) ($r['periode_ke'] ?? 99);
            if ($pke === 0) {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            } elseif ($pke === 1) {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFFBEB');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A7', 'Tidak ada piutang outstanding untuk filter yang dipilih.');
            $sheet->mergeCells('A7:P7');
            $rowNum = 8;
        } else {
            $sheet->fromArray([
                '', '', 'TOTAL', '', '', '', '', '',
                $tot['piutang'], $tot['terima'], $tot['sisa'], $tot['sisa_idr'], '', '', '', '',
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $firstData = 7;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['I', 'J', 'K', 'L'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $widths = [
            'A' => 6, 'B' => 15, 'C' => 30, 'D' => 22, 'E' => 18,
            'F' => 12, 'G' => 12, 'H' => 11, 'I' => 16, 'J' => 16,
            'K' => 16, 'L' => 18, 'M' => 16, 'N' => 24, 'O' => 12, 'P' => 10,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A7');

        /* ================= SHEET 2 : PROYEKSI PER PERIODE ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Per Periode');

        $sheet2->setCellValue('A1', 'PROYEKSI PENERIMAAN PIUTANG PER PERIODE');
        $sheet2->mergeCells('A1:I1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', 'Cut-off proyeksi : ' . $periodeInfo);
        $sheet2->mergeCells('A2:I2');
        $sheet2->setCellValue('A3', $infoFilter);
        $sheet2->mergeCells('A3:I3');

        $headers2 = ['No', 'Periode', 'Ke', 'Mulai', 'Selesai',
            'Jumlah Invoice', 'Sisa Piutang', 'Sisa (IDR)', '% dari Total'];
        $sheet2->fromArray($headers2, null, 'A5');
        $sheet2->getStyle('A5:I5')->getFont()->setBold(true);
        $sheet2->getStyle('A5:I5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A5:I5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildPeriodeProyeksiPiutang($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'Proyeksi Piutang periode query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 6;
        $no2  = 0;
        $tot2 = ['invoice' => 0, 'sisa' => 0, 'sisa_idr' => 0];

        while ($p = $query2->getUnbufferedRow('array')) {
            $no2++;

            $mulai   = !empty($p['periode_mulai']) ? date('d/m/Y', strtotime($p['periode_mulai'])) : '';
            $selesai = !empty($p['periode_selesai']) ? date('d/m/Y', strtotime($p['periode_selesai'])) : '';

            $sisa    = (float) ($p['sisa'] ?? 0);
            $sisaIdr = (float) ($p['sisa_idr'] ?? 0);
            $pct     = $kpi['total_sisa'] > 0 ? round($sisa / $kpi['total_sisa'] * 100, 2) : 0;

            $sheet2->fromArray([
                $no2,
                trim((string) ($p['periode_label'] ?? '')),
                (int) ($p['periode_ke'] ?? 0),
                $mulai,
                $selesai,
                (int) ($p['jml_invoice'] ?? 0),
                $sisa,
                $sisaIdr,
                $pct,
            ], null, 'A' . $row2, true);

            $tot2['invoice']  += (int) ($p['jml_invoice'] ?? 0);
            $tot2['sisa']     += $sisa;
            $tot2['sisa_idr'] += $sisaIdr;

            if ((int) ($p['periode_ke'] ?? 99) === 0) {
                $sheet2->getStyle("A{$row2}:I{$row2}")->getFont()->setBold(true);
                $sheet2->getStyle("A{$row2}:I{$row2}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            }

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A6:I6');
            $row2 = 7;
        } else {
            $sheet2->fromArray(['', 'TOTAL', '', '', '', $tot2['invoice'],
                $tot2['sisa'], $tot2['sisa_idr'], 100], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:I{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('G6:H' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet2->getStyle('I6:I' . max(6, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00"%"');
        $widths2 = ['A' => 6, 'B' => 26, 'C' => 8, 'D' => 13, 'E' => 13,
            'F' => 15, 'G' => 18, 'H' => 20, 'I' => 13];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A6');



        /* ================= SHEET 3 : REKAP CUSTOMER (RENCANA TERIMA) ================= */
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Rekap Customer');

        $sheet3->setCellValue('A1', 'REKAP PROYEKSI PIUTANG PER CUSTOMER');
        $sheet3->mergeCells('A1:K1');
        $sheet3->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet3->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet3->setCellValue('A2', 'Cut-off proyeksi : ' . $periodeInfo);
        $sheet3->mergeCells('A2:K2');
        $sheet3->setCellValue('A3', $infoFilter);
        $sheet3->mergeCells('A3:K3');

        $headers3 = ['No', 'Kode Customer', 'Nama Customer', 'Jumlah Invoice',
            'Total Sisa', 'Total Sisa (IDR)', 'Terlambat', 'Periode 1',
            'Di Luar Horizon', 'JT Terdekat', 'Umur Maks (Hari)'];
        $sheet3->fromArray($headers3, null, 'A5');
        $sheet3->getStyle('A5:K5')->getFont()->setBold(true);
        $sheet3->getStyle('A5:K5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet3->getStyle('A5:K5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query3 = $this->db->query($this->buildRekapCustomerProyeksiPiutang($sql), $bind);
        if ($query3 === false) {
            log_message('error', 'Proyeksi Piutang rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row3 = 6;
        $no3  = 0;
        $tot3 = ['invoice' => 0, 'sisa' => 0, 'sisa_idr' => 0,
            'terlambat' => 0, 'periode_1' => 0, 'luar' => 0];

        while ($s = $query3->getUnbufferedRow('array')) {
            $no3++;

            $sisa      = (float) ($s['sisa'] ?? 0);
            $sisaIdr   = (float) ($s['sisa_idr'] ?? 0);
            $terlambat = (float) ($s['terlambat'] ?? 0);
            $periode1  = (float) ($s['periode_1'] ?? 0);
            $luar      = (float) ($s['luar_horizon'] ?? 0);

            $jtTerdekat = !empty($s['jt_terdekat'])
                ? date('d/m/Y', strtotime($s['jt_terdekat'])) : '';

            $sheet3->fromArray([
                $no3,
                trim((string) ($s['kdcustomer'] ?? '')),
                trim((string) ($s['nmcustomer'] ?? '')),
                (int) ($s['jml_invoice'] ?? 0),
                $sisa,
                $sisaIdr,
                $terlambat,
                $periode1,
                $luar,
                $jtTerdekat,
                (int) ($s['umur_maks'] ?? 0),
            ], null, 'A' . $row3, true);

            $tot3['invoice']   += (int) ($s['jml_invoice'] ?? 0);
            $tot3['sisa']      += $sisa;
            $tot3['sisa_idr']  += $sisaIdr;
            $tot3['terlambat'] += $terlambat;
            $tot3['periode_1'] += $periode1;
            $tot3['luar']      += $luar;

            if ($terlambat > 0) {
                $sheet3->getStyle("A{$row3}:K{$row3}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFDE2E2');
            }

            $row3++;
        }

        if ($no3 === 0) {
            $sheet3->setCellValue('A6', 'Tidak ada data untuk filter yang dipilih.');
            $sheet3->mergeCells('A6:K6');
            $row3 = 7;
        } else {
            $sheet3->fromArray(['', '', 'TOTAL', $tot3['invoice'],
                $tot3['sisa'], $tot3['sisa_idr'], $tot3['terlambat'],
                $tot3['periode_1'], $tot3['luar'], '', ''], null, 'A' . $row3, true);
            $sheet3->getStyle("A{$row3}:K{$row3}")->getFont()->setBold(true);
            $sheet3->getStyle("A{$row3}:K{$row3}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row3++;
        }

        $sheet3->getStyle('E6:I' . max(6, $row3 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');

        $widths3 = ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 12, 'E' => 17, 'F' => 19,
            'G' => 15, 'H' => 15, 'I' => 16, 'J' => 13, 'K' => 12];
        foreach ($widths3 as $col => $w) {
            $sheet3->getColumnDimension($col)->setWidth($w);
        }
        $sheet3->freezePane('A6');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_ProyeksiPiutang_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    /* =========================================================
       HISTORY NOTA PIUTANG (AR INVOICE & RECEIPT HISTORY)
       Menu : I.H.F.6  -> report/trans/historynotapiutang
       ========================================================= */
    public function historynotapiutang()
    {
        $data = $this->commonData('I.H.F.6', 'I.H.F.6/01');
        $data['title']        = "History Nota Piutang";
        $data['jenisLaporan'] = 'historynotapiutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_historynota', $data);
    }

    /* =========================================================
       HISTORY NOTA HUTANG (AP INVOICE & PAYMENT HISTORY)
       Menu : I.H.E.5  -> report/trans/historynotahutang
       ========================================================= */
    public function historynotahutang()
    {
        $data = $this->commonData('I.H.E.5', 'I.H.E.5/01');
        $data['title']        = "History Nota Hutang";
        $data['jenisLaporan'] = 'historynotahutang';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_historynota', $data);
    }

    /* Riwayat nota piutang: invoice final (SALESX POSTED) + penerimaan KB */
    private function buildQueryHistoryNotaPiutang()
    {
        $sql = "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE) AS tgl_akhir,
                           ? AS cabang,
                           ? AS kdprk,
                           ? AS kdcustomer,
                           UPPER(COALESCE(?, 'SEMUA')) AS status_nota
                ),

                /* ---------- 1. NOTA PIUTANG (INVOICE FINAL + JURNAL AR POSTED) ---------- */
                invoice_ar AS (
                    SELECT
                        TRIM(p.docno)                               AS nobukti,
                        p.docdate                                   AS tgl_nota,
                        TRIM(COALESCE(so.pocust, p.docnoso, ''))    AS nofaktur,
                        TRIM(p.kdcustomer)                          AS kdparty,
                        COALESCE(NULLIF(TRIM(c.nmcustomer), ''),
                                 NULLIF(TRIM(p.nmcustomer), ''), '') AS nmparty,
                        TRIM(cur.ppiutang)                          AS idcoa,
                        (p.docdate + (COALESCE(p.jthtempo, 30) || ' day')::interval)::date
                                                                    AS tgl_jt,
                        TRIM(COALESCE(p.currcode, 'IDR'))           AS currcode,
                        COALESCE(NULLIF(p.kurs, 0), 1)              AS kurs,
                        COALESCE(p.total, 0)                        AS nilai_nota,
                        TRIM(COALESCE(p.cabang, ''))                AS cabang
                    FROM sc_trx.penjualan p
                    INNER JOIN sc_mst.currency cur
                        ON TRIM(cur.currcode) = TRIM(COALESCE(p.currcode, ''))
                    LEFT JOIN sc_mst.customer c
                        ON TRIM(c.kdcustomer) = TRIM(p.kdcustomer)
                    LEFT JOIN sc_trx.salesorder so
                        ON TRIM(so.docno) = TRIM(p.docnoso)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(COALESCE(p.status, ''))) IN ('F', 'P')
                      AND COALESCE(TRIM(cur.ppiutang), '') <> ''
                      AND p.docdate <= par.tgl_akhir
                      AND (par.tgl_awal IS NULL OR p.docdate >= par.tgl_awal)
                      AND (par.cabang IS NULL OR TRIM(par.cabang) = ''
                           OR TRIM(p.cabang) = TRIM(par.cabang))
                      AND (par.kdprk IS NULL OR TRIM(par.kdprk) = ''
                           OR TRIM(cur.ppiutang) = TRIM(par.kdprk))
                      AND (par.kdcustomer IS NULL OR TRIM(par.kdcustomer) = ''
                           OR TRIM(p.kdcustomer) = TRIM(par.kdcustomer))
                      AND EXISTS (
                          SELECT 1
                          FROM sc_trx.jurnal_hd jh
                          WHERE TRIM(jh.docno) = TRIM(p.docno)
                            AND UPPER(TRIM(jh.journal_type)) = 'SALESX'
                            AND UPPER(TRIM(jh.status)) = 'POSTED'
                      )
                ),
                /* ---------- 2. RIWAYAT PENERIMAAN PER NOTA ---------- */
                bayar_line AS (
                    SELECT
                        TRIM(d.nobukti) AS nobukti,
                        TRIM(d.docno)   AS bukti,
                        COALESCE(
                            CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                      ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                 THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                            END,
                            kb.inputdate::date
                        )               AS tgl,
                        COALESCE(d.nilai, 0) AS nilai
                    FROM sc_trx.penerimaankb_dtl d
                    INNER JOIN sc_trx.penerimaankb kb
                        ON TRIM(kb.docno) = TRIM(d.docno)
                    CROSS JOIN parameter par
                    WHERE UPPER(TRIM(COALESCE(d.dk, ''))) IN ('KREDIT', 'K')
                      AND UPPER(TRIM(COALESCE(d.status, ''))) IN ('F', 'P')
                      AND UPPER(TRIM(COALESCE(kb.status, '')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                      AND COALESCE(TRIM(d.nobukti), '') <> ''
                      AND COALESCE(
                              CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                        ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                   THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                              END,
                              kb.inputdate::date
                          ) <= par.tgl_akhir
                ),

                bayar AS (
                    SELECT b.nobukti,
                           SUM(b.nilai) AS nilai_bayar,
                           MAX(b.tgl)   AS tgl_bayar
                    FROM bayar_line b
                    GROUP BY b.nobukti
                ),

                bukti_last AS (
                    SELECT DISTINCT ON (b.nobukti)
                           b.nobukti, b.bukti, b.tgl
                    FROM bayar_line b
                    ORDER BY b.nobukti, b.tgl DESC NULLS LAST, b.bukti DESC
                ),

                hitung AS (
                    SELECT
                        i.*,
                        COALESCE(b.nilai_bayar, 0)                     AS nilai_bayar,
                        (i.nilai_nota - COALESCE(b.nilai_bayar, 0))    AS sisa,
                        (par.tgl_akhir - i.tgl_jt)                     AS umur,
                        b.tgl_bayar,
                        COALESCE(bl.bukti, '')                         AS bukti_bayar,
                        CASE WHEN i.nilai_nota - COALESCE(b.nilai_bayar, 0) <= 0.005
                             THEN 'LUNAS'
                             WHEN COALESCE(b.nilai_bayar, 0) > 0
                             THEN 'SEBAGIAN'
                             ELSE 'BELUM' END                          AS status_nota
                    FROM invoice_ar i
                    CROSS JOIN parameter par
                    LEFT JOIN bayar b
                        ON b.nobukti = i.nobukti
                    LEFT JOIN bukti_last bl
                        ON bl.nobukti = i.nobukti
                )

                SELECT
                    TRIM(h.nobukti)     AS nobukti,
                    h.tgl_nota          AS tgl_nota,
                    TRIM(h.nofaktur)    AS nofaktur,
                    TRIM(h.kdparty)     AS kdparty,
                    TRIM(h.nmparty)     AS nmparty,
                    TRIM(h.idcoa)       AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '') AS nmprk,
                    TRIM(h.currcode)    AS currcode,
                    h.kurs              AS kurs,
                    h.nilai_nota        AS nilai_nota,
                    h.nilai_bayar       AS nilai_bayar,
                    h.sisa              AS sisa,
                    h.tgl_jt            AS tgl_jt,
                    h.umur              AS umur,
                    h.status_nota       AS status_nota,
                    h.tgl_bayar         AS tgl_bayar,
                    TRIM(h.bukti_bayar) AS bukti_bayar,
                    TRIM(h.cabang)      AS cabang,
                    COALESCE(TRIM(bj.nmbranch), '') AS namajob,
                    par.tgl_akhir       AS tgl_akhir
                FROM hitung h
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(h.idcoa)
                LEFT JOIN sc_mst.branchjob bj
                    ON TRIM(bj.idbranch) = TRIM(h.cabang)
                CROSS JOIN parameter par
                WHERE par.status_nota = 'SEMUA'
                   OR h.status_nota = par.status_nota
                ORDER BY h.tgl_nota DESC, h.nobukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Riwayat nota hutang: sumber data menu DAFTAR HUTANG
       (sc_trx.v_ap_outstanding, I.L.A.3) + pelunasan bukti keluar bank
       (jurnal_hd_penggunaan). Sisa & status dihitung sama seperti model
       M_Arap (Daftar Hutang) supaya angka laporan identik. */
    private function buildQueryHistoryNotaHutang()
    {
        $sql = "WITH parameter AS (
                    SELECT ?::date AS tgl_awal,
                           COALESCE(?::date, CURRENT_DATE) AS tgl_akhir,
                           ? AS cabang,
                           ? AS kdprk,
                           ? AS kdsupplier,
                           UPPER(COALESCE(?, 'SEMUA')) AS status_nota
                ),

                /* ---------- 1. PELUNASAN DARI BUKTI KELUAR BANK ---------- */
                bayar_usage AS (
                    SELECT
                        TRIM(u.nobukti) AS nobukti,
                        SUM(CASE WHEN UPPER(TRIM(u.dk)) = 'K'
                                 THEN -COALESCE(u.nilai, 0)
                                 ELSE COALESCE(u.nilai, 0) END) AS nilai_bayar
                    FROM sc_trx.jurnal_hd_penggunaan u
                    WHERE COALESCE(TRIM(u.nobukti), '') <> ''
                      AND UPPER(TRIM(COALESCE(u.status, 'P')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                    GROUP BY TRIM(u.nobukti)
                ),

                bukti_last AS (
                    SELECT DISTINCT ON (TRIM(u.nobukti))
                           TRIM(u.nobukti) AS nobukti,
                           TRIM(u.docno)   AS bukti,
                           COALESCE(
                               CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                         ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                    THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                               END,
                               u.inputdate::date,
                               CURRENT_DATE
                           )               AS tgl
                    FROM sc_trx.jurnal_hd_penggunaan u
                    LEFT JOIN sc_trx.pengeluarankb kb
                        ON TRIM(kb.docno) = TRIM(u.docno)
                    WHERE COALESCE(TRIM(u.nobukti), '') <> ''
                      AND UPPER(TRIM(COALESCE(u.status, 'P')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                    ORDER BY TRIM(u.nobukti),
                             COALESCE(
                                 CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                           ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                      THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                                 END,
                                 u.inputdate::date,
                                 CURRENT_DATE
                             ) DESC,
                             TRIM(u.docno) DESC
                ),

                /* ---------- 2. NOTA HUTANG DARI DAFTAR HUTANG ---------- */
                invoice_ap AS (
                    SELECT
                        TRIM(v.source_docno)                AS nobukti,
                        v.docdate                           AS tgl_nota,
                        v.duedate                           AS tgl_jt,
                        TRIM(COALESCE(lp.nofaktur, ''))     AS nofaktur,
                        TRIM(v.kdsupplier)                  AS kdparty,
                        TRIM(v.nsupplier)                   AS nmparty,
                        /* COA hutang = akun AP per mata uang (sc_mst.currency.phutang),
                           sama dengan konfigurasi posting GRNREC. */
                        TRIM(COALESCE(cur.phutang, ''))     AS idcoa,
                        TRIM(COALESCE(v.currcode, 'IDR'))   AS currcode,
                        COALESCE(NULLIF(v.kurs, 0), 1)      AS kurs,
                        COALESCE(v.nilai_hutang, 0)         AS nilai_nota,
                        COALESCE(v.total_bayar, 0)          AS nilai_bayar_alokasi,
                        COALESCE(
                            NULLIF(TRIM(lp.cabang), ''),
                            (SELECT TRIM(ch.cabang)
                             FROM sc_trx.jurnal_hd ch
                             WHERE TRIM(ch.docno) = TRIM(v.source_docno)
                             ORDER BY ch.trxdate DESC, ch.id DESC
                             LIMIT 1),
                            ''
                        )                                   AS cabang
                    FROM sc_trx.v_ap_outstanding v
                    LEFT JOIN sc_trx.lpb lp
                        ON TRIM(lp.docno) = TRIM(v.source_docno)
                    LEFT JOIN sc_mst.currency cur
                        ON TRIM(cur.currcode) = TRIM(COALESCE(v.currcode, ''))
                    CROSS JOIN parameter par
                    WHERE v.docdate <= par.tgl_akhir
                      AND (par.tgl_awal IS NULL OR v.docdate >= par.tgl_awal)
                      AND (par.kdsupplier IS NULL OR TRIM(par.kdsupplier) = ''
                           OR TRIM(v.kdsupplier) = TRIM(par.kdsupplier))
                ),

                /* ---------- 3. SISA & STATUS (SAMA DENGAN DAFTAR HUTANG) ---------- */
                hitung AS (
                    SELECT
                        i.*,
                        COALESCE(b.nilai_bayar, i.nilai_bayar_alokasi, 0)  AS nilai_bayar,
                        GREATEST(i.nilai_nota
                                 - COALESCE(b.nilai_bayar, i.nilai_bayar_alokasi, 0),
                                 0)                                        AS sisa,
                        GREATEST(par.tgl_akhir
                                 - COALESCE(i.tgl_jt, i.tgl_nota), 0)   AS umur,
                        bl.tgl                             AS tgl_bayar,
                        COALESCE(bl.bukti, '')             AS bukti_bayar,
                        CASE
                            WHEN i.nilai_nota
                                 - COALESCE(b.nilai_bayar, i.nilai_bayar_alokasi, 0) <= 0.005
                                THEN 'LUNAS'
                            WHEN COALESCE(b.nilai_bayar, i.nilai_bayar_alokasi, 0) > 0
                                THEN 'SEBAGIAN'
                            ELSE 'BELUM'
                        END                                AS status_nota
                    FROM invoice_ap i
                    CROSS JOIN parameter par
                    LEFT JOIN bayar_usage b
                        ON b.nobukti = i.nobukti
                    LEFT JOIN bukti_last bl
                        ON bl.nobukti = i.nobukti
                )

                SELECT
                    TRIM(h.nobukti)     AS nobukti,
                    h.tgl_nota          AS tgl_nota,
                    TRIM(h.nofaktur)    AS nofaktur,
                    TRIM(h.kdparty)     AS kdparty,
                    TRIM(h.nmparty)     AS nmparty,
                    TRIM(h.idcoa)       AS kdprk,
                    COALESCE(TRIM(c.nmcoa), '') AS nmprk,
                    TRIM(h.currcode)    AS currcode,
                    h.kurs              AS kurs,
                    h.nilai_nota        AS nilai_nota,
                    h.nilai_bayar       AS nilai_bayar,
                    h.sisa              AS sisa,
                    h.tgl_jt            AS tgl_jt,
                    h.umur              AS umur,
                    h.status_nota       AS status_nota,
                    h.tgl_bayar         AS tgl_bayar,
                    TRIM(h.bukti_bayar) AS bukti_bayar,
                    TRIM(h.cabang)      AS cabang,
                    COALESCE(TRIM(bj.nmbranch), '') AS namajob,
                    par.tgl_akhir       AS tgl_akhir
                FROM hitung h
                LEFT JOIN sc_mst.coa c
                    ON TRIM(c.idcoa) = TRIM(h.idcoa)
                LEFT JOIN sc_mst.branchjob bj
                    ON TRIM(bj.idbranch) = TRIM(h.cabang)
                CROSS JOIN parameter par
                WHERE (par.status_nota = 'SEMUA'
                       OR h.status_nota = par.status_nota)
                  AND (par.cabang IS NULL OR TRIM(par.cabang) = ''
                       OR TRIM(h.cabang) = TRIM(par.cabang))
                  AND (par.kdprk IS NULL OR TRIM(par.kdprk) = ''
                       OR TRIM(h.idcoa) = TRIM(par.kdprk))
                ORDER BY h.tgl_nota DESC, h.nobukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* =========================================================
       LEDGER (INQUIRY) HISTORY NOTA HUTANG
       ---------------------------------------------------------
       Satu baris NOTA (kredit = nilai nota Daftar Hutang) diikuti
       baris-baris pelunasan (debet) dari bukti keluar bank, lengkap
       dengan jurnal pembayaran (BANKOT) dan saldo berjalan
       (saldo = kredit - debet).
       Basis nota memakai buildQueryHistoryNotaHutang() (sumber Daftar
       Hutang) agar ringkasan/rekap sama dengan menu I.L.A.3.
       Hasil diurutkan dikelompokkan per supplier dan ditutup baris
       TOTAL per supplier (is_total = 1) serta GRAND TOTAL (is_total = 2).
       ========================================================= */
    private function buildLedgerHistoryNotaHutang()
    {
        $base = $this->buildQueryHistoryNotaHutang();

        $sql = "WITH nota AS (
                    " . $base . "
                ),

                /* ---------- 1. PELUNASAN VIA BUKTI KELUAR BANK ---------- */
                bayar_usage AS (
                    SELECT
                        n.kdprk             AS kdprk,
                        n.nobukti           AS nobukti,
                        TRIM(u.docno)       AS bukti,
                        COALESCE(
                            CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                      ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                 THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                            END,
                            u.inputdate::date,
                            CURRENT_DATE
                        )                   AS tgl,
                        CASE WHEN UPPER(TRIM(COALESCE(u.dk, ''))) = 'K'
                             THEN -COALESCE(u.nilai, 0)
                             ELSE COALESCE(u.nilai, 0) END AS nilai,
                        COALESCE(TRIM(kb.prkkas), '')   AS kdprk_bayar,
                        COALESCE(TRIM(kb.nmprkkas), '') AS nmprk_bayar,
                        CASE WHEN COALESCE(TRIM(kb.docno), '') <> ''
                             THEN 1 ELSE 0 END          AS is_bank
                    FROM sc_trx.jurnal_hd_penggunaan u
                    INNER JOIN nota n
                        ON n.nobukti = TRIM(u.nobukti)
                    LEFT JOIN sc_trx.pengeluarankb kb
                        ON TRIM(kb.docno) = TRIM(u.docno)
                    WHERE COALESCE(TRIM(u.nobukti), '') <> ''
                      AND UPPER(TRIM(COALESCE(u.status, 'P')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                ),

                bayar AS (
                    SELECT kdprk,
                           nobukti,
                           bukti,
                           MAX(kdprk_bayar) AS kdprk_bayar,
                           MAX(nmprk_bayar) AS nmprk_bayar,
                           MAX(is_bank)     AS is_bank,
                           MIN(tgl)         AS tgl,
                           SUM(nilai)       AS nilai
                    FROM bayar_usage
                    GROUP BY kdprk, nobukti, bukti
                ),

                ledger AS (
                    /* HUTANG (AP): nota menambah KREDIT, pelunasan di DEBET */
                    SELECT n.nobukti,
                           n.kdprk,
                           'NOTA'::text    AS jenis_baris,
                           1               AS urut,
                           n.tgl_nota      AS tgl,
                           0::numeric      AS debet,
                           n.nilai_nota    AS kredit,
                           ''::text        AS bukti,
                           ''::text        AS kdprk_bayar,
                           ''::text        AS nmprk_bayar,
                           0               AS is_bank
                    FROM nota n
                    UNION ALL
                    SELECT b.nobukti,
                           b.kdprk,
                           'BAYAR'::text,
                           2,
                           b.tgl,
                           b.nilai,
                           0::numeric,
                           COALESCE(b.bukti, ''),
                           COALESCE(b.kdprk_bayar, ''),
                           COALESCE(b.nmprk_bayar, ''),
                           COALESCE(b.is_bank, 0)
                    FROM bayar b
                ),

                /* ---------- 4. RINCIAN LEDGER: NOTA (KREDIT) + PELUNASAN (DEBET) ---------- */
                rincian AS (
                    SELECT
                        TRIM(l.nobukti)                        AS nobukti,
                        l.jenis_baris                          AS jenis_baris,
                        l.tgl                                  AS tgl,
                        n.tgl_nota                             AS tgl_nota,
                        TRIM(n.kdparty)                        AS kdparty,
                        TRIM(n.nmparty)                        AS nmparty,
                        CASE WHEN l.jenis_baris = 'BAYAR'
                             THEN COALESCE(TRIM(l.kdprk_bayar), '')
                             ELSE TRIM(n.kdprk) END            AS kdprk,
                        CASE WHEN l.jenis_baris = 'BAYAR'
                             THEN COALESCE(TRIM(l.nmprk_bayar), '')
                             ELSE COALESCE(TRIM(n.nmprk), '') END AS nmprk,
                        TRIM(n.currcode)                       AS currcode,
                        n.kurs                                 AS kurs,
                        CASE WHEN l.jenis_baris = 'BAYAR'
                             THEN COALESCE(TRIM(l.bukti), '') ELSE '' END AS bukti_pelunasan,
                        CASE WHEN l.jenis_baris = 'BAYAR' AND l.is_bank = 1
                             THEN COALESCE(TRIM(l.bukti), '') ELSE '' END AS no_bukti_bank,
                        l.debet                                AS debet,
                        l.kredit                               AS kredit,
                        SUM(l.kredit - l.debet) OVER (
                            PARTITION BY l.nobukti, l.kdprk
                            ORDER BY l.urut, l.tgl, l.bukti
                            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
                        )                                      AS saldo,
                        n.tgl_jt                               AS tgl_jt,
                        n.umur                                 AS umur,
                        n.status_nota                          AS status_nota,
                        TRIM(n.cabang)                         AS cabang,
                        COALESCE(TRIM(n.namajob), '')          AS namajob,
                        0                                      AS is_total
                    FROM ledger l
                    INNER JOIN nota n
                        ON n.nobukti = l.nobukti
                       AND n.kdprk   = l.kdprk
                ),

                /* ---------- 5. PENGELOMPOKAN PER SUPPLIER (TOTAL per supplier) ---------- */
                kelompok AS (
                    SELECT
                        ''::text                            AS nobukti,
                        'SUBTOTAL'::text                    AS jenis_baris,
                        NULL::date                          AS tgl,
                        NULL::date                          AS tgl_nota,
                        r.kdparty                           AS kdparty,
                        MAX(r.nmparty)                      AS nmparty,
                        ''::text                            AS kdprk,
                        ''::text                            AS nmprk,
                        ''::text                            AS currcode,
                        0::numeric                          AS kurs,
                        ''::text                            AS bukti_pelunasan,
                        ''::text                            AS no_bukti_bank,
                        SUM(r.debet)                        AS debet,
                        SUM(r.kredit)                       AS kredit,
                        SUM(r.kredit) - SUM(r.debet)        AS saldo,
                        NULL::date                          AS tgl_jt,
                        0                                   AS umur,
                        ''::text                            AS status_nota,
                        ''::text                            AS cabang,
                        ''::text                            AS namajob,
                        1                                   AS is_total
                    FROM rincian r
                    GROUP BY r.kdparty
                )

                SELECT
                    x.nobukti                              AS nobukti,
                    x.jenis_baris                          AS jenis_baris,
                    x.tgl                                  AS tgl,
                    x.tgl_nota                             AS tgl_nota,
                    x.kdparty                              AS kdparty,
                    x.nmparty                              AS nmparty,
                    x.kdprk                                AS kdprk,
                    x.nmprk                                AS nmprk,
                    x.currcode                             AS currcode,
                    x.kurs                                 AS kurs,
                    x.bukti_pelunasan                      AS bukti_pelunasan,
                    x.no_bukti_bank                        AS no_bukti_bank,
                    x.debet                                AS debet,
                    x.kredit                               AS kredit,
                    x.saldo                                AS saldo,
                    x.tgl_jt                               AS tgl_jt,
                    x.umur                                 AS umur,
                    x.status_nota                          AS status_nota,
                    x.cabang                               AS cabang,
                    x.namajob                              AS namajob,
                    x.is_total                             AS is_total
                FROM (
                    SELECT * FROM rincian
                    UNION ALL
                    SELECT * FROM kelompok
                ) x
                ORDER BY
                    CASE WHEN x.is_total = 2 THEN 1 ELSE 0 END,
                    x.kdparty,
                    x.is_total,
                    /* HUTANG (NOTA) selalu di atas, PEMBAYARAN (BAYAR) di bawahnya:
                       nota pasti terbit lebih dulu, pelunasan menyusul. */
                    CASE WHEN x.jenis_baris = 'NOTA' THEN 0 ELSE 1 END,
                    x.tgl_nota ASC NULLS LAST,
                    x.nobukti,
                    x.kdprk,
                    x.tgl,
                    x.bukti_pelunasan";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* =========================================================
       LEDGER (INQUIRY) HISTORY NOTA PIUTANG
       ---------------------------------------------------------
       Baris NOTA (debet = nilai invoice) + baris penerimaan
       (kredit) per bukti terima, dengan saldo berjalan.
       ========================================================= */
    private function buildLedgerHistoryNotaPiutang()
    {
        $base = $this->buildQueryHistoryNotaPiutang();

        $sql = "WITH nota AS (
                    " . $base . "
                ),

                par AS (
                    SELECT DISTINCT tgl_akhir FROM nota
                ),

                bayar AS (
                    SELECT
                        TRIM(d.nobukti)     AS nobukti,
                        TRIM(d.docno)       AS bukti,
                        COALESCE(
                            CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                      ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                 THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                            END,
                            kb.inputdate::date,
                            CURRENT_DATE
                        )                   AS tgl,
                        SUM(COALESCE(d.nilai, 0)) AS nilai,
                        COALESCE(TRIM(kb.prkkas), '')   AS kdprk_bayar,
                        COALESCE(TRIM(kb.nmprkkas), '') AS nmprk_bayar,
                        0                   AS is_bank
                    FROM sc_trx.penerimaankb_dtl d
                    INNER JOIN sc_trx.penerimaankb kb
                        ON TRIM(kb.docno) = TRIM(d.docno)
                    INNER JOIN nota n
                        ON n.nobukti = TRIM(d.nobukti)
                    CROSS JOIN par
                    WHERE UPPER(TRIM(COALESCE(d.dk, ''))) IN ('KREDIT', 'K')
                      AND UPPER(TRIM(COALESCE(d.status, ''))) IN ('F', 'P')
                      AND UPPER(TRIM(COALESCE(kb.status, '')))
                          NOT IN ('C', 'CANCEL', 'CANCELLED')
                      AND COALESCE(TRIM(d.nobukti), '') <> ''
                      AND COALESCE(
                            CASE WHEN TRIM(COALESCE(kb.docdate, ''))
                                      ~ '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                                 THEN TO_DATE(TRIM(kb.docdate), 'DD-MM-YYYY')
                            END,
                            kb.inputdate::date,
                            CURRENT_DATE
                          ) <= par.tgl_akhir
                    GROUP BY TRIM(d.nobukti), TRIM(d.docno), kb.docdate,
                             kb.inputdate, kb.docno, kb.prkkas, kb.nmprkkas
                ),

                ledger AS (
                    SELECT n.nobukti,
                           n.kdprk,
                           'NOTA'::text    AS jenis_baris,
                           1               AS urut,
                           n.tgl_nota      AS tgl,
                           n.nilai_nota    AS debet,
                           0::numeric      AS kredit,
                           ''::text        AS bukti,
                           ''::text        AS kdprk_bayar,
                           ''::text        AS nmprk_bayar,
                           0               AS is_bank
                    FROM nota n
                    UNION ALL
                    SELECT n.nobukti,
                           n.kdprk,
                           'BAYAR'::text,
                           2,
                           b.tgl,
                           0::numeric,
                           b.nilai,
                           COALESCE(b.bukti, ''),
                           COALESCE(b.kdprk_bayar, ''),
                           COALESCE(b.nmprk_bayar, ''),
                           COALESCE(b.is_bank, 0)
                    FROM bayar b
                    INNER JOIN nota n
                        ON n.nobukti = b.nobukti
                )

                SELECT
                    TRIM(l.nobukti)                        AS nobukti,
                    l.jenis_baris                          AS jenis_baris,
                    l.tgl                                  AS tgl,
                    n.tgl_nota                             AS tgl_nota,
                    TRIM(n.kdparty)                        AS kdparty,
                    TRIM(n.nmparty)                        AS nmparty,
                    CASE WHEN l.jenis_baris = 'BAYAR'
                         THEN COALESCE(TRIM(l.kdprk_bayar), '')
                         ELSE TRIM(n.kdprk) END            AS kdprk,
                    CASE WHEN l.jenis_baris = 'BAYAR'
                         THEN COALESCE(TRIM(l.nmprk_bayar), '')
                         ELSE COALESCE(TRIM(n.nmprk), '') END AS nmprk,
                    TRIM(n.currcode)                       AS currcode,
                    n.kurs                                 AS kurs,
                    CASE WHEN l.jenis_baris = 'BAYAR'
                         THEN COALESCE(TRIM(l.bukti), '') ELSE '' END AS bukti_pelunasan,
                    CASE WHEN l.jenis_baris = 'BAYAR' AND l.is_bank = 1
                         THEN COALESCE(TRIM(l.bukti), '') ELSE '' END AS no_bukti_bank,
                    l.debet                                AS debet,
                    l.kredit                               AS kredit,
                    SUM(l.debet - l.kredit) OVER (
                        PARTITION BY l.nobukti, l.kdprk
                        ORDER BY l.urut, l.tgl, l.bukti
                        ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
                    )                                      AS saldo,
                    n.tgl_jt                               AS tgl_jt,
                    n.umur                                 AS umur,
                    n.status_nota                          AS status_nota,
                    TRIM(n.cabang)                         AS cabang,
                    COALESCE(TRIM(n.namajob), '')          AS namajob
                FROM ledger l
                INNER JOIN nota n
                    ON n.nobukti = l.nobukti
                   AND n.kdprk   = l.kdprk
                ORDER BY n.tgl_nota DESC, l.nobukti, l.kdprk, l.urut, l.tgl, l.bukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    private function buildRingkasanHistoryNota($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                                                    AS jml_nota,
                    SUM(CASE WHEN x.status_nota = 'LUNAS' THEN 1 ELSE 0 END)    AS jml_lunas,
                    SUM(CASE WHEN x.status_nota = 'SEBAGIAN' THEN 1 ELSE 0 END) AS jml_sebagian,
                    SUM(CASE WHEN x.status_nota = 'BELUM' THEN 1 ELSE 0 END)    AS jml_belum,
                    SUM(x.nilai_nota)                                           AS total_nilai,
                    SUM(x.nilai_bayar)                                          AS total_bayar,
                    SUM(x.sisa)                                                 AS total_sisa
                FROM (" . $sqlDetail . ") x";
    }

    private function buildQueryHistoryNotaRekap($sqlDetail)
    {
        return "SELECT
                    TRIM(x.kdparty)                                        AS kdparty,
                    COALESCE(NULLIF(TRIM(x.nmparty), ''), '')              AS nmparty,
                    COUNT(*)                                               AS jml_nota,
                    SUM(x.nilai_nota)                                      AS nilai_nota,
                    SUM(x.nilai_bayar)                                     AS nilai_bayar,
                    SUM(x.sisa)                                            AS sisa,
                    SUM(CASE WHEN x.status_nota = 'LUNAS' THEN 1 ELSE 0 END) AS jml_lunas,
                    SUM(CASE WHEN x.status_nota = 'SEBAGIAN' THEN 1 ELSE 0 END) AS jml_sebagian,
                    SUM(CASE WHEN x.status_nota = 'BELUM' THEN 1 ELSE 0 END) AS jml_belum
                FROM (" . $sqlDetail . ") x
                GROUP BY x.kdparty, x.nmparty
                ORDER BY SUM(x.nilai_nota) DESC";
    }

    private function normalisasiRingkasanHistoryNota($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_nota'     => $i('jml_nota'),
            'jml_lunas'    => $i('jml_lunas'),
            'jml_sebagian' => $i('jml_sebagian'),
            'jml_belum'    => $i('jml_belum'),
            'total_nilai'  => $f('total_nilai'),
            'total_bayar'  => $f('total_bayar'),
            'total_sisa'   => $f('total_sisa'),
        ];
    }

    private function previewHistoryNota($jenis)
    {
        $isPiutang = ($jenis === 'historynotapiutang');

        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $kdsupplier = trim((string) $this->request->getPost('kdsupplier'));
        $status     = strtoupper(trim((string) $this->request->getPost('status_nota')));
        if (!in_array($status, ['SEMUA', 'LUNAS', 'SEBAGIAN', 'BELUM'], true)) {
            $status = 'SEMUA';
        }

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        /* ---------- Periode nota (default: awal tahun s/d hari ini) ---------- */
        $tglAwal  = date('Y-01-01');
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $party = $isPiutang ? ($kdcustomer ?: null) : ($kdsupplier ?: null);
        $bind  = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $party, $status];

        /* Nota-level (KPI & rekap) tetap memakai query nota */
        $sqlBase = $isPiutang
            ? $this->buildQueryHistoryNotaPiutang()
            : $this->buildQueryHistoryNotaHutang();

        /* Detail preview berupa ledger: baris nota + pelunasan
           (AR: nota debet/pelunasan kredit; AP: nota kredit/pelunasan debet) */
        $sqlDetail = $isPiutang
            ? $this->buildLedgerHistoryNotaPiutang()
            : $this->buildLedgerHistoryNotaHutang();

        // Filter header (Excel-style) dari tabel preview
        $cfBind = $bind;
        $cfResp = $this->applyHeaderColFilters($sqlDetail, $cfBind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanHistoryNota($sqlBase), $bind)->getRowArray();

        $hitung = $this->db->query(
            "SELECT COUNT(*) AS jml_baris FROM (" . $sqlDetail . ") z",
            $cfBind
        )->getRowArray();

        $total     = (int) ($hitung['jml_baris'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sqlDetail . " LIMIT {$perpage} OFFSET {$offset}", $cfBind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanHistoryNota($rekap),
            'filter'     => [
                'tgl_awal'   => $tglAwal,
                'tgl_akhir'  => $tglAkhir,
                'cabang'     => $cabang,
                'kdprk'      => $kdprk,
                'kdcustomer' => $kdcustomer,
                'kdsupplier' => $kdsupplier,
                'status'     => $status,
            ],
        ]);
    }

    public function previewLaporanHistoryNotaPiutang()
    {
        return $this->previewHistoryNota('historynotapiutang');
    }

    public function previewLaporanHistoryNotaHutang()
    {
        return $this->previewHistoryNota('historynotahutang');
    }

    private function downloadHistoryNota($jenis)
    {
        $isPiutang = ($jenis === 'historynotapiutang');

        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $kdsupplier = trim((string) $this->request->getPost('kdsupplier'));
        $status     = strtoupper(trim((string) $this->request->getPost('status_nota')));
        if (!in_array($status, ['SEMUA', 'LUNAS', 'SEBAGIAN', 'BELUM'], true)) {
            $status = 'SEMUA';
        }

        $tglAwal  = date('Y-01-01');
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $party = $isPiutang ? ($kdcustomer ?: null) : ($kdsupplier ?: null);
        $bind  = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $party, $status];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $isPiutang ? $this->buildQueryHistoryNotaPiutang() : $this->buildQueryHistoryNotaHutang();
        $kpi = $this->normalisasiRingkasanHistoryNota(
            $this->db->query($this->buildRingkasanHistoryNota($sql), $bind)->getRowArray()
        );

        /* Detail Excel berupa ledger: baris nota + pelunasan
           (AR: nota debet/pelunasan kredit; AP: nota kredit/pelunasan debet) */
        $sqlDetail = $isPiutang
            ? $this->buildLedgerHistoryNotaPiutang()
            : $this->buildLedgerHistoryNotaHutang();

        // Filter header (Excel-style) — samakan dengan preview
        $cfResp = $this->applyHeaderColFilters($sqlDetail, $bind);
        if ($cfResp !== null) return $cfResp;

        $lblParty  = $isPiutang ? 'Customer' : 'Supplier';
        $lblPaid   = $isPiutang ? 'Sudah Diterima' : 'Sudah Dibayar';
        $lblBukti  = $isPiutang ? 'No. Bukti Bank' : 'No. Bukti Keluar Bank';
        $judul     = $isPiutang
            ? 'HISTORY NOTA PIUTANG (AR INVOICE & RECEIPT HISTORY)'
            : 'HISTORY NOTA HUTANG (AP INVOICE & PAYMENT HISTORY)';

        /* Hutang (AP): nota = kredit, pelunasan = debet (kebalikan piutang) */
        $kpiDebet     = $isPiutang ? $kpi['total_nilai'] : $kpi['total_bayar'];
        $kpiKredit    = $isPiutang ? $kpi['total_bayar'] : $kpi['total_nilai'];
        $lblDebetKpi  = $isPiutang ? 'Debet (Nilai Nota)' : 'Pembayaran';
        $lblKreditKpi = $isPiutang ? 'Kredit (' . $lblPaid . ')' : 'Penambahan (Nilai Nota)';

        /* Hutang: Kode & Nama Supplier diletakkan di kolom kiri (grouping per supplier) */
        $partyLeft = !$isPiutang;

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($isPiutang ? 'History Nota Piutang' : 'History Nota Hutang');

        $periodeInfo = date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . date('d/m/Y', strtotime($tglAkhir));
        $infoFilter = 'Periode : ' . $periodeInfo
                    . '   |   Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   ' . $lblParty . ' : ' . ($party ?: 'SEMUA')
                    . '   |   Status : ' . $status;

        $sheet->setCellValue('A1', $judul);
        $sheet->mergeCells('A1:R1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->setCellValue('A2', $infoFilter);
        $sheet->mergeCells('A2:R2');
        $sheet->setCellValue('A3', 'Jumlah Nota : ' . $kpi['jml_nota']
            . '   |   ' . $lblKreditKpi . ' : ' . number_format($kpiKredit, 2, ',', '.')
            . '   |   ' . $lblDebetKpi . ' : ' . number_format($kpiDebet, 2, ',', '.')
            . '   |   Saldo (Sisa) : ' . number_format($kpi['total_sisa'], 2, ',', '.')
            . '   |   Lunas : ' . $kpi['jml_lunas']
            . '   |   Sebagian : ' . $kpi['jml_sebagian']
            . '   |   Belum : ' . $kpi['jml_belum']);
        $sheet->mergeCells('A3:R3');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $headers = $partyLeft
            ? [
                'No', 'Kode ' . $lblParty, 'Nama ' . $lblParty,
                'Tanggal', 'No. Nota / No. Bukti', $lblBukti,
                'Kode Prk', 'Nama Prk', 'Mata Uang', 'Kurs',
                'Penambahan', 'Pembayaran', 'Saldo',
                'Tgl JT', 'Aging', 'Status', 'Cabang', 'Nama Job'
            ]
            : [
                'No', 'Tanggal', 'No. Nota / No. Bukti', $lblBukti,
                'Kode ' . $lblParty, 'Nama ' . $lblParty,
                'Kode Prk', 'Nama Prk', 'Mata Uang', 'Kurs',
                'Debet', 'Kredit', 'Saldo',
                'Tgl JT', 'Umur (Hari)', 'Status', 'Cabang', 'Nama Job'
            ];
        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle('A5:R5')->getFont()->setBold(true);
        $sheet->getStyle('A5:R5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A5:R5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sqlDetail, $bind);
        if ($query === false) {
            log_message('error', 'History Nota ledger query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 6;
        $no = 0;
        $tot = ['debet' => 0, 'kredit' => 0];
        $adaGrandTotal = false;

        while ($r = $query->getUnbufferedRow('array')) {
            $isTotal = (int) ($r['is_total'] ?? 0);
            if ($isTotal > 0) {
                /* Baris TOTAL per supplier (1) & GRAND TOTAL (2) dari UNION */
                $lblTotal = ($isTotal === 2) ? 'GRAND TOTAL' : 'TOTAL';
                $kdTotal = ($isTotal === 2) ? '' : (string) ($r['kdparty'] ?? '');
                $nmTotal = ($isTotal === 2) ? '' : (string) ($r['nmparty'] ?? '');

                $dataTotal = $partyLeft
                    ? ['', $kdTotal, $nmTotal, '', $lblTotal, '', '', '', '', '',
                       (float) ($r['kredit'] ?? 0),
                       (float) ($r['debet'] ?? 0),
                       (float) ($r['saldo'] ?? 0),
                       '', '', '', '', '']
                    : ['', '', $lblTotal, '', $kdTotal, $nmTotal, '', '', '', '',
                       (float) ($r['debet'] ?? 0),
                       (float) ($r['kredit'] ?? 0),
                       (float) ($r['saldo'] ?? 0),
                       '', '', '', '', ''];

                $sheet->fromArray($dataTotal, null, 'A' . $rowNum, true);
                $sheet->getStyle("A{$rowNum}:R{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:R{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFF2CC');
                if ($isTotal === 2) {
                    $adaGrandTotal = true;
                }
                $rowNum++;
                continue;
            }

            $no++;

            $isNota = (strtoupper(trim((string) ($r['jenis_baris'] ?? ''))) === 'NOTA');

            $tglRow = !empty($r['tgl']) ? date('d/m/Y', strtotime($r['tgl'])) : '';
            $tglJt  = !empty($r['tgl_jt']) ? date('d/m/Y', strtotime($r['tgl_jt'])) : '';

            $debet  = (float) ($r['debet'] ?? 0);
            $kredit = (float) ($r['kredit'] ?? 0);
            $saldo  = (float) ($r['saldo'] ?? 0);

            $dataNoBukti = [
                $isNota ? ($r['nobukti'] ?? '') : ($r['bukti_pelunasan'] ?? ''),
                $isNota ? '' : ($r['no_bukti_bank'] ?? ''),
            ];
            $dataParty   = [$r['kdparty'], $r['nmparty']];
            $dataPrk     = [$r['kdprk'], $r['nmprk']];
            $dataCur     = [
                $isNota ? $r['currcode'] : '',
                $isNota ? (float) ($r['kurs'] ?? 0) : '',
            ];
            /* AP: kolom Penambahan (kredit) lebih dulu, lalu Pembayaran (debet) */
            $dataMutasi  = $partyLeft
                ? [$kredit, $debet, $saldo]
                : [$debet, $kredit, $saldo];

            $dataTail    = [
                $isNota ? $tglJt : '',
                $isNota ? (int) ($r['umur'] ?? 0) : '',
                $isNota ? ($r['status_nota'] ?? '') : '',
                $isNota ? ($r['cabang'] ?? '') : '',
                $isNota ? ($r['namajob'] ?? '') : '',
            ];

            /* Hutang: supplier di kiri (grouping per supplier) */
            $dataRow = $partyLeft
                ? array_merge([$no], $dataParty, [$tglRow], $dataNoBukti,
                              $dataPrk, $dataCur, $dataMutasi, $dataTail)
                : array_merge([$no], [$tglRow], $dataNoBukti, $dataParty,
                              $dataPrk, $dataCur, $dataMutasi, $dataTail);

            $sheet->fromArray($dataRow, null, 'A' . $rowNum, true);

            $tot['debet']  += $debet;
            $tot['kredit'] += $kredit;

            if ($isNota) {
                $sheet->getStyle("A{$rowNum}:R{$rowNum}")->getFont()->setBold(true);

                $statusRow = strtoupper(trim((string) ($r['status_nota'] ?? '')));
                $argb = 'FFF8FAFC';
                if ($statusRow === 'LUNAS') {
                    $argb = 'FFF0FDF4';
                } elseif ($statusRow === 'BELUM') {
                    $argb = 'FFFEF2F2';
                }

                $sheet->getStyle("A{$rowNum}:R{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB($argb);
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A6', 'Tidak ada nota untuk filter yang dipilih.');
            $sheet->mergeCells('A6:R6');
            $rowNum = 7;
        } elseif (!$adaGrandTotal && $isPiutang) {
            /* Baris GRAND TOTAL khusus hutang sudah dihilangkan (laporan grouping
               per supplier cukup memakai baris TOTAL per supplier). */
            $dataTotalAkhir = $partyLeft
                ? ['', '', '', '', 'TOTAL', '', '', '', '', '',
                   $tot['debet'], $tot['kredit'], (float) $kpi['total_sisa'],
                   '', '', '', '', '']
                : ['', '', 'TOTAL', '', '', '', '', '', '', '',
                   $tot['debet'], $tot['kredit'], (float) $kpi['total_sisa'],
                   '', '', '', '', ''];

            $sheet->fromArray($dataTotalAkhir, null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:R{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:R{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $widths = $partyLeft
            ? [
                'A' => 6, 'B' => 12, 'C' => 34, 'D' => 12, 'E' => 22, 'F' => 26,
                'G' => 12, 'H' => 28, 'I' => 7, 'J' => 11, 'K' => 16, 'L' => 16,
                'M' => 16, 'N' => 12, 'O' => 9, 'P' => 12, 'Q' => 10, 'R' => 24,
            ]
            : [
                'A' => 6, 'B' => 12, 'C' => 24, 'D' => 22, 'E' => 14, 'F' => 32,
                'G' => 12, 'H' => 28, 'I' => 7, 'J' => 11, 'K' => 16, 'L' => 16,
                'M' => 16, 'N' => 12, 'O' => 9, 'P' => 12, 'Q' => 10, 'R' => 24,
            ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $firstData = 6;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['J', 'K', 'L', 'M'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->freezePane('A6');

        /* ================= SHEET 2 : REKAP PER PARTY ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap ' . $lblParty);

        $sheet2->setCellValue('A1', 'REKAP HISTORY NOTA ' . strtoupper($isPiutang ? 'PIUTANG' : 'HUTANG')
            . ' PER ' . strtoupper($lblParty));
        $sheet2->mergeCells('A1:J1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', $infoFilter);
        $sheet2->mergeCells('A2:J2');

        $headers2 = ['No', 'Kode ' . $lblParty, 'Nama ' . $lblParty, 'Jumlah Nota',
            'Nilai Nota', $lblPaid, 'Sisa', 'Lunas', 'Sebagian', 'Belum'];
        $sheet2->fromArray($headers2, null, 'A4');
        $sheet2->getStyle('A4:J4')->getFont()->setBold(true);
        $sheet2->getStyle('A4:J4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A4:J4')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryHistoryNotaRekap($sql), $bind);
        if ($query2 === false) {
            log_message('error', 'History Nota rekap query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 5;
        $no2 = 0;
        $tot2 = ['nota' => 0, 'nilai' => 0, 'bayar' => 0, 'sisa' => 0,
            'lunas' => 0, 'sebagian' => 0, 'belum' => 0];

        while ($s = $query2->getUnbufferedRow('array')) {
            $no2++;
            $nilai = (float) ($s['nilai_nota'] ?? 0);
            $bayar = (float) ($s['nilai_bayar'] ?? 0);
            $sisa  = (float) ($s['sisa'] ?? 0);

            $sheet2->fromArray([
                $no2,
                $s['kdparty'],
                $s['nmparty'],
                (int) ($s['jml_nota'] ?? 0),
                $nilai,
                $bayar,
                $sisa,
                (int) ($s['jml_lunas'] ?? 0),
                (int) ($s['jml_sebagian'] ?? 0),
                (int) ($s['jml_belum'] ?? 0),
            ], null, 'A' . $row2, true);

            $tot2['nota']     += (int) ($s['jml_nota'] ?? 0);
            $tot2['nilai']    += $nilai;
            $tot2['bayar']    += $bayar;
            $tot2['sisa']     += $sisa;
            $tot2['lunas']    += (int) ($s['jml_lunas'] ?? 0);
            $tot2['sebagian'] += (int) ($s['jml_sebagian'] ?? 0);
            $tot2['belum']    += (int) ($s['jml_belum'] ?? 0);

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A5', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A5:J5');
            $row2 = 6;
        } else {
            $sheet2->fromArray([
                '', 'TOTAL', '', $tot2['nota'], $tot2['nilai'], $tot2['bayar'], $tot2['sisa'],
                $tot2['lunas'], $tot2['sebagian'], $tot2['belum'],
            ], null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:J{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:J{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('E5:G' . max(5, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');
        $widths2 = ['A' => 6, 'B' => 16, 'C' => 36, 'D' => 12, 'E' => 18,
            'F' => 18, 'G' => 18, 'H' => 10, 'I' => 10, 'J' => 10];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A5');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = ($isPiutang ? 'Laporan_HistoryNotaPiutang_' : 'Laporan_HistoryNotaHutang_')
            . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }

    public function downloadLaporanHistoryNotaPiutang()
    {
        $this->downloadHistoryNota('historynotapiutang');
    }

    public function downloadLaporanHistoryNotaHutang()
    {
        $this->downloadHistoryNota('historynotahutang');
    }
    /* =========================================================
       UMUR PIUTANG GLOBAL (AR AGING GLOBAL / KONSOLIDASI IDR)
       Menu : I.H.F.5 -> report/trans/umurpiutangglobal
       ---------------------------------------------------------
       Konsolidasi seluruh cabang & mata uang ke IDR:
         Sisa per nota (invoice final SALESX POSTED - penerimaan
         penerimaankb_dtl) + saldo awal OPENAR.
         Bucket aging berdasarkan jatuh tempo, dikelompokkan per
         customer (global), bukan per invoice/cabang.
    ========================================================= */
    public function umurpiutangglobal()
    {
        $data = $this->commonData('I.H.F.5', 'I.H.F.5/01');
        $data['title']        = "Laporan Umur Piutang Global";
        $data['jenisLaporan'] = 'umurpiutangglobal';
        $data['pagejs']       = 'report/report.js';
        return $this->template->render('report/trans/v_umurpiutangglobal', $data);
    }

    /* Rekap global per customer (nilai IDR) */
    private function buildQueryUmurPiutangGlobal()
    {
        $sql = $this->cteUmurPiutang() . "

                , rekap AS (
                    SELECT
                        TRIM(u.kdcustomer)                          AS kdcustomer,
                        MAX(u.nmcustomer)                           AS nmcustomer,
                        MAX(TRIM(u.kdsalesman))                     AS kdsalesman,
                        COUNT(*) FILTER (WHERE u.sisa > 0.005)      AS jml_nota,
                        SUM(CASE WHEN u.sisa > 0.005 AND u.umur <= 0
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS belum_jt,
                        SUM(CASE WHEN u.sisa > 0.005 AND u.umur > 0
                                  AND u.umur <= u.interval_hari
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS jt_1,
                        SUM(CASE WHEN u.sisa > 0.005
                                  AND u.umur > u.interval_hari
                                  AND u.umur <= u.interval_hari * 2
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS jt_2,
                        SUM(CASE WHEN u.sisa > 0.005
                                  AND u.umur > u.interval_hari * 2
                                  AND u.umur <= u.interval_hari * 3
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS jt_3,
                        SUM(CASE WHEN u.sisa > 0.005
                                  AND u.umur > u.interval_hari * 3
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS jt_4,
                        SUM(CASE WHEN u.sisa > 0.005
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS total_sisa,
                        SUM(CASE WHEN u.sisa > 0.005 AND u.umur > 0
                                 THEN u.sisa * u.kurs ELSE 0 END)   AS terlambat,
                        MAX(u.umur)                                 AS umur_maks,
                        COUNT(DISTINCT u.idcoa)                     AS jml_coa,
                        COUNT(DISTINCT u.cabang)                    AS jml_cabang
                    FROM umur_doc u
                    WHERE u.sisa > 0.005
                    GROUP BY TRIM(u.kdcustomer)
                )

                SELECT
                    x.kdcustomer,
                    COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                             NULLIF(TRIM(x.nmcustomer), ''), '')    AS nmcustomer,
                    COALESCE(TRIM(cu.alamat_kantor), '')            AS alamatcustomer,
                    COALESCE(TRIM(kot.namakotakab), '')             AS kotacustomer,
                    COALESCE(TRIM(s.nmsalesman), '')                AS nmsalesman,
                    x.jml_nota,
                    x.belum_jt,
                    x.jt_1,
                    x.jt_2,
                    x.jt_3,
                    x.jt_4,
                    x.total_sisa,
                    x.terlambat,
                    x.umur_maks,
                    x.jml_coa,
                    x.jml_cabang,
                    CASE WHEN SUM(x.total_sisa) OVER () > 0
                         THEN ROUND(x.total_sisa * 100.0
                                    / SUM(x.total_sisa) OVER (), 2)
                         ELSE 0 END                                 AS pct_total
                FROM rekap x
                LEFT JOIN sc_mst.customer cu
                    ON TRIM(cu.kdcustomer) = TRIM(x.kdcustomer)
                LEFT JOIN sc_mst.kotakab kot
                    ON TRIM(kot.kodekotakab) = TRIM(cu.kota_kantor)
                LEFT JOIN sc_mst.salesman s
                    ON TRIM(s.kdsalesman) = TRIM(x.kdsalesman)
                ORDER BY x.total_sisa DESC, x.kdcustomer";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /* Detail nota global (audit trail per invoice, IDR) */
    private function buildQueryUmurPiutangGlobalDetail()
    {
        $sql = $this->cteUmurPiutang() . "

                SELECT
                    TRIM(u.kdcustomer)                              AS kdcustomer,
                    COALESCE(NULLIF(TRIM(cu.nmcustomer), ''),
                             NULLIF(TRIM(u.nmcustomer), ''), '')    AS nmcustomer,
                    TRIM(u.nobukti)                                 AS nobukti,
                    u.tgl_doc                                       AS tgl_doc,
                    u.tgl_jt                                        AS tgl_jt,
                    u.umur                                          AS umur,
                    TRIM(u.currcode)                                AS currcode,
                    u.kurs                                          AS kurs,
                    u.sisa                                          AS sisa_valas,
                    (u.sisa * u.kurs)                               AS sisa_idr,
                    CASE WHEN u.umur <= 0 THEN 'BELUM JT'
                         WHEN u.umur <= u.interval_hari THEN 'JT 1'
                         WHEN u.umur <= u.interval_hari * 2 THEN 'JT 2'
                         WHEN u.umur <= u.interval_hari * 3 THEN 'JT 3'
                         ELSE 'JT 4' END                            AS bucket,
                    TRIM(u.cabang)                                  AS cabang,
                    TRIM(u.idcoa)                                   AS kdprk
                FROM umur_doc u
                LEFT JOIN sc_mst.customer cu
                    ON TRIM(cu.kdcustomer) = TRIM(u.kdcustomer)
                WHERE u.sisa > 0.005
                ORDER BY u.kdcustomer, u.tgl_jt, u.nobukti";

        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    private function buildRingkasanUmurPiutangGlobal($sqlDetail)
    {
        return "SELECT
                    COUNT(*)                    AS jml_customer,
                    SUM(x.jml_nota)             AS jml_nota,
                    SUM(x.total_sisa)           AS total_sisa,
                    SUM(x.belum_jt)             AS total_belum_jt,
                    SUM(x.jt_1)                 AS total_jt_1,
                    SUM(x.jt_2)                 AS total_jt_2,
                    SUM(x.jt_3)                 AS total_jt_3,
                    SUM(x.jt_4)                 AS total_jt_4,
                    SUM(x.terlambat)            AS total_terlambat,
                    MAX(x.umur_maks)            AS umur_maks
                FROM (" . $sqlDetail . ") x";
    }

    private function normalisasiRingkasanUmurPiutangGlobal($rekap)
    {
        $rekap = is_array($rekap) ? $rekap : [];
        $f = static function ($key) use ($rekap) { return (float) ($rekap[$key] ?? 0); };
        $i = static function ($key) use ($rekap) { return (int) ($rekap[$key] ?? 0); };

        return [
            'jml_customer'     => $i('jml_customer'),
            'jml_nota'         => $i('jml_nota'),
            'total_sisa'       => $f('total_sisa'),
            'total_belum_jt'   => $f('total_belum_jt'),
            'total_jt_1'       => $f('total_jt_1'),
            'total_jt_2'       => $f('total_jt_2'),
            'total_jt_3'       => $f('total_jt_3'),
            'total_jt_4'       => $f('total_jt_4'),
            'total_terlambat'  => $f('total_terlambat'),
            'umur_maks'        => $i('umur_maks'),
        ];
    }

    public function previewLaporanUmurPiutangGlobal()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $interval   = (int) ($this->request->getPost('interval') ?: 30);
        if ($interval < 1) $interval = 30;
        if ($interval > 365) $interval = 365;

        $page    = max(1, (int) ($this->request->getPost('page') ?? 1));
        $perpage = (int) ($this->request->getPost('perpage') ?? 25);
        if ($perpage < 1 || $perpage > 200) $perpage = 25;

        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null, $interval];

        $sql   = $this->buildQueryUmurPiutangGlobal();

        // Filter header (Excel-style) dari tabel preview
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $rekap = $this->db->query($this->buildRingkasanUmurPiutangGlobal($sql), $bind)->getRowArray();

        $total     = (int) ($rekap['jml_customer'] ?? 0);
        $totalPage = $perpage > 0 ? (int) ceil($total / $perpage) : 0;

        $offset = ($page - 1) * $perpage;
        $rows   = $this->db->query($sql . " LIMIT {$perpage} OFFSET {$offset}", $bind)->getResultArray();

        return $this->response->setJSON([
            'status'     => 'ok',
            'data'       => $rows,
            'page'       => $page,
            'perpage'    => $perpage,
            'total'      => $total,
            'total_page' => $totalPage,
            'ringkasan'  => $this->normalisasiRingkasanUmurPiutangGlobal($rekap),
            'filter'     => [
                'tgl_awal'   => $tglAwal,
                'tgl_akhir'  => $tglAkhir,
                'cabang'     => $cabang,
                'kdprk'      => $kdprk,
                'kdcustomer' => $kdcustomer,
                'interval'   => $interval,
            ],
        ]);
    }

    public function downloadLaporanUmurPiutangGlobal()
    {
        $tglrange   = $this->request->getPost('tglrange');
        $cabang     = trim((string) $this->request->getPost('cabang'));
        $kdcustomer = trim((string) $this->request->getPost('kdcustomer'));
        $kdprk      = trim((string) $this->request->getPost('kdprk'));
        $interval   = (int) ($this->request->getPost('interval') ?: 30);
        if ($interval < 1) $interval = 30;
        if ($interval > 365) $interval = 365;

        $tglAwal  = null;
        $tglAkhir = date('Y-m-d');
        if (!empty($tglrange) && strpos($tglrange, ' - ') !== false) {
            [$a, $b] = array_map('trim', explode(' - ', $tglrange, 2));
            $ta = date('Y-m-d', strtotime(str_replace('/', '-', $a)));
            $tb = date('Y-m-d', strtotime(str_replace('/', '-', $b)));
            if ($ta) $tglAwal  = $ta;
            if ($tb) $tglAkhir = $tb;
        }

        $bind = [$tglAwal, $tglAkhir, $cabang ?: null, $kdprk ?: null, $kdcustomer ?: null, $interval];

        ini_set('memory_limit', '512M');
        set_time_limit(0);
        if (ob_get_length()) ob_end_clean();

        $sql = $this->buildQueryUmurPiutangGlobal();

        // Filter header (Excel-style) — samakan dengan preview
        $bindAwal = $bind;
        $cfResp = $this->applyHeaderColFilters($sql, $bind);
        if ($cfResp !== null) return $cfResp;

        $kpi = $this->normalisasiRingkasanUmurPiutangGlobal(
            $this->db->query($this->buildRingkasanUmurPiutangGlobal($sql), $bind)->getRowArray()
        );

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Umur Piutang Global');

        $periodeInfo = date('d/m/Y', strtotime($tglAkhir));
        $infoFilter = 'Cut-off : ' . $periodeInfo
                    . '   |   Cabang : ' . ($cabang !== '' ? $cabang : 'SEMUA (GLOBAL)')
                    . '   |   Perkiraan : ' . ($kdprk !== '' ? $kdprk : 'SEMUA')
                    . '   |   Customer : ' . ($kdcustomer !== '' ? $kdcustomer : 'SEMUA')
                    . '   |   Interval : ' . $interval . ' hari';

        $sheet->setCellValue('A1', 'LAPORAN UMUR PIUTANG GLOBAL (AR AGING GLOBAL - IDR)');
        $sheet->mergeCells('A1:P1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->setCellValue('A2', $infoFilter);
        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A3', 'Total Sisa (IDR) : ' . number_format($kpi['total_sisa'], 2, ',', '.')
            . '   |   Belum JT : ' . number_format($kpi['total_belum_jt'], 2, ',', '.')
            . '   |   JT 1 : ' . number_format($kpi['total_jt_1'], 2, ',', '.')
            . '   |   JT 2 : ' . number_format($kpi['total_jt_2'], 2, ',', '.')
            . '   |   JT 3 : ' . number_format($kpi['total_jt_3'], 2, ',', '.')
            . '   |   JT 4 : ' . number_format($kpi['total_jt_4'], 2, ',', '.')
            . '   |   Terlambat : ' . number_format($kpi['total_terlambat'], 2, ',', '.')
            . '   |   Customer : ' . $kpi['jml_customer']
            . '   |   Nota : ' . $kpi['jml_nota']);
        $sheet->mergeCells('A3:P3');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $headers = [
            'No', 'Kode Customer', 'Nama Customer', 'Alamat', 'Kota', 'Salesman',
            'Jumlah Nota', 'Belum JT', 'JT 1', 'JT 2', 'JT 3', 'JT 4',
            'Total Sisa (IDR)', 'Terlambat', 'Umur Maks (Hari)', '% Total'
        ];
        $sheet->fromArray($headers, null, 'A5');
        $sheet->getStyle('A5:P5')->getFont()->setBold(true);
        $sheet->getStyle('A5:P5')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet->getStyle('A5:P5')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query = $this->db->query($sql, $bind);
        if ($query === false) {
            log_message('error', 'Umur Piutang Global query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $rowNum = 6;
        $no = 0;
        $tot = ['belum' => 0, 'jt1' => 0, 'jt2' => 0, 'jt3' => 0, 'jt4' => 0, 'total' => 0, 'terlambat' => 0, 'nota' => 0];

        while ($r = $query->getUnbufferedRow('array')) {
            $no++;

            $nota     = (int) ($r['jml_nota'] ?? 0);
            $belum    = (float) ($r['belum_jt'] ?? 0);
            $jt1      = (float) ($r['jt_1'] ?? 0);
            $jt2      = (float) ($r['jt_2'] ?? 0);
            $jt3      = (float) ($r['jt_3'] ?? 0);
            $jt4      = (float) ($r['jt_4'] ?? 0);
            $total    = (float) ($r['total_sisa'] ?? 0);
            $terlambat = (float) ($r['terlambat'] ?? 0);

            $sheet->fromArray([
                $no,
                $r['kdcustomer'],
                $r['nmcustomer'],
                $r['alamatcustomer'],
                $r['kotacustomer'],
                $r['nmsalesman'],
                $nota,
                $belum,
                $jt1,
                $jt2,
                $jt3,
                $jt4,
                $total,
                $terlambat,
                (int) ($r['umur_maks'] ?? 0),
                ((float) ($r['pct_total'] ?? 0)) / 100,
            ], null, 'A' . $rowNum, true);

            $tot['nota']      += $nota;
            $tot['belum']     += $belum;
            $tot['jt1']       += $jt1;
            $tot['jt2']       += $jt2;
            $tot['jt3']       += $jt3;
            $tot['jt4']       += $jt4;
            $tot['total']     += $total;
            $tot['terlambat'] += $terlambat;

            if ($terlambat > 0) {
                $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFEF2F2');
            }

            $rowNum++;
        }

        if ($no === 0) {
            $sheet->setCellValue('A6', 'Tidak ada piutang outstanding untuk filter yang dipilih.');
            $sheet->mergeCells('A6:P6');
            $rowNum = 7;
        } else {
            $sheet->fromArray([
                '', '', 'TOTAL', '', '', '', $tot['nota'],
                $tot['belum'], $tot['jt1'], $tot['jt2'], $tot['jt3'], $tot['jt4'],
                $tot['total'], $tot['terlambat'], '', 1,
            ], null, 'A' . $rowNum, true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $rowNum++;
        }

        $widths = ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 36, 'E' => 18, 'F' => 22,
            'G' => 11, 'H' => 16, 'I' => 16, 'J' => 16, 'K' => 16, 'L' => 16,
            'M' => 18, 'N' => 16, 'O' => 12, 'P' => 10];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $firstData = 6;
        $lastData  = max($firstData, $rowNum - 1);
        foreach (['H','I','J','K','L','M','N'] as $col) {
            $sheet->getStyle("{$col}{$firstData}:{$col}{$lastData}")
                ->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $sheet->getStyle("P{$firstData}:P{$lastData}")
            ->getNumberFormat()->setFormatCode('0.00%');
        $sheet->freezePane('A6');

        /* ================= SHEET 2 : DETAIL NOTA (AUDIT TRAIL) ================= */
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Detail Nota');

        $sheet2->setCellValue('A1', 'DETAIL NOTA PIUTANG GLOBAL (SISA PER INVOICE - IDR)');
        $sheet2->mergeCells('A1:M1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet2->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet2->setCellValue('A2', $infoFilter);
        $sheet2->mergeCells('A2:M2');

        $headers2 = ['No', 'Kode Customer', 'Nama Customer', 'No. Nota', 'Tgl Nota',
            'Tgl JT', 'Umur (Hari)', 'Mata Uang', 'Kurs', 'Sisa Valas', 'Sisa (IDR)',
            'Bucket', 'Cabang'];
        $sheet2->fromArray($headers2, null, 'A4');
        $sheet2->getStyle('A4:M4')->getFont()->setBold(true);
        $sheet2->getStyle('A4:M4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFCCE5FF');
        $sheet2->getStyle('A4:M4')->getAlignment()
            ->setHorizontal('center')->setVertical('center')->setWrapText(true);

        $query2 = $this->db->query($this->buildQueryUmurPiutangGlobalDetail(), $bindAwal);
        if ($query2 === false) {
            log_message('error', 'Umur Piutang Global detail query failed: ' . print_r($this->db->error(), true));
            exit('Query gagal. Hubungi administrator.');
        }

        $row2 = 5;
        $no2 = 0;
        $totIdr = 0;

        while ($d = $query2->getUnbufferedRow('array')) {
            $no2++;
            $sisaIdr = (float) ($d['sisa_idr'] ?? 0);
            $totIdr += $sisaIdr;

            $sheet2->fromArray([
                $no2,
                $d['kdcustomer'],
                $d['nmcustomer'],
                $d['nobukti'],
                !empty($d['tgl_doc']) ? date('d/m/Y', strtotime($d['tgl_doc'])) : '',
                !empty($d['tgl_jt']) ? date('d/m/Y', strtotime($d['tgl_jt'])) : '',
                (int) ($d['umur'] ?? 0),
                $d['currcode'],
                (float) ($d['kurs'] ?? 0),
                (float) ($d['sisa_valas'] ?? 0),
                $sisaIdr,
                $d['bucket'],
                $d['cabang'],
            ], null, 'A' . $row2, true);

            if (strtoupper(trim((string) ($d['bucket'] ?? ''))) === 'BELUM JT') {
                $sheet2->getStyle("A{$row2}:M{$row2}")->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF0FDF4');
            }

            $row2++;
        }

        if ($no2 === 0) {
            $sheet2->setCellValue('A5', 'Tidak ada data untuk filter yang dipilih.');
            $sheet2->mergeCells('A5:M5');
            $row2 = 6;
        } else {
            $sheet2->fromArray(['', '', 'TOTAL', '', '', '', '', '', '', '', $totIdr, '', ''],
                null, 'A' . $row2, true);
            $sheet2->getStyle("A{$row2}:M{$row2}")->getFont()->setBold(true);
            $sheet2->getStyle("A{$row2}:M{$row2}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFFFF2CC');
            $row2++;
        }

        $sheet2->getStyle('I5:K' . max(5, $row2 - 1))
            ->getNumberFormat()->setFormatCode('#,##0.00');
        $widths2 = ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 20, 'E' => 12, 'F' => 12,
            'G' => 11, 'H' => 10, 'I' => 12, 'J' => 16, 'K' => 18, 'L' => 12, 'M' => 10];
        foreach ($widths2 as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }
        $sheet2->freezePane('A5');

        /* ================= OUTPUT FILE ================= */
        $spreadsheet->setActiveSheetIndex(0);

        $namaFile = 'Laporan_UmurPiutangGlobal_' . date('Ymd_His') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        exit;
    }
}