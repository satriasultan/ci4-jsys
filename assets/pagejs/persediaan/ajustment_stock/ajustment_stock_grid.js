/* =========================================================================
 * AJUSTMENT STOCK (I.Q.A.3) — GRID DETAIL INLINE
 * Tampilan & behaviour mengikuti modul Transfer Lokasi / Add Standart Cost.
 * Endpoint:
 *   POST persediaan/trans/list_tmp_ajustment_stock_dtl_grid
 *   POST persediaan/trans/save_ajustment_stock_detail
 *   POST persediaan/trans/deleteAjustmentStockDetail
 * ========================================================================= */

var astG = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' },
    mode: 'add',
    draft: null,
    saving: false,
    lastKey: '',
    openSelect: null,
    activeIndex: -1
};

function astTable()  { return $('#tmp_ajustmentdtl'); }
function astBody()   { return $('#tmpAjustmentBody'); }
function astExists() { return astBody().length > 0; }
function astEditor() { return astBody().find('tr.ast-row-draft'); }

function astEscHtml(v) {
    return $('<div>').text(v == null ? '' : String(v)).html();
}

function astNum(v) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(v)) || 0;
    }

    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function astDec(v, dec) {
    dec = (dec == null) ? 4 : dec;

    return astNum(v).toLocaleString('en-US', {
        minimumFractionDigits: dec,
        maximumFractionDigits: dec
    });
}

function astSetNum($el, v) {
    if (!$el || !$el.length) { return; }

    $el.val(astNum(v));

    if (typeof jaccseparator === 'function') {
        try { jaccseparator($el[0], { maxDecimals: 4 }); return; } catch (e) { /* abaikan */ }
    }

    if (typeof _jtsseparator === 'function') {
        try { _jtsseparator($el[0]); } catch (e) { /* abaikan */ }
    }
}

function astFormatInput(el) {
    if (!el) { return; }

    if (typeof jaccseparator === 'function') {
        try { jaccseparator(el, { maxDecimals: 4 }); return; } catch (e) { /* abaikan */ }
    }

    if (typeof _jtsseparator === 'function') {
        try { _jtsseparator(el); } catch (e2) { /* abaikan */ }
    }
}

function astToast(msg, icon) {
    if (typeof Swal === 'undefined') { alert(msg); return; }

    Swal.fire({
        icon: icon || 'info',
        title: (icon === 'error') ? 'Gagal' : 'Informasi',
        text: msg,
        timer: (icon === 'success') ? 1300 : undefined,
        showConfirmButton: (icon !== 'success')
    });
}

