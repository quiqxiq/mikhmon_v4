<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Computes the legacy `bootstrap/legacy/menu.php` active-flag chain.
 *
 * Split out of App\Support\MenuBuilder to keep each view-data class small.
 * Input is the normalised page context (`MenuBuilder::query()`) plus the
 * legacy labels (`_dashboard`, `_users`, ...); output keeps the exact keys and
 * "active"/"menu-open" class values the shell JavaScript/CSS expects.
 */
final class MenuState
{
    /** Class flags produced by the legacy `elseif` chain. */
    private const ACTIVE_KEYS = [
        'shome', 'squick', 'susersl', 'susers', 'sadduser', 'sgenuser', 'suserprofiles',
        'suserprof', 'sadduserprof', 'sactive', 'shosts', 'slease', 'strafficmonitor',
        'sipbind', 'ssett', 'teditor', 'uplogo', 'scookies', 'log', 'slog', 'sulog',
        'mppp', 'ssecrets', 'spprofile', 'spactive', 'spnonactive', 'sysmenu', 'ssch',
        'sselling', 'susersbp', 'ssesslist', 'snsettings', 'ssettings', 'sabout',
        'suplogo', 'seditor',
    ];

    /** "menu-open" flags for the dropdown containers. */
    private const OPEN_KEYS = [
        'umenu', 'upmenu', 'hamenu', 'hmenu', 'ibmenu', 'cmenu', 'lmenu', 'schmenu',
        'settmenu', 'pppmenu',
    ];

