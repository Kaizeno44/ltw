<?php
declare(strict_types=1);

/**
 * Lớp RabbitMQClient (OOP PHP thuần kết nối RabbitMQ Management HTTP API - không cần cài ext-amqp).
 * Cho phép đẩy sự kiện đặt hàng & thanh toán vào hàng đợi RabbitMQ thật để worker.php xử lý bất đồng bộ.
 */
class RabbitMQClient
{
    private string $baseUrl;
    private string $authHeader;

    public function __construct()
    {
        $host = env('RABBITMQ_HOST', '127.0.0.1');
        $port = env('RABBITMQ_HTTP_PORT', '15672');
        $user = env('RABBITMQ_USER', 'guest');
        $pass = env('RABBITMQ_PASS', 'guest');

        $this->baseUrl    = "http://{$host}:{$port}/api";
        $this->authHeader = 'Basic ' . base64_encode("{$user}:{$pass}");
    }

    /** @return array{ok:bool, status:int, body:mixed} */
    private function request(string $method, string $path, ?array $jsonBody = null, float $timeout = 0.6): array
    {
        $headers = [
            'Authorization: ' . $this->authHeader,
            'Content-Type: application/json',
        ];
        $opts = [
            'http' => [
                'method'        => $method,
                'header'        => implode("\r\n", $headers) . "\r\n",
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
        ];
        if ($jsonBody !== null) {
            $opts['http']['content'] = json_encode($jsonBody, JSON_UNESCAPED_UNICODE);
        }

        $ctx = stream_context_create($opts);
        $raw = @file_get_contents($this->baseUrl . $path, false, $ctx);
        if ($raw === false) {
            return ['ok' => false, 'status' => 0, 'body' => null];
        }

        $status = 200;
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = (int)$m[1];
        }

        return [
            'ok'     => $status >= 200 && $status < 300,
            'status' => $status,
            'body'   => json_decode($raw, true),
        ];
    }

    public function isConnected(): bool
    {
        $res = $this->request('GET', '/aliveness-test/%2F', null, 0.35);
        return $res['ok'] && (($res['body']['status'] ?? '') === 'ok');
    }

    public function declareQueue(string $queue): bool
    {
        $res = $this->request('PUT', '/queues/%2F/' . rawurlencode($queue), [
            'durable'     => true,
            'auto_delete' => false,
        ]);
        return $res['ok'];
    }

    public function publish(string $queue, array $payload): bool
    {
        if (!$this->declareQueue($queue)) {
            return false;
        }
        $res = $this->request('POST', '/exchanges/%2F/amq.default/publish', [
            'properties'       => ['delivery_mode' => 2, 'content_type' => 'application/json'],
            'routing_key'      => $queue,
            'payload'          => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'payload_encoding' => 'string',
        ]);
        return $res['ok'] && !empty($res['body']['routed']);
    }

    public function consumeOne(string $queue): ?array
    {
        $res = $this->request('POST', '/queues/%2F/' . rawurlencode($queue) . '/get', [
            'count'    => 1,
            'ackmode'  => 'ack_requeue_false',
            'encoding' => 'auto',
        ], 1.5);

        if (!$res['ok'] || !is_array($res['body']) || empty($res['body'][0]['payload'])) {
            return null;
        }

        $decoded = json_decode((string)$res['body'][0]['payload'], true);
        return is_array($decoded) ? $decoded : null;
    }

    public function getQueueMessageCount(string $queue): ?int
    {
        $res = $this->request('GET', '/queues/%2F/' . rawurlencode($queue), null, 0.4);
        if (!$res['ok'] || !is_array($res['body'])) {
            return null;
        }
        return (int)($res['body']['messages'] ?? 0);
    }
}
