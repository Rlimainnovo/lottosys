<?php

namespace App\Http\Controllers\Estoque;

use App\Http\Controllers\Controller;

class EstoqueController extends Controller
{
    /**
     * Tela principal do módulo Estoque
     */
    public function menu()
    {
        return view('estoque.menu_estoque');
    }
}
