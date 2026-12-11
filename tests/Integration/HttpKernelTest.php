<?php

declare(strict_types=1);

namespace Danfify\Tests\Integration;

use Danfify\Http\Kernel;
use Danfify\PdfRenderer;
use PHPUnit\Framework\TestCase;

final class HttpKernelTest extends TestCase
{
    private Kernel $kernel;

    protected function setUp(): void
    {
        $this->kernel = new Kernel(new PdfRenderer());
    }

    public function testHealthEndpointReturnsOk(): void
    {
        $response = $this->kernel->handle('GET', '/health', '');

        self::assertSame(200, $response->status);
        $json = json_decode($response->body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('ok', $json['status']);
        self::assertSame('danfify', $json['service']);
        self::assertNotEmpty($json['sped_da_version']);
    }

    public function testPostPdfAutoDetectsAndReturnsDanfse(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfse_nacional.xml');

        $response = $this->kernel->handle('POST', '/pdf', $xml);

        self::assertSame(200, $response->status);
        self::assertSame('application/pdf', $response->headers['Content-Type']);
        self::assertSame('danfse', $response->headers['X-Danfify-Document-Type']);
        self::assertStringStartsWith('%PDF-', $response->body);
    }

    public function testPostDanfseReturnsPdf(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfse_nacional.xml');

        $response = $this->kernel->handle('POST', '/danfse', $xml);

        self::assertSame(200, $response->status);
        self::assertStringStartsWith('%PDF-', $response->body);
    }

    public function testPostDanfseWithNfeReturns422(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfe.xml');

        $response = $this->kernel->handle('POST', '/danfse', $xml);

        self::assertSame(422, $response->status);
        $json = json_decode($response->body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('unsupported_xml', $json['error']);
    }

    public function testLegacyMunicipalXmlReturns422(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfse_municipal_legacy.xml');

        $response = $this->kernel->handle('POST', '/pdf', $xml);

        self::assertSame(422, $response->status);
        $json = json_decode($response->body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('unsupported_xml', $json['error']);
    }

    public function testMalformedXmlReturns400(): void
    {
        $response = $this->kernel->handle('POST', '/pdf', '<broken');

        self::assertSame(400, $response->status);
        $json = json_decode($response->body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('invalid_xml', $json['error']);
    }

    public function testOversizedBodyReturns413(): void
    {
        $smallKernel = new Kernel(new PdfRenderer(), maxBodyBytes: 10);

        $response = $smallKernel->handle('POST', '/pdf', str_repeat('a', 11));

        self::assertSame(413, $response->status);
    }

    public function testGetOnPdfReturns405(): void
    {
        $response = $this->kernel->handle('GET', '/pdf', '');

        self::assertSame(405, $response->status);
    }

    public function testUnknownRouteReturns404(): void
    {
        $response = $this->kernel->handle('POST', '/does-not-exist', '<a/>');

        self::assertSame(404, $response->status);
    }
}
