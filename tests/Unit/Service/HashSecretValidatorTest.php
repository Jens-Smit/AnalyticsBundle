<?php

namespace Jenssmit\AnalyticsBundle\Tests\Unit\Service;

use Jenssmit\AnalyticsBundle\Service\HashSecretValidator;
use PHPUnit\Framework\TestCase;

final class HashSecretValidatorTest extends TestCase
{
    public function testValidSecretIsReturned(): void
    {
        self::assertSame('unit-test-hash-secret-1234', HashSecretValidator::assertValid('unit-test-hash-secret-1234'));
    }

    public function testNullIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        HashSecretValidator::assertValid(null);
    }

    public function testEmptySecretIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        HashSecretValidator::assertValid('');
    }

    public function testShortSecretIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        HashSecretValidator::assertValid('kurz');
    }

    public function testUnresolvedEnvPlaceholderIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        HashSecretValidator::assertValid('%env(SECRET)%');
    }
}
