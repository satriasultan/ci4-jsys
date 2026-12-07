/*
 * Balance Order — monitoring sisa qty pengiriman per detail Sales Order.
 * Halaman: sales/postsales/salesorder_balance_order
 */

var tableSalesOrderBOObj = null;

function tableSalesOrderBO() {
    var initTable = function () {
        var table = $('#tablesalesorderBO');

        tableSalesOrderBOObj = table.DataTable({
            "processing": true,
            "serverSide": true,
            "order": [],
            "language": languageDatatable(),
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "bFilter": true,
            "lengthMenu": [
                [10, 25, 50, 100],
                ['10 rows', '25 rows', '50 rows', '100 rows']
            ],
            "dom": 'Bfrtip',
            "buttons": [
                {
                    extend: 'pageLength',
                    className: 'btn btn-default btn-sm'
                },
                {
                    extend: 'excelHtml5',
                    className: 'btn btn-default btn-sm',
                    text: '<i class="fa fa-file-excel"></i> Excel',
                    title: 'Balance Order Sales Order',
                    exportOptions: {
                        columns: ':not(:first-child)'
                    }
                }
            ],
            "ajax": {
                "url": HOST_URL + 'sales/postsales/list_salesorder_balance_order',
                "type": "POST",
                "data": function (data) {
                    data.f_status_dtl = $('#f_status_dtl').val();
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
                {
                    "targets": [0],
                    "orderable": false,
                    "searchable": false,
                    "className": "text-center"
                },
                {
                    "targets": [1],
                    "orderable": false,
                    "searchable": false
                },
                {
                    "targets": [5, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19],
                    "orderable": false
                }
            ],
            "drawCallback": function () {
                updateSelectedSalesOrderBO();
            }
        });

        return tableSalesOrderBOObj;
    };

    return initTable();
}

function reload_tableSalesOrderBO() {
    if (tableSalesOrderBOObj !== null) {
        tableSalesOrderBOObj.ajax.reload(null, true);
    } else {
        $('#tablesalesorderBO').DataTable().ajax.reload(null, true);
    }

    $('#so-bo-check-all').prop('checked', false);
    updateSelectedSalesOrderBO();
}


function getSelectedSalesOrderBO() {
    var items = [];

    $('#tablesalesorderBO .so-bo-check:checked').each(function () {
        items.push($(this).val());
    });

    return items;
}

function updateSelectedSalesOrderBO() {
    var total = getSelectedSalesOrderBO().length;

    $('#so-bo-selected').text(total + ' baris dipilih');

    var checkable = $('#tablesalesorderBO .so-bo-check:not(:disabled)').length;
    $('#so-bo-check-all').prop('checked', total > 0 && total === checkable);
}

function applyStatusSalesOrderDtl(status) {
    var items = getSelectedSalesOrderBO();

    if (items.length === 0) {
        Swal.fire('Perhatian', 'Pilih minimal satu baris data terlebih dahulu.', 'warning');
        return;
    }

    var statusLabel = (status === 'C') ? 'TUTUP BARIS (JUSTIFIKASI)' : 'AKTIF';

    Swal.fire({
        title: 'Ubah status ' + items.length + ' baris detail?',
        html: 'Status detail Sales Order akan diubah menjadi <b>' + statusLabel + '</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (!result.isConfirmed) {
            return;
        }

        $('#tablesalesorderBO').css('opacity', '0.5');

        $.ajax({
            url: HOST_URL + 'sales/postsales/updateStatusSalesOrderDtl',
            type: 'POST',
            data: {
                items: JSON.stringify(items),
                status: status
            },
            dataType: 'json',
            success: function (res) {
                $('#tablesalesorderBO').css('opacity', '1');

                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message
                    }).then(() => {
                        reload_tableSalesOrderBO();
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                }
            },
            error: function () {
                $('#tablesalesorderBO').css('opacity', '1');
                Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
            }
        });
    });
}

/* =========================== Justifikasi Tolerance =========================== */

