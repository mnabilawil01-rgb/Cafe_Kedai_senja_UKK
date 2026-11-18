<?php

namespace App\Filament\Resources\Reseps\Pages;

use App\Filament\Resources\Reseps\ResepResource;
use App\Services\ImportDataAwal;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\Pages\ListRecords;

class ListReseps extends ListRecords
{
    protected static string $resource = ResepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),

            Action::make('imporCsv')
                ->label('Impor CSV Resep')
                ->visible(fn () => auth()->user()?->role === 'manajer')
                ->modalHeading('Impor CSV Resep')
                ->modalSubmitActionLabel('Impor')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Drag & drop file resep.csv, atau pilih file')
                        ->required()
                        ->disk('local')
                        ->directory('impor')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                ])
                ->action(fn (array $data) => ImportDataAwal::jalankan('resep', $data['berkas'])),
        ];
    }
}