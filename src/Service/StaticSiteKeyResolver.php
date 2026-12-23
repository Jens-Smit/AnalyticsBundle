<?php

namespace Jenssmit\AnalyticsBundle\Service;

use Symfony\Component\HttpFoundation\Request;

/**
 * Default-Implementierung: Der Site-Key ist der statische Wert aus
 * der Bundle-Konfiguration, identisch für alle Anfragen.
 */
final class StaticSiteKeyResolver implements SiteKeyResolverInterface
{
    public function __construct(
        private readonly string $siteKey,
    ) {
    }

    public function resolve(Request $request): string
    {
        return $this->siteKey;
    }

    public function resolveExplicit(?string $explicitKey = null): string
    {
        if (null !== $explicitKey && 1 === preg_match('/^[a-zA-Z0-9_-]{1,32}$/', $explicitKey)) {
            return $explicitKey;
        }

        return $this->siteKey;
    }
}
