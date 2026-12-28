<?php

namespace Jenssmit\AnalyticsBundle\Report;

/**
 * Eingabeparameter eines Reports. Der Site-Key kommt aus der
 * Laufzeitumgebung (StatsService bzw. SiteKeyResolver), nie vom
 * Aufrufer der Stats-API.
 */
final class ReportQuery
{
    public function __construct(
        public readonly string $siteKey,
        public readonly int $days,
        public readonly int $limit,
    ) {
    }
}
