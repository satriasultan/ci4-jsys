/* =========================================================================
 * LPB (I.P.A.2) - GRID INPUT INLINE (HALAMAN ADD / UPDATE)
 * -------------------------------------------------------------------------
 * Mengganti DataTables + modal #modalDetailVoidPP / #modalUpdateVoidPP.
 *
 * Perbedaan mendasar dengan PP:
 *  - Baris TIDAK diinput per item. User memilih No. PP, server menarik semua
 *    item sisa dari PP tersebut ke sc_tmp.voidpp_dtl.
 *  - Yang bisa diedit pada baris tersimpan hanya Qty (validasi sisa oleh server).
 *
 * Endpoint (tidak ada perubahan database):
 *  - POST purchase/trans/list_tmp_lpb_dtl_grid
 *  - POST purchase/trans/saveLPBDetail      (mode add: docnopo; mode edit: idurut+uniqueid+qty)
 *  - POST purchase/trans/delete_lpb_detail  (ids = idurut[])
 *  - POST api/globalmodule/list_po
 *  - POST api/globalmodule/list_batch_item  (pilihan batch per item baris)
 *  - POST api/globalmodule/add_newbatch     (popup #modalNewSpec -> simpan batch baru)
 * ========================================================================= */

var LPB_GRID = {
    rows: 'purchase/trans/list_tmp_lpb_dtl_grid',
    save: 'purchase/trans/saveLPBDetail',
    del: 'purchase/trans/delete_lpb_detail',
    move: 'purchase/trans/moveLPBDetailOrder'
};

var lpbGridState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' },
    editing: false,
    saving: false,
    loaded: false
};

var lpbGridLastKey = '';

/* ------------------------------------------------------------------ */
/* HELPER                                                             */
/* ------------------------------------------------------------------ */
function lpbGridExists() {
    return $('#lpbGrid').length > 0;
}

function lpbGridBody() {
    return $('#lpbGridBody');
}

function lpbGridEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
}

function lpbGridNum(value) {
    if (typeof convertToDbNumber === 'function') {
        return Number(convertToDbNumber(value)) || 0;
    }

    return Number(String(value === null || value === undefined ? '' : value).replace(/,/g, '')) || 0;
}

function lpbGridDec(value, dec) {
    var n = lpbGridNum(value);
    var d = (dec === null || dec === undefined) ? 4 : dec;

    return n.toLocaleString('en-US', {
        minimumFractionDigits: d,
        maximumFractionDigits: d
    });
}

/* Tampilan angka pada VIEW grid : pemisah ribuan "," dan desimal ".",
   minimal 2 digit desimal (".00") supaya rapi seperti format uang,
   maksimal 4 digit agar presisi numeric(18,4) tetap terlihat. */
function lpbGridView(value) {
    if (typeof lpbFormatView === 'function') {
        return lpbFormatView(value);
    }

    return lpbGridNum(value).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 4
    });
}

function lpbGridFormatNumberInput(el, dec) {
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

function lpbGridNormalizeNumberInput(el, dec) {
    if (!el) {
        return;
    }

    var raw = $.trim(String(el.value === null || el.value === undefined ? '' : el.value));

    if (raw === '') {
        return;
    }

    var d = (dec === null || dec === undefined) ? 4 : dec;

    /* d >= 2 : tampilkan minimal 2 desimal (".00"), maksimal 4 -> presisi aman.
       d <  2 : tetap seperti sebelumnya (bilangan bulat). */
    el.value = (d >= 2) ? lpbGridView(raw) : lpbGridDec(raw, d);
    lpbGridFormatNumberInput(el, dec);
}

function lpbGridToast(message, icon) {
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

function lpbGridAlert(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Peringatan',
        text: message
    });
}

/* =========================================================
 * VALIDASI PERIODE SIMPAN FINAL LPB
 * - Docdate wajib berada pada bulan yang sama dengan periode
 *   login (session logindate) yang dikirim view lewat data-*.
 * - Periode login yang sudah TUTUP tidak boleh disimpan.
 * Dipakai guard submit #formPO (Simpan Final Data).
 * ========================================================= */
function lpbGridPeriodeInfo() {
    var $el = $('#docdate');

    return {
        loginDate: $.trim(String($el.attr('data-login-date') || '')),
        loginPeriod: $.trim(String($el.attr('data-login-period') || '')),
        start: $.trim(String($el.attr('data-login-start') || '')),
        end: $.trim(String($el.attr('data-login-end') || '')),
        tutup: $.trim(String($el.attr('data-periode-tutup') || '0')) === '1',
        keterangan: $.trim(String($el.attr('data-periode-keterangan') || ''))
    };
}

function lpbGridPeriodeMessage() {
    var info = lpbGridPeriodeInfo();
    var docdate = $.trim(String($('#docdate').val() || ''));

    if (docdate === '') {
        return 'Tanggal dokumen wajib diisi sebelum Simpan Final.';
    }

    var d = moment(docdate, ['DD-MM-YYYY', 'D-M-YYYY', 'YYYY-MM-DD'], true);

    if (!d.isValid()) {
        return 'Format tanggal dokumen harus DD-MM-YYYY (contoh: ' + (info.loginDate || '17-12-2026') + ').';
    }

    if (info.loginPeriod !== '' && d.format('MM-YYYY') !== info.loginPeriod) {
        return 'Tanggal dokumen (' + d.format('DD-MM-YYYY') + ') tidak sama dengan periode login ('
            + info.loginPeriod + '). Ubah tanggal ke bulan periode login terlebih dahulu.';
    }

    if (info.tutup) {
        return 'Periode ' + (info.loginPeriod || d.format('MM-YYYY')) + ' sudah TUTUP'
            + (info.keterangan !== '' ? ' (' + info.keterangan + ')' : '')
            + '. Simpan Final tidak dapat dilakukan pada periode yang sudah ditutup.';
    }

    return '';
}


function lpbGridDocno() {
    var prefix = $.trim($('#prefix').val() || '').toUpperCase();
    var infix = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '').toUpperCase();

    /* Legacy saveLPBDetail menyusun docno dari prefix/infix/suffix
       (suffix bisa berubah setelah loadNextSuffixVoidPP). */
    if (prefix !== '' && infix !== '' && suffix !== '') {
        return prefix + '/' + infix + '/' + suffix;
    }

    return $.trim($('#docno').val() || '');
}

function lpbGridDropdownParent() {
    var $parent = $('.corp-form-container').first();

    return $parent.length ? $parent : $(document.body);
}

/* ------------------------------------------------------------------ */
/* POSISI DROPDOWN SELECT2 GRID                                        */
/* dropdownParent (.corp-form-container) membuat posisi dropdown        */
/* meleset dari kolomnya ketika #lpbGrid (min-width 1400px) di-scroll   */
/* di dalam .lpb-detail-scroll. Jadi setiap dropdown dibuka, posisinya  */
/* dihitung ulang dari rect field-nya sendiri supaya tepat di bawah     */
/* kolom Batch / Gudang / No. PP.                                       */
/* ------------------------------------------------------------------ */
function lpbGridAlignDropdown($select) {
    var inst = $select && $select.data ? $select.data('select2') : null;

    if (!inst || !inst.$container || !inst.$dropdownContainer) {
        return;
    }

    var field = inst.$container[0];
    var $dd = inst.$dropdownContainer;
    var dd = $dd[0];

    if (!field || !dd || !$dd.is(':visible')) {
        return;
    }

    /* elemen acuan posisi absolute dropdown (bisa beda dengan dropdownParent) */
    var ref = dd.offsetParent || document.body;
    var $ref = $(ref);
    var refRect = ref.getBoundingClientRect();
    var fieldRect = field.getBoundingClientRect();

    var left = fieldRect.left - refRect.left
        - (parseFloat($ref.css('border-left-width')) || 0)
        + (ref.scrollLeft || 0);

    var top = fieldRect.top - refRect.top
        - (parseFloat($ref.css('border-top-width')) || 0)
        + (ref.scrollTop || 0);

    if (inst.$dropdown && inst.$dropdown.hasClass('select2-dropdown--above')) {
        top -= $dd.outerHeight(false) || 0;
    } else {
        top += fieldRect.height;
    }

    $dd.addClass('lpb-grid-dropdown').css({
        left: Math.round(left) + 'px',
        top: Math.round(top) + 'px'
    });

    if ($select.data('lpgddclass')) {
        $dd.addClass($select.data('lpgddclass'));
    }
}

