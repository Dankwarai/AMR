<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;

class LibraryController extends \Controller
{
    public function index(): void
    {
        Auth::require();
        $db       = \Database::connect();
        $search   = $this->input('search', '');
        $sql      = "SELECT * FROM books";
        $params   = [];
        if ($search) { $sql .= " WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?"; $params = ["%$search%","%$search%","%$search%"]; }
        $sql .= " ORDER BY title";
        $stmt     = $db->prepare($sql);
        $stmt->execute($params);
        $books    = $stmt->fetchAll();
        $settings = $this->settings();
        $this->view('library/index', compact('books','search','settings'));
    }

    public function store(): void
    {
        Gate::requireAny('library.manage_books', 'super_admin','principal');
        $db = \Database::connect();
        $db->prepare("INSERT INTO books (title, author, isbn, category, quantity, available) VALUES (?,?,?,?,?,?)")
           ->execute([
               $this->input('title'), $this->input('author'),
               $this->input('isbn') ?: null, $this->input('category'),
               (int)$this->input('quantity') ?: 1,
               (int)$this->input('quantity') ?: 1,
           ]);
        $_SESSION['success'] = 'Book added.';
        $this->redirect('/library');
    }

    public function delete(int $id): void
    {
        Gate::require('library.manage_books');
        \Database::connect()->prepare("DELETE FROM books WHERE id=?")->execute([$id]);
        $_SESSION['success'] = 'Book deleted.';
        $this->redirect('/library');
    }

    public function borrow(int $bookId): void
    {
        Gate::requireAny('library.manage_borrows', 'super_admin','principal');
        $db     = \Database::connect();
        $userId = (int)$this->input('user_id');
        $due    = $this->input('due_date');

        // Check availability
        $avail = $db->prepare("SELECT available FROM books WHERE id=?");
        $avail->execute([$bookId]);
        if (!$avail->fetchColumn()) {
            $_SESSION['error'] = 'No copies available.';
            $this->redirect('/library');
        }

        $db->prepare("INSERT INTO book_borrows (book_id, user_id, borrowed_at, due_date) VALUES (?,?,CURDATE(),?)")
           ->execute([$bookId, $userId, $due]);
        $db->prepare("UPDATE books SET available = available - 1 WHERE id=?")->execute([$bookId]);
        $_SESSION['success'] = 'Book borrowed.';
        $this->redirect('/library');
    }

    public function returnBook(int $borrowId): void
    {
        Gate::requireAny('library.manage_borrows', 'super_admin','principal');
        $db   = \Database::connect();
        $stmt = $db->prepare("SELECT * FROM book_borrows WHERE id=?");
        $stmt->execute([$borrowId]);
        $borrow = $stmt->fetch();
        if (!$borrow || $borrow['returned_at']) { $this->redirect('/library'); }

        $days = max(0, (int)((time() - strtotime($borrow['due_date'])) / 86400));
        $fine = $days * 50; // 50 per day fine

        $db->prepare("UPDATE book_borrows SET returned_at=CURDATE(), fine=? WHERE id=?")->execute([$fine, $borrowId]);
        $db->prepare("UPDATE books SET available = available + 1 WHERE id=?")->execute([$borrow['book_id']]);
        $_SESSION['success'] = $fine ? "Book returned. Fine: {$fine}" : 'Book returned.';
        $this->redirect('/library');
    }

    public function borrows(): void
    {
        Gate::requireAny('library.manage_borrows', 'super_admin','principal','head_master');
        $db   = \Database::connect();
        $sid  = Auth::sectionId();
        if ($sid) {
            $stmt = $db->prepare(
                "SELECT bb.*, b.title, u.first_name, u.last_name
                 FROM book_borrows bb
                 JOIN books b ON b.id = bb.book_id
                 JOIN users u ON u.id = bb.user_id
                 JOIN students st ON st.user_id = u.id
                 WHERE st.section_id = ?
                 ORDER BY bb.borrowed_at DESC"
            );
            $stmt->execute([$sid]);
        } else {
            $stmt = $db->query(
                "SELECT bb.*, b.title, u.first_name, u.last_name
                 FROM book_borrows bb
                 JOIN books b ON b.id = bb.book_id
                 JOIN users u ON u.id = bb.user_id
                 ORDER BY bb.borrowed_at DESC"
            );
        }
        $borrows  = $stmt->fetchAll();
        $users    = $db->query("SELECT id, first_name, last_name FROM users WHERE is_active=1 ORDER BY first_name")->fetchAll();
        $settings = $this->settings();
        $this->view('library/borrows', compact('borrows','users','settings'));
    }
}
