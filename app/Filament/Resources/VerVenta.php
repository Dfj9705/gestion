<?php

namespace App\Filament\Resources;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class VerVenta extends ViewRecord
{
    protected static string $resource = VentaResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([TextEntry::make('id'), TextEntry::make('created_at')->dateTime()->label('Fecha'), TextEntry::make('cliente.nombre')->label('Cliente'), TextEntry::make('total')->money('GTQ', 100), TextEntry::make('saldo')->money('GTQ', 100), TextEntry::make('estado_fel')->label('Estado'), TextEntry::make('uuid')->copyable(), TextEntry::make('fel_referencia')->label('Referencia Tekra'), TextEntry::make('anulacion.motivo')->label('Último motivo de anulación')->visible(fn ($record) => filled($record->anulacion)), TextEntry::make('anulacion.estado')->label('Solicitud')->visible(fn ($record) => filled($record->anulacion)), TextEntry::make('anulacion.usuario.name')->label('Solicitada por')->visible(fn ($record) => filled($record->anulacion)), TextEntry::make('anulacion.confirmada_at')->label('Anulación confirmada')->dateTime()->visible(fn ($record) => filled($record->anulacion?->confirmada_at)),
            TextEntry::make('pdf_anulacion')->label('Anulación')->state('Ver PDF de anulación')->color('primary')->url(fn ($record) => url("anulacion/$record->id/pdf"))->openUrlInNewTab()->visible(fn ($record) => filled($record->anulacion?->respuesta)),
            TextEntry::make('acuse')->label('Tekra')->state('Descargar XML de anulación')->color('primary')->url(fn ($record) => url("anulacion/$record->id/xml"))->visible(fn ($record) => filled($record->anulacion?->respuesta)),
            TextEntry::make('fel_aviso')->label('Aviso')->visible(fn ($record) => filled($record->fel_aviso)),
            TextEntry::make('aviso_receptor')->label('Receptor de la factura')->color('warning')->columnSpanFull()->visible(fn ($record) => filled($record->aviso_receptor)), TextEntry::make('personalizada')->label('Factura PDF')->state('Ver factura')->color('primary')->url(fn ($record) => url("factura/$record->id"))->openUrlInNewTab()->visible(fn ($record) => filled($record->uuid) && filled($record->xml)),
            TextEntry::make('termica')->label('Factura térmica')->state('Imprimir 80 mm')->url(fn ($record) => url("factura/$record->id/termica"))->openUrlInNewTab()->visible(fn ($record) => filled($record->uuid) && filled($record->xml)),
            TextEntry::make('descargaPdf')->label('Original de Tekra')->state('Descargar PDF')->color('primary')->url(fn ($record) => url("pdf/$record->id"))->visible(fn ($record) => $record->fel_pdf && $record->uuid),
            TextEntry::make('descargaXml')->label('Documento XML')->state('Descargar XML certificado')->color('primary')->url(fn ($record) => url("xml/$record->id"))->visible(fn ($record) => filled($record->uuid))]);
    }
}
