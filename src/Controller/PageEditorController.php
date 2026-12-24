<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use GoldenMarket\SyliusPuckEditorPlugin\Catalog\Catalog;
use GoldenMarket\SyliusPuckEditorPlugin\Content\ContentPublisher;
use GoldenMarket\SyliusPuckEditorPlugin\Content\EditConflictException;
use GoldenMarket\SyliusPuckEditorPlugin\Content\PageContent;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageRevision;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageTranslationInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\ContentExtension;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/** The Puck editor of one translation of a page: screen, save and preview. */
final class PageEditorController
{
    /** @param list<string> $colors */
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly Environment $twig,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly ContentPublisher $publisher,
        private readonly ContentExtension $renderer,
        private readonly Catalog $catalog,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly TranslatorInterface $translator,
        private readonly array $colors,
    ) {
    }

    public function edit(Request $request, int $id, string $localeCode): Response
    {
        $translation = $this->translation($id, $localeCode);
        $page = $translation->getTranslatable();
        \assert($page instanceof PageInterface);
        $this->useLocale($request, $localeCode, $uiLocale = $request->getLocale());

        $parameters = ['id' => $id, 'localeCode' => $localeCode];
        $url = fn (string $name, array $extra = []): string => $this->urlGenerator->generate('golden_market_puck_editor_admin_' . $name, $extra ?: $parameters);

        $locales = [];
        foreach ($page->getTranslations() as $other) {
            $locales[] = ['code' => (string) $other->getLocale(), 'url' => $url('puck_page_content_edit', ['id' => $id, 'localeCode' => $other->getLocale()])];
        }

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig', [
            'data' => self::forEditor($translation->getDraftContent() ?? $translation->getContent()),
            'options' => [
                'title' => (string) $translation->getName(),
                'locale' => $localeCode,
                'locales' => $locales,
                'uiLocale' => $uiLocale,
                'published' => null === $translation->getContent() ? null : self::forEditor($translation->getContent()),
                'version' => $translation->getDraftVersion(),
                'saveUrl' => $url('puck_page_content_save'),
                'publishUrl' => $url('puck_page_content_publish'),
                'previewUrl' => $url('puck_page_content_preview'),
                'blockUrl' => $url('puck_page_content_block'),
                'searchUrl' => $url('puck_page_content_search'),
                'revisionsUrl' => $url('puck_page_content_revisions'),
                'backUrl' => $url('puck_page_update', ['id' => $id]),
                'viewUrl' => $page->isEnabled() && null !== $translation->getContent() ? $this->viewUrl((string) $translation->getSlug()) : null,
                'csrfToken' => $this->csrfTokenManager->getToken(self::tokenId($id))->getValue(),
                'mediaUrl' => $this->urlGenerator->generate('golden_market_puck_editor_admin_media_browse'),
                'mediaToken' => $this->csrfTokenManager->getToken(MediaController::TOKEN_ID)->getValue(),
                'colors' => $this->colors,
            ],
        ]));
    }

    /** Saves the draft: the shop does not change. */
    public function save(Request $request, int $id, string $localeCode): Response
    {
        $this->checkToken($id, (string) $request->headers->get('X-CSRF-Token'));
        $translation = $this->translation($id, $localeCode);
        $content = $this->content($request->getContent());
        $version = (int) $request->headers->get('X-Draft-Version', '-1');

        return $this->versioned(fn (): int => $this->publisher->saveDraft($translation, $content, $version));
    }

    public function publish(Request $request, int $id, string $localeCode): Response
    {
        $this->checkToken($id, (string) $request->headers->get('X-CSRF-Token'));
        $translation = $this->translation($id, $localeCode);
        $content = $this->content($request->getContent());
        $version = (int) $request->headers->get('X-Draft-Version', '-1');
        $author = $this->tokenStorage->getToken()?->getUserIdentifier();

        return $this->versioned(fn (): int => $this->publisher->publish($translation, $content, $version, $author));
    }

    /** The published versions; with ?revision=ID, the content of one of them. */
    public function revisions(Request $request, int $id, string $localeCode): Response
    {
        $translation = $this->translation($id, $localeCode);
        if ($request->query->has('revision')) {
            $revision = $this->publisher->revision($translation, $request->query->getInt('revision'));
            if (null === $revision) {
                throw new NotFoundHttpException();
            }

            return new JsonResponse(['content' => self::forEditor($revision->getContent())]);
        }

        return new JsonResponse(['revisions' => array_map(static fn (PageRevision $revision): array => [
            'id' => $revision->getId(),
            'author' => $revision->getAuthor(),
            'createdAt' => $revision->getCreatedAt()->format(\DATE_ATOM),
        ], $this->publisher->revisions($translation))]);
    }

    /** The unsaved content, rendered by the template the shop uses. */
    public function preview(Request $request, int $id, string $localeCode): Response
    {
        $this->checkToken($id, (string) $request->request->get('_token'));
        $translation = clone $this->translation($id, $localeCode);
        $translation->setContent($this->content((string) $request->request->get('content')));
        $this->useLocale($request, $localeCode, $localeCode);

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/page/show.html.twig', [
            'translation' => $translation,
        ]));
    }

    /** One block rendered by the shop: for the blocks showing products, which only Twig draws. */
    public function block(Request $request, int $id, string $localeCode): Response
    {
        $this->checkToken($id, (string) $request->headers->get('X-CSRF-Token'));
        $this->translation($id, $localeCode);
        $block = json_decode($request->getContent(), true);
        if (!\is_array($block) || !\is_array($block['props'] ?? null)) {
            throw new BadRequestHttpException('This is not a block.');
        }
        $this->useLocale($request, $localeCode, $localeCode);

        return new JsonResponse([
            'html' => $this->renderer->render($this->twig, [$block]),
            'unavailable' => $this->catalog->unavailable($block['props']),
        ]);
    }

    public function search(Request $request, int $id, string $localeCode): Response
    {
        $this->translation($id, $localeCode);
        $this->useLocale($request, $localeCode, $localeCode);
        $type = $request->query->getString('type');
        if (!\in_array($type, ['product', 'category', 'page'], true)) {
            throw new BadRequestHttpException('Unknown search type.');
        }

        return new JsonResponse(['results' => $this->catalog->search($type, $request->query->getString('q'))]);
    }

    /** The shop context reads the locale of the page being edited, not the one of the admin. */
    private function useLocale(Request $request, string $localeCode, string $uiLocale): void
    {
        $request->attributes->set('_locale', $localeCode);
        $request->setLocale($uiLocale);
        if ($this->translator instanceof LocaleAwareInterface) {
            $this->translator->setLocale($uiLocale);
        }
    }

    private function viewUrl(string $slug): string
    {
        return $this->catalog->url('golden_market_puck_editor_shop_page_show', $slug);
    }

    /**
     * @param array<string, mixed>|null $content
     *
     * @return array<string, mixed>
     */
    private static function forEditor(?array $content): array
    {
        $content ??= ['content' => []];
        // An empty PHP array would reach the editor as a list instead of an object.
        $content['root'] = (object) ($content['root'] ?? ['props' => (object) []]);
        unset($content['zones']);

        return $content;
    }

    /** @param \Closure(): int $save */
    private function versioned(\Closure $save): JsonResponse
    {
        try {
            return new JsonResponse(['success' => true, 'version' => $save()]);
        } catch (EditConflictException) {
            return new JsonResponse(['error' => 'conflict'], Response::HTTP_CONFLICT);
        }
    }

    private static function tokenId(int $id): string
    {
        return 'golden_market_puck_page_content_' . $id;
    }

    private function checkToken(int $id, string $token): void
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::tokenId($id), $token))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
    }

    /** @return array<string, mixed> */
    private function content(string $json): array
    {
        try {
            return PageContent::fromJson($json);
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }

    private function translation(int $id, string $localeCode): PageTranslationInterface
    {
        $page = $this->pageRepository->find($id);
        $translation = $page instanceof PageInterface ? $page->getTranslations()->get($localeCode) : null;
        if (!$translation instanceof PageTranslationInterface) {
            throw new NotFoundHttpException();
        }

        return $translation;
    }
}
