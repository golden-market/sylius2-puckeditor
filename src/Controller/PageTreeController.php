<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;

/** The page tree of the admin, and the reordering of pages sharing a parent. */
final class PageTreeController
{
    public function __construct(
        private readonly PageRepository $pageRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Environment $twig,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function index(): Response
    {
        $children = [];
        foreach ($this->pageRepository->findAllOrdered() as $page) {
            $children[$page->getParent()?->getId() ?? 0][] = $page;
        }

        return new Response($this->twig->render('@GoldenMarketSyliusPuckEditorPlugin/admin/page/tree.html.twig', ['children' => $children]));
    }

    public function move(Request $request, int $id, string $direction): Response
    {
        $token = new CsrfToken('golden_market_puck_page_move_' . $id, (string) $request->request->get('_token'));
        if (!$this->csrfTokenManager->isTokenValid($token)) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }

        $page = $this->pageRepository->find($id);
        if (!$page instanceof PageInterface) {
            throw new NotFoundHttpException();
        }

        $siblings = array_values(array_filter(
            $this->pageRepository->findAllOrdered(),
            static fn (PageInterface $other): bool => $other->getParent() === $page->getParent(),
        ));
        $from = (int) array_search($page, $siblings, true);
        $to = 'up' === $direction ? $from - 1 : $from + 1;

        if (isset($siblings[$to])) {
            [$siblings[$from], $siblings[$to]] = [$siblings[$to], $siblings[$from]];
            foreach ($siblings as $position => $sibling) {
                $sibling->setPosition($position);
            }
            $this->entityManager->flush();
        }

        return new RedirectResponse($this->urlGenerator->generate('golden_market_puck_editor_admin_puck_page_tree'));
    }
}
