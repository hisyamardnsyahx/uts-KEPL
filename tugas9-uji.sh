#!/usr/bin/env bash
# Tugas 9 — uji di laptop (dari akar repo).
#   chmod +x tugas9-uji.sh && ./tugas9-uji.sh
# Menghasilkan bukti laporan P12: whoami non-root, ringkasan Trivy,
# dan compose yang permukaannya diperkecil.
set -u
cd "$(dirname "$0")"
echo "== 1. Build + nyalakan =="
docker compose up -d --build
sleep 45
docker compose ps
echo
echo "== 2. whoami di dalam container (screenshot ini) =="
echo -n "backend:  "; docker compose exec backend whoami
echo -n "frontend: "; docker compose exec frontend whoami
echo
echo "== 3. Port yang terbuka ke host (hanya 127.0.0.1) =="
docker compose ps --format '{{.Service}} {{.Ports}}'
echo
echo "== 4. Trivy yang sama dengan workflow (CRITICAL,HIGH) =="
docker build -t inventaris-lab-backend:scan ./backend
docker build -t inventaris-lab-frontend:scan ./frontend
for img in inventaris-lab-backend:scan inventaris-lab-frontend:scan; do
  echo "--- $img ---"
  docker run --rm -v /var/run/docker.sock:/var/run/docker.sock \
    aquasec/trivy:0.58.0 image --severity CRITICAL,HIGH --ignore-unfixed "$img"
done
echo
echo "== 5. Scan rahasia di repo =="
docker run --rm -v "$(pwd)":/repo aquasec/trivy:0.58.0 fs \
  --scanners secret --severity CRITICAL,HIGH /repo
echo
echo "Catatan: bila volume backend_storage lama masih milik root,"
echo "perbaiki kepemilikannya sekali:"
echo "  docker compose run --rm --user root backend chown -R appuser:appuser /app/storage"
