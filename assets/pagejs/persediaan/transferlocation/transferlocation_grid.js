/* =========================================================================
 * TRANSFER LOKASI (I.Q.A.2) — GRID DETAIL INLINE
 * -------------------------------------------------------------------------
 * Menggantikan input detail via modal (#modalDetailSPK) dengan grid inline
 * yang desain & behaviour-nya mengikuti Add Standart Cost (Production):
 *   - Tab/Enter pindah kolom; Tab/Enter di kolom terakhir = simpan + baris baru
 *   - Esc = batalkan baris editor
 *   - Edit per baris; saat ada baris editor, tombol edit baris lain disembunyikan
 *   - Search + sort client-side (header sortable)
 *   - Baris urut naik sesuai urutan input; tombol ▲ / ▼ ubah urutan simpan
 *   - Panah atas/bawah sorot baris, Space centang baris
 *   - Tab dari field terakhir header (#idlocation_to) = buka baris detail baru
 * Endpoint:
 *   GET  persediaan/trans/list_tmp_transfer_location_dtl_grid
 *   POST persediaan/trans/saveTransferLocationDetail
 *   POST persediaan/trans/deleteTransferLokasiDetail
 *   POST persediaan/trans/moveTransferLocationDetailOrder
 * ========================================================================= */

var tlGridState = {
    rows: [],
    mode: 'add',
    draft: null,
    saving: false,
    search: '',
    sort: { key: null, dir: 'asc' },
    activeIndex: -1,
    lastKey: '',
    openSelect: null
};

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function tlGridTable()  { return $('#tmp_transferlocationdtl'); }
function tlGridBody()   { return $('#tmpTransferLocationBody'); }
function tlGridExists() { return tlGridBody().length > 0; }
function tlGridEditor() { return tlGridBody().find('tr.tl-row-draft'); }

function tlGridEsc(text) {
    return $('<div>').text(text == null ? '' : String(text)).html();
}

function tlGridNum(value) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(value)) || 0;
    }

    var n = parseFloat(String(value == null ? '' : value).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function tlGridDec(value, dec) {
    dec = (dec == null) ? 2 : dec;

    return tlGridNum(value).toLocaleString('en-US', {
        minimumFractionDigits: dec,
        maximumFractionDigits: dec
    });
}

/* textarea Nama Barang: tinggi mengikuti isi supaya nama panjang tidak terpotong
   (pakai prioritas important karena tema memaksa height:30px !important) */
function tlGridAutoSizeNama($root) {
    ($root || tlGridBody()).find('textarea.tl-nmbarang').each(function () {
        this.style.setProperty('height', 'auto', 'important');
        this.style.setProperty('height', Math.max(this.scrollHeight + 2, 46) + 'px', 'important');
    });
}

/* isi angka ke input + format pemisah ribuan (jaccseparator, fallback lama) */
function tlGridSetNum($el, value) {
    if (!$el || !$el.length) { return; }

    $el.val(tlGridDec(value, 2));

    if (typeof jaccseparator === 'function') {
        try { jaccseparator($el[0], { maxDecimals: 2 }); return; } catch (e) { /* abaikan */ }
    }

    if (typeof _jtsseparator === 'function') {
        try { _jtsseparator($el[0]); } catch (e) { /* abaikan */ }
    }
}

function tlGridFormatInput(el) {
    if (!el) { return; }

    if (typeof jaccseparator === 'function') {
        try { jaccseparator(el, { maxDecimals: 2 }); return; } catch (e) { /* abaikan */ }
    }

    if (typeof _jtsseparator === 'function') {
        try { _jtsseparator(el); } catch (e2) { /* abaikan */ }
    }
}

function tlGridToast(message, icon) {
    if (typeof Swal === 'undefined') {
        alert(message);
        return;
    }

    Swal.fire({
        icon: icon || 'info',
        title: (icon === 'success') ? 'Berhasil' : (icon === 'error' ? 'Gagal' : 'Informasi'),
        text: message,
        timer: (icon === 'success') ? 1200 : undefined,
        showConfirmButton: (icon !== 'success')
    });
}

function tlGridMarkInvalid($el, message) {
    if (!$el || !$el.length) { return; }

    $el.addClass('tl-invalid').attr('title', message);

    if ($el.hasClass('select2-hidden-accessible')) {
        $el.next('.select2-container')
            .find('.select2-selection--single')
            .addClass('tl-invalid')
            .attr('title', message);
    }

    if (!$el.data('tlInvalidBound')) {
        $el.data('tlInvalidBound', true);

        $el.on('input.tlinvalid change.tlinvalid select2:select.tlinvalid select2:clear.tlinvalid', function () {
            tlGridClearInvalid($el);
        });
    }
}

function tlGridClearInvalid($el) {
    if (!$el || !$el.length) { return; }

    $el.removeClass('tl-invalid').removeAttr('title');

    $el.next('.select2-container')
        .find('.select2-selection--single')
        .removeClass('tl-invalid')
        .removeAttr('title');
}

/* Keterangan header (form) → default keterangan baris detail baru */
function tlGridHeaderKeterangan() {
    var $ket = $('#keterangan');

    if (!$ket.length) { return ''; }

    return $.trim(($ket.val() || '').toString()).substring(0, 200);
}

/* Nomor dokumen dari prefix / infix / suffix */
function tlGridDocno() {
    var prefix = $.trim($('#prefix').val() || '').toUpperCase();
    var infix  = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '');

    if (prefix !== '' && infix !== '' && suffix !== '') {
        return prefix + '/' + infix + '/' + suffix;
    }

    return $.trim($('#docno').val() || '');
}


