<?php

namespace Jenssmit\AnalyticsBundle\Tests\Unit\Service;

use Jenssmit\AnalyticsBundle\Service\StaticSiteKeyResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class StaticSiteKeyResolverTest extends TestCase
{
    public function testResolveReturnsConfiguredKey(): void
    {
        $resolver = new StaticSiteKeyResolver('site-a');

        self::assertSame('site-a', $resolver->resolve(Request::create('/')));
    }

    public function testResolveExplicitPrefersValidKey(): void
    {
        $resolver = new StaticSiteKeyResolver('site-a');

        self::assertSame('company-42', $resolver->resolveExplicit('company-42'));
    }

    public function testResolveExplicitFallsBackForInvalidOrNullKey(): void
    {
        $resolver = new StaticSiteKeyResolver('site-a');

        self::assertSame('site-a', $resolver->resolveExplicit(null));
        self::assertSame('site-a', $resolver->resolveExplicit(''));
        self::assertSame('site-a', $resolver->resolveExplicit('ungültig!'));
        self::assertSame('site-a', $resolver->resolveExplicit(str_repeat('a', 33)));
    }
}
