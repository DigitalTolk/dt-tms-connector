<?php

declare(strict_types=1);

namespace DigitalTolk\TmsConnector\Tests\Unit\Domain;

use DigitalTolk\TmsConnector\Domain\LanguageState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LanguageStateTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            'queued follows the adapter' => ['queued', 'waiting', 'waiting'],
            'waiting goes to review' => ['waiting', 'in_review', 'in_review'],
            'review goes to translation' => ['in_review', 'in_translation', 'in_translation'],
            'translation becomes ready' => ['in_translation', 'ready', 'ready'],
            'ready stays ready' => ['ready', 'ready', 'ready'],
            'a cancel ends the language' => ['in_translation', 'cancelled', 'cancelled'],
            'a failure ends the language' => ['in_review', 'failed', 'failed'],
            'collected elsewhere ends the language' => ['ready', 'collected', 'collected'],
            'downloaded keeps its own state' => ['downloaded', 'ready', 'downloaded'],
            'import requested keeps its own state' => ['import_requested', 'ready', 'import_requested'],
            'imported keeps its own state' => ['imported', 'ready', 'imported'],
            'imported becomes collected' => ['imported', 'collected', 'collected'],
            'collected is final' => ['collected', 'ready', 'collected'],
            'cancelled is final' => ['cancelled', 'in_translation', 'cancelled'],
            'an unknown remote state changes nothing' => ['in_translation', 'something_new', 'in_translation'],
        ];
    }

    #[DataProvider('transitions')]
    public function testAfterRemote(string $local, string $remote, string $expected): void
    {
        self::assertSame($expected, LanguageState::afterRemote($local, $remote));
    }

    public function testOnlyOpenLanguagesArePolled(): void
    {
        self::assertTrue(LanguageState::isPolled('in_translation'));
        self::assertTrue(LanguageState::isPolled('imported'));
        self::assertFalse(LanguageState::isPolled('downloaded'));
        self::assertFalse(LanguageState::isPolled('collected'));
        self::assertFalse(LanguageState::isPolled('cancelled'));
    }

    public static function newDeliveries(): array
    {
        return [
            'a collected language is ready again' => ['collected', 'ready', 'ready'],
            'a downloaded language takes the new files' => ['downloaded', 'ready', 'ready'],
            'an import request takes the new files' => ['import_requested', 'ready', 'ready'],
            'an imported language takes the new files' => ['imported', 'ready', 'ready'],
            'a waiting language follows the adapter' => ['in_translation', 'ready', 'ready'],
            'a cancelled language stays cancelled' => ['cancelled', 'ready', 'cancelled'],
            'a new delivery that is not ready yet changes nothing' => ['collected', 'in_translation', 'collected'],
        ];
    }

    #[DataProvider('newDeliveries')]
    public function testAfterRemoteWithANewDelivery(string $local, string $remote, string $expected): void
    {
        self::assertSame($expected, LanguageState::afterRemote($local, $remote, true));
    }

    public static function deliveryIds(): array
    {
        return [
            'another delivery id' => ['downloaded', 'evt-1', 'evt-2', true],
            'the same delivery id' => ['downloaded', 'evt-1', 'evt-1', false],
            'an adapter without delivery ids' => ['collected', 'evt-1', '', false],
            'a first delivery' => ['in_translation', '', 'evt-1', false],
            'a downloaded row from before the upgrade' => ['downloaded', '', 'evt-1', false],
            'an import request from before the upgrade' => ['import_requested', '', 'evt-1', false],
            'an unreported import from before the upgrade' => ['imported', '', 'evt-1', false],
            'a collected row from before the upgrade' => ['collected', '', 'evt-1', true],
        ];
    }

    #[DataProvider('deliveryIds')]
    public function testIsNewDelivery(string $local, string $localId, string $remoteId, bool $expected): void
    {
        self::assertSame($expected, LanguageState::isNewDelivery($local, $localId, $remoteId));
    }

    public function testACallbackAlsoPollsLanguagesThatTheSiteHolds(): void
    {
        foreach (['in_translation', 'downloaded', 'import_requested', 'imported', 'collected'] as $state) {
            self::assertTrue(LanguageState::isPolled($state, true), $state);
        }
        self::assertFalse(LanguageState::isPolled('cancelled', true));
        self::assertFalse(LanguageState::isPolled('failed', true));
    }
}
