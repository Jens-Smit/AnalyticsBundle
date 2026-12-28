<?php

namespace Jenssmit\AnalyticsBundle\Report;

/**
 * Lookup aller getaggten Report-Provider. Eindeutigkeit der Namen
 * wird beim Bau geprüft; unbekannte Report-Namen führen zu einer
 * InvalidArgumentException statt stillschweigend leerer Antworten.
 */
final class ReportProviderRegistry
{
    /** @var array<string, ReportProviderInterface> */
    private array $providers = [];

    /**
     * @param iterable<ReportProviderInterface> $providers
     */
    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $name = $provider->name();

            if (isset($this->providers[$name])) {
                throw new \InvalidArgumentException(\sprintf('Report-Name "%s" ist mehrfach registriert.', $name));
            }

            $this->providers[$name] = $provider;
        }
    }

    public function has(string $name): bool
    {
        return isset($this->providers[$name]);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->providers);
    }

    public function get(string $name): ReportProviderInterface
    {
        if (!isset($this->providers[$name])) {
            throw new \InvalidArgumentException(\sprintf('Unbekannter Report "%s".', $name));
        }

        return $this->providers[$name];
    }
}
