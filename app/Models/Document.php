<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'documents';

    const UPDATED_AT = null; // Bảng documents hiện tại chỉ có created_at và deleted_at

    protected $fillable = [
        'document_number',
        'issued_date',
        'content',
        'ocr_content',
        'ocr_status',
        'ocr_engine',
        'ocr_processed_at',
        'file_path',
        'searchable_file_path',
        'document_type_id',
        'effective_date',
        'expired_date',
        'status',
        'authority_id',
        'is_favorite',
        'personal_note',
        'tags',
        'is_secret',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date:Y-m-d',
            'effective_date' => 'date:Y-m-d',
            'expired_date' => 'date:Y-m-d',
            'is_favorite' => 'boolean',
            'is_secret' => 'boolean',
            'ocr_processed_at' => 'datetime',
            'created_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    // Quan hệ loại văn bản
    public function documentType()
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    // Quan hệ cơ quan ban hành
    public function issuingAuthority()
    {
        return $this->belongsTo(IssuingAuthority::class, 'authority_id');
    }

    // Quan hệ tài liệu đính kèm
    public function attachments()
    {
        return $this->hasMany(DocumentAttachment::class, 'document_id');
    }

    // Quan hệ các phiên bản
    public function versions()
    {
        return $this->hasMany(DocumentVersion::class, 'document_id')->orderBy('id', 'desc');
    }

    // Các văn bản liên quan (xuất phát từ văn bản này)
    public function relations()
    {
        return $this->hasMany(DocumentRelation::class, 'document_id');
    }

    // Các văn bản được liên kết tới văn bản này
    public function inverseRelations()
    {
        return $this->hasMany(DocumentRelation::class, 'related_document_id');
    }

    // Lấy tất cả văn bản liên quan cả 2 chiều
    public function allRelatedDocuments()
    {
        $direct = $this->relations()->with('relatedDocument')->get()->map(function ($rel) {
            $doc = $rel->relatedDocument;
            if ($doc) {
                $doc->relation_type_label = $rel->relation_type;
            }

            return $doc;
        })->filter();

        $inverse = $this->inverseRelations()->with('document')->get()->map(function ($rel) {
            $doc = $rel->document;
            if ($doc) {
                $doc->relation_type_label = 'Được '.strtolower($rel->relation_type);
            }

            return $doc;
        })->filter();

        return $direct->merge($inverse)->unique('id');
    }

    // Kiểm tra văn bản Mật / Nội bộ chỉ Admin xem
    public function getIsSecretAttribute(): bool
    {
        if (! empty($this->attributes['is_secret'])) {
            return true;
        }

        $num = mb_strtoupper($this->document_number ?? '', 'UTF-8');

        return str_contains($num, '-M')
            || str_contains($num, '/M')
            || str_contains($num, ' M ')
            || str_contains($num, 'MẬT');
    }

    // Kiểm tra người dùng có quyền xem văn bản này không
    public function canBeViewedBy(?User $user = null): bool
    {
        if (! $this->is_secret) {
            return true;
        }

        if (func_num_args() === 0) {
            $user = auth()->user();
        }

        return (bool) ($user && $user->isAdmin());
    }

    // Lọc văn bản theo quyền truy cập của người dùng (chỉ Admin mới được xem văn bản Mật)
    public function scopeAccessibleBy($query, ?User $user = null)
    {
        $user = $user ?? auth()->user();

        if ($user && $user->isAdmin()) {
            return $query;
        }

        return $query->where('is_secret', false);
    }

    // Kiểm tra tệp đính kèm có tồn tại trên đĩa không
    public function getFileExistsAttribute(): bool
    {
        if (empty($this->file_path)) {
            return false;
        }

        return file_exists(public_path($this->file_path)) || file_exists(base_path($this->file_path));
    }

    // Đường dẫn truy cập URL của tệp
    public function getFileUrlAttribute(): ?string
    {
        if (empty($this->file_path)) {
            return null;
        }

        return asset($this->file_path);
    }

    // Đường dẫn URL của tệp Searchable PDF (đã nhúng lớp chữ OCR)
    public function getSearchableFileUrlAttribute(): ?string
    {
        if (empty($this->searchable_file_path)) {
            return null;
        }

        return asset($this->searchable_file_path);
    }

    // Kiểm tra tệp Searchable PDF có tồn tại trên đĩa hay không
    public function hasSearchablePdf(): bool
    {
        if (empty($this->searchable_file_path)) {
            return false;
        }

        return file_exists(public_path($this->searchable_file_path)) || file_exists(base_path($this->searchable_file_path));
    }

    // URL ưu tiên: Sử dụng Searchable PDF nếu có, ngược lại dùng file gốc
    public function getEffectiveFileUrlAttribute(): ?string
    {
        return $this->hasSearchablePdf() ? $this->searchable_file_url : $this->file_url;
    }

    // Huy hiệu hiển thị trạng thái OCR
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

    // Trích đoạn văn bản quanh từ khóa tìm kiếm (kèm highlight)
    public function getOcrSnippet(?string $keyword, int $contextLength = 160): ?string
    {
        if (empty($keyword)) {
            return null;
        }

        if (! empty($this->ocr_content)) {
            $snippet = $this->extractOcrSnippet($this->ocr_content, $keyword, $contextLength);
            if ($snippet !== null) {
                return $snippet;
            }
        }

        if ($this->relationLoaded('attachments')) {
            foreach ($this->attachments as $attachment) {
                if (! empty($attachment->ocr_content)) {
                    $snippet = $this->extractOcrSnippet($attachment->ocr_content, $keyword, $contextLength);
                    if ($snippet !== null) {
                        return $snippet;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Bóc tách đoạn trích dẫn chứa từ khóa và làm nổi bật từ khóa từ nội dung OCR thô.
     */
    private function extractOcrSnippet(string $rawContent, string $keyword, int $contextLength): ?string
    {
        $content = strip_tags($rawContent);
        $pos = mb_stripos($content, $keyword);
        if ($pos === false) {
            return null;
        }

        $start = max(0, $pos - (int) ($contextLength / 2));
        $length = $contextLength + mb_strlen($keyword);
        $snippet = mb_substr($content, $start, $length);

        if ($start > 0) {
            $snippet = '...'.$snippet;
        }
        if ($start + $length < mb_strlen($content)) {
            $snippet .= '...';
        }

        $escaped = preg_quote($keyword, '/');

        return preg_replace("/({$escaped})/iu", '<mark class="bg-warning text-dark px-1 rounded">$1</mark>', e($snippet));
    }

    // Kiểm tra văn bản đã hết hạn chưa
    public function getIsExpiredAttribute(): bool
    {
        if (empty($this->expired_date)) {
            return false;
        }

        return Carbon::parse($this->expired_date)->isPast();
    }

    // Lấy class badge hiển thị trạng thái
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'Còn hiệu lực' => 'badge bg-success',
            'Hết hiệu lực' => 'badge bg-danger',
            'Chưa có hiệu lực' => 'badge bg-warning text-dark',
            'Hết hiệu lực một phần' => 'badge bg-secondary',
            default => 'badge bg-light text-dark border',
        };
    }

    // Scope lọc dữ liệu đa năng
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        // Tìm kiếm theo từ khóa (Số ký hiệu, trích yếu nội dung và tùy chọn toàn văn OCR)
        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $includeFullText = filter_var($filters['full_text'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $query->where(function (Builder $q) use ($term, $includeFullText): void {
                $q->where('document_number', 'like', "%{$term}%")
                    ->orWhere('content', 'like', "%{$term}%");

                if ($includeFullText) {
                    $q->orWhere('ocr_content', 'like', "%{$term}%")
                        ->orWhereHas('attachments', function (Builder $attachmentQuery) use ($term): void {
                            $attachmentQuery->where('ocr_content', 'like', "%{$term}%");
                        });
                }
            });
        }

        // Lọc theo trạng thái OCR
        if (! empty($filters['ocr_status']) && $filters['ocr_status'] !== 'all') {
            $query->where('ocr_status', $filters['ocr_status']);
        }

        // Lọc theo Loại văn bản
        if (! empty($filters['type_id'])) {
            $query->where('document_type_id', (int) $filters['type_id']);
        }

        // Lọc theo Cơ quan ban hành
        if (! empty($filters['authority_id'])) {
            $query->where('authority_id', (int) $filters['authority_id']);
        }

        // Lọc theo Trạng thái hiệu lực
        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        // Lọc theo Năm ban hành
        if (! empty($filters['year'])) {
            $query->whereYear('issued_date', (int) $filters['year']);
        }

        // Lọc theo khoảng ngày ban hành
        if (! empty($filters['from_date'])) {
            $query->whereDate('issued_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('issued_date', '<=', $filters['to_date']);
        }

        // Lọc văn bản yêu thích
        if (isset($filters['favorite']) && $filters['favorite'] == 1) {
            $query->where('is_favorite', 1);
        }

        // Lọc văn bản sắp hết hạn
        if (! empty($filters['expiring_soon'])) {
            $days = (int) $filters['expiring_soon'];
            $query->whereNotNull('expired_date')
                ->whereDate('expired_date', '>=', now())
                ->whereDate('expired_date', '<=', now()->addDays($days));
        }

        return $query;
    }
}
