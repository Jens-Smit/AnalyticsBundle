<?php

namespace Jenssmit\AnalyticsBundle\Service;

/**
 * Löst Geodaten aus der Client-IP vor der IP-Kürzung auf. Bewusst
 * datensparsam: Gespeichert werden ausschließlich ISO-Ländercode,
 * Regionscode und Stadtname; nie Koordinaten, Postleitzahlen oder
 * die IP-Adresse selbst.
 *
 * Als Datenquelle dient eine MaxMind-Datenbank (.mmdb), gelesen über
 * die MaxMind Db Reader-Erweiterung (ext-maxminddb) oder das Paket
 * maxmind-db/reader. Ohne installierten Reader oder ohne konfigurierten
 * Datenbank-Pfad liefert der Resolver nur Nullwerte und blockiert
 * die Erfassung nicht.
 */
class GeoIpResolver
{
    private ?\MaxMind\Db\Reader $reader = null;

    private bool $readerInitialized = false;

    public function __construct(
        private readonly ?string $databasePath = null,
    ) {
    }

    public function isAvailable(): bool
    {
        return null !== $this->resolveReader();
    }

    /**
     * @return array{country: ?string, region: ?string, city: ?string}
     */
    public function resolve(?string $ip): array
    {
        $geo = ['country' => null, 'region' => null, 'city' => null];

        if (null === $ip || '' === $ip || 'unknown' === $ip) {
            return $geo;
        }

        if (false === filter_var($ip, FILTER_VALIDATE_IP)) {
            return $geo;
        }

        $reader = $this->resolveReader();

        if (null === $reader) {
            return $geo;
        }

        try {
            $record = $reader->get($ip);
        } catch (\Exception) {
            return $geo;
        }

        if (!\is_array($record)) {
            return $geo;
        }

        $country = $record['country']['iso_code'] ?? ($record['registered_country']['iso_code'] ?? null);
        $geo['country'] = \is_string($country) && '' !== $country
            ? mb_strtoupper(mb_substr($country, 0, 2))
            : null;

        $subdivision = $record['subdivisions'][0]['iso_code'] ?? null;
        $geo['region'] = \is_string($subdivision) && '' !== $subdivision
            ? mb_substr($subdivision, 0, 10)
            : null;

        $city = $record['city']['names']['en'] ?? null;
        $geo['city'] = \is_string($city) && '' !== $city
            ? mb_substr($city, 0, 100)
            : null;

        return $geo;
    }

    private function resolveReader(): ?\MaxMind\Db\Reader
    {
        if ($this->readerInitialized) {
            return $this->reader;
        }

        $this->readerInitialized = true;

        if (null === $this->databasePath || '' === $this->databasePath || !\class_exists(\MaxMind\Db\Reader::class)) {
            return null;
        }

        try {
            $this->reader = new \MaxMind\Db\Reader($this->databasePath);
        } catch (\Exception) {
            $this->reader = null;
        }

        return $this->reader;
    }
}
