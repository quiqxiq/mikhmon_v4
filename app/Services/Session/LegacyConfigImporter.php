<?php

declare(strict_types=1);

namespace App\Services\Session;

use App\Repositories\SessionRepository;
use RuntimeException;

/**
 * Read the legacy `bootstrap/legacy/config.php` `$data` array and convert it
 * into router session rows / admin credentials for the SQLite store.
 *
 * The legacy file already contains encrypted router/admin passwords (the same
 * values the old app passed to decrypt()); this importer preserves those values
 * byte-for-byte instead of trying to decrypt or re-encrypt them.
 */
final class LegacyConfigImporter
{
    /** @var SessionRepository */
    private $sessions;

    public function __construct(?SessionRepository $sessions = null)
    {
        $this->sessions = $sessions !== null ? $sessions : new SessionRepository();
    }

    /**
     * Parse a legacy config.php without writing anything.
     *
     * @return array{admin: array{user: string, pass: string}|null, sessions: array<int, array<string, mixed>>}
     */
    public function parse(string $file): array
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new RuntimeException('config.php tidak ditemukan atau tidak bisa dibaca: ' . $file);
        }

        // The legacy file starts with a request-path guard and may call
        // header(). Give the include a non-config path in CLI/tests.
        $previousRequestUri = array_key_exists('REQUEST_URI', $_SERVER) ? $_SERVER['REQUEST_URI'] : null;
        $_SERVER['REQUEST_URI'] = '/legacy-config-import';
        ob_start();
        try {
            $loader = static function (string $__configFile): mixed {
                include $__configFile;
                $vars = get_defined_vars();

                return array_key_exists('data', $vars) ? $vars['data'] : null;
            };
            $data = $loader($file);
        } finally {
            ob_end_clean();
            if ($previousRequestUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $previousRequestUri;
            }
        }

        if (!is_array($data) || $data === []) {
            throw new RuntimeException('File tidak berisi array $data yang dikenali: ' . $file);
        }

        $admin = null;
        if (isset($data['mikhmon']) && is_array($data['mikhmon'])) {
            $adminRow = SessionStore::rowFromLegacyData('mikhmon', $data['mikhmon']);
            $adminUser = (string)($adminRow['user_host'] ?? '');
            $adminPass = (string)($adminRow['pass_host'] ?? '');
            if ($adminUser !== '' || $adminPass !== '') {
                $admin = ['user' => $adminUser, 'pass' => $adminPass];
            }
        }

        $sessions = [];
        foreach ($data as $name => $row) {
            $name = (string)$name;
            if ($name === '' || $name === 'mikhmon' || !is_array($row)) {
                continue;
            }
            $mapped = SessionStore::rowFromLegacyData($name, $row);
            $mapped = $this->normalizeHostPort($mapped);
            // New-session-only fields must not be invented from a legacy row.
            $mapped['webhook_url'] = '';
            $mapped['webhook_token'] = '';
            $sessions[] = $mapped;
        }

        return ['admin' => $admin, 'sessions' => $sessions];
    }

    /**
     * Insert/update a parsed plan. Existing sessions are skipped unless
     * $overwrite is true; existing webhook tokens are preserved by upsert().
     *
     * @param array{admin: array{user: string, pass: string}|null, sessions: array<int, array<string, mixed>>} $plan
     * @return array{admin_imported: bool, admin_skipped: bool, inserted: int, updated: int, skipped: int, sessions: array<int, string>, errors: array<int, string>}
     */
    public function import(array $plan, bool $overwrite = false): array
    {
        $result = [
            'admin_imported' => false,
            'admin_skipped' => false,
            'inserted' => 0,
            'updated' => 0,
            'skipped' => 0,
            'sessions' => [],
            'errors' => [],
        ];

        $admin = isset($plan['admin']) && is_array($plan['admin']) ? $plan['admin'] : null;
        if ($admin !== null) {
            $currentAdmin = $this->sessions->adminGet();
            $hasAdmin = trim((string)($currentAdmin['user'] ?? '')) !== ''
                || trim((string)($currentAdmin['pass'] ?? '')) !== '';
            if ($hasAdmin && !$overwrite) {
                $result['admin_skipped'] = true;
            } else {
                $ok = $this->sessions->adminSet((string)($admin['user'] ?? ''), (string)($admin['pass'] ?? ''));
                $result['admin_imported'] = $ok;
                if (!$ok) {
                    $result['errors'][] = 'admin: gagal menyimpan kredensial';
                }
            }
        }

        $rows = isset($plan['sessions']) && is_array($plan['sessions']) ? $plan['sessions'] : [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = (string)($row['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $existing = $this->sessions->get($name);
            if ($existing !== null && !$overwrite) {
                $result['skipped']++;
                continue;
            }
            $ok = $this->sessions->upsert($row);
            if (!$ok) {
                $result['errors'][] = $name . ': gagal menyimpan session';
                continue;
            }
            $result['sessions'][] = $name;
            if ($existing === null) {
                $result['inserted']++;
            } else {
                $result['updated']++;
            }
        }

        return $result;
    }

    /**
     * The legacy value is usually `host:port` but the new schema stores host
     * and port separately. Keep hostnames/plain IPs unchanged.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeHostPort(array $row): array
    {
        $host = trim((string)($row['ip_host'] ?? ''));
        $port = (int)($row['port_host'] ?? 8728);
        if ($port <= 0) {
            $port = 8728;
        }

        if ($host !== '') {
            if (preg_match('/^\[([^\]]+)\]:(\d+)$/', $host, $matches) === 1) {
                $host = $matches[1];
                $port = (int)$matches[2];
            } elseif (substr_count($host, ':') === 1 && preg_match('/^(.+):(\d+)$/', $host, $matches) === 1) {
                $host = $matches[1];
                $port = (int)$matches[2];
            }
        }

        $row['ip_host'] = $host;
        $row['port_host'] = $port;

        return $row;
    }
}
