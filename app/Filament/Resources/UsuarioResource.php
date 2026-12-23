<?php

namespace App\Filament\Resources;

use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class UsuarioResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'usuarios';

    protected static ?string $model = User::class;

    protected static ?string $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'Usuarios';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->label('Nombre')->required()->maxLength(120),
            TextInput::make('email')->label('Correo')->email()->unique(ignoreRecord: true)->required()->maxLength(190),
            Select::make('role_id')->label('Rol')->options(fn () => Role::pluck('nombre', 'id'))->required()->disabled(fn (?User $record) => $record?->id === auth()->id()),
            Toggle::make('activo')->default(true)->disabled(fn (?User $record) => $record?->id === auth()->id()),
            TextInput::make('password')->label('Contraseña')->password()->autocomplete('new-password')->minLength(12)->maxLength(72)->confirmed()->required(fn ($operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->helperText('Mínimo 12 caracteres. Al editar deja ambos campos vacíos para conservarla.'),
            TextInput::make('password_confirmation')->label('Confirmar contraseña')->password()->autocomplete('new-password')->dehydrated(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Nombre')->searchable(), TextColumn::make('email')->label('Correo')->searchable(), TextColumn::make('role.nombre')->label('Rol')->badge(), IconColumn::make('activo')->boolean()])
            ->filters([SelectFilter::make('role_id')->label('Rol')->options(fn () => Role::pluck('nombre', 'id'))])
            ->headerActions([CreateAction::make()->using(function ($data) {
                abort_unless(static::canCreate(), 403);

                return User::create($data);
            })])
            ->actions([EditAction::make()->using(function (User $record, array $data) {
                return DB::transaction(function () use ($record, $data) {
                    $actor = User::lockForUpdate()->findOrFail(auth()->id());
                    abort_unless($actor->permite('usuarios.editar'), 403);
                    if ($actor->is($record)) {
                        unset($data['activo'],$data['role_id']);
                    }
                    $record->fill($data);
                    if ($record->isDirty(['password', 'activo', 'role_id'])) {
                        $record->setRememberToken(null);
                        DB::table('sessions')->where('user_id', $record->id)->delete();
                    }
                    $record->save();

                    return $record;
                });
            })]);
    }

    public static function getPages(): array
    {
        return ['index' => ListaUsuario::route('/')];
    }
}