function astDocno() {
    var d = $.trim($('#docno').val() || '');
    if (d !== '') { return d; }

    return $.trim($('#prefix').val() || '') + '/' +
           $.trim($('#infix').val() || '') + '/' +
           $.trim($('#suffix').val() || '');
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function astVisibleRows() {
    var rows = (astG.rows || []).slice();
    var term = $.trim(String(astG.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.idbarang, r.nmbarang, r.idlocation, r.dk, r.batch, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = astG.sort.key;

    if (key) {
        var dir = (astG.sort.dir === 'desc') ? -1 : 1;
        var numeric = ['qty', 'valqty', 'val', 'valsum', 'qtystock'];

        rows.sort(function (a, b) {
            if (numeric.indexOf(key) !== -1) {
                return (astNum(a[key]) - astNum(b[key])) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) { return 0; }
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function astSortIndicator() {
    astTable().find('thead th.tl-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('tl-sort-asc tl-sort-desc');

        if ($th.data('key') === astG.sort.key) {
            $th.addClass(astG.sort.dir === 'asc' ? 'tl-sort-asc' : 'tl-sort-desc');
        }
    });
}

function astSelectedInfo() {
    var total = astBody().find('tr.ast-row-saved').length;
    var checked = astBody().find('tr.ast-row-saved .row-check:checked').length;

    $('#tlSelectedInfo').text(checked + ' dari ' + total + ' baris dipilih');
}

function astTotals() {
    var qty = 0;
    var val = 0;

    astBody().find('tr').each(function () {
        var $tr = $(this);

        if ($tr.hasClass('ast-row-draft')) {
            var rowQty = astNum($tr.find('.ast-qty').val());
            var rowVal = astNum($tr.find('.ast-valqty').val());

            astSetNum($tr.find('.ast-nilai'), rowQty * rowVal);

            qty += rowQty;
            val += rowQty * rowVal;
            return;
        }

        qty += astNum($tr.attr('data-qty'));
        val += astNum($tr.attr('data-val'));
    });

    $('#astTotalQty').text(astDec(qty, 4));
    $('#astTotalVal').text(astDec(val, 4));
}

function astEmptyState() {
    astBody().find('tr.ast-empty-row').remove();

    if (astEditor().length > 0) { return; }
    if (astBody().find('tr').length > 0) { return; }

    var pesan = (astG.rows || []).length > 0
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' + astEscHtml($.trim(astG.search)) + '".'
        : '<i class="fa fa-inbox"></i> Belum ada data detail. Klik <b>+</b> (atau <b>Ctrl+Q</b>) untuk menambah barang.';

    astBody().append('<tr class="ast-empty-row"><td colspan="12" tabindex="0">' + pesan + '</td></tr>');
}

function astRender() {
    var $editor = astEditor().first().detach();

    astBody().empty();

    $.each(astVisibleRows(), function (i, row) {
        astBody().append(astSavedRow(row));
    });

    if ($editor && $editor.length) {
        astBody().prepend($editor);
    }

    astSortIndicator();
    astEmptyState();
    astSelectedInfo();
    astTotals();
    astTable().toggleClass('tl-editing', astEditor().length > 0);
    $('#astCheckAll').prop('checked', false);

    astG.activeIndex = -1;
    astBody().find('tr').removeClass('tl-row-active');
}

function astSavedRow(r) {
    var dk = (String(r.dk || 'D').toUpperCase() === 'K') ? 'K' : 'D';
    var desc = $.trim(r.description || '');
    var nmb = $.trim(r.nmbarang || '');
    var batch = $.trim(r.batch || '');
    var loc = $.trim(r.idlocation || '');
    var val = astNum(r.qty) * astNum(r.valqty);

    return '' +
        '<tr class="ast-row-saved" data-iduniq="' + astEscHtml(r.iduniq) + '" data-qty="' + astNum(r.qty) + '" data-val="' + val + '">' +
        '  <td class="tl-col-no"><input type="checkbox" class="row-check" value="' + astEscHtml(r.iduniq) + '" title="Pilih baris (hapus massal: Ctrl+D)"></td>' +
        '  <td title="' + astEscHtml(r.idbarang) + '">' + astEscHtml(r.idbarang) + '</td>' +
        '  <td title="' + astEscHtml(nmb) + '"><span class="tl-readonly-text">' + astEscHtml(nmb) + '</span></td>' +
        '  <td title="' + astEscHtml(loc) + '"><span class="tl-readonly-text">' + astEscHtml(loc) + '</span></td>' +
        '  <td class="text-center">' + dk + '</td>' +
        '  <td title="' + astEscHtml(batch) + '"><span class="tl-readonly-text">' + astEscHtml(batch) + '</span></td>' +
        '  <td class="text-center">' + astEscHtml(r.unit) + '</td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + astDec(r.qty, 4) + '</span></td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + astDec(r.valqty, 4) + '</span></td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + astDec(val, 4) + '</span></td>' +
        '  <td title="' + astEscHtml(desc) + '"><span class="tl-readonly-text">' + astEscHtml(desc) + '</span></td>' +
        '  <td class="tl-col-aksi">' +
        '      <button type="button" class="tl-btn tl-btn-edit" data-act="edit" title="Edit baris"><i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function astEditorRow(d) {
    d = d || {};

    var isEdit = $.trim(String(d.iduniq || '')) !== '';
    var dk = (String(d.dk || 'D').toUpperCase() === 'K') ? 'K' : 'D';

    var $tr = $('<tr class="ast-row-draft"></tr>')
        .attr('data-iduniq', d.iduniq || '')
        .attr('data-idbarang', d.idbarang || '')
        .attr('data-idlocation', d.idlocation || '')
        .attr('data-batch', d.batch || '')
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .attr('data-currency', d.currency || 'IDR')
        .attr('data-qtystock', d.qtystock || 0);

    $tr.append($('<td class="tl-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    /* 1. ID Barang */
    $tr.append($('<td></td>').append('<select class="form-select ast-item"></select>'));

    /* 2. Nama Barang */
    $tr.append($('<td></td>').append(
        $('<input type="text" class="form-control ast-nmbarang" readonly tabindex="-1">').val(d.nmbarang || '')
    ));

    /* 3. Gudang */
    $tr.append($('<td></td>').append('<select class="form-select ast-loc"></select>'));

    /* 4. DK */
    var $dk = $('<select class="form-select ast-dk"></select>');
    $dk.append(new Option('D', 'D', false, dk === 'D'));
    $dk.append(new Option('K', 'K', false, dk === 'K'));
    $tr.append($('<td></td>').append($dk));

    /* 5. Spec / Batch */
    var $batchCell = $('<td></td>');
    $batchCell.append('<select class="form-select ast-batch"></select>');
    $batchCell.append('<button type="button" class="tl-btn tl-btn-save ast-newspec" title="Tambah Spec baru" style="margin-left:3px;"><i class="fa fa-plus"></i></button>');
    $tr.append($batchCell);

    /* 6. Satuan */
    $tr.append($('<td></td>').append(
        $('<input type="text" class="form-control text-center ast-unit" readonly tabindex="-1">').val(d.unit || '')
    ));

    /* 7. Qty */
    $tr.append($('<td></td>').append(
        $('<input type="text" class="form-control text-end jaccseparator ast-qty" autocomplete="off" placeholder="0">')
    ));

    /* 8. Harga */
    $tr.append($('<td></td>').append(
        $('<input type="text" class="form-control text-end jaccseparator ast-valqty" autocomplete="off" placeholder="0">')
    ));

    /* 9. Nilai (readonly) */
    $tr.append($('<td></td>').append(
        $('<input type="text" class="form-control text-end ast-nilai" readonly tabindex="-1" placeholder="0">')
    ));

    /* 10. Keterangan */
    $tr.append($('<td></td>').append(
        $('<input type="text" class="form-control ast-desc" maxlength="200" style="text-transform:uppercase" placeholder="Keterangan">')
            .val(d.description || '')
    ));

    /* 10. Aksi */
    $tr.append(
        $('<td class="tl-col-aksi"></td>').html(
            '<button type="button" class="tl-btn tl-btn-save" data-act="save" title="Simpan (Enter)"><i class="fa fa-save"></i></button>' +
            '<button type="button" class="tl-btn tl-btn-cancel" data-act="cancel" title="Batal (Esc)"><i class="fa fa-times"></i></button>'
        )
    );

    return $tr;
}

function astFields($tr) {
    return $tr.find('select.ast-item, select.ast-loc, select.ast-dk, select.ast-batch, input.ast-qty, input.ast-valqty, input.ast-desc')
        .filter(function () { return !this.disabled; });
}

function astRemoveEditor() {
    var $tr = astEditor();

    if ($tr.length) {
        $tr.find('select').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) {
                try { $(this).select2('destroy'); } catch (e) { /* abaikan */ }
            }
        });
        $tr.remove();
    }

    astTable().removeClass('tl-editing');
    astG.mode = 'add';
    astG.draft = null;
}

function astHeaderValid() {
    var cabang  = $.trim($('[name="cabang"]').val() || '');
    var docdate = $.trim($('[name="docdate"]').val() || '');
    var prefix  = $.trim($('[name="prefix"]').val() || '');
    var infix   = $.trim($('[name="infix"]').val() || '');
    var suffix  = $.trim($('[name="suffix"]').val() || '');

    function warn(msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'warning', title: 'Validasi Gagal', text: msg });
        } else { alert(msg); }
    }

    if (!cabang) { warn('Cabang / Job belum dipilih!'); $('[name="cabang"]').focus(); return false; }
    if (!prefix || !infix || !suffix) { warn('Nomor Jurnal (prefix/infix/suffix) belum lengkap!'); return false; }
    if (!docdate) { warn('Tanggal belum diisi!'); $('[name="docdate"]').focus(); return false; }

    return true;
}

function astNewDraft(focus) {
    if (!astExists()) { return; }

    if (!astHeaderValid()) { return; }

    if (astEditor().length > 0) {
        if (focus !== false) { astFocusEditor(); }
        return;
    }

    astG.mode = 'add';
    astG.draft = null;

    astRemoveEditor();
    astBody().find('tr.ast-empty-row').remove();
    astBody().append(astEditorRow({}));

    astBindEditor(astEditor());
    astTable().addClass('tl-editing');
    astSelectedInfo();
    astTotals();

    if (focus !== false) { astFocusEditor(); }
}

/* ------------------------------------------------------------------ */
/* SELECT2 HELPER                                                     */
/* ------------------------------------------------------------------ */
function astSearchField($sel) {
    var inst = $sel.data('select2');
    var $s = $();

    if (inst && inst.$dropdown) { $s = inst.$dropdown.find('.select2-search__field'); }
    if (!$s.length) { $s = $('.select2-container--open .select2-search__field').last(); }

    return $s;
}

function astFocusOpenSearch() {
    var $select = astG.openSelect;

    if (!$select || !$select.length || !$select.closest('#tmp_ajustmentdtl').length) { return false; }

    var $s = astSearchField($select);

    if ($s.length) {
        try { $s.trigger('focus'); } catch (e) { /* abaikan */ }
        if (document.activeElement !== $s[0] && typeof $s[0].focus === 'function') {
            try { $s[0].focus(); } catch (e2) { /* abaikan */ }
        }
    }

    return $s.length > 0;
}

function astOpenSelect2($sel) {
    if (!$sel || !$sel.length) { return; }
    if (!$.contains(document, $sel[0])) { return; }
    if (!$sel.hasClass('select2-hidden-accessible')) { return; }

    var inst = $sel.data('select2');

    if (!(inst && typeof inst.isOpen === 'function' && inst.isOpen())) {
        try { $sel.select2('open'); } catch (e) { return; }
    }

    astFocusOpenSearch();
    window.setTimeout(astFocusOpenSearch, 0);
    window.setTimeout(astFocusOpenSearch, 80);
}

function astFocusEditor() {
    var $tr = astEditor();
    if (!$tr.length) { return; }

    astOpenSelect2($tr.find('select.ast-item'));
}

/* ------------------------------------------------------------------ */
/* SELECT2 — ID BARANG                                                */
/* ------------------------------------------------------------------ */
function astInitItem($tr, d) {
    var $item = $tr.find('select.ast-item');

    if ($item.hasClass('select2-hidden-accessible')) {
        try { $item.select2('destroy'); } catch (e) { /* abaikan */ }
    }

    $item.empty();

    $item.select2({
        placeholder: 'Ketik kode / nama barang...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (p) {
                return {
                    _search_:     p.term || '',
                    _page_:       p.page || 1,
                    _draw_:       true,
                    _start_:      1,
                    _perpage_:    30,
                    _parameterx_: '',
                    loccode:      $tr.find('select.ast-loc').val() || '',
                    term:         p.term || ''
                };
            },
            processResults: function (data, p) {
                p.page = p.page || 1;

                return {
                    results: (data.items || []).map(function (it) {
                        return {
                            id:       it.idbarang || it.id,
                            text:     it.idbarang + ' — ' + (it.nmbarang || ''),
                            idbarang: it.idbarang,
                            nmbarang: it.nmbarang,
                            unit:     it.unit || ''
                        };
                    }),
                    pagination: { more: (p.page * 30) < (data.total_count || 0) }
                };
            },
            cache: false
        }
    });

    var idbarang = $.trim((d && d.idbarang) || $tr.attr('data-idbarang') || '');

    if (idbarang !== '') {
        $item.append(new Option((d && d.nmbarang) || $tr.find('.ast-nmbarang').val() || idbarang, idbarang, true, true));
        $item.trigger('change.select2');
    }

    $item.off('.astitem');
    $item.on('select2:select.astitem', function (e) {
        var it = e.params.data || {};

        $tr.attr('data-idbarang', $.trim(it.idbarang || ''));
        $tr.find('.ast-nmbarang').val($.trim(it.nmbarang || ''));
        $tr.find('.ast-unit').val($.trim(it.unit || ''));

        astLoadBatch($tr, it.idbarang, '');
        astLoadStock($tr);
        astLoadPrice($tr);
    });
}

