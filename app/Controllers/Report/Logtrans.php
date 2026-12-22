<?php

namespace App\Controllers\Report;

use App\Controllers\BaseController;

/**
 * =========================================================
 * LAPORAN LOG TRANSAKSI (menu I.H.I.1)
 * ---------------------------------------------------------
 * Sumber data : sc_log.logtrans
 * Kolom JSON  : snapshot client / request / environment /
 *               application (dipakai untuk tampilan detail).
 *
 * Halaman : report/logtrans/historylog
 * =========================================================
 */
class Logtrans extends BaseController
{
    private $kodeMenu     = 'I.H.I.1';
    private $versiRelease = 'I.H.I.1/01';

    /* =========================================================
       HALAMAN LAPORAN
       ========================================================= */
    public function historylog()
    {
        $data = $this->commonData();
        $data['title']        = 'Laporan Log Transaksi';
        $data['jenisLaporan'] = 'logtrans';

        /* default periode: awal s/d akhir bulan tanggal login */
        $logindate = $this->session->get('logindate') ?? date('Y-m-d');
        $tglAwal   = date('Y-m-01', strtotime($logindate));
        $tglAkhir  = date('Y-m-t', strtotime($logindate));
        $data['tglRangeDefault'] = date('d-m-Y', strtotime($tglAwal))
                                 . ' - ' . date('d-m-Y', strtotime($tglAkhir));

        /* whitelist IP: IP di daftar ini tidak ditandai merah pada tabel */
        $whitelist               = $this->readWhitelistIpRows();
        $data['whitelistIpRows'] = $whitelist['rows'];

        /* pilihan filter (read-only) */
        $data['listModul'] = $this->db->query("
            SELECT DISTINCT TRIM(modul) AS val
            FROM sc_log.logtrans
            WHERE modul IS NOT NULL AND TRIM(modul) <> ''
            ORDER BY 1
        ")->getResultArray();

        $data['listAksi'] = $this->db->query("
            SELECT DISTINCT TRIM(action) AS val
            FROM sc_log.logtrans
            WHERE action IS NOT NULL AND TRIM(action) <> ''
            ORDER BY 1
        ")->getResultArray();

        $data['listUser'] = $this->db->query("
            SELECT DISTINCT TRIM(inputby) AS val
            FROM sc_log.logtrans
            WHERE inputby IS NOT NULL AND TRIM(inputby) <> ''
            ORDER BY 1
        ")->getResultArray();

        return $this->template->render('report/logtrans/v_historylog', $data);
    }

    /* =========================================================
       HEADER / BREADCRUMB / VERSION (READ-ONLY)
       Catatan: tidak memakai fiky_version->version() karena
       fungsi tersebut dapat INSERT/UPDATE sc_mst.version.
       ========================================================= */
    private function commonData()
    {
        $data = [];
        $dtlbranch      = $this->m_global->q_branch()->getRowArray();
        $data['branch'] = $dtlbranch['branch'] ?? '';

        $nama     = trim((string) $this->session->get('nama'));
        $kodemenu = $this->kodeMenu;

        $x = $this->fiky_menu->menus($kodemenu, $this->versiRelease, $nama);
        $data['x']        = $x['rows'];
        $data['y']        = $x['res'];
        $data['t']        = $x['xn'];
        $data['kodemenu'] = $kodemenu;
        $data['nama']     = $nama;

        $versirow = $this->db->query(
            "SELECT vrelease FROM sc_mst.version WHERE TRIM(kodemenu) = ? LIMIT 1",
            [$kodemenu]
        )->getRowArray();
        $versidb  = trim((string) ($versirow['vrelease'] ?? ''));
        $data['version'] = $versidb !== '' ? $versidb : $this->versiRelease;

        /* akses */
        $role = trim((string) $this->session->get('roleid'));
        $data['dtl_akses'] = $this->m_role->detail_user_akses($role, $kodemenu)->getRowArray();

        $data['message'] = '';

        return $data;
    }

    /* =========================================================
       QUERY DASAR
       Parameter berurutan: tgl awal, tgl akhir, modul, aksi,
       user, keyword, lalu bind filter kolom.
       ========================================================= */
    private function buildQueryHistoryLog($filterSql = '')
    {
        return "
        SELECT
            l.id_serial,
            l.inputdate,
            TO_CHAR(l.inputdate, 'DD/MM/YYYY') AS tanggal,
            TO_CHAR(l.inputdate, 'HH24:MI:SS') AS jam,
            TRIM(COALESCE(l.docno, ''))        AS docno,
            TRIM(COALESCE(l.modul, ''))        AS modul,
            TRIM(COALESCE(l.menu, ''))         AS menu,
            TRIM(COALESCE(l.action, ''))       AS action,
            TRIM(COALESCE(l.inputby, ''))      AS inputby,
            TRIM(COALESCE(l.username, ''))     AS username,
            TRIM(COALESCE(l.ip, ''))           AS ip,
            TRIM(COALESCE(l.uniqueid, ''))     AS uniqueid,
            COALESCE(l.json, '')               AS json_data
        FROM sc_log.logtrans l
        WHERE l.inputdate >= ?::timestamp
          AND l.inputdate <  (?::date + INTERVAL '1 day')
          AND (? = '' OR TRIM(COALESCE(l.modul, ''))   = ?)
          AND (? = '' OR TRIM(COALESCE(l.action, ''))  = ?)
          AND (? = '' OR TRIM(COALESCE(l.inputby, '')) = ?)
          AND (? = '' OR (
                TRIM(COALESCE(l.docno, ''))    ILIKE ?
             OR TRIM(COALESCE(l.menu, ''))     ILIKE ?
             OR TRIM(COALESCE(l.inputby, ''))  ILIKE ?
             OR TRIM(COALESCE(l.username, '')) ILIKE ?
             OR TRIM(COALESCE(l.ip, ''))       ILIKE ?
          ))
          {$filterSql}
        ORDER BY l.inputdate DESC, l.id_serial DESC";
    }

    private function baseBinds($tglAwal, $tglAkhir, $modul, $aksi, $user, $keyword)
    {
        $keyword = trim((string) $keyword);
        $kwLike  = $keyword !== '' ? '%' . $keyword . '%' : '';

        return [
            $tglAwal, $tglAkhir,
            $modul, $modul,
            $aksi, $aksi,
            $user, $user,
            $keyword,
            $kwLike, $kwLike, $kwLike, $kwLike, $kwLike,
        ];
    }

    private function resolveDateRange($tglrange)
    {
        $dates    = array_map('trim', explode(' - ', (string) $tglrange));
        $tglAwal  = !empty($dates[0]) ? date('Y-m-d', strtotime($dates[0])) : date('Y-m-01');
        $tglAkhir = !empty($dates[1]) ? date('Y-m-d', strtotime($dates[1])) : date('Y-m-t');

        return [$tglAwal, $tglAkhir];
    }

    /* =========================================================
       WHITELIST FILTER KOLOM (Excel-style header filter)
       ========================================================= */
    private function logFilterColumns()
    {
        return [
            'tanggal' => ['expr' => "TO_CHAR(l.inputdate, 'DD/MM/YYYY')", 'alias' => 'tanggal'],
            'docno'   => ['expr' => "TRIM(COALESCE(l.docno, ''))",       'alias' => 'docno'],
            'modul'   => ['expr' => "TRIM(COALESCE(l.modul, ''))",       'alias' => 'modul'],
            'menu'    => ['expr' => "TRIM(COALESCE(l.menu, ''))",        'alias' => 'menu'],
            'action'  => ['expr' => "TRIM(COALESCE(l.action, ''))",      'alias' => 'action'],
            'inputby' => ['expr' => "TRIM(COALESCE(l.inputby, ''))",     'alias' => 'inputby'],
            'ip'      => ['expr' => "TRIM(COALESCE(l.ip, ''))",          'alias' => 'ip'],
        ];
    }

    private function parseLogColFilters($raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) return [];
        } elseif (is_array($raw)) {
            $decoded = $raw;
        } else {
            return [];
        }

        $allowed = $this->logFilterColumns();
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

    private function buildLogColFilterSql(array $filters, $excludeColumn = null)
    {
        $allowed = $this->logFilterColumns();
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

    /* =========================================================
       PARSE KOLOM JSON -> FIELD RINGKAS UNTUK TABEL
       Struktur: client{ip,user_agent,browser{name,version,
       engine},os{name,version},device{type,manufacturer,model},
       platform}, request{method,url,referer,protocol},
       environment{language,timezone,screen{width,height}},
       application{name,version}
       ========================================================= */
    private function parseJsonMeta($raw)
    {
        $meta = [
            'valid'        => false,
            'client_ip'    => '',
            'user_agent'   => '',
            'browser'      => '',
            'browser_ver'  => '',
            'engine'       => '',
            'os'           => '',
            'os_ver'       => '',
            'device'       => '',
            'manufacturer' => '',
            'model'        => '',
            'platform'     => '',
            'method'       => '',
            'url'          => '',
            'referer'      => '',
            'protocol'     => '',
            'language'     => '',
            'timezone'     => '',
            'screen'       => '',
            'app_name'     => '',
            'app_version'  => '',
            'activity'     => [],
            'data'         => [],
            'raw'          => '',
            /* grup mentah untuk tampilan "semua informasi klien" */
            'client'       => [],
            'request'      => [],
            'environment'  => [],
            'application'  => [],
        ];

        $txt = trim((string) $raw);
        if ($txt === '') return $meta;

        $meta['raw'] = $txt;
        $j = json_decode($txt, true);
        if (!is_array($j)) return $meta;

        $client  = (isset($j['client']) && is_array($j['client'])) ? $j['client'] : [];
        $req     = (isset($j['request']) && is_array($j['request'])) ? $j['request'] : [];
        $env     = (isset($j['environment']) && is_array($j['environment'])) ? $j['environment'] : [];
        $app     = (isset($j['application']) && is_array($j['application'])) ? $j['application'] : [];
        $browser = (isset($client['browser']) && is_array($client['browser'])) ? $client['browser'] : [];
        $os      = (isset($client['os']) && is_array($client['os'])) ? $client['os'] : [];
        $device  = (isset($client['device']) && is_array($client['device'])) ? $client['device'] : [];
        $screen  = (isset($env['screen']) && is_array($env['screen'])) ? $env['screen'] : [];

        $meta['valid']        = true;
        $meta['client_ip']    = (string) ($client['ip'] ?? '');
        $meta['user_agent']   = (string) ($client['user_agent'] ?? '');
        $meta['browser']      = (string) ($browser['name'] ?? '');
        $meta['browser_ver']  = (string) ($browser['version'] ?? '');
        $meta['engine']       = (string) ($browser['engine'] ?? '');
        $meta['os']           = (string) ($os['name'] ?? '');
        $meta['os_ver']       = (string) ($os['version'] ?? '');
        $meta['device']       = (string) ($device['type'] ?? '');
        $meta['manufacturer'] = (string) ($device['manufacturer'] ?? '');
        $meta['model']        = (string) ($device['model'] ?? '');
        $meta['platform']     = (string) ($client['platform'] ?? '');
        $meta['method']       = strtoupper((string) ($req['method'] ?? ''));
        $meta['url']          = (string) ($req['url'] ?? '');
        $meta['referer']      = (string) ($req['referer'] ?? '');
        $meta['protocol']     = (string) ($req['protocol'] ?? '');
        $meta['language']     = (string) ($env['language'] ?? '');
        $meta['timezone']     = (string) ($env['timezone'] ?? '');
        $meta['screen']       = (isset($screen['width']) || isset($screen['height']))
            ? trim(((int) ($screen['width'] ?? 0)) . ' x ' . ((int) ($screen['height'] ?? 0)))
            : '';
        $meta['app_name']     = (string) ($app['name'] ?? '');
        $meta['app_version']  = (string) ($app['version'] ?? '');
        $meta['activity']     = (isset($j['activity']) && is_array($j['activity'])) ? $j['activity'] : [];
        $meta['data']         = (isset($j['data']) && is_array($j['data'])) ? $j['data'] : [];
        $meta['client']       = $client;
        $meta['request']      = $req;
        $meta['environment']  = $env;
        $meta['application']  = $app;

        return $meta;
    }

    /* =========================================================
       PREVIEW (AJAX)
       ========================================================= */
    public function previewHistoryLog()
    {
        $req = $this->request;

        [$tglAwal, $tglAkhir] = $this->resolveDateRange($req->getPost('tglrange'));
        $modul   = trim((string) $req->getPost('modul'));
        $aksi    = trim((string) $req->getPost('aksi'));
        $user    = trim((string) $req->getPost('user'));
        $keyword = trim((string) $req->getPost('keyword'));

        $colFilters = $this->parseLogColFilters($req->getPost('colfilters'));
        $colSql     = $this->buildLogColFilterSql($colFilters);

        $sql   = $this->buildQueryHistoryLog($colSql['sql']);
        $binds = array_merge(
            $this->baseBinds($tglAwal, $tglAkhir, $modul, $aksi, $user, $keyword),
            $colSql['binds']
        );

        $total = (int) ($this->db->query(
            "SELECT COUNT(*) AS n FROM ({$sql}) x",
            $binds
        )->getRowArray()['n'] ?? 0);

        $perpage = (int) $req->getPost('perpage');
        if ($perpage <= 0) $perpage = 25;
        if ($perpage > 500) $perpage = 500;

        $totalPage = max(1, (int) ceil($total / $perpage));
        $page      = max(1, (int) $req->getPost('page'));
        if ($page > $totalPage) $page = $totalPage;

        $rows = $this->db->query(
            $sql . " LIMIT ? OFFSET ?",
            array_merge($binds, [$perpage, ($page - 1) * $perpage])
        )->getResultArray();

        foreach ($rows as $i => $row) {
            $meta = $this->parseJsonMeta($row['json_data'] ?? '');

            $rows[$i]['json_valid']    = $meta['valid'] ? 1 : 0;
            $rows[$i]['browser_label'] = trim($meta['browser'] . ' ' . $meta['browser_ver']);
            $rows[$i]['os_label']      = trim($meta['os'] . ' ' . $meta['os_ver']);
            $rows[$i]['device_label']  = $meta['device'] !== '' ? $meta['device'] : $meta['platform'];
            $rows[$i]['method']        = $meta['method'];
            $rows[$i]['url']           = $meta['url'];
            $rows[$i]['referer']       = $meta['referer'];
            $rows[$i]['screen']        = $meta['screen'];
            $rows[$i]['app_label']     = trim($meta['app_name'] . ' ' . $meta['app_version']);
            unset($rows[$i]['json_data']);
        }

        return $this->response->setJSON([
            'status'    => 'ok',
            'rows'      => $rows,
            'page'      => $page,
            'perpage'   => $perpage,
            'total'     => $total,
            'totalPage' => $totalPage,
            'periode'   => date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . date('d/m/Y', strtotime($tglAkhir)),
        ]);
    }

    /* =========================================================
       DETAIL JSON SATU BARIS LOG (modal)
       ========================================================= */
    public function detailHistoryLog()
    {
        $id = (int) $this->request->getPost('id_serial');
        if ($id <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID log tidak valid.',
            ]);
        }

        $row = $this->db->query("
            SELECT
                l.id_serial,
                TO_CHAR(l.inputdate, 'DD/MM/YYYY HH24:MI:SS') AS waktu,
                TRIM(COALESCE(l.docno, ''))    AS docno,
                TRIM(COALESCE(l.modul, ''))    AS modul,
                TRIM(COALESCE(l.menu, ''))     AS menu,
                TRIM(COALESCE(l.action, ''))   AS action,
                TRIM(COALESCE(l.inputby, ''))  AS inputby,
                TRIM(COALESCE(l.username, '')) AS username,
                TRIM(COALESCE(l.ip, ''))       AS ip,
                TRIM(COALESCE(l.uniqueid, '')) AS uniqueid,
                COALESCE(l.json, '')           AS json_data
            FROM sc_log.logtrans l
            WHERE l.id_serial = ?
            LIMIT 1
        ", [$id])->getRowArray();

        if (empty($row)) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Data log tidak ditemukan.',
            ]);
        }

