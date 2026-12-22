<?php

namespace App\Controllers\Tools;

use App\Controllers\BaseController;

/**
 * Proses Tutup Bulan (Accounting Closing) - REVISI
 * ---------------------------------------------------------------------------
 * Satu halaman, empat langkah:
 *   STEP 1 Pilih periode (bulan + tahun)  -> status OPEN/CLOSED, periode tetangga
 *   STEP 2 Validasi & preview             -> checklist + ringkasan laba/rugi
 *   STEP 3 Preview jurnal penutup         -> per COA + baris 331201
 *   STEP 4 Eksekusi closing (atomic)      -> jurnal penutup POSTED, periode CLOSED,
 *                                            laporan rekonsiliasi saldo awal
 *
 * Sumber jurnal ERP (diverifikasi dari database aktual):
 *   sc_trx.transaction_hd / transaction_dt  = layer transaksi operasional;
 *       trigger sc_trx.fn_transaction_accounting() memposting ke jurnal.
 *   sc_trx.jurnal_hd / sc_trx.jurnal_dt     = GENERAL LEDGER (Trial Balance,
 *       Buku Besar, Neraca Saldo, Laba Rugi membaca tabel ini).
 *   => Jurnal penutup disimpan pada sc_trx.jurnal_hd / sc_trx.jurnal_dt
 *      memakai journal_type 'CLSPER' (sudah terdaftar di sc_mst.journal_type)
 *      dan reversal 'JVREVS'. Tidak membuat tabel jurnal baru.
 *
 * Saldo awal periode berikutnya:
 *   Seluruh laporan ERP menghitung saldo awal secara kumulatif dari jurnal
 *   POSTED sebelum tanggal awal (lihat Report::buildQueryNeracaSaldo()).
 *   Karena jurnal penutup bertanggal akhir periode, saldo akun neraca dan
 *   COA 331201 otomatis menjadi saldo awal bulan berikutnya. TIDAK dibuat
 *   jurnal carry forward tambahan (mencegah laba/rugi dihitung dua kali).
 *
 * Trigger database yang diperhatikan (diverifikasi dari DB aktual):
 *   sc_trx.fn_validate_jurnal_detail_status -> detail baru wajib DRAFT selama
 *       header DRAFT; posting dilakukan dengan UPDATE status header.
 *   sc_trx.fn_sync_jurnal_dt_status  -> menurunkan status POSTED ke detail.
 *   sc_trx.fn_sync_jurnal_hd         -> menghitung total debet/kredit header.
 *   sc_trx.fn_prevent_duplicate_jurnal_dt -> menolak baris detail duplikat.
 *   sc_trx.fn_guard_closed_period_jurnal  -> menolak jurnal bertanggal periode
 *       CLOSED (karena itu reopen dilakukan sebelum posting reversal).
 */
class Closing extends BaseController
{
    private $kodemenu     = 'I.T.C.1';
    private $versirelease = 'I.T.C.1/01';

    /** COA akumulasi laba/rugi tahun berjalan */
    private $coaLabaRugi = '331201';

    private $jurnalClosing  = 'CLSPER';
    private $jurnalReversal = 'JVREVS';
    private $doctypeClosing = 'CLOSING';
    private $refDoctype     = 'CLOSEPERIOD';

