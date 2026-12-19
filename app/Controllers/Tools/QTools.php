<?php

namespace App\Controllers\Tools;

use App\Controllers\BaseController;
use App\Libraries\Qtools\CredentialVault;
use App\Libraries\Qtools\QueryEngine;
use App\Libraries\Qtools\SqlFormatter;
use App\Libraries\Qtools\SqlGuard;
use App\Models\Web\MWeb;
use InvalidArgumentException;
use Throwable;

/**
 * QTools - mini pgAdmin 4 yang terintegrasi dengan ERP JSYS.
 *
 * Autentikasi:
 * 1. Session ERP existing ($this->session->get('nama')).
 * 2. Verifikasi ulang username/password ERP dari tabel sc_mst.user
 *    (memakai model login existing MWeb::cek_user_login).
 * 3. Database Authentication (username/password PostgreSQL) yang diverifikasi
 *    dengan koneksi dinamis ke host/port/database dari Config\Database CI4.
 *
 * Password ERP hanya dipakai untuk verifikasi dan tidak disimpan.
 * Kredensial PostgreSQL disimpan terenkripsi pada session server-side.
 */
class QTools extends BaseController
{
    private const DEFAULT_TIMEOUT_MS = 30000;
    private const HISTORY_LIMIT      = 50;

    public function index()
    {
        if (! $this->session->get('nama')) {
            $this->forgetCredentials();

            return redirect()->to(base_url('/'));
        }

        if (! $this->isErpVerified()) {
            $this->forgetCredentials();

            return $this->renderAuth('Verifikasi ulang user ERP diperlukan sebelum membuka QTools.');
        }

        if ($this->readCredentials() === null) {
            return $this->renderAuth();
        }

        $engine = $this->makeEngine();

        try {
            $info = $engine->connect(self::DEFAULT_TIMEOUT_MS);
        } catch (Throwable $e) {
            $this->forgetCredentials();

            return $this->renderAuth('Koneksi database gagal: ' . $e->getMessage());
        } finally {
            $engine->close();
        }

        $config = $this->dbConfig();

        return $this->template->render('tools/qtools/v_index', [
            'title'           => 'QTools - PostgreSQL Query Tools',
            'qtoken'          => $this->token(),
            'db_info'         => $info,
            'db_name'         => (string) ($config['database'] ?? ''),
            'db_host'         => (string) ($config['hostname'] ?? 'localhost'),
            'db_port'         => (int) ($config['port'] ?? 5432),
            'row_limit'       => QueryEngine::ROW_LIMIT,
            'default_timeout' => self::DEFAULT_TIMEOUT_MS,
        ]);
    }

