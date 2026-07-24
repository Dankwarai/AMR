<?php
namespace controllers;

use middleware\Auth;
use helpers\Gate;
use models\Expense;
use helpers\LedgerService;

class ExpenseController extends \Controller
{
    public function index(): void
    {
        Gate::requireAny('expenses.view', 'super_admin', 'principal', 'head_master', 'accountant');
        $db  = \Database::connect();
        $sid = Auth::sectionId();

        $model    = new Expense();
        $expenses = $model->allWithAccount($sid);
        $totals   = $model->totalsByStatus($sid);

        $accountsSql = "SELECT id, code, name FROM chart_of_accounts WHERE type='expense' ORDER BY code";
        $accounts    = $db->query($accountsSql)->fetchAll();

        $settings = $this->settings();
        $this->view('finance/expenses', compact('expenses', 'totals', 'accounts', 'settings'));
    }

    public function store(): void
    {
        Gate::requireAny('expenses.create', 'super_admin', 'principal', 'accountant');
        $db        = \Database::connect();
        $accountId = (int)$this->input('account_id');
        $amount    = (float)str_replace(',', '', $this->input('amount'));
        $vendor    = trim($this->input('vendor'));
        $desc      = trim($this->input('description'));
        $date      = $this->input('expense_date') ?: date('Y-m-d');
        $method    = $this->input('payment_method', 'cash');

        if ($amount <= 0 || $accountId <= 0 || $desc === '') {
            $_SESSION['error'] = 'Please fill in category, description and a valid amount.';
            $this->redirect('/finance/expenses');
        }

        $sectionId = Auth::sectionId();

        $model = new Expense();
        $id = $model->insert([
            'expense_date'   => $date,
            'account_id'     => $accountId,
            'vendor'         => $vendor ?: null,
            'description'    => $desc,
            'amount'         => $amount,
            'payment_method' => $method,
            'section_id'     => $sectionId,
            'status'         => 'pending',
            'recorded_by'    => Auth::user()['id'],
        ]);

        $this->audit('Created expense', 'finance', ['id' => $id, 'amount' => $amount, 'description' => $desc]);

        $_SESSION['success'] = 'Expense recorded and pending approval.';
        $this->redirect('/finance/expenses');
    }

    public function approve(int $id): void
    {
        Gate::requireAny('expenses.approve', 'super_admin', 'principal');
        $model   = new Expense();
        $expense = $model->find($id);
        if (!$expense || $expense['status'] !== 'pending') {
            $_SESSION['error'] = 'Expense not found or already processed.';
            $this->redirect('/finance/expenses');
        }

        $model->update($id, ['status' => 'approved', 'approved_by' => Auth::user()['id']]);
        $this->audit('Approved expense', 'finance', ['id' => $id]);

        $_SESSION['success'] = 'Expense approved.';
        $this->redirect('/finance/expenses');
    }

    public function markPaid(int $id): void
    {
        Gate::requireAny('expenses.pay', 'super_admin', 'accountant');
        $model   = new Expense();
        $expense = $model->find($id);
        if (!$expense || !in_array($expense['status'], ['approved', 'pending'], true)) {
            $_SESSION['error'] = 'Expense not found or already paid.';
            $this->redirect('/finance/expenses');
        }

        $model->update($id, ['status' => 'paid']);

        $db  = \Database::connect();
        $acc = $db->prepare("SELECT code FROM chart_of_accounts WHERE id=?");
        $acc->execute([$expense['account_id']]);
        $accountCode = $acc->fetchColumn();

        try {
            LedgerService::post(
                date('Y-m-d'),
                'Expense — ' . $expense['description'],
                (string)$accountCode,
                LedgerService::cashOrBankCode($expense['payment_method']),
                (float)$expense['amount'],
                'expense',
                $id,
                $expense['section_id'] !== null ? (int)$expense['section_id'] : null,
                Auth::user()['id']
            );
        } catch (\Throwable $e) {
            error_log('Ledger post (expense markPaid) failed: ' . $e->getMessage());
        }

        $this->audit('Marked expense paid', 'finance', ['id' => $id, 'amount' => $expense['amount']]);

        $_SESSION['success'] = 'Expense marked as paid.';
        $this->redirect('/finance/expenses');
    }

    public function delete(int $id): void
    {
        Gate::require('expenses.create');
        $model = new Expense();
        $model->deleteWithAudit($id, 'finance');
        $_SESSION['success'] = 'Expense deleted.';
        $this->redirect('/finance/expenses');
    }

    public function exportCsv(): void
    {
        Gate::requireAny('expenses.view', 'super_admin', 'principal', 'accountant');
        $model    = new Expense();
        $expenses = $model->allWithAccount(Auth::sectionId());

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="expenses_' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Category', 'Vendor', 'Description', 'Amount', 'Method', 'Status', 'Recorded By']);
        foreach ($expenses as $e) {
            fputcsv($out, [
                $e['expense_date'], $e['account_name'], $e['vendor'] ?? '', $e['description'],
                $e['amount'], $e['payment_method'], $e['status'], $e['recorded_by_name'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}
