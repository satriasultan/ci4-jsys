/*
stock_transfers_location.js
Versi Final - Fix Total
*/

var save_method;
var table;
var initTable;

/* ============================================================
   VIUW UTAMA — LIST TRANSFER LOCATION
   ============================================================ */
function tableTrxTransfersLocation() {
    var initTable = function () {
        var table = $('#tTrxTransferLocaton');
        table.DataTable({
            "processing": true,
            "serverSide": true,
            "order": [],
            "language": languageDatatable(),
            "paging": true,
            "lengthChange": false,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "bFilter": true,
            "lengthMenu": [
                [10, 25, 50, -1],
                ['10 rows', '25 rows', '50 rows', 'Show all']
            ],
            "dom": 'Bfrtip',
            "buttons": ['pageLength', 'excel'],
            "ajax": {
                "url": HOST_URL + 'persediaan/trans/list_trx_transfer_location',
                "type": "POST",
                "data": function (data) {
                    data.tglrange = $('#tglrange').val();
                    data.idbarang = $('#idbarang_filter').val();
                    data.namasupplier = $('#namasupplier').val();
                    data.status = $('#status_filter').val();
                    data.cabang = $('#cabang_filter').val() || '';
                },
                "dataFilter": function (data) {
                    var json = jQuery.parseJSON(data);
                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                    return JSON.stringify(json);
                }
            },
            "columnDefs": [
                { "targets": [-1], "orderable": false }
            ]
        });
    };
    return initTable();
}

/* Filter cabang (hanya untuk user multi cabang) */
$(document).on('change', '#cabang_filter', function () {
    var table = $('#tTrxTransferLocaton');
    table.DataTable().ajax.reload();
});

function reload_tablePPTrx() {
    var table = $('#tTrxTransferLocaton');
    table.DataTable().ajax.reload();
}

$('#btn-filter-tx').click(function () {
    var table = $('#tTrxTransferLocaton');
    table.DataTable().ajax.reload();
    $('#filter').modal('hide');
});

$('#btn-reset-tx').click(function () {
    $('#form-filter')[0].reset();
    var table = $('#tTrxTransferLocaton');
    table.DataTable().ajax.reload();
    $('#filter').modal('hide');
});

let skipRoleChange = false;

/* ============================================================
   DOCUMENT READABLE — HANYA JALAN SAAT EDIT
   ============================================================ */
function documentReadable() {

    var docno = $('[name="docno"]').val();

    if (!docno || docno.trim() === '') {
        console.log("Input baru — skip documentReadable");
        return;
    }

    $.getJSON(HOST_URL + 'persediaan/trans/showing_transfer_location_mst_tmp', { docno: docno })
        .done(function (response) {

            if (!response.dataTables || !response.dataTables.items.length) {
                console.log("Data kosong");
                return;
            }

            const item = response.dataTables.items[0];

            $('[name="docno"]').val(item.docno).prop('readonly', true);

            let prefixParts = item.docno.trim().split('/');
            $('[name="prefix"]').val(prefixParts[0]).prop('readonly', true);
            $('[name="infix"]').val(prefixParts[1]).prop('readonly', true);
            $('[name="suffix"]').val(prefixParts[2]).prop('readonly', true);

            /* POSISI EDIT: tanggal tetap boleh diubah (tidak di-disable),
               tetapi hanya di bulan tanggal login & tidak masuk periode TUTUP. */
            var tlDateEditable = (typeof window.tlDocdateEditable === 'function')
                ? window.tlDocdateEditable()
                : true;

            var $docdateEdit = $('[name="docdate"]');
            $docdateEdit.val(item.docdate).prop('disabled', !tlDateEditable);

            if (tlDateEditable && typeof window.tlApplyDocdateBounds === 'function') {
                window.tlApplyDocdateBounds();

                if (typeof window.tlDocdateAllowed === 'function'
                    && window.tlDocdateAllowed(item.docdate)) {
                    $docdateEdit.data('tl-last-valid', $.trim(item.docdate || ''));
                }
            }
            $('[name="keterangan"]').val(item.description);

            skipRoleChange = true;

            const branch1 = $.getJSON(HOST_URL + 'api/globalmodule/list_branchjob', { var: item.cabang });
            const branch2 = $.getJSON(HOST_URL + 'api/globalmodule/list_branchjob', { var: item.cabang_sent });
            const locFrom = $.getJSON(HOST_URL + 'api/globalmodule/list_mlocation', { var: item.idlocation_from });
            const locTo = $.getJSON(HOST_URL + 'api/globalmodule/list_mlocation', { var: item.idlocation_to });

            $.when(branch1, branch2, locFrom, locTo)
                .done(function (b1, b2, l1, l2) {
                    setSelect2('[name="cabang"]',             b1[0].items[0], 'nmbranch', 'idbranch', true);
                    setSelect2('[name="cabang_sent"]',        b2[0].items[0], 'nmbranch', 'idbranch', true);
                    setSelect2('[name="idlocation_from"]',    l1[0].items[0], 'nmlocation', 'idlocation', true);
                    setSelect2('[name="idlocation_to"]',      l2[0].items[0], 'nmlocation', 'idlocation', true);
                });
        })
        .fail(function () {
            console.log("Failed To Loading Data");
        });
}

