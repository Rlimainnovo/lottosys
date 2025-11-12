<?php

namespace App\Http\Controllers\vendas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use App\Models\Propostas;


class PropostaController extends Controller
{
    public function index()
    {

        //dd('teste');

        return view('propostas.propostas');
    }

    public function newProposta(): View
    {
        return view('propostas.add-proposta');
    }

    public function createProposta(Request $request)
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

    public function editPedidos($id) {}

    public function updateStatus(Request $request, $id)
    {


        try {

            //Pedidos_Saida::where('id', $id)->update(['ped_status' => 'aprovado']);
            $pedido = Pedidos_Saida::findOrFail($id);
            $novoStatus = $request->status;

            $pedido->ped_status = $novoStatus;
            $pedido->save();

            return response()->json(['success' => true, 'message' => 'Pedido aprovado com sucesso!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Erro ao Aprovar Pedido.'], 500);
        }

        //dd($request->status);

    }

    //public function deleteFornecedores($id) {}

    //public function deleteFornecedoresConfirm(Request $request, $id) {}

    public function historicoPedidos($id) {}
}
