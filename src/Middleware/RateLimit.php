<?php

class RateLimit
{
    public static function handle(int $maxRequests = 30, int $windowSeconds = 60): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = md5($ip);
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "pet_hotel_rl_{$key}.json";

        $now = time();
        $data = ['count' => 0, 'reset_at' => $now + $windowSeconds];

        if (file_exists($file)) {
            $saved = json_decode((string) file_get_contents($file), true);
            if (is_array($saved) && ($saved['reset_at'] ?? 0) > $now) {
                $data = $saved;
            }
        }

        $data['count']++;
        file_put_contents($file, json_encode($data));

        header('X-RateLimit-Limit: ' . $maxRequests);
        header('X-RateLimit-Remaining: ' . max(0, $maxRequests - $data['count']));

        if ($data['count'] > $maxRequests) {
            $retryAfter = max(1, $data['reset_at'] - $now);
            header('Retry-After: ' . $retryAfter);
            Response::error(
                429,
                'TOO_MANY_REQUESTS',
                "Превышен лимит запросов ($maxRequests в минуту). Повторите через $retryAfter сек."
            );
        }
    }
}
