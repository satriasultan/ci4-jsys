/* =========================================================================
 * PENGELUARAN KAS/BANK (I.K.B.3) - GRID DETAIL INLINE (HALAMAN INPUT)
 * -------------------------------------------------------------------------
 * Metode input detail mengikuti grid inline Penerimaan Kas/Bank / LPB:
 *   - tombol + menambah baris editor langsung di dalam tabel
 *   - simpan per baris (Enter / Tab di kolom terakhir / Ctrl+E)
 *   - edit & hapus per baris, check-all untuk hapus massal
 *   - Tab pada No. Bukti = lookup hutang supplier (LPB / saldo awal AP)
 *
 * Endpoint (tanpa perubahan database):
 *   POST ka/finance/list_tmp_pengeluarankb_dtl_grid
 *   POST ka/finance/initPengeluaranKBHeader
 *   POST ka/finance/savePengeluaranKBDetail
 *   POST ka/finance/delete_pengeluarankb_detail
 *   POST ka/finance/lookupHutangPengeluaranKB
 *   POST ka/finance/tarikPenerimaanBarangSupplier
 * ========================================================================= */

var PKO_GRID = {
    rows: 'ka/finance/list_tmp_pengeluarankb_dtl_grid',
    initHeader: 'ka/finance/initPengeluaranKBHeader',
    save: 'ka/finance/savePengeluaranKBDetail',
    del: 'ka/finance/delete_pengeluarankb_detail',
    lookup: 'ka/finance/lookupHutangPengeluaranKB',
    tarik: 'ka/finance/tarikPenerimaanBarangSupplier'
};

