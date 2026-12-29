<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use GoldenMarket\SyliusPuckEditorPlugin\Catalog\Catalog;
use GoldenMarket\SyliusPuckEditorPlugin\Content\EditConflictException;
use GoldenMarket\SyliusPuckEditorPlugin\Content\PageContent;
use GoldenMarket\SyliusPuckEditorPlugin\Twig\ContentExtension;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/** What the page editor and the block editor do the same way. */
abstract class AbstractEditorController
{
    public function __construct(
        protected readonly Environment $twig,
        protected readonly CsrfTokenManagerInterface $csrfTokenManager,
        protected readonly ContentExtension $renderer,
        protected readonly Catalog $catalog,
        protected readonly TranslatorInterface $translator,
    ) {
    }

    /** One block rendered by the shop: for the blocks showing products, which only Twig draws. */
    protected function renderOne(Request $request, string $localeCode): Response
    {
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

    protected function find(Request $request, string $localeCode): Response
    {
        $this->useLocale($request, $localeCode, $localeCode);
        $type = $request->query->getString('type');
        if (!\in_array($type, ['product', 'category', 'page'], true)) {
            throw new BadRequestHttpException('Unknown search type.');
        }

        return new JsonResponse(['results' => $this->catalog->search($type, $request->query->getString('q'))]);
    }

    /** The shop context reads the locale of the content being edited, not the one of the admin. */
    protected function useLocale(Request $request, string $localeCode, string $uiLocale): void
    {
        $request->attributes->set('_locale', $localeCode);
        $request->setLocale($uiLocale);
        if ($this->translator instanceof LocaleAwareInterface) {
            $this->translator->setLocale($uiLocale);
        }
    }

    /**
     * @param array<string, mixed>|null $content
     *
     * @return array<string, mixed>
     */
    protected static function forEditor(?array $content): array
    {
        $content ??= ['content' => []];
        // An empty PHP array would reach the editor as a list instead of an object.
        $content['root'] = (object) ($content['root'] ?? ['props' => (object) []]);
        unset($content['zones']);

        return $content;
    }

    /** @param \Closure(): int $save */
    protected function versioned(\Closure $save): JsonResponse
    {
        try {
            return new JsonResponse(['success' => true, 'version' => $save()]);
        } catch (EditConflictException) {
            return new JsonResponse(['error' => 'conflict'], Response::HTTP_CONFLICT);
        }
    }

    protected function assertToken(string $tokenId, string $token): void
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($tokenId, $token))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
    }

    /** @return array<string, mixed> */
    protected function content(string $json): array
    {
        try {
            return PageContent::fromJson($json);
        } catch (\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }
}
