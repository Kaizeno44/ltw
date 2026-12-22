<?php
declare(strict_types=1);

/**
 * Lớp RedisCache (OOP PHP thuần giao tiếp RESP protocol qua TCP socket - không cần cài ext-redis DLL).
 * Có cơ chế Fallback an toàn: nếu Redis chưa bật, ứng dụng tự động dùng MySQL bình thường.
 */
class RedisCache
{
    private static ?self $instance = null;
    /** @var resource|null */
    private $socket = null;
    private bool $connected = false;
    private string $host;
    private int $port;

    private function __construct()
    {
        $this->host = env('REDIS_HOST', '127.0.0.1');
        $this->port = (int)env('REDIS_PORT', '6379');
        $this->connect();
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function connect(): void
    {
        $errno  = 0;
        $errstr = '';
        $sock   = @stream_socket_client(
            "tcp://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            0.25
        );
        if (is_resource($sock)) {
            stream_set_timeout($sock, 1);
            $this->socket    = $sock;
            $this->connected = true;
        }
    }

    public function isConnected(): bool
    {
        return $this->connected && is_resource($this->socket);
    }

    /**
     * Gửi lệnh Redis theo chuẩn RESP và đọc phản hồi
     * @param array<int, string|int> $args
     * @return mixed
     */
    private function command(array $args)
    {
        if (!$this->isConnected()) {
            return null;
        }

        $payload = '*' . count($args) . "\r\n";
        foreach ($args as $arg) {
            $str = (string)$arg;
            $payload .= '$' . strlen($str) . "\r\n" . $str . "\r\n";
        }

        if (@fwrite($this->socket, $payload) === false) {
            $this->connected = false;
            return null;
        }

        return $this->readResponse();
    }

    /** @return mixed */
    private function readResponse()
    {
        $line = @fgets($this->socket);
        if ($line === false || $line === '') {
            $this->connected = false;
            return null;
        }

        $type = $line[0];
        $body = substr($line, 1, -2);

        if ($type === '+') {
            return $body;
        }
        if ($type === '-') {
            return null;
        }
        if ($type === ':') {
            return (int)$body;
        }
        if ($type === '$') {
            $len = (int)$body;
            if ($len < 0) {
                return null;
            }
            $data = '';
            $need = $len + 2;
            while (strlen($data) < $need) {
                $chunk = @fread($this->socket, $need - strlen($data));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $data .= $chunk;
            }
            return substr($data, 0, $len);
        }
        if ($type === '*') {
            $count = (int)$body;
            if ($count < 0) {
                return null;
            }
            $arr = [];
            for ($i = 0; $i < $count; $i++) {
                $arr[] = $this->readResponse();
            }
            return $arr;
        }

        return null;
    }

    public function ping(): bool
    {
        return $this->command(['PING']) === 'PONG';
    }

    public function get(string $key): ?string
    {
        $val = $this->command(['GET', $key]);
        return is_string($val) ? $val : null;
    }

    public function set(string $key, string $value, int $ttlSeconds = 300): bool
    {
        $res = $this->command(['SETEX', $key, $ttlSeconds, $value]);
        return $res === 'OK';
    }

    public function del(string $key): void
    {
        $this->command(['DEL', $key]);
    }

    public function flushPrefix(string $prefix): int
    {
        $keys = $this->command(['KEYS', $prefix . '*']);
        if (!is_array($keys) || empty($keys)) {
            return 0;
        }
        $deleted = 0;
        foreach ($keys as $k) {
            if (is_string($k)) {
                $this->del($k);
                $deleted++;
            }
        }
        return $deleted;
    }

    /**
     * Rate Limiting: tăng bộ đếm trong cửa sổ thời gian TTL (VD: chống brute-force đăng nhập)
     */
    public function incrementRateLimit(string $key, int $windowSeconds = 60): int
    {
        if (!$this->isConnected()) {
            return 0;
        }
        $count = (int)$this->command(['INCR', $key]);
        if ($count === 1) {
            $this->command(['EXPIRE', $key, $windowSeconds]);
        }
        return $count;
    }

    public function ttl(string $key): int
    {
        $t = $this->command(['TTL', $key]);
        return is_int($t) ? $t : 0;
    }
}
