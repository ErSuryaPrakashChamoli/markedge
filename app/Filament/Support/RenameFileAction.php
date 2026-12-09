<?php

namespace App\Filament\Support;

use App\Media\FileName;
use App\Media\MediaFileRenamer;
use App\Media\StoredFileRenamer;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * "Rename file" beside every upload field. The name is part of the file's web address, and every
 * page that shows the file switches to the new address.
 *
 * Media library fields (hero, logo, gallery …) rename the media item and its conversions. Path
 * fields (block and hero slide pictures, settings logos, social icons) move the file, rewrite every
 * saved reference to it and update any other copy of the path in the open form (a cloned block).
 * Files still waiting to be saved are not offered: they get a readable name when the form is saved.
 */
class RenameFileAction
{
    public static function make(): Action
    {
        return Action::make('renameFile')
            ->label('Rename file')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->link()
            ->visible(fn (FileUpload $component): bool => ! $component->isDisabled() && static::hasRenameableFiles($component))
            ->modalHeading('Rename file')
            ->modalDescription('The file name is part of its web address. Pages on this website switch to the new address straight away; copies of the old address pasted elsewhere stop working.')
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel('Rename')
            ->fillForm(function (FileUpload $component): array {
                $files = static::files($component);
                $key = array_key_first($files);

                return ['file' => $key, 'name' => pathinfo($files[$key] ?? '', PATHINFO_FILENAME)];
            })
            ->schema(fn (FileUpload $component): array => [
                Select::make('file')
                    ->label('File')
                    ->options(static::files($component))
                    ->visible(count(static::files($component)) > 1)
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('name', pathinfo(static::files($component)[$state] ?? '', PATHINFO_FILENAME))),
                TextInput::make('name')
                    ->label('New file name')
                    ->required()
                    ->maxLength(FileName::MAX_LENGTH)
                    ->helperText('Describe the file in a few words, e.g. "team-workshop". Spaces and other characters become hyphens; the extension stays the same.'),
            ])
            ->action(function (array $data, FileUpload $component): void {
                $files = static::files($component);
                $key = $data['file'] ?? array_key_first($files);

                if (! array_key_exists((string) $key, $files)) {
                    Notification::make()->danger()->title('That file is no longer attached here')->send();

                    return;
                }

                try {
                    $fileName = $component instanceof SpatieMediaLibraryFileUpload
                        ? static::renameMedia($component, $key, $data['name'])
                        : static::renameStoredFile($component, $key, $data['name']);
                } catch (FileNotFoundException $exception) {
                    Notification::make()->danger()->title('The file could not be renamed')->body($exception->getMessage())->send();

                    return;
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()->danger()->title('The file could not be renamed')->body('Nothing was changed. The error has been logged for the site administrator.')->send();

                    return;
                }

                Notification::make()->success()->title('File renamed')->body("Saved as {$fileName}.")->send();
            });
    }

    /**
     * Saved files only, keyed like the field state: media uuids, or the stored path for path fields.
     * New uploads are TemporaryUploadedFile objects and are left out.
     *
     * @return array<string, string>
     */
    protected static function storedState(FileUpload $component): array
    {
        return array_filter((array) $component->getRawState(), fn (mixed $value): bool => is_string($value) && filled($value));
    }

    /**
     * Checked on every render, so media fields only look at the state; the owner check runs when the action opens.
     */
    protected static function hasRenameableFiles(FileUpload $component): bool
    {
        if ($component instanceof SpatieMediaLibraryFileUpload) {
            return $component->getRecord() !== null && static::storedState($component) !== [];
        }

        return static::files($component) !== [];
    }

    /**
     * @return array<string, string> state key => current file name
     */
    protected static function files(FileUpload $component): array
    {
        if ($component instanceof SpatieMediaLibraryFileUpload) {
            return static::ownedMedia($component)->pluck('file_name', 'uuid')->all();
        }

        return array_map(basename(...), array_filter(static::storedState($component), fn (string $path): bool => static::belongsToField($component, $path)));
    }

    /**
     * Only media the edited record owns, in the field's collection, can be renamed from the field.
     *
     * @return Collection<int, Media>
     */
    protected static function ownedMedia(SpatieMediaLibraryFileUpload $component): Collection
    {
        $record = $component->getRecord();
        $uuids = array_keys(static::storedState($component));

        if ($record === null || $uuids === []) {
            return new Collection;
        }

        return Media::query()
            ->where('model_type', $record->getMorphClass())
            ->where('model_id', $record->getKey())
            ->where('collection_name', $component->getCollection() ?? 'default')
            ->whereIn('uuid', $uuids)
            ->get()
            ->sortBy(fn (Media $media): int => (int) array_search($media->uuid, $uuids, true))
            ->values();
    }

    /**
     * A path field may only rename files in its own upload folder.
     */
    protected static function belongsToField(FileUpload $component, string $path): bool
    {
        $directory = trim((string) $component->getDirectory(), '/');

        return (Str::contains($path, '/') ? Str::beforeLast($path, '/') : '') === $directory;
    }

    protected static function renameMedia(SpatieMediaLibraryFileUpload $component, string $uuid, string $name): string
    {
        $media = static::ownedMedia($component)->firstWhere('uuid', $uuid);

        return app(MediaFileRenamer::class)->rename($media, $name)->file_name;
    }

    protected static function renameStoredFile(FileUpload $component, string $key, string $name): string
    {
        $from = static::storedState($component)[$key];
        $to = app(StoredFileRenamer::class)->rename($component->getDiskName(), $from, $name);

        $livewire = $component->getLivewire();
        $formStatePath = $component->getRootContainer()->getStatePath();

        if (filled($formStatePath)) {
            data_set($livewire, $formStatePath, StoredFileRenamer::replaceIn(data_get($livewire, $formStatePath), $from, $to));
        }

        $component->rawState([...(array) $component->getRawState(), $key => $to]);

        return basename($to);
    }
}
