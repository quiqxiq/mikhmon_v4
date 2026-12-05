<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Builds the data consumed by `resources/views/partials/menu.blade.php`.
 *
 * Phase 5 replacement for the state that `bootstrap/legacy/menu.php` used to compute
 * before printing the topbar/sidenav shell. The Lead calls:
 *
 *     echo view('partials.menu', (new MenuBuilder())->build(get_defined_vars()))->render();
 *
 * Every value is read with `$ctx['key'] ?? default`; request parameters fall
 * back to `$_GET` exactly like the legacy file did. The builder performs the
 * two legacy data reads (router session list + language/theme option files)
 * so the Blade view never touches SQL or the router.
 *
 * Optional context overrides (used by tests / CLI smoke runs):
 *  - `mtheme`      array of theme names (defaults to the five shipped themes)
 *  - `isocodelang` language-code => label map (defaults to lang/isocodelang.php)
 *  - `sessions`    list of router session names (defaults to mikhmon_sessions_all())
 */
final class MenuBuilder
{
    /** Theme order mirrors App\Services\Settings\PreferencesService::THEMES. */
    private const THEMES = ['dark', 'light', 'blue', 'green', 'pink'];

    /** Legacy language keys printed by the shell. */
    private const LABEL_KEYS = [
        '_theme', '_logout', '_connecting', '_loading_theme', '_loading', '_dashboard',
        '_session_settings', '_upload_logo', '_template_editor', '_admin_settings',
        '_add_router', '_about', '_users', '_user_list', '_add_user', '_generate',
        '_user_profile', '_user_profile_list', '_add_user_profile', '_hotspot_active',
        '_hosts', '_ip_bindings', '_hotspot_cookies', '_ppp_secrets', '_ppp_active',
        '_ppp_nonactive', '_ppp_profiles', '_quick_print', '_vouchers', '_log',
        '_hotspot_log', '_user_log', '_system', '_system_scheduler', '_system_reboot',
        '_system_off', '_dhcp_leases', '_traffic_monitor', '_report', '_settings',
    ];

    /**
     * @param array<string,mixed> $ctx page context (index.php `$mmPageContext`,
     *                                 admin.php `$mmAdminContext` or get_defined_vars())
     * @return array<string,mixed>
     */
    public function build(array $ctx): array
    {
        $this->includeVersion();

        $query = $this->query($ctx);
        $session = $query['session'];
        $url = $this->text($ctx, 'url');
        if ($url === '' && isset($_SERVER['REQUEST_URI']) && is_scalar($_SERVER['REQUEST_URI'])) {
            $url = (string)$_SERVER['REQUEST_URI'];
        }
        $isAdmin = $query['id'] !== '';
        $legacyLabels = $this->legacyLabels($ctx);
        $menuState = new MenuState();
        $state = $menuState->build($query, $url, $legacyLabels);

        $labels = [];
        foreach ($legacyLabels as $key => $value) {
            $labels[substr($key, 1)] = $value;
        }
        $labels['language'] = $this->text($ctx, 'language');

        $idleto = $this->text($ctx, 'idleto');

        return [
            'is_admin' => $isAdmin,
            'session' => $session,
            'identity' => $this->text($ctx, 'identity'),
            'hotspotname' => $this->text($ctx, 'hotspotname'),
            'url' => $url,
            'idleto' => $idleto,
            'idle_style' => $idleto === 'disable' ? 'display:none;' : 'display:block;',
            'mpage' => $state['mpage'],
            'active' => $state['active'],
            'open' => $state['open'],
            'themes' => $this->themes($ctx),
            'languages' => $this->languages($ctx),
            'sessions' => $this->sessions($menuState, $ctx, $session),
            'idbl' => strtolower(date('M')) . date('Y'),
            'brand_href' => $isAdmin ? 'javascript:void(0)' : './?session=' . $session,
            'logout_url' => $isAdmin ? './admin.php?id=logout' : './?hotspot=logout&session=' . $session,
            'sidenav_mode' => $this->sidenavMode($menuState, $query),
            'main_container_style' => ($query['hotspot'] === 'template-editor' || $query['id'] === 'editor')
                ? '' : 'display:none',
            'btn_menu_active' => 'font-weight: bold;background-color: #f9f9f9; color: #000000',
            't' => $labels,
            'info_html' => $this->infoHtml($ctx, $isAdmin),
        ];
    }

    /**
     * Normalised page variables (legacy `$var = isset($var) ? ... : $_GET[...]`).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,string>
     */
    private function query(array $ctx): array
    {
        $withGet = [
            'id' => 'id', 'hotspot' => 'hotspot', 'hotspotuser' => 'hotspot-user',
            'userprofile' => 'user-profile', 'minterface' => 'interface',
            'report' => 'report', 'ppp' => 'ppp', 'sys' => 'system', 'router' => 'router',
        ];
        $plain = [
            'userbyprofile', 'removehotspotuserbycomment', 'removehotspotuser',
            'removehotspotusers', 'disablehotspotuser', 'enablehotspotuser',
            'resethotspotuser', 'userprofilebyname', 'userbyname', 'removeuseractive',
            'removehost', 'removeipbinding', 'enableipbinding', 'disableipbinding',
            'removecookie', 'enablesecr', 'disablesecr', 'removesecr', 'secretbyname',
            'removepprofile', 'removepactive', 'enablesch', 'disablesch', 'removesch',
        ];
        $query = ['session' => $this->text($ctx, 'session')];
        foreach ($withGet as $key => $getKey) {
            $query[$key] = $this->text($ctx, $key, $getKey);
        }
        foreach ($plain as $key) {
            $query[$key] = $this->text($ctx, $key);
        }
        return $query;
    }

