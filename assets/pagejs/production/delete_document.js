/* ============================================================================
 * Hapus dokumen produksi: WO, WOE, Material Release, Penerimaan BP, BPNM
 * Pola sama dengan modul Purchase (tombol disabled bila canDelete = false).
 * Dipakai oleh: v_detail_workingorder, v_detail_woe, v_detail_materialrelease,
 *               v_detail_penerimaanbp, v_detail_bpnm
 * ========================================================================== */
(function () {
    var DOCS = {
        '#btnDeleteWODoc':   { url: 'production/trans/delete_document_workingorder',    back: 'production/trans/workingorder',                label: 'WO' },
        '#btnDeleteWOEDoc':  { url: 'production/trans/delete_document_woe',             back: 'production/trans/woe',                         label: 'WOE' },
        '#btnDeleteMRDoc':   { url: 'production/trans/delete_document_materialrelease', back: 'production/trans/materialrelease',             label: 'Material Release' },
        '#btnDeleteBPDoc':   { url: 'production/trans/delete_document_penerimaanbp',    back: 'production/trans/penerimaanbp',                label: 'Penerimaan Barang Produksi' },
        '#btnDeleteBPNMDoc': { url: 'production/trans/delete_document_bpnm',            back: 'production/trans/biaya_produksi_non_material', label: 'Biaya Produksi Non Material' }
    };

    $(document).on('click', Object.keys(DOCS).join(','), function () {
        var $btn = $(this);
        if ($btn.prop('disabled')) { return; }

        var cfg = DOCS['#' + $btn.attr('id')];
        if (!cfg) { return; }

        var docno = $.trim($btn.data('docno') || '');
        if (!docno) { alert('Nomor dokumen tidak ditemukan.'); return; }

        var base = (typeof HOST_URL !== 'undefined') ? HOST_URL : '';
        var url  = $btn.data('url')  || (base + cfg.url);
        var back = $btn.data('back') || (base + cfg.back);

        var run = function () {
            $btn.prop('disabled', true);
            $.ajax({
                url: url,
                method: 'POST',
                dataType: 'json',
                data: { docno: docno },
                success: function (res) {
                    if (res && res.success) {
                        var done = function () { window.location.href = back; };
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
            if (confirm('Hapus dokumen ' + cfg.label + ' ' + docno + '? Data dihapus permanen, stok & jurnal direvert.')) { run(); }
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Hapus Dokumen ' + cfg.label + '?',
            html: 'Dokumen <b>' + docno + '</b> akan dihapus permanen.<br>Stok dan jurnal terkait direvert otomatis.<br>Data tidak dapat dikembalikan.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#d33'
        }).then(function (r) { if (r.isConfirmed) { run(); } });
    });
})();
