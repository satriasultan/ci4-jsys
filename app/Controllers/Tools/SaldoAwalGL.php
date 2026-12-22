<?php

namespace App\Controllers\Tools;

use App\Controllers\BaseController;
use App\Models\Tools\M_SaldoAwalGL;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Menu I.T.D.4 - UPLOAD SALDO GLL (saldo awal perkiraan / GL).
 *
 * Alur (mengadopsi halaman Import Jurnal Umum Perkiraan / importdataJup):
 *   1. unduh template resmi import_gl_template.xlsx,
 *   2. unggah -> staging berkas JSON milik user -> kroscek,
 *   3. simpan final -> dokumen JUP (sc_tmp.jup + trigger finalize).
 *
 * Template resmi: import_gl_template.xlsx dengan header
 * PERKIRAAN | NAMA PERKIRAAN | LVL | SALDO AWAL. Nilai SALDO AWAL boleh berupa
 * angka Excel maupun teks akuntansi ("80,000,000.00" / "(35,448,710,485.02)").
 * Layout pasangan kolom SALDO AWAL DEBET / KREDIT juga tetap dikenali.
 */
class SaldoAwalGL extends BaseController
{
    /** URL kanonik menu I.T.D.4 (case-sensitive). */
    private const URI_GL = 'tools/proses/uploadSaldoAwalGL';

    /** Template resmi pada folder assets (mengikuti pola importdataJup). */
    private const TEMPLATE_FILE = 'assets/files/template_import_jaccounting/import_gl_template.xlsx';
    private const TEMPLATE_NAME = 'import_gl_template.xlsx';

    private const KODEMENU      = 'I.T.D.4';
    private const VERSIRELEASE  = 'I.T.D.4/01';
    private const MAX_FILE_SIZE = 10485760; // 10 MB
    private const MAX_LINES_VIEW = 1000;
    private const MAX_ERROR_VIEW = 200;
    private const KETERANGAN_DEFAULT = 'SALDO AWAL PERKIRAAN';

    /** @var M_SaldoAwalGL|null */
    private $m_saldoawalgl;

    /**
     * Halaman menu I.T.D.4: form upload + hasil kroscek staging.
     */
    public function uploadgl()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if ($this->request->getGet('template') !== null) {
            return $this->downloadGLTemplate();
        }

        $nama  = trim((string) $this->session->get('nama'));
        $model = $this->model();

        $data    = $this->pageData(self::KODEMENU, self::VERSIRELEASE, 'Upload Saldo Awal Perkiraan (GL)');
        $branches = $model->branchList();
        $coaMap   = $model->coaMap();
        $staging  = $model->stagingRead($nama);

        $header = is_array($staging['header']) ? $staging['header'] : [];
        $lines  = is_array($staging['lines']) ? $staging['lines'] : [];
        $meta   = is_array($staging['meta']) ? $staging['meta'] : [];

        $defaultCabang = $this->defaultBranch($branches);
        $form = [
            'docno'         => trim((string) ($header['docno'] ?? '')) !== ''
                ? trim((string) $header['docno'])
                : $this->defaultDocno(),
            'docdate'       => trim((string) ($header['docdate'] ?? '')) !== ''
                ? trim((string) $header['docdate'])
                : date('Y-m-d'),
            'cabang'        => trim((string) ($header['cabang'] ?? '')) !== ''
                ? trim((string) $header['cabang'])
                : $defaultCabang,
            'keterangan'    => trim((string) ($header['keterangan'] ?? '')) !== ''
                ? trim((string) $header['keterangan'])
                : self::KETERANGAN_DEFAULT,
            'counter_idcoa' => strtoupper(trim((string) ($header['counter_idcoa'] ?? ''))),
        ];

        $crosscheck = $this->crosscheck($staging, $coaMap, $branches);

        $message = '';
        $success = $this->session->getFlashdata('success');
        $error   = $this->session->getFlashdata('error');
        if (! empty($success)) {
            $message .= "<div class='alert alert-success'>" . $success . "</div>";
        }
        if (! empty($error)) {
            $message .= "<div class='alert alert-danger'>" . $error . "</div>";
        }

        $flashErrors = $this->session->getFlashdata('gl_import_errors');
        $errors      = is_array($flashErrors) && $flashErrors !== [] ? $flashErrors : $crosscheck['errors'];

        $data['message']      = $message;
        $data['branches']     = $branches;
        $data['form']         = $form;
        $data['gl']           = [
            'staged'        => ! empty($staging['header']) || ! empty($lines),
            'header'        => array_merge($header, $form),
            'lines'         => $crosscheck['lines'],
            'total_lines'   => count($crosscheck['lines']),
            'errors'        => $errors,
            'skipped'       => is_array($meta['skipped'] ?? null) ? $meta['skipped'] : [],
            'canSave'       => $crosscheck['ok'],
            'totalDebit'    => $crosscheck['totalDebit'],
            'totalKredit'   => $crosscheck['totalKredit'],
            'selisih'       => $crosscheck['selisih'],
            'counter_nmcoa' => $form['counter_idcoa'] !== '' ? ($coaMap[$form['counter_idcoa']] ?? '') : '',
            'filename'      => (string) ($meta['filename'] ?? ''),
            'sheet'         => (string) ($meta['sheet'] ?? ''),
            'inputdate'     => (string) ($staging['meta']['inputdate'] ?? ''),
            'docdate_time'  => $this->journalDateTime((string) $form['docdate']),
        ];
        $data['max_lines']    = self::MAX_LINES_VIEW;
        $data['max_errors']   = self::MAX_ERROR_VIEW;
        $data['gl_urls']      = $this->pageUrls();

