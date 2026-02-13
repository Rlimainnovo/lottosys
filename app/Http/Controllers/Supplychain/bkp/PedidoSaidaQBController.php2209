<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;



class PedidoSaidaQBController extends Controller
{
    /* ========================= Helpers ========================= */

    // dinheiro vindo "1.234,56" -> 1234.56
    private function parseMoneyBR(?string $v): ?float
    {
        if ($v === null || $v === '') return null;
        $v = str_replace(['.', ' '], '', $v);
        $v = str_replace(',', '.', $v);
        return is_numeric($v) ? (float)$v : null;
    }

    // data vinda "dd/mm/yyyy hh:mm" -> "Y-m-d H:i:s"
    private function parseDateBR(?string $s): ?string
    {
        if (!$s) return null;
        $s = trim($s);
        // tenta dd/mm/yyyy HH:ii[:ss]
        $fmt = \DateTime::createFromFormat('d/m/Y H:i:s', $s)
            ?: \DateTime::createFromFormat('d/m/Y H:i', $s)
            ?: \DateTime::createFromFormat('Y-m-d H:i:s', $s)
            ?: \DateTime::createFromFormat('Y-m-d\TH:i', $s);
        return $fmt ? $fmt->format('Y-m-d H:i:s') : null;
    }

    private function validaPedido(Request $req): array
    {
        $val = Validator::make($req->all(), [
            'id_deposito'          => 'nullable|integer',
            'id_pdv'               => 'nullable|integer',
            'id_transportadora'    => 'nullable|integer',
            'tipo_op'              => 'nullable|string|max:100',
            'frete'                => 'nullable|string|max:100',
            'dt_pedido_saida'      => 'nullable|string|max:50',
            'valor_total_produtos' => 'nullable',
            'valor_total_tributos' => 'nullable',
            'valor_total_pedido'   => 'nullable',
            'itens'                => 'required|array|min:1',
            'itens.*.det_id_produtos' => 'required|integer',
            'itens.*.det_quantidade'  => 'required|numeric|min:0.001',
            'itens.*.det_vlr_uni'     => 'nullable',
        ])->validate();

        // normaliza monetários e data
        $val['valor_total_produtos'] = $this->parseMoneyBR($req->input('valor_total_produtos'));
        $val['valor_total_tributos'] = $this->parseMoneyBR($req->input('valor_total_tributos'));
        $val['valor_total_pedido']   = $this->parseMoneyBR($req->input('valor_total_pedido'));
        $val['dt_pedido_saida']      = $this->parseDateBR($req->input('dt_pedido_saida'));

        foreach ($val['itens'] as &$i) {
            $i['det_vlr_uni'] = $this->parseMoneyBR($i['det_vlr_uni'] ?? null);
            $i['det_valor_tot_prod'] = ($i['det_vlr_uni'] ?? 0) * (float)$i['det_quantidade'];
        }

        return $val;
    }

    /* ========================= Views ========================= */

    public function index()
    {
        //dd('teste');
        return view('supplychain.movimentacao.pedido_saida.index_pedidoSaida');
    }

    // App/Http/Controllers/Supplychain/PedidoSaidaQBController.php

