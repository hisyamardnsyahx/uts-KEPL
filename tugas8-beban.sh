#!/usr/bin/env bash
# Tugas 8 — uji beban sederhana di laptop (dari akar repo).
#   chmod +x tugas8-beban.sh && ./tugas8-beban.sh
# Memakai hey/k6 bila terpasang; bila tidak, memakai curl berulang.
# Buka dashboard Grafana saat skrip berjalan, lalu screenshot:
# http://localhost:3000 (dashboard Inventaris Lab)
set -u
cd "$(dirname "$0")"
docker compose up -d --build
echo "Tunggu 45 detik..."
sleep 45
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"admin@lab.test","password":"password123"}' \
  | python3 -c "import sys,json;print(json.load(sys.stdin)['data']['token'])")
echo "Beri beban 60 detik ke GET /api/equipments ..."
if command -v hey >/dev/null 2>&1; then
  hey -z 60s -c 20 -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/equipments
elif command -v k6 >/dev/null 2>&1; then
  TOKEN="$TOKEN" k6 run - <<'JS'
import http from 'k6/http';
export const options = { vus: 20, duration: '60s' };
export default function () {
  http.get('http://localhost:8000/api/equipments',
    { headers: { Authorization: `Bearer ${__ENV.TOKEN}` } });
}
JS
else
  end=$((SECONDS+60)); n=0
  while [ $SECONDS -lt $end ]; do
    curl -s -o /dev/null http://localhost:8000/api/equipments -H "Authorization: Bearer $TOKEN" &
    n=$((n+1)); [ $((n % 20)) -eq 0 ] && wait
  done; wait; echo "Selesai: $n permintaan curl."
fi
echo "== /metrics sesudah beban =="
curl -s http://localhost:8000/metrics | grep -E 'http_requests_total|http_request_duration_seconds_(bucket|sum|count)' | head -40
echo "Screenshot dashboard sekarang: http://localhost:3000"
