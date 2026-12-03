/* =========================================================================
 * PP (PERMINTAAN PEMBELIAN) - GRID INPUT INLINE (HALAMAN ADD / UPDATE)
 * -------------------------------------------------------------------------
 * Mengganti DataTables + modal #modalDetailPP dengan grid input langsung
 * (pola sama dengan modul Persediaan: PMK / PNM / Transfer / Ajustment).
 *
 * Fitur:
 *  - 1 baris draft selalu tersedia; TAB / ENTER pindah kolom.
 *  - ENTER di kolom terakhir / TAB di kolom terakhir = simpan baris + draft baru.
 *  - Ctrl+Q = baris baru, Ctrl+E = simpan / edit baris terpilih,
 *    Ctrl+D = hapus baris tercentang, Alt+N = baris baru,
 *    panah atas/bawah = pindah baris, Space = centang baris.
 *  - Select2 barang / batch / capex otomatis membuka pencarian saat fokus via TAB.
 *  - Search & sort client-side + GRAND TOTAL qty.
 *  - Tampilan angka (Qty, Stok, GRAND TOTAL, dan input Qty saat edit inline)
 *    memakai 2 angka desimal (PP_GRID_QTY_DEC); ke server tetap dikirim 4
 *    desimal sehingga tidak mengubah struktur data.
 *  - Edit baris tersimpan dilakukan IN-PLACE (editor muncul di posisi baris
 *    yang diedit), bukan dipindah ke baris paling bawah.
 *
 * Endpoint (tidak ada perubahan struktur database):
 *  - GET/POST purchase/trans/list_tmp_pp_dtl_grid  -> daftar baris draft
 *  - POST     purchase/trans/savePPDetail          -> simpan / update baris
 *  - POST     purchase/trans/delete_pp_detail      -> hapus baris
 *  - POST     api/globalmodule/list_item | list_batch_item | list_capex
 *  - POST     api/globalmodule/list_unit_item
 *  - GET      purchase/trans/see_stock_itemperbranch
 * ========================================================================= */

var PP_GRID = {
    rows: 'purchase/trans/list_tmp_pp_dtl_grid',
    save: 'purchase/trans/savePPDetail',
    del: 'purchase/trans/delete_pp_detail',
    move: 'purchase/trans/movePPDetailOrder'
};

/* jumlah angka di belakang koma untuk TAMPILAN qty (kolom Qty, grand total,
   dan input qty saat edit inline). Nilai yang dikirim ke server tetap
   dikirim 4 desimal (lihat ppGridSaveRow) agar tidak mengubah struktur data. */
var PP_GRID_QTY_DEC = 2;

var ppGridState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' },
    editing: false,
    saving: false,
    loaded: false
};

var ppGridLastKey = '';

/* penjaga agar tombol ▲ / ▼ tidak mengirim request ganda saat diklik cepat */
var ppGridMoveBusy = false;

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function ppGridExists() {
    return $('#ppGrid').length > 0;
}

function ppGridBody() {
    return $('#ppGridBody');
}

function ppGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
}

function ppGridNum(value) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(value)) || 0;
    }

    return Number(String(value === null || value === undefined ? '' : value).replace(/,/g, '')) || 0;
}

function ppGridDec(value, dec) {
    var n = ppGridNum(value);
    var d = (dec === null || dec === undefined) ? 4 : dec;

    return n.toLocaleString('en-US', {
        minimumFractionDigits: d,
        maximumFractionDigits: d
    });
}

/**
 * Format angka saat diketik (pemisah ribuan + caret tetap) memakai helper
 * global jaccseparator yang sudah dipakai modul lain.
 */
function ppGridFormatNumberInput(el, dec) {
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

/** Rapikan nilai input angka menjadi format 4 desimal (dipanggil saat blur/change). */
function ppGridNormalizeNumberInput(el, dec) {
    if (!el) {
        return;
    }

    var raw = $.trim(String(el.value === null || el.value === undefined ? '' : el.value));

    if (raw === '') {
        return;
    }

    el.value = ppGridDec(raw, (dec === null || dec === undefined) ? 4 : dec);
    ppGridFormatNumberInput(el, dec);
}

function ppGridFormatText(value, dec) {
    if (typeof jtsFormatNumber === 'function') {
        return jtsFormatNumber(value, dec);
    }

    var s = String(value === null || value === undefined ? '' : value).replace(/[^0-9.]/g, '');

    if (s === '') {
        return '';
    }

    var parts = s.split('.');
    var intPart = parts.shift() || '';
    var decPart = parts.join('').substring(0, dec);

    intPart = intPart.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return decPart === '' ? intPart : (intPart || '0') + '.' + decPart;
}

function ppGridToast(message, icon) {
    Swal.fire({
        toast: true,
        position: 'bottom-end',
        icon: icon || 'success',
        title: message,
        showConfirmButton: false,
        timer: 1400,
        timerProgressBar: true
    });
}

function ppGridAlert(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan',
        text: message
    });
}

function ppGridDocno() {
    var prefix = $.trim($('#prefix').val() || '').toUpperCase();
    var infix = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '').toUpperCase();

    if (prefix !== '' && infix !== '' && suffix !== '') {
        return prefix + '/' + infix + '/' + suffix;
    }

    var docno = $.trim($('#docno').val() || '');

    if (docno !== '' && docno.indexOf('/') > 0) {
        var parts = docno.split('/');
        parts[0] = parts[0].trim();
        return parts.join('/');
    }

    return docno;
}

function ppGridDropdownParent() {
    var $parent = $('.corp-form-container').first();

    return $parent.length ? $parent : $(document.body);
}

function ppGridHeader(field) {
    return $.trim($(field).val() || '');
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function ppGridLoadRows(after) {
    if (!ppGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + PP_GRID.rows,
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            ppGridState.rows = (res && res.items) ? res.items : [];
            ppGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function () {
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail PP tidak dapat dimuat.'
            });

            dfd.reject();
        }
    });

    return dfd.promise();
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function ppGridEmptyRow() {
    return '' +
        '<tr class="pp-empty-row"><td colspan="10" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada data detail. ' +
        '   Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>) untuk menambah barang.' +
        '</td></tr>';
}

