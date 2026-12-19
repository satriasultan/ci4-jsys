<?php

namespace App\Controllers\Tools;

use App\Controllers\BaseController;
use App\Models\Tools\M_RebalanceTools;

/**
 * Rebalance Tools (menu I.T.D.99)
 * ---------------------------------------------------------------------------
 * Halaman koreksi nilai persediaan per periode:
 *   - PENERIMAAN  : selaraskan nilai stok dengan dokumen asal
 *   - PENGELUARAN : hitung ulang HPP pengeluaran barang
 *   - PEMAKAIAN   : hitung ulang HPP pemakaian barang (STKOUT / PMKBRG)
 *   - PRODUKSI    : hitung ulang HPP penggunaan barang produksi (WOISSU / MR)
 *
 * Perhitungan memakai rata-rata bergerak (nilai persediaan), sama dengan
 * prosedur hitung ulang HPP. Prosedur database (WAJIB dieksekusi manual lebih
 * dahulu) tersedia di assets/sql/procedure_rebalance_persediaan.sql.
 */
class RebalanceTools extends BaseController
{
    /** URL kanonik halaman (sesuai menu I.T.D.99 di sc_mst.menuprg). */
    private const URI = 'tools/rebalancetools';

    private const KODEMENU     = 'I.T.D.99';
    private const VERSIRELEASE = 'I.T.D.99/01';

    /** Batas baris preview yang dikirim ke view (sisanya tetap dihitung). */
    private const MAX_PREVIEW_ROWS = 400;

    /* =====================================================================
     * HALAMAN UTAMA
     * ===================================================================== */
    public function index()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        $model    = new M_RebalanceTools();
        $periodes = $model->q_periode_list();

        $periode = strtoupper(trim((string) $this->request->getGet('periode')));
        if ($periode === '' && $periodes !== []) {
            $periode = (string) $periodes[0]['periode'];
        }

        $scopes = $this->request->getGet('scope');
        $scopes = is_array($scopes) ? $scopes : [];
        $scopes = $model->normalize_scopes($scopes);

        $periodeValid   = false;
        $periodeBounds  = null;
        $summary        = [];
        $preview        = [];
        $previewSummary = [];
        $previewError   = '';

        if ($periode !== '') {
            try {
                $periodeBounds = $model->periode_bounds($periode);
                $periodeValid  = true;
                $summary       = $model->q_scope_summary($periode);
            } catch (\Throwable $e) {
                $previewError = $e->getMessage();
            }
        }

        $wantPreview = $this->request->getGet('preview') !== null;

        if ($wantPreview && $periodeValid) {
            try {
                $rows    = $model->q_preview($periode, $scopes, 6000);
                $preview = array_slice($rows, 0, self::MAX_PREVIEW_ROWS);
                $previewSummary = $this->summarizePreview($rows, $scopes);
            } catch (\Throwable $e) {
                $previewError = 'Preview gagal: ' . $this->cleanDbMessage($e->getMessage());
            }
        }

        $wantKursPreview = $this->request->getGet('kurs_preview') !== null;
        $kursRows        = [];
        $kursSummary     = [];
        $kursError       = '';

        if ($wantKursPreview && $periodeValid) {
            try {
                $kursRows    = $model->q_kurs_preview($periode);
                $kursSummary = $this->summarizeKurs($kursRows);
            } catch (\Throwable $e) {
                $kursError = 'Preview kurs gagal: ' . $this->cleanDbMessage($e->getMessage());
            }
        }

        $wantJurnalPreview = $this->request->getGet('jurnal_preview') !== null;
        $jurnalSummary     = [];
        $jurnalRows        = [];
        $jurnalError       = '';

        if ($wantJurnalPreview && $periodeValid) {
            try {
                $jurnalSummary = $model->q_jurnal_summary($periode);
                $jurnalRows    = $model->q_jurnal_preview($periode, 500);
            } catch (\Throwable $e) {
                $jurnalError = 'Preview jurnal gagal: ' . $this->cleanDbMessage($e->getMessage());
            }
        }

