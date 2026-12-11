<?php

declare(strict_types=1);

namespace Danfify;

final readonly class RenderResult
{
    public function __construct(
        public string $pdf,
        public DocumentType $type,
    ) {
    }
}
