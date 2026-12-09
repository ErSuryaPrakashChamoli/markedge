<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Media\MediaFileRenamer;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * The file is renamed first (original and conversions on disk), so a missing file stops the save
     * before any other change is written.
     *
     * @param  Media  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $fileName = Arr::pull($data, 'file_name');

        if (filled($fileName)) {
            try {
                app(MediaFileRenamer::class)->rename($record, $fileName);
            } catch (FileNotFoundException $exception) {
                Notification::make()->danger()->title('The file could not be renamed')->body($exception->getMessage())->send();

                $this->halt();
            }
        }

        return parent::handleRecordUpdate($record, $data);
    }
}
