/*
 * Laporan Pajak Transaksi (Pajak Masukan / Pajak Keluaran)
 * User: FIKY-PC
 * Developed By: Fiky Ashariza Powered By PhpStorm
 * Copyright© 2020 .All rights reserved.
 */

var table;

function lappajakNum(value) {
    var n = parseFloat(value);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function lappajakSummaryRender(summary) {
    if (!summary) {
        return;
    }

    $('#wrapperSummary').removeClass('lappajak-hidden');

    $('#sum-dpp').html(lappajakNum(summary.dpp));
    $('#sum-pajak').html(lappajakNum(summary.pajak));
    $('#sum-total').html(lappajakNum(summary.total));
    $('#sum-baris').html(parseInt(summary.baris || 0, 10).toLocaleString('en-US'));

    $('#foot-dpp').html(lappajakNum(summary.dpp));
    $('#foot-pajak').html(lappajakNum(summary.pajak));
    $('#foot-total').html(lappajakNum(summary.total));

    /* Rekap per kelompok pajak */
    var rekap = summary.rekap || [];
    var html = '';

    if (rekap.length === 0) {
        html = '<tr><td colspan="5" class="text-center text-muted">Tidak ada transaksi berpajak pada periode ini.</td></tr>';
    } else {
        $.each(rekap, function (i, row) {
            html += '<tr>'
                + '<td>' + row.nmgrouptax + '</td>'
                + '<td class="text-center">' + row.baris + '</td>'
                + '<td class="text-right">' + lappajakNum(row.dpp) + '</td>'
                + '<td class="text-right">' + lappajakNum(row.pajak) + '</td>'
                + '<td class="text-right">' + lappajakNum(row.total) + '</td>'
                + '</tr>';
        });
    }
    $('#rekapBody').html(html);

    /* Posisi PPN keluaran - masukan */
    var posisi = summary.posisi || {};
    var keluar = posisi.keluaran || {};
    var masuk = posisi.masukan || {};

    $('#ppn-kel-dpp').html(lappajakNum(keluar.dpp));
    $('#ppn-kel-pajak').html(lappajakNum(keluar.pajak));
    $('#ppn-mas-dpp').html(lappajakNum(masuk.dpp));
    $('#ppn-mas-pajak').html(lappajakNum(masuk.pajak));

    var selisih = parseFloat(posisi.selisih || 0);
    $('#ppn-selisih').html(lappajakNum(selisih));

    if (selisih < 0) {
        $('#ppn-selisih-label').html('PPN Lebih Bayar');
    } else {
        $('#ppn-selisih-label').html('PPN Kurang Bayar');
    }
}

function tablePajakTrx() {
    table = $('#tablelappajakTrx').DataTable({
        "processing": true,       //Feature control the processing indicator.
        "serverSide": true,        //Feature control DataTables' server-side processing mode.
        "order": [[1, 'desc']],    //Initial order (Tanggal).
        "language": languageDatatable(),
        "paging": false,
        "lengthChange": false,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": false,
        "bFilter": true,
        "dom": "<'row align-items-center mb-2'<'col-sm-6'B><'col-sm-6 text-right'f>>rt<'row mt-2'<'col-12'i>>",
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="fa fa-file-excel-o"></i> Excel',
                className: 'btn btn-success btn-sm'
            }
        ],
        "ajax": {
            "url": HOST_URL + 'pajak/transaksi/list_lappajak',
            "type": "POST",
            "data": function (data) {
                data.typefilter = $('#typefilter').val();
                data.tglrange = $('#tglrange').val();
            },
            "dataFilter": function (data) {
                var json = null;

                try {
                    json = jQuery.parseJSON(data);
                } catch (e) {
                    return data;
                }

                if (json && json.dataTables) {
                    lappajakSummaryRender(json.dataTables.summary);

                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                }

                return JSON.stringify(json);
            }
        },

        //Set column definition initialisation properties.
        "columnDefs": [
            {
                "targets": [-1], //last column
                "orderable": false //set not orderable
            },
            {
                "targets": [9, 13, 15, 16, 17, 18, 19],
                "className": "text-right"
            }
        ]
    });

    return table;
}

function reload_tablePajakTrx() {
    $('#tablelappajakTrx').DataTable().ajax.reload();
}

$(document).on('click', '#btn-filter', function () {
    $('#wrapperSummary').removeClass('lappajak-hidden');
    $('#wrapperTable').removeClass('lappajak-hidden');

    // CEK: sudah pernah init atau belum
    if (!$.fn.DataTable.isDataTable('#tablelappajakTrx')) {
        tablePajakTrx();
    } else {
        reload_tablePajakTrx();
    }
});

$(document).on('click', '#btn-reset', function () {
    $('#typefilter').val('PEMBELIAN');
    $('#tglrange').val('');

    if ($.fn.DataTable.isDataTable('#tablelappajakTrx')) {
        $('#tablelappajakTrx').DataTable().destroy();
        $('#tablelappajakTrx tbody').empty();
    }

    $('#rekapBody').html('<tr><td colspan="5" class="text-center text-muted">-</td></tr>');
    $('#sum-dpp, #sum-pajak, #sum-total, #foot-dpp, #foot-pajak, #foot-total').html('0.00');
    $('#sum-baris').html('0');
    $('#ppn-kel-dpp, #ppn-kel-pajak, #ppn-mas-dpp, #ppn-mas-pajak, #ppn-selisih').html('0.00');
    $('#ppn-selisih-label').html('PPN Kurang / (Lebih) Bayar');

    $('#wrapperSummary').addClass('lappajak-hidden');
    $('#wrapperTable').addClass('lappajak-hidden');
});