function openModalJustifikasiTolerance() {
    var items = getSelectedSalesOrderBO();

    if (items.length === 0) {
        Swal.fire('Perhatian', 'Pilih minimal satu baris data terlebih dahulu.', 'warning');
        return;
    }

    $('#jt_items_preview').val(items.join('\n'));
    $('#jt_justifikasi').val('');
    $('#jt_status').val('C');

    var modalEl = document.getElementById('modalJustifikasiTolerance');

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        $('#modalJustifikasiTolerance').modal('show');
    }
}

function saveJustifikasiTolerance() {
    var items = getSelectedSalesOrderBO();
    var justifikasi = $.trim($('#jt_justifikasi').val());
    var status = $('#jt_status').val();

    if (items.length === 0) {
        Swal.fire('Perhatian', 'Pilih minimal satu baris data terlebih dahulu.', 'warning');
        return;
    }

    if (justifikasi === '') {
        Swal.fire('Perhatian', 'Justifikasi / alasan tolerance wajib diisi.', 'warning');
        $('#jt_justifikasi').focus();
        return;
    }

    var btn = $('#btn-save-justifikasi');
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

    $.ajax({
        url: HOST_URL + 'sales/postsales/justifikasiToleranceSalesOrder',
        type: 'POST',
        data: {
            items: JSON.stringify(items),
            justifikasi: justifikasi,
            status: status
        },
        dataType: 'json',
        success: function (res) {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Justifikasi');

            if (res.success) {
                var modalEl = document.getElementById('modalJustifikasiTolerance');

                if (window.bootstrap && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                } else {
                    $('#modalJustifikasiTolerance').modal('hide');
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message
                }).then(() => {
                    reload_tableSalesOrderBO();
                });
            } else {
                Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
            }
        },
        error: function () {
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> Simpan Justifikasi');
            Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
        }
    });
}

/* ====================== Popup Informasi Delivery Order ====================== */

