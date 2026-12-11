<?php

declare(strict_types=1);

namespace Danfify;

use Danfify\Exception\InvalidXmlException;
use Danfify\Exception\UnsupportedXmlException;
use DOMDocument;
use DOMElement;

final class XmlDetector
{
    public function detect(string $xml): DocumentType
    {
        $dom = $this->parse($xml);
        $root = $dom->documentElement;

        if (!$root instanceof DOMElement) {
            throw new InvalidXmlException('XML document has no root element.');
        }

        $localName = $root->localName;
        $namespace = $root->namespaceURI ?? '';

        // NFS-e Padrão Nacional (ADN / Receita Federal)
        if ($localName === 'NFSe') {
            if (
                str_contains($namespace, 'sped.fazenda.gov.br/nfse')
                || $dom->getElementsByTagName('infNFSe')->length > 0
            ) {
                return DocumentType::NFSe;
            }
        }

        // NF-e / NFC-e
        if ($localName === 'nfeProc' || $localName === 'NFe') {
            $modNodes = $dom->getElementsByTagName('mod');
            $mod = $modNodes->length > 0 ? trim($modNodes->item(0)?->textContent ?? '') : '';

            if ($mod === '65') {
                return DocumentType::NFCe;
            }

            if ($mod === '55' || $dom->getElementsByTagName('infNFe')->length > 0) {
                return DocumentType::NFe;
            }
        }

        // CT-e / CT-e OS
        if (in_array($localName, ['cteProc', 'CTe', 'cteOSProc', 'CTeOS'], true)) {
            if (
                str_contains($namespace, 'portalfiscal.inf.br/cte')
                || $dom->getElementsByTagName('infCte')->length > 0
            ) {
                return DocumentType::CTe;
            }
        }

        // MDF-e
        if ($localName === 'mdfeProc' || $localName === 'MDFe') {
            if (
                str_contains($namespace, 'portalfiscal.inf.br/mdfe')
                || $dom->getElementsByTagName('infMDFe')->length > 0
            ) {
                return DocumentType::MDFe;
            }
        }

        $nsInfo = $namespace !== '' ? $namespace : 'none';
        throw new UnsupportedXmlException(
            sprintf('Unsupported fiscal XML format: <%s> (xmlns: %s).', $localName, $nsInfo)
        );
    }

    public function parse(string $xml): DOMDocument
    {
        $cleaned = ltrim($xml, "\xEF\xBB\xBF");
        if (trim($cleaned) === '') {
            throw new InvalidXmlException('XML payload is empty.');
        }

        if (stripos($cleaned, '<!DOCTYPE') !== false || stripos($cleaned, '<!ENTITY') !== false) {
            throw new InvalidXmlException('XML DOCTYPE and ENTITY declarations are not allowed.');
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $dom = new DOMDocument();
            $loaded = $dom->loadXML($cleaned, LIBXML_NONET | LIBXML_NOCDATA);
            if (!$loaded) {
                $errors = libxml_get_errors();
                $first = $errors[0]->message ?? 'Malformed XML syntax.';
                throw new InvalidXmlException('Invalid XML: ' . trim($first));
            }

            return $dom;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
