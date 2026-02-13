<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Carbon\Carbon;

class PedidoCompraController extends Controller
{
    // app/Http/Controllers/SupplyChain/PedidoCompraController.php

    public function index(Request $request)
    {
        $pedidos = DB::table('pedido_compra as p')
            ->leftJoin('fornecedor as f', 'f.id', '=', 'p.id_fornecedor')
            ->select([
                'p.id as ped_id',
                'p.dt_pedido_compra as ped_data',
                'p.status as ped_status',
                'p.valor_total_produtos',
                'p.valor_total_tributos',
                'p.valor_total_pedido',
                DB::raw("COALESCE(f.nome, '') as fornecedor_nome"),
            ])
            ->orderByDesc('p.id')
            ->get();

        return view(
            'supplychain.movimentacao.pedido_compra.index_pedidoCompra',
            compact('pedidos')
        );
    }

    public function create()
    {
        $fornecedores = DB::table('fornecedor')
            ->where('status', 1)
            ->orderBy('nome')
            ->get();

        $produtos = DB::table('produtos')
            ->orderBy('nome_descricao')
            ->get();

        $cc_agrupado = DB::table('centro_custo')
            ->where('status', 1)
            ->orderBy('codigo')
            ->get();

        $lastPedido = DB::table('pedido_compra')
            ->orderBy('id', 'desc')
            ->first();

        $novo_pedido = $lastPedido ? $lastPedido->id + 1 : 1;

        $depositos = DB::table('depositos')
            ->orderBy('nome')
            ->get();

        return view('supplychain.movimentacao.pedido_compra.cad_pedidosCompra', [
            'depositos'         => $depositos,
            'produtos'          => $produtos,
            'fornecedores_prod' => $fornecedores,
            'cc_agrupado'       => $cc_agrupado,
            'venda'             => $novo_pedido,
        ]);
    }


    private function mapStatus(?string $status): ?int
    {
        if (!$status) return null;

        $map = [
            'Aberto'   => 1,
            'Aprovado' => 2,
            'Parcial'  => 3, // seu "Pendente" nas abas
            'Cancelado' => 4,
            // adicione conforme precisar…
        ];

        return $map[$status] ?? null;
    }

    public function detalhes($id)
    {
        if (!$id) {
            return response()->json(['message' => 'ID do produto é obrigatório'], 422);
        }

        $p = DB::table('produtos as pr')
            ->leftJoin('ncm as n', 'n.id', '=', 'pr.ncm_id')
            ->where('pr.id', $id)
            ->select([
                'pr.id',
                'pr.sku',
                'pr.preco',
                'pr.u_com',
                'pr.u_trib',
                'pr.cest',
                'pr.icms',
                'pr.ipi',
                'pr.pis',
                'pr.cofins',
                'pr.icms_st',
                'pr.pisco_monofasico',
                'pr.ncm_id',
                DB::raw('COALESCE(n.codigo, pr.ncm_id) as ncm_codigo') // ajuste a coluna da tabela ncm se for diferente
            ])
            ->first();

        if (!$p) {
            return response()->json(['message' => 'Produto não encontrado'], 404);
        }

        // Unidade exibida
        $unidade = $p->u_com ?: ($p->u_trib ?: '');

        // Normaliza pisco_monofasico para "sim"/"nao"
        $pisco = $p->pisco_monofasico;
        $pisco = $pisco ? strtolower(trim($pisco)) : '';
        $pisco = ($pisco && $pisco !== 'nao' && $pisco !== 'não' && $pisco !== '0' && $pisco !== 'no') ? 'sim' : 'nao';

        return response()->json([
            'sku'               => $p->sku,
            'unidade_descricao' => $unidade,
            'preco'             => $p->preco,          // decimal -> o JS já troca ponto por vírgula
            'ncm'               => $p->ncm_codigo,     // código do NCM (ou o id se não houver código)
            'cest'              => $p->cest,
            'icms'              => $p->icms,
            'ipi'               => $p->ipi,
            'pis'               => $p->pis,
            'cofins'            => $p->cofins,
            'icms_st'           => $p->icms_st,
            'pisco_monofasico'  => $pisco,
        ]);
    }

