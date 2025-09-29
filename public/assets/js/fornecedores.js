/* global $, window, document, Swal */

;(function () {
  "use strict";

  // -------------------- Rotas / Seletores --------------------
  const SC = window.SC_ROUTES || {};
  const RF = (SC.fornecedores || {}); // rotas vindas do Blade
  const ROUTES = {
    index:   RF.index   || null,
    create:  RF.create  || null,
    editTpl: RF.editTpl || null,
    store:   RF.store   || null,
    update:  RF.update  || null,     // opcional (no index pode vir null)
    ufCidade: RF.ufCidade || null,
    toggle:  RF.toggle  || null      // se existir rota de alternar status
  };

  const TAB_SEL = "#fornecedores-pill-tab";
  const TARGET = "#retorno_fornecedores";
  const TABLE_FORN_SEL = "#fornecedores";

  // -------------------- DataTable --------------------
  let fornTable = null;

  function hasDT() { return !!($.fn && $.fn.DataTable); }
  function hasButtons() { return hasDT() && $.fn.DataTable.Buttons; }

  // ignora colunas com .no-export
  function computeExportColumns($table) {
    const idx = [];
    $table.find("thead th").each(function (i) {
      if (!$(this).hasClass("no-export")) idx.push(i);
    });
    return idx;
  }

  // tenta localizar a coluna de ações ou cai na última
  function getActionsIndex($table) {
    const idx = $table.find("thead th.no-export").index();
    if (idx >= 0) return idx;
    const total = $table.find("thead th").length;
    return total ? total - 1 : -1;
  }

  function mountFornecedoresDataTable() {
    if (!hasDT()) return;
    const $t = $(TABLE_FORN_SEL);
    if (!$t.length) return;

    if ($.fn.DataTable.isDataTable(TABLE_FORN_SEL)) {
      fornTable = $t.DataTable();
      return;
    }

    const exportCols = computeExportColumns($t);
    const actionsIdx = getActionsIndex($t);

    const columnDefs = [
      { targets: "_all", className: "text-start" },
      { targets: 0, width: 64 },                         // Código (um pouco menor)
      { targets: 1, width: 220, className: "wrap-col" }, // Fornecedor
      { targets: 2, width: 140, className: "text-nowrap" }, // CNPJ/CPF
      { targets: 3, width: 120, className: "text-nowrap" }, // Celular
      { targets: 4, width: 180 },                        // Cidade/UF
      { targets: 5, width: 84 },                         // Status
    ];
    if (actionsIdx >= 0) {
      columnDefs.push({ targets: actionsIdx, orderable: false, className: "text-start text-nowrap td-actions", width: 108 });
    }

    const dtOpts = {
      columnDefs,
      order: [[0, "desc"]],
      scrollCollapse: true,
      searching: true,
      pageLength: 30,
      responsive: false,
      lengthMenu: [10, 15, 20, 25, 30, 50, 100],
      autoWidth: false,
      language: {
        sEmptyTable: "Nenhum registro encontrado",
        sInfo: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
        sInfoEmpty: "Mostrando 0 até 0 de 0 registros",
        sInfoFiltered: "(Filtrados de _MAX_ registros)",
        sLengthMenu: "_MENU_ por página",
        sLoadingRecords: "Carregando...",
        sProcessing: "Processando...",
        sZeroRecords: "Nenhum registro encontrado",
        sSearch: "",
        searchPlaceholder: "Pesquisar fornecedores...",
        oPaginate: { sNext: "Próximo", sPrevious: "Anterior", sFirst: "Primeiro", sLast: "Último" },
        oAria: { sSortAscending: ": Ordenar de forma ascendente", sSortDescending: ": Ordenar de forma descendente" }
      }
    };

    if (hasButtons()) {
      dtOpts.layout = {
        topStart: {
          buttons: [
            { extend: "csv", className: "btn btn-outline-primary", title: "Relatorio Fornecedores", exportOptions: { columns: exportCols } },
            { extend: "excel", className: "btn btn-outline-primary", title: "Relatorio Fornecedores", exportOptions: { columns: exportCols } }
          ]
        },
        topEnd: { search: { placeholder: "Pesquisar fornecedores..." } }
      };
    } else {
      dtOpts.layout = { topEnd: { search: { placeholder: "Pesquisar fornecedores..." } } };
    }

    fornTable = $t.DataTable(dtOpts);
  }

  function destroyFornecedoresDataTable() {
    if (hasDT() && $.fn.DataTable.isDataTable(TABLE_FORN_SEL)) {
      $(TABLE_FORN_SEL).DataTable().destroy();
    }
  }

  // -------------------- Helpers UI --------------------
  function showLoading(target = TARGET) {
    $(target).html('<div class="p-4 text-center text-muted">Carregando...</div>');
  }

  function lockBtn(btn, locked) {
    if (!btn) return;
    const $b = $(btn);
    if (locked) {
      $b.prop("disabled", true).data("txt", $b.text()).text("Salvando...");
    } else {
      $b.prop("disabled", false).text($b.data("txt") || "Salvar");
    }
  }

  function renderValidationErrors(xhr, formSel) {
    try {
      const json = xhr.responseJSON;
      if (!json || !json.errors) return false;

      let html = '<div class="alert alert-danger"><ul class="mb-0">';
      Object.keys(json.errors).forEach((k) => {
        (json.errors[k] || []).forEach(msg => { html += `<li>${msg}</li>`; });
      });
      html += '</ul></div>';

      $(formSel).find('.alert.alert-danger').remove();
      $(formSel).prepend(html);
      return true;
    } catch (_) {
      return false;
    }
  }

  // -------------------- PF/PJ visibilidade --------------------
  function initTipoPessoaVisibility() {
    const v = $('#validationTipo_pessoa').val();
    if (v) { ModuloTp_Pessoa(v); } else { $('#div_cpf, #div_cnpj').hide(); }
  }

  function ensureUpdateRouteFromForm() {
    // 1) se Blade já passou update direto
    if (ROUTES.update) return;

    // 2) se existir template de edição, derivar removendo /edit
    if (ROUTES.editTpl) {
      const id = $('#formeditfornecedores input[name="id"]').val();
      if (!id) return;
      let url = ROUTES.editTpl.replace('__ID__', id);
      url = url.replace(/\/edit\/?$/, '');
      ROUTES.update = url; // cache local
      return;
    }

    // 3) fallback: usar action do form se existir
    const $form = $('#formeditfornecedores');
    if ($form.length && $form.attr('action')) {
      ROUTES.update = $form.attr('action');
    }
  }

  function hydrateUfCidadeOnEdit() {
    const ufVal = $('#validationUF').val();
    const $cid = $('#validationCid');
    const currentCity = $cid.val();

    if (ufVal) {
      selecionaUfCid(function () {
        if (currentCity) $cid.val(currentCity).trigger('change');
      });
    }
  }

  // -------------------- Navegação / carregamento --------------------
  $(document).on("click", TAB_SEL, function () {
    if (!ROUTES.index) {
      console.error("SC_ROUTES.fornecedores.index não definido.");
      return;
    }
    showLoading();
    $(TARGET).load(ROUTES.index, function (_resp, status, xhr) {
      if (status === "error") {
        $(TARGET).html('<div class="alert alert-danger">Erro ao carregar fornecedores.</div>');
        console.error(xhr?.status, xhr?.statusText);
      } else {
        mountFornecedoresDataTable();
      }
    });
  });

  $(document).ready(function () {
    const paneActive = document.querySelector("#fornecedores-pill.show.active");
    if (paneActive && ROUTES.index) {
      showLoading();
      $(TARGET).load(ROUTES.index, function () {
        mountFornecedoresDataTable();
      });
    }
    // aplica máscaras iniciais se o form veio direto pelo Blade (edição)
    applyInitialDocMasks();
    applyInitialPhoneMasks();
  });

  // Ver/Editar
  $(document).on("click", ".link-editar-forn", function (e) {
    e.preventDefault();
    const id = $(this).data("id");
    if (!id || !ROUTES.editTpl) return;

    destroyFornecedoresDataTable();

    const url = ROUTES.editTpl.replace("__ID__", id);
    showLoading();
    $(TARGET).load(url, function (_response, status, xhr) {
      if (status === "error") {
        Swal.fire("Erro", "Erro ao carregar a edição: " + xhr.status + " " + xhr.statusText, "error");
      } else {
        $("#textoTituloView").text("Visualizar Fornecedor");
        initTipoPessoaVisibility();
        hydrateUfCidadeOnEdit();
        ensureUpdateRouteFromForm();

        // formata docs e telefones que vierem do backend
        applyInitialDocMasks();
        applyInitialPhoneMasks();

        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });

  // Criar (mantive teu nome original e criei um alias correto)
  window.CadFonnecedores = function () {
    if (!ROUTES.create) return;
    destroyFornecedoresDataTable();
    showLoading();
    $(TARGET).load(ROUTES.create, function (_resp, status, xhr) {
      if (status === "error") {
        $(TARGET).html('<div class="alert alert-danger">Erro ao abrir cadastro.</div>');
        console.error(xhr?.status, xhr?.statusText);
      } else {
        initTipoPessoaVisibility();
        applyInitialDocMasks();
        applyInitialPhoneMasks();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  };
  window.CadFornecedores = window.CadFonnecedores; // alias

  // Toggle status (se a rota existir)
  $(document).on("change", ".forncheckbox", function () {
    const marcado = this.checked;
    const status = marcado ? 1 : 2;
    const id = $(this).data("id");
    if (!id) return;

    Swal.fire({
      title: "Você tem certeza?",
      text: "Este fornecedor ficará " + (marcado ? "Ativo" : "Inativo"),
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#16C7F9",
      cancelButtonColor: "#FC4438",
      confirmButtonText: "Sim, confirmar",
    }).then((res) => {
      if (!res.isConfirmed) {
        this.checked = !marcado;
        return;
      }

      if (!ROUTES.toggle) {
        Swal.fire("Erro", "Rota de status não configurada.", "error");
        this.checked = !marcado;
        return;
      }

      $.ajax({
        type: "GET",
        url: ROUTES.toggle,
        data: { id, status },
        success: () => {
          Swal.fire({ title: "Sucesso!", icon: "success", timer: 900, showConfirmButton: false })
            .then(() => VoltarForn());
        },
        error: () => {
          Swal.fire("Erro!", "Ocorreu um erro ao salvar os dados.", "error");
          this.checked = !marcado;
        }
      });
    });
  });

  // Voltar para a lista
  window.VoltarForn = function () {
    if (!ROUTES.index) return;
    showLoading();
    $(TARGET).load(ROUTES.index, function (_resp, status, xhr) {
      if (status === "error") {
        $(TARGET).html('<div class="alert alert-danger">Erro ao recarregar lista.</div>');
        console.error(xhr?.status, xhr?.statusText);
      } else {
        mountFornecedoresDataTable();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  };

  // Salvar (Create/Update)
  window.salvarFornecedor = function (btn) {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    const $form = $('#formeditfornecedores').length ? $('#formeditfornecedores') : $('#fornecedores_form');
    if (!$form.length) return;
    if (!$form[0].checkValidity()) {
      $form.addClass('was-validated');
      return;
    }

    Swal.fire({
      title: "Tem certeza?",
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Salvar!",
    }).then((result) => {
      if (!result.isConfirmed) return;

      let url = null;
      if ($form.attr('id') === 'formeditfornecedores') {
        ensureUpdateRouteFromForm();
        url = ROUTES.update;
      } else {
        url = ROUTES.store;
      }

      if (!url) {
        Swal.fire("Erro", "Rota não configurada.", "error");
        return;
      }

      // normaliza telefones (somente dígitos) antes de enviar
      ['#validationTel', '#validationCel', '#validationCelAd'].forEach(sel => {
        const $f = $(sel);
        if ($f.length) $f.val(window.normalizePhoneDigits($f.val()));
      });

      // normaliza CPF/CNPJ (somente dígitos) antes de enviar
      const $cpf = $('#validationCPF');
      const $cnpj = $('#validationCNPJ');
      if ($cpf.length) $cpf.val(onlyDigitsDoc($cpf.val()));
      if ($cnpj.length) $cnpj.val(onlyDigitsDoc($cnpj.val()));

      const formData = new FormData($form[0]);
      lockBtn(btn, true);

      $.ajax({
        type: "POST", // no update, usar _method=PUT/patch via form
        url,
        headers: { 'X-CSRF-TOKEN': csrfToken },
        data: formData,
        processData: false,
        contentType: false,
        success: function () {
          Swal.fire({
            title: "Sucesso!",
            text: "Fornecedor salvo com sucesso!",
            icon: "success",
            timer: 1000,
            showConfirmButton: false
          }).then(() => VoltarForn());
        },
        error: function (xhr) {
          const sel = '#' + $form.attr('id');
          if (xhr.status === 422 && renderValidationErrors(xhr, sel)) return;
          const msg = xhr?.responseJSON?.message || "Ocorreu um erro ao salvar os dados.";
          Swal.fire("Erro!", msg, "error");
        },
        complete: function () {
          lockBtn(btn, false);
        }
      });
    });
  };

  // Habilitar campos no modo edição (opcional)
  window.AcessarEditForn = function () {
    const toReadonlyFalse = [
      "#validationNome", "#validationFantasia", "#validationCPF", "#validationCNPJ",
      "#validationIE", "#validationRG", "#validationOE", "#validationCep", "#validationEnd",
      "#validationNum", "#validationBairro", "#validationCompl", "#validationdistrito",
      "#validationInfoC", "#validationTel", "#validationCel", "#validationEmail",
      "#validationNomeAd", "#validationEmailAd", "#validationCelAd", "#validationObs"
    ];
    const toDisabledFalse = ["#validationTipo_pessoa", "#validationContribuinte", "#validationUF", "#validationCid"];

    toReadonlyFalse.forEach(sel => $(sel).prop('readonly', false));
    toDisabledFalse.forEach(sel => $(sel).prop('disabled', false));

    $("#textoTituloView").remove();
    $("#textoTituloEdit").text('Editar Fornecedor');

    const btnAlterar = document.getElementById('btn_alterar');
    if (btnAlterar) btnAlterar.style.display = 'none';
  };

  // -------------------- ViaCEP / UF-Cidade --------------------
  let cepTimer = null;
  window.MaskCepForn = function (el) {
    const $cepInput = el ? $(el) : $('#validationCep');
    if (!$cepInput.length) return;

    clearTimeout(cepTimer);
    cepTimer = setTimeout(() => {
      const cep = ($cepInput.val() || '').replace(/\D/g, '');
      if (cep.length !== 8) return;

      $.getJSON('https://viacep.com.br/ws/' + cep + '/json/', function (data) {
        if (data && !data.erro) {
          $cepInput.val(cep.slice(0, 5) + '-' + cep.slice(5));
          $('#validationEnd').val(data.logradouro || '');
          $('#validationBairro').val(data.bairro || '');

          const valueUF = $('#validationUF option').filter(function () {
            return $(this).text().trim().startsWith((data.uf || '').toUpperCase());
          }).val();

          if (valueUF) {
            $('#validationUF').val(valueUF);
            selecionaUfCid(function () {
              const cidSelect = $('#validationCid');
              const localidade = (data.localidade || '').trim().toLowerCase();
              cidSelect.find('option').filter(function () {
                return $(this).text().trim().toLowerCase() === localidade;
              }).prop('selected', true);
              cidSelect.trigger('change');
            });
          } else {
            console.warn('UF não encontrada:', data.uf);
          }

          $('#validationNum').focus();
        } else {
          if (typeof msnAlert === 'function') {
            msnAlert('CEP não encontrado', 'warning');
          } else {
            Swal.fire("Atenção", "CEP não encontrado.", "warning");
          }
        }
      });
    }, 250);
  };

  // -------------------- CPF/CNPJ: formatação com caret --------------------
  function onlyDigitsDoc(v) { return (v || "").replace(/\D+/g, ""); }

  function fmtCPF(d) {
    d = (d || "").slice(0, 11);
    return d
      .replace(/^(\d{3})(\d)/, "$1.$2")
      .replace(/^(\d{3})\.(\d{3})(\d)/, "$1.$2.$3")
      .replace(/\.(\d{3})(\d)/, ".$1-$2");
  }

  function fmtCNPJ(d) {
    d = (d || "").slice(0, 14);
    return d
      .replace(/^(\d{2})(\d)/, "$1.$2")
      .replace(/^(\d{2})\.(\d{3})(\d)/, "$1.$2.$3")
      .replace(/\.(\d{3})(\d)/, ".$1/$2")
      .replace(/(\d{4})(\d)/, "$1-$2");
  }

  function applyMaskWithCaret(input, formatter) {
    const start = input.selectionStart ?? input.value.length;
    const before = input.value;
    const digits = onlyDigitsDoc(before);
    const masked = formatter(digits);
    input.value = masked;
    const delta = masked.length - before.length;
    const pos = Math.max(0, start + delta);
    try { input.setSelectionRange(pos, pos); } catch (e) { }
  }

  $(document)
    .on("input", "#validationCPF", e => applyMaskWithCaret(e.target, fmtCPF))
    .on("paste", "#validationCPF", e => { e.preventDefault(); e.target.value = fmtCPF(onlyDigitsDoc(e.clipboardData.getData("text"))); })
    .on("blur", "#validationCPF", e => e.target.value = fmtCPF(onlyDigitsDoc(e.target.value)))

    .on("input", "#validationCNPJ", e => applyMaskWithCaret(e.target, fmtCNPJ))
    .on("paste", "#validationCNPJ", e => { e.preventDefault(); e.target.value = fmtCNPJ(onlyDigitsDoc(e.clipboardData.getData("text"))); })
    .on("blur", "#validationCNPJ", e => e.target.value = fmtCNPJ(onlyDigitsDoc(e.target.value)));

  function applyInitialDocMasks() {
    const $cpf = $("#validationCPF");
    const $cnpj = $("#validationCNPJ");
    if ($cpf.length && $cpf.val()) $cpf.val(fmtCPF(onlyDigitsDoc($cpf.val())));
    if ($cnpj.length && $cnpj.val()) $cnpj.val(fmtCNPJ(onlyDigitsDoc($cnpj.val())));
  }

  // -------------------- Helpers de required/labels --------------------
  function setRequired($el, on) {
    $el.prop('required', !!on);
    if (!on) {
      $el.removeClass('is-invalid');
      $el.siblings('.invalid-feedback.dynamic').remove();
    }
  }
  function setReqMark($label, on) {
    if (!$label.length) return;
    $label.find('.req').remove();
    if (on) $label.append('<span class="req">*</span>');
  }

  // -------------------- Alterna PF/PJ --------------------
  // id: '1' = PF (CPF obrigatório); '2' = PJ (CNPJ obrigatório)
  window.ModuloTp_Pessoa = function (id) {
    const $cpf = $('#validationCPF');
    const $cnpj = $('#validationCNPJ');
    const $divCPF = $('#div_cpf');
    const $divCNPJ = $('#div_cnpj');

    const $lblCPF = $('label[for="validationCPF"]');
    const $lblCNPJ = $('label[for="validationCNPJ"]');

    if (id == '1') {
      $divCPF.show();
      $divCNPJ.hide();

      $cpf.attr({ maxlength: 14, placeholder: "___.___.___-__" });
      $cnpj.val("");

      setRequired($cpf, true);
      setRequired($cnpj, false);

      setReqMark($lblCPF, true);
      setReqMark($lblCNPJ, false);

      if ($cpf.val()) $cpf.val(fmtCPF(onlyDigitsDoc($cpf.val())));

    } else if (id == '2') {
      $divCPF.hide();
      $divCNPJ.show();

      $cnpj.attr({ maxlength: 18, placeholder: "__.___.___/____-__" });
      $cpf.val("");

      setRequired($cpf, false);
      setRequired($cnpj, true);

      setReqMark($lblCPF, false);
      setReqMark($lblCNPJ, true);

      if ($cnpj.val()) $cnpj.val(fmtCNPJ(onlyDigitsDoc($cnpj.val())));

    } else {
      $divCPF.hide();
      $divCNPJ.hide();

      setRequired($cpf, false);
      setRequired($cnpj, false);

      setReqMark($lblCPF, false);
      setReqMark($lblCNPJ, false);
    }
  };

  // -------------------- Uppercase mantendo caret --------------------
  window.handleInput = function (e) {
    var ss = e.target.selectionStart;
    var se = e.target.selectionEnd;
    e.target.value = (e.target.value || "").toUpperCase();
    e.target.selectionStart = ss;
    e.target.selectionEnd = se;
  };

  // ==================== Telefones (BR) ====================
  (function () {
    function onlyDigits(v) { return (v || "").replace(/\D+/g, ""); }

    function formatPhoneBR(d) {
      if (!d) return "";
      d = d.slice(0, 11);
      if (d.length > 10) {
        return d.replace(/^(\d{0,2})(\d{0,5})(\d{0,4}).*/, function (_m, a, b, c) {
          let out = "";
          if (a) out += "(" + a + (a.length === 2 ? ")" : "");
          if (b) out += (a ? " " : "") + b;
          if (c) out += "-" + c;
          return out;
        });
      }
      if (d.length > 6) {
        return d.replace(/^(\d{0,2})(\d{0,4})(\d{0,4}).*/, function (_m, a, b, c) {
          let out = "";
          if (a) out += "(" + a + (a.length === 2 ? ")" : "");
          if (b) out += (a ? " " : "") + b;
          if (c) out += "-" + c;
          return out;
        });
      }
      if (d.length > 2) return d.replace(/^(\d{0,2})(\d+)/, "($1) $2");
      return d.replace(/^(\d{0,2})/, "($1");
    }

    function applyMaskKeepCaret(input) {
      const start = input.selectionStart ?? input.value.length;
      const before = input.value;
      const digits = onlyDigits(before);
      const masked = formatPhoneBR(digits);
      input.value = masked;
      const delta = masked.length - before.length;
      const newPos = Math.max(0, start + delta);
      try { input.setSelectionRange(newPos, newPos); } catch (e) { }
    }

    function isValidPhoneBR(v) {
      const d = onlyDigits(v);
      return d.length === 10 || d.length === 11;
    }

    function markPhoneValidity(el, ok) {
      const $el = $(el);
      if (ok) {
        $el.removeClass("is-invalid");
        $el.siblings(".invalid-feedback.dynamic-phone").remove();
      } else {
        if (!$el.hasClass("is-invalid")) $el.addClass("is-invalid");
        if (!$el.siblings(".invalid-feedback.dynamic-phone").length) {
          $el.after('<div class="invalid-feedback dynamic-phone">Informe um telefone válido (DD + número).</div>');
        }
      }
    }

    function onPhoneInput(e) { applyMaskKeepCaret(e.target); }
    function onPhonePaste(e) {
      e.preventDefault();
      const text = (e.clipboardData || window.clipboardData).getData("text");
      const digits = (text || "").replace(/\D+/g, "");
      e.target.value = formatPhoneBR(digits);
    }
    function onPhoneBlur(e) {
      const digits = (e.target.value || "").replace(/\D+/g, "");
      const ok = isValidPhoneBR(e.target.value) || digits.length === 0; // válido OU vazio
      markPhoneValidity(e.target, ok);
    }
    function onPhoneFocus(e) {
      $(e.target).removeClass("is-invalid").siblings(".invalid-feedback.dynamic-phone").remove();
    }

    $(document)
      .on("input", "#validationTel, #validationCel, #validationCelAd", onPhoneInput)
      .on("paste", "#validationTel, #validationCel, #validationCelAd", onPhonePaste)
      .on("blur", "#validationTel, #validationCel, #validationCelAd", onPhoneBlur)
      .on("focus", "#validationTel, #validationCel, #validationCelAd", onPhoneFocus);

    // utilitários expostos para normalização no submit
    window.normalizePhoneDigits = onlyDigits;
    window.formatPhoneBR = formatPhoneBR;

    // aplica máscara aos valores já existentes no carregamento
    window.applyInitialPhoneMasks = function () {
      ['#validationTel', '#validationCel', '#validationCelAd'].forEach(sel => {
        const $f = $(sel);
        if ($f.length && $f.val()) $f.val(formatPhoneBR(onlyDigits($f.val())));
      });
    };
  })();

  // -------------------- Cidades por UF --------------------
  window.selecionaUfCid = function (callbackOrEl) {
    if (!ROUTES.ufCidade) {
      console.error("SC_ROUTES.fornecedores.ufCidade não definido.");
      return;
    }

    let ufVal = null;
    if (callbackOrEl && callbackOrEl.target) {
      ufVal = $(callbackOrEl.target).val();
    } else if (callbackOrEl && callbackOrEl.nodeType === 1) {
      ufVal = $(callbackOrEl).val();
    } else {
      ufVal = $("#validationUF").val();
    }

    $.ajax({
      url: ROUTES.ufCidade,
      type: "GET",
      dataType: 'json',
      data: { uf: ufVal },
      success: function (data) {
        const selectbox = $('#validationCid');
        const previous = selectbox.val();
        selectbox.empty();

        if (data && data.resultcid && data.resultcid.length) {
          selectbox.append('<option value="">Selecione...</option>');
          $.each(data.resultcid, function (_i, d) {
            $('<option>').val(d.cod_cidades).text(d.nome).appendTo(selectbox);
          });
        } else {
          selectbox.append('<option value="">Sem cidades</option>');
        }

        if (typeof callbackOrEl === 'function') callbackOrEl();

        if (previous && selectbox.find(`option[value="${previous}"]`).length) {
          selectbox.val(previous);
        }
      },
      error: function () {
        Swal.fire("Erro", "Erro ao buscar cidades.", "error");
      }
    });
  };

  // exporta máscaras iniciais para uso externo, se necessário
  window.applyInitialDocMasks = window.applyInitialDocMasks || applyInitialDocMasks;

})();
