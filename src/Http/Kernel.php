<?php

declare(strict_types=1);

namespace Danfify\Http;

use Composer\InstalledVersions;
use Danfify\DocumentType;
use Danfify\Exception\InvalidXmlException;
use Danfify\Exception\RenderException;
use Danfify\Exception\UnsupportedXmlException;
use Danfify\PdfRenderer;

final class Kernel
{
    public const DEFAULT_MAX_BODY_BYTES = 10_485_760; // 10 MiB

    public function __construct(
        private readonly PdfRenderer $renderer = new PdfRenderer(),
        private readonly int $maxBodyBytes = self::DEFAULT_MAX_BODY_BYTES,
    ) {
    }

    public function handle(string $method, string $path, string $body): Response
    {
        $method = strtoupper($method);
        $cleanPath = '/' . trim((string) parse_url($path, PHP_URL_PATH), '/');

        if ($cleanPath === '/health') {
            if ($method !== 'GET' && $method !== 'HEAD') {
                return Response::json(405, ['error' => 'Method not allowed. Use GET /health.']);
            }

            $response = Response::json(200, [
                'status' => 'ok',
                'service' => 'danfify',
                'sped_da_version' => $this->spedDaVersion(),
            ]);

            return $method === 'HEAD'
                ? new Response($response->status, $response->headers, '')
                : $response;
        }

        $expectedType = null;
        if ($cleanPath !== '/pdf') {
            $expectedType = DocumentType::fromEndpoint($cleanPath);
            if ($expectedType === null) {
                return Response::json(404, [
                    'error' => 'Not found.',
                    'endpoints' => ['GET /health', 'POST /pdf', 'POST /danfse', 'POST /danfe', 'POST /danfce', 'POST /dacte', 'POST /damdfe'],
                ]);
            }
        }

        if ($method !== 'POST') {
            return Response::json(405, ['error' => sprintf('Method not allowed. Use POST %s.', $cleanPath)]);
        }

        if (strlen($body) > $this->maxBodyBytes) {
            return Response::json(413, [
                'error' => sprintf('XML payload exceeds maximum allowed size of %d bytes.', $this->maxBodyBytes),
            ]);
        }

        try {
            $result = $this->renderer->render($body, $expectedType);
            return Response::pdf(
                pdfBytes: $result->pdf,
                documentType: $result->type->value,
                filename: $result->type->value . '.pdf',
            );
        } catch (InvalidXmlException $e) {
            return Response::json(400, [
                'error' => 'invalid_xml',
                'message' => $e->getMessage(),
            ]);
        } catch (UnsupportedXmlException $e) {
            return Response::json(422, [
                'error' => 'unsupported_xml',
                'message' => $e->getMessage(),
            ]);
        } catch (RenderException $e) {
            return Response::json(500, [
                'error' => 'render_failed',
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function spedDaVersion(): string
    {
        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('nfephp-org/sped-da')) {
            return InstalledVersions::getPrettyVersion('nfephp-org/sped-da') ?? 'unknown';
        }

        return 'unknown';
    }
}
