/* =========================================================================
 * PENERIMAAN KAS/BANK (I.K.B.2) - GRID DETAIL INLINE (HALAMAN INPUT)
 * -------------------------------------------------------------------------
 * Metode input detail mengikuti grid inline LPB
 * (assets/pagejs/purchase/lpb/lpb_add_grid.js):
 *   - tombol + menambah baris editor langsung di dalam tabel
 *   - simpan per baris (Enter / Tab di kolom terakhir / Ctrl+E)
 *   - edit & hapus per baris, check-all untuk hapus massal
 *   - total alokasi & balance dihitung ulang otomatis
 *
 * Endpoint (tanpa perubahan database):
 *   POST ka/finance/list_tmp_penerimaankb_dtl_grid
 *   POST ka/finance/initPenerimaanKBHeader
 *   POST ka/finance/savePenerimaanKBDetail
 *   POST ka/finance/delete_penerimaankb_detail
 *   POST api/globalmodule/list_coa
 * ========================================================================= */

var PKB_GRID = {
    rows: 'ka/finance/list_tmp_penerimaankb_dtl_grid',
    initHeader: 'ka/finance/initPenerimaanKBHeader',
    save: 'ka/finance/savePenerimaanKBDetail',
    del: 'ka/finance/delete_penerimaankb_detail',
    lookup: 'ka/finance/lookupPiutangPenerimaanKB'
};

var pkbGridState = {
    rows: [],
    search: '',
    editing: false,
    saving: false,
    loaded: false,
    lookup: false
};

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function pkbGridExists() {
    return $('#penerimaanKBGrid').length > 0;
}

function pkbGridBody() {
    return $('#penerimaanKBGridBody');
}

function pkbGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function pkbGridNum(value) {
    if (value === null || value === undefined || value === '') {
        return 0;
    }

    if (typeof convertToDbNumber === 'function') {
        var n = Number(convertToDbNumber(value));

        return isFinite(n) ? n : 0;
    }

    var str = String(value).replace(/,/g, '').replace(/[^\d.\-]/g, '');
    var num = parseFloat(str);

    return isFinite(num) ? num : 0;
}

function pkbGridView(value) {
    return pkbGridNum(value).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function pkbGridDk(value) {
    var dk = $.trim(String(value === null || value === undefined ? '' : value)).toUpperCase();

    if (dk === '') {
        return 'K';
    }

    if (dk === 'D' || dk === 'DEBIT' || dk === 'DR') {
        return 'D';
    }

    if (dk === 'K' || dk === 'KREDIT' || dk === 'CREDIT' || dk === 'CR') {
        return 'K';
    }

    return dk;
}

function pkbGridToast(message, icon) {
    if (typeof Swal === 'undefined') {
        return;
    }

    Swal.fire({
        icon: icon || 'success',
        title: (icon === 'error') ? 'Gagal' : 'Informasi',
        text: message,
        timer: (icon === 'success' || icon === 'info') ? 1600 : undefined,
        showConfirmButton: (icon !== 'success' && icon !== 'info')
    });
}

function pkbGridAlert(message) {
    if (typeof Swal === 'undefined') {
        window.alert(message);
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: 'Perhatian',
        text: message
    });
}

function pkbGridBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

function pkbGridHeaderVal(selector) {
    var $el = $(selector);

    return $el.length ? $.trim(String($el.val() || '')) : '';
}

function pkbGridDocno() {
    var parts = [
        pkbGridHeaderVal('#prefix'),
        pkbGridHeaderVal('#infix'),
        pkbGridHeaderVal('#suffix')
    ].filter(function (v) { return v !== ''; }).join('/');

    if (parts !== '') {
        return parts;
    }

    return pkbGridHeaderVal('#docno');
}

function pkbGridFormatInput(el) {
    if (!el) {
        return;
    }

    if (typeof jaccseparator === 'function') {
        try { jaccseparator(el, { maxDecimals: 2 }); return; } catch (e) { /* abaikan */ }
    }

    if (typeof _jtsseparator === 'function') {
        try { _jtsseparator(el); } catch (e2) { /* abaikan */ }
    }
}

function pkbGridSetNilai($el, value) {
    if (!$el || !$el.length) {
        return;
    }

    $el.val(pkbGridNum(value));
    pkbGridFormatInput($el[0]);
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function pkbGridLoadRows(after) {
    if (!pkbGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + PKB_GRID.rows,
        type: 'POST',
        dataType: 'json',
        data: { docno: pkbGridDocno() },
        success: function (res) {
            pkbGridState.rows = (res && res.items) ? res.items : [];
            pkbGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            pkbGridAlert('Data detail Penerimaan Kas/Bank tidak dapat dimuat.');
            dfd.reject();
        }
    });

    return dfd.promise();
}