/* ------------------------------------------------------------------ */
/* SELECT2 — GUDANG                                                   */
/* ------------------------------------------------------------------ */
function astInitLoc($tr, d) {
    var $loc = $tr.find('select.ast-loc');

    if ($loc.hasClass('select2-hidden-accessible')) {
        try { $loc.select2('destroy'); } catch (e) { /* abaikan */ }
    }

    $loc.empty();

    $loc.select2({
        placeholder: 'Pilih gudang...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_mlocation',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (p) {
                return {
                    _search_:     p.term || '',
                    _page_:       p.page || 1,
                    _draw_:       true,
                    _start_:      1,
                    _perpage_:    30,
                    _paramglobal_: '',
                    _parameterx_: '',
                    _branchjob_:  $('#cabang').val() || '',
                    term:         p.term || ''
                };
            },
            processResults: function (data, p) {
                p.page = p.page || 1;

                return {
                    results: (data.items || []).map(function (it) {
                        return {
                            id:         it.idlocation,
                            text:       it.idlocation + ' — ' + (it.nmlocation || ''),
                            idlocation: it.idlocation
                        };
                    }),
                    pagination: { more: (p.page * 30) < (data.total_count || 0) }
                };
            },
            cache: false
        }
    });

    var loc = $.trim((d && d.idlocation) || $tr.attr('data-idlocation') || '');

    if (loc !== '') {
        $loc.append(new Option(loc, loc, true, true));
        $loc.trigger('change.select2');
    }

    $loc.off('.astloc');
    $loc.on('select2:select.astloc', function () {
        $tr.attr('data-idlocation', ($(this).val() || '').toString());

        astLoadBatch($tr, $tr.find('select.ast-item').val(), '');
        astLoadStock($tr);
        astLoadPrice($tr);
    });
}

