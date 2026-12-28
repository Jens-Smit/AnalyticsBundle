<?php

namespace Jenssmit\AnalyticsBundle\Report\Provider;

use Jenssmit\AnalyticsBundle\Report\ReportProviderInterface;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Jenssmit\AnalyticsBundle\Service\SystemClock;

/**
 * Gesamtmetriken (Aufrufe, Besuchstage, Aufrufe pro Tag) eines Mandanten.
 */
final class SummaryReportProvider implements ReportProviderInterface
{
    public function __construct(
        private readonly PageViewRepository $repository,
        private readonly SystemClock $clock,
    ) {
    }

    public function name(): string
    {
        return 'summary';
    }

    public function data(ReportQuery $query): array
    {
        $from = $this->clock->today()->modify(\sprintf('-%d days', max($query->days, 1) - 1));
        $views = $this->repository->countViewsForSite($query->siteKey, $from);
        $visits = $this->repository->countVisitsForSite($query->siteKey, $from);

        return [
            'views' => $views,
            'visits' => $visits,
            'views_per_day' => 0 === $views ? 0 : round($views / max($query->days, 1), 2),
        ];
    }
}