var pkoGridState = {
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
function pkoGridExists() {
    return $('#pengeluaranKBGrid').length > 0;
}

function pkoGridBody() {
    return $('#pengeluaranKBGridBody');
}

function pkoGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function pkoGridNum(value) {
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

function pkoGridView(value) {
    return pkoGridNum(value).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function pkoGridDk(value) {
    var dk = $.trim(String(value === null || value === undefined ? '' : value)).toUpperCase();

    if (dk === 'D' || dk === 'DEBIT' || dk === 'DR') {
        return 'D';
    }

    if (dk === 'K' || dk === 'KREDIT' || dk === 'CREDIT' || dk === 'CR') {
        return 'K';
    }

    return dk === '' ? 'D' : dk;
}

function pkoGridToast(message, icon) {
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

function pkoGridAlert(message) {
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

function pkoGridBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

function pkoGridHeaderVal(selector) {
    var $el = $(selector);

    return $el.length ? $.trim(String($el.val() || '')) : '';
}

function pkoGridDocno() {
    var parts = [
        pkoGridHeaderVal('#prefix'),
        pkoGridHeaderVal('#infix'),
        pkoGridHeaderVal('#suffix')
    ].filter(function (v) { return v !== ''; }).join('/');

    if (parts !== '') {
        return parts;
    }

    return pkoGridHeaderVal('#docno');
}

function pkoGridFormatInput(el) {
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

function pkoGridSetNilai($el, value) {
    if (!$el || !$el.length) {
        return;
    }

    $el.val(pkoGridNum(value));
    pkoGridFormatInput($el[0]);
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function pkoGridLoadRows(after) {
    if (!pkoGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + PKO_GRID.rows,
        type: 'POST',
        dataType: 'json',
        data: { docno: pkoGridDocno() },
        success: function (res) {
            pkoGridState.rows = (res && res.items) ? res.items : [];
            pkoGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            pkoGridAlert('Data detail Pengeluaran Kas/Bank tidak dapat dimuat.');
            dfd.reject();
        }
    });

    return dfd.promise();
}

function pkoGridReload(after) {
    return pkoGridLoadRows(function () {
        pkoGridApply();
        pkoGridRefreshBalanceLocal();

        if (typeof after === 'function') {
            after();
        }
    });
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function pkoGridVisibleRows() {
    var rows = (pkoGridState.rows || []).slice();
    var term = $.trim(String(pkoGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.nobukti, r.idcoa, r.nmcoa, r.remarks, r.dk, r.cabang]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    return rows;
}

function pkoGridEmptyRow() {
    return '' +
        '<tr class="pko-empty-row"><td colspan="8" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada detail. ' +
        '   Klik tombol <b>+</b> (atau <b>Ctrl+Q</b> / <b>Alt+N</b>), ketik <b>No. Bukti / LPB</b>, ' +
        '   lalu tekan <b>Tab</b> untuk autofill hutang (Perkiraan, DK, Nilai).' +
        '</td></tr>';
}

function pkoGridSavedRow(row) {
    var uniqueid = pkoGridEsc(row.uniqueid);
    var idurut = pkoGridEsc(row.idurut);
    var dk = pkoGridDk(row.dk);
    var coaText = $.trim(String(row.idcoa || '')) +
        (String(row.nmcoa || '').trim() !== '' ? ' - ' + $.trim(String(row.nmcoa)) : '');

    return '' +
        '<tr class="pko-row-saved" tabindex="0" data-uniqueid="' + uniqueid + '" data-idurut="' + idurut + '">' +
        '  <td class="pko-col-no"><input type="checkbox" class="row-check" value="' + uniqueid + '" aria-label="Pilih detail"></td>' +
        '  <td title="' + pkoGridEsc(row.nobukti) + '">' + pkoGridEsc($.trim(String(row.nobukti || ''))) + '</td>' +
        '  <td title="' + pkoGridEsc(coaText) + '"><span class="pko-coa-text">' + pkoGridEsc(coaText) + '</span></td>' +
        '  <td class="pko-col-desc" title="' + pkoGridEsc(row.remarks) + '">' + pkoGridEsc($.trim(String(row.remarks || ''))) + '</td>' +
        '  <td class="text-center">' + pkoGridEsc(dk) + '</td>' +
        '  <td title="' + pkoGridEsc(row.cabang) + '">' + pkoGridEsc($.trim(String(row.cabang || ''))) + '</td>' +
        '  <td class="text-end"><span class="pko-readonly-number">' + pkoGridView(row.nilai) + '</span></td>' +
        '  <td class="pko-col-aksi">' +
        '      <button type="button" class="pko-btn pko-btn-edit" data-act="edit" title="Edit Detail (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '      <button type="button" class="pko-btn pko-btn-delete" data-act="delete" title="Hapus Detail">' +
        '          <i class="fa fa-trash"></i></button>' +
        '  </td>' +
        '</tr>';
}

function pkoGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.uniqueid || '')) !== '' || $.trim(String(data.idurut || '')) !== '';
    var dk = pkoGridDk(data.dk);

    var $tr = $('<tr class="pko-row-draft"></tr>')
        .attr('data-uniqueid', $.trim(String(data.uniqueid || '')))
        .attr('data-idurut', $.trim(String(data.idurut || '')))
        .attr('data-idcoa', $.trim(String(data.idcoa || '')))
        .attr('data-nmcoa', $.trim(String(data.nmcoa || '')))
        .attr('data-mode', isEdit ? 'edit' : 'new');

    $tr.append($('<td class="pko-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    $tr.append($('<td class="pko-cell"></td>').append(
        $('<input type="text" class="pko-input pko-nobukti" maxlength="30" style="text-transform:uppercase" placeholder="No. Bukti / LPB â€” Tab: cari hutang">')
            .val($.trim(String(data.nobukti || '')))
    ));

    $tr.append($('<td class="pko-cell pko-cell-coa"></td>').append(
        '<select class="pko-coa" style="width:100%"></select>'
    ));

    $tr.append($('<td class="pko-cell"></td>').append(
        $('<textarea class="pko-input pko-remarks" rows="3" maxlength="500" style="text-transform:uppercase;min-height:68px;resize:vertical" placeholder="Keterangan detail"></textarea>')
            .val($.trim(String(data.remarks || '')))
    ));

    var $dk = $('<select class="pko-input pko-dk"><option value="D">D</option><option value="K">K</option></select>');
    $dk.val(dk);

    $tr.append($('<td class="pko-cell text-center"></td>').append($dk));

    var $cc = $(
        '<select class="pko-input pko-costcenter">' +
        '  <option value="">-</option>' +
        '  <option value="01.01">01.01 - PLANT I</option>' +
        '  <option value="01.02">01.02 - PLANT II</option>' +
        '</select>'
    );

    var costValue = $.trim(String(data.cabang || ''));

    if (costValue !== '' && $cc.find('option').filter(function () { return this.value === costValue; }).length === 0) {
        $cc.append(new Option(costValue, costValue, true, true));
    }

    $cc.val(costValue);

    $tr.append($('<td class="pko-cell"></td>').append($cc));

    $tr.append($('<td class="pko-cell"></td>').append(
        $('<input type="text" class="pko-input pko-nilai text-end" placeholder="0.00" inputmode="decimal">')
            .val(isEdit ? pkoGridView(data.nilai) : '')
    ));

    var $act = $('<td class="pko-col-aksi"></td>');
    $act.append('<button type="button" class="pko-btn pko-btn-save" data-act="save" title="Simpan (Enter / Ctrl + E)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="pko-btn pko-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

function pkoGridApply() {
    if (!pkoGridExists()) {
        return;
    }

    var $body = pkoGridBody();
    var editing = pkoGridState.editing;
    var editId = (editing && editing !== 'new') ? String(editing) : '';
    var rows = pkoGridVisibleRows();
    var placed = false;

    pkoGridCloseSelect2();
    $body.empty();

    $.each(rows, function (i, row) {
        if (editId !== '' && String(row.uniqueid) === editId) {
            var $editor = pkoGridEditorRow(row);
            $body.append($editor);
            pkoGridInitEditorRow($editor, row);
            placed = true;
            return;
        }

        $body.append(pkoGridSavedRow(row));
    });

    if (editId !== '' && !placed) {
        pkoGridState.editing = false;
    }

    if (editing === 'new') {
        var $draft = pkoGridEditorRow({});
        $body.append($draft);
        pkoGridInitEditorRow($draft, {});
    }

    if (!$body.children('tr').length) {
        $body.append(pkoGridEmptyRow());
    }

    pkoGridTotals();
}

function pkoGridTotals() {
    if (!pkoGridExists()) {
        return;
    }

    var $body = pkoGridBody();
    var rows = pkoGridState.rows || [];
    var checked = $body.find('tr.pko-row-saved .row-check:checked').length;
    var total = $body.find('tr.pko-row-saved .row-check').length;

    $('#pengeluaranKBGridTotalRow').text(rows.length);
    $('#checkAll')
        .prop('checked', total > 0 && checked === total)
        .prop('indeterminate', checked > 0 && checked < total);
    $('#pengeluaranKBGridSelectedInfo').text(checked + ' baris dipilih');
    $('#btnEditDetail').prop('disabled', checked !== 1);
    $('#btnDeleteDetail').prop('disabled', checked === 0);

    $body.find('tr.pko-row-saved').each(function () {
        $(this).toggleClass('pko-row-checked', $(this).find('.row-check').is(':checked'));
    });
}

/* ------------------------------------------------------------------ */
/* SELECT2 COA (PERKIRAAN) PER BARIS                                  */
/* ------------------------------------------------------------------ */
function pkoGridInitCoaSelect($tr, current, currentName) {
    var $sel = $tr.find('.pko-coa');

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

            return '<div>' + pkoGridEsc(repo.idcoa || repo.id) +
                ' <i class="fa fa-circle-o"></i> ' + pkoGridEsc(repo.nmcoa || '') +
                ' <span style="color:#94a3b8;font-size:11px;">LEVEL ' + pkoGridEsc(repo.level || '') + '</span></div>';
        },
        templateSelection: function (repo) {
            return repo.nmcoa || repo.text;
        }
    }).on('select2:select.pkogrid', function (e) {
        var it = e.params.data || {};

        $tr.attr('data-idcoa', $.trim(String(it.idcoa || it.id || '')));
        $tr.attr('data-nmcoa', $.trim(String(it.nmcoa || '')));
    }).on('select2:clear.pkogrid', function () {
        $tr.attr('data-idcoa', '');
        $tr.attr('data-nmcoa', '');
    });

    if (current !== '') {
        $sel.append(new Option(currentName !== '' ? currentName : current, current, true, true))
            .trigger('change.select2');
    }
}

function pkoGridOpenCoa($sel) {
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

function pkoGridCloseSelect2() {
    pkoGridBody().find('select.pko-coa').each(function () {
        var $sel = $(this);

        if ($sel.data('select2')) {
            try { $sel.select2('destroy'); } catch (e) { /* abaikan */ }
        }
    });
}

/* ------------------------------------------------------------------ */
/* AUTOFILL HUTANG DARI NO. BUKTI (referensi ARAP Daftar Hutang)      */
/* ------------------------------------------------------------------ */

function pkoGridSetCoa($tr, idcoa, nmcoa) {
    idcoa = $.trim(String(idcoa || ''));
    nmcoa = $.trim(String(nmcoa || ''));

    if (idcoa === '' || !$tr || !$tr.length) {
        return false;
    }

    var $sel = $tr.find('.pko-coa');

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

/* Samakan supplier header dengan supplier hutang. */
function pkoGridEnsureSupplier(kdsupplier, nmsupplier, alamat) {
    kdsupplier = $.trim(String(kdsupplier || '')).toUpperCase();

    if (kdsupplier === '') {
        return true;
    }

    var $sup = $('#kdsupplier');

    if (!$sup.length) {
        return true;
    }

    var current = $.trim(String($sup.val() || '')).toUpperCase();

    if (current !== '' && current !== kdsupplier) {
        pkoGridAlert('No. Bukti ini milik supplier ' + kdsupplier +
            ', berbeda dengan supplier header (' + current + ').');
        return false;
    }

    if (current === '') {
        if ($sup.prop('disabled')) {
            pkoGridAlert('Supplier header terkunci dan belum terisi.');
            return false;
        }

        var exists = false;

        $sup.find('option').each(function () {
            if ($.trim(String($(this).val() || '')).toUpperCase() === kdsupplier) {
                exists = true;
                return false;
            }
        });

        if (!exists) {
            $sup.append(new Option(nmsupplier !== '' ? nmsupplier : kdsupplier, kdsupplier, true, true));
        }

        $sup.val(kdsupplier).trigger('change');
        $('#nmsupplier').val(nmsupplier || kdsupplier);

        if (alamat && $.trim(String($('#alamatsupplier').val() || '')) === '') {
            $('#alamatsupplier').val(alamat).prop('disabled', true);
        }
    }

    return true;
}

/* Samakan mata uang + kurs header dengan hutang. */
function pkoGridEnsureCurrency(currcode, kurs) {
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
        pkoGridAlert('Mata uang hutang ' + currcode +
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
            $curr.append(new Option(currcode, currcode, true, true));
        }

        $curr.val(currcode).trigger('change.select2');

        if (pkoGridNum(kurs) > 0) {
            if (typeof setJtsValue === 'function') {
                setJtsValue('[name="kurs"]', pkoGridNum(kurs));
            } else {
                $('#kurs').val(pkoGridNum(kurs));
            }
        }
    }

    return true;
}

function pkoGridLookupHutang($tr) {
    if (!pkoGridExists() || !$tr || !$tr.length || pkoGridState.lookup) {
        return;
    }

    /* Hanya untuk baris baru; baris edit tidak ditimpa otomatis. */
    if ($.trim(String($tr.attr('data-uniqueid') || '')) !== '' ||
        $.trim(String($tr.attr('data-idurut') || '')) !== '') {
        return;
    }

    var $nobukti = $tr.find('.pko-nobukti');
    var nobukti = $.trim(String($nobukti.val() || '')).toUpperCase();

    if (nobukti === '') {
        return;
    }

    /* Cegah No. Bukti yang sama tampil dua kali di grid. */
    var dup = null;

    $.each(pkoGridState.rows || [], function (i, r) {
        if ($.trim(String(r.nobukti || '')).toUpperCase() === nobukti) {
            dup = r;
            return false;
        }
    });

    if (dup) {
        pkoGridAlert('No. Bukti ' + nobukti + ' sudah ada pada detail.');
        return;
    }

    pkoGridState.lookup = true;
    $nobukti.prop('readonly', true).addClass('bg-light');

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Mencari hutang...',
            text: nobukti,
            allowOutsideClick: false,
            didOpen: function () { Swal.showLoading(); }
        });
    }

    $.ajax({
        url: HOST_URL + PKO_GRID.lookup,
        type: 'POST',
        dataType: 'json',
        data: {
            nobukti: nobukti
        },
        success: function (res) {
            pkoGridState.lookup = false;
            $nobukti.prop('readonly', false).removeClass('bg-light');

            if (typeof Swal !== 'undefined') { Swal.close(); }

            if (!res || res.status !== true || !res.data) {
                var code = (res && res.code) ? String(res.code) : '';
                var msg = (res && res.message) ? res.message : 'Hutang tidak ditemukan.';

                if (code === 'NOT_FOUND') {
                    pkoGridToast(msg, 'info');
                } else {
                    pkoGridAlert(msg);
                }

                var $coa = $tr.find('.pko-coa');

                if ($coa.length && $coa.data('select2')) {
                    pkoGridOpenCoa($coa);
                }

                return;
            }

            var d = res.data;

            /* Supplier & mata uang header harus konsisten dengan hutang. */
            if (!pkoGridEnsureSupplier(d.kdsupplier, d.nmsupplier, d.alamatsupplier)) {
                return;
            }

            if (!pkoGridEnsureCurrency(d.currcode, d.kurs)) {
                return;
            }

            $nobukti.val(d.nobukti || nobukti);
            $tr.attr('data-lookup-nobukti', $.trim(String(d.nobukti || nobukti)).toUpperCase());

            pkoGridSetCoa($tr, d.idcoa, d.nmcoa);
            $tr.find('.pko-dk').val('D');
            pkoGridSetNilai($tr.find('.pko-nilai'), d.nilai);

            var $remarks = $tr.find('.pko-remarks');

            if ($.trim(String($remarks.val() || '')) === '' && d.remarks) {
                $remarks.val(String(d.remarks).toUpperCase());
            }

            /* Header Nilai hanya diisi bila masih kosong (1 dokumen = 1 bukti). */
            if ($.trim(String($('#total').val() || '')) === '' && pkoGridNum(d.nilai) > 0) {
                if (typeof setJtsValue === 'function') {
                    setJtsValue('[name="total"]', pkoGridNum(d.nilai));
                } else {
                    $('#total').val(pkoGridNum(d.nilai));
                }

                pkoGridRefreshBalanceLocal();
            }

            var info = 'Hutang ' + (d.nobukti || nobukti);

            if (d.nmsupplier) {
                info += ' - ' + d.nmsupplier;
            }

            info += ' | Outstanding ' + pkoGridView(d.nilai);

            if (d.payment_status) {
                info += ' (' + d.payment_status + ')';
            }

            pkoGridToast(info, 'info');

            var $nilai = $tr.find('.pko-nilai');

            window.setTimeout(function () {
                $nilai.trigger('focus').trigger('select');
            }, 30);
        },
        error: function (xhr) {
            pkoGridState.lookup = false;
            $nobukti.prop('readonly', false).removeClass('bg-light');

            if (typeof Swal !== 'undefined') { Swal.close(); }

            console.error(xhr.responseText);
            pkoGridAlert('Gagal mencari hutang supplier.');
        }
    });
}

/* Total alokasi berjalan dari baris yang sudah tersimpan (D - K). */
function pkoGridCurrentTotalAlokasi() {
    var total = 0;

    $.each(pkoGridState.rows || [], function (i, r) {
        var nilai = pkoGridNum(r.nilai);
        var dk = $.trim(String(r.dk === null || r.dk === undefined ? '' : r.dk)).toUpperCase();

        if (dk === 'D' || dk === 'DEBIT' || dk === 'DR') {
            total += nilai;
        } else if (dk === 'K' || dk === 'KREDIT' || dk === 'CREDIT' || dk === 'CR') {
            total -= nilai;
        }
    });

    return total;
}

function pkoGridInitEditorRow($tr, data) {
    data = data || {};

    var isEdit = $.trim(String(data.uniqueid || '')) !== '' || $.trim(String(data.idurut || '')) !== '';

    $tr.off('.pkogrid');

    var autoDk = 'D';
    var autoNilai = 0;

    if (!isEdit) {
        var sisa = pkoGridNum($('#total').val()) - pkoGridCurrentTotalAlokasi();

        autoDk = sisa < 0 ? 'K' : 'D';
        autoNilai = Math.abs(sisa);
    }

    var $nobukti = $tr.find('.pko-nobukti');
    var $remarks = $tr.find('.pko-remarks');
    var $dk = $tr.find('.pko-dk');
    var $nilai = $tr.find('.pko-nilai');

    if (!isEdit) {
        $dk.val(autoDk);

        if (autoNilai > 0 && $.trim(String($nilai.val() || '')) === '') {
            pkoGridSetNilai($nilai, autoNilai);
        }
    } else {
        pkoGridSetNilai($nilai, data.nilai);
    }

    pkoGridInitCoaSelect($tr, $.trim(String(data.idcoa || '')), $.trim(String(data.nmcoa || '')));

    $nobukti.on('input.pkogrid', function () {
        this.value = String(this.value || '').toUpperCase();
    });

    /* TAB pada No. Bukti (baris baru) = cek hutang & autofill
       Perkiraan, DK, Nilai (referensi ARAP > Daftar Hutang). */
    $nobukti.on('keydown.pkogrid', function (e) {
        if (e.key !== 'Tab' || e.shiftKey || isEdit) {
            return;
        }

        if ($.trim(String(this.value || '')) === '') {
            return;
        }

        e.preventDefault();
        pkoGridLookupHutang($tr);
    });

    $remarks.on('input.pkogrid', function () {
        this.value = String(this.value || '').toUpperCase();
        this.style.height = 'auto';
        this.style.height = Math.max(32, this.scrollHeight + 2) + 'px';
    });

    $nilai.on('input.pkogrid', function () { pkoGridFormatInput(this); });
    $nilai.on('blur.pkogrid', function () { pkoGridFormatInput(this); });

    $tr.on('keydown.pkogrid', 'input, textarea, select', function (e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            pkoGridCancelEditor(true);
            return;
        }

        if (e.key === 'Enter' && $(this).is('input')) {
            e.preventDefault();

            /* Enter pada No. Bukti baris baru: cari hutang dulu bila
               Perkiraan masih kosong atau No. Bukti berubah. */
            if (!isEdit && $(this).hasClass('pko-nobukti')) {
                var nobuktiVal = $.trim(String(this.value || '')).toUpperCase();
                var coaVal = $.trim(String($tr.find('.pko-coa').val() || ''));
                var lookedUp = $.trim(String($tr.attr('data-lookup-nobukti') || '')).toUpperCase();

                if (nobuktiVal !== '' && (coaVal === '' || lookedUp !== nobuktiVal)) {
                    pkoGridLookupHutang($tr);
                    return;
                }
            }

            pkoGridSaveRow($tr);
        }
    });

    /* Tab pada kolom terakhir (Nilai) = simpan baris */
    $nilai.on('keydown.pkogrid', function (e) {
        if (e.key === 'Tab' && !e.shiftKey) {
            e.preventDefault();
            pkoGridSaveRow($tr);
        }
    });

    $tr.on('click.pkogrid', '[data-act="save"]', function () { pkoGridSaveRow($tr); });
    $tr.on('click.pkogrid', '[data-act="cancel"]', function () { pkoGridCancelEditor(true); });
}

/* ------------------------------------------------------------------ */
/* HEADER PAYLOAD + VALIDASI                                          */
/* ------------------------------------------------------------------ */
function pkoGridHeaderPayload() {
    var total = pkoGridNum($('#total').val());
    var supplierName = $.trim(String($('#nmsupplier').val() || ''));

    if (!supplierName && $('#kdsupplier').data('select2')) {
        var supData = $('#kdsupplier').select2('data');

        if (supData && supData[0] && supData[0].nmsupplier) {
            supplierName = $.trim(String(supData[0].nmsupplier));
        }
    }

    if (!supplierName) {
        var supplierCode = $.trim(String($('#kdsupplier').val() || ''));
        var supplierText = $.trim(String($('#kdsupplier option:selected').text() || ''));

        if (supplierText && supplierText !== supplierCode) {
            supplierName = supplierText;
        }
    }

    return {
        docno: pkoGridDocno(),
        docdate: $.trim(String($('#docdate').val() || '')),
        cabang: $.trim(String($('#cabang').val() || '')),
        kdsupplier: $.trim(String($('#kdsupplier').val() || '')),
        nmsupplier: supplierName,
        alamatsupplier: $.trim(String($('#alamatsupplier').val() || '')),
        prkkas: $.trim(String($('#prkkas').val() || '')),
        nmprkkas: $.trim(String($('#nmprkkas').val() || '')),
        currcode: $.trim(String($('#currcode').val() || '')),
        kurs: pkoGridNum($('#kurs').val()),
        total: total,
        dpp: total,
        np: $.trim(String($('#pp').val() || '')),
        keterangan: $.trim(String($('#keterangan').val() || ''))
    };
}

/* Validasi minimum saat membuka baris editor. */
function pkoGridValidateHeaderBase() {
    if (pkoGridDocno() === '') {
        pkoGridAlert('Nomor bukti Pengeluaran Kas/Bank belum tersedia. Periksa prefix / infix / suffix.');
        return false;
    }

    if (pkoGridHeaderVal('#docdate') === '') {
        pkoGridAlert('Tanggal dokumen wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (pkoGridHeaderVal('#cabang') === '') {
        pkoGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').select2('open');
        return false;
    }

    return true;
}

function pkoGridValidateHeader() {
    if (!pkoGridValidateHeaderBase()) {
        return false;
    }

    if (pkoGridHeaderVal('#kdsupplier') === '') {
        pkoGridAlert('Supplier wajib dipilih / terisi dari No. Bukti hutang.');
        $('#kdsupplier').select2('open');
        return false;
    }

    if (pkoGridHeaderVal('#prkkas') === '') {
        pkoGridAlert('Perkiraan Kas/Bank wajib dipilih terlebih dahulu.');
        $('#prkkas').select2('open');
        return false;
    }

    return true;
}

/* ------------------------------------------------------------------ */
/* SIMPAN BARIS                                                       */
/* ------------------------------------------------------------------ */
function pkoGridSaveRow($tr) {
    if (!pkoGridExists() || !$tr || !$tr.length || pkoGridState.saving) {
        return;
    }

    var idurut = $.trim(String($tr.attr('data-idurut') || ''));
    var uniqueid = $.trim(String($tr.attr('data-uniqueid') || ''));
    var isEdit = idurut !== '' || uniqueid !== '';

    var currentStatus = $.trim(String($('#status').val() || '')).toUpperCase();

    if (currentStatus && currentStatus !== 'E') {
        pkoGridAlert('Header tidak dapat diubah karena status bukan E.');
        return;
    }

    if (!pkoGridValidateHeader()) {
        return;
    }

    var $coa = $tr.find('.pko-coa');
    var idcoa = $.trim(String($coa.val() || ''));

    if (idcoa === '') {
        pkoGridAlert('Perkiraan detail wajib dipilih.');
        pkoGridOpenCoa($coa);
        return;
    }

    var coaData = ($coa.data('select2') ? $coa.select2('data') : null) || [];
    var nmcoa = $.trim(String((coaData[0] && coaData[0].nmcoa) || $tr.attr('data-nmcoa') || ''));

    if (nmcoa === '') {
        pkoGridAlert('Nama perkiraan tidak ditemukan. Pilih ulang perkiraan.');
        pkoGridOpenCoa($coa);
        return;
    }

    var nobukti = $.trim(String($tr.find('.pko-nobukti').val() || '')).toUpperCase();
    var remarks = $.trim(String($tr.find('.pko-remarks').val() || '')).toUpperCase();
    var costcenter = $.trim(String($tr.find('.pko-costcenter').val() || ''));
    var dk = pkoGridDk($tr.find('.pko-dk').val());
    var nilai = pkoGridNum($tr.find('.pko-nilai').val());

    if (remarks === '') {
        pkoGridAlert('Keterangan detail wajib diisi.');
        $tr.find('.pko-remarks').trigger('focus');
        return;
    }

    if (!(nilai > 0)) {
        pkoGridAlert('Nilai wajib diisi dan harus lebih besar dari 0.');
        $tr.find('.pko-nilai').trigger('focus');
        return;
    }

    var header = pkoGridHeaderPayload();

    pkoGridState.saving = true;
    $tr.addClass('pko-row-busy');

    $.ajax({
        url: HOST_URL + PKO_GRID.initHeader,
        type: 'POST',
        data: header,
        dataType: 'json',
        success: function (res) {
            if (!res || res.success !== true) {
                pkoGridState.saving = false;
                $tr.removeClass('pko-row-busy');
                pkoGridAlert((res && res.message) ? res.message : 'Header temporary gagal disimpan.');
                return;
            }

            if (res.data && res.data.idurut) {
                $('#idurut').val(res.data.idurut);
            }

            if (res.data && res.data.docno) {
                $('#docno').val(res.data.docno);
            }

            $('#status').val('E');

            var fd = new FormData();

            $.each(header, function (key, value) {
                fd.append(key, value);
            });

            fd.set('docno', header.docno);
            fd.append('docno_detail', header.docno);
            fd.append('idurut_detail', isEdit ? idurut : '');
            fd.append('uniqueid', isEdit ? uniqueid : '');
            fd.append('nobukti', nobukti);
            fd.append('perkiraan', idcoa);
            fd.append('idperkiraan', idcoa);
            fd.append('nmperkiraan', nmcoa);
            fd.append('namaperkiraan', nmcoa);
            fd.append('dk', dk);
            fd.append('costcenter', costcenter);
            fd.append('keterangan_dtl', remarks);
            fd.append('nilai', String(nilai));
            fd.append('nilai_ref', String(nilai * (header.kurs > 0 ? header.kurs : 1)));
            fd.append('jurnalref', 'YES');
            fd.append('mode', isEdit ? 'edit' : 'add');

            $.ajax({
                url: HOST_URL + PKO_GRID.save,
                type: 'POST',
                data: fd,
                dataType: 'json',
                processData: false,
                contentType: false,
                success: function (res2) {
                    pkoGridState.saving = false;
                    $tr.removeClass('pko-row-busy');

                    if (!res2 || res2.success !== true) {
                        pkoGridAlert((res2 && res2.message) ? res2.message : 'Gagal menyimpan detail.');
                        return;
                    }

                    pkoGridToast(res2.message || (isEdit ? 'Detail diperbarui.' : 'Detail disimpan.'));

                    pkoGridState.editing = false;

                    pkoGridReload(function () {
                        var $last = pkoGridBody().find('tr.pko-row-saved').last();

                        if ($last.length) {
                            $last.trigger('focus');
                        }
                    });
                },
                error: function (xhr) {
                    pkoGridState.saving = false;
                    $tr.removeClass('pko-row-busy');
                    console.error(xhr.responseText);
                    pkoGridAlert('Terjadi kesalahan server saat menyimpan detail.');
                }
            });
        },
        error: function (xhr) {
            pkoGridState.saving = false;
            $tr.removeClass('pko-row-busy');
            console.error(xhr.responseText);
            pkoGridAlert('Gagal menyiapkan header Pengeluaran Kas/Bank.');
        }
    });
}

/* ------------------------------------------------------------------ */
/* TOTAL ALOKASI & BALANCE (D - K)                                    */
/* ------------------------------------------------------------------ */
function pkoGridRefreshBalanceLocal() {
    var total;

    if (pkoGridState.loaded) {
        total = pkoGridCurrentTotalAlokasi();

        $('#totalalokasi').val(total.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }));
    } else {
        /* Sebelum grid selesai dimuat, jangan menimpa total dari server. */
        total = pkoGridNum($('#totalalokasi').val());
    }

    if (typeof window.pengeluaranKBRenderBalance === 'function') {
        window.pengeluaranKBRenderBalance();
    }

    return total;
}

