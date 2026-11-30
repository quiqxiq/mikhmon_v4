<?php

declare(strict_types=1);

namespace Mikhmon\Storage;

/**
 * Resolves a router session name or numeric ID to its permanent
 * mikhmon_sessions.id and current name, with graceful fallback (id=0)
 * when a session row has not been registered yet.
 */
final class SessionResolver
{
    /**
     * Resolve by session name or numeric ID (int).
     *
     * @param string|int $sessionOrId
     * @return array{id:int,name:string}
     */
    public static function resolve(Database $db, $sessionOrId): array
    {
        if (is_int($sessionOrId)) {
            $row = self::fetchById($db, $sessionOrId);
            if ($row !== null) {
                return array('id' => (int)$row['id'], 'name' => (string)$row['name']);
            }
            return array('id' => max(0, $sessionOrId), 'name' => '');
        }

        $name = (string)$sessionOrId;
        if ($name === '') {
            return array('id' => 0, 'name' => '');
        }
        $row = self::fetchByName($db, $name);
        if ($row !== null) {
            return array(
                'id' => isset($row['id']) ? (int)$row['id'] : 0,
                'name' => isset($row['name']) ? (string)$row['name'] : $name,
            );
        }
        return array('id' => 0, 'name' => $name);
    }

    /**
     * Canonical scope string for caches and locks (sid:<id> when registered).
     *
     * @param string|int $sessionOrId
     */
    public static function cacheScope(Database $db, $sessionOrId): string
    {
        $resolved = self::resolve($db, $sessionOrId);
        return $resolved['id'] > 0 ? ('sid:' . $resolved['id']) : $resolved['name'];
    }

    /**
     * Resolve just the permanent numeric ID (0 when unregistered).
     *
     * @param string|int $sessionOrId
     */
    public static function resolveId(Database $db, $sessionOrId): int
    {
        return self::resolve($db, $sessionOrId)['id'];
    }

    /**
     * Build a parameterized SQL predicate matching either session_id (preferred)
     * or unregistered/orphan rows where session_id = 0 AND session = ?.
     *
     * @param string|int $sessionOrId
     * @return array{0:string,1:array<int,mixed>,2:int,3:string} [sql, params, id, name]
     */
    public static function where(Database $db, $sessionOrId, string $alias = ''): array
    {
        $resolved = self::resolve($db, $sessionOrId);
        $prefix = $alias !== '' ? $alias . '.' : '';
        if ($resolved['id'] > 0) {
            return array($prefix . 'session_id = ?', array($resolved['id']), $resolved['id'], $resolved['name']);
        }
        return array(
            '(' . $prefix . 'session_id = 0 AND ' . $prefix . 'session = ?)',
            array($resolved['name']),
            0,
            $resolved['name'],
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function fetchByName(Database $db, string $name): ?array
    {
        try {
            return $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE name = ?', array($name));
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function fetchById(Database $db, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        try {
            return $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE id = ?', array($id));
        } catch (\Throwable $e) {
            return null;
        }
    }
}
