<?php

declare(strict_types=1);

namespace Plaidly\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Plaidly\X402;

final class X402Test extends TestCase
{
    #[Test]
    public function parsesJsonPaymentRequiredHeader(): void
    {
        $challenge = X402::parseChallenge([
            'Payment-Required' => json_encode([
                'scheme' => 'exact',
                'network' => 'testnet',
                'chain' => 'solana',
                'token' => 'USDC',
                'amount' => '1500000',
                'pay_to' => 'So111',
            ], JSON_THROW_ON_ERROR),
        ]);

        self::assertSame('exact', $challenge->scheme);
        self::assertSame('testnet', $challenge->network);
        self::assertSame('solana', $challenge->chain);
        self::assertSame('USDC', $challenge->token);
        self::assertSame('1500000', $challenge->amount);
        self::assertSame('So111', $challenge->payTo);
    }

    #[Test]
    public function parsesBase64HeaderAndAcceptsCandidates(): void
    {
        $payload = base64_encode(json_encode([
            'accepts' => [[
                'scheme' => 'exact',
                'network' => 'base-sepolia',
                'token' => 'USDC',
                'amount' => 200,
                'payTo' => '0xabc',
            ]],
        ], JSON_THROW_ON_ERROR));

        $challenge = X402::parseChallenge(['x-payment-required' => $payload]);

        self::assertSame('base-sepolia', $challenge->network);
        self::assertSame('USDC', $challenge->token);
        self::assertSame('200', $challenge->amount);
        self::assertSame('0xabc', $challenge->payTo);
        self::assertCount(1, $challenge->accepts);
    }

    #[Test]
    public function fallsBackToDecodedBody(): void
    {
        $challenge = X402::parseChallenge([], [
            'payment_required' => [
                'network' => 'testnet',
                'chain' => 'ethereum',
                'currency' => 'USDC',
            ],
        ]);

        self::assertSame('ethereum', $challenge->chain);
        self::assertSame('USDC', $challenge->token);
    }

    #[Test]
    public function resolvesProofFromProviderThenFacilitator(): void
    {
        $challenge = X402::parseChallenge([], ['network' => 'testnet']);

        self::assertSame(
            'provider-proof',
            X402::resolveProof($challenge, static fn () => 'provider-proof', static fn () => 'facilitator-proof'),
        );
        self::assertSame(
            'facilitator-proof',
            X402::resolveProof($challenge, static fn () => null, static fn () => 'facilitator-proof'),
        );
    }

    #[Test]
    public function buildsRetryHeaders(): void
    {
        self::assertSame(
            [
                'payment-signature' => 'proof',
                'x-plaidly-payment' => 'proof',
            ],
            X402::proofHeaders('proof'),
        );
    }
}

