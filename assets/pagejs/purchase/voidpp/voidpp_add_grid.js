/* =========================================================================
 * VOID PP (I.P.A.2) - GRID INPUT INLINE (HALAMAN ADD / UPDATE)
 * -------------------------------------------------------------------------
 * Mengganti DataTables + modal #modalDetailVoidPP / #modalUpdateVoidPP.
 *
 * Perbedaan mendasar dengan PP:
 *  - Baris TIDAK diinput per item. User memilih No. PP, server menarik semua
 *    item sisa dari PP tersebut ke sc_tmp.voidpp_dtl.
 *  - Yang bisa diedit pada baris tersimpan hanya Qty (validasi sisa oleh server).
 *
 * Endpoint (tidak ada perubahan database):
 *  - POST purchase/trans/list_tmp_voidpp_dtl_grid
 *  - POST purchase/trans/saveVoidPPDetail      (mode add: docnopp; mode edit: idurut+uniqueid+qty)
 *  - POST purchase/trans/delete_voidpp_detail  (ids = idurut[])
 *  - POST api/globalmodule/list_pp
 * ========================================================================= */

var VPP_GRID = {
    rows: 'purchase/trans/list_tmp_voidpp_dtl_grid',
    save: 'purchase/trans/saveVoidPPDetail',
    del: 'purchase/trans/delete_voidpp_detail'
};

var vppGridState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' },
    editing: false,
    saving: false,
    loaded: false
};

var vppGridLastKey = '';

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function vppGridExists() {
    return $('#vppGrid').length > 0;
}

function vppGridBody() {
    return $('#vppGridBody');
}

function vppGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
}

function vppGridNum(value) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(value)) || 0;
    }

    return Number(String(value === null || value === undefined ? '' : value).replace(/,/g, '')) || 0;
}

function vppGridDec(value, dec) {
    var n = vppGridNum(value);
    var d = (dec === null || dec === undefined) ? 4 : dec;

    return n.toLocaleString('en-US', {
        minimumFractionDigits: d,
        maximumFractionDigits: d
    });
}

function vppGridFormatNumberInput(el, dec) {
    var opts = { maxDecimals: (dec === null || dec === undefined) ? 4 : dec };

    if (typeof jaccseparator === 'function') {
        try {
            jaccseparator(el, opts);
        } catch (e) {
            /* abaikan */
        }

        return;
    }

    if (typeof _jtsseparator === 'function') {
        try {
            _jtsseparator(el);
        } catch (e2) {
            /* abaikan */
        }
    }
}

function vppGridNormalizeNumberInput(el, dec) {
    if (!el) {
        return;
    }

    var raw = $.trim(String(el.value === null || el.value === undefined ? '' : el.value));

    if (raw === '') {
        return;
    }

    el.value = vppGridDec(raw, (dec === null || dec === undefined) ? 4 : dec);
    vppGridFormatNumberInput(el, dec);
}

function vppGridToast(message, icon) {
    Swal.fire({
        toast: true,
        position: 'bottom-end',
        icon: icon || 'success',
        title: message,
        showConfirmButton: false,
        timer: 1600,
        timerProgressBar: true
    });
}

function vppGridAlert(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan',
        text: message
    });
}

function vppGridDocno() {
    var prefix = $.trim($('#prefix').val() || '').toUpperCase();
    var infix = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '').toUpperCase();

    /* Legacy saveVoidPPDetail menyusun docno dari prefix/infix/suffix
       (suffix bisa berubah setelah loadNextSuffixVoidPP). */
    if (prefix !== '' && infix !== '' && suffix !== '') {
        return prefix.padEnd(3, ' ') + '/' + infix + '/' + suffix;
    }

    return $.trim($('#docno').val() || '');
}

function vppGridDropdownParent() {
    var $parent = $('.corp-form-container').first();

    return $parent.length ? $parent : $(document.body);
}

function vppGridHeader(field) {
    return $.trim($(field).val() || '');
}

/* ------------------------------------------------------------------ */
/* AUTOFILL CABANG / JOB (sama dengan Add PP)                          */
/* ------------------------------------------------------------------ */
function vppGridNormalizeBranchKey(name) {
    return (name || '').toString().toUpperCase().replace(/[^A-Z0-9]/g, '');
}

function vppGridCanonicalBranchKey(name) {
    var key = vppGridNormalizeBranchKey(name);

    var aliases = {
        'PLANI': 'PLANTI',
        'PLAN1': 'PLANTI',
        'PLANT1': 'PLANTI',
        'PLANII': 'PLANTII',
        'PLAN2': 'PLANTII',
        'PLANT2': 'PLANTII',
        'PTJATIMTAMANSTEEL': 'PTJATIMTAMANSTEELMFG'
    };

    return aliases[key] || key;
}

