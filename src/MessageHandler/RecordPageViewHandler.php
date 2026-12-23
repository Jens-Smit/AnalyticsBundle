<?php

namespace Jenssmit\AnalyticsBundle\MessageHandler;

use Jenssmit\AnalyticsBundle\Event\PageViewRecordedEvent;
use Jenssmit\AnalyticsBundle\Message\RecordPageViewMessage;
use Jenssmit\AnalyticsBundle\Repository\PageViewRepository;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Speichert eine normalisierte PageView-Nachricht. Der Handler wird
 * nur registriert, wenn symfony/messenger installiert ist; das
 * synchrone Recording bleibt Standard und liefert dieselbe Semantik.
 *
 * Nach dem Speichern wird dasselbe PageViewRecordedEvent dispatcht
 * wie im synchronen Pfad, sodass externe Verbraucher unabhängig vom
 * Recording-Modus identische Ereignisse sehen.
 *
 * Nachrichten enthalten keine personenbezogenen Rohdaten. Bei Retries
 * kann dieselbe Nachricht zweimal gespeichert werden (at-least-once);
 * Duplikate beeinflussen nur Zählermetriken minimal und sind dokumentiert.
 */
final class RecordPageViewHandler
{
    public function __construct(
        private readonly PageViewRepository $repository,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    public function __invoke(RecordPageViewMessage $message): void
    {
        $pageView = $message->toPageView();
        $this->repository->save($pageView);

        if (null !== $this->eventDispatcher) {
            $this->eventDispatcher->dispatch(new PageViewRecordedEvent($pageView));
        }
    }
}
