<?php

namespace App\Services\Ocr\Drivers;

use App\Services\Ocr\Contracts\OcrDriverInterface;
use App\Services\Ocr\OcrResult;

class NullDriver implements OcrDriverInterface
{
    public function getName(): string
    {
        return 'null';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function process(string $absolutePath, array $options = []): OcrResult
    {
        return OcrResult::successful(
            text: '',
            searchablePdfPath: null,
            engine: $this->getName(),
            meta: ['status' => 'skipped']
        );
    }
}