    public function detalhes(Request $req)
    {
        // mapa das abas -> rótulo textual (para compatibilidade)
        $map = [
            1 => 'Em Aberto',
            2 => 'Aprovado',
            3 => 'Produção',
            4 => 'Produtos Acabados',
            5 => 'Faturado',
            6 => 'Logística',
            7 => 'Entregue',
            8 => 'Cancelado',
        ];

        $dataId = (int) $req->input('dataId', 0);

        $q = DB::table('pedido_detalhe_saida as d')
            ->join('pedido_saida as p', 'p.id', '=', 'd.det_id_pedido')
            ->leftJoin('produtos as prod', 'prod.id', '=', 'd.det_id_produtos')
            ->selectRaw("
            p.id                                        as ped_id_saida,
            COALESCE(prod.sku, '')                      as sku,
            COALESCE(prod.nome_descricao, '')           as terminal_nome,
            NULL                                        as solicitante,
            p.id_centro_custo                           as id_centro_custo,
            d.det_vlr_uni                               as valor_unidade,
            d.det_quantidade                            as quantidade_do_pedido,
            d.det_valor_tot_prod                        as valor_total_produtos,
            prod.ncm_id                                 as ncm,
            0                                           as total_tributos,
            COALESCE(p.valor_total_pedido, 0)           as total_pedido,

            -- NORMALIZA status: aceita numérico ('1'..'8') ou texto
            CASE
                WHEN p.status REGEXP '^[0-9]+$'              THEN CAST(p.status AS UNSIGNED)
                WHEN p.status = 'Em Aberto'                  THEN 1
                WHEN p.status = 'Aprovado'                   THEN 2
                WHEN p.status IN ('Produção','Producao')     THEN 3
                WHEN p.status = 'Produtos Acabados'          THEN 4
                WHEN p.status = 'Faturado'                   THEN 5
                WHEN p.status IN ('Logística','Logistica')   THEN 6
                WHEN p.status = 'Entregue'                   THEN 7
                WHEN p.status = 'Cancelado'                  THEN 8
                ELSE 0
            END                                             as ped_status,

            -- útil pra depurar no front (pode remover depois)
            p.status                                       as status_raw
        ");

        // Filtro da aba: aceita tanto numérico quanto texto
        if ($dataId > 0) {
            $q->where(function ($w) use ($dataId, $map) {
                $w->where('p.status', (string)$dataId);              // numérico no banco
                if (isset($map[$dataId])) {
                    $w->orWhere('p.status', $map[$dataId]);          // texto no banco
                }
            });
        }

        $rows = $q->orderBy('p.id', 'asc')->get();

        return response()->json(['pedidos_saida' => $rows]);
    }

    public function create()
    {
        // dados que sua view de cadastro usa
        $fornecedores_prod   = DB::table('fornecedor')->where('status', 1)->get();
        $clientes       = DB::table('dados_cadastrais_pdv')->get();
        $transportadora = DB::table('fornecedor')->where('atua_transp', 'sim')->get();
        $depositos      = DB::table('depositos')->get();
        $cc_agrupado    = DB::table('centro_custo')->where('status', 1)->get();

        // número “novo” do pedido (id + 1)
        $saida = (int) DB::table('pedido_saida')->max('id');
        $saida = $saida ? $saida + 1 : 1;

        // produtos da tabela "produtos" (alias pros campos que a blade usa)
        $produtos = DB::table('terminals as t')
            ->join('produtos as p', 'p.sku', '=', 't.sku')   // INNER JOIN pelo SKU
            ->select([
                'p.id',
                'p.sku',
                DB::raw('p.nome_descricao as nome'),
                DB::raw('p.u_com as unidade_descricao'),
                'p.preco',
                'p.ncm_id',
            ])
            ->orderBy('p.nome_descricao')
            ->get();

        // use a SUA blade de cadastro
        return view(
            'supplychain.movimentacao.pedido_saida.cad_pedidosSaida',
            compact('saida', 'clientes', 'depositos', 'produtos', 'fornecedores_prod', 'transportadora', 'cc_agrupado')
        );
    }

    /**
     * Endpoint que o JS chama para preencher SKU, unidade, preço e NCM do produto escolhido.
     * No JS já mandamos "id_produto".
     */
    public function detalhes_produtos(Request $req)
    {
        $produtoId  = $req->input('id_produto') ?: $req->input('item_produto'); // compatível com legado
        $terminalId = $req->input('terminal_id') ?: $req->input('id_terminal');
        $sku        = $req->input('sku');

        if (!$produtoId && !$terminalId && !$sku) {
            return response()->json(['ok' => false, 'message' => 'Parâmetro ausente.'], 400);
        }

        $q = DB::table('terminals as t')                     // base: terminals
            ->join('produtos as p', 'p.sku', '=', 't.sku')   // relaciona por SKU
            ->leftJoin('ncm as n', 'n.id', '=', 'p.ncm_id')
            ->select([
                'p.id',
                'p.sku',
                DB::raw('p.u_com as unidade_descricao'),
                'p.preco',
                DB::raw('COALESCE(n.codigo, "") as ncm'),
            ]);

        if ($terminalId) {
            $q->where('t.id', $terminalId);
        } elseif ($produtoId) {
            $q->where('p.id', $produtoId);
        } else { // pelo sku
            $q->where('p.sku', $sku);
        }

        $row = $q->first();

        return response()->json($row ?: (object)[]);
    }

    public function verificarEstoque($id)
    {
        // (opcional) restringir por depósito do pedido
        $depId = DB::table('pedido_saida')->where('id', $id)->value('id_deposito');

        // 1) ESTOQUE FÍSICO (entradas - saídas)
        $lanc = DB::table('lancamento_estoque_nv')
            ->select(
                'produto_id',
                DB::raw("SUM(CASE WHEN tipo = 'E' THEN qtd WHEN tipo = 'S' THEN -qtd ELSE 0 END) AS qtd_fisica")
            )
            ->whereIn('tipo', ['E', 'S'])
            ->when($depId, fn($q) => $q->where('deposito_id', $depId))
            ->groupBy('produto_id');

        // 2) RESERVAS EM ABERTO
        $reservas = DB::table('reservas_estoque')
            ->select('id_produto', DB::raw('SUM(qtd_reservada) AS qtd_reservada'))
            ->where('status', 'reservado')
            ->when($depId, fn($q) => $q->where('id_deposito', $depId))
            ->groupBy('id_produto');

        // 3) RESERVADO NESTE PEDIDO
        $reservadoPedido = DB::table('reservas_estoque')
            ->where('id_pedido', $id)
            ->where('status', 'reservado')
            ->select('id_produto', DB::raw('SUM(qtd_reservada) AS reservado_pedido'))
            ->groupBy('id_produto');

        // 4) NECESSIDADES POR TERMINAL/COMPONENTE
        //    psi.det_id_produtos = ID do produto "terminal"
        $necessidades = DB::table('pedido_detalhe_saida AS psi')
            ->join('produtos AS prod_term', 'prod_term.id', '=', 'psi.det_id_produtos') // produto terminal
            ->join('terminals AS t', 't.sku', '=', 'prod_term.sku')                      // terminal por SKU
            ->join('terminal_component AS tci', 'tci.terminal_id', '=', 't.id')
            ->join('components AS comp', 'comp.id', '=', 'tci.component_id')
            ->join('produtos AS prod', 'prod.sku', '=', 'comp.sku')                      // produto do componente
            ->where('psi.det_id_pedido', $id)
            ->groupBy('t.id', 't.nome', 't.sku', 'comp.id', 'comp.nome', 'prod.id', 'prod.sku')
            ->select([
                't.id   AS terminal_id',
                't.nome AS terminal_nome',
                't.sku  AS terminal_sku',
                'comp.id   AS component_id',
                'comp.nome AS nome_componente',
                'prod.id   AS id_prod',
                'prod.sku  AS produto_sku', // <<< SKU do componente para o front
                DB::raw('SUM(tci.qtd * psi.det_quantidade) AS qtd_necessaria'),
            ]);

        // 5) BASE: necessidades + estoque + reservas
        $base = DB::query()
            ->fromSub($necessidades, 'R')
            ->leftJoinSub($lanc,     'L', fn($j) => $j->on('L.produto_id',  '=', 'R.id_prod'))
            ->leftJoinSub($reservas, 'V', fn($j) => $j->on('V.id_produto',  '=', 'R.id_prod'))
            ->leftJoinSub($reservadoPedido, 'RP', fn($j) => $j->on('RP.id_produto', '=', 'R.id_prod'))
            ->select([
                'R.terminal_id',
                'R.terminal_nome',
                'R.terminal_sku',
                'R.component_id',
                'R.nome_componente',
                'R.id_prod',
                'R.produto_sku', // <<< propaga o SKU do componente
                'R.qtd_necessaria',
                DB::raw('COALESCE(L.qtd_fisica,0) AS qtd_estoque'),
                DB::raw('(COALESCE(L.qtd_fisica,0) - COALESCE(V.qtd_reservada,0)) AS saldo_disponivel'),
                DB::raw('COALESCE(RP.reservado_pedido,0) AS reservado_pedido'),
                DB::raw("
                CASE WHEN (COALESCE(L.qtd_fisica,0) - COALESCE(V.qtd_reservada,0)) >= R.qtd_necessaria
                     THEN 'OK' ELSE 'Falta' END AS status_estoque
            "),
                DB::raw("GREATEST(R.qtd_necessaria - (COALESCE(L.qtd_fisica,0) - COALESCE(V.qtd_reservada,0)), 0) AS falta"),
                DB::raw("CASE WHEN COALESCE(RP.reservado_pedido,0) >= R.qtd_necessaria THEN 1 ELSE 0 END AS comp_reservado"),
            ]);

        // 6) FLAG por terminal
        $termFlag = DB::query()
            ->fromSub($base, 'B1')
            ->groupBy('B1.terminal_id')
            ->select([
                'B1.terminal_id',
                DB::raw("CASE WHEN COUNT(*)>0 AND SUM(B1.comp_reservado)=COUNT(*) THEN 1 ELSE 0 END AS terminal_reservado"),
            ]);

        // 7) RESULTADO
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
                'B.produto_sku',       // <<< aqui vai para o front
                'B.qtd_necessaria',
                'B.qtd_estoque',
                'B.saldo_disponivel',
                'B.reservado_pedido',
                'B.status_estoque',
                'B.falta',
                DB::raw('COALESCE(TF.terminal_reservado,0) AS terminal_reservado'),
            ])
            ->orderBy('B.terminal_nome')
            ->orderBy('B.nome_componente')
            ->get();

        return response()->json($componentes);
    }



