#!/usr/bin/env bash
# نصب و پیکربندی Asterisk برای اپراتور هوشمند تلفنی (Debian 12 / Ubuntu 22.04+؛ باید با root اجرا شود).
#
# استفاده:
#   sudo bash install-voice-pbx.sh --webhook 'https://YOUR-DOMAIN/voice/webhook?c=1' --provider-ip 1.2.3.4 \
#        --token 'توکن-امنیتی-وب‌هوک' [--human 09121234567] [--agi-source /path/voice-agi.php] [--dry-run]
#
# حالت ثبت‌نام (وقتی ارائه‌دهنده فقط یک داخلی/حساب SIP می‌دهد و تماس خط را به آن داخلی فوروارد می‌کند):
#   export DBP_SIP_PASS='رمز-داخلی'; sudo -E bash install-voice-pbx.sh --webhook '...' --token '...' --sip-server sip.provider.ir --sip-user 1234
# چه می‌کند: نصب asterisk/php-cli/php-curl/ffmpeg، نوشتن پیکربندی PJSIP (پذیرش تماس فقط از IP ارائه‌دهنده)،
#   dialplan، فایل توکن (۰۶۴۰)، کپی پل AGI، و در صورت فعال‌بودن ufw فقط باز کردن پورت‌ها برای IP ارائه‌دهنده.
# چه نمی‌کند: ufw را فعال نمی‌کند (قطع SSH نشود)، فایل‌های موجود را بدون پشتیبان عوض نمی‌کند.
# هشدار: این اسکریپت با Asterisk و ارائه‌دهنده‌ی واقعی آزمون نشده؛ ابتدا با --dry-run ببینید چه می‌کند.
set -euo pipefail

WEBHOOK=""; PROVIDER_IP=""; TOKEN=""; HUMAN=""; AGI_SRC=""; DRY=0; SKIP_SYS=0; SIP_SERVER=""; SIP_USER=""
while [ $# -gt 0 ]; do
  case "$1" in
    --webhook) WEBHOOK="${2:-}"; shift 2 ;;
    --provider-ip) PROVIDER_IP="${2:-}"; shift 2 ;;
    --token) TOKEN="${2:-}"; shift 2 ;;
    --human) HUMAN="${2:-}"; shift 2 ;;
    --agi-source) AGI_SRC="${2:-}"; shift 2 ;;
    --sip-server) SIP_SERVER="${2:-}"; shift 2 ;;
    --sip-user) SIP_USER="${2:-}"; shift 2 ;;
    --dry-run) DRY=1; shift ;;
    --skip-system) SKIP_SYS=1; shift ;; # فقط برای آزمون: بدون apt/systemctl/chown و با AST_DIR
    *) echo "گزینه‌ی ناشناخته: $1" >&2; exit 2 ;;
  esac
done

die() { echo "خطا: $*" >&2; exit 1; }
run() { if [ "$DRY" = 1 ]; then echo "[dry-run] $*"; else "$@"; fi; }

