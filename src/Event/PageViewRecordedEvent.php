<?php

namespace Jenssmit\AnalyticsBundle\Event;

use Jenssmit\AnalyticsBundle\Entity\PageView;

/**
 * Wird nach dem Speichern eines Seitenaufrufs dispatcht.
 *
 * Der Payload entspricht exakt dem, was der Core speichert: bereits
 * normalisierte und pseudonymisierte Daten, keine rohen IP-Adressen,
 * keine User-Agent-Zeichenketten, keine vollständigen Referrer-URLs.
 * Externe Verbraucher dürfen auf das Event reagieren, ohne den Core
 * zu forken; sie dürfen es nicht abbrechen oder verändern.
 */
final class PageViewRecordedEvent
{
    public const NAME = 'page_view.recorded';

    public function __construct(
        public readonly PageView $pageView,
    ) {
    }

    public function pageView(): PageView
    {
        return $this->pageView;
    }

    public function siteKey(): string
    {
        return $this->pageView->getSiteKey();
    }
}