        $meta = $this->parseJsonMeta($row['json_data'] ?? '');
        unset($row['json_data']);

        return $this->response->setJSON([
            'status' => 'ok',
            'data'   => $row,
            'json'   => [
                'valid'  => $meta['valid'],
                'fields' => [
                    'ip'           => $meta['client_ip'],
                    'user_agent'   => $meta['user_agent'],
                    'browser'      => trim($meta['browser'] . ' ' . $meta['browser_ver']),
                    'engine'       => $meta['engine'],
                    'os'           => trim($meta['os'] . ' ' . $meta['os_ver']),
                    'device'       => $meta['device'],
                    'manufacturer' => $meta['manufacturer'],
                    'model'        => $meta['model'],
                    'platform'     => $meta['platform'],
                    'screen'       => $meta['screen'],
                    'language'     => $meta['language'],
                    'timezone'     => $meta['timezone'],
                    'method'       => $meta['method'],
                    'url'          => $meta['url'],
                    'referer'      => $meta['referer'],
                    'protocol'     => $meta['protocol'],
                    'app_name'     => $meta['app_name'],
                    'app_version'  => $meta['app_version'],
                ],
                /* grup mentah: dipakai untuk menampilkan seluruh informasi klien */
                'client'      => $meta['client'],
                'request'     => $meta['request'],
                'environment' => $meta['environment'],
                'application' => $meta['application'],
                'activity'    => $meta['activity'],
                'data'        => $meta['data'],
            ],
        ]);
    }

    /* =========================================================
       WHITELIST IP (sc_log.whitelist_ip)
       ---------------------------------------------------------
       Tabel dikelola manual melalui sql/sc_log_whitelist_ip.sql.
       Aplikasi hanya membaca/menulis baris, tidak membuat tabel.
       ========================================================= */
    private function whitelistIpTableReady()
    {
        static $ready = null;
        if ($ready !== null) return $ready;

        try {
            $row   = $this->db->query("
                SELECT 1 AS ada
                FROM information_schema.tables
                WHERE table_schema = 'sc_log'
                  AND table_name   = 'whitelist_ip'
                LIMIT 1
            ")->getRowArray();
            $ready = !empty($row);
        } catch (\Throwable $e) {
            $ready = false;
        }

        return $ready;
    }

    private function readWhitelistIpRows()
    {
        if (!$this->whitelistIpTableReady()) {
            return ['ready' => false, 'rows' => []];
        }

        try {
            $rows = $this->db->query("
                SELECT TRIM(ip) AS ip,
                       COALESCE(description, '') AS description
                FROM sc_log.whitelist_ip
                ORDER BY ip
                LIMIT 2000
            ")->getResultArray();

            foreach ($rows as $i => $row) {
                $rows[$i]['ip']          = trim((string) ($row['ip'] ?? ''));
                $rows[$i]['description'] = trim((string) ($row['description'] ?? ''));
            }

            return ['ready' => true, 'rows' => $rows];
        } catch (\Throwable $e) {
            log_message('error', 'Whitelist IP read: ' . $e->getMessage());
            return ['ready' => false, 'rows' => []];
        }
    }

    private function normalizeWhitelistIp($ip)
    {
        $ip = trim((string) $ip);
        if ($ip === '' || strlen($ip) > 50) return '';

        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '';
    }

    private function whitelistJsonError($message, $statusCode = 422)
    {
        return $this->response->setStatusCode($statusCode)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }

    private function whitelistSessionGuard()
    {
        if (trim((string) $this->session->get('nama')) === '') {
            return $this->whitelistJsonError('Sesi login tidak ditemukan. Silakan login ulang.', 401);
        }

        return null;
    }

    public function listWhitelistIp()
    {
        $guard = $this->whitelistSessionGuard();
        if ($guard !== null) return $guard;

        $whitelist = $this->readWhitelistIpRows();
        if (!$whitelist['ready']) {
            return $this->whitelistJsonError(
                'Tabel sc_log.whitelist_ip belum tersedia. Jalankan sql/sc_log_whitelist_ip.sql.',
                503
            );
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'rows'   => $whitelist['rows'],
        ]);
    }

    public function saveWhitelistIp()
    {
        $guard = $this->whitelistSessionGuard();
        if ($guard !== null) return $guard;

        $ip          = $this->normalizeWhitelistIp($this->request->getPost('ip'));
        $description = trim((string) $this->request->getPost('description'));

        if ($ip === '') {
            return $this->whitelistJsonError('Format IP tidak valid.');
        }
        if (!$this->whitelistIpTableReady()) {
            return $this->whitelistJsonError(
                'Tabel sc_log.whitelist_ip belum tersedia. Jalankan sql/sc_log_whitelist_ip.sql.',
                503
            );
        }

        if (function_exists('mb_substr')) {
            $description = mb_substr($description, 0, 500);
        } else {
            $description = substr($description, 0, 500);
        }

        $this->db->transBegin();
        try {
            $exists = $this->db->query(
                "SELECT 1 FROM sc_log.whitelist_ip WHERE LOWER(TRIM(ip)) = LOWER(?) LIMIT 1",
                [$ip]
            )->getRowArray();

            if (!empty($exists)) {
                $this->db->query(
                    "UPDATE sc_log.whitelist_ip SET description = ? WHERE LOWER(TRIM(ip)) = LOWER(?)",
                    [$description, $ip]
                );
                $message = 'Whitelist IP diperbarui.';
            } else {
                $this->db->query(
                    "INSERT INTO sc_log.whitelist_ip (ip, description) VALUES (?, ?)",
                    [$ip, $description]
                );
                $message = 'IP ditambahkan ke whitelist.';
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Whitelist IP save: ' . $e->getMessage());
            return $this->whitelistJsonError('Gagal menyimpan whitelist IP.', 500);
        }

        $whitelist = $this->readWhitelistIpRows();

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => $message,
            'rows'    => $whitelist['rows'],
        ]);
    }

    public function deleteWhitelistIp()
    {
        $guard = $this->whitelistSessionGuard();
        if ($guard !== null) return $guard;

        $ip = $this->normalizeWhitelistIp($this->request->getPost('ip'));

        if ($ip === '') {
            return $this->whitelistJsonError('Format IP tidak valid.');
        }
        if (!$this->whitelistIpTableReady()) {
            return $this->whitelistJsonError(
                'Tabel sc_log.whitelist_ip belum tersedia. Jalankan sql/sc_log_whitelist_ip.sql.',
                503
            );
        }

        try {
            $this->db->query(
                "DELETE FROM sc_log.whitelist_ip WHERE LOWER(TRIM(ip)) = LOWER(?)",
                [$ip]
            );

            if ($this->db->affectedRows() < 1) {
                return $this->whitelistJsonError('IP tidak ditemukan pada whitelist.', 404);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Whitelist IP delete: ' . $e->getMessage());
            return $this->whitelistJsonError('Gagal menghapus whitelist IP.', 500);
        }

        $whitelist = $this->readWhitelistIpRows();

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => 'IP dihapus dari whitelist.',
            'rows'    => $whitelist['rows'],
        ]);
    }

    /* =========================================================
       OPTION FILTER KOLOM (reportcolfilter.js)
       ========================================================= */
    public function filterOptionsLaporanHistoryLog()
    {
        $req = $this->request;
        $src = (strtoupper($req->getMethod()) === 'POST') ? $req->getPost() : $req->getGet();

        $allowed = $this->logFilterColumns();
        $column  = trim((string) ($src['column'] ?? ''));
        if ($column === '' || !isset($allowed[$column])) {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Kolom filter tidak dikenal.',
            ]);
        }

        [$tglAwal, $tglAkhir] = $this->resolveDateRange($src['tglrange'] ?? '');
        $modul   = trim((string) ($src['modul'] ?? ''));
        $aksi    = trim((string) ($src['aksi'] ?? ''));
        $user    = trim((string) ($src['user'] ?? ''));
        $keyword = trim((string) ($src['keyword'] ?? ''));

        $colFilters = $this->parseLogColFilters($src['colfilters'] ?? '');
        $colSql     = $this->buildLogColFilterSql($colFilters, $column);

        $expr  = $allowed[$column]['expr'];
        $binds = array_merge(
            $this->baseBinds($tglAwal, $tglAkhir, $modul, $aksi, $user, $keyword),
            $colSql['binds']
        );

        $rows = $this->db->query("
            SELECT DISTINCT {$expr} AS val
            FROM sc_log.logtrans l
            WHERE l.inputdate >= ?::timestamp
              AND l.inputdate <  (?::date + INTERVAL '1 day')
              AND (? = '' OR TRIM(COALESCE(l.modul, ''))   = ?)
              AND (? = '' OR TRIM(COALESCE(l.action, ''))  = ?)
              AND (? = '' OR TRIM(COALESCE(l.inputby, '')) = ?)
              AND (? = '' OR (
                    TRIM(COALESCE(l.docno, ''))    ILIKE ?
                 OR TRIM(COALESCE(l.menu, ''))     ILIKE ?
                 OR TRIM(COALESCE(l.inputby, ''))  ILIKE ?
                 OR TRIM(COALESCE(l.username, '')) ILIKE ?
                 OR TRIM(COALESCE(l.ip, ''))       ILIKE ?
              ))
              {$colSql['sql']}
              AND {$expr} <> ''
            ORDER BY 1
            LIMIT 1001
        ", $binds)->getResultArray();

        $options   = array_values(array_map(function ($r) { return (string) $r['val']; }, $rows));
        $truncated = count($options) > 1000;
        if ($truncated) $options = array_slice($options, 0, 1000);

        return $this->response->setJSON([
            'status'    => 'ok',
            'options'   => $options,
            'truncated' => $truncated,
        ]);
    }

    /* =========================================================
       EXPORT EXCEL (.xlsx)
       ========================================================= */
    public function downloadLaporanHistoryLog()
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(600);

        $req = $this->request;

        [$tglAwal, $tglAkhir] = $this->resolveDateRange($req->getPost('tglrange'));
        $modul   = trim((string) $req->getPost('modul'));
        $aksi    = trim((string) $req->getPost('aksi'));
        $user    = trim((string) $req->getPost('user'));
        $keyword = trim((string) $req->getPost('keyword'));

        $colFilters = $this->parseLogColFilters($req->getPost('colfilters'));
        $colSql     = $this->buildLogColFilterSql($colFilters);

        $rows = $this->db->query(
            $this->buildQueryHistoryLog($colSql['sql']),
            array_merge(
                $this->baseBinds($tglAwal, $tglAkhir, $modul, $aksi, $user, $keyword),
                $colSql['binds']
            )
        )->getResultArray();

        $headers = [
            'No', 'Tanggal', 'Jam', 'No. Dokumen', 'Modul', 'Menu', 'Aksi',
            'User Input', 'Input By', 'IP Address', 'Browser', 'Sistem Operasi',
            'Perangkat', 'Media Akses', 'URL Request', 'Referer', 'Aplikasi',
            'Bahasa', 'Timezone', 'Layar', 'JSON',
        ];
        $colCount = count($headers);
        $lastCol  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('LOG TRANSAKSI');

        /* --- judul --- */
        $sheet->mergeCells('A1:' . $lastCol . '1');
        $sheet->setCellValue('A1', 'LAPORAN LOG TRANSAKSI');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:' . $lastCol . '1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('1F3864');
        $sheet->getRowDimension(1)->setRowHeight(26);

        /* --- sub judul (parameter laporan) --- */
        $caps = [
            'Periode: ' . date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . date('d/m/Y', strtotime($tglAkhir)),
        ];
        if ($modul !== '')   $caps[] = 'Modul: ' . $modul;
        if ($aksi !== '')    $caps[] = 'Aksi: ' . $aksi;
        if ($user !== '')    $caps[] = 'User: ' . $user;
        if ($keyword !== '') $caps[] = 'Pencarian: ' . $keyword;

        $sheet->mergeCells('A2:' . $lastCol . '2');
        $sheet->setCellValue(
            'A2',
            implode('   |   ', $caps) . '   |   Total baris: ' . number_format(count($rows), 0, ',', '.')
        );
        $sheet->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('1F3864');
        $sheet->getStyle('A2')->getAlignment()
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2:' . $lastCol . '2')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('D9E2F3');
        $sheet->getRowDimension(2)->setRowHeight(18);

        /* --- header tabel --- */
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:' . $lastCol . '3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A3:' . $lastCol . '3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('2F5597');
        $sheet->getStyle('A3:' . $lastCol . '3')->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A3:' . $lastCol . '3')->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setRGB('8EA9DB');
        $sheet->getRowDimension(3)->setRowHeight(28);

        /* --- data --- */
        $sumModul = [];
        $sumAksi  = [];
        $sumUser  = [];
        $rowNo    = 4;

        foreach ($rows as $i => $row) {
            $meta = $this->parseJsonMeta($row['json_data'] ?? '');

            $browserLbl = trim($meta['browser'] . ' ' . $meta['browser_ver']);
            $osLbl      = trim($meta['os'] . ' ' . $meta['os_ver']);
            $deviceLbl  = $meta['device'] !== '' ? $meta['device'] : $meta['platform'];
            $appLbl     = trim($meta['app_name'] . ' ' . $meta['app_version']);
            $rawJson    = $meta['raw'];
            if (strlen($rawJson) > 1000) $rawJson = substr($rawJson, 0, 1000) . '...';

            $sheet->fromArray([
                $i + 1,
                $row['tanggal'],
                $row['jam'],
                $row['docno'],
                $row['modul'],
                $row['menu'],
                $row['action'],
                $row['username'] !== '' ? $row['username'] : $row['inputby'],
                $row['inputby'],
                $row['ip'],
                $browserLbl,
                $osLbl,
                $deviceLbl,
                $meta['method'],
                $meta['url'],
                $meta['referer'],
                $appLbl,
                $meta['language'],
                $meta['timezone'],
                $meta['screen'],
                $rawJson,
            ], null, 'A' . $rowNo);

            if ($rowNo % 2 === 0) {
                $sheet->getStyle('A' . $rowNo . ':' . $lastCol . $rowNo)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F2F5FA');
            }

            if ($row['modul'] !== '')   $sumModul[$row['modul']]  = ($sumModul[$row['modul']] ?? 0) + 1;
            if ($row['action'] !== '')  $sumAksi[$row['action']]  = ($sumAksi[$row['action']] ?? 0) + 1;
            if ($row['inputby'] !== '') $sumUser[$row['inputby']] = ($sumUser[$row['inputby']] ?? 0) + 1;

            $rowNo++;
        }

        $lastDataRow = max(3, $rowNo - 1);

        $sheet->getStyle('A4:' . $lastCol . $lastDataRow)->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_HAIR)
            ->getColor()->setRGB('D6DCE4');
        $sheet->getStyle('A4:' . $lastCol . $lastDataRow)->getAlignment()
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
        $sheet->getStyle('A4:C' . $lastDataRow)->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('N4:N' . $lastDataRow)->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F4:F' . $lastDataRow)->getAlignment()->setWrapText(true);
        $sheet->getStyle('O4:P' . $lastDataRow)->getAlignment()->setWrapText(true);
        $sheet->getStyle('U4:U' . $lastDataRow)->getAlignment()->setWrapText(true);

        $sheet->freezePane('A4');
        $sheet->setAutoFilter('A3:' . $lastCol . $lastDataRow);

        $widths = [
            'A' => 6,  'B' => 11, 'C' => 9,  'D' => 22, 'E' => 16, 'F' => 30,
            'G' => 14, 'H' => 18, 'I' => 12, 'J' => 15, 'K' => 16, 'L' => 16,
            'M' => 12, 'N' => 9,  'O' => 42, 'P' => 42, 'Q' => 16, 'R' => 9,
            'S' => 12, 'T' => 11, 'U' => 50,
        ];
        foreach ($widths as $colLetter => $w) {
            $sheet->getColumnDimension($colLetter)->setWidth($w);
        }

        /* --- sheet ringkasan --- */
        $sum = $spreadsheet->createSheet();
        $sum->setTitle('RINGKASAN');

        $sum->mergeCells('A1:H1');
        $sum->setCellValue('A1', 'RINGKASAN LOG TRANSAKSI');
        $sum->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
        $sum->getStyle('A1')->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        $sum->getStyle('A1:H1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('1F3864');
        $sum->getRowDimension(1)->setRowHeight(24);

        $sum->setCellValue(
            'A2',
            'Periode: ' . date('d/m/Y', strtotime($tglAwal)) . ' s/d ' . date('d/m/Y', strtotime($tglAkhir))
            . '   |   Total baris: ' . number_format(count($rows), 0, ',', '.')
        );
        $sum->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('1F3864');

        /* modul */
        $sum->setCellValue('A4', 'Modul');
        $sum->setCellValue('B4', 'Jumlah');
        arsort($sumModul);
        $sr = 5;
        foreach ($sumModul as $k => $v) {
            $sum->setCellValue('A' . $sr, $k);
            $sum->setCellValue('B' . $sr, $v);
            $sr++;
        }
        $sumEnd = $sr - 1;

        /* aksi */
        $sum->setCellValue('D4', 'Aksi');
        $sum->setCellValue('E4', 'Jumlah');
        arsort($sumAksi);
        $sr = 5;
        foreach ($sumAksi as $k => $v) {
            $sum->setCellValue('D' . $sr, $k);
            $sum->setCellValue('E' . $sr, $v);
            $sr++;
        }
        $sumEnd = max($sumEnd, $sr - 1);

        /* user */
        $sum->setCellValue('G4', 'User Input');
        $sum->setCellValue('H4', 'Jumlah');
        arsort($sumUser);
        $sr = 5;
        foreach ($sumUser as $k => $v) {
            $sum->setCellValue('G' . $sr, $k);
            $sum->setCellValue('H' . $sr, $v);
            $sr++;
        }
        $sumEnd = max($sumEnd, $sr - 1, 4);

        foreach (['A4:B' . $sumEnd, 'D4:E' . $sumEnd, 'G4:H' . $sumEnd] as $range) {
            $sum->getStyle($range)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_HAIR)
                ->getColor()->setRGB('D6DCE4');
        }
        foreach (['A4:B4', 'D4:E4', 'G4:H4'] as $range) {
            $sum->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sum->getStyle($range)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('2F5597');
        }

        $sum->getColumnDimension('A')->setWidth(26);
        $sum->getColumnDimension('B')->setWidth(10);
        $sum->getColumnDimension('C')->setWidth(4);
        $sum->getColumnDimension('D')->setWidth(20);
        $sum->getColumnDimension('E')->setWidth(10);
        $sum->getColumnDimension('F')->setWidth(4);
        $sum->getColumnDimension('G')->setWidth(22);
        $sum->getColumnDimension('H')->setWidth(10);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'Laporan_Log_Transaksi_' . date('Ymd', strtotime($tglAwal))
                  . '_sd_' . date('Ymd', strtotime($tglAkhir)) . '.xlsx';

        if (ob_get_length()) ob_end_clean();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }
}







