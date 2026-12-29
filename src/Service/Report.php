<?php

namespace Jenssmit\AnalyticsBundle\Service;

/**
 * Typisierter Umschlag für Report-Ergebnisse des StatsService.
 *
 * Der Umschlag garantiert gegenüber Consumern (StatsController,
 * Export, Tests) den einheitlichen Vertrag aus site, period, data
 * und meta. Die Serialisierung über toArray() ist Byte-kompatibel
 * zum früheren losen Array-Format.
 */
final class Report
{
    public const TIMEZONE = 'UTC';
    public const VISITS_DEFINITION = 'Besuchstage: Da das IP-Pseudonym tagesbezogen ist, zählt jeder Kalendertag mit Pseudonym als ein Besuch.';

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private readonly string $site,
        private readonly string $from,
        private readonly int $days,
        private readonly string $name,
        private readonly array $data,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'site' => $this->site,
            'period' => [
                'from' => $this->from,
                'days' => $this->days,
            ],
            'data' => $this->data,
            'meta' => [
                'report' => $this->name,
                'timezone' => self::TIMEZONE,
                'visits_definition' => self::VISITS_DEFINITION,
            ],
        ];
    }

    public function site(): string
    {
        return $this->site;
    }

    public function from(): string
    {
        return $this->from;
    }

    public function days(): int
    {
        return $this->days;
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }
}
