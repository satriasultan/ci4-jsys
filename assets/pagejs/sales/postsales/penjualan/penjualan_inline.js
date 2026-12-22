/* =========================================================================
 * INLINE DETAIL ENTRY - PENJUALAN
 * -------------------------------------------------------------------------
 * Grid detail diinput langsung pada baris di dalam tfoot #tabpenjualandtl,
 * mengikuti pola grid inline Sales Order (v_add_salesorder / salesorder.js):
 *   - tombol toolbar   : #btnAddDetail / #btnUpdateDetail / #btnDeleteDetail
 *   - tombol baris     : .pj-row-btn-edit / .pj-row-btn-delete
 *   - tombol input baris: .pj-inline-save / .pj-inline-cancel
 *   - baris ADD        : panel di tfoot #pjInlineFoot (pilih sumber SO / SJ)
 *   - baris EDIT       : panel inline menempel tepat di bawah baris yang
 *                        dicentang (tbody), jadi konteks baris tetap terlihat
 *
 * Endpoint yang dipakai (sudah tersedia di PostSales):
 *   sales/postsales/savePenjualanDetail   (ADD dari SO/SJ, EDIT per baris)
 *   sales/postsales/get_penjualan_detail  (data baris untuk mode edit)
 *   sales/postsales/delete_penjualan_detail
 *   sales/postsales/stock_penjualan_item
 *   sales/postsales/list_so_penjualan
 *   api/globalmodule/list_sj
 * ========================================================================= */

var PJ_NUM_HINT = 'Gunakan titik (.) untuk desimal, maksimal 4 angka di belakang koma';

/* Baris input ADD memakai tfoot; baris EDIT menempel di tbody (baris terpilih) */
function pjInlineFoot() {
    return $('#pjInlineFoot');
}

function pjInlineActiveRow() {
    var $edit = pjInlineEditRows();
    if ($edit.length) return $edit.first();
    return pjInlineFootRow();
}

/* Baris edit inline yang menempel pada baris terpilih (tbody) */
function pjInlineEditRows() {
    return $('#tabpenjualandtl tbody tr.pj-inline-row-edit');
}

/* Baris input ADD (panel pilih sumber SO / SJ) di tfoot */
function pjInlineFootRow() {
    return pjInlineFoot().find('tr.pj-inline-row').first();
}

/* Cari baris tabel (tbody) berdasarkan uniqueid detail */
function pjInlineFindRow(uniqueid) {
    var key    = $.trim(String(uniqueid || ''));
    var $found = $();

    if (key === '') return $found;

    $('#tabpenjualandtl tbody tr').each(function () {
        var $tr = $(this);

        if ($.trim(String($tr.find('.row-check').val() || '')) === key) {
            $found = $tr;
            return false;
        }
    });

    return $found;
}

function pjInlineFormatNum(value) {
    var num = convertToDbNumber((value === undefined || value === null) ? '' : value);

    // Nilai kosong / nol ditampilkan kosong (bukan "0.0000")
    if (num === 0 || !isFinite(num)) return '';

    return salesFormatNumber(num, SALES_DECIMAL_DIGITS);
}

function pjInlineSetNum($input, value) {
    if (!$input || !$input.length) return;
    $input.val(pjInlineFormatNum(value));
}

/* No. Jurnal dari prefix / infix / suffix (pola salesorder) */
function pjInlineDocno() {
    var prefix = $.trim($('#prefix').val() || '');
    var infix  = $.trim($('#infix').val() || '');
    var suffix = $.trim($('#suffix').val() || '');

    if (prefix === '' && infix === '' && suffix === '') return '';

    return prefix + '/' + infix + '/' + suffix;
}

/* Kode customer terpilih (untuk filter SO / SJ) */
function pjInlineCustomerCode() {
    var data = $('#kdcustomer').select2('data');

    if (data && data.length > 0) {
        return $.trim(data[0].kdcustomer || data[0].id || '');
    }

    return $.trim($('#kdcustomer').val() || '');
}

/* Sembunyikan pesan empty state selama baris input inline terbuka */
function pjInlineSyncEmptyState() {
    var $table = $('#tabpenjualandtl');
    if (!$table.length) return;

    $table.toggleClass('pj-has-draft', pjInlineActiveRow().length > 0);
}

function pjInlineDestroySelects($tr) {
    $tr.find('select').each(function () {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy');
        }
    });
}

function pjInlineRemoveRow() {
    var $tr = pjInlineActiveRow();
    if (!$tr.length) return;

    var $host = $tr.data('hostRow');
    if ($host && $host.length) {
        $host.removeClass('pj-row-editing');
    }

    pjInlineDestroySelects($tr);
    $tr.remove();

    pjInlineSyncEmptyState();
}

/* Pasang nilai awal pada select2 tanpa harus menunggu AJAX */
function pjInlineSetSelectValue($sel, value, text) {
    if (!$sel || !$sel.length) return;

    value = $.trim(value === undefined || value === null ? '' : String(value));

    if (value === '' || value.toUpperCase() === 'NULL') {
        $sel.val(null).trigger('change');
        return;
    }

    if ($sel.find('option').filter(function () { return $(this).val() === value; }).length === 0) {
        $sel.append(new Option(text || value, value, true, true));
    }

    $sel.val(value).trigger('change');
}

/* -------------------------------------------------------------------------
 * FORMAT ITEM — pola kolom Item SO / Item DO pada Delivery Order
 * (kode barang tebal + nama barang di bawahnya)
 * ---------------------------------------------------------------------- */
function pjInlineFormatItem(repo) {
    if (repo.loading) return repo.text;

    var kode = $.trim(repo.idbarang || repo.id || '');
    var nama = $.trim(repo.nmbarang || '');

    if (nama === '' || nama === kode) {
        return $('<div></div>').text(kode);
    }

    return $('<div></div>')
        .append($('<strong></strong>').text(kode))
        .append($('<small class="text-muted d-block"></small>').text(nama));
}

function pjInlineFormatItemSelection(repo) {
    return $.trim(repo.idbarang || repo.id || repo.text || '');
}

/* Sel item: kode barang (tebal) + nama barang (kecil) dalam satu sel */
function pjInlineItemCell(kode, nama) {
    kode = $.trim(kode || '');
    nama = $.trim(nama || '');

    var $td = $('<td class="pj-col-item-cell"></td>');

    if (kode === '') {
        return $td.append('<span class="text-muted">-</span>');
    }

    $td.append($('<div></div>').append($('<strong></strong>').text(kode)));

    if (nama !== '' && nama !== kode) {
        $td.append($('<small class="text-muted d-block"></small>').text(nama));
    }

    $td.attr('title', (nama !== '' ? kode + ' - ' + nama : kode));

    return $td;
}

/* -------------------------------------------------------------------------
 * PANEL INPUT INLINE — pola panel berlabel pada addSalesOrder
 * (setiap field punya label, grid otomatis turun ke bawah)
 * ---------------------------------------------------------------------- */
function pjInlineField(label, content, extraClass) {
    var $wrap = $('<div class="pj-if' + (extraClass ? ' ' + extraClass : '') + '"></div>');

    $wrap.append($('<label></label>').text(label));
    $wrap.append(content);

    return $wrap;
}

/* Judul panel inline + tombol simpan / batal */
function pjInlinePanelHead(title, icon, color) {
    var $head = $('<div class="pj-inline-head"></div>');

    $head.append('<span><i class="fa ' + icon + '" style="color:' + color + '"></i> ' + title + '</span>');
    $head.append($('<span class="pj-inline-actions"></span>')
        .append('<button type="button" class="pj-inline-btn pj-inline-save" title="Simpan baris (Enter)"><i class="fa fa-check"></i></button> ')
        .append('<button type="button" class="pj-inline-btn pj-inline-cancel" title="Batal (Esc)"><i class="fa fa-times"></i></button>'));

    return $head;
}

/* Bungkus grid field menjadi satu baris tabel (colspan seluruh kolom) */
function pjInlinePanel($grid, title, icon, color, rowClass) {
    var $panel = $('<div class="pj-inline-panel"></div>')
        .append($grid)
        .append(pjInlinePanelHead(title, icon, color));

    return $('<tr class="pj-inline-row ' + (rowClass || 'table-warning') + '"></tr>')
        .append($('<td colspan="16" class="pj-inline-panel-cell"></td>').append($panel));
}

function pjInlineFocusSj($tr) {
    if (!$tr || !$tr.length) return;

    setTimeout(function () {
        var $sj = $tr.find('select.pj-inline-sj');
        var $so = $tr.find('select.pj-inline-so');

        if ($sj.length && $sj.data('select2')) {
            $sj.select2('open');
        } else if ($so.length && $so.data('select2')) {
            $so.select2('open');
        }
    }, 50);
}

function pjInlineFocusGudang($tr) {
    if (!$tr || !$tr.length) return;

    setTimeout(function () {
        var $gudang = $tr.find('select.pj-inline-gudang');
        if (!$gudang.length) return;

        if ($gudang.data('select2')) {
            $gudang.select2('open');
        } else {
            $gudang.focus();
        }
    }, 50);
}

/* -------------------------------------------------------------------------
 * SELECT2 PADA BARIS INLINE
 * ---------------------------------------------------------------------- */

