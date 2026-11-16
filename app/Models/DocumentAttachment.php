<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentAttachment extends Model
{
    use HasFactory;

    protected $table = 'document_attachments';

    const UPDATED_AT = null;

    protected $fillable = [
        'document_id',
        'attachment_title',
        'attachment_type',
        'attachment_path',
        'searchable_file_path',
        'original_name',
        'file_ext',
        'file_size',
        'note',
        'ocr_content',
        'ocr_status',
        'ocr_engine',
        'ocr_processed_at',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'ocr_processed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function document()
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFileUrlAttribute(): ?string
    {
        if (empty($this->attachment_path)) {
            return null;
        }

        return asset($this->attachment_path);
    }

    public function getSearchableFileUrlAttribute(): ?string
    {
        if (empty($this->searchable_file_path)) {
            return null;
        }

        return asset($this->searchable_file_path);
    }

    public function hasSearchablePdf(): bool
    {
        if (empty($this->searchable_file_path)) {
            return false;
        }

        return file_exists(public_path($this->searchable_file_path)) || file_exists(base_path($this->searchable_file_path));
    }

    public function getEffectiveFileUrlAttribute(): ?string
    {
        return $this->hasSearchablePdf() ? $this->searchable_file_url : $this->file_url;
    }

    public function getOcrBadgeAttribute(): string
    {
        return match ($this->ocr_status) {
            'completed' => '<span class="badge bg-success" title="Đã nhận diện toàn văn"><i class="fas fa-search me-1"></i>Đã OCR</span>',
            'processing' => '<span class="badge bg-info text-dark" title="Đang xử lý nhận diện"><i class="fas fa-spinner fa-spin me-1"></i>Đang OCR</span>',
            'failed' => '<span class="badge bg-danger" title="Nhận diện thất bại"><i class="fas fa-exclamation-triangle me-1"></i>Lỗi OCR</span>',
            'skipped' => '<span class="badge bg-secondary" title="Đã có text sẵn / Bỏ qua"><i class="fas fa-forward me-1"></i>Bỏ qua OCR</span>',
            default => '<span class="badge bg-light text-muted border" title="Chờ xử lý OCR"><i class="fas fa-clock me-1"></i>Chờ OCR</span>',
        };
    }

    public function getFileExistsAttribute(): bool
    {
        if (empty($this->attachment_path)) {
            return false;
        }

        return file_exists(public_path($this->attachment_path)) || file_exists(base_path($this->attachment_path));
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = floor(log($bytes, 1024));

        return round($bytes / pow(1024, $power), 2).' '.($units[$power] ?? 'B');
    }
}