function vppGridFindBranchByName(keyword, callback) {
    keyword = (keyword || '').toString().trim();

    if (keyword === '') {
        callback(null);
        return;
    }

    function pick(items) {
        var expected = vppGridCanonicalBranchKey(keyword);

        for (var i = 0; i < items.length; i++) {
            var name = items[i].nmbranch || items[i].text || '';

            if (vppGridCanonicalBranchKey(name) === expected) {
                return items[i];
            }
        }

        return null;
    }

    $.ajax({
        type: 'POST',
        url: HOST_URL + 'api/globalmodule/list_branchjob',
        data: {
            _search_: keyword,
            _page_: 1,
            _perpage_: 50,
            _draw_: true,
            _start_: 1
        },
        dataType: 'json'
    }).done(function (data) {
        var items = (data && data.items) ? data.items : [];
        var match = pick(items);

        if (match) {
            callback(match);
            return;
        }

        $.ajax({
            type: 'POST',
            url: HOST_URL + 'api/globalmodule/list_branchjob',
            data: {
                _search_: '',
                _page_: 1,
                _perpage_: 100,
                _draw_: true,
                _start_: 1
            },
            dataType: 'json'
        }).done(function (allData) {
            var allItems = (allData && allData.items) ? allData.items : [];
            callback(pick(allItems));
        }).fail(function () {
            callback(null);
        });
    }).fail(function () {
        callback(null);
    });
}

function vppGridFindBranch(branchId, branchName, callback) {
    if ($.trim(String(branchId || '')) !== '') {
        $.ajax({
            type: 'GET',
            url: HOST_URL + 'api/globalmodule/list_branchjob',
            data: { var: branchId },
            dataType: 'json'
        }).done(function (data) {
            var items = (data && data.items) ? data.items : [];

            if (items.length > 0) {
                callback(items[0]);
                return;
            }

            vppGridFindBranchByName(branchName, callback);
        }).fail(function () {
            vppGridFindBranchByName(branchName, callback);
        });

        return;
    }

    vppGridFindBranchByName(branchName, callback);
}

/**
 * Kode cabang untuk parameter `_paramglobal_` pada api/globalmodule/list_pp.
 * Legacy memakai variabel global defaultInitialPP yang diisi saat Cabang berubah.
 */
function vppGridApplyInitialBranch(item, canChoose, fireChange) {
    var $cabang = $('#cabang');

    if (!$cabang.length || !item) {
        return;
    }

    var branchId = (item.id || item.idbranch || '').toString().trim();
    var branchName = (item.nmbranch || item.text || '').toString().trim();

    if (branchId === '') {
        return;
    }

    if (branchName === '') {
        branchName = branchId;
    }

    var optionExists = $cabang.find('option').filter(function () {
        return ($(this).val() || '').toString() === branchId;
    }).length > 0;

    if (canChoose) {
        if (!optionExists) {
            $cabang.append(new Option(branchName, branchId, true, true));
        } else {
            $cabang.val(branchId);
        }

        $cabang.prop('disabled', false);
    } else {
        $cabang.empty();
        $cabang.append(new Option(branchName, branchId, true, true));
        $cabang.prop('disabled', true);
    }

    if (fireChange === false) {
        $cabang.trigger('change.select2');
    } else {
        $cabang.trigger('change');
    }

    if ($cabang.prop('disabled')) {
        $cabang
            .next('.select2-container')
            .find('.select2-selection__clear')
            .remove();
    }
}

function vppGridInitBranchAutofill() {
    var $cabang = $('#cabang');

    if (!$cabang.length) {
        return;
    }

    var hasDraftDoc = $.trim(String($('#docno').val() || '')) !== '';
    var draftCabang = $.trim(String($cabang.attr('data-draft-cabang') || ''));

    var sessionBranchId = $.trim(String($cabang.attr('data-session-branch-id') || ''));
    var sessionBranchName = $.trim(String($cabang.attr('data-session-branch-name') || ''));
    var canChooseBranch = String($cabang.attr('data-can-choose-branch') || '0') === '1';

    var initialBranchId = draftCabang !== '' ? draftCabang : sessionBranchId;
    var initialBranchName = draftCabang !== '' ? '' : sessionBranchName;

    /* draft / user non-PT => cabang dikunci */
    var lockBranch = !canChooseBranch || hasDraftDoc;

    vppGridFindBranch(initialBranchId, initialBranchName, function (item) {
        if (!item) {
            if (!lockBranch) {
                return;   /* PT JATIM TAMAN STEEL: biarkan pilih manual */
            }

            if (initialBranchId !== '') {
                item = {
                    id: initialBranchId,
                    nmbranch: initialBranchName || initialBranchId
                };
            } else {
                Swal.fire({
                    title: 'Peringatan',
                    text: 'Cabang / Job user login tidak ditemukan. Silakan hubungi IT.',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });

                return;
            }
        }

        /* nomor dokumen hanya digenerate ulang bila belum ada draft */
        vppGridApplyInitialBranch(item, !lockBranch, !hasDraftDoc);
    });

    /* form final dikirim native: select disabled tidak ikut ter-POST */
    $(document).off('submit.vppbranch', '#formVoidPP').on('submit.vppbranch', '#formVoidPP', function () {
        if ($('#cabang').prop('disabled')) {
            $('#cabang').prop('disabled', false);
        }
    });
}

function vppGridPpCode() {
    var code = (typeof defaultInitialPP !== 'undefined' && defaultInitialPP !== null)
        ? $.trim(String(defaultInitialPP))
        : '';

    if (code === '' && typeof currentKodeSuffix !== 'undefined' && currentKodeSuffix !== null) {
        code = $.trim(String(currentKodeSuffix));
    }

    if (code === '') {
        var id = $.trim(String($('#cabang').val() || ''));

        if (id === '01') {
            code = 'PT';
        } else if (id === '01.01') {
            code = 'PA';
        } else if (id !== '') {
            code = 'PB';
        }
    }

    return code;
}