function ppGridSavedRow(row) {
    var idurut = ppGridEsc(row.idurut);
    var qty = ppGridNum(row.qty);

    return '' +
        '<tr class="pp-row-saved" tabindex="0" data-idurut="' + idurut + '"' +
        '    data-idbarang="' + ppGridEsc(ppGridCode(row.idbarang)) + '"' +
        '    data-nmbarang="' + ppGridEsc($.trim(row.nmbarang || '')) + '"' +
        '    data-batch="' + ppGridEsc($.trim(row.batch || '')) + '"' +
        '    data-capexno="' + ppGridEsc($.trim(row.capexno || '')) + '"' +
        '    data-unit="' + ppGridEsc($.trim(row.unit || '')) + '"' +
        '    data-qty="' + qty + '"' +
        '    data-description="' + ppGridEsc($.trim(row.description || '')) + '">' +
        '  <td class="pp-col-no"><input type="checkbox" class="row-check" value="' + idurut + '"></td>' +
        '  <td title="' + ppGridEsc(row.idbarang) + '">' + ppGridEsc($.trim(row.idbarang || '')) + '</td>' +
        '  <td title="' + ppGridEsc(row.nmbarang) + '"><span class="pp-readonly-text">' + ppGridEsc($.trim(row.nmbarang || '')) + '</span></td>' +
        '  <td title="' + ppGridEsc(row.batch) + '"><span class="pp-readonly-text">' + ppGridEsc($.trim(row.batch || '')) + '</span></td>' +
        '  <td>' + ppGridEsc($.trim(row.capexno || '')) + '</td>' +
        '  <td class="text-center">' + ppGridEsc($.trim(row.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="pp-readonly-number">' + ppGridDec(qty, PP_GRID_QTY_DEC) + '</span></td>' +
        '  <td class="text-end"><span class="pp-readonly-number">-</span></td>' +
        '  <td title="' + ppGridEsc(row.description) + '"><span class="pp-readonly-text">' + ppGridEsc($.trim(row.description || '')) + '</span></td>' +
        '  <td class="pp-col-aksi">' +
        '      <button type="button" class="pp-btn pp-btn-edit" data-act="edit" title="Edit baris (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

function ppGridCode(value) {
    return $.trim(String(value === null || value === undefined ? '' : value)).toUpperCase();
}

/* true hanya saat mengedit baris tersimpan (bukan baris draft baru) */
function ppGridIsEditing() {
    return $.trim(String(ppGridState.editing === false ? '' : (ppGridState.editing || ''))) !== '';
}

function ppGridSortIndicator() {
    $('#ppGrid thead th.pp-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('pp-sort-asc pp-sort-desc');

        if ($th.data('key') === ppGridState.sort.key) {
            $th.addClass(ppGridState.sort.dir === 'asc' ? 'pp-sort-asc' : 'pp-sort-desc');
        }
    });
}

function ppGridVisibleRows() {
    var rows = (ppGridState.rows || []).slice();
    var term = $.trim(String(ppGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.idbarang, r.nmbarang, r.batch, r.capexno, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = ppGridState.sort.key;

    if (key) {
        var dir = (ppGridState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty') {
                return (ppGridNum(a.qty) - ppGridNum(b.qty)) * dir;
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

function ppGridTotals() {
    var qty = 0;

    $.each(ppGridState.rows || [], function (i, r) {
        qty += ppGridNum(r.qty);
    });

    $('#totalQty').text(ppGridDec(qty, PP_GRID_QTY_DEC));
    $('#ppDetailTotalRow').text((ppGridState.rows || []).length);

    var checked = ppGridBody().find('.row-check:checked').length;
    var total = ppGridBody().find('.row-check').length;

    $('#checkAll')
        .prop('checked', total > 0 && total === checked)
        .prop('indeterminate', checked > 0 && checked < total);

    $('#btnPPDetailDelete').prop('disabled', checked === 0);
}

/**
 * Susun ulang grid: baris tersimpan (mengikuti search & sort) + baris editor.
 * Node editor di-detach dulu supaya isian yang sedang diketik tidak hilang.
 */
function ppGridApply() {
    if (!ppGridExists()) {
        return;
    }

    var $body = ppGridBody();
    var $editor = $body.children('tr.pp-row-draft').detach();
    var editorPlaced = false;

    $body.empty();

    $.each(ppGridVisibleRows(), function (i, row) {
        /* baris yang sedang diedit → editor inline ditampilkan DI POSISI
           BARIS ITU (in-place), bukan selalu dipindah ke baris paling bawah */
        if (ppGridState.editing && String(row.idurut) === String(ppGridState.editing)) {
            if (!editorPlaced) {
                if (!$editor.length) {
                    $editor = ppGridEditorRow(row);
                    ppGridInitEditorRow($editor, row);
                }

                $body.append($editor);
                editorPlaced = true;
            }

            return;
        }

        $body.append(ppGridSavedRow(row));
    });

    /* Draft baris baru (atau editor baris edit yang tidak ikut tampil karena
       tersaring search) tetap ditampilkan di baris paling bawah. */
    if (!editorPlaced) {
        if ($editor.length) {
            $body.append($editor);
        } else if (ppGridState.editing) {
            var editRow = null;

            $.each(ppGridState.rows || [], function (i, r) {
                if (String(r.idurut) === String(ppGridState.editing)) {
                    editRow = r;
                    return false;
                }
            });

            if (editRow) {
                var $edit = ppGridEditorRow(editRow);
                $body.append($edit);
                ppGridInitEditorRow($edit, editRow);
            } else {
                ppGridState.editing = false;
            }
        }
    }

    if (!$body.children('tr').length) {
        $body.append(ppGridEmptyRow());
    }

    ppGridSortIndicator();
    ppGridTotals();

    /* sembunyikan tombol edit baris lain saat mengedit baris tersimpan */
    $('#ppGrid').toggleClass('pp-grid-editing', ppGridIsEditing());
}



/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function ppGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    var $tr = $('<tr class="pp-row-draft"></tr>')
        .attr('data-idurut', data.idurut || '')
        .attr('data-idbarang', ppGridCode(data.idbarang || ''))
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .toggleClass('pp-row-edit', isEdit);

    /* 1. checkbox / penanda mode */
    $tr.append($('<td class="pp-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    /* 2. ID barang */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<select class="pp-item" data-field="idbarang" style="width:100%"></select>')
    ));

    /* 3. nama barang (otomatis) */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<input type="text" class="pp-cell-input" data-field="nmbarang" readonly tabindex="-1" placeholder="Otomatis">')
            .val(data.nmbarang || '')
    ));

    /* 4. batch / specification + tombol New */
    var $batchCell = $('<td class="pp-cell pp-cell-batch"></td>');
    var $batchWrap = $('<div class="pp-batch-wrap"></div>');

    $batchWrap.append($('<select class="pp-batch" data-field="batch" style="width:100%"></select>'));
    $batchWrap.append('<button type="button" class="pp-btn-new" data-act="new-spec" title="Tambah Batch / Specification baru">' +
        '<i class="fa fa-plus"></i></button>');

    $batchCell.append($batchWrap);
    $tr.append($batchCell);

    /* 5. no. capex */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<select class="pp-capex" data-field="capexno" style="width:100%"></select>')
    ));

    /* 6. satuan (native select, diisi dari master satuan item) */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<select class="pp-cell-select pp-input" data-field="unit"></select>')
            .append(new Option('-- Pilih --', ''))
    ));

    /* 7. qty (tampilan & input 2 angka desimal) */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<input type="text" class="pp-cell-input text-end pp-num pp-input" data-field="qty" data-dec="' + PP_GRID_QTY_DEC + '" placeholder="0.00">')
            .val(data.qty !== undefined && data.qty !== null ? ppGridDec(data.qty, PP_GRID_QTY_DEC) : '')
    ));

    /* 8. info stok (readonly, tampilan 2 desimal) */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<input type="text" class="pp-cell-input text-end pp-stock" data-field="stok" readonly tabindex="-1" placeholder="0.00">')
    ));

    /* 9. keterangan (kolom terakhir -> Enter / Tab menyimpan) */
    $tr.append($('<td class="pp-cell"></td>').append(
        $('<input type="text" class="pp-cell-input pp-input pp-last-cell" data-field="description" maxlength="200" placeholder="Keterangan" style="text-transform:uppercase">')
            .val(data.description || '')
    ));

    /* 10. aksi simpan / batal */
    var $act = $('<td class="pp-col-aksi"></td>');

    $act.append('<button type="button" class="pp-btn pp-btn-save" data-act="save" title="Simpan baris (Enter)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="pp-btn pp-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

/* ------------------------------------------------------------------ */
/* INISIALISASI EDITOR                                                */
/* ------------------------------------------------------------------ */
function ppGridInitEditorRow($tr, data) {
    data = data || {};

    var code = ppGridCode(data.idbarang || $tr.attr('data-idbarang') || '');
    $tr.attr('data-idbarang', code);

    ppGridInitItemSelect($tr, code);
    ppGridInitBatchSelect($tr, $.trim(data.batch || ''), code);
    ppGridInitCapexSelect($tr, $.trim(data.capexno || ''));

    if (code !== '') {
        ppGridLoadUnits($tr, $.trim(data.unit || ''));
        ppGridLoadStock($tr);
    }

    ppGridBindRow($tr);
}

function ppGridBindRow($tr) {
    $tr.off('.ppgrid');

    $tr.on('keydown.ppgrid', 'input.pp-input, select.pp-input', ppGridRowKeydown);

    $tr.on('input.ppgrid', 'input.pp-num', function () {
        ppGridFormatNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
    });

    $tr.on('blur.ppgrid change.ppgrid', 'input.pp-num', function () {
        ppGridNormalizeNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
    });

    $tr.on('click.ppgrid', '[data-act="save"]', function () {
        ppGridSaveRow($tr);
    });

    $tr.on('click.ppgrid', '[data-act="cancel"]', function () {
        ppGridCancelEditor($tr);
    });

    $tr.on('click.ppgrid', '[data-act="new-spec"]', function () {
        ppGridNewSpec($tr);
    });

    ppGridBindSelect2AutoOpen($tr);
}

function ppGridRowKeydown(e) {
    var $el = $(this);

    if ($el.hasClass('select2-hidden-accessible')) {
        return;
    }

    var $tr = $el.closest('tr');

    if (e.key === 'Enter') {
        e.preventDefault();

        if ($el.hasClass('pp-last-cell')) {
            ppGridSaveRow($tr);
            return;
        }

        ppGridFocusNext($el);
        return;
    }

    if (e.key === 'Tab' && !e.shiftKey && $el.hasClass('pp-last-cell')) {
        e.preventDefault();
        ppGridSaveRow($tr);
    }
}

function ppGridFocusable($tr) {
    return $tr.find('.pp-item, .pp-batch, .pp-capex, select[data-field="unit"], input[data-field="qty"], input[data-field="description"]');
}

function ppGridFocusNext($el) {
    var $tr = $el.closest('tr');
    var $list = ppGridFocusable($tr);
    var idx = $list.index($el);

    if (idx < 0) {
        return;
    }

    var $next = $list.eq(idx + 1);

    if (!$next.length) {
        return;
    }

    if ($next.hasClass('pp-item') || $next.hasClass('pp-batch') || $next.hasClass('pp-capex')) {
        ppGridOpenSelect2($next);
    } else {
        $next.trigger('focus');
    }
}

function ppGridFocusRow($tr, field) {
    var $target = $tr.find('[data-field="' + field + '"]');

    if (!$target.length) {
        return;
    }

    if ($target.hasClass('pp-item') || $target.hasClass('pp-batch') || $target.hasClass('pp-capex')) {
        ppGridOpenSelect2($target);
    } else {
        $target.trigger('focus');
    }
}

/* ------------------------------------------------------------------ */
/* KEYBOARD SUPPORT SELECT2                                           */
/* ------------------------------------------------------------------ */
function ppGridSelect2SearchField($select) {
    var $search = $();
    var inst = $select && $select.length ? $select.data('select2') : null;

    if (inst && inst.$dropdown) {
        $search = inst.$dropdown.find('.select2-search__field');
    }

    if (!$search.length) {
        /* dropdownParent memindahkan dropdown keluar dari .select2-container,
           jadi fallback dicari pada dropdown yang benar-benar tampil */
        $search = $('.select2-dropdown .select2-search__field:visible').last();
    }

    if (!$search.length) {
        $search = $('.select2-search__field:visible').last();
    }

    return $search;
}

/**
 * Fokuskan kotak pencarian milik Select2 tertentu.
 * Wajib memakai instance ($dropdown) karena dropdown bisa dipindah
 * oleh `dropdownParent` ke luar elemen container Select2.
 */
function ppGridFocusSearchOf($select) {
    var $search = ppGridSelect2SearchField($select);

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

function ppGridFocusOpenSearch() {
    var $open = $('#ppGrid .select2-container--open');
    var $select = $open.length
        ? $open.first().prev('select.select2-hidden-accessible')
        : $();

    return ppGridFocusSearchOf($select);
}

function ppGridOpenSelect2($select) {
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
        ppGridFocusSearchOf($select);
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
}

function ppGridBindSelect2AutoOpen($tr) {
    $tr.off('focusin.ppgridopen', '.select2-selection')
        .on('focusin.ppgridopen', '.select2-selection', function () {
            if (ppGridLastKey !== 'Tab') {
                return;
            }

            var $select = $(this).closest('td').find('select.select2-hidden-accessible').first();

            if ($select.length) {
                ppGridOpenSelect2($select);
            }
        });
}

/* Setiap dropdown Select2 dibuka (klik / TAB / program), fokus langsung
   pindah ke kotak pencarian. Memakai instance Select2 ($dropdown) karena
   dropdownParent dapat memindahkan dropdown ke luar .select2-container. */
$(document).off('select2:open.ppgrid').on('select2:open.ppgrid', function (e) {
    var $select = $(e.target);

    var focusSearch = function () {
        if ($select.length && $select.hasClass('select2-hidden-accessible')) {
            ppGridFocusSearchOf($select);
            return;
        }

        ppGridFocusOpenSearch();
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
});

/* TAB di kotak pencarian Select2 grid => tutup dropdown & lanjut kolom kanan */
$(document).off('keydown.ppgridsearchtab', '.select2-search__field')
    .on('keydown.ppgridsearchtab', '.select2-search__field', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) {
            return;
        }

        var $open = $('#ppGrid .select2-container--open');

        if (!$open.length) {
            return;
        }

        var $select = $open.first().prev('select.select2-hidden-accessible');
        var $row = $select.closest('tr');

        if (!$select.length || !$row.length) {
            return;
        }

        e.preventDefault();

        try {
            $select.select2('close');
        } catch (err) {
            /* abaikan */
        }

        ppGridFocusNext($select);
    });

/* ------------------------------------------------------------------ */
/* SELECT2: ID BARANG                                                 */
/* ------------------------------------------------------------------ */
function ppGridInitItemSelect($tr, code) {
    var $item = $tr.find('.pp-item');

    if ($item.data('select2')) {
        $item.select2('destroy');
    }

    $item.empty();

    $item.select2({
        placeholder: 'Cari barang (min 2 huruf)...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 2,
        dropdownParent: ppGridDropdownParent(),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_item',
            type: 'POST',
            dataType: 'json',
            delay: 150,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _pagesize_: 30,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 2,
                    _paramglobal_: '',
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                var more = (typeof data.more !== 'undefined')
                    ? data.more
                    : (params.page * 30) < (data.total_count || 0);

                var results = $.map(data.items || [], function (it) {
                    var id = $.trim(String(it.id || it.idbarang || ''));

                    return {
                        id: id,
                        text: id + ' - ' + $.trim(String(it.nmbarang || '')),
                        idbarang: id,
                        nmbarang: $.trim(String(it.nmbarang || ''))
                    };
                });

                return {
                    results: results,
                    pagination: { more: more }
                };
            },
            cache: true
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: function (repo) {
            if (repo.loading) {
                return repo.text;
            }

            return "<div>" + ppGridEsc(repo.idbarang || repo.id) +
                " <i class='fa fa-circle-o'></i> " + ppGridEsc(repo.nmbarang || repo.text) + "</div>";
        },
        templateSelection: function (repo) {
            return repo.idbarang || repo.text;
        }
    })
        .off('.ppgrid')
        .on('select2:select.ppgrid', function (e) {
            ppGridApplyItem($tr, e.params.data);
        })
        .on('select2:clear.ppgrid', function () {
            ppGridApplyItem($tr, null);
        });

    if (code) {
        $item.append(new Option(code, code, true, true));
        $item.val(code).trigger('change.select2');
    }
}

