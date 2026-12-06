<?php

namespace App\Filament\Resources\Syndicate;

use App\Filament\Resources\People\BasePersonResource;
use App\Filament\Resources\Syndicate\Pages\CreateSyndicateMember;
use App\Filament\Resources\Syndicate\Pages\EditSyndicateMember;
use App\Filament\Resources\Syndicate\Pages\ListSyndicateMembers;
use App\Models\Person;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The Syndicate.
 *
 * The principal executive body of the university: it carries out the policies
 * of the Board of Trustees and decides the financial, personnel and
 * operational business. Its page said "Its current composition is published
 * here" and published nobody — the same gap the Academic Council had, on the
 * body that sits above it.
 *
 * Its own list rather than a line in another, for the reason the council got
 * one: most of the Syndicate also hold a post in the university, and filed
 * under that post the one fact this list exists to state — that these
 * particular people run the university — is the one it could not say. Anybody
 * who is both is two records joined by "The same person as", as everywhere
 * else on this site.
 *
 * They get the ordinary person profile at /faculties/{slug}, because a member
 * of the Syndicate is a person with a career and that page already prints one.
 */
class SyndicateResource extends BasePersonResource
{
    protected static ?string $recordTitleAttribute = 'name';

    // Its own icon. Every other one in the panel is taken: the mortar board
    // is Faculty Members, the briefcase Officers & Staff, the library Offices
    // and Faculties, the figures the Board of Trustees, the lamp the Advisers,
    // the scales the Academic Council. A signed-off document for the body that
    // carries decisions out.
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Syndicate';

    protected static ?string $modelLabel = 'Syndicate member';

    protected static ?string $pluralModelLabel = 'Syndicate members';

    /** Above the Academic Council, as the university's own order has it. */
    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'syndicate';

    public static function personType(): string
    {
        return Person::TYPE_SYNDICATE;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSyndicateMembers::route('/'),
            'create' => CreateSyndicateMember::route('/create'),
            'edit' => EditSyndicateMember::route('/{record}/edit'),
        ];
    }
}
