<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ComercialDashboardController extends Controller
{
    /**
     * Lista um dashboard específico do Comercial baseado em slug.
     *
     * Ex: /comercial/dashboards/vendas-geral
     */
    public function show(Request $request, string $slug = 'vendas-geral')
    {
        $allDashboards = config('powerbi.comercial', []);

        if (empty($allDashboards)) {
            abort(404, 'Nenhum dashboard configurado.');
        }

        if (! array_key_exists($slug, $allDashboards)) {
            abort(404, 'Dashboard não encontrado.');
        }

        $dashboard = $allDashboards[$slug];

        // Pega a URL do .env a partir do nome da env configurada
        $envKey = $dashboard['env'] ?? null;
        $powerBiUrl = $envKey ? env($envKey) : null;

        return view('comercial.powerbi_dashboard', [
            'currentSlug'  => $slug,
            'dashboards'   => $allDashboards,
            'dashboard'    => $dashboard,
            'powerBiUrl'   => $powerBiUrl,
        ]);
    }
}
