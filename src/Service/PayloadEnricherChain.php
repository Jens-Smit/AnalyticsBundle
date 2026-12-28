<?php

namespace Jenssmit\AnalyticsBundle\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Wendet alle getaggten Payload-Enricher in Konfigurationsreihenfolge
 * an. Ein fehlschlagender Enricher wird übersprungen statt den
 * gesamten Collect abzulehnen: Der öffentliche Endpunkt darf durch
 * eine Erweiterung nicht brachliegen. Kernfelder, die der Recorder
 * selbst validiert, können von Enrichern nicht überschrieben werden.
 */
final class PayloadEnricherChain
{
    private const PROTECTED_KEYS = ['path', 'referrer', 'campaign', 'name', 'category', 'value'];

    /** @var list<PayloadEnricherInterface> */
    private readonly array $enrichers;

    /**
     * @param iterable<PayloadEnricherInterface> $enrichers
     */
    public function __construct(iterable $enrichers = [])
    {
        $this->enrichers = \array_values([...$enrichers]);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function enrich(array $payload, Request $request): array
    {
        foreach ($this->enrichers as $enricher) {
            try {
                $enriched = $enricher->enrich($payload, $request);
            } catch (\Throwable) {
                continue;
            }

            foreach ($enriched as $key => $value) {
                if ('' !== $key && !\in_array($key, self::PROTECTED_KEYS, true)) {
                    $payload[$key] = $value;
                }
            }
        }

        return $payload;
    }
}
