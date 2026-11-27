@extends('layouts.app')

@section('title', 'Cấu hình hệ thống - ' . get_setting('site_title'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-sliders-h text-danger me-2"></i>Cấu hình & Tham số hệ thống</h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('system.settings.update') }}" method="POST">
                    @csrf

                    <!-- 1. THÔNG TIN CƠ QUAN & TIÊU ĐỀ -->
                    <h6 class="fw-bold text-danger mb-3 border-bottom pb-2">
                        <i class="fas fa-landmark me-2"></i>1. Thông tin đơn vị & Giao diện
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tiêu đề trang (Site Title)</label>
                            <input type="text" name="site_title" class="form-control" value="{{ $settings['site_title'] ?? '' }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tên phòng / ban trực tiếp quản lý</label>
                            <input type="text" name="agency_name" class="form-control" value="{{ $settings['agency_name'] ?? '' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Cơ quan chủ quản cấp trên</label>
                            <input type="text" name="parent_agency" class="form-control" value="{{ $settings['parent_agency'] ?? '' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tiêu đề in sổ theo dõi văn bản</label>
                            <input type="text" name="register_header_title" class="form-control" value="{{ $settings['register_header_title'] ?? '' }}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small">Nội dung chân trang (Footer Copyright)</label>
                            <input type="text" name="footer_copyright" class="form-control" value="{{ $settings['footer_copyright'] ?? '' }}">
                        </div>
                    </div>

                    <!-- 2. BẢO MẬT & ĐÓNG DẤU MỜ WATERMARK -->
                    <h6 class="fw-bold text-danger mb-3 border-bottom pb-2">
                        <i class="fas fa-shield-alt me-2"></i>2. Bảo mật tài liệu & Tải lên
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Dòng chữ đóng dấu mờ PDF (Watermark text)</label>
                            <input type="text" name="watermark_text" class="form-control" value="{{ $settings['watermark_text'] ?? '' }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Dung lượng tải lên tối đa (MB)</label>
                            <input type="number" name="max_upload_size_mb" class="form-control" value="{{ $settings['max_upload_size_mb'] ?? '120' }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Các mốc cảnh báo hết hạn (ngày)</label>
                            <input type="text" name="alert_expiry_days" class="form-control" value="{{ $settings['alert_expiry_days'] ?? '30,60' }}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small">Các định dạng tệp cho phép</label>
                            <input type="text" name="allowed_file_exts" class="form-control" value="{{ $settings['allowed_file_exts'] ?? 'pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip,rar' }}">
                        </div>
                    </div>

                    <!-- 3. NHẬN DIỆN KÝ TỰ QUANG HỌC (OCR & PAPERLESS-NGX) -->
                    <h6 class="fw-bold text-danger mb-3 border-bottom pb-2">
                        <i class="fas fa-file-invoice me-2"></i>3. Nhận diện tài liệu scan (OCR & Paperless-ngx)
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Trạng thái tính năng OCR</label>
                            <select name="ocr_enabled" class="form-select">
                                <option value="1" {{ ($settings['ocr_enabled'] ?? '1') == '1' ? 'selected' : '' }}>Bật (Tự động OCR khi tải file)</option>
                                <option value="0" {{ ($settings['ocr_enabled'] ?? '1') == '0' ? 'selected' : '' }}>Tắt</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Công nghệ / Driver OCR</label>
                            <select name="ocr_driver" class="form-select">
                                <option value="paperless_ngx" {{ ($settings['ocr_driver'] ?? 'paperless_ngx') == 'paperless_ngx' ? 'selected' : '' }}>Paperless-ngx (REST API Microservice)</option>
                                <option value="local" {{ ($settings['ocr_driver'] ?? '') == 'local' ? 'selected' : '' }}>Local Engine (OCRmyPDF + Tesseract)</option>
                                <option value="ai_vision" {{ ($settings['ocr_driver'] ?? '') == 'ai_vision' ? 'selected' : '' }}>AI Vision OCR (Google Gemini 2.0 Flash)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Ngôn ngữ ưu tiên OCR</label>
                            <input type="text" name="ocr_language" class="form-control" value="{{ $settings['ocr_language'] ?? 'vie+eng' }}" placeholder="vie+eng">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Địa chỉ máy chủ Paperless-ngx URL</label>
                            <input type="url" name="paperless_url" class="form-control" value="{{ $settings['paperless_url'] ?? 'http://127.0.0.1:8000' }}" placeholder="http://127.0.0.1:8000">
                            <div class="form-text small">Địa chỉ máy chủ Paperless-ngx đang chạy (Docker hoặc VPS).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Paperless-ngx API Token</label>
                            <input type="password" name="paperless_token" class="form-control" value="{{ $settings['paperless_token'] ?? '' }}" placeholder="Nhập API Token từ Paperless...">
                            <div class="form-text small">Tạo trong Paperless-ngx Admin: <em>Users & Groups &rarr; API tokens</em>.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold small">AI OCR API Key (Dành cho Driver AI Vision)</label>
                            <input type="password" name="ai_ocr_key" class="form-control" value="{{ $settings['ai_ocr_key'] ?? '' }}" placeholder="AI API Key (VD: Google Gemini API Key)...">
                        </div>
                    </div>

                    <!-- 4. CẤU HÌNH OCR TỰ ĐỘNG ĐỊNH KỲ CHẠY NGẦM -->
                    <h6 class="fw-bold text-danger mb-3 border-bottom pb-2">
                        <i class="fas fa-clock me-2"></i>4. Cấu hình OCR tự động định kỳ chạy ngầm (Chống treo máy)
                    </h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Chế độ chạy ngầm định kỳ</label>
                            <select name="ocr_auto_enabled" class="form-select">
                                <option value="1" {{ ($settings['ocr_auto_enabled'] ?? '1') == '1' ? 'selected' : '' }}>Bật (Tự động OCR dần toàn bộ CSDL)</option>
                                <option value="0" {{ ($settings['ocr_auto_enabled'] ?? '1') == '0' ? 'selected' : '' }}>Tạm dừng</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Số tệp PDF xử lý mỗi đợt</label>
                            <select name="ocr_auto_batch_size" class="form-select">
                                @foreach([1, 2, 3, 5, 10] as $batchOption)
                                    <option value="{{ $batchOption }}" {{ (int) ($settings['ocr_auto_batch_size'] ?? 3) === $batchOption ? 'selected' : '' }}>
                                        {{ $batchOption }} tệp / đợt {{ $batchOption === 3 ? '(Khuyên dùng)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Chu kỳ lặp lại</label>
                            <select name="ocr_auto_interval_minutes" class="form-select">
                                @foreach([5, 10, 15, 30, 60] as $intervalOption)
                                    <option value="{{ $intervalOption }}" {{ (int) ($settings['ocr_auto_interval_minutes'] ?? 5) === $intervalOption ? 'selected' : '' }}>
                                        Mỗi {{ $intervalOption }} phút {{ $intervalOption === 5 ? '(Mặc định)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Thời gian nghỉ giữa mỗi tệp</label>
                            <select name="ocr_auto_delay_seconds" class="form-select">
                                @foreach([3, 5, 10, 15] as $delayOption)
                                    <option value="{{ $delayOption }}" {{ (int) ($settings['ocr_auto_delay_seconds'] ?? 5) === $delayOption ? 'selected' : '' }}>
                                        Nghỉ {{ $delayOption }} giây {{ $delayOption === 5 ? '(Nhẹ máy)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Khung giờ chạy định kỳ</label>
                            <select name="ocr_auto_schedule_mode" class="form-select">
                                <option value="always" {{ ($settings['ocr_auto_schedule_mode'] ?? 'always') === 'always' ? 'selected' : '' }}>Chạy dần cả ngày theo đợt nhỏ</option>
                                <option value="off_hours" {{ ($settings['ocr_auto_schedule_mode'] ?? 'always') === 'off_hours' ? 'selected' : '' }}>Chỉ chạy ngoài giờ hành chính (18h-7h &amp; T7/CN)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tự động thử lại tệp lỗi OCR</label>
                            <select name="ocr_auto_retry_failed" class="form-select">
                                <option value="0" {{ ($settings['ocr_auto_retry_failed'] ?? '0') == '0' ? 'selected' : '' }}>Không (Chỉ quét tệp chưa OCR)</option>
                                <option value="1" {{ ($settings['ocr_auto_retry_failed'] ?? '0') == '1' ? 'selected' : '' }}>Có (Thử lại cả tệp lỗi)</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <button type="submit" class="btn btn-danger px-4 fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i>Lưu cấu hình hệ thống
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD TIẾN ĐỘ & XỬ LÝ OCR HÀNG LOẠT -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-cogs text-primary me-2"></i>Tiến độ OCR toàn bộ CSDL &amp; Xử lý chạy ngầm</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge {{ $ocrStats['driver_available'] ? 'bg-success' : 'bg-danger' }}">
                        <i class="fas fa-server me-1"></i>Paperless-ngx: {{ $ocrStats['driver_available'] ? 'Sẵn sàng' : 'Chưa chạy' }}
                    </span>
                    <span class="badge {{ $ocrStats['worker_online'] ? 'bg-primary' : 'bg-secondary' }}"
                          title="{{ ! empty($ocrStats['worker_heartbeat']['updated_at']) ? 'Cập nhật lúc: '.\Carbon\Carbon::parse($ocrStats['worker_heartbeat']['updated_at'])->timezone(config('app.timezone'))->format('H:i:s d/m/Y') : 'Chưa có tín hiệu từ Worker' }}">
                        <i class="fas fa-microchip me-1"></i>Worker nền: {{ $ocrStats['worker_online'] ? 'Đang chạy' : 'Chưa chạy' }}
                    </span>
                    <span class="badge bg-info text-dark">
                        <i class="fas fa-layer-group me-1"></i>Hàng đợi: {{ number_format($ocrStats['queued_jobs']) }} job
                    </span>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1 small">
                        <span class="fw-semibold text-dark">
                            Tiến độ nhận diện toàn văn PDF (Văn bản chính + Phụ lục):
                            <strong class="text-success">{{ number_format($ocrStats['completed_pdfs']) }}</strong> / {{ number_format($ocrStats['total_pdfs']) }} tệp
                        </span>
                        <span class="fw-bold text-primary">{{ $ocrStats['percent'] }}%</span>
                    </div>
                    <div class="progress" style="height: 12px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $ocrStats['percent'] }}%;" aria-valuenow="{{ $ocrStats['percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                        <span><i class="fas fa-clock text-warning me-1"></i>Chưa OCR: <strong>{{ number_format($ocrStats['pending_pdfs']) }}</strong></span>
                        <span><i class="fas fa-spinner text-info me-1"></i>Đang xử lý: <strong>{{ number_format($ocrStats['processing_pdfs']) }}</strong></span>
                        <span><i class="fas fa-exclamation-triangle text-danger me-1"></i>Lỗi OCR: <strong>{{ number_format($ocrStats['failed_pdfs']) }}</strong></span>
                    </div>
                </div>

                @if(! empty($ocrStats['auto_status']['message']))
                    <div class="alert alert-light border small py-2 px-3 mb-3">
                        <i class="fas fa-history text-secondary me-1"></i>
                        <strong>Đợt chạy gần nhất:</strong> {{ $ocrStats['auto_status']['message'] }}
                        @if(! empty($ocrStats['auto_status']['last_checked_at']))
                            <span class="text-muted ms-2">({{ \Carbon\Carbon::parse($ocrStats['auto_status']['last_checked_at'])->timezone(config('app.timezone'))->format('H:i:s d/m/Y') }})</span>
                        @endif
                    </div>
                @endif

                <p class="text-muted small mb-3">
                    Hệ thống tự động quét và nhận diện dần các tệp PDF còn lại theo cấu hình ở mục 4 (ưu tiên tiến trình mức độ thấp để không làm treo máy). Bạn cũng có thể đẩy thêm thủ công một đợt vào hàng đợi nền tại đây:
                </p>
                <form action="{{ route('system.ocr.batch') }}" method="POST" class="row g-3 align-items-center">
                    @csrf
                    <div class="col-auto">
                        <label class="form-label fw-semibold small mb-0">Đẩy thêm thủ công vào hàng đợi:</label>
                    </div>
                    <div class="col-auto">
                        <select name="limit" class="form-select form-select-sm">
                            <option value="20">20 tệp PDF</option>
                            <option value="50" selected>50 tệp PDF</option>
                            <option value="100">100 tệp PDF</option>
                            <option value="200">200 tệp PDF</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary btn-sm fw-bold">
                            <i class="fas fa-play me-1"></i>Đưa vào hàng đợi nền
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
