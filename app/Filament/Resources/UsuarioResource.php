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
            Select::make('roles_asignados')->label('Roles')->multiple()->searchable()->preload()
                ->options(fn () => Role::where('guard_name', 'web')->pluck('name', 'id'))->minItems(1)->required()->disabled(fn (?User $record) => $record?->id === auth()->id()),
            Toggle::make('activo')->default(true)->disabled(fn (?User $record) => $record?->id === auth()->id()),
            TextInput::make('password')->label('Contraseña')->password()->autocomplete('new-password')->minLength(12)->maxLength(72)->confirmed()->required(fn ($operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->helperText('Mínimo 12 caracteres. Al editar deja ambos campos vacíos para conservarla.'),
            TextInput::make('password_confirmation')->label('Confirmar contraseña')->password()->autocomplete('new-password')->dehydrated(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->label('Nombre')->searchable(), TextColumn::make('email')->label('Correo')->searchable(), TextColumn::make('roles.name')->label('Roles')->badge(), IconColumn::make('activo')->boolean()])
            ->filters([SelectFilter::make('roles')->label('Roles')->relationship('roles', 'name')->multiple()])
            ->headerActions([CreateAction::make()->using(function ($data) {
                abort_unless(static::canCreate(), 403);

                return DB::transaction(function () use ($data) {
                    $user = User::create(collect($data)->except('roles_asignados')->all());
                    $user->syncRoles(self::rolesSeleccionados($data));

                    return $user;
                });
            })])
            ->actions([EditAction::make()->mutateRecordDataUsing(function (array $data, User $record) {
                $data['roles_asignados'] = $record->roles->modelKeys();

                return $data;
            })->using(function (User $record, array $data) {
                return DB::transaction(function () use ($record, $data) {
                    $actor = User::lockForUpdate()->findOrFail(auth()->id());
                    abort_unless($actor->permite('usuarios.editar'), 403);
                    $record = User::lockForUpdate()->findOrFail($record->id);
                    $cambio = false;
                    if ($actor->is($record)) {
                        unset($data['activo']);
                    } else {
                        $roles = self::rolesSeleccionados($data);
                        $cambio = ! $record->hasExactRoles($roles);
                        if ($cambio) {
                            $record->syncRoles($roles);
                        }
                    }
                    unset($data['roles_asignados']);
                    $record->fill($data);
                    if ($cambio || $record->isDirty(['password', 'activo'])) {
                        $record->setRememberToken(null);
                        DB::table('sessions')->where('user_id', $record->id)->delete();
                    }
                    $record->save();

                    return $record;
                });
            })]);
    }

    private static function rolesSeleccionados(array $data)
    {
        $ids = array_unique($data['roles_asignados'] ?? []);
        $roles = Role::where('guard_name', 'web')->whereKey($ids)->lockForUpdate()->get();
        abort_unless($roles->isNotEmpty() && count($ids) === $roles->count(), 422);

        return $roles;
    }

    public static function getPages(): array
    {
        return ['index' => ListaUsuario::route('/')];
    }
}
