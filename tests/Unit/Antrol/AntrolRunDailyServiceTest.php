<?php
namespace Tests\Unit\Antrol;

use App\Models\TelegramUser;
use App\Services\Telegram\Commands\TelegramCommandRouter;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AntrolRunDailyServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.antrol' => ['rsud'=>'https://rsud.example.test','rsia'=>'https://rsia.example.test','rsud_token'=>'a','rsia_token'=>'b']]);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-19 12:00:00', 'Asia/Jakarta'));
        Http::preventStrayRequests();
    }
    private function command(string $text): ?string
    {
        return app(TelegramCommandRouter::class)->handle($text, new TelegramUser());
    }
    public function test_live_payload_and_partial_success(): void
    {
        Http::fake([
            'https://rsud.example.test/*'=>Http::response(['tanggal'=>'2026-12-19','status'=>'queued','execution_id'=>718],202),
            'https://rsia.example.test/*'=>Http::response([],503),
        ]);
        $message = $this->command('/run-antrol');
        $this->assertStringContainsString('Execution ID: 718', $message);
        $this->assertStringContainsString('HTTP 503', $message);
        $this->assertStringContainsString('Trigger berhasil: 1/2', $message);
        Http::assertSentCount(2);
        foreach (['rsud'=>'a','rsia'=>'b'] as $rs=>$token) {
            Http::assertSent(fn ($r) => $r->url()==="https://{$rs}.example.test/api/antrol/automation/run-daily" && $r->method()==='POST' && $r->hasHeader('Authorization','Bearer '.$token) && $r['tanggal']==='2026-12-19' && $r['dry_run']===false && $r['prepare_only']===false);
        }
    }
    public function test_single_target_custom_date(): void
    {
        Http::fake(['https://rsia.example.test/*'=>Http::response(['tanggal'=>'2026-12-18','status'=>'queued','execution_id'=>335],202)]);
        $this->assertStringContainsString('Trigger berhasil: 1/1', $this->command('/run-antrol 2026-12-18 rsia'));
        Http::assertSentCount(1);
    }
    public function test_invalid_date_and_help_do_not_send_requests(): void
    {
        Http::fake();
        $this->assertStringContainsString('❌', $this->command('/run-antrol 2026-12-20'));
        $this->assertStringContainsString('❌', $this->command('/run-antrol 2026-02-30'));
        $this->assertStringContainsString('/run-antrol', $this->command('/help'));
        $this->assertNull($this->command('/run-antrolx'));
        Http::assertNothingSent();
    }
    public function test_connection_failure_and_unconfirmed_response(): void
    {
        Http::fake(['https://rsud.example.test/*'=>Http::failedConnection(),'https://rsia.example.test/*'=>Http::response(['status'=>'queued'],202)]);
        $this->assertStringContainsString('Trigger berhasil: 0/2', $this->command('/run-antrol'));
    }
}
