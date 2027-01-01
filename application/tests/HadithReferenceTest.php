<?php

use PHPUnit\Framework\TestCase;

final class HadithReferenceTest extends TestCase
{
    private function renderReference(string $grade, string $name = 'ahmad', string $grader = 'Darussalam'): string
    {
        $collection = (object) ['name' => $name, 'englishgrade1' => $grader, 'hasbooks' => 'no'];
        $book = (object) ['status' => 4];
        $englishExists = $arabicExists = true;
        $englishEntry = (object) ['grade1' => $grade, 'hadithNumber' => 0];
        $arabicEntry = (object) ['permalink' => '/test', 'canonicalReference' => 'Test'];
        $showInBookReference = $showEnglishTranslationNumber = false;
        $hideReportError = $hideShare = true;

        ob_start();
        require __DIR__ . '/../modules/front/views/collection/hadith_reference.php';
        return ob_get_clean();
    }

    public function testSimpleAhmadGradesShowTheGraderOnce(): void
    {
        foreach (['Sahih', 'Hasan', 'Qawi', "Da'if"] as $label) {
            foreach (['', ']', ']  ', ' (Darussalam)', ' (Darussalam)]', ' (Darussalam)]  '] as $suffix) {
                $html = $this->renderReference($label . $suffix);
                self::assertStringContainsString("<b>$label</b> (Darussalam)", $html);
                self::assertSame(1, substr_count($html, 'Darussalam'));
            }
        }
    }

    public function testOtherGradesAndAttributionsArePreserved(): void
    {
        foreach (['[Hasan]', 'Hasan]]', '[Hasan (Darussalam)]', 'Hasan (Darussalam) [note]', 'Hasan li ghairihi (Darussalam)'] as $grade) {
            self::assertStringContainsString("<b>$grade</b>", $this->renderReference($grade));
        }
        $grade = 'Hasan (Darussalam)]';
        self::assertStringContainsString("<b>$grade</b>", $this->renderReference($grade, 'nasai'));
        self::assertStringContainsString("<b>$grade</b> (Other)", $this->renderReference($grade, 'ahmad', 'Other'));
        self::assertStringContainsString("<b>$grade</b>", $this->renderReference($grade, 'ahmad', ''));
    }

    public function testStructuredGradesKeepTheirOwnAttributionAndDetails(): void
    {
        $html = $this->renderReference(json_encode([
            ['grade' => 'Hasan (Darussalam)', 'graded_by' => '', 'grade_detail' => 'Details'],
            ['grade' => 'Sahih', 'graded_by' => 'Other'],
        ], JSON_THROW_ON_ERROR));

        self::assertStringContainsString('<b>Hasan (Darussalam)</b>', $html);
        self::assertStringContainsString('Details', $html);
        self::assertStringContainsString('<b>Sahih</b> (Other)', $html);
    }
}