/* Dropdown No. SJ (sumber detail dari surat jalan) */
function pjInlineInitSjSelect($tr) {
    var $sj = $tr.find('select.pj-inline-sj');
    if (!$sj.length) return;

    $sj.select2({
        placeholder: 'Pilih No. SJ',
        allowClear: true,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_sj',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    _paramglobalcust_: pjInlineCustomerCode(),
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                return {
                    results: data.items || [],
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: (typeof formatSJ === 'function') ? formatSJ : undefined,
        templateSelection: (typeof formatSJSelection === 'function') ? formatSJSelection : undefined
    }).on('select2:select', function () {
        // SO dan SJ tidak boleh dipilih bersamaan (validasi server: XOR)
        $tr.find('select.pj-inline-so').val(null).trigger('change');
    });
}

/* Dropdown No. SO (sumber detail dari sales order) */
function pjInlineInitSoSelect($tr) {
    var $so = $tr.find('select.pj-inline-so');
    if (!$so.length) return;

    $so.select2({
        placeholder: 'Pilih No. SO',
        allowClear: true,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'sales/postsales/list_so_penjualan',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _branchid_: $.trim($('#cabang').val() || ''),
                    _paramglobal_: '',
                    _paramglobalcust_: pjInlineCustomerCode(),
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                return {
                    results: data.items || [],
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: (typeof formatSO === 'function') ? formatSO : undefined,
        templateSelection: (typeof formatSOSelection === 'function') ? formatSOSelection : undefined
    }).on('select2:select', function () {
        // SO dan SJ tidak boleh dipilih bersamaan (validasi server: XOR)
        $tr.find('select.pj-inline-sj').val(null).trigger('change');
    });
}


/* Dropdown Principal (mode edit) */
function pjInlineInitPrincipalSelect($tr) {
    var $principal = $tr.find('select.pj-inline-principal');
    if (!$principal.length) return;

    $principal.select2({
        placeholder: 'Principal',
        allowClear: true,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_principal',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                return {
                    results: data.items || [],
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: (typeof formatPrincipal === 'function') ? formatPrincipal : undefined,
        templateSelection: (typeof formatPrincipalSelection === 'function') ? formatPrincipalSelection : undefined
    });
}

/* Dropdown Gudang / lokasi asal (mode edit) */
function pjInlineInitGudangSelect($tr) {
    var $gudang = $tr.find('select.pj-inline-gudang');
    if (!$gudang.length) return;

    $gudang.select2({
        placeholder: 'Gudang',
        allowClear: true,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_mlocation',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                return {
                    results: data.items || [],
                    pagination: {
                        more: (params.page * 30) < (data.total_count || 0)
                    }
                };
            },
            cache: false
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: (typeof formatLocation === 'function') ? formatLocation : undefined,
        templateSelection: (typeof formatLocationSelection === 'function') ? formatLocationSelection : undefined
    }).on('change', function () {
        pjInlineScheduleStock($tr);
    });
}


