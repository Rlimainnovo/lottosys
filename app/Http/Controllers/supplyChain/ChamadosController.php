<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ChamadosController extends Controller
{
    /** Detecta se a requisição deve receber apenas o “miolo” (para SPA/partial). */
    private function isAjax(Request $r): bool
    {
        return $r->ajax() || $r->wantsJson() || $r->headers->get('X-Partial') === '1';
    }

    /** Normaliza valores de tipo vindos do front/legado para 3 canônicos. */
    private function mapTipo(?string $raw): string
    {
        $v = Str::of((string)$raw)->lower()->trim();
        return match (true) {
            $v->is('manutencao_com_pecas') || $v->is('com_peca')     => 'manutencao_com_pecas',
            $v->is('manutencao_sem_pecas') || $v->is('sem_peca')     => 'manutencao_sem_pecas',
            $v->is('suporte_remoto')      || $v->is('remoto')        => 'suporte_remoto',
            default                                                  => 'suporte_remoto',
        };
    }

    // ========================= LISTA =========================
    // ========================= LISTA =========================
    public function index(Request $req)
    {
        // 1) Subconsulta de equipamentos (evita ONLY_FULL_GROUP_BY)
        $equipAgg = DB::table('manutencao_chamado_equipamentos')
            ->select(
                'chamado_id',
                DB::raw('GROUP_CONCAT(equipamento_id ORDER BY equipamento_id SEPARATOR ",") as equipamentos_ids')
            )
            ->groupBy('chamado_id');

        // 2) Subconsulta de OS por chamado (para saber se já tem OS)
        $osAgg = DB::table('manutencao_ordens')
            ->select('chamado_id', DB::raw('COUNT(*) as os_count'))
            ->groupBy('chamado_id');

        // 3) Consulta principal
        $chamados = DB::table('manutencao_chamados as c')
            ->leftJoinSub($equipAgg, 'ce', 'ce.chamado_id', '=', 'c.id')
            ->leftJoinSub($osAgg,   'os', 'os.chamado_id',   '=', 'c.id')
            ->select(
                'c.*',
                'ce.equipamentos_ids',
                DB::raw('COALESCE(os.os_count, 0) as os_count') // <- NOVO
            )
            ->orderByDesc('c.id')
            ->limit(200)
            ->get();

        // ========== Enriquecimento (Gecko) ==========
        $base = 'https://www.geckobrasil.com/api/lottosys';

        // 1) Operadores
        $opById = [];
        try {
            $ops = Http::timeout(8)->get("$base/api_dados_operadores.php")->json();
            foreach (($ops['operadores'] ?? []) as $op) {
                $id = (string)($op['id'] ?? '');
                if ($id !== '') {
                    $opById[$id] = ['nome' => $op['nome'] ?? null, 'email' => $op['email'] ?? null];
                }
            }
        } catch (\Throwable $e) {
            // segue sem enriquecimento
        }

        // caches
        $locaisByOper    = []; // [operador_id] => collection
        $maquinasByLocal = []; // [id_local]    => collection keyBy numero/id

        foreach ($chamados as $c) {
            // Operador
            $c->operador_api_nome  = null;
            $c->operador_api_email = null;
            if (!empty($c->operador_id) && isset($opById[(string)$c->operador_id])) {
                $c->operador_api_nome  = $opById[(string)$c->operador_id]['nome'];
                $c->operador_api_email = $opById[(string)$c->operador_id]['email'];
            }

            // Local do operador
            $c->operador_local_api_nome = null;
            if (!empty($c->operador_id) && !empty($c->operador_local_id)) {
                $opKey = (int)$c->operador_id;
                try {
                    if (!array_key_exists($opKey, $locaisByOper)) {
                        $resp = Http::timeout(8)->asJson()
                            ->post("$base/api_locais_operador.php", ['id_operador' => $opKey]);
                        $locaisByOper[$opKey] = collect($resp->json()['locais'] ?? $resp->json() ?? []);
                    }
                    $locais = $locaisByOper[$opKey];
                    $match = $locais->first(function ($l) use ($c) {
                        $id = $l['id_local'] ?? $l['id'] ?? null;
                        return (string)$id === (string)$c->operador_local_id;
                    });
                    if ($match) {
                        $c->operador_local_api_nome = $match['nome']
                            ?? ($match['descricao'] ?? ($match['local'] ?? null));
                    }
                } catch (\Throwable $e) { /* ignore */
                }
            }

            // Equipamentos (legenda)
            $equipNums = collect([]);
            if (!empty($c->equipamentos_ids)) {
                $equipNums = collect(explode(',', (string)$c->equipamentos_ids))
                    ->map(fn($x) => trim($x))->filter();
            } elseif (!empty($c->equipamento_id)) {
                $equipNums = collect([(string)$c->equipamento_id]);
            }
            $c->equipamentos_txt = null;

            if ($equipNums->isNotEmpty()) {
                $labels  = [];
                $idLocal = $c->operador_local_id;

                if (!empty($idLocal)) {
                    try {
                        if (!array_key_exists($idLocal, $maquinasByLocal)) {
                            $arr = Http::timeout(8)->get("$base/api_vw_maquinas.php", ['id_local' => $idLocal])->json() ?: [];
                            $maquinasByLocal[$idLocal] = collect($arr)->keyBy(function ($m) {
                                return (string)($m['numero'] ?? $m['id'] ?? '');
                            });
                        }
                        $map = $maquinasByLocal[$idLocal];
                        foreach ($equipNums as $num) {
                            $row  = $map->get((string)$num);
                            $nome = $row ? trim((string)($row['nome'] ?? $row['descricao'] ?? '')) : '';
                            $labels[] = $nome ? "{$num} — {$nome}" : "Máquina #{$num}";
                        }
                    } catch (\Throwable $e) {
                        $labels = $equipNums->map(fn($n) => "Máquina #{$n}")->all();
                    }
                } else {
                    foreach ($equipNums as $num) {
                        try {
                            $row = Http::timeout(6)->get("$base/api_vw_maquinas.php", ['numero' => (string)$num])->json();
                            $row = is_array($row) && isset($row[0]) ? $row[0] : (is_array($row) ? $row : null);
                            $nome = $row ? trim((string)($row['nome'] ?? $row['descricao'] ?? '')) : '';
                            $labels[] = $nome ? "{$num} — {$nome}" : "Máquina #{$num}";
                        } catch (\Throwable $e) {
                            $labels[] = "Máquina #{$num}";
                        }
                    }
                }

                $c->equipamentos_txt = implode(', ', $labels);
            }
        }

        $view = view('supplychain.manutencao.chamados.index', [
            'chamados' => $chamados,
        ]);

        if ($this->isAjax($req)) {
            return response($view->render())->header('Vary', 'X-Requested-With');
        }

        return view('supplychain_novo.index', [
            'scActive'    => 'manut-chamados',
            'contentView' => 'supplychain.manutencao.chamados.index',
            'contentData' => ['chamados' => $chamados],
        ]);
    }


    // ========================= CREATE =========================
    private function previewNumeroChamado(): string
    {
        $row = DB::selectOne("
            SELECT AUTO_INCREMENT AS next_id
              FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME   = 'manutencao_chamados'
             LIMIT 1
        ");
        $next = (int)($row->next_id ?? 1);
        return sprintf('CH-%s-%06d', now()->format('Y'), $next);
    }

    public function create(Request $req)
    {
        $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();
        $numero_preview = $this->previewNumeroChamado();

        $view = view('supplychain.manutencao.chamados.create', compact('depositos', 'numero_preview'));

        if ($this->isAjax($req)) {
            return response($view->render())->header('Vary', 'X-Requested-With');
        }

        return $view;
    }

    // ========================= STORE =========================
    public function store(Request $r)
    {
        // aceita os valores do front + legado
        $data = $r->validate([
            'tipo'                 => ['nullable', 'in:suporte_remoto,manutencao_sem_pecas,manutencao_com_pecas,remoto,sem_peca,com_peca'],
            'precisa_os'           => ['nullable', 'boolean'],

            'operador_id'          => ['required', 'integer'],
            'local_operador_id'    => ['nullable', 'string', 'max:50'],
            'local_operador_nome'  => ['nullable', 'string', 'max:120'],

            'data_exec_prevista'   => ['nullable', 'date'],

            // equipamentos (multi) + legado
            'equipamentos'         => ['nullable', 'array'],
            'equipamentos.*'       => ['integer'],
            'equipamento_id'       => ['nullable', 'integer'],

            // endereçamento (usado quando manutencao_com_pecas)
            'deposito_id'          => ['nullable', 'integer', 'exists:depositos,id'],
            'galpao_id'            => ['nullable', 'integer', 'exists:galpoes,id'],
            'local_id'             => ['nullable', 'integer', 'exists:locais,id'],

            'executor_nome'        => ['nullable', 'string', 'max:150'],
            'observacoes'          => ['nullable', 'string', 'max:2000'],
            'prioridade'           => ['nullable', 'in:baixa,media,alta,critica'],

            // materiais (quando com peças)
            'itens'                               => ['sometimes', 'array', 'min:0'],
            'itens.*.produto_id'                  => ['required_with:itens', 'integer', 'exists:produtos,id'],
            'itens.*.unidade'                     => ['nullable', 'string', 'max:10'],
            'itens.*.qtd'                         => ['required_with:itens', 'string'],
            'itens.*.origem_deposito_id'          => ['nullable', 'integer', 'exists:depositos,id'],
            'itens.*.origem_galpao_id'            => ['nullable', 'integer', 'exists:galpoes,id'],
            'itens.*.origem_local_id'             => ['nullable', 'integer', 'exists:locais,id'],
        ]);

        $tipoCanon  = $this->mapTipo($data['tipo'] ?? null);
        $precisaOS  = (bool)($data['precisa_os'] ?? false);

        // se não for manutencao_com_pecas, zera endereçamento/itens
        if ($tipoCanon !== 'manutencao_com_pecas') {
            $data['deposito_id'] = $data['galpao_id'] = $data['local_id'] = null;
            $data['itens'] = [];
        }

        $toDecimal = function (?string $br) {
            if ($br === null) return null;
            $s = str_replace(['.', ','], ['', '.'], trim($br));
            return is_numeric($s) ? (float)$s : null;
        };

        $result = DB::transaction(function () use ($data, $toDecimal, $tipoCanon, $precisaOS) {
            // cria chamado
            $id = DB::table('manutencao_chamados')->insertGetId([
                'tipo'                 => $tipoCanon,
                'precisa_os'           => $precisaOS ? 1 : 0,

                'operador_id'          => $data['operador_id'],
                'operador_local_id'    => $data['local_operador_id']   ?? null,
                'operador_local_nome'  => $data['local_operador_nome'] ?? null,

                'data_exec_prevista'   => $data['data_exec_prevista'] ?? null,

                // legado (1 equipamento)
                'equipamento_id'       => $data['equipamento_id'] ?? null,

                // endereçamento
                'deposito_id'          => $data['deposito_id'] ?? null,
                'galpao_id'            => $data['galpao_id'] ?? null,
                'local_id'             => $data['local_id'] ?? null,

                'executor_nome'        => $data['executor_nome'] ?? null,
                'observacoes'          => $data['observacoes'] ?? null,
                'status'               => 'aberto',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            // número definitivo
            $numero = sprintf('CH-%s-%06d', now()->format('Y'), $id);
            DB::table('manutencao_chamados')->where('id', $id)->update([
                'numero_chamado' => $numero,
                'updated_at'     => now(),
            ]);

            // itens planejados (apenas se manutencao_com_pecas)
            if (!empty($data['itens']) && Schema::hasTable('manutencao_chamado_itens')) {
                // pega produtos para cache de sku/descricao
                $idsProd = collect($data['itens'])->pluck('produto_id')->filter()->unique()->values();
                $prodMap = DB::table('produtos')
                    ->whereIn('id', $idsProd)
                    ->select('id', 'sku', 'nome_descricao')
                    ->get()
                    ->keyBy('id');

                $itens = collect($data['itens'])->map(function ($row) use ($toDecimal, $id, $prodMap) {
                    $qtd = max(0.0, (float)($toDecimal($row['qtd'] ?? null) ?? 0));
                    $pid = (int)$row['produto_id'];
                    $p   = $prodMap->get($pid);
                    return [
                        'chamado_id'         => $id,
                        'produto_id'         => $pid,
                        'unidade'            => $row['unidade'] ?? null,
                        'qtd_prevista'       => $qtd,
                        'origem_deposito_id' => $row['origem_deposito_id'] ?? null,
                        'origem_galpao_id'   => $row['origem_galpao_id']   ?? null,
                        'origem_local_id'    => $row['origem_local_id']    ?? null,
                        'sku_cache'          => $p->sku ?? (string)$pid,
                        'desc_cache'         => $p->nome_descricao ?? 'Produto',
                        'created_at'         => now(),
                        'updated_at'         => now(),
                    ];
                })->filter(fn($r) => $r['produto_id'] > 0 && $r['qtd_prevista'] > 0)->values()->all();

                if (!empty($itens)) {
                    DB::table('manutencao_chamado_itens')->insert($itens);
                }
            }

            // multi-equipamentos (pivô)
            if (!empty($data['equipamentos']) && Schema::hasTable('manutencao_chamado_equipamentos')) {
                $rows = collect($data['equipamentos'])->unique()->map(fn($eq) => [
                    'chamado_id'     => $id,
                    'equipamento_id' => (int)$eq,
                    'created_at'     => now(),
                ])->values()->all();
                if (!empty($rows)) {
                    DB::table('manutencao_chamado_equipamentos')->insert($rows);
                }
            }

            return ['id' => $id, 'numero' => $numero];
        });

        if ($this->isAjax($r)) {
            return response()->json(['ok' => true] + $result);
        }

        return redirect()->route('sc.manut.chamados.show', $result['id'])
            ->with('ok', "Chamado {$result['numero']} aberto com sucesso!");
    }

    // ========================= SHOW =========================
    public function show(Request $req, int $id)
    {
        $chamado = DB::table('manutencao_chamados')->where('id', $id)->first();
        abort_if(!$chamado, 404);

        // OS vinculadas
        $ordens = DB::table('manutencao_ordens')
            ->where('chamado_id', $id)
            ->orderByDesc('id')
            ->get();

        // ===== Enriquecimento (operador, local, equipamentos) =====
        $base = 'https://www.geckobrasil.com/api/lottosys';

        // Operadores
        $chamado->operador_api_nome  = null;
        $chamado->operador_api_email = null;
        try {
            $ops = Http::timeout(8)->get("$base/api_dados_operadores.php")->json();
            $opById = collect($ops['operadores'] ?? [])
                ->mapWithKeys(function ($op) {
                    $id = (string)($op['id'] ?? '');
                    return $id !== '' ? [$id => $op] : [];
                });
            if (!empty($chamado->operador_id) && $opById->has((string)$chamado->operador_id)) {
                $row = $opById[(string)$chamado->operador_id];
                $chamado->operador_api_nome  = $row['nome']  ?? null;
                $chamado->operador_api_email = $row['email'] ?? null;
            }
        } catch (\Throwable $e) {
            // segue sem enriquecer
        }

        // Local do operador (nome)
        $chamado->operador_local_api_nome = null;
        if (!empty($chamado->operador_id) && !empty($chamado->operador_local_id)) {
            try {
                $resp = Http::timeout(8)->asJson()
                    ->post("$base/api_locais_operador.php", ['id_operador' => (int)$chamado->operador_id]);
                $locais = collect($resp->json()['locais'] ?? $resp->json() ?? []);
                $match = $locais->first(function ($l) use ($chamado) {
                    $id = $l['id_local'] ?? $l['id'] ?? null;
                    return (string)$id === (string)$chamado->operador_local_id;
                });
                if ($match) {
                    $chamado->operador_local_api_nome = $match['nome'] ?? ($match['descricao'] ?? ($match['local'] ?? null));
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        // Legenda amigável de equipamentos (multi ou legado)
        $equipNums = collect([]);
        if (!empty($chamado->id)) {
            // se existir a tabela pivô, considera multi
            if (Schema::hasTable('manutencao_chamado_equipamentos')) {
                $equipNums = DB::table('manutencao_chamado_equipamentos')
                    ->where('chamado_id', $chamado->id)
                    ->pluck('equipamento_id')
                    ->map(fn($x) => (string)$x);
            }
        }
        if ($equipNums->isEmpty() && !empty($chamado->equipamento_id)) {
            $equipNums = collect([(string)$chamado->equipamento_id]);
        }

        $chamado->equipamentos_txt = null;
        if ($equipNums->isNotEmpty()) {
            $labels = [];
            $idLocal = $chamado->operador_local_id;
            try {
                if (!empty($idLocal)) {
                    $arr = Http::timeout(8)->get("$base/api_vw_maquinas.php", ['id_local' => $idLocal])->json() ?: [];
                    $map = collect($arr)->keyBy(fn($m) => (string)($m['numero'] ?? $m['id'] ?? ''));
                    foreach ($equipNums as $num) {
                        $row  = $map->get((string)$num);
                        $nome = $row ? trim((string)($row['nome'] ?? $row['descricao'] ?? '')) : '';
                        $labels[] = $nome ? "{$num} — {$nome}" : "Máquina #{$num}";
                    }
                } else {
                    foreach ($equipNums as $num) {
                        $row = Http::timeout(6)->get("$base/api_vw_maquinas.php", ['numero' => (string)$num])->json();
                        $row = is_array($row) && isset($row[0]) ? $row[0] : (is_array($row) ? $row : null);
                        $nome = $row ? trim((string)($row['nome'] ?? $row['descricao'] ?? '')) : '';
                        $labels[] = $nome ? "{$num} — {$nome}" : "Máquina #{$num}";
                    }
                }
            } catch (\Throwable $e) {
                $labels = $equipNums->map(fn($n) => "Máquina #{$n}")->all();
            }
            $chamado->equipamentos_txt = implode(', ', $labels);
        }

        // ===== Materiais planejados =====
        $itens = [];
        if (Schema::hasTable('manutencao_chamado_itens')) {
            $itens = DB::table('manutencao_chamado_itens as i')
                ->leftJoin('produtos as p', 'p.id', '=', 'i.produto_id')
                ->selectRaw("
                i.produto_id,
                COALESCE(i.sku_cache, COALESCE(p.sku, CAST(i.produto_id AS CHAR))) as sku_cache,
                COALESCE(i.desc_cache, COALESCE(p.nome_descricao, 'Produto'))      as desc_cache,
                COALESCE(i.unidade, 'UN')                                           as unidade,
                i.qtd_prevista
            ")
                ->where('i.chamado_id', $id)
                ->orderBy('i.id')
                ->get();
        }

        // ===== Regra para exibir botão "Gerar OS" (se quiser usar no Blade) =====
        $temOS        = $ordens->count() > 0;
        $jaConvertido = ($chamado->status ?? '') === 'convertido';
        $precisaOS    = (int)($chamado->precisa_os ?? 0) === 1;
        $podeGerarOS  = $precisaOS && !$temOS && !$jaConvertido;

        $view = view('supplychain.manutencao.chamados.show', [
            'chamado'     => $chamado,
            'ordens'      => $ordens,
            'itens'       => $itens,
            'podeGerarOS' => $podeGerarOS, // opcional: usar no Blade
        ]);

        if ($this->isAjax($req)) {
            return response($view->render())->header('Vary', 'X-Requested-With');
        }

        return $view;
    }


    // ========================= GERAR OS =========================
    public function gerarOS(int $id, Request $req)
    {
        return DB::transaction(function () use ($id, $req) {
            $ch = DB::table('manutencao_chamados')->lockForUpdate()->where('id', $id)->first();
            abort_if(!$ch, 404, 'Chamado não encontrado.');

            // já existe?
            $osExistente = DB::table('manutencao_ordens')->where('chamado_id', $ch->id)->first();
            if ($osExistente) {
                if ($this->isAjax($req)) {
                    return response()->json([
                        'ok'             => true,
                        'already_exists' => true,
                        'os_id'          => (int) $osExistente->id,
                        'numero_os'      => (string) ($osExistente->numero_os ?? ''),
                        'message'        => 'Este chamado já possui uma OS gerada.',
                    ]);
                }
                return redirect()->route('sc.manut.os.show', $osExistente->id)
                    ->with('info', 'Este chamado já possui uma OS gerada.');
            }

            // cria OS
            $osId = DB::table('manutencao_ordens')->insertGetId([
                'chamado_id'        => $ch->id,
                'executor_id'       => null,
                'executor_nome'     => $ch->executor_nome ?? null,
                'data_execucao'     => null,
                'equipamento_id'    => $ch->equipamento_id,
                'deposito_id'       => $ch->deposito_id,
                'galpao_id'         => $ch->galpao_id,
                'local_id'          => $ch->local_id,
                'cobranca_prevista' => 0,
                'status'            => 'pendente',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            $numeroOS = sprintf('OS-%s-%05d', now()->format('Ym'), $osId);
            DB::table('manutencao_ordens')->where('id', $osId)->update([
                'numero_os'  => $numeroOS,
                'updated_at' => now(),
            ]);

            // copia materiais para itens da OS
            if (Schema::hasTable('manutencao_chamado_itens')) {
                DB::table('manutencao_itens')->insertUsing(
                    [
                        'ordem_id',
                        'produto_id',
                        'unidade',
                        'sku_cache',
                        'desc_cache',
                        'qtd_prevista',
                        'origem_deposito_id',
                        'origem_galpao_id',
                        'origem_local_id',
                        'created_at',
                        'updated_at',
                    ],
                    DB::table('manutencao_chamado_itens')
                        ->selectRaw(
                            '?, produto_id, COALESCE(unidade, "UN"), COALESCE(sku_cache, CAST(produto_id AS CHAR)), COALESCE(desc_cache, "Produto"), qtd_prevista, origem_deposito_id, origem_galpao_id, origem_local_id, NOW(), NOW()',
                            [$osId]
                        )
                        ->where('chamado_id', $ch->id)
                        ->where('qtd_prevista', '>', 0)
                );
            }

            // reservas (opcional)
            if (Schema::hasTable('reservas_estoque')) {
                $itensOS = DB::table('manutencao_itens')
                    ->where('ordem_id', $osId)
                    ->where('qtd_prevista', '>', 0)
                    ->get();

                $reservas = $itensOS->map(function ($i) use ($osId) {
                    $q = (float) ($i->qtd_prevista ?? 0);
                    if ($q <= 0) return null;
                    $q = round($q, 2);
                    return [
                        'id_produto'           => (int) $i->produto_id,
                        'qtd_reservada'        => $q,
                        'status'               => 'reservado',
                        'consumido_em'         => null,
                        'lancamento_saida_id'  => null,
                        'id_pedido'            => (int) $osId,
                        'terminal_id'          => null,
                        'id_deposito'          => $i->origem_deposito_id,
                        'galpao_id'            => $i->origem_galpao_id,
                        'local_id'             => $i->origem_local_id,
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ];
                })->filter()->values()->all();

                if (!empty($reservas)) {
                    DB::table('reservas_estoque')->insert($reservas);
                }
            }

            // marca como convertido
            DB::table('manutencao_chamados')->where('id', $ch->id)->update([
                'status'     => 'convertido',
                'updated_at' => now(),
            ]);

            if ($this->isAjax($req)) {
                return response()->json([
                    'ok'        => true,
                    'os_id'     => (int) $osId,
                    'numero_os' => $numeroOS,
                    'message'   => 'OS gerada a partir do chamado e materiais reservados.',
                ]);
            }

            return redirect()->route('sc.manut.os.show', $osId)
                ->with('ok', 'OS gerada a partir do chamado e materiais reservados.');
        });
    }

    // ========================= MINI-FLUXO (sem OS) =========================
    public function iniciar(int $id, Request $req)
    {
        return $this->mudarStatus($id, 'aberto', 'em_execucao', 'Chamado iniciado.', $req);
    }

    public function qa(int $id, Request $req)
    {
        return $this->mudarStatus($id, 'em_execucao', 'qa', 'Chamado em QA.', $req);
    }

    public function finalizar(int $id, Request $req)
    {
        return $this->mudarStatus($id, 'qa', 'finalizado', 'Chamado finalizado.', $req);
    }

    private function mudarStatus(int $id, string $esperado, string $novo, string $mensagem, Request $req)
    {
        return DB::transaction(function () use ($id, $esperado, $novo, $mensagem, $req) {
            $row = DB::table('manutencao_chamados')->lockForUpdate()->where('id', $id)->first();
            abort_if(!$row, 404, 'Chamado não encontrado.');

            if (($row->status ?? 'aberto') !== $esperado) {
                $txt = "Transição inválida. Esperado: {$esperado}, atual: " . ($row->status ?? '-');
                if ($this->isAjax($req)) return response()->json(['ok' => false, 'message' => $txt], 409);
                return back()->with('error', $txt);
            }

            DB::table('manutencao_chamados')->where('id', $id)->update([
                'status'     => $novo,
                'updated_at' => now(),
            ]);

            if ($this->isAjax($req)) return response()->json(['ok' => true, 'message' => $mensagem]);
            return back()->with('ok', $mensagem);
        });
    }

    // ========================= CANCELAR =========================
    public function cancelar(int $id, Request $req)
    {
        DB::table('manutencao_chamados')->where('id', $id)->update([
            'status'     => 'cancelado',
            'updated_at' => now()
        ]);

        if ($this->isAjax($req)) {
            return response()->json(['ok' => true, 'message' => 'Chamado cancelado.']);
        }
        return redirect()->route('sc.manut.chamados.index')->with('ok', 'Chamado cancelado.');
    }

    // ========================= SELECT2 / HELPERS =========================
    public function select2Operadores(Request $r)
    {
        $q = Str::of($r->get('q', ''))->lower()->trim();
        $base = 'https://www.geckobrasil.com/api/lottosys';

        try {
            $resp  = Http::timeout(10)->get("$base/api_dados_operadores.php");
            $json  = $resp->json() ?: [];

           // dd($resp);
        } catch (\Throwable $e) {
            return ['results' => []];
        }

        $lista = collect($json['operadores'] ?? []);

        $items = $lista
            ->filter(function ($row) use ($q) {
                $ativo = strtolower($row['status'] ?? '') === 'ativo';
                if (!$ativo) return false;

                if ($q === '') return true;
                $nome = Str::of($row['nome'] ?? '')->lower();
                $id   = (string)($row['id'] ?? '');
                return Str::contains($nome, $q) || Str::contains($id, $q);
            })
            ->take(40)
            ->map(function ($row) {
                $id   = (string)($row['id'] ?? '');
                $nome = $row['nome'] ?? 'Sem nome';
                $email = $row['email'] ?? null;
                return [
                    'id'    => $id,
                    'text'  => "$id — $nome",
                    'nome'  => $nome,
                    'email' => $email,
                ];
            })
            ->values();

        return ['results' => $items];
    }

    public function select2LocaisPorOperador(Request $r)
    {
        $opId = $r->integer('operador_id');
        if (!$opId) return ['results' => []];

        $base = 'https://www.geckobrasil.com/api/lottosys';
        try {
            $resp = Http::timeout(10)->asJson()->post("$base/api_locais_operador.php", ['id_operador' => $opId]);
            $json = $resp->json() ?: [];
        } catch (\Throwable $e) {
            return ['results' => []];
        }

        $locais = collect($json['locais'] ?? $json ?? []);
        $items = $locais->map(function ($l) {
            $id   = $l['id'] ?? $l['id_local'] ?? null;
            $nome = $l['nome'] ?? $l['descricao'] ?? $l['local'] ?? 'Local';
            return ['id' => (string)$id, 'text' => $nome];
        })->values();

        return ['results' => $items];
    }

    public function select2MaquinasPorLocal(Request $r)
    {
        $idLocal = (int) $r->query('id_local');
        if (!$idLocal) return response()->json(['results' => []]);

        $base = 'https://www.geckobrasil.com/api/lottosys';
        try {
            $arr  = Http::timeout(10)->get("$base/api_vw_maquinas.php", ['id_local' => $idLocal])->json() ?: [];
        } catch (\Throwable $e) {
            return response()->json(['results' => []]);
        }

        $items = collect($arr)->map(function ($m) {
            $id   = $m['id'] ?? $m['numero'] ?? null;
            $num  = (string)($m['numero'] ?? $m['id'] ?? '');
            $nome = trim((string)($m['nome'] ?? $m['descricao'] ?? ''));
            if (!$id) return null;
            return ['id' => $id, 'text' => $nome ? "$num — $nome" : $num];
        })->filter()->values();

        return response()->json(['results' => $items]);
    }

    public function galpoesByDeposito(Request $r)
    {
        $dep = (int) $r->query('deposito_id');
        if (!$dep) return [];
        $rows = DB::table('galpoes')->where('deposito_id', $dep)->orderBy('nome')->get(['id', 'nome']);
        return $rows->map(fn($g) => ['id' => $g->id, 'text' => $g->nome])->all();
    }

    public function locaisByGalpao(Request $r)
    {
        $gal = (int) $r->query('galpao_id');
        if (!$gal) return response()->json([]);

        $rows = DB::table('locais')
            ->where('galpao_id', $gal)
            ->selectRaw("
                id,
                CONCAT_WS(' — ',
                  local,
                  NULLIF(NULLIF(TRIM(rua), ''), '-')
                ) AS text
            ")
            ->orderBy('local')
            ->orderBy('rua')
            ->get();

        return response()->json($rows);
    }

    public function select2ProdutosEstoque(Request $r)
    {
        $q          = Str::of($r->get('q', ''))->trim()->lower();
        $depositoId = $r->integer('deposito_id');
        $galpaoId   = $r->integer('galpao_id');
        $localId    = $r->integer('local_id');

        // Saldo = E + TE (entrada/transferência entrada)  -  S + TS (saída/transferência saída)
        // Apenas lançamentos AUTORIZADOS
        $rows = DB::table('lancamento_estoque_nv as le')
            ->join('produtos as p', 'p.id', '=', 'le.produto_id')
            ->leftJoin('unidade_medidas as u', 'u.id', '=', 'p.id_unidade')
            ->select(
                'p.id',
                'p.nome_descricao as nome',
                'p.sku',
                DB::raw("COALESCE(u.sigla, u.descricao, 'UN') as unidade"),
                DB::raw("
                    SUM(
                      CASE
                        WHEN le.tipo IN ('E','TE') THEN le.qtd
                        WHEN le.tipo IN ('S','TS') THEN -le.qtd
                        ELSE 0
                      END
                    ) AS saldo
                ")
            )
            ->where('le.autoriza', 1)
            ->when($depositoId, fn($q2) => $q2->where('le.deposito_id', $depositoId))
            ->when($galpaoId,   fn($q2) => $q2->where('le.galpao_id',   $galpaoId))
            ->when($localId,    fn($q2) => $q2->where('le.local_id',    $localId))
            ->when($q->isNotEmpty(), function ($q2) use ($q) {
                $term = '%' . $q . '%';
                $q2->where(function ($w) use ($term) {
                    $w->where(DB::raw('LOWER(p.nome_descricao)'), 'like', $term)
                        ->orWhere(DB::raw('LOWER(COALESCE(p.sku, ""))'), 'like', $term);
                });
            })
            ->groupBy('p.id', 'p.nome_descricao', 'p.sku', 'u.sigla', 'u.descricao')
            ->havingRaw("SUM(
                CASE WHEN le.tipo IN ('E','TE') THEN le.qtd
                     WHEN le.tipo IN ('S','TS') THEN -le.qtd
                     ELSE 0 END
            ) > 0")
            ->orderBy('p.nome_descricao')
            ->limit(50)
            ->get();

        $items = $rows->map(function ($r) {
            $sku      = $r->sku ?: $r->id;
            $nome     = $r->nome ?: 'Produto';
            $saldo    = (float) $r->saldo;
            $saldoFmt = number_format($saldo, 3, ',', '.');

            return [
                'id'      => (string) $r->id,
                'text'    => "{$sku} — {$nome} (saldo: {$saldoFmt})",
                'sku'     => $r->sku,
                'nome'    => $r->nome,
                'unidade' => $r->unidade ?? 'UN',
                'saldo'   => $saldo,
            ];
        })->values();

        return response()->json(['results' => $items]);
    }
}
