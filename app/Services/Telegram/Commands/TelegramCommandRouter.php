<?php

namespace App\Services\Telegram\Commands;

use App\Models\TelegramUser;

class TelegramCommandRouter
{
    public function __construct(
        protected TelegramCommandRegistry $registry,
    ) {
    }

    public function handle(
        string $text,
        TelegramUser $telegramUser,
    ): ?string {

        $text = trim($text);

        foreach ($this->registry->all() as $command) {

            if ($this->matches(
                $command->name(),
                $text
            )) {

                return $command->handle(
                    $text,
                    $telegramUser,
                );
            }
        }

        return null;
    }

    protected function matches(
        string $command,
        string $text,
    ): bool {

        $command = strtolower($command);
        $text = strtolower($text);

        if (str_ends_with($command, ':')) {
            return str_starts_with(
                $text,
                $command
            );
        }

        if (in_array($command, ['/info-antrol', '/run-antrol'], true)) {
            return preg_match('~^'.preg_quote($command, '~').'(?:\s|$)~D', $text) === 1;
        }

        return $text === $command;
    }
}