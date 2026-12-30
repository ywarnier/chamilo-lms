<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Sis\Country;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use const DIRECTORY_SEPARATOR;

/**
 * Loads the country packs shipped in src/CoreBundle/Sis/Country/packs/.
 *
 * A pack code coming from configuration is never used to build a path directly:
 * it must match a strict pattern AND be one of the packs discovered on disk
 * (the allowlist). Unknown or malformed codes fall back to the neutral pack.
 */
final class CountryPackLoader
{
    public const DEFAULT_PACK = 'default';

    private const CODE_PATTERN = '/^[a-z][a-z0-9_]{0,15}$/D';

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/CoreBundle/Sis/Country/packs')]
        private readonly string $directory,
    ) {}

    /**
     * @return array<string, string> pack code => pack label, "default" first
     */
    public function getAvailablePacks(): array
    {
        $packs = [];
        foreach (glob($this->directory.'/*.php') ?: [] as $file) {
            $code = basename($file, '.php');
            if (1 !== preg_match(self::CODE_PATTERN, $code) || !is_file($file)) {
                continue;
            }
            $data = $this->readPackFile($file);
            $packs[$code] = isset($data['label']) && \is_string($data['label']) ? $data['label'] : $code;
        }

        if (!isset($packs[self::DEFAULT_PACK])) {
            throw new RuntimeException('The neutral SIS country pack is missing.');
        }

        $default = [self::DEFAULT_PACK => $packs[self::DEFAULT_PACK]];
        unset($packs[self::DEFAULT_PACK]);
        ksort($packs);

        return $default + $packs;
    }

    public function isAllowedCode(?string $code): bool
    {
        if (null === $code || 1 !== preg_match(self::CODE_PATTERN, $code)) {
            return false;
        }

        return \array_key_exists($code, $this->getAvailablePacks());
    }

    public function normalizeCode(?string $code): string
    {
        return $this->isAllowedCode($code) ? (string) $code : self::DEFAULT_PACK;
    }

    /**
     * Returns the neutral pack overridden by the selected pack (one level deep).
     *
     * @return array<string, mixed>
     */
    public function load(?string $code): array
    {
        $code = $this->normalizeCode($code);
        $pack = $this->readPackFile($this->directory.'/'.self::DEFAULT_PACK.'.php');

        if (self::DEFAULT_PACK !== $code) {
            $override = $this->readPackFile($this->directory.'/'.$code.'.php');
            foreach ($override as $key => $value) {
                if (\is_array($value) && isset($pack[$key]) && \is_array($pack[$key])) {
                    $pack[$key] = array_replace($pack[$key], $value);
                } else {
                    $pack[$key] = $value;
                }
            }
        }

        $pack['code'] = $code;

        return $pack;
    }

    /**
     * @return array<string, mixed>
     */
    private function readPackFile(string $file): array
    {
        $real = realpath($file);
        $base = realpath($this->directory);
        if (false === $real || false === $base || !str_starts_with($real, $base.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Invalid SIS country pack file.');
        }

        $data = require $real;

        return \is_array($data) ? $data : [];
    }
}