    /**
     * Admin sidenav variant: 'new' hides the per-session block (new router).
     *
     * @param array<string,string> $q
     */
    private function sidenavMode(MenuState $menuState, array $q): string
    {
        if ($q['id'] === 'settings'
            && ($menuState->isNewName($q['session']) || $menuState->isNewName($q['router']))) {
            return 'new';
        }
        if (in_array($q['id'], ['settings', 'editor', 'uplogo', 'connect'], true)) {
            return 'session';
        }
        return 'global';
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,string>
     */
    private function legacyLabels(array $ctx): array
    {
        $labels = [];
        foreach (self::LABEL_KEYS as $key) {
            $labels[$key] = $this->label($ctx, $key);
        }
        return $labels;
    }

    /**
     * @param array<string,mixed> $ctx
     * @return list<array{value:string,label:string}>
     */
    private function themes(array $ctx): array
    {
        $names = isset($ctx['mtheme']) && is_array($ctx['mtheme']) ? $ctx['mtheme'] : self::THEMES;
        $themes = [];
        foreach ($names as $name) {
            if (is_scalar($name) && (string)$name !== '') {
                $themes[] = ['value' => (string)$name, 'label' => ucfirst((string)$name)];
            }
        }
        return $themes;
    }

    /**
     * Language options are the `lang/*.php` files, labelled from isocodelang.
     *
     * @param array<string,mixed> $ctx
     * @return list<array{code:string,label:string}>
     */
    private function languages(array $ctx): array
    {
        $iso = $this->isocodelang($ctx);
        $languages = [];
        foreach ((array)glob(Config::baseDir() . '/resources/lang/*') as $file) {
            if (!is_file($file)) {
                continue;
            }
            $code = basename($file, '.php');
            if ($code === 'isocodelang') {
                continue;
            }
            $languages[] = [
                'code' => $code,
                'label' => isset($iso[$code]) && is_scalar($iso[$code]) ? (string)$iso[$code] : $code,
            ];
        }
        return $languages;
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function isocodelang(array $ctx): array
    {
        if (isset($ctx['isocodelang']) && is_array($ctx['isocodelang'])) {
            return $ctx['isocodelang'];
        }
        $file = Config::baseDir() . '/resources/lang/isocodelang.php';
        if (!is_file($file)) {
            return [];
        }
        $loader = static function (string $__file): array {
            $isocodelang = [];
            include $__file;
            return is_array($isocodelang) ? $isocodelang : [];
        };
        return $loader($file);
    }

    /**
     * Router session dropdown rows (same filtering as bootstrap/legacy/menu.php).
     *
     * @param array<string,mixed> $ctx
     * @return list<array{name:string,current:bool}>
     */
    private function sessions(MenuState $menuState, array $ctx, string $current): array
    {
        $fromHelper = false;
        $names = [];
        if (isset($ctx['sessions']) && is_array($ctx['sessions'])) {
            foreach ($ctx['sessions'] as $name) {
                if (is_scalar($name)) {
                    $names[] = (string)$name;
                }
            }
        } elseif (function_exists('mikhmon_sessions_all') && function_exists('mikhmon_session_get')) {
            $fromHelper = true;
            $names = (array)mikhmon_sessions_all();
        }
        $sessions = [];
        foreach ($names as $name) {
            $name = (string)$name;
            if ($name === '' || $name === 'mikhmon') {
                continue;
            }
            if ($fromHelper && $menuState->isNewName($name)) {
                $row = mikhmon_session_get($name);
                $ip = is_array($row) ? trim((string)($row['ip_host'] ?? '')) : '';
                if ($ip === '') {
                    continue;
                }
            }
            $sessions[] = ['name' => $name, 'current' => $name === $current];
        }
        return $sessions;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key, string $getKey = ''): string
    {
        if (isset($ctx[$key]) && is_scalar($ctx[$key])) {
            return (string)$ctx[$key];
        }
        if ($getKey !== '') {
            $query = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
            if (isset($query[$getKey]) && is_scalar($query[$getKey])) {
                return (string)$query[$getKey];
            }
        }
        return '';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function label(array $ctx, string $key): string
    {
        if (isset($ctx[$key]) && is_scalar($ctx[$key])) {
            return (string)$ctx[$key];
        }
        $value = Translator::get($key, '');
        return is_string($value) ? $value : '';
    }

    /**
     * Legacy `include('./bootstrap/legacy/version.php')` side effect ($_SESSION['v'] etc.).
     * Skipped outside an authenticated browser request so CLI renders stay clean.
     */
    private function includeVersion(): void
    {
        $file = Config::baseDir() . '/bootstrap/legacy/version.php';
        if (!is_file($file) || session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['mikhmon'])) {
            return;
        }
        include $file;
    }

    /**
     * Legacy `include('./info.php')` (admin) / `include('./bootstrap/legacy/info.php')`
     * (normal pages): a real PHP include, executed here with the page context
     * extracted so a custom info.php can still read `$session`, `$hotspotname`, ...
     *
     * @param array<string,mixed> $ctx
     */
    private function infoHtml(array $ctx, bool $isAdmin): string
    {
        $file = Config::baseDir() . ($isAdmin ? '/info.php' : '/bootstrap/legacy/info.php');
        if (!is_file($file)) {
            return '';
        }
        $render = static function (string $__file, array $__ctx): string {
            extract($__ctx, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
            } catch (\Throwable $__e) {
                // A broken user info.php must not take the shell down.
            }
            return (string)ob_get_clean();
        };
        return $render($file, $ctx);
    }
}
