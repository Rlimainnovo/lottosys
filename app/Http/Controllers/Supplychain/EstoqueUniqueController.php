<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EstoqueUniqueController extends Controller
{
    // Regras de status
    private array $STATUS_PODE_RETORNAR = ['baixado', 'devolvido'];
    private array $STATUS_BLOQUEADO     = ['sucateado'];

    public function create()
    {
        $produtos = DB::table('produtos')
            ->where('controle_noteiro', 1)
            ->orderBy('nome_descricao')
            ->get();

        $depositos = DB::table('depositos')
            ->where('id', '<>', 7)
            ->orderBy('nome')
            ->get();

        // ✅ ajuste para sua view atual
        // Se você estiver usando: resources/views/estoque/id_unico/index.blade.php
        // troque para: return view('estoque.id_unico.index', compact(...));
        return view('supplyChain.movimentacao.entrada_mercadoria.id_unico.index', compact('produtos', 'depositos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'produto_id'  => 'required|exists:produtos,id',
            'deposito_id' => 'required|exists:depositos,id',
            'galpao_id'   => 'nullable|exists:galpoes,id',
            'local_id'    => 'nullable|exists:locais,id',
            'qtd'         => 'required|integer|min:1',
            'noteiros'    => 'required|array',
            'noteiros.*'  => 'required|string|max:100',
            'obs'         => 'nullable|string|max:500',
        ]);

        $noteiros = $this->normalizeNoteiros($data['noteiros']);

        // helper erro json/html
        $jsonError = function (string $msg, string $field = 'noteiros', int $code = 422) use ($request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $msg,
                    'errors'  => [$field => [$msg]],
                ], $code);
            }
            return back()->withErrors([$field => $msg])->withInput();
        };

        // ===== validações base =====
        if (count($noteiros) !== (int) $data['qtd']) {
            return $jsonError('A quantidade de IDs únicos é diferente da quantidade informada.', 'qtd');
        }

        $duplicados = $this->findDuplicates($noteiros);
        if (!empty($duplicados)) {
            return $jsonError('Existem IDs repetidos na lista: ' . implode(', ', $duplicados), 'noteiros');
        }

        // ===== validações endereço =====
        $depositoId = (int) $data['deposito_id'];
        $galpaoId   = isset($data['galpao_id']) && $data['galpao_id'] ? (int) $data['galpao_id'] : null;
        $localId    = isset($data['local_id']) && $data['local_id'] ? (int) $data['local_id'] : null;

        $addrMsg = $this->validateEndereco($depositoId, $galpaoId, $localId);
        if ($addrMsg) {
            // tenta escolher o campo mais adequado
            $field = str_contains($addrMsg, 'depósito')
                ? 'deposito_id'
                : (str_contains($addrMsg, 'galpão') ? 'galpao_id' : 'local_id');

            return $jsonError($addrMsg, $field);
        }

        $userId  = (int) (Auth::id() ?? 0);
        $dataMov = now()->toDateString();

        $lancamentoId  = null;
        $idsNovos      = [];
        $idsRetornando = [];

        try {
            DB::transaction(function () use (
                $data,
                $noteiros,
                $depositoId,
                $galpaoId,
                $localId,
                $userId,
                $dataMov,
                &$lancamentoId,
                &$idsNovos,
                &$idsRetornando
            ) {
                // 1) Busca existentes com lock
                $existentes = DB::table('produto_noteiros')
                    ->where('produto_id', $data['produto_id'])
                    ->whereIn('id_noteiro', $noteiros)
                    ->lockForUpdate()
                    ->get(['id', 'id_noteiro', 'status', 'deposito_id', 'galpao_id', 'local_id']);

                $mapExistentes = [];
                foreach ($existentes as $e) {
                    $mapExistentes[(string)$e->id_noteiro] = $e;
                }

                // 2) Valida bloqueios / status
                $bloqueados = [];
                foreach ($mapExistentes as $idNoteiro => $row) {
                    $st = (string) $row->status;

                    if (in_array($st, $this->STATUS_BLOQUEADO, true)) {
                        $bloqueados[] = "{$idNoteiro} (status: {$st})";
                        continue;
                    }

                    // se existe, só pode retornar se estiver em baixado/devolvido
                    if (!in_array($st, $this->STATUS_PODE_RETORNAR, true)) {
                        $bloqueados[] = "{$idNoteiro} (status: {$st})";
                    }
                }

                if (!empty($bloqueados)) {
                    throw new \RuntimeException(
                        "Alguns IDs já existem e NÃO podem dar entrada agora (precisam estar 'baixado' ou 'devolvido'): "
                        . implode(', ', $bloqueados)
                    );
                }

                // Separa novos vs retornos
                $idsRetornando = array_values(array_filter($noteiros, fn ($n) => isset($mapExistentes[$n])));
                $idsNovos      = array_values(array_filter($noteiros, fn ($n) => !isset($mapExistentes[$n])));

                // 3) Cria lançamento cabeçalho
                $lancamentoId = DB::table('lancamento_estoque_nv')->insertGetId([
                    'produto_id'  => $data['produto_id'],
                    'tipo'        => 'E',
                    'qtd'         => (int) $data['qtd'],
                    'deposito_id' => $depositoId,
                    'galpao_id'   => $galpaoId ?? 0,
                    'local_id'    => $localId ?? 0,
                    'autoriza'    => 1,
                    'obc_lanc'    => $data['obs'] ?? null,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                // flag para colunas opcionais
                $hasEntradaLanc = Schema::hasColumn('produto_noteiros', 'entrada_lancamento_id');

                // 4) NOVOS: insere produto_noteiros + movimento
                if (!empty($idsNovos)) {
                    $rows = [];
                    foreach ($idsNovos as $codigo) {
                        $row = [
                            'produto_id'    => $data['produto_id'],
                            'id_noteiro'    => $codigo,
                            'lancamento_id' => $lancamentoId,
                            'status'        => 'em_estoque',
                            'deposito_id'   => $depositoId,
                            'galpao_id'     => $galpaoId,
                            'local_id'      => $localId,
                            'obs'           => $data['obs'] ?? null,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ];

                        if ($hasEntradaLanc) {
                            $row['entrada_lancamento_id'] = $lancamentoId;
                        }

                        $rows[] = $row;
                    }

                    DB::table('produto_noteiros')->insert($rows);

                    // pega ids inseridos (para histórico)
                    $novosRows = DB::table('produto_noteiros')
                        ->where('produto_id', $data['produto_id'])
                        ->whereIn('id_noteiro', $idsNovos)
                        ->get(['id', 'id_noteiro']);

                    $mapNovosId = [];
                    foreach ($novosRows as $nr) {
                        $mapNovosId[(string)$nr->id_noteiro] = (int) $nr->id;
                    }

                    foreach ($idsNovos as $codigo) {
                        $pnId = $mapNovosId[$codigo] ?? null;
                        if (!$pnId) continue;

                        $this->insertMovimentoNoteiro([
                            'produto_noteiro_id' => $pnId,
                            'produto_id'         => $data['produto_id'],
                            'id_noteiro'         => $codigo,
                            'tipo'               => 'E',
                            'status_anterior'    => null,
                            'status_novo'        => 'em_estoque',

                            'orig_deposito_id'   => null,
                            'orig_galpao_id'     => null,
                            'orig_local_id'      => null,

                            'dest_deposito_id'   => $depositoId,
                            'dest_galpao_id'     => $galpaoId,
                            'dest_local_id'      => $localId,

                            'lancamento_id'      => $lancamentoId,
                            'user_id'            => $userId,
                            'data_movimento'     => $dataMov,
                            'obs'                => $data['obs'] ?? null,
                        ]);
                    }
                }

                // 5) RETORNO: atualiza produto_noteiros + movimento
                if (!empty($idsRetornando)) {
                    foreach ($idsRetornando as $codigo) {
                        $row = $mapExistentes[$codigo];

                        $statusAnterior = (string) $row->status;
                        $origDep   = $row->deposito_id ?? null;
                        $origGalp  = $row->galpao_id ?? null;
                        $origLocal = $row->local_id ?? null;

                        $update = [
                            'status'        => 'em_estoque',
                            'deposito_id'   => $depositoId,
                            'galpao_id'     => $galpaoId,
                            'local_id'      => $localId,
                            'lancamento_id' => $lancamentoId,
                            'obs'           => $data['obs'] ?? null,
                            'updated_at'    => now(),
                        ];

                        if ($hasEntradaLanc) {
                            // só define se estiver null (legado)
                            $update['entrada_lancamento_id'] = DB::raw('COALESCE(entrada_lancamento_id, ' . (int)$lancamentoId . ')');
                        }

                        DB::table('produto_noteiros')
                            ->where('id', $row->id)
                            ->update($update);

                        $this->insertMovimentoNoteiro([
                            'produto_noteiro_id' => (int) $row->id,
                            'produto_id'         => $data['produto_id'],
                            'id_noteiro'         => $codigo,
                            'tipo'               => 'E',
                            'status_anterior'    => $statusAnterior,
                            'status_novo'        => 'em_estoque',

                            'orig_deposito_id'   => $origDep,
                            'orig_galpao_id'     => $origGalp,
                            'orig_local_id'      => $origLocal,

                            'dest_deposito_id'   => $depositoId,
                            'dest_galpao_id'     => $galpaoId,
                            'dest_local_id'      => $localId,

                            'lancamento_id'      => $lancamentoId,
                            'user_id'            => $userId,
                            'data_movimento'     => $dataMov,
                            'obs'                => $data['obs'] ?? null,
                        ]);
                    }
                }
            });
        } catch (\RuntimeException $e) {
            return $jsonError($e->getMessage(), 'noteiros', 422);
        } catch (\Throwable $e) {
            $msg = 'Erro ao salvar lançamento de ID Único.';
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $msg,
                    'error'   => $e->getMessage(),
                ], 500);
            }
            return back()->withErrors(['noteiros' => $msg])->withInput();
        }

        $msg = 'Entrada realizada com sucesso: ' . count($idsNovos) . ' novo(s) e ' . count($idsRetornando) . ' retorno(s).';

        // ✅ JSON (AJAX)
        if ($request->expectsJson()) {
            return response()->json([
                'ok'            => true,
                'message'       => $msg,
                'lancamento_id' => $lancamentoId,
                'novos'         => $idsNovos,
                'retornos'      => $idsRetornando,
            ]);
        }

        // ✅ fallback submit normal
        return redirect()
            ->route('estoque.id_unico.index')
            ->with('success', $msg)
            ->with('ids_novos', $idsNovos)
            ->with('ids_retornando', $idsRetornando);
    }

    // ==========================
    // Endpoints (AJAX cascata)
    // ==========================

    public function galpoesPorDeposito($id)
    {
        $deposito = DB::table('depositos')->where('id', $id)->first();
        if (!$deposito) {
            return response()->json(['message' => 'Depósito não encontrado'], 404);
        }

        if ((int) $id === 7) {
            return response()->json([
                'message' => 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.',
                'galpoes' => [],
            ], 200);
        }

        $query = DB::table('galpoes')
            ->where('deposito_id', $id)
            ->orderBy('nome');

        // Depósito 4: somente galpão 9
        if ((int) $id === 4) {
            $query->where('id', 9);
        }

        return response()->json([
            'deposito' => [
                'id'   => $deposito->id,
                'nome' => $deposito->nome ?? $deposito->descricao ?? ('Depósito #' . $deposito->id),
            ],
            'galpoes' => $query->get(['id', 'nome']),
        ]);
    }

    public function locaisPorGalpao($id)
    {
        $galpao = DB::table('galpoes')->where('id', $id)->first();
        if (!$galpao) {
            return response()->json(['message' => 'Galpão não encontrado'], 404);
        }

        // Reforço: depósito 4 só galpão 9
        if ((int) $galpao->deposito_id === 4 && (int) $galpao->id !== 9) {
            return response()->json([
                'message' => 'No depósito 4, as entradas são permitidas apenas no galpão 9.',
                'locais'  => [],
            ], 200);
        }

        return response()->json([
            'galpao' => [
                'id'   => $galpao->id,
                'nome' => $galpao->nome ?? $galpao->descricao ?? ('Galpão #' . $galpao->id),
            ],
            'locais' => DB::table('locais')
                ->where('galpao_id', $id)
                ->orderBy('local')
                ->get(['id', 'local', 'rua']),
        ]);
    }

    // ==========================
    // Helpers
    // ==========================

    private function normalizeNoteiros(array $noteiros): array
    {
        $n = array_map(static fn ($v) => trim((string) $v), $noteiros);
        $n = array_values(array_filter($n, static fn ($v) => $v !== ''));
        return $n;
    }

    private function findDuplicates(array $arr): array
    {
        $counts = array_count_values($arr);
        return array_keys(array_filter($counts, static fn ($qt) => $qt > 1));
    }

    private function validateEndereco(int $depositoId, ?int $galpaoId, ?int $localId): ?string
    {
        // depósito 7 proibido
        if ($depositoId === 7) {
            return 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.';
        }

        // depósito 4 -> somente galpão 9
        if ($depositoId === 4) {
            if (!$galpaoId || $galpaoId !== 9) {
                return 'No depósito 4, as entradas são permitidas apenas no galpão 9.';
            }

            $galpaoExiste = DB::table('galpoes')
                ->where('id', $galpaoId)
                ->where('deposito_id', $depositoId)
                ->exists();

            if (!$galpaoExiste) {
                return 'O galpão selecionado não pertence ao depósito 4.';
            }
        }

        // galpão pertence ao depósito (exceto regra do depósito 4 já tratada)
        if ($galpaoId && $depositoId !== 4) {
            $match = DB::table('galpoes')
                ->where('id', $galpaoId)
                ->where('deposito_id', $depositoId)
                ->exists();

            if (!$match) {
                return 'O galpão selecionado não pertence ao depósito informado.';
            }
        }

        // local pertence ao galpão
        if ($localId && $galpaoId) {
            $localMatch = DB::table('locais')
                ->where('id', $localId)
                ->where('galpao_id', $galpaoId)
                ->exists();

            if (!$localMatch) {
                return 'O local selecionado não pertence ao galpão informado.';
            }
        }

        return null;
    }

    private function insertMovimentoNoteiro(array $payload): void
    {
        DB::table('movimentacao_noteiros')->insert([
            'produto_noteiro_id' => $payload['produto_noteiro_id'],
            'produto_id'         => $payload['produto_id'],
            'id_noteiro'         => $payload['id_noteiro'],
            'tipo'               => $payload['tipo'],
            'status_anterior'    => $payload['status_anterior'] ?? null,
            'status_novo'        => $payload['status_novo'] ?? null,

            'orig_deposito_id'   => $payload['orig_deposito_id'] ?? null,
            'orig_galpao_id'     => $payload['orig_galpao_id'] ?? null,
            'orig_local_id'      => $payload['orig_local_id'] ?? null,

            'dest_deposito_id'   => $payload['dest_deposito_id'] ?? null,
            'dest_galpao_id'     => $payload['dest_galpao_id'] ?? null,
            'dest_local_id'      => $payload['dest_local_id'] ?? null,

            'lancamento_id'      => $payload['lancamento_id'] ?? null,
            'user_id'            => $payload['user_id'] ?? null,
            'data_movimento'     => $payload['data_movimento'] ?? now()->toDateString(),
            'obs'                => $payload['obs'] ?? null,

            'created_at'         => now(),
            'updated_at'         => now(),
        ]);
    }
}
