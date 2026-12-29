<?php

declare(strict_types=1);

use GoldenMarket\SyliusPuckEditorPlugin\Catalog\Catalog;
use GoldenMarket\SyliusPuckEditorPlugin\Content\ContentPublisher;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\BlockEditorController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\MediaController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\PageEditorController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\PageTreeController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\ShopPageController;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\BlockType;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\PageTranslationType;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\PageType;
use GoldenMarket\SyliusPuckEditorPlugin\Media\AltTexts;
use GoldenMarket\SyliusPuckEditorPlugin\Media\MediaLibrary;
use GoldenMarket\SyliusPuckEditorPlugin\Media\Thumbnailer;
use GoldenMarket\SyliusPuckEditorPlugin\Menu\AdminMenuListener;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\BlockAdminExtension;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\BlockExtension;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\CatalogExtension;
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

    $services->set('golden_market_puck_editor.content.publisher', ContentPublisher::class)
        ->args([service('doctrine.orm.entity_manager')]);

    $services->set('golden_market_puck_editor.catalog', Catalog::class)
        ->args([
            service('sylius.repository.product'),
            service('sylius.repository.taxon'),
            service('golden_market_puck_editor.repository.puck_page'),
            service('sylius.context.channel'),
            service('sylius.context.locale'),
            service('router'),
        ]);

    $services->set('golden_market_puck_editor.twig.catalog', CatalogExtension::class)
        ->args([service('golden_market_puck_editor.catalog')])
        ->tag('twig.extension');

    // The last argument, the colours of the theme, is set by the extension.
    $services->set(PageEditorController::class)
        ->args([
            service('golden_market_puck_editor.repository.puck_page'),
            service('twig'),
            service('security.csrf.token_manager'),
            service('router'),
            service('golden_market_puck_editor.content.publisher'),
            service('golden_market_puck_editor.twig.content'),
            service('golden_market_puck_editor.catalog'),
            service('security.token_storage'),
            service('translator'),
            [],
            service('golden_market_puck_editor.repository.puck_block'),
        ])
        ->tag('controller.service_arguments');

    // The last argument, the colours of the theme, is set by the extension.
    $services->set(BlockEditorController::class)
        ->args([
            service('golden_market_puck_editor.repository.puck_block'),
            service('sylius.repository.locale'),
            service('doctrine.orm.entity_manager'),
            service('golden_market_puck_editor.content.publisher'),
            service('router'),
            service('twig'),
            service('security.csrf.token_manager'),
            service('golden_market_puck_editor.twig.content'),
            service('golden_market_puck_editor.catalog'),
            service('translator'),
            [],
        ])
        ->tag('controller.service_arguments');

    $services->set('golden_market_puck_editor.form.type.puck_block', BlockType::class)
        ->args(['%golden_market_puck_editor.model.puck_block.class%', ['Default']])
        ->tag('form.type');

    $services->set('golden_market_puck_editor.twig.block', BlockExtension::class)
        ->args([
            service('golden_market_puck_editor.repository.puck_block'),
            service('sylius.context.channel'),
            service('sylius.context.locale'),
            service('golden_market_puck_editor.twig.content'),
        ])
        ->tag('twig.extension');

    // The last argument, the places of the shop, is set by the extension.
    $services->set('golden_market_puck_editor.twig.block_admin', BlockAdminExtension::class)
        ->args([service('sylius.repository.locale'), []])
        ->tag('twig.extension');

    // Its directories and limit are set by the extension, from the configuration.
    $services->set('golden_market_puck_editor.media.library', MediaLibrary::class)
        ->args([[], 0]);

    $services->set('golden_market_puck_editor.media.alt_texts', AltTexts::class)
        ->args([service('doctrine.orm.entity_manager')]);

    $services->set('golden_market_puck_editor.media.thumbnailer', Thumbnailer::class)
        ->args(['%kernel.cache_dir%/puck_thumbnails']);

    $services->set(MediaController::class)
        ->args([
            service('golden_market_puck_editor.media.library'),
            service('security.csrf.token_manager'),
            service('golden_market_puck_editor.media.alt_texts'),
            service('golden_market_puck_editor.media.thumbnailer'),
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