/* ============================================================
   HELPER — setSelect2
   ============================================================ */
function setSelect2(selector, data, textField, valueField, isDisabled = false) {
    if (!data) return;

    var option = new Option(data[textField], data[valueField], true, true);
    $(selector).append(option).trigger('change');

    if (isDisabled) {
        $(selector).prop('disabled', true);
    }
}

/* ============================================================
   CATATAN
   Logika input detail (select2 barang/batch/unit, qty, simpan baris)
   dipindahkan ke transferlocation_grid.js (grid inline, tanpa modal).
   File ini tetap menangani header + halaman list.
   ============================================================ */


/* ============================================================
   FORMAT REPO — Tampilan Item di Dropdown
   ============================================================ */
function formatBarang(repo) {
    if (repo.loading) {
        return '<div class="p-2 text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat data...</div>';
    }

    if (!repo.idbarang) return repo.text;

    var stock = parseFloat(repo.sisaonhand || 0);
    var unit  = repo.unit || '';
    var batch = (repo.batch || '').trim();

    var stockText = stock.toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    });

    var $line1 = $('<div>', {
        style: 'font-weight:600; color:#1f2937; margin-bottom:2px;'
    });
    $line1.append(document.createTextNode(repo.idbarang));
    $line1.append(
        '<i class="fa fa-circle-o" style="color:#000000; font-size:9px; margin:0 6px;"></i>'
    );
    $line1.append(document.createTextNode(repo.nmbarang || ''));

    var $line2 = $('<div>', {
        style: 'font-size:12px; color:#6b7280;'
    });

    var parts = [];

    if (batch && batch !== '-') {
        parts.push('Batch: <span style="color:#000000;">' + batch + '</span>');
    }

    parts.push(
        'Stock: <span style="color:#000000; font-weight:600;">' +
        stockText + ' ' + unit +
        '</span>'
    );

    $line2.html(parts.join(' <span style="color:#9c9c9c;">|</span> '));

    var $wrap = $('<div>', {
        class: 'select2-result-item',
        style: 'padding:4px 0; line-height:1.4;'
    });

    $wrap.append($line1).append($line2);
    return $wrap;
}

function formatBarangSelection(repo) {
    if (!repo.idbarang) return repo.text;
    return repo.idbarang + ' — ' + (repo.nmbarang || '');
}

/* ============================================================
   UTIL
   ============================================================ */
function setJtsValue(selector, value) {
    $(selector).val(value);
    _jtsseparator($(selector)[0]);
}

$(document).on('input', '.jtsseparator', function () {
    _jtsseparator(this);
});

function editsearchitem(e) {
    Swal.fire({
        title: 'Peringatan..!!!',
        text: 'Would be change? ' + e,
        backdrop: true,
        allowOutsideClick: false,
        showConfirmButton: true,
        showDenyButton: true,
        showCancelButton: false,
        confirmButtonText: `Ok`,
        icon: 'question'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.replace(HOST_URL + 'master/item/edit' + '/?var=' + e);
        } else if (result.isDenied) {
            return false;
        }
    });
}

