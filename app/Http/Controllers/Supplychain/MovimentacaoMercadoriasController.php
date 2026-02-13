<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MovimentacaoMercadoriasController extends Controller
{
  /** Retorna o primeiro nome de coluna existente na tabela. */
  private function firstCol(string $table, array $candidates, string $fallback): string
  {
    foreach ($candidates as $c) {
      if (Schema::hasColumn($table, $c)) return $c;
    }
    return $fallback; // último recurso
  }

  /** COALESCE de possíveis códigos do produto (só usa colunas que existem). */
  private function skuExpr(): string
  {
    $cands = ['sku', 'ean', 'ean_trib', 'cod_forn_nota'];
    $parts = [];
    foreach ($cands as $c) if (Schema::hasColumn('produtos', $c)) $parts[] = "NULLIF(p.`{$c}`,'')";
    return empty($parts) ? 'p.id' : ('COALESCE(' . implode(', ', $parts) . ', p.id)');
  }
  private function prodNameExpr(): string
  {
    $parts = [];
    if (Schema::hasColumn('produtos', 'apelido'))        $parts[] = "NULLIF(p.`apelido`,'')";
    if (Schema::hasColumn('produtos', 'nome_descricao')) $parts[] = "NULLIF(p.`nome_descricao`,'')";
    return empty($parts) ? "CONCAT('Produto #', p.id)"
      : ('COALESCE(' . implode(', ', $parts) . ", CONCAT('Produto #', p.id))");
  }

  public function index(Request $request)
  {

    // filtros default (últimos 30 dias)
    $defaults = [
      'de'        => now()->subDays(30)->format('Y-m-d'),
      'ate'       => now()->format('Y-m-d'),
      'tipo'      => null,         // 'E' ou 'S'
      'produto'   => null,         // id_produto
      'deposito'  => null,
      'galpao'    => null,
      'local'     => null,
      'pedido'    => null,         // id_pedido
    ];

    return view('supplychain.relatorios.movimentacao_mercadorias', compact('defaults'));
  }

  /**
   * Retorna JSON para DataTables com filtros.
   */
  public function datatable(Request $request)
  {
    $table      = 'lancamento_estoque_nv';
    $hasDataMov = Schema::hasColumn($table, 'data_movimento');
    $dateExpr   = $hasDataMov ? "COALESCE(l.data_movimento, l.created_at)" : "l.created_at";

    // filtros
    $de       = $request->input('de');
    $ate      = $request->input('ate');
    // $tipo   = $request->input('tipo');   // <- não vamos usar filtro por tipo
    $produto  = (int) $request->input('produto');
    $sku      = trim((string) $request->input('sku'));
    $deposito = (int) $request->input('deposito');
    $galpao   = (int) $request->input('galpao');
    $local    = (int) $request->input('local');
    $pedido   = (int) $request->input('pedido');

    // exprs produto
    $skuExpr  = "COALESCE(NULLIF(p.sku,''), NULLIF(p.ean,''), NULLIF(p.ean_trib,''), NULLIF(p.cod_forn_nota,''), p.id)";
    $nameExpr = "COALESCE(NULLIF(p.apelido,''), NULLIF(p.nome_descricao,''), CONCAT('Produto #', p.id))";

    // status do produto: usa 'status' se existir; senão 'ativo'; fallback 0
    $prodAtivoExpr = Schema::hasColumn('produtos', 'status')
      ? "CASE WHEN COALESCE(p.status,0)=1 THEN 1 ELSE 0 END"
      : (Schema::hasColumn('produtos', 'ativo')
        ? "CASE WHEN COALESCE(p.ativo,0)=1 THEN 1 ELSE 0 END"
        : "0");

    // ===== subselects (apenas fornecedores com vínculo em produto_fornecedor) =====
    $fornNomesSql = "
      (
        SELECT GROUP_CONCAT(CONCAT(sub.prioridade,'-', f.nome)
                            ORDER BY sub.prioridade SEPARATOR ' | ')
        FROM (
          SELECT pf.fornecedor_id, pf.prioridade
          FROM produto_fornecedor pf
          WHERE pf.produto_id = l.produto_id AND pf.ativo = 1
          ORDER BY pf.prioridade ASC
          LIMIT 3
        ) AS sub
        JOIN fornecedor f ON f.id = sub.fornecedor_id
      )
    ";

    $fornDocsSql = "
      (
        SELECT GROUP_CONCAT(CONCAT(sub.prioridade,'-',
                                   COALESCE(NULLIF(f.cnpj,''), NULLIF(f.cpf,''), '—'))
                            ORDER BY sub.prioridade SEPARATOR ' | ')
        FROM (
          SELECT pf.fornecedor_id, pf.prioridade
          FROM produto_fornecedor pf
          WHERE pf.produto_id = l.produto_id AND pf.ativo = 1
          ORDER BY pf.prioridade ASC
          LIMIT 3
        ) AS sub
        JOIN fornecedor f ON f.id = sub.fornecedor_id
      )
    ";

    $q = DB::table("$table as l")
      ->leftJoin('produtos as p', 'p.id', '=', 'l.produto_id')

      // ponto único (E/S)
      ->leftJoin('depositos as d', 'd.id', '=', 'l.deposito_id')
      ->leftJoin('galpoes   as g', 'g.id', '=', 'l.galpao_id')
      ->leftJoin('locais    as lc', 'lc.id', '=', 'l.local_id')

      // compat T (mantido)
      ->leftJoin('locais   as lcO', 'lcO.id', '=', 'l.local_id')
      ->leftJoin('galpoes  as gO',  'gO.id',  '=', 'lcO.galpao_id')
      ->leftJoin('depositos as dO', 'dO.id',  '=', 'gO.deposito_id')
      ->leftJoin('locais   as lcD', 'lcD.id', '=', 'l.local_id')
      ->leftJoin('galpoes  as gD',  'gD.id',  '=', 'lcD.galpao_id')
      ->leftJoin('depositos as dD', 'dD.id',  '=', 'gD.deposito_id')

      ->leftJoin('pedido_compra as pc', 'pc.id', '=', 'l.id_pedido')

      ->select([
        'l.id',
        DB::raw("$dateExpr as created_at"),
        'l.tipo',
        DB::raw("
              CASE
                WHEN l.tipo = 'TS' THEN 'Transferência (Saída - Origem)'
                WHEN l.tipo = 'TE' THEN 'Transferência (Entrada - Destino)'
                WHEN l.tipo = 'T'  THEN 'Transferência'
                WHEN l.tipo = 'S' AND l.transfer_dest_local   = 1 THEN 'Transferência (Origem)'
                WHEN l.tipo = 'T' AND l.transfer_origem_local = 2 THEN 'Transferência (Destino)'
                WHEN l.tipo = 'S' AND l.transfer_dest_local IS NULL AND l.transfer_origem_local IS NULL THEN 'Saída'
                WHEN l.tipo = 'E' AND l.transfer_dest_local IS NULL AND l.transfer_origem_local IS NULL THEN 'Entrada'
                WHEN l.tipo = 'E' THEN 'Entrada'
                WHEN l.tipo = 'S' THEN 'Saída'
                ELSE l.tipo
              END as tipo_label
            "),
        DB::raw('(COALESCE(l.qtd,0)+0) as qtd'),
        DB::raw('(COALESCE(l.valor_total,0)+0) as valor_total'),

        'l.produto_id',
        'l.deposito_id',
        'l.galpao_id',
        'l.local_id',
        'l.id_pedido',
        'l.transfer_origem_local',
        'l.transfer_dest_local',

        DB::raw("$skuExpr  as sku"),
        DB::raw("$nameExpr as produto"),
        DB::raw('p.apelido as apelido'),

        DB::raw("
              CASE
                WHEN l.tipo IN ('T','TS','TE') THEN COALESCE(dD.nome, dO.nome, d.nome)
                ELSE d.nome
              END as deposito
            "),
        DB::raw("
              CASE
                WHEN l.tipo IN ('T','TS','TE') THEN COALESCE(gD.nome, gO.nome, g.nome)
                ELSE g.nome
              END as galpao
            "),
        DB::raw("
              CASE
                WHEN l.tipo IN ('T','TS','TE') THEN COALESCE(
                  lcD.codigo, lcD.local, CONCAT('Local #', lcD.id),
                  lcO.codigo, lcO.local, CONCAT('Local #', lcO.id),
                  lc.codigo,  lc.local,  CONCAT('Local #',  lc.id)
                )
                ELSE COALESCE(lc.codigo, lc.local, CONCAT('Local #', lc.id))
              END as local
            "),
        DB::raw('pc.dt_pedido_compra as dt_pedido'),

        DB::raw("COALESCE($fornNomesSql, 'não existe') as fornecedor_cliente"),
        DB::raw("COALESCE($fornDocsSql,  'não existe') as documento"),

        DB::raw("$prodAtivoExpr as produto_ativo"),
        DB::raw("CASE WHEN ($prodAtivoExpr)=1 THEN 'Ativo' ELSE 'Inativo' END as status_label"),
      ]);

    // período
    if ($de)  $q->whereDate(DB::raw($dateExpr), '>=', $de);
    if ($ate) $q->whereDate(DB::raw($dateExpr), '<=', $ate);

    // demais filtros
    if ($sku !== '') {
      $q->where('p.sku', $sku); // troque para LIKE se quiser parcial
    } elseif ($produto) {
      $q->where('l.produto_id', $produto);
    }
    if ($deposito) $q->where('l.deposito_id', $deposito);
    if ($galpao)   $q->where('l.galpao_id',   $galpao);
    if ($local)    $q->where('l.local_id',    $local);
    if ($pedido)   $q->where('l.id_pedido',   $pedido);

    // >>> Apenas movimentos autorizados
    if (Schema::hasColumn($table, 'autoriza')) {
      $q->where('l.autoriza', 1);
    }

    $q->orderByDesc(DB::raw($dateExpr))
      ->orderByDesc('l.id');

    $rows = $q->paginate(50);

    // ===== Totais (E/S puras), **sem TS/TE** =====
    $sum = DB::table("$table as l")->selectRaw("
        SUM(CASE
              WHEN l.tipo = 'E'
               AND l.transfer_dest_local   IS NULL
               AND l.transfer_origem_local IS NULL
              THEN COALESCE(l.qtd,0) ELSE 0
            END) as total_entradas,

        SUM(CASE
              WHEN l.tipo = 'S'
               AND l.transfer_dest_local   IS NULL
               AND l.transfer_origem_local IS NULL
              THEN COALESCE(l.qtd,0) ELSE 0
            END) as total_saidas,

        SUM(CASE WHEN l.tipo = 'T' THEN COALESCE(l.qtd,0) ELSE 0 END) as total_transferencias
    ");

    if ($de)  $sum->whereDate(DB::raw($dateExpr), '>=', $de);
    if ($ate) $sum->whereDate(DB::raw($dateExpr), '<=', $ate);

    // Mantém TS/TE fora dos totais
    $sum->whereNotIn('l.tipo', ['TS', 'TE']);

    // demais filtros (sem filtro por tipo)
    if ($sku !== '') {
      $sum->join('produtos as p', 'p.id', '=', 'l.produto_id')
          ->where('p.sku', $sku);
    } elseif ($produto) {
      $sum->where('l.produto_id', $produto);
    }
    if ($deposito) $sum->where('l.deposito_id', $deposito);
    if ($galpao)   $sum->where('l.galpao_id',   $galpao);
    if ($local)    $sum->where('l.local_id',    $local);
    if ($pedido)   $sum->where('l.id_pedido',   $pedido);

    // >>> Apenas movimentos autorizados nos totais
    if (Schema::hasColumn($table, 'autoriza')) {
      $sum->where('l.autoriza', 1);
    }

    $totais = $sum->first();

    return response()->json([
      'data' => $rows->items(),
      'pagination' => [
        'total'        => $rows->total(),
        'per_page'     => $rows->perPage(),
        'current_page' => $rows->currentPage(),
        'last_page'    => $rows->lastPage(),
      ],
      'totais' => [
        'entradas'       => (float)($totais->total_entradas ?? 0),
        'saidas'         => (float)($totais->total_saidas ?? 0),
        'saldo'          => (float)($totais->total_entradas ?? 0) - (float)($totais->total_saidas ?? 0),
        'transferencias' => (float)($totais->total_transferencias ?? 0),
      ],
    ]);
  }



  public function exportCsv(Request $request): StreamedResponse
  {
    $table    = 'lancamento_estoque_nv';
    $hasData  = Schema::hasColumn($table, 'data_movimento');
    $dateExpr = $hasData ? "COALESCE(l.data_movimento, l.created_at)" : "l.created_at";

    $filename = 'movimentacao_mercadorias_' . now()->format('Ymd_His') . '.csv';

    // Helpers já existentes no controller
    $skuExpr  = $this->skuExpr();
    $nameExpr = $this->prodNameExpr();

    // ===== expressão de VALOR do movimento =====
    $totalCandidates = ['valor_total', 'vr_total', 'vl_total', 'total_valor', 'valor_mov', 'vl_mov'];
    $unitCandidates  = ['preco_unit', 'valor_unit', 'vl_unit', 'preco', 'valor', 'custo_unit', 'custo_medio', 'custo'];

    $valueParts = [];
    foreach ($totalCandidates as $c) if (Schema::hasColumn($table, $c)) $valueParts[] = "l.`{$c}`";
    foreach ($unitCandidates  as $c) if (Schema::hasColumn($table, $c)) $valueParts[] = "(l.`{$c}` * l.`qtd`)";
    $valorExpr = $valueParts ? ('COALESCE(' . implode(', ', $valueParts) . ', 0)') : '0';

    // ===== subselects de fornecedores (3 por prioridade) =====
    $fornNomesSql = "
      (
        SELECT GROUP_CONCAT(CONCAT(sub.prioridade,'-', f.nome)
                            ORDER BY sub.prioridade SEPARATOR ' | ')
        FROM (
          SELECT pf.fornecedor_id, pf.prioridade
          FROM produto_fornecedor pf
          WHERE pf.produto_id = l.produto_id AND pf.ativo = 1
          ORDER BY pf.prioridade ASC
          LIMIT 3
        ) AS sub
        JOIN fornecedor f ON f.id = sub.fornecedor_id
      )
    ";

    $fornDocsSql = "
      (
        SELECT GROUP_CONCAT(CONCAT(sub.prioridade,'-', COALESCE(NULLIF(f.cnpj,''), NULLIF(f.cpf,''), '—'))
                            ORDER BY sub.prioridade SEPARATOR ' | ')
        FROM (
          SELECT pf.fornecedor_id, pf.prioridade
          FROM produto_fornecedor pf
          WHERE pf.produto_id = l.produto_id AND pf.ativo = 1
          ORDER BY pf.prioridade ASC
          LIMIT 3
        ) AS sub
        JOIN fornecedor f ON f.id = sub.fornecedor_id
      )
    ";

    $stream = function () use ($request, $table, $dateExpr, $skuExpr, $nameExpr, $valorExpr, $fornNomesSql, $fornDocsSql) {
      $out = fopen('php://output', 'w');

      // BOM UTF-8 para Excel/Windows
      fwrite($out, "\xEF\xBB\xBF");

      // Cabeçalho CSV
      fputcsv($out, [
        'Data/Hora',
        'Tipo',
        'Qtd',
        'SKU',
        'Produto',
        'Fornecedor / Cliente',
        'Documento',
        'Depósito',
        'Galpão',
        'Local',
        'Entrada R$',
        'Saída R$',
        'Saldo R$',
      ], ';');

      // Filtros
      $de       = $request->input('de');
      $ate      = $request->input('ate');
      $tipo     = $request->input('tipo');
      $skuIn    = trim((string)$request->input('sku', ''));
      $produto  = (int)$request->input('produto');
      $deposito = $request->input('deposito');
      $galpao   = $request->input('galpao');
      $local    = $request->input('local');
      $pedido   = $request->input('pedido');

      $q = DB::table("$table as l")
        ->leftJoin('produtos as p', 'p.id', '=', 'l.produto_id')

        // E/S "ponto único"
        ->leftJoin('depositos as d', 'd.id', '=', 'l.deposito_id')
        ->leftJoin('galpoes   as g', 'g.id', '=', 'l.galpao_id')
        ->leftJoin('locais    as lc', 'lc.id', '=', 'l.local_id')

        // Transferência: origem e destino via IDs corretos
        ->leftJoin('locais   as lcO', 'lcO.id', '=', 'l.local_id')
        ->leftJoin('galpoes  as gO',  'gO.id',  '=', 'lcO.galpao_id')
        ->leftJoin('depositos as dO', 'dO.id',  '=', 'gO.deposito_id')

        ->leftJoin('locais   as lcD', 'lcD.id', '=', 'l.local_id')
        ->leftJoin('galpoes  as gD',  'gD.id',  '=', 'lcD.galpao_id')
        ->leftJoin('depositos as dD', 'dD.id',  '=', 'gD.deposito_id')

        ->selectRaw("
          DATE_FORMAT($dateExpr, '%d/%m/%Y %H:%i:%s') as created_at,

          CASE
            WHEN l.tipo IN ('E','S') AND l.transfer_dest_local IS NULL AND l.transfer_origem_local IS NULL THEN
              IF(l.tipo='E','Entrada','Saída')
            WHEN l.tipo = 'T' THEN 'Transferência'
            ELSE l.tipo
          END as tipo,

          (COALESCE(l.qtd,0)+0) as qtd,
          {$skuExpr}  as sku,
          {$nameExpr} as produto,

          COALESCE($fornNomesSql, 'não existe') as fornecedor_cliente,
          COALESCE($fornDocsSql,  'não existe') as documento,

          CASE
            WHEN l.tipo = 'T' THEN
              CONCAT(COALESCE(dO.nome,'?'), ' → ', COALESCE(dD.nome,'?'))
            ELSE d.nome
          END as deposito,

          CASE
            WHEN l.tipo = 'T' THEN
              CONCAT(COALESCE(gO.nome,'?'), ' → ', COALESCE(gD.nome,'?'))
            ELSE g.nome
          END as galpao,

          CASE
            WHEN l.tipo = 'T' THEN
              CONCAT(
                COALESCE(NULLIF(lcO.codigo,''), NULLIF(lcO.local,''), CONCAT('Local #', lcO.id), '?'),
                ' → ',
                COALESCE(NULLIF(lcD.codigo,''), NULLIF(lcD.local,''), CONCAT('Local #', lcD.id), '?')
              )
            ELSE COALESCE(NULLIF(lc.codigo,''), NULLIF(lc.local,''), CONCAT('Local #', lc.id))
          END as local,

          -- valores financeiros: contam só E/S puras; T=0
          CASE
            WHEN l.tipo = 'E'
             AND l.transfer_dest_local   IS NULL
             AND l.transfer_origem_local IS NULL
            THEN {$valorExpr} ELSE 0 END as entrada_rs,

          CASE
            WHEN l.tipo = 'S'
             AND l.transfer_dest_local   IS NULL
             AND l.transfer_origem_local IS NULL
            THEN {$valorExpr} ELSE 0 END as saida_rs
        ");

      // Período
      if ($de)  $q->whereDate(DB::raw($dateExpr), '>=', $de);
      if ($ate) $q->whereDate(DB::raw($dateExpr), '<=', $ate);

      // Tipo
      if ($tipo) $q->where('l.tipo', $tipo);

      // Excluir variações antigas se existirem
      $q->whereNotIn('l.tipo', ['TS', 'TE']);

      // Produto por SKU/códigos (ou por ID se for só dígitos)
      if ($skuIn !== '') {
        if (ctype_digit($skuIn)) {
          $q->where('l.produto_id', (int)$skuIn);
        } else {
          $q->where(function ($w) use ($skuIn) {
            $w->where('p.sku', $skuIn)
              ->orWhere('p.ean', $skuIn)
              ->orWhere('p.ean_trib', $skuIn)
              ->orWhere('p.cod_forn_nota', $skuIn);
          });
        }
      } elseif (!empty($produto)) {
        $q->where('l.produto_id', $produto);
      }

      if ($deposito) $q->where('l.deposito_id', $deposito);
      if ($galpao)   $q->where('l.galpao_id',   $galpao);
      if ($local)    $q->where('l.local_id',    $local);
      if ($pedido)   $q->where('l.id_pedido',   $pedido);

      // >>> Exporta somente movimentos autorizados
      if (Schema::hasColumn($table, 'autoriza')) {
        $q->where('l.autoriza', 1);
      }

      $q->orderByDesc(DB::raw($dateExpr))
        ->orderByDesc('l.id');

      // Stream em chunks
      $q->chunk(1000, function ($rows) use ($out) {
        foreach ($rows as $r) {
          $entrada = (float)($r->entrada_rs ?? 0);
          $saida   = (float)($r->saida_rs   ?? 0);
          $saldo   = $entrada - $saida; // saldo da linha (não cumulativo)

          $fmt = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

          fputcsv($out, [
            (string)$r->created_at,
            $r->tipo,
            (float)$r->qtd,
            $r->sku,
            $r->produto,
            $r->fornecedor_cliente,
            $r->documento,
            $r->deposito,
            $r->galpao,
            $r->local,
            $fmt($entrada),
            $fmt($saida),
            $fmt($saldo),
          ], ';');
        }
      });

      fclose($out);
    };

    return response()->streamDownload($stream, $filename, [
      'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
  }
}
