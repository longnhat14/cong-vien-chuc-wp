#!/bin/bash
# Chạy trên máy GitHub Actions. Thay cho scripts/deploy-be.sh / deploy-th.sh + md5check.sh + lint.sh,
# nhưng tự tính danh sách file từ git và đọc thông tin kết nối từ GitHub Secrets.
# KHÔNG in host, tài khoản, đường dẫn hay khóa. Không ghi thông tin máy chủ vào repo.
#
# Biến môi trường (workflow đặt):
#   KIND            be | th
#   SRC_DIR         thư mục nguồn trong repo ("." cho backend, "theme/cong-vien-chuc" cho theme)
#   INCLUDE_RE      biểu thức chính quy (ERE) chọn file được deploy, tính từ SRC_DIR
#   WARN_RE         (tùy chọn) file khớp mẫu này mà đổi thì chỉ cảnh báo "cần deploy tay"
#   CVC_SSH_HOST CVC_SSH_PORT CVC_SSH_USER CVC_SSH_KEY [CVC_SSH_KNOWN_HOSTS]   (Secrets)
#   TARGET_PATH     thư mục đích trên máy chủ (Secret)
#   WP_PATH         thư mục WordPress trên máy chủ (Secret, chỉ theme dùng)
#   EVENT_BEFORE    commit trước khi push (tự có khi push)
#   INPUT_BASE INPUT_ROLLBACK INPUT_ALLOW_DRIFT INPUT_ALLOW_COMPOSER   (khi chạy tay)
set -euo pipefail

SUMMARY=${GITHUB_STEP_SUMMARY:-/dev/null}
note() { echo "$*"; echo "$*" >> "$SUMMARY"; }
die() { echo "::error::$*"; echo "**Lỗi:** $*" >> "$SUMMARY"; exit 1; }

HERE=$(cd "$(dirname "$0")" && pwd)
HEAD=$(git rev-parse HEAD)
: "${KIND:?}" "${SRC_DIR:?}" "${INCLUDE_RE:?}"
echo "## Deploy $KIND · $(git rev-parse --short HEAD)" >> "$SUMMARY"

# 1. Secrets. Chưa nhập gì thì bỏ qua (để lần merge đầu tiên không báo đỏ).
if [ -z "${CVC_SSH_HOST:-}${CVC_SSH_USER:-}${CVC_SSH_KEY:-}" ]; then
  note "Chưa nhập GitHub Secrets nên bỏ qua deploy. Xem .github/DEPLOY.md."
  exit 0
