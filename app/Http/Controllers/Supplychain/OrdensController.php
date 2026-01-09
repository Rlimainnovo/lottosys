<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class OrdensController extends Controller
{
    public function index()
    {
        $ordens = DB::table('vw_manutencao_ordens_list')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        // KPIs iguais
        $raw = DB::table('vw_manutencao_ordens_list')
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $kpis = [
            'pendentes'  => (int)($raw['pendente'] ?? 0),
            'execucao'   => (int)($raw['em_execucao'] ?? 0),
            'qa'         => (int)($raw['qa'] ?? 0),
            'concluidas' => (int)($raw['concluida'] ?? 0),
            'canceladas' => (int)($raw['cancelada'] ?? 0),
            'total'      => (int) array_sum($raw->all() ?? []),
        ];

        // ids de operadores que apareceram
        $idsOperadores = $ordens->pluck('operador_id')->filter()->unique()->values();

        $mapOperadores = [];
        if ($idsOperadores->isNotEmpty()) {
            try {
                $base = 'https://www.geckobrasil.com/api/lottosys';
                $resp = Http::timeout(8)->get("$base/api_dados_operadores.php");
                $lista = collect($resp->json()['operadores'] ?? []);
                $mapOperadores = $lista->mapWithKeys(fn($o) => [
                    (string)$o['id'] => $o['nome'] ?? ''
                ])->all();
            } catch (\Throwable $e) {
                $mapOperadores = [];
            }
        }

        // anota nome do operador
        $ordens->transform(function ($o) use ($mapOperadores) {
            $o->operador_nome_api = $mapOperadores[(string)$o->operador_id] ?? null;
            return $o;
        });

        return view('supplychain.manutencao.os.index', compact('ordens', 'kpis'));
    }

    public function definirExecutorNome(int $id, Request $r)
    {
        $data = $r->validate([
            'executor_nome' => ['required', 'string', 'max:120'],
        ]);

        DB::table('manutencao_ordens')->where('id', $id)->update([
            'executor_nome' => $data['executor_nome'],
            'executor_id'   => null,
            'updated_at'    => now(),
        ]);

        return back()->with('ok', 'Executor definido.');
    }

    public function show(int $id)
    {
        $os = DB::table('manutencao_ordens as o')
            ->leftJoin('manutencao_chamados as c', 'c.id', '=', 'o.chamado_id')
            ->leftJoin('users as u', 'u.id', '=', 'o.executor_id')
            ->leftJoin('depositos as d', 'd.id', '=', 'o.deposito_id')
            ->leftJoin('galpoes as g', 'g.id', '=', 'o.galpao_id')
            ->leftJoin('locais as l', 'l.id', '=', 'o.local_id')
            ->where('o.id', $id)
            ->selectRaw("
            o.*,
            c.numero_chamado,
            c.operador_id,
            c.operador_local_id,
            c.data_exec_prevista as data_prevista_execucao,  -- << DATA PREVISTA
            c.executor_nome     as chamado_executor_nome,    -- << EXECUTOR do chamado
            c.observacoes,
            o.executor_nome,                                 -- (fica como fallback)
            d.nome  as deposito_nome,
            g.nome  as galpao_nome,
            l.local as local_nome
        ")
            ->first();

        abort_if(!$os, 404);

        // Preferir o executor do chamado
        $os->executor_nome = $os->executor_nome ?: ($os->chamado_executor_nome ?? null);

        $base = 'https://www.geckobrasil.com/api/lottosys';

        // ---------- Operador (API) ----------
        $os->operador_api_nome  = null;
        $os->operador_api_email = null;
        if (!empty($os->operador_id)) {
            try {
                $r = Http::timeout(8)->get("$base/api_dados_operadores.php");
                $lista = collect($r->json()['operadores'] ?? []);
                $op = $lista->first(fn($x) => (string)($x['id'] ?? '') === (string)$os->operador_id);
                if ($op) {
                    $os->operador_api_nome  = $op['nome']  ?? null;
                    $os->operador_api_email = $op['email'] ?? null;
                }
            } catch (\Throwable $e) {
            }
        }

        // ---------- PDV (API) ----------
        $os->pdv = null;
        if (!empty($os->operador_id) && !empty($os->operador_local_id)) {
            try {
                $resp = Http::timeout(8)->asJson()
                    ->post("$base/api_locais_operador.php", ['id_operador' => (int)$os->operador_id]);

                $locais = collect($resp->json()['locais'] ?? $resp->json() ?? []);
                $match = $locais->first(function ($l) use ($os) {
                    $id = $l['id_local'] ?? $l['id'] ?? null;
                    return (string)$id === (string)$os->operador_local_id;
                });

                if ($match) {
                    $nome   = $match['nome'] ?? ($match['descricao'] ?? ($match['local'] ?? null));
                    $tipo   = trim((string)($match['tipo_end'] ?? ''));
                    $logr   = trim((string)($match['endereco'] ?? ''));
                    $num    = trim((string)($match['numero'] ?? ''));
                    $compl  = trim((string)($match['complemento'] ?? ''));
                    $bairro = trim((string)($match['bairro'] ?? ''));
                    $cep    = trim((string)($match['cep'] ?? ''));

                    $partes = [];
                    if ($tipo || $logr) $partes[] = trim($tipo . ' ' . $logr);
                    if ($num)           $partes[] = 'Nº ' . $num;
                    if ($compl)         $partes[] = $compl;
                    if ($bairro)        $partes[] = 'Bairro ' . $bairro;
                    if ($cep)           $partes[] = 'CEP ' . $cep;

                    $os->pdv = (object)[
                        'nome'            => $nome,
                        'estabelecimento' => $match['estabelecimento'] ?? null,
                        'responsavel'     => $match['responsavel'] ?? ($match['responsavel_pdv'] ?? null),
                        'contato'         => $match['contato_pdv'] ?? ($match['contato'] ?? null),
                        'endereco'        => implode(' — ', array_filter($partes)),
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        // ---------- Equipamentos (lista) ----------
        // Busca os números na tabela pivot do chamado e resolve o nome via API.
        // Ajuste o nome da coluna se for diferente de 'numero'.
        $equipNumeros = DB::table('manutencao_chamado_equipamentos')
            ->where('chamado_id', $os->chamado_id)
            ->pluck('equipamento_id') // ajuste aqui se a coluna tiver outro nome
            ->filter()
            ->map(fn($n) => preg_replace('/\D+/', '', (string)$n)) // normaliza 3.315 -> 3315
            ->unique()
            ->values();

        $equip_list = [];
        foreach ($equipNumeros as $num) {
            $nome = $this->resolverNomeEquipamento($num, $os->local_id ?? null, $os->operador_local_id ?? null)
                ?? ('Máquina #' . (string)$num);
            $equip_list[] = $nome;
        }

        // (mantém compatibilidade com uma OS antiga que tenha `equipamento_id` único)
        if (!empty($os->equipamento_id) && $equipNumeros->doesntContain($os->equipamento_id)) {
            $extra = $this->resolverNomeEquipamento($os->equipamento_id, $os->local_id ?? null, $os->operador_local_id ?? null)
                ?? ('Máquina #' . (string)$os->equipamento_id);
            $equip_list[] = $extra;
        }

        // ---------- Itens ----------
        $itens = DB::table('manutencao_itens as it')
            ->leftJoin('produtos   as p', 'p.id', '=', 'it.produto_id')
            ->leftJoin('depositos  as d', 'd.id', '=', 'it.origem_deposito_id')
            ->leftJoin('galpoes    as g', 'g.id', '=', 'it.origem_galpao_id')
            ->leftJoin('locais     as l', 'l.id', '=', 'it.origem_local_id')
            ->where('it.ordem_id', $id)
            ->selectRaw("
            it.*,
            COALESCE(it.sku_cache,  p.sku)            as sku,
            COALESCE(it.desc_cache, p.nome_descricao) as produto,
            d.nome  as origem_deposito_nome,
            g.nome  as origem_galpao_nome,
            l.local as origem_local_nome
        ")
            ->orderBy('produto')
            ->get();

        $retornos = DB::table('manutencao_retorno')->where('ordem_id', $id)->get();
        $anexos   = DB::table('manutencao_anexos')->where('ordem_id', $id)->get();

        $itens_json = $itens->map(fn($i) => [
            'id' => $i->id,
            'sku' => $i->sku,
            'produto' => $i->produto,
            'qtd_prevista' => (float)($i->qtd_prevista ?? 0),
        ])->values();

        return view('supplychain.manutencao.os.show', compact('os', 'itens', 'retornos', 'anexos', 'itens_json'))
            ->with('equip_list', $equip_list);
    }



    public function store(Request $r)
    {
        $data = $r->validate([
            'chamado_id'   => ['required', 'integer'],
            'executor_id'  => ['nullable', 'integer'],
            'data_execucao' => ['nullable', 'date'],
            'deposito_id'  => ['nullable', 'integer'],
            'galpao_id'    => ['nullable', 'integer'],
            'local_id'     => ['nullable', 'integer'],
            'itens'        => ['array'],
        ]);

        $osId = DB::table('manutencao_ordens')->insertGetId([
            'chamado_id'    => $data['chamado_id'],
            'executor_id'   => $data['executor_id'] ?? null,
            'data_execucao' => $data['data_execucao'] ?? null,
            'deposito_id'   => $data['deposito_id'] ?? null,
            'galpao_id'     => $data['galpao_id'] ?? null,
            'local_id'      => $data['local_id'] ?? null,
            'status'        => 'pendente',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        foreach (($data['itens'] ?? []) as $i) {
            DB::table('manutencao_itens')->insert([
                'ordem_id'           => $osId,
                'produto_id'         => $i['produto_id'],
                'unidade'            => $i['unidade'] ?? null,
                'sku_cache'          => $i['sku_cache'] ?? null,
                'desc_cache'         => $i['desc_cache'] ?? null,
                'qtd_prevista'       => $i['qtd_prevista'] ?? 0,
                'origem_deposito_id' => $i['origem_deposito_id'] ?? null,
                'origem_galpao_id'   => $i['origem_galpao_id'] ?? null,
                'origem_local_id'    => $i['origem_local_id'] ?? null,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        }

        return redirect()->route('sc.manut.os.show', $osId)->with('ok', 'OS criada.');
    }

    public function confirmar(int $id)
    {
        DB::table('manutencao_ordens')->where('id', $id)->update([
            'status' => 'em_execucao',
            'updated_at' => now()
        ]);
        return back()->with('ok', 'OS confirmada e em execução.');
    }

    /**
     * INICIAR: saída (S) dos itens previstos
     */
    public function iniciar(int $id, Request $r = null)
    {
        DB::transaction(function () use ($id) {
            DB::table('manutencao_ordens')
                ->where('id', $id)
                ->update([
                    'status'        => 'em_execucao',
                    'data_execucao' => DB::raw("COALESCE(data_execucao, NOW())"),
                    'updated_at'    => now()
                ]);

            $this->salvarLancamentosEstoque($id, 'S'); // autoriza padrão = 1
        });

        if (($r ?? request())->ajax()) {
            return response()->json([
                'ok'        => true,
                'print_url' => route('sc.manut.os.imprimir', $id),
            ]);
        }

        return back()->with('ok', 'Execução iniciada.');
    }

    public function qa(int $id)
    {
        DB::table('manutencao_ordens')->where('id', $id)->update([
            'status' => 'em_execucao',
            'updated_at' => now()
        ]);
        return back()->with('ok', 'QA marcado.');
    }

    public function devolvidosPendentes(int $id, Request $r)
    {
        $numeroOS = DB::table('manutencao_ordens')
            ->where('id', $id)
            ->value('numero_os') ?: ('OS-' . $id);

        $rows = DB::table('lancamento_estoque_nv as l')
            // NÃO precisamos mais join com manutencao_itens
            ->leftJoin('produtos as p', 'p.id', '=', 'l.produto_id')
            ->leftJoin('depositos as d', 'd.id', '=', 'l.deposito_id')
            ->leftJoin('galpoes as g', 'g.id', '=', 'l.galpao_id')
            ->leftJoin('locais  as o', 'o.id', '=', 'l.local_id')
            ->where('l.ordem_id', $id)     // <= chave da OS
            ->where('l.tipo', 'E')         // entradas (devoluções)
            ->where('l.autoriza', 0)       // pendentes
            ->selectRaw("
            l.id                        as lanc_id,
            l.produto_id,
            COALESCE(p.sku, '-')        as sku,
            COALESCE(p.nome_descricao, '-') as produto,
            l.qtd,
            COALESCE(d.nome,'-')        as deposito,
            COALESCE(g.nome,'-')        as galpao,
            COALESCE(o.local,'-')       as local,
            l.obc_lanc
        ")
            ->orderBy('l.id')
            ->get();

        return response()->json([
            'ok'    => true,
            'itens' => $rows,
            'os'    => $numeroOS,
        ]);
    }



    /**
     * FINALIZAR: apenas autoriza as Entradas (E) pendentes desta OS e conclui
     */
    public function finalizar(int $id)
    {
        DB::transaction(function () use ($id) {

            DB::table('lancamento_estoque_nv')
                ->where('ordem_id', $id)  // <= chave da OS
                ->where('tipo', 'E')
                ->where('autoriza', 0)
                ->update([
                    'autoriza'     => 1,
                    'autoriza_por' => Auth::id() ?? 0,
                    'autoriza_em'  => now(),
                    'updated_at'   => now(),
                ]);

            DB::table('manutencao_ordens')->where('id', $id)->update([
                'status'     => 'concluida',
                'updated_at' => now()
            ]);
        });

        return redirect()->route('sc.manut.os.show', $id)->with('ok', 'OS finalizada.');
    }

    // ====== Select2 ======
    public function select2Equipamentos(Request $r)
    {
        $q = trim($r->get('q', ''));
        $rows = DB::table('equipamentos')
            ->when($q, fn($w) => $w->where(function ($k) use ($q) {
                $k->where('tag', 'like', "%$q%")
                    ->orWhere('descricao', 'like', "%$q%");
            }))
            ->select('id', 'tag', 'descricao')
            ->limit(30)
            ->get();

        return ['items' => $rows->map(fn($x) => [
            'id' => $x->id,
            'text' => "{$x->tag} — {$x->descricao}"
        ])];
    }

    public function select2Produtos(Request $r)
    {
        $q = trim($r->get('q', ''));
        $rows = DB::table('produtos')
            ->when($q, fn($w) => $w->where(function ($k) use ($q) {
                $k->where('sku', 'like', "%$q%")
                    ->orWhere('nome_descricao', 'like', "%$q%");
            }))
            ->select('id', 'sku', 'nome_descricao')
            ->limit(30)
            ->get();

        return ['items' => $rows->map(fn($x) => [
            'id' => $x->id,
            'text' => "{$x->sku} — {$x->nome_descricao}"
        ])];
    }

    public function imprimir(int $id)
    {
        $os = DB::table('manutencao_ordens as o')
            ->leftJoin('manutencao_chamados as c', 'c.id', '=', 'o.chamado_id')
            ->leftJoin('users as u', 'u.id', '=', 'o.executor_id')
            ->leftJoin('depositos as d', 'd.id', '=', 'o.deposito_id')
            ->leftJoin('galpoes as g', 'g.id', '=', 'o.galpao_id')
            ->leftJoin('locais as l', 'l.id', '=', 'o.local_id')
            ->where('o.id', $id)
            ->selectRaw("
            o.*,
            c.numero_chamado, c.operador_id, c.operador_local_id, c.operador_local_nome,
            c.data_exec_prevista, c.observacoes,
            o.executor_nome,
            d.nome  as deposito_nome,
            g.nome  as galpao_nome,
            l.local as local_nome
        ")
            ->first();

        abort_if(!$os, 404);

        $base = 'https://www.geckobrasil.com/api/lottosys';

        // Operador (nome/email via API)
        $os->operador_api_nome  = null;
        $os->operador_api_email = null;
        if (!empty($os->operador_id)) {
            try {
                $r = Http::timeout(8)->get("$base/api_dados_operadores.php");
                $lista = collect($r->json()['operadores'] ?? []);
                $op = $lista->first(fn($x) => (string)($x['id'] ?? '') === (string)$os->operador_id);
                if ($op) {
                    $os->operador_api_nome  = $op['nome']  ?? null;
                    $os->operador_api_email = $op['email'] ?? null;
                }
            } catch (\Throwable $e) {
            }
        }

        // ===== Equipamentos (LISTA) =====
        // Busca números na pivot do CHAMADO; normaliza (ex.: "3.315" -> "3315") e resolve via API.
        $equipNumeros = DB::table('manutencao_chamado_equipamentos')
            ->where('chamado_id', $os->chamado_id)
            ->pluck('equipamento_id')                       // ajuste se sua coluna for 'numero'
            ->filter()
            ->map(fn($n) => preg_replace('/\D+/', '', (string)$n))
            ->unique()
            ->values();

        $equip_list = [];
        foreach ($equipNumeros as $num) {
            $equip_list[] = $this->resolverNomeEquipamento(
                $num,
                $os->local_id ?? null,
                $os->operador_local_id ?? null
            ) ?? ('Máquina #' . (string)$num);
        }

        // Compatibilidade: se existir um único equipamento_id na OS antiga, inclui também
        if (!empty($os->equipamento_id) && !$equipNumeros->contains($os->equipamento_id)) {
            $equip_list[] = $this->resolverNomeEquipamento(
                $os->equipamento_id,
                $os->local_id ?? null,
                $os->operador_local_id ?? null
            ) ?? ('Máquina #' . (string)$os->equipamento_id);
        }

        // Itens para impressão
        $itens = DB::table('vw_manutencao_itens_detalhe as v')
            ->leftJoin('depositos as d', 'd.id', '=', 'v.origem_deposito_id')
            ->leftJoin('galpoes as g',   'g.id', '=', 'v.origem_galpao_id')
            ->leftJoin('locais as l',    'l.id', '=', 'v.origem_local_id')
            ->where('v.ordem_id', $id)
            ->selectRaw("
            v.*,
            COALESCE(d.nome,  '-')  as origem_deposito_nome,
            COALESCE(g.nome,  '-')  as origem_galpao_nome,
            COALESCE(l.local, '-')  as origem_local_nome
        ")
            ->orderBy('v.id')
            ->get();

        // PDV (igual ao show)
        $os->pdv = null;
        if (!empty($os->operador_id) && !empty($os->operador_local_id)) {
            try {
                $resp = Http::timeout(8)->asJson()
                    ->post("$base/api_locais_operador.php", ['id_operador' => (int)$os->operador_id]);

                $locais = collect($resp->json()['locais'] ?? $resp->json() ?? []);
                $match = $locais->first(function ($l) use ($os) {
                    $id = $l['id_local'] ?? $l['id'] ?? null;
                    return (string)$id === (string)$os->operador_local_id;
                });

                if ($match) {
                    $nome   = $match['nome'] ?? ($match['descricao'] ?? ($match['local'] ?? null));
                    $tipo   = trim((string)($match['tipo_end'] ?? ''));
                    $logr   = trim((string)($match['endereco'] ?? ''));
                    $num    = trim((string)($match['numero'] ?? ''));
                    $compl  = trim((string)($match['complemento'] ?? ''));
                    $bairro = trim((string)($match['bairro'] ?? ''));
                    $cep    = trim((string)($match['cep'] ?? ''));

                    $partes = [];
                    if ($tipo || $logr) $partes[] = trim($tipo . ' ' . $logr);
                    if ($num)           $partes[] = 'Nº ' . $num;
                    if ($compl)         $partes[] = $compl;
                    if ($bairro)        $partes[] = 'Bairro ' . $bairro;
                    if ($cep)           $partes[] = 'CEP ' . $cep;

                    $os->pdv = (object)[
                        'nome'            => $nome,
                        'estabelecimento' => $match['estabelecimento'] ?? null,
                        'responsavel'     => $match['responsavel'] ?? ($match['responsavel_pdv'] ?? null),
                        'contato'         => $match['contato_pdv'] ?? ($match['contato'] ?? null),
                        'endereco'        => implode(' — ', array_filter($partes)),
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        $pdv = $os->pdv;

        return view(
            'supplychain.manutencao.os.print',
            compact('os', 'itens', 'pdv')
        )->with('equip_list', $equip_list);
    }


    /**
     * Store Retorno — grava devolvidos (E pendente) e extras (S autorizada), anexa e marca QA.
     */
    public function storeRetorno(int $id, Request $r)
    {
        $enums = 'ajuste,substituicao,limpeza,calibracao,visita,diagnostico,outros';

        $data = $r->validate([
            'item_id'             => ['nullable', 'integer'],
            'classificacao'       => ['required', "in:$enums"],
            'descricao'           => ['required', 'string', 'max:2000'],
            'devolucao_texto'     => ['nullable', 'string', 'max:2000'],
            'gerar_cobranca'      => ['nullable', 'boolean'],
            'valor_cobranca'      => ['nullable'],
            'retorno_itens_json'  => ['nullable', 'string'],
            'outros_itens_json'   => ['nullable', 'string'],
            'anexos.*'            => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        try {
            $result = DB::transaction(function () use ($id, $r, $data) {

                // Nº da OS para obc_lanc
                $numeroOS = DB::table('manutencao_ordens')
                    ->where('id', $id)
                    ->value('numero_os') ?: ('OS-' . $id);

                // 1) Retorno
                DB::table('manutencao_retorno')->insert([
                    'ordem_id'        => $id,
                    'item_id'         => $data['item_id'] ?? null,
                    'classificacao'   => $data['classificacao'],
                    'descricao'       => (string)$data['descricao'],
                    'devolucao_texto' => $data['devolucao_texto'] ?? null,
                    'gerar_cobranca'  => $r->boolean('gerar_cobranca'),
                    'valor_cobranca'  => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                // 2) Devolvidos -> atualiza e lança ENTRADA (E) pendente com obc "Devolvido — OS ..."
                $devCount = 0;
                if ($r->filled('retorno_itens_json')) {
                    $map = json_decode((string)$r->string('retorno_itens_json'), true);
                    if (is_array($map)) {
                        foreach ($map as $itemId => $qtd) {
                            $q = max(0, (float)$qtd);
                            if ($q <= 0) continue;

                            DB::table('manutencao_itens')
                                ->where('ordem_id', $id)
                                ->where('id', $itemId)
                                ->update([
                                    'qtd_devolvida' => $q,
                                    'updated_at'    => now(),
                                ]);

                            $it = DB::table('manutencao_itens')
                                ->where('ordem_id', $id)
                                ->where('id', $itemId)
                                ->select('produto_id', 'origem_deposito_id', 'origem_galpao_id', 'origem_local_id')
                                ->first();
                            if (!$it || !$it->produto_id) continue;

                            $obc = "Devolvido — OS {$numeroOS} — item #{$itemId}";

                            $jaE = DB::table('lancamento_estoque_nv')
                                ->where('ordem_id', $id)   // <= novo filtro
                                ->where('tipo', 'E')
                                ->where('obc_lanc', $obc)
                                ->exists();

                            if (!$jaE) {
                                $this->criarLancamento(
                                    'E',
                                    $id,
                                    (int)$itemId,
                                    (int)$it->produto_id,
                                    (float)$q,
                                    (int)($it->origem_deposito_id ?? 0),
                                    (int)($it->origem_galpao_id   ?? 0),
                                    (int)($it->origem_local_id    ?? 0),
                                    $obc,
                                    0 // pendente
                                );
                            }

                            $devCount++;
                        }
                    }
                }

                // 3) Outros itens -> registra e lança SAÍDA (S) autorizada com obc "Saída extra — OS ..."
                $extraCount = 0;
                if ($r->filled('outros_itens_json')) {
                    $extras = json_decode((string)$r->string('outros_itens_json'), true);
                    if (is_array($extras)) {
                        foreach ($extras as $ex) {
                            $produtoId = (int)($ex['produto_id'] ?? 0);
                            $un        = trim((string)($ex['unidade'] ?? 'UN')) ?: 'UN';
                            $qtd       = max(0, (float)($ex['qtd'] ?? 0));

                            $depId = (int)($ex['origem_deposito_id'] ?? 4);
                            $galId = (int)($ex['origem_galpao_id']   ?? 14);
                            $locId = (int)($ex['origem_local_id']    ?? 46);

                            if ($produtoId <= 0 || $qtd <= 0) continue;

                            $itemId = DB::table('manutencao_itens')->insertGetId([
                                'ordem_id'           => $id,
                                'produto_id'         => $produtoId,
                                'unidade'            => $un,
                                'qtd_prevista'       => $qtd,
                                'qtd_devolvida'      => 0,
                                'origem_deposito_id' => $depId,
                                'origem_galpao_id'   => $galId,
                                'origem_local_id'    => $locId,
                                'created_at'         => now(),
                                'updated_at'         => now(),
                            ]);

                            $obcExtra = "Saída extra — OS {$numeroOS} — item extra #{$itemId}";

                            $jaS = DB::table('lancamento_estoque_nv')
                                ->where('ordem_id', $id)   // <= novo filtro
                                ->where('tipo', 'S')
                                ->where('obc_lanc', $obcExtra)
                                ->exists();

                            if (!$jaS) {
                                $this->criarLancamento(
                                    'S',
                                    $id,
                                    $itemId,
                                    $produtoId,
                                    $qtd,
                                    $depId,
                                    $galId,
                                    $locId,
                                    $obcExtra,
                                    1 // autorizado
                                );
                            }

                            $extraCount++;
                        }
                    }
                }

                // 4) Anexos (opcional)
                $anexosCount = 0;
                if ($r->hasFile('anexos')) {
                    foreach ((array)$r->file('anexos') as $file) {
                        if (!$file || !$file->isValid()) continue;

                        $path = $file->store('manut/retornos', ['disk' => 'public']);

                        DB::table('manutencao_anexos')->insert([
                            'ordem_id'      => $id,
                            'tipo'          => 'foto',
                            'arquivo_path'  => $path,
                            'observacoes'   => $file->getClientOriginalName(),
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                        $anexosCount++;
                    }
                }

                // 5) status QA + cobrança
                DB::table('manutencao_ordens')
                    ->where('id', $id)
                    ->update([
                        'status'            => 'qa',
                        'cobranca_prevista' => $r->boolean('gerar_cobranca') ? 1 : 0,
                        'updated_at'        => now(),
                    ]);

                return compact('devCount', 'extraCount', 'anexosCount');
            });

            if ($r->ajax() || $r->wantsJson()) {
                return response()->json([
                    'ok'          => true,
                    'message'     => 'Retorno salvo.',
                    'devolvidos'  => $result['devCount']   ?? 0,
                    'extras'      => $result['extraCount'] ?? 0,
                    'anexos'      => $result['anexosCount'] ?? 0,
                    'status'      => 'qa',
                ]);
            }

            return redirect()
                ->route('sc.manut.os.show', $id)
                ->with('ok', 'Retorno salvo.');
        } catch (\Throwable $e) {
            report($e);
            if ($r->ajax() || $r->wantsJson()) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Falha ao salvar o retorno.',
                ], 500);
            }
            return back()->withErrors('Falha ao salvar o retorno.');
        }
    }

    /** === Helpers privados ================================================= */

    private function resolverNomeEquipamento($equipamentoId, $localId = null, $operadorLocalId = null)
    {
        // 1) Normaliza o "número" (remove tudo que não for dígito).
        //    Ex.: "3.315" => "3315"
        $numeroRaw = (string) $equipamentoId;
        $numeroBuscado = preg_replace('/\D+/', '', $numeroRaw);
        if ($numeroBuscado === '' || $numeroBuscado === '0') {
            return null;
        }

        $base = 'https://www.geckobrasil.com/api/lottosys';

        // Cache simples por request
        static $CACHE = [
            'by_num'   => [], // ['3315' => ['numero'=>'3315','nome'=>'...']]
            'by_local' => [], // ['5' => [ {...}, {...} ]]
        ];

        // Helper para extrair o nome "bonito"
        $fmtNome = function (array $row) {
            $num  = trim((string)($row['numero'] ?? ''));
            $nome = trim((string)($row['nome'] ?? ($row['descricao'] ?? '')));
            return $nome ? "{$num} — {$nome}" : ($num ? "Máquina #{$num}" : null);
        };

        try {
            // 2) Tenta primeiro pela rota mais barata (por número)
            if (!isset($CACHE['by_num'][$numeroBuscado])) {
                $res = Http::timeout(8)->get("$base/api_vw_maquinas.php", ['numero' => $numeroBuscado]);
                $j   = $res->json();

                // A API às vezes devolve um array com índice 0, às vezes um objeto único
                $row = is_array($j) && isset($j[0]) ? $j[0] : (is_array($j) ? $j : null);

                if (is_array($row) && (string)($row['numero'] ?? '') === $numeroBuscado) {
                    $CACHE['by_num'][$numeroBuscado] = $row;
                } else {
                    $CACHE['by_num'][$numeroBuscado] = null; // marca como não encontrado
                }
            }

            if ($CACHE['by_num'][$numeroBuscado]) {
                $label = $fmtNome($CACHE['by_num'][$numeroBuscado]);
                if ($label) return $label;
            }

            // 3) Fallback: buscar por id_local (se houver) e filtrar pelo número
            $loc = $operadorLocalId ?: $localId;
            if ($loc) {
                if (!isset($CACHE['by_local'][$loc])) {
                    $res = Http::timeout(8)->get("$base/api_vw_maquinas.php", ['id_local' => $loc]);
                    $arr = $res->json() ?: [];
                    // garanta que seja array indexado
                    $CACHE['by_local'][$loc] = is_array($arr) ? array_values($arr) : [];
                }

                if (!empty($CACHE['by_local'][$loc])) {
                    $m = collect($CACHE['by_local'][$loc])
                        ->first(fn($x) => (string)($x['numero'] ?? '') === $numeroBuscado);

                    if (is_array($m)) {
                        $label = $fmtNome($m);
                        if ($label) return $label;
                    }
                }
            }
        } catch (\Throwable $e) {
            // silencioso, segue o fallback abaixo
        }

        // 4) Último recurso: monta um rótulo genérico com o número limpo
        return "Máquina #{$numeroBuscado}";
    }


    /**
     * Lança movimentos na lancamento_estoque_nv para todos os itens da OS:
     *  - 'S' usa qtd_prevista (saída ao iniciar)  [autoriza padrão = 1]
     *  - 'E' usa qtd_devolvida (entrada)          [autoriza conforme $autorizaPadrao; hoje não usamos em finalizar]
     * Evita duplicar por (tipo + obc_lanc).
     */
    private function salvarLancamentosEstoque(int $ordemId, string $tipo, ?int $autorizaPadrao = null): void
    {
        $tipo = strtoupper($tipo) === 'E' ? 'E' : 'S';

        $numeroOS = DB::table('manutencao_ordens')
            ->where('id', $ordemId)
            ->value('numero_os') ?: ('OS-' . $ordemId);

        $itens = DB::table('manutencao_itens')
            ->where('ordem_id', $ordemId)
            ->select([
                'id',
                'produto_id',
                'qtd_prevista',
                'qtd_devolvida',
                'origem_deposito_id',
                'origem_galpao_id',
                'origem_local_id',
            ])->get();

        foreach ($itens as $i) {
            $qtd = $tipo === 'S'
                ? (float)($i->qtd_prevista ?? 0)
                : (float)($i->qtd_devolvida ?? 0);

            if ($qtd <= 0) continue;

            $obc = $tipo === 'E'
                ? "Devolvido — OS {$numeroOS} — item #{$i->id}"
                : "OS #{$ordemId} - item #{$i->id}";

            $jaExiste = DB::table('lancamento_estoque_nv')
                ->where('ordem_id', $ordemId)  // <= novo filtro
                ->where('tipo', $tipo)
                ->where('obc_lanc', $obc)
                ->exists();

            if ($jaExiste) continue;

            $this->criarLancamento(
                $tipo,
                $ordemId,
                (int)$i->id,
                (int)$i->produto_id,
                (float)$qtd,
                (int)($i->origem_deposito_id ?? 0),
                (int)($i->origem_galpao_id   ?? 0),
                (int)($i->origem_local_id    ?? 0),
                $obc,
                $autorizaPadrao
            );
        }
    }


    /**
     * Insere um registro na lancamento_estoque_nv.
     */
    private function criarLancamento(
        string $tipo,
        int $ordemId,
        int $itemId,      // mantido só na assinatura
        int $produtoId,
        float $quantidade,
        ?int $depositoId,
        ?int $galpaoId,
        ?int $localId,
        string $obcLanc,
        ?int $autoriza = null
    ): void {
        $autoriza = $autoriza ?? 1;

        DB::table('lancamento_estoque_nv')->insert([
            'tipo'            => strtoupper($tipo),   // 'E' | 'S' | 'TS' | 'TE'
            'ordem_id'        => $ordemId,            // <= NOVO CAMPO
            'produto_id'      => $produtoId,
            'deposito_id'     => $depositoId,
            'galpao_id'       => $galpaoId,
            'local_id'        => $localId,
            'qtd'             => $quantidade,
            'valor_unit'      => null,
            'valor_total'     => null,
            'data_movimento'  => now()->toDateString(),
            'obc_lanc'        => $obcLanc,
            'autoriza'        => $autoriza,          // 1=liberado, 0=pendente
            'autoriza_por'    => null,
            'autoriza_em'     => null,
            'autoriza_obs'    => null,
            'num_nfe'         => null,
            'id_pedido_saida' => null,
            'id_pedido'       => null,
            'terminal_id'     => null,
            'anexo_xml_nfe'   => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }
}
