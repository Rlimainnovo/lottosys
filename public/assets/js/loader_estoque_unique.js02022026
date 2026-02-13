// public/assets/js/loader_estoque_unique.js
/* global $, window, document, Swal */
;(function ($, window, document) {
    "use strict";

    const R = (window.SC_ROUTES && window.SC_ROUTES.estoqueUnique) || {};
    if (!R || !R.create) {
        console.warn('[estoqueUnique] SC_ROUTES.estoqueUnique.create não definido.');
        return;
    }

    console.log('[estoqueUnique] Config estoqueUnique:', R);

    const TAB_ID    = 'lanc-idunico-tab';
    const PANE_ID   = '#lanc_idunico';
    const TARGET_ID = '#retorno_lanc_idunico';

    let alreadyLoaded = false;

    // ==========================
    // Helpers globais
    // ==========================
    function resolveTpl(tpl, id) {
        if (!tpl || !id) return null;
        return tpl.replace('__ID__', id);
    }

    function extrairLista(resp, key) {
        if (!resp) return [];
        if (Array.isArray(resp)) return resp;
        if (key && Array.isArray(resp[key])) return resp[key];
        if (key && resp[key] && typeof resp[key] === 'object') {
            return Object.values(resp[key]);
        }
        if (Array.isArray(resp.data)) return resp.data;
        if (resp.data && typeof resp.data === 'object') {
            return Object.values(resp.data);
        }
        return [];
    }

    // ==========================
    // Helpers de UI
    // ==========================
    function renderLoading() {
        const $target = $(TARGET_ID);
        if (!$target.length) return;

        $target.html(
            '<div class="d-flex flex-column align-items-center justify-content-center p-4">' +
                '<div class="spinner-border text-primary mb-2" role="status">' +
                    '<span class="visually-hidden">Carregando...</span>' +
                '</div>' +
                '<div class="small text-muted">Carregando lançamento com ID único...</div>' +
            '</div>'
        );
    }

    function renderError() {
        const $target = $(TARGET_ID);
        if (!$target.length) return;

        $target.html(
            '<div class="alert alert-danger m-3 mb-0">' +
                'Não foi possível carregar a tela de Lançamento com ID Único. ' +
                'Tente novamente ou atualize a página.' +
            '</div>'
        );
    }

    // ==========================
    // Inicialização do formulário
    // ==========================
    function initUniqueForm($ctx) {
        if (!$ctx || !$ctx.length) return;

        const form      = $ctx.find('#frm-unique')[0];
        const qtdInp    = $ctx.find('#qtd')[0];
        const contEl    = $ctx.find('#noteiros-container')[0];

        const depSel    = $ctx.find('#unique_deposito_id');
        const galpSel   = $ctx.find('#unique_galpao_id');
        const localSel  = $ctx.find('#unique_local_id');

        console.log('[estoqueUnique] initUniqueForm selects:', {
            hasForm: !!form,
            hasQtd: !!qtdInp,
            dep: depSel.length,
            galp: galpSel.length,
            local: localSel.length
        });

        if (!form || !qtdInp || !contEl) {
            console.warn('[estoqueUnique] Elementos do formulário não encontrados.');
            return;
        }

        // Select2 produto
        if ($.fn.select2) {
            try {
                $ctx.find('.select2').select2({
                    theme: 'bootstrap-5',
                    width: '100%'
                });
            } catch (e) {
                console.warn('[estoqueUnique] Erro ao inicializar Select2:', e);
            }
        }

        // ========== Cascata Depósito -> Galpão -> Local ==========
        (function initEnderecoCascade() {
            if (!depSel.length || !galpSel.length || !localSel.length) {
                console.warn('[estoqueUnique] selects não encontrados para cascata', {
                    dep: depSel.length,
                    galp: galpSel.length,
                    local: localSel.length
                });
                return;
            }

            const galpoesTpl = R.galpoesPorDepositoTplUniqe || null;
            const locaisTpl  = R.locaisPorGalpaoTplUnique   || null;

            console.log('[estoqueUnique] rotas da cascata:', { galpoesTpl, locaisTpl });

            function resetSelect($el, placeholder, disable) {
                $el.empty().append($('<option>', {
                    value: '',
                    text: placeholder || 'Selecione...'
                }));
                $el.prop('disabled', !!disable);
                $el.trigger('change');
            }

            function carregarGalpoes(depositoId) {
                if (!galpoesTpl) {
                    console.error('[estoqueUnique] galpoesTpl vazio, não vou chamar AJAX.');
                    return;
                }

                resetSelect(galpSel, 'Selecione o galpão...', true);
                resetSelect(localSel, 'Selecione o galpão primeiro...', true);

                if (!depositoId) return;

                const url = resolveTpl(galpoesTpl, depositoId);
                console.log('[estoqueUnique] GET galpões URL:', url);
                if (!url) return;

                $.getJSON(url)
                    .done(function (resp) {
                        console.log('[estoqueUnique] galpoes resp:', resp);

                        const galpoes = extrairLista(resp, 'galpoes');

                        resetSelect(galpSel, 'Selecione o galpão...', false);

                        galpoes.forEach(function (g) {
                            const label = g.nome || g.descricao || ('Galpão #' + g.id);
                            galpSel.append(
                                $('<option>', {
                                    value: g.id,
                                    text: label
                                })
                            );
                        });

                        // regra visual depósito 4 -> galpão 9
                        const depAtual = depSel.val();
                        if (depAtual === '4') {
                            const opt9 = galpSel.find('option[value="9"]');
                            if (opt9.length) {
                                galpSel.val('9').trigger('change');
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'info',
                                        title: 'Endereçamento automático',
                                        text: 'No depósito 4, as entradas são feitas somente no galpão 9. O galpão foi ajustado automaticamente.',
                                        timer: 2500,
                                        showConfirmButton: false
                                    });
                                }
                            }
                        } else {
                            galpSel.trigger('change');
                        }
                    })
                    .fail(function (xhr) {
                        console.error('[estoqueUnique] Erro ao buscar galpões:', xhr);
                        resetSelect(galpSel, 'Erro ao carregar galpões', true);
                    });
            }

            function carregarLocais(galpaoId) {
                if (!locaisTpl) {
                    console.error('[estoqueUnique] locaisTpl vazio, não vou chamar AJAX.');
                    return;
                }

                resetSelect(localSel, 'Selecione o local...', true);

                if (!galpaoId) return;

                const url = resolveTpl(locaisTpl, galpaoId);
                console.log('[estoqueUnique] GET locais URL:', url);
                if (!url) return;

                $.getJSON(url)
                    .done(function (resp) {
                        console.log('[estoqueUnique] locais resp:', resp);

                        const locais = extrairLista(resp, 'locais');

                        resetSelect(localSel, 'Selecione o local...', false);

                        locais.forEach(function (l) {
                            const nome  = l.local || l.nome || l.descricao || ('Local #' + l.id);
                            const rua   = l.rua || '';
                            const label = rua ? (nome + ' - ' + rua) : nome;

                            localSel.append(
                                $('<option>', {
                                    value: l.id,
                                    text: label
                                })
                            );
                        });

                        localSel.trigger('change');
                    })
                    .fail(function (xhr) {
                        console.error('[estoqueUnique] Erro ao buscar locais:', xhr);
                        resetSelect(localSel, 'Erro ao carregar locais', true);
                    });
            }

            resetSelect(galpSel, 'Selecione o galpão...', true);
            resetSelect(localSel, 'Selecione o galpão primeiro...', true);

            depSel.on('change', function () {
                const depositoId = $(this).val();
                console.log('[estoqueUnique] change deposito_id =>', depositoId);

                if (depositoId === '7') {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Depósito não permitido',
                            text: 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.'
                        });
                    }
                    depSel.val('').trigger('change');
                    resetSelect(galpSel, 'Selecione o galpão...', true);
                    resetSelect(localSel, 'Selecione o galpão primeiro...', true);
                    return;
                }

                carregarGalpoes(depositoId);
            });

            galpSel.on('change', function () {
                const galpaoId = $(this).val();
                console.log('[estoqueUnique] change galpao_id =>', galpaoId);

                const depAtual = depSel.val();

                if (depAtual === '4' && galpaoId && galpaoId !== '9') {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Galpão inválido',
                            text: 'No depósito 4, as entradas são permitidas apenas no galpão 9.'
                        });
                    }
                    const opt9 = galpSel.find('option[value="9"]');
                    if (opt9.length) {
                        galpSel.val('9').trigger('change');
                    } else {
                        galpSel.val('').trigger('change');
                    }
                    return;
                }

                carregarLocais(galpaoId);
            });

            if (depSel.val()) {
                console.log('[estoqueUnique] depósito já selecionado ao carregar, disparando change');
                depSel.trigger('change');
            }
        })();

        // ========== IDs únicos (noteiros) ==========
        function renderNoteiros() {
            let qtd = parseInt(qtdInp.value || '0', 10);

            if (isNaN(qtd) || qtd <= 0) {
                contEl.innerHTML =
                    '<div class="text-muted small">Informe a quantidade para gerar os campos de IDs.</div>';
                return;
            }

            contEl.innerHTML = '';

            for (let i = 0; i < qtd; i++) {
                const row = document.createElement('div');
                row.className = 'row g-2 align-items-center';

                row.innerHTML = `
                    <div class="col-auto noteiro-index">
                        ${i + 1}.
                    </div>
                    <div class="col">
                        <input type="text"
                               name="noteiros[]"
                               class="form-control form-control-sm"
                               placeholder="ID único / noteiro / serial"
                               required>
                    </div>
                `;

                contEl.appendChild(row);
            }
        }

        qtdInp.addEventListener('change', renderNoteiros);
        qtdInp.addEventListener('input', renderNoteiros);
        renderNoteiros();

        // ========== SUBMIT VIA AJAX + SWEETALERT ==========
        $(form).on('submit', function (e) {
            e.preventDefault();

            const $form = $(this);
            const $btn  = $ctx.find('#btn-unique');

            const depVal   = (depSel.val()   || '').trim();
            const galpVal  = (galpSel.val()  || '').trim();
            const localVal = (localSel.val() || '').trim();

            if (!depVal) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Endereço incompleto',
                        text: 'Selecione o depósito para o lançamento.'
                    });
                }
                depSel.trigger('focus');
                return;
            }

            if (depVal === '7') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Depósito não permitido',
                        text: 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.'
                    });
                }
                depSel.val('').trigger('change');
                return;
            }

            if (!galpVal) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Endereço incompleto',
                        text: 'Selecione o galpão para o lançamento.'
                    });
                }
                galpSel.trigger('focus');
                return;
            }

            if (depVal === '4' && galpVal !== '9') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Galpão inválido',
                        text: 'No depósito 4, as entradas são permitidas apenas no galpão 9.'
                    });
                }
                return;
            }

            if (!localVal) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Endereço incompleto',
                        text: 'Selecione o local de estoque para o lançamento.'
                    });
                }
                localSel.trigger('focus');
                return;
            }

            $btn.prop('disabled', true).text('Salvando...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                dataType: 'json',
                headers: {
                    // garante que o Laravel use $request->expectsJson()
                    'Accept': 'application/json'
                }
            })
                .done(function (resp) {
                    console.log('[estoqueUnique] resposta store:', resp);

                    if (resp && resp.ok) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Lançamento salvo',
                                text: resp.message || 'Lançamento realizado com sucesso.',
                                timer: 2500,
                                showConfirmButton: false
                            });
                        }

                        // limpa formulário para nova entrada
                        form.reset();

                        // produto (Select2)
                        $ctx.find('#produto_id').val('').trigger('change');

                        // depósito / galpão / local
                        depSel.val('').trigger('change');
                        galpSel.empty().append($('<option>', {
                            value: '',
                            text: 'Selecione o depósito primeiro...'
                        })).prop('disabled', true).trigger('change');

                        localSel.empty().append($('<option>', {
                            value: '',
                            text: 'Selecione o galpão primeiro...'
                        })).prop('disabled', true).trigger('change');

                        // quantidade padrão
                        qtdInp.value = 1;
                        renderNoteiros();
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Atenção',
                                text: (resp && resp.message) || 'Não foi possível salvar o lançamento.'
                            });
                        }
                    }
                })
                .fail(function (xhr) {
                    console.error('[estoqueUnique] erro no store AJAX:', xhr);

                    let msg = 'Erro ao salvar o lançamento.';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        const list = [];
                        Object.keys(errors).forEach(function (k) {
                            errors[k].forEach(function (e) {
                                list.push(e);
                            });
                        });
                        if (list.length) {
                            msg = list.join('\n');
                        }
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erro',
                            text: msg
                        });
                    }
                })
                .always(function () {
                    $btn.prop('disabled', false).text('Salvar lançamento');
                });
        });
    }

    // ==========================
    // Carregar tela via AJAX
    // ==========================
    function loadUniqueScreen() {
        if (alreadyLoaded) return;

        const $target = $(TARGET_ID);
        if (!$target.length) {
            console.warn('[estoqueUnique] TARGET_ID não encontrado:', TARGET_ID);
            return;
        }

        alreadyLoaded = true;
        renderLoading();

        $.get(R.create)
            .done(function (html) {
                $target.html(html);
                initUniqueForm($target);
            })
            .fail(function () {
                alreadyLoaded = false;
                renderError();
            });
    }

    $(document).on('shown.bs.tab', 'a[data-bs-toggle="pill"]', function () {
        if (this.id === TAB_ID) {
            loadUniqueScreen();
        }
    });

    $(function () {
        const $tab  = $('#' + TAB_ID);
        const $pane = $(PANE_ID);

        if ($tab.hasClass('active') || $pane.hasClass('show')) {
            loadUniqueScreen();
        }
    });

})(jQuery, window, document);
