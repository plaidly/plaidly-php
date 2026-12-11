<?php

declare(strict_types=1);

namespace Plaidly;

/**
 * Helpers for Plaidly/x402 paid HTTP-resource flows.
 */
final class X402
{
    public const PAYMENT_REQUIRED_HEADER = 'payment-required';
    public const X_PAYMENT_REQUIRED_HEADER = 'x-payment-required';
    public const PAYMENT_SIGNATURE_HEADER = 'payment-signature';
    public const PLAIDLY_PAYMENT_HEADER = 'x-plaidly-payment';

    /**
     * Parse an x402 challenge from response headers or a decoded response body.
     *
     * @param array<string, string|list<string>> $headers
     * @param array<string, mixed>|null          $body
     */
    public static function parseChallenge(array $headers = [], ?array $body = null): X402Challenge
    {
        $payload = self::headerPayload($headers);
        if ($payload !== null) {
            return X402Challenge::fromArray(self::decodePayload($payload));
        }

        if ($body !== null) {
            if (isset($body['payment_required']) && is_array($body['payment_required'])) {
                return X402Challenge::fromArray($body['payment_required']);
            }
            if (isset($body['x402']) && is_array($body['x402'])) {
                return X402Challenge::fromArray($body['x402']);
            }
            if (isset($body['accepts']) || isset($body['network']) || isset($body['chain'])) {
                return X402Challenge::fromArray($body);
            }
        }

        throw new \InvalidArgumentException('missing x402 payment challenge');
    }

    /**
     * Resolve a payment proof from a provider callback, then an optional facilitator callback.
     *
     * @param callable(X402Challenge): string|null $proofProvider
     * @param callable(X402Challenge): string|null $facilitator
     */
    public static function resolveProof(
        X402Challenge $challenge,
        ?callable $proofProvider = null,
        ?callable $facilitator = null,
    ): string {
        if ($proofProvider !== null) {
            $proof = $proofProvider($challenge);
            if (is_string($proof) && $proof !== '') {
                return $proof;
            }
        }

        if ($facilitator !== null) {
            $proof = $facilitator($challenge);
            if (is_string($proof) && $proof !== '') {
                return $proof;
            }
        }

        throw new \RuntimeException('no x402 payment proof provider is available');
    }

    /**
     * Build headers for retrying the original paid request with a payment proof.
     *
     * @return array<string, string>
     */
    public static function proofHeaders(string $proof): array
    {
        if ($proof === '') {
            throw new \InvalidArgumentException('x402 payment proof must not be empty');
        }

        return [
            self::PAYMENT_SIGNATURE_HEADER => $proof,
            self::PLAIDLY_PAYMENT_HEADER => $proof,
        ];
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    private static function headerPayload(array $headers): ?string
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower($name)] = is_array($value) ? end($value) : $value;
        }

        foreach ([self::PAYMENT_REQUIRED_HEADER, self::X_PAYMENT_REQUIRED_HEADER] as $name) {
            $value = $normalized[$name] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodePayload(string $payload): array
    {
        $decoded = self::decodeJson($payload);
        if ($decoded !== null) {
            return $decoded;
        }

        $base64 = base64_decode($payload, true);
        if ($base64 !== false) {
            $decoded = self::decodeJson($base64);
            if ($decoded !== null) {
                return $decoded;
            }
        }

        throw new \InvalidArgumentException('invalid x402 challenge payload');
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decodeJson(string $payload): ?array
    {
        try {
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }
}

