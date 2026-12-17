<?php

namespace App\Libraries;

use Config\Database;
use Config\Services;

/**
 * =========================================================
 * LOGINGDATA - LOG AKTIVITAS GLOBAL (CRUD)
 * ---------------------------------------------------------
 * Library global untuk mencatat aktivitas CRUD ke tabel
 * sc_log.logtrans beserta snapshot JSON.
 *
 * Dipanggil dari controller mana pun (sudah di-load pada
 * BaseController sehingga tersedia sebagai $this->logingdata):
 *
 *   $this->logingdata->insert($docno, $modul, $menu, $data);
 *   $this->logingdata->update($docno, $modul, $menu, $data);
 *   $this->logingdata->delete($docno, $modul, $menu, $data);
 *
 * Kode $modul / $menu mengikuti sc_mst.menuprg (contoh: I.M,
 * I.M.A.5). Nama modul/menu & nama aksi di-resolve otomatis
 * dari sc_mst.menuprg dan sc_mst.action.
 *
 * Halaman laporan : report/logtrans/historylog (menu I.H.I.1)
 * Dokumentasi     : logging_trans.md
 * =========================================================
 */
class Logingdata
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var \CodeIgniter\Session\Session */
    protected $session;

    /** @var \CodeIgniter\HTTP\IncomingRequest */
    protected $request;

    /** @var Fiky_encryption */
    protected $encryption;

    /** @var string */
    protected $table = 'sc_log.logtrans';

    /* Batas panjang kolom sc_log.logtrans */
    protected $maxDocno  = 30;
    protected $maxModul  = 30;
    protected $maxMenu   = 30;
    protected $maxAction = 100;
    protected $maxUser   = 50;
    protected $maxUnique = 64;

    public function __construct()
    {
        $this->db         = Database::connect();
        $this->session    = Services::session();
        $this->request    = Services::request();
        $this->encryption = new Fiky_encryption();
    }

    /* =========================================================
       BAGIAN 1 - PENULISAN LOG (DIPANGGIL DARI TIAP MENU)
       ========================================================= */

    /**
     * INPUT DATA (action = I)
     */
    public function insert($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'I', $modul, $menu, $data, $uniqueid);
    }

    /**
     * UPDATE DATA (action = U)
     */
    public function update($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'U', $modul, $menu, $data, $uniqueid);
    }

    /**
     * DELETE DATA (action = D)
     */
    public function delete($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'D', $modul, $menu, $data, $uniqueid);
    }

    /**
     * CANCEL DATA (action = C)
     */
    public function cancelData($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'C', $modul, $menu, $data, $uniqueid);
    }

    /**
     * APPROVED (action = A)
     */
    public function approve($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'A', $modul, $menu, $data, $uniqueid);
    }

    /**
     * REJECT (action = R)
     */
    public function reject($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'R', $modul, $menu, $data, $uniqueid);
    }

    /**
     * PRINT (action = P)
     */
    public function printData($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'P', $modul, $menu, $data, $uniqueid);
    }

    /**
     * VIEW / READ DATA (opsional, tidak dipakai default agar
     * tabel log tidak banjir saat halaman dibuka).
     */
    public function view($docno, $modul, $menu, array $data = [], $uniqueid = null)
    {
        return $this->write($docno, 'VIEW DATA', $modul, $menu, $data, $uniqueid);
    }

    /**
     * Penulisan log generik.
     *
     * @param string      $docno    nomor dokumen / key data (username, docno, dsb)
     * @param string      $action   kode aksi (I/U/D/C/A/R/P) atau nama aksi bebas
     * @param string      $modul    kode modul menuprg (contoh: I.M)
     * @param string      $menu     kode menu menuprg (contoh: I.M.A.5)
     * @param array       $data     payload data aktivitas (disimpan pada JSON)
     * @param string|null $uniqueid ID unik tambahan (opsional)
     * @param string|null $user     user pengganti (opsional, mis. login gagal
     *                              yang belum punya session)
     */
    public function write($docno, $action, $modul, $menu, array $data = [], $uniqueid = null, $user = null)
    {
        try {
            $actionCode = strtoupper(trim((string) $action));
            $actionName = $this->resolveActionName($actionCode);
            $modulName  = $this->resolveMenuName($modul);
            $menuName   = $this->resolveMenuName($menu);
            $user       = ($user !== null && trim((string) $user) !== '')
                ? trim((string) $user)
                : $this->currentUser();

            $snapshot = $this->buildSnapshot($modul, $menu, $actionCode, $data);

            $row = [
                'docno'     => $this->cut($docno, $this->maxDocno, '-'),
                'uniqueid'  => $uniqueid !== null ? $this->cut($uniqueid, $this->maxUnique, null) : null,
                'modul'     => $this->cut($modulName, $this->maxModul, '-'),
                'menu'      => $this->cut($menuName, $this->maxMenu, '-'),
                'action'    => $this->cut($actionName, $this->maxAction, '-'),
                'inputby'   => $this->cut($user, $this->maxUser, '-'),
                'inputdate' => date('Y-m-d H:i:s'),
                'ip'        => $this->clientIp(),
                'username'  => $this->cut($user, $this->maxUser, '-'),
                'json'      => json_encode(
                    $snapshot,
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR
                ),
            ];

            return (bool) $this->db->table($this->table)->insert($row);
        } catch (\Throwable $e) {
            /* Log tidak boleh menggagalkan proses bisnis */
            log_message('error', 'Logingdata: ' . $e->getMessage());
            return false;
        }
    }

    /* =========================================================
       BAGIAN 2 - PENGAMBILAN INFORMASI LOG (READ ONLY)
       ========================================================= */

    /**
     * Ambil daftar log dengan filter.
     *
     * @param array $filter tglawal, tglakhir (Y-m-d | d-m-Y),
     *                      modul, aksi, user, keyword
     */
    public function getHistory(array $filter = [], $limit = 100, $offset = 0)
    {
        $binds = [];
        $where = $this->buildFilter($filter, $binds);

        $sql = "
            SELECT
                l.id_serial,
                l.inputdate,
                TO_CHAR(l.inputdate, 'DD-MM-YYYY') AS tanggal,
                TO_CHAR(l.inputdate, 'HH24:MI:SS') AS jam,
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
            WHERE {$where}
            ORDER BY l.inputdate DESC, l.id_serial DESC
            LIMIT ? OFFSET ?";

        $binds[] = max(1, (int) $limit);
        $binds[] = max(0, (int) $offset);

        return $this->db->query($sql, $binds)->getResultArray();
    }

    /**
     * Hitung jumlah baris log sesuai filter.
     */
    public function getCount(array $filter = [])
    {
        $binds = [];
        $where = $this->buildFilter($filter, $binds);

        $row = $this->db->query(
            "SELECT COUNT(*) AS n FROM sc_log.logtrans l WHERE {$where}",
            $binds
        )->getRowArray();

        return (int) ($row['n'] ?? 0);
    }

    /**
     * Detail satu baris log (termasuk hasil parse JSON).
     */
    public function getDetail($idSerial)
    {
        $idSerial = (int) $idSerial;
        if ($idSerial <= 0) {
            return null;
        }

        $row = $this->db->query("
            SELECT
                l.id_serial,
                TO_CHAR(l.inputdate, 'DD-MM-YYYY HH24:MI:SS') AS waktu,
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
        ", [$idSerial])->getRowArray();

        if (empty($row)) {
            return null;
        }

        $row['json_info'] = $this->parseJson($row['json_data'] ?? '');

        return $row;
    }


    /**
     * Pilihan filter (modul / action / inputby / username / ip).
     */
    public function getFilterOptions($column = 'modul', array $filter = [])
    {
        $allowed = [
            'modul'    => "TRIM(COALESCE(l.modul, ''))",
            'action'   => "TRIM(COALESCE(l.action, ''))",
            'inputby'  => "TRIM(COALESCE(l.inputby, ''))",
            'username' => "TRIM(COALESCE(l.username, ''))",
            'ip'       => "TRIM(COALESCE(l.ip, ''))",
        ];

        $column = strtolower(trim((string) $column));
        if (! isset($allowed[$column])) {
            return [];
        }

        $binds = [];
        $where = $this->buildFilter($filter, $binds);
        $expr  = $allowed[$column];

        $rows = $this->db->query("
            SELECT DISTINCT {$expr} AS val
            FROM sc_log.logtrans l
            WHERE {$where}
              AND {$expr} <> ''
            ORDER BY 1
            LIMIT 1001
        ", $binds)->getResultArray();

        return array_values(array_map(static function ($r) {
            return (string) $r['val'];
        }, $rows));
    }

    /**
     * Ringkasan jumlah log per modul, aksi, dan user.
     */
    public function summary(array $filter = [])
    {
        $result = ['modul' => [], 'aksi' => [], 'user' => []];
        $fields = [
            'modul' => 'modul',
            'aksi'  => 'action',
            'user'  => 'inputby',
        ];

        foreach ($fields as $key => $col) {
            $binds = [];
            $where = $this->buildFilter($filter, $binds);

            $result[$key] = $this->db->query("
                SELECT TRIM(COALESCE(l.{$col}, '')) AS val, COUNT(*) AS jml
                FROM sc_log.logtrans l
                WHERE {$where}
                  AND TRIM(COALESCE(l.{$col}, '')) <> ''
                GROUP BY 1
                ORDER BY 2 DESC
            ", $binds)->getResultArray();
        }

        return $result;
    }

    /**
     * Parse kolom json logtrans menjadi field ringkas.
     */
    public function parseJson($raw)
    {
        $meta = [
            'valid'    => false,
            'pretty'   => '',
            'fields'   => [
                'ip'           => '',
                'user_agent'   => '',
                'browser'      => '',
                'engine'       => '',
                'os'           => '',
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
            ],
            'activity' => [],
            'data'     => [],
        ];

        $txt = trim((string) $raw);
        if ($txt === '') {
            return $meta;
        }

        $json = json_decode($txt, true);
        if (! is_array($json)) {
            $meta['pretty'] = $txt;
            return $meta;
        }

        $client = (isset($json['client']) && is_array($json['client'])) ? $json['client'] : [];
        $req    = (isset($json['request']) && is_array($json['request'])) ? $json['request'] : [];
        $env    = (isset($json['environment']) && is_array($json['environment'])) ? $json['environment'] : [];
        $app    = (isset($json['application']) && is_array($json['application'])) ? $json['application'] : [];
        $act    = (isset($json['activity']) && is_array($json['activity'])) ? $json['activity'] : [];

        $browser = (isset($client['browser']) && is_array($client['browser'])) ? $client['browser'] : [];
        $os      = (isset($client['os']) && is_array($client['os'])) ? $client['os'] : [];
        $device  = (isset($client['device']) && is_array($client['device'])) ? $client['device'] : [];
        $screen  = (isset($env['screen']) && is_array($env['screen'])) ? $env['screen'] : [];

        $meta['valid']  = true;
        $meta['fields'] = [
            'ip'           => (string) ($client['ip'] ?? ''),
            'user_agent'   => (string) ($client['user_agent'] ?? ''),
            'browser'      => trim((string) ($browser['name'] ?? '') . ' ' . (string) ($browser['version'] ?? '')),
            'engine'       => (string) ($browser['engine'] ?? ''),
            'os'           => trim((string) ($os['name'] ?? '') . ' ' . (string) ($os['version'] ?? '')),
            'device'       => (string) ($device['type'] ?? ''),
            'manufacturer' => (string) ($device['manufacturer'] ?? ''),
            'model'        => (string) ($device['model'] ?? ''),
            'platform'     => (string) ($client['platform'] ?? ''),
            'method'       => strtoupper((string) ($req['method'] ?? '')),
            'url'          => (string) ($req['url'] ?? ''),
            'referer'      => (string) ($req['referer'] ?? ''),
            'protocol'     => (string) ($req['protocol'] ?? ''),
            'language'     => (string) ($env['language'] ?? ''),
            'timezone'     => (string) ($env['timezone'] ?? ''),
            'screen'       => (isset($screen['width']) || isset($screen['height']))
                ? trim(((int) ($screen['width'] ?? 0)) . ' x ' . ((int) ($screen['height'] ?? 0)))
                : '',
            'app_name'     => (string) ($app['name'] ?? ''),
            'app_version'  => (string) ($app['version'] ?? ''),
        ];
        $meta['activity'] = $act;
        $meta['data']     = (isset($json['data']) && is_array($json['data'])) ? $json['data'] : [];

        $meta['pretty'] = json_encode(
            $json,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $meta;
    }


    /* =========================================================
       BAGIAN 3 - HELPER INTERNAL
       ========================================================= */

    /**
     * Menyusun klausa WHERE + binds untuk query log.
     */
    private function buildFilter(array $filter, array &$binds)
    {
        [$awal, $akhir] = $this->resolveRange(
            $filter['tglawal'] ?? null,
            $filter['tglakhir'] ?? null
        );

        $modul   = trim((string) ($filter['modul'] ?? ''));
        $aksi    = trim((string) ($filter['aksi'] ?? ''));
        $user    = trim((string) ($filter['user'] ?? ''));
        $keyword = trim((string) ($filter['keyword'] ?? ''));
        $kwLike  = $keyword !== '' ? '%' . $keyword . '%' : '';

        $binds = [
            $awal, $akhir,
            $modul, $modul,
            $aksi, $aksi,
            $user, $user,
            $keyword,
            $kwLike, $kwLike, $kwLike, $kwLike, $kwLike,
        ];

        return "l.inputdate >= ?::timestamp
            AND l.inputdate < (?::date + INTERVAL '1 day')
            AND (? = '' OR TRIM(COALESCE(l.modul, ''))   = ?)
            AND (? = '' OR TRIM(COALESCE(l.action, ''))  = ?)
            AND (? = '' OR TRIM(COALESCE(l.inputby, '')) = ?)
            AND (? = '' OR (
                  TRIM(COALESCE(l.docno, ''))    ILIKE ?
               OR TRIM(COALESCE(l.menu, ''))     ILIKE ?
               OR TRIM(COALESCE(l.inputby, ''))  ILIKE ?
               OR TRIM(COALESCE(l.username, '')) ILIKE ?
               OR TRIM(COALESCE(l.ip, ''))       ILIKE ?
            ))";
    }

    /**
     * Normalisasi rentang tanggal (default: bulan berjalan).
     */
    private function resolveRange($tglAwal = null, $tglAkhir = null)
    {
        $awal  = trim((string) $tglAwal);
        $akhir = trim((string) $tglAkhir);

        $awal  = $awal !== '' ? date('Y-m-d', strtotime($awal)) : date('Y-m-01');
        $akhir = $akhir !== '' ? date('Y-m-d', strtotime($akhir)) : date('Y-m-t');

        return [$awal, $akhir];
    }

    /**
     * Nama aksi dari sc_mst.action (fallback: kode apa adanya).
     */
    private function resolveActionName($action)
    {
        $row = $this->db->query(
            "SELECT TRIM(action_name) AS name FROM sc_mst.action WHERE TRIM(action_code) = ? LIMIT 1",
            [$action]
        )->getRowArray();

        $name = trim((string) ($row['name'] ?? ''));

        return $name !== '' ? $name : $action;
    }

    /**
     * Nama modul / menu dari sc_mst.menuprg (fallback: kode apa adanya).
     */
    private function resolveMenuName($kodeMenu)
    {
        $kodeMenu = trim((string) $kodeMenu);
        if ($kodeMenu === '') {
            return '';
        }

        $row = $this->db->query(
            "SELECT TRIM(namamenu) AS name FROM sc_mst.menuprg WHERE TRIM(kodemenu) = ? LIMIT 1",
            [$kodeMenu]
        )->getRowArray();

        $name = trim((string) ($row['name'] ?? ''));

        return $name !== '' ? $name : $kodeMenu;
    }

    /**
     * User yang sedang login (username / nik).
     */
    private function currentUser()
    {
        $user = trim((string) $this->session->get('nama'));
        if ($user === '') {
            $user = trim((string) $this->session->get('username'));
        }

        return $user;
    }

    /**
     * IP client (memanfaatkan helper Fiky_encryption).
     */
    private function clientIp()
    {
        try {
            return (string) $this->encryption->getUserIP();
        } catch (\Throwable $e) {
            return '';
        }
    }


    /**
     * Informasi klien yang dikirim browser melalui form (halaman login).
     * Nilai dibaca dari POST dengan prefix "client_" dan hanya dipakai
     * bila tersedia, sehingga pemanggil lain tidak terpengaruh.
     *
     * @return array{timezone:string,language:string,screen:array,extra:array}
     */
    private function clientSideInfo()
    {
        $out = ['timezone' => '', 'language' => '', 'screen' => [], 'extra' => []];

        try {
            $post = $this->request->getPost();
        } catch (\Throwable $e) {
            return $out;
        }

        if (!is_array($post)) return $out;

        $str = static function ($key) use ($post) {
            return (isset($post[$key]) && is_scalar($post[$key])) ? trim((string) $post[$key]) : '';
        };
        $num = static function ($key) use ($post) {
            return (isset($post[$key]) && is_numeric($post[$key])) ? (int) $post[$key] : 0;
        };

        $out['timezone'] = substr($str('client_tz'), 0, 64);
        $out['language'] = substr($str('client_lang'), 0, 120);

        $w = $num('client_screen_w');
        $h = $num('client_screen_h');
        if ($w > 0 || $h > 0) {
            $out['screen'] = ['width' => $w, 'height' => $h];
        }

        $vw = $num('client_viewport_w');
        $vh = $num('client_viewport_h');
        if ($vw > 0 || $vh > 0) {
            $out['extra']['viewport'] = $vw . ' x ' . $vh;
        }

        $map = [
            'pixel_ratio'          => 'client_pixel_ratio',
            'color_depth'          => 'client_color_depth',
            'hardware_concurrency' => 'client_cpu',
            'device_memory'        => 'client_memory',
            'touch_support'        => 'client_touch',
            'cookies_enabled'      => 'client_cookie',
            'mobile_device'        => 'client_mobile',
        ];

        foreach ($map as $key => $field) {
            $val = $str($field);
            if ($val !== '') $out['extra'][$key] = $val;
        }

        return $out;
    }


    /**
     * Snapshot JSON yang disimpan pada kolom sc_log.logtrans.json.
     * Struktur ini dibaca oleh laporan report/logtrans/historylog.
     */
    private function buildSnapshot($modul, $menu, $action, array $data)
    {
        $ua    = $this->userAgent();
        $agent = $this->parseUserAgent($ua);
        $cfg   = config('App');
        $side  = $this->clientSideInfo();

        $method   = '';
        $url      = '';
        $referer  = '';
        $protocol = '';
        $language = '';

        try {
            if (method_exists($this->request, 'getMethod')) {
                $method = strtoupper((string) $this->request->getMethod());
            }
            if (method_exists($this->request, 'getUri')) {
                $url = (string) $this->request->getUri();
            }
            $referer  = (string) ($this->request->getServer('HTTP_REFERER') ?? '');
            $protocol = (string) ($this->request->getServer('SERVER_PROTOCOL') ?? '');
            $language = (string) ($this->request->getServer('HTTP_ACCEPT_LANGUAGE') ?? '');
        } catch (\Throwable $e) {
            /* abaikan, informasi request bersifat opsional */
        }

        return [
            'client'      => [
                'ip'         => $this->clientIp(),
                'user_agent' => $ua,
                'browser'    => [
                    'name'    => $agent['browser'],
                    'version' => $agent['browser_version'],
                    'engine'  => $agent['engine'],
                ],
                'os'         => [
                    'name'    => $agent['os'],
                    'version' => $agent['os_version'],
                ],
                'device'     => [
                    'type'         => $agent['device'],
                    'manufacturer' => '',
                    'model'        => '',
                ],
                'platform'   => $agent['platform'],
            ],
            'request'     => [
                'method'   => $method,
                'url'      => $url,
                'referer'  => $referer,
                'protocol' => $protocol,
            ],
            'environment' => array_merge(
                [
                    /* nilai dari browser (login) lebih akurat dari header/server */
                    'language' => $side['language'] !== '' ? $side['language'] : $language,
                    'timezone' => $side['timezone'] !== '' ? $side['timezone'] : (string) ($cfg->appTimezone ?? ''),
                ],
                $side['screen'] !== [] ? ['screen' => $side['screen']] : [],
                $side['extra']
            ),
            'application' => [
                'name'    => 'JAccounting',
                'version' => '',
            ],
            'activity'    => [
                'modul_code'  => trim((string) $modul),
                'menu_code'   => trim((string) $menu),
                'action_code' => trim((string) $action),
            ],
            'data'        => $data,
        ];
    }

    private function userAgent()
    {
        try {
            if (is_object($this->request) && method_exists($this->request, 'getUserAgent')) {
                return (string) $this->request->getUserAgent()->getAgentString();
            }
        } catch (\Throwable $e) {
            /* abaikan */
        }

        return (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    }


    /**
     * Deteksi sederhana browser / OS / device dari user agent.
     */
    private function parseUserAgent($ua)
    {
        $out = [
            'browser'         => '',
            'browser_version' => '',
            'engine'          => '',
            'os'              => '',
            'os_version'      => '',
            'device'          => 'Desktop',
            'platform'        => '',
        ];

        $ua = trim((string) $ua);
        if ($ua === '') {
            return $out;
        }

        /* Browser */
        $patterns = [
            ['/Edg\/([\d.]+)/i',             'Edge',    'Blink'],
            ['/Edge\/([\d.]+)/i',            'Edge',    'EdgeHTML'],
            ['/OPR\/([\d.]+)/i',             'Opera',   'Blink'],
            ['/Opera[\/ ]([\d.]+)/i',        'Opera',   'Presto'],
            ['/Chrome\/([\d.]+)/i',          'Chrome',  'Blink'],
            ['/Firefox\/([\d.]+)/i',         'Firefox', 'Gecko'],
            ['/Version\/([\d.]+).*Safari/i', 'Safari',  'WebKit'],
            ['/MSIE ([\d.]+)/i',             'IE',      'Trident'],
            ['/Trident\/.*rv:([\d.]+)/i',    'IE',      'Trident'],
        ];

        foreach ($patterns as $p) {
            if (preg_match($p[0], $ua, $m)) {
                $out['browser']         = $p[1];
                $out['browser_version'] = $m[1];
                $out['engine']          = $p[2];
                break;
            }
        }

        /* OS */
        if (preg_match('/Windows NT ([\d.]+)/i', $ua, $m)) {
            $map = ['10.0' => '10', '6.3' => '8.1', '6.2' => '8', '6.1' => '7'];
            $out['os']         = 'Windows';
            $out['os_version'] = $map[$m[1]] ?? $m[1];
        } elseif (preg_match('/Android ([\d.]+)/i', $ua, $m)) {
            $out['os']         = 'Android';
            $out['os_version'] = $m[1];
        } elseif (preg_match('/(iPhone|iPad|iPod).*OS ([\d_]+)/i', $ua, $m)) {
            $out['os']         = 'iOS';
            $out['os_version'] = str_replace('_', '.', $m[2]);
        } elseif (preg_match('/Mac OS X ([\d_.]+)/i', $ua, $m)) {
            $out['os']         = 'macOS';
            $out['os_version'] = str_replace('_', '.', $m[1]);
        } elseif (preg_match('/Linux/i', $ua)) {
            $out['os'] = 'Linux';
        }

        /* Device */
        if (preg_match('/(iPad|Tablet)/i', $ua)) {
            $out['device'] = 'Tablet';
        } elseif (preg_match('/(Mobile|iPhone|Android)/i', $ua)) {
            $out['device'] = 'Mobile';
        }

        $out['platform'] = $out['os'] !== '' ? $out['os'] : $out['device'];

        return $out;
    }

    /**
     * Potong string sesuai panjang kolom database.
     */
    private function cut($value, $length, $default)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $default;
        }

        if (mb_strlen($value) > $length) {
            $value = mb_substr($value, 0, $length);
        }

        return $value;
    }
}