function soBoEscapeHtml(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function soBoRenderDeliveryOrderInfo(res) {
    var body = $('#modal-do-body');
    var footer = $('#modal-do-footer-info');

    if (!res || !res.success) {
        body.html('<div class="alert alert-warning" style="margin:0;">'
            + soBoEscapeHtml((res && res.message) ? res.message : 'Data delivery order tidak ditemukan.')
            + '</div>');
        footer.text('');
        return;
    }

    var h = res.header || {};
    var detail = res.detail || [];
    var html = '';

    html += '<div class="row"><div class="col-md-6">';
    html += '<table class="so-do-info"><tbody>';
    html += '<tr><th>No. DO</th><td><b>' + soBoEscapeHtml(h.docno) + '</b></td></tr>';
    html += '<tr><th>Tanggal DO</th><td>' + soBoEscapeHtml(h.docdate) + '</td></tr>';
    html += '<tr><th>No. SO</th><td>' + soBoEscapeHtml(h.docnoso) + '</td></tr>';
    html += '<tr><th>Status</th><td>' + soBoEscapeHtml(h.status_desc) + '</td></tr>';
    html += '<tr><th>Cabang</th><td>' + soBoEscapeHtml(h.nmbranch) + '</td></tr>';
    html += '<tr><th>Salesman</th><td>' + soBoEscapeHtml(h.nmsalesman) + '</td></tr>';
    html += '</tbody></table>';
    html += '</div><div class="col-md-6">';
    html += '<table class="so-do-info"><tbody>';
    html += '<tr><th>Customer</th><td>' + soBoEscapeHtml(h.nmcustomer)
        + (h.kdcustomer ? ' <span class="text-muted">(' + soBoEscapeHtml(h.kdcustomer) + ')</span>' : '') + '</td></tr>';
    html += '<tr><th>Alamat</th><td>' + soBoEscapeHtml(h.alamatcustomer) + '</td></tr>';
    html += '<tr><th>Alamat Kirim</th><td>' + soBoEscapeHtml(h.nmcustomerdeliv)
        + (h.alamatdeliv ? '<div class="text-muted">' + soBoEscapeHtml(h.alamatdeliv) + '</div>' : '') + '</td></tr>';
    html += '<tr><th>Keterangan</th><td>' + soBoEscapeHtml(h.keterangan) + '</td></tr>';
    html += '<tr><th>Input</th><td>' + soBoEscapeHtml(h.inputby)
        + (h.inputdate ? ' <span class="text-muted">' + soBoEscapeHtml(h.inputdate) + '</span>' : '') + '</td></tr>';
    html += '</tbody></table>';
    html += '</div></div>';

    html += '<div class="table-responsive" style="max-height:330px;overflow:auto;">';
    html += '<table class="table table-sm table-bordered table-striped table-do-dtl" style="width:100%;margin-bottom:0;">';
    html += '<thead class="text-center"><tr>'
        + '<th style="width:45px;">No</th>'
        + '<th style="min-width:120px;">Kode Barang</th>'
        + '<th style="min-width:180px;">Nama Barang</th>'
        + '<th style="min-width:110px;">Spesifikasi</th>'
        + '<th style="width:70px;">Satuan</th>'
        + '<th style="width:110px;">Qty Kirim</th>'
        + '<th style="width:110px;">Qty SO</th>'
        + '</tr></thead><tbody>';

    if (detail.length === 0) {
        html += '<tr><td colspan="7" class="text-center text-muted">Tidak ada detail pengiriman.</td></tr>';
    } else {
        $.each(detail, function (i, d) {
            html += '<tr>'
                + '<td class="text-center">' + soBoEscapeHtml(d.no) + '</td>'
                + '<td>' + soBoEscapeHtml(d.idbarang) + '</td>'
                + '<td>' + soBoEscapeHtml(d.nmbarang) + '</td>'
                + '<td>' + soBoEscapeHtml(d.idspec) + '</td>'
                + '<td class="text-center">' + soBoEscapeHtml(d.unit) + '</td>'
                + '<td style="text-align:right;">' + soBoEscapeHtml(d.qty) + '</td>'
                + '<td style="text-align:right;">' + soBoEscapeHtml(d.qtyso) + '</td>'
                + '</tr>';
        });
    }

    html += '</tbody><tfoot><tr>'
        + '<th colspan="5" style="text-align:right;">GRAND TOTAL QTY</th>'
        + '<th style="text-align:right;">' + soBoEscapeHtml(res.total_qty) + '</th>'
        + '<th style="text-align:right;">' + soBoEscapeHtml(res.total_qtyso) + '</th>'
        + '</tr></tfoot></table></div>';

    body.html(html);
    footer.text((res.total_row || 0) + ' baris detail | Grand total qty: ' + (res.total_qty || '0'));
}

function showDeliveryOrderInfo(docno) {
    if (!docno) {
        return;
    }

    var modalEl = document.getElementById('modalDeliveryOrderInfo');

    $('#modal-do-body').html('<div class="text-center text-muted" style="padding:20px 0;">'
        + '<i class="fa fa-spinner fa-spin"></i> Memuat data delivery order...</div>');
    $('#modal-do-footer-info').text('');

    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else {
        $('#modalDeliveryOrderInfo').modal('show');
    }

    $.ajax({
        url: HOST_URL + 'sales/postsales/deliveryOrderBalanceInfo',
        type: 'POST',
        data: { docno: docno },
        dataType: 'json',
        success: function (res) {
            soBoRenderDeliveryOrderInfo(res);
        },
        error: function () {
            soBoRenderDeliveryOrderInfo({ success: false, message: 'Tidak dapat terhubung ke server.' });
        }
    });
}

/* ================================ Events ================================ */

$(document).on('change', '#so-bo-check-all', function () {
    var checked = $(this).prop('checked');
    $('#tablesalesorderBO .so-bo-check:not(:disabled)').prop('checked', checked);
    updateSelectedSalesOrderBO();
});

$(document).on('change', '.so-bo-check', function () {
    updateSelectedSalesOrderBO();
});

$(document).on('click', '#btnJustifikasiTolerance', function () {
    openModalJustifikasiTolerance();
});

/* Klik nomor Delivery Order -> popup informasi pengiriman */
$(document).on('click', '#tablesalesorderBO .so-bo-do-link', function (e) {
    e.preventDefault();
    showDeliveryOrderInfo($.trim($(this).attr('data-docno') || $(this).text()));
});

$(document).on('click', '#btn-save-justifikasi', function () {
    saveJustifikasiTolerance();
});

$(document).on('change', '#f_status_dtl', function () {
    reload_tableSalesOrderBO();
});


$(document).ready(function () {
    tableSalesOrderBO();
    updateSelectedSalesOrderBO();
});

