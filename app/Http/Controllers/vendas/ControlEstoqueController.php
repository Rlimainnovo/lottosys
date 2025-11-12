<?php

namespace App\Http\Controllers\vendas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

use App\Models\Depositos;

class ControlEstoqueController extends Controller
{
    public function index()
    {
        $info_estoque = DB::table('produtos')
            ->join('lancamento_estoque', 'lancamento_estoque.lanc_produto_id', '=', 'produtos.id')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->join('tipo_produtos', 'tipo_produtos.id', '=', 'produtos.id_tipo_produto')
            ->join('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->join('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->select(
                "produtos.id",
                "produtos.nome",
                "produtos.codigo_sku",
                "produtos.preco",
                "produtos.custo_variavel",
                "produtos.volumes",
                "unidade_medidas.descricao as unidade_descricao",
                DB::raw("SUM(CASE WHEN lancamento_estoque.lanc_tipo = 'ENTRADA' THEN lancamento_estoque.lanc_quantidade ELSE 0 END) AS entrada"),
                DB::raw("SUM(CASE WHEN lancamento_estoque.lanc_tipo = 'SAIDA' THEN lancamento_estoque.lanc_quantidade ELSE 0 END) AS saida"),
                DB::raw("SUM(CASE WHEN lanc_tipo = 'ENTRADA' THEN lanc_quantidade ELSE 0 END) - SUM(CASE WHEN lanc_tipo = 'SAIDA' THEN lanc_quantidade ELSE 0 END) AS saldoAtual")
                )
            //->where('lanc_produto_id', 492)
            ->groupBy(
                "produtos.id",
                'produtos.nome',
                'produtos.codigo_sku',
                'produtos.preco',
                'produtos.custo_variavel',
                'produtos.volumes',
                'unidade_medidas.descricao'
            )->get();

        //dd($info_estoque);

        return view('control_estoque.control_estoque', compact('info_estoque'));
    }

    public function newEstoque(): View
    {

        return view('control_estoque.add_estoque');
    }

    public function createEstoque(Request $request) {}

    public function indexDep()
    {
        $depositos = DB::table('depositos')->get();

        return view('control_estoque.depositos', compact('depositos'));
    }

    public function createDep(Request $request)
    {
        try {

            $depositos = [
                'nome'  => $request->dep_nome,
                'descricao'  => $request->dep_obs,
            ];

            $depositos_Save = Depositos::create($depositos);

            return redirect()->to(url()->previous());
        } catch (\Exception $e) {
            return  redirect()->to(url()->previous());
        }
    }
}
