<?php
namespace App\Filament\Resources;
use App\Filament\Resources\TvResource\Pages;
use App\Models\Tv;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TvResource extends Resource
{
    protected static ?string $model = Tv::class;
    protected static ?string $navigationIcon = 'heroicon-o-tv';
    protected static ?string $navigationLabel = 'TV';
    protected static ?string $pluralLabel = 'TV';
    protected static ?string $slug = 'tv';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(50),
                Forms\Components\Select::make('status')
                    ->options(['available' => 'Available', 'occupied' => 'Occupied', 'maintenance' => 'Maintenance'])
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors(['success' => 'available', 'danger' => 'occupied', 'warning' => 'maintenance']),
                Tables\Columns\TextColumn::make('created_at')->dateTime(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTvs::route('/'),
            'create' => Pages\CreateTv::route('/create'),
            'edit' => Pages\EditTv::route('/{record}/edit'),
        ];
    }
}
