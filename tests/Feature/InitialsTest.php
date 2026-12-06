<?php

use App\Support\Initials;
use Illuminate\Support\Str;

/**
 * The letters in a portrait placeholder, which the site got wrong in three
 * separate ways at once — and got wrong differently on different pages,
 * because the rule was written out fifteen times in ten files.
 */
it('draws the same letters for a person wherever they appear', function (string $name, string $expected) {
    expect(Initials::of($name))->toBe($expected);
})->with([
    // The fault the university could see: the office page drew "PD" for the
    // honorifics while the administration page drew "SV" for the name.
    ['Prof. Dr. Sample Vice-Chancellor', 'SV'],

    // A trustee drawn as "FF", because no per-word list can catch an honour
    // that is written as two words.
    ['Freedom Fighter Engr. Md. Idris Ali', 'IA'],

    // Drawn as a single letter, "K", among two-letter neighbours: one copy of
    // the rule dropped bare "s" and "m" and left one word standing.
    ['S M Kamruzzaman', 'KA'],

    // The same shape, but with two real words left, so the initials go.
    ['A S M Shakib Rahman', 'SR'],

    ['Engr. Md. Shamsur Rahman', 'SR'],
    ['Prof. Dr. K.M. Formuzul Haque', 'FH'],
    ['Mahadev Kundu', 'MK'],
    ['Engr. Md. Mahbubul Alam', 'MA'],
    ['Md. Zakir Hossain', 'ZH'],
    ['Afrin Haque Moni', 'AH'],

    // A degree or a post in brackets is not part of a name.
    ['Dr. Nazma Begum (Acting)', 'NB'],

    // "Md." is a prefix; "Mohammad" written out is a given name. Two trustees
    // sit side by side spelled "Mohammad" and "Mohammod", so treating one of
    // them as an honorific gives the pair different rules.
    ['Engr. Mohammad Arafat Idris', 'MA'],
    ['Engr. Mohammod Faruque Hossain', 'MF'],
]);

it('never returns a single letter', function () {
    foreach (['S M Kamruzzaman', 'Dr. Rahman', 'Kundu', 'A. B. Siddique'] as $name) {
        expect(Str::length(Initials::of($name)))->toBe(2, $name.' gave a one-letter avatar');
    }
});

it('gives nothing rather than punctuation for an empty name', function () {
    expect(Initials::of(null))->toBe('')
        ->and(Initials::of('   '))->toBe('');
});

it('is the only copy of the rule', function () {
    // The reason the same person was drawn two ways is that this rule was
    // written out fifteen times and the copies drifted apart. A view that
    // hand-rolls it again is the same fault coming back.
    $offenders = [];

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));

    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $contents = file_get_contents($file->getPathname());

        if (str_contains($contents, 'substr($w, 0, 1)')) {
            $offenders[] = str_replace(resource_path('views').'/', '', $file->getPathname());
        }
    }

    expect($offenders)->toBe([], 'these views build initials by hand: use App\Support\Initials::of()');
});
