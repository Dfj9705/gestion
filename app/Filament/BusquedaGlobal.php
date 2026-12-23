<?php

namespace App\Filament;

use Filament\Facades\Filament;
use Filament\GlobalSearch\DefaultGlobalSearchProvider;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Illuminate\Support\Str;

class BusquedaGlobal extends DefaultGlobalSearchProvider
{
    public function getResults(string $query): ?GlobalSearchResults
    {
        $query = trim($query);
        $resultados = GlobalSearchResults::make();
        if ($query === '') {
            return $resultados;
        }

        $recursos = [];
        foreach (Filament::getResources() as $resource) {
            if (! $resource::canAccess()) {
                continue;
            }

            $nombre = $resource::getPluralModelLabel();
            if (Str::contains(Str::ascii($nombre), Str::ascii($query), ignoreCase: true)) {
                $recursos[] = new GlobalSearchResult($nombre, $resource::getUrl('index'));
            }
        }

        if ($recursos) {
            $resultados->category('Recursos', $recursos);
        }

        foreach (parent::getResults($query)->getCategories() as $nombre => $grupo) {
            $resultados->category($nombre, $grupo);
        }

        return $resultados;
    }
}
