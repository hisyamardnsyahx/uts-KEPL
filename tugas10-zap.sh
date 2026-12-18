#!/usr/bin/env bash
# Tugas 10 — OWASP ZAP Baseline Scan di laptop (dari akar repo).
#   ./tugas10-zap.sh sebelum    # scan sebelum perbaikan (checkout lama)
#   ./tugas10-zap.sh sesudah    # scan sesudah perbaikan
# Prasyarat: aplikasi jalan lewat docker compose up, frontend di
# http://localhost:8080. Dari dalam container ZAP, localhost menunjuk
# dirinya sendiri, jadi targetnya host.docker.internal.
set -u
cd "$(dirname "$0")"
TAHAP="${1:-sesudah}"
case "$TAHAP" in
  sebelum) LAPORAN="zap-sebelum.html" ;;
  sesudah) LAPORAN="zap-sesudah.html" ;;
  *) echo "Pakai: ./tugas10-zap.sh sebelum|sesudah"; exit 2 ;;
esac
echo "Target: http://host.docker.internal:8080  Laporan: $LAPORAN"
# Di Linux tambahkan --add-host=host.docker.internal:host-gateway
docker run --rm \
  --add-host=host.docker.internal:host-gateway \
  -v "$(pwd)":/zap/wrk/:rw \
  -t ghcr.io/zaproxy/zaproxy:stable \
  zap-baseline.py -t http://host.docker.internal:8080 -r "$LAPORAN" -I
echo
echo "Selesai. Buka $LAPORAN dan periksa bagian Summary of Alerts."
echo "Bila temuannya hampir kosong, periksa alamat target di laporan:"
echo "kemungkinan ZAP tidak sampai ke aplikasi."
