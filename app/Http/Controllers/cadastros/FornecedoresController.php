<?php

namespace App\Http\Controllers\cadastros;

use App\Http\Controllers\Controller;
use App\Models\Contato_fornecedor;
use App\Models\Fornecedores;
use App\Models\Endereco;
use App\Models\Contato_adicional_fornecedor;
use App\Models\IndicadorIE;
use App\Models\TipoFornecedor;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;


class FornecedoresController extends Controller
{
    public function index()
    {        
        $fornecedores = DB::table('fornecedor')
            ->join('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->join('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->join('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
            ->leftJoin('indicador_ie_fornecedor', 'indicador_ie_fornecedor.id', '=', 'fornecedor.indicador_ie_fornecedor_id')
            ->leftJoin('tipo_fornecedor', 'tipo_fornecedor.id', '=', 'fornecedor.tipo_fornecedor_id')
            ->select(
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.rg',
                'fornecedor.orgao_emissor',
                'fornecedor.nome',
                'fornecedor.nome_fantasia',
                'fornecedor.atua_cliente',
                'fornecedor.atua_forn',
                'fornecedor.atua_transp',
                'fornecedor.obs',
                'fornecedor.status',
                'fornecedor.id_login',
                'fornecedor.dt_created',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.uf',
                'endereco.cidade',
                'endereco.cep',
                'endereco.bairro',
                'endereco.complemento',
                'endereco.numero',
                'contato_fornecedor.id as id_cont_forn',
                'contato_fornecedor.informacao_contato',
                'contato_fornecedor.email',
                'contato_fornecedor.telefone',
                'contato_fornecedor.celular',
                'contato_adicional_fornecedor.id as id_cont_ad_forn',
                'contato_adicional_fornecedor.nome as nomead',
                'contato_adicional_fornecedor.celular as celularad',
                'contato_adicional_fornecedor.email as emailad',
                'indicador_ie_fornecedor.descricao as indicadorie',
                'tipo_fornecedor.descricao as tipo_fornecedor'
            )
            //->where('fornecedor.id', 99)
            //->first();
            ->get();

       // dd($fornecedores);

        return view('estoque.fornecedores', compact('fornecedores'));
    }

    public function newFornecedores(): View
    {
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();

        return view('fornecedores.add-fornecedores', ['IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor]);
    }

    public function createFornecedores(Request $request)
    {
        $atuaCliente = isset($request->validationAtuaCliente) && $request->validationAtuaCliente === 'sim' ? 'sim' : 'Não';
        $atuaFornecedor = isset($request->validationAtuaFornecedor) && $request->validationAtuaFornecedor === 'sim' ? 'sim' : 'Não';
        $atuaTransportadora = isset($request->validationAtuatransp) && $request->validationAtuatransp === 'sim' ? 'sim' : 'Não';

        try {

            $endereco = [
                'endereco' => $request->validationEnd,
                'uf' => $request->validationUF,
                'cidade' => $request->validationCid,
                'cep' => $request->validationCep,
                'bairro' => $request->validationBairro,
                'complemento' => $request->validationCompl,
                'numero' => $request->validationNum
            ];

            $end_Save = Endereco::create($endereco);
            $lastEndId = $end_Save->id;

            $contato_fornecedor = [
                'telefone' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationTel),
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCel),
                'email' => $request->validationEmail,
                'informacao_contato' => $request->validationInfoC,
            ];

            $contatoF_Save = Contato_fornecedor::create($contato_fornecedor);
            $lastContatoFId = $contatoF_Save->id;

            $Contato_adicional_fornecedor = [
                'nome' => $request->validationNomeAd,
                'email' => $request->validationEmailAd,
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelAd),
            ];

            $contatoAdF_Save = Contato_adicional_fornecedor::create($Contato_adicional_fornecedor);
            $lastContatoAdFId = $contatoAdF_Save->id;

            $fornecedor = [
                'cnpj'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCNPJ),
                'cpf'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCPF),
                'inscricao_estadual' => $request->validationIE,
                'id_estrangeiro' => null,
                'rg' => $request->validationRG,
                'orgao_emissor' => $request->validationOE,
                'nome' => $request->validationNome,
                'nome_fantasia' => $request->validationFantasia,
                'status' => 1,
                'tipo_fornecedor_id' => $request->validationTipo_pessoa,
                'faturamento_fornecedor_id' => 1,
                'indicador_ie_fornecedor_id' => $request->validationContribuinte,
                'contato_adicional_fornecedor_id' => $lastContatoAdFId,
                'contato_fornecedor_id' => $lastContatoFId,
                'endereco_id' => $lastEndId,
                'atua_cliente' => $atuaCliente,
                'atua_forn' => $atuaFornecedor,
                'atua_transp' => $atuaTransportadora,
                'obs' => $request->validationObs,
            ];

            $fornecedor_Save = Fornecedores::create($fornecedor);

            //dd($fornecedor_Save);
            //$lastFornecedorId = $fornecedor_Save->id;

            return redirect()->route('fornecedores')->with('success', 'Fornecedor inserido com sucesso!');
        } catch (\Exception $e) {
            return redirect()->route('fornecedores')->with('error', $e->getMessage());
        }
    }

    public function editFornecedores($id)
    {

        //\DB::enableQueryLog(); // Enable query log
        //$fornecedores = Fornecedores::findOrFail($id);
        //dd(\DB::getQueryLog());
        //print_r($fornecedores_array);
        //dd($fornecedores);

        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();

        $fornecedores = DB::table('fornecedor')
            ->join('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->join('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->join('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
            ->select(
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.rg',
                'fornecedor.orgao_emissor',
                'fornecedor.nome',
                'fornecedor.nome_fantasia',
                'fornecedor.atua_cliente',
                'fornecedor.atua_forn',
                'fornecedor.atua_transp',
                'fornecedor.obs',
                'fornecedor.status',
                'fornecedor.id_login',
                'fornecedor.tipo_fornecedor_id',
                'fornecedor.indicador_ie_fornecedor_id',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.uf',
                'endereco.cidade',
                'endereco.cep',
                'endereco.bairro',
                'endereco.complemento',
                'endereco.numero',
                'contato_fornecedor.id as id_cont_forn',
                'contato_fornecedor.informacao_contato',
                'contato_fornecedor.email',
                'contato_fornecedor.telefone',
                'contato_fornecedor.celular',
                'contato_adicional_fornecedor.id as id_cont_ad_forn',
                'contato_adicional_fornecedor.nome as nomead',
                'contato_adicional_fornecedor.celular as celularad',
                'contato_adicional_fornecedor.email as emailad'
            )
            ->where('fornecedor.id', $id)
            ->first();

        //dd($fornecedores);

        return view('fornecedores.edit-fornecedores', ['IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor, 'fornecedores' => $fornecedores]);
    }

    public function updateFornecedores(Request $request)
    {
        try {

            $atuaCliente = isset($request->validationAtuaCliente) && $request->validationAtuaCliente === 'sim' ? 'sim' : 'Não';
            $atuaFornecedor = isset($request->validationAtuaFornecedor) && $request->validationAtuaFornecedor === 'sim' ? 'sim' : 'Não';
            $atuaTransportadora = isset($request->validationAtuatransp) && $request->validationAtuatransp === 'sim' ? 'sim' : 'Não';

            $updateEnd = Endereco::findOrFail($request->id_end);
            $updateEnd->update(array_filter([
                'endereco' => $request->validationEnd,
                'uf' => $request->validationUF,
                'cidade' => $request->validationCid,
                'cep' => $request->validationCep,
                'bairro' => $request->validationBairro,
                'complemento' => $request->validationCompl,
                'numero' => $request->validationNum
            ]));


            $updateCont_forn = Contato_fornecedor::findOrFail($request->id_cont_forn);
            $updateCont_forn->update(array_filter([
                'telefone' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationTel),
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCel),
                'email' => $request->validationEmail,
                'informacao_contato' => $request->validationInfoC,
            ]));

            $updateCont_ad_forn = Contato_adicional_fornecedor::findOrFail($request->id_cont_ad_forn);
            $updateCont_ad_forn->update(array_filter([
                'nome' => $request->validationNomeAd,
                'email' => $request->validationEmailAd,
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelAd),
            ]));


            $updateFornecedor = Fornecedores::findOrFail($request->id);
            $updateFornecedor->update(array_filter([
                'cnpj'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCNPJ),
                'cpf'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCPF),
                'inscricao_estadual' => $request->validationIE,
                'id_estrangeiro' => null,
                'rg' => $request->validationRG,
                'orgao_emissor' => $request->validationOE,
                'nome' => $request->validationNome,
                'nome_fantasia' => $request->validationFantasia,
                'tipo_fornecedor_id' => $request->validationTipo_pessoa,
                'faturamento_fornecedor_id' => 1,
                'indicador_ie_fornecedor_id' => $request->validationContribuinte,
                'contato_adicional_fornecedor_id' => $request->id_cont_ad_forn,
                'contato_fornecedor_id' => $request->id_cont_forn,
                'endereco_id' => $request->id_end,
                'atua_cliente' => $atuaCliente,
                'atua_forn' => $atuaFornecedor,
                'atua_transp' => $atuaTransportadora,
                'obs' => $request->validationObs,
            ]));

            return redirect()->route('fornecedores');
        } catch (\Exception $e) {
            return redirect()->route('fornecedores')->with('error', $e->getMessage());
        }
    }

    public function deleteFornecedores($id)
    {

        return view('fornecedores.delete-fornecedores-confirm', compact('department'));
    }

    public function deleteFornecedoresConfirm(Request $request, $id)
    {
        try {
            $fornecedores = Fornecedores::findOrFail($id);
            $novoStatus = $request->input('status');

            $fornecedores->status = $novoStatus;
            $fornecedores->save();

            return response()->json(['success' => true, 'message' => 'Produto excluído com sucesso!']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Erro ao excluir o produto.'], 500);
        }
    }

    public function historicoFornecedores($id)
    {

        return view('fornecedores.history-fornecedores');



    }
}
