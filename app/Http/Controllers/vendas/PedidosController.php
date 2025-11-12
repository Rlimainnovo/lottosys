<?php

namespace App\Http\Controllers\vendas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use App\Models\Pedidos_Saida;
use App\Models\Fornecedores;
use App\Models\EtapaPedidos;
use App\Models\TipoPedidos;
use App\Models\Natureza_operacao;
use App\Models\Produto;
use App\Models\PedidosSaida_Detalhe;
use App\Models\Lancamento_Estoque;



class PedidosController extends Controller
{
    public function index()
    {
        $pedidos = DB::table('pedido_saida')
            ->join('etapa_pedidos', 'etapa_pedidos.id', '=', 'pedido_saida.ped_etapa_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->select(
                'pedido_saida.*',
                'etapa_pedidos.descricao',
                'fornecedor.nome as nome_cliente'
            )->get();

        $pedidos_aberto = DB::table('pedido_saida')
            ->join('etapa_pedidos', 'etapa_pedidos.id', '=', 'pedido_saida.ped_etapa_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->select(
                'pedido_saida.*',
                'etapa_pedidos.descricao',
                'fornecedor.nome as nome_cliente'
            )->where('pedido_saida.ped_etapa_id', '1')->get();

        $pedidos_aprovado = DB::table('pedido_saida')
            ->join('etapa_pedidos', 'etapa_pedidos.id', '=', 'pedido_saida.ped_etapa_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->select(
                'pedido_saida.*',
                'etapa_pedidos.descricao',
                'fornecedor.nome as nome_cliente'
            )->where('pedido_saida.ped_etapa_id', '2')->get();


        $pedidos_prep_envio = DB::table('pedido_saida')
            ->join('etapa_pedidos', 'etapa_pedidos.id', '=', 'pedido_saida.ped_etapa_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->select(
                'pedido_saida.*',
                'etapa_pedidos.descricao',
                'fornecedor.nome as nome_cliente'
            )->where('pedido_saida.ped_etapa_id', '3')->get();

        //dd($pedidos_aberto);


        return view('pedidos.pedidos',  ['pedidos' => $pedidos, 'pedidos_aberto' => $pedidos_aberto, 'pedidos_aprovado' => $pedidos_aprovado, 'pedidos_prep_env' => $pedidos_prep_envio]);
    }

    public function newPedidos(): View
    {
        $pedidos = optional(DB::table('pedido_saida')->orderBy('id', 'desc')->first());

        $lastPedId = $pedidos->id;
        $novo_pedi = $lastPedId + 1;

        $fornecedores = DB::table('fornecedor')->get();

        $etapa_pedidos = DB::table('etapa_pedidos')->get();
        $tipo_pedidos = DB::table('tipo_pedidos')->get();
        $natureza_operacao = DB::table('natureza_operacao')->get();

        $produtos = DB::table('produtos')->where('produtos.id_tipo_item', '8')->get();

        return view('pedidos.add-pedidos', ['produtos' => $produtos, 'dest' => $fornecedores, 'venda' => $novo_pedi, 'etapa_pedidos' => $etapa_pedidos, 'tipo_pedidos' => $tipo_pedidos, 'natureza_operacao' => $natureza_operacao]);
    }

    public function createPedidos(Request $request)
    {

        //dd($request);

        try {

            $pedidos = [
                'ped_dt_entrada' => $request->validationDt_entrada,
                'ped_dt_saida' => $request->validationDt_saida,
                'ped_dt_prevista' => $request->validationDt_prevista,
                'ped_tipo_pedido_id' => $request->validationTipo_pedido,
                'ped_etapa_id' => $request->validationEtapa_pedido,
                'ped_natureza_ope' => $request->validationNoper,
                'ped_vendedor_id' => 0,
                'ped_calculos_pedido_id' => 0,
                'ped_pagamento_id' => 0,
                'ped_transporte_id' => 0,
                'ped_observacoes' => $request->validationObs_,
                'ped_observacoes_internas' => $request->validationObs__,
                'ped_destinatario_id' => $request->validationDest,
            ];


            $pedido_Save = Pedidos_Saida::create($pedidos);
            $lastPedId = $pedido_Save->id;

            $validationprodutos = ["prod" => $request->validationprodutos];
            $validationQuant = ["q" => $request->validationQuant];
            $validationVlr_uni = ["v" => $request->validationVlr_uni];

            $result = array_merge_recursive($validationprodutos, $validationQuant, $validationVlr_uni);

            for ($i = 0; $i < count($result); ++$i) {

                $produtos = $result["prod"][$i];
                $qu = $result["q"][$i];
                $vr = $result["v"][$i];

                $pedidos_saida = [

                    'det_pedido_id' => $lastPedId,
                    'det_produto_id' => $produtos,
                    'det_quantidade' => $qu,
                    'det_valor_uni' => $vr,
                ];

                $pedido_Save = PedidosSaida_Detalhe::create($pedidos_saida);
            }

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

            //dd($novoStatus);

            $pedido->ped_etapa_id = $novoStatus;
            $pedido->save();

            return response()->json(['success' => true, 'message' => 'Pedido aprovado com sucesso!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Erro ao Aprovar Pedido.'], 500);
        }

        //dd($request->status);

    }

    public function historicoPedidos($id) {}

