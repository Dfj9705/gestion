<?php

namespace App\Filament\Resources;

use App\Libro;
use App\Models\Cuenta;
use App\Models\Partida;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater as R;
use Filament\Forms\Components\Select as S;
use Filament\Forms\Components\TextInput as T;
use Filament\Forms\Form;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;

class PartidaResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'partidas';

    protected static ?string $model = Partida::class;

    protected static ?string $modelLabel = 'partida';

    protected static ?string $pluralModelLabel = 'Partidas';

    protected static ?string $navigationGroup = 'Contabilidad';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    public static function form(Form $form): Form
    {
        return $form->schema([DatePicker::make('fecha')->default(today())->maxDate(today())->required(), T::make('concepto')->maxLength(180)->required(), R::make('lineas')->label('Apuntes')->defaultItems(2)->minItems(2)->schema([S::make('codigo')->label('Cuenta')->options(fn () => Cuenta::get()->mapWithKeys(fn ($c) => [$c->codigo => "$c->codigo · $c->nombre"]))->searchable()->required(), T::make('debe')->numeric()->step(.01)->minValue(0)->maxValue(9999999)->default(0)->required(), T::make('haber')->numeric()->step(.01)->minValue(0)->maxValue(9999999)->default(0)->required()])->columns(3)->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([C::make('id'), C::make('fecha'), C::make('concepto')->searchable(), C::make('usuario')])->headerActions([CreateAction::make()->visible(fn () => static::canCreate())->createAnother(false)->using(function (array $data) {
            $l = [];
            foreach ($data['lineas'] as $i) {
                $d = Libro::q($i['debe']);
                $h = Libro::q($i['haber']);
                Libro::validar(($d > 0) !== ($h > 0), 'Usa debe o haber por renglón.');
                $l[] = [$i['codigo'], $d - $h];
            }

            return Libro::asiento($data['concepto'], $l, $data['fecha']);
        })])->actions([ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ApunteManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListaPartida::route('/'), 'view' => VerPartida::route('/{record}')];
    }
}
