<?php

namespace App\Http\Controllers\Supplychain;

use Carbon\Carbon;
use SimpleXMLElement;
use App\Models\Status;
use GuzzleHttp\Client;
use App\Models\Produto;
use App\Models\Endereco;
use App\Models\TipoItem;
use App\Models\GrupoBens;
use App\Models\Terminais;
use Illuminate\View\View;
use App\Models\Gestao_PDV;
use App\Models\CentroCusto;
use App\Models\Contato_PDV;
use App\Models\Dispositivo;
use App\Models\IndicadorIE;
use App\Models\TipoProduto;
use Illuminate\Support\Str;
use App\Models\Comissao_PDV;
use App\Models\Endereco_PDV;
use App\Models\Fornecedores;
use Illuminate\Http\Request;
use App\Models\UnidadeMedida;
use App\Models\OrigemTributos;
use App\Models\TipoFornecedor;
use App\Models\BemImobilizados;
use Illuminate\Validation\Rule;
use Illuminate\Support\Composer;
use App\Models\Contato_fornecedor;
use App\Models\DadosCadatrais_PDV;
use App\Models\Lancamento_Estoque;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use App\Models\Contato_adicional_fornecedor;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Validator;



class SupplychainController extends Controller
{
    public function index()
    {
        //dd("teste");
        $bensImob = DB::table('bens_imobilizado')->get();

        // dd($bensImob);

        return view('supplychain.index', ['bensImob' => $bensImob]);
    }

    public function bens_imobilizados_index()
    {
        //dd('bens_imobilizados');

        return view('supplychain.cadastros.bensImobilizados.index_bens_imobilizados');
    }

    public function bens_imobilizados_cad()
    {
        $tipo_produto = DB::table('grupo_de_bens_imobilizados')->select('grupo', DB::raw('MIN(id) as id'))->distinct()->groupBy('grupo')->get();

        //dd($tipo_produto);

        return view('supplychain.cadastros.bensImobilizados.cad_bens_imobilizados', ['tipo_produto' => $tipo_produto]);
    }

