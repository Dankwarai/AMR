<?php
namespace helpers;

use Controller;

class Mailer
{
    /**
     * Sends an email using the system SMTP settings.
     * Refactored to use a real SMTP socket connection for Gmail/External support.
     */
    public static function send(string $to, string $subject, string $message): bool
    {
        // 1. Fetch settings
        $settings = (new class extends Controller { public function getSettings() { return $this->settings(); } })->getSettings();
        
        $host       = $settings['smtp_host'] ?? '';
        $port       = (int)($settings['smtp_port'] ?? 587);
        $user       = $settings['smtp_user'] ?? '';
        $pass       = $settings['smtp_pass'] ?? '';
        $encryption = $settings['smtp_encryption'] ?? 'tls';
        $fromName   = $settings['smtp_from_name'] ?: ($settings['school_name'] ?? 'School System');
        $fromEmail  = $settings['school_email'] ?: ($user ?: 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'school.com'));

        // If no SMTP host is configured, fallback to basic mail()
        if (empty($host)) {
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=utf-8',
                "From: =?utf-8?B?" . base64_encode($fromName) . "?= <{$fromEmail}>",
                'X-Mailer: PHP/' . phpversion()
            ];
            return @mail($to, $subject, self::template($subject, $message, $settings), implode("\r\n", $headers));
        }

        // 2. SMTP Socket Implementation
        try {
            return self::smtpSend($to, $subject, $message, [
                'host' => $host,
                'port' => $port,
                'user' => $user,
                'pass' => $pass,
                'enc'  => $encryption,
                'from_email' => $fromEmail,
                'from_name'  => $fromName,
                'template'   => self::template($subject, $message, $settings)
            ]);
        } catch (\Exception $e) {
            error_log("Mailer Exception: " . $e->getMessage());
            // Store last error in session for admin debugging if logged in
            if (!empty($_SESSION['user'])) $_SESSION['mailer_error'] = $e->getMessage();
            return false;
        }
    }

    private static function smtpSend($to, $subject, $message, $config): bool
    {
        $host = $config['host'];
        if ($config['enc'] === 'ssl') $host = "ssl://{$host}";
        
        $socket = @fsockopen($host, $config['port'], $errno, $errstr, 15);
        if (!$socket) throw new \Exception("SMTP Connection failed: $errstr ($errno)");

        $res = function($s) {
            $data = "";
            while($str = fgets($s, 515)) {
                $data .= $str;
                if(substr($str, 3, 1) == " ") break;
            }
            return $data;
        };

        $cmd = function($s, $cmd) use ($res) {
            fputs($s, $cmd . "\r\n");
            return $res($s);
        };

        $initial = $res($socket); 
        if (strpos($initial, '220') === false) throw new \Exception("Server not ready: " . $initial);

        $cmd($socket, "EHLO " . ($_SERVER['HTTP_HOST'] ?? 'localhost'));

        if ($config['enc'] === 'tls') {
            $cmd($socket, "STARTTLS");
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \Exception("Failed to start TLS encryption");
            }
            $cmd($socket, "EHLO " . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        }

        if (!empty($config['user']) && !empty($config['pass'])) {
            $cmd($socket, "AUTH LOGIN");
            $cmd($socket, base64_encode($config['user']));
            $authRes = $cmd($socket, base64_encode($config['pass']));
            if (strpos($authRes, '235') === false) {
                throw new \Exception("SMTP Authentication Failed: " . $authRes);
            }
        }

        $cmd($socket, "MAIL FROM: <{$config['from_email']}>");
        $cmd($socket, "RCPT TO: <{$to}>");
        $cmd($socket, "DATA");

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=utf-8\r\n";
        $headers .= "To: <{$to}>\r\n";
        $headers .= "From: =?utf-8?B?" . base64_encode($config['from_name']) . "?= <{$config['from_email']}>\r\n";
        $headers .= "Subject: =?utf-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "X-Mailer: SchoolSystemMailer\r\n";

        fputs($socket, $headers . "\r\n" . $config['template'] . "\r\n.\r\n");
        $final = $res($socket);
        $cmd($socket, "QUIT");
        fclose($socket);

        return strpos($final, '250') !== false;
    }

    private static function template(string $title, string $content, array $settings): string
    {
        $school = htmlspecialchars($settings['school_name'] ?? 'Our School');
        $color  = $settings['color_primary'] ?? '#546B41';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; border: 1px solid #eee; overflow: hidden; border-radius: 8px; }
                .header { background: {$color}; color: #fff; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 40px; background: #fff; }
                .footer { background: #f9f9f9; padding: 20px; text-align: center; font-size: 12px; color: #777; border-top: 1px solid #eee; }
                .btn { display: inline-block; padding: 12px 25px; background: {$color}; color: #fff !important; text-decoration: none; border-radius: 6px; font-weight: bold; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$school}</h1>
                </div>
                <div class='content'>
                    <h2 style='color:{$color}; margin-top:0;'>{$title}</h2>
                    {$content}
                </div>
                <div class='footer'>
                    &copy; " . date('Y') . " {$school}. All rights reserved.<br>
                    " . htmlspecialchars($settings['school_address'] ?? '') . "
                </div>
            </div>
        </body>
        </html>
        ";
    }
}
