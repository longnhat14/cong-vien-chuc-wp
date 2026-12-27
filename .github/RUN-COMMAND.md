# Chạy lệnh WordPress (GitHub Actions)

Chạy một lệnh có sẵn trên WordPress qua SSH + WP-CLI, dùng chung Secrets của deploy theme (`CVC_SSH_*`, `CVC_WP_PATH`).
Chỉ chạy lệnh trong danh sách. Không nhận lệnh gõ tự do. Chỉ chạy từ nhánh `main`.

Cách chạy: GitHub → repo `cong-vien-chuc-wp` → **Actions** → **Chạy lệnh WordPress** → **Run workflow** → chọn lệnh.

| Lệnh | Làm gì | Ghi? |
|---|---|---|
| `bai-moi-xem` | Kiểm 4 slug bài mới chưa có trong WordPress; xem bài tham chiếu (chuyên mục, tác giả) | Không |
| `bai-moi-dang-01` … `04` | Tạo ĐÚNG 1 bài mới (trạng thái publish) từ `.github/run/noi-dung/<số>.html`, chuyên mục và tác giả lấy theo bài tham chiếu. Slug đã có thì dừng. | Có: gõ lại tên lệnh vào ô `confirm`; sao lưu bảng posts + postmeta trước |
| `bai-kd-xem` | Bài kinh nghiệm thi vòng 1 Khương Đình 27/12/2026 (`noi-dung-kd/`): kiểm slug, bài tham chiếu, Rank Math, mã trả về của các liên kết nội bộ, ảnh | Không |
| `bai-kd-nhap` | Lưu bài đó ở trạng thái **nháp** + tải 3 ảnh vào thư viện (chạy lại = thay nội dung nháp, dùng lại ảnh). In link xem trước. | Có (nháp, khách không thấy) |
| `bai-kd-dang` | Đăng bài nháp đó (draft → publish). Chỉ khi anh Nhật đồng ý đăng. | Có |

Lệnh ghi chỉ chạy khi anh Nhật đồng ý đăng. Gỡ bài: đưa post vào thùng rác trong wp-admin. Log trên máy chủ: `~/backups/cvc-run-logs/`, sao lưu: `~/backups/cvc-wp-bai/`.
Nội dung bài lấy từ Markdown trong repo backend `docs/noi-dung/bai-viet-moi/` (PR #12), chuyển sang HTML bằng pandoc.
