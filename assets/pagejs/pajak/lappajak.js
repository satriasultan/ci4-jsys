/*
 * Laporan Pajak Transaksi (Pajak Masukan / Pajak Keluaran)
 * Corporate style report - ringkasan, rekap kelompok pajak, posisi PPN,
 * dan detail per transaksi.
 *
 * User: FIKY-PC
 * Developed By: Fiky Ashariza Powered By PhpStorm
 * Copyright© 2020 .All rights reserved.
 */

var table;

/* Format angka gaya Indonesia: 1.234.567,89 */
function lappajakNum(value) {
    var n = parseFloat(value);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function lappajakInt(value) {
    var n = parseInt(value, 10);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('id-ID');
}

function lappajakEsc(value) {
    return $('<div/>').text(value === null || value === undefined ? '' : String(value)).html();
}

function lappajakPeriodText() {
    var value = $.trim($('#tglrange').val() || '');
    return value === '' ? 'Semua Periode' : value;
}

function lappajakTypeText() {
    return $('#typefilter').val() === 'PENJUALAN'
        ? 'Pajak Keluaran (Penjualan)'
        : 'Pajak Masukan (Pembelian)';
}

/* Sinkronkan kepala laporan dengan filter yang dipilih */
function lappajakHeaderSync() {
    $('#report-period').text(lappajakPeriodText());
    $('#report-type').text(lappajakTypeText());
}

function lappajakSummaryReset() {
    $('#sum-dpp, #sum-pajak, #sum-total, #foot-dpp, #foot-pajak, #foot-total')
        .html(lappajakNum(0));
    $('#rekap-foot-dpp, #rekap-foot-pajak, #rekap-foot-total').html(lappajakNum(0));
    $('#sum-dokumen, #sum-baris').html(lappajakInt(0));
    $('#rekapBody').html('<tr><td colspan="5" class="ctr text-muted">-</td></tr>');

    $('#ppn-kel-dpp, #ppn-kel-pajak, #ppn-mas-dpp, #ppn-mas-pajak, #ppn-selisih')
        .html(lappajakNum(0));
    $('#ppn-status').removeClass('is-kurang is-lebih is-nihil').addClass('is-nihil').text('Nihil');
    $('#ppnLainBody').empty();
    $('#wrapperPajakLain').addClass('lappajak-hidden');
}

function lappajakSummaryRender(summary) {
    if (!summary) {
        return;
    }

    $('#wrapperSummary').removeClass('lappajak-hidden');

    var dpp     = parseFloat(summary.dpp || 0);
    var pajak   = parseFloat(summary.pajak || 0);
    var total   = parseFloat(summary.total || 0);
    var dokumen = parseInt(summary.dokumen || 0, 10);
    var baris   = parseInt(summary.baris || 0, 10);

    /* KPI */
    $('#sum-dpp').html(lappajakNum(dpp));
    $('#sum-pajak').html(lappajakNum(pajak));
    $('#sum-total').html(lappajakNum(total));
    $('#sum-dokumen').html(lappajakInt(dokumen));
    $('#sum-baris').html(lappajakInt(baris));

    /* Footer detail & rekap memakai total keseluruhan */
    $('#foot-dpp').html(lappajakNum(dpp));
    $('#foot-pajak').html(lappajakNum(pajak));
    $('#foot-total').html(lappajakNum(total));
    $('#rekap-foot-dpp').html(lappajakNum(dpp));
    $('#rekap-foot-pajak').html(lappajakNum(pajak));
    $('#rekap-foot-total').html(lappajakNum(total));

    /* Rekap per kelompok pajak */
    var rekap = summary.rekap || [];
    var html = '';

    if (rekap.length === 0) {
        html = '<tr><td colspan="5" class="ctr text-muted">Tidak ada transaksi berpajak pada periode ini.</td></tr>';
    } else {
        $.each(rekap, function (i, row) {
            html += '<tr>'
                + '<td>' + lappajakEsc(row.nmgrouptax) + '</td>'
                + '<td class="ctr">' + lappajakInt(row.baris) + '</td>'
                + '<td class="num">' + lappajakNum(row.dpp) + '</td>'
                + '<td class="num">' + lappajakNum(row.pajak) + '</td>'
                + '<td class="num">' + lappajakNum(row.total) + '</td>'
                + '</tr>';
        });
    }
    $('#rekapBody').html(html);

    /* Posisi PPN keluaran - masukan */
    var posisi = summary.posisi || {};
    var keluar = posisi.keluaran || {};
    var masuk  = posisi.masukan || {};

    $('#ppn-kel-dpp').html(lappajakNum(keluar.dpp));
    $('#ppn-kel-pajak').html(lappajakNum(keluar.pajak));
    $('#ppn-mas-dpp').html(lappajakNum(masuk.dpp));
    $('#ppn-mas-pajak').html(lappajakNum(masuk.pajak));

    var selisih = parseFloat(posisi.selisih || 0);
    $('#ppn-selisih').html(lappajakNum(Math.abs(selisih)));

    var $badge = $('#ppn-status');
    $badge.removeClass('is-kurang is-lebih is-nihil');

    if (Math.abs(selisih) < 0.005) {
        $badge.addClass('is-nihil').text('Nihil');
    } else if (selisih > 0) {
        $badge.addClass('is-kurang').text('PPN Kurang Bayar');
    } else {
        $badge.addClass('is-lebih').text('PPN Lebih Bayar');
    }

    /* Pajak selain PPN (mis. PPH22) */
    var lain = posisi.lain || [];
    if (lain.length > 0) {
        var lainHtml = '';
        $.each(lain, function (i, row) {
            lainHtml += '<tr>'
                + '<td>' + (row.jenis === 'PENJUALAN' ? 'Penjualan' : 'Pembelian') + '</td>'
                + '<td>' + lappajakEsc(row.idgrouptax) + '</td>'
                + '<td class="num">' + lappajakNum(row.dpp) + '</td>'
                + '<td class="num">' + lappajakNum(row.pajak) + '</td>'
                + '</tr>';
        });
        $('#ppnLainBody').html(lainHtml);
        $('#wrapperPajakLain').removeClass('lappajak-hidden');
    } else {
        $('#ppnLainBody').empty();
        $('#wrapperPajakLain').addClass('lappajak-hidden');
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
        "dom": "<'row align-items-center mb-2'<'col-md-6'B><'col-md-6 text-right'f>>rt<'row mt-2'<'col-12'i>>",
        "buttons": [
            {
                extend: 'excelHtml5',
                text: '<i class="fa fa-file-excel-o"></i> Excel',
                className: 'btn btn-success btn-sm',
                title: 'LAPORAN PAJAK TRANSAKSI',
                footer: true
            },
            {
                text: '<i class="fa fa-print"></i> Cetak',
                className: 'btn btn-primary btn-sm',
                action: function () {
                    lappajakHeaderSync();
                    window.print();
                }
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

/* Reload otomatis jika laporan sudah pernah ditampilkan */
function lappajakReloadIfReady() {
    if ($.fn.DataTable.isDataTable('#tablelappajakTrx')) {
        $('#lappajakHint').addClass('lappajak-hidden');
        $('#wrapperSummary').removeClass('lappajak-hidden');
        $('#wrapperTable').removeClass('lappajak-hidden');
        reload_tablePajakTrx();
    }
}

$(document).on('click', '#btn-filter', function () {
    $('#lappajakHint').addClass('lappajak-hidden');
    $('#wrapperSummary').removeClass('lappajak-hidden');
    $('#wrapperTable').removeClass('lappajak-hidden');
    lappajakHeaderSync();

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

    lappajakSummaryReset();

    $('#wrapperSummary').addClass('lappajak-hidden');
    $('#wrapperTable').addClass('lappajak-hidden');
    $('#lappajakHint').removeClass('lappajak-hidden');

    lappajakHeaderSync();
});

