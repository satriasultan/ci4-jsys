/* =========================================================================
 * PO (I.P.A.2) - GRID INPUT INLINE (HALAMAN ADD / UPDATE)
 * -------------------------------------------------------------------------
 * Mengganti DataTables + modal #modalDetailVoidPP / #modalUpdateVoidPP.
 *
 * Perbedaan mendasar dengan PP:
 *  - Baris TIDAK diinput per item. User memilih No. PP, server menarik semua
 *    item sisa dari PP tersebut ke sc_tmp.voidpp_dtl.
 *  - Yang bisa diedit pada baris tersimpan hanya Qty (validasi sisa oleh server).
 *
 * Endpoint (tidak ada perubahan database):
 *  - POST purchase/trans/list_tmp_po_dtl_grid
 *  - POST purchase/trans/savePODetail      (mode add: docnopp; mode edit: idurut+uniqueid+qty)
 *  - POST purchase/trans/delete_po_detail  (ids = idurut[])
 *  - POST api/globalmodule/list_pp
 * ========================================================================= */

var PO_GRID = {
    rows: 'purchase/trans/list_tmp_po_dtl_grid',
    save: 'purchase/trans/savePODetail',
    del: 'purchase/trans/delete_po_detail',
    move: 'purchase/trans/movePODetailOrder'
};

var poGridState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' },
    editing: false,
    saving: false,
    loaded: false
};

var poGridLastKey = '';

/* penjaga agar tombol ▲ / ▼ tidak mengirim request ganda saat diklik cepat */
var poGridMoveBusy = false;

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function poGridExists() {
    return $('#poGrid').length > 0;
}

function poGridBody() {
    return $('#poGridBody');
}

function poGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
}

function poGridNum(value) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(value)) || 0;
    }

    return Number(String(value === null || value === undefined ? '' : value).replace(/,/g, '')) || 0;
}

function poGridDec(value, dec) {
    var n = poGridNum(value);
    var d = (dec === null || dec === undefined) ? 4 : dec;

    return n.toLocaleString('en-US', {
        minimumFractionDigits: d,
        maximumFractionDigits: d
    });
}

/* Tampilan angka pada grid PO : pemisah ribuan "," dan desimal ".",
   minimal 2 digit desimal ("1,000.00") supaya .00 tetap tampil seperti
   format uang, maksimal 4 digit agar presisi numeric(18,4) tidak hilang. */
function poGridView(value) {
    var n = poGridNum(value);

    return n.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 4
    });
}

function poGridFormatNumberInput(el, dec) {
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

function poGridNormalizeNumberInput(el, dec) {
    if (!el) {
        return;
    }

    var raw = $.trim(String(el.value === null || el.value === undefined ? '' : el.value));

    if (raw === '') {
        return;
    }

    var d = (dec === null || dec === undefined) ? 4 : dec;

    el.value = (d >= 2) ? poGridView(raw) : poGridDec(raw, d);
    poGridFormatNumberInput(el, dec);
}

function poGridToast(message, icon) {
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

function poGridAlert(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan',
        text: message
    });
}

function poGridDocno() {
    var prefix = $.trim($('#prefix').val() || '').toUpperCase();
    var infix = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '').toUpperCase();

    /* Legacy savePODetail menyusun docno dari prefix/infix/suffix
       (suffix bisa berubah setelah loadNextSuffixVoidPP). */
    if (prefix !== '' && infix !== '' && suffix !== '') {
        return prefix + '/' + infix + '/' + suffix;
    }

    return $.trim($('#docno').val() || '');
}

function poGridDropdownParent() {
    var $parent = $('.corp-form-container').first();

    return $parent.length ? $parent : $(document.body);
}

function poGridHeader(field) {
    return $.trim($(field).val() || '');
}

/* ------------------------------------------------------------------ */
/* AUTOFILL CABANG / JOB (sama dengan Add PP)                          */
/* ------------------------------------------------------------------ */
function poGridNormalizeBranchKey(name) {
    return (name || '').toString().toUpperCase().replace(/[^A-Z0-9]/g, '');
}

function poGridCanonicalBranchKey(name) {
    var key = poGridNormalizeBranchKey(name);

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

function poGridFindBranchByName(keyword, callback) {
    keyword = (keyword || '').toString().trim();

    if (keyword === '') {
        callback(null);
        return;
    }

    function pick(items) {
        var expected = poGridCanonicalBranchKey(keyword);

        for (var i = 0; i < items.length; i++) {
            var name = items[i].nmbranch || items[i].text || '';

            if (poGridCanonicalBranchKey(name) === expected) {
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

function poGridFindBranch(branchId, branchName, callback) {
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

            poGridFindBranchByName(branchName, callback);
        }).fail(function () {
            poGridFindBranchByName(branchName, callback);
        });

        return;
    }

    poGridFindBranchByName(branchName, callback);
}

/**
 * Kode cabang untuk parameter `_paramglobal_` pada api/globalmodule/list_pp.
 * Legacy memakai variabel global defaultInitialPO yang diisi saat Cabang berubah.
 */
function poGridApplyInitialBranch(item, canChoose, fireChange) {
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

function poGridInitBranchAutofill() {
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

    poGridFindBranch(initialBranchId, initialBranchName, function (item) {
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
        poGridApplyInitialBranch(item, !lockBranch, !hasDraftDoc);
    });

    /* form final dikirim native: select disabled tidak ikut ter-POST */
    $(document).off('submit.vppbranch', '#formPO').on('submit.vppbranch', '#formPO', function () {
        if ($('#cabang').prop('disabled')) {
            $('#cabang').prop('disabled', false);
        }
    });
}

function poGridPpCode() {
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

function poGridSupCode() {
    var code = (typeof defaultInitialSupPO !== 'undefined' && defaultInitialSupPO !== null)
        ? $.trim(String(defaultInitialSupPO))
        : '';

    if (code === '') {
        code = $.trim(String($('#kdsupplier').val() || ''));
    }

    return code;
}

function poGridIsEditing() {
    return $.trim(String(poGridState.editing === false ? '' : (poGridState.editing || ''))) !== '';
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function poGridLoadRows(after) {
    if (!poGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + PO_GRID.rows,
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            poGridState.rows = (res && res.items) ? res.items : [];
            poGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function () {
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail PO tidak dapat dimuat.'
            });

            dfd.reject();
        }
    });

    return dfd.promise();
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function poGridDateDisplay(v) {
    if (!v) {
        return '';
    }

    var m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})/);

    return m ? (m[3] + '-' + m[2] + '-' + m[1]) : String(v);
}