function pkbGridReload(after) {
    return pkbGridLoadRows(function () {
        pkbGridApply();

        if (typeof hitungBalance === 'function') {
            hitungBalance();
        }

        if (typeof after === 'function') {
            after();
        }
    });
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function pkbGridVisibleRows() {
    var rows = (pkbGridState.rows || []).slice();
    var term = $.trim(String(pkbGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.nobukti, r.idcoa, r.nmcoa, r.remarks, r.dk, r.cabang]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    return rows;
}

function pkbGridEmptyRow() {
    return '' +
        '<tr class="pkb-empty-row"><td colspan="8" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada detail. ' +
        '   Klik tombol <b>+</b> (atau <b>Ctrl+Q</b> / <b>Alt+N</b>), ketik <b>No. Bukti / Invoice</b>, ' +
        '   lalu tekan <b>Tab</b> untuk autofill piutang (Perkiraan, DK, Nilai).' +
        '</td></tr>';
}

function pkbGridSavedRow(row) {
    var idurut = pkbGridEsc(row.idurut);
    var dk = pkbGridDk(row.dk);
    var coaText = $.trim(String(row.idcoa || '')) +
        (String(row.nmcoa || '').trim() !== '' ? ' - ' + $.trim(String(row.nmcoa)) : '');

    return '' +
        '<tr class="pkb-row-saved" tabindex="0" data-idurut="' + idurut + '">' +
        '  <td class="pkb-col-no"><input type="checkbox" class="row-check" value="' + idurut + '" aria-label="Pilih detail"></td>' +
        '  <td title="' + pkbGridEsc(row.nobukti) + '">' + pkbGridEsc($.trim(String(row.nobukti || ''))) + '</td>' +
        '  <td title="' + pkbGridEsc(coaText) + '"><span class="pkb-coa-text">' + pkbGridEsc(coaText) + '</span></td>' +
        '  <td class="pkb-col-desc" title="' + pkbGridEsc(row.remarks) + '">' + pkbGridEsc($.trim(String(row.remarks || ''))) + '</td>' +
        '  <td class="text-center">' + pkbGridEsc(dk) + '</td>' +
        '  <td title="' + pkbGridEsc(row.cabang) + '">' + pkbGridEsc($.trim(String(row.cabang || ''))) + '</td>' +
        '  <td class="text-end"><span class="pkb-readonly-number">' + pkbGridView(row.nilai) + '</span></td>' +
        '  <td class="pkb-col-aksi">' +
        '      <button type="button" class="pkb-btn pkb-btn-edit" data-act="edit" title="Edit Detail (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '      <button type="button" class="pkb-btn pkb-btn-delete" data-act="delete" title="Hapus Detail">' +
        '          <i class="fa fa-trash"></i></button>' +
        '  </td>' +
        '</tr>';
}

function pkbGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';
    var dk = pkbGridDk(data.dk);

    var $tr = $('<tr class="pkb-row-draft"></tr>')
        .attr('data-idurut', $.trim(String(data.idurut || '')))
        .attr('data-uniqueid', $.trim(String(data.uniqueid || '')))
        .attr('data-idcoa', $.trim(String(data.idcoa || '')))
        .attr('data-nmcoa', $.trim(String(data.nmcoa || '')))
        .attr('data-mode', isEdit ? 'edit' : 'new');

    $tr.append($('<td class="pkb-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    $tr.append($('<td class="pkb-cell"></td>').append(
        $('<input type="text" class="pkb-input pkb-nobukti" maxlength="50" style="text-transform:uppercase" placeholder="No. Bukti / Invoice — Tab: cari piutang">')
            .val($.trim(String(data.nobukti || '')))
    ));

    $tr.append($('<td class="pkb-cell pkb-cell-coa"></td>').append(
        '<select class="pkb-coa" style="width:100%"></select>'
    ));

    $tr.append($('<td class="pkb-cell"></td>').append(
        $('<textarea class="pkb-input pkb-remarks" rows="3" maxlength="500" style="text-transform:uppercase" placeholder="Keterangan detail"></textarea>')
            .val($.trim(String(data.remarks || '')))
    ));

    var $dk = $('<select class="pkb-input pkb-dk"><option value="D">D</option><option value="K">K</option></select>');
    $dk.val(dk);

    $tr.append($('<td class="pkb-cell text-center"></td>').append($dk));

    $tr.append($('<td class="pkb-cell"></td>').append(
        $('<input type="text" class="pkb-input pkb-cabang" maxlength="30" style="text-transform:uppercase" placeholder="Cost/Profit Center">')
            .val($.trim(String(data.cabang || '')))
    ));

    $tr.append($('<td class="pkb-cell"></td>').append(
        $('<input type="text" class="pkb-input pkb-nilai text-end" placeholder="0.00" inputmode="decimal">')
            .val(isEdit ? pkbGridView(data.nilai) : '')
    ));

    var $act = $('<td class="pkb-col-aksi"></td>');
    $act.append('<button type="button" class="pkb-btn pkb-btn-save" data-act="save" title="Simpan (Enter / Ctrl + E)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="pkb-btn pkb-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

function pkbGridApply() {
    if (!pkbGridExists()) {
        return;
    }

    var $body = pkbGridBody();
    var editing = pkbGridState.editing;
    var editId = (editing && editing !== 'new') ? String(editing) : '';
    var rows = pkbGridVisibleRows();
    var placed = false;

    /* bersihkan Select2 yang menempel pada baris editor sebelum re-render */
    pkbGridCloseSelect2();

    $body.empty();

    $.each(rows, function (i, row) {
        if (editId !== '' && String(row.idurut) === editId) {
            var $editor = pkbGridEditorRow(row);
            $body.append($editor);
            pkbGridInitEditorRow($editor, row);
            placed = true;
            return;
        }

        $body.append(pkbGridSavedRow(row));
    });

    if (editId !== '' && !placed) {
        pkbGridState.editing = false;
    }

    if (editing === 'new') {
        var $draft = pkbGridEditorRow({});
        $body.append($draft);
        pkbGridInitEditorRow($draft, {});
    }

    if (!$body.children('tr').length) {
        $body.append(pkbGridEmptyRow());
    }

    pkbGridTotals();
}

function pkbGridTotals() {
    if (!pkbGridExists()) {
        return;
    }

    var $body = pkbGridBody();
    var rows = pkbGridState.rows || [];
    var checked = $body.find('tr.pkb-row-saved .row-check:checked').length;
    var total = $body.find('tr.pkb-row-saved .row-check').length;

    $('#penerimaanKBGridTotalRow').text(rows.length);
    $('#checkAll')
        .prop('checked', total > 0 && checked === total)
        .prop('indeterminate', checked > 0 && checked < total);
    $('#penerimaanKBGridSelectedInfo').text(checked + ' baris dipilih');
    $('#btnEditDetail').prop('disabled', checked !== 1);
    $('#btnDeleteDetail').prop('disabled', checked === 0);

    $body.find('tr.pkb-row-saved').each(function () {
        $(this).toggleClass('pkb-row-checked', $(this).find('.row-check').is(':checked'));
    });
}

/* ------------------------------------------------------------------ */
/* SELECT2 COA (PERKIRAAN) PER BARIS                                  */
/* ------------------------------------------------------------------ */
function pkbGridInitCoaSelect($tr, current, currentName) {
    var $sel = $tr.find('.pkb-coa');

    if (!$sel.length) {
        return;
    }

    if ($sel.data('select2')) {
        $sel.select2('destroy');
    }

    $sel.empty();

    $sel.select2({
        placeholder: 'Ketik/Pilih perkiraan...',
        allowClear: true,
        width: '100%',
        dropdownParent: $(document.body),
        language: {
            noResults: function () { return 'Perkiraan tidak ditemukan.'; },
            searching: function () { return 'Mencari...'; }
        },
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_coa',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 2,
                    _paramglobal_: '',
                    _parameterx_: " and trim(level)='5'",
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                return {
                    results: $.map(data.items || [], function (it) {
                        return {
                            id: $.trim(String(it.idcoa || '')),
                            text: $.trim(String(it.nmcoa || it.idcoa || '')),
                            idcoa: $.trim(String(it.idcoa || '')),
                            nmcoa: $.trim(String(it.nmcoa || '')),
                            level: it.level
                        };
                    }),
                    pagination: { more: (params.page * 30) < (data.total_count || 0) }
                };
            },
            cache: false
        },
        escapeMarkup: function (m) { return m; },
        templateResult: function (repo) {
            if (repo.loading) {
                return repo.text;
            }

            return '<div>' + pkbGridEsc(repo.idcoa || repo.id) +
                ' <i class="fa fa-circle-o"></i> ' + pkbGridEsc(repo.nmcoa || '') +
                ' <span style="color:#94a3b8;font-size:11px;">LEVEL ' + pkbGridEsc(repo.level || '') + '</span></div>';
        },
        templateSelection: function (repo) {
            return repo.nmcoa || repo.text;
        }
    }).on('select2:select.pkbgrid', function (e) {
        var it = e.params.data || {};

        $tr.attr('data-idcoa', $.trim(String(it.idcoa || it.id || '')));
        $tr.attr('data-nmcoa', $.trim(String(it.nmcoa || '')));
    }).on('select2:clear.pkbgrid', function () {
        $tr.attr('data-idcoa', '');
        $tr.attr('data-nmcoa', '');
    });

    if (current !== '') {
        $sel.append(new Option(currentName !== '' ? currentName : current, current, true, true))
            .trigger('change.select2');
    }
}

function pkbGridOpenCoa($sel) {
    if (!$sel || !$sel.length) {
        return;
    }

    $sel.select2('open');

    var focusSearch = function () {
        var $search = $('.select2-container--open .select2-search__field:visible').last();

        if ($search.length) {
            $search.trigger('focus');
        }
    };

    focusSearch();
    window.setTimeout(focusSearch, 60);
}

/* Lepas Select2 pada baris editor sebelum grid di-render ulang */
function pkbGridCloseSelect2() {
    pkbGridBody().find('select.pkb-coa').each(function () {
        var $sel = $(this);

        if ($sel.data('select2')) {
            try { $sel.select2('destroy'); } catch (e) { /* abaikan */ }
        }
    });
}

/* ------------------------------------------------------------------ */
/* AUTOFILL PIUTANG DARI NO. BUKTI (referensi ARAP Daftar Piutang)    */
/* ------------------------------------------------------------------ */

/* Set pilihan Perkiraan pada baris editor (Select2 COA). */
function pkbGridSetCoa($tr, idcoa, nmcoa) {
    idcoa = $.trim(String(idcoa || ''));
    nmcoa = $.trim(String(nmcoa || ''));

    if (idcoa === '' || !$tr || !$tr.length) {
        return false;
    }

    var $sel = $tr.find('.pkb-coa');

    if (!$sel.length) {
        return false;
    }

    $tr.attr('data-idcoa', idcoa).attr('data-nmcoa', nmcoa);

    var exists = false;

    $sel.find('option').each(function () {
        if ($.trim(String($(this).val() || '')).toUpperCase() === idcoa.toUpperCase()) {
            exists = true;
            return false;
        }
    });

    if (!exists) {
        $sel.append(new Option(nmcoa !== '' ? nmcoa : idcoa, idcoa, true, true));
    }

    $sel.val(idcoa);

    if ($sel.data('select2')) {
        $sel.trigger('change.select2');
    }

    return true;
}

/* Samakan customer header dengan customer piutang. */
function pkbGridEnsureCustomer(kdcustomer, nmcustomer, alamat) {
    kdcustomer = $.trim(String(kdcustomer || '')).toUpperCase();

    if (kdcustomer === '') {
        return true;
    }

    var $cust = $('#kdcustomer');

    if (!$cust.length) {
        return true;
    }

    var current = $.trim(String($cust.val() || '')).toUpperCase();

    if (current !== '' && current !== kdcustomer) {
        pkbGridAlert('No. Bukti ini milik customer ' + kdcustomer +
            ', berbeda dengan customer header (' + current + ').');
        return false;
    }

    if (current === '') {
        if ($cust.prop('disabled')) {
            pkbGridAlert('Customer header terkunci dan belum terisi.');
            return false;
        }

        var exists = false;

        $cust.find('option').each(function () {
            if ($.trim(String($(this).val() || '')).toUpperCase() === kdcustomer) {
                exists = true;
                return false;
            }
        });

        if (!exists) {
            $cust.append(new Option(nmcustomer !== '' ? nmcustomer : kdcustomer, kdcustomer, true, true));
        }

        $cust.val(kdcustomer).trigger('change');

        if (alamat && $.trim(String($('#alamatcustomer').val() || '')) === '') {
            $('#alamatcustomer').val(alamat);
        }
    }

    return true;
}

/* Samakan mata uang + kurs header dengan piutang. */
function pkbGridEnsureCurrency(currcode, currname, kurs) {
    currcode = $.trim(String(currcode || '')).toUpperCase();

    if (currcode === '') {
        return true;
    }

    var $curr = $('#currcode');

    if (!$curr.length) {
        return true;
    }

    var current = $.trim(String($curr.val() || '')).toUpperCase();

    if (current !== '' && current !== currcode) {
        pkbGridAlert('Mata uang piutang ' + currcode +
            ' berbeda dengan mata uang header (' + current + ').');
        return false;
    }

    if (current === '') {
        if ($curr.prop('disabled')) {
            return true;
        }

        var exists = false;

        $curr.find('option').each(function () {
            if ($.trim(String($(this).val() || '')).toUpperCase() === currcode) {
                exists = true;
                return false;
            }
        });

        if (!exists) {
            $curr.append(new Option(currname !== '' ? currname : currcode, currcode, true, true));
        }

        $curr.val(currcode).trigger('change.select2');

        if (pkbGridNum(kurs) > 0) {
            if (typeof setJtsValue === 'function') {
                setJtsValue('[name="kurs"]', pkbGridNum(kurs));
            } else {
                $('#kurs').val(pkbGridNum(kurs));
            }
        }
    }

    return true;
}

function pkbGridLookupPiutang($tr) {
    if (!pkbGridExists() || !$tr || !$tr.length || pkbGridState.lookup) {
        return;
    }

    /* Hanya untuk baris baru; baris edit tidak ditimpa otomatis. */
    if ($.trim(String($tr.attr('data-idurut') || '')) !== '') {
        return;
    }

    var $nobukti = $tr.find('.pkb-nobukti');
    var nobukti = $.trim(String($nobukti.val() || '')).toUpperCase();

    if (nobukti === '') {
        return;
    }

    /* Cegah No. Bukti yang sama tampil dua kali di grid. */
    var dup = null;

    $.each(pkbGridState.rows || [], function (i, r) {
        if ($.trim(String(r.nobukti || '')).toUpperCase() === nobukti) {
            dup = r;
            return false;
        }
    });

    if (dup) {
        pkbGridAlert('No. Bukti ' + nobukti + ' sudah ada pada detail.');
        return;
    }

    pkbGridState.lookup = true;
    $nobukti.prop('readonly', true).addClass('bg-light');

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Mencari piutang...',
            text: nobukti,
            allowOutsideClick: false,
            didOpen: function () { Swal.showLoading(); }
        });
    }

    $.ajax({
        url: HOST_URL + PKB_GRID.lookup,
        type: 'POST',
        dataType: 'json',
        data: {
            nobukti: nobukti
        },
        success: function (res) {
            pkbGridState.lookup = false;
            $nobukti.prop('readonly', false).removeClass('bg-light');

            if (typeof Swal !== 'undefined') { Swal.close(); }

            if (!res || res.status !== true || !res.data) {
                var code = (res && res.code) ? String(res.code) : '';
                var msg = (res && res.message) ? res.message : 'Piutang tidak ditemukan.';

                if (code === 'NOT_FOUND') {
                    pkbGridToast(msg, 'info');
                } else {
                    pkbGridAlert(msg);
                }

                var $coa = $tr.find('.pkb-coa');

                if ($coa.length && $coa.data('select2')) {
                    pkbGridOpenCoa($coa);
                }

                return;
            }

            var d = res.data;

            /* Customer & mata uang header harus konsisten dengan piutang. */
            if (!pkbGridEnsureCustomer(d.kdcustomer, d.nmcustomer, d.alamatcustomer)) {
                return;
            }

            if (!pkbGridEnsureCurrency(d.currcode, d.currname, d.kurs)) {
                return;
            }

            $nobukti.val(d.nobukti || nobukti);

            pkbGridSetCoa($tr, d.idcoa, d.nmcoa);
            $tr.find('.pkb-dk').val('K');
            pkbGridSetNilai($tr.find('.pkb-nilai'), d.nilai);

            var $remarks = $tr.find('.pkb-remarks');

            if ($.trim(String($remarks.val() || '')) === '' && d.remarks) {
                $remarks.val(String(d.remarks).toUpperCase());
            }

            var $cabang = $tr.find('.pkb-cabang');

            if ($.trim(String($cabang.val() || '')) === '') {
                $cabang.val(d.cabang || pkbGridHeaderVal('#cabang'));
            }

            /* Header Nilai hanya diisi bila masih kosong (kasus 1 invoice = 1 bukti). */
            if ($.trim(String($('#total').val() || '')) === '' && pkbGridNum(d.nilai) > 0) {
                if (typeof setJtsValue === 'function') {
                    setJtsValue('[name="total"]', pkbGridNum(d.nilai));
                } else {
                    $('#total').val(pkbGridNum(d.nilai));
                }

                if (typeof hitungBalance === 'function') {
                    hitungBalance();
                }
            }

            var info = 'Piutang ' + (d.nobukti || nobukti);

            if (d.nmcustomer) {
                info += ' - ' + d.nmcustomer;
            }

            info += ' | Outstanding ' + pkbGridView(d.nilai);

            if (d.payment_status) {
                info += ' (' + d.payment_status + ')';
            }

            pkbGridToast(info, 'info');

            var $nilai = $tr.find('.pkb-nilai');

            window.setTimeout(function () {
                $nilai.trigger('focus').trigger('select');
            }, 30);
        },
        error: function (xhr) {
            pkbGridState.lookup = false;
            $nobukti.prop('readonly', false).removeClass('bg-light');

            if (typeof Swal !== 'undefined') { Swal.close(); }

            console.error(xhr.responseText);
            pkbGridAlert('Gagal mencari piutang customer.');
        }
    });
}

