<?php
/*
 * Compatibility shim for the legacy session store (Phase 5).
 *
 * The session/admin CRUD moved to App\Repositories\SessionRepository and the
 * legacy `$data` row parser plus the pre-v2 sales_records adapter moved to
 * App\Services\Session\SessionStore. The historical global functions stay
 * here with their original names, signatures and return values so legacy
 * includes (readcfg.php, webhook.php, sales_import.php, ...) keep working.
 *
 * PHP 7.4-safe. Functions degrade gracefully (null/[]/0/false) when the DB
 * is unavailable.
 */

if (!class_exists('App\\Repositories\\SessionRepository')) {
    $mikhmonStoreAutoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
    if (is_file($mikhmonStoreAutoload)) {
        require_once $mikhmonStoreAutoload;
    }
}

if (!function_exists('mikhmon_session_repository')) {
    function mikhmon_session_repository()
    {
        static $repository = null;
        if ($repository === null && class_exists('App\\Repositories\\SessionRepository')) {
            // Legacy includes rely on the store creating its own tables on
            // first use; the new application runs migrations instead.
            if (function_exists('mikhmon_db_init')) {
                try {
                    mikhmon_db_init();
                } catch (Throwable $e) {
                    // Schema bootstrap is best effort.
                }
            }
            $repository = new \App\Repositories\SessionRepository();
        }

        return $repository;
    }
}

if (!function_exists('mikhmon_session_store')) {
    function mikhmon_session_store()
    {
        static $store = null;
        if ($store === null && class_exists('App\\Services\\Session\\SessionStore')) {
            $store = new \App\Services\Session\SessionStore(mikhmon_session_repository());
        }

        return $store;
    }
}

if (!function_exists('mikhmon_row_from_data')) {
    function mikhmon_row_from_data($name, $dataRow)
    {
        if (!class_exists('App\\Services\\Session\\SessionStore')) {
            return array();
        }

        return \App\Services\Session\SessionStore::rowFromLegacyData($name, $dataRow);
    }
}

if (!function_exists('mikhmon_sessions_all')) {
    function mikhmon_sessions_all()
    {
        $repository = mikhmon_session_repository();
        return $repository === null ? array() : $repository->all();
    }
}

if (!function_exists('mikhmon_session_get')) {
    function mikhmon_session_get($name)
    {
        $repository = mikhmon_session_repository();
        return $repository === null ? null : $repository->get((string)$name);
    }
}

if (!function_exists('mikhmon_session_get_by_id')) {
    function mikhmon_session_get_by_id($id)
    {
        $repository = mikhmon_session_repository();
        return $repository === null ? null : $repository->getById((int)$id);
    }
}

if (!function_exists('mikhmon_session_upsert')) {
    function mikhmon_session_upsert($fields)
    {
        $repository = mikhmon_session_repository();
        if ($repository === null || !is_array($fields)) {
            return false;
        }

        return $repository->upsert($fields);
    }
}

if (!function_exists('mikhmon_session_delete')) {
    function mikhmon_session_delete($name)
    {
        $repository = mikhmon_session_repository();
        return $repository === null ? false : $repository->delete((string)$name);
    }
}

if (!function_exists('mikhmon_admin_get')) {
    function mikhmon_admin_get()
    {
        $repository = mikhmon_session_repository();
        return $repository === null ? array() : $repository->adminGet();
    }
}

if (!function_exists('mikhmon_admin_set')) {
    function mikhmon_admin_set($user, $pass)
    {
        $repository = mikhmon_session_repository();
        return $repository === null ? false : $repository->adminSet((string)$user, (string)$pass);
    }
}

if (!function_exists('mikhmon_sales_insert')) {
    function mikhmon_sales_insert($row)
    {
        $store = mikhmon_session_store();
        if ($store === null || !is_array($row)) {
            return 0;
        }

        return $store->salesInsert($row);
    }
}

