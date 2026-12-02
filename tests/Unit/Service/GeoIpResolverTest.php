<?php

namespace Jenssmit\AnalyticsBundle\Tests\Unit\Service;

use Jenssmit\AnalyticsBundle\Service\GeoIpResolver;
use PHPUnit\Framework\TestCase;

final class GeoIpResolverTest extends TestCase
{
    public function testResolvesNullsWithoutDatabasePath(): void
    {
        $resolver = new GeoIpResolver(null);

        self::assertFalse($resolver->isAvailable());
        self::assertSame(
            ['country' => null, 'region' => null, 'city' => null],
            $resolver->resolve('192.168.178.42'),
        );
    }

    public function testResolvesNullsForInvalidOrMissingIp(): void
    {
        $resolver = new GeoIpResolver(null);

        self::assertSame(
            ['country' => null, 'region' => null, 'city' => null],
            $resolver->resolve(null),
        );
        self::assertSame(
            ['country' => null, 'region' => null, 'city' => null],
            $resolver->resolve('not-an-ip'),
        );
    }

    public function testResolvesNullsWithMissingReader(): void
    {
        $resolver = new GeoIpResolver('/nonexistent/geoip.mmdb');

        self::assertFalse($resolver->isAvailable());
        self::assertSame(
            ['country' => null, 'region' => null, 'city' => null],
            $resolver->resolve('192.168.178.42'),
        );
    }
}
