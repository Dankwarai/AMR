<?php
namespace helpers;

/**
 * Sends an in-app notification, rendering its wording from an admin-configurable
 * template (notification_templates table) when one exists and is active, falling
 * back to the given hardcoded default otherwise so a misconfigured/missing
 * template never breaks the underlying feature.
 */
class Notifier
{
    public static function send(string $templateKey, int $userId, array $vars, string $fallbackTitle, string $fallbackBody): void
    {
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT title_template, body_template FROM notification_templates WHERE `key` = ? AND is_active = 1");
        $stmt->execute([$templateKey]);
        $tpl = $stmt->fetch();

        $title = $tpl ? self::render($tpl['title_template'], $vars) : $fallbackTitle;
        $body  = $tpl ? self::render($tpl['body_template'], $vars) : $fallbackBody;

        $db->prepare("INSERT INTO notifications (user_id, title, body) VALUES (?,?,?)")->execute([$userId, $title, $body]);
    }

    private static function render(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', fn($m) => (string)($vars[$m[1]] ?? ''), $template);
    }
}
