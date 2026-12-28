<?php

namespace Jenssmit\AnalyticsBundle\Report\Provider;

use Jenssmit\AnalyticsBundle\Report\ReportProviderInterface;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Jenssmit\AnalyticsBundle\Service\SystemClock;

/**
 * Zeitreihe mit lückenloser Tagesfolge. Fehlende Tage werden mit
 * Nullen aufgefüllt; die Gruppierung selbst macht die Datenbank.
 */
final class TimeseriesReportProvider implements ReportProviderInterface
{
    public function __construct(
        private readonly PageViewRepository $repository,
        private readonly SystemClock $clock,
    ) {
    }

    public function name(): string
    {
        return 'timeseries';
    }

    public function data(ReportQuery $query): array
    {
        $days = max($query->days, 1);
        $from = $this->clock->today()->modify(\sprintf('-%d days', $days - 1));
        $rows = $this->repository->timeseriesForSite($query->siteKey, $from);

        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row['day']] = $row;
        }

        $series = [];
        for ($i = $days - 1; $i >= 0; --$i) {
            $day = $this->clock->today()->modify(\sprintf('-%d days', $i))->format('Y-m-d');
            $series[] = [
                'date' => $day,
                'views' => $byDay[$day]['views'] ?? 0,
                'visitors' => $byDay[$day]['visitors'] ?? 0,
            ];
        }

        return $series;
    }
}