    private function renderAuth(?string $error = null)
    {
        $config = $this->dbConfig();

        return $this->template->render('tools/qtools/v_dbauth', [
            'title'      => 'QTools - Database Authentication',
            'qtoken'     => $this->token(),
            'db_host'    => (string) ($config['hostname'] ?? 'localhost'),
            'db_port'      => (int) ($config['port'] ?? 5432),
            'db_name'      => (string) ($config['database'] ?? ''),
            'erp_username' => trim((string) $this->session->get('nama')),
            'auth_error'   => $error,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dbConfig(): array
    {
        $config = config('Database');
        $group  = $config->default;

        if (! is_array($group)) {
            return [];
        }

        // Hanya parameter koneksi non-rahasia. Username/password ERP TIDAK
        // pernah diteruskan ke QueryEngine.
        return [
            'hostname' => $group['hostname'] ?? 'localhost',
            'port'     => (int) ($group['port'] ?? 5432),
            'database' => $group['database'] ?? '',
            'charset'  => $group['charset'] ?? 'UTF8',
        ];
    }

    private function token(): string
    {
        $token = $this->session->get('qtools_token');

        if (! is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('qtools_token', $token);
        }

        return $token;
    }

    private function verifyToken(): bool
    {
        $sessionToken = (string) $this->session->get('qtools_token');

        if ($sessionToken === '') {
            return false;
        }

        $posted = (string) $this->request->getHeaderLine('X-QTools-Token');

        if ($posted === '') {
            $posted = (string) $this->request->getPost('_qtoken');
        }

        return $posted !== '' && hash_equals($sessionToken, $posted);
    }

    private function isErpVerified(): bool
    {
        return (int) $this->session->get('qtools_erp_verified') === 1;
    }

    /**
     * Verifikasi ulang password user ERP terhadap tabel sc_mst.user.
     * Password hanya dipakai saat request ini dan tidak disimpan.
     */
    private function verifyErpPassword(): ?string
    {
        $sessionUser = strtoupper(trim((string) $this->session->get('nama')));
        $username    = strtoupper(trim((string) $this->request->getPost('erp_username')));
        $password    = (string) $this->request->getPost('erp_password');

        if ($username === '' || $password === '') {
            return 'Username dan password ERP wajib diisi.';
        }

        if ($sessionUser === '' || $username !== $sessionUser) {
            return 'Username ERP harus sama dengan user yang sedang login.';
        }

        try {
            $check = (new MWeb())->cek_user_login($username, $password, 'NO');
        } catch (Throwable $e) {
            return 'Verifikasi user ERP gagal. Silakan coba lagi.';
        }

        if (! $check || $check->getNumRows() !== 1) {
            return 'Username atau password ERP salah / user tidak aktif.';
        }

        return null;
    }

    private function requireErpJson()
    {
        if ($this->session->get('nama')) {
            return null;
        }

        $this->forgetCredentials();

        return $this->json([
            'status'   => false,
            'message'  => 'Session ERP berakhir. Silakan login ulang.',
            'redirect' => base_url('/'),
        ], 401);
    }

    private function json(array $payload, int $status = 200)
    {
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    /**
     * @return array{username: string, password: string}|null
     */
    private function readCredentials(): ?array
    {
        $sealed = $this->session->get('qtools_db_creds');

        if (! is_string($sealed) || $sealed === '') {
            return null;
        }

        try {
            $payload = (new CredentialVault())->open($sealed);
        } catch (Throwable $e) {
            return null;
        }

        if (! is_array($payload) || ! isset($payload['username'], $payload['password'])) {
            return null;
        }

        return [
            'username' => (string) $payload['username'],
            'password' => (string) $payload['password'],
        ];
    }

    /**
     * @return array{username: string, password: string}|null
     */
    private function credentialsFromRequest(): ?array
    {
        $username = trim((string) $this->request->getPost('db_username'));
        $password = (string) $this->request->getPost('db_password');

        if ($username === '' || strlen($username) > 128 || strlen($password) > 512) {
            return null;
        }

        if (preg_match('/[\x00-\x1F]/', $username . $password) === 1) {
            return null;
        }

        return [
            'username' => $username,
            'password' => $password,
        ];
    }

    /**
     * @param array{username: string, password: string}|null $credentials
     */
    private function makeEngine(?array $credentials = null): QueryEngine
    {
        $credentials = $credentials ?? $this->readCredentials() ?? ['username' => '', 'password' => ''];

        return new QueryEngine($this->dbConfig(), $credentials);
    }

    private function forgetCredentials(): void
    {
        $this->session->remove('qtools_db_creds');
        $this->session->remove('qtools_db_info');
        $this->session->remove('qtools_connected_at');
        $this->session->remove('qtools_erp_verified');
        $this->session->remove('qtools_erp_verified_at');
    }

    private function throttleDatabaseLogin(): bool
    {
        $key = 'qtools-db-' . md5(
            trim((string) $this->session->get('nama')) . '|' . $this->request->getIPAddress()
        );

        return service('throttler')->check($key, 10, MINUTE) !== false;
    }

    public function testConnection()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        if (! $this->throttleDatabaseLogin()) {
            return $this->json(['status' => false, 'message' => 'Terlalu banyak percobaan koneksi. Coba lagi beberapa saat.'], 429);
        }

        if ($erpError = $this->verifyErpPassword()) {
            return $this->json(['status' => false, 'message' => $erpError]);
        }

        $credentials = $this->credentialsFromRequest();

        if ($credentials === null) {
            return $this->json(['status' => false, 'message' => 'Database username / password tidak valid.'], 422);
        }

        $engine = $this->makeEngine($credentials);

        try {
            $info = $engine->connect(self::DEFAULT_TIMEOUT_MS);

            return $this->json([
                'status'  => true,
                'message' => 'Verifikasi user ERP dan koneksi PostgreSQL berhasil ke ' . ($info['database'] ?? '') . ' sebagai ' . ($info['username'] ?? '') . '.',
                'info'    => $info,
            ]);
        } catch (Throwable $e) {
            return $this->json([
                'status'  => false,
                'message' => 'Koneksi gagal: ' . $e->getMessage(),
            ]);
        } finally {
            $engine->close();
        }
    }

    public function connect()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        if (! $this->throttleDatabaseLogin()) {
            return $this->json(['status' => false, 'message' => 'Terlalu banyak percobaan koneksi. Coba lagi beberapa saat.'], 429);
        }

        if ($erpError = $this->verifyErpPassword()) {
            return $this->json(['status' => false, 'message' => $erpError]);
        }

        $credentials = $this->credentialsFromRequest();

        if ($credentials === null) {
            return $this->json(['status' => false, 'message' => 'Database username / password tidak valid.'], 422);
        }

        $engine = $this->makeEngine($credentials);

        try {
            $info = $engine->connect(self::DEFAULT_TIMEOUT_MS);
            $sealed = (new CredentialVault())->seal([
                'username' => $credentials['username'],
                'password' => $credentials['password'],
            ]);

            $this->session->set('qtools_db_creds', $sealed);
            $this->session->set('qtools_db_info', $info);
            $this->session->set('qtools_connected_at', date('Y-m-d H:i:s'));
            $this->session->set('qtools_erp_verified', 1);
            $this->session->set('qtools_erp_verified_at', date('Y-m-d H:i:s'));

            return $this->json([
                'status'   => true,
                'message'  => 'Verifikasi user ERP dan autentikasi PostgreSQL berhasil.',
                'redirect' => base_url('tools/qtools'),
                'info'     => $info,
            ]);
        } catch (Throwable $e) {
            return $this->json([
                'status'  => false,
                'message' => 'Autentikasi PostgreSQL gagal: ' . $e->getMessage(),
            ]);
        } finally {
            $engine->close();
        }
    }

    public function disconnect()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        $this->forgetCredentials();

        return $this->json([
            'status'   => true,
            'message'  => 'Sesi database QTools telah diakhiri.',
            'redirect' => base_url('tools/qtools'),
        ]);
    }

    public function changeConnection()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        $this->forgetCredentials();

        return $this->json([
            'status'   => true,
            'message'  => 'Silakan masukkan kredensial database baru.',
            'redirect' => base_url('tools/qtools'),
        ]);
    }