function ppGridApplyItem($tr, data) {
    var code = data ? ppGridCode(data.idbarang || data.id || '') : '';

    $tr.attr('data-idbarang', code);
    $tr.find('input[data-field="nmbarang"]').val(data ? $.trim(String(data.nmbarang || '')) : '');

    var $batch = $tr.find('.pp-batch');

    if ($batch.data('select2')) {
        $batch.select2('destroy');
    }

    $batch.empty();
    ppGridInitBatchSelect($tr, '', code);

    if (code === '') {
        $tr.find('select[data-field="unit"]').empty().append(new Option('-- Pilih --', ''));
        ppGridSetStock($tr, 0);
        return;
    }

    ppGridLoadUnits($tr, '');
    ppGridLoadStock($tr);

    window.setTimeout(function () {
        ppGridOpenSelect2($tr.find('.pp-batch'));
    }, 60);
}


/* ------------------------------------------------------------------ */
/* SELECT2: BATCH / SPEC                                              */
/* ------------------------------------------------------------------ */
function ppGridInitBatchSelect($tr, selected, code) {
    var $batch = $tr.find('.pp-batch');

    if ($batch.data('select2')) {
        $batch.select2('destroy');
    }

    $batch.select2({
        placeholder: 'Batch / Spec',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        dropdownParent: ppGridDropdownParent(),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_batch_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    _parameterx_: code || $tr.attr('data-idbarang') || '',
                    _var_: params.term || '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                var results = $.map(data.items || [], function (it) {
                    return { id: it.batch, text: it.batch, batch: it.batch };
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

            return "<div>" + ppGridEsc(repo.batch || repo.text) + "</div>";
        },
        templateSelection: function (repo) {
            return repo.batch || repo.text;
        }
    })
        .off('.ppgrid')
        .on('select2:select.ppgrid select2:clear.ppgrid', function () {
            ppGridLoadStock($tr);
            window.setTimeout(function () {
                ppGridOpenSelect2($tr.find('.pp-capex'));
            }, 60);
        });

    if (selected) {
        $batch.append(new Option(selected, selected, true, true));
        $batch.val(selected).trigger('change.select2');
    }
}

