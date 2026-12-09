<?php

namespace App\Media;

use App\Services\Cms\ContentVersion;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Renames a media library file. Saving a new file_name makes the media library move the original
 * and every generated conversion on disk (MediaObserver::updating). Pages build image addresses
 * from the media record, so the new name appears everywhere the file is shown.
 */
class MediaFileRenamer
{
    public function __construct(private ContentVersion $version) {}

    /**
     * @throws FileNotFoundException when the original file is no longer on its disk
     */
    public function rename(Media $media, string $name): Media
    {
        $fileName = FileName::build($name, $media->extension);

        if ($fileName === $media->file_name) {
            return $media;
        }

        if (! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot())) {
            throw new FileNotFoundException("The file {$media->file_name} is missing from storage, so it cannot be renamed.");
        }

        $media->update(['file_name' => $fileName]);

        $this->version->bump();

        return $media;
    }
}
