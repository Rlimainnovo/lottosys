<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

class TransferenciasController extends Controller
{
    // >>>>>>>>>>>>>>>>>>>>  NOMES DE TABELA  <<<<<<<<<<<<<<<<<<<<
    private string $tblLanc       = 'lancamento_estoque_nv';
    private string $tblReservas   = 'reservas_estoque';
    private string $tblLocais     = 'locais';
    private string $tblGalpoes    = 'galpoes';
    private string $tblDepositos  = 'depositos';
    private string $tblProdutos   = 'produtos';
    private string $tblProdImgs   = 'produto_imagens';
    private string $imgDiskDir    = 'produtos';

    // NOTEIRO
    private string $tblProdNoteiros = 'produto_noteiros';
    private string $colNoteiro      = 'id_noteiro'; // <<< ajuste aqui se seu campo tiver outro nome

    // =================== HELPERS ===================

    protected function getOrCreateLocalGeral(int $galpaoId): int
    {
        $id = DB::table($this->tblLocais)
            ->where('galpao_id', $galpaoId)
            ->where('local', 'GERAL')
            ->value('id');

        if ($id) return (int)$id;

        return (int) DB::table($this->tblLocais)->insertGetId([
            'galpao_id'  => $galpaoId,
            'rua'        => null,
            'local'      => 'GERAL',
            'codigo'     => 'GERAL',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // =================== ENDPOINTS AUXILIARES ===================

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

    // === NOVO: listar noteiros do endereço (para a modal de efetivar) ===
    public function noteirosPorEndereco(Request $r)
    {
        $produtoId = (int) $r->get('produto_id');
        $depId     = (int) $r->get('deposito_id');
        $galpId    = (int) $r->get('galpao_id');
        $localId   = (int) $r->get('local_id');
        $q         = trim((string) $r->get('q', ''));

        if (!$produtoId || !$depId || !$galpId || !$localId) {
            return response()->json(['results' => []]);
        }

        $rows = DB::table($this->tblProdNoteiros . ' as pn')
            ->selectRaw("
                pn.$this->colNoteiro as id,
                CONCAT(pn.$this->colNoteiro, ' — ', COALESCE(pn.status,'em_estoque')) as text,
                pn.status
            ")
            ->where('pn.produto_id', $produtoId)
            ->where('pn.deposito_id', $depId)
            ->where('pn.galpao_id', $galpId)
            ->where('pn.local_id',  $localId)
            ->whereIn('pn.status', ['em_estoque', 'disponivel']) // <<< ajuste se seus status diferirem
            ->when($q !== '', fn($w) => $w->where('pn.' . $this->colNoteiro, 'like', "%{$q}%"))
            ->orderBy('pn.' . $this->colNoteiro)
            ->limit(50)
            ->get();

        return response()->json(['results' => $rows]);
    }

    public function index(Request $r)
    {
        $depositos = DB::table($this->tblDepositos)
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        /*if (!($r->ajax() || $r->boolean('partial'))) {
            return view('supplychain.movimentacao.transferencia.index', compact('depositos'));
        }*/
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
        $depositoId = (int) (
            $depositoId
            ?? $request->route('depositoId')
            ?? $request->route('deposito')
            ?? $request->query('depositoId')
            ?? $request->query('deposito')
            ?? 0
        );

        if ($depositoId <= 0) {
            return response()->json([]);
        }

        $rows = DB::table($this->tblGalpoes . ' as g')
            ->leftJoin($this->tblLocais . ' as l', 'l.galpao_id', '=', 'g.id')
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

    /** Monta URL ABSOLUTA do arquivo dentro de storage/app/public/produtos */
    private function productStorageUrl(?string $path): ?string
    {
        if (!$path) return null;
        $rel = ltrim(Storage::url('produtos/' . ltrim($path, '/')), '/');
        return URL::to('/') . '/' . $rel;
    }

    /** Legacy */
    private function imageUrl(?string $anexo): ?string
    {
        return $this->productStorageUrl($anexo);
    }

    /** Busca a imagem principal do produto e devolve URL ABSOLUTA */
    private function produtoImageUrl(int $produtoId): ?string
    {
        $caminho = DB::table($this->tblProdImgs)
            ->where('produto_id', $produtoId)
            ->where('principal', 1)
            ->value('caminho');

        if (!$caminho) return null;

        $rel = ltrim(Storage::url('produtos/' . $produtoId . '/' . ltrim($caminho, '/')), '/');
        return URL::to('/') . '/' . $rel;
    }

    public function buscarProdutos(Request $r)
    {
        $q = trim((string) $r->get('q', ''));
        if ($q === '') return [];

        $pi = DB::table($this->tblProdImgs . ' as pi')
            ->select('pi.produto_id', 'pi.caminho')
            ->where('pi.principal', 1);

        $rows = DB::table($this->tblProdutos . ' as p')
            ->leftJoinSub($pi, 'img', fn($j) => $j->on('img.produto_id', '=', 'p.id'))
            ->select(
                'p.id',
                'p.sku',
                'p.nome_descricao',
                'p.apelido',
                'img.caminho as img_caminho'
            )
            ->where('p.id_status', 1)
            ->where(function ($w) use ($q) {
                $like = "%{$q}%";
                $w->where('p.sku', 'like', $like)
                    ->orWhere('p.nome_descricao', 'like', $like)
                    ->orWhere('p.apelido', 'like', $like);
            })
            ->orderBy('p.nome_descricao')
            ->limit(30)
            ->get();

        $rows->transform(function ($p) {
            $p->image_url = $p->img_caminho
                ? URL::to('/') . '/' . ltrim(Storage::url('produtos/' . $p->id . '/' . ltrim($p->img_caminho, '/')), '/')
                : $this->produtoImageUrl((int)$p->id);
            return $p;
        });

        return $rows;
    }

    // NOTEIRO: endpoint opcional de busca ampla
    public function noteirosSelect2(Request $r)
    {
        $q         = trim((string) $r->get('q', ''));
        $produtoId = (int) $r->get('produto_id');

        $rows = DB::table($this->tblProdNoteiros . ' as pn')
            ->leftJoin($this->tblLocais . ' as l', 'l.id', '=', 'pn.local_id')
            ->leftJoin($this->tblGalpoes . ' as g', 'g.id', '=', 'pn.galpao_id')
            ->leftJoin($this->tblDepositos . ' as d', 'd.id', '=', 'pn.deposito_id')
            ->when($produtoId > 0, fn($w) => $w->where('pn.produto_id', $produtoId))
            ->when($q !== '', fn($w) => $w->where('pn.' . $this->colNoteiro, 'like', "%{$q}%"))
            ->select([
                DB::raw('pn.' . $this->colNoteiro . ' as id_noteiro'),
                'pn.status',
                'd.nome as deposito',
                'g.nome as galpao',
                'l.rua',
                'l.local',
            ])
            ->groupBy('id_noteiro', 'pn.status', 'd.nome', 'g.nome', 'l.rua', 'l.local')
            ->orderBy('id_noteiro')
            ->limit(30)
            ->get();

        $results = $rows->map(function ($r) {
            $onde = trim(implode(' / ', array_filter([$r->deposito, $r->galpao, $r->rua, $r->local])));
            $txt  = $r->id_noteiro . ($onde ? " — {$onde}" : '') . " · {$r->status}";
            return ['id' => $r->id_noteiro, 'text' => $txt];
        });

        return response()->json(['results' => $results]);
    }

    public function resumoProduto(Request $r)
    {
        $produtoId  = (int) $r->get('produto_id');
        $dtIni      = $r->get('dt_ini'); // YYYY-MM-DD (opcional)
        $dtFim      = $r->get('dt_fim'); // YYYY-MM-DD (opcional)
        $noteiroId  = trim((string)$r->get('noteiro_id', '')); // compat

        if (!$produtoId) {
            return response()->json(['ok' => false, 'message' => 'produto_id obrigatório'], 422);
        }

        /* =========================
       1) TOTAIS GERAIS
       ========================= */
        // Movimentações (somente autorizadas)
        // - Entradas:   apenas 'E'
        // - Saídas:     apenas 'S'
        // - Físico:     E/TE (+) e S/TS (-)
        $subMovTotais = DB::table($this->tblLanc . ' as le')
            ->where('le.produto_id', $produtoId)
            ->where('le.autoriza', 1)
            ->when($dtIni, fn($q) => $q->whereDate('le.created_at', '>=', $dtIni))
            ->when($dtFim, fn($q) => $q->whereDate('le.created_at', '<=', $dtFim))
            ->selectRaw("
            COALESCE(SUM(CASE WHEN le.tipo = 'E' THEN le.qtd END), 0) AS tot_entrada,
            COALESCE(SUM(CASE WHEN le.tipo = 'S' THEN le.qtd END), 0) AS tot_saida,
            COALESCE(SUM(CASE 
                WHEN le.tipo IN ('E','TE') THEN  le.qtd
                WHEN le.tipo IN ('S','TS') THEN -le.qtd
                ELSE 0 END
            ),0) AS fisico
        ");

        // Reservas (todas do produto; normalmente sem período)
        $subResTotais = DB::table($this->tblReservas . ' as r')
            ->where('r.id_produto', $produtoId)
            ->selectRaw('COALESCE(SUM(r.qtd_reservada),0) as reservado');

        $totaisRow = DB::query()
            ->fromSub($subMovTotais, 'm')
            ->crossJoinSub($subResTotais, 'r')
            ->selectRaw("
            m.tot_entrada,
            m.tot_saida,
            m.fisico,
            r.reservado,
            m.fisico AS disponivel   -- disponível = físico (sem abater reserva)
        ")
            ->first();

        $totaisGerais = [
            'entradas'   => (float) ($totaisRow->tot_entrada ?? 0),
            'saidas'     => (float) ($totaisRow->tot_saida   ?? 0),
            'fisico'     => (float) ($totaisRow->fisico      ?? 0),
            'reservado'  => (float) ($totaisRow->reservado   ?? 0),
            'disponivel' => (float) ($totaisRow->disponivel  ?? 0),
        ];

        /* ============================================================
       2) RESUMO POR ENDEREÇO (Depósito/Galpão/Local)
       ============================================================ */
        $mov = DB::table($this->tblLanc . ' as le')
            ->join($this->tblLocais    . ' as l', 'l.id', '=', 'le.local_id')
            ->join($this->tblGalpoes   . ' as g', 'g.id', '=', 'l.galpao_id')
            ->join($this->tblDepositos . ' as d', 'd.id', '=', 'g.deposito_id')
            ->where('le.produto_id', $produtoId)
            ->where('le.autoriza', 1)
            ->when($dtIni, fn($q) => $q->whereDate('le.created_at', '>=', $dtIni))
            ->when($dtFim, fn($q) => $q->whereDate('le.created_at', '<=', $dtFim))
            // (opcional) filtro por noteiro (compat)
            ->when($noteiroId !== '', function ($q) use ($produtoId, $noteiroId) {
                $q->whereExists(function ($qq) use ($produtoId, $noteiroId) {
                    $qq->selectRaw('1')
                        ->from($this->tblProdNoteiros . ' as pn')
                        ->whereColumn('pn.local_id', 'le.local_id')
                        ->where('pn.produto_id', $produtoId)
                        ->where('pn.' . $this->colNoteiro, $noteiroId);
                });
            })
            ->select(
                'd.id as deposito_id',
                'd.nome as deposito',
                'g.id as galpao_id',
                'g.nome as galpao',
                'l.id as local_id',
                'l.rua',
                'l.local',
                // Entradas: apenas E
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo = 'E' THEN le.qtd END), 0) AS entradas"),
                // Saídas: S + TS  <<<<<<<<<<<<<<<<<<<<<< AJUSTE AQUI
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo IN ('S','TS') THEN le.qtd END), 0) AS saidas"),
                // Físico: (E/TE) - (S/TS)
                DB::raw("COALESCE(SUM(CASE
            WHEN le.tipo IN ('E','TE') THEN  le.qtd
            WHEN le.tipo IN ('S','TS') THEN -le.qtd
            ELSE 0 END),0) AS estoque_fisico")
            )
            ->groupBy('d.id', 'd.nome', 'g.id', 'g.nome', 'l.id', 'l.rua', 'l.local');

        // Reservas por local (separado)
        $res = DB::table($this->tblReservas . ' as r')
            ->where('r.id_produto', $produtoId)
            ->select('r.local_id', DB::raw('COALESCE(SUM(r.qtd_reservada),0) as reservado'))
            ->groupBy('r.local_id');

        // Base com cálculos por linha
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
                DB::raw('m.entradas'),
                DB::raw('m.saidas'),
                DB::raw('m.estoque_fisico'),
                DB::raw('COALESCE(res.reservado,0) as reservado'),
                DB::raw('m.estoque_fisico as saldo_disponivel') // disponível = físico
            );

        $rows = DB::query()
            ->fromSub($base, 'x')
            ->orderBy('x.deposito')
            ->orderBy('x.galpao')
            ->orderBy('x.rua')
            ->orderBy('x.local')
            ->get()
            ->map(function ($r) {
                $r->entradas         = (float) $r->entradas;
                $r->saidas           = (float) $r->saidas;
                $r->estoque_fisico   = (float) $r->estoque_fisico;
                $r->reservado        = (float) $r->reservado;
                $r->saldo_disponivel = (float) $r->saldo_disponivel;
                return $r;
            });

        // Totais das colunas (soma direta das linhas)
        $totaisResumo = DB::query()
            ->fromSub($base, 't')
            ->where('t.deposito_id', '<>', 8)  // <<<<<<<<<<<<<< IGNORA DEPÓSITO 8
            ->selectRaw('
        COALESCE(SUM(t.entradas),0)         as entradas,
        COALESCE(SUM(t.saidas),0)           as saidas,
        COALESCE(SUM(t.estoque_fisico),0)   as fisico,
        COALESCE(SUM(t.reservado),0)        as reservado,
        COALESCE(SUM(t.saldo_disponivel),0) as disponivel,
        COUNT(*)                             as enderecos
    ')
            ->first();

        /* ===== 3) Produto (imagem principal) ===== */
        $produto = DB::table($this->tblProdutos . ' as p')
            ->select('p.id', 'p.sku', 'p.nome_descricao as nome', 'p.apelido')
            ->where('p.id', $produtoId)
            ->first();

        if ($produto) {
            $produto->image_url = $this->produtoImageUrl((int)$produto->id);
        }

        return response()->json([
            'ok'               => true,
            'produto'          => $produto,
            'resumo_enderecos' => $rows,
            'totais_gerais'    => $totaisGerais,
            'totais_resumo'    => [
                'entradas'   => (float) ($totaisResumo->entradas   ?? 0),
                'saidas'     => (float) ($totaisResumo->saidas     ?? 0),
                'fisico'     => (float) ($totaisResumo->fisico     ?? 0),
                'reservado'  => (float) ($totaisResumo->reservado  ?? 0),
                'disponivel' => (float) ($totaisResumo->disponivel ?? 0),
                'enderecos'  => (int)   ($totaisResumo->enderecos  ?? 0),
            ],
            'filtros'          => [
                'noteiro_id' => $noteiroId ?: null,
                'dt_ini'     => $dtIni ?: null,
                'dt_fim'     => $dtFim ?: null,
            ],
        ]);
    }




    protected function saldoDisponivelLocal(int $localId, int $produtoId): float
    {
        $fisico = DB::table($this->tblLanc)
            ->where('local_id', $localId)
            ->where('produto_id', $produtoId)
            ->where('autoriza', 1)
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

        $v = Validator::make($data, [
            'produto_id'        => 'required|integer',
            'endereco_origem'   => 'nullable|integer',
            'endereco_destino'  => 'nullable|integer',
            'galpao_origem_id'  => 'nullable|integer',
            'galpao_destino_id' => 'nullable|integer',
            'qtd'               => 'nullable|numeric|min:0.0001',
            'obs'               => 'required|string|min:3|max:500',
            'data_movimento'    => 'nullable|string',
            // múltiplos noteiros:
            'noteiro_ids'       => 'array',
            'noteiro_ids.*'     => 'string'
        ], [
            'obs.required' => 'Informe o motivo da transferência.',
        ]);

        if ($v->fails()) {
            return response()->json(['ok' => false, 'errors' => $v->errors()], 422);
        }

        // normalização da data_movimento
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
            return response()->json(['ok' => false, 'message' => 'Data do movimento inválida.'], 422);
        }

        $produtoId  = (int) $data['produto_id'];
        $obs        = trim($data['obs']);

        $endOrig    = (int) ($data['endereco_origem']   ?? 0);
        $galpOrig   = (int) ($data['galpao_origem_id']  ?? 0);
        $endDest    = (int) ($data['endereco_destino']  ?? 0);
        $galpDest   = (int) ($data['galpao_destino_id'] ?? 0);

        // aceita legado noteiro_id OU o novo noteiro_ids[]
        $noteiroIds = [];
        if ($r->has('noteiro_ids')) {
            $noteiroIds = (array) $r->input('noteiro_ids', []);
        } elseif ($r->filled('noteiro_id')) {
            $noteiroIds = [(string) $r->input('noteiro_id')];
        }
        // normaliza
        $noteiroIds = array_values(array_filter(array_map('strval', $noteiroIds)));

        if ($endOrig <= 0 && $galpOrig <= 0) {
            return response()->json(['ok' => false, 'message' => 'Informe a origem (local ou galpão).'], 422);
        }
        if ($endDest <= 0 && $galpDest <= 0) {
            return response()->json(['ok' => false, 'message' => 'Informe o destino (local ou galpão).'], 422);
        }

        // Resolve locais (GERAL quando só vier galpão)
        $localOrig = $endOrig > 0 ? $endOrig : $this->getOrCreateLocalGeral($galpOrig);
        $localDest = $endDest > 0 ? $endDest : $this->getOrCreateLocalGeral($galpDest);

        if ($localOrig === $localDest) {
            return response()->json(['ok' => false, 'message' => 'Origem e destino precisam ser diferentes.'], 422);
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

        // saldo disponível na origem
        $saldoOrigem = $this->saldoDisponivelLocal($localOrig, $produtoId);

        // quantidade solicitada: nº de noteiros (se houver) ou qtd do formulário
        $qtdReq = $noteiroIds ? count($noteiroIds) : (float) ($data['qtd'] ?? 0);
        if ($qtdReq <= 0) {
            return response()->json(['ok' => false, 'message' => 'Informe uma quantidade válida ou selecione noteiros.'], 422);
        }
        if ($qtdReq > $saldoOrigem + 1e-9) {
            return response()->json(['ok' => false, 'message' => "Saldo insuficiente no local de origem. Solicitado {$qtdReq}, disponível {$saldoOrigem}."], 422);
        }

        // validação dos noteiros (quando informados)
        $noteirosRows = collect();
        if ($noteiroIds) {
            $noteirosRows = DB::table($this->tblProdNoteiros . ' as pn')
                ->select(
                    'pn.id',
                    'pn.' . $this->colNoteiro . ' as id_noteiro',
                    'pn.local_id',
                    'pn.galpao_id',
                    'pn.deposito_id',
                    'pn.status'
                )
                ->where('pn.produto_id', $produtoId)
                ->whereIn('pn.' . $this->colNoteiro, $noteiroIds)
                ->get();

            if ($noteirosRows->count() !== count($noteiroIds)) {
                return response()->json(['ok' => false, 'message' => 'Um ou mais noteiros informados não pertencem ao produto.'], 422);
            }
            foreach ($noteirosRows as $pn) {
                if ((int)$pn->local_id !== (int)$localOrig) {
                    return response()->json(['ok' => false, 'message' => "O noteiro {$pn->id_noteiro} não está no endereço de origem selecionado."], 422);
                }
                $status = strtolower((string)$pn->status);
                if ($status && $status !== 'em_estoque') {
                    return response()->json(['ok' => false, 'message' => "O noteiro {$pn->id_noteiro} não está elegível (status atual: {$pn->status})."], 422);
                }
            }
        }

        $tipoDest = in_array((int)$dest->dep, [8], true) ? 'S' : 'TE';
        $now = now();

        DB::beginTransaction();
        try {
            // 1) Uma TS na origem com a quantidade total
            $tsId = DB::table($this->tblLanc)->insertGetId([
                'produto_id'            => $produtoId,
                'deposito_id'           => $orig->dep,
                'galpao_id'             => $orig->galpao,
                'local_id'              => $localOrig,
                'tipo'                  => 'TS',
                'qtd'                   => $qtdReq,
                'data_movimento'        => $dataMov,
                'obc_lanc'              => $obs,
                'transfer_dest_local'   => $localDest,
                'noteiro_id'            => null,           // consolidada na origem
                'autoriza'              => 1,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            if ($noteiroIds) {
                // 2) Um destino por noteiro (qtd = 1), com noteiro_id preenchido
                foreach ($noteirosRows as $pn) {
                    $teId = DB::table($this->tblLanc)->insertGetId([
                        'produto_id'            => $produtoId,
                        'deposito_id'           => $dest->dep,
                        'galpao_id'             => $dest->galpao,
                        'local_id'              => $localDest,
                        'tipo'                  => $tipoDest,
                        'qtd'                   => 1,
                        'data_movimento'        => $dataMov,
                        'obc_lanc'              => $obs,
                        'transfer_origem_local' => $localOrig,
                        'noteiro_id'            => $pn->id_noteiro, // <- aqui
                        'autoriza'              => 1,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]);

                    // atualiza endereço e status do noteiro
                    $novoStatus = ($tipoDest === 'S') ? 'baixado' : 'em_estoque';
                    DB::table($this->tblProdNoteiros)
                        ->where('produto_id', $produtoId)
                        ->where($this->colNoteiro, $pn->id_noteiro)
                        ->update([
                            'deposito_id'   => $dest->dep,
                            'galpao_id'     => $dest->galpao,
                            'local_id'      => $localDest,
                            'lancamento_id' => $teId,
                            'status'        => $novoStatus,
                            'updated_at'    => $now,
                        ]);
                }
            } else {
                // 2') Sem noteiros: um único destino com a qtd solicitada
                DB::table($this->tblLanc)->insertGetId([
                    'produto_id'            => $produtoId,
                    'deposito_id'           => $dest->dep,
                    'galpao_id'             => $dest->galpao,
                    'local_id'              => $localDest,
                    'tipo'                  => $tipoDest,
                    'qtd'                   => (float) ($data['qtd'] ?? 0),
                    'data_movimento'        => $dataMov,
                    'obc_lanc'              => $obs,
                    'transfer_origem_local' => $localOrig,
                    'noteiro_id'            => null,
                    'autoriza'              => 1,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
            }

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
        $noteiroId = trim((string)$r->get('noteiro_id', '')); // mantido p/ compat (não precisa usar)

        if (!$produtoId) {
            return response()->json(['ok' => false, 'message' => 'produto_id obrigatório'], 422);
        }

        // Saldo inicial — SOMENTE AUTORIZADOS (usar EXISTS p/ fugir de IN(..) LIMIT)
        $saldoInicialQuery = DB::table($this->tblLanc . ' as le')
            ->where('le.produto_id', $produtoId)
            ->where('le.autoriza', 1);

        if ($dtIni) {
            $saldoInicialQuery->whereDate('le.created_at', '<', $dtIni);
        } else {
            $saldoInicialQuery->whereRaw('1=0'); // sem dt_ini => saldo inicial = 0
        }

        if ($noteiroId !== '') {
            $saldoInicialQuery->whereExists(function ($q) use ($produtoId, $noteiroId) {
                $q->selectRaw('1')
                    ->from($this->tblProdNoteiros . ' as pn')
                    ->whereColumn('pn.local_id', 'le.local_id')
                    ->where('pn.produto_id', $produtoId)
                    ->where('pn.' . $this->colNoteiro, $noteiroId);
            });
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

        // Movimentos do período — SOMENTE AUTORIZADOS
        $mov = DB::table($this->tblLanc . ' as le')
            ->join($this->tblLocais . ' as l', 'l.id', '=', 'le.local_id')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->join($this->tblDepositos . ' as d', 'd.id', '=', 'g.deposito_id')
            ->where('le.produto_id', $produtoId)
            ->where('le.autoriza', 1)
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

        if ($noteiroId !== '') {
            $mov->whereExists(function ($q) use ($produtoId, $noteiroId) {
                $q->selectRaw('1')
                    ->from($this->tblProdNoteiros . ' as pn')
                    ->whereColumn('pn.local_id', 'le.local_id')
                    ->where('pn.produto_id', $produtoId)
                    ->where('pn.' . $this->colNoteiro, $noteiroId);
            });
        }

        $mov->orderBy('le.created_at')->orderBy('le.id');

        $rows = $mov->get();

        // Monta linhas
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
            $pairKey      = in_array($r->tipo, ['TS', 'TE'], true) ? $makeKey($r) : null;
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

            $entrada = in_array($r->tipo, ['E', 'TE'], true) ? (float)$r->qtd : null;
            $saida   = in_array($r->tipo, ['S', 'TS'], true) ? (float)$r->qtd : null;

            if ($entrada !== null) $saldo += $entrada;
            if ($saida   !== null) $saldo -= $saida;

            $out[] = [
                'hora'          => $r->hora,
                'data'          => \Carbon\Carbon::parse($r->created_at)->format('d/m/Y H:i'),
                'operacao'      => $operacao,
                'deposito'      => $r->deposito,
                'galpao'        => $r->galpao,
                'rua'           => $r->rua ?? '-',
                'local'         => $r->local ?? '-',
                'entrada'       => $entrada,
                'saida'         => $saida,
                'saldo'         => $saldo,
                'pair_key'      => $pairKey,
                'transfer_kind' => $transferKind
            ];
        }

        return response()->json([
            'ok'        => true,
            'historico' => $out,
            'filtros'   => ['noteiro_id' => $noteiroId ?: null],
        ]);
    }
}
