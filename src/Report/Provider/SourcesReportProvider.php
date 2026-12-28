<?php

namespace Jenssmit\AnalyticsBundle\Report\Provider;

use Jenssmit\AnalyticsBundle\Report\ReportProviderInterface;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Jenssmit\AnalyticsBundle\Service\SystemClock;

/**
 * Traffic-Quellen: direct, search, social, internal, referral,
 * campaign. Alte Datensätze ohne Quelle erscheinen als unknown.
 */
final class SourcesReportProvider implements ReportProviderInterface
{
    public function __construct(
        private readonly PageViewRepository $repository,
        private readonly SystemClock $clock,
    ) {
    }

    public function name(): string
    {
        return 'sources';
    }

    public function data(ReportQuery $query): array
    {
        $limit = max($query->limit, 1);
        $from = $this->clock->today()->modify(\sprintf('-%d days', max($query->days, 1) - 1));
        $total = $this->repository->countViewsForSite($query->siteKey, $from);

        $items = [];
        foreach ($this->repository->sourcesForSite($query->siteKey, $from, $limit, 'unknown') as $row) {
            $items[] = [
                'name' => $row['name'],
                'views' => $row['views'],
                'share' => 0 === $total ? 0 : round($row['views'] / $total * 100, 1),
            ];
        }

        return ['total' => $total, 'items' => $items];
    }
}
