<?php

namespace Jenssmit\AnalyticsBundle\Service;

use Jenssmit\AnalyticsBundle\Report\Provider\BrowsersReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\CountriesReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\DevicesReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\EventsReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\ReferrersReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\SourcesReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\SummaryReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\TimeseriesReportProvider;
use Jenssmit\AnalyticsBundle\Report\Provider\TopPagesReportProvider;
use Jenssmit\AnalyticsBundle\Report\ReportProviderRegistry;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use Jenssmit\AnalyticsBundle\Repository\AnalyticsEventRepository;
use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Wertet die Seitenaufrufe genau eines Mandanten aus.
 *
 * Der Service ist der Dispatcher der Report-Provider: Er sucht den
 * Provider über die Registry, holt die SQL-aggregierten Daten und
 * packt sie in den einheitlichen Vertrag aus site, period, data und
 * meta. Erweiternde Reports docken als getaggte Provider an, ohne
 * dass der Core angefasst wird.
 *
 * Der Site-Key wird per Dependency Injection gesetzt. Jede Abfrage
 * läuft über Provider bzw. Repository-Methoden, die den Site-Filter
 * zwingend voraussetzen; das Service kann keine anderen Mandanten sehen.
 *
 * "visits" sind Besuchstage: Da das IP-Pseudonym tagesbezogen ist,
 * zählt jeder Kalendertag mit Pseudonym als ein Besuch. Besucher sind
 * nur als Tagesmetrik eindeutig.
 *
 * Aggregate Ergebnisse können optional über einen PSR-6-Cache mit
 * kurzer TTL zwischengespeichert werden. Der Cache-Schlüssel enthält
 * Site-Key, Report und Parameter sowie eine Generationsnummer, die
 * bei einem Purge erhöht wird. Es werden niemals Site-übergreifende
 * Daten aus einem Cache geliefert.
 */
final class StatsService
{
    private const CACHE_PREFIX = 'jenssmit_analytics.report.';
    private const GENERATION_KEY = 'jenssmit_analytics.report.generation';

    private ?ReportProviderRegistry $registry = null;

    public function __construct(
        private readonly PageViewRepository $repository,
        private readonly AnalyticsEventRepository $eventRepository,
        private readonly string $siteKey,
        private readonly SystemClock $clock,
        private readonly ?CacheItemPoolInterface $cache = null,
        private readonly int $cacheTtl = 0,
        ?ReportProviderRegistry $registry = null,
    ) {
        $this->registry = $registry;
    }

    /**
     * Führt einen Report namentlich aus. Derselbe Pfad, den auch der
     * Export-Endpunkt nutzt; basis- und erweiterte Reports sind
     * dadurch identisch behandelt.
     *
     * @return array<string, mixed>
     */
    public function run(string $report, ?int $limit = null, int $days = 30): array
    {
        $limit ??= 10;

        return $this->cached($report, $days, $limit, function () use ($report, $limit, $days): array {
            return $this->registry()->get($report)->data(
                new ReportQuery($this->siteKey, max($days, 1), $limit),
            );
        });
    }

    public function hasReport(string $report): bool
    {
        return $this->registry()->has($report);
    }

    /**
     * @return list<string>
     */
    public function reportNames(): array
    {
        return $this->registry()->names();
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(int $days = 30): array
    {
        return $this->run('summary', null, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function timeseries(int $days = 30): array
    {
        return $this->run('timeseries', null, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function topPages(int $limit = 10, int $days = 30): array
    {
        return $this->run('top-pages', $limit, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function referrers(int $limit = 10, int $days = 30): array
    {
        return $this->run('referrers', $limit, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function browsers(int $limit = 10, int $days = 30): array
    {
        return $this->run('browsers', $limit, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function devices(int $limit = 10, int $days = 30): array
    {
        return $this->run('devices', $limit, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function sources(int $limit = 10, int $days = 30): array
    {
        return $this->run('sources', $limit, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function countries(int $limit = 10, int $days = 30): array
    {
        return $this->run('countries', $limit, $days);
    }

    /**
     * @return array<string, mixed>
     */
    public function events(int $limit = 10, int $days = 30): array
    {
        return $this->run('events', $limit, $days);
    }

    /**
     * Erhöht die Report-Generation, damit nach einem Purge keine
     * veralteten Cache-Einträge mehr ausgeliefert werden. Alte
     * Einträge laufen über ihre TTL ab.
     */
    public function invalidateReportCache(): void
    {
        if (null === $this->cache || $this->cacheTtl <= 0) {
            return;
        }

        $generation = $this->cache->getItem(self::GENERATION_KEY);
        $generation->set(((int) $generation->get()) + 1);
        $this->cache->save($generation);
    }

    /**
     * @param callable():array<mixed> $callback
     *
     * @return array<string, mixed>
     */
    private function cached(string $report, int $days, ?int $limit, callable $callback): array
    {
        $days = max($days, 1);
        $data = null;
        $key = null;

        if (null !== $this->cache && $this->cacheTtl > 0) {
            $key = self::CACHE_PREFIX
                .$this->generation()
                .'.'
                .hash('sha256', (string) json_encode([$this->siteKey, $report, $days, $limit]));

            $item = $this->cache->getItem($key);

            if ($item->isHit()) {
                $cached = $item->get();

                if (\is_array($cached)) {
                    $data = $cached;
                }
            }
        }

        if (null === $data) {
            $data = $callback();

            if (null !== $key) {
                $item = $this->cache->getItem($key);
                $item->set($data);
                $item->expiresAfter($this->cacheTtl);
                $this->cache->save($item);
            }
        }

        return $this->envelope($report, $days, $data);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function envelope(string $report, int $days, array $data): array
    {
        return [
            'site' => $this->siteKey,
            'period' => [
                'from' => $this->startOfPeriod($days)->format('Y-m-d'),
                'days' => $days,
            ],
            'data' => $data,
            'meta' => [
                'report' => $report,
                'timezone' => 'UTC',
                'visits_definition' => 'Besuchstage: Da das IP-Pseudonym tagesbezogen ist, zählt jeder Kalendertag mit Pseudonym als ein Besuch.',
            ],
        ];
    }

    private function registry(): ReportProviderRegistry
    {
        if (null !== $this->registry) {
            return $this->registry;
        }

        $providers = [
            new SummaryReportProvider($this->repository, $this->clock),
            new TimeseriesReportProvider($this->repository, $this->clock),
            new TopPagesReportProvider($this->repository, $this->clock),
            new ReferrersReportProvider($this->repository, $this->clock),
            new BrowsersReportProvider($this->repository, $this->clock),
            new DevicesReportProvider($this->repository, $this->clock),
            new SourcesReportProvider($this->repository, $this->clock),
            new CountriesReportProvider($this->repository, $this->clock),
            new EventsReportProvider($this->eventRepository, $this->clock),
        ];

        return $this->registry = new ReportProviderRegistry($providers);
    }

    private function startOfPeriod(int $days): \DateTimeImmutable
    {
        return $this->clock->today()->modify(\sprintf('-%d days', max($days, 1) - 1));
    }

    private function generation(): int
    {
        if (null === $this->cache) {
            return 0;
        }

        return (int) $this->cache->getItem(self::GENERATION_KEY)->get();
    }
}
