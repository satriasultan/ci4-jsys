/*
 * Created by PhpStorm.
 *  * User: FIKY-PC
 *  * Date: 12/2/20, 2:32 PM
 *  * Last Modified: 12/2/20, 2:32 PM.
 *  Developed By: Fiky Ashariza Powered By PhpStorm
 *  Copyright© 2020 .All rights reserved.
 *
 */


$('#btn-filter').click(function(){ // button filter event click
    var table_proforma = $('#t_proforma');
    
    // Pastikan untuk menyertakan data filter dalam permintaan AJAX
    var ctypeFilter = $('#ctypeFilter').val(); // Ambil nilai filter ctypeFilter

    // Reload datatable dan kirim data filter ke server
    table_proforma.DataTable().ajax.reload(function(json) {
        // Setelah reload, bisa melakukan tambahan jika perlu
        console.log('Filter applied:', ctypeFilter);
    });

    $('#filter').modal('hide'); // Tutup modal setelah klik filter
});
$('#btn-reset').click(function(){ //button reset event click
    $('#form-filter')[0].reset();
    var table_proforma = $('#t_proforma');
    table_proforma.DataTable().ajax.reload(); //reload datatable ajax
    $('#filter').modal('hide');
});

/* MRP */
var save_method; //for save method string
var table_proforma;
function proformaTable(){
    // var lg = languageDatatable;
    var initTable = function () {
        var table_proforma = $('#t_proforma');
        table_proforma.DataTable({
            "processing": true, //Feature control the processing indicator.
            "serverSide": true, //Feature control DataTables' server-side processing mode.
            "order": [], //Initial no order.
            "language":  languageDatatable(),
            "paging": true,
            "lengthChange": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "responsive": false,
            "lengthMenu": [
                [ 10, 25, 50, -1 ],
                [ '10 rows', '25 rows', '50 rows', 'Show all' ]
            ],
            "createdRow": function (row, data, dataIndex) {
                // var formType = valueForm.slice(-1).toUpperCase().trim(); // Ambil huruf terakhir (A/B)
                var valueRole = $('td', row).eq(3).text().trim();
                if (valueRole === 'JTS') {
                    $('td', row).eq(3).css('background-color', '#446edfff'); // biru
                } else if (valueRole === 'MSMI') {
                    $('td', row).eq(3).css('background-color', '#ff4646ff'); // hijau
                } else if (valueRole === 'MSMJ') {
                    $('td', row).eq(3).css('background-color', '#4ef154ff'); // hijau
                }
                
                var valueForm = $('td', row).eq(4).text().trim();
                if (valueForm === 'PROFORMA') {
                    $('td', row).eq(4).css('background-color', '#ecff73ff'); // biru
                } else if (valueForm === 'INVOICE') {
                    $('td', row).eq(4).css('background-color', '#76e97bff'); // hijau
                }
            },
            // "dom": 'Bfrtip',
            // "buttons": [
            //     'pageLength','excel'
            // ],
            "ajax": {
                "url": HOST_URL + 'sales/presales/list_proforma',
                "type": "POST",
                "data": function(data) {
                    //data.tglrange = $('#tglrange').val();
                    //data.idgroup = $('#idgroup').val();
                },
                "dataFilter": function(data) {
                    var json = jQuery.parseJSON(data);
                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                    return JSON.stringify(json); // return JSON string
                }
            },

            //Set column definition initialisation properties.
            "columnDefs": [
                {
                    "targets": [ -1 ], //last column
                    "orderable": false, //set not orderable
                },
            ],
        });

    };
    return initTable();
}

function reloadTproforma()
{
    var table_proforma = $('#t_proforma');
    table_proforma.DataTable().ajax.reload(); //reload datatable ajax
    //console.log('HALO HALO BANDUNG');
}

/* =========================================================================
 * APPROVAL / DISAPPROVAL INVOICE (I.S.A.3)
 * Otoritas: sc_mst.role_permissions.a_approve1 = 't' untuk kodemenu I.S.A.3
 * ========================================================================= */

function proformaApprvTable() {
    var $t = $('#t_proforma_apprv');
    if (!$t.length || $.fn.DataTable.isDataTable($t)) {
        return;
    }

    $t.DataTable({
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
        "lengthMenu": [
            [10, 25, 50, -1],
            ['10 rows', '25 rows', '50 rows', 'Show all']
        ],
        "ajax": {
            "url": HOST_URL + 'sales/presales/list_proforma_apprv',
            "type": "POST",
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
            { "targets": [0, 1], "orderable": false, "searchable": false }
        ]
    });
}

