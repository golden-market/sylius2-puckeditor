<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Controller;

use GoldenMarket\SyliusPuckEditorPlugin\Media\AltTexts;
use GoldenMarket\SyliusPuckEditorPlugin\Media\MediaException;
use GoldenMarket\SyliusPuckEditorPlugin\Media\MediaLibrary;
use GoldenMarket\SyliusPuckEditorPlugin\Media\Thumbnailer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** The JSON behind the image picker of the editor. */
final class MediaController
{
    public const TOKEN_ID = 'golden_market_puck_media';

    public function __construct(
        private readonly MediaLibrary $library,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly AltTexts $altTexts,
        private readonly Thumbnailer $thumbnailer,
    ) {
    }

    public function browse(Request $request): Response
    {
        return $this->respond(function () use ($request): array {
            $listing = $this->library->browse(
                $request->query->getString('directory'),
                $request->query->getString('folder'),
                $request->query->getString('q'),
                $request->query->getInt('page', 1),
                MediaLibrary::DOCUMENTS === $request->query->getString('type') ? MediaLibrary::DOCUMENTS : MediaLibrary::IMAGES,
            );
            $alts = $this->altTexts->find(array_column($listing['files'], 'url'), $request->query->getString('locale'));
            foreach ($listing['files'] as $index => $file) {
                $listing['files'][$index]['alt'] = $alts[$file['url']] ?? '';
            }

            return $listing;
        });
    }

    public function upload(Request $request): Response
    {
        $this->checkToken($request);

        $file = $request->files->get('file');

        return $this->respond(fn (): array => ['file' => $this->library->upload(
            $request->request->getString('directory'),
            $request->request->getString('folder'),
            $file instanceof UploadedFile ? $file : null,
        ) + ['alt' => '']]);
    }

    /** The alternative text of an image, in one language. Read only directories accept it too: the file is not touched. */
    public function alt(Request $request): Response
    {
        $this->checkToken($request);

        return $this->respond(function () use ($request): array {
            $image = $this->library->find($request->request->getString('directory'), $request->request->getString('path'));

            return ['alt' => $this->altTexts->save($image['url'], $request->request->getString('locale'), $request->request->getString('alt'))];
        });
    }

    public function thumbnail(Request $request): Response
    {
        try {
            $image = $this->library->find($request->query->getString('directory'), $request->query->getString('path'));
        } catch (MediaException $exception) {
            throw new NotFoundHttpException($exception->getMessage(), $exception);
        }

        // Without a thumbnail (format GD cannot read, huge image), the original is sent.
        $response = new BinaryFileResponse($this->thumbnailer->thumbnail($image['file']) ?? $image['file']);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function checkToken(Request $request): void
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::TOKEN_ID, (string) $request->headers->get('X-CSRF-Token')))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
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
