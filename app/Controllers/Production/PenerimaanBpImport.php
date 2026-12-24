<?php

namespace App\Controllers\Production;

use App\Controllers\BaseController;

class PenerimaanBpImport extends BaseController
{
    private const MENU = 'I.R.A.9';
    private const STG_MST = 'sc_im.penerimaanbp_mst_imp';
    private const STG_DTL = 'sc_im.penerimaanbp_dtl_imp';

    public function index()
    {
        $nama = trim((string) $this->session->get('nama'));
        $role = trim((string) $this->session->get('roleid'));

        if (!$this->importPermission($role)) {
            return redirect()->to(base_url('production/trans/penerimaanbp'))
                ->with('error', 'Anda tidak memiliki hak input Penerimaan Barang Produksi.');
        }

        $data = array();
        $data['title'] = 'Import Penerimaan Barang Produksi';
        $data['kodemenu'] = self::MENU;
        $data['nama'] = $nama;

        $versirelease = 'I.R.A.9/01';
        $releasedate = date('2025-04-12 00:00:00');
        $data['version'] = $this->fiky_version->version(self::MENU, $versirelease, $releasedate, $nama);
        $x = $this->fiky_menu->menus(self::MENU, $versirelease, $releasedate);
        $data['x'] = $x['rows'];
        $data['y'] = $x['res'];
        $data['t'] = $x['xn'];
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, self::MENU)->getRowArray();

        $data['periodeTutup'] = $this->periodClosed();
        $data['stagingReady'] = $this->stagingReady();

        $staging = array('headers' => array(), 'details' => array());
        if ($data['stagingReady']) {
            $staging = $this->loadStaging($nama);
        }

        $data['headers'] = $staging['headers'];
        $data['details'] = $staging['details'];
        $data['canFinal'] = $data['stagingReady'] && !empty($staging['headers']) && !$data['periodeTutup'];
        $data['templateFile'] = 'template_import_penerimaanbp.xlsx';

        $msg = '';
        $success = $this->session->getFlashdata('success');
        $error = $this->session->getFlashdata('error');
        if (!empty($success)) {
            $msg .= '<div class="alert alert-success">' . esc((string) $success) . '</div>';
        }
        if (!empty($error)) {
            $msg .= '<div class="alert alert-danger">' . esc((string) $error) . '</div>';
        }
        $data['message'] = $msg;
        $data['importErrors'] = $this->session->getFlashdata('pbp_import_errors');
        $data['importSkipped'] = $this->session->getFlashdata('pbp_import_skipped');
        $data['importErrors'] = is_array($data['importErrors']) ? $data['importErrors'] : array();
        $data['importSkipped'] = is_array($data['importSkipped']) ? $data['importSkipped'] : array();

