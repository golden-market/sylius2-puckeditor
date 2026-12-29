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
                ->arrayNode('block_slots')
                    ->info('Block code => where the shop shows it (a translation key or a text), listed in the block form.')
                    ->useAttributeAsKey('code', false)
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
                ->arrayNode('colors')
                    ->info('Swatches offered by the colour fields: the colours of the theme of the shop.')
                    ->defaultValue(['#212529', '#6c757d', '#ffffff', '#f8f9fa', '#0d6efd', '#198754', '#dc3545', '#ffc107'])
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
                ->arrayNode('media')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('max_upload_size')
                            ->info('In bytes. PHP upload_max_filesize and post_max_size also apply.')
                            ->min(1)
                            ->defaultValue(5_000_000)
                        ->end()
                        ->arrayNode('directories')
                            ->info('What the image picker shows. Without any, public/media/puck is used for uploads.')
                            ->useAttributeAsKey('name', false)
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('label')->defaultNull()->end()
                                    ->scalarNode('path')->isRequired()->cannotBeEmpty()->end()
                                    ->scalarNode('url')->info('Public address of that path')->isRequired()->cannotBeEmpty()->end()
                                    ->booleanNode('writable')->info('Allows uploads')->defaultFalse()->end()
                                    ->booleanNode('flat')->info('Shows the files of every sub-folder together, without the folders')->defaultFalse()->end()
                                    ->enumNode('type')->info('Images for the image fields, documents for the Downloads block')->values(['images', 'documents'])->defaultValue('images')->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