function lpbGridBindDropdownAlign($select, extraClass) {
    $select.off('.lpgddalign');
    $select.data('lpgddclass', extraClass || '');

    $select.on('select2:open.lpgddalign', function () {
        lpbGridAlignDropdown($select);

        window.setTimeout(function () { lpbGridAlignDropdown($select); }, 0);
        window.setTimeout(function () { lpbGridAlignDropdown($select); }, 150);
    });
}

/* dropdown tetap rapat saat halaman / grid di-scroll selama masih terbuka */
function lpbGridAlignOpenDropdownsNow() {
    $('#lpbGrid select.select2-hidden-accessible').each(function () {
        var $select = $(this);
        var inst = $select.data('select2');

        if (inst && typeof inst.isOpen === 'function' && inst.isOpen()) {
            lpbGridAlignDropdown($select);
        }
    });
}

function lpbGridAlignOpenDropdowns() {
    if (!$('#lpbGrid .select2-container--open').length) {
        return;
    }

    lpbGridAlignOpenDropdownsNow();

    /* Select2 punya handler scroll/resize sendiri (_positionDropdown pada
       dropdownParent) yang bisa menimpa posisi; jalankan sekali lagi
       setelah handler Select2 selesai. */
    window.setTimeout(lpbGridAlignOpenDropdownsNow, 0);
}

if (!window.lpbGridDropdownAlignBound) {
    window.lpbGridDropdownAlignBound = true;

    /* capture: ikut menangkap scroll dari .lpb-detail-scroll (event tidak bubble) */
    document.addEventListener('scroll', lpbGridAlignOpenDropdowns, true);
    window.addEventListener('resize', lpbGridAlignOpenDropdowns);
}

function lpbGridHeader(field) {
    return $.trim($(field).val() || '');
}

/* ------------------------------------------------------------------ */
/* AUTOFILL CABANG / JOB (sama dengan Add PP)                          */
/* ------------------------------------------------------------------ */
function lpbGridNormalizeBranchKey(name) {
    return (name || '').toString().toUpperCase().replace(/[^A-Z0-9]/g, '');
}

function lpbGridCanonicalBranchKey(name) {
    var key = lpbGridNormalizeBranchKey(name);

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

function lpbGridFindBranchByName(keyword, callback) {
    keyword = (keyword || '').toString().trim();

    if (keyword === '') {
        callback(null);
        return;
    }

    function pick(items) {
        var expected = lpbGridCanonicalBranchKey(keyword);

        for (var i = 0; i < items.length; i++) {
            var name = items[i].nmbranch || items[i].text || '';

            if (lpbGridCanonicalBranchKey(name) === expected) {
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

function lpbGridFindBranch(branchId, branchName, callback) {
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

            lpbGridFindBranchByName(branchName, callback);
        }).fail(function () {
            lpbGridFindBranchByName(branchName, callback);
        });

        return;
    }

    lpbGridFindBranchByName(branchName, callback);
}

/**
 * Kode cabang untuk parameter `_paramglobal_` pada api/globalmodule/list_po.
 * Legacy memakai variabel global defaultInitialPO yang diisi saat Cabang berubah.
 */
function lpbGridApplyInitialBranch(item, canChoose, fireChange) {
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

function lpbGridInitBranchAutofill() {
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

    lpbGridFindBranch(initialBranchId, initialBranchName, function (item) {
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
        lpbGridApplyInitialBranch(item, !lockBranch, !hasDraftDoc);
    });

    /* form final dikirim native: field disabled tidak ikut ter-POST */
    $(document).off('submit.vppbranch', '#formPO').on('submit.vppbranch', '#formPO', function () {
        if ($('#cabang').prop('disabled')) {
            $('#cabang').prop('disabled', false);
        }

        /* Mata Uang, Payment Type, PO Lokal / Import & Pajak dikunci
           (readonly) di header -> aktifkan sesaat saat submit agar
           nilainya tetap ikut ter-POST pada Simpan Final. */
        $('#currcode, #paymenttype, #polokal, #idtax').each(function () {
            if ($(this).prop('disabled')) {
                $(this).prop('disabled', false);
            }
        });
    });
}

function lpbGridPpCode() {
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

function lpbGridSupCode() {
    var code = (typeof defaultInitialSupPO !== 'undefined' && defaultInitialSupPO !== null)
        ? $.trim(String(defaultInitialSupPO))
        : '';

    if (code === '') {
        code = $.trim(String($('#kdsupplier').val() || ''));
    }

    return code;
}

function lpbGridIsEditing() {
    return $.trim(String(lpbGridState.editing === false ? '' : (lpbGridState.editing || ''))) !== '';
}

/* ------------------------------------------------------------------ */
/* LOAD BARIS                                                         */
/* ------------------------------------------------------------------ */
function lpbGridLoadRows(after) {
    if (!lpbGridExists()) {
        return $.Deferred().resolve().promise();
    }

    var dfd = $.Deferred();

    $.ajax({
        url: HOST_URL + LPB_GRID.rows,
        type: 'POST',
        dataType: 'json',
        success: function (res) {
            lpbGridState.rows = (res && res.items) ? res.items : [];
            lpbGridState.loaded = true;

            if (typeof after === 'function') {
                after();
            }

            dfd.resolve();
        },
        error: function () {
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail LPB tidak dapat dimuat.'
            });

            dfd.reject();
        }
    });

    return dfd.promise();
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function lpbGridDateDisplay(v) {
    if (!v) {
        return '';
    }

    var m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})/);

    return m ? (m[3] + '-' + m[2] + '-' + m[1]) : String(v);
}

function lpbGridEmptyRow() {
    return '' +
        '<tr class="lpb-empty-row"><td colspan="12" tabindex="0">' +
        '   <i class="fa fa-inbox"></i> Belum ada data detail. ' +
        '   Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>), lalu pilih <b>No. PO</b> untuk menarik item.' +
        '</td></tr>';
}

