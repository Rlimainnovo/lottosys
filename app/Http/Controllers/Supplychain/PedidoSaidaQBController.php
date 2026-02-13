<?php

namespace App\Http\Controllers\Supplychain;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PedidoSaidaQBController extends Controller
{
    /** =========================================
     *  CONFIG
     *  ========================================= */
    private string $geckoVltOkUrl = 'https://www.geckobrasil.com/api/lottosys/api_vlt_ok.php';
    private string $geckoPdvUrl   = 'https://www.geckobrasil.com/api/lottosys/api_pdv.php';

    // ✅ TABELA REAL (a sua)
    private string $tblReservasVlt = 'pedido_saida_vlt_reservas';

    // ✅ CHECKLIST (mantém sua tabela atual)
    private string $tblChecklistProducao = 'pedido_saida_checklists';

    // ✅ STATUS REAIS (ENUM)
    private array $vltStatusAtivos = ['RESERVADO', 'LIBERADO'];

    private function vltStatusReservado(): string { return 'RESERVADO'; }
    private function vltStatusLiberado(): string  { return 'LIBERADO'; }
    private function vltStatusCancelado(): string { return 'CANCELADO'; }

    /** =========================================
     *  HELPERS (GERAIS)
     *  ========================================= */

    // ✅ STATUS PADRÃO DO PEDIDO (numérico)
    private const PED_EM_ABERTO         = 1;
    private const PED_APROVADO          = 2;
    private const PED_PRODUCAO          = 3;
    private const PED_PRODUTOS_ACABADOS = 4;
    private const PED_FATURADO          = 5;
    private const PED_LOGISTICA         = 6;
    private const PED_ENTREGUE          = 7;
    private const PED_CANCELADO         = 8;

    private function setPedidoStatus(int $pedidoId, int $status): void
    {
        DB::table('pedido_saida')->where('id', $pedidoId)->update([
            'status'     => (string)$status, // salva como string numérica
            'updated_at' => now(),
        ]);
    }

    private function normalizeText(?string $s): string
    {
        $s = mb_strtolower(trim((string)$s));
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    }

    private function jogoFromApiRow(array $row): string
    {
        return trim((string)($row['jogo'] ?? ''));
    }

    private function jogoIdFromApiRow(array $row): int
    {
        $gid = $row['id_jogo'] ?? $row['idJogo'] ?? $row['jogo_id'] ?? null;
        if ($gid === null) return 0;
        $gid = trim((string)$gid);
        if ($gid === '' || !preg_match('/^\d+$/', $gid)) return 0;
        return (int)$gid;
    }

    private function vltNumeroFromRow(array $row): ?string
    {
        if (isset($row['numero vlt']) && (string)$row['numero vlt'] !== '') return (string)$row['numero vlt'];
        if (isset($row['numero_vlt']) && (string)$row['numero_vlt'] !== '') return (string)$row['numero_vlt'];
        if (isset($row['numeroVlt']) && (string)$row['numeroVlt'] !== '') return (string)$row['numeroVlt'];
        return null;
    }

    private function normalizeTipoDispositivo(?string $s): string
    {
        $s = trim((string)$s);
        if ($s === '') return '';
        return mb_strtoupper($s);
    }

    private function parseMoneyBR(?string $v): ?float
    {
        if ($v === null || $v === '') return null;
        $v = str_replace(['.', ' '], '', $v);
        $v = str_replace(',', '.', $v);
        return is_numeric($v) ? (float)$v : null;
    }

    private function parseDateBR(?string $s): ?string
    {
        if (!$s) return null;
        $s = trim($s);

        $fmt = \DateTime::createFromFormat('d/m/Y H:i:s', $s)
            ?: \DateTime::createFromFormat('d/m/Y H:i', $s)
            ?: \DateTime::createFromFormat('Y-m-d H:i:s', $s)
            ?: \DateTime::createFromFormat('Y-m-d\TH:i', $s);

        return $fmt ? $fmt->format('Y-m-d H:i:s') : null;
    }

    private function jsonHttpException(Throwable $e)
    {
        if ($e instanceof HttpExceptionInterface) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
        return response()->json(['ok' => false, 'message' => $e->getMessage()], 500);
    }

    private function validaPedido(Request $req): array
    {
        $val = Validator::make($req->all(), [
            'id_deposito'             => 'nullable|integer',
            'id_pdv'                  => 'nullable|integer',
            'id_transportadora'       => 'nullable|integer',
            'tipo_op'                 => 'nullable|string|max:100',
            'frete'                   => 'nullable|string|max:100',
            'dt_pedido_saida'         => 'nullable|string|max:50',
            'valor_total_produtos'    => 'nullable',
            'valor_total_tributos'    => 'nullable',
            'valor_total_pedido'      => 'nullable',
            'itens'                   => 'required|array|min:1',
            'itens.*.det_id_produtos' => 'required|integer',
            'itens.*.det_quantidade'  => 'required|numeric|min:0.001',
            'itens.*.det_vlr_uni'     => 'nullable',
        ])->validate();

        $val['valor_total_produtos'] = $this->parseMoneyBR($req->input('valor_total_produtos'));
        $val['valor_total_tributos'] = $this->parseMoneyBR($req->input('valor_total_tributos'));
        $val['valor_total_pedido']   = $this->parseMoneyBR($req->input('valor_total_pedido'));
        $val['dt_pedido_saida']      = $this->parseDateBR($req->input('dt_pedido_saida'));

        foreach ($val['itens'] as &$i) {
            $i['det_vlr_uni']        = $this->parseMoneyBR($i['det_vlr_uni'] ?? null);
            $i['det_valor_tot_prod'] = ($i['det_vlr_uni'] ?? 0) * (float)($i['det_quantidade'] ?? 0);
        }

        return $val;
    }

    private function statusToInt($status): int
    {
        if ($status === null) return 0;

        if (is_string($status) && preg_match('/^[0-9]+$/', $status)) return (int)$status;

        $s = mb_strtolower(trim((string)$status));
        return match (true) {
            $s === 'em aberto'                         => 1,
            $s === 'aprovado'                          => 2,
            $s === 'produção' || $s === 'producao'     => 3,
            $s === 'produtos acabados'                 => 4,
            $s === 'faturado'                          => 5,
            $s === 'logística' || $s === 'logistica'   => 6,
            $s === 'entregue'                          => 7,
            $s === 'cancelado'                         => 8,
            default                                    => 0,
        };
    }

    private function isAberto($status): bool   { return $this->statusToInt($status) === self::PED_EM_ABERTO; }
    private function isAprovado($status): bool { return $this->statusToInt($status) === self::PED_APROVADO; }

    /** =========================================
     *  PDV (API)
     *  ========================================= */
    private function fetchPdvsFromGecko(): array
    {
        $url = config('services.gecko.pdv_url', $this->geckoPdvUrl);

        try {
            $resp = Http::timeout(25)->retry(2, 300)->get($url);

            if (!$resp->ok()) {
                Log::warning('Gecko PDV HTTP não-ok', ['status' => $resp->status()]);
                return [];
            }

            $json = $resp->json();

            if (is_array($json) && array_is_list($json)) return $json;
            if (is_array($json) && isset($json['data']) && is_array($json['data'])) return $json['data'];

            return is_array($json) ? $json : [];
        } catch (Throwable $e) {
            Log::warning('Falha ao consultar Gecko PDV', ['err' => $e->getMessage()]);
            return [];
        }
    }

