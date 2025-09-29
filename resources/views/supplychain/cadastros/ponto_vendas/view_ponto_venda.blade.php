<div class="row">
            <div class="col-xxl-12 col-xl-12 box-col-12e">
                <div class="row">
           
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header card-no-border">
                                <div class="header-top">
                                    <h5>PDV: {{$pdvView->nome}} - {{$pdvView->tipo_pdv}} </h5>
                                    <div class="card-header-right-icon">                
                                        <a onclick="VoltarPonto();" class="btn button-light-primary">Voltar</a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-header card-no-border"  style="background-color: #f2672224; border-top-left-radius: 0px; border-top-right-radius: 0px;">
                                <div class="header-top">
                                    <h5>Dados Cadastrais:</h5>
                                    
                                </div>
                            </div>
                            <div class="teste card-body order-details-product pt-0" style="background-color: #f7941d4f;">
                                <div class=" table-responsive custom-scrollbar">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nome</th>
                                                <th scope="col">Business</th>
                                                <th scope="col">Tipo Estabelecimento</th>
                                                <th scope="col">Cnpj</th>
                                                <th scope="col">Contribuinte</th>
                                                <th scope="col">Inscrição Estadual</th>
                                                <th scope="col">Rg</th>
                                                <th scope="col">Orgão Emissor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{$pdvView->nome }}</td> 
                                                <td>{{$pdvView->business }}</td>
                                                <td>{{$pdvView->tp_estabelecimento }}</td>
                                                <td>{{$pdvView->cnpj }}</td>
                                                <td>{{$pdvView->contribuinte }}</td>
                                                <td>{{$pdvView->i_estadual }}</td>
                                                <td>{{$pdvView->rg }}</td>
                                                <td>{{$pdvView->orgao_emissor }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>                                
                            </div>
                            <div class="card-header card-no-border"  style="background-color: #f2672224; border-top-left-radius: 0px; border-top-right-radius: 0px;">
                                <div class="header-top">
                                    <h5>Endereço: </h5>
                                </div>
                            </div>
                            <div class="card-body order-details-product pt-0" style="background-color: #f7941d4f;"> 
                                <div class="table-responsive custom-scrollbar">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Cep</th>
                                                <th scope="col">Logradouro</th>
                                                <th scope="col">Número</th>
                                                <th scope="col">Bairro</th>
                                                <th scope="col">Uf</th>
                                                <th scope="col">Cidade</th>
                                                <th scope="col">Ponto Ref</th>
                                                <th scope="col">Distrito</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{$pdvView->cep }}</td> 
                                                <td>{{$pdvView->logradouro }}</td>
                                                <td>{{$pdvView->numero }}</td>
                                                <td>{{$pdvView->bairro }}</td>
                                                <td>{{$pdvView->uf }}</td>
                                                <td>{{$pdvView->cidade }}</td>
                                                <td>{{$pdvView->referencia }}</td>
                                                <td>{{$pdvView->distrito }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>                                
                            </div>
                            @if($pdvView->tipo_pdv == 'proprio')
                            <div class="card-header card-no-border"  style="background-color: #f2672224; border-top-left-radius: 0px; border-top-right-radius: 0px;">
                                <div class="header-top">
                                    <h5>Contato: </h5>
                                </div>
                            </div>
                            <div class="card-body order-details-product pt-0" style="background-color: #f7941d4f;">
                                <div class="table-responsive custom-scrollbar">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Gerente Responsável</th>
                                                <th scope="col">Telefone</th>
                                                <th scope="col">E-mail</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{$pdvView->gerente_resp }}</td> 
                                                <td>{{$pdvView->telefone }}</td>
                                                <td>{{$pdvView->email }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>                                
                            </div> 
                            @endif
                            @if( $pdvView->tipo_pdv == 'operadores' || $pdvView->tipo_pdv == 'parceiros' )
                            <div class="card-header card-no-border"  style="background-color: #f2672224; border-top-left-radius: 0px; border-top-right-radius: 0px;">
                                <div class="header-top">
                                    <h5>Gestão: </h5>
                                </div>
                            </div>
                            <div class="card-body order-details-product pt-0" style="background-color: #f7941d4f;">
                                <div class="table-responsive custom-scrollbar">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nome Operador</th>
                                                <th scope="col">Nome Gerente</th>
                                                <th scope="col">Nome Administrador</th>
                                                <th scope="col">Nome Administrador Rua</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{$pdvView->nome_operador }}</td> 
                                                <td>{{$pdvView->nome_gerente }}</td>
                                                <td>{{$pdvView->nome_adm }}</td>
                                                <td>{{$pdvView->nome_adm_rua }}</td>                                                
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>                                
                            </div>
                            <div class="card-header card-no-border" style="background-color: #f2672224; border-top-left-radius: 0px; border-top-right-radius: 0px;">
                                <div class="header-top">
                                    <h5>Comissão:</h5>
                                </div>
                            </div>
                            <div class="card-body order-details-product pt-0" style="background-color: #f7941d4f;">
                            
                                <div class="table-responsive custom-scrollbar">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th scope="col">PDV</th>
                                                <th scope="col">Operador</th>
                                                <th scope="col">Gerente</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>{{$pdvView->pdv }}</td> 
                                                <td>{{$pdvView->operador }}</td>
                                                <td>{{$pdvView->gerente }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>                                
                            </div>
                            @endif
                            <div class="card-header card-no-border" style="background-color: #f2672224; border-top-left-radius: 0px; border-top-right-radius: 0px;">
                                <div class="header-top">
                                    <h5>Terminais:</h5>
                                </div>
                            </div>
                            <div class="card-body order-details-product pt-0" style="background-color: #f7941d4f;">                            
                                <div class="table-responsive custom-scrollbar">
                                    <table class="table">
                                       <thead>
                                            <tr>
                                                <th>N° Terminal</th>
                                                <th>Gabinete</th>
                                                <th>Dispositivo</th>
                                                <th>Jogo</th>
                                        </thead>
                                        @foreach ($term_disp as $td )
                                        <tr id="removeTerminal_{{$td->idterm}}">
                                            <td>{{ $td->terminal }}</td>
                                            <td>{{ $td->gabinete }}</td>
                                            <td>{{ $td->dispositivo }}</td>
                                            <td>{{ $td->jogo }}</td>                                            
                                        </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
           
        </div>

@section('scripts')
<script>

</script>
@endsection