function lpbGridSavedRow(row) {
    var idurut = lpbGridEsc(row.idurut);
    var qty = lpbGridNum(row.qty);

    return '' +
        '<tr class="lpb-row-saved" tabindex="0" data-idurut="' + idurut + '">' +
        '  <td class="lpb-col-no"><input type="checkbox" class="row-check" value="' + idurut + '"></td>' +
        '  <td title="' + lpbGridEsc(row.docnopo) + '">' + lpbGridEsc($.trim(row.docnopo || '')) + '</td>' +
        '  <td title="' + lpbGridEsc(row.idbarang) + '">' + lpbGridEsc($.trim(row.idbarang || '')) + '</td>' +
        '  <td class="lpb-col-nama" title="' + lpbGridEsc(row.nmbarang) + '"><span class="lpb-readonly-text">' + lpbGridEsc($.trim(row.nmbarang || '')) + '</span></td>' +
        '  <td>' + lpbGridEsc($.trim(row.capexno || '')) + '</td>' +
        '  <td title="' + lpbGridEsc(row.idgudang) + '">' + lpbGridEsc($.trim(row.idgudang || '')) + '</td>' +
        '  <td title="' + lpbGridEsc(row.batch) + '">' + lpbGridEsc($.trim(row.batch || '')) + '</td>' +
        '  <td class="text-center">' + lpbGridEsc($.trim(row.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="lpb-readonly-number">' + lpbGridView(qty) + '</span></td>' +
        '  <td class="lpb-col-desc" title="' + lpbGridEsc(row.descriptionpo) + '"><span class="lpb-readonly-text">' + lpbGridEsc($.trim(row.descriptionpo || '')) + '</span></td>' +
        '  <td class="lpb-col-desc" title="' + lpbGridEsc(row.descriptionpp) + '"><span class="lpb-readonly-text">' + lpbGridEsc($.trim(row.descriptionpp || '')) + '</span></td>' +
        '  <td class="lpb-col-aksi">' +
        '      <button type="button" class="lpb-btn lpb-btn-edit" data-act="edit" title="Edit Detail (Ctrl + E)">' +
        '          <i class="fa fa-pencil"></i></button>' +
        '  </td>' +
        '</tr>';
}

function lpbGridSortIndicator() {
    $('#lpbGrid thead th.lpb-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('lpb-sort-asc lpb-sort-desc');

        if ($th.data('key') === lpbGridState.sort.key) {
            $th.addClass(lpbGridState.sort.dir === 'asc' ? 'lpb-sort-asc' : 'lpb-sort-desc');
        }
    });
}

function lpbGridVisibleRows() {
    var rows = (lpbGridState.rows || []).slice();
    var term = $.trim(String(lpbGridState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopo, r.idbarang, r.nmbarang, r.capexno, r.idgudang,
                    r.batch, r.etdnotes, r.unit, r.descriptionpo, r.descriptionpp]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = lpbGridState.sort.key;

    if (key) {
        var dir = (lpbGridState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty' || key === 'harga' || key === 'nilai' || key === 'nilaikonversi') {
                return (lpbGridNum(a[key]) - lpbGridNum(b[key])) * dir;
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

function lpbGridRefreshSummary() {
    var docno = lpbGridDocno();

    if (docno === '') {
        return;
    }

    $.ajax({
        url: HOST_URL + 'purchase/trans/showing_lpbtemp',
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
                if (typeof setLpbViewValue === 'function') {
                    setLpbViewValue(selector, value);
                } else {
                    $(selector).val(lpbGridView(value));
                }
            };

            setMoney('#dpp', it.dpp);
            setMoney('#jumlahpajak', it.jumlahpajak);
            setMoney('#total', it.total);
        }
    });
}

function lpbGridTotals() {
    var qty = 0;

    $.each(lpbGridState.rows || [], function (i, r) {
        qty += lpbGridNum(r.qty);
    });

    $('#totalQty').text(lpbGridView(qty));
    $('#lpbDetailTotalRow').text((lpbGridState.rows || []).length);
    $('#lpbDetailTotalRowFooter').text((lpbGridState.rows || []).length);

    var checked = lpbGridBody().find('.row-check:checked').length;
    var total = lpbGridBody().find('.row-check').length;

    $('#checkAll')
        .prop('checked', total > 0 && total === checked)
        .prop('indeterminate', checked > 0 && checked < total);

    $('#btnLPBDetailDelete').prop('disabled', checked === 0);
}

function lpbGridApply() {
    if (!lpbGridExists()) {
        return;
    }

    var $body = lpbGridBody();
    var $draft = $body.children('tr.lpb-row-draft').last();
    var editId = $.trim(String(lpbGridState.editing === false ? '' : (lpbGridState.editing || '')));

    var editRow = null;

    if (editId !== '') {
        $.each(lpbGridState.rows || [], function (i, r) {
            if (String(r.idurut) === editId) {
                editRow = r;
                return false;
            }
        });

        if (!editRow) {
            lpbGridState.editing = false;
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
            $editor = lpbGridEditorRow(editRow);
            initEditor = true;
        }
    } else if ($draft.length) {
        $editor = $draft.detach();
    }

    $body.empty();

    var placed = false;

    $.each(lpbGridVisibleRows(), function (i, row) {
        if (editId !== '' && String(row.idurut) === editId) {
            $body.append($editor);
            placed = true;
            return;
        }

        $body.append(lpbGridSavedRow(row));
    });

    if ($editor && $editor.length && !placed) {
        $body.append($editor);
    }

    if (!$body.children('tr').length) {
        $body.append(lpbGridEmptyRow());
    }

    if (initEditor && $editor && $editor.length) {
        lpbGridInitEditorRow($editor, editRow);
    }

    lpbGridSortIndicator();
    lpbGridTotals();
    $('#lpbGrid').toggleClass('lpb-grid-editing', lpbGridIsEditing());
}


/* ------------------------------------------------------------------ */
/* BARIS EDITOR                                                       */
/* ------------------------------------------------------------------ */
function lpbGridEditorRow(data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    var $tr = $('<tr class="lpb-row-draft"></tr>')
        .attr('data-idurut', data.idurut || '')
        .attr('data-uniqueid', $.trim(data.uniqueid || ''))
        .attr('data-uniqueidpo', $.trim(data.uniqueidpo || ''))
        .attr('data-idprincipal', $.trim(data.idprincipal || ''))
        .attr('data-kurs', lpbGridNum(data.kurs))
        .attr('data-idtax', $.trim(data.idtax || ''))
        .attr('data-currcode', $.trim(data.currcode || ''))
        /* Harga / ETD / ETD Notes tidak ditampilkan di grid, tetapi nilainya
           tetap dibawa (data-*) agar payload simpan tidak berubah. */
        .attr('data-harga', lpbGridNum(data.harga))
        .attr('data-etd', lpbGridDateDisplay(data.etd))
        .attr('data-etdnotes', $.trim(String(data.etdnotes || '')))
        .attr('data-mode', isEdit ? 'edit' : 'new')
        .toggleClass('lpb-row-edit', isEdit);

    /* 1. penanda mode */
    $tr.append($('<td class="lpb-col-no"></td>').html(isEdit
        ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
        : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

    /* 2. PO */
    var $poCell = $('<td class="lpb-cell lpb-cell-po"></td>');

    if (isEdit) {
        $poCell.append($('<input type="text" class="lpb-cell-input" data-field="docnopo" readonly tabindex="-1">')
            .val($.trim(data.docnopo || '')));
    } else {
        $poCell.append($('<select class="lpb-pp lpb-input" data-field="docnopo" style="width:100%"></select>'));
    }

    $tr.append($poCell);

    /* 3. ID barang */
    $tr.append($('<td class="lpb-cell"></td>').append(
        $('<input type="text" class="lpb-cell-input" data-field="idbarang" readonly tabindex="-1">')
            .val($.trim(data.idbarang || ''))
    ));

    /* 4. nama barang */
    $tr.append($('<td class="lpb-cell"></td>').append(
        $('<input type="text" class="lpb-cell-input" data-field="nmbarang" readonly tabindex="-1">')
            .val($.trim(data.nmbarang || ''))
    ));

    /* 5. capex (readonly) */
    $tr.append($('<td class="lpb-cell"></td>').append(
        $('<input type="text" class="lpb-cell-input" data-field="capexno" readonly tabindex="-1">')
            .val($.trim(data.capexno || ''))
    ));

    /* 6. gudang */
    var $gudangCell = $('<td class="lpb-cell"></td>');

    if (isEdit) {
        $gudangCell.append($('<select class="lpb-gudang lpb-input" data-field="idgudang" style="width:100%"></select>'));
    } else {
        $gudangCell.append($('<input type="text" class="lpb-cell-input" data-field="idgudang" readonly tabindex="-1">')
            .val($.trim(data.idgudang || '')));
    }

    $tr.append($gudangCell);

    /* 7. batch */
    var $batchCell = $('<td class="lpb-cell"></td>');

    if (isEdit) {
        var $batchWrap = $('<div class="lpb-batch-wrap"></div>');

        $batchWrap.append('<select class="lpb-batch lpb-input" data-field="batch" style="width:100%"></select>');
        $batchWrap.append('<button type="button" class="lpb-btn lpb-btn-newbatch" data-act="newbatch" title="Batch Baru"><i class="fa fa-plus"></i></button>');
        $batchCell.append($batchWrap);
    } else {
        $batchCell.append($('<input type="text" class="lpb-cell-input" data-field="batch" readonly tabindex="-1">')
            .val($.trim(data.batch || '')));
    }

    $tr.append($batchCell);

    /* 8. satuan (readonly) */
    $tr.append($('<td class="lpb-cell"></td>').append(
        $('<input type="text" class="lpb-cell-input text-center" data-field="unit" readonly tabindex="-1">')
            .val($.trim(data.unit || ''))
    ));

    /* 9. qty */
    if (isEdit) {
        $tr.append($('<td class="lpb-cell"></td>').append(
            $('<input type="text" class="lpb-cell-input text-end lpb-num lpb-input" data-field="qty" data-dec="4" placeholder="0.00">')
                .val(lpbGridView(data.qty))
        ));
    } else {
        $tr.append($('<td class="lpb-cell"></td>').append(
            $('<input type="text" class="lpb-cell-input text-end" data-field="qty" readonly tabindex="-1" placeholder="0.00">')
        ));
    }

    /* 10. keterangan PO */
    $tr.append($('<td class="lpb-cell"></td>').append(
        isEdit
            ? $('<textarea class="lpb-cell-input lpb-input lpb-autogrow" data-field="descriptionpo" rows="3" style="text-transform:uppercase"></textarea>').val($.trim(data.descriptionpo || ''))
            : $('<textarea class="lpb-cell-input lpb-autogrow" data-field="descriptionpo" rows="3" readonly tabindex="-1"></textarea>')
    ));

    /* 11. keterangan PP (readonly) */
    $tr.append($('<td class="lpb-cell"></td>').append(
        $('<textarea class="lpb-cell-input lpb-autogrow" data-field="descriptionpp" rows="3" readonly tabindex="-1"></textarea>')
            .val($.trim(data.descriptionpp || ''))
    ));

    /* 12. aksi */
    var $act = $('<td class="lpb-col-aksi"></td>');

    $act.append('<button type="button" class="lpb-btn lpb-btn-save" data-act="save" title="Simpan (Ctrl + E / Enter / Tab di kolom terakhir)">' +
        '<i class="fa fa-check"></i></button>');
    $act.append('<button type="button" class="lpb-btn lpb-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
        '<i class="fa fa-times"></i></button>');

    $tr.append($act);

    return $tr;
}

/* INISIALISASI EDITOR                                                */
/* ------------------------------------------------------------------ */
/* Kolom enabled terakhir sebelum kolom Aksi (Tab = simpan). */
function lpbGridLastEnabled($tr) {
    return $tr.find('select.lpb-pp, select.lpb-gudang, select.lpb-batch, input.lpb-input, textarea.lpb-input').filter(function () {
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

function lpbGridIsLastEnabled($tr, el) {
    var $last = lpbGridLastEnabled($tr);

    return $last.length > 0 && $last[0] === el;
}

/* ------------------------------------------------------------------ */
/* AUTO-GROW TEXTAREA (Keterangan PO / PP)                            */
/* Agar seluruh isi keterangan terbaca tanpa scroll di dalam kotak.   */
/* ------------------------------------------------------------------ */
function lpbGridAutoGrowTextarea(el) {
    if (!el) {
        return;
    }

    /* reset tinggi dulu supaya pengukuran tidak terpengaruh tinggi sebelumnya */
    el.style.height = 'auto';

    var h = el.scrollHeight;

    /* +2px untuk border atas/bawah; min-height CSS (64px) jadi batas bawah */
    el.style.height = (h > 0 ? (h + 2) : 64) + 'px';
}

function lpbGridAutoGrowTextareas($scope) {
    $($scope).find('textarea.lpb-cell-input').each(function () {
        lpbGridAutoGrowTextarea(this);
    });
}

function lpbGridInitEditorRow($tr, data) {
    data = data || {};

    var isEdit = $.trim(String(data.idurut || '')) !== '';

    $tr.off('.vppgrid');

    /* textarea Keterangan PO / PP tumbuh mengikuti isi (tambah baris
       ke bawah otomatis) sehingga informasinya dapat dibaca semua */
    lpbGridAutoGrowTextareas($tr);

    $tr.off('input.vppgridta');
    $tr.on('input.vppgridta', 'textarea.lpb-cell-input', function () {
        lpbGridAutoGrowTextarea(this);
    });

    if (isEdit) {
        $tr.on('keydown.vppgrid', 'input.lpb-input, textarea.lpb-input', function (e) {
            if (e.key === 'Enter' && !$(this).is('textarea')) {
                e.preventDefault();
                lpbGridSaveRow($tr);
                return;
            }

            /* Tab di kolom enabled terakhir (sebelum Aksi) = simpan */
            if (e.key === 'Tab' && !e.shiftKey && lpbGridIsLastEnabled($tr, this)) {
                e.preventDefault();
                lpbGridSaveRow($tr);
            }
        });

        $tr.on('input.vppgrid', 'input.lpb-num', function () {
            lpbGridFormatNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        $tr.on('blur.vppgrid change.vppgrid', 'input.lpb-num', function () {
            lpbGridNormalizeNumberInput(this, parseInt($(this).attr('data-dec') || '4', 10));
        });

        lpbGridInitGudangSelect($tr, $.trim(data.idgudang || ''));
        lpbGridInitBatchSelect($tr, $.trim(data.batch || ''));
    } else {
        lpbGridInitPpSelect($tr);
    }

    /* Tab pada Select2 (No. PO) yang menjadi kolom enabled terakhir = simpan */
    $tr.on('keydown.vppgrid', '.select2-selection', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) {
            return;
        }

        var $select = $tr.find('select.lpb-pp');

        if (!$select.length || !lpbGridIsLastEnabled($tr, $select[0])) {
            return;
        }

        e.preventDefault();

        if ($.trim(String($select.val() || '')) === '') {
            $tr.find('[data-act="save"]').trigger('focus');
            return;
        }

        lpbGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="save"]', function () {
        lpbGridSaveRow($tr);
    });

    $tr.on('click.vppgrid', '[data-act="cancel"]', function () {
        lpbGridCancelEditor($tr);
    });

    $tr.on('click.vppgrid', '[data-act="newbatch"]', function (e) {
        e.preventDefault();
        lpbGridNewBatch($tr);
    });
}


/* ------------------------------------------------------------------ */
/* SELECT2: NO. PP                                                    */
/* ------------------------------------------------------------------ */
function lpbGridInitGudangSelect($tr, current) {
    var $sel = $tr.find('.lpb-gudang');

    if (!$sel.length) {
        return;
    }

    if ($sel.data('select2')) {
        $sel.select2('destroy');
    }

    $sel.empty();

    $sel.select2({
        placeholder: 'Pilih Gudang',
        allowClear: true,
        width: '100%',
        dropdownParent: lpbGridDropdownParent(),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_mlocation',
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
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function (data) {
                /* dropdown dirapatkan lagi setelah hasil tampil */
                window.setTimeout(function () { lpbGridAlignDropdown($sel); }, 0);

                return {
                    results: $.map(data.items || [], function (it) {
                        var id = $.trim(String(it.idlocation || it.id || ''));
                        var nm = $.trim(String(it.nmlocation || it.text || ''));

                        return { id: id, text: id + (nm !== '' ? ' - ' + nm : ''), nmlocation: nm };
                    })
                };
            },
            cache: true
        },
        escapeMarkup: function (m) { return m; }
    });

    lpbGridBindDropdownAlign($sel);

    if (current !== '') {
        $sel.append(new Option(current, current, true, true)).trigger('change.select2');
    }
}

function lpbGridInitBatchSelect($tr, current) {
    var $sel = $tr.find('.lpb-batch');

    if (!$sel.length) {
        return;
    }

    if ($sel.data('select2')) {
        $sel.select2('destroy');
    }

    $sel.empty();

    $sel.select2({
        placeholder: 'Pilih Batch',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        dropdownParent: lpbGridDropdownParent(),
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
                    /* ID barang baris ini (wajib: kalau kosong, API balikan list kosong) */
                    _parameterx_: $.trim(String($tr.find('[data-field="idbarang"]').val() || '')),
                    /* _var_ sengaja dikosongkan: kalau terisi, API menambah filter
                       "and trim(batch)='$var'?" sehingga daftar batch hanya berisi
                       batch yang sedang terpilih. */
                    _var_: '',
                    term: params.term
                };
            },
            processResults: function (data) {
                /* dropdown dirapatkan lagi setelah hasil tampil */
                window.setTimeout(function () { lpbGridAlignDropdown($sel); }, 0);

                return {
                    results: $.map(data.items || [], function (it) {
                        var b = $.trim(String(it.batch || it.id || ''));

                        return { id: b, text: b, batch: b };
                    })
                };
            },
            cache: false
        },
        escapeMarkup: function (m) { return m; }
    });

    lpbGridBindDropdownAlign($sel, 'lpb-grid-dropdown-wide');

    if (current !== '') {
        $sel.append(new Option(current, current, true, true)).trigger('change.select2');
    }
}

/* ------------------------------------------------------------------ */
/* NEW BATCH (POPUP #modalNewSpec)                                    */
/* Batch baru disimpan ke master (api/globalmodule/add_newbatch) lalu  */
/* langsung dipakai pada baris grid. Pilihan batch tetap diambil dari  */
/* api/globalmodule/list_batch_item.                                   */
/* ------------------------------------------------------------------ */
function lpbGridHasOption($sel, value) {
    var found = false;

    $sel.find('option').each(function () {
        if ($(this).val() === value) {
            found = true;

            return false;
        }
    });

    return found;
}

function lpbGridBatchItemCode($tr) {
    if (!$tr || !$tr.length) {
        return '';
    }

    return $.trim(String($tr.find('[data-field="idbarang"]').val() || '')).toUpperCase();
}

function lpbGridHideNewBatchModal() {
    var modalElement = document.getElementById('modalNewSpec');

    if (!modalElement || !window.bootstrap) {
        return;
    }

    var modalInstance = bootstrap.Modal.getInstance(modalElement);

    if (modalInstance) {
        modalInstance.hide();
    }
}

function lpbGridApplyBatch($tr, batch) {
    if (!$tr || !$tr.length || batch === '') {
        return;
    }

    var $sel = $tr.find('.lpb-batch');

    if (!$sel.length) {
        return;
    }

    if (!lpbGridHasOption($sel, batch)) {
        $sel.append(new Option(batch, batch, true, true));
    }

    $sel.val(batch).trigger('change.select2').trigger('change');
}

function lpbGridNewBatch($tr) {
    if (!$tr || !$tr.length) {
        return;
    }

    var code = lpbGridBatchItemCode($tr);

    if (code === '') {
        lpbGridAlert('Item barang belum ada pada baris ini. Pilih No. PP terlebih dahulu.');
        return;
    }

    var modalElement = document.getElementById('modalNewSpec');

    if (!modalElement) {
        lpbGridAlert('Modal New Batch tidak ditemukan pada halaman ini.');
        return;
    }

    if (!window.bootstrap) {
        lpbGridAlert('Bootstrap belum termuat, modal New Batch tidak dapat dibuka.');
        return;
    }

    window.lpbGridBatchRow = $tr;
    window.lpbGridBatchItem = code;

    $('#newbatch')
        .val('')
        .prop('disabled', false)
        .prop('readonly', false)
        .attr('placeholder', 'Batch untuk ' + code);

    var modal = bootstrap.Modal.getOrCreateInstance(modalElement);

    /* tutup dropdown select2 yang mungkin masih terbuka di baris ini */
    var $batchSel = $tr.find('.lpb-batch');

    if ($batchSel.data('select2')) {
        $batchSel.select2('close');
    }

    modal.show();

    modalElement.addEventListener('shown.bs.modal', function () {
        $('#newbatch').trigger('focus');
    }, { once: true });
}

function lpbGridSaveNewBatch() {
    var batch = $.trim(String($('#newbatch').val() || '')).toUpperCase();
    var $tr = window.lpbGridBatchRow;
    var code = $.trim(String(window.lpbGridBatchItem || lpbGridBatchItemCode($tr) || '')).toUpperCase();

    if (batch === '') {
        $('#newbatch').trigger('focus');
        lpbGridAlert('Batch wajib diisi.');
        return;
    }

    if (code === '') {
        lpbGridAlert('Item barang belum dipilih.');
        return;
    }

    /* Sudah ada pada pilihan baris ini -> langsung dipakai (tanpa insert) */
    if ($tr && $tr.length && lpbGridHasOption($tr.find('.lpb-batch'), batch)) {
        lpbGridHideNewBatchModal();
        lpbGridApplyBatch($tr, batch);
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
                lpbGridAlert((res && res.messages) ? res.messages : 'Gagal menyimpan Batch.');
                return;
            }

            lpbGridHideNewBatchModal();

            /* Baris masih ada -> langsung pakai batch baru.
               Kalau baris sudah tidak ada, batch tetap tersimpan di master. */
            lpbGridApplyBatch($tr, batch);

            lpbGridToast('Batch ' + batch + ' tersimpan.');
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            lpbGridAlert('Gagal menyimpan Batch.');
        }
    });
}

