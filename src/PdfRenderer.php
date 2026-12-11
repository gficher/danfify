<?php

declare(strict_types=1);

namespace Danfify;

use Danfify\Exception\RenderException;
use Danfify\Exception\UnsupportedXmlException;
use NFePHP\DA\CTe\Dacte;
use NFePHP\DA\MDFe\Damdfe;
use NFePHP\DA\NFe\Danfce;
use NFePHP\DA\NFe\Danfe;
use NFePHP\DA\NFSe\Danfse;

final class PdfRenderer
{
    /**
     * @param null|\Closure(string, DocumentType): string $customRenderer
     */
    public function __construct(
        private readonly XmlDetector $detector = new XmlDetector(),
        private readonly ?\Closure $customRenderer = null,
    ) {
    }

    public function render(string $xml, ?DocumentType $expectedType = null): RenderResult
    {
        $cleaned = ltrim($xml, "\xEF\xBB\xBF");
        $detected = $this->detector->detect($cleaned);

        if ($expectedType !== null && $detected !== $expectedType) {
            throw new UnsupportedXmlException(sprintf(
                'Expected %s XML, but detected %s.',
                $expectedType->label(),
                $detected->label(),
            ));
        }

        try {
            $pdf = $this->customRenderer !== null
                ? ($this->customRenderer)($cleaned, $detected)
                : $this->renderWithSpedDa($cleaned, $detected);
        } catch (\Throwable $e) {
            if ($e instanceof RenderException) {
                throw $e;
            }
            throw new RenderException(
                sprintf('Failed to render %s PDF: %s', $detected->label(), $e->getMessage()),
                previous: $e,
            );
        }

        if ($pdf === '' || !str_starts_with($pdf, '%PDF-')) {
            throw new RenderException(
                sprintf('Renderer did not produce a valid PDF stream for %s.', $detected->label())
            );
        }

        return new RenderResult($pdf, $detected);
    }

    private function renderWithSpedDa(string $xml, DocumentType $type): string
    {
        // Suppress PHP 8.3+ deprecation notices emitted inside third-party vendor libraries
        // (e.g. tecnickcom/tc-lib-barcode QR encoder) so binary PDF output is never polluted.
        set_error_handler(static function (int $severity): bool {
            return $severity === E_DEPRECATED || $severity === E_USER_DEPRECATED;
        });

        try {
            $document = match ($type) {
                DocumentType::NFSe => new Danfse($xml),
                DocumentType::NFe => new Danfe($xml),
                DocumentType::NFCe => new Danfce($xml),
                DocumentType::CTe => new Dacte($xml),
                DocumentType::MDFe => new Damdfe($xml),
            };

            $output = $document->render();
        } finally {
            restore_error_handler();
        }

        if (!is_string($output)) {
            throw new RenderException('Renderer returned non-string PDF payload.');
        }

        return $output;
    }
}
