<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class RelatoriosEstoqueController extends Controller
{
    /**
     * Data inicial padrão: 01 de outubro do ano atual
     */
    private function dataInicioPadrao(): string
    {
        return now()->format('Y') . '-10-01';
    }

    /**
     * 1) Relatório: Estoque por Produto (Entradas / Saídas / Disponível)
     */
    public function estoquePorProduto(Request $request)
    {
        $inicio = $request->input('inicio', $this->dataInicioPadrao());
        $export = $request->input('export');
        // NOVO: só controla se é parcial pela flag "partial"
        $isAjax = $request->boolean('partial');

        $query = DB::table('lancamento_estoque_nv as le')
            ->join('produtos as p', 'p.id', '=', 'le.produto_id')
            ->selectRaw("
            p.id               AS produto_id,
            p.sku              AS sku,
            p.nome_descricao   AS produto_nome,  -- ✅ MANTENDO produto_nome (como estava antes)
            
            -- Total de Entradas (E) autorizadas
            COALESCE(SUM(CASE WHEN le.tipo = 'E' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) AS entradas,
            
            -- Total de Saídas (S) autorizadas
            COALESCE(SUM(CASE WHEN le.tipo = 'S' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) AS saidas,
            
            -- DISPONÍVEL (Saldo Físico Total) = Entradas - Saídas
            COALESCE(SUM(CASE WHEN le.tipo = 'E' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) - 
            COALESCE(SUM(CASE WHEN le.tipo = 'S' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) AS disponivel
        ")
            ->where('p.ativo', 1)
            // ->where('le.data_movimento', '>=', $inicio)  -- Descomente se quiser filtrar por data
            ->groupBy('p.id', 'p.sku', 'p.nome_descricao')
            ->havingRaw('disponivel != 0')  // Mostrar apenas produtos com saldo
            ->orderBy('p.nome_descricao', 'asc');

        if (in_array($export, ['csv', 'excel'], true)) {
            return $this->exportarEstoquePorProduto($query->get(), $export);
        }

        $rows = $query
            ->paginate(25)
            ->withQueryString();

         return view('supplychain.relatorios.estoque_produto', [
            'rows'   => $rows,
            'inicio' => $inicio,
            'isAjax' => $isAjax,
        ]);
    }

    private function exportarEstoquePorProduto($rows, string $formato)
    {
        if ($formato === 'excel') {
            return $this->exportarEstoquePorProdutoExcelXml($rows);
        }

        $nomeArquivo = 'relatorio_estoque_por_produto_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 para manter acentuação ao abrir no Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['SKU', 'Produto', 'Entradas', 'Saídas', 'Disponível'], ';');

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->sku,
                    $row->produto_nome,
                    (int) $row->entradas,
                    (int) $row->saidas,
                    (int) $row->disponivel,
                ], ';');
            }

            fclose($handle);
        }, $nomeArquivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
//            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ]);
    }

    private function exportarEstoquePorProdutoExcelXml($rows)
    {
        $nomeArquivo = 'relatorio_estoque_por_produto_' . now()->format('Ymd_His') . '.xls';

        return response()->streamDownload(function () use ($rows) {
            echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
            echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
            echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" ';
            echo 'xmlns:o="urn:schemas-microsoft-com:office:office" ';
            echo 'xmlns:x="urn:schemas-microsoft-com:office:excel" ';
            echo 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
            echo '<Worksheet ss:Name="Estoque por Produto"><Table>';

            echo '<Row>';
            echo '<Cell><Data ss:Type="String">SKU</Data></Cell>';
            echo '<Cell><Data ss:Type="String">Produto</Data></Cell>';
            echo '<Cell><Data ss:Type="String">Entradas</Data></Cell>';
            echo '<Cell><Data ss:Type="String">Saídas</Data></Cell>';
            echo '<Cell><Data ss:Type="String">Disponível</Data></Cell>';
            echo '</Row>';

            foreach ($rows as $row) {
                echo '<Row>';
                // SKU como string para preservar zeros à esquerda
                echo '<Cell><Data ss:Type="String">' . $this->escapeExcelXml((string) ($row->sku ?? '')) . '</Data></Cell>';
                echo '<Cell><Data ss:Type="String">' . $this->escapeExcelXml((string) ($row->produto_nome ?? '')) . '</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">' . (float) $row->entradas . '</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">' . (float) $row->saidas . '</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">' . (float) $row->disponivel . '</Data></Cell>';
                echo '</Row>';
            }

            echo '</Table></Worksheet></Workbook>';
        }, $nomeArquivo, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ]);
    }

    private function escapeExcelXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
    /**
     * 2) Relatório: Estoque por Posição (Depósito / Galpão / Local)
     * Compatível com AJAX: a própria view decide se mostra header/filtro.
     */

    public function estoquePorPosicao(Request $request)
    {
        $inicio     = $request->input('inicio', $this->dataInicioPadrao());
        $fim        = $request->input('fim');
        $produtoId  = $request->input('produto_id');
        $depositoId = $request->input('deposito_id');

        $galpoesSelecionados = array_values(array_filter(
            (array) $request->input('galpoes', []),
            fn($v) => $v !== null && $v !== ''
        ));

        $locaisSelecionados = array_values(array_filter(
            (array) $request->input('locais', []),
            fn($v) => $v !== null && $v !== ''
        ));

        $isAjax = $request->boolean('partial');

        $query = DB::table('lancamento_estoque_nv as le')
            ->join('depositos as d', 'd.id', '=', 'le.deposito_id')
            ->join('galpoes   as g', 'g.id', '=', 'le.galpao_id')
            ->join('locais    as l', 'l.id', '=', 'le.local_id')
            ->join('produtos  as p', 'p.id', '=', 'le.produto_id')
            ->where('le.autoriza', 1)       // ✅ apenas lançamentos autorizados
            ->where('p.id_status', 1)       // ✅ apenas produtos ativos
            ->selectRaw("
                p.id             AS produto_id,
                p.sku            AS sku,
                p.nome_descricao AS produto_nome,
                d.id             AS deposito_id,
                d.nome           AS deposito,
                g.id             AS galpao_id,
                g.nome           AS galpao,
                l.id             AS local_id,
                l.local          AS local,
                l.rua            AS local_rua,

                COALESCE(SUM(CASE WHEN le.tipo = 'E'  THEN le.qtd ELSE 0 END), 0) AS entradas,
                COALESCE(SUM(CASE WHEN le.tipo = 'TE' THEN le.qtd ELSE 0 END), 0) AS transfers_entrada,
                COALESCE(SUM(CASE WHEN le.tipo = 'TS' THEN le.qtd ELSE 0 END), 0) AS transfers_saida,
                COALESCE(SUM(CASE
                    WHEN le.tipo = 'S' AND le.transfer_origem_local IS NULL
                    THEN le.qtd ELSE 0
                END), 0) AS saidas,

                -- Disponível = E + TE - TS - S_definitiva
                COALESCE(SUM(CASE WHEN le.tipo IN ('E','TE') THEN le.qtd ELSE 0 END), 0)
                -
                COALESCE(SUM(CASE
                    WHEN le.tipo = 'TS' THEN le.qtd
                    WHEN le.tipo = 'S'  AND le.transfer_origem_local IS NULL THEN le.qtd
                    ELSE 0
                END), 0) AS disponivel
            ");

        // ✅ Sem filtro hard-coded de depósitos — todos os depósitos são considerados

        // Snapshot até a data fim (se vier)
        if (!empty($fim)) {
            $query->whereDate('le.data_movimento', '<=', $fim);
        }

        if (!empty($produtoId))          $query->where('le.produto_id', $produtoId);
        if (!empty($depositoId))         $query->where('le.deposito_id', $depositoId);
        if (!empty($galpoesSelecionados)) $query->whereIn('le.galpao_id', $galpoesSelecionados);
        if (!empty($locaisSelecionados))  $query->whereIn('le.local_id',  $locaisSelecionados);

        $rows = $query
            ->groupBy(
                'p.id', 'p.sku', 'p.nome_descricao',
                'd.id', 'd.nome',
                'g.id', 'g.nome',
                'l.id', 'l.local', 'l.rua'
            )
            ->havingRaw('disponivel != 0')
            ->orderBy('p.sku')
            ->orderBy('d.nome')
            ->orderBy('g.nome')
            ->orderBy('l.local')
            ->get();

        // Combos para os filtros
        $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();

        $queryGalpoes = DB::table('galpoes')->select('id', 'nome', 'deposito_id');
        if (!empty($depositoId)) $queryGalpoes->where('deposito_id', $depositoId);
        $galpoes = $queryGalpoes->orderBy('nome')->get();

        $queryLocais = DB::table('locais')->select('id', 'local', 'rua', 'galpao_id');
        if (!empty($galpoesSelecionados)) {
            $queryLocais->whereIn('galpao_id', $galpoesSelecionados);
        } elseif (!empty($depositoId)) {
            $galpIdsDoDep = DB::table('galpoes')->where('deposito_id', $depositoId)->pluck('id');
            if ($galpIdsDoDep->count()) $queryLocais->whereIn('galpao_id', $galpIdsDoDep);
        }
        $locais = $queryLocais->orderBy('local')->get();

        $produtoNome = null;
        if (!empty($produtoId)) {
            $p = DB::table('produtos')->where('id', $produtoId)->first(['id', 'sku', 'nome_descricao', 'apelido']);
            if ($p) {
                $parts = array_filter([$p->sku ?? '', $p->nome_descricao ?? '', $p->apelido ?? '']);
                $produtoNome = implode(' - ', $parts);
            }
        }

        if ($isAjax) {
            return view('supplyChain.relatorios.partials._estoque_posicao_tabela', [
                'rows' => $rows,
            ]);
        }

        return view('supplyChain.relatorios.estoque_posicao', compact(
            'rows',
            'inicio',
            'fim',
            'produtoId',
            'produtoNome',
            'depositoId',
            'galpoesSelecionados',
            'locaisSelecionados',
            'depositos',
            'galpoes',
            'locais',
            'isAjax'
        ));
    }

    // =========================================================
    // 3) Relatório: Movimentos por Produto (Detalhado)
    // =========================================================

    public function movimentosPorProduto(Request $request)
    {
        $inicio    = $request->input('inicio', $this->dataInicioPadrao());
        $produtoId = $request->input('produto_id');

        $query = DB::table('lancamento_estoque_nv as le')
            ->join('depositos as d', 'd.id', '=', 'le.deposito_id')
            ->join('galpoes   as g', 'g.id', '=', 'le.galpao_id')
            ->join('locais    as l', 'l.id', '=', 'le.local_id')
            ->join('produtos  as p', 'p.id', '=', 'le.produto_id')
            ->where('le.autoriza', 1)       // ✅ apenas lançamentos autorizados
            ->where('p.id_status', 1)       // ✅ apenas produtos ativos
            ->whereIn('le.tipo', ['E', 'S', 'TE', 'TS'])  // ✅ todos os tipos
            ->select([
                'le.id',
                'le.data_movimento',
                'le.created_at',
                'le.tipo',
                'le.qtd',
                'le.transfer_origem_local',
                'le.transfer_dest_local',
                'd.id   as deposito_id',
                'd.nome as deposito',
                'g.id   as galpao_id',
                'g.nome as galpao',
                'l.id   as local_id',
                'l.local as local',
                'l.rua   as local_rua',
                'p.id   as produto_id',
                'p.sku',
                'p.nome_descricao as produto_nome',
            ]);

        if (!empty($produtoId)) {
            $query->where('le.produto_id', $produtoId);
        }

        $rows = $query
            ->orderBy('p.sku')
            ->orderBy('le.data_movimento')
            ->orderBy('le.id')
            ->get();

        return view('supplychain.relatorios.movimentos_produto', [
            'rows'      => $rows,
            'inicio'    => $inicio,
            'produtoId' => $produtoId,
        ]);
    }

    // =========================================================
    // 4) Relatório de Noteiros (IDs Únicos)
    // =========================================================

    public function relatorioNoteiros(Request $request)
    {
        $status     = $request->input('status');
        $produtoId  = $request->input('produto_id');
        $depositoId = $request->input('deposito_id');
        $noteiro    = $request->input('noteiro');

        $statusPermitidos = [
            'em_estoque',
            'reservado',
            'alocado',
            'baixado',
            'sucateado',
            'devolvido',
        ];

        if (!in_array($status, $statusPermitidos, true)) {
            $status = null;
        }

        $galpoesSelecionados = array_filter(
            (array) $request->input('galpoes', []),
            fn($v) => $v !== null && $v !== ''
        );
        $locaisSelecionados = array_filter(
            (array) $request->input('locais', []),
            fn($v) => $v !== null && $v !== ''
        );

        $isAjax = $request->boolean('partial');

        $query = DB::table('produto_noteiros as pn')
            ->leftJoin('lancamento_estoque_nv as le', function ($join) {
                $join->on('le.id', '=', 'pn.lancamento_id')
                    ->where('le.autoriza', '=', 1);     // ✅ apenas lançamentos autorizados
            })
            ->join('produtos as p', 'p.id', '=', 'pn.produto_id')
            ->leftJoin('depositos as d', 'd.id', '=', 'le.deposito_id')
            ->leftJoin('galpoes   as g', 'g.id', '=', 'le.galpao_id')
            ->leftJoin('locais    as l', 'l.id', '=', 'le.local_id')
            ->where('p.id_status', 1)                   // ✅ apenas produtos ativos
            ->selectRaw("
                pn.id,
                pn.id_noteiro,
                pn.status,
                pn.created_at,

                le.id             AS lancamento_id,
                le.tipo           AS lancamento_tipo,
                le.data_movimento AS lancamento_data,
                le.obc_lanc       AS lancamento_obc,

                p.id              AS produto_id,
                p.sku,
                p.nome_descricao  AS produto_nome,

                d.id              AS deposito_id,
                d.nome            AS deposito,
                g.id              AS galpao_id,
                g.nome            AS galpao,
                l.id              AS local_id,
                l.local           AS local,
                l.rua             AS rua
            ");

        if (!empty($status))              $query->where('pn.status', $status);
        if (!empty($produtoId))           $query->where('p.id', $produtoId);
        if (!empty($depositoId))          $query->where('le.deposito_id', $depositoId);
        if (!empty($galpoesSelecionados)) $query->whereIn('le.galpao_id', $galpoesSelecionados);
        if (!empty($locaisSelecionados))  $query->whereIn('le.local_id',  $locaisSelecionados);
        if (!empty($noteiro))             $query->where('pn.id_noteiro', $noteiro);

        $rows = $query
            ->orderBy('p.sku')
            ->orderBy('pn.id_noteiro')
            ->get();

        $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();
        $galpoes   = DB::table('galpoes')->select('id', 'nome')->orderBy('nome')->get();
        $locais    = DB::table('locais')->select('id', 'local as descricao')->orderBy('local')->get();

        $produtoNome = null;
        if (!empty($produtoId)) {
            $p = DB::table('produtos')->where('id', $produtoId)->first(['id', 'sku', 'nome_descricao', 'apelido']);
            if ($p) {
                $parts = array_filter([
                    $p->sku ?? '',
                    $p->nome_descricao ?? '',
                    $p->apelido ?? '',
                ], fn($v) => $v !== null && $v !== '');
                $produtoNome = implode(' - ', $parts);
            }
        }

        return view('supplychain.relatorios.noteiros', [
            'rows'                => $rows,
            'status'              => $status,
            'produtoId'           => $produtoId,
            'produtoNome'         => $produtoNome,
            'depositoId'          => $depositoId,
            'noteiro'             => $noteiro,
            'depositos'           => $depositos,
            'galpoes'             => $galpoes,
            'locais'              => $locais,
            'galpoesSelecionados' => $galpoesSelecionados,
            'locaisSelecionados'  => $locaisSelecionados,
            'isAjax'              => $isAjax,
        ]);
    }

    // =========================================================
    // Busca de produtos (autocomplete)
    // =========================================================

    public function buscarProdutosRelatorio(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $like = "%{$q}%";

        $rows = DB::table('produtos as p')
            ->select('p.id', 'p.sku', 'p.nome_descricao', 'p.apelido')
            ->where('p.id_status', 1)
            ->where(function ($w) use ($like) {
                $w->where('p.sku', 'like', $like)
                    ->orWhere('p.nome_descricao', 'like', $like)
                    ->orWhere('p.apelido', 'like', $like);
            })
            ->orderBy('p.sku')
            ->limit(20)
            ->get();

        $results = $rows->map(function ($p) {
            $partSku  = $p->sku ? $p->sku . ' - ' : '';
            $partNome = $p->apelido ?: $p->nome_descricao;
            return [
                'id'   => $p->id,
                'text' => trim($partSku . $partNome),
            ];
        });

        return response()->json(['results' => $results]);
    }
}