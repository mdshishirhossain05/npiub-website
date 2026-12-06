<?php

namespace App\Console\Commands;

use App\Support\MediaDisk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Moves files that were uploaded onto a disk the website cannot serve.
 *
 * Every upload field now states its disk, so nothing new lands in the wrong
 * place. This is for what was uploaded before that: photographs and documents
 * that exist, that the admin panel lists as saved, and that the website has no
 * way to show, because they sit under storage/app/private where no URL reaches.
 *
 * Files are copied first and only removed once the copy is verified, so an
 * interrupted run leaves the original where it was. Running it twice is safe:
 * the second run finds nothing left to move.
 */
class FixMediaDisk extends Command
{
    protected $signature = 'npiub:fix-media
        {--apply : Move the files. Without this the command only reports.}';

    protected $description = 'Move uploaded files off any disk the website cannot serve, so they show up again. Reports first.';

    public function handle(): int
    {
        $target = MediaDisk::name();

        if (! MediaDisk::isServedToTheWeb($target)) {
            $this->components->error(
                "The media disk '{$target}' has no URL, so nothing stored on it can be shown. ".
                'Give it a url in config/filesystems.php before running this.'
            );

            return self::FAILURE;
        }

        $unreachable = MediaDisk::unreachableDisks();
        $stranded = Media::query()->whereIn('disk', $unreachable)->orderBy('id')->get();

        if ($stranded->isEmpty()) {
            $this->components->info('Nothing to move — every uploaded file is on a disk the website can serve.');

            return self::SUCCESS;
        }

        $this->components->warn($stranded->count().' file(s) are stored where the website cannot reach them:');
        $this->newLine();

        $this->table(
            ['#', 'Belongs to', 'Collection', 'File', 'Now on', 'Moving to'],
            $stranded->map(fn (Media $media) => [
                $media->id,
                class_basename((string) $media->model_type).' #'.$media->model_id,
                $media->collection_name,
                $media->file_name,
                $media->disk,
                $target,
            ])->all()
        );

        if (! $this->option('apply')) {
            $this->newLine();
            $this->line('Nothing was changed. Run again with --apply to move them.');

            return self::SUCCESS;
        }

        $this->newLine();

        $moved = 0;
        $failed = 0;

        foreach ($stranded as $media) {
            try {
                $this->move($media, $target);
                $moved++;
                $this->components->info("#{$media->id} {$media->file_name} → {$target}");
            } catch (Throwable $e) {
                $failed++;
                $this->components->error("#{$media->id} {$media->file_name}: ".$e->getMessage());
            }
        }

        $this->newLine();
        $this->components->info($moved.' file(s) moved.');

        if ($failed > 0) {
            $this->components->error($failed.' file(s) could not be moved and were left where they are.');
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Copies one media item's files to the servable disk, then points the
     * database at the new home and clears the old one.
     *
     * The order is the whole point. A move that deletes first and copies second
     * loses the file the moment anything goes wrong, and these are photographs
     * somebody scanned or was sent — there is no second copy.
     */
    private function move(Media $media, string $target): void
    {
        $from = Storage::disk((string) $media->disk);
        $to = Storage::disk($target);

        $original = $media->id.'/'.$media->file_name;

        if (! $from->exists($original)) {
            throw new RuntimeException('the file is not on '.$media->disk.' either — nothing to move.');
        }

        // Everything under the item's folder: the original, its conversions and
        // any responsive images. Copied as a set, because a photograph without
        // its thumbnail is a broken card on every listing page.
        $paths = $from->allFiles((string) $media->id);

        foreach ($paths as $path) {
            $stream = $from->readStream($path);

            if ($stream === null) {
                throw new RuntimeException("could not read {$path}.");
            }

            $written = $to->writeStream($path, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }

            // The disks are configured with 'throw' => false, so a failed write
            // returns false rather than raising. Unchecked, this command would
            // report a move it never made and then delete the original.
            if ($written === false || ! $to->exists($path)) {
                throw new RuntimeException("could not write {$path} to {$target}.");
            }
        }

        $oldDisk = (string) $media->disk;

        // Written straight to the row rather than through the model. The media
        // library watches its own model for changes and moves files to match
        // them; the files have already been moved here, by hand, in the order
        // that keeps them safe, and a second mover working from the old disk
        // that is now being emptied is not a race worth having.
        DB::table($media->getTable())
            ->where('id', $media->id)
            ->update([
                'disk' => $target,
                'conversions_disk' => in_array($media->conversions_disk, [$oldDisk, null, ''], true)
                    ? $target
                    : $media->conversions_disk,
                'updated_at' => now(),
            ]);

        // Only now, with the new copy in place and the row pointing at it.
        $from->deleteDirectory((string) $media->id);
    }
}
