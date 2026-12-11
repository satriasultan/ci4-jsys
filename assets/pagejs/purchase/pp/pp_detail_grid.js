/* =========================================================================
 * PP — GRID DETAIL READ-ONLY (HALAMAN VIEW DETAIL PP)
 * Tampilan disamakan dengan halaman Input PP (pp_theme.css).
 * Data: window.PP_DTL_ROWS (dari controller detailPP).
 * Tanpa aksi, tanpa shortcut input.
 * ========================================================================= */

var ppViewState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function ppViewTable()  { return $('#ppGrid'); }
function ppViewBody()   { return $('#ppGridBody'); }
function ppViewExists() { return ppViewBody().length > 0; }

function ppViewEsc(v) {
    return $('<div>').text(v == null ? '' : String(v)).html();
}

function ppViewNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function ppViewDec(v, dec) {
    dec = (dec == null) ? 4 : dec;

    return ppViewNum(v).toLocaleString('en-US', {
        minimumFractionDigits: dec,
        maximumFractionDigits: dec
    });
}

function ppViewStatus(status) {
    var code = $.trim(String(status || '')).toUpperCase();

    if (code === 'F' || code === 'FINAL USER') {
        return '<span class="badge badge-info" style="font-size:11px;">Final User</span>';
    }

    if (code === 'VP' || code === 'VOID PP') {
        return '<span class="badge badge-danger" style="font-size:11px;">Void PP</span>';
    }

    if (code === 'E' || code === 'REVISION/EDITING') {
        return '<span class="badge badge-warning" style="font-size:11px;">Revision/Editing</span>';
    }

    if (code === '') {
        return '-';
    }

    return '<span class="badge badge-secondary" style="font-size:11px;">' + ppViewEsc(code) + '</span>';
}

function ppViewVisibleRows() {
    var rows = (ppViewState.rows || []).slice();
    var term = $.trim(String(ppViewState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.idbarang, r.nmbarang, r.batch, r.capexno, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = ppViewState.sort.key;

    if (key) {
        var dir = (ppViewState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty') {
                return (ppViewNum(a.qty) - ppViewNum(b.qty)) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) { return 0; }
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function ppViewSortIndicator() {
    ppViewTable().find('thead th.pp-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('pp-sort-asc pp-sort-desc');

        if ($th.data('key') === ppViewState.sort.key) {
            $th.addClass(ppViewState.sort.dir === 'asc' ? 'pp-sort-asc' : 'pp-sort-desc');
        }
    });
}

function ppViewTotals() {
    var qty = 0;

    $.each(ppViewState.rows || [], function (i, r) {
        qty += ppViewNum(r.qty);
    });

    $('#totalQty').text(ppViewDec(qty, 4));
}

function ppViewEmptyState() {
    ppViewBody().find('tr.pp-empty-row').remove();

    if (ppViewBody().find('tr').length > 0) { return; }

    var pesan = (ppViewState.rows || []).length > 0
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' + ppViewEsc($.trim(ppViewState.search)) + '".'
        : '<i class="fa fa-inbox"></i> Tidak ada detail barang untuk dokumen ini.';

    ppViewBody().append('<tr class="pp-empty-row"><td colspan="8" tabindex="0">' + pesan + '</td></tr>');
}

function ppViewRow(r) {
    var desc = $.trim(r.description || '');

    return '' +
        '<tr>' +
        '  <td title="' + ppViewEsc(r.idbarang) + '">' + ppViewEsc($.trim(r.idbarang || '')) + '</td>' +
        '  <td title="' + ppViewEsc(r.nmbarang) + '"><span class="pp-readonly-text">' + ppViewEsc($.trim(r.nmbarang || '')) + '</span></td>' +
        '  <td title="' + ppViewEsc(r.batch) + '"><span class="pp-readonly-text">' + ppViewEsc($.trim(r.batch || '')) + '</span></td>' +
        '  <td>' + ppViewEsc($.trim(r.capexno || '')) + '</td>' +
        '  <td class="text-center">' + ppViewEsc($.trim(r.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="pp-readonly-number">' + ppViewDec(r.qty, 4) + '</span></td>' +
        '  <td title="' + ppViewEsc(desc) + '"><span class="pp-readonly-text">' + ppViewEsc(desc) + '</span></td>' +
        '  <td>' + ppViewStatus(r.status) + '</td>' +
        '</tr>';
}

function ppViewRender() {
    if (!ppViewExists()) { return; }

    ppViewBody().empty();

    $.each(ppViewVisibleRows(), function (i, r) {
        ppViewBody().append(ppViewRow(r));
    });

    ppViewSortIndicator();
    ppViewEmptyState();
    ppViewTotals();
}

$(function () {
    if (!ppViewExists()) { return; }

    ppViewState.rows = Array.isArray(window.PP_DTL_ROWS) ? window.PP_DTL_ROWS : [];

    $('#ppGridSearch')
        .off('input.ppview')
        .on('input.ppview', function () {
            ppViewState.search = $(this).val();
            ppViewRender();
        });

    ppViewTable()
        .find('thead th.pp-sortable')
        .off('click.ppview')
        .on('click.ppview', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (ppViewState.sort.key === key) {
                ppViewState.sort.dir = (ppViewState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                ppViewState.sort.key = key;
                ppViewState.sort.dir = 'asc';
            }

            ppViewRender();
        });

    ppViewRender();
});

/* ------------------------------------------------------------------ */
/* HAPUS DOKUMEN PP (HARD DELETE) — a_delete + status F + inputby     */
/* ------------------------------------------------------------------ */
$(document).on('click', '#btnDeletePP', function () {
    var $btn = $(this);
    if ($btn.prop('disabled')) { return; }

    var docno = $.trim($btn.data('docno') || '');
    if (!docno) { alert('Nomor dokumen tidak ditemukan.'); return; }

    var run = function () {
        $btn.prop('disabled', true);
        $.ajax({
            url: HOST_URL + 'purchase/trans/delete_document_pp',
            method: 'POST',
            dataType: 'json',
            data: { docno: docno },
            success: function (res) {
                if (res && res.success) {
                    var done = function () { window.location.href = HOST_URL + 'purchase/trans/pp'; };
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message || 'Dokumen dihapus.' }).then(done);
                    } else { alert(res.message || 'Dokumen dihapus.'); done(); }
                    return;
                }
                $btn.prop('disabled', false);
                var msg = (res && res.message) ? res.message : 'Gagal menghapus dokumen.';
                if (typeof Swal !== 'undefined') { Swal.fire({ icon: 'error', title: 'Gagal', text: msg }); } else { alert(msg); }
            },
            error: function (xhr) {
                $btn.prop('disabled', false);
                var msg = 'Gagal menghapus dokumen.';
                try { if (xhr.responseJSON && xhr.responseJSON.message) { msg = xhr.responseJSON.message; } } catch (e) { }
                if (typeof Swal !== 'undefined') { Swal.fire({ icon: 'error', title: 'Gagal', text: msg }); } else { alert(msg); }
            }
        });
    };

    if (typeof Swal === 'undefined') {
        if (confirm('Hapus dokumen ' + docno + '? Data dihapus permanen dan tidak dapat dikembalikan.')) { run(); }
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: 'Hapus Dokumen PP?',
        html: 'Dokumen <b>' + docno + '</b> akan dihapus permanen.<br>Data tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33'
    }).then(function (r) { if (r.isConfirmed) { run(); } });
});


