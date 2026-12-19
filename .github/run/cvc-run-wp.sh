#!/bin/bash
# Chạy trên máy GitHub Actions: chạy 1 lệnh WordPress trong DANH SÁCH CHO PHÉP trên máy chủ, qua SSH (WP-CLI).
# Lệnh ghi: phải gõ đúng tên lệnh vào ô xác nhận, và luôn sao lưu bảng posts + postmeta trước
# (TIEN-DO "Bài học bắt buộc"); sao lưu không hợp lệ thì dừng. KHÔNG in host, tài khoản, đường dẫn hay khóa.
set -euo pipefail

SUMMARY=${GITHUB_STEP_SUMMARY:-/dev/null}
note() { echo "$*"; echo "$*" >> "$SUMMARY"; }
die() { echo "::error::$*"; echo "**Lỗi:** $*" >> "$SUMMARY"; exit 1; }
HERE=$(cd "$(dirname "$0")" && pwd)
: "${CMD:?}"

# 1. Danh sách cho phép.
PHP=""; WRITE=0; MODE=""; KEY=""
case "$CMD" in
  bai-moi-xem)     PHP=bai-moi.php; MODE=xem ;;
  bai-moi-dang-01) PHP=bai-moi.php; MODE=dang; KEY=01; WRITE=1 ;;
  bai-moi-dang-02) PHP=bai-moi.php; MODE=dang; KEY=02; WRITE=1 ;;
  bai-moi-dang-03) PHP=bai-moi.php; MODE=dang; KEY=03; WRITE=1 ;;
  bai-moi-dang-04) PHP=bai-moi.php; MODE=dang; KEY=04; WRITE=1 ;;
  *) die "Lệnh '$CMD' không nằm trong danh sách cho phép." ;;
esac

echo "## Chạy lệnh WordPress: \`$CMD\` · $(git -C "$HERE/../.." rev-parse --short HEAD)" >> "$SUMMARY"
if [ "$WRITE" = 1 ]; then
  [ "${INPUT_CONFIRM:-}" = "$CMD" ] || die "Lệnh $CMD ghi vào WordPress. Gõ đúng '$CMD' vào ô xác nhận thì mới chạy."
  note "Lệnh ghi: sẽ sao lưu bảng posts + postmeta và kiểm tra trước; sao lưu không hợp lệ thì dừng, không ghi."
else
  note "Lệnh chỉ đọc: không ghi gì."
fi