/* ------------------------------------------------------------------ */
/* SELECT2: NO. CAPEX                                                 */
/* ------------------------------------------------------------------ */
function ppGridInitCapexSelect($tr, selected) {
    var $capex = $tr.find('.pp-capex');

    if ($capex.data('select2')) {
        $capex.select2('destroy');
    }

    $capex.empty();

    $capex.select2({
        placeholder: 'No. Capex (opsional)',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        dropdownParent: ppGridDropdownParent(),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_capex',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _perpage_: 30,
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                var results = $.map(data.items || [], function (it) {
                    return {
                        id: it.docno,
                        text: it.text || it.docno,
                        docno: it.docno,
                        desc_jns: it.desc_jns || ''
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

            return "<div>" + ppGridEsc(repo.docno || repo.text) +
                (repo.desc_jns ? " <i class='fa fa-circle-o'></i> " + ppGridEsc(repo.desc_jns) : '') +
                "</div>";
        },
        templateSelection: function (repo) {
            return repo.docno || repo.text;
        }
    })
        .off('.ppgrid')
        .on('select2:select.ppgrid', function () {
            window.setTimeout(function () {
                ppGridFocusRow($tr, 'unit');
            }, 60);
        });

    if (selected) {
        $capex.append(new Option(selected, selected, true, true));
        $capex.val(selected).trigger('change.select2');
    }
}


/* ------------------------------------------------------------------ */
/* SATUAN + STOK                                                      */
/* ------------------------------------------------------------------ */
function ppGridSetStock($tr, value) {
    $tr.find('input[data-field="stok"]').val(ppGridDec(value, PP_GRID_QTY_DEC));
}

function ppGridLoadUnits($tr, selected) {
    var code = $tr.attr('data-idbarang') || '';
    var $unit = $tr.find('select[data-field="unit"]');

    $unit.empty().append(new Option('-- Pilih --', ''));

    if (code === '') {
        return;
    }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_unit_item',
        type: 'POST',
        dataType: 'json',
        data: {
            _search_: '',
            idbarang: code
        },
        success: function (res) {
            var items = (res && res.items) ? res.items : [];
            var chosen = '';

            $.each(items, function (i, it) {
                var conv = parseFloat(it.conv_value || 1) || 1;
                var label = it.idunit;

                if (conv > 1) {
                    label += ' — 1 ' + it.idunit + ' = ' + conv + ' ' + (it.unit_default || '');
                }

                if ((it.cdefault || '').toUpperCase() === 'YES') {
                    label += ' ★';
                }

                $unit.append(new Option(label, it.idunit));

                if (chosen === '' && selected && it.idunit === selected) {
                    chosen = it.idunit;
                }

                if (chosen === '' && (it.cdefault || '').toUpperCase() === 'YES') {
                    chosen = it.idunit;
                }
            });

            if (items.length && chosen === '') {
                chosen = items[0].idunit;
            }

            if (selected && $unit.find('option[value="' + selected + '"]').length === 0) {
                $unit.append(new Option(selected, selected));
                chosen = selected;
            }

            $unit.val(chosen);
        },
        error: function () {
            $unit.empty().append(new Option('-- Pilih --', ''));
        }
    });
}

