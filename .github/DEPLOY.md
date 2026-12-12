# Tự deploy lên Hostinger bằng GitHub Actions

Merge vào `main` là GitHub tự deploy những file đã đổi lên máy chủ. Không cần máy PCTECH.
Có 2 workflow giống nhau về cách làm:

| Repo | Workflow | Deploy cái gì |
|---|---|---|
| `cong-vien-chuc` (backend) | `.github/workflows/deploy.yml` | file Laravel trong `app/ config/ database/ lang/ public/ resources/ routes/`, `bootstrap/app.php`, `bootstrap/providers.php`, `artisan`, `cvc-cron-wrapper.sh` |
| `cong-vien-chuc-wp` (theme) | `.github/workflows/deploy.yml` | mọi file trong `theme/cong-vien-chuc/`. Đổi ở `plugins/` hoặc `wp-content/` chỉ được cảnh báo, phải deploy tay |

Script dùng chung: `.github/deploy/cvc-deploy.sh` (chạy trên máy GitHub) và `.github/deploy/cvc-remote.sh` (tải lên máy chủ mỗi lần chạy, chạy xong thì xóa). Hai repo giữ **cùng một bản** của 2 file này.

## Các bước mỗi lần deploy

0. Lần chạy đầu tiên (máy chủ chưa ghi commit nào): so toàn bộ file trong phạm vi trên máy chủ với `main` và **chỉ báo cáo** trong tóm tắt file nào đang khác hoặc chưa có. Không đè file nào vì việc này.
1. Chọn commit gốc để so: commit đã deploy gần nhất (ghi trên máy chủ ở `~/backups/.cvc-gha-<be|th>-last`). Lần đầu chưa có thì dùng commit trước khi push. Chạy tay thì có thể nhập `base`.
2. Lấy danh sách file đổi từ commit gốc tới `main`. File bị xóa trong git **không** bị xóa trên máy chủ, chỉ liệt kê trong tóm tắt.
3. Backend: `composer.json`/`composer.lock` đổi thì dừng, trừ khi chạy tay với `allow_composer`.
4. `php -l` trên máy GitHub. Lỗi thì dừng, chưa đụng máy chủ.
5. So md5 file trên máy chủ với git (bỏ ký tự CR). File trên máy chủ phải trùng một phiên bản nào đó trong lịch sử git. Không trùng nghĩa là có người sửa tay trên máy chủ: dừng (giống `md5check.sh`). Chạy tay với `allow_drift` để vẫn đè.
6. Đóng gói với quyền `u=rwX,go=rX`, tải lên, `php -l` lại trên máy chủ, sao lưu file cũ vào `~/backups/<be|th>-<số>`.
7. Chép đè. Theme: `chmod 644`.
8. Backend: `composer install --no-dev` (nếu được phép), `migrate --force` (khi có file trong `database/migrations/`), `config:cache` (khi đổi `config/` và máy chủ đang cache config), `route:cache`, kiểm tra Laravel khởi động được, gọi `/up`.
   Theme: purge LiteSpeed, xóa transient, gọi trang chủ, gọi từng file tĩnh vừa đổi (phải 200, chống lỗi 403 ngày 16/10).
9. Bước 7–8 lỗi (hoặc `/up`, trang chủ trả 5xx, file tĩnh không trả 200) thì **tự khôi phục** file cũ từ bản sao lưu, xóa file mới thêm, chạy lại cache. Migration đã chạy thì **không** được hoàn tác.
10. Thành công thì ghi commit vào máy chủ để lần sau so từ đó.

## Khi deploy lỗi

- GitHub gửi email cho người merge, commit trên `main` hiện dấu ✗ đỏ. Mở tab **Actions** xem tóm tắt.
- Đã tự khôi phục: site chạy bản cũ. Sửa trong git rồi merge lại.
- Muốn quay lại bản trước sau khi deploy **thành công**: cách chuẩn là revert PR trên GitHub (merge bản revert sẽ tự deploy). Cách gấp: **Actions → Deploy … → Run workflow**, nhập `rollback` = mã sao lưu trong tóm tắt lần deploy đó (VD `be-1765450000123`). Sau đó vẫn phải revert trong git, nếu không lần merge sau sẽ đưa thay đổi đó lên lại.

## GitHub Secrets cần nhập

Vào repo trên GitHub → **Settings → Secrets and variables → Actions → New repository secret**. Secrets nhập riêng cho từng repo. Không dán khóa vào chat, issue hay file.

| Tên | Repo | Lấy giá trị ở đâu |
|---|---|---|
| `CVC_SSH_HOST` | cả 2 | dòng `CVC_SSH_HOST` trong file `cvc-deploy.env` |
| `CVC_SSH_PORT` | cả 2 | dòng `CVC_SSH_PORT` cùng file |
| `CVC_SSH_USER` | cả 2 | dòng `CVC_SSH_USER` cùng file |
| `CVC_SSH_KEY` | cả 2 | toàn bộ nội dung file khóa riêng mà `CVC_SSH_KEY` trỏ tới, gồm cả dòng `-----BEGIN…` và `-----END…`. Khóa phải không đặt mật khẩu |
| `CVC_SSH_KNOWN_HOSTS` | cả 2 (nên có) | chạy `ssh-keyscan -p <port> <host>` trên máy PCTECH, dán toàn bộ kết quả. Thiếu thì vẫn chạy nhưng không kiểm chứng được máy chủ |
| `CVC_BE_PATH` | backend | thư mục Laravel trên máy chủ, viết tính từ thư mục nhà (VD `apps/ten-thu-muc`) |
| `CVC_WP_PATH` | theme | thư mục gốc WordPress (`public_html`) trên máy chủ, tính từ thư mục nhà |

Nên tạo một khóa SSH riêng cho GitHub (thêm khóa công khai trong hPanel → SSH Access) thay vì dùng lại khóa của máy PCTECH, để có thể thu hồi riêng.

Chưa nhập Secrets thì workflow bỏ qua, không báo lỗi.

## Chạy tay

**Actions → Deploy backend / Deploy theme → Run workflow** (nhánh `main`):
- `base`: deploy mọi file đổi từ commit này tới `main` (dùng cho lần đầu, hoặc khi đã merge lúc chưa có Secrets).
- `rollback`: khôi phục một bản sao lưu.
- `allow_drift`: đè cả file bị sửa tay trên máy chủ.
- `allow_composer` (backend): cho chạy `composer install --no-dev`.

## Giới hạn

- Không có staging: mọi deploy là lên site thật.
- Không chạy lệnh dữ liệu (VD `questions:amendment-repair`). Việc đó vẫn làm qua SSH.
- Mỗi lệnh SSH bị cắt sau 170 giây (máy chủ giới hạn khoảng 175 giây).
- Các script cũ trong `docs/handoff/scripts/` vẫn dùng được. Deploy tay bằng script cũ không ghi commit, nên lần chạy Actions sau có thể gửi lại file đó: không sao, vì file trùng git thì không bị coi là sửa tay.
