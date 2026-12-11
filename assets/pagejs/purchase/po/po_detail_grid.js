/* PO detail grid (read-only) */
var poDetailState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function poDetailEsc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }
function poDetailNum(v) {
    var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}
function poDetailDec(v, dec) {
    dec = dec == null ? 4 : dec;
    return poDetailNum(v).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
}
function poDetailDate(v) {
    if (!v) return '';
    var m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})/);
    return m ? (m[3] + '-' + m[2] + '-' + m[1]) : String(v);
}
function poDetailStatus(code) {
    code = $.trim(String(code || '')).toUpperCase();

    if (code === 'VP' || code === 'VOID PO') return '<span class="badge badge-danger">Void PO</span>';
    if (code === 'F' || code === 'FINAL USER') return '<span class="badge badge-info">Final User</span>';
    if (code === 'E' || code === 'REVISION/EDITING') return '<span class="badge badge-warning">Revision/Editing</span>';
    if (code === 'A' || code === 'APPROVED') return '<span class="badge badge-primary">Approved</span>';
    if (code === '') return '-';

    return '<span class="badge badge-secondary">' + poDetailEsc(code) + '</span>';
}

function poDetailRows() {
    var rows = (poDetailState.rows || []).slice();
    var term = $.trim(String(poDetailState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            return [r.docnopp, r.idbarang, r.nmbarang, r.batch, r.capexno, r.etdnotes, r.unit, r.descriptionpo, r.descriptionpp]
                .join(' ').toLowerCase().indexOf(term) !== -1;
        });
    }

    var key = poDetailState.sort.key;

    if (key) {
        var dir = poDetailState.sort.dir === 'desc' ? -1 : 1;

        rows.sort(function (a, b) {
            if (key === 'qty' || key === 'harga' || key === 'nilai' || key === 'nilaikonversi') {
                return (poDetailNum(a[key]) - poDetailNum(b[key])) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) return 0;
            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function poDetailRender() {
    var $body = $('#poGridBody');

    if (!$body.length) return;

    $body.empty();

    var rows = poDetailRows();

    $.each(rows, function (i, r) {
        $body.append(
            '<tr class="po-row-saved">' +
            '<td>' + poDetailEsc($.trim(r.docnopp || '')) + '</td>' +
            '<td>' + poDetailEsc($.trim(r.idbarang || '')) + '</td>' +
            '<td><span class="po-readonly-text">' + poDetailEsc($.trim(r.nmbarang || '')) + '</span></td>' +
            '<td>' + poDetailEsc($.trim(r.batch || '')) + '</td>' +
            '<td>' + poDetailEsc($.trim(r.capexno || '')) + '</td>' +
            '<td class="text-center">' + poDetailEsc(poDetailDate(r.etd)) + '</td>' +
            '<td>' + poDetailEsc($.trim(r.etdnotes || '')) + '</td>' +
            '<td class="text-center">' + poDetailEsc($.trim(r.unit || '')) + '</td>' +
            '<td class="text-end">' + poDetailDec(r.qty, 4) + '</td>' +
            '<td class="text-end">' + poDetailDec(r.harga, 4) + '</td>' +
            '<td class="text-end">' + poDetailDec(r.nilai, 4) + '</td>' +
            '<td class="text-end">' + poDetailDec(r.nilaikonversi, 4) + '</td>' +
            '<td>' + poDetailEsc($.trim(r.descriptionpo || '')) + '</td>' +
            '<td>' + poDetailEsc($.trim(r.descriptionpp || '')) + '</td>' +
            '<td>' + poDetailStatus(r.status) + '</td>' +
            '</tr>'
        );
    });

    if (!rows.length) {
        $body.append('<tr class="po-empty-row"><td colspan="15" tabindex="0"><i class="fa fa-search"></i> Tidak ada data yang cocok.</td></tr>');
    }

    var qty = 0, nilai = 0, nilaiIdr = 0;

    $.each(poDetailState.rows || [], function (i, r) {
        qty += poDetailNum(r.qty);
        nilai += poDetailNum(r.nilai);
        nilaiIdr += poDetailNum(r.nilaikonversi);
    });

    $('#poDetailTotalQty').text(poDetailDec(qty, 4));
    $('#poDetailTotalNilai').text(poDetailDec(nilai, 4));
    $('#poDetailTotalNilaiIdr').text(poDetailDec(nilaiIdr, 4));
    $('#poDetailRowCount').text((poDetailState.rows || []).length);

    $('#poGrid thead th.po-sortable').each(function () {
        var $th = $(this);
        $th.removeClass('po-sort-asc po-sort-desc');

        if ($th.data('key') === poDetailState.sort.key) {
            $th.addClass(poDetailState.sort.dir === 'asc' ? 'po-sort-asc' : 'po-sort-desc');
        }
    });
}

$(function () {
    if (!$('#poGrid').length) return;

    poDetailState.rows = Array.isArray(window.PO_DTL_ROWS) ? window.PO_DTL_ROWS : [];

    $('#poDetailSearch').off('input.podetail').on('input.podetail', function () {
        poDetailState.search = $(this).val();
        poDetailRender();
    });

    $('#poGrid thead').off('click.podetail', 'th.po-sortable').on('click.podetail', 'th.po-sortable', function () {
        var key = $(this).data('key');

        if (!key) return;

        if (poDetailState.sort.key === key) {
            poDetailState.sort.dir = poDetailState.sort.dir === 'asc' ? 'desc' : 'asc';
        } else {
            poDetailState.sort.key = key;
            poDetailState.sort.dir = 'asc';
        }

        poDetailRender();
    });

    poDetailRender();
});

/* ------------------------------------------------------------------ */
/* HAPUS DOKUMEN PO (HARD DELETE) — a_delete + status F + inputby      */
/* ------------------------------------------------------------------ */
$(document).on('click', '#btnDeletePO', function () {
    var $btn = $(this);
    if ($btn.prop('disabled')) { return; }

    var docno = $.trim($btn.data('docno') || '');
    if (!docno) { alert('Nomor dokumen tidak ditemukan.'); return; }

    var run = function () {
        $btn.prop('disabled', true);
        $.ajax({
            url: HOST_URL + 'purchase/trans/delete_document_po',
            method: 'POST',
            dataType: 'json',
            data: { docno: docno },
            success: function (res) {
                if (res && res.success) {
                    var done = function () { window.location.href = HOST_URL + 'purchase/trans/po'; };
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
        if (confirm('Hapus dokumen ' + docno + '? Data dihapus permanen dan qty PO pada PP akan direvert.')) { run(); }
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: 'Hapus Dokumen PO?',
        html: 'Dokumen <b>' + docno + '</b> akan dihapus permanen dan qty PO pada PP direvert.<br>Data tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33'
    }).then(function (r) { if (r.isConfirmed) { run(); } });
});