/* ============================================================
   HELPER — ID baris detail yang dicentang
   ============================================================ */
function getCheckedDetailIds() {
    let ids = [];
    $('.row-check:checked').each(function () {
        ids.push($(this).val());
    });
    return ids;
}

/* ============================================================
   UPDATE DETAIL
   Grid inline aktif → edit baris terpilih langsung di grid.
   (logika modal lama sudah dihapus)
   ============================================================ */
function updateTransferLocationDetail() {
    if (typeof tlGridEditSelected === 'function') {
        tlGridEditSelected();
    }
}

/* ============================================================
   FILTER (LIST) — IDBARANG_FILTER
   ============================================================ */
$('#btn-filter').click(function () {
    var table = $('#tlistlbm_wacc');
    table.DataTable().ajax.reload();
    $('#filter').modal('hide');
});

$('#btn-reset').click(function () {
    $('#form-filter')[0].reset();
    var table = $('#tlistlbm_wacc');
    table.DataTable().ajax.reload();
    $('#filter').modal('hide');
});

var defaultInitialItem = '';
$("#idbarang_filter").select2({
    placeholder: "Type/ Choose your item",
    allowClear: true,
    dropdownParent: $("#filter"),
    multiple: false,
    ajax: {
        url: HOST_URL + 'stock/balance/list_item',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term,
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialItem,
                _parameterx_: defaultInitialItem,
                term: params.term
            };
        },
        processResults: function (data, params) {
            var searchTerm = $("#idbarang_filter").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbarang, data.items[0].idbarang, true, true);
                $('#idbarang_filter').append(option).trigger('change').select2("close");
                $('#idbarang_filter').trigger({
                    type: 'select2:select',
                    params: { data: data }
                });
            }
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: {
                    more: (params.page * 30) < data.total_count
                }
            };
        },
        cache: false
    },
    escapeMarkup: function (markup) { return markup; },
    templateResult: formatItemFilter,
    templateSelection: formatItemSelectionFilter
});

function formatItemFilter(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" + repo.idbarang + "   <i class='fa fa-circle-o'></i>   " + repo.nmbarang + "</div>";
}

function formatItemSelectionFilter(repo) {
    return repo.nmbarang || repo.text;
}

/* ============================================================
   SIMPAN DETAIL
   Input detail kini ditangani grid inline (transferlocation_grid.js).
   Fungsi ini dipertahankan sebagai jembatan kompatibilitas.
   ============================================================ */
function saveTransferStock() {
    if (typeof tlGridSubmit === 'function') {
        tlGridSubmit();
    }
}

/* ============================================================
   DOCNO GENERATOR
   ============================================================ */
let currentKodeSuffix = '';

function generateDocNumber(prefix, infix, suffix) {
    if (!prefix || !infix || !suffix) return;
    $('#docno').val(prefix + '/' + infix + '/' + suffix);
}

