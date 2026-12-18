<?php

namespace App\Services\Antrol;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class AntrolCommandParser
{
    public function parse(string $text, ?string $today = null, string $command = '/info-antrol'): array
    {
        $today ??= now('Asia/Jakarta')->toDateString();
        $parts = preg_split('/\s+/', trim($text));
        if (strtolower(array_shift($parts) ?? '') !== $command) {
            throw new InvalidArgumentException('Command tidak valid.');
        }
        $target = null;
        $date = null;
        foreach ($parts as $part) {
            $alias = strtolower($part);
            if (in_array($alias, ['rsud', 'rsudk', 'rsia', 'all'], true) && $target === null) {
                $target = $alias === 'rsudk' ? 'rsud' : $alias;
                continue;
            }
            if (!preg_match("/^\\d{4}-\\d{2}-\\d{2}$/D", $part)) {
                throw new InvalidArgumentException("Format parameter tidak valid.");
            }
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $part, new DateTimeZone('Asia/Jakarta'));
            if ($date !== null || !$parsed || $parsed->format('Y-m-d') !== $part || $part > $today) {
                throw new InvalidArgumentException('Parameter tidak valid. Gunakan tanggal YYYY-MM-DD, bukan tanggal masa depan, dan target rsudk/rsia/all.');
            }
            $date = $part;
        }
        return ['tanggal' => $date ?? $today, 'targets' => $target === null || $target === 'all' ? ['rsud', 'rsia'] : [$target]];
    }
}
