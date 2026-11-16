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

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <button type="submit" class="btn btn-danger px-4 fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i>Lưu cấu hình hệ thống
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- CARD XỬ LÝ OCR HÀNG LOẠT -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-cogs text-primary me-2"></i>Công cụ xử lý OCR hàng loạt cho tài liệu cũ</h6>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small mb-3">
                    Hệ thống sẽ quét các văn bản đã có tệp đính kèm nhưng chưa được nhận diện OCR (hoặc nhận diện thất bại trước đó) và đưa vào hàng đợi để tiến hành bóc tách toàn văn ngầm.
                </p>
                <form action="{{ route('system.ocr.batch') }}" method="POST" class="row g-3 align-items-center">
                    @csrf
                    <div class="col-auto">
                        <label class="form-label fw-semibold small mb-0">Số lượng văn bản mỗi đợt:</label>
                    </div>
                    <div class="col-auto">
                        <select name="limit" class="form-select form-select-sm">
                            <option value="20">20 văn bản</option>
                            <option value="50" selected>50 văn bản</option>
                            <option value="100">100 văn bản</option>
                            <option value="200">200 văn bản</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary btn-sm fw-bold">
                            <i class="fas fa-play me-1"></i>Chạy OCR hàng loạt
                        </button>
                    </div>
                </form>
            </div>
        </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
