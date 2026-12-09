<?php

namespace App\Filament\Support;

use App\Media\FileName;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Upload fields with the approved file-type policy (architecture §24.2).
 * SVG is rejected everywhere until an SVG sanitiser is added; AVIF output is deferred.
 * Uploads always go to the media library disk: Filament would otherwise fall back to FILESYSTEM_DISK
 * (private `local`), whose files the public site cannot serve.
 * Files keep a readable name taken from the uploaded file ("team-workshop.jpg", not a random ID),
 * and every field offers "Rename file" (see RenameFileAction).
 */
class MediaFields
{
    /** @var array<int, string> */
    public const array IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var array<int, string> */
    public const array DOCUMENT_TYPES = ['application/pdf'];

    public static function image(string $collection, string $label, ?string $helper = null): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($collection)
            ->label($label)
            ->collection($collection)
            ->disk(self::disk())
            ->image()
            ->imageEditor()
            ->acceptedFileTypes(self::IMAGE_TYPES)
            ->maxSize(5120)
            ->getUploadedFileNameForStorageUsing(self::readableFileName(...))
            ->afterLabel([RenameFileAction::make()])
            ->helperText($helper ?? 'JPG, PNG or WebP up to 5 MB. Add alt text in the Media Library after upload.');
    }

    public static function gallery(string $collection, string $label): SpatieMediaLibraryFileUpload
    {
        return static::image($collection, $label)
            ->multiple()
            ->reorderable()
            ->maxFiles(24)
            ->panelLayout('grid');
    }

    public static function documents(string $collection, string $label): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($collection)
            ->label($label)
            ->collection($collection)
            ->disk(self::disk())
            ->acceptedFileTypes(self::DOCUMENT_TYPES)
            ->maxSize(20480)
            ->getUploadedFileNameForStorageUsing(self::readableFileName(...))
            ->afterLabel([RenameFileAction::make()])
            ->multiple()
            ->downloadable()
            ->helperText('PDF up to 20 MB.');
    }

    /**
     * The media library gives every file its own folder ({media id}/), so the readable name needs no numbering.
     */
    public static function readableFileName(TemporaryUploadedFile $file): string
    {
        return FileName::forUpload($file);
    }

    /**
     * For uploads kept in a shared folder (blocks/, settings/ …): numbered when the name is already taken.
     */
    public static function uniqueReadableFileName(BaseFileUpload $component, TemporaryUploadedFile $file): string
    {
        return FileName::unique($component->getDisk(), $component->getDirectory(), FileName::forUpload($file));
    }

    public static function disk(): string
    {
        return config('media-library.disk_name');
    }
}
