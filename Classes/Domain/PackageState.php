<?php

declare(strict_types=1);

namespace DigitalTolk\TmsConnector\Domain;

final class PackageState
{
    public const QUEUED = 'queued';
    public const SENDING = 'sending';
    public const SENT = 'sent';
    public const DONE = 'done';
    public const CANCELLED = 'cancelled';
    public const FAILED = 'failed';

    public const READY_CALLBACK = 'translation.ready';

    public static function afterLanguages(string $current, array $languageStates): string
    {
        if ($current !== self::SENT || $languageStates === []) {
            return $current;
        }
        foreach ($languageStates as $state) {
            if (LanguageState::isOpen((string)$state)) {
                return self::SENT;
            }
        }
        foreach ($languageStates as $state) {
            if ($state !== LanguageState::CANCELLED) {
                return self::DONE;
            }
        }

        return self::CANCELLED;
    }

    public static function afterCallback(string $current, string $event): string
    {
        return $current === self::DONE && $event === self::READY_CALLBACK ? self::SENT : $current;
    }
}