    /* ========================= CRUD ========================= */

    public function store(Request $request)
    {
        // Helpers
        $toDec = function ($v) {
            if ($v === null || $v === '') return 0.0;
            if (is_numeric($v)) return (float)$v;
            $s = preg_replace('/[^\d\.\,\-]/', '', (string)$v);
            if (str_contains($s, ',')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            }
            return (float)$s;
        };
        $parseBRDate = function ($s) {
            if (!$s) return now();
            try {
                return Carbon::createFromFormat('d/m/Y H:i', $s);
            } catch (\Throwable $e) {
                try {
                    return Carbon::parse($s);
                } catch (\Throwable $e2) {
                    return now();
                }
            }
        };

        // Aceita JSON e form-data
        $data = $request->all();

        // Mapear aliases do front p/ nomes da tabela
        $data['numero_pedido']     = $data['numero_pedido']     ?? $data['saida_pedsaida']    ?? null; // input readonly do Blade
        $data['id_cliente']        = $data['id_cliente']        ?? null;                       // se quiser, pode mapear do PDV
        $data['id_fornecedor']     = $data['id_fornecedor']     ?? $data['ped_forn_prod']     ?? $data['forn_prod'] ?? null;
        $data['id_centro_custo']   = $data['id_centro_custo']   ?? $data['saida_ccagrupado']  ?? null;
        $data['id_deposito']       = $data['id_deposito']       ?? $data['depositos']         ?? null;
        $data['id_pdv']            = $data['id_pdv']            ?? $data['saida_pdv']         ?? null;
        $data['id_transportadora'] = $data['id_transportadora'] ?? $data['saida_transp']      ?? null;
        $data['dt_pedido_saida']   = $data['dt_pedido_saida']   ?? $data['saida_dtpedido']    ?? null;
        $data['tipo_op']           = $data['tipo_op']           ?? $data['saida_tpoperacao']  ?? null;
        $data['frete']             = $data['frete']             ?? $data['saida_frete']       ?? null;

        // Validação com nomes da tabela
        $v = Validator::make($data, [
            'numero_pedido'          => 'nullable|string|max:30',
            'id_cliente'             => 'nullable|integer',
            'id_fornecedor'          => 'nullable|integer',
            'id_centro_custo'        => 'nullable|integer',
            'id_deposito'            => 'nullable|integer',
            'id_pdv'                 => 'required|integer',
            'id_transportadora'      => 'nullable|integer',
            'dt_pedido_saida'        => 'nullable|string',
            'tipo_op'                => 'required|string',
            'frete'                  => 'nullable|string|in:FOB,CIF',
            'valor_total_tributos'   => 'nullable',
            'valor_total_produtos'   => 'nullable',
            'valor_total_pedido'     => 'nullable',

            'itens'                        => 'required|array|min:1',
            'itens.*.det_id_produtos'      => 'required|integer',
            'itens.*.det_quantidade'       => 'required',
            'itens.*.det_vlr_uni'          => 'required',

            // opcionais (se vierem no payload)
            'itens.*.det_valor_tot_tributos' => 'nullable',
            'itens.*.det_ipi_aliq'           => 'nullable',
            'itens.*.det_ipi'                => 'nullable',
            'itens.*.det_pis_aliq'           => 'nullable',
            'itens.*.det_pis'                => 'nullable',
            'itens.*.det_icms_aliq'          => 'nullable',
            'itens.*.det_icms'               => 'nullable',
            'itens.*.det_cofins_aliq'        => 'nullable',
            'itens.*.det_cofins'             => 'nullable',
        ], [
            'id_pdv.required'  => 'Selecione o PDV.',
            'tipo_op.required' => 'Informe o tipo de operação.',
            'itens.required'   => 'Informe ao menos 1 item.',
            'itens.min'        => 'Informe ao menos 1 item.',
        ]);

        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => 'Dados inválidos.', 'errors' => $v->errors()], 422);
        }

        // Normalizações
        $dtPedido      = $parseBRDate($data['dt_pedido_saida'])->format('Y-m-d H:i:s');
        $totalProdutos = $toDec($data['valor_total_produtos'] ?? 0);
        $totalTributos = $toDec($data['valor_total_tributos'] ?? 0);
        $totalPedido   = $toDec($data['valor_total_pedido'] ?? 0);

        DB::beginTransaction();
        try {
            // Cabeçalho: NOME DE COLUNA IGUAIS À TABELA
            $pedidoId = DB::table('pedido_saida')->insertGetId([
                'numero_pedido'        => $data['numero_pedido'],        // VARCHAR(30) único (se enviado)
                'id_cliente'           => $data['id_cliente'],           // pode ficar null
                'id_fornecedor'        => $data['id_fornecedor'],        // legado
                'id_centro_custo'      => $data['id_centro_custo'],
                'id_deposito'          => $data['id_deposito'],
                'id_pdv'               => $data['id_pdv'],
                'id_transportadora'    => $data['id_transportadora'],
                'dt_pedido_saida'      => $dtPedido,                     // DATETIME
                'tipo_op'              => $data['tipo_op'],
                'frete'                => $data['frete'],
                'valor_total_tributos' => round($totalTributos, 2),
                'valor_total_produtos' => round($totalProdutos, 2),
                'valor_total_pedido'   => round($totalPedido ?: ($totalProdutos + $totalTributos), 2),
                'status'               => '1',                            // VARCHAR(50): mantém "1" como no legado
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            // Itens: NOME DE COLUNA IGUAIS À TABELA
            $rows = [];
            foreach (($data['itens'] ?? []) as $it) {
                $idProd   = (int)($it['det_id_produtos'] ?? 0);
                $qtd      = $toDec($it['det_quantidade'] ?? 0);
                $vlrUni   = $toDec($it['det_vlr_uni'] ?? 0);

                if ($idProd <= 0 || $qtd <= 0) continue;

                $rows[] = [
                    'det_id_produtos'        => $idProd,
                    'det_id_pedido'          => $pedidoId,
                    'det_quantidade'         => round($qtd, 3),                        // DECIMAL(12,3)
                    'det_vlr_uni'            => round($vlrUni, 2),                     // DECIMAL(12,2)
                    'det_valor_tot_prod'     => round($qtd * $vlrUni, 2),              // DECIMAL(12,2)
                    'det_valor_tot_tributos' => isset($it['det_valor_tot_tributos']) ? round($toDec($it['det_valor_tot_tributos']), 2) : null,

                    'det_ipi_aliq'           => isset($it['det_ipi_aliq'])    ? round($toDec($it['det_ipi_aliq']), 2)    : null,
                    'det_ipi'                => isset($it['det_ipi'])         ? round($toDec($it['det_ipi']), 2)         : null,
                    'det_pis_aliq'           => isset($it['det_pis_aliq'])    ? round($toDec($it['det_pis_aliq']), 2)    : null,
                    'det_pis'                => isset($it['det_pis'])         ? round($toDec($it['det_pis']), 2)         : null,
                    'det_icms_aliq'          => isset($it['det_icms_aliq'])   ? round($toDec($it['det_icms_aliq']), 2)   : null,
                    'det_icms'               => isset($it['det_icms'])        ? round($toDec($it['det_icms']), 2)        : null,
                    'det_cofins_aliq'        => isset($it['det_cofins_aliq']) ? round($toDec($it['det_cofins_aliq']), 2) : null,
                    'det_cofins'             => isset($it['det_cofins'])      ? round($toDec($it['det_cofins']), 2)      : null,

                    'status'                 => 0, // TINYINT UNSIGNED (0=Pendente)
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ];
            }

            if (empty($rows)) throw new \RuntimeException('Nenhum item válido para inserir.');

            DB::table('pedido_detalhe_saida')->insert($rows);

            DB::commit();
            return response()->json(['ok' => true, 'pedido_id' => $pedidoId, 'message' => 'Pedido criado com sucesso.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erro ao criar pedido de saída', ['err' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
            return response()->json(['ok' => false, 'message' => 'Falha ao incluir o pedido.'], 500);
        }
    }

    public function update(Request $req, int $id)
    {
        $v = $this->validaPedido($req);

        try {
            return DB::transaction(function () use ($id, $v) {
                $ped = DB::table('pedido_saida')->where('id', $id)->first();
                abort_unless($ped, 404);

                // só permite editar quando Em Aberto
                if (($ped->status ?? '') !== 'Em Aberto') {
                    abort(422, 'Somente pedidos "Em Aberto" podem ser editados.');
                }

                DB::table('pedido_saida')->where('id', $id)->update([
                    'id_deposito'          => $v['id_deposito'] ?? null,
                    'id_pdv'               => $v['id_pdv'] ?? null,
                    'id_transportadora'    => $v['id_transportadora'] ?? null,
                    'dt_pedido_saida'      => $v['dt_pedido_saida'],
                    'tipo_op'              => $v['tipo_op'] ?? null,
                    'frete'                => $v['frete'] ?? null,
                    'valor_total_produtos' => $v['valor_total_produtos'],
                    'valor_total_tributos' => $v['valor_total_tributos'],
                    'valor_total_pedido'   => $v['valor_total_pedido'],
                    'updated_at'           => now(),
                ]);

                // estratégia simples: apaga e recria itens
                DB::table('pedido_detalhe_saida')->where('det_id_pedido', $id)->delete();

                foreach ($v['itens'] as $i) {
                    DB::table('pedido_detalhe_saida')->insert([
                        'det_id_pedido'      => $id,
                        'det_id_produtos'    => $i['det_id_produtos'],
                        'det_quantidade'     => $i['det_quantidade'],
                        'det_vlr_uni'        => $i['det_vlr_uni'],
                        'det_valor_tot_prod' => $i['det_valor_tot_prod'],
                        'status'             => 0,
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ]);
                }

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(int $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $ped = DB::table('pedido_saida')->where('id', $id)->first();
                abort_unless($ped, 404);

                // Não permitir deletar se já reservado
                if (in_array($ped->status, ['Aprovado', 'Faturado', 'Entregue'])) {
                    abort(422, 'Pedido já processado; cancele ao invés de excluir.');
                }

                DB::table('pedido_detalhe_saida')->where('det_id_pedido', $id)->delete();
                DB::table('pedido_saida')->where('id', $id)->delete();

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /* ========================= Fluxo: Aprovar / Cancelar ========================= */

    // Aprova = cria reservas_estoque e marca itens como Reservado (2); pedido -> Aprovado
    public function aprovar(int $id, Request $req)
    {
        try {
            return DB::transaction(function () use ($id) {
                $ped = DB::table('pedido_saida')->where('id', $id)->lockForUpdate()->first();
                abort_unless($ped, 404);

                if (($ped->status ?? '') !== 'Em Aberto') {
                    abort(422, 'Somente pedidos "Em Aberto" podem ser aprovados.');
                }

                $itens = DB::table('pedido_detalhe_saida')
                    ->where('det_id_pedido', $id)
                    ->get();

                if ($itens->isEmpty()) abort(422, 'Pedido sem itens.');

                foreach ($itens as $i) {
                    // cria reserva
                    DB::table('reservas_estoque')->insert([
                        'id_produto'    => $i->det_id_produtos,
                        'qtd_reservada' => $i->det_quantidade,
                        'status'        => 'reservado',
                        'id_pedido'     => $id,
                        'id_deposito'   => $ped->id_deposito,  // se houver
                        'local_id'      => null,                // ajuste se já tiver o local
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);

                    // item -> reservado (2)
                    DB::table('pedido_detalhe_saida')
                        ->where('id', $i->id)
                        ->update(['status' => 2, 'updated_at' => now()]);
                }

                DB::table('pedido_saida')->where('id', $id)->update([
                    'status' => 'Aprovado',
                    'updated_at' => now(),
                ]);

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Cancelar = marca reservas como canceladas e pedido como Cancelado; itens -> 0 (pendente)
    public function cancelar(int $id, Request $req)
    {
        try {
            return DB::transaction(function () use ($id) {
                $ped = DB::table('pedido_saida')->where('id', $id)->lockForUpdate()->first();
                abort_unless($ped, 404);

                if (!in_array($ped->status, ['Em Aberto', 'Aprovado'])) {
                    abort(422, 'Somente pedidos Em Aberto/Aprovado podem ser cancelados.');
                }

                // reservas -> cancelado
                DB::table('reservas_estoque')
                    ->where('id_pedido', $id)
                    ->where('status', 'reservado')
                    ->update([
                        'status' => 'cancelado',
                        'updated_at' => now(),
                    ]);

                // itens -> pendente
                DB::table('pedido_detalhe_saida')
                    ->where('det_id_pedido', $id)
                    ->update(['status' => 0, 'updated_at' => now()]);

                // pedido
                DB::table('pedido_saida')->where('id', $id)->update([
                    'status' => 'Cancelado',
                    'updated_at' => now(),
                ]);

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