function pkbGridInitEditorRow($tr, data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    $tr.off('.pkbgrid');

    var autoDk = 'K';
    var autoNilai = 0;

    if (!isEdit) {
        var sisa = (typeof penerimaanKBSisaBalance === 'function') ? penerimaanKBSisaBalance() : 0;

        autoDk = sisa < 0 ? 'D' : 'K';
        autoNilai = Math.abs(sisa);
    }

    var $nobukti = $tr.find('.pkb-nobukti');
    var $remarks = $tr.find('.pkb-remarks');
    var $dk = $tr.find('.pkb-dk');
    var $cabang = $tr.find('.pkb-cabang');
    var $nilai = $tr.find('.pkb-nilai');

    if (!isEdit) {
        $dk.val(autoDk);

        if ($.trim(String($cabang.val() || '')) === '') {
            $cabang.val(pkbGridHeaderVal('#cabang'));
        }

        if (autoNilai > 0 && $.trim(String($nilai.val() || '')) === '') {
            pkbGridSetNilai($nilai, autoNilai);
        }
    } else {
        pkbGridSetNilai($nilai, data.nilai);
    }

    pkbGridInitCoaSelect($tr, $.trim(String(data.idcoa || '')), $.trim(String(data.nmcoa || '')));

    $nobukti.on('input.pkbgrid', function () {
        this.value = String(this.value || '').toUpperCase();
    });

    /* TAB pada No. Bukti (baris baru) = cek piutang & autofill
       Perkiraan, DK, Nilai (referensi ARAP > Daftar Piutang). */
    $nobukti.on('keydown.pkbgrid', function (e) {
        if (e.key !== 'Tab' || e.shiftKey || isEdit) {
            return;
        }

        if ($.trim(String(this.value || '')) === '') {
            return;
        }

        e.preventDefault();
        pkbGridLookupPiutang($tr);
    });

    $remarks.on('input.pkbgrid', function () {
        this.value = String(this.value || '').toUpperCase();
        this.style.height = 'auto';
        this.style.height = Math.max(32, this.scrollHeight + 2) + 'px';
    });

    $nilai.on('input.pkbgrid', function () { pkbGridFormatInput(this); });
    $nilai.on('blur.pkbgrid', function () { pkbGridFormatInput(this); });

    $tr.on('keydown.pkbgrid', 'input, textarea, select', function (e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            pkbGridCancelEditor(true);
            return;
        }

        if (e.key === 'Enter' && $(this).is('input')) {
            e.preventDefault();

            /* Enter pada No. Bukti baris baru: cari piutang dulu bila
               Perkiraan masih kosong (setelah autofill, Enter berikutnya
               pada kolom Nilai akan menyimpan baris). */
            if (!isEdit && $(this).hasClass('pkb-nobukti')) {
                var nobuktiVal = $.trim(String(this.value || ''));
                var coaVal = $.trim(String($tr.find('.pkb-coa').val() || ''));

                if (nobuktiVal !== '' && coaVal === '') {
                    pkbGridLookupPiutang($tr);
                    return;
                }
            }

            pkbGridSaveRow($tr);
        }
    });

    /* Tab pada kolom terakhir (Nilai) = simpan baris */
    $nilai.on('keydown.pkbgrid', function (e) {
        if (e.key === 'Tab' && !e.shiftKey) {
            e.preventDefault();
            pkbGridSaveRow($tr);
        }
    });

    $tr.on('click.pkbgrid', '[data-act="save"]', function () { pkbGridSaveRow($tr); });
    $tr.on('click.pkbgrid', '[data-act="cancel"]', function () { pkbGridCancelEditor(true); });
}

