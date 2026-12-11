<?php

declare(strict_types=1);

namespace Danfify\Tests\Unit;

use Danfify\DocumentType;
use Danfify\Exception\InvalidXmlException;
use Danfify\Exception\UnsupportedXmlException;
use Danfify\XmlDetector;
use PHPUnit\Framework\TestCase;

final class XmlDetectorTest extends TestCase
{
    private XmlDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new XmlDetector();
    }

    public function testDetectsNationalNfse(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfse_nacional.xml');
        self::assertSame(DocumentType::NFSe, $this->detector->detect($xml));
    }

    public function testDetectsNfeModel55(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfe.xml');
        self::assertSame(DocumentType::NFe, $this->detector->detect($xml));
    }

    public function testDetectsNfceModel65(): void
    {
        $xml = '<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe"><NFe><infNFe><ide><mod>65</mod></ide></infNFe></NFe></nfeProc>';
        self::assertSame(DocumentType::NFCe, $this->detector->detect($xml));
    }

    public function testDetectsCte(): void
    {
        $xml = '<cteProc xmlns="http://www.portalfiscal.inf.br/cte"><CTe><infCte /></CTe></cteProc>';
        self::assertSame(DocumentType::CTe, $this->detector->detect($xml));
    }

    public function testDetectsMdfe(): void
    {
        $xml = '<mdfeProc xmlns="http://www.portalfiscal.inf.br/mdfe"><MDFe><infMDFe /></MDFe></mdfeProc>';
        self::assertSame(DocumentType::MDFe, $this->detector->detect($xml));
    }

    public function testHandlesUtf8Bom(): void
    {
        $xml = "\xEF\xBB\xBF" . file_get_contents(__DIR__ . '/../Fixtures/nfse_nacional.xml');
        self::assertSame(DocumentType::NFSe, $this->detector->detect($xml));
    }

    public function testRejectsLegacyMunicipalNfse(): void
    {
        $xml = (string) file_get_contents(__DIR__ . '/../Fixtures/nfse_municipal_legacy.xml');
        $this->expectException(UnsupportedXmlException::class);
        $this->detector->detect($xml);
    }

    public function testRejectsEmptyPayload(): void
    {
        $this->expectException(InvalidXmlException::class);
        $this->detector->detect('   ');
    }

    public function testRejectsMalformedXml(): void
    {
        $this->expectException(InvalidXmlException::class);
        $this->detector->detect('<NFSe><unclosed></NFSe>');
    }

    public function testRejectsDoctypeForXxeProtection(): void
    {
        $xml = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><NFSe>&xxe;</NFSe>';
        $this->expectException(InvalidXmlException::class);
        $this->detector->detect($xml);
    }
}
