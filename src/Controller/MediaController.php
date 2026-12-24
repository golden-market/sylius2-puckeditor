<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use GoldenMarket\SyliusPuckEditorPlugin\Media\MediaException;
use GoldenMarket\SyliusPuckEditorPlugin\Media\MediaLibrary;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** The JSON behind the image picker of the editor. */
final class MediaController
{
    public const TOKEN_ID = 'golden_market_puck_media';

    public function __construct(
        private readonly MediaLibrary $library,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function browse(Request $request): Response
    {
        return $this->respond(fn (): array => $this->library->browse(
            $request->query->getString('directory'),
            $request->query->getString('folder'),
            $request->query->getString('q'),
            $request->query->getInt('page', 1),
        ));
    }

    public function upload(Request $request): Response
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::TOKEN_ID, (string) $request->headers->get('X-CSRF-Token')))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }

        $file = $request->files->get('file');

        return $this->respond(fn (): array => ['file' => $this->library->upload(
            $request->request->getString('directory'),
            $request->request->getString('folder'),
            $file instanceof UploadedFile ? $file : null,
        )]);
    }

    /** @param callable(): array<string, mixed> $action */
    private function respond(callable $action): JsonResponse
    {
        try {
            return new JsonResponse($action());
        } catch (MediaException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
