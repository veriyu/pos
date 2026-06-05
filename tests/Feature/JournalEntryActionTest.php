<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\AccountingService;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;

class JournalEntryActionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_a_manual_journal_entry_with_items_and_optional_links()
    {
        // Arrange: create required accounts
        $debitAccount = Account::factory()->create(['code' => '9991', 'name' => 'Debit Test']);
        $creditAccount = Account::factory()->create(['code' => '9992', 'name' => 'Credit Test']);

        $data = [
            'entry_date' => now()->format('Y-m-d H:i:s'),
            'description' => 'Test manual entry',
            'items' => [
                [
                    'account_id' => $debitAccount->id,
                    'debit' => 1000,
                    'credit' => 0,
                ],
                [
                    'account_id' => $creditAccount->id,
                    'debit' => 0,
                    'credit' => 1000,
                ],
            ],
        ];

        $service = app(AccountingService::class);

        // Act
        $journal = $service->createJournalEntry($data);

        // Assert journal exists
        $this->assertDatabaseHas('journal_entries', [
            'id' => $journal->id,
            'description' => 'Test manual entry',
        ]);

        // Assert items persisted and totals balance
        $this->assertCount(2, $journal->items);
        $this->assertTrue($journal->isBalanced());
    }
}
?>
