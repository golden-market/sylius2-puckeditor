<?php

declare(strict_types=1);

use GoldenMarket\SyliusPuckEditorPlugin\Controller\MediaController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\PageEditorController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\PageTreeController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\ShopPageController;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\PageTranslationType;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\PageType;
use GoldenMarket\SyliusPuckEditorPlugin\Media\MediaLibrary;
use GoldenMarket\SyliusPuckEditorPlugin\Menu\AdminMenuListener;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\ContentExtension;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('golden_market_puck_editor.form.type.puck_page', PageType::class)
        ->args([
            '%golden_market_puck_editor.model.puck_page.class%',
            ['Default'],
            service('golden_market_puck_editor.repository.puck_page'),
        ])
        ->tag('form.type');

    $services->set('golden_market_puck_editor.form.type.puck_page_translation', PageTranslationType::class)
        ->args(['%golden_market_puck_editor.model.puck_page_translation.class%', ['Default']])
        ->tag('form.type');

    $services->set(PageTreeController::class)
        ->args([
            service('golden_market_puck_editor.repository.puck_page'),
            service('doctrine.orm.entity_manager'),
            service('twig'),
            service('security.csrf.token_manager'),
            service('router'),
        ])
        ->tag('controller.service_arguments');

    $services->set(PageEditorController::class)
        ->args([
            service('golden_market_puck_editor.repository.puck_page'),
            service('doctrine.orm.entity_manager'),
            service('twig'),
            service('security.csrf.token_manager'),
            service('router'),
        ])
        ->tag('controller.service_arguments');

    // Its directories and limit are set by the extension, from the configuration.
    $services->set('golden_market_puck_editor.media.library', MediaLibrary::class)
        ->args([[], 0]);

    $services->set(MediaController::class)
        ->args([
            service('golden_market_puck_editor.media.library'),
            service('security.csrf.token_manager'),
        ])
        ->tag('controller.service_arguments');

    $services->set(ShopPageController::class)
        ->args([
            service('golden_market_puck_editor.repository.puck_page'),
            service('sylius.context.channel'),
            service('sylius.context.locale'),
            service('twig'),
        ])
        ->tag('controller.service_arguments');

    // The templates are set by the extension, from the configuration.
    $services->set('golden_market_puck_editor.twig.content', ContentExtension::class)
        ->args([[]])
        ->tag('twig.extension');

    $services->set(AdminMenuListener::class)
        ->tag('kernel.event_listener', ['event' => 'sylius.menu.admin.main']);
};
