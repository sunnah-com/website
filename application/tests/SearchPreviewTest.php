<?php

use app\modules\front\models\ArabicHadith;
use PHPUnit\Framework\TestCase;

final class SearchPreviewTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';
        Yii::setAlias('@app', dirname(__DIR__));
        // Load the view's helpers without rendering a results page.
        $errorMsg = '';
        require __DIR__ . '/../modules/front/views/search/index.php';
    }

    private function arabic(string $text): ArabicHadith
    {
        return new class(['hadithText' => $text]) extends ArabicHadith {
            public $hadithText;
            public $collection;
        };
    }

    public function testNarratorRemainsLinkedAcrossThePreviewBoundary(): void
    {
        $tag = '[narrator id="3137" role="chain" tooltip="اسم طويل"]اسم تجريبي[/narrator]';
        foreach (['[narrator', 'id="3137"', 'tooltip="اسم', ']اسم'] as $fragment) {
            $offset = strpos($tag, $fragment) + strlen($fragment);
            $prefix = str_repeat('x', 2499 - $offset) . ' ';
            $hadith = $this->arabic($prefix . $tag . ' المزيد');
            [$preview, $truncated] = truncateHadithText($hadith);
            self::assertTrue($truncated);
            $rendered = $this->arabic($preview);
            $rendered->process_text();
            self::assertStringContainsString('href="/narrator/3137"', $rendered->hadithText);
            self::assertStringEndsWith('>اسم تجريبي</a> ...', $rendered->hadithText);
            self::assertStringNotContainsString('[narrator', $rendered->hadithText);
        }
    }

    public function testFinalNarratorDoesNotLeaveAnEmptyReadMore(): void
    {
        $text = '[postmatn]' . str_repeat('x', 2485) . ' [narrator id="1"]اسم[/narrator][/postmatn]' . "\u{200F}.";
        self::assertSame([$text, false], truncateHadithText($this->arabic($text)));
    }

    public function testOtherInlineReferencesStayWholeAndUnclosedTagsAreOmitted(): void
    {
        $prefix = str_repeat('x', 2495);
        $reference = '[quran sura="1" aya_start="1"]نص[/quran]';
        $text = $prefix . ' ' . $reference . ' المزيد';
        self::assertSame([$prefix . ' ' . $reference . ' ...', true], truncateHadithText($this->arabic($text)));
        $broken = $prefix . ' [narrator id="1" tooltip="اسم';
        self::assertSame([$prefix . ' ...', true], truncateHadithText($this->arabic($broken)));
    }

    public function testPlainTextKeepsTheOriginalWordBoundary(): void
    {
        $prefix = str_repeat('س', 1251);
        self::assertSame([$prefix . ' ...', true], truncateHadithText($this->arabic($prefix . ' نص')));
        self::assertSame([$prefix, false], truncateHadithText($this->arabic($prefix)));
        $note = '[editor note] ' . $prefix;
        self::assertSame([$note . ' ...', true], truncateHadithText($this->arabic($note . ' نص')));
        $english = str_repeat('x', 2500);
        self::assertSame([$english . ' ...', true], truncateHadithText(['hadithText' => $english . ' next']));
        self::assertSame(['', false], truncateHadithText(null));
    }
}
