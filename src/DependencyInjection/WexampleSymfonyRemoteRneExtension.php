<?php

namespace Wexample\SymfonyRemoteRne\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteRne\Service\RneClient;

class WexampleSymfonyRemoteRneExtension extends AbstractWexampleSymfonyExtension
{
    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);

        foreach (['cache_dir', 'user_agent', 'mayors_url'] as $key) {
            $container->setParameter('wexample_symfony_remote_rne.'.$key, $config[$key]);
        }

        $this->loadConfig(
            __DIR__,
            $container
        );

        $container->getDefinition(RneClient::class)
            ->setArgument('$options', ClientOptionsConfigHelper::createDefinition($config['options']));
    }
}