/* Dipakai oleh finalPengeluaranKB(), modal lama, dan tombol Tarik. */
function refreshPengeluaranKBTotalAlokasi() {
    pkoGridRefreshBalanceLocal();

    return $.Deferred().resolve().promise();
}

/* Balance file (pengeluarankb_balance.js) memakai fungsi ini sebelum final. */
window.pengeluaranKBRefreshBalance = pkoGridRefreshBalanceLocal;

/* ------------------------------------------------------------------ */
/* TAMBAH / EDIT / BATAL / HAPUS                                      */
/* ------------------------------------------------------------------ */
function pkoGridFocusEditor($tr) {
    if (!$tr || !$tr.length) {
        return;
    }

    window.setTimeout(function () {
        var $target = $tr.find('.pko-nobukti');

        if ($target.length) {
            $target.trigger('focus');
        }
    }, 30);
}

function pkoGridAddDraft(focus) {
    if (!pkoGridExists()) {
        return;
    }

    if (!pkoGridState.loaded) {
        pkoGridLoadRows(function () {
            pkoGridApply();
            pkoGridAddDraft(focus);
        });
        return;
    }

    var $existing = pkoGridBody().children('tr.pko-row-draft').last();

    if ($existing.length && pkoGridState.editing === 'new') {
        if (focus) {
            pkoGridFocusEditor($existing);
        }

        return;
    }

    var currentStatus = $.trim(String($('#status').val() || '')).toUpperCase();

    if (currentStatus && currentStatus !== 'E') {
        pkoGridAlert('Header tidak dapat diubah karena status bukan E.');
        return;
    }

    if (!pkoGridValidateHeaderBase()) {
        return;
    }

    pkoGridState.editing = 'new';
    pkoGridState.search = '';
    $('#pengeluaranKBGridSearch').val('');
    pkoGridApply();

    var $draft = pkoGridBody().children('tr.pko-row-draft').last();

    if (focus) {
        pkoGridFocusEditor($draft);
    }
}

