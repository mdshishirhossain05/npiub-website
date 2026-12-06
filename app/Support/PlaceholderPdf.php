<?php

namespace App\Support;

/**
 * Builds a small, valid PDF from nothing but a title and a line of text.
 *
 * The downloads page is a list of files, and a row without one is not a
 * demonstration of it: the link falls back to "#", and the format and size
 * shown beside the title are both blank. A row that opens a real document —
 * one that says it is a placeholder — shows the page as it will actually be.
 *
 * Written by hand rather than pulled in as a dependency. This produces one
 * page of text and nothing else, which is the whole requirement, and a PDF
 * library on shared hosting is a great deal of machinery for four short lines
 * of Helvetica.
 */
class PlaceholderPdf
{
    /**
     * @param  array<int, string>  $lines  Body text, one line each.
     */
    public static function make(string $title, array $lines = []): string
    {
        $text = "BT\n/F1 20 Tf\n60 780 Td\n(".self::escape($title).") Tj\nET\n";

        $y = 740;

        foreach ($lines as $line) {
            $text .= "BT\n/F1 12 Tf\n60 ".$y." Td\n(".self::escape($line).") Tj\nET\n";
            $y -= 22;
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
                .'/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($text)." >>\nstream\n".$text.'endstream',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            // The cross-reference table is a list of byte offsets, so each one
            // has to be taken as the file is built, not guessed afterwards.
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $startxref = strlen($pdf);
        $count = count($objects) + 1;

        $pdf .= "xref\n0 ".$count."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size ".$count." /Root 1 0 R >>\nstartxref\n".$startxref."\n%%EOF\n";

        return $pdf;
    }

    /** Backslash, and the parentheses that would otherwise end the string. */
    private static function escape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }
}
