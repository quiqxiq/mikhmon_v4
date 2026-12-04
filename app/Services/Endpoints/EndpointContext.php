<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use App\Database\Database;
use App\Services\Router\RouterClientInterface;

/**
 * Reads the context the legacy process/<name>.php scripts ran in.
 *
 * Every rewritten process/ file passes the caller scope (query string, POST,
 * session name, RouterosAPI instance) to its controller as one array. Missing
 * keys fall back to the superglobal exactly like the legacy script did.
 */
final class EndpointContext
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public static function get(array $ctx): array
    {
        return isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public static function post(array $ctx): array
    {
        return isset($ctx['_POST']) && is_array($ctx['_POST']) ? $ctx['_POST'] : $_POST;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public static function sessionName(array $ctx): string
    {
        if (isset($ctx['session']) && is_scalar($ctx['session'])) {
            return (string)$ctx['session'];
        }
        $get = self::get($ctx);

        return isset($get['session']) && is_scalar($get['session']) ? (string)$get['session'] : '';
    }

    /**
     * Read a value the legacy scope stored under $variable and the query string
     * stored under a dashed key (for example remove-user-profile).
     *
     * @param array<string,mixed> $ctx
     */
    public static function param(array $ctx, string $ctxKey, string $getKey): string
    {
        if (isset($ctx[$ctxKey]) && is_scalar($ctx[$ctxKey])) {
            return (string)$ctx[$ctxKey];
        }
        $get = self::get($ctx);

        return isset($get[$getKey]) && is_scalar($get[$getKey]) ? (string)$get[$getKey] : '';
    }

    /**
     * Value the legacy script read from $_SESSION (ubp/ubc/report/...).
     *
     * @param array<string,mixed> $ctx
     */
    public static function sessionValue(array $ctx, string $key): string
    {
        if (isset($ctx['session_data']) && is_array($ctx['session_data'])
            && isset($ctx['session_data'][$key]) && is_scalar($ctx['session_data'][$key])) {
            return (string)$ctx['session_data'][$key];
        }

        return isset($_SESSION[$key]) && is_scalar($_SESSION[$key]) ? (string)$_SESSION[$key] : '';
    }

    /**
     * Resolve the SQLite database the legacy script used. Controllers may pass
     * a Database in the context (tests); otherwise the application default is
     * used after the schema guard, like mikhmon_require_schema().
     *
     * @param array<string,mixed> $ctx
     */
    public static function database(array $ctx, bool $requireSchema = true): Database
    {
        if (isset($ctx['db']) && $ctx['db'] instanceof Database) {
            return $ctx['db'];
        }
        if ($requireSchema) {
            \mikhmon_require_schema();
        }

        return \mikhmon_database();
    }

    /**
     * Optional router client override for tests; production services build
     * their own client with RouterClientFactory or mikhmon_safe_router_client.
     *
     * @param array<string,mixed> $ctx
     */
    public static function client(array $ctx): ?RouterClientInterface
    {
        return isset($ctx['client']) && $ctx['client'] instanceof RouterClientInterface ? $ctx['client'] : null;
    }

    /**
     * The RouterosAPI instance the legacy page created/used, if any.
     *
     * @param array<string,mixed> $ctx
     */
    public static function api(array $ctx): ?\RouterosAPI
    {
        return isset($ctx['API']) && $ctx['API'] instanceof \RouterosAPI ? $ctx['API'] : null;
    }
}