/* Dropdown Batch / Specification (mode edit) */
function pjInlineInitSpecSelect($tr) {
    var $spec = $tr.find('select.pj-inline-spec');
    if (!$spec.length) return;

    $spec.select2({
        placeholder: 'Batch / Spec',
        allowClear: true,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_batch_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    _paramglobal_: '',
                    _parameterx_: $.trim(String($tr.data('idbarang') || '')),
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                var results = $.map(data.items || [], function (item) {
                    return {
                        id: item.batch,
                        text: item.batch,
                        batch: item.batch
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
        escapeMarkup: function (markup) {
            return markup;
        }
    }).on('change', function () {
        pjInlineScheduleStock($tr);
    });
}

/* Dropdown Item / barang yang dijual (pola Item DO pada Delivery Order) */
function pjInlineInitItemSelect($tr) {
    var $item = $tr.find('select.pj-inline-item');
    if (!$item.length) return;

    $item.select2({
        placeholder: 'Cari / pilih barang',
        allowClear: false,
        minimumInputLength: 2,
        width: '100%',
        dropdownParent: $(document.body),
        ajax: {
            url: HOST_URL + 'api/globalmodule/list_item',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    _search_: params.term,
                    _page_: params.page || 1,
                    _draw_: true,
                    _start_: 1,
                    _perpage_: 30,
                    /* _pagesize_ mengaktifkan mode paginasi list_item
                       (LIMIT/OFFSET) supaya tidak menarik seluruh master barang */
                    _pagesize_: 30,
                    _paramglobal_: '',
                    _parameterx_: '',
                    term: params.term
                };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;

                return {
                    results: (data && data.items) ? data.items : [],
                    pagination: { more: !!(data && data.more) }
                };
            },
            cache: false
        },
        escapeMarkup: function (markup) {
            return markup;
        },
        templateResult: pjInlineFormatItem,
        templateSelection: pjInlineFormatItemSelection
    }).on('select2:select', function (e) {
        var data = e.params.data || {};
        var kode = $.trim(data.idbarang || data.id || '');
        var nama = $.trim(data.nmbarang || '');
        var unit = $.trim(data.unit || '');

        $(this).find('option:selected').attr('data-nm', nama);

        /* Item baru = barang yang dijual → stok gudang & batch dibaca ulang */
        $tr.data('idbarang', kode);
        $tr.data('nmbarang', nama);
        $tr.data('unit', unit);

        if (unit !== '') {
            $tr.find('[data-field="unit"]').val(unit);
        }

        /* Batch / spec milik barang sebelumnya tidak berlaku lagi.
           Trigger change sekaligus memuat ulang stok (pjInlineInitSpecSelect). */
        $tr.find('select.pj-inline-spec').val(null).trigger('change');

        /* Stok gudang langsung dibaca ulang untuk barang yang baru dipilih */
        pjInlineScheduleStock($tr);
    });
}

/* Stok gudang pada baris (dipakai validasi qty saat mode edit).
   Dibaca otomatis ulang setiap gudang / spec / barang / qty / keterangan
   berubah, sehingga angka stok di panel inline selalu mengikuti kondisi
   stock gudang terbaru. */
function pjInlineLoadStock($tr) {
    var $stok = $tr.find('[data-field="stok"]');
    if (!$stok.length) return;

    /* Barang yang dijual: dropdown Item lebih diutamakan daripada data baris
       (barang dapat diganti pada mode edit). */
    var idbarang = $.trim(String($tr.find('select.pj-inline-item').val() || $tr.data('idbarang') || ''));
    var idgudang = $.trim($tr.find('select.pj-inline-gudang').val() || '');
    var idspec   = $.trim($tr.find('select.pj-inline-spec').val() || '');

    if (idspec === '' || idspec.toUpperCase() === 'NULL') {
        idspec = '';
    }

    $tr.data('stock', null);
    $stok.val('');
    $stok.removeClass('text-danger is-invalid').removeAttr('title');

    if (idbarang === '' || idgudang === '') return;

    /* Penanda request: respons lama (gudang/spec sebelumnya) tidak boleh
       menimpa angka stok yang terbaru. */
    var token = (parseInt($tr.data('stockReq') || 0, 10) || 0) + 1;
    $tr.data('stockReq', token);

    $.ajax({
        url: HOST_URL + 'sales/postsales/stock_penjualan_item',
        type: 'POST',
        dataType: 'json',
        data: { idbarang: idbarang, idgudang: idgudang, idspec: idspec }
    }).done(function (res) {
        if ($tr.data('stockReq') !== token) return;   // sudah usang

        var total = parseFloat((res && res.total != null) ? res.total : 0) || 0;
        $tr.data('stock', total);
        $stok.val(salesFormatNumber(total, SALES_DECIMAL_DIGITS));
        pjInlineStockNote($tr);
    }).fail(function () {
        if ($tr.data('stockReq') !== token) return;
        $stok.val('');
    });
}

/* Keterangan otomatis stok: tandai bila qty melebihi stok gudang.
   Dipanggil setiap stok selesai dibaca / qty berubah. */
function pjInlineStockNote($tr) {
    var $stok = $tr.find('[data-field="stok"]');
    if (!$stok.length) return;

    var stock = $tr.data('stock');
    if (stock === null || stock === undefined) return;

    var qty   = convertToDbNumber($tr.find('[data-field="qty"]').val() || '');
    var tersedia = parseFloat(stock) || 0;
    var kurang   = qty > tersedia;

    $stok.toggleClass('text-danger', kurang).toggleClass('is-invalid', kurang);

    if (kurang) {
        $stok.attr('title', 'Qty melebihi stok gudang (tersedia '
            + salesFormatNumber(tersedia, SALES_DECIMAL_DIGITS) + ')');
    } else {
        $stok.removeAttr('title');
    }
}

/* Jadwalkan pembacaan ulang stok (debounce) agar tidak spam request
   ketika qty / keterangan diketik. */
var pjInlineStockTimer = null;
function pjInlineScheduleStock($tr) {
    if (!$tr || !$tr.length) return;

    if (pjInlineStockTimer) clearTimeout(pjInlineStockTimer);

    pjInlineStockTimer = setTimeout(function () {
        pjInlineStockTimer = null;
        pjInlineLoadStock($tr);
    }, 300);
}

/* -------------------------------------------------------------------------
 * HITUNG NILAI BARIS: (Qty x Harga) - Multi Disc%
 * ---------------------------------------------------------------------- */
function pjInlineRecalc($tr) {
    if (!$tr || !$tr.length) return;

    var qty       = convertToDbNumber($tr.find('[data-field="qty"]').val() || '');
    var harga     = convertToDbNumber($tr.find('[data-field="harga"]').val() || '');
    var multidisc = convertToDbNumber($tr.find('[data-field="multidisc"]').val() || '');
    var nilai     = qty * harga * (1 - ((multidisc || 0) / 100));

    pjInlineSetNum($tr.find('[data-field="nilai"]'), nilai);
}


/* -------------------------------------------------------------------------
 * BARIS INPUT ADD: pilih No. SJ atau No. SO, lalu seluruh item ditarik server.
 * Tampilan memakai panel berlabel (pola panel input addSalesOrder).
 * ---------------------------------------------------------------------- */
function pjInlineAddRow(focus) {
    var $foot = pjInlineFoot();
    if (!$foot.length) return $();

    /* Satu baris input aktif dalam satu waktu: baris edit (tbody) didahulukan */
    var $editOpen = pjInlineEditRows();
    if ($editOpen.length) {
        if (focus) $editOpen.first().find('[data-field="qty"]').focus();
        return $editOpen.first();
    }

    var $open = pjInlineFootRow();
    if ($open.length) {
        if (focus) pjInlineFocusSj($open);
        return $open;
    }

    var autoText = '<input type="text" class="form-control" data-preview="1" readonly tabindex="-1" placeholder="Otomatis dari SO / SJ">';
    var autoNum  = '<input type="text" class="form-control text-end" data-preview="1" readonly tabindex="-1" placeholder="-">';

    var $grid = $('<div class="pj-inline-grid"></div>')
        .append(pjInlineField('No. Sales Order', '<select class="pj-inline-so" style="width:100%"></select>', 'pj-if-span2'))
        .append(pjInlineField('No. Surat Jalan', '<select class="pj-inline-sj" style="width:100%"></select>', 'pj-if-span2'))
        .append(pjInlineField('Item SJ / DO', autoText, 'pj-if-span2'))
        .append(pjInlineField('Item', autoText, 'pj-if-span2'))
        .append(pjInlineField('Principal', autoText))
        .append(pjInlineField('Gudang', autoText))
        .append(pjInlineField('Spec / Batch', autoText))
        .append(pjInlineField('Satuan', autoText))
        .append(pjInlineField('Qty', autoNum))
        .append(pjInlineField('Harga', autoNum))
        .append(pjInlineField('Multi Disc (%)', autoNum))
        .append(pjInlineField('Nilai', autoNum))
        .append(pjInlineField('Keterangan', autoText, 'pj-if-span2'))
        .append(pjInlineField('Stok Gudang', autoNum))
        .append('<div style="grid-column:1/-1;font-size:11px;line-height:1.5;color:#64748b;">'
            + '<i class="fa fa-info-circle" style="color:#0284c7;margin-right:4px;"></i>'
            + 'Pilih <b>salah satu</b> (No. Sales Order atau No. Surat Jalan), lalu klik tombol '
            + '<b>&#10003;</b> / tekan <b>Enter</b> &mdash; seluruh item dari dokumen sumber otomatis '
            + 'ditarik ke Penjualan sesuai sisa outstanding-nya.'
            + '</div>');

    var $tr = pjInlinePanel($grid, 'Pilih Sumber Data (SO / SJ)', 'fa-download', '#16a34a', 'table-warning');

    $tr.attr('data-mode', 'ADD');
    $tr.data('mode', 'ADD');

    $foot.append($tr);

    pjInlineInitSjSelect($tr);
    pjInlineInitSoSelect($tr);
    pjInlineSyncEmptyState();

    if ($tr[0] && typeof $tr[0].scrollIntoView === 'function') {
        $tr[0].scrollIntoView({ block: 'nearest' });
    }

    if (focus) pjInlineFocusSj($tr);

    return $tr;
}

function pjInlineIsEmpty($tr) {
    if (!$tr || !$tr.length) return true;

    if (($tr.data('mode') || 'ADD') !== 'ADD') return false;

    return $.trim($tr.find('select.pj-inline-sj').val() || '') === ''
        && $.trim($tr.find('select.pj-inline-so').val() || '') === '';
}

/* Pratinjau baris SO/SJ pada baris draft (membantu sebelum simpan) */
function pjInlinePreview($tr) {
    if (!$tr || !$tr.length) return;

    var $sj = $tr.find('select.pj-inline-sj');
    var $so = $tr.find('select.pj-inline-so');

    var sjData = $sj.data('select2') ? $sj.select2('data') : null;
    var soData = $so.data('select2') ? $so.select2('data') : null;

    var label = '';

    if (sjData && sjData[0] && $.trim(sjData[0].id || '') !== '') {
        label = 'SJ: ' + $.trim(sjData[0].id || '');
    } else if (soData && soData[0] && $.trim(soData[0].id || '') !== '') {
        label = 'SO: ' + $.trim(soData[0].id || '');
    }

    /* Seluruh field pratinjau pada panel menampilkan keterangan sumber */
    $tr.find('[data-preview="1"]').val(label);
}


/* -------------------------------------------------------------------------
 * BARIS INPUT EDIT: Qty / Harga / Multi Disc / Keterangan / Principal /
 * Gudang / Spec dapat diubah langsung (item & satuan tetap readonly)
 * ---------------------------------------------------------------------- */
function pjInlineAddEditRow(data, $hostRow) {
    var $foot = pjInlineFoot();
    if (!$foot.length || !data) return $();

    var docnosj     = $.trim(data.docnosj || '');
    var docnoso     = $.trim(data.docnoso || '');
    var docnodo     = $.trim(data.docnodo || '');
    var idbarang    = $.trim(data.idbarang || '');
    var nmbarang    = $.trim(data.nmbarang || '');
    var idbarangref = $.trim(data.idbarangref || '');
    var nmbarangref = $.trim(data.nmbarangref || '');
    var unit        = $.trim(data.unit || '');
    var idprincipal = $.trim(data.idprincipal || '');
    var idgudang    = $.trim(data.idgudang || '');
    var idspec      = $.trim(data.idspec || '');

    /* Item: barang yang dijual (dapat diganti, pola Item DO) */
    var $itemSelect = $('<select class="pj-inline-item" style="width:100%"></select>');
    if (idbarang !== '') {
        $itemSelect.append($('<option></option>')
            .val(idbarang)
            .text(idbarang)
            .attr('data-nm', nmbarang)
            .prop('selected', true));
    }

    /* Item SJ / DO: barang menurut dokumen sumber (readonly).
       Draft lama belum menyimpan idbarangref -> pakai barang yang dijual. */
    var refKode = idbarangref !== '' ? idbarangref : idbarang;
    var refNama = idbarangref !== '' ? nmbarangref : nmbarang;
    var $refBox = $('<div class="pj-if-ro"></div>');

    if (refKode === '') {
        $refBox.append('<span class="text-muted">-</span>');
    } else {
        $refBox.append($('<strong></strong>').text(refKode));

        if (refNama !== '' && refNama !== refKode) {
            $refBox.append($('<small class="text-muted"></small>').text(refNama));
        }
    }

    /* Dokumen sumber: sc_tmp.penjualan_dtl tidak memiliki kolom docnosj,
       baris hasil Tarik DO menyimpan nomor DO pada docnodo. */
    var docRef = docnosj !== '' ? docnosj : docnodo;

    var $grid = $('<div class="pj-inline-grid"></div>')
        .append(pjInlineField('No. Sales Order', $('<input type="text" class="form-control" readonly tabindex="-1" placeholder="-">').val(docnoso), 'pj-if-span2'))
        .append(pjInlineField('No. SJ / DO', $('<input type="text" class="form-control" readonly tabindex="-1" placeholder="-">').val(docRef), 'pj-if-span2'))
        .append(pjInlineField('Item SJ / DO', $refBox, 'pj-if-span2'))
        .append(pjInlineField('Item', $itemSelect, 'pj-if-span2'))
        .append(pjInlineField('Principal', '<select class="pj-inline-principal" style="width:100%"></select>'))
        .append(pjInlineField('Gudang', '<select class="pj-inline-gudang" style="width:100%"></select>'))
        .append(pjInlineField('Spec / Batch', '<select class="pj-inline-spec" style="width:100%"></select>'))
        .append(pjInlineField('Satuan', '<input type="text" class="form-control" data-field="unit" readonly tabindex="-1" placeholder="-">'))
        .append(pjInlineField('Qty', '<input type="text" class="form-control jaccseparator text-end" data-field="qty" placeholder="0" inputmode="decimal" title="' + PJ_NUM_HINT + '">'))
        .append(pjInlineField('Harga', '<input type="text" class="form-control jaccseparator text-end" data-field="harga" placeholder="0" inputmode="decimal" title="' + PJ_NUM_HINT + '">'))
        .append(pjInlineField('Multi Disc (%)', '<input type="text" class="form-control jaccseparator text-end" data-field="multidisc" placeholder="0" inputmode="decimal" title="' + PJ_NUM_HINT + '">'))
        .append(pjInlineField('Nilai', '<input type="text" class="form-control text-end" data-field="nilai" readonly tabindex="-1" placeholder="0" title="Nilai dihitung otomatis">'))
        .append(pjInlineField('Keterangan', '<input type="text" class="form-control" data-field="description" maxlength="100" placeholder="Keterangan" style="text-transform:uppercase">', 'pj-if-span2'))
        .append(pjInlineField('Stok Gudang', '<input type="text" class="form-control text-end" data-field="stok" readonly tabindex="-1" placeholder="-">'));

    var $tr = pjInlinePanel($grid, 'Edit Baris Detail', 'fa-pencil', '#d97706', 'table-info');

    $tr.attr('data-mode', 'EDIT');
    $tr.data('mode', 'EDIT');
    $tr.data('idurut', data.idurut || '');
    $tr.data('uniqueid', data.uniqueid || '');
    $tr.data('editFor', $.trim(String(data.uniqueid || '')));
    $tr.data('idbarang', idbarang);
    $tr.data('nmbarang', nmbarang);
    $tr.data('unit', unit);
    $tr.data('idbarangref', idbarangref);
    $tr.data('docnosj', docnosj);
    $tr.data('docnoso', docnoso);

    /* Baris edit menempel tepat di bawah baris yang dicentang (tbody).
       Fallback ke tfoot bila baris sumber tidak ditemukan di tabel. */
    $tr.addClass('pj-inline-row-edit');

    if ($hostRow && $hostRow.length) {
        $tr.data('hostRow', $hostRow);
        $hostRow.addClass('pj-row-editing').after($tr);
    } else {
        $foot.append($tr);
    }

    pjInlineInitPrincipalSelect($tr);
    pjInlineInitGudangSelect($tr);
    pjInlineInitSpecSelect($tr);
    pjInlineInitItemSelect($tr);

    pjInlineSetSelectValue($tr.find('select.pj-inline-principal'), idprincipal, idprincipal);
    pjInlineSetSelectValue($tr.find('select.pj-inline-gudang'), idgudang, idgudang);
    pjInlineSetSelectValue($tr.find('select.pj-inline-spec'), idspec, idspec);

    $tr.find('[data-field="unit"]').val(unit);
    pjInlineSetNum($tr.find('[data-field="qty"]'), data.qty);
    pjInlineSetNum($tr.find('[data-field="harga"]'), data.harga);
    pjInlineSetNum($tr.find('[data-field="multidisc"]'), data.multidisc);
    pjInlineSetNum($tr.find('[data-field="nilai"]'), data.nilai);
    $tr.find('[data-field="description"]').val($.trim(data.description || ''));

    pjInlineLoadStock($tr);
    pjInlineSyncEmptyState();

    setTimeout(function () {
        if ($tr[0] && typeof $tr[0].scrollIntoView === 'function') {
            $tr[0].scrollIntoView({ block: 'nearest' });
        }
        $tr.find('[data-field="qty"]').focus().select();
    }, 60);

    return $tr;
}


/* Ambil data baris lalu buka baris edit inline pada baris terpilih (tbody) */
function pjInlineOpenEdit(uniqueid) {
    uniqueid = $.trim(String(uniqueid || ''));
    if (uniqueid === '') return;

    /* Baris ADD (tfoot) yang belum diisi dibuang; yang sudah terisi harus diselesaikan */
    var $openFoot = pjInlineFootRow();

    if ($openFoot.length) {
        if (!pjInlineIsEmpty($openFoot)) {
            Swal.fire({
                icon: 'info',
                title: 'Perhatian',
                text: 'Selesaikan atau batalkan baris input yang sedang aktif terlebih dahulu'
            });
            return;
        }

        pjInlineDestroySelects($openFoot);
        $openFoot.remove();
    }

    /* Hanya satu baris edit aktif. Bila baris lain sedang diedit,
       user harus menyelesaikan / membatalkannya lebih dulu. */
    var $editOpen = pjInlineEditRows().first();

    if ($editOpen.length) {
        if ($.trim(String($editOpen.data('editFor') || '')) === uniqueid) {
            $editOpen.find('[data-field="qty"]').focus().select();
            return;
        }

        Swal.fire({
            icon: 'info',
            title: 'Perhatian',
            text: 'Selesaikan atau batalkan baris edit yang sedang aktif terlebih dahulu'
        });
        return;
    }

    pjInlineSyncEmptyState();

    $.ajax({
        url: HOST_URL + 'sales/postsales/get_penjualan_detail',
        type: 'GET',
        data: { id: uniqueid },
        dataType: 'json',
        success: function (res) {
            if (!res || !res.status) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: (res && res.message) ? res.message : 'Data tidak ditemukan'
                });
                return;
            }

            pjInlineAddEditRow(res.data, pjInlineFindRow(uniqueid));
        },
        error: function (xhr) {
            console.error(xhr.responseText);
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Data detail tidak dapat dimuat'
            });
        }
    });
}

