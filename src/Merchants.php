<?php

declare(strict_types=1);

namespace Plaidly;

use Plaidly\Exception\PlaidlyException;

/**
 * Operations on merchant accounts.
 */
final class Merchants
{
    public function __construct(private readonly HttpClientInterface $http)
    {
    }

    /**
     * Register a new merchant and receive an API key.
     *
     * The response includes `api_key` and `webhook_secret`, which are only
     * returned at creation time. Store them securely.
     *
     * @return array<string, mixed>
     * @throws PlaidlyException
     */
    public function register(
        string $name,
        ?string $webhookUrl = null,
        bool $sandbox = false,
        ?string $idempotencyKey = null,
    ): array {
        $body = ['name' => $name];
        if ($webhookUrl !== null) {
            $body['webhook_url'] = $webhookUrl;
        }
        if ($sandbox) {
            $body['sandbox'] = true;
        }
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $body['idempotency_key'] = $idempotencyKey;
        }

        return $this->http->post('/v1/merchants', $body);
    }

    /**
     * Register a sandbox merchant without requiring a human browser auth flow.
     *
     * @return array<string, mixed>
     * @throws PlaidlyException
     */
    public function registerSandbox(string $name, ?string $webhookUrl = null, ?string $idempotencyKey = null): array
    {
        return $this->register($name, $webhookUrl, true, $idempotencyKey);
    }

    /**
     * Get the authenticated merchant's info.
     *
     * @return array<string, mixed>
     * @throws PlaidlyException
     */
    public function me(): array
    {
        return $this->http->get('/v1/me');
    }
}
