<?php

namespace App\Controllers\Tools;

use App\Controllers\BaseController;
use App\Models\Tools\M_MbarangUpload;

/**
 * Menu I.T.D.8 - UPLOAD M.BARANG.
 *
 * Alur:
 *   1. Upload file CSV (template: Kode;Nama;...;Satuan Tax, delimiter ";" atau ",")
 *      -> baris divalidasi -> hanya barang BARU dan barang yang NAMANYA BERUBAH
 *         yang disimpan ke staging sc_im.mbarang_import.
 *   2. Validasi Staging -> menghitung ulang status & kekurangan data seluruh
 *      baris staging (tanpa mengubah data).
 *   3. Simpan Final -> hanya dijalankan bila tidak ada baris tidak valid:
 *      INSERT barang baru, UPDATE nama barang yang berubah, dan INSERT unit
 *      default ke sc_mst.mbarang_unit (referensi master_barang_import_query.sql).
 */
class MbarangUpload extends BaseController
{
    private const PATH_MBARANG = './assets/files/MBarang/';
    private const URI_MBARANG  = 'tools/proses/upload_mbarang';
    private const KODEMENU     = 'I.T.D.8';
    private const VERSI        = 'I.T.D.8/01';
    private const MAX_ROWS     = 20000;
    private const MAX_SIZE_KB  = 20480;
    private const MAX_LIST     = 300;
    private const MAX_DETAIL   = 60;

    /** Urutan header template (41 kolom) — sama dengan master_barang.csv. */
    private $mbarangHeaders = [
        'Kode', 'Nama', 'Qty Minimum', 'Prk Persediaan', 'Satuan', 'Keterangan',
        'Discontinue', 'Create By', 'Terakhir Simpan', 'Group_', 'Berat', 'Panjang',
        'Lebar', 'Tinggi', 'Jenis Barang', 'Golongan', 'Jenis Produk', 'Kelompok Barang',
        'Launching Date', 'Gudang Default', 'Spec', 'Principal', 'Batas Expired Date',
        'Fast Moving', 'With Serial No.', 'Prk Surat Jalan', 'Volume', 'Lokasi Reff',
        'Satuan DinKes', 'Konversi Dinkes', 'JOB', 'Approval', 'Tgl Approved',
        'Approved by', 'Prk Revenue', 'Prk HPP', 'Prk Produksi', 'Kategori Barang',
        'Gross Weight', 'Kode Barang Tax', 'Satuan Tax',
    ];

    /**
     * Alias header: nama ternormalisasi (huruf kecil tanpa karakter non-alfanumerik)
     * => kolom staging sc_im.mbarang_import.
     */
    private $mbarangHeaderAliases = [
        'kode'             => 'kode',
        'kodebarang'       => 'kode',
        'idbarang'         => 'kode',
        'nama'             => 'nama',
        'namabarang'       => 'nama',
        'nmbarang'         => 'nama',
        'qtyminimum'       => 'qty_minimum',
        'qtymin'           => 'qty_minimum',
        'minstock'         => 'qty_minimum',
        'prkpersediaan'    => 'prk_persediaan',
        'persediaan'       => 'prk_persediaan',
        'satuan'           => 'satuan',
        'unit'             => 'satuan',
        'keterangan'       => 'keterangan',
        'description'      => 'keterangan',
        'discontinue'      => 'discontinue',
        'createby'         => 'create_by',
        'inputby'          => 'create_by',
        'terakhirsimpan'   => 'terakhir_simpan',
        'inputdate'        => 'terakhir_simpan',
        'group'            => 'group_',
        'groupbarang'      => 'group_',
        'berat'            => 'berat',
        'panjang'          => 'panjang',
        'lebar'            => 'lebar',
        'tinggi'           => 'tinggi',
        'jenisbarang'      => 'jenis_barang',
        'golongan'         => 'golongan',
        'idgroup'          => 'golongan',
        'jenisproduk'      => 'jenis_produk',
        'kelompokbarang'   => 'kelompok_barang',
        'launchingdate'    => 'launching_date',
        'gudangdefault'    => 'gudang_default',
        'deflocation'      => 'gudang_default',
        'spec'             => 'spec',
        'grade'            => 'spec',
        'principal'        => 'principal',
        'batasexpireddate' => 'batas_expired_date',
        'expired'          => 'batas_expired_date',
        'fastmoving'       => 'fast_moving',
        'withserialno'     => 'with_serial_no',
        'serialno'         => 'with_serial_no',
        'prksuratjalan'    => 'prk_surat_jalan',
        'psj'              => 'prk_surat_jalan',
        'volume'           => 'volume',
        'lokasireff'       => 'lokasi_reff',
        'lokasiref'        => 'lokasi_reff',
        'satuandinkes'     => 'satuan_dinkes',
        'konversidinkes'   => 'konversi_dinkes',
        'job'              => 'job',
        'kodejob'          => 'job',
        'approval'         => 'approval',
        'tglapproved'      => 'tgl_approved',
        'approvedby'       => 'approved_by',
        'prkrevenue'       => 'prk_revenue',
        'salesakun'        => 'prk_revenue',
        'prkhpp'           => 'prk_hpp',
        'pcogs'            => 'prk_hpp',
        'prkproduksi'      => 'prk_produksi',
        'kategoribarang'   => 'kategori_barang',
        'grossweight'      => 'gross_weight',
        'gw'               => 'gross_weight',
        'kodebarangtax'    => 'kode_barang_tax',
        'kdtax'            => 'kode_barang_tax',
        'satuantax'        => 'satuan_tax',
    ];