$('#cabang').on('change', function () {

    if (skipRoleChange) return;

    let idbranch = $(this).val();
    if (!idbranch) return;

    $.ajax({
        url: HOST_URL + '/persediaan/trans/getBranchInfoStockTransfers',
        method: 'GET',
        data: { idbranch: idbranch },
        dataType: 'json',
        success: function (res) {

            if (!res.success) {
                Swal.fire('Error', res.message, 'warning');
                return;
            }

            currentKodeSuffix = res.kode_suffix;

            $('#infix').val(res.infix);
            var prefix = res.prefix;
            $('#prefix').val(prefix);
            loadNextSuffixST();

            var infix = (res.infix || '').toString();

            if (infix.length === 4) {
                /* tanggal hanya boleh diubah bila bulan login belum TUTUP */
                var tlDateEditable = (typeof window.tlDocdateEditable === 'function')
                    ? window.tlDocdateEditable()
                    : true;

                $('#docdate').prop('disabled', !tlDateEditable);
                var yy = infix.substring(0, 2);
                var mm = infix.substring(2, 4);
                var year = 2000 + parseInt(yy, 10);
                var month = parseInt(mm, 10) - 1;

                var logindate = res.logindate ? moment(res.logindate, 'DD-MM-YYYY') : moment();
                var startDate = moment([year, month, 1]);
                var endDate = moment(startDate).endOf('month');

                /* Batas tanggal: tidak boleh melebihi tanggal login dan
                   tidak boleh masuk periode yang sudah TUTUP (closing bulan). */
                var selectedDate = null;

                if (typeof window.tlDocdateBounds === 'function') {
                    var tlBounds = window.tlDocdateBounds();

                    if (tlBounds.max && tlBounds.max.isBefore(endDate, 'day')) {
                        endDate = tlBounds.max.clone();
                    }

                    if (tlBounds.min && tlBounds.min.isAfter(startDate, 'day')) {
                        startDate = tlBounds.min.clone();
                    }

                    if (startDate.isAfter(endDate, 'day')) {
                        startDate = endDate.clone();
                    }

                    if (tlBounds.max) {
                        selectedDate = logindate.isBetween(startDate, endDate, 'day', '[]')
                            ? logindate.clone()
                            : endDate.clone();
                    }
                }

                if (!selectedDate) {
                    selectedDate = logindate.isBetween(startDate, endDate, 'day', '[]')
                        ? logindate
                        : startDate;
                }

                var $el = $('#docdate');
                var drp = $el.data('daterangepicker');

                if (drp) {
                    drp.minDate = startDate;
                    drp.maxDate = endDate;
                    drp.setStartDate(selectedDate);
                    drp.setEndDate(selectedDate);
                } else {
                    $el.daterangepicker({
                        autoUpdateInput: false,
                        singleDatePicker: true,
                        showDropdowns: true,
                        startDate: selectedDate,
                        minDate: startDate,
                        maxDate: endDate,
                        locale: { format: 'DD-MM-YYYY' },
                        cancelLabel: 'Clear'
                    });
                    $el.on('apply.daterangepicker', function (ev, picker) {
                        $(this).val(picker.startDate.format('DD-MM-YYYY'));
                        $(this).trigger('change');
                    });
                    $el.on('cancel.daterangepicker', function (ev, picker) {
                        $(this).val('');
                        $(this).trigger('change');
                    });
                }

                $el.val(selectedDate.format('DD-MM-YYYY'));
            }

            $('#docno').val(
                prefix + '/' + res.infix + '/' + currentKodeSuffix + '0001'
            );
        }
    });
});

function loadNextSuffixST() {

    let prefix = $.trim($('#prefix').val()).toUpperCase();
    let infix = $.trim($('#infix').val());

    if (!prefix || !infix || !currentKodeSuffix) return;

    $.ajax({
        url: HOST_URL + '/persediaan/trans/getNextSuffixStockTransfers',
        method: 'GET',
        data: {
            prefix: prefix,
            infix: infix,
            kode_suffix: currentKodeSuffix
        },
        dataType: 'json',
        success: function (res) {

            if (!res.success) {
                Swal.fire('Error', res.message, 'warning');
                return;
            }

            let suffix = $.trim(res.suffix || '');
            $('#suffix').val(suffix).trigger('change');

            $('#docno').val(prefix + '/' + infix + '/' + res.suffix);
        }
    });
}

/* ============================================================
   SELECT2 BRANCH — CABANG
   ============================================================ */
var defaultInitialBranch = '';

$("#cabang").select2({
    placeholder: "Type/ Choose your Branch",
    allowClear: true,
    width: '100%',
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_branchjob',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term,
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialBranch,
                _parameterx_: defaultInitialBranch,
                term: params.term
            };
        },
        processResults: function (data, params) {
            var searchTerm = $("#cabang").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbranch, data.items[0].idbranch, true, true);
                $('#cabang').append(option).trigger('change').select2("close");
                $('#cabang').trigger({
                    type: 'select2:select',
                    params: { data: data }
                });
            }
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: { more: (params.page * 30) < data.total_count }
            };
        },
        cache: false
    },
    escapeMarkup: function (markup) { return markup; },
    templateResult: formatBranch,
    templateSelection: formatBranchSelection
});

function formatBranch(repo) {
    if (repo.loading) return repo.text;
    return "<div class='select2-result-repository__description'>" + repo.idbranch + "   <i class='fa fa-circle-o'></i>   " + repo.nmbranch + "</div>";
}

