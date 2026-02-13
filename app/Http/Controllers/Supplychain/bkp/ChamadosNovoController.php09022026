<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class ChamadosNovoController extends Controller
{
    /**
     * Depósito / Galpão padrão para lançamentos de materiais em chamado
     *
     * DEV: depósito 4 (Matéria-Prima)
     * PROD: depósito 1
     */
    private int $DEFAULT_DEPOSITO = 1;
    private int $DEFAULT_GALPAO   = 1;

    /* ------------------------ helpers ------------------------ */

    private function guardNumericId($id): void
    {
        if (!ctype_digit((string)$id)) abort(404);
    }

    private function isTech(?int $userId = null): bool
    {
        $uid = $userId ?: (Auth::id() ?? 0);
        return in_array($uid, config('sc.tecnicos', []), true);
    }

    private function requireTech(): void
    {
        if (!$this->isTech()) abort(403, 'Acesso restrito a técnicos.');
    }

    private function applyOwnerFilterIfNeeded($qb): void
    {
        if (
            config('sc.chamados.limit_to_owner_for_non_tech', true) &&
            !$this->isTech() &&
            Schema::hasColumn('manutencao_chamados', 'solicitante_id') &&
            Auth::check()
        ) {
            $qb->where('mc.solicitante_id', Auth::id());
        }
    }

    /**
     * Saldo disponível no depósito (E - S - reservas).
     * NÃO considera TE/TS.
     * Apenas lançamentos autorizados (autoriza = 1).
     */
    private function saldoProduto(int $produtoId, int $depositoId): float
    {
        $mov = DB::table('lancamento_estoque_nv')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo = 'E' THEN qtd ELSE 0 END),0) AS entradas,
                COALESCE(SUM(CASE WHEN tipo = 'S' THEN qtd ELSE 0 END),0) AS saidas
            ")
            ->where('produto_id', $produtoId)
            ->where('deposito_id', $depositoId)
            ->where('autoriza', 1)
            ->first();

        $entradas = (float) ($mov->entradas ?? 0);
        $saidas   = (float) ($mov->saidas   ?? 0);

        $reservado = 0.0;
        if (Schema::hasTable('reservas_estoque')) {
            $row = DB::table('reservas_estoque')
                ->selectRaw('COALESCE(SUM(qtd_reservada),0) AS q')
                ->where('id_produto',  $produtoId)
                ->where('id_deposito', $depositoId)
                ->where('status', 'reservado')
                ->whereNull('consumido_em')
                ->first();

            $reservado = (float) ($row->q ?? 0);
        }

        return max(0.0, ($entradas - $saidas) - $reservado);
    }

    /**
     * Saldo por local (E/TE - S/TS - reservas).
     * Apenas lançamentos autorizados (autoriza = 1).
     */
    private function saldoProdutoLocal(int $produtoId, int $depositoId, int $galpaoId, int $localId): float
    {
        $mov = DB::table('lancamento_estoque_nv')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo IN ('E','TE') THEN qtd ELSE 0 END),0) AS entradas,
                COALESCE(SUM(CASE WHEN tipo IN ('S','TS') THEN qtd ELSE 0 END),0) AS saidas
            ")
            ->where('produto_id',  $produtoId)
            ->where('deposito_id', $depositoId)
            ->where('galpao_id',   $galpaoId)
            ->where('local_id',    $localId)
            ->where('autoriza', 1)
            ->first();

        $entradas = (float) ($mov->entradas ?? 0);
        $saidas   = (float) ($mov->saidas   ?? 0);

        $reservado = 0.0;
        if (Schema::hasTable('reservas_estoque') && Schema::hasColumn('reservas_estoque', 'local_id')) {
            $row = DB::table('reservas_estoque')
                ->selectRaw('COALESCE(SUM(qtd_reservada),0) AS q')
                ->where('id_produto',  $produtoId)
                ->where('id_deposito', $depositoId)
                ->where('local_id',    $localId)
                ->where('status', 'reservado')
                ->whereNull('consumido_em')
                ->first();

            $reservado = (float) ($row->q ?? 0);
        }

        return max(0.0, ($entradas - $saidas) - $reservado);
    }

    /**
     * Saldo disponível por depósito + galpão (E/TE - S/TS - reservas).
     * Apenas lançamentos autorizados (autoriza = 1).
     * Reservas por produto + depósito (sem filtrar galpão/local).
     */
    private function saldoProdutoDepGalpao(int $produtoId, int $depositoId, int $galpaoId): float
    {
        // MOVIMENTOS: E/TE e S/TS, filtrando depósito + galpão
        $mov = DB::table('lancamento_estoque_nv')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo IN ('E','TE') THEN qtd ELSE 0 END),0) AS entradas,
                COALESCE(SUM(CASE WHEN tipo IN ('S','TS') THEN qtd ELSE 0 END),0) AS saidas
            ")
            ->where('produto_id',  $produtoId)
            ->where('deposito_id', $depositoId)
            ->where('galpao_id',   $galpaoId)
            ->where('autoriza', 1)
            ->first();

        $entradas = (float) ($mov->entradas ?? 0);
        $saidas   = (float) ($mov->saidas   ?? 0);

        // RESERVAS por produto + depósito
        $reservado = 0.0;
        if (Schema::hasTable('reservas_estoque')) {
            $row = DB::table('reservas_estoque')
                ->selectRaw('COALESCE(SUM(qtd_reservada),0) AS reservado')
                ->where('id_produto',  $produtoId)
                ->where('id_deposito', $depositoId)
                ->where('status', 'reservado')
                ->whereNull('consumido_em')
                ->first();

            $reservado = (float) ($row->reservado ?? 0);
        }

        return max(0.0, ($entradas - $saidas) - $reservado);
    }

    private function previewNumeroChamado(): string
    {
        $row  = DB::selectOne("
            SELECT AUTO_INCREMENT AS next_id
              FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME   = 'manutencao_chamados'
             LIMIT 1
        ");
        $next = (int) ($row->next_id ?? 1);
        return sprintf('CH-%s-%06d', now()->format('Y'), $next);
    }

    private function previewDataAbertura(): string
    {
        return now()->format('d/m/Y H:i');
    }

    private function getTipoByCodigo(?string $codigo)
    {
        if (!$codigo) return null;

        $row = DB::table('tipo_chamado')
            ->where('codigo', $codigo)
            ->where('ativo', 1)
            ->first(['id', 'codigo', 'nome', 'categoria']);

        if ($row) {
            $row->exige_pecas          = false;
            $row->exige_operador       = false;
            $row->exige_local_operador = false;
            $row->exige_equipamentos   = false;
        }
        return $row;
    }

    /* ------------------------ páginas ------------------------ */

    public function index()
    {
        
         $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();
        
        $routes = [
            'lista'              => route('supplychain.chamados.lista'),
            'store'              => route('supplychain.chamados.store'),
            'show'               => route('supplychain.chamados.show', ['id' => '__ID__']),
            's2Operadores'       => route('supplychain.chamados.s2.operadores'),
            's2Locais'           => route('supplychain.chamados.s2.locais'),
            's2Maquinas'         => route('supplychain.chamados.s2.maquinas'),
            'galpoesByDeposito'  => route('supplychain.chamados.galpoes', ['deposito_id' => '__ID__']),
            'locaisByGalpao'     => route('supplychain.chamados.locais',  ['galpao_id'   => '__ID__']),
            'comentarios'        => route('supplychain.chamados.comentarios', ['id' => '__ID__']),
            'comentar'           => route('supplychain.chamados.comentar',    ['id' => '__ID__']),
            'status'             => route('supplychain.chamados.status',      ['id' => '__ID__']),
            'finalizar'          => route('supplychain.chamados.finalizar',   ['id' => '__ID__']),
            'itens'              => route('supplychain.chamados.itens',       ['id' => '__ID__']),
            'itemAdd'            => route('supplychain.chamados.itens.add',   ['id' => '__ID__']),
            'anexos'             => route('supplychain.chamados.anexos',      ['id' => '__ID__']),
            'anexar'             => route('supplychain.chamados.anexar',      ['id' => '__ID__']),
            'tiposCategorias'    => route('supplychain.chamados.tipos.categorias'),
            'tiposListar'        => route('supplychain.chamados.tipos.listar'),
        ];

        $numero_preview = $this->previewNumeroChamado();
        $data_preview   = $this->previewDataAbertura();

        //return view('supplyChain.chamados.index', compact('routes', 'numero_preview', 'data_preview'));
         return view('supplyChain.chamados.index', compact('routes', 'numero_preview', 'data_preview', 'depositos'));
    }

    public function create()
    {
        $usuarios  = DB::table('users')->select('id', 'first_name')->orderBy('first_name')->get();
        $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();

        $routes = [
            'store'              => route('supplychain.chamados.store'),
            'index'              => route('supplychain.chamados.index'),
            'show'               => route('supplychain.chamados.show', ['id' => '__ID__']),
            's2Operadores'       => route('supplychain.chamados.s2.operadores'),
            's2Locais'           => route('supplychain.chamados.s2.locais'),
            's2Maquinas'         => route('supplychain.chamados.s2.maquinas'),
            'galpoesByDeposito'  => route('supplychain.chamados.galpoes', ['deposito_id' => '__ID__']),
            'locaisByGalpao'     => route('supplychain.chamados.locais',  ['galpao_id'   => '__ID__']),
            'tiposCategorias'    => route('supplychain.chamados.tipos.categorias'),
            'tiposListar'        => route('supplychain.chamados.tipos.listar'),
        ];

        $numero_preview = $this->previewNumeroChamado();
        $data_preview   = $this->previewDataAbertura();

        return view('supplyChain.chamados.create', compact('usuarios', 'depositos', 'routes', 'numero_preview', 'data_preview'));
    }

    /* ------------------------ lista (DataTable) ------------------------ */

    public function lista(Request $r)
    {
        $status = trim((string) $r->query('status', ''));
        $tipo   = trim((string) $r->query('tipo', ''));
        $q      = trim((string) $r->query('q', ''));

        $tbl = 'manutencao_chamados';

        $hasSolic   = Schema::hasColumn($tbl, 'solicitante_id');
        $hasOp      = Schema::hasColumn($tbl, 'operador_id');
        $hasOpLoc   = Schema::hasColumn($tbl, 'operador_local_id');
        $hasEquip   = Schema::hasColumn($tbl, 'equipamento_id');
        $hasDataIni = Schema::hasColumn($tbl, 'data_inicio_execucao');
        $hasTecId   = Schema::hasColumn($tbl, 'tecnico_id');
        $hasNotiTec = Schema::hasColumn($tbl, 'tem_novo_comentario_tec');
        $hasNotiCli = Schema::hasColumn($tbl, 'tem_novo_comentario_cli');

        // monta colunas de forma segura
        $cols = [
            'mc.id',
            'mc.numero_chamado',
            'mc.status',
            'mc.tipo',

            $hasOp    ? 'mc.operador_id'       : 'NULL as operador_id',
            $hasOpLoc ? 'mc.operador_local_id' : 'NULL as operador_local_id',
            $hasEquip ? 'mc.equipamento_id'    : 'NULL as equipamento_id',

            // solicitante
            $hasSolic ? 'mc.solicitante_id'    : 'NULL as solicitante_id',

            'tc.categoria  as tipo_categoria',
            'tc.nome       as tipo_nome',

            'mc.created_at as data_abertura',
            $hasDataIni ? 'mc.data_inicio_execucao' : 'NULL as data_inicio_execucao',

            $hasTecId ? 'tu.first_name as tecnico_nome' : 'NULL as tecnico_nome',

            'TIMESTAMPDIFF(HOUR, mc.created_at, NOW()) as horas_decorridas',

            // flags de notificação – se não existirem, voltam sempre 0
            $hasNotiTec ? 'mc.tem_novo_comentario_tec' : '0 as tem_novo_comentario_tec',
            $hasNotiCli ? 'mc.tem_novo_comentario_cli' : '0 as tem_novo_comentario_cli',
        ];

        $qb = DB::table($tbl . ' as mc')
            ->leftJoin('tipo_chamado as tc', 'tc.id', '=', 'mc.tipo_chamado_id')
            ->leftJoin('users as tu', 'tu.id', '=', 'mc.tecnico_id')
            ->selectRaw(implode(",\n", $cols));

        // filtro por dono (solicitante) se não for técnico
        $this->applyOwnerFilterIfNeeded($qb);

        if ($status !== '' && strtolower($status) !== 'todos') {
            $qb->where('mc.status', $status);
        }
        if ($tipo !== '' && strtolower($tipo) !== 'todos') {
            $qb->where('mc.tipo', $tipo);
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $qb->where(function ($w) use ($like) {
                $w->where('mc.numero_chamado', 'like', $like)
                    ->orWhere('tc.nome', 'like', $like)
                    ->orWhere('tc.categoria', 'like', $like);
            });
        }

        // últimas inserções primeiro
        $qb->orderByDesc('mc.created_at')->orderByDesc('mc.id');

        $rows = $qb->get()->map(fn($x) => (array) $x)->all();

        $statusOrder = [
            'aberto'               => 10,
            'em_andamento'         => 20,
            'aguardando_peca'      => 30,
            'aguardando_aprovacao' => 40,
            'finalizado'           => 90,
            'cancelado'            => 99,
        ];

        $opMap  = [];
        $locMap = [];
        $maqMap = [];

        // ---------- Operadores ----------
        try {
            $json = Http::timeout(8)->get('https://www.geckobrasil.com/api/lottosys/api_dados_operadores.php')->json();
            $ops  = $json['operadores'] ?? $json ?? [];
            foreach ($ops as $op) {
                $id = (string) ($op['id'] ?? '');
                $nm = trim((string) ($op['nome'] ?? ''));
                if (!$id || !$nm) continue;

                $opMap[$id] = [
                    'nome'   => $nm,
                    'email'  => trim((string) ($op['email']  ?? '')),
                    'status' => trim((string) ($op['status'] ?? '')),
                ];
            }
        } catch (\Throwable $e) {
            // silencioso
        }

        // ---------- Locais ----------
        try {
            $resp = Http::timeout(10)->get('https://www.geckobrasil.com/api/lottosys/api_locais_operador.php')->json();
            $locais = [];
            if (is_array($resp)) {
                if (!empty($resp['locais'])) {
                    $locais = $resp['locais'];
                } else {
                    foreach ($resp as $maybeOp) {
                        if (!empty($maybeOp['locais'])) {
                            $locais = array_merge($locais, $maybeOp['locais']);
                        }
                    }
                }
            }

            foreach ($locais as $l) {
                $id = (string) ($l['id_local'] ?? $l['id'] ?? '');
                if (!$id) continue;

                $nome   = trim((string) ($l['nome'] ?? $l['descricao'] ?? $l['local'] ?? 'Local'));
                $rua    = trim((string) ($l['endereco'] ?? $l['rua'] ?? ''));
                $bairro = trim((string) ($l['bairro'] ?? ''));
                $cep    = trim((string) ($l['cep'] ?? ''));

                $locMap[$id] = [
                    'nome'            => $nome,
                    'rua'             => $rua,
                    'estabelecimento' => trim((string) ($l['estabelecimento'] ?? '')),
                    'business'        => trim((string) ($l['business'] ?? '')),
                    'bairro'          => $bairro,
                    'cep'             => $cep,
                    'responsavel'     => trim((string) ($l['responsavel']     ?? $l['responsavel_pdv'] ?? '')),
                    'contato'         => trim((string) ($l['contato_pdv']     ?? $l['contato']        ?? '')),
                ];
            }
        } catch (\Throwable $e) {
        }

        // ---------- Máquinas ----------
        try {
            $resp = Http::timeout(10)->get('https://www.geckobrasil.com/api/lottosys/api_vw_maquinas.php')->json();
            $arr  = is_array($resp)
                ? (array_key_exists('maquinas', $resp) ? $resp['maquinas'] : $resp)
                : [];

            foreach ($arr as $m) {
                $id = (string) ($m['numero'] ?? $m['id'] ?? $m['id_maquina'] ?? '');
                if (!$id) continue;

                $nome   = trim((string) ($m['nome'] ?? $m['descricao'] ?? ''));
                $jogo   = trim((string) ($m['jogo'] ?? ''));
                $status = trim((string) ($m['status'] ?? ''));

                $label = $nome ? ($id . ' — ' . $nome) : $id;

                $maqMap[$id] = [
                    'label'  => $label,
                    'nome'   => $nome,
                    'jogo'   => $jogo,
                    'status' => $status,
                ];
            }
        } catch (\Throwable $e) {
        }

        // ---------- Montagem final p/ DataTables ----------
        $out = array_map(function (array $r) use ($opMap, $locMap, $maqMap, $statusOrder) {

            $r['categoria'] = $r['tipo_categoria'] ?? null;
            $r['tipo']      = $r['tipo_nome']      ?? ($r['tipo'] ?? null);

            $r['status_ord'] = $statusOrder[$r['status']] ?? 999;

            $r['tem_novo_comentario_tec'] = (int) ($r['tem_novo_comentario_tec'] ?? 0);
            $r['tem_novo_comentario_cli'] = (int) ($r['tem_novo_comentario_cli'] ?? 0);

            // Operador
            $opKey  = (string) ($r['operador_id'] ?? '');
            $opInfo = $opMap[$opKey] ?? null;

            if (is_array($opInfo)) {
                $r['operador_nome']   = $opInfo['nome']   ?: '-';
                $r['operador_email']  = $opInfo['email']  ?: null;
                $r['operador_status'] = $opInfo['status'] ?: null;
            } else {
                $r['operador_nome']   = $opInfo ?: '-';
                $r['operador_email']  = null;
                $r['operador_status'] = null;
            }

            // Local / Cliente
            $locKey  = (string) ($r['operador_local_id'] ?? '');
            $locInfo = $locMap[$locKey] ?? null;

            if (is_array($locInfo)) {
                $nome = $locInfo['nome'] ?? 'Local';
                $rua  = $locInfo['rua']  ?? '';

                $r['operador_local_nome'] = $rua ? ($nome . ' — ' . $rua) : $nome;

                $r['cliente_nome']            = $nome;
                $r['cliente_estabelecimento'] = $locInfo['estabelecimento'] ?: null;
                $r['cliente_business']        = $locInfo['business']        ?: null;
                $r['cliente_bairro']          = $locInfo['bairro']          ?: null;
                $r['cliente_cep']             = $locInfo['cep']             ?: null;
                $r['cliente_responsavel']     = $locInfo['responsavel']     ?: null;
                $r['cliente_contato']         = $locInfo['contato']         ?: null;

                $partesEnd = [];
                if (!empty($locInfo['rua']))    $partesEnd[] = $locInfo['rua'];
                if (!empty($locInfo['bairro'])) $partesEnd[] = 'Bairro ' . $locInfo['bairro'];
                if (!empty($locInfo['cep']))    $partesEnd[] = 'CEP ' . $locInfo['cep'];
                $r['cliente_endereco'] = $partesEnd ? implode(' — ', $partesEnd) : null;
            } else {
                $r['operador_local_nome'] = $locInfo ?: '-';
                $r['cliente_nome']        = $r['operador_local_nome'];
                $r['cliente_estabelecimento'] = null;
                $r['cliente_business']        = null;
                $r['cliente_bairro']          = null;
                $r['cliente_cep']             = null;
                $r['cliente_responsavel']     = null;
                $r['cliente_contato']         = null;
                $r['cliente_endereco']        = null;
            }

            // Equipamento
            $eqKey  = (string) ($r['equipamento_id'] ?? '');
            $eqInfo = $maqMap[$eqKey] ?? null;

            if (is_array($eqInfo)) {
                $r['equipamento']        = $eqInfo['label'] ?: '-';
                $r['equipamento_nome']   = $eqInfo['nome']  ?: null;
                $r['equipamento_jogo']   = $eqInfo['jogo']  ?: null;
                $r['equipamento_status'] = $eqInfo['status'] ?: null;
            } else {
                $r['equipamento']        = $eqInfo ?: '-';
                $r['equipamento_nome']   = null;
                $r['equipamento_jogo']   = null;
                $r['equipamento_status'] = null;
            }

            $r['abertura_dt'] = $r['data_abertura']
                ? Carbon::parse($r['data_abertura'])->format('d/m/Y, H:i')
                : null;

            $showUrl = route('supplychain.chamados.show', ['id' => $r['id']]);
            $r['acoes'] = '<a href="' . $showUrl . '" class="btn btn-outline-warning btn-sm" title="Visualizar">
                 <i class="fa fa-eye"></i>
               </a>';

            return $r;
        }, $rows);

        return response()->json(['data' => $out]);
    }


    /* ------------------------ criação ------------------------ */

    public function store(Request $r)
    {
        $baseRules = [
            'categoria'               => 'required|string',
            'tipo'                    => 'required|string',
            'origem'                  => 'nullable|string',
            'prioridade'              => 'nullable|string|in:baixa,media,alta,critica',
            'cliente_ext_id'          => 'nullable|string|max:64',
            'cliente_nome_cache'      => 'nullable|string|max:180',
            'equipamento_ext_id'      => 'nullable|string|max:64',
            'equipamento_label_cache' => 'nullable|string|max:180',
            'deposito_id'             => 'nullable|integer',
            'galpao_id'               => 'nullable|integer',
            'local_id'                => 'nullable|integer',
            'descricao'               => 'nullable|string',
            'observacoes'             => 'nullable|string',
            'sla_horas'               => 'nullable|integer',
            'executor_nome'           => 'nullable|string|max:150',
            'data_exec_prevista'      => 'nullable|date',
            'data_abertura'           => 'nullable|date',
            'operador_id'             => 'nullable|integer',
            'local_operador_id'       => 'nullable|integer',
            'operador_local_nome'     => 'nullable|string|max:120',

            'equipamento_id'          => 'nullable|integer',
            'equipamentos'            => 'nullable|array',

            'precisa_os'              => 'nullable|boolean',
            'solicitante_id'          => 'nullable|integer',
        ];

        $r->validate($baseRules);

        $tipoRow = $this->getTipoByCodigo($r->input('tipo'));
        if (!$tipoRow) {
            return response()->json(['ok' => false, 'error' => 'Tipo de chamado inválido/inativo.'], 422);
        }

        $cat       = Str::slug((string) ($tipoRow->categoria ?? $r->input('categoria', '')), '_');
        $precisaOs = (int) $r->boolean('precisa_os', (bool) ($tipoRow->exige_pecas ?? false));
        $tipoEnum  = match ($cat) {
            'suporte', 'suporte_remoto' => 'suporte_remoto',
            default                     => $precisaOs ? 'manutencao_com_pecas' : 'manutencao_sem_pecas',
        };

        $equipArray = collect((array) $r->input('equipamentos', []))
            ->map(fn($v) => (int) $v)
            ->filter(fn($v) => $v > 0)
            ->values();

        $equipPrincipal = $equipArray->first() ?: (int) $r->input('equipamento_id') ?: null;

        try {
            DB::beginTransaction();
            $now = now();
             $abertura = $r->input('data_abertura')
                ? Carbon::parse($r->input('data_abertura'))
                : now();
            $data = [
                'operador_id'          => $r->input('operador_id') ?: null,
                'operador_local_id'    => $r->input('local_operador_id') ?: null,
                'operador_local_nome'  => $r->input('operador_local_nome') ?: null,

                'tipo'                 => $tipoEnum,
                'tipo_chamado_id'      => $tipoRow->id ?? null,
                'precisa_os'           => $precisaOs,
                'executor_nome'        => $r->input('executor_nome'),
                'data_exec_prevista'   => $r->input('data_exec_prevista'),

                'equipamento_id'       => $equipPrincipal,
                'deposito_id'          => $r->input('deposito_id'),
                'galpao_id'            => $r->input('galpao_id'),
                'local_id'             => $r->input('local_id'),

                'tecnico_id'           => null,
                'data_inicio_execucao' => null,
                'observacoes'          => $r->input('observacoes', $r->input('descricao')),
                'status'               => 'aberto',
                'created_at'           => $abertura,
                'updated_at'           => $abertura,
            ];

            if (Schema::hasColumn('manutencao_chamados', 'solicitante_id')) {
                $data['solicitante_id'] = (int) ($r->input('solicitante_id') ?: Auth::id());
            }

            // flags de notificação começam zeradas
            if (Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_tec')) {
                $data['tem_novo_comentario_tec'] = 0;
            }
            if (Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')) {
                $data['tem_novo_comentario_cli'] = 0;
            }

            $id = DB::table('manutencao_chamados')->insertGetId($data);

            $numero = sprintf('CH-%s-%06d', $now->format('Y'), $id);
            DB::table('manutencao_chamados')->where('id', $id)->update([
                'numero_chamado' => $numero,
                //'updated_at'     => $now,
                'updated_at'     => $abertura,
            ]);

            if ($equipArray->isNotEmpty()) {
                $rows = $equipArray->unique()->values()->map(fn($eqId) => [
                    'chamado_id'     => $id,
                    'equipamento_id' => $eqId,
                    //'created_at'     => $now,
                    'created_at'     => $abertura,
                ])->all();

                DB::table('manutencao_chamado_equipamentos')->insert($rows);
            }

            DB::commit();
            return response()->json(['ok' => true, 'id' => (int) $id, 'numero' => $numero]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /* ------------------------ show ------------------------ */

    public function show($id)
    {
        $this->guardNumericId($id);

        $ch = DB::table('manutencao_chamados as mc')
            ->leftJoin('users as tu', 'tu.id', '=', 'mc.tecnico_id')
            ->leftJoin('tipo_chamado as tc', 'tc.id', '=', 'mc.tipo_chamado_id')
            ->leftJoin('depositos as d', 'd.id', '=', 'mc.deposito_id')
            ->where('mc.id', (int) $id)
            ->first([
                'mc.*',
                'tu.first_name as tecnico_nome',
                DB::raw('tc.nome as tipo_nome'),
                DB::raw('tc.categoria as tipo_categoria'),
                 DB::raw('d.nome as deposito_nome'),
            ]);
        abort_if(!$ch, 404);

        if (
            config('sc.chamados.limit_to_owner_for_non_tech', true) &&
            !$this->isTech() &&
            Schema::hasColumn('manutencao_chamados', 'solicitante_id')
        ) {
            abort_if((int) $ch->solicitante_id !== (int) Auth::id(), 403);
        }

        // ao abrir o show, limpamos o flag de notificação do "lado" que está visualizando
        if (
            Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_tec') &&
            Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')
        ) {
            $now = now();
            if ($this->isTech()) {
                DB::table('manutencao_chamados')
                    ->where('id', (int) $id)
                    ->update([
                        'tem_novo_comentario_tec' => 0,
                        'updated_at'              => $now,
                    ]);
            } elseif (
                Schema::hasColumn('manutencao_chamados', 'solicitante_id') &&
                Auth::check() &&
                (int) $ch->solicitante_id === (int) Auth::id()
            ) {
                DB::table('manutencao_chamados')
                    ->where('id', (int) $id)
                    ->update([
                        'tem_novo_comentario_cli' => 0,
                        'updated_at'              => $now,
                    ]);
            }
        }

        $os = DB::table('manutencao_ordens')
            ->where('chamado_id', (int) $id)
            ->orderByDesc('id')
            ->first(['id', 'numero_os']);

        $routes = [
            'gerarOS' => route('supplychain.chamados.gerarOS', ['id' => $id]),
            'printOS' => $os ? route('supplychain.chamados.ordens.print', ['id' => $os->id]) : null,
        ];

        $base = rtrim('https://www.geckobrasil.com/api/lottosys', '/');

        $fetch = function (string $endpoint, array $params = [], string $method = 'GET') use ($base) {
            try {
                $http = Http::timeout(8)->acceptJson();
                $res  = $method === 'POST'
                    ? $http->post($base . '/' . ltrim($endpoint, '/'), $params)
                    : $http->get($base . '/' . ltrim($endpoint, '/'), $params);

                return $res->ok() ? $res->json() : null;
            } catch (\Throwable $e) {
                return null;
            }
        };

        $operador = null;
        if ($ch->operador_id) {
            $raw = $fetch('api_dados_operadores.php');
            if (is_array($raw)) {
                $lista = $raw['operadores'] ?? $raw;
                foreach ($lista as $op) {
                    $idOp = (string) ($op['id'] ?? $op['id_operador'] ?? '');
                    if ($idOp === (string) $ch->operador_id) {
                        $operador = (object) $op;
                        break;
                    }
                }
            }
        }

        $local = null;
        if ($ch->operador_local_id) {
            $raw = $fetch('api_locais_operador.php');
            $locais = [];

            if (is_array($raw)) {
                if (!empty($raw['locais']) && is_array($raw['locais'])) {
                    $locais = $raw['locais'];
                } else {
                    foreach ($raw as $maybeOp) {
                        if (!empty($maybeOp['locais']) && is_array($maybeOp['locais'])) {
                            $locais = array_merge($locais, $maybeOp['locais']);
                        }
                    }
                }
            }

            foreach ($locais as $l) {
                $idLocal = (string) ($l['id_local'] ?? $l['id'] ?? '');
                if ($idLocal === (string) $ch->operador_local_id) {
                    $local = (object) $l;
                    break;
                }
            }
        }

        $equip = null;
        if ($ch->equipamento_id) {
            $raw = $fetch('api_vw_maquinas.php');
            $arr = is_array($raw)
                ? (array_key_exists('maquinas', $raw) ? $raw['maquinas'] : $raw)
                : [];

            foreach ($arr as $m) {
                $numero = (string) ($m['numero'] ?? $m['id'] ?? $m['id_maquina'] ?? '');
                if ($numero === (string) $ch->equipamento_id) {
                    $equip = (object) $m;
                    break;
                }
            }
        }

        return view('supplyChain.chamados.show', compact('ch', 'os', 'routes', 'operador', 'local', 'equip'));
    }

    /* ------------------------ comentários ------------------------ */

    public function comentarios($id)
    {
        $this->guardNumericId($id);

        // ao carregar os comentários, também limpamos o flag de quem está lendo
        if (
            Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_tec') &&
            Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')
        ) {
            $now = now();
            if ($this->isTech()) {
                DB::table('manutencao_chamados')
                    ->where('id', (int) $id)
                    ->update([
                        'tem_novo_comentario_tec' => 0,
                        'updated_at'              => $now,
                    ]);
            } elseif (Schema::hasColumn('manutencao_chamados', 'solicitante_id') && Auth::check()) {
                $ch = DB::table('manutencao_chamados')
                    ->select('id', 'solicitante_id')
                    ->where('id', (int) $id)
                    ->first();
                if ($ch && (int) $ch->solicitante_id === (int) Auth::id()) {
                    DB::table('manutencao_chamados')
                        ->where('id', (int) $id)
                        ->update([
                            'tem_novo_comentario_cli' => 0,
                            'updated_at'              => $now,
                        ]);
                }
            }
        }

        $rows = DB::table('manutencao_chamados_comentarios as cc')
            ->join('users as u', 'u.id', '=', 'cc.usuario_id')
            ->where('cc.chamado_id', (int) $id)
            ->orderBy('cc.created_at')
            ->get(['cc.*', 'u.first_name as autor']);

        return response()->json(['data' => $rows]);
    }

    public function comentar($id, Request $r)
    {
        $this->guardNumericId($id);

        $isOwner = false;
        if (Schema::hasColumn('manutencao_chamados', 'solicitante_id') && Auth::check()) {
            $isOwner = DB::table('manutencao_chamados')
                ->where('id', (int) $id)
                ->where('solicitante_id', Auth::id())
                ->exists();
        }
        if (!$isOwner && !$this->isTech()) abort(403, 'Sem permissão para comentar.');

        $r->validate([
            'usuario_id'      => 'required|integer',
            'comentario'      => 'required|string',
            'visivel_cliente' => 'nullable|boolean',
        ]);

        DB::statement('CALL sp_chamado_comentar(?, ?, ?, ?)', [
            (int) $id,
            (int) $r->usuario_id,
            $r->comentario,
            $r->boolean('visivel_cliente', false) ? 1 : 0,
        ]);

        // Atualiza flags de notificação simples
        if (
            Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_tec') &&
            Schema::hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')
        ) {
            $now    = now();
            $isTech = $this->isTech();
            $update = ['updated_at' => $now];

            if ($isTech) {
                // técnico comentou → cliente tem comentário novo
                $update['tem_novo_comentario_cli'] = 1;
                $update['tem_novo_comentario_tec'] = 0;
            } else {
                // cliente/solicitante comentou → técnico tem comentário novo
                $update['tem_novo_comentario_tec'] = 1;
                $update['tem_novo_comentario_cli'] = 0;
            }

            DB::table('manutencao_chamados')
                ->where('id', (int) $id)
                ->update($update);
        }

        return response()->json(['ok' => true]);
    }

    /* ------------------------ status / finalização ------------------------ */

    public function mudarStatus($id, Request $r)
    {
        $this->guardNumericId($id);
        $this->requireTech();

        $r->validate([
            'status'                 => 'required|string',
            'tecnico_responsavel_id' => 'nullable|integer',
            'obs'                    => 'nullable|string',
        ]);

        $raw = trim(mb_strtolower($r->input('status')));
        $map = [
            'iniciar'               => 'em_andamento',
            'em andamento'          => 'em_andamento',
            'aguardar peça'         => 'aguardando_peca',
            'aguardando peça'       => 'aguardando_peca',
            'aguardar aprovacao'    => 'aguardando_aprovacao',
            'aguardando aprovacao'  => 'aguardando_aprovacao',
            'aguardar aprovação'    => 'aguardando_aprovacao',
            'aguardando aprovação'  => 'aguardando_aprovacao',
        ];
        $status = $map[$raw] ?? $raw;

        $allowed = [
            'aberto',
            'em_andamento',
            'aguardando_peca',
            'aguardando_aprovacao',
            'qa',
            'finalizado',
            'convertido',
            'cancelado',
        ];
        if (!in_array($status, $allowed, true)) {
            return response()->json(['ok' => false, 'error' => "Status inválido: {$status}."], 422);
        }

        $ch = DB::table('manutencao_chamados')
            ->select('id', 'status', 'tecnico_id', 'data_inicio_execucao', 'observacoes')
            ->where('id', (int) $id)
            ->first();

        if (!$ch) return response()->json(['ok' => false, 'error' => 'Chamado inexistente.'], 404);

        $now   = now();
        $tecId = (int) ($r->input('tecnico_responsavel_id') ?: Auth::id());

        $update = ['status' => $status, 'updated_at' => $now];

        if ($status === 'em_andamento') {
            $update['tecnico_id'] = $tecId;
            if (empty($ch->data_inicio_execucao)) $update['data_inicio_execucao'] = $now;
        }

        if ($obs = trim((string) $r->input('obs', ''))) {
            $user = Auth::user();
            $who  = $user?->name ?: ('user#' . Auth::id());
            $line = '[' . $now->format('d/m/Y H:i') . "] {$who} → {$status}: {$obs}";
            $update['observacoes'] = trim(($ch->observacoes ?? '') . "\n" . $line);
        }

        DB::transaction(function () use ($id, $update) {
            DB::table('manutencao_chamados')->where('id', (int) $id)->update($update);
        });

        return response()->json([
            'ok'     => true,
            'status' => $status,
            'tecnico_id' => $update['tecnico_id'] ?? $ch->tecnico_id,
            'data_inicio_execucao' => $update['data_inicio_execucao'] ?? $ch->data_inicio_execucao,
        ]);
    }

    public function finalizar($id, Request $r)
    {
        $this->guardNumericId($id);
        $this->requireTech();

        $r->validate([
            'obs' => 'nullable|string',
        ]);

        // Busca o chamado
        $ch = DB::table('manutencao_chamados')
            ->select('id', 'status', 'tecnico_id', 'data_inicio_execucao', 'observacoes')
            ->where('id', (int) $id)
            ->first();

        if (!$ch) {
            return response()->json(['ok' => false, 'error' => 'Chamado inexistente.'], 404);
        }

        $now   = now();
        $tecId = (int) (Auth::id() ?: 0);

        // Monta os campos para finalizar
        $update = [
            'status'     => 'finalizado',
            'updated_at' => $now,
        ];

        // Se ainda não tinha técnico, assume o atual
        if (empty($ch->tecnico_id)) {
            $update['tecnico_id'] = $tecId;
        }

        // Se nunca teve data de início, seta agora
        if (empty($ch->data_inicio_execucao)) {
            $update['data_inicio_execucao'] = $now;
        }

        // Se veio observação, acrescenta nas observações do chamado
        if ($obs = trim((string) $r->input('obs', ''))) {
            $user = Auth::user();
            $who  = $user?->name ?: ('user#' . Auth::id());
            $line = '[' . $now->format('d/m/Y H:i') . "] {$who} → finalizado: {$obs}";
            $update['observacoes'] = trim(($ch->observacoes ?? '') . "\n" . $line);
        }

        DB::table('manutencao_chamados')
            ->where('id', (int) $id)
            ->update($update);

        return response()->json([
            'ok'                     => true,
            'status'                 => 'finalizado',
            'tecnico_id'             => $update['tecnico_id'] ?? $ch->tecnico_id,
            'data_inicio_execucao'   => $update['data_inicio_execucao'] ?? $ch->data_inicio_execucao,
        ]);
    }

    /* ------------------------ PRINT OS ------------------------ */

    public function print($id, Request $r)
    {
        $this->guardNumericId($id);

        abort_unless(Schema::hasTable('manutencao_ordens'), 500, 'Tabela manutencao_ordens não existe.');

        $os = DB::table('manutencao_ordens as mo')
            ->leftJoin('manutencao_chamados as mc', 'mc.id', '=', 'mo.chamado_id')
            ->leftJoin('users as u', 'u.id', '=', 'mc.tecnico_id')
            ->where('mo.id', (int) $id)
            ->first([
                'mo.*',
                'mc.id as chamado_id',
                'mc.observacoes',
                'mc.operador_id',
                'mc.operador_local_id',
                'mc.operador_local_nome',
                'mc.equipamento_id',
                'mc.deposito_id as chamado_deposito_id',
                'mc.galpao_id as chamado_galpao_id',
                'mc.local_id  as chamado_local_id',
                DB::raw("COALESCE(mo.executor_nome, u.first_name) as executor_nome"),
            ]);

        abort_if(!$os, 404, 'OS inexistente.');

        $itens = DB::table('manutencao_ordem_itens as oi')
            ->leftJoin('produtos as p', 'p.id', '=', 'oi.produto_id')
            ->leftJoin('depositos as d', 'd.id', '=', 'oi.origem_deposito_id')
            ->leftJoin('galpoes as g', 'g.id', '=', 'oi.origem_galpao_id')
            ->leftJoin('locais as l', 'l.id', '=', 'oi.origem_local_id')
            ->where('oi.ordem_id', (int) $id)
            ->orderBy('oi.id')
            ->get([
                'oi.id',
                'oi.produto_id',
                'oi.unidade',
                'oi.qtd_prevista',
                'oi.observacao',
                'oi.origem_deposito_id',
                'oi.origem_galpao_id',
                'oi.origem_local_id',
                'p.sku',
                DB::raw("COALESCE(p.nome_descricao,  'Produto') as produto"),
                'd.nome as origem_deposito_nome',
                'g.nome as origem_galpao_nome',
                DB::raw("COALESCE(l.local, CONCAT('Local #', l.id)) as origem_local_nome"),
            ]);

        $base = rtrim('https://www.geckobrasil.com/api/lottosys', '/');

        $fetch = function (string $endpoint, array $params = [], string $method = 'GET') use ($base) {
            try {
                $http = Http::timeout(10)->retry(2, 200)->acceptJson();
                $res = $method === 'POST'
                    ? $http->post($base . '/' . ltrim($endpoint, '/'), $params)
                    : $http->get($base . '/' . ltrim($endpoint, '/'), $params);

                if (!$res->ok()) return null;
                $json = $res->json();
                return (is_array($json) && array_key_exists('data', $json)) ? $json['data'] : $json;
            } catch (\Throwable $e) {
                return null;
            }
        };

        // Operador
        $operadorId = $os->operador_id ?? null;
        $operador   = $operadorId ? $fetch('api_dados_operadores.php', ['id_operador' => $operadorId]) : null;

        if ($operador) {
            $os->operador_api_nome  = data_get($operador, 'nome')  ?? data_get($operador, 'operador') ?? null;
            $os->operador_api_email = data_get($operador, 'email') ?? null;
        }

        // Local (PDV)
        $pdv = null;
        if (!empty($os->operador_id) && !empty($os->operador_local_id)) {
            try {
                $resp = Http::timeout(8)->asJson()
                    ->post("$base/api_locais_operador.php", ['id_operador' => (int) $os->operador_id]);

                $locais = collect($resp->json()['locais'] ?? $resp->json() ?? []);
                $match = $locais->first(function ($l) use ($os) {
                    $id = $l['id_local'] ?? $l['id'] ?? null;
                    return (string) $id === (string) $os->operador_local_id;
                });

                if ($match) {
                    $nome   = $match['nome'] ?? ($match['descricao'] ?? ($match['local'] ?? null));
                    $tipo   = trim((string) ($match['tipo_end'] ?? ''));
                    $logr   = trim((string) ($match['endereco'] ?? ''));
                    $num    = trim((string) ($match['numero'] ?? ''));
                    $compl  = trim((string) ($match['complemento'] ?? ''));
                    $bairro = trim((string) ($match['bairro'] ?? ''));
                    $cep    = trim((string) ($match['cep'] ?? ''));

                    $partes = [];
                    if ($tipo || $logr) $partes[] = trim($tipo . ' ' . $logr);
                    if ($num)           $partes[] = 'Nº ' . $num;
                    if ($compl)         $partes[] = $compl;
                    if ($bairro)        $partes[] = 'Bairro ' . $bairro;
                    if ($cep)           $partes[] = 'CEP ' . $cep;

                    $pdv = (object) [
                        'nome'            => $nome,
                        'estabelecimento' => $match['estabelecimento'] ?? null,
                        'responsavel'     => $match['responsavel'] ?? ($match['responsavel_pdv'] ?? null),
                        'contato'         => $match['contato_pdv'] ?? ($match['contato'] ?? null),
                        'endereco'        => implode(' — ', array_filter($partes)),
                        'id_local'        => $match['id_local'] ?? ($match['id'] ?? null),
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        if (!$pdv && !empty($os->chamado_local_id)) {
            $tmp = $fetch('api_locais_operador.php', ['id_local' => $os->chamado_local_id], 'GET');
            if (is_array($tmp) && isset($tmp[0])) $tmp = $tmp[0];
            if ($tmp) $pdv = (object) [
                'nome'       => data_get($tmp, 'nome') ?? data_get($tmp, 'descricao') ?? data_get($tmp, 'local'),
                'endereco'   => data_get($tmp, 'endereco'),
                'id_local'   => data_get($tmp, 'id_local') ?? data_get($tmp, 'id'),
                'responsavel' => data_get($tmp, 'responsavel') ?? data_get($tmp, 'contato'),
                'contato'    => data_get($tmp, 'contato') ?? null,
            ];
        }

        // Equipamentos vinculados
        $equip_list = [];
        $equipamentos = collect();

        if (Schema::hasTable('manutencao_chamado_equipamentos')) {
            $numeros = DB::table('manutencao_chamado_equipamentos as mce')
                ->where('mce.chamado_id', (int) ($os->chamado_id ?? 0))
                ->pluck('mce.equipamento_id')
                ->filter()
                ->unique()
                ->values();

            if ($numeros->isNotEmpty()) {
                foreach ($numeros as $numero) {
                    $resp = $fetch('api_vw_maquinas.php', ['numero' => $numero], 'GET');

                    $item = null;
                    if (is_array($resp)) {
                        foreach ($resp as $row) {
                            $numRow = data_get($row, 'numero') ?? data_get($row, 'id') ?? data_get($row, 'id_equipamento');
                            if ((string) $numRow === (string) $numero) {
                                $item = $row;
                                break;
                            }
                        }
                        if (!$item && isset($resp[0])) $item = $resp[0];
                    } elseif (is_object($resp)) {
                        $item = (array) $resp;
                    }

                    if ($item) {
                        $nome   = data_get($item, 'nome') ?? data_get($item, 'descricao') ?? data_get($item, 'equipamento') ?? ('Equipamento #' . $numero);
                        $modelo = data_get($item, 'modelo') ?? data_get($item, 'modelo_nome');
                        $serie  = data_get($item, 'serie')  ?? data_get($item, 'serial');

                        $linha = $nome;
                        $extras = [];
                        if ($modelo) $extras[] = 'Mod: ' . $modelo;
                        if ($serie)  $extras[] = 'Série: ' . $serie;
                        if ($extras) $linha .= ' (' . implode(' / ', $extras) . ')';

                        $equip_list[] = $linha;

                        $equipamentos->push([
                            'numero'      => $numero,
                            'nome'        => $nome,
                            'modelo'      => $modelo,
                            'serie'       => $serie,
                            'status'      => data_get($item, 'status'),
                            'localizacao' => data_get($item, 'localizacao'),
                        ]);
                    } else {
                        $equip_list[] = 'Equipamento #' . $numero;
                    }
                }
            }
        }

        return view('supplychain.ordens.print', [
            'os'            => $os,
            'itens'         => $itens,
            'pdv'           => $pdv,
            'equip_list'    => $equip_list,
            'equipamentos'  => $equipamentos,
        ]);
    }

    /* ------------------------ Gerar OS a partir do Chamado ------------------------ */

    public function gerarOS($id, Request $r)
    {
        $this->guardNumericId($id);
        $this->requireTech();

        if (!Schema::hasTable('manutencao_ordens')) {
            return response()->json(['ok' => false, 'error' => 'Tabela manutencao_ordens não existe.'], 500);
        }

        $ch = DB::table('manutencao_chamados')->where('id', (int) $id)->first();
        if (!$ch) return response()->json(['ok' => false, 'error' => 'Chamado inexistente.'], 404);

        $exist = DB::table('manutencao_ordens')->where('chamado_id', (int) $id)->first(['id', 'numero_os']);
        if ($exist) {
            return response()->json(['ok' => true, 'os_id' => (int) $exist->id, 'os_numero' => $exist->numero_os, 'already' => true]);
        }

        $r->validate([
            'executor_id'       => 'nullable|integer',
            'executor_nome'     => 'nullable|string|max:120',
            'data_execucao'     => 'nullable|date',
            'equipamento_id'    => 'nullable|integer',
            'deposito_id'       => 'nullable|integer',
            'galpao_id'         => 'nullable|integer',
            'local_id'          => 'nullable|integer',
            'cobranca_prevista' => 'nullable|boolean',
            'obs'               => 'nullable|string|max:500',
        ]);

        $now = now();

        DB::beginTransaction();
        try {
            $osData = [
                'chamado_id'         => (int) $id,
                'numero_os'          => null,
                'executor_id'        => $r->input('executor_id', $ch->tecnico_id ?? null),
                'executor_nome'      => $r->input('executor_nome', $ch->executor_nome ?? null),
                'data_execucao'      => $r->input('data_execucao', null),
                'equipamento_id'     => $r->input('equipamento_id', $ch->equipamento_id ?? null),
                'deposito_id'        => $r->input('deposito_id',  $ch->deposito_id  ?? null),
                'galpao_id'          => $r->input('galpao_id',    $ch->galpao_id    ?? null),
                'local_id'           => $r->input('local_id',     $ch->local_id     ?? null),
                'assinatura_cliente' => null,
                'cobranca_prevista'  => $r->boolean('cobranca_prevista', false) ? 1 : 0,
                'status'             => 'pendente',
                'created_at'         => $now,
                'updated_at'         => $now,
            ];

            $osId = DB::table('manutencao_ordens')->insertGetId($osData);

            $numero = sprintf('OS-%s-%06d', $now->format('Y'), $osId);
            DB::table('manutencao_ordens')->where('id', $osId)->update([
                'numero_os' => $numero,
                'updated_at' => $now,
            ]);

            if (Schema::hasTable('manutencao_ordem_itens')) {
                $itens = DB::table('manutencao_chamado_itens')
                    ->where('chamado_id', (int) $id)
                    ->get([
                        'produto_id',
                        'unidade',
                        'qtd_prevista',
                        'observacao',
                        'origem_deposito_id',
                        'origem_galpao_id',
                        'origem_local_id',
                    ]);

                if ($itens->count()) {
                    $rows = [];
                    foreach ($itens as $it) {
                        $rows[] = [
                            'ordem_id'           => $osId,
                            'produto_id'         => $it->produto_id,
                            'unidade'            => $it->unidade,
                            'qtd_prevista'       => $it->qtd_prevista,
                            'observacao'         => $it->observacao,
                            'origem_deposito_id' => $it->origem_deposito_id,
                            'origem_galpao_id'   => $it->origem_galpao_id,
                            'origem_local_id'    => $it->origem_local_id,
                            'status'             => 'pendente',
                            'created_at'         => $now,
                            'updated_at'         => $now,
                        ];
                    }
                    if (!empty($rows)) {
                        DB::table('manutencao_ordem_itens')->insert($rows);
                    }
                }
            }

            $upd = ['updated_at' => $now];
            if (Schema::hasColumn('manutencao_chamados', 'precisa_os')) $upd['precisa_os'] = 1;
            DB::table('manutencao_chamados')->where('id', (int) $id)->update($upd);

            DB::commit();
            return response()->json([
                'ok'        => true,
                'os_id'     => (int) $osId,
                'os_numero' => $numero,
                'print_url' => route('supplychain.chamados.ordens.print', ['id' => $osId]),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'error' => 'Falha ao gerar OS: ' . $e->getMessage()], 500);
        }
    }

    /* ------------------------ itens / materiais ------------------------ */

    public function itens($id)
    {
        $this->guardNumericId($id);

        $cols = [
            'mci.id',
            'mci.chamado_id',
            'mci.produto_id',
            'mci.unidade',
            'mci.qtd_prevista as qtd',
            'mci.observacao',
            'mci.origem_deposito_id',
            'mci.origem_galpao_id',
            'mci.origem_local_id',
            'mci.tipo_lancamento',
            'mci.autoriza',
            'mci.lancamento_id',
            'mci.lancado_em',
            'mci.lancado_por',
            'mci.created_at',
            'mci.updated_at',
            'p.sku',
            'p.nome_descricao as produto_nome',
            DB::raw('COALESCE(um.sigla, um.descricao, mci.unidade) as unidade_label'),
            'd.nome as deposito_nome',
            'g.nome as galpao_nome',
            'l.local as local_nome',
            'l.rua as local_rua',
        ];

        // se a coluna id_unico existir, inclui no select
        if (Schema::hasColumn('manutencao_chamado_itens', 'id_unico')) {
            $cols[] = 'mci.id_unico';
        }
        
         if (Schema::hasColumn('manutencao_chamado_itens', 'deposito_id')) {
            $cols[] = 'mci.deposito_id';
        }

        $itens = DB::table('manutencao_chamado_itens as mci')
            ->leftJoin('produtos as p', 'p.id', '=', 'mci.produto_id')
            ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
            ->leftJoin('depositos as d', 'd.id', '=', 'mci.origem_deposito_id')
            ->leftJoin('galpoes   as g', 'g.id', '=', 'mci.origem_galpao_id')
            ->leftJoin('locais    as l', 'l.id', '=', 'mci.origem_local_id')
            ->where('mci.chamado_id', (int) $id)
            ->orderBy('mci.created_at', 'asc')
            ->get($cols);

        return response()->json(['data' => $itens]);
    }


    /**
     * Disponibilidade do produto (depósito/galpão/locais)
     * Somente lançamentos autorizados.
     * Saldo disponível por depósito + galpão = E/TE - S/TS - reservas.
     */

    public function produtoDisponivel(Request $request)
    {
        $produtoId = (int) $request->get('produto_id');
        $sku       = trim((string) $request->get('sku', ''));

        // --- localizar produto (por ID ou SKU) ---
        $produto = DB::table('produtos as p')
            ->when($produtoId, function ($q) use ($produtoId) {
                $q->where('p.id', $produtoId);
            })
            ->when(!$produtoId && $sku !== '', function ($q) use ($sku) {
                $q->where('p.sku', $sku);
            })
            ->first();

        if (!$produto) {
            return response()->json([
                'ok'    => false,
                'error' => 'Produto não encontrado.',
            ], 404);
        }

        // --- depósito / galpão (p/ saldo) ---
        $depositoId = (int) $request->get('deposito_id', $this->DEFAULT_DEPOSITO);
        $galpaoId   = (int) $request->get('galpao_id',   $this->DEFAULT_GALPAO);

        // =============== SALDO NORMAL (lancamento_estoque_nv) ===============
        $mov = DB::table('lancamento_estoque_nv as le')
            ->selectRaw("
            SUM(CASE WHEN le.tipo IN ('E','TE') THEN le.qtd ELSE 0 END) as entradas,
            SUM(CASE WHEN le.tipo IN ('S','TS') THEN le.qtd ELSE 0 END) as saidas
        ")
            ->where('le.produto_id',  $produto->id)
            ->where('le.deposito_id', $depositoId)
            ->where('le.galpao_id',   $galpaoId)
            ->where('le.autoriza',    1)
            ->first();

        $entradas        = (float) ($mov->entradas ?? 0);
        $saidas          = (float) ($mov->saidas   ?? 0);
        $saldoDisponivel = $entradas - $saidas;

        // =============== NOTEIROS (IDs ÚNICOS) ===============
        $noteiros = collect();
        $locais   = collect(); // vamos popular só se NÃO tiver noteiro

        if (Schema::hasTable('produto_noteiros')) {
            $noteirosRaw = DB::table('produto_noteiros as pn')
                ->leftJoin('locais as l', 'l.id', '=', 'pn.local_id')
                ->select(
                    'pn.id',
                    'pn.id_noteiro',
                    'pn.deposito_id',
                    'pn.galpao_id',
                    'pn.local_id',
                    'pn.status',
                    'l.local',
                    'l.rua'
                )
                ->where('pn.produto_id',  $produto->id)
                ->where('pn.status',      'em_estoque')
                ->where('pn.deposito_id', $depositoId)
                ->where('pn.galpao_id',   $galpaoId)
                ->orderBy('pn.id_noteiro')
                ->get();

            $noteiros = $noteirosRaw->map(function ($n) {
                $localDesc = trim(
                    ($n->local ?? '') .
                        ($n->rua ? ' · Rua ' . $n->rua : '')
                );

                return [
                    'id'         => $n->id,                  // ID interno
                    'id_noteiro' => $n->id_noteiro,          // ID único
                    'label'      => (string) $n->id_noteiro, // texto principal no combo
                    'local_nome' => $localDesc,              // linha de apoio (local/rua)
                    'local_id'   => $n->local_id,
                ];
            })->values();
        }

        // =============== LOCAIS COM SALDO (só quando NÃO há noteiros) ===============
        if ($noteiros->isEmpty()) {
            $locaisRaw = DB::table('lancamento_estoque_nv as le')
                ->join('locais as l', 'l.id', '=', 'le.local_id')
                ->selectRaw("
                l.id,
                l.local,
                l.rua,
                SUM(
                    CASE
                        WHEN le.tipo IN ('E','TE') THEN le.qtd
                        WHEN le.tipo IN ('S','TS') THEN -le.qtd
                        ELSE 0
                    END
                ) as saldo
            ")
                ->where('le.produto_id',  $produto->id)
                ->where('le.deposito_id', $depositoId)
                ->where('le.galpao_id',   $galpaoId)
                ->where('le.autoriza',    1)
                ->whereNotNull('le.local_id')
                ->groupBy('l.id', 'l.local', 'l.rua')
                ->havingRaw('saldo <> 0')
                ->orderBy('l.local')
                ->get();

            $locais = $locaisRaw->map(function ($r) {
                $label = trim(
                    $r->local .
                        ($r->rua ? ' · Rua ' . $r->rua : '')
                );

                return [
                    'id'    => $r->id,
                    'text'  => $label,
                    'saldo' => (float) $r->saldo,
                ];
            })->values();
        }

        return response()->json([
            'ok'               => true,
            'produto_id'       => $produto->id,
            'sku'              => $produto->sku,
            'saldo_disponivel' => $saldoDisponivel,
            'noteiros'         => $noteiros,          // se tiver, front entra no modo ID único
            'locais'           => $locais,            // se não tiver noteiro, front usa os locais
        ]);
    }




    /** Adiciona item/material e valida saldo por LOCAL para Saída */
    /** Adiciona item/material e valida saldo por LOCAL para Saída */
    public function addItem($id, Request $r)
    {
        $this->guardNumericId($id);
        $this->requireTech();

        $r->validate([
            'tipo'               => 'nullable|in:E,S',
            'tipo_lancamento'    => 'nullable|in:E,S',
            'produto_id'         => 'nullable|integer',
            'sku'                => 'nullable|string',
            'unidade'            => 'nullable|string|max:10',
            'autoriza'           => 'nullable|boolean',
            'observacao'         => 'nullable|string|max:255',
            'deposito_id'        => 'nullable|integer',
            'galpao_id'          => 'nullable|integer',
            'local_id'           => 'nullable|integer',
            'quantidade'         => 'nullable|numeric|min:0.0001',
            'locais'             => 'nullable|array',
            'locais.*.local_id'  => 'required_with:locais|integer|min:1',
            'locais.*.qtd'       => 'required_with:locais|numeric|min:0.0001',
            // IDs únicos (opcional)
            'noteiros'           => 'nullable|array',
            'noteiros.*'         => 'nullable|string',
        ]);

        $chamado = DB::table('manutencao_chamados')
            ->select('id', 'deposito_id', 'galpao_id', 'local_id', 'status')
            ->where('id', (int) $id)->first();
        if (!$chamado) {
            return response()->json(['ok' => false, 'error' => 'Chamado inexistente.'], 404);
        }

        $produto = DB::table('produtos as p')
            ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
            ->when(
                $r->filled('produto_id'),
                fn($q) => $q->where('p.id', (int) $r->input('produto_id')),
                fn($q) => $r->filled('sku') ? $q->where('p.sku', $r->input('sku')) : $q->whereRaw('1=0')
            )
            ->select([
                'p.id',
                'p.sku',
                'p.nome_descricao',
                'p.id_unidade',
                DB::raw('um.sigla as um_sigla'),
                DB::raw('um.descricao as um_desc'),
            ])
            ->first();

        if (!$produto) {
            return response()->json(['ok' => false, 'error' => 'Informe um produto válido (ID ou SKU).'], 422);
        }

        $produtoId = (int) $produto->id;
        $unidade   = trim((string) $r->input('unidade', ''));
        if ($unidade === '') {
            $unidade = (string) ($produto->um_sigla ?: $produto->um_desc ?: 'UN');
        }
        $unidade   = mb_substr($unidade, 0, 10);

        $tipo = strtoupper($r->input('tipo', $r->input('tipo_lancamento', 'S')));
        if (!in_array($tipo, ['E', 'S'], true)) $tipo = 'S';

        $autoriza        = $r->boolean('autoriza', true) ? 1 : 0;
        $observacaoBase  = trim((string) $r->input('observacao', ''));

        // IDs únicos selecionados (noteiros[])
        $noteiros  = (array) $r->input('noteiros', []);
        $noteiros  = array_values(array_filter(array_map('strval', $noteiros)));
        $temIdUnico = !empty($noteiros);

        /**
         * IMPORTANTE:
         *  - Caso NÃO tenha IDs únicos → usa depósito/galpão padrão (Matéria-Prima).
         *  - Caso TENHA IDs únicos   → força depósito 1 / galpão 1 (estoque de IDs únicos).
         */
        if ($temIdUnico) {
            $depositoId = 1;
            $galpaoId   = 1;
        } else {
            $depositoId = $this->DEFAULT_DEPOSITO;
            $galpaoId   = $this->DEFAULT_GALPAO;
        }

        // --- Montagem dos lotes (local + qtd [+ id_unico]) ---
        $lotes = [];

        // 1) Se vieram "locais" no payload, usa normalmente (modo NÃO-id-único)
        if (is_array($r->input('locais')) && !$temIdUnico) {
            foreach ($r->input('locais') as $L) {
                $lid = (int) ($L['local_id'] ?? 0);
                $qtd = (float) ($L['qtd'] ?? 0);
                if ($lid > 0 && $qtd > 0) {
                    $lotes[] = ['local_id' => $lid, 'qtd' => $qtd];
                }
            }
        } elseif (!$temIdUnico) {
            // 2) Fallback simples (sem ID único): local_id + quantidade
            $lid = (int) ($r->input('local_id') ?? $chamado->local_id ?? 0);
            $qtd = (float) $r->input('quantidade', 0);
            if ($lid > 0 && $qtd > 0) {
                $lotes[] = ['local_id' => $lid, 'qtd' => $qtd];
            }
        }

        /**
         * 3) CASO ESPECIAL: IDs ÚNICOS
         *    -> Buscar produto_noteiros por ID único, 1 unidade por registro,
         *       respeitando depósito/galpão 1/1.
         *    -> Montar UM LOTE POR ID, para gravar uma linha por id_unico.
         */
        if ($temIdUnico) {
            if (!Schema::hasTable('produto_noteiros')) {
                return response()->json([
                    'ok'    => false,
                    'error' => 'Tabela produto_noteiros não encontrada para IDs únicos.',
                ], 500);
            }

            // Descobre qual coluna é o "código" do ID único
            $codigoCol = 'id';
            if (Schema::hasColumn('produto_noteiros', 'id_noteiro')) {
                $codigoCol = 'id_noteiro';
            } elseif (Schema::hasColumn('produto_noteiros', 'noteiro_id')) {
                $codigoCol = 'noteiro_id';
            }

            if (!Schema::hasColumn('produto_noteiros', 'local_id')) {
                return response()->json([
                    'ok'    => false,
                    'error' => 'IDs únicos não possuem local vinculado (coluna local_id ausente em produto_noteiros).',
                ], 500);
            }

            $rowsPn = DB::table('produto_noteiros')
                ->select('local_id', DB::raw($codigoCol . ' as codigo'))
                ->where('produto_id', $produtoId)
                ->whereIn($codigoCol, $noteiros)
                ->where('status', 'em_estoque')
                ->where('deposito_id', $depositoId)
                ->where('galpao_id',   $galpaoId)
                ->get();

            foreach ($rowsPn as $pn) {
                $lid    = (int) ($pn->local_id ?? 0);
                $codigo = (string) ($pn->codigo ?? '');
                if ($lid > 0 && $codigo !== '') {
                    // 1 unidade por ID único
                    $lotes[] = [
                        'local_id' => $lid,
                        'qtd'      => 1.0,
                        'id_unico' => $codigo,
                    ];
                }
            }
        }

        // Se não tiver lotes, erro
        if (empty($lotes)) {
            return response()->json([
                'ok'    => false,
                'error' => 'Selecione ao menos um local com quantidade ou IDs únicos válidos.',
            ], 422);
        }

        // Se tiver IDs únicos, garante que a soma das quantidades corresponde ao nº de IDs
        if ($temIdUnico) {
            $totalQtd = 0.0;
            foreach ($lotes as $L) {
                $totalQtd += (float) $L['qtd'];
            }
            if ($totalQtd != count($noteiros)) {
                return response()->json([
                    'ok'    => false,
                    'error' => "Quantidade total informada ({$totalQtd}) é diferente da quantidade de IDs únicos selecionados (" . count($noteiros) . ").",
                ], 422);
            }
        }

        // Validação de saldo por LOCAL para Saída
        if ($tipo === 'S') {
            foreach ($lotes as $L) {
                $dispLocal = $this->saldoProdutoLocal($produtoId, $depositoId, $galpaoId, (int) $L['local_id']);
                if ((float) $L['qtd'] > (float) $dispLocal) {
                    return response()->json([
                        'ok'    => false,
                        'error' => "Qtd solicitada ({$L['qtd']}) excede saldo do local {$L['local_id']} (disp: {$dispLocal}).",
                    ], 422);
                }
            }
        }

        // Insert
        $inserted = [];
        DB::beginTransaction();
        try {
            foreach ($lotes as $L) {
                $idUnico = $L['id_unico'] ?? null;

                // Observação por linha
                $obs = $observacaoBase;
                if ($idUnico) {
                    $tag = 'ID único: ' . $idUnico;
                    $obs = $obs !== '' ? $obs . ' | ' . $tag : $tag;
                }

                $itemId = DB::table('manutencao_chamado_itens')->insertGetId([
                    'chamado_id'         => (int) $chamado->id,
                    'produto_id'         => $produtoId,
                    'unidade'            => $unidade,
                    'qtd_prevista'       => $L['qtd'],
                    'observacao'         => $obs,
                    'origem_deposito_id' => $depositoId,
                    'origem_galpao_id'   => $galpaoId ?: null,
                    'origem_local_id'    => (int) $L['local_id'] ?: null,
                    'tipo_lancamento'    => $tipo,
                    'autoriza'           => $autoriza,
                    'id_unico'           => $idUnico,     // <<< NOVO
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);

                $inserted[] = (int) $itemId;
            }

            $rows = DB::table('manutencao_chamado_itens as mci')
                ->leftJoin('produtos as p', 'p.id', '=', 'mci.produto_id')
                ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
                ->leftJoin('depositos as d', 'd.id', '=', 'mci.origem_deposito_id')
                ->leftJoin('galpoes   as g', 'g.id', '=', 'mci.origem_galpao_id')
                ->leftJoin('locais    as l', 'l.id', '=', 'mci.origem_local_id')
                ->whereIn('mci.id', $inserted)
                ->orderBy('mci.created_at', 'asc')
                ->get([
                    'mci.id',
                    'mci.chamado_id',
                    'mci.produto_id',
                    'mci.unidade',
                    'mci.qtd_prevista as qtd',
                    'mci.observacao',
                    'mci.origem_deposito_id',
                    'mci.origem_galpao_id',
                    'mci.origem_local_id',
                    'mci.tipo_lancamento',
                    'mci.autoriza',
                    'mci.lancamento_id',
                    'mci.lancado_em',
                    'mci.lancado_por',
                    'mci.created_at',
                    'mci.updated_at',
                    'mci.id_unico',                         // <<< garantir que venha pro front
                    'p.sku',
                    'p.nome_descricao as produto_nome',
                    DB::raw('COALESCE(um.sigla, um.descricao, mci.unidade) as unidade_label'),
                    'd.nome as deposito_nome',
                    'g.nome as galpao_nome',
                    'l.local as local_nome',
                    'l.rua as local_rua',
                ]);

            DB::commit();
            return response()->json(['ok' => true, 'itens' => $rows->values()]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'error' => 'Falha ao inserir itens: ' . $e->getMessage()], 500);
        }
    }





    /* ------------------------ anexos ------------------------ */

    public function anexos($id)
    {
        $rows = DB::table('manutencao_chamados_anexos')
            ->where('chamado_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function anexar($id, Request $r)
    {
        $this->guardNumericId($id);
        $this->requireTech();

        $r->validate([
            'arquivo'   => 'required|file|max:10240',
            'tipo'      => 'nullable|in:foto,pdf,xml,outro',
            'descricao' => 'nullable|string|max:255',
        ]);

        $path = $r->file('arquivo')->store("public/chamados/$id");
        $rel  = ltrim(str_replace('public/', 'storage/', $path), '/');

        DB::table('manutencao_chamados_anexos')->insert([
            'chamado_id' => (int) $id,
            'arquivo'    => $rel,
            'tipo'       => $r->input('tipo', 'outro'),
            'descricao'  => $r->input('descricao'),
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'arquivo' => $rel]);
    }

    /* ------------------------ data-driven (tipos) ------------------------ */

    public function tiposCategorias(Request $r)
    {
        $rows = DB::table('tipo_chamado')
            ->select('categoria')
            ->where('ativo', 1)
            ->groupBy('categoria')
            ->orderBy('categoria')
            ->get();

        return response()->json([
            'ok' => true,
            'results' => $rows->map(fn($x) => ['id' => $x->categoria, 'text' => $x->categoria])->values(),
        ]);
    }

    public function tiposListar(Request $r)
    {
        $categoria = (string) $r->query('categoria', '');

        $q = DB::table('tipo_chamado')
            ->select('codigo', 'nome', 'categoria', 'ativo')
            ->where('ativo', 1);

        if ($categoria !== '') $q->where('categoria', $categoria);

        $rows = $q->orderBy('nome')->get();

        return response()->json([
            'ok' => true,
            'results' => $rows->map(fn($x) => [
                'id'   => $x->codigo,
                'text' => $x->nome,
                'extra' => [
                    'categoria'          => $x->categoria,
                    'exige_pecas'        => false,
                    'exige_operador'     => false,
                    'exige_local'        => false,
                    'exige_equipamentos' => false,
                ],
            ])->values(),
        ]);
    }

    /* ------------------------ Select2 (APIs Gecko) ------------------------ */

    public function s2Maquinas(Request $r)
    {
        $idLocal = trim((string) $r->query('id_local', ''));
        $q       = trim((string) $r->query('q', ''));
        $numero  = trim((string) $r->query('numero', ''));
        $limit   = min(max((int) $r->query('limit', 50), 1), 200);

        try {
            $params = [];
            if ($idLocal !== '') {
                $params['id_local'] = $idLocal;
            }

            $resp = Http::timeout(10)
                ->get('https://www.geckobrasil.com/api/lottosys/api_vw_maquinas.php', $params)
                ->json();

            $arr = is_array($resp)
                ? (array_key_exists('maquinas', $resp) ? $resp['maquinas'] : $resp)
                : [];

            if ($idLocal !== '') {
                $arr = array_values(array_filter($arr, function ($m) use ($idLocal) {
                    $lid = (string) ($m['id_local'] ?? $m['local_id'] ?? $m['idLocal'] ?? '');
                    return $lid === '' ? true : ($lid === $idLocal);
                }));
            }

            $out = [];
            foreach ($arr as $m) {
                $idNumero = (string) ($m['numero'] ?? $m['id'] ?? $m['id_maquina'] ?? '');
                if (!$idNumero) continue;

                if ($numero !== '' && $idNumero !== $numero) {
                    continue;
                }

                $nm  = trim((string) ($m['nome'] ?? $m['descricao'] ?? $m['jogo'] ?? ''));
                $txt = $nm ? ($idNumero . ' — ' . $nm) : $idNumero;

                if ($q !== '' && stripos($txt, $q) === false) {
                    continue;
                }

                $out[] = [
                    'id'   => $idNumero,
                    'text' => $txt,
                    'extra' => [
                        'id_local'      => $m['id_local']   ?? $m['local_id'] ?? null,
                        'operador_id'   => $m['id_login']   ?? null,
                        'operador_nome' => $m['operador']   ?? null,
                    ],
                ];

                if (count($out) >= $limit) break;
            }

            return response()->json(['results' => $out]);
        } catch (\Throwable $e) {
            return response()->json(['results' => []]);
        }
    }

    public function s2Locais(Request $r)
    {
        $opId = trim((string) $r->query('operador_id', ''));
        try {
            if ($opId !== '') {
                $resp = Http::timeout(10)->asJson()
                    ->post('https://www.geckobrasil.com/api/lottosys/api_locais_operador.php', [
                        'id_operador' => $opId,
                    ])->json();
                $locais = [];
                if (is_array($resp)) {
                    if (!empty($resp['locais']) && is_array($resp['locais'])) $locais = $resp['locais'];
                    else foreach ($resp as $maybeOp) {
                        $oid = (string) ($maybeOp['id'] ?? $maybeOp['operador_id'] ?? '');
                        if ($oid === $opId && !empty($maybeOp['locais']) && is_array($maybeOp['locais'])) {
                            $locais = $maybeOp['locais'];
                            break;
                        }
                    }
                }
            } else {
                $resp = Http::timeout(10)
                    ->get('https://www.geckobrasil.com/api/lottosys/api_locais_operador.php')
                    ->json();
                $locais = [];
                if (is_array($resp)) {
                    if (!empty($resp['locais']) && is_array($resp['locais'])) $locais = $resp['locais'];
                    else foreach ($resp as $maybeOp) if (!empty($maybeOp['locais']) && is_array($maybeOp['locais']))
                        $locais = array_merge($locais, $maybeOp['locais']);
                }
            }

            $seen = [];
            $out = [];
            foreach ($locais as $l) {
                $id = (string) ($l['id_local'] ?? $l['id'] ?? '');
                if (!$id || isset($seen[$id])) continue;
                $nome = trim((string) ($l['nome'] ?? $l['descricao'] ?? $l['local'] ?? 'Local'));
                $rua  = trim((string) ($l['endereco'] ?? $l['rua'] ?? ''));
                $out[] = ['id' => $id, 'text' => $nome . ($rua ? " — $rua" : '')];
                $seen[$id] = true;
            }

            return response()->json(['results' => $out]);
        } catch (\Throwable $e) {
            return response()->json(['results' => []]);
        }
    }

    public function s2Operadores(Request $r)
    {
        try {
            $json = Http::timeout(8)
                ->get('https://www.geckobrasil.com/api/lottosys/api_dados_operadores.php')
                ->json();

            $ops = $json['operadores'] ?? $json ?? [];
            $q   = mb_strtolower(trim($r->get('q', '')));
            $res = [];

            foreach ($ops as $op) {
                $id = (string) ($op['id'] ?? '');
                $nm = trim((string) ($op['nome'] ?? ''));
                if (!$id) continue;
                if ($q && $nm && !str_contains(mb_strtolower($nm), $q)) continue;
                $res[] = ['id' => $id, 'text' => $nm];
            }
            return response()->json(['results' => $res]);
        } catch (\Throwable $e) {
            return response()->json(['results' => []]);
        }
    }

    /* ------------------------ galpão / local ------------------------ */

    public function galpoesByDeposito(int $deposito_id)
    {
        $rows = DB::table('galpoes')->where('deposito_id', $deposito_id)->orderBy('nome')->get(['id', 'nome']);
        return response()->json(['results' => $rows->map(fn($g) => ['id' => $g->id, 'text' => $g->nome])->values()]);
    }

    public function locaisByGalpao(int $galpao_id)
    {
        $rows = DB::table('locais')->where('galpao_id', $galpao_id)->orderBy('local')->get(['id', 'local']);
        return response()->json(['results' => $rows->map(fn($l) => ['id' => $l->id, 'text' => $l->local])->values()]);
    }

    /* ------------------------ lançar estoque ------------------------ */

    public function lancarEstoque($chamadoId, Request $r)
    {
        $this->guardNumericId($chamadoId);
        $this->requireTech();

        $idsSelecionados = array_filter(array_map('intval', (array) $r->input('item_ids', [])));

        $q = DB::table('manutencao_chamado_itens')
            ->where('chamado_id', (int) $chamadoId)
            ->whereNull('lancamento_id')
            ->where('autoriza', 1);

        if (!empty($idsSelecionados)) {
            $q->whereIn('id', $idsSelecionados);
        }

        // ====== SELECT das colunas (incluindo id_unico se existir) ======
        $cols = [
            'id',
            'produto_id',
            'qtd_prevista',
            'tipo_lancamento',
            'unidade',
            'origem_deposito_id',
            'origem_galpao_id',
            'origem_local_id',
            'observacao',
        ];

        if (Schema::hasColumn('manutencao_chamado_itens', 'id_unico')) {
            $cols[] = 'id_unico';
        }

        $itens = $q->get($cols);

        if ($itens->isEmpty()) {
            return response()->json([
                'ok'    => false,
                'error' => 'Nenhum item pendente/autorizado para lançar.',
            ], 422);
        }

        $now    = now();
        $resumo = ['ok' => true, 'lançados' => [], 'erros' => []];

        DB::beginTransaction();
        try {
            foreach ($itens as $it) {
                if (!$it->produto_id) {
                    $resumo['erros'][] = [
                        'item_id' => $it->id,
                        'motivo'  => 'produto_id nulo',
                    ];
                    continue;
                }

                // Fallback para depósito/galpão padrão caso não venha preenchido
                $dep = (int) ($it->origem_deposito_id ?: $this->DEFAULT_DEPOSITO);
                $gal = (int) ($it->origem_galpao_id   ?: $this->DEFAULT_GALPAO);
                $loc = $it->origem_local_id ?: null;

                // ====== Extrair IDs únicos ======
                $noteiroCods = [];

                // 1) Preferencial: coluna id_unico (1 por linha)
                if (property_exists($it, 'id_unico') && !empty($it->id_unico)) {
                    $noteiroCods[] = (string) $it->id_unico;
                }

                // 2) Fallback: parse da observação (itens antigos)
                if (empty($noteiroCods) && !empty($it->observacao)) {
                    $obsText = (string) $it->observacao;

                    // Aceita várias variantes de marcador
                    $markers = ['ID único:', 'IDs únicos:', 'Ids únicos:'];
                    foreach ($markers as $marker) {
                        $pos = mb_stripos($obsText, $marker);
                        if ($pos !== false) {
                            $idsStr = trim(mb_substr($obsText, $pos + mb_strlen($marker)));
                            // pega só até a primeira quebra de linha, se existir
                            $idsStr = preg_split('/\r\n|\r|\n/', $idsStr)[0] ?? $idsStr;
                            $parts  = preg_split('/[;,]+/', $idsStr);
                            foreach ($parts as $p) {
                                $p = trim($p);
                                if ($p !== '') {
                                    $noteiroCods[] = $p;
                                }
                            }
                            break;
                        }
                    }
                }

                // ====== Validação de saldo para Saída ======
                if ($it->tipo_lancamento === 'S') {
                    $disp = $loc
                        ? $this->saldoProdutoLocal($it->produto_id, $dep, (int) $gal, (int) $loc)
                        : $this->saldoProduto($it->produto_id, $dep);

                    if ((float) $it->qtd_prevista > (float) $disp) {
                        $resumo['erros'][] = [
                            'item_id' => $it->id,
                            'motivo'  => "sem saldo (disp: $disp)",
                        ];
                        continue;
                    }
                }

                // ====== Monta payload de insert no lancamento_estoque_nv ======
                $insertData = [
                    'produto_id'     => $it->produto_id,
                    'deposito_id'    => $dep,
                    'galpao_id'      => $gal,
                    'local_id'       => $loc,
                    'tipo'           => $it->tipo_lancamento,
                    'ordem_id'       => null,
                    'qtd'            => $it->qtd_prevista,
                    'valor_unit'     => null,
                    'valor_total'    => null,
                    'data_movimento' => $now->toDateString(),
                    'obc_lanc'       => 'Lançado via Chamado ID ' . $chamadoId . ' / Item ' . $it->id,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                    'autoriza'       => 1,
                    'autoriza_por'   => Auth::id(),
                    'autoriza_em'    => $now,
                    'autoriza_obs'   => 'Chamado manutenção',
                ];

                // Se houver coluna noteiro_id no lancamento_estoque_nv → grava o ID único
                if (
                    !empty($noteiroCods)
                    && Schema::hasColumn('lancamento_estoque_nv', 'noteiro_id')
                ) {
                    // Como o addItem já gera 1 id_unico por linha, pegamos o primeiro
                    $insertData['noteiro_id'] = $noteiroCods[0];
                }

                $lancId = DB::table('lancamento_estoque_nv')->insertGetId($insertData);

                // Atualiza item do chamado com referência ao lançamento
                DB::table('manutencao_chamado_itens')
                    ->where('id', $it->id)
                    ->update([
                        'lancamento_id' => $lancId,
                        'lancado_em'    => $now,
                        'lancado_por'   => Auth::id(),
                        'updated_at'    => $now,
                    ]);

                // ====== Se for SAÍDA com IDs únicos → marcar produto_noteiros ======
                if (
                    !empty($noteiroCods)
                    && $it->tipo_lancamento === 'S'
                    && Schema::hasTable('produto_noteiros')
                    && Schema::hasColumn('produto_noteiros', 'status')
                ) {
                    // Descobre qual coluna é o código do noteiro
                    $codigoCol = null;
                    if (Schema::hasColumn('produto_noteiros', 'id_noteiro')) {
                        $codigoCol = 'id_noteiro';
                    } elseif (Schema::hasColumn('produto_noteiros', 'noteiro_id')) {
                        $codigoCol = 'noteiro_id';
                    } elseif (Schema::hasColumn('produto_noteiros', 'id')) {
                        $codigoCol = 'id';
                    }

                    if ($codigoCol) {
                        DB::table('produto_noteiros')
                            ->where('produto_id', $it->produto_id)
                            ->whereIn($codigoCol, $noteiroCods)
                            ->update([
                                'status'     => 'baixado',
                                'updated_at' => $now,
                            ]);
                    }
                }

                $resumo['lançados'][] = [
                    'item_id'       => $it->id,
                    'lancamento_id' => $lancId,
                ];
            }

            if (empty($resumo['lançados'])) {
                DB::rollBack();
                return response()->json([
                    'ok'       => false,
                    'error'    => 'Nenhum item pôde ser lançado.',
                    'detalhes' => $resumo['erros'],
                ], 422);
            }

            DB::commit();
            return response()->json($resumo);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'ok'    => false,
                'error' => 'Falha ao lançar no estoque: ' . $e->getMessage(),
            ], 500);
        }
    }



    public function removerItem($chamadoId, $itemId)
    {
        $this->guardNumericId($chamadoId);
        $this->guardNumericId($itemId);
        $this->requireTech();

        $item = DB::table('manutencao_chamado_itens')
            ->where('id', (int) $itemId)
            ->where('chamado_id', (int) $chamadoId)
            ->first();

        if (!$item) return response()->json(['ok' => false, 'error' => 'Item não encontrado.'], 404);
        if (!empty($item->lancamento_id)) {
            return response()->json(['ok' => false, 'error' => 'Item já lançado no estoque; não pode remover.'], 422);
        }

        DB::table('manutencao_chamado_itens')->where('id', (int) $itemId)->delete();

        return response()->json(['ok' => true]);
    }

    public function marcarComentariosLidos($id)
    {
        $uid    = Auth::id();
        $isTech = in_array($uid, config('sc.tecnicos', []), true);

        DB::table('manutencao_chamados_comentarios')
            ->where('chamado_id', $id)
            ->where('user_id', '!=', $uid)
            ->when($isTech, function ($q) {
                $q->whereNull('lido_por_tecnico_em')
                    ->update(['lido_por_tecnico_em' => now()]);
            }, function ($q) {
                $q->whereNull('lido_por_solicitante_em')
                    ->update(['lido_por_solicitante_em' => now()]);
            });

        return response()->json(['ok' => true]);
    }
}
