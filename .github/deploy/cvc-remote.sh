#!/bin/bash
# Chạy TRÊN MÁY CHỦ, do .github/deploy/cvc-deploy.sh tải lên mỗi lần chạy rồi xóa.
# Không chứa thông tin máy chủ: mọi đường dẫn đến từ tham số (GitHub Secrets).
#
#   cvc-remote.sh <kind> <target> <wproot> last
#   cvc-remote.sh <kind> <target> <wproot> md5     <list>
#   cvc-remote.sh <kind> <target> <wproot> prepare <ts> <tgz> <list> <prev_commit> <new_commit>
#   cvc-remote.sh <kind> <target> <wproot> apply   <ts> <flags>
#   cvc-remote.sh <kind> <target> <wproot> restore <backup_id>
#   cvc-remote.sh <kind> <target> <wproot> record  <commit>
#
# kind: be (Laravel) | th (theme WordPress). flags: chuỗi có thể chứa migrate,config,composer.
set -uo pipefail
cd "$HOME" || exit 2

KIND=$1; TARGET=$2; WPROOT=$3; MODE=$4; RAW_T=$2; shift 4

# Đường dẫn trong Secrets có thể viết "~/x", "x" (tính từ thư mục nhà) hoặc "/x".
norm() { local p=${1#\~/}; case $p in /*) echo "$p" ;; *) echo "$HOME/$p" ;; esac; }
[ -n "$TARGET" ] || { echo "Thiếu đường dẫn đích."; exit 2; }
TARGET=$(norm "$TARGET")
[ "${TARGET%/}" != "${HOME%/}" ] || { echo "Đường dẫn đích không được là thư mục nhà."; exit 2; }
[ -n "$WPROOT" ] && [ "$WPROOT" != "-" ] && WPROOT=$(norm "$WPROOT")
STATE="$HOME/backups/.cvc-gha-$KIND-last"
WORK="$HOME/tmp/cvc-gha-$KIND"
SITE_HOST=${CVC_SITE_HOST:-congvienchuc.com}
API_HOST=${CVC_API_HOST:-api.congvienchuc.com}

# Không để lộ thư mục nhà (tên tài khoản) trong log.
say() { printf '%s\n' "$*" | sed "s#$HOME#~#g"; }
run() { "$@" 2>&1 | sed "s#$HOME#~#g"; return "${PIPESTATUS[0]}"; }

if [ ! -d "$TARGET" ]; then
  # Gợi ý mà không in đường dẫn (log repo theme là công khai).
  say "Không thấy thư mục đích. Gợi ý:"
  case $RAW_T in /*) say "- Secret là đường dẫn tuyệt đối." ;; \~/*) say "- Secret bắt đầu bằng ~/." ;; *) say "- Secret là đường dẫn tính từ thư mục nhà." ;; esac
  case $RAW_T in /*) [[ $RAW_T == "$HOME"/* ]] || say "- Đường dẫn tuyệt đối không nằm trong thư mục nhà của tài khoản SSH." ;; esac
  case $RAW_T in *\$*|*\`*|*\\*) say "- Secret có ký tự lạ (\$, \` hoặc \\)." ;; esac
  if [ "$KIND" = th ]; then
    if [ -d "$WPROOT" ]; then
      say "- Thư mục WordPress (CVC_WP_PATH) có tồn tại."
      [ -d "$WPROOT/wp-content/themes" ] && say "- Có wp-content/themes nhưng không có theme cong-vien-chuc." || say "- Thư mục WordPress không có wp-content/themes: có thể chưa phải public_html."
    else
      say "- Thư mục WordPress (CVC_WP_PATH) không tồn tại."
    fi
  else
    [ -d "$(dirname "$TARGET")" ] && say "- Thư mục cha có tồn tại, chỉ sai tên thư mục cuối." || say "- Thư mục cha cũng không tồn tại."
  fi
  exit 2
fi

http_code() { # $1 host, $2 path
  curl -s -o /dev/null -m 20 -w '%{http_code}' --resolve "$1:443:127.0.0.1" "https://$1$2" 2>/dev/null || echo 000
}

after_change() { # chạy sau khi chép file hoặc khôi phục; $1 = flags
  local flags=$1
  if [ "$KIND" = be ]; then
    cd "$TARGET" || return 1
    if [[ $flags == *config* ]] && [ -f bootstrap/cache/config.php ]; then
      run php artisan config:cache || return 1
    fi
    run php artisan route:cache >/dev/null || { say "route:cache lỗi"; return 1; }
    run php artisan --version >/dev/null || { say "Laravel không khởi động được"; return 1; }
  else
    cd "$WPROOT" || return 1
    # 28/12/2026: plugin LiteSpeed Cache tắt -> xóa cache qua đường dẫn có mã của theme (inc/cache-purge.php); không in đường dẫn.
    local pu; pu=$(wp eval 'if (function_exists("cvc_cache_purge_url")) echo cvc_cache_purge_url();' 2>/dev/null)
    if [ -n "$pu" ]; then
      [ "$(curl -s -m 20 -o /dev/null -w '%{http_code}' "$pu")" = 200 ] && say "Đã xóa cache LiteSpeed" || say "Cảnh báo: không xóa được cache LiteSpeed"
    fi
    run wp transient delete --all | tail -1
  fi
  return 0
}

health() { # $1 = file danh sách vừa chép (cho theme: kiểm tra file tĩnh)
  local c
  if [ "$KIND" = be ]; then
    c=$(http_code "$API_HOST" /up)
    say "Kiểm tra /up: $c"
    case $c in 5*) return 1 ;; 200) ;; *) say "Cảnh báo: /up không trả 200 (không khôi phục vì không phải lỗi 5xx)" ;; esac
  else
    c=$(http_code "$SITE_HOST" /)
    say "Kiểm tra trang chủ: $c"
    case $c in 5*) return 1 ;; esac
    local bad=0 f
    while IFS= read -r f; do
      case $f in *.css|*.js|*.png|*.jpg|*.jpeg|*.webp|*.svg|*.gif|*.woff|*.woff2|*.ttf|*.ico) ;; *) continue ;; esac
      c=$(http_code "$SITE_HOST" "/wp-content/themes/cong-vien-chuc/$f")
      [ "$c" = 200 ] || { say "File tĩnh $f trả $c"; bad=1; }
    done < "$1"
    [ $bad = 0 ] || return 1
  fi
  return 0
}

restore_dir() { # $1 = thư mục sao lưu
  local B=$1 f
  [ -d "$B" ] || { say "Không có bản sao lưu ${B##*/}"; return 2; }
  (cd "$B" && find . -type f ! -name '.cvc-*' -print0) | while IFS= read -r -d '' f; do
    mkdir -p "$TARGET/$(dirname "$f")" && cp -p "$B/$f" "$TARGET/$f"
  done
  if [ -f "$B/.cvc-new-files" ]; then
    while IFS= read -r f; do [ -n "$f" ] && rm -f "$TARGET/$f"; done < "$B/.cvc-new-files"
  fi
  [ -s "$B/.cvc-prev-commit" ] && cp "$B/.cvc-prev-commit" "$STATE"
  after_change "$(cat "$B/.cvc-flags" 2>/dev/null)" || return 3
  return 0
}

