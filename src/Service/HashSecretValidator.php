<?php

namespace Jenssmit\AnalyticsBundle\Service;

/**
 * Validiert das aufgelöste Hash-Secret zur Laufzeit.
 *
 * In der Bundle-Konfiguration kann hash_secret als Umgebungs-
 * Platzhalter (z. B. "%env(ANALYTICS_HASH_SECRET)%") gesetzt werden.
 * Dessen Länge steht beim Kompilieren des Containers noch nicht fest,
 * die Konfigurationsprüfung überspringt Platzhalter daher bewusst.
 * Diese Klasse prüft den aufgelösten Wert, sobald ein Recorder das
 * Secret entgegennimmt, und schlägt bei einem zu kurzen Secret früh
 * und deutlich fehl.
 */
final class HashSecretValidator
{
    public const MIN_LENGTH = 16;

    public static function isPlaceholder(string $secret): bool
    {
        return (bool) preg_match('/^%env\([^%]+\)%$/', $secret);
    }

    /**
     * @param string|null $secret aufgelöstes Secret (nicht der Platzhalter)
     */
    public static function assertValid(?string $secret): string
    {
        if (null === $secret || '' === $secret) {
            throw new \InvalidArgumentException('Das Hash-Secret muss gesetzt sein. Aus Umgebungsvariable laden, nie committen und nie loggen.');
        }

        if (self::isPlaceholder($secret)) {
            throw new \InvalidArgumentException('Das Hash-Secret wurde nicht aufgelöst: Der Platzhalter darf nur als Container-Parameter-Wert ("%env(...)%") verwendet werden.');
        }

        if (\strlen($secret) < self::MIN_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('Das Hash-Secret muss mindestens %d Zeichen lang sein.', self::MIN_LENGTH));
        }

        return $secret;
    }
}