function formatBranchSelection(repo) {
    return repo.nmbranch || repo.text;
}

/* ============================================================
   SELECT2 BRANCH — CABANG_SENT
   ============================================================ */
var defaultInitialCabangSent = '';

$("#cabang_sent").select2({
    placeholder: "Type/ Choose your Branch",
    allowClear: true,
    width: '100%',
    multiple: false,
    ajax: {
        url: HOST_URL + 'api/globalmodule/list_branchjob',
        type: 'POST',
        dataType: 'json',
        delay: 250,
        data: function (params) {
            return {
                _search_: params.term,
                _page_: params.page,
                _draw_: true,
                _start_: 1,
                _perpage_: 2,
                _paramglobal_: defaultInitialBranch,
                _parameterx_: defaultInitialBranch,
                term: params.term
            };
        },
        processResults: function (data, params) {
            var searchTerm = $("#cabang_sent").data("select2").$dropdown.find("input").val();
            if (data.items.length === 1 && data.items[0].text === searchTerm) {
                var option = new Option(data.items[0].nmbranch, data.items[0].idbranch, true, true);
                $('#cabang_sent').append(option).trigger('change').select2("close");
                $('#cabang_sent').trigger({
                    type: 'select2:select',
                    params: { data: data }
                });
            }
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: { more: (params.page * 30) < data.total_count }
            };
        },
        cache: false
    },
    escapeMarkup: function (markup) { return markup; },
    templateResult: formatBranch,
    templateSelection: formatBranchSelection
});

/* ============================================================
   SELECT2 LOCATION — FROM / TO
   ============================================================ */
var defaultInitialLocationFrom = '';

$("#idlocation_from").select2({
    placeholder: " -- Pilih Gudang Asal -- ",
    allowClear: true,
    multiple: false,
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
                _perpage_: 2,
                _paramglobal_: defaultInitialLocationFrom,
                _parameterx_: defaultInitialLocationFrom,
                _branchjob_: $('#cabang').val() || '',
                term: params.term
            };
        },
        processResults: function (data, params) {
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: { more: (params.page * 30) < data.total_count }
            };
        },
        cache: false
    },
    escapeMarkup: function (markup) { return markup; },
    templateResult: formatLocation,
    templateSelection: formatLocationSelection
});

var defaultInitialLocationTo = '';

$("#idlocation_to").select2({
    placeholder: " -- Pilih Gudang Tujuan -- ",
    allowClear: true,
    multiple: false,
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
                _perpage_: 2,
                _paramglobal_: defaultInitialLocationTo,
                _parameterx_: defaultInitialLocationTo,
                _branchjob_: $('#cabang_sent').val() || '',
                term: params.term
            };
        },
        processResults: function (data, params) {
            params.page = params.page || 1;
            return {
                results: data.items,
                pagination: { more: (params.page * 30) < data.total_count }
            };
        },
        cache: false
    },
    escapeMarkup: function (markup) { return markup; },
    templateResult: formatLocation,
    templateSelection: formatLocationSelection
});

/* Catatan: field Gudang Transit (idlocation_transit) tidak digunakan,
   sehingga select2 untuk field tersebut tidak diinisialisasi. */

function formatLocation(repo) {
    if (repo.loading) return repo.text;
    var branch = (repo.nmbranchjob || '').toString().trim();
    var branchLabel = branch !== '' ? " <small class='text-muted'>(" + branch + ")</small>" : "";
    return "<div class='select2-result-repository__description'>" + repo.idlocation + "   <i class='fa fa-circle-o'></i>   " + repo.nmlocation + branchLabel + "</div>";
}

function formatLocationSelection(repo) {
    return repo.nmlocation || repo.text;
}

/* ============================================================
   HIERARKI BRANCH → LOCATION
   Cabang (idbranchjob) mem-filter Gudang Asal (idlocation)
   Cabang Sent (idbranchjob) mem-filter Gudang Tujuan (idlocation_to)
   ============================================================ */
$('#cabang').on('change', function () {
    if (skipRoleChange) return;

    // Reset gudang asal karena cabang berubah
    if ($('#idlocation_from').val()) {
        $('#idlocation_from').val(null).trigger('change');
    }
});

