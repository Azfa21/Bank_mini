<?php

namespace Tests\Feature\Teller;

use App\Models\Account;
use App\Models\Saver;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReversalService;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Hash;

class PassbookTest extends TellerTestCase
{
    private function seedTransactions(int $count): void
    {
        $service = app(TransactionService::class);

        foreach (range(1, $count) as $i) {
            $service->deposit($this->account, [
                'slip_number' => 'SLIP-PB-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'slip_amount' => 1000 * $i,
            ], $this->teller);
        }
    }

    private function createRecipientAccount(): Account
    {
        $recipient = Saver::create([
            'student_number' => '2023988',
            'full_name' => 'Budi Penerima',
            'class_name' => 'X RPL 5',
            'pin_hash' => Hash::make('654321'),
            'qr_code_value' => 'qr-passbook-recipient',
            'created_by' => $this->admin->id,
            'status' => 'active',
        ]);

        return Account::create([
            'account_number' => '2026/2027-988',
            'saver_id' => $recipient->id,
            'balance' => 5000,
            'opening_balance' => 5000,
            'minimum_balance' => 10000,
            'academic_year' => '2026/2027',
            'status' => 'active',
            'opened_at' => now(),
        ]);
    }

    private function createSecondTeller(): User
    {
        return User::create([
            'username' => 'teller2',
            'email' => 'teller2@example.test',
            'password_hash' => Hash::make('password'),
            'full_name' => 'Teller Dua',
            'role' => 'teller',
            'status' => 'active',
        ]);
    }

    public function test_show_page_lists_passbook_transactions(): void
    {
        $this->seedTransactions(3);

        $response = $this->actingAsTeller()
            ->get(route('teller.passbook.show', $this->account))
            ->assertOk()
            ->assertSee('Buku Tabungan Fisik')
            ->assertSee($this->account->account_number)
            ->assertSee('Setoran');

        $transactions = $response->viewData('transactions');

        $this->assertSame(3, $transactions->count());
    }

    public function test_show_paginates_twenty_rows_per_page(): void
    {
        $this->seedTransactions(21);

        $response = $this->actingAsTeller()
            ->get(route('teller.passbook.show', ['account' => $this->account, 'page' => 2]))
            ->assertOk();

        $viewTransactions = $response->viewData('transactions');

        $this->assertSame(1, $viewTransactions->count());
        $this->assertEquals(2, $viewTransactions->lastPage());
    }

    public function test_incoming_and_outgoing_transfers_show_counterparty_and_correct_balances(): void
    {
        $recipient = $this->createRecipientAccount();
        $transfer = app(TransactionService::class)->transfer(
            $this->account,
            $recipient,
            ['amount' => 10000, 'notes' => 'Iuran kelas'],
            '123456',
            $this->teller,
        );
        app(TransactionService::class)->deposit($recipient, [
            'slip_number' => 'SLIP-PB-IN-001',
            'slip_amount' => 2000,
        ], $this->teller);

        $outgoing = $this->actingAsTeller()
            ->get(route('teller.passbook.show', $this->account))
            ->assertOk()
            ->assertSee('Transfer keluar')
            ->assertSee('Budi Penerima')
            ->assertSee('Iuran kelas');

        $outgoingRows = $outgoing->viewData('transactions')->getCollection();
        $this->assertCount(1, $outgoingRows);
        $this->assertSame($transfer->id, $outgoingRows->first()->id);
        $this->assertSame(15000, $outgoingRows->first()->account_balance_after);

        $incoming = $this->actingAsTeller()
            ->get(route('teller.passbook.show', $recipient))
            ->assertOk()
            ->assertSee('Transfer masuk')
            ->assertSee('Ani Wijaya')
            ->assertSee('Iuran kelas')
            ->assertSee(route('teller.passbook.transactions.show', [$recipient, $transfer]));

        $incomingRows = $incoming->viewData('transactions')->getCollection();
        $this->assertCount(2, $incomingRows);
        $this->assertSame($transfer->id, $incomingRows->first()->id);
        $this->assertSame(15000, $incomingRows->first()->account_balance_after);
        $this->assertSame(17000, $incomingRows->last()->account_balance_after);

        $this->actingAsTeller()
            ->get(route('teller.passbook.print', ['account' => $recipient]))
            ->assertOk()
            ->assertSee('Transfer masuk')
            ->assertSee('Ani Wijaya')
            ->assertSee('2026/2027-001');
    }

    public function test_transfer_detail_is_available_from_either_account_and_scoped_to_that_account(): void
    {
        $recipient = $this->createRecipientAccount();
        $otherTeller = $this->createSecondTeller();
        $transfer = app(TransactionService::class)->transfer(
            $this->account,
            $recipient,
            ['amount' => 10000, 'notes' => 'Iuran kelas'],
            '123456',
            $otherTeller,
        );
        $deposit = app(TransactionService::class)->deposit($this->account, [
            'slip_number' => 'SLIP-PB-SCOPE-001',
            'slip_amount' => 1000,
        ], $this->teller);

        $this->actingAsTeller()
            ->get(route('teller.passbook.transactions.show', [$recipient, $transfer]))
            ->assertOk()
            ->assertSee('Rekening pengirim')
            ->assertSee('Ani Wijaya')
            ->assertSee('Budi Penerima')
            ->assertSee('Teller Dua')
            ->assertSee('Iuran kelas');

        $this->actingAsTeller()
            ->get(route('teller.transactions.receipt', $transfer))
            ->assertForbidden();

        $this->actingAsTeller()
            ->get(route('teller.passbook.transactions.show', [$recipient, $deposit]))
            ->assertNotFound();
    }

