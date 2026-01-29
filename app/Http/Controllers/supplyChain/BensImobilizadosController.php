<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BensImobilizadosController extends Controller
{

    /** Retorna true se for uma requisição PJAX */
    protected function isPjax(Request $r): bool
    {
        return (bool) $r->header('X-PJAX');
    }

    /** Converte "1.234,56" -> 1234.56 (decimal) */
    protected function parseMoneyPtBr(?string $v): float
    {
        if ($v === null) return 0.0;
        $v = str_replace(['.', ' '], '', $v);
        $v = str_replace(',', '.', $v);
        return is_numeric($v) ? (float) $v : 0.0;
    }

    /** Salva imagem (opcional) e retorna o filename salvo ou null */
    protected function storeImagem(?\Illuminate\Http\UploadedFile $file): ?string
    {
        if (!$file) return null;
        $name = time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        // salvar em storage/app/public/bens (precisa do storage:link)
        $file->storeAs('public/bens', $name);
        return $name;
    }

    // ==========================
    // Views (HTML)
    // ==========================


    public function index(Request $request)
    {

        dd('teste');
        // 1) Monte os dados usados na lista (o mesmo que você já usa no parcial)
        $bens = DB::table('bens_imobilizado') // sem "s"
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get();

        // 2) Renderize o PARCIAL da aba (o mesmo que o PJAX carrega hoje)
        //    Troque o caminho da view pelo seu parcial atual de Bens:
        $partial = view('supplyChain.cadastros.bensImobilizados.index_bens_imobilizados', compact('bens'))->render();
          

        // 3) Se for PJAX, devolve só o miolo
        if ($request->header('X-PJAX') || $request->boolean('_pjax')) {
            return $partial;
        }

        // 4) Acesso direto: devolve a PÁGINA-MÃE (seu index.blade “grande”),
        //    marcando a aba Bens como ativa e já injetando o conteúdo inicial
        return view('supplyChain.index', [
            'activeTab'   => 'inbox-pill',     // id da aba de Bens
            'initialBens' => $partial,         // html pronto do conteúdo
        ]);
    }

    public function create(Request $request)
    {
        // mantém sua mesma query para montar o select
        $tipo_produto = DB::table('grupo_de_bens_imobilizados')
            ->select('grupo', DB::raw('MIN(id) as id'))
            ->groupBy('grupo')
            ->get();

        $view = 'supplyChain.cadastros.bensImobilizados.cad_bens_imobilizados';

        if ($this->isPjax($request)) {
            return view($view, compact('tipo_produto'));
        }

        return view('supplyChain.index', [
            'initialPartial' => view($view, compact('tipo_produto'))->render(),
            'section'        => 'cadastro',
        ]);
    }

    // equivalente ao seu editBendImobilizados($id)
    public function edit(Request $request, $id)
    {

        $id = (int) $id;                 // garante inteiro
        abort_unless($id > 0, 404);

        $tipo_produto = DB::table('grupo_de_bens_imobilizados')->get();

        $bem = DB::table('bens_imobilizado')->where('id', $id)->first();
        abort_unless($bem, 404);

        $view = 'supplyChain.cadastros.bensImobilizados.edit_bens_imobilizados';

        if ($this->isPjax($request)) {
            return view($view, ['bensImobEdit' => $bem, 'tipo_produto' => $tipo_produto]);
        }

        return view('supplyChain.index', [
            'initialPartial' => view($view, ['bensImobEdit' => $bem, 'tipo_produto' => $tipo_produto])->render(),
            'section'        => 'cadastro',
        ]);
    }

    public function show(Request $request, $id)
    {
        $id = (int) $id;                 // garante inteiro
        abort_unless($id > 0, 404);

        $tipo_produto = DB::table('grupo_de_bens_imobilizados')->get();

        $bem = DB::table('bens_imobilizado as b')
            ->leftJoin('grupo_de_bens_imobilizados as g', 'g.id', '=', 'b.tipo_produto')
            ->leftJoin('centro_custo as cc', 'cc.id', '=', 'b.centro_custo')
            ->select(
                'b.*',
                'g.grupo',
                DB::raw('COALESCE(cc.nome_centro_custo,"") as nome_centro_custo')
            )
            ->where('b.id', $id)
            ->first();

        abort_unless($bem, 404);

        $view = 'supplyChain.cadastros.bensImobilizados.edit_bens_imobilizados';
        $data = ['bensImobEdit' => $bem, 'tipo_produto' => $tipo_produto, 'readOnly' => true];

        if ($this->isPjax($request)) {
            return view($view, $data);
        }

        return view('supplyChain.index', [
            'initialPartial' => view($view, $data)->render(),
            'section'        => 'cadastro',
        ]);
    }

    /* =========================
     * DATA (JSON)
     * ========================= */

    // substitui seu DetalhesBensImobilizados()
    public function datatable()
    {
        $bensImob = DB::table('bens_imobilizado as b')
            ->join('grupo_de_bens_imobilizados as g', 'g.id', '=', 'b.tipo_produto')
            ->leftJoin('centro_custo as cc', 'cc.id', '=', 'b.centro_custo')
            ->select(
                'b.*',
                'g.grupo',
                DB::raw('COALESCE(cc.nome_centro_custo,"") as nome_centro_custo')
            )
            ->orderBy('b.id', 'asc')
            ->get();

        return response()->json(['bensImob' => $bensImob]);
    }

    /* =========================
     * AÇÕES (CRUD)
     * ========================= */

    // substitui createBensImobilizados()
    public function store(Request $request)
    {
        $v = $request->validate([
            'desc_produto'   => 'required|string|max:1000',
            'num_patrimonio' => 'nullable|string|max:100',
            'tipo_produto'   => 'nullable|string|max:100', // mantém compatível com seu schema
            'medida'         => 'nullable|string|max:100',
            'qtd_pcs'        => 'nullable|string|max:100',
            'valo_unid'      => 'nullable|string|max:50',
            'valor_total'    => 'nullable|string|max:50',
            'data_aquisicao' => 'nullable|date',
            'data_ativacao'  => 'nullable|date',
            'doc_fiscal'     => 'nullable|string|max:1000',
            'xml_fiscal'     => 'nullable|string|max:2000',
            'uso_do_bem'     => 'nullable|string|max:50',
            'centro_custo'   => 'nullable|string|max:50',
            'local_inicial'  => 'nullable|string|max:500',
            'local_atual'    => 'nullable|string|max:500',
            'obs'            => 'nullable|string|max:3000',
            'anexo'          => 'nullable|string|max:1000',
            'status'         => 'nullable|integer|in:0,1,2',
            'imagem'         => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $imageName = $this->storeImagem($request->file('imagem'));

        DB::table('bens_imobilizado')->insert([
            'num_patrimonio' => $v['num_patrimonio'] ?? null,
            'desc_produto'   => $v['desc_produto'],
            'tipo_produto'   => $v['tipo_produto'] ?? null,
            'medida'         => $v['medida'] ?? null,
            'qtd_pcs'        => $v['qtd_pcs'] ?? null,
            'valo_unid'      => $v['valo_unid'] ?? null,
            'valor_total'    => $v['valor_total'] ?? null,
            'data_aquisicao' => $v['data_aquisicao'] ?? null,
            'data_ativacao'  => $v['data_ativacao'] ?? null,
            'doc_fiscal'     => $v['doc_fiscal'] ?? null,
            'xml_fiscal'     => $v['xml_fiscal'] ?? null,
            'uso_do_bem'     => $v['uso_do_bem'] ?? null,
            'centro_custo'   => $v['centro_custo'] ?? null,
            'local_inicial'  => $v['local_inicial'] ?? null,
            'local_atual'    => $v['local_atual'] ?? null,
            'obs'            => $v['obs'] ?? null,
            'anexo'          => $imageName,
            'status'         => $v['status'] ?? 1,
        ]);

        return response()->json(['success' => true, 'message' => 'Bem cadastrado com sucesso!']);
    }

    // substitui updateBensImobilizados()
    public function update(Request $request, $id = null)
    {
        $id = $id ?: $request->input('id');
        abort_if(!$id, 400, 'ID obrigatório');

        $v = $request->validate([
            'desc_produto'   => 'required|string|max:1000',
            'num_patrimonio' => 'nullable|string|max:100',
            'tipo_produto'   => 'nullable|string|max:100',
            'medida'         => 'nullable|string|max:100',
            'qtd_pcs'        => 'nullable|string|max:100',
            'valo_unid'      => 'nullable|string|max:50',
            'valor_total'    => 'nullable|string|max:50',
            'data_aquisicao' => 'nullable|date',
            'data_ativacao'  => 'nullable|date',
            'doc_fiscal'     => 'nullable|string|max:1000',
            'xml_fiscal'     => 'nullable|string|max:2000',
            'uso_do_bem'     => 'nullable|string|max:50',
            'centro_custo'   => 'nullable|string|max:50',
            'local_inicial'  => 'nullable|string|max:500',
            'local_atual'    => 'nullable|string|max:500',
            'obs'            => 'nullable|string|max:3000',
            'imagem'         => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $data = [
            'num_patrimonio' => $v['num_patrimonio'] ?? null,
            'desc_produto'   => $v['desc_produto'],
            'tipo_produto'   => $v['tipo_produto'] ?? null,
            'medida'         => $v['medida'] ?? null,
            'qtd_pcs'        => $v['qtd_pcs'] ?? null,
            'valo_unid'      => $v['valo_unid'] ?? null,
            'valor_total'    => $v['valor_total'] ?? null,
            'data_aquisicao' => $v['data_aquisicao'] ?? null,
            'data_ativacao'  => $v['data_ativacao'] ?? null,
            'doc_fiscal'     => $v['doc_fiscal'] ?? null,
            'xml_fiscal'     => $v['xml_fiscal'] ?? null,
            'uso_do_bem'     => $v['uso_do_bem'] ?? null,
            'centro_custo'   => $v['centro_custo'] ?? null,
            'local_inicial'  => $v['local_inicial'] ?? null,
            'local_atual'    => $v['local_atual'] ?? null,
            'obs'            => $v['obs'] ?? null,
        ];

        // troca a imagem se enviada
        if ($request->hasFile('imagem')) {
            $new = $this->storeImagem($request->file('imagem'));
            if ($new) {
                $old = DB::table('bens_imobilizado')->where('id', $id)->value('anexo');
                if ($old && Storage::exists('public/bens/' . $old)) {
                    Storage::delete('public/bens/' . $old);
                }
                $data['anexo'] = $new;
            }
        }

        DB::table('bens_imobilizado')->where('id', $id)->update($data);

        return response()->json(['success' => true, 'message' => 'Bem atualizado com sucesso!']);
    }

    // substitui deleteBensImobilizados() (agora PATCH status)
    public function toggleStatus(Request $request, $id)
    {
        $status = (int) $request->input('status', 1);
        if (!in_array($status, [1, 2], true)) {
            return response()->json(['success' => false, 'message' => 'Status inválido.'], 422);
        }
        DB::table('bens_imobilizado')->where('id', $id)->update(['status' => $status]);
        return response()->json(['success' => true]);
    }

    /* ============================================
     * WRAPPERS DE COMPATIBILIDADE (rotas legadas)
     * ============================================ */

    // /supplychain/bens_imobilizados_index
    public function bens_imobilizados_index_legacy(Request $r)
    {
        return $this->index($r);
    }

    // /supplychain/bens_imobilizados_cad
    public function bens_imobilizados_cad_legacy(Request $r)
    {
        return $this->create($r);
    }

    // /supplychain/create_bensimobilizados  (POST)
    public function createBensImobilizados(Request $r)
    {
        return $this->store($r);
    }

    // /supplychain/detalhes-bensimobilizados (GET)
    public function DetalhesBensImobilizados(Request $r)
    {
        return $this->datatable();
    }

    // /supplychain/edit-bens_imobilizados/{id}
    public function editBendImobilizados(Request $r, $id)
    {
        return $this->edit($r, $id);
    }

    // /supplychain/update_bens_imobilizados (POST)
    public function updateBensImobilizados(Request $r)
    {
        return $this->update($r, $r->input('id'));
    }

    // /supplychain/delete_bensimobilizados (GET)  → agora apenas altera status
    public function deleteBensImobilizados(Request $r)
    {
        $id = $r->id;
        $status = (int) $r->status;
        return $this->toggleStatus($r, $id);
    }
}
