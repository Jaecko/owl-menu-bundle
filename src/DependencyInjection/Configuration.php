<?php

namespace OwlConcept\MenuBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('owl_menu');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('css_class_prefix')
                    ->defaultValue('owl-menu')
                    ->info('CSS class prefix for BEM naming (e.g. owl-menu → owl-menu__item)')
                ->end()
                ->enumNode('collapse_storage')
                    ->values(['localStorage', 'settings'])
                    ->defaultValue('localStorage')
                    ->info('Where to persist sidebar collapsed state: localStorage (client) or settings (owl-settings-bundle)')
                ->end()
                ->enumNode('active_detection')
                    ->values(['auto', 'manual'])
                    ->defaultValue('auto')
                    ->info('Active item detection mode: auto (match current URL) or manual (set via setActiveItem)')
                ->end()
                ->scalarNode('icon_prefix')
                    ->defaultValue('bi bi-')
                    ->info('CSS class prefix for icons (e.g. "bi bi-" for Bootstrap Icons, "fa fa-" for FontAwesome)')
                ->end()
            ->end();

        return $treeBuilder;
    }
}