    public function test_generated_transfer_note_is_not_shown_as_a_customer_keterangan(): void
    {
        $recipient = $this->createRecipientAccount();
        $transfer = app(TransactionService::class)->transfer(
            $this->account,
            $recipient,
            ['amount' => 10000],
            '123456',
            $this->teller,
        );

        $this->assertSame('Transfer ke Rek. '.$recipient->account_number, $transfer->notes);
        $this->assertNull($transfer->displayNotes());

        $this->actingAsTeller()
            ->get(route('teller.passbook.show', $recipient))
            ->assertOk()
            ->assertDontSee('Keterangan: Transfer ke Rek.');
    }

    public function test_reversed_transfer_remains_visible_on_both_accounts_with_correct_balances(): void
    {
        $recipient = $this->createRecipientAccount();
        $transfer = app(TransactionService::class)->transfer(
            $this->account,
            $recipient,
            ['amount' => 10000, 'notes' => 'Transfer koreksi'],
            '123456',
            $this->teller,
        );
        app(ReversalService::class)->reverse($transfer, $this->admin2, 'Salah rekening tujuan.');

        $source = $this->actingAsTeller()
            ->get(route('teller.passbook.show', $this->account))
            ->assertOk()
            ->assertSee('Dikoreksi');
        $sourceRows = $source->viewData('transactions')->getCollection();
        $this->assertCount(2, $sourceRows);
        $this->assertSame(15000, $sourceRows[0]->account_balance_after);
        $this->assertSame(25000, $sourceRows[1]->account_balance_after);

        $destination = $this->actingAsTeller()
            ->get(route('teller.passbook.show', $recipient))
            ->assertOk();
        $destinationRows = $destination->viewData('transactions')->getCollection();
        $this->assertCount(2, $destinationRows);
        $this->assertSame(15000, $destinationRows[0]->account_balance_after);
        $this->assertSame(5000, $destinationRows[1]->account_balance_after);
    }

    public function test_print_renders_from_requested_start_line(): void
    {
        $this->seedTransactions(3);

        $response = $this->actingAsTeller()
            ->get(route('teller.passbook.print', ['account' => $this->account, 'start_line' => 5]))
            ->assertOk()
            ->assertSee('Baris cetak: 5–7');

        $printed = $response->viewData('transactions');

        $this->assertCount(3, $printed);

        $content = $response->getContent();

        $this->assertSame(1, preg_match(
            '/>\s*5\s*<\/td>\s*<td[^>]*>\d{2}\/\d{2}\/\d{4}<\/td>/',
            $content
        ), 'Transaksi pertama harus tercetak pada baris buku ke-5.');
        $this->assertStringContainsString($printed->first()->receipt_number, $content);
        $this->assertStringNotContainsString('>24<', $content);
    }

    public function test_print_limits_rows_to_fit_remaining_page_lines(): void
    {
        $this->seedTransactions(10);

        $response = $this->actingAsTeller()
            ->get(route('teller.passbook.print', ['account' => $this->account, 'start_line' => 15]))
            ->assertOk();

        $printed = $response->viewData('transactions');

        $this->assertCount(6, $printed);
        $this->assertEquals(
            Transaction::where('account_id', $this->account->id)->orderBy('id')->first()->id,
            $printed->first()->id
        );
    }

    public function test_print_clamps_start_line_into_valid_range(): void
    {
        $this->seedTransactions(2);

        $lowResponse = $this->actingAsTeller()
            ->get(route('teller.passbook.print', ['account' => $this->account, 'start_line' => 0]))
            ->assertOk();

        $this->assertSame(1, $lowResponse->viewData('startLine'));

        $highResponse = $this->actingAsTeller()
            ->get(route('teller.passbook.print', ['account' => $this->account, 'start_line' => 99]))
            ->assertOk();

        $this->assertSame(20, $highResponse->viewData('startLine'));
        $this->assertCount(1, $highResponse->viewData('transactions'));
    }

    public function test_passbook_json_returns_account_and_transactions(): void
    {
        $this->seedTransactions(2);

        $this->actingAsTeller()
            ->getJson(route('teller.passbook.show', $this->account))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data.transactions.data');
    }

    public function test_admin_cannot_open_passbook(): void
    {
        $this->actingAs($this->admin, 'web')
            ->get(route('teller.passbook.show', $this->account))
            ->assertRedirect(route('login'));
    }

    public function test_nasabah_cannot_open_passbook(): void
    {
        $this->actingAs($this->nasabah, 'nasabah')
            ->get(route('teller.passbook.show', $this->account))
            ->assertRedirect(route('login'));
    }
}
