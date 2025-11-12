<div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-header">
        <h5>Cadastro de Pontos de Venda</h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formpontovenda" name="formpontovenda" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Dados Cadastrais</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <div class="card-wrapper  rounded-3 checkbox-checked">
                            <label class="d-block" for="edo-ani"></label>
                            <input class="radio_animated" id="proprio" type="radio" name="ponto" value="proprio"  required="" onchange="mostraCamposPontoVenda(this)">Pontos Próprios
                            <label class="d-block" for="edo-ani1"></label>
                            <input class="radio_animated" id="operadores" type="radio" value="operadores" name="ponto"  required="" onchange="mostraCamposPontoVenda(this)">Operadores
                            <label class="d-block" for="edo-ani2"></label>
                            <input class="radio_animated" id="parceiros" type="radio" value="parceiros" name="ponto"  required="" onchange="mostraCamposPontoVenda(this)">Parceiros
                        </div>
                    </div>
                    <div class="col-md-6" mb-3>
                        <label class="form-label" for="contrato_pdv">Upload Contrato</label>
                        <input class="form-control" id="contrato_pdv" type="file">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="nome">Nome</label>
                        <input class="form-control" id="nome" name="nome" type="text" required="">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="business">Business</label>
                        <input class="form-control" id="business" name="business" type="text" required="">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="estab">Tipo Estabelecimento</label>
                        <select class="form-select" id="estab" name="estab" required="">
                            <option value=""></option>
                            <?php $__currentLoopData = $estabelecimento; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $estab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($estab->id); ?>"><?php echo e($estab->nome_estabelecimento); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="cnpj">Cnpj</label>
                        <input class="form-control" id="cnpj_ponto_venda" name="cnpj_ponto_venda" type="text" required="" oninput="mascararCNPJ(this)">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="Contribuinte">Contribuinte</label>
                        <input class="form-control" id="Contribuinte" name="Contribuinte" type="text">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="iestadual">Inscrição Estadual</label>
                        <input class="form-control" id="iestadual" name="iestadual" type="text">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="rg">RG</label>
                        <input class="form-control" id="rg" name="rg" type="text">
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="oemissor">Orgão Emissor</label>
                        <input class="form-control" id="oemissor" name="oemissor" type="text">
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
                        <input class="form-control" name="Cep" id="Cep" type="text" required="" onkeyup="MaskCep(this)">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="end">Endereço</label>
                        <input class="form-control" name="end" id="end" type="text" required="">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="num">Número</label>
                        <input class="form-control" id="num" name="num" type="text" required="">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="Bairro">Bairro</label>
                        <input class="form-control" id="Bairro" name="Bairro" type="text" required="">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="UF">UF</label>
                         <select class="form-select" id="UF" name="UF" onchange="selecionaUfCidPonto(this)">
                            <option value=""></option>
                            <?php $__currentLoopData = $estados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $uf): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($uf->cod_estados); ?>"><?php echo e($uf->nome); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>                      
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="Cidade">Cidade</label>
                        <select class="form-select" id="Cidade" name="Cidade">
                            <option value=""></option>
                            <?php $__currentLoopData = $cidades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cid): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($cid->cod_cidades); ?>"><?php echo e($cid->nome); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="ponto_ref">Ponto de Referência</label>
                        <input class="form-control" id="ponto_ref" name="ponto_ref" type="text">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="distrito">Distrito</label>
                        <input class="form-control" id="distrito" name="distrito" type="text">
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
                            <input class="form-control" id="nome_operador" name="nome_operador" type="text">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="nome_gerente">Nome Gerente</label>
                            <input class="form-control" id="nome_gerente" name="nome_gerente" type="text">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="nome_adm">Nome Administrador</label>
                            <input class="form-control" id="nome_adm" name="nome_adm" type="text">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label" for="adm_rua">Nome Administrador Rua</label>
                            <input class="form-control" id="adm_rua" name="adm_rua" type="text">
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
                            <input class="form-control" id="gerente_resp" name="gerente_resp" type="text">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="telefone">Telefone</label>
                            <input class="form-control" id="telefone" name="telefone" type="text">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="email">E-mail</label>
                            <input class="form-control" id="email" name="email" type="text">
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
                            <input class="form-control" id="com_pdv" name="com_pdv" type="text">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="com_ope">Operador</label>
                            <input class="form-control" id="com_ope" name="com_ope" type="text">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="gerente">Gerente</label>
                            <input class="form-control" id="gerente" name="gerente" type="text">
                        </div>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Terminais</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-5 mb-3">
                        <label class="col-form-label pt-0" for="n_terminal">N° Terminal/Gabinete</label>
                        <select class="form-select" id="n_terminal_0" name="n_terminal[]" required="" onchange="pegarDadosTerminal(this)">
                            <option value=""></option>
                            <?php $__currentLoopData = $terminal_novos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term_n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($term_n->id); ?>"><?php echo e($term_n->terminal); ?> - <?php echo e($term_n->gabinete); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div class="col-md-5 mb-3">
                        <label class="col-form-label pt-0" for="dispositivo">Dispositivo/Jogo</label>
                        <select class="form-select" id="dispositivo_0" name="dispositivo[]" required="" onchange="pegarDadosDisp(this)">
                            <option value=""></option>
                            <?php $__currentLoopData = $dispositivo; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $disp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($disp->id); ?>"><?php echo e($disp->dispositivo); ?> - <?php echo e($disp->jogo); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>

                    <div id="cart_fields"></div>
                    <div class="col-12">
                        <div class="input-group-btn">
                            <button class="btn btn-success" type="button" onclick="cart_fields1();">Adicioanar Item<span class="fa-solid fa-plus" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>
                    <div class="clear"></div>

                </div>
            </form>
            <div class="card-footer text-end">
                <button id="btn_cadastrar_ponto" onclick="cad_pontovenda(this);" class="btn btn-primary" type="submit">Salvar</button>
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
                '<?php $__currentLoopData = $terminal_novos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term_n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($term_n->id); ?>"><?php echo e($term_n->terminal); ?> - <?php echo e($term_n->gabinete); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>' +
                '</select>' +
                '</div>' +
                '<div class="col-md-5 mb-3">' +
                '<label class="col-form-label pt-0" for="dispositivo">Dispositivo/Jogo</label>' +
                '<select class="form-select" id="dispositivo_' + room + '" name="dispositivo[]" required="" onchange="pegarDadosDisp(this, ' + room + ')">' +
                '<option value=""></option>' +
                '<?php $__currentLoopData = $dispositivo; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $disp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($disp->id); ?>"><?php echo e($disp->dispositivo); ?> - <?php echo e($disp->jogo); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>' +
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
</script><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/cadastros/ponto_vendas/cad_ponto_venda.blade.php ENDPATH**/ ?>