<div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-header">
        <h5 id="textoTituloViewponto"></h5>
        <h5 id="textoTituloEdiponto"></h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formeditpontovenda" name="formeditpontovenda" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id_dados" id="id_dados" value="{{ $pdvEdit->id_dados}}">
                <input type="hidden" name="id_enderecopdv" id="id_enderecopdv" value="{{ $pdvEdit->id_enderecopdv}}">
                <input type="hidden" name="id_contatopdv" id="id_contatopdv" value="{{ $pdvEdit->id_contatopdv}}">
                <input type="hidden" name="id_gestaopdv" id="id_gestaopdv" value="{{ $pdvEdit->id_gestaopdv}}">
                <input type="hidden" name="id_comissaopdv" id="id_comissaopdv" value="{{ $pdvEdit->id_comissaopdv}}">

                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Dados Cadastrais</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <div class="card-wrapper border rounded-3 checkbox-checked">
                            <label class="d-block" for="edo-ani"></label>
                            <input class="radio_animated" id="proprio" type="radio" name="ponto" value="proprio" onchange="mostraCamposPontoVenda(this)" {{ strtolower($pdvEdit->tipo_pdv) === 'proprio' ? 'checked' : '' }} disabled="true">Pontos Próprios
                            <label class="d-block" for="edo-ani1"></label>
                            <input class="radio_animated" id="operadores" type="radio" value="operadores" name="ponto" onchange="mostraCamposPontoVenda(this)" {{ strtolower($pdvEdit->tipo_pdv) === 'operadores' ? 'checked' : '' }} disabled="true">Operadores
                            <label class="d-block" for="edo-ani2"></label>
                            <input class="radio_animated" id="parceiros" type="radio" value="parceiros" name="ponto" onchange="mostraCamposPontoVenda(this)" {{ strtolower($pdvEdit->tipo_pdv) === 'parceiros' ? 'checked' : '' }} disabled="true" >Parceiros
                        </div>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="col-form-label pt-0" for="contrato_pdv">Contrato PDV</label>
                        <input class="form-control" id="contrato_pdv" name="contrato_pdv" type="file" disabled="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="nome">Nome</label>
                        <input class="form-control" id="nome" name="nome" type="text" required="" value="{{$pdvEdit->nome }}" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="business">Business</label>
                        <input class="form-control" id="business" name="business" type="text" required="" value="{{$pdvEdit->business }}" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="estab">Tipo Estabelecimento</label>
                        <select class="form-select" id="estab" name="estab" required="" disabled="true">
                            <option value=""></option>
                            @foreach($estabelecimento as $estab)
                            <option value="{{ $estab->id }}" {{ old('tp_estabelecimento', $pdvEdit->tp_estabelecimento ?? '') == $estab->id ? 'selected' : '' }}>{{ $estab->nome_estabelecimento }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="cnpj">Cnpj</label>
                        <input class="form-control" id="cnpj_ponto_venda" name="cnpj_ponto_venda" type="text" required="" oninput="mascararCNPJ(this)" value="{{$pdvEdit->cnpj}}" readonly="true">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="Contribuinte">Contribuinte</label>
                        <input class="form-control" id="Contribuinte" name="Contribuinte" type="text" value="{{$pdvEdit->contribuinte}}" readonly="true">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="iestadual">Inscrição Estadual</label>
                        <input class="form-control" id="iestadual" name="iestadual" type="text" value="{{$pdvEdit->i_estadual}}" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="rg">RG</label>
                        <input class="form-control" id="rg" name="rg" type="text" value="{{$pdvEdit->rg}}" readonly="true">
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="oemissor">Orgão Emissor</label>
                        <input class="form-control" id="oemissor" name="oemissor" type="text" value="{{$pdvEdit->orgao_emissor}}" readonly="true">
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Endereço</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="Cep">Cep</label>
                        <input class="form-control" name="Cep" id="Cep" type="text" required="" onkeyup="MaskCep(this)" value="{{$pdvEdit->cep}}" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="end">Endereço</label>
                        <input class="form-control" name="end" id="end" type="text" required="" value="{{$pdvEdit->logradouro}}" readonly="true">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="num">Número</label>
                        <input class="form-control" id="num" name="num" type="text" required="" value="{{$pdvEdit->numero}}" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="Bairro">Bairro</label>
                        <input class="form-control" id="Bairro" name="Bairro" type="text" required="" value="{{$pdvEdit->bairro}}">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="UF">UF</label>
                         <select class="form-select" id="UF" name="UF" onchange="selecionaUfCidPonto(this)"  disabled="true">
                            <option value="{{$pdvEdit->uf}}" selected>{{$pdvEdit->uf}}</option>
                            @foreach($estados as $uf)
                            <option value="{{ $uf->cod_estados }}">{{ $uf->sigla }}</option>
                            @endforeach
                        </select>
                       
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="Cidade">Cidade</label>
                         <select class="form-select" id="Cidade" name="Cidade"  disabled="true">
                            <option value="{{$pdvEdit->cidade}}" selected>{{ $pdvEdit->cidade}}</option>
                            @foreach($cidades as $cid)
                            <option value="{{ $cid->cod_cidades }}">{{ $cid->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="ponto_ref">Ponto de Referência</label>
                        <input class="form-control" id="ponto_ref" name="ponto_ref" type="text" value="{{$pdvEdit->referencia}}" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="distrito">Distrito</label>
                        <input class="form-control" id="distrito" name="distrito" type="text" value="{{$pdvEdit->distrito}}" readonly="true">
                    </div>
                </div>
                <div id="gestao_parceiros_operadores" style="display: none;">
                    <div class="row g-3  mb-3">
                        <div class="card-header">
                            <h5>Gestão</h5> <!--parceiros-->
                        </div>
                    </div>
                    <div class="row g-3"> <!--parceiros-->
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="nome_operador">Nome Operador</label>
                            <input class="form-control" id="nome_operador" name="nome_operador" type="text" value="{{ strtolower($pdvEdit->nome_operador) != 'null' ? $pdvEdit->nome_operador : '' }}" readonly="true">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="nome_gerente">Nome Gerente</label>
                            <input class="form-control" id="nome_gerente" name="nome_gerente" type="text" value="{{ strtolower($pdvEdit->nome_gerente) != 'null' ? $pdvEdit->nome_gerente : '' }}" readonly="true">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="nome_adm">Nome Administrador</label>
                            <input class="form-control" id="nome_adm" name="nome_adm" type="text" value="{{ strtolower($pdvEdit->nome_adm) != 'null' ? $pdvEdit->nome_adm : '' }}" readonly="true">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="adm_rua">Nome Administrador Rua</label>
                            <input class="form-control" id="adm_rua" name="adm_rua" type="text" value="{{ strtolower($pdvEdit->nome_adm_rua) != 'null' ? $pdvEdit->nome_adm_rua : '' }}" readonly="true">
                        </div>
                    </div>
                </div>
                <div id="contato_proprios" style="display: none;">
                    <div class="row g-3  mb-3">
                        <div class="card-header">
                            <h5>Contato</h5>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="gerente_resp">Gerente Responsável</label>
                            <input class="form-control" id="gerente_resp" name="gerente_resp" type="text" value="{{ strtolower($pdvEdit->gerente_resp) != 'null' ? $pdvEdit->gerente_resp : '' }}" readonly="true">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="telefone">Telefone</label>
                            <input class="form-control" id="telefone" name="telefone" type="text" value="{{ strtolower($pdvEdit->telefone) != 'null' ? $pdvEdit->telefone : '' }}" readonly="true">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="email">E-mail</label>
                            <input class="form-control" id="email" name="email" type="text" value="{{ strtolower($pdvEdit->email) != 'null' ? $pdvEdit->email : '' }}" readonly="true">
                        </div>
                    </div>
                </div>
                <div id="comissao_parceiros_operadores" style="display: none;">
                    <div class="row g-3  mb-3">
                        <div class="card-header">
                            <h5>Comissão</h5> <!--parceiros-->
                        </div>
                    </div>
                    <div class="row g-3"> <!--parceiros-->
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="com_pdv">PDV</label>
                            <input class="form-control" id="com_pdv" name="com_pdv" type="text" value="{{ strtolower($pdvEdit->pdv) != 'null' ? $pdvEdit->pdv : '' }}" readonly="true">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="com_ope">Operador</label>
                            <input class="form-control" id="com_ope" name="com_ope" type="text" value="{{ strtolower($pdvEdit->operador) != 'null' ? $pdvEdit->operador : '' }}" readonly="true">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="gerente">Gerente</label>
                            <input class="form-control" id="gerente" name="gerente" type="text" value="{{ strtolower($pdvEdit->gerente) != 'null' ? $pdvEdit->gerente : '' }}" readonly="true">
                        </div>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Terminais</h5>
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="card">
                        <div class="row g-3">
                            <div class="card-body">
                                <div class="recent-table table-responsive custom-scrollbar">
                                    <table class="table" id="terminal_disp">
                                        <thead>
                                            <tr>
                                                <th>N° Terminal</th>
                                                <th>Gabinete</th>
                                                <th>Dispositivo</th>
                                                <th>Jogo</th>
                                                <th>Ações</th>
                                        </thead>
                                        @foreach ($term_disp as $td )
                                        <tr id="removeTerminal_{{$td->idterm}}">
                                            <td>{{ $td->terminal }}</td>
                                            <td>{{ $td->gabinete }}</td>
                                            <td>{{ $td->dispositivo }}</td>
                                            <td>{{ $td->jogo }}</td>
                                            <td>
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-remover-terminal" data-idterm="{{$td->idterm}}" data-disp="{{$td->iddisp}}">
                                                        <div class="div_remove" style="display:"><i class="fas fa-trash-alt" style="font-size:20px; font-size:20px; color: #fc564a;" data-bs-toggle="tooltip" data-bs-placement="top" class="fa-solid fa-arrows-rotate" title="Remover Terminal"></i>
                                                        </div>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-5 mb-3">
                        <label class="col-form-label pt-0" for="n_terminal">N° Terminal/Gabinete</label>
                        <select class="form-select" id="n_terminal_0" name="n_terminal[]"  onchange="pegarDadosTerminal(this)" disabled="true">
                            <option value=""></option>
                            @foreach ($terminal_novos as $term_n)
                            <option value="{{$term_n->id}}">{{$term_n->terminal}} - {{ $term_n->gabinete}}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-5 mb-3">
                        <label class="col-form-label pt-0" for="dispositivo">Dispositivo/Jogo</label>
                        <select class="form-select" id="dispositivo_0" name="dispositivo[]"  onchange="pegarDadosDisp(this)" disabled="true">
                            <option value=""></option>
                            @foreach ($dispositivo as $disp)
                            <option value="{{ $disp->id }}">{{ $disp->dispositivo}} - {{ $disp->jogo}}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="cart_fields"></div>
                    <div class="col-12">
                        <div class="input-group-btn">
                            <button id="btn_item_ponto" class="btn btn-success" type="button" onclick="cart_fields1();" style="display:none;">Adicionar Item<span class="fa-solid fa-plus" aria-hidden="true" ></span>
                            </button>
                        </div>
                    </div>
                    <div class="clear"></div>

                </div>
            </form>
            <div class="card-footer text-end">
                 <button id="btn_alterar_ponto" onclick="AcessarEditPonto(this);" class="btn btn-primary" type="submit" style="display:">Alterar</button>
                <button id="btn_salvar_Ponto" onclick="EditPdv(this);" class="btn btn-primary" type="submit" style="display:">Salvar</button>
                <a onclick="VoltarPonto();" class="btn button-light-primary">Voltar</a>
            </div>


        </div>
    </div>
</div>

<script>
    // Dynamic Form Field
    var room = 1;

    function cart_fields1() {

        room++;
        var objTo = document.getElementById("cart_fields");
        var divtest = document.createElement("div");
        divtest.setAttribute("class", "form-group removeclass" + room);
        var rdiv = "removeclass" + room;
        divtest.innerHTML =
            '<div class="row g-3">' +
            '<div class="col-md-5 mb-3">' +
            '<label class="col-form-label pt-0" for="n_terminal">N° Terminal/Gabinete</label>' +
            '<select class="form-select" id="n_terminal_' + room + '" name="n_terminal[]" required="" onchange="pegarDadosTerminal(this, ' + room + ')">' +
            '<option value=""></option>' +
            '@foreach ($terminal_novos as $term_n)<option value="{{$term_n->id}}">{{$term_n->terminal}} - {{ $term_n->gabinete}}</option>@endforeach' +
            '</select>' +
            '</div>' +
            '<div class="col-md-5 mb-3">' +
            '<label class="col-form-label pt-0" for="dispositivo">Dispositivo/Jogo</label>' +
            '<select class="form-select" id="dispositivo_' + room + '" name="dispositivo[]" required="" onchange="pegarDadosDisp(this, ' + room + ')">' +
            '<option value=""></option>' +
            '@foreach ($dispositivo as $disp)<option value="{{ $disp->id }}">{{ $disp->dispositivo}} - {{ $disp->jogo}}</option>@endforeach' +
            '</select>' +
            '</div>' +
            '<div class="col-2">' +
            ' <div class="input-group-btn"><button class="btn btn-danger" onclick="remove_cart_fields(' + room + ');" type="button"><i class="fas fa-trash-alt"></i></button></div>' +
            '</div>' +
            '</div>';

        objTo.appendChild(divtest);

    }

    function remove_cart_fields(rid) {
        $(".removeclass" + rid).remove();
    }
</script>