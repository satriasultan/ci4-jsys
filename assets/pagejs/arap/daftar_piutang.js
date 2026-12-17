/*
 * Daftar Piutang (AR Outstanding) - menu I.L.A.4
 * Sumber data: sc_trx.ar_hd + sc_trx.ar_allocation (read only)
 */

var table;

function piutangNum(value) {
    var n = parseFloat(value);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function piutangInt(value) {
    var n = parseInt(value, 10);
    if (isNaN(n)) {
        n = 0;
    }
    return n.toLocaleString('en-US');
}

/*
 * Total keseluruhan (mengikuti filter, filter kolom, dan pencarian yang aktif)
 * ditampilkan pada footer grid (#tblDaftarPiutang tfoot).
 */
function renderPiutangTotal(total) {
    var t = total || {};

    $('#piutangFootCount').text(piutangInt(t.total_dokumen) + ' dokumen');
    $('#piutangFootPiutang').text(piutangNum(t.total_piutang));
    $('#piutangFootBayar').text(piutangNum(t.total_bayar));
    $('#piutangFootSisa').text(piutangNum(t.total_outstanding));
}

function tableDaftarPiutang() {
    table = $('#tblDaftarPiutang').DataTable({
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
            "url": HOST_URL + 'arap/transaksi/list_daftar_piutang',
            "type": "POST",
            "data": function (data) {
                data.tglrange = $('#tglrange').val();
                data.customer = $('#customer_filter').val();
                data.status = $('#status_filter').val();
                data.show_paid = $('#show_paid').is(':checked') ? 1 : 0;
                data.colfilters = $('#piutangColFilters').val() || '';
            },
            "dataFilter": function (data) {
                var json = null;

                try {
                    json = jQuery.parseJSON(data);
                } catch (e) {
                    return data;
                }

                if (json && json.dataTables) {
                    renderPiutangTotal(json.dataTables.summary_total);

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

function reloadDaftarPiutang() {
    if (!$.fn.DataTable.isDataTable('#tblDaftarPiutang')) {
        tableDaftarPiutang();
        return;
    }

    $('#tblDaftarPiutang').DataTable().ajax.reload();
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
    reloadDaftarPiutang();
    hideFilterModal();
});

$(document).on('click', '#btn-reset', function () {
    $('#tglrange').val('');
    $('#customer_filter').val('');
    $('#status_filter').val('ALL');
    $('#show_paid').prop('checked', false);
    $('#piutangColFilters').val('');

    if (window.piutangColFilter && typeof window.piutangColFilter.resetAll === 'function') {
        window.piutangColFilter.resetAll();
    }

    if ($.fn.DataTable.isDataTable('#tblDaftarPiutang')) {
        $('#tblDaftarPiutang').DataTable().ajax.reload();
    }
});

$(function () {
    if ($('#tblDaftarPiutang').length) {
        tableDaftarPiutang();
    }
});

/* =====================================================================
   DETAIL PIUTANG (AR_Hd / OPENAR / ALLOCATION)
   ===================================================================== */

function arEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function renderArJournal(journal) {
    var body = $('#tblPiutangJournal tbody');
    body.empty();
    $('#piutang_modal_lines').text((journal.length || 0) + ' baris');

    if (!journal.length) {
        body.append('<tr><td colspan="13" class="text-center text-muted">'
            + 'Tidak ada jurnal piutang untuk dokumen ini.</td></tr>');
        return;
    }

    $.each(journal, function (i, j) {
        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td class="text-center">' + arEsc(j.journal_type) + '</td>'
            + '<td>' + arEsc(j.idcoa) + '</td>'
            + '<td>' + arEsc(j.idbarang) + '</td>'
            + '<td>' + arEsc(j.namabarang) + '</td>'
            + '<td class="piutang-ket">' + arEsc(j.keterangan) + '</td>'
            + '<td class="text-end">' + arEsc(j.qty) + '</td>'
            + '<td class="text-end">' + arEsc(j.harga) + '</td>'
            + '<td class="text-end">' + arEsc(j.nilai) + '</td>'
            + '<td class="text-center">' + arEsc(j.currcode) + '</td>'
            + '<td class="text-end">' + arEsc(j.kurs) + '</td>'
            + '<td class="text-end">' + arEsc(j.debet) + '</td>'
            + '<td class="text-end">' + arEsc(j.kredit) + '</td>'
            + '</tr>');
    });
}

function piutangStatusClass(status) {
    switch ((status || '').toUpperCase()) {
        case 'PAID':
            return 'success';
        case 'PARTIAL':
            return 'warning';
        case 'OVERDUE':
            return 'danger';
        case 'OPEN':
            return 'info';
        case 'VOID':
            return 'dark';
        default:
            return 'secondary';
    }
}

function piutangInfoRow(label1, value1, label2, value2) {
    return '<tr>'
        + '<td class="piutang-info-label">' + arEsc(label1) + '</td>'
        + '<td class="piutang-info-value">' + arEsc(value1 === null || value1 === undefined ? '-' : value1) + '</td>'
        + '<td class="piutang-info-label">' + arEsc(label2) + '</td>'
        + '<td class="piutang-info-value">' + arEsc(value2 === null || value2 === undefined ? '-' : value2) + '</td>'
        + '</tr>';
}

/* Riwayat penerimaan kas/bank yang melunasi piutang */
function renderPiutangPayments(payments) {
    var list = payments || [];
    var body = $('#tblPiutangPayments tbody');
    body.empty();
    $('#piutang_pay_count').text((list.length || 0) + ' bukti');

    if (!list.length) {
        body.append('<tr><td colspan="7" class="text-center text-muted">'
            + 'Belum ada penerimaan kas/bank yang melunasi piutang ini.</td></tr>');
        return;
    }

    $.each(list, function (i, p) {
        var kas = p.prkkas
            ? arEsc(p.prkkas) + (p.nm_prkkas ? '<br><small class="text-muted">' + arEsc(p.nm_prkkas) + '</small>' : '')
            : '-';

        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td><span class="fw-semibold">' + arEsc(p.bukti) + '</span></td>'
            + '<td class="text-center">' + arEsc(p.tgl_bayar) + '</td>'
            + '<td>' + kas + '</td>'
            + '<td class="piutang-ket">' + arEsc(p.keterangan) + '</td>'
            + '<td class="text-end">' + arEsc(p.nilai_bayar) + '</td>'
            + '<td class="text-center">' + arEsc(p.status || '-') + '</td>'
            + '</tr>');
    });
}

/* Rincian COA pada baris penerimaan kas/bank */
function renderPiutangPayCoa(lines) {
    var list = lines || [];
    var body = $('#tblPiutangPayCoa tbody');
    body.empty();
    $('#piutang_paycoa_count').text((list.length || 0) + ' baris');

    if (!list.length) {
        body.append('<tr><td colspan="7" class="text-center text-muted">'
            + 'Tidak ada rincian COA pembayaran.</td></tr>');
        return;
    }

    $.each(list, function (i, l) {
        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td>' + arEsc(l.bukti) + '</td>'
            + '<td>' + arEsc(l.idcoa) + '</td>'
            + '<td>' + arEsc(l.nmcoa) + '</td>'
            + '<td class="text-center">' + arEsc(l.dk) + '</td>'
            + '<td class="text-end">' + arEsc(l.nilai) + '</td>'
            + '<td class="piutang-ket">' + arEsc(l.keterangan) + '</td>'
            + '</tr>');
    });
}

/* Jurnal pembayaran (jurnal_hd / jurnal_dt) milik penerimaan kas/bank */
function renderPiutangPayJurnal(lines) {
    var list = lines || [];
    var body = $('#tblPiutangPayJurnal tbody');
    body.empty();
    $('#piutang_payjurnal_count').text((list.length || 0) + ' baris');

    if (!list.length) {
        body.append('<tr><td colspan="9" class="text-center text-muted">'
            + 'Jurnal pembayaran belum diposting (jurnal_hd / jurnal_dt).</td></tr>');
        return;
    }

    $.each(list, function (i, j) {
        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td>' + arEsc(j.bukti) + '</td>'
            + '<td class="text-center">' + arEsc(j.trxdate) + '</td>'
            + '<td class="text-center">' + arEsc(j.account_role) + '</td>'
            + '<td>' + arEsc(j.idcoa) + '</td>'
            + '<td>' + arEsc(j.nmcoa) + '</td>'
            + '<td class="text-end">' + arEsc(j.debet) + '</td>'
            + '<td class="text-end">' + arEsc(j.kredit) + '</td>'
            + '<td class="piutang-ket">' + arEsc(j.keterangan) + '</td>'
            + '</tr>');
    });
}

function openDetailPiutangModal() {
    var el = document.getElementById('modalDetailPiutang');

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
        $('#modalDetailPiutang').modal('show');
    }
}