function poGridEmptyRow() {
    return '' +
        '<tr class="po-empty-row"><td colspan="16" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada data detail. ' +
        '   Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>), lalu pilih <b>No. PP</b> untuk menarik item.' +
        '</td></tr>';
}

function poGridSavedRow(row) {
    var idurut = poGridEsc(row.idurut);
    var qty = poGridNum(row.qty);
    var harga = poGridNum(row.harga);
    var nilai = poGridNum(row.nilai);
    var nilaiIdr = poGridNum(row.nilaikonversi);

    return '' +
        '<tr class="po-row-saved" tabindex="0" data-idurut="' + idurut + '">' +
        '  <td class="po-col-no"><input type="checkbox" class="row-check" value="' + idurut + '"></td>' +
        '  <td title="' + poGridEsc(row.docnopp) + '">' + poGridEsc($.trim(row.docnopp || '')) + '</td>' +
        '  <td title="' + poGridEsc(row.idbarang) + '">' + poGridEsc($.trim(row.idbarang || '')) + '</td>' +
        '  <td title="' + poGridEsc(row.nmbarang) + '"><span class="po-readonly-text">' + poGridEsc($.trim(row.nmbarang || '')) + '</span></td>' +
        '  <td title="' + poGridEsc(row.batch) + '">' + poGridEsc($.trim(row.batch || '')) + '</td>' +
        '  <td>' + poGridEsc($.trim(row.capexno || '')) + '</td>' +
        '  <td class="text-center">' + poGridEsc(poGridDateDisplay(row.etd)) + '</td>' +
        '  <td title="' + poGridEsc(row.etdnotes) + '">' + poGridEsc($.trim(row.etdnotes || '')) + '</td>' +
        '  <td class="text-center">' + poGridEsc($.trim(row.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="po-readonly-number">' + poGridView(qty) + '</span></td>' +
        '  <td class="text-end"><span class="po-readonly-number">' + poGridView(harga) + '</span></td>' +
        '  <td class="text-end"><span class="po-readonly-number">' + poGridView(nilai) + '</span></td>' +
        '  <td class="text-end"><span class="po-readonly-number">' + poGridView(nilaiIdr) + '</span></td>' +
        '  <td title="' + poGridEsc(row.descriptionpo) + '"><span class="po-readonly-text">' + poGridEsc($.trim(row.descriptionpo || '')) + '</span></td>' +
        '  <td title="' + poGridEsc(row.descriptionpp) + '"><span class="po-readonly-text">' + poGridEsc($.trim(row.descriptionpp || '')) + '</span></td>' +
        '  <td class="po-col-aksi">' +
        '      <button type="button" class="po-btn po-btn-edit" data-act="edit" title="Edit Detail (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

function poGridSortIndicator() {
    $('#poGrid thead th.po-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('po-sort-asc po-sort-desc');

        if ($th.data('key') === poGridState.sort.key) {
            $th.addClass(poGridState.sort.dir === 'asc' ? 'po-sort-asc' : 'po-sort-desc');
        }
    });
}

function poGridVisibleRows() {
    var rows = (poGridState.rows || []).slice();
    var term = $.trim(String(poGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopp, r.idbarang, r.nmbarang, r.batch, r.capexno,
                    r.etdnotes, r.unit, r.descriptionpo, r.descriptionpp]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = poGridState.sort.key;

    if (key) {
        var dir = (poGridState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty' || key === 'harga' || key === 'nilai' || key === 'nilaikonversi') {
                return (poGridNum(a[key]) - poGridNum(b[key])) * dir;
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

function poGridRefreshSummary() {
    var docno = poGridDocno();

    if (docno === '') {
        return;
    }

    $.ajax({
        url: HOST_URL + 'purchase/trans/showing_potemp',
        type: 'GET',
        data: { docno: docno },
        dataType: 'json',
        success: function (res) {
            var it = null;

            if (res && res.dataTables && res.dataTables.items && res.dataTables.items.length) {
                it = res.dataTables.items[0];
            } else if (res && res.items && res.items.length) {
                it = res.items[0];
            }

            if (!it) {
                return;
            }

            var setMoney = function (selector, value) {
                if (typeof setJtsValue === 'function') {
                    setJtsValue(selector, poGridNum(value));
                } else {
                    $(selector).val(poGridView(value));
                }
            };

            setMoney('#dpp', it.dpp);
            setMoney('#jumlahpajak', it.jumlahpajak);
            setMoney('#total', it.total);
        }
    });
}

function poGridTotals() {
    var qty = 0;
    var nilai = 0;
    var nilaiIdr = 0;

    $.each(poGridState.rows || [], function (i, r) {
        qty += poGridNum(r.qty);
        nilai += poGridNum(r.nilai);
        nilaiIdr += poGridNum(r.nilaikonversi);
    });

    $('#totalQty').text(poGridView(qty));
    $('#totalNilai').text(poGridView(nilai));
    $('#totalNilaiIdr').text(poGridView(nilaiIdr));
    $('#poDetailTotalRow').text((poGridState.rows || []).length);
    $('#poDetailTotalRowFooter').text((poGridState.rows || []).length);

    var checked = poGridBody().find('.row-check:checked').length;
    var total = poGridBody().find('.row-check').length;

    $('#checkAll')
        .prop('checked', total > 0 && total === checked)
        .prop('indeterminate', checked > 0 && checked < total);

    $('#btnPODetailDelete').prop('disabled', checked === 0);
}

function poGridApply() {
    if (!poGridExists()) {
        return;
    }

    var $body = poGridBody();
    var $draft = $body.children('tr.po-row-draft').last();
    var editId = $.trim(String(poGridState.editing === false ? '' : (poGridState.editing || '')));

    var editRow = null;

    if (editId !== '') {
        $.each(poGridState.rows || [], function (i, r) {
            if (String(r.idurut) === editId) {
                editRow = r;
                return false;
            }
        });

        if (!editRow) {
            poGridState.editing = false;
            editId = '';
        }
    }

    /* Baris editor :
       - mode edit  -> dipasang TEPAT di posisi baris yang diklik
                       (bukan di baris paling bawah grid).
       - mode tambah -> tetap di bawah seperti sebelumnya. */
    var $editor = null;
    var initEditor = false;

    if (editRow) {
        if ($draft.length && $.trim(String($draft.attr('data-idurut') || '')) === editId) {
            $editor = $draft.detach();
        } else {
            $editor = poGridEditorRow(editRow);
            initEditor = true;
        }
    } else if ($draft.length) {
        $editor = $draft.detach();
    }

    $body.empty();

    var placed = false;

    $.each(poGridVisibleRows(), function (i, row) {
        if (editId !== '' && String(row.idurut) === editId) {
            $body.append($editor);
            placed = true;
            return;
        }

        $body.append(poGridSavedRow(row));
    });

    if ($editor && $editor.length && !placed) {
        $body.append($editor);
    }

    if (!$body.children('tr').length) {
        $body.append(poGridEmptyRow());
    }

    if (initEditor && $editor && $editor.length) {
        poGridInitEditorRow($editor, editRow);
    }

    poGridSortIndicator();
    poGridTotals();
    $('#poGrid').toggleClass('po-grid-editing', poGridIsEditing());
}


/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function poGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    var $tr = $('<tr class="po-row-draft"></tr>')
        .attr('data-idurut', data.idurut || '')
        .attr('data-uniqueid', $.trim(data.uniqueid || ''))
        .attr('data-uniqueidpo', $.trim(data.uniqueidpo || ''))
        .attr('data-kurs', poGridNum(data.kurs))
        .attr('data-idtax', $.trim(data.idtax || ''))
        .attr('data-currcode', $.trim(data.currcode || ''))
        .attr('data-multidisc', poGridNum(data.multidisc))
        .attr('data-multidisctype', $.trim(data.multidisctype || ''))
        .attr('data-totaldiscount', poGridNum(data.totaldiscount))
        .attr('data-idhistory_price', $.trim(data.idhistory_price || ''))
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .toggleClass('po-row-edit', isEdit);

    /* 1. penanda mode */
    $tr.append($('<td class="po-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    /* 2. PP : select2 saat tambah, readonly saat edit */
    var $ppCell = $('<td class="po-cell po-cell-pp"></td>');

    if (isEdit) {
        $ppCell.append($('<input type="text" class="po-cell-input" data-field="docnopp" readonly tabindex="-1">')
            .val($.trim(data.docnopp || '')));
    } else {
        $ppCell.append($('<select class="po-pp po-input" data-field="docnopp" style="width:100%"></select>'));
    }

    $tr.append($ppCell);

    /* 3. ID barang */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<input type="text" class="po-cell-input" data-field="idbarang" readonly tabindex="-1">')
            .val($.trim(data.idbarang || ''))
    ));

    /* 4. nama barang */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<input type="text" class="po-cell-input" data-field="nmbarang" readonly tabindex="-1">')
            .val($.trim(data.nmbarang || ''))
    ));

    /* 5. batch (readonly) */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<input type="text" class="po-cell-input" data-field="batch" readonly tabindex="-1">')
            .val($.trim(data.batch || ''))
    ));

    /* 6. capex (editable saat edit) */
    $tr.append($('<td class="po-cell"></td>').append(
        isEdit
            ? $('<input type="text" class="po-cell-input po-input" data-field="capexno" style="text-transform:uppercase">').val($.trim(data.capexno || ''))
            : $('<input type="text" class="po-cell-input" data-field="capexno" readonly tabindex="-1">')
    ));

    /* 7. ETD (editable saat edit, format dd-mm-yyyy) */
    $tr.append($('<td class="po-cell"></td>').append(
        isEdit
            ? $('<input type="text" class="po-cell-input text-center po-input" data-field="etd" placeholder="DD-MM-YYYY" autocomplete="off">').val(poGridDateDisplay(data.etd))
            : $('<input type="text" class="po-cell-input text-center" data-field="etd" readonly tabindex="-1">').val(poGridDateDisplay(data.etd))
    ));

    /* 8. ETD Notes */
    $tr.append($('<td class="po-cell"></td>').append(
        isEdit
            ? $('<input type="text" class="po-cell-input po-input" data-field="etdnotes" maxlength="100" style="text-transform:uppercase">').val($.trim(data.etdnotes || ''))
            : $('<input type="text" class="po-cell-input" data-field="etdnotes" readonly tabindex="-1">').val($.trim(data.etdnotes || ''))
    ));

    /* 9. satuan (readonly) */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<input type="text" class="po-cell-input text-center" data-field="unit" readonly tabindex="-1">')
            .val($.trim(data.unit || ''))
    ));
    /* 10. qty */
    if (isEdit) {
        $tr.append($('<td class="po-cell"></td>').append(
            $('<input type="text" class="po-cell-input text-end po-num po-input" data-field="qty" data-dec="4" placeholder="0.00">')
                .val(poGridView(data.qty))
        ));
    } else {
        $tr.append($('<td class="po-cell"></td>').append(
            $('<input type="text" class="po-cell-input text-end" data-field="qty" readonly tabindex="-1" placeholder="0.00">')
        ));
    }

    /* 11. harga + history */
    if (isEdit) {
        var $hargaWrap = $('<div class="po-harga-wrap"></div>');

        $hargaWrap.append(
            $('<input type="text" class="po-cell-input text-end po-num po-input" data-field="harga" data-dec="4" placeholder="0.00">')
                .val(poGridView(data.harga))
        );
        $hargaWrap.append('<button type="button" class="po-btn po-btn-history" data-act="history" title="History Harga">' +
            '<i class="fa fa-history"></i></button>');

        $tr.append($('<td class="po-cell"></td>').append($hargaWrap));
    } else {
        $tr.append($('<td class="po-cell"></td>').append(
            $('<input type="text" class="po-cell-input text-end" data-field="harga" readonly tabindex="-1" placeholder="0.00">')
        ));
    }

    /* 12. nilai */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<input type="text" class="po-cell-input text-end" data-field="nilai" readonly tabindex="-1" placeholder="0.00">')
            .val(poGridView(data.nilai))
    ));

    /* 13. nilai IDR */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<input type="text" class="po-cell-input text-end" data-field="nilaikonversi" readonly tabindex="-1" placeholder="0.00">')
            .val(poGridView(data.nilaikonversi))
    ));

    /* 14. keterangan PO */
    $tr.append($('<td class="po-cell"></td>').append(
        isEdit
            ? $('<textarea class="po-cell-input po-input" data-field="descriptionpo" rows="2" style="text-transform:uppercase"></textarea>').val($.trim(data.descriptionpo || ''))
            : $('<textarea class="po-cell-input" data-field="descriptionpo" rows="2" readonly tabindex="-1"></textarea>')
    ));

    /* 15. keterangan PP (readonly) */
    $tr.append($('<td class="po-cell"></td>').append(
        $('<textarea class="po-cell-input" data-field="descriptionpp" rows="2" readonly tabindex="-1"></textarea>')
            .val($.trim(data.descriptionpp || ''))
    ));

    /* 16. aksi */
    var $act = $('<td class="po-col-aksi"></td>');

    $act.append('<button type="button" class="po-btn po-btn-save" data-act="save" title="Simpan (Ctrl + E / Enter / Tab di kolom terakhir)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="po-btn po-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

/* INISIALISASI EDITOR                                                */
/* ------------------------------------------------------------------ */
/* Kolom enabled terakhir sebelum kolom Aksi (Tab = simpan). */
var poGridHistoryTarget = null;

function poGridHistoryHarga($tr) {
    var idbarang = $.trim(String($tr.find('[data-field="idbarang"]').val() || ''));
    var nmbarang = $.trim(String($tr.find('[data-field="nmbarang"]').val() || ''));

    if (idbarang === '') {
        poGridAlert('Pilih barang terlebih dahulu.');
        return;
    }

    poGridHistoryTarget = $tr;

    $('#history_idbarang').val(idbarang);
    $('#history_nmbarang').val(nmbarang);
    $('#bodyHistoryHarga').html('<tr><td colspan="7" class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>');
    $('#modalHistoryHarga').modal('show');

    $.ajax({
        url: HOST_URL + 'purchase/trans/historyHargaPO',
        type: 'GET',
        data: { idbarang: idbarang },
        dataType: 'json',
        success: function (res) {
            var html = '';

            if (!res || !res.data || res.data.length === 0) {
                html = '<tr><td colspan="7" class="text-center">Tidak ada history harga</td></tr>';
            } else {
                $.each(res.data, function (i, row) {
                    var hargaFormatted = poGridView(row.harga);

                    html += '<tr>' +
                        '<td class="text-center">' + (i + 1) + '</td>' +
                        '<td>' + poGridEsc(row.docdate) + '</td>' +
                        '<td>' + poGridEsc(row.docno) + '</td>' +
                        '<td>' + poGridEsc(row.supplier) + '</td>' +
                        '<td class="text-end">' + hargaFormatted + '</td>' +
                        '<td class="text-center">' + poGridEsc(row.currcode) + '</td>' +
                        '<td class="text-center"><button class="btn btn-sm btn-success pilihHarga" data-harga="' + poGridEsc(row.harga) + '"><i class="fa fa-check"></i></button></td>' +
                        '</tr>';
                });
            }

            $('#bodyHistoryHarga').html(html);
        },
        error: function () {
            $('#bodyHistoryHarga').html('<tr><td colspan="7" class="text-center">Gagal memuat history harga</td></tr>');
        }
    });
}

$(document).off('click.poGridPickHarga', '.pilihHarga').on('click.poGridPickHarga', '.pilihHarga', function () {
    var harga = poGridNum($(this).data('harga'));
    var $tr = poGridHistoryTarget;

    if (!$tr || !$tr.length) {
        return;
    }

    $tr.find('input[data-field="harga"]').val(poGridView(harga)).trigger('input');

    if (window.bootstrap && window.bootstrap.Modal) {
        try { window.bootstrap.Modal.getInstance(document.getElementById('modalHistoryHarga')).hide(); } catch (e) { /* abaikan */ }
    } else {
        $('#modalHistoryHarga').modal('hide');
    }
});

function poGridLastEnabled($tr) {
    return $tr.find('select.po-pp, input.po-input, textarea.po-input').filter(function () {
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

function poGridIsLastEnabled($tr, el) {
    var $last = poGridLastEnabled($tr);

    return $last.length > 0 && $last[0] === el;
}

function poGridInitEditorRow($tr, data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    $tr.off('.vppgrid');

    if (isEdit) {
        $tr.on('keydown.vppgrid', 'input.po-input, textarea.po-input', function (e) {
            if (e.key === 'Enter' && !$(this).is('textarea')) {
                e.preventDefault();
                poGridSaveRow($tr);
                return;
            }

            /* Tab di kolom enabled terakhir (sebelum Aksi) = simpan */
            if (e.key === 'Tab' && !e.shiftKey && poGridIsLastEnabled($tr, this)) {
                e.preventDefault();
                poGridSaveRow($tr);
            }
        });

        $tr.on('input.vppgrid', 'input.po-num', function () {
            poGridFormatNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        $tr.on('blur.vppgrid change.vppgrid', 'input.po-num', function () {
            poGridNormalizeNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        $tr.on('input.vppgrid', 'input[data-field="qty"], input[data-field="harga"]', function () {
            var q = poGridNum($tr.find('input[data-field="qty"]').val());
            var h = poGridNum($tr.find('input[data-field="harga"]').val());
            var kurs = poGridNum($tr.attr('data-kurs') || $('#kurs').val());

            if (kurs <= 0) {
                kurs = 1;
            }

            $tr.find('input[data-field="nilai"]').val(poGridView(q * h));
            $tr.find('input[data-field="nilaikonversi"]').val(poGridView((q * h) * kurs));
        });
    } else {
        poGridInitPpSelect($tr);
    }

    /* Tab pada Select2 (No. PO) yang menjadi kolom enabled terakhir = simpan */
    $tr.on('keydown.vppgrid', '.select2-selection', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) {
            return;
        }

        var $select = $tr.find('select.po-pp');

        if (!$select.length || !poGridIsLastEnabled($tr, $select[0])) {
            return;
        }

        e.preventDefault();

        if ($.trim(String($select.val() || '')) === '') {
            $tr.find('[data-act="save"]').trigger('focus');
            return;
        }

        poGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="save"]', function () {
        poGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="history"]', function (e) {
        e.preventDefault();
        poGridHistoryHarga($tr);
    });

    $tr.on('click.vppgrid', '[data-act="cancel"]', function () {
        poGridCancelEditor($tr);
    });
}


/* ------------------------------------------------------------------ */
/* SELECT2: NO. PP                                                    */
/* ------------------------------------------------------------------ */
function poGridSelect2SearchField($select) {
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

function poGridFocusSearchOf($select) {
    var $search = poGridSelect2SearchField($select);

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

function poGridOpenSelect2($select) {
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
        poGridFocusSearchOf($select);
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
}

function poGridInitPpSelect($tr) {
    var $pp = $tr.find('.po-pp');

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
        dropdownParent: poGridDropdownParent(),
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
                var code = poGridPpCode();

                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 2,
                    _paramglobal_: code,
                    _paramglobalsup_: poGridSupCode(),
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

            return "<div>" + poGridEsc(repo.docno || repo.id) +
                (repo.keterangan ? " <i class='fa fa-circle-o'></i> " + poGridEsc(repo.keterangan) : '') +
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
            $tr.attr('data-docnopp', '');
        });

    /* guard: parameter list_pp wajib terisi kode cabang */
    $pp.off('select2:opening.vppguard').on('select2:opening.vppguard', function (e) {
        if (poGridPpCode() === '') {
            e.preventDefault();
            poGridAlert('Pilih Cabang / Job terlebih dahulu.');
            $('#cabang').trigger('focus');
        }
    });

    window.setTimeout(function () {
        poGridOpenSelect2($pp);
    }, 60);
}

/* setiap dropdown Select2 dibuka (klik / Tab / program) -> fokus kotak search */
$(document).off('select2:open.vppgrid').on('select2:open.vppgrid', function (e) {
    var $select = $(e.target);

    var focusSearch = function () {
        if ($select.length && $select.hasClass('select2-hidden-accessible')) {
            poGridFocusSearchOf($select);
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

        var $open = $('#poGrid .select2-container--open');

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
            poGridSaveRow($row);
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
function poGridValidateHeader() {
    if (poGridHeader('#cabang') === '') {
        poGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return false;
    }

    if (poGridHeader('#docdate') === '') {
        poGridAlert('Tanggal PO wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (poGridHeader('#paymenttype') === '') {
        poGridAlert('Payment Type wajib dipilih sebelum input detail.');
        $('#paymenttype').select2('open');
        return false;
    }

    if (poGridHeader('#polokal') === '') {
        poGridAlert('PO Lokal / Import wajib dipilih sebelum input detail.');
        $('#polokal').select2('open');
        return false;
    }

    if (poGridDocno() === '') {
        poGridAlert('No. Jurnal belum lengkap. Periksa prefix / infix / suffix.');
        return false;
    }

    return true;
}

function poGridSaveRow($tr) {
    if (!poGridExists() || !$tr || !$tr.length || poGridState.saving) {
        return;
    }

    var idurut = $.trim(String($tr.attr('data-idurut') || ''));
    var isEdit = idurut !== '';

    if (!poGridValidateHeader()) {
        return;
    }

    var docno = poGridDocno();
    var fd = new FormData();

    var supData = $('#kdsupplier').select2('data');
    var kdsupplier = '';
    var nmsupplier = '';

    if (supData && supData.length) {
        kdsupplier = $.trim(String(supData[0].kdsupplier || supData[0].id || ''));
        nmsupplier = $.trim(String(supData[0].nmsupplier || supData[0].text || ''));
    }

    if (kdsupplier === '') {
        kdsupplier = poGridHeader('#kdsupplier');
    }

    if (nmsupplier === '') {
        nmsupplier = poGridHeader('#nmsupplier');
    }

    var docdate = poGridHeader('#docdate');
    var senddate = poGridHeader('#senddate');

    fd.append('docno', docno);
    fd.append('docdate', docdate);
    fd.append('senddate', senddate !== '' ? senddate : docdate);
    fd.append('cabang', poGridHeader('#cabang'));
    fd.append('jthtempo', poGridNum(poGridHeader('#jthtempo')).toFixed(0));
    fd.append('kdsupplier', kdsupplier);
    fd.append('nmsupplier', nmsupplier);
    fd.append('isinclusive', $('#isinclusive').is(':checked') ? 'YES' : 'NO');
    fd.append('alamatsupplier', poGridHeader('#alamatsupplier'));
    fd.append('alamatkirim', poGridHeader('#alamatkirim'));
    fd.append('idtax', poGridHeader('#idtax'));
    fd.append('currcode', poGridHeader('#currcode'));
    fd.append('kurs', poGridNum(poGridHeader('#kurs')).toFixed(4));
    fd.append('keterangan', poGridHeader('#keterangan'));
    fd.append('paymenttype', poGridHeader('#paymenttype'));
    fd.append('polokal', poGridHeader('#polokal'));

    if (isEdit) {
        var qty = poGridNum($tr.find('input[data-field="qty"]').val());
        var harga = poGridNum($tr.find('input[data-field="harga"]').val());
        var nilai = qty * harga;
        var uniqueidpo = $.trim(String($tr.attr('data-uniqueidpo') || ''));

        if (!(qty > 0)) {
            poGridAlert('Qty PO wajib diisi dan harus lebih besar dari 0.');
            return;
        }

        if (uniqueidpo === '') {
            poGridAlert('Uniqueid PO tidak ditemukan pada baris ini. Hapus lalu tarik ulang detail.');
            return;
        }

        $tr.find('input[data-field="nilai"]').val(poGridView(nilai));

        fd.append('idurut', idurut);
        fd.append('uniqueid', $.trim(String($tr.attr('data-uniqueid') || '')));
        fd.append('uniqueidpo', uniqueidpo);
        fd.append('docnopp', $.trim(String($tr.find('input[data-field="docnopp"]').val() || '')));
        fd.append('qty', qty.toFixed(4));
        fd.append('harga', harga.toFixed(4));
        fd.append('nilai', nilai.toFixed(4));
        fd.append('etd', $.trim(String($tr.find('input[data-field="etd"]').val() || '')));
        fd.append('etdnotes', $.trim(String($tr.find('input[data-field="etdnotes"]').val() || '')));
        fd.append('capexno', $.trim(String($tr.find('input[data-field="capexno"]').val() || '')));
        fd.append('descriptionpo', $.trim(String($tr.find('textarea[data-field="descriptionpo"]').val() || '')));
        fd.append('multidisc', $.trim(String($tr.attr('data-multidisc') || '0')));
        fd.append('multidisctype', $.trim(String($tr.attr('data-multidisctype') || '')));
        fd.append('totaldiscount', $.trim(String($tr.attr('data-totaldiscount') || '0')));
        fd.append('idhistory_price', $.trim(String($tr.attr('data-idhistory_price') || '')));
    } else {
        var docnopp = $.trim(String($tr.attr('data-docnopp') || ''));

        if (docnopp === '') {
            poGridAlert('Pilih No. PP terlebih dahulu.');
            poGridFocusSearchOf($tr.find('.po-pp'));
            return;
        }

        fd.append('docnopp', docnopp);
    }

    poGridState.saving = true;
    $tr.addClass('po-row-busy');

    $.ajax({
        url: HOST_URL + PO_GRID.save,
        type: 'POST',
        data: fd,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function (res) {
            poGridState.saving = false;
            $tr.removeClass('po-row-busy');

            if (!res || !res.success) {
                poGridAlert((res && res.message) ? res.message : 'Gagal menyimpan detail PO.');
                return;
            }

            var msg = res.message || (isEdit ? 'Detail PO diperbarui.' : 'Detail PP berhasil ditarik.');
            poGridToast(msg, isEdit ? 'success' : 'info');

            /* header pertama kali dibuat server -> refresh halaman */
            if (res.reload === true) {
                if (typeof allowPOLeave === 'function') {
                    allowPOLeave();
                } else if (typeof allowPPLeave === 'function') {
                    allowPPLeave();
                }

                window.location.reload();
                return;
            }

            poGridState.editing = false;
            poGridBody().children('tr.po-row-draft').remove();

            poGridLoadRows(function () {
                poGridApply();
                poGridRefreshSummary();

                var $lastSaved = poGridBody().find('tr.po-row-saved').last();

                if ($lastSaved.length) {
                    $lastSaved.trigger('focus');
                }
            });
        },
        error: function (xhr) {
            poGridState.saving = false;
            $tr.removeClass('po-row-busy');

            console.error(xhr.responseText);
            poGridAlert('Terjadi kesalahan server saat menyimpan detail PO.');
        }
    });
}


/* ------------------------------------------------------------------ */
/* HAPUS + EDIT                                                       */
/* ------------------------------------------------------------------ */
function poGridCheckedIds() {
    return poGridBody().find('.row-check:checked').map(function () {
        return $(this).val();
    }).get();
}

function poGridDeleteChecked() {
    var ids = poGridCheckedIds();

    if (ids.length === 0) {
        poGridAlert('Pilih baris yang akan dihapus.');
        return;
    }

    /* endpoint PO menghapus berdasarkan uniqueidpo */
    var uniqueids = [];

    $.each(poGridState.rows || [], function (i, r) {
        if (ids.indexOf(String(r.idurut)) !== -1 && $.trim(String(r.uniqueidpo || '')) !== '') {
            uniqueids.push($.trim(String(r.uniqueidpo)));
        }
    });

    if (uniqueids.length === 0) {
        poGridAlert('Uniqueid PO tidak ditemukan pada baris terpilih.');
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
            url: HOST_URL + PO_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: uniqueids },
            success: function (res) {
                if (!res || !res.status) {
                    poGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail PO.');
                    return;
                }

                poGridToast('Detail dihapus.');
                poGridState.editing = false;
                poGridBody().children('tr.po-row-draft').remove();

                poGridLoadRows(function () {
                    poGridApply();
                    poGridRefreshSummary();
                });
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                poGridAlert('Terjadi kesalahan server saat menghapus detail PO.');
            }
        });
    });
}

function poGridEditChecked() {
    var ids = poGridCheckedIds();

    if (ids.length === 0) {
        poGridAlert('Pilih satu baris yang akan diedit.');
        return;
    }

    if (ids.length > 1) {
        poGridAlert('Edit hanya boleh satu baris.');
        return;
    }

    poGridEditRow(ids[0]);
}

function poGridEditRow(idurut) {
    var row = null;

    $.each(poGridState.rows || [], function (i, r) {
        if (String(r.idurut) === String(idurut)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    poGridBody().children('tr.po-row-draft').remove();

    poGridState.editing = String(row.idurut);
    poGridApply();

    var $editor = poGridBody().children('tr.po-row-draft').last();
    var $qty = $editor.find('input[data-field="qty"]');

    if ($qty.length) {
        $qty.trigger('focus').trigger('select');
    }
}

function poGridCancelEditor($tr) {
    poGridState.editing = false;

    if ($tr && $tr.length) {
        $tr.remove();
    }

    poGridApply();
}

function poGridAddDraft(focus) {
    var $body = poGridBody();
    var $editor = $body.children('tr.po-row-draft').last();

    if ($editor.length) {
        if (focus) {
            poGridOpenSelect2($editor.find('.po-pp'));
        }

        return;
    }

    poGridState.editing = false;

    if ($.trim(String($('#cabang').val() || '')) === '') {
        poGridAlert('Cabang harus dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return;
    }

    if (poGridHeader('#paymenttype') === '') {
        poGridAlert('Payment Type wajib dipilih sebelum input detail.');
        $('#paymenttype').select2('open');
        return;
    }

    if (poGridHeader('#polokal') === '') {
        poGridAlert('PO Lokal / Import wajib dipilih sebelum input detail.');
        $('#polokal').select2('open');
        return;
    }

    if (poGridHeader('#docdate') === '') {
        poGridAlert('Tanggal PO wajib diisi.');
        $('#docdate').trigger('focus');
        return;
    }

    $body.find('tr.po-empty-row').remove();

    var $draft = poGridEditorRow({});
    $body.append($draft);
    poGridInitEditorRow($draft, {});

    poGridTotals();
    $('#poGrid').toggleClass('po-grid-editing', poGridIsEditing());

    if (focus) {
        var $pp = $draft.find('.po-pp');

        if ($pp.length) {
            poGridOpenSelect2($pp);
        }
    }
}


/* ------------------------------------------------------------------ */
/* SHORTCUT                                                           */
/* ------------------------------------------------------------------ */
function poGridShortcutBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

$(document).off('keydown.vppgshortcut').on('keydown.vppgshortcut', function (e) {
    if (!poGridExists() || poGridShortcutBlocked()) {
        return;
    }

    var key = (e.key || '').toLowerCase();

    if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
        e.preventDefault();
        poGridAddDraft(true);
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
        poGridAddDraft(true);
        return;
    }

    if (key === 'e') {
        var $editor = poGridBody().children('tr.po-row-draft').last();

        if ($editor.length) {
            poGridSaveRow($editor);
        } else {
            poGridEditChecked();
        }

        return;
    }

    poGridDeleteChecked();
});

/* ------------------------------------------------------------------ */
/* ESC = tutup dropdown Select2 + batalkan baris editor               */
/* ------------------------------------------------------------------ */
function poGridCloseOpenSelect2() {
    $('#poGrid select.select2-hidden-accessible').each(function () {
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

if (!window.poGridEscCaptureBound) {
    window.poGridEscCaptureBound = true;

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !poGridExists()) {
            return;
        }

        if ($('.modal.show').length || $('.swal2-container').length) {
            return;
        }

        var $target = $(e.target);
        var gridOpen = $('#poGrid .select2-container--open').length > 0;
        var fromGrid = $target.closest('#poGrid').length > 0 || gridOpen;

        if (!fromGrid) {
            return;
        }

        var $editor = poGridBody().children('tr.po-row-draft').last();

        if (!$editor.length) {
            return;
        }

        e.preventDefault();

        poGridCloseOpenSelect2();
        poGridCancelEditor($editor);
    }, true);
}

/* ------------------------------------------------------------------ */
/* PANAH ATAS/BAWAH + SPACE                                           */
/* ------------------------------------------------------------------ */
$(document).off('keydown.vppgridnav', '#poGrid').on('keydown.vppgridnav', '#poGrid', function (e) {
    var $target = $(e.target);

    if (poGridShortcutBlocked()) {
        return;
    }

    if ($target.is('input.po-input, textarea, select, .select2-search__field')) {
        return;
    }

    if ($('#poGrid .select2-container--open').length) {
        return;
    }

    var $checks = poGridBody().find('tr.po-row-saved .row-check');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!$checks.length) {
            return;
        }

        e.preventDefault();

        var $row = $target.closest('tr.po-row-saved');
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
            : $target.closest('tr.po-row-saved').find('.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});


/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
function poGridEditorDirty($tr) {
    if (!$tr || !$tr.length) {
        return false;
    }

    if ($.trim(String($tr.attr('data-idurut') || '')) !== '') {
        return true;
    }

    return $.trim(String($tr.attr('data-docnopp') || '')) !== ''
        || $.trim(String($tr.find('.po-pp').val() || '')) !== '';
}

$(function () {
    if (!poGridExists()) {
        return;
    }

    $(document).off('keydown.vppgridkeytrack').on('keydown.vppgridkeytrack', function (e) {
        poGridLastKey = e.key;
    });

    /* tombol header */
    $('#btnPODetailInput').off('click.vppgrid').on('click.vppgrid', function () {
        poGridAddDraft(true);
    });

    $('#btnPODetailDelete').off('click.vppgrid').on('click.vppgrid', function () {
        poGridDeleteChecked();
    });

    /* tombol urutan detail ▲ / ▼ (toolbar, pola Sales Order) */
    $('#btnPOMoveUp').off('click.vppgridmove').on('click.vppgridmove', function () {
        poGridMoveDetail('up');
    });

    $('#btnPOMoveDown').off('click.vppgridmove').on('click.vppgridmove', function () {
        poGridMoveDetail('down');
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
            poGridAddDraft(true);
        }
    });

    /* search */
    $('#poGridSearch').off('input.vppgrid').on('input.vppgrid', function () {
        poGridState.search = $(this).val();
        poGridApply();
    });

    /* sort */
    $('#poGrid thead').off('click.vppgrid', 'th.po-sortable')
        .on('click.vppgrid', 'th.po-sortable', function () {
            var key = $(this).data('key');

            if (!key) {
                return;
            }

            if (poGridState.sort.key === key) {
                poGridState.sort.dir = (poGridState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                poGridState.sort.key = key;
                poGridState.sort.dir = 'asc';
            }

            poGridApply();
        });

    /* check all */
    $('#poGrid thead').off('change.vppgrid', '#checkAll')
        .on('change.vppgrid', '#checkAll', function () {
            poGridBody().find('.row-check').prop('checked', this.checked);
            poGridTotals();
        });

    poGridBody().off('change.vppgrid', '.row-check').on('change.vppgrid', '.row-check', function () {
        poGridTotals();
    });

    /* klik baris tersimpan */
    poGridBody().off('click.vppgrid', 'tr.po-row-saved')
        .on('click.vppgrid', 'tr.po-row-saved', function (e) {
            if ($(e.target).is('input, button, i, a')) {
                return;
            }

            $(this).trigger('focus');

            var $cb = $(this).find('.row-check');
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        });

    /* tombol edit per baris */
    poGridBody().off('click.vppgrid', '.po-btn-edit')
        .on('click.vppgrid', '.po-btn-edit', function () {
            poGridEditRow($(this).closest('tr').data('idurut'));
        });

    /* empty state */
    poGridBody().off('click.vppgridempty', 'tr.po-empty-row')
        .on('click.vppgridempty', 'tr.po-empty-row', function () {
            poGridAddDraft(true);
        });

    $(document).off('keydown.vppgridempty', '#poGrid tr.po-empty-row')
        .on('keydown.vppgridempty', '#poGrid tr.po-empty-row', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                poGridAddDraft(true);
            }
        });

    /* guard Simpan Final */
    $(document).off('submit.vppgrid', '#formPO').on('submit.vppgrid', '#formPO', function (e) {
        var $editor = poGridBody().children('tr.po-row-draft').last();

        if ($editor.length && poGridEditorDirty($editor)) {
            e.preventDefault();
            poGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum Simpan Final.');
            return;
        }

        if (poGridState.loaded && (poGridState.rows || []).length === 0) {
            e.preventDefault();
            poGridAlert('Detail barang belum diisi. Tarik minimal satu No. PO sebelum Simpan Final.');
            return;
        }

        if ($.trim($('#docno').val() || '') === '') {
            e.preventDefault();
            poGridAlert('No. Jurnal belum terbentuk. Periksa Cabang / Job dan Nomor Jurnal.');
        }
    });

    /* autofill cabang sesuai user login (pola sama dengan Add PP) */
    poGridInitBranchAutofill();

    /* muat data awal */
    poGridLoadRows(function () {
        poGridApply();
        poGridRefreshSummary();
    });
});


/* ------------------------------------------------------------------ */
/* URUTAN DETAIL (▲ / ▼)                                              */
/* Baris harus dicentang tepat satu; urutan disimpan pada idurut_view  */
/* (pola sama dengan grid Sales Order / PP).                          */
/* ------------------------------------------------------------------ */
function poGridCheckedRowIds() {
    return poGridBody()
        .find('tr.po-row-saved .row-check:checked')
        .map(function () {
            return $.trim(String($(this).val()));
        })
        .get();
}

function poGridMoveDetail(direction) {
    if (!poGridExists() || poGridMoveBusy) {
        return;
    }

    if (poGridIsEditing()) {
        poGridAlert('Selesaikan atau batalkan baris yang sedang diedit sebelum memindahkan urutan.');
        return;
    }

    var ids = poGridCheckedRowIds();

    if (ids.length === 0) {
        poGridAlert('Centang satu baris detail terlebih dahulu sebelum memindahkan urutan.');
        return;
    }

    if (ids.length > 1) {
        poGridAlert('Pemindahan urutan hanya untuk satu baris.');
        return;
    }

    poGridMoveDetailOrder(ids[0], direction);
}

/* Pindahkan urutan baris detail PO memakai idurut_view (tombol ▲ / ▼) */
function poGridMoveDetailOrder(idurut, direction) {
    if (!idurut || poGridMoveBusy) {
        return;
    }

    poGridMoveBusy = true;

    $.ajax({
        url: HOST_URL + PO_GRID.move,
        type: 'POST',
        dataType: 'json',
        data: {
            idurut: idurut,
            direction: direction
        },
        success: function (res) {
            if (!res || !res.status) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Urutan tidak dapat diubah',
                    text: (res && res.message) ? res.message : 'Terjadi kesalahan pada server'
                });
                return;
            }

            if (res.changed === false) {
                poGridAlert(res.message || 'Urutan sudah berada di batas.');
                return;
            }

            /* tampilkan urutan manual (bukan hasil sort kolom) */
            poGridState.sort = { key: null, dir: 'asc' };

            poGridLoadRows(function () {
                poGridApply();

                if (typeof poGridRefreshSummary === 'function') {
                    poGridRefreshSummary();
                }
            });
        },
        error: function (xhr) {
            console.error(xhr.responseText);

            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Terjadi kesalahan pada server (500)'
            });
        },
        complete: function () {
            poGridMoveBusy = false;
        }
    });
}