    public function pdvsJson(Request $req)
    {
        $includeInativos = (int)$req->query('include_inativos', 0) === 1;

        $rows = $this->fetchPdvsFromGecko();

        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r)) continue;

            $id = (int)($r['id_pdv'] ?? 0);
            $nome = trim((string)($r['pdv'] ?? ''));

            if ($id <= 0 || $nome === '') continue;

            $excluido = mb_strtolower(trim((string)($r['excluido'] ?? '')));
            if (!$includeInativos && $excluido === 'inativo') continue;

            $out[] = [
                'id_pdv'    => $id,
                'pdv'       => $nome,
                'excluido'  => $r['excluido'] ?? null,
                'endereco'  => $r['endereco'] ?? null,
                'contato'   => $r['contato'] ?? null,
                'cidade'    => $r['cidade'] ?? null,
                'uf'        => $r['uf'] ?? null,
            ];
        }

        usort($out, fn($a, $b) => strcasecmp($a['pdv'], $b['pdv']));

        return response()->json($out);
    }

    private function normalizePdvsForSelect(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r)) continue;

            $id = (int)($r['id_pdv'] ?? 0);
            $nome = trim((string)($r['pdv'] ?? ''));

            if ($id <= 0 || $nome === '') continue;

            $excluido = (string)($r['excluido'] ?? '');
            if (mb_strtolower($excluido) === 'inativo') continue;

            $out[] = (object)[
                'id'       => $id,
                'nome'     => $nome,
                'endereco' => $r['endereco'] ?? null,
                'telefone' => $r['contato'] ?? null,
            ];
        }

        usort($out, fn($a, $b) => strcasecmp($a->nome, $b->nome));
        return $out;
    }

    /** =========================================
     *  VLT OK (API)
     *  ========================================= */
    private function fetchVltsOkFromGecko(): array
    {
        $url = config('services.gecko.vlt_ok_url', $this->geckoVltOkUrl);

        try {
            $resp = Http::timeout(20)->retry(2, 300)->get($url);

            if (!$resp->ok()) {
                Log::warning('Gecko VLT OK HTTP não-ok', ['status' => $resp->status()]);
                return [];
            }

            $json = $resp->json();

            if (is_array($json) && array_is_list($json)) return $json;
            if (is_array($json) && isset($json['data']) && is_array($json['data'])) return $json['data'];

            return is_array($json) ? $json : [];
        } catch (Throwable $e) {
            Log::warning('Falha ao consultar Gecko VLT OK', ['err' => $e->getMessage()]);
            return [];
        }
    }

    /** =========================================
     *  HELPERS (VLT / JOGOS / RESERVAS)
     *  ========================================= */
    private function pedidoJogosNecessarios(int $pedidoId): array
    {
        $rows = DB::table('pedido_detalhe_saida AS d')
            ->join('produtos AS p', 'p.id', '=', 'd.det_id_produtos')
            ->join('terminals AS t', 't.sku', '=', 'p.sku')
            ->where('d.det_id_pedido', $pedidoId)
            ->whereNotNull('t.jogo_api_id')
            ->groupBy('t.jogo_api_id')
            ->select([
                DB::raw('t.jogo_api_id AS jogo_id'),
                DB::raw('SUM(d.det_quantidade) AS qtd_pedido'),
                DB::raw('MAX(TRIM(p.nome_descricao)) AS jogo_nome_db'),
            ])
            ->get();

        return $rows->map(fn($r) => [
            'jogo_id'    => (int)$r->jogo_id,
            'jogo_nome'  => (string)($r->jogo_nome_db ?? ''),
            'qtd_pedido' => (int)round((float)$r->qtd_pedido, 0),
        ])->filter(fn($x) => ($x['jogo_id'] ?? 0) > 0)->values()->all();
    }

    private function reservasVltDoPedido(int $pedidoId): array
    {
        return DB::table($this->tblReservasVlt)
            ->where('pedido_saida_id', $pedidoId)
            ->whereIn('status_reserva', $this->vltStatusAtivos)
            ->orderByDesc('id')
            ->get()
            ->map(fn($r) => [
                'id'            => (int)$r->id,
                'id_check_list' => (string)($r->id_check_list ?? ''),
                'numero_vlt'    => (string)($r->numero_vlt ?? ''),
                'jogo_id'       => (int)($r->jogo_id ?? 0),
                'jogo'          => (string)($r->jogo ?? ''),
                'status'        => (string)($r->status_reserva ?? ''),
                'created_at'    => (string)($r->reservado_em ?? ''),
            ])->all();
    }

    private function vltReservadosGlobalKeys(): array
    {
        $rows = DB::table($this->tblReservasVlt)
            ->whereIn('status_reserva', $this->vltStatusAtivos)
            ->get(['id_check_list', 'numero_vlt']);

        $out = [];
        foreach ($rows as $r) {
            $idc = trim((string)($r->id_check_list ?? ''));
            $num = trim((string)($r->numero_vlt ?? ''));
            if ($idc !== '') $out['id:' . $idc] = true;
            if ($num !== '') $out['num:' . $num] = true;
        }
        return $out;
    }

    private function pedidoTerminaisNecessarios(int $pedidoId): array
    {
        $rows = DB::table('pedido_detalhe_saida AS d')
            ->join('produtos AS p', 'p.id', '=', 'd.det_id_produtos')
            ->join('terminals AS t', 't.sku', '=', 'p.sku')
            ->where('d.det_id_pedido', $pedidoId)
            ->groupBy('t.id', 't.sku', 't.nome')
            ->select([
                't.id AS terminal_id',
                't.sku AS terminal_sku',
                't.nome AS terminal_nome',
                DB::raw('SUM(d.det_quantidade) AS qtd_terminal'),
            ])
            ->get();

        return $rows->map(fn($r) => [
            'terminal_id'   => (int)$r->terminal_id,
            'terminal_sku'  => (string)$r->terminal_sku,
            'terminal_nome' => (string)$r->terminal_nome,
            'qtd_terminal'  => (float)$r->qtd_terminal,
        ])->all();
    }

    private function resumoVltPedidoCore(int $pedidoId): array
    {
        $jogosPedido = $this->pedidoJogosNecessarios($pedidoId);
        $reservas    = $this->reservasVltDoPedido($pedidoId);

        $faltandoTotal = 0;
        $jogos = [];

        $countById = [];
        foreach ($reservas as $r) {
            $gid = (int)($r['jogo_id'] ?? 0);
            if ($gid <= 0) continue;
            $countById[$gid] = ($countById[$gid] ?? 0) + 1;
        }

        foreach ($jogosPedido as $jp) {
            $gid       = (int)$jp['jogo_id'];
            $qtdPedido = (int)$jp['qtd_pedido'];

            $qtdReservada = (int)($countById[$gid] ?? 0);
            $faltando = max($qtdPedido - $qtdReservada, 0);
            $faltandoTotal += $faltando;

            $jogos[] = [
                'jogo_id'       => $gid,
                'jogo_nome'     => (string)($jp['jogo_nome'] ?? ''),
                'qtd_pedido'    => $qtdPedido,
                'qtd_reservada' => $qtdReservada,
                'faltando'      => $faltando,
                'ok'            => $faltando === 0,
            ];
        }

        return [
            'pedido_id'      => $pedidoId,
            'jogos'          => $jogos,
            'faltando_total' => $faltandoTotal,
            'all_ok'         => $faltandoTotal === 0,
        ];
    }

    private function vltOkPorJogoParaPedido(int $pedidoId): array
    {
        $jogosPedido    = $this->pedidoJogosNecessarios($pedidoId);
        $reservasPedido = $this->reservasVltDoPedido($pedidoId);
        $vltsOk         = $this->fetchVltsOkFromGecko();

        $globalKeys = $this->vltReservadosGlobalKeys();

        $reservadoNoPedidoPorId = [];
        foreach ($reservasPedido as $r) {
            $gid = (int)($r['jogo_id'] ?? 0);
            if ($gid <= 0) continue;
            $reservadoNoPedidoPorId[$gid] = ($reservadoNoPedidoPorId[$gid] ?? 0) + 1;
        }

        $apiPorId = [];
        foreach ($vltsOk as $row) {
            if (!is_array($row)) continue;

            $gid = $this->jogoIdFromApiRow($row);
            if ($gid <= 0) continue;

            $idChecklist = isset($row['id_check_list']) ? trim((string)$row['id_check_list']) : '';
            $numVlt      = trim((string)($this->vltNumeroFromRow($row) ?? ''));

            if ($idChecklist === '' && $numVlt === '') continue;

            if ($idChecklist !== '' && isset($globalKeys['id:' . $idChecklist])) continue;
            if ($numVlt !== '' && isset($globalKeys['num:' . $numVlt])) continue;

            $apiPorId[$gid] ??= [];
            $apiPorId[$gid][] = [
                'jogo_id'          => $gid,
                'jogo'             => $this->jogoFromApiRow($row),
                'id_check_list'    => $idChecklist !== '' ? $idChecklist : null,
                'numero_vlt'       => $numVlt !== '' ? $numVlt : null,
                'tipo_dispositivo' => $row['tipo_dispositivo'] ?? null,
                'noteiro'          => $row['noteiro'] ?? null,
                'dispo_seguranca'  => $row['dispo_seguranca'] ?? null,
                'monitor'          => $row['monitor'] ?? null,
            ];
        }

        $out = [];
        foreach ($jogosPedido as $jp) {
            $gid = (int)$jp['jogo_id'];

            $lista = $apiPorId[$gid] ?? [];

            $nomeApi = '';
            if (!empty($lista)) $nomeApi = trim((string)($lista[0]['jogo'] ?? ''));
            $jogoNome = $nomeApi !== '' ? $nomeApi : (string)($jp['jogo_nome'] ?? ("Jogo {$gid}"));

            $qtdPedido   = (int)$jp['qtd_pedido'];
            $qtdDisp     = count($lista);
            $qtdJaNoPed  = (int)($reservadoNoPedidoPorId[$gid] ?? 0);
            $qtdSugerida = max(min($qtdPedido - $qtdJaNoPed, $qtdDisp), 0);

            $out[] = [
                'jogo_id'                    => $gid,
                'jogo_nome'                  => $jogoNome,
                'qtd_pedido'                 => $qtdPedido,
                'qtd_disponivel_api'         => $qtdDisp,
                'qtd_ja_reservada_no_pedido' => $qtdJaNoPed,
                'qtd_a_reservar_sugerida'    => (int)$qtdSugerida,
                'vlts'                       => $lista,
            ];
        }

        return $out;
    }

    /** =========================================
     *  VIEWS
     *  ========================================= */
    public function index()
    {
        return view('supplyChain.movimentacao.pedido_saida.index');
    }

    public function list(Request $req)
    {
        return $this->detalhes($req);
    }

    public function detalhes(Request $req)
    {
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

        $dataId = (int)$req->input('dataId', 0);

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

                p.status                                       as status_raw
            ");

        if ($dataId > 0) {
            $q->where(function ($w) use ($dataId, $map) {
                $w->where('p.status', (string)$dataId);
                if (isset($map[$dataId])) $w->orWhere('p.status', $map[$dataId]);
            });
        }

        $rows = $q->orderBy('p.id', 'asc')->get();

        return response()->json(['pedidos_saida' => $rows]);
    }

    public function create(Request $req)
    {
        $clientesRaw = $this->fetchPdvsFromGecko();
        $clientes    = $this->normalizePdvsForSelect($clientesRaw);

        $transportadora = DB::table('fornecedor')->where('atua_transp', 'sim')->get();
        $depositos      = DB::table('depositos')->get();
        $cc_agrupado    = DB::table('centro_custo')->where('status', 1)->get();

        $saida = (int)DB::table('pedido_saida')->max('id');
        $saida = $saida ? $saida + 1 : 1;

        $produtos = DB::table('terminals as t')
            ->join('produtos as p', 'p.sku', '=', 't.sku')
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

        if ($req->ajax() || $req->wantsJson()) {
            return view(
                'supplyChain.movimentacao.pedido_saida.partials.create',
                compact('saida', 'clientes', 'depositos', 'produtos', 'transportadora', 'cc_agrupado')
            );
        }

        return view(
            'supplyChain.movimentacao.pedido_saida.create',
            compact('saida', 'clientes', 'depositos', 'produtos', 'transportadora', 'cc_agrupado')
        );
    }

    public function detalhes_produtos(Request $req)
    {
        $produtoId  = $req->input('id_produto') ?: $req->input('item_produto');
        $terminalId = $req->input('terminal_id') ?: $req->input('id_terminal');
        $sku        = $req->input('sku');

        if (!$produtoId && !$terminalId && !$sku) {
            return response()->json(['ok' => false, 'message' => 'Parâmetro ausente.'], 400);
        }

        $q = DB::table('terminals as t')
            ->join('produtos as p', 'p.sku', '=', 't.sku')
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
        } else {
            $q->where('p.sku', $sku);
        }

        $row = $q->first();
        return response()->json($row ?: (object)[]);
    }

    /** =========================================
     *  ESTOQUE (COMPONENTES) + VLT OK POR JOGO
     * ========================================= */
    public function verificarEstoque($pedidoId)
    {
        $pedido = DB::table('pedido_saida')->where('id', $pedidoId)->first();
        abort_unless($pedido, 404);

        $depId = $pedido->id_deposito ?? null;

        $lanc = DB::table('lancamento_estoque_nv')
            ->select(
                'produto_id',
                DB::raw("SUM(CASE WHEN tipo = 'E' THEN qtd WHEN tipo = 'S' THEN -qtd ELSE 0 END) AS qtd_fisica")
            )
            ->whereIn('tipo', ['E', 'S'])
            ->when($depId, fn($q) => $q->where('deposito_id', $depId))
            ->groupBy('produto_id');

        $reservas = DB::table('reservas_estoque')
            ->select('id_produto', DB::raw('SUM(qtd_reservada) AS qtd_reservada'))
            ->where('status', 'reservado')
            ->when($depId, fn($q) => $q->where('id_deposito', $depId))
            ->groupBy('id_produto');

        $reservadoPedido = DB::table('reservas_estoque')
            ->where('id_pedido', $pedidoId)
            ->where('status', 'reservado')
            ->select('id_produto', DB::raw('SUM(qtd_reservada) AS reservado_pedido'))
            ->groupBy('id_produto');

        $necessidades = DB::table('pedido_detalhe_saida AS psi')
            ->join('produtos AS prod_term', 'prod_term.id', '=', 'psi.det_id_produtos')
            ->join('terminals AS t', 't.sku', '=', 'prod_term.sku')
            ->join('terminal_component AS tci', 'tci.terminal_id', '=', 't.id')
            ->join('components AS comp', 'comp.id', '=', 'tci.component_id')
            ->join('produtos AS prod', 'prod.sku', '=', 'comp.sku')
            ->where('psi.det_id_pedido', $pedidoId)
            ->groupBy('t.id', 't.nome', 't.sku', 'comp.id', 'comp.nome', 'prod.id', 'prod.sku')
            ->select([
                't.id   AS terminal_id',
                't.nome AS terminal_nome',
                't.sku  AS terminal_sku',
                'comp.id   AS component_id',
                'comp.nome AS nome_componente',
                'prod.id   AS id_prod',
                'prod.sku  AS produto_sku',
                DB::raw('SUM(tci.qtd * psi.det_quantidade) AS qtd_necessaria'),
            ]);

        $base = DB::query()
            ->fromSub($necessidades, 'R')
            ->leftJoinSub($lanc,     'L', fn($j) => $j->on('L.produto_id', '=', 'R.id_prod'))
            ->leftJoinSub($reservas, 'V', fn($j) => $j->on('V.id_produto', '=', 'R.id_prod'))
            ->leftJoinSub($reservadoPedido, 'RP', fn($j) => $j->on('RP.id_produto', '=', 'R.id_prod'))
            ->select([
                'R.terminal_id',
                'R.terminal_nome',
                'R.terminal_sku',
                'R.component_id',
                'R.nome_componente',
                'R.id_prod',
                'R.produto_sku',
                'R.qtd_necessaria',
                DB::raw('COALESCE(L.qtd_fisica,0) AS qtd_estoque'),
                DB::raw('(COALESCE(L.qtd_fisica,0) - COALESCE(V.qtd_reservada,0)) AS saldo_disponivel'),
                DB::raw('COALESCE(RP.reservado_pedido,0) AS reservado_pedido'),
                DB::raw("CASE
                    WHEN (COALESCE(L.qtd_fisica,0) - COALESCE(V.qtd_reservada,0)) >= R.qtd_necessaria THEN 'OK'
                    ELSE 'Falta'
                END AS status_estoque"),
                DB::raw("GREATEST(R.qtd_necessaria - (COALESCE(L.qtd_fisica,0) - COALESCE(V.qtd_reservada,0)), 0) AS falta"),
                DB::raw("CASE WHEN COALESCE(RP.reservado_pedido,0) >= R.qtd_necessaria THEN 1 ELSE 0 END AS comp_reservado"),
            ]);

        $termFlag = DB::query()
            ->fromSub($base, 'B1')
            ->groupBy('B1.terminal_id')
            ->select([
                'B1.terminal_id',
                DB::raw("CASE WHEN COUNT(*)>0 AND SUM(B1.comp_reservado)=COUNT(*) THEN 1 ELSE 0 END AS terminal_reservado"),
            ]);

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
                'B.produto_sku',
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

        $vltOkPorJogo      = $this->vltOkPorJogoParaPedido((int)$pedidoId);
        $reservasVltPedido = $this->reservasVltDoPedido((int)$pedidoId);
        $resumoVlt         = $this->resumoVltPedidoCore((int)$pedidoId);

        return response()->json([
            'ok' => true,
            'pedido_id' => (int)$pedidoId,
            'componentes' => $componentes,
            'vlt' => [
                'jogos' => $vltOkPorJogo,
                'reservas_vlt_pedido' => $reservasVltPedido,
                'resumo' => $resumoVlt,
            ],
        ]);
    }

    /** =========================================
     *  VLT CARRINHO (LISTAR)
     *  ========================================= */
    public function verificarVltCarrinho(int $pedidoId)
    {
        $pedido = DB::table('pedido_saida')->where('id', $pedidoId)->first();
        abort_unless($pedido, 404);

        $jogosPedido    = $this->pedidoJogosNecessarios($pedidoId);
        $reservasPedido = $this->reservasVltDoPedido($pedidoId);
        $vltsOk         = $this->fetchVltsOkFromGecko();

        $globalKeys = $this->vltReservadosGlobalKeys();

        $reservadoNoPedidoPorId = [];
        foreach ($reservasPedido as $r) {
            $gid = (int)($r['jogo_id'] ?? 0);
            if ($gid <= 0) continue;
            $reservadoNoPedidoPorId[$gid] = ($reservadoNoPedidoPorId[$gid] ?? 0) + 1;
        }

        $apiPorId = [];
        foreach ($vltsOk as $row) {
            if (!is_array($row)) continue;
            $gid = $this->jogoIdFromApiRow($row);
            if ($gid <= 0) continue;

            $idChecklist = isset($row['id_check_list']) ? trim((string)$row['id_check_list']) : '';
            $numVlt      = trim((string)($this->vltNumeroFromRow($row) ?? ''));

            if ($idChecklist === '' && $numVlt === '') continue;

            if ($idChecklist !== '' && isset($globalKeys['id:' . $idChecklist])) continue;
            if ($numVlt !== '' && isset($globalKeys['num:' . $numVlt])) continue;

            $apiPorId[$gid] ??= [];
            $apiPorId[$gid][] = [
                'jogo_id'          => $gid,
                'jogo'             => $this->jogoFromApiRow($row),
                'numero_vlt'       => $numVlt !== '' ? $numVlt : null,
                'id_check_list'    => $idChecklist !== '' ? $idChecklist : null,
                'tipo_dispositivo' => $row['tipo_dispositivo'] ?? null,
                'noteiro'          => $row['noteiro'] ?? null,
                'dispo_seguranca'  => $row['dispo_seguranca'] ?? null,
                'monitor'          => $row['monitor'] ?? null,
                'reservado'        => false,
            ];
        }

        $jogosOut = [];
        foreach ($jogosPedido as $jp) {
            $gid = (int)$jp['jogo_id'];

            $vltsDoJogo = $apiPorId[$gid] ?? [];

            $qtdPedido     = (int)$jp['qtd_pedido'];
            $qtdDisponivel = count($vltsDoJogo);
            $jaReservadoNoPedido = (int)($reservadoNoPedidoPorId[$gid] ?? 0);
            $qtdSugerida   = max(min($qtdPedido - $jaReservadoNoPedido, $qtdDisponivel), 0);

            $nomeApi = '';
            if (!empty($vltsDoJogo)) $nomeApi = trim((string)($vltsDoJogo[0]['jogo'] ?? ''));
            $jogoNome = $nomeApi !== '' ? $nomeApi : (string)($jp['jogo_nome'] ?? ("Jogo {$gid}"));

            $jogosOut[] = [
                'jogo_id'                    => $gid,
                'jogo_nome'                  => $jogoNome,
                'qtd_pedido'                 => $qtdPedido,
                'qtd_disponivel_api'         => $qtdDisponivel,
                'qtd_ja_reservada_no_pedido' => $jaReservadoNoPedido,
                'qtd_a_reservar_sugerida'    => (int)$qtdSugerida,
                'vlts'                       => $vltsDoJogo,
            ];
        }

        return response()->json([
            'ok' => true,
            'pedido_id' => $pedidoId,
            'jogos' => $jogosOut,
            'reservas_vlt_pedido' => $reservasPedido,
        ]);
    }

    /** =========================================
     *  VLT CARRINHO (RESERVAR)
     * ========================================= */
    public function reservarVltCarrinho(int $pedidoId, Request $req)
    {
        $data = Validator::make($req->all(), [
            'selecionados' => 'required|array|min:1',
            'selecionados.*.id_check_list' => 'nullable|string|max:50',
            'selecionados.*.numero_vlt'    => 'nullable|string|max:50',
            'selecionados.*.jogo_id'       => 'required|integer|min:1',
            'selecionados.*.jogo'          => 'nullable|string|max:255',
        ], [
            'selecionados.required' => 'Carrinho vazio.',
            'selecionados.min' => 'Selecione ao menos 1 VLT.',
            'selecionados.*.jogo_id.required' => 'Informe o jogo_id para cada VLT.',
        ])->validate();

        try {
            return DB::transaction(function () use ($pedidoId, $data) {
                $ped = DB::table('pedido_saida')->where('id', $pedidoId)->lockForUpdate()->first();
                abort_unless($ped, 404);

                if (!$this->isAberto($ped->status ?? null) && !$this->isAprovado($ped->status ?? null)) {
                    abort(422, 'Somente pedidos "Em Aberto" ou "Aprovado" podem reservar VLT.');
                }

                $globalKeys = $this->vltReservadosGlobalKeys();

                $jaNoPedido = DB::table($this->tblReservasVlt)
                    ->where('pedido_saida_id', $pedidoId)
                    ->whereIn('status_reserva', $this->vltStatusAtivos)
                    ->get(['id_check_list', 'numero_vlt'])
                    ->map(fn($r) => [
                        'id_check_list' => trim((string)($r->id_check_list ?? '')),
                        'numero_vlt'    => trim((string)($r->numero_vlt ?? '')),
                    ])->all();

                $existsNoPedido = function ($idCheck, $numVlt) use ($jaNoPedido) {
                    $idCheck = trim((string)($idCheck ?? ''));
                    $numVlt  = trim((string)($numVlt ?? ''));
                    foreach ($jaNoPedido as $x) {
                        if ($idCheck !== '' && $x['id_check_list'] === $idCheck) return true;
                        if ($numVlt !== '' && $x['numero_vlt'] === $numVlt) return true;
                    }
                    return false;
                };

                $vltsOk = $this->fetchVltsOkFromGecko();

                $mapApiById = [];
                $mapApiByNum = [];
                foreach ($vltsOk as $row) {
                    if (!is_array($row)) continue;

                    $idChecklist = isset($row['id_check_list']) ? trim((string)$row['id_check_list']) : '';
                    $numVlt      = trim((string)($this->vltNumeroFromRow($row) ?? ''));

                    if ($idChecklist !== '') $mapApiById[$idChecklist] = $row;
                    if ($numVlt !== '') $mapApiByNum[$numVlt] = $row;
                }

                $insertRows = [];
                $reservados = [];

                foreach ($data['selecionados'] as $sel) {
                    $idCheck   = trim((string)($sel['id_check_list'] ?? ''));
                    $numVlt    = trim((string)($sel['numero_vlt'] ?? ''));
                    $jogoIdReq = (int)($sel['jogo_id'] ?? 0);

                    if ($jogoIdReq <= 0) continue;
                    if ($idCheck === '' && $numVlt === '') continue;

                    if ($idCheck !== '' && isset($globalKeys['id:' . $idCheck])) {
                        abort(422, "O checklist {$idCheck} já foi reservado por outro pedido.");
                    }
                    if ($numVlt !== '' && isset($globalKeys['num:' . $numVlt])) {
                        abort(422, "O VLT número {$numVlt} já foi reservado por outro pedido.");
                    }

                    if ($existsNoPedido($idCheck, $numVlt)) continue;

                    $payloadApi = null;
                    if ($idCheck !== '') {
                        $payloadApi = $mapApiById[$idCheck] ?? null;
                        if (!$payloadApi) abort(422, "Checklist {$idCheck} não está mais disponível na API.");
                    } else {
                        $payloadApi = $mapApiByNum[$numVlt] ?? null;
                        if (!$payloadApi) abort(422, "VLT número {$numVlt} não está mais disponível na API.");
                    }

                    $gidApi = $this->jogoIdFromApiRow($payloadApi);
                    if ($gidApi <= 0 || $gidApi !== $jogoIdReq) {
                        abort(422, "O VLT selecionado não pertence ao jogo_id {$jogoIdReq}.");
                    }

                    $jogoNomeApi = $this->jogoFromApiRow($payloadApi);
                    $jogoNomeSalvar = trim((string)($sel['jogo'] ?? ''));
                    if ($jogoNomeSalvar === '') $jogoNomeSalvar = $jogoNomeApi;

                    $numApi = trim((string)($this->vltNumeroFromRow($payloadApi) ?? ''));
                    if ($numVlt === '' && $numApi !== '') $numVlt = $numApi;

                    if ($numVlt === '') {
                        abort(422, "Não foi possível determinar o número do VLT para o checklist {$idCheck}.");
                    }

                    $insertRows[] = [
                        'pedido_saida_id'         => $pedidoId,
                        'pedido_detalhe_saida_id' => null,
                        'numero_vlt'              => $numVlt,

                        'jogo_id'                 => $jogoIdReq,
                        'jogo'                    => $jogoNomeSalvar !== '' ? $jogoNomeSalvar : null,
                        'jogo_key'                => $jogoNomeSalvar !== '' ? $this->normalizeText($jogoNomeSalvar) : null,

                        'id_check_list'           => $idCheck !== '' ? $idCheck : (isset($payloadApi['id_check_list']) ? (string)$payloadApi['id_check_list'] : null),
                        'tipo_dispositivo'        => $payloadApi['tipo_dispositivo'] ?? null,
                        'fornecedor'              => $payloadApi['fornecedor'] ?? null,
                        'id_noteiro'              => $payloadApi['id_noteiro'] ?? null,
                        'noteiro'                 => $payloadApi['noteiro'] ?? null,

                        'status_reserva'          => $this->vltStatusReservado(),
                        'reservado_em'            => now(),
                        'reservado_por'           => null,

                        'meta'                    => json_encode($payloadApi, JSON_UNESCAPED_UNICODE),
                    ];

                    $reservados[] = [
                        'id_check_list' => $idCheck,
                        'numero_vlt'    => $numVlt,
                        'jogo_id'       => $jogoIdReq,
                        'jogo'          => $jogoNomeSalvar,
                    ];
                }

                if (empty($insertRows)) {
                    return response()->json([
                        'ok' => true,
                        'pedido_id' => $pedidoId,
                        'message' => 'Nada novo para reservar.',
                        'reservados' => [],
                    ]);
                }

                DB::table($this->tblReservasVlt)->insert($insertRows);

                $resumo = $this->resumoVltPedidoCore($pedidoId);
                $faltandoTotal = (int)($resumo['faltando_total'] ?? 0);
                $allOk  = $faltandoTotal === 0;

                if (!$allOk) {
                    abort(422, "Reserva concluída, mas ainda faltam {$faltandoTotal} VLT(s) para completar o pedido.");
                }

                $this->setPedidoStatus($pedidoId, self::PED_PRODUTOS_ACABADOS);

                return response()->json([
                    'ok' => true,
                    'pedido_id' => $pedidoId,
                    'all_ok' => $allOk,
                    'resumo' => $resumo,
                    'reservados' => $reservados,
                    'message' => 'VLT(s) reservados. Pedido movido para Produtos Acabados.',
                ]);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    /** =========================================
     *  RESUMO VLT
     *  ========================================= */
    public function resumoVltPedido(int $pedidoId)
    {
        $ped = DB::table('pedido_saida')->where('id', $pedidoId)->first();
        abort_unless($ped, 404);

        return response()->json([
            'ok' => true,
            'pedido_id' => $pedidoId,
            'status_atual' => $ped->status,
            'resumo' => $this->resumoVltPedidoCore($pedidoId),
        ]);
    }

    /** =========================================
     *  REMOVER RESERVA VLT
     *  ========================================= */
    public function removerReservaVlt(int $pedidoId, Request $req)
    {
        $data = Validator::make($req->all(), [
            'id_check_list' => 'nullable|string|max:50',
            'numero_vlt'    => 'nullable|string|max:50',
        ])->validate();

        $idCheck = trim((string)($data['id_check_list'] ?? ''));
        $numVlt  = trim((string)($data['numero_vlt'] ?? ''));

        if ($idCheck === '' && $numVlt === '') {
            return response()->json(['ok' => false, 'message' => 'Informe id_check_list ou numero_vlt.'], 422);
        }

        try {
            return DB::transaction(function () use ($pedidoId, $idCheck, $numVlt) {
                $ped = DB::table('pedido_saida')->where('id', $pedidoId)->lockForUpdate()->first();
                abort_unless($ped, 404);

                $q = DB::table($this->tblReservasVlt)
                    ->where('pedido_saida_id', $pedidoId)
                    ->where('status_reserva', $this->vltStatusReservado());

                if ($idCheck !== '') {
                    $q->where('id_check_list', $idCheck);
                } else {
                    $q->where('numero_vlt', $numVlt);
                }

                $q->update([
                    'status_reserva' => $this->vltStatusCancelado(),
                    'cancelado_em'   => now(),
                ]);

                $resumo = $this->resumoVltPedidoCore($pedidoId);
                $allOk = (bool)($resumo['all_ok'] ?? false);

                $this->setPedidoStatus(
                    $pedidoId,
                    $allOk ? self::PED_PRODUTOS_ACABADOS : self::PED_APROVADO
                );

                return response()->json(['ok' => true, 'pedido_id' => $pedidoId, 'resumo' => $resumo]);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    /** =========================================
     *  VLT PRONTO (CHECK + RESERVA)
     *  ========================================= */
    public function verificarVltPronto(int $pedidoId)
    {
        $ped = DB::table('pedido_saida')->where('id', $pedidoId)->first();
        abort_unless($ped, 404);

        $terminais = $this->pedidoTerminaisNecessarios($pedidoId);
        if (empty($terminais)) {
            return response()->json([
                'ok' => true,
                'pedido_id' => $pedidoId,
                'terminais' => [],
                'vlts_ok_total' => 0,
                'vlts_por_tipo' => [],
                'msg' => 'Pedido sem terminais vinculados.',
            ]);
        }

        $vltsOk = $this->fetchVltsOkFromGecko();

        $pool = [];
        foreach ($vltsOk as $row) {
            if (!is_array($row)) continue;
            $tipo = $this->normalizeTipoDispositivo($row['tipo_dispositivo'] ?? '');
            if ($tipo === '') continue;

            $idChecklist = isset($row['id_check_list']) ? trim((string)$row['id_check_list']) : '';
            $numVlt      = trim((string)($this->vltNumeroFromRow($row) ?? ''));

            if ($idChecklist === '' && $numVlt === '') continue;

            $pool[$tipo] ??= [];
            $pool[$tipo][] = [
                'id_check_list' => $idChecklist !== '' ? $idChecklist : null,
                'numero_vlt'    => $numVlt !== '' ? $numVlt : null,
                'tipo'          => $tipo,
                'payload'       => $row,
            ];
        }

        $globalKeys = $this->vltReservadosGlobalKeys();
        foreach ($pool as $tipo => $arr) {
            $pool[$tipo] = array_values(array_filter($arr, function ($x) use ($globalKeys) {
                $id  = trim((string)($x['id_check_list'] ?? ''));
                $num = trim((string)($x['numero_vlt'] ?? ''));
                if ($id !== '' && isset($globalKeys['id:' . $id])) return false;
                if ($num !== '' && isset($globalKeys['num:' . $num])) return false;
                return true;
            }));
        }

        $out = [];
        foreach ($terminais as $t) {
            $tipo = $this->normalizeTipoDispositivo($t['terminal_sku']); // (mantido)
            $needed = (int)round($t['qtd_terminal'], 0);
            $available = isset($pool[$tipo]) ? count($pool[$tipo]) : 0;

            $out[] = [
                'terminal_id'   => $t['terminal_id'],
                'terminal_sku'  => $t['terminal_sku'],
                'terminal_nome' => $t['terminal_nome'],
                'qtd_pedido'    => $needed,
                'tipo_match'    => $tipo,
                'qtd_vlt_ok'    => $available,
                'tem_vlt'       => $available >= $needed,
            ];
        }

        $vltsPorTipo = [];
        foreach ($pool as $tipo => $arr) {
            $vltsPorTipo[] = ['tipo' => $tipo, 'qtd' => count($arr)];
        }

        return response()->json([
            'ok' => true,
            'pedido_id' => $pedidoId,
            'terminais' => $out,
            'vlts_ok_total' => count($vltsOk),
            'vlts_por_tipo' => $vltsPorTipo,
        ]);
    }

    public function reservarVltPronto(int $pedidoId, Request $req)
    {
        $terminalId = (int)$req->input('terminal_id', 0);

        try {
            return DB::transaction(function () use ($pedidoId, $terminalId) {
                $ped = DB::table('pedido_saida')->where('id', $pedidoId)->lockForUpdate()->first();
                abort_unless($ped, 404);

                if (!$this->isAberto($ped->status ?? null) && !$this->isAprovado($ped->status ?? null)) {
                    abort(422, 'Somente pedidos "Em Aberto" ou "Aprovado" podem reservar VLT pronto.');
                }

                $terminais = $this->pedidoTerminaisNecessarios($pedidoId);
                if ($terminalId > 0) {
                    $terminais = array_values(array_filter($terminais, fn($t) => (int)$t['terminal_id'] === $terminalId));
                }
                if (empty($terminais)) {
                    abort(422, 'Nenhum terminal encontrado para reservar.');
                }

                $vltsOk = $this->fetchVltsOkFromGecko();

                $pool = [];
                foreach ($vltsOk as $row) {
                    if (!is_array($row)) continue;
                    $tipo = $this->normalizeTipoDispositivo($row['tipo_dispositivo'] ?? '');
                    if ($tipo === '') continue;

                    $idChecklist = isset($row['id_check_list']) ? trim((string)$row['id_check_list']) : '';
                    $numVlt      = trim((string)($this->vltNumeroFromRow($row) ?? ''));
                    if ($idChecklist === '' && $numVlt === '') continue;

                    $pool[$tipo] ??= [];
                    $pool[$tipo][] = [
                        'id_check_list' => $idChecklist !== '' ? $idChecklist : null,
                        'numero_vlt'    => $numVlt !== '' ? $numVlt : null,
                        'tipo'          => $tipo,
                        'payload'       => $row,
                    ];
                }

                $globalKeys = $this->vltReservadosGlobalKeys();
                foreach ($pool as $tipo => $arr) {
                    $pool[$tipo] = array_values(array_filter($arr, function ($x) use ($globalKeys) {
                        $id  = trim((string)($x['id_check_list'] ?? ''));
                        $num = trim((string)($x['numero_vlt'] ?? ''));
                        if ($id !== '' && isset($globalKeys['id:' . $id])) return false;
                        if ($num !== '' && isset($globalKeys['num:' . $num])) return false;
                        return true;
                    }));
                }

                $insertRows = [];
                $reservados = [];

                foreach ($terminais as $t) {
                    $needed = (int)round($t['qtd_terminal'], 0);
                    $tipo = $this->normalizeTipoDispositivo($t['terminal_sku']); // (mantido)

                    $availableArr = $pool[$tipo] ?? [];
                    if (count($availableArr) < $needed) {
                        abort(422, "Sem VLT pronto suficiente para o terminal {$t['terminal_sku']} (precisa {$needed}, tem " . count($availableArr) . ").");
                    }

                    $take = array_splice($pool[$tipo], 0, $needed);

                    foreach ($take as $x) {
                        $num = trim((string)($x['numero_vlt'] ?? ''));
                        if ($num === '') {
                            $num = trim((string)($this->vltNumeroFromRow($x['payload'] ?? []) ?? ''));
                        }
                        if ($num === '') {
                            abort(422, "Não foi possível determinar o número do VLT pronto (terminal {$t['terminal_sku']}).");
                        }

                        // evita duplicar no MESMO pedido por concorrência
                        $dup = DB::table($this->tblReservasVlt)
                            ->where('pedido_saida_id', $pedidoId)
                            ->whereIn('status_reserva', $this->vltStatusAtivos)
                            ->where(function ($w) use ($x, $num) {
                                $idc = trim((string)($x['id_check_list'] ?? ''));
                                if ($idc !== '') $w->orWhere('id_check_list', $idc);
                                if ($num !== '') $w->orWhere('numero_vlt', $num);
                            })
                            ->exists();
                        if ($dup) continue;

                        $meta = [
                            'payload' => $x['payload'] ?? null,
                            'terminal' => [
                                'terminal_id' => $t['terminal_id'],
                                'terminal_sku' => $t['terminal_sku'],
                                'terminal_nome' => $t['terminal_nome'],
                            ],
                            'tipo_dispositivo' => $x['tipo'],
                        ];

                        $insertRows[] = [
                            'pedido_saida_id'         => $pedidoId,
                            'pedido_detalhe_saida_id' => null,
                            'numero_vlt'              => $num,

                            'jogo_id'                 => null,
                            'jogo'                    => null,
                            'jogo_key'                => null,

                            'id_check_list'           => $x['id_check_list'],
                            'tipo_dispositivo'        => $x['tipo'],

                            'status_reserva'          => $this->vltStatusReservado(),
                            'reservado_em'            => now(),
                            'reservado_por'           => null,

                            'meta'                    => json_encode($meta, JSON_UNESCAPED_UNICODE),
                        ];

                        $reservados[] = [
                            'terminal_sku'  => $t['terminal_sku'],
                            'id_check_list' => $x['id_check_list'],
                            'numero_vlt'    => $num,
                        ];
                    }
                }

                if (!empty($insertRows)) {
                    DB::table($this->tblReservasVlt)->insert($insertRows);
                }

                // ✅ CORREÇÃO: aqui era o seu erro de sintaxe
                $this->setPedidoStatus($pedidoId, self::PED_PRODUTOS_ACABADOS);

                return response()->json([
                    'ok' => true,
                    'pedido_id' => $pedidoId,
                    'reservados' => $reservados,
                    'message' => 'VLT pronto reservado. Pedido movido para Produtos Acabados.',
                ]);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    /** =========================================
     *  CRUD (STORE / UPDATE / DESTROY)
     *  ========================================= */
    public function store(Request $request)
    {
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
            } catch (Throwable $e) {
                try {
                    return Carbon::parse($s);
                } catch (Throwable $e2) {
                    return now();
                }
            }
        };

        $data = $request->all();

        $data['numero_pedido']     = $data['numero_pedido']     ?? $data['saida_pedsaida']   ?? null;
        $data['id_cliente']        = $data['id_cliente']        ?? null;
        $data['id_fornecedor']     = 0;

        $data['id_centro_custo']   = $data['id_centro_custo']   ?? $data['saida_ccagrupado'] ?? null;
        $data['id_deposito']       = $data['id_deposito']       ?? $data['depositos']        ?? null;
        $data['id_pdv']            = $data['id_pdv']            ?? $data['saida_pdv']        ?? null;
        $data['id_transportadora'] = $data['id_transportadora'] ?? $data['saida_transp']     ?? null;
        $data['dt_pedido_saida']   = $data['dt_pedido_saida']   ?? $data['saida_dtpedido']   ?? null;
        $data['tipo_op']           = $data['tipo_op']           ?? $data['saida_tpoperacao'] ?? null;
        $data['frete']             = $data['frete']             ?? $data['saida_frete']      ?? null;

        $v = Validator::make($data, [
            'numero_pedido'        => 'nullable|string|max:30',
            'id_cliente'           => 'nullable|integer',
            'id_fornecedor'        => 'required|integer',
            'id_centro_custo'      => 'nullable|integer',
            'id_deposito'          => 'nullable|integer',
            'id_pdv'               => 'required|integer',
            'id_transportadora'    => 'nullable|integer',
            'dt_pedido_saida'      => 'nullable|string',
            'tipo_op'              => 'required|string',
            'frete'                => 'nullable|string|in:FOB,CIF',
            'valor_total_tributos' => 'nullable',
            'valor_total_produtos' => 'nullable',
            'valor_total_pedido'   => 'nullable',

            'itens'                   => 'required|array|min:1',
            'itens.*.det_id_produtos' => 'required|integer',
            'itens.*.det_quantidade'  => 'required',
            'itens.*.det_vlr_uni'     => 'required',
        ], [
            'id_pdv.required'  => 'Selecione o PDV.',
            'tipo_op.required' => 'Informe o tipo de operação.',
            'itens.required'   => 'Informe ao menos 1 item.',
            'itens.min'        => 'Informe ao menos 1 item.',
        ]);

        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => 'Dados inválidos.', 'errors' => $v->errors()], 422);
        }

        $dtPedido      = $parseBRDate($data['dt_pedido_saida'])->format('Y-m-d H:i:s');
        $totalProdutos = $toDec($data['valor_total_produtos'] ?? 0);
        $totalTributos = $toDec($data['valor_total_tributos'] ?? 0);
        $totalPedido   = $toDec($data['valor_total_pedido'] ?? 0);

        DB::beginTransaction();
        try {
            $pedidoId = DB::table('pedido_saida')->insertGetId([
                'numero_pedido'        => $data['numero_pedido'],
                'id_cliente'           => $data['id_cliente'],
                'id_fornecedor'        => 0,
                'id_centro_custo'      => $data['id_centro_custo'],
                'id_deposito'          => $data['id_deposito'],
                'id_pdv'               => $data['id_pdv'],
                'id_transportadora'    => $data['id_transportadora'],
                'dt_pedido_saida'      => $dtPedido,
                'tipo_op'              => $data['tipo_op'],
                'frete'                => $data['frete'],
                'valor_total_tributos' => round($totalTributos, 2),
                'valor_total_produtos' => round($totalProdutos, 2),
                'valor_total_pedido'   => round($totalPedido ?: ($totalProdutos + $totalTributos), 2),
                'status'               => (string)self::PED_EM_ABERTO,
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            $rows = [];
            foreach (($data['itens'] ?? []) as $it) {
                $idProd = (int)($it['det_id_produtos'] ?? 0);
                $qtd    = $toDec($it['det_quantidade'] ?? 0);
                $vlrUni = $toDec($it['det_vlr_uni'] ?? 0);

                if ($idProd <= 0 || $qtd <= 0) continue;

                $rows[] = [
                    'det_id_produtos'    => $idProd,
                    'det_id_pedido'      => $pedidoId,
                    'det_quantidade'     => round($qtd, 3),
                    'det_vlr_uni'        => round($vlrUni, 2),
                    'det_valor_tot_prod' => round($qtd * $vlrUni, 2),
                    'status'             => 0,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ];
            }

            if (empty($rows)) throw new \RuntimeException('Nenhum item válido para inserir.');

            DB::table('pedido_detalhe_saida')->insert($rows);

            DB::commit();
            return response()->json(['ok' => true, 'pedido_id' => $pedidoId, 'message' => 'Pedido criado com sucesso.']);
        } catch (Throwable $e) {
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

                if (!$this->isAberto($ped->status ?? null)) {
                    abort(422, 'Somente pedidos "Em Aberto" podem ser editados.');
                }

                DB::table('pedido_saida')->where('id', $id)->update([
                    'id_fornecedor'        => 0,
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
            return $this->jsonHttpException($e);
        }
    }

    public function destroy(int $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $ped = DB::table('pedido_saida')->where('id', $id)->first();
                abort_unless($ped, 404);

                $st = $this->statusToInt($ped->status ?? null);
                if (!in_array($st, [self::PED_EM_ABERTO, self::PED_CANCELADO], true)) {
                    abort(422, 'Pedido já processado; cancele ao invés de excluir.');
                }

                DB::table('pedido_detalhe_saida')->where('det_id_pedido', $id)->delete();
                DB::table('pedido_saida')->where('id', $id)->delete();

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    /** =========================================
     *  FLUXO (RESERVA COMPONENTES)
     *  ========================================= */
    public function aprovar(int $id, Request $req)
    {
        return $this->aprovarPedido($id, $req);
    }

    private function aprovarPedidoCore(int $pedidoId, int $terminalId = 0): array
    {
        $ped = DB::table('pedido_saida')->where('id', $pedidoId)->lockForUpdate()->first();
        abort_unless($ped, 404);

        if (!$this->isAberto($ped->status ?? null) && !$this->isAprovado($ped->status ?? null)) {
            abort(422, 'Somente pedidos "Em Aberto" ou "Aprovado" podem ser reservados.');
        }

        $necessidades = DB::table('pedido_detalhe_saida AS psi')
            ->join('produtos AS prod_term', 'prod_term.id', '=', 'psi.det_id_produtos')
            ->join('terminals AS t', 't.sku', '=', 'prod_term.sku')
            ->join('terminal_component AS tci', 'tci.terminal_id', '=', 't.id')
            ->join('components AS comp', 'comp.id', '=', 'tci.component_id')
            ->join('produtos AS prod', 'prod.sku', '=', 'comp.sku')
            ->where('psi.det_id_pedido', $pedidoId)
            ->when($terminalId > 0, fn($q) => $q->where('t.id', $terminalId))
            ->groupBy('t.id', 'prod.id')
            ->select([
                't.id as terminal_id',
                'prod.id as id_produto_componente',
                DB::raw('SUM(tci.qtd * psi.det_quantidade) AS qtd_necessaria'),
            ])
            ->get();

        if ($necessidades->isEmpty()) {
            abort(422, 'Nenhuma necessidade encontrada para reservar.');
        }

        $inseridos = 0;

        foreach ($necessidades as $n) {
            $idProd = (int)$n->id_produto_componente;
            $qtdNec = (float)$n->qtd_necessaria;

            if ($idProd <= 0 || $qtdNec <= 0) continue;

            $qtdJa = (float)DB::table('reservas_estoque')
                ->where('id_pedido', $pedidoId)
                ->where('status', 'reservado')
                ->where('id_produto', $idProd)
                ->sum('qtd_reservada');

            $diff = $qtdNec - $qtdJa;
            if ($diff <= 0) continue;

            DB::table('reservas_estoque')->insert([
                'id_produto'    => $idProd,
                'qtd_reservada' => $diff,
                'status'        => 'reservado',
                'id_pedido'     => $pedidoId,
                'id_deposito'   => $ped->id_deposito,
                'local_id'      => null,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $inseridos++;
        }

        // ✅ PADRÃO: se aprovou o pedido completo (não por terminal), grava status 2
        if ($terminalId <= 0) {
            $this->setPedidoStatus($pedidoId, self::PED_APROVADO);
        }

        return [
            'componentes_reservados' => true,
            'reservas_componentes_inseridas' => $inseridos,
        ];
    }

    public function aprovarPedido(int $pedidoId, Request $req)
    {
        $terminalId = (int)$req->input('terminal_id', 0);

        try {
            return DB::transaction(function () use ($pedidoId, $terminalId) {
                $out = $this->aprovarPedidoCore($pedidoId, $terminalId);
                return response()->json(['ok' => true] + $out);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    public function aprovarComDecisao(int $pedidoId, Request $req)
    {
        $terminalId = (int)$req->input('terminal_id', 0);

        try {
            return DB::transaction(function () use ($pedidoId, $terminalId) {
                $out = $this->aprovarPedidoCore($pedidoId, $terminalId);
                $resumo = $this->resumoVltPedidoCore($pedidoId);

                return response()->json([
                    'ok' => true,
                    'pedido_id' => $pedidoId,
                    'componentes_reservados' => (bool)($out['componentes_reservados'] ?? true),
                    'reservas_componentes_inseridas' => (int)($out['reservas_componentes_inseridas'] ?? 0),
                    'resumo_vlt' => $resumo,
                    'acao_sugerida' => ($resumo['all_ok'] ?? false)
                        ? 'finalizar_produtos_acabados'
                        : 'abrir_carrinho_vlt_ou_producao',
                ]);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    public function cancelar(int $id, Request $req)
    {
        try {
            return DB::transaction(function () use ($id) {
                $ped = DB::table('pedido_saida')->where('id', $id)->lockForUpdate()->first();
                abort_unless($ped, 404);

                $st = $this->statusToInt($ped->status ?? null);
                if (!in_array($st, [self::PED_EM_ABERTO, self::PED_APROVADO], true)) {
                    abort(422, 'Somente pedidos Em Aberto/Aprovado podem ser cancelados.');
                }

                DB::table('reservas_estoque')
                    ->where('id_pedido', $id)
                    ->where('status', 'reservado')
                    ->update([
                        'status' => 'cancelado',
                        'updated_at' => now(),
                    ]);

                DB::table($this->tblReservasVlt)
                    ->where('pedido_saida_id', $id)
                    ->where('status_reserva', $this->vltStatusReservado())
                    ->update([
                        'status_reserva' => $this->vltStatusCancelado(),
                        'cancelado_em'   => now(),
                    ]);

                DB::table('pedido_detalhe_saida')
                    ->where('det_id_pedido', $id)
                    ->update(['status' => 0, 'updated_at' => now()]);

                // ✅ PADRÃO: grava status 8
                $this->setPedidoStatus($id, self::PED_CANCELADO);

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            return $this->jsonHttpException($e);
        }
    }

    /** =========================================
     *  CHECKLIST PRODUÇÃO
     *  ========================================= */
    public function checklistProducao(int $pedidoId)
    {
        $itens = DB::table('pedido_detalhe_saida as d')
            ->join('produtos as p', 'p.id', '=', 'd.det_id_produtos')
            ->where('d.det_id_pedido', $pedidoId)
            ->select([
                'd.id as item_id',
                'd.det_id_produtos as produto_id',
                'p.sku',
                DB::raw('p.nome_descricao as descricao'),
                'd.det_quantidade as quantidade',
            ])
            ->orderBy('p.nome_descricao')
            ->get();

        $ultimo = null;
        try {
            $row = DB::table($this->tblChecklistProducao)
                ->where('pedido_id', $pedidoId)
                ->orderByDesc('id')
                ->first();
            if ($row && isset($row->payload)) {
                $ultimo = json_decode((string)$row->payload, true);
            }
        } catch (Throwable $e) {
            $ultimo = null;
        }

        return response()->json([
            'ok' => true,
            'pedido_id' => $pedidoId,
            'itens' => $itens,
            'ultimo_checklist' => $ultimo,
        ]);
    }

    public function salvarChecklist(Request $req)
    {
        $data = Validator::make($req->all(), [
            'pedido_id' => 'required|integer|min:1',
            'checklist' => 'required|array',
        ])->validate();

        $pedidoId = (int)$data['pedido_id'];
        $payload  = json_encode($data['checklist'], JSON_UNESCAPED_UNICODE);

        try {
            return DB::transaction(function () use ($pedidoId, $payload) {
                $exist = DB::table($this->tblChecklistProducao)
                    ->where('pedido_id', $pedidoId)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($exist && isset($exist->id)) {
                    DB::table($this->tblChecklistProducao)
                        ->where('id', (int)$exist->id)
                        ->update([
                            'payload'    => $payload,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table($this->tblChecklistProducao)->insert([
                        'pedido_id'  => $pedidoId,
                        'payload'    => $payload,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                return response()->json(['ok' => true]);
            });
        } catch (Throwable $e) {
            Log::warning('Falha ao salvar checklist', [
                'err' => $e->getMessage(),
                'pedido_id' => $pedidoId,
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Checklist não foi persistido (verifique tabela/colunas em pedido_saida_checklists).',
            ], 422);
        }
    }

    /**
     * ✅ NOVO (sem carrinho):
     * Aceita payload do Step 2:
     *  - { vlts: [ ... ] }  (novo)
     *  - { selecionados: [ ... ] } (compat)
     */
    public function reservarVltsSelecionados(int $pedidoId, Request $req)
    {
        if ($req->has('vlts') && !$req->has('selecionados')) {
            $req->merge(['selecionados' => $req->input('vlts')]);
        }

        return $this->reservarVltCarrinho($pedidoId, $req);
    }
}