        return $this->template->render('tools/import/v_gl_upload', $data);
    }

    /**
     * Unggah file saldo awal: baca, validasi, lalu simpan staging (berkas JSON).
     * Belum menyentuh transaksi final.
     */
    public function prosesUploadGL()
    {
        set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url(self::URI_GL);

        if ($nama === '') {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to($redirect);
        }

        $model = $this->model();

        if (! $model->stagingInstalled()) {
            return redirect()->to($redirect)
                ->with('error', 'Folder staging import saldo awal GL tidak dapat ditulisi pada server ini.');
        }

        $file = $this->request->getFile('file_import');
        if (! $file || ! $file->isValid()) {
            return redirect()->to($redirect)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower($file->getExtension());
        if (! in_array($ext, ['xls', 'xlsx'], true)) {
            return redirect()->to($redirect)->with('error', 'Format file harus XLS atau XLSX (template import_gl_template.xlsx).');
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            return redirect()->to($redirect)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $clientName = (string) $file->getClientName();
        $uploadPath = WRITEPATH . 'uploads/import_gl/';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0775, true) && ! is_dir($uploadPath)) {
            return redirect()->to($redirect)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safeUser = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama);
        $newName  = $safeUser . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'prosesUploadGL gagal memindahkan file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $workbook = $this->readWorkbook($path);
        } catch (\Throwable $e) {
            @unlink($path);
            log_message('error', 'prosesUploadGL gagal membaca file: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'File tidak dapat dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        $coaMap = $model->coaMap();
        $parsed = $this->parseWorkbook($workbook, $coaMap);

        if (! empty($parsed['errors'])) {
            $kodeBermasalah = [];
            foreach ($parsed['errors'] as $temuan) {
                $kode = strtoupper(trim((string) ($temuan['code'] ?? '')));
                if ($kode !== '') {
                    $kodeBermasalah[$kode] = true;
                }
            }
            $daftarKode = array_keys($kodeBermasalah);
            $infoKode   = $daftarKode === []
                ? ''
                : ' Kode: ' . implode(', ', array_slice($daftarKode, 0, 10)) . (count($daftarKode) > 10 ? ' ...' : '') . '.';

            return redirect()->to($redirect)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid.' . $infoKode
                    . ' Periksa kartu "Perlu Diperbaiki" (kode harus terdaftar pada master perkiraan), lalu unggah ulang.')
                ->with('gl_import_errors', $parsed['errors']);
        }

        if (empty($parsed['lines'])) {
            return redirect()->to($redirect)
                ->with('error', 'Tidak ada saldo awal bernilai pada file. Pastikan kolom SALDO AWAL terisi.');
        }

        $header = [
            'docno'         => strtoupper($this->postText('docno')),
            'docdate'       => $this->normalizeDate($this->postText('docdate')),
            'cabang'        => trim($this->postText('cabang')),
            'keterangan'    => $this->postText('keterangan'),
            'counter_idcoa' => strtoupper($this->postText('counter_idcoa')),
        ];

        if ($header['docdate'] === '') {
            $header['docdate'] = date('Y-m-d');
        }
        if ($header['keterangan'] === '') {
            $header['keterangan'] = self::KETERANGAN_DEFAULT;
        }
        if ($header['docno'] === '') {
            $header['docno'] = $this->defaultDocno();
        }

        $meta = [
            'filename'   => $clientName,
            'sheet'      => (string) ($parsed['sheet'] ?? ''),
            'total_rows' => (int) ($parsed['total_rows'] ?? 0),
            'skipped'    => $parsed['skipped'] ?? [],
            'inputdate'  => date('Y-m-d H:i:s'),
        ];

        try {
            $model->stagingSave($nama, $header, $parsed['lines'], $meta);
        } catch (\Throwable $e) {
            log_message('error', 'prosesUploadGL gagal menyimpan staging: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Data staging gagal disimpan: ' . $e->getMessage());
        }

        $pesan = 'Upload berhasil: ' . count($parsed['lines']) . ' baris saldo awal masuk ke staging'
            . ' (sheet ' . esc((string) ($parsed['sheet'] ?? '-')) . '). Periksa hasil kroscek sebelum simpan final.';
        if (! empty($parsed['skipped'])) {
            $pesan .= ' ' . count($parsed['skipped']) . ' baris bersaldo 0 dilewati.';
        }

        return redirect()->to($redirect)->with('success', $pesan);
    }

    /** Perbarui pengaturan dokumen (NOBUKTI, tanggal, cabang, keterangan, counter) pada staging. */
    public function updateStagingGL()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url(self::URI_GL);

        if ($nama === '') {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to($redirect);
        }

        $model   = $this->model();
        $staging = $model->stagingRead($nama);

        if (empty($staging['header']) && empty($staging['lines'])) {
            return redirect()->to($redirect)->with('error', 'Belum ada data staging. Unggah file terlebih dahulu.');
        }

        $header = is_array($staging['header']) ? $staging['header'] : [];
        $header['docno']         = strtoupper($this->postText('docno'));
        $header['docdate']       = $this->normalizeDate($this->postText('docdate'));
        $header['cabang']        = trim($this->postText('cabang'));
        $header['keterangan']    = $this->postText('keterangan');
        $header['counter_idcoa'] = strtoupper($this->postText('counter_idcoa'));

        if ($header['docdate'] === '') {
            $header['docdate'] = date('Y-m-d');
        }
        if ($header['keterangan'] === '') {
            $header['keterangan'] = self::KETERANGAN_DEFAULT;
        }
        if ($header['docno'] === '') {
            $header['docno'] = $this->defaultDocno();
        }

        try {
            $model->stagingSave($nama, $header, $staging['lines'], $staging['meta']);
        } catch (\Throwable $e) {
            log_message('error', 'updateStagingGL gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Pengaturan staging gagal disimpan: ' . $e->getMessage());
        }

        return redirect()->to($redirect)->with('success', 'Pengaturan dokumen staging diperbarui. Periksa ulang hasil kroscek.');
    }

    /** Batalkan import: hapus staging milik user. */
    public function batalGL()
    {
        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url(self::URI_GL);

        if ($nama === '') {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to($redirect);
        }

        $this->model()->stagingClear($nama);

        return redirect()->to($redirect)->with('success', 'Data import dibatalkan dan staging dibersihkan.');
    }

    /**
     * Simpan final: kroscek ulang staging, tulis draft sc_tmp.jup lalu ubah
     * status E -> F sehingga trigger memposting dokumen ke sc_trx.
     */
    public function simpanFinalGL()
    {
        set_time_limit(300);

        $nama     = trim((string) $this->session->get('nama'));
        $redirect = base_url(self::URI_GL);

        if ($nama === '') {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to($redirect);
        }

        $model   = $this->model();
        $staging = $model->stagingRead($nama);

        if (empty($staging['header']) || empty($staging['lines'])) {
            return redirect()->to($redirect)->with('error', 'Tidak ada data import yang siap disimpan. Silakan unggah file terlebih dahulu.');
        }

        $crosscheck = $this->crosscheck($staging, $model->coaMap(), $model->branchList());

        if (! $crosscheck['ok']) {
            return redirect()->to($redirect)
                ->with('error', 'Simpan final dibatalkan karena masih ada temuan pada hasil kroscek.')
                ->with('gl_import_errors', $crosscheck['errors']);
        }

        $doc    = $crosscheck['header'];
        $docno  = (string) $doc['docno'];
        $lines  = $crosscheck['lines'];
        $now    = date('Y-m-d H:i:s');
        $db     = $this->db;
        $idurut = 0;

        $db->transBegin();

        try {
            if ($model->docnoExists($docno)) {
                throw new \RuntimeException('NOBUKTI ' . $docno . ' sudah terdaftar pada transaksi jurnal.');
            }

            $model->deleteDraft($docno, $nama);

            $idurut = $model->insertDraftHeader([
                'docno'       => $docno,
                'docdate'     => (string) $doc['docdate'],
                'cabang'      => (string) $doc['cabang'],
                'pemohon'     => strtoupper($nama),
                'keterangan'  => (string) $doc['keterangan'],
                'balance'     => 0,
                'total'       => (float) $crosscheck['totalDebit'],
                'status'      => 'E',
                'inputby'     => $nama,
                'inputdate'   => $now,
                'np'          => '',
                'isinclusive' => 'NO',
                'currcode'    => 'IDR',
                'kurs'        => 1,
            ]);

            if ($idurut <= 0) {
                throw new \RuntimeException('Draft dokumen ' . $docno . ' tidak terbentuk pada sc_tmp.jup.');
            }

            $detailRows = [];
            $line       = 0;
            foreach ($lines as $dtl) {
                $line++;
                $detailRows[] = [
                    'docno'      => $docno,
                    'idcoa'      => (string) $dtl['idcoa'],
                    'nmcoa'      => (string) $dtl['nmcoa'],
                    'dk'         => (string) $dtl['dk'],
                    'cabang'     => (string) $doc['cabang'],
                    'remarks'    => (string) $dtl['remarks'],
                    'nilai'      => (float) $dtl['nilai'],
                    'nilaiakhir' => (float) $dtl['nilai'],
                    'currcode'   => 'IDR',
                    'kurs'       => 1,
                    'status'     => 'F',
                    'inputby'    => $nama,
                    'inputdate'  => $now,
                    'uniqueid'   => hash('sha256', 'SAGL|' . $docno . '|' . $line . '|' . $nama . '|' . $now),
                ];
            }

            $model->insertDraftDetails($detailRows);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data draft saldo awal gagal disimpan.');
            }

            if (! $model->finalizeDraft($docno, $idurut, $nama)) {
                throw new \RuntimeException('Draft ' . $docno . ' tidak dapat diubah ke status final.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Posting final dokumen ' . $docno . ' gagal pada database.');
            }

            if (! $model->docnoExists($docno)) {
                throw new \RuntimeException('Dokumen ' . $docno . ' tidak terbentuk pada transaksi final. Kemungkinan nomor bukti sudah dipakai.');
            }

            $jumlah = count($detailRows);
            if ($model->finalDetailCount($docno) !== $jumlah) {
                throw new \RuntimeException('Jumlah detail dokumen ' . $docno . ' pada transaksi tidak sesuai (seharusnya ' . $jumlah . ' baris).');
            }

            if ($model->finalTransactionCount($docno) !== $jumlah) {
                throw new \RuntimeException('Transaksi jurnal dokumen ' . $docno . ' tidak terbentuk lengkap (seharusnya ' . $jumlah . ' baris).');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'simpanFinalGL gagal: {pesan}', ['pesan' => $e->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Simpan final gagal: ' . $this->cleanDbMessage($e->getMessage()));
        }

        $model->stagingClear($nama);

        $tanggalJurnal = date('d-m-Y', strtotime((string) $doc['docdate'])) . ' 00:00:00';

        return redirect()->to($redirect)->with(
            'success',
            'Simpan final berhasil: ' . count($lines) . ' baris saldo awal diposting ke dokumen JUP <b>' . esc($docno) . '</b>'
            . ' tanggal <b>' . esc($tanggalJurnal) . '</b>.'
        );
    }

    /**
     * Kroscek staging: validasi NOBUKTI/tanggal/cabang/periode serta seluruh
     * baris perkiraan, lalu hitung total debit/kredit dan selisih.
     *
     * @param array<string, mixed>              $staging
     * @param array<string, string>             $coaMap
     * @param array<int, array<string, string>> $branches
     *
     * @return array<string, mixed>
     */
    private function crosscheck(array $staging, array $coaMap, array $branches): array
    {
        $header = is_array($staging['header'] ?? null) ? $staging['header'] : [];
        $lines  = is_array($staging['lines'] ?? null) ? $staging['lines'] : [];
        $errors = [];

        $docno = strtoupper(trim((string) ($header['docno'] ?? '')));
        if ($docno === '') {
            $errors[] = ['row' => '', 'code' => '', 'message' => 'NOBUKTI wajib diisi.'];
        } elseif (strlen($docno) > 20) {
            $errors[] = ['row' => '', 'code' => $docno, 'message' => 'NOBUKTI maksimal 20 karakter.'];
        } elseif (! preg_match('/^[A-Z0-9][A-Z0-9\/._-]*$/', $docno)) {
            $errors[] = ['row' => '', 'code' => $docno, 'message' => 'NOBUKTI hanya boleh berisi huruf, angka, dan karakter / . _ -'];
        } elseif ($this->model()->docnoExists($docno)) {
            $errors[] = ['row' => '', 'code' => $docno, 'message' => 'NOBUKTI ' . $docno . ' sudah terdaftar pada transaksi jurnal JUP.'];
        }

        $docdate = $this->normalizeDate((string) ($header['docdate'] ?? ''));
        if ($docdate === '') {
            $errors[] = ['row' => '', 'code' => '', 'message' => 'TANGGAL SALDO AWAL tidak valid. Gunakan format YYYY-MM-DD dan tanggal harus ada pada kalender.'];
        }

        $branchIds = [];
        foreach ($branches as $branch) {
            $branchIds[(string) $branch['idbranch']] = (string) $branch['nmbranch'];
        }

        $cabang = trim((string) ($header['cabang'] ?? ''));
        if ($cabang === '' || ! isset($branchIds[$cabang])) {
            $errors[] = ['row' => '', 'code' => $cabang, 'message' => 'CABANG "' . $cabang . '" tidak terdaftar pada master cabang.'];
        }

        $keterangan = trim((string) ($header['keterangan'] ?? ''));
        if ($keterangan === '') {
            $keterangan = self::KETERANGAN_DEFAULT;
        }

        $clean       = [];
        $seen        = [];
        $totalDebit  = 0.0;
        $totalKredit = 0.0;

        foreach ($lines as $line) {
            $row  = (int) ($line['row'] ?? 0);
            $code = strtoupper(trim((string) ($line['idcoa'] ?? '')));

            if ($code === '' || ! isset($coaMap[$code])) {
                $errors[] = ['row' => $row, 'code' => $code, 'message' => 'KODE PERKIRAAN ' . $code . ' tidak terdaftar pada master perkiraan.'];
                continue;
            }

            if (isset($seen[$code])) {
                $errors[] = ['row' => $row, 'code' => $code, 'message' => 'KODE PERKIRAAN ' . $code . ' muncul lebih dari sekali.'];
                continue;
            }
            $seen[$code] = true;

            $dk = strtoupper(trim((string) ($line['dk'] ?? '')));
            if (! in_array($dk, ['D', 'K'], true)) {
                $errors[] = ['row' => $row, 'code' => $code, 'message' => 'DK harus D atau K.'];
                continue;
            }

            $nilai = round((float) ($line['nilai'] ?? 0), 2);
            if ($nilai <= 0) {
                $errors[] = ['row' => $row, 'code' => $code, 'message' => 'NILAI saldo awal harus lebih besar dari 0.'];
                continue;
            }

            if ($dk === 'D') {
                $totalDebit += $nilai;
            } else {
                $totalKredit += $nilai;
            }

            $clean[] = [
                'row'     => $row,
                'idcoa'   => $code,
                'nmcoa'   => (string) ($coaMap[$code] ?? ''),
                'dk'      => $dk,
                'nilai'   => $nilai,
                'remarks' => trim((string) ($line['remarks'] ?? '')),
                'auto'    => false,
            ];
        }

        if ($clean === []) {
            $errors[] = ['row' => '', 'code' => '', 'message' => 'Tidak ada baris saldo awal yang dapat diposting.'];
        }

        return $this->crosscheckBalance($header, $clean, $errors, $totalDebit, $totalKredit, $docno, $docdate, $coaMap);
    }

    /**
     * Lengkapi kroscek dengan baris penyeimbang (perkiraan lawan) dan
     * pemeriksaan periode closing, lalu susun hasil akhir.
     *
     * @param array<string, mixed>             $header
     * @param array<int, array<string, mixed>> $clean
     * @param array<int, array<string, mixed>> $errors
     *
     * @return array<string, mixed>
     */
    private function crosscheckBalance(
        array $header,
        array $clean,
        array $errors,
        float $totalDebit,
        float $totalKredit,
        string $docno,
        string $docdate,
        array $coaMap
    ): array {
        $counter = strtoupper(trim((string) ($header['counter_idcoa'] ?? '')));
        $selisih = round($totalDebit - $totalKredit, 2);

        if ($clean !== [] && abs($selisih) > 0.005) {
            // Perkiraan lawan tidak boleh salah satu perkiraan yang sudah ada
            // pada file, agar saldo tidak terhitung dua kali.
            $counterInFile = false;
            if ($counter !== '') {
                foreach ($clean as $row) {
                    if ((string) ($row['idcoa'] ?? '') === $counter) {
                        $counterInFile = true;
                        break;
                    }
                }
            }

            if ($counter === '') {
                $errors[] = [
                    'row'     => '',
                    'code'    => '',
                    'message' => 'Total debit dan kredit belum balance (selisih ' . number_format(abs($selisih), 2, ',', '.')
                        . '). Isi PERKIRAAN LAWAN sebagai penyeimbang atau perbaiki file.',
                ];
            } elseif (! isset($coaMap[$counter])) {
                $errors[] = [
                    'row'     => '',
                    'code'    => $counter,
                    'message' => 'PERKIRAAN LAWAN ' . $counter . ' tidak terdaftar pada master perkiraan.',
                ];
            } elseif ($counterInFile) {
                $errors[] = [
                    'row'     => '',
                    'code'    => $counter,
                    'message' => 'PERKIRAAN LAWAN ' . $counter . ' sudah tercantum pada file saldo awal.'
                        . ' Kosongkan kolom perkiraan lawan atau hapus baris perkiraan tersebut dari file.',
                ];
            } else {
                $dk      = $selisih > 0 ? 'K' : 'D';
                $nilai   = round(abs($selisih), 2);
                $clean[] = [
                    'row'     => 0,
                    'idcoa'   => $counter,
                    'nmcoa'   => (string) $coaMap[$counter],
                    'dk'      => $dk,
                    'nilai'   => $nilai,
                    'remarks' => 'PENYEIMBANG SALDO AWAL GL',
                    'auto'    => true,
                ];

                if ($dk === 'D') {
                    $totalDebit += $nilai;
                } else {
                    $totalKredit += $nilai;
                }
            }
        }

        if ($docdate !== '') {
            $periode = substr($docdate, 2, 2) . substr($docdate, 5, 2);
            if (in_array($periode, $this->model()->closedPeriods(), true)) {
                $errors[] = [
                    'row'     => '',
                    'code'    => $docno,
                    'message' => 'TANGGAL SALDO AWAL ' . $docdate . ' berada pada periode ' . $periode . ' yang sudah TUTUP (closing).',
                ];
            }
        }

        return [
            'header'      => [
                'docno'         => $docno,
                'docdate'       => $docdate,
                'cabang'        => trim((string) ($header['cabang'] ?? '')),
                'keterangan'    => trim((string) ($header['keterangan'] ?? '')),
                'counter_idcoa' => $counter,
            ],
            'lines'       => $clean,
            'totalDebit'  => round($totalDebit, 2),
            'totalKredit' => round($totalKredit, 2),
            'selisih'     => round($totalDebit - $totalKredit, 2),
            'ok'          => $errors === [],
            'errors'      => $errors,
        ];
    }

    /**
     * Baca seluruh sheet menjadi array baris (nilai sesuai tampilan sel).
     *
     * Rentang dibatasi sampai sel data terakhir (getHighestDataColumn/Row).
     * File template baru menyimpan format sampai kolom jauh (mis. A1:WVL170),
     * sehingga toArray() penuh akan mengalokasikan ribuan kolom kosong per baris.
     *
     * @return array<int, array{title: string, rows: array<int, mixed>}>
     */
    private function readWorkbook(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheets      = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $highestRow = (int) $sheet->getHighestDataRow();
            $highestCol = (string) $sheet->getHighestDataColumn();

            if ($highestRow < 1 || $highestCol === '') {
                continue;
            }

            $rows = $sheet->rangeToArray('A1:' . $highestCol . $highestRow, null, true, true, false);
            if (! is_array($rows) || $rows === []) {
                continue;
            }

            $sheets[] = ['title' => (string) $sheet->getTitle(), 'rows' => $rows];
        }

        $spreadsheet->disconnectWorksheets();

        return $sheets;
    }

    /**
     * Pilih sheet dengan baris saldo awal terbanyak lalu parsing.
     * Satu file bisa memuat beberapa sheet (mis. sheet laporan dan sheet
     * ringkas); setiap sheet dikenali lewat baris header SALDO AWAL.
     *
     * @param array<int, array{title: string, rows: array<int, mixed>}> $workbook
     * @param array<string, string>                                     $coaMap
     *
     * @return array<string, mixed>
     */
    private function parseWorkbook(array $workbook, array $coaMap): array
    {
        $best = null;

        foreach ($workbook as $sheet) {
            $layout = $this->detectLayout($sheet['rows'], $coaMap);
            if ($layout === null) {
                continue;
            }

            $parsed          = $this->parseSheet($sheet['rows'], $layout, $coaMap);
            $parsed['sheet'] = $sheet['title'];

            if ($best === null || count($parsed['lines']) > count($best['lines'])) {
                $best = $parsed;
            }
        }

        if ($best === null) {
            return [
                'lines'      => [],
                'skipped'    => [],
                'errors'     => [[
                    'row'     => 1,
                    'code'    => '',
                    'message' => 'Baris header SALDO AWAL tidak ditemukan. Gunakan file import_gl_template.xlsx atau template XLSX dari menu ini.',
                ]],
                'sheet'      => '',
                'total_rows' => 0,
            ];
        }

        return $best;
    }

    /**
     * Deteksi posisi kolom pada sebuah sheet.
     * Template resmi import_gl_template.xlsx memakai header
     * PERKIRAAN | NAMA PERKIRAAN | LVL | SALDO AWAL; export Neraca Saldo lain
     * dapat memakai pasangan kolom SALDO AWAL DEBET / SALDO AWAL KREDIT.
     *
     * @param array<int, mixed>     $rows
     * @param array<string, string> $coaMap
     *
     * @return array{header: int, code: int, name: int, saldo: int, debet: int, kredit: int}|null
     */
    private function detectLayout(array $rows, array $coaMap): ?array
    {
        $headerIndex = null;
        $labels      = [];

        foreach (array_slice($rows, 0, 30, true) as $index => $row) {
            $map = [];
            foreach ((array) $row as $col => $value) {
                $map[(int) $col] = $this->normalizeLabel($value);
            }

            $values = array_values($map);
            $hasSaldo = in_array('SALDOAWAL', $values, true)
                || in_array('SALDOAWALNETO', $values, true)
                || in_array('SALDO', $values, true)
                || (in_array('SALDOAWALDEBET', $values, true) && in_array('SALDOAWALKREDIT', $values, true))
                || (in_array('DEBET', $values, true) && in_array('KREDIT', $values, true))
                || (in_array('DEBIT', $values, true) && in_array('CREDIT', $values, true));

            if (! $hasSaldo) {
                continue;
            }

            $headerIndex = (int) $index;
            $labels      = $map;
            break;
        }

        if ($headerIndex === null) {
            return null;
        }

        $saldoCol  = $this->findExactColumn($labels, ['SALDOAWAL', 'SALDOAWALNETO', 'SALDO']);
        $debetCol  = $this->findExactColumn($labels, ['SALDOAWALDEBET', 'SALDOAWALDEBIT', 'DEBET', 'DEBIT']);
        $kreditCol = $this->findExactColumn($labels, ['SALDOAWALKREDIT', 'SALDOAWALCREDIT', 'KREDIT', 'CREDIT']);

        // Kolom neto diutamakan; pasangan debet/kredit hanya bila neto tidak ada.
        if ($saldoCol >= 0) {
            $debetCol  = -1;
            $kreditCol = -1;
        }

        if ($saldoCol < 0 && ! ($debetCol >= 0 && $kreditCol >= 0)) {
            return null;
        }

        $codeCol = $this->findColumn($labels, ['PERKIRAAN', 'KODEPERK', 'KODEPERKIRAAN', 'KODECOA', 'IDCOA', 'KODE', 'ACCOUNT']);
        if ($codeCol < 0) {
            $codeCol = $this->guessCodeColumn($rows, $headerIndex, $coaMap, [$saldoCol, $debetCol, $kreditCol]);
        }

        if ($codeCol < 0) {
            return null;
        }

        return [
            'header' => $headerIndex,
            'code'   => $codeCol,
            'name'   => $this->findColumn($labels, ['NAMAPERKIRAAN', 'NAMACOA', 'NAMA']),
            'saldo'  => $saldoCol,
            'debet'  => $debetCol,
            'kredit' => $kreditCol,
        ];
    }

    /**
     * Cari kolom dari daftar alias header: kecocokan persis lebih dulu,
     * lalu awalan label (mis. "SALDO AWAL (RP)").
     *
     * @param array<int, string> $labels
     * @param array<int, string> $aliases
     */
    private function findColumn(array $labels, array $aliases): int
    {
        foreach ($aliases as $alias) {
            foreach ($labels as $col => $label) {
                if ($label === $alias) {
                    return (int) $col;
                }
            }
        }

        foreach ($aliases as $alias) {
            foreach ($labels as $col => $label) {
                if ($label !== '' && str_starts_with($label, $alias)) {
                    return (int) $col;
                }
            }
        }

        return -1;
    }

    /**
     * Cari kolom dengan kecocokan persis (tanpa pencocokan awalan) agar
     * SALDO AWAL DEBET tidak terbaca sebagai SALDO AWAL.
     *
     * @param array<int, string> $labels
     * @param array<int, string> $aliases
     */
    private function findExactColumn(array $labels, array $aliases): int
    {
        foreach ($aliases as $alias) {
            foreach ($labels as $col => $label) {
                if ($label === $alias) {
                    return (int) $col;
                }
            }
        }

        return -1;
    }

    /**
     * Tebak kolom kode perkiraan bila header tidak menyebutnya: sel pertama
     * yang isinya cocok dengan master perkiraan pada baris data teratas.
     *
     * @param array<int, mixed>     $rows
     * @param array<int, int>       $skipCols
     * @param array<string, string> $coaMap
     */
    private function guessCodeColumn(array $rows, int $headerIndex, array $coaMap, array $skipCols): int
    {
        $limit = min(count($rows) - 1, $headerIndex + 60);

        for ($i = $headerIndex + 1; $i <= $limit; $i++) {
            foreach ((array) $rows[$i] as $col => $value) {
                $col = (int) $col;
                if (in_array($col, $skipCols, true)) {
                    continue;
                }

                $code = $this->normalizeCode($value);
                if ($code !== '' && strlen($code) >= 3 && isset($coaMap[$code])) {
                    return $col;
                }
            }
        }

        return -1;
    }

    /**
     * Parsing baris data menjadi baris saldo awal (debit/kredit).
     * Nilai neto: positif = debit, negatif = kredit. Pada layout pasangan
     * kolom, saldo = DEBET - KREDIT.
     *
     * @param array<int, mixed>     $rows
     * @param array{header: int, code: int, name: int, saldo: int, debet: int, kredit: int} $layout
     * @param array<string, string> $coaMap
     *
     * @return array<string, mixed>
     */
    private function parseSheet(array $rows, array $layout, array $coaMap): array
    {
        $lines   = [];
        $errors  = [];
        $skipped = [];
        $seen    = [];
        $total   = count($rows);

        for ($i = $layout['header'] + 1; $i < $total; $i++) {
            $row      = (array) $rows[$i];
            $excelRow = $i + 1;
            $code     = $this->normalizeCode($row[$layout['code']] ?? '');

            if ($code === '') {
                continue;
            }

            // Kode yang tidak ada di master tetap dilaporkan supaya tidak ada
            // saldo awal yang hilang tanpa diketahui pengguna.
            if (! isset($coaMap[$code])) {
                if (strlen($code) >= 3 && preg_match('/^[0-9][0-9A-Z._\-\/]*$/', $code) === 1) {
                    $errors[] = [
                        'row'     => $excelRow,
                        'code'    => $code,
                        'message' => 'KODE PERKIRAAN ' . $code . ' tidak terdaftar pada master perkiraan.',
                    ];
                }
                continue;
            }

            if (isset($seen[$code])) {
                $errors[] = [
                    'row'     => $excelRow,
                    'code'    => $code,
                    'message' => 'KODE PERKIRAAN ' . $code . ' muncul lebih dari sekali pada file.',
                ];
                continue;
            }
            $seen[$code] = true;

            if ($layout['saldo'] >= 0) {
                $raw   = $row[$layout['saldo']] ?? '';
                $nilai = $this->parseAmount($raw);
            } else {
                $rawDebet  = $row[$layout['debet']] ?? '';
                $rawKredit = $row[$layout['kredit']] ?? '';
                $debet     = $this->parseAmount($rawDebet);
                $kredit    = $this->parseAmount($rawKredit);
                $nilai     = ($debet === null || $kredit === null) ? null : round($debet - $kredit, 2);
                $raw       = trim((string) $rawDebet) . ' / ' . trim((string) $rawKredit);
            }

            if ($nilai === null) {
                $errors[] = [
                    'row'     => $excelRow,
                    'code'    => $code,
                    'message' => 'SALDO AWAL "' . trim((string) $raw) . '" tidak dapat dibaca sebagai angka.',
                ];
                continue;
            }

            if (abs($nilai) < 0.005) {
                $skipped[] = [
                    'row'     => $excelRow,
                    'code'    => $code,
                    'message' => 'Saldo awal 0,00 pada ' . $code . ' dilewati.',
                ];
                continue;
            }

            $lines[] = [
                'row'     => $excelRow,
                'idcoa'   => $code,
                'nmcoa'   => (string) $coaMap[$code],
                'dk'      => $nilai > 0 ? 'D' : 'K',
                'nilai'   => round(abs($nilai), 2),
                'remarks' => self::KETERANGAN_DEFAULT,
            ];
        }

        return [
            'lines'      => $lines,
            'errors'     => $errors,
            'skipped'    => $skipped,
            'total_rows' => $total,
            'sheet'      => '',
        ];
    }

    /** Normalisasi label header: hanya huruf/angka, uppercase. */
    private function normalizeLabel($value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $value)));
    }

    /** Normalisasi sel kode perkiraan menjadi string kode tanpa spasi. */
    private function normalizeCode($value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (floor($value) === $value) {
                return number_format($value, 0, '', '');
            }

            // Kode bertingkat pada sel numerik, mis. 511582.1 / 511583.01.
            $text = rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');

            return preg_match('/^[0-9]+([.][0-9]+)*$/', $text) === 1 ? $text : '';
        }

        $code = strtoupper(trim((string) $value));
        $code = preg_replace('/\s+/', '', $code);

        if ($code === '' || ! preg_match('/^[0-9][0-9A-Z._\-\/]*$/', $code)) {
            return '';
        }

        return $code;
    }

    /** Apakah sel berisi angka (numerik atau teks angka format akuntansi)? */
    private function isAmountCell($value): bool
    {
        if (is_int($value) || is_float($value)) {
            return true;
        }

        $text = str_replace(["\xc2\xa0", ' '], '', trim((string) $value));

        if ($text === '') {
            return false;
        }

        return (bool) preg_match('/^\(?-?[\d.,]+\)?$/', $text);
    }


    /**
     * Parser angka format akuntansi: "80,000,000.00", "(35,448,710,485.02)",
     * "1.234.567,89" (Indonesia), atau angka murni dari sel Excel.
     */
    private function parseAmount($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return 0.0;
        }

        $text     = str_replace(["\xc2\xa0", ' '], '', $text);
        $negative = (str_starts_with($text, '(') && str_ends_with($text, ')')) || str_starts_with($text, '-');
        $text     = trim($text, '()');
        $text     = ltrim($text, '+-');

        if ($text === '') {
            return 0.0;
        }

        if (! preg_match('/^[\d.,]+$/', $text)) {
            return null;
        }

        $commas = substr_count($text, ',');
        $dots   = substr_count($text, '.');

        if ($commas > 0 && $dots > 0) {
            // Pemisah paling kanan diasumsikan desimal.
            if (strrpos($text, ',') > strrpos($text, '.')) {
                $text = str_replace(',', '.', str_replace('.', '', $text));
            } else {
                $text = str_replace(',', '', $text);
            }
        } elseif ($commas > 0) {
            $parts = explode(',', $text);
            $text  = count($parts) === 2 && strlen($parts[1]) <= 2
                ? $parts[0] . '.' . $parts[1]
                : str_replace(',', '', $text);
        } elseif ($dots > 1) {
            $text = str_replace('.', '', $text);
        }

        if (! is_numeric($text)) {
            return null;
        }

        $number = (float) $text;

        return $negative ? -$number : $number;
    }

    /**
     * Normalisasi tanggal ke format Y-m-d; string kosong bila tidak valid.
     * Komponen jam (bila ada) dibuang sehingga tanggal jurnal selalu 00:00:00
     * sesuai tanggal saldo awal (mis. "2026-12-01 13:45:00" -> "2026-12-01").
     */
    private function normalizeDate(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        // Buang komponen waktu: "2026-12-01 13:45", "2026-12-01T13:45:00",
        // "01/12/2026 13.45.00", termasuk milidetik.
        $value = (string) preg_replace('/[T\s]+\d{1,2}[:.]\d{2}([:.]\d{2})?(\.\d+)?$/', '', $value);
        $value = trim($value);

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3])
                : '';
        }

        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1])
                : '';
        }

        return '';
    }

    /**
     * Tanggal jurnal (tanggal saldo awal) pada pukul 00:00:00.
     * Dipakai untuk tampilan & pesan, karena kolom docdate JUP disimpan
     * sebagai tanggal (Y-m-d) sehingga waktu jurnal selalu 00:00:00.
     */
    private function journalDateTime(string $docdate): string
    {
        $docdate = $this->normalizeDate($docdate);

        return $docdate === '' ? '' : $docdate . ' 00:00:00';
    }

    /** Ambil nilai POST sebagai teks yang sudah dirapikan. */
    private function postText(string $key): string
    {
        return trim((string) $this->request->getPost($key));
    }

    /**
     * Cabang default form: cabang sesi user bila terdaftar, jika tidak cabang pertama.
     *
     * @param array<int, array<string, string>> $branches
     */
    private function defaultBranch(array $branches): string
    {
        $sessionBranch = trim((string) $this->session->get('idbranchjob'));

        foreach ($branches as $branch) {
            if ($sessionBranch !== '' && (string) $branch['idbranch'] === $sessionBranch) {
                return $sessionBranch;
            }
        }

        return (string) ($branches[0]['idbranch'] ?? '');
    }

    /** Nomor bukti default yang belum dipakai: SAGL/YYMM/0001. */
    private function defaultDocno(): string
    {
        $model = $this->model();
        $base  = 'SAGL/' . date('ym') . '/';

        for ($i = 1; $i <= 9999; $i++) {
            $docno = $base . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            if (! $model->docnoExists($docno)) {
                return $docno;
            }
        }

        return 'SAGL/' . date('ymdHis');
    }

    /**
     * URL aksi halaman (base_url sudah menyertakan index.php bila perlu).
     *
     * @return array<string, string>
     */
    private function pageUrls(): array
    {
        $page = base_url(self::URI_GL);

        return [
            'page'     => $page,
            'template' => $page . '?template=1',
            'upload'   => $page . '/upload',
            'update'   => $page . '/update',
            'batal'    => $page . '/batal',
            'simpan'   => $page . '/simpan',
        ];
    }

    private function model(): M_SaldoAwalGL
    {
        if ($this->m_saldoawalgl === null) {
            $this->m_saldoawalgl = new M_SaldoAwalGL();
        }

        return $this->m_saldoawalgl;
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

    /** Rapatkan pesan error database menjadi satu baris pendek. */
    private function cleanDbMessage(string $message): string
    {
        $message = trim((string) preg_replace('/\s+/', ' ', strip_tags($message)));

        return strlen($message) > 400 ? substr($message, 0, 400) . '...' : $message;
    }

    /**
     * Unduh template import saldo awal perkiraan.
     *
     * File resmi import_gl_template.xlsx (header PERKIRAAN | NAMA PERKIRAAN |
     * LVL | SALDO AWAL) disajikan apa adanya dari folder assets, mengikuti pola
     * tombol "Unduh Template" pada halaman importdataJup. Bila file tidak ada,
     * template XLSX dengan layout kolom yang sama dibuat ulang agar menu tetap
     * dapat dipakai.
     */
    private function downloadGLTemplate()
    {
        $path = $this->templatePath();

        if ($path !== '') {
            return $this->response->download($path, null, true)->setFileName(self::TEMPLATE_NAME);
        }

        log_message('error', 'Template import GL tidak ditemukan, memakai template bawaan: {path}', ['path' => self::TEMPLATE_FILE]);

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('template_import_gl');

        $sheet->fromArray(['Perkiraan', 'Nama Perkiraan', 'Lvl', 'Saldo Awal'], null, 'A1');
        $sheet->fromArray([
            ['111102', 'KAS KECIL', 5, 80000000],
            ['213201', 'HUTANG DAGANG', 5, -1000000],
        ], null, 'A2');

        $sheet->getStyle('A1:D1')->getFont()->setBold(true);
        $sheet->getStyle('A1:D1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD9E1F2');
        $sheet->getStyle('D2:D1000')->getNumberFormat()->setFormatCode('#,##0.00;(#,##0.00)');
        $sheet->freezePane('A2');

        foreach (['A', 'B', 'C', 'D'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $petunjuk = $spreadsheet->createSheet();
        $petunjuk->setTitle('petunjuk');
        $petunjuk->fromArray([
            ['PETUNJUK IMPORT SALDO AWAL PERKIRAAN (GL)'],
            ['1. Satu baris = satu perkiraan; isi PERKIRAAN dengan kode pada master perkiraan (sc_mst.coa).'],
            ['2. SALDO AWAL diisi neto: saldo debit ditulis positif, saldo kredit ditulis negatif.'],
            ['3. Kolom LVL hanya keterangan level perkiraan dan tidak dipakai saat import.'],
            ['4. Baris bersaldo 0 dilewati otomatis dan tidak diposting.'],
            ['5. Total debit dan kredit wajib balance; bila selisih, isi PERKIRAAN LAWAN pada halaman import.'],
            ['6. Dokumen disimpan sebagai jurnal JUP pada periode tanggal saldo awal.'],
        ], null, 'A1');
        $petunjuk->getStyle('A1')->getFont()->setBold(true);
        $petunjuk->getColumnDimension('A')->setWidth(110);

        $spreadsheet->setActiveSheetIndex(0);

        $tempFile = tempnam(sys_get_temp_dir(), 'template_gl_');
        if ($tempFile === false) {
            throw new \RuntimeException('Tidak dapat membuat file template.');
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        $content = file_get_contents($tempFile);
        @unlink($tempFile);
        $spreadsheet->disconnectWorksheets();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="import_gl_template.xlsx"')
            ->setBody($content);
    }

    /** Lokasi file template resmi pada server (string kosong bila tidak ada). */
    private function templatePath(): string
    {
        foreach ([FCPATH . self::TEMPLATE_FILE, ROOTPATH . self::TEMPLATE_FILE] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }
}
