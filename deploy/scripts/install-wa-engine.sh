#!/usr/bin/env bash
set -euo pipefail

# Skrip instalasi & kompilasi otomatis Go WhatsApp Engine untuk Ubuntu 24.04 (CloudPanel)
# Jalankan sebagai root: sudo bash deploy/scripts/install-wa-engine.sh

REPO_ENGINE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../apps/wa-engine" && pwd)"
INSTALL_DIR="/opt/wa-engine"
DATA_DIR="/var/lib/wa-engine/sessions"
GO_VERSION="1.23.6"

echo "==> [1/6] Memastikan Go toolchain terpasang..."
if ! command -v go >/dev/null 2>&1; then
    echo "Mengunduh Go ${GO_VERSION} untuk linux-amd64..."
    curl -fsSL "https://go.dev/dl/go${GO_VERSION}.linux-amd64.tar.gz" -o /tmp/go.tar.gz
    rm -rf /usr/local/go
    tar -C /usr/local -xzf /tmp/go.tar.gz
    rm -f /tmp/go.tar.gz
    ln -sf /usr/local/go/bin/go /usr/local/bin/go
fi
export PATH="/usr/local/go/bin:${PATH}"
go version

echo "==> [2/6] Menarik dependensi whatsmeow & kompilasi pure-Go binary (CGO_ENABLED=0)..."
cd "${REPO_ENGINE_DIR}"
go get go.mau.fi/whatsmeow@latest google.golang.org/protobuf@latest modernc.org/sqlite@latest
go mod tidy
CGO_ENABLED=0 GOOS=linux GOARCH=amd64 go build -buildvcs=false -trimpath -ldflags="-s -w" -o /tmp/wa-engine ./cmd/server

echo "==> [3/6] Menyiapkan user khusus 'waengine' dan direktori sesi..."
if ! id -u waengine >/dev/null 2>&1; then
    useradd --system --no-create-home --shell /usr/sbin/nologin waengine
fi

mkdir -p "${INSTALL_DIR}" "${DATA_DIR}"
mv /tmp/wa-engine "${INSTALL_DIR}/wa-engine"
chmod 0755 "${INSTALL_DIR}/wa-engine"
chown -R waengine:waengine "${DATA_DIR}"
chmod 0700 "${DATA_DIR}"

echo "==> [4/6] Menyiapkan berkas konfigurasi .env (jika belum ada)..."
if [ ! -f "${INSTALL_DIR}/.env" ]; then
    SECRET=$(openssl rand -hex 32)
    cat > "${INSTALL_DIR}/.env" <<EOF
WA_NODE_ID=local-node-1
WA_LISTEN_ADDR=127.0.0.1:8081
WA_INTERNAL_SECRET=${SECRET}
WA_SESSIONS_DIR=${DATA_DIR}
WA_LARAVEL_CALLBACK_URL=https://wa.yodi.my.id/api/internal/wa-events
WA_LOG_LEVEL=INFO
WA_MAX_MEDIA_MB=16
EOF
    chown root:waengine "${INSTALL_DIR}/.env"
    chmod 0640 "${INSTALL_DIR}/.env"
    echo "File ${INSTALL_DIR}/.env dibuat. Catat WA_INTERNAL_SECRET Anda:"
    echo "WA_INTERNAL_SECRET=${SECRET}"
else
    echo "File ${INSTALL_DIR}/.env sudah ada, tidak ditimpa."
fi

echo "==> [5/6] Memasang Systemd service..."
cp "$(dirname "${BASH_SOURCE[0]}")/../systemd/wa-engine.service" /etc/systemd/system/wa-engine.service
systemctl daemon-reload
systemctl enable wa-engine
systemctl restart wa-engine

echo "==> [6/6] Memeriksa status service..."
sleep 2
systemctl status wa-engine --no-pager
echo "Selesai! Engine berjalan aman di 127.0.0.1:8081."
