<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Sis;

use Chamilo\CoreBundle\Sis\Country\CountryPackLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Runtime view of config/packages/sis.yaml.
 */
final readonly class SisConfig
{
    public function __construct(
        #[Autowire('%sis.enabled%')]
        private bool $enabled,
        #[Autowire('%sis.country_pack%')]
        private string $countryPack,
        private CountryPackLoader $countryPackLoader,
    ) {}

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getConfiguredCountryPackCode(): string
    {
        return $this->countryPack;
    }

    public function getActiveCountryPackCode(): string
    {
        return $this->countryPackLoader->normalizeCode($this->countryPack);
    }

    /**
     * @return array<string, mixed>
     */
    public function getActiveCountryPack(): array
    {
        return $this->countryPackLoader->load($this->countryPack);
    }

    /**
     * @return array<string, string>
     */
    public function getAvailablePacks(): array
    {
        return $this->countryPackLoader->getAvailablePacks();
    }
}
