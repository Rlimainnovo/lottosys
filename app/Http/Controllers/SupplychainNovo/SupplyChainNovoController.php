<?php

namespace App\Http\Controllers\SupplychainNovo;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupplyChainNovoController extends Controller
{

    public function index()
    {
        // Aqui você pode preparar dados iniciais do dashboard novo quando quiser.
        return view('supplychain_novo.index');
    }

}