    public function store(Request $request)
    {
        // 1) helpers de conversão
        $brToDecimal = function ($v) {
            if ($v === null || $v === '') return null;
            return (float) str_replace(',', '.', str_replace('.', '', $v));
        };

        $parsePtBrDateTime = function (?string $v) {
            if (!$v) return now()->format('Y-m-d H:i:s');
            // tenta d-m-Y H:i (ex.: 17-09-2025 12:09)
            try {
                return Carbon::createFromFormat('d-m-Y H:i', $v)->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                // fallback: tenta d/m/Y H:i
                try {
                    return Carbon::createFromFormat('d/m/Y H:i', $v)->format('Y-m-d H:i:s');
                } catch (\Throwable $e2) {
                    return now()->format('Y-m-d H:i:s');
                }
            }
        };

        // 2) validações básicas
        $request->validate([
            'forn_prod'        => 'required|integer',
            'ccagrupado'       => 'required|integer',
            'depositos'        => 'required|integer',
            'tipo_compra'      => 'required|string',
            'frete_ped_compra' => 'required|string',
            'produtos'         => 'required|string', // JSON
        ]);

        $produtos = json_decode($request->input('produtos'), true);
        if (!is_array($produtos) || count($produtos) === 0) {
            return response()->json(['ok' => false, 'message' => 'Nenhum item informado.'], 422);
        }

        try {
            $pedidoId = DB::transaction(function () use ($request, $produtos, $brToDecimal, $parsePtBrDateTime) {
                // normaliza data e totais
                $dtPedido     = $parsePtBrDateTime($request->input('dt_ped_compra'));
                $totProdutos  = $brToDecimal($request->input('validationTotalProds'));
                $totPedido    = $brToDecimal($request->input('validationTotalVenda'));
                $totTributos  = $brToDecimal($request->input('validationimp'));

                // cabeçalho
                $pedidoId = DB::table('pedido_compra')->insertGetId([
                    'id_fornecedor'        => (int) $request->input('forn_prod'),
                    'id_centro_custo'      => (int) $request->input('ccagrupado'),
                    'id_deposito'          => (int) $request->input('depositos'),
                    'dt_pedido_compra'     => $dtPedido,                     // <-- ISO
                    'tipo_compra'          => $request->input('tipo_compra'),
                    'cond_pag'             => $request->input('cond_ped_compra'),
                    'frete'                => $request->input('frete_ped_compra'),
                    'prazo_entrega'        => $request->input('prazo_ped_compra'),
                    'n_itens'              => (string) ($request->input('validationNitens') ?? '0'),
                    'soma_qtdes'           => (string) ($request->input('validationSomaQtdes') ?? '0'),
                    // se as colunas forem DECIMAL no banco, pode enviar diretamente como número:
                    'valor_total_produtos' => $totProdutos,
                    'valor_total_pedido'   => $totPedido,
                    'valor_total_tributos' => $totTributos,
                    'status'               => '1',
                ]);

                // itens
                foreach ($produtos as $i => $it) {
                    $idProduto = (int) ($it['idProduto'] ?? 0);
                    if ($idProduto <= 0) {
                        throw new \RuntimeException("Item #{$i}: produto inválido.");
                    }

                    DB::table('pedido_detalhe_compra')->insert([
                        'det_id_produtos'        => $idProduto,
                        'det_id_pedido'          => $pedidoId,
                        'det_quantidade'         => (int) ($it['qtd'] ?? 0),
                        'det_vlr_uni'            => $brToDecimal($it['vlr_uni'] ?? null),
                        'det_valor_tot_prod'     => $brToDecimal($it['total'] ?? null),
                        'det_valor_tot_tributos' => $brToDecimal($it['tributosprod'] ?? null),
                        'det_ipi_perc'           => $brToDecimal($it['ipi_perc'] ?? null),
                        'det_ipi_vlr'            => $brToDecimal($it['ipi_vlr'] ?? null),
                        'det_pis_vlr'            => $brToDecimal($it['pis_prod'] ?? null),
                        'det_pis_perc'           => $brToDecimal($it['pis_prod_percent'] ?? null),
                        'det_icms_perc'          => $brToDecimal($it['icms_perc'] ?? null),
                        'det_icms_vlr'           => $brToDecimal($it['icms_vlr'] ?? null),
                        'det_cofins_perc'        => $brToDecimal($it['cofins_prod_percent'] ?? null),
                        'det_cofins_vlr'         => $brToDecimal($it['cofins_prod'] ?? null),
                    ]);
                }

                return $pedidoId;
            });

            return response()->json([
                'ok'      => true,
                'message' => 'Pedido salvo com sucesso',
                'id'      => $pedidoId,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erro ao salvar pedido de compra', [
                'ex'       => $e->getMessage(),
                'payload'  => $request->all(),
                'produtos' => $produtos ?? null,
            ]);

            return response()->json([
                'ok'      => false,
                'message' => 'Erro ao salvar o pedido: ' . $e->getMessage(),
            ], 500);
        }
    }
}