/* ------------------------------------------------------------------ */
/* HEADER PAYLOAD + VALIDASI                                          */
/* ------------------------------------------------------------------ */
function pkbGridHeaderPayload() {
    var total = pkbGridNum($('#total').val());
    var nmcustomer = $.trim(String($('#kdcustomer option:selected').text() || ''));

    return {
        docno: pkbGridDocno(),
        docdate: $.trim(String($('#docdate').val() || '')),
        cabang: $.trim(String($('#cabang').val() || '')),
        kdcustomer: $.trim(String($('#kdcustomer').val() || '')),
        nmcustomer: nmcustomer,
        alamatcustomer: $.trim(String($('#alamatcustomer').val() || '')),
        prkkas: $.trim(String($('#prkkas').val() || '')),
        currcode: $.trim(String($('#currcode').val() || '')),
        kurs: pkbGridNum($('#kurs').val()),
        total: total,
        dpp: total,
        np: $.trim(String($('#pp').val() || '')),
        keterangan: $.trim(String($('#keterangan').val() || ''))
    };
}

/* Validasi minimum saat membuka baris editor: No. Bukti, tanggal, cabang.
   Customer & Perk. Kas/Bank divalidasi saat simpan baris (agar user bisa
   langsung mengetik No. Bukti dan autofill customer dari piutang). */