/* -------------------------------------------------------------------------
 * DATA YANG DIKIRIM SAAT SIMPAN
 * ---------------------------------------------------------------------- */
function pjInlinePayload($tr) {
    var mode      = $tr.data('mode') || 'ADD';
    var qty       = convertToDbNumber($tr.find('[data-field="qty"]').val() || '');
    var harga     = convertToDbNumber($tr.find('[data-field="harga"]').val() || '');
    var multidisc = convertToDbNumber($tr.find('[data-field="multidisc"]').val() || '');
    var nilai     = qty * harga * (1 - ((multidisc || 0) / 100));

    return {
        mode:        mode,
        idurut:      $.trim(String($tr.data('idurut') || '')),
        uniqueid:    $.trim(String($tr.data('uniqueid') || '')),
        idbarang:    $.trim(String($tr.find('select.pj-inline-item').val() || $tr.data('idbarang') || '')),
        nmbarang:    $.trim(String($tr.data('nmbarang') || '')),
        unit:        $.trim(String($tr.data('unit') || '')),
        idbarangref: $.trim(String($tr.data('idbarangref') || '')),
        docnosj:     $.trim($tr.find('select.pj-inline-sj').val() || $tr.data('docnosj') || ''),
        docnoso:     $.trim($tr.find('select.pj-inline-so').val() || $tr.data('docnoso') || ''),
        qty:         qty,
        harga:       harga,
        multidisc:   multidisc,
        nilai:       Math.round(nilai * 10000) / 10000,
        description: $.trim($tr.find('[data-field="description"]').val() || ''),
        idprincipal: $.trim($tr.find('select.pj-inline-principal').val() || ''),
        idgudang:    $.trim($tr.find('select.pj-inline-gudang').val() || ''),
        idspec:      $.trim($tr.find('select.pj-inline-spec').val() || '')
    };
}

/* Data header yang ikut dikirim saat menyimpan detail */
function pjInlineHeaderFormData() {
    var fd = new FormData();

    var customerData = $('#kdcustomer').select2('data');
    var kdcustomer = '';
    var nmcustomer = '';

    if (customerData && customerData.length > 0) {
        kdcustomer = customerData[0].kdcustomer || customerData[0].id || '';
        nmcustomer = customerData[0].nmcustomer || customerData[0].text || '';
    }

    var customerDelivData = $('#kdcustomerdeliv').select2('data');
    var kdcustomerdeliv = '';
    var nmcustomerdeliv = '';

    if (customerDelivData && customerDelivData.length > 0) {
        kdcustomerdeliv = customerDelivData[0].kdcustomer || customerDelivData[0].id || '';
        nmcustomerdeliv = customerDelivData[0].nmcustomer || customerDelivData[0].text || '';
    }

    fd.set('docno', pjInlineDocno());
    fd.set('cabang', $('#cabang').val() || '');
    fd.set('docdate', $('#docdate').val() || '');
    fd.set('jthtempo', convertToDbNumber($('#jthtempo').val()));
    fd.set('kdcustomer', kdcustomer);
    fd.set('nmcustomer', nmcustomer);
    fd.set('kdcustomerdeliv', kdcustomerdeliv);
    fd.set('nmcustomerdeliv', nmcustomerdeliv);
    fd.set('kdsalesman', $('#kdsalesman').val() || '');
    fd.set('isinclusive', $('#isinclusive').is(':checked') ? 'YES' : 'NO');
    fd.set('isopenprice', $('#isopenprice').is(':checked') ? 'YES' : 'NO');
    fd.set('alamatcustomer', $('#alamatcustomer').val() || '');
    fd.set('alamatcustomerdeliv', $('#alamatcustomerdeliv').val() || '');
    fd.set('gradecustomer', $('#gradecustomer').val() || '');
    fd.set('idtax', $('#idtax').val() || '');
    fd.set('currcode', $('#currcode').val() || '');
    fd.set('kurs', convertToDbNumber($('#kurs').val()));
    fd.set('keterangan', $('#keterangan').val() || '');
    fd.set('carabayar', $('#carabayar').val() || '');

    return fd;
}


/* -------------------------------------------------------------------------
 * SIMPAN BARIS INLINE
 * ---------------------------------------------------------------------- */
function pjInlineSave($tr) {
    if (!$tr || !$tr.length) return;

    var p = pjInlinePayload($tr);
    var isEdit = (p.mode === 'EDIT');

    if (isEdit) {
        if (!p.idbarang) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Item (barang yang dijual) wajib dipilih'
            });
            return;
        }

        if (!p.qty || p.qty <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Qty wajib diisi dan harus lebih besar dari 0'
            });
            $tr.find('[data-field="qty"]').focus();
            return;
        }

        if (!p.idgudang) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Gudang wajib dipilih'
            });
            pjInlineFocusGudang($tr);
            return;
        }

        var stock = $tr.data('stock');
        if (stock !== null && stock !== undefined && p.qty > (parseFloat(stock) || 0)) {
            Swal.fire({
                icon: 'warning',
                title: 'Stok tidak cukup',
                text: 'Qty ' + salesFormatNumber(p.qty, SALES_DECIMAL_DIGITS) + ' melebihi stok gudang (' + salesFormatNumber(parseFloat(stock) || 0, SALES_DECIMAL_DIGITS) + ').'
            });
            return;
        }
    } else {
        // Server memakai aturan XOR: pilih salah satu SO atau SJ
        if ((p.docnosj !== '' && p.docnoso !== '') || (p.docnosj === '' && p.docnoso === '')) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Pilih salah satu: No. SO atau No. SJ (tidak boleh keduanya / kosong keduanya)'
            });
            pjInlineFocusSj($tr);
            return;
        }

        if (pjInlineCustomerCode() === '') {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Customer harus dipilih terlebih dahulu'
            });
            return;
        }
    }

    var docno = pjInlineDocno();
    if (docno === '' || $.trim($('#suffix').val() || '') === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'No. Jurnal belum terbentuk. Pilih Cabang / Job terlebih dahulu.'
        });
        return;
    }

    var formData = new FormData();
    pjInlineHeaderFormData().forEach(function (value, key) {
        formData.set(key, value);
    });

    formData.set('docno', docno);
    formData.set('idurut', p.idurut);
    formData.set('uniqueid', p.uniqueid);
    formData.set('docnoso', p.docnoso);
    formData.set('docnosj', p.docnosj);
    formData.set('idbarang', p.idbarang);
    formData.set('nmbarang', p.nmbarang);
    formData.set('idbarangref', p.idbarangref);
    formData.set('unit', p.unit);
    formData.set('qty', p.qty);
    formData.set('harga', p.harga);
    formData.set('multidisc', p.multidisc);
    formData.set('nilai', p.nilai);
    formData.set('description', p.description);
    formData.set('idprincipal', p.idprincipal);
    formData.set('idgudang', p.idgudang);
    formData.set('idspec', p.idspec);

    var $btn = $tr.find('.pj-inline-save').prop('disabled', true);

    $.ajax({
        url: HOST_URL + 'sales/postsales/savePenjualanDetail',
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,

        success: function (res) {
            if (!res || !res.success) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Gagal',
                    text: (res && res.message) ? res.message : 'Data gagal disimpan'
                });
                return;
            }

            // Header baru dibuat → muat ulang halaman (pola grid Sales Order)
            if (res.reload === true) {
                window.location.reload();
                return;
            }

            var isInfo = res.message && res.message.toLowerCase().indexOf('sudah ada') !== -1;

            Swal.fire({
                icon: isInfo ? 'info' : 'success',
                title: isInfo ? 'Tidak Ada Perubahan' : 'Berhasil',
                text: res.message || 'Data berhasil disimpan',
                timer: 1800,
                showConfirmButton: false
            });

            pjInlineRemoveRow();

            /* Mata uang & pajak header otomatis mengikuti header SO */
            if (res.so_head) {
                pjApplySoHeader(res.so_head);
            }

            if (typeof reload_table_penjualan_dtl === 'function') {
                reload_table_penjualan_dtl();
            }

            if (typeof documentReadable === 'function') {
                documentReadable();
            }

            /* Segarkan panel Referensi Sales Order setelah baris SO tersimpan */
            pjSoRefLoad();

            // siapkan baris kosong berikutnya untuk input cepat (khusus mode ADD)
            if (!isEdit) {
                pjInlineAddRow(false);
            }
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
            $btn.prop('disabled', false);
        }
    });
}