[[ "$WEBHOOK" =~ ^https://[A-Za-z0-9.-]+(:[0-9]{2,5})?/voice/webhook\?c=[0-9]{1,10}$ ]] || die "--webhook باید https و به شکل https://دامنه/voice/webhook?c=1 باشد"
if [ -n "$SIP_SERVER" ]; then
  # حالت ثبت‌نام: Asterisk مثل یک داخلی روی سرور ارائه‌دهنده ثبت می‌شود (رمز از متغیر محیطی DBP_SIP_PASS)
  [[ "$SIP_SERVER" =~ ^[A-Za-z0-9.-]+(:[0-9]{2,5})?$ ]] || die "--sip-server باید دامنه/IP (با پورت اختیاری) باشد"
  [[ "$SIP_USER" =~ ^[A-Za-z0-9._-]{1,60}$ ]] || die "--sip-user نامعتبر است"
  [ -n "${DBP_SIP_PASS:-}" ] || die "رمز داخلی را در متغیر محیطی DBP_SIP_PASS بدهید (نه در آرگومان): export DBP_SIP_PASS='...'"
  [[ "${DBP_SIP_PASS}" =~ ^[A-Za-z0-9._~+=!@%^*-]{4,100}$ ]] || die "رمز داخلی فقط حروف لاتین، رقم و . _ ~ + = ! @ % ^ * - داشته باشد (؛ و # و فاصله در فایل Asterisk مشکل می‌سازند؛ در پنل ارائه‌دهنده رمز ساده‌تری بگذارید)"
  SIP_HOST="${SIP_SERVER%%:*}"; [ -n "$PROVIDER_IP" ] || PROVIDER_IP="$SIP_HOST"
else
  [[ "$PROVIDER_IP" =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}(/[0-9]{1,2})?$ ]] || die "--provider-ip باید IPv4 (یا CIDR) باشد (یا حالت ثبت‌نام با --sip-server)"
fi
[ "${#TOKEN}" -ge 16 ] || die "--token دست‌کم ۱۶ نویسه باشد (همان «توکن امنیتی وب‌هوک» در تنظیمات)"
[[ "$TOKEN" =~ ^[A-Za-z0-9._~+=-]+$ ]] || die "توکن فقط حروف لاتین، رقم و . _ ~ + = - داشته باشد"
[ -z "$HUMAN" ] || [[ "$HUMAN" =~ ^[0-9+]{3,20}$ ]] || die "--human شماره‌ی نامعتبر"
[ "$DRY" = 1 ] || [ "$(id -u)" = 0 ] || die "با root اجرا کنید (sudo)"

if [ -z "$AGI_SRC" ]; then AGI_SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/voice-agi.php"; fi
[ -f "$AGI_SRC" ] || die "فایل voice-agi.php پیدا نشد: $AGI_SRC (با --agi-source مسیرش را بدهید)"

AST="${AST_DIR:-/etc/asterisk}"
own() { [ "$SKIP_SYS" = 1 ] || chown asterisk:asterisk "$1"; }
STAMP="$(date +%Y%m%d-%H%M%S)"
backup() { [ -f "$1" ] && run cp -a "$1" "$1.bak-$STAMP" || true; }

echo "== ۱) نصب بسته‌ها"
if [ "$SKIP_SYS" = 1 ]; then echo "(رد شد)"; elif command -v apt-get >/dev/null 2>&1; then
  run env DEBIAN_FRONTEND=noninteractive apt-get update -y
  run env DEBIAN_FRONTEND=noninteractive apt-get install -y asterisk php-cli php-curl ffmpeg
else
  die "فقط Debian/Ubuntu پشتیبانی می‌شود"
fi

echo "== ۲) توکن امنیتی"
if [ "$DRY" = 1 ]; then echo "[dry-run] نوشتن $AST/dbp-voice.token (۰۶۴۰، مالک asterisk)"; else
  umask 077
  printf '%s' "$TOKEN" > "$AST/dbp-voice.token"
  own "$AST/dbp-voice.token"
  chmod 640 "$AST/dbp-voice.token"
fi

echo "== ۳) پل AGI"
AGI_DIR="${AGI_DIR:-/usr/local/lib/dbp}"
run install -d -m 755 "$AGI_DIR"
run install -m 755 "$AGI_SRC" "$AGI_DIR/voice-agi.php"

echo "== ۴) PJSIP"
backup "$AST/pjsip.conf"
PJ="$AST/pjsip_dbp.conf"
TRANSPORT=""
if ! grep -qE '^\s*type\s*=\s*transport' "$AST/pjsip.conf" 2>/dev/null; then
  TRANSPORT=$'[transport-udp]\ntype=transport\nprotocol=udp\nbind=0.0.0.0:5060\n\n'
fi
if [ "$DRY" = 1 ]; then echo "[dry-run] نوشتن $PJ و افزودن #include به pjsip.conf"; else
  if [ -n "$SIP_SERVER" ]; then
    cat > "$PJ" <<PJEOF
; تولیدشده توسط install-voice-pbx.sh — ثبت‌نام روی سرور ارائه‌دهنده به‌عنوان یک داخلی
${TRANSPORT}[provider-in]
type=registration
outbound_auth=provider-in
server_uri=sip:${SIP_SERVER}
client_uri=sip:${SIP_USER}@${SIP_HOST}
retry_interval=60

[provider-in]
type=auth
auth_type=userpass
username=${SIP_USER}
password=${DBP_SIP_PASS}

[provider-in]
type=endpoint
context=from-dbp-trunk
disallow=all
allow=alaw,ulaw
direct_media=no
rtp_symmetric=yes
force_rport=yes
outbound_auth=provider-in
aors=provider-in

[provider-in]
type=aor
contact=sip:${SIP_SERVER}

[provider-in]
type=identify
endpoint=provider-in
match=${SIP_HOST}
PJEOF
  else
    cat > "$PJ" <<PJEOF
; تولیدشده توسط install-voice-pbx.sh — پذیرش تماس فقط از IP ارائه‌دهنده
${TRANSPORT}[provider-in]
type=endpoint
context=from-dbp-trunk
disallow=all
allow=alaw,ulaw
direct_media=no
rtp_symmetric=yes
force_rport=yes
aors=provider-in

[provider-in]
type=aor
contact=sip:${PROVIDER_IP%%/*}:5060

[provider-in]
type=identify
endpoint=provider-in
match=${PROVIDER_IP}
PJEOF
  fi
  own "$PJ"; chmod 640 "$PJ"
  grep -q 'pjsip_dbp.conf' "$AST/pjsip.conf" || printf '\n#include pjsip_dbp.conf\n' >> "$AST/pjsip.conf"
fi

echo "== ۵) Dialplan"
backup "$AST/extensions.conf"
EX="$AST/extensions_dbp.conf"
if [ "$DRY" = 1 ]; then echo "[dry-run] نوشتن $EX و افزودن #include به extensions.conf"; else
  cat > "$EX" <<EXEOF
; تولیدشده توسط install-voice-pbx.sh
[from-dbp-trunk]
exten => _.,1,NoOp(DBP voice agent \${EXTEN})
 same => n,Answer()
 same => n,Set(DBP_TRANSFER=)
 same => n,AGI(${AGI_DIR}/voice-agi.php,${WEBHOOK})
 same => n,GotoIf(\$["\${DBP_TRANSFER}" = ""]?end)
 same => n,Dial(PJSIP/\${DBP_TRANSFER}@provider-in,45)
 same => n(end),Hangup()
EXEOF
  [ -z "$HUMAN" ] || echo "; شماره‌ی اپراتور انسانی در تنظیمات سایت (تب تلفن) ثبت شود: $HUMAN" >> "$EX"
  own "$EX"; chmod 640 "$EX"
  grep -q 'extensions_dbp.conf' "$AST/extensions.conf" || printf '\n#include extensions_dbp.conf\n' >> "$AST/extensions.conf"
fi

echo "== ۶) فایروال"
if [ "$SKIP_SYS" != 1 ] && [[ "$PROVIDER_IP" =~ ^[0-9.]+(/[0-9]+)?$ ]] && command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -q 'Status: active'; then
  run ufw allow from "$PROVIDER_IP" to any port 5060 proto udp
  run ufw allow from "$PROVIDER_IP" to any port 10000:20000 proto udp
else
  echo "ufw فعال نیست؛ خودتان فقط برای $PROVIDER_IP باز کنید: UDP 5060 و UDP 10000-20000 (مثال iptables:"
  echo "  iptables -A INPUT -p udp -s $PROVIDER_IP --dport 5060 -j ACCEPT; iptables -A INPUT -p udp -s $PROVIDER_IP --dport 10000:20000 -j ACCEPT )"
fi

echo "== ۷) راه‌اندازی مجدد"
[ "$SKIP_SYS" = 1 ] || { run systemctl enable --now asterisk; run systemctl restart asterisk; }

cat <<'DONE'

انجام شد. بررسی:
  asterisk -rx "pjsip show endpoints"     # باید provider-in دیده شود
  asterisk -rx "dialplan show from-dbp-trunk"
  tail -f /var/log/asterisk/messages      # هنگام تماس آزمایشی
سپس از موبایل خودتان به شماره‌ی خط زنگ بزنید. اگر تماس نیامد: pjsip set logger on و بررسی IP مبدأ و فایروال.
DONE
