<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Validates config/packages/sis.yaml. Missing file or enabled: false keeps the SIS invisible.
 */
final class SisConfiguration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('sis');
        $treeBuilder->getRootNode()
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->defaultFalse()
            ->info('When false or omitted, /manage answers 404 and no SIS UI is shown.')
            ->end()
            ->scalarNode('country_pack')
            ->defaultValue('default')
            ->cannotBeEmpty()
            ->info('Country pack code. Unknown or malformed values fall back to the neutral pack.')
            ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
