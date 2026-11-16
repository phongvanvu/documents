<?php

namespace App\Facades;

use App\Services\Ocr\OcrManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Services\Ocr\Contracts\OcrDriverInterface driver(string|null $driver = null)
 * @method static bool isOcrEnabled()
 * @method static string getDefaultDriver()
 *
 * @see OcrManager
 */
class Ocr extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return OcrManager::class;
    }
}
