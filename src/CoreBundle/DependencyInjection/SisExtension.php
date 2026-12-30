<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

/**
 * Loads the optional sis: configuration tree (config/packages/sis.yaml).
 */
final class SisExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new SisConfiguration(), $configs);
        $container->setParameter('sis.enabled', (bool) $config['enabled']);
        $container->setParameter('sis.country_pack', (string) $config['country_pack']);
    }

    public function getAlias(): string
    {
        return 'sis';
    }
}
