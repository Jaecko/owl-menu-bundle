<?php

namespace OwlConcept\MenuBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

class OwlMenuExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Set parameters
        $container->setParameter('owl_menu.css_class_prefix', $config['css_class_prefix']);
        $container->setParameter('owl_menu.collapse_storage', $config['collapse_storage']);
        $container->setParameter('owl_menu.active_detection', $config['active_detection']);
        $container->setParameter('owl_menu.icon_prefix', $config['icon_prefix']);

        // Load services
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        // Optional owl-settings integration
        if (
            $config['collapse_storage'] === 'settings'
            && class_exists('OwlConcept\\SettingsBundle\\Service\\SettingsService')
        ) {
            $menuServiceDef = $container->getDefinition('owl_menu.service');
            $menuServiceDef->addMethodCall('setSettingsService', [
                new Reference('OwlConcept\\SettingsBundle\\Service\\SettingsService'),
            ]);
        }
    }
}