    /** @var M_MbarangUpload|null */
    private $m_mbarangupload;

    /**
     * Halaman menu I.T.D.8: form upload + ringkasan staging + simpan final.
     */
    public function upload_mbarang()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if ($this->request->getGet('template') !== null) {
            return $this->downloadTemplate();
        }

        if (strtoupper($this->request->getMethod()) === 'POST') {
            $this->handleUpload();

            return redirect()->to(base_url($this->pageUri()));
        }

        $data  = $this->pageData(self::KODEMENU, self::VERSI, 'Upload Master Barang');
        $model = $this->model();
        $uri   = $this->pageUri();

        $summary   = ['baris' => 0, 'baru' => 0, 'ubah' => 0, 'sama' => 0, 'duplikat' => 0,
                      'kode_kosong' => 0, 'nama_kosong' => 0, 'kode_panjang' => 0, 'master' => 0];
        $evaluated = ['rows' => [], 'baru' => 0, 'ubah' => 0, 'sama' => 0,
                      'invalid' => 0, 'warning' => 0, 'errors' => [], 'warnings' => []];
        $pageError = null;

        try {
            $summary  = $model->q_summary();
            $staging  = $model->q_staging(self::MAX_LIST);
            $existing = $model->q_existing_items();
            $refs     = $model->q_reference_codes();

            $evaluated = $model->validate_rows($staging, $existing, $refs, self::MAX_DETAIL);
        } catch (\Throwable $e) {
            $pageError = $this->cleanDbMessage($e->getMessage());
        }

        $data['summary']        = $summary;
        $data['list_detail']    = $evaluated['rows'];
        $data['validasi']       = $evaluated;
        $data['page_error']     = $pageError;
        $data['header_columns'] = $this->mbarangHeaders;
        $data['row_limit']      = self::MAX_LIST;
        $data['detail_limit']   = self::MAX_DETAIL;
        $data['upload_url']     = base_url($uri);
        $data['template_url']   = base_url($uri . '?template=1');
        $data['validasi_url']   = base_url($uri . '/validasi');
        $data['simpan_url']     = base_url($uri . '/simpan');

