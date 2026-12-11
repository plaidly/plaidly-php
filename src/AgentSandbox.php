<?php

declare(strict_types=1);

namespace Plaidly;

use Plaidly\Exception\PlaidlyException;

/**
 * Agent-first sandbox helpers for the zero-human onboarding loop.
 */
final class AgentSandbox
{
    /** @var list<string> */
    private const TERMINAL_STATUSES = ['confirmed', 'completed', 'expired', 'failed'];

    /** @var list<string> */
    private const SUCCESS_STATUSES = ['confirmed', 'completed'];

    public function __construct(
        private readonly Merchants $merchants,
        private readonly PaymentSessions $paymentSessions,
    ) {
    }

    /**
     * Register a sandbox merchant and return the one-time credentials response.
     *
     * @return array<string, mixed>
     * @throws PlaidlyException
     */
    public function registerMerchant(string $name, ?string $webhookUrl = null, ?string $idempotencyKey = null): array
    {
        return $this->merchants->registerSandbox($name, $webhookUrl, $idempotencyKey);
    }

    /**
     * Create a demo session, optionally simulate payment, poll until terminal,
     * and optionally fetch the receipt after success.
     *
     * @return array{demo_session: array<string, mixed>, terminal_session: array<string, mixed>, receipt?: array<string, mixed>}
     * @throws PlaidlyException
     */
    public function createDemoAndSettle(
        ?string $chain = 'solana',
        ?string $token = 'USDC',
        ?string $network = 'testnet',
        ?float $amount = 0.0015,
        bool $simulate = true,
        bool $includeReceipt = true,
        int $maxAttempts = 30,
        int $intervalMicroseconds = 1_000_000,
    ): array {
        $demo = $this->paymentSessions->createDemo($chain, $token, $network, $amount);
        $sessionId = self::sessionId($demo);

        if ($simulate) {
            $this->paymentSessions->simulate($sessionId);
        }

        $terminal = $this->waitForTerminal($sessionId, $maxAttempts, $intervalMicroseconds);
        $result = [
            'demo_session' => $demo,
            'terminal_session' => $terminal,
        ];

        if ($includeReceipt && self::isSuccessStatus((string) ($terminal['status'] ?? ''))) {
            $result['receipt'] = $this->paymentSessions->receipt($sessionId);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     * @throws PlaidlyException
     */
    public function waitForTerminal(string $sessionId, int $maxAttempts = 30, int $intervalMicroseconds = 1_000_000): array
    {
        if ($maxAttempts <= 0) {
            throw new \InvalidArgumentException('maxAttempts must be greater than zero');
        }

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $session = $this->paymentSessions->get($sessionId);
            if (self::isTerminalStatus((string) ($session['status'] ?? ''))) {
                return $session;
            }
            if ($attempt + 1 < $maxAttempts && $intervalMicroseconds > 0) {
                usleep($intervalMicroseconds);
            }
        }

        throw new \RuntimeException(sprintf('payment session %s did not reach terminal status', $sessionId));
    }

    public static function isTerminalStatus(string $status): bool
    {
        return in_array($status, self::TERMINAL_STATUSES, true);
    }

    public static function isSuccessStatus(string $status): bool
    {
        return in_array($status, self::SUCCESS_STATUSES, true);
    }

    /**
     * @param array<string, mixed> $session
     */
    private static function sessionId(array $session): string
    {
        $sessionId = $session['session_id'] ?? null;
        if (!is_string($sessionId) || $sessionId === '') {
            throw new \RuntimeException('Plaidly session response did not include session_id');
        }
        return $sessionId;
    }
}