    public function verificaDadosProd(Request $request)
    {

        $item_produto = $request->input('item_produto');
        $produtos = DB::table('produtos')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->join('tipo_produtos', 'tipo_produtos.id', '=', 'produtos.id_tipo_produto')
            ->join('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->join('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->select('produtos.*', 'unidade_medidas.sigla as unidade_sigla', 'tipo_produtos.descricao as tipo_descricao', 'tipo_item.descricao as tipo_item_descricao', 'origem_tributo.descricao as origem')
            ->where('produtos.id', "=", $item_produto)->first();

        //$produtos = DB::table('produtos')->where('id',"=",$item_produto)->first();
        //dd($produtos);
        return response()->json($produtos);
    }

    public function visualizarPedidos($id)
    {
        $pedidos = DB::table('pedido_saida')
            ->join('etapa_pedidos', 'etapa_pedidos.id', '=', 'pedido_saida.ped_etapa_id')
            ->join('tipo_pedidos', 'tipo_pedidos.id', '=', 'pedido_saida.ped_tipo_pedido_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->select(
                'pedido_saida.*',
                'etapa_pedidos.descricao',
                'tipo_pedidos.descricao as tipo_pedidos_desc',
                'fornecedor.nome as nome_cliente'
            )->where('pedido_saida.id', "=", $id)->first();



        $pedidos_detalhes = DB::table('pedido_saida_detalhes')
            ->join('pedido_saida', 'pedido_saida.id', '=', 'pedido_saida_detalhes.det_pedido_id')
            ->join('produtos', 'produtos.id', '=', 'pedido_saida_detalhes.det_produto_id')
            ->select(
                'produtos.nome',
                'produtos.codigo_sku',
                'pedido_saida_detalhes.*',
                'pedido_saida.ped_etapa_id'
                
            )
            ->where('pedido_saida_detalhes.det_pedido_id', "=", $id)
            ->get();

        //dd($pedidos_detalhes);

        return view('pedidos.visualizar-pedidos', ['p_visu' => $pedidos, 'pedidos_detalhes' => $pedidos_detalhes]);
    }


    public function verificaEstoque(Request $request)
    {
        $produtoId = $request->input('produtoId');

        $lanc = DB::table('lancamento_estoque')->where('lancamento_estoque.lanc_produto_id', "=", $produtoId)->get();
        
        return response()->json($lanc);
    }

    public function abrirOS($id)
    {

        $pedidos_os = DB::table('pedido_saida')
            ->join('tipo_pedidos', 'tipo_pedidos.id', '=', 'pedido_saida.ped_tipo_pedido_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->join('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->select(
                'pedido_saida.*',
                'tipo_pedidos.descricao as tipo_pedidos_desc',
                'fornecedor.nome as nome_cli',
                'endereco.endereco as rua',
                'endereco.numero as num',
                'endereco.bairro as bairro',
                'endereco.cep as cep',
                'endereco.cidade as cidade',
                'endereco.uf as uf'

            )->where('pedido_saida.id', "=", $id)->first();

        //dd( $pedidos_os);

        $pedidos_os_detalhes = DB::table('pedido_saida')
            ->join('pedido_saida_detalhes', 'pedido_saida_detalhes.det_pedido_id', '=', 'pedido_saida.id')
            ->join('produtos', 'produtos.id', '=', '.det_produto_id')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->join('tipo_pedidos', 'tipo_pedidos.id', '=', 'pedido_saida.ped_tipo_pedido_id')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.ped_destinatario_id')
            ->select(
                'pedido_saida.id',
                'pedido_saida.ped_dt_entrada',
                'pedido_saida.ped_observacoes',
                'tipo_pedidos.descricao as tipo_pedidos_desc',
                'unidade_medidas.sigla as unidade_sigla',
                'fornecedor.nome as nome_cliente',
                'produtos.id as id_prod',
                'produtos.nome as prod_nome',
                'pedido_saida_detalhes.det_quantidade',
                'pedido_saida_detalhes.det_valor_uni'
            )->where('pedido_saida.id', "=", $id)->get();


        // dd($pedidos_os);

        return view('pedidos.OS_pedidos',  ['pedidos' => $pedidos_os, 'pedidos_os' => $pedidos_os_detalhes]);
    }

    public function LancarEstoque(Request $request)
    {

        $pedId = $request->input('pedId');

        $dados_pedido = DB::table('pedido_saida_detalhes')
            ->join('pedido_saida', 'pedido_saida.id', '=', 'pedido_saida_detalhes.det_pedido_id')
            ->join('produtos', 'produtos.id', '=', 'pedido_saida_detalhes.det_produto_id')
            ->select(
                'pedido_saida_detalhes.*'
            )
            ->where('pedido_saida_detalhes.det_pedido_id', "=", $pedId)
            ->get();



        try {

            foreach ($dados_pedido as $dp) {

                $lanc_estoque = [
                    'lanc_produto_id'  => $dp->det_produto_id,
                    'lanc_tipo'  => 'SAIDA',
                    'lanc_quantidade' =>  $dp->det_quantidade,
                    'lanc_preco_uni' =>  $dp->det_valor_uni,
                    'lanc_obs' => 'Lançamento referente ao pedido ' . $dp->det_pedido_id,
                    'lanc_pedido_id' =>  $dp->det_pedido_id,
                ];

                $lancestoque_Save = Lancamento_Estoque::firstOrCreate($lanc_estoque);
            }

            $existe_lanc = DB::table('lancamento_estoque')->where('lanc_pedido_id', $pedId)->count();
            //dd($existe_lanc);

            if (DB::table('lancamento_estoque')->where('lanc_pedido_id', $pedId)->count() >= 0) {

                Pedidos_Saida::where('id', $pedId)->update(['ped_etapa_id' => '3']);
            }

            return response()->json(['existe_lanc' => $existe_lanc, 'success' => true, 'message' => 'Produtos Lançados ao Estoque']);
        } catch (Exception $e) {
            return response()->json(['existe_lanc' => $existe_lanc, 'success' => false, 'message' => 'Produtos Lançados ao Estoque'], 500);
        }
    }
}
