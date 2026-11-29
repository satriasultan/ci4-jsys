/* =========================================================
 * PENGELUARAN KAS/BANK - REALTIME BALANCE
 * ---------------------------------------------------------
 * Konsep sama dengan Penerimaan Kas/Bank:
 *   #total      = Nilai header (dpp) yang harus dialokasikan
 *   #totalalokasi = summary detail (debit - kredit)
 *   #balance    = #total - #totalalokasi (0 = balance)
 *
 * - Saat #total berubah  -> #totalalokasi dihitung ulang dari
 *   detail yang ada dan status balance langsung diperbarui.
 * - Saat #nilai detail diketik -> total alokasi dipreview
 *   realtime (belum disimpan), lalu dikembalikan saat modal
 *   ditutup bila batal.
 * ========================================================= */
(function ($) {
    'use strict';

    function toNumber(value) {
        if (typeof window.pengeluaranKBNumber === 'function') {
            return window.pengeluaranKBNumber(value);
        }

        var raw = String(value == null ? '' : value)
            .replace(/[^\d,.-]/g, '')
            .replace(/,/g, '');

        var numberValue = Number(raw);

        return Number.isFinite(numberValue) ? numberValue : 0;
    }

    function formatAmount(value) {
        return Number(value || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function isDebit(dk) {
        return ['D', 'DEBIT', 'DR'].indexOf(dk) !== -1;
    }

    function isKredit(dk) {
        return ['K', 'KREDIT', 'CREDIT', 'CR'].indexOf(dk) !== -1;
    }

    // Ambil baris detail langsung dari DataTable (tanpa AJAX).
    function getDetailRows() {
        var $table = $('#tabpengeluarankbdtl');

        if (!$table.length || !$.fn.DataTable || !$.fn.DataTable.isDataTable($table)) {
            return null;
        }

        var rows = [];

        $table.DataTable().rows().every(function () {
            var row = this.data();

            if (Array.isArray(row)) {
                rows.push(row);
            }
        });

        return rows;
    }

    function sumRows(rows, skipUniqueId) {
        var total = 0;

        (rows || []).forEach(function (row) {
            if (skipUniqueId && String(row[0] || '').trim() === String(skipUniqueId)) {
                return;
            }

            var dk = String(row[4] || '').trim().toUpperCase();
            var nilai = toNumber($('<div>').html(row[6] || '').text());

            if (isDebit(dk)) {
                total += nilai;
            } else if (isKredit(dk)) {
                total -= nilai;
            }
        });

        return total;
    }

    function setTotalAlokasi(value) {
        $('#totalalokasi').val(formatAmount(value));
    }

    function renderBalance() {
        var total = toNumber($('#total').val());
        var totalAlokasi = toNumber($('#totalalokasi').val());
        var selisih = total - totalAlokasi;

        // Nilai header disimpan sebagai dpp; balance = dpp - alokasi.
        $('#dpp').val(total > 0 ? total.toFixed(2) : '');
        $('#balance').val(selisih.toFixed(2));

        var $badge = $('.js-balance-status');

        if ($badge.length) {
            $badge.removeClass('bg-secondary bg-success bg-warning bg-danger text-dark');

            if (total <= 0) {
                $badge.addClass('bg-secondary').text('Nilai belum diisi');
            } else if (Math.abs(selisih) < 0.005) {
                $badge.addClass('bg-success').text('Balance');
            } else if (selisih > 0) {
                $badge.addClass('bg-warning text-dark')
                    .text('Kurang ' + formatAmount(selisih));
            } else {
                $badge.addClass('bg-danger')
                    .text('Lebih ' + formatAmount(Math.abs(selisih)));
            }
        }

        // Tombol final hanya aktif bila status masih E dan sudah balance.
        var $btnFinal = $('#btnSimpan');

        if ($btnFinal.length) {
            var status = String($('#status').val() || '').trim().toUpperCase();
            var editable = status === '' || status === 'E';

            $btnFinal.prop(
                'disabled',
                !editable || total <= 0 || Math.abs(selisih) >= 0.005
            );
        }

        return selisih;
    }

    // Hitung ulang total alokasi dari detail yang sudah tersimpan.
    function refreshBalance() {
        var rows = getDetailRows();

        if (rows !== null) {
            setTotalAlokasi(sumRows(rows));
        }

        return renderBalance();
    }

    // Preview total alokasi saat nilai detail diketik (belum disimpan).
    function previewDetailBalance() {
        var rows = getDetailRows();

        if (rows === null) {
            return;
        }

        var uniqueid = String($('#detail_uniqueid').val() || '').trim();
        var idurut = String($('#detail_idurut').val() || '').trim();
        var isEdit = uniqueid !== '' || idurut !== '';

        var base = sumRows(rows, isEdit ? uniqueid : '');
        var dk = String($('#dk').val() || 'D').trim().toUpperCase();
        var nilai = toNumber($('#nilai').val());
        var preview = base + (isKredit(dk) ? -nilai : nilai);

        setTotalAlokasi(preview);
        renderBalance();
    }

    $(document).on(
        'input.pengeluaranKBBalance change.pengeluaranKBBalance',
        '#total',
        function () {
            refreshBalance();
        }
    );

    $(document).on(
        'input.pengeluaranKBBalance change.pengeluaranKBBalance',
        '#nilai',
        previewDetailBalance
    );

    $(document).on(
        'change.pengeluaranKBBalance',
        '#dk',
        previewDetailBalance
    );

    // Batal / tutup modal: kembalikan total alokasi dari data tersimpan.
    $(document).on(
        'hide.bs.modal.pengeluaranKBBalance',
        '#modalDetailPengeluaranKB',
        function () {
            refreshBalance();
        }
    );

    // Setiap tabel detail selesai draw/reload, hitung ulang.
    $(document).on(
        'draw.dt.pengeluaranKBBalance',
        '#tabpengeluarankbdtl',
        function () {
            refreshBalance();
        }
    );

    $(function () {
        setTimeout(refreshBalance, 0);
    });

    window.pengeluaranKBRefreshBalance = refreshBalance;
    window.pengeluaranKBRenderBalance = renderBalance;
    window.pengeluaranKBPreviewDetailBalance = previewDetailBalance;
})(jQuery);
