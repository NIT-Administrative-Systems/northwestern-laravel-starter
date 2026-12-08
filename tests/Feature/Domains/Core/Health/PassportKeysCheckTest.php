<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Core\Health;

use App\Domains\Core\Health\PassportKeysCheck;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\ResourceServer;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Health\Enums\Status;
use Tests\TestCase;

#[CoversClass(PassportKeysCheck::class)]
final class PassportKeysCheckTest extends TestCase
{
    public function test_it_passes_when_both_keys_load(): void
    {
        $result = new PassportKeysCheck()->run();

        $this->assertEquals(Status::ok(), $result->status);
    }

    public function test_it_fails_when_the_public_key_is_unusable(): void
    {
        $this->useKeys(public: 'not-a-key');

        $result = new PassportKeysCheck()->run();

        $this->assertEquals(Status::failed(), $result->status);
        $this->assertSame('Missing or unreadable', $result->getShortSummary());
        $this->assertSame("Passport can't load the OAuth public key. Set PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY.", $result->getNotificationMessage());
    }

    public function test_it_names_both_keys_when_neither_loads(): void
    {
        $this->useKeys(private: 'not-a-key', public: 'not-a-key');

        $result = new PassportKeysCheck()->run();

        $this->assertEquals(Status::failed(), $result->status);
        $this->assertStringContainsString('the OAuth private and public key.', $result->getNotificationMessage());
    }

    private function useKeys(?string $private = null, ?string $public = null): void
    {
        config(array_filter(['passport.private_key' => $private, 'passport.public_key' => $public]));

        $this->app->forgetInstance(AuthorizationServer::class);
        $this->app->forgetInstance(ResourceServer::class);
    }
}
