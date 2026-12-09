<?php

namespace App\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Readable, URL-safe names for stored files, so an image address carries words people and search
 * engines can read ("/storage/12/team-workshop.jpg") instead of a random ID.
 *
 * The extension of an upload always comes from its detected MIME type, never from the name the
 * browser sent, so naming files after the upload can never produce an executable file.
 */
final class FileName
{
    public const int MAX_LENGTH = 100;

    /** @var array<string, string> MIME type => extension */
    private const array EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
        'application/pdf' => 'pdf',
    ];

    public static function forUpload(UploadedFile $file): string
    {
        return self::build(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), self::EXTENSIONS[$file->getMimeType()] ?? 'bin');
    }

    /**
     * "Team Workshop 2026.JPG" with extension "jpg" becomes "team-workshop-2026.jpg". A typed
     * extension is dropped first, so entering the whole file name does not double it.
     */
    public static function build(string $name, string $extension): string
    {
        $extension = strtolower(trim($extension, '. '));
        $name = (string) preg_replace('/\.(?:jpe?g|png|webp|gif|avif|pdf)$/i', '', trim($name));

        return $extension === '' ? self::slug($name) : self::slug($name).'.'.$extension;
    }

    public static function slug(string $name): string
    {
        $words = (string) preg_replace('/[^\pL\pN]+/u', ' ', $name);
        $slug = trim(Str::substr(Str::slug($words), 0, self::MAX_LENGTH), '-');

        return $slug !== '' ? $slug : 'file';
    }

    /**
     * The name itself when nothing in the directory uses it yet, otherwise the first free
     * numbered variant: team.jpg, team-2.jpg, team-3.jpg …
     */
    public static function unique(Filesystem $disk, ?string $directory, string $fileName): string
    {
        $directory = trim((string) $directory, '/');
        $base = pathinfo($fileName, PATHINFO_FILENAME);
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $suffix = $extension === '' ? '' : '.'.$extension;
        $candidate = $fileName;

        for ($number = 2; $disk->exists(ltrim($directory.'/'.$candidate, '/')); $number++) {
            $candidate = "{$base}-{$number}{$suffix}";
        }

        return $candidate;
    }
}
