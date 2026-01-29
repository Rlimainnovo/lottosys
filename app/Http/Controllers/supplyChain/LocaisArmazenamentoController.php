<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LocaisArmazenamentoController extends Controller
{
    private string $tblDepositos = 'depositos';
    private string $tblGalpoes   = 'galpoes';
    private string $tblLocais    = 'locais';

    /** Views (paths reais do seu projeto) */
    private string $viewIndex   = 'supplyChain.cadastros.locaisdearmazem.index';
    private string $viewIndexP  = 'supplyChain.cadastros.locaisdearmazem.partials.index';
    private string $viewGalpoes = 'supplyChain.cadastros.locaisdearmazem.partials.galpoes';
    private string $viewLocais  = 'supplyChain.cadastros.locaisdearmazem.partials.locais';

    /** Requisição parcial? (?partial=1 / PJAX / AJAX) */
    protected function isPartial(Request $r): bool
    {
        return $r->boolean('partial') || $r->header('X-PJAX') || $r->ajax();
    }

    // ==========================================================
    // INDEX
    // ==========================================================
    public function index(Request $r)
    {
        $depositos = DB::table($this->tblDepositos . ' as d')
            ->leftJoin($this->tblGalpoes . ' as g', 'g.deposito_id', '=', 'd.id')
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

        if ($this->isPartial($r)) {
            return view($this->viewIndexP, compact('depositos'));
        }

        return view($this->viewIndex, compact('depositos'));
    }

    // ==========================================================
    // DEPÓSITO -> GALPÕES
    // ==========================================================
    public function galpoesPorDeposito(Request $r, int $depositoId)
    {
        $deposito = DB::table($this->tblDepositos)
            ->select('id', 'nome')
            ->where('id', $depositoId)
            ->first();

        abort_if(!$deposito, 404, 'Depósito não encontrado');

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

        if ($r->wantsJson()) {
            return response()->json([
                'deposito' => $deposito,
                'galpoes'  => $galpoes,
            ]);
        }

        return view($this->viewGalpoes, [
            'deposito' => $deposito,
            'galpoes'  => $galpoes,
            'partial'  => true,
        ]);
    }

    public function storeGalpao(Request $r, int $depositoId)
    {
        try {
            $data = $r->validate([
                'nome' => [
                    'required', 'string', 'max:80',
                    Rule::unique($this->tblGalpoes, 'nome')
                        ->where(fn ($q) => $q->where('deposito_id', $depositoId)),
                ],
                'obs'  => ['nullable', 'string', 'max:200'],
            ], [
                'nome.unique' => 'Já existe um galpão com esse nome neste depósito.',
            ]);

            DB::table($this->tblGalpoes)->insert([
                'deposito_id' => $depositoId,
                'nome'        => $data['nome'],
                'obs'         => $data['obs'] ?? null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            return ($r->ajax() || $r->wantsJson())
                ? response()->json(['ok' => true, 'message' => 'Galpão criado.'], 201)
                : back()->with('ok', 'Galpão criado com sucesso.');
        } catch (QueryException $e) {
            if ((int)$e->getCode() === 23000) {
                $msg = 'Já existe um galpão com esse nome neste depósito.';
                return ($r->ajax() || $r->wantsJson())
                    ? response()->json(['ok' => false, 'message' => $msg], 422)
                    : back()->withErrors($msg)->withInput();
            }
            throw $e;
        }
    }

    // ==========================================================
    // GALPÃO -> LOCAIS
    // ==========================================================
    public function locaisPorGalpao(Request $r, int $galpaoId)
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
                'locais' => $locais,
            ]);
        }

        return view($this->viewLocais, [
            'galpao'   => $galpao,
            'locais'   => $locais,
            'galpaoId' => $galpaoId, // fallback p/ blade antigo, se existir
            'partial'  => true,
        ]);
    }

    /** POST /galpoes/{galpao}/locais */
    public function storeLocal(Request $r, int $galpaoId)
    {
        $data = $r->validate([
            'rua'    => ['nullable', 'string', 'max:100'],
            'local'  => ['required', 'string', 'max:100'],
            'codigo' => ['nullable', 'string', 'max:200'], // se não usar, pode remover do DB insert
            'obs'    => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'in:0,1'],
        ]);

        DB::table($this->tblLocais)->insert([
            'galpao_id'  => $galpaoId,
            'rua'        => $data['rua'] ?? null,
            'local'      => $data['local'],
            'obs'        => $data['obs'] ?? null,
            'status'     => array_key_exists('status', $data) ? (int)$data['status'] : 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ($r->ajax() || $r->wantsJson())
            ? response()->json(['ok' => true, 'msg' => 'Local criado com sucesso.'], 201)
            : back()->with('ok', 'Local criado com sucesso.');
    }

    // ==========================================================
    // DEPÓSITO (CRUD via modais)
    // ==========================================================
    public function storeDeposito(Request $r)
    {
        try {
            $data = $r->validate([
                'nome' => ['required', 'string', 'max:50', 'unique:' . $this->tblDepositos . ',nome'],
                'obs'  => ['nullable', 'string', 'max:200'],
            ], [
                'nome.unique' => 'Já existe um depósito com esse nome.',
            ]);

            DB::table($this->tblDepositos)->insert([
                'nome'       => $data['nome'],
                'obs'        => $data['obs'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ($r->ajax() || $r->wantsJson())
                ? response()->json(['ok' => true, 'message' => 'Depósito criado.'], 201)
                : back()->with('ok', 'Depósito criado com sucesso.');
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
        $row = DB::table($this->tblDepositos)
            ->select('id', 'nome', 'obs')
            ->where('id', $id)
            ->first();

        abort_if(!$row, 404);

        return response()->json($row);
    }

    public function updateDeposito(Request $r, $id)
    {
        $data = $r->validate([
            'nome' => 'required|string|max:80',
            'obs'  => 'nullable|string|max:200',
        ]);

        $ok = DB::table($this->tblDepositos)->where('id', $id)->update([
            'nome'       => $data['nome'],
            'obs'        => $data['obs'] ?? null,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => (bool)$ok]);
    }

    // ==========================================================
    // GALPÃO (CRUD via modais)
    // ==========================================================
    public function showGalpao($id)
    {
        $row = DB::table($this->tblGalpoes)
            ->select('id', 'deposito_id', 'nome', 'obs')
            ->where('id', $id)
            ->first();

        abort_if(!$row, 404);

        return response()->json($row);
    }

    public function updateGalpao(Request $r, $id)
    {
        $data = $r->validate([
            'nome' => 'required|string|max:80',
            'obs'  => 'nullable|string|max:200',
        ]);

        $ok = DB::table($this->tblGalpoes)->where('id', $id)->update([
            'nome'       => $data['nome'],
            'obs'        => $data['obs'] ?? null,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => (bool)$ok]);
    }

    // ==========================================================
    // LOCAL (CRUD via modais)
    // ==========================================================
    public function showLocal($id)
    {
        $row = DB::table($this->tblLocais)
            ->select('id', 'galpao_id', 'local', 'rua', 'obs', 'created_at', 'status')
            ->where('id', $id)
            ->first();

        abort_if(!$row, 404);

        return response()->json($row);
    }

    /** PUT/PATCH do Local (seu modal manda: nome/rua/obs) */
    public function update(Request $r, $id)
    {
        $data = $r->validate([
            'nome' => 'required|string|max:100',
            'rua'  => 'nullable|string|max:100',
            'obs'  => 'nullable|string|max:200',
        ]);

        $ok = DB::table($this->tblLocais)->where('id', $id)->update([
            'local'      => $data['nome'],
            'rua'        => $data['rua'] ?? null,
            'obs'        => $data['obs'] ?? null,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => (bool)$ok]);
    }

    public function destroy($id)
    {
        DB::table($this->tblLocais)->where('id', $id)->delete();

        return (request()->ajax() || request()->wantsJson())
            ? response()->json(['ok' => true, 'message' => 'Local removido.'])
            : back()->with('ok', 'Local removido.');
    }

    // ==========================================================
    // (OPCIONAL) RESOURCE /locais - se você ainda usa
    // ==========================================================
    public function create()
    {
        $galpoes = DB::table($this->tblGalpoes)
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        return view('supplyChain.locais.create', compact('galpoes'));
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'galpao_id' => ['required', 'integer', 'exists:' . $this->tblGalpoes . ',id'],
            'rua'       => ['nullable', 'string', 'max:100'],
            'local'     => ['required', 'string', 'max:100'],
            'codigo'    => ['nullable', 'string', 'max:200'],
            'obs'       => ['nullable', 'string', 'max:200'],
            'status'    => ['nullable', 'in:0,1'],
        ]);

        DB::table($this->tblLocais)->insert([
            'galpao_id'  => $data['galpao_id'],
            'rua'        => $data['rua'] ?? null,
            'local'      => $data['local'],
            'obs'        => $data['obs'] ?? null,
            'status'     => array_key_exists('status', $data) ? (int)$data['status'] : 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ($r->ajax() || $r->wantsJson())
            ? response()->json(['ok' => true, 'msg' => 'Local criado com sucesso.'], 201)
            : back()->with('ok', 'Local criado com sucesso.');
    }

    // ==========================================================
    // TOGGLE STATUS (local) - se você usar
    // ==========================================================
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
}