/* ------------------------------------------------------------------ */
/* VALIDASI HEADER (sama dengan validasi tombol + versi modal lama)   */
/* ------------------------------------------------------------------ */
function tlGridHeaderValid() {
    var cabang          = $.trim($('[name="cabang"]').val() || '');
    var docdate         = $.trim($('[name="docdate"]').val() || '');
    var prefix          = $.trim($('[name="prefix"]').val() || '');
    var infix           = $.trim($('[name="infix"]').val() || '');
    var suffix          = $.trim($('[name="suffix"]').val() || '');
    var idlocation_from = $.trim($('[name="idlocation_from"]').val() || '');
    var idlocation_to   = $.trim($('[name="idlocation_to"]').val() || '');

    function warn(msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal',
                text: msg,
                confirmButtonColor: '#3085d6'
            });
        } else {
            alert(msg);
        }
    }

    if (!cabang) {
        warn('Cabang / Job belum dipilih!');
        $('[name="cabang"]').focus();
        return false;
    }

    if (!prefix || !infix || !suffix) {
        warn('Nomor Jurnal (prefix/infix/suffix) belum lengkap!');
        return false;
    }

    if (!docdate) {
        warn('Tanggal Transfer belum diisi!');
        $('[name="docdate"]').focus();
        return false;
    }

    if (!idlocation_from) {
        warn('Gudang Asal belum dipilih!');
        $('[name="idlocation_from"]').focus();
        return false;
    }

    if (!idlocation_to) {
        warn('Gudang Tujuan belum dipilih!');
        $('[name="idlocation_to"]').focus();
        return false;
    }

    if (idlocation_from === idlocation_to) {
        warn('Gudang Asal dan Gudang Tujuan tidak boleh sama!');
        $('[name="idlocation_to"]').focus();
        return false;
    }

    return true;
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function tlGridVisibleRows() {
    var rows = (tlGridState.rows || []).slice();
    var term = $.trim(String(tlGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            var hay = [r.idbarang, r.nmbarang, r.batch, r.unit, r.unit_default, r.description]
                .join(' ').toLowerCase();

            return hay.indexOf(term) !== -1;
        });
    }

    var key = tlGridState.sort.key;

    if (key) {
        var dir = (tlGridState.sort.dir === 'desc') ? -1 : 1;
        var numeric = ['conversion_factor', 'qtystock', 'qty', 'qty_base'];

        rows.sort(function (a, b) {
            if (numeric.indexOf(key) !== -1) {
                return (tlGridNum(a[key]) - tlGridNum(b[key])) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) { return 0; }

            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function tlGridUpdateSortIndicator() {
    tlGridTable().find('thead th.tl-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('tl-sort-asc tl-sort-desc');

        if ($th.data('key') === tlGridState.sort.key) {
            $th.addClass(tlGridState.sort.dir === 'asc' ? 'tl-sort-asc' : 'tl-sort-desc');
        }
    });
}

function tlGridUpdateSelectedInfo() {
    var total = tlGridBody().find('tr.tl-row-saved').length;
    var checked = tlGridBody().find('tr.tl-row-saved .row-check:checked').length;

    $('#tlSelectedInfo').text(checked + ' dari ' + total + ' baris dipilih');
}

function tlGridEmptyState() {
    tlGridBody().find('tr.tl-empty-row').remove();

    if (tlGridEditor().length > 0) { return; }
    if (tlGridBody().find('tr').length > 0) { return; }

    var adaData = (tlGridState.rows || []).length > 0;

    var pesan = adaData
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' +
          tlGridEsc($.trim(tlGridState.search || '')) + '".'
        : '<i class="fa fa-inbox"></i> Belum ada data detail. ' +
          'Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>) untuk menambah barang.';

    tlGridBody().append(
        '<tr class="tl-empty-row">' +
        '  <td colspan="10" tabindex="0">' + pesan + '</td>' +
        '</tr>'
    );
}

function tlGridRender() {
    var $body = tlGridBody();

    if (!$body.length) { return; }

    /* baris editor dipindahkan sementara agar instance select2 tetap hidup */
    var $editor = tlGridEditor().first().detach();

    $body.empty();

    $.each(tlGridVisibleRows(), function (i, row) {
        $body.append(tlGridSavedRow(row));
    });

    if ($editor && $editor.length) {
        $body.append($editor);
    }

    tlGridUpdateSortIndicator();
    tlGridEmptyState();
    tlGridUpdateSelectedInfo();
    tlGridTable().toggleClass('tl-editing', tlGridEditor().length > 0);

    $('#checkAll').prop('checked', false);

    tlGridState.activeIndex = -1;
    tlGridBody().find('tr').removeClass('tl-row-active');
}

function tlGridSavedRow(row) {
    var id = tlGridEsc(row.iduniq || '');
    var desc = $.trim(row.description || '');
    var nmb = $.trim(row.nmbarang || '');
    var batch = $.trim(row.batch || '');

    return '' +
        '<tr class="tl-row-saved" data-iduniq="' + id + '" data-idurut="' + tlGridEsc(row.idurut || '') + '">' +
        '  <td class="tl-col-no"><input type="checkbox" class="row-check" value="' + id + '" title="Pilih baris (hapus massal: Ctrl+D)"></td>' +
        '  <td class="tl-col-idbarang" title="' + tlGridEsc(row.idbarang) + '">' + tlGridEsc(row.idbarang) + '</td>' +
        '  <td class="tl-col-nmbarang" title="' + tlGridEsc(nmb) + '"><span class="tl-readonly-text">' + tlGridEsc(nmb) + '</span></td>' +
        '  <td class="tl-col-batch" title="' + tlGridEsc(batch) + '"><span class="tl-readonly-text">' + tlGridEsc(batch) + '</span></td>' +
        '  <td class="text-center tl-col-unit">' + tlGridEsc(row.unit) + '</td>' +
        '  <td class="tl-col-conv" style="display:none;"><span class="tl-readonly-number">' + tlGridDec(row.conversion_factor, 2) + '</span></td>' +
        '  <td class="text-end tl-col-stock"><span class="tl-readonly-number">' + tlGridDec(row.qtystock, 2) + '</span></td>' +
        '  <td class="text-end tl-col-qty"><span class="tl-readonly-number">' + tlGridDec(row.qty, 2) + '</span></td>' +
        '  <td class="text-center tl-col-unitdef">' + tlGridEsc(row.unit_default || row.unit) + '</td>' +
        '  <td class="text-end tl-col-qtybase" style="display:none;"><span class="tl-readonly-number">' + tlGridDec(row.qty_base, 2) + '</span></td>' +
        '  <td class="tl-col-ket" title="' + tlGridEsc(desc) + '"><span class="tl-readonly-text">' + tlGridEsc(desc) + '</span></td>' +
        '  <td class="tl-col-aksi">' +
        '      <button type="button" class="tl-btn tl-btn-edit" data-act="edit" title="Edit baris">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function tlGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.iduniq || '')) !== '' || $.trim(String(data.idurut || '')) !== '';

    var $tr = $('<tr class="tl-row-draft"></tr>')
        .attr('data-idurut', data.idurut || '')
        .attr('data-iduniq', data.iduniq || '')
        .attr('data-idbarang', data.idbarang || '')
        .attr('data-batch', data.batch || '')
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .attr('data-stock', data.qtystock || 0);

    var conv = tlGridNum(data.conversion_factor || 1);
    if (conv <= 0) { conv = 1; }

    /* 1. kolom no */
    $tr.append(
        $('<td class="tl-col-no"></td>').html(isEdit
            ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
            : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>')
    );

    /* 2. ID Barang (select2) */
    $tr.append($('<td class="tl-cell tl-col-idbarang"></td>').append('<select class="form-select tl-item"></select>'));

    /* 3. Nama Barang (readonly, textarea: nama panjang boleh turun baris / tinggi) */
    $tr.append($('<td class="tl-col-nmbarang"></td>').append(
        $('<textarea class="form-control tl-nmbarang" rows="2" readonly tabindex="-1" placeholder="-"></textarea>').val(data.nmbarang || '')
    ));

    /* 4. Batch / Spec (select2) — dibungkus wrapper tetap supaya kolom tidak melebar */
    $tr.append($('<td class="tl-cell tl-col-batch"></td>').append(
        $('<div class="tl-batch-wrap"></div>').append('<select class="form-select tl-batch"></select>')
    ));

    /* 5. Satuan (select2) — dibungkus wrapper tetap supaya tidak melebar menimpa kolom lain */
    $tr.append($('<td class="tl-cell tl-col-unit"></td>').append(
        $('<div class="tl-unit-wrap"></div>').append('<select class="form-select tl-unit"></select>')
    ));

    /* 6. Konversi (readonly, kolom disembunyikan — nilai tetap dipakai hitung qty base) */
    $tr.append($('<td class="tl-col-conv" style="display:none;"></td>').append(
        $('<input type="text" class="form-control text-end tl-conv" readonly tabindex="-1">').val(tlGridDec(conv, 2))
    ));

    /* 7. Qty Stock (readonly) */
    $tr.append($('<td class="tl-col-stock"></td>').append(
        $('<input type="text" class="form-control text-end tl-stock" readonly tabindex="-1">').val(tlGridDec(data.qtystock, 2))
    ));

    /* 8. Qty Sent (editable) */
    $tr.append($('<td class="tl-col-qty"></td>').append(
        $('<input type="text" class="form-control text-end jaccseparator tl-qty" autocomplete="off" placeholder="0.00">')
    ));

    /* 9. Unit Default (readonly) */
    $tr.append($('<td class="tl-col-unitdef"></td>').append(
        $('<input type="text" class="form-control text-center tl-unit-default" readonly tabindex="-1">').val(data.unit_default || data.unit || '')
    ));

    /* 10. Qty Base (readonly, kolom disembunyikan — nilai tetap dihitung & disimpan) */
    $tr.append($('<td class="tl-col-qtybase" style="display:none;"></td>').append(
        $('<input type="text" class="form-control text-end tl-qtybase" readonly tabindex="-1">').val(tlGridDec(data.qty_base, 2))
    ));

    /* 11. Keterangan (textarea: tinggi supaya isi panjang tetap terlihat)
           Baris baru otomatis mengikuti Keterangan header bila header terisi. */
    var descDefault = $.trim((data.description || '').toString());

    if (descDefault === '' && !isEdit) {
        descDefault = tlGridHeaderKeterangan();
    }

    $tr.append($('<td class="tl-col-ket"></td>').append(
        $('<textarea class="form-control tl-description" rows="2" maxlength="200" style="text-transform:uppercase" placeholder="Keterangan"></textarea>')
            .val(descDefault)
    ));

    /* 12. Aksi */
    $tr.append(
        $('<td class="tl-col-aksi"></td>').html(
            '<button type="button" class="tl-btn tl-btn-save" data-act="save" title="Simpan (Enter)"><i class="fa fa-save"></i></button>' +
            '<button type="button" class="tl-btn tl-btn-cancel" data-act="cancel" title="Batal (Esc)"><i class="fa fa-times"></i></button>'
        )
    );

    return $tr;
}

/* Field yang bisa difokus (urutan Tab) */
function tlGridFields($tr) {
    return $tr.find('select.tl-item, select.tl-batch, select.tl-unit, input.tl-qty, textarea.tl-description, input.tl-description')
        .filter(function () { return !this.disabled; });
}

function tlGridRemoveEditor() {
    var $tr = tlGridEditor();

    if ($tr.length) {
        $tr.find('select').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) {
                try { $(this).select2('destroy'); } catch (e) { /* abaikan */ }
            }
        });
        $tr.remove();
    }

    tlGridTable().removeClass('tl-editing');

    tlGridState.mode = 'add';
    tlGridState.draft = null;
}

