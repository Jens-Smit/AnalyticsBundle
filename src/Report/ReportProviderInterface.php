<?php

namespace Jenssmit\AnalyticsBundle\Report;

/**
 * Ein benannter, SQL-aggregierter Report eines Mandanten.
 *
 * Provider liefern ausschließlich die Rohdaten (`data`); Envelope
 * (site, period, meta) und Cache übernimmt der StatsService. Provider
 * sehen nur Daten ihres Site-Keys und geben nur aggregierte Werte
 * zurück: keine IP-Hashes, keine Login-Identifier.
 *
 * Registrierung über den Tag `jenssmit_analytics.report_provider`.
 * Der Name entspricht dem `report`-Parameter des Export-Endpunkts
 * (keine Pfadsegmente, nur a-z, 0-9 und "-").
 */
interface ReportProviderInterface
{
    public function name(): string;

    /**
     * @return array<mixed>
     */
    public function data(ReportQuery $query): array;
}