if (!function_exists('mikhmon_sales_date_variants')) {
    function mikhmon_sales_date_variants($d)
    {
        return class_exists('App\\Services\\Session\\SessionStore')
            ? \App\Services\Session\SessionStore::dateVariants($d)
            : array();
    }
}

if (!function_exists('mikhmon_sales_where')) {
    function mikhmon_sales_where($session, $source = null, $owner = null, $comment = null, $prefix = null)
    {
        if (!class_exists('App\\Services\\Session\\SessionStore')) {
            return array('session = ?', array((string)$session));
        }

        return \App\Services\Session\SessionStore::salesWhere($session, $source, $owner, $comment, $prefix);
    }
}

if (!function_exists('mikhmon_sales_find')) {
    function mikhmon_sales_find($session, $source = null, $owner = null, $comment = null, $limit = null, $offset = 0, $prefix = null)
    {
        $store = mikhmon_session_store();
        return $store === null ? array() : $store->salesFind($session, $source, $owner, $comment, $limit, $offset, $prefix);
    }
}

if (!function_exists('mikhmon_sales_count_for')) {
    function mikhmon_sales_count_for($session, $source = null, $owner = null, $comment = null, $prefix = null)
    {
        $store = mikhmon_session_store();
        return $store === null ? 0 : $store->salesCountFor($session, $source, $owner, $comment, $prefix);
    }
}

if (!function_exists('mikhmon_sales_sum_for')) {
    function mikhmon_sales_sum_for($session, $source = null, $owner = null, $comment = null, $prefix = null)
    {
        $store = mikhmon_session_store();
        return $store === null ? 0.0 : $store->salesSumFor($session, $source, $owner, $comment, $prefix);
    }
}

if (!function_exists('mikhmon_sales_resume_daily')) {
    function mikhmon_sales_resume_daily($session, $idbl)
    {
        $store = mikhmon_session_store();
        if ($store === null) {
            return array('summary' => '', 'total_count' => 0, 'total_sum' => 0.0, 'map' => array());
        }

        return $store->salesResumeDaily($session, $idbl);
    }
}

if (!function_exists('mikhmon_sales_today')) {
    function mikhmon_sales_today($session)
    {
        $store = mikhmon_session_store();
        return $store === null ? array('count' => 0, 'sum' => 0.0) : $store->salesToday($session);
    }
}

if (!function_exists('mikhmon_sales_stats')) {
    function mikhmon_sales_stats($session)
    {
        $store = mikhmon_session_store();
        if ($store === null) {
            return array(
                'total_count' => 0, 'total_sum' => 0.0,
                'month_count' => 0, 'month_sum' => 0.0, 'prev_sum' => 0.0,
                'today_count' => 0, 'today_sum' => 0.0,
                'month_bucket' => strtolower(date('M')) . date('Y'),
            );
        }

        return $store->salesStats($session);
    }
}

if (!function_exists('mikhmon_sales_count')) {
    function mikhmon_sales_count($session)
    {
        $store = mikhmon_session_store();
        return $store === null ? 0 : $store->salesCount($session);
    }
}

if (!function_exists('mikhmon_sales_find_by_name')) {
    function mikhmon_sales_find_by_name($session, $name)
    {
        $store = mikhmon_session_store();
        return $store === null ? false : $store->salesFindByName($session, $name);
    }
}

if (!function_exists('mikhmon_sales_sum_by_owner')) {
    function mikhmon_sales_sum_by_owner($session, $owner)
    {
        $store = mikhmon_session_store();
        return $store === null ? 0.0 : $store->salesSumByOwner($session, $owner);
    }
}

if (!function_exists('mikhmon_sales_delete')) {
    function mikhmon_sales_delete($session, $source = null, $owner = null)
    {
        $store = mikhmon_session_store();
        return $store === null ? 0 : $store->salesDelete($session, $source, $owner);
    }
}
