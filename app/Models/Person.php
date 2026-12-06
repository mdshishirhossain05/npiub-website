<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\RecordsActivity;
use App\Support\OfficeRank;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Person extends Model implements HasMedia
{
    use HasFactory;
    use HasSeo;
    use InteractsWithMedia;
    use RecordsActivity;
    use SoftDeletes;

    public const TYPE_FACULTY = 'faculty';

    public const TYPE_OFFICER = 'officer';

    public const TYPE_LEADERSHIP = 'leadership';

    /**
     * An adviser to the university.
     *
     * They fitted none of the other four. Not faculty — an adviser is not a
     * teacher, and filed there they joined the teaching directory and stood
     * among the lecturers. Not an officer or an office holder — an adviser
     * advises the university, they do not run one of its offices, and filed
     * under an office they appear beneath that office's head as its staff.
     * Not a trustee.
     *
     * So they went in with no office at all, and the administration page
     * gathers everyone without an office into a section at the bottom headed
     * "Other Officers" — which is where six advisers to the university had
     * been sitting, below the Admission Office.
     *
     * Their page is the Advisory Body, in the About menu, which lists everybody
     * of this kind and whose own closing line had been promising exactly that.
     */
    public const TYPE_ADVISER = 'adviser';

    public const TYPE_TRUSTEE = 'trustee';

    /**
     * The Academic Council: the body that decides what is taught and how it is
     * examined.
     *
     * The home page said the university is "governed by a distinguished Board
     * of Trustees and Academic Council" and the site said nothing else about
     * it — no list of who is on it, no profile for any of them. A governing
     * body named once and never shown is the shape of a claim nobody can
     * check.
     *
     * A kind of their own rather than a line in Faculty Members. Most of the
     * council are professors, so filed there they are indistinguishable from
     * the teaching directory, and the one fact the list exists to state — that
     * these particular people decide the academic business of the university —
     * is the one it could not say.
     */
    public const TYPE_ACADEMIC_COUNCIL = 'academic_council';

    /**
     * The Syndicate: the principal executive body of the university.
     *
     * Its page said "Its current composition is published here" and published
     * nobody — the same gap the Academic Council had, on the body that sits
     * above it. The home page names both of them in one sentence, which made
     * one of the two a promise and the other a sentence.
     *
     * A kind of their own, for the reason the council got one: most of the
     * Syndicate also hold a post in the university, and filed under that post
     * the fact this list exists to state — that these particular people run
     * the university — is the one thing it could not say. Somebody who is both
     * is two records joined by "The same person as", as everywhere else.
     */
    public const TYPE_SYNDICATE = 'syndicate';

    /**
     * The two statutory bodies. They are lists of people who decide things
     * rather than people who hold a post, which is what separates them from
     * every other kind — and what they need from a profile is the same for
     * both: the degrees, the publications and the career that put them in the
     * room.
     */
    public const COUNCIL_TYPES = [
        self::TYPE_ACADEMIC_COUNCIL,
        self::TYPE_SYNDICATE,
    ];

    /**
     * Everyone who appears on the administration page, senior posts first.
     *
     * Advisers were here for a while, at the head of the page. The university
     * asked for them to be taken off it: an adviser is not part of the
     * administration, and Officers & Administration is a list of the offices
     * and the people who serve in them. They lose nothing by going — the
     * Advisory Body page has listed all of them since they were given a kind of
     * their own.
     */
    public const ADMINISTRATION_TYPES = [
        self::TYPE_LEADERSHIP,
        self::TYPE_OFFICER,
    ];

    protected $table = 'people';

    protected $guarded = ['id'];

    protected $casts = [
        'degrees' => 'array',
        'research_interests' => 'array',
        'education' => 'array',
        'work_experience' => 'array',
        'publication_list' => 'array',
        'awards_list' => 'array',
        'memberships' => 'array',
        'is_active' => 'boolean',
        'is_office_head' => 'boolean',
        'priority' => 'integer',
        'joining_date' => 'date',
    ];

    /**
     * The department shown on this person's card and under their name.
     *
     * One of them, and the main one. Which departments they are *listed* under
     * is `departments()` below, and that always includes this one.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Every department this person is listed under.
     *
     * A professor teaching in three departments used to need three records,
     * because a person could hold exactly one — and the directory then showed
     * the same man three times, one card per record. One person, one card, and
     * they appear wherever they teach.
     *
     * @return BelongsToMany<Department, $this>
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)->orderBy('priority')->orderBy('name');
    }

    /**
     * The administrative office (page) this person belongs to, if any.
     *
     * @return BelongsTo<Page, $this>
     */
    public function officePage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'office_page_id');
    }

    public function scopeFaculty($query)
    {
        return $query->where('type', self::TYPE_FACULTY);
    }

    /**
     * Active leadership/office holders for the navigation menu, cached.
     */
    public static function leadershipNav()
    {
        return Cache::rememberForever('people.leadership_nav', fn () => static::query()
            ->where('type', self::TYPE_LEADERSHIP)
            ->where('is_active', true)
            ->orderBy('priority')->orderBy('name')
            ->get(['name', 'slug', 'position']));
    }

    protected static function booted(): void
    {
        // Head of nothing is not a rank. Clearing somebody's office left the
        // flag standing, so their card went on wearing an "Office Holder"
        // badge with no office behind it — which is what the university saw
        // after taking three advisers out of the offices they had been put in.
        //
        // On the model rather than in the form: the form for an adviser does
        // not show the toggle at all, so nothing there could have cleared it,
        // and the same would be true of an import or a command.
        // And an adviser holds no office at all. The university settled that:
        // offices have nothing to do with them. The panel does not offer the
        // field on their form any more, and this is the same rule one level
        // down, so an import or a command cannot put one back where no page
        // would ever draw it.
        static::saving(function (self $person) {
            // An adviser holds no office at all, and a seat on a statutory
            // body is not a post in one. Many of the Syndicate and the
            // Academic Council do hold an office — which is exactly why these
            // records must not claim one: the office belongs to their other
            // record, and two records claiming it put the same person at the
            // head of the same office twice.
            if (in_array($person->type, [self::TYPE_ADVISER, ...self::COUNCIL_TYPES], true)) {
                $person->office_page_id = null;
            }

            if (blank($person->office_page_id)) {
                $person->is_office_head = false;
            }
        });

        // Two records joined as one person once took their name from the one
        // they pointed at, and kept in step with it. It is not here any more.
        //
        // The problem it solved was four pairs spelled two ways, once, fixed
        // in five minutes by hand. What it cost was a rule that rewrote a name
        // in another row, invisibly, whenever anybody saved — and a mis-linked
        // pair would have put one person's name over another's. A small, one-
        // off problem is a bad reason for a permanent rule that acts at a
        // distance, and this project has lost more time to that shape of thing
        // than to anything else.
        //
        // npiub:audit reports names that are nearly the same, which catches
        // the drift and changes nothing.

        // Whoever saves the row, and by whatever route, the main department is
        // one of the departments they are listed under. A rule enforced by one
        // form is a rule the next form breaks.
        static::saved(function (self $person) {
            if (filled($person->department_id) && ! $person->departments()->whereKey($person->department_id)->exists()) {
                $person->departments()->attach($person->department_id);
            }
        });

        // Deliberately returns nothing. A model listener that returns false
        // stops every listener after it, and Cache::forget() returns false
        // whenever the key was not cached — which is most of the time. Written
        // as `fn () => Cache::forget(...)` this quietly disabled the rule below
        // and passed every hand-check, because a warm cache made it return true.
        $flush = function (): void {
            Cache::forget('people.leadership_nav');
        };
        static::saved($flush);
        static::deleted($flush);

        // An office has one head. Nothing used to enforce that, and the office
        // page simply showed whichever of them sorted first by name — so adding
        // a real office holder to an office that already had one made the new
        // person vanish, with no warning anywhere. Appointing a head now stands
        // the previous one down to office staff instead of competing with them.
        static::saved(function (self $person) {
            if (! $person->is_office_head || blank($person->office_page_id)) {
                return;
            }

            static::query()
                ->where('office_page_id', $person->office_page_id)
                ->where('is_office_head', true)
                ->whereKeyNot($person->getKey())
                ->update(['is_office_head' => false]);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The other record that is this same person, when one has been named.
     *
     * @return BelongsTo<Person, $this>
     */
    public function samePerson(): BelongsTo
    {
        return $this->belongsTo(self::class, 'same_person_id');
    }

    /**
     * The record whose profile page stands for this person.
     *
     * A person holding two posts needs two records, or they disappear from one
     * of the two lists. That gave them two profile pages saying different
     * things: the lecturer who also directs the IQAC had his degrees and
     * publications on one and an office and little else on the other.
     *
     * One hop, deliberately. A chain would let a mistake in the panel send a
     * reader in a circle, and a person does not need three records to say they
     * hold two posts.
     */
    public function canonical(): self
    {
        if ($this->same_person_id === null) {
            return $this;
        }

        $other = $this->relationLoaded('samePerson') ? $this->samePerson : self::query()->find($this->same_person_id);

        // A record pointing at itself, or at one that has gone, stands alone.
        return $other instanceof self && $other->getKey() !== $this->getKey() ? $other : $this;
    }

    /**
     * Every post this person holds, the canonical record first.
     *
     * @return Collection<int, Person>
     */
    public function posts(): Collection
    {
        $root = $this->canonical();

        return self::query()
            ->where(fn ($q) => $q->whereKey($root->getKey())->orWhere('same_person_id', $root->getKey()))
            ->where('is_active', true)
            ->with(['department', 'officePage'])
            ->get()
            ->sortBy(fn (self $p) => [$p->getKey() === $root->getKey() ? 0 : 1, $p->getKey()])
            ->values();
    }

    /**
     * Public profile URL for this person, routed by type so faculty, officers
     * and office holders each keep their legacy path.
     *
     * Always the canonical record's address, so a card in any list — Faculty
     * Members, the IQAC, the Board of Trustees — leads to the one page about
     * them rather than to whichever half of them that list happens to hold.
     */
    /**
     * Where this person stands on the administration page.
     *
     * The number an editor typed, or — left blank, which is how it starts and
     * how it stays for most people — what their post is called. Read here
     * rather than written into a column, so it is right for somebody added
     * this morning without anybody remembering to set it, and so no migration
     * has to guess whether a stored number was a decision or a leftover.
     */
    public function rank(): int
    {
        return $this->rank_override ?? OfficeRank::of($this->position, $this->designation);
    }

    public function profileUrl(): string
    {
        // Built from the canonical record here rather than by asking it for its
        // own URL. Two records pointing at each other — which the panel allows
        // and a mistake produces — sent that call back and forth until the
        // process ran out of stack, and a test that made the pair hung the
        // whole suite. One hop, one match, no second call.
        $root = $this->canonical();

        return match ($root->type) {
            self::TYPE_OFFICER => url('/officers/'.$root->slug),
            self::TYPE_LEADERSHIP => url('/offices/'.$root->slug),
            self::TYPE_ADVISER => url('/advisers/'.$root->slug),
            default => url('/faculties/'.$root->slug),
        };
    }

    /**
     * Moves this person into another list, keeping everything about them that
     * the new list can hold.
     *
     * Which list somebody appears in is their type, and the type is settled by
     * the resource they were created under — so a person entered under the
     * wrong menu item could only be corrected by deleting them and typing
     * their photograph, degrees and publications in again.
     *
     * What cannot follow them is cleared here rather than left behind. An
     * officer carries an office and may head it; a faculty member belongs to a
     * department; a trustee has neither. A trustee still holding the
     * Registrar's office would be invisible in the admin panel and plain to
     * see on the website.
     */
    public function moveToList(string $type): void
    {
        $this->type = $type;

        if ($type === self::TYPE_TRUSTEE) {
            $this->department_id = null;
        }

        // The office pages list officers and the university's leadership. A
        // teaching post is not an office, and a trustee holds no post at all.
        // An adviser advises the university rather than belonging to one of
        // its offices, so filing somebody as one takes the office off them
        // too. It used to be kept, back when an adviser could be shown on an
        // office's page; nothing reads it for them now. Sitting on the
        // Academic Council is a seat on a body, not a post in an office, and
        // many of its members hold an office as well — which is precisely why
        // the two must not be the same field.
        if (in_array($type, [self::TYPE_TRUSTEE, self::TYPE_FACULTY, self::TYPE_ADVISER, ...self::COUNCIL_TYPES], true)) {
            $this->office_page_id = null;
            $this->is_office_head = false;
        }

        // Saved through the model on purpose: the one-head-per-office rule and
        // the leadership menu's cache both hang off the save events, and a
        // person leaving an office has to reach them.
        $this->save();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(400)->height(400)->format('webp')->nonQueued();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
        $this->addMediaCollection('cv')->singleFile();
    }
}
