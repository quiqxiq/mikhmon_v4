<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Database;
use App\Support\Config;

/**
 * SQLite store for router sessions (`mikhmon_sessions`) and the legacy admin
 * account (`mikhmon_config`).
 *
 * This replaces the CRUD half of bootstrap/legacy/sessions_store.php. The public API keeps
 * the legacy semantics:
 *
 * - reads return []/null when the database (or table) is unavailable;
 * - writes return false instead of throwing;
 * - upsert() updates by permanent `id` when one is supplied, falls back to
 *   `name`, and inserts otherwise (the rename flow relies on this);
 * - delete() reports true when the statement ran, even when no row matched
 *   (the legacy helper returned PDOStatement::execute()).
 *
 * The connection is resolved lazily: an injected Database wins, then the
 * application connection (mikhmon_database()), then a direct connection at the
 * configured path. Resolution never throws.
 */
final class SessionRepository
{
    /**
     * Columns owned by a session row (the legacy whitelist).
     *
     * @var array<int,string>
     */
    private static $columns = [
        'name',
        'ip_host',
        'port_host',
        'user_host',
        'pass_host',
        'hotspot_name',
        'dns_name',
        'currency',
        'areload',
        'iface',
        'infolp',
        'idleto',
        'live_report',
        'raw',
        'webhook_url',
        'webhook_token',
    ];

    /** @var Database|null */
    private $db;

    /** @var bool */
    private $resolved = false;

    public function __construct(?Database $db = null)
    {
        $this->db = $db;
    }

    /**
     * Resolve the SQLite connection, or null when it is unavailable.
     */
    public function database(): ?Database
    {
        if ($this->resolved) {
            return $this->db;
        }
        $this->resolved = true;
        if ($this->db !== null) {
            return $this->db;
        }

        if (function_exists('mikhmon_database')) {
            try {
                $this->db = \mikhmon_database();
            } catch (\Throwable $e) {
                $this->db = null;
            }
            if ($this->db !== null) {
                return $this->db;
            }
        }

        try {
            $this->db = new Database(Config::dbPath());
        } catch (\Throwable $e) {
            $this->db = null;
        }

        return $this->db;
    }

    /**
     * Session names ordered alphabetically.
     *
     * @return array<int,string>
     */
    public function all(): array
    {
        $db = $this->database();
        if ($db === null) {
            return [];
        }

        try {
            $names = [];
            foreach ($db->fetchAll('SELECT name FROM mikhmon_sessions ORDER BY name') as $row) {
                $names[] = (string)$row['name'];
            }

            return $names;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public function get(string $name): ?array
    {
        $db = $this->database();
        if ($db === null) {
            return null;
        }

        try {
            return $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE name = ?', [$name]);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public function getById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $db = $this->database();
        if ($db === null) {
            return null;
        }

        try {
            return $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE id = ?', [$id]);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Insert or update a session row, keeping unspecified columns.
     *
     * @param array<string,mixed> $fields
     */
    public function upsert(array $fields): bool
    {
        $db = $this->database();
        if ($db === null) {
            return false;
        }

        $targetId = isset($fields['id']) ? (int)$fields['id'] : 0;
        $fields = array_intersect_key($fields, array_flip(self::$columns));
        if (empty($fields['name'])) {
            return false;
        }

        try {
            $row = $targetId > 0 ? $this->getById($targetId) : null;
            if ($row === null) {
                $row = $this->get((string)$fields['name']);
            }

            if ($row !== null) {
                $full = [];
                foreach (self::$columns as $column) {
                    $full[$column] = array_key_exists($column, $fields)
                        ? $fields[$column]
                        : (isset($row[$column]) ? $row[$column] : '');
                }
                $params = array_values($full);
                if (isset($row['id']) && (int)$row['id'] > 0) {
                    $params[] = (int)$row['id'];
                    $db->execute(
                        'UPDATE mikhmon_sessions SET ' . $this->assignments() . ' WHERE id = ?',
                        $params,
                    );
                } else {
                    $params[] = (string)$row['name'];
                    $db->execute(
                        'UPDATE mikhmon_sessions SET ' . $this->assignments() . ' WHERE name = ?',
                        $params,
                    );
                }

                return true;
            }

            $values = [];
            foreach (self::$columns as $column) {
                $values[$column] = isset($fields[$column]) ? $fields[$column] : '';
            }
            $db->execute(
                'INSERT INTO mikhmon_sessions (' . $this->quotedColumns() . ') VALUES ('
                    . implode(',', array_fill(0, count(self::$columns), '?')) . ')',
                array_values($values),
            );

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Delete a session by name. Mirrors the legacy boolean result (true when
     * the DELETE statement itself succeeded).
     */
    public function delete(string $name): bool
    {
        $db = $this->database();
        if ($db === null) {
            return false;
        }

        try {
            $db->execute('DELETE FROM mikhmon_sessions WHERE name = ?', [$name]);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Admin credentials from mikhmon_config, [] when unset/unavailable.
     *
     * @return array{user?:string,pass?:string}|array{}
     */
    public function adminGet(): array
    {
        $db = $this->database();
        if ($db === null) {
            return [];
        }

        try {
            $row = $db->fetchOne('SELECT admin_user, admin_pass FROM mikhmon_config WHERE id = 1');
            if ($row === null) {
                return [];
            }

            return ['user' => $row['admin_user'], 'pass' => $row['admin_pass']];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Persist admin credentials (update when the row exists, insert otherwise).
     */
    public function adminSet(string $user, string $password): bool
    {
        $db = $this->database();
        if ($db === null) {
            return false;
        }

        try {
            if ((int)$db->value('SELECT COUNT(*) FROM mikhmon_config WHERE id = 1') > 0) {
                $db->execute(
                    'UPDATE mikhmon_config SET admin_user = ?, admin_pass = ? WHERE id = 1',
                    [$user, $password],
                );
            } else {
                $db->execute(
                    'INSERT INTO mikhmon_config (id, admin_user, admin_pass) VALUES (1, ?, ?)',
                    [$user, $password],
                );
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function assignments(): string
    {
        $parts = [];
        foreach (self::$columns as $column) {
            $parts[] = '"' . $column . '" = ?';
        }

        return implode(', ', $parts);
    }

    private function quotedColumns(): string
    {
        $columns = [];
        foreach (self::$columns as $column) {
            $columns[] = '"' . $column . '"';
        }

        return implode(',', $columns);
    }
}