function pkoGridEditRow(uniqueid) {
    if (!pkoGridExists() || uniqueid === undefined || uniqueid === null || String(uniqueid).trim() === '') {
        return;
    }

    var row = null;

    $.each(pkoGridState.rows || [], function (i, r) {
        if (String(r.uniqueid) === String(uniqueid)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    pkoGridState.search = '';
    $('#pengeluaranKBGridSearch').val('');
    pkoGridState.editing = String(row.uniqueid);
    pkoGridApply();

    var $editor = pkoGridBody().children('tr.pko-row-draft').last();
    pkoGridFocusEditor($editor);
}

function pkoGridCancelEditor(silent) {
    pkoGridState.editing = false;
    pkoGridApply();

    if (!silent) {
        pkoGridToast('Input detail dibatalkan.', 'info');
    }
}

function pkoGridCheckedIds() {
    return pkoGridBody()
        .find('tr.pko-row-saved .row-check:checked')
        .map(function () { return $.trim(String($(this).val())); })
        .get()
        .filter(Boolean);
}

function pkoGridConfirmDelete(count, callback) {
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

function pkoGridDeleteRows(ids) {
    ids = (ids || []).map(function (v) { return $.trim(String(v)); }).filter(Boolean);

    if (!ids.length) {
        pkoGridAlert('Pilih baris detail yang akan dihapus.');
        return;
    }

    pkoGridConfirmDelete(ids.length, function () {
        $.ajax({
            url: HOST_URL + PKO_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: ids },
            success: function (res) {
                if (!res || res.status !== true) {
                    pkoGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail.');
                    return;
                }

                pkoGridToast('Detail dihapus.');
                pkoGridState.editing = false;
                pkoGridReload();
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                pkoGridAlert('Terjadi kesalahan server saat menghapus detail.');
            }
        });
    });
}

function pkoGridEditChecked() {
    var ids = pkoGridCheckedIds();

    if (ids.length !== 1) {
        pkoGridAlert('Pilih tepat satu detail untuk diedit.');
        return;
    }

    pkoGridEditRow(ids[0]);
}

/* ------------------------------------------------------------------ */
/* OVERRIDE FUNGSI MODAL LAMA -> GRID INLINE                          */
/* ------------------------------------------------------------------ */
function addDetailPengeluaranKB() {
    pkoGridAddDraft(true);
}

function editSelectedPengeluaranKBDetail() {
    pkoGridEditChecked();
}

/* Shortcut Ctrl+Shift+E pada view memanggil btnUpdateDetail(). */
function btnUpdateDetail(id) {
    if (id !== undefined && id !== null && String(id).trim() !== '') {
        pkoGridEditRow(id);
        return;
    }

    pkoGridEditChecked();
}

function deleteSelectedTterimaDetail() {
    pkoGridDeleteRows(pkoGridCheckedIds());
}

function reload_table_pengeluarankb_dtl() {
    return pkoGridReload();
}

function getCheckedDetailIds() {
    return pkoGridCheckedIds();
}

function getSelectedPengeluaranKBDetailIds() {
    return pkoGridCheckedIds();
}

function getSelectedTterimaDetailIds() {
    return pkoGridCheckedIds();
}

function updateDetailActionButtons() {
    var count = pkoGridCheckedIds().length;

    $('#btnEditDetail').prop('disabled', count !== 1);
    $('#btnDeleteDetail').prop('disabled', count === 0);
}

function syncPengeluaranKBDetailActionButtons() {
    var count = pkoGridCheckedIds().length;

    $('#btnEditDetail').prop('disabled', count !== 1);
    $('#btnDeleteDetail').prop('disabled', count === 0);

    var $checks = pkoGridBody().find('tr.pko-row-saved .row-check');
    var checked = $checks.filter(':checked').length;

    $('#checkAll')
        .prop('checked', $checks.length > 0 && checked === $checks.length)
        .prop('indeterminate', checked > 0 && checked < $checks.length);
}

/* ------------------------------------------------------------------ */
/* TARIK LPB / HUTANG SUPPLIER (header dipastikan tersimpan dulu)     */
/* ------------------------------------------------------------------ */
function btnTarikPengeluaranKB() {
    if (!pkoGridExists()) {
        return;
    }

    if (pkoGridBody().children('tr.pko-row-draft').length) {
        pkoGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum menarik data.');
        return;
    }

    if (!pkoGridValidateHeader()) {
        return;
    }

    var header = pkoGridHeaderPayload();

    Swal.fire({
        title: 'Tarik Penerimaan & Hutang?',
        text: 'Data penerimaan (LPB) dan daftar hutang supplier, termasuk saldo awal (OPENING AP).',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tarik',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        Swal.fire({
            title: 'Memproses...',
            text: 'Menyiapkan header & mengambil data penerimaan/hutang.',
            allowOutsideClick: false,
            didOpen: function () { Swal.showLoading(); }
        });

        $.ajax({
            url: HOST_URL + PKO_GRID.initHeader,
            type: 'POST',
            data: header,
            dataType: 'json',
            success: function (res) {
                if (!res || res.success !== true) {
                    Swal.close();
                    pkoGridAlert((res && res.message) ? res.message : 'Header temporary gagal disiapkan.');
                    return;
                }

                if (res.data && res.data.idurut) {
                    $('#idurut').val(res.data.idurut);
                }

                if (res.data && res.data.docno) {
                    $('#docno').val(res.data.docno);
                }

                $('#status').val('E');

                $.ajax({
                    url: HOST_URL + PKO_GRID.tarik,
                    type: 'POST',
                    dataType: 'json',
                    data: $.extend({}, header, {
                        docno: header.docno,
                        kdsupplier: header.kdsupplier,
                        inputby: $('#inputby').val() || ''
                    }),
                    success: function (response) {
                        Swal.close();

                        if (!response || response.status !== true) {
                            Swal.fire({
                                icon: 'info',
                                title: 'Informasi',
                                text: (response && response.message) ? response.message : 'Data penerimaan tidak dapat ditarik.',
                                confirmButtonText: 'OK'
                            });
                            return;
                        }

                        if (!response.data || response.data.length === 0) {
                            Swal.fire({
                                icon: 'info',
                                title: 'Data Tidak Ditemukan',
                                text: response.message || 'Tidak ada data penerimaan yang dapat ditarik.',
                                confirmButtonText: 'OK'
                            });
                            return;
                        }

                        if (response.perlu_coa && response.perlu_coa.length > 0) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Sebagian Dokumen Dilewati',
                                text: 'Dokumen berikut belum dapat ditarik: '
                                    + response.perlu_coa.join(', ')
                                    + '. Lengkapi COA hutang melalui import saldo awal / input manual.',
                                confirmButtonText: 'OK'
                            });
                        } else {
                            pkoGridToast(response.message || 'Data penerimaan berhasil ditarik.');
                        }

                        pkoGridReload();
                    },
                    error: function (xhr) {
                        Swal.close();
                        console.error(xhr.responseText);
                        pkoGridAlert('Terjadi kesalahan saat mengambil penerimaan.');
                    }
                });
            },
            error: function (xhr) {
                Swal.close();
                console.error(xhr.responseText);
                pkoGridAlert('Gagal menyiapkan header Pengeluaran Kas/Bank.');
            }
        });
    });
}

