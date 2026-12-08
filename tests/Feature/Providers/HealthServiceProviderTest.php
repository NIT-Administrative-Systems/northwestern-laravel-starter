<?php

declare(strict_types=1);

namespace Tests\Feature\Providers;

use App\Domains\Core\Health\PassportKeysCheck;
use App\Providers\HealthServiceProvider;
use PHPUnit\Framework\Attributes\CoversNothing;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Checks\RedisCheck;
use Spatie\Health\Facades\Health;
use Tests\TestCase;

#[CoversNothing]
final class HealthServiceProviderTest extends TestCase
{
    // REDIS_CLIENT names the library that would connect, not a store that uses Redis.
    public function test_redis_is_checked_only_when_a_store_uses_it(): void
    {
        config([
            'database.redis.client' => 'predis',
            'cache.default' => 'array',
            'queue.default' => 'sync',
            'session.driver' => 'array',
        ]);

        $this->assertFalse($this->registered(RedisCheck::class)->shouldRun());

        config(['queue.default' => 'redis']);

        $this->assertTrue($this->registered(RedisCheck::class)->shouldRun());
    }

    public function test_passport_keys_are_checked_while_the_api_or_mcp_is_on(): void
    {
        config(['api.enabled' => false, 'mcp.enabled' => false]);

        $this->assertFalse($this->registered(PassportKeysCheck::class)->shouldRun());

        config(['mcp.enabled' => true]);

        $this->assertTrue($this->registered(PassportKeysCheck::class)->shouldRun());

        config(['api.enabled' => true, 'mcp.enabled' => false]);

        $this->assertTrue($this->registered(PassportKeysCheck::class)->shouldRun());
    }

    /**
     * @param  class-string<Check>  $class
     */
    private function registered(string $class): Check
    {
        Health::clearChecks();
        new HealthServiceProvider($this->app)->boot();

        return Health::registeredChecks()->sole(fn (Check $check): bool => $check instanceof $class);
    }
}