        $data = $this->pageData(self::KODEMENU, self::VERSIRELEASE, 'Rebalance Tools');

        $data['periodes']        = $periodes;
        $data['periode']         = $periode;
        $data['periode_valid']   = $periodeValid;
        $data['periode_bounds']  = $periodeBounds;
        $data['scopes']          = $scopes;
        $data['scope_options']   = M_RebalanceTools::SCOPE_OPTIONS;
        $data['summary']         = $summary;
        $data['preview']         = $preview;
        $data['preview_summary'] = $previewSummary;
        $data['preview_error']   = $previewError;
        $data['want_preview']    = $wantPreview;
        $data['preview_limit']   = self::MAX_PREVIEW_ROWS;
        $data['procedure']       = $model->procedure_info();
        $data['post_check']      = $periodeValid ? $this->safePostCheck($model, $periode, $previewError) : null;
        $data['page_url']        = base_url(self::URI);
        $data['run_url']         = base_url(self::URI . '/run');

        $data['kurs_procedure']  = $model->procedure_kurs_info();
        $data['kurs_preview']    = $wantKursPreview;
        $data['kurs_rows']       = $kursRows;
        $data['kurs_summary']    = $kursSummary;
        $data['kurs_error']      = $kursError;
        $data['kurs_run_url']    = base_url(self::URI . '/run-kurs');

        $data['jurnal_procedure']  = $model->procedure_jurnal_info();
        $data['jurnal_preview']    = $wantJurnalPreview;
        $data['jurnal_summary']    = $jurnalSummary;
        $data['jurnal_rows']       = $jurnalRows;
        $data['jurnal_error']      = $jurnalError;
        $data['jurnal_run_url']    = base_url(self::URI . '/run-jurnal');

