<?php
declare(strict_types=1);

/**
 * Lớp SmtpMailer (OOP PHP thuần gửi email HTML qua Gmail SMTP STARTTLS cổng 587).
 * Không cần cài Composer hay PHPMailer. Đọc cấu hình từ .env (SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS).
 */
class SmtpMailer
{
    private string $host;
    private int $port;
    private string $user;
    private string $pass;
    private string $fromName;

    public function __construct()
    {
        $this->host     = env('SMTP_HOST', 'smtp.gmail.com');
        $this->port     = (int)env('SMTP_PORT', '587');
        $this->user     = env('SMTP_USER', '');
        $this->pass     = str_replace(' ', '', env('SMTP_PASS', ''));
        $this->fromName = env('SMTP_FROM_NAME', 'Shop Cau Long Sports');
    }

    public function isConfigured(): bool
    {
        return $this->user !== '' && $this->pass !== '';
    }

    /** @return array{ok:bool, error:string} */
    public function sendHtml(string $toEmail, string $subject, string $htmlBody): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Chua cau hinh SMTP_USER / SMTP_PASS trong file .env'];
        }

        $errno  = 0;
        $errstr = '';
        $sock   = @stream_socket_client("tcp://{$this->host}:{$this->port}", $errno, $errstr, 10);
        if (!is_resource($sock)) {
            return ['ok' => false, 'error' => "Khong ket noi duoc SMTP ({$errstr})"];
        }

        stream_set_timeout($sock, 12);

        $read = function () use ($sock): string {
            $resp = '';
            while (($line = fgets($sock, 515)) !== false) {
                $resp .= $line;
                if (strlen($line) >= 4 && $line[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };

        $cmd = function (string $command, int $expectCode) use ($sock, $read): array {
            fwrite($sock, $command . "\r\n");
            $resp = $read();
            $code = (int)substr($resp, 0, 3);
            return ['ok' => $code === $expectCode, 'resp' => trim($resp)];
        };

        $greet = $read();
        if ((int)substr($greet, 0, 3) !== 220) {
            fclose($sock);
            return ['ok' => false, 'error' => 'SMTP greeting error: ' . trim($greet)];
        }

        $r = $cmd('EHLO localhost', 250);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'EHLO failed: ' . $r['resp']];
        }

        $r = $cmd('STARTTLS', 220);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'STARTTLS failed: ' . $r['resp']];
        }

        if (!@stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($sock);
            return ['ok' => false, 'error' => 'Khong bat duoc ma hoa TLS (kiem tra php_openssl trong XAMPP)'];
        }

        $r = $cmd('EHLO localhost', 250);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'EHLO TLS failed: ' . $r['resp']];
        }

        $r = $cmd('AUTH LOGIN', 334);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'AUTH LOGIN failed: ' . $r['resp']];
        }

        $r = $cmd(base64_encode($this->user), 334);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'SMTP User rejected: ' . $r['resp']];
        }

        $r = $cmd(base64_encode($this->pass), 235);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'SMTP Password rejected (dung Mat khau ung dung 16 ky tu): ' . $r['resp']];
        }

        $r = $cmd("MAIL FROM:<{$this->user}>", 250);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'MAIL FROM failed: ' . $r['resp']];
        }

        $r = $cmd("RCPT TO:<{$toEmail}>", 250);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'RCPT TO failed: ' . $r['resp']];
        }

        $r = $cmd('DATA', 354);
        if (!$r['ok']) {
            fclose($sock);
            return ['ok' => false, 'error' => 'DATA failed: ' . $r['resp']];
        }

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFrom    = '=?UTF-8?B?' . base64_encode($this->fromName) . '?=';

        $headers  = "From: {$encodedFrom} <{$this->user}>\r\n";
        $headers .= "To: <{$toEmail}>\r\n";
        $headers .= "Subject: {$encodedSubject}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Content-Transfer-Encoding: base64\r\n";

        $message = $headers . "\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
        $r = $cmd($message, 250);

        $cmd('QUIT', 221);
        fclose($sock);

        return $r['ok']
            ? ['ok' => true, 'error' => '']
            : ['ok' => false, 'error' => 'Gui noi dung that bai: ' . $r['resp']];
    }
}
