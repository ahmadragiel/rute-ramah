<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('report-submissions', function (Request $request): Limit {
            $attempts = max(1, (int) config('reports.submission.rate_limit_attempts', 5));
            $decayMinutes = max(1, (int) config('reports.submission.rate_limit_decay_minutes', 10));
            $key = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));

            return Limit::perMinutes($decayMinutes, $attempts)
                ->by($key)
                ->response(function (Request $request, array $headers): Response {
                    $message = 'Terlalu banyak laporan yang dikirim dari jaringan ini. Coba lagi beberapa saat lagi.';

                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => $message,
                            'errors' => [
                                'rate_limit' => [$message],
                            ],
                        ], 429, $headers);
                    }

                    return response($message, 429, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
                });
        });
    }
}
