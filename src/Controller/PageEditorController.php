<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Content\PageContent;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageTranslationInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

/** The Puck editor of one translation of a page: screen, save and preview. */
final class PageEditorController
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Environment $twig,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function edit(Request $request, int $id, string $localeCode): Response
    {
        $translation = $this->translation($id, $localeCode);
        $parameters = ['id' => $id, 'localeCode' => $localeCode];
        $content = $translation->getContent() ?? ['content' => [], 'root' => ['props' => []]];
        // An empty PHP array would reach the editor as a list instead of an object.
        $content['root'] = (object) ($content['root'] ?? []);
        unset($content['zones']);

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig', [
            'data' => $content,
            'options' => [
                'title' => sprintf('%s (%s)', (string) $translation->getName(), $localeCode),
                'uiLocale' => $request->getLocale(),
                'saveUrl' => $this->urlGenerator->generate('golden_market_puck_editor_admin_puck_page_content_save', $parameters),
                'previewUrl' => $this->urlGenerator->generate('golden_market_puck_editor_admin_puck_page_content_preview', $parameters),
                'backUrl' => $this->urlGenerator->generate('golden_market_puck_editor_admin_puck_page_update', ['id' => $id]),
                'csrfToken' => $this->csrfTokenManager->getToken(self::tokenId($id))->getValue(),
                'mediaUrl' => $this->urlGenerator->generate('golden_market_puck_editor_admin_media_browse'),
                'mediaToken' => $this->csrfTokenManager->getToken(MediaController::TOKEN_ID)->getValue(),
            ],
        ]));
    }

    public function save(Request $request, int $id, string $localeCode): Response
    {
        $this->checkToken($id, (string) $request->headers->get('X-CSRF-Token'));
        $translation = $this->translation($id, $localeCode);
        $translation->setContent($this->content($request->getContent()));
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    /** The unsaved content, rendered by the template the shop uses. */
    public function preview(Request $request, int $id, string $localeCode): Response
    {
        $this->checkToken($id, (string) $request->request->get('_token'));
        $translation = clone $this->translation($id, $localeCode);
        $translation->setContent($this->content((string) $request->request->get('content')));

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/page/show.html.twig', [
            'translation' => $translation,
        ]));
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
