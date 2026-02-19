<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class CustomThrottle
{
    protected $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  int|string  $maxAttempts
     * @param  int|string  $decayMinutes
     * @return mixed
     */
    public function handle(Request $request, Closure $next, $maxAttempts = 5000, $decayMinutes = 1)
    {
        $key = $this->resolveRequestSignature($request);

        $maxAttempts = (int) $maxAttempts;
        $decaySeconds = (int) $decayMinutes * 60;

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->limiter->availableIn($key);

            return response()->json(
                ['message' => 'Too many requests.'],
                Response::HTTP_TOO_MANY_REQUESTS
            )->header('Retry-After', $retryAfter);
        }

        $this->limiter->hit($key, $decaySeconds);

        return $next($request);
    }

    /**
     * Create a unique key for the request.
     * Prefer client IP headers (trusted proxies), otherwise use $request->ip().
     * Also include the request path so different endpoints don't share the same counter.
     */
    protected function resolveRequestSignature(Request $request): string
    {
        // prefer x-real-ip (if present), then x-forwarded-for first IP, else $request->ip()
        $ip = $request->header('x-real-ip')
            ?: ($request->header('x-forwarded-for') ? explode(',', $request->header('x-forwarded-for'))[0] : $request->ip());

        // fallback to 'global' to avoid empty key
        $ip = $ip ?: 'global';

        // include method + path so different endpoints have separate counters
        $path = $request->method() . '|' . ltrim($request->path(), '/');

        return sha1($ip . '|' . $path);
    }
}