function tlGridNewDraft(focus) {
    if (!tlGridExists()) { return; }

    if (!tlGridHeaderValid()) { return; }

    if (tlGridEditor().length > 0) {
        if (focus !== false) { tlGridFocusEditor(); }
        return;
    }

    tlGridState.mode = 'add';
    tlGridState.draft = null;

    tlGridRemoveEditor();
    tlGridBody().find('tr.tl-empty-row').remove();
    tlGridBody().append(tlGridEditorRow({}));

    tlGridBindEditor(tlGridEditor());
    tlGridAutoSizeNama(tlGridEditor());
    tlGridTable().addClass('tl-editing');
    tlGridUpdateSelectedInfo();

    if (focus !== false) { tlGridFocusEditor(); }
}

/* ------------------------------------------------------------------ */
/* SELECT2 — FOKUS OTOMATIS KE KOTAK PENCARIAN                         */
/* ------------------------------------------------------------------ */
function tlGridSearchField($select) {
    var $search = $();
    var inst = $select.data('select2');

    if (inst && inst.$dropdown) {
        $search = inst.$dropdown.find('.select2-search__field');
    }

    if (!$search.length) {
        $search = $('.select2-container--open .select2-search__field').last();
    }

    return $search;
}

function tlGridFocusOpenSearch() {
    var $open = tlGridTable().find('.select2-container--open');

    if (!$open.length) { return false; }

    var $select = tlGridState.openSelect;

    if (!$select || !$select.length || !$select.closest('#tmp_transferlocationdtl').length) {
        $select = $open.first().prev('select.select2-hidden-accessible');
    }

    var $search = $select.length ? tlGridSearchField($select) : $();

    if (!$search.length) {
        $search = $('.select2-container--open .select2-search__field').last();
    }

    if ($search.length) {
        try { $search.trigger('focus'); } catch (e) { /* abaikan */ }

        if (document.activeElement !== $search[0] && typeof $search[0].focus === 'function') {
            try { $search[0].focus(); } catch (e2) { /* abaikan */ }
        }
    }

    return $search.length > 0;
}

function tlGridOpenSelect2($select) {
    if (!$select || !$select.length) { return; }
    if (!$.contains(document, $select[0])) { return; }
    if (!$select.hasClass('select2-hidden-accessible')) { return; }

    var inst = $select.data('select2');

    if (!(inst && typeof inst.isOpen === 'function' && inst.isOpen())) {
        try { $select.select2('open'); } catch (e) { return; }
    }

    tlGridFocusOpenSearch();
    window.setTimeout(tlGridFocusOpenSearch, 0);
    window.setTimeout(tlGridFocusOpenSearch, 80);
}

function tlGridFocusEditor() {
    var $tr = tlGridEditor();

    if (!$tr.length) { return; }

    var $item = $tr.find('select.tl-item');

    if ($item.length) {
        tlGridOpenSelect2($item);
    }
}

/* ------------------------------------------------------------------ */
/* SELECT2 — ID BARANG (stok gudang asal)                             */
/* ------------------------------------------------------------------ */
function tlGridInitItemSelect($tr, preselect) {
    var $item = $tr.find('select.tl-item');

    if (!$item.length) { return; }

    if ($item.hasClass('select2-hidden-accessible')) {
        try { $item.select2('destroy'); } catch (e) { /* abaikan */ }
    }

    $item.empty();

    $item.select2({
        placeholder: 'Ketik kode / nama barang...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        closeOnSelect: true,
        multiple: false,
        dropdownParent: $(document.body),
        escapeMarkup: function (markup) { return markup; },
        ajax: {
            url: HOST_URL + 'api/globalmodule/stock_akhir_mutasi',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    mode:      'item',
                    _search_:  params.term || '',
                    _page_:    params.page || 1,
                    _perpage_: 30,
                    loccode:   $('#idlocation_from').val() || '',
                    term:      params.term || ''
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                var results = (data.items || []).map(function (item) {
                    return {
                        id:         item.id,
                        text:       item.idbarang + ' — ' + (item.nmbarang || ''),
                        idbarang:   item.idbarang,
                        nmbarang:   item.nmbarang,
                        batch:      item.batch,
                        lotno:      item.lotno,
                        unit:       item.unit,
                        sisaonhand: item.sisaonhand,
                        idlocation: item.idlocation
                    };
                });

                return {
                    results: results,
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        templateResult: (typeof formatBarang === 'function') ? formatBarang : undefined,
        templateSelection: (typeof formatBarangSelection === 'function') ? formatBarangSelection : undefined
    });

    /* prefill saat edit */
    var idbarang = $.trim((preselect && preselect.idbarang) || $tr.attr('data-idbarang') || '');

    if (idbarang !== '') {
        $item.append(new Option(
            (preselect && preselect.nmbarang) || $tr.find('.tl-nmbarang').val() || idbarang,
            idbarang, true, true
        ));
        $item.trigger('change.select2');
    }

    /* Gudang asal wajib dipilih sebelum mencari barang */
    $item.off('select2:opening.tlguard').on('select2:opening.tlguard', function (e) {
        if ($.trim($('#idlocation_from').val() || '') === '') {
            e.preventDefault();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Pilih Gudang Asal terlebih dahulu!'
                });
            }
        }
    });
}