case $MODE in
last)
  [ -f "$STATE" ] && cat "$STATE"
  exit 0
  ;;
md5)
  LIST=$(norm "$1")
  cd "$TARGET" || exit 2
  while IFS= read -r f; do
    [ -n "$f" ] || continue
    if [ -f "$f" ]; then printf '%s %s\n' "$(tr -d '\r' < "$f" | md5sum | cut -c1-32)" "$f"; else printf 'MISSING %s\n' "$f"; fi
  done < "$LIST"
  ;;
prepare)
  TS=$1; TGZ=$(norm "$2"); LIST=$(norm "$3"); PREV=$4; NEW=$5
  B="$HOME/backups/$KIND-$TS"
  [ -e "$B" ] && { say "Bản sao lưu $KIND-$TS đã có, dừng."; exit 2; }
  rm -rf "$WORK-$TS" && mkdir -p "$WORK-$TS" "$B" || exit 2
  tar -xzf "$TGZ" -C "$WORK-$TS" || { say "Giải nén lỗi"; exit 2; }
  ERR=0
  while IFS= read -r -d '' f; do
    php -l "$f" >/dev/null 2>&1 || { run php -l "$f"; ERR=1; }
  done < <(find "$WORK-$TS" -name '*.php' -print0)
  if [ $ERR != 0 ]; then rm -rf "$WORK-$TS" "$B" "$TGZ"; say "Lỗi cú pháp PHP trên máy chủ, chưa đè file nào."; exit 3; fi
  cd "$TARGET" || exit 2
  : > "$B/.cvc-new-files"
  while IFS= read -r f; do
    [ -n "$f" ] || continue
    if [ -f "$f" ]; then mkdir -p "$B/$(dirname "$f")" && cp -p "$f" "$B/$f"; else echo "$f" >> "$B/.cvc-new-files"; fi
  done < "$LIST"
  cp "$LIST" "$B/.cvc-files"
  printf '%s\n' "$PREV" > "$B/.cvc-prev-commit"
  printf '%s\n' "$NEW" > "$B/.cvc-new-commit"
  rm -f "$TGZ"
  say "Đã lint và sao lưu: $KIND-$TS"
  ;;
