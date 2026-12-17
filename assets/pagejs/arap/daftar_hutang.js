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
   DETAIL JURNAL GRNREC (sc_trx.transaction_dt)
   ===================================================================== */

function lpbEsc(value) {
    return $('<div>').text(value === null || value === undefined ? '' : value).html();
}

function renderLpbJournal(journal) {
    var body = $('#tblLpbJournal tbody');
    body.empty();
    $('#lpb_modal_lines').text((journal.length || 0) + ' baris');

    if (!journal.length) {
        body.append('<tr><td colspan="12" class="text-center text-muted">'
            + 'Tidak ada jurnal GRNREC untuk dokumen ini.</td></tr>');
        return;
    }

    $.each(journal, function (i, j) {
        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td>' + lpbEsc(j.idcoa) + '</td>'
            + '<td>' + lpbEsc(j.idbarang) + '</td>'
            + '<td>' + lpbEsc(j.namabarang) + '</td>'
            + '<td class="lpb-ket">' + lpbEsc(j.keterangan) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.qty) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.harga) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.nilai) + '</td>'
            + '<td class="text-center">' + lpbEsc(j.currcode) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.kurs) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.debet) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.kredit) + '</td>'
            + '</tr>');
    });
}

function hutangStatusClass(status) {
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

function hutangInfoRow(label1, value1, label2, value2) {
    return '<tr>'
        + '<td class="hutang-info-label">' + lpbEsc(label1) + '</td>'
        + '<td class="hutang-info-value">' + lpbEsc(value1 === null || value1 === undefined ? '-' : value1) + '</td>'
        + '<td class="hutang-info-label">' + lpbEsc(label2) + '</td>'
        + '<td class="hutang-info-value">' + lpbEsc(value2 === null || value2 === undefined ? '-' : value2) + '</td>'
        + '</tr>';
}

/* Ringkasan hutang: nilai, total bayar (BKK), sisa, status, dan info header */
function renderHutangHeader(header) {
    var h = header || {};
    var status = (h.payment_status || '').toUpperCase();

    $('#hutangSumHutang').text(hutangNum(h.nilai_hutang));
    $('#hutangSumBayar').text(hutangNum(h.total_bayar));
    $('#hutangSumSisa').text(hutangNum(h.outstanding));
    $('#hutangSumStatus').html('<span class="badge bg-' + hutangStatusClass(status) + '">'
        + lpbEsc(status || '-') + '</span>');

    var kas = h.prkkas_bayar
        ? lpbEsc(h.prkkas_bayar) + (h.nm_prkkas_bayar ? ' - ' + lpbEsc(h.nm_prkkas_bayar) : '')
        : '-';

    var body = $('#tblHutangInfo tbody');
    body.empty();
    body.append(hutangInfoRow('Jenis Dokumen', h.source_doctype, 'No. Dokumen', h.source_docno));
    body.append(hutangInfoRow('Kode Supplier', h.kdsupplier, 'Nama Supplier', h.nsupplier));
    body.append(hutangInfoRow('Tgl Dokumen', h.docdate, 'Jatuh Tempo', h.duedate));
    body.append(hutangInfoRow('Mata Uang', h.currcode, 'Kurs', hutangNum(h.kurs)));
    body.append(hutangInfoRow('Aging (Hari)', hutangInt(h.aging_days), 'Jumlah Bukti Bayar', hutangInt(h.jml_bukti_bayar)));
    body.append(hutangInfoRow('Pembayaran Terakhir', h.bukti_bayar_last, 'Tanggal Bayar', h.tgl_bayar_last));
    body.append(hutangInfoRow('Kas / Bank Pembayaran', kas, 'Daftar Bukti', h.daftar_bukti_bayar));
}

/* Riwayat Bukti Kas/Bank Keluar yang melunasi hutang */
function renderHutangPayments(payments) {
    var list = payments || [];
    var body = $('#tblHutangPayments tbody');
    body.empty();
    $('#hutang_pay_count').text((list.length || 0) + ' bukti');

    if (!list.length) {
        body.append('<tr><td colspan="7" class="text-center text-muted">'
            + 'Belum ada pembayaran Bukti Kas/Bank Keluar untuk hutang ini.</td></tr>');
        return;
    }

    $.each(list, function (i, p) {
        var kas = p.prkkas
            ? lpbEsc(p.prkkas) + (p.nm_prkkas ? '<br><small class="text-muted">' + lpbEsc(p.nm_prkkas) + '</small>' : '')
            : '-';

        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td><span class="fw-semibold">' + lpbEsc(p.bukti) + '</span></td>'
            + '<td class="text-center">' + lpbEsc(p.tgl_bayar) + '</td>'
            + '<td>' + kas + '</td>'
            + '<td class="hutang-ket">' + lpbEsc(p.keterangan) + '</td>'
            + '<td class="text-end">' + lpbEsc(p.nilai_bayar) + '</td>'
            + '<td class="text-center">' + lpbEsc(p.status || '-') + '</td>'
            + '</tr>');
    });
}

