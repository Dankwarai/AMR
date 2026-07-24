<?php
namespace controllers;

use models\Message;
use middleware\Auth;

class MessageController extends \Controller
{
    private function allowedRecipientIds(\PDO $db): array
    {
        if (Auth::primaryRole() !== 'parent') {
            return [];
        }

        $user = Auth::user();
        $studentIds = array_column($user['students'] ?? [], 'id');
        if (empty($studentIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $classMasterStmt = $db->prepare(
            "SELECT DISTINCT c.class_master_id FROM students st
             JOIN classes c ON c.id = st.class_id
             WHERE st.id IN ($placeholders) AND c.class_master_id IS NOT NULL"
        );
        $classMasterStmt->execute($studentIds);
        $classMasterIds = $classMasterStmt->fetchAll(\PDO::FETCH_COLUMN);

        $adminStmt = $db->prepare(
            "SELECT id FROM users WHERE role_id IN (
                SELECT id FROM roles WHERE name IN ('super_admin','proprietor')
            ) AND is_active=1"
        );
        $adminStmt->execute();
        $adminIds = $adminStmt->fetchAll(\PDO::FETCH_COLUMN);

        return array_unique([...$adminIds, ...$classMasterIds]);
    }

    public function index(): void
    {
        Auth::require();
        $db      = \Database::connect();
        $userId  = Auth::user()['id'];

        if (Auth::primaryRole() === 'parent') {
            $allowed = $this->allowedRecipientIds($db);
            if (empty($allowed)) {
                $users = [];
            } else {
                $placeholders = implode(',', array_fill(0, count($allowed), '?'));
                $usersStmt = $db->prepare(
                    "SELECT u.id, u.first_name, u.last_name, r.name AS role
                     FROM users u JOIN roles r ON r.id = u.role_id
                     WHERE u.id IN ($placeholders) AND u.is_active=1
                     ORDER BY FIELD(r.name, 'super_admin'), u.first_name"
                );
                $usersStmt->execute($allowed);
                $users = $usersStmt->fetchAll();
            }
        } else {
            $usersStmt = $db->prepare(
                "SELECT u.id, u.first_name, u.last_name, r.name AS role
                 FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.id != ? AND u.is_active=1 ORDER BY u.first_name"
            );
            $usersStmt->execute([$userId]);
            $users = $usersStmt->fetchAll();
        }

        $inbox   = (new Message)->inbox($userId);
        $sent    = (new Message)->sent($userId);
        $settings = $this->settings();
        $this->view('messages/index', compact('inbox','sent','users','settings'));
    }

    public function send(): void
    {
        Auth::require();
        $db         = \Database::connect();
        $receiverId = (int)$this->input('receiver_id');
        $body       = trim($_POST['body'] ?? '');

        if (!$receiverId || !$body) {
            $_SESSION['error'] = 'Recipient and message are required.';
            $this->redirect('/messages');
        }

        if (Auth::primaryRole() === 'parent') {
            $allowed = $this->allowedRecipientIds($db);
            if (!in_array($receiverId, $allowed)) {
                $_SESSION['error'] = 'You can only send messages to Proprietor, Admin, or your child\'s class master.';
                $this->redirect('/messages');
            }
        }

        $sender = Auth::user();
        (new Message)->insert([
            'sender_id'   => $sender['id'],
            'receiver_id' => $receiverId,
            'body'        => htmlspecialchars($body, ENT_QUOTES, 'UTF-8'),
        ]);
        $bodyPreview = substr(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'), 0, 100);
        \helpers\Notifier::send(
            'new_message',
            $receiverId,
            ['sender_name' => $sender['name'], 'body_preview' => $bodyPreview],
            'New message from ' . $sender['name'],
            $bodyPreview
        );
        $_SESSION['success'] = 'Message sent.';
        $this->redirect('/messages');
    }

    public function thread(int $userId): void
    {
        Auth::require();
        $me      = Auth::user()['id'];
        $db      = \Database::connect();

        // Parents can only view threads with allowed recipients
        if (Auth::primaryRole() === 'parent') {
            $allowed = $this->allowedRecipientIds($db);
            if (!in_array($userId, $allowed)) {
                $_SESSION['error'] = 'You can only view conversations with Proprietor, Admin, or your child\'s class master.';
                $this->redirect('/messages');
            }
        }

        $model   = new Message;
        $model->markRead($me, $userId);
        $thread  = $model->thread($me, $userId);

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE id=?");
        $stmt->execute([$userId]);
        $other = $stmt->fetch();

        if (Auth::primaryRole() === 'parent') {
            $allowed = $this->allowedRecipientIds($db);
            if (empty($allowed)) {
                $users = [];
            } else {
                $placeholders = implode(',', array_fill(0, count($allowed), '?'));
                $usersStmt = $db->prepare(
                    "SELECT id, first_name, last_name FROM users WHERE id IN ($placeholders) AND is_active=1 ORDER BY first_name"
                );
                $usersStmt->execute($allowed);
                $users = $usersStmt->fetchAll();
            }
        } else {
            $usersStmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE id != ? AND is_active=1 ORDER BY first_name");
            $usersStmt->execute([$me]);
            $users = $usersStmt->fetchAll();
        }

        $settings = $this->settings();
        $this->view('messages/thread', compact('thread','other','users','settings'));
    }
}
