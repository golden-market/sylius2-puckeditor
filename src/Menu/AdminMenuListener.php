<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Menu;

use Sylius\Bundle\UiBundle\Menu\Event\MenuBuilderEvent;

final class AdminMenuListener
{
    public function __invoke(MenuBuilderEvent $event): void
    {
        $content = $event->getMenu()
            ->addChild('golden_market_puck_editor')
            ->setLabel('golden_market_puck_editor.ui.content')
            ->setLabelAttribute('icon', 'tabler:file-text');

        $content->addChild('golden_market_puck_pages', ['route' => 'golden_market_puck_editor_admin_puck_page_index'])
            ->setLabel('golden_market_puck_editor.ui.puck_pages');
        $content->addChild('golden_market_puck_page_tree', ['route' => 'golden_market_puck_editor_admin_puck_page_tree'])
            ->setLabel('golden_market_puck_editor.ui.page_tree');
    }
}
