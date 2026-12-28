<?php

namespace Jenssmit\AnalyticsBundle\Tests\Unit\Service;

use Jenssmit\AnalyticsBundle\Entity\AnalyticsEvent;
use Jenssmit\AnalyticsBundle\Event\AnalyticsEventRecordedEvent;
use Jenssmit\AnalyticsBundle\Repository\AnalyticsEventRepository;
use Jenssmit\AnalyticsBundle\Service\AnalyticsEventRecorder;
use Jenssmit\AnalyticsBundle\Service\BotDetector;
use Jenssmit\AnalyticsBundle\Service\EventNameValidator;
use Jenssmit\AnalyticsBundle\Service\EventValueNormalizer;
use Jenssmit\AnalyticsBundle\Service\IpAnonymizer;
use Jenssmit\AnalyticsBundle\Service\PathNormalizer;
use Jenssmit\AnalyticsBundle\Service\PrivacyPolicy;
use Jenssmit\AnalyticsBundle\Service\SiteKeyResolverInterface;
use Jenssmit\AnalyticsBundle\Service\SystemClock;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class AnalyticsEventRecorderTest extends TestCase
{
    private AnalyticsEventRepository&MockObject $repository;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(AnalyticsEventRepository::class);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    /**
     * @param array<string, mixed> $overrides
     */
    private function createRecorder(array $overrides = []): AnalyticsEventRecorder
    {
        return new AnalyticsEventRecorder(
            $this->repository,
            new PrivacyPolicy(
                new BotDetector(),
                $overrides['exclude_bots'] ?? true,
                $overrides['respect_dnt'] ?? true,
                $overrides['respect_gpc'] ?? true,
            ),
            new PathNormalizer(),
            new IpAnonymizer(),
            new EventNameValidator(),
            new EventValueNormalizer(),
            new SystemClock(),
            'site-a',
            'unit-test-hash-secret',
            $overrides['record_event_values'] ?? false,
            $overrides['event_dispatcher'] ?? null,
            $overrides['site_key_resolver'] ?? null,
        );
    }

    private function createRequest(): Request
    {
        return Request::create('/checkout', 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'REMOTE_ADDR' => '192.168.178.42',
        ]);
    }

    public function testRecordsAValidEvent(): void
    {
        $captured = null;
        $this->repository
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (AnalyticsEvent $event) use (&$captured): void {
                $captured = $event;
            });

        $recorded = $this->createRecorder()->record($this->createRequest(), [
            'name' => 'checkout_complete',
            'category' => 'ecommerce',
        ]);

        self::assertTrue($recorded);
        self::assertSame('site-a', $captured->getSiteKey());
        self::assertSame('checkout_complete', $captured->getEventName());
        self::assertSame('ecommerce', $captured->getEventCategory());
        self::assertSame('/checkout', $captured->getPath());
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $captured->getVisitorHash());
    }

    public function testRejectsInvalidNames(): void
    {
        $this->repository->expects(self::never())->method('save');

        self::assertFalse($this->createRecorder()->record($this->createRequest(), ['name' => '']));
        self::assertFalse($this->createRecorder()->record($this->createRequest(), ['name' => 'ungültiger name!']));
        self::assertFalse($this->createRecorder()->record($this->createRequest(), ['name' => str_repeat('a', 81)]));
        self::assertFalse($this->createRecorder()->record($this->createRequest(), []));
    }

    public function testRejectsInvalidCategories(): void
    {
        $this->repository->expects(self::never())->method('save');

        self::assertFalse($this->createRecorder()->record($this->createRequest(), [
            'name' => 'valid_name',
            'category' => 'Kategorie mit Leerzeichen',
        ]));
    }

    public function testBotsAndPrivacySignalsAreNotRecorded(): void
    {
        $this->repository->expects(self::never())->method('save');

        $bot = Request::create('/checkout', 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'curl/8.5.0',
            'REMOTE_ADDR' => '192.168.178.42',
        ]);
        $dnt = Request::create('/checkout', 'GET', [], [], [], [
            'HTTP_DNT' => '1',
            'REMOTE_ADDR' => '192.168.178.42',
        ]);
        $gpc = Request::create('/checkout', 'GET', [], [], [], [
            'HTTP_SEC_GPC' => '1',
            'REMOTE_ADDR' => '192.168.178.42',
        ]);

        $recorder = $this->createRecorder();

        self::assertFalse($recorder->record($bot, ['name' => 'valid_name']));
        self::assertFalse($recorder->record($dnt, ['name' => 'valid_name']));
        self::assertFalse($recorder->record($gpc, ['name' => 'valid_name']));
    }

    public function testPrivacyOptionsApplyIdenticallyToPageViewsAndEvents(): void
    {
        $dnt = Request::create('/checkout', 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'HTTP_DNT' => '1',
            'REMOTE_ADDR' => '192.168.178.42',
        ]);
        $bot = Request::create('/checkout', 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'curl/8.5.0',
            'REMOTE_ADDR' => '192.168.178.42',
        ]);

        // respektierte Signale ablehnen ...
        $this->repository->expects(self::never())->method('save');
        self::assertFalse($this->createRecorder()->record($dnt, ['name' => 'valid_name']));
        self::assertFalse($this->createRecorder()->record($bot, ['name' => 'valid_name']));

        // ... und bei deaktivierter Option erfassen.
        $this->repository = $this->createMock(AnalyticsEventRepository::class);
        $this->repository->expects(self::exactly(2))->method('save');

        $recorder = $this->createRecorder(['respect_dnt' => false, 'exclude_bots' => false]);
        self::assertTrue($recorder->record($dnt, ['name' => 'valid_name']));
        self::assertTrue($recorder->record($bot, ['name' => 'valid_name']));
    }

    public function testValuesAreOnlyStoredWhenEnabled(): void
    {
        $captured = null;
        $this->repository
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (AnalyticsEvent $event) use (&$captured): void {
                $captured = $event;
            });

        $this->createRecorder(['record_event_values' => true])->record($this->createRequest(), [
            'name' => 'video_play',
            'value' => '  <b>42</b> ',
        ]);

        self::assertSame('42', $captured->getEventValue());
    }

    public function testValuesAreDiscardedWhenDisabled(): void
    {
        $captured = null;
        $this->repository
            ->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (AnalyticsEvent $event) use (&$captured): void {
                $captured = $event;
            });

        $this->createRecorder()->record($this->createRequest(), [
            'name' => 'video_play',
            'value' => '42',
        ]);

        self::assertNull($captured->getEventValue());
    }

    public function testRecordDispatchesAnalyticsEventRecordedEvent(): void
    {
        $dispatched = [];
        $dispatcher = $this->createMock(\Symfony\Contracts\EventDispatcher\EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(
            static function (object $event) use (&$dispatched): object {
                $dispatched[] = $event;

                return $event;
            },
        );

        $this->createRecorder(['event_dispatcher' => $dispatcher])->record($this->createRequest(), [
            'name' => 'video_play',
        ]);

        self::assertCount(1, $dispatched);
        self::assertInstanceOf(AnalyticsEventRecordedEvent::class, $dispatched[0]);
        self::assertSame('video_play', $dispatched[0]->analyticsEvent()->getEventName());
    }

    public function testRecordResolvesSiteKeyPerRequest(): void
    {
        $captured = null;
        $this->repository->method('save')->willReturnCallback(
            static function (AnalyticsEvent $event) use (&$captured): void {
                $captured = $event;
            },
        );

        $resolver = $this->createMock(SiteKeyResolverInterface::class);
        $resolver->method('resolve')->willReturn('company-42');

        self::assertTrue($this->createRecorder(['site_key_resolver' => $resolver])->record($this->createRequest(), [
            'name' => 'plan_generated',
        ]));
        self::assertSame('company-42', $captured->getSiteKey());
    }
}
