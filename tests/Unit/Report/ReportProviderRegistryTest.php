<?php

namespace Jenssmit\AnalyticsBundle\Tests\Unit\Report;

use Jenssmit\AnalyticsBundle\Report\ReportProviderInterface;
use Jenssmit\AnalyticsBundle\Report\ReportProviderRegistry;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use PHPUnit\Framework\TestCase;

final class ReportProviderRegistryTest extends TestCase
{
    public function testRegistersAndLooksUpProvidersByName(): void
    {
        $provider = self::provider('top-pages');

        $registry = new ReportProviderRegistry([$provider]);

        self::assertTrue($registry->has('top-pages'));
        self::assertSame($provider, $registry->get('top-pages'));
        self::assertSame(['top-pages'], $registry->names());
    }

    public function testUnknownNameIsRejected(): void
    {
        $registry = new ReportProviderRegistry([]);

        self::assertFalse($registry->has('funnel'));
        $this->expectException(\InvalidArgumentException::class);
        $registry->get('funnel');
    }

    public function testDuplicateNameIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ReportProviderRegistry([self::provider('events'), self::provider('events')]);
    }

    private static function provider(string $name): ReportProviderInterface
    {
        return new class($name) implements ReportProviderInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function name(): string
            {
                return $this->name;
            }

            public function data(ReportQuery $query): array
            {
                return [];
            }
        };
    }
}
