<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\Masthead;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * How a page opens: a full-bleed photograph, and how much of it the words are
 * allowed to touch.
 *
 * Drawn rather than described — the same lesson the colour page taught: a page
 * for choosing how something looks should show how it looks.
 *
 * One choice per surface. It was one choice for the whole site, on the
 * reasoning that a site should read as one publication — which is true of type
 * and colour and is not true here, because the two surfaces carry different
 * pictures. The home page gets a slider; a department page gets one photograph
 * and often none at all.
 */
class PageHeaderSettings extends Page
{
    protected string $view = 'filament.pages.page-header-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Page Headers';

    protected static ?string $title = 'Hero & Page Headers';

    protected static string|\UnitEnum|null $navigationGroup = 'Appearance';

    protected static ?int $navigationSort = 4;

    /** @var array<string, string> The chosen style for each surface. */
    public array $styles = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage_settings');
    }

    public function mount(): void
    {
        foreach (array_keys(Masthead::SURFACES) as $surface) {
            $this->styles[$surface] = Masthead::current($surface);
        }
    }

    /** Clicking a card. */
    public function choose(string $surface, string $style): void
    {
        if (! array_key_exists($surface, Masthead::SURFACES)) {
            return;
        }

        $this->styles[$surface] = array_key_exists($style, Masthead::STYLES)
            ? $style
            : Masthead::DEFAULT;
    }

    /** What the site is serving for a surface right now. */
    public function live(string $surface): string
    {
        return Masthead::current($surface);
    }

    public function resetToDefault(): void
    {
        foreach (array_keys(Masthead::SURFACES) as $surface) {
            $this->styles[$surface] = Masthead::DEFAULT;
        }
    }

    /** Whether what is on screen differs from what the site is serving. */
    public function isUnsaved(): bool
    {
        foreach (array_keys(Masthead::SURFACES) as $surface) {
            if (($this->styles[$surface] ?? null) !== Masthead::current($surface)) {
                return true;
            }
        }

        return false;
    }

    public function save(): void
    {
        foreach (Masthead::SURFACES as $surface => $meta) {
            SiteSetting::updateOrCreate(
                ['group' => Masthead::GROUP, 'key' => $meta['key']],
                ['value' => $this->styles[$surface] ?? Masthead::DEFAULT, 'type' => 'text'],
            );
        }

        Notification::make()
            ->success()
            ->title('Page headers saved')
            ->send();
    }
}
