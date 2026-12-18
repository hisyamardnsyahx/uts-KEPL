<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CatatMetrik;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

// Tugas 7: endpoint /metrics yang dibaca Prometheus. Formatnya
// adalah format eksposisi Prometheus (teks biasa, satu baris per
// sampel), bukan JSON. Counter yang dikeluarkan di sini adalah
// http_requests_total yang dihitung middleware CatatMetrik.
// Tugas 8: ditambah histogram http_request_duration_seconds untuk
// latensi p95.
// Endpoint ini publik tanpa auth, seperti /health: Prometheus tidak
// membawa token, dan yang dikeluarkan hanya hitungan permintaan
// per method/status/route - bukan data pengguna. Port /metrics
// tidak dibuka ke host di compose; Prometheus menjangkaunya lewat
// jaringan Compose (backend:80), supaya isinya tidak terlihat
// dari luar laptop.
class MetricsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [];
        $lines[] = '# HELP http_requests_total Jumlah permintaan HTTP yang dilayani aplikasi.';
        $lines[] = '# TYPE http_requests_total counter';

        $index = Cache::get('metrics:http_requests_total:index', []);
        foreach ($index as $key) {
            $rest = substr((string) $key, strlen('metrics:http_requests_total:'));
            $parts = explode(':', $rest, 3);
            if (count($parts) !== 3) {
                continue;
            }
            [$method, $status, $route] = $parts;
            $value = (int) Cache::get($key, 0);
            $route = str_replace(['\\', '"'], '', $route);
            $lines[] = "http_requests_total{method=\"{$method}\",status=\"{$status}\",route=\"{$route}\"} {$value}";
        }

        $lines[] = '# HELP http_request_duration_seconds Latensi permintaan HTTP dalam detik.';
        $lines[] = '# TYPE http_request_duration_seconds histogram';
        $indeksDurasi = Cache::get('metrics:http_request_duration_seconds:index', []);
        foreach ($indeksDurasi as $seri) {
            $bagian = explode('|', (string) $seri, 2);
            if (count($bagian) !== 2) {
                continue;
            }
            [$method, $route] = $bagian;
            $routeBersih = str_replace(['\\', '"'], '', $route);
            foreach (CatatMetrik::BUCKETS as $batas) {
                $nilai = (int) Cache::get(
                    "metrics:http_request_duration_seconds:bucket:{$method}:{$route}:{$batas}", 0
                );
                $le = rtrim(rtrim(number_format($batas, 3, '.', ''), '0'), '.');
                $lines[] = "http_request_duration_seconds_bucket{method=\"{$method}\",route=\"{$routeBersih}\",le=\"{$le}\"} {$nilai}";
            }
            $total = (int) Cache::get(
                "metrics:http_request_duration_seconds:bucket:{$method}:{$route}:+Inf", 0
            );
            $lines[] = "http_request_duration_seconds_bucket{method=\"{$method}\",route=\"{$routeBersih}\",le=\"+Inf\"} {$total}";
            $jumlahUs = (int) Cache::get(
                "metrics:http_request_duration_seconds:sum_us:{$method}:{$route}", 0
            );
            $jumlah = number_format($jumlahUs / 1_000_000, 6, '.', '');
            $lines[] = "http_request_duration_seconds_sum{method=\"{$method}\",route=\"{$routeBersih}\"} {$jumlah}";
            $lines[] = "http_request_duration_seconds_count{method=\"{$method}\",route=\"{$routeBersih}\"} {$total}";
        }

        $lines[] = '# HELP app_up Apakah aplikasi sedang berjalan (1 = ya).';
        $lines[] = '# TYPE app_up gauge';
        $lines[] = 'app_up 1';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; version=0.0.4',
        ]);
    }
}
