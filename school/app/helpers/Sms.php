<?php
namespace helpers;

class Sms
{
    /**
     * Sends an SMS via the gateway configured in system_settings
     * (sms_gateway: 'termii' or 'twilio'; sms_api_key; sms_sender_id).
     * For Twilio, store the API key as "ACCOUNT_SID:AUTH_TOKEN" and the
     * sender ID as the Twilio phone number.
     * Returns false (no-op) when no gateway is configured.
     */
    public static function send(string $to, string $message, ?array $settings = null): bool
    {
        if ($settings === null) {
            $rows = \Database::connect()
                ->query("SELECT `key`, `value` FROM system_settings WHERE `key` IN ('sms_gateway','sms_api_key','sms_sender_id')")
                ->fetchAll();
            $settings = array_column($rows, 'value', 'key');
        }

        $gateway = trim($settings['sms_gateway'] ?? '');
        $apiKey  = trim($settings['sms_api_key'] ?? '');
        $sender  = trim($settings['sms_sender_id'] ?? '');
        $to      = trim($to);

        if ($gateway === '' || $apiKey === '' || $to === '') {
            return false;
        }

        try {
            return match ($gateway) {
                'termii' => self::sendTermii($to, $message, $apiKey, $sender),
                'twilio' => self::sendTwilio($to, $message, $apiKey, $sender),
                default  => false,
            };
        } catch (\Throwable $e) {
            error_log('Sms::send error: ' . $e->getMessage());
            return false;
        }
    }

    private static function sendTermii(string $to, string $message, string $apiKey, string $sender): bool
    {
        $payload = json_encode([
            'to'      => $to,
            'from'    => $sender ?: 'N-Alert',
            'sms'     => $message,
            'type'    => 'plain',
            'channel' => 'generic',
            'api_key' => $apiKey,
        ]);

        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 15,
        ]]);

        $raw = @file_get_contents('https://api.ng.termii.com/api/sms/send', false, $ctx);
        if (!$raw) return false;

        $resp = json_decode($raw, true);
        return isset($resp['message_id']) || (($resp['code'] ?? '') === 'ok');
    }

    private static function sendTwilio(string $to, string $message, string $apiKey, string $sender): bool
    {
        // api_key format: "ACCOUNT_SID:AUTH_TOKEN"
        [$sid, $token] = explode(':', $apiKey, 2) + [null, null];
        if (!$sid || !$token) {
            error_log('Sms::sendTwilio: api key must be "ACCOUNT_SID:AUTH_TOKEN"');
            return false;
        }

        $payload = http_build_query([
            'To'   => $to,
            'From' => $sender,
            'Body' => $message,
        ]);

        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n"
                       . 'Authorization: Basic ' . base64_encode("{$sid}:{$token}") . "\r\n",
            'content' => $payload,
            'timeout' => 15,
        ]]);

        $raw = @file_get_contents(
            "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json",
            false, $ctx
        );
        if (!$raw) return false;

        $resp = json_decode($raw, true);
        return isset($resp['sid']);
    }
}
