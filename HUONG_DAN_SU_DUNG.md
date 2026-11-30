# HƯỚNG DẪN SỬ DỤNG PHẦN MỀM QUẢN LÝ VĂN BẢN PHÁP QUY

Tài liệu hướng dẫn chi tiết dành cho người dùng (`viewer`, `editor`) và quản trị viên (`admin`) sử dụng **Hệ thống Quản lý Văn bản Pháp luật** (phiên bản Laravel 12 tích hợp tìm kiếm toàn văn & nhận diện chữ OCR tự động qua Paperless-ngx).

---

## Mục lục

1. [Giới thiệu chung & Cách truy cập hệ thống](#1-giới-thiệu-chung--cách-truy-cập-hệ-thống)
2. [Đăng nhập, Tài khoản cá nhân & Phân quyền](#2-đăng-nhập-tài-khoản-cá-nhân--phân-quyền)
3. [Bảng điều khiển Tổng quan](#3-bảng-điều-khiển-tổng-quan)
4. [Tra cứu, Lọc & Tìm kiếm toàn văn (OCR)](#4-tra-cứu-lọc--tìm-kiếm-toàn-văn-ocr)
5. [Quản lý Văn bản & Bảo mật Văn bản Mật](#5-quản-lý-văn-bản--bảo-mật-văn-bản-mật)
6. [Hệ thống Nhận diện chữ OCR & Chạy ngầm định kỳ](#6-hệ-thống-nhận-diện-chữ-ocr--chạy-ngầm-định-kỳ)
7. [Báo cáo Thống kê, Sổ theo dõi, Nhập/Xuất dữ liệu & Mục lục ngân sách](#7-báo-cáo-thống-kê-sổ-theo-dõi-nhậpxuất-dữ-liệu--mục-lục-ngân-sách)
8. [Quản trị Danh mục, Người dùng & Hệ thống (Dành cho Admin)](#8-quản-trị-danh-mục-người-dùng--hệ-thống-dành-cho-admin)
9. [Xử lý sự cố thường gặp (FAQ)](#9-xử-lý-sự-cố-thường-gặp-faq)

---

## 1. Giới thiệu chung & Cách truy cập hệ thống

### 1.1. Trên máy chủ cài đặt phần mềm
- Mở trình duyệt web (Chrome, Edge, Firefox) và truy cập:
  - `http://documents.local` (hoặc `https://documents.local`)

### 1.2. Từ máy tính hoặc điện thoại khác trong cùng mạng LAN / Wi-Fi
Tùy theo kết nối mạng của thiết bị khách, hãy sử dụng **đúng tiền tố `http://`** (không dùng `https://`):

| Thiết bị / Mạng kết nối | Địa chỉ truy cập khuyến nghị | Ghi chú |
| --- | --- | --- |
| Máy tính cắm dây mạng cơ quan (LAN) | `http://172.17.42.90` | Hoặc `http://desktop-utague4` (nếu cùng lớp mạng `172.17`) |
| Điện thoại / Laptop bắt cùng Wi-Fi với máy chủ | `http://192.168.66.23` | Android không hỗ trợ `.local` qua trình duyệt nên dùng IP |
| iPhone / macOS cùng Wi-Fi | `http://documents.local` hoặc `http://192.168.66.23` | Tắt *iCloud Private Relay* nếu dùng `.local` |

> **Mẹo cho máy tính Windows dùng thường xuyên:** Có thể mở Notepad bằng quyền **Run as administrator**, mở tệp `C:\Windows\System32\drivers\etc\hosts` và thêm dòng `<IP máy chủ> documents.local` (ví dụ `172.17.42.90 documents.local`) để truy cập cố định bằng `http://documents.local`. *(Khuyến nghị đặt IP tĩnh cho máy chủ nếu chia sẻ liên lớp mạng như `172.17` và `172.16`.)*

---

## 2. Đăng nhập, Tài khoản cá nhân & Phân quyền

### 2.1. Đăng nhập & Đăng xuất
- Truy cập `/login`, nhập **Tên đăng nhập** (`username`) và **Mật khẩu**, sau đó nhấn đăng nhập.
- Để đăng xuất an toàn (đặc biệt khi dùng máy chung), nhấn nút **Đăng xuất** ở cuối thanh menu bên trái.

### 2.2. Hồ sơ cá nhân & Đổi mật khẩu
- **Hồ sơ cá nhân** (`/profile`): Nhấn vào ảnh đại diện ở góc trên bên phải hoặc mục **Hồ sơ cá nhân** trên menu để cập nhật họ tên, email, ảnh đại diện.
- **Đổi mật khẩu** (`/change-password`): Cho phép tự thay đổi mật khẩu đăng nhập của tài khoản hiện tại.

### 2.3. Bảng phân quyền theo vai trò
Hệ thống có 3 vai trò chính:

| Chức năng | Người xem (`viewer`) | Biên tập viên (`editor`) | Quản trị viên (`admin`) |
| --- | :---: | :---: | :---: |
| Xem tổng quan, danh sách, tìm kiếm, xem trước PDF, tải văn bản thường | ✅ | ✅ | ✅ |
| Đánh dấu quan trọng (⭐), lưu ghi chú cá nhân, xuất Excel, tra cứu MLNS | ✅ | ✅ | ✅ |
| Thêm mới / Chỉnh sửa / Chuyển văn bản vào Thùng rác | ❌ | ✅ | ✅ |
| Thêm nhanh Loại văn bản / Cơ quan ban hành | ❌ | ✅ | ✅ |
| Quản lý Tài liệu đính kèm, Văn bản liên quan, Lịch sử phiên bản, Chạy OCR thủ công | ❌ | ✅ | ✅ |
| **Xem, tìm kiếm và thao tác với Văn bản Mật / Nội bộ** | ❌ | ❌ | ✅ |
| Quản trị Danh mục, Gộp trùng, Nhập CSV, Thùng rác (Khôi phục / Xóa vĩnh viễn) | ❌ | ❌ | ✅ |
| Quản lý Người dùng, Phân quyền, Phiên đăng nhập, Sao lưu, Nhật ký, Cấu hình hệ thống | ❌ | ❌ | ✅ |

---

## 3. Bảng điều khiển Tổng quan

Ngay sau khi đăng nhập, trang **Tổng quan** (`/dashboard`) hiển thị nhanh tình hình văn bản của đơn vị:
- **4 thẻ thống kê đầu trang**:
  - **Tổng số văn bản**: Tổng lượng văn bản trong CSDL (nhấn *Xem tất cả* để mở danh sách).
  - **Còn hiệu lực**: Số văn bản đang áp dụng.
  - **Sắp hết hạn (30 ngày)**: Số văn bản có ngày hết hiệu lực nằm trong 30 ngày tới (nhấn *Xem chi tiết* để rà soát ngay).
  - **Hết hiệu lực**: Số văn bản đã hết hạn.
- **Biểu đồ trực quan**:
  - Biểu đồ cột/miền thể hiện số lượng văn bản ban hành trong **12 tháng gần nhất**.
  - Biểu đồ phân bổ văn bản theo **Trạng thái hiệu lực**.
- **Danh sách gần đây**: Hiển thị 10 văn bản mới cập nhật nhất và 8 hoạt động hệ thống gần nhất.

---

## 4. Tra cứu, Lọc & Tìm kiếm toàn văn (OCR)

Truy cập mục **Danh sách văn bản** (`/documents`) trên menu bên trái.

### 4.1. Tìm kiếm cơ bản & Tìm kiếm toàn văn (OCR)
Tại ô nhập từ khóa tìm kiếm, bạn có thể bật hoặc tắt công tắc gạt **Tìm toàn văn (OCR)** ngay bên dưới:

- **Chế độ mặc định (Tắt công tắc *Tìm toàn văn (OCR)*)**:
  - Hệ thống chỉ tìm trong **Số / Ký hiệu** và **Trích yếu nội dung**.
  - Cho kết quả nhanh, chính xác, tránh nhiễu khi chỉ cần tìm theo tiêu đề hoặc số hiệu văn bản.
  - Nhãn hiển thị: `Chỉ tìm số hiệu & trích yếu`.
- **Chế độ mở rộng (Bật công tắc *Tìm toàn văn (OCR)*)**:
  - Tìm kiếm xuyên suốt cả **Số / Ký hiệu**, **Trích yếu nội dung**, **toàn bộ nội dung chữ quét OCR của tệp PDF chính** và **toàn văn OCR của các phụ lục đính kèm**.
  - Khi khớp từ khóa trong nội dung OCR, hệ thống sẽ tự động trích đoạn văn bản xung quanh và **tô vàng từ khóa khớp** ngay dưới phần trích yếu trong bảng kết quả (`Khớp toàn văn tệp scan (OCR)`).
  - Nhãn hiển thị: `Đang tìm toàn văn (OCR)`.

> **Lưu ý:** Khi bạn đang nhập sẵn từ khóa mà gạt bật/tắt công tắc *Tìm toàn văn (OCR)*, hệ thống sẽ tự động lọc lại kết quả ngay lập tức.

### 4.2. Bộ lọc kết hợp & Lọc nhanh
- **Bộ lọc chi tiết**: Kết hợp lọc theo **Loại văn bản**, **Cơ quan ban hành**, **Trạng thái** (`Còn hiệu lực`, `Hết hiệu lực`, `Chưa có hiệu lực`), **Từ ngày / Đến ngày**, sau đó nhấn **Lọc**. Nhấn nút hoàn tác (biểu tượng quay vòng) để đặt lại toàn bộ bộ lọc.
- **Thanh Lọc nhanh**:
  - **Quan trọng** (`favorite=1`): Chỉ hiển thị các văn bản đã bấm dấu sao vàng ⭐.
  - **Sắp hết hạn (30 ngày)** (`expiring_soon=30`): Lọc các văn bản sắp hết hiệu lực trong 30 ngày tới.
  - **Năm ban hành**: Nhấn nhanh vào các nút năm gần nhất (vẫn giữ nguyên từ khóa và chế độ *Tìm toàn văn*).
- **Xuất Excel**: Nhấn nút **Xuất Excel** ở góc trên bên phải bảng danh sách để tải về danh sách đúng theo bộ lọc và chế độ tìm kiếm hiện tại.

---

## 5. Quản lý Văn bản & Bảo mật Văn bản Mật

### 5.1. Thêm văn bản mới (`/documents/create`) *(Admin / Editor)*
1. Nhấn **+ Thêm văn bản mới** trên menu hoặc nút **+ Thêm văn bản** trên thanh tiêu đề.
2. Nhập **Số / Ký hiệu văn bản** (bắt buộc). Bạn có thể nhấn nút **Kiểm tra** bên cạnh để hệ thống kiểm tra trùng lặp số hiệu trước khi lưu.
3. Chọn **Ngày ban hành**, **Loại văn bản**, **Cơ quan ban hành** (ô chọn có hỗ trợ gõ tìm nhanh; nhấn nút **+** bên cạnh để thêm nhanh loại văn bản hoặc cơ quan mới ngay tại chỗ mà không cần rời trang).
4. Nhập **Ngày có hiệu lực**, **Ngày hết hiệu lực**, **Trạng thái hiệu lực** (nếu *Ngày hết hiệu lực* đã ở quá khứ, hệ thống tự động chuyển trạng thái sang `Hết hiệu lực`).
5. Chọn **Tệp văn bản chính**:
   - Hỗ trợ: `.pdf`, `.doc`, `.docx`, `.xls`, `.xlsx`, `.png`, `.jpg`, `.jpeg`, `.zip`, `.rar`.
   - Dung lượng tối đa: **256 MB**.
   - Nếu là tệp PDF hoặc ảnh scan và tính năng OCR đang bật, hệ thống tự động đưa vào hàng đợi nhận diện chữ ngầm sau khi lưu.
6. Nhập **Trích yếu nội dung** (bắt buộc) và nhấn **Lưu văn bản**.

### 5.2. Khóa Văn bản Mật / Nội bộ (Chỉ Admin được đọc)
Ở cuối biểu mẫu Thêm mới và Chỉnh sửa văn bản có công tắc:
- **Văn bản nội bộ / Mật (Khóa quyền xem: Chỉ tài khoản Quản trị viên - Admin mới đọc được)**.
- **Tự động nhận diện**: Ngoài việc tích chọn thủ công, hệ thống tự động đánh dấu Mật nếu **Số / Ký hiệu văn bản** chứa ký hiệu `-M`, `/M`, ` M ` hoặc chữ `MẬT` (không phân biệt hoa/thường).
- **Cơ chế bảo vệ**:
  - Người dùng vai trò `editor` và `viewer` sẽ không thấy văn bản Mật trong danh sách hay kết quả tìm kiếm; nếu truy cập trực tiếp qua đường dẫn xem, sửa, tải tệp, tải ZIP phụ lục hoặc chạy OCR sẽ bị chặn với lỗi `403`.
  - Chỉ tài khoản `admin` mới nhìn thấy huy hiệu đỏ `MẬT` và có quyền xem/tải.

### 5.3. Trang Chi tiết văn bản (`/documents/{id}`)
Tại trang chi tiết văn bản, bạn có thể thực hiện các thao tác:
- **Đánh dấu quan trọng (⭐)** và **Ghi chú cá nhân / Theo dõi thực hiện** (nhập nội dung và bấm **Lưu ghi chú**).
- **Xem trước tài liệu chính**: Hiển thị trực tiếp tệp PDF hoặc hình ảnh ngay trên trình duyệt. Nếu văn bản đã OCR xong, hệ thống tự ưu tiên hiển thị bản **Searchable PDF** (cho phép nhấn `Ctrl+F` tìm chữ trực tiếp và bôi đen sao chép chữ trên bản scan) và có nút chuyển sang **Bản scan gốc** hoặc **Mở trong tab mới**.
- **Tải tệp**: Nhấn **Tải gốc**, **Searchable PDF**, hoặc **Tải trọn bộ (.ZIP)** (gồm tệp chính + tất cả phụ lục đính kèm).
- **4 tab quản lý mở rộng bên dưới**:
  1. **Tài liệu đính kèm**: Tải lên, phân loại (`Biểu mẫu`, `Excel tính toán`, `Công văn tham khảo`, `Bản trích điều khoản`, `Ghi chú`, `Khác`), tải xuống hoặc xóa từng phụ lục.
  2. **Văn bản liên quan**: Tìm kiếm và gắn kết mối quan hệ hai chiều (`Thay thế cho văn bản`, `Sửa đổi, bổ sung cho`, `Hướng dẫn thực hiện`, `Bãi bỏ văn bản`, `Căn cứ / Tham khảo`).
  3. **Lịch sử phiên bản**: Lưu mới các phiên bản (`v2.0`, mô tả thay đổi, tệp đính kèm). Ngoài ra, mỗi khi bạn *Chỉnh sửa* thay đổi tệp chính hoặc trích yếu, hệ thống tự động tạo bản sao lưu phiên bản cũ.
  4. **Toàn văn nhận diện OCR**: Xem toàn bộ văn bản chữ đã bóc tách, thời gian xử lý, nút **Sao chép toàn bộ văn bản** hoặc bấm **Chạy lại OCR** ngay lập tức.

### 5.4. Chỉnh sửa, Xóa & Thùng rác
- Nhấn **Chỉnh sửa** để cập nhật thông tin văn bản; nhấn **Xóa** để chuyển văn bản vào **Thùng rác** (xóa mềm, chưa mất dữ liệu ngay).
- Tài khoản `admin` vào mục **Thùng rác** (`/documents/trash`) để **Khôi phục** văn bản hoặc **Xóa vĩnh viễn**.

---

## 6. Hệ thống Nhận diện chữ OCR & Chạy ngầm định kỳ

Phần mềm kết nối với dịch vụ **Paperless-ngx** (chạy qua Docker tại `http://127.0.0.1:8000`) hoặc các driver dự phòng (`Local OCRmyPDF + Tesseract`, `AI Vision OCR`) để chuyển PDF scan thành văn bản tìm kiếm được và tạo tệp **Searchable PDF**.

### 6.1. Các cơ chế chạy OCR
1. **Tự động khi thêm/cập nhật tệp**: Đưa văn bản mới vào hàng đợi xử lý nền.
2. **Chạy OCR thủ công trên từng văn bản / phụ lục**: Bấm nút **Chạy OCR** tại trang chi tiết văn bản để xử lý ngay đồng bộ (thời gian chờ tối đa 300 giây cho tệp lớn).
3. **OCR tự động định kỳ chạy ngầm cho toàn bộ CSDL (Chống treo máy)**:
   - Hệ thống Windows chạy nền tiến trình ẩn `scripts/ocr_background_worker.py` (tự khởi động cùng Windows, mức ưu tiên CPU thấp `BELOW_NORMAL_PRIORITY_CLASS`) để gọi lệnh `php artisan schedule:run` mỗi 60 giây và xử lý hàng đợi khi Paperless-ngx sẵn sàng.
   - Lệnh `ocr:process-pending` chạy định kỳ mỗi 5 phút theo từng đợt nhỏ (mặc định **3 tệp PDF/đợt**, nghỉ **5 giây** giữa mỗi tệp), xử lý tuần tự cả tệp chính và phụ lục PDF chưa OCR, tự bỏ qua an toàn nếu Paperless-ngx đang tắt và tự phục hồi các bản ghi bị kẹt `processing` quá 15 phút.

### 6.2. Cấu hình & Theo dõi tiến độ (Admin)
Vào **Cấu hình hệ thống** (`/system/settings`), tìm đến:
- **Mục 3. Nhận diện tài liệu scan (OCR & Paperless-ngx)**: Bật/tắt OCR, chọn Driver (`paperless_ngx`, `local`, `ai_vision`), ngôn ngữ (`vie+eng`), URL và API Token Paperless-ngx.
- **Mục 4. Cấu hình OCR tự động định kỳ chạy ngầm (Chống treo máy)**:
  - **Chế độ chạy ngầm định kỳ**: `Bật` hoặc `Tạm dừng`.
  - **Số tệp PDF xử lý mỗi đợt**: `1`, `2`, `3` (khuyên dùng), `5`, `10` tệp.
  - **Chu kỳ lặp lại**: `5` (mặc định), `10`, `15`, `30`, `60` phút.
  - **Thời gian nghỉ giữa mỗi tệp**: `3`, `5` (nhẹ máy), `10`, `15` giây.
  - **Khung giờ chạy định kỳ**: *Chạy dần cả ngày theo đợt nhỏ* hoặc *Chỉ chạy ngoài giờ hành chính (18h-7h & T7/CN)*.
  - **Tự động thử lại tệp lỗi OCR**: Bật hoặc tắt việc tự quét lại các tệp từng lỗi trước đó.
  - Sau khi chỉnh sửa, nhấn **Lưu cấu hình hệ thống** để áp dụng ngay.
- **Khung Tiến độ OCR toàn bộ CSDL & Xử lý chạy ngầm**:
  - Hiển thị huy hiệu trạng thái trực tiếp: **Paperless-ngx** (`Sẵn sàng` / `Chưa chạy`), **Worker nền** (`Đang chạy` / `Chưa chạy`), **Hàng đợi** (số job đang đợi).
  - Thanh phần trăm tiến độ OCR PDF (`Đã hoàn tất / Tổng số PDF`), số lượng **Chưa OCR**, **Đang xử lý**, **Lỗi OCR**, và thông báo **Đợt chạy gần nhất**.
  - Có nút đẩy thêm thủ công một đợt `20 / 50 / 100 / 200` tệp PDF vào hàng đợi nền nếu cần.

---

## 7. Báo cáo Thống kê, Sổ theo dõi, Nhập/Xuất dữ liệu & Mục lục ngân sách

- **Báo cáo thống kê** (`/reports`): Chọn năm cần xem để thống kê số lượng văn bản theo **Loại văn bản**, **Top 10 Cơ quan ban hành** và **Trạng thái hiệu lực**.
- **Sổ theo dõi văn bản** (`/reports/print-register`): Lọc theo khoảng ngày ban hành, loại văn bản và nhấn **In sổ theo dõi** (hỗ trợ định dạng trang in) hoặc **Xuất Excel**.
- **Xuất Excel / CSV** (`/reports/export`): Xuất danh sách văn bản (đầy đủ 10 cột gồm STT, Số/Ký hiệu, Ngày BH, Loại VB, Cơ quan BH, Trích yếu, Ngày HL, Ngày hết hạn, Trạng thái, Đường dẫn tệp) sang `.xlsx` hoặc `.csv` (có BOM UTF-8 tránh lỗi font tiếng Việt).
- **Nhập dữ liệu từ CSV** (`/reports/import`) *(Admin)*: Nhập hàng loạt danh mục văn bản từ tệp `.csv` (tối đa **10 MB**, bỏ dòng tiêu đề đầu tiên) với 5 cột đúng thứ tự:
  1. `Số / Ký hiệu văn bản` *(Bắt buộc)*
  2. `Ngày ban hành` *(Định dạng `YYYY-MM-DD` hoặc `DD/MM/YYYY`)*
  3. `Tên loại văn bản` *(Tự tạo mới nếu chưa có, mặc định "Công văn")*
  4. `Tên cơ quan ban hành` *(Tự tạo mới nếu chưa có, mặc định "Khác")*
  5. `Trích yếu nội dung` *(Bắt buộc)*
- **Mục lục ngân sách (MLNS)** (`/reports/mlns`): Tra cứu nhanh mã chương, loại, khoản, mục và tiểu mục theo tên hoặc mô tả.

---

## 8. Quản trị Danh mục, Người dùng & Hệ thống (Dành cho Admin)

Các mục sau chỉ hiển thị với tài khoản **Admin**:
- **Loại văn bản** (`/categories/types`) & **Cơ quan ban hành** (`/categories/authorities`): Thêm, sửa, xóa danh mục (chặn xóa nếu còn văn bản liên quan để tránh mất liên kết).
- **Gộp danh mục trùng** (`/categories/merge`): Chọn 1 danh mục chính giữ lại và tích chọn các danh mục trùng/gõ sai chính tả để chuyển toàn bộ văn bản sang danh mục chính và xóa bản trùng lặp một cách an toàn.
- **Quản lý người dùng** (`/users`): Tạo mới, sửa thông tin, đặt lại mật khẩu, gán vai trò (`admin`, `editor`, `viewer`) hoặc xóa tài khoản.
- **Phân quyền & Phiên đăng nhập** (`/permissions`, `/sessions`): Xem/bật/tắt ma trận quyền theo vai trò và theo dõi/thu hồi phiên đăng nhập đang hoạt động.
- **Sao lưu CSDL & Tối ưu bảng** (`/system/backups`): Nhấn **Tạo bản sao lưu ngay** để xuất toàn bộ CSDL ra tệp `.sql` lưu trong `backups/`, tải về máy cá nhân, xóa bản cũ, hoặc nhấn **Tối ưu hóa bảng** (`OPTIMIZE TABLE`).
- **Nhật ký hệ thống** (`/system/logs`): Tra cứu lịch sử thao tác (thêm/sửa/xóa văn bản, chạy OCR, xuất/nhập dữ liệu, thay đổi cài đặt...) lọc theo từ khóa hoặc người dùng.
- **Thông tin máy chủ** (`/system/info`): Xem nhanh phiên bản PHP, Laravel, MySQL/MariaDB, giới hạn dung lượng upload (`upload_max_filesize`, `post_max_size`), thời gian thực thi tối đa và tổng số bản ghi.

---

## 9. Xử lý sự cố thường gặp (FAQ)

### 9.1. Báo lỗi *"Quá trình nhận diện OCR không thành công. Vui lòng kiểm tra lại dịch vụ Paperless-ngx"*
- **Nguyên nhân phổ biến nhất**: **Docker Desktop** trên máy chủ chưa được bật nên dịch vụ Paperless-ngx ở cổng `8000` chưa chạy.
- **Cách xử lý**:
  1. Mở ứng dụng **Docker Desktop** trên máy chủ và chờ khoảng 30–60 giây để 3 container (`webserver`, `db`, `broker`) khởi động xong.
  2. Vào **Docker Desktop → Settings → General** và bật tùy chọn **"Start Docker Desktop when you sign in to your computer"** để tự khởi động mỗi khi mở máy.
  3. Quay lại trang chi tiết văn bản và nhấn **Chạy OCR** (hoặc chờ Worker nền tự quét trong đợt tiếp theo).

### 9.2. Điện thoại hoặc máy tính khác trong mạng không vào được `http://documents.local`
- Kiểm tra lại thiết bị đang dùng đúng lớp mạng chưa và nhập trực tiếp địa chỉ IP kèm tiền tố `http://`:
  - Cùng Wi-Fi: `http://192.168.66.23`
  - Cùng mạng dây bệnh viện: `http://172.17.42.90`
- Không gõ `https://` khi truy cập bằng IP.

### 9.3. Kiểm tra nhanh trạng thái tiến trình chạy ngầm trên máy chủ
- Vào **Cấu hình hệ thống** (`/system/settings`) và xem 3 huy hiệu ở khung **Tiến độ OCR toàn bộ CSDL & Xử lý chạy ngầm**:
  - **Paperless-ngx**: Phải hiển thị màu xanh *Sẵn sàng*.
  - **Worker nền**: Phải hiển thị màu xanh *Đang chạy*.
- Nhật ký chi tiết của Worker nền được lưu tại `storage/logs/ocr_worker.log` và trạng thái đợt quét gần nhất lưu tại `storage/framework/ocr_auto_status.json`.
- Ngoài ra, hệ thống có lệnh tự động quét văn bản hết hạn (`php artisan documents:check-expiry`) chạy hàng ngày lúc `00:00` để chuyển các văn bản quá `expired_date` sang trạng thái `Hết hiệu lực`.