/* -------------------------------------------------------------------------
 * TOMBOL TOOLBAR DETAIL (menggantikan versi modal pada penjualan.js)
 * sales_shortcut.js memanggil btnInputDetail / btnUpdateDetail / btnDeleteDetail
 * ---------------------------------------------------------------------- */
function btnInputDetail() {
    var cabang = $.trim($('#cabang').val() || '');

    if (cabang === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Cabang harus dipilih terlebih dahulu'
        });

        if ($('#cabang').data('select2')) {
            $('#cabang').select2('open');
        }
        return;
    }

    if (pjInlineCustomerCode() === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Customer harus dipilih terlebih dahulu'
        });

        if ($('#kdcustomer').data('select2')) {
            $('#kdcustomer').select2('open');
        }
        return;
    }

    pjInlineAddRow(true);
}

function btnUpdateDetail() {
    var ids = (typeof getSelectedPenjualanDetail === 'function')
        ? getSelectedPenjualanDetail()
        : [];

    if (ids.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Pilih satu data yang akan diupdate'
        });
        return;
    }

    if (ids.length > 1) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Update hanya boleh satu data'
        });
        return;
    }

    pjInlineOpenEdit(ids[0]);
}

/* -------------------------------------------------------------------------
 * DATATABLE DETAIL (kolom Aksi + empty state + padding baris)
 * ---------------------------------------------------------------------- */
function pjInitDetailTable() {
    var table = $('#tabpenjualandtl');
    if (!table.length) return;

    if ($.fn.DataTable.isDataTable(table)) {
        table.DataTable().destroy();
    }

    table.DataTable({
        "processing": true,
        "serverSide": true,
        "language": $.extend({}, (typeof languageDatatable === 'function' ? languageDatatable() : {}), {
            "emptyTable": '<i class="fa fa-inbox"></i> Belum ada data detail. ' +
                'Klik tombol <b>+</b> (atau tekan <b>Alt+N</b>) untuk menambah barang.',
            "zeroRecords": '<i class="fa fa-filter"></i> Tidak ada baris yang cocok dengan pencarian.'
        }),
        "paging": false,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": false,
        "bFilter": true,
        "iDisplayLength": -1,
        "ajax": {
            "url": HOST_URL + 'sales/postsales/list_tmp_penjualan_dtl',
            "type": "POST",
            "dataFilter": function (data) {
                var json = jQuery.parseJSON(data);
                json.draw = json.dataTables.draw;
                json.recordsTotal = json.dataTables.recordsTotal;
                json.recordsFiltered = json.dataTables.recordsFiltered;
                json.data = json.dataTables.data;

                // Kolom Aksi tidak dikirim server: rapikan panjang baris
                // agar DataTables tidak memunculkan warning.
                if ($.isArray(json.data)) {
                    $.each(json.data, function (i, row) {
                        if (!$.isArray(row)) return;
                        while (row.length < 16) row.push('');
                    });
                }

                return JSON.stringify(json);
            }
        },
        "columnDefs": [
            {
                "targets": 0,
                "orderable": false,
                "searchable": false,
                "className": "text-center",
                "render": function (data, type, row) {
                    return '<input type="checkbox" class="row-check" value="' + row[0] + '">';
                }
            },
            {
                // Kolom Satuan: lebar minimum dijaga
                "targets": 8,
                "className": "pj-col-unit-cell"
            },
            {
                // Kolom Aksi: tombol update / hapus baris
                "targets": -1,
                "orderable": false,
                "searchable": false,
                "className": "text-center pj-col-aksi-cell",
                "render": function (data, type, row) {
                    if (type !== 'display') return '';

                    var id = (row && row[0] !== undefined && row[0] !== null) ? String(row[0]) : '';

                    if ($.trim(id) === '') return '';

                    return '<button type="button" class="pj-row-btn pj-row-btn-edit" data-id="' + id + '" title="Update baris">' +
                        '<i class="fa fa-pencil"></i></button> ' +
                        '<button type="button" class="pj-row-btn pj-row-btn-delete" data-id="' + id + '" title="Hapus baris">' +
                        '<i class="fa fa-trash"></i></button>';
                }
            }
        ]
    });
}


/* =========================================================================
 * REFERENSI SALES ORDER (read-only) PADA HEADER PENJUALAN
 * -------------------------------------------------------------------------
 * sc_tmp.penjualan / sc_trx.penjualan tidak memiliki kolom pocust,
 * ordernumber, nodp, delivdate, customerdestination, trader, enduser.
 * Nilainya dibaca dari sc_trx.salesorder milik SO yang detailnya sudah
 * ditarik ke dokumen ini (endpoint: sales/postsales/pjSoRef).
 * ========================================================================= */
/* =========================================================================
 * MATA UANG & PAJAK HEADER PENJUALAN OTOMATIS MENGIKUTI HEADER SO
 * -------------------------------------------------------------------------
 * Dipakai saat: tarik SO / DO, ganti pilihan No. SO pada panel referensi,
 * dan setelah simpan detail (respons server menyertakan so_head).
 * ========================================================================= */

/* Bentuk objek head dari baris referensi SO (pjSoRefRows) */
function pjSoHeadFromRow(row) {
    if (!row) return null;

    return {
        docno:       $.trim(String(row.docno || '')),
        currcode:    $.trim(String(row.currcode || '')).toUpperCase(),
        kurs:        parseFloat(row.kurs || 0) || 0,
        idtax:       $.trim(String(row.idtax || '')).toUpperCase(),
        isinclusive: $.trim(String(row.isinclusive || '')).toUpperCase()
    };
}

/* Set Mata Uang (select2 #currcode) + Nilai Tukar, dan Pajak (#idtax) */
function pjApplySoHeader(head) {
    if (!head) return;

    var currcode = $.trim(String(head.currcode || '')).toUpperCase();
    var idtax    = $.trim(String(head.idtax || '')).toUpperCase();
    var soKurs   = parseFloat(head.kurs || 0) || 0;

    /* Hanya terapkan bila header SO memiliki nilainya */
    if (currcode !== '' && $('#currcode').length) {
        var docdate = $('#docdate').val() || '';
        var url     = HOST_URL + 'api/globalmodule/list_currency' + '?var=' + encodeURIComponent(currcode);

        if (docdate) {
            url += '&docdate=' + encodeURIComponent(docdate);
        }

        $.ajax({
            type: 'GET',
            url: url,
            dataType: 'json'
        }).then(function (datax) {
            var c = (datax && datax.items && datax.items.length)
                ? datax.items[0]
                : { currcode: currcode, currname: currcode, kurs: 0 };

            /* Ganti pilihan mata uang header dengan mata uang SO */
            $('#currcode').empty();
            var option = new Option(c.currname || c.currcode, c.currcode, true, true);
            $(option).data('currency-data', c);
            $('#currcode').append(option).trigger('change');

            /* Kurs mengikuti SO bila ada, selain itu kurs currency tgl dokumen */
            var rate = (soKurs > 0) ? soKurs : (parseFloat(c.kurs || 0) || 1);
            if (typeof setJtsValue === 'function') {
                setJtsValue('[name="kurs"]', convertToDbNumber(rate));
            } else {
                $('#kurs').val(rate);
            }
        });
    }

    if (idtax !== '' && $('#idtax').length) {
        $.ajax({
            type: 'GET',
            url: HOST_URL + 'api/globalmodule/list_tax' + '?var=' + encodeURIComponent(idtax),
            dataType: 'json'
        }).then(function (datax) {
            var t = (datax && datax.items && datax.items.length)
                ? datax.items[0]
                : { idtax: idtax, nmtax: idtax };

            $('#idtax').empty();
            var option = new Option(t.nmtax || t.idtax, t.idtax, true, true);
            $('#idtax').append(option).trigger('change');
        });
    }
}

function pjSoRefFields() {
    return {
        pocust:              '#soRefPocust',
        ordernumber:         '#soRefOrdernumber',
        nodp:                '#soRefNodp',
        delivdate:           '#soRefDelivdate',
        customerdestination: '#soRefCustomerdestination',
        trader:              '#soRefTrader',
        enduser:             '#soRefEnduser'
    };
}

/* Isi field referensi sesuai nomor SO yang dipilih pada dropdown */
function pjSoRefFill(rows, docno) {
    var map   = pjSoRefFields();
    var found = null;

    $.each(rows || [], function (i, r) {
        if ($.trim(String((r && r.docno) || '')) === docno) {
            found = r;
            return false;
        }
    });

    $.each(map, function (key, sel) {
        if (!$(sel).length) return;

        var val = (found && found[key] !== undefined && found[key] !== null)
            ? $.trim(String(found[key]))
            : '';

        $(sel).val(val);
    });

    /* Mata uang & pajak header otomatis mengikuti SO yang dipilih */
    if (found) {
        pjApplySoHeader(pjSoHeadFromRow(found));
    }
}

/* Render dropdown No. SO + field referensinya */
function pjSoRefRender(rows) {
    var $pick = $('#soRefPick');

    rows = $.isArray(rows) ? rows : [];
    window.PJ_SO_REF_ROWS = rows;

    if (!$pick.length) return;

    var current = $.trim(String($pick.val() || ''));
    $pick.empty();

    if (!rows.length) {
        $pick.append(new Option('- belum ada SO yang ditarik -', ''));
        pjSoRefFill([], '');
        return;
    }

    $.each(rows, function (i, r) {
        var no = $.trim(String((r && r.docno) || ''));
        $pick.append(new Option(no, no));
    });

    var chosen = '';

    $.each(rows, function (i, r) {
        var no = $.trim(String((r && r.docno) || ''));
        if (chosen === '' && no === current) { chosen = no; }
    });

    if (chosen === '') {
        chosen = $.trim(String((rows[0] && rows[0].docno) || ''));
    }

    $pick.val(chosen);
    pjSoRefFill(rows, chosen);
}