function ppGridLoadStock($tr) {
    var branch = $.trim($('#cabang').val() || '');
    var code = $tr.attr('data-idbarang') || '';
    var batch = $tr.find('.pp-batch').val() || '';

    if (branch === '' || code === '') {
        ppGridSetStock($tr, 0);
        return;
    }

    $.ajax({
        url: HOST_URL + 'purchase/trans/see_stock_itemperbranch',
        type: 'GET',
        dataType: 'json',
        data: {
            idbranch: branch,
            idbarang: code,
            batch: batch
        },
        success: function (res) {
            var qty = (res && res.status) ? parseFloat(res.data.total_onhand || 0) : 0;
            ppGridSetStock($tr, qty);
        },
        error: function () {
            ppGridSetStock($tr, 0);
        }
    });
}


/* ------------------------------------------------------------------ */
/* AMBIL NILAI BARIS                                                  */
/* ------------------------------------------------------------------ */
function ppGridCollect($tr) {
    var qtyText = $tr.find('input[data-field="qty"]').val();

    return {
        idurut: $.trim(String($tr.attr('data-idurut') || '')),
        idbarang: ppGridCode($tr.attr('data-idbarang') || ''),
        nmbarang: $.trim(String($tr.find('input[data-field="nmbarang"]').val() || '')),
        batch: $.trim(String($tr.find('.pp-batch').val() || '')),
        capexno: ppGridCode($tr.find('.pp-capex').val() || ''),
        unit: $.trim(String($tr.find('select[data-field="unit"]').val() || '')),
        qtyText: qtyText,
        qty: ppGridNum(qtyText),
        description: $.trim(String($tr.find('input[data-field="description"]').val() || '')).toUpperCase()
    };
}

function ppGridRowDirty($tr) {
    if (!$tr || !$tr.length) {
        return false;
    }

    var d = ppGridCollect($tr);

    return d.idbarang !== ''
        || d.batch !== ''
        || d.capexno !== ''
        || d.unit !== ''
        || $.trim(String(d.qtyText || '')) !== ''
        || d.description !== '';
}

/* ------------------------------------------------------------------ */
/* VALIDASI                                                           */
/* ------------------------------------------------------------------ */
function ppGridValidateRow(data) {
    if (data.idbarang === '') {
        return 'ID Barang wajib diisi.';
    }

    if (data.nmbarang === '') {
        return 'Nama Barang belum terbentuk. Pilih ulang ID Barang.';
    }

    if (data.unit === '') {
        return 'Satuan wajib diisi.';
    }

    if (!(data.qty > 0)) {
        return 'Quantity wajib diisi dan harus lebih besar dari 0.';
    }

    if (data.description === '') {
        return 'Keterangan detail wajib diisi.';
    }

    return '';
}

function ppGridIsDuplicate(data) {
    var found = false;

    $.each(ppGridState.rows || [], function (i, r) {
        if (data.idurut !== '' && String(r.idurut) === String(data.idurut)) {
            return;
        }

        if (ppGridCode(r.idbarang) === data.idbarang
            && $.trim(String(r.nmbarang || '')).toUpperCase() === data.nmbarang.toUpperCase()
            && ppGridCode(r.capexno) === data.capexno
            && $.trim(String(r.unit || '')).toUpperCase() === data.unit.toUpperCase()
            && $.trim(String(r.batch || '')).toUpperCase() === data.batch.toUpperCase()
            && ppGridNum(r.qty) === data.qty
            && $.trim(String(r.description || '')).toUpperCase() === data.description) {
            found = true;
            return false;
        }
    });

    return found;
}