/* ------------------------------------------------------------------ */
/* SELECT2 — SPEC / BATCH                                             */
/* ------------------------------------------------------------------ */
function astLoadBatch($tr, idbarang, preselect) {
    var $batch = $tr.find('select.ast-batch');

    if ($batch.hasClass('select2-hidden-accessible')) {
        try { $batch.select2('destroy'); } catch (e) { /* abaikan */ }
    }

    $batch.empty();

    idbarang = $.trim(idbarang || '');
    preselect = $.trim(preselect || '');

    if (idbarang === '') { return; }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_batch_item',
        type: 'POST',
        dataType: 'json',
        data: {
            _parameterx_: idbarang,
            loccode:      $tr.find('select.ast-loc').val() || '',
            _var_:        ''
        }
    }).done(function (res) {
        if (!$tr.closest('body').length) { return; }

        var seen = {};

        $.each(res.items || [], function (i, it) {
            var b = $.trim(it.batch || '');
            if (b === '' || seen[b]) { return; }
            seen[b] = true;
            $batch.append(new Option(b, b, false, false));
        });

        /* nilai batch tersimpan (mode edit) tetap ditampilkan */
        if (preselect !== '' && !seen[preselect]) {
            $batch.append(new Option(preselect, preselect, true, true));
        }

        $batch.select2({
            placeholder: 'Pilih / kosongkan spec',
            allowClear: true,
            width: '100%',
            minimumInputLength: 0,
            dropdownParent: $(document.body)
        });

        if (preselect !== '') {
            $batch.val(preselect).trigger('change.select2');
        }

        $batch.off('.astbatch');
        $batch.on('select2:select.astbatch select2:clear.astbatch', function () {
            $tr.attr('data-batch', ($(this).val() || '').toString());
            astLoadStock($tr);
            astLoadPrice($tr);
        });
    });
}

