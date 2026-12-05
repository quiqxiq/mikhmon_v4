# Migrating a legacy page to a controller (Phase 5 pattern)

This is the contract used while `hotspot/`, `ppp/`, `settings/`, `system/`,
`traffic/`, `dhcp/`, `voucher/`, `process/` and `bootstrap/legacy/` pages are converted.
See `app/Http/Controllers/SellingController.php` and
`app/Http/Controllers/HotspotController.php` for finished examples.

## Context array

`index.php` builds `$mmPageContext` (all variables in scope at the route
dispatch point) and passes it to every converted page controller:

```php
echo (new HotspotUsersController())->index($mmPageContext);
```

`admin.php` builds `$mmAdminContext` for admin pages (sessions/settings/etc.).

Common keys (use `$ctx['key'] ?? default`):

| Key | Meaning |
|---|---|
| `API` | `RouterosAPI` instance (may be offline; check `$api->connected`) |
| `session` | router session name |
| `identity`, `hotspotname`, `theme`, `themecolor` | shell values |
| `url`, `hotspot`, `report`, `ppp`, `sys`, `minterface` | query parameters (strings) |
| `prof`, `comm`, `hotspotuser`, `userprofile`, `srv`, `serveractive` | hotspot filters |
| `currency`, `areload`, `livereport`, `iface`, `cekindo` | settings from the session |
| `router_offline` | true when the router connection failed |
| `is_post`, `post` | POST helpers |

## Controller rules

- Namespace `App\Http\Controllers`, extend `Controller`, method returns a string.
- Keep controllers <= 300 lines; move data gathering to `app/Services/<Area>/`.
- Do not call SQL or RouterOS from Blade views.
- Delete nothing and edit no route files: the Lead wires routes and deletes the
  legacy files after the controller is ready.

```php
final class HotspotUsersController extends Controller
{
    public function index(array $ctx): string
    {
        $api = $ctx['API'] instanceof \RouterosAPI ? $ctx['API'] : null;
        // ... gather data ...
        return $this->render('pages.hotspot.users', [ /* data */ ]);
    }
}
```

## View rules

- `resources/views/pages/<area>/<page>.blade.php` + partials under
  `resources/views/pages/<area>/partials/`.
- Escape with `{{ }}`; `{!! !!}` only for app-generated helper HTML
  (`mikhmon_page_header`, `mikhmon_pager`, `mikhmon_csrf_field`, ...).
- Preserve every element `id`, class and form field name from the legacy page:
  the shell's JavaScript relies on them.
- Language strings: `{{ t('_users') }}` (Translator bridge).
- Blade files <= 250 lines; split partials.
- Inline page JavaScript > 40 lines: extract to `js/<page>.js`, pass values
  with a small `window.mm<Page>Config = { ... }` script (see
  `js/selling-live.js` / `js/dashboard-traffic.js`).

## Verification

- `php -l` every new PHP file.
- Render check (no shell/router needed):

```bash
php -r 'require "bootstrap/app.php"; echo view("pages.hotspot.users", [...])->render();'
```

Do not run `composer qa` (the Lead runs the full gate after integration).