function ppGridValidateHeader() {
    if (ppGridHeader('#cabang') === '') {
        ppGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return false;
    }

    if (ppGridHeader('#docdate') === '') {
        ppGridAlert('Tanggal PP wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (ppGridHeader('#estpakai') === '') {
        ppGridAlert('Estimasi Tanggal Pakai wajib diisi.');
        $('#estpakai').trigger('focus');
        return false;
    }

    if (ppGridHeader('#keterangan') === '') {
        ppGridAlert('Keterangan PP wajib diisi.');
        $('#keterangan').trigger('focus');
        return false;
    }

    if (ppGridDocno() === '') {
        ppGridAlert('No. Jurnal belum lengkap. Periksa prefix / infix / suffix.');
        return false;
    }

    return true;
}


/* ------------------------------------------------------------------ */
/* SIMPAN BARIS                                                       */
/* ------------------------------------------------------------------ */
function ppGridSaveRow($tr) {
    if (!ppGridExists() || !$tr || !$tr.length || ppGridState.saving) {
        return;
    }

    var data = ppGridCollect($tr);
    var error = ppGridValidateRow(data);

    if (error !== '') {
        ppGridAlert(error);
        return;
    }

    if (!ppGridValidateHeader()) {
        return;
    }

    if (ppGridIsDuplicate(data)) {
        ppGridAlert('Tidak boleh menginputkan item yang sama dengan keterangan yang sama.');
        return;
    }

    var docno = ppGridDocno();
    var fd = new FormData();

    fd.append('idurut', data.idurut);
    fd.append('docno', docno);
    fd.append('idbarang', data.idbarang);
    fd.append('nmbarang', data.nmbarang);
    fd.append('batch', data.batch);
    fd.append('capexno', data.capexno);
    fd.append('unit', data.unit);
    fd.append('qty', data.qty.toFixed(4));
    fd.append('description', data.description);
    fd.append('docdate', ppGridHeader('#docdate'));
    fd.append('cabang', ppGridHeader('#cabang'));
    fd.append('pemohon', ppGridHeader('#pemohon'));
    fd.append('estpakai', ppGridHeader('#estpakai'));
    fd.append('keterangan', ppGridHeader('#keterangan'));

    ppGridState.saving = true;
    $tr.addClass('pp-row-busy');

    $.ajax({
        url: HOST_URL + PP_GRID.save,
        type: 'POST',
        data: fd,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function (res) {
            ppGridState.saving = false;

            if (!res || !res.success) {
                ppGridAlert((res && res.message) ? res.message : 'Gagal menyimpan detail PP.');
                $tr.removeClass('pp-row-busy');
                return;
            }

            /* header pertama kali dibuat server -> refresh halaman seperti perilaku lama */
            if (res.reload === true) {
                if (typeof allowPPLeave === 'function') {
                    allowPPLeave();
                }

                window.location.reload();
                return;
            }

            ppGridState.editing = false;
            ppGridToast(data.idurut === '' ? 'Detail tersimpan.' : 'Detail diperbarui.');

            ppGridBody().children('tr.pp-row-draft').remove();

            ppGridLoadRows(function () {
                ppGridApply();

                /* input baris baru -> siapkan draft berikutnya (cepat input banyak baris).
                   update baris -> fokus kembali ke baris tersimpan agar panah/space aktif. */
                if (data.idurut === '') {
                    ppGridAddDraft(true);
                } else {
                    var $lastSaved = ppGridBody().find('tr.pp-row-saved').last();

                    if ($lastSaved.length) {
                        $lastSaved.trigger('focus');
                    }
                }
            });
        },
        error: function (xhr) {
            ppGridState.saving = false;
            $tr.removeClass('pp-row-busy');

            console.error(xhr.responseText);

            ppGridAlert('Terjadi kesalahan server saat menyimpan detail PP.');
        }
    });
}

/* ------------------------------------------------------------------ */
/* HAPUS + EDIT                                                       */
/* ------------------------------------------------------------------ */
function ppGridCheckedIds() {
    return ppGridBody().find('.row-check:checked').map(function () {
        return $(this).val();
    }).get();
}

function ppGridDeleteChecked() {
    var ids = ppGridCheckedIds();

    if (ids.length === 0) {
        ppGridAlert('Pilih baris yang akan dihapus.');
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
            url: HOST_URL + PP_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: ids },
            success: function (res) {
                if (!res || !res.status) {
                    ppGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail PP.');
                    return;
                }

                ppGridToast('Detail dihapus.');
                ppGridState.editing = false;
                ppGridBody().children('tr.pp-row-draft').remove();

                ppGridLoadRows(function () {
                    ppGridApply();
                });
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                ppGridAlert('Terjadi kesalahan server saat menghapus detail PP.');
            }
        });
    });
}

function ppGridEditChecked() {
    var ids = ppGridCheckedIds();

    if (ids.length === 0) {
        ppGridAlert('Pilih satu baris yang akan diedit.');
        return;
    }

    if (ids.length > 1) {
        ppGridAlert('Edit hanya boleh satu baris.');
        return;
    }

    ppGridEditRow(ids[0]);
}

