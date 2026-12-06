<?php

namespace App\Support;

/**
 * What the university's three governing bodies are, in words.
 *
 * The three pages shipped with a sentence promising that the members "will be
 * listed here". On the Board of Trustees that sentence prints directly above
 * seventeen listed members, so the page contradicts itself on the first line.
 * On Syndicate and Academic Council — both of them in the About menu, both one
 * click from the front page — the sentence is the entire page.
 *
 * These paragraphs say what each body is and what it does. They describe the
 * office, not the people in it, so nothing here can go out of date when a
 * member changes, and nothing here is a claim about any named person.
 *
 * They are a starting point the university edits in the admin panel, and they
 * are only ever written over the original promise — never over anything
 * somebody has since written themselves.
 */
final class GovernanceCopy
{
    /**
     * The exact sentence each page shipped with, and what replaces it.
     *
     * The match is exact and the whole body: a page that has been edited at
     * all no longer matches, and is left alone.
     *
     * @var array<string, array{was: string, now: string}>
     */
    public const PAGES = [
        'board-of-trustees' => [
            'was' => '<p>The members of the Board of Trustees will be listed here.</p>',
            'now' => '<p>The Board of Trustees is the highest authority of NPI University of Bangladesh. '
                .'It is responsible for the governance of the university and for its long-term direction — '
                .'approving policy, budgets and major appointments, and holding the administration to account '
                .'for the way the university is run.</p>'
                .'<p>The Board appoints the Vice-Chancellor and the senior officers of the university, and works '
                .'alongside the Syndicate and the Academic Council so that governance, administration and academic '
                .'standards stay of a piece. Its members are listed below.</p>',
        ],
        'syndicate' => [
            'was' => '<p>Syndicate members and information will be listed here.</p>',
            'now' => '<p>The Syndicate is the principal executive body of NPI University of Bangladesh. '
                .'It carries the decisions of the Board of Trustees into effect and oversees the running of the '
                .'university from day to day.</p>'
                .'<p>Its business covers the university’s finances and budget, the appointment and terms of service '
                .'of teachers and officers, the discipline of the university, and the rules under which faculties, '
                .'departments and offices work. It meets on a settled schedule, keeps minutes, and reports to the '
                .'Board of Trustees.</p>',
        ],
        'academic-council' => [
            'was' => '<p>Academic Council members and information will be listed here.</p>',
            'now' => '<p>The Academic Council is the principal academic authority of NPI University of Bangladesh. '
                .'It is answerable for the standard of teaching, examination and research across every faculty and '
                .'department.</p>'
                .'<p>Its business includes approving curricula and syllabi, settling the rules for examinations and '
                .'for the award of degrees, considering proposals for new programmes, and advising the Syndicate on '
                .'any academic matter. The standing committees of the university are constituted under it.</p>',
        ],
    ];
}
