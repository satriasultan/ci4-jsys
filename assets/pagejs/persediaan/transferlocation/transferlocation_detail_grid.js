/* =========================================================================
 * TRANSFER LOKASI (I.Q.A.2) — GRID DETAIL READ-ONLY (HALAMAN VIEW)
 * -------------------------------------------------------------------------
 * Tampilan grid disamakan dengan halaman input (Add Standart Cost style):
 * tabel, search, dan sort. TANPA kolom aksi, tanpa tombol tambah/hapus,
 * tanpa simpan final, dan tanpa shortcut keyboard (view only).
 * Endpoint: GET persediaan/trans/list_trx_transfer_location_dtl_grid
 * ========================================================================= */

var tlViewState = {
    rows: [],
    search: '',
    sort: { key: null, dir: 'asc' }
};

function tlViewTable()  { return $('#tmp_transferlocationdtl'); }
function tlViewBody()   { return $('#tmpTransferLocationBody'); }
function tlViewExists() { return tlViewBody().length > 0; }

function tlViewEsc(text) {
    return $('<div>').text(text == null ? '' : String(text)).html();
}

function tlViewNum(value) {
    var n = parseFloat(String(value == null ? '' : value).replace(/,/g, ''));
    return isFinite(n) ? n : 0;
}

function tlViewDec(value, dec) {
    dec = (dec == null) ? 2 : dec;

    return tlViewNum(value).toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: dec
    });
}

function tlViewDocno() {
    return $.trim($('#docno').val() || '');
}

function tlViewToast(message, icon) {
    if (typeof Swal === 'undefined') {
        alert(message);
        return;
    }

    Swal.fire({
        icon: icon || 'info',
        title: 'Informasi',
        text: message
    });
}

/* ------------------------------------------------------------------ */
/* RENDER                                                             */
/* ------------------------------------------------------------------ */
function tlViewVisibleRows() {
    var rows = (tlViewState.rows || []).slice();
    var term = $.trim(String(tlViewState.search || '')).toLowerCase();

    if (term !== '') {
        rows = $.grep(rows, function (r) {
            var hay = [r.idbarang, r.nmbarang, r.batch, r.unit, r.unit_default, r.description]
                .join(' ').toLowerCase();

            return hay.indexOf(term) !== -1;
        });
    }

    var key = tlViewState.sort.key;

    if (key) {
        var dir = (tlViewState.sort.dir === 'desc') ? -1 : 1;
        var numeric = ['conversion_factor', 'qtystock', 'qty', 'qty_base'];

        rows.sort(function (a, b) {
            if (numeric.indexOf(key) !== -1) {
                return (tlViewNum(a[key]) - tlViewNum(b[key])) * dir;
            }

            var av = $.trim(String(a[key] == null ? '' : a[key])).toUpperCase();
            var bv = $.trim(String(b[key] == null ? '' : b[key])).toUpperCase();

            if (av === bv) { return 0; }

            return (av < bv ? -1 : 1) * dir;
        });
    }

    return rows;
}

function tlViewUpdateSortIndicator() {
    tlViewTable().find('thead th.tl-sortable').each(function () {
        var $th = $(this);

        $th.removeClass('tl-sort-asc tl-sort-desc');

        if ($th.data('key') === tlViewState.sort.key) {
            $th.addClass(tlViewState.sort.dir === 'asc' ? 'tl-sort-asc' : 'tl-sort-desc');
        }
    });
}

function tlViewEmptyState() {
    tlViewBody().find('tr.tl-empty-row').remove();

    if (tlViewBody().find('tr').length > 0) { return; }

    var adaData = (tlViewState.rows || []).length > 0;

    var pesan = adaData
        ? '<i class="fa fa-search"></i> Tidak ada data yang cocok dengan pencarian "' +
          tlViewEsc($.trim(tlViewState.search || '')) + '".'
        : '<i class="fa fa-inbox"></i> Tidak ada detail barang untuk dokumen ini.';

    tlViewBody().append(
        '<tr class="tl-empty-row">' +
        '  <td colspan="10" tabindex="0">' + pesan + '</td>' +
        '</tr>'
    );
}

function tlViewRow(row) {
    var desc = $.trim(row.description || '');
    var nmb = $.trim(row.nmbarang || '');
    var batch = $.trim(row.batch || '');
    var stockText = (row.qtystock === null || row.qtystock === undefined)
        ? '-'
        : tlViewDec(row.qtystock, 2);

    return '' +
        '<tr class="tl-row-view">' +
        '  <td class="tl-col-idbarang" title="' + tlViewEsc(row.idbarang) + '">' + tlViewEsc(row.idbarang) + '</td>' +
        '  <td class="tl-col-nmbarang" title="' + tlViewEsc(nmb) + '"><span class="tl-readonly-text">' + tlViewEsc(nmb) + '</span></td>' +
        '  <td title="' + tlViewEsc(batch) + '"><span class="tl-readonly-text">' + tlViewEsc(batch) + '</span></td>' +
        '  <td class="text-center">' + tlViewEsc(row.unit) + '</td>' +
        '  <td class="text-end tl-col-conv"><span class="tl-readonly-number">' + tlViewDec(row.conversion_factor, 0) + '</span></td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + stockText + '</span></td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + tlViewDec(row.qty, 2) + '</span></td>' +
        '  <td class="text-center">' + tlViewEsc(row.unit_default || row.unit) + '</td>' +
        '  <td class="text-end"><span class="tl-readonly-number">' + tlViewDec(row.qty_base, 2) + '</span></td>' +
        '  <td class="tl-col-ket" title="' + tlViewEsc(desc) + '"><span class="tl-readonly-text">' + tlViewEsc(desc) + '</span></td>' +
        '</tr>';
}

function tlViewRender() {
    var $body = tlViewBody();

    if (!$body.length) { return; }

    $body.empty();

    $.each(tlViewVisibleRows(), function (i, row) {
        $body.append(tlViewRow(row));
    });

    tlViewUpdateSortIndicator();
    tlViewEmptyState();
}

/* ------------------------------------------------------------------ */
/* LOAD                                                               */
/* ------------------------------------------------------------------ */
function tlViewLoadRows() {
    $.ajax({
        url: HOST_URL + 'persediaan/trans/list_trx_transfer_location_dtl_grid',
        type: 'GET',
        dataType: 'json',
        data: { docno: tlViewDocno() }
    }).done(function (res) {
        tlViewState.rows = (res && res.items) ? res.items : [];
        tlViewRender();
    }).fail(function () {
        tlViewToast('Gagal memuat data detail', 'error');
    });
}

/* ------------------------------------------------------------------ */
/* INIT                                                               */
/* ------------------------------------------------------------------ */
$(function () {
    if (!tlViewExists()) { return; }

    $('#tlGridSearch')
        .off('input.tlview')
        .on('input.tlview', function () {
            tlViewState.search = $(this).val();
            tlViewRender();
        });

    tlViewTable()
        .find('thead th.tl-sortable')
        .off('click.tlview')
        .on('click.tlview', function () {
            var key = $(this).data('key');

            if (!key) { return; }

            if (tlViewState.sort.key === key) {
                tlViewState.sort.dir = (tlViewState.sort.dir === 'asc') ? 'desc' : 'asc';
            } else {
                tlViewState.sort.key = key;
                tlViewState.sort.dir = 'asc';
            }

            tlViewRender();
        });

    tlViewLoadRows();
});

