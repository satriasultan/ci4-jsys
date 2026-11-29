/* =========================================================================
 * VOID PO (I.P.A.2) - GRID INPUT INLINE (HALAMAN ADD / UPDATE)
 * -------------------------------------------------------------------------
 * Mengganti DataTables + modal #modalDetailVoidPP / #modalUpdateVoidPP.
 *
 * Perbedaan mendasar dengan PP:
 *  - Baris TIDAK diinput per item. User memilih No. PP, server menarik semua
 *    item sisa dari PP tersebut ke sc_tmp.voidpp_dtl.
 *  - Yang bisa diedit pada baris tersimpan hanya Qty (validasi sisa oleh server).
 *
 * Endpoint (tidak ada perubahan database):
 *  - POST purchase/trans/list_tmp_voidpo_dtl_grid
 *  - POST purchase/trans/saveVoidPODetail      (mode add: docnopo; mode edit: idurut+uniqueid+qty)
 *  - POST purchase/trans/delete_voidpo_detail  (ids = idurut[])
 *  - POST api/globalmodule/list_po
 * ========================================================================= */

var VPO_GRID = {
    rows: 'purchase/trans/list_tmp_voidpo_dtl_grid',
    save: 'purchase/trans/saveVoidPODetail',
    del: 'purchase/trans/delete_voidpo_detail'
};

var vpoGridState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' },
    editing: false,
    saving: false,
    loaded: false
};

var vpoGridLastKey = '';

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function vpoGridExists() {
    return $('#vpoGrid').length > 0;
}

function vpoGridBody() {
    return $('#vpoGridBody');
}

function vpoGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
}

function vpoGridNum(value) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(value)) || 0;
    }

    return Number(String(value === null || value === undefined ? '' : value).replace(/,/g, '')) || 0;
}

function vpoGridDec(value, dec) {
    var n = vpoGridNum(value);
    var d = (dec === null || dec === undefined) ? 4 : dec;

    return n.toLocaleString('en-US', {
        minimumFractionDigits: d,
        maximumFractionDigits: d
    });
}

function vpoGridFormatNumberInput(el, dec) {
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

function vpoGridNormalizeNumberInput(el, dec) {
    if (!el) {
        return;
    }

    var raw = $.trim(String(el.value === null || el.value === undefined ? '' : el.value));

    if (raw === '') {
        return;
    }

    el.value = vpoGridDec(raw, (dec === null || dec === undefined) ? 4 : dec);
    vpoGridFormatNumberInput(el, dec);
}

function vpoGridToast(message, icon) {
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

function vpoGridAlert(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan',
        text: message
    });
}

function vpoGridDocno() {
    var prefix = $.trim($('#prefix').val() || '').toUpperCase();
    var infix = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '').toUpperCase();

    /* Legacy saveVoidPODetail menyusun docno dari prefix/infix/suffix
       (suffix bisa berubah setelah loadNextSuffixVoidPP). */
    if (prefix !== '' && infix !== '' && suffix !== '') {
        return prefix.padEnd(3, ' ') + '/' + infix + '/' + suffix;
    }

    return $.trim($('#docno').val() || '');
}

function vpoGridDropdownParent() {
    var $parent = $('.corp-form-container').first();

    return $parent.length ? $parent : $(document.body);
}

function vpoGridHeader(field) {
    return $.trim($(field).val() || '');
}

/* ------------------------------------------------------------------ */
/* AUTOFILL CABANG / JOB (sama dengan Add PP)                          */
/* ------------------------------------------------------------------ */
function vpoGridNormalizeBranchKey(name) {
    return (name || '').toString().toUpperCase().replace(/[^A-Z0-9]/g, '');
}

