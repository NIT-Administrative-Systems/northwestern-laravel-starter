<?php

declare(strict_types=1);

namespace App\Domains\Core\Health;

use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\ResourceServer;
use LogicException;
use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

/**
 * Checks that Passport can load both OAuth signing keys: PASSPORT_PRIVATE_KEY
 * and PASSPORT_PUBLIC_KEY, or, locally, the key files `db:rebuild` writes.
 *
 * Without them, no access token can be issued or checked. Building
 * Passport's own servers loads each key just as a request would.
 */
class PassportKeysCheck extends Check
{
    protected ?string $label = 'OAuth Signing Keys';

    public function run(): Result
    {
        $unusable = [];

        foreach (['private' => AuthorizationServer::class, 'public' => ResourceServer::class] as $key => $server) {
            try {
                resolve($server);
            } catch (LogicException) {
                $unusable[] = $key;
            }
        }

        if ($unusable === []) {
            return Result::make()->ok();
        }

        return Result::make()
            ->shortSummary('Missing or unreadable')
            ->failed('Passport can\'t load the OAuth ' . implode(' and ', $unusable) . ' key. Set PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY.');
    }
}
