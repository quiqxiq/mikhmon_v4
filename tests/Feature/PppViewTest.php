<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PppActiveController;
use App\Http\Controllers\PppProfileController;
use App\Http\Controllers\PppSecretController;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/routeros_api.class.php';

/**
 * PPP pages converted in Phase 5 batch 5: secret list/add/edit, profile
 * list/add/edit, active/non-active and the process/ POST endpoints.
 */
final class PppViewTest extends TestCase
{
    protected function tearDown(): void
    {
        $_SESSION = [];
        unset($_GET['filter'], $_GET['status'], $_GET['per_page']);
        parent::tearDown();
    }

    public function testSecretsViewRendersLegacyHooksAndEscapes(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/ppp/secret/print' => $this->secrets(),
            '/ppp/active/print' => [['.id' => '*20', 'name' => 'user1']],
        ]);

        $html = (new PppSecretController())->index($this->ctx($api, ['prof' => 'all', 'comm' => '']));

        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('ppp=addsecret', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('remove-pppsecret=%2A1', $html);
        $this->assertStringContainsString('enable-pppsecret=%2A2', $html);
        $this->assertStringContainsString('x&lt;script&gt;', $html);
        $this->assertStringNotContainsString('x<script>', $html);
    }

    public function testSecretsOfflineFilterKeepsOnlyInactiveSecrets(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/ppp/secret/print' => $this->secrets(),
            '/ppp/active/print' => [['.id' => '*20', 'name' => 'user1']],
        ]);

        $html = (new PppSecretController())->index($this->ctx($api, [
            'prof' => 'all',
            '_GET' => ['filter' => 'offline'],
        ]));

        $this->assertStringContainsString('Menampilkan hanya user PPP yang sedang offline', $html);
        $this->assertStringContainsString('x&lt;script&gt;', $html);
    }

    public function testSecretEditViewRendersSchedulerIntervalAndFormFields(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/ppp/secret/print' => $this->secrets(),
            '/system/scheduler/print' => [['.id' => '*30', 'name' => 'user1', 'interval' => '1h']],
        ]);

        $html = (new PppSecretController())->show($this->ctx($api, ['secretbyname' => '*1']));

        $this->assertStringContainsString('value="user1"', $html);
        $this->assertStringContainsString('name="password"', $html);
        $this->assertStringContainsString('name="service"', $html);
        $this->assertStringContainsString('name="profile"', $html);
        $this->assertStringContainsString('name="schid"', $html);
        $this->assertStringContainsString('name="interval"', $html);
        $this->assertStringContainsString('value="1h"', $html);
        $this->assertStringNotContainsString('Secrets not found', $html);
    }

    public function testSecretEditViewShowsNotFoundInsteadOfFatal(): void
    {
        $api = new PppFakeRouter(['/ppp/profile/print' => $this->profiles(), '/ppp/secret/print' => []]);

        $html = (new PppSecretController())->show($this->ctx($api, ['secretbyname' => '*999']));

        $this->assertStringContainsString('Secrets not found', $html);
        $this->assertStringNotContainsString('name="schid"', $html);
    }

    public function testAddSecretPostCreatesSecretAndScheduler(): void
    {
        $api = new PppFakeRouter(['/ppp/profile/print' => $this->profiles()]);

        $html = (new PppSecretController())->add($this->ctx($api, [
            'is_post' => true,
            'post' => [
                'name' => 'new user',
                'password' => 'pw',
                'service' => 'pppoe',
                'callerid' => 'cc',
                'profile' => '1day',
                'interval' => '1h',
            ],
        ]));

        $this->assertStringContainsString('window.location=', $html);
        $this->assertStringContainsString('ppp=secrets', $html);
        $secret = $api->call('/ppp/secret/add');
        $this->assertIsArray($secret);
        $this->assertSame('new-user', $secret['name']);
        $this->assertSame('1day', $secret['profile']);
        $scheduler = $api->call('/system/scheduler/add');
        $this->assertIsArray($scheduler);
        $this->assertSame('1h', $scheduler['interval']);
        $this->assertStringContainsString('ppp secret set disabled=yes', (string)$scheduler['on-event']);
    }

    public function testSecretUpdatePostSetsSchedulerInterval(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/ppp/secret/print' => $this->secrets(),
            '/system/scheduler/print' => [['.id' => '*30', 'name' => 'user1', 'interval' => '1h']],
        ]);

        $html = (new PppSecretController())->show($this->ctx($api, [
            'secretbyname' => '*1',
            'is_post' => true,
            'post' => [
                'name' => 'user1',
                'password' => 'p1',
                'service' => 'pppoe',
                'callerid' => 'aa',
                'profile' => '1day',
                'interval' => '2h',
            ],
        ]));

        $this->assertStringContainsString('window.location=', $html);
        $secret = $api->call('/ppp/secret/set');
        $this->assertIsArray($secret);
        $this->assertSame('*1', $secret['.id']);
        $scheduler = $api->call('/system/scheduler/set');
        $this->assertIsArray($scheduler);
        $this->assertSame('*30', $scheduler['.id']);
        $this->assertSame('2h', $scheduler['interval']);
    }

    public function testProcessPsecretMutateRedirectsToReturnPage(): void
    {
        $_SESSION['ppp_profile'] = '1day';
        $_SESSION['ppp_return'] = '';
        $api = new PppFakeRouter([]);

        $html = (new PppSecretController())->mutate($this->ctx($api, ['removesecr' => '*2']));

        $this->assertStringContainsString('ppp=secrets&profile=1day', $html);
        $this->assertSame('/ppp/secret/remove', $api->calls[0][0]);

        $_SESSION['ppp_return'] = 'nonactive';
        $html = (new PppSecretController())->mutate($this->ctx($api, ['removesecr' => '*2']));
        $this->assertStringContainsString('ppp=nonactive', $html);
    }

    public function testSecretsViewRendersDirectlyWithSampleData(): void
    {
        $html = view('pages.ppp.secrets', [
            'session' => 'demo',
            'filter' => '',
            'prof' => 'all',
            'comm' => '',
            'page' => 1,
            'per_page' => 25,
            'total' => 1,
            'rows' => [
                [
                    'id' => '*1',
                    'name' => 'user1',
                    'password' => 'p1',
                    'service' => 'pppoe',
                    'caller_id' => 'aa',
                    'profile' => '1day',
                    'local_address' => '10.0.0.1',
                    'remote_address' => '10.0.0.2',
                    'last_logged_out' => 'dec/01/2026',
                    'disabled' => false,
                    'remove_url' => './?remove-pppsecret=%2A1&rempname=user1&session=demo',
                    'remove_js' => 'loadpage("./?remove-pppsecret=%2A1")',
                    'toggle_url' => './?disable-pppsecret=%2A1&session=demo',
                    'toggle_js' => 'loadpage("./?disable-pppsecret=%2A1")',
                    'toggle_icon' => 'fa-unlock',
                    'toggle_class' => 'pointer',
                    'toggle_title' => 'Disable User user1',
                    'edit_url' => './?secret=%2A1&session=demo',
                    'profile_url' => './?ppp=profiles&profile=1day&session=demo',
                ],
            ],
            'profile_options' => [
                ['name' => '1day', 'url' => './?ppp=secrets&profile=1day&session=demo', 'selected' => false],
            ],
            'show_all_selected' => true,
            'profile_blank_selected' => false,
            'show_all_url' => './?ppp=secrets&profile=all&session=demo',
            'add_url' => './?ppp=addsecret&session=demo',
            'users_error' => '',
            'offline_filter' => false,
            'pager_html' => '<div class="mm-pagination-wrap">pager</div>',
        ])->render();

        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('mm-pagination-wrap', $html);
    }

    public function testProfilesViewRendersRowsAndEditLink(): void
    {
        $api = new PppFakeRouter(['/ppp/profile/print' => $this->profiles()]);

        $html = (new PppProfileController())->index($this->ctx($api));

        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('1day', $html);
        $this->assertStringContainsString('remove-pprofile=%2A10', $html);
        $this->assertStringContainsString('ppp=edit-profile&amp;profile=%2A10', $html);
    }

    public function testAddProfileViewKeepsIsolirHooksAndRateFieldName(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/interface/bridge/print' => [['name' => 'br1']],
            '/ip/pool/print' => [['name' => 'pool1']],
        ]);

        $html = (new PppProfileController())->add($this->ctx($api));

        $this->assertStringContainsString('id="enable_isolir"', $html);
        $this->assertStringContainsString('id="isolir_profile_row"', $html);
        $this->assertStringContainsString('id="isolir_interval_row"', $html);
        $this->assertStringContainsString('name="retelimit"', $html);
        $this->assertStringContainsString('name="profile_script"', $html);
        $this->assertStringContainsString('js/ppp-profile.js', $html);
        $this->assertStringContainsString('name="remoteaddress"', $html);
    }

    public function testAddProfilePostBuildsIsolirCommentAndGeneratedScript(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/interface/bridge/print' => [['name' => 'br1']],
            '/ip/pool/print' => [['name' => 'pool1']],
        ]);

        $html = (new PppProfileController())->add($this->ctx($api, [
            'is_post' => true,
            'post' => $this->profilePost(),
        ]));

        $this->assertStringContainsString('window.location=', $html);
        $this->assertStringContainsString('ppp=profiles', $html);
        $params = $api->call('/ppp/profile/add');
        $this->assertIsArray($params);
        $this->assertSame('iso-profile', $params['name']);
        $this->assertSame('ISOLIR:isolir:1h', $params['comment']);
        $this->assertSame('1M/1M', $params['rate-limit']);
        $this->assertSame('br1', $params['bridge']);
        $this->assertStringContainsString('profile=\\"isolir\\"', (string)$params['on-up']);
    }

    public function testEditProfileViewRendersExistingValuesAndIsolirComment(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/interface/bridge/print' => [['name' => 'br1']],
        ]);

        $html = (new PppProfileController())->show($this->ctx($api, ['prof' => '*10']));

        $this->assertStringContainsString('value="1day"', $html);
        $this->assertStringContainsString('name="ratelimit"', $html);
        $this->assertStringContainsString('checked', $html);
        $this->assertStringContainsString('script here', $html);
        $this->assertStringContainsString('name="profile_script"', $html);
    }

    public function testEditProfilePostClearsIsolirWhenDisabled(): void
    {
        $api = new PppFakeRouter([
            '/ppp/profile/print' => $this->profiles(),
            '/interface/bridge/print' => [['name' => 'br1']],
        ]);
        $post = $this->profilePost();
        unset($post['enable_isolir']);
        $post['ratelimit'] = $post['retelimit'];
        unset($post['retelimit']);

        $html = (new PppProfileController())->show($this->ctx($api, ['prof' => '*10', 'is_post' => true, 'post' => $post]));

        $this->assertStringContainsString('window.location=', $html);
        $params = $api->call('/ppp/profile/set');
        $this->assertIsArray($params);
        $this->assertSame('*10', $params['.id']);
        $this->assertSame('', $params['comment']);
        $this->assertSame('', $params['on-up']);
    }

    public function testProcessRemovePprofileRedirects(): void
    {
        $api = new PppFakeRouter([]);

        $html = (new PppProfileController())->remove($this->ctx($api, ['removepprofile' => '*11']));

        $this->assertStringContainsString('ppp=profiles', $html);
        $this->assertSame('/ppp/profile/remove', $api->calls[0][0]);
    }

    public function testActiveViewRendersRowsAndRemoveHook(): void
    {
        $api = new PppFakeRouter(['/ppp/active/print' => $this->active()]);

        $html = (new PppActiveController())->index($this->ctx($api));

        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('reloadHotspotActive', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('remove-pactive=%2A20', $html);
    }

    public function testNonActiveViewKeepsStandaloneMarkerAndEscapes(): void
    {
        $api = new PppFakeRouter([
            '/ppp/secret/print' => $this->secrets(),
            '/ppp/active/print' => $this->active(),
            '/ppp/profile/print' => $this->profiles(),
        ]);

        $html = (new PppActiveController())->nonActive($this->ctx($api));

        $this->assertStringContainsString('data-ppp-nonactive-ok="1"', $html);
        $this->assertStringContainsString('data-ppp-nav="1"', $html);
        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('Non-Aktif: <b>1</b>', $html);
        $this->assertStringContainsString('x&lt;script&gt;', $html);
        $this->assertStringNotContainsString('x<script>', $html);
    }

    public function testNonActiveViewRendersDirectlyAndMarksOfflineRouter(): void
    {
        $html = view('pages.ppp.nonactive', $this->nonActiveData(false))->render();

        $this->assertStringContainsString('data-ppp-nonactive-ok="0"', $html);
        $this->assertStringContainsString('Gagal memuat PPP Non-Aktif', $html);
        $this->assertStringContainsString('data-ppp-nav="1"', $html);
    }

    public function testNonActiveStatusFilterShowsFilteredCounter(): void
    {
        $api = new PppFakeRouter([
            '/ppp/secret/print' => $this->secrets(),
            '/ppp/active/print' => $this->active(),
            '/ppp/profile/print' => $this->profiles(),
        ]);

        $html = (new PppActiveController())->nonActive($this->ctx($api, [
            '_GET' => ['profile' => '2day'],
        ]));

        $this->assertStringContainsString('Terfilter: <b>0</b>', $html);
    }

    /**
     * @param array<string,mixed> $extra
     * @return array<string,mixed>
     */
    private function ctx(PppFakeRouter $api, array $extra = []): array
    {
        return array_merge([
            'session' => 'demo',
            '_GET' => [],
            'is_post' => false,
            'post' => [],
            'API' => $api,
        ], $extra);
    }

    /**
     * @return array<int,array<string,string>>
     */
    private function profiles(): array
    {
        return [
            [
                '.id' => '*10',
                'name' => '1day',
                'local-address' => '10.0.0.1',
                'remote-address' => 'pool1',
                'bridge' => 'br1',
                'rate-limit' => '1M/1M',
                'only-one' => 'yes',
                'incoming-filter' => 'input',
                'outgoing-filter' => 'output',
                'address-list' => '',
                'dns-server' => '',
                'wins-server' => '',
                'change-tcp-mss' => 'default',
                'use-upnp' => 'default',
                'comment' => 'ISOLIR:isolir:1h',
                'on-up' => 'script here',
            ],
            ['.id' => '*11', 'name' => '2day', 'rate-limit' => '2M/2M'],
        ];
    }

    /**
     * @return array<int,array<string,string>>
     */
    private function secrets(): array
    {
        return [
            [
                '.id' => '*1',
                'name' => 'user1',
                'password' => 'p1',
                'service' => 'pppoe',
                'caller-id' => 'aa',
                'profile' => '1day',
                'local-address' => '10.0.0.1',
                'remote-address' => '10.0.0.2',
                'last-logged-out' => 'dec/01/2026',
                'disabled' => 'false',
            ],
            [
                '.id' => '*2',
                'name' => 'x<script>',
                'password' => 'p2',
                'service' => 'any',
                'caller-id' => '',
                'profile' => '1day',
                'local-address' => '',
                'remote-address' => '',
                'last-logged-out' => '',
                'disabled' => 'true',
            ],
        ];
    }

    /**
     * @return array<int,array<string,string>>
     */
    private function active(): array
    {
        return [
            [
                '.id' => '*20',
                'name' => 'user1',
                'service' => 'pppoe',
                'caller-id' => 'aa',
                'encoding' => '',
                'address' => '10.0.0.2',
                'uptime' => '1h',
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function profilePost(): array
    {
        return [
            'name' => 'iso profile',
            'localaddress' => '10.0.0.1',
            'remoteaddress' => 'pool1',
            'bridge' => 'br1',
            'retelimit' => '1M/1M',
            'onlyone' => 'yes',
            'incomingfilter' => 'input',
            'outgoingfilter' => 'output',
            'addresslist' => '',
            'dnsserver' => '',
            'winsserver' => '',
            'changetcp' => 'default',
            'useupnp' => 'default',
            'enable_isolir' => 'on',
            'isolir_profile' => 'isolir',
            'isolir_interval' => '1h',
            'profile_script' => '',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function nonActiveData(bool $ok): array
    {
        return [
            'session' => 'demo',
            'ppp_ok' => $ok,
            'prof' => 'all',
            'status_filter' => 'all',
            'diff' => ['active_count' => 0, 'secret_count' => 0, 'nonactive_count' => 0, 'nonactive_rows' => []],
            'total_filtered' => 0,
            'rows' => [],
            'page' => 1,
            'per_page' => 50,
            'profile_options' => [
                ['value' => './?ppp=nonactive&profile=all&session=demo', 'label' => 'Semua Profil', 'selected' => true],
            ],
            'status_options' => [
                ['value' => './?ppp=nonactive&session=demo', 'label' => 'Semua Status', 'selected' => true],
            ],
            'base_url' => './?ppp=nonactive&session=demo',
            'pager_html' => '',
            'active_url' => './?ppp=active&session=demo',
            'secrets_url' => './?ppp=secrets&profile=all&session=demo',
        ];
    }
}

/**
 * Minimal RouterosAPI replacement: returns canned rows and records mutations.
 */
final class PppFakeRouter extends \RouterosAPI
{
    public $connected = true;

    /** @var array<int,array{0:string,1:array<string,mixed>}> */
    public array $calls = [];

    /** @var array<string,mixed> */
    private array $responses;

    /**
     * @param array<string,mixed> $responses
     */
    public function __construct(array $responses)
    {
        $this->responses = $responses;
    }

    /**
     * @param string $com
     * @param array<string,mixed> $arr
     * @return mixed
     */
    public function comm($com, $arr = [])
    {
        $this->calls[] = [$com, $arr];

        return $this->responses[$com] ?? [];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function call(string $command): ?array
    {
        foreach ($this->calls as $call) {
            if ($call[0] === $command) {
                return $call[1];
            }
        }

        return null;
    }
}
