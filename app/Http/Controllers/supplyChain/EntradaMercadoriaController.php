<?php

namespace App\Http\Controllers\SupplyChain;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class EntradaMercadoriaController extends Controller
{

    public function storeLocalQuick(Request $request)
    {
        $data = $request->validate([
            'galpao_id' => ['required', 'integer', 'exists:galpoes,id'],
            'local'     => ['required', 'string', 'max:100'],
        ]);

        // Evita duplicar (mesmo nome no mesmo galpão)
        $ja = DB::table('locais')
            ->where('galpao_id', $data['galpao_id'])
            ->whereRaw('LOWER(local) = LOWER(?) OR LOWER(local) = LOWER(?)', [$data['local'], $data['local']])
            ->first();

        if ($ja) {
            return response()->json([
                'ok'   => true,
                'id'   => $ja->id,
                'nome' => $ja->nome ?? $ja->local ?? $data['local'],
            ], 200);
        }

        // Insere (ajuste o nome da coluna: "nome" ou "local")
        $id = DB::table('locais')->insertGetId([
            'galpao_id'  => $data['galpao_id'],
            'local'       => $data['local'], // ou 'local' => $data['local']
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok'   => true,
            'id'   => $id,
            'nome' => $data['local'],
        ], 201);
    }

    private function assertEnderecoEntrada(?int $depId, ?int $galId, ?int $locId, int $idx = null): void
    {
        if (!$depId || !$galId || !$locId) {
            $linha = $idx !== null ? " na linha {$idx}" : '';
            abort(response()->json([
                'ok' => false,
                'message' => "Entrada exige endereço completo (depósito, galpão e local){$linha}.",
            ], 422));
        }
    }