/* Event pilihan barang: muat batch, satuan, dan stok */
function tlGridBindItemEvents($tr) {
    var $item = $tr.find('select.tl-item');

    $item.off('select2:select.tlitem select2:clear.tlitem');

    $item.on('select2:select.tlitem', function (e) {
        var it = e.params.data || {};

        $tr.attr('data-idbarang', $.trim(it.idbarang || ''));
        $tr.find('.tl-nmbarang').val($.trim(it.nmbarang || ''));
        tlGridAutoSizeNama($tr);
        $tr.find('.tl-stock').val('');
        $tr.attr('data-stock', 0);
        $tr.find('.tl-conv').val(1);
        $tr.find('.tl-unit-default').val('');
        $tr.find('.tl-qtybase').val('');
        $tr.find('.tl-qty').val('');

        tlGridLoadBatches($tr, it.idbarang, it.batch);
        tlGridLoadUnits($tr, it.idbarang, null);

        window.setTimeout(function () {
            if ($tr.closest('body').length) {
                tlGridOpenSelect2($tr.find('select.tl-batch'));
            }
        }, 120);
    });

    $item.on('select2:clear.tlitem', function () {
        $tr.attr('data-idbarang', '');
        $tr.find('.tl-nmbarang').val('');
        tlGridAutoSizeNama($tr);
        $tr.find('.tl-stock').val('');
        $tr.attr('data-stock', 0);
        $tr.find('.tl-qty').val('');
        $tr.find('.tl-qtybase').val('');
        tlGridResetBatch($tr);
        tlGridResetUnit($tr);
    });
}

function tlGridResetBatch($tr) {
    var $batch = $tr.find('select.tl-batch');

    if ($batch.hasClass('select2-hidden-accessible')) {
        try { $batch.select2('destroy'); } catch (e) { /* abaikan */ }
    }

    $batch.empty().removeData('batch-stock');
}

function tlGridResetUnit($tr) {
    var $unit = $tr.find('select.tl-unit');

    if ($unit.hasClass('select2-hidden-accessible')) {
        try { $unit.select2('destroy'); } catch (e) { /* abaikan */ }
    }

    $unit.empty().removeData('unit-list');
}

/* ------------------------------------------------------------------ */
/* SELECT2 — BATCH / SPEC (stok per batch pada gudang asal)           */
/* ------------------------------------------------------------------ */
function tlGridLoadBatches($tr, idbarang, preselect) {
    var $batch = $tr.find('select.tl-batch');

    if (!$batch.length) { return; }

    tlGridResetBatch($tr);

    idbarang = $.trim(idbarang || '');

    if (idbarang === '') { return; }

    $.ajax({
        type: 'POST',
        url: HOST_URL + 'api/globalmodule/stock_akhir_mutasi',
        dataType: 'json',
        data: {
            /* basis query laporan mutasi stock: saldo akhir per batch
               (SUM qty_in - qty_out dari sc_trx.stkblc, gudang asal) */
            mode:         'batch',
            _parameterx_: idbarang,
            idbarang:     idbarang,
            _page_:       1,
            _perpage_:    500,
            loccode:      $('#idlocation_from').val() || ''
        }
    }).done(function (data) {

        if (!$tr.closest('body').length) { return; }

        var rows = (data.items || []).filter(function (r) {
            return $.trim(r.idbarang || '').toUpperCase() === idbarang.toUpperCase();
        });

        var map = {};
        var order = [];

        rows.forEach(function (r) {
            var b = $.trim(r.batch || '');

            if (!(b in map)) {
                map[b] = { batch: b, lotno: $.trim(r.lotno || ''), unit: $.trim(r.unit || ''), sisaonhand: 0 };
                order.push(b);
            }

            map[b].sisaonhand += parseFloat(r.sisaonhand || 0) || 0;
        });

        var pb = $.trim(preselect || '');

        if (pb !== '' && !(pb in map)) {
            map[pb] = { batch: pb, lotno: '', unit: '', sisaonhand: 0 };
            order.push(pb);
        }

        order.forEach(function (b) {
            $batch.append(new Option(b !== '' ? b : '(Tanpa Batch)', b, false, false));
        });

        $batch.data('batch-stock', map);

        $batch.select2({
            placeholder: 'Pilih Batch / Spec',
            allowClear: true,
            width: '100%',
            minimumInputLength: 0,
            closeOnSelect: true,
            multiple: false,
            dropdownParent: $(document.body)
        });

        if (pb !== '' && (pb in map)) {
            $batch.val(pb).trigger('change.select2');
        } else if (order.length === 1) {
            $batch.val(order[0]).trigger('change.select2');
        } else if ('' in map) {
            $batch.val('').trigger('change.select2');
        }

        tlGridApplyBatchStock($tr);

        $batch.off('.tlbatch');

        $batch.on('select2:select.tlbatch', function () {
            $tr.removeAttr('data-keep-qty');
            tlGridApplyBatchStock($tr);
        });

        $batch.on('select2:clear.tlbatch', function () {
            $tr.attr('data-stock', 0);
            $tr.find('.tl-stock').val('');
            tlGridRecalcRow($tr);
        });
    });
}

/* stok mengikuti batch terpilih */
function tlGridApplyBatchStock($tr) {
    var $batch = $tr.find('select.tl-batch');
    var map = $batch.data('batch-stock') || {};
    var val = ($batch.val() || '').toString();
    var row = map[val];

    var stock = row ? (parseFloat(row.sisaonhand) || 0) : 0;

    /* Saat edit: bila stok live tidak ditemukan (batch kosong / stok 0),
       pakai stok tersimpan di draft supaya baris tetap bisa disimpan. */
    if (stock <= 0 && $tr.attr('data-keep-qty') === '1' && tlGridState.draft) {
        stock = tlGridNum(tlGridState.draft.qtystock);
    }

    $tr.attr('data-stock', stock);
    $tr.find('.tl-stock').val(tlGridDec(stock, 2));

    tlGridRecalcRow($tr, true);
}

/* ------------------------------------------------------------------ */
/* SELECT2 — SATUAN (konversi & unit default)                          */
/* ------------------------------------------------------------------ */
function tlGridLoadUnits($tr, idbarang, preselectUnit) {
    var $unit = $tr.find('select.tl-unit');

    if (!$unit.length) { return; }

    tlGridResetUnit($tr);

    idbarang = $.trim(idbarang || '');

    if (idbarang === '') { return; }

    $.ajax({
        url: HOST_URL + 'api/globalmodule/list_unit_item',
        type: 'POST',
        dataType: 'json',
        data: { _search_: '', idbarang: idbarang }
    }).done(function (data) {

        if (!$tr.closest('body').length) { return; }

        var results = (data.items || []).map(function (it) {
            var conv = parseFloat(it.conv_value || 1) || 1;
            var isDefault = (it.cdefault || '').toUpperCase() === 'YES';

            var lbl = it.idunit;
            if (conv > 1) {
                lbl += ' — 1 ' + it.idunit + ' = ' + conv + ' ' + (it.unit_default || '');
            }
            if (isDefault) { lbl += ' ★'; }

            return {
                id:           it.idunit,
                text:         lbl,
                idunit:       it.idunit,
                unit_default: it.unit_default || it.idunit,
                conv_value:   conv,
                cdefault:     isDefault ? 'YES' : 'NO'
            };
        });

        results.forEach(function (r) {
            $unit.append(new Option(r.text, r.id, false, false));
        });

        $unit.data('unit-list', results);

        $unit.select2({
            placeholder: 'Pilih Satuan...',
            allowClear: true,
            width: '100%',
            minimumInputLength: 0,
            closeOnSelect: true,
            multiple: false,
            dropdownParent: $(document.body),
            /* kolom satuan sempit: tampilkan kode unit saja (deskripsi konversi tetap ada di dropdown) */
            templateSelection: function (data) {
                return data.id || data.text;
            }
        });

        var pre = null;

        if (preselectUnit) {
            pre = results.find(function (r) { return r.idunit === preselectUnit; });
        }

        if (!pre) {
            pre = results.find(function (r) { return r.cdefault === 'YES'; });
        }

        if (!pre && results.length === 1) {
            pre = results[0];
        }

        if (pre) {
            $unit.val(pre.id).trigger('change.select2');
            tlGridApplyUnit($tr, pre);
        }

        $unit.off('.tlunit');

        $unit.on('select2:select.tlunit', function (e) {
            $tr.removeAttr('data-keep-qty');
            tlGridApplyUnit($tr, e.params.data || {});
        });

        $unit.on('select2:clear.tlunit', function () {
            $tr.find('.tl-conv').val(1);
            $tr.find('.tl-unit-default').val('');
            tlGridRecalcRow($tr);
        });
    });
}

