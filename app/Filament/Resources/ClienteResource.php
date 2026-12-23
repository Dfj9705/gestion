<?php

namespace App\Filament\Resources;

use App\FormCliente;
use App\Models\Cliente;
use Filament\Forms\Form;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;

class ClienteResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'clientes';

    protected static ?string $model = Cliente::class;

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'Clientes';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function form(Form $form): Form
    {
        return $form->schema(FormCliente::campos(true));
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([C::make('nombre')->searchable(), C::make('nit')->searchable(), C::make('direccion')])->headerActions([CreateAction::make()->visible(fn () => static::canCreate())->createAnother(false)])->actions([EditAction::make()->visible(fn ($record) => static::canEdit($record)), ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [VentaManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListaCliente::route('/'), 'view' => VerCliente::route('/{record}')];
    }
}
