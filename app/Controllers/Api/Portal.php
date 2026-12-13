<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\Web\MWeb;

/**
 * Portal API (Single Sign-On / verifikasi login untuk aplikasi JAccounting)
 *
 * ALUR PEMAKAIAN
 *   1. Portal (server)  -> POST api/portal/login  (raw body JSON: username, password)
 *      JAccounting memverifikasi user ke sc_mst.user (algoritma password sama
 *      dengan Web\Login), lalu membuat TICKET sekali pakai di cache
 *      (default berlaku 120 detik) dan mengembalikan URL redirect.
 *   2. Browser          -> GET  api/portal/sso?ticket=xxxx
 *      JAccounting menukar ticket menjadi session login (key session sama
 *      persis dengan Web\Login), lalu me-redirect ke halaman JAccounting.
 *
 * CATATAN INPUT: seluruh endpoint POST hanya menerima RAW BODY JSON
 * (Content-Type: application/json), contoh: {"username":"12345","password":"rahasia"}
 * Hanya butuh username & password; cabang/tujuan login ditentukan otomatis.
 * Body form-urlencoded / multipart tidak diproses.
 *
 * Endpoint:
 *   GET       api/portal               (info endpoint)
 *   POST      api/portal/login         (raw JSON: username + password -> ticket)   [WAJIB X-Portal-Key]
 *   GET       api/portal/sso           (tukar ticket -> session -> redirect)
 *   POST|GET  api/portal/validate      (raw JSON: ticket -> cek valid)              [WAJIB X-Portal-Key]
 *   GET|POST  api/portal/logout        (hapus session portal)
 *   OPTIONS   api/portal/login|validate (preflight CORS, opsional)
 *
 * KEAMANAN — SECRET KEY (WAJIB, fail-closed):
 *   Endpoint login & validate hanya boleh dipanggil server portal dan WAJIB
 *   menyertakan secret key pada header:
 *       X-Portal-Key: <nilai portal.apiKey di .env>
 *   (alternatif: field "api_key" pada raw body, untuk klien yang tidak bisa set header)
 *   Key dibandingkan constant-time (hash_equals).
 *   Bila portal.apiKey belum diisi di .env -> seluruh permintaan ditolak (503).
 *   Bila key salah / tidak dikirim              -> ditolak (401).
 *   Endpoint sso & logout TIDAK memakai header ini karena diakses browser
 *   pengguna (kredensialnya adalah ticket sekali pakai / cookie session).
 *
 * Konfigurasi .env:
 *   portal.apiKey     = secret key portal (wajib, min. 16 karakter)
 *   portal.corsOrigin = origin portal, mis. https://portal.perusahaan.co.id
 *                       (opsional, jika kosong header CORS tidak dikirim)
 */
class Portal extends BaseController
{
    /** Masa berlaku ticket SSO dalam detik. */
    protected const TICKET_TTL = 120;

    /** Prefix key cache untuk ticket SSO. */
    protected const TICKET_KEY_PREFIX = 'portal_sso_ticket_';

    /** Header pengiriman secret key portal. */
    protected const PORTAL_KEY_HEADER = 'X-Portal-Key';

    /** Panjang minimal secret key portal yang disarankan. */
    protected const PORTAL_KEY_MIN_LENGTH = 16;

    /** Jumlah percobaan login maksimal per username + IP. */
    protected const LOGIN_MAX_ATTEMPT = 10;

    /** Jendela waktu rate limit login dalam detik. */
    protected const LOGIN_WINDOW = 60;

    /**
     * Info endpoint.
     */
    public function index()
    {
        return $this->jsonResponse([
            'status'    => true,
            'result'    => 'ok',
            'messages'  => 'Portal API JAccounting',
            'auth'      => 'Wajib header X-Portal-Key untuk endpoint login & validate.',
            'endpoints' => [
                'login'    => base_url('api/portal/login') . ' [POST raw JSON: {"username":"...","password":"..."} + X-Portal-Key]',
                'sso'      => base_url('api/portal/sso') . '?ticket=... [GET]',
                'validate' => base_url('api/portal/validate') . ' [POST raw JSON: {"ticket":"..."} + X-Portal-Key]',
                'logout'   => base_url('api/portal/logout'),
            ],
        ]);
    }

    /**
     * Preflight CORS (dipakai hanya bila portal memanggil API langsung dari browser).
     */
    public function preflight()
    {
        return $this->jsonResponse(['status' => true, 'result' => 'ok'], 204);
    }