/* Dipanggil oleh tombol Process pada modal #modalNewSpec (v_add_lpb.php) */
function save_new_spec() {
    lpbGridSaveNewBatch();
}

/* Enter pada input batch = Process */
$(document).off('keydown.lpbbatch').on('keydown.lpbbatch', '#newbatch', function (e) {
    if (e.key === 'Enter' || e.keyCode === 13) {
        e.preventDefault();
        lpbGridSaveNewBatch();
    }
});



function lpbGridSelect2SearchField($select) {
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

function lpbGridFocusSearchOf($select) {
    var $search = lpbGridSelect2SearchField($select);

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

function lpbGridOpenSelect2($select) {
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
        lpbGridFocusSearchOf($select);
    };

    focusSearch();
    window.setTimeout(focusSearch, 0);
    window.setTimeout(focusSearch, 60);
    window.setTimeout(focusSearch, 150);
}

function lpbGridInitPpSelect($tr) {
    var $pp = $tr.find('.lpb-pp');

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
        dropdownParent: lpbGridDropdownParent(),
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
                var code = lpbGridPpCode();

                return {
                    _search_: params.term || '',
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 2,
                    _paramglobal_: code,
                    _paramglobalsup_: lpbGridSupCode(),
                    _parameterx_: code,
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                /* dropdown dirapatkan lagi setelah hasil tampil */
                window.setTimeout(function () { lpbGridAlignDropdown($pp); }, 0);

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

            return "<div>" + lpbGridEsc(repo.docno || repo.id) +
                (repo.keterangan ? " <i class='fa fa-circle-o'></i> " + lpbGridEsc(repo.keterangan) : '') +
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

    lpbGridBindDropdownAlign($pp);

    /* guard: parameter list_po wajib terisi kode cabang & supplier */
    $pp.off('select2:opening.vppguard').on('select2:opening.vppguard', function (e) {
        if (lpbGridPpCode() === '') {
            e.preventDefault();
            lpbGridAlert('Pilih Cabang / Job terlebih dahulu.');
            $('#cabang').trigger('focus');
            return;
        }

        if (lpbGridSupCode() === '') {
            e.preventDefault();
            lpbGridAlert('Pilih Supplier terlebih dahulu.');
            $('#kdsupplier').trigger('focus');
        }
    });

    window.setTimeout(function () {
        lpbGridOpenSelect2($pp);
    }, 60);
}

/* setiap dropdown Select2 dibuka (klik / Tab / program) -> fokus kotak search */
$(document).off('select2:open.vppgrid').on('select2:open.vppgrid', function (e) {
    var $select = $(e.target);

    var focusSearch = function () {
        if ($select.length && $select.hasClass('select2-hidden-accessible')) {
            lpbGridFocusSearchOf($select);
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

        var $open = $('#lpbGrid .select2-container--open');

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
            lpbGridSaveRow($row);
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
function lpbGridValidateHeader() {
    if (lpbGridHeader('#cabang') === '') {
        lpbGridAlert('Cabang / Job wajib dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return false;
    }

    if (lpbGridHeader('#docdate') === '') {
        lpbGridAlert('Tanggal LPB wajib diisi.');
        $('#docdate').trigger('focus');
        return false;
    }

    if (lpbGridHeader('#kdsupplier') === '') {
        lpbGridAlert('Supplier wajib dipilih terlebih dahulu.');
        $('#kdsupplier').trigger('focus');
        return false;
    }

    if (lpbGridDocno() === '') {
        lpbGridAlert('No. Jurnal belum lengkap. Periksa prefix / infix / suffix.');
        return false;
    }

    return true;
}

function lpbGridSaveRow($tr) {
    if (!lpbGridExists() || !$tr || !$tr.length || lpbGridState.saving) {
        return;
    }

    var idurut = $.trim(String($tr.attr('data-idurut') || ''));
    var isEdit = idurut !== '';

    if (!lpbGridValidateHeader()) {
        return;
    }

    var docno = lpbGridDocno();
    var fd = new FormData();

    var supData = $('#kdsupplier').select2('data');
    var kdsupplier = '';
    var nmsupplier = '';

    if (supData && supData.length) {
        kdsupplier = $.trim(String(supData[0].kdsupplier || supData[0].id || ''));
        nmsupplier = $.trim(String(supData[0].nmsupplier || supData[0].text || ''));
    }

    if (kdsupplier === '') {
        kdsupplier = lpbGridHeader('#kdsupplier');
    }

    fd.append('docno', docno);
    fd.append('docdate', lpbGridHeader('#docdate'));
    fd.append('cabang', lpbGridHeader('#cabang'));
    fd.append('jthtempo', lpbGridNum(lpbGridHeader('#jthtempo')).toFixed(0));
    fd.append('kdsupplier', kdsupplier);
    fd.append('nmsupplier', nmsupplier);
    fd.append('isinclusive', $('#isinclusive').is(':checked') ? 'YES' : 'NO');
    fd.append('alamatsupplier', lpbGridHeader('#alamatsupplier'));
    fd.append('nosj', lpbGridHeader('#nosj'));
    fd.append('nofaktur', lpbGridHeader('#nofaktur'));
    fd.append('idtax', lpbGridHeader('#idtax'));
    fd.append('currcode', lpbGridHeader('#currcode'));
    fd.append('kurs', lpbGridNum(lpbGridHeader('#kurs')).toFixed(4));
    fd.append('biayavol', lpbGridNum(lpbGridHeader('#biayavol')).toFixed(4));
    fd.append('biayavol2', lpbGridNum(lpbGridHeader('#biayavol2')).toFixed(4));
    fd.append('keterangan', lpbGridHeader('#keterangan'));
    fd.append('paymenttype', lpbGridHeader('#paymenttype'));
    fd.append('polokal', lpbGridHeader('#polokal'));

    if (isEdit) {
        var qty = lpbGridNum($tr.find('input[data-field="qty"]').val());
        /* Harga / ETD / ETD Notes tidak tampil di grid -> ambil dari data-*
           baris editor supaya payload simpan tetap sama. */
        var harga = lpbGridNum($tr.attr('data-harga'));
        var nilai = qty * harga;
        var etdRaw = $.trim(String($tr.attr('data-etd') || ''));
        var etdDb = etdRaw;

        if (/^\d{2}-\d{2}-\d{4}$/.test(etdRaw)) {
            var p = etdRaw.split('-');
            etdDb = p[2] + '-' + p[1] + '-' + p[0];
        }

        if (!(qty > 0)) {
            lpbGridAlert('Qty LPB wajib diisi dan harus lebih besar dari 0.');
            return;
        }

        fd.append('idurut', idurut);
        fd.append('uniqueid', $.trim(String($tr.attr('data-uniqueid') || '')));
        fd.append('docnopo', $.trim(String($tr.find('input[data-field="docnopo"]').val() || '')));
        fd.append('idprincipal', $.trim(String($tr.attr('data-idprincipal') || '')));
        fd.append('idgudang', $.trim(String($tr.find('select[data-field="idgudang"]').val() || '')));
        fd.append('batch', $.trim(String($tr.find('select[data-field="batch"]').val() || '')));
        fd.append('etd', etdDb);
        fd.append('etdnotes', $.trim(String($tr.attr('data-etdnotes') || '')));
        fd.append('qty', qty.toFixed(4));
        fd.append('harga', harga.toFixed(4));
        fd.append('nilai', nilai.toFixed(4));
        fd.append('qtybonus', '0');
        fd.append('multidisc', '0');
        fd.append('volitem', '0');
        fd.append('biaya', '0');
        fd.append('biaya2', '0');
        fd.append('descriptionpo', $.trim(String($tr.find('textarea[data-field="descriptionpo"]').val() || '')));
    } else {
        var docnopo = $.trim(String($tr.attr('data-docnopo') || ''));

        if (docnopo === '') {
            lpbGridAlert('Pilih No. PO terlebih dahulu.');
            lpbGridFocusSearchOf($tr.find('.lpb-pp'));
            return;
        }

        fd.append('docnopo', docnopo);
    }

    lpbGridState.saving = true;
    $tr.addClass('lpb-row-busy');

    $.ajax({
        url: HOST_URL + LPB_GRID.save,
        type: 'POST',
        data: fd,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function (res) {
            lpbGridState.saving = false;
            $tr.removeClass('lpb-row-busy');

            if (!res || !res.success) {
                lpbGridAlert((res && res.message) ? res.message : 'Gagal menyimpan detail LPB.');
                return;
            }

            var msg = res.message || (isEdit ? 'Detail LPB diperbarui.' : 'Detail PO berhasil ditarik.');
            lpbGridToast(msg, isEdit ? 'success' : 'info');

            /* header pertama kali dibuat server -> refresh halaman */
            if (res.reload === true) {
                if (typeof allowLPBLeave === 'function') {
                    allowLPBLeave();
                } else if (typeof allowPOLeave === 'function') {
                    allowPOLeave();
                } else if (typeof allowPPLeave === 'function') {
                    allowPPLeave();
                }

                window.location.reload();
                return;
            }

            lpbGridState.editing = false;
            lpbGridBody().children('tr.lpb-row-draft').remove();

            lpbGridLoadRows(function () {
                lpbGridApply();
                lpbGridRefreshSummary();

                var $lastSaved = lpbGridBody().find('tr.lpb-row-saved').last();

                if ($lastSaved.length) {
                    $lastSaved.trigger('focus');
                }
            });
        },
        error: function (xhr) {
            lpbGridState.saving = false;
            $tr.removeClass('lpb-row-busy');

            console.error(xhr.responseText);
            lpbGridAlert('Terjadi kesalahan server saat menyimpan detail LPB.');
        }
    });
}


/* ------------------------------------------------------------------ */
/* HAPUS + EDIT                                                       */
/* ------------------------------------------------------------------ */
function lpbGridCheckedIds() {
    return lpbGridBody().find('.row-check:checked').map(function () {
        return $(this).val();
    }).get();
}

function lpbGridDeleteChecked() {
    var ids = lpbGridCheckedIds();

    if (ids.length === 0) {
        lpbGridAlert('Pilih baris yang akan dihapus.');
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
            url: HOST_URL + LPB_GRID.del,
            type: 'POST',
            dataType: 'json',
            data: { ids: ids },
            success: function (res) {
                if (!res || !res.status) {
                    lpbGridAlert((res && res.message) ? res.message : 'Gagal menghapus detail LPB.');
                    return;
                }

                lpbGridToast('Detail dihapus.');
                lpbGridState.editing = false;
                lpbGridBody().children('tr.lpb-row-draft').remove();

                lpbGridLoadRows(function () {
                    lpbGridApply();
                    lpbGridRefreshSummary();
                });
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                lpbGridAlert('Terjadi kesalahan server saat menghapus detail LPB.');
            }
        });
    });
}

function lpbGridEditChecked() {
    var ids = lpbGridCheckedIds();

    if (ids.length === 0) {
        lpbGridAlert('Pilih satu baris yang akan diedit.');
        return;
    }

    if (ids.length > 1) {
        lpbGridAlert('Edit hanya boleh satu baris.');
        return;
    }

    lpbGridEditRow(ids[0]);
}

function lpbGridEditRow(idurut) {
    var row = null;

    $.each(lpbGridState.rows || [], function (i, r) {
        if (String(r.idurut) === String(idurut)) {
            row = r;
            return false;
        }
    });

    if (!row) {
        return;
    }

    lpbGridBody().children('tr.lpb-row-draft').remove();

    lpbGridState.editing = String(row.idurut);
    lpbGridApply();

    var $editor = lpbGridBody().children('tr.lpb-row-draft').last();
    var $qty = $editor.find('input[data-field="qty"]');

    if ($qty.length) {
        $qty.trigger('focus').trigger('select');
    }
}

function lpbGridCancelEditor($tr) {
    lpbGridState.editing = false;

    if ($tr && $tr.length) {
        $tr.remove();
    }

    lpbGridApply();
}

function lpbGridAddDraft(focus) {
    var $body = lpbGridBody();
    var $editor = $body.children('tr.lpb-row-draft').last();

    if ($editor.length) {
        if (focus) {
            lpbGridOpenSelect2($editor.find('.lpb-pp'));
        }

        return;
    }

    lpbGridState.editing = false;

    if ($.trim(String($('#cabang').val() || '')) === '') {
        lpbGridAlert('Cabang harus dipilih terlebih dahulu.');
        $('#cabang').trigger('focus');
        return;
    }

    if (lpbGridHeader('#docdate') === '') {
        lpbGridAlert('Tanggal LPB wajib diisi.');
        $('#docdate').trigger('focus');
        return;
    }

    if (lpbGridSupCode() === '') {
        lpbGridAlert('Supplier harus dipilih terlebih dahulu.');
        $('#kdsupplier').trigger('focus');
        return;
    }

    $body.find('tr.lpb-empty-row').remove();

    var $draft = lpbGridEditorRow({});
    $body.append($draft);
    lpbGridInitEditorRow($draft, {});

    lpbGridTotals();
    $('#lpbGrid').toggleClass('lpb-grid-editing', lpbGridIsEditing());

    if (focus) {
        var $pp = $draft.find('.lpb-pp');

        if ($pp.length) {
            lpbGridOpenSelect2($pp);
        }
    }
}


/* ------------------------------------------------------------------ */
/* SHORTCUT                                                           */
/* ------------------------------------------------------------------ */
function lpbGridShortcutBlocked() {
    return $('.modal.show').length > 0 || $('.swal2-container').length > 0;
}

$(document).off('keydown.vppgshortcut').on('keydown.vppgshortcut', function (e) {
    if (!lpbGridExists() || lpbGridShortcutBlocked()) {
        return;
    }

    var key = (e.key || '').toLowerCase();

    if (e.altKey && !e.ctrlKey && !e.metaKey && key === 'n') {
        e.preventDefault();
        lpbGridAddDraft(true);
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
        lpbGridAddDraft(true);
        return;
    }

    if (key === 'e') {
        var $editor = lpbGridBody().children('tr.lpb-row-draft').last();

        if ($editor.length) {
            lpbGridSaveRow($editor);
        } else {
            lpbGridEditChecked();
        }

        return;
    }

    lpbGridDeleteChecked();
});

/* ------------------------------------------------------------------ */
/* ESC = tutup dropdown Select2 + batalkan baris editor               */
/* ------------------------------------------------------------------ */
function lpbGridCloseOpenSelect2() {
    $('#lpbGrid select.select2-hidden-accessible').each(function () {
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

if (!window.lpbGridEscCaptureBound) {
    window.lpbGridEscCaptureBound = true;

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !lpbGridExists()) {
            return;
        }

        if ($('.modal.show').length || $('.swal2-container').length) {
            return;
        }

        var $target = $(e.target);
        var gridOpen = $('#lpbGrid .select2-container--open').length > 0;
        var fromGrid = $target.closest('#lpbGrid').length > 0 || gridOpen;

        if (!fromGrid) {
            return;
        }

        var $editor = lpbGridBody().children('tr.lpb-row-draft').last();

        if (!$editor.length) {
            return;
        }

        e.preventDefault();

        lpbGridCloseOpenSelect2();
        lpbGridCancelEditor($editor);
    }, true);
}

/* ------------------------------------------------------------------ */
/* PANAH ATAS/BAWAH + SPACE                                           */
/* ------------------------------------------------------------------ */
$(document).off('keydown.vppgridnav', '#lpbGrid').on('keydown.vppgridnav', '#lpbGrid', function (e) {
    var $target = $(e.target);

    if (lpbGridShortcutBlocked()) {
        return;
    }

    if ($target.is('input.lpb-input, textarea, select, .select2-search__field')) {
        return;
    }

    if ($('#lpbGrid .select2-container--open').length) {
        return;
    }

    var $checks = lpbGridBody().find('tr.lpb-row-saved .row-check');

    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!$checks.length) {
            return;
        }

        e.preventDefault();

        var $row = $target.closest('tr.lpb-row-saved');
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
            : $target.closest('tr.lpb-row-saved').find('.row-check');

        if ($cb.length) {
            e.preventDefault();
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        }
    }
});


/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
function lpbGridEditorDirty($tr) {
    if (!$tr || !$tr.length) {
        return false;
    }

    if ($.trim(String($tr.attr('data-idurut') || '')) !== '') {
        return true;
    }

    return $.trim(String($tr.attr('data-docnopo') || '')) !== ''
        || $.trim(String($tr.find('.lpb-pp').val() || '')) !== '';
}

$(function () {
    if (!lpbGridExists()) {
        return;
    }

    $(document).off('keydown.vppgridkeytrack').on('keydown.vppgridkeytrack', function (e) {
        lpbGridLastKey = e.key;
    });

    /* tombol header */
    $('#btnLPBDetailInput').off('click.vppgrid').on('click.vppgrid', function () {
        lpbGridAddDraft(true);
    });

    $('#btnLPBDetailDelete').off('click.vppgrid').on('click.vppgrid', function () {
        lpbGridDeleteChecked();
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
            lpbGridAddDraft(true);
        }
    });

    /* search */
    $('#lpbGridSearch').off('input.vppgrid').on('input.vppgrid', function () {
        lpbGridState.search = $(this).val();
        lpbGridApply();
    });

    /* sort */
    $('#lpbGrid thead').off('click.vppgrid', 'th.lpb-sortable')
        .on('click.vppgrid', 'th.lpb-sortable', function () {
            var key = $(this).data('key');

            if (!key) {
                return;
            }

            if (lpbGridState.sort.key === key) {
                lpbGridState.sort.dir = (lpbGridState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                lpbGridState.sort.key = key;
                lpbGridState.sort.dir = 'asc';
            }

            lpbGridApply();
        });

    /* tombol urutan detail ▲ / ▼ (toolbar, pola Sales Order) */
    $('#btnLPBMoveUp').off('click.vppgridmove').on('click.vppgridmove', function () {
        lpbGridMoveDetail('up');
    });

    $('#btnLPBMoveDown').off('click.vppgridmove').on('click.vppgridmove', function () {
        lpbGridMoveDetail('down');
    });

    /* check all */
    $('#lpbGrid thead').off('change.vppgrid', '#checkAll')
        .on('change.vppgrid', '#checkAll', function () {
            lpbGridBody().find('.row-check').prop('checked', this.checked);
            lpbGridTotals();
        });

    lpbGridBody().off('change.vppgrid', '.row-check').on('change.vppgrid', '.row-check', function () {
        lpbGridTotals();
    });

    /* klik baris tersimpan */
    lpbGridBody().off('click.vppgrid', 'tr.lpb-row-saved')
        .on('click.vppgrid', 'tr.lpb-row-saved', function (e) {
            if ($(e.target).is('input, button, i, a')) {
                return;
            }

            $(this).trigger('focus');

            var $cb = $(this).find('.row-check');
            $cb.prop('checked', !$cb.prop('checked')).trigger('change');
        });

    /* tombol edit per baris */
    lpbGridBody().off('click.vppgrid', '.lpb-btn-edit')
        .on('click.vppgrid', '.lpb-btn-edit', function () {
            lpbGridEditRow($(this).closest('tr').data('idurut'));
        });

    /* empty state */
    lpbGridBody().off('click.vppgridempty', 'tr.lpb-empty-row')
        .on('click.vppgridempty', 'tr.lpb-empty-row', function () {
            lpbGridAddDraft(true);
        });

    $(document).off('keydown.vppgridempty', '#lpbGrid tr.lpb-empty-row')
        .on('keydown.vppgridempty', '#lpbGrid tr.lpb-empty-row', function (e) {
            if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                lpbGridAddDraft(true);
            }
        });

    /* guard Simpan Final */
    $(document).off('submit.vppgrid', '#formPO').on('submit.vppgrid', '#formPO', function (e) {

        /* guard periode: docdate wajib di bulan login & periode belum TUTUP */
        var periodePesan = lpbGridPeriodeMessage();

        if (periodePesan !== '') {
            e.preventDefault();
            lpbGridAlert(periodePesan);
            $('#docdate').trigger('focus');
            return;
        }

        var $editor = lpbGridBody().children('tr.lpb-row-draft').last();

        if ($editor.length && lpbGridEditorDirty($editor)) {
            e.preventDefault();
            lpbGridAlert('Masih ada baris detail yang belum disimpan. Simpan atau batalkan baris tersebut sebelum Simpan Final.');
            return;
        }

        if (lpbGridState.loaded && (lpbGridState.rows || []).length === 0) {
            e.preventDefault();
            lpbGridAlert('Detail barang belum diisi. Tarik minimal satu No. PO sebelum Simpan Final.');
            return;
        }

        if ($.trim($('#docno').val() || '') === '') {
            e.preventDefault();
            lpbGridAlert('No. Jurnal belum terbentuk. Periksa Cabang / Job dan Nomor Jurnal.');
            return;
        }
        /* konfirmasi setelah validasi periode & detail lolos */
        if (!window.confirm('Finish Entry?')) {
            e.preventDefault();
            return;
        }
    });


    /* autofill cabang sesuai user login (pola sama dengan Add PP) */
    lpbGridInitBranchAutofill();

    /* muat data awal */
    lpbGridLoadRows(function () {
        lpbGridApply();
        lpbGridRefreshSummary();
    });
});




/* ------------------------------------------------------------------ */
/* URUTAN DETAIL (▲ / ▼)                                              */
/* Baris harus dicentang tepat satu; urutan disimpan pada idurut_view  */
/* (pola sama dengan grid Sales Order).                               */
/* ------------------------------------------------------------------ */
function lpbGridCheckedRowIds() {
    return lpbGridBody()
        .find('tr.lpb-row-saved .row-check:checked')
        .map(function () {
            return $.trim(String($(this).val()));
        })
        .get();
}

/* Pertahankan baris yang dicentang setelah grid dimuat ulang (tombol ▲ / ▼).
   Grid dirender ulang oleh lpbGridApply(), sehingga checkbox baru selalu
   dalam keadaan tidak tercentang. Helper ini mencentang kembali baris yang
   sebelumnya dipilih user sampai user menuncentangnya sendiri. */
function lpbGridRestoreChecked(ids) {
    if (!ids || !ids.length) {
        return;
    }

    var keep = {};

    $.each(ids, function (i, v) {
        var id = $.trim(String(v || ''));

        if (id !== '') {
            keep[id] = true;
        }
    });

    lpbGridBody().find('tr.lpb-row-saved').each(function () {
        var $tr = $(this);
        var id  = $.trim(String($tr.attr('data-idurut') || ''));

        if (keep[id]) {
            $tr.find('.row-check').prop('checked', true);
        }
    });

    lpbGridTotals();
}

function lpbGridMoveDetail(direction) {
    if (!lpbGridExists()) {
        return;
    }

    if (lpbGridIsEditing()) {
        lpbGridAlert('Selesaikan atau batalkan baris yang sedang diedit sebelum memindahkan urutan.');
        return;
    }

    var ids = lpbGridCheckedRowIds();

    if (ids.length === 0) {
        lpbGridAlert('Centang satu baris detail terlebih dahulu sebelum memindahkan urutan.');
        return;
    }

    if (ids.length > 1) {
        lpbGridAlert('Pemindahan urutan hanya untuk satu baris.');
        return;
    }

    lpbGridMoveDetailOrder(ids[0], direction);
}

/* Pindahkan urutan baris detail LPB memakai idurut_view (tombol ▲ / ▼) */
function lpbGridMoveDetailOrder(idurut, direction) {
    if (!idurut) {
        return;
    }

    /* Simpan baris tercentang + posisi scroll sebelum grid direload,
       agar centang tidak hilang setiap kali user memindahkan urutan. */
    var keepIds = lpbGridCheckedRowIds();

    if ($.inArray(String(idurut), keepIds) === -1) {
        keepIds.push(String(idurut));
    }

    var $scroll   = $('.lpb-detail-scroll');
    var scrollTop = $scroll.length ? $scroll.scrollTop() : 0;

    $.ajax({
        url: HOST_URL + LPB_GRID.move,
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
                lpbGridAlert(res.message || 'Urutan sudah berada di batas.');
                return;
            }

            /* tampilkan urutan manual (bukan hasil sort kolom) */
            lpbGridState.sort = { key: null, dir: 'asc' };

            lpbGridLoadRows(function () {
                lpbGridApply();
                lpbGridRestoreChecked(keepIds);

                if ($scroll.length) {
                    $scroll.scrollTop(scrollTop);
                }

                lpbGridRefreshSummary();
            });
        },
        error: function (xhr) {
            console.error(xhr.responseText);

            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Terjadi kesalahan pada server (500)'
            });
        }
    });
}
