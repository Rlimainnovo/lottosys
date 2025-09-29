<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class TransferenciasController extends Controller
{
    // >>>>>>>>>>>>>>>>>>>>  AQUI o nome da tabela  <<<<<<<<<<<<<<<<<<<<
    private string $tblLanc      = 'lancamento_estoque_nv'; // <<<<<<<<
    private string $tblReservas  = 'reservas_estoque';      // precisa ter local_id
    private string $tblLocais    = 'locais';
    private string $tblGalpoes   = 'galpoes';
    private string $tblDepositos = 'depositos';
    private string $tblProdutos  = 'produtos'; // ajuste se o nome for diferente

    protected function getOrCreateLocalGeral(int $galpaoId): int
    {
        $id = DB::table('locais')
            ->where('galpao_id', $galpaoId)
            ->where('local', 'GERAL')
            ->value('id');

        if ($id) return (int)$id;

        return (int) DB::table('locais')->insertGetId([
            'galpao_id'  => $galpaoId,
            'rua'        => null,
            'local'      => 'GERAL',
            'codigo'     => 'GERAL',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function galpoesPorDeposito(int $depositoId)
    {
        return response()->json(
            DB::table($this->tblGalpoes)
                ->where('deposito_id', $depositoId)
                ->select('id', 'nome')
                ->orderBy('nome')
                ->get()
        );
    }

    public function locaisPorGalpao(int $galpaoId)
    {
        return response()->json(
            DB::table($this->tblLocais)
                ->where('galpao_id', $galpaoId)
                ->select('id', 'rua', 'local')
                ->orderBy('rua')
                ->orderBy('local')
                ->get()
        );
    }

    public function index(Request $r)
    {
        $depositos = DB::table($this->tblDepositos)
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        if (!($r->ajax() || $r->boolean('partial'))) {
            return view('supplychain.movimentacao.transferencia.index', compact('depositos'));
        }
        return response()->view('supplychain.movimentacao.transferencia.index', compact('depositos'));
    }

    public function listarDepositos()
    {
        return DB::table($this->tblDepositos)
            ->select('id', 'nome')
            ->orderBy('nome')->get();
    }

    public function enderecosPorDeposito(Request $request, $depositoId = null)
    {
        // tenta vários nomes: route param, depois query string
        $depositoId = (int) (
            $depositoId
            ?? $request->route('depositoId')
            ?? $request->route('deposito')
            ?? $request->query('depositoId')
            ?? $request->query('deposito')
            ?? 0
        );

        if ($depositoId <= 0) {
            return response()->json([]); // ou 422 com mensagem
        }

        $rows = DB::table('galpoes as g')
            ->leftJoin('locais as l', 'l.galpao_id', '=', 'g.id')  // << traz galpões mesmo sem locais
            ->where('g.deposito_id', $depositoId)
            ->select(
                'g.id  as galpao_id',
                'g.nome as galpao',
                'l.id  as local_id',
                'l.rua',
                'l.local',
                DB::raw("
                CASE 
                  WHEN l.id IS NULL 
                    THEN g.nome
                  ELSE CONCAT(g.nome, ' / ', COALESCE(l.rua,'-'), ' / ', COALESCE(l.local,'-'))
                END AS rotulo
            ")
            )
            ->orderBy('g.nome')
            ->orderBy('l.rua')
            ->orderBy('l.local')
            ->get();

        return response()->json($rows);
    }

    private function imageUrl(?string $anexo): ?string
    {
        if (!$anexo) return null;
        // se você salva apenas o nome do arquivo no banco:
        return Storage::url('produtos/' . $anexo); // => /storage/produtos/xxx.png
    }

    public function buscarProdutos(Request $r)
    {
        $q = trim((string) $r->get('q', ''));
        if ($q === '') {
            return [];
        }

        $rows = DB::table($this->tblProdutos)
            ->select('id', 'sku', 'nome_descricao', 'apelido', 'anexo')   // << inclui apelido
            ->where(function ($w) use ($q) {
                $like = "%{$q}%";
                $w->where('sku', 'like', $like)
                    ->orWhere('nome_descricao', 'like', $like)
                    ->orWhere('apelido', 'like', $like);                    // << busca por apelido
            })
            ->orderBy('nome_descricao')
            ->limit(30)
            ->get();

        // anexa a URL da imagem (se houver)
        $rows->transform(function ($p) {
            $p->image_url = $this->imageUrl($p->anexo ?? null);
            return $p;
        });

        return $rows; // ou: return response()->json($rows);
    }

    public function resumoProduto(Request $r)
    {
        $produtoId = (int) $r->get('produto_id');
        $dtIni     = $r->get('dt_ini');
        $dtFim     = $r->get('dt_fim');

        if (!$produtoId) {
            return response()->json(['ok' => false, 'message' => 'produto_id obrigatório'], 422);
        }

        // --- 1) Movimentações (físico) por local ---
        $mov = DB::table($this->tblLanc . ' as le')
            ->join($this->tblLocais . ' as l', 'l.id', '=', 'le.local_id')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->join($this->tblDepositos . ' as d', 'd.id', '=', 'g.deposito_id')
            ->where('le.produto_id', $produtoId)
            ->select(
                'd.id as deposito_id',
                'd.nome as deposito',
                'g.id as galpao_id',
                'g.nome as galpao',
                'l.id as local_id',
                'l.rua',
                'l.local',
                DB::raw("
                    COALESCE(SUM(
                        CASE 
                          WHEN le.tipo IN ('E','TE') THEN le.qtd
                          WHEN le.tipo IN ('S','TS') THEN -le.qtd
                          ELSE 0
                        END
                    ),0) as fisico
                ")
            );

        if ($dtIni) $mov->whereDate('le.created_at', '>=', $dtIni);
        if ($dtFim) $mov->whereDate('le.created_at', '<=', $dtFim);

        $mov->groupBy('d.id', 'd.nome', 'g.id', 'g.nome', 'l.id', 'l.rua', 'l.local');

        // --- 2) Reservas por local ---
        $res = DB::table($this->tblReservas . ' as r')
            ->select('r.local_id', DB::raw('COALESCE(SUM(r.qtd_reservada),0) as reservado'))
            ->where('r.id_produto', $produtoId)
            ->groupBy('r.local_id');

        // --- 3) Junta e calcula disponível ---
        $base = DB::query()
            ->fromSub($mov, 'm')
            ->leftJoinSub($res, 'res', 'res.local_id', '=', 'm.local_id')
            ->select(
                'm.deposito_id',
                'm.deposito',
                'm.galpao_id',
                'm.galpao',
                DB::raw('m.local_id as endereco_id'),
                'm.rua',
                'm.local',
                DB::raw('m.fisico as estoque_fisico'),
                DB::raw('COALESCE(res.reservado,0) as reservado'),
                DB::raw('(m.fisico - COALESCE(res.reservado,0)) as saldo_disponivel')
            );

        // --- 4) Filtra e ordena (mesmo padrão do front) ---
        $rows = DB::query()
            ->fromSub($base, 'x')
            ->where('x.saldo_disponivel', '!=', 0)
            ->orderBy('x.deposito')
            ->orderBy('x.galpao')
            ->orderBy('x.rua')
            ->orderBy('x.local')
            ->get();

        // --- 5) Totais gerais (para o <tfoot>) ---
        $totFisico     = (float) $rows->sum('estoque_fisico');
        $totReservado  = (float) $rows->sum('reservado');
        $totDisponivel = (float) $rows->sum('saldo_disponivel');

        // --- 6) Produto (para thumb/label no front) ---
        $produto = DB::table($this->tblProdutos)
            ->select('id', 'sku', 'nome_descricao as nome', 'apelido', 'anexo')
            ->where('id', $produtoId)
            ->first();

        if ($produto) {
            $produto->image_url = $this->imageUrl($produto->anexo ?? null);
        }

        return response()->json([
            'ok'               => true,
            'produto'          => $produto,
            'resumo_enderecos' => $rows,
            'totais_gerais'    => [
                'fisico'     => $totFisico,
                'reservado'  => $totReservado,
                'disponivel' => $totDisponivel,
            ],
        ]);
    }

    protected function saldoDisponivelLocal(int $localId, int $produtoId): float
    {
        $fisico = DB::table($this->tblLanc)
            ->where('local_id', $localId)
            ->where('produto_id', $produtoId)
            ->select(DB::raw("
                COALESCE(SUM(
                  CASE 
                    WHEN tipo IN ('E','TE') THEN qtd 
                    WHEN tipo IN ('S','TS') THEN -qtd 
                    ELSE 0 
                  END
                ),0) as f
            "))
            ->value('f') ?? 0;

        $reservado = DB::table($this->tblReservas)
            ->where('local_id', $localId)
            ->where('id_produto', $produtoId)
            ->select(DB::raw("COALESCE(SUM(qtd_reservada),0) as r"))
            ->value('r') ?? 0;

        return (float)$fisico - (float)$reservado;
    }

    public function store(Request $r)
    {
        $data = $r->all();

        // validações básicas
        $v = Validator::make($data, [
            'produto_id'        => 'required|integer',
            'endereco_origem'   => 'nullable|integer',
            'endereco_destino'  => 'nullable|integer',
            'galpao_origem_id'  => 'nullable|integer',
            'galpao_destino_id' => 'nullable|integer',
            'qtd'               => 'required|numeric|min:0.0001',
            'obs'               => 'required|string|min:3|max:500',
            'data_movimento'    => 'nullable|string', // dd/mm/yyyy ou yyyy-mm-dd
        ], [
            'obs.required' => 'Informe o motivo da transferência.',
        ]);

        if ($v->fails()) {
            return response()->json(['ok' => false, 'errors' => $v->errors()], 422);
        }

        // --- normalização da data_movimento ---
        $dataMov = $r->input('data_movimento');
        try {
            if (empty($dataMov)) {
                $dataMov = now()->toDateString();
            } elseif (str_contains($dataMov, '/')) {
                $dataMov = Carbon::createFromFormat('d/m/Y', $dataMov)->format('Y-m-d');
            } else {
                $dataMov = Carbon::parse($dataMov)->format('Y-m-d');
            }
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Data do movimento inválida.'
            ], 422);
        }

        $produtoId = (int) $data['produto_id'];
        $qtd       = (float) $data['qtd'];
        $obs       = trim($data['obs']);

        $endOrig  = (int) ($data['endereco_origem']   ?? 0);
        $galpOrig = (int) ($data['galpao_origem_id']  ?? 0);
        $endDest  = (int) ($data['endereco_destino']  ?? 0);
        $galpDest = (int) ($data['galpao_destino_id'] ?? 0);

        if ($endOrig <= 0 && $galpOrig <= 0) {
            return response()->json(['ok' => false, 'message' => 'Informe a origem (local ou galpão).'], 422);
        }
        if ($endDest <= 0 && $galpDest <= 0) {
            return response()->json(['ok' => false, 'message' => 'Informe o destino (local ou galpão).'], 422);
        }

        // Resolve local “GERAL” quando só vier galpão
        $localOrig = $endOrig > 0 ? $endOrig : $this->getOrCreateLocalGeral($galpOrig);
        $localDest = $endDest > 0 ? $endDest : $this->getOrCreateLocalGeral($galpDest);

        // Não permite mesma combinação
        if ($localOrig === $localDest) {
            return response()->json(['ok' => false, 'message' => 'Origem e destino precisam ser diferentes.'], 422);
        }

        // valida saldo disponível na origem
        $saldoOrigem = $this->saldoDisponivelLocal($localOrig, $produtoId);
        if ($qtd > $saldoOrigem) {
            return response()->json([
                'ok' => false,
                'message' => "Saldo insuficiente no local de origem. Solicitado {$qtd}, disponível {$saldoOrigem}."
            ], 422);
        }

        // depósito/galpão de cada local
        $orig = DB::table($this->tblLocais . ' as l')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->select('g.deposito_id as dep', 'g.id as galpao')
            ->where('l.id', $localOrig)->first();

        $dest = DB::table($this->tblLocais . ' as l')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->select('g.deposito_id as dep', 'g.id as galpao')
            ->where('l.id', $localDest)->first();

        if (!$orig || !$dest) {
            return response()->json(['ok' => false, 'message' => 'Endereço de origem ou destino inválido.'], 422);
        }

        $now = now();

        DB::beginTransaction();
        try {
            // Transferência - Saída (origem) => TS
            DB::table($this->tblLanc)->insert([
                'produto_id'            => $produtoId,
                'deposito_id'           => $orig->dep,
                'galpao_id'             => $orig->galpao,
                'local_id'              => $localOrig,
                'tipo'                  => 'TS',       // <<< novo tipo
                'qtd'                   => $qtd,
                'data_movimento'        => $dataMov,
                'obc_lanc'              => $obs,
                'transfer_dest_local'   => $localDest, // para histórico
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            // Transferência - Entrada (destino) => TE
            DB::table($this->tblLanc)->insert([
                'produto_id'            => $produtoId,
                'deposito_id'           => $dest->dep,
                'galpao_id'             => $dest->galpao,
                'local_id'              => $localDest,
                'tipo'                  => 'TE',       // <<< novo tipo
                'qtd'                   => $qtd,
                'data_movimento'        => $dataMov,
                'obc_lanc'              => $obs,
                'transfer_origem_local' => $localOrig, // para histórico
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            DB::commit();
            return response()->json(['ok' => true, 'message' => 'Transferência concluída.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Falha ao salvar a transferência.'], 500);
        }
    }

    public function historicoProduto(Request $r)
    {
        $produtoId = (int) $r->get('produto_id');
        $dtIni     = $r->get('dt_ini'); // YYYY-MM-DD (opcional)
        $dtFim     = $r->get('dt_fim'); // YYYY-MM-DD (opcional)

        if (!$produtoId) {
            return response()->json(['ok' => false, 'message' => 'produto_id obrigatório'], 422);
        }

        // 1) Saldo inicial (até véspera do período; se não houver dt_ini -> 0)
        $saldoInicialQuery = DB::table('lancamento_estoque_nv as le')
            ->where('le.produto_id', $produtoId);

        if ($dtIni) {
            $saldoInicialQuery->whereDate('le.created_at', '<', $dtIni);
        } else {
            $saldoInicialQuery->whereRaw('1=0'); // sem dt_ini => saldo inicial = 0
        }

        $saldoInicial = (float) $saldoInicialQuery
            ->selectRaw("
                COALESCE(SUM(
                    CASE 
                      WHEN le.tipo IN ('E','TE') THEN le.qtd
                      WHEN le.tipo IN ('S','TS') THEN -le.qtd
                      ELSE 0
                    END
                ),0) as saldo
            ")
            ->value('saldo');

        // 2) Movimentos do período
        $mov = DB::table('lancamento_estoque_nv as le')
            ->join('locais as l', 'l.id', '=', 'le.local_id')
            ->join('galpoes as g', 'g.id', '=', 'l.galpao_id')
            ->join('depositos as d', 'd.id', '=', 'g.deposito_id')
            ->where('le.produto_id', $produtoId)
            ->select([
                'le.id',
                DB::raw("DATE_FORMAT(le.created_at, '%Y-%m-%d %H:00:00') as hora"),
                'le.created_at',
                'le.data_movimento',
                'le.tipo',
                'le.qtd',
                'le.obc_lanc',
                'd.nome as deposito',
                'g.nome as galpao',
                'l.rua',
                'l.local',
            ]);

        if ($dtIni) $mov->whereDate('le.created_at', '>=', $dtIni);
        if ($dtFim) $mov->whereDate('le.created_at', '<=', $dtFim);

        $mov->orderBy('le.created_at')->orderBy('le.id');

        $rows = $mov->get();

        // 3) Monta linhas com pareamento TS<->TE
        $makeKey = function ($r) {
            $dm  = $r->data_movimento ?: \Carbon\Carbon::parse($r->created_at)->format('Y-m-d');
            $q   = number_format((float)$r->qtd, 3, '.', '');
            $obs = trim((string)($r->obc_lanc ?? ''));
            return sha1("{$r->id}|{$r->tipo}|")
                . '|' . sha1("{$dm}|{$q}|{$obs}|{$r->deposito}|{$r->galpao}");
        };

        $saldo = $saldoInicial;
        $out   = [];

        if ($dtIni) {
            $out[] = [
                'hora'          => null,
                'data'          => 'Inicial',
                'operacao'      => 'Saldo Anterior',
                'deposito'      => '-',
                'galpao'        => '-',
                'rua'           => '-',
                'local'         => '-',
                'entrada'       => null,
                'saida'         => null,
                'saldo'         => $saldoInicial,
                'pair_key'      => null,
                'transfer_kind' => null,
            ];
        }

        foreach ($rows as $r) {
            $isTransfer   = ($r->tipo === 'TS' || $r->tipo === 'TE');
            $pairKey      = $isTransfer ? $makeKey($r) : null;
            $transferKind = null;
            $operacao     = '';

            if ($r->tipo === 'TS') {
                $transferKind = 'origem';
                $operacao     = 'Transferência Origem';
            } elseif ($r->tipo === 'TE') {
                $transferKind = 'destino';
                $operacao     = 'Transferência Destino';
            } elseif ($r->tipo === 'E') {
                $operacao     = 'Entrada';
            } elseif ($r->tipo === 'S') {
                $operacao     = 'Saída';
            }

            // Valores p/ colunas entrada/saída
            $entrada = (in_array($r->tipo, ['E','TE'], true)) ? (float)$r->qtd : null;
            $saida   = (in_array($r->tipo, ['S','TS'], true)) ? (float)$r->qtd : null;

            // Atualiza saldo
            $saldo  += (in_array($r->tipo, ['E','TE'], true)) ? (float)$r->qtd : -(float)$r->qtd;

            $out[] = [
                'hora'          => $r->hora, // agrupado por hora
                'data'          => \Carbon\Carbon::parse($r->created_at)->format('d/m/Y H:i'),
                'operacao'      => $operacao,
                'deposito'      => $r->deposito,
                'galpao'        => $r->galpao,
                'rua'           => $r->rua ?? '-',
                'local'         => $r->local ?? '-',
                'entrada'       => $entrada,
                'saida'         => $saida,
                'saldo'         => $saldo,
                'pair_key'      => $pairKey,        // usado no botão ↔ e highlight
                'transfer_kind' => $transferKind    // 'origem' | 'destino'
            ];
        }

        return response()->json([
            'ok'        => true,
            'historico' => $out,
        ]);
    }
}
