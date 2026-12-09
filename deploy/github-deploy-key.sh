#!/usr/bin/env bash
# يجهّز النشر التلقائي من GitHub: ينشئ مفتاح SSH لا يستطيع إلا تشغيل deploy/deploy.sh،
# ويطبع القيم التي تُلصق في أسرار المستودع على GitHub.
#
# شغّله مرة على الخادم بحساب المنصة:  sudo -iu dhakaa bash /var/www/dhakaa/deploy/github-deploy-key.sh
# تشغيله مرة أخرى يستبدل المفتاح السابق (مفيد إن تسرّب المفتاح أو أردت تغييره).
set -euo pipefail

if [[ "$(id -u)" -eq 0 ]]; then
    echo "✗ شغّله بحساب المنصة لا بـ root:  sudo -iu dhakaa bash $0" >&2
    exit 1
fi

app="$(cd "$(dirname "$0")/.." && pwd)"
marker="dhakaa-github-deploy"
host_key_file=/etc/ssh/ssh_host_ed25519_key.pub

if [[ ! -r "$host_key_file" ]]; then
    echo "✗ لم أجد مفتاح الخادم $host_key_file" >&2
    exit 1
fi

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

ssh-keygen -q -t ed25519 -N '' -C "$marker" -f "$tmp/key"

mkdir -p "$HOME/.ssh"
chmod 700 "$HOME/.ssh"
touch "$HOME/.ssh/authorized_keys"
chmod 600 "$HOME/.ssh/authorized_keys"

# أبقِ المفاتيح الأخرى كما هي، واستبدل مفتاح النشر السابق إن وُجد.
# restrict يمنع الطرفية وتمرير المنافذ، وcommand يجعل المفتاح لا يشغّل إلا ملف النشر.
grep -v " $marker\$" "$HOME/.ssh/authorized_keys" > "$tmp/authorized_keys" || true
printf 'command="bash %s/deploy/deploy.sh",restrict %s\n' "$app" "$(cat "$tmp/key.pub")" >> "$tmp/authorized_keys"
cat "$tmp/authorized_keys" > "$HOME/.ssh/authorized_keys"

address="$(ip -4 route get 1.1.1.1 2>/dev/null | awk '{for (i = 1; i < NF; i++) if ($i == "src") { print $(i + 1); exit }}')"

cat <<EOF

✓ أُضيف مفتاح النشر إلى هذا الحساب ($(id -un)).

في GitHub افتح المستودع ← Settings ← Secrets and variables ← Actions ← New repository secret،
وأنشئ الأسرار الثلاثة التالية، كل اسم بقيمته كما هي:

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
الاسم:  DEPLOY_SSH_TARGET
القيمة:
$(id -un)@${address:-عنوان-الخادم}

(إن كنت تدخل الخادم بعنوان IP آخر غير هذا فضعه مكانه بعد @)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
الاسم:  DEPLOY_SSH_HOST_KEY
القيمة:
dhakaa-server $(cut -d' ' -f1,2 "$host_key_file")
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
الاسم:  DEPLOY_SSH_KEY
القيمة: كل الأسطر التالية، من BEGIN إلى END:
$(cat "$tmp/key")
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

إن كان SSH على منفذ غير 22 فأضف سراً رابعاً باسم DEPLOY_SSH_PORT وقيمته رقم المنفذ.

المفتاح الخاص أعلاه لا يُحفظ على الخادم: انسخه الآن إلى GitHub ولا تشاركه مع أحد.
EOF
