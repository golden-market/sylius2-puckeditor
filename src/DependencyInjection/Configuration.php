<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('golden_market_sylius_puck_editor');
        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('blocks')
                    ->info('Block type => Twig template. Added to the blocks of the plugin, or replaces one of them.')
                    ->useAttributeAsKey('type', false)
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