function showDetailPiutang(docno) {
    openDetailPiutangModal();

    $('#piutang_modal_docno').text(docno || '-');
    $('#piutang_detail_error').addClass('d-none').text('');
    $('#piutang_detail_content').addClass('d-none');
    $('#tblPiutangJournal tbody').empty();
    $('#piutang_modal_lines').text('0 baris');
    $('#tblPiutangInfo tbody').empty();
    $('#tblPiutangPayments tbody').empty();
    $('#tblPiutangPayCoa tbody').empty();
    $('#tblPiutangPayJurnal tbody').empty();
    $('#piutang_pay_count').text('0 bukti');
    $('#piutang_paycoa_count').text('0 baris');
    $('#piutang_payjurnal_count').text('0 baris');
    $('#piutangSumPiutang, #piutangSumBayar, #piutangSumSisa').text('0.00');
    $('#piutangSumStatus').text('-');
    $('#piutang_detail_loading').removeClass('d-none');

    $.ajax({
        url: HOST_URL + 'arap/transaksi/detail_daftar_piutang',
        type: 'POST',
        dataType: 'json',
        data: { docno: docno }
    }).done(function (res) {
        if (!res || res.success !== true) {
            $('#piutang_detail_loading').addClass('d-none');
            $('#piutang_detail_error').removeClass('d-none')
                .text((res && res.message) ? res.message : 'Detail tidak ditemukan.');
            return;
        }

        $('#piutang_modal_docno').text(res.docno || docno || '-');
        renderPiutangHeader(res.header || {});
        renderPiutangPayments(res.payments || []);
        renderPiutangPayCoa(res.payment_lines || []);
        renderPiutangPayJurnal(res.payment_journal || []);
        renderArJournal(res.journal || []);

        $('#piutang_detail_loading').addClass('d-none');
        $('#piutang_detail_content').removeClass('d-none');
    }).fail(function (xhr) {
        $('#piutang_detail_loading').addClass('d-none');
        $('#piutang_detail_error').removeClass('d-none')
            .text('Gagal memuat detail (' + xhr.status + ' ' + (xhr.statusText || '') + ').');
    });
}