    public function createBensImobilizados(Request $request)
    {
        $validated = $request->validate([
            'desc_produto'    => 'required|string|max:1000',
            'num_patrimonio'  => 'nullable|string|max:100',
            'tipo_produto'    => 'nullable|string|max:100',
            'medida'          => 'nullable|string|max:100',
            'qtd_pcs'         => 'nullable|string|max:100',
            'valo_unid'       => 'nullable|string|max:50',
            'valor_total'     => 'nullable|string|max:50',
            'data_aquisicao'  => 'nullable|date', // ou date_format:Y-m-d se vier formatado
            'data_ativacao'   => 'nullable|date',
            'doc_fiscal'      => 'nullable|string|max:1000',
            'xml_fiscal'      => 'nullable|string|max:2000',
            'uso_do_bem'      => 'nullable|string|max:50',
            'centro_custo'    => 'nullable|string|max:50',
            'local_inicial'   => 'nullable|string|max:500',
            'local_atual'     => 'nullable|string|max:500',
            'obs'             => 'nullable|string|max:3000',
            'anexo'           => 'nullable|string|max:1000',
            'status'          => 'nullable|integer|in:0,1,2',
        ]);

        // Upload da imagem
        $imageName = null;
        if ($request->hasFile('imagem')) {
            $image = $request->file('imagem');
            $imageName = Str::uuid() . '.' . $image->getClientOriginalExtension();
            $image->storeAs('bens', $imageName, 'public');
        }

        // Inserção no banco
        DB::table('bens_imobilizado')->insert([
            'num_patrimonio' => $validated['num_patrimonio'] ?? null,
            'desc_produto'   => $validated['desc_produto'],
            'tipo_produto'   => $validated['tipo_produto'] ?? null,
            'medida'         => $validated['medida'] ?? null,
            'qtd_pcs'        => $validated['qtd_pcs'] ?? null,
            'valo_unid'      => $validated['valo_unid'] ?? null,
            'valor_total'    => $validated['valor_total'] ?? null,
            'data_aquisicao' => $validated['data_aquisicao'] ?? null,
            'data_ativacao'  => $validated['data_ativacao'] ?? null,
            'doc_fiscal'     => $validated['doc_fiscal'] ?? null,
            'xml_fiscal'     => $validated['xml_fiscal'] ?? null,
            'uso_do_bem'     => $validated['uso_do_bem'] ?? null,
            'centro_custo'   => $validated['centro_custo'] ?? null,
            'local_inicial'  => $validated['local_inicial'] ?? null,
            'local_atual'    => $validated['local_atual'] ?? null,
            'obs'            => $validated['obs'] ?? null,
            'anexo'          => $imageName,
            'status'         => $validated['status'] ?? 1,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bem cadastrado com sucesso!',
        ]);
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
        return view('supplychain.cadastros.bensImobilizados.edit_bens_imobilizados', ['bensImobEdit' => $bensImobEdit, 'tipo_produto' => $tipo_produto]);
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

    public function pegarCentroCusto(Request $request)
    {

        $ccusto = DB::table('centro_custo')->where('tipo', '=', $request->uso_do_bem)->get();

        //dd($ccusto);

        return response()->json(['ccusto' => $ccusto]);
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


        return view('supplychain.cadastros.centro_custo.index_centro_custo', ['centro_custo' => $centro_custo, 'tipo' => $tipo, 'business' => $business, 'ccusto' => $ccusto]);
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


        return view('supplychain.cadastros.centro_custo.index_centro_custo', ['centro_custo' => $centro_custo, 'tipo' => $tipo, 'business' => $business, 'ccusto' => $ccusto])->render();
    }

    public function centro_custo_cad()
    {
        //dd('bens_imobilizados');

        return view('supplychain.cadastros.centro_custo.cad_centro_custo');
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
        return view('supplychain.cadastros.centro_custo.edit_centro_custo', ['centroCustoEdit' => $centroCustoEdit]);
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

        return view('supplychain.cadastros.grupo_bens.index_grupo_bens', ['grupo_bens' => $grupo_bens, 'grupo' => $grupo, 'business' => $business, 'ccusto' => $ccusto]);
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


        return view('supplychain.cadastros.grupo_bens.index_grupo_bens', ['grupo_bens' => $grupo_bens, 'grupo' => $grupo, 'business' => $business, 'ccusto' => $ccusto])->render();
    }

    public function grupo_bens_cad()
    {
        $ccagrupado = DB::table('centro_custo')->get();
        //dd($ccagrupado);

        return view('supplychain.cadastros.grupo_bens.cad_grupo_bens', ['ccagrupado' => $ccagrupado]);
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

        return view('supplychain.cadastros.grupo_bens.edit_grupo_bens', ['ccagrupado' => $ccagrupado, 'grupobens' => $grupobens]);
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

    public function deposito_index(Request $request)
    {
        $depositos = DB::table('depositos')->orderBy('id', 'desc')->get();

        return view('supplychain.cadastros.depositos.index_deposito', ['depositos' => $depositos]);
    }

    public function porDeposito($id)
    {
        $depositoId = (int) $id;

        // lista de galpões desse depósito
        $galpoes = DB::table('deposito_enderecos')
            ->where('deposito_id', $depositoId)
            ->whereNotNull('galpao')
            ->distinct()
            ->orderBy('galpao')
            ->pluck('galpao')
            ->values(); // retorna array simples

        // 💡 um endereço “representante” por galpão (o mais recente vence)
        $enderecosPorGalpao = DB::table('deposito_enderecos')
            ->where('deposito_id', $depositoId)
            ->whereNotNull('galpao')
            ->select('id', 'galpao', 'rua', 'local', 'updated_at')
            ->orderByDesc('updated_at')
            ->get()
            ->unique('galpao')       // 1 registro por galpão
            ->values();

        // 1) Saldo por PRODUTO no depósito (como já era)
        $itens = DB::table('lancamento_estoque_novo as len')
            ->join('produtos as p', 'p.id', '=', 'len.id_produto')
            ->where('len.id_deposito', $depositoId)
            ->selectRaw("
            len.id_produto,
            p.sku,
            p.nome_descricao as nome,
            SUM(CASE WHEN len.tipo_movimento = 'entrada' THEN len.quantidade ELSE 0 END) -
            SUM(CASE WHEN len.tipo_movimento = 'saida'   THEN len.quantidade ELSE 0 END) AS saldo
        ")
            ->groupBy('len.id_produto', 'p.sku', 'p.nome_descricao')
            ->havingRaw("saldo > 0")
            ->orderBy('p.nome_descricao')
            ->get();

        // 2) Saldo por ENDEREÇO (galpão/rua/local) dentro do depósito
        //    ⚠️ LEFT JOIN para contemplar lançamentos antigos SEM endereco_id
        $itensPorEndereco = DB::table('lancamento_estoque_novo as len')
            ->join('produtos as p', 'p.id', '=', 'len.id_produto')
            ->leftJoin('deposito_enderecos as de', function ($join) use ($depositoId) {
                $join->on('de.id', '=', 'len.endereco_id')
                    ->where('de.deposito_id', '=', $depositoId);
            })
            ->where('len.id_deposito', $depositoId)
            ->selectRaw("
            len.id_produto,
            p.sku,
            p.nome_descricao as nome,
            de.id AS endereco_id,
            COALESCE(de.galpao, 'DEFAULT') AS galpao,
            COALESCE(de.rua,    'DEFAULT') AS rua,
            COALESCE(de.local,  'DEFAULT') AS local,
            SUM(CASE WHEN len.tipo_movimento = 'entrada' THEN len.quantidade ELSE 0 END) -
            SUM(CASE WHEN len.tipo_movimento = 'saida'   THEN len.quantidade ELSE 0 END) AS saldo
        ")
            ->groupBy('len.id_produto', 'p.sku', 'p.nome_descricao', 'de.id', 'de.galpao', 'de.rua', 'de.local')
            ->havingRaw("saldo > 0")
            ->orderBy('p.nome_descricao')
            ->orderBy('de.galpao')
            ->orderBy('de.rua')
            ->orderBy('de.local')
            ->get();

        return view('supplychain.cadastros.depositos.produtos_deposito', [
            'depositoId'       => $depositoId,
            'itens'            => $itens,            // total por produto no depósito
            'itensPorEndereco' => $itensPorEndereco, // detalhado por galpão/rua/local
            'galpoes'          => $galpoes,
            'enderecosPorGalpao' => $enderecosPorGalpao,
        ]);
    }


    public function updateEnderecoDeposito(Request $req, $id)
    {
        $v = $req->validate([
            'galpao' => ['required', 'string', 'max:100'],
            'rua'    => ['required', 'string', 'max:100'],
            'local'  => ['required', 'string', 'max:100'],
        ]);

        $now = now();
        $ok = DB::table('deposito_enderecos')
            ->where('id', $id)
            ->update([
                'galpao'     => $v['galpao'],
                'rua'        => $v['rua'],
                'local'      => $v['local'],
                'updated_at' => $now,
            ]);

        return response()->json(['ok' => (bool)$ok]);
    }

    public function storeEnderecoDeposito(Request $request)
    {
        // dd($request);
        // Validação básica
        $validated = $request->validate([
            'deposito_id' => 'required|integer|exists:depositos,id', // garantir que o depósito existe
            'galpao' => 'required|string|max:150',
            'rua'    => 'required|string|max:150',
            'local'  => 'required|string|max:150',
        ]);

        try {
            // Evitar duplicidades (mesma combinação GALPAO/RUA/LOCAL)
            $exists = DB::table('deposito_enderecos')
                ->where('deposito_id', $validated['deposito_id'])
                ->where('galpao', $validated['galpao'])
                ->where('rua',   $validated['rua'])
                ->where('local', $validated['local'])
                ->exists();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Endereço já cadastrado (mesmo GALPÃO/RUA/LOCAL).'
                ], 422);
            }

            $id = DB::table('deposito_enderecos')->insertGetId([
                'deposito_id' => $validated['deposito_id'],
                'galpao'      => $validated['galpao'],
                'rua'         => $validated['rua'],
                'local'       => $validated['local'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Endereço cadastrado com sucesso.',
                'id'      => $id
            ]);
        } catch (\Throwable $e) {
            Log::error('storeEnderecoDeposito', ['e' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Erro ao cadastrar endereço.'
            ], 500);
        }
    }




    //ponto Vendas
    public function indexPontoVenda()
    {
        return view('supplychain.cadastros.ponto_vendas.index_ponto_venda');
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

        return view('supplychain.cadastros.ponto_vendas.cad_ponto_venda', ['cidades' => $Cidades, 'estados' => $Uf, 'terminal_novos' => $terminal_novos,  'dispositivo' => $dispositivo_novos, 'estabelecimento' => $estabelecimento]);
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

        return view('supplychain.cadastros.ponto_vendas.edit_ponto_venda', ['cidades' => $Cidades, 'estados' => $Uf, 'term_disp' => $term_disp, 'pdvEdit' => $pdvEdit, 'terminal_novos' => $terminal_novos,  'dispositivo' => $dispositivo_novos, 'estabelecimento' => $estabelecimento]);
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



    private function formatCnpjCpf(?string $value): string
    {
        if (!$value) return '';
        $digits = preg_replace('/\D+/', '', $value);

        if (strlen($digits) === 11) {
            // CPF 000.000.000-00
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits);
        }

        if (strlen($digits) === 14) {
            // CNPJ 00.000.000/0000-00
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits);
        }

        // fallback: retorna como veio
        return $value;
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



    //transportadora
    public function indexTransportadora()
    {

        return view('supplychain.cadastros.transportadora.index_transportadora');
    }

    public function cadTransportadora()
    {
        $IndicadorIE = IndicadorIE::where('id_status', 1)->get();
        $TipoFornecedor = TipoFornecedor::where('id_status', 1)->get();
        $Uf = DB::table('estados')->get();
        $Cidades = DB::table('cidades')->get();

        return view('supplychain.cadastros.transportadora.cad_transportadora', ['cidades' => $Cidades, 'estados' => $Uf, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor]);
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

        return view('supplychain.cadastros.transportadora.edit_transportadora', ['cidades' => $Cidades, 'estados' => $Uf, 'retorno_celularad' => $retorno_celularad, 'retorno_celular' => $retorno_celular, 'retorno_tel' => $retorno_tel, 'documento' => $retorno_mask_doc, 'IndicadorIE' => $IndicadorIE, 'TipoFornecedor' => $TipoFornecedor, 'transportadora' => $transportadora]);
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



    public function indexProdutos()
    {
        $produtos = DB::table('produtos as p')
            ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
            ->leftJoin('tipo_item as ti', 'ti.id', '=', 'p.id_tipo_item')
            ->leftJoin('origem_tributo as ot', 'ot.id', '=', 'p.id_origem_tributo')
            ->leftJoin('status as st', 'st.id', '=', 'p.id_status')

            // fornecedor preferencial (prioridade=1, ativo=1)
            ->leftJoin('produto_fornecedor as pf', function ($j) {
                $j->on('pf.produto_id', '=', 'p.id')
                    ->where('pf.prioridade', 1)
                    ->where('pf.ativo', 1);
            })
            ->leftJoin('fornecedor as f', 'f.id', '=', 'pf.fornecedor_id')
            ->leftJoin('endereco as e', 'e.id', '=', 'f.endereco_id')
            ->leftJoin('contato_fornecedor as cf', 'cf.id', '=', 'f.contato_fornecedor_id')

            // <<< MOSTRAR APENAS ATIVOS
            ->where('p.id_status', 1)

            ->select([
                'p.id',
                'p.sku',
                'p.nome_descricao',
                'p.apelido',
                'p.cod_forn_nota',
                'p.preco',
                'p.id_unidade',
                'p.id_tipo_item',
                'p.id_origem_tributo',
                'p.id_status',
                'p.ncm_id',
                'p.cest',
                'p.valor_ad',
                'p.icms',
                'p.ipi',
                'p.pis',
                'p.cofins',
                'p.icms_st',
                'p.pisco_monofasico',
                'p.distrito',
                'p.vendedor',
                'p.estoque_minimo',
                'p.estoque_maximo',
                'p.prazo_reposicao',
                'p.obs',
                'p.anexo',

                DB::raw('COALESCE(um.sigla,"") as unidade_descricao'),
                DB::raw('COALESCE(ti.descricao,"") as tipo_item_descricao'),
                DB::raw('COALESCE(ot.descricao,"") as origem'),
                DB::raw('COALESCE(st.descricao,"") as status_descricao'),

                'f.id as fornecedor_id',
                'f.nome_fantasia',
                'f.nome',
                'f.cnpj',
                'f.cpf',
                'e.cep',
                'e.endereco',
                'e.numero',
                'e.bairro',
                'cf.telefone',
                'pf.prioridade as fornecedor_prioridade',

                DB::raw('(SELECT pi.caminho
                      FROM produto_imagens pi
                      WHERE pi.produto_id = p.id
                      ORDER BY pi.principal DESC, pi.id ASC
                      LIMIT 1) as img_nome'),
            ])
            ->orderBy('p.id', 'desc')
            ->get()
            ->map(function ($p) {
                $foto = null;

                if (!empty($p->img_nome)) {
                    $raw = $p->img_nome;
                    if (Str::startsWith($raw, ['http://', 'https://']))      $foto = $raw;
                    elseif (Str::startsWith($raw, ['/storage/']))            $foto = url($raw);
                    elseif (Str::contains($raw, '/'))                        $foto = asset('storage/' . ltrim($raw, '/'));
                    else                                                      $foto = asset('storage/produtos/' . $p->id . '/' . $raw);
                } elseif (!empty($p->anexo)) {
                    $raw = $p->anexo;
                    if (Str::startsWith($raw, ['http://', 'https://']))      $foto = $raw;
                    elseif (Str::startsWith($raw, ['/storage/']))            $foto = url($raw);
                    else {
                        $path = ltrim($raw, '/');
                        if (!Str::startsWith($path, 'produtos/')) $path = 'produtos/' . $p->id . '/' . $path;
                        try {
                            $foto = Storage::url($path);
                        } catch (\Throwable $e) {
                            $foto = asset('storage/' . $path);
                        }
                    }
                }

                $p->foto_url = $foto;
                return $p;
            });

        return view('supplychain.cadastros.produtos.index_produtos', compact('produtos'));
    }

    public function tornarImagemPrincipal(int $imagemId)
    {
        $table = 'produto_imagens';
        $pk = Schema::hasColumn($table, 'id') ? 'id'
            : (Schema::hasColumn($table, 'id_imagem') ? 'id_imagem' : 'id');

        $img = DB::table($table)->where($pk, $imagemId)->first();
        if (!$img) {
            return response()->json(['ok' => false, 'message' => 'Imagem não encontrada.'], 404);
        }

        DB::transaction(function () use ($table, $pk, $img, $imagemId) {
            DB::table($table)->where('produto_id', $img->produto_id)->update(['principal' => 0]);
            DB::table($table)->where($pk, $imagemId)->update(['principal' => 1, 'updated_at' => now()]);
        });

        return response()->json(['ok' => true]);
    }


    public function removerImagem(int $imagemId)
    {
        $table = 'produto_imagens';

        // Descobre a PK: 'id' ou 'id_imagem'
        $pk = Schema::hasColumn($table, 'id')
            ? 'id'
            : (Schema::hasColumn($table, 'id_imagem') ? 'id_imagem' : 'id');

        // Busca a imagem
        $img = DB::table($table)->where($pk, $imagemId)->first();
        if (!$img) {
            return response()->json(['ok' => false, 'message' => 'Imagem não encontrada.'], 404);
        }

        DB::transaction(function () use ($table, $pk, $img, $imagemId) {
            // Se a removida era principal, promove a próxima (se houver)
            if ((int)($img->principal ?? 0) === 1) {
                DB::table($table)
                    ->where('produto_id', $img->produto_id)
                    ->where($pk, '!=', $imagemId)
                    ->orderBy($pk)
                    ->limit(1)
                    ->update(['principal' => 1, 'updated_at' => now()]);
            }

            // (Opcional) apaga o arquivo físico se você guarda o caminho em 'caminho' ou 'path'
            $path = $img->caminho ?? $img->path ?? null;
            if ($path) {
                // se você usa 'public' e salva tipo 'produtos/{id}/nome.ext'
                try {
                    Storage::disk('public')->delete($path);
                } catch (\Throwable $e) {
                }
            }

            // Apaga o registro
            DB::table($table)->where($pk, $imagemId)->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function galeriaImagens(int $produtoId)
    {
        $imagens = DB::table('produto_imagens')
            ->where('produto_id', $produtoId)
            ->orderByDesc('principal')
            ->orderBy('id')
            ->get()
            ->map(function ($img) use ($produtoId) {
                // monta URL a partir do nome salvo
                $img->url = asset('storage/produtos/' . $produtoId . '/' . $img->caminho);
                return $img;
            });

        return view('supplychain.cadastros.produtos._galeria_imagens', [
            'produtoId' => $produtoId,
            'imagens'   => $imagens,
        ]);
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

        return view('supplychain.cadastros.produtos.cad_produtos', ['status' => $status, 'fornecedores_prod' => $fornecedores, 'sku' => $sku, 'tiposProduto' => $tiposProduto, 'tiposMedida' => $tiposMedida, 'origemTributo' => $origemTributo, 'tipoItem' => $tipoItem, 'maisInformacao' => $conteudoTootip]);
    }

    /**
     * Cria um produto com até 3 fornecedores.
     */

    public function listarNcm(Request $request)
    {
        $term = $request->get('q', '');

        $query = DB::table('ncm')
            ->select('id', 'codigo', 'descricao')
            ->where('descricao', 'like', "%{$term}%")
            ->orWhere('codigo', 'like', "%{$term}%")
            ->orderBy('codigo')
            ->limit(50)
            ->get();

        return response()->json($query);
    }

    public function createProdutos(Request $request)
    {
        // ---- regras, mensagens e atributos "bonitos" ----
        $rules = [
            'codigosku_prod'       => ['required', 'string', 'max:50'],
            'desc_prod'            => ['required', 'string', 'max:200'],
            'apelido_prod'         => ['required', 'string', 'max:50'],
            'id_tipo_itemprod'     => ['nullable', 'integer'],
            'id_unidadeprod'       => ['required', 'integer'],
            'status_prod'          => ['nullable', 'integer'],
            'valor_prod'           => ['nullable', 'string', 'max:50'],

            'ncmprod'              => ['nullable'], // id ou "codigo - descricao"
            'cestprod'             => ['nullable', 'string', 'max:7'],
            'icms_prod'            => ['nullable', 'string', 'max:50'],
            'ipi_prod'             => ['nullable', 'string', 'max:50'],
            'pis_prod'             => ['nullable', 'string', 'max:50'],
            'cofins_prod'          => ['nullable', 'string', 'max:50'],
            'icmsst_prod'          => ['nullable', 'string', 'max:50'],
            'piscoMonofasico_prod' => ['nullable', 'string', 'max:50'],
            'distrito_prod'        => ['nullable', 'string', 'max:50'],

            'estoque_min'          => ['nullable', 'string', 'max:50'],
            'estoque_max'          => ['nullable', 'string', 'max:50'],
            'prazo_rep'            => ['nullable', 'string', 'max:50'],
            'obs_prod'             => ['nullable', 'string', 'max:200'],

            // ====== NOVO: múltiplas imagens ======
            // aceita várias imagens; cada arquivo até 4MB
            'imagens'              => ['nullable', 'array'],
            'imagens.*'            => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],

            // fornecedores
            'fornecedores'                        => ['required', 'array', 'min:1', 'max:3'],
            'fornecedores.*.fornecedor_id'        => ['required', 'integer', Rule::exists('fornecedor', 'id')],
            'fornecedores.*.valor'                => ['nullable', 'string', 'max:50'],
            'fornecedores.*.moeda'                => ['nullable', 'string', 'max:3'],
            'fornecedores.*.vendedor'             => ['nullable', 'string', 'max:100'],
            'fornecedores.*.prioridade'           => ['nullable', 'integer'],
            'fornecedores.*.prazo_reposicao_dias' => ['nullable', 'integer'],
            'fornecedores.*.sku_fornecedor'       => ['nullable', 'string', 'max:60'],
            'fornecedores.*.cod_forn_nota'        => ['nullable', 'string', 'max:60'],
            'fornecedores.*.lote_minimo'          => ['nullable', 'integer'],
            'fornecedores.*.multiplo_compra'      => ['nullable', 'integer'],
            'fornecedores.*.ativo'                => ['nullable', 'integer', 'in:0,1'],
            'fornecedores.*.validade_preco'       => ['nullable', 'date'],
            'fornecedores.*.observacoes'          => ['nullable', 'string', 'max:255'],
        ];

        $messages = [
            'required'   => 'O campo :attribute é obrigatório.',
            'string'     => 'O campo :attribute deve ser um texto.',
            'integer'    => 'O campo :attribute deve ser um número.',
            'max'        => 'O campo :attribute não pode ter mais que :max caracteres.',
            'image'      => 'Envie uma imagem válida para :attribute.',
            'mimes'      => 'O :attribute deve ser do tipo: :values.',
            'exists'     => 'O :attribute informado é inválido.',
            'in'         => 'O valor selecionado em :attribute é inválido.',
            'date'       => 'O campo :attribute deve ser uma data válida.',
            'fornecedores.required' => 'Informe pelo menos 1 fornecedor.',
            'fornecedores.max'      => 'Permite no máximo 3 fornecedores.',
        ];

        $attributes = [
            'codigosku_prod'       => 'SKU',
            'desc_prod'            => 'Descrição',
            'apelido_prod'         => 'Apelido',
            'id_tipo_itemprod'     => 'Categoria',
            'id_unidadeprod'       => 'Unidade de Medida',
            'status_prod'          => 'Status do Produto',
            'valor_prod'           => 'Valor',
            'ncmprod'              => 'NCM',
            'cestprod'             => 'CEST',
            'icms_prod'            => '% ICMS',
            'ipi_prod'             => '% IPI',
            'pis_prod'             => '% PIS',
            'cofins_prod'          => '% COFINS',
            'icmsst_prod'          => '% ICMS ST',
            'piscoMonofasico_prod' => 'PIS/COFINS Monofásico',
            'distrito_prod'        => 'Distrito',
            'estoque_min'          => 'Estoque Mínimo',
            'estoque_max'          => 'Estoque Máximo',
            'prazo_rep'            => 'Prazo de Reposição',
            'obs_prod'             => 'Observação',
            'imagens'              => 'Imagens do Produto',
            'imagens.*'            => 'Imagens do Produto',
            'fornecedores.*.fornecedor_id' => 'Fornecedor',
            'fornecedores.*.valor'         => 'Valor do fornecedor',
            'fornecedores.*.moeda'         => 'Moeda',
            'fornecedores.*.vendedor'      => 'Vendedor',
        ];

        $validator = Validator::make($request->all(), $rules, $messages, $attributes);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        // -------- segue sua lógica original --------
        $valorProduto = $this->toDecimal($validated['valor_prod'] ?? null);

        $seen = [];
        $fornecedores = array_values(array_filter($validated['fornecedores'], function ($f) use (&$seen) {
            if (!isset($f['fornecedor_id'])) return false;
            $id = (int)$f['fornecedor_id'];
            if (isset($seen[$id])) return false;
            $seen[$id] = true;
            return true;
        }));
        $fornecedores = array_slice($fornecedores, 0, 3);

        foreach ($fornecedores as $i => &$f) {
            $f['valor'] = $this->toDecimal($f['valor'] ?? null);
            $f['moeda'] = strtoupper($f['moeda'] ?? 'BRL');
            $f['prioridade'] = isset($f['prioridade']) && $f['prioridade'] !== null ? (int)$f['prioridade'] : ($i + 1);
            if (!isset($f['ativo'])) $f['ativo'] = 1;
            if (!empty($f['vendedor'])) {
                $f['observacoes'] = trim(($f['observacoes'] ?? '') . (empty($f['observacoes']) ? '' : ' ') . 'Vendedor: ' . $f['vendedor']);
            }
        }
        unset($f);

        // ====== NOVO: preparar uploads em memória (para poder limpar se falhar) ======
        $uploadedFiles = []; // cada item: ['stored_path' => 'produtos/{id}/file.ext', 'full' => bool]

        try {
            $produtoId = DB::transaction(function () use ($validated, $valorProduto, $fornecedores, $request, &$uploadedFiles) {

                $ncmId = $this->resolveNcmId($validated['ncmprod'] ?? null);

                $payload = [
                    'id_tipo_item'      => $validated['id_tipo_itemprod'] ?? null,
                    'id_deposito'       => null,
                    'id_origem_tributo' => null,
                    'id_unidade'        => $validated['id_unidadeprod'],
                    'id_status'         => 1,
                    'id_fornecedor'     => null,
                    'nome_descricao'    => $validated['desc_prod'],
                    'sku'               => $validated['codigosku_prod'],
                    'apelido'           => $validated['apelido_prod'] ?? '',
                    'u_com'             => null,
                    'u_trib'            => null,
                    'ean'               => null,
                    'ean_trib'          => null,
                    'cod_forn_nota'     => '',
                    'preco'             => $valorProduto,
                    'peso_liq'          => null,
                    'peso_bruto'        => null,
                    'alt_cm'            => null,
                    'larg_cm'           => null,
                    'comp_cm'           => null,
                    'controla_lote'     => 0,
                    'controla_validade' => 0,
                    'ativo'             => 1,
                    'ncm_id'            => $ncmId,
                    'cest'              => $validated['cestprod'] ?? null,
                    'ex_tipi'           => null,
                    'valor_ad'          => null,
                    'icms'              => $validated['icms_prod'] ?? '',
                    'ipi'               => $validated['ipi_prod'] ?? '',
                    'pis'               => $validated['pis_prod'] ?? '',
                    'cofins'            => $validated['cofins_prod'] ?? '',
                    'icms_st'           => $validated['icmsst_prod'] ?? '',
                    'pisco_monofasico'  => $validated['piscoMonofasico_prod'] ?? '',
                    'distrito'          => $validated['distrito_prod'] ?? '',
                    'estoque_minimo'    => $validated['estoque_min'] ?? '',
                    'estoque_maximo'    => $validated['estoque_max'] ?? '',
                    'anexo'             => '', // legado: não usaremos mais imagem única
                    'obs'               => $validated['obs_prod'] ?? '',
                    'vendedor'          => '',
                    'prazo_reposicao'   => $validated['prazo_rep'] ?? '',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ];

                $colsTabela = Schema::getColumnListing('produtos');
                $payload    = array_intersect_key($payload, array_flip($colsTabela));

                $produtoId = DB::table('produtos')->insertGetId($payload);

                // pivot fornecedores (mantido)
                if (!empty($fornecedores)) {
                    $pivotTable = Schema::hasTable('produto_fornecedor') ? 'produto_fornecedor' : 'produtos_fornecedor';
                    $rows = [];
                    foreach ($fornecedores as $f) {
                        $rows[] = [
                            'produto_id'           => $produtoId,
                            'fornecedor_id'        => (int)$f['fornecedor_id'],
                            'prioridade'           => (int)$f['prioridade'],
                            'preco'                => $f['valor'] ?? null,
                            'moeda'                => $f['moeda'] ?? 'BRL',
                            'prazo_reposicao_dias' => $f['prazo_reposicao_dias'] ?? null,
                            'sku_fornecedor'       => $f['sku_fornecedor'] ?? null,
                            'cod_forn_nota'        => $f['cod_forn_nota'] ?? null,
                            'lote_minimo'          => $f['lote_minimo'] ?? null,
                            'multiplo_compra'      => $f['multiplo_compra'] ?? null,
                            'ativo'                => isset($f['ativo']) ? (int)$f['ativo'] : 1,
                            'validade_preco'       => $f['validade_preco'] ?? null,
                            'observacoes'          => $f['observacoes'] ?? null,
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ];
                    }
                    DB::table($pivotTable)->insert($rows);
                }

                // ====== NOVO: salvar imagens (se houver) ======
                $arquivos = $request->file('imagens', []);
                if (!empty($arquivos)) {
                    // verifica se já existem imagens para decidir "principal"
                    $jaTemImagens = DB::table('produto_imagens')->where('produto_id', $produtoId)->exists();
                    $primeiraSeraPrincipal = !$jaTemImagens;

                    $rowsImgs = [];
                    foreach ($arquivos as $idx => $file) {
                        if (!$file || !$file->isValid()) continue;

                        // Gera um nome único e salva no disco 'public' dentro de produtos/{produtoId}
                        $ext   = strtolower($file->getClientOriginalExtension() ?: $file->extension());
                        $name  = uniqid('', true) . ($ext ? '.' . $ext : ''); // ex.: 650c1a3...webp
                        $dir   = 'produtos/' . $produtoId;
                        $path  = $dir . '/' . $name;

                        // salva fisicamente
                        $file->storeAs($dir, $name, 'public'); // storage/app/public/produtos/{id}/{name}
                        $uploadedFiles[] = ['stored_path' => $path]; // para eventual rollback

                        // no banco gravamos APENAS o nome do arquivo
                        $rowsImgs[] = [
                            'produto_id' => $produtoId,
                            'caminho'    => $name, // <-- só o nome
                            'principal'  => ($primeiraSeraPrincipal && $idx === 0) ? 1 : 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if (!empty($rowsImgs)) {
                        DB::table('produto_imagens')->insert($rowsImgs);
                    }
                }

                return $produtoId;
            });

            return response()->json(['ok' => true, 'produto_id' => $produtoId], 201);
        } catch (\Throwable $e) {
            Log::error('Erro ao cadastrar produto', ['e' => $e]);

            // limpeza dos arquivos que já foram gravados no disco 'public'
            foreach ($uploadedFiles as $u) {
                if (!empty($u['stored_path'])) {
                    try {
                        Storage::disk('public')->delete($u['stored_path']);
                    } catch (\Throwable $ee) {
                    }
                }
            }

            return response()->json([
                'ok'      => false,
                'message' => 'Erro ao cadastrar produto.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    private function resolveNcmId($ncmInput): ?int
    {
        if ($ncmInput === null || $ncmInput === '') return null;

        // se for id numérico (Select2)
        if (is_numeric($ncmInput)) {
            $id = (int)$ncmInput;
            $exists = DB::table('ncm')->where('id', $id)->exists();
            return $exists ? $id : null;
        }

        // fallback: string "codigo - descricao"
        $codigo = strtok((string)$ncmInput, ' -');
        if (!$codigo) return null;

        return DB::table('ncm')->where('codigo', $codigo)->value('id');
    }
    /**
     * Converte valores no formato BR ("1.234,56") ou qualquer string numérica para decimal (float) ou null.
     */
    private function toDecimal(?string $masked): ?float
    {
        if ($masked === null || $masked === '') return null;
        // remove qualquer coisa que não seja dígito, ponto ou vírgula
        $s = preg_replace('/[^\d\.,-]/', '', $masked);
        // se contém vírgula e ponto, assume BR: remove pontos e troca vírgula por ponto
        if (strpos($s, ',') !== false) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }
        // agora $s deveria estar em formato 1234.56 ou 1234
        if (!is_numeric($s)) return null;
        return round((float)$s, 2);
    }

    public function DetalhesProdutos(Request $request)
    {
        //dd($request);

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
            ->where('produtos.sku', $item_produto)
            ->first();

        //dd($produtos);


        return response()->json($produtos);
    }

    public function editProdutos(int $id)
    {
        // Produto base
        $produto = DB::table('produtos')->where('id', $id)->first();
        abort_if(!$produto, 404);

        // NCM p/ pré-select do select2
        $ncmSelecionado = null;
        if (!empty($produto->ncm_id)) {
            $ncm = DB::table('ncm')
                ->select('id', 'codigo', 'descricao')
                ->where('id', $produto->ncm_id)
                ->first();

            if ($ncm) {
                $ncmSelecionado = [
                    'id'   => $ncm->id,
                    'text' => $ncm->codigo . ' - ' . $ncm->descricao,
                ];
            }
        }

        // combos usados no Blade
        $tipoItem    = DB::table('tipo_item')->select('id', 'descricao')->orderBy('descricao')->get();
        $tiposMedida = DB::table('unidade_medidas')->select('id', 'sigla')->orderBy('sigla')->get();
        $status      = DB::table('status')->select('id', 'descricao')->orderBy('descricao')->get();

        // fornecedores p/ o select
        $fornecedores_prod = DB::table('fornecedor')
            ->select('id', 'nome', 'cnpj')
            ->orderBy('nome')
            ->get();

        // pivot (produto_fornecedor ou produtos_fornecedor)
        $pivotTable = Schema::hasTable('produto_fornecedor') ? 'produto_fornecedor' : 'produtos_fornecedor';

        $fornPivot = DB::table($pivotTable)
            ->where('produto_id', $id)
            ->orderBy('prioridade')
            ->limit(3)
            ->get();

        // preset dos fornecedores (com alguns dados do fornecedor)
        $fornPreset = collect($fornPivot)->map(function ($pf) {
            $f = DB::table('fornecedor')->where('id', $pf->fornecedor_id)->first();

            // ajuste estes joins/campos se seus nomes diferirem
            $end = $f
                ? DB::table('endereco')->where('id', $f->endereco_id ?? 0)->first()
                : null;
            $cont = $f
                ? DB::table('contato_fornecedor')->where('id', $f->id)->first()
                : null;

            return [
                'fornecedor_id' => $pf->fornecedor_id,
                'valor'         => $pf->preco ?? null,
                'vendedor'      => null,
                'nome'          => $f->nome  ?? null,
                'cnpj'          => $f->cnpj  ?? null,
                'endereco'      => $end->endereco ?? null,
                'bairro'        => $end->bairro   ?? null,
                'telefone'      => $cont->telefone ?? null,
            ];
        })->values()->all();

        // (opcional) SKU só p/ manter compatibilidade com o Blade
        $sku = $produto->sku ?? null;

        // ATENÇÃO ao case do caminho da view conforme seu diretório real
        return view('supplychain.cadastros.produtos.cad_produtos', [
            'mode'               => 'edit',
            'produto'            => $produto,
            'ncmSelecionado'     => $ncmSelecionado,
            'tipoItem'           => $tipoItem,
            'tiposMedida'        => $tiposMedida,
            'status'             => $status,
            'fornecedores_prod'  => $fornecedores_prod,
            'fornPivot'          => $fornPivot,
            'fornPreset'         => $fornPreset,
            'sku'                => $sku,
        ]);
    }


    public function updateProdutos(Request $request, int $id)
    {
        // -------- validação --------
        $rules = [
            'codigosku_prod'       => ['required', 'string', 'max:50'],
            'desc_prod'            => ['required', 'string', 'max:200'],
            'apelido_prod'         => ['required', 'string', 'max:50'],
            'id_tipo_itemprod'     => ['nullable', 'integer'],
            'id_unidadeprod'       => ['required', 'integer'],
            'status_prod'          => ['nullable', 'integer'],
            'valor_prod'           => ['nullable', 'string', 'max:50'],

            'ncmprod'              => ['nullable'],

            'cestprod'             => ['nullable', 'string', 'max:7'],
            'icms_prod'            => ['nullable', 'string', 'max:50'],
            'ipi_prod'             => ['nullable', 'string', 'max:50'],
            'pis_prod'             => ['nullable', 'string', 'max:50'],
            'cofins_prod'          => ['nullable', 'string', 'max:50'],
            'icmsst_prod'          => ['nullable', 'string', 'max:50'],
            'piscoMonofasico_prod' => ['nullable', 'string', 'max:50'],
            'distrito_prod'        => ['nullable', 'string', 'max:50'],

            'estoque_min'          => ['nullable', 'string', 'max:50'],
            'estoque_max'          => ['nullable', 'string', 'max:50'],
            'prazo_rep'            => ['nullable', 'string', 'max:50'],
            'obs_prod'             => ['nullable', 'string', 'max:200'],

            // compatibilidade com imagem "capa" antiga (coluna anexo)
            'imagemprod'           => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],

            // NOVO: múltiplas imagens para a galeria
            'imagens'              => ['nullable', 'array'],
            'imagens.*'            => ['file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],

            'fornecedores'                        => ['required', 'array', 'min:1', 'max:3'],
            'fornecedores.*.fornecedor_id'        => ['required', 'integer', Rule::exists('fornecedor', 'id')],
            'fornecedores.*.valor'                => ['nullable', 'string', 'max:50'],
            'fornecedores.*.moeda'                => ['nullable', 'string', 'max:3'],
            'fornecedores.*.vendedor'             => ['nullable', 'string', 'max:100'],
            'fornecedores.*.prioridade'           => ['nullable', 'integer'],
            'fornecedores.*.prazo_reposicao_dias' => ['nullable', 'integer'],
            'fornecedores.*.sku_fornecedor'       => ['nullable', 'string', 'max:60'],
            'fornecedores.*.cod_forn_nota'        => ['nullable', 'string', 'max:60'],
            'fornecedores.*.lote_minimo'          => ['nullable', 'integer'],
            'fornecedores.*.multiplo_compra'      => ['nullable', 'integer'],
            'fornecedores.*.ativo'                => ['nullable', 'integer', 'in:0,1'],
            'fornecedores.*.validade_preco'       => ['nullable', 'date'],
            'fornecedores.*.observacoes'          => ['nullable', 'string', 'max:255'],
        ];

        $messages = [
            'required'   => 'O campo :attribute é obrigatório.',
            'string'     => 'O campo :attribute deve ser um texto.',
            'integer'    => 'O campo :attribute deve ser um número.',
            'max'        => 'O campo :attribute não pode ter mais que :max caracteres.',
            'image'      => 'Envie uma imagem válida para :attribute.',
            'mimes'      => 'O :attribute deve ser do tipo: :values.',
            'exists'     => 'O :attribute informado é inválido.',
            'in'         => 'O valor selecionado em :attribute é inválido.',
            'date'       => 'O campo :attribute deve ser uma data válida.',
            'fornecedores.required' => 'Informe pelo menos 1 fornecedor.',
            'fornecedores.max'      => 'Permite no máximo 3 fornecedores.',
        ];

        $attributes = [
            'codigosku_prod'       => 'SKU',
            'desc_prod'            => 'Descrição',
            'apelido_prod'         => 'Apelido',
            'id_tipo_itemprod'     => 'Categoria',
            'id_unidadeprod'       => 'Unidade de Medida',
            'status_prod'          => 'Status do Produto',
            'valor_prod'           => 'Valor',
            'ncmprod'              => 'NCM',
            'cestprod'             => 'CEST',
            'icms_prod'            => '% ICMS',
            'ipi_prod'             => '% IPI',
            'pis_prod'             => '% PIS',
            'cofins_prod'          => '% COFINS',
            'icmsst_prod'          => '% ICMS ST',
            'piscoMonofasico_prod' => 'PIS/COFINS Monofásico',
            'distrito_prod'        => 'Distrito',
            'estoque_min'          => 'Estoque Mínimo',
            'estoque_max'          => 'Estoque Máximo',
            'prazo_rep'            => 'Prazo de Reposição',
            'obs_prod'             => 'Observação',
            'imagemprod'           => 'Imagem do Produto',
            'imagens'              => 'Imagens do Produto',
            'imagens.*'            => 'Imagem do Produto',
            'fornecedores.*.fornecedor_id' => 'Fornecedor',
            'fornecedores.*.valor'         => 'Valor do fornecedor',
            'fornecedores.*.moeda'         => 'Moeda',
            'fornecedores.*.vendedor'      => 'Vendedor',
        ];

        $validator = Validator::make($request->all(), $rules, $messages, $attributes);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $validated = $validator->validated();

        // -------- normalização dos fornecedores --------
        $valorProduto = $this->toDecimal($validated['valor_prod'] ?? null);

        $seen = [];
        $fornecedores = array_values(array_filter($validated['fornecedores'], function ($f) use (&$seen) {
            if (!isset($f['fornecedor_id'])) return false;
            $fid = (int)$f['fornecedor_id'];
            if (isset($seen[$fid])) return false;
            $seen[$fid] = true;
            return true;
        }));
        $fornecedores = array_slice($fornecedores, 0, 3);

        foreach ($fornecedores as $i => &$f) {
            $f['valor']      = $this->toDecimal($f['valor'] ?? null);
            $f['moeda']      = strtoupper($f['moeda'] ?? 'BRL');
            $f['prioridade'] = isset($f['prioridade']) && $f['prioridade'] !== null ? (int)$f['prioridade'] : ($i + 1);
            if (!isset($f['ativo'])) $f['ativo'] = 1;
            if (!empty($f['vendedor'])) {
                $f['observacoes'] = trim(($f['observacoes'] ?? '') . (empty($f['observacoes']) ? '' : ' ') . 'Vendedor: ' . $f['vendedor']);
            }
        }
        unset($f);

        // -------- uploads --------
        $novoAnexo = null; // capa antiga (coluna anexo)
        if ($request->hasFile('imagemprod')) {
            $file = $request->file('imagemprod');
            $novoAnexo = uniqid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('produtos', $novoAnexo, 'public');
        }

        $imagensNovas = $request->file('imagens', []); // múltiplas para a galeria

        try {
            DB::transaction(function () use ($id, $validated, $valorProduto, $novoAnexo, $fornecedores, $imagensNovas) {

                $ncmId = $this->resolveNcmId($validated['ncmprod'] ?? null);

                $payload = [
                    'id_tipo_item'      => $validated['id_tipo_itemprod'] ?? null,
                    'id_unidade'        => $validated['id_unidadeprod'],
                    'id_status'         => $validated['status_prod'] ?? null,
                    'nome_descricao'    => $validated['desc_prod'],
                    'sku'               => $validated['codigosku_prod'],
                    'apelido'           => $validated['apelido_prod'] ?? '',
                    'preco'             => $valorProduto,
                    'ncm_id'            => $ncmId,
                    'cest'              => $validated['cestprod'] ?? null,
                    'icms'              => $validated['icms_prod'] ?? '',
                    'ipi'               => $validated['ipi_prod'] ?? '',
                    'pis'               => $validated['pis_prod'] ?? '',
                    'cofins'            => $validated['cofins_prod'] ?? '',
                    'icms_st'           => $validated['icmsst_prod'] ?? '',
                    'pisco_monofasico'  => $validated['piscoMonofasico_prod'] ?? '',
                    'distrito'          => $validated['distrito_prod'] ?? '',
                    'estoque_minimo'    => $validated['estoque_min'] ?? '',
                    'estoque_maximo'    => $validated['estoque_max'] ?? '',
                    'obs'               => $validated['obs_prod'] ?? '',
                    'prazo_reposicao'   => $validated['prazo_rep'] ?? '',
                    'updated_at'        => now(),
                ];
                if ($novoAnexo) {
                    $payload['anexo'] = $novoAnexo;
                }

                $colsTabela = Schema::getColumnListing('produtos');
                $payload    = array_intersect_key($payload, array_flip($colsTabela));
                DB::table('produtos')->where('id', $id)->update($payload);

                // ---- fornecedores (reseta e recria) ----
                $pivotTable = Schema::hasTable('produto_fornecedor') ? 'produto_fornecedor' : 'produtos_fornecedor';
                DB::table($pivotTable)->where('produto_id', $id)->delete();

                if (!empty($fornecedores)) {
                    $rows = [];
                    foreach ($fornecedores as $f) {
                        $rows[] = [
                            'produto_id'           => $id,
                            'fornecedor_id'        => (int)$f['fornecedor_id'],
                            'prioridade'           => (int)$f['prioridade'],
                            'preco'                => $f['valor'] ?? null,
                            'moeda'                => $f['moeda'] ?? 'BRL',
                            'prazo_reposicao_dias' => $f['prazo_reposicao_dias'] ?? null,
                            'sku_fornecedor'       => $f['sku_fornecedor'] ?? null,
                            'cod_forn_nota'        => $f['cod_forn_nota'] ?? null,
                            'lote_minimo'          => $f['lote_minimo'] ?? null,
                            'multiplo_compra'      => $f['multiplo_compra'] ?? null,
                            'ativo'                => isset($f['ativo']) ? (int)$f['ativo'] : 1,
                            'validade_preco'       => $f['validade_preco'] ?? null,
                            'observacoes'          => $f['observacoes'] ?? null,
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ];
                    }
                    DB::table($pivotTable)->insert($rows);
                }

                // ---- imagens novas para a galeria ----
                if (!empty($imagensNovas)) {
                    // Existe alguma principal já?
                    $jaTemPrincipal = DB::table('produto_imagens')
                        ->where('produto_id', $id)
                        ->where('principal', 1)
                        ->exists();

                    $rowsImgs = [];
                    foreach ($imagensNovas as $idx => $file) {
                        if (!$file || !$file->isValid()) continue;

                        // salva fisicamente em public/produtos/{id}/<nome>
                        $storedPath = $file->store("produtos/{$id}", 'public'); // ex: produtos/123/abc.jpg
                        $fileName   = basename($storedPath);                    // só o nome do arquivo

                        $rowsImgs[] = [
                            'produto_id' => $id,
                            // ATENÇÃO: guardamos só o nome do arquivo
                            'caminho'    => $fileName,
                            'principal'  => $jaTemPrincipal ? 0 : ($idx === 0 ? 1 : 0),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        // depois da primeira inserida como principal, não marque mais
                        if (!$jaTemPrincipal && $idx === 0) $jaTemPrincipal = true;
                    }

                    if (!empty($rowsImgs)) {
                        DB::table('produto_imagens')->insert($rowsImgs);
                    }
                }
            });

            return response()->json(['ok' => true, 'produto_id' => $id], 200);
        } catch (\Throwable $e) {
            Log::error('Erro ao atualizar produto', ['e' => $e]);
            return response()->json([
                'ok'      => false,
                'message' => 'Erro ao atualizar produto.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    public function desativar(int $id)
    {
        try {
            $ok = DB::table('produtos')
                ->where('id', $id)
                ->where('id_status', 1)   // só tenta em ativos
                ->update([
                    'id_status'  => 2,    // 2 = inativo
                    'updated_at' => now(),
                ]);

            if (!$ok) {
                return response()->json(['ok' => false, 'message' => 'Produto não encontrado ou já inativo.'], 404);
            }
            return response()->json(['ok' => true, 'message' => 'Produto desativado (remoção lógica).']);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Falha ao desativar.', 'error' => $e->getMessage()], 500);
        }
    }

    public function produtosSelect2(Request $request)
    {
        $q = trim($request->get('q', ''));
        $rows = DB::table('produtos')
            ->where('id_status', 1)
            ->when($q, fn($w) => $w->where(function ($x) use ($q) {
                $x->where('nome', 'like', "%{$q}%")->orWhere('id', $q);
            }))
            ->limit(50)
            ->get();

        return $rows->map(fn($r) => ['id' => $r->id, 'text' => "#{$r->id} - {$r->nome}"]);
    }

    public function viewProdutos(int $id)
    {
        /* --------------------------- PRODUTO --------------------------- */
        $produto = DB::table('produtos as p')
            ->leftJoin('ncm as n', 'n.id', '=', 'p.ncm_id')
            ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
            ->leftJoin('tipo_item as ti', 'ti.id', '=', 'p.id_tipo_item')
            ->where('p.id', $id)
            ->select([
                'p.*', // inclui apelido, sku, etc.
                'n.codigo as ncm_codigo',
                'n.descricao as ncm_descricao',
                'um.descricao as unidade_descricao',
                'ti.descricao as categoria_descricao',
            ])
            ->first();
        abort_if(!$produto, 404, 'Produto não encontrado.');

        // Labels prontos para a view
        $produto->ncm_label = ($produto->ncm_codigo && $produto->ncm_descricao)
            ? ($produto->ncm_codigo . ' - ' . $produto->ncm_descricao)
            : ($produto->ncm_codigo ?? null);
        $produto->unidade   = $produto->unidade_descricao;     // para "Unidade"
        $produto->categoria = $produto->categoria_descricao;    // para "Categoria"

        // Foto do produto (coluna "anexo" -> storage/public/produtos/...)
        $produto->foto_url = null;
        if (!empty($produto->anexo)) {
            if (Str::startsWith($produto->anexo, ['http://', 'https://'])) {
                $produto->foto_url = $produto->anexo;
            } elseif (Str::startsWith($produto->anexo, ['/storage/'])) {
                $produto->foto_url = url($produto->anexo);
            } else {
                $path = ltrim($produto->anexo, '/');
                if (!Str::startsWith($path, 'produtos/')) {
                    $path = 'produtos/' . $path;
                }
                try {
                    $produto->foto_url = Storage::disk('public')->url($path);
                } catch (\Throwable $e) {
                    $produto->foto_url = asset('storage/' . $path);
                }
            }
        }

        /* ------------------------ FORNECEDORES ------------------------- */
        $fornecedores = DB::table('produto_fornecedor as pf')
            ->join('fornecedor as f', 'f.id', '=', 'pf.fornecedor_id')
            ->where('pf.produto_id', $id)
            ->select([
                'f.id',
                'f.nome',
                'f.cnpj',
                'pf.preco as valor',
                'pf.moeda',
                'pf.observacoes',
                DB::raw('COALESCE(pf.prioridade, 1) as prioridade'),
                DB::raw('COALESCE(pf.ativo, 1) as ativo'),
            ])
            ->orderBy('pf.prioridade')
            ->limit(3)
            ->get()
            ->map(function ($r) {
                $r->vendedor = null;
                if (!empty($r->observacoes) && preg_match('/vendedor\s*:\s*([^\r\n]+)/i', $r->observacoes, $m)) {
                    $r->vendedor = trim($m[1]);
                }
                return $r;
            });

        /* ---------------------- ESTOQUE POR LOCAL ---------------------- */
        $LE  = 'lancamento_estoque_nv';
        $RES = 'reservas_estoque';

        $has  = fn(string $table, string $col) => Schema::hasColumn($table, $col);
        $pick = function (string $table, array $cands, $fallback = null) use ($has) {
            foreach ($cands as $c) if ($has($table, $c)) return $c;
            return $fallback;
        };

        // Lançamentos
        $leDep  = $pick($LE,  ['deposito_id', 'id_deposito']);
        $leGal  = $pick($LE,  ['galpao_id', 'id_galpao']);               // pode não existir
        $leLoc  = $pick($LE,  ['local_id', 'id_local']);
        $leProd = $pick($LE,  ['produto_id', 'id_produto']);
        $leTipo = $pick($LE,  ['tipo']);                                 // E/S
        $leQtd  = $pick($LE,  ['qtd', 'quantidade', 'qtd_mov', 'qtde']); // sua base usa 'qtd'

        if (!$leDep || !$leLoc || !$leProd || !$leTipo || !$leQtd) {
            abort(500, 'Esquema de lançamentos de estoque não reconhecido.');
        }

        // Reservas
        $rDep   = $pick($RES, ['id_deposito', 'deposito_id']);
        $rGal   = $pick($RES, ['id_galpao', 'galpao_id']);               // pode não existir
        $rLoc   = $pick($RES, ['local_id', 'id_local']);
        $rProd  = $pick($RES, ['id_produto', 'produto_id']);
        $rQtd   = $pick($RES, ['qtd_reservada', 'qtd']);
        $rStat  = $pick($RES, ['status']);                               // opcional
        $rCons  = $pick($RES, ['consumido_em']);                         // opcional

        if (!$rDep || !$rLoc || !$rProd || !$rQtd) {
            abort(500, 'Esquema de reservas de estoque não reconhecido.');
        }

        // 1) saldo físico
        $selDepLe = "le.$leDep as deposito";
        $selGalLe = $leGal ? "le.$leGal as galpao" : "NULL as galpao";
        $selLocLe = "le.$leLoc as local";

        $movFisico = DB::table("$LE as le")
            ->selectRaw("$selDepLe, $selGalLe, $selLocLe")
            ->selectRaw("SUM(CASE WHEN le.$leTipo = 'E' THEN le.$leQtd ELSE -le.$leQtd END) as saldo_fisico")
            ->selectRaw("0 as saldo_reservado")
            ->where("le.$leProd", $id)
            ->groupBy("le.$leDep")
            ->when($leGal, fn($q) => $q->groupBy("le.$leGal"))
            ->groupBy("le.$leLoc");

        // 2) reservado
        $selDepR = "r.$rDep as deposito";
        $selGalR = $rGal ? "r.$rGal as galpao" : "NULL as galpao";
        $selLocR = "r.$rLoc as local";

        $movReservado = DB::table("$RES as r")
            ->selectRaw("$selDepR, $selGalR, $selLocR")
            ->selectRaw("0 as saldo_fisico")
            ->selectRaw("SUM(r.$rQtd) as saldo_reservado")
            ->where("r.$rProd", $id)
            ->when($rCons || $rStat, function ($q) use ($rCons, $rStat) {
                $q->where(function ($qq) use ($rCons, $rStat) {
                    if ($rCons) $qq->whereNull("r.$rCons");
                    if ($rStat) $qq->orWhereIn("r.$rStat", ['reservado', 'ativo', 'pendente']);
                });
            })
            ->groupBy("r.$rDep")
            ->when($rGal, fn($q) => $q->groupBy("r.$rGal"))
            ->groupBy("r.$rLoc");

        // 3) união
        $union = $movFisico->unionAll($movReservado);

        $estoqueAgg = DB::query()
            ->fromSub($union, 'x')
            ->selectRaw('x.deposito, x.galpao, x.local')
            ->selectRaw('SUM(x.saldo_fisico) as saldo_fisico')
            ->selectRaw('SUM(x.saldo_reservado) as saldo_reservado')
            ->selectRaw('(SUM(x.saldo_fisico) - SUM(x.saldo_reservado)) as saldo_disponivel')
            ->groupBy('x.deposito', 'x.galpao', 'x.local');

        // 4) nomes legíveis (joins dinâmicos)
        $nameCol = function (string $table, array $cands) {
            if (!Schema::hasTable($table)) return null;
            foreach ($cands as $c) if (Schema::hasColumn($table, $c)) return $c;
            return null;
        };

        $depName = $nameCol('depositos', ['nome', 'descricao', 'titulo', 'nome_deposito', 'ds_deposito']);
        $galName = $nameCol('galpoes',   ['nome', 'descricao', 'titulo', 'nome_galpao', 'ds_galpao']);
        // em 'locais' a coluna é 'local'
        $locName = $nameCol('locais',    ['local', 'nome', 'descricao', 'titulo', 'nome_local', 'ds_local']);

        $estoqueQuery = $estoqueAgg;
        if ($depName) $estoqueQuery = $estoqueQuery->leftJoin('depositos as d', 'd.id', '=', 'x.deposito');
        if ($galName) $estoqueQuery = $estoqueQuery->leftJoin('galpoes as g',   'g.id', '=', 'x.galpao');
        if ($locName) $estoqueQuery = $estoqueQuery->leftJoin('locais as l',    'l.id', '=', 'x.local');

        $estoqueQuery = $estoqueQuery
            ->selectRaw($depName ? "COALESCE(d.$depName, x.deposito) as deposito_nome" : "x.deposito as deposito_nome")
            ->selectRaw($galName ? "COALESCE(g.$galName, x.galpao)   as galpao_nome"   : "x.galpao   as galpao_nome")
            ->selectRaw($locName ? "COALESCE(l.$locName, x.local)    as local_nome"    : "x.local    as local_nome");

        $estoque = $estoqueQuery
            ->orderBy('deposito_nome')->orderBy('galpao_nome')->orderBy('local_nome')
            ->get()
            ->map(function ($r) {
                $r->deposito = $r->deposito_nome;
                $r->galpao   = $r->galpao_nome;
                $r->local    = $r->local_nome;
                return $r;
            });

        $saldoDisponivelHeader = $estoque->sum('saldo_disponivel');

        /* ----------------- MOVIMENTAÇÕES (histórico curto) ---------------- */
        $hasCol  = fn($c) => Schema::hasColumn($LE, $c);
        $qtyCol  = $hasCol('qtd') ? 'qtd' : ($hasCol('quantidade') ? 'quantidade' : 'qtd');
        $dateCol = $hasCol('created_at') ? 'created_at' : ($hasCol('data_lanc') ? 'data_lanc' : 'created_at');
        $tipoCol = $hasCol('tipo') ? 'tipo' : ($hasCol('mov_tipo') ? 'mov_tipo' : 'tipo');

        $docCol  = collect(['documento', 'doc', 'referencia', 'ref_doc', 'nota'])->first($hasCol) ?: null;
        $userCol = collect(['usuario', 'user', 'username', 'criado_por', 'created_by'])->first($hasCol) ?: null;

        $qMov = DB::table("$LE as le")
            ->selectRaw("le.$dateCol as data_lanc")
            ->selectRaw("le.$tipoCol as tipo")
            ->selectRaw("le.$qtyCol  as quantidade")
            ->where("le.$leProd", $id)
            ->orderByDesc("le.$dateCol")
            ->limit(10);

        if ($docCol)  $qMov->selectRaw("le.$docCol  as documento");
        if ($userCol) $qMov->selectRaw("le.$userCol as usuario");

        $movs = $qMov->get()->map(function ($r) {
            if (!property_exists($r, 'documento')) $r->documento = null;
            if (!property_exists($r, 'usuario'))   $r->usuario   = null;
            return $r;
        });

        /* --------------------------- IMAGENS --------------------------- */
        $imagens = Schema::hasTable('produto_imagens')
            ? DB::table('produto_imagens')
            ->where('produto_id', $id)
            ->orderByDesc('principal')
            ->orderBy('id')
            ->get()
            : collect();

        $imagens = $imagens->map(function ($img) use ($id) {
            // pode vir como 'path' ou 'caminho'
            $raw = $img->path ?? $img->caminho ?? '';

            // Se já vier com subpasta ou URL, usa como está
            if (Str::startsWith($raw, ['http://', 'https://'])) {
                $rel = $raw;
            } elseif (Str::startsWith($raw, ['/storage/'])) {
                $rel = url($raw); // já é caminho público
            } elseif (Str::contains($raw, '/')) {
                // registro antigo
                $rel = asset('storage/' . ltrim($raw, '/'));
            } else {
                // registro novo
                $rel = asset('storage/produtos/' . $id . '/' . $raw);
            }

            $img->url   = $rel;
            $img->id    = $img->id ?? ($img->id_imagem ?? null);
            $img->is_db = !empty($img->id);

            return $img;
        });

        // garante que a foto principal (coluna anexo) apareça
        if ($produto->foto_url) {
            $jaTem = $imagens->contains(fn($i) => ($i->url ?? null) === $produto->foto_url);
            if (!$jaTem) {
                $imagens->prepend((object)[
                    'id'         => null,
                    'produto_id' => $id,
                    'url'        => $produto->foto_url,
                    'principal'  => 1,
                    'is_db'      => false,
                ]);
            }
        }

        /* ------------------------- RENDERIZAÇÃO ------------------------ */
        $data = [
            'produto'               => $produto,
            'fornecedores'          => $fornecedores,
            'estoque'               => $estoque,
            'movs'                  => $movs,
            'imagens'               => $imagens,
            'saldoDisponivelHeader' => $saldoDisponivelHeader,
        ];

        if (request()->boolean('partial')) {
            return view('supplychain.cadastros.produtos._view_offcanvas', $data);
        }

        return view('supplychain.produtos.view', $data);
    }

    public function pegarFornecedor(Request $request)
    {
        // aceita tanto ?idforn_prod= quanto ?id=
        $id = $request->input('idforn_prod', $request->input('id'));

        if (!$id || !ctype_digit((string) $id)) {
            return response()->json([
                'message' => 'Parâmetro inválido: informe o ID do fornecedor.'
            ], 422);
        }

        try {
            $row = DB::table('fornecedor')
                ->leftJoin('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
                ->leftJoin('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
                ->leftJoin('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
                ->select(
                    'fornecedor.id           as id_fornecedor',
                    'fornecedor.nome',
                    'fornecedor.nome_fantasia',
                    'fornecedor.cnpj',
                    'fornecedor.cpf',
                    'endereco.endereco',
                    'endereco.bairro',
                    'contato_fornecedor.telefone',
                    'contato_fornecedor.celular'
                )
                ->where('fornecedor.id', $id)
                ->first();

            if (!$row) {
                return response()->json(['message' => 'Fornecedor não encontrado.'], 404);
            }

            // documento preferindo CPF se existir, senão CNPJ
            $documento = $row->cpf ?: $row->cnpj;
            $docFmt    = $this->formatCnpjCpf($documento);

            // telefone preferindo telefone fixo; se não tiver, usa celular
            $telefone  = $row->telefone ?: $row->celular;

            // payload apenas com os campos que o front vai auto-preencher
            $payload = [
                'id'       => $row->id_fornecedor,
                'nome'     => $row->nome ?: $row->nome_fantasia,
                'cnpj'     => $docFmt,
                'endereco' => $row->endereco,
                'bairro'   => $row->bairro,
                'telefone' => $telefone,
            ];

            return response()->json(['dadosFornecedor' => $payload], 200);
        } catch (\Throwable $e) {
            Log::error('Erro em pegarFornecedor', ['id' => $id, 'e' => $e]);
            return response()->json(['message' => 'Erro ao consultar fornecedor.'], 500);
        }
    }

    public function pegarUfEstado(Request $request)
    {
        $resultcid = DB::table('cidades')->where('estados_cod_estados', '=', $request->uf)->get();

        return response()->json(['resultcid' => $resultcid]);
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
            ->select(
                'lancamento_estoque_novo.*',
                'produtos.nome_descricao',
                'depositos.id as deposito_id',
                'depositos.nome as deposito_nome'
            )->get();

        //dd($lanc);

        return view('supplychain.movimentacao.entrada_mercadoria.index_entradaMercadoria', ['lancamento' => $lanc]);
    }

    public function cadEntradaMercadoria()
    {
        $pedidos = DB::table('pedido_compra')->get();

        return view('supplychain.movimentacao.entrada_mercadoria.cad_entradaMercadoria', ['pedidos_compra' => $pedidos]);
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

                    'id_deposito' => 1,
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

        $pedidoId = $request->n_ped_compra;

        // 🔄 Busca dados do pedido + produto + depósito
        $pedidos = DB::table('pedido_detalhe_compra')
            ->join('pedido_compra', 'pedido_compra.id', '=', 'pedido_detalhe_compra.det_id_pedido')
            ->join('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_compra.id_fornecedor')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
            ->join('depositos', 'depositos.id', '=', 'pedido_compra.id_deposito')
            ->select(
                'pedido_detalhe_compra.*',
                'pedido_compra.id as ped_id',
                'pedido_compra.id_deposito as ped_id_deposito',
                'produtos.*',
                'depositos.id as deposito_id',
                'depositos.nome as deposito_nome'
            )
            ->where('pedido_compra.id', $pedidoId)
            ->get();



        // 📦 Verifica se XML foi enviado
        if (!$request->hasFile('xml')) {
            return response()->json([
                'error' => 'Arquivo XML não enviado.'
            ], 400);
        }

        // 📁 Armazena o XML
        $xmlFile = $request->file('xml');
        $xmlName = Str::uuid() . '.' . $xmlFile->getClientOriginalExtension();
        $xmlFile->storeAs('xml', $xmlName, 'public');
        $filePath = storage_path("app/public/xml/{$xmlName}");

        // 🧾 Verifica se o XML foi salvo e processa
        if (!File::exists($filePath)) {
            return response()->json([
                'error' => 'Erro ao localizar o XML salvo.'
            ], 500);
        }

        $xmlContent = File::get($filePath);
        $xml = new \SimpleXMLElement($xmlContent);

        // 🔍 Extrai dados do XML
        $dadosNota = $xml->NFe->infNFe->ide ?? null;
        $dadosFornecedor = $xml->NFe->infNFe->emit ?? null;
        $endFornecedor = $xml->NFe->infNFe->emit->enderEmit ?? null;
        $itensXml = $xml->NFe->infNFe->det ?? [];

        // 🧾 Mapeia produtos
        $produtos = [];
        foreach ($itensXml as $item) {
            $produtos[] = [
                'xProd'   => (string) $item->prod->xProd,
                'NCM'     => (string) $item->prod->NCM,
                'CFOP'    => (string) $item->prod->CFOP,
                'uTrib'   => (string) $item->prod->uTrib,
                'qTrib'   => (string) $item->prod->qTrib,
                'vUnTrib' => (string) $item->prod->vUnCom,
                'vProd'   => (string) $item->prod->vProd
            ];
        }

        // ✅ Retorno estruturado
        return response()->json([
            'pedido_compra'    => $pedidos,
            'dadosNota'        => $dadosNota,
            'dadosFornecedor'  => $dadosFornecedor,
            'endFornecedor'    => $endFornecedor,
            'dadosProdutos'    => $produtos
        ]);
    }

    public function DetalhesEntradaMercadoriaManual(Request $request)
    {
        $pedidoId = $request->n_ped_compra;

        // ✅ Dados do pedido de compra
        $pedido = DB::table('pedido_compra')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_compra.id_centro_custo')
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
                'depositos.nome as deposito_nome'
            )
            ->where('pedido_compra.id', $pedidoId)
            ->firstOrFail();

        // ✅ Produtos do pedido
        $produtos = DB::table('pedido_detalhe_compra')
            ->join('produtos', 'produtos.id', '=', 'pedido_detalhe_compra.det_id_produtos')
            ->join('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->select(
                'pedido_detalhe_compra.id as detalhe_id',
                'pedido_detalhe_compra.det_quantidade',
                'produtos.*',
                'unidade_medidas.sigla as unidade_descricao'
            )
            ->where('pedido_detalhe_compra.det_id_pedido', $pedidoId)
            ->get();

        // ✅ Dados do fornecedor (com endereço e contatos)
        $fornecedor = DB::table('fornecedor')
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
            ->where('fornecedor.id', $pedido->ped_id_fornecedor)
            ->first();

        // ✅ Retorno JSON para preenchimento do front-end
        return response()->json([
            'pedidos_edit'       => $pedido,
            'produtos'           => $produtos,
            'fornecedores_edit'  => $fornecedor
        ]);
    }

    //pedidos Compra
    public function indexpedidosaida()
    {
        $pedidos_det_saida = DB::table('pedido_detalhe_saida')
            ->leftjoin('pedido_saida', 'pedido_saida.id', '=', 'pedido_detalhe_saida.det_id_pedido')
            ->leftjoin('produtos', 'produtos.id', '=', 'pedido_detalhe_saida.det_id_produtos')
            ->leftJoin('dados_cadastrais_pdv', 'dados_cadastrais_pdv.id', '=', 'pedido_saida.id_pdv')
            ->leftjoin('endereco_pdv', 'endereco_pdv.id', '=', 'dados_cadastrais_pdv.endereco_id')
            ->leftjoin('contato_pdv', 'contato_pdv.id', '=', 'dados_cadastrais_pdv.contato_id')
            ->leftjoin('comissao_pdv', 'comissao_pdv.id', '=', 'dados_cadastrais_pdv.comissao_id')
            ->leftjoin('gestao_pdv', 'gestao_pdv.id', '=', 'dados_cadastrais_pdv.gestao_id')
            ->leftJoin('fornecedor', 'fornecedor.id', '=', 'pedido_saida.id_fornecedor')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_saida.id_centro_custo')
            ->leftJoin('depositos', 'depositos.id', '=', 'pedido_saida.id_deposito')
            ->select(
                'pedido_saida.id as ped_id_saida',
                'pedido_saida.id_fornecedor as saida_id_fornecedor',
                'pedido_saida.id_centro_custo as saida_id_centro_custo',
                'pedido_saida.id_deposito as saida_id_deposito',
                'pedido_saida.tipo_op as saida_tipo_op',
                'pedido_saida.frete as saida_frete',
                'pedido_saida.valor_total_tributos as saida_valor_total_tributos',
                'pedido_saida.valor_total_produtos as ped_valor_total_produtos',
                'pedido_saida.valor_total_pedido as ped_valor_total_pedido',
                'pedido_saida.status as ped_status',
                'centro_custo.id as centro_custo_id',
                'centro_custo.codigo as centro_custo_codigo',
                'centro_custo.nome_centro_custo as cc_nome_centro_custo',
                'pedido_detalhe_saida.det_vlr_uni as pdc_det_vlr_uni',
                'pedido_detalhe_saida.det_valor_tot_prod as pdc_det_valor_tot_prod',
                'pedido_detalhe_saida.det_quantidade as pdc_det_quantidade',
                'pedido_detalhe_saida.id as pds_id',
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
                'depositos.id as id_dep',
                'depositos.nome',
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

        // dd( $pedidos_det_saida);

        return view('supplychain.movimentacao.pedido_saida.index_pedidoSaida', ['pedidos_saida' => $pedidos_det_saida]);
    }

    public function cadpedidosaida(Request $request)
    {

        $fornecedores = Fornecedores::where('status', 1)->get();

        $pdv_clients = DB::table('dados_cadastrais_pdv')->get();

        $transportadora = DB::table('fornecedor')
            ->where('atua_transp', 'sim')
            ->get();

        $produtosSaida = DB::table('terminals')->get();

        $cc_agrupado = DB::table('centro_custo')->where('status', 1)->get();

        $pedidosSaida = optional(DB::table('pedido_saida')->orderBy('id', 'desc')->first());
        $lastPedIdS = $pedidosSaida->id;
        $novo_pedi_saida = $lastPedIdS + 1;

        $deposito = DB::table('depositos')->get();


        return view('supplychain.movimentacao.pedido_saida.cad_pedidosSaida', ['saida' => $novo_pedi_saida, 'clientes' => $pdv_clients, 'depositos' => $deposito, 'produtos' => $produtosSaida, 'fornecedores_prod' => $fornecedores, 'transportadora' => $transportadora, 'cc_agrupado' => $cc_agrupado]);
    }


    public function showPedidoSaida($id)
    {
        $rows = DB::select("
SELECT
  pedido_saida.id                          AS ped_id_saida,
  pedido_saida.dt_pedido_saida             AS ped_dt_pedido,  
  pedido_saida.id_fornecedor               AS saida_id_fornecedor,
  pedido_saida.id_centro_custo             AS saida_id_centro_custo,
  pedido_saida.id_deposito                 AS saida_id_deposito,
  pedido_saida.tipo_op                     AS saida_tipo_op,
  pedido_saida.frete                       AS saida_frete,
  pedido_saida.valor_total_tributos        AS saida_valor_total_tributos,
  pedido_saida.valor_total_produtos        AS ped_valor_total_produtos,
  pedido_saida.valor_total_pedido          AS ped_valor_total_pedido,
  pedido_saida.status                      AS ped_status,

  centro_custo.id                          AS centro_custo_id,
  centro_custo.codigo                      AS centro_custo_codigo,
  centro_custo.nome_centro_custo           AS cc_nome_centro_custo,

  pedido_detalhe_saida.det_vlr_uni         AS pdc_det_vlr_uni,
  pedido_detalhe_saida.det_valor_tot_prod  AS pdc_det_valor_tot_prod,
  pedido_detalhe_saida.det_quantidade      AS pdc_det_quantidade,
  pedido_detalhe_saida.id                  AS pds_id,

  produtos.id                              AS prod_id,
  produtos.nome_descricao                  AS prod_nome_descricao,
  produtos.sku                             AS prod_sku,
  produtos.ncm                             AS prod_ncm,
  produtos.icms                            AS prod_icms,
  produtos.ipi                             AS prod_ipi,
  produtos.pis                             AS prod_pis,
  produtos.cofins                          AS prod_cofins,
  produtos.icms_st                         AS prod_icms_st,
  produtos.pisco_monofasico                AS prod_pisco_monofasico,
  produtos.estoque_minimo                  AS prod_estoque_minimo,
  produtos.estoque_maximo                  AS prod_estoque_maximo,

  depositos.id                             AS id_dep,
  depositos.nome                           AS nome_deposito,

  dados_cadastrais_pdv.id                  AS id_dados,
  dados_cadastrais_pdv.nome                AS nome_pdv,
  dados_cadastrais_pdv.business,
  dados_cadastrais_pdv.tp_estabelecimento,
  dados_cadastrais_pdv.cnpj,
  dados_cadastrais_pdv.contribuinte,
  dados_cadastrais_pdv.i_estadual,
  dados_cadastrais_pdv.rg,
  dados_cadastrais_pdv.orgao_emissor,
  dados_cadastrais_pdv.endereco_id,
  dados_cadastrais_pdv.gestao_id,
  dados_cadastrais_pdv.contato_id,
  dados_cadastrais_pdv.comissao_id,
  dados_cadastrais_pdv.terminais_id,
  dados_cadastrais_pdv.tipo_pdv,
  dados_cadastrais_pdv.anexo,

  contato_pdv.id                           AS id_contatopdv,
  contato_pdv.gerente_resp,
  contato_pdv.telefone,
  contato_pdv.email,

  gestao_pdv.id                            AS id_gestaopdv,
  gestao_pdv.nome_operador,
  gestao_pdv.nome_gerente,
  gestao_pdv.nome_adm,
  gestao_pdv.nome_adm_rua,

  comissao_pdv.id                          AS id_comissaopdv,
  comissao_pdv.pdv,
  comissao_pdv.operador,
  comissao_pdv.gerente,

  endereco_pdv.id                          AS id_enderecopdv,
  endereco_pdv.cep,
  endereco_pdv.logradouro,
  endereco_pdv.numero,
  endereco_pdv.bairro,
  endereco_pdv.uf,
  endereco_pdv.cidade,
  endereco_pdv.referencia,
  endereco_pdv.distrito

FROM pedido_detalhe_saida
LEFT JOIN pedido_saida          ON pedido_saida.id = pedido_detalhe_saida.det_id_pedido
LEFT JOIN produtos              ON produtos.id = pedido_detalhe_saida.det_id_produtos
LEFT JOIN dados_cadastrais_pdv  ON dados_cadastrais_pdv.id = pedido_saida.id_pdv
LEFT JOIN endereco_pdv          ON endereco_pdv.id = dados_cadastrais_pdv.endereco_id
LEFT JOIN contato_pdv           ON contato_pdv.id = dados_cadastrais_pdv.contato_id
LEFT JOIN comissao_pdv          ON comissao_pdv.id = dados_cadastrais_pdv.comissao_id
LEFT JOIN gestao_pdv            ON gestao_pdv.id = dados_cadastrais_pdv.gestao_id
LEFT JOIN centro_custo          ON centro_custo.id = pedido_saida.id_centro_custo
LEFT JOIN depositos             ON depositos.id = pedido_saida.id_deposito
WHERE pedido_saida.id = :id_pedido
    ", ['id_pedido' => $id]);

        if (empty($rows)) {
            abort(404, 'Pedido não encontrado');
        }

        // dd($rows);

        // Cabeçalho
        $h = (array) $rows[0];

        $pedido = (object) [
            'ped_id_saida'     => $h['ped_id_saida'] ?? null,
            'data_pedido'      => $h['ped_dt_pedido'] ?? null,
            'status'           => $h['ped_status'] ?? 'EM ABERTO',
            'saida_tpoperacao' => $h['saida_tipo_op'] ?? null,
            'saida_frete'      => $h['saida_frete'] ?? null,

            // CC / Depósito
            'cc_codigo'        => $h['centro_custo_codigo'] ?? null,
            'cc_nome'          => $h['cc_nome_centro_custo'] ?? null,
            'deposito'         => $h['nome_deposito'] ?? null,

            // PDV / Destinatário
            'pdv_nome'         => $h['nome_pdv'] ?? null,
            'pdv_cnpj'         => $h['cnpj'] ?? null,
            'pdv_tipo'         => $h['tipo_pdv'] ?? null,
            'pdv_telefone'     => $h['telefone'] ?? null,
            'pdv_endereco'     => $h['logradouro'] ?? null,
            'pdv_numero'       => $h['numero'] ?? null,
            'pdv_bairro'       => $h['bairro'] ?? null,
            'pdv_cidade'       => $h['cidade'] ?? null,
            'pdv_uf'           => $h['uf'] ?? null,
            'pdv_cep'          => $h['cep'] ?? null,

            // Fornecedor
            'fornecedor_id'    => $h['saida_id_fornecedor'] ?? null,

            // Totais
            'total_tributos'   => (float)($h['saida_valor_total_tributos']  ?? 0),
            'total_produtos'   => (float)($h['ped_valor_total_produtos']    ?? 0),
            'total_pedido'     => (float)($h['ped_valor_total_pedido']      ?? 0),
        ];

        $pedidoId = $pedido->ped_id_saida ?? null;

        // Itens (sku, nome do terminal, qtd, vlr uni, total produto, ncm)
        $itensRaw = DB::table('pedido_detalhe_saida as pds')
            ->join('pedido_saida as ps', 'ps.id', '=', 'pds.det_id_pedido')
            ->join('terminals as t', 't.sku', '=', 'pds.det_id_produtos')
            ->join('produtos as prod', 'prod.sku', '=', 't.sku')
            ->where('ps.id', $pedidoId)
            ->select([
                'prod.sku',
                't.nome as terminal_nome',
                'pds.det_quantidade',
                'pds.det_vlr_uni',
                'pds.det_valor_tot_prod',
                'prod.ncm',
            ])
            ->get();

        // Itens
        $itens = $itensRaw->map(fn($r) => [
            'sku'                => $r->sku,
            'descricao'      => $r->terminal_nome,
            'quantidade'         => (float) $r->det_quantidade,
            'valor_unidade'      => (float) $r->det_vlr_uni,
            'valor_total_produto' => (float) $r->det_valor_tot_prod,
            'ncm'                => $r->ncm,
        ]);

        //dd($itens);

        $fornecedor = null;
        $fornecedorId = $pedido->fornecedor_id ?? null;

        if ($fornecedorId) {
            $fornecedor = DB::table('fornecedor')
                ->leftJoin('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
                ->leftJoin('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
                ->leftJoin('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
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
                ->where('fornecedor.id', $fornecedorId)
                ->first();
        }

        return view('supplychain.movimentacao.pedido_saida.visu_pedidosSaida', compact('pedido', 'itens', 'fornecedor'));
    }

    public function createpedidosaida(Request $request)
    {
        try {
            // Validação básica (você pode expandir com regras)
            $request->validate([
                'forn_prod'        => 'required|integer',
                'saida_ccagrupado' => 'nullable|integer',
                'depositos'        => 'nullable|integer',
                'saida_pdv'        => 'required|integer',
                'saida_transp'     => 'nullable|integer',
                'saida_dtpedido'   => 'required|string',
                'saida_tpoperacao' => 'required|string',
                'saida_frete'      => 'nullable|string',
                'saidaTotalProds'  => 'required',
                'saidaTotalVenda'  => 'required',
                'saidaimp'         => 'nullable',
                'produtosSaida'    => 'required|json',
            ]);

            // Inserir pedido e recuperar o ID
            $pedidoId = DB::table('pedido_saida')->insertGetId([
                'id_fornecedor'         => $request->forn_prod,
                'id_centro_custo'       => $request->saida_ccagrupado,
                'id_deposito'           => $request->depositos,
                'id_pdv'                => $request->saida_pdv,
                'id_transportadora'     => $request->saida_transp,
                'dt_pedido_saida'       => $request->saida_dtpedido,
                'tipo_op'               => $request->saida_tpoperacao,
                'frete'                 => $request->saida_frete,
                'valor_total_produtos'  => str_replace(['.', ','], ['', '.'], $request->saidaTotalProds),
                'valor_total_pedido'    => str_replace(['.', ','], ['', '.'], $request->saidaTotalVenda),
                'valor_total_tributos'  => str_replace(['.', ','], ['', '.'], $request->saidaimp ?? 0),
                'status'                => '1',
                'created_at'            => now(),
                'updated_at'            => now(),
            ]);

            // Processar produtos
            $produtos = json_decode($request->produtosSaida, true);

            $produtosFiltrados = array_filter($produtos, function ($p) {
                return isset($p['idProduto'], $p['qtd'], $p['vlr_uni']) &&
                    $p['idProduto'] !== "0" &&
                    is_numeric($p['qtd']) && is_numeric($p['vlr_uni']);
            });

            $itens = array_map(function ($p) use ($pedidoId) {
                return [
                    'det_id_produtos'        => (int) $p['idProduto'],
                    'det_id_pedido'          => (int) $pedidoId,
                    'det_quantidade'         => (int) $p['qtd'],
                    'det_vlr_uni'            => $p['vlr_uni'],
                    'det_valor_tot_prod'     => str_replace(['.', ','], ['', '.'], $p['total']),
                    'det_valor_tot_tributos' => $p['tributosprod'] ?? null,
                    'det_icms_aliq'          => $p['icms_aliq'] ?? null,
                    'det_icms'               => $p['icms'] ?? null,
                    'det_ipi_aliq'           => $p['ipi_aliq'] ?? null,
                    'det_ipi'                => $p['ipi'] ?? null,
                    'det_pis_aliq'           => $p['pis_aliq'] ?? null,
                    'det_pis'                => $p['pis'] ?? null,
                    'det_cofins_aliq'        => $p['cofins_aliq'] ?? null,
                    'det_cofins'             => $p['cofins'] ?? null,
                    'status'             => 0 ?? null,
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ];
            }, $produtosFiltrados);

            DB::table('pedido_detalhe_saida')->insert($itens);

            return response()->json(['success' => true, 'pedido_id' => $pedidoId]);
        } catch (\Exception $e) {
            Log::error('Erro ao criar pedido de saída: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Erro ao processar o pedido.'], 500);
        }
    }

    public function Detalhespedidosaida(Request $request)
    {
        $pedidos_det_saida = DB::table('pedido_detalhe_saida')
            ->join('pedido_saida', 'pedido_saida.id', '=', 'pedido_detalhe_saida.det_id_pedido')
            ->join('terminals as t', 't.sku', '=', 'pedido_detalhe_saida.det_id_produtos')
            //->join('terminal_component as tc', 'tc.terminal_id', '=', 't.id') // descomentável se necessário
            //->join('components as c', 'c.id', '=', 'tc.component_id') // descomentável se necessário
            ->join('produtos as prod', 'prod.sku', '=', 't.sku')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.id_fornecedor')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_saida.id_centro_custo')
            ->join('depositos', 'depositos.id', '=', 'pedido_saida.id_deposito')
            ->select([
                'pedido_detalhe_saida.det_id_pedido as pedido_detalhe_saida_id',
                'pedido_detalhe_saida.det_id_produtos as pedido_detalhe_saida_produtos',
                'pedido_detalhe_saida.det_vlr_uni as valor_unidade',
                'pedido_detalhe_saida.det_quantidade as quantidade_do_pedido',
                'pedido_detalhe_saida.det_valor_tot_prod as valor_total_produtos',
                'pedido_detalhe_saida.det_valor_tot_tributos as total_tributos',
                'prod.ncm as ncm',
                'prod.sku',
                'pedido_saida.valor_total_pedido as total_pedido',
                'pedido_saida.status as ped_status',
                'pedido_saida.id as ped_id_saida',
                'pedido_saida.id_centro_custo',
                't.nome as terminal_nome',
                't.sku as terminal_sku',
                //'c.nome as componentes_nome',
                //'c.sku as componentes_sku',
                'fornecedor.id as forn_id',
                'fornecedor.nome as forn_nome',
                'depositos.id as dep_id',
                'depositos.nome as dep_nome',
                'pedido_saida.id_deposito'
                //'produtos.id as produtos_id'
            ]);

        //dd($pedidos_det_saida);

        if ($request->dataId == 2 || $request->dataId == 1 || $request->dataId == 3 || $request->dataId == 4 || $request->dataId == 5 || $request->dataId == 6 || $request->dataId == 7) {
            $pedidos_det_saida->where('pedido_saida.status', $request->dataId);
        }

        $pedidos_det_saida = $pedidos_det_saida->get();
        //dd($pedidos_det_saida);

        return response()->json(['pedidos_saida' => $pedidos_det_saida]);
    }

    public function pegar_pdv(Request $request)
    {

        //dd($request);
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
            )->where('dados_cadastrais_pdv.id', $request->item_pdv)->first();

        return response()->json(['dcpdv' => $dcpdv]);
    }



    public function verificarEstoquePedido($id)
    {
        // Subquery: Estoque por produto (saldo físico consolidado)
        $lanc = DB::table('lancamento_estoque_novo')
            ->select('id_produto', DB::raw('SUM(quantidade) AS qtd_estoque'))
            ->groupBy('id_produto');

        // Subquery: Reservas totais por produto (todas os pedidos)
        $reservas = DB::table('reservas_estoque')
            ->select('id_produto', DB::raw('SUM(qtd_reservada) AS qtd_reservada'))
            ->groupBy('id_produto');

        // Subquery: Reservas deste pedido por produto (para detectar terminais já reservados)
        $reservadoPedido = DB::table('reservas_estoque')
            ->where('id_pedido', $id)
            ->select('id_produto', DB::raw('SUM(qtd_reservada) AS reservado_pedido'))
            ->groupBy('id_produto');

        // Subquery: necessidades POR TERMINAL (linha = terminal + componente)
        $necessidades = DB::table('pedido_detalhe_saida AS psi')
            ->join('terminals AS t', 't.sku', '=', 'psi.det_id_produtos')
            ->join('terminal_component AS tci', 'tci.terminal_id', '=', 't.id')
            ->join('components AS comp', 'comp.id', '=', 'tci.component_id')
            ->join('produtos AS prod', 'prod.sku', '=', 'comp.sku')
            ->where('psi.det_id_pedido', $id)
            ->groupBy('t.id', 't.nome', 't.sku', 'comp.id', 'comp.nome', 'prod.id')
            ->select([
                't.id   AS terminal_id',
                't.nome AS terminal_nome',
                't.sku  AS terminal_sku',
                'comp.id   AS component_id',
                'comp.nome AS nome_componente',
                'prod.id   AS id_prod',
                DB::raw('SUM(tci.qtd * psi.det_quantidade) AS qtd_necessaria'),
            ]);

        // Base por componente + terminal, já com estoque, reservas e "reservado neste pedido"
        $base = DB::query()
            ->fromSub($necessidades, 'R')
            ->leftJoinSub($lanc, 'L', fn($j) => $j->on('L.id_produto', '=', 'R.id_prod'))
            ->leftJoinSub($reservas, 'V', fn($j) => $j->on('V.id_produto', '=', 'R.id_prod'))
            ->leftJoinSub($reservadoPedido, 'RP', fn($j) => $j->on('RP.id_produto', '=', 'R.id_prod'))
            ->select([
                'R.terminal_id',
                'R.terminal_nome',
                'R.terminal_sku',
                'R.component_id',
                'R.nome_componente',
                'R.id_prod',
                'R.qtd_necessaria',

                // estoque disponível (físico - reservas totais)
                DB::raw('(COALESCE(L.qtd_estoque,0) - COALESCE(V.qtd_reservada,0)) AS qtd_estoque'),
                DB::raw('(COALESCE(L.qtd_estoque,0) - COALESCE(V.qtd_reservada,0)) AS saldo_disponivel'),

                // quanto já está reservado PARA ESTE PEDIDO
                DB::raw('COALESCE(RP.reservado_pedido, 0) AS reservado_pedido'),

                // status por componente (apenas OK / Falta)
                DB::raw("
                CASE 
                  WHEN (COALESCE(L.qtd_estoque,0) - COALESCE(V.qtd_reservada,0)) >= R.qtd_necessaria 
                  THEN 'OK' 
                  ELSE 'Falta' 
                END AS status_estoque
            "),

                // faltante calculado
                DB::raw("GREATEST(R.qtd_necessaria - (COALESCE(L.qtd_estoque,0) - COALESCE(V.qtd_reservada,0)), 0) AS falta"),

                // flag por componente: já reservado neste pedido?
                DB::raw("CASE WHEN COALESCE(RP.reservado_pedido, 0) >= R.qtd_necessaria THEN 1 ELSE 0 END AS comp_reservado")
            ]);

        // Flag por terminal: 1 quando TODOS os componentes desse terminal já têm reserva suficiente neste pedido
        $termFlag = DB::query()
            ->fromSub($base, 'B1')
            ->groupBy('B1.terminal_id')
            ->select([
                'B1.terminal_id',
                DB::raw("CASE WHEN COUNT(*) > 0 AND SUM(B1.comp_reservado) = COUNT(*) THEN 1 ELSE 0 END AS terminal_reservado"),
            ]);

        // Resultado final (junta a base com a flag do terminal)
        $componentes = DB::query()
            ->fromSub($base, 'B')
            ->leftJoinSub($termFlag, 'TF', fn($j) => $j->on('TF.terminal_id', '=', 'B.terminal_id'))
            ->select([
                'B.terminal_id',
                'B.terminal_nome',
                'B.terminal_sku',
                'B.component_id',
                'B.nome_componente',
                'B.id_prod',
                'B.qtd_necessaria',
                'B.qtd_estoque',
                'B.saldo_disponivel',
                'B.reservado_pedido',
                'B.status_estoque',
                'B.falta',
                DB::raw('COALESCE(TF.terminal_reservado, 0) AS terminal_reservado'),
            ])
            ->orderBy('B.terminal_nome')
            ->orderBy('B.nome_componente')
            ->get();

        return response()->json($componentes);
    }




    public function aprovarPedido(Request $request, $pedidoId)
    {
        DB::beginTransaction();

        try {
            $terminalId = $request->integer('terminal_id') ?: null;
            $now = now();

            // Saldo físico por produto
            $subLanc = DB::table('lancamento_estoque_novo')
                ->select('id_produto', DB::raw('SUM(quantidade) AS qtd_estoque'))
                ->groupBy('id_produto');

            // Reservas totais por produto
            $subRes = DB::table('reservas_estoque')
                ->select('id_produto', DB::raw('SUM(qtd_reservada) AS qtd_reservada'))
                ->groupBy('id_produto');

            // Necessidades (pedido inteiro ou terminal específico)
            $componentes = DB::table('pedido_detalhe_saida AS psi')
                ->join('terminals AS t', 't.sku', '=', 'psi.det_id_produtos')
                ->join('terminal_component AS tci', 'tci.terminal_id', '=', 't.id')
                ->join('components AS comp', 'comp.id', '=', 'tci.component_id')
                ->join('produtos AS prod', 'prod.sku', '=', 'comp.sku')
                ->leftJoinSub($subLanc, 'lanc', fn($j) => $j->on('lanc.id_produto', '=', 'prod.id'))
                ->leftJoinSub($subRes,  'res',  fn($j) => $j->on('res.id_produto',  '=', 'prod.id'))
                ->where('psi.det_id_pedido', $pedidoId)
                ->when($terminalId, fn($q) => $q->where('t.id', $terminalId))
                ->groupBy('t.id', 'prod.id')
                ->select([
                    't.id AS terminal_id',
                    'prod.id AS id_produto',
                    DB::raw('SUM(tci.qtd * psi.det_quantidade) AS qtd_necessaria'),
                    DB::raw('COALESCE(MAX(lanc.qtd_estoque),0) - COALESCE(MAX(res.qtd_reservada),0) AS qtd_disponivel'),
                ])
                ->get();

            if ($componentes->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $terminalId
                        ? 'Nenhum componente encontrado para este terminal no pedido.'
                        : 'Nenhum componente encontrado para este pedido.',
                ], 404);
            }

            foreach ($componentes as $c) {
                if ((float)$c->qtd_disponivel < (float)$c->qtd_necessaria) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Estoque insuficiente para aprovar ' . ($terminalId ? 'este terminal.' : 'o pedido.'),
                    ], 422);
                }
            }

            // Limpa reservas antigas do escopo
            $prodIds = $componentes->pluck('id_produto')->unique()->values();
            $termIds = $componentes->pluck('terminal_id')->unique()->values();

            $del = DB::table('reservas_estoque')
                ->where('id_pedido', $pedidoId)
                ->whereIn('id_produto', $prodIds);

            if ($terminalId) {
                $del->where('terminal_id', $terminalId);
            } else {
                $del->whereIn('terminal_id', $termIds);
            }
            $del->delete();

            // Insere novas reservas (com terminal_id)
            $rows = [];
            foreach ($componentes as $c) {
                $rows[] = [
                    'id_produto'    => $c->id_produto,
                    'qtd_reservada' => $c->qtd_necessaria,
                    'id_pedido'     => $pedidoId,
                    'terminal_id'   => $c->terminal_id,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
            DB::table('reservas_estoque')->insert($rows);

            $pedidoAprovado = false;

            if ($terminalId) {
                // Parcial: marca apenas as linhas do terminal como reservadas
                $linhasIds = DB::table('pedido_detalhe_saida AS psi')
                    ->join('terminals AS t', 't.sku', '=', 'psi.det_id_produtos')
                    ->where('psi.det_id_pedido', $pedidoId)
                    ->where('t.id', $terminalId)
                    ->pluck('psi.id')
                    ->all();

                if (!empty($linhasIds)) {
                    DB::table('pedido_detalhe_saida')
                        ->whereIn('id', $linhasIds)
                        ->update(['status' => 2, 'updated_at' => $now]);
                }

                // Se não restam linhas pendentes, aprova o pedido
                $restantes = DB::table('pedido_detalhe_saida')
                    ->where('det_id_pedido', $pedidoId)
                    ->where('status', '<>', 2)
                    ->exists();

                if (!$restantes) {
                    DB::table('pedido_saida')
                        ->where('id', $pedidoId)
                        ->update(['status' => 2, 'updated_at' => $now]);
                    $pedidoAprovado = true;
                }
            } else {
                // Total
                DB::table('pedido_detalhe_saida')
                    ->where('det_id_pedido', $pedidoId)
                    ->update(['status' => 2, 'updated_at' => $now]);

                DB::table('pedido_saida')
                    ->where('id', $pedidoId)
                    ->update(['status' => 2, 'updated_at' => $now]);

                $pedidoAprovado = true;
            }

            DB::commit();

            return response()->json([
                'success'          => true,
                'message'          => $terminalId
                    ? 'Terminal aprovado e componentes reservados com sucesso!'
                    : 'Pedido aprovado com sucesso!',
                'pedido_aprovado'  => $pedidoAprovado,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erro ao aprovar ' . ($terminalId ? 'o terminal.' : 'o pedido.'),
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function mostrarChecklist($pedidoId)
    {
        // 1) Status do pedido
        $status = DB::table('pedido_saida')
            ->where('id', $pedidoId)
            ->value('status');

        // 2) Subquery de reservas agregadas por pedido + terminal + produto
        //    (mostrando apenas o que está reservado; ajuste se quiser incluir 'consumido')
        $reservasSub = DB::table('reservas_estoque')
            ->select(
                'id_pedido',
                'terminal_id',
                'id_produto',
                DB::raw('SUM(qtd_reservada) AS qtd_reservada')
            )
            ->where('id_pedido', $pedidoId)
            ->where('status', 'reservado')
            ->groupBy('id_pedido', 'terminal_id', 'id_produto');

        // 3) Subquery de checklist por pedido + terminal + produto (⚠️ inclui terminal_id!)
        $chkSub = DB::table('checklist_producao')
            ->select(
                'id_pedido',
                'terminal_id',
                'id_produto',
                DB::raw('MAX(separado) AS separado'),
                DB::raw('MAX(produzido) AS produzido'),
                DB::raw('MAX(double_check) AS double_check')
            )
            ->where('id_pedido', $pedidoId)
            ->groupBy('id_pedido', 'terminal_id', 'id_produto');

        // 4) Query principal (agrega por terminal + produto)
        $itens = DB::table('pedido_detalhe_saida as p')
            ->join('terminals as t', 't.sku', '=', 'p.det_id_produtos')
            ->join('terminal_component as tc', 'tc.terminal_id', '=', 't.id')
            ->join('components as c', 'c.id', '=', 'tc.component_id')
            ->join('produtos as prod', 'prod.sku', '=', 'c.sku')

            // JOIN reservas agregadas (com terminal_id)
            ->leftJoinSub($reservasSub, 'r', function ($join) {
                $join->on('r.id_pedido', '=', 'p.det_id_pedido')
                    ->on('r.id_produto', '=', 'prod.id')
                    ->on('r.terminal_id', '=', 't.id');
            })

            // JOIN checklist agregada (com terminal_id)
            ->leftJoinSub($chkSub, 'chk', function ($join) {
                $join->on('chk.id_pedido', '=', 'p.det_id_pedido')
                    ->on('chk.id_produto', '=', 'prod.id')
                    ->on('chk.terminal_id', '=', 't.id');
            })

            ->where('p.det_id_pedido', $pedidoId)

            ->select(
                't.nome as terminal_nome',
                't.id as terminal_id',
                'prod.id as codigo',
                'prod.nome_descricao as material',
                DB::raw('SUM(tc.qtd * p.det_quantidade) as qtd_esperada'),
                DB::raw('"UN" as tipo'),
                DB::raw('COALESCE(MAX(r.qtd_reservada), 0) as qtd_consumida'),
                DB::raw('COALESCE(MAX(chk.separado), 0) as separado'),
                DB::raw('COALESCE(MAX(chk.produzido), 0) as produzido'),
                DB::raw('COALESCE(MAX(chk.double_check), 0) as double_check')
            )

            ->groupBy('t.nome', 't.id', 'prod.id', 'prod.nome_descricao')
            ->orderBy('t.nome')
            ->orderBy('prod.nome_descricao')
            ->get()

            // força numérico nos flags para o front não marcar "0" como truthy
            ->map(function ($row) {
                $row->terminal_id   = (int) $row->terminal_id;
                $row->codigo        = (int) $row->codigo;
                $row->qtd_esperada  = (float) $row->qtd_esperada;
                $row->qtd_consumida = (float) $row->qtd_consumida;
                $row->separado      = (int) $row->separado;
                $row->produzido     = (int) $row->produzido;
                $row->double_check  = (int) $row->double_check;
                return $row;
            })
            ->groupBy('terminal_nome');

        return response()->json([
            'status'    => $status,
            'checklist' => $itens,
        ]);
    }


    /* public function salvarChecklist(Request $request)
    {
        $pedidoId  = (int) $request->input('pedido_id');
        $checklist = $request->input('checklist', []);

        if (!$pedidoId) {
            return response()->json(['success' => false, 'message' => 'pedido_id é obrigatório'], 422);
        }
        if (!is_array($checklist)) {
            return response()->json(['success' => false, 'message' => 'payload checklist inválido'], 422);
        }

        try {
            DB::transaction(function () use ($pedidoId, $checklist) {

                foreach ($checklist as $item) {
                    // --- 1) Resolver produtoId: aceita ID numérico OU SKU ---
                    $rawCodigo = $item['codigo'] ?? null;
                    $produtoId = null;

                    if (is_numeric($rawCodigo)) {
                        $produtoId = (int) $rawCodigo;
                    } elseif (!empty($rawCodigo)) {
                        $produtoId = (int) DB::table('produtos')->where('sku', $rawCodigo)->value('id');
                    }

                    if ($produtoId <= 0) {
                        throw new \RuntimeException("Produto inválido para código: " . var_export($rawCodigo, true));
                    }

                    //echo $item['separado']; 

                    // flags do checklist
                    $separado    = (int) ($item['separado'] ?? 0);
                    $produzido   = (int) ($item['produzido'] ?? 0);
                    $doubleCheck = (int) ($item['double_check'] ?? 0);
                    $terminalId  = isset($item['terminal_id']) ? (int) $item['terminal_id'] : null;

                    // --- 2) UPDATE-then-INSERT no checklist_producao (created_at só no INSERT) ---
                    $where = ['id_pedido' => $pedidoId, 'id_produto' => $produtoId];

                   // echo $separado;
                   // dd($where);

                    $updated = DB::table('checklist_producao')
                        ->where($where)
                        ->update([
                            'separado'     => 1,
                            'produzido'    => $produzido,
                            'double_check' => $doubleCheck,
                        ]);

                       // dd($updated);

                    if ($updated === 0) {
                        DB::table('checklist_producao')->insert([
                            'id_pedido'    => $pedidoId,
                            'id_produto'   => $produtoId,
                            'separado'     => $separado,
                            'produzido'    => $produzido,
                            'double_check' => $doubleCheck,
                            'created_at'   => now(),
                            'updated_at'   => now(),
                        ]);
                    }

                    // --- 3) Consumir reservas quando PRODUZIDO ---
                    if ($produzido === 1) {
                        // Bloqueia as reservas com status 'reservado' do escopo (pedido + produto [+ terminal])
                        $reservas = DB::table('reservas_estoque')
                            ->select('id', 'id_deposito', 'qtd_reservada')
                            ->where('id_pedido',  $pedidoId)
                            ->where('id_produto', $produtoId)
                            ->when(!is_null($terminalId), fn($q) => $q->where('terminal_id', $terminalId))
                            ->where('status', 'reservado')
                            ->lockForUpdate()
                            ->get();

                        if ($reservas->isNotEmpty()) {
                            // Agrupa por depósito para não misturar depósitos diferentes
                            $porDeposito = $reservas->groupBy('id_deposito');

                            foreach ($porDeposito as $idDeposito => $rows) {
                                $qtd = (float) $rows->sum('qtd_reservada');
                                if ($qtd <= 0) {
                                    continue;
                                }

                                // Lançamento de SAÍDA (quantidade NEGATIVA)
                                $lancId = DB::table('lancamento_estoque_novo')->insertGetId([
                                    'id_deposito'    => $idDeposito,                 // pode ser null se sua reserva permitir null
                                    'id_produto'     => $produtoId,
                                    'id_pedido'      => $pedidoId,
                                    'num_nfe'        => null,
                                    'quantidade'     => -(int) round($qtd),         // sua coluna é INT; se puder, mude para DECIMAL
                                    'tipo_movimento' => 'saida',
                                    'tipo_lanc'      => 'reserva_consumida',
                                    'obc_lanc'       => 'Consumo de reserva do pedido #' . $pedidoId . ($terminalId ? ' (terminal ' . $terminalId . ')' : ''),
                                    'anexo_xml_nfe'  => null,
                                    'created_at'     => now(),
                                    'updated_at'     => now(),
                                ]);

                                // Marca reservas como CONSUMIDAS e referencia o lançamento de saída
                                DB::table('reservas_estoque')
                                    ->whereIn('id', $rows->pluck('id'))
                                    ->update([
                                        'status'              => 'consumido',
                                        'consumido_em'        => now(),
                                        'lancamento_saida_id' => $lancId,
                                        'updated_at'          => now(),
                                    ]);
                            }
                        }
                    }
                }

                // --- 4) Atualiza status do pedido_saida conforme avanço do checklist ---
                $total = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->count();

                if ($total > 0) {
                    $separados = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->where('separado', 1)->count();
                    $produzidos = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->where('produzido', 1)->count();
                    $dbl = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->where('double_check', 1)->count();

                    // aplica o MAIOR status atingido
                    if ($dbl === $total) {
                        DB::table('pedido_saida')->where('id', $pedidoId)->update(['status' => 5, 'updated_at' => now()]);
                    } elseif ($produzidos === $total) {
                        DB::table('pedido_saida')->where('id', $pedidoId)->update(['status' => 4, 'updated_at' => now()]);
                    } elseif ($separados === $total) {
                        DB::table('pedido_saida')->where('id', $pedidoId)->update(['status' => 3, 'updated_at' => now()]);
                    }
                }
            });

            return response()->json(['success' => true, 'message' => 'Checklist salvo com sucesso.']);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao salvar checklist.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    } */



    public function salvarChecklist(Request $request)
    {
        $validated = $request->validate([
            'pedido_id'               => ['required', 'integer'],
            'checklist'               => ['required', 'array', 'min:1'],
            'checklist.*.codigo'      => ['required', 'integer'],  // produtos.id
            'checklist.*.terminal_id' => ['required', 'integer'],
            'checklist.*.separado'    => ['nullable', 'in:0,1'],
            'checklist.*.produzido'   => ['nullable', 'in:0,1'],
            'checklist.*.double_check' => ['nullable', 'in:0,1'],
        ]);

        $pedidoId = (int) $validated['pedido_id'];
        $itens    = $validated['checklist'];
        $now      = now();

        DB::transaction(function () use ($pedidoId, $itens, $now) {

            // Helper para BAIXAR reservas e lançar SAÍDA para (pedido, terminal, produto)
            $consumirReservas = function (int $terminalId, int $produtoId) use ($pedidoId, $now) {

                // Agrupa reservas em aberto por depósito
                $reservas = DB::table('reservas_estoque')
                    ->selectRaw('id_deposito AS id_deposito, SUM(qtd_reservada) AS qtd')
                    ->where('id_pedido',   $pedidoId)
                    ->where('terminal_id', $terminalId)
                    ->where('id_produto',  $produtoId)
                    ->where('status',     'reservado')
                    ->groupBy('id_deposito')
                    ->lockForUpdate()
                    ->get();

                foreach ($reservas as $r) {
                    $depId = (int) $r->id_deposito;
                    $qtd   = (float) $r->qtd;
                    if ($depId <= 0 || $qtd <= 0) {
                        continue;
                    }

                    // Lançamento de SAÍDA (troque 'id_deposito' abaixo se sua coluna for 'deposito_id')
                    $lancId = DB::table('lancamento_estoque_novo')->insertGetId([
                        'id_produto'     => $produtoId,
                        'id_deposito'    => $depId,
                        'quantidade'     => $qtd,
                        'tipo_movimento' => 'saida',
                        'id_pedido'      => $pedidoId,   // remova se a tabela não tiver estas colunas
                        'terminal_id'    => $terminalId, // idem
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]);

                    // Marcar reservas do mesmo depósito como CONSUMIDAS
                    DB::table('reservas_estoque')
                        ->where('id_pedido',   $pedidoId)
                        ->where('terminal_id', $terminalId)
                        ->where('id_produto',  $produtoId)
                        ->where('status',     'reservado')
                        ->where('id_deposito', $depId)
                        ->update([
                            'status'              => 'consumido',
                            'consumido_em'        => $now,
                            'lancamento_saida_id' => $lancId,
                            'updated_at'          => $now,
                        ]);
                }
            };

            // 1) Aplique updates PARCIAIS e dispare baixa quando 'separado' muda 0->1
            foreach ($itens as $item) {
                $terminalId = (int) $item['terminal_id'];
                $produtoId  = (int) $item['codigo'];

                // trava linha atual
                $row = DB::table('checklist_producao')
                    ->where('id_pedido', $pedidoId)
                    ->where('terminal_id', $terminalId)
                    ->where('id_produto',  $produtoId)
                    ->lockForUpdate()
                    ->first();

                $update = ['updated_at' => $now];
                $fieldsChanged = false;
                $deveConsumirAgora = false; // gatilho

                // Campos parciais
                if (array_key_exists('separado', $item)) {
                    $update['separado'] = (int) $item['separado'];
                    $fieldsChanged = true;
                    $prevSep = (int)($row->separado ?? 0);
                    if ($prevSep === 0 && (int)$item['separado'] === 1) {
                        $deveConsumirAgora = true; // mudou 0->1
                    }
                }
                if (array_key_exists('produzido', $item)) {
                    $update['produzido'] = (int) $item['produzido'];
                    $fieldsChanged = true;
                }
                if (array_key_exists('double_check', $item)) {
                    $update['double_check'] = (int) $item['double_check'];
                    $fieldsChanged = true;
                }

                if (!$row) {
                    // cria linha nova (default 0/0/0) + parciais enviados
                    $insert = array_merge([
                        'id_pedido'    => $pedidoId,
                        'terminal_id'  => $terminalId,
                        'id_produto'   => $produtoId,
                        'separado'     => 0,
                        'produzido'    => 0,
                        'double_check' => 0,
                        'created_at'   => $now,
                    ], $update);

                    DB::table('checklist_producao')->insert($insert);

                    // se já veio 'separado=1' na criação, consome agora
                    if (array_key_exists('separado', $item) && (int)$item['separado'] === 1) {
                        $deveConsumirAgora = true;
                    }
                } elseif ($fieldsChanged) {
                    DB::table('checklist_producao')
                        ->where('id_pedido', $pedidoId)
                        ->where('terminal_id', $terminalId)
                        ->where('id_produto',  $produtoId)
                        ->update($update);
                }

                if ($deveConsumirAgora) {
                    $consumirReservas($terminalId, $produtoId);
                }
            }

            // 2) Pente-fino: QUALQUER linha do checklist com separado=1 e reserva em aberto ainda deve consumir
            //    (cobre o caso de não ter vindo no payload, mas já estar 1 no banco)
            $combosPendentes = DB::table('checklist_producao as chk')
                ->join('reservas_estoque as r', function ($j) {
                    $j->on('r.id_pedido',  '=', 'chk.id_pedido')
                        ->on('r.terminal_id', '=', 'chk.terminal_id')
                        ->on('r.id_produto', '=', 'chk.id_produto');
                })
                ->where('chk.id_pedido', $pedidoId)
                ->where('chk.separado', 1)
                ->where('r.status', 'reservado')
                ->distinct()
                ->lockForUpdate()
                ->get(['chk.terminal_id', 'chk.id_produto']);

            foreach ($combosPendentes as $c) {
                $consumirReservas((int)$c->terminal_id, (int)$c->id_produto);
            }

            // 3) (Opcional) Atualize status do pedido
            $total = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->count();
            if ($total > 0) {
                $separados = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->where('separado', 1)->count();
                if ($separados === $total) {
                    DB::table('pedido_saida')->where('id', $pedidoId)->update(['status' => 3, 'updated_at' => $now]);
                }

                $produzidos = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->where('produzido', 1)->count();
                if ($produzidos === $total) {
                    DB::table('pedido_saida')->where('id', $pedidoId)->update(['status' => 4, 'updated_at' => $now]);
                }

                $dbl = DB::table('checklist_producao')->where('id_pedido', $pedidoId)->where('double_check', 1)->count();
                if ($dbl === $total) {
                    DB::table('pedido_saida')->where('id', $pedidoId)->update(['status' => 5, 'updated_at' => $now]);
                }
            }
        });

        return response()->json(['status' => 'ok']);
    }



    public function Ordempedidosaida($id)
    {

        // dd($id);

        $pdv = DB::table('pedido_saida')
            ->join('dados_cadastrais_pdv', 'dados_cadastrais_pdv.id', '=', 'pedido_saida.id_pdv')
            ->join('endereco_pdv', 'endereco_pdv.id', '=', 'dados_cadastrais_pdv.endereco_id')
            ->leftJoin('contato_pdv', 'contato_pdv.id', '=', 'dados_cadastrais_pdv.contato_id')
            ->leftJoin('gestao_pdv', 'gestao_pdv.id', '=', 'dados_cadastrais_pdv.gestao_id')
            ->leftJoin('comissao_pdv', 'comissao_pdv.id', '=', 'dados_cadastrais_pdv.comissao_id')
            ->join('tipo_estabelecimentos', 'tipo_estabelecimentos.id', '=', 'dados_cadastrais_pdv.tp_estabelecimento')
            ->select(
                'pedido_saida.*',
                'dados_cadastrais_pdv.nome',
                'dados_cadastrais_pdv.cnpj',
                'dados_cadastrais_pdv.business',
                'dados_cadastrais_pdv.tipo_pdv',
                'endereco_pdv.cep',
                'endereco_pdv.logradouro',
                'endereco_pdv.bairro',
                'endereco_pdv.cidade',
                'endereco_pdv.uf',
                'endereco_pdv.numero',
                'endereco_pdv.numero',
                'endereco_pdv.referencia',
                'tipo_estabelecimentos.nome_estabelecimento'
            )
            ->where('pedido_saida.id', $id) // substitua $idPedido conforme necessário
            ->first();

        $pedido = DB::table('pedido_detalhe_saida')
            ->join('pedido_saida', 'pedido_saida.id', '=', 'pedido_detalhe_saida.det_id_pedido')
            ->join('terminals as t', 't.sku', '=', 'pedido_detalhe_saida.det_id_produtos')
            //->join('terminal_component as tc', 'tc.terminal_id', '=', 't.id') // descomentável se necessário
            //->join('components as c', 'c.id', '=', 'tc.component_id') // descomentável se necessário
            ->join('produtos as prod', 'prod.sku', '=', 't.sku')
            ->join('fornecedor', 'fornecedor.id', '=', 'pedido_saida.id_fornecedor')
            ->leftJoin('centro_custo', 'centro_custo.id', '=', 'pedido_saida.id_centro_custo')
            ->join('depositos', 'depositos.id', '=', 'pedido_saida.id_deposito')
            ->select([
                'pedido_detalhe_saida.det_id_pedido as pedido_detalhe_saida_id',
                'pedido_detalhe_saida.det_id_produtos as pedido_detalhe_saida_produtos',
                'pedido_detalhe_saida.det_vlr_uni as valor_unidade',
                'pedido_detalhe_saida.det_quantidade as quantidade_do_pedido',
                'pedido_detalhe_saida.det_valor_tot_prod as valor_total_produtos',
                'pedido_detalhe_saida.det_valor_tot_tributos as total_tributos',
                'prod.ncm as ncm',
                'prod.sku',
                'pedido_saida.valor_total_pedido as total_pedido',
                'pedido_saida.status as ped_status',
                'pedido_saida.id as ped_id_saida',
                'pedido_saida.id_centro_custo',
                't.nome as terminal_nome',
                't.sku as terminal_sku',
                //'c.nome as componentes_nome',
                //'c.sku as componentes_sku',
                'fornecedor.id as forn_id',
                'fornecedor.nome as forn_nome',
                'depositos.id as dep_id',
                'depositos.nome as dep_nome',
                'pedido_saida.id_deposito'
                //'produtos.id as produtos_id'
            ])
            ->where('pedido_saida.id', $id) // substitua $idPedido conforme necessário
            ->get();



        return view('supplychain.movimentacao.pedido_saida.ordem_pedidoSaida',  compact('pdv', 'pedido'));
    }


    public function aprovarLogistica($id)
    {
        $pedido = DB::table('pedido_saida')->where('id', $id)->first();

        if (!$pedido) {
            return response()->json(['erro' => 'Pedido não encontrado.'], 404);
        }

        DB::table('pedido_saida')
            ->where('id', $id)
            ->update(['status' => 6]); // 6 = Logística

        return response()->json(['mensagem' => 'Pedido aprovado para logística com sucesso.']);
    }

    public function indexpainelprod()
    {

        // dd('teste');
        return view('supplychain.dashboards.painelProd');
    }


    public function lancamentosPorProduto(Request $req)
    {
        $data = $req->validate([
            'deposito_id' => ['required', 'integer'],
            'produto_id'  => ['required', 'integer'],
        ]);

        $depositoId = (int)$data['deposito_id'];
        $produtoId  = (int)$data['produto_id'];

        // Lançamentos desse produto no depósito (mostre os que fizer sentido editar; normalmente 'entrada')
        $lanc = DB::table('lancamento_estoque_novo as l')
            ->leftJoin('deposito_enderecos as de', 'de.id', '=', 'l.endereco_id')
            ->where('l.id_deposito', $depositoId)
            ->where('l.id_produto', $produtoId)
            // ->where('l.tipo_movimento','entrada') // descomente se quiser editar só entradas
            ->select(
                'l.id as lancamento_id',
                'l.tipo_movimento',
                'l.quantidade',
                'l.id_deposito',
                'l.endereco_id',
                DB::raw('COALESCE(de.galpao,"DEFAULT") as galpao'),
                DB::raw('COALESCE(de.rua,"DEFAULT")    as rua'),
                DB::raw('COALESCE(de.local,"DEFAULT")  as local')
            )
            ->orderBy('l.id', 'desc')
            ->get();

        // Opções de galpão existentes nesse depósito
        $galpoes = DB::table('deposito_enderecos')
            ->where('deposito_id', $depositoId)
            ->whereNotNull('galpao')
            ->distinct()
            ->orderBy('galpao')
            ->pluck('galpao')
            ->values();

        return response()->json([
            'lancamentos' => $lanc,
            'galpoes'     => $galpoes,
        ]);
    }

    public function atualizarEnderecoLancamento(Request $req, $lancamentoId)
    {
        $v = $req->validate([
            'galpao' => ['required', 'string', 'max:100'],
            'rua'    => ['required', 'string', 'max:100'],
            'local'  => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($lancamentoId, $v) {
            // pega lançamento + depósito
            $lan = DB::table('lancamento_estoque_novo')
                ->where('id', $lancamentoId)
                ->lockForUpdate()
                ->first();

            if (!$lan) abort(404, 'Lançamento não encontrado.');

            // encontra ou cria endereço alvo dentro do mesmo depósito
            $end = DB::table('deposito_enderecos')
                ->where('deposito_id', $lan->id_deposito)
                ->where('galpao', $v['galpao'])
                ->where('rua',    $v['rua'])
                ->where('local',  $v['local'])
                ->first();

            $enderecoId = $end?->id ?? DB::table('deposito_enderecos')->insertGetId([
                'deposito_id' => $lan->id_deposito,
                'galpao'      => $v['galpao'],
                'rua'         => $v['rua'],
                'local'       => $v['local'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // atualiza SOMENTE este lançamento
            DB::table('lancamento_estoque_novo')
                ->where('id', $lancamentoId)
                ->update([
                    'endereco_id' => $enderecoId,
                    'updated_at'  => now(),
                ]);
        });

        return response()->json(['ok' => true]);
    }

    public function atualizarEnderecoPorProduto(Request $req)
    {
        $v = $req->validate([
            'deposito_id'     => ['required', 'integer'],
            'produto_id'      => ['required', 'integer'],
            'galpao'          => ['required', 'string', 'max:100'], // apenas galpão
            'apenas_entradas' => ['nullable', 'boolean'],          // default: true
        ]);

        $depositoId     = (int) $v['deposito_id'];
        $produtoId      = (int) $v['produto_id'];
        $galpao         = $v['galpao'];
        $apenasEntradas = array_key_exists('apenas_entradas', $v) ? (bool) $v['apenas_entradas'] : true;

        $now = now();
        $updated = 0;

        DB::transaction(function () use ($depositoId, $produtoId, $galpao, $apenasEntradas, $now, &$updated) {

            // 1) Busca o endereço ÚNICO do galpão no depósito
            //    (garanta UNIQUE(deposito_id, galpao) na tabela deposito_enderecos)
            $endereco = DB::table('deposito_enderecos')
                ->where('deposito_id', $depositoId)
                ->where('galpao', $galpao)
                ->first();

            if (!$endereco) {
                abort(422, "Galpão '{$galpao}' não cadastrado para este depósito.");
            }

            // 2) Aplica em massa nos lançamentos do produto (por padrão, apenas ENTRADAS)
            $q = DB::table('lancamento_estoque_novo')
                ->where('id_deposito', $depositoId)
                ->where('id_produto',  $produtoId);

            if ($apenasEntradas) {
                $q->where('tipo_movimento', 'entrada');
            }

            $updated = $q->update([
                'endereco_id' => $endereco->id,
                'updated_at'  => $now,
            ]);
        });

        return response()->json([
            'ok'          => true,
            'atualizados' => $updated,
            'message'     => $updated > 0
                ? "Endereço do galpão '{$galpao}' aplicado a {$updated} lançamento(s) do produto."
                : 'Nenhum lançamento atualizado (verifique filtros).'
        ]);
    }
}