    public function reconnect()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        $credentials = $this->readCredentials();

        if (! $this->isErpVerified() || $credentials === null) {
            return $this->json([
                'status'   => false,
                'message'  => 'Verifikasi ERP / sesi database tidak ditemukan. Silakan autentikasi ulang.',
                'redirect' => base_url('tools/qtools'),
            ], 401);
        }

        $engine = $this->makeEngine($credentials);

        try {
            $info = $engine->connect(self::DEFAULT_TIMEOUT_MS);
            $this->session->set('qtools_db_info', $info);
            $this->session->set('qtools_connected_at', date('Y-m-d H:i:s'));

            return $this->json([
                'status'  => true,
                'message' => 'Reconnect berhasil.',
                'info'    => $info,
            ]);
        } catch (Throwable $e) {
            return $this->json([
                'status'  => false,
                'message' => 'Reconnect gagal: ' . $e->getMessage(),
            ]);
        } finally {
            $engine->close();
        }
    }

    public function status()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->isErpVerified() || $this->readCredentials() === null) {
            return $this->json([
                'status'   => false,
                'message'  => 'Verifikasi ERP / sesi database belum terautentikasi.',
                'redirect' => base_url('tools/qtools'),
            ], 401);
        }

        return $this->json([
            'status'       => true,
            'info'         => $this->session->get('qtools_db_info'),
            'connected_at' => $this->session->get('qtools_connected_at'),
        ]);
    }

    public function execute()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        $credentials = $this->readCredentials();

        if (! $this->isErpVerified() || $credentials === null) {
            return $this->json([
                'status'   => false,
                'message'  => 'Verifikasi ERP / sesi database tidak ditemukan. Silakan autentikasi ulang.',
                'redirect' => base_url('tools/qtools'),
            ], 401);
        }

        $rawSql = (string) $this->request->getPost('sql');
        $guard  = new SqlGuard();

        try {
            $statement = $guard->singleStatement($rawSql);
        } catch (InvalidArgumentException $e) {
            return $this->json([
                'status'  => false,
                'message' => $e->getMessage(),
                'error'   => [
                    'code'     => 'SQL_GUARD',
                    'severity' => 'ERROR',
                    'message'  => $e->getMessage(),
                    'detail'   => '',
                    'hint'     => '',
                    'position' => 0,
                    'context'  => '',
                ],
            ]);
        }

        $reason = $guard->confirmationReason($statement);

        if ($reason !== null && (string) $this->request->getPost('confirmed') !== '1') {
            return $this->json([
                'status'                => false,
                'requires_confirmation' => true,
                'reason'                => $reason,
                'message'               => $reason,
            ], 409);
        }

        $timeout  = (int) $this->request->getPost('timeout');
        $timeout  = $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT_MS;
        $engine   = $this->makeEngine($credentials);

        try {
            $engine->connect($timeout);
            $result = $engine->execute($statement, $timeout);
        } catch (Throwable $e) {
            $result = [
                'status'         => false,
                'statement_type' => $guard->leadingKeyword($statement),
                'columns'        => [],
                'rows'           => [],
                'row_count'      => 0,
                'affected_rows'  => null,
                'has_more'       => false,
                'exec_ms'        => 0,
                'notices'        => [],
                'error'          => [
                    'code'     => 'CONNECTION',
                    'severity' => 'ERROR',
                    'message'  => 'Koneksi database gagal: ' . $e->getMessage(),
                    'detail'   => '',
                    'hint'     => '',
                    'position' => 0,
                    'context'  => '',
                ],
                'message'        => 'Koneksi database gagal: ' . $e->getMessage(),
            ];
        } finally {
            $engine->close();
        }

        $dbInfo = $this->session->get('qtools_db_info');
        $dbUser = is_array($dbInfo) && isset($dbInfo['username'])
            ? (string) $dbInfo['username']
            : $credentials['username'];

        $this->appendHistory($result, $statement, $dbUser);

        $result['server_time'] = date('Y-m-d H:i:s');

        return $this->json($result);
    }

    public function format()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        if (! $this->isErpVerified() || $this->readCredentials() === null) {
            return $this->json(['status' => false, 'message' => 'Verifikasi ERP / sesi database tidak ditemukan.'], 401);
        }

        $sql = (string) $this->request->getPost('sql');

        if (trim($sql) === '') {
            return $this->json(['status' => false, 'message' => 'SQL masih kosong.'], 422);
        }

        return $this->json([
            'status'    => true,
            'formatted' => (new SqlFormatter())->format($sql),
        ]);
    }

    public function explorer()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        $credentials = $this->readCredentials();

        if (! $this->isErpVerified() || $credentials === null) {
            return $this->json([
                'status'   => false,
                'message'  => 'Verifikasi ERP / sesi database tidak ditemukan. Silakan autentikasi ulang.',
                'redirect' => base_url('tools/qtools'),
            ], 401);
        }

        $type = strtolower(trim((string) $this->request->getGet('type')));
        $allowed = ['databases', 'schemas', 'tables', 'views', 'functions', 'procedures', 'sequences', 'columns'];

        if (! in_array($type, $allowed, true)) {
            return $this->json(['status' => false, 'message' => 'Tipe explorer tidak valid.'], 422);
        }

        $schema = trim((string) $this->request->getGet('schema'));
        $name   = trim((string) $this->request->getGet('name'));

        if (strlen($schema) > 128 || strlen($name) > 128) {
            return $this->json(['status' => false, 'message' => 'Nama schema / objek terlalu panjang.'], 422);
        }

        $engine = $this->makeEngine($credentials);

        try {
            $engine->connect(self::DEFAULT_TIMEOUT_MS);
            $data = $engine->explorer($type, $schema !== '' ? $schema : null, $name !== '' ? $name : null);

            return $this->json(['status' => true, 'data' => $data]);
        } catch (Throwable $e) {
            return $this->json([
                'status'  => false,
                'message' => 'Gagal memuat explorer: ' . $e->getMessage(),
            ]);
        } finally {
            $engine->close();
        }
    }

    public function history()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->isErpVerified() || $this->readCredentials() === null) {
            return $this->json(['status' => false, 'message' => 'Verifikasi ERP / sesi database tidak ditemukan.'], 401);
        }

        $history = $this->session->get('qtools_history');

        return $this->json([
            'status' => true,
            'data'   => is_array($history) ? array_values($history) : [],
        ]);
    }

    public function clearHistory()
    {
        if ($denied = $this->requireErpJson()) {
            return $denied;
        }

        if (! $this->verifyToken()) {
            return $this->json(['status' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }

        if (! $this->isErpVerified() || $this->readCredentials() === null) {
            return $this->json(['status' => false, 'message' => 'Verifikasi ERP / sesi database tidak ditemukan.'], 401);
        }

        $this->session->set('qtools_history', []);

        return $this->json(['status' => true, 'message' => 'Query history dibersihkan.']);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function appendHistory(array $result, string $sql, string $dbUser): void
    {
        $history = $this->session->get('qtools_history');

        if (! is_array($history)) {
            $history = [];
        }

        array_unshift($history, [
            'id'             => bin2hex(random_bytes(8)),
            'sql'            => $this->redactSql($sql),
            'user'           => trim((string) $this->session->get('nama')),
            'db_user'        => $dbUser,
            'at'             => date('Y-m-d H:i:s'),
            'status'         => ! empty($result['status']) ? 'success' : 'error',
            'exec_ms'        => (float) ($result['exec_ms'] ?? 0),
            'row_count'      => (int) ($result['row_count'] ?? 0),
            'affected_rows'  => $result['affected_rows'] ?? null,
            'statement_type' => (string) ($result['statement_type'] ?? ''),
            'message'        => mb_substr((string) ($result['message'] ?? ''), 0, 500),
        ]);

        $this->session->set('qtools_history', array_slice($history, 0, self::HISTORY_LIMIT));
    }

    /**
     * Redaksi password literal pada SQL sebelum disimpan ke history.
     */
    private function redactSql(string $sql): string
    {
        $sql = preg_replace(
            "/(PASSWORD\\s+)'(?:[^']|'')*'/i",
            "$1'***'",
            $sql
        );

        $sql = preg_replace(
            '/(IDENTIFIED\\s+BY\\s+)[^\\s;]+/i',
            '$1***',
            (string) $sql
        );

        return mb_substr((string) $sql, 0, 4000);
    }
}
