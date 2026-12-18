<?php

namespace App\Services\Telegram\Commands;

use App\Models\TelegramUser;
use App\Services\Antrol\AntrolCommandParser;
use App\Services\Antrol\AntrolRunDailyService;
use InvalidArgumentException;

class RunAntrolCommand implements TelegramCommand
{
    public function __construct(private AntrolCommandParser $parser, private AntrolRunDailyService $service) {}

    public function name(): string { return '/run-antrol'; }
    public function description(): string { return 'Trigger Daily Antrol mode live RSUD dan RSIA.'; }
    public function usage(): string { return '/run-antrol [rsudk|rsia|all] [YYYY-MM-DD]'; }

    public function handle(string $text, TelegramUser $telegramUser): ?string
    {
        try {
            $input = $this->parser->parse($text, command: $this->name());
        } catch (InvalidArgumentException $e) {
            return '❌ '.$e->getMessage()."\nContoh: ".$this->usage();
        }
        $results = $this->service->execute($input['targets'], $input['tanggal']);
        $lines = ['🚀 DAILY ANTROL', '', 'Tanggal: '.$input['tanggal'], 'Mode: Live'];
        foreach ($input['targets'] as $target) {
            $result = $results[$target.'_run'];
            $lines[] = '';
            $lines[] = $target === 'rsud' ? '🏥 RSUD KETAPANG' : '🏥 RSIA HIKMAH SAWI';
            $lines[] = 'Status: '.($result['ok'] ? '✅ ' : '❌ ').$result['message'];
            if ($result['ok']) {
                $lines[] = 'Execution ID: '.$result['execution_id'];
            }
        }
        $success = count(array_filter($results, fn ($result) => $result['ok']));
        $lines[] = '';
        $lines[] = 'Trigger berhasil: '.$success.'/'.count($results);
        $lines[] = 'Trigger tidak terkonfirmasi: '.(count($results)-$success);
        $lines[] = 'Status queued bukan konfirmasi pengiriman Task ID berhasil.';
        return implode("\n", $lines);
    }
}
