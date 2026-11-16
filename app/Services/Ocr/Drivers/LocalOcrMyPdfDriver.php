<?php

namespace App\Services\Ocr\Drivers;

use App\Services\Ocr\Contracts\OcrDriverInterface;
use App\Services\Ocr\OcrResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class LocalOcrMyPdfDriver implements OcrDriverInterface
{
    protected string $ocrmypdfBinary;

    protected string $tesseractBinary;

    protected string $language;

    protected int $timeout;

    public function __construct(array $config = [])
    {
        $this->ocrmypdfBinary = $config['ocrmypdf_binary'] ?? config('ocr.local.ocrmypdf_binary', 'ocrmypdf');
        $this->tesseractBinary = $config['tesseract_binary'] ?? config('ocr.local.tesseract_binary', 'tesseract');
        $this->language = $config['language'] ?? config('ocr.local.language', 'vie+eng');
        $this->timeout = (int) ($config['timeout'] ?? config('ocr.local.timeout', 300));
    }

    public function getName(): string
    {
        return 'local_ocrmypdf';
    }

    public function isAvailable(): bool
    {
        try {
            $process = new Process([$this->ocrmypdfBinary, '--version']);
            $process->setTimeout(5);
            $process->run();

            return $process->isSuccessful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function process(string $absolutePath, array $options = []): OcrResult
    {
        if (! file_exists($absolutePath)) {
            return OcrResult::failed("Không tìm thấy tệp tin: {$absolutePath}", $this->getName());
        }

        $fileName = basename($absolutePath);
        $dir = public_path('uploads/searchable');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true, true);
        }

        $targetName = 'searchable_'.time().'_'.$fileName;
        $outputPdfPath = $dir.DIRECTORY_SEPARATOR.$targetName;
        $sidecarTextPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocr_'.uniqid().'.txt';

        $lang = $options['language'] ?? $this->language;

        // Command: ocrmypdf -l vie+eng --skip-text --deskew --clean --sidecar sidecar.txt input.pdf output.pdf
        $command = [
            $this->ocrmypdfBinary,
            '-l', $lang,
            '--skip-text',
            '--deskew',
            '--clean',
            '--sidecar', $sidecarTextPath,
            $absolutePath,
            $outputPdfPath,
        ];

        try {
            $process = new Process($command);
            $process->setTimeout($this->timeout);
            $process->run();

            if (! $process->isSuccessful()) {
                $errorMsg = $process->getErrorOutput() ?: $process->getOutput();
                Log::error('OCRmyPDF thất bại: '.$errorMsg);

                return OcrResult::failed('Lỗi xử lý OCRmyPDF: '.substr($errorMsg, 0, 300), $this->getName());
            }

            $ocrText = '';
            if (file_exists($sidecarTextPath)) {
                $ocrText = File::get($sidecarTextPath);
                @unlink($sidecarTextPath);
            }

            return OcrResult::successful(
                text: $ocrText,
                searchablePdfPath: 'uploads/searchable/'.$targetName,
                engine: $this->getName()
            );
        } catch (\Throwable $e) {
            Log::error('LocalOcrMyPdfDriver Exception: '.$e->getMessage());

            return OcrResult::failed('Lỗi ngoại lệ OCRmyPDF: '.$e->getMessage(), $this->getName());
        }
    }
}
