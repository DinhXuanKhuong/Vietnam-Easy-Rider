<?php

namespace App\Filament\Resources\MediaResource\Pages;

use App\Enums\Locale;
use App\Filament\Resources\MediaResource;
use App\Models\Media;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Media $media */
        $media = $this->getRecord();

        foreach (Locale::cases() as $locale) {
            $data['alt_'.$locale->value] = $media->altText($locale);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Media $record */
        DB::transaction(function () use ($record, $data): void {
            Media::query()->lockForUpdate()->findOrFail($record->id);

            foreach (Locale::cases() as $locale) {
                $alt = trim(strip_tags($data['alt_'.$locale->value] ?? ''));
                if ($alt === '') {
                    $record->translations()->where('locale', $locale->value)->delete();
                } else {
                    $record->translations()->updateOrCreate(['locale' => $locale->value], ['alt_text' => $alt]);
                }
            }
        });

        return $record;
    }
}