/* Muat ulang referensi SO dari server (dipakai setelah tarik SO / DO) */
function pjSoRefLoad() {
    var docno = pjInlineDocno();

    if (docno === '' || !$('#soRefPick').length) return;

    $.ajax({
        url: HOST_URL + 'sales/postsales/pjSoRef',
        type: 'POST',
        dataType: 'json',
        data: { docno: docno },
        success: function (res) {
            if (res && res.success) {
                pjSoRefRender(res.rows || []);
            }
        }
    });
}

$(document).on('change', '#soRefPick', function () {
    pjSoRefFill(window.PJ_SO_REF_ROWS || [], $.trim(String($(this).val() || '')));
});

/* Draft yang sudah memiliki SO: saat halaman dibuka, Mata Uang & Pajak
   header langsung mengikuti SO terpilih. Ditunda sedikit agar inisialisasi
   header (select2 / data customer) selesai lebih dulu. */
$(function () {
    var rows = window.PJ_SO_REF_ROWS || [];
    if (!rows.length) return;

    setTimeout(function () {
        var $pick  = $('#soRefPick');
        var chosen = $pick.length ? $.trim(String($pick.val() || '')) : '';

        if (chosen === '') {
            chosen = $.trim(String((rows[0] && rows[0].docno) || ''));
        }

        pjSoRefFill(rows, chosen);
    }, 500);
});


/* -------------------------------------------------------------------------
 * EVENT BINDING
 * ---------------------------------------------------------------------- */
$(document).on('click', '#btnAddDetail', function (e) {
    e.preventDefault();
    btnInputDetail();
});

$(document).on('click', '#btnUpdateDetail', function (e) {
    e.preventDefault();
    btnUpdateDetail();
});

$(document).on('click', '#btnDeleteDetail', function (e) {
    e.preventDefault();

    if (typeof window.btnDeleteDetail === 'function') {
        window.btnDeleteDetail();
    }
});

// Tombol aksi per baris (update / hapus)
$(document).on('click', '#tabpenjualandtl tbody .pj-row-btn', function (e) {
    e.preventDefault();
    e.stopPropagation();

    var $btn = $(this);
    var $cb  = $btn.closest('tr').find('.row-check');

    if (!$cb.length) return;

    // Fokuskan pilihan pada baris ini saja
    $('#tabpenjualandtl tbody .row-check').not($cb).prop('checked', false);
    $cb.prop('checked', true).trigger('change');

    if ($btn.hasClass('pj-row-btn-edit')) {
        btnUpdateDetail();
    } else if (typeof window.btnDeleteDetail === 'function') {
        window.btnDeleteDetail();
    }
});

// Klik pada pesan empty state detail = buka baris input inline
$(document).on('click', '#tabpenjualandtl td.dataTables_empty', function () {
    btnInputDetail();
});

// Nilai dihitung ulang saat qty / harga / multi disc berubah
// (berlaku untuk baris ADD di tfoot maupun baris EDIT di tbody)
$(document).on('input change', '#tabpenjualandtl .pj-inline-row [data-field="qty"], #tabpenjualandtl .pj-inline-row [data-field="harga"], #tabpenjualandtl .pj-inline-row [data-field="multidisc"]', function () {
    var $tr = $(this).closest('tr');
    pjInlineRecalc($tr);

    /* Qty berubah → keterangan stok di-update & stok gudang dibaca ulang
       otomatis (mode edit) supaya angka stok selalu kondisi terbaru. */
    if ($(this).is('[data-field="qty"]')) {
        pjInlineStockNote($tr);
        pjInlineScheduleStock($tr);
    }
});

// Keterangan berubah → stok gudang juga dibaca ulang otomatis
$(document).on('input change', '#tabpenjualandtl .pj-inline-row [data-field="description"]', function () {
    var $tr = $(this).closest('tr');
    if (($tr.data('mode') || '') !== 'EDIT') return;
    pjInlineScheduleStock($tr);
});

// Pratinjau sumber data (SO / SJ) pada baris draft
$(document).on('select2:select', '#pjInlineFoot select.pj-inline-sj, #pjInlineFoot select.pj-inline-so', function () {
    pjInlinePreview($(this).closest('tr'));
});

// Bersihkan pratinjau saat pilihan sumber dikosongkan
$(document).on('select2:unselect', '#pjInlineFoot select.pj-inline-sj, #pjInlineFoot select.pj-inline-so', function () {
    pjInlinePreview($(this).closest('tr'));
});

$(document).on('click', '.pj-inline-save', function (e) {
    e.preventDefault();
    pjInlineSave($(this).closest('tr'));
});

$(document).on('click', '.pj-inline-cancel', function (e) {
    e.preventDefault();
    pjInlineRemoveRow();
});

// Enter = simpan baris, Esc = batalkan baris
// (berlaku untuk baris ADD di tfoot maupun baris EDIT di tbody)
$(document).on('keydown', '#tabpenjualandtl .pj-inline-row input, #tabpenjualandtl .pj-inline-row select', function (e) {
    if (e.key === 'Enter') {
        /* Dropdown (select2) menangani Enter sendiri saat daftar opsi terbuka */
        if ($(this).is('select')) {
            var s2 = $(this).data('select2');

            if (s2 && typeof s2.isOpen === 'function' && s2.isOpen()) {
                return;
            }
        }

        e.preventDefault();
        pjInlineSave($(this).closest('tr'));
    } else if (e.key === 'Escape') {
        e.preventDefault();
        pjInlineRemoveRow();
    }
});

/* Inisialisasi tabel detail setelah penjualan.js selesai membuat DataTable */
$(function () {
    pjInitDetailTable();
});

/* DataTables menggambar ulang tbody (search / reload) — baris edit inline
   ikut hilang, jadi pastikan state tabel (empty state) ikut disegarkan. */
$(document).on('draw.dt', function (e, s) {
    if (s && s.nTable && s.nTable.id === 'tabpenjualandtl') {
        if (!pjInlineActiveRow().length) {
            pjInlineSyncEmptyState();
        }
    }
});


/* =========================================================================
 * TARIK SO / DO -> PENJUALAN (modal Tarik SO / DO)
 * -------------------------------------------------------------------------
 * Sumber tarikan dipilih lewat radio: Delivery Order (DO) atau Sales Order (SO).
 * Tampilan & interaksi mengikuti halaman addDeliveryOrder
 * (v_add_deliveryorder_inline: modal "Tarik SO") — parent-child header
 * dan detail, pencarian, centang sebagian, lalu tarik ke inline detail.
 * Endpoint:
 *   DO: sales/postsales/pjListDO | pjListDODetail | pjPullDO
 *   SO: sales/postsales/pjListSO | pjListSODetail | pjPullSO
 * ========================================================================= */

var PJ_DO_URL = {
    list:   HOST_URL + 'sales/postsales/pjListDO',
    detail: HOST_URL + 'sales/postsales/pjListDODetail',
    pull:   HOST_URL + 'sales/postsales/pjPullDO'
};

var PJ_SO_URL = {
    list:   HOST_URL + 'sales/postsales/pjListSO',
    detail: HOST_URL + 'sales/postsales/pjListSODetail',
    pull:   HOST_URL + 'sales/postsales/pjPullSO'
};

var PJ_PICK_CACHE = {};

/* Sumber tarikan aktif: 'DO' (Delivery Order) atau 'SO' (Sales Order) */
function pjPickSrc() {
    var v = String($('input[name="doPickSrc"]:checked').val() || 'DO').toUpperCase();
    return (v === 'SO') ? 'SO' : 'DO';
}

function pjPickUrl() {
    return (pjPickSrc() === 'SO') ? PJ_SO_URL : PJ_DO_URL;
}

function pjPickCacheKey(no) {
    return pjPickSrc() + '|' + no;
}

/* Samakan judul / label / catatan modal dengan sumber yang dipilih */
function pjPickApplySrc() {
    var src = pjPickSrc();
    var isSO = (src === 'SO');

    $('#doPickTitle').text(isSO ? 'Tarik Sales Order' : 'Tarik Delivery Order');
    $('#doPickNoLabel').text(isSO ? 'No. SO' : 'No. DO');
    $('#doPickSumLabel').text(isSO ? 'Sisa Nilai' : 'Total');
    $('#doSearch').attr('placeholder', isSO ? 'Cari No. SO / Customer...' : 'Cari No. DO / Customer...');

    $('#doPickNote').html(isSO
        ? 'Klik baris SO untuk membuka detailnya, lalu centang detail yang mau ditarik (boleh sebagian). '
          + '<b>Sisa qty</b> = Qty SO dikurangi qty yang sudah masuk DO, dokumen penjualan ini, '
          + 'dokumen penjualan final, dan draft penjualan lain.'
        : 'Klik baris DO untuk membuka detailnya, lalu centang detail yang mau ditarik (boleh sebagian). '
          + '<b>Sisa qty</b> = Qty DO dikurangi qty yang sudah masuk SJ, '
          + 'dokumen penjualan ini, dan dokumen penjualan final.');

    $('#btnPullDO').html('<i class="fa fa-download"></i> Tarik ke Penjualan (<span id="doPickCount">0</span>)');
}

function pjDoTxt(v) {
    return $('<div>').text(v === undefined || v === null ? '' : String(v)).html();
}