function vpoGridCanonicalBranchKey(name) {
    var key = vpoGridNormalizeBranchKey(name);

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

function vpoGridFindBranchByName(keyword, callback) {
    keyword = (keyword || '').toString().trim();

    if (keyword === '') {
        callback(null);
        return;
    }

    function pick(items) {
        var expected = vpoGridCanonicalBranchKey(keyword);

        for (var i = 0; i < items.length; i++) {
            var name = items[i].nmbranch || items[i].text || '';

            if (vpoGridCanonicalBranchKey(name) === expected) {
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

function vpoGridFindBranch(branchId, branchName, callback) {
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

            vpoGridFindBranchByName(branchName, callback);
        }).fail(function () {
            vpoGridFindBranchByName(branchName, callback);
        });

        return;
    }

    vpoGridFindBranchByName(branchName, callback);
}

/**
 * Kode cabang untuk parameter `_paramglobal_` pada api/globalmodule/list_po.
 * Legacy memakai variabel global defaultInitialPO yang diisi saat Cabang berubah.
 */
function vpoGridApplyInitialBranch(item, canChoose, fireChange) {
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

function vpoGridInitBranchAutofill() {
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

    vpoGridFindBranch(initialBranchId, initialBranchName, function (item) {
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
        vpoGridApplyInitialBranch(item, !lockBranch, !hasDraftDoc);
    });

    /* form final dikirim native: select disabled tidak ikut ter-POST */
    $(document).off('submit.vppbranch', '#formPO').on('submit.vppbranch', '#formPO', function () {
        if ($('#cabang').prop('disabled')) {
            $('#cabang').prop('disabled', false);
        }
    });
}

function vpoGridPpCode() {
    var code = (typeof defaultInitialPO !== 'undefined' && defaultInitialPO !== null)
        ? $.trim(String(defaultInitialPO))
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

function vpoGridSupCode() {
    var code = (typeof defaultInitialSupPO !== 'undefined' && defaultInitialSupPO !== null)
        ? $.trim(String(defaultInitialSupPO))
        : '';

    if (code === '') {
        code = $.trim(String($('#kdsupplier').val() || ''));
    }

    return code;
}

function vpoGridIsEditing() {
    return $.trim(String(vpoGridState.editing === false ? '' : (vpoGridState.editing || ''))) !== '';
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function vpoGridLoadRows(after) {
    if (!vpoGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + VPO_GRID.rows,
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            vpoGridState.rows = (res && res.items) ? res.items : [];
            vpoGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function () {
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail Void PO tidak dapat dimuat.'
            });

            dfd.reject();
        }
    });

    return dfd.promise();
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function vpoGridEmptyRow() {
    return '' +
        '<tr class="vpo-empty-row"><td colspan="10" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada data detail. ' +
        '   Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>), lalu pilih <b>No. PO</b> untuk menarik item.' +
        '</td></tr>';
}

function vpoGridSavedRow(row) {
    var idurut = vpoGridEsc(row.idurut);
    var qty = vpoGridNum(row.qty);
    var harga = vpoGridNum(row.harga);
    var nilai = vpoGridNum(row.nilai);

    return '' +
        '<tr class="vpo-row-saved" tabindex="0" data-idurut="' + idurut + '"' +
        '    data-docnopo="' + vpoGridEsc($.trim(row.docnopo || '')) + '"' +
        '    data-uniqueid="' + vpoGridEsc($.trim(row.uniqueid || '')) + '"' +
        '    data-idbarang="' + vpoGridEsc($.trim(row.idbarang || '')) + '"' +
        '    data-nmbarang="' + vpoGridEsc($.trim(row.nmbarang || '')) + '"' +
        '    data-capexno="' + vpoGridEsc($.trim(row.capexno || '')) + '"' +
        '    data-unit="' + vpoGridEsc($.trim(row.unit || '')) + '"' +
        '    data-qty="' + qty + '"' +
        '    data-harga="' + harga + '"' +
        '    data-nilai="' + nilai + '"' +
        '    data-description="' + vpoGridEsc($.trim(row.description || '')) + '">' +
        '  <td class="vpo-col-no"><input type="checkbox" class="row-check" value="' + idurut + '"></td>' +
        '  <td title="' + vpoGridEsc(row.docnopo) + '">' + vpoGridEsc($.trim(row.docnopo || '')) + '</td>' +
        '  <td title="' + vpoGridEsc(row.idbarang) + '">' + vpoGridEsc($.trim(row.idbarang || '')) + '</td>' +
        '  <td title="' + vpoGridEsc(row.nmbarang) + '"><span class="vpo-readonly-text">' + vpoGridEsc($.trim(row.nmbarang || '')) + '</span></td>' +
        '  <td>' + vpoGridEsc($.trim(row.capexno || '')) + '</td>' +
        '  <td class="text-center">' + vpoGridEsc($.trim(row.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="vpo-readonly-number">' + vpoGridDec(qty, 4) + '</span></td>' +
        '  <td class="text-end"><span class="vpo-readonly-number">' + vpoGridDec(harga, 4) + '</span></td>' +
        '  <td class="text-end"><span class="vpo-readonly-number">' + vpoGridDec(nilai, 4) + '</span></td>' +
        '  <td class="vpo-col-aksi">' +
        '      <button type="button" class="vpo-btn vpo-btn-edit" data-act="edit" title="Edit Qty / Harga (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

function vpoGridSortIndicator() {
    $('#vpoGrid thead th.vpo-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('vpo-sort-asc vpo-sort-desc');

        if ($th.data('key') === vpoGridState.sort.key) {
            $th.addClass(vpoGridState.sort.dir === 'asc' ? 'vpo-sort-asc' : 'vpo-sort-desc');
        }
    });
}

function vpoGridVisibleRows() {
    var rows = (vpoGridState.rows || []).slice();
    var term = $.trim(String(vpoGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopo, r.idbarang, r.nmbarang, r.capexno, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = vpoGridState.sort.key;

    if (key) {
        var dir = (vpoGridState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty') {
                return (vpoGridNum(a.qty) - vpoGridNum(b.qty)) * dir;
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

function vpoGridTotals() {
    var qty = 0;
    var nilai = 0;

    $.each(vpoGridState.rows || [], function (i, r) {
        qty += vpoGridNum(r.qty);
        nilai += vpoGridNum(r.nilai);
    });

    $('#totalQty').text(vpoGridDec(qty, 4));
    $('#totalNilai').text(vpoGridDec(nilai, 4));
    $('#vpoDetailTotalRow').text((vpoGridState.rows || []).length);

    var checked = vpoGridBody().find('.row-check:checked').length;
    var total = vpoGridBody().find('.row-check').length;

    $('#checkAll')
        .prop('checked', total > 0 && total === checked)
        .prop('indeterminate', checked > 0 && checked < total);

    $('#btnVpoDetailDelete').prop('disabled', checked === 0);
}

function vpoGridApply() {
    if (!vpoGridExists()) {
        return;
    }

    var $body = vpoGridBody();
    var $editor = $body.children('tr.vpo-row-draft').detach();

    $body.empty();

    $.each(vpoGridVisibleRows(), function (i, row) {
        if (vpoGridState.editing && String(row.idurut) === String(vpoGridState.editing)) {
            return;
        }

        $body.append(vpoGridSavedRow(row));
    });

    if ($editor.length) {
        $body.append($editor);
    } else if (vpoGridState.editing) {
        var editRow = null;

        $.each(vpoGridState.rows || [], function (i, r) {
            if (String(r.idurut) === String(vpoGridState.editing)) {
                editRow = r;
                return false;
            }
        });

        if (editRow) {
            var $edit = vpoGridEditorRow(editRow);
            $body.append($edit);
            vpoGridInitEditorRow($edit, editRow);
        } else {
            vpoGridState.editing = false;
        }
    }

    if (!$body.children('tr').length) {
        $body.append(vpoGridEmptyRow());
    }

    vpoGridSortIndicator();
    vpoGridTotals();
    $('#vpoGrid').toggleClass('vpo-grid-editing', vpoGridIsEditing());
}


/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function vpoGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    var $tr = $('<tr class="vpo-row-draft"></tr>')
        .attr('data-idurut', data.idurut || '')
        .attr('data-docnopo', $.trim(data.docnopo || ''))
        .attr('data-uniqueid', $.trim(data.uniqueid || ''))
        .attr('data-idbarang', $.trim(data.idbarang || ''))
        .attr('data-nmbarang', $.trim(data.nmbarang || ''))
        .attr('data-capexno', $.trim(data.capexno || ''))
        .attr('data-unit', $.trim(data.unit || ''))
        .attr('data-description', $.trim(data.description || ''))
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .toggleClass('vpo-row-edit', isEdit);

    /* 1. penanda mode */
    $tr.append($('<td class="vpo-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    /* 2. PP : select2 saat tambah, readonly saat edit */
    var $ppCell = $('<td class="vpo-cell vpo-cell-pp"></td>');

    if (isEdit) {
        $ppCell.append($('<input type="text" class="vpo-cell-input" data-field="docnopo" readonly tabindex="-1">')
            .val($.trim(data.docnopo || '')));
    } else {
        $ppCell.append($('<select class="vpo-pp vpo-input" data-field="docnopo" style="width:100%"></select>'));
    }

    $tr.append($ppCell);

    /* 3. ID barang */
    $tr.append($('<td class="vpo-cell"></td>').append(
        $('<input type="text" class="vpo-cell-input" data-field="idbarang" readonly tabindex="-1">')
            .val($.trim(data.idbarang || ''))
    ));

    /* 4. nama barang */
    $tr.append($('<td class="vpo-cell"></td>').append(
        $('<input type="text" class="vpo-cell-input" data-field="nmbarang" readonly tabindex="-1">')
            .val($.trim(data.nmbarang || ''))
    ));

    /* 5. no. capex */
    $tr.append($('<td class="vpo-cell"></td>').append(
        $('<input type="text" class="vpo-cell-input" data-field="capexno" readonly tabindex="-1">')
            .val($.trim(data.capexno || ''))
    ));

    /* 6. satuan */
    $tr.append($('<td class="vpo-cell"></td>').append(
        $('<input type="text" class="vpo-cell-input text-center" data-field="unit" readonly tabindex="-1">')
            .val($.trim(data.unit || ''))
    ));

    /* 7. qty */
    if (isEdit) {
        $tr.append($('<td class="vpo-cell"></td>').append(
            $('<input type="text" class="vpo-cell-input text-end vpo-num vpo-input" data-field="qty" data-dec="4" placeholder="0.0000">')
                .val(vpoGridDec(data.qty, 4))
        ));
    } else {
        $tr.append($('<td class="vpo-cell"></td>').append(
            $('<input type="text" class="vpo-cell-input text-end" data-field="qty" readonly tabindex="-1" placeholder="0.0000">')
        ));
    }

    /* 8. harga */
    if (isEdit) {
        $tr.append($('<td class="vpo-cell"></td>').append(
            $('<input type="text" class="vpo-cell-input text-end vpo-num vpo-input" data-field="harga" data-dec="4" placeholder="0.0000">')
                .val(vpoGridDec(data.harga, 4))
        ));
    } else {
        $tr.append($('<td class="vpo-cell"></td>').append(
            $('<input type="text" class="vpo-cell-input text-end" data-field="harga" readonly tabindex="-1" placeholder="0.0000">')
        ));
    }

    /* 9. nilai (qty x harga, readonly) */
    $tr.append($('<td class="vpo-cell"></td>').append(
        $('<input type="text" class="vpo-cell-input text-end" data-field="nilai" readonly tabindex="-1" placeholder="0.0000">')
            .val(vpoGridDec(data.nilai, 4))
    ));

    /* 10. aksi */
    var $act = $('<td class="vpo-col-aksi"></td>');

    $act.append('<button type="button" class="vpo-btn vpo-btn-save" data-act="save" title="Simpan (Ctrl + E / Enter / Tab di kolom terakhir)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="vpo-btn vpo-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

/* ------------------------------------------------------------------ */
/* INISIALISASI EDITOR                                                */
/* ------------------------------------------------------------------ */
/* Kolom enabled terakhir sebelum kolom Aksi (Tab = simpan). */
function vpoGridLastEnabled($tr) {
    return $tr.find('select.vpo-pp, input.vpo-input').filter(function () {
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

function vpoGridIsLastEnabled($tr, el) {
    var $last = vpoGridLastEnabled($tr);

    return $last.length > 0 && $last[0] === el;
}

function vpoGridInitEditorRow($tr, data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    $tr.off('.vppgrid');

    if (isEdit) {
        $tr.on('keydown.vppgrid', 'input.vpo-input', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                vpoGridSaveRow($tr);
                return;
            }

            /* Tab di kolom enabled terakhir (sebelum Aksi) = simpan */
            if (e.key === 'Tab' && !e.shiftKey && vpoGridIsLastEnabled($tr, this)) {
                e.preventDefault();
                vpoGridSaveRow($tr);
            }
        });

        $tr.on('input.vppgrid', 'input.vpo-num', function () {
            vpoGridFormatNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        $tr.on('blur.vppgrid change.vppgrid', 'input.vpo-num', function () {
            vpoGridNormalizeNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        $tr.on('input.vppgrid', 'input[data-field="qty"], input[data-field="harga"]', function () {
            var q = vpoGridNum($tr.find('input[data-field="qty"]').val());
            var h = vpoGridNum($tr.find('input[data-field="harga"]').val());

            $tr.find('input[data-field="nilai"]').val(vpoGridDec(q * h, 4));
        });
    } else {
        vpoGridInitPpSelect($tr);
    }

    /* Tab pada Select2 (No. PO) yang menjadi kolom enabled terakhir = simpan */
    $tr.on('keydown.vppgrid', '.select2-selection', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) {
            return;
        }

        var $select = $tr.find('select.vpo-pp');

        if (!$select.length || !vpoGridIsLastEnabled($tr, $select[0])) {
            return;
        }

        e.preventDefault();

        if ($.trim(String($select.val() || '')) === '') {
            $tr.find('[data-act="save"]').trigger('focus');
            return;
        }

        vpoGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="save"]', function () {
        vpoGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="cancel"]', function () {
        vpoGridCancelEditor($tr);
    });
}


/* ------------------------------------------------------------------ */
/* SELECT2: NO. PP                                                    */
/* ------------------------------------------------------------------ */
function vpoGridSelect2SearchField($select) {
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

function vpoGridFocusSearchOf($select) {
    var $search = vpoGridSelect2SearchField($select);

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

function vpoGridOpenSelect2($select) {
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
        vpoGridFocusSearchOf($select);
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
}

function vpoGridInitPpSelect($tr) {
    var $pp = $tr.find('.vpo-pp');

    if (!$pp.length) {
        return;
    }

    if ($pp.data('select2')) {
        $pp.select2('destroy');
    }

    $pp.empty();

    $pp.select2({
        placeholder: 'Ketik minimal 2 karakter untuk mencari PO...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 2,
        dropdownParent: vpoGridDropdownParent(),
        language: {
            inputTooShort: function () {
                return 'Ketik minimal 2 karakter untuk mencari PO...';
            },
            noResults: function () {
                return 'PO tidak ditemukan.';
            },
            searching: function () {
                return 'Mencari...';
            }
        },
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_po',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var code = vpoGridPpCode();

                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 2,
                    _paramglobal_: code,
                    _paramglobalsup_: vpoGridSupCode(),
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

            return "<div>" + vpoGridEsc(repo.docno || repo.id) +
                (repo.keterangan ? " <i class='fa fa-circle-o'></i> " + vpoGridEsc(repo.keterangan) : '') +
                "</div>";
        },
        templateSelection: function (repo) {
            return repo.docno || repo.text;
        }
    })
        .off('.vppgrid')
        .on('select2:select.vppgrid', function (e) {
            var it = e.params.data || {};

            $tr.attr('data-docnopo', $.trim(String(it.docno || it.id || '')));

            /* setelah PO dipilih, kembalikan fokus ke Select2 (kolom terakhir),
               sehingga Tab berikutnya = simpan otomatis */
            window.setTimeout(function () {
                var inst = $pp.data('select2');

                if (inst && inst.$selection) {
                    inst.$selection.trigger('focus');
                }
            }, 0);
        })
        .on('select2:clear.vppgrid', function () {
            $tr.attr('data-docnopo', '');
        });

    /* guard: parameter list_po wajib terisi kode cabang & supplier */
    $pp.off('select2:opening.vppguard').on('select2:opening.vppguard', function (e) {
        if (vpoGridPpCode() === '') {
            e.preventDefault();
            vpoGridAlert('Pilih Cabang / Job terlebih dahulu.');
            $('#cabang').trigger('focus');
            return;
        }

        if (vpoGridSupCode() === '') {
            e.preventDefault();
            vpoGridAlert('Pilih Supplier terlebih dahulu.');
            $('#kdsupplier').trigger('focus');
        }
    });

    window.setTimeout(function () {
        vpoGridOpenSelect2($pp);
    }, 60);
}

/* setiap dropdown Select2 dibuka (klik / Tab / program) -> fokus kotak search */
$(document).off('select2:open.vppgrid').on('select2:open.vppgrid', function (e) {
    var $select = $(e.target);

    var focusSearch = function () {
        if ($select.length && $select.hasClass('select2-hidden-accessible')) {
            vpoGridFocusSearchOf($select);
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

        var $open = $('#vpoGrid .select2-container--open');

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

        /* Tab setelah memilih PO = simpan otomatis (PO = kolom enabled terakhir) */
        if ($.trim(String($select.val() || '')) !== '') {
            vpoGridSaveRow($row);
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
function vpoGridValidateHeader() {
    if (vpoGridHeader('#cabang') === '') {
        vpoGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return false;
    }

    if (vpoGridHeader('#docdate') === '') {
        vpoGridAlert('Tanggal Void PO wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (vpoGridHeader('#kdsupplier') === '') {
        vpoGridAlert('Supplier wajib dipilih terlebih dahulu.');
        $('#kdsupplier').trigger('focus');
        return false;
    }

    if (vpoGridDocno() === '') {
        vpoGridAlert('No. Jurnal belum lengkap. Periksa prefix / infix / suffix.');
        return false;
    }

    return true;
}

function vpoGridSaveRow($tr) {
    if (!vpoGridExists() || !$tr || !$tr.length || vpoGridState.saving) {
        return;
    }

    var idurut = $.trim(String($tr.attr('data-idurut') || ''));
    var isEdit = idurut !== '';

    if (!vpoGridValidateHeader()) {
        return;
    }

    var docno = vpoGridDocno();
    var fd = new FormData();

    fd.append('docno', docno);
    fd.append('docdate', vpoGridHeader('#docdate'));
    fd.append('cabang', vpoGridHeader('#cabang'));
    fd.append('jthtempo', vpoGridNum(vpoGridHeader('#jthtempo')).toFixed(0));
    fd.append('kdsupplier', vpoGridHeader('#kdsupplier'));
    fd.append('alamatsupplier', vpoGridHeader('#alamatsupplier'));
    fd.append('keterangan', vpoGridHeader('#keterangan'));

    if (isEdit) {
        var qty = vpoGridNum($tr.find('input[data-field="qty"]').val());
        var harga = vpoGridNum($tr.find('input[data-field="harga"]').val());
        var nilai = qty * harga;

        if (!(qty > 0)) {
            vpoGridAlert('Qty void wajib diisi dan harus lebih besar dari 0.');
            return;
        }

        $tr.find('input[data-field="nilai"]').val(vpoGridDec(nilai, 4));

        fd.append('idurut', idurut);
        fd.append('uniqueid', $.trim(String($tr.attr('data-uniqueid') || '')));
        fd.append('docnopo', $.trim(String($tr.attr('data-docnopo') || '')));
        fd.append('qty', qty.toFixed(4));
        fd.append('harga', harga.toFixed(4));
        fd.append('nilai', nilai.toFixed(4));
    } else {
        var docnopo = $.trim(String($tr.attr('data-docnopo') || ''));

        if (docnopo === '') {
            vpoGridAlert('Pilih No. PO terlebih dahulu.');
            vpoGridFocusSearchOf($tr.find('.vpo-pp'));
            return;
        }

        fd.append('docnopo', docnopo);
    }

    vpoGridState.saving = true;
    $tr.addClass('vpo-row-busy');

    $.ajax({
        url: HOST_URL + VPO_GRID.save,
        type: 'POST',
        data: fd,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function (res) {
            vpoGridState.saving = false;
            $tr.removeClass('vpo-row-busy');

            if (!res || !res.success) {
                vpoGridAlert((res && res.message) ? res.message : 'Gagal menyimpan detail Void PO.');
                return;
            }

            var msg = res.message || (isEdit ? 'Qty void diperbarui.' : 'Detail PP berhasil ditarik.');
            vpoGridToast(msg, isEdit ? 'success' : 'info');

            /* header pertama kali dibuat server -> refresh halaman */
            if (res.reload === true) {
                if (typeof allowPPLeave === 'function') {
                    allowPPLeave();
                }

                window.location.reload();
                return;
            }

            vpoGridState.editing = false;
            vpoGridBody().children('tr.vpo-row-draft').remove();

            vpoGridLoadRows(function () {
                vpoGridApply();

                var $lastSaved = vpoGridBody().find('tr.vpo-row-saved').last();

                if ($lastSaved.length) {
                    $lastSaved.trigger('focus');
                }
            });
        },
        error: function (xhr) {
            vpoGridState.saving = false;
            $tr.removeClass('vpo-row-busy');

            console.error(xhr.responseText);
            vpoGridAlert('Terjadi kesalahan server saat menyimpan detail Void PO.');
        }
    });
}


/* ------------------------------------------------------------------ */
/* HAPUS + EDIT                                                       */
/* ------------------------------------------------------------------ */
function vpoGridCheckedIds() {
    return vpoGridBody().find('.row-check:checked').map(function () {
        return $(this).val();
    }).get();
}

function vpoGridDeleteChecked() {
    var ids = vpoGridCheckedIds();

    if (ids.length === 0) {
        vpoGridAlert('Pilih baris yang akan dihapus.');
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
            url: HOST_URL + VPO_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: ids },
            success: function (res) {
                if (!res || !res.status) {
                    vpoGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail Void PO.');
                    return;
                }

                vpoGridToast('Detail dihapus.');
                vpoGridState.editing = false;
                vpoGridBody().children('tr.vpo-row-draft').remove();

                vpoGridLoadRows(function () {
                    vpoGridApply();
                });
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                vpoGridAlert('Terjadi kesalahan server saat menghapus detail Void PO.');
            }
        });
    });
}

function vpoGridEditChecked() {
    var ids = vpoGridCheckedIds();

    if (ids.length === 0) {
        vpoGridAlert('Pilih satu baris yang akan diedit.');
        return;
    }

    if (ids.length > 1) {
        vpoGridAlert('Edit hanya boleh satu baris.');
        return;
    }

    vpoGridEditRow(ids[0]);
}

function vpoGridEditRow(idurut) {
    var row = null;

    $.each(vpoGridState.rows || [], function (i, r) {
        if (String(r.idurut) === String(idurut)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    vpoGridBody().children('tr.vpo-row-draft').remove();

    vpoGridState.editing = String(row.idurut);
    vpoGridApply();

    var $editor = vpoGridBody().children('tr.vpo-row-draft').last();
    var $qty = $editor.find('input[data-field="qty"]');

    if ($qty.length) {
        $qty.trigger('focus').trigger('select');
    }
}

function vpoGridCancelEditor($tr) {
    vpoGridState.editing = false;

    if ($tr && $tr.length) {
        $tr.remove();
    }

    vpoGridApply();
}

function vpoGridAddDraft(focus) {
    var $body = vpoGridBody();
    var $editor = $body.children('tr.vpo-row-draft').last();

    if ($editor.length) {
        if (focus) {
            vpoGridOpenSelect2($editor.find('.vpo-pp'));
        }

        return;
    }

    vpoGridState.editing = false;

    if ($.trim(String($('#cabang').val() || '')) === '') {
        vpoGridAlert('Cabang harus dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return;
    }

    if (vpoGridSupCode() === '') {
        vpoGridAlert('Supplier harus dipilih terlebih dahulu.');
        $('#kdsupplier').trigger('focus');
        return;
    }

    $body.find('tr.vpo-empty-row').remove();

    var $draft = vpoGridEditorRow({});
    $body.append($draft);
    vpoGridInitEditorRow($draft, {});

    vpoGridTotals();
    $('#vpoGrid').toggleClass('vpo-grid-editing', vpoGridIsEditing());

    if (focus) {
        var $pp = $draft.find('.vpo-pp');

        if ($pp.length) {
            vpoGridOpenSelect2($pp);
        }
    }
}


/* ------------------------------------------------------------------ */
/* SHORTCUT                                                           */
/* ------------------------------------------------------------------ */
function vpoGridShortcutBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

$(document).off('keydown.vppgshortcut').on('keydown.vppgshortcut', function (e) {
    if (!vpoGridExists() || vpoGridShortcutBlocked()) {
        return;
    }

    var key = (e.key || '').toLowerCase();

    if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
        e.preventDefault();
        vpoGridAddDraft(true);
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
        vpoGridAddDraft(true);
        return;
    }

    if (key === 'e') {
        var $editor = vpoGridBody().children('tr.vpo-row-draft').last();

        if ($editor.length) {
            vpoGridSaveRow($editor);
        } else {
            vpoGridEditChecked();
        }

        return;
    }

    vpoGridDeleteChecked();
});

/* ------------------------------------------------------------------ */
/* ESC = tutup dropdown Select2 + batalkan baris editor               */
/* ------------------------------------------------------------------ */
function vpoGridCloseOpenSelect2() {
    $('#vpoGrid select.select2-hidden-accessible').each(function () {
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

if (!window.vpoGridEscCaptureBound) {
    window.vpoGridEscCaptureBound = true;

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !vpoGridExists()) {
            return;
        }

        if ($('.modal.show').length || $('.swal2-container').length) {
            return;
        }

        var $target = $(e.target);
        var gridOpen = $('#vpoGrid .select2-container--open').length > 0;
        var fromGrid = $target.closest('#vpoGrid').length > 0 || gridOpen;

        if (!fromGrid) {
            return;
        }

        var $editor = vpoGridBody().children('tr.vpo-row-draft').last();

        if (!$editor.length) {
            return;
        }

        e.preventDefault();

        vpoGridCloseOpenSelect2();
        vpoGridCancelEditor($editor);
    }, true);
}

/* ------------------------------------------------------------------ */
/* PANAH ATAS/BAWAH + SPACE                                           */
/* ------------------------------------------------------------------ */
$(document).off('keydown.vppgridnav', '#vpoGrid').on('keydown.vppgridnav', '#vpoGrid', function (e) {
    var $target = $(e.target);

    if (vpoGridShortcutBlocked()) {
        return;
    }

    if ($target.is('input.vpo-input, textarea, select, .select2-search__field')) {
        return;
    }

    if ($('#vpoGrid .select2-container--open').length) {
        return;
    }

    var $checks = vpoGridBody().find('tr.vpo-row-saved .row-check');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!$checks.length) {
            return;
        }

        e.preventDefault();

        var $row = $target.closest('tr.vpo-row-saved');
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
            : $target.closest('tr.vpo-row-saved').find('.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});


/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
function vpoGridEditorDirty($tr) {
    if (!$tr || !$tr.length) {
        return false;
    }

    if ($.trim(String($tr.attr('data-idurut') || '')) !== '') {
        return true;
    }

    return $.trim(String($tr.attr('data-docnopo') || '')) !== ''
        || $.trim(String($tr.find('.vpo-pp').val() || '')) !== '';
}

$(function () {
    if (!vpoGridExists()) {
        return;
    }

    $(document).off('keydown.vppgridkeytrack').on('keydown.vppgridkeytrack', function (e) {
        vpoGridLastKey = e.key;
    });

    /* tombol header */
    $('#btnVpoDetailInput').off('click.vppgrid').on('click.vppgrid', function () {
        vpoGridAddDraft(true);
    });

    $('#btnVpoDetailDelete').off('click.vppgrid').on('click.vppgrid', function () {
        vpoGridDeleteChecked();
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
            vpoGridAddDraft(true);
        }
    });

    /* search */
    $('#vpoGridSearch').off('input.vppgrid').on('input.vppgrid', function () {
        vpoGridState.search = $(this).val();
        vpoGridApply();
    });

    /* sort */
    $('#vpoGrid thead').off('click.vppgrid', 'th.vpo-sortable')
        .on('click.vppgrid', 'th.vpo-sortable', function () {
            var key = $(this).data('key');

            if (!key) {
                return;
            }

            if (vpoGridState.sort.key === key) {
                vpoGridState.sort.dir = (vpoGridState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                vpoGridState.sort.key = key;
                vpoGridState.sort.dir = 'asc';
            }

            vpoGridApply();
        });

    /* check all */
    $('#vpoGrid thead').off('change.vppgrid', '#checkAll')
        .on('change.vppgrid', '#checkAll', function () {
            vpoGridBody().find('.row-check').prop('checked', this.checked);
            vpoGridTotals();
        });

    vpoGridBody().off('change.vppgrid', '.row-check').on('change.vppgrid', '.row-check', function () {
        vpoGridTotals();
    });

    /* klik baris tersimpan */
    vpoGridBody().off('click.vppgrid', 'tr.vpo-row-saved')
        .on('click.vppgrid', 'tr.vpo-row-saved', function (e) {
            if ($(e.target).is('input, button, i, a')) {
                return;
            }

            $(this).trigger('focus');

            var $cb = $(this).find('.row-check');
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        });

    /* tombol edit per baris */
    vpoGridBody().off('click.vppgrid', '.vpo-btn-edit')
        .on('click.vppgrid', '.vpo-btn-edit', function () {
            vpoGridEditRow($(this).closest('tr').data('idurut'));
        });

    /* empty state */
    vpoGridBody().off('click.vppgridempty', 'tr.vpo-empty-row')
        .on('click.vppgridempty', 'tr.vpo-empty-row', function () {
            vpoGridAddDraft(true);
        });

    $(document).off('keydown.vppgridempty', '#vpoGrid tr.vpo-empty-row')
        .on('keydown.vppgridempty', '#vpoGrid tr.vpo-empty-row', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                vpoGridAddDraft(true);
            }
        });

    /* guard Simpan Final */
    $(document).off('submit.vppgrid', '#formPO').on('submit.vppgrid', '#formPO', function (e) {
        var $editor = vpoGridBody().children('tr.vpo-row-draft').last();

        if ($editor.length && vpoGridEditorDirty($editor)) {
            e.preventDefault();
            vpoGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum Simpan Final.');
            return;
        }

        if (vpoGridState.loaded && (vpoGridState.rows || []).length === 0) {
            e.preventDefault();
            vpoGridAlert('Detail barang belum diisi. Tarik minimal satu No. PO sebelum Simpan Final.');
            return;
        }

        if ($.trim($('#docno').val() || '') === '') {
            e.preventDefault();
            vpoGridAlert('No. Jurnal belum terbentuk. Periksa Cabang / Job dan Nomor Jurnal.');
        }
    });

    /* autofill cabang sesuai user login (pola sama dengan Add PP) */
    vpoGridInitBranchAutofill();

    /* muat data awal */
    vpoGridLoadRows(function () {
        vpoGridApply();
    });
});


