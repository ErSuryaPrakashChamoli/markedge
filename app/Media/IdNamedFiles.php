<?php

namespace App\Media;

use App\Models\Concerns\HasBlocks;
use App\Models\ContentRevision;
use App\Models\Setting;
use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Gives readable names to files uploaded while the admin still stored every upload under a random
 * ID ("blocks/hero/01M521MPXW1GTGZ1F7H7PFQDBW.png").
 *
 * Media library files take the name they were uploaded with, which the media record kept. Block,
 * hero slide, settings and social pictures take words from where they are used: the picture's alt
 * text, else the nearest heading or title, the setting's name or the social network. Files that
 * nothing refers to are left alone. Renaming goes through the same renamers as the admin, so every
 * saved reference is rewritten and the website's caches are refreshed.
 */
class IdNamedFiles
{
    /** The disk block, settings and social pictures are uploaded to. */
    public const string DISK = 'public';

    /** The name the admin used to give uploads: a ULID such as "01M521MPXW1GTGZ1F7H7PFQDBW". */
    private const string ID = '[0-7][0-9A-HJKMNP-TV-Z]{25}';

    /** Keys whose text describes a picture stored next to them, best first. */
    private const array DESCRIPTIVE_KEYS = ['heading', 'headline', 'title', 'name', 'label'];

    /** Words kept from a description, so a long alt text still gives a short address. */
    private const int MAX_WORDS = 8;

    public function __construct(
        private MediaFileRenamer $mediaRenamer,
        private StoredFileRenamer $storedRenamer,
    ) {}

    public static function isIdName(string $fileName): bool
    {
        return preg_match('/^'.self::ID.'$/', pathinfo($fileName, PATHINFO_FILENAME)) === 1;
    }

    /**
     * Renames every file the website uses that still has an ID for a name. With $dryRun, only works
     * out the new names. A file whose record exists but which is missing from storage is reported
     * with a problem and left as it is.
     *
     * @return list<array{from: string, to: string|null, problem: string|null}>
     */
    public function rename(bool $dryRun = false): array
    {
        return [...$this->renameMediaFiles($dryRun), ...$this->renameStoredFiles($dryRun)];
    }

    /**
     * @return list<array{from: string, to: string|null, problem: string|null}>
     */
    protected function renameMediaFiles(bool $dryRun): array
    {
        $results = [];

        Media::query()
            ->with('model')
            ->where('file_name', 'like', str_repeat('_', 26).'.%')
            ->lazyById()
            ->filter(fn (Media $media): bool => self::isIdName($media->file_name))
            ->each(function (Media $media) use ($dryRun, &$results): void {
                $from = $media->getPathRelativeToRoot();

                if (! Storage::disk($media->disk)->exists($from)) {
                    $results[] = ['from' => $from, 'to' => null, 'problem' => 'missing from storage'];

                    return;
                }

                $to = $dryRun
                    ? dirname($from).'/'.FileName::build($this->mediaName($media), $media->extension)
                    : $this->mediaRenamer->rename($media, $this->mediaName($media))->getPathRelativeToRoot();

                $results[] = ['from' => $from, 'to' => $to, 'problem' => null];
            });

        return $results;
    }

    /**
     * The name the file was uploaded with, or, when that was an ID too, the owner's title and the
     * collection ("Cloud migration hero").
     */
    protected function mediaName(Media $media): string
    {
        $uploadedName = trim((string) $media->name);

        if ($uploadedName !== '' && ! self::isIdName($uploadedName)) {
            return $uploadedName;
        }

        return trim(self::titleOf($media->model).' '.str_replace('_', ' ', $media->collection_name));
    }

    /**
     * @return list<array{from: string, to: string|null, problem: string|null}>
     */
    protected function renameStoredFiles(bool $dryRun): array
    {
        $disk = Storage::disk(self::DISK);
        $results = [];

        foreach ($this->storedFileDescriptions() as $path => $description) {
            if (! $disk->exists($path)) {
                $results[] = ['from' => $path, 'to' => null, 'problem' => 'missing from storage'];

                continue;
            }

            $name = Str::words($description, self::MAX_WORDS, '');
            $directory = dirname($path);

            $to = $dryRun
                ? $directory.'/'.FileName::unique($disk, $directory, FileName::build($name, pathinfo($path, PATHINFO_EXTENSION)))
                : $this->storedRenamer->rename(self::DISK, $path, $name);

            $results[] = ['from' => $path, 'to' => $to, 'problem' => null];
        }

        return $results;
    }

