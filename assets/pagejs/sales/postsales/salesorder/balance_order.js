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
                    data.f_docno = $('#f_docno').val();
                    data.f_customer = $('#f_customer').val();
                    data.f_barang = $('#f_barang').val();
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
                    "targets": [4, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18],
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

$(document).on('click', '#btn-save-justifikasi', function () {
    saveJustifikasiTolerance();
});

$(document).on('keypress', '#f_docno, #f_customer, #f_barang', function (e) {
    if (e.which === 13) {
        e.preventDefault();
        reload_tableSalesOrderBO();
    }
});

$(document).on('change', '#f_status_dtl', function () {
    reload_tableSalesOrderBO();
});


$(document).ready(function () {
    tableSalesOrderBO();
    updateSelectedSalesOrderBO();
});