    /* =====================================================================
     * HALAMAN PROSES TUTUP BULAN
     * ===================================================================== */
    public function index()
    {
        $data['title'] = "Proses Tutup Bulan";

        $dtlbranch = $this->m_global->q_branch()->getRowArray();
        $branch    = isset($dtlbranch['branch']) ? $dtlbranch['branch'] : '';

        /* CODE UNTUK VERSI */
        $nama         = $this->closingNama();
        $kodemenu     = $this->kodemenu;
        $versirelease = $this->versirelease;
        $releasedate  = date('2025-04-12 00:00:00');
        $versidb      = $this->fiky_version->version($kodemenu, $versirelease, $releasedate, $nama);
        $x            = $this->fiky_menu->menus($kodemenu, $versirelease, $releasedate);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['version']  = $versidb;
        /* END CODE UNTUK VERSI */

        $paramerror  = " and userid='$nama' and modul='I.T.C.1'";
        $dtlerror    = $this->m_trxerror->q_trxerror($paramerror)->getRowArray();
        $count_err   = $this->m_trxerror->q_trxerror($paramerror)->getNumRows();
        $errordesc   = isset($dtlerror['description']) ? trim($dtlerror['description']) : '';
        $nomorakhir1 = isset($dtlerror['nomorakhir1']) ? trim($dtlerror['nomorakhir1']) : '';
        $errorcode   = isset($dtlerror['errorcode']) ? trim($dtlerror['errorcode']) : '';

        if ($count_err > 0 and $errordesc <> '') {
            if ($dtlerror['errorcode'] == 0) {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "<div class='alert alert-info'>$errordesc</div>";
            }
        } else {
            if ($errorcode == '0') {
                $data['message'] = "<div class='alert alert-info'>DATA SUCCESSFULLY PROCESSED $nomorakhir1 </div>";
            } else {
                $data['message'] = "";
            }
        }

        /* HAK AKSES */
        $role              = trim($this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $pterror = " and userid='$nama'";
        $this->m_trxerror->q_deltrxerror($pterror);

        /* PERIODE DEFAULT = BULAN TANGGAL LOGIN */
        $login = $this->closingLoginPeriod();

        $data['periode']      = $login['periode'];
        $data['periodelogin'] = $login['periode'];
        $data['logindate']    = $login['logindate'];
        $data['tglmulai']     = $login['tanggal_mulai'];
        $data['tglakhir']     = $login['tanggal_akhir'];
        $data['defaultTahun'] = (int) date('Y', strtotime($login['tanggal_mulai']));
        $data['defaultBulan'] = (int) date('n', strtotime($login['tanggal_mulai']));
        $data['namalogin']    = $nama;
        $data['branch']       = $branch;
        $data['coaLabaRugi']  = $this->coaLabaRugi;

        $current         = $this->closingPeriodRow($login['periode']);
        $data['current'] = $current;
        $idurut          = isset($current['idurut']) ? (int) $current['idurut'] : 0;
        $data['idurut']  = $idurut;

        /* LOG & DAFTAR PERIODE */
        $data['log']  = $idurut > 0 ? $this->closingLog($idurut, 100) : [];
        $data['list'] = $this->closingPeriodList(200);

        /* JURNAL PENUTUP (header + detail dari jurnal_hd / jurnal_dt) */
        $data['closingjournal'] = $this->closingYearEndJournals(100);

        return $this->template->render('tools/proses/v_list_ptb', $data);
    }

    /* =====================================================================
     * HELPER UMUM
     * ===================================================================== */
    private function closingLoginPeriod()
    {
        $logindate = trim((string) $this->session->get('logindate'));

        $dt = \DateTime::createFromFormat('d-m-Y', $logindate);
        if (!$dt) {
            $dt = new \DateTime();
        }

        return [
            'logindate'     => $dt->format('d-m-Y'),
            'periode'       => $dt->format('ym'),
            'tanggal_mulai' => $dt->format('Y-m-01'),
            'tanggal_akhir' => $dt->format('Y-m-t'),
        ];
    }

    private function closingNama()
    {
        return trim((string) $this->session->get('nama'));
    }

    private function closingJson($success, $message, $extra = [])
    {
        return $this->response->setJSON(array_merge([
            'success' => $success,
            'message' => $message,
        ], $extra));
    }

    private function closingCleanError($msg)
    {
        $msg = preg_replace('/^ERROR:\s*/i', '', trim((string) $msg));
        $msg = preg_replace('/\s*CONTEXT:.*$/i', '', $msg);
        $msg = preg_replace('/\s*LINE \d+:.*$/i', '', $msg);
        $msg = preg_replace('/\s+/', ' ', $msg);

        return $msg;
    }

    private function closingDbError()
    {
        $err = $this->db->error();

        return isset($err['message']) ? trim((string) $err['message']) : '';
    }

    private function closingErrorText(\Throwable $e)
    {
        $dbErr = $this->closingDbError();
        if ($dbErr !== '') {
            return $this->closingCleanError($dbErr);
        }

        return $this->closingCleanError($e->getMessage());
    }

    /* Eksekusi query & lempar error yang jelas bila gagal */
    private function closingExec($sql, $params = [])
    {
        $query = $this->db->query($sql, $params);

        if ($query === false) {
            $dbErr = $this->closingDbError();
            throw new \Exception($dbErr !== '' ? $this->closingCleanError($dbErr) : 'Query database gagal dieksekusi.');
        }

        return $query;
    }

    private function closingRow($sql, $params = [])
    {
        $row = $this->closingExec($sql, $params)->getRowArray();

        return $row === null ? null : $row;
    }

    private function closingRows($sql, $params = [])
    {
        return $this->closingExec($sql, $params)->getResultArray();
    }

    /* Transaksi DB: reset status transaksi CI4 lalu BEGIN */
    private function closingTransStart()
    {
        try {
            $prop = new \ReflectionProperty($this->db, 'transStatus');
            $prop->setAccessible(true);
            $prop->setValue($this->db, true);
        } catch (\Throwable $e) {
            // abaikan: hanya reset status transaksi
        }

        $this->db->transStrict(false);
        $this->db->transStart();
    }

    private function closingTransComplete()
    {
        if ($this->db->transComplete() === false) {
            throw new \Exception('Transaksi dibatalkan (rollback) oleh database.');
        }
    }

    /* =====================================================================
     * HELPER PERIODE
     * ===================================================================== */
    private function closingMonthName($bulan)
    {
        $nama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $nama[(int) $bulan] ?? '';
    }

    /**
     * Normalisasi input periode (yymm / yyyymm / yyyy-mm, atau tahun+bulan)
     * menjadi struktur tanggal yang dipakai seluruh proses.
     */
    private function closingResolvePeriode($periode = null, $tahun = null, $bulan = null, $fromGet = false)
    {
        $req = $this->request;

        if ($periode === null) {
            $periode = $fromGet ? $req->getGet('periode') : $req->getPost('periode');
        }
        if ($tahun === null) {
            $tahun = $fromGet ? $req->getGet('tahun') : $req->getPost('tahun');
        }
        if ($bulan === null) {
            $bulan = $fromGet ? $req->getGet('bulan') : $req->getPost('bulan');
        }

        $raw   = trim((string) $periode);
        $tahun = (int) $tahun;
        $bulan = (int) $bulan;

        if (($tahun <= 0 || $bulan <= 0) && $raw !== '') {
            if (preg_match('/^(\d{4})-(\d{1,2})$/', $raw, $m)) {
                $tahun = (int) $m[1];
                $bulan = (int) $m[2];
            } elseif (preg_match('/^(\d{4})(\d{2})$/', $raw, $m)) {
                $tahun = (int) $m[1];
                $bulan = (int) $m[2];
            } elseif (preg_match('/^(\d{2})(\d{2})$/', $raw, $m)) {
                $tahun = 2000 + (int) $m[1];
                $bulan = (int) $m[2];
            }
        }

        if ($tahun < 2000 || $tahun > 2100 || $bulan < 1 || $bulan > 12) {
            return null;
        }

        $start = sprintf('%04d-%02d-01', $tahun, $bulan);

        return [
            'periode' => sprintf('%02d%02d', $tahun % 100, $bulan),
            'tahun'   => $tahun,
            'bulan'   => $bulan,
            'start'   => $start,
            'end'     => date('Y-m-t', strtotime($start)),
            'label'   => $this->closingMonthName($bulan) . ' ' . $tahun,
        ];
    }

    private function closingPrevPeriode(array $p)
    {
        $d = new \DateTime($p['start']);
        $d->modify('-1 month');

        return [
            'periode' => $d->format('ym'),
            'start'   => $d->format('Y-m-01'),
            'end'     => $d->format('Y-m-t'),
            'label'   => $this->closingMonthName((int) $d->format('n')) . ' ' . $d->format('Y'),
        ];
    }

    private function closingNextPeriode(array $p)
    {
        $d = new \DateTime($p['start']);
        $d->modify('+1 month');

        return [
            'periode' => $d->format('ym'),
            'start'   => $d->format('Y-m-01'),
            'end'     => $d->format('Y-m-t'),
            'label'   => $this->closingMonthName((int) $d->format('n')) . ' ' . $d->format('Y'),
        ];
    }

    private function closingPeriodRow($periode)
    {
        if (trim((string) $periode) === '') {
            return null;
        }

        $row = $this->closingRow(
            "SELECT idurut, BTRIM(periode::TEXT) AS periode,
                    tanggal_mulai, tanggal_akhir,
                    COALESCE(NULLIF(BTRIM(status_closing), ''), 'OPEN') AS status_closing,
                    COALESCE(NULLIF(BTRIM(flagproses), ''), 'OPEN') AS flagproses,
                    keterangan, closing_debet, closing_kredit, closing_balance,
                    closed_by, closed_at, approved_by, approved_at,
                    reopened_by, reopened_at, reopen_reason,
                    inputby, inputdate, updateby, updatedate
               FROM sc_trx.closeperiod
              WHERE BTRIM(periode::TEXT) = ?
              ORDER BY idurut DESC
              LIMIT 1",
            [trim((string) $periode)]
        );

        return $row ?: null;
    }

    private function closingPeriodList($limit = 200)
    {
        return $this->closingRows(
            "SELECT idurut, periode, tanggal_mulai, tanggal_akhir, status_closing, flagproses,
                    keterangan, closing_debet, closing_kredit, closing_balance,
                    closed_by, closed_at, approved_by, approved_at,
                    reopened_by, reopened_at, reopen_reason,
                    inputby, inputdate, updateby, updatedate,
                    jumlah_check, jumlah_pass
               FROM sc_trx.v_period_closing_status
              ORDER BY idurut DESC
              LIMIT ?",
            [(int) $limit]
        );
    }

    private function closingLog($idurut, $limit = 100)
    {
        if (empty($idurut)) {
            return [];
        }

        return $this->closingRows(
            "SELECT id, action, old_status, new_status, action_by, action_at, reason, detail
               FROM sc_trx.period_closing_log
              WHERE closeperiod_id = ?
              ORDER BY id DESC
              LIMIT ?",
            [(int) $idurut, (int) $limit]
        );
    }

    private function closingLogWrite($idurut, $action, $oldStatus, $newStatus, $user, $reason, array $detail = [])
    {
        $this->closingExec(
            "INSERT INTO sc_trx.period_closing_log
                (closeperiod_id, action, old_status, new_status, action_by, reason, detail)
             VALUES (?, ?, ?, ?, ?, ?, ?::jsonb)",
            [
                (int) $idurut,
                $action,
                $oldStatus,
                $newStatus,
                $user,
                $reason,
                json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]
        );
    }

    /* Daftar jurnal penutup / closing (jurnal_hd + jurnal_dt) */
    private function closingYearEndJournals($limit = 100)
    {
        return $this->closingRows(
            "SELECT h.id, h.docno, h.doctype, h.journal_type, h.trxdate, h.status,
                    h.total_debet, h.total_kredit, h.balance, h.keterangan,
                    h.createdby, h.createddate,
                    (SELECT COUNT(*) FROM sc_trx.jurnal_dt d WHERE d.jurnal_id = h.id) AS jumlah_baris
               FROM sc_trx.jurnal_hd h
              WHERE BTRIM(h.journal_type::TEXT) IN ('CLSPER', 'JVREVS')
                 OR UPPER(BTRIM(h.doctype::TEXT)) = 'CLOSING'
                 OR UPPER(BTRIM(h.ref_doctype::TEXT)) = 'CLOSEPERIOD'
              ORDER BY h.id DESC
              LIMIT ?",
            [(int) $limit]
        );
    }

    /* =====================================================================
     * HELPER ANGKA (satuan sen agar penjumlahan uang eksak)
     * ===================================================================== */
    private function closingCents($value)
    {
        return (int) round(((float) $value) * 100);
    }

    private function closingMoney($cents)
    {
        return number_format(((int) $cents) / 100, 2, '.', '');
    }

    /* =====================================================================
     * MASTER COA & KLASIFIKASI AKUN
     * ===================================================================== */
    private function closingCoaMap()
    {
        $rows = $this->closingRows(
            "SELECT BTRIM(idcoa) AS idcoa, BTRIM(nmcoa) AS nmcoa,
                    BTRIM(COALESCE(induk, '')) AS induk,
                    BTRIM(COALESCE(level, '')) AS level,
                    BTRIM(COALESCE(groupcoa, '')) AS groupcoa,
                    BTRIM(COALESCE(status, '')) AS status
               FROM sc_mst.coa"
        );

        $map = [];
        foreach ($rows as $r) {
            $map[$r['idcoa']] = $r;
        }

        return $map;
    }

    private function closingCoaRuleMap()
    {
        $rows = $this->closingRows(
            "SELECT BTRIM(idcoa) AS idcoa, UPPER(BTRIM(account_class)) AS account_class
               FROM sc_trx.period_closing_coa_rule
              WHERE active = TRUE"
        );

        $map = [];
        foreach ($rows as $r) {
            $map[$r['idcoa']] = $r['account_class'];
        }

        return $map;
    }

    /** Akun dianggap aktif bila status tidak eksplisit non-aktif (T/N/0/X). */
    private function closingCoaActive($status)
    {
        return !in_array(strtoupper(trim((string) $status)), ['T', 'N', '0', 'X'], true);
    }

    /**
     * Klasifikasi akun:
     *  1. sc_trx.period_closing_coa_rule (BS/PNL) sebagai override eksplisit;
     *  2. family akun ditentukan dari hierarki master COA (induk/level), bukan
     *     semata prefix: 1/2/3 NERACA | 4 PENDAPATAN | 5 HPP | 6 BIAYA |
     *     7/8 PENDAPATAN/BIAYA LAINNYA;
     *  3. sc_mst.coa.groupcoa dipakai sebagai fallback (klasifikasi yang dipakai
     *     Laporan Laba Rugi existing: BIAYA=HPP, PENDAPATAN DI LUAR USAHA=Beban
     *     Operasional, BIAYA DI LUAR USAHA=Lain-lain) bila family tidak dikenali.
     */
    private function closingClassify($idcoa, $coaRow, array $map, $ruleClass = '')
    {
        $rule  = strtoupper(trim((string) $ruleClass));
        $group = strtoupper(trim((string) (is_array($coaRow) ? ($coaRow['groupcoa'] ?? '') : '')));
        $node  = is_array($coaRow) ? $coaRow : null;
        $topId = trim((string) $idcoa);
        $guard = 0;

        while ($guard < 12 && $node && trim((string) $node['induk']) !== '') {
            $induk = trim((string) $node['induk']);
            if (!isset($map[$induk])) {
                break;
            }
            $topId = $induk;
            $node  = $map[$induk];
            $guard++;
        }

        $family = substr($topId, 0, 1);
        if (!in_array($family, ['1', '2', '3', '4', '5', '6', '7', '8'], true)) {
            $family = substr(trim((string) $idcoa), 0, 1);
        }

        $type = 'UNKNOWN';

        if (in_array($family, ['1', '2', '3'], true)) {
            $type = 'NERACA';
        } elseif ($family === '4') {
            $type = 'PENDAPATAN';
        } elseif ($family === '5') {
            $type = 'HPP';
        } elseif ($family === '6') {
            $type = 'BIAYA';
        } elseif (in_array($family, ['7', '8'], true)) {
            $type = 'LAINNYA';
        } elseif ($group === 'PENDAPATAN') {
            $type = 'PENDAPATAN';
        } elseif ($group === 'BIAYA') {
            $type = 'HPP';
        } elseif ($group === 'PENDAPATAN DI LUAR USAHA') {
            // ERP: BEBAN OPERASIONAL (5xxx/6xxx)
            $type = 'BIAYA';
        } elseif ($group === 'BIAYA DI LUAR USAHA') {
            // ERP: PENDAPATAN / BIAYA LAIN-LAIN (7xxx)
            $type = 'LAINNYA';
        }

        if ($rule === 'BS') {
            $type = 'NERACA';
        } elseif ($rule === 'PNL' && ($type === 'NERACA' || $type === 'UNKNOWN')) {
            $type = 'LAINNYA';
        }

        return $type;
    }

    private function closingTypeLabel($type)
    {
        $label = [
            'PENDAPATAN' => 'Pendapatan',
            'HPP'        => 'HPP',
            'BIAYA'      => 'Biaya',
            'LAINNYA'    => 'Pendapatan/Biaya Lainnya',
            'NERACA'     => 'Neraca',
        ];

        return $label[$type] ?? 'Tidak dikenal';
    }

    /* =====================================================================
     * JURNAL PENUTUP (baca)
     * ===================================================================== */
    private function closingJournalHeader($id)
    {
        if (empty($id)) {
            return null;
        }

        return $this->closingRow(
            "SELECT h.id, BTRIM(h.docno) AS docno, BTRIM(h.doctype) AS doctype,
                    BTRIM(h.journal_type::TEXT) AS journal_type, h.trxdate,
                    BTRIM(h.status) AS status, h.total_debet, h.total_kredit, h.balance,
                    h.keterangan, BTRIM(COALESCE(h.ref_docno::TEXT, '')) AS ref_docno,
                    BTRIM(COALESCE(h.ref_doctype::TEXT, '')) AS ref_doctype,
                    h.createdby, h.createddate
               FROM sc_trx.jurnal_hd h
              WHERE h.id = ?",
            [(int) $id]
        );
    }

    private function closingJournalLines($id)
    {
        if (empty($id)) {
            return [];
        }

        return $this->closingRows(
            "SELECT d.id, d.seq, BTRIM(d.idcoa) AS idcoa,
                    BTRIM(COALESCE(c.nmcoa, '')) AS nmcoa,
                    BTRIM(COALESCE(c.induk, '')) AS induk,
                    d.debet, d.kredit, BTRIM(COALESCE(d.account_role, '')) AS account_role,
                    BTRIM(d.status) AS status, d.keterangan
               FROM sc_trx.jurnal_dt d
               LEFT JOIN sc_mst.coa c ON BTRIM(c.idcoa) = BTRIM(d.idcoa)
              WHERE d.jurnal_id = ?
              ORDER BY d.seq NULLS LAST, d.id",
            [(int) $id]
        );
    }

    /**
     * Jurnal closing yang masih AKTIF (belum dibalik) untuk periode tertentu.
     * Idempotency: satu periode hanya boleh punya satu closing aktif.
     */
    private function closingActiveJournal($periode)
    {
        return $this->closingRow(
            "SELECT h.id, BTRIM(h.docno) AS docno, BTRIM(h.journal_type::TEXT) AS journal_type,
                    h.trxdate, BTRIM(h.status) AS status, h.total_debet, h.total_kredit,
                    h.keterangan, BTRIM(COALESCE(h.uniqueid, '')) AS uniqueid
               FROM sc_trx.jurnal_hd h
              WHERE BTRIM(h.journal_type::TEXT) = ?
                AND UPPER(BTRIM(COALESCE(h.doctype::TEXT, ''))) = ?
                AND BTRIM(COALESCE(h.ref_docno::TEXT, '')) = ?
                AND BTRIM(h.status) = 'POSTED'
                AND NOT EXISTS (
                      SELECT 1 FROM sc_trx.jurnal_hd r
                       WHERE BTRIM(r.journal_type::TEXT) = ?
                         AND BTRIM(r.status) = 'POSTED'
                         AND (BTRIM(COALESCE(r.ref_docno::TEXT, '')) = BTRIM(h.docno)
                              OR BTRIM(COALESCE(r.source_uniqueid::TEXT, '')) = 'CLSREV-' || MD5(h.uniqueid))
                )
              ORDER BY h.id DESC
              LIMIT 1",
            [$this->jurnalClosing, $this->doctypeClosing, trim((string) $periode), $this->jurnalReversal]
        );
    }

    private function closingJournalByPeriode($periode, $limit = 20)
    {
        return $this->closingRows(
            "SELECT h.id, BTRIM(h.docno) AS docno, BTRIM(h.journal_type::TEXT) AS journal_type,
                    h.trxdate, BTRIM(h.status) AS status, h.total_debet, h.total_kredit,
                    h.keterangan, BTRIM(COALESCE(h.ref_docno::TEXT, '')) AS ref_docno,
                    h.createdby, h.createddate
               FROM sc_trx.jurnal_hd h
              WHERE UPPER(BTRIM(COALESCE(h.doctype::TEXT, ''))) = ?
                AND (BTRIM(COALESCE(h.ref_docno::TEXT, '')) = ?
                     OR BTRIM(COALESCE(h.ref_docno::TEXT, '')) IN (
                          SELECT BTRIM(x.docno) FROM sc_trx.jurnal_hd x
                           WHERE BTRIM(x.journal_type::TEXT) = ? AND BTRIM(x.ref_docno::TEXT) = ?
                     ))
              ORDER BY h.id DESC
              LIMIT ?",
            [$this->doctypeClosing, trim((string) $periode), $this->jurnalClosing, trim((string) $periode), (int) $limit]
        );
    }

    /* =====================================================================
     * DATA SALDO (POSTED + accounting_effect YES)
     * ===================================================================== */
    private function closingExcludeClosingSql($alias)
    {
        return " AND NOT (BTRIM({$alias}.journal_type::TEXT) = 'CLSPER'"
             . " OR (BTRIM({$alias}.journal_type::TEXT) = 'JVREVS'"
             . " AND (UPPER(BTRIM(COALESCE({$alias}.ref_doctype::TEXT, ''))) = 'CLOSING'"
             . " OR {$alias}.docno LIKE 'CLR/%'))) ";
    }

    private function closingMovementRows($start, $end, $excludeClosing = true)
    {
        $sql = "SELECT BTRIM(d.idcoa) AS idcoa,
                       ROUND(COALESCE(SUM(d.debet), 0)::NUMERIC, 2) AS debet,
                       ROUND(COALESCE(SUM(d.kredit), 0)::NUMERIC, 2) AS kredit,
                       ROUND(COALESCE(SUM(d.debet - d.kredit), 0)::NUMERIC, 2) AS net
                  FROM sc_trx.jurnal_dt d
                  JOIN sc_trx.jurnal_hd h ON h.id = d.jurnal_id
                 WHERE h.trxdate BETWEEN ?::date AND ?::date
                   AND h.status = 'POSTED'
                   AND h.accounting_effect = 'YES'
                   AND COALESCE(BTRIM(d.status), '') = 'POSTED'";

        if ($excludeClosing) {
            $sql .= $this->closingExcludeClosingSql('h');
        }

        $sql .= " GROUP BY BTRIM(d.idcoa) ORDER BY BTRIM(d.idcoa)";

        return $this->closingRows($sql, [$start, $end]);
    }

    private function closingCumulativeRows($end, $excludeClosing = true)
    {
        $sql = "SELECT BTRIM(d.idcoa) AS idcoa,
                       ROUND(COALESCE(SUM(d.debet - d.kredit), 0)::NUMERIC, 2) AS net
                  FROM sc_trx.jurnal_dt d
                  JOIN sc_trx.jurnal_hd h ON h.id = d.jurnal_id
                 WHERE h.trxdate <= ?::date
                   AND h.status = 'POSTED'
                   AND h.accounting_effect = 'YES'
                   AND COALESCE(BTRIM(d.status), '') = 'POSTED'";

        if ($excludeClosing) {
            $sql .= $this->closingExcludeClosingSql('h');
        }

        $sql .= " GROUP BY BTRIM(d.idcoa) ORDER BY BTRIM(d.idcoa)";

        return $this->closingRows($sql, [$end]);
    }

    private function closingPeriodJournalStats($start, $end)
    {
        $row = $this->closingRow(
            "SELECT COUNT(*) FILTER (WHERE h.status = 'DRAFT')                    AS draft_hd,
                    COUNT(*) FILTER (WHERE h.status NOT IN ('POSTED','CANCELLED','REVERSED')) AS pending_hd,
                    COUNT(*) FILTER (WHERE h.status = 'POSTED')                   AS posted_hd,
                    COUNT(*)                                                      AS total_hd
               FROM sc_trx.jurnal_hd h
              WHERE h.trxdate BETWEEN ?::date AND ?::date",
            [$start, $end]
        );

        $draftDt = $this->closingRow(
            "SELECT COUNT(*) AS c
               FROM sc_trx.jurnal_dt d
               JOIN sc_trx.jurnal_hd h ON h.id = d.jurnal_id
              WHERE h.trxdate BETWEEN ?::date AND ?::date
                AND h.status = 'POSTED'
                AND BTRIM(d.status) = 'DRAFT'",
            [$start, $end]
        );

        $unbalanced = $this->closingRow(
            "SELECT COUNT(*) AS c
               FROM (
                     SELECT h.id
                       FROM sc_trx.jurnal_hd h
                       LEFT JOIN sc_trx.jurnal_dt d ON d.jurnal_id = h.id
                      WHERE h.trxdate BETWEEN ?::date AND ?::date
                        AND h.status = 'POSTED'
                        AND h.accounting_effect = 'YES'
                      GROUP BY h.id
                     HAVING ROUND(COALESCE(SUM(d.debet), 0), 2) <> ROUND(COALESCE(SUM(d.kredit), 0), 2)
               ) x",
            [$start, $end]
        );

        return [
            'draft_hd'     => (int) ($row['draft_hd'] ?? 0),
            'pending_hd'   => (int) ($row['pending_hd'] ?? 0),
            'posted_hd'    => (int) ($row['posted_hd'] ?? 0),
            'total_hd'     => (int) ($row['total_hd'] ?? 0),
            'draft_dt'     => (int) ($draftDt['c'] ?? 0),
            'unbalanced'   => (int) ($unbalanced['c'] ?? 0),
        ];
    }

    private function closingTrialBalance($start, $end)
    {
        $row = $this->closingRow(
            "SELECT ROUND(COALESCE(SUM(d.debet), 0)::NUMERIC, 2)  AS total_debet,
                    ROUND(COALESCE(SUM(d.kredit), 0)::NUMERIC, 2) AS total_kredit
               FROM sc_trx.jurnal_dt d
               JOIN sc_trx.jurnal_hd h ON h.id = d.jurnal_id
              WHERE h.trxdate BETWEEN ?::date AND ?::date
                AND h.status = 'POSTED'
                AND h.accounting_effect = 'YES'
                AND COALESCE(BTRIM(d.status), '') = 'POSTED'",
            [$start, $end]
        );

        return [
            'total_debet'  => $this->closingCents($row['total_debet'] ?? 0),
            'total_kredit' => $this->closingCents($row['total_kredit'] ?? 0),
        ];
    }

    /* =====================================================================
     * DAFTAR JURNAL BERMASALAH (untuk ditelusuri dari status FAIL)
     * ===================================================================== */
    private function closingUnbalancedJournals($start, $end, $limit = 200)
    {
        return $this->closingRows(
            "SELECT h.id, BTRIM(COALESCE(h.docno::TEXT, '')) AS docno,
                    BTRIM(COALESCE(h.doctype::TEXT, '')) AS doctype,
                    BTRIM(h.journal_type::TEXT) AS journal_type,
                    h.trxdate,
                    ROUND(COALESCE(SUM(d.debet), 0), 2)  AS total_debet,
                    ROUND(COALESCE(SUM(d.kredit), 0), 2) AS total_kredit,
                    ROUND(COALESCE(SUM(d.debet), 0) - COALESCE(SUM(d.kredit), 0), 2) AS selisih
               FROM sc_trx.jurnal_hd h
               LEFT JOIN sc_trx.jurnal_dt d ON d.jurnal_id = h.id
              WHERE h.trxdate BETWEEN ?::date AND ?::date
                AND h.status = 'POSTED'
                AND h.accounting_effect = 'YES'
              GROUP BY h.id, h.docno, h.doctype, h.journal_type, h.trxdate
             HAVING ROUND(COALESCE(SUM(d.debet), 0), 2) <> ROUND(COALESCE(SUM(d.kredit), 0), 2)
              ORDER BY ABS(COALESCE(SUM(d.debet), 0) - COALESCE(SUM(d.kredit), 0)) DESC, h.id
              LIMIT ?",
            [$start, $end, (int) $limit]
        );
    }

    private function closingDraftIssues($start, $end, $limit = 200)
    {
        return $this->closingRows(
            "SELECT h.id, BTRIM(COALESCE(h.docno::TEXT, '')) AS docno,
                    BTRIM(COALESCE(h.doctype::TEXT, '')) AS doctype,
                    BTRIM(h.journal_type::TEXT) AS journal_type,
                    h.trxdate, BTRIM(h.status) AS status,
                    ROUND(COALESCE(h.total_debet, 0), 2)  AS total_debet,
                    ROUND(COALESCE(h.total_kredit, 0), 2) AS total_kredit,
                    COUNT(*) FILTER (WHERE BTRIM(d.status) = 'DRAFT') AS draft_lines
               FROM sc_trx.jurnal_hd h
               LEFT JOIN sc_trx.jurnal_dt d ON d.jurnal_id = h.id
              WHERE h.trxdate BETWEEN ?::date AND ?::date
                AND (h.status NOT IN ('POSTED', 'CANCELLED', 'REVERSED')
                     OR (h.status = 'POSTED' AND BTRIM(d.status) = 'DRAFT'))
              GROUP BY h.id, h.docno, h.doctype, h.journal_type, h.trxdate, h.status
              ORDER BY h.trxdate, h.id
              LIMIT ?",
            [$start, $end, (int) $limit]
        );
    }

    /* =====================================================================
     * PERENCANAAN CLOSING (validasi + preview + rekonsiliasi)
     * ===================================================================== */
    private function closingBuildPlan(array $p)
    {
        $periode = $p['periode'];
        $start   = $p['start'];
        $end     = $p['end'];

        $coaMap  = $this->closingCoaMap();
        $ruleMap = $this->closingCoaRuleMap();

        $periodRow = $this->closingPeriodRow($periode);
        $idurut    = $periodRow ? (int) $periodRow['idurut'] : 0;
        $status    = $periodRow ? strtoupper(trim($periodRow['status_closing'])) : 'OPEN';
        $flag      = $periodRow ? strtoupper(trim($periodRow['flagproses'])) : 'OPEN';

        $prev    = $this->closingPrevPeriode($p);
        $next    = $this->closingNextPeriode($p);
        $prevRow = $this->closingPeriodRow($prev['periode']);
        $nextRow = $this->closingPeriodRow($next['periode']);

        $active = $this->closingActiveJournal($periode);
        $stats  = $this->closingPeriodJournalStats($start, $end);
        $tb     = $this->closingTrialBalance($start, $end);

        /* ---- PNL periode (mutasi operasional, tanpa jurnal penutup) ---- */
        $sums         = ['pendapatan' => 0, 'hpp' => 0, 'biaya' => 0, 'pendapatan_lain' => 0, 'biaya_lain' => 0];
        $lines        = [];
        $unclassified = [];
        $closedCount  = 0;
        $pnlCount     = 0;

        foreach ($this->closingMovementRows($start, $end, true) as $r) {
            $idcoa = trim((string) $r['idcoa']);
            $netC  = $this->closingCents($r['net']);

            if (!isset($coaMap[$idcoa])) {
                $unclassified[] = ['idcoa' => $idcoa, 'nmcoa' => '', 'alasan' => 'COA tidak ditemukan di sc_mst.coa'];
                continue;
            }

            $coa  = $coaMap[$idcoa];
            $type = $this->closingClassify($idcoa, $coa, $coaMap, $ruleMap[$idcoa] ?? '');

            if ($type === 'UNKNOWN') {
                $unclassified[] = ['idcoa' => $idcoa, 'nmcoa' => $coa['nmcoa'], 'alasan' => 'Klasifikasi akun tidak dikenali'];
                continue;
            }
            if ($type === 'NERACA') {
                continue;
            }

            $pnlCount++;

            switch ($type) {
                case 'PENDAPATAN':
                    $sums['pendapatan'] -= $netC;
                    break;
                case 'HPP':
                    $sums['hpp'] += $netC;
                    break;
                case 'BIAYA':
                    $sums['biaya'] += $netC;
                    break;
                default: // LAINNYA: arah ditentukan saldo aktual
                    if ($netC < 0) {
                        $sums['pendapatan_lain'] -= $netC;
                    } else {
                        $sums['biaya_lain'] += $netC;
                    }
                    break;
            }

            if ($netC === 0) {
                continue;
            }

            $label = $this->closingTypeLabel($type);

            $lines[] = [
                'idcoa'      => $idcoa,
                'nmcoa'      => $coa['nmcoa'],
                'kelompok'   => $label,
                'tipe'       => $type,
                'saldo_net'  => $netC,
                'debet'      => $netC < 0 ? -$netC : 0,
                'kredit'     => $netC > 0 ? $netC : 0,
                'keterangan' => 'Penutupan saldo ' . strtolower($label) . ' ' . $idcoa . ' periode ' . $periode,
                'role'       => 'CLOSING_PNL',
            ];
            $closedCount++;
        }

        usort($lines, function ($a, $b) {
            return strcmp($a['idcoa'], $b['idcoa']);
        });

        /* ---- Ringkasan mutasi PERIODE (untuk informasi) ---- */
        $periodSums = $sums;
        $periodLaba = $periodSums['pendapatan'] - $periodSums['hpp'] - $periodSums['biaya']
                    + $periodSums['pendapatan_lain'] - $periodSums['biaya_lain'];

        /* ---- Saldo nominal KUMULATIF s/d akhir periode (dasar jurnal penutup) ----
           Sama dengan mutasi periode bila seluruh periode sebelumnya sudah closing.
           Bila ada periode lama yang belum pernah ditutup, saldo tersebut ikut
           ditutup agar saldo awal periode berikutnya benar-benar nol. */
        $cumBefore = [];
        foreach ($this->closingCumulativeRows($end, true) as $r) {
            $cumBefore[trim((string) $r['idcoa'])] = $this->closingCents($r['net']);
        }
        $cumAfter = [];
        foreach ($this->closingCumulativeRows($end, false) as $r) {
            $cumAfter[trim((string) $r['idcoa'])] = $this->closingCents($r['net']);
        }

        $bookBreak = $this->closingNominalBreakdown($cumBefore, $coaMap, $ruleMap, $periode);

        $sums         = $bookBreak['sums'];
        $lines        = $bookBreak['lines'];
        $pnlCount     = $bookBreak['accounts'];
        $closedCount  = $bookBreak['count'];
        $laba         = $bookBreak['laba'];

        $unclassified = [];
        foreach (array_merge($bookBreak['unclassified'], $unclassified) as $u) {
            $unclassified[$u['idcoa']] = $u;
        }
        $unclassified = array_values($unclassified);

        /* ---- COA 331201 (akumulasi laba/rugi, tidak ikut ditutup) ---- */
        $coa331       = $coaMap[$this->coaLabaRugi] ?? null;
        $coa331Active = $coa331 ? $this->closingCoaActive($coa331['status']) : false;

        $e331BeforeNet    = $cumBefore[$this->coaLabaRugi] ?? 0;   // (D - K)
        $e331BeforeCredit = -$e331BeforeNet;                        // kredit positif
        $e331AfterCredit  = $e331BeforeCredit + $laba;

        if ($laba > 0) {
            $lines[] = [
                'idcoa'      => $this->coaLabaRugi,
                'nmcoa'      => $coa331['nmcoa'] ?? 'LABA / RUGI TAHUN BERJALAN',
                'kelompok'   => 'Laba/Rugi Tahun Berjalan',
                'tipe'       => 'EKUITAS',
                'saldo_net'  => -$laba,
                'debet'      => 0,
                'kredit'     => $laba,
                'keterangan' => 'Laba bersih yang dibukukan periode ' . $periode,
                'role'       => 'CLOSING_EQUITY',
            ];
        } elseif ($laba < 0) {
            $lines[] = [
                'idcoa'      => $this->coaLabaRugi,
                'nmcoa'      => $coa331['nmcoa'] ?? 'LABA / RUGI TAHUN BERJALAN',
                'kelompok'   => 'Laba/Rugi Tahun Berjalan',
                'tipe'       => 'EKUITAS',
                'saldo_net'  => -$laba,
                'debet'      => -$laba,
                'kredit'     => 0,
                'keterangan' => 'Rugi bersih yang dibukukan periode ' . $periode,
                'role'       => 'CLOSING_EQUITY',
            ];
        }

        $jurnalDebet  = 0;
        $jurnalKredit = 0;
        foreach ($lines as $l) {
            $jurnalDebet  += $l['debet'];
            $jurnalKredit += $l['kredit'];
        }

        $reconBefore = $this->closingBalanceBuckets($cumBefore, $coaMap, $ruleMap);
        $reconAfter  = $this->closingBalanceBuckets($cumAfter, $coaMap, $ruleMap);
        $reconProj   = $reconBefore;
        $reconProj['pendapatan'] = 0;
        $reconProj['hpp_biaya']  = 0;
        $reconProj['coa_331201'] = $e331AfterCredit;
        $reconProj['selisih']    = $reconProj['neraca'] + $reconProj['unknown'] - $reconProj['coa_331201'];

        /* ---- PEMERIKSAAN INTI (ringkas) ---- */
        $checks = [];
        $add = function ($code, $label, $state, $value = '', $note = '') use (&$checks) {
            $checks[] = [
                'code'   => $code,
                'label'  => $label,
                'status' => $state,
                'value'  => (string) $value,
                'note'   => $note,
            ];
        };

        $draftTotal = $stats['draft_hd'] + $stats['draft_dt'];
        $selisihTb  = $tb['total_debet'] - $tb['total_kredit'];
        $jurnalOk   = ($draftTotal === 0 && $stats['unbalanced'] === 0 && $selisihTb === 0);

        $add('PERIODE', 'Periode dapat ditutup', $status === 'CLOSED' ? 'FAIL' : 'PASS', $status,
            $status === 'CLOSED'
                ? 'Periode sudah ditutup. Buka kembali bila perlu koreksi.'
                : 'Status periode siap diproses.');

        $jurnalNote = [];
        if ($draftTotal > 0) {
            $jurnalNote[] = $draftTotal . ' jurnal draft';
        }
        if ($stats['unbalanced'] > 0) {
            $jurnalNote[] = $stats['unbalanced'] . ' jurnal tidak seimbang';
        }
        if ($selisihTb !== 0) {
            $jurnalNote[] = 'selisih neraca saldo ' . $this->closingMoney($selisihTb);
        }

        $add('JURNAL', 'Jurnal terposting & seimbang', $jurnalOk ? 'PASS' : 'FAIL',
            number_format($stats['posted_hd'], 0, ',', '.') . ' jurnal',
            $jurnalOk ? 'Tidak ada draft; total debit = total kredit.' : implode('; ', $jurnalNote) . '.');

        $coaOk   = ($coa331 !== null && $coa331Active && count($unclassified) === 0);
        $coaNote = [];
        if (!$coa331) {
            $coaNote[] = 'akun ' . $this->coaLabaRugi . ' tidak ditemukan';
        } elseif (!$coa331Active) {
            $coaNote[] = 'akun ' . $this->coaLabaRugi . ' tidak aktif';
        }
        if (count($unclassified) > 0) {
            $coaNote[] = count($unclassified) . ' akun belum terpetakan';
        }

        $add('COA', 'Akun laba/rugi siap', $coaOk ? 'PASS' : 'FAIL',
            $this->coaLabaRugi,
            $coaOk
                ? 'Akun laba/rugi tahun berjalan aktif dan seluruh akun terpetakan.'
                : implode('; ', $coaNote) . '.');

        $add('DUPLIKASI', 'Belum ada closing periode ini', $active ? 'FAIL' : 'PASS',
            $active ? $active['docno'] : '-',
            $active
                ? 'Closing ' . $active['docno'] . ' sudah diposting.'
                : 'Satu periode hanya memiliki satu closing aktif.');

        $blocking = [];
        foreach ($checks as $c) {
            if ($c['status'] === 'FAIL') {
                $blocking[] = $c['label'] . ': ' . $c['note'];
            }
        }

        /* ---- Daftar jurnal bermasalah (dibuka dari status FAIL) ---- */
        $issues = ['unbalanced' => [], 'draft' => []];

        if ($stats['unbalanced'] > 0) {
            foreach ($this->closingUnbalancedJournals($start, $end, 200) as $row) {
                $issues['unbalanced'][] = [
                    'id'           => (int) $row['id'],
                    'docno'        => trim((string) $row['docno']),
                    'doctype'      => trim((string) $row['doctype']),
                    'journal_type' => trim((string) $row['journal_type']),
                    'trxdate'      => $row['trxdate'],
                    'debet_c'      => $this->closingCents($row['total_debet']),
                    'kredit_c'     => $this->closingCents($row['total_kredit']),
                    'selisih_c'    => $this->closingCents($row['selisih']),
                ];
            }
        }

        if ($draftTotal > 0) {
            foreach ($this->closingDraftIssues($start, $end, 200) as $row) {
                $draftLines = (int) ($row['draft_lines'] ?? 0);
                $st         = strtoupper(trim((string) $row['status']));

                $issues['draft'][] = [
                    'id'           => (int) $row['id'],
                    'docno'        => trim((string) $row['docno']),
                    'doctype'      => trim((string) $row['doctype']),
                    'journal_type' => trim((string) $row['journal_type']),
                    'trxdate'      => $row['trxdate'],
                    'status'       => $st,
                    'debet_c'      => $this->closingCents($row['total_debet']),
                    'kredit_c'     => $this->closingCents($row['total_kredit']),
                    'problem'      => $st === 'POSTED'
                        ? ('Detail draft: ' . $draftLines . ' baris')
                        : ('Status ' . $st),
                ];
            }
        }

        $attemptRow = $this->closingRow(
            "SELECT COUNT(*) + 1 AS n
               FROM sc_trx.jurnal_hd
              WHERE BTRIM(journal_type::TEXT) = ?
                AND UPPER(BTRIM(COALESCE(doctype::TEXT, ''))) = ?
                AND BTRIM(COALESCE(ref_docno::TEXT, '')) = ?",
            [$this->jurnalClosing, $this->doctypeClosing, $periode]
        );
        $attempt = (int) ($attemptRow['n'] ?? 1);

        return [
            'periode'    => $periode,
            'tahun'      => (int) $p['tahun'],
            'bulan'      => (int) $p['bulan'],
            'label'      => $p['label'],
            'start'      => $start,
            'end'        => $end,
            'idurut'     => $idurut,
            'status'     => $status,
            'flagproses' => $flag,
            'period'     => $periodRow,
            'prev'       => [
                'periode'       => $prev['periode'],
                'label'         => $prev['label'],
                'registered'    => (bool) $prevRow,
                'status'        => $prevRow ? strtoupper(trim($prevRow['status_closing'])) : '-',
                'tanggal_mulai' => $prevRow['tanggal_mulai'] ?? null,
                'tanggal_akhir' => $prevRow['tanggal_akhir'] ?? null,
            ],
            'next'       => [
                'periode'       => $next['periode'],
                'label'         => $next['label'],
                'registered'    => (bool) $nextRow,
                'status'        => $nextRow ? strtoupper(trim($nextRow['status_closing'])) : '-',
                'tanggal_mulai' => $nextRow['tanggal_mulai'] ?? null,
                'tanggal_akhir' => $nextRow['tanggal_akhir'] ?? null,
            ],
            'active_journal' => $active,
            'coa331201'      => [
                'idcoa'  => $this->coaLabaRugi,
                'nmcoa'  => $coa331['nmcoa'] ?? '',
                'status' => trim((string) ($coa331['status'] ?? '')),
                'active' => $coa331Active,
            ],
            'checks'   => $checks,
            'ok'       => count($blocking) === 0,
            'blocking' => $blocking,
            'stats'    => $stats,
            'trial_balance' => [
                'total_debet_c'  => $tb['total_debet'],
                'total_kredit_c' => $tb['total_kredit'],
                'selisih_c'      => $selisihTb,
            ],
            'summary'  => [
                'total_debet_c'          => $tb['total_debet'],
                'total_kredit_c'         => $tb['total_kredit'],
                'pendapatan_c'           => $periodSums['pendapatan'],
                'hpp_c'                  => $periodSums['hpp'],
                'biaya_c'                => $periodSums['biaya'],
                'pendapatan_lain_c'      => $periodSums['pendapatan_lain'],
                'biaya_lain_c'           => $periodSums['biaya_lain'],
                'laba_rugi_c'            => $periodLaba,
                'pendapatan_buku_c'      => $sums['pendapatan'],
                'hpp_buku_c'             => $sums['hpp'],
                'biaya_buku_c'           => $sums['biaya'],
                'pendapatan_lain_buku_c' => $sums['pendapatan_lain'],
                'biaya_lain_buku_c'      => $sums['biaya_lain'],
                'laba_rugi_buku_c'       => $laba,
                'jumlah_coa'             => $closedCount,
                'jumlah_coa_nominal'     => $pnlCount,
                'saldo_331201_sebelum_c' => $e331BeforeCredit,
                'saldo_331201_sesudah_c' => $e331AfterCredit,
                'jurnal_debet_c'         => $jurnalDebet,
                'jurnal_kredit_c'        => $jurnalKredit,
            ],
            'lines'        => $lines,
            'unclassified' => $unclassified,
            'issues'       => $issues,
            'recon'        => [
                'before'     => $reconBefore,
                'after'      => $reconAfter,
                'projection' => $reconProj,
            ],
            'attempt' => $attempt,
        ];
    }

    /**
     * Rincian akun nominal dari snapshot saldo (idcoa => net D-K dalam sen).
     * Menghasilkan ringkasan laba/rugi dan baris jurnal penutup per COA.
     */
    private function closingNominalBreakdown(array $snap, array $coaMap, array $ruleMap, $periode)
    {
        $sums         = ['pendapatan' => 0, 'hpp' => 0, 'biaya' => 0, 'pendapatan_lain' => 0, 'biaya_lain' => 0];
        $lines        = [];
        $unclassified = [];
        $count        = 0;
        $accounts     = 0;

        foreach ($snap as $idcoa => $netC) {
            $idcoa = trim((string) $idcoa);

            if (!isset($coaMap[$idcoa])) {
                $unclassified[$idcoa] = ['idcoa' => $idcoa, 'nmcoa' => '', 'alasan' => 'COA tidak ditemukan di sc_mst.coa'];
                continue;
            }

            $coa  = $coaMap[$idcoa];
            $type = $this->closingClassify($idcoa, $coa, $coaMap, $ruleMap[$idcoa] ?? '');

            if ($type === 'UNKNOWN') {
                $unclassified[$idcoa] = ['idcoa' => $idcoa, 'nmcoa' => $coa['nmcoa'], 'alasan' => 'Klasifikasi akun tidak dikenali'];
                continue;
            }
            if ($type === 'NERACA') {
                continue;
            }

            $accounts++;

            switch ($type) {
                case 'PENDAPATAN':
                    $sums['pendapatan'] -= $netC;
                    break;
                case 'HPP':
                    $sums['hpp'] += $netC;
                    break;
                case 'BIAYA':
                    $sums['biaya'] += $netC;
                    break;
                default:
                    if ($netC < 0) {
                        $sums['pendapatan_lain'] -= $netC;
                    } else {
                        $sums['biaya_lain'] += $netC;
                    }
                    break;
            }

            if ($netC === 0) {
                continue;
            }

            $label = $this->closingTypeLabel($type);

            $lines[] = [
                'idcoa'      => $idcoa,
                'nmcoa'      => $coa['nmcoa'],
                'kelompok'   => $label,
                'tipe'       => $type,
                'saldo_net'  => $netC,
                'debet'      => $netC < 0 ? -$netC : 0,
                'kredit'     => $netC > 0 ? $netC : 0,
                'keterangan' => 'Penutupan saldo ' . strtolower($label) . ' ' . $idcoa . ' periode ' . $periode,
                'role'       => 'CLOSING_PNL',
            ];
            $count++;
        }

        usort($lines, function ($a, $b) {
            return strcmp($a['idcoa'], $b['idcoa']);
        });

        return [
            'sums'         => $sums,
            'lines'        => $lines,
            'unclassified' => array_values($unclassified),
            'count'        => $count,
            'accounts'     => $accounts,
            'laba'         => $sums['pendapatan'] - $sums['hpp'] - $sums['biaya']
                              + $sums['pendapatan_lain'] - $sums['biaya_lain'],
        ];
    }

    /**
     * Rekap saldo per kelompok akun (nilai dalam sen, saldo normal):
     *  neraca     = D - K akun neraca selain 331201
     *  pendapatan = K - D akun pendapatan
     *  hpp_biaya  = D - K akun HPP/Biaya
     *  coa_331201 = K - D akun 331201
     */
    private function closingBalanceBuckets(array $snap, array $coaMap, array $ruleMap)
    {
        $b = ['neraca' => 0, 'pendapatan' => 0, 'hpp_biaya' => 0, 'coa_331201' => 0, 'unknown' => 0];

        foreach ($snap as $idcoa => $netC) {
            $idcoa = trim((string) $idcoa);

            if ($idcoa === $this->coaLabaRugi) {
                $b['coa_331201'] = -$netC;
                continue;
            }
            if (!isset($coaMap[$idcoa])) {
                $b['unknown'] += $netC;
                continue;
            }

            $type = $this->closingClassify($idcoa, $coaMap[$idcoa], $coaMap, $ruleMap[$idcoa] ?? '');

            if ($type === 'NERACA') {
                $b['neraca'] += $netC;
            } elseif ($type === 'PENDAPATAN') {
                $b['pendapatan'] -= $netC;
            } elseif ($type === 'HPP' || $type === 'BIAYA') {
                $b['hpp_biaya'] += $netC;
            } elseif ($type === 'LAINNYA') {
                if ($netC < 0) {
                    $b['pendapatan'] -= $netC;
                } else {
                    $b['hpp_biaya'] += $netC;
                }
            } else {
                $b['unknown'] += $netC;
            }
        }

        $b['selisih'] = $b['neraca'] + $b['unknown'] - $b['coa_331201'];

        return $b;
    }

    /* =====================================================================
     * PENULISAN JURNAL (INSERT header DRAFT -> detail DRAFT -> POSTED)
     * ===================================================================== */
    private function closingNextDocno($prefix, $periode)
    {
        for ($i = 1; $i <= 9999; $i++) {
            $docno = sprintf('%s/%s/%04d', $prefix, $periode, $i);
            $exist = $this->closingRow(
                "SELECT 1 AS x FROM sc_trx.jurnal_hd WHERE BTRIM(docno) = ? LIMIT 1",
                [$docno]
            );
            if (!$exist) {
                return $docno;
            }
        }

        throw new \Exception('Tidak dapat membuat nomor dokumen jurnal penutup (urutan penuh).');
    }

    /**
     * Posting jurnal baru ke jurnal_hd / jurnal_dt.
     * $lines: [['idcoa','debet','kredit','keterangan','role'], ...] (nilai sen)
     */
    private function closingPostJournal(array $meta, array $lines, $user)
    {
        $header = $this->closingRow(
            "INSERT INTO sc_trx.jurnal_hd
                (uniqueid, source_uniqueid, docno, doctype, journal_type, trxdate, type_in_out,
                 ref_docno, ref_doctype, idbranch, cabang, module, accounting_effect,
                 currcode, kurs, total_debet, total_kredit, balance, status, keterangan,
                 createdby, createddate)
             VALUES (?, ?, ?, ?, ?, ?::date, ?, ?, ?, '', '', 'ACCOUNTING', 'YES',
                     'IDR', 1, 0, 0, 0, 'DRAFT', ?, ?, CURRENT_TIMESTAMP)
             RETURNING id",
            [
                $meta['uniqueid'],
                $meta['uniqueid'],
                $meta['docno'],
                $meta['doctype'],
                $meta['journal_type'],
                $meta['trxdate'],
                $meta['type_in_out'],
                $meta['ref_docno'],
                $meta['ref_doctype'],
                $meta['keterangan'],
                $user,
            ]
        );

        $jurnalId = (int) $header['id'];

        $seq = 0;
        foreach ($lines as $line) {
            $seq++;
            $this->closingExec(
                "INSERT INTO sc_trx.jurnal_dt
                    (jurnal_id, journal_type, source_uniqueid, source_line_no, seq,
                     account_role, value_source, idcoa, debet, kredit,
                     ref_docno, ref_doctype, status, keterangan, source_description,
                     currcode, kurs, createdby, createddate)
                 VALUES (?, ?, ?, ?, ?, ?, 'NILAI', ?, ?::numeric, ?::numeric,
                         ?, ?, 'DRAFT', ?, ?, 'IDR', 1, ?, CURRENT_TIMESTAMP)",
                [
                    $jurnalId,
                    $meta['journal_type'],
                    $meta['uniqueid'],
                    $seq,
                    $seq,
                    $line['role'],
                    $line['idcoa'],
                    $this->closingMoney($line['debet']),
                    $this->closingMoney($line['kredit']),
                    $meta['docno'],
                    $meta['doctype'],
                    $line['keterangan'],
                    $meta['source_description'],
                    $user,
                ]
            );
        }

        // Posting: status header -> POSTED; trigger menurunkan status ke detail.
        $this->closingExec(
            "UPDATE sc_trx.jurnal_hd
                SET status = 'POSTED', updatedby = ?, updateddate = CURRENT_TIMESTAMP
              WHERE id = ? AND status = 'DRAFT'",
            [$user, $jurnalId]
        );

        $check = $this->closingRow(
            "SELECT BTRIM(h.status) AS status,
                    ROUND(COALESCE(h.total_debet, 0), 2)  AS total_debet,
                    ROUND(COALESCE(h.total_kredit, 0), 2) AS total_kredit,
                    (SELECT COUNT(*) FROM sc_trx.jurnal_dt d
                      WHERE d.jurnal_id = h.id AND BTRIM(d.status) = 'POSTED') AS posted_lines,
                    (SELECT COUNT(*) FROM sc_trx.jurnal_dt d
                      WHERE d.jurnal_id = h.id) AS total_lines
               FROM sc_trx.jurnal_hd h
              WHERE h.id = ?",
            [$jurnalId]
        );

        if (!$check) {
            throw new \Exception('Jurnal penutup gagal dibuat (header tidak ditemukan setelah insert).');
        }
        if (strtoupper(trim($check['status'])) !== 'POSTED') {
            throw new \Exception('Jurnal penutup gagal diposting (status header ' . $check['status'] . ').');
        }
        if ((int) $check['total_lines'] === 0 || (int) $check['posted_lines'] !== (int) $check['total_lines']) {
            throw new \Exception('Jurnal penutup gagal diposting (detail belum berstatus POSTED).');
        }
        if (abs($this->closingCents($check['total_debet']) - $this->closingCents($check['total_kredit'])) > 1) {
            throw new \Exception('Jurnal penutup tidak balance; transaksi dibatalkan.');
        }

        return [
            'id'           => $jurnalId,
            'docno'        => $meta['docno'],
            'uniqueid'     => $meta['uniqueid'],
            'status'       => 'POSTED',
            'total_debet'  => $check['total_debet'],
            'total_kredit' => $check['total_kredit'],
            'lines'        => (int) $check['total_lines'],
        ];
    }

    /* =====================================================================
     * LAPORAN HASIL CLOSING & REKONSILIASI SALDO AWAL
     * ===================================================================== */
    private function closingQueryStatus($idurut)
    {
        $row = $this->closingRow(
            "SELECT COALESCE(NULLIF(BTRIM(status_closing), ''), '') AS status_closing
               FROM sc_trx.closeperiod WHERE idurut = ?",
            [(int) $idurut]
        );

        return $row ? strtoupper(trim($row['status_closing'])) : '';
    }

    private function closingReportData(array $p)
    {
        $plan    = $this->closingBuildPlan($p);
        $periode = $p['periode'];
        $end     = $p['end'];

        $coaMap  = $this->closingCoaMap();
        $ruleMap = $this->closingCoaRuleMap();

        $cumBefore = [];
        foreach ($this->closingCumulativeRows($end, true) as $r) {
            $cumBefore[trim((string) $r['idcoa'])] = $this->closingCents($r['net']);
        }
        $cumAfter = [];
        foreach ($this->closingCumulativeRows($end, false) as $r) {
            $cumAfter[trim((string) $r['idcoa'])] = $this->closingCents($r['net']);
        }

        $journals = $this->closingJournalByPeriode($periode, 30);

        $closing  = null;
        $reversal = null;
        foreach ($journals as $j) {
            $jt = strtoupper(trim($j['journal_type']));
            if ($closing === null && $jt === $this->jurnalClosing) {
                $closing = $j;
            }
        }
        if ($closing) {
            /* Reversal harus cocok dengan dokumen closing terpilih (bukan reversal
               dari closing lama pada periode yang sama). */
            foreach ($journals as $j) {
                $jt = strtoupper(trim($j['journal_type']));
                if ($jt === $this->jurnalReversal
                    && trim((string) $j['ref_docno']) === trim((string) $closing['docno'])) {
                    $reversal = $j;
                    break;
                }
            }
        }

        $closingLines  = $closing ? $this->closingJournalLines($closing['id']) : [];
        $reversalLines = $reversal ? $this->closingJournalLines($reversal['id']) : [];

        $hasJournal = (bool) $closing;
        $closingPosted = $closing
            && strtoupper(trim($closing['status'])) === 'POSTED'
            && !($reversal && strtoupper(trim($reversal['status'])) === 'POSTED');

        $source = [];
        if (!empty($closingLines)) {
            foreach ($closingLines as $l) {
                $source[trim($l['idcoa'])] = [
                    'idcoa'  => trim($l['idcoa']),
                    'nmcoa'  => $l['nmcoa'],
                    'debet'  => $this->closingCents($l['debet']),
                    'kredit' => $this->closingCents($l['kredit']),
                    'role'   => trim($l['account_role']),
                ];
            }
        } else {
            foreach ($plan['lines'] as $l) {
                $source[$l['idcoa']] = [
                    'idcoa'  => $l['idcoa'],
                    'nmcoa'  => $l['nmcoa'],
                    'debet'  => $l['debet'],
                    'kredit' => $l['kredit'],
                    'role'   => $l['role'],
                ];
            }
        }

        $accounts = [];
        foreach ($source as $idcoa => $l) {
            $idcoa = (string) $idcoa;
            $coa  = $coaMap[$idcoa] ?? null;
            $type = $coa ? $this->closingClassify($idcoa, $coa, $coaMap, $ruleMap[$idcoa] ?? '') : 'UNKNOWN';
            $before = $cumBefore[$idcoa] ?? 0;
            $after  = $hasJournal ? ($cumAfter[$idcoa] ?? $before) : $before + ($l['debet'] - $l['kredit']);

            $accounts[] = [
                'idcoa'     => $idcoa,
                'nmcoa'     => $coa['nmcoa'] ?? $l['nmcoa'],
                'kelompok'  => $this->closingTypeLabel($type),
                'sebelum_c' => $before,
                'debet_c'   => $l['debet'],
                'kredit_c'  => $l['kredit'],
                'sesudah_c' => $after,
                'role'      => $l['role'],
            ];
        }
        usort($accounts, function ($a, $b) {
            return strcmp($a['idcoa'], $b['idcoa']);
        });

        $reconBefore = $this->closingBalanceBuckets($cumBefore, $coaMap, $ruleMap);
        $reconAfter  = $hasJournal
            ? $this->closingBalanceBuckets($cumAfter, $coaMap, $ruleMap)
            : $plan['recon']['projection'];

        $selisih = $reconAfter['neraca'] + $reconAfter['unknown'] - $reconAfter['coa_331201'];

        $rows = [
            ['label' => 'Total COA Neraca (selain 331201)', 'akhir_c' => $reconAfter['neraca'],    'awal_c' => $reconAfter['neraca']],
            ['label' => 'Total COA Pendapatan',             'akhir_c' => $reconAfter['pendapatan'], 'awal_c' => $reconAfter['pendapatan']],
            ['label' => 'Total COA HPP/Biaya',              'akhir_c' => $reconAfter['hpp_biaya'],  'awal_c' => $reconAfter['hpp_biaya']],
            ['label' => 'COA 331201 - Laba/Rugi Berjalan',  'akhir_c' => $reconAfter['coa_331201'], 'awal_c' => $reconAfter['coa_331201']],
        ];

        return [
            'periode'    => $periode,
            'label'      => $p['label'],
            'start'      => $p['start'],
            'end'        => $p['end'],
            'idurut'     => $plan['idurut'],
            'status'     => $plan['status'],
            'flagproses' => $plan['flagproses'],
            'period'     => $plan['period'],
            'journal'    => $closing,
            'journal_lines' => $closingLines,
            'reversal'   => $reversal,
            'reversal_lines' => $reversalLines,
            'closing_posted' => $closingPosted,
            'accounts'   => $accounts,
            'recon_before' => $reconBefore,
            'recon_after'  => $reconAfter,
            'recon_rows'   => $rows,
            'selisih_c'    => $selisih,
            'balance_ok'   => $selisih === 0,
            'journals'     => $journals,
            'log'          => $plan['idurut'] > 0 ? $this->closingLog($plan['idurut'], 200) : [],
            'plan'         => $plan,
        ];
    }

    /* =====================================================================
     * ENDPOINT: STEP 2 & 3 - VALIDASI + PREVIEW JURNAL PENUTUP
     * ===================================================================== */
    public function closingPreview()
    {
        $p = $this->closingResolvePeriode();

        if (!$p) {
            return $this->closingJson(false, 'Bulan/tahun periode tidak valid.');
        }

        try {
            $plan = $this->closingBuildPlan($p);

            return $this->closingJson(
                true,
                $plan['ok']
                    ? 'Validasi closing lolos. Jurnal penutup siap diproses.'
                    : 'Validasi closing menemukan masalah yang harus diperbaiki.',
                [
                    'plan'     => $plan,
                    'journals' => $this->closingJournalByPeriode($p['periode'], 30),
                ]
            );
        } catch (\Throwable $e) {
            return $this->closingJson(false, 'Gagal validasi closing: ' . $this->closingErrorText($e));
        }
    }

    /* =====================================================================
     * ENDPOINT: STEP 4 - PROSES TUTUP BULAN (ATOMIC)
     * ===================================================================== */
    public function closingExecute()
    {
        $nama = $this->closingNama();
        $p    = $this->closingResolvePeriode();

        if (!$p) {
            return $this->closingJson(false, 'Bulan/tahun periode tidak valid.');
        }
        if ($nama === '') {
            return $this->closingJson(false, 'Sesi login tidak valid. Silakan login ulang.');
        }

        $approver = trim((string) $this->request->getPost('approver'));
        if ($approver === '') {
            $approver = $nama;
        }

        $this->closingTransStart();

        try {
            /* Kunci per periode: mencegah double posting dari request bersamaan */
            $this->closingExec("SELECT pg_advisory_xact_lock(hashtext(?))", ['CLOSING|' . $p['periode']]);

            $register = $this->closingRow(
                "SELECT sc_trx.fn_register_closeperiod(?, ?::date, ?::date, ?) AS idurut",
                [$p['periode'], $p['start'], $p['end'], $nama]
            );
            $idurut = isset($register['idurut']) ? (int) $register['idurut'] : 0;
            if ($idurut <= 0) {
                throw new \Exception('Registrasi periode closing gagal.');
            }

            $plan           = $this->closingBuildPlan($p);
            $plan['idurut'] = $idurut;

            if (!$plan['ok']) {
                throw new \Exception('Validasi closing gagal. ' . implode(' | ', $plan['blocking']));
            }

            $journal = null;

            if (count($plan['lines']) > 0) {
                $uniqueid = 'CLSPER-' . md5('CLOSEPERIOD|' . $idurut . '|' . (int) $plan['attempt']);
                $docno    = $this->closingNextDocno('CLS', $p['periode']);

                $journal = $this->closingPostJournal([
                    'uniqueid'           => $uniqueid,
                    'docno'              => $docno,
                    'doctype'            => $this->doctypeClosing,
                    'journal_type'       => $this->jurnalClosing,
                    'trxdate'            => $p['end'],
                    'type_in_out'        => 'OUT',
                    'ref_docno'          => $p['periode'],
                    'ref_doctype'        => $this->refDoctype,
                    'keterangan'         => 'Jurnal penutup bulanan periode ' . $p['periode'] . ' (' . $p['label'] . ')',
                    'source_description' => 'Tutup bulan otomatis dari jurnal POSTED',
                ], $plan['lines'], $nama);
            }

            /* closing_debet / closing_kredit = Trial Balance periode */
            $tb = $this->closingTrialBalance($p['start'], $p['end']);
            $this->closingExec(
                "UPDATE sc_trx.closeperiod
                    SET closing_debet = ?, closing_kredit = ?, updateby = ?, updatedate = CURRENT_TIMESTAMP
                  WHERE idurut = ?",
                [$this->closingMoney($tb['total_debet']), $this->closingMoney($tb['total_kredit']), $nama, $idurut]
            );

            if ($this->closingQueryStatus($idurut) !== 'CHECKING') {
                $this->closingExec("SELECT sc_trx.fn_start_period_closing(?, ?)", [$idurut, $nama]);
            }
            if ($this->closingQueryStatus($idurut) === 'CHECKING') {
                $this->closingExec("SELECT sc_trx.fn_submit_period_closing_review(?, ?)", [$idurut, $nama]);
            }
            $this->closingExec("SELECT sc_trx.fn_close_accounting_period(?, ?, ?)", [$idurut, $nama, $approver]);

            $this->closingLogWrite($idurut, 'EXECUTE_CLOSING', 'OPEN', 'CLOSED', $nama,
                'Tutup bulan otomatis berhasil (jurnal penutup + saldo awal + status CLOSED).', [
                    'jurnal_id'            => $journal['id'] ?? null,
                    'docno'                => $journal['docno'] ?? null,
                    'laba_rugi'            => $this->closingMoney($plan['summary']['laba_rugi_buku_c']),
                    'jumlah_coa'           => $plan['summary']['jumlah_coa'],
                    'saldo_331201_sesudah' => $this->closingMoney($plan['summary']['saldo_331201_sesudah_c']),
                    'approved_by'          => $approver,
                ]);

            $this->closingTransComplete();

            $report = null;
            try {
                $report = $this->closingReportData($p);
            } catch (\Throwable $e) {
                $report = null; // closing sudah commit; laporan gagal dimuat tidak membatalkan proses
            }

            return $this->closingJson(
                true,
                'Tutup bulan periode ' . $p['periode'] . ' (' . $p['label'] . ') BERHASIL. Periode kini CLOSED.',
                [
                    'journal' => $journal,
                    'report'  => $report,
                ]
            );
        } catch (\Throwable $e) {
            $errText = $this->closingErrorText($e);
            $this->db->transRollback();

            return $this->closingJson(false, 'Tutup bulan GAGAL: ' . $errText);
        }
    }

    /* =====================================================================
     * ENDPOINT: BUKA KEMBALI PERIODE (REOPEN + REVERSAL AUDITABLE)
     * ===================================================================== */
    public function closingReopen()
    {
        $nama   = $this->closingNama();
        $p      = $this->closingResolvePeriode();
        $reason = trim((string) $this->request->getPost('reason'));

        if (!$p) {
            return $this->closingJson(false, 'Bulan/tahun periode tidak valid.');
        }
        if ($nama === '') {
            return $this->closingJson(false, 'Sesi login tidak valid. Silakan login ulang.');
        }
        if ($reason === '') {
            return $this->closingJson(false, 'Alasan buka kembali (reopen) wajib diisi untuk audit.');
        }

        $this->closingTransStart();

        try {
            $this->closingExec("SELECT pg_advisory_xact_lock(hashtext(?))", ['CLOSING|' . $p['periode']]);

            $period = $this->closingPeriodRow($p['periode']);
            if (!$period) {
                throw new \Exception('Periode belum pernah diregistrasi.');
            }

            $idurut = (int) $period['idurut'];
            $status = strtoupper(trim($period['status_closing']));
            if ($status !== 'CLOSED') {
                throw new \Exception('Hanya periode CLOSED yang dapat dibuka kembali (status saat ini ' . $status . ').');
            }

            $active = $this->closingActiveJournal($p['periode']);

            /* Reopen lebih dulu (unlock periode) agar reversal bertanggal periode
               ini tidak ditolak trigger trg_guard_closed_period_jurnal. */
            $this->closingExec("SELECT sc_trx.fn_reopen_accounting_period(?, ?, ?)", [$idurut, $nama, $reason]);

            $reversal = null;

            if ($active) {
                $revUnique = 'CLSREV-' . md5($active['uniqueid']);
                $exists    = $this->closingRow("SELECT id FROM sc_trx.jurnal_hd WHERE uniqueid = ? LIMIT 1", [$revUnique]);

                if (!$exists) {
                    $revLines = [];
                    foreach ($this->closingJournalLines($active['id']) as $l) {
                        $deb = $this->closingCents($l['debet']);
                        $krd = $this->closingCents($l['kredit']);
                        if ($deb === 0 && $krd === 0) {
                            continue;
                        }
                        $revLines[] = [
                            'idcoa'      => trim($l['idcoa']),
                            'debet'      => $krd,
                            'kredit'     => $deb,
                            'keterangan' => 'Pembalikan: ' . trim($l['keterangan']),
                            'role'       => trim($l['account_role']) !== '' ? trim($l['account_role']) : 'CLOSING_REVERSAL',
                        ];
                    }

                    $reversal = $this->closingPostJournal([
                        'uniqueid'           => $revUnique,
                        'docno'              => $this->closingNextDocno('CLR', $p['periode']),
                        'doctype'            => $this->doctypeClosing,
                        'journal_type'       => $this->jurnalReversal,
                        'trxdate'            => $p['end'],
                        'type_in_out'        => 'IN',
                        'ref_docno'          => trim($active['docno']),
                        'ref_doctype'        => $this->doctypeClosing,
                        'keterangan'         => 'Pembalikan jurnal penutup ' . trim($active['docno']) . ' periode ' . $p['periode'],
                        'source_description' => 'Reopen periode - reversal auditable',
                    ], $revLines, $nama);
                }
            }

            $this->closingLogWrite($idurut, 'REOPEN_REVERSAL', 'CLOSED', 'REOPENED', $nama, $reason, [
                'closing_docno'  => $active['docno'] ?? null,
                'reversal_docno' => $reversal['docno'] ?? null,
                'reversal_id'    => $reversal['id'] ?? null,
            ]);

            $this->closingTransComplete();

            $report = null;
            try {
                $report = $this->closingReportData($p);
            } catch (\Throwable $e) {
                $report = null;
            }

            return $this->closingJson(
                true,
                'Periode ' . $p['periode'] . ' berhasil dibuka kembali (REOPENED).'
                    . ($reversal ? ' Reversal jurnal ' . $reversal['docno'] . ' telah diposting.' : ''),
                [
                    'reversal' => $reversal,
                    'report'   => $report,
                ]
            );
        } catch (\Throwable $e) {
            $errText = $this->closingErrorText($e);
            $this->db->transRollback();

            return $this->closingJson(false, 'Buka kembali GAGAL: ' . $errText);
        }
    }

    /* =====================================================================
     * ENDPOINT: LAPORAN HASIL CLOSING
     * ===================================================================== */
    public function closingReport()
    {
        $p = $this->closingResolvePeriode();

        if (!$p) {
            return $this->closingJson(false, 'Bulan/tahun periode tidak valid.');
        }

        try {
            return $this->closingJson(true, 'Laporan closing berhasil diambil.', [
                'report' => $this->closingReportData($p),
            ]);
        } catch (\Throwable $e) {
            return $this->closingJson(false, 'Gagal mengambil laporan closing: ' . $this->closingErrorText($e));
        }
    }

    /* =====================================================================
     * KOMPATIBILITAS ENDPOINT LAMA
     * ===================================================================== */
    /* Proses tutup bulan 1 klik (endpoint lama -> engine baru) */
    public function processTutupBulan()
    {
        return $this->closingExecute();
    }

    /* Registrasi / update rentang tanggal periode */
    public function registerClosingPeriod()
    {
        $nama = $this->closingNama();
        $p    = $this->closingResolvePeriode();

        if (!$p) {
            return $this->closingJson(false, 'Bulan/tahun periode tidak valid.');
        }
        if ($nama === '') {
            return $this->closingJson(false, 'Sesi login tidak valid. Silakan login ulang.');
        }

        $this->closingTransStart();

        try {
            $row = $this->closingRow(
                "SELECT sc_trx.fn_register_closeperiod(?, ?::date, ?::date, ?) AS idurut",
                [$p['periode'], $p['start'], $p['end'], $nama]
            );
            $this->closingTransComplete();

            $idurut = isset($row['idurut']) ? (int) $row['idurut'] : 0;

            return $this->closingJson(true,
                'Periode ' . $p['periode'] . ' (' . date('d-m-Y', strtotime($p['start'])) . ' s/d '
                    . date('d-m-Y', strtotime($p['end'])) . ') berhasil diregistrasi.',
                ['idurut' => $idurut, 'plan' => $this->closingBuildPlan($p)]);
        } catch (\Throwable $e) {
            $errText = $this->closingErrorText($e);
            $this->db->transRollback();

            return $this->closingJson(false, 'Gagal registrasi periode: ' . $errText);
        }
    }

    /* Diagnostik read-only (fungsi database existing) */
    public function getClosingDiagnostics()
    {
        $idurut = (int) $this->request->getPost('idurut');

        if ($idurut <= 0) {
            return $this->closingJson(false, 'Periode belum diregistrasi.');
        }

        try {
            $period = $this->closingRow(
                "SELECT idurut, BTRIM(periode::TEXT) AS periode, tanggal_mulai, tanggal_akhir,
                        COALESCE(NULLIF(BTRIM(status_closing), ''), 'OPEN') AS status_closing,
                        COALESCE(NULLIF(BTRIM(flagproses), ''), 'OPEN') AS flagproses
                   FROM sc_trx.closeperiod WHERE idurut = ?",
                [$idurut]
            );

            if (!$period) {
                return $this->closingJson(false, 'Periode tidak ditemukan.');
            }

            $diagnostics = $this->closingRows(
                "SELECT check_code, metric_name, metric_value, detail
                   FROM sc_trx.fn_period_closing_diagnostics(?)",
                [$idurut]
            );

            $tb = $this->closingRow(
                "SELECT total_debet, total_kredit, selisih, jurnal_tidak_balance
                   FROM sc_trx.fn_period_closing_trial_balance(?)",
                [$idurut]
            );

            return $this->closingJson(true, 'Diagnostik periode berhasil diambil.', [
                'periode'      => $period,
                'diagnostics'  => $diagnostics,
                'trialbalance' => $tb,
            ]);
        } catch (\Throwable $e) {
            return $this->closingJson(false, 'Gagal mengambil diagnostik: ' . $this->closingErrorText($e));
        }
    }

    public function startClosingPeriod()
    {
        return $this->closingStep('start');
    }

    public function closeClosingPeriod()
    {
        return $this->closingStep('close');
    }

    /* Reopen lama diarahkan ke engine reopen + reversal (auditable) */
    public function reopenClosingPeriod()
    {
        return $this->closingReopen();
    }

    /* Eksekutor tahapan closing legacy (start / close) */
    private function closingStep($step)
    {
        $nama   = $this->closingNama();
        $idurut = (int) $this->request->getPost('idurut');
        $reason = trim((string) $this->request->getPost('reason'));

        if ($idurut <= 0) {
            return $this->closingJson(false, 'Periode belum diregistrasi.');
        }

        $db = $this->db;
        $this->closingTransStart();

        try {
            switch ($step) {
                case 'start':
                    $this->closingExec("SELECT sc_trx.fn_start_period_closing(?, ?)", [$idurut, $nama]);
                    $message = 'Periode masuk tahap CHECKING.';
                    break;

                case 'close':
                    $approver = trim((string) $this->request->getPost('approver'));
                    if ($approver === '') {
                        $approver = $nama;
                    }

                    if (!in_array($this->closingQueryStatus($idurut), ['CHECKING', 'REVIEW'], true)) {
                        $this->closingExec("SELECT sc_trx.fn_start_period_closing(?, ?)", [$idurut, $nama]);
                    }

                    $tb = $this->closingRow(
                        "SELECT total_debet, total_kredit FROM sc_trx.fn_period_closing_trial_balance(?)",
                        [$idurut]
                    );

                    $this->closingExec(
                        "UPDATE sc_trx.closeperiod
                            SET closing_debet = ?, closing_kredit = ?, updateby = ?, updatedate = CURRENT_TIMESTAMP
                          WHERE idurut = ?",
                        [$tb['total_debet'], $tb['total_kredit'], $nama, $idurut]
                    );

                    if ($this->closingQueryStatus($idurut) !== 'REVIEW') {
                        $this->closingExec("SELECT sc_trx.fn_submit_period_closing_review(?, ?)", [$idurut, $nama]);
                    }

                    $this->closingExec("SELECT sc_trx.fn_close_accounting_period(?, ?, ?)", [$idurut, $nama, $approver]);
                    $message = 'Periode berhasil ditutup (CLOSED).';
                    break;

                case 'reopen':
                    if ($reason === '') {
                        throw new \Exception('Alasan buka kembali periode wajib diisi.');
                    }
                    $this->closingExec("SELECT sc_trx.fn_reopen_accounting_period(?, ?, ?)", [$idurut, $nama, $reason]);
                    $message = 'Periode berhasil dibuka kembali (REOPENED).';
                    break;

                default:
                    throw new \Exception('Tahapan closing tidak dikenal.');
            }

            $this->closingTransComplete();

            return $this->closingJson(true, $message, ['idurut' => $idurut]);
        } catch (\Throwable $e) {
            $errText = $this->closingErrorText($e);
            $db->transRollback();

            return $this->closingJson(false, 'Gagal proses: ' . $errText);
        }
    }

    /* Jurnal penutup tahunan DRAFT (fungsi database existing, legacy) */
    public function prepareYearEndClosing()
    {
        $nama   = $this->closingNama();
        $idurut = (int) $this->request->getPost('idurut');
        $coa    = trim((string) $this->request->getPost('coa'));

        if ($idurut <= 0) {
            return $this->closingJson(false, 'Periode belum diregistrasi.');
        }
        if ($coa === '') {
            return $this->closingJson(false, 'COA laba/rugi (akun lawan jurnal penutup) wajib diisi.');
        }

        $this->closingTransStart();

        try {
            $row = $this->closingRow(
                "SELECT sc_trx.fn_prepare_year_end_close(?, ?, ?) AS jurnal_id",
                [$idurut, $nama, $coa]
            );
            $this->closingTransComplete();

            $jurnalId = isset($row['jurnal_id']) ? (int) $row['jurnal_id'] : 0;

            return $this->closingJson(true,
                'Jurnal penutup tahunan berhasil dibuat dengan status DRAFT.',
                ['idurut' => $idurut, 'jurnal_id' => $jurnalId]);
        } catch (\Throwable $e) {
            $errText = $this->closingErrorText($e);
            $this->db->transRollback();

            return $this->closingJson(false, 'Gagal membuat jurnal penutup: ' . $errText);
        }
    }

    /* Detail jurnal penutup (header + baris) */
    public function getClosingYearEndJournal()
    {
        $jurnalId = (int) $this->request->getPost('jurnal_id');

        if ($jurnalId <= 0) {
            return $this->closingJson(false, 'Jurnal penutup tidak valid.');
        }

        try {
            $header = $this->closingJournalHeader($jurnalId);
            if (!$header) {
                return $this->closingJson(false, 'Jurnal penutup tidak ditemukan.');
            }

            return $this->closingJson(true, 'Detail jurnal penutup berhasil diambil.', [
                'detail' => ['header' => $header, 'lines' => $this->closingJournalLines($jurnalId)],
            ]);
        } catch (\Throwable $e) {
            return $this->closingJson(false, 'Gagal mengambil detail jurnal: ' . $this->closingErrorText($e));
        }
    }

    /* Simpan klasifikasi COA closing (BS / PNL) - legacy "Klasifikasi Cepat" */
    public function saveClosingCoaRule()
    {
        $nama   = $this->closingNama();
        $idcoa  = trim((string) $this->request->getPost('idcoa'));
        $kelas  = strtoupper(trim((string) $this->request->getPost('account_class')));
        $active = trim((string) $this->request->getPost('active'));
        $ket    = trim((string) $this->request->getPost('description'));

        if ($idcoa === '') {
            return $this->closingJson(false, 'Kode akun (COA) wajib diisi.');
        }
        if (!in_array($kelas, ['PNL', 'BS'], true)) {
            return $this->closingJson(false, 'Kelas akun harus PNL atau BS.');
        }

        $aktif = ($active === '0' || strtoupper($active) === 'FALSE' || strtoupper($active) === 'N') ? false : true;

        $this->closingTransStart();

        try {
            $coa = $this->closingRow(
                "SELECT BTRIM(idcoa::TEXT) AS idcoa, COALESCE(BTRIM(nmcoa::TEXT), '') AS nmcoa
                   FROM sc_mst.coa
                  WHERE BTRIM(idcoa::TEXT) = ?",
                [$idcoa]
            );

            if (!$coa) {
                throw new \Exception('COA ' . $idcoa . ' tidak ditemukan pada master COA.');
            }
            if ($ket === '') {
                $ket = $coa['nmcoa'];
            }

            $this->closingExec(
                "INSERT INTO sc_trx.period_closing_coa_rule
                    (idcoa, account_class, active, description, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                 ON CONFLICT (idcoa) DO UPDATE
                    SET account_class = EXCLUDED.account_class,
                        active        = EXCLUDED.active,
                        description   = EXCLUDED.description,
                        updated_by    = ?,
                        updated_at    = CURRENT_TIMESTAMP",
                [$idcoa, $kelas, $aktif ? 'true' : 'false', $ket, $nama, $nama]
            );

            $this->closingTransComplete();

            return $this->closingJson(true, 'Klasifikasi COA ' . $idcoa . ' disimpan sebagai ' . $kelas . '.');
        } catch (\Throwable $e) {
            $errText = $this->closingErrorText($e);
            $this->db->transRollback();

            return $this->closingJson(false, 'Gagal menyimpan klasifikasi COA: ' . $errText);
        }
    }
}
