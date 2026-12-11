<?php

declare(strict_types=1);

namespace Danfify\Tests\Unit;

use Danfify\DocumentType;
use Danfify\Exception\UnsupportedXmlException;
use Danfify\PdfRenderer;
use PHPUnit\Framework\TestCase;

final class PdfRendererTest extends TestCase
{
    private PdfRenderer $renderer;

    protected function setUp(): void
    {
        $this->renderer = new PdfRenderer();
    }

    public function testRendersNationalNfseToValidPdf(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfse_nacional.xml');

        $result = $this->renderer->render($xml);

        self::assertSame(DocumentType::NFSe, $result->type);
        self::assertStringStartsWith('%PDF-', $result->pdf);
        self::assertGreaterThan(1000, strlen($result->pdf));
    }

    public function testRendersNfeToValidPdf(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfe.xml');

        $result = $this->renderer->render($xml, DocumentType::NFe);

        self::assertSame(DocumentType::NFe, $result->type);
        self::assertStringStartsWith('%PDF-', $result->pdf);
        self::assertGreaterThan(1000, strlen($result->pdf));
    }

    public function testRejectsMismatchedExpectedType(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfe.xml');

        $this->expectException(UnsupportedXmlException::class);
        $this->renderer->render($xml, DocumentType::NFSe);
    }
}
