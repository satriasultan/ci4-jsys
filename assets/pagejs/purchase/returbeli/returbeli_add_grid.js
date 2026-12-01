/* =====================================================================
 * returbeli_add_grid.js
 * Grid inline detail Retur Beli — tampilan & perilaku identik dengan
 * grid detail LPB (assets/pagejs/purchase/lpb/lpb_add_grid.js).
 *
 * Endpoint (tanpa perubahan database):
 *   POST purchase/trans/list_tmp_returbeli_dtl_grid -> daftar baris detail
 *   POST purchase/trans/saveReturBeliDetail         -> tarik LPB / update baris
 *   POST purchase/trans/delete_returbeli_detail     -> hapus baris (ids[])
 *
 * DOM memakai id/class yang sama dengan LPB (#lpbGrid, .lpb-*) sehingga
 * tema assets/pagejs/purchase/lpb/lpb_theme.css otomatis berlaku.
 * ===================================================================== */
(function ($) {
    'use strict';

    var RETUR_GRID = {
        rows: 'purchase/trans/list_tmp_returbeli_dtl_grid',
        save: 'purchase/trans/saveReturBeliDetail',
        remove: 'purchase/trans/delete_returbeli_detail'
    };

    var returState = {
        rows: [],
        editing: null,      /* null | 'new' | idurut */
        saving: false,
        search: '',
        sort: { key: '', dir: 'asc' }
    };

    /* ------------------------------------------------------------------ */
    /* UTIL                                                               */
    /* ------------------------------------------------------------------ */
    function rBase() {
        return (typeof HOST_URL !== 'undefined' && HOST_URL) ? HOST_URL : '';
    }

    function rEsc(value) {
        return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
    }

    function rNum(value) {
        if (value === null || value === undefined) {
            return 0;
        }

        if (typeof value === 'number') {
            return isFinite(value) ? value : 0;
        }

        var str = String(value).replace(/,/g, '').trim();

        if (str === '') {
            return 0;
        }

        var num = parseFloat(str);

        return isNaN(num) ? 0 : num;
    }

    function rDec(value, digit) {
        var d = (digit === undefined) ? 4 : digit;
        var parts = rNum(value).toFixed(d).split('.');

        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        return parts.join('.');
    }

    function rPlain(value, digit) {
        return rNum(value).toFixed((digit === undefined) ? 4 : digit);
    }

    function rAlert(message) {
        if (window.Swal) {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'warning',
                title: message,
                showConfirmButton: false,
                timer: 4000
            });
        } else {
            window.alert(message);
        }
    }

    function rToast(message, icon) {
        if (window.Swal) {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon || 'success',
                title: message,
                showConfirmButton: false,
                timer: 2200
            });
        }
    }

    function rConfirm(message, onYes) {
        if (window.Swal) {
            window.Swal.fire({
                icon: 'question',
                title: 'Konfirmasi',
                text: message,
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal'
            }).then(function (res) {
                if (res.isConfirmed && typeof onYes === 'function') {
                    onYes();
                }
            });

            return;
        }

        if (window.confirm(message) && typeof onYes === 'function') {
            onYes();
        }
    }

    /* ------------------------------------------------------------------ */
    /* DOM & HEADER                                                       */
    /* ------------------------------------------------------------------ */
    function rExists() {
        return $('#lpbGrid').length > 0;
    }

    function rBody() {
        return $('#lpbGridBody');
    }

    function rHeader(selector) {
        return $.trim($(selector).val() || '');
    }

    function rDocno() {
        var prefix = rHeader('#prefix').toUpperCase();
        var infix = rHeader('#infix');
        var suffix = rHeader('#suffix').toUpperCase();

        if (prefix !== '' && infix !== '' && suffix !== '') {
            return prefix + '/' + infix + '/' + suffix;
        }

        return rHeader('#docno');
    }

    /* kode cabang (PT / PA / PB) — dipakai filter list_lpb */
    function rBranchCode() {
        if (typeof defaultInitialLPB !== 'undefined' && $.trim(String(defaultInitialLPB)) !== '') {
            return $.trim(String(defaultInitialLPB));
        }

        return rHeader('#cabang');
    }

    /* kode supplier — dipakai filter list_lpb */
    function rSupplierCode() {
        if (typeof defaultInitialSupLPB !== 'undefined' && $.trim(String(defaultInitialSupLPB)) !== '') {
            return $.trim(String(defaultInitialSupLPB));
        }

        var $sup = $('#kdsupplier');

        if ($sup.length && $sup.data('select2')) {
            var data = $sup.select2('data');

            if (data && data.length) {
                return $.trim(String(data[0].kdsupplier || data[0].id || ''));
            }
        }

        return rHeader('#kdsupplier');
    }

    function rDropdownParent() {
        var $parent = $('.corp-form-container').first();

        return $parent.length ? $parent : $(document.body);
    }

    function rValidateHeader() {
        if (rHeader('#cabang') === '') {
            rAlert('Cabang / Job wajib dipilih terlebih dahulu.');
            $('#cabang').trigger('focus');
            return false;
        }

        if (rHeader('#docdate') === '') {
            rAlert('Tanggal Retur Beli wajib diisi.');
            $('#docdate').trigger('focus');
            return false;
        }

        if (rHeader('#kdsupplier') === '') {
            rAlert('Supplier wajib dipilih terlebih dahulu.');
            $('#kdsupplier').trigger('focus');
            return false;
        }

        if (rDocno() === '') {
            rAlert('No. Jurnal belum lengkap. Periksa prefix / infix / suffix.');
            return false;
        }

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* SELECT2 (No. LPB) — autofocus kotak search seperti LPB             */
    /* ------------------------------------------------------------------ */
    function rSelect2SearchField($select) {
        var $search = $();
        var inst = ($select && $select.length) ? $select.data('select2') : null;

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

    function rFocusSearchOf($select) {
        var $search = rSelect2SearchField($select);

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

    function rOpenSelect2($select) {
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

        var applyFocus = function () {
            rFocusSearchOf($select);
        };

        applyFocus();
        window.setTimeout(applyFocus, 0);
        window.setTimeout(applyFocus, 60);
        window.setTimeout(applyFocus, 150);
    }

    function rInitLpbSelect($tr) {
        var $sel = $tr.find('.lpb-pp');

        if (!$sel.length) {
            return;
        }

        if ($sel.data('select2')) {
            $sel.select2('destroy');
        }

        $sel.empty();

        $sel.select2({
            placeholder: 'Ketik minimal 2 karakter untuk mencari LPB...',
            allowClear: true,
            width: '100%',
            minimumInputLength: 2,
            dropdownParent: rDropdownParent(),
            language: {
                inputTooShort: function () {
                    return 'Ketik minimal 2 karakter untuk mencari LPB...';
                },
                noResults: function () {
                    return 'LPB tidak ditemukan.';
                },
                searching: function () {
                    return 'Mencari...';
                }
            },
            ajax: {
                url: rBase() + 'api/globalmodule/list_lpb',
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
                        _paramglobal_: rBranchCode(),
                        _paramglobalsup_: rSupplierCode(),
                        _parameterx_: rBranchCode(),
                        term: params.term
                    };
                },
                processResults: function (data, params) {
                    params.page = params.page || 1;

                    return {
                        results: $.map(data.items || [], function (item) {
                            return {
                                id: $.trim(String(item.docno || item.id || '')),
                                text: $.trim(String(item.docno || '')),
                                docno: $.trim(String(item.docno || '')),
                                keterangan: $.trim(String(item.keterangan || ''))
                            };
                        }),
                        pagination: {
                            more: (params.page * 30) < (data.total_count || 0)
                        }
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

                return '<div>' + rEsc(repo.docno || repo.id) +
                    (repo.keterangan ? " <i class='fa fa-circle-o'></i> " + rEsc(repo.keterangan) : '') +
                    '</div>';
            },
            templateSelection: function (repo) {
                return repo.docno || repo.text;
            }
        }).on('select2:select', function (e) {
            var data = e.params.data || {};

            $tr.attr('data-docnolpb', $.trim(String(data.id || data.docno || '')));
        });
    }

    /* ------------------------------------------------------------------ */
    /* RENDER BARIS                                                       */
    /* ------------------------------------------------------------------ */
    function rEmptyRow() {
        return '' +
            '<tr class="lpb-empty-row"><td colspan="14" tabindex="0">' +
            '   <i class="fa fa-inbox"></i> Belum ada data detail. ' +
            '   Klik tombol <b>+</b> (atau tekan <b>Ctrl+Q</b> / <b>Alt+N</b>), lalu pilih <b>No. LPB</b> untuk menarik item.' +
            '</td></tr>';
    }

    function rSavedRow(row) {
        var idurut = rEsc(row.idurut);

        return '' +
            '<tr class="lpb-row-saved" tabindex="0" data-idurut="' + idurut + '">' +
            '  <td class="lpb-col-no"><input type="checkbox" class="row-check" value="' + idurut + '"></td>' +
            '  <td title="' + rEsc(row.docnolpb) + '">' + rEsc($.trim(String(row.docnolpb || ''))) + '</td>' +
            '  <td title="' + rEsc(row.idbarang) + '">' + rEsc($.trim(String(row.idbarang || ''))) + '</td>' +
            '  <td title="' + rEsc(row.nmbarang) + '"><span class="lpb-readonly-text">' + rEsc($.trim(String(row.nmbarang || ''))) + '</span></td>' +
            '  <td>' + rEsc($.trim(String(row.capexno || ''))) + '</td>' +
            '  <td title="' + rEsc(row.idgudang) + '">' + rEsc($.trim(String(row.idgudang || ''))) + '</td>' +
            '  <td title="' + rEsc(row.idspec) + '">' + rEsc($.trim(String(row.idspec || ''))) + '</td>' +
            '  <td class="text-center">' + rEsc($.trim(String(row.unit || ''))) + '</td>' +
            '  <td class="text-end"><span class="lpb-readonly-number">' + rDec(row.qty, 4) + '</span></td>' +
            '  <td class="text-end"><span class="lpb-readonly-number">' + rDec(row.harga, 4) + '</span></td>' +
            '  <td class="text-end"><span class="lpb-readonly-number">' + rDec(row.multidisc, 4) + '</span></td>' +
            '  <td class="text-end"><span class="lpb-readonly-number">' + rDec(row.nilai, 4) + '</span></td>' +
            '  <td title="' + rEsc(row.descriptionpo) + '"><span class="lpb-readonly-text">' + rEsc($.trim(String(row.descriptionpo || ''))) + '</span></td>' +
            '  <td class="lpb-col-aksi">' +
            '      <button type="button" class="lpb-btn lpb-btn-edit" data-act="edit" title="Edit Detail (Ctrl + E)">' +
            '          <i class="fa fa-pencil"></i></button>' +
            '  </td>' +
            '</tr>';
    }

    function rReadonlyInputCell(field, value) {
        var $td = $('<td></td>');

        $td.append($('<input type="text" class="lpb-cell-input" readonly tabindex="-1">')
            .attr('data-field', field)
            .val($.trim(String(value === null || value === undefined ? '' : value))));

        return $td;
    }

    function rTextInputCell(field, value, editable) {
        var $input = $('<input type="text" class="lpb-cell-input">')
            .attr('data-field', field)
            .val($.trim(String(value === null || value === undefined ? '' : value)));

        if (editable) {
            $input.addClass('lpb-input').css('text-transform', 'uppercase');
        } else {
            $input.attr('readonly', true).attr('tabindex', '-1');
        }

        return $('<td class="lpb-cell"></td>').append($input);
    }

    function rNumberInputCell(field, value, editable) {
        var $input = $('<input type="text" class="lpb-cell-input text-end">')
            .attr('data-field', field)
            .attr('placeholder', '0.0000')
            .val(rDec(value, 4));

        if (editable) {
            $input.addClass('lpb-input');
        } else {
            $input.attr('readonly', true).attr('tabindex', '-1');
        }

        return $('<td class="text-end"></td>').append($input);
    }

    function rEditorRow(data) {
        data = data || {};

        var isEdit = $.trim(String(data.idurut || '')) !== '';
        var $tr = $('<tr class="lpb-row-draft"></tr>')
            .attr('data-idurut', isEdit ? data.idurut : '')
            .attr('data-uniqueid', $.trim(String(data.uniqueid || '')))
            .attr('data-docnolpb', $.trim(String(data.docnolpb || '')))
            .attr('data-mode', isEdit ? 'edit' : 'new');

        if (isEdit) {
            $tr.addClass('lpb-row-edit');
        }

        /* 1. penanda mode */
        $tr.append($('<td class="lpb-col-no"></td>').html(isEdit
            ? '<i class="fa fa-pencil-square-o" style="color:#d97706"></i>'
            : '<i class="fa fa-plus-circle" style="color:#16a34a"></i>'));

        /* 2. No. LPB */
        var $lpbCell = $('<td class="lpb-cell lpb-cell-pp"></td>');

        if (isEdit) {
            $lpbCell.append($('<input type="text" class="lpb-cell-input" data-field="docnolpb" readonly tabindex="-1">')
                .val($.trim(String(data.docnolpb || ''))));
        } else {
            $lpbCell.append('<select class="lpb-pp lpb-input" data-field="docnolpb" style="width:100%"></select>');
        }

        $tr.append($lpbCell);

        /* 3-5. ID barang, nama barang, capex */
        $tr.append(rReadonlyInputCell('idbarang', data.idbarang));
        $tr.append(rReadonlyInputCell('nmbarang', data.nmbarang));
        $tr.append(rReadonlyInputCell('capexno', data.capexno));

        /* 6-7. gudang & spec */
        $tr.append(rTextInputCell('idgudang', data.idgudang, isEdit));
        $tr.append(rTextInputCell('idspec', data.idspec, isEdit));

        /* 8. satuan */
        $tr.append($('<td class="text-center"></td>').append(
            $('<input type="text" class="lpb-cell-input text-center" data-field="unit" readonly tabindex="-1">')
                .val($.trim(String(data.unit || '')))
        ));

        /* 9-11. qty, harga, multi disc */
        $tr.append(rNumberInputCell('qty', data.qty, isEdit));
        $tr.append(rNumberInputCell('harga', data.harga, isEdit));
        $tr.append(rNumberInputCell('multidisc', data.multidisc, isEdit));

        /* 12. nilai (readonly, dihitung otomatis) */
        $tr.append($('<td class="text-end"></td>').append(
            $('<input type="text" class="lpb-cell-input text-end" data-field="nilai" readonly tabindex="-1">')
                .attr('placeholder', '0.0000')
                .val(rDec(data.nilai, 4))
        ));

        /* 13. keterangan PO */
        var $desc = $('<textarea class="lpb-cell-input" data-field="descriptionpo" rows="2" style="text-transform:uppercase"></textarea>')
            .val($.trim(String(data.descriptionpo || '')));

        if (!isEdit) {
            $desc.attr('readonly', true).attr('tabindex', '-1');
        } else {
            $desc.addClass('lpb-input');
        }

        $tr.append($('<td></td>').append($desc));

        /* 14. aksi */
        var $act = $('<td class="lpb-col-aksi"></td>');

        $act.append('<button type="button" class="lpb-btn lpb-btn-save" data-act="save" title="Simpan (Enter / Tab di kolom terakhir)">' +
            '<i class="fa fa-check"></i></button>');
        $act.append('<button type="button" class="lpb-btn lpb-btn-cancel" data-act="cancel" title="Batal (Esc)">' +
            '<i class="fa fa-times"></i></button>');

        $tr.append($act);

        return $tr;
    }

    /* ------------------------------------------------------------------ */
    /* STATE / RENDER LOOP                                                */
    /* ------------------------------------------------------------------ */
    function rIsEditing() {
        return returState.editing !== null;
    }

    function rFindRow(idurut) {
        var found = null;

        $.each(returState.rows || [], function (i, row) {
            if (String(row.idurut) === String(idurut)) {
                found = row;
                return false;
            }
        });

        return found;
    }

    function rVisibleRows() {
        var rows = (returState.rows || []).slice();
        var term = $.trim(String(returState.search || '')).toLowerCase();

        if (term !== '') {
            rows = $.grep(rows, function (row) {
                return [row.docnolpb, row.idbarang, row.nmbarang, row.capexno,
                        row.idgudang, row.idspec, row.unit, row.descriptionpo]
                    .join(' ').toLowerCase().indexOf(term) !== -1;
            });
        }

        var key = returState.sort.key;

        if (key) {
            var dir = (returState.sort.dir === 'desc') ? -1 : 1;

            rows.sort(function (a, b) {
                if (key === 'qty' || key === 'harga' || key === 'multidisc' || key === 'nilai') {
                    return (rNum(a[key]) - rNum(b[key])) * dir;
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

    function rSortIndicator() {
        $('#lpbGrid thead th.lpb-sortable').each(function () {
            var $th = $(this);

            $th.removeClass('lpb-sort-asc lpb-sort-desc');

            if ($th.data('key') === returState.sort.key) {
                $th.addClass(returState.sort.dir === 'asc' ? 'lpb-sort-asc' : 'lpb-sort-desc');
            }
        });
    }

    function rTotals() {
        if (!rExists()) {
            return;
        }

        var qty = 0;
        var nilai = 0;
        var rows = rVisibleRows().filter(function (row) {
            return !returState.editing || String(row.idurut) !== String(returState.editing);
        });

        $.each(rows, function (i, row) {
            qty += rNum(row.qty);
            nilai += rNum(row.nilai);
        });

        var count = rows.length;

        $('#totalQty').text(rDec(qty, 4));
        $('#totalNilai').text(rDec(nilai, 4));
        $('#lpbDetailTotalRow').text(count);
        $('#lpbDetailTotalRowFooter').text(count);

        var info = '';

        if (returState.search !== '') {
            info = 'Filter: "' + returState.search + '" — ' + count + ' dari ' + (returState.rows || []).length + ' baris';
        }

        $('#lpbDetailFilterInfo').text(info);
    }

    function rRefreshSummary() {
        if (typeof documentReadable === 'function') {
            try {
                documentReadable();
            } catch (e) {
                /* abaikan */
            }
        }
    }

    function rLoadRows(done) {
        $.ajax({
            url: rBase() + RETUR_GRID.rows,
            type: 'POST',
            dataType: 'json',
            data: { mode: 'grid' },
            success: function (res) {
                returState.rows = (res && res.success && $.isArray(res.items)) ? res.items : [];
            },
            error: function () {
                returState.rows = [];
            },
            complete: function () {
                if ($.isFunction(done)) {
                    done();
                }
            }
        });
    }

    function rApply() {
        if (!rExists()) {
            return;
        }

        var $body = rBody();
        var $editor = $body.children('tr.lpb-row-draft').detach();

        $body.empty();

        $.each(rVisibleRows(), function (i, row) {
            if (returState.editing && returState.editing !== 'new' && String(row.idurut) === String(returState.editing)) {
                return;
            }

            $body.append(rSavedRow(row));
        });

        if ($editor.length) {
            $body.append($editor);
        } else if (returState.editing === 'new') {
            var $draft = rEditorRow({});
            $body.append($draft);
            rInitEditorRow($draft, {});
        } else if (returState.editing) {
            var editRow = rFindRow(returState.editing);

            if (editRow) {
                var $edit = rEditorRow(editRow);
                $body.append($edit);
                rInitEditorRow($edit, editRow);
            } else {
                returState.editing = null;
            }
        }

        if (!$body.children('tr').length) {
            $body.append(rEmptyRow());
        }

        rSortIndicator();
        rTotals();
        $('#lpbGrid').toggleClass('lpb-grid-editing', rIsEditing());
    }

    /* ------------------------------------------------------------------ */
    /* BARIS EDITOR                                                       */
    /* ------------------------------------------------------------------ */
    function rLastEnabled($tr) {
        return $tr.find('.lpb-input').filter(function () {
            var $el = $(this);

            return String($el.attr('tabindex') || '') !== '-1' && !$el.prop('disabled');
        }).last();
    }

    function rIsLastEnabled($tr, element) {
        var $last = rLastEnabled($tr);

        return $last.length > 0 && $last[0] === element;
    }

    function rRecalcNilai($tr) {
        var qty = rNum($tr.find('.lpb-input[data-field="qty"]').val());
        var harga = rNum($tr.find('.lpb-input[data-field="harga"]').val());
        var multidisc = rNum($tr.find('.lpb-input[data-field="multidisc"]').val());
        var nilai = qty * harga * (1 - (multidisc / 100));

        $tr.find('.lpb-cell-input[data-field="nilai"]').val(rDec(nilai, 4));
    }

    function rInitEditorRow($tr, data) {
        data = data || {};

        rInitLpbSelect($tr);

        $tr.off('.returgrid');

        $tr.on('click.returgrid', '.lpb-btn-save', function (e) {
            e.preventDefault();
            rSaveRow($tr);
        });

        $tr.on('click.returgrid', '.lpb-btn-cancel', function (e) {
            e.preventDefault();
            rCancelEditor($tr);
        });

        $tr.on('keydown.returgrid', 'input.lpb-input, textarea.lpb-input', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && $(this).is('input')) {
                e.preventDefault();
                rSaveRow($tr);
                return;
            }

            if (e.key === 'Tab' && !e.shiftKey && rIsLastEnabled($tr, this)) {
                e.preventDefault();
                rSaveRow($tr);
            }
        });

        $tr.on('input.returgrid change.returgrid',
            '.lpb-input[data-field="qty"], .lpb-input[data-field="harga"], .lpb-input[data-field="multidisc"]',
            function () {
                rRecalcNilai($tr);
            });

        rRecalcNilai($tr);

        if ($tr.attr('data-mode') === 'edit') {
            var $qty = $tr.find('.lpb-input[data-field="qty"]');

            if ($qty.length) {
                $qty.trigger('focus');
                $qty[0].select && $qty[0].select();
            }
        } else {
            rOpenSelect2($tr.find('.lpb-pp'));
        }
    }

    function rEditorDirty($tr) {
        if (!isNaN(parseInt(String($tr.attr('data-idurut') || ''), 10)) && $.trim(String($tr.attr('data-idurut') || '')) !== '') {
            return true; /* baris edit: selalu konfirmasi sebelum keluar */
        }

        return $.trim(String($tr.find('.lpb-pp').val() || '')) !== '';
    }

    function rAddDraft() {
        if (!rExists()) {
            return;
        }

        if (!rValidateHeader()) {
            return;
        }

        if (returState.editing === 'new') {
            var $current = rBody().children('tr.lpb-row-draft').last();

            if ($current.length) {
                rOpenSelect2($current.find('.lpb-pp'));
                return;
            }
        }

        if (returState.editing !== null) {
            rToast('Selesaikan baris yang sedang diedit terlebih dahulu.', 'warning');
            return;
        }

        returState.editing = 'new';
        rApply();
    }

    function rEditRow(idurut) {
        if (!rExists()) {
            return;
        }

        if (returState.editing === 'new') {
            rToast('Selesaikan input baris baru terlebih dahulu.', 'warning');
            return;
        }

        if (returState.editing !== null) {
            rToast('Masih ada baris yang sedang diedit.', 'warning');
            return;
        }

        if (!rFindRow(idurut)) {
            return;
        }

        returState.editing = String(idurut);
        rApply();
    }

    function rCancelEditor($tr) {
        $tr = $tr || rBody().children('tr.lpb-row-draft').last();

        if (!$tr.length) {
            returState.editing = null;
            rApply();
            return;
        }

        var doCancel = function () {
            var $sel = $tr.find('.lpb-pp');

            if ($sel.length && $sel.data('select2')) {
                try {
                    $sel.select2('close');
                } catch (e) {
                    /* abaikan */
                }
            }

            returState.editing = null;
            $tr.remove();
            rApply();
        };

        /* ESC langsung membatalkan baris tanpa konfirmasi (cepat untuk input) */
        doCancel();
    }

    /* ------------------------------------------------------------------ */
    /* SIMPAN / HAPUS                                                     */
    /* ------------------------------------------------------------------ */
    function rSaveRow($tr) {
        if (!rExists() || !$tr || !$tr.length || returState.saving) {
            return;
        }

        if (!rValidateHeader()) {
            return;
        }

        var idurut = $.trim(String($tr.attr('data-idurut') || ''));
        var isEdit = idurut !== '';
        var fd = new FormData();

        fd.append('docno', rDocno());
        fd.append('docdate', rHeader('#docdate'));
        fd.append('cabang', rHeader('#cabang'));
        fd.append('jthtempo', rPlain(rHeader('#jthtempo'), 0));
        fd.append('kdsupplier', rSupplierCode());
        fd.append('alamatsupplier', rHeader('#alamatsupplier'));
        fd.append('keterangan', rHeader('#keterangan'));
        fd.append('complain', rHeader('#complain'));

        if (isEdit) {
            var qty = rNum($tr.find('.lpb-input[data-field="qty"]').val());
            var harga = rNum($tr.find('.lpb-input[data-field="harga"]').val());
            var multidisc = rNum($tr.find('.lpb-input[data-field="multidisc"]').val());

            if (!(qty > 0)) {
                rAlert('Qty retur wajib diisi dan harus lebih besar dari 0.');
                $tr.find('.lpb-input[data-field="qty"]').trigger('focus');
                return;
            }

            var nilai = qty * harga * (1 - (multidisc / 100));

            $tr.find('.lpb-cell-input[data-field="nilai"]').val(rDec(nilai, 4));

            fd.append('idurut', idurut);
            fd.append('uniqueid', $.trim(String($tr.attr('data-uniqueid') || '')));
            fd.append('docnolpb', $.trim(String($tr.attr('data-docnolpb') || '')));
            fd.append('qty', qty.toFixed(4));
            fd.append('harga', harga.toFixed(4));
            fd.append('multidisc', multidisc.toFixed(4));
            fd.append('nilai', nilai.toFixed(4));
            fd.append('idgudang', $.trim(String($tr.find('.lpb-input[data-field="idgudang"]').val() || '')));
            fd.append('idspec', $.trim(String($tr.find('.lpb-input[data-field="idspec"]').val() || '')));
            fd.append('descriptionpo', $.trim(String($tr.find('textarea[data-field="descriptionpo"]').val() || '')));
        } else {
            var docnolpb = $.trim(String($tr.find('.lpb-pp').val() || ''));

            if (docnolpb === '') {
                rAlert('Pilih No. LPB terlebih dahulu.');
                rFocusSearchOf($tr.find('.lpb-pp'));
                return;
            }

            fd.append('docnolpb', docnolpb);
        }

        returState.saving = true;
        $tr.addClass('lpb-row-busy');

        $.ajax({
            url: rBase() + RETUR_GRID.save,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                returState.saving = false;
                $tr.removeClass('lpb-row-busy');

                if (!res || !res.success) {
                    rAlert((res && res.message) ? res.message : 'Gagal menyimpan detail Retur Beli.');
                    return;
                }

                var message = res.message || (isEdit ? 'Detail Retur Beli diperbarui.' : 'Detail LPB berhasil ditarik.');

                rToast(message, isEdit ? 'success' : 'info');

                /* header pertama kali dibuat server -> refresh halaman */
                if (res.reload === true) {
                    window.location.reload();
                    return;
                }

                returState.editing = null;
                rBody().children('tr.lpb-row-draft').remove();

                rLoadRows(function () {
                    rApply();
                    rRefreshSummary();

                    var $last = rBody().find('tr.lpb-row-saved').last();

                    if ($last.length) {
                        $last.trigger('focus');
                    }
                });
            },
            error: function () {
                returState.saving = false;
                $tr.removeClass('lpb-row-busy');
                rAlert('Gagal menghubungi server. Silakan coba lagi.');
            }
        });
    }

    function rDeleteChecked() {
        if (!rExists()) {
            return;
        }

        if (rIsEditing()) {
            rToast('Selesaikan baris yang sedang diedit terlebih dahulu.', 'warning');
            return;
        }

        var ids = [];

        rBody().find('tr.lpb-row-saved .row-check:checked').each(function () {
            ids.push($(this).val());
        });

        if (!ids.length) {
            rAlert('Pilih minimal satu baris detail yang akan dihapus.');
            return;
        }

        rConfirm('Hapus ' + ids.length + ' baris detail terpilih?', function () {
            $.ajax({
                url: rBase() + RETUR_GRID.remove,
                type: 'POST',
                data: { ids: ids },
                dataType: 'json',
                success: function (res) {
                    if (!res || res.status !== true) {
                        rAlert((res && res.message) ? res.message : 'Gagal menghapus detail Retur Beli.');
                        return;
                    }

                    rToast(res.message || (ids.length + ' baris detail dihapus.'), 'success');

                    rLoadRows(function () {
                        rApply();
                        rRefreshSummary();
                    });
                },
                error: function () {
                    rAlert('Gagal menghubungi server. Silakan coba lagi.');
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* KEYBOARD                                                           */
    /* ------------------------------------------------------------------ */
    function rEditSelectedRow() {
        var $checked = rBody().find('tr.lpb-row-saved .row-check:checked').first();

        if (!$checked.length) {
            rAlert('Centang satu baris yang akan diedit.');
            return;
        }

        rEditRow($checked.closest('tr').attr('data-idurut'));
    }

    /* Tab pada kotak search Select2 baris draft = simpan (pola LPB) */
    $(document).off('keydown.returgridsearchtab', '.select2-search__field')
        .on('keydown.returgridsearchtab', '.select2-search__field', function (e) {
            if (e.key !== 'Tab' || e.shiftKey) {
                return;
            }

            if (!rExists()) {
                return;
            }

            var inst = null;

            $('.lpb-pp.select2-hidden-accessible').each(function () {
                var candidate = $(this).data('select2');

                if (candidate && typeof candidate.isOpen === 'function' && candidate.isOpen()) {
                    inst = candidate;
                }
            });

            if (!inst) {
                return;
            }

            var $row = inst.$element ? inst.$element.closest('tr.lpb-row-draft') : $();

            if (!$row.length) {
                return;
            }

            if ($.trim(String(inst.$element.val() || '')) === '') {
                return;
            }

            e.preventDefault();

            try {
                inst.close();
            } catch (e2) {
                /* abaikan */
            }

            rSaveRow($row);
        });

    /* Tab pada kotak Select2 (setelah memilih / dropdown tertutup) = simpan */
    $(document).off('keydown.returgridseltab', '#lpbGrid .select2-selection')
        .on('keydown.returgridseltab', '#lpbGrid .select2-selection', function (e) {
            if (e.key !== 'Tab' || e.shiftKey) {
                return;
            }

            var $row = $(this).closest('tr.lpb-row-draft');

            if (!$row.length) {
                return;
            }

            var $select = $row.find('.lpb-pp');

            if (!$select.length || $.trim(String($select.val() || '')) === '') {
                return;
            }

            e.preventDefault();

            try {
                if ($select.data('select2')) {
                    $select.select2('close');
                }
            } catch (e2) {
                /* abaikan */
            }

            rSaveRow($row);
        });

    /* setiap dropdown Select2 grid dibuka -> fokus kotak search */
    $(document).off('select2:open.returgrid', '.select2-hidden-accessible')
        .on('select2:open.returgrid', '.select2-hidden-accessible', function () {
            if (!rExists()) {
                return;
            }

            var $select = $(this);

            if (!$select.closest('#lpbGrid').length) {
                return;
            }

            rOpenSelect2($select);
        });

    /* ESC = tutup dropdown Select2 dulu, lalu batalkan baris editor */
    if (!window.returGridEscCaptureBound) {
        window.returGridEscCaptureBound = true;

        window.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape' || !rExists()) {
                return;
            }

            if ($('.select2-container--open').length) {
                return; /* biarkan Select2 menutup dropdown-nya */
            }

            var $draft = rBody().children('tr.lpb-row-draft').last();

            if (!$draft.length) {
                return;
            }

            e.preventDefault();
            rCancelEditor($draft);
        }, true);
    }

    /* shortcut global: Ctrl+Q / Alt+N tambah, Ctrl+D hapus, Ctrl+E edit */
    $(document).off('keydown.returgridshortcut').on('keydown.returgridshortcut', function (e) {
        if (!rExists()) {
            return;
        }

        if ((e.ctrlKey || e.metaKey) && !e.altKey) {
            var key = String(e.key || '').toLowerCase();

            if (key === 'q') {
                e.preventDefault();
                rAddDraft();
                return;
            }

            if (key === 'd') {
                e.preventDefault();
                rDeleteChecked();
                return;
            }

            if (key === 'e') {
                e.preventDefault();
                rEditSelectedRow();
                return;
            }
        }

        if (e.altKey && !e.ctrlKey && String(e.key || '').toLowerCase() === 'n') {
            e.preventDefault();
            rAddDraft();
            return;
        }

        /* spasi pada baris tersimpan = centang / batal centang (pola LPB) */
        if (e.key === ' ' || e.key === 'Spacebar') {
            if ($(e.target).is('input, textarea, select, button, a, i, .select2-search__field')) {
                return;
            }

            var $row = $(e.target).closest('tr.lpb-row-saved');

            if (!$row.length) {
                return;
            }

            var $check = $row.find('.row-check');

            if ($check.length) {
                e.preventDefault();
                $check.prop('checked', !$check.prop('checked')).trigger('change');
            }
        }
    });

    /* TAB dari field terakhir header (Tanggal) langsung masuk ke grid */
    $(document).off('keydown.returgridtab', '#docdate')
        .on('keydown.returgridtab', '#docdate', function (e) {
            if (e.key === 'Tab' && !e.shiftKey) {
                e.preventDefault();
                rAddDraft();
            }
        });


    /* ------------------------------------------------------------------ */
    /* INIT                                                               */
    /* ------------------------------------------------------------------ */
    $(function () {
        if (!rExists()) {
            return;
        }

        if (window.bootstrap && window.bootstrap.Tooltip) {
            $('.header-actions [data-bs-toggle="tooltip"]').each(function () {
                if (!window.bootstrap.Tooltip.getInstance(this)) {
                    new window.bootstrap.Tooltip(this, { placement: 'bottom', container: 'body' });
                }
            });
        }

        $('#btnReturDetailAdd').off('click.returgrid').on('click.returgrid', function () {
            rAddDraft();
        });

        $('#btnReturDetailDelete').off('click.returgrid').on('click.returgrid', function () {
            rDeleteChecked();
        });

        $('#lpbGridSearch').off('input.returgrid').on('input.returgrid', function () {
            returState.search = $(this).val();
            rApply();
        });

        $('#lpbGrid thead').off('click.returgrid', 'th.lpb-sortable')
            .on('click.returgrid', 'th.lpb-sortable', function () {
                var key = $(this).data('key');

                if (!key) {
                    return;
                }

                if (returState.sort.key === key) {
                    returState.sort.dir = (returState.sort.dir === 'asc') ? 'desc' : 'asc';
                } else {
                    returState.sort.key = key;
                    returState.sort.dir = 'asc';
                }

                rApply();
            });

        $('#lpbGrid thead').off('change.returgrid', '#checkAll')
            .on('change.returgrid', '#checkAll', function () {
                rBody().find('.row-check').prop('checked', this.checked).trigger('change');
            });

        rBody().off('change.returgrid', '.row-check')
            .on('change.returgrid', '.row-check', function () {
                $(this).closest('tr').toggleClass('lpb-row-checked', this.checked);
                rTotals();
            });

        rBody().off('click.returgrid', 'tr.lpb-row-saved')
            .on('click.returgrid', 'tr.lpb-row-saved', function (e) {
                if ($(e.target).is('input, button, a, i, .lpb-btn')) {
                    return;
                }

                var $check = $(this).find('.row-check');

                if ($check.length) {
                    $check.prop('checked', !$check.prop('checked')).trigger('change');
                }
            });

        rBody().off('click.returgrid', '.lpb-btn-edit')
            .on('click.returgrid', '.lpb-btn-edit', function (e) {
                e.preventDefault();
                e.stopPropagation();
                rEditRow($(this).closest('tr').attr('data-idurut'));
            });

        /* tampilkan empty state dulu, lalu muat baris dari server */
        rApply();

        rLoadRows(function () {
            rApply();
        });
    });

    /* dipakai oleh atribut onclick pada view */
    window.returGridAddDraft = function () {
        rAddDraft();
    };

    window.returGridDeleteChecked = function () {
        rDeleteChecked();
    };
})(jQuery);