    /**
     * Soma (ou subtrai) saldo físico para um produto em um endereço.
     * $deltaFisica > 0 em Entrada; < 0 em Saída; Transferência usa duas chamadas.
     */
    private function upsertSaldoEntrada(int $produtoId, int $depId, int $galId, int $locId, float $deltaFisica): void
    {
        // ON DUPLICATE KEY (chave composta) mantém atomicidade.
        DB::statement("
        INSERT INTO saldos_estoque (produto_id, deposito_id, galpao_id, local_id, qtd_fisica, qtd_reservada)
        VALUES (?, ?, ?, ?, ?, 0)
        ON DUPLICATE KEY UPDATE
            qtd_fisica = qtd_fisica + VALUES(qtd_fisica)
    ", [$produtoId, $depId, $galId, $locId, $deltaFisica]);
    }


    // LISTAGEM
    public function index()
    {
        $itens = DB::table('entrada_mercadoria_itens as ei')
            ->join('entrada_mercadoria as em', 'ei.entrada_id', '=', 'em.id')
            ->leftJoin('fornecedor as f', 'em.fornecedor_id', '=', 'f.id')
            ->leftJoin('produtos as p', 'ei.produto_id', '=', 'p.id')
            ->leftJoin('depositos as d', 'ei.id_deposito', '=', 'd.id')
            ->leftJoin('galpoes as g', 'ei.id_galpao', '=', 'g.id')
            ->leftJoin('locais as l', 'ei.id_local', '=', 'l.id')
            ->leftJoin('pedido_compra as pc', 'em.pedido_compra_id', '=', 'pc.id') // opcional

            ->select(
                // chaves / refs
                'em.id as entrada_id',
                'em.pedido_compra_id as pedido_id',

                // produto
                'p.nome_descricao as produto',
                'p.sku',

                // fornecedor
                'f.nome as fornecedor',

                // datas
                'em.data_entrada',

                // quantidades e valores
                'ei.qtd',
                DB::raw('ROUND(ei.valor_unit, 2) as valor_unit'),
                DB::raw('ROUND(COALESCE(ei.valor_total, ei.qtd * ei.valor_unit), 2) as valor_total'),

                // endereçamento
                'd.nome as deposito',
                'g.nome as galpao',
                // usa "locais.local" como nome principal; se quiser rua+local, troque pelo CONCAT abaixo
                DB::raw("COALESCE(l.local, CONCAT_WS(' / ', l.rua, l.local)) as local"),

                // modo inclusão
                'em.modo_inclusao',

                // status conferência (para exibição bruta, se quiser)
                'em.status_conferencia as status_conferencia',

                // status final (mantém sua regra de aprovado)
                DB::raw("
                CASE
                  WHEN em.status_aprovacao = 'aprovado' THEN 'aprovado'
                  WHEN EXISTS (
                    SELECT 1
                      FROM lancamento_estoque_nv le
                     WHERE le.id_pedido = em.pedido_compra_id
                       AND le.tipo = 'E'
                     LIMIT 1
                  ) THEN 'aprovado'
                  ELSE COALESCE(em.status_aprovacao, 'pendente')
                END as status
            ")
            )

            // ordenação: mais recente primeiro (pela entrada) e depois pelo item
            ->orderByDesc('em.id')
            ->orderByDesc('ei.id')

            ->paginate(20);

        return view('supplyChain.movimentacao.entrada_mercadoria.index', compact('itens'));
    }
    // FORMULÁRIO DE CRIAÇÃO
    public function create()
    {

        // dd('teste');
        $fornecedores = DB::table('fornecedor')->orderBy('nome')->get();
        $pedidos = DB::table('pedido_compra')
            ->select('id', 'id_fornecedor', 'dt_pedido_compra') // ajuste colunas reais
            ->orderByDesc('id')->limit(300)->get();

        // depósitos para preencher selects em cascata (galpões/locais via ajax se preferir)
        $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();

        return view('supplyChain.movimentacao.entrada_mercadoria.create', compact('fornecedores', 'pedidos', 'depositos'));
    }

    public function pedidoItens(int $id)
    {

        //dd($id);
        $pedido = DB::table('pedido_compra as pc')
            ->leftJoin('fornecedor as f', 'f.id', '=', 'pc.id_fornecedor')
            ->select(
                'pc.id',
                'pc.dt_pedido_compra',
                'pc.status',
                DB::raw('COALESCE(f.id, pc.id_fornecedor) as fornecedor_id'),
                'f.nome as fornecedor'
            )
            ->where('pc.id', $id)
            ->first();

        if (!$pedido) {
            return response()->json([
                'ok'     => false,
                'message' => 'Pedido não encontrado.'
            ], 404);
        }

        $itensRaw = DB::table('pedido_detalhe_compra as i')
            ->leftJoin('produtos as p', 'p.id', '=', 'i.det_id_produtos')
            ->selectRaw('
            i.id                                   as pedido_item_id,
            i.det_id_produtos                      as produto_id,
            COALESCE(p.nome_descricao, p.apelido, p.sku, "") as produto,
            i.det_quantidade                       as qtd_pedido,
            CAST(i.det_vlr_uni AS DECIMAL(15,2))   as valor_unit_pedido
        ')
            ->where('i.det_id_pedido', $id)
            ->orderBy('i.id')
            ->get();

        $itens = collect();

        foreach ($itensRaw as $item) {
            $qtd = (int)($item->qtd_pedido ?? 0);
            $qtd = max($qtd, 1); // garante ao menos 1 linha

            for ($n = 1; $n <= $qtd; $n++) {
                $itens->push((object)[
                    'pedido_item_id'     => $item->pedido_item_id,
                    'produto_id'         => $item->produto_id,
                    'produto'            => $item->produto,
                    'n_linha'            => $n, // apenas informativo
                    'valor_unit_pedido'  => $item->valor_unit_pedido,
                ]);
            }
        }

        return response()->json([
            'ok'     => true,
            'pedido' => $pedido,
            'itens'  => $itens,
        ]);
    }

    public function galpoesPorDeposito(int $depositoId)
    {
        // >>> se sua coluna for "id_deposito", use a linha comentada
        $galpoes = DB::table('galpoes')
            ->where('deposito_id', $depositoId)   // ->where('id_deposito', $depositoId)
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        return response()->json(['galpoes' => $galpoes]);
    }

    public function locaisPorGalpao(int $galpaoId)
    {
        // >>> se sua coluna for "id_galpao", use a linha comentada
        $locais = DB::table('locais')
            ->where('galpao_id', $galpaoId)       // ->where('id_galpao', $galpaoId)
            ->select('id', 'local', 'rua')
            ->orderBy('local')
            ->get();

        return response()->json(['locais' => $locais]);
    }

    // EDITAR (cabeçalho + itens)
    public function edit(int $id)
    {
        $entrada = DB::table('entrada_mercadoria')->where('id', $id)->first();
        abort_if(!$entrada, 404);

        $itens = DB::table('entrada_mercadoria_itens as ei')
            ->leftJoin('produtos as p', 'ei.produto_id', '=', 'p.id')
            ->select('ei.*', 'p.desc_prod as produto')
            ->where('ei.entrada_id', $id)
            ->get();

        return view('supplyChain.entrada.edit', compact('entrada', 'itens'));
    }

    // ATUALIZAR CABEÇALHO
    public function update(Request $r, int $id)
    {
        DB::table('entrada_mercadoria')->where('id', $id)->update([
            'fornecedor_id'    => $r->fornecedor_id,
            'numero_nfe'       => $r->numero_nfe,
            'serie'            => $r->serie,
            'natureza_operacao' => $r->natureza_operacao,
            'data_emissao'     => $r->data_emissao,
            'observacao'       => $r->observacao,
            'updated_at'       => now(),
        ]);

        return back()->with('ok', 'Entrada atualizada.');
    }

    // EXCLUIR
    public function destroy(int $id)
    {
        DB::table('entrada_mercadoria')->where('id', $id)->delete();
        return redirect()->route('entrada.index')->with('ok', 'Entrada removida.');
    }

    // use Illuminate\Http\Request;
    // use Illuminate\Support\Facades\DB;

    public function aprovar(int $id)
    {
        try {
            // 1) Cabeçalho
            $entrada = DB::table('entrada_mercadoria as e')
                ->leftJoin('fornecedor as f', 'f.id', '=', 'e.fornecedor_id')
                ->select(
                    'e.id',
                    'e.pedido_compra_id',
                    'e.modo_inclusao',
                    'e.status_conferencia',
                    'e.numero_nfe',
                    'e.data_entrada',
                    'f.nome as fornecedor'
                )
                ->where('e.id', $id)
                ->first();

            if (!$entrada) {
                return response()->json(['ok' => false, 'message' => 'Entrada não encontrada.'], 404);
            }

            if (mb_strtolower(trim((string)$entrada->status_conferencia)) !== 'completo') {
                return response()->json([
                    'ok' => false,
                    'message' => 'Status de conferência não está "completo".'
                ], 422);
            }

            $isSemPedido = ($entrada->pedido_compra_id === null) || ($entrada->modo_inclusao === 'manual_sem_pedido');

            // 2) Itens agregados
            $itens = DB::table('entrada_mercadoria_itens as ei')
                ->leftJoin('produtos as p', 'p.id', '=', 'ei.produto_id')
                ->select(
                    'ei.id',
                    'ei.entrada_id',
                    'ei.pedido_compra_id',
                    'ei.produto_id',
                    DB::raw('COALESCE(ei.qtd, 0) as qtd_sugerida'),
                    DB::raw('COALESCE(ei.qtd_nota_manual, NULL) as qtd_nota_manual'),
                    'ei.valor_unit',
                    'ei.id_deposito',
                    'ei.id_galpao',
                    'ei.id_local'
                )
                ->where('ei.entrada_id', $entrada->id)
                ->orderBy('ei.id')
                ->get();

            if ($itens->isEmpty()) {
                return response()->json(['ok' => false, 'message' => 'Entrada sem itens.'], 422);
            }

            // 3) Filtra candidatos
            $erros = [];
            $candidatos = [];
            foreach ($itens as $row) {
                $qtd = $row->qtd_nota_manual;
                if ($qtd === null || (float)$qtd <= 0) {
                    $erros[] = "Produto {$row->produto_id}: qtd_nota_manual ausente ou inválida.";
                    continue;
                }
                $candidatos[] = $row;
            }

            if (empty($candidatos)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Nenhum item elegível para lançamento.',
                    'detalhes' => $erros,
                ], 422);
            }

            // 4) Idempotência
            // OBS: sua tabela lancamento_estoque_nv no store usa colunas id_produto, id_deposito, etc.
            // Vamos padronizar aqui para as MESMAS colunas e regras:
            if ($isSemPedido) {
                // Sem pedido: o store JÁ inseriu os lançamentos com id_entrada.
                // Então, na aprovação, não relançamos — só marcamos aprovado/aprovado_em.
                DB::table('entrada_mercadoria')
                    ->where('id', $entrada->id)
                    ->update([
                        'status_aprovacao' => 'aprovado',
                        'aprovado_em' => now(),
                        'updated_at'  => now(),
                    ]);

                return response()->json([
                    'ok' => true,
                    'message' => 'Entrada aprovada (sem pedido). Estoque já foi lançado no store.',
                    'status_aprovacao' => 'aprovado',
                    'alertas' => $erros,
                ]);
            }

            // Com pedido: checa lançamentos existentes por id_pedido + produto + tipo='E'
            $produtoIds = array_values(array_unique(array_map(fn($r) => (int)$r->produto_id, $candidatos)));
            $jaLancados = DB::table('lancamento_estoque_nv')
                ->where('tipo', 'E')
                ->where('id_pedido', $entrada->pedido_compra_id) // com pedido é != null
                ->whereIn('produto_id', $produtoIds)             // <- usa id_produto (coerente com o store)
                ->pluck('produto_id')
                ->all();
            $jaLancadosSet = array_fill_keys($jaLancados, true);

            $toInsert = [];
            $pulos = [];

            foreach ($candidatos as $row) {
                if (isset($jaLancadosSet[(int)$row->produto_id])) {
                    $pulos[] = (int)$row->produto_id;
                    continue;
                }
                $toInsert[] = [
                    'produto_id'     => (int)$row->produto_id,
                    'deposito_id'    => $row->id_deposito,   // pode ser null
                    'galpao_id'      => $row->id_galpao,     // pode ser null
                    'local_id'       => $row->id_local,      // pode ser null
                    'tipo'           => 'E',
                    'qtd'            => (float)$row->qtd_nota_manual,
                    'data_movimento' => now()->toDateString(),
                    'obc_lanc'       => 'Entrada de Mercadorias (aprovação)',
                    'num_nfe'        => $entrada->numero_nfe,
                    'id_pedido'      => $entrada->pedido_compra_id,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ];
            }

            DB::transaction(function () use ($toInsert, $entrada) {
                if (!empty($toInsert)) {
                    DB::table('lancamento_estoque_nv')->insert($toInsert);
                }

                // Atualiza flags corretas
                DB::table('entrada_mercadoria')
                    ->where('id', $entrada->id)
                    ->update([
                        'status_aprovacao' => 'aprovado',        // <— coluna booleana/inteiro
                        'aprovado_em' => now(),    // <— datetime
                        'updated_at'  => now(),
                    ]);
            });

            return response()->json([
                'ok' => true,
                'message' => 'Entrada aprovada e lançada no estoque.',
                'status_aprovacao' => 'aprovado',
                'inseridos' => count($toInsert),
                'pulados_por_idempotencia' => $pulos,
                'alertas' => $erros,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Falha ao aprovar/lançar estoque.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    // IMPORTAÇÃO DE XML
    public function importXml(Request $r)
    {
        // placeholder: depois fazemos o parse e preenchemos a mesma estrutura de store()
        return back()->with('ok', 'Importação de XML em desenvolvimento.');
    }

    public function store(Request $request)
    {
        // ===================== 1) Validação dinâmica =====================
        $modo = $request->input('entrada_modo'); // manual | manual_sem_pedido | xml

        $rules = [
            'entrada_modo'       => ['required', 'in:manual,manual_sem_pedido,xml'],
            'status_conferencia' => ['required', 'in:completo,divergente,incompleto'],
            'numero_nota'        => ['nullable', 'string', 'max:50'],

            // Itens (colunar)
            'itens.produto_id'   => ['required', 'array', 'min:1'],
            'itens.produto_id.*' => ['required', 'integer', 'exists:produtos,id'],

            'itens.qtd'          => ['required', 'array'],
            'itens.qtd.*'        => ['required'],

            'itens.valor_unit'   => ['nullable', 'array'],
            'itens.valor_unit.*' => ['nullable'],

            'itens.valor_total'   => ['nullable', 'array'],
            'itens.valor_total.*' => ['nullable'],

            // Endereço
            'itens.deposito_id'   => ['nullable', 'array'],
            'itens.deposito_id.*' => ['nullable', 'integer', 'exists:depositos,id'],
            'itens.galpao_id'     => ['nullable', 'array'],
            'itens.galpao_id.*'   => ['nullable', 'integer', 'exists:galpoes,id'],
            'itens.local_id'      => ['nullable', 'array'],
            'itens.local_id.*'    => ['nullable', 'integer', 'exists:locais,id'],
        ];

        if ($modo === 'manual') {
            $rules['pedido_compra_id']  = ['required', 'integer', 'exists:pedido_compra,id'];
            $rules['fornecedor_id']     = ['nullable', 'integer', 'exists:fornecedor,id'];

            $rules['itens.lote']        = ['nullable', 'array'];
            $rules['itens.lote.*']      = ['nullable', 'string', 'max:100'];
            $rules['itens.serie']       = ['nullable', 'array'];
            $rules['itens.serie.*']     = ['nullable', 'string', 'max:100'];
            $rules['itens.qtd_pedido']  = ['nullable', 'array'];

            $rules['resumo.qtd_lancar'] = ['nullable', 'array'];
        } elseif ($modo === 'manual_sem_pedido') {
            $rules['pedido_compra_id']  = ['nullable'];
            // << fornecedor_id NÃO obrigatório >>
            $rules['fornecedor_id']     = ['nullable', 'integer', 'exists:fornecedor,id'];
        } else { // xml
            $rules['pedido_compra_id']  = ['nullable'];
            $rules['fornecedor_id']     = ['nullable', 'integer', 'exists:fornecedor,id'];
        }

        $v = Validator::make($request->all(), $rules, [
            'entrada_modo.in'           => 'Modo de inclusão inválido.',
            'status_conferencia.in'     => 'Status de conferência inválido.',
            'itens.produto_id.required' => 'Informe ao menos um item.',
            'itens.produto_id.*.exists' => 'Produto inválido em uma das linhas.',
        ]);
        if ($v->fails()) {
            return response()->json([
                'ok' => false,
                'message' => 'Erros de validação.',
                'errors' => $v->errors(),
            ], 422);
        }

        // ===================== 2) Helper numérico =====================
        $toNum = function ($v) {
            if ($v === null || $v === '') return null;
            return is_numeric($v) ? (float)$v : (float)str_replace(',', '.', (string)$v);
        };

        // ===================== 3) Normalização de fornecedor (evitar 0) =====================
        $normalizeFornecedor = function ($val) {
            if ($val === null || $val === '' || (int)$val <= 0) return null;
            return (int)$val;
        };

        try {
            // ===================== FLUXO: MANUAL SEM PEDIDO =====================
            if ($modo === 'manual_sem_pedido') {
                $entradaId = DB::transaction(function () use ($request, $toNum, $normalizeFornecedor) {

                    $fornecedorId = $normalizeFornecedor($request->input('fornecedor_id')); // pode ser null

                    // (1) Cabeçalho (fornecedor_id pode ser NULL)
                    $entradaId = DB::table('entrada_mercadoria')->insertGetId([
                        'pedido_compra_id'   => null,
                        'fornecedor_id'      => $fornecedorId,   // << NUNCA 0 >>
                        'modo_inclusao'      => 'manual_sem_pedido',
                        'status_conferencia' => $request->status_conferencia,
                        'numero_nfe'         => $request->numero_nota,
                        'data_entrada'       => now(),
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);

                    // (2) Itens (colunar)
                    $it       = $request->input('itens', []);
                    $prodIds  = $it['produto_id']   ?? [];
                    $qtds     = $it['qtd']          ?? [];
                    $vlUnit   = $it['valor_unit']   ?? [];
                    $vlTotalA = $it['valor_total']  ?? [];
                    $deps     = $it['deposito_id']  ?? [];
                    $galps    = $it['galpao_id']    ?? [];
                    $locs     = $it['local_id']     ?? [];

                    // (2A) Agregar por produto
                    $agg = [];
                    $n = count($prodIds);

                    for ($i = 0; $i < $n; $i++) {
                        $pid   = (int)$prodIds[$i];
                        $qtd   = $toNum($qtds[$i] ?? 0) ?? 0.0;
                        $valor = $toNum($vlUnit[$i] ?? null);
                        $depId = isset($deps[$i])  ? (int)$deps[$i]  : null;
                        $galId = isset($galps[$i]) ? (int)$galps[$i] : null;
                        $locId = isset($locs[$i])  ? (int)$locs[$i]  : null;

                        if ($qtd <= 0) continue;

                        // Endereço obrigatório (Entrada)
                        $this->assertEnderecoEntrada($depId, $galId, $locId, $i + 1);

                        $valorTotalLinha = $toNum($vlTotalA[$i] ?? null);
                        if ($valorTotalLinha === null) {
                            $valorTotalLinha = ($valor !== null) ? round($qtd * $valor, 2) : 0.0;
                        } else {
                            $valorTotalLinha = round($valorTotalLinha, 2);
                        }

                        if (!isset($agg[$pid])) {
                            $agg[$pid] = [
                                'qtd_total'   => 0.0,
                                'valor_unit'  => null,
                                'valor_total' => 0.0,
                                'id_deposito' => $depId,
                                'id_galpao'   => $galId,
                                'id_local'    => $locId,
                            ];
                        }

                        $agg[$pid]['qtd_total']   += $qtd;
                        $agg[$pid]['valor_total'] += $valorTotalLinha;
                        if ($valor !== null)       $agg[$pid]['valor_unit'] = $valor;

                        $agg[$pid]['id_deposito'] = $depId;
                        $agg[$pid]['id_galpao']   = $galId;
                        $agg[$pid]['id_local']    = $locId;
                    }

                    // Persiste itens agregados
                    foreach ($agg as $pid => $row) {
                        $valorTotalToSave = $row['valor_total'];
                        if ($valorTotalToSave <= 0 && $row['valor_unit'] !== null) {
                            $valorTotalToSave = round(($row['qtd_total'] ?? 0) * (float)$row['valor_unit'], 2);
                        }

                        DB::table('entrada_mercadoria_itens')->insert([
                            'entrada_id'       => $entradaId,
                            'pedido_compra_id' => null,
                            'produto_id'       => $pid,
                            'qtd_pedido'       => null,
                            'qtd'              => $row['qtd_total'],
                            'valor_unit'       => $row['valor_unit'],
                            'valor_total'      => $valorTotalToSave,
                            'id_deposito'      => $row['id_deposito'],
                            'id_galpao'        => $row['id_galpao'],
                            'id_local'         => $row['id_local'],
                            'qtd_nota_manual'  => $row['qtd_total'],
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);
                    }

                    // (2B) Lançamentos + saldos
                    for ($i = 0; $i < $n; $i++) {
                        $pid   = (int)$prodIds[$i];
                        $qtd   = $toNum($qtds[$i] ?? 0) ?? 0.0;
                        if ($qtd <= 0) continue;

                        $depId = (int)($deps[$i]  ?? 0);
                        $galId = (int)($galps[$i] ?? 0);
                        $locId = (int)($locs[$i]  ?? 0);
                        $this->assertEnderecoEntrada($depId, $galId, $locId, $i + 1);

                        $valorUnit  = $toNum($vlUnit[$i]  ?? null);
                        $valorTotal = $toNum($vlTotalA[$i] ?? null);
                        if ($valorTotal === null && $valorUnit !== null) {
                            $valorTotal = round($qtd * $valorUnit, 2);
                        }

                        DB::table('lancamento_estoque_nv')->insert([
                            'produto_id'     => $pid,
                            'qtd'            => $qtd,
                            'tipo'           => 'E',
                            'deposito_id'    => $depId,
                            'galpao_id'      => $galId,
                            'local_id'       => $locId,
                            'id_pedido'      => null,
                            'obc_lanc'       => 'entrada manual sem pedido',
                            'data_movimento' => now()->toDateString(),
                            'valor_unit'     => $valorUnit,
                            'valor_total'    => $valorTotal,
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ]);

                        $this->upsertSaldoEntrada($pid, $depId, $galId, $locId, +$qtd);
                    }

                    // (3) Já sai aprovado
                    DB::table('entrada_mercadoria')
                        ->where('id', $entradaId)
                        ->update([
                            'status_aprovacao' => 'aprovado',
                            'aprovado_em'      => now(),
                            'updated_at'       => now(),
                        ]);

                    return $entradaId;
                });

                return response()->json([
                    'ok'      => true,
                    'id'      => $entradaId,
                    'message' => 'Entrada manual (sem pedido) salva, lançada no estoque e aprovada.',
                ]);
            }

            // ===================== FLUXO: MANUAL COM PEDIDO =====================
            if ($modo === 'manual') {
                $entradaId = DB::transaction(function () use ($request, $toNum, $normalizeFornecedor) {

                    // fornecedor do request (ou do pedido). Se nenhum, fica NULL.
                    $fornecedorId = $normalizeFornecedor($request->input('fornecedor_id'));
                    if ($fornecedorId === null) {
                        $fornecedorId = DB::table('pedido_compra')
                            ->where('id', $request->pedido_compra_id)
                            ->value('id_fornecedor');
                        $fornecedorId = $normalizeFornecedor($fornecedorId);
                    }

                    $entradaId = DB::table('entrada_mercadoria')->insertGetId([
                        'pedido_compra_id'   => $request->pedido_compra_id,
                        'fornecedor_id'      => $fornecedorId, // pode ser null
                        'modo_inclusao'      => 'manual',
                        'status_conferencia' => $request->status_conferencia,
                        'numero_nfe'         => $request->numero_nota,
                        'data_entrada'       => now(),
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);

                    // ... (restante do seu código deste fluxo permanece igual)
                    // [mesmo que você já tinha, sem mudanças de regra]

                    // ------- INÍCIO do trecho original dos itens -------
                    $it      = $request->input('itens', []);
                    $prodIds = $it['produto_id']        ?? [];
                    $qtdPed  = $it['qtd_pedido']        ?? [];
                    $qtds    = $it['qtd']               ?? [];
                    $vlUnit  = $it['valor_unit']        ?? [];
                    $lotes   = $it['lote']              ?? [];
                    $series  = $it['serie']             ?? [];
                    $deps    = $it['deposito_id']       ?? [];
                    $galpoes = $it['galpao_id']         ?? [];
                    $locais  = $it['local_id']          ?? [];

                    $resumoLanc = $request->input('resumo.qtd_lancar', []); // [produto_id => qtd]

                    $agg  = [];
                    $rows = [];
                    $n = count($prodIds);

                    for ($i = 0; $i < $n; $i++) {
                        $pid = (int)$prodIds[$i];

                        $qtdLinha      = $toNum($qtds[$i]   ?? 0) ?? 0.0;
                        $qtdPedLinha   = $toNum($qtdPed[$i] ?? 0) ?? 0.0;
                        $valor         = $toNum($vlUnit[$i] ?? null);
                        $depId         = isset($deps[$i])    ? (int)$deps[$i]    : null;
                        $galId         = isset($galpoes[$i]) ? (int)$galpoes[$i] : null;
                        $locId         = isset($locais[$i])  ? (int)$locais[$i]  : null;

                        if (!isset($agg[$pid])) {
                            $agg[$pid] = [
                                'qtd_total'        => 0.0,
                                'qtd_pedido_total' => 0.0,
                                'valor_unit'       => null,
                                'id_deposito'      => $depId,
                                'id_galpao'        => $galId,
                                'id_local'         => $locId,
                                'qtd_nota_manual'  => $toNum($resumoLanc[$pid] ?? null),
                            ];
                        }

                        $agg[$pid]['qtd_total']        += $qtdLinha;
                        $agg[$pid]['qtd_pedido_total'] += $qtdPedLinha;

                        if ($valor !== null)  $agg[$pid]['valor_unit']  = $valor;
                        if ($depId !== null)  $agg[$pid]['id_deposito'] = $depId;
                        if ($galId !== null)  $agg[$pid]['id_galpao']   = $galId;
                        if ($locId !== null)  $agg[$pid]['id_local']     = $locId;

                        $rows[] = [
                            'produto_id'   => $pid,
                            'qtd'          => $qtdLinha,
                            'lote'         => trim((string)($lotes[$i]  ?? '')),
                            'numero_serie' => trim((string)($series[$i] ?? '')),
                        ];
                    }

                    foreach ($agg as $pid => $row) {
                        DB::table('entrada_mercadoria_itens')->insert([
                            'entrada_id'       => $entradaId,
                            'pedido_compra_id' => $request->pedido_compra_id,
                            'produto_id'       => $pid,
                            'qtd_pedido'       => $row['qtd_pedido_total'],
                            'qtd'              => $row['qtd_total'],
                            'valor_unit'       => $row['valor_unit'],
                            'id_deposito'      => $row['id_deposito'],
                            'id_galpao'        => $row['id_galpao'],
                            'id_local'         => $row['id_local'],
                            'qtd_nota_manual'  => $row['qtd_nota_manual'],
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);
                    }

                    foreach ($rows as $r) {
                        if ($r['lote'] === '' && $r['numero_serie'] === '') continue;

                        DB::table('produto_lotes')->insert([
                            'produto_id'      => $r['produto_id'],
                            'pedido_id'       => $request->pedido_compra_id,
                            'entrada_item_id' => null,
                            'lote'            => ($r['lote'] !== ''  ? $r['lote']  : null),
                            'numero_serie'    => ($r['numero_serie'] !== '' ? $r['numero_serie'] : null),
                            'quantidade'      => ($r['qtd'] > 0 ? $r['qtd'] : 1),
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ]);
                    }

                    return $entradaId;
                });

                return response()->json([
                    'ok'      => true,
                    'id'      => $entradaId,
                    'message' => 'Entrada (com pedido) salva. Lance o estoque na aprovação.',
                ]);
            }

            // ===================== FLUXO: XML (placeholder) =====================
            return back()->with('ok', 'Importação de XML em desenvolvimento.');
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Falha ao salvar a entrada.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    // app/Http/Controllers/EntradaMercadoriaController.php

    public function itensEntrada(int $id)
    {
        // Cabeçalho da entrada
        $entrada = DB::table('entrada_mercadoria as e')
            ->leftJoin('fornecedor as f', 'f.id', '=', 'e.fornecedor_id')
            ->leftJoin('pedido_compra as pc', 'pc.id', '=', 'e.pedido_compra_id')
            ->select(
                'e.id',
                'e.numero_nfe',
                'e.status_conferencia',
                'e.data_entrada',
                'e.qtd_nota_manual',
                'pc.id as pedido_compra_id',
                'f.nome as fornecedor'
            )
            ->where('e.id', $id)->first();

        if (!$entrada) {
            return response()->json(['ok' => false, 'message' => 'Entrada não encontrada'], 404);
        }

        // Itens detalhados
        $itens = DB::table('entrada_mercadoria_itens as i')
            ->leftJoin('produtos as p', 'p.id', '=', 'i.produto_id')
            ->leftJoin('ncm as n', 'n.id', '=', 'i.ncm_id')                          // se existir a tabela ncm
            ->leftJoin('depositos as d', 'd.id', '=', 'i.id_deposito')
            ->leftJoin('galpoes as g', 'g.id', '=', 'i.id_galpao')
            ->leftJoin('locais  as l', 'l.id', '=', 'i.id_local')
            ->select(
                'i.id',
                'i.produto_id',
                DB::raw('COALESCE(p.nome_descricao,p.apelido,p.sku,"") as produto'),
                'i.qtd_pedido',
                'i.qtd',
                'i.valor_unit',
                DB::raw('(COALESCE(i.qtd,0) * COALESCE(i.valor_unit,0)) as valor_total'),
                'i.lote',
                'i.numero_serie as serie',
                'i.ncm_id',
                'n.codigo as ncm_codigo',     // ajuste nome se diferente
                'd.nome as deposito',
                'g.nome as galpao',
                DB::raw('COALESCE(l.local,"") as local')
            )
            ->where('i.entrada_id', $id)
            ->orderBy('i.id')
            ->get();

        // Totais
        $totais = [
            'linhas'      => $itens->count(),
            'qtd'         => (float) $itens->sum('qtd'),
            'valor_total' => (float) $itens->sum(fn($r) => (float)$r->valor_total),
        ];

        return response()->json([
            'ok'      => true,
            'entrada' => $entrada,
            'itens'   => $itens,
            'totais'  => $totais,
        ]);
    }
}
