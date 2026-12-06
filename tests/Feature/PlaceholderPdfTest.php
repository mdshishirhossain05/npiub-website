<?php

use App\Support\PlaceholderPdf;

// A PDF whose cross-reference table points at the wrong bytes still looks like
// a file, still downloads, and still fails to open — which is worse at a
// presentation than having no file at all. The offsets are what these check.

it('writes a file a reader will accept', function () {
    $pdf = PlaceholderPdf::make('Admission Form (Sample)', ['A placeholder document.']);

    expect($pdf)->toStartWith('%PDF-1.4')
        ->and(rtrim($pdf))->toEndWith('%%EOF');
});

it('points every cross-reference entry at the object it claims', function () {
    $pdf = PlaceholderPdf::make('Semester Registration Form', ['One', 'Two']);

    $start = (int) trim(substr($pdf, strrpos($pdf, 'startxref') + strlen('startxref')));

    expect(substr($pdf, $start, 4))->toBe('xref');

    $rows = explode("\n", substr($pdf, $start));
    $declared = (int) explode(' ', $rows[1])[1];

    // "xref", then the count line, then the free entry — so object 1 is the
    // fourth row, and objects are numbered from 1.
    for ($object = 1; $object < $declared; $object++) {
        $offset = (int) substr($rows[$object + 2], 0, 10);

        expect(substr($pdf, $offset, strlen($object.' 0 obj')))->toBe($object.' 0 obj');
    }
});

it('declares the length the content stream actually has', function () {
    $pdf = PlaceholderPdf::make('Scholarship Application', ['A line of text.']);

    preg_match('/\/Length (\d+) >>\nstream\n/', $pdf, $matches, PREG_OFFSET_CAPTURE);

    $declared = (int) $matches[1][0];
    $streamStart = $matches[0][1] + strlen($matches[0][0]);

    expect(strpos($pdf, 'endstream', $streamStart) - $streamStart)->toBe($declared);
});

it('escapes the brackets that would otherwise end a PDF string', function () {
    $pdf = PlaceholderPdf::make('Fee Waiver (Sample) \\ Form', []);

    expect($pdf)->toContain('\\(Sample\\)')
        ->and($pdf)->toContain('\\\\');
});