/* Rincian COA pada baris penggunaan BKK */
function renderHutangPayCoa(lines) {
    var list = lines || [];
    var body = $('#tblHutangPayCoa tbody');
    body.empty();
    $('#hutang_paycoa_count').text((list.length || 0) + ' baris');

    if (!list.length) {
        body.append('<tr><td colspan="7" class="text-center text-muted">'
            + 'Tidak ada rincian COA pembayaran.</td></tr>');
        return;
    }

    $.each(list, function (i, l) {
        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td>' + lpbEsc(l.bukti) + '</td>'
            + '<td>' + lpbEsc(l.idcoa) + '</td>'
            + '<td>' + lpbEsc(l.nmcoa) + '</td>'
            + '<td class="text-center">' + lpbEsc(l.dk) + '</td>'
            + '<td class="text-end">' + lpbEsc(l.nilai) + '</td>'
            + '<td class="hutang-ket">' + lpbEsc(l.keterangan) + '</td>'
            + '</tr>');
    });
}

/* Jurnal pembayaran (jurnal_hd / jurnal_dt) milik BKK pelunasan */
function renderHutangPayJurnal(lines) {
    var list = lines || [];
    var body = $('#tblHutangPayJurnal tbody');
    body.empty();
    $('#hutang_payjurnal_count').text((list.length || 0) + ' baris');

    if (!list.length) {
        body.append('<tr><td colspan="9" class="text-center text-muted">'
            + 'Jurnal pembayaran belum diposting (jurnal_hd / jurnal_dt).</td></tr>');
        return;
    }

    $.each(list, function (i, j) {
        body.append('<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td>' + lpbEsc(j.bukti) + '</td>'
            + '<td class="text-center">' + lpbEsc(j.trxdate) + '</td>'
            + '<td class="text-center">' + lpbEsc(j.account_role) + '</td>'
            + '<td>' + lpbEsc(j.idcoa) + '</td>'
            + '<td>' + lpbEsc(j.nmcoa) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.debet) + '</td>'
            + '<td class="text-end">' + lpbEsc(j.kredit) + '</td>'
            + '<td class="hutang-ket">' + lpbEsc(j.keterangan) + '</td>'
            + '</tr>');
    });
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
    $('#tblLpbJournal tbody').empty();
    $('#lpb_modal_lines').text('0 baris');
    $('#tblHutangInfo tbody').empty();
    $('#tblHutangPayments tbody').empty();
    $('#tblHutangPayCoa tbody').empty();
    $('#tblHutangPayJurnal tbody').empty();
    $('#hutang_pay_count').text('0 bukti');
    $('#hutang_paycoa_count').text('0 baris');
    $('#hutang_payjurnal_count').text('0 baris');
    $('#hutangSumHutang, #hutangSumBayar, #hutangSumSisa').text('0.00');
    $('#hutangSumStatus').text('-');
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
        renderHutangHeader(res.header || {});
        renderHutangPayments(res.payments || []);
        renderHutangPayCoa(res.payment_lines || []);
        renderHutangPayJurnal(res.payment_journal || []);
        renderLpbJournal(res.journal || []);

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
