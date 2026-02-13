<?php

namespace App\Http\Controllers\supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class LocaisArmazenamentoController extends Controller
{
    private string $tblDepositos = 'depositos';
    private string $tblGalpoes   = 'galpoes';
    private string $tblLocais    = 'locais';

    /** Requisição parcial? (?partial=1 / PJAX / AJAX) */
    protected function isPartial(Request $r): bool
    {
        return $r->boolean('partial') || $r->header('X-PJAX') || $r->ajax();
    }

    /** INDEX → lista todos os DEPÓSITOS (cada linha tem ações para Galpões/Locais) */
    /** INDEX → lista todos os DEPÓSITOS (cada linha tem ações para Galpões/Locais) */
    public function index(Request $r)
    {
        // nomes de tabela
        $tDepositos = $this->tblDepositos;   // ex.: 'depositos'
        $tGalpoes   = 'galpoes';             // ajuste se você tiver uma propriedade $this->tblGalpoes

        // lista com agregação: total de galpões por depósito
        $depositos = DB::table($tDepositos . ' as d')
            ->leftJoin($tGalpoes . ' as g', 'g.deposito_id', '=', 'd.id')
            ->select(
                'd.id',
                'd.nome',
                'd.obs',
                'd.created_at',
                DB::raw('COUNT(g.id) as galpoes_total')
            )
            ->groupBy('d.id', 'd.nome', 'd.obs', 'd.created_at')
            ->orderBy('d.nome')
            ->get();

        // sua view atual (a mesma serve para carregamento normal ou via ?partial=1)
        $view = 'supplychain.cadastros.depositos.index_deposito';

        return view($view, compact('depositos'));
    }

    /** ========== DEPÓSITO → GALPÕES ========== */

    /** Lista galpões de um depósito (AJAX / partial ou JSON) */
    public function galpoesPorDeposito(Request $r, int $depositoId)
    {
        // 1) Cabeçalho do depósito
        $deposito = DB::table($this->tblDepositos)
            ->select('id', 'nome')
            ->where('id', $depositoId)
            ->first();

        abort_if(!$deposito, 404, 'Depósito não encontrado');

        // 2) Galpões + total de locais por galpão
        $galpoes = DB::table($this->tblGalpoes . ' as g')
            ->leftJoin($this->tblLocais . ' as l', 'l.galpao_id', '=', 'g.id')
            ->where('g.deposito_id', $depositoId)
            ->groupBy('g.id', 'g.nome', 'g.obs', 'g.created_at')
            ->select(
                'g.id',
                'g.nome',
                'g.obs',
                'g.created_at',
                DB::raw('COUNT(l.id) as locais_total')
            )
            ->orderBy('g.nome')
            ->get();

        // 3) Se pedirem JSON, devolve com o contador
        if ($r->wantsJson()) {
            return response()->json([
                'deposito' => $deposito,
                'galpoes'  => $galpoes,
            ]);
        }

        // 4) Partial Blade usada pelo seu JS para expandir os galpões
        return view('supplychain.cadastros.depositos.galpoes', [
            'deposito' => $deposito,
            'galpoes'  => $galpoes,
            'partial'  => true,
        ]);
    }

