<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Facades\Image;
use thiagoalessio\TesseractOCR\TesseractOCR;
use Throwable;

/**
 * Best-effort local OCR for the "Buch ausleihen" photo step: never blocks or
 * fails the borrow flow - any error (missing binary, blurry photo, no
 * legible text) just means the title field stays empty for the user to
 * fill in by hand, same as before this feature existed.
 */
class BookTitleOcrService
{
    private const MIN_TITLE_LENGTH = 2;

    public function recognize(UploadedFile $file): ?string
    {
        $tempPath = sys_get_temp_dir().'/book-cover-ocr-'.uniqid().'.jpg';

        try {
            // Correct EXIF rotation first - a sideways photo reads as noise to Tesseract.
            Image::make($file->getRealPath())->orientate()->save($tempPath);

            $tsv = (new TesseractOCR($tempPath))->lang('deu', 'eng')->tsv()->run();

            return self::extractLikelyTitle($tsv);
        } catch (Throwable $e) {
            Log::warning('Book cover OCR failed, leaving title blank.', ['exception' => $e]);

            return null;
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * Picks the tallest line of recognized text as the likely title - book
     * covers almost always set the title in the largest type on the page.
     */
    public static function extractLikelyTitle(string $tsv): ?string
    {
        $lines = [];

        foreach (explode("\n", trim($tsv)) as $row) {
            $columns = explode("\t", $row);

            if (count($columns) < 12 || $columns[0] !== '5') {
                continue;
            }

            [$level, , $block, $par, $lineNum, , , , , $height, , $word] = $columns;
            $height = (float) $height;
            $word = trim($word);

            if ($word === '') {
                continue;
            }

            $key = "{$block}-{$par}-{$lineNum}";
            $lines[$key]['words'][] = $word;
            $lines[$key]['heights'][] = $height;
        }

        $bestText = null;
        $bestHeight = -1;

        foreach ($lines as $line) {
            $text = implode(' ', $line['words']);

            if (mb_strlen($text) < self::MIN_TITLE_LENGTH) {
                continue;
            }

            $avgHeight = array_sum($line['heights']) / count($line['heights']);

            if ($avgHeight > $bestHeight) {
                $bestHeight = $avgHeight;
                $bestText = $text;
            }
        }

        return $bestText !== null ? mb_substr($bestText, 0, 255) : null;
    }
}
