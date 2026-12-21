<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OnboardingService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Mo', 'email' => 'mo@example.test', 'password' => 'secret-pass',
            'base_currency' => 'EGP', 'locale' => 'ar',
        ]);
        app(OnboardingService::class)->bootstrap($this->user);

        app(TransactionService::class)->create($this->user, [
            'type' => 'expense',
            'account_id' => $this->user->accounts()->first()->id,
            'category_id' => $this->user->categories()->where('name_en', 'Food')->first()->id,
            'amount' => '75.25',
            'occurred_on' => now()->toDateString(),
            'note' => 'قهوة',
        ]);
    }

    public function test_csv_export_contains_the_row(): void
    {
        $response = $this->actingAs($this->user)->get('/export/csv');
        $response->assertOk();

        $body = $response->getContent();
        $this->assertStringContainsString('75.25', $body);
        $this->assertStringContainsString('قهوة', $body);
        $this->assertStringContainsString(__('export.base_amount'), $body);
    }

    public function test_xlsx_export_is_a_real_spreadsheet(): void
    {
        $response = $this->actingAs($this->user)->get('/export/xlsx');
        $response->assertOk();

        $binary = $response->getContent();
        $this->assertStringStartsWith('PK', $binary);

        $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
        file_put_contents($path, $binary);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($path);

        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('75.25', $sheet);
        $this->assertStringContainsString('قهوة', $sheet);
        $this->assertNotFalse($workbook);
    }

    public function test_the_json_backup_holds_every_section(): void
    {
        $response = $this->actingAs($this->user)->get('/export/backup');
        $response->assertOk();

        $payload = json_decode($response->getContent(), true);

        $this->assertSame('feloosy', $payload['app']);
        foreach (['user', 'accounts', 'categories', 'transactions', 'budgets', 'goals', 'debts', 'recurring_rules', 'exchange_rates'] as $key) {
            $this->assertArrayHasKey($key, $payload);
        }
        $this->assertSame(1, count($payload['transactions']));
        $this->assertSame('75.25', $payload['transactions'][0]['amount']);
    }
}