/* ------------------------------------------------------------------ */
/* STOK, CURRENCY & HARGA                                             */
/* ------------------------------------------------------------------ */
function astLoadStock($tr) {
    var idbarang = $.trim($tr.find('select.ast-item').val() || '');
    var loc      = $.trim($tr.find('select.ast-loc').val() || '');
    var batch    = $.trim($tr.find('select.ast-batch').val() || '');

    if (idbarang === '' || loc === '') { return; }

    $tr.attr('data-stock-seq', (parseInt($tr.attr('data-stock-seq') || '0', 10) + 1));

    var seq = $tr.attr('data-stock-seq');

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_batch_item',
        type: 'POST',
        dataType: 'json',
        data: {
            _parameterx_: idbarang,
            loccode:      loc,
            _var_:        batch
        }
    }).done(function (res) {
        if (!$tr.closest('body').length || $tr.attr('data-stock-seq') !== seq) { return; }

        var item = (res.items && res.items.length) ? res.items[0] : null;

        if (!item) {
            $tr.attr('data-qtystock', 0);
            return;
        }

        if (!$.trim($tr.find('.ast-nmbarang').val() || '') && item.nmbarang) {
            $tr.find('.ast-nmbarang').val(item.nmbarang);
        }

        if (!$.trim($tr.find('.ast-unit').val() || '') && item.unit) {
            $tr.find('.ast-unit').val(item.unit);
        }

        if (!$.trim($tr.attr('data-currency') || '') && item.defaultcurrency) {
            $tr.attr('data-currency', item.defaultcurrency);
        }

        $tr.attr('data-qtystock', astNum(item.sisaonhand));
    });
}

function astLoadPrice($tr) {
    var idbarang = $.trim($tr.find('select.ast-item').val() || '');
    var loc      = $.trim($tr.find('select.ast-loc').val() || '');
    var batch    = $.trim($tr.find('select.ast-batch').val() || '');

    if (idbarang === '' || loc === '') { return; }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_avg_stock',
        type: 'POST',
        dataType: 'json',
        data: {
            _parameterx_: idbarang,
            loccode:      loc,
            _var_:        batch
        }
    }).done(function (res) {
        if (!$tr.closest('body').length) { return; }

        var item = null;

        if (Array.isArray(res.items) && res.items.length) { item = res.items[0]; }
        else if (Array.isArray(res.data) && res.data.length) { item = res.data[0]; }
        else if (res && typeof res === 'object') { item = res; }

        if (!item) { return; }

        var raw = item.avg_cost ?? item.avgcost ?? item.avgCost ?? item.harga ?? item.val ?? item.cost ?? 0;
        var price = astNum(raw);

        if (price <= 0) { return; }

        var $valqty = $tr.find('.ast-valqty');

        /* hanya isi bila harga masih kosong */
        if (astNum($valqty.val()) === 0) {
            astSetNum($valqty, price);
            astTotals();
        }
    });
}

/* ------------------------------------------------------------------ */
/* NEW SPEC                                                           */
/* ------------------------------------------------------------------ */
function astNewSpec($tr) {
    if (typeof Swal === 'undefined') { return; }

    Swal.fire({
        title: 'New Batch / Specification',
        input: 'text',
        inputAttributes: { style: 'text-transform:uppercase' },
        showCancelButton: true,
        confirmButtonText: 'Process',
        inputValidator: function (v) {
            if (!v || $.trim(v) === '') { return 'Isi Spec / Batch baru'; }
        }
    }).then(function (r) {
        if (!r.isConfirmed) { return; }

        $.ajax({
            type: 'POST',
            url: HOST_URL + 'api/globalmodule/add_newbatch',
            dataType: 'json',
            data: {
                loccode:  $tr.find('select.ast-loc').val() || '',
                idbarang: $tr.find('select.ast-item').val() || '',
                batch:    $.trim(r.value).toUpperCase()
            }
        }).done(function (res) {
            if (res && res.status === false && res.messages) {
                astToast(res.messages, 'error');
                return;
            }

            astLoadBatch($tr, $tr.find('select.ast-item').val(), $.trim(r.value).toUpperCase());
        }).fail(function () {
            astToast('Gagal menambah spec baru', 'error');
        });
    });
}

/* ------------------------------------------------------------------ */
/* BIND BARIS EDITOR                                                  */
/* ------------------------------------------------------------------ */
function astBindEditor($tr) {
    if (!$tr || !$tr.length) { return; }

    astInitItem($tr, astG.draft);
    astInitLoc($tr, astG.draft);
    astLoadBatch($tr, $tr.attr('data-idbarang'), $tr.attr('data-batch'));

    $tr.off('.astgrid');

    $tr.on('focusin.astgrid', '.select2-selection', function () {
        if (astG.lastKey !== 'Tab') { return; }

        var $sel = $(this).closest('td').find('select.select2-hidden-accessible').first();

        if ($sel.length) { astOpenSelect2($sel); }
    });

    $tr.on('keydown.astgrid', 'input, select', function (e) {
        var isLast = $(this).is(astFields($tr).last());

        if (e.key === 'Enter') {
            e.preventDefault();
            if (isLast) { astLastField(); } else { astMoveNext($(this)); }
            return;
        }

        if (e.key === 'Tab' && !e.shiftKey && isLast) {
            e.preventDefault();
            astLastField();
        }
    });

    $tr.on('input.astgrid', '.ast-qty, .ast-valqty', function () {
        astFormatInput(this);
        astTotals();
    });

    $tr.on('click.astgrid', '.ast-newspec', function () {
        astNewSpec($tr);
    });

    $tr.on('click.astgrid', '.tl-btn', function () {
        var act = $(this).data('act');

        if (act === 'save') { astSaveRow($tr, false); }
        else if (act === 'cancel') { astCancel(); }
    });
}

