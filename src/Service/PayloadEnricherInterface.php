<?php

namespace Jenssmit\AnalyticsBundle\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Reichert einen bereits geprüften Collect-Payload um valide
 * Zusatzfelder an. Enricher laufen erst hinter dem
 * CollectRequestGuard (Origin, Größenlimit, Content-Type,
 * Rate-Limiting) und vor dem Recorder.
 *
 * Verpflichtung für Implementierungen: strikte Validierung wie bei
 * Event-Namen (Regex, Längenlimits). Enricher dürfen vorhandene
 * Kernfelder (path, referrer, campaign, name, category, value) nicht
 * überschreiben; ungültige Zusatzfelder werden verworfen, nicht
 * abgerundet. Keine personenbezogenen Rohdaten, keine freien
 * JSON-Objekte, keine rohen IP-Adressen.
 *
 * Registrierung über den Tag `jenssmit_analytics.payload_enricher`.
 */
interface PayloadEnricherInterface
{
    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function enrich(array $payload, Request $request): array;
}