    /**
     * @param array<string,string> $q normalised request parameters (see MenuBuilder::query())
     * @param array<string,string> $labels underscore-prefixed legacy language strings
     * @return array{mpage:string,active:array<string,string>,open:array<string,string>}
     */
    public function build(array $q, string $url, array $labels): array
    {
        $active = array_fill_keys(self::ACTIVE_KEYS, '');
        $open = array_fill_keys(self::OPEN_KEYS, '');
        $mpage = '';

        $hotspot = $q['hotspot'] ?? '';
        $hotspotuser = $q['hotspotuser'] ?? '';
        $userprofile = $q['userprofile'] ?? '';
        $minterface = $q['minterface'] ?? '';
        $report = $q['report'] ?? '';
        $ppp = $q['ppp'] ?? '';
        $sys = $q['sys'] ?? '';
        $router = $q['router'] ?? '';
        $id = $q['id'] ?? '';
        $session = $q['session'] ?? '';
        $label = static function (string $key) use ($labels): string {
            return isset($labels[$key]) ? (string)$labels[$key] : '';
        };
        $parts = explode('/', $url);
        $last = (string)end($parts);
        $flag = static function (string $key) use ($q): bool {
            return ($q[$key] ?? '') !== '';
        };

        if ($hotspot === 'dashboard' || substr($last, 0, 8) === '?session') {
            $active['shome'] = 'active';
            $mpage = $label('_dashboard');
        } elseif ($hotspot === 'quick-print' || $hotspot === 'list-quick-print') {
            $active['squick'] = 'active';
            $mpage = $label('_quick_print');
        } elseif ($hotspot === 'users' || $flag('userbyprofile') || $hotspot === 'export-users'
            || $flag('removehotspotuserbycomment') || $flag('removehotspotuser')
            || $flag('removehotspotusers') || $flag('disablehotspotuser') || $flag('enablehotspotuser')) {
            $active['susersl'] = $active['susers'] = 'active';
            $mpage = $label('_users');
            $open['umenu'] = 'menu-open';
        } elseif ($hotspotuser === 'add') {
            $active['sadduser'] = $active['susers'] = 'active';
            $mpage = $label('_users');
            $open['umenu'] = 'menu-open';
        } elseif ($hotspotuser === 'generate') {
            $active['sgenuser'] = $active['susers'] = 'active';
            $mpage = $label('_users');
            $open['umenu'] = 'menu-open';
        } elseif ($flag('userbyname') || $flag('resethotspotuser')) {
            $active['susers'] = 'active';
            $mpage = $label('_users');
            $open['umenu'] = 'menu-open';
        } elseif ($hotspot === 'user-profiles') {
            $active['suserprofiles'] = $active['suserprof'] = 'active';
            $mpage = $label('_user_profile');
            $open['upmenu'] = 'menu-open';
        } elseif ($hotspot === 'active' || $flag('removeuseractive')) {
            $active['sactive'] = 'active';
            $mpage = $label('_hotspot_active');
            $open['hamenu'] = 'menu-open';
        } elseif (in_array($hotspot, ['hosts', 'hostp', 'hosta'], true) || $flag('removehost')) {
            $active['shosts'] = 'active';
            $mpage = $label('_hosts');
            $open['hmenu'] = 'menu-open';
        } elseif ($hotspot === 'dhcp-leases') {
            $active['slease'] = 'active';
            $mpage = $label('_dhcp_leases');
        } elseif ($minterface === 'traffic-monitor') {
            $active['strafficmonitor'] = 'active';
            $mpage = $label('_traffic_monitor');
        } elseif ($hotspot === 'ipbinding' || $hotspot === 'binding'
            || $flag('removeipbinding') || $flag('enableipbinding') || $flag('disableipbinding')) {
            $active['sipbind'] = 'active';
            $mpage = $label('_ip_bindings');
            $open['ibmenu'] = 'menu-open';
        } elseif ($hotspot === 'template-editor') {
            $active['ssett'] = $active['teditor'] = 'active';
            $mpage = $label('_template_editor');
            $open['settmenu'] = 'menu-open';
        } elseif ($hotspot === 'uplogo') {
            $active['ssett'] = $active['uplogo'] = 'active';
            $mpage = $label('_upload_logo');
            $open['settmenu'] = 'menu-open';
        } elseif ($hotspot === 'cookies' || $flag('removecookie')) {
            $active['scookies'] = 'active';
            $mpage = $label('_hotspot_cookies');
            $open['cmenu'] = 'menu-open';
        } elseif ($hotspot === 'log') {
            $active['log'] = $active['slog'] = 'active';
            $mpage = $label('_hotspot_log');
            $open['lmenu'] = 'menu-open';
        } elseif ($report === 'userlog') {
            $active['log'] = $active['sulog'] = 'active';
            $mpage = $label('_user_log');
            $open['lmenu'] = 'menu-open';
        } elseif ($ppp === 'secrets' || $ppp === 'addsecret' || $flag('enablesecr')
            || $flag('disablesecr') || $flag('removesecr') || $flag('secretbyname')) {
            $active['mppp'] = $active['ssecrets'] = 'active';
            $mpage = $label('_ppp_secrets');
            $open['pppmenu'] = 'menu-open';
        } elseif ($ppp === 'profiles' || $flag('removepprofile')
            || $ppp === 'add-profile' || $ppp === 'edit-profile') {
            $active['mppp'] = $active['spprofile'] = 'active';
            $mpage = $label('_ppp_profiles');
            $open['pppmenu'] = 'menu-open';
        } elseif ($ppp === 'active' || $flag('removepactive')) {
            $active['mppp'] = $active['spactive'] = 'active';
            $mpage = $label('_ppp_active');
            $open['pppmenu'] = 'menu-open';
        } elseif ($ppp === 'nonactive') {
            $active['mppp'] = $active['spnonactive'] = 'active';
            $mpage = $label('_ppp_nonactive');
            $open['pppmenu'] = 'menu-open';
        } elseif ($sys === 'scheduler' || $flag('enablesch') || $flag('disablesch') || $flag('removesch')) {
            $active['sysmenu'] = $active['ssch'] = 'active';
            $mpage = $label('_system_scheduler');
            $open['schmenu'] = 'menu-open';
        } elseif ($report === 'selling' || $report === 'resume-report') {
            $active['sselling'] = 'active';
            $mpage = $label('_report');
        } elseif ($userprofile === 'add') {
            $active['suserprof'] = $active['sadduserprof'] = 'active';
            $mpage = $label('_user_profile');
            $open['upmenu'] = 'menu-open';
        } elseif ($flag('userprofilebyname')) {
            $active['suserprof'] = 'active';
            $mpage = $label('_user_profile');
            $open['upmenu'] = 'menu-open';
        } elseif ($hotspot === 'users-by-profile') {
            $active['susersbp'] = 'active';
            $mpage = $label('_vouchers');
        } elseif ($flag('userbyname')) {
            $active['susers'] = 'active';
            $mpage = $label('_users');
        } elseif ($hotspot === 'about') {
            $active['sabout'] = 'active';
            $mpage = $label('_about');
        } elseif ($id === 'sessions' || $id === 'remove' || $router === 'new' || $this->isNewName($router)) {
            $active['ssesslist'] = 'active';
            $mpage = $label('_admin_settings');
        } elseif ($id === 'settings' && $this->isNewName($session)) {
            $active['snsettings'] = 'active';
            $mpage = $label('_add_router');
        } elseif ($id === 'settings' || $id === 'connect') {
            $active['ssettings'] = 'active';
            $mpage = $label('_session_settings');
        } elseif ($id === 'about') {
            $active['sabout'] = 'active';
            $mpage = $label('_about');
        } elseif ($id === 'uplogo') {
            $active['suplogo'] = 'active';
            $mpage = $label('_upload_logo');
        } elseif ($id === 'editor') {
            $active['seditor'] = 'active';
            $mpage = $label('_template_editor');
        }

        return ['mpage' => $mpage, 'active' => $active, 'open' => $open];
    }

    public function isNewName(string $value): bool
    {
        return $value === 'new' || preg_match('/^new-[0-9]+$/', $value) === 1;
    }
}