function pjDoNum(v) {
    if (v === null || v === undefined || v === '') {
        return 0;
    }
    var n = parseFloat(String(v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function pjDoFmt(v, dec) {
    return salesFormatNumber(pjDoNum(v), (dec === undefined ? 2 : dec));
}

function pjDoDate(v) {
    var s = String(v || '').substring(0, 10);
    var p = s.split('-');
    return (p.length === 3) ? (p[2] + '-' + p[1] + '-' + p[0]) : s;
}

/* Label status dokumen sumber tarikan (SO / DO) */
function pjDoStatusLabel(code) {
    var s = String(code || '').toUpperCase().trim();
    var map = {
        'A': 'APPROVED',
        'P': 'CETAK/PRINT',
        'F': 'FINAL USER',
        'D': 'DISAPPROVED',
        'E': 'REVISI',
        'I': 'DRAFT',
        'C': 'CANCEL'
    };
    return map[s] || s;
}

function pjDoRow(no) {
    return {
        parent: $('#tblDOList tr.do-pick-parent[data-docnodo="' + no + '"]'),
        child:  $('#tblDOList tr.do-pick-child[data-docnodo="' + no + '"]')
    };
}

/* Buka / tutup modal — mendukung Bootstrap 5 native & jQuery plugin (BS4) */
function pjDoModalShow() {
    var el = document.getElementById('modalTarikDO');
    if (!el) { return; }

    if (window.bootstrap && typeof window.bootstrap.Modal === 'function') {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
        return;
    }

    if ($.fn && typeof $.fn.modal === 'function') {
        $(el).modal('show');
    }
}

function pjDoModalHide() {
    var el = document.getElementById('modalTarikDO');
    if (!el) { return; }

    if (window.bootstrap && typeof window.bootstrap.Modal === 'function') {
        window.bootstrap.Modal.getOrCreateInstance(el).hide();
        return;
    }

    if ($.fn && typeof $.fn.modal === 'function') {
        $(el).modal('hide');
    }
}

/* Daftar dokumen (header) untuk customer terpilih — DO atau SO sesuai radio sumber */
function pjDoLoadList() {
    var $tb = $('#tblDOList tbody');
    var src = pjPickSrc();
    var isSO = (src === 'SO');

    PJ_PICK_CACHE = {};
    $('#doChkAll').prop('checked', false).prop('indeterminate', false);
    $tb.html('<tr><td colspan="7" class="text-center text-muted py-2">Memuat data...</td></tr>');

    $.ajax({
        url: pjPickUrl().list,
        type: 'POST',
        dataType: 'json',
        data: {
            kdcustomer: pjInlineCustomerCode(),
            search: $.trim($('#doSearch').val() || '')
        },
        success: function (res) {
            var rows = (res && res.rows) ? res.rows : [];

            if (!rows.length) {
                $tb.html('<tr><td colspan="7" class="text-center text-muted py-2">Tidak ada '
                    + (isSO ? 'SO' : 'DO') + ' yang bisa ditarik untuk customer ini.</td></tr>');
                pjDoUpdateCount();
                return;
            }

            var h = '';

            $.each(rows, function (i, r) {
                var no = $.trim(r.docno);
                var nilai = isSO ? (r.sisa_nilai !== undefined && r.sisa_nilai !== null ? r.sisa_nilai : r.total) : r.total;

                h += '<tr class="do-pick-parent" data-docnodo="' + pjDoTxt(no) + '">'
                    + '<td class="do-pick-toggle"><i class="fa fa-caret-right"></i></td>'
                    + '<td class="text-center"><input type="checkbox" class="do-pick-head" value="' + pjDoTxt(no) + '" title="Centang semua detail ' + (isSO ? 'SO' : 'DO') + ' ini"></td>'
                    + '<td class="do-pick-col-no">' + pjDoTxt(no) + '</td>'
                    + '<td>' + pjDoTxt(pjDoDate(r.docdate)) + '</td>'
                    + '<td class="do-pick-col-cust">' + pjDoTxt($.trim(r.nmcustomer || '')) + '</td>'
                    + '<td class="text-end">' + pjDoFmt(nilai, 2) + '</td>'
                    + '<td>' + pjDoTxt(pjDoStatusLabel(r.status)) + '</td>'
                    + '</tr>'
                    + '<tr class="do-pick-child" data-docnodo="' + pjDoTxt(no) + '" style="display:none;">'
                    + '<td colspan="7" class="do-pick-child-cell"></td>'
                    + '</tr>';
            });

            $tb.html(h);
            pjDoUpdateCount();
        },
        error: function () {
            $tb.html('<tr><td colspan="7" class="text-center text-danger py-2">Gagal memuat daftar '
                + (isSO ? 'SO' : 'DO') + '.</td></tr>');
        }
    });
}


/* Detail dokumen (child row) untuk modal Tarik SO / DO */
function pjDoRenderChild(no, cb) {
    var isSO = (pjPickSrc() === 'SO');
    var key  = pjPickCacheKey(no);
    var cache = PJ_PICK_CACHE[key] || (PJ_PICK_CACHE[key] = { loaded: false, rows: [] });
    var $cell = $('#tblDOList tr.do-pick-child[data-docnodo="' + no + '"] td.do-pick-child-cell');

    if (!$cell.length) {
        if (cb) { cb(); }
        return;
    }

    if (!cache.loaded) {
        $cell.html('<div class="text-muted do-pick-loading">Memuat detail...</div>');

        var payload = { docno: pjInlineDocno() };
        if (isSO) {
            payload.docnoso = no;
        } else {
            payload.docnodo = no;
        }

        $.ajax({
            url: pjPickUrl().detail,
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                cache.loaded = true;
                cache.rows = (res && res.rows) ? res.rows : [];
                pjDoRenderChild(no, cb);
            },
            error: function () {
                cache.loaded = true;
                cache.rows = [];
                pjDoRenderChild(no, cb);
            }
        });

        return;
    }

    if (!cache.rows.length) {
        $cell.html('<div class="text-muted do-pick-loading">Tidak ada detail pada ' + (isSO ? 'SO' : 'DO') + ' ini.</div>');
        if (cb) { cb(); }
        return;
    }

    var h = '<table class="table table-sm do-pick-dtl mb-0"><thead><tr>'
        + '<th width="22"><input type="checkbox" class="do-pick-dtl-all" data-docnodo="' + pjDoTxt(no) + '" title="Centang semua detail ' + (isSO ? 'SO' : 'DO') + ' ini"></th>'
        + '<th>Item</th>'
        + '<th width="96">Spec</th>'
        + '<th width="44">Sat</th>';

    if (isSO) {
        h += '<th width="62" class="text-end">Qty SO</th>'
            + '<th width="70" class="text-end">Terpakai</th>'
            + '<th width="66" class="text-end">Sisa</th>'
            + '<th width="94" class="text-end">Harga</th>';
    } else {
        h += '<th width="66" class="text-end">Qty DO</th>'
            + '<th width="66" class="text-end">Qty SJ</th>'
            + '<th width="66" class="text-end">Sisa</th>'
            + '<th width="94" class="text-end">Harga</th>';
    }

    h += '</tr></thead><tbody>';

    $.each(cache.rows, function (i, d) {
        var uid   = $.trim(d.uniqueid || '');
        var sisa  = pjDoNum(d.qtysisa);
        var sudah = pjDoNum(d.sudah) === 1;
        var off   = (sudah || sisa <= 0);
        var ket   = sudah
            ? 'Sudah ditarik ke dokumen ini'
            : (sisa <= 0 ? (isSO ? 'Sisa SO habis (sudah masuk DO / penjualan)' : 'Sudah full SJ / tidak ada sisa') : '');

        h += '<tr class="do-pick-dtl-row' + (off ? ' do-pick-dtl-done' : '') + '">'
            + '<td class="text-center">'
            + '<input type="checkbox" class="do-pick-dtl-chk" data-docnodo="' + pjDoTxt(no) + '" value="' + pjDoTxt(uid) + '"'
            + (off ? ' disabled title="' + pjDoTxt(ket) + '"' : '') + '>'
            + '</td>'
            + '<td><span class="do-pick-item">' + pjDoTxt($.trim(d.idbarang || '')) + '</span> ' + pjDoTxt($.trim(d.nmbarang || '')) + '</td>'
            + '<td>' + pjDoTxt($.trim(d.idspec || '')) + '</td>'
            + '<td>' + pjDoTxt($.trim(d.unit || '')) + '</td>';

        if (isSO) {
            h += '<td class="text-end">' + pjDoFmt(d.qtyso !== undefined ? d.qtyso : d.qty, 2) + '</td>'
                + '<td class="text-end">' + pjDoFmt(d.qtyused, 2) + '</td>';
        } else {
            h += '<td class="text-end">' + pjDoFmt(d.qty, 2) + '</td>'
                + '<td class="text-end">' + pjDoFmt(d.qtysj, 2) + '</td>';
        }

        h += '<td class="text-end' + (sisa <= 0 ? ' text-danger' : '') + '">' + pjDoFmt(sisa, 2) + '</td>'
            + '<td class="text-end">' + pjDoFmt(d.harga, 2) + '</td>'
            + '</tr>';
    });

    h += '</tbody></table>';

    $cell.html(h);
    pjDoSyncHead(no);

    if (cb) { cb(); }
}

function pjDoOpenChild(no, cb) {
    var r = pjDoRow(no);
    if (!r.child.length) {
        if (cb) { cb(); }
        return;
    }

    r.child.show();
    r.parent.addClass('do-open').find('.do-pick-toggle i').removeClass('fa-caret-right').addClass('fa-caret-down');
    pjDoRenderChild(no, cb);
}

function pjDoCloseChild(no) {
    var r = pjDoRow(no);
    if (!r.child.length) { return; }

    r.child.hide();
    r.parent.removeClass('do-open').find('.do-pick-toggle i').removeClass('fa-caret-down').addClass('fa-caret-right');
}

function pjDoToggleChild(no) {
    var r = pjDoRow(no);
    if (!r.child.length) { return; }

    if (r.child.is(':visible')) {
        pjDoCloseChild(no);
    } else {
        pjDoOpenChild(no);
    }
}


function pjDoSetAll(no, on) {
    $('#tblDOList tr.do-pick-child[data-docnodo="' + no + '"] input.do-pick-dtl-chk:enabled').prop('checked', on);
    pjDoSyncAllHeads();
}

function pjDoSyncAllHeads() {
    $('#tblDOList tr.do-pick-parent').each(function () {
        pjDoSyncHead(String($(this).attr('data-docnodo') || ''));
    });
}

function pjDoSyncHead(no) {
    var $chk   = $('#tblDOList tr.do-pick-child[data-docnodo="' + no + '"] input.do-pick-dtl-chk:enabled');
    var total  = $chk.length;
    var picked = $chk.filter(':checked').length;

    $('#tblDOList input.do-pick-head[value="' + no + '"]')
        .prop('checked', total > 0 && picked === total)
        .prop('indeterminate', picked > 0 && picked < total);

    $('#tblDOList input.do-pick-dtl-all[data-docnodo="' + no + '"]')
        .prop('checked', total > 0 && picked === total)
        .prop('indeterminate', picked > 0 && picked < total);

    pjDoSyncAll();
}

function pjDoSyncAll() {
    var $chk   = $('#tblDOList input.do-pick-dtl-chk:enabled');
    var total  = $chk.length;
    var picked = $chk.filter(':checked').length;

    $('#doChkAll')
        .prop('checked', total > 0 && picked === total)
        .prop('indeterminate', picked > 0 && picked < total);

    pjDoUpdateCount();
}

function pjDoUpdateCount() {
    $('#doPickCount').text($('#tblDOList input.do-pick-dtl-chk:checked').length);
}

/* Tarik detail terpilih (SO / DO) ke dokumen penjualan */
function pjDoPull() {
    var byDo  = {};
    var total = 0;
    var src   = pjPickSrc();
    var isSO  = (src === 'SO');

    $('#tblDOList input.do-pick-dtl-chk:checked').each(function () {
        var no  = String($(this).attr('data-docnodo') || '');
        var uid = $.trim(String($(this).val() || ''));

        if (!no || !uid) { return; }

        if (!byDo[no]) { byDo[no] = []; }
        byDo[no].push(uid);
        total++;
    });

    if (!total) {
        Swal.fire('Perhatian', 'Centang minimal satu detail ' + src + ' yang akan ditarik.', 'warning');
        return;
    }

    var docno = pjInlineDocno();

    if (docno === '' || $.trim($('#suffix').val() || '') === '') {
        Swal.fire('Perhatian', 'No. Jurnal belum terbentuk. Pilih Cabang / Job terlebih dahulu.', 'warning');
        return;
    }

    if (pjInlineCustomerCode() === '') {
        Swal.fire('Perhatian', 'Customer wajib dipilih.', 'warning');
        return;
    }

    var list = Object.keys(byDo);
    var $btn = $('#btnPullDO').prop('disabled', true);
    var idx  = 0;
    var inserted = 0;
    var needReload = false;
    var headApplied = false;

    function step() {
        if (idx >= list.length) {
            $btn.prop('disabled', false);
            pjDoModalHide();

            if (needReload) {
                window.location.reload();
                return;
            }

            reload_table_penjualan_dtl();

            if (typeof documentReadable === 'function') {
                documentReadable();
            }

            /* Segarkan panel Referensi Sales Order (Trader / End User / dll) */
            pjSoRefLoad();

            Swal.fire(
                'Berhasil',
                inserted > 0
                    ? inserted + ' detail ' + src + ' berhasil ditarik ke Penjualan.'
                    : 'Tidak ada detail baru yang ditarik (detail sudah ada di dokumen ini).',
                'success'
            );

            return;
        }

        var no = list[idx++];

        var fd = new FormData();
        pjInlineHeaderFormData().forEach(function (value, key) {
            fd.set(key, value);
        });

        fd.set('docno', docno);

        if (isSO) {
            fd.set('docnoso', no);
        } else {
            fd.set('docnodo', no);
        }

        $.each(byDo[no], function (i, uid) {
            fd.append('ids[]', uid);
        });

        $.ajax({
            url: pjPickUrl().pull,
            type: 'POST',
            data: fd,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (res) {
                if (!res || !res.success) {
                    $btn.prop('disabled', false);
                    if (inserted > 0) { reload_table_penjualan_dtl(); }
                    Swal.fire('Gagal', (res && res.message) || (src + ' gagal ditarik'), 'error');
                    return;
                }

                inserted += pjDoNum(res.inserted);

                /* Mata uang & pajak header mengikuti SO sumber tarikan
                   (sekali saja, SO pertama yang ditarik). */
                if (!headApplied && res.so_head) {
                    headApplied = true;
                    pjApplySoHeader(res.so_head);
                }

                if (res.reload === true) {
                    needReload = true;
                }

                step();
            },
            error: function (xhr) {
                $btn.prop('disabled', false);
                if (inserted > 0) { reload_table_penjualan_dtl(); }
                Swal.fire('Error', 'Gagal menghubungi server (' + xhr.status + ')', 'error');
            }
        });
    }

    step();
}


/* =========================================================================
 * EVENT MODAL TARIK DO
 * ========================================================================= */

$(document).on('click', '#btnTarikDO', function (e) {
    e.preventDefault();

    if ($.trim($('#cabang').val() || '') === '') {
        Swal.fire('Perhatian', 'Cabang harus dipilih terlebih dahulu', 'warning');
        return;
    }

    if (pjInlineCustomerCode() === '') {
        Swal.fire('Perhatian', 'Pilih customer terlebih dahulu.', 'warning');
        return;
    }

    if (pjInlineDocno() === '' || $.trim($('#suffix').val() || '') === '') {
        Swal.fire('Perhatian', 'Lengkapi No. Jurnal terlebih dahulu.', 'warning');
        return;
    }

    $('#doSearch').val('');
    pjPickApplySrc();
    pjDoModalShow();
    $('.do-pick-wrap').scrollTop(0);
    pjDoLoadList();
});

/* =========================================================================
 * AUTO TARIK SO / DO SETELAH CUSTOMER DIPILIH
 * -------------------------------------------------------------------------
 * Saat customer dipilih pada header, event click tombol #btnTarikDO
 * dipicu otomatis sehingga modal Tarik SO / DO langsung terbuka dan
 * daftar SO / DO milik customer tersebut siap ditarik.
 * Prasyarat mengikuti handler #btnTarikDO (Cabang / Job terisi dan
 * No. Jurnal / suffix sudah terbentuk). Bila belum lengkap, modal tidak
 * dibuka agar tidak muncul peringatan berulang saat halaman dimuat.
 * ========================================================================= */
/* Penanda: customer sudah dipilih, menunggu No. Jurnal (suffix) terbentuk */
var PJ_AUTO_TARIK_PENDING = false;

function pjAutoTarikSoDo() {
    if (!$('#btnTarikDO').length) {
        return;
    }

    if ($('#modalTarikDO').hasClass('show')) {
        return;
    }

    if ($.trim($('#cabang').val() || '') === ''
        || pjInlineDocno() === ''
        || $.trim($('#suffix').val() || '') === '') {
        // Prasyarat belum lengkap (suffix masih dimuat) -> coba lagi
        // begitu No. Jurnal terbentuk.
        PJ_AUTO_TARIK_PENDING = true;
        return;
    }

    PJ_AUTO_TARIK_PENDING = false;
    $('#btnTarikDO').trigger('click');
}

/* Customer dipilih (select2) -> langsung buka modal Tarik SO / DO */
$(document).on('select2:select', '#kdcustomer', function () {
    pjAutoTarikSoDo();
});

/* No. Jurnal (suffix) selesai dimuat -> lanjutkan tarikan yang tertunda */
$(document).on('change', '#suffix', function () {
    if (!PJ_AUTO_TARIK_PENDING) {
        return;
    }

    pjAutoTarikSoDo();
});

$(document).on('click', '#btnSearchDO', function (e) {
    e.preventDefault();
    pjDoLoadList();
});

$(document).on('keydown', '#doSearch', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        pjDoLoadList();
    }
});