function astLastField() {
    var $tr = astEditor();

    if (!$tr.length) { return; }

    var idbarang = $.trim($tr.find('select.ast-item').val() || '');
    var qty = $.trim($tr.find('.ast-qty').val() || '');
    var desc = $.trim($tr.find('.ast-desc').val() || '');

    if (idbarang === '' && qty === '' && desc === '') {
        astFocusEditor();
        return;
    }

    astSaveRow($tr, true);
}

function astMoveNext($el) {
    var $tr = $el.closest('tr');
    var $f = astFields($tr);
    var idx = $f.index($el);

    if (idx >= 0 && idx < $f.length - 1) {
        var $next = $f.eq(idx + 1);

        if ($next.hasClass('select2-hidden-accessible')) {
            astOpenSelect2($next);
        } else {
            $next.focus();
            if ($next.is('input')) { $next.select(); }
        }

        return;
    }

    astSaveRow($tr, true);
}

function astCancel() {
    astRemoveEditor();
    astRender();
}

/* ------------------------------------------------------------------ */
/* SIMPAN BARIS                                                       */
/* ------------------------------------------------------------------ */
function astSaveRow($tr, openNext) {
    if (!$tr || !$tr.length) { return; }
    if (astG.saving) { return; }

    var $item = $tr.find('select.ast-item');
    var itemData = null;

    try {
        var sel = $item.select2('data');
        itemData = (sel && sel.length) ? sel[0] : null;
    } catch (e) { itemData = null; }

    var idbarang = $.trim(
        (itemData && itemData.idbarang) ||
        $tr.attr('data-idbarang') ||
        ($item.val() || '').toString().split('|')[0] ||
        ''
    ).toUpperCase();

    idbarang = idbarang.split('|')[0].substring(0, 20);

    if (idbarang === '') {
        astToast('Pilih ID Barang terlebih dahulu', 'warning');
        astOpenSelect2($item);
        return;
    }

    var loc = $.trim($tr.find('select.ast-loc').val() || '').split('|')[0];

    if (loc === '') {
        astToast('Pilih Gudang terlebih dahulu', 'warning');
        astOpenSelect2($tr.find('select.ast-loc'));
        return;
    }

    var qty = astNum($tr.find('.ast-qty').val());

    if (qty <= 0) {
        astToast('Qty harus lebih dari 0', 'warning');
        $tr.find('.ast-qty').focus().select();
        return;
    }

    var valqty = astNum($tr.find('.ast-valqty').val());
    var nmbarang = $.trim($tr.find('.ast-nmbarang').val() || '');
    var unit = $.trim($tr.find('.ast-unit').val() || '').substring(0, 20);
    var batch = $.trim($tr.find('select.ast-batch').val() || '').split('|')[0];
    var desc = $.trim($tr.find('.ast-desc').val() || '').toUpperCase();
    var dk = ($tr.find('.ast-dk').val() || 'D').toString().toUpperCase() === 'K' ? 'K' : 'D';
    var currency = $.trim($tr.attr('data-currency') || 'IDR') || 'IDR';
    var qtystock = astNum($tr.attr('data-qtystock'));

    var fd = new FormData();

    fd.append('docno', astDocno());
    fd.append('docref', $('#docref').val() || '');
    fd.append('docdate', $('#docdate').val() || '');
    fd.append('cabang', $('#cabang').val() || '');
    fd.append('pemohon', $('#pemohon').val() || '');
    fd.append('keterangan', $('#keterangan').val() || '');
    fd.append('currency', currency);
    fd.append('kurs', 1);
    fd.append('isinclusive', 'NO');
    fd.append('idtax', 'NON');

    fd.append('iduniq', ($tr.attr('data-iduniq') || '').toString());
    fd.append('idurut', '');
    fd.append('idbarang', idbarang);
    fd.append('nmbarang', nmbarang.substring(0, 150));
    fd.append('unit', unit);
    fd.append('idlocation_dtl', loc.substring(0, 30));
    fd.append('batch', batch.substring(0, 50));
    fd.append('qty', qty);
    fd.append('valqty', valqty);
    fd.append('val', qty * valqty);
    fd.append('valsum', qty * valqty);
    fd.append('qtystock', qtystock);
    fd.append('dk', dk);
    fd.append('description', desc);

    astG.saving = true;
    $tr.find('.tl-btn').prop('disabled', true);

    $.ajax({
        url: HOST_URL + 'persediaan/trans/save_ajustment_stock_detail',
        type: 'POST',
        data: fd,
        dataType: 'json',
        processData: false,
        contentType: false
    }).done(function (res) {
        if (res && res.success) {
            if (res.reload === true) {
                window.location.reload();
                return;
            }

            astRemoveEditor();
            astLoadRows(openNext === true);
        } else {
            astToast((res && res.message) || 'Gagal menyimpan data', 'warning');
        }
    }).fail(function () {
        astToast('Terjadi kesalahan server', 'error');
    }).always(function () {
        astG.saving = false;
        $tr.find('.tl-btn').prop('disabled', false);
    });
}

/* ------------------------------------------------------------------ */
/* LOAD & EDIT                                                        */
/* ------------------------------------------------------------------ */
function astLoadRows(focusDraft) {
    $.ajax({
        url: HOST_URL + 'persediaan/trans/list_tmp_ajustment_stock_dtl_grid',
        type: 'POST',
        dataType: 'json',
        data: { docno: astDocno() }
    }).done(function (res) {
        astG.rows = (res && res.rows) ? res.rows : [];
        astRender();

        if (focusDraft === true) { astNewDraft(true); }
    }).fail(function () {
        astToast('Gagal memuat data detail', 'error');
    });
}

