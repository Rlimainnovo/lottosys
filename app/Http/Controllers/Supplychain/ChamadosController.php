<?php

namespace App\Http\Controllers\Supplychain;

use Log;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;



class ChamadosController extends Controller
{
    public function index()
    {
        // 1) Busca base de chamados (com múltiplos equipamentos)
        $chamados = DB::table('manutencao_chamados as c')
            ->leftJoin('manutencao_chamado_equipamentos as ce', 'ce.chamado_id', '=', 'c.id')
            ->select(
                'c.*',
                DB::raw('GROUP_CONCAT(ce.equipamento_id ORDER BY ce.equipamento_id SEPARATOR ",") as equipamentos_ids')
            )
            ->groupBy('c.id')
            ->orderByDesc('c.id')
            ->limit(200)
            ->get();

        // 2) Enriquecimento via APIs Gecko
        $base = 'https://www.geckobrasil.com/api/lottosys';

        // 2.1 Operadores (uma chamada)
        $opById = [];
        try {
            $ops = \Illuminate\Support\Facades\Http::timeout(8)->get("$base/api_dados_operadores.php")->json();
            foreach (($ops['operadores'] ?? []) as $op) {
                $id = (string)($op['id'] ?? '');
                if ($id !== '') {
                    $opById[$id] = [
                        'nome'  => $op['nome']  ?? null,
                        'email' => $op['email'] ?? null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            // silencioso: seguimos só com os IDs
        }

        // caches em memória p/ reduzir chamadas
        $locaisByOper = [];     // [operador_id] => array de locais
        $maquinasByLocal = [];  // [id_local] => Collection keyed by numero

        foreach ($chamados as $c) {
            // ---------- Operador ----------
            $c->operador_api_nome  = null;
            $c->operador_api_email = null;
            if (!empty($c->operador_id) && isset($opById[(string)$c->operador_id])) {
                $c->operador_api_nome  = $opById[(string)$c->operador_id]['nome'];
                $c->operador_api_email = $opById[(string)$c->operador_id]['email'];
            }

            // ---------- Local do operador (nome pela API) ----------
            $c->operador_local_api_nome = null;
            if (!empty($c->operador_id) && !empty($c->operador_local_id)) {
                $opKey = (int)$c->operador_id;
                try {
                    if (!array_key_exists($opKey, $locaisByOper)) {
                        $resp = \Illuminate\Support\Facades\Http::timeout(8)
                            ->asJson()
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
                } catch (\Throwable $e) {
                    // ignore
                }
            }

            // ---------- Equipamentos (legenda pela API) ----------
            // aceita tanto o campo legado 'equipamento_id' quanto a lista 'equipamentos_ids'
            $equipNums = collect([]);
            if (!empty($c->equipamentos_ids)) {
                $equipNums = collect(explode(',', (string)$c->equipamentos_ids))
                    ->map(fn($x) => trim($x))
                    ->filter();
            } elseif (!empty($c->equipamento_id)) {
                $equipNums = collect([(string)$c->equipamento_id]);
            }

            $c->equipamentos_txt = null;

            if ($equipNums->isNotEmpty()) {
                $labels = [];
                $idLocal = $c->operador_local_id; // nas telas o equipamento é escolhido por local do operador

                if (!empty($idLocal)) {
                    try {
                        if (!array_key_exists($idLocal, $maquinasByLocal)) {
                            $arr = \Illuminate\Support\Facades\Http::timeout(8)
                                ->get("$base/api_vw_maquinas.php", ['id_local' => $idLocal])
                                ->json() ?: [];
                            // key por "numero" (ou id), para lookup rápido
                            $maquinasByLocal[$idLocal] = collect($arr)->keyBy(function ($m) {
                                return (string)($m['numero'] ?? $m['id'] ?? '');
                            });
                        }
                        $map = $maquinasByLocal[$idLocal];

                        foreach ($equipNums as $num) {
                            $row = $map->get((string)$num);
                            $nome = $row ? trim((string)($row['nome'] ?? $row['descricao'] ?? '')) : '';
                            $labels[] = $nome ? "{$num} — {$nome}" : "Máquina #{$num}";
                        }
                    } catch (\Throwable $e) {
                        // fallback simples: só os números
                        $labels = $equipNums->map(fn($n) => "Máquina #{$n}")->all();
                    }
                } else {
                    // fallback sem id_local: consulta individual por numero
                    foreach ($equipNums as $num) {
                        try {
                            $row = \Illuminate\Support\Facades\Http::timeout(6)
                                ->get("$base/api_vw_maquinas.php", ['numero' => (string)$num])
                                ->json();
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

        // 3) Envia prá blade já com campos API-normalizados
        return view('supplychain.manutencao.chamados.index', [
            'chamados' => $chamados,
        ]);
    }

    private function previewNumeroChamado(): string
    {
        $row = DB::selectOne("
        SELECT AUTO_INCREMENT AS next_id
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'manutencao_chamados'
        LIMIT 1
    ");
        $next = (int)($row->next_id ?? 1);
        return sprintf('CH-%s-%06d', now()->format('Y'), $next);
    }


    public function create()
    {
        $depositos = DB::table('depositos')->select('id', 'nome')->orderBy('nome')->get();
        $numero_preview = $this->previewNumeroChamado(); // <<<< AQUI
        return view('supplychain.manutencao.chamados.create', compact('depositos', 'numero_preview'));
    }
    // store(Request $r)  — SUBSTITUA seu método atual por este
    public function store(Request $r)
    {
        $data = $r->validate([
            'operador_id'          => ['required', 'integer'],

            'data_exec_prevista'   => ['nullable', 'date'],
            // >>> multi-equipamentos
            'equipamentos'         => ['nullable', 'array'],
            'equipamentos.*'       => ['integer'], // id/numero vindo da API
            // (se preferir manter 1 equipamento legado, aceite também 'equipamento_id' como fallback)
            'equipamento_id'       => ['nullable', 'integer'],

            'deposito_id'          => ['nullable', 'integer', 'exists:depositos,id'],
            'galpao_id'            => ['nullable', 'integer', 'exists:galpoes,id'],
            'local_id'             => ['nullable', 'integer', 'exists:locais,id'],

            'local_operador_id'    => ['nullable', 'string', 'max:50'],
            'local_operador_nome'  => ['nullable', 'string', 'max:120'],

            'executor_nome'        => ['nullable', 'string', 'max:150'],
            'observacoes'          => ['nullable', 'string', 'max:2000'],
            'prioridade'           => ['nullable', 'in:baixa,media,alta,critica'],

            'itens'                               => ['sometimes', 'array', 'min:0'],
            'itens.*.produto_id'                  => ['required_with:itens', 'integer', 'exists:produtos,id'],
            'itens.*.unidade'                     => ['nullable', 'string', 'max:10'],
            'itens.*.qtd'                         => ['required_with:itens', 'string'],
            'itens.*.origem_deposito_id'          => ['nullable', 'integer', 'exists:depositos,id'],
            'itens.*.origem_galpao_id'            => ['nullable', 'integer', 'exists:galpoes,id'],
            'itens.*.origem_local_id'             => ['nullable', 'integer', 'exists:locais,id'],
        ]);

        $toDecimal = function (?string $br) {
            if ($br === null) return null;
            $s = str_replace(['.', ','], ['', '.'], trim($br));
            return is_numeric($s) ? (float)$s : null;
        };

        $result = DB::transaction(function () use ($data, $toDecimal) {
            // cria chamado
            $id = DB::table('manutencao_chamados')->insertGetId([
                'operador_id'          => $data['operador_id'],
                'operador_local_id'    => $data['local_operador_id']   ?? null,
                'operador_local_nome'  => $data['local_operador_nome'] ?? null,
                'data_exec_prevista'   => $data['data_exec_prevista'] ?? null,

                // mantém o legado se vier um único equipamento
                'equipamento_id'       => $data['equipamento_id'] ?? null,

                'deposito_id'          => $data['deposito_id'] ?? null,
                'galpao_id'            => $data['galpao_id'] ?? null,
                'local_id'             => $data['local_id'] ?? null,
                'executor_nome'        => $data['executor_nome'] ?? null,
                'observacoes'          => $data['observacoes'] ?? null,
                'status'               => 'aberto',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            // gera número do chamado aqui (sem rascunho)
            $numero = sprintf('CH-%s-%06d', now()->format('Y'), $id);
            DB::table('manutencao_chamados')->where('id', $id)->update([
                'numero_chamado' => $numero,
                'updated_at'     => now(),
            ]);

            // itens planejados
            $itens = collect($data['itens'] ?? [])->map(function ($row) use ($toDecimal, $id) {
                $qtd = max(0.0, (float)($toDecimal($row['qtd'] ?? null) ?? 0));
                return [
                    'chamado_id'         => $id,
                    'produto_id'         => (int)$row['produto_id'],
                    'unidade'            => $row['unidade'] ?? null,
                    'qtd_prevista'       => $qtd,
                    'origem_deposito_id' => $row['origem_deposito_id'] ?? null,
                    'origem_galpao_id'   => $row['origem_galpao_id']   ?? null,
                    'origem_local_id'    => $row['origem_local_id']    ?? null,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ];
            })->filter(fn($r) => $r['produto_id'] > 0 && $r['qtd_prevista'] > 0)->values()->all();

            if (!empty($itens) && Schema::hasTable('manutencao_chamado_itens')) {
                DB::table('manutencao_chamado_itens')->insert($itens);
            }

            // multi-equipamentos: tabela pivô
            // TABELA esperada: manutencao_chamado_equipamentos (chamado_id, equipamento_id, created_at)
            if (!empty($data['equipamentos']) && Schema::hasTable('manutencao_chamado_equipamentos')) {
                $rows = collect($data['equipamentos'])->unique()->map(fn($eq) => [
                    'chamado_id'     => $id,
                    'equipamento_id' => (int)$eq,
                    'created_at'     => now(),
                ])->all();
                DB::table('manutencao_chamado_equipamentos')->insert($rows);
            }

            return ['id' => $id, 'numero' => $numero];
        });

        if ($r->ajax()) return response()->json(['ok' => true] + $result);

        return redirect()->route('sc.manut.chamados.show', $result['id'])
            ->with('ok', "Chamado {$result['numero']} aberto com sucesso!");
    }


    public function show(int $id)
    {
        $chamado = DB::table('manutencao_chamados')->where('id', $id)->first();
        abort_if(!$chamado, 404);

        $ordens = DB::table('manutencao_ordens')->where('chamado_id', $id)->get();

        // opcional: materiais planejados se já existirem em outra tabela
        return view('supplychain.manutencao.chamados.show', compact('chamado', 'ordens'));
    }

    public function gerarOS(int $id, Request $req)
    {
        try {
            return DB::transaction(function () use ($id, $req) {

                // 1) Chamado
                $ch = DB::table('manutencao_chamados')
                    ->lockForUpdate()->where('id', $id)->first();
                abort_if(!$ch, 404, 'Chamado não encontrado.');

                // 2) Já existe OS?
                if ($osExistente = DB::table('manutencao_ordens')->where('chamado_id', $ch->id)->first()) {
                    if ($req->ajax()) {
                        return response()->json([
                            'ok' => true,
                            'already_exists' => true,
                            'os_id' => (int)$osExistente->id,
                            'numero_os' => (string)($osExistente->numero_os ?? ''),
                            'message' => 'Este chamado já possui uma OS gerada.',
                        ]);
                    }
                    return redirect()->route('sc.manut.os.show', $osExistente->id)
                        ->with('info', 'Este chamado já possui uma OS gerada.');
                }

                // 3) Cria OS (header)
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

                // 4) Nº OS
                $numeroOS = sprintf('OS-%s-%05d', now()->format('Ym'), $osId);
                DB::table('manutencao_ordens')->where('id', $osId)
                    ->update(['numero_os' => $numeroOS, 'updated_at' => now()]);

                // 5) Copiar materiais (defensivo por colunas)
                if (\Schema::hasTable('manutencao_chamado_itens') && \Schema::hasTable('manutencao_itens')) {
                    $destCols = \Schema::getColumnListing('manutencao_itens');

                    $map = [
                        'ordem_id'            => '?', // bind $osId
                        'produto_id'          => 'produto_id',
                        'unidade'             => \Schema::hasColumn('manutencao_chamado_itens', 'unidade') ? 'unidade' : 'NULL',
                        'sku_cache'           => \Schema::hasColumn('manutencao_chamado_itens', 'sku_cache') ? 'sku_cache' : 'NULL',
                        'desc_cache'          => \Schema::hasColumn('manutencao_chamado_itens', 'desc_cache') ? 'desc_cache' : 'NULL',
                        'qtd_prevista'        => 'qtd_prevista',
                        'origem_deposito_id'  => \Schema::hasColumn('manutencao_chamado_itens', 'origem_deposito_id') ? 'origem_deposito_id' : 'NULL',
                        'origem_galpao_id'    => \Schema::hasColumn('manutencao_chamado_itens', 'origem_galpao_id') ? 'origem_galpao_id' : 'NULL',
                        'origem_local_id'     => \Schema::hasColumn('manutencao_chamado_itens', 'origem_local_id') ? 'origem_local_id' : 'NULL',
                        'created_at'          => 'NOW()',
                        'updated_at'          => 'NOW()',
                    ];

                    // mantém só o que existe no destino
                    $use = [];
                    foreach ($map as $col => $expr) {
                        if (in_array($col, $destCols, true)) $use[$col] = $expr;
                    }

                    DB::table('manutencao_itens')->insertUsing(
                        array_keys($use),
                        DB::table('manutencao_chamado_itens')
                            ->selectRaw(implode(', ', array_values($use)), [$osId])
                            ->where('chamado_id', $ch->id)
                            ->where('qtd_prevista', '>', 0)
                    );
                }

                // 5.b) Reservas de estoque (agora com galpao_id em prod)
                if (\Schema::hasTable('reservas_estoque')) {
                    $itensOS = DB::table('manutencao_itens')
                        ->where('ordem_id', $osId)
                        ->where('qtd_prevista', '>', 0)
                        ->get();

                    $reservas = $itensOS->map(function ($i) use ($osId) {
                        $q = (float) ($i->qtd_prevista ?? 0);
                        if ($q <= 0) return null;

                        return [
                            'id_produto'          => (int)$i->produto_id,
                            'qtd_reservada'       => round($q, 2),
                            'status'              => 'reservado',
                            'consumido_em'        => null,
                            'lancamento_saida_id' => null,
                            'id_pedido'           => (int)$osId,   // vínculo à OS
                            'terminal_id'         => null,
                            'id_deposito'         => $i->origem_deposito_id,
                            'galpao_id'           => $i->origem_galpao_id,  // agora existe em prod
                            'local_id'            => $i->origem_local_id,
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ];
                    })->filter()->values()->all();

                    if (!empty($reservas)) {
                        DB::table('reservas_estoque')->insert($reservas);
                    }
                }

                // 6) Marca chamado
                DB::table('manutencao_chamados')->where('id', $ch->id)
                    ->update(['status' => 'convertido', 'updated_at' => now()]);

                // 7) Resposta
                if ($req->ajax()) {
                    return response()->json([
                        'ok'        => true,
                        'os_id'     => (int)$osId,
                        'numero_os' => $numeroOS,
                        'message'   => 'OS gerada a partir do chamado e materiais reservados.',
                    ]);
                }

                return redirect()->route('sc.manut.os.show', $osId)
                    ->with('ok', 'OS gerada a partir do chamado e materiais reservados.');
            });
        } catch (\Throwable $e) {
            Log::error('[gerarOS] ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            if ($req->ajax()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Erro ao gerar OS',
                    'error' => $e->getMessage(), // remova se não quiser expor
                ], 500);
            }
            abort(500, 'Erro ao gerar OS');
        }
    }




    public function cancelar(int $id)
    {
        DB::table('manutencao_chamados')->where('id', $id)->update([
            'status' => 'cancelado',
            'updated_at' => now()
        ]);

        return redirect()->route('sc.manut.chamados.index')->with('ok', 'Chamado cancelado.');
    }

    public function select2Operadores(Request $r)
    {
        $q = Str::of($r->get('q', ''))->lower()->trim();
        $base = 'https://www.geckobrasil.com/api/lottosys';

        $resp  = Http::timeout(10)->get("$base/api_dados_operadores.php");
        $json  = $resp->json() ?: [];
        $lista = collect($json['operadores'] ?? []);   // <- AQUI está a lista

        // filtra apenas ATIVOS e pelo termo (nome ou id)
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
                    'id'   => $id,                          // <- id certo
                    'text' => "$id — $nome",               // usado se não definir template
                    // campos extras pra template (opcional)
                    'nome' => $nome,
                    'email' => $email,
                ];
            })
            ->values();

        return ['results' => $items];
    }

    /**
     * Locais do Operador (proxy para o POST da Gecko).
     * Seu JS envia operador_id; devolvemos {results:[{id,text}]}
     */
    public function select2LocaisPorOperador(Request $r)
    {
        $opId = $r->integer('operador_id');
        if (!$opId) return ['results' => []];

        $base = 'https://www.geckobrasil.com/api/lottosys';
        $resp = Http::timeout(10)->asJson()
            ->post("$base/api_locais_operador.php", ['id_operador' => $opId]);

        // dd($resp);

        $json   = $resp->json() ?: [];
        $locais = collect($json['locais'] ?? $json ?? []); // aceita {locais:[...]} ou lista direta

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
        if (!$idLocal) {
            return response()->json(['results' => []]);
        }

        $base = 'https://www.geckobrasil.com/api/lottosys';

        // (opcional) cache curto para reduzir chamadas externas
        // $arr = cache()->remember("maq_local_$idLocal", 60, function() use ($base, $idLocal) {
        //     return Http::timeout(10)->get("$base/api_vw_maquinas.php", ['id_local' => $idLocal])->json() ?: [];
        // });

        $resp = Http::timeout(10)->get("$base/api_vw_maquinas.php", ['id_local' => $idLocal]);
        $arr  = $resp->json() ?: [];

        // Normaliza para Select2
        $items = collect($arr)->map(function ($m) {
            $id   = $m['id'] ?? $m['numero'] ?? null;
            $num  = (string)($m['numero'] ?? $m['id'] ?? '');
            $nome = trim((string)($m['nome'] ?? $m['descricao'] ?? ''));
            if (!$id) return null;
            return [
                'id'   => $id,
                'text' => $nome ? "$num — $nome" : $num,
            ];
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
        if (!$gal) {
            return response()->json([]);
        }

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

        // retorna no formato que seu front espera (array simples de {id,text})
        return response()->json($rows);
    }

    public function select2ProdutosEstoque(Request $r)
    {
        $q          = Str::of($r->get('q', ''))->trim()->lower();
        $depositoId = $r->integer('deposito_id');
        $galpaoId   = $r->integer('galpao_id');
        $localId    = $r->integer('local_id');

        // le = lancamento_estoque_nv, p = produtos, u = unidade_medidas
        $rows = DB::table('lancamento_estoque_nv as le')
            ->join('produtos as p', 'p.id', '=', 'le.produto_id')
            ->leftJoin('unidade_medidas as u', 'u.id', '=', 'p.id_unidade')
            ->select(
                'p.id',
                'p.nome_descricao as nome',
                'p.sku',
                // tenta pegar sigla; se não existir na sua tabela, cai para nome/descricao; por fim 'UN'
                DB::raw("COALESCE(u.sigla, u.descricao, 'UN') as unidade"),
                DB::raw("
                SUM(CASE WHEN le.tipo = 'E' THEN le.qtd ELSE 0 END)
              - SUM(CASE WHEN le.tipo = 'S' THEN le.qtd ELSE 0 END) AS saldo
            ")
            )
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
            // agrupa considerando possíveis campos de unidade (evita problemas no GROUP BY do MySQL)
            ->groupBy('p.id', 'p.nome_descricao', 'p.sku', 'u.sigla', 'u.descricao')
            ->havingRaw("
            SUM(CASE WHEN le.tipo = 'E' THEN le.qtd ELSE 0 END)
          - SUM(CASE WHEN le.tipo = 'S' THEN le.qtd ELSE 0 END) > 0
        ")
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
                // extras pro front (o JS já lê `unidade` para preencher a coluna automaticamente)
                'sku'     => $r->sku,
                'nome'    => $r->nome,
                'unidade' => $r->unidade ?? 'UN',
                'saldo'   => $saldo,
            ];
        })->values();

        return response()->json(['results' => $items]);
    }
}
