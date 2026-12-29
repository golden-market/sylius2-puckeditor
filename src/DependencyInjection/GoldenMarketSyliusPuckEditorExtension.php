<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\DependencyInjection;

use GoldenMarket\SyliusPuckEditorPlugin\Controller\BlockEditorController;
use GoldenMarket\SyliusPuckEditorPlugin\Controller\PageEditorController;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\Block;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\BlockInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\Page;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageTranslation;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageTranslationInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\BlockType;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\PageTranslationType;
use GoldenMarket\SyliusPuckEditorPlugin\Form\Type\PageType;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\BlockRepository;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Sylius\Bundle\CoreBundle\DependencyInjection\PrependDoctrineMigrationsTrait;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class GoldenMarketSyliusPuckEditorExtension extends Extension implements PrependExtensionInterface
{
    use PrependDoctrineMigrationsTrait;

    /** Block type => template of templates/shop/block */
    private const BLOCKS = [
        'Heading' => 'heading', 'TextBlock' => 'text_block', 'Image' => 'image', 'Grid' => 'grid', 'Spacer' => 'spacer',
        'Hero' => 'hero', 'Button' => 'button', 'Reassurance' => 'reassurance', 'Faq' => 'faq', 'Logos' => 'logos',
        'PromoBanner' => 'promo_banner', 'Downloads' => 'downloads', 'DataTable' => 'data_table', 'ProductTable' => 'product_table', 'Video' => 'video',
        'ProductGrid' => 'product_grid', 'FeaturedProduct' => 'featured_product', 'CategoryTiles' => 'category_tiles',
        'Comparison' => 'comparison', 'ShoppableImage' => 'shoppable_image',
        'SectionIntro' => 'section_intro', 'NumberedSection' => 'numbered_section', 'NameColumns' => 'name_columns',
        'SharedBlock' => 'shared_block',
    ];

    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.php');

        /** @var array{blocks: array<string, string>, colors: list<string>, block_slots: array<string, string>, media: array{max_upload_size: int, directories: array<string, array{label: string|null, path: string, url: string, writable: bool, type: string, flat: bool}>}} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);
        $templates = [];
        foreach (self::BLOCKS as $type => $name) {
            $templates[$type] = sprintf('@GoldenMarketSyliusPuckEditorPlugin/shop/block/%s.html.twig', $name);
        }
        $container->getDefinition('golden_market_puck_editor.twig.content')->setArgument(0, array_merge($templates, $config['blocks']));

        $container->getDefinition(PageEditorController::class)->replaceArgument(9, array_values($config['colors']));
        $container->getDefinition(BlockEditorController::class)->replaceArgument(10, array_values($config['colors']));
        $container->getDefinition('golden_market_puck_editor.twig.block_admin')->setArgument(1, $config['block_slots']);

        $directories = $config['media']['directories'] ?: ['uploads' => [
            'label' => null,
            'path' => '%kernel.project_dir%/public/media/puck',
            'url' => '/media/puck',
            'writable' => true,
            'type' => 'images',
            'flat' => false,
        ]];
        foreach ($directories as $name => $directory) {
            $directories[$name]['label'] = $directory['label'] ?? (string) $name;
        }
        $container->getDefinition('golden_market_puck_editor.media.library')
            ->setArgument(0, $directories)
            ->setArgument(1, $config['media']['max_upload_size']);
    }

    public function prepend(ContainerBuilder $container): void
    {
        $this->prependDoctrineMigrations($container);

        $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => ['GoldenMarketSyliusPuckEditorPlugin' => [
            'is_bundle' => false,
            'type' => 'attribute',
            'dir' => \dirname(__DIR__) . '/Entity',
            'prefix' => 'GoldenMarket\SyliusPuckEditorPlugin\Entity',
        ]]]]);

        // A shop overrides a class by setting it again in its own sylius_resource configuration.
        $container->prependExtensionConfig('sylius_resource', ['resources' => ['golden_market_puck_editor.puck_page' => [
            'classes' => [
                'model' => Page::class,
                'interface' => PageInterface::class,
                'repository' => PageRepository::class,
                'form' => PageType::class,
            ],
            'translation' => ['classes' => [
                'model' => PageTranslation::class,
                'interface' => PageTranslationInterface::class,
                'form' => PageTranslationType::class,
            ]],
        ]]]);

        $container->prependExtensionConfig('sylius_resource', ['resources' => ['golden_market_puck_editor.puck_block' => [
            'classes' => [
                'model' => Block::class,
                'interface' => BlockInterface::class,
                'repository' => BlockRepository::class,
                'form' => BlockType::class,
            ],
        ]]]);
    }

    protected function getMigrationsNamespace(): string
    {
        return 'GoldenMarket\SyliusPuckEditorPlugin\Migrations';
    }

    protected function getMigrationsDirectory(): string
    {
        return '@GoldenMarketSyliusPuckEditorPlugin/src/Migrations';
    }

    /** @return list<string> */
    protected function getNamespacesOfMigrationsExecutedBefore(): array
    {
        return ['Sylius\Bundle\CoreBundle\Migrations'];
    }
}