function astReload() {
    astLoadRows(false);
}

function astDraftHasData($tr) {
    return ($tr.find('select.ast-item').val() || '') !== '' ||
           $.trim($tr.find('.ast-qty').val() || '') !== '' ||
           $.trim($tr.find('.ast-desc').val() || '') !== '';
}

function astEditRow(iduniq) {
    if (!iduniq) { return; }
    if (!astHeaderValid()) { return; }

    var row = null;

    $.each(astG.rows || [], function (i, r) {
        if (String(r.iduniq) === String(iduniq)) { row = r; return false; }
    });

    if (!row) { return; }

    var $draft = astBody().find('tr.ast-row-draft[data-mode="new"]').first();

    if ($draft.length && astDraftHasData($draft)) {
        Swal.fire({
            icon: 'question',
            title: 'Baris Baru Belum Disimpan',
            text: 'Isi baris baru akan dibuang. Lanjutkan edit baris tersimpan?',
            showCancelButton: true,
            confirmButtonText: 'Ya, Lanjutkan',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.isConfirmed) { astEditRowNow(row); }
        });

        return;
    }

    astEditRowNow(row);
}

function astEditRowNow(row) {
    astRemoveEditor();
    astRender();

    astBody().find('tr.ast-empty-row').remove();

    var $target = astBody().find('tr.ast-row-saved[data-iduniq="' + String(row.iduniq) + '"]');

    astG.mode = 'edit';
    astG.draft = row;

    var $editor = astEditorRow(row).addClass('ast-row-editing').attr('data-mode', 'edit');

    if ($target.length) { $target.replaceWith($editor); }
    else { astBody().append($editor); }

    astBindEditor($editor);

    astSetNum($editor.find('.ast-qty'), row.qty);
    astSetNum($editor.find('.ast-valqty'), row.valqty);

    astTable().addClass('tl-editing');
    astSelectedInfo();
    astTotals();
    astFocusEditor();
}

function astEditSelected() {
    var ids = astCheckedIds();

    if (ids.length === 0) { astToast('Pilih satu data yang akan diupdate', 'warning'); return; }
    if (ids.length > 1) { astToast('Update hanya boleh satu data', 'warning'); return; }

    astEditRow(ids[0]);
}

/* ------------------------------------------------------------------ */
/* HAPUS                                                              */
/* ------------------------------------------------------------------ */
function astCheckedIds() {
    var ids = [];

    astBody().find('.row-check:checked').each(function () {
        ids.push($(this).val());
    });

    return ids;
}

function astDelete(ids) {
    if (!ids || ids.length === 0) { return; }

    Swal.fire({
        title: 'Konfirmasi',
        text: (ids.length > 1) ? 'Yakin hapus ' + ids.length + ' data terpilih?' : 'Yakin hapus data ini?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(function (r) {
        if (!r.isConfirmed) { return; }

        $.ajax({
            url: HOST_URL + 'persediaan/trans/deleteAjustmentStockDetail',
            type: 'POST',
            data: { ids: ids },
            dataType: 'json'
        }).done(function (res) {
            if (res && res.success) {
                astRemoveEditor();
                astLoadRows(false);
            } else {
                astToast((res && res.message) || 'Gagal hapus data', 'error');
            }
        }).fail(function () {
            astToast('Gagal hapus data', 'error');
        });
    });
}

function astDeleteSelected() {
    var ids = astCheckedIds();

    if (ids.length === 0) {
        astToast('Pilih data yang akan dihapus', 'warning');
        return;
    }

    astDelete(ids);
}

/* Dipakai oleh tombol trash di view (onclick="btnDeleteDetail()") */
function btnDeleteDetail() {
    astDeleteSelected();
}

