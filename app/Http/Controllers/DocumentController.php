<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPdfOcrJob;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\IssuingAuthority;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only([
            'q', 'full_text', 'type_id', 'authority_id', 'status', 'year',
            'from_date', 'to_date', 'favorite', 'expiring_soon',
        ]);

        $includeFullText = $request->boolean('full_text');
        $filters['full_text'] = $includeFullText;

        $relations = ['documentType', 'issuingAuthority'];
        if ($includeFullText && ! empty($filters['q'])) {
            $relations[] = 'attachments:id,document_id,attachment_title,ocr_content';
        }

        $query = Document::with($relations)
            ->accessibleBy(auth()->user())
            ->filter($filters);

        // Sắp xếp
        $sortBy = $request->get('sort', 'issued_date');
        $sortDir = $request->get('dir', 'desc');
        $allowedSorts = ['issued_date', 'document_number', 'effective_date', 'expired_date', 'id'];

        if (in_array($sortBy, $allowedSorts, true)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest('id');
        }

        $allowedPerPages = [20, 50];
        $requestedPerPage = (int) $request->get('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPages, true) ? $requestedPerPage : 20;

        $documents = $query->paginate($perPage)->withQueryString();

        $documentTypes = DocumentType::orderBy('type_name')->get();
        $authorities = IssuingAuthority::orderBy('authority_name')->get();

        $yearExpr = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', issued_date) AS INTEGER) as yr"
            : 'YEAR(issued_date) as yr';

        // Lấy danh sách các năm ban hành có trong CSDL để lọc
        $availableYears = Document::selectRaw($yearExpr)
            ->whereNotNull('issued_date')
            ->distinct()
            ->orderBy('yr', 'desc')
            ->pluck('yr')
            ->filter();

        return view('documents.index', compact(
            'documents',
            'documentTypes',
            'authorities',
            'availableYears',
            'filters',
            'perPage'
        ));
    }

    public function create()
    {
        $documentTypes = DocumentType::orderBy('type_name')->get();
        $authorities = IssuingAuthority::orderBy('authority_name')->get();

        return view('documents.create', compact('documentTypes', 'authorities'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'document_number' => 'required|string|max:255',
            'document_type_id' => 'required|exists:document_types,id',
            'authority_id' => 'required|exists:issuing_authorities,id',
            'issued_date' => 'required|date',
            'effective_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
            'status' => 'required|string|max:50',
            'content' => 'required|string',
            'document_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip,rar|max:262144', // 256MB
            'is_secret' => 'nullable|boolean',
            'related_document_id' => 'nullable|exists:documents,id',
            'relation_type' => 'nullable|string|max:50',
        ], [
            'document_number.required' => 'Vui lòng nhập số / ký hiệu văn bản.',
            'document_type_id.required' => 'Vui lòng chọn loại văn bản.',
            'authority_id.required' => 'Vui lòng chọn cơ quan ban hành.',
            'issued_date.required' => 'Vui lòng chọn ngày ban hành.',
            'content.required' => 'Vui lòng nhập trích yếu nội dung văn bản.',
            'document_file.max' => 'Dung lượng tệp không được vượt quá 256MB.',
            'document_file.mimes' => 'Định dạng tệp không được hỗ trợ.',
            'document_file.uploaded' => 'Tải tệp tin lên máy chủ thất bại. Tệp có thể vượt quá dung lượng cho phép hoặc bị gián đoạn kết nối khi tải lên.',
        ]);

        // Tự động kiểm tra trạng thái hết hạn nếu ngày hết hạn đã qua
        if (! empty($validated['expired_date']) && Carbon::parse($validated['expired_date'])->isPast()) {
            $validated['status'] = 'Hết hiệu lực';
        }

        // Xử lý cờ văn bản mật: tự động nhận diện theo số hiệu hoặc người dùng chủ động tích chọn
        $isSecret = $request->boolean('is_secret');
        $checkDoc = new Document(['document_number' => $validated['document_number']]);
        if ($checkDoc->is_secret) {
            $isSecret = true;
        }

        // Xử lý tệp đính kèm
        $filePath = null;
        if ($request->hasFile('document_file') && $request->file('document_file')->isValid()) {
            $file = $request->file('document_file');
            $uploadSubdir = 'uploads/documents/'.date('Y/m');
            $targetDir = public_path($uploadSubdir);

            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $safeName = time().'_'.bin2hex(random_bytes(4)).'_'.sanitize_upload_filename($file->getClientOriginalName());
            $file->move($targetDir, $safeName);
            $filePath = $uploadSubdir.'/'.$safeName;
        }

        $document = Document::create([
            'document_number' => $validated['document_number'],
            'document_type_id' => $validated['document_type_id'],
            'authority_id' => $validated['authority_id'],
            'issued_date' => $validated['issued_date'],
            'effective_date' => $validated['effective_date'] ?? null,
            'expired_date' => $validated['expired_date'] ?? null,
            'status' => $validated['status'],
            'content' => $validated['content'],
            'file_path' => $filePath,
            'is_secret' => $isSecret,
        ]);

        // Nếu có chọn văn bản liên quan
        if (! empty($validated['related_document_id']) && ! empty($validated['relation_type'])) {
            DocumentRelation::create([
                'document_id' => $document->id,
                'related_document_id' => $validated['related_document_id'],
                'relation_type' => $validated['relation_type'],
            ]);
        }

        // Kích hoạt nhận diện OCR nếu có đính kèm tệp
        if (! empty($filePath)) {
            ProcessPdfOcrJob::dispatch($document->id, 'document');
        }

        log_activity("Thêm văn bản mới: {$document->document_number} (ID: {$document->id})");

        return redirect()->route('documents.show', $document->id)
            ->with('success', 'Thêm mới văn bản thành công!');
    }

    public function show($id)
    {
        $document = Document::with([
            'documentType',
            'issuingAuthority',
            'attachments.uploader',
            'versions.uploader',
        ])->findOrFail($id);

        if (! $document->canBeViewedBy(auth()->user())) {
            abort(403, 'Văn bản nội bộ / Mật. Chỉ Quản trị viên (Admin) mới có quyền truy cập văn bản này.');
        }

        $relatedDocuments = $document->allRelatedDocuments();

        return view('documents.show', compact('document', 'relatedDocuments'));
    }

    public function edit($id)
    {
        $document = Document::findOrFail($id);

        if (! $document->canBeViewedBy(auth()->user())) {
            abort(403, 'Văn bản nội bộ / Mật. Chỉ Quản trị viên (Admin) mới có quyền chỉnh sửa văn bản này.');
        }

        $documentTypes = DocumentType::orderBy('type_name')->get();
        $authorities = IssuingAuthority::orderBy('authority_name')->get();

        return view('documents.edit', compact('document', 'documentTypes', 'authorities'));
    }

    public function update(Request $request, $id)
    {
        $document = Document::findOrFail($id);

        if (! $document->canBeViewedBy(auth()->user())) {
            abort(403, 'Văn bản nội bộ / Mật. Chỉ Quản trị viên (Admin) mới có quyền chỉnh sửa văn bản này.');
        }

        $validated = $request->validate([
            'document_number' => 'required|string|max:255',
            'document_type_id' => 'required|exists:document_types,id',
            'authority_id' => 'required|exists:issuing_authorities,id',
            'issued_date' => 'required|date',
            'effective_date' => 'nullable|date',
            'expired_date' => 'nullable|date',
            'status' => 'required|string|max:50',
            'content' => 'required|string',
            'document_file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip,rar|max:262144',
            'is_secret' => 'nullable|boolean',
        ], [
            'document_file.max' => 'Dung lượng tệp không được vượt quá 256MB.',
            'document_file.mimes' => 'Định dạng tệp không được hỗ trợ.',
            'document_file.uploaded' => 'Tải tệp tin lên máy chủ thất bại. Tệp có thể vượt quá dung lượng cho phép hoặc bị gián đoạn kết nối khi tải lên.',
        ]);

        if (! empty($validated['expired_date']) && Carbon::parse($validated['expired_date'])->isPast()) {
            $validated['status'] = 'Hết hiệu lực';
        }

        $oldContent = $document->content;
        $oldFile = $document->file_path;
        $newFilePath = $document->file_path;

        $isSecret = $request->boolean('is_secret');
        $checkDoc = new Document(['document_number' => $validated['document_number']]);
        if ($checkDoc->is_secret) {
            $isSecret = true;
        }

        if ($request->hasFile('document_file') && $request->file('document_file')->isValid()) {
            $file = $request->file('document_file');
            $uploadSubdir = 'uploads/documents/'.date('Y/m');
            $targetDir = public_path($uploadSubdir);

            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $safeName = time().'_'.bin2hex(random_bytes(4)).'_'.sanitize_upload_filename($file->getClientOriginalName());
            $file->move($targetDir, $safeName);
            $newFilePath = $uploadSubdir.'/'.$safeName;
        }

        // Tự động lưu snapshot phiên bản nếu tệp hoặc nội dung thay đổi
        if (($oldContent !== $validated['content'] || $oldFile !== $newFilePath) && ! empty($oldFile)) {
            $nextVerNum = 'v'.($document->versions()->count() + 1);
            $userId = auth()->id() ?? 1;
            DocumentVersion::create([
                'document_id' => $document->id,
                'version_number' => $nextVerNum,
                'file_path' => $oldFile,
                'content_summary' => $oldContent,
                'change_log' => 'Tự động sao lưu phiên bản cũ trước khi cập nhật.',
                'created_by' => $userId,
                'uploaded_by' => $userId,
                'created_at' => now(),
            ]);
        }

        $document->update([
            'document_number' => $validated['document_number'],
            'document_type_id' => $validated['document_type_id'],
            'authority_id' => $validated['authority_id'],
            'issued_date' => $validated['issued_date'],
            'effective_date' => $validated['effective_date'] ?? null,
            'expired_date' => $validated['expired_date'] ?? null,
            'status' => $validated['status'],
            'content' => $validated['content'],
            'file_path' => $newFilePath,
            'is_secret' => $isSecret,
        ]);

        if ($newFilePath !== $oldFile && ! empty($newFilePath)) {
            $document->update([
                'ocr_content' => null,
                'ocr_status' => 'pending',
                'searchable_file_path' => null,
                'ocr_processed_at' => null,
            ]);
            ProcessPdfOcrJob::dispatch($document->id, 'document');
        }

        log_activity("Cập nhật văn bản: {$document->document_number} (ID: {$document->id})");

        return redirect()->route('documents.show', $document->id)
            ->with('success', 'Cập nhật văn bản thành công!');
    }

    public function destroy($id)
    {
        $document = Document::findOrFail($id);

        if (! $document->canBeViewedBy(auth()->user())) {
            abort(403, 'Văn bản nội bộ / Mật. Chỉ Quản trị viên (Admin) mới có quyền thao tác.');
        }

        $document->delete(); // Soft delete

        log_activity("Chuyển văn bản vào thùng rác: {$document->document_number} (ID: {$document->id})");

        return redirect()->route('documents.index')
            ->with('success', 'Đã chuyển văn bản vào thùng rác.');
    }

    // Danh sách thùng rác
    public function trash()
    {
        $documents = Document::onlyTrashed()
            ->with(['documentType', 'issuingAuthority'])
            ->latest('deleted_at')
            ->paginate(20);

        return view('documents.trash', compact('documents'));
    }

    // Khôi phục văn bản từ thùng rác
    public function restore($id)
    {
        $document = Document::onlyTrashed()->findOrFail($id);
        $document->restore();

        log_activity("Khôi phục văn bản từ thùng rác: {$document->document_number} (ID: {$document->id})");

        return back()->with('success', 'Đã khôi phục văn bản thành công!');
    }

    // Xóa vĩnh viễn
    public function forceDelete($id)
    {
        $document = Document::onlyTrashed()->findOrFail($id);

        // Xóa tệp vật lý nếu có
        if (! empty($document->file_path) && file_exists(public_path($document->file_path))) {
            @unlink(public_path($document->file_path));
        }

        $docNum = $document->document_number;
        $document->forceDelete();

        log_activity("Xóa vĩnh viễn văn bản: {$docNum} (ID: {$id})");

        return back()->with('success', 'Đã xóa vĩnh viễn văn bản khỏi hệ thống.');
    }

    // AJAX Toggle Yêu thích
    public function toggleFavorite($id)
    {
        $document = Document::findOrFail($id);
        $document->is_favorite = ! $document->is_favorite;
        $document->save();

        return response()->json([
            'status' => 'success',
            'is_favorite' => $document->is_favorite,
            'message' => $document->is_favorite ? 'Đã thêm vào danh sách yêu thích.' : 'Đã bỏ yêu thích.',
        ]);
    }

    // AJAX Cập nhật ghi chú cá nhân
    public function updateNote(Request $request, $id)
    {
        $document = Document::findOrFail($id);
        $document->personal_note = $request->input('note');
        $document->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã lưu ghi chú thành công.',
        ]);
    }

    /**
     * AJAX tìm kiếm & cảnh báo trùng hoặc tương tự số hiệu văn bản.
     */
    public function checkDuplicate(Request $request)
    {
        $docNum = trim((string) $request->get('document_number', ''));
        $excludeId = (int) $request->get('exclude_id', 0);

        if (mb_strlen($docNum, 'UTF-8') < 2) {
            return response()->json([
                'status' => 'success',
                'exists' => false,
                'exact_exists' => false,
                'count' => 0,
                'documents' => [],
            ]);
        }

        $escapedLike = '%'.addcslashes($docNum, '%_\\').'%';

        $matches = Document::with(['documentType', 'issuingAuthority'])
            ->when($excludeId > 0, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where('document_number', 'like', $escapedLike)
            ->orderByRaw('CASE WHEN LOWER(document_number) = LOWER(?) THEN 0 ELSE 1 END', [$docNum])
            ->orderBy('issued_date', 'desc')
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        $normalizedTarget = mb_strtolower($docNum, 'UTF-8');

        $documents = $matches->map(function (Document $doc) use ($normalizedTarget) {
            $isExact = mb_strtolower(trim((string) $doc->document_number), 'UTF-8') === $normalizedTarget;

            return [
                'id' => $doc->id,
                'document_number' => $doc->document_number,
                'is_exact' => $isExact,
                'content' => $doc->content ? Str::limit($doc->content, 90) : '(Chưa có trích yếu)',
                'type_name' => $doc->documentType?->type_name ?? 'Chưa rõ',
                'authority_name' => $doc->issuingAuthority?->authority_name ?? 'Chưa rõ',
                'issued_date_formatted' => $doc->issued_date ? $doc->issued_date->format('d/m/Y') : 'Chưa rõ',
                'status' => $doc->status ?? 'Không xác định',
                'url' => route('documents.show', $doc->id),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'exists' => $documents->isNotEmpty(),
            'exact_exists' => $documents->contains(fn ($d) => $d['is_exact']),
            'count' => $documents->count(),
            'documents' => $documents,
        ]);
    }

    // Tải tệp văn bản chính
    public function download($id)
    {
        $document = Document::findOrFail($id);

        if (! $document->canBeViewedBy(auth()->user())) {
            abort(403, 'Văn bản nội bộ / Mật. Chỉ Quản trị viên (Admin) mới có quyền tải tệp.');
        }

        if (! $document->file_exists) {
            return back()->with('error', 'Tệp tin không tồn tại trên máy chủ.');
        }

        $fullPath = public_path($document->file_path);
        if (! file_exists($fullPath)) {
            $fullPath = base_path($document->file_path);
        }

        return response()->download($fullPath, basename($document->file_path));
    }

    // Yêu cầu nhận diện lại OCR cho văn bản
    public function triggerOcr($id)
    {
        // Tăng giới hạn thời gian thực thi lên 300 giây cho tiến trình OCR đồng bộ
        @set_time_limit(300);

        $document = Document::findOrFail($id);

        if (! $document->canBeViewedBy(auth()->user())) {
            abort(403, 'Văn bản nội bộ / Mật. Chỉ Quản trị viên (Admin) mới có quyền thao tác.');
        }

        if (empty($document->file_path)) {
            return back()->with('error', 'Văn bản không có tệp đính kèm để nhận diện OCR.');
        }

        // Khi người dùng chủ động bấm nút "Chạy OCR", xử lý đồng bộ ngay để trang tải lại có kết quả tức thì
        ProcessPdfOcrJob::dispatchSync($document->id, 'document', true);
        $document->refresh();

        if ($document->ocr_status === 'completed') {
            log_activity("Hoàn thành nhận diện OCR cho văn bản: {$document->document_number} (ID: {$document->id})");

            return back()->with('success', 'Nhận diện OCR hoàn tất! Toàn văn và tệp Searchable PDF đã sẵn sàng.');
        }

        return back()->with('error', 'Quá trình nhận diện OCR không thành công. Vui lòng kiểm tra lại dịch vụ Paperless-ngx.');
    }
}