function tlGridApplyUnit($tr, unitData) {
    var conv = parseFloat(unitData.conv_value || 1) || 1;
    var unitDefault = unitData.unit_default || unitData.idunit || '';

    $tr.find('.tl-conv').val(tlGridDec(Math.round(conv), 2));
    $tr.find('.tl-unit-default').val(unitDefault);

    tlGridRecalcRow($tr, true);
}

/* ------------------------------------------------------------------ */
/* HITUNG QTY & QTY BASE                                               */
/* ------------------------------------------------------------------ */
function tlGridRecalcRow($tr, autofill) {
    var conv = tlGridNum($tr.find('.tl-conv').val()) || 1;
    var stock = tlGridNum($tr.attr('data-stock'));

    var $qty = $tr.find('.tl-qty');

    if (autofill === true && $tr.attr('data-keep-qty') !== '1') {
        var qtyDefault = (stock > 0) ? (Math.round((stock / conv) * 100) / 100) : 0;
        tlGridSetNum($qty, qtyDefault);
    }

    var qty = tlGridNum($qty.val());
    var base = Math.round(qty * conv * 100) / 100;

    tlGridSetNum($tr.find('.tl-qtybase'), base);
}

/* ------------------------------------------------------------------ */
/* BIND BARIS EDITOR                                                  */
/* ------------------------------------------------------------------ */
function tlGridBindEditor($tr) {
    if (!$tr || !$tr.length) { return; }

    tlGridInitItemSelect($tr, tlGridState.draft);
    tlGridBindItemEvents($tr);

    $tr.off('.tlgrid');

    /* fokus masuk Select2 lewat Tab → dropdown langsung terbuka (search siap) */
    $tr.on('focusin.tlgrid', '.select2-selection', function () {
        if (tlGridState.lastKey !== 'Tab') { return; }

        var $select = $(this).closest('td').find('select.select2-hidden-accessible').first();

        if ($select.length) { tlGridOpenSelect2($select); }
    });

    /* Tab / Enter pindah kolom; Tab / Enter di kolom terakhir = simpan + baris baru.
       Di textarea Keterangan, Enter tetap membuat baris baru (multi-line),
       sedangkan Tab pada kolom terakhir menyimpan baris. */
    $tr.on('keydown.tlgrid', 'input, select, textarea', function (e) {
        var isLastField = $(this).is(tlGridFields($tr).last());

        if ($(this).is('textarea') && e.key === 'Enter' && !e.ctrlKey) {
            return;
        }

        if (e.key === 'Enter') {
            e.preventDefault();

            if (isLastField) {
                tlGridLastField();
            } else {
                tlGridMoveNext($(this));
            }

            return;
        }

        if (e.key === 'Tab' && !e.shiftKey && isLastField) {
            e.preventDefault();
            tlGridLastField();
            return;
        }
    });

    /* Qty berubah → hitung qty base */
    $tr.on('input.tlgrid', 'input.tl-qty', function () {
        tlGridFormatInput(this);
        tlGridRecalcRow($tr);
    });

    /* Qty kehilangan fokus → tampilkan 2 digit desimal (mis. 5 → 5.00) */
    $tr.on('blur.tlgrid', 'input.tl-qty', function () {
        if ($.trim(this.value) === '') { return; }

        tlGridSetNum($(this), tlGridNum(this.value));
        tlGridRecalcRow($tr);
    });

    $tr.on('click.tlgrid', '.tl-btn', function () {
        var act = $(this).data('act');

        if (act === 'save') {
            tlGridSave(false);
        } else if (act === 'cancel') {
            tlGridCancel();
        }
    });
}

/* Tab/Enter di kolom terakhir: simpan lalu buka baris baru.
   Baris masih kosong → fokus ke kolom pertama tanpa error. */
function tlGridLastField() {
    var $tr = tlGridEditor();

    if (!$tr.length) { return; }

    var idbarang = ($tr.find('select.tl-item').val() || '').toString().trim();
    var qty = ($tr.find('.tl-qty').val() || '').toString().trim();
    var desc = ($tr.find('.tl-description').val() || '').toString().trim();

    if (idbarang === '' && qty === '' && desc === '') {
        tlGridFocusEditor();
        return;
    }

    tlGridSave(true);
}

function tlGridMoveNext($el) {
    var $tr = $el.closest('tr');
    var $fields = tlGridFields($tr);
    var idx = $fields.index($el);

    if (idx >= 0 && idx < $fields.length - 1) {
        var $next = $fields.eq(idx + 1);

        if ($next.hasClass('select2-hidden-accessible')) {
            tlGridOpenSelect2($next);
        } else {
            $next.focus();
            if ($next.is('input, textarea')) { $next.select(); }
        }

        return;
    }

    tlGridSave(true);
}

function tlGridCancel() {
    tlGridRemoveEditor();
    tlGridRender();
}

