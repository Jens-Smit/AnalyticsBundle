<?php

namespace Jenssmit\AnalyticsBundle\Report\Provider;

use Jenssmit\AnalyticsBundle\Report\ReportProviderInterface;
use Jenssmit\AnalyticsBundle\Report\ReportQuery;
use Jenssmit\AnalyticsBundle\Repository\AnalyticsEventRepository;
use Jenssmit\AnalyticsBundle\Service\SystemClock;

/**
 * Häufigste Custom Events eines Mandanten, SQL-aggregiert.
 */
final class EventsReportProvider implements ReportProviderInterface
{
    public function __construct(
        private readonly AnalyticsEventRepository $eventRepository,
        private readonly SystemClock $clock,
    ) {
    }

    public function name(): string
    {
        return 'events';
    }

    public function data(ReportQuery $query): array
    {
        $limit = max($query->limit, 1);
        $from = $this->clock->today()->modify(\sprintf('-%d days', max($query->days, 1) - 1));

        $items = [];
        foreach ($this->eventRepository->namesForSite($query->siteKey, $from, $limit) as $row) {
            $items[] = [
                'name' => $row['name'],
                'category' => $row['category'],
                'events' => $row['events'],
            ];
        }

        return ['total' => $this->eventRepository->countForSite($query->siteKey, $from), 'items' => $items];
    }
}
