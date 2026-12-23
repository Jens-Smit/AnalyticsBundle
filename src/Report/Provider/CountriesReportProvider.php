<?php

namespace Jenssmit\AnalyticsBundle\Report\Provider;

use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Jenssmit\AnalyticsBundle\Service\SystemClock;

final class CountriesReportProvider extends GroupReportProvider
{
    public function __construct(
        PageViewRepository $repository,
        SystemClock $clock,
    ) {
        parent::__construct($repository, $clock, 'country_code', 'Unbekannt');
    }

    public function name(): string
    {
        return 'countries';
    }
}
