/* =========================================================================
 * Tutup Buku Bulanan - UI ringkas
 * ========================================================================= */
var ptbLastPlan = null;

function ptbEsc(s) {
    return String(s === null || s === undefined ? '' : s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function ptbNum(v) {
    var n = parseFloat(v || 0);
    if (isNaN(n)) { n = 0; }
    return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/* nilai dalam sen */
function ptbC(c) {
    var n = parseInt(c || 0, 10);
    if (isNaN(n)) { n = 0; }
    return ptbNum(n / 100);
}

function ptbDate(s) {
    if (!s) { return '-'; }
    var d = String(s).substr(0, 10).split('-');
    return d.length === 3 ? (d[2] + '-' + d[1] + '-' + d[0]) : s;
}

function ptbBadgeClass(status) {
    var st = String(status || '').toUpperCase();
    if (st === 'PASS' || st === 'OPEN') { return 'is-pass'; }
    if (st === 'FAIL' || st === 'CLOSED') { return 'is-fail'; }
    if (st === 'WARNING' || st === 'CHECKING' || st === 'REVIEW' || st === 'REOPENED') { return 'is-warn'; }
    return 'is-idle';
}

function ptbLoading() {
    Swal.fire({
        title: 'Memproses...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: function () { Swal.showLoading(); }
    });
}

function ptbAlert(icon, title, html) {
    Swal.fire({ icon: icon, title: title, html: html, confirmButtonText: 'OK' });
}

function ptbSyncPeriode() {
    var bulan = parseInt($('#ptbBulan').val(), 10) || 1;
    var tahun = parseInt($('#ptbTahun').val(), 10) || 0;
    var periode = ('0' + (tahun % 100)).slice(-2) + ('0' + bulan).slice(-2);

    $('#ptbPeriode').val(periode);

    return { periode: periode, tahun: tahun, bulan: bulan };
}

function ptbParams() {
    var p = ptbSyncPeriode();
    p.approver = $('#ptbApprover').val() || '';

    return p;
}

/* =========================================================================
 * VALIDASI + PRATINJAU
 * ========================================================================= */
function ptbPreview(silent) {
    var tahun = $('#ptbTahun').val();
    if (tahun === '' || !$('#ptbBulan').val()) {
        ptbAlert('warning', 'Periode belum lengkap', 'Pilih bulan dan tahun terlebih dahulu.');
        return;
    }

    if (silent !== true) { ptbLoading(); }

    $.ajax({
        url: HOST_URL + 'tools/proses/closingPreview',
        type: 'POST',
        data: ptbParams(),
        dataType: 'json'
    }).done(function (res) {
        if (silent !== true) { Swal.close(); }

        if (!res || !res.success) {
            ptbAlert('error', 'Validasi gagal', ptbEsc((res && res.message) ? res.message : 'Terjadi kesalahan.'));
            return;
        }

        ptbRenderPlan(res.plan);
    }).fail(function (xhr, status, error) {
        if (silent !== true) { Swal.close(); }
        ptbAlert('error', 'Error', ptbEsc(error || status));
    });
}

function ptbRenderChecks(checks, plan) {
    var html = '';
    $.each(checks, function (i, c) {
        var clickable = (c.status === 'FAIL' && c.code === 'JURNAL');
        var badge = '<span class="ptb-badge ' + ptbBadgeClass(c.status) + (clickable ? ' is-clickable' : '') + '"' +
            (clickable ? ' data-issue="1" title="Klik untuk melihat jurnal bermasalah"' : '') + '>' +
            ptbEsc(c.status) + '</span>';

        html += '<tr>' +
            '<td>' + ptbEsc(c.label) + '</td>' +
            '<td>' + ptbEsc(c.value) + '</td>' +
            '<td class="text-center">' + badge + '</td>' +
            '<td style="white-space:normal;">' + ptbEsc(c.note) + '</td>' +
            '</tr>';
    });
    $('#ptbCheckBody').html(html);
    $('#ptbCheckWrap').removeClass('d-none');
}

function ptbRenderPreview(p) {
    var lines = p.lines || [];
    var html  = '';
    var td = 0, tk = 0;

    $.each(lines, function (i, l) {
        td += parseInt(l.debet || 0, 10);
        tk += parseInt(l.kredit || 0, 10);

        html += '<tr>' +
            '<td class="text-center">' + (i + 1) + '</td>' +
            '<td>' + ptbEsc(l.idcoa) + '</td>' +
            '<td style="white-space:normal;">' + ptbEsc(l.nmcoa) + '</td>' +
            '<td class="ptb-money">' + (l.debet ? ptbC(l.debet) : '-') + '</td>' +
            '<td class="ptb-money">' + (l.kredit ? ptbC(l.kredit) : '-') + '</td>' +
            '</tr>';
    });

    $('#ptbPreviewBody').html(html || '<tr><td colspan="5" class="text-center ptb-hint">Tidak ada saldo akun yang perlu ditutup.</td></tr>');
    $('#ptbPreviewDebet').text(ptbC(td));
    $('#ptbPreviewKredit').text(ptbC(tk));

    if (lines.length === 0) {
        $('#ptbPreviewBadge').text('TIDAK ADA JURNAL').attr('class', 'ptb-badge is-idle');
    } else if (td === tk) {
        $('#ptbPreviewBadge').text('SEIMBANG').attr('class', 'ptb-badge is-pass');
    } else {
        $('#ptbPreviewBadge').text('TIDAK SEIMBANG').attr('class', 'ptb-badge is-fail');
    }
}

function ptbRenderPlan(p) {
    if (!p) { return; }

    ptbLastPlan = p;

    var st = String(p.status || 'OPEN').toUpperCase();
    var s  = p.summary || {};

    $('#ptbStatus')
        .text(st)
        .attr('class', 'ptb-status ' + (st === 'CLOSED' ? 'is-closed' : (st === 'OPEN' ? 'is-open' : 'is-progress')));
    $('#ptbRange').text(ptbDate(p.start) + ' — ' + ptbDate(p.end));

    $('#ptbKpiPendapatan').text(ptbC(s.pendapatan_c));
    $('#ptbKpiBeban').text(ptbC((s.hpp_c || 0) + (s.biaya_c || 0)));
    $('#ptbKpiLaba').text(ptbC(s.laba_rugi_c));
    $('#ptbKpiSaldo').text(ptbC(s.saldo_331201_sebelum_c));

    $('#ptbSumPendapatan').text(ptbC(s.pendapatan_c));
    $('#ptbSumHpp').text(ptbC(s.hpp_c));
    $('#ptbSumBiaya').text(ptbC(s.biaya_c));
    $('#ptbSumPendapatanLain').text(ptbC(s.pendapatan_lain_c));
    $('#ptbSumBiayaLain').text(ptbC(s.biaya_lain_c));
    $('#ptbSumLaba').text(ptbC(s.laba_rugi_buku_c));
    $('#ptbE331Before').text(ptbC(s.saldo_331201_sebelum_c));
    $('#ptbE331After').text(ptbC(s.saldo_331201_sesudah_c));
    $('#ptbSumAkun').text(s.jumlah_coa || 0);

    ptbRenderChecks(p.checks || [], p);
    ptbRenderPreview(p);

    $('#btnProses').prop('disabled', !(p.ok && st !== 'CLOSED'));
    $('#btnReopen').prop('disabled', st !== 'CLOSED');
}

/* =========================================================================
 * PROSES TUTUP BUKU
 * ========================================================================= */
function ptbExecute() {
    var p = ptbLastPlan;
    if (!p) { return; }

    if (!p.ok) {
        ptbAlert('error', 'Validasi belum lolos', ptbEsc((p.blocking || []).join('<br>')));
        return;
    }

    var s = p.summary || {};
    Swal.fire({
        icon: 'question',
        title: 'Proses Tutup Buku',
        html: 'Tutup buku periode <b>' + ptbEsc(p.label) + '</b>?<br><br>' +
              '<div style="text-align:left;font-size:13px;">' +
              'Laba/rugi dibukukan: <b>' + ptbC(s.laba_rugi_buku_c) + '</b><br>' +
              'Saldo laba/rugi setelah closing: <b>' + ptbC(s.saldo_331201_sesudah_c) + '</b><br>' +
              'Akun ditutup: <b>' + (s.jumlah_coa || 0) + '</b>' +
              '</div>',
        showCancelButton: true,
        confirmButtonColor: '#12314f',
        confirmButtonText: 'Proses',
        cancelButtonText: 'Batal'
    }).then(function (res) {
        if (res.isConfirmed) { ptbPostExecute(); }
    });
}

function ptbPostExecute() {
    ptbLoading();

    $.ajax({
        url: HOST_URL + 'tools/proses/closingExecute',
        type: 'POST',
        data: ptbParams(),
        dataType: 'json'
    }).done(function (res) {
        Swal.close();

        if (!res || !res.success) {
            ptbAlert('error', 'Tutup buku gagal', ptbEsc((res && res.message) ? res.message : 'Terjadi kesalahan.'));
            return;
        }

        ptbRenderResult(res.report, true);

        Swal.fire({
            icon: 'success',
            title: 'Tutup buku berhasil',
            html: 'Periode <b>' + ptbEsc((res.report && res.report.label) ? res.report.label : '') + '</b> telah ditutup.',
            confirmButtonText: 'OK'
        });
    }).fail(function (xhr, status, error) {
        Swal.close();
        ptbAlert('error', 'Error', ptbEsc(error || status));
    });
}

/* =========================================================================
 * BUKA KEMBALI PERIODE
 * ========================================================================= */
function ptbReopen() {
    var p = ptbLastPlan;
    if (!p) { return; }

    Swal.fire({
        icon: 'warning',
        title: 'Buka Kembali Periode',
        text: 'Periode akan dibuka dan jurnal penutup dibalik. Alasan wajib diisi.',
        input: 'textarea',
        inputAttributes: { rows: 2 },
        showCancelButton: true,
        confirmButtonColor: '#12314f',
        confirmButtonText: 'Buka Kembali',
        cancelButtonText: 'Batal',
        inputValidator: function (value) {
            if (!value || !value.trim()) { return 'Alasan wajib diisi.'; }
        }
    }).then(function (res) {
        if (!res.isConfirmed) { return; }

        var data = ptbParams();
        data.reason = (res.value || '').trim();

        ptbLoading();

        $.ajax({
            url: HOST_URL + 'tools/proses/closingReopen',
            type: 'POST',
            data: data,
            dataType: 'json'
        }).done(function (out) {
            Swal.close();

            if (!out || !out.success) {
                ptbAlert('error', 'Buka kembali gagal', ptbEsc((out && out.message) ? out.message : 'Terjadi kesalahan.'));
                return;
            }

            ptbRenderResult(out.report, false);
            Swal.fire({
                icon: 'success',
                title: 'Periode dibuka',
                text: 'Silakan koreksi lalu proses kembali.',
                confirmButtonText: 'OK'
            });
        }).fail(function (xhr, status, error) {
            Swal.close();
            ptbAlert('error', 'Error', ptbEsc(error || status));
        });
    });
}

/* =========================================================================
 * HASIL PROSES
 * ========================================================================= */
function ptbRenderResult(report, success) {
    if (!report) { return; }

    if (report.plan) { ptbRenderPlan(report.plan); }

    var st      = String(report.status || '').toUpperCase();
    var ok      = (success === true) || st === 'CLOSED';
    var journal = report.journal;

    var meta = ptbEsc(report.label) + ' · Status ' + ptbEsc(st) +
        (journal ? ' · Jurnal ' + ptbEsc(journal.docno) : '') +
        (report.reversal ? ' · Reversal ' + ptbEsc(report.reversal.docno) : '') +
        ' · Neraca ' + (report.balance_ok ? 'seimbang' : 'tidak seimbang');

    $('#ptbResult')
        .attr('class', 'ptb-result mb-3 ' + (ok ? 'is-success' : 'is-danger'))
        .html('<div class="ptb-result-title">' + (ok ? 'Tutup buku berhasil' : 'Periode dibuka kembali') + '</div>' +
              '<div class="ptb-result-meta">' + meta + '</div>');

    var h = '';
    $.each(report.recon_rows || [], function (i, r) {
        h += '<tr><td>' + ptbEsc(r.label) + '</td>' +
            '<td class="ptb-money">' + ptbC(r.akhir_c) + '</td>' +
            '<td class="ptb-money">' + ptbC(r.awal_c) + '</td></tr>';
    });
    h += '<tr class="ptb-strong"><td>Selisih</td>' +
        '<td class="ptb-money">' + ptbC(report.selisih_c) + '</td>' +
        '<td class="ptb-money">' + ptbC(report.selisih_c) + '</td></tr>';

    $('#ptbResultRekonBody').html(h);
    $('#ptbResultWrap').removeClass('d-none');
}

/* =========================================================================
 * JURNAL BERMASALAH (dibuka dari status FAIL)
 * ========================================================================= */
function ptbOpenIssueModal() {
    var el = document.getElementById('modalPtbIssue');
    if (!el) { return; }

    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    } else if (window.jQuery && $.fn.modal) {
        $('#modalPtbIssue').modal('show');
    } else {
        el.style.display = 'block';
        el.classList.add('show');
    }
}

function ptbIssueTable(rows, isDraft) {
    var h = '<table class="table ptb-table"><thead><tr>' +
        '<th style="width:160px;">Dokumen</th>' +
        '<th style="width:90px;">Tipe</th>' +
        '<th style="width:110px;">Tanggal</th>' +
        '<th style="width:150px;" class="ptb-money">Debit</th>' +
        '<th style="width:150px;" class="ptb-money">Kredit</th>' +
        (isDraft ? '<th>Keterangan</th>' : '<th style="width:130px;" class="ptb-money">Selisih</th>') +
        '<th style="width:80px;"></th></tr></thead><tbody>';

    $.each(rows, function (i, r) {
        h += '<tr>' +
            '<td>' + ptbEsc(r.docno) + '</td>' +
            '<td>' + ptbEsc(r.journal_type) + '</td>' +
            '<td>' + ptbDate(r.trxdate) + '</td>' +
            '<td class="ptb-money">' + ptbC(r.debet_c) + '</td>' +
            '<td class="ptb-money">' + ptbC(r.kredit_c) + '</td>' +
            (isDraft
                ? '<td>' + ptbEsc(r.problem) + '</td>'
                : '<td class="ptb-money">' + ptbC(r.selisih_c) + '</td>') +
            '<td class="text-right">' +
                '<button type="button" class="btn btn-ptb-ghost btn-sm btn-ptb-issue-detail" data-id="' + r.id + '">Detail</button>' +
            '</td></tr>';
    });

    return h + '</tbody></table>';
}

function ptbShowIssues() {
    var p = ptbLastPlan;
    if (!p) { return; }

    var iss = p.issues || {};
    var unb = iss.unbalanced || [];
    var drf = iss.draft || [];
    var tb  = p.trial_balance || {};

    var h = '<div class="ptb-hint mb-3">Periode ' + ptbEsc(p.label) +
        ' &middot; Selisih neraca saldo: <b>' + ptbC(tb.selisih_c || 0) + '</b></div>';

    if (unb.length > 0) {
        h += '<div class="ptb-issue-block">' +
            '<div class="ptb-issue-head">Jurnal tidak seimbang (' + unb.length + ')</div>' +
            ptbIssueTable(unb, false) + '</div>';
    }
    if (drf.length > 0) {
        h += '<div class="ptb-issue-block">' +
            '<div class="ptb-issue-head">Jurnal belum terposting (' + drf.length + ')</div>' +
            ptbIssueTable(drf, true) + '</div>';
    }
    if (unb.length === 0 && drf.length === 0) {
        h += '<div class="ptb-hint">Tidak ada daftar jurnal yang dapat ditampilkan untuk pemeriksaan ini.</div>';
    }

    $('#ptbIssueTitle').text('Jurnal Bermasalah');
    $('#ptbIssueBody').html(h);
    ptbOpenIssueModal();
}

function ptbIssueDetail(id) {
    $('#ptbIssueTitle').text('Detail Jurnal');
    $('#ptbIssueBody').html('<div class="text-center ptb-hint">Memuat...</div>');
    ptbOpenIssueModal();

    $.ajax({
        url: HOST_URL + 'tools/proses/getClosingYearEndJournal',
        type: 'POST',
        data: { jurnal_id: id },
        dataType: 'json'
    }).done(function (res) {
        var back = '<div class="mb-2"><button type="button" class="btn btn-ptb-ghost btn-sm btn-ptb-issue-back">&larr; Kembali</button></div>';

        if (!res || !res.success) {
            $('#ptbIssueBody').html(back +
                '<div class="text-danger">' + ptbEsc((res && res.message) ? res.message : 'Gagal memuat detail.') + '</div>');
            return;
        }

        var hd    = res.detail.header || {};
        var lines = res.detail.lines || [];

        var html = back +
            '<div class="mb-2 ptb-hint"><b>' + ptbEsc(hd.docno) + '</b> &middot; ' + ptbEsc(hd.journal_type) +
            ' &middot; ' + ptbDate(hd.trxdate) + ' &middot; Status ' + ptbEsc(hd.status) + '</div>' +
            '<table class="table ptb-table"><thead><tr>' +
            '<th style="width:50px;">#</th><th style="width:130px;">Akun</th><th>Nama Perkiraan</th>' +
            '<th style="width:150px;" class="ptb-money">Debit</th><th style="width:150px;" class="ptb-money">Kredit</th>' +
            '<th style="width:90px;">Status</th></tr></thead><tbody>';

        var td = 0, tk = 0;
        $.each(lines, function (i, l) {
            td += parseFloat(l.debet || 0);
            tk += parseFloat(l.kredit || 0);
            html += '<tr><td class="text-center">' + ptbEsc(l.seq) + '</td>' +
                '<td>' + ptbEsc(l.idcoa) + '</td>' +
                '<td style="white-space:normal;">' + ptbEsc(l.nmcoa) + '</td>' +
                '<td class="ptb-money">' + (parseFloat(l.debet || 0) ? ptbNum(l.debet) : '-') + '</td>' +
                '<td class="ptb-money">' + (parseFloat(l.kredit || 0) ? ptbNum(l.kredit) : '-') + '</td>' +
                '<td>' + ptbEsc(l.status) + '</td></tr>';
        });

        html += '</tbody><tfoot><tr class="ptb-strong"><th colspan="3" class="text-right">TOTAL</th>' +
            '<th class="ptb-money">' + ptbNum(td) + '</th><th class="ptb-money">' + ptbNum(tk) + '</th>' +
            '<th class="ptb-money">' + ((Math.round(td * 100) === Math.round(tk * 100)) ? 'Seimbang' : 'Selisih ' + ptbNum(td - tk)) + '</th>' +
            '</tr></tfoot></table>';

        $('#ptbIssueBody').html(html);
    }).fail(function (xhr, status, error) {
        $('#ptbIssueBody').html(
            '<div class="mb-2"><button type="button" class="btn btn-ptb-ghost btn-sm btn-ptb-issue-back">&larr; Kembali</button></div>' +
            '<div class="text-danger">Terjadi kesalahan: ' + ptbEsc(error || status) + '</div>');
    });
}

function ptbInit() {
    $('#btnPilihPeriode').on('click', function () { ptbPreview(); });
    $('#btnValidasi').on('click', function () { ptbPreview(); });
    $('#btnProses').on('click', ptbExecute);
    $('#btnReopen').on('click', ptbReopen);

    $(document).on('click', '[data-issue="1"]', ptbShowIssues);
    $(document).on('click', '.btn-ptb-issue-detail', function () { ptbIssueDetail($(this).data('id')); });
    $(document).on('click', '.btn-ptb-issue-back', ptbShowIssues);

    ptbPreview(true);
}

/* Alias kompatibilitas menu lama */
function tutupBulan() {
    ptbExecute();
}
