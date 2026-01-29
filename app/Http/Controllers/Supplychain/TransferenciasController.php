<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\URL;

class TransferenciasController extends Controller
{
    private string $tblLanc       = 'lancamento_estoque_nv';
    private string $tblReservas   = 'reservas_estoque';
    private string $tblLocais     = 'locais';
    private string $tblGalpoes    = 'galpoes';
    private string $tblDepositos  = 'depositos';
    private string $tblProdutos   = 'produtos';
    private string $tblProdImgs   = 'produto_imagens';

    private string $tblProdNoteiros = 'produto_noteiros';
    private string $colNoteiro      = 'id_noteiro';

    private array $depositosConsumo = [4, 7];
    private int $depExcecao = 4;
    private int $galpExcecao = 9;

    // ✅ views (ajuste aqui se o seu path for outro)
    private string $viewFull    = 'supplyChain.movimentacao.transferencia.index';
    private string $viewPartial = 'estoque.transferencias.partials.index';

    private function entraNosTotais(int $depositoId, int $galpaoId): bool
    {
        if (!in_array($depositoId, $this->depositosConsumo, true)) return true;
        return ($depositoId === $this->depExcecao && $galpaoId === $this->galpExcecao);
    }

    private function normalizeDate(?string $d): ?string
    {
        $d = trim((string)$d);
        if ($d === '') return null;

        try {
            if (str_contains($d, '/')) return Carbon::createFromFormat('d/m/Y', $d)->format('Y-m-d');
            return Carbon::parse($d)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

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

    public function listarDepositos()
    {
        return response()->json(
            DB::table($this->tblDepositos)->select('id', 'nome')->orderBy('nome')->get()
        );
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

    public function enderecosPorDeposito(Request $request, $depositoId = null)
    {
        $depositoId = (int)(
            $depositoId
            ?? $request->route('depositoId')
            ?? $request->route('deposito')
            ?? $request->query('depositoId')
            ?? $request->query('deposito')
            ?? 0
        );

        if ($depositoId <= 0) return response()->json([]);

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
                      WHEN l.id IS NULL THEN g.nome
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

    public function noteirosPorEndereco(Request $r)
    {
        $produtoId = (int)$r->get('produto_id');
        $depId     = (int)$r->get('deposito_id');
        $galpId    = (int)$r->get('galpao_id');
        $localId   = (int)$r->get('local_id');
        $q         = trim((string)$r->get('q', ''));

        if (!$produtoId || !$depId || !$galpId || !$localId) {
            return response()->json(['results' => []]);
        }

        $rows = DB::table($this->tblProdNoteiros . ' as pn')
            ->selectRaw(
                'pn.' . $this->colNoteiro . ' as id, ' .
                'CONCAT(pn.' . $this->colNoteiro . ', " — ", COALESCE(pn.status,"em_estoque")) as text, ' .
                'pn.status'
            )
            ->where('pn.produto_id', $produtoId)
            ->where('pn.deposito_id', $depId)
            ->where('pn.galpao_id', $galpId)
            ->where('pn.local_id',  $localId)
            // ✅ mantém compatível com o JS e com o STORE (que agora aceita os dois)
            ->whereIn('pn.status', ['em_estoque', 'disponivel'])
            ->when($q !== '', fn($w) => $w->where('pn.' . $this->colNoteiro, 'like', "%{$q}%"))
            ->orderBy('pn.' . $this->colNoteiro)
            ->limit(50)
            ->get();

        return response()->json(['results' => $rows]);
    }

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

    public function index(Request $r)
    {
        $depositos = DB::table($this->tblDepositos)
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        if ($r->boolean('partial') || $r->ajax()) {
            return response()->view($this->viewPartial, compact('depositos'));
        }

        return view($this->viewFull, compact('depositos'));
    }

    public function buscarProdutos(Request $r)
    {
        $q = trim((string)$r->get('q', ''));
        if ($q === '') return response()->json([]);

        $pi = DB::table($this->tblProdImgs . ' as pi')
            ->select('pi.produto_id', 'pi.caminho')
            ->where('pi.principal', 1);

        $rows = DB::table($this->tblProdutos . ' as p')
            ->leftJoinSub($pi, 'img', fn($j) => $j->on('img.produto_id', '=', 'p.id'))
            ->select('p.id', 'p.sku', 'p.nome_descricao', 'p.apelido', 'img.caminho as img_caminho')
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

        return response()->json($rows);
    }

    public function noteirosSelect2(Request $r)
    {
        $q         = trim((string)$r->get('q', ''));
        $produtoId = (int)$r->get('produto_id');

        if ($q === '' && !$produtoId) {
            return response()->json(['results' => []]);
        }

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
            ->orderBy('id_noteiro')
            ->limit(30)
            ->get();

        $results = $rows->map(function ($r) {
            $onde = trim(implode(' / ', array_filter([$r->deposito, $r->galpao, $r->rua, $r->local])));
            $status = $r->status ?: 'sem_status';
            $txt = $r->id_noteiro . ($onde ? " — {$onde}" : '') . " • {$status}";
            return ['id' => $r->id_noteiro, 'text' => $txt, 'status' => $status];
        });

        return response()->json(['results' => $results]);
    }

    public function resumoProduto(Request $r)
    {
        $produtoId = (int)$r->get('produto_id');
        $dtIni     = $this->normalizeDate($r->get('dt_ini'));
        $dtFim     = $this->normalizeDate($r->get('dt_fim'));
        $noteiroId = trim((string)$r->get('noteiro_id', ''));

        if (!$produtoId && $noteiroId !== '') {
            $produtoId = (int)DB::table($this->tblProdNoteiros)
                ->where($this->colNoteiro, $noteiroId)
                ->value('produto_id');
        }

        if (!$produtoId) {
            return response()->json(['ok' => false, 'message' => 'Informe um produto ou um ID único válido.'], 422);
        }

        if ($produtoId && $noteiroId !== '') {
            $ok = DB::table($this->tblProdNoteiros)
                ->where('produto_id', $produtoId)
                ->where($this->colNoteiro, $noteiroId)
                ->exists();

            if (!$ok) {
                return response()->json(['ok' => false, 'message' => 'O ID único informado não pertence ao produto selecionado.'], 422);
            }
        }

        $produto = DB::table($this->tblProdutos . ' as p')
            ->select('p.id', 'p.sku', 'p.nome_descricao as nome', 'p.apelido')
            ->where('p.id', $produtoId)
            ->first();

        if ($produto) {
            $produto->image_url = $this->produtoImageUrl((int)$produto->id);
        }

        $temControleNoteiro = DB::table($this->tblProdNoteiros)->where('produto_id', $produtoId)->exists();

        $mov = DB::table($this->tblLanc . ' as le')
            ->join($this->tblDepositos . ' as d', 'd.id', '=', 'le.deposito_id')
            ->join($this->tblGalpoes   . ' as g', 'g.id', '=', 'le.galpao_id')
            ->leftJoin($this->tblLocais . ' as l', 'l.id', '=', 'le.local_id')
            ->where('le.produto_id', $produtoId)
            ->where('le.autoriza', 1)
            ->when($dtIni, fn($q) => $q->whereDate('le.created_at', '>=', $dtIni))
            ->when($dtFim, fn($q) => $q->whereDate('le.created_at', '<=', $dtFim))
            ->groupBy('d.id', 'd.nome', 'g.id', 'g.nome', 'l.id', 'l.rua', 'l.local')
            ->select(
                'd.id as deposito_id',
                'd.nome as deposito',
                'g.id as galpao_id',
                'g.nome as galpao',
                DB::raw('l.id as endereco_id'),
                'l.rua',
                'l.local',
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo='E'  THEN le.qtd END),0) as ent_e"),
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo='TE' THEN le.qtd END),0) as ent_te"),
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo='S'  THEN le.qtd END),0) as sai_s"),
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo='TS' THEN le.qtd END),0) as sai_ts"),
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo IN ('E','TE') THEN le.qtd END),0) as entradas_total"),
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo IN ('S','TS') THEN le.qtd END),0) as saidas_total"),
                DB::raw("COALESCE(SUM(CASE WHEN le.tipo IN ('E','TE') THEN le.qtd WHEN le.tipo IN ('S','TS') THEN -le.qtd ELSE 0 END),0) as estoque_fisico")
            );

        $res = DB::table($this->tblReservas . ' as r')
            ->where('r.id_produto', $produtoId)
            ->groupBy('r.local_id')
            ->select('r.local_id', DB::raw('COALESCE(SUM(r.qtd_reservada),0) as reservado'));

        $rows = DB::query()
            ->fromSub($mov, 'm')
            ->leftJoinSub($res, 'res', 'res.local_id', '=', 'm.endereco_id')
            ->select(
                'm.deposito_id',
                'm.deposito',
                'm.galpao_id',
                'm.galpao',
                'm.endereco_id',
                'm.rua',
                'm.local',
                'm.ent_e',
                'm.ent_te',
                'm.sai_s',
                'm.sai_ts',
                'm.entradas_total',
                'm.saidas_total',
                'm.estoque_fisico',
                DB::raw('COALESCE(res.reservado,0) as reservado'),
                DB::raw('(m.estoque_fisico - COALESCE(res.reservado,0)) as saldo_disponivel')
            )
            ->orderBy('m.deposito')
            ->orderBy('m.galpao')
            ->orderBy('m.rua')
            ->orderBy('m.local')
            ->get()
            ->map(function ($r) {
                foreach (['ent_e', 'ent_te', 'sai_s', 'sai_ts', 'entradas_total', 'saidas_total', 'estoque_fisico', 'reservado', 'saldo_disponivel'] as $k) {
                    $r->$k = (float)($r->$k ?? 0);
                }
                $r->rua = $r->rua ?? '-';
                $r->local = $r->local ?? '-';
                return $r;
            });

        $totaisGerais = [
            'ent_e'          => (float)$rows->sum('ent_e'),
            'ent_te'         => (float)$rows->sum('ent_te'),
            'sai_s'          => (float)$rows->sum('sai_s'),
            'sai_ts'         => (float)$rows->sum('sai_ts'),
            'entradas_total' => (float)$rows->sum('entradas_total'),
            'saidas_total'   => (float)$rows->sum('saidas_total'),
            'fisico'         => (float)$rows->sum('estoque_fisico'),
            'reservado'      => (float)$rows->sum('reservado'),
            'disponivel'     => (float)$rows->sum('saldo_disponivel'),
        ];

        $considerados = $rows->filter(fn($x) => $this->entraNosTotais((int)$x->deposito_id, (int)$x->galpao_id));
        $totaisResumo = [
            'ent_e'          => (float)$considerados->sum('ent_e'),
            'ent_te'         => (float)$considerados->sum('ent_te'),
            'sai_s'          => (float)$considerados->sum('sai_s'),
            'sai_ts'         => (float)$considerados->sum('sai_ts'),
            'entradas_total' => (float)$considerados->sum('entradas_total'),
            'saidas_total'   => (float)$considerados->sum('saidas_total'),
            'fisico'         => (float)$considerados->sum('estoque_fisico'),
            'reservado'      => (float)$considerados->sum('reservado'),
            'disponivel'     => (float)$considerados->sum('saldo_disponivel'),
            'enderecos'      => (int)$considerados->count(),
        ];

        $showHint = $rows->contains(
            fn($x) =>
            in_array((int)$x->deposito_id, $this->depositosConsumo, true) &&
            !$this->entraNosTotais((int)$x->deposito_id, (int)$x->galpao_id)
        );

        return response()->json([
            'ok'                   => true,
            'produto'              => $produto,
            'tem_controle_noteiro' => (bool)$temControleNoteiro,
            'resumo_enderecos'     => $rows,
            'totais_gerais'        => $totaisGerais,
            'totais_resumo'        => $totaisResumo,
            'show_dep_hint'        => $showHint,
            'filtros'              => [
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
            'noteiro_ids'       => 'array',
            'noteiro_ids.*'     => 'string',
        ], [
            'obs.required' => 'Informe o motivo da transferência.',
        ]);

        if ($v->fails()) return response()->json(['ok' => false, 'errors' => $v->errors()], 422);

        $dataMov = $this->normalizeDate($r->input('data_movimento')) ?: now()->toDateString();

        $produtoId = (int)$data['produto_id'];
        $obs       = trim($data['obs']);

        $endOrig   = (int)($data['endereco_origem']   ?? 0);
        $galpOrig  = (int)($data['galpao_origem_id']  ?? 0);
        $endDest   = (int)($data['endereco_destino']  ?? 0);
        $galpDest  = (int)($data['galpao_destino_id'] ?? 0);

        $noteiroIds = [];
        if ($r->has('noteiro_ids')) $noteiroIds = (array)$r->input('noteiro_ids', []);
        elseif ($r->filled('noteiro_id')) $noteiroIds = [(string)$r->input('noteiro_id')];

        $noteiroIds = array_values(array_unique(array_filter(array_map('strval', $noteiroIds))));

        $temControleNoteiro = DB::table($this->tblProdNoteiros)->where('produto_id', $produtoId)->exists();
        if ($temControleNoteiro && empty($noteiroIds)) {
            return response()->json([
                'ok' => false,
                'message' => 'Este produto possui controle por ID único. Selecione um ou mais ID únicos para efetivar a transferência.'
            ], 422);
        }

        if ($endOrig <= 0 && $galpOrig <= 0) return response()->json(['ok' => false, 'message' => 'Informe a origem (local ou galpão).'], 422);
        if ($endDest <= 0 && $galpDest <= 0) return response()->json(['ok' => false, 'message' => 'Informe o destino (local ou galpão).'], 422);

        $localOrig = $endOrig > 0 ? $endOrig : $this->getOrCreateLocalGeral($galpOrig);
        $localDest = $endDest > 0 ? $endDest : $this->getOrCreateLocalGeral($galpDest);

        if ($localOrig === $localDest) return response()->json(['ok' => false, 'message' => 'Origem e destino precisam ser diferentes.'], 422);

        $orig = DB::table($this->tblLocais . ' as l')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->select('g.deposito_id as dep', 'g.id as galpao')
            ->where('l.id', $localOrig)->first();

        $dest = DB::table($this->tblLocais . ' as l')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->select('g.deposito_id as dep', 'g.id as galpao')
            ->where('l.id', $localDest)->first();

        if (!$orig || !$dest) return response()->json(['ok' => false, 'message' => 'Endereço de origem ou destino inválido.'], 422);

        $saldoOrigem = $this->saldoDisponivelLocal($localOrig, $produtoId);

        // ✅ SE TEM CONTROLE POR NOTEIRO, QTD = COUNT(noteiro_ids)
        $qtdReq = $temControleNoteiro ? count($noteiroIds) : (float)($data['qtd'] ?? 0);

        if ($qtdReq <= 0) return response()->json(['ok' => false, 'message' => 'Informe uma quantidade válida ou selecione noteiros.'], 422);

        if ($qtdReq > $saldoOrigem + 1e-9) {
            return response()->json([
                'ok' => false,
                'message' => "Saldo insuficiente no local de origem. Solicitado {$qtdReq}, disponível {$saldoOrigem}."
            ], 422);
        }

        $noteirosRows = collect();
        if (!empty($noteiroIds)) {
            $noteirosRows = DB::table($this->tblProdNoteiros . ' as pn')
                ->select('pn.id', DB::raw('pn.' . $this->colNoteiro . ' as id_noteiro'), 'pn.local_id', 'pn.status')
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

                // ✅ CORREÇÃO: aceitar "disponivel" também (alinhado com noteirosPorEndereco)
                $status = strtolower((string)$pn->status);
                if ($status && !in_array($status, ['em_estoque', 'disponivel'], true)) {
                    return response()->json(['ok' => false, 'message' => "O noteiro {$pn->id_noteiro} não está elegível (status atual: {$pn->status})."], 422);
                }
            }
        }

        // ✅ define tipo no destino
        if ((int)$dest->dep === 4 && (int)$dest->galpao === 9) $tipoDest = 'TE';
        elseif (in_array((int)$dest->dep, [4, 7], true)) $tipoDest = 'S';
        else $tipoDest = 'TE';

        $now = now();

        DB::beginTransaction();
        try {
            if ($noteirosRows->isNotEmpty()) {
                foreach ($noteirosRows as $pn) {
                    $idUnico = (string)$pn->id_noteiro;

                    DB::table($this->tblLanc)->insertGetId([
                        'produto_id'          => $produtoId,
                        'deposito_id'         => $orig->dep,
                        'galpao_id'           => $orig->galpao,
                        'local_id'            => $localOrig,
                        'tipo'                => 'TS',
                        'qtd'                 => 1,
                        'data_movimento'      => $dataMov,
                        'obc_lanc'            => $obs,
                        'transfer_dest_local' => $localDest,
                        'noteiro_id'          => $idUnico,
                        'autoriza'            => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ]);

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
                        'noteiro_id'            => $idUnico,
                        'autoriza'              => 1,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]);

                    $novoStatus = ($tipoDest === 'S') ? 'baixado' : 'em_estoque';

                    DB::table($this->tblProdNoteiros)
                        ->where('produto_id', $produtoId)
                        ->where($this->colNoteiro, $idUnico)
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
                DB::table($this->tblLanc)->insertGetId([
                    'produto_id'          => $produtoId,
                    'deposito_id'         => $orig->dep,
                    'galpao_id'           => $orig->galpao,
                    'local_id'            => $localOrig,
                    'tipo'                => 'TS',
                    'qtd'                 => (float)$qtdReq,
                    'data_movimento'      => $dataMov,
                    'obc_lanc'            => $obs,
                    'transfer_dest_local' => $localDest,
                    'noteiro_id'          => null,
                    'autoriza'            => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);

                DB::table($this->tblLanc)->insertGetId([
                    'produto_id'            => $produtoId,
                    'deposito_id'           => $dest->dep,
                    'galpao_id'             => $dest->galpao,
                    'local_id'              => $localDest,
                    'tipo'                  => $tipoDest,
                    'qtd'                   => (float)$qtdReq,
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
            report($e);
            return response()->json(['ok' => false, 'message' => 'Falha ao salvar a transferência: ' . $e->getMessage()], 500);
        }
    }

    public function historicoProduto(Request $r)
    {
        $produtoId = (int)$r->get('produto_id');

        $dtIni     = $this->normalizeDate($r->get('dt_ini'));
        $dtFim     = $this->normalizeDate($r->get('dt_fim'));

        $noteiroId = trim((string)$r->get('noteiro_id', ''));

        $perPage = max(1, (int)$r->get('per_page', 50));
        $page    = max(1, (int)$r->get('page', 1));

        if (!$produtoId && $noteiroId !== '') {
            $produtoId = (int)DB::table($this->tblProdNoteiros)
                ->where($this->colNoteiro, $noteiroId)
                ->value('produto_id');
        }

        if (!$produtoId) {
            return response()->json(['ok' => false, 'message' => 'Informe um produto ou um ID único válido.'], 422);
        }

        if ($produtoId && $noteiroId !== '') {
            $ok = DB::table($this->tblProdNoteiros)
                ->where('produto_id', $produtoId)
                ->where($this->colNoteiro, $noteiroId)
                ->exists();

            if (!$ok) {
                return response()->json(['ok' => false, 'message' => 'O ID único informado não pertence ao produto.'], 422);
            }
        }

        // ============================================================
        // 1) HISTÓRICO POR ID ÚNICO (SEM PAGINAÇÃO)
        // ============================================================
        if ($noteiroId !== '') {
            $q = DB::table($this->tblLanc . ' as le')
                ->join($this->tblLocais . ' as l', 'l.id', '=', 'le.local_id')
                ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
                ->join($this->tblDepositos . ' as d', 'd.id', '=', 'g.deposito_id')
                ->leftJoin($this->tblProdNoteiros . ' as pn', 'pn.lancamento_id', '=', 'le.id')
                ->where('le.produto_id', $produtoId)
                ->where('le.autoriza', 1)
                ->where(function ($x) use ($noteiroId) {
                    $x->where('le.noteiro_id', $noteiroId)
                        ->orWhere('pn.' . $this->colNoteiro, $noteiroId);
                });

            if ($dtIni) $q->whereDate('le.created_at', '>=', $dtIni);
            if ($dtFim) $q->whereDate('le.created_at', '<=', $dtFim);

            $rows = $q->select([
                    'le.id',
                    'le.tipo',
                    'le.qtd',
                    'le.created_at',
                    'le.data_movimento',
                    'le.noteiro_id',
                    'le.obc_lanc',
                    'd.nome as deposito',
                    'g.nome as galpao',
                    DB::raw("COALESCE(l.rua,'-') as rua"),
                    DB::raw("COALESCE(l.local,'-') as local"),
                    DB::raw("COALESCE(pn.{$this->colNoteiro}, le.noteiro_id) as id_unico"),
                ])
                ->orderByRaw('le.created_at is null asc')
                ->orderByDesc('le.created_at')
                ->orderByDesc('le.id')
                ->get();

            $out = [];
            foreach ($rows as $r0) {
                $out[] = [
                    'hora'     => $r0->created_at ? Carbon::parse($r0->created_at)->format('Y-m-d H:00:00') : null,
                    'data'     => $r0->created_at ? Carbon::parse($r0->created_at)->format('d/m/Y H:i') : null,
                    'operacao' => $r0->tipo,
                    'tipo'     => $r0->tipo,
                    'deposito' => $r0->deposito,
                    'galpao'   => $r0->galpao,
                    'rua'      => $r0->rua,
                    'local'    => $r0->local,
                    'id_unico' => $r0->id_unico ?: null,
                    'entrada'  => in_array($r0->tipo, ['E', 'TE'], true) ? (float)$r0->qtd : null,
                    'saida'    => in_array($r0->tipo, ['S', 'TS'], true) ? (float)$r0->qtd : null,
                ];
            }

            return response()->json([
                'ok'        => true,
                'historico' => $out,
                'filtros'   => [
                    'noteiro_id' => $noteiroId,
                    'dt_ini'     => $dtIni ?: null,
                    'dt_fim'     => $dtFim ?: null,
                ]
            ]);
        }

        // ============================================================
        // 2) HISTÓRICO DO PRODUTO (PAGINADO)
        // ============================================================
        $base = DB::table($this->tblLanc . ' as le')
            ->join($this->tblLocais . ' as l', 'l.id', '=', 'le.local_id')
            ->join($this->tblGalpoes . ' as g', 'g.id', '=', 'l.galpao_id')
            ->join($this->tblDepositos . ' as d', 'd.id', '=', 'g.deposito_id')
            ->leftJoin($this->tblProdNoteiros . ' as pn', 'pn.lancamento_id', '=', 'le.id')
            ->where('le.produto_id', $produtoId)
            ->where('le.autoriza', 1);

        if ($dtIni) $base->whereDate('le.created_at', '>=', $dtIni);
        if ($dtFim) $base->whereDate('le.created_at', '<=', $dtFim);

        $total = (clone $base)->count();

        $rows = (clone $base)
            ->select([
                'le.id',
                'le.tipo',
                'le.qtd',
                'le.created_at',
                'le.data_movimento',
                'le.noteiro_id',
                'le.obc_lanc',
                'd.nome as deposito',
                'g.nome as galpao',
                DB::raw("COALESCE(l.rua,'-') as rua"),
                DB::raw("COALESCE(l.local,'-') as local"),
                DB::raw("COALESCE(pn.{$this->colNoteiro}, le.noteiro_id) as id_unico"),
            ])
            ->orderByRaw('le.created_at is null asc')
            ->orderByDesc('le.created_at')
            ->orderByDesc('le.id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $out = [];
        foreach ($rows as $r0) {
            $out[] = [
                'hora'     => $r0->created_at ? Carbon::parse($r0->created_at)->format('Y-m-d H:00:00') : null,
                'data'     => $r0->created_at ? Carbon::parse($r0->created_at)->format('d/m/Y H:i') : null,
                'operacao' => $r0->tipo,
                'tipo'     => $r0->tipo,
                'deposito' => $r0->deposito,
                'galpao'   => $r0->galpao,
                'rua'      => $r0->rua,
                'local'    => $r0->local,
                'id_unico' => $r0->id_unico ?: null,
                'entrada'  => in_array($r0->tipo, ['E', 'TE'], true) ? (float)$r0->qtd : null,
                'saida'    => in_array($r0->tipo, ['S', 'TS'], true) ? (float)$r0->qtd : null,
            ];
        }

        return response()->json([
            'ok'        => true,
            'historico' => $out,
            'pagination' => [
                'page'      => $page,
                'per_page'  => $perPage,
                'total'     => $total,
                'last_page' => (int)ceil($total / $perPage),
            ],
            'filtros' => [
                'noteiro_id' => null,
                'dt_ini'     => $dtIni ?: null,
                'dt_fim'     => $dtFim ?: null,
            ]
        ]);
    }
}