function pkbGridValidateHeaderBase() {
    if (pkbGridDocno() === '') {
        pkbGridAlert('Nomor bukti Penerimaan Kas/Bank belum tersedia. Periksa prefix / infix / suffix.');
        return false;
    }

    if (pkbGridHeaderVal('#docdate') === '') {
        pkbGridAlert('Tanggal dokumen wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (pkbGridHeaderVal('#cabang') === '') {
        pkbGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').select2('open');
        return false;
    }

    return true;
}

function pkbGridValidateHeader() {
    if (!pkbGridValidateHeaderBase()) {
        return false;
    }

    if (pkbGridHeaderVal('#kdcustomer') === '') {
        pkbGridAlert('Customer wajib dipilih / terisi dari No. Bukti piutang.');
        $('#kdcustomer').select2('open');
        return false;
    }

    if (pkbGridHeaderVal('#prkkas') === '') {
        pkbGridAlert('Perkiraan Kas/Bank wajib dipilih terlebih dahulu.');
        $('#prkkas').select2('open');
        return false;
    }

    return true;
}

/* ------------------------------------------------------------------ */
/* SIMPAN BARIS                                                       */
/* ------------------------------------------------------------------ */
function pkbGridSaveRow($tr) {
    if (!pkbGridExists() || !$tr || !$tr.length || pkbGridState.saving) {
        return;
    }

    var idurut = $.trim(String($tr.attr('data-idurut') || ''));
    var isEdit = idurut !== '';

    if (!pkbGridValidateHeader()) {
        return;
    }

    var $coa = $tr.find('.pkb-coa');
    var idcoa = $.trim(String($coa.val() || ''));

    if (idcoa === '') {
        pkbGridAlert('Perkiraan detail wajib dipilih.');
        pkbGridOpenCoa($coa);
        return;
    }

    var coaData = ($coa.data('select2') ? $coa.select2('data') : null) || [];
    var nmcoa = $.trim(String((coaData[0] && coaData[0].nmcoa) || $tr.attr('data-nmcoa') || ''));
    var nobukti = $.trim(String($tr.find('.pkb-nobukti').val() || '')).toUpperCase();
    var remarks = $.trim(String($tr.find('.pkb-remarks').val() || '')).toUpperCase();
    var cabangdtl = $.trim(String($tr.find('.pkb-cabang').val() || '')).toUpperCase();
    var dk = pkbGridDk($tr.find('.pkb-dk').val());
    var nilai = pkbGridNum($tr.find('.pkb-nilai').val());

    if (remarks === '') {
        pkbGridAlert('Keterangan detail wajib diisi.');
        $tr.find('.pkb-remarks').trigger('focus');
        return;
    }

    if (!(nilai > 0)) {
        pkbGridAlert('Nilai wajib diisi dan harus lebih besar dari 0.');
        $tr.find('.pkb-nilai').trigger('focus');
        return;
    }

    var header = pkbGridHeaderPayload();

    pkbGridState.saving = true;
    $tr.addClass('pkb-row-busy');

    $.ajax({
        url: HOST_URL + PKB_GRID.initHeader,
        type: 'POST',
        data: header,
        dataType: 'json',
        success: function (res) {
            if (!res || res.success !== true) {
                pkbGridState.saving = false;
                $tr.removeClass('pkb-row-busy');
                pkbGridAlert((res && res.message) ? res.message : 'Header temporary gagal disimpan.');
                return;
            }

            /* Header sudah tersimpan -> kunci identitas header (sama dengan
               alur modal lama). #total dan #keterangan tetap dapat diubah. */
            if (typeof lockPenerimaanKBHeader === 'function') {
                lockPenerimaanKBHeader();
            }

            var fd = new FormData();

            $.each(header, function (key, value) {
                fd.append(key, value);
            });

            fd.set('docno', header.docno);
            fd.append('nobukti', nobukti);
            fd.append('idcoa', idcoa);
            fd.append('nmcoa', nmcoa);
            fd.append('dk', dk);
            fd.append('cabangdtl', cabangdtl);
            fd.append('remarks', remarks);
            fd.append('nilai', String(nilai));
            fd.append('jurnalref', 'YES');

            if (isEdit) {
                fd.append('idurut', idurut);
                fd.append('uniqueid', $.trim(String($tr.attr('data-uniqueid') || '')));
            }

            $.ajax({
                url: HOST_URL + PKB_GRID.save,
                type: 'POST',
                data: fd,
                dataType: 'json',
                processData: false,
                contentType: false,
                success: function (res2) {
                    pkbGridState.saving = false;
                    $tr.removeClass('pkb-row-busy');

                    if (!res2 || !res2.success) {
                        pkbGridAlert((res2 && res2.message) ? res2.message : 'Gagal menyimpan detail.');
                        return;
                    }

                    pkbGridToast(res2.message || (isEdit ? 'Detail diperbarui.' : 'Detail disimpan.'));

                    pkbGridState.editing = false;

                    pkbGridReload(function () {
                        var $last = pkbGridBody().find('tr.pkb-row-saved').last();

                        if ($last.length) {
                            $last.trigger('focus');
                        }
                    });
                },
                error: function (xhr) {
                    pkbGridState.saving = false;
                    $tr.removeClass('pkb-row-busy');
                    console.error(xhr.responseText);
                    pkbGridAlert('Terjadi kesalahan server saat menyimpan detail.');
                }
            });
        },
        error: function (xhr) {
            pkbGridState.saving = false;
            $tr.removeClass('pkb-row-busy');
            console.error(xhr.responseText);
            pkbGridAlert('Gagal menyiapkan header Penerimaan Kas/Bank.');
        }
    });
}

/* ------------------------------------------------------------------ */
/* TAMBAH / EDIT / BATAL / HAPUS                                      */
/* ------------------------------------------------------------------ */
function pkbGridFocusEditor($tr) {
    if (!$tr || !$tr.length) {
        return;
    }

    window.setTimeout(function () {
        var $target = $tr.find('.pkb-nobukti');

        if ($target.length) {
            $target.trigger('focus');
        }
    }, 30);
}

function pkbGridAddDraft(focus) {
    if (!pkbGridExists()) {
        return;
    }

    /* pastikan saldo & baris existing sudah termuat sebelum menghitung
       default DK / Nilai (agar selisih yang diusulkan akurat) */
    if (!pkbGridState.loaded) {
        pkbGridLoadRows(function () {
            pkbGridApply();
            pkbGridAddDraft(focus);
        });
        return;
    }

    var $existing = pkbGridBody().children('tr.pkb-row-draft').last();

    if ($existing.length && pkbGridState.editing === 'new') {
        if (focus) {
            pkbGridFocusEditor($existing);
        }

        return;
    }

    if (!pkbGridValidateHeaderBase()) {
        return;
    }

    pkbGridState.editing = 'new';
    pkbGridState.search = '';
    $('#penerimaanKBGridSearch').val('');
    pkbGridApply();

    var $draft = pkbGridBody().children('tr.pkb-row-draft').last();

    if (focus) {
        pkbGridFocusEditor($draft);
    }
}

function pkbGridEditRow(idurut) {
    if (!pkbGridExists() || idurut === undefined || idurut === null || String(idurut).trim() === '') {
        return;
    }

    var row = null;

    $.each(pkbGridState.rows || [], function (i, r) {
        if (String(r.idurut) === String(idurut)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    pkbGridState.search = '';
    $('#penerimaanKBGridSearch').val('');
    pkbGridState.editing = String(row.idurut);
    pkbGridApply();

    var $editor = pkbGridBody().children('tr.pkb-row-draft').last();
    pkbGridFocusEditor($editor);
}

function pkbGridCancelEditor(silent) {
    pkbGridState.editing = false;
    pkbGridApply();

    if (!silent) {
        pkbGridToast('Input detail dibatalkan.', 'info');
    }
}

function pkbGridCheckedIds() {
    return pkbGridBody()
        .find('tr.pkb-row-saved .row-check:checked')
        .map(function () { return $.trim(String($(this).val())); })
        .get()
        .filter(Boolean);
}

function pkbGridConfirmDelete(count, callback) {
    if (typeof Swal === 'undefined') {
        if (window.confirm('Hapus ' + count + ' baris detail terpilih?')) {
            callback();
        }

        return;
    }

    Swal.fire({
        title: 'Konfirmasi',
        text: 'Hapus ' + count + ' baris detail terpilih?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(function (result) {
        if (result.isConfirmed) {
            callback();
        }
    });
}

function pkbGridDeleteRows(ids) {
    ids = (ids || []).map(function (v) { return $.trim(String(v)); }).filter(Boolean);

    if (!ids.length) {
        pkbGridAlert('Pilih baris detail yang akan dihapus.');
        return;
    }

    pkbGridConfirmDelete(ids.length, function () {
        $.ajax({
            url: HOST_URL + PKB_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: ids },
            success: function (res) {
                if (!res || !res.status) {
                    pkbGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail.');
                    return;
                }

                pkbGridToast('Detail dihapus.');
                pkbGridState.editing = false;
                pkbGridReload();
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                pkbGridAlert('Terjadi kesalahan server saat menghapus detail.');
            }
        });
    });
}

/* ------------------------------------------------------------------ */
/* OVERRIDE FUNGSI MODAL LAMA -> GRID INLINE                          */
/* Nama fungsi sengaja sama agar seluruh pemanggil lama             */
/* (penerimaankb.js) otomatis memakai grid inline.                   */
/* ------------------------------------------------------------------ */

/* Total alokasi = SUM(Kredit) - SUM(Debit) dari SELURUH baris grid */
function refreshPenerimaanKBTotalAlokasi() {
    var total = 0;

    $.each(pkbGridState.rows || [], function (i, r) {
        var nilai = pkbGridNum(r.nilai);
        var dk = $.trim(String(r.dk === null || r.dk === undefined ? '' : r.dk)).toUpperCase();

        if (dk === 'K' || dk === 'KREDIT' || dk === 'CREDIT' || dk === 'CR') {
            total += nilai;
        } else if (dk === 'D' || dk === 'DEBIT' || dk === 'DR') {
            total -= nilai;
        }
    });

    $('#totalalokasi').val(total.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }));

    return total;
}

function reload_table_penerimaankb_dtl() {
    return pkbGridReload();
}

function getCheckedPenerimaanKBDetailIds() {
    return pkbGridCheckedIds();
}

function updateDetailActionButtons() {
    var count = pkbGridCheckedIds().length;

    $('#btnEditDetail').prop('disabled', count !== 1);
    $('#btnDeleteDetail').prop('disabled', count === 0);
}

function syncCheckAllPenerimaanKB() {
    var $checks = pkbGridBody().find('tr.pkb-row-saved .row-check');
    var checked = $checks.filter(':checked').length;

    $('#checkAll')
        .prop('checked', $checks.length > 0 && checked === $checks.length)
        .prop('indeterminate', checked > 0 && checked < $checks.length);
}

function btnInputDetail() {
    pkbGridAddDraft(true);
}

function editSelectedPenerimaanKBDetail() {
    var ids = pkbGridCheckedIds();

    if (ids.length !== 1) {
        pkbGridAlert('Pilih tepat satu detail untuk diedit.');
        return;
    }

    pkbGridEditRow(ids[0]);
}

function deleteSelectedPenerimaanKBDetail() {
    pkbGridDeleteRows(pkbGridCheckedIds());
}

function btnUpdateDetail(id) {
    pkbGridEditRow(id);
}

function btnDeleteDetail(ids) {
    if (!Array.isArray(ids)) {
        ids = (ids === undefined || ids === null || String(ids).trim() === '') ? [] : [ids];
    }

    pkbGridDeleteRows(ids);
}

/* ------------------------------------------------------------------ */
/* TARIK PIUTANG CUSTOMER (header dipastikan tersimpan lebih dulu)    */
/* ------------------------------------------------------------------ */
function pkbGridConfirmTarik(callback) {
    if (typeof Swal === 'undefined') {
        if (window.confirm('Tarik piutang customer dari transaksi penjualan (POSTED)?')) {
            callback();
        }

        return;
    }

    Swal.fire({
        title: 'Tarik Piutang?',
        text: 'Data piutang customer diambil dari transaksi penjualan (POSTED).',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tarik',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (result.isConfirmed) {
            callback();
        }
    });
}