# 2. Secrets.
trim() { local x; x=$(printf '%s' "$1" | tr -d '\r'); x="${x#"${x%%[![:space:]]*}"}"; x="${x%"${x##*[![:space:]]}"}"; x=${x#[\"\']}; x=${x%[\"\']}; printf '%s' "$x"; }
for v in CVC_SSH_HOST CVC_SSH_PORT CVC_SSH_USER WP_PATH; do [ -n "${!v:-}" ] && printf -v "$v" '%s' "$(trim "${!v}")"; done
for v in CVC_SSH_HOST CVC_SSH_PORT CVC_SSH_USER CVC_SSH_KEY WP_PATH; do
  n=$v; [ "$v" = WP_PATH ] && n=CVC_WP_PATH
  [ -n "${!v:-}" ] || die "Thiếu Secret $n (xem .github/DEPLOY.md)."
done

# 3. Gói việc: job.sh + file PHP + nội dung bài.
W=$(mktemp -d); JOB="$W/job"; mkdir -p "$JOB"
cp "$HERE/php/$PHP" "$JOB/run.php"
cp -r "$HERE/noi-dung" "$JOB/noi-dung"
{
  echo '#!/bin/bash'
  echo 'set -u'
  echo 'D=$(cd "$(dirname "$0")" && pwd)'
  echo 'trap '"'"'rc=$?; echo $rc > "$D/rc"'"'"' EXIT'
  printf 'CMD=%q; WRITE=%q; MODE=%q; KEY=%q\n' "$CMD" "$WRITE" "$MODE" "$KEY"
  cat <<'EOS'
cd ~ || exit 2
[ -n "${1:-}" ] && [ "$1" != "~" ] || { echo "Secret CVC_WP_PATH rỗng."; exit 2; }
WPR=$(cd "$1" 2>/dev/null && pwd) || { echo "Không thấy thư mục WordPress (Secret CVC_WP_PATH)."; exit 2; }
[ "$WPR" != "$HOME" ] && [ -f "$WPR/wp-config.php" ] || { echo "Thư mục trong CVC_WP_PATH không có wp-config.php."; exit 2; }
cd "$WPR" || exit 2
command -v wp >/dev/null || { echo "Máy chủ không có WP-CLI."; exit 2; }
echo "Lệnh: $CMD · bắt đầu $(date -u +%FT%TZ) (UTC)"
BK=""
if [ "$WRITE" = 1 ]; then
  echo "== Sao lưu bảng bài viết =="
  P=$(wp db prefix 2>/dev/null) || { echo "Không đọc được tiền tố bảng. Dừng."; exit 3; }
  mkdir -p ~/backups/cvc-wp-bai && chmod 700 ~/backups/cvc-wp-bai
  BK=~/backups/cvc-wp-bai/$(date +%Y%m%d_%H%M%S)-truoc-$CMD
  wp db export - --tables="${P}posts,${P}postmeta" 2>/dev/null | gzip > "$BK.sql.gz"
  ok=1
  gzip -t "$BK.sql.gz" 2>/dev/null || ok=0
  for t in "${P}posts" "${P}postmeta"; do
    zgrep -q "CREATE TABLE \`$t\`" "$BK.sql.gz" || ok=0
  done
  n=$(zgrep -c '^INSERT INTO' "$BK.sql.gz" || true)
  [ "${n:-0}" -gt 0 ] || ok=0
  zgrep -q 'Dump completed' "$BK.sql.gz" && dc="có" || dc="không (WP-CLI có thể tắt chú thích)"
  echo "file=$(basename "$BK.sql.gz") · $(du -h "$BK.sql.gz" | cut -f1) · $n dòng INSERT · Dump completed: $dc"
  [ "$ok" = 1 ] || { echo "Sao lưu KHÔNG hợp lệ. Dừng, không ghi gì."; exit 3; }
  echo "KET_QUA=HOP_LE"
fi
echo "== Chạy =="
CVC_MODE="$MODE" CVC_KEY="$KEY" CVC_DIR="$D/noi-dung" CVC_BACKUP="${BK:+$BK.post.json}" wp eval-file "$D/run.php" 2>&1
r=${PIPESTATUS[0]}
if [ "$WRITE" = 1 ] && [ "$r" = 0 ]; then
  wp transient delete --all >/dev/null 2>&1 || true
fi
echo "Kết thúc $(date -u +%FT%TZ) (UTC), mã thoát $r"
exit $r
EOS
} > "$JOB/job.sh"
tar -C "$W" -czf "$W/job.tgz" job

# 4. SSH.
mkdir -p ~/.ssh && chmod 700 ~/.ssh
printf '%s\n' "$CVC_SSH_KEY" | tr -d '\r' > ~/.ssh/cvc_key && chmod 600 ~/.ssh/cvc_key
if [ -n "${CVC_SSH_KNOWN_HOSTS:-}" ]; then
  printf '%s\n' "$CVC_SSH_KNOWN_HOSTS" | tr -d '\r' > ~/.ssh/known_hosts
  HK=(-o StrictHostKeyChecking=yes)
else
  HK=(-o StrictHostKeyChecking=accept-new)
fi
OPTS=(-i ~/.ssh/cvc_key -o BatchMode=yes -o ConnectTimeout=20 -o ServerAliveInterval=15 -o LogLevel=ERROR
      -o ControlMaster=auto -o "ControlPath=$HOME/.ssh/cm-%C" -o ControlPersist=600 "${HK[@]}")
RHOST="$CVC_SSH_USER@$CVC_SSH_HOST"
ssh_() { timeout 170 ssh "${OPTS[@]}" -p "$CVC_SSH_PORT" "$RHOST" "$@" < /dev/null; }
scp_() { timeout 170 scp -q "${OPTS[@]}" -P "$CVC_SSH_PORT" "$@"; }
RUN="${GITHUB_RUN_ID:-$$}-${GITHUB_RUN_ATTEMPT:-1}"
RD="tmp/cvc-wprun-$RUN"
STARTED=0
RC=""
cleanup() {
  [ "$STARTED" = 1 ] && ssh_ "mkdir -p backups/cvc-run-logs && cp '$RD/job/out.log' \"backups/cvc-run-logs/\$(date -u +%Y%m%d_%H%M%S)-wp-$CMD.log\" 2>/dev/null" >/dev/null 2>&1 || true
  if [ "$STARTED" = 0 ] || [ -n "${RC:-}" ]; then ssh_ "rm -rf '$RD' '$RD.tgz'" >/dev/null 2>&1 || true; fi
  ssh -O exit "${OPTS[@]}" -p "$CVC_SSH_PORT" "$RHOST" >/dev/null 2>&1 || true
  rm -rf ~/.ssh/cvc_key "$W"
}
trap cleanup EXIT
ssh_ "mkdir -p tmp" || die "Không kết nối SSH được (kiểm tra Secrets host/port/user/key)."
scp_ "$W/job.tgz" "$RHOST:$RD.tgz" || die "Không tải được việc lên máy chủ."
ssh_ "mkdir -p '$RD' && tar -xzf '$RD.tgz' -C '$RD' && chmod 700 '$RD/job'" || die "Không giải nén được việc trên máy chủ."

# 5. Chạy nền trên máy chủ rồi chờ.
ssh_ "CVC_T=$(printf %q "$WP_PATH"); S=\$(command -v setsid || true); nohup \$S bash '$RD/job/job.sh' \"\$CVC_T\" > '$RD/job/out.log' 2>&1 < /dev/null & echo started" | grep -q started \
  || die "Không khởi chạy được lệnh trên máy chủ."
STARTED=1
for _ in $(seq 1 60); do   # tối đa ~15 phút
  sleep ${POLL:-10}
  RC=$(ssh_ "cat '$RD/job/rc' 2>/dev/null || true" | tr -dc '0-9')
  [ -n "$RC" ] && break
done
OUT=$(ssh_ "CVC_T=$(printf %q "$WP_PATH"); A=\$(cd ~ && cd \"\$CVC_T\" 2>/dev/null && pwd); sed -e \"s#\${A:-/nonexistent}#<wp>#g\" -e \"s#\$HOME#~#g\" -e \"s#\$(whoami)#***#g\" '$RD/job/out.log'" || true)
echo "$OUT"
{
  echo; echo '```'; printf '%s\n' "$OUT" | tail -n 300; echo '```'
} >> "$SUMMARY"
[ -n "$RC" ] || die "Hết giờ chờ. Lệnh có thể vẫn đang chạy trên máy chủ; log ở $RD/job/out.log."
[ "$RC" = 0 ] || die "Lệnh $CMD kết thúc với mã $RC (xem log)."
note "Xong: \`$CMD\`."