$(document).on('click', '.btn-detail-piutang', function () {
    showDetailPiutang($(this).data('docno'));
});

/* Ringkasan piutang: nilai, total bayar, sisa, status, dan info header */
function renderPiutangHeader(header) {
    var h = header || {};
    var status = (h.payment_status || '').toUpperCase();

    $('#piutangSumPiutang').text(piutangNum(h.nilai_piutang));
    $('#piutangSumBayar').text(piutangNum(h.total_bayar));
    $('#piutangSumSisa').text(piutangNum(h.outstanding));
    $('#piutangSumStatus').html('<span class="badge bg-' + piutangStatusClass(status) + '">'
        + arEsc(status || '-') + '</span>');

    var kas = h.prkkas_bayar
        ? arEsc(h.prkkas_bayar) + (h.nm_prkkas_bayar ? ' - ' + arEsc(h.nm_prkkas_bayar) : '')
        : '-';

    var body = $('#tblPiutangInfo tbody');
    body.empty();
    body.append(piutangInfoRow('Jenis Dokumen', h.source_doctype, 'No. Dokumen', h.source_docno));
    body.append(piutangInfoRow('Kode Customer', h.kdcustomer, 'Nama Customer', h.ncustomer));
    body.append(piutangInfoRow('Tgl Dokumen', h.docdate, 'Jatuh Tempo', h.duedate));
    body.append(piutangInfoRow('Mata Uang', h.currcode, 'Kurs', piutangNum(h.kurs)));
    body.append(piutangInfoRow('Aging (Hari)', piutangInt(h.aging_days), 'Jumlah Bukti Bayar', piutangInt(h.jml_bukti_bayar)));
    body.append(piutangInfoRow('Pembayaran Terakhir', h.bukti_bayar_last, 'Tanggal Bayar', h.tgl_bayar_last));
    body.append(piutangInfoRow('Kas / Bank Pembayaran', kas, 'Daftar Bukti', h.daftar_bukti_bayar));
}

