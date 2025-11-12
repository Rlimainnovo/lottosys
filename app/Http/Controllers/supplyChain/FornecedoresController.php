<?php

namespace App\Http\Controllers\Supplychain;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\IndicadorIE;
use App\Models\TipoFornecedor;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class FornecedoresController extends Controller
{
    public function index()
    {
        $fornecedores = DB::table('fornecedor as f')
            ->leftJoin('endereco as e', 'f.endereco_id', '=', 'e.id')
            ->leftJoin('contato_fornecedor as cf', 'f.contato_fornecedor_id', '=', 'cf.id')
            ->leftJoin('contato_adicional_fornecedor as ca', 'f.contato_adicional_fornecedor_id', '=', 'ca.id')
            ->select(
                'f.id',
                'f.nome',
                'f.nome_fantasia',
                'f.tipo_pessoa',
                'f.cnpj',
                'f.cpf',
                'f.inscricao_estadual',
                'f.rg',
                'f.orgao_emissor',
                'f.categoria',
                'f.status',
                'f.ativo',
                'f.obs',
                'e.endereco',
                'e.numero',
                'e.bairro',
                'e.cidade',
                'e.uf',
                'e.cep',
                'cf.telefone',
                'cf.celular',
                'cf.email as email_principal',
                'cf.informacao_contato',
                'ca.nome as contato_adicional',
                'ca.email as email_adicional',
                'ca.celular as celular_adicional'
            )
            ->orderBy('f.id', 'desc')
            ->get();

        return view('supplychain.cadastros.fornecedores.index_fornecedores', compact('fornecedores'));
    }

    public function create()
    {
        // listas para selects
        $indicadoresIE   = IndicadorIE::where('id_status', 1)
            ->orderBy('descricao') // ajuste para a coluna certa
            ->get(['id', 'descricao', 'id_status']);

        $tiposFornecedor = TipoFornecedor::where('id_status', 1)
            ->orderBy('descricao') // ajuste para a coluna certa
            ->get(['id', 'descricao', 'id_status']);

        // estados para o select (as cidades você pode carregar via AJAX ao escolher UF)
        $estados = DB::table('estados')
            ->select('cod_estados as id', 'sigla', 'nome')
            ->orderBy('nome', 'asc')
            ->get();

        // opcional: se quiser já carregar TODAS as cidades (cuidado com volume)
        // melhor prática: carregar via AJAX por UF. Deixo vazio por padrão:
        $cidades = collect();

        // ⚠️ padronize o caminho da view: use sempre "supplychain" (minúsculo)
        return view(
            'supplychain.cadastros.fornecedores.cad_fornecedores',
            compact('indicadoresIE', 'tiposFornecedor', 'estados', 'cidades')
        );
    }

    public function pegarUfEstado(Request $request)
    {
        $uf = $request->get('uf');

        $resultcid = DB::table('cidades')
            ->where('estados_cod_estados', $uf)
            ->orderBy('nome')
            ->get([
                'cod_cidades',
                'nome'
            ]);

        return response()->json(['resultcid' => $resultcid]);
    }


    public function store(Request $request)
    {
        // util: mantém só dígitos
        $digits = fn($v) => $v ? preg_replace('/\D+/', '', $v) : null;

        // pega o “tipo de pessoa” escolhido (no seu select: 1=PF, 2=PJ)
        $tpSel = $request->input('validationTipo_pessoa');
        $tipoPessoa = $tpSel == '1' ? 'PF' : ($tpSel == '2' ? 'PJ' : null);

        // normaliza campos usados nas regras
        $cpf  = $digits($request->input('validationCPF'));
        $cnpj = $digits($request->input('validationCNPJ'));

        // regras base
        $rules = [
            'validationNome'          => ['required', 'string', 'max:200'],
            'validationFantasia'      => ['nullable', 'string', 'max:200'],
            'validationTipo_pessoa'   => ['required', 'in:1,2'], // 1=PF 2=PJ
            'validationContribuinte'  => ['nullable', 'integer'],
            'validationIE'            => ['nullable', 'string', 'max:50'],
            'validationRG'            => ['nullable', 'string', 'max:50'],
            'validationOE'            => ['nullable', 'string', 'max:50'],

            'validationCep'           => ['nullable', 'string', 'max:9'],
            'validationEnd'           => ['required', 'string', 'max:300'],
            'validationNum'           => ['nullable', 'string', 'max:60'],
            'validationBairro'        => ['nullable', 'string', 'max:500'],
            'validationUF'            => ['required', 'integer'], // cod_estados
            'validationCid'           => ['required', 'integer'], // cod_cidades
            'validationCompl'         => ['nullable', 'string', 'max:500'],
            'validationdistrito'      => ['nullable', 'string', 'max:500'],

            'validationInfoC'         => ['required', 'string', 'max:300'],
            'validationTel'           => ['nullable', 'string', 'max:45'],
            'validationCel'           => ['nullable', 'string', 'max:45'],
            'validationEmail'         => ['nullable', 'email', 'max:300'],

            'validationNomeAd'        => ['nullable', 'string', 'max:100'],
            'validationEmailAd'       => ['nullable', 'email', 'max:200'],
            'validationCelAd'         => ['nullable', 'string', 'max:45'],

            'validationObs'           => ['nullable', 'string', 'max:500'],
        ];

        // validação exclusiva para PF x PJ
        if ($tipoPessoa === 'PF') {
            $rules['validationCPF'] = ['required', 'string', 'max:14', "unique:fornecedor,cpf"];
        } elseif ($tipoPessoa === 'PJ') {
            $rules['validationCNPJ'] = ['required', 'string', 'max:18', "unique:fornecedor,cnpj"];
        }

        $messages = [
            'validationNome.required'        => 'Informe o nome do fornecedor.',
            'validationTipo_pessoa.required' => 'Selecione o tipo de pessoa.',
            'validationUF.required'          => 'Selecione a UF.',
            'validationCid.required'         => 'Selecione a cidade.',
            'validationCPF.required'         => 'Informe o CPF.',
            'validationCNPJ.required'        => 'Informe o CNPJ.',
            'validationCPF.unique'           => 'CPF já cadastrado.',
            'validationCNPJ.unique'          => 'CNPJ já cadastrado.',
        ];

        // validação
        $v = Validator::make($request->all(), $rules, $messages);
        if ($v->fails()) {
            return response()->json([
                'message' => 'Falha na validação.',
                'errors'  => $v->errors(),
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request, $digits, $tipoPessoa, $cpf, $cnpj) {
                // ——— contato principal ———
                $contatoId = DB::table('contato_fornecedor')->insertGetId([
                    'telefone'           => $digits($request->input('validationTel')),
                    'celular'            => $digits($request->input('validationCel')),
                    'email'              => $request->input('validationEmail'),
                    'informacao_contato' => $request->input('validationInfoC'),
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);

                // ——— contato adicional (opcional) ———
                $contatoAdicionalId = null;
                if (
                    $request->filled('validationNomeAd') ||
                    $request->filled('validationEmailAd') ||
                    $request->filled('validationCelAd')
                ) {
                    $contatoAdicionalId = DB::table('contato_adicional_fornecedor')->insertGetId([
                        'nome'       => $request->input('validationNomeAd'),
                        'email'      => $request->input('validationEmailAd'),
                        'celular'    => $digits($request->input('validationCelAd')),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // ——— endereço (CONSISTENTE COM O update()) ———
                // Grava os CÓDIGOS (IDs) em uf/cidade, não a sigla/nome
                $enderecoId = DB::table('endereco')->insertGetId([
                    'cep'         => $digits($request->input('validationCep')),
                    'endereco'    => $request->input('validationEnd'),
                    'numero'      => $request->input('validationNum'),
                    'bairro'      => $request->input('validationBairro'),
                    'cidade'      => (int) $request->input('validationCid'), // cod_cidades
                    'uf'          => (int) $request->input('validationUF'),  // cod_estados
                    'complemento' => $request->input('validationCompl'),
                    'distrito'    => $request->input('validationdistrito'),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                // ——— fornecedor ———
                $fornecedorId = DB::table('fornecedor')->insertGetId([
                    'tipo_pessoa'                   => $tipoPessoa,                 // 'PF' ou 'PJ'
                    'cnpj'                          => $tipoPessoa === 'PJ' ? $cnpj : null,
                    'cpf'                           => $tipoPessoa === 'PF' ? $cpf  : null,
                    'inscricao_estadual'            => $request->input('validationIE'),
                    'ie_isento'                     => 0,
                    'rg'                            => $request->input('validationRG'),
                    'orgao_emissor'                 => $request->input('validationOE'),

                    'nome'                          => $request->input('validationNome'),
                    'nome_fantasia'                 => $request->input('validationFantasia'),

                    'status'                        => 'ATIVO',
                    'ativo'                         => 1,

                    // Relacionamentos/config próprios
                    'tipo_fornecedor_id'            => (int) $request->input('validationTipo_pessoa') ?: 0,
                    'indicador_ie_fornecedor_id'    => (int) $request->input('validationContribuinte') ?: 0,

                    'contato_fornecedor_id'         => $contatoId,
                    'contato_adicional_fornecedor_id' => $contatoAdicionalId,
                    'endereco_id'                   => $enderecoId,

                    'obs'                           => $request->input('validationObs'),
                    'created_at'                    => now(),
                    'updated_at'                    => now(),
                ]);

                return response()->json([
                    'success'       => true,
                    'fornecedor_id' => $fornecedorId,
                    'message'       => 'Fornecedor criado com sucesso.',
                ]);
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'Erro ao salvar fornecedor.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }


    public function edit($id)
    {
        // fornecedor + endereço/contatos + mapeamento de UF/Cidade para IDs
        $fornecedor = DB::table('fornecedor as f')
            ->leftJoin('endereco as e', 'f.endereco_id', '=', 'e.id')
            ->leftJoin('contato_fornecedor as cf', 'f.contato_fornecedor_id', '=', 'cf.id')
            ->leftJoin('contato_adicional_fornecedor as ca', 'f.contato_adicional_fornecedor_id', '=', 'ca.id')

            // mapeia a UF (sigla -> id/cod_estados)
            ->leftJoin('estados as es', 'es.sigla', '=', 'e.uf')

            // mapeia a cidade (nome + UF -> cod_cidades)
            ->leftJoin('cidades as ci', function ($q) {
                $q->on('ci.nome', '=', 'e.cidade')
                    ->on('ci.estados_cod_estados', '=', 'es.cod_estados');
            })

            ->where('f.id', $id)
            ->select(
                'f.*',

                // endereço salvo (sigla/nome) e seus IDs resolvidos
                'e.id as end_id',
                'e.cep',
                'e.endereco',
                'e.numero',
                'e.bairro',
                'e.cidade',      // nome
                'e.uf',          // sigla
                'e.complemento',
                'e.distrito',
                DB::raw('es.cod_estados as uf_id'),
                DB::raw('ci.cod_cidades as cidade_id'),

                // contato principal
                'cf.id as cont_id',
                'cf.telefone',
                'cf.celular',
                'cf.email as email_principal',
                'cf.informacao_contato',

                // contato adicional
                'ca.id as cont_ad_id',
                'ca.nome as contato_adicional',
                'ca.email as email_adicional',
                'ca.celular as celular_adicional'
            )
            ->first();

        abort_unless($fornecedor, 404);

        $indicadoresIE   = IndicadorIE::where('id_status', 1)->orderBy('descricao')->get(['id', 'descricao']);
        $tiposFornecedor = TipoFornecedor::where('id_status', 1)->orderBy('descricao')->get(['id', 'descricao']);

        // estados para o select (valor = cod_estados)
        $estados = DB::table('estados')
            ->select('cod_estados as id', 'sigla', 'nome')
            ->orderBy('nome')
            ->get();

        // cidades da UF atual (se houver), agora usando o id resolvido
        $cidades = DB::table('cidades')
            ->when($fornecedor->uf_id, fn($q) => $q->where('estados_cod_estados', $fornecedor->uf_id))
            ->orderBy('nome')
            ->get(['cod_cidades', 'nome']);

        return view('supplychain.cadastros.fornecedores.cad_fornecedores', compact(
            'fornecedor',
            'indicadoresIE',
            'tiposFornecedor',
            'estados',
            'cidades'
        ));
    }


    public function update(Request $request, $id)
    {
        // Confere ID oculto x URL
        if ((int)$request->input('id') !== (int)$id) {
            return response()->json([
                'message' => 'ID do registro não confere com a URL.'
            ], 422);
        }

        // helper: somente dígitos
        $digits = fn($v) => $v ? preg_replace('/\D+/', '', $v) : null;

        // Tipo de pessoa do select (1=PF, 2=PJ)
        $tpSel      = $request->input('validationTipo_pessoa');
        $tipoPessoa = $tpSel == '1' ? 'PF' : ($tpSel == '2' ? 'PJ' : null);

        // Regras base — espelhando store()
        $rules = [
            'validationNome'          => ['required', 'string', 'max:200'],
            'validationFantasia'      => ['nullable', 'string', 'max:200'],
            'validationTipo_pessoa'   => ['required', 'in:1,2'],

            'validationContribuinte'  => ['nullable', 'integer'],
            'validationIE'            => ['nullable', 'string', 'max:50'],
            'validationRG'            => ['nullable', 'string', 'max:50'],
            'validationOE'            => ['nullable', 'string', 'max:50'],

            'validationCep'           => ['nullable', 'string', 'max:9'],
            'validationEnd'           => ['required', 'string', 'max:300'],
            'validationNum'           => ['nullable', 'string', 'max:60'],
            'validationBairro'        => ['nullable', 'string', 'max:500'],
            'validationUF'            => ['required', 'integer'], // cod_estados
            'validationCid'           => ['required', 'integer'], // cod_cidades
            'validationCompl'         => ['nullable', 'string', 'max:500'],
            'validationdistrito'      => ['nullable', 'string', 'max:500'],

            'validationInfoC'         => ['required', 'string', 'max:300'],
            'validationTel'           => ['nullable', 'string', 'max:45'],
            'validationCel'           => ['nullable', 'string', 'max:45'],
            'validationEmail'         => ['nullable', 'email', 'max:300'],

            'validationNomeAd'        => ['nullable', 'string', 'max:100'],
            'validationEmailAd'       => ['nullable', 'email', 'max:200'],
            'validationCelAd'         => ['nullable', 'string', 'max:45'],

            'validationObs'           => ['nullable', 'string', 'max:500'],

            // IDs ocultos
            'id'                      => ['required', 'integer'],
            'id_end'                  => ['nullable', 'integer'],
            'id_cont_forn'            => ['nullable', 'integer'],
            'id_cont_ad_forn'         => ['nullable', 'integer'],
        ];

        // Regras condicionais + unique ignorando o próprio $id
        if ($tipoPessoa === 'PF') {
            $rules['validationCPF'] = [
                'required',
                'string',
                'max:14',
                Rule::unique('fornecedor', 'cpf')->ignore($id)
            ];
            // zera CNPJ no payload
            $request->merge(['validationCNPJ' => null]);
        } elseif ($tipoPessoa === 'PJ') {
            $rules['validationCNPJ'] = [
                'required',
                'string',
                'max:18',
                Rule::unique('fornecedor', 'cnpj')->ignore($id)
            ];
            // zera CPF no payload
            $request->merge(['validationCPF' => null]);
        }

        $messages = [
            'validationNome.required'        => 'Informe o nome do fornecedor.',
            'validationTipo_pessoa.required' => 'Selecione o tipo de pessoa.',
            'validationUF.required'          => 'Selecione a UF.',
            'validationCid.required'         => 'Selecione a cidade.',
            'validationCPF.required'         => 'Informe o CPF.',
            'validationCNPJ.required'        => 'Informe o CNPJ.',
            'validationCPF.unique'           => 'CPF já cadastrado.',
            'validationCNPJ.unique'          => 'CNPJ já cadastrado.',
        ];

        $v = Validator::make($request->all(), $rules, $messages);
        if ($v->fails()) {
            return response()->json([
                'message' => 'Falha na validação.',
                'errors'  => $v->errors(),
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $digits, $id) {

                // --- UF/Cidade: manter coerência com store() (sigla + nome + IBGE) ---
                $ufRow = DB::table('estados')
                    ->select('sigla', 'nome')
                    ->where('cod_estados', $request->input('validationUF'))
                    ->first();

                $cidRow = DB::table('cidades')
                    ->select('nome', 'city_ibge')
                    ->where('cod_cidades', $request->input('validationCid'))
                    ->first();

                $ufSigla    = $ufRow?->sigla ?? null;
                $cidadeNome = $cidRow?->nome ?? null;
                $ibge       = $cidRow?->city_ibge ? preg_replace('/\D+/', '', $cidRow->city_ibge) : null;

                // ------ ENDEREÇO ------
                $enderecoId = (int) ($request->input('id_end') ?: 0);
                $endData = [
                    'endereco'           => $request->input('validationEnd'),
                    'uf'                 => $ufSigla,              // char(2)
                    'cidade'             => $cidadeNome,           // varchar
                    'cod_ibge_municipio' => $ibge,                 // varchar(7) opcional
                    'cep'                => $digits($request->input('validationCep')),
                    'bairro'             => $request->input('validationBairro'),
                    'complemento'        => $request->input('validationCompl'),
                    'numero'             => $request->input('validationNum'),
                    'distrito'           => $request->input('validationdistrito'),
                    'updated_at'         => now(),
                ];

                if ($enderecoId) {
                    DB::table('endereco')->where('id', $enderecoId)->update($endData);
                } else {
                    $enderecoId = DB::table('endereco')->insertGetId(array_merge($endData, [
                        'created_at' => now(),
                    ]));
                }

                // ------ CONTATO PRINCIPAL ------
                $contatoId = (int) ($request->input('id_cont_forn') ?: 0);
                $contData = [
                    'telefone'           => $digits($request->input('validationTel')),
                    'celular'            => $digits($request->input('validationCel')),
                    'email'              => $request->input('validationEmail'),
                    'informacao_contato' => $request->input('validationInfoC'),
                    'updated_at'         => now(),
                ];
                if ($contatoId) {
                    DB::table('contato_fornecedor')->where('id', $contatoId)->update($contData);
                } else {
                    $contatoId = DB::table('contato_fornecedor')->insertGetId(array_merge($contData, [
                        'created_at' => now(),
                    ]));
                }

                // ------ CONTATO ADICIONAL (opcional) ------
                $contAdId = (int) ($request->input('id_cont_ad_forn') ?: 0);
                $hasAdicional =
                    $request->filled('validationNomeAd')  ||
                    $request->filled('validationEmailAd') ||
                    $request->filled('validationCelAd');

                if ($hasAdicional) {
                    $contAdData = [
                        'nome'       => $request->input('validationNomeAd'),
                        'email'      => $request->input('validationEmailAd'),
                        'celular'    => $digits($request->input('validationCelAd')),
                        'updated_at' => now(),
                    ];
                    if ($contAdId) {
                        DB::table('contato_adicional_fornecedor')->where('id', $contAdId)->update($contAdData);
                    } else {
                        $contAdId = DB::table('contato_adicional_fornecedor')->insertGetId(array_merge($contAdData, [
                            'created_at' => now(),
                        ]));
                    }
                }
                // Se quiser apagar contato adicional quando todos vazios, descomente:
                // else if ($contAdId) {
                //     DB::table('contato_adicional_fornecedor')->where('id', $contAdId)->delete();
                //     $contAdId = null;
                // }

                // ------ FORNECEDOR ------
                $tpPessoa = (int) $request->input('validationTipo_pessoa');
                $cpf  = $tpPessoa === 1 ? $digits($request->input('validationCPF'))  : null;
                $cnpj = $tpPessoa === 2 ? $digits($request->input('validationCNPJ')) : null;

                $fornData = [
                    'nome'                           => $request->input('validationNome'),
                    'nome_fantasia'                  => $request->input('validationFantasia'),
                    'tipo_pessoa'                    => ($tpPessoa === 1 ? 'PF' : ($tpPessoa === 2 ? 'PJ' : null)),
                    'tipo_fornecedor_id'             => $tpPessoa ?: null,

                    'cpf'                            => $cpf,
                    'cnpj'                           => $cnpj,
                    'indicador_ie_fornecedor_id'     => $request->input('validationContribuinte') ?: null,
                    'inscricao_estadual'             => $request->input('validationIE'),
                    'rg'                             => $request->input('validationRG'),
                    'orgao_emissor'                  => $request->input('validationOE'),

                    'obs'                            => $request->input('validationObs'),

                    'endereco_id'                    => $enderecoId,
                    'contato_fornecedor_id'          => $contatoId,
                    'contato_adicional_fornecedor_id' => $contAdId ?: null,

                    'updated_at'                     => now(),
                ];

                DB::table('fornecedor')->where('id', $id)->update($fornData);
            });

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'message' => 'Erro ao atualizar fornecedor.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
