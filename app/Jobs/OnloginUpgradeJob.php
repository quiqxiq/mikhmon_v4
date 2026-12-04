<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Database\Database;
use App\Queue\JobInterface;
use App\Services\Router\OnloginUpgrader;
use App\Services\Router\RouterClientFactory;
use App\Support\Config;
use App\Support\Log;

/**
 * Upgrade (or rollback) legacy hotspot on-login profiles for one router
 * session in the background.
 */
final class OnloginUpgradeJob implements JobInterface
{
    private string $session;

    private bool $apply;

    public function __construct(string $session, bool $apply = false)
    {
        $this->session = $session;
        $this->apply = $apply;
    }

    public function handle(): void
    {
        if ($this->session === '') {
            throw new \InvalidArgumentException('OnloginUpgradeJob requires a session');
        }
        $db = new Database(Config::dbPath());
        $upgrader = new OnloginUpgrader(new RouterClientFactory($db));
        $result = $upgrader->upgrade($this->session, $this->apply);
        Log::info('on-login profile upgrade job completed', [
            'session' => $this->session,
            'apply' => $this->apply,
            'profiles' => $result['profiles'] ?? null,
        ]);
    }

    public function queue(): string
    {
        return 'default';
    }

    public function tries(): int
    {
        return 1;
    }

    public function timeout(): int
    {
        return 900;
    }

    public function backoff(): int
    {
        return 120;
    }

    public function payload(): array
    {
        return ['session' => $this->session, 'apply' => $this->apply];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            (string)($payload['session'] ?? ''),
            !empty($payload['apply']),
        );
    }
}
