<?php

declare(strict_types=1);

namespace Plaidly;

/**
 * Parsed x402 payment challenge.
 */
final class X402Challenge
{
    /**
     * @param array<string, mixed> $raw
     * @param list<array<string, mixed>> $accepts
     */
    public function __construct(
        public readonly ?string $scheme,
        public readonly ?string $network,
        public readonly ?string $chain,
        public readonly ?string $token,
        public readonly ?string $payTo,
        public readonly ?string $amount,
        public readonly ?string $asset,
        public readonly array $accepts,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $accepts = [];
        if (isset($payload['accepts']) && is_array($payload['accepts'])) {
            foreach ($payload['accepts'] as $candidate) {
                if (is_array($candidate)) {
                    $accepts[] = $candidate;
                }
            }
        }

        $first = $accepts[0] ?? [];
        $amount = self::stringValue($payload['amount'] ?? $first['amount'] ?? null);

        return new self(
            scheme: self::stringValue($payload['scheme'] ?? $first['scheme'] ?? null),
            network: self::stringValue($payload['network'] ?? $first['network'] ?? null),
            chain: self::stringValue($payload['chain'] ?? $first['chain'] ?? null),
            token: self::stringValue($payload['token'] ?? $payload['currency'] ?? $first['token'] ?? $first['currency'] ?? null),
            payTo: self::stringValue($payload['pay_to'] ?? $payload['payTo'] ?? $first['pay_to'] ?? $first['payTo'] ?? null),
            amount: $amount,
            asset: self::stringValue($payload['asset'] ?? $first['asset'] ?? null),
            accepts: $accepts,
            raw: $payload,
        );
    }

    private static function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_scalar($value)) {
            return (string) $value;
        }
        return null;
    }
}