    /** Cria galpão vinculado a um depósito (POST da modal na linha do depósito) */
    public function storeGalpao(Request $r, $depositoId)
    {
        try {
            $data = $r->validate([
                'nome' => [
                    'required',
                    'string',
                    'max:80',
                    // único por depósito
                    Rule::unique('galpoes', 'nome')
                        ->where(fn($q) => $q->where('deposito_id', $depositoId)),
                ],
                'obs'  => ['nullable', 'string', 'max:200'],
            ], [
                'nome.unique' => 'Já existe um galpão com esse nome neste depósito.',
            ]);

            DB::table('galpoes')->insert([
                'deposito_id' => $depositoId,
                'nome'        => $data['nome'],
                'obs'         => $data['obs'] ?? null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            if ($r->ajax() || $r->wantsJson()) {
                return response()->json(['ok' => true, 'message' => 'Galpão criado.'], 201);
            }
            return back()->with('ok', 'Galpão criado com sucesso.');
        } catch (QueryException $e) {
            // Se por algum motivo passar da validação e o índice do banco acusar
            if ((int)$e->getCode() === 23000) {
                $msg = 'Já existe um galpão com esse nome neste depósito.';
                return ($r->ajax() || $r->wantsJson())
                    ? response()->json(['ok' => false, 'message' => $msg], 422)
                    : back()->withErrors($msg)->withInput();
            }
            throw $e; // outros erros
        }
    }


    /** ========== GALPÃO → LOCAIS ========== */

    /** Lista locais de um galpão (AJAX / partial ou JSON) */
    public function locaisPorGalpao(Request $r, $galpaoId)
    {
        $galpao = DB::table($this->tblGalpoes)
            ->select('id', 'nome', 'deposito_id')
            ->where('id', $galpaoId)
            ->first();

        abort_if(!$galpao, 404, 'Galpão não encontrado');

        $locais = DB::table($this->tblLocais)
            ->where('galpao_id', $galpaoId)
            ->orderBy('id', 'desc')
            ->get();

        if ($r->wantsJson()) {
            return response()->json([
                'galpao' => $galpao,
                'locais' => $locais
            ]);
        }

        return view('supplychain.cadastros.depositos.locais', [
            'galpao'  => $galpao,
            'locais'  => $locais,
            'partial' => true,
        ]);
    }

    /** Cria local vinculado a um galpão (POST da modal aberta dentro da lista de galpões) */
    public function storeLocal(Request $r, $galpaoId)
    {
        $data = $r->validate([
            'rua'    => ['nullable', 'string', 'max:50'],
            'local'  => ['nullable', 'string', 'max:50'],
            'codigo' => ['nullable', 'string', 'max:200'],
            'obs'    => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'in:0,1'],
        ]);

        DB::table($this->tblLocais)->insert([
            'galpao_id'  => (int)$galpaoId,
            'rua'        => $data['rua'] ?? null,
            'local'      => $data['local'] ?? null,
            'obs'        => $data['obs'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($r->ajax()) return response()->json(['ok' => true, 'msg' => 'Local criado com sucesso.']);
        return back()->with('ok', 'Local criado com sucesso.');
    }

    /** ========== CRUD "resource" de LOCAIS (rota: supplychain.locais.*) ========== */
    /** Observação: se você expõe o resource, os métodos abaixo operam diretamente na tabela 'locais' */

    /** Form de criação (página completa; opcional se usar só modal) */
    public function create()
    {
        $galpoes = DB::table($this->tblGalpoes)
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        return view('supplychain.locais.create', compact('galpoes'));
    }

    /** Store padrão do resource (quando não usa a rota /galpoes/{id}/locais) */
    public function store(Request $r)
    {
        $data = $r->validate([
            'galpao_id'   => ['required', 'integer', 'exists:galpoes,id'],
            'rua'         => ['nullable', 'string', 'max:50'],
            'local'       => ['nullable', 'string', 'max:50'],
            'codigo'      => ['nullable', 'string', 'max:200'],
            'obs'         => ['nullable', 'string', 'max:200'],
            'status'      => ['nullable', 'in:0,1'],
        ]);

        DB::table($this->tblLocais)->insert([
            'galpao_id'  => $data['galpao_id'],
            'rua'        => $data['rua'] ?? null,
            'local'      => $data['local'] ?? null,
            'obs'        => $data['obs'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($r->ajax()) return response()->json(['ok' => true, 'msg' => 'Local criado com sucesso.']);
        return back()->with('ok', 'Local criado com sucesso.');
    }


    /** Remove local (hard delete) */
    public function destroy($id)
    {
        DB::table($this->tblLocais)->where('id', $id)->delete();
        return back()->with('ok', 'Local removido.');
    }

    /** Ativa/Inativa rápido (local) */
    public function toggleStatus($id)
    {
        $row = DB::table($this->tblLocais)->where('id', $id)->first();
        abort_if(!$row, 404);

        $novo = ($row->status ?? 1) ? 0 : 1;

        DB::table($this->tblLocais)->where('id', $id)->update([
            'status'     => $novo,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true, 'status' => $novo]);
    }

    public function storeVinculado(Request $r, $galpaoId)
    {
        $data = $r->validate([
            'local' => ['required', 'string', 'max:100'],
            'rua'   => ['nullable', 'string', 'max:100'],
            'obs'   => ['nullable', 'string', 'max:200'],
        ]);

        $insert = [
            'galpao_id'  => $galpaoId,
            'local'      => $data['local'],
            'rua'        => $data['rua'] ?? null,
            'obs'        => $data['obs'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('locais')->insert($insert);

        if ($r->ajax()) {
            return response()->json(['ok' => true, 'msg' => 'Local criado com sucesso.']);
        }

        return back()->with('ok', 'Local criado com sucesso.');
    }

    public function storeDeposito(Request $r)
    {
        try {
            $data = $r->validate([
                'nome' => ['required', 'string', 'max:50', 'unique:depositos,nome'],
                'obs'  => ['nullable', 'string', 'max:200'],
            ], [
                'nome.unique' => 'Já existe um depósito com esse nome.',
            ]);

            DB::table('depositos')->insert([
                'nome'       => $data['nome'],
                'obs'        => $data['obs'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($r->ajax() || $r->wantsJson()) {
                return response()->json(['ok' => true, 'message' => 'Depósito criado.'], 201);
            }
            return back()->with('ok', 'Depósito criado com sucesso.');
        } catch (QueryException $e) {
            if ((int)$e->getCode() === 23000) {
                $msg = 'Já existe um depósito com esse nome.';
                return ($r->ajax() || $r->wantsJson())
                    ? response()->json(['ok' => false, 'message' => $msg], 422)
                    : back()->withErrors($msg)->withInput();
            }
            report($e);
            return ($r->ajax() || $r->wantsJson())
                ? response()->json(['ok' => false, 'message' => 'Erro ao salvar depósito.'], 500)
                : back()->withErrors('Erro ao salvar depósito.');
        }
    }

    public function showDeposito($id)
    {
        $row = DB::table('depositos')->select('id', 'nome', 'obs')->where('id', $id)->first();
        abort_if(!$row, 404);
        return response()->json($row);
    }

    public function updateDeposito(Request $r, $id)
    {
        $data = $r->validate([
            'nome' => 'required|string|max:80',
            'obs'  => 'nullable|string|max:200',
        ]);
        $ok = DB::table('depositos')->where('id', $id)->update([
            'nome' => $data['nome'],
            'obs'  => $data['obs'] ?? null,
            'updated_at' => now(),
        ]);
        return response()->json(['ok' => (bool)$ok]);
    }

    // ---------- GALPOES ----------
    public function showGalpao($id)
    {
        $row = DB::table('galpoes')->select('id', 'deposito_id', 'nome', 'obs')->where('id', $id)->first();
        abort_if(!$row, 404);
        return response()->json($row);
    }
    public function updateGalpao(Request $r, $id)
    {
        $data = $r->validate([
            'nome' => 'required|string|max:80',
            'obs'  => 'nullable|string|max:200',
        ]);
        $ok = DB::table('galpoes')->where('id', $id)->update([
            'nome' => $data['nome'],
            'obs'  => $data['obs'] ?? null,
            'updated_at' => now(),
        ]);
        return response()->json(['ok' => (bool)$ok]);
    }

    // ---------- LOCAIS ----------
    public function showLocal($id)
    {
        $row = DB::table($this->tblLocais)->select('id',  'local', 'rua', 'obs', 'created_at')
            ->where('id', $id)->first();
        abort_if(!$row, 404);
        return response()->json($row);
    }

    public function update(Request $r, $id)
    {
        $data = $r->validate([
            'nome' => 'required|string|max:100',
            'rua'  => 'nullable|string|max:100',
            'obs'  => 'nullable|string|max:200',
        ]);
        $ok = DB::table($this->tblLocais)->where('id', $id)->update([
            'local'      => $data['nome'],
            'rua'       => $data['rua'] ?? null,
            'obs' => $data['obs'] ?? null,
            'updated_at' => now(),
        ]);
        return response()->json(['ok' => (bool)$ok]);
    }
}