/* ------------------------------------------------------------------ */
/* SIMPAN BARIS                                                       */
/* ------------------------------------------------------------------ */
function tlGridSave(openNext) {
    var $tr = tlGridEditor();

    if (!$tr.length) { return; }
    if (tlGridState.saving) { return; }

    var $item = $tr.find('select.tl-item');

    /* Select2 menyimpan value = id gabungan (idbarang||||idlocation).
       Yang disimpan ke transfer_location_dtl hanya kode barangnya. */
    var itemData = null;

    try {
        var sel = $item.select2('data');
        itemData = (sel && sel.length) ? sel[0] : null;
    } catch (e) {
        itemData = null;
    }

    var idbarang = $.trim(
        (itemData && itemData.idbarang) ||
        $tr.attr('data-idbarang') ||
        ($item.val() || '').toString().split('|')[0] ||
        ''
    ).toUpperCase();

    idbarang = idbarang.split('|')[0].substring(0, 20);

    if (idbarang === '') {
        tlGridMarkInvalid($item, 'ID Barang wajib dipilih');
        tlGridOpenSelect2($item);
        return;
    }

    var nmbarang = $.trim($tr.find('.tl-nmbarang').val() || '');
    if (nmbarang === '' && itemData) {
        nmbarang = $.trim(itemData.nmbarang || '');
    }
    nmbarang = nmbarang.substring(0, 150);

    var $unit = $tr.find('select.tl-unit');
    var unit = ($unit.val() || '').toString().trim();

    if (unit === '') {
        tlGridMarkInvalid($unit, 'Satuan wajib dipilih');
        tlGridOpenSelect2($unit);
        return;
    }

    var $qty = $tr.find('.tl-qty');
    var qty = tlGridNum($qty.val());

    if (qty <= 0) {
        tlGridMarkInvalid($qty, 'Qty harus lebih dari 0');
        $qty.focus().select();
        return;
    }

    var conv = tlGridNum($tr.find('.tl-conv').val()) || 1;
    var stock = tlGridNum($tr.attr('data-stock'));
    var qtyBase = Math.round(qty * conv * 100) / 100;

    if (stock <= 0) {
        tlGridToast('Stok tidak tersedia untuk barang / batch ini.', 'warning');
        tlGridOpenSelect2($tr.find('select.tl-batch'));
        return;
    }

    if (qtyBase > stock) {
        tlGridMarkInvalid($qty, 'Qty melebihi stok tersedia (' + tlGridDec(stock, 2) + ')');
        tlGridToast('Qty melebihi stok tersedia. Qty base = ' + tlGridDec(qtyBase, 2) +
            ', stok = ' + tlGridDec(stock, 2), 'warning');
        $qty.focus().select();
        return;
    }

    var formData = new FormData();

    /* DETAIL */
    formData.append('idurut', ($tr.attr('data-idurut') || '').toString());
    formData.append('iduniq', ($tr.attr('data-iduniq') || '').toString());
    formData.append('idbarang', idbarang);
    formData.append('nmbarang', nmbarang);
    formData.append('batch', ($tr.find('select.tl-batch').val() || '').toString().split('|')[0].toUpperCase().substring(0, 20));

    var batchMap = $tr.find('select.tl-batch').data('batch-stock') || {};
    var batchVal = ($tr.find('select.tl-batch').val() || '').toString();
    var batchRow = batchMap[batchVal] || null;

    formData.append('lotno', (batchRow ? (batchRow.lotno || '') : '').toString().substring(0, 20));
    formData.append('unit', unit.substring(0, 20));
    formData.append('unit_default', ($tr.find('.tl-unit-default').val() || unit).toString().substring(0, 20));
    formData.append('conversion_factor', conv);
    formData.append('qty', qty);
    formData.append('qty_base', qtyBase);
    formData.append('qtystock', stock);
    formData.append('description', ($tr.find('.tl-description').val() || '').toString().toUpperCase());

    /* HEADER */
    formData.append('cabang', $('#cabang').val() || '');
    formData.append('pemohon', $('#pemohon').val() || '');
    formData.append('idlocation_from', $('#idlocation_from').val() || '');
    formData.append('cabang_sent', $('#cabang_sent').val() || '');
    formData.append('idlocation_to', $('#idlocation_to').val() || '');
    formData.append('idlocation_transit', $('#idlocation_transit').val() || '');
    formData.append('docdate', $('#docdate').val() || '');
    formData.append('docref', $('#docref').val() || '');
    formData.append('keterangan', $('#keterangan').val() || '');
    formData.append('docno', tlGridDocno());
    formData.append('prefix', ($('#prefix').val() || '').toString());
    formData.append('infix', ($('#infix').val() || '').toString());
    formData.append('suffix', ($('#suffix').val() || '').toString());


    tlGridState.saving = true;

    var $btn = $tr.find('[data-act="save"]');
    $btn.prop('disabled', true);

    $.ajax({
        url: HOST_URL + 'persediaan/trans/saveTransferLocationDetail',
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,

        success: function (res) {
            if (res && res.success) {
                if (res.reload === true) {
                    window.location.reload();
                    return;
                }

                tlGridRemoveEditor();
                tlGridLoadRows(openNext === true);
            } else {
                tlGridToast((res && res.message) || 'Gagal menyimpan data', 'warning');
            }
        },

        error: function () {
            tlGridToast('Terjadi kesalahan server', 'error');
        },

        complete: function () {
            tlGridState.saving = false;
            $btn.prop('disabled', false);
        }
    });
}

/* kompatibilitas: dipanggil dari saveTransferStock() (stock_transfers_location.js) */
function tlGridSubmit() {
    tlGridSave(false);
}

/* ------------------------------------------------------------------ */
/* LOAD                                                               */
/* ------------------------------------------------------------------ */
function tlGridLoadRows(focusDraft) {
    $.ajax({
        url: HOST_URL + 'persediaan/trans/list_tmp_transfer_location_dtl_grid',
        type: 'GET',
        dataType: 'json',
        data: { docno: tlGridDocno() }
    }).done(function (res) {
        tlGridState.rows = (res && res.items) ? res.items : [];
        tlGridRender();

        if (focusDraft === true) {
            tlGridNewDraft(true);
        }
    }).fail(function () {
        tlGridToast('Gagal memuat data detail', 'error');
    });
}

function tlGridReload() {
    tlGridLoadRows(false);
}

/* ------------------------------------------------------------------ */
/* EDIT BARIS                                                         */
/* ------------------------------------------------------------------ */
function tlGridEditRow(uniqueid) {
    if (!uniqueid) { return; }

    if (!tlGridHeaderValid()) { return; }

    var row = null;

    $.each(tlGridState.rows || [], function (i, r) {
        if (String(r.iduniq) === String(uniqueid)) {
            row = r;
            return false;
        }
    });

    if (!row) { return; }

    /* bila ada draft baru yang sedang berisi → konfirmasi dulu */
    var $draft = tlGridBody().find('tr.tl-row-draft[data-mode="new"]').first();

    if ($draft.length && tlGridDraftHasData($draft)) {
        Swal.fire({
            icon: 'question',
            title: 'Baris Baru Belum Disimpan',
            text: 'Isi baris baru yang sedang diketik akan dibuang. Lanjutkan edit baris tersimpan?',
            showCancelButton: true,
            confirmButtonText: 'Ya, Lanjutkan',
            cancelButtonText: 'Batal'
        }).then(function (res) {
            if (res.isConfirmed) {
                tlGridEditRowNow(row);
            }
        });

        return;
    }

    tlGridEditRowNow(row);
}

function tlGridDraftHasData($tr) {
    var idbarang = ($tr.find('select.tl-item').val() || '').toString().trim();
    var qty = ($tr.find('.tl-qty').val() || '').toString().trim();
    var desc = ($tr.find('.tl-description').val() || '').toString().trim();

    return (idbarang !== '' || qty !== '' || desc !== '');
}

function tlGridEditRowNow(row) {
    tlGridRemoveEditor();
    tlGridRender();

    tlGridBody().find('tr.tl-empty-row').remove();

    var id = String(row.iduniq);
    var $target = tlGridBody().find('tr.tl-row-saved[data-iduniq="' + id + '"]');

    tlGridState.mode = 'edit';
    tlGridState.draft = {
        idurut: row.idurut,
        iduniq: row.iduniq,
        idbarang: row.idbarang,
        nmbarang: row.nmbarang,
        batch: row.batch,
        unit: row.unit,
        unit_default: row.unit_default,
        conversion_factor: row.conversion_factor,
        qty: row.qty,
        qty_base: row.qty_base,
        qtystock: row.qtystock,
        description: row.description
    };

    var $editor = tlGridEditorRow(row)
        .addClass('tl-row-editing')
        .attr('data-mode', 'edit')
        .attr('data-keep-qty', '1');

    if ($target.length) {
        $target.replaceWith($editor);
    } else {
        tlGridBody().append($editor);
    }

    tlGridBindEditor($editor);
    tlGridAutoSizeNama($editor);

    /* isi angka (format ribuan) */
    tlGridSetNum($editor.find('.tl-qty'), row.qty);
    tlGridSetNum($editor.find('.tl-qtybase'), row.qty_base);

    /* muat batch + satuan lalu terapkan stok aktual */
    tlGridLoadBatches($editor, row.idbarang, row.batch);
    tlGridLoadUnits($editor, row.idbarang, row.unit);

    tlGridTable().addClass('tl-editing');
    tlGridUpdateSelectedInfo();

    tlGridFocusEditor();
}