/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
$(function () {
    if (!pkoGridExists()) {
        return;
    }

    /* Ganti handler #total milik pengeluarankb_balance.js (yang membaca
       DataTable lama) dengan perhitungan dari grid inline. */
    $(document)
        .off('input.pengeluaranKBBalance change.pengeluaranKBBalance', '#total')
        .on('input.pengeluaranKBBalance change.pengeluaranKBBalance', '#total', function () {
            pkoGridRefreshBalanceLocal();
        });

    /* search */
    $('#pengeluaranKBGridSearch')
        .off('input.pkogrid').on('input.pkogrid', function () {
            pkoGridState.editing = false;
            pkoGridState.search = $(this).val();
            pkoGridApply();
        })
        .off('keydown.pkogrid').on('keydown.pkogrid', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

    /* check all */
    $('#pengeluaranKBGrid thead').off('change.pkogrid', '#checkAll').on('change.pkogrid', '#checkAll', function () {
        pkoGridBody().find('.row-check').prop('checked', this.checked);
        pkoGridTotals();
    });

    /* baris tersimpan */
    pkoGridBody()
        .off('.pkogridbody')
        .on('change.pkogridbody', '.row-check', function () {
            pkoGridTotals();
        })
        .on('click.pkogridbody', 'tr.pko-row-saved', function (e) {
            if ($(e.target).closest('input, button, a, .row-check').length) {
                return;
            }

            var $cb = $(this).find('.row-check');

            if (!$cb.length) {
                return;
            }

            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        })
        .on('dblclick.pkogridbody', 'tr.pko-row-saved', function (e) {
            if ($(e.target).closest('input, button, a').length) {
                return;
            }

            pkoGridEditRow($(this).attr('data-uniqueid'));
        })
        .on('click.pkogridbody', '.pko-btn-edit', function (e) {
            e.preventDefault();
            pkoGridEditRow($(this).closest('tr').attr('data-uniqueid'));
        })
        .on('click.pkogridbody', '.pko-btn-delete', function (e) {
            e.preventDefault();
            pkoGridDeleteRows([$(this).closest('tr').attr('data-uniqueid')]);
        })
        .on('click.pkogridbody', 'tr.pko-empty-row', function () {
            pkoGridAddDraft(true);
        });

    /* shortcut: Ctrl+Q / Alt+N = tambah, Ctrl+E = simpan/edit, Ctrl+D = hapus */
    $(document).off('keydown.pkogridshortcut').on('keydown.pkogridshortcut', function (e) {
        if (!pkoGridExists() || pkoGridBlocked()) {
            return;
        }

        var key = (e.key || '').toLowerCase();

        if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
            e.preventDefault();
            pkoGridAddDraft(true);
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
            pkoGridAddDraft(true);
            return;
        }

        if (key === 'e') {
            var $editor = pkoGridBody().children('tr.pko-row-draft').last();

            if ($editor.length) {
                pkoGridSaveRow($editor);
                return;
            }

            pkoGridEditChecked();
            return;
        }

        pkoGridDeleteRows(pkoGridCheckedIds());
    });

    /* ESC = batalkan baris editor */
    if (!window.pkoGridEscBound) {
        window.pkoGridEscBound = true;

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' || !pkoGridExists()) {
                return;
            }

            if ($('.modal.show').length || $('.swal2-container').length) {
                return;
            }

            var $target = $(e.target);
            var fromGrid = $target.closest('#pengeluaranKBGrid').length > 0 ||
                $('#pengeluaranKBGrid .select2-container--open').length > 0;

            if (!fromGrid) {
                return;
            }

            var $editor = pkoGridBody().children('tr.pko-row-draft').last();

            if (!$editor.length) {
                return;
            }

            e.preventDefault();
            pkoGridCancelEditor(true);
        }, true);
    }

    /* muat data awal */
    pkoGridLoadRows(function () {
        pkoGridApply();
        pkoGridRefreshBalanceLocal();
    });

    /* Guard tombol final: jangan finalisasi bila masih ada baris editor. */
    var btnSimpanEl = document.getElementById('btnSimpan');

    if (btnSimpanEl && !btnSimpanEl.dataset.pkoGuard) {
        btnSimpanEl.dataset.pkoGuard = '1';

        btnSimpanEl.addEventListener('click', function (e) {
            if ($('.swal2-container').length) {
                return;
            }

            var $editor = pkoGridBody().children('tr.pko-row-draft').last();

            if ($editor.length) {
                e.preventDefault();
                e.stopPropagation();
                pkoGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum Simpan Final.');
            }
        }, true);
    }

    /* header draft dimuat asynchronous oleh documentReadable() */
    window.setTimeout(function () {
        pkoGridRefreshBalanceLocal();
    }, 800);
});