function vppGridIsEditing() {
    return $.trim(String(vppGridState.editing === false ? '' : (vppGridState.editing || ''))) !== '';
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function vppGridLoadRows(after) {
    if (!vppGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + VPP_GRID.rows,
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            vppGridState.rows = (res && res.items) ? res.items : [];
            vppGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function () {
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail Void PP tidak dapat dimuat.'
            });

            dfd.reject();
        }
    });

    return dfd.promise();
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function vppGridEmptyRow() {
    return '' +
        '<tr class="vpp-empty-row"><td colspan="9" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada data detail. ' +
        '   Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>), lalu pilih <b>No. PP</b> untuk menarik item.' +
        '</td></tr>';
}

function vppGridSavedRow(row) {
    var idurut = vppGridEsc(row.idurut);
    var qty = vppGridNum(row.qty);

    return '' +
        '<tr class="vpp-row-saved" tabindex="0" data-idurut="' + idurut + '"' +
        '    data-docnopp="' + vppGridEsc($.trim(row.docnopp || '')) + '"' +
        '    data-uniqueid="' + vppGridEsc($.trim(row.uniqueid || '')) + '"' +
        '    data-idbarang="' + vppGridEsc($.trim(row.idbarang || '')) + '"' +
        '    data-nmbarang="' + vppGridEsc($.trim(row.nmbarang || '')) + '"' +
        '    data-capexno="' + vppGridEsc($.trim(row.capexno || '')) + '"' +
        '    data-unit="' + vppGridEsc($.trim(row.unit || '')) + '"' +
        '    data-qty="' + qty + '"' +
        '    data-description="' + vppGridEsc($.trim(row.description || '')) + '">' +
        '  <td class="vpp-col-no"><input type="checkbox" class="row-check" value="' + idurut + '"></td>' +
        '  <td title="' + vppGridEsc(row.docnopp) + '">' + vppGridEsc($.trim(row.docnopp || '')) + '</td>' +
        '  <td title="' + vppGridEsc(row.idbarang) + '">' + vppGridEsc($.trim(row.idbarang || '')) + '</td>' +
        '  <td title="' + vppGridEsc(row.nmbarang) + '"><span class="vpp-readonly-text">' + vppGridEsc($.trim(row.nmbarang || '')) + '</span></td>' +
        '  <td>' + vppGridEsc($.trim(row.capexno || '')) + '</td>' +
        '  <td class="text-center">' + vppGridEsc($.trim(row.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="vpp-readonly-number">' + vppGridDec(qty, 4) + '</span></td>' +
        '  <td title="' + vppGridEsc(row.description) + '"><span class="vpp-readonly-text">' + vppGridEsc($.trim(row.description || '')) + '</span></td>' +
        '  <td class="vpp-col-aksi">' +
        '      <button type="button" class="vpp-btn vpp-btn-edit" data-act="edit" title="Edit Qty (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

function vppGridSortIndicator() {
    $('#vppGrid thead th.vpp-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('vpp-sort-asc vpp-sort-desc');

        if ($th.data('key') === vppGridState.sort.key) {
            $th.addClass(vppGridState.sort.dir === 'asc' ? 'vpp-sort-asc' : 'vpp-sort-desc');
        }
    });
}

function vppGridVisibleRows() {
    var rows = (vppGridState.rows || []).slice();
    var term = $.trim(String(vppGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopp, r.idbarang, r.nmbarang, r.capexno, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = vppGridState.sort.key;

    if (key) {
        var dir = (vppGridState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty') {
                return (vppGridNum(a.qty) - vppGridNum(b.qty)) * dir;
            }

            var av = $.trim(String(a[key] === null || a[key] === undefined ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] === null || b[key] === undefined ? '' : b[key])).toUpperCase();

            if (av === bv) {
                return 0;
            }

            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function vppGridTotals() {
    var qty = 0;

    $.each(vppGridState.rows || [], function (i, r) {
        qty += vppGridNum(r.qty);
    });

    $('#totalQty').text(vppGridDec(qty, 4));
    $('#vppDetailTotalRow').text((vppGridState.rows || []).length);

    var checked = vppGridBody().find('.row-check:checked').length;
    var total = vppGridBody().find('.row-check').length;

    $('#checkAll')
        .prop('checked', total > 0 && total === checked)
        .prop('indeterminate', checked > 0 && checked < total);

    $('#btnVppDetailDelete').prop('disabled', checked === 0);
}

function vppGridApply() {
    if (!vppGridExists()) {
        return;
    }

    var $body = vppGridBody();
    var $editor = $body.children('tr.vpp-row-draft').detach();

    $body.empty();

    $.each(vppGridVisibleRows(), function (i, row) {
        if (vppGridState.editing && String(row.idurut) === String(vppGridState.editing)) {
            return;
        }

        $body.append(vppGridSavedRow(row));
    });

    if ($editor.length) {
        $body.append($editor);
    } else if (vppGridState.editing) {
        var editRow = null;

        $.each(vppGridState.rows || [], function (i, r) {
            if (String(r.idurut) === String(vppGridState.editing)) {
                editRow = r;
                return false;
            }
        });

        if (editRow) {
            var $edit = vppGridEditorRow(editRow);
            $body.append($edit);
            vppGridInitEditorRow($edit, editRow);
        } else {
            vppGridState.editing = false;
        }
    }

    if (!$body.children('tr').length) {
        $body.append(vppGridEmptyRow());
    }

    vppGridSortIndicator();
    vppGridTotals();
    $('#vppGrid').toggleClass('vpp-grid-editing', vppGridIsEditing());
}


/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function vppGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    var $tr = $('<tr class="vpp-row-draft"></tr>')
        .attr('data-idurut', data.idurut || '')
        .attr('data-docnopp', $.trim(data.docnopp || ''))
        .attr('data-uniqueid', $.trim(data.uniqueid || ''))
        .attr('data-idbarang', $.trim(data.idbarang || ''))
        .attr('data-nmbarang', $.trim(data.nmbarang || ''))
        .attr('data-capexno', $.trim(data.capexno || ''))
        .attr('data-unit', $.trim(data.unit || ''))
        .attr('data-description', $.trim(data.description || ''))
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .toggleClass('vpp-row-edit', isEdit);

    /* 1. penanda mode */
    $tr.append($('<td class="vpp-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    /* 2. PP : select2 saat tambah, readonly saat edit */
    var $ppCell = $('<td class="vpp-cell vpp-cell-pp"></td>');

    if (isEdit) {
        $ppCell.append($('<input type="text" class="vpp-cell-input" data-field="docnopp" readonly tabindex="-1">')
            .val($.trim(data.docnopp || '')));
    } else {
        $ppCell.append($('<select class="vpp-pp vpp-input" data-field="docnopp" style="width:100%"></select>'));
    }

    $tr.append($ppCell);

    /* 3. ID barang */
    $tr.append($('<td class="vpp-cell"></td>').append(
        $('<input type="text" class="vpp-cell-input" data-field="idbarang" readonly tabindex="-1">')
            .val($.trim(data.idbarang || ''))
    ));

    /* 4. nama barang */
    $tr.append($('<td class="vpp-cell"></td>').append(
        $('<input type="text" class="vpp-cell-input" data-field="nmbarang" readonly tabindex="-1">')
            .val($.trim(data.nmbarang || ''))
    ));

    /* 5. no. capex */
    $tr.append($('<td class="vpp-cell"></td>').append(
        $('<input type="text" class="vpp-cell-input" data-field="capexno" readonly tabindex="-1">')
            .val($.trim(data.capexno || ''))
    ));

    /* 6. satuan */
    $tr.append($('<td class="vpp-cell"></td>').append(
        $('<input type="text" class="vpp-cell-input text-center" data-field="unit" readonly tabindex="-1">')
            .val($.trim(data.unit || ''))
    ));

    /* 7. qty : hanya kolom ini yang editable saat mode edit */
    if (isEdit) {
        $tr.append($('<td class="vpp-cell"></td>').append(
            $('<input type="text" class="vpp-cell-input text-end vpp-num vpp-input" data-field="qty" data-dec="4" placeholder="0.0000">')
                .val(vppGridDec(data.qty, 4))
        ));
    } else {
        $tr.append($('<td class="vpp-cell"></td>').append(
            $('<input type="text" class="vpp-cell-input text-end" data-field="qty" readonly tabindex="-1" placeholder="0.0000">')
        ));
    }

    /* 8. keterangan */
    $tr.append($('<td class="vpp-cell"></td>').append(
        $('<input type="text" class="vpp-cell-input" data-field="description" readonly tabindex="-1">')
            .val($.trim(data.description || ''))
    ));

    /* 9. aksi */
    var $act = $('<td class="vpp-col-aksi"></td>');

    $act.append('<button type="button" class="vpp-btn vpp-btn-save" data-act="save" title="Simpan (Ctrl + E / Enter / Tab di kolom terakhir)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="vpp-btn vpp-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

/* ------------------------------------------------------------------ */
/* INISIALISASI EDITOR                                                */
/* ------------------------------------------------------------------ */
/* Kolom enabled terakhir sebelum kolom Aksi (Tab = simpan). */
function vppGridLastEnabled($tr) {
    return $tr.find('select.vpp-pp, input.vpp-input').filter(function () {
        if (this.disabled || this.readOnly) {
            return false;
        }

        if ($(this).is('select')) {
            return true;
        }

        if ($(this).attr('tabindex') === '-1') {
            return false;
        }

        return true;
    }).last();
}

function vppGridIsLastEnabled($tr, el) {
    var $last = vppGridLastEnabled($tr);

    return $last.length > 0 && $last[0] === el;
}

function vppGridInitEditorRow($tr, data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    $tr.off('.vppgrid');

    if (isEdit) {
        $tr.on('keydown.vppgrid', 'input.vpp-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                vppGridSaveRow($tr);
                return;
            }

            /* Tab di kolom enabled terakhir (sebelum Aksi) = simpan */
            if (e.key === 'Tab' && !e.shiftKey && vppGridIsLastEnabled($tr, this)) {
                e.preventDefault();
                vppGridSaveRow($tr);
            }
        });

        $tr.on('input.vppgrid', 'input.vpp-num', function () {
            vppGridFormatNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        $tr.on('blur.vppgrid change.vppgrid', 'input.vpp-num', function () {
            vppGridNormalizeNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });
    } else {
        vppGridInitPpSelect($tr);
    }

    /* Tab pada Select2 (No. PP) yang menjadi kolom enabled terakhir = simpan */
    $tr.on('keydown.vppgrid', '.select2-selection', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) {
            return;
        }

        var $select = $tr.find('select.vpp-pp');

        if (!$select.length || !vppGridIsLastEnabled($tr, $select[0])) {
            return;
        }

        e.preventDefault();

        if ($.trim(String($select.val() || '')) === '') {
            $tr.find('[data-act="save"]').trigger('focus');
            return;
        }

        vppGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="save"]', function () {
        vppGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="cancel"]', function () {
        vppGridCancelEditor($tr);
    });
}


/* ------------------------------------------------------------------ */
/* SELECT2: NO. PP                                                    */
/* ------------------------------------------------------------------ */
function vppGridSelect2SearchField($select) {
    var $search = $();
    var inst = $select && $select.length ? $select.data('select2') : null;

    if (inst && inst.$dropdown) {
        $search = inst.$dropdown.find('.select2-search__field');
    }

    if (!$search.length) {
        $search = $('.select2-dropdown .select2-search__field:visible').last();
    }

    if (!$search.length) {
        $search = $('.select2-search__field:visible').last();
    }

    return $search;
}

function vppGridFocusSearchOf($select) {
    var $search = vppGridSelect2SearchField($select);

    if (!$search.length) {
        return false;
    }

    try {
        $search.trigger('focus');
    } catch (e) {
        /* abaikan */
    }

    if (document.activeElement !== $search[0] && typeof $search[0].focus === 'function') {
        try {
            $search[0].focus();
        } catch (e2) {
            /* abaikan */
        }
    }

    return true;
}

function vppGridOpenSelect2($select) {
    if (!$select || !$select.length) {
        return;
    }

    if (!$.contains(document, $select[0])) {
        return;
    }

    if (!$select.hasClass('select2-hidden-accessible')) {
        return;
    }

    var inst = $select.data('select2');

    if (!(inst && typeof inst.isOpen === 'function' && inst.isOpen())) {
        $select.select2('open');
    }

    var focusSearch = function () {
        vppGridFocusSearchOf($select);
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
}

function vppGridInitPpSelect($tr) {
    var $pp = $tr.find('.vpp-pp');

    if (!$pp.length) {
        return;
    }

    if ($pp.data('select2')) {
        $pp.select2('destroy');
    }

    $pp.empty();

    $pp.select2({
        placeholder: 'Ketik minimal 2 karakter untuk mencari PP...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 2,
        dropdownParent: vppGridDropdownParent(),
        language: {
            inputTooShort: function () {
                return 'Ketik minimal 2 karakter untuk mencari PP...';
            },
            noResults: function () {
                return 'PP tidak ditemukan.';
            },
            searching: function () {
                return 'Mencari...';
            }
        },
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_pp',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var code = vppGridPpCode();

                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 2,
                    _paramglobal_: code,
                    _parameterx_: code,
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                var results = $.map(data.items || [], function (it) {
                    var docno = $.trim(String(it.docno || it.id || ''));
                    var ket = $.trim(String(it.keterangan || ''));

                    return {
                        id: docno,
                        text: docno + (ket !== '' ? ' - ' + ket : ''),
                        docno: docno,
                        keterangan: ket
                    };
                });

                return {
                    results: results,
                    pagination: { more: (params.page * 30) < (data.total_count || 0) }
                };
            },
            cache: false
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: function (repo) {
            if (repo.loading) {
                return repo.text;
            }

            return "<div>" + vppGridEsc(repo.docno || repo.id) +
                (repo.keterangan ? " <i class='fa fa-circle-o'></i> " + vppGridEsc(repo.keterangan) : '') +
                "</div>";
        },
        templateSelection: function (repo) {
            return repo.docno || repo.text;
        }
    })
        .off('.vppgrid')
        .on('select2:select.vppgrid', function (e) {
            var it = e.params.data || {};

            $tr.attr('data-docnopp', $.trim(String(it.docno || it.id || '')));

            /* setelah PP dipilih, kembalikan fokus ke Select2 (kolom terakhir),
               sehingga Tab berikutnya = simpan otomatis */
            window.setTimeout(function () {
                var inst = $pp.data('select2');

                if (inst && inst.$selection) {
                    inst.$selection.trigger('focus');
                }
            }, 0);
        })
        .on('select2:clear.vppgrid', function () {
            $tr.attr('data-docnopp', '');
        });

    /* guard: jangan buka daftar PP bila Cabang belum dipilih
       (parameter _paramglobal_ list_pp wajib terisi kode cabang) */
    $pp.off('select2:opening.vppguard').on('select2:opening.vppguard', function (e) {
        if (vppGridPpCode() === '') {
            e.preventDefault();
            vppGridAlert('Pilih Cabang / Job terlebih dahulu.');
            $('#cabang').trigger('focus');
        }
    });

    window.setTimeout(function () {
        vppGridOpenSelect2($pp);
    }, 60);
}

/* setiap dropdown Select2 dibuka (klik / Tab / program) -> fokus kotak search */
$(document).off('select2:open.vppgrid').on('select2:open.vppgrid', function (e) {
    var $select = $(e.target);

    var focusSearch = function () {
        if ($select.length && $select.hasClass('select2-hidden-accessible')) {
            vppGridFocusSearchOf($select);
        }
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
});

/* TAB di kotak search Select2 grid -> tutup dropdown (aksi berikutnya via tombol simpan) */
$(document).off('keydown.vppgridsearchtab', '.select2-search__field')
    .on('keydown.vppgridsearchtab', '.select2-search__field', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) {
            return;
        }

        var $open = $('#vppGrid .select2-container--open');

        if (!$open.length) {
            return;
        }

        var $select = $open.first().prev('select.select2-hidden-accessible');

        if (!$select.length) {
            return;
        }

        e.preventDefault();

        try {
            $select.select2('close');
        } catch (err) {
            /* abaikan */
        }

        var $row = $select.closest('tr');

        /* Tab setelah memilih PP = simpan otomatis (PP = kolom enabled terakhir) */
        if ($.trim(String($select.val() || '')) !== '') {
            vppGridSaveRow($row);
            return;
        }

        var inst = $select.data('select2');

        if (inst && inst.$selection) {
            inst.$selection.trigger('focus');
            return;
        }

        $row.find('[data-act="save"]').trigger('focus');
    });


/* ------------------------------------------------------------------ */
/* SIMPAN BARIS (mode add = tarik PP, mode edit = update qty)          */
/* ------------------------------------------------------------------ */
function vppGridValidateHeader() {
    if (vppGridHeader('#cabang') === '') {
        vppGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return false;
    }

    if (vppGridHeader('#docdate') === '') {
        vppGridAlert('Tanggal Void PP wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (vppGridDocno() === '') {
        vppGridAlert('No. Jurnal belum lengkap. Periksa prefix / infix / suffix.');
        return false;
    }

    return true;
}

function vppGridSaveRow($tr) {
    if (!vppGridExists() || !$tr || !$tr.length || vppGridState.saving) {
        return;
    }

    var idurut = $.trim(String($tr.attr('data-idurut') || ''));
    var isEdit = idurut !== '';

    if (!vppGridValidateHeader()) {
        return;
    }

    var docno = vppGridDocno();
    var fd = new FormData();

    fd.append('docno', docno);
    fd.append('docdate', vppGridHeader('#docdate'));
    fd.append('cabang', vppGridHeader('#cabang'));
    fd.append('pemohon', vppGridHeader('#pemohon'));

    if (isEdit) {
        var qty = vppGridNum($tr.find('input[data-field="qty"]').val());

        if (!(qty > 0)) {
            vppGridAlert('Qty void wajib diisi dan harus lebih besar dari 0.');
            return;
        }

        fd.append('idurut', idurut);
        fd.append('uniqueid', $.trim(String($tr.attr('data-uniqueid') || '')));
        fd.append('docnopp', $.trim(String($tr.attr('data-docnopp') || '')));
        fd.append('qty', qty.toFixed(4));
    } else {
        var docnopp = $.trim(String($tr.attr('data-docnopp') || ''));

        if (docnopp === '') {
            vppGridAlert('Pilih No. PP terlebih dahulu.');
            vppGridFocusSearchOf($tr.find('.vpp-pp'));
            return;
        }

        fd.append('docnopp', docnopp);
    }

    vppGridState.saving = true;
    $tr.addClass('vpp-row-busy');

    $.ajax({
        url: HOST_URL + VPP_GRID.save,
        type: 'POST',
        data: fd,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function (res) {
            vppGridState.saving = false;
            $tr.removeClass('vpp-row-busy');

            if (!res || !res.success) {
                vppGridAlert((res && res.message) ? res.message : 'Gagal menyimpan detail Void PP.');
                return;
            }

            var msg = res.message || (isEdit ? 'Qty void diperbarui.' : 'Detail PP berhasil ditarik.');
            vppGridToast(msg, isEdit ? 'success' : 'info');

            /* header pertama kali dibuat server -> refresh halaman */
            if (res.reload === true) {
                if (typeof allowPPLeave === 'function') {
                    allowPPLeave();
                }

                window.location.reload();
                return;
            }

            vppGridState.editing = false;
            vppGridBody().children('tr.vpp-row-draft').remove();

            vppGridLoadRows(function () {
                vppGridApply();

                var $lastSaved = vppGridBody().find('tr.vpp-row-saved').last();

                if ($lastSaved.length) {
                    $lastSaved.trigger('focus');
                }
            });
        },
        error: function (xhr) {
            vppGridState.saving = false;
            $tr.removeClass('vpp-row-busy');

            console.error(xhr.responseText);
            vppGridAlert('Terjadi kesalahan server saat menyimpan detail Void PP.');
        }
    });
}


/* ------------------------------------------------------------------ */
/* HAPUS + EDIT                                                       */
/* ------------------------------------------------------------------ */
function vppGridCheckedIds() {
    return vppGridBody().find('.row-check:checked').map(function () {
        return $(this).val();
    }).get();
}

function vppGridDeleteChecked() {
    var ids = vppGridCheckedIds();

    if (ids.length === 0) {
        vppGridAlert('Pilih baris yang akan dihapus.');
        return;
    }

    Swal.fire({
        title: 'Konfirmasi',
        text: 'Hapus ' + ids.length + ' baris detail terpilih?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        $.ajax({
            url: HOST_URL + VPP_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: ids },
            success: function (res) {
                if (!res || !res.status) {
                    vppGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail Void PP.');
                    return;
                }

                vppGridToast('Detail dihapus.');
                vppGridState.editing = false;
                vppGridBody().children('tr.vpp-row-draft').remove();

                vppGridLoadRows(function () {
                    vppGridApply();
                });
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                vppGridAlert('Terjadi kesalahan server saat menghapus detail Void PP.');
            }
        });
    });
}

function vppGridEditChecked() {
    var ids = vppGridCheckedIds();

    if (ids.length === 0) {
        vppGridAlert('Pilih satu baris yang akan diedit.');
        return;
    }

    if (ids.length > 1) {
        vppGridAlert('Edit hanya boleh satu baris.');
        return;
    }

    vppGridEditRow(ids[0]);
}

function vppGridEditRow(idurut) {
    var row = null;

    $.each(vppGridState.rows || [], function (i, r) {
        if (String(r.idurut) === String(idurut)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    vppGridBody().children('tr.vpp-row-draft').remove();

    vppGridState.editing = String(row.idurut);
    vppGridApply();

    var $editor = vppGridBody().children('tr.vpp-row-draft').last();
    var $qty = $editor.find('input[data-field="qty"]');

    if ($qty.length) {
        $qty.trigger('focus').trigger('select');
    }
}

function vppGridCancelEditor($tr) {
    vppGridState.editing = false;

    if ($tr && $tr.length) {
        $tr.remove();
    }

    vppGridApply();
}

function vppGridAddDraft(focus) {
    var $body = vppGridBody();
    var $editor = $body.children('tr.vpp-row-draft').last();

    if ($editor.length) {
        if (focus) {
            vppGridOpenSelect2($editor.find('.vpp-pp'));
        }

        return;
    }

    vppGridState.editing = false;

    if ($.trim(String($('#cabang').val() || '')) === '') {
        vppGridAlert('Cabang harus dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return;
    }

    $body.find('tr.vpp-empty-row').remove();

    var $draft = vppGridEditorRow({});
    $body.append($draft);
    vppGridInitEditorRow($draft, {});

    vppGridTotals();
    $('#vppGrid').toggleClass('vpp-grid-editing', vppGridIsEditing());

    if (focus) {
        var $pp = $draft.find('.vpp-pp');

        if ($pp.length) {
            vppGridOpenSelect2($pp);
        }
    }
}


/* ------------------------------------------------------------------ */
/* SHORTCUT                                                           */
/* ------------------------------------------------------------------ */
function vppGridShortcutBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

$(document).off('keydown.vppgshortcut').on('keydown.vppgshortcut', function (e) {
    if (!vppGridExists() || vppGridShortcutBlocked()) {
        return;
    }

    var key = (e.key || '').toLowerCase();

    if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
        e.preventDefault();
        vppGridAddDraft(true);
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
        vppGridAddDraft(true);
        return;
    }

    if (key === 'e') {
        var $editor = vppGridBody().children('tr.vpp-row-draft').last();

        if ($editor.length) {
            vppGridSaveRow($editor);
        } else {
            vppGridEditChecked();
        }

        return;
    }

    vppGridDeleteChecked();
});

/* ------------------------------------------------------------------ */
/* ESC = tutup dropdown Select2 + batalkan baris editor               */
/* ------------------------------------------------------------------ */
function vppGridCloseOpenSelect2() {
    $('#vppGrid select.select2-hidden-accessible').each(function () {
        var $select = $(this);
        var inst = $select.data('select2');

        if (inst && typeof inst.isOpen === 'function' && inst.isOpen()) {
            try {
                $select.select2('close');
            } catch (e) {
                /* abaikan */
            }
        }
    });
}

if (!window.vppGridEscCaptureBound) {
    window.vppGridEscCaptureBound = true;

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !vppGridExists()) {
            return;
        }

        if ($('.modal.show').length || $('.swal2-container').length) {
            return;
        }

        var $target = $(e.target);
        var gridOpen = $('#vppGrid .select2-container--open').length > 0;
        var fromGrid = $target.closest('#vppGrid').length > 0 || gridOpen;

        if (!fromGrid) {
            return;
        }

        var $editor = vppGridBody().children('tr.vpp-row-draft').last();

        if (!$editor.length) {
            return;
        }

        e.preventDefault();

        vppGridCloseOpenSelect2();
        vppGridCancelEditor($editor);
    }, true);
}

/* ------------------------------------------------------------------ */
/* PANAH ATAS/BAWAH + SPACE                                           */
/* ------------------------------------------------------------------ */
$(document).off('keydown.vppgridnav', '#vppGrid').on('keydown.vppgridnav', '#vppGrid', function (e) {
    var $target = $(e.target);

    if (vppGridShortcutBlocked()) {
        return;
    }

    if ($target.is('input.vpp-input, textarea, select, .select2-search__field')) {
        return;
    }

    if ($('#vppGrid .select2-container--open').length) {
        return;
    }

    var $checks = vppGridBody().find('tr.vpp-row-saved .row-check');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!$checks.length) {
            return;
        }

        e.preventDefault();

        var $row = $target.closest('tr.vpp-row-saved');
        var idx = $row.length ? $checks.index($row.find('.row-check')) : $checks.index($target);

        if (idx < 0) {
            idx = (e.key === 'ArrowDown') ? -1 : $checks.length;
        }

        idx += (e.key === 'ArrowDown') ? 1 : -1;

        if (idx < 0) {
            idx = 0;
        }

        if (idx >= $checks.length) {
            idx = $checks.length - 1;
        }

        $checks.eq(idx).trigger('focus');
        return;
    }

    if (e.key === ' ' || e.key === 'Spacebar') {
        if ($target.is('button, a')) {
            return;
        }

        var $cb = $target.is('.row-check')
            ? $target
            : $target.closest('tr.vpp-row-saved').find('.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});


/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
function vppGridEditorDirty($tr) {
    if (!$tr || !$tr.length) {
        return false;
    }

    if ($.trim(String($tr.attr('data-idurut') || '')) !== '') {
        return true;
    }

    return $.trim(String($tr.attr('data-docnopp') || '')) !== ''
        || $.trim(String($tr.find('.vpp-pp').val() || '')) !== '';
}

$(function () {
    if (!vppGridExists()) {
        return;
    }

    $(document).off('keydown.vppgridkeytrack').on('keydown.vppgridkeytrack', function (e) {
        vppGridLastKey = e.key;
    });

    /* tombol header */
    $('#btnVppDetailInput').off('click.vppgrid').on('click.vppgrid', function () {
        vppGridAddDraft(true);
    });

    $('#btnVppDetailDelete').off('click.vppgrid').on('click.vppgrid', function () {
        vppGridDeleteChecked();
    });

    if (window.bootstrap && window.bootstrap.Tooltip) {
        $('.header-actions [data-bs-toggle="tooltip"]').each(function () {
            if (!window.bootstrap.Tooltip.getInstance(this)) {
                new window.bootstrap.Tooltip(this, {
                    placement: 'bottom',
                    container: 'body'
                });
            }
        });
    }

    /* TAB dari field terakhir header (Tanggal) langsung masuk ke grid */
    $('#docdate').off('keydown.vppgridtab').on('keydown.vppgridtab', function (e) {
        if (e.key === 'Tab' && !e.shiftKey) {
            e.preventDefault();
            vppGridAddDraft(true);
        }
    });

    /* search */
    $('#vppGridSearch').off('input.vppgrid').on('input.vppgrid', function () {
        vppGridState.search = $(this).val();
        vppGridApply();
    });

    /* sort */
    $('#vppGrid thead').off('click.vppgrid', 'th.vpp-sortable')
        .on('click.vppgrid', 'th.vpp-sortable', function () {
            var key = $(this).data('key');

            if (!key) {
                return;
            }

            if (vppGridState.sort.key === key) {
                vppGridState.sort.dir = (vppGridState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                vppGridState.sort.key = key;
                vppGridState.sort.dir = 'asc';
            }

            vppGridApply();
        });

    /* check all */
    $('#vppGrid thead').off('change.vppgrid', '#checkAll')
        .on('change.vppgrid', '#checkAll', function () {
            vppGridBody().find('.row-check').prop('checked', this.checked);
            vppGridTotals();
        });

    vppGridBody().off('change.vppgrid', '.row-check').on('change.vppgrid', '.row-check', function () {
        vppGridTotals();
    });

    /* klik baris tersimpan */
    vppGridBody().off('click.vppgrid', 'tr.vpp-row-saved')
        .on('click.vppgrid', 'tr.vpp-row-saved', function (e) {
            if ($(e.target).is('input, button, i, a')) {
                return;
            }

            $(this).trigger('focus');

            var $cb = $(this).find('.row-check');
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        });

    /* tombol edit per baris */
    vppGridBody().off('click.vppgrid', '.vpp-btn-edit')
        .on('click.vppgrid', '.vpp-btn-edit', function () {
            vppGridEditRow($(this).closest('tr').data('idurut'));
        });

    /* empty state */
    vppGridBody().off('click.vppgridempty', 'tr.vpp-empty-row')
        .on('click.vppgridempty', 'tr.vpp-empty-row', function () {
            vppGridAddDraft(true);
        });

    $(document).off('keydown.vppgridempty', '#vppGrid tr.vpp-empty-row')
        .on('keydown.vppgridempty', '#vppGrid tr.vpp-empty-row', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                vppGridAddDraft(true);
            }
        });

    /* guard Simpan Final */
    $(document).off('submit.vppgrid', '#formVoidPP').on('submit.vppgrid', '#formVoidPP', function (e) {
        var $editor = vppGridBody().children('tr.vpp-row-draft').last();

        if ($editor.length && vppGridEditorDirty($editor)) {
            e.preventDefault();
            vppGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum Simpan Final.');
            return;
        }

        if (vppGridState.loaded && (vppGridState.rows || []).length === 0) {
            e.preventDefault();
            vppGridAlert('Detail barang belum diisi. Tarik minimal satu No. PP sebelum Simpan Final.');
            return;
        }

        if ($.trim($('#docno').val() || '') === '') {
            e.preventDefault();
            vppGridAlert('No. Jurnal belum terbentuk. Periksa Cabang / Job dan Nomor Jurnal.');
        }
    });

    /* autofill cabang sesuai user login (pola sama dengan Add PP) */
    vppGridInitBranchAutofill();

    /* muat data awal */
    vppGridLoadRows(function () {
        vppGridApply();
    });
});


