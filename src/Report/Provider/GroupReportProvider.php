<?php

namespace Jenssmit\AnalyticsBundle\Report\Provider;

use Jenssmit\AnalyticsBundle\Report\ReportProviderInterface;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Jenssmit\AnalyticsBundle\Service\SystemClock;

/**
 * SQL-Aggregation über eine gruppierbare Spalte der PageView-Tabelle.
 * Die erlaubten Spalten deklariert das Repository (GROUPABLE_COLUMNS);
 * die Spalte kommt aus dem Provider-Code, nie aus Nutzerinput.
 */
abstract class GroupReportProvider implements ReportProviderInterface
{
    public function __construct(
        private readonly PageViewRepository $repository,
        private readonly SystemClock $clock,
        private readonly string $column,
        private readonly string $nullLabel,
    ) {
    }

    public function data(ReportQuery $query): array
    {
        $limit = max($query->limit, 1);
        $from = $this->clock->today()->modify(\sprintf('-%d days', max($query->days, 1) - 1));
        $total = $this->repository->countViewsForSite($query->siteKey, $from);

        $items = [];
        foreach ($this->repository->groupForSite($query->siteKey, $from, $this->column, $limit, $this->nullLabel) as $row) {
            $items[] = [
                'name' => $row['name'],
                'views' => $row['views'],
                'share' => 0 === $total ? 0 : round($row['views'] / $total * 100, 1),
            ];
        }

        return ['total' => $total, 'items' => $items];
    }
}
