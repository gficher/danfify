<?php

declare(strict_types=1);

namespace Danfify\Http;

final readonly class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public int $status,
        public array $headers,
        public string $body,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(int $status, array $payload): self
    {
        return new self(
            status: $status,
            headers: ['Content-Type' => 'application/json; charset=utf-8'],
            body: (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    public static function pdf(string $pdfBytes, string $documentType, string $filename): self
    {
        return new self(
            status: 200,
            headers: [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('inline; filename="%s"', $filename),
                'Content-Length' => (string) strlen($pdfBytes),
                'X-Danfify-Document-Type' => $documentType,
            ],
            body: $pdfBytes,
        );
    }
}
