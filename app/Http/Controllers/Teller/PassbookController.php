<?php

namespace App\Http\Controllers\Teller;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PassbookController extends Controller
{
    public function show(Account $account)
    {
        $account->load('saver');

        if ($this->wantsJson()) {
            $transactions = Transaction::where('account_id', $account->id)
                ->where('status', 'success')
                ->orderBy('transaction_at')
                ->orderBy('id')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => [
                    'account' => $account,
                    'transactions' => $transactions,
                ],
            ]);
        }

        $history = $this->accountLedgerTransactions($account);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $transactions = new LengthAwarePaginator(
            $history->forPage($page, 20)->values(),
            $history->count(),
            20,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        );

        return view('teller.passbook.show', compact('account', 'transactions'));
    }

    public function print(Account $account, Request $request)
    {
        $account->load('saver');

        $startLine = max(1, min(20, (int) $request->input('start_line', 1)));
        $limit = 20 - $startLine + 1;

        $page = (int) $request->input('page', 1);

        if ($this->wantsJson($request)) {
            $transactions = Transaction::where('account_id', $account->id)
                ->where('status', 'success')
                ->orderBy('transaction_at')
                ->orderBy('id')
                ->forPage($page, $limit)
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'account' => $account,
                    'start_line' => $startLine,
                    'transactions' => $transactions,
                ],
            ]);
        }

        $transactions = $this->accountLedgerTransactions($account)
            ->forPage($page, $limit)
            ->values();

        return view('teller.passbook.print', compact('account', 'transactions', 'startLine'));
    }

    public function transactionDetail(Account $account, Transaction $transaction)
    {
        $this->authorize('view', $account);

        abort_unless(
            ($transaction->account_id === $account->id || $transaction->recipient_account_id === $account->id)
                && in_array($transaction->status, ['success', 'reversed'], true),
            404,
        );

        $transaction->load([
            'account.saver',
            'recipientAccount.saver',
            'teller',
            'journalEntries',
            'reversalOf.account.saver',
            'reversedBy',
        ]);

        return view('teller.passbook.transaction', compact('account', 'transaction'));
    }

    /** @return Collection<int, Transaction> */
    private function accountLedgerTransactions(Account $account): Collection
    {
        $transactions = Transaction::query()
            ->where(function ($query) use ($account) {
                $query->where('account_id', $account->id)
                    ->orWhere('recipient_account_id', $account->id);
            })
            ->whereIn('status', ['success', 'reversed'])
            ->with(['account.saver', 'recipientAccount.saver', 'teller', 'reversalOf'])
            ->orderBy('transaction_at')
            ->orderBy('id')
            ->get();

        $currentBalance = (int) $account->fresh()->balance;
        $totalMovement = 0;

        foreach ($transactions as $transaction) {
            $amount = (int) $transaction->amount;
            $totalMovement += $transaction->isCreditFor($account->id) ? $amount : -$amount;
        }

        $runningBalance = $currentBalance - $totalMovement;

        foreach ($transactions as $transaction) {
            $amount = (int) $transaction->amount;
            $runningBalance += $transaction->isCreditFor($account->id) ? $amount : -$amount;
            $transaction->setAttribute('account_balance_after', $runningBalance);
        }

        return $transactions;
    }
}
