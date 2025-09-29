$(function () {
    "use strict";

    $(document).ready(function () {

        $("#painel-producao-tab").click(function () {

            alert('aqui');

            $("#retorno_painel_producao").load('painelprod_index');

        });

    });

});