apply)
  TS=$1; FLAGS=$2
  B="$HOME/backups/$KIND-$TS"
  [ -d "$WORK-$TS" ] && [ -d "$B" ] || { say "Thiếu bước chuẩn bị"; exit 2; }
  printf '%s\n' "$FLAGS" > "$B/.cvc-flags"
  fail() {
    say "LỖI: $1. Đang khôi phục từ $KIND-$TS..."
    restore_dir "$B"; case $? in 0) say "CVC_RESULT=restored" ;; 3) say "CVC_RESULT=restored-files-only" ;; *) say "CVC_RESULT=restore-failed" ;; esac
    rm -rf "$WORK-$TS"; exit 4
  }
  cp -r "$WORK-$TS/." "$TARGET/" || fail "chép file"
  # Theme: 644 như deploy-th.sh (file mang quyền 700 bị LiteSpeed trả 403). Backend giữ quyền từ tar (u=rwX,go=rX).
  if [ "$KIND" = th ]; then
    (cd "$WORK-$TS" && find . -type f -print0) | (cd "$TARGET" && xargs -0 -r chmod 644) || fail "đặt quyền file"
  fi
  rm -rf "$WORK-$TS"
  if [ "$KIND" = be ]; then
    cd "$TARGET" || fail "vào thư mục đích"
    if [[ $FLAGS == *composer* ]]; then
      run timeout 120 composer install --no-dev --no-interaction --no-progress 2>&1 | tail -5
      [ "${PIPESTATUS[0]}" = 0 ] || fail "composer install"
    fi
    if [[ $FLAGS == *migrate* ]]; then
      run php artisan migrate --force | tail -5
      [ "${PIPESTATUS[0]}" = 0 ] || fail "migrate (có thể đã chạy dở, kiểm tra bảng migrations)"
    fi
  fi
  after_change "$FLAGS" || fail "lệnh sau khi chép"
  health "$B/.cvc-files" || fail "kiểm tra sau deploy"
  printf '%s\n' "$(cat "$B/.cvc-new-commit")" > "$STATE"
  say "CVC_RESULT=ok"
  say "Đã deploy. Mã sao lưu: $KIND-$TS"
  ;;
restore)
  ID=$1
  case $ID in "$KIND"-[0-9]*) ;; *) say "Mã sao lưu phải có dạng $KIND-<số>"; exit 2 ;; esac
  case $ID in */*|*..*) say "Mã sao lưu không hợp lệ"; exit 2 ;; esac
  restore_dir "$HOME/backups/$ID"; case $? in 0) say "CVC_RESULT=restored" ;; 3) say "CVC_RESULT=restored-files-only"; exit 4 ;; *) say "CVC_RESULT=restore-failed"; exit 4 ;; esac
  ;;
record)
  mkdir -p "$HOME/backups" && printf '%s\n' "$1" > "$STATE"
  ;;
*)
  say "Chế độ không hợp lệ"; exit 2 ;;
esac
