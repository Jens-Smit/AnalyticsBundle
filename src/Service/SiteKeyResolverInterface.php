<?php

namespace Jenssmit\AnalyticsBundle\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Ermittelt den Site-Key (Mandanten-Partition) einer Erfassung.
 *
 * Die Default-Implementierung liefert den statischen
 * Konfigurationswert. Mandantenfähige Anwendungen (z. B. eine Company
 * pro Betrieb) überschreiben den Resolver per Konfiguration
 * `site_key_resolver` und leiten den Schlüssel aus dem Authentifizierungs-Token ab.
 *
 * Implementierungen müssen dieselben Regeln einhalten wie die
 * Konfiguration: maximal 32 Zeichen, nur a-z, A-Z, 0-9, "_" und "-".
 * Der Site-Key ist eine Datenpartition, kein Geheimnis.
 */
interface SiteKeyResolverInterface
{
    /**
     * Site-Key für eine HTTP-Anfrage (Collect-Endpunkt oder serverseitiges Recording).
     */
    public function resolve(Request $request): string;

    /**
     * Site-Key für serverseitige Aufzeichnungen ohne HTTP-Anfrage
     * (z. B. Lifecycle-Events in Payment-Webhooks). Ein explizit
     * angegebener, gültiger Schlüssel gewinnt; ohne Angabe (oder bei
     * ungültigem Wert) gilt der Standard der Implementierung.
     */
    public function resolveExplicit(?string $explicitKey = null): string;
}
