/* =========================================================================
 * VOID PO — GRID DETAIL READ-ONLY (HALAMAN VIEW)
 * Tampilan disamakan dengan halaman Input Void PP (voidpo_theme.css).
 * Data: window.VPO_DTL_ROWS (dari controller detailVoidPO).
 * Tanpa aksi, tanpa shortcut input.
 * ========================================================================= */

var vppViewState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function vppViewTable()  { return $('#vpoGrid'); }
function vppViewBody()   { return $('#vpoGridBody'); }
function vppViewExists() { return vppViewBody().length > 0; }

function vppViewEsc(v) {
    return $('<div>').text(v == null ? '' : String(v)).html();
}

function vppViewNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function vppViewDec(v, dec) {
    dec = (dec == null) ? 4 : dec;

    return vppViewNum(v).toLocaleString('en-US', {
        minimumFractionDigits: dec,
        maximumFractionDigits: dec
    });
}

function vppViewStatus(status) {
    var code = $.trim(String(status || '')).toUpperCase();

    if (code === 'VP' || code === 'VOID PO') {
        return '<span class="badge badge-danger" style="font-size:11px;">Void PO</span>';
    }

    if (code === 'F' || code === 'FINAL USER') {
        return '<span class="badge badge-info" style="font-size:11px;">Final User</span>';
    }

    if (code === 'E' || code === 'REVISION/EDITING') {
        return '<span class="badge badge-warning" style="font-size:11px;">Revision/Editing</span>';
    }

    if (code === '') {
        return '-';
    }

    return '<span class="badge badge-secondary" style="font-size:11px;">' + vppViewEsc(code) + '</span>';
}

function vppViewVisibleRows() {
    var rows = (vppViewState.rows || []).slice();
    var term = $.trim(String(vppViewState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopo, r.idbarang, r.nmbarang, r.capexno, r.unit, r.description]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = vppViewState.sort.key;

    if (key) {
        var dir = (vppViewState.sort.dir === 'desc') ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty' || key === 'harga' || key === 'nilai') {
                return (vppViewNum(a.qty) - vppViewNum(b.qty)) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) { return 0; }
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function vppViewSortIndicator() {
    vppViewTable().find('thead th.vpo-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('vpo-sort-asc vpo-sort-desc');

        if ($th.data('key') === vppViewState.sort.key) {
            $th.addClass(vppViewState.sort.dir === 'asc' ? 'vpo-sort-asc' : 'vpo-sort-desc');
        }
    });
}

function vppViewTotals() {
    var qty = 0;
    var nilai = 0;

    $.each(vppViewState.rows || [], function (i, r) {
        qty += vppViewNum(r.qty);
        nilai += vppViewNum(r.nilai);
    });

    $('#totalQty').text(vppViewDec(qty, 4));
    $('#totalNilai').text(vppViewDec(nilai, 4));
    $('#vpoDetailTotalRow').text((vppViewState.rows || []).length);
}

function vppViewEmptyState() {
    vppViewBody().find('tr.vpo-empty-row').remove();

    if (vppViewBody().find('tr').length > 0) { return; }

    var pesan = (vppViewState.rows || []).length > 0
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' + vppViewEsc($.trim(vppViewState.search)) + '".'
        : '<i class="fa fa-inbox"></i> Tidak ada detail barang untuk dokumen ini.';

    vppViewBody().append('<tr class="vpo-empty-row"><td colspan="9" tabindex="0">' + pesan + '</td></tr>');
}

function vppViewRow(r) {
    return '' +
        '<tr>' +
        '  <td title="' + vppViewEsc(r.docnopo) + '">' + vppViewEsc($.trim(r.docnopo || '')) + '</td>' +
        '  <td title="' + vppViewEsc(r.idbarang) + '">' + vppViewEsc($.trim(r.idbarang || '')) + '</td>' +
        '  <td title="' + vppViewEsc(r.nmbarang) + '"><span class="vpo-readonly-text">' + vppViewEsc($.trim(r.nmbarang || '')) + '</span></td>' +
        '  <td>' + vppViewEsc($.trim(r.capexno || '')) + '</td>' +
        '  <td class="text-center">' + vppViewEsc($.trim(r.unit || '')) + '</td>' +
        '  <td class="text-end"><span class="vpo-readonly-number">' + vppViewDec(r.qty, 4) + '</span></td>' +
        '  <td class="text-end"><span class="vpo-readonly-number">' + vppViewDec(r.harga, 4) + '</span></td>' +
        '  <td class="text-end"><span class="vpo-readonly-number">' + vppViewDec(r.nilai, 4) + '</span></td>' +
        '  <td>' + vppViewStatus(r.status) + '</td>' +
        '</tr>';
}

function vppViewRender() {
    if (!vppViewExists()) { return; }

    vppViewBody().empty();

    $.each(vppViewVisibleRows(), function (i, r) {
        vppViewBody().append(vppViewRow(r));
    });

    vppViewSortIndicator();
    vppViewEmptyState();
    vppViewTotals();
}

$(function () {
    if (!vppViewExists()) { return; }

    vppViewState.rows = Array.isArray(window.VPO_DTL_ROWS) ? window.VPO_DTL_ROWS : [];

    $('#vpoGridSearch')
        .off('input.vppview')
        .on('input.vppview', function () {
            vppViewState.search = $(this).val();
            vppViewRender();
        });

    vppViewTable()
        .find('thead th.vpo-sortable')
        .off('click.vppview')
        .on('click.vppview', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (vppViewState.sort.key === key) {
                vppViewState.sort.dir = (vppViewState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                vppViewState.sort.key = key;
                vppViewState.sort.dir = 'asc';
            }

            vppViewRender();
        });

    vppViewRender();
});

/* ------------------------------------------------------------------ */
/* HAPUS DOKUMEN VOID PO (HARD DELETE) — a_delete + status F + inputby */
/* ------------------------------------------------------------------ */
$(document).on('click', '#btnDeleteVoidPO', function () {
    var $btn = $(this);
    if ($btn.prop('disabled')) { return; }

    var docno = $.trim($btn.data('docno') || '');
    if (!docno) { alert('Nomor dokumen tidak ditemukan.'); return; }

    var run = function () {
        $btn.prop('disabled', true);
        $.ajax({
            url: HOST_URL + 'purchase/trans/delete_document_voidpo',
            method: 'POST',
            dataType: 'json',
            data: { docno: docno },
            success: function (res) {
                if (res && res.success) {
                    var done = function () { window.location.href = HOST_URL + 'purchase/trans/voidpo'; };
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
        if (confirm('Hapus dokumen ' + docno + '? Data dihapus permanen dan qty void PO akan direvert.')) { run(); }
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: 'Hapus Dokumen Void PO?',
        html: 'Dokumen <b>' + docno + '</b> akan dihapus permanen dan qty void PO direvert.<br>Data tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33'
    }).then(function (r) { if (r.isConfirmed) { run(); } });
});


