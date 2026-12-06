<?php

namespace App\Filament\Resources\People\Schemas;

use App\Filament\Support\DepartmentField;
use App\Filament\Support\MoveToList;
use App\Models\Person;
use App\Rules\WebAddressIsFree;
use App\Support\ImageGuidance;
use App\Support\MediaDisk;
use App\Support\UploadLimit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PersonForm
{
    /**
     * Build the form for a single, fixed person type (Faculty, Officer,
     * Office/Leadership or Board of Trustees). Only the fields relevant to that
     * type are shown, so each admin screen stays focused and uncluttered.
     */
    public static function for(Schema $schema, string $type): Schema
    {
        $isFaculty = $type === Person::TYPE_FACULTY;
        $isTrustee = $type === Person::TYPE_TRUSTEE;
        // An adviser has a post, a portrait, degrees and a biography like any
        // officer, so they keep all of those fields…
        $hasOffice = in_array($type, [Person::TYPE_OFFICER, Person::TYPE_LEADERSHIP, Person::TYPE_ADVISER], true);
        $isAdviser = $type === Person::TYPE_ADVISER;
        // …but not an office. The university settled it: an adviser advises the
        // university, and offices have nothing to do with them. Nothing on the
        // site reads this field for an adviser any more — they are off the
        // administration page and off the office pages — so offering it would
        // be offering a choice that does nothing.
        $attachesToOffice = $hasOffice && ! $isAdviser;
        $hasMessage = in_array($type, [Person::TYPE_LEADERSHIP, Person::TYPE_TRUSTEE], true);

        // The Syndicate and the Academic Council had the thin form — a name, a
        // post, a photograph and a paragraph — because when the council was
        // added it was filed with the trustees, and a board member's standing
        // really is their career rather than a publication list.
        //
        // These two are not that. They are the people who decide what the
        // university teaches and how it is run, and nearly all of them are
        // professors: the degrees and the published work are the reason they
        // are in the room. Offering no field for them meant a council page of
        // names with nothing behind each one.
        $isCouncil = in_array($type, Person::COUNCIL_TYPES, true);

        // Everything a scholar's profile needs. Not the office fields: a seat
        // on a body is not a post in an office, and the ones who do hold a
        // post have a record under it already.
        $isAcademic = $isFaculty || $hasOffice || $isCouncil;

        // Is this somebody the site already has?
        //
        // It used to be the fourth question, under the name, the web address
        // and the post — which is the wrong way round for the two statutory
        // bodies, where most of the members are people this site already
        // holds: the Vice-Chancellor, the Treasurer, the Registrar, the
        // deans, the heads of department. The common case was the buried one,
        // and the form that opened in front of an admin was "describe a human
        // being from scratch" when what they meant was "the VC, again".
        //
        // Asked first, and answered in one of three ways that each say in
        // writing what happens next. Nothing here is a new mechanism: it is
        // same_person_id, which has borrowed photographs and joined profile
        // pages since the Advisory Body was built. Only the order and the
        // wording are new.
        $profile = [
            Hidden::make('type')->default($type),

            Select::make('same_person_id')
                ->label('Is this person already on the site?')
                ->options(fn (?Person $record) => Person::query()
                    ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                    // Pointing at a record that already points somewhere would
                    // make a chain, and a chain can be made into a circle.
                    ->whereNull('same_person_id')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (Person $p) => [$p->id => $p->name.' — '.($p->designation ?: $p->position)])
                    ->all())
                ->searchable()
                ->native(false)
                ->live()
                ->placeholder('No — add them as a new person')
                ->searchPrompt('Type a name to search everybody already on the site')
                // The case the owner asked for in as many words: a search that
                // finds nobody has to say so, and say what to do instead.
                // Filament's own default here is a bare "No options", which
                // reads like a fault in the page rather than an answer.
                ->noSearchResultsMessage('Nobody on the site matches that name. Leave this blank and fill in the form below — they will be added as a new person.')
                // Setting a field does not fire that field's own hooks, which
                // is exactly how the last attempt at this shipped broken: the
                // name was filled in and the web address, which is built from
                // the name, was left empty and required. Both are written
                // here, together.
                ->afterStateUpdated(function (string $operation, $state, callable $set) use ($type): void {
                    if ($operation !== 'create' || blank($state)) {
                        return;
                    }

                    $other = Person::query()->find($state);

                    if (! $other) {
                        return;
                    }

                    $set('name', $other->name);
                    // Their own address, not a copy of the other record's: two
                    // rows cannot share one, and the list this record belongs
                    // to is what tells the two apart.
                    $set('slug', Str::slug($other->name.' '.str_replace('_', ' ', $type)));
                })
                ->columnSpanFull()
                ->helperText('Somebody who sits on this body and also holds a post at the university — the Vice-Chancellor, a dean, the Registrar — already has a record. Find them here and this becomes the same person, not a second one.'),

            // What was chosen, and what follows from it, in words. Three
            // states, all of them stated rather than implied.
            Placeholder::make('same_person_state')
                ->hiddenLabel()
                ->columnSpanFull()
                ->content(function (Get $get) use ($type): HtmlString {
                    $other = filled($get('same_person_id'))
                        ? Person::query()->find($get('same_person_id'))
                        : null;

                    if (! $other) {
                        return new HtmlString(
                            '<span style="color:#6b7280">Nobody chosen. This will be a <strong>new person</strong> — '
                            .'fill in the whole form below.</span>'
                        );
                    }

                    $post = e($other->designation ?: $other->position);
                    $address = e(Str::slug($other->name.' '.str_replace('_', ' ', $type)));

                    return new HtmlString(
                        '<span style="color:#047857"><strong>'.e($other->name).'</strong> — '.$post.'</span><br>'
                        .'<span style="color:#6b7280">Their photograph, degrees, biography and the rest come from that '
                        .'record, so they are not asked for here. Web address for this one: <code>'.$address.'</code>.<br>'
                        .'Write only the post they hold in this list.</span>'
                    );
                }),

            TextInput::make('name')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn (string $operation, $state, callable $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
            TextInput::make('slug')
                // "Slug" is a word from the trade. Nobody in a university
                // office has met it, and the message underneath talks about a
                // web address, so the label does too.
                ->label('Web address')
                ->required()
                // This used to skip deleted people, which let the form approve
                // an address the insert then refused — a 500 rather than a
                // message, three times, on three different people. See
                // App\Rules\WebAddressIsFree for why the index wins.
                ->rules(WebAddressIsFree::rulesFor(
                    Person::class,
                    // Which list to send them to depends on the record in the
                    // way, not on the form they are standing in: a faculty
                    // member can be blocked by a trustee.
                    fn (Person $clash): string => MoveToList::listName($clash->type),
                ))
                // Said under the box as soon as the name is typed, rather than
                // after eleven sections of work and a press of Create.
                ->hint(WebAddressIsFree::hintFor(Person::class))
                ->hintColor('danger')
                ->helperText(WebAddressIsFree::noticeFor(
                    Person::class,
                    fn (Person $clash): string => MoveToList::listName($clash->type),
                    'Auto-filled from the name, and it is what appears in the link people share. It stays put if you rename later, so old links keep working — change it only to tidy up the address.',
                )),
            TextInput::make('position')
                ->required()
                // A seat on the Syndicate is not a job title, and this said
                // "e.g. Assistant Professor, Registrar" to somebody filling in
                // the Academic Council — which is how a council roster ends up
                // repeating the teaching directory instead of saying who chairs
                // what.
                ->label($isCouncil ? 'Post in this body' : 'Position')
                ->helperText(match (true) {
                    $isTrustee => 'Role on the board, e.g. Chairman, Member.',
                    $isCouncil => 'Their post in this body, e.g. Chairman, Member, Member Secretary. Not their job title — that comes from their own record.',
                    default => 'Title, e.g. Assistant Professor, Registrar.',
                }),

        ];

        // Everything appended to $profile from here on belongs to the person,
        // not to this seat: their title, their field, their department, their
        // photograph, their biography. A linked record borrows all of it from
        // the record it points at, so none of it is asked for twice. What is
        // above — the question, its answer in words, the name, the web address
        // and the post — is the whole of what a linked record owns.
        $ownedByThisSeat = count($profile);

        // The profile page shows "designation, or position if there is none",
        // and the specialisation line under it, for every kind of person. Both
        // were offered to faculty alone, so an officer's own job title was
        // printed on the site with nowhere in the panel to correct it.
        if ($isAcademic) {
            $profile[] = TextInput::make('designation')
                ->helperText(match (true) {
                    $isFaculty => 'Full academic title, e.g. Associate Professor & Head',
                    $isCouncil => 'Their substantive title, e.g. Professor, Department of CSE. Shown under their name on the roster.',
                    default => 'Full job title, if it says more than the position above. Shown in place of it.',
                });
            $profile[] = TextInput::make('specialization')
                ->label($isCouncil ? 'Area of expertise' : ($isFaculty ? 'Area of specialisation' : 'Area of responsibility'))
                ->helperText(match (true) {
                    $isFaculty, $isCouncil => 'Main field(s) of expertise.',
                    default => 'A line under their name, e.g. Examinations, results and certificates.',
                });
        }

        // A departmental officer — a lab or technical officer — belongs to a
        // department rather than to a central office, and appears on that
        // department's page. Without this the department could not be set.
        if ($isFaculty || $type === Person::TYPE_OFFICER) {
            $profile[] = DepartmentField::make()
                ->label('Main department')
                ->helperText($isFaculty
                    ? 'The one printed on their card and under their name.'
                    : 'Only for staff attached to a department. Leave blank for a central office.');

            // Somebody teaching in three departments used to need three
            // records, and the directory then showed the same person three
            // times over. One record, listed wherever they teach.
            $profile[] = Select::make('departments')
                ->label('Also listed under')
                ->relationship('departments', 'name')
                ->multiple()
                ->searchable()
                ->preload()
                ->helperText('Every department whose page and directory should list this person. The main department above is always included, whether or not it is picked here.')
                ->columnSpanFull();
        }

        if ($hasOffice) {
            $profile[] = TextInput::make('office_type')
                ->label('Office / section')
                ->helperText('e.g. Administration, Examinations, Library.');
        }

        // Where they stand on Officers & Administration.
        //
        // It used to be the drag handle on the People table, and that could
        // never have worked: the administration is split across two screens —
        // University Leadership holds the Vice-Chancellor, Officers & Staff
        // holds the assistants — and dragging within either cannot say which
        // of the two outranks the other. A number on the person can, because
        // it travels with them whichever screen they are edited on.
        //
        // Left blank it is worked out from the job title, which is right for
        // nearly everybody and right the moment somebody is added. It is there
        // for the handful the university reads differently.
        if (in_array($type, Person::ADMINISTRATION_TYPES, true)) {
            $profile[] = TextInput::make('rank_override')
                ->label('Order on the administration page')
                ->numeric()
                ->minValue(1)
                ->maxValue(9999)
                ->placeholder('Worked out from the job title')
                ->helperText(new HtmlString(
                    'Leave blank unless this person is in the wrong place. A smaller number stands higher. '
                    .'The titles already place themselves: <strong>Vice-Chancellor 100</strong>, '
                    .'<strong>Treasurer 200</strong>, <strong>Registrar 250</strong>, '
                    .'<strong>Controller 300</strong>, <strong>Director 400</strong>, '
                    .'<strong>Head 500</strong>, <strong>Officer 600</strong>, '
                    .'<strong>Assistant 800</strong> — so to put somebody between a Director and a Head, write 450.'
                ))
                ->columnSpanFull();
        }

        $profile[] = ImageGuidance::apply(
            SpatieMediaLibraryFileUpload::make('photo'),
            ImageGuidance::PORTRAIT,
            'Head and shoulders, upright rather than landscape. If blank, the person’s initials are shown instead.',
        )
            ->disk(MediaDisk::name())
            ->collection('photo')
            ->image()
            ->imageEditor()
            ->columnSpanFull();
        if ($hasOffice) {
            $profile[] = RichEditor::make('responsibilities')
                ->label('Role & responsibilities')
                ->fileAttachmentsDisk(MediaDisk::name())
                ->helperText('What this person is responsible for in their office. Shown near the top of their profile.')
                ->columnSpanFull();
        }
        $profile[] = RichEditor::make('biography')
            ->label('Biography')
            ->fileAttachmentsDisk(MediaDisk::name())
            ->helperText($hasOffice
                ? 'A short personal introduction. Shown at the bottom of the profile.'
                : 'A short professional biography.')
            ->columnSpanFull();

        $sections = [
            Section::make('Profile')->columns(2)->schema($profile),
        ];

        // Which of the four sections below a person gets is an editorial
        // judgement, not a technical one: the profile page renders every one of
        // them for any type, and hides each when it is empty. Degrees and
        // publications belong to academic and administrative staff. A board
        // member's standing is their career and their honours, not a
        // publication list, so they get those two and not these.
        if ($isAcademic) {
            $sections[] = Section::make('Academic qualifications')
                ->description('Add each degree separately — use “Add qualification” for more. Leave empty and the section does not appear on the website.')
                ->schema([
                    Repeater::make('education')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('degree')->placeholder('e.g. PhD, MSc, BSc')->required(),
                            TextInput::make('field')->label('Field / subject')->placeholder('e.g. Computer Science'),
                            TextInput::make('institution')->placeholder('e.g. BUET'),
                            TextInput::make('year')->placeholder('e.g. 2018'),
                        ])
                        ->columns(2)
                        ->itemLabel(fn (array $state): ?string => trim(($state['degree'] ?? '').' — '.($state['institution'] ?? '')) ?: 'New qualification')
                        ->collapsed()
                        ->collapsible()
                        ->reorderableWithButtons()
                        ->cloneable()
                        ->addActionLabel('Add qualification')
                        ->defaultItems(0),
                ]);
        }

        // Everyone on the site has a career, a board member most of all — the
        // company they run or the office they held is the reason they sit on the
        // board, and until now it had nowhere to go but the biography paragraph.
        $sections[] = Section::make('Experience')
            ->description($isTrustee
                ? 'The career behind this appointment — their own organisation, and earlier roles. Leave empty and the section does not appear on the website.'
                : 'Each position or role as a separate entry — earlier posts, other institutions, and the current one.')
            ->schema([
                Repeater::make('work_experience')
                    ->hiddenLabel()
                    ->schema([
                        TextInput::make('title')->label('Position / title')->placeholder($isTrustee ? 'e.g. Managing Director' : 'e.g. Assistant Professor')->required(),
                        TextInput::make('organisation')->placeholder($isTrustee ? 'e.g. Meghna Group of Industries' : 'e.g. NPI University of Bangladesh'),
                        TextInput::make('from')->label('From')->placeholder('e.g. 2019'),
                        TextInput::make('to')->label('To')->placeholder('e.g. Present'),
                        // A paragraph about a post held, not a label: people
                        // list what they were responsible for, and a list is
                        // how that is written.
                        RichEditor::make('description')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('Responsibilities and highlights. A bulleted list works well here.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->itemLabel(fn (array $state): ?string => trim(($state['title'] ?? '').' — '.($state['organisation'] ?? '')) ?: 'New position')
                    ->collapsed()
                    ->collapsible()
                    ->reorderableWithButtons()
                    ->cloneable()
                    ->addActionLabel('Add position')
                    ->defaultItems(0),
            ]);

        if ($isAcademic) {
            $sections[] = Section::make('Research & publications')
                ->description('Optional. Leave both empty for someone with no published work — nothing is shown on their page.')
                ->schema([
                    TagsInput::make('research_interests')
                        ->label('Research interests')
                        ->placeholder('Add an interest')
                        ->helperText('Press Enter after each interest.'),
                    Repeater::make('publication_list')
                        ->label('Publications')
                        ->schema([
                            TextInput::make('title')->placeholder('Title of the paper / book')->required()->columnSpanFull(),
                            TextInput::make('venue')->label('Journal / conference')->placeholder('e.g. IEEE Transactions on…'),
                            TextInput::make('year')->placeholder('e.g. 2023'),
                            TextInput::make('authors')->placeholder('e.g. A. Rahman, B. Karim'),
                            TextInput::make('url')->label('Link (DOI / URL)')->url()->placeholder('https://…'),
                        ])
                        ->columns(2)
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'New publication')
                        ->collapsed()
                        ->collapsible()
                        ->reorderableWithButtons()
                        ->cloneable()
                        ->addActionLabel('Add publication')
                        ->defaultItems(0),
                ]);
        }

        // National honours and the chambers or associations someone serves in
        // are exactly the standing a board page exists to show, so trustees get
        // this section as well.
        $sections[] = Section::make('Awards & memberships')
            ->description('Honours received, and the professional bodies this person belongs to. Leave empty and neither appears on the website.')
            ->schema([
                Repeater::make('awards_list')
                    ->label('Awards & honours')
                    ->schema([
                        TextInput::make('title')->placeholder($isTrustee ? 'e.g. Commercially Important Person (CIP)' : 'e.g. Best Paper Award')->required(),
                        TextInput::make('issuer')->label('Awarded by')->placeholder($isTrustee ? 'e.g. Ministry of Commerce' : 'e.g. ICML'),
                        TextInput::make('year')->placeholder('e.g. 2021'),
                    ])
                    ->columns(3)
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'New award')
                    ->collapsed()
                    ->collapsible()
                    ->reorderableWithButtons()
                    ->addActionLabel('Add award')
                    ->defaultItems(0),
                TagsInput::make('memberships')
                    ->label('Professional memberships')
                    ->placeholder($isTrustee ? 'Add a body, e.g. FBCCI' : 'Add a body, e.g. IEEE')
                    ->helperText('Professional bodies this person belongs to.'),
            ]);

        if ($attachesToOffice) {
            $sections[] = Section::make('Office assignment')
                ->description("Attach this person to an administrative office. They then appear on that office's page — either as its office holder, or under “Others in this office”.")
                ->columns(2)
                ->schema([
                    Select::make('office_page_id')
                        ->label('Office')
                        ->relationship('officePage', 'title', fn ($query) => $query->where('menu_group', 'offices')->where('slug', '!=', 'offices')->orderBy('title'))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->placeholder('Not assigned to an office')
                        ->helperText('Pick the office from the list. Leave blank and this person does not appear on any office page.'),
                    self::officeHeadToggle(),
                ]);
        }

        if ($isFaculty || $hasOffice) {
            $sections[] = Section::make('Office & availability')
                ->columns(3)
                ->schema([
                    TextInput::make('office_room')
                        ->label('Office / room')
                        ->helperText('e.g. Room 402, Admin Building.'),
                    TextInput::make('office_hours')
                        ->label('Consultation hours')
                        ->helperText('e.g. Sun–Tue, 2–4 PM.'),
                    DatePicker::make('joining_date')
                        ->label('Joining date'),
                ]);
        }

        if ($hasMessage) {
            $sections[] = Section::make('Leadership message')
                ->description('The single place to edit this person’s message. It appears in full on their message page (e.g. /vice-chancellors-message) and on their own profile, and as a short teaser on the home page.')
                ->schema([
                    Textarea::make('home_quote')
                        ->label('Highlighted quote')
                        ->rows(2)
                        ->maxLength(300)
                        ->helperText('Optional — a short, dignified line (2–3 lines). Shown large on the home page and on this person’s card, e.g. the Chairman card on the Board of Trustees page.'),
                    RichEditor::make('home_message')
                        ->fileAttachmentsDisk(MediaDisk::name())
                        ->label('Message')
                        ->helperText('The full message. Shown in full on the message page and on this person’s profile, and shortened automatically on the home page.'),
                ]);
        }

        $contact = [
            TextInput::make('email')->label('Email address')->email(),
            TextInput::make('contact')->label('Phone'),
        ];

        if ($isAcademic) {
            $contact[] = TextInput::make('facebook')->url();
            $contact[] = TextInput::make('linkedin')->url();
            $contact[] = TextInput::make('google_scholar')->label('Google Scholar')->url();
            $contact[] = TextInput::make('orcid')->label('ORCID')->url();
            $contact[] = TextInput::make('researchgate')->label('ResearchGate')->url();
            $contact[] = TextInput::make('website')->label('Personal website')->url();
            $contact[] = SpatieMediaLibraryFileUpload::make('cv')
                ->maxSize(UploadLimit::kilobytes())
                ->disk(MediaDisk::name())
                ->label('CV (PDF)')
                ->collection('cv')
                ->acceptedFileTypes(['application/pdf'])
                ->validationMessages([
                    'mimetypes' => 'A CV has to be a PDF. Open the document in Word and choose Save As → PDF, then upload that file.',
                    'max' => 'This CV is larger than this server accepts ('.UploadLimit::label().'). A CV is text, so it is almost always the scanned pages making it large — save it again at a lower resolution.',
                ])
                ->downloadable()
                ->columnSpanFull()
                ->helperText('Optional — a PDF, up to '.UploadLimit::label().'.');
        }

        $contact[] = Toggle::make('is_active')
            ->label('Published')
            ->default(true)
            ->helperText('Turn off to hide this person from the website without deleting them.');

        $sections[] = Section::make('Contact & visibility')->columns(2)->schema($contact);

        // This person's profile page uses these for its browser/search title and
        // summary, so they belong here alongside every other resource's SEO box.
        $sections[] = Section::make('SEO')
            ->columns(2)
            ->collapsed()
            ->schema([
                TextInput::make('meta_title')
                    ->helperText('Optional — overrides the browser/search title. Defaults to the person’s name.'),
                Textarea::make('meta_description')
                    ->rows(2)
                    ->columnSpanFull()
                    ->helperText('Optional — a short summary for search engines.'),
            ]);

        // A record linked to another one owns almost nothing on this form.
        // Its photograph, degrees, publications, honours and biography all
        // come from the record it points at — profileUrl() sends every visitor
        // there, and posts() lists both seats on that one page. Asking for
        // them again gets them typed twice or, more often, left empty while
        // the admin wonders which copy the site will use.
        //
        // So every section but the first disappears while a person is chosen,
        // and comes straight back when the box is cleared. Nothing is deleted
        // and no field is removed from the form: an external member — a
        // principal from another college, a UGC nominee — leaves the box blank
        // and still gets the whole of it.
        //
        // Profile itself stays, because the one thing this record does own is
        // in it: the post held in this list.
        $onlyWhenNotLinked = fn (Get $get): bool => blank($get('same_person_id'));

        // Inside Profile, everything past the post.
        foreach ($profile as $i => $field) {
            if ($i >= $ownedByThisSeat) {
                $profile[$i] = $field->visible($onlyWhenNotLinked);
            }
        }

        $sections[0] = Section::make('Profile')->columns(2)->schema($profile);

        foreach ($sections as $i => $section) {
            // Profile survives, because the one thing this record does own is
            // in it: the post held in this list. Its other fields are hidden
            // individually where they are built, not here.
            if ($i > 0) {
                $sections[$i] = $section->visible($onlyWhenNotLinked);
            }
        }

        return $schema->components($sections);
    }

    /**
     * An office has one head, so switching this on stands the current one
     * down. Naming them here means the change is never a surprise discovered
     * later on the live site.
     *
     * Shown only once an office is chosen. Head of no office is not a rank —
     * the model refuses to store it — and a toggle offering a state that
     * cannot exist is how the university ended up with advisers wearing an
     * "Office Holder" badge and no way in the panel to take it off.
     */
    private static function officeHeadToggle(): Toggle
    {
        return Toggle::make('is_office_head')
            ->label('Head of this office')
            ->visible(fn (Get $get): bool => filled($get('office_page_id')))
            ->helperText(function (Get $get, ?Person $record): string {
                $base = 'On = office holder, shown at the top of the office page. Off = listed below them under “Others in this office”.';

                $current = Person::query()
                    ->where('office_page_id', $get('office_page_id'))
                    ->where('is_office_head', true)
                    ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                    ->value('name');

                return $current
                    ? $base.' '.$current.' currently heads this office and will be listed below instead.'
                    : $base;
            });
    }
}