function btnTarikPenerimaanKB() {
    if (!pkbGridExists()) {
        return;
    }

    if (!pkbGridValidateHeader()) {
        return;
    }

    var header = pkbGridHeaderPayload();

    pkbGridConfirmTarik(function () {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Memproses...',
                text: 'Menyiapkan header & mengambil sisa piutang customer.',
                allowOutsideClick: false,
                didOpen: function () { Swal.showLoading(); }
            });
        }

        $.ajax({
            url: HOST_URL + PKB_GRID.initHeader,
            type: 'POST',
            data: header,
            dataType: 'json',
            success: function (res) {
                if (!res || res.success !== true) {
                    if (typeof Swal !== 'undefined') { Swal.close(); }
                    pkbGridAlert((res && res.message) ? res.message : 'Header temporary gagal disiapkan.');
                    return;
                }

                if (typeof lockPenerimaanKBHeader === 'function') {
                    lockPenerimaanKBHeader();
                }

                $.ajax({
                    url: HOST_URL + 'ka/finance/tarikPiutangCustomer',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        docno: header.docno,
                        kdcustomer: header.kdcustomer,
                        currcode: header.currcode
                    },
                    success: function (res2) {
                        if (typeof Swal !== 'undefined') { Swal.close(); }

                        if (!res2 || res2.status !== true || !res2.data || res2.data.length === 0) {
                            Swal.fire({
                                icon: 'info',
                                title: 'Data Tidak Ditemukan',
                                text: (res2 && res2.message) ? res2.message : 'Tidak ada sisa piutang yang dapat ditarik.',
                                confirmButtonText: 'OK'
                            });
                            return;
                        }

                        pkbGridToast(res2.message || 'Piutang customer berhasil ditarik.');
                        pkbGridReload();
                    },
                    error: function (xhr) {
                        if (typeof Swal !== 'undefined') { Swal.close(); }
                        console.error(xhr.responseText);
                        pkbGridAlert('Terjadi kesalahan saat menarik piutang customer.');
                    }
                });
            },
            error: function (xhr) {
                if (typeof Swal !== 'undefined') { Swal.close(); }
                console.error(xhr.responseText);
                pkbGridAlert('Gagal menyiapkan header Penerimaan Kas/Bank.');
            }
        });
    });
}

