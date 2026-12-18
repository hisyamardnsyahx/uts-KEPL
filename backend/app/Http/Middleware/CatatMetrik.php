<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

// Tugas 7: mencatat tiap permintaan HTTP sebagai counter Prometheus.
// Tugas 8: ditambah histogram latensi http_request_duration_seconds
// supaya panel latensi p95 bisa digambar dari bucket-nya.
// Saya sengaja tidak menambah dependensi eksternal (misalnya
// promphp/prometheus_client_php): format eksposisi Prometheus untuk
// satu counter dan satu histogram cukup sederhana untuk ditulis
// sendiri, dan dengan begitu tidak ada `composer install` tambahan
// yang harus berhasil di laptop saat docker build. Yang dicatat
// hanya label yang jumlahnya terbatas: method, status, dan pola
// route (misalnya api/equipments/{equipment}), bukan URL lengkap,
// alamat IP, atau isi permintaan. Label yang nilainya tidak
// terbatas - id, email, URL lengkap - akan membuat jumlah deret
// waktu di Prometheus meledak, seperti yang dijelaskan pada modul
// Pertemuan 11.
// Permintaan ke /metrics dan /health tidak dicatat: keduanya
// dipanggil berulang oleh Prometheus dan healthcheck, jadi kalau
// ikut dihitung, panel "permintaan per detik" akan mengukur lalu
// lintas pemantau, bukan lalu lintas pengguna aplikasi.
class CatatMetrik
{
    /** Batas bucket histogram latensi, dalam detik. */
    public const BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];

    public function handle(Request $request, Closure $next): Response
    {
        $mulai = microtime(true);
        $response = $next($request);
        $durasi = microtime(true) - $mulai;

        $path = trim($request->path(), '/');
        if (in_array($path, ['metrics', 'health', 'healthz', 'readyz', 'up'], true)) {
            return $response;
        }

        try {
            $method = $request->method();
            $status = (string) $response->getStatusCode();
            $route = $request->route()?->uri() ?? $path;
            $key = "metrics:http_requests_total:{$method}:{$status}:{$route}";

            Cache::increment($key);

            $index = Cache::get('metrics:http_requests_total:index', []);
            if (! in_array($key, $index, true)) {
                $index[] = $key;
                Cache::forever('metrics:http_requests_total:index', $index);
            }

            // Histogram latensi: bucket bersifat kumulatif, jadi
            // permintaan 0,08 detik menaikkan semua bucket >= 0,1.
            // Jumlah durasi disimpan sebagai mikrodetik (bilangan
            // bulat) karena Cache::increment bekerja pada integer;
            // MetricsController membaginya lagi menjadi detik.
            foreach (self::BUCKETS as $batas) {
                if ($durasi <= $batas) {
                    Cache::increment(
                        "metrics:http_request_duration_seconds:bucket:{$method}:{$route}:{$batas}"
                    );
                }
            }
            Cache::increment(
                "metrics:http_request_duration_seconds:bucket:{$method}:{$route}:+Inf"
            );
            Cache::increment(
                "metrics:http_request_duration_seconds:sum_us:{$method}:{$route}",
                (int) round($durasi * 1_000_000)
            );

            $seri = "{$method}|{$route}";
            $indeksDurasi = Cache::get('metrics:http_request_duration_seconds:index', []);
            if (! in_array($seri, $indeksDurasi, true)) {
                $indeksDurasi[] = $seri;
                Cache::forever('metrics:http_request_duration_seconds:index', $indeksDurasi);
            }
        } catch (Throwable) {
            // Metrik tidak boleh mematahkan balasan: kalau cache
            // gagal, permintaan tetap dibalas seperti biasa, hanya
            // tidak tercatat pada counter ini.
        }

        return $response;
    }
}
