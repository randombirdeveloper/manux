<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\I18n\Translator;

class TranslatorPluralAndLocaleTest extends TestCase
{
    public function testPluralizationWithChoice(): void
    {
        $translator = new Translator('en', 'en');

        $zero = $translator->choice('messages.threads_count', 0);
        $this->assertTrue(str_contains($zero, 'No threads'), '0 count should return No threads');

        $one = $translator->choice('messages.threads_count', 1);
        $this->assertTrue(str_contains($one, '1 thread'), '1 count should return 1 thread');

        $five = $translator->choice('messages.threads_count', 5);
        $this->assertTrue(str_contains($five, '5 threads'), '5 count should return 5 threads');
    }

    public function testGermanLanguageSupport(): void
    {
        $translator = new Translator('de', 'en');

        $welcome = $translator->trans('messages.welcome', ['app_name' => 'ForumApp']);
        $this->assertTrue($welcome === 'Willkommen bei ForumApp', "Expected German welcome message, got '$welcome'");

        $deZero = $translator->choice('messages.posts_count', 0);
        $this->assertTrue(str_contains($deZero, 'Keine Beiträge'), "Expected German zero posts message, got '$deZero'");

        $deFive = $translator->choice('messages.posts_count', 5);
        $this->assertTrue(str_contains($deFive, '5 Beiträge'), "Expected German five posts message, got '$deFive'");
    }

    public function testTurkishLanguagePluralization(): void
    {
        $translator = new Translator('tr', 'en');

        $trZero = $translator->choice('messages.notifications_count', 0);
        $this->assertTrue(str_contains($trZero, 'Okunmamış bildirim yok'), "Expected Turkish zero notifications, got '$trZero'");

        $trThree = $translator->choice('messages.notifications_count', 3);
        $this->assertTrue(str_contains($trThree, '3 okunmamış bildirim'), "Expected Turkish 3 notifications, got '$trThree'");
    }
}
