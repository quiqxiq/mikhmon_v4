<?php

declare(strict_types=1);

/**
 * Canonical URL contract of the legacy App UI.
 *
 * These URLs are used by operators (bookmarks), the JavaScript UI (fetch/AJAX),
 * voucher/QR print pages and RouterOS on-login webhooks. The refactor must not
 * break any of them. This fixture is consumed by tools/url-contract.php and
 * tests/UrlContractTest.php.
 *
 * Entry page format:
 *   'script'  => index|admin  (which entry script receives the request)
 *   'param'   => query parameter read by the entry script
 *   'value'   => expected value; null means "any non-empty value"
 *   'handler' => file that renders/executes the page today
 *
 * After a page is converted to a controller this file keeps the same entry and
 * the tool will match the value against routes/web.php (or routes/admin.php)
 * instead of the legacy route table.
 */

return array(
    'entry_scripts' => array(
        'index' => 'index.php',
        'admin' => 'admin.php',
    ),
    'route_tables' => array(
        'index' => array('routes/web.php', 'src/Http/routes/index.routes.php'),
        'admin' => array('routes/admin.php', 'src/Http/routes/admin.routes.php'),
    ),

    'pages' => array(
        // --- index.php: session-scoped UI -------------------------------
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'logout', 'handler' => 'index.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'dashboard', 'handler' => 'app/Http/Controllers/DashboardController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'log', 'handler' => 'app/Http/Controllers/HotspotController.php'),
        array('script' => 'index', 'param' => 'report', 'value' => 'userlog', 'handler' => 'app/Http/Controllers/ReportController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'about', 'handler' => 'app/Http/Controllers/AboutController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'add-user', 'handler' => 'app/Http/Controllers/HotspotUsersController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'users', 'handler' => 'app/Http/Controllers/HotspotUsersController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'users-by-profile', 'handler' => 'app/Http/Controllers/HotspotUsersController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'export-users', 'handler' => 'app/Http/Controllers/HotspotExportController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'quick-print', 'handler' => 'app/Http/Controllers/HotspotQuickPrintController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'list-quick-print', 'handler' => 'app/Http/Controllers/HotspotQuickPrintController.php'),
        array('script' => 'index', 'param' => 'hotspot-user', 'value' => 'add', 'handler' => 'app/Http/Controllers/HotspotUsersController.php'),
        array('script' => 'index', 'param' => 'hotspot-user', 'value' => 'generate', 'handler' => 'app/Http/Controllers/HotspotGenerateController.php'),
        array('script' => 'index', 'param' => 'hotspot-user', 'value' => null, 'handler' => 'app/Http/Controllers/HotspotUsersController.php'),
        array('script' => 'index', 'param' => 'remove-hotspot-user', 'value' => null, 'handler' => 'process/removehotspotuser.php'),
        array('script' => 'index', 'param' => 'remove-hotspot-users', 'value' => null, 'handler' => 'process/removehotspotuser.php'),
        array('script' => 'index', 'param' => 'remove-hotspot-user-by-comment', 'value' => null, 'handler' => 'process/removehotspotuserbycomment.php'),
        array('script' => 'index', 'param' => 'remove-hotspot-user-expired', 'value' => null, 'handler' => 'process/removeexpiredhotspotuser.php'),
        array('script' => 'index', 'param' => 'reset-hotspot-user', 'value' => null, 'handler' => 'process/resethotspotuser.php'),
        array('script' => 'index', 'param' => 'enable-hotspot-user', 'value' => null, 'handler' => 'process/enablehotspotuser.php'),
        array('script' => 'index', 'param' => 'disable-hotspot-user', 'value' => null, 'handler' => 'process/disablehotspotuser.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'user-profiles', 'handler' => 'app/Http/Controllers/HotspotProfilesController.php'),
        array('script' => 'index', 'param' => 'user-profile', 'value' => 'add', 'handler' => 'app/Http/Controllers/HotspotProfilesController.php'),
        array('script' => 'index', 'param' => 'user-profile', 'value' => null, 'handler' => 'app/Http/Controllers/HotspotProfilesController.php'),
        array('script' => 'index', 'param' => 'remove-user-profile', 'value' => null, 'handler' => 'process/removeuserprofile.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'active', 'handler' => 'app/Http/Controllers/HotspotActiveController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'dhcp-leases', 'handler' => 'app/Http/Controllers/DhcpController.php'),
        array('script' => 'index', 'param' => 'interface', 'value' => 'traffic-monitor', 'handler' => 'app/Http/Controllers/TrafficController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'hosts', 'handler' => 'app/Http/Controllers/HotspotHostsController.php'),
        // Known pre-existing broken route: the route table includes hotspot/binding.php,
        // but that file does not exist in the repository. Kept in the contract so the gap
        // stays visible; a later phase either restores or removes the feature.
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'binding', 'handler' => 'hotspot/binding.php', 'knownBroken' => true),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'template-editor', 'handler' => 'app/Http/Controllers/VoucherEditorController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'uplogo', 'handler' => 'app/Http/Controllers/LogoController.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'cookies', 'handler' => 'app/Http/Controllers/HotspotCookiesController.php'),
        array('script' => 'index', 'param' => 'remove-cookie', 'value' => null, 'handler' => 'process/removecookie.php'),
        array('script' => 'index', 'param' => 'hotspot', 'value' => 'ipbinding', 'handler' => 'app/Http/Controllers/HotspotBindingController.php'),
        array('script' => 'index', 'param' => 'remove-ip-binding', 'value' => null, 'handler' => 'process/pipbinding.php'),
        array('script' => 'index', 'param' => 'enable-ip-binding', 'value' => null, 'handler' => 'process/pipbinding.php'),
        array('script' => 'index', 'param' => 'disable-ip-binding', 'value' => null, 'handler' => 'process/pipbinding.php'),
        array('script' => 'index', 'param' => 'remove-user-active', 'value' => null, 'handler' => 'process/removeuseractive.php'),
        array('script' => 'index', 'param' => 'remove-host', 'value' => null, 'handler' => 'process/removehost.php'),
        array('script' => 'index', 'param' => 'mac', 'value' => null, 'handler' => 'process/makebinding.php', 'knownBroken' => true),
        array('script' => 'index', 'param' => 'report', 'value' => 'selling', 'handler' => 'app/Http/Controllers/SellingController.php'),
        array('script' => 'index', 'param' => 'report', 'value' => 'resume-report', 'handler' => 'app/Http/Controllers/ReportController.php'),
        array('script' => 'index', 'param' => 'report', 'value' => 'export', 'handler' => 'report/export.php', 'knownBroken' => true),
        array('script' => 'index', 'param' => 'remove-report', 'value' => null, 'handler' => 'process/removereport.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'secrets', 'handler' => 'app/Http/Controllers/PppSecretController.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'addsecret', 'handler' => 'app/Http/Controllers/PppSecretController.php'),
        array('script' => 'index', 'param' => 'secret', 'value' => null, 'handler' => 'app/Http/Controllers/PppSecretController.php'),
        array('script' => 'index', 'param' => 'remove-pppsecret', 'value' => null, 'handler' => 'app/Http/Controllers/PppSecretController.php'),
        array('script' => 'index', 'param' => 'enable-pppsecret', 'value' => null, 'handler' => 'app/Http/Controllers/PppSecretController.php'),
        array('script' => 'index', 'param' => 'disable-pppsecret', 'value' => null, 'handler' => 'app/Http/Controllers/PppSecretController.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'profiles', 'handler' => 'app/Http/Controllers/PppProfileController.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'add-profile', 'handler' => 'app/Http/Controllers/PppProfileController.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'edit-profile', 'handler' => 'app/Http/Controllers/PppProfileController.php'),
        array('script' => 'index', 'param' => 'remove-pprofile', 'value' => null, 'handler' => 'app/Http/Controllers/PppProfileController.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'active', 'handler' => 'app/Http/Controllers/PppActiveController.php'),
        array('script' => 'index', 'param' => 'ppp', 'value' => 'nonactive', 'handler' => 'app/Http/Controllers/PppActiveController.php'),
        array('script' => 'index', 'param' => 'remove-pactive', 'value' => null, 'handler' => 'process/removepactive.php'),
        array('script' => 'index', 'param' => 'system', 'value' => 'scheduler', 'handler' => 'app/Http/Controllers/SystemController.php'),
        array('script' => 'index', 'param' => 'remove-scheduler', 'value' => null, 'handler' => 'process/pscheduler.php'),
        array('script' => 'index', 'param' => 'enable-scheduler', 'value' => null, 'handler' => 'process/pscheduler.php'),
        array('script' => 'index', 'param' => 'disable-scheduler', 'value' => null, 'handler' => 'process/pscheduler.php'),

        // --- admin.php: login, sessions, router settings, tools ---------
        array('script' => 'admin', 'param' => 'id', 'value' => 'login', 'handler' => 'app/Http/Controllers/AuthController.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'sessions', 'handler' => 'app/Http/Controllers/SessionSettingsController.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'settings', 'handler' => 'app/Http/Controllers/SessionSettingsController.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'connect', 'handler' => 'admin.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'uplogo', 'handler' => 'app/Http/Controllers/LogoController.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'reboot', 'handler' => 'process/reboot.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'shutdown', 'handler' => 'process/shutdown.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'remove-session', 'handler' => 'admin.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'about', 'handler' => 'app/Http/Controllers/AboutController.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'logout', 'handler' => 'admin.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'remove-logo', 'handler' => 'app/Http/Controllers/LogoController.php'),
        array('script' => 'admin', 'param' => 'id', 'value' => 'editor', 'handler' => 'app/Http/Controllers/VoucherEditorController.php'),
    ),

    'endpoints' => array(
        // Called directly by the UI via fetch/AJAX (relative URLs).
        'dashboard/aload.php',
        'process/index.php',
        'process/sales_sync.php',
        'process/sales_sync_stream.php',
        'process/sales_webhook.php',
        'process/live_sales.php',
        'process/live_users.php',
        'process/live_hotspot.php',
        'process/live_compare.php',
        'process/hotspot_servers.php',
        'process/getvalidprice.php',
        'process/sales_report_data.php',
        'process/export_sales.php',
        'process/profile_schedulers.php',

        // Public utility pages.
        'status/index.php',
        'status/status.php',
        'status/ping-test.php',
        'report/print.php',
        'report/livereport.php',
        'voucher/print.php',
        'voucher/printbt.php',
    ),
);
