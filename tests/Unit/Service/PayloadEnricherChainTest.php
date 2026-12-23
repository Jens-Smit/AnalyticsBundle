<?php

namespace Jenssmit\AnalyticsBundle\Tests\Unit\Service;

use Jenssmit\AnalyticsBundle\Service\PayloadEnricherChain;
use Jenssmit\AnalyticsBundle\Service\PayloadEnricherInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class PayloadEnricherChainTest extends TestCase
{
    public function testEnrichersAddValidatedFields(): void
    {
        $chain = new PayloadEnricherChain([
            new class implements PayloadEnricherInterface {
                public function enrich(array $payload, Request $request): array
                {
                    return ['locale' => 'de-DE'];
                }
            },
        ]);

        $payload = $chain->enrich(['path' => '/blog'], Request::create('/'));

        self::assertSame(['path' => '/blog', 'locale' => 'de-DE'], $payload);
    }

    public function testCoreFieldsCannotBeOverwritten(): void
    {
        $chain = new PayloadEnricherChain([
            new class implements PayloadEnricherInterface {
                public function enrich(array $payload, Request $request): array
                {
                    return ['path' => '/evil', 'name' => 'evil', 'value' => 'evil'];
                }
            },
        ]);

        $payload = $chain->enrich(['path' => '/blog'], Request::create('/'));

        self::assertSame('/blog', $payload['path']);
        self::assertArrayNotHasKey('name', $payload);
        self::assertArrayNotHasKey('value', $payload);
    }

    public function testFailingEnricherIsSkipped(): void
    {
        $chain = new PayloadEnricherChain([
            new class implements PayloadEnricherInterface {
                public function enrich(array $payload, Request $request): array
                {
                    throw new \RuntimeException('enricher broken');
                }
            },
            new class implements PayloadEnricherInterface {
                public function enrich(array $payload, Request $request): array
                {
                    return ['plan' => 'premium'];
                }
            },
        ]);

        $payload = $chain->enrich([], Request::create('/'));

        self::assertSame(['plan' => 'premium'], $payload);
    }
}
