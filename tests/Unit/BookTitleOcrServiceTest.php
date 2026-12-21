<?php

namespace Tests\Unit;

use App\Services\BookTitleOcrService;
use PHPUnit\Framework\TestCase;

class BookTitleOcrServiceTest extends TestCase
{
    private function tsv(string ...$rows): string
    {
        $header = "level\tpage_num\tblock_num\tpar_num\tline_num\tword_num\tleft\ttop\twidth\theight\tconf\ttext";

        return implode("\n", [$header, ...$rows]);
    }

    public function test_picks_the_line_with_the_tallest_text_as_the_title()
    {
        $tsv = $this->tsv(
            // aggregate rows (level 1-4) carry no text and conf -1 - must be ignored
            "2\t1\t1\t0\t0\t0\t20\t23\t200\t40\t-1\t",
            // title line: two words, each ~40px tall
            "5\t1\t1\t1\t1\t1\t20\t23\t80\t40\t92.0\tDER",
            "5\t1\t1\t1\t1\t2\t104\t23\t120\t40\t88.0\tSTEPPENWOLF",
            // author line: smaller text, ~12px tall
            "5\t1\t1\t2\t1\t1\t20\t100\t60\t12\t85.0\tvon",
            "5\t1\t1\t2\t1\t2\t84\t100\t150\t12\t80.0\tHermann",
            "5\t1\t1\t2\t1\t3\t238\t100\t80\t12\t80.0\tHesse",
        );

        $this->assertSame('DER STEPPENWOLF', BookTitleOcrService::extractLikelyTitle($tsv));
    }

    public function test_returns_null_when_no_words_were_recognized()
    {
        $tsv = $this->tsv(
            "2\t1\t1\t0\t0\t0\t20\t23\t200\t40\t-1\t",
        );

        $this->assertNull(BookTitleOcrService::extractLikelyTitle($tsv));
    }

    public function test_ignores_single_character_noise_lines()
    {
        $tsv = $this->tsv(
            "5\t1\t1\t1\t1\t1\t20\t23\t10\t90\t40.0\t.",
        );

        $this->assertNull(BookTitleOcrService::extractLikelyTitle($tsv));
    }

    public function test_returns_null_for_blank_input()
    {
        $this->assertNull(BookTitleOcrService::extractLikelyTitle(''));
    }
}
