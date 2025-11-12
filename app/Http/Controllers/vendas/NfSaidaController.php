<?php

namespace App\Http\Controllers\vendas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class NfSaidaController extends Controller
{

    public function index()
    {
        return view('nfe_saida.nfe_saida');
    }

    public function newNfsaida(): View
    {

        return view('nfe_saida.add_nfe_saida');
    }

    public function createPedidos(Request $request)
    {

        try {

            $pedidos = [
                'ped_dt_entrada' => $request->validationDt_entrada,
                'ped_dt_saida' => $request->validationDt_saida,
                'ped_dt_prevista' => $request->validationDt_prevista,
                'ped_tipo_pedido' => $request->validationTipo_pedido,
                'ped_status' => 'aberto',
                'ped_natureza_ope' => $request->validationN_ope,
                'ped_vendedor_id' => 0,
                'ped_produtos_id' => 25,
                'ped_calculos_pedido_id' => 0,
                'ped_pagamento_id' => 0,
                'ped_transporte_id' => 0,
                'ped_observacoes' => $request->validationObs_,
                'ped_observacoes_internas' => $request->validationObs__,
                'ped_destinatario_id' => 100,
            ];

            $pedido_Save = Pedidos_Saida::create($pedidos);

            //dd($fornecedor_Save);
            //$lastFornecedorId = $fornecedor_Save->id;

            return redirect()->route('pedidos');
        } catch (\Exception $e) {
            return redirect()->route('pedidos');
        }
    }
    //
}
