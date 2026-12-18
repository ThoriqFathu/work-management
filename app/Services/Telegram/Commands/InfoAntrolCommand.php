<?php

namespace App\Services\Telegram\Commands;

use App\Models\TelegramUser;
use App\Services\Antrol\AntrolCommandParser;
use App\Services\Antrol\AntrolInfoService;
use InvalidArgumentException;

class InfoAntrolCommand implements TelegramCommand
{
    public function __construct(private AntrolCommandParser $parser, private AntrolInfoService $service) {}

    public function name(): string { return '/info-antrol'; }

    public function description(): string { return 'Monitoring SEP dan capaian Antrol RSUD dan RSIA.'; }

    public function usage(): string { return '/info-antrol [rsudk|rsia|all] [YYYY-MM-DD]'; }

    public function handle(string $text, TelegramUser $telegramUser): ?string
    {
        try {
            $input = $this->parser->parse($text);
        } catch (InvalidArgumentException $e) {
            return '❌ '.$e->getMessage()."\nContoh: ".$this->usage();
        }
        $targets = $input['targets'];
        $results = $this->service->execute($targets, $input['tanggal']);
        $lines = ['📋 INFO ANTROL', '', 'Tanggal: '.$input['tanggal']];
        foreach ($targets as $target) {
            $lines[] = '';
            $lines[] = $target === 'rsud' ? '🏥 RSUD KETAPANG' : '🏥 RSIA HIKMAH SAWI';
            foreach (['sep' => 'SEP tidak ada di antrean', 'capaian' => 'Capaian Antrol'] as $kind => $label) {
                $result = $results["{$target}_{$kind}"];
                $lines[] = $label.': '.($result['ok'] ? '✅ ' : '❌ ').$result['message'];
            }
        }
        $success = count(array_filter($results, fn ($result) => $result['ok']));
        $lines[] = '';
        $lines[] = 'Trigger berhasil: '.$success.'/'.count($results);
        $lines[] = 'Trigger tidak terkonfirmasi: '.(count($results)-$success);
        $lines[] = 'Laporan diproses oleh SIMRS masing-masing; status ini bukan konfirmasi Telegram terkirim.';
        return implode("\n", $lines);
    }
}
