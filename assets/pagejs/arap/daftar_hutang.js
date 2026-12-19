/*
 * Daftar Hutang (AP Outstanding) - menu I.L.A.3
 * Sumber data: sc_trx.v_ap_outstanding (read only)
 */

var table;

function hutangNum(value) {
    var n = parseFloat(value);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function hutangInt(value) {
    var n = parseInt(value, 10);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('en-US');
}

/*
 * Total keseluruhan (mengikuti filter, filter kolom, dan pencarian yang aktif)
 * ditampilkan pada footer grid (#tblDaftarHutang tfoot).
 */
function renderHutangTotal(total) {
    var t = total || {};

    $('#hutangFootCount').text(hutangInt(t.total_dokumen) + ' dokumen');
    $('#hutangFootHutang').text(hutangNum(t.total_hutang));
    $('#hutangFootBayar').text(hutangNum(t.total_bayar));
    $('#hutangFootSisa').text(hutangNum(t.total_outstanding));
}

function tableDaftarHutang() {
    table = $('#tblDaftarHutang').DataTable({
        "processing": true, //Feature control the processing indicator.
        "serverSide": true, //Feature control DataTables' server-side processing mode.
        "order": [], //Initial no order.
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
        "buttons": [
            'pageLength', 'excel'
        ],
        "ajax": {
            "url": HOST_URL + 'arap/transaksi/list_daftar_hutang',
            "type": "POST",
            "data": function (data) {
                data.tglrange = $('#tglrange').val();
                data.supplier = $('#supplier_filter').val();
                data.status = $('#status_filter').val();
                data.show_paid = $('#show_paid').is(':checked') ? 1 : 0;
                data.colfilters = $('#hutangColFilters').val() || '';
            },
            "dataFilter": function (data) {
                var json = null;

                try {
                    json = jQuery.parseJSON(data);
                } catch (e) {
                    return data;
                }

                if (json && json.dataTables) {
                    renderHutangTotal(json.dataTables.summary_total);

                    if (json.dataTables.error) {
                        console.warn(json.dataTables.error);
                    }

                    json.draw = json.dataTables.draw;
                    json.recordsTotal = json.dataTables.recordsTotal;
                    json.recordsFiltered = json.dataTables.recordsFiltered;
                    json.data = json.dataTables.data;
                }

                return JSON.stringify(json); // return JSON string
            }
        },

        //Set column definition initialisation properties.
        "columnDefs": [
            {
                "targets": [0, 1],
                "orderable": false,
                "className": "text-center"
            },
            {
                "targets": [8, 9, 10, 11],
                "className": "text-right"
            },
            {
                "targets": [12, 13],
                "orderable": false,
                "className": "text-center"
            }
        ]
    });

    return table;
}

function reloadDaftarHutang() {
    if (!$.fn.DataTable.isDataTable('#tblDaftarHutang')) {
        tableDaftarHutang();
        return;
    }

    $('#tblDaftarHutang').DataTable().ajax.reload();
}

function hideFilterModal() {
    var modalEl = document.getElementById('filter');

    if (!modalEl) {
        return;
    }

    if (window.bootstrap && window.bootstrap.Modal) {
        var inst = window.bootstrap.Modal.getInstance(modalEl);
        if (!inst) {
            inst = new window.bootstrap.Modal(modalEl);
        }
        inst.hide();
    } else if ($.fn.modal) {
        $('#filter').modal('hide');
    }
}

$(document).on('click', '#btn-filter', function () {
    reloadDaftarHutang();
    hideFilterModal();
});

$(document).on('click', '#btn-reset', function () {
    $('#tglrange').val('');
    $('#supplier_filter').val('');
    $('#status_filter').val('ALL');
    $('#show_paid').prop('checked', false);
    $('#hutangColFilters').val('');

    if (window.hutangColFilter && typeof window.hutangColFilter.resetAll === 'function') {
        window.hutangColFilter.resetAll();
    }

    if ($.fn.DataTable.isDataTable('#tblDaftarHutang')) {
        $('#tblDaftarHutang').DataTable().ajax.reload();
    }
});

$(function () {
    if ($('#tblDaftarHutang').length) {
        tableDaftarHutang();
    }
});

/* =====================================================================
   DETAIL RIWAYAT PEMBAYARAN HUTANG (debet / kredit)
   ===================================================================== */

function lpbEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function hutangPayDk(value) {
    return String(value === null || value === undefined ? '' : value).toUpperCase();
}

/* Satu grid: baris debet/kredit pembayaran + ringkasan di footer grid */
function renderHutangPayGrid(payload) {
    var data  = payload || {};
    var lines = data.payment_lines || [];
    var pays  = data.payments || [];
    var head  = data.header || {};
    var body  = $('#tblHutangPayGrid tbody');
    var totalDebet = 0;
    var totalKredit = 0;

    body.empty();
    $('#hutang_pay_count').text(hutangInt(pays.length) + ' bukti');

    if (!lines.length) {
        body.append('<tr><td colspan="8" class="text-center text-muted">'
            + 'Belum ada pembayaran Bukti Kas/Bank Keluar untuk hutang ini.</td></tr>');
    } else {
        $.each(lines, function (i, l) {
            var nilai = parseFloat(l.nilai) || 0;
            var debet = '';
            var kredit = '';

            if (hutangPayDk(l.dk) === 'K') {
                totalKredit += nilai;
                kredit = hutangNum(nilai);
            } else {
                totalDebet += nilai;
                debet = hutangNum(nilai);
            }

            body.append('<tr>'
                + '<td class="text-center">' + (i + 1) + '</td>'
                + '<td class="fw-semibold">' + lpbEsc(l.bukti) + '</td>'
                + '<td class="text-center">' + lpbEsc(l.tgl_bayar || '-') + '</td>'
                + '<td>' + lpbEsc(l.idcoa) + '</td>'
                + '<td>' + lpbEsc(l.nmcoa) + '</td>'
                + '<td class="hutang-ket">' + lpbEsc(l.keterangan) + '</td>'
                + '<td class="text-end">' + debet + '</td>'
                + '<td class="text-end">' + kredit + '</td>'
                + '</tr>');
        });
    }

    var jmlPelunasan = parseInt(head.jml_bukti_bayar, 10);

    if (isNaN(jmlPelunasan) || jmlPelunasan <= 0) {
        jmlPelunasan = pays.length;
    }

    $('#hutangPayFootDebet').text(hutangNum(totalDebet));
    $('#hutangPayFootKredit').text(hutangNum(totalKredit));
    $('#hutangPayHutang').text(hutangNum(head.nilai_hutang));
    $('#hutangPayJml').text(hutangInt(jmlPelunasan) + ' kali');
    $('#hutangPayBayar').text(hutangNum(head.total_bayar));
    $('#hutangPaySisa').text(hutangNum(head.outstanding));
}

function openDetailLpbModal() {
    var el = document.getElementById('modalDetailLpb');

    if (!el) {
        return;
    }

    if (window.bootstrap && window.bootstrap.Modal) {
        var inst = window.bootstrap.Modal.getInstance(el);
        if (!inst) {
            inst = new window.bootstrap.Modal(el);
        }
        inst.show();
    } else if ($.fn.modal) {
        $('#modalDetailLpb').modal('show');
    }
}

function showDetailHutang(docno) {
    openDetailLpbModal();

    $('#lpb_modal_docno').text(docno || '-');
    $('#lpb_detail_error').addClass('d-none').text('');
    $('#lpb_detail_content').addClass('d-none');
    $('#tblHutangPayGrid tbody').empty();
    $('#hutang_pay_count').text('0 bukti');
    $('#hutangPayFootDebet, #hutangPayFootKredit').text('0.00');
    $('#hutangPayHutang, #hutangPayBayar, #hutangPaySisa').text('0.00');
    $('#hutangPayJml').text('0 kali');
    $('#lpb_detail_loading').removeClass('d-none');

    $.ajax({
        url: HOST_URL + 'arap/transaksi/detail_daftar_hutang',
        type: 'POST',
        dataType: 'json',
        data: { docno: docno }
    }).done(function (res) {
        if (!res || res.success !== true) {
            $('#lpb_detail_loading').addClass('d-none');
            $('#lpb_detail_error').removeClass('d-none')
                .text((res && res.message) ? res.message : 'Detail tidak ditemukan.');
            return;
        }

        $('#lpb_modal_docno').text(res.docno || docno || '-');
        renderHutangPayGrid(res);

        $('#lpb_detail_loading').addClass('d-none');
        $('#lpb_detail_content').removeClass('d-none');
    }).fail(function (xhr) {
        $('#lpb_detail_loading').addClass('d-none');
        $('#lpb_detail_error').removeClass('d-none')
            .text('Gagal memuat detail (' + xhr.status + ' ' + (xhr.statusText || '') + ').');
    });
}

$(document).on('click', '.btn-detail-hutang', function () {
    showDetailHutang($(this).data('docno'));
});
