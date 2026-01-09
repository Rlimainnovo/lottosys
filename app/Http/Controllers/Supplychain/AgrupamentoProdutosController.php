<?php

namespace App\Http\Controllers\SupplyChain;

use Log;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class AgrupamentoProdutosController extends Controller
{
    public function index(Request $request)
    {
        // Pode carregar combos iniciais aqui, se quiser.
        return view('supplychain.movimentacao.ag_produtos.index');
    }

    /**
     * Cria/atualiza o CABEÇALHO de agrupamento.
     * Se enviar id=null => cria RASCUNHO
     * Se enviar id>0 => atualiza campos do cabeçalho
     */
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'id'                 => 'nullable|integer|min:0',
            'produto_mae_id'     => 'required|integer|min:1',
            'data_agrupamento'   => 'required|date',
            'qtd_mae'            => 'required|numeric|min:0.001',

            'origem_deposito_id' => 'required|integer|min:1',
            'origem_galpao_id'   => 'required|integer|min:1',
            'origem_local_id'    => 'required|integer|min:1',

            'destino_deposito_id' => 'required|integer|min:1',
            'destino_galpao_id'  => 'required|integer|min:1',
            'destino_local_id'   => 'required|integer|min:1',

            'fornecedor_id'      => 'nullable|integer|min:1',
            'observacoes'        => 'nullable|string|max:5000',
        ], [
            'produto_mae_id.required' => 'Selecione o produto mãe.',
        ]);

        if ($v->fails()) {
            return response()->json(['ok' => false, 'errors' => $v->errors()], 422);
        }

        $payload = $v->validated();

        if (empty($payload['id'])) {
            // INSERT (RASCUNHO) – lote é setado via trigger
            $id = DB::table('agrupamento_produtos')->insertGetId([
                'produto_mae_id'      => $payload['produto_mae_id'],
                'data_agrupamento'    => $payload['data_agrupamento'],
                'qtd_mae'             => $payload['qtd_mae'],
                'origem_deposito_id'  => $payload['origem_deposito_id'],
                'origem_galpao_id'    => $payload['origem_galpao_id'],
                'origem_local_id'     => $payload['origem_local_id'],
                'destino_deposito_id' => $payload['destino_deposito_id'],
                'destino_galpao_id'   => $payload['destino_galpao_id'],
                'destino_local_id'    => $payload['destino_local_id'],
                'fornecedor_id'       => $payload['fornecedor_id'] ?? null,
                'observacoes'         => $payload['observacoes'] ?? null,
                'status'              => 'RASCUNHO',
            ]);
        } else {
            // UPDATE
            $id = (int) $payload['id'];
            DB::table('agrupamento_produtos')
                ->where('id', $id)
                ->where('status', 'RASCUNHO')
                ->update([
                    'produto_mae_id'      => $payload['produto_mae_id'],
                    'data_agrupamento'    => $payload['data_agrupamento'],
                    'qtd_mae'             => $payload['qtd_mae'],
                    'origem_deposito_id'  => $payload['origem_deposito_id'],
                    'origem_galpao_id'    => $payload['origem_galpao_id'],
                    'origem_local_id'     => $payload['origem_local_id'],
                    'destino_deposito_id' => $payload['destino_deposito_id'],
                    'destino_galpao_id'   => $payload['destino_galpao_id'],
                    'destino_local_id'    => $payload['destino_local_id'],
                    'fornecedor_id'       => $payload['fornecedor_id'] ?? null,
                    'observacoes'         => $payload['observacoes'] ?? null,
                ]);
        }

        $cab = DB::table('agrupamento_produtos')->where('id', $id)->first();

        return response()->json(['ok' => true, 'id' => $id, 'cabecalho' => $cab]);
    }

    /** Adiciona um ITEM (componente) ao agrupamento */
    public function addItem($id, Request $request)
    {
        $v = Validator::make($request->all(), [
            'produto_filho_id' => 'required|integer|min:1',
            'qtd_por_mae'      => 'required|numeric|min:0.001',
            'qtd_total'        => 'required|numeric|min:0.001',
            'custo_unit'       => 'nullable|numeric|min:0',
            'lote_origem'      => 'nullable|string|max:50',
        ]);

        if ($v->fails()) {
            return response()->json(['ok' => false, 'errors' => $v->errors()], 422);
        }

        $agp = DB::table('agrupamento_produtos')->where('id', $id)->first();
        if (!$agp || $agp->status !== 'RASCUNHO') {
            return response()->json(['ok' => false, 'message' => 'Agrupamento inexistente ou não está em rascunho.'], 422);
        }

        $itemId = DB::table('agrupamento_itens')->insertGetId([
            'agrupamento_id'  => $id,
            'produto_filho_id' => (int)$request->produto_filho_id,
            'qtd_por_mae'     => (float)$request->qtd_por_mae,
            'qtd_total'       => (float)$request->qtd_total,
            'custo_unit'      => $request->filled('custo_unit') ? (float)$request->custo_unit : null,
            'lote_origem'     => $request->lote_origem ?: null,
        ]);

        return response()->json(['ok' => true, 'item_id' => $itemId]);
    }

    public function removeItem($id, $itemId)
    {
        $agp = DB::table('agrupamento_produtos')->where('id', $id)->first();
        if (!$agp || $agp->status !== 'RASCUNHO') {
            return response()->json(['ok' => false, 'message' => 'Agrupamento inexistente ou não está em rascunho.'], 422);
        }

        DB::table('agrupamento_itens')
            ->where('id', $itemId)
            ->where('agrupamento_id', $id)
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function listarItens($id)
    {
        $itens = DB::table('agrupamento_itens as i')
            ->leftJoin('produtos as p', 'p.id', '=', 'i.produto_filho_id')
            ->select('i.*', 'p.sku', 'p.nome_descricao as produto')
            ->where('i.agrupamento_id', $id)
            ->orderBy('i.id')
            ->get();

        return response()->json(['ok' => true, 'itens' => $itens]);
    }

    /** Confirma: chama a stored procedure para lançar movimentos e fechar */
    public function confirmar($id, Request $request)
    {
        $userId = (int)($request->user()->id ?? 1);

        $agp = DB::table('agrupamento_produtos')->where('id', $id)->first();
        if (!$agp) {
            return response()->json(['ok' => false, 'message' => 'Agrupamento não encontrado.'], 404);
        }
        if ($agp->status !== 'RASCUNHO') {
            return response()->json(['ok' => false, 'message' => 'Apenas rascunho pode ser confirmado.'], 422);
        }

        try {
            DB::statement('CALL sp_agrupar_confirmar(?, ?)', [$id, $userId]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    /** (Opcional) cancela um rascunho */
    public function cancelar($id)
    {
        DB::table('agrupamento_produtos')
            ->where('id', $id)
            ->where('status', 'RASCUNHO')
            ->update(['status' => 'CANCELADO']);

        return response()->json(['ok' => true]);
    }

    /** Histórico (usa a view v_agrupamento_historico) */
    public function historico($id)
    {
        $rows = DB::table('v_agrupamento_historico')
            ->where('agrupamento_id', $id)
            ->orderBy('item_id')
            ->get();

        return response()->json(['ok' => true, 'rows' => $rows]);
    }

    /** Autocomplete de produtos (SKU / Nome) em azul (você estiliza no Select2) */
    public function produtosSelect2(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $rs = DB::table('produtos')
            ->select('id', 'sku', 'nome_descricao')
            ->when($q !== '', function ($s) use ($q) {
                $like = '%' . str_replace(' ', '%', $q) . '%';
                $s->where(function ($w) use ($like) {
                    $w->where('sku', 'like', $like)
                        ->orWhere('nome_descricao', 'like', $like);
                });
            })
            ->orderBy('sku')
            ->limit(30)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'text' => sprintf('%s — %s', $r->sku, $r->nome_descricao),
                    'sku' => $r->sku,
                    'nome' => $r->nome_descricao,
                ];
            });

        return response()->json(['results' => $rs]);
    }

    /** Saldo disponível no endereço (rápido) */
    public function saldo(Request $req)
    {
        $prod = (int)$req->get('produto_id');
        $dep  = (int)$req->get('deposito_id');
        $gal  = (int)$req->get('galpao_id');
        $loc  = (int)$req->get('local_id');

        if (!$prod || !$dep || !$gal || !$loc) {
            return response()->json(['ok' => false, 'message' => 'Parâmetros insuficientes.'], 422);
        }

        $in = DB::table('lancamento_estoque_nv')
            ->where(compact('prod', 'dep', 'gal', 'loc')) // não funciona como esperado, então explicitaremos
            ->count();

        // explicitamente:
        $entradas = DB::table('lancamento_estoque_nv')
            ->where('produto_id', $prod)->where('deposito_id', $dep)->where('galpao_id', $gal)->where('local_id', $loc)
            ->where('tipo', 'E')->sum('qtd');
        $saidas   = DB::table('lancamento_estoque_nv')
            ->where('produto_id', $prod)->where('deposito_id', $dep)->where('galpao_id', $gal)->where('local_id', $loc)
            ->where('tipo', 'S')->sum('qtd');

        return response()->json(['ok' => true, 'saldo' => (float)$entradas - (float)$saidas]);
    }

    public function depositos(): JsonResponse
    {
        try {
            $rows = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();
            return response()->json(['depositos' => $rows], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            \Log::error('agrupamentos.depositos', ['err' => $e->getMessage()]);
            return response()->json(['ok' => false, 'message' => 'Erro ao listar depósitos'], 500);
        }
    }

    public function galpoes(int $deposito): JsonResponse
    {
        try {
            $rows = DB::table('galpoes')->where('deposito_id', $deposito)->select('id', 'nome')->orderBy('nome')->get();
            return response()->json(['galpoes' => $rows], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            \Log::error('agrupamentos.galpoes', ['err' => $e->getMessage(), 'deposito' => $deposito]);
            return response()->json(['ok' => false, 'message' => 'Erro ao listar galpões'], 500);
        }
    }

    public function locais(int $galpao): JsonResponse
    {
        try {
            $rows = DB::table('locais')->where('galpao_id', $galpao)->select('id', 'local as nome', 'rua')->orderBy('local')->get();
            return response()->json(['locais' => $rows], 200, [], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('agrupamentos.locais', ['err' => $e->getMessage(), 'galpao' => $galpao]);
            return response()->json(['ok' => false, 'message' => 'Erro ao listar locais'], 500);
        }
    }

    public function produtosNoEnderecoSelect2(Request $req): JsonResponse
    {
        $q   = trim((string) $req->get('q', ''));
        $dep = (int) $req->get('deposito_id');
        $gal = (int) $req->get('galpao_id');
        $loc = (int) $req->get('local_id');

        if (!$dep || !$gal || !$loc) {
            return response()->json(['results' => []]); // sem origem definida, nada a sugerir
        }

        // Saldo por produto no endereço (E/TE entram, S/TS saem)
        $base = DB::table('lancamento_estoque_nv as l')
            ->select([
                'l.produto_id',
                DB::raw("SUM(CASE WHEN l.tipo IN ('E') THEN l.qtd WHEN l.tipo IN ('S') THEN -l.qtd ELSE 0 END) as saldo")
            ])
            ->where('l.deposito_id', $dep)
            ->where('l.galpao_id',   $gal)
            ->where('l.local_id',    $loc)
            ->groupBy('l.produto_id');

        // junta com produtos e aplica filtro de texto (SKU/Nome)
        $rows = DB::table(DB::raw("({$base->toSql()}) as s"))
            ->mergeBindings($base) // mantém bindings da subquery
            ->join('produtos as p', 'p.id', '=', 's.produto_id')
            ->when($q !== '', function ($s2) use ($q) {
                $like = '%' . str_replace(' ', '%', $q) . '%';
                $s2->where(function ($w) use ($like) {
                    $w->where('p.sku', 'like', $like)
                        ->orWhere('p.nome_descricao', 'like', $like);
                });
            })
            ->where('s.saldo', '>', 0)
            ->orderBy('p.sku')
            ->limit(50)
            ->get();

        $results = $rows->map(function ($r) {
            return [
                'id'    => $r->produto_id,
                'sku'   => $r->sku,
                'nome'  => $r->nome_descricao,
                'saldo' => (float)$r->saldo,
                'text'  => sprintf('%s — %s (Saldo: %s)', $r->sku, $r->nome_descricao, number_format($r->saldo, 3, ',', '.')),
            ];
        });

        // dd($results);

        return response()->json(['results' => $results]);
    }

    private function nextLote(): string
    {
        // ATENÇÃO: chame isto DENTRO da mesma DB::transaction()
        $row = DB::table('seq_agrupamento')->where('id', 1)->lockForUpdate()->first();
        if (!$row) {
            DB::table('seq_agrupamento')->insert(['id' => 1, 'valor' => 0]);
            $row = (object)['valor' => 0];
        }
        $novo = (int)$row->valor + 1;
        DB::table('seq_agrupamento')->where('id', 1)->update(['valor' => $novo]);

        return str_pad((string)$novo, 10, '0', STR_PAD_LEFT); // ex.: 0000000003
    }

    public function confirmarAll(Request $request): JsonResponse
    {
        $rules = [
            'cabecalho.produto_mae_id'      => 'required|integer|min:1',
            'cabecalho.data_agrupamento'    => 'required|date',
            'cabecalho.qtd_mae'             => 'required|numeric|min:0.001',
            'cabecalho.destino_deposito_id' => 'required|integer|min:1',
            'cabecalho.destino_galpao_id'   => 'required|integer|min:1',
            'cabecalho.destino_local_id'    => 'required|integer|min:1',

            'itens'                         => 'required|array|min:1',
            'itens.*.produto_filho_id'      => 'required|integer|min:1',
            'itens.*.qtd_por_mae'           => 'required|numeric|min:0.001',
            'itens.*.qtd_total'             => 'required|numeric|min:0.001',
            'itens.*.origem_deposito_id'    => 'required|integer|min:1',
            'itens.*.origem_galpao_id'      => 'required|integer|min:1',
            'itens.*.origem_local_id'       => 'required|integer|min:1',
            'itens.*.custo_unit'            => 'nullable|numeric|min:0',
        ];
        $validated = $request->validate($rules);

        $cab   = $validated['cabecalho'];
        $itens = $validated['itens'];

        try {
            $result = DB::transaction(function () use ($cab, $itens, $request) {

                // 1) Gera o LOTE de forma atômica (sem trigger)
                $lote = $this->nextLote();

                // 2) Cabeçalho (já grava o lote, sem NULL)
                $agpId = DB::table('agrupamento_produtos')->insertGetId([
                    'produto_mae_id'      => (int)$cab['produto_mae_id'],
                    'data_agrupamento'    => $cab['data_agrupamento'],
                    'qtd_mae'             => (float)$cab['qtd_mae'],

                    'destino_deposito_id' => (int)$cab['destino_deposito_id'],
                    'destino_galpao_id'   => (int)$cab['destino_galpao_id'],
                    'destino_local_id'    => (int)$cab['destino_local_id'],

                    'usuario_id'          => (int)($request->user()->id ?? 1),
                    'status'              => 'RASCUNHO',
                    'lote'                => $lote,
                ]);

                // 3) Itens (com origem por linha) + SAÍDA
                foreach ($itens as $it) {
                    $saldo = DB::table('lancamento_estoque_nv as l')
                        ->selectRaw("SUM(CASE WHEN l.tipo='E' THEN l.qtd WHEN l.tipo='S' THEN -l.qtd ELSE 0 END) as saldo")
                        ->where('l.deposito_id', $it['origem_deposito_id'])
                        ->where('l.galpao_id',   $it['origem_galpao_id'])
                        ->where('l.local_id',    $it['origem_local_id'])
                        ->where('l.produto_id',  $it['produto_filho_id'])
                        ->value('saldo') ?? 0.0;

                    if ($saldo < (float)$it['qtd_total']) {
                        throw new \RuntimeException(
                            "Saldo insuficiente para o produto {$it['produto_filho_id']} no endereço selecionado."
                        );
                    }

                    DB::table('agrupamento_itens')->insert([
                        'agrupamento_id'     => $agpId,
                        'produto_filho_id'   => (int)$it['produto_filho_id'],
                        'qtd_por_mae'        => (float)$it['qtd_por_mae'],
                        'qtd_total'          => (float)$it['qtd_total'],
                        'custo_unit'         => $it['custo_unit'] ?? null,

                        'origem_deposito_id' => (int)$it['origem_deposito_id'],
                        'origem_galpao_id'   => (int)$it['origem_galpao_id'],
                        'origem_local_id'    => (int)$it['origem_local_id'],
                    ]);

                    DB::table('lancamento_estoque_nv')->insert([
                        'tipo'           => 'S',
                        'data_movimento' => $cab['data_agrupamento'],
                        'produto_id'     => (int)$it['produto_filho_id'],
                        'qtd'            => (float)$it['qtd_total'],
                        'deposito_id'    => (int)$it['origem_deposito_id'],
                        'galpao_id'      => (int)$it['origem_galpao_id'],
                        'local_id'       => (int)$it['origem_local_id'],
                        'obc_lanc'       => 'Agrupamento (saída componente)',
                    ]);
                }

                // 4) ENTRADA do produto mãe
                DB::table('lancamento_estoque_nv')->insert([
                    'tipo'           => 'E',
                    'data_movimento' => $cab['data_agrupamento'],
                    'produto_id'     => (int)$cab['produto_mae_id'],
                    'qtd'            => (float)$cab['qtd_mae'],
                    'deposito_id'    => (int)$cab['destino_deposito_id'],
                    'galpao_id'      => (int)$cab['destino_galpao_id'],
                    'local_id'       => (int)$cab['destino_local_id'],
                    'obc_lanc'       => 'Agrupamento (entrada produto mãe)',
                ]);

                // 5) CONFIRMA
                DB::table('agrupamento_produtos')
                    ->where('id', $agpId)
                    ->update(['status' => 'CONFIRMADO']);

                $cabecalho = DB::table('agrupamento_produtos')->where('id', $agpId)->first();

                return ['ok' => true, 'id' => $agpId, 'cabecalho' => $cabecalho];
            });

            return response()->json($result);
        } catch (\Throwable $e) {
            \Log::error('agrupamentos.confirmarAll', ['err' => $e->getMessage()]);
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