function reloadTproformaApprv() {
    var $t = $('#t_proforma_apprv');
    if ($t.length && $.fn.DataTable.isDataTable($t)) {
        $t.DataTable().ajax.reload(null, false);
    }
}

/* Set status invoice: 'A' = APPROVED, 'D' = DISAPPROVED */
function proformaSetStatus(docno, status) {
    var approve = (String(status).toUpperCase() === 'A');

    Swal.fire({
        title: approve ? 'Approve invoice ini?' : 'Disapprove invoice ini?',
        html: 'Status dokumen <b>' + docno + '</b> akan diubah menjadi <b>' +
              (approve ? 'APPROVED' : 'DISAPPROVED') + '</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, ubah',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (!r.isConfirmed) return;

        $.ajax({
            url: HOST_URL + 'sales/presales/updateStatusProforma',
            type: 'POST',
            dataType: 'json',
            data: { docno: docno, status: status },
            success: function (res) {
                if (!res || !res.success) {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error');
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || 'Status berhasil diubah'
                }).then(function () {
                    reloadTproforma();
                    reloadTproformaApprv();
                });
            },
            error: function () {
                Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
            }
        });
    });
}

var PF_APPRV_SEL = '#t_proforma_apprv .row-approve-pf';

function pfApprvSelected() {
    var d = { docnos: [], statuses: [] };

    jQuery(PF_APPRV_SEL + ':checked').each(function () {
        d.docnos.push(jQuery(this).val());
        d.statuses.push(jQuery(this).data('status') || 'F');
    });

    return d;
}

function pfApprvCounter() {
    var n = jQuery(PF_APPRV_SEL + ':checked').length;
    jQuery('#count-selected-pf').text(n);
    jQuery('#btn-approve-selected-pf').prop('disabled', n === 0);
}

function pfApprvSyncHeader() {
    var $rows = jQuery(PF_APPRV_SEL);
    var total = $rows.length;
    var checked = $rows.filter(':checked').length;

    jQuery('#pf-check-all')
        .prop('checked', total > 0 && checked === total)
        .prop('indeterminate', checked > 0 && checked < total);
}

jQuery(document).on('change', PF_APPRV_SEL, function () {
    pfApprvCounter();
    pfApprvSyncHeader();
});

jQuery(document).on('change', '#pf-check-all', function () {
    jQuery(PF_APPRV_SEL).prop('checked', jQuery(this).prop('checked'));
    pfApprvCounter();
    pfApprvSyncHeader();
});

jQuery(document).on('draw.dt', function (e, s) {
    if (s && s.nTable && s.nTable.id === 't_proforma_apprv') {
        jQuery('#pf-check-all').prop('checked', false).prop('indeterminate', false);
        pfApprvCounter();
    }
});

jQuery(document).on('click', '#btn-approve-selected-pf', function () {
    var p = pfApprvSelected();
    if (!p.docnos.length) return;

    Swal.fire({
        title: 'Approve ' + p.docnos.length + ' invoice?',
        html: 'Status dokumen terpilih akan diubah menjadi <b>APPROVED</b>.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Ya, approve',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (!r.isConfirmed) return;

        var btn = jQuery('#btn-approve-selected-pf');
        btn.prop('disabled', true);

        jQuery.ajax({
            url: HOST_URL + 'sales/presales/approveMultiProforma',
            type: 'POST',
            data: { docnos: p.docnos, statuses: p.statuses },
            dataType: 'json',
            success: function (res) {
                btn.prop('disabled', false);

                if (!res || !res.success) {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Terjadi kesalahan', 'error');
                    pfApprvCounter();
                    return;
                }

                var lines = [res.count_approved + ' invoice berhasil di-approve.'];
                (res.failed || []).forEach(function (f) { lines.push('GAGAL: ' + f.message); });

                Swal.fire({
                    icon: (res.count_failed === 0) ? 'success' : 'warning',
                    title: (res.count_failed === 0) ? 'Berhasil' : 'Sebagian berhasil',
                    html: lines.join('<br>')
                }).then(function () {
                    reloadTproforma();
                    reloadTproformaApprv();
                    jQuery('#pf-check-all').prop('checked', false).prop('indeterminate', false);
                    pfApprvCounter();
                });
            },
            error: function () {
                btn.prop('disabled', false);
                pfApprvCounter();
                Swal.fire('Error', 'Tidak dapat terhubung ke server', 'error');
            }
        });
    });
});

$(document).ready(function() {
    // steelgradeTable();
    // stdUsage();
    // mrpGroupTable();
    proformaTable();
    proformaApprvTable();
});