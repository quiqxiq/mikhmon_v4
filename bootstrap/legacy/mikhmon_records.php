<?php
/*
 * App v3 "sale record" helper shim.
 *
 * The implementation lives in App\Services\Legacy\RecordBuilder; this file
 * keeps the original global functions (names, parameters and return values)
 * because legacy process endpoints and bootstrap/legacy/sales_import.php still call them.
 * See bootstrap/legacy/mikhmon_scripts.php for the matching on-login script builder.
 */

if (!function_exists('mikhmon_script_parse')) {
    /**
     * @param mixed $name
     * @return array<int,string>
     */
    function mikhmon_script_parse($name)
    {
        return \App\Services\Legacy\RecordBuilder::parse($name);
    }
}

if (!function_exists('mikhmon_script_month')) {
    /**
     * @param mixed $name
     */
    function mikhmon_script_month($name)
    {
        return \App\Services\Legacy\RecordBuilder::month($name);
    }
}

if (!function_exists('mikhmon_count_rows')) {
    /**
     * @param mixed $rows
     */
    function mikhmon_count_rows($rows)
    {
        return \App\Services\Legacy\RecordBuilder::countRows($rows);
    }
}

if (!function_exists('mikhmon_scripts_normalize_owner')) {
    /**
     * @param mixed $API
     * @param mixed $cur_month
     */
    function mikhmon_scripts_normalize_owner($API, $cur_month = null)
    {
        return \App\Services\Legacy\RecordBuilder::normalizeOwner($API, $cur_month);
    }
}

if (!function_exists('mikhmon_scripts_all')) {
    /**
     * @param mixed $API
     * @param mixed $proplist
     * @return array<int,array<string,mixed>>
     */
    function mikhmon_scripts_all($API, $proplist = 'name')
    {
        return \App\Services\Legacy\RecordBuilder::all($API, $proplist);
    }
}

if (!function_exists('mikhmon_scripts_by_month')) {
    /**
     * @param array<int,array<string,mixed>> $rows
     * @param mixed $idbl
     * @return array<int,array<string,mixed>>
     */
    function mikhmon_scripts_by_month($rows, $idbl)
    {
        return \App\Services\Legacy\RecordBuilder::byMonth($rows, $idbl);
    }
}

if (!function_exists('mikhmon_scripts_by_source')) {
    /**
     * @param array<int,array<string,mixed>> $rows
     * @param mixed $idhr
     * @return array<int,array<string,mixed>>
     */
    function mikhmon_scripts_by_source($rows, $idhr)
    {
        return \App\Services\Legacy\RecordBuilder::bySource($rows, $idhr);
    }
}

if (!function_exists('mikhmon_sales_sync')) {
    /**
     * @param mixed $API
     * @param mixed $session
     */
    function mikhmon_sales_sync($API, $session)
    {
        return \App\Services\Legacy\RecordBuilder::salesSync($API, $session);
    }
}

if (!function_exists('mikhmon_scripts_sum_price')) {
    /**
     * @param array<int,array<string,mixed>> $rows
     */
    function mikhmon_scripts_sum_price($rows)
    {
        return \App\Services\Legacy\RecordBuilder::sumPrice($rows);
    }
}

if (!function_exists('mikhmon_scripts_stats')) {
    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,int|float|string>
     */
    function mikhmon_scripts_stats($rows)
    {
        return \App\Services\Legacy\RecordBuilder::stats($rows);
    }
}
