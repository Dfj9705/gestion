<?php

namespace App\Filament\Resources;

use App\Filament\Catalogo;
use App\Libro;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Tipo;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select as S;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput as T;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductoResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'productos';

    protected static ?string $model = Producto::class;

    protected static ?string $modelLabel = 'producto';

    protected static ?string $pluralModelLabel = 'Productos';

    protected static ?string $navigationGroup = 'Inventario';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Productos';

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    public static function form(Form $form): Form
    {
        return $form->schema([T::make('sku')->required()->maxLength(50)->unique(ignoreRecord: true), T::make('nombre')->required()->maxLength(120), Catalogo::selector('tipo', 'Tipo', Tipo::class), Catalogo::selector('categoria', 'Categoría', Categoria::class), Catalogo::selector('marca', 'Marca', Marca::class), T::make('precio')->label('Precio con IVA (Q)')->numeric()->step(.01)->minValue(0)->maxValue(9999999)->minValue(.01)->required()->formatStateUsing(fn ($state) => $state / 100)->dehydrateStateUsing(fn ($state) => Libro::q($state)), T::make('stock_minimo')->label('Existencia mínima')->default(5)->integer()->minValue(0)->maxValue(1000000000)->required()->helperText('El panel avisa cuando el stock llega a este nivel o queda por debajo.'),
            FileUpload::make('imagen')->label('Imagen del producto')->disk('fotos')->visibility('private')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)->imageResizeMode('contain')->imageResizeTargetWidth('1000')->imageResizeTargetHeight('1000')->imageResizeUpscale(false)->imagePreviewHeight('145')->helperText('JPG, PNG o WebP · Máximo 4 MB. Se muestra en el POS.'),
            T::make('imagen_alt')->label('Texto alternativo de la imagen')->maxLength(150),
            Section::make('Tienda en línea')->description('Datos para el catálogo futuro. No afectan al POS ni publican el producto.')->collapsible()->collapsed()->columns(2)->schema([
                Toggle::make('visible_web')->label('Disponible para la tienda')->default(false),
                Toggle::make('destacado')->label('Producto destacado')->default(false),
                T::make('slug')->label('Identificador de URL')->placeholder('ejemplo-de-producto')->maxLength(150)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)->helperText('Solo minúsculas, números y guiones.'),
                T::make('precio_web')->label('Precio en línea (Q)')->numeric()->step(0.01)->minValue(0.01)->maxValue(9999999)->formatStateUsing(fn ($state) => filled($state) ? $state / 100 : null)->dehydrateStateUsing(fn ($state) => filled($state) ? Libro::q($state) : null)->helperText('Vacío para usar el precio habitual.'),
                T::make('peso_gramos')->label('Peso para envío (g)')->integer()->minValue(0)->maxValue(1000000000),
                T::make('resumen')->label('Descripción corta')->maxLength(250),
                Textarea::make('descripcion_web')->label('Descripción completa')->rows(5)->maxLength(12000)->columnSpanFull(),
            ])]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([ImageColumn::make('imagen')->disk('fotos')->visibility('private')->label('Foto')->square(), C::make('sku')->searchable(), C::make('nombre')->searchable(), C::make('tipo.nombre')->label('Tipo')->placeholder('Sin asignar')->searchable()->toggleable(), C::make('categoria.nombre')->label('Categoría')->placeholder('Sin asignar')->searchable()->toggleable(), C::make('marca.nombre')->label('Marca')->placeholder('Sin asignar')->searchable()->toggleable(), C::make('stock'), C::make('stock_minimo')->label('Mínimo'), C::make('precio')->money('GTQ', 100), C::make('valor')->money('GTQ', 100)])->filters([SelectFilter::make('tipo_id')->label('Tipo')->relationship('tipo', 'nombre')->searchable()->preload(), SelectFilter::make('categoria_id')->label('Categoría')->relationship('categoria', 'nombre')->searchable()->preload(), SelectFilter::make('marca_id')->label('Marca')->relationship('marca', 'nombre')->searchable()->preload(), Filter::make('sin_clasificar')->label('Clasificación incompleta')->query(fn ($query) => $query->where(fn ($q) => $q->whereNull('tipo_id')->orWhereNull('categoria_id')->orWhereNull('marca_id'))), Filter::make('bajo')->label('Inventario bajo')->query(fn ($query) => $query->whereColumn('stock', '<=', 'stock_minimo'))])->headerActions([CreateAction::make()->visible(fn () => static::canCreate())->createAnother(false)])->actions([Action::make('kardex')->visible(fn () => auth()->user()->permite('productos.mover'))->label('Mover stock')->form([S::make('tipo')->options(['200' => 'Compra a crédito', '100' => 'Compra en caja', '410' => 'Sobrante', '510' => 'Salida por faltante'])->live()->required(), T::make('cantidad')->integer()->minValue(1)->maxValue(100000)->default(1)->required(), T::make('costo')->label('Costo unitario sin IVA (Q)')->numeric()->step(.01)->minValue(0)->maxValue(9999999)->required()->visible(fn ($get) => $get('tipo') != '510'), T::make('motivo')->required()->maxLength(100)])->action(fn ($record, $data) => Libro::mover($record->id, ($data['tipo'] == '510' ? -1 : 1) * $data['cantidad'], $data['motivo'], $data['costo'] ?? null, $data['tipo'])), EditAction::make()->visible(fn ($record) => static::canEdit($record)), ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [MovimientoManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListaProducto::route('/'), 'view' => VerProducto::route('/{record}')];
    }
}