        return $this->template->render('tools/rebalancetools/v_rebalancetools', $data);
    }

    /* =====================================================================
     * JALANKAN KOREKSI (APPLY)
     * ===================================================================== */
    public function run()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to(base_url(self::URI));
        }

        $model = new M_RebalanceTools();

        $periode = strtoupper(trim((string) $this->request->getPost('periode')));
        $scopes  = $this->request->getPost('scope');
        $scopes  = is_array($scopes) ? $scopes : [];
        $scopes  = $model->normalize_scopes($scopes);
        $confirm = $this->request->getPost('tanggungjawab') !== null;

        $back = base_url(self::URI . '?periode=' . rawurlencode($periode)
            . '&preview=1&' . http_build_query(['scope' => $scopes]));

        if (! $confirm) {
            $this->setFlash('warning',
                'Centang pernyataan <b>saya bertanggung jawab</b> sebelum menjalankan koreksi.');
            return redirect()->to($back);
        }

        // Koreksi dapat menyentuh ribuan baris stok + jurnal: longgarkan batas waktu.
        @set_time_limit(1200);

        try {
            $result = $model->exe_rebalance($periode, $scopes, 'APPLY');
            $check  = $model->q_post_check($periode);

            $lines = [
                'Koreksi persediaan periode <b>' . esc($periode) . '</b>'
                    . ' (scope <b>' . esc(implode(', ', $scopes)) . '</b>) selesai dalam <b>'
                    . $result['elapsed_ms'] . ' ms</b>.',
                'Sisa beda nilai keluar (non-transfer): <b>'
                    . number_format($check['out']['n_beda_nilai'], 0, ',', '.') . '</b> baris,'
                    . ' beda harga: <b>' . number_format($check['out']['n_beda_harga'], 0, ',', '.') . '</b> baris,'
                    . ' selisih nilai: <b>' . number_format($check['out']['selisih'], 2, ',', '.') . '</b>.',
                'Sisa beda nilai penerimaan: <b>'
                    . number_format($check['in']['n_beda_nilai'], 0, ',', '.') . '</b> baris,'
                    . ' beda harga: <b>' . number_format($check['in']['n_beda_harga'], 0, ',', '.') . '</b> baris,'
                    . ' selisih nilai: <b>' . number_format($check['in']['selisih'], 2, ',', '.') . '</b>.',
            ];

            if (($result['notices'] ?? []) !== []) {
                $lines[] = '<b>Log prosedur:</b>';
                $lines[] = '<pre style="white-space:pre-wrap;margin:0;font-size:12px;">'
                    . esc(implode("\n", $result['notices'])) . '</pre>';
            }

            $this->setFlash('success', implode('<br>', $lines));
        } catch (\Throwable $e) {
            $this->setFlash('danger',
                'Koreksi <b>gagal</b> dan seluruh perubahan dibatalkan (rollback): <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');
        }

        return redirect()->to($back);
    }

    /* =====================================================================
     * RINGKASAN PREVIEW (dihitung di PHP dari hasil simulasi)
     * ===================================================================== */
    /* =====================================================================
     * JALANKAN PENYESUAIAN KURS PENERIMAAN (APPLY)
     * ===================================================================== */
    public function runkurs()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to(base_url(self::URI));
        }

        $model   = new M_RebalanceTools();
        $periode = strtoupper(trim((string) $this->request->getPost('periode')));
        $confirm = $this->request->getPost('tanggungjawab') !== null;
        $back    = base_url(self::URI . '?periode=' . rawurlencode($periode) . '&kurs_preview=1');

        if (! $confirm) {
            $this->setFlash('warning',
                'Centang pernyataan <b>saya bertanggung jawab</b> sebelum menyesuaikan kurs penerimaan.');
            return redirect()->to($back);
        }

        @set_time_limit(1200);

        try {
            $result = $model->exe_kurs_rebalance($periode, 'APPLY');
            $rows   = $model->q_kurs_preview($periode);
            $sum    = $this->summarizeKurs($rows);

            $lines = [
                'Penyesuaian kurs penerimaan periode <b>' . esc($periode) . '</b> selesai dalam <b>'
                    . $result['elapsed_ms'] . ' ms</b>.',
                'Dokumen LPB valas: <b>' . number_format((int) $sum['dokumen'], 0, ',', '.') . '</b>,'
                    . ' perlu koreksi: <b>' . number_format((int) $sum['beda'], 0, ',', '.') . '</b>,'
                    . ' sesuai: <b>' . number_format((int) $sum['sesuai'], 0, ',', '.') . '</b>,'
                    . ' tanpa kurs: <b>' . number_format((int) $sum['tanpa_kurs'], 0, ',', '.') . '</b>,'
                    . ' tanpa transaksi: <b>' . number_format((int) $sum['tanpa_dt'], 0, ',', '.') . '</b>.',
                'Sisa selisih nilai IDR (hasil preview ulang): <b>'
                    . number_format((float) $sum['selisih'], 2, ',', '.') . '</b>.',
                '<b>Langkah berikutnya:</b> jalankan <b>Koreksi Nilai Persediaan (HPP)</b> pada periode yang sama'
                    . ' (scope PENERIMAAN + PEMAKAIAN + PRODUKSI + PENGELUARAN) agar HPP turunan,'
                    . ' stkblc_avgcost dan snapshot final ikut menyesuaikan.',
            ];

            if (($result['notices'] ?? []) !== []) {
                $lines[] = '<b>Log prosedur kurs:</b>';
                $lines[] = '<pre style="white-space:pre-wrap;margin:0;font-size:12px;">'
                    . esc(implode("\n", $result['notices'])) . '</pre>';
            }

            $this->setFlash('success', implode('<br>', $lines));
        } catch (\Throwable $e) {
            $this->setFlash('danger',
                'Penyesuaian kurs <b>gagal</b> dan seluruh perubahan dibatalkan (rollback): <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');
        }

        return redirect()->to($back);
    }

    /* =====================================================================
     * JALANKAN HITUNG ULANG JURNAL BUKU BESAR PERIODE (APPLY)
     * ===================================================================== */
    public function runjurnal()
    {
        if (! $this->session->get('nama')) {
            return redirect()->to(base_url('/'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->to(base_url(self::URI));
        }

        $model   = new M_RebalanceTools();
        $periode = strtoupper(trim((string) $this->request->getPost('periode')));
        $confirm = $this->request->getPost('tanggungjawab') !== null;
        $back    = base_url(self::URI . '?periode=' . rawurlencode($periode) . '&jurnal_preview=1');

        if (! $confirm) {
            $this->setFlash('warning',
                'Centang pernyataan <b>saya bertanggung jawab</b> sebelum menghitung ulang jurnal periode.');
            return redirect()->to($back);
        }

        @set_time_limit(1800);

        try {
            $result = $model->exe_jurnal_rebalance($periode, 'APPLY');
            $sum    = $model->q_jurnal_summary($periode);

            $lines = [
                'Hitung ulang jurnal buku besar periode <b>' . esc($periode) . '</b> selesai dalam <b>'
                    . $result['elapsed_ms'] . ' ms</b>.',
                'Target: <b>' . number_format((int) $sum['target_dt'], 0, ',', '.') . '</b> baris transaction_dt, '
                    . '<b>' . number_format((int) $sum['target_jv'], 0, ',', '.') . '</b> dokumen JVGENL.',
                'Hasil POSTED: <b>' . number_format((int) $sum['hd_posted'], 0, ',', '.') . '</b> header / <b>'
                    . number_format((int) $sum['dt_posted'], 0, ',', '.') . '</b> detail. '
                    . 'Debet <b>' . number_format((float) $sum['debet'], 2, ',', '.') . '</b>, '
                    . 'kredit <b>' . number_format((float) $sum['kredit'], 2, ',', '.') . '</b>, '
                    . 'selisih <b>' . number_format((float) $sum['selisih'], 2, ',', '.') . '</b>.',
                'Sisa masalah: belum posting <b>' . (int) $sum['belum'] . '</b>, '
                    . 'JVGENL belum <b>' . (int) $sum['jv_belum'] . '</b>, '
                    . 'tidak seimbang <b>' . (int) $sum['tidak_seimbang'] . '</b>, '
                    . 'hd beda <b>' . (int) $sum['hd_beda'] . '</b>, '
                    . 'status beda <b>' . (int) $sum['status_beda'] . '</b>, '
                    . 'duplikat <b>' . (int) $sum['duplikat'] . '</b>, '
                    . 'orphan <b>' . (int) $sum['orphan'] . '</b>.',
            ];

            if (($result['notices'] ?? []) !== []) {
                $lines[] = '<b>Log prosedur jurnal:</b>';
                $lines[] = '<pre style="white-space:pre-wrap;margin:0;font-size:12px;">'
                    . esc(implode("\n", $result['notices'])) . '</pre>';
            }

            $this->setFlash(((int) $sum['masalah']) > 0 ? 'warning' : 'success', implode('<br>', $lines));
        } catch (\Throwable $e) {
            $this->setFlash('danger',
                'Hitung ulang jurnal <b>gagal</b> dan seluruh perubahan dibatalkan (rollback): <b>'
                . esc($this->cleanDbMessage($e->getMessage())) . '</b>');
        }

        return redirect()->to($back);
    }

    /* =====================================================================
     * RINGKASAN PREVIEW KURS PENERIMAAN
     * ===================================================================== */
    private function summarizeKurs(array $rows): array
    {
        $sum = [
            'dokumen'    => count($rows),
            'beda'       => 0,
            'sesuai'     => 0,
            'tanpa_kurs' => 0,
            'tanpa_dt'   => 0,
            'nilai_lama' => 0.0,
            'nilai_baru' => 0.0,
            'selisih'    => 0.0,
        ];

        foreach ($rows as $row) {
            $status = (string) ($row['status_aksi'] ?? '');

            if ($status === 'BEDA_KURS') {
                $sum['beda']++;
                $sum['nilai_lama'] += (float) ($row['total_dt_lama'] ?? 0);
                $sum['nilai_baru'] += (float) ($row['total_baru'] ?? 0);
                $sum['selisih']    += (float) ($row['selisih_nilai'] ?? 0);
            } elseif ($status === 'SESUAI') {
                $sum['sesuai']++;
            } elseif ($status === 'TANPA_KURS') {
                $sum['tanpa_kurs']++;
            } elseif ($status === 'TANPA_TRANSAKSI_DT') {
                $sum['tanpa_dt']++;
            }
        }

        return $sum;
    }

    private function summarizePreview(array $rows, array $scopes): array
    {
        $all = in_array('ALL', $scopes, true);

        $sum = [
            'total_baris'  => 0,
            'baris_scope'  => 0,
            'beda'         => 0,
            'sesuai'       => 0,
            'dilewati'     => 0,
            'nilai_lama'   => 0.0,
            'nilai_baru'   => 0.0,
            'selisih'      => 0.0,
            'per_kategori' => [],
            'per_status'   => [],
        ];

        foreach ($rows as $row) {
            $kategori = (string) ($row['kategori'] ?? '');
            $status   = (string) ($row['status_aksi'] ?? '');

            $sum['total_baris']++;
            $sum['per_status'][$status] = ($sum['per_status'][$status] ?? 0) + 1;

            if ($kategori === 'TRANSFER') {
                continue;
            }

            if (! $all && ! in_array($kategori, $scopes, true)) {
                continue;
            }

            $sum['baris_scope']++;

            if (! isset($sum['per_kategori'][$kategori])) {
                $sum['per_kategori'][$kategori] = [
                    'baris' => 0, 'beda' => 0, 'sesuai' => 0, 'dilewati' => 0, 'selisih' => 0.0,
                ];
            }

            $sum['per_kategori'][$kategori]['baris']++;

            if ($status === 'BEDA_HPP' || $status === 'BEDA_PENERIMAAN') {
                $sum['beda']++;
                $sum['per_kategori'][$kategori]['beda']++;

                $sum['nilai_lama'] += (float) ($row['nilai_lama'] ?? 0);
                $sum['nilai_baru'] += (float) ($row['nilai_baru'] ?? 0);
                $sum['selisih']    += (float) ($row['selisih'] ?? 0);
                $sum['per_kategori'][$kategori]['selisih'] += (float) ($row['selisih'] ?? 0);
            } elseif ($status === 'SESUAI') {
                $sum['sesuai']++;
                $sum['per_kategori'][$kategori]['sesuai']++;
            } else {
                $sum['dilewati']++;
                $sum['per_kategori'][$kategori]['dilewati']++;
            }
        }

        ksort($sum['per_kategori']);
        ksort($sum['per_status']);

        return $sum;
    }

    /* =====================================================================
     * VERIFIKASI NILAI (dibungkus agar halaman tidak 500 bila query gagal)
     * ===================================================================== */
    private function safePostCheck(M_RebalanceTools $model, string $periode, string &$error): ?array
    {
        try {
            return $model->q_post_check($periode);
        } catch (\Throwable $e) {
            $error = 'Verifikasi nilai gagal: ' . $this->cleanDbMessage($e->getMessage());

            return null;
        }
    }

    /* =====================================================================
     * DATA STANDAR HEADER HALAMAN (breadcrumb, versi menu, hak akses)
     * ===================================================================== */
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

        return $message !== '' ? $message : 'Terjadi kesalahan yang tidak diketahui.';
    }
}
