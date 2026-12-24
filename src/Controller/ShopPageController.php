<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Twig\Environment;

/** A page in the shop: enabled, published in the current channel, found by its slug in the current locale. */
final class ShopPageController
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly Environment $twig,
    ) {
    }

    public function show(string $slug): Response
    {
        $localeCode = $this->localeContext->getLocaleCode();
        $page = $this->pageRepository->findOneForShop($slug, $localeCode, $this->channelContext->getChannel());
        if (null === $page) {
            throw new NotFoundHttpException();
        }

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/page/show.html.twig', [
            'translation' => $page->getTranslation($localeCode),
        ]));
    }
}
