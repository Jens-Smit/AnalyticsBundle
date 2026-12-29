<?php

namespace Jenssmit\AnalyticsBundle\Service;

use Jenssmit\AnalyticsBundle\Entity\AnalyticsEvent;
use Jenssmit\AnalyticsBundle\Event\AnalyticsEventRecordedEvent;
use Jenssmit\AnalyticsBundle\Repository\AnalyticsEventRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Erfassung eines Custom Events mit denselben Datenschutzregeln wie
 * der Seitenaufruf: Die zentrale PrivacyPolicy entscheidet über
 * Bot-Ausschluss, DNT und Sec-GPC, Pfade werden normalisiert, das
 * Besucher-Pseudonym ist tagesbezogen. Event-Namen werden streng validiert, Werte nur bei
 * aktivierter Option gespeichert.
 */
class AnalyticsEventRecorder
{
    public function __construct(
        private readonly AnalyticsEventRepository $repository,
        private readonly PrivacyPolicy $privacyPolicy,
        private readonly PathNormalizer $pathNormalizer,
        private readonly IpAnonymizer $ipAnonymizer,
        private readonly EventNameValidator $eventNameValidator,
        private readonly EventValueNormalizer $eventValueNormalizer,
        private readonly SystemClock $clock,
        private readonly string $siteKey,
        private readonly string $hashSecret,
        private readonly bool $recordEventValues,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly ?SiteKeyResolverInterface $siteKeyResolver = null,
    ) {
        HashSecretValidator::assertValid($this->hashSecret);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function record(Request $request, array $payload): bool
    {
        $name = $payload['name'] ?? null;

        if (!\is_string($name) || '' === $name || !$this->eventNameValidator->isValidName($name)) {
            return false;
        }

        $category = $payload['category'] ?? null;

        if (\is_string($category) && !$this->eventNameValidator->isValidCategory($category)) {
            return false;
        }

        if (\is_string($category)) {
            $category = mb_substr($category, 0, EventNameValidator::MAX_CATEGORY_LENGTH);
        } else {
            $category = null;
        }

        if (!$this->privacyPolicy->allowsRecording($request)) {
            return false;
        }

        $path = $this->pathNormalizer->normalize(
            \is_string($payload['path'] ?? null) ? $payload['path'] : $request->getPathInfo(),
        );

        if (null === $path) {
            return false;
        }

        $value = null;
        if ($this->recordEventValues) {
            $value = $this->eventValueNormalizer->normalize($payload['value'] ?? null);
        }

        $now = $this->clock->now();
        $anonymizedIp = $this->ipAnonymizer->anonymize($request->getClientIp());
        $visitorHash = 'unknown' === $anonymizedIp
            ? null
            : $this->ipAnonymizer->hash($anonymizedIp, $now, $this->hashSecret);

        $siteKey = null !== $this->siteKeyResolver
            ? $this->siteKeyResolver->resolve($request)
            : $this->siteKey;

        $analyticsEvent = AnalyticsEvent::create(
            $siteKey,
            $name,
            $path,
            $now,
            $category,
            $value,
            $visitorHash,
        );

        $this->repository->save($analyticsEvent);

        if (null !== $this->eventDispatcher) {
            $this->eventDispatcher->dispatch(new AnalyticsEventRecordedEvent($analyticsEvent));
        }

        return true;
    }
}
