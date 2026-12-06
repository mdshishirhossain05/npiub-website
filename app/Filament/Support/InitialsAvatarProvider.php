<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The initials shown when somebody has not uploaded a photo.
 *
 * Filament's default fetches these from ui-avatars.com. That means the panel
 * depends on a third-party service being reachable — it is what made the avatar
 * in the top corner render as a broken image — and it sends every staff
 * member's name to a server we do not control, for nothing more than two
 * letters on a coloured circle.
 *
 * This draws them here instead: an inline SVG, no request, nothing to break and
 * nothing to leak. The colour is derived from the name so two people sitting
 * next to each other in a list are told apart at a glance, and every tone is
 * dark enough to carry white text.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    /** Deep, muted tones that sit alongside the university's green. */
    protected const PALETTE = [
        '#0f5a34', // university green
        '#1f4e79', // slate blue
        '#6b3f2a', // warm brown
        '#4a3b6b', // aubergine
        '#155e63', // teal
        '#7a2e3f', // deep rose
        '#3f4a55', // graphite
    ];

    public function get(Model|Authenticatable $record): string
    {
        $name = trim((string) Filament::getNameForDefaultAvatar($record));

        return 'data:image/svg+xml;base64,'.base64_encode(
            $this->svg($this->initials($name), $this->colour($name))
        );
    }

    /** First letter of the first and last words — "Abdul Karim Mia" gives AM. */
    protected function initials(string $name): string
    {
        $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '?';
        }

        $first = mb_substr($words[0], 0, 1);
        $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /** Same name, same colour, every time — crc32 is enough for a palette pick. */
    protected function colour(string $name): string
    {
        return self::PALETTE[crc32(mb_strtolower($name)) % count(self::PALETTE)];
    }

    protected function svg(string $initials, string $colour): string
    {
        $text = htmlspecialchars($initials, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">
            <rect width="100" height="100" fill="{$colour}"/>
            <text x="50" y="50" fill="#ffffff" font-family="Inter, ui-sans-serif, system-ui, sans-serif"
                  font-size="40" font-weight="600" letter-spacing="1"
                  text-anchor="middle" dominant-baseline="central">{$text}</text>
        </svg>
        SVG;
    }
}
