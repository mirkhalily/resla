<?php
namespace App;

class RateLimiter
{
    /**
     * چک می‌کند که آیا تعداد تلاش از حد مجاز گذشته یا نه.
     */
    public static function tooMany(string $key, int $maxAttempts, int $decaySeconds): bool
    {
        $bucket = $_SESSION['_rate'][$key] ?? ['count' => 0, 'reset' => time() + $decaySeconds];

        if (time() > $bucket['reset']) {
            $bucket = ['count' => 0, 'reset' => time() + $decaySeconds];
            $_SESSION['_rate'][$key] = $bucket;
        }

        return $bucket['count'] >= $maxAttempts;
    }

    public static function hit(string $key, int $decaySeconds): void
    {
        $bucket = $_SESSION['_rate'][$key] ?? ['count' => 0, 'reset' => time() + $decaySeconds];

        if (time() > $bucket['reset']) {
            $bucket = ['count' => 1, 'reset' => time() + $decaySeconds];
        } else {
            $bucket['count']++;
        }

        $_SESSION['_rate'][$key] = $bucket;
    }

    public static function clear(string $key): void
    {
        unset($_SESSION['_rate'][$key]);
    }
}