/* Klik baris DO = expand / collapse detail */
$(document).on('click', '#tblDOList tr.do-pick-parent', function (e) {
    if ($(e.target).is('input[type="checkbox"]')) { return; }
    pjDoToggleChild(String($(this).attr('data-docnodo') || ''));
});

/* Checkbox di baris DO = centang semua detail DO tersebut */
$(document).on('change', '#tblDOList input.do-pick-head', function () {
    var no = String($(this).val() || '');

    if (!$(this).is(':checked')) {
        pjDoSetAll(no, false);
        return;
    }

    pjDoOpenChild(no, function () {
        pjDoSetAll(no, true);
    });
});

/* Checkbox "semua" di header tabel detail */
$(document).on('change', '#tblDOList input.do-pick-dtl-all', function () {
    pjDoSetAll(String($(this).attr('data-docnodo') || ''), $(this).is(':checked'));
});

/* Checkbox per detail */
$(document).on('change', '#tblDOList input.do-pick-dtl-chk', function () {
    var no = String($(this).attr('data-docnodo') || '');

    if ($(this).is(':checked')) {
        pjDoSyncAllHeads();
    } else {
        pjDoSyncHead(no);
    }
});

/* Centang semua detail yang sudah dibuka */
$(document).on('change', '#doChkAll', function () {
    var on = $(this).is(':checked');

    $('#tblDOList tr.do-pick-parent').each(function () {
        var no = String($(this).attr('data-docnodo') || '');
        var c  = PJ_PICK_CACHE[pjPickCacheKey(no)];

        if (c && c.loaded) {
            pjDoSetAll(no, on);
        }
    });

    pjDoSyncAll();
});

/* Ganti sumber tarikan: Delivery Order <-> Sales Order */
$(document).on('change', 'input[name="doPickSrc"]', function () {
    pjPickApplySrc();
    $('#doChkAll').prop('checked', false).prop('indeterminate', false);
    $('.do-pick-wrap').scrollTop(0);
    pjDoLoadList();
});

$(document).on('click', '#btnCollapseDO', function (e) {
    e.preventDefault();

    $('#tblDOList tr.do-pick-parent').each(function () {
        pjDoCloseChild(String($(this).attr('data-docnodo') || ''));
    });
});

$(document).on('click', '#btnPullDO', function (e) {
    e.preventDefault();
    pjDoPull();
});

/* Tombol Batal / silang pada modal (BS5 native & fallback jQuery) */
$(document).on('click', '#modalTarikDO [data-bs-dismiss="modal"]', function () {
    pjDoModalHide();
});

