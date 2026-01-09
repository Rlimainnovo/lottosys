<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class EstoqueUniqueController extends Controller
{
    public function create()
    {
        $produtos = DB::table('produtos')
            ->where('controle_noteiro', 1)
            ->orderBy('nome_descricao')
            ->get();

        // REGRAS DE NEGÓCIO PARA ENTRADA:
        // - Depósito 7 (montagem) não entra aqui (somente saídas)
        $depositos = DB::table('depositos')
            ->where('id', '<>', 7)
            ->orderBy('nome')
            ->get();

        return view('supplychain.movimentacao.entrada_mercadoria.unique_entry', compact('produtos', 'depositos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'produto_id'  => 'required|exists:produtos,id',
            'deposito_id' => 'required|exists:depositos,id',
            // reforça que galpão/local existem
            'galpao_id'   => 'nullable|exists:galpoes,id',
            'local_id'    => 'nullable|exists:locais,id',
            'qtd'         => 'required|integer|min:1',
            'noteiros'    => 'required|array',
            'noteiros.*'  => 'required|string|max:100',
            'obs'         => 'nullable|string|max:500',
        ]);

        // ==== normaliza array de IDs (tira espaços etc) ====
        $noteiros = array_map(static function ($v) {
            return trim($v);
        }, $data['noteiros']);

        // helper pra erro customizado funcionar tanto em HTML quanto em AJAX
        $jsonError = function (Request $req, string $msg, string $field = 'noteiros') {
            if ($req->expectsJson()) {
                return response()->json([
                    'message' => $msg,
                    'errors'  => [$field => [$msg]],
                ], 422);
            }

            return back()
                ->withErrors([$field => $msg])
                ->withInput();
        };

        // helper específico para erros de endereçamento (depósito/galpão/local)
        $addrError = function (Request $req, string $field, string $msg) use ($jsonError) {
            return $jsonError($req, $msg, $field);
        };

        // ==============================
        // REGRAS DE NEGÓCIO DE ENDEREÇO
        // ==============================

        $depositoId = (int) $data['deposito_id'];
        $galpaoId   = isset($data['galpao_id']) ? (int) $data['galpao_id'] : null;

        // 1) Depósito 7 NÃO aceita entradas
        if ($depositoId === 7) {
            return $addrError(
                $request,
                'deposito_id',
                'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.'
            );
        }

        // 2) Depósito 4 aceita entrada somente no galpão 9
        if ($depositoId === 4) {
            if (!$galpaoId || $galpaoId !== 9) {
                return $addrError(
                    $request,
                    'galpao_id',
                    'No depósito 4, as entradas são permitidas apenas no galpão 9.'
                );
            }

            // opcional: garante que esse galpão realmente pertence ao depósito 4
            $galpaoExiste = DB::table('galpoes')
                ->where('id', $galpaoId)
                ->where('deposito_id', $depositoId)
                ->exists();

            if (!$galpaoExiste) {
                return $addrError(
                    $request,
                    'galpao_id',
                    'O galpão selecionado não pertence ao depósito 4.'
                );
            }
        }

        // 3) (opcional, mas seguro) valida relação depósito x galpão para os demais depósitos
        if ($galpaoId && $depositoId !== 4) {
            $match = DB::table('galpoes')
                ->where('id', $galpaoId)
                ->where('deposito_id', $depositoId)
                ->exists();

            if (!$match) {
                return $addrError(
                    $request,
                    'galpao_id',
                    'O galpão selecionado não pertence ao depósito informado.'
                );
            }
        }

        // ==============================
        // VALIDAÇÕES DOS IDs ÚNICOS
        // ==============================

        // 1) Valida se quantidade de IDs bate
        if (count($noteiros) !== (int) $data['qtd']) {
            return $jsonError($request, 'A quantidade de IDs únicos é diferente da quantidade informada.');
        }

        // 2) Valida se não tem duplicado na própria tela
        $contagem      = array_count_values($noteiros);
        $duplicadosTela = array_keys(array_filter($contagem, static function ($qt) {
            return $qt > 1;
        }));

        if (!empty($duplicadosTela)) {
            return $jsonError(
                $request,
                'Existem IDs repetidos na lista: ' . implode(', ', $duplicadosTela)
            );
        }

        // 3) Verifica se já existe algum desses IDs no banco (para o produto)
        $jaExistem = DB::table('produto_noteiros')
            ->where('produto_id', $data['produto_id'])
            ->whereIn('id_noteiro', $noteiros)
            ->pluck('id_noteiro')
            ->toArray();

        if (!empty($jaExistem)) {
            return $jsonError(
                $request,
                'Alguns IDs já existem no sistema: ' . implode(', ', $jaExistem)
            );
        }

        // ==============================
        // INSERÇÃO
        // ==============================
        DB::transaction(function () use ($data, $noteiros) {
            // 4) Cria lançamento de estoque
            $lancamentoId = DB::table('lancamento_estoque_nv')->insertGetId([
                'produto_id'  => $data['produto_id'],
                'tipo'        => 'E',
                'qtd'         => $data['qtd'],
                'deposito_id' => $data['deposito_id'],
                'galpao_id'   => $data['galpao_id'] ?? 0,
                'local_id'    => $data['local_id'] ?? 0,
                'autoriza'    => 1,
                'obc_lanc'    => $data['obs'] ?? null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // 5) Cria linhas em produto_noteiros
            $rows = [];
            foreach ($noteiros as $codigo) {
                $rows[] = [
                    'produto_id'    => $data['produto_id'],
                    'id_noteiro'    => $codigo,
                    'lancamento_id' => $lancamentoId,
                    'status'        => 'em_estoque',
                    'deposito_id'   => $data['deposito_id'],
                    'galpao_id'     => $data['galpao_id'] ?? null,
                    'local_id'      => $data['local_id'] ?? null,
                    'obs'           => $data['obs'] ?? null,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ];
            }

            DB::table('produto_noteiros')->insert($rows);
        });

        $msg = 'Lançamento realizado com sucesso com ' . $data['qtd'] . ' IDs únicos.';

        // Se veio via AJAX, devolve JSON; senão mantém comportamento antigo
        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'message' => $msg,
            ]);
        }

        return redirect()
            ->route('sc.estoque.unique.create')
            ->with('success', $msg);
    }

    public function galpoesPorDepositoteste($id)
    {
        $deposito = DB::table('depositos')->where('id', $id)->first();

        if (!$deposito) {
            return response()->json([
                'message' => 'Depósito não encontrado',
            ], 404);
        }

        // REGRAS:
        // - Depósito 7: não retorna galpões para entrada (front já esconde, mas backend reforça)
        if ((int) $id === 7) {
            return response()->json([
                'message' => 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.',
                'galpoes' => [],
            ], 200);
        }

        // - Depósito 4: apenas galpão 9 para entrada
        $query = DB::table('galpoes')
            ->where('deposito_id', $id)
            ->orderBy('nome');

        if ((int) $id === 4) {
            $query->where('id', 9);
        }

        $galpoes = $query->get(['id', 'nome']);

        return response()->json([
            'deposito' => [
                'id'   => $deposito->id,
                'nome' => $deposito->nome ?? $deposito->descricao ?? ('Depósito #' . $deposito->id),
            ],
            'galpoes' => $galpoes,
        ]);
    }

    public function locaisPorGalpaoteste($id)
    {
        $galpao = DB::table('galpoes')->where('id', $id)->first();

        if (!$galpao) {
            return response()->json([
                'message' => 'Galpão não encontrado',
            ], 404);
        }

        // Se for depósito 4 e NÃO for o galpão 9, não retorna locais (reforça regra)
        if ((int) $galpao->deposito_id === 4 && (int) $galpao->id !== 9) {
            return response()->json([
                'message' => 'No depósito 4, as entradas são permitidas apenas no galpão 9.',
                'locais'  => [],
            ], 200);
        }

        $locais = DB::table('locais')
            ->where('galpao_id', $id)
            ->orderBy('local')
            ->get(['id', 'local', 'rua']);

        return response()->json([
            'galpao' => [
                'id'   => $galpao->id,
                'nome' => $galpao->local ?? $galpao->descricao ?? ('Galpão #' . $galpao->id),
            ],
            'locais' => $locais,
        ]);
    }
}
