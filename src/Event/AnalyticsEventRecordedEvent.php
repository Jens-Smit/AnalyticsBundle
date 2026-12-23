<?php

namespace Jenssmit\AnalyticsBundle\Event;

use Jenssmit\AnalyticsBundle\Entity\AnalyticsEvent;

/**
 * Wird nach dem Speichern eines Custom Events dispatcht.
 *
 * Der Payload entspricht exakt dem, was der Core speichert: validierter
 * Name, normalisierter Pfad, optional normalisierter Wert und das
 * tagesbezogene Besucher-Pseudonym. Externe Verbraucher dürfen auf das
 * Event reagieren, ohne den Core zu forken; sie dürfen es nicht
 * abbrechen oder verändern.
 */
final class AnalyticsEventRecordedEvent
{
    public const NAME = 'analytics_event.recorded';

    public function __construct(
        public readonly AnalyticsEvent $event,
    ) {
    }

    public function analyticsEvent(): AnalyticsEvent
    {
        return $this->event;
    }

    public function siteKey(): string
    {
        return $this->event->getSiteKey();
    }
}