    /**
     * Every ID-named path saved in content, with the words that describe it. The live content is
     * read first, so it decides a picture's name; revisions only name pictures used in older versions.
     *
     * @return array<string, string> path => description
     */
    protected function storedFileDescriptions(): array
    {
        $descriptions = [];

        foreach (Relation::morphMap() as $class) {
            if (! in_array(HasBlocks::class, class_uses_recursive($class), true)) {
                continue;
            }

            $class::query()->withoutGlobalScopes()->whereNotNull('blocks')->lazyById()
                ->each(function (Model $record) use (&$descriptions): void {
                    $blocks = $record->getAttribute('blocks');

                    foreach (self::idPathsIn($blocks) as $path) {
                        $descriptions[$path] ??= self::describe($blocks, $path) ?: self::titleOf($record);
                    }
                });
        }

        Setting::query()->lazyById()->each(function (Setting $setting) use (&$descriptions): void {
            foreach (self::idPathsIn($setting->value) as $path) {
                $descriptions[$path] ??= str_replace(['.', '_'], ' ', $setting->key);
            }
        });

        SocialLink::query()->whereNotNull('icon')->lazyById()->each(function (SocialLink $link) use (&$descriptions): void {
            foreach (self::idPathsIn($link->icon) as $path) {
                $descriptions[$path] ??= "{$link->label} icon";
            }
        });

        ContentRevision::query()->lazyById()->each(function (ContentRevision $revision) use (&$descriptions): void {
            foreach (self::idPathsIn($revision->snapshot) as $path) {
                $descriptions[$path] ??= self::describe($revision->snapshot, $path) ?? '';
            }
        });

        return array_map(fn (string $description): string => $description !== '' ? $description : 'image', $descriptions);
    }

    /**
     * Paths inside a saved value ("blocks/hero/01M5….png") whose file name is an ID.
     *
     * @return list<string>
     */
    protected static function idPathsIn(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_unique(array_merge([], ...array_map(self::idPathsIn(...), array_values($value)))));
        }

        return is_string($value) && preg_match('#^(?:[A-Za-z0-9_-]+/)+'.self::ID.'\.[A-Za-z0-9]{2,5}$#', $value) === 1 ? [$value] : [];
    }

    /**
     * The words that best describe the picture saved at $path inside nested content: its alt text,
     * else a heading or title beside it, else the nearest one further out (the slide's block, the
     * revision's page). Null when $path is not in the content, an empty string when nothing describes it.
     *
     * @param  list<array<array-key, mixed>>  $outer  the arrays enclosing $node, outermost first
     */
    protected static function describe(mixed $node, string $path, array $outer = []): ?string
    {
        if (! is_array($node)) {
            return null;
        }

        foreach ($node as $key => $value) {
            if ($value === $path) {
                $candidates = [$node["{$key}_alt"] ?? null, $node['alt'] ?? null];

                foreach ([$node, ...array_reverse($outer)] as $enclosing) {
                    foreach (self::DESCRIPTIVE_KEYS as $descriptiveKey) {
                        $candidates[] = $enclosing[$descriptiveKey] ?? null;
                    }
                }

                return self::firstText($candidates);
            }
        }

        foreach ($node as $value) {
            if (($description = self::describe($value, $path, [...$outer, $node])) !== null) {
                return $description;
            }
        }

        return null;
    }

    /**
     * @param  list<mixed>  $candidates
     */
    protected static function firstText(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            $text = is_string($candidate) ? trim(html_entity_decode(strip_tags($candidate))) : '';

            if ($text !== '') {
                return $text;
            }
        }

        return '';
    }

    protected static function titleOf(?Model $record): string
    {
        $attributes = $record?->getAttributes() ?? [];

        return self::firstText([$attributes['title'] ?? null, $attributes['name'] ?? null]);
    }
}
