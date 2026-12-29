<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Menu;

use Sylius\Bundle\UiBundle\Menu\Event\MenuBuilderEvent;

final class AdminMenuListener
{
    public function __invoke(MenuBuilderEvent $event): void
    {
        $menu = $event->getMenu();
        $content = $menu
            ->addChild('golden_market_puck_editor')
            ->setLabel('golden_market_puck_editor.ui.content')
            ->setLabelAttribute('icon', 'tabler:file-text');

        $content->addChild('golden_market_puck_pages', ['route' => 'golden_market_puck_editor_admin_puck_page_index'])
            ->setLabel('golden_market_puck_editor.ui.puck_pages');
        $content->addChild('golden_market_puck_page_tree', ['route' => 'golden_market_puck_editor_admin_puck_page_tree'])
            ->setLabel('golden_market_puck_editor.ui.page_tree');

        $content->addChild('golden_market_puck_blocks', ['route' => 'golden_market_puck_editor_admin_puck_block_index'])
            ->setLabel('golden_market_puck_editor.ui.puck_blocks');

        // Sylius puts the sections of plugins at the very bottom: move this one under the catalogue.
        $names = array_values(array_diff(array_keys($menu->getChildren()), ['golden_market_puck_editor']));
        $catalog = array_search('catalog', $names, true);
        if (false !== $catalog) {
            array_splice($names, $catalog + 1, 0, ['golden_market_puck_editor']);
            $menu->reorderChildren($names);
        }
    }
}