function tlGridEditSelected() {
    var ids = tlGridCheckedIds();

    if (ids.length === 0) {
        tlGridToast('Pilih satu data yang akan diupdate', 'warning');
        return;
    }

    if (ids.length > 1) {
        tlGridToast('Update hanya boleh satu data', 'warning');
        return;
    }

    tlGridEditRow(ids[0]);
}

/* ------------------------------------------------------------------ */
/* URUTAN DETAIL (▲ / ▼)                                              */
/* Satu baris dicentang → naik/turun satu posisi.                     */
/* Urutan disimpan di server (idurut / idurut_view).                   */
/* ------------------------------------------------------------------ */
function tlGridRowByIduniq(iduniq) {
    var found = null;

    $.each(tlGridState.rows || [], function (i, row) {
        if (String(row.iduniq) === String(iduniq)) {
            found = row;
            return false;
        }
    });

    return found;
}

function tlGridMoveDetail(direction) {
    if (!tlGridExists() || !tlGridHeaderValid()) { return; }

    if (tlGridState.saving) {
        tlGridToast('Tunggu proses simpan selesai', 'warning');
        return;
    }

    if (tlGridEditor().length > 0) {
        tlGridToast('Selesaikan atau batalkan baris yang sedang diedit terlebih dahulu', 'warning');
        return;
    }

    var ids = tlGridCheckedIds();

    if (ids.length === 0) {
        tlGridToast('Centang satu baris detail yang akan dipindah urutannya', 'warning');
        return;
    }

    if (ids.length > 1) {
        tlGridToast('Pemindahan urutan hanya untuk satu baris', 'warning');
        return;
    }

    var row = tlGridRowByIduniq(ids[0]);

    if (!row || !row.idurut) {
        tlGridToast('Baris tidak ditemukan, muat ulang halaman', 'error');
        return;
    }

    tlGridMoveDetailOrder(row.idurut, direction);
}

function tlGridMoveDetailOrder(idurut, direction) {
    $.ajax({
        url: HOST_URL + 'persediaan/trans/moveTransferLocationDetailOrder',
        type: 'POST',
        dataType: 'json',
        data: { idurut: idurut, direction: direction }
    }).done(function (res) {
        if (!res || !res.status) {
            tlGridToast((res && res.message) || 'Gagal mengubah urutan detail', 'error');
            return;
        }

        if (res.changed === false) {
            tlGridToast(res.message || 'Urutan sudah berada di batas', 'warning');
            return;
        }

        /* urutan tampil kembali ke urutan simpan (bukan hasil sort kolom) */
        tlGridState.sort.key = null;
        tlGridState.sort.dir = 'asc';

        tlGridLoadRows(false);
        tlGridToast(res.message || 'Urutan detail berhasil diubah', 'success');
    }).fail(function (xhr) {
        console.error(xhr && xhr.responseText ? xhr.responseText : '');
        tlGridToast('Gagal mengubah urutan detail', 'error');
    });
}

/* ------------------------------------------------------------------ */
/* HAPUS                                                              */
/* ------------------------------------------------------------------ */
function tlGridCheckedIds() {
    var ids = [];

    tlGridBody().find('.row-check:checked').each(function () {
        ids.push($(this).val());
    });

    return ids;
}

