<?php

namespace App\Media;

use App\Editorial\RevisionSnapshot;
use App\Models\Concerns\HasBlocks;
use App\Models\ContentRevision;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Services\Cms\ContentVersion;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Renames a file that content stores by its path on a disk (block and hero slide pictures,
 * settings logos, social icons) and rewrites every saved reference to it in the same step:
 * the blocks of every content type, revision snapshots (so restoring an older version keeps
 * its picture), settings and social links.
 */
class StoredFileRenamer
{
    public function __construct(
        private ContentVersion $version,
        private RevisionSnapshot $snapshots,
    ) {}

    /**
     * @return string the file's new path on the disk
     *
     * @throws FileNotFoundException when the file is no longer on the disk
     */
    public function rename(string $diskName, string $path, string $name): string
    {
        $disk = Storage::disk($diskName);
        $directory = Str::contains($path, '/') ? Str::beforeLast($path, '/') : '';
        $fileName = FileName::build($name, pathinfo($path, PATHINFO_EXTENSION));

        if ($fileName === basename($path)) {
            return $path;
        }

        if (! $disk->exists($path)) {
            throw new FileNotFoundException("The file {$path} is missing from storage, so it cannot be renamed.");
        }

        $newPath = ltrim($directory.'/'.FileName::unique($disk, $directory, $fileName), '/');

        if (! $disk->move($path, $newPath)) {
            throw new RuntimeException("The file {$path} could not be renamed in storage.");
        }

        try {
            DB::transaction(fn () => $this->replaceReferences($path, $newPath));
        } catch (Throwable $exception) {
            $disk->move($newPath, $path);

            throw $exception;
        }

        $this->version->bump();

        return $newPath;
    }

    /**
     * Swaps every string equal to $from inside a value (nested arrays included) for $to.
     */
    public static function replaceIn(mixed $value, string $from, string $to): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => self::replaceIn($item, $from, $to), $value);
        }

        return $value === $from ? $to : $value;
    }

    protected function replaceReferences(string $from, string $to): void
    {
        $candidates = '%'.basename($from).'%';

        foreach (Relation::morphMap() as $class) {
            if (in_array(HasBlocks::class, class_uses_recursive($class), true)) {
                $class::query()->withoutGlobalScopes()->where('blocks', 'like', $candidates)->lazyById()
                    ->each(fn (Model $record) => $this->rewrite($record, 'blocks', $from, $to));
            }
        }

        ContentRevision::query()->where('snapshot', 'like', $candidates)->lazyById()
            ->each(fn (ContentRevision $revision) => $this->rewrite($revision, 'snapshot', $from, $to));

        Setting::query()->where('value', 'like', $candidates)->lazyById()
            ->each(fn (Setting $setting) => $this->rewrite($setting, 'value', $from, $to));

        SocialLink::query()->where('icon', $from)->update(['icon' => $to]);
    }

    /**
     * A path rewrite is not an edit: no activity entry, no new revision, no changed "updated" date.
     * A revision keeps a checksum that matches its snapshot, so the next save is still compared correctly.
     */
    protected function rewrite(Model $record, string $attribute, string $from, string $to): void
    {
        $value = self::replaceIn($record->getAttribute($attribute), $from, $to);

        if ($value === $record->getAttribute($attribute)) {
            return;
        }

        $record->setAttribute($attribute, $value);

        if ($record instanceof ContentRevision) {
            $record->setAttribute('checksum', $this->snapshots->checksum($value));
        }

        $record->timestamps = false;
        $record->saveQuietly();
    }
}
