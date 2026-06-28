<?php
namespace App\Filament\Resources\TvResource\Pages;
use App\Filament\Resources\TvResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTvs extends ListRecords
{
    protected static string $resource = TvResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