function tlGridDelete(ids) {
    if (!ids || ids.length === 0) { return; }

    var teks = (ids.length > 1)
        ? 'Yakin hapus ' + ids.length + ' data terpilih?'
        : 'Yakin hapus data ini?';

    Swal.fire({
        title: 'Konfirmasi',
        text: teks,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(function (result) {
        if (!result.isConfirmed) { return; }

        $.ajax({
            url: HOST_URL + 'persediaan/trans/deleteTransferLokasiDetail',
            type: 'POST',
            data: { ids: ids },
            dataType: 'json'
        }).done(function (res) {
            if (res && res.success) {
                tlGridRemoveEditor();
                $('#checkAll').prop('checked', false);
                tlGridLoadRows(false);
            } else {
                tlGridToast((res && res.message) || 'Gagal hapus data', 'error');
            }
        }).fail(function () {
            tlGridToast('Gagal hapus data', 'error');
        });
    });
}

function tlGridDeleteRow(uniqueid) {
    if (!uniqueid) { return; }
    tlGridDelete([uniqueid]);
}

function tlGridDeleteSelected() {
    var ids = tlGridCheckedIds();

    if (ids.length === 0) {
        tlGridToast('Pilih data yang akan dihapus', 'warning');
        return;
    }

    tlGridDelete(ids);
}

/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
$(function () {
    if (!tlGridExists()) { return; }

    /* Aksi per baris + empty state */
    tlGridBody()
        .off('.tlgrid')
        .on('click.tlgrid', 'button[data-act="edit"]', function () {
            tlGridEditRow($(this).closest('tr').attr('data-iduniq'));
        })
        .on('click.tlgrid', 'tr.tl-empty-row', function () {
            tlGridNewDraft(true);
        })
        .on('keydown.tlgrid', 'tr.tl-empty-row', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                tlGridNewDraft(true);
            }
        })
        .on('change.tlgrid', '.row-check', function () {
            var total = tlGridBody().find('.row-check').length;
            var checked = tlGridBody().find('.row-check:checked').length;

            $(this).closest('tr').toggleClass('tl-row-checked', this.checked);
            $('#checkAll').prop('checked', total > 0 && total === checked);
            tlGridUpdateSelectedInfo();
        })
        .on('click.tlgrid', 'tr.tl-row-saved', function (e) {
            if ($(e.target).closest('input, button, a, label, select').length) { return; }

            var $chk = $(this).find('.row-check');

            if ($chk.length) {
                $chk.prop('checked', !$chk.prop('checked')).trigger('change');
            }
        });

    /* select all */
    $(document).off('change.tlgridall').on('change.tlgridall', '#checkAll', function () {
        var on = this.checked;

        tlGridBody().find('.row-check').prop('checked', on);
        tlGridBody().find('tr.tl-row-saved').toggleClass('tl-row-checked', on);
        tlGridUpdateSelectedInfo();
    });

    /* tombol + */
    $(document).off('click.tlgridadd').on('click.tlgridadd', '#btnAddDetail', function (e) {
        e.preventDefault();
        tlGridNewDraft(true);
    });

    /* Keterangan header berubah → isi otomatis kolom keterangan baris baru
       (hanya bila kolom keterangan baris tersebut masih kosong). */
    $(document)
        .off('input.tlgridket change.tlgridket')
        .on('input.tlgridket change.tlgridket', '#keterangan', function () {
            var $tr = tlGridEditor();

            if (!$tr.length || $tr.attr('data-mode') !== 'new') { return; }

            var $desc = $tr.find('.tl-description');

            if (!$desc.length || $.trim($desc.val() || '') !== '') { return; }

            $desc.val(tlGridHeaderKeterangan());
        });

    /* tombol hapus (sama dengan shortcut Ctrl+D) */
    $(document).off('click.tlgriddel').on('click.tlgriddel', '#btnDeleteDetail', function (e) {
        e.preventDefault();
        tlGridDeleteSelected();
    });

    /* tombol urutan detail ▲ / ▼ */
    $(document).off('click.tlgridmoveup').on('click.tlgridmoveup', '#btnTlMoveUp', function (e) {
        e.preventDefault();
        e.stopPropagation();
        tlGridMoveDetail('up');
    });

    $(document).off('click.tlgridmovedown').on('click.tlgridmovedown', '#btnTlMoveDown', function (e) {
        e.preventDefault();
        e.stopPropagation();
        tlGridMoveDetail('down');
    });

    /* search detail */
    $('#tlGridSearch')
        .off('input.tlgridsearch')
        .on('input.tlgridsearch', function () {
            tlGridState.search = $(this).val();
            tlGridRender();
        });

    /* sort header */
    tlGridTable()
        .find('thead th.tl-sortable')
        .off('click.tlgridsort')
        .on('click.tlgridsort', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (tlGridState.sort.key === key) {
                tlGridState.sort.dir = (tlGridState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                tlGridState.sort.key = key;
                tlGridState.sort.dir = 'asc';
            }

            tlGridRender();
        });

    /* track tombol terakhir: Select2 hanya auto-open bila fokus masuk via TAB */
    $(document).off('keydown.tlgridkey').on('keydown.tlgridkey', function (e) {
        tlGridState.lastKey = e.key || '';
    });

    $(document).off('mousedown.tlgridkey touchstart.tlgridkey')
        .on('mousedown.tlgridkey touchstart.tlgridkey', function () {
            tlGridState.lastKey = '';
        });

    /* setiap dropdown Select2 di grid terbuka → kotak search langsung fokus */
    $(document).off('select2:open.tlgrid').on('select2:open.tlgrid', function (e) {
        tlGridState.openSelect = $(e.target);

        if ($(e.target).closest('#tmp_transferlocationdtl').length) {
            tlGridFocusOpenSearch();
            window.setTimeout(tlGridFocusOpenSearch, 0);
            window.setTimeout(tlGridFocusOpenSearch, 80);
        }
    });

    /* TAB di kotak search Select2 → tutup & lanjut kolom berikutnya */
    $(document).off('keydown.tlgridsearchtab').on('keydown.tlgridsearchtab', '.select2-search__field', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) { return; }

        var $select = tlGridState.openSelect;

        if (!$select || !$select.length) { return; }

        /* TAB di search #idlocation_to (header) → buka baris detail baru */
        if ($select.is('#idlocation_to')) {
            e.preventDefault();

            try { $select.select2('close'); } catch (err) { /* abaikan */ }

            tlGridStartFromHeader();
            return;
        }

        if (!$select.closest('#tmp_transferlocationdtl').length) { return; }

        var $row = $select.closest('tr');

        if (!$row.length) { return; }

        e.preventDefault();

        try { $select.select2('close'); } catch (err2) { /* abaikan */ }

        tlGridMoveNext($select);
    });

    /* Tab dari Gudang Kirim (#idlocation_to) saat dropdown tertutup → baris baru */
    $(document).off('keydown.tlgridheadtab').on('keydown.tlgridheadtab', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) { return; }

        var $active = $(document.activeElement);
        var isLast = $active.is('#idlocation_to');

        if (!isLast && $active.hasClass('select2-selection')) {
            isLast = $active.closest('.select2-container').prev('select').is('#idlocation_to');
        }

        if (!isLast) { return; }

        e.preventDefault();
        tlGridStartFromHeader();
    });

    /* ESC (capture): batalkan baris draft/edit.
       Bila fokus berada di kotak search Select2 (dropdown berada di luar baris),
       dropdown ditutup lalu baris input baru ikut dibatalkan. */
    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape' && ev.keyCode !== 27) { return; }

        var active = document.activeElement;

        if (!active || typeof active.closest !== 'function') { return; }

        var $active = $(active);

        /* --- Fokus di kotak pencarian Select2 grid --- */
        if ($active.hasClass('select2-search__field')) {
            var $select = tlGridState.openSelect;

            if (!$select || !$select.length || !$select.closest('#tmp_transferlocationdtl').length) {
                return;
            }

            var $editorRow = $select.closest('tr.tl-row-draft');

            if (!$editorRow.length) { return; }

            ev.preventDefault();
            ev.stopPropagation();

            try { $select.select2('close'); } catch (err) { /* abaikan */ }

            /* Baris input baru → ESC membatalkan baris (bukan hanya menutup select) */
            if ($editorRow.attr('data-mode') === 'new') {
                tlGridCancel();
            }

            return;
        }

        /* --- Fokus di dalam baris editor --- */
        var $row = $active.closest('tr.tl-row-draft');

        if (!$row.length || !document.body.contains($row[0])) { return; }

        ev.preventDefault();
        tlGridCancel();
    }, true);

    /* Shortcut: Ctrl+Q / Alt+N baris baru, Ctrl+D hapus, Ctrl+E edit */
    $(document).off('keydown.tlgridshortcut').on('keydown.tlgridshortcut', function (e) {
        var key = (e.key || '').toLowerCase();

        if (e.ctrlKey && key === 'q') {
            e.preventDefault();
            tlGridNewDraft(true);
            return;
        }

        if (e.altKey && key === 'n') {
            e.preventDefault();
            tlGridNewDraft(true);
            return;
        }

        if (e.ctrlKey && key === 'd') {
            e.preventDefault();
            tlGridDeleteSelected();
            return;
        }

        if (e.ctrlKey && key === 'e') {
            e.preventDefault();
            tlGridEditSelected();
            return;
        }
    });

    tlGridLoadRows(false);
});


/* ------------------------------------------------------------------ */
/* NAVIGASI BARIS (panah atas/bawah + spasi) & HELPER                 */
/* ------------------------------------------------------------------ */
$(document).off('keydown.tlgridrows').on('keydown.tlgridrows', function (e) {
    if (!tlGridExists()) { return; }
    if (e.ctrlKey || e.altKey || e.metaKey) { return; }
    if (tlGridIsTypingTarget(document.activeElement)) { return; }

    var $rows = tlGridBody().find('tr.tl-row-saved, tr.tl-row-draft');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if ($rows.length === 0) { return; }

        if (tlGridState.activeIndex < 0) {
            tlGridState.activeIndex = (e.key === 'ArrowDown') ? 0 : $rows.length - 1;
        } else if (e.key === 'ArrowDown') {
            tlGridState.activeIndex = Math.min(tlGridState.activeIndex + 1, $rows.length - 1);
        } else {
            tlGridState.activeIndex = Math.max(tlGridState.activeIndex - 1, 0);
        }

        e.preventDefault();

        $rows.removeClass('tl-row-active');

        var $rowActive = $rows.eq(tlGridState.activeIndex);
        $rowActive.addClass('tl-row-active');

        if ($rowActive.length) {
            $rowActive[0].scrollIntoView({ block: 'nearest' });
        }

        return;
    }

    if (e.code === 'Space' && tlGridState.activeIndex >= 0) {
        var $cb = tlGridBody().find('tr.tl-row-saved').eq(tlGridState.activeIndex).find('input.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});

function tlGridIsTypingTarget(el) {
    if (!el) { return false; }

    var tag = (el.tagName || '').toUpperCase();

    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
}

/* Tab dari field terakhir header → langsung buka baris detail baru */
function tlGridStartFromHeader() {
    if (!tlGridHeaderValid()) { return; }

    tlGridNewDraft(true);
}


