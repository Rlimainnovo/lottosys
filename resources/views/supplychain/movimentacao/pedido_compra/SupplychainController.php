<?php

namespace App\Http\Controllers\supplyChain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Composer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SimpleXMLElement;
use App\Models\BemImobilizados;
use App\Models\CentroCusto;
use App\Models\Comissao_PDV;
use App\Models\Contato_PDV;
use App\Models\DadosCadatrais_PDV;
use App\Models\Endereco_PDV;
use App\Models\Gestao_PDV;
use App\Models\GrupoBens;
use App\Models\Contato_fornecedor;
use App\Models\Fornecedores;
use App\Models\Endereco;
use App\Models\Contato_adicional_fornecedor;
use App\Models\IndicadorIE;
use App\Models\TipoFornecedor;
use Illuminate\Support\Str;
use GuzzleHttp\Client;
use App\Models\TipoProduto;
use App\Models\TipoItem;
use App\Models\UnidadeMedida;
use App\Models\OrigemTributos;
use App\Models\Produto;
use App\Models\Lancamento_Estoque;
use App\Models\Status;
use App\Models\Terminais;
use App\Models\Dispositivo;


class SupplychainController extends Controller
{
    public function index()
    {
        $bensImob = DB::table('bens_imobilizado')->get();

        return view('supplyChain.index', ['bensImob' => $bensImob]);
    }

    public function bens_imobilizados_index()
    {
        //dd('bens_imobilizados');

        return view('supplyChain.cadastros.bensImobilizados.index_bens_imobilizados');
    }

    public function bens_imobilizados_cad()
    {
        $tipo_produto = DB::table('grupo_de_bens_imobilizados')->get();

        return view('supplyChain.cadastros.bensImobilizados.cad_bens_imobilizados', ['tipo_produto' => $tipo_produto]);
    }

