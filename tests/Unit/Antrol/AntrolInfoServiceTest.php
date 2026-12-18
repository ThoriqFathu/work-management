<?php
namespace Tests\Unit\Antrol;

use App\Models\TelegramUser;
use App\Services\Antrol\AntrolInfoService;
use App\Services\Telegram\Commands\TelegramCommandRouter;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AntrolInfoServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.antrol'=>[
            'rsud'=>'https://rsud.example.test','rsia'=>'https://rsia.example.test',
            'rsud_token'=>'token-a','rsia_token'=>'token-b',
        ]]);
        Http::preventStrayRequests();
    }
    public function test_parallel_requests_and_partial_success(): void
    {
        Http::fake([
            'https://rsud.example.test/*/capaian'=>Http::response([],401),
            'https://rsia.example.test/*/capaian'=>Http::response(['telegram_status'=>'queued'],200),
            '*/sep-tidak-ada-di-antrian'=>Http::response(null,204),
        ]);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-19 12:00:00', 'Asia/Jakarta'));
        $user = new TelegramUser(['telegram_user_id'=>123]);
        $message = app(TelegramCommandRouter::class)->handle('/info-antrol 2026-12-16', $user);
        $this->assertStringContainsString('Trigger berhasil: 3/4', $message);
        $this->assertStringContainsString('HTTP 401', $message);
        Http::assertSentCount(4);
        Http::assertSent(fn ($r) => str_contains($r->url(),'rsud.example.test') && $r->hasHeader('Authorization','Bearer token-a') && $r['tanggal']==='2026-12-16');
        Http::assertSent(fn ($r) => str_contains($r->url(),'rsia.example.test') && $r->hasHeader('Authorization','Bearer token-b') && $r['tanggal']==='2026-12-16');
    }
    public function test_single_target(): void
    {
        Http::fake([
            '*/sep-tidak-ada-di-antrian'=>Http::response(null,204),
            '*/capaian'=>Http::response(['telegram_status'=>'queued'],200),
        ]);
        $result = app(AntrolInfoService::class)->execute(['rsia'], '2026-12-16');
        $this->assertSame(['rsia_sep', 'rsia_capaian'], array_keys($result));
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'rsud.example.test'));
    }
    public function test_connection_failure_does_not_hide_other_response(): void
    {
        Http::fake([
            '*/sep-tidak-ada-di-antrian'=>Http::failedConnection(),
            '*/capaian'=>Http::response(['telegram_status'=>'queued'],200),
        ]);
        $result = app(AntrolInfoService::class)->execute(['rsia'], '2026-12-16');
        $this->assertFalse($result['rsia_sep']['ok']);
        $this->assertTrue($result['rsia_capaian']['ok']);
    }
}
