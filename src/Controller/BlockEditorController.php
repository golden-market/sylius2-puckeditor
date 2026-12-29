<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Catalog\Catalog;
use GoldenMarket\SyliusPuckEditorPlugin\Content\ContentPublisher;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\BlockContent;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\BlockInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\BlockRepository;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\ContentExtension;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/** The Puck editor of one language of a block: screen, save, publish and preview. */
final class BlockEditorController extends AbstractEditorController
{
    /**
     * @param RepositoryInterface<\Sylius\Component\Locale\Model\LocaleInterface> $localeRepository
     * @param list<string> $colors
     */
    public function __construct(
        private readonly BlockRepository $blockRepository,
        private readonly RepositoryInterface $localeRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ContentPublisher $publisher,
        private readonly UrlGeneratorInterface $urlGenerator,
        Environment $twig,
        CsrfTokenManagerInterface $csrfTokenManager,
        ContentExtension $renderer,
        Catalog $catalog,
        TranslatorInterface $translator,
        private readonly array $colors,
    ) {
        parent::__construct($twig, $csrfTokenManager, $renderer, $catalog, $translator);
    }

    public function edit(Request $request, int $id, string $localeCode): Response
    {
        $block = $this->requireBlock($id, $localeCode);
        $content = $block->getContentFor($localeCode);
        $this->useLocale($request, $localeCode, $uiLocale = $request->getLocale());

        $parameters = ['id' => $id, 'localeCode' => $localeCode];
        $url = fn (string $name, array $extra = []): string => $this->urlGenerator->generate('golden_market_puck_editor_admin_' . $name, $extra ?: $parameters);

        $locales = [];
        foreach ($this->localeRepository->findAll() as $locale) {
            $locales[] = ['code' => (string) $locale->getCode(), 'url' => $url('puck_block_content_edit', ['id' => $id, 'localeCode' => $locale->getCode()])];
        }

        // A block cannot hold itself.
        $sharedBlocks = $this->blockRepository->namesByCode();
        unset($sharedBlocks[(string) $block->getCode()]);

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig', [
            'data' => self::forEditor($content?->getDraftContent() ?? $content?->getContent()),
            'options' => [
                'title' => (string) $block->getName(),
                'locale' => $localeCode,
                'locales' => $locales,
                'uiLocale' => $uiLocale,
                'published' => null === $content?->getContent() ? null : self::forEditor($content->getContent()),
                'version' => $content?->getDraftVersion() ?? 0,
                'saveUrl' => $url('puck_block_content_save'),
                'publishUrl' => $url('puck_block_content_publish'),
                'previewUrl' => $url('puck_block_content_preview'),
                'blockUrl' => $url('puck_block_content_block'),
                'searchUrl' => $url('puck_block_content_search'),
                // A block has no history and no page templates.
                'revisionsUrl' => null,
                'templates' => false,
                'backUrl' => $url('puck_block_update', ['id' => $id]),
                'viewUrl' => null,
                'csrfToken' => $this->csrfTokenManager->getToken(self::tokenId($id))->getValue(),
                'mediaUrl' => $this->urlGenerator->generate('golden_market_puck_editor_admin_media_browse'),
                'mediaToken' => $this->csrfTokenManager->getToken(MediaController::TOKEN_ID)->getValue(),
                'colors' => $this->colors,
                'sharedBlocks' => $sharedBlocks,
            ],
        ]));
    }

    public function save(Request $request, int $id, string $localeCode): Response
    {
        $this->assertToken(self::tokenId($id), (string) $request->headers->get('X-CSRF-Token'));
        $data = $this->content($request->getContent());
        $version = (int) $request->headers->get('X-Draft-Version', '-1');
        $content = $this->contentToWrite($id, $localeCode);

        return $this->versioned(fn (): int => $this->publisher->saveDraft($content, $data, $version));
    }

    public function publish(Request $request, int $id, string $localeCode): Response
    {
        $this->assertToken(self::tokenId($id), (string) $request->headers->get('X-CSRF-Token'));
        $data = $this->content($request->getContent());
        $version = (int) $request->headers->get('X-Draft-Version', '-1');
        $content = $this->contentToWrite($id, $localeCode);

        return $this->versioned(fn (): int => $this->publisher->publish($content, $data, $version, null));
    }

    /** The unsaved content on an otherwise empty page of the shop. */
    public function preview(Request $request, int $id, string $localeCode): Response
    {
        $this->assertToken(self::tokenId($id), (string) $request->request->get('_token'));
        $block = $this->requireBlock($id, $localeCode);
        $content = $this->content((string) $request->request->get('content'));
        $this->useLocale($request, $localeCode, $localeCode);

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/block_preview.html.twig', [
            'name' => $block->getName(),
            'content' => $content,
        ]));
    }

    public function block(Request $request, int $id, string $localeCode): Response
    {
        $this->assertToken(self::tokenId($id), (string) $request->headers->get('X-CSRF-Token'));
        $this->requireBlock($id, $localeCode);

        return $this->renderOne($request, $localeCode);
    }

    public function search(Request $request, int $id, string $localeCode): Response
    {
        $this->requireBlock($id, $localeCode);

        return $this->find($request, $localeCode);
    }

    private static function tokenId(int $id): string
    {
        return 'golden_market_puck_block_content_' . $id;
    }

    /** The block, when both it and the language exist. */
    private function requireBlock(int $id, string $localeCode): BlockInterface
    {
        $block = $this->blockRepository->find($id);
        if (!$block instanceof BlockInterface || null === $this->localeRepository->findOneBy(['code' => $localeCode])) {
            throw new NotFoundHttpException();
        }

        return $block;
    }

    private function contentToWrite(int $id, string $localeCode): BlockContent
    {
        $block = $this->requireBlock($id, $localeCode);
        $content = $block->getContentFor($localeCode);
        if (null === $content) {
            \assert($block instanceof \GoldenMarket\SyliusPuckEditorPlugin\Entity\Block);
            $content = new BlockContent($block, $localeCode);
            $this->entityManager->persist($content);
            $this->entityManager->flush();
            $block->getContents()->set($localeCode, $content);
        }

        return $content;
    }
}