    /**
     * Verifikasi login dari portal.
     *
     * Input (POST, RAW BODY JSON — form-urlencoded/multipart ditolak):
     *   username   (wajib)
     *   password   (wajib)
     *
     * Hanya dua field di atas. Cabang (idbranchjob), tanggal login, dan halaman
     * tujuan ditentukan otomatis oleh JAccounting dari data user.
     *
     * Output sukses:
     *   status true, result "ok", data user, ticket, redirect (URL SSO JAccounting)
     */
    public function login()
    {
        $payload = $this->rawJsonBody();

        // Body wajib raw JSON: {"username":"...","password":"..."}
        if ($payload === null) {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Body request wajib berupa JSON mentah (raw body) yang valid, contoh: {"username":"12345","password":"rahasia"}.',
                'result'   => 'error',
            ], 400);
        }

        // ==========================================
        // SECRET KEY PORTAL (WAJIB)
        // ==========================================

        $denied = $this->guardPortalKey($payload);

        if ($denied !== null) {
            return $denied;
        }

        // ==========================================
        // INPUT (hanya username & password)
        // ==========================================

        $username = strtoupper(trim((string) ($payload['username'] ?? '')));
        $password = (string) ($payload['password'] ?? '');

        $ip = $this->request->getIPAddress();

        // ==========================================
        // RATE LIMITING
        // ==========================================

        $throttler = service('throttler');
        $limitKey  = 'portal-login-' . hash('sha256', $username . '|' . $ip);

        if ($throttler->check($limitKey, self::LOGIN_MAX_ATTEMPT, self::LOGIN_WINDOW) === false) {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Terlalu banyak percobaan login. Silakan coba lagi nanti.',
                'result'   => 'error',
            ], 429);
        }

        // ==========================================
        // VALIDASI INPUT
        // ==========================================

        if ($username === '' || $password === '') {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Username dan Password wajib diisi.',
                'result'   => 'error',
            ], 422);
        }

        // ==========================================
        // CHECK USER (algoritma sama dengan Web\Login)
        // ==========================================

        $model_auth = new MWeb();
        $gu         = $model_auth->cek_user_login($username, $password, 'NO');

        if (! $gu || $gu->getNumRows() !== 1) {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Username atau Password Salah.',
                'result'   => 'error',
            ], 401);
        }

        $dtl = $gu->getRowArray();

        if (empty($dtl)) {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Username atau Password Salah.',
                'result'   => 'error',
            ], 401);
        }

        // ==========================================
        // SUSUN DATA SESSION (key sama dengan Web\Login)
        // Cabang mengikuti data user di sc_mst.user (idbranchjob)
        // ==========================================

        $sessionData = $this->buildSessionData($dtl, date('Y-m-d H:i:s'));
        $target      = $this->resolveTargetPath($sessionData);

        // ==========================================
        // TICKET SSO SEKALI PAKAI
        // ==========================================

        $ticket = bin2hex(random_bytes(32));

        $saved = service('cache')->save(
            $this->ticketKey($ticket),
            [
                'app'     => 'jaccounting',
                'created' => time(),
                'session' => $sessionData,
            ],
            self::TICKET_TTL
        );

        if ($saved === false) {
            log_message('error', 'Portal SSO: gagal menyimpan ticket ke cache.');

            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Gagal membuat ticket login. Silakan coba lagi.',
                'result'   => 'error',
            ], 500);
        }

        return $this->jsonResponse([
            'status'   => true,
            'result'   => 'ok',
            'messages' => 'Login Sukses',
            'data'     => [
                'user'        => $sessionData['user'],
                'nama'        => $sessionData['nama'],
                'nik'         => $sessionData['nik'],
                'nmlengkap'   => $sessionData['nmlengkap'],
                'nickname'    => $sessionData['nickname'],
                'roleid'      => $sessionData['roleid'],
                'lvl'         => $sessionData['lvl'],
                'loccode'     => $sessionData['loccode'],
                'kddept'      => $sessionData['kddept'],
                'idbranchjob' => $sessionData['idbranchjob'],
                'nmbranchjob' => $sessionData['nmbranchjob'],
            ],
            'ticket'            => $ticket,
            'ticket_expires_in' => self::TICKET_TTL,
            'redirect'          => base_url('api/portal/sso') . '?ticket=' . rawurlencode($ticket),
            'target'            => base_url($target),
            'session_cookie'    => config('App')->sessionCookieName,
        ]);
    }


    /**
     * Tukar ticket menjadi session login, lalu redirect ke halaman JAccounting.
     *
     * Parameter GET:
     *   ticket  (wajib)
     *   format  (opsional, isi "json" untuk menerima JSON alih-alih redirect)
     */
    public function sso()
    {
        $ticket    = trim((string) $this->request->getGet('ticket'));
        $wantsJson = strtolower(trim((string) $this->request->getGet('format'))) === 'json';

        if ($ticket === '') {
            if ($wantsJson) {
                return $this->jsonResponse([
                    'status'   => false,
                    'messages' => 'Ticket wajib dikirim.',
                    'result'   => 'error',
                ], 422);
            }

            return redirect()->to(base_url('login'));
        }

        $cache   = service('cache');
        $key     = $this->ticketKey($ticket);
        $payload = $cache->get($key);

        if (! is_array($payload) || empty($payload['session'])) {
            if ($wantsJson) {
                return $this->jsonResponse([
                    'status'   => false,
                    'messages' => 'Ticket tidak valid atau sudah kadaluarsa.',
                    'result'   => 'error',
                ], 401);
            }

            return redirect()->to(base_url('login'));
        }

        // Ticket hanya boleh dipakai sekali.
        $cache->delete($key);

        // ==========================================
        // MEMASUKKAN SESSION (sama dengan Web\Login)
        // ==========================================

        $this->session->regenerate(true);
        $this->session->set($payload['session']);

        $target = $this->resolveTargetPath($payload['session']);

        if ($wantsJson) {
            return $this->jsonResponse([
                'status'     => true,
                'result'     => 'ok',
                'messages'   => 'Login Sukses',
                'session_id' => session_id(),
                'redirect'   => base_url($target),
                'target'     => base_url($target),
                'data'       => [
                    'user'   => $payload['session']['user'] ?? '',
                    'nama'   => $payload['session']['nama'] ?? '',
                    'nik'    => $payload['session']['nik'] ?? '',
                    'roleid' => $payload['session']['roleid'] ?? '',
                ],
            ]);
        }

        return redirect()->to(base_url($target));
    }

    /**
     * Cek ticket tanpa menukarnya (dipakai portal untuk memastikan ticket valid).
     *
     * Body raw JSON: {"ticket":"..."}  (atau GET ?ticket=... untuk uji cepat)
     */
    public function checkTicket()
    {
        $raw     = trim((string) $this->request->getBody());
        $payload = [];

        if ($raw !== '') {
            $payload = $this->rawJsonBody();

            if ($payload === null) {
                return $this->jsonResponse([
                    'status'   => false,
                    'messages' => 'Body request wajib berupa JSON mentah (raw body) yang valid, contoh: {"ticket":"..."}.',
                    'result'   => 'error',
                ], 400);
            }
        }

        // Secret key portal wajib (endpoint server-to-server).
        $denied = $this->guardPortalKey($payload);

        if ($denied !== null) {
            return $denied;
        }

        $ticket = trim((string) ($payload['ticket'] ?? $this->request->getGet('ticket')));

        if ($ticket === '') {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Ticket wajib dikirim.',
                'result'   => 'error',
            ], 422);
        }

        $data = service('cache')->get($this->ticketKey($ticket));

        if (! is_array($data) || empty($data['session'])) {
            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Ticket tidak valid atau sudah kadaluarsa.',
                'result'   => 'error',
            ], 401);
        }

        return $this->jsonResponse([
            'status'   => true,
            'result'   => 'ok',
            'messages' => 'Ticket valid.',
            'data'     => [
                'user'   => $data['session']['user'] ?? '',
                'nama'   => $data['session']['nama'] ?? '',
                'nik'    => $data['session']['nik'] ?? '',
                'roleid' => $data['session']['roleid'] ?? '',
                'target' => base_url($this->resolveTargetPath($data['session'])),
            ],
        ]);
    }

    /**
     * Logout: hapus session JAccounting (tidak menghapus session portal).
     */
    public function logout()
    {
        $wantsJson = strtolower(trim((string) $this->request->getGet('format'))) === 'json';

        $this->session->destroy();

        if ($wantsJson) {
            return $this->jsonResponse([
                'status'   => true,
                'result'   => 'ok',
                'messages' => 'Logout Sukses',
            ]);
        }

        return redirect()->to(base_url('login'));
    }


    // ==========================================================
    // HELPER
    // ==========================================================

    /**
     * Response JSON standar Portal API (+ header CORS bila dikonfigurasi).
     */
    private function jsonResponse(array $body, int $status = 200)
    {
        $response = $this->response->setStatusCode($status)->setJSON($body);

        $origin = trim((string) env('portal.corsOrigin', ''));

        if ($origin !== '') {
            $response->setHeader('Access-Control-Allow-Origin', $origin);
            $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Portal-Key, X-Requested-With');
            $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
            $response->setHeader('Vary', 'Origin');
        }

        return $response;
    }

    /**
     * Ambil body request MENTAH (raw body, php://input) dan decode sebagai JSON.
     *
     * Endpoint Portal API hanya menerima raw body JSON, contoh:
     *   {"username":"12345","password":"rahasia"}
     * Body form-urlencoded (username=..&password=..) atau multipart TIDAK diterima.
     *
     * @return array|null Array hasil decode, atau null bila body kosong / bukan JSON object valid.
     */
    private function rawJsonBody(): ?array
    {
        $raw = trim((string) $this->request->getBody());

        if ($raw === '') {
            return null;
        }

        try {
            $json = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            log_message('debug', 'Portal API: raw body bukan JSON valid - ' . $e->getMessage());

            return null;
        }

        return is_array($json) ? $json : null;
    }

    /**
     * Secret key portal yang dikonfigurasi di .env (portal.apiKey).
     */
    private function portalSecret(): string
    {
        return trim((string) env('portal.apiKey', ''));
    }

    /**
     * Proteksi endpoint server-to-server dengan secret key (WAJIB / fail-closed).
     *
     * Nilai key diambil dari .env:
     *   portal.apiKey = <secret>
     * Portal mengirimkannya lewat header X-Portal-Key (atau field api_key pada raw body).
     *
     * @return \CodeIgniter\HTTP\Response|null Response error bila ditolak, null bila lolos.
     */
    private function guardPortalKey(array $payload)
    {
        $expected = $this->portalSecret();

        // Fail-closed: tanpa secret key terkonfigurasi, semua permintaan ditolak.
        if ($expected === '') {
            log_message('critical', 'Portal API: portal.apiKey belum diisi di .env, permintaan ditolak (fail-closed).');

            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Secret key Portal API belum dikonfigurasi pada server. Hubungi administrator.',
                'result'   => 'error',
            ], 503);
        }

        if (strlen($expected) < self::PORTAL_KEY_MIN_LENGTH) {
            log_message('warning', 'Portal API: portal.apiKey kurang dari ' . self::PORTAL_KEY_MIN_LENGTH . ' karakter, sebaiknya diganti dengan key yang lebih panjang.');
        }

        $provided = trim((string) $this->request->getHeaderLine(self::PORTAL_KEY_HEADER));

        if ($provided === '' && isset($payload['api_key'])) {
            $provided = trim((string) $payload['api_key']);
        }

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            log_message('error', 'Portal API: secret key tidak valid dari IP ' . $this->request->getIPAddress() . ' (' . $this->request->getMethod() . ' ' . $this->request->getPath() . ').');

            return $this->jsonResponse([
                'status'   => false,
                'messages' => 'Portal tidak terautorisasi (secret key tidak valid).',
                'result'   => 'error',
            ], 401);
        }

        return null;
    }

    /**
     * Key cache ticket SSO.
     */
    private function ticketKey(string $ticket): string
    {
        return self::TICKET_KEY_PREFIX . hash('sha256', $ticket);
    }

    /**
     * Susun data session login.
     * Key session mengikuti Web\Login::proses().
     * Cabang diambil otomatis dari data user (idbranchjob), bukan dari input portal.
     */
    private function buildSessionData(array $dtl, string $logindate): array
    {
        $branchNames = [
            '01'    => 'PT JATIM TAMAN STEEL MFG',
            '01.01' => 'PLANT I',
            '01.02' => 'PLANT II',
        ];

        $finalBranch = trim($dtl['idbranchjob'] ?? '');

        $finalBranchName = $branchNames[$finalBranch]
            ?? trim($dtl['nmbranchjob'] ?? '');

        return [
            'count'       => 1,
            'user'        => trim($dtl['nik'] ?? ''),
            'nama'        => trim($dtl['username'] ?? ''),
            'lvl'         => trim($dtl['level_akses'] ?? ''),
            'nik'         => trim($dtl['nik'] ?? ''),
            'loccode'     => trim($dtl['loccode'] ?? ''),
            'kddept'      => trim($dtl['kddept'] ?? ''),
            'roleid'      => trim($dtl['roleid'] ?? ''),
            'site_lang'   => trim($dtl['lang'] ?? ''),
            'logindate'   => $logindate,

            // USER PROFILE
            'nmlengkap'   => trim($dtl['nmlengkap'] ?? ''),
            'nickname'    => trim($dtl['nickname'] ?? ''),
            'idbranchjob' => $finalBranch,
            'nmbranchjob' => $finalBranchName,
        ];
    }

    /**
     * Tentukan halaman JAccounting tujuan setelah login.
     * Mengikuti Web\Login: ESS ke trans/ess_dashboard, lainnya ke dashboard/menu.
     */
    private function resolveTargetPath(array $sessionData): string
    {
        return trim((string) ($sessionData['roleid'] ?? '')) === 'ESS'
            ? 'trans/ess_dashboard'
            : 'dashboard/menu';
    }
}