/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
$(function () {
    if (!astExists()) { return; }

    /* lepaskan handler lama (modal) agar tidak bentrok dengan grid */
    $('#btnAddDetail').off('click');

    $(document).off('click.astadd').on('click.astadd', '#btnAddDetail', function (e) {
        e.preventDefault();
        astNewDraft(true);
    });

    astBody()
        .off('.astgrid')
        .on('click.astgrid', 'button[data-act="edit"]', function () {
            astEditRow($(this).closest('tr').attr('data-iduniq'));
        })
        .on('click.astgrid', 'tr.ast-empty-row', function () {
            astNewDraft(true);
        })
        .on('change.astgrid', '.row-check', function () {
            var total = astBody().find('.row-check').length;
            var checked = astBody().find('.row-check:checked').length;

            $(this).closest('tr').toggleClass('tl-row-checked', this.checked);
            $('#astCheckAll').prop('checked', total > 0 && total === checked);
            astSelectedInfo();
        })
        .on('click.astgrid', 'tr.ast-row-saved', function (e) {
            if ($(e.target).closest('input, button, a, label, select').length) { return; }

            var $chk = $(this).find('.row-check');

            if ($chk.length) { $chk.prop('checked', !$chk.prop('checked')).trigger('change'); }
        });

    $('#astCheckAll').off('change.astgrid').on('change.astgrid', function () {
        var on = this.checked;

        astBody().find('.row-check').prop('checked', on);
        astBody().find('tr.ast-row-saved').toggleClass('tl-row-checked', on);
        astSelectedInfo();
    });

    $('#tlGridSearch')
        .off('input.astgridsearch')
        .on('input.astgridsearch', function () {
            astG.search = $(this).val();
            astRender();
        });

    astTable()
        .find('thead th.tl-sortable')
        .off('click.astgridsort')
        .on('click.astgridsort', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (astG.sort.key === key) {
                astG.sort.dir = (astG.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                astG.sort.key = key;
                astG.sort.dir = 'asc';
            }

            astRender();
        });

    /* track tombol terakhir (auto-open Select2 hanya via TAB) */
    $(document).off('keydown.astkey').on('keydown.astkey', function (e) {
        astG.lastKey = e.key || '';
    });

    $(document).off('mousedown.astkey touchstart.astkey')
        .on('mousedown.astkey touchstart.astkey', function () {
            astG.lastKey = '';
        });

    $(document).off('select2:open.astgrid').on('select2:open.astgrid', function (e) {
        astG.openSelect = $(e.target);

        if ($(e.target).closest('#tmp_ajustmentdtl').length) {
            astFocusOpenSearch();
            window.setTimeout(astFocusOpenSearch, 0);
            window.setTimeout(astFocusOpenSearch, 80);
        }
    });

    /* TAB di kotak search Select2 grid → tutup & lanjut kolom */
    $(document).off('keydown.astsearchtab').on('keydown.astsearchtab', '.select2-search__field', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) { return; }

        var $sel = astG.openSelect;

        if (!$sel || !$sel.length || !$sel.closest('#tmp_ajustmentdtl').length) { return; }

        e.preventDefault();

        try { $sel.select2('close'); } catch (err) { /* abaikan */ }

        astMoveNext($sel);
    });

    /* TAB dari Keterangan header → buka baris detail baru */
    $('#keterangan').off('keydown.astadd').on('keydown.astadd', function (e) {
        if (e.key === 'Tab' && !e.shiftKey) {
            e.preventDefault();
            astNewDraft(true);
        }
    });

    astLoadRows(false);
});

/* ------------------------------------------------------------------ */
/* ESC — batalkan baris (termasuk saat dropdown Select2 terbuka)       */
/* ------------------------------------------------------------------ */
document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' && ev.keyCode !== 27) { return; }
    if (!astExists()) { return; }

    var active = document.activeElement;

    if (!active || typeof active.closest !== 'function') { return; }

    var $active = $(active);

    if ($active.hasClass('select2-search__field')) {
        var $sel = astG.openSelect;

        if (!$sel || !$sel.length || !$sel.closest('#tmp_ajustmentdtl').length) { return; }

        var $row = $sel.closest('tr.ast-row-draft');

        if (!$row.length) { return; }

        ev.preventDefault();
        ev.stopPropagation();

        try { $sel.select2('close'); } catch (err) { /* abaikan */ }

        if ($row.attr('data-mode') === 'new') { astCancel(); }

        return;
    }

    var $editor = $active.closest('tr.ast-row-draft');

    if (!$editor.length || !document.body.contains($editor[0])) { return; }

    ev.preventDefault();
    astCancel();
}, true);

/* ------------------------------------------------------------------ */
/* SHORTCUT & NAVIGASI BARIS                                          */
/* ------------------------------------------------------------------ */
$(document).off('keydown.astshortcut').on('keydown.astshortcut', function (e) {
    if (!astExists()) { return; }

    var key = (e.key || '').toLowerCase();

    if (e.ctrlKey && key === 'q') { e.preventDefault(); astNewDraft(true); return; }
    if (e.altKey && key === 'n') { e.preventDefault(); astNewDraft(true); return; }
    if (e.ctrlKey && key === 'd') { e.preventDefault(); astDeleteSelected(); return; }
    if (e.ctrlKey && key === 'e') { e.preventDefault(); astEditSelected(); return; }

    if (e.ctrlKey || e.altKey || e.metaKey) { return; }

    var tag = (document.activeElement && document.activeElement.tagName || '').toUpperCase();

    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' ||
        (document.activeElement && document.activeElement.isContentEditable)) {
        return;
    }

    var $rows = astBody().find('tr.ast-row-saved, tr.ast-row-draft');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if ($rows.length === 0) { return; }

        if (astG.activeIndex < 0) {
            astG.activeIndex = (e.key === 'ArrowDown') ? 0 : $rows.length - 1;
        } else if (e.key === 'ArrowDown') {
            astG.activeIndex = Math.min(astG.activeIndex + 1, $rows.length - 1);
        } else {
            astG.activeIndex = Math.max(astG.activeIndex - 1, 0);
        }

        e.preventDefault();

        $rows.removeClass('tl-row-active');

        var $act = $rows.eq(astG.activeIndex);
        $act.addClass('tl-row-active');

        if ($act.length) { $act[0].scrollIntoView({ block: 'nearest' }); }

        return;
    }

    if (e.code === 'Space' && astG.activeIndex >= 0) {
        var $cb = astBody().find('tr.ast-row-saved').eq(astG.activeIndex).find('input.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});