function ppGridEditRow(idurut) {
    var row = null;

    $.each(ppGridState.rows || [], function (i, r) {
        if (String(r.idurut) === String(idurut)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    /* tutup draft / editor yang sedang terbuka */
    ppGridBody().children('tr.pp-row-draft').remove();

    ppGridState.editing = String(row.idurut);
    ppGridApply();

    var $editor = ppGridBody().children('tr.pp-row-draft').last();
    ppGridFocusRow($editor, 'qty');
}

function ppGridCancelEditor($tr) {
    ppGridState.editing = false;

    if ($tr && $tr.length) {
        $tr.remove();
    }

    ppGridApply();
}

function ppGridAddDraft(focus) {
    var $body = ppGridBody();
    var $editor = $body.children('tr.pp-row-draft').last();

    if ($editor.length) {
        if (focus) {
            ppGridFocusRow($editor, 'idbarang');
        }

        return;
    }

    ppGridState.editing = false;

    /* hapus empty state, lalu buat baris editor baru */
    $body.find('tr.pp-empty-row').remove();

    var $draft = ppGridEditorRow({});
    $body.append($draft);
    ppGridInitEditorRow($draft, {});

    ppGridTotals();
    $('#ppGrid').toggleClass('pp-grid-editing', ppGridIsEditing());

    if (focus) {
        ppGridFocusRow($draft, 'idbarang');
    }
}


/* ------------------------------------------------------------------ */
/* NEW BATCH / SPECIFICATION                                          */
/* ------------------------------------------------------------------ */
function ppGridNewSpec($tr) {
    var code = $tr ? ($tr.attr('data-idbarang') || '') : '';

    if (code === '') {
        ppGridAlert('Pilih ID Barang terlebih dahulu sebelum menambah Batch / Specification.');
        return;
    }

    window.ppGridSpecRow = $tr;
    window.ppGridSpecItem = code;

    $('#newbatch').val('').prop('disabled', false).prop('readonly', false);

    var modalElement = document.getElementById('modalNewSpec');

    if (!modalElement || !window.bootstrap) {
        return;
    }

    var modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    modal.show();

    modalElement.addEventListener('shown.bs.modal', function () {
        $('#newbatch').trigger('focus');
    }, { once: true });
}

function ppGridSaveNewSpec() {
    var batch = $.trim(String($('#newbatch').val() || '')).toUpperCase();
    var $tr = window.ppGridSpecRow;
    var code = window.ppGridSpecItem || ($tr ? ($tr.attr('data-idbarang') || '') : '');

    if (batch === '') {
        $('#newbatch').trigger('focus');
        ppGridAlert('Batch / Specification harus diisi.');
        return;
    }

    if (code === '') {
        ppGridAlert('Item Barang belum dipilih.');
        return;
    }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/add_newbatch',
        type: 'POST',
        dataType: 'json',
        data: {
            idbarang: code,
            batch: batch
        },
        success: function (res) {
            if (!res || !res.status) {
                ppGridAlert((res && res.messages) ? res.messages : 'Gagal menyimpan Batch / Specification.');
                return;
            }

            var modalElement = document.getElementById('modalNewSpec');
            var modalInstance = modalElement && window.bootstrap
                ? bootstrap.Modal.getInstance(modalElement)
                : null;

            if (modalInstance) {
                modalInstance.hide();
            }

            if ($tr && $tr.length && $.contains(document, $tr[0])) {
                var $batch = $tr.find('.pp-batch');

                if (!$batch.find('option[value="' + batch + '"]').length) {
                    $batch.append(new Option(batch, batch, true, true));
                }

                $batch.val(batch).trigger('change.select2');
                ppGridLoadStock($tr);
                ppGridFocusRow($tr, 'qty');
            }

            ppGridToast('Batch / Specification tersimpan.');
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            ppGridAlert('Gagal menyimpan Batch / Specification.');
        }
    });
}

/* ------------------------------------------------------------------ */
/* SHORTCUT KEYBOARD                                                  */
/* ------------------------------------------------------------------ */
function ppGridShortcutBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

$(document).off('keydown.ppgridshortcut').on('keydown.ppgridshortcut', function (e) {
    if (!ppGridExists() || ppGridShortcutBlocked()) {
        return;
    }

    var key = (e.key || '').toLowerCase();

    /* Alt + N = baris baru */
    if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
        e.preventDefault();
        ppGridAddDraft(true);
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
        ppGridAddDraft(true);
        return;
    }

    if (key === 'e') {
        var $editor = ppGridBody().children('tr.pp-row-draft').last();

        if ($editor.length) {
            ppGridSaveRow($editor);
        } else {
            ppGridEditChecked();
        }

        return;
    }

    ppGridDeleteChecked();
});

/* Tutup semua dropdown Select2 yang sedang terbuka di dalam grid */
function ppGridCloseOpenSelect2() {
    $('#ppGrid select.select2-hidden-accessible').each(function () {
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

/* Esc = tutup dropdown Select2 yang terbuka + batalkan baris editor.
   Memakai native listener fase CAPTURE karena:
   - dropdown Select2 (dropdownParent) dirender di luar #ppGrid, dan
   - Select2 menutup dropdown-nya lebih dulu pada fase bubble.
   Dengan capture, status dropdown masih terbaca saat Esc ditekan. */
if (!window.ppGridEscCaptureBound) {
    window.ppGridEscCaptureBound = true;

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !ppGridExists()) {
            return;
        }

        if ($('.modal.show').length || $('.swal2-container').length) {
            return;   /* biarkan modal / konfirmasi menangani Esc */
        }

        var $target = $(e.target);
        var gridOpen = $('#ppGrid .select2-container--open').length > 0;
        var fromGrid = $target.closest('#ppGrid').length > 0 || gridOpen;

        if (!fromGrid) {
            return;
        }

        var $editor = ppGridBody().children('tr.pp-row-draft').last();

        if (!$editor.length) {
            return;
        }

        e.preventDefault();

        ppGridCloseOpenSelect2();
        ppGridCancelEditor($editor);
    }, true);
}

