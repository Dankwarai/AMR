<?php
namespace models;

class Message extends \Model
{
    protected string $table = 'messages';

    public function inbox(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.*, u.first_name, u.last_name, u.avatar
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.receiver_id = ?
             ORDER BY m.sent_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function sent(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.*, u.first_name, u.last_name
             FROM messages m
             JOIN users u ON u.id = m.receiver_id
             WHERE m.sender_id = ?
             ORDER BY m.sent_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function thread(int $userA, int $userB): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.*, u.first_name, u.last_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
             ORDER BY m.sent_at ASC"
        );
        $stmt->execute([$userA, $userB, $userB, $userA]);
        return $stmt->fetchAll();
    }

    public function markRead(int $userId, int $senderId): void
    {
        $this->db->prepare(
            "UPDATE messages SET is_read=1 WHERE receiver_id=? AND sender_id=?"
        )->execute([$userId, $senderId]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }
}
