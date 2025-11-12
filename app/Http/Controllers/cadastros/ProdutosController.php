<?php

namespace App\Http\Controllers\cadastros;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

//para montagem do comboBox de tipo de produtos
use App\Models\TipoProduto;
use App\Models\TipoItem;
use App\Models\UnidadeMedida;
use App\Models\OrigemTributos;
use App\Models\Produto;
use App\Models\Lancamento_Estoque;

class ProdutosController extends Controller
{
    public function index()
    {
        //tabelaProdutos
        /* $produtos = DB::table('produtos')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->join('tipo_produtos', 'tipo_produtos.id', '=', 'produtos.id_tipo_produto')
            ->join('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->join('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->select(
                'produtos.*',
                'unidade_medidas.descricao as unidade_descricao',
                'tipo_produtos.descricao as tipo_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem'
            )
            // ->where('produtos.id_status', '=', 1)
            ->get();*/

        $produtos = DB::table('produtos')
            ->join('lancamento_estoque', 'lancamento_estoque.lanc_produto_id', '=', 'produtos.id')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->join('tipo_produtos', 'tipo_produtos.id', '=', 'produtos.id_tipo_produto')
            ->join('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->join('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->select(
                'produtos.id',
                'produtos.nome',
                'produtos.codigo_sku',
                'produtos.preco',
                'produtos.ncm',
                'produtos.obs_anp',
                'produtos.volumes',
                'produtos.peso_bruto',
                'produtos.peso_liquido',
                'produtos.estoque_minimo',
                'produtos.custo_variavel',
                'produtos.cest',
                'produtos.ean',
                'produtos.anexo',
                'produtos.id_status',
                'unidade_medidas.descricao as unidade_descricao',
                'tipo_produtos.descricao as tipo_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem',
                DB::raw("SUM(CASE WHEN lancamento_estoque.lanc_tipo = 'ENTRADA' THEN lancamento_estoque.lanc_quantidade ELSE 0 END) AS entrada"),
                DB::raw("SUM(CASE WHEN lancamento_estoque.lanc_tipo = 'SAIDA' THEN lancamento_estoque.lanc_quantidade ELSE 0 END) AS saida"),
                DB::raw("SUM(CASE WHEN lanc_tipo = 'ENTRADA' THEN lanc_quantidade ELSE 0 END) - SUM(CASE WHEN lanc_tipo = 'SAIDA' THEN lanc_quantidade ELSE 0 END) AS saldoAtual")
            )
            ->groupBy(
                'produtos.id',
                'produtos.nome',
                'produtos.codigo_sku',
                'produtos.preco',
                'produtos.ncm',
                'produtos.obs_anp',
                'produtos.volumes',
                'produtos.peso_bruto',
                'produtos.peso_liquido',
                'produtos.estoque_minimo',
                'produtos.custo_variavel',
                'produtos.cest',
                'produtos.ean',
                'produtos.anexo',
                'produtos.id_status',
                'unidade_medidas.descricao',
                'tipo_produtos.descricao',
                'tipo_item.descricao',
                'produtos.custo_variavel',
                'origem_tributo.descricao'
            )->get();

        //dd($produtos);

        return view('estoque.produtos', compact('produtos'));
    }

    public function newProdutos(): View
    {

        $length = 4;
        $sku = substr(str_shuffle(str_repeat($x='0123456789', ceil($length/strlen($x)) )),1,$length);

           //$sku = 36;

        if (Produto::where('codigo_sku', '=', $sku)->exists()) {

            //echo'existe';

            $sku = substr(str_shuffle(str_repeat($x='0123456789', ceil($length/strlen($x)) )),1,$length);     
            // user found
        }

        //dd($sku);
      
        $conteudoTootip = "O conteúdo deste campo será copiado para o item da venda que por sua vez será usado nos documentos fiscais e nas impressão de rascunho de vendas.Apesar do campo não possuir um limite de tamanho, somente os primeiros 500 caracteres serão utilizados na NF-e / NFC-e. Os demais serão ignorados.";
        $tiposProduto = TipoProduto::where('id_status', 1)->get(); // apenas os ativos
        $tiposMedida = UnidadeMedida::where('id_status', 1)->get(); // apenas os ativos
        $origemTributo = OrigemTributos::where('id_status', 1)->get(); // apenas os ativos
        $tipoItem = TipoItem::where('id_status', 1)->get(); // apenas os ativos

        return view('produtos.add-produtos', ['sku' => $sku, 'tiposProduto' => $tiposProduto, 'tiposMedida' => $tiposMedida, 'origemTributo' => $origemTributo, 'tipoItem' => $tipoItem, 'maisInformacao' => $conteudoTootip]);
    }

  

    public function createProdutos(Request $request)
    {
        try {

            // Valida os dados de entrada
            $request->validate([
                'nome' => 'required|string|max:255',
                'codigo_sku' => 'required|string|max:255',
                // Outros campos de validação podem ser adicionados aqui
            ]);

            // Verifica se já existe um produto com o mesmo nome e código SKU
            $produtoExistente = Produto::where('nome', strtoupper($request->nome))
                ->where('codigo_sku', $request->codigo_sku)
                ->exists();



            if ($produtoExistente) {
                return redirect()->route('produtos.new-produtos')
                    ->with('error', 'Já existe um produto com o mesmo Nome e Código SKU.');
            }

            // Upload da imagem
            if ($request->hasFile('imagem')) {
                $image = $request->file('imagem');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('produtos', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            $produto = [
                'nome' => strtoupper($request->nome),
                'codigo_sku' => $request->codigo_sku,
                'id_unidade' => $request->id_unidade,
                'preco' => $request->preco ? str_replace([',', '.'], '', $request->preco) : null,
                'id_tipo_produto' => $request->id_tipo_produto,
                'id_tipo_item' => $request->id_tipo_item,
                'volumes' => $request->volumes  ? str_replace([',', '.'], '', $request->volumes) : null,
                'peso_bruto' => $request->peso_bruto  ? str_replace([',', '.'], '', $request->peso_bruto) : null,
                'peso_liquido' => $request->peso_liquido  ? str_replace([',', '.'], '', $request->peso_liquido) : null,
                'estoque_minimo' => $request->estoque_minimo  ? str_replace([',', '.'], '', $request->estoque_minimo) : null,
                'custo_variavel' => $request->custo_variavel ? str_replace([',', '.'], '', $request->custo_variavel) : null,
                'ncm' => $request->ncm,
                'cest' => $request->cest,
                'id_origem_tributo' => $request->id_origem_tributo,
                'ean' => $request->ean,
                'id_und_medida_tributo' => $request->id_und_medida_tributo,
                'especifico_tributo' => $request->especifico_tributo,
                'fator_tributo' => $request->fator_tributo,
                'cod_anp' => $request->cod_anp,
                'descricao_anp' => $request->descricao_anp,
                'obs_anp' => $request->obs_anp,
                'base_calculo_retido' => $request->base_calculo_retido ? str_replace([',', '.'], '', $request->base_calculo_retido) : null,
                'valor_tributo_retido' => $request->valor_tributo_retido ? str_replace([',', '.'], '', $request->valor_tributo_retido) : null,
                'base_calc_monofasico' => $request->base_calc_monofasico ? str_replace([',', '.'], '', $request->base_calc_monofasico) : null,
                'alicota_ad' => $request->alicota_ad,
                'valor_ad' => $request->valor_ad ? str_replace([',', '.'], '', $request->valor_ad) : null,
                'anexo' => $imageName,
            ];

            $prod_Save = Produto::create($produto);
            $lastProdId = $prod_Save->id;

            $lanc_estoque = [
                'lanc_produto_id'  => $lastProdId,
                'lanc_tipo'  => 'BALANCO',
                'lanc_quantidade' => 0,
                'lanc_preco_uni' => 0,
                'lanc_obs' => 'Produto Incluido',
            ];

            $lancestoque_Save = Lancamento_Estoque::create($lanc_estoque);

            return redirect()->route('produtos')->with('success', 'Produto inserido com sucesso!');
        } catch (\Exception $e) {
            return redirect()->route('produtos')->with('error', $e->getMessage());
        }
    }

    public function editProdutos($id)
    {
        $conteudoTootip = "O conteúdo deste campo será copiado para o item da venda que por sua vez será usado nos documentos fiscais e nas impressão de rascunho de vendas.Apesar do campo não possuir um limite de tamanho, somente os primeiros 500 caracteres serão utilizados na NF-e / NFC-e. Os demais serão ignorados.";
        $produto = Produto::findOrFail($id);
        $tiposProduto = TipoProduto::where('id_status', 1)->get();
        $tiposMedida = UnidadeMedida::where('id_status', 1)->get(); // apenas os ativos
        $origemTributo = OrigemTributos::where('id_status', 1)->get();
        $tipoItem = TipoItem::where('id_status', 1)->get();

        return view('produtos.edit-produtos', ['produto' => $produto, 'tiposProduto' => $tiposProduto, 'tiposMedida' => $tiposMedida, 'origemTributo' => $origemTributo, 'tipoItem' => $tipoItem, 'maisInformacao' => $conteudoTootip]);
    }

    public function updateProdutos(Request $request)
    {
        try {

            // Upload da imagem
            if ($request->hasFile('imagem')) {
                $image = $request->file('imagem');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('produtos', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            // Recupera o produto existente pelo ID
            $produto = Produto::findOrFail($request->id); // $id é o identificador do produto a ser atualizado

            // Atualiza os dados do produto
            $produto->update(array_filter([
                'nome' => strtoupper($request->nome),
                'codigo_sku' => $request->codigo_sku,
                'id_unidade' => $request->id_unidade,
                'preco' => $request->preco ? str_replace([',', '.'], '', $request->preco) : null,
                'id_tipo_produto' => $request->id_tipo_produto,
                'id_tipo_item' => $request->id_tipo_item,
                'volumes' => $request->volumes  ? str_replace([',', '.'], '', $request->volumes) : null,
                'peso_bruto' => $request->peso_bruto  ? str_replace([',', '.'], '', $request->peso_bruto) : null,
                'peso_liquido' => $request->peso_liquido  ? str_replace([',', '.'], '', $request->peso_liquido) : null,
                'estoque_minimo' => $request->estoque_minimo  ? str_replace([',', '.'], '', $request->estoque_minimo) : null,
                'custo_variavel' => $request->custo_variavel ? str_replace([',', '.'], '', $request->custo_variavel) : null,
                'ncm' => $request->ncm,
                'cest' => $request->cest,
                'id_origem_tributo' => $request->id_origem_tributo,
                'ean' => $request->ean,
                'id_und_medida_tributo' => $request->id_und_medida_tributo,
                'especifico_tributo' => $request->especifico_tributo,
                'fator_tributo' => $request->fator_tributo,
                'cod_anp' => $request->cod_anp,
                'descricao_anp' => $request->descricao_anp,
                'obs_anp' => $request->obs_anp,
                'base_calculo_retido' => $request->base_calculo_retido ? str_replace([',', '.'], '', $request->base_calculo_retido) : null,
                'valor_tributo_retido' => $request->valor_tributo_retido ? str_replace([',', '.'], '', $request->valor_tributo_retido) : null,
                'base_calc_monofasico' => $request->base_calc_monofasico ? str_replace([',', '.'], '', $request->base_calc_monofasico) : null,
                'alicota_ad' => $request->alicota_ad,
                'valor_ad' => $request->valor_ad ? str_replace([',', '.'], '', $request->valor_ad) : null,
                'anexo' => $imageName,
            ]));

            return redirect()->route('produtos')->with('success', 'Produto atualizado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->route('produtos')->with('error', $e->getMessage());
        }

        //  return redirect()->route('produtos');
    }

    public function deleteProdutos($id)
    {

        return view('produtos.delete-produtos-confirm');
    }

    public function deleteProdutosConfirm($id)
    {
        return redirect()->route('produtos');
    }

    public function destroy($id)
    {
        try {
            $produto = Produto::findOrFail($id);
            $produto->delete();

            return response()->json(['success' => true, 'message' => 'Produto excluído com sucesso!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Erro ao excluir o produto.'], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $produto = Produto::findOrFail($id);
            $novoStatus = $request->input('id_status');

            $produto->id_status = $novoStatus;
            $produto->save();

            return response()->json(['success' => true, 'message' => 'Produto excluído com sucesso!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Erro ao excluir o produto.'], 500);
        }
    }

    public function lancProdutos($id)
    {
        $produto_nome = DB::table('produtos')
            ->select('produtos.id', 'produtos.nome')
            ->where('produtos.id', $id)
            ->first();

        $lancamentos = DB::table('lancamento_estoque')
            ->join('produtos', 'produtos.id', '=', 'lancamento_estoque.lanc_produto_id')
            ->select('lancamento_estoque.*', 'produtos.nome')
            ->where('lancamento_estoque.lanc_produto_id', $id)
            ->get();

        $count_lanc = DB::table('lancamento_estoque')->where('lancamento_estoque.lanc_produto_id', $id)->count();

        $count_entrada = DB::table('lancamento_estoque')
            ->select(DB::raw('SUM(lanc_quantidade) as total_entrada'))
            ->where('lancamento_estoque.lanc_produto_id', $id)
            ->where('lancamento_estoque.lanc_tipo', 'ENTRADA')
            ->first();

        $count_saida = DB::table('lancamento_estoque')
            ->select(DB::raw('SUM(lanc_quantidade) as total_saida'))
            ->where('lancamento_estoque.lanc_produto_id', $id)
            ->where('lancamento_estoque.lanc_tipo', 'SAIDA')
            ->first();


        $count_saldoAtual = DB::table('lancamento_estoque')
            ->select(DB::raw("SUM(CASE WHEN lanc_tipo = 'ENTRADA' THEN lanc_quantidade ELSE 0 END) - SUM(CASE WHEN lanc_tipo = 'SAIDA' THEN lanc_quantidade ELSE 0 END) AS saldoAtual"))
            ->where('lancamento_estoque.lanc_produto_id', $id)
            ->first();


        $deposito_origem = DB::table('produtos')
        ->join('depositos', 'depositos.id', '=', 'produtos.id_deposito')
        ->select('depositos.nome', 'depositos.id')
        ->where('produtos.id', $id)
        ->get();


        //dd($deposito_origem);


        $deposito_destino = DB::table('depositos')->get();

        return view('produtos.lanc-produtos', [
            'origem' => $deposito_origem,
            'destino' => $deposito_destino,
            'lancamentos' => $lancamentos,
            'ProNome' => $produto_nome,
            'count_lanc' => $count_lanc,
            'count_entr' => $count_entrada,
            'count_saida' => $count_saida,
            'count_saldoAtual' => $count_saldoAtual
        ]);
    }

    public function createLanc(Request $request)
    {
        try {

            $lanc_estoque = [
                'lanc_produto_id'  => $request->id,
                'lanc_tipo'  => $request->lanc_tipo,
                'lanc_quantidade' => $request->lanc_quant,
                'lanc_preco_uni' => $request->lanc_preco,
                'lanc_obs' => $request->lanc_obs,
            ];

            $lancestoque_Save = Lancamento_Estoque::create($lanc_estoque);

            return redirect()->to(url()->previous());
        } catch (\Exception $e) {
            return  redirect()->to(url()->previous());
        }
    }

    public function Transferencia_Deposito(Request $request)
    {
        dd($request);

        $id_transProd = $request->input('id_transProd');
        $transf_quant = $request->input('transf_quant');
        $transf_preco = $request->input('transf_preco');
        $transf_custo = $request->input('transf_custo');
        $transf_origem = $request->input('transf_origem');
        $transf_destino = $request->input('transf_destino');
        $transf_obs = $request->input('transf_obs');

        try {

            $lanc_estoque = [
                'lanc_produto_id'  => $id_transProd,
                'lanc_tipo'  => 'TRANSFERENCIA',
                'lanc_quantidade' => $transf_quant,
                'lanc_preco_uni' => $transf_preco,
                'lanc_obs' => $transf_obs,
            ];


            dd($lanc_estoque);
            //$lancestoque_Save = Lancamento_Estoque::create($lanc_estoque);

            return redirect()->to(url()->previous());
        } catch (\Exception $e) {
            return  redirect()->to(url()->previous());
        }

        //dd($request);
    }
}