        return $this->template->render('tools/import/v_mbarang_upload', $data);
    }

    /**
     * Tombol "Validasi Staging": hitung ulang status & kekurangan data seluruh
     * baris staging (tidak mengubah isi tabel).
     */
    public function validasimbarang()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to(base_url($this->pageUri()));
        }

        @set_time_limit(600);
        @ini_set('memory_limit', '1024M');

        try {
            $model    = $this->model();
            $staging  = $model->q_staging();
            $existing = $model->q_existing_items();
            $refs     = $model->q_reference_codes();

            $result = $model->validate_rows($staging, $existing, $refs, self::MAX_DETAIL);
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Validasi gagal: <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');

            return redirect()->to(base_url($this->pageUri()));
        }

        $lines = [
            'Validasi staging <b>' . count($staging) . '</b> baris selesai: '
                . 'barang baru <b>' . $result['baru'] . '</b>, '
                . 'nama berubah <b>' . $result['ubah'] . '</b>, '
                . 'nama sama (tidak diproses) <b>' . $result['sama'] . '</b>, '
                . 'tidak valid <b>' . $result['invalid'] . '</b>, '
                . 'peringatan <b>' . $result['warning'] . '</b>.',
        ];

        if ($result['invalid'] > 0) {
            $lines[] = '<b>Simpan final diblokir</b> sampai baris tidak valid diperbaiki/dihapus.'
                . ' Perbaiki file lalu upload ulang.';
            $lines[] = '<b>Detail tidak valid (maks. ' . self::MAX_DETAIL . '):</b>';

            foreach ($result['errors'] as $error) {
                $lines[] = esc($error);
            }
        }

        if ($result['warnings'] !== []) {
            $lines[] = '<b>Detail peringatan (maks. ' . self::MAX_DETAIL . '):</b>';

            foreach ($result['warnings'] as $warning) {
                $lines[] = esc($warning);
            }
        }

        $this->setFlash($result['invalid'] > 0 ? 'warning' : 'success', implode('<br>', $lines));

        return redirect()->to(base_url($this->pageUri()));
    }

    /**
     * Tombol "Simpan Final": memperbarui sc_mst.mbarang hanya bila seluruh baris
     * staging memenuhi syarat validasi.
     */
    public function simpanmbarang()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to(base_url($this->pageUri()));
        }

        @set_time_limit(1200);
        @ini_set('memory_limit', '1024M');

        $model = $this->model();

        // 1. Syarat validasi: tidak boleh ada baris error.
        try {
            $staging  = $model->q_staging();
            $existing = $model->q_existing_items();
            $refs     = $model->q_reference_codes();

            $check = $model->validate_rows($staging, $existing, $refs, self::MAX_DETAIL);
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Simpan final dibatalkan, validasi gagal: <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');

            return redirect()->to(base_url($this->pageUri()));
        }

        if ($check['invalid'] > 0) {
            $lines = [
                'Simpan final <b>dibatalkan</b>: masih ada <b>' . $check['invalid']
                    . '</b> baris yang tidak memenuhi syarat validasi.',
                '<b>Detail:</b>',
            ];

            foreach ($check['errors'] as $error) {
                $lines[] = esc($error);
            }

            $this->setFlash('danger', implode('<br>', $lines));

            return redirect()->to(base_url($this->pageUri()));
        }

        if ($check['baru'] === 0 && $check['ubah'] === 0) {
            $this->setFlash('info',
                'Tidak ada data yang perlu disimpan: staging berisi <b>' . count($staging)
                . '</b> baris, seluruhnya sudah ada di <code>sc_mst.mbarang</code> dengan nama yang sama.');

            return redirect()->to(base_url($this->pageUri()));
        }

        // 2. Eksekusi simpan final (satu transaksi).
        $nama = trim((string) $this->session->get('nama'));

        try {
            $result = $model->exe_final_simpan($nama);
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Simpan final gagal: <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');

            return redirect()->to(base_url($this->pageUri()));
        }

        $this->setFlash('success',
            'Simpan final selesai dalam <b>' . $result['elapsed_ms'] . ' ms</b>. '
            . 'Barang baru ditambahkan ke <code>sc_mst.mbarang</code>: <b>' . $result['baru'] . '</b> '
            . '(calon: ' . $result['calon_baru'] . '), '
            . 'nama barang diperbarui: <b>' . $result['ubah'] . '</b> '
            . '(calon: ' . $result['calon_ubah'] . '), '
            . 'unit default <code>sc_mst.mbarang_unit</code> ditambahkan: <b>' . $result['unit'] . '</b>. '
            . 'Barang yang namanya sama tidak diubah.');

        return redirect()->to(base_url($this->pageUri()));
    }

    /**
     * Proses upload file CSV: validasi per baris, lalu simpan hanya barang baru
     * dan barang yang namanya berubah ke sc_im.mbarang_import.
     */
    private function handleUpload(): void
    {
        @set_time_limit(900);
        @ini_set('memory_limit', '1024M');

        $file = $this->request->getFile('import');

        if ($file === null || ! $file->isValid()) {
            $this->setFlash('danger', 'File belum dipilih atau gagal di-upload. Silahkan coba lagi.');

            return;
        }

        if (! $this->validate([
            'import' => 'uploaded[import]|ext_in[import,csv,txt]|max_size[import,' . self::MAX_SIZE_KB . ']',
        ])) {
            $this->setFlash('danger', 'Validasi file gagal: ' . implode(' ', $this->validator->getErrors()));

            return;
        }

        $dir = self::PATH_MBARANG;

        if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
            $this->setFlash('danger', 'Folder upload tidak dapat dibuat: ' . esc($dir));

            return;
        }

        $clientName = $file->getClientName();
        $safeName   = date('YmdHis') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $clientName);

        try {
            $file->move($dir, $safeName);
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'File gagal disimpan: ' . esc($e->getMessage()));

            return;
        }

        $fullPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $safeName;

        try {
            [$delimiter, $rows] = $this->readCsv($fullPath);
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'File tidak dapat dibaca: ' . esc($e->getMessage()));

            return;
        }

        if (count($rows) < 2) {
            $this->setFlash('danger', 'File <b>' . esc($clientName) . '</b> tidak berisi baris data.'
                . ' Baris 1 harus header dan data dimulai baris 2.');

            return;
        }

        $headerMap = $this->mapHeaderAliases($rows[0], $this->mbarangHeaderAliases);
        $missing   = array_values(array_diff(['kode', 'nama'], array_keys($headerMap)));

        if ($missing !== []) {
            $this->setFlash('danger', 'Header template tidak sesuai. Kolom <b>'
                . implode(', ', array_map('esc', $missing))
                . '</b> tidak ditemukan pada baris 1. Gunakan tombol '
                . '<b>Download Template</b> sebagai acuan.');

            return;
        }

        if (count($rows) - 1 > self::MAX_ROWS) {
            $this->setFlash('danger', 'Jumlah baris data <b>' . (count($rows) - 1)
                . '</b> melebihi batas <b>' . self::MAX_ROWS . '</b>. Pecah file lalu upload kembali.');

            return;
        }

        $model = $this->model();

        // sc_im.mbarang_import WAJIB dikosongkan lebih dulu: upload baru selalu
        // menggantikan seluruh isi staging, tidak pernah menumpuk/mencampur
        // dengan sisa data file sebelumnya.
        try {
            $cleared = $model->clear_staging();
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Gagal mengosongkan staging '
                . '<code>sc_im.mbarang_import</code>: <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');

            return;
        }

        try {
            $existing = $model->q_existing_items();
            $refs     = $model->q_reference_codes();
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Staging sudah dikosongkan (<b>' . $cleared
                . '</b> baris), tetapi master barang gagal dibaca: <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');

            return;
        }

        $namaUser = trim((string) $this->session->get('nama'));
        $columns  = $model->import_columns();

        $total    = 0;
        $baru     = 0;
        $ubah     = 0;
        $sama     = 0;
        $duplikat = 0;
        $invalid  = 0;
        $warning  = 0;

        $records  = [];
        $seen     = [];
        $errors   = [];
        $warnings = [];

        foreach (array_slice($rows, 1) as $index => $row) {
            $lineNo = $index + 2;
            $values = $this->rowValues($row, $headerMap, $columns);

            if ($this->isEmptyRow($values)) {
                continue;
            }

            $total++;
            $values = $this->normalizeRow($values, $model->numeric_columns(), $model->date_columns());

            $kode = trim((string) $values['kode']);

            if ($kode !== '' && isset($seen[$kode])) {
                $duplikat++;

                if (count($warnings) < self::MAX_DETAIL) {
                    $warnings[] = 'Baris ' . $lineNo . ': kode '
                        . $this->escText($kode) . ' duplikat - dilewati.';
                }

                continue;
            }

            if ($kode !== '') {
                $seen[$kode] = true;
            }

            $namaDb = $kode === '' ? null : ($existing[$kode] ?? null);
            $check  = $model->validate_row($values, $namaDb, $refs);

            // Nama sama => tidak perlu masuk staging (sesuai permintaan).
            if ($check['status'] === 'SAMA' && $check['errors'] === []) {
                $sama++;

                continue;
            }

            if ($check['errors'] !== []) {
                $invalid++;

                if (count($errors) < self::MAX_DETAIL) {
                    $errors[] = 'Baris ' . $lineNo . ': '
                        . $this->escText(implode(', ', $check['errors']));
                }

                continue;
            }

            if ($check['status'] === 'BARU') {
                $baru++;
            } else {
                $ubah++;
            }

            if ($check['warnings'] !== []) {
                $warning++;

                if (count($warnings) < self::MAX_DETAIL) {
                    $warnings[] = 'Baris ' . $lineNo . ': '
                        . $this->escText(implode(', ', $check['warnings']));
                }
            }

            $values['create_by'] = $values['create_by'] === '' ? $namaUser : $values['create_by'];
            $records[]           = $values;
        }

        try {
            $inserted = $model->insert_staging($records);
        } catch (\Throwable $e) {
            $this->setFlash('danger', 'Penyimpanan staging gagal (staging sudah dikosongkan lebih dulu: <b>'
                . $cleared . '</b> baris): <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');

            return;
        }

        $this->flashUploadSummary(
            $clientName, $delimiter, $total, $baru, $ubah, $sama, $duplikat, $invalid,
            $warning, $cleared, $inserted, $errors, $warnings
        );
    }

    /**
     * Ringkasan hasil upload (flashdata).
     */
    private function flashUploadSummary(
        string $clientName,
        string $delimiter,
        int $total,
        int $baru,
        int $ubah,
        int $sama,
        int $duplikat,
        int $invalid,
        int $warning,
        int $cleared,
        int $inserted,
        array $errors,
        array $warnings
    ): void {
        $lines = [
            'Upload <b>' . esc($clientName) . '</b> (delimiter <code>'
                . ($delimiter === "\t" ? 'TAB' : esc($delimiter)) . '</code>) selesai. '
                . 'Total baris data: <b>' . $total . '</b>.',
            'Isi lama <code>sc_im.mbarang_import</code> <b>dihapus lebih dulu</b>: <b>'
                . $cleared . '</b> baris, lalu baris baru disimpan: <b>' . $inserted . '</b> baris '
                . '(barang baru <b>' . $baru . '</b>, nama berubah <b>' . $ubah . '</b>).',
            'Tidak diproses: nama sudah sama dengan <code>sc_mst.mbarang</code>: <b>' . $sama
                . '</b>, duplikat kode di file: <b>' . $duplikat . '</b>, '
                . 'tidak valid: <b>' . $invalid . '</b>, peringatan: <b>' . $warning . '</b>.',
        ];

        if ($total === 0) {
            $lines[] = 'Tidak ada baris data yang dibaca. Pastikan baris 1 adalah header dan data '
                . 'dimulai baris 2.';
        }

        if ($invalid > 0) {
            $lines[] = '<b>Simpan final diblokir</b> sampai baris tidak valid diperbaiki. '
                . 'Baris tidak valid tidak ikut disimpan ke staging.';
            $lines[] = '<b>Detail tidak valid:</b>';

            foreach ($errors as $error) {
                $lines[] = esc($error);
            }
        }

        if ($warnings !== []) {
            $lines[] = '<b>Detail peringatan:</b>';

            foreach ($warnings as $warningText) {
                $lines[] = esc($warningText);
            }
        }

        $type = ($invalid > 0 || $total === 0) ? 'warning' : 'success';

        if ($total > 0 && $baru === 0 && $ubah === 0 && $invalid === 0) {
            $type    = 'info';
            $lines[] = 'Semua barang pada file sudah ada di <code>sc_mst.mbarang</code> dengan nama '
                . 'yang sama, sehingga tidak ada data yang perlu diproses.';
        }

        $this->setFlash($type, implode('<br>', $lines));
    }

    /**
     * Baca file CSV: deteksi encoding (Windows-1252 / UTF-8) & delimiter (; , TAB).
     *
     * @return array{0: string, 1: array<int, array<int, string|null>>}
     */
    private function readCsv(string $path): array
    {
        $content = file_get_contents($path);

        if ($content === false || $content === '') {
            throw new \RuntimeException('File kosong atau tidak dapat dibaca.');
        }

        // Template master_barang.csv memakai encoding Windows-1252.
        if (! mb_check_encoding($content, 'UTF-8')) {
            $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $content);

            if ($converted !== false) {
                $content = $converted;
            }
        }

        // Buang BOM UTF-8 agar nama header pertama tidak rusak.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        $delimiter = $this->detectDelimiter($content);

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new \RuntimeException('Temporary stream tidak dapat dibuat.');
        }

        fwrite($stream, $content);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return [$delimiter, $rows];
    }

    private function detectDelimiter(string $content): string
    {
        $firstLine = strtok($content, "\r\n");

        if ($firstLine === false) {
            return ';';
        }

        $candidates = [
            ';'   => substr_count($firstLine, ';'),
            ','   => substr_count($firstLine, ','),
            "\t"  => substr_count($firstLine, "\t"),
        ];

        arsort($candidates);

        $delimiter = (string) array_key_first($candidates);

        return ($candidates[$delimiter] ?? 0) > 0 ? $delimiter : ';';
    }

    /**
     * Peta kolom staging => posisi kolom pada baris header file.
     *
     * @param array<int, string|null> $headerRow
     * @param array<string, string>   $aliases
     *
     * @return array<string, int>
     */
    private function mapHeaderAliases(array $headerRow, array $aliases): array
    {
        $map = [];

        foreach ($headerRow as $index => $header) {
            $key = $this->normalizeHeader((string) $header);

            if ($key === '') {
                continue;
            }

            $column = $aliases[$key] ?? null;

            if ($column === null || array_key_exists($column, $map)) {
                continue;
            }

            $map[$column] = (int) $index;
        }

        return $map;
    }

    private function normalizeHeader(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(trim($value)));
    }

    /**
     * Ambil nilai satu baris CSV sesuai peta header.
     *
     * @param array<int, string|null> $row
     * @param array<string, int>      $headerMap
     * @param array<int, string>      $columns
     *
     * @return array<string, string>
     */
    private function rowValues(array $row, array $headerMap, array $columns): array
    {
        $values = [];

        foreach ($columns as $column) {
            $position = $headerMap[$column] ?? null;

            $values[$column] = $position === null
                ? ''
                : trim((string) ($row[$position] ?? ''));
        }

        return $values;
    }

    /**
     * @param array<string, string> $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Normalisasi angka & tanggal agar staging menyimpan nilai yang siap di-cast.
     *
     * @param array<string, string> $values
     * @param array<int, string>    $numericColumns
     * @param array<int, string>    $dateColumns
     *
     * @return array<string, string>
     */
    private function normalizeRow(array $values, array $numericColumns, array $dateColumns): array
    {
        foreach ($numericColumns as $column) {
            $value = trim((string) ($values[$column] ?? ''));

            if ($value === '') {
                $values[$column] = '';
                continue;
            }

            $number = $this->normalizeNumber($value);

            $values[$column] = $number === null ? $value : $number;
        }

        foreach ($dateColumns as $column) {
            $value = trim((string) ($values[$column] ?? ''));

            if ($value === '') {
                $values[$column] = '';
                continue;
            }

            $values[$column] = $this->normalizeDateValue($value);
        }

        return $values;
    }

    /**
     * Ubah teks angka (termasuk format ribuan Indonesia) menjadi string numerik.
     * Mengembalikan null bila nilai tidak dapat dibaca sebagai angka.
     */
    private function normalizeNumber(string $value): ?string
    {
        $value = str_replace([' ', "\u{00A0}"], '', trim($value));

        if ($value === '') {
            return null;
        }

        // 1.234.567,89 (format Indonesia) => 1234567.89
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $value)) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (substr_count($value, ',') === 1 && strpos($value, '.') === false) {
            // 1,5 (koma desimal) => 1.5
            $value = str_replace(',', '.', $value);
        } else {
            // 16,800.00 (format Inggris) => 16800.00
            $value = str_replace(',', '', $value);
        }

        return is_numeric($value) ? $value : null;
    }

    /**
     * Ubah tanggal template ('29/12/2023 12.52') menjadi ISO ('2023-12-29 12:52:00').
     * Nilai yang tidak dikenali dikembalikan apa adanya agar divalidasi sebagai peringatan.
     */
    private function normalizeDateValue(string $value): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $value));

        // DD/MM/YYYY [H.MM] (format template lama)
        if (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})(?:[ ,]+(\d{1,2})[.:](\d{2}))?$~', $clean, $match)) {
            $day    = (int) $match[1];
            $month  = (int) $match[2];
            $year   = (int) $match[3];

            if (checkdate($month, $day, $year)) {
                $date = sprintf('%04d-%02d-%02d', $year, $month, $day);

                if (isset($match[4]) && $match[4] !== '') {
                    return $date . sprintf(' %02d:%02d:00', (int) $match[4], (int) $match[5]);
                }

                return $date;
            }
        }

        // Nilai angka murni (mis. "0") bukan tanggal pada template ini.
        if (is_numeric($clean)) {
            return '';
        }

        $timestamp = strtotime($clean);

        if ($timestamp === false) {
            return $value;
        }
        return preg_match('~\d{1,2}[:.]\d{2}~', $clean)
            ? date('Y-m-d H:i:s', $timestamp)
            : date('Y-m-d', $timestamp);
    }

    private function escText(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * URL halaman yang sedang dipakai pengguna.
     * Menu I.T.D.8 memakai 'tools/proses/upload_mbarang'; grup route
     * '/tools/import' memakai 'tools/import/upload_mbarang'.
     */
    private function pageUri(): string
    {
        $path = strtolower(trim((string) $this->request->getPath(), '/'));

        if (strpos($path, 'tools/import') !== false) {
            return 'tools/import/upload_mbarang';
        }

        return self::URI_MBARANG;
    }

    private function model(): M_MbarangUpload
    {
        if ($this->m_mbarangupload === null) {
            $this->m_mbarangupload = new M_MbarangUpload();
        }

        return $this->m_mbarangupload;
    }

    /**
     * Data standar header halaman (breadcrumb, versi menu, hak akses).
     */
    private function pageData(string $kodemenu, string $versirelease, string $title): array
    {
        $nama        = trim((string) $this->session->get('nama'));
        $role        = trim((string) $this->session->get('roleid'));
        $releasedate = date('Y-m-d H:i:s');

        $versidb = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x       = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);

        return [
            'title'     => $title,
            'x'         => $x['rows'],
            'y'         => $x['res'],
            't'         => $x['xn'],
            'kodemenu'  => $kodemenu,
            'version'   => $versidb,
            'dtl_akses' => $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray(),
        ];
    }

    /**
     * Unduh template CSV (header 41 kolom + 1 baris contoh).
     */
    private function downloadTemplate()
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new \RuntimeException('Temporary stream tidak dapat dibuat.');
        }

        fputcsv($stream, $this->mbarangHeaders, ';');

        // Baris contoh: hapus sebelum upload agar tidak ikut diproses.
        fputcsv($stream, [
            'CONTOH-001', 'CONTOH BARANG - HAPUS BARIS INI', '0.00', '115401', 'UNIT',
            'Baris contoh, hapus sebelum upload', '', 'ADM', '2026-01-01 08.00', 'Barang',
            '0.00', '0.00', '0.00', '0.00', '', '-', '-', '-', '', '', '', '-',
            '', '', '', '0.00', '', '', '', '', 'Approval', '', '', '', '', '', '',
            '0.00', '01', '',
        ], ';');

        rewind($stream);

        $content = stream_get_contents($stream);

        fclose($stream);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="template_master_barang.csv"')
            ->setBody($content);
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->setFlashdata('message', '<div class="alert alert-' . $type . '">' . $message . '</div>');
    }

    /**
     * Rapatkan pesan error database menjadi satu baris pendek agar nyaman di-flash.
     */
    private function cleanDbMessage(string $message): string
    {
        $message = trim((string) preg_replace('/\s+/', ' ', strip_tags($message)));

        return strlen($message) > 400 ? substr($message, 0, 400) . '...' : $message;
    }
}
