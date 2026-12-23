<?php

namespace App\Filament\Resources;

use App\Models\Role;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RolResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'roles';

    protected static ?string $model = Role::class;

    protected static ?string $slug = 'roles';

    protected static ?string $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $modelLabel = 'rol';

    protected static ?string $navigationLabel = 'Roles y permisos';

    protected static ?string $pluralModelLabel = 'Roles y permisos';

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->permite('roles.editar') && ! $record->administrador && ! $record->usuarios()->exists();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('nombre')->required()->maxLength(80)->unique(ignoreRecord: true)->columnSpanFull(),
            CheckboxList::make('permisos')->label('Permisos')->options(Role::PERMISOS)->columns(2)->columnSpanFull()->required()->bulkToggleable()->helperText('Cada acción incluye la consulta de su módulo. Solo el administrador gestiona usuarios y roles.')->afterStateHydrated(fn ($component, $state) => $component->state($state ?? [])),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('nombre')->searchable(), TextColumn::make('usuarios_count')->counts('usuarios')->label('Usuarios'), TextColumn::make('alcance')->label('Permisos')->getStateUsing(fn (Role $record) => $record->administrador ? 'Acceso total' : count($record->permisos))])
            ->headerActions([CreateAction::make()->using(function ($data) {
                abort_unless(static::canCreate(), 403);

                return Role::create($data);
            })])
            ->actions([EditAction::make()->visible(fn (Role $record) => ! $record->administrador)->using(function (Role $record, array $data) {
                abort_unless(static::canEdit($record) && ! $record->administrador, 403);
                $record->update($data);

                return $record;
            }), DeleteAction::make()->authorize(fn (Role $record) => auth()->user()->permite('roles.editar') && ! $record->administrador && ! $record->usuarios()->exists())]);
    }

    public static function getPages(): array
    {
        return ['index' => ListaRol::route('/')];
    }
}
