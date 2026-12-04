<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akses dashboard tanpa form login.
 * Buka sekali /masuk/{FINANCE_ACCESS_KEY}; browser menyimpan cookie terenkripsi selama 1 tahun.
 * Tanpa cookie yang benar, semua halaman menjawab 404 (aplikasi tidak terlihat ada).
 */
class SecretAccess
{
    public const COOKIE = 'fin_access';

    public static function token(): ?string
    {
        $key = (string) config('finance.access_key');

        return $key === '' ? null : hash('sha256', $key);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = self::token();

        if ($token === null) {
            if (app()->environment('local', 'testing')) {
                return $next($request);
            }
            abort(503, 'FINANCE_ACCESS_KEY belum diisi di .env');
        }

        $cookie = (string) $request->cookie(self::COOKIE);
        if ($cookie === '' || ! hash_equals($token, $cookie)) {
            abort(404);
        }

        return $next($request);
    }
}
