<?php

namespace Wexample\SymfonyRemoteRne\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteRne\Service\RneClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_rne');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('cache_dir')
                    ->defaultValue('%kernel.project_dir%/var/remote/rne')
                    ->info('Where the files downloaded are kept: out of the kernel\'s cache, which a deployment empties.')
                ->end()
                ->scalarNode('user_agent')
                    ->defaultValue('wexample-symfony-remote-rne/1.0')
                    ->info('Who asks. Name the app.')
                ->end()
                ->scalarNode('mayors_url')
                    ->defaultValue(RneClient::DEFAULT_MAYORS_URL)
                    ->info('The mayors\' file: data.gouv.fr\'s lasting address of the resource, sent on to its latest version.')
                ->end()
            ->end()
            ->append(ClientOptionsConfigHelper::createNode(timeout: 120, retries: 2, retryDelay: 5));

        return $treeBuilder;
    }
}
