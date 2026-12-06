<?php

use App\Models\Page;
use App\Support\SectionPages;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Gives every listing page a row, so its heading and intro can be edited.
     *
     * Seeded with the exact wording the templates carried, so the admin panel
     * opens showing what the site is already displaying — an editor should
     * never have to guess what the current text is in order to change it.
     *
     * Nothing already written is touched. Where a row exists, only the fields
     * still empty are filled, so a heading somebody has already edited stays
     * as they left it and running this twice changes nothing the second time.
     *
     * `show_in_menu` is false on purpose: these rows exist to be edited, not
     * to add anything to the navigation, which is managed separately.
     */
    public function up(): void
    {
        foreach (SectionPages::SECTIONS as $slug => $defaults) {
            $page = Page::withTrashed()->where('slug', $slug)->first();

            if (! $page) {
                Page::create([
                    'slug' => $slug,
                    'title' => $defaults['title'],
                    'eyebrow' => $defaults['eyebrow'],
                    'excerpt' => $defaults['excerpt'],
                    'is_published' => true,
                    'show_in_menu' => false,
                ]);

                continue;
            }

            $fill = [];

            foreach (['title', 'eyebrow', 'excerpt'] as $field) {
                if (blank($page->getAttribute($field))) {
                    $fill[$field] = $defaults[$field];
                }
            }

            if ($fill !== []) {
                $page->forceFill($fill)->save();
            }
        }
    }

    /**
     * Only the rows this created, and only while they are still untouched —
     * a heading somebody has since edited is theirs, not this migration's.
     */
    public function down(): void
    {
        foreach (SectionPages::SECTIONS as $slug => $defaults) {
            Page::where('slug', $slug)
                ->where('title', $defaults['title'])
                ->where('eyebrow', $defaults['eyebrow'])
                ->where('excerpt', $defaults['excerpt'])
                ->whereNull('content')
                ->forceDelete();
        }
    }
};
