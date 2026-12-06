<?php

namespace App\Livewire;

use App\Models\Alumnus;
use App\Models\Department;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\GalleryAlbum;
use App\Models\News;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Person;
use App\Models\Program;
use App\Models\Research;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Site-wide live search: results appear as you type, across notices, news,
 * pages, faculty and programmes. The query is bound to the URL (?q=) so a
 * search is shareable and the page is still crawlable when loaded directly.
 */
class SiteSearch extends Component
{
    #[Url(as: 'q', except: '')]
    public string $q = '';

    public function clear(): void
    {
        $this->q = '';
    }

    public function getResultsProperty(): Collection
    {
        $term = trim($this->q);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        $like = '%'.$term.'%';

        $notices = Notice::where('status', 'published')->where('title', 'like', $like)->limit(8)->get()
            ->map(fn ($n) => ['type' => 'Notice', 'title' => $n->title, 'url' => url('/notices/'.$n->slug), 'date' => $n->notice_date]);

        $news = News::where('status', 'published')->where('title', 'like', $like)->limit(8)->get()
            ->map(fn ($n) => ['type' => 'News', 'title' => $n->title, 'url' => url('/news/'.$n->slug), 'date' => $n->published_at]);

        $pages = Page::published()->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like))->limit(8)->get()
            ->map(fn ($p) => ['type' => 'Page', 'title' => $p->title, 'url' => url('/'.$p->slug), 'date' => null]);

        $people = Person::where('is_active', true)->with('samePerson')->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('designation', 'like', $like))->limit(8)->get()
            ->map(fn ($p) => ['type' => 'Faculty', 'title' => $p->name.' — '.($p->designation ?: $p->position), 'url' => $p->profileUrl(), 'date' => null]);

        // Programmes have pages of their own. Sending a search for one to its
        // department instead answered a question nobody asked — and when a
        // programme had no department the link was "/departments/", which is
        // not a page at all.
        $programs = Program::where('is_active', true)->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('degree', 'like', $like))->limit(8)->get()
            ->map(fn ($p) => ['type' => 'Programme', 'title' => $p->name, 'url' => url('/programmes/'.$p->slug), 'date' => null]);

        $departments = Department::where('is_active', true)
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('short_name', 'like', $like))
            ->limit(8)->get()->map(fn ($d) => ['type' => 'Department', 'title' => $d->name, 'url' => route('departments.show', $d), 'date' => null]);

        $events = Event::published()->where('title', 'like', $like)->latest('starts_at')->limit(8)->get()
            ->map(fn ($e) => ['type' => 'Event', 'title' => $e->title, 'url' => route('events.show', $e), 'date' => $e->starts_at]);

        $research = Research::where('status', 'published')->where('title', 'like', $like)->latest('published_at')->limit(8)->get()
            ->map(fn ($r) => ['type' => 'Research', 'title' => $r->title, 'url' => route('research.show', $r), 'date' => $r->published_at]);

        $alumni = Alumnus::where('is_active', true)->where('name', 'like', $like)->orderBy('name')->limit(8)->get()
            ->map(fn ($person) => ['type' => 'Alumnus', 'title' => $person->name, 'url' => route('alumni.show', $person->slug), 'date' => null]);

        $albums = GalleryAlbum::where('is_active', true)->where('title', 'like', $like)->orderBy('title')->limit(8)->get()
            ->map(fn ($album) => ['type' => 'Photo album', 'title' => $album->title, 'url' => route('gallery.show', $album->slug), 'date' => null]);

        $faculties = Faculty::where('is_active', true)->where('name', 'like', $like)->orderBy('name')->limit(8)->get()
            ->map(fn ($faculty) => ['type' => 'Faculty', 'title' => $faculty->name, 'url' => route('faculty.show', $faculty->slug), 'date' => null]);

        return $notices->concat($news)->concat($pages)->concat($people)->concat($programs)
            ->concat($departments)->concat($events)->concat($research)->concat($faculties)->concat($alumni)->concat($albums)->unique('url')->values();
    }

    public function render()
    {
        return view('livewire.site-search', [
            'results' => $this->results,
            'term' => trim($this->q),
        ]);
    }
}