fi
# Bỏ khoảng trắng, CR, xuống dòng và dấu nháy thừa ở đầu/cuối (hay dính vào khi dán từ Windows).
trim() { local x; x=$(printf '%s' "$1" | tr -d '\r'); x="${x#"${x%%[![:space:]]*}"}"; x="${x%"${x##*[![:space:]]}"}"; x=${x#[\"\']}; x=${x%[\"\']}; printf '%s' "$x"; }
for v in CVC_SSH_HOST CVC_SSH_PORT CVC_SSH_USER TARGET_PATH WP_PATH; do [ -n "${!v:-}" ] && printf -v "$v" '%s' "$(trim "${!v}")"; done
# Theme: dựng lại đường dẫn theme từ CVC_WP_PATH đã làm sạch (workflow ghép từ giá trị thô).
[ "$KIND" = th ] && [ -n "${WP_PATH:-}" ] && TARGET_PATH="${WP_PATH%/}/wp-content/themes/cong-vien-chuc"
for v in CVC_SSH_HOST CVC_SSH_PORT CVC_SSH_USER CVC_SSH_KEY TARGET_PATH; do
  n=$v; [ "$v" = TARGET_PATH ] && { [ "$KIND" = be ] && n=CVC_BE_PATH || n=CVC_WP_PATH; }
  [ -n "${!v:-}" ] || die "Thiếu Secret $n (xem .github/DEPLOY.md)."
done

# 2. SSH (một kết nối dùng lại cho mọi lệnh).
mkdir -p ~/.ssh && chmod 700 ~/.ssh
printf '%s\n' "$CVC_SSH_KEY" | tr -d '\r' > ~/.ssh/cvc_key && chmod 600 ~/.ssh/cvc_key
if [ -n "${CVC_SSH_KNOWN_HOSTS:-}" ]; then
  printf '%s\n' "$CVC_SSH_KNOWN_HOSTS" | tr -d '\r' > ~/.ssh/known_hosts
  HK=(-o StrictHostKeyChecking=yes)
else
  echo "::warning::Chưa có Secret CVC_SSH_KNOWN_HOSTS nên không kiểm chứng được máy chủ (xem .github/DEPLOY.md)."
  HK=(-o StrictHostKeyChecking=accept-new)
fi
OPTS=(-i ~/.ssh/cvc_key -o BatchMode=yes -o ConnectTimeout=20 -o ServerAliveInterval=15 -o LogLevel=ERROR
      -o ControlMaster=auto -o "ControlPath=$HOME/.ssh/cm-%C" -o ControlPersist=600 "${HK[@]}")
RHOST="$CVC_SSH_USER@$CVC_SSH_HOST"
ssh_() { timeout 170 ssh "${OPTS[@]}" -p "$CVC_SSH_PORT" "$RHOST" "$@" < /dev/null; }
scp_() { timeout 170 scp -q "${OPTS[@]}" -P "$CVC_SSH_PORT" "$@"; }

RUN="${GITHUB_RUN_ID:-$$}-${GITHUB_RUN_ATTEMPT:-1}"
REMOTE="tmp/cvc-gha-$KIND-$RUN.sh"
WPR=${WP_PATH:--}
cleanup() { ssh_ "rm -f '$REMOTE' 'tmp/cvc-gha-$KIND-$RUN.list' 'tmp/cvc-gha-$KIND-$RUN.tgz'" >/dev/null 2>&1 || true; ssh -O exit "${OPTS[@]}" -p "$CVC_SSH_PORT" "$RHOST" >/dev/null 2>&1 || true; rm -f ~/.ssh/cvc_key; }
trap cleanup EXIT
ssh_ "mkdir -p tmp backups" || die "Không kết nối SSH được (kiểm tra Secrets host/port/user/key)."
scp_ "$HERE/cvc-remote.sh" "$RHOST:$REMOTE" || die "Không tải được script lên máy chủ."
# Đường dẫn đích đi qua biến môi trường của lệnh từ xa; mỗi tham số được trích dẫn riêng.
remote() {
  local q="" a
  for a in "$@"; do q+=" $(printf %q "$a")"; done
  timeout 170 ssh "${OPTS[@]}" -p "$CVC_SSH_PORT" "$RHOST" \
    "CVC_T=$(printf %q "$TARGET_PATH"); CVC_W=$(printf %q "$WPR"); bash '$REMOTE' '$KIND' \"\$CVC_T\" \"\$CVC_W\"$q" < /dev/null
}

# 3. Khôi phục bằng tay.
if [ -n "${INPUT_ROLLBACK:-}" ]; then
  [[ $INPUT_ROLLBACK =~ ^$KIND-[0-9]+$ ]] || die "Mã sao lưu phải có dạng $KIND-<số>."
  out=$(remote restore "$INPUT_ROLLBACK" 2>&1) || true
  echo "$out"
  grep -q 'CVC_RESULT=restored$' <<<"$out" || die "Khôi phục $INPUT_ROLLBACK không trọn vẹn (xem log). Site có thể đang lỗi."
  note "Đã khôi phục $INPUT_ROLLBACK. Nhớ revert commit tương ứng trên main, nếu không lần merge sau sẽ deploy lại."
  exit 0
fi

PFX0=""; [ "$SRC_DIR" != "." ] && PFX0="$SRC_DIR/"

# 4. Chọn commit gốc để so: nhập tay > commit đã deploy gần nhất (ghi trên máy chủ) > commit trước khi push.
valid() { [ -n "$1" ] && [[ $1 =~ ^[0-9a-f]{7,40}$ ]] && git cat-file -e "$1^{commit}" 2>/dev/null && git merge-base --is-ancestor "$1" "$HEAD"; }
if ! LAST=$(remote last); then
  echo "$LAST"
  die "Không thấy thư mục đích trên máy chủ (kiểm tra Secret $( [ "$KIND" = be ] && echo CVC_BE_PATH || echo CVC_WP_PATH ); xem gợi ý ở dòng trên)."
fi
LAST=$(tr -d '[:space:]' <<<"$LAST")
BASE=""
if [ -n "${INPUT_BASE:-}" ]; then
  BASE=$(git rev-parse --verify -q "${INPUT_BASE}^{commit}" || true)
  valid "$BASE" || die "Không dùng được commit gốc '$INPUT_BASE' (phải là commit cũ hơn trên main)."
elif valid "$LAST"; then
  BASE=$LAST
elif valid "${EVENT_BEFORE:-}"; then
  BASE=$EVENT_BEFORE
else
  die "Chưa biết commit nào đang chạy trên máy chủ. Chạy tay workflow này và nhập 'base' = commit cuối đã deploy."
fi
# Lần chạy đầu (máy chủ chưa ghi commit nào): so toàn bộ file trong phạm vi với main, CHỈ báo cáo.
# Cho biết file nào trên máy chủ đang khác main (chưa deploy, hoặc sửa tay) để anh quyết định.
if [ -z "$LAST" ] && [ -z "${INPUT_BASE:-}" ]; then
  ALL=$(mktemp)
  git -c core.quotepath=off ls-files -- "$SRC_DIR" | while IFS= read -r p; do
    r=${p#"$PFX0"}; [[ $r =~ $INCLUDE_RE ]] && printf '%s\n' "$r"
  done > "$ALL" || true
  scp_ "$ALL" "$RHOST:tmp/cvc-gha-$KIND-$RUN.list" || die "Không tải được danh sách file."
  BSUMS=$(remote md5 "tmp/cvc-gha-$KIND-$RUN.list") || die "Không đọc được md5 trên máy chủ."
  same=0; DIFF=(); MISS=()
  while read -r sum rel; do
    [ -n "$rel" ] || continue
    if [ "$sum" = MISSING ]; then MISS+=("$rel"); continue; fi
    if [ "$(git show "$HEAD:$PFX0$rel" | tr -d '\r' | md5sum | cut -c1-32)" = "$sum" ]; then same=$((same+1)); else DIFF+=("$rel"); fi
  done <<<"$BSUMS"
  note "Lần chạy đầu: so $(wc -l < "$ALL") file với main. Trùng: $same. Khác: ${#DIFF[@]}. Máy chủ chưa có: ${#MISS[@]}."
  if [ ${#DIFF[@]} -gt 0 ] || [ ${#MISS[@]} -gt 0 ]; then
    echo "::warning::Máy chủ đang khác main ở $(( ${#DIFF[@]} + ${#MISS[@]} )) file (xem tóm tắt). Lần này không đụng tới các file đó."
    [ ${#DIFF[@]} -gt 0 ] && { echo "File trên máy chủ khác main:"; printf -- '- `%s`\n' "${DIFF[@]}"; } >> "$SUMMARY"
    [ ${#MISS[@]} -gt 0 ] && { echo "File có trong main nhưng máy chủ chưa có:"; printf -- '- `%s`\n' "${MISS[@]}"; } >> "$SUMMARY"
  fi
fi

note "So từ \`${BASE:0:7}\` tới \`${HEAD:0:7}\`."
if [ "$BASE" = "$HEAD" ]; then note "Không có gì mới để deploy."; exit 0; fi

# 5. Danh sách file.
PFX=""; [ "$SRC_DIR" != "." ] && PFX="$SRC_DIR/"
DEPLOY=(); DELETED=(); SKIPPED=(); FLAGS=""
while IFS=$'\t' read -r st path; do
  rel=${path#"$PFX"}
  if [ "$st" = D ]; then DELETED+=("$rel"); continue; fi
  if [ "$KIND" = be ] && [[ $rel =~ ^composer\.(json|lock)$ ]]; then
    [ "${INPUT_ALLOW_COMPOSER:-false}" = true ] || die "composer.json/composer.lock đã đổi. Chạy tay workflow với allow_composer để chạy composer install --no-dev trên máy chủ."
    DEPLOY+=("$rel"); FLAGS+=",composer"; continue
  fi
  if [[ $rel =~ $INCLUDE_RE ]]; then DEPLOY+=("$rel"); else SKIPPED+=("$rel"); fi
done < <(git -c core.quotepath=off diff --no-renames --name-status "$BASE" "$HEAD" -- "$SRC_DIR")

if [ "$KIND" = be ]; then
  for f in "${DEPLOY[@]}"; do
    case $f in database/migrations/*) [[ $FLAGS == *migrate* ]] || FLAGS+=",migrate" ;; config/*) [[ $FLAGS == *config* ]] || FLAGS+=",config" ;; esac
  done
fi
FLAGS=${FLAGS#,}; [ -n "$FLAGS" ] || FLAGS=none

if [ -n "${WARN_RE:-}" ]; then
  n=$(git diff --name-only "$BASE" "$HEAD" | grep -Ec "$WARN_RE" || true)
  [ "$n" -gt 0 ] && { echo "::warning::$n file đổi ngoài thư mục được deploy tự động (plugin, drop-in...). Cần deploy tay."; note "Cần deploy tay: $n file ngoài phạm vi tự động."; }
fi
[ ${#SKIPPED[@]} -gt 0 ] && note "Không deploy (ngoài phạm vi): ${#SKIPPED[@]} file."
if [ ${#DELETED[@]} -gt 0 ]; then
  echo "::warning::Có ${#DELETED[@]} file bị xóa trong git; máy chủ KHÔNG tự xóa (xem tóm tắt)."
  { echo "File đã xóa trong git, còn trên máy chủ (xóa tay nếu cần):"; printf -- '- `%s`\n' "${DELETED[@]}"; } >> "$SUMMARY"
fi
if [ ${#DEPLOY[@]} -eq 0 ]; then
  remote record "$HEAD" >/dev/null && note "Không có file cần deploy. Đã ghi nhận commit."
  exit 0
fi
{ echo "File sẽ deploy (${#DEPLOY[@]}), cờ: $FLAGS"; printf -- '- `%s`\n' "${DEPLOY[@]}"; } >> "$SUMMARY"

# 6. Kiểm tra cú pháp ngay trên máy GitHub (dừng sớm, chưa đụng máy chủ).
if command -v php >/dev/null; then
  ERR=0
  for f in "${DEPLOY[@]}"; do
    [[ $f == *.php ]] || continue
    php -l "$PFX$f" >/dev/null 2>&1 || { php -l "$PFX$f" || true; ERR=1; }
  done
  [ $ERR = 0 ] || die "Lỗi cú pháp PHP, chưa đụng máy chủ."
fi

# 7. So md5 với máy chủ: file trên máy chủ phải trùng một phiên bản nào đó trong lịch sử git.
#    Không trùng nghĩa là có người sửa tay trên máy chủ -> dừng (giống md5check.sh).
LIST=$(mktemp); printf '%s\n' "${DEPLOY[@]}" > "$LIST"
scp_ "$LIST" "$RHOST:tmp/cvc-gha-$KIND-$RUN.list" || die "Không tải được danh sách file."
SUMS=$(remote md5 "tmp/cvc-gha-$KIND-$RUN.list") || die "Không đọc được md5 trên máy chủ."
DRIFT=()
gitmd5() { git show "$1:$2" 2>/dev/null | tr -d '\r' | md5sum | cut -c1-32; }
while read -r sum rel; do
  [ -n "$rel" ] || continue
  p="$PFX$rel"
  if [ "$sum" = MISSING ]; then continue; fi
  ok=0
  for c in "$HEAD" "$BASE" $(git log -n 300 --format=%H "$HEAD" -- "$p"); do
    git cat-file -e "$c:$p" 2>/dev/null || continue
    [ "$(gitmd5 "$c" "$p")" = "$sum" ] && { ok=1; break; }
  done
  [ $ok = 1 ] || DRIFT+=("$rel")
done <<<"$SUMS"
if [ ${#DRIFT[@]} -gt 0 ]; then
  { echo "File trên máy chủ khác mọi phiên bản trong git (có người sửa tay?):"; printf -- '- `%s`\n' "${DRIFT[@]}"; } >> "$SUMMARY"
  if [ "${INPUT_ALLOW_DRIFT:-false}" = true ]; then
    echo "::warning::Có ${#DRIFT[@]} file lệch nhưng vẫn deploy vì đã chọn allow_drift."
  else
    printf 'LỆCH: %s\n' "${DRIFT[@]}"
    die "${#DRIFT[@]} file trên máy chủ bị sửa tay. Kiểm tra rồi chạy tay với allow_drift nếu chắc chắn đè."
  fi
fi

# 8. Đóng gói (quyền u=rwX,go=rX như deploy-be.sh/deploy-th.sh), lint + sao lưu trên máy chủ, rồi chép đè.
TS=$(date +%s%3N)
TGZ=$(mktemp --suffix=.tgz)
tar --mode='u=rwX,go=rX' --owner=0 --group=0 --numeric-owner -czf "$TGZ" -C "$SRC_DIR" -T "$LIST"
scp_ "$TGZ" "$RHOST:tmp/cvc-gha-$KIND-$RUN.tgz" || die "Không tải được gói file."
remote prepare "$TS" "tmp/cvc-gha-$KIND-$RUN.tgz" "tmp/cvc-gha-$KIND-$RUN.list" "$LAST" "$HEAD" || die "Bước chuẩn bị trên máy chủ lỗi, chưa đè file nào."

set +e
OUT=$(remote apply "$TS" "$FLAGS" 2>&1); RC=$?
set -e
echo "$OUT"
if grep -q 'CVC_RESULT=ok' <<<"$OUT"; then
  note "Đã deploy. Mã sao lưu: \`$KIND-$TS\`."
  exit 0
fi
MIG=""; [[ $FLAGS == *migrate* ]] && MIG=" Migration (nếu đã chạy) KHÔNG được hoàn tác."
if ! grep -q 'CVC_RESULT=' <<<"$OUT"; then
  echo "Mất kết nối giữa chừng (mã $RC). Thử khôi phục $KIND-$TS..."
  OUT=$(remote restore "$KIND-$TS" 2>&1) || true
  echo "$OUT"
fi
grep -q 'CVC_RESULT=restored$' <<<"$OUT" && die "Deploy lỗi, đã tự khôi phục file cũ từ $KIND-$TS.$MIG"
grep -q 'CVC_RESULT=restored-files-only' <<<"$OUT" && die "Deploy lỗi. Đã chép lại file cũ từ $KIND-$TS nhưng lệnh sau đó vẫn lỗi: site có thể đang hỏng, cần xem ngay.$MIG"
die "Deploy lỗi và KHÔNG khôi phục được tự động. Chạy tay workflow với rollback=$KIND-$TS rồi kiểm tra site.$MIG"
