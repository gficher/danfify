<?php

declare(strict_types=1);

namespace Danfify;

enum DocumentType: string
{
    case NFSe = 'danfse';
    case NFe = 'danfe';
    case NFCe = 'danfce';
    case CTe = 'dacte';
    case MDFe = 'damdfe';

    public static function fromEndpoint(string $segment): ?self
    {
        return self::tryFrom(strtolower(trim($segment, '/')));
    }

    public function label(): string
    {
        return match ($this) {
            self::NFSe => 'DANFSe (NFS-e Nacional)',
            self::NFe => 'DANFE (NF-e)',
            self::NFCe => 'DANFCe (NFC-e)',
            self::CTe => 'DACTE (CT-e)',
            self::MDFe => 'DAMDFE (MDF-e)',
        };
    }
}
