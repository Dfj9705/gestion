<?php

namespace App\Filament;

use App\Filament\Resources\ConPermisos;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

abstract class Catalogo extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'productos';

    protected static ?string $navigationGroup = 'Inventario';

    protected static ?string $navigationParentItem = 'Productos';

    public static function selector(string $key, string $title, string $model): Select
    {
        $field = Select::make($key.'_id')->label($title)->relationship($key, 'nombre')->searchable()->preload()->placeholder('Sin asignar');
        if (auth()->user()?->permite('productos.crear')) {
            $field->createOptionForm([TextInput::make('nombre')->required()->maxLength(100)->unique($model, 'nombre')])
                ->createOptionUsing(function (array $data) use ($model) {
                    abort_unless(auth()->user()->permite('productos.crear'), 403);

                    return $model::create($data)->getKey();
                });
        }

        return $field;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([TextInput::make('nombre')->required()->maxLength(100)->unique(ignoreRecord: true)->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('nombre')->columns([TextColumn::make('nombre')->searchable()->sortable(), TextColumn::make('productos_count')->label('Productos')->counts('productos')->sortable()])
            ->headerActions([CreateAction::make()->visible(fn () => static::canCreate())])
            ->actions([EditAction::make()->visible(fn ($record) => static::canEdit($record))]);
    }
}