/* Setelah header di-refresh (documentReadable), hitung ulang balance
   memakai baris grid yang sudah dimuat. */
$(document).off('ajaxComplete.pkbgrid').on('ajaxComplete.pkbgrid', function (event, xhr, settings) {
    if (!pkbGridExists()) {
        return;
    }

    var url = (settings && settings.url) ? String(settings.url) : '';

    if (url.indexOf('showing_penerimaankbtemp') !== -1 && typeof hitungBalance === 'function') {
        window.setTimeout(function () { hitungBalance(); }, 0);
    }
});

/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
$(function () {
    if (!pkbGridExists()) {
        return;
    }

    /* search */
    $('#penerimaanKBGridSearch')
        .off('input.pkbgrid').on('input.pkbgrid', function () {
            pkbGridState.editing = false;
            pkbGridState.search = $(this).val();
            pkbGridApply();
        })
        .off('keydown.pkbgrid').on('keydown.pkbgrid', function (e) {
            /* Enter pada kolom search jangan sampai men-submit form final */
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

    /* check all */
    $('#penerimaanKBGrid thead').off('change.pkbgrid', '#checkAll').on('change.pkbgrid', '#checkAll', function () {
        pkbGridBody().find('.row-check').prop('checked', this.checked);
        pkbGridTotals();
    });

    /* baris tersimpan */
    pkbGridBody()
        .off('.pkbgridbody')
        .on('change.pkbgridbody', '.row-check', function () {
            pkbGridTotals();
        })
        .on('click.pkbgridbody', 'tr.pkb-row-saved', function (e) {
            if ($(e.target).closest('input, button, a, .row-check').length) {
                return;
            }

            var $cb = $(this).find('.row-check');

            if (!$cb.length) {
                return;
            }

            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        })
        .on('dblclick.pkbgridbody', 'tr.pkb-row-saved', function (e) {
            if ($(e.target).closest('input, button, a').length) {
                return;
            }

            pkbGridEditRow($(this).attr('data-idurut'));
        })
        .on('click.pkbgridbody', '.pkb-btn-edit', function (e) {
            e.preventDefault();
            pkbGridEditRow($(this).closest('tr').attr('data-idurut'));
        })
        .on('click.pkbgridbody', '.pkb-btn-delete', function (e) {
            e.preventDefault();
            pkbGridDeleteRows([$(this).closest('tr').attr('data-idurut')]);
        })
        .on('click.pkbgridbody', 'tr.pkb-empty-row', function () {
            pkbGridAddDraft(true);
        });

    /* shortcut: Ctrl+Q / Alt+N = tambah, Ctrl+E = simpan/edit, Ctrl+D = hapus */
    $(document).off('keydown.pkbgridshortcut').on('keydown.pkbgridshortcut', function (e) {
        if (!pkbGridExists() || pkbGridBlocked()) {
            return;
        }

        var key = (e.key || '').toLowerCase();

        if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
            e.preventDefault();
            pkbGridAddDraft(true);
            return;
        }

        if (!(e.ctrlKey || e.metaKey) || e.altKey || e.shiftKey) {
            return;
        }

        if (key !== 'q' && key !== 'e' && key !== 'd') {
            return;
        }

        e.preventDefault();

        if (key === 'q') {
            pkbGridAddDraft(true);
            return;
        }

        if (key === 'e') {
            var $editor = pkbGridBody().children('tr.pkb-row-draft').last();

            if ($editor.length) {
                pkbGridSaveRow($editor);
                return;
            }

            var ids = pkbGridCheckedIds();

            if (ids.length === 1) {
                pkbGridEditRow(ids[0]);
            } else {
                pkbGridAlert('Pilih tepat satu baris yang akan diedit (Ctrl + E).');
            }

            return;
        }

        pkbGridDeleteRows(pkbGridCheckedIds());
    });

    /* ESC = batalkan baris editor (fokus di dalam grid / dropdown COA) */
    if (!window.pkbGridEscBound) {
        window.pkbGridEscBound = true;

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' || !pkbGridExists()) {
                return;
            }

            if ($('.modal.show').length || $('.swal2-container').length) {
                return;
            }

            var $target = $(e.target);
            var fromGrid = $target.closest('#penerimaanKBGrid').length > 0 ||
                $('#penerimaanKBGrid .select2-container--open').length > 0;

            if (!fromGrid) {
                return;
            }

            var $editor = pkbGridBody().children('tr.pkb-row-draft').last();

            if (!$editor.length) {
                return;
            }

            e.preventDefault();
            pkbGridCancelEditor(true);
        }, true);
    }

    /* muat data awal */
    pkbGridLoadRows(function () {
        pkbGridApply();

        if (typeof hitungBalance === 'function') {
            hitungBalance();
        }
    });

    /* header draft dimuat asynchronous oleh documentReadable(); hitung ulang
       total alokasi setelah nilai diterima (#total) terisi. */
    window.setTimeout(function () {
        if (typeof hitungBalance === 'function') {
            hitungBalance();
        }
    }, 800);
});
