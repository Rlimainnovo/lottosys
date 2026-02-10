<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;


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

    /**
     * 2) Relatório: Estoque por Posição (Depósito / Galpão / Local)
     * Com filtros completos: produto, depósito, galpões, locais, data início e fim
     */
    public function estoquePorPosicao(Request $request)
    {
        $inicio     = $request->input('inicio', $this->dataInicioPadrao()); // usado só pra preencher o input
        $fim        = $request->input('fim'); // snapshot até esta data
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
            ->selectRaw("
            p.id              AS produto_id,
            p.sku             AS sku,
            p.nome_descricao  AS produto_nome,
            d.id              AS deposito_id,
            d.nome            AS deposito,
            g.id              AS galpao_id,
            g.nome            AS galpao,
            l.id              AS local_id,
            l.local           AS local,
            l.rua             AS local_rua,

            COALESCE(SUM(CASE WHEN le.tipo = 'E'  AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) AS entradas,
            COALESCE(SUM(CASE WHEN le.tipo = 'TE' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) AS transfers_entrada,
            COALESCE(SUM(CASE WHEN le.tipo = 'TS' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) AS transfers_saida,
            COALESCE(SUM(CASE
                WHEN le.tipo = 'S'
                 AND le.autoriza = 1
                 AND le.transfer_origem_local IS NULL
                THEN le.qtd ELSE 0
            END), 0) AS saidas,

            COALESCE(SUM(CASE WHEN le.tipo = 'E'  AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) +
            COALESCE(SUM(CASE WHEN le.tipo = 'TE' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) -
            COALESCE(SUM(CASE WHEN le.tipo = 'TS' AND le.autoriza = 1 THEN le.qtd ELSE 0 END), 0) -
            COALESCE(SUM(CASE
                WHEN le.tipo = 'S'
                 AND le.autoriza = 1
                 AND le.transfer_origem_local IS NULL
                THEN le.qtd ELSE 0
            END), 0) AS disponivel
        ")
            ->where('le.autoriza', 1)
            ->where('p.id_status', 1);

        // Regra depósitos
        $query->where(function ($q) {
            $q->whereNotIn('le.deposito_id', [4, 7])
                ->orWhere(function ($q2) {
                    $q2->where('le.deposito_id', 4)->where('le.galpao_id', 9);
                });
        });

        /**
         * ✅ IMPORTANTE:
         * Para "saldo atual", NÃO aplique inicio aqui.
         * Se aplicar, você corta histórico e o saldo some.
         */

        // Snapshot até a data fim (se vier)
        if (!empty($fim)) {
            $query->whereDate('le.data_movimento', '<=', $fim);
        }

        // Filtros
        if (!empty($produtoId)) {
            $query->where('le.produto_id', $produtoId);
        }

        if (!empty($depositoId)) {
            $query->where('le.deposito_id', $depositoId);
        }

        if (!empty($galpoesSelecionados)) {
            $query->whereIn('le.galpao_id', $galpoesSelecionados);
        }

        if (!empty($locaisSelecionados)) {
            $query->whereIn('le.local_id', $locaisSelecionados);
        }

        $rows = $query
            ->groupBy(
                'p.id',
                'p.sku',
                'p.nome_descricao',
                'd.id',
                'd.nome',
                'g.id',
                'g.nome',
                'l.id',
                'l.local',
                'l.rua'
            )
            ->havingRaw('disponivel != 0')
            ->orderBy('p.sku')
            ->orderBy('d.nome')
            ->orderBy('g.nome')
            ->orderBy('l.local')
            ->get();

        // combos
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





    /**
     * 3) Relatório: Movimentos por Produto (Detalhado)
     */
    public function movimentosPorProduto(Request $request)
    {
        $inicio    = $request->input('inicio', $this->dataInicioPadrao());
        $produtoId = $request->input('produto_id');

        $query = DB::table('lancamento_estoque_nv as le')
            ->join('depositos as d', 'd.id', '=', 'le.deposito_id')
            ->join('galpoes   as g', 'g.id', '=', 'le.galpao_id')
            ->join('locais    as l', 'l.id', '=', 'le.local_id')
            ->join('produtos  as p', 'p.id', '=', 'le.produto_id')
            ->select([
                'le.id',
                'le.data_movimento',
                'le.created_at',
                'le.tipo',
                'le.qtd',
                'd.id  as deposito_id',
                'd.nome as deposito',
                'g.id  as galpao_id',
                'g.nome as galpao',
                'l.id  as local_id',
                'l.local as local',
                'l.rua   as local_rua',
                'p.id  as produto_id',
                'p.sku',
                'p.nome_descricao as produto_nome',
            ])
            ->where('le.autoriza', 1)
            ->whereIn('le.tipo', ['E', 'S']);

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

    /**
     * 4) Relatório de Noteiros (IDs Únicos)
     *
     * Fonte: produto_noteiros
     * Junta com: lancamento_estoque_nv (APENAS autoriza=1), produtos e endereços.
     * Filtros: status, produto_id, deposito_id, galpoes[], locais[], noteiro.
     */
    public function relatorioNoteiros(Request $request)
    {
        // status vem da TABELA produto_noteiros (coluna pn.status)
        $status     = $request->input('status');
        $produtoId  = $request->input('produto_id');
        $depositoId = $request->input('deposito_id');
        $noteiro    = $request->input('noteiro');

        // Lista de status VÁLIDOS da tabela produto_noteiros
        $statusPermitidos = [
            'em_estoque',
            'reservado',
            'alocado',
            'baixado',
            'sucateado',
            'devolvido',
        ];

        // Se vier algo fora da lista (ou vazio), não aplica filtro de status
        if (!in_array($status, $statusPermitidos, true)) {
            $status = null;
        }

        // novos filtros (multi/single-select) – limpa valores vazios
        $galpoesSelecionados = array_filter(
            (array) $request->input('galpoes', []),
            fn($v) => $v !== null && $v !== ''
        );
        $locaisSelecionados = array_filter(
            (array) $request->input('locais', []),
            fn($v) => $v !== null && $v !== ''
        );

        // Detecta AJAX
        $isAjax = $request->boolean('partial');

        $query = DB::table('produto_noteiros as pn')

            // Lançamento (apenas autoriza=1)
            ->leftJoin('lancamento_estoque_nv as le', function ($join) {
                $join->on('le.id', '=', 'pn.lancamento_id')
                    ->where('le.autoriza', '=', 1);
            })

            // Produto
            ->join('produtos as p', 'p.id', '=', 'pn.produto_id')

            // Endereços
            ->leftJoin('depositos as d', 'd.id', '=', 'le.deposito_id')
            ->leftJoin('galpoes   as g', 'g.id', '=', 'le.galpao_id')
            ->leftJoin('locais    as l', 'l.id', '=', 'le.local_id')

            ->selectRaw("
            pn.id,
            pn.id_noteiro,
            pn.status,
            pn.created_at,

            -- lançamento
            le.id              AS lancamento_id,
            le.tipo            AS lancamento_tipo,
            le.data_movimento  AS lancamento_data,
            le.obc_lanc        AS lancamento_obc,

            -- produto
            p.id               AS produto_id,
            p.sku,
            p.nome_descricao   AS produto_nome,

            -- endereço
            d.id               AS deposito_id,
            d.nome             AS deposito,
            g.id               AS galpao_id,
            g.nome             AS galpao,
            l.id               AS local_id,
            l.local            AS local,
            l.rua              AS rua
        ")
            ->where('p.id_status', 1); // se quiser só produtos ativos, mantém isso
        // se quiser TODOS os noteiros, mesmo de produto inativo, remova essa linha

        // ===== FILTROS =====

        // 👉 Status da TABELA produto_noteiros
        if (!empty($status)) {
            $query->where('pn.status', $status);
        }

        if (!empty($produtoId)) {
            $query->where('p.id', $produtoId);
        }

        if (!empty($depositoId)) {
            $query->where('le.deposito_id', $depositoId);
        }

        if (!empty($galpoesSelecionados)) {
            $query->whereIn('le.galpao_id', $galpoesSelecionados);
        }

        if (!empty($locaisSelecionados)) {
            $query->whereIn('le.local_id', $locaisSelecionados);
        }

        if (!empty($noteiro)) {
            $query->where('pn.id_noteiro', $noteiro);
        }

        $rows = $query
            ->orderBy('p.sku')
            ->orderBy('pn.id_noteiro')
            ->get();

        // combos (mesmos do relatório de posição)
        $depositos = DB::table('depositos')
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        $galpoes = DB::table('galpoes')
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        $locais = DB::table('locais')
            ->select('id', 'local as descricao')
            ->orderBy('local')
            ->get();

        // Texto do produto (para o campo de busca)
        $produtoNome = null;
        if (!empty($produtoId)) {
            $p = DB::table('produtos')
                ->where('id', $produtoId)
                ->first(['id', 'sku', 'nome_descricao', 'apelido']);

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


    public function buscarProdutosRelatorio(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $like = "%{$q}%";

        $rows = DB::table('produtos as p')
            ->select('p.id', 'p.sku', 'p.nome_descricao', 'p.apelido')
            ->where('p.id_status', 1) // apenas produtos ativos
            ->where(function ($w) use ($like) {
                $w->where('p.sku', 'like', $like)
                    ->orWhere('p.nome_descricao', 'like', $like)
                    ->orWhere('p.apelido', 'like', $like);
            })
            ->orderBy('p.sku')
            ->limit(20)
            ->get();

        // Formato compatível com o processResults do JS (tipo Select2/autocomplete)
        $results = $rows->map(function ($p) {
            $partSku  = $p->sku ? $p->sku . ' - ' : '';
            $partNome = $p->apelido ?: $p->nome_descricao;

            return [
                'id'   => $p->id,
                'text' => trim($partSku . $partNome),
            ];
        });

        return response()->json([
            'results' => $results,
        ]);
    }
}