        return $this->template->render('production/penerimaanbp/v_import_penerimaanbp', $data);
    }

    private function importPermission(string $role): bool
    {
        $akses = $this->m_role->detail_user_akses($role, self::MENU)->getRowArray();

        return !empty($akses) && trim((string) ($akses['a_input'] ?? '')) === 't';
    }

    private function loginDate(): string
    {
        $d = trim((string) $this->session->get('logindate'));

        if ($d !== '' && strtotime($d) !== false) {
            return date('Y-m-d', strtotime($d));
        }

        return date('Y-m-d');
    }

    private function periodClosed(): bool
    {
        $periode = date('ym', strtotime($this->loginDate()));
        $row = $this->m_production->q_cek_periode($periode)->getRowArray();

        return !empty($row) && strtoupper(trim((string) ($row['flagproses'] ?? ''))) === 'TUTUP';
    }

    private function stagingReady(): bool
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = ? AND table_name IN (?,?)',
            array('sc_im', 'penerimaanbp_mst_imp', 'penerimaanbp_dtl_imp')
        )->getRowArray();

        return (int) ($row['n'] ?? 0) === 2;
    }

    private function batch(): array
    {
        $b = $this->session->get('pbp_import_batch');

        return is_array($b) ? $b : array();
    }

    private function setBatch(array $batch): void
    {
        if (empty($batch['batch'])) {
            $this->session->remove('pbp_import_batch');
            return;
        }

        $this->session->set('pbp_import_batch', $batch);
    }

    private function loadStaging(string $nama): array
    {
        $batch = (string) ($this->batch()['batch'] ?? '');
        if ($batch === '') {
            return array('headers' => array(), 'details' => array());
        }

        $headers = $this->db->query(
            'SELECT BTRIM(docno) AS docno, docdate, BTRIM(cabang) AS cabang,
                    BTRIM(pemohon) AS pemohon, BTRIM(idlocation) AS idlocation,
                    BTRIM(nmlocation) AS nmlocation, BTRIM(tabno) AS tabno,
                    BTRIM(woeno) AS woeno, BTRIM(wono) AS wono, BTRIM(bomno) AS bomno,
                    COALESCE(desc_bom, \'\') AS desc_bom, BTRIM(idbarang_jadi) AS idbarang_jadi,
                    COALESCE(nmbarang_jadi, \'\') AS nmbarang_jadi, COALESCE(buildfor,0) AS buildfor,
                    COALESCE(ttlprice,0) AS ttlprice, BTRIM(buildunit) AS buildunit,
                    BTRIM(batchno) AS batchno, BTRIM(bagian) AS bagian, BTRIM(docref) AS docref,
                    BTRIM(status) AS status, COALESCE(keterangan, \'\') AS keterangan
               FROM sc_im.penerimaanbp_mst_imp
              WHERE batch_import = ? AND COALESCE(inputby,\'\') = ?
              ORDER BY docno',
            array($batch, $nama)
        )->getResultArray();

        $details = $this->db->query(
            'SELECT BTRIM(docno) AS docno, COALESCE(idurut_view,0) AS idurut_view,
                    COALESCE(source_row,0) AS source_row, BTRIM(doctype_detail) AS doctype_detail,
                    BTRIM(idbarang) AS idbarang, COALESCE(nmbarang,\'\') AS nmbarang,
                    BTRIM(unit) AS unit, COALESCE(qty,0) AS qty, COALESCE(harga,0) AS harga,
                    COALESCE(nilai,0) AS nilai, BTRIM(COALESCE(spec,\'\')) AS spec,
                    BTRIM(COALESCE(issub,\'\')) AS issub, COALESCE(description,\'\') AS description,
                    BTRIM(status) AS status
               FROM sc_im.penerimaanbp_dtl_imp
              WHERE batch_import = ? AND COALESCE(inputby,\'\') = ?
              ORDER BY docno, COALESCE(idurut_view,0), id',
            array($batch, $nama)
        )->getResultArray();

        return array('headers' => $headers, 'details' => $details);
    }

    private function purgeStaging(string $nama): void
    {
        $this->db->query('DELETE FROM sc_im.penerimaanbp_dtl_imp WHERE COALESCE(inputby,\'\') = ?', array($nama));
        $this->db->query('DELETE FROM sc_im.penerimaanbp_mst_imp WHERE COALESCE(inputby,\'\') = ?', array($nama));
    }


    public function upload()
    {
        $nama = trim((string) $this->session->get('nama'));
        $role = trim((string) $this->session->get('roleid'));
        $back = base_url('production/trans/import_penerimaanbp');

        if (!$this->importPermission($role)) {
            return redirect()->to($back)->with('error', 'Anda tidak memiliki hak input Penerimaan Barang Produksi.');
        }
        if ($this->periodClosed()) {
            return redirect()->to($back)->with('error', 'Periode login sudah TUTUP. Import tidak dapat dilakukan.');
        }
        if (!$this->stagingReady()) {
            return redirect()->to($back)->with('error', 'Tabel staging import belum tersedia. Jalankan penerimaanbp_patch_import01.sql terlebih dahulu.');
        }

        $file = $this->request->getFile('file_import');
        if (!$file || !$file->isValid()) {
            return redirect()->to($back)->with('error', 'File tidak valid atau tidak ditemukan.');
        }

        $ext = strtolower((string) $file->getExtension());
        if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
            return redirect()->to($back)->with('error', 'Format file harus XLSX, XLS, atau CSV.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to($back)->with('error', 'Ukuran file maksimal 10 MB.');
        }

        $uploadPath = WRITEPATH . 'uploads/import_penerimaanbp/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
            return redirect()->to($back)->with('error', 'Folder upload tidak dapat dibuat.');
        }

        $safe = preg_replace('/[^A-Za-z0-9_-]/', '_', $nama !== '' ? $nama : 'user');
        $newName = 'pbp_' . $safe . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;

        try {
            $file->move($uploadPath, $newName);
        } catch (\Throwable $e) {
            return redirect()->to($back)->with('error', 'File gagal diunggah: ' . $e->getMessage());
        }

        $path = $uploadPath . $newName;

        try {
            $rows = $this->readRows($path, $ext);
            $parsed = $this->parseRows($rows, $nama);
        } catch (\Throwable $e) {
            @unlink($path);
            return redirect()->to($back)->with('error', 'File gagal dibaca: ' . $e->getMessage());
        }
        @unlink($path);

        if (!empty($parsed['errors'])) {
            return redirect()->to($back)
                ->with('error', 'Upload dibatalkan: ' . count($parsed['errors']) . ' baris belum valid.')
                ->with('pbp_import_errors', $parsed['errors'])
                ->with('pbp_import_skipped', $parsed['skipped']);
        }
        if (empty($parsed['docs'])) {
            return redirect()->to($back)
                ->with('error', 'Tidak ada dokumen valid pada file.')
                ->with('pbp_import_skipped', $parsed['skipped']);
        }

        try {
            $docs = $this->assignDocnos($parsed['docs']);
            $checked = $this->crosscheck($docs, true);
        } catch (\Throwable $e) {
            return redirect()->to($back)->with('error', 'Validasi gagal: ' . $e->getMessage());
        }
        $skippedAll = array_merge(($parsed['skipped'] ?? array()), ($checked['skipped'] ?? array()));

        if (!empty($checked['errors'])) {
            return redirect()->to($back)
                ->with('error', 'Upload dibatalkan: ' . count($checked['errors']) . ' temuan validasi.')
                ->with('pbp_import_errors', $checked['errors'])
                ->with('pbp_import_skipped', $skippedAll);
        }
        if (empty($checked['docs'])) {
            return redirect()->to($back)
                ->with('error', 'Tidak ada dokumen yang lolos validasi.')
                ->with('pbp_import_skipped', $skippedAll);
        }

        $batch = 'pbp_' . date('YmdHis') . '_' . bin2hex(random_bytes(4));
        $now = date('Y-m-d H:i:s');
        $db = $this->db;
        $db->transBegin();

        try {
            $this->purgeStaging($nama);
            $this->writeStaging($checked['docs'], $nama, $batch, $now);
            $chkHdr = $db->query('SELECT COUNT(*) AS n FROM sc_im.penerimaanbp_mst_imp WHERE batch_import = ?', array($batch))->getRowArray();
            if ((int) ($chkHdr['n'] ?? 0) !== count($checked['docs'])) { throw new \RuntimeException('Jumlah header staging tidak sesuai.'); }
            $expDtl = 0; foreach ($checked['docs'] as $d) { $expDtl += count($d['details'] ?? array()); }
            $chkDtl = $db->query('SELECT COUNT(*) AS n FROM sc_im.penerimaanbp_dtl_imp WHERE batch_import = ?', array($batch))->getRowArray();
            if ((int) ($chkDtl['n'] ?? 0) !== $expDtl) { throw new \RuntimeException('Jumlah detail staging tidak sesuai.'); }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Data staging gagal disimpan.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to($back)->with('error', 'Staging gagal disimpan: ' . $e->getMessage());
        }

        $this->setBatch(array('batch' => $batch, 'docs' => array_keys($checked['docs'])));
        $resp = redirect()->to($back)->with('success', 'Upload berhasil: ' . count($checked['docs']) . ' dokumen masuk staging.');
        if (!empty($skippedAll)) { $resp->with('pbp_import_skipped', $skippedAll); }
        return $resp;
    }


    public function cancel()
    {
        $nama = trim((string) $this->session->get('nama'));
        $back = base_url('production/trans/import_penerimaanbp');
        $batch = $this->batch();

        if (!empty($batch['batch'])) {
            $this->db->query('DELETE FROM sc_im.penerimaanbp_dtl_imp WHERE batch_import = ? AND COALESCE(inputby,\'\') = ?', array($batch['batch'], $nama));
            $this->db->query('DELETE FROM sc_im.penerimaanbp_mst_imp WHERE batch_import = ? AND COALESCE(inputby,\'\') = ?', array($batch['batch'], $nama));
        }

        $this->setBatch(array());
        return redirect()->to($back)->with('success', 'Staging import dibatalkan.');
    }


    public function finalize()
    {
        $nama = trim((string) $this->session->get('nama'));
        $role = trim((string) $this->session->get('roleid'));
        $back = base_url('production/trans/import_penerimaanbp');

        if (!$this->importPermission($role)) {
            return redirect()->to($back)->with('error', 'Anda tidak memiliki hak input Penerimaan Barang Produksi.');
        }
        if ($this->periodClosed()) {
            return redirect()->to($back)->with('error', 'Periode login sudah TUTUP. Simpan final dibatalkan.');
        }
        if (!$this->stagingReady()) {
            return redirect()->to($back)->with('error', 'Tabel staging import belum tersedia.');
        }

        $staging = $this->loadStaging($nama);
        if (empty($staging['headers'])) {
            return redirect()->to($back)->with('error', 'Tidak ada data staging untuk disimpan final.');
        }

        $docs = $this->docsFromStaging($staging['headers'], $staging['details']);
        try {
            $checked = $this->crosscheck($docs, false);
        } catch (\Throwable $e) {
            return redirect()->to($back)->with('error', 'Validasi final gagal: ' . $e->getMessage());
        }

        if (!empty($checked['errors'])) {
            return redirect()->to($back)
                ->with('error', 'Simpan final dibatalkan: ' . count($checked['errors']) . ' temuan validasi.')
                ->with('pbp_import_errors', $checked['errors']);
        }

        if (empty($checked['docs'])) {
            return redirect()->to($back)
                ->with('error', 'Tidak ada dokumen valid untuk disimpan final.')
                ->with('pbp_import_skipped', $skippedAll);
        }

        $ok = array();
        $fail = array();

        foreach ($checked['docs'] as $docno => $doc) {
            try {
                $this->finalizeDoc($doc, $nama);
                $ok[] = $docno;
            } catch (\Throwable $e) {
                $fail[] = $docno . ': ' . $e->getMessage();
            }
        }

        if (!empty($ok)) {
            $batch = (string) ($this->batch()['batch'] ?? '');
            foreach (array_chunk($ok, 100) as $chunk) {
                $in = implode(',', array_fill(0, count($chunk), '?'));
                $this->db->query('DELETE FROM sc_im.penerimaanbp_dtl_imp WHERE batch_import = ? AND BTRIM(docno) IN (' . $in . ')', array_merge(array($batch), $chunk));
                $this->db->query('DELETE FROM sc_im.penerimaanbp_mst_imp WHERE batch_import = ? AND BTRIM(docno) IN (' . $in . ')', array_merge(array($batch), $chunk));
            }
        }

        $remain = $this->loadStaging($nama);
        if (empty($remain['headers'])) {
            $this->setBatch(array());
        }

        if (!empty($fail)) {
            return redirect()->to($back)->with('error', 'Sebagian dokumen gagal final: ' . implode(' | ', array_slice($fail, 0, 5)));
        }

        return redirect()->to($back)->with('success', 'Simpan final berhasil: ' . count($ok) . ' dokumen.');
    }


    private function readRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $rows = array();
            $handle = fopen($path, 'r');
            if ($handle === false) { return array(); }
            $first = fgets($handle);
            $delimiter = (strpos((string) $first, ';') !== false && strpos((string) $first, ',') === false) ? ';' : ',';
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (isset($data[0]) && is_string($data[0])) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
                }
                $rows[] = $data;
            }
            fclose($handle);
            return $rows;
        }

        if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            throw new \RuntimeException('Library PhpSpreadsheet tidak tersedia.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $fallback = array();
        foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
            $rows = $sheet->toArray(null, true, true, false);
            if ($index === 0) { $fallback = $rows; }
            foreach (array_slice($rows, 0, 10) as $row) {
                $judul = array();
                foreach ((array) $row as $cell) { $judul[] = $this->normHeader($cell); }
                if (in_array('NOBUKTI', $judul, true) && in_array('KODEITEM', $judul, true)) { return $rows; }
            }
        }

        return $fallback;
    }

    private function normHeader($value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $value)));
    }

    private function columnMap(): array
    {
        return array(
            'NOBUKTI' => 'docno', 'NOMORBUKTI' => 'docno', 'TANGGAL' => 'tanggal', 'TGL' => 'tanggal', 'TANGGALDOKUMEN' => 'tanggal',
            'NOWOE' => 'woeno', 'NOMORWOE' => 'woeno', 'WOE' => 'woeno',
            'NOWO' => 'wono', 'NOMORWO' => 'wono', 'WO' => 'wono', 'WORKORDER' => 'wono',
            'NOBOM' => 'bomno', 'NOMORBOM' => 'bomno', 'BOM' => 'bomno',
            'BARANGJADI' => 'idbarang_jadi', 'KODEBARANGJADI' => 'idbarang_jadi', 'IDBARANGJADI' => 'idbarang_jadi',
            'NAMABARANGJADI' => 'nmbarang_jadi',
            'KODEGDG' => 'kode_gdg', 'KODEGUDANG' => 'kode_gdg', 'GUDANG' => 'kode_gdg',
            'BAGIAN' => 'bagian', 'NOTERIMABAGIAN' => 'tabno', 'TABNO' => 'tabno',
            'NOBATCH' => 'batchno', 'NOMORBATCH' => 'batchno', 'BATCHREFF' => 'batchno',
            'KETERANGANHEADER' => 'keterangan_header',
            'SUB' => 'issub', 'SUBTF' => 'issub', 'ISSUB' => 'issub', 'SUBSTITUTE' => 'issub',
            'KODEITEM' => 'idbarang', 'KODEBARANG' => 'idbarang', 'IDBARANG' => 'idbarang',
            'NAMAITEM' => 'nmbarang', 'NAMABARANG' => 'nmbarang',
            'QTY' => 'qty', 'QUANTITY' => 'qty',
            'SATUAN' => 'unit', 'UNIT' => 'unit',
            'HARGA' => 'harga',
            'KETERANGANDETAIL' => 'description', 'KETERANGAN' => 'description',
        );
    }


    private function parseRows(array $rows, string $nama): array
    {
        $errors = array();
        $docIssues = array();
        if (empty($rows)) {
            return array('docs' => array(), 'errors' => array(array('row' => 0, 'docno' => '', 'message' => 'File kosong.')), 'skipped' => array());
        }

        $map = $this->columnMap();
        $headerIndex = null;
        $headerCells = array();
        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $cells = array_map(array($this, 'normHeader'), (array) $row);
            if (in_array('NOBUKTI', $cells, true) && in_array('KODEITEM', $cells, true)) {
                $headerIndex = $idx; $headerCells = $cells; break;
            }
        }
        if ($headerIndex === null) {
            return array('docs' => array(), 'errors' => array(array('row' => 1, 'docno' => '', 'message' => 'Baris header NO.BUKTI dan KODE ITEM tidak ditemukan. Gunakan template import.')), 'skipped' => array());
        }

        $index = array();
        foreach ($headerCells as $i => $label) {
            if (isset($map[$label]) && !isset($index[$map[$label]])) { $index[$map[$label]] = $i; }
        }
        $wajib = array('tanggal' => 'TANGGAL', 'wono' => 'NO.WO', 'bomno' => 'NO.BOM', 'idbarang_jadi' => 'BARANG JADI', 'kode_gdg' => 'KODE GDG', 'idbarang' => 'KODE ITEM', 'qty' => 'QTY');
        $missing = array();
        foreach ($wajib as $key => $label) { if (!array_key_exists($key, $index)) { $missing[] = $label; } }
        if (!empty($missing)) {
            return array('docs' => array(), 'errors' => array(array('row' => $headerIndex + 1, 'docno' => '', 'message' => 'Kolom wajib tidak ditemukan: ' . implode(', ', $missing))), 'skipped' => array());
        }

        $login = $this->loginDate();
        $docs = array();

        foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
            $row = (array) $row;
            $excelRow = $headerIndex + 2 + $offset;
            $isEmpty = true;
            foreach ($index as $col) { if (trim((string) ($row[$col] ?? '')) !== '') { $isEmpty = false; break; } }
            if ($isEmpty) { continue; }

            $cell = static function (string $key) use ($row, $index) { return isset($index[$key]) ? trim((string) ($row[$index[$key]] ?? '')) : ''; };
            $docnoRaw = strtoupper($cell('docno'));
            $wono = strtoupper($cell('wono'));
            $woeno = strtoupper($cell('woeno'));
            $bomno = strtoupper($cell('bomno'));
            $jadi = strtoupper($cell('idbarang_jadi'));
            $gdg = strtoupper($cell('kode_gdg'));
            $tglRaw = $cell('tanggal');
        $tgl = $tglRaw === '' ? '' : ($this->parseDate($tglRaw) ?? '');
            $subRaw = $cell('issub');
            $sub = $this->normalizeSub($subRaw);
            $idbarang = strtoupper($cell('idbarang'));
            $qtyRaw = $cell('qty');
            $qty = $this->parseAmount($qtyRaw);
            $harga = $this->parseAmount($cell('harga'));
            $bagian = strtoupper($cell('bagian'));
            $batchno = strtoupper($cell('batchno'));

            if ($docnoRaw === '' && $wono === '' && $idbarang === '') { continue; }
            $docKey = $docnoRaw !== '' ? 'DOC|' . $docnoRaw : 'AUTO|' . $wono . '|' . $bomno . '|' . $jadi . '|' . $tgl . '|' . $gdg;
            $issues = array();
            if ($tgl === '') { $issues[] = 'TANGGAL tidak valid. Gunakan DD/MM/YYYY.'; }
            if ($qtyRaw === '') { $issues[] = 'QTY wajib diisi.'; } elseif ($qty <= 0) { $issues[] = 'QTY harus lebih besar dari 0.'; }
            if ($sub === '') { $issues[] = 'SUB harus T atau F.'; }
            if ($idbarang === '') { $issues[] = 'KODE ITEM wajib diisi.'; }
            if ($docnoRaw !== '' && !preg_match('/\d$/', $docnoRaw)) { $issues[] = 'NO.BUKTI harus diakhiri angka.'; }
            if (strlen($docnoRaw) > 30) { $issues[] = 'NO.BUKTI maksimal 30 karakter.'; }

            $headerBag = array('docno' => $docnoRaw, 'docdate' => $tgl, 'woeno' => $woeno, 'wono' => $wono, 'bomno' => $bomno,
                'idbarang_jadi' => $jadi, 'nmbarang_jadi' => strtoupper($cell('nmbarang_jadi')), 'kode_gdg' => $gdg, 'bagian' => $bagian,
                'tabno' => strtoupper($cell('tabno')), 'batchno' => $batchno, 'keterangan_header' => strtoupper($cell('keterangan_header')), 'source_row' => $excelRow, 'auto' => ($docnoRaw === ''));

            if (!isset($docs[$docKey])) {
                $docs[$docKey] = array_merge($headerBag, array('details' => array()));
            } else {
                foreach (array('docdate', 'woeno', 'wono', 'bomno', 'idbarang_jadi', 'kode_gdg', 'bagian', 'batchno') as $f) {
                    if ((string) $docs[$docKey][$f] !== (string) $headerBag[$f]) { $issues[] = 'Isian header berbeda untuk dokumen yang sama.'; break; }
                }
            }

            if (!empty($issues)) {
                foreach ($issues as $msg) { $docIssues[$docKey][] = array('row' => $excelRow, 'docno' => $docnoRaw, 'message' => $msg); }
                continue;
            }

            $docs[$docKey]['details'][] = array('row' => $excelRow, 'issub' => $sub, 'idbarang' => $idbarang, 'nmbarang' => strtoupper($cell('nmbarang')),
                'unit' => strtoupper($cell('unit')), 'qty' => round($qty, 4), 'harga' => round($harga, 2), 'description' => strtoupper($cell('description')));
        }

        $skipped = array();
        foreach ($docIssues as $docKey => $issues) {
            unset($docs[$docKey]);
            $pesan = array();
            foreach ($issues as $it) { $pesan[$it['message']] = true; }
            $skipped[] = array('docno' => $issues[0]['docno'], 'row' => $issues[0]['row'], 'message' => implode(' | ', array_keys($pesan)));
        }
        if (empty($docs) && empty($errors)) { $errors[] = array('row' => $headerIndex + 2, 'docno' => '', 'message' => 'Tidak ada baris data.'); }

        return array('docs' => $docs, 'errors' => $errors, 'skipped' => $skipped);
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') { return null; }
        if (is_numeric($value) && (float) $value > 0 && (float) $value < 100000 && class_exists('\\PhpOffice\\PhpSpreadsheet\\Shared\\Date')) {
            try { return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d'); } catch (\Throwable $e) { return null; }
        }
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]) : null;
        }
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]) : null;
        }
        return null;
    }


    private function parseAmount($value): float
    {
        if (is_int($value) || is_float($value)) { return (float) $value; }
        $v = trim((string) $value);
        if ($v === '') { return 0.0; }
        $neg = strpos($v, '-') === 0;
        $v = str_replace(array(' ', '( ', ')', '(', ')'), '', $v);
        $v = preg_replace('/[^0-9,.\-]/', '', $v);
        if ($v === '' || $v === '-') { return 0.0; }
        $c = substr_count($v, ','); $d = substr_count($v, '.');
        if ($c > 0 && $d > 0) {
            $v = strrpos($v, ',') > strrpos($v, '.') ? str_replace(array('.', ','), array('', '.'), $v) : str_replace(',', '', $v);
        } elseif ($c > 0) {
            $v = $c > 1 ? str_replace(',', '', $v) : str_replace(',', '.', $v);
        } elseif ($d > 1) { $v = str_replace('.', '', $v); }
        $num = is_numeric($v) ? (float) $v : 0.0;
        return $neg ? -$num : $num;
    }

    private function normalizeSub(string $v): string
    {
        $v = strtoupper(trim($v));
        if ($v === '') { return 'F'; }
        if (in_array($v, array('F', '0', 'N', 'NO', 'BOM'), true)) { return 'F'; }
        if (in_array($v, array('T', '1', 'Y', 'YES', 'SUB'), true)) { return 'T'; }
        return '';
    }

    private function assignDocnos(array $docs): array
    {
        $prefix = 'PBP';
        try { $row = $this->db->table('sc_mst.konfigurasi_umum')->select('penerimaanbarangprod')->get()->getRowArray(); if (!empty($row['penerimaanbarangprod'])) { $prefix = trim((string) $row['penerimaanbarangprod']); } } catch (\Throwable $e) { }
        $login = $this->loginDate();
        $out = array(); $used = array();
        foreach ($docs as $doc) {
            $docno = strtoupper(trim((string) ($doc['docno'] ?? '')));
            $tgl = trim((string) ($doc['docdate'] ?? ''));
            if ($docno === '') {
                $ym = date('ym', strtotime($tgl !== '' ? $tgl : $login));
                $docno = $this->nextDocno($prefix, $ym, $this->resolveCabang($doc), $used);
            }
            if (isset($out[$docno])) { throw new \RuntimeException('Dokumen ganda dalam file: ' . $docno); }
            $used[$docno] = true; $doc['docno'] = $docno; $out[$docno] = $doc;
        }
        return $out;
    }

    private function resolveCabang(array $doc): string
    {
        $wono = trim((string) ($doc['wono'] ?? '')); $woeno = trim((string) ($doc['woeno'] ?? '')); $bomno = trim((string) ($doc['bomno'] ?? ''));
        if ($woeno !== '') { $r = $this->db->query('SELECT BTRIM(cabang) AS cabang FROM sc_trx.woe WHERE BTRIM(docno)=? LIMIT 1', array($woeno))->getRowArray(); if (!empty($r['cabang'])) { return trim((string) $r['cabang']); } }
        if ($wono !== '' && $bomno !== '') { $r = $this->db->query('SELECT BTRIM(cabang) AS cabang FROM sc_trx.workingorder_bom_mst WHERE BTRIM(docref)=? AND BTRIM(docno)=? LIMIT 1', array($wono, $bomno))->getRowArray(); if (!empty($r['cabang'])) { return trim((string) $r['cabang']); } }
        if ($wono !== '') { $r = $this->db->query('SELECT BTRIM(cabang) AS cabang FROM sc_trx.workingorder_mst WHERE BTRIM(docno)=? LIMIT 1', array($wono))->getRowArray(); if (!empty($r['cabang'])) { return trim((string) $r['cabang']); } }
        return '';
    }

    private function branchSuffix(string $cabang): string
    {
        if ($cabang === '') { return ''; }
        $r = $this->db->query('SELECT BTRIM(nmbranch) AS nmbranch FROM sc_mst.branchjob WHERE BTRIM(idbranch)=? LIMIT 1', array($cabang))->getRowArray();
        $key = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) ($r['nmbranch'] ?? ''))));
        $map = array('PTJATIMTAMANSTEELMFG' => 'PT', 'PT' => 'PT', 'PLANTI' => 'PA', 'PLANT1' => 'PA', 'PLANTII' => 'PB', 'PLANT2' => 'PB');
        return $map[$key] ?? '';
    }

    private function docnoExists(string $docno, bool $includeStaging = true): bool
    {
        if ($docno === '') { return true; }
        $sql = 'SELECT 1 AS ada FROM (SELECT docno FROM sc_trx.penerimaanbp_mst WHERE BTRIM(docno)=? UNION ALL SELECT docno FROM sc_tmp.penerimaanbp_mst WHERE BTRIM(docno)=?';
        $bind = array($docno, $docno);
        if ($includeStaging && $this->stagingReady()) { $sql .= ' UNION ALL SELECT docno FROM sc_im.penerimaanbp_mst_imp WHERE BTRIM(docno)=?'; $bind[] = $docno; }
        $sql .= ') x LIMIT 1';
        try { return !empty($this->db->query($sql, $bind)->getRowArray()); } catch (\Throwable $e) { return false; }
    }

    private function nextDocno(string $prefix, string $ym, string $cabang, array $used): string
    {
        $suffix = $this->branchSuffix($cabang); $like = $prefix . '/' . $ym . '/' . $suffix; $next = 1;
        $r = $this->db->query('SELECT BTRIM(docno) AS docno FROM sc_trx.penerimaanbp_mst WHERE BTRIM(docno) LIKE ? ORDER BY BTRIM(docno) DESC LIMIT 1', array($like . '%'))->getRowArray();
        if (!empty($r['docno']) && preg_match('/(\d+)$/', trim((string) $r['docno']), $m)) { $next = (int) $m[1] + 1; }
        $cand = $like . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        while (isset($used[$cand]) || $this->docnoExists($cand, false)) { $next++; $cand = $like . str_pad((string) $next, 4, '0', STR_PAD_LEFT); }
        return $cand;
    }


    private function firstRow(string $sql, array $bind): array
    {
        try { $r = $this->db->query($sql, $bind)->getRowArray(); return is_array($r) ? $r : array(); } catch (\Throwable $e) { return array(); }
    }

    private function crosscheck(array $docs, bool $checkStaging = true): array
    {
        $out = array(); $errors = array(); $skipped = array();
        foreach ($docs as $key => $doc) {
            $docno = strtoupper(trim((string) ($doc['docno'] ?? '')));
            $date = trim((string) ($doc['docdate'] ?? ''));
            $wono = strtoupper(trim((string) ($doc['wono'] ?? '')));
            $bomno = strtoupper(trim((string) ($doc['bomno'] ?? '')));
            $woeno = strtoupper(trim((string) ($doc['woeno'] ?? '')));
            $jadi = strtoupper(trim((string) ($doc['idbarang_jadi'] ?? '')));
            $gdg = strtoupper(trim((string) ($doc['kode_gdg'] ?? '')));
            $issues = array();

            if ($docno === '') { $issues[] = 'NO.BUKTI kosong.'; }
            if ($date === '') { $issues[] = 'TANGGAL tidak valid.'; }
            if ($wono === '') { $issues[] = 'NO.WO wajib diisi.'; }
            if ($bomno === '') { $issues[] = 'NO.BOM wajib diisi.'; }
            if ($gdg === '') { $issues[] = 'KODE GDG wajib diisi.'; }

            $wo = $this->firstRow('SELECT BTRIM(docno) AS docno, UPPER(BTRIM(status)) AS status, BTRIM(cabang) AS cabang FROM sc_trx.workingorder_mst WHERE BTRIM(docno)=? LIMIT 1', array($wono));
            if (empty($wo)) { $issues[] = 'NO.WO ' . $wono . ' tidak ditemukan.'; }
            elseif (($wo['status'] ?? '') === 'A') { $issues[] = 'WO ' . $wono . ' sudah COMPLETED.'; }
            elseif (($wo['status'] ?? '') !== 'F') { $issues[] = 'WO ' . $wono . ' harus FINAL (F).'; }

            $bom = $this->firstRow('SELECT BTRIM(docno) AS docno, BTRIM(docref) AS docref, UPPER(BTRIM(status)) AS status, BTRIM(cabang) AS cabang, BTRIM(idbarang_jadi) AS idbarang_jadi, COALESCE(buildfor,0) AS buildfor, BTRIM(buildunit) AS buildunit, COALESCE(desc_bom,\'\') AS desc_bom FROM sc_trx.workingorder_bom_mst WHERE BTRIM(docref)=? AND BTRIM(docno)=? LIMIT 1', array($wono, $bomno));
            if (empty($bom)) { $issues[] = 'NO.BOM ' . $bomno . ' tidak ditemukan untuk WO ' . $wono . '.'; }
            elseif (($bom['status'] ?? '') !== 'F') { $issues[] = 'BOM ' . $bomno . ' harus FINAL (F).'; }

            $branch = trim((string) ($wo['cabang'] ?? ''));
            if ($branch === '') { $branch = trim((string) ($bom['cabang'] ?? '')); }
            $bomJadi = strtoupper(trim((string) ($bom['idbarang_jadi'] ?? '')));
            if ($jadi === '') { $jadi = $bomJadi; }
            if ($bomJadi !== '' && $jadi !== '' && $jadi !== $bomJadi) { $issues[] = 'BARANG JADI tidak sesuai BOM (' . $bomJadi . ').'; }

            $woe = array();
            if ($woeno !== '') {
                $woe = $this->firstRow('SELECT BTRIM(docno) AS docno, UPPER(BTRIM(status)) AS status, BTRIM(wono) AS wono, BTRIM(bomno) AS bomno, BTRIM(idbarang_jadi) AS idbarang_jadi, COALESCE(buildfor,0) AS buildfor, BTRIM(bagian) AS bagian, BTRIM(cabang) AS cabang FROM sc_trx.woe WHERE BTRIM(docno)=? LIMIT 1', array($woeno));
                if (empty($woe)) { $issues[] = 'NO.WOE ' . $woeno . ' tidak ditemukan.'; }
                elseif (($woe['status'] ?? '') !== 'F') { $issues[] = 'WOE ' . $woeno . ' harus FINAL (F).'; }
                else {
                    if (($woe['wono'] ?? '') !== '' && ($woe['wono'] ?? '') !== $wono) { $issues[] = 'NO.WO tidak sesuai WOE.'; }
                    if (($woe['bomno'] ?? '') !== '' && ($woe['bomno'] ?? '') !== $bomno) { $issues[] = 'NO.BOM tidak sesuai WOE.'; }
                    if (($woe['idbarang_jadi'] ?? '') !== '' && $jadi !== '' && ($woe['idbarang_jadi'] ?? '') !== $jadi) { $issues[] = 'BARANG JADI tidak sesuai WOE.'; }
                }
            }

            $loc = $this->firstRow('SELECT BTRIM(idlocation) AS idlocation, BTRIM(COALESCE(nmlocation,\'\')) AS nmlocation, BTRIM(COALESCE(idbranchjob,\'\')) AS idbranchjob FROM sc_mst.mlocation WHERE BTRIM(idlocation)=? LIMIT 1', array($gdg));
            if (empty($loc)) { $issues[] = 'KODE GDG ' . $gdg . ' tidak ditemukan.'; }
            elseif ($branch !== '' && trim((string) ($loc['idbranchjob'] ?? '')) !== '' && substr(trim((string) $loc['idbranchjob']), 0, 2) !== substr($branch, 0, 2)) { $issues[] = 'Gudang bukan milik cabang WO.'; }

            $bagian = strtoupper(trim((string) ($doc['bagian'] ?? '')));
            if ($bagian === '') { $bagian = strtoupper(trim((string) ($woe['bagian'] ?? ''))); }
            if ($bagian === '') { $issues[] = 'BAGIAN wajib diisi atau tersedia pada WOE.'; }

            $details = is_array($doc['details'] ?? null) ? $doc['details'] : array();
            if (empty($details)) { $issues[] = 'Dokumen tidak memiliki detail.'; }
            $codes = array();
            foreach ($details as $d) { $codes[] = strtoupper(trim((string) ($d['idbarang'] ?? ''))); }
            $codes = array_values(array_unique(array_filter($codes)));
            $itemMap = array(); $bomDtl = array();
            if (!empty($codes)) {
                $in = implode(',', array_fill(0, count($codes), '?'));
                foreach ($this->db->query('SELECT BTRIM(idbarang) AS idbarang, BTRIM(COALESCE(nmbarang,\'\')) AS nmbarang, BTRIM(COALESCE(unit,\'\')) AS unit FROM sc_mst.mbarang WHERE BTRIM(idbarang) IN (' . $in . ')', $codes)->getResultArray() as $r) { $itemMap[$r['idbarang']] = $r; }
                foreach ($this->db->query('SELECT BTRIM(idbarang) AS idbarang, BTRIM(COALESCE(nmbarang,\'\')) AS nmbarang, BTRIM(COALESCE(unit,\'\')) AS unit, COALESCE(qty,0) AS qty, COALESCE(standartcost,0) AS standartcost, COALESCE(newcost,0) AS newcost FROM sc_trx.workingorder_bom_dtl WHERE BTRIM(docref)=? AND BTRIM(docno)=? AND BTRIM(idbarang) IN (' . $in . ')', array_merge(array($wono, $bomno), $codes))->getResultArray() as $r) { $bomDtl[$r['idbarang']] = $r; }
            }


            $line = 0; $sum = 0; $dup = array();
            foreach ($details as $i => $d) {
                $line++;
                $id = strtoupper(trim((string) ($d['idbarang'] ?? '')));
                $sub = $this->normalizeSub((string) ($d['issub'] ?? 'F'));
                if ($sub === '') { $issues[] = 'Baris ' . $line . ': SUB harus T atau F.'; $sub = 'F'; }
                if ($id === '') { $issues[] = 'Baris ' . $line . ': KODE ITEM kosong.'; continue; }
                $item = $itemMap[$id] ?? null;
                if ($item === null) { $issues[] = 'Baris ' . $line . ': item ' . $id . ' tidak ada di master barang.'; continue; }
                $bomRow = $bomDtl[$id] ?? null;
                if ($sub === 'F' && $bomRow === null) { $issues[] = 'Baris ' . $line . ': item ' . $id . ' tidak ada pada BOM ' . $bomno . '.'; continue; }
                $unit = strtoupper(trim((string) ($d['unit'] ?? '')));
                $itemUnit = strtoupper(trim((string) ($item['unit'] ?? '')));
                if ($unit === '') { $unit = $itemUnit; }
                elseif ($itemUnit !== '' && $unit !== $itemUnit) { $issues[] = 'Baris ' . $line . ': satuan tidak sesuai master (' . $itemUnit . ').'; continue; }
                $qty = (float) ($d['qty'] ?? 0);
                if ($qty <= 0) { $issues[] = 'Baris ' . $line . ': QTY harus lebih besar dari 0.'; continue; }
                $harga = (float) ($d['harga'] ?? 0);
                if ($harga <= 0 && $bomRow !== null) {
                    $harga = (float) ($bomRow['newcost'] ?? 0);
                    if ($harga <= 0) { $harga = (float) ($bomRow['standartcost'] ?? 0); }
                }
                if ($harga < 0) { $issues[] = 'Baris ' . $line . ': HARGA tidak boleh negatif.'; continue; }
                $nm = strtoupper(trim((string) ($d['nmbarang'] ?? '')));
                if ($nm === '') { $nm = strtoupper(trim((string) ($bomRow['nmbarang'] ?? ($item['nmbarang'] ?? '')))); }
                $ket = strtoupper(trim((string) ($d['description'] ?? '')));
                $key2 = $id . '|' . $unit . '|' . $ket;
                if (isset($dup[$key2])) { $issues[] = 'Baris ' . $line . ': item + satuan + keterangan duplikat.'; continue; }
                $dup[$key2] = true;
                $nilai = round($qty * $harga, 2); $sum += $nilai;
                $details[$i] = array('row' => (int) ($d['row'] ?? 0), 'issub' => $sub, 'idbarang' => $id, 'nmbarang' => $nm, 'unit' => $unit, 'qty' => $qty, 'harga' => $harga, 'nilai' => $nilai, 'description' => $ket);
            }

            if ($docno !== '' && !preg_match('/\d$/', $docno)) { $issues[] = 'NO.BUKTI harus diakhiri angka.'; }
            if ($checkStaging && $docno !== '' && $this->docnoExists($docno, true)) { $issues[] = 'Nomor dokumen ' . $docno . ' sudah dipakai.'; }

            if ($date !== '') {
                $periode = date('ym', strtotime($date));
                $prow = $this->m_production->q_cek_periode($periode)->getRowArray();
                if (!empty($prow) && strtoupper(trim((string) ($prow['flagproses'] ?? ''))) === 'TUTUP') { $issues[] = 'Periode ' . $periode . ' sudah TUTUP.'; }
            }

            if (!empty($issues)) {
                $skipped[] = array('docno' => $docno, 'row' => (int) ($doc['source_row'] ?? 0), 'message' => implode(' | ', array_values(array_unique($issues))));
                continue;
            }

            $doc['docno'] = $docno; $doc['docdate'] = $date; $doc['cabang'] = $branch; $doc['nmlocation'] = trim((string) ($loc['nmlocation'] ?? ''));
            $doc['bagian'] = $bagian; $doc['idbarang_jadi'] = $jadi;
            $doc['nmbarang_jadi'] = strtoupper(trim((string) ($doc['nmbarang_jadi'] ?? '')));
            if ($doc['nmbarang_jadi'] === '' && isset($itemMap[$jadi])) { $doc['nmbarang_jadi'] = strtoupper(trim((string) ($itemMap[$jadi]['nmbarang'] ?? ''))); }
            $doc['buildfor'] = (float) ($bom['buildfor'] ?? 0); $doc['buildunit'] = trim((string) ($bom['buildunit'] ?? '')); $doc['desc_bom'] = (string) ($bom['desc_bom'] ?? '');
            $doc['docref'] = $woeno !== '' ? $woeno : $wono; $doc['ttlprice'] = $sum; $doc['details'] = $details; $doc['status'] = 'E';
            $out[$docno] = $doc;
        }

        return array('docs' => $out, 'errors' => $errors, 'skipped' => $skipped);
    }


    private function writeStaging(array $docs, string $nama, string $batch, string $now): void
    {
        $hdr = array(); $dtl = array();
        foreach ($docs as $doc) {
            $hdr[] = array('batch_import' => $batch, 'docno' => $doc['docno'], 'docdate' => $doc['docdate'], 'cabang' => $doc['cabang'], 'pemohon' => $doc['pemohon'] ?? $nama,
                'idlocation' => $doc['kode_gdg'], 'nmlocation' => $doc['nmlocation'] ?? '', 'tabno' => $doc['tabno'] ?? '', 'woeno' => $doc['woeno'] ?? '', 'wono' => $doc['wono'] ?? '',
                'bomno' => $doc['bomno'] ?? '', 'desc_bom' => $doc['desc_bom'] ?? '', 'idbarang_jadi' => $doc['idbarang_jadi'] ?? '', 'nmbarang_jadi' => $doc['nmbarang_jadi'] ?? '',
                'buildfor' => (float) ($doc['buildfor'] ?? 0), 'ttlprice' => (float) ($doc['ttlprice'] ?? 0), 'buildunit' => $doc['buildunit'] ?? '', 'batchno' => $doc['batchno'] ?? '',
                'bagian' => $doc['bagian'] ?? '', 'docref' => $doc['docref'] ?? '', 'status' => 'E', 'keterangan' => $doc['keterangan_header'] ?? '',
                'source_row' => (int) ($doc['source_row'] ?? 0), 'inputby' => $nama, 'inputdate' => $now);
            $line = 0;
            foreach (($doc['details'] ?? array()) as $d) {
                $line++;
                $dtl[] = array('batch_import' => $batch, 'docno' => $doc['docno'], 'idurut_view' => $line, 'source_row' => (int) ($d['row'] ?? 0),
                    'doctype_detail' => 'MATERIAL', 'idbarang' => $d['idbarang'], 'nmbarang' => $d['nmbarang'] ?? '', 'unit' => $d['unit'] ?? '',
                    'qty' => (float) ($d['qty'] ?? 0), 'harga' => (float) ($d['harga'] ?? 0), 'nilai' => (float) ($d['nilai'] ?? 0), 'spec' => '',
                    'issub' => $d['issub'] ?? 'F', 'description' => $d['description'] ?? '', 'status' => 'E', 'inputby' => $nama, 'inputdate' => $now);
            }
        }
        foreach (array_chunk($hdr, 100) as $chunk) { $this->db->table(self::STG_MST)->insertBatch($chunk); }
        foreach (array_chunk($dtl, 200) as $chunk) { $this->db->table(self::STG_DTL)->insertBatch($chunk); }
    }

    private function docsFromStaging(array $headers, array $details): array
    {
        $byDoc = array();
        foreach ($details as $d) { $byDoc[trim((string) $d['docno'])][] = $d; }
        $out = array();
        foreach ($headers as $h) {
            $docno = trim((string) ($h['docno'] ?? ''));
            if ($docno === '') { continue; }
            $h['details'] = $byDoc[$docno] ?? array();
            $h['kode_gdg'] = $h['idlocation'] ?? '';
            $h['source_row'] = 0;
            $out[$docno] = $h;
        }
        return $out;
    }


    private function finalizeDoc(array $doc, string $nama): void
    {
        $docno = strtoupper(trim((string) ($doc['docno'] ?? '')));
        $date = trim((string) ($doc['docdate'] ?? ''));
        $wono = strtoupper(trim((string) ($doc['wono'] ?? '')));
        if ($docno === '' || $date === '') { throw new \RuntimeException('Nomor atau tanggal dokumen kosong.'); }
        $wo = $this->firstRow('SELECT UPPER(BTRIM(status)) AS status FROM sc_trx.workingorder_mst WHERE BTRIM(docno)=? LIMIT 1', array($wono));
        if (empty($wo)) { throw new \RuntimeException('WO ' . $wono . ' tidak ditemukan.'); }
        if (($wo['status'] ?? '') === 'A') { throw new \RuntimeException('WO ' . $wono . ' sudah COMPLETED.'); }
        if (($wo['status'] ?? '') !== 'F') { throw new \RuntimeException('WO ' . $wono . ' bukan FINAL.'); }
        if ($this->docnoExists($docno, false)) { throw new \RuntimeException('Nomor dokumen ' . $docno . ' sudah ada pada transaksi/draft.'); }

        $db = $this->db; $db->transBegin();
        try {
            $exists = $db->table('sc_tmp.penerimaanbp_mst')->where('docno', $docno)->countAllResults();
            if ($exists > 0) { throw new \RuntimeException('Draft dengan nomor ' . $docno . ' sudah ada.'); }
            $now = date('Y-m-d H:i:s'); $ttl = 0.0; $rows = array(); $line = 0;
            foreach (($doc['details'] ?? array()) as $d) {
                $line++; $id = strtoupper(trim((string) ($d['idbarang'] ?? ''))); $qty = (float) ($d['qty'] ?? 0); $harga = (float) ($d['harga'] ?? 0); $nilai = round($qty * $harga, 2); $ttl += $nilai;
                $rows[] = array('docno' => $docno, 'doctype_detail' => 'MATERIAL', 'cabang' => $doc['cabang'] ?? '', 'docref' => $doc['docref'] ?? '', 'pemohon' => strtoupper($nama),
                    'docdate' => $date, 'idbarang' => $id, 'nmbarang' => $d['nmbarang'] ?? '', 'description' => $d['description'] ?? '', 'qty' => $qty, 'unit' => $d['unit'] ?? '',
                    'nilai' => $nilai, 'harga' => $harga, 'spec' => '', 'issub' => $d['issub'] ?? 'F', 'status' => 'E', 'inputby' => $nama, 'inputdate' => $now,
                    'uniqueid' => hash('sha256', 'PBPIMPORT|' . $docno . '|' . $line . '|' . $nama . '|' . $now));
            }
            if (empty($rows)) { throw new \RuntimeException('Detail kosong.'); }
            $insHeader = $db->table('sc_tmp.penerimaanbp_mst')->insert(array('docno' => $docno, 'doctype' => 'penerimaanbp', 'cabang' => $doc['cabang'] ?? '', 'pemohon' => strtoupper($nama),
                'docdate' => $date, 'idlocation' => $doc['idlocation'] ?? ($doc['kode_gdg'] ?? ''), 'nmlocation' => $doc['nmlocation'] ?? '', 'tabno' => $doc['tabno'] ?? '',
                'woeno' => $doc['woeno'] ?? '', 'wono' => $wono, 'bomno' => $doc['bomno'] ?? '', 'desc_bom' => $doc['desc_bom'] ?? '',
                'idbarang_jadi' => $doc['idbarang_jadi'] ?? '', 'nmbarang_jadi' => $doc['nmbarang_jadi'] ?? '', 'buildfor' => (float) ($doc['buildfor'] ?? 0),
                'ttlprice' => $ttl, 'buildunit' => $doc['buildunit'] ?? '', 'batchno' => $doc['batchno'] ?? '', 'bagian' => $doc['bagian'] ?? '',
                'docref' => $doc['docref'] ?? '', 'status' => 'E', 'keterangan' => $doc['keterangan'] ?? '', 'inputby' => $nama, 'inputdate' => $now));
            if ($insHeader === false) { throw new \RuntimeException('Header draft gagal disimpan.'); }
            foreach (array_chunk($rows, 200) as $chunk) {
                if ($db->table('sc_tmp.penerimaanbp_dtl')->insertBatch($chunk) === false) { throw new \RuntimeException('Detail draft gagal disimpan.'); }
            }
            $aff = $db->table('sc_tmp.penerimaanbp_mst')->where('docno', $docno)->where('status', 'E')->update(array('ttlprice' => $ttl, 'status' => 'F', 'updateby' => $nama, 'updatedate' => $now));
            if ($aff === false) { throw new \RuntimeException('Status draft gagal diubah menjadi FINAL.'); }
            $trx = $this->firstRow('SELECT UPPER(BTRIM(status)) AS status FROM sc_trx.penerimaanbp_mst WHERE BTRIM(docno)=? LIMIT 1', array($docno));
            if (empty($trx) || ($trx['status'] ?? '') !== 'F') { throw new \RuntimeException('Trigger posting tidak menghasilkan dokumen final.'); }
            $db->transCommit();
        } catch (\Throwable $e) { $db->transRollback(); throw $e; }
    }


    public function template()
    {
        $fileName = 'template_import_penerimaanbp.xlsx';
        try {
            if (!class_exists('\\PhpOffice\\PhpSpreadsheet\\Spreadsheet')) { throw new \RuntimeException('PhpSpreadsheet tidak tersedia.'); }
            return $this->downloadXlsx($fileName);
        } catch (\Throwable $e) {
            $csv = 'template_import_penerimaanbp.csv';
            return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename=' . chr(34) . $csv . chr(34))
                ->setBody($this->templateCsv());
        }
    }

    private function templateSpec(): array
    {
        return array(
            'NO.BUKTI' => array('wajib' => false, 'format' => 'text', 'width' => 20, 'tip' => 'Boleh kosong, nomor dibuat otomatis.'),
            'TANGGAL' => array('wajib' => true, 'format' => 'date', 'width' => 14, 'tip' => 'Wajib. Format DD/MM/YYYY.'),
            'NO.WOE' => array('wajib' => false, 'format' => 'text', 'width' => 20, 'tip' => 'Opsional; bila diisi harus WOE FINAL dan sesuai WO/BOM.'),
            'NO.WO' => array('wajib' => true, 'format' => 'text', 'width' => 20, 'tip' => 'Wajib. WO harus FINAL (F).'),
            'NO.BOM' => array('wajib' => true, 'format' => 'text', 'width' => 20, 'tip' => 'Wajib. BOM harus milik WO dan FINAL.'),
            'BARANG JADI' => array('wajib' => true, 'format' => 'text', 'width' => 20, 'tip' => 'Wajib. Harus sesuai BOM/WOE.'),
            'NAMA BARANG JADI' => array('wajib' => false, 'format' => 'text', 'width' => 26, 'tip' => 'Opsional.'),
            'KODE GDG' => array('wajib' => true, 'format' => 'text', 'width' => 12, 'tip' => 'Wajib. Gudang tujuan.'),
            'BAGIAN' => array('wajib' => true, 'format' => 'text', 'width' => 12, 'tip' => 'Wajib, boleh kosong bila WOE memiliki bagian.'),
            'NO. TERIMA BAGIAN' => array('wajib' => false, 'format' => 'text', 'width' => 18, 'tip' => 'Opsional.'),
            'NO. BATCH' => array('wajib' => false, 'format' => 'text', 'width' => 18, 'tip' => 'Opsional.'),
            'KETERANGAN HEADER' => array('wajib' => false, 'format' => 'text', 'width' => 24, 'tip' => 'Opsional.'),
            'SUB (T/F)' => array('wajib' => false, 'format' => 'text', 'width' => 10, 'tip' => 'T = substitute, F = BOM item. Default F.'),
            'KODE ITEM' => array('wajib' => true, 'format' => 'text', 'width' => 20, 'tip' => 'Wajib. Item BOM/substitute.'),
            'NAMA ITEM' => array('wajib' => false, 'format' => 'text', 'width' => 28, 'tip' => 'Opsional.'),
            'QTY' => array('wajib' => true, 'format' => 'number', 'width' => 12, 'tip' => 'Wajib, lebih besar dari 0.'),
            'SATUAN' => array('wajib' => false, 'format' => 'text', 'width' => 10, 'tip' => 'Opsional; default satuan master.'),
            'HARGA' => array('wajib' => false, 'format' => 'number', 'width' => 14, 'tip' => 'Opsional; bila 0 memakai standart cost.'),
            'KETERANGAN DETAIL' => array('wajib' => false, 'format' => 'text', 'width' => 26, 'tip' => 'Opsional.'),
        );
    }


    private function buildTemplateXlsx()
    {
        $spec = $this->templateSpec();
        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh = $ss->getActiveSheet(); $sh->setTitle('Template PBP');
        $col = 1; $text = array(); $num = array(); $date = array(); $subCol = ''; $qtyCol = '';
        foreach ($spec as $label => $m) {
            $l = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $sh->setCellValueExplicit($l . '1', $label, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->getColumnDimension($l)->setWidth((float) ($m['width'] ?? 18));
            $sh->getStyle($l . '1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB(!empty($m['wajib']) ? 'FFC00000' : 'FF00B050');
            $f = $m['format'] ?? 'text';
            if ($f === 'date') { $date[] = $l; } elseif ($f === 'number') { $num[] = $l; } else { $text[] = $l; }
            if ($label === 'SUB (T/F)') { $subCol = $l; }
            if ($label === 'QTY') { $qtyCol = $l; }
            $col++;
        }
        $last = $sh->getHighestColumn(); $rng = 'A1:' . $last . '1';
        $sh->getStyle($rng)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sh->getStyle($rng)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sh->getStyle($rng)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setARGB('FFB7B7B7');
        $sh->getRowDimension(1)->setRowHeight(34);
        foreach ($text as $l) { $sh->getStyle($l . '2:' . $l . '1000')->getNumberFormat()->setFormatCode('@'); }
        foreach ($date as $l) { $sh->getStyle($l . '2:' . $l . '1000')->getNumberFormat()->setFormatCode('DD/MM/YYYY'); }
        foreach ($num as $l) { $sh->getStyle($l . '2:' . $l . '1000')->getNumberFormat()->setFormatCode('#,##0.####'); }
        $sh->freezePane('A2'); $sh->setAutoFilter($rng);
        if ($subCol !== '') { $dv = new \PhpOffice\PhpSpreadsheet\Cell\DataValidation(); $dv->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST); $dv->setFormula1(chr(34) . 'T,F' . chr(34)); $dv->setAllowBlank(true); $dv->setShowDropDown(true); $sh->setDataValidation($subCol . '2:' . $subCol . '1000', $dv); }
        if ($qtyCol !== '') { $dv2 = new \PhpOffice\PhpSpreadsheet\Cell\DataValidation(); $dv2->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_DECIMAL); $dv2->setOperator(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::OPERATOR_GREATERTHAN); $dv2->setFormula1('0'); $dv2->setAllowBlank(true); $sh->setDataValidation($qtyCol . '2:' . $qtyCol . '1000', $dv2); }
        $help = $ss->createSheet(); $help->setTitle('Petunjuk'); $help->mergeCells('A1:D1'); $help->setCellValue('A1', 'PETUNJUK IMPORT PENERIMAAN BARANG PRODUKSI');
        $help->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FFFFFFFF'); $help->getStyle('A1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F4E78');
        $help->setCellValue('A3', 'MERAH = WAJIB'); $help->getStyle('A3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFC00000'); $help->getStyle('A3')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $help->setCellValue('B3', 'HIJAU = OPSIONAL'); $help->getStyle('B3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF00B050'); $help->getStyle('B3')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $row = 5; $help->fromArray(array('Kolom', 'Status', 'Keterangan'), null, 'A' . $row); $help->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true); $row++;
        foreach ($spec as $label => $m) { $help->setCellValue('A' . $row, $label); $help->setCellValue('B' . $row, !empty($m['wajib']) ? 'WAJIB' : 'OPSIONAL'); $help->setCellValue('C' . $row, $m['tip'] ?? ''); $row++; }
        $row++; $help->setCellValue('A' . $row, 'Catatan: satu baris Excel = satu detail. SUB T = substitute, F = BOM item. Jangan ubah nama header.');
        $help->getColumnDimension('A')->setWidth(24); $help->getColumnDimension('B')->setWidth(14); $help->getColumnDimension('C')->setWidth(90); $help->freezePane('A6');
        $ex = $ss->createSheet(); $ex->setTitle('Contoh PBP'); $ex->mergeCells('A1:S1'); $ex->setCellValue('A1', 'CONTOH PENGISIAN - JANGAN DIUPLOAD SEBAGAI DATA'); $ex->getStyle('A1')->getFont()->setBold(true);
        $ex->fromArray(array_keys($this->templateSpec()), null, 'A3');
        $ex->fromArray(array('PBP/2612/PT0001', date('d/m/Y'), 'WE2/2612/PA0042', 'WO2/2612/PA0042', 'BM2/2612/PT0020', 'BLB-GGA-160B3L3', 'BILLET WIP 2 SMNB3H-1-LVS160', '16903', '10505', '', 'BATCH-PBP-CONTOH', 'CONTOH HEADER', 'F', 'BLB-GGA-160B3L1', 'BILLET WIP SMNB3H-1-LVS160', '100', 'KG', '11101.92', 'CONTOH BOM ITEM - HAPUS SEBELUM UPLOAD'), null, 'A4');
        $ex->fromArray(array('PBP/2612/PT0001', date('d/m/Y'), 'WE2/2612/PA0042', 'WO2/2612/PA0042', 'BM2/2612/PT0020', 'BLB-GGA-160B3L3', 'BILLET WIP 2 SMNB3H-1-LVS160', '16903', '10505', '', 'BATCH-PBP-CONTOH', 'CONTOH HEADER', 'T', '01030200000Z12', 'WIP - S55S1', '1', 'KG', '12805.318', 'CONTOH SUBSTITUTE - HAPUS SEBELUM UPLOAD'), null, 'A5');
        $ex->getStyle('A3:S3')->getFont()->setBold(true); $ex->getStyle('A4:S5')->getFont()->setItalic(true); foreach (range('A', 'S') as $c) { $ex->getColumnDimension($c)->setWidth(18); } $ex->freezePane('A4');
        $ss->setActiveSheetIndex(0); return $ss;
    }

    private function downloadXlsx(string $fileName)
    {
        $ss = $this->buildTemplateXlsx(); $tmp = tempnam(sys_get_temp_dir(), 'template_pbp_');
        if ($tmp === false) { throw new \RuntimeException('Gagal membuat file template.'); }
        try { $w = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss); $w->save($tmp); $body = file_get_contents($tmp); } finally { @unlink($tmp); $ss->disconnectWorksheets(); }
        if ($body === false) { throw new \RuntimeException('Gagal membaca file template.'); }
        return $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->setHeader('Content-Disposition', 'attachment; filename=' . chr(34) . $fileName . chr(34))->setBody($body);
    }

    private function templateCsv(): string
    {
        $fh = fopen('php://temp', 'r+'); fputcsv($fh, array_keys($this->templateSpec()), ','); rewind($fh); $out = (string) stream_get_contents($fh); fclose($fh); return $out;
    }
}

