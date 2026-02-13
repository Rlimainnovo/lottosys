<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Controller;

class ComercialController extends Controller
{
    /**
     * Tela principal (menu_comercial)
     */
    public function menu()
    {
        return view('comercial.menu_comercial', [
            'cmMenu'   => config('comercial_menu'),
            'cmActive' => null, // deixa o nav decidir, se quiser
        ]);
    }

}
