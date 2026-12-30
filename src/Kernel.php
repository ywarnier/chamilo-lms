<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo;

use Chamilo\CoreBundle\DependencyInjection\SisExtension;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }

    /**
     * @return string
     */
    public function getConfigurationFile()
    {
        return $this->getProjectDir().'/config/configuration.php';
    }

    /**
     * Check if system is installed
     * Checks the APP_INSTALLED env value.
     */
    public function isInstalled(): bool
    {
        return !empty($this->getContainer()->getParameter('installed'));
    }

    protected function build(ContainerBuilder $container): void
    {
        // Registered here so config/packages/sis.yaml can use the sis: root even
        // though the SIS is not a separate bundle. Defaults keep it disabled
        // when the file is missing.
        $container->registerExtension(new SisExtension());
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->import('../config/{packages}/*.yaml');
        $container->import('../config/{packages}/'.$this->environment.'/*.yaml');
        $container->import('../config/{services}.yaml');
        $container->import('../config/{services}_'.$this->environment.'.yaml');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('../config/{routes}/'.$this->environment.'/*.yaml');
        $routes->import('../config/{routes}/*.yaml');
        $routes->import('../config/{routes}.yaml');
    }
}
