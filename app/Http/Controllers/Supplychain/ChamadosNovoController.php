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

    private int $DEPOSITO_MATERIA_PRIMA = 1; // DEV pode ser 4
    private int $DEPOSITO_MANUTENCAO    = 4;
    private int $GALPAO_ASSIST_TEC      = 14;

    /** Cache simples para Schema::hasColumn/hasTable (evita repetir em loops) */
    private static array $schemaCache = [];

    /* ------------------------ schema helpers ------------------------ */

    private function hasTable(string $table): bool
    {
        $k = "t:$table";
        if (!array_key_exists($k, self::$schemaCache)) {
            self::$schemaCache[$k] = Schema::hasTable($table);
        }
        return (bool) self::$schemaCache[$k];
    }

    private function hasColumn(string $table, string $col): bool
    {
        $k = "c:$table:$col";
        if (!array_key_exists($k, self::$schemaCache)) {
            self::$schemaCache[$k] = Schema::hasColumn($table, $col);
        }
        return (bool) self::$schemaCache[$k];
    }

    /* ------------------------ helpers ------------------------ */

    private function guardNumericId($id): void
    {
        if (!ctype_digit((string) $id)) abort(404);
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
            $this->hasColumn('manutencao_chamados', 'solicitante_id') &&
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
        if ($this->hasTable('reservas_estoque')) {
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
        if ($this->hasTable('reservas_estoque') && $this->hasColumn('reservas_estoque', 'local_id')) {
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
            // defaults (caso sua tabela não tenha essas flags)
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
        $prioridade = trim((string) $r->query('prioridade', ''));
        $tipo   = trim((string) $r->query('tipo', ''));
        $q      = trim((string) $r->query('q', ''));

        $tbl = 'manutencao_chamados';

        $hasSolic   = $this->hasColumn($tbl, 'solicitante_id');
        $hasOp      = $this->hasColumn($tbl, 'operador_id');
        $hasOpLoc   = $this->hasColumn($tbl, 'operador_local_id');
        $hasEquip   = $this->hasColumn($tbl, 'equipamento_id');
        $hasDataIni = $this->hasColumn($tbl, 'data_inicio_execucao');
        $hasTecId   = $this->hasColumn($tbl, 'tecnico_id');
        $hasNotiTec = $this->hasColumn($tbl, 'tem_novo_comentario_tec');
        $hasNotiCli = $this->hasColumn($tbl, 'tem_novo_comentario_cli');
        $hasPrioridade = $this->hasColumn($tbl, 'prioridade');

        $cols = [
            'mc.id',
            'mc.numero_chamado',
            'mc.status',
            'mc.tipo',

            $hasOp    ? 'mc.operador_id'       : 'NULL as operador_id',
            $hasOpLoc ? 'mc.operador_local_id' : 'NULL as operador_local_id',
            $hasEquip ? 'mc.equipamento_id'    : 'NULL as equipamento_id',

            $hasSolic ? 'mc.solicitante_id'    : 'NULL as solicitante_id',

            'tc.categoria  as tipo_categoria',
            'tc.nome       as tipo_nome',

            'mc.created_at as data_abertura',
            $hasDataIni ? 'mc.data_inicio_execucao' : 'NULL as data_inicio_execucao',

            $hasTecId ? 'tu.first_name as tecnico_nome' : 'NULL as tecnico_nome',

            'TIMESTAMPDIFF(HOUR, mc.created_at, NOW()) as horas_decorridas',

            $hasNotiTec ? 'mc.tem_novo_comentario_tec' : '0 as tem_novo_comentario_tec',
            $hasNotiCli ? 'mc.tem_novo_comentario_cli' : '0 as tem_novo_comentario_cli',
        ];

        $qb = DB::table($tbl . ' as mc')
            ->leftJoin('tipo_chamado as tc', 'tc.id', '=', 'mc.tipo_chamado_id')
            ->leftJoin('users as tu', 'tu.id', '=', 'mc.tecnico_id')
            ->selectRaw(implode(",\n", $cols));

        $this->applyOwnerFilterIfNeeded($qb);

        if ($status !== '' && strtolower($status) !== 'todos') {
            $qb->where('mc.status', $status);
        }
        if ($hasPrioridade && $prioridade !== '' && strtolower($prioridade) !== 'todas') {
            $qb->where('mc.prioridade', $prioridade);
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
            $json = Http::timeout(8)->retry(2, 200)->get('https://www.geckobrasil.com/api/lottosys/api_dados_operadores.php')->json();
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
            $resp = Http::timeout(10)->retry(2, 200)->get('https://www.geckobrasil.com/api/lottosys/api_locais_operador.php')->json();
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
            $resp = Http::timeout(10)->retry(2, 200)->get('https://www.geckobrasil.com/api/lottosys/api_vw_maquinas.php')->json();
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

        $equipPrincipal = $equipArray->first() ?: ((int) $r->input('equipamento_id') ?: null);

        try {
            DB::beginTransaction();

            $now = now();
            $abertura = $r->input('data_abertura')
                ? Carbon::parse($r->input('data_abertura'))
                : $now;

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

            if ($this->hasColumn('manutencao_chamados', 'solicitante_id')) {
                $data['solicitante_id'] = (int) ($r->input('solicitante_id') ?: Auth::id());
            }

            if ($this->hasColumn('manutencao_chamados', 'tem_novo_comentario_tec')) {
                $data['tem_novo_comentario_tec'] = 0;
            }
            if ($this->hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')) {
                $data['tem_novo_comentario_cli'] = 0;
            }

            $id = DB::table('manutencao_chamados')->insertGetId($data);

            $numero = sprintf('CH-%s-%06d', $now->format('Y'), $id);
            DB::table('manutencao_chamados')->where('id', $id)->update([
                'numero_chamado' => $numero,
                'updated_at'     => $abertura,
            ]);

            if ($equipArray->isNotEmpty() && $this->hasTable('manutencao_chamado_equipamentos')) {
                $rows = $equipArray->unique()->values()->map(fn($eqId) => [
                    'chamado_id'     => $id,
                    'equipamento_id' => $eqId,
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
            $this->hasColumn('manutencao_chamados', 'solicitante_id')
        ) {
            abort_if((int) $ch->solicitante_id !== (int) Auth::id(), 403);
        }

        if ($this->hasColumn('manutencao_chamados', 'tem_novo_comentario_tec') && $this->hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')) {
            $now = now();
            if ($this->isTech()) {
                DB::table('manutencao_chamados')
                    ->where('id', (int) $id)
                    ->update([
                        'tem_novo_comentario_tec' => 0,
                        'updated_at'              => $now,
                    ]);
            } elseif ($this->hasColumn('manutencao_chamados', 'solicitante_id') && Auth::check() && (int) $ch->solicitante_id === (int) Auth::id()) {
                DB::table('manutencao_chamados')
                    ->where('id', (int) $id)
                    ->update([
                        'tem_novo_comentario_cli' => 0,
                        'updated_at'              => $now,
                    ]);
            }
        }

        $os = $this->hasTable('manutencao_ordens')
            ? DB::table('manutencao_ordens')->where('chamado_id', (int) $id)->orderByDesc('id')->first(['id', 'numero_os'])
            : null;

        $routes = [
            'gerarOS' => route('supplychain.chamados.gerarOS', ['id' => $id]),
            'printOS' => $os ? route('supplychain.chamados.ordens.print', ['id' => $os->id]) : null,
        ];

        $base = rtrim('https://www.geckobrasil.com/api/lottosys', '/');

        $fetch = function (string $endpoint, array $params = [], string $method = 'GET') use ($base) {
            try {
                $http = Http::timeout(8)->retry(2, 200)->acceptJson();
                $res  = $method === 'POST'
                    ? $http->post($base . '/' . ltrim($endpoint, '/'), $params)
                    : $http->get($base . '/' . ltrim($endpoint, '/'), $params);

                return $res->ok() ? $res->json() : null;
            } catch (\Throwable $e) {
                return null;
            }
        };

        $operador = null;
        if (!empty($ch->operador_id)) {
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
        if (!empty($ch->operador_local_id)) {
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
        if (!empty($ch->equipamento_id)) {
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

        if ($this->hasColumn('manutencao_chamados', 'tem_novo_comentario_tec') && $this->hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')) {
            $now = now();
            if ($this->isTech()) {
                DB::table('manutencao_chamados')
                    ->where('id', (int) $id)
                    ->update([
                        'tem_novo_comentario_tec' => 0,
                        'updated_at'              => $now,
                    ]);
            } elseif ($this->hasColumn('manutencao_chamados', 'solicitante_id') && Auth::check()) {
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
        if ($this->hasColumn('manutencao_chamados', 'solicitante_id') && Auth::check()) {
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

        if ($this->hasColumn('manutencao_chamados', 'tem_novo_comentario_tec') && $this->hasColumn('manutencao_chamados', 'tem_novo_comentario_cli')) {
            $now    = now();
            $isTech = $this->isTech();
            $update = ['updated_at' => $now];

            if ($isTech) {
                $update['tem_novo_comentario_cli'] = 1;
                $update['tem_novo_comentario_tec'] = 0;
            } else {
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

        DB::table('manutencao_chamados')->where('id', (int) $id)->update($update);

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

        $r->validate(['obs' => 'nullable|string']);

        $ch = DB::table('manutencao_chamados')
            ->select('id', 'status', 'tecnico_id', 'data_inicio_execucao', 'observacoes')
            ->where('id', (int) $id)
            ->first();

        if (!$ch) return response()->json(['ok' => false, 'error' => 'Chamado inexistente.'], 404);

        $now   = now();
        $tecId = (int) (Auth::id() ?: 0);

        $update = [
            'status'     => 'finalizado',
            'updated_at' => $now,
        ];

        if (empty($ch->tecnico_id)) {
            $update['tecnico_id'] = $tecId;
        }

        if (empty($ch->data_inicio_execucao)) {
            $update['data_inicio_execucao'] = $now;
        }

        if ($obs = trim((string) $r->input('obs', ''))) {
            $user = Auth::user();
            $who  = $user?->name ?: ('user#' . Auth::id());
            $line = '[' . $now->format('d/m/Y H:i') . "] {$who} → finalizado: {$obs}";
            $update['observacoes'] = trim(($ch->observacoes ?? '') . "\n" . $line);
        }

        DB::table('manutencao_chamados')->where('id', (int) $id)->update($update);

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

        abort_unless($this->hasTable('manutencao_ordens'), 500, 'Tabela manutencao_ordens não existe.');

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

        $itens = $this->hasTable('manutencao_ordem_itens')
            ? DB::table('manutencao_ordem_itens as oi')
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
            ])
            : collect();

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
                $resp = Http::timeout(8)->retry(2, 200)->asJson()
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
                'nome'        => data_get($tmp, 'nome') ?? data_get($tmp, 'descricao') ?? data_get($tmp, 'local'),
                'endereco'    => data_get($tmp, 'endereco'),
                'id_local'    => data_get($tmp, 'id_local') ?? data_get($tmp, 'id'),
                'responsavel' => data_get($tmp, 'responsavel') ?? data_get($tmp, 'contato'),
                'contato'     => data_get($tmp, 'contato') ?? null,
            ];
        }

        // Equipamentos vinculados
        $equip_list = [];
        $equipamentos = collect();

        if ($this->hasTable('manutencao_chamado_equipamentos')) {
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

        return view('supplyChain.ordens.print', [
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

        if (!$this->hasTable('manutencao_ordens')) {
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

            if ($this->hasTable('manutencao_ordem_itens') && $this->hasTable('manutencao_chamado_itens')) {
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
                    if (!empty($rows)) DB::table('manutencao_ordem_itens')->insert($rows);
                }
            }

            $upd = ['updated_at' => $now];
            if ($this->hasColumn('manutencao_chamados', 'precisa_os')) $upd['precisa_os'] = 1;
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

        if ($this->hasColumn('manutencao_chamado_itens', 'id_unico')) {
            $cols[] = 'mci.id_unico';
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

    /* ------------------------ produto disponível ------------------------ */

    public function produtoDisponivel(Request $request)
    {
        $produtoId = (int) $request->get('produto_id');
        $sku       = trim((string) $request->get('sku', ''));

        $produto = DB::table('produtos as p')
            ->when($produtoId, fn($q) => $q->where('p.id', $produtoId))
            ->when(!$produtoId && $sku !== '', fn($q) => $q->where('p.sku', $sku))
            ->first();

        if (!$produto) {
            return response()->json(['ok' => false, 'error' => 'Produto não encontrado.'], 404);
        }

        // ✅ depósitos permitidos
        $depsPermitidos = [(int)$this->DEPOSITO_MATERIA_PRIMA, (int)$this->DEPOSITO_MANUTENCAO];
        $depReq = (int) $request->get('deposito_id', 0);

        // se o front mandar deposito_id válido, filtra só nele; senão busca nos dois
        $depsBusca = in_array($depReq, $depsPermitidos, true) ? [$depReq] : $depsPermitidos;

        // galpão opcional (se vier, aplica). se não vier, usa default por depósito
        $galReq = (int) $request->get('galpao_id', 0);

        $galpaoDefaultPorDep = [
            (int)$this->DEPOSITO_MATERIA_PRIMA => (int)$this->DEFAULT_GALPAO,  // ex: 1
            (int)$this->DEPOSITO_MANUTENCAO    => (int)$this->GALPAO_ASSIST_TEC, // ex: 14
        ];

        // ---------- saldo por depósito (somado por depósito/galpão quando aplicável) ----------
        $saldoPorDeposito = [];

        foreach ($depsBusca as $dep) {
            $gal = $galReq > 0 ? $galReq : ($galpaoDefaultPorDep[$dep] ?? (int)$this->DEFAULT_GALPAO);

            $mov = DB::table('lancamento_estoque_nv as le')
                ->selectRaw("
                SUM(CASE WHEN le.tipo IN ('E','TE') THEN le.qtd ELSE 0 END) as entradas,
                SUM(CASE WHEN le.tipo IN ('S','TS') THEN le.qtd ELSE 0 END) as saidas
            ")
                ->where('le.produto_id',  $produto->id)
                ->where('le.deposito_id', $dep)
                ->where('le.galpao_id',   $gal)
                ->where('le.autoriza',    1)
                ->first();

            $saldo = (float)($mov->entradas ?? 0) - (float)($mov->saidas ?? 0);

            // opcional: descontar reserva aqui também, se você quiser saldo "disponível"
            // $saldo = max(0, $saldo - $this->reservadoNoDepositoGalpao(...));

            $saldoPorDeposito[] = [
                'deposito_id' => $dep,
                'galpao_id'   => $gal,
                'saldo'       => $saldo,
            ];
        }

        // ---------- noteiros + locais (unificado) ----------
        $noteiros = collect();
        $locais   = collect();

        // NOTEIROS
        if ($this->hasTable('produto_noteiros')) {
            $qPn = DB::table('produto_noteiros as pn')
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
                ->where('pn.produto_id', $produto->id)
                ->where('pn.status', 'em_estoque')
                ->whereIn('pn.deposito_id', $depsBusca);

            if ($galReq > 0) {
                $qPn->where('pn.galpao_id', $galReq);
            } else {
                // se não veio galpão, limita aos defaults por depósito
                $qPn->where(function ($w) use ($galpaoDefaultPorDep, $depsBusca) {
                    foreach ($depsBusca as $dep) {
                        $w->orWhere(function ($x) use ($dep, $galpaoDefaultPorDep) {
                            $x->where('pn.deposito_id', $dep)
                                ->where('pn.galpao_id', ($galpaoDefaultPorDep[$dep] ?? 1));
                        });
                    }
                });
            }

            $noteirosRaw = $qPn->orderBy('pn.id_noteiro')->get();

            $noteiros = $noteirosRaw->map(function ($n) {
                $localDesc = trim(($n->local ?? '') . ($n->rua ? ' · Rua ' . $n->rua : ''));
                return [
                    'id'          => $n->id,
                    'id_noteiro'  => $n->id_noteiro,
                    'label'       => (string) $n->id_noteiro,
                    'local_nome'  => $localDesc,
                    'local_id'    => $n->local_id,
                    'deposito_id' => $n->deposito_id,
                    'galpao_id'   => $n->galpao_id,
                ];
            })->values();
        }

        // LOCAIS (se não tiver noteiro, ou se quiser sempre retornar, você pode manter sempre)
        $qLoc = DB::table('lancamento_estoque_nv as le')
            ->join('locais as l', 'l.id', '=', 'le.local_id')
            ->selectRaw("
            le.deposito_id,
            le.galpao_id,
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
            ->where('le.produto_id', $produto->id)
            ->whereIn('le.deposito_id', $depsBusca)
            ->where('le.autoriza', 1)
            ->whereNotNull('le.local_id')
            ->groupBy('le.deposito_id', 'le.galpao_id', 'l.id', 'l.local', 'l.rua')
            ->havingRaw('saldo <> 0')
            ->orderBy('l.local');

        if ($galReq > 0) $qLoc->where('le.galpao_id', $galReq);

        $locaisRaw = $qLoc->get();

        $locais = $locaisRaw->map(function ($r) {
            $label = trim($r->local . ($r->rua ? ' · Rua ' . $r->rua : ''));
            return [
                'id'          => (int)$r->id,
                'text'        => $label,
                'saldo'       => (float)$r->saldo,
                'deposito_id' => (int)$r->deposito_id,
                'galpao_id'   => (int)$r->galpao_id,
            ];
        })->values();

        return response()->json([
            'ok'               => true,
            'produto_id'       => $produto->id,
            'sku'              => $produto->sku,
            'saldos'           => $saldoPorDeposito, // ✅ agora vem por depósito/galpão
            'noteiros'         => $noteiros,
            'locais'           => $locais,
        ]);
    }


    /* ------------------------ add item ------------------------ */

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

            // ✅ origem (agora respeita o que vier do front)
            'deposito_id'        => 'nullable|integer',
            'galpao_id'          => 'nullable|integer',
            'local_id'           => 'nullable|integer',

            'quantidade'         => 'nullable|numeric|min:0.0001',
            'locais'             => 'nullable|array',
            'locais.*.local_id'  => 'required_with:locais|integer|min:1',
            'locais.*.qtd'       => 'required_with:locais|numeric|min:0.0001',

            'noteiros'           => 'nullable|array',
            'noteiros.*'         => 'nullable|string',
        ]);

        $chamado = DB::table('manutencao_chamados')
            ->select('id', 'deposito_id', 'galpao_id', 'local_id', 'status')
            ->where('id', (int) $id)->first();

        if (!$chamado) {
            return response()->json(['ok' => false, 'error' => 'Chamado inexistente.'], 404);
        }

        // ----------------------------
        // Produto
        // ----------------------------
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

        // ----------------------------
        // Unidade / Tipo / Autoriza
        // ----------------------------
        $unidade = trim((string) $r->input('unidade', ''));
        if ($unidade === '') $unidade = (string) ($produto->um_sigla ?: $produto->um_desc ?: 'UN');
        $unidade = mb_substr($unidade, 0, 10);

        $tipo = strtoupper($r->input('tipo', $r->input('tipo_lancamento', 'S')));
        if (!in_array($tipo, ['E', 'S'], true)) $tipo = 'S';

        $autoriza       = $r->boolean('autoriza', true) ? 1 : 0;
        $observacaoBase = trim((string) $r->input('observacao', ''));

        // ----------------------------
        // IDs únicos (noteiros)
        // ----------------------------
        $noteiros = array_values(array_filter(array_map('strval', (array) $r->input('noteiros', []))));
        $temIdUnico = !empty($noteiros);

        // ----------------------------
        // ✅ Depósito/Galpão ORIGEM (agora suporta MP + Manutenção)
        // ----------------------------
        $depsPermitidos = [(int)$this->DEPOSITO_MATERIA_PRIMA, (int)$this->DEPOSITO_MANUTENCAO];

        // se vier depósito no request, respeita; senão define default
        $depositoId = (int) $r->input(
            'deposito_id',
            $temIdUnico ? (int)$this->DEPOSITO_MATERIA_PRIMA : (int)$this->DEFAULT_DEPOSITO
        );

        if (!in_array($depositoId, $depsPermitidos, true)) {
            return response()->json([
                'ok' => false,
                'error' => "Depósito inválido/fora do permitido para chamado. (recebido: {$depositoId})",
            ], 422);
        }

        // galpão: se vier, respeita; se não vier, default por depósito
        $galpaoDefault = ($depositoId === (int)$this->DEPOSITO_MANUTENCAO)
            ? (int)$this->GALPAO_ASSIST_TEC
            : (int)$this->DEFAULT_GALPAO;

        $galpaoId = (int) $r->input('galpao_id', $galpaoDefault);

        // ----------------------------
        // Lotes
        // ----------------------------
        $lotes = [];

        // (A) quando NÃO é ID único: aceita multi-locais ou local único + quantidade
        if (!$temIdUnico) {
            if (is_array($r->input('locais'))) {
                foreach ((array)$r->input('locais') as $L) {
                    $lid = (int) ($L['local_id'] ?? 0);
                    $qtd = (float) ($L['qtd'] ?? 0);
                    if ($lid > 0 && $qtd > 0) $lotes[] = ['local_id' => $lid, 'qtd' => $qtd];
                }
            } else {
                $lid = (int) ($r->input('local_id') ?? $chamado->local_id ?? 0);
                $qtd = (float) $r->input('quantidade', 0);
                if ($lid > 0 && $qtd > 0) $lotes[] = ['local_id' => $lid, 'qtd' => $qtd];
            }
        }

        // (B) quando É ID único: resolve local_id via produto_noteiros e cria um lote por noteiro
        if ($temIdUnico) {
            if (!$this->hasTable('produto_noteiros')) {
                return response()->json(['ok' => false, 'error' => 'Tabela produto_noteiros não encontrada para IDs únicos.'], 500);
            }
            if (!$this->hasColumn('produto_noteiros', 'local_id')) {
                return response()->json(['ok' => false, 'error' => 'IDs únicos não possuem local vinculado (coluna local_id ausente em produto_noteiros).'], 500);
            }

            $codigoCol = $this->hasColumn('produto_noteiros', 'id_noteiro')
                ? 'id_noteiro'
                : ($this->hasColumn('produto_noteiros', 'noteiro_id') ? 'noteiro_id' : 'id');

            // busca somente os noteiros que realmente estão em estoque no depósito/galpão escolhido
            $rowsPn = DB::table('produto_noteiros')
                ->select('local_id', DB::raw($codigoCol . ' as codigo'))
                ->where('produto_id', $produtoId)
                ->whereIn($codigoCol, $noteiros)
                ->where('status', 'em_estoque')
                ->where('deposito_id', $depositoId)
                ->where('galpao_id',   $galpaoId)
                ->get();

            // valida se vieram todos
            $encontrados = $rowsPn->pluck('codigo')->map(fn($v) => (string)$v)->all();
            $faltando = array_values(array_diff(array_map('strval', $noteiros), $encontrados));

            if (!empty($faltando)) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Alguns IDs únicos não estão disponíveis (fora do depósito/galpão ou não estão em estoque).',
                    'faltando' => $faltando,
                    'deposito_id' => $depositoId,
                    'galpao_id' => $galpaoId,
                ], 422);
            }

            foreach ($rowsPn as $pn) {
                $lid    = (int) ($pn->local_id ?? 0);
                $codigo = (string) ($pn->codigo ?? '');
                if ($lid > 0 && $codigo !== '') {
                    $lotes[] = [
                        'local_id' => $lid,
                        'qtd'      => 1.0,
                        'id_unico' => $codigo,
                    ];
                }
            }
        }

        if (empty($lotes)) {
            return response()->json(['ok' => false, 'error' => 'Selecione ao menos um local com quantidade ou IDs únicos válidos.'], 422);
        }

        // segurança extra: não duplicar lotes por noteiro repetido
        if ($temIdUnico) {
            $uniq = [];
            $filtered = [];
            foreach ($lotes as $L) {
                $k = (string)($L['id_unico'] ?? '') . ':' . (int)$L['local_id'];
                if (!isset($uniq[$k])) {
                    $uniq[$k] = true;
                    $filtered[] = $L;
                }
            }
            $lotes = $filtered;
        }

        // ----------------------------
        // Validação de saldo (Saída)
        // ----------------------------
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

        $hasIdUnico = $this->hasColumn('manutencao_chamado_itens', 'id_unico');

        // ----------------------------
        // Insert
        // ----------------------------
        $inserted = [];
        DB::beginTransaction();
        try {
            $now = now();

            foreach ($lotes as $L) {
                $idUnico = $L['id_unico'] ?? null;

                // obs: mantém o texto legível, mas sem duplicar marcador se já veio no texto
                $obs = $observacaoBase;
                if ($idUnico) {
                    $tag = 'ID único: ' . $idUnico;
                    $obs = $obs !== '' ? $obs . ' | ' . $tag : $tag;
                }

                $payload = [
                    'chamado_id'         => (int) $chamado->id,
                    'produto_id'         => $produtoId,
                    'unidade'            => $unidade,
                    'qtd_prevista'       => (float) $L['qtd'],
                    'observacao'         => $obs,
                    'origem_deposito_id' => $depositoId,
                    'origem_galpao_id'   => $galpaoId ?: null,
                    'origem_local_id'    => (int) $L['local_id'] ?: null,
                    'tipo_lancamento'    => $tipo,
                    'autoriza'           => $autoriza,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ];

                if ($hasIdUnico) {
                    $payload['id_unico'] = $idUnico;
                }

                $itemId = DB::table('manutencao_chamado_itens')->insertGetId($payload);
                $inserted[] = (int) $itemId;
            }

            // ----------------------------
            // Retorno dos itens inseridos
            // ----------------------------
            $selectCols = [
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
            if ($hasIdUnico) $selectCols[] = 'mci.id_unico';

            $rows = DB::table('manutencao_chamado_itens as mci')
                ->leftJoin('produtos as p', 'p.id', '=', 'mci.produto_id')
                ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
                ->leftJoin('depositos as d', 'd.id', '=', 'mci.origem_deposito_id')
                ->leftJoin('galpoes   as g', 'g.id', '=', 'mci.origem_galpao_id')
                ->leftJoin('locais    as l', 'l.id', '=', 'mci.origem_local_id')
                ->whereIn('mci.id', $inserted)
                ->orderBy('mci.created_at', 'asc')
                ->get($selectCols);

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
            if ($idLocal !== '') $params['id_local'] = $idLocal;

            $resp = Http::timeout(10)->retry(2, 200)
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

                if ($numero !== '' && $idNumero !== $numero) continue;

                $nm  = trim((string) ($m['nome'] ?? $m['descricao'] ?? $m['jogo'] ?? ''));
                $txt = $nm ? ($idNumero . ' — ' . $nm) : $idNumero;

                if ($q !== '' && stripos($txt, $q) === false) continue;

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
            $locais = [];

            if ($opId !== '') {
                $resp = Http::timeout(10)->retry(2, 200)->asJson()
                    ->post('https://www.geckobrasil.com/api/lottosys/api_locais_operador.php', [
                        'id_operador' => $opId,
                    ])->json();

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
                $resp = Http::timeout(10)->retry(2, 200)
                    ->get('https://www.geckobrasil.com/api/lottosys/api_locais_operador.php')
                    ->json();

                if (is_array($resp)) {
                    if (!empty($resp['locais']) && is_array($resp['locais'])) $locais = $resp['locais'];
                    else foreach ($resp as $maybeOp) {
                        if (!empty($maybeOp['locais']) && is_array($maybeOp['locais'])) {
                            $locais = array_merge($locais, $maybeOp['locais']);
                        }
                    }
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
            $json = Http::timeout(8)->retry(2, 200)
                ->get('https://www.geckobrasil.com/api/lottosys/api_dados_operadores.php')
                ->json();

            $ops = $json['operadores'] ?? $json ?? [];
            $q   = mb_strtolower(trim((string) $r->get('q', '')));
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

        if (!empty($idsSelecionados)) $q->whereIn('id', $idsSelecionados);

        $hasIdUnicoItem = $this->hasColumn('manutencao_chamado_itens', 'id_unico');
        $hasLancNoteiro = $this->hasColumn('lancamento_estoque_nv', 'noteiro_id');
        $hasPn          = $this->hasTable('produto_noteiros') && $this->hasColumn('produto_noteiros', 'status');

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
        if ($hasIdUnicoItem) $cols[] = 'id_unico';

        $itens = $q->get($cols);

        if ($itens->isEmpty()) {
            return response()->json(['ok' => false, 'error' => 'Nenhum item pendente/autorizado para lançar.'], 422);
        }

        $now    = now();
        $resumo = ['ok' => true, 'lançados' => [], 'erros' => []];

        // resolve coluna do código no produto_noteiros 1x
        $pnCodigoCol = null;
        if ($hasPn) {
            $pnCodigoCol = $this->hasColumn('produto_noteiros', 'id_noteiro')
                ? 'id_noteiro'
                : ($this->hasColumn('produto_noteiros', 'noteiro_id') ? 'noteiro_id' : ($this->hasColumn('produto_noteiros', 'id') ? 'id' : null));
        }

        DB::beginTransaction();
        try {
            foreach ($itens as $it) {
                if (!$it->produto_id) {
                    $resumo['erros'][] = ['item_id' => $it->id, 'motivo' => 'produto_id nulo'];
                    continue;
                }

                $dep = (int) ($it->origem_deposito_id ?: $this->DEFAULT_DEPOSITO);
                $gal = (int) ($it->origem_galpao_id   ?: $this->DEFAULT_GALPAO);
                $loc = $it->origem_local_id ?: null;

                $noteiroCods = [];

                if ($hasIdUnicoItem && !empty($it->id_unico)) {
                    $noteiroCods[] = (string) $it->id_unico;
                }

                // fallback legado via observação
                if (empty($noteiroCods) && !empty($it->observacao)) {
                    $obsText = (string) $it->observacao;
                    $markers = ['ID único:', 'IDs únicos:', 'Ids únicos:'];
                    foreach ($markers as $marker) {
                        $pos = mb_stripos($obsText, $marker);
                        if ($pos !== false) {
                            $idsStr = trim(mb_substr($obsText, $pos + mb_strlen($marker)));
                            $idsStr = preg_split('/\r\n|\r|\n/', $idsStr)[0] ?? $idsStr;
                            $parts  = preg_split('/[;,]+/', $idsStr);
                            foreach ($parts as $p) {
                                $p = trim($p);
                                if ($p !== '') $noteiroCods[] = $p;
                            }
                            break;
                        }
                    }
                }

                if ($it->tipo_lancamento === 'S') {
                    $disp = $loc
                        ? $this->saldoProdutoLocal($it->produto_id, $dep, (int) $gal, (int) $loc)
                        : $this->saldoProduto($it->produto_id, $dep);

                    if ((float) $it->qtd_prevista > (float) $disp) {
                        $resumo['erros'][] = ['item_id' => $it->id, 'motivo' => "sem saldo (disp: $disp)"];
                        continue;
                    }
                }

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

                if (!empty($noteiroCods) && $hasLancNoteiro) {
                    $insertData['noteiro_id'] = $noteiroCods[0];
                }

                $lancId = DB::table('lancamento_estoque_nv')->insertGetId($insertData);

                DB::table('manutencao_chamado_itens')
                    ->where('id', $it->id)
                    ->update([
                        'lancamento_id' => $lancId,
                        'lancado_em'    => $now,
                        'lancado_por'   => Auth::id(),
                        'updated_at'    => $now,
                    ]);

                // ✅ RASTREIO: Registrar movimentação em movimentacao_noteiros
                // ⚠️ IMPORTANTE: Fazer ANTES de atualizar o status em produto_noteiros!
                if (!empty($noteiroCods) && $hasPn && $this->hasTable('movimentacao_noteiros')) {
                    
                    foreach ($noteiroCods as $codigo) {
                        
                        // 1. Busca o noteiro em produto_noteiros para pegar ID e status ANTES da mudança
                        $pnRecord = DB::table('produto_noteiros')
                            ->select('id', 'status')
                            ->where('produto_id', $it->produto_id)
                            ->where($pnCodigoCol, $codigo)
                            ->first();
                        
                        if (!$pnRecord) continue; // Segurança: se não encontrou, pula
                        
                        // 2. Define status anterior e novo baseado no tipo de lançamento
                        $statusAnterior = $pnRecord->status; // ✅ Captura o status ATUAL (antes de mudar)
                        $statusNovo = null;
                        
                        if ($it->tipo_lancamento === 'S') {
                            $statusNovo = 'baixado';           // SAÍDA: item sai do estoque
                        } elseif ($it->tipo_lancamento === 'E') {
                            $statusNovo = 'em_estoque';        // ENTRADA: item entra no estoque
                        } elseif ($it->tipo_lancamento === 'TS' || $it->tipo_lancamento === 'TE') {
                            $statusNovo = 'em_estoque';        // TRANSFERÊNCIA: muda local mas continua em estoque
                        }
                        
                        // 3. Monta dados da movimentação
                        $movimentacaoData = [
                            'produto_noteiro_id' => $pnRecord->id,
                            'produto_id'         => $it->produto_id,
                            'id_noteiro'         => $codigo,
                            'tipo'               => $it->tipo_lancamento,
                            'status_anterior'    => $statusAnterior,
                            'status_novo'        => $statusNovo,
                            'lancamento_id'      => $lancId,
                            'user_id'            => Auth::id(),
                            'data_movimento'     => $now->toDateString(),
                            'obs'                => "Chamado #{$chamadoId} - Item #{$it->id}",
                            'created_at'         => $now,
                            'updated_at'         => $now,
                        ];
                        
                        // 4. Define origem e destino baseado no tipo
                        if ($it->tipo_lancamento === 'S' || $it->tipo_lancamento === 'TS') {
                            // SAÍDA ou TRANSFERÊNCIA SAÍDA: preenche ORIGEM
                            $movimentacaoData['orig_deposito_id'] = $dep;
                            $movimentacaoData['orig_galpao_id']   = $gal;
                            $movimentacaoData['orig_local_id']    = $loc;
                            $movimentacaoData['dest_deposito_id'] = null;
                            $movimentacaoData['dest_galpao_id']   = null;
                            $movimentacaoData['dest_local_id']    = null;
                        } elseif ($it->tipo_lancamento === 'E' || $it->tipo_lancamento === 'TE') {
                            // ENTRADA ou TRANSFERÊNCIA ENTRADA: preenche DESTINO
                            $movimentacaoData['orig_deposito_id'] = null;
                            $movimentacaoData['orig_galpao_id']   = null;
                            $movimentacaoData['orig_local_id']    = null;
                            $movimentacaoData['dest_deposito_id'] = $dep;
                            $movimentacaoData['dest_galpao_id']   = $gal;
                            $movimentacaoData['dest_local_id']    = $loc;
                        }
                        
                        // 5. Insere o registro de movimentação
                        DB::table('movimentacao_noteiros')->insert($movimentacaoData);
                    }
                }

                // ✅ Atualiza status em produto_noteiros (DEPOIS de registrar a movimentação)
                
                // SAÍDA: Atualiza status e registra saida_lancamento_id
                if (!empty($noteiroCods) && $it->tipo_lancamento === 'S' && $hasPn && $pnCodigoCol) {
                    DB::table('produto_noteiros')
                        ->where('produto_id', $it->produto_id)
                        ->whereIn($pnCodigoCol, $noteiroCods)
                        ->update([
                            'status'              => 'baixado',
                            'saida_lancamento_id' => $lancId,  // ✅ Registra o ID do lançamento de saída
                            'updated_at'          => $now,
                        ]);
                }

                // ENTRADA: Atualiza status e registra entrada_lancamento_id
                if (!empty($noteiroCods) && $it->tipo_lancamento === 'E' && $hasPn && $pnCodigoCol) {
                    DB::table('produto_noteiros')
                        ->where('produto_id', $it->produto_id)
                        ->whereIn($pnCodigoCol, $noteiroCods)
                        ->update([
                            'status'                => 'em_estoque',
                            'entrada_lancamento_id' => $lancId,  // ✅ Registra o ID do lançamento de entrada
                            'updated_at'            => $now,
                        ]);
                }

                $resumo['lançados'][] = ['item_id' => $it->id, 'lancamento_id' => $lancId];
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
            return response()->json(['ok' => false, 'error' => 'Falha ao lançar no estoque: ' . $e->getMessage()], 500);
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

    /**
     * FIX: sua tabela usa `usuario_id` (você usa cc.usuario_id nos comentários).
     * Aqui estava `user_id` e quebrava o update.
     */
    public function marcarComentariosLidos($id)
    {
        $uid    = Auth::id();
        $isTech = in_array($uid, config('sc.tecnicos', []), true);

        $q = DB::table('manutencao_chamados_comentarios')
            ->where('chamado_id', (int) $id)
            ->where('usuario_id', '!=', $uid);

        if ($isTech) {
            $q->whereNull('lido_por_tecnico_em')->update(['lido_por_tecnico_em' => now()]);
        } else {
            $q->whereNull('lido_por_solicitante_em')->update(['lido_por_solicitante_em' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Retorna lista de depósitos para o select
     * Rota: GET /supplychain/chamados/depositos
     * 
     * ✅ Retorna apenas:
     * - Depósito Matéria-Prima (id: 1)
     * - Depósito Manutenção (id: 4)
     */
    public function getDepositos(Request $request)
    {
        // ✅ IDs dos depósitos permitidos
        $depositosPermitidos = [
            (int)$this->DEPOSITO_MATERIA_PRIMA,  // 1
            (int)$this->DEPOSITO_MANUTENCAO,     // 4
        ];

        $depositos = DB::table('depositos')
            ->select('id', 'nome')
            ->whereIn('id', $depositosPermitidos)
            ->orderBy('nome')
            ->get();

        return response()->json([
            'ok' => true,
            'depositos' => $depositos->map(function ($d) {
                return [
                    'id' => (int)$d->id,
                    'nome' => $d->nome,
                ];
            })
        ]);
    }

    /**
     * Retorna lista de galpões filtrados por depósito
     * Rota: GET /supplychain/chamados/galpoes?deposito_id={id}
     * 
     * ✅ Se depósito for Manutenção (4): retorna APENAS galpão 14
     * ✅ Se depósito for Matéria-Prima (1): retorna todos os galpões
     */
    public function getGalpoes(Request $request)
    {
        $depositoId = (int) $request->get('deposito_id', 0);

        if (!$depositoId) {
            return response()->json([
                'ok' => false,
                'error' => 'deposito_id é obrigatório'
            ], 422);
        }

        $query = DB::table('galpoes')
            ->select('id', 'nome')
            ->where('deposito_id', $depositoId);

        // ✅ Se for depósito de Manutenção, retorna APENAS o galpão 14
        if ($depositoId === (int)$this->DEPOSITO_MANUTENCAO) {
            $query->where('id', (int)$this->GALPAO_ASSIST_TEC);  // Galpão 14
        }

        $galpoes = $query->orderBy('nome')->get();

        return response()->json([
            'ok' => true,
            'galpoes' => $galpoes->map(function ($g) {
                return [
                    'id' => (int)$g->id,
                    'nome' => $g->nome,
                ];
            })
        ]);
    }
}