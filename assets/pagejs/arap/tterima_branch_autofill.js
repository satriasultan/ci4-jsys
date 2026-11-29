/* =========================================================
 * AUTOFILL #cabang PADA TANDA TERIMA (SESSION USER LOGIN)
 * ---------------------------------------------------------
 * - Halaman input (belum ada No. Tanda Terima): cabang otomatis
 *   mengikuti session user (idbranchjob/nmbranchjob).
 * - Draft / edit (sudah ada docno): JANGAN ditimpa, karena
 *   cabang harus mengikuti header dokumen.
 * - User tetap boleh mengganti cabang secara manual.
 * Fungsi helper diambil dari arap_branch_autofill.js.
 * ========================================================= */
$(function () {
    var $cabang = $('#cabang');

    if (!$cabang.length) {
        return;
    }

    // Dokumen draft / update: cabang mengikuti data header.
    if (($('#docno').val() || '').toString().trim() !== '') {
        return;
    }

    var sessionBranchId   = ($cabang.attr('data-session-branch-id') || '').toString().trim();
    var sessionBranchName = ($cabang.attr('data-session-branch-name') || '').toString().trim();

    if (sessionBranchId === '' && sessionBranchName === '') {
        return;
    }

    function tterimaApplySessionBranch() {
        if (typeof arapFindBranchFromSession !== 'function'
            || typeof arapApplyInitialBranch !== 'function') {
            return;
        }

        // Cabang session sudah dirender server-side sebagai <option selected>.
        // Pakai langsung supaya tidak bergantung pada hasil pencarian API.
        if (sessionBranchId !== '') {
            var optionExists = $cabang.find('option').filter(function () {
                return ($(this).val() || '').toString().trim() === sessionBranchId;
            }).length > 0;

            if (optionExists) {
                arapApplyInitialBranch({
                    id: sessionBranchId,
                    nmbranch: sessionBranchName || sessionBranchId
                }, true);

                return;
            }
        }

        arapFindBranchFromSession(sessionBranchId, sessionBranchName, function (item) {
            // Bisa saja draft selesai dimuat saat AJAX berjalan.
            if (($('#docno').val() || '').toString().trim() !== '') {
                return;
            }

            if (!item) {
                if (sessionBranchId === '') {
                    return;
                }

                item = {
                    id: sessionBranchId,
                    nmbranch: sessionBranchName || sessionBranchId
                };
            }

            arapApplyInitialBranch(item, true);
        });
    }

    // Beri kesempatan tterima.js menyelesaikan init Select2 & handler change.
    setTimeout(tterimaApplySessionBranch, 0);
});
