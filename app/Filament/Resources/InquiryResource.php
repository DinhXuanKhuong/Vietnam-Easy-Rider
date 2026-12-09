<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InquiryResource\Pages\ListInquiries;
use App\Models\Inquiry;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('public_reference')->label('Ref')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->dateTime(),
                TextColumn::make('service')->badge(),
                TextColumn::make('locale')->label('Language'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('message')->wrap(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInquiries::route('/')];
    }
}