$('#cabang_sent').on('change', function () {
    if (skipRoleChange) return;

    // Reset gudang tujuan karena cabang sent berubah
    if ($('#idlocation_to').val()) {
        $('#idlocation_to').val(null).trigger('change');
    }
});

// Gudang Asal hanya boleh dibuka setelah Cabang dipilih
$('#idlocation_from').on('select2:opening', function (e) {
    if (skipRoleChange) return;
    if (!$('#cabang').val()) {
        e.preventDefault();
        Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Pilih Cabang / Job terlebih dahulu!' });
        return false;
    }
});

// Gudang Tujuan hanya boleh dibuka setelah Cabang Sent dipilih
$('#idlocation_to').on('select2:opening', function (e) {
    if (skipRoleChange) return;
    if (!$('#cabang_sent').val()) {
        e.preventDefault();
        Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Pilih Cabang / Job (Sent) terlebih dahulu!' });
        return false;
    }
});

/* ============================================================
   DELETE DETAIL
   - Grid inline aktif → hapus massal lewat grid (endpoint benar:
     deleteTransferLokasiDetail / sc_tmp.transfer_location_dtl).
   ============================================================ */
function btnDeleteDetail() {

    if (typeof tlGridExists === 'function' && tlGridExists()) {
        tlGridDeleteSelected();
        return;
    }

    const ids = getCheckedDetailIds();

    if (!ids || ids.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Peringatan', text: 'Pilih minimal satu data yang akan dihapus' });
        return;
    }

    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: 'Data yang dihapus tidak dapat dikembalikan. Lanjutkan?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545'
    }).then((result) => {

        if (!result.isConfirmed) return;

        $.ajax({
            url: HOST_URL + 'persediaan/trans/deleteTransferLokasiDetail',
            type: 'POST',
            data: { ids: ids },
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message || 'Data berhasil dihapus',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    if (typeof tlGridReload === 'function') {
                        tlGridReload();
                    }
                } else {
                    Swal.fire({ icon: 'warning', title: 'Gagal', text: res.message || 'Gagal menghapus data' });
                }
            },
            error: function (xhr) {
                console.error(xhr.responseText);
                Swal.fire({ icon: 'error', title: 'Server Error', text: 'Terjadi kesalahan server' });
            }
        });
    });
}

/* ============================================================
   INIT ON READY
   ============================================================ */
$(document).ready(function () {

    // Izinkan fokus ke dropdown Select2 (dropdownParent: body) di dalam modal.
    // Tanpa ini, _enforceFocus Bootstrap 4 menarik fokus kembali ke modal
    // sehingga kotak search Select2 tidak bisa difokus/diketik.
    if (window.jQuery && jQuery.fn.modal && jQuery.fn.modal.Constructor) {
        jQuery.fn.modal.Constructor.prototype._enforceFocus = function () {
            var self = this;
            jQuery(document)
                .off('focusin.bs.modal', this._enforceFocus)
                .on('focusin.bs.modal', function (event) {
                    if (document !== event.target &&
                        self._element !== event.target &&
                        jQuery(self._element).has(event.target).length === 0 &&
                        jQuery(event.target).closest('.select2-container, .select2-dropdown').length === 0) {
                        self._element.focus();
                    }
                });
        };
    }

    tableTrxTransfersLocation();

    var docno = $('[name="docno"]').val();
    if (docno && docno.trim() !== '') {
        documentReadable();
    }

    $("#loadMe").modal("hide");

    /* ===== Sinkronisasi docno transfer lokasi (prefix/infix/suffix) ===== */
    function stlSyncDocno() {
        var p = $.trim($('#prefix').val() || '').toUpperCase();
        var i = $.trim($('#infix').val() || '');
        var s = $.trim($('#suffix').val() || '');
        if (p !== '' && i !== '' && s !== '') {
            $('#docno').val(p + '/' + i + '/' + s);
        }
    }

    $(document).on('change blur', '#prefix', function () {
        if (typeof loadNextSuffixST === 'function') { loadNextSuffixST(); }
        stlSyncDocno();
    });

    $(document).on('change', '#infix, #suffix', function () {
        stlSyncDocno();
    });
});