/* Panah atas/bawah = pindah baris, Space = centang baris terpilih */
$(document).off('keydown.ppgridnav', '#ppGrid').on('keydown.ppgridnav', '#ppGrid', function (e) {
    var $target = $(e.target);

    if (ppGridShortcutBlocked()) {
        return;
    }

    /* jangan ganggu saat mengetik / memilih di Select2 */
    if ($target.is('input.pp-input, textarea, select, .select2-search__field')) {
        return;
    }

    if ($('#ppGrid .select2-container--open').length) {
        return;
    }

    var $checks = ppGridBody().find('tr.pp-row-saved .row-check');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!$checks.length) {
            return;
        }

        e.preventDefault();

        var $row = $target.closest('tr.pp-row-saved');
        var idx = $row.length
            ? $checks.index($row.find('.row-check'))
            : $checks.index($target);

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
        /* biarkan default untuk tombol / link */
        if ($target.is('button, a')) {
            return;
        }

        var $cb = $target.is('.row-check')
            ? $target
            : $target.closest('tr.pp-row-saved').find('.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});


/* ------------------------------------------------------------------ */
/* SEARCH / SORT / CHECKBOX / INIT                                   */
/* ------------------------------------------------------------------ */
$(function () {
    if (!ppGridExists()) {
        return;
    }

    /* simpan tombol terakhir untuk auto-open Select2 via TAB */
    $(document).on('keydown.ppgridkeytrack', function (e) {
        ppGridLastKey = e.key;
    }).on('mousedown.ppgridkeytrack touchstart.ppgridkeytrack', function () {
        ppGridLastKey = '';
    });

    /* tombol header: + (tambah baris) dan trash (hapus tercentang) */
    $('#btnPPDetailInput').off('click.ppgrid').on('click.ppgrid', function () {
        ppGridAddDraft(true);
    });

    $('#btnPPDetailDelete').off('click.ppgrid').on('click.ppgrid', function () {
        ppGridDeleteChecked();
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

    /* TAB dari field terakhir header (Keterangan) langsung masuk ke grid */
    $('#keterangan').off('keydown.ppgridtab').on('keydown.ppgridtab', function (e) {
        if (e.key === 'Tab' && !e.shiftKey) {
            e.preventDefault();
            ppGridAddDraft(true);
        }
    });

    /* search */
    $('#ppGridSearch').off('input.ppgrid').on('input.ppgrid', function () {
        ppGridState.search = $(this).val();
        ppGridApply();
    });

    /* sort */
    $('#ppGrid thead').off('click.ppgrid', 'th.pp-sortable')
        .on('click.ppgrid', 'th.pp-sortable', function () {
            var key = $(this).data('key');

            if (!key) {
                return;
            }

            if (ppGridState.sort.key === key) {
                ppGridState.sort.dir = (ppGridState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                ppGridState.sort.key = key;
                ppGridState.sort.dir = 'asc';
            }

            ppGridApply();
        });

    /* tombol urutan detail ▲ / ▼ (toolbar, pola Sales Order) */
    $('#btnPPMoveUp').off('click.ppgridmove').on('click.ppgridmove', function () {
        ppGridMoveDetail('up');
    });

    $('#btnPPMoveDown').off('click.ppgridmove').on('click.ppgridmove', function () {
        ppGridMoveDetail('down');
    });

    /* check all */
    $('#ppGrid thead').off('change.ppgrid', '#checkAll')
        .on('change.ppgrid', '#checkAll', function () {
            ppGridBody().find('.row-check').prop('checked', this.checked);
            ppGridTotals();
        });

    /* checkbox baris */
    ppGridBody().off('change.ppgrid', '.row-check').on('change.ppgrid', '.row-check', function () {
        ppGridTotals();
    });

    /* klik baris tersimpan = toggle checkbox */
    ppGridBody().off('click.ppgrid', 'tr.pp-row-saved')
        .on('click.ppgrid', 'tr.pp-row-saved', function (e) {
            if ($(e.target).is('input, button, i, a')) {
                return;
            }

            $(this).trigger('focus');

            var $cb = $(this).find('.row-check');
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        });

    /* klik / Enter pada empty state = tambah baris */
    ppGridBody().off('click.ppgridempty', 'tr.pp-empty-row')
        .on('click.ppgridempty', 'tr.pp-empty-row', function () {
            ppGridAddDraft(true);
        });

    $(document).off('keydown.ppgridempty', '#ppGrid tr.pp-empty-row')
        .on('keydown.ppgridempty', '#ppGrid tr.pp-empty-row', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                ppGridAddDraft(true);
            }
        });

    /* tombol edit per baris */
    ppGridBody().off('click.ppgrid', '.pp-btn-edit')
        .on('click.ppgrid', '.pp-btn-edit', function () {
            ppGridEditRow($(this).closest('tr').data('idurut'));
        });

    /* cegah Simpan Final saat masih ada baris editor berisi */
    $(document).off('submit.ppgrid', '#formPP').on('submit.ppgrid', '#formPP', function (e) {
        var $editor = ppGridBody().children('tr.pp-row-draft').last();

        if ($editor.length && ppGridRowDirty($editor)) {
            e.preventDefault();

            ppGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum Simpan Final.');
            return;
        }

        if (ppGridState.loaded && (ppGridState.rows || []).length === 0) {
            e.preventDefault();
            ppGridAlert('Detail barang belum diisi. Tambahkan minimal satu baris sebelum Simpan Final.');
            return;
        }

        if ($.trim($('#docno').val() || '') === '') {
            e.preventDefault();
            ppGridAlert('No. Jurnal belum terbentuk. Periksa Cabang / Job dan Nomor Jurnal.');
        }
    });

    /* muat data awal */
    ppGridLoadRows(function () {
        ppGridApply();
    });
});



/* ------------------------------------------------------------------ */
/* URUTAN DETAIL (▲ / ▼)                                              */
/* Baris harus dicentang tepat satu; urutan disimpan pada idurut_view  */
/* (pola sama dengan grid Sales Order).                               */
/* ------------------------------------------------------------------ */
function ppGridCheckedRowIds() {
    return ppGridBody()
        .find('tr.pp-row-saved .row-check:checked')
        .map(function () {
            return $.trim(String($(this).val()));
        })
        .get();
}

function ppGridMoveDetail(direction) {
    if (!ppGridExists() || ppGridMoveBusy) {
        return;
    }

    if (ppGridIsEditing()) {
        ppGridAlert('Selesaikan atau batalkan baris yang sedang diedit sebelum memindahkan urutan.');
        return;
    }

    var ids = ppGridCheckedRowIds();

    if (ids.length === 0) {
        ppGridAlert('Centang satu baris detail terlebih dahulu sebelum memindahkan urutan.');
        return;
    }

    if (ids.length > 1) {
        ppGridAlert('Pemindahan urutan hanya untuk satu baris.');
        return;
    }

    ppGridMoveDetailOrder(ids[0], direction);
}

/* Pindahkan urutan baris detail PP memakai idurut_view (tombol ▲ / ▼) */
function ppGridMoveDetailOrder(idurut, direction) {
    if (!idurut || ppGridMoveBusy) {
        return;
    }

    ppGridMoveBusy = true;

    $.ajax({
        url: HOST_URL + PP_GRID.move,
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
                ppGridAlert(res.message || 'Urutan sudah berada di batas.');
                return;
            }

            /* tampilkan urutan manual (bukan hasil sort kolom) */
            ppGridState.sort = { key: null, dir: 'asc' };

            ppGridLoadRows(function () {
                ppGridApply();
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
            ppGridMoveBusy = false;
        }
    });
}