    public function createBensImobilizados(Request $request)
    {
        //dd($request);

        try {

            // Upload da imagem
            if ($request->hasFile('imagem')) {
                $image = $request->file('imagem');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('bens', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            // dd($imageName);

            $bensImobi_Save =  DB::table('bens_imobilizado')->insert([
                'num_patrimonio'  => $request->num_patrimonio,
                'desc_produto'  => $request->desc_produto,
                'tipo_produto' => $request->tipo_produto,
                'medida' => $request->medida,
                'qtd_pcs' => $request->qtd_pcs,
                'valo_unid' => $request->valo_unid,
                'valor_total' => $request->valor_total,
                'data_aquisicao' => $request->data_aquisicao,
                'data_ativacao' => $request->data_ativacao,
                'doc_fiscal' => $request->doc_fiscal,
                'xml_fiscal' => $request->xml_fiscal,
                'uso_do_bem' => $request->uso_do_bem,
                'centro_custo' => $request->centro_custo,
                'local_inicial' => $request->local_inicial,
                'local_atual' => $request->local_atual,
                'obs' => $request->obs,
                'anexo' => $imageName,
                'status' => 1,
            ]);

            // dd($bensImobi_Save);

            return redirect()->route('bens_imobilizados_index')->with('success', 'Beens Imobilizado inserido com sucesso!');
        } catch (\Exception $e) {
            //dd('aqui');
            return redirect()->route('bens_imobilizados_index')->with('error', $e->getMessage());
        }
    }

    public function pegarCentroCusto(Request $request)
    {

        $ccusto = DB::table('centro_custo')->where('tipo', '=', $request->uso_do_bem)->get();

        //dd($ccusto);

        return response()->json(['ccusto' => $ccusto]);
    }

    public function DetalhesBensImobilizados(Request $request)
    {
        $bensImob = DB::table('bens_imobilizado')
            ->join('grupo_de_bens_imobilizados', 'grupo_de_bens_imobilizados.id', '=', 'bens_imobilizado.tipo_produto')
            ->leftjoin('centro_custo', 'centro_custo.id', '=', 'bens_imobilizado.centro_custo')
            ->select(
                'bens_imobilizado.*',
                'centro_custo.nome_centro_custo',
                'grupo_de_bens_imobilizados.grupo'
            )
            ->get();


        return response()->json(['bensImob' => $bensImob]);
    }

    public function editBendImobilizados($id)
    {
        $tipo_produto = DB::table('grupo_de_bens_imobilizados')->get();

        $bensImobEdit = DB::table('bens_imobilizado')
            ->where('bens_imobilizado.id', $id)
            ->first();

        // print_r($bensImobEdit);
        // dd($id);
        return view('supplyChain.cadastros.bensImobilizados.edit_bens_imobilizados', ['bensImobEdit' => $bensImobEdit, 'tipo_produto' => $tipo_produto]);
    }

    public function updateBensImobilizados(Request $request)
    {

        //dd($request);
        // Upload da imagem
        if ($request->hasFile('imagem')) {
            $image = $request->file('imagem');
            $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
            $image->storeAs('bens', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
        } else {
            $imageName = null; // Caso não tenha imagem, define como null
        }

        $id =  $request->id;
        $num_patrimonio =  $request->num_patrimonio;
        $desc_produto = $request->desc_produto;
        $tipo_produto = $request->tipo_produto;
        $medida = $request->medida;
        $qtd_pcs = $request->qtd_pcs;
        $valo_unid = $request->valo_unid;
        $valor_total = $request->valor_total;
        $data_aquisicao = $request->data_aquisicao;
        $data_ativacao = $request->data_ativacao;
        $doc_fiscal = $request->doc_fiscal;
        $xml_fiscal = $request->xml_fiscal;
        $uso_do_bem = $request->uso_do_bem;
        $centro_custo = $request->centro_custo;
        $local_inicial = $request->local_inicial;
        $local_atual = $request->local_atual;
        $obs = $request->obs;

        try {

            if ($imageName == null) {

                $bensImobi_Save =  DB::table('bens_imobilizado')
                    ->where('id', $id)
                    ->limit(1)
                    ->update([
                        'num_patrimonio'  => $num_patrimonio,
                        'desc_produto'  => $desc_produto,
                        'tipo_produto' => $tipo_produto,
                        'medida' => $medida,
                        'qtd_pcs' => $qtd_pcs,
                        'valo_unid' => $valo_unid,
                        'valor_total' => $valor_total,
                        'data_aquisicao' => $data_aquisicao,
                        'data_ativacao' => $data_ativacao,
                        'doc_fiscal' => $doc_fiscal,
                        'xml_fiscal' => $xml_fiscal,
                        'uso_do_bem' => $uso_do_bem,
                        'centro_custo' => $centro_custo,
                        'local_inicial' => $local_inicial,
                        'local_atual' => $local_atual,
                        'obs' => $obs,
                    ]);
            } else {

                $bensImobi_Save =  DB::table('bens_imobilizado')
                    ->where('id', $id)
                    ->limit(1)
                    ->update([
                        'num_patrimonio'  => $num_patrimonio,
                        'desc_produto'  => $desc_produto,
                        'tipo_produto' => $tipo_produto,
                        'medida' => $medida,
                        'qtd_pcs' => $qtd_pcs,
                        'valo_unid' => $valo_unid,
                        'valor_total' => $valor_total,
                        'data_aquisicao' => $data_aquisicao,
                        'data_ativacao' => $data_ativacao,
                        'doc_fiscal' => $doc_fiscal,
                        'xml_fiscal' => $xml_fiscal,
                        'uso_do_bem' => $uso_do_bem,
                        'centro_custo' => $centro_custo,
                        'local_inicial' => $local_inicial,
                        'local_atual' => $local_atual,
                        'obs' => $obs,
                        'anexo' => $imageName,
                    ]);
            }

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteBensImobilizados(Request $request)
    {
        $id = $request->id;
        try {

            $bens = BemImobilizados::findOrFail($id);
            $novoStatus = $request->status;

            $bens->status = $novoStatus;
            $bens->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function centro_custo_index()
    {
        $centro_custo = DB::table('centro_custo')->get();

        $tipo = DB::table('centro_custo')
            ->select('tipo')
            ->distinct()
            ->get();

        $ccusto = DB::table('centro_custo')
            ->select('nome_centro_custo', 'codigo')
            ->get();

        $business = DB::table('centro_custo')
            ->select('business')
            ->distinct()
            ->get();


        return view('supplyChain.cadastros.centro_custo.index_centro_custo', ['centro_custo' => $centro_custo, 'tipo' => $tipo, 'business' => $business, 'ccusto' => $ccusto]);
    }

    public function filtro_centro_custo(Request $request)
    {
        // dd($request);    

        $centro_custo = DB::table('centro_custo');

        if ($request->filtro_tipo) {
            $centro_custo->where('tipo', $request->filtro_tipo);
        }

        if ($request->filtro_cc_cc) {
            $centro_custo->where('nome_centro_custo', $request->filtro_cc_cc);
        }

        if ($request->filtro_business_cc) {
            // dd('teste');
            $centro_custo->where('business', $request->filtro_business_cc);
        }

        $centro_custo = $centro_custo->get();

        $tipo = DB::table('centro_custo')
            ->select('tipo', 'codigo')
            ->distinct()
            ->get();

        $ccusto = DB::table('centro_custo')
            ->select('nome_centro_custo', 'codigo')
            ->get();

        $business = DB::table('centro_custo')
            ->select('business', 'codigo')
            ->distinct()
            ->get();


        return view('supplyChain.cadastros.centro_custo.index_centro_custo', ['centro_custo' => $centro_custo, 'tipo' => $tipo, 'business' => $business, 'ccusto' => $ccusto])->render();
    }

    public function centro_custo_cad()
    {
        //dd('bens_imobilizados');

        return view('supplyChain.cadastros.centro_custo.cad_centro_custo');
    }

    public function createCentroCusto(Request $request)
    {
        //dd($request);

        try {

            $centroCusto_Save =  DB::table('centro_custo')->insert([
                'codigo'  => $request->codigo,
                'nome_centro_custo'  => $request->nome,
                'tipo' => $request->tipo,
                'business' => $request->business,
                'responsavel' => $request->responsavel,
                'status' => 1,
            ]);

            // dd($centroCusto_Save);

            return redirect()->route('centro_custo_index')->with('success', 'Beens Imobilizado inserido com sucesso!');
        } catch (\Exception $e) {
            //dd('aqui');
            return redirect()->route('centro_custo_index')->with('error', $e->getMessage());
        }
    }

    public function editCentroCusto($id)
    {
        // dd($id);
        $centroCustoEdit = DB::table('centro_custo')
            ->where('centro_custo.id', $id)
            ->first();

        // print_r($bensImobEdit);
        // dd($id);
        return view('supplyChain.cadastros.centro_custo.edit_centro_custo', ['centroCustoEdit' => $centroCustoEdit]);
    }

    public function updateCentroCusto(Request $request)
    {
        $id =  $request->id;

        try {

            $centroCusto_Save =  DB::table('centro_custo')
                ->where('id', $id)
                ->limit(1)
                ->update([
                    'codigo'  => $request->codigo,
                    'nome_centro_custo'  => $request->nome,
                    'tipo' => $request->tipo,
                    'business' => $request->business,
                    'responsavel' => $request->responsavel,
                ]);

            //dd($centroCusto_Save);

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteCentroCusto(Request $request)
    {
        $id = $request->id;
        try {

            $ccusto = CentroCusto::findOrFail($id);
            $novoStatus = $request->status;

            $ccusto->status = $novoStatus;
            $ccusto->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function grupo_bens_index(Request $request)
    {
        $grupo_bens = DB::table('grupo_de_bens_imobilizados')->orderBy('id', 'desc')->get();

        $grupo = DB::table('grupo_de_bens_imobilizados')
            ->select('grupo')
            ->distinct()
            ->get();

        $ccusto = DB::table('grupo_de_bens_imobilizados')
            ->select('nome_centro_custo', 'codigo_centro_custo')
            ->get();

        $business = DB::table('grupo_de_bens_imobilizados')
            ->select('business')
            ->distinct()
            ->get();

        return view('supplyChain.cadastros.grupo_bens.index_grupo_bens', ['grupo_bens' => $grupo_bens, 'grupo' => $grupo, 'business' => $business, 'ccusto' => $ccusto]);
    }

    public function filtro_grupo_bens(Request $request)
    {

        //   \DB::enableQueryLog(); 

        $grupo_bens = DB::table('grupo_de_bens_imobilizados');

        if ($request->filtro_grupo) {
            $grupo_bens->where('grupo', $request->filtro_grupo);
        }

        if ($request->filtro_ccusto) {
            $grupo_bens->where('nome_centro_custo', $request->filtro_ccusto);
        }

        if ($request->filtro_business) {
            $grupo_bens->where('business', $request->filtro_business);
        }

        $grupo_bens = $grupo_bens->get();

        //   dd(\DB::getQueryLog()); 

        //dd($grupo_bens);

        $grupo = DB::table('grupo_de_bens_imobilizados')
            ->select('grupo')
            ->distinct()
            ->get();

        $business = DB::table('grupo_de_bens_imobilizados')
            ->select('business')
            ->distinct()
            ->get();

        $ccusto = DB::table('grupo_de_bens_imobilizados')
            ->select('nome_centro_custo', 'codigo_centro_custo')
            ->get();

        //dd($business);

        //dd( $grupo_bens);


        return view('supplyChain.cadastros.grupo_bens.index_grupo_bens', ['grupo_bens' => $grupo_bens, 'grupo' => $grupo, 'business' => $business, 'ccusto' => $ccusto])->render();
    }

    public function grupo_bens_cad()
    {
        $ccagrupado = DB::table('centro_custo')->get();
        //dd($ccagrupado);

        return view('supplyChain.cadastros.grupo_bens.cad_grupo_bens', ['ccagrupado' => $ccagrupado]);
    }

    public function createGrupoBens(Request $request)
    {
        //dd($request);

        $buscaCC =  DB::table('centro_custo')->where('codigo', $request->ccagrupado)->select('codigo', 'nome_centro_custo')->first();

        //dd($buscaCC->codigo);       

        try {

            $GrupoBens_Save =  DB::table('grupo_de_bens_imobilizados')->insert([
                'grupo'  => $request->grupo,
                'codigo_centro_custo'  => $buscaCC->codigo,
                'nome_centro_custo' => $buscaCC->nome_centro_custo,
                'tipo' => $request->tipo_bens,
                'business' => $request->business_bens,
                'vida_util' => $request->vida_util,
                'T_depr_Anual' => $request->tx_anual,
                'status' => 1,
            ]);

            //dd($GrupoBens_Save);

            return redirect()->route('centro_custo_index')->with('success', 'Grupo de Bens inserido com sucesso!');
        } catch (\Exception $e) {
            //dd('aqui');
            return redirect()->route('centro_custo_index')->with('error', $e->getMessage());
        }
    }

    public function editGrupoBens($id)
    {

        $ccagrupado = DB::table('centro_custo')->get();

        $grupobens = DB::table('grupo_de_bens_imobilizados')
            ->where('grupo_de_bens_imobilizados.id', $id)
            ->first();

        return view('supplyChain.cadastros.grupo_bens.edit_grupo_bens', ['ccagrupado' => $ccagrupado, 'grupobens' => $grupobens]);
    }

    public function updateGrupoBens(Request $request)
    {
        $id =  $request->id;
        $buscaCC =  DB::table('centro_custo')->where('codigo', $request->ccagrupado)->select('codigo', 'nome_centro_custo')->first();

        try {

            $grupobens_Save =  DB::table('grupo_de_bens_imobilizados')
                ->where('id', $id)
                ->limit(1)
                ->update([
                    'grupo'  => $request->grupo,
                    'codigo_centro_custo'  => $buscaCC->codigo,
                    'nome_centro_custo' => $buscaCC->nome_centro_custo,
                    'tipo' => $request->tipo_bens,
                    'business' => $request->business_bens,
                    'vida_util' => $request->vida_util,
                    'T_depr_Anual' => $request->tx_anual,
                ]);

            //dd($grupobens_Save);

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteGrupoBens(Request $request)
    {
        $id = $request->id;
        try {

            $grupo_bens = GrupoBens::findOrFail($id);
            $novoStatus = $request->status;

            $grupo_bens->status = $novoStatus;
            $grupo_bens->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    //ponto Vendas
    public function indexPontoVenda()
    {
        return view('supplyChain.cadastros.ponto_vendas.index_ponto_venda');
    }

    public function cadPontoVenda()
    {
        $terminal_novos = DB::table('terminais')->where('status', 1)->get();
        $dispositivo_novos = DB::table('dispositivos')->select('id', 'dispositivo', 'jogo')->where('status', 1)->limit(100)->get();
        $estabelecimento = DB::table('tipo_estabelecimentos')->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        //$getDispJogo = $this->getDispJogo();       
        //$dados = $this->getTerminal();

        /* if (isset($getDispJogo)) { // Supondo que a API retorna um array chamado 'results'

            foreach ($getDispJogo as $itemdisp) {

                $dispositivo = [
                    'id_dispositivo' => $itemdisp['id_dispositivo'],
                    'dispositivo' => $itemdisp['dispositivo'],
                    'id_jogo' => $itemdisp['id_jogo'],
                    'jogo' => $itemdisp['jogo']
                ];

                $dispositivo_Save = Dispositivo::firstOrCreate($dispositivo);
            }
        } else {

            dd('API DISPOSITIVO VAZIA !!');
        }

       if (isset($dados)) { // Supondo que a API retorna um array chamado 'results'

            foreach ($dados as $item) {

                $terminal = [
                    'terminal' => $item['terminal'],
                    'gabinete' => $item['gabinete'],
                    'id_maquina' => $item['id_maquina']
                ];

                $terminal_Save = Terminais::firstOrCreate($terminal);
            }
        } else {

            dd('API TERMINAL VAZIA !!');
        }*/

        return view('supplyChain.cadastros.ponto_vendas.cad_ponto_venda', ['cidades' => $Cidades, 'estados' => $Uf, 'terminal_novos' => $terminal_novos,  'dispositivo' => $dispositivo_novos, 'estabelecimento' => $estabelecimento]);
    }

    public function createPontoVenda(Request $request)
    {

        // dd($request);
        try {
            // 1. Sempre salva endereço
            $endereco = DB::table('endereco_pdv')->insertGetId([
                'cep' => $request->Cep,
                'logradouro' => $request->end,
                'numero' => $request->num,
                'bairro' => $request->Bairro,
                'uf' => $request->UF,
                'cidade' => $request->Cidade,
                'referencia' => $request->ponto_ref,
                'distrito' => $request->distrito
            ]);

            // print_r($endereco);

            // 2. Inicializa IDs como null
            $contato = null;
            $gestao = null;
            $comissao = null;
            //$dadosPdv = null;

            // 3. Preenche os dados conforme o tipo de PDV
            if ($request->ponto_venda === 'proprio') {

                $contato = DB::table('contato_pdv')->insertGetId([
                    'gerente_resp' => $request->gerente_resp,
                    'telefone' => $request->telefone,
                    'email' => $request->email
                ]);
                //$contatoId = $contato->id;

            } else {

                //dd('operador');

                // print_r('operador');
                //print_r('Parceiros');

                $gestao = DB::table('gestao_pdv')->insertGetId([
                    'nome_operador' => $request->nome_operador,
                    'nome_gerente' => $request->nome_gerente,
                    'nome_adm' => $request->nome_adm,
                    'nome_adm_rua' => $request->adm_rua
                ]);
                //$gestaoId = $gestao->id;

                $comissao = DB::table('comissao_pdv')->insertGetId([
                    'pdv' => $request->com_pdv,
                    'operador' => $request->com_ope,
                    'gerente' => $request->gerente
                ]);
                //$comissaoId = $comissao->id;

                //dd($comissao);
            }

            if ($request->hasFile('contrato_pdv')) {
                $image = $request->file('contrato_pdv');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('bens', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            // 4. Sempre salva os dados cadastrais
            $dadosPdv = DB::table('dados_cadastrais_pdv')->insertGetId([
                'nome' => $request->nome,
                'business' => $request->business,
                'tp_estabelecimento' => $request->estab,
                'cnpj' => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->cnpj_ponto_venda),
                'contribuinte' => $request->Contribuinte,
                'i_estadual' => $request->iestadual,
                'rg' => $request->rg,
                'orgao_emissor' => $request->oemissor,
                'endereco_id' => $endereco,
                'gestao_id' => $gestao,
                'contato_id' => $contato,
                'comissao_id' => $comissao,
                'terminais_id' => null,
                'tipo_pdv' => $request->ponto_venda,
                'anexo' => $imageName,
                'id_dispositivo' => null
            ]);

            // dd($dadosPdv);

            $terminais = explode(',', $request->term_gabinete);
            $dispositivos = explode(',', $request->dispositivo);


            foreach ($terminais as $index => $terminal) {
                $dispositivo = $dispositivos[$index];


                $Terminal_Save =  DB::table('terminais')
                    ->where('id', $terminal)
                    ->limit(1)
                    ->update([
                        'id_pdv' => $dadosPdv,
                        'id_dispositivo' => $dispositivo,
                        'status' => 2,
                    ]);

                $Dispositivo_Save =  DB::table('dispositivos')
                    ->where('id', $dispositivo)
                    ->limit(1)
                    ->update([
                        'id_pdv' => $dadosPdv,
                        'status' => 2,
                    ]);
            }

            //dd('teste');

            return redirect()->route('ponto_venda_index')->with('success', 'Ponto de Venda Inserido com Sucesso');
        } catch (\Exception $e) {
            return redirect()->route('ponto_venda_index')->with('error', 'Erro: ' . $e->getMessage());
        }
    }

    public function DetalhesPontoVenda(Request $request)
    {
        $dcpdv = DB::table('dados_cadastrais_pdv')
            ->leftjoin('endereco_pdv', 'endereco_pdv.id', '=', 'dados_cadastrais_pdv.endereco_id')
            ->leftjoin('contato_pdv', 'contato_pdv.id', '=', 'dados_cadastrais_pdv.contato_id')
            ->leftjoin('comissao_pdv', 'comissao_pdv.id', '=', 'dados_cadastrais_pdv.comissao_id')
            ->leftjoin('gestao_pdv', 'gestao_pdv.id', '=', 'dados_cadastrais_pdv.gestao_id')
            ->select(
                'dados_cadastrais_pdv.id as id_dados',
                'dados_cadastrais_pdv.nome',
                'dados_cadastrais_pdv.business',
                'dados_cadastrais_pdv.tp_estabelecimento',
                'dados_cadastrais_pdv.cnpj',
                'dados_cadastrais_pdv.contribuinte',
                'dados_cadastrais_pdv.i_estadual',
                'dados_cadastrais_pdv.rg',
                'dados_cadastrais_pdv.orgao_emissor',
                'dados_cadastrais_pdv.endereco_id',
                'dados_cadastrais_pdv.gestao_id',
                'dados_cadastrais_pdv.contato_id',
                'dados_cadastrais_pdv.comissao_id',
                'dados_cadastrais_pdv.terminais_id',
                'dados_cadastrais_pdv.tipo_pdv',
                'dados_cadastrais_pdv.anexo',
                'contato_pdv.id as id_contatopdv',
                'contato_pdv.gerente_resp',
                'contato_pdv.telefone',
                'contato_pdv.email',
                'gestao_pdv.id as id_gestaopdv',
                'gestao_pdv.nome_operador',
                'gestao_pdv.nome_gerente',
                'gestao_pdv.nome_adm',
                'gestao_pdv.nome_adm_rua',
                'comissao_pdv.id as id_comissaopdv',
                'comissao_pdv.pdv',
                'comissao_pdv.operador',
                'comissao_pdv.gerente',
                'endereco_pdv.id as id_enderecopdv',
                'endereco_pdv.cep',
                'endereco_pdv.logradouro',
                'endereco_pdv.numero',
                'endereco_pdv.bairro',
                'endereco_pdv.uf',
                'endereco_pdv.cidade',
                'endereco_pdv.referencia',
                'endereco_pdv.distrito',
            )->get();

        return response()->json(['dcpdv' => $dcpdv]);
    }

    public function editPontoVenda($id)
    {
        $terminal_novos = DB::table('terminais')->where('status', 1)->get();
        $dispositivo_novos = DB::table('dispositivos')->select('id', 'dispositivo', 'jogo')->where('status', 1)->limit(100)->get();
        $estabelecimento = DB::table('tipo_estabelecimentos')->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        $term_disp = DB::table('terminais')
            ->leftjoin('dispositivos', 'dispositivos.id', '=', 'terminais.id_dispositivo')
            ->select(
                'terminais.id as idterm',
                'terminais.terminal',
                'terminais.gabinete',
                'dispositivos.id as iddisp',
                'dispositivos.dispositivo',
                'dispositivos.jogo'
            )
            ->where('terminais.id_pdv', $id)->get();

        $pdvEdit = DB::table('dados_cadastrais_pdv')
            ->join('endereco_pdv', 'endereco_pdv.id', '=', 'dados_cadastrais_pdv.endereco_id')
            ->leftjoin('contato_pdv', 'contato_pdv.id', '=', 'dados_cadastrais_pdv.contato_id')
            ->leftjoin('comissao_pdv', 'comissao_pdv.id', '=', 'dados_cadastrais_pdv.comissao_id')
            ->leftjoin('gestao_pdv', 'gestao_pdv.id', '=', 'dados_cadastrais_pdv.gestao_id')
            ->leftjoin('tipo_estabelecimentos', 'tipo_estabelecimentos.id', '=', 'dados_cadastrais_pdv.tp_estabelecimento')
            ->select(
                'dados_cadastrais_pdv.id as id_dados',
                'dados_cadastrais_pdv.nome',
                'dados_cadastrais_pdv.business',
                'dados_cadastrais_pdv.tp_estabelecimento',
                'dados_cadastrais_pdv.cnpj',
                'dados_cadastrais_pdv.contribuinte',
                'dados_cadastrais_pdv.i_estadual',
                'dados_cadastrais_pdv.rg',
                'dados_cadastrais_pdv.orgao_emissor',
                'dados_cadastrais_pdv.endereco_id',
                'dados_cadastrais_pdv.gestao_id',
                'dados_cadastrais_pdv.contato_id',
                'dados_cadastrais_pdv.comissao_id',
                'dados_cadastrais_pdv.terminais_id',
                'dados_cadastrais_pdv.tipo_pdv',
                'contato_pdv.id as id_contatopdv',
                'contato_pdv.gerente_resp',
                'contato_pdv.telefone',
                'contato_pdv.email',
                'gestao_pdv.id as id_gestaopdv',
                'gestao_pdv.nome_operador',
                'gestao_pdv.nome_gerente',
                'gestao_pdv.nome_adm',
                'gestao_pdv.nome_adm_rua',
                'comissao_pdv.id as id_comissaopdv',
                'comissao_pdv.pdv',
                'comissao_pdv.operador',
                'comissao_pdv.gerente',
                'endereco_pdv.id as id_enderecopdv',
                'endereco_pdv.cep',
                'endereco_pdv.logradouro',
                'endereco_pdv.numero',
                'endereco_pdv.bairro',
                'endereco_pdv.uf',
                'endereco_pdv.cidade',
                'endereco_pdv.referencia',
                'endereco_pdv.distrito',
            )
            ->where('dados_cadastrais_pdv.id', $id)
            ->first();

        //print_r($pdvEdit);

        return view('supplyChain.cadastros.ponto_vendas.edit_ponto_venda', ['cidades' => $Cidades, 'estados' => $Uf, 'term_disp' => $term_disp, 'pdvEdit' => $pdvEdit, 'terminal_novos' => $terminal_novos,  'dispositivo' => $dispositivo_novos, 'estabelecimento' => $estabelecimento]);
    }

    public function updatePontoVenda(Request $request)
    {

        try {

            $updateEnd_pdv = Endereco_PDV::findOrFail($request->id_enderecopdv);
            $updateEnd_pdv->update(array_filter([
                'cep' => $request->Cep,
                'logradouro' => $request->end,
                'numero' => $request->num,
                'bairro' => $request->Bairro,
                'uf' => $request->UF,
                'cidade' => $request->Cidade,
                'referencia' => $request->ponto_ref,
                'distrito' => $request->distrito
            ]));

            if ($request->ponto_venda === 'proprio') {

                $updateContato_pdv = Contato_PDV::findOrFail($request->id_contatopdv);
                $updateContato_pdv->update(array_filter([
                    'gerente_resp' => $request->gerente_resp,
                    'telefone' => $request->telefone,
                    'email' => $request->email
                ]));
            } else {

                $updateGestao_pdv = Gestao_PDV::findOrFail($request->id_gestaopdv);
                $updateGestao_pdv->update(array_filter([
                    'nome_operador' => $request->nome_operador,
                    'nome_gerente' => $request->nome_gerente,
                    'nome_adm' => $request->nome_adm,
                    'nome_adm_rua' => $request->adm_rua
                ]));

                $updateComissao_pdv = Comissao_PDV::findOrFail($request->id_comissaopdv);
                $updateComissao_pdv->update(array_filter([
                    'pdv' => $request->com_pdv,
                    'operador' => $request->com_ope,
                    'gerente' => $request->gerente
                ]));
            }

            // Upload da imagem
            if ($request->hasFile('contrato_pdv')) {
                $image = $request->file('contrato_pdv');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('bens', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            if ($imageName == null) {

                $updateDc_pdv =  DB::table('dados_cadastrais_pdv')
                    ->where('id', $request->id_dados)
                    ->limit(1)
                    ->update([
                        'nome' => $request->nome,
                        'business' => $request->business,
                        'tp_estabelecimento' => $request->estab,
                        'cnpj' => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->cnpj_ponto_venda),
                        'contribuinte' => $request->Contribuinte,
                        'i_estadual' => $request->iestadual,
                        'rg' => $request->rg,
                        'orgao_emissor' => $request->oemissor,
                        'tipo_pdv' => $request->ponto_venda,

                    ]);
            } else {

                $updateDc_pdv =  DB::table('dados_cadastrais_pdv')
                    ->where('id', $request->id_dados)
                    ->limit(1)
                    ->update([
                        'nome' => $request->nome,
                        'business' => $request->business,
                        'tp_estabelecimento' => $request->estab,
                        'cnpj' => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->cnpj_ponto_venda),
                        'contribuinte' => $request->Contribuinte,
                        'i_estadual' => $request->iestadual,
                        'rg' => $request->rg,
                        'orgao_emissor' => $request->oemissor,
                        'tipo_pdv' => $request->ponto_venda,
                        'anexo' => $imageName,

                    ]);
            }

            $terminais = explode(',', $request->term_gabinete);
            $dispositivos = explode(',', $request->dispositivo);


            foreach ($terminais as $index => $terminal) {
                $dispositivo = $dispositivos[$index];

                $Terminal_Save =  DB::table('terminais')
                    ->where('id', $terminal)
                    ->limit(1)
                    ->update([
                        'id_pdv' => $request->id_dados,
                        'id_dispositivo' => $dispositivo,
                        'status' => 2,
                    ]);

                $Dispositivo_Save =  DB::table('dispositivos')
                    ->where('id', $dispositivo)
                    ->limit(1)
                    ->update([
                        'id_pdv' => $request->id_dados,
                        'status' => 2,
                    ]);
            }

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function viewPontoVenda(Request $request)
    {

        $term_disp = DB::table('terminais')
            ->leftjoin('dispositivos', 'dispositivos.id', '=', 'terminais.id_dispositivo')
            ->select(
                'terminais.id as idterm',
                'terminais.terminal',
                'terminais.gabinete',
                'dispositivos.id as iddisp',
                'dispositivos.dispositivo',
                'dispositivos.jogo'
            )
            ->where('terminais.id_pdv', $request->id_dados)->get();

        return response()->json(['terminais' => $term_disp]);
    }

    public function deletePontoVenda(Request $request)
    {
        $id = $request->id;
        try {

            $bens = BemImobilizados::findOrFail($id);
            $novoStatus = $request->status;

            $bens->status = $novoStatus;
            $bens->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteTerminais(Request $request)
    {
        $idterm = $request->idterm;
        $iddisp = $request->iddisp;
        //echo $iddisp;
        //dd($iddisp);
        try {

            $Terminal_Save =  DB::table('terminais')
                ->where('id', $idterm)
                ->limit(1)
                ->update([
                    'id_pdv' => null,
                    'id_dispositivo' => null,
                    'status' => 1,
                ]);

            $Dispositivo_Save =  DB::table('dispositivos')
                ->where('id', $iddisp)
                ->limit(1)
                ->update([
                    'id_pdv' => null,
                    'status' => 1,
                ]);


            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    //fornecedores
    public function indexFornecedores()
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
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.uf',
                'endereco.cidade',
                'endereco.cep',
                'endereco.bairro',
                'endereco.complemento',
                'endereco.numero',
                'endereco.distrito',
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
            )->where('fornecedor.atua_forn', 'sim')->orderBy('fornecedor.id', 'desc')->get();

        return view('supplyChain.cadastros.fornecedores.index_fornecedores', ['fornecedores' => $fornecedores]);
    }

    public function cadFornecedores()
    {
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        return view('supplyChain.cadastros.fornecedores.cad_fornecedores', ['cidades' => $Cidades, 'estados' => $Uf, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor]);
    }

    public function createFornecedores(Request $request)
    {

        // dd($request);
        try {

            $endereco = null;
            $contato_fornecedor = null;
            $Contato_adicional_fornecedor = null;

            $endereco = DB::table('endereco')->insertGetId([
                'endereco' => $request->validationEnd,
                'uf' => $request->validationUF,
                'cidade' => $request->validationCid,
                'cep' => $request->validationCep,
                'bairro' => $request->validationBairro,
                'complemento' => $request->validationCompl,
                'numero' => $request->validationNum,
                'distrito' => $request->validationdistrito
            ]);

            //dd($endereco);
            // $lastEndId = $endereco->id;

            $contato_fornecedor = DB::table('contato_fornecedor')->insertGetId([
                'telefone' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationTel),
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCel),
                'email' => $request->validationEmail,
                'informacao_contato' => $request->validationInfoC,
            ]);

            //$contatoF_Save = Contato_fornecedor::create($contato_fornecedor);
            //$lastContatoFId = $contato_fornecedor->id;

            $Contato_adicional_fornecedor = DB::table('contato_adicional_fornecedor')->insertGetId([
                'nome' => $request->validationNomeAd,
                'email' => $request->validationEmailAd,
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelAd),
            ]);

            //$contatoAdF_Save = Contato_adicional_fornecedor::create($Contato_adicional_fornecedor);
            // $lastContatoAdFId = $Contato_adicional_fornecedor->id;

            //dd($lastContatoAdFId);

            $fornrcedor = DB::table('fornecedor')->insert([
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
                'contato_adicional_fornecedor_id' => $Contato_adicional_fornecedor,
                'contato_fornecedor_id' => $contato_fornecedor,
                'endereco_id' => $endereco,
                'atua_forn' => 'sim',
                'obs' => $request->validationObs,
            ]);

            // dd($fornrcedor);

            return redirect()->route('fornecedores_index')->with('success', 'fornecedor Inserido com Sucesso');
        } catch (\Exception $e) {
            return redirect()->route('fornecedores_index')->with('error', 'Erro: ' . $e->getMessage());
        }
    }

    public function DetalhesFornecedores(Request $request)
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
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.uf',
                'endereco.cidade',
                'endereco.cep',
                'endereco.bairro',
                'endereco.complemento',
                'endereco.numero',
                'endereco.distrito',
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
            )->where('fornecedor.atua_forn', 'sim')->orderBy('fornecedor.id', 'desc')->get();

        return response()->json(['fornecedores' => $fornecedores]);
    }

    function formatCnpjCpf($value)
    {
        $CPF_LENGTH = 11;
        $cnpj_cpf = preg_replace("/\D/", '', $value);

        if (strlen($cnpj_cpf) === $CPF_LENGTH) {
            return preg_replace("/(\d{3})(\d{3})(\d{3})(\d{2})/", "\$1.\$2.\$3-\$4", $cnpj_cpf);
        }

        return preg_replace("/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/", "\$1.\$2.\$3/\$4-\$5", $cnpj_cpf);
    }

    function telefone($n)
    {
        $tam = strlen(preg_replace("/[^0-9]/", "", $n));

        if ($tam == 13) {
            // COM CÓDIGO DE ÁREA NACIONAL E DO PAIS e 9 dígitos
            return "+" . substr($n, 0, $tam - 11) . " (" . substr($n, $tam - 11, 2) . ") " . substr($n, $tam - 9, 5) . "-" . substr($n, -4);
        }
        if ($tam == 12) {
            // COM CÓDIGO DE ÁREA NACIONAL E DO PAIS
            return "+" . substr($n, 0, $tam - 10) . " (" . substr($n, $tam - 10, 2) . ") " . substr($n, $tam - 8, 4) . "-" . substr($n, -4);
        }
        if ($tam == 11) {
            // COM CÓDIGO DE ÁREA NACIONAL e 9 dígitos
            return " (" . substr($n, 0, 2) . ") " . substr($n, 2, 5) . "-" . substr($n, 7, 11);
        }
        if ($tam == 10) {
            // COM CÓDIGO DE ÁREA NACIONAL
            return " (" . substr($n, 0, 2) . ") " . substr($n, 2, 4) . "-" . substr($n, 6, 10);
        }
        if ($tam <= 9) {
            // SEM CÓDIGO DE ÁREA
            return substr($n, 0, $tam - 4) . "-" . substr($n, -4);
        }
    }

    public function editFornecedores($id)
    {
        // dd($request);
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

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
                'endereco.distrito',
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

        if ($fornecedores->cpf == null || $fornecedores->cpf == 'undefined') {
            $documento = $fornecedores->cnpj;
        } else {
            $documento = $fornecedores->cpf;
        }

        $retorno_mask_doc = $this->formatCnpjCpf($documento);
        $retorno_tel = $fornecedores->telefone != null ? $this->telefone($fornecedores->telefone) : '';
        $retorno_celular = $fornecedores->celular != null ? $this->telefone($fornecedores->celular) : '';
        $retorno_celularad = $fornecedores->celularad != null ? $this->telefone($fornecedores->celularad) : '';

        return view('supplyChain.cadastros.fornecedores.edit_fornecedores', ['cidades' => $Cidades, 'estados' => $Uf, 'retorno_celularad' => $retorno_celularad, 'retorno_celular' => $retorno_celular, 'retorno_tel' => $retorno_tel, 'documento' => $retorno_mask_doc, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor, 'fornecedores' => $fornecedores]);
    }

    public function viewFornecedores($id)
    {
        // dd($request);
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        $fornecedores = DB::table('fornecedor')
            ->join('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->join('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->join('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
            ->leftjoin('estados', 'estados.cod_estados', '=', 'endereco.uf')
            ->leftjoin('cidades', 'cidades.cod_cidades', '=', 'endereco.cidade')
            ->select(
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.rg',
                'fornecedor.orgao_emissor',
                'fornecedor.nome as nome_empresa',
                'fornecedor.nome_fantasia',
                'fornecedor.atua_cliente',
                'fornecedor.atua_forn',
                'fornecedor.atua_transp',
                'fornecedor.obs',
                'fornecedor.status',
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
                'endereco.distrito',
                'estados.*',
                'cidades.*',
                'cidades.nome as nome_cidade',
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
            ->orderBy('fornecedor.id', 'desc')
            ->first();

        //dd($fornecedores);


        if ($fornecedores->cpf == null || $fornecedores->cpf == 'undefined') {
            $documento = $fornecedores->cnpj;
        } else {
            $documento = $fornecedores->cpf;
        }

        $retorno_mask_doc = $this->formatCnpjCpf($documento);
        $retorno_tel = $fornecedores->telefone != null ? $this->telefone($fornecedores->telefone) : '';
        $retorno_celular = $fornecedores->celular != null ? $this->telefone($fornecedores->celular) : '';
        $retorno_celularad = $fornecedores->celularad != null ? $this->telefone($fornecedores->celularad) : '';

        //dd($retorno_tel);

        return view('supplyChain.cadastros.fornecedores.view_fornecedores', ['cidades' => $Cidades, 'estados' => $Uf, 'retorno_celularad' => $retorno_celularad, 'retorno_celular' => $retorno_celular, 'retorno_tel' => $retorno_tel, 'documento' => $retorno_mask_doc, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor, 'fornecedores' => $fornecedores]);
    }

    public function updateFornecedores(Request $request)
    {

        // dd($request);

        try {

            $lastEndId = null;
            $lastContatoFId = null;
            $lastContatoAdFId = null;

            $updateEnd = Endereco::findOrFail($request->id_end);
            $updateEnd->update(array_filter([
                'endereco' => $request->validationEnd,
                'uf' => $request->validationUF,
                'cidade' => $request->validationCid,
                'cep' => $request->validationCep,
                'bairro' => $request->validationBairro,
                'complemento' => $request->validationCompl,
                'numero' => $request->validationNum,
                'distrito' => $request->validationdistrito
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


            $updateFornecedor =  DB::table('fornecedor')
                ->where('id', $request->id)
                ->limit(1)
                ->update([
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
                    'atua_forn' => 'sim',
                    'obs' => $request->validationObs,
                    'status' => 1,
                ]);

            // dd($updateFornecedor);

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteFornecedores(Request $request)
    {
        $id = $request->id;
        try {

            $forn = Fornecedores::findOrFail($id);
            $novoStatus = $request->status;

            $forn->status = $novoStatus;
            $forn->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    //transportadora
    public function indexTransportadora()
    {

        return view('supplyChain.cadastros.transportadora.index_transportadora');
    }

    public function cadTransportadora()
    {
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        return view('supplyChain.cadastros.transportadora.cad_transportadora', ['cidades' => $Cidades, 'estados' => $Uf, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor]);
    }

    public function createTransportadora(Request $request)
    {

        try {

            $enderecoTransp = null;
            $contato_Transp = null;
            $contato_adicional_Transp = null;

            $enderecoTransp = DB::table('endereco')->insertGetId([
                'endereco' => $request->validationEndTransp,
                'uf' => $request->validationUFTransp,
                'cidade' => $request->validationCidTransp,
                'cep' => $request->validationCepTransp,
                'bairro' => $request->validationBairroTransp,
                'complemento' => $request->validationComplTransp,
                'numero' => $request->validationNumTransp,
                'distrito' => $request->validationdistritoTransp
            ]);
            //$lastEndIdTransp = $enderecoTransp->id;

            $contato_Transp = DB::table('contato_fornecedor')->insertGetId([
                'telefone' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationTelTransp),
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelTransp),
                'email' => $request->validationEmailTransp,
                'informacao_contato' => $request->validationInfoCTransp,
            ]);;

            //$contatoF_Save = Contato_fornecedor::create($contato_fornecedor);
            //$lastContatoFIdTransp = $contato_Transp->id;

            $contato_adicional_Transp = DB::table('contato_adicional_fornecedor')->insertGetId([
                'nome' => $request->validationNomeAdTransp,
                'email' => $request->validationEmailAdTransp,
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelAdTransp),
            ]);

            //$contatoAdF_Save = Contato_adicional_fornecedor::create($Contato_adicional_fornecedor);
            //$lastContatoAdFIdTransp = $Contato_adicional_Transp->id;

            //dd($lastContatoAdFId);

            $Transp = DB::table('fornecedor')->insert([
                'cnpj'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCNPJTransp),
                'cpf'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCPFTransp),
                'inscricao_estadual' => $request->validationIETransp,
                'id_estrangeiro' => null,
                'rg' => $request->validationRGTransp,
                'orgao_emissor' => $request->validationOETransp,
                'nome' => $request->validationNomeTransp,
                'nome_fantasia' => $request->validationFantasiaTransp,
                'status' => 1,
                'tipo_fornecedor_id' => $request->validationTipo_pessoaTransp,
                'faturamento_fornecedor_id' => 1,
                'indicador_ie_fornecedor_id' => $request->validationContribuinteTransp,
                'contato_adicional_fornecedor_id' => $contato_adicional_Transp,
                'contato_fornecedor_id' => $contato_Transp,
                'endereco_id' => $enderecoTransp,
                'atua_cliente' =>  'nao',
                'atua_forn' => 'nao',
                'atua_transp' => 'sim',
                'obs' => $request->validationObsTransp,
            ]);

            // dd($Transp);

            return redirect()->route('transportadora_index')->with('success', 'Transportadora Inserido com Sucesso');
        } catch (\Exception $e) {
            return redirect()->route('transportadora_index')->with('error', 'Erro: ' . $e->getMessage());
        }
    }

    public function DetalhesTransportadora(Request $request)
    {
        $transp = DB::table('fornecedor')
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
                'fornecedor.nome as nome_transp',
                'fornecedor.nome_fantasia',
                'fornecedor.atua_cliente',
                'fornecedor.atua_forn',
                'fornecedor.atua_transp',
                'fornecedor.obs',
                'fornecedor.status',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.uf',
                'endereco.cidade',
                'endereco.cep',
                'endereco.bairro',
                'endereco.complemento',
                'endereco.numero',
                'endereco.distrito',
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
            )->where('fornecedor.atua_transp', '=', 'sim')
            ->get();

        return response()->json(['transp' => $transp]);
    }

    public function editTransportadora($id)
    {

        // dd($request);
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        $transportadora = DB::table('fornecedor')
            ->join('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->join('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->join('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
            ->leftjoin('estados', 'estados.cod_estados', '=', 'endereco.uf')
            ->leftjoin('cidades', 'cidades.cod_cidades', '=', 'endereco.cidade')
            ->select(
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.rg',
                'fornecedor.orgao_emissor',
                'fornecedor.nome as nome_transp',
                'fornecedor.nome_fantasia',
                'fornecedor.atua_cliente',
                'fornecedor.atua_forn',
                'fornecedor.atua_transp',
                'fornecedor.obs',
                'fornecedor.status',
                'fornecedor.tipo_fornecedor_id',
                'fornecedor.indicador_ie_fornecedor_id',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.uf',
                'endereco.cidade',
                'endereco.cep as cep_transp',
                'endereco.bairro',
                'endereco.complemento',
                'endereco.numero',
                'endereco.distrito',
                'estados.*',
                'cidades.*',
                'cidades.nome as nome_cidade',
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

        // dd($transportadora);


        if ($transportadora->cpf == null || $transportadora->cpf == 'undefined') {
            $documento = $transportadora->cnpj;
        } else {
            $documento = $transportadora->cpf;
        }

        $retorno_mask_doc = $this->formatCnpjCpf($documento);
        $retorno_tel = $transportadora->telefone != null ? $this->telefone($transportadora->telefone) : '';
        $retorno_celular = $transportadora->celular != null ? $this->telefone($transportadora->celular) : '';
        $retorno_celularad = $transportadora->celularad != null ? $this->telefone($transportadora->celularad) : '';


        //dd($retorno_tel);

        return view('supplyChain.cadastros.transportadora.edit_transportadora', ['cidades' => $Cidades, 'estados' => $Uf, 'retorno_celularad' => $retorno_celularad, 'retorno_celular' => $retorno_celular, 'retorno_tel' => $retorno_tel, 'documento' => $retorno_mask_doc, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor, 'transportadora' => $transportadora]);
    }

    public function updateTransportadora(Request $request)
    {

        //dd($request);

        try {

            $updateEndTransp = Endereco::findOrFail($request->id_endTransp);
            $updateEndTransp->update(array_filter([
                'endereco' => $request->validationEndTransp,
                'uf' => $request->validationUFTransp,
                'cidade' => $request->validationCidTransp,
                'cep' => $request->validationCepTransp,
                'bairro' => $request->validationBairroTransp,
                'complemento' => $request->validationComplTransp,
                'numero' => $request->validationNumTransp,
                'distrito' => $request->validationdistritoTransp
            ]));


            $updateCont_Transp = Contato_fornecedor::findOrFail($request->id_cont_fornTransp);
            $updateCont_Transp->update(array_filter([
                'telefone' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationTelTransp),
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelTransp),
                'email' => $request->validationEmailTransp,
                'informacao_contato' => $request->validationInfoCTransp,
            ]));

            $updateCont_ad_Transp = Contato_adicional_fornecedor::findOrFail($request->id_cont_ad_fornTransp);
            $updateCont_ad_Transp->update(array_filter([
                'nome' => $request->validationNomeAdTransp,
                'email' => $request->validationEmailAdTransp,
                'celular' => str_replace([',', ' ', '.', '(', ')', '-'], '', $request->validationCelAdTransp),
            ]));


            $updateTransp =  DB::table('fornecedor')
                ->where('id', $request->idTransp)
                ->limit(1)
                ->update([
                    'cnpj'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCNPJTransp),
                    'cpf'  => str_replace([',', ' ', '.', '(', ')', '/', '-'], '', $request->validationCPFTransp),
                    'inscricao_estadual' => $request->validationIETransp,
                    'id_estrangeiro' => null,
                    'rg' => $request->validationRGTransp,
                    'orgao_emissor' => $request->validationOETransp,
                    'nome' => $request->validationNomeTransp,
                    'nome_fantasia' => $request->validationFantasiaTransp,
                    'tipo_fornecedor_id' => $request->validationTipo_pessoaTransp,
                    'faturamento_fornecedor_id' => 1,
                    'indicador_ie_fornecedor_id' => $request->validationContribuinteTransp,
                    'contato_adicional_fornecedor_id' => $request->id_cont_ad_fornTransp,
                    'contato_fornecedor_id' => $request->id_cont_fornTransp,
                    'endereco_id' => $request->id_endTransp,
                    'atua_cliente' =>  'nao',
                    'atua_forn' => 'nao',
                    'atua_transp' => 'sim',
                    'obs' => $request->validationObsTransp,
                    'status' => 1,
                ]);

            // dd($updateTransp);

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteTransportadora(Request $request)
    {
        $id = $request->id;
        try {

            $forn = Fornecedores::findOrFail($id);
            $novoStatus = $request->status;

            $forn->status = $novoStatus;
            $forn->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function getTerminal()
    {
        // Replace 'YOUR_API_KEY' with your OpenWeather API key
        $apiKey = 'YOUR_API_KEY';

        // Create a new Guzzle client instance
        $client = new Client();

        // API endpoint URL with your desired location and units (e.g., London, Metric units)
        $apiUrl = "https://www.geckobrasil.com/powerbi/pdv_maquinas/";

        try {
            // Make a GET request to the OpenWeather API
            $response = $client->get($apiUrl);

            // Get the response body as an array
            $data = json_decode($response->getBody(), true);



            //dd($data);

            // Handle the retrieved weather data as needed (e.g., pass it to a view)
            return $data;
        } catch (\Exception $e) {
            // Handle any errors that occur during the API request
            return view('api_error', ['error' => $e->getMessage()]);
        }
    }

    public function getDispJogo()
    {
        // Replace 'YOUR_API_KEY' with your OpenWeather API key
        $apiKey = 'YOUR_API_KEY';

        // Create a new Guzzle client instance
        $client = new Client();

        // API endpoint URL with your desired location and units (e.g., London, Metric units)
        $apiUrl = "https://www.geckobrasil.com/powerbi/pdv_maquinas/dispositivos.php";

        try {
            // Make a GET request to the OpenWeather API
            $response = $client->get($apiUrl);

            // Get the response body as an array
            $data = json_decode($response->getBody(), true);

            //dd($data);

            // Handle the retrieved weather data as needed (e.g., pass it to a view)
            return $data;
        } catch (\Exception $e) {
            // Handle any errors that occur during the API request
            return view('api_error', ['error' => $e->getMessage()]);
        }
    }

    //produtos
    public function indexProdutos()
    {
        $produtos = DB::table('produtos')
            ->leftjoin('lancamento_estoque', 'lancamento_estoque.lanc_produto_id', '=', 'produtos.id')
            ->leftjoin('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->leftjoin('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->leftjoin('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->leftjoin('fornecedor', 'fornecedor.id', '=', 'produtos.id_fornecedor')
            ->leftjoin('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->leftjoin('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->leftjoin('status', 'status.id', '=', 'produtos.id_status')
            ->select(
                'produtos.id',
                'produtos.id_unidade',
                'produtos.id_tipo_item',
                'produtos.nome_descricao',
                'produtos.sku',
                'produtos.id_fornecedor',
                'produtos.apelido',
                'produtos.cod_forn_nota',
                'produtos.preco',
                'produtos.ncm',
                'produtos.cest',
                'produtos.valor_ad',
                'produtos.icms',
                'produtos.ipi',
                'produtos.pis',
                'produtos.cofins',
                'produtos.icms_st',
                'produtos.pisco_monofasico',
                'produtos.distrito',
                'produtos.vendedor',
                'produtos.estoque_minimo',
                'produtos.estoque_maximo',
                'produtos.prazo_reposicao',
                'produtos.obs',
                'produtos.anexo',
                'produtos.id_status',
                'unidade_medidas.sigla as unidade_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem',
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.nome',
                'fornecedor.nome_fantasia',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.cep',
                'endereco.bairro',
                'endereco.numero',
                'contato_fornecedor.id as id_cont_forn',
                'contato_fornecedor.informacao_contato',
                'contato_fornecedor.telefone',
                'status.descricao as status_descricao'
            )->get();

        //dd($produtos);

        return view('supplyChain.cadastros.produtos.index_produtos', ['produtos' => $produtos]);
    }

    public function cadProdutos()
    {

        $length = 4;
        $sku = substr(str_shuffle(str_repeat($x = '0123456789', ceil($length / strlen($x)))), 1, $length);

        //$sku = 36;

        if (Produto::where('sku', '=', $sku)->exists()) {

            $sku = substr(str_shuffle(str_repeat($x = '0123456789', ceil($length / strlen($x)))), 1, $length);
            // user found
        }

        $conteudoTootip = "O conteúdo deste campo será copiado para o item da venda que por sua vez será usado nos documentos fiscais e nas impressão de rascunho de vendas.Apesar do campo não possuir um limite de tamanho, somente os primeiros 500 caracteres serão utilizados na NF-e / NFC-e. Os demais serão ignorados.";
        $tiposProduto = TipoProduto::where('id_status', 1)->get(); // apenas os ativos
        $tiposMedida = UnidadeMedida::where('id_status', 1)->get(); // apenas os ativos
        $origemTributo = OrigemTributos::where('id_status', 1)->get(); // apenas os ativos
        $tipoItem = TipoItem::where('id_status', 1)->get(); // apenas os ativos
        $fornecedores = Fornecedores::where('status', 1)->get();
        $status = DB::table('status')->get();

        return view('supplyChain.cadastros.produtos.cad_produtos', ['status' => $status, 'fornecedores_prod' => $fornecedores, 'sku' => $sku, 'tiposProduto' => $tiposProduto, 'tiposMedida' => $tiposMedida, 'origemTributo' => $origemTributo, 'tipoItem' => $tipoItem, 'maisInformacao' => $conteudoTootip]);
    }

    public function createProdutos(Request $request)
    {

        //dd($request);
        try {

            //\DB::enableQueryLog();

            // Upload da imagem
            if ($request->hasFile('imagemprod')) {
                $image = $request->file('imagemprod');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('produtos', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            $produto = DB::table('produtos')->insertGetId([
                'nome_descricao' => $request->desc_prod,
                'sku' => $request->codigosku_prod,
                'id_fornecedor' => $request->forn_prod,
                'id_unidade' => $request->id_unidadeprod,
                'preco' => null,
                'id_tipo_item' => $request->id_tipo_itemprod,
                'apelido' => $request->apelido_prod,
                'cod_forn_nota' => $request->cod_forn_prod,
                'ncm' => $request->ncmprod,
                'cest' => $request->cestprod,
                'valor_ad' => $request->valor_prod ? str_replace([',', '.'], '', $request->valor_prod) : null,
                'icms' => $request->icms_prod,
                'ipi' => $request->ipi_prod,
                'pis' => $request->pis_prod,
                'cofins' => $request->cofins_prod,
                'icms_st' => $request->icmsst_prod,
                'pisco_monofasico' => $request->piscoMonofasico_prod,
                'id_origem_tributo' => 0,
                'distrito' => $request->distrito_prod,
                'vendedor' => $request->vendedor_prod,
                'estoque_minimo' => $request->estoque_min,
                'estoque_maximo' => $request->estoque_max,
                'prazo_reposicao' => $request->prazo_rep,
                'id_status' => $request->status_prod,
                'obs' =>  $request->obs_prod,
                'anexo' => $imageName,
            ]);

            //dd($produto);

            // $prod_Save = Produto::create($produto);

            return redirect()->route('produtos_index')->with('success', 'Produto Inserido com Sucesso');
        } catch (\Exception $e) {
            return redirect()->route('produtos_index')->with('error', 'Erro: ' . $e->getMessage());
        }
    }

    public function DetalhesProdutos(Request $request)
    {
        // dd($request);

        $item_produto = $request->input('item_produto');
        $produtos = DB::table('produtos')
            ->leftjoin('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->leftjoin('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->leftjoin('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->select(
                'produtos.id',
                'produtos.nome_descricao',
                'produtos.sku',
                'produtos.apelido',
                'produtos.cod_forn_nota',
                'produtos.preco',
                'produtos.ncm',
                'produtos.cest',
                'produtos.valor_ad',
                'produtos.icms',
                'produtos.ipi',
                'produtos.pis',
                'produtos.cofins',
                'produtos.icms_st',
                'produtos.pisco_monofasico',
                'produtos.distrito',
                'produtos.estoque_minimo',
                'produtos.estoque_maximo',
                'unidade_medidas.sigla as unidade_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem'
            )
            ->where('produtos.id', $item_produto)
            ->first();


        return response()->json($produtos);
    }

    public function editProdutos($id)
    {
        $produto = DB::table('produtos')
            ->leftjoin('lancamento_estoque', 'lancamento_estoque.lanc_produto_id', '=', 'produtos.id')
            ->leftjoin('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->leftjoin('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->leftjoin('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->leftjoin('fornecedor', 'fornecedor.id', '=', 'produtos.id_fornecedor')
            ->leftjoin('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->leftjoin('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->leftjoin('status', 'status.id', '=', 'produtos.id_status')
            ->select(
                'produtos.id',
                'produtos.id_unidade',
                'produtos.id_tipo_item',
                'produtos.nome_descricao',
                'produtos.sku',
                'produtos.id_fornecedor',
                'produtos.apelido',
                'produtos.cod_forn_nota',
                'produtos.preco',
                'produtos.ncm',
                'produtos.cest',
                'produtos.valor_ad',
                'produtos.icms',
                'produtos.ipi',
                'produtos.pis',
                'produtos.cofins',
                'produtos.icms_st',
                'produtos.pisco_monofasico',
                'produtos.distrito',
                'produtos.vendedor',
                'produtos.estoque_minimo',
                'produtos.estoque_maximo',
                'produtos.prazo_reposicao',
                'produtos.obs',
                'produtos.anexo',
                'produtos.id_status',
                'unidade_medidas.descricao as unidade_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem',
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.nome',
                'fornecedor.nome_fantasia',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.cep',
                'endereco.bairro',
                'endereco.numero',
                'contato_fornecedor.id as id_cont_forn',
                'contato_fornecedor.informacao_contato',
                'contato_fornecedor.telefone',
                'status.descricao as status_descricao'
            )->where('produtos.id', $id)->first();

        $tiposMedida = UnidadeMedida::where('id_status', 1)->get(); // apenas os ativos
        $origemTributo = OrigemTributos::where('id_status', 1)->get();
        $tipoItem = TipoItem::where('id_status', 1)->get();
        $fornecedores = Fornecedores::where('status', 1)->get();
        $status = DB::table('status')->get();

        $preco = number_format($produto->preco / 100, 2, ",", ".");
        $valor_ad = number_format($produto->valor_ad / 100, 2, ",", ".");


        return view('supplyChain.cadastros.produtos.edit_produtos', ['status' => $status, 'fornecedores_prod' => $fornecedores, 'preco' => $preco, 'valor_ad' => $valor_ad, 'produto' => $produto, 'tiposMedida' => $tiposMedida, 'origemTributo' => $origemTributo, 'tipoItem' => $tipoItem]);
    }

    public function updateProdutos(Request $request)
    {
        //dd($request);

        try {

            // Upload da imagem
            if ($request->hasFile('imagemprod')) {
                $image = $request->file('imagemprod');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('produtos', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            // Recupera o produto existente pelo ID
            // $produto = Produto::findOrFail($request->idprodutos); // $id é o identificador do produto a ser atualizado

            if ($imageName == null) {

                $produto =  DB::table('produtos')
                    ->where('id', $request->idprodutos)
                    ->limit(1)
                    ->update([
                        'nome_descricao' => $request->desc_prod,
                        'sku' => $request->codigosku_prod,
                        'id_fornecedor' => $request->forn_prod,
                        'id_unidade' => $request->id_unidadeprod,
                        'preco' => null,
                        'id_tipo_item' => $request->id_tipo_itemprod,
                        'apelido' => $request->apelido_prod,
                        'cod_forn_nota' => $request->cod_forn_prod,
                        'ncm' => $request->ncmprod,
                        'cest' => $request->cestprod,
                        'valor_ad' => $request->valor_prod ? str_replace([',', '.'], '', $request->valor_prod) : null,
                        'icms' => $request->icms_prod,
                        'ipi' => $request->ipi_prod,
                        'pis' => $request->pis_prod,
                        'cofins' => $request->cofins_prod,
                        'icms_st' => $request->icmsst_prod,
                        'pisco_monofasico' => $request->piscoMonofasico_prod,
                        'id_origem_tributo' => 0,
                        'distrito' => $request->distrito_prod,
                        'vendedor' => $request->vendedor_prod,
                        'estoque_minimo' => $request->estoque_min,
                        'estoque_maximo' => $request->estoque_max,
                        'prazo_reposicao' => $request->prazo_rep,
                        'id_status' => $request->status_prod,
                        'obs' => $request->obs_prod,
                    ]);
            } else {

                $produto =  DB::table('produtos')
                    ->where('id', $request->idprodutos)
                    ->limit(1)
                    ->update([
                        'nome_descricao' => $request->desc_prod,
                        'sku' => $request->codigosku_prod,
                        'id_fornecedor' => $request->forn_prod,
                        'id_unidade' => $request->id_unidadeprod,
                        'preco' => null,
                        'id_tipo_item' => $request->id_tipo_itemprod,
                        'apelido' => $request->apelido_prod,
                        'cod_forn_nota' => $request->cod_forn_prod,
                        'ncm' => $request->ncmprod,
                        'cest' => $request->cestprod,
                        'valor_ad' => $request->valor_prod ? str_replace([',', '.'], '', $request->valor_prod) : null,
                        'icms' => $request->icms_prod,
                        'ipi' => $request->ipi_prod,
                        'pis' => $request->pis_prod,
                        'cofins' => $request->cofins_prod,
                        'icms_st' => $request->icmsst_prod,
                        'pisco_monofasico' => $request->piscoMonofasico_prod,
                        'id_origem_tributo' => 0,
                        'distrito' => $request->distrito_prod,
                        'vendedor' => $request->vendedor_prod,
                        'estoque_minimo' => $request->estoque_min,
                        'estoque_maximo' => $request->estoque_max,
                        'prazo_reposicao' => $request->prazo_rep,
                        'id_status' => $request->status_prod,
                        'obs' => $request->obs_prod,
                        'anexo' => $imageName,
                    ]);
            }

            // dd($produto);


            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deleteProdutos(Request $request)
    {
        $id = $request->id;
        try {

            $prod = Produto::findOrFail($id);
            //dd($prod);
            $novoStatus = $request->status;

            $prod->id_status = $novoStatus;
            $prod->save();

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function viewProdutos($id)
    {

        $produto = DB::table('produtos')
            ->leftjoin('lancamento_estoque', 'lancamento_estoque.lanc_produto_id', '=', 'produtos.id')
            ->leftjoin('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->leftjoin('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->leftjoin('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->leftjoin('fornecedor', 'fornecedor.id', '=', 'produtos.id_fornecedor')
            ->leftjoin('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
            ->leftjoin('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
            ->leftjoin('status', 'status.id', '=', 'produtos.id_status')
            ->select(
                'produtos.id',
                'produtos.id_unidade',
                'produtos.id_tipo_item',
                'produtos.nome_descricao',
                'produtos.sku',
                'produtos.id_fornecedor',
                'produtos.apelido',
                'produtos.cod_forn_nota',
                'produtos.preco',
                'produtos.ncm',
                'produtos.cest',
                'produtos.valor_ad',
                'produtos.icms',
                'produtos.ipi',
                'produtos.pis',
                'produtos.cofins',
                'produtos.icms_st',
                'produtos.pisco_monofasico',
                'produtos.distrito',
                'produtos.vendedor',
                'produtos.estoque_minimo',
                'produtos.estoque_maximo',
                'produtos.prazo_reposicao',
                'produtos.obs',
                'produtos.anexo',
                'produtos.id_status',
                'unidade_medidas.descricao as unidade_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem',
                'fornecedor.id as id_fornecedor',
                'fornecedor.cnpj',
                'fornecedor.cpf',
                'fornecedor.inscricao_estadual',
                'fornecedor.nome',
                'fornecedor.nome_fantasia',
                'endereco.id as id_end',
                'endereco.endereco',
                'endereco.cep',
                'endereco.bairro',
                'endereco.numero',
                'contato_fornecedor.id as id_cont_forn',
                'contato_fornecedor.informacao_contato',
                'contato_fornecedor.telefone',
                'status.descricao as status_descricao'
            )->where('produtos.id', $id)->first();

        //dd($produto);

        $tiposMedida = UnidadeMedida::where('id_status', 1)->get(); // apenas os ativos
        $origemTributo = OrigemTributos::where('id_status', 1)->get();
        $tipoItem = TipoItem::where('id_status', 1)->get();
        $fornecedores = Fornecedores::where('status', 1)->get();
        $status = DB::table('status')->get();

        $preco = number_format($produto->preco / 100, 2, ",", ".");
        $valor_ad = number_format($produto->valor_ad / 100, 2, ",", ".");

        return view('supplyChain.cadastros.produtos.view_produtos', ['status' => $status, 'fornecedores_prod' => $fornecedores, 'preco' => $preco, 'valor_ad' => $valor_ad, 'produto' => $produto, 'tiposMedida' => $tiposMedida, 'origemTributo' => $origemTributo, 'tipoItem' => $tipoItem]);
    }

    public function pegarFornecedor(Request $request)
    {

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
                'endereco.distrito',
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
            ->where('fornecedor.id', $request->idforn_prod)
            ->first();

        // dd($fornecedores->cpf );

        if ($fornecedores->cpf == null || $fornecedores->cpf == 'undefined') {

            $documento = $fornecedores->cnpj;
        } else {

            $documento = $fornecedores->cpf;
        }

        $retorno_doc = $this->formatCnpjCpf($documento);

        return response()->json(['dadosFornecedor' => $fornecedores, 'retorno_doc' => $retorno_doc]);
    }

    public function pegarUfEstado(Request $request)
    {
        $resultcid = DB::table('cidades')->where('estados_cod_estados', '=', $request->uf)->get();

        return response()->json(['resultcid' => $resultcid]);
    }

    //pedidos Compra
    public function indexPedidoCompra()
    {

        $pedidos_det = DB::table('pedido_detalhe_compra')
            ->leftjoin('pedido_compra', 'pedido_compra.id', '=', 'pedido_detalhe_compra.det_id_pedido')
            ->leftjoin('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->leftJoin('fornecedor', 'fornecedor.id', '=', 'pedido_compra.id_fornecedor')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
            ->select(
                'pedido_compra.id as ped_id',
                'pedido_compra.id_fornecedor as ped_id_fornecedor',
                'pedido_compra.id_centro_custo as ped_id_centro_custo',
                'pedido_compra.id_deposito as ped_id_deposito',
                'pedido_compra.dt_pedido_compra as ped_dt_pedido_compra',
                'pedido_compra.tipo_compra as ped_tipo_compra',
                'pedido_compra.cond_pag as ped_cond_pag',
                'pedido_compra.frete as ped_frete',
                'pedido_compra.prazo_entrega as ped_prazo_entrega',
                'pedido_compra.n_itens as ped_n_itens',
                'pedido_compra.soma_qtdes as ped_n_itens',
                'pedido_compra.valor_total_tributos as ped_valor_total_tributos',
                'pedido_compra.valor_total_produtos as ped_valor_total_produtos',
                'pedido_compra.valor_total_pedido as ped_valor_total_pedido',
                'pedido_compra.status as ped_status',
                'centro_custo.id as centro_custo_id',
                'centro_custo.codigo as centro_custo_codigo',
                'centro_custo.nome_centro_custo as cc_nome_centro_custo',
                'pedido_detalhe_compra.det_vlr_uni as pdc_det_vlr_uni',
                'pedido_detalhe_compra.det_valor_tot_prod as pdc_det_valor_tot_prod',
                'pedido_detalhe_compra.det_quantidade as pdc_det_quantidade',
                'pedido_detalhe_compra.id as pdc_id',
                'pedido_detalhe_compra.det_ipi_perc as det_ipi_perc',
                'pedido_detalhe_compra.det_ipi_vlr as det_ipi_vlr',
                'pedido_detalhe_compra.det_pis_vlr as det_pis_vlr',
                'pedido_detalhe_compra.det_pis_perc as det_pis_perc',
                'pedido_detalhe_compra.det_icms_perc as det_icms_perc',
                'pedido_detalhe_compra.det_icms_vlr as det_icms_vlr',
                'pedido_detalhe_compra.det_icms_vlr as det_cofins_perc',
                'pedido_detalhe_compra.det_icms_vlr as det_cofins_vlr',
                'produtos.id as prod_id',
                'produtos.nome_descricao as prod_nome_descricao',
                'produtos.sku as prod_sku',
                'produtos.ncm as prod_ncm',
                'produtos.icms as prod_icms',
                'produtos.ipi as prod_ipi',
                'produtos.pis as prod_pis',
                'produtos.cofins as prod_cofins',
                'produtos.icms_st as prod_icms_st',
                'produtos.pisco_monofasico as prod_pisco_monofasico',
                'produtos.estoque_minimo as prod_estoque_minimo',
                'produtos.estoque_maximo as prod_estoque_maximo',
            )->get();

        //dd($pedidos_det);

        return view('supplyChain.movimentacao.pedido_compra.index_teste', ['pedidos' => $pedidos_det]);
    }

    public function cadPedidoCompra()
    {

        $fornecedores = Fornecedores::where('status', 1)->get();
        $produtos = DB::table('produtos')->get();
        $cc_agrupado = DB::table('centro_custo')->where('status', 1)->get();
        $pedidosCompra = optional(DB::table('pedido_compra')->orderBy('id', 'desc')->first());
        $lastPedId = $pedidosCompra->id;
        $novo_pedi_compra = $lastPedId + 1;
        $deposito = DB::table('depositos')->get();

        return view('supplyChain.movimentacao.pedido_compra.cad_pedidosCompra', ['depositos' => $deposito, 'produtos' => $produtos, 'fornecedores_prod' => $fornecedores, 'venda' => $novo_pedi_compra, 'cc_agrupado' => $cc_agrupado]);
    }

    public function createPedidoCompra(Request $request)
    {

        try {

            $pedidos = DB::table('pedido_compra')->insertGetId([
                'id_fornecedor' => $request->forn_prod,
                'id_centro_custo' => $request->ccagrupado,
                'id_deposito' => $request->depositos,
                'dt_pedido_compra' => $request->dt_ped_compra,
                'tipo_compra' => $request->tipo_compra,
                'cond_pag' => $request->cond_ped_compra,
                'frete' => $request->frete_ped_compra,
                'prazo_entrega' => $request->prazo_ped_compra,
                'n_itens' => $request->validationNitens,
                'soma_qtdes' => $request->validationSomaQtdes,
                'valor_total_produtos' => $request->validationTotalProds,
                'valor_total_pedido' => $request->validationTotalVenda,
                'valor_total_tributos' => $request->validationimp,
                'status' => '1',
            ]);

            $produtos = json_decode($request->produtos, TRUE);

            foreach ($produtos as $valor) {

                DB::table('pedido_detalhe_compra')->insert([

                    'det_id_produtos' => $valor["idProduto"],
                    'det_id_pedido' => $pedidos,
                    'det_quantidade' => $valor["qtd"],
                    'det_vlr_uni' => $valor["vlr_uni"],
                    'det_valor_tot_prod' => $valor["total"],
                    'det_valor_tot_tributos' => $valor["tributosprod"],
                    'det_ipi_perc' => $valor["ipi_perc"],
                    'det_ipi_vlr' => $valor["ipi_vlr"],
                    'det_pis_vlr' => $valor["pis_prod"],
                    'det_pis_perc' => $valor["pis_prod_percent"],
                    'det_icms_perc' => $valor["icms_perc"],
                    'det_icms_vlr' => $valor["icms_vlr"],
                    'det_cofins_perc' => $valor["cofins_prod_percent"],
                    'det_cofins_vlr' => $valor["cofins_prod"],

                ]);
            }

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function DetalhesPedidoCompra(Request $request)
    {

        $pedidos_det = DB::table('pedido_detalhe_compra')
            ->leftjoin('pedido_compra', 'pedido_compra.id', '=', 'pedido_detalhe_compra.det_id_pedido')
            ->leftjoin('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->leftJoin('fornecedor', 'fornecedor.id', '=', 'pedido_compra.id_fornecedor')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
            ->select(
                'pedido_compra.id as ped_id',
                'pedido_compra.id_fornecedor as ped_id_fornecedor',
                'pedido_compra.id_centro_custo as ped_id_centro_custo',
                'pedido_compra.id_deposito as ped_id_deposito',
                'pedido_compra.dt_pedido_compra as ped_dt_pedido_compra',
                'pedido_compra.tipo_compra as ped_tipo_compra',
                'pedido_compra.cond_pag as ped_cond_pag',
                'pedido_compra.frete as ped_frete',
                'pedido_compra.prazo_entrega as ped_prazo_entrega',
                'pedido_compra.n_itens as ped_n_itens',
                'pedido_compra.soma_qtdes as ped_n_itens',
                'pedido_compra.valor_total_tributos as ped_valor_total_tributos',
                'pedido_compra.valor_total_produtos as ped_valor_total_produtos',
                'pedido_compra.valor_total_pedido as ped_valor_total_pedido',
                'pedido_compra.status as ped_status',
                'centro_custo.id as centro_custo_id',
                'centro_custo.codigo as centro_custo_codigo',
                'centro_custo.nome_centro_custo as cc_nome_centro_custo',
                'pedido_detalhe_compra.det_vlr_uni as pdc_det_vlr_uni',
                'pedido_detalhe_compra.det_valor_tot_prod as pdc_det_valor_tot_prod',
                'pedido_detalhe_compra.det_quantidade as pdc_det_quantidade',
                'pedido_detalhe_compra.id as pdc_id',
                'pedido_detalhe_compra.det_ipi_perc as det_ipi_perc',
                'pedido_detalhe_compra.det_ipi_vlr as det_ipi_vlr',
                'pedido_detalhe_compra.det_pis_vlr as det_pis_vlr',
                'pedido_detalhe_compra.det_pis_perc as det_pis_perc',
                'pedido_detalhe_compra.det_icms_perc as det_icms_perc',
                'pedido_detalhe_compra.det_icms_vlr as det_icms_vlr',
                'pedido_detalhe_compra.det_icms_vlr as det_cofins_perc',
                'pedido_detalhe_compra.det_icms_vlr as det_cofins_vlr',
                'produtos.id as prod_id',
                'produtos.nome_descricao as prod_nome_descricao',
                'produtos.sku as prod_sku',
                'produtos.ncm as prod_ncm',
                'produtos.icms as prod_icms',
                'produtos.ipi as prod_ipi',
                'produtos.pis as prod_pis',
                'produtos.cofins as prod_cofins',
                'produtos.icms_st as prod_icms_st',
                'produtos.pisco_monofasico as prod_pisco_monofasico',
                'produtos.estoque_minimo as prod_estoque_minimo',
                'produtos.estoque_maximo as prod_estoque_maximo',
            );

        if ($request->dataId == 2 || $request->dataId == 1 || $request->dataId == 3 || $request->dataId == 4) {
            $pedidos_det->where('pedido_compra.status', $request->dataId);
        }

        $pedidos_det = $pedidos_det->get();

        return response()->json(['pedidos' => $pedidos_det]);
    }

    public function editPedidoCompra($id)
    {
        //dd($id);

        $pedidos_edit = DB::table('pedido_compra')
            ->join('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
            ->select(
                'pedido_compra.id as ped_id',
                'pedido_compra.id_fornecedor as ped_id_fornecedor',
                'pedido_compra.id_centro_custo as ped_id_centro_custo',
                'pedido_compra.id_deposito as ped_id_deposito',
                'pedido_compra.dt_pedido_compra as ped_dt_pedido_compra',
                'pedido_compra.tipo_compra as ped_tipo_compra',
                'pedido_compra.cond_pag as ped_cond_pag',
                'pedido_compra.frete as ped_frete',
                'pedido_compra.prazo_entrega as ped_prazo_entrega',
                'pedido_compra.n_itens as ped_n_itens',
                'pedido_compra.soma_qtdes as ped_soma_qtdes',
                'pedido_compra.valor_total_tributos as ped_valor_total_tributos',
                'pedido_compra.valor_total_produtos as ped_valor_total_produtos',
                'pedido_compra.valor_total_pedido as ped_valor_total_pedido',
                'pedido_compra.status as ped_status',
                'centro_custo.id as centro_custo_id',
                'centro_custo.codigo as centro_custo_codigo',
                'centro_custo.nome_centro_custo as cc_nome_centro_custo'
            )->where('pedido_compra.id', $id)->first();



        $pedidos_det_edit = DB::table('pedido_detalhe_compra')
            ->join('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->select(
                'pedido_detalhe_compra.*',
                'produtos.*',
                'unidade_medidas.sigla as unidade_descricao'
            )->where('pedido_detalhe_compra.det_id_pedido', $pedidos_edit->ped_id)->get();

        //dd($pedidos_det_edit);


        $fornecedores_edit = DB::table('fornecedor')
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
                'endereco.distrito',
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
            ->where('fornecedor.id', $pedidos_edit->ped_id_fornecedor)
            ->first();


        $fornecedores = Fornecedores::where('status', 1)->get();
        $produtos = DB::table('produtos')->get();
        $cc_agrupado = DB::table('centro_custo')->where('status', 1)->get();


        return view('supplyChain.movimentacao.pedido_compra.edit_pedidoCompra', ['pedidos_det_edit' => $pedidos_det_edit, 'fornecedores_edit' => $fornecedores_edit, 'pedidos_edit' => $pedidos_edit, 'produtos' => $produtos, 'fornecedores_prod' => $fornecedores, 'cc_agrupado' => $cc_agrupado]);
    }

    public function updatePedidoCompra(Request $request)
    {

        // dd($request);
        try {

            $pedido_edit =  DB::table('pedido_compra')
                ->where('id', $request->id_ped)
                ->limit(1)
                ->update([
                    'id_fornecedor' => $request->forn_prod,
                    'id_centro_custo' => $request->ccagrupado,
                    'id_deposito' => 0,
                    'dt_pedido_compra' => $request->dt_ped_compra,
                    'tipo_compra' => $request->tipo_compra,
                    'cond_pag' => $request->cond_ped_compra,
                    'frete' => $request->frete_ped_compra,
                    'prazo_entrega' => $request->prazo_ped_compra,
                    'n_itens' => $request->validationNitens,
                    'soma_qtdes' => $request->validationSomaQtdes,
                    'valor_total_tributos' => $request->validationimp,
                    'valor_total_produtos' => $request->validationTotalProds,
                    'valor_total_pedido' => $request->validationTotalVenda,
                ]);

            $produtos = json_decode($request->produtos, TRUE);

            foreach ($produtos as $valor) {

                DB::table('pedido_detalhe_compra')->insert([

                    'det_id_produtos' => $valor["idProduto"],
                    'det_id_pedido' => $request->id_ped,
                    'det_quantidade' => $valor["qtd"],
                    'det_vlr_uni' => $valor["vlr_uni"],
                    'det_valor_tot_prod' => $valor["total"],
                    'det_valor_tot_tributos' => $valor["tributosprod"],
                    'det_ipi_perc' => $valor["ipi_perc"],
                    'det_ipi_vlr' => $valor["ipi_vlr"],
                    'det_pis_vlr' => $valor["pis_prod"],
                    'det_pis_perc' => $valor["pis_prod_percent"],
                    'det_icms_perc' => $valor["icms_perc"],
                    'det_icms_vlr' => $valor["icms_vlr"],
                    'det_cofins_perc' => $valor["cofins_prod_percent"],
                    'det_cofins_vlr' => $valor["cofins_prod"],

                ]);
            }

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function deletePedidoCompra(Request $request)
    {

        //dd($request);

        $idprod = $request->idprod;
        $idped = $request->idped;


        $delete_prod_ped = DB::table('pedido_detalhe_compra')->where([['det_id_produtos', $idprod], ['det_id_pedido', $idped]])->delete();

        $dadosatualizados = $pedidos_det_edit = DB::table('pedido_detalhe_compra')
            ->join('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->select(
                'pedido_detalhe_compra.*',
                'produtos.*',
                'unidade_medidas.sigla as unidade_descricao'
            )->where('pedido_detalhe_compra.det_id_pedido', $idped)->get();

        return response()->json($dadosatualizados);
    }

    public function updateStatusPedidoCompra(Request $request)
    {
        //dd($request); 

        try {

            $pedido_aprv =  DB::table('pedido_compra')
                ->where('id', $request->idped)
                ->limit(1)
                ->update([
                    'status' => $request->status,
                ]);

            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function viewPedidoCompra($id)
    {

        dd($id);
    }

    public function readXml($value)
    {

        $filePath = storage_path('/app/public/xml/' . $value); // Update with the actual path to your XML file    



        if (File::exists($filePath)) {

            dd($filePath);

            $xmlString = File::get($filePath);
            $xml = new SimpleXMLElement($xmlString);
            dd($xml);

            $dadosNota = $xml->NFe->infNFe->ide;
            $dadosFornecedor = $xml->NFe->infNFe->emit;
            $endFornecedor = $xml->NFe->infNFe->emit->enderEmit;
            $dadosProdutos = $xml->NFe->infNFe->det->prod;
            $dadosImpostos = $xml->NFe->infNFe->imposto;

            /*// Process the XML data as needed
                // Example: Retrieve values from specific elements
                //$title = (string) $xml->NFe;

                dd($xml->NFe->infNFe->ide);

            // $author = (string) $xml->author;*/

            //Return the extracted data or perform any further actions
            return response()->json([
                'dadosNota' => $dadosNota,
                'dadosFornecedor' => $dadosFornecedor,
                'endFornecedor' => $endFornecedor,
                'dadosProdutos' => $dadosProdutos,
            ]);
        }

        return response()->json(['error' => 'XML file not found.']);
    }

    public function indexEntradaMercadoria()
    {
        $lanc =  DB::table('lancamento_estoque_novo')
            ->join('produtos', 'produtos.id', '=', 'lancamento_estoque_novo.id_produto')
            ->join('depositos', 'depositos.id', '=', 'lancamento_estoque_novo.id_deposito')
            ->select('lancamento_estoque_novo.*',
                'produtos.nome_descricao',
                'depositos.id as deposito_id',
                'depositos.nome as deposito_nome')->get();

                //dd($lanc);

        return view('supplyChain.movimentacao.entrada_mercadoria.index_entradaMercadoria', ['lancamento' => $lanc]);
    }

    public function cadEntradaMercadoria()
    {
        $pedidos = DB::table('pedido_compra')->get();

        return view('supplyChain.movimentacao.entrada_mercadoria.cad_entradaMercadoria', ['pedidos_compra' => $pedidos]);
    }

    public function createEntradaMercadoria(Request $request)
    {

        try {

            // Upload da imagem
            if ($request->hasFile('arquivo_nfe')) {
                $image = $request->file('arquivo_nfe');
                $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
                $image->storeAs('xml', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`
            } else {
                $imageName = null; // Caso não tenha imagem, define como null
            }

            $produtos = json_decode($request->salvarprod, TRUE);

            //dd($produtos);

            foreach ($produtos as $valor) {

                DB::table('lancamento_estoque_novo')->insert([

                    'id_deposito' => $request->tipo_ped,
                    'id_produto' => $valor["idProduto"],
                    'id_pedido' => $request->n_ped_compra,
                    'num_nfe' => $request->numnfe,
                    'quantidade' => $valor["quant_nota"],
                    'tipo_lanc' => $request->tipoentrada,
                    'obc_lanc' => 'Entrada de Mercadorias pelo sistema automatico',
                    'anexo_xml_nfe' => $imageName

                ]);
            }


            return response()->json('success');
        } catch (\Exception $e) {
            return response()->json('error');
        }
    }

    public function DetalhesEntradaMercadoria(Request $request)
    {
        //dd($request);      

        $pedidos_det = DB::table('pedido_detalhe_compra')
            ->join('pedido_compra', 'pedido_compra.id', '=', 'pedido_detalhe_compra.det_id_pedido')
            ->join('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_compra.id_fornecedor')
            ->join('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
            ->join('depositos', 'depositos.id', '=', 'pedido_compra.id_deposito')
            ->select(
                'pedido_detalhe_compra.*',
                'pedido_compra.id as ped_id',
                'pedido_compra.id_deposito as ped_id_deposito',
                'produtos.*',
                'depositos.id as deposito_id',
                'depositos.nome as deposito_nome',
            )->where('pedido_compra.id', $request->n_ped_compra)->get();


        // Upload da imagem
        if ($request->hasFile('xml')) {

            $image = $request->file('xml');
            $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension(); // Nome único para a imagem
            $image->storeAs('xml', $imageName, 'public'); // Armazena na pasta `storage/app/public/produtos`

            //dd($imageName);
        } else {
            dd('null');
            $imageName = null; // Caso não tenha imagem, define como null
        }


        //dd($imageName);

        $filePath = storage_path('/app/public/xml/' . $imageName);



        if (File::exists($filePath)) {

            // dd($filePath);

            $xmlString = File::get($filePath);
            $xml = new SimpleXMLElement($xmlString);

            //dd($xml);

            $dadosNota = $xml->NFe->infNFe->ide;
            $dadosFornecedor = $xml->NFe->infNFe->emit;
            $endFornecedor = $xml->NFe->infNFe->emit->enderEmit;
            $dadosProdutos = $xml->NFe->infNFe->det;

            $produtos = [];

            foreach ($dadosProdutos as $item) {

                $produtos[] = [
                    'xProd' => (string) $item->prod->xProd,
                    'NCM' => (string) $item->prod->NCM,
                    'CFOP' => (string) $item->prod->CFOP,
                    'uTrib' => (string) $item->prod->uTrib,
                    'qTrib' => (string) $item->prod->qTrib,
                    'vUnTrib' => (string) $item->prod->vUnCom,
                    'vProd' => (string) $item->prod->vProd
                ];
            }
        }

        return response()->json([
            'pedido_compra' => $pedidos_det,
            'dadosNota' => $dadosNota,
            'dadosFornecedor' => $dadosFornecedor,
            'endFornecedor' => $endFornecedor,
            'dadosProdutos' =>  $produtos
        ]);

        //return view('supplyChain.movimentacao.entrada_mercadoria.cad_entradaMercadoria', ['produtos' => $dadosProdutos, 'nota' => $dadosNota, 'fornecedor' => $dadosFornecedor, 'endfornecedor' => $endFornecedor])->render();


    }

    public function DetalhesEntradaMercadoriaManual(Request $request)
    {
        //dd($request);  

        $pedidos_edit = DB::table('pedido_compra')
            ->join('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
            ->join('depositos', 'depositos.id', '=', 'pedido_compra.id_deposito')
            ->select(
                'pedido_compra.id as ped_id',
                'pedido_compra.id_fornecedor as ped_id_fornecedor',
                'pedido_compra.id_centro_custo as ped_id_centro_custo',
                'pedido_compra.id_deposito as ped_id_deposito',
                'pedido_compra.dt_pedido_compra as ped_dt_pedido_compra',
                'pedido_compra.tipo_compra as ped_tipo_compra',
                'pedido_compra.cond_pag as ped_cond_pag',
                'pedido_compra.frete as ped_frete',
                'pedido_compra.prazo_entrega as ped_prazo_entrega',
                'pedido_compra.n_itens as ped_n_itens',
                'pedido_compra.soma_qtdes as ped_soma_qtdes',
                'pedido_compra.valor_total_tributos as ped_valor_total_tributos',
                'pedido_compra.valor_total_produtos as ped_valor_total_produtos',
                'pedido_compra.valor_total_pedido as ped_valor_total_pedido',
                'pedido_compra.status as ped_status',
                'centro_custo.id as centro_custo_id',
                'centro_custo.codigo as centro_custo_codigo',
                'centro_custo.nome_centro_custo as cc_nome_centro_custo',
                'depositos.id as deposito_id',
                'depositos.nome as deposito_nome',
            )->where('pedido_compra.id', $request->n_ped_compra)->first();



        $pedidos_det_edit = DB::table('pedido_detalhe_compra')
            ->join('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->select(
                'pedido_detalhe_compra.id as detalhe_id',
                'pedido_detalhe_compra.det_quantidade',
                'produtos.*',
                'unidade_medidas.sigla as unidade_descricao'
            )->where('pedido_detalhe_compra.det_id_pedido', $request->n_ped_compra)->get();

        //dd($pedidos_det_edit);


        $fornecedores_edit = DB::table('fornecedor')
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
                'endereco.distrito',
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
            ->where('fornecedor.id', $pedidos_edit->ped_id_fornecedor)
            ->first();





        return response()->json([
            'pedidos_edit' => $pedidos_edit,
            'produtos' => $pedidos_det_edit,
            'fornecedores_edit' => $fornecedores_edit
        ]);

        //return view('supplyChain.movimentacao.entrada_mercadoria.cad_entradaMercadoria', ['produtos' => $dadosProdutos, 'nota' => $dadosNota, 'fornecedor' => $dadosFornecedor, 'endfornecedor' => $endFornecedor])->render();


    }
}
