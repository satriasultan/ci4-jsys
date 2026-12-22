/*
 * materialrelease_from_woe.js
 * Add-on halaman Input Material Release dari Detail WOE.
 * TIDAK mengubah materialrelease.js. Melengkapi:
 *  - prefill + lock WOE/WO/BOM/buildfor/buildunit/bagian dari data WOE
 *  - generate draft (sc_tmp) memakai endpoint existing save_materialrelease_from_wo
 *  - docno / tanggal / gudang dapat diubah selama draft (status E)
 *  - ganti gudang -> refresh informasi stok grid
 */
(function () {
    'use strict';

    var cfg = window.MR_FROM_WOE || null;
    if (!cfg || !cfg.active) { return; }

    var generating = false;
    var pending    = false;
    var submitting = false;
    var renaming   = false;
    var lastLoc    = '';
    var lastDate   = '';
    var dateTimer  = null;

    function up(v) {
        return (v === null || v === undefined) ? '' : String(v).toUpperCase().trim();
    }

    function tv(v) {
        return (v === null || v === undefined) ? '' : String(v).trim();
    }

    function docParts() {
        return {
            prefix: up($('#prefix').val()),
            infix : up($('#infix').val()),
            suffix: up($('#suffix').val())
        };
    }

    function buildDocno() {
        var p = docParts();
        if (!p.prefix || !p.infix || !p.suffix) { return ''; }
        return p.prefix + '/' + p.infix + '/' + p.suffix;
    }

    function applyDocParts(doc) {
        var p = String(doc || '').split('/');
        if (p.length !== 3) { return; }
        $('#prefix').val(up(p[0]));
        $('#infix').val(up(p[1]));
        $('#suffix').val(up(p[2]));
    }

    function formatDMY(iso) {
        if (!iso) { return ''; }
        if (window.moment) { return window.moment(iso, 'YYYY-MM-DD').format('DD-MM-YYYY'); }
        var p = String(iso).split('-');
        return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : String(iso);
    }

    function postHeader(data) {
        return $.ajax({
            url: HOST_URL + 'production/trans/update_tmp_materialrelease_header',
            type: 'POST',
            dataType: 'json',
            data: data
        });
    }

    function reloadGrid() {
        if (typeof window.mrlGridReload === 'function') { window.mrlGridReload(); return; }
        if (typeof window.reload_materialrelease_dtl === 'function') { window.reload_materialrelease_dtl(); }
    }

    function setupUppercase() {
        $('#prefix, #suffix').on('input.mrwoe blur.mrwoe', function () {
            var v = up($(this).val());
            if ($(this).val() !== v) { $(this).val(v); }
        });
    }

    function bindCancelDraft() {
        $(document).on('click.mrwoe', '#btnCancelDraftMRWOE, #btnCancelDraftMRWOE2', function (e) {
            e.preventDefault();

            Swal.fire({
                title: 'Batalkan draft Material Release?',
                text: 'Draft beserta seluruh detail item akan dihapus.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, batalkan'
            }).then(function (r) {
                if (!r.isConfirmed) { return; }
                $.get(cfg.clearUrl).always(function () {
                    window.location.href = cfg.selfUrl;
                });
            });
        });
    }

    function prefillWoe() {
        var w = cfg.woe || {};
        var wDocno = tv(w.docno);
        var wWono  = tv(w.wono);
        var wBomno = tv(w.bomno);
        var wItem  = tv(w.idbarang_jadi);
        var wBagian = tv(w.bagian);

        /* elemen yang dipakai saveMaterialReleaseFromWO tetapi tidak ada di view */
        if ($('#docref').length === 0) {
            $('<input type="hidden" id="docref" value="">').appendTo('#formStandarCostMst');
        }
        if ($('#nmbarang_jadi').length === 0) {
            $('<input type="hidden" id="nmbarang_jadi" value="">').appendTo('#formStandarCostMst');
        }

        $('#woeno').val(wDocno).prop('disabled', true);
        $('#wono').val(wWono).prop('disabled', true);
        $('#bomno').val(wBomno).prop('disabled', true);
        $('#idbarang_jadi').val(wItem).prop('disabled', true);
        $('#buildunit').val('KG').prop('disabled', true);
        $('#bagian').val(wBagian).prop('disabled', true);

        if (w.buildfor !== undefined && w.buildfor !== null && String(w.buildfor).trim() !== '') {
            $('#buildfor').val(String(w.buildfor).trim()).prop('readonly', true);
        }

        /* tampilkan nilai pada select (select2) tanpa memicu handler select */
        [['#woeno', wDocno], ['#wono', wWono], ['#bomno', wBomno],
         ['#idbarang_jadi', wItem], ['#bagian', wBagian],
         ['#buildunit', 'KG']]
            .forEach(function (pair) {
                var $el = $(pair[0]);
                var v   = pair[1];
                if (!v) { return; }

                if ($el.is('select') && $el.find('option[value="' + v + '"]').length === 0) {
                    $el.append(new Option(v, v, true, true));
                }

                $el.val(v);

                if ($el.hasClass('select2-hidden-accessible')) { $el.trigger('change.select2'); }
            });
    }

    /* status kecil di bawah field Gudang */
    function setGenStatus(msg) {
        var $s = $('#mrWoeGenStatus');

        if ($s.length === 0) {
            $s = $('<div id="mrWoeGenStatus" style="margin-top:6px;font-size:12px;color:#1e3a5f;"></div>');
            $('#idlocation').closest('.form-group').append($s);
        }

        $s.text(msg || '');
    }

    function resetGenUi() {
        generating = false;
        pending    = false;
        $('#idlocation').prop('disabled', false);
        setGenStatus('');
    }

    function tryGenerate() {
        if (generating || pending) { return; }

        var loc = up($('#idlocation').val());
        if (loc === '') { return; }

        var doc = buildDocno() || up($('#docno').val());
        if (!doc) { setTimeout(tryGenerate, 300); return; }

        pending = true;
        setGenStatus('Memeriksa draft...');

        ensureNoDraft(function () {
            pending    = false;
            generating = true;

            setGenStatus('Memuat item BOM dari WOE...');
            $('#idlocation').prop('disabled', true);

            prefillWoe();

            if (up($('#docdate').val()) === '' && window.moment) {
                $('#docdate').val(window.moment().format('DD-MM-YYYY'));
            }

            $('#docno').val(buildDocno() || doc);

            if (typeof window.saveMaterialReleaseFromWO === 'function') {
                window.saveMaterialReleaseFromWO('');
                /* jika gagal (tidak reload), buka kunci agar bisa dicoba lagi */
                setTimeout(resetGenUi, 8000);
            } else {
                resetGenUi();
                Swal.fire('Error', 'Fungsi simpan Material Release tidak tersedia.', 'error');
            }
        });
    }

    /* pastikan tidak ada draft lain sebelum membuat draft baru (1 draft / user) */
    function ensureNoDraft(cb) {
        $.getJSON(HOST_URL + 'production/trans/check_tmp_materialrelease_draft')
            .done(function (res) {
                if (res && res.exists) {
                    Swal.fire({
                        title: 'Masih Ada Entrian Material Release',
                        html: 'Anda masih memiliki draft <b>' + (res.docno || '-') + '</b>.'
                            + '<br>Satu user hanya boleh memiliki satu draft Material Release.',
                        icon: 'warning',
                        allowOutsideClick: false,
                        confirmButtonText: 'OK'
                    }).then(function () {
                        window.location.href = cfg.backUrl;
                    });

                    return;
                }

                cb();
            })
            .fail(function () { cb(); });
    }

    function initGenerate() {
        prefillWoe();

        $(document).on('change.mrwoe', '#idlocation', function () {
            if (up($(this).val()) === '') { return; }
            setGenStatus('Menyiapkan item dari WOE...');
            /* tunggu handler existing menyelesaikan updateWoenoState() */
            setTimeout(tryGenerate, 150);
        });

        if (up($('#idlocation').val()) !== '') { tryGenerate(); }
    }

    function initDraftMode() {
        lastLoc  = up($('#idlocation').val());
        lastDate = up($('#docdate').val());

        /* materialrelease.js: blur prefix -> loadNextSuffixMR() (mengganti suffix/docno draft).
           Pada halaman bypass ini perilaku itu tidak dipakai. */
        $('#prefix').off('blur');

        unlockHeader();

        $(document).ajaxComplete(function (e, xhr, s) {
            if (s && s.url && String(s.url).indexOf('showing_tmp_materialrelease_mst') >= 0) {
                setTimeout(unlockHeader, 60);
            }
        });

        $(document).on('change.mrwoe', '#idlocation', onLocationChange);
        $(document).on('blur.mrwoe', '#prefix, #suffix', onDocnoBlur);
        $(document).on('change.mrwoe', '#docdate', onDateChange);
        $(document).on('apply.daterangepicker.mrwoe', '#docdate', function () {
            setTimeout(onDateChange, 10);
        });

        wrapSave();
        wrapGridSave();
        interceptFinal();
    }

    function unlockHeader() {
        if (up($('#docno').val()) === '') { return; }
        $('#docno').val(up($('#docno').val()));
        $('#prefix, #suffix').prop('readonly', false).css('text-transform', 'uppercase');
        $('#docdate').prop('readonly', false);

        /* field yang tidak boleh diubah dari halaman bypass ini
           (bagian TIDAK di-disable karena dipakai saat Simpan Final) */
        $('#woeno, #wono, #bomno, #idbarang_jadi, #buildunit').prop('disabled', true);
        $('#bagian').css('pointer-events', 'none');
        $('#bagian').next('.select2-container').css('pointer-events', 'none');
        $('#buildfor').prop('readonly', true);

        /* simpan baseline setelah draft ter-hydrate (hindari update gudang/tanggal palsu) */
        if (lastLoc === '')  { lastLoc  = up($('#idlocation').val()); }
        if (lastDate === '') { lastDate = up($('#docdate').val()); }
    }

    function onDocnoBlur() {
        if (renaming) { return; }

        var oldDoc = up($('#docno').val());
        var newDoc = buildDocno();
        if (!newDoc || newDoc === oldDoc) { return; }

        if ($('.modal.show').length) {
            Swal.fire('Perhatian', 'Tutup form detail terlebih dahulu sebelum mengubah nomor dokumen.', 'warning');
            applyDocParts(oldDoc);
            return;
        }

        if (!/^[A-Z0-9]{1,3}\/[0-9]{4}\/[A-Z0-9]{0,2}[0-9]{4}$/.test(newDoc)) {
            Swal.fire('Format salah', 'Gunakan format PREFIX/YYMM/SUFFIX, contoh: MR3/2612/PB0001.', 'warning');
            applyDocParts(oldDoc);
            return;
        }

        renaming = true;

        postHeader({
            docno: newDoc,
            docdate: up($('#docdate').val()),
            idlocation: up($('#idlocation').val()),
            nmlocation: up($('#nmlocation').val())
        }).done(function (res) {
            if (res && res.success) {
                $('#docno').val(up(res.docno || newDoc));
                applyDocParts($('#docno').val());
                Swal.fire({ icon: 'success', title: 'Nomor dokumen diubah', timer: 900, showConfirmButton: false });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Tidak dapat mengubah nomor dokumen.', 'error');
                applyDocParts(oldDoc);
            }
        }).fail(function () {
            Swal.fire('Error', 'Tidak dapat terhubung ke server.', 'error');
            applyDocParts(oldDoc);
        }).always(function () {
            renaming = false;
        });
    }

    function onDateChange() {
        var d = up($('#docdate').val());
        if (!d || d === lastDate) { return; }

        clearTimeout(dateTimer);
        dateTimer = setTimeout(function () {
            postHeader({ docno: up($('#docno').val()), docdate: d })
                .done(function (res) {
                    if (res && res.success) {
                        if (res.docdate) {
                            $('#docdate').val(formatDMY(res.docdate));
                        }
                        lastDate = up($('#docdate').val());

                        /* info stok mengikuti tanggal dokumen terbaru */
                        if (typeof window.mrlGridRefreshAllStock === 'function') {
                            window.mrlGridRefreshAllStock();
                        }
                        if (typeof window.loadMrStockInfo === 'function') {
                            window.loadMrStockInfo();
                        }
                    } else {
                        Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengubah tanggal.', 'error');
                        $('#docdate').val(lastDate);
                    }
                })
                .fail(function () {
                    $('#docdate').val(lastDate);
                    Swal.fire('Error', 'Tidak dapat terhubung ke server.', 'error');
                });
        }, 350);
    }

    function revertLocation() {
        $('#idlocation').val(lastLoc);
        if ($('#idlocation').hasClass('select2-hidden-accessible')) { $('#idlocation').trigger('change.select2'); }
    }

    function onLocationChange() {
        var v = up($('#idlocation').val());

        if (v === '') {
            Swal.fire('Gudang wajib dipilih', 'Gudang tidak boleh dikosongkan saat draft sudah ada.', 'warning');
            revertLocation();
            return;
        }

        /* baseline belum terisi (proses hydrate draft) -> jangan kirim update */
        if (lastLoc === '') { lastLoc = v; return; }

        if (v === lastLoc) { return; }

        postHeader({
            docno: up($('#docno').val()),
            idlocation: v,
            nmlocation: up($('#nmlocation').val())
        }).done(function (res) {
            if (res && res.success) {
                lastLoc = v;
                reloadGrid();
                Swal.fire({ icon: 'success', title: 'Gudang diubah', text: 'Informasi stok pada detail sudah diperbarui.', timer: 1100, showConfirmButton: false });
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal mengubah gudang.', 'error');
                revertLocation();
            }
        }).fail(function () {
            revertLocation();
            Swal.fire('Error', 'Tidak dapat terhubung ke server.', 'error');
        });
    }

    function syncHeader(cb) {
        var doc = buildDocno() || up($('#docno').val());
        var d   = up($('#docdate').val());
        var loc = up($('#idlocation').val());

        if (!doc || !loc) { cb(true); return; }

        postHeader({ docno: doc, docdate: d, idlocation: loc, nmlocation: up($('#nmlocation').val()) })
            .done(function (res) {
                if (res && res.success) {
                    $('#docno').val(up(res.docno || doc));
                    applyDocParts($('#docno').val());
                    if (res.docdate) { $('#docdate').val(formatDMY(res.docdate)); }
                    lastDate = up($('#docdate').val());
                    lastLoc  = loc;
                    cb(true);
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan perubahan header.', 'error');
                    cb(false);
                }
            })
            .fail(function () {
                Swal.fire('Error', 'Tidak dapat terhubung ke server.', 'error');
                cb(false);
            });
    }

    function wrapSave() {
        if (typeof window.saveMaterialReleaseDetail !== 'function' || window.saveMaterialReleaseDetail.__mrwoe) { return; }

        var orig = window.saveMaterialReleaseDetail;
        var wrapped = function (formId) {
            syncHeader(function (ok) { if (ok) { orig(formId); } });
        };

        wrapped.__mrwoe = true;
        window.saveMaterialReleaseDetail = wrapped;
    }

    function wrapGridSave() {
        if (typeof window.mrlGridSave !== 'function' || window.mrlGridSave.__mrwoe) { return; }

        var orig = window.mrlGridSave;
        var wrapped = function (openNext) {
            syncHeader(function (ok) { if (ok) { orig(openNext); } });
        };

        wrapped.__mrwoe = true;
        window.mrlGridSave = wrapped;
    }

    function interceptFinal() {
        var $form = $('#formStandarCostMst');
        if (!$form.length) { return; }

        $form.on('submit.mrwoe', function (e) {
            if (submitting) { return; }

            e.preventDefault();

            if (up($('#idlocation').val()) === '') {
                Swal.fire('Gudang belum dipilih', 'Pilih Dari Gudang sebelum Simpan Final.', 'warning');
                return;
            }

            syncHeader(function (ok) {
                if (!ok) {
                    var btn = document.getElementById('btnFinalMaterialRelease');

                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa fa-save"></i> Simpan Final Data';
                    }

                    return;
                }

                submitting = true;
                var form = $form.get(0);

                if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
            });
        });
    }

    $(function () {
        if (cfg.conflict) {
            /* form dikunci, tetapi tombol pada banner konflik tetap aktif */
            $('#formStandarCostMst .section-block').find('input,select,textarea,button').prop('disabled', true);
            $('#formStandarCostMst .section-block').hide();
            $('#formStandarCostMst .card-footer button').prop('disabled', true);
            bindCancelDraft();
            return;
        }

        setupUppercase();
        bindCancelDraft();

        if (!cfg.hasDraft) {
            initGenerate();
        } else {
            initDraftMode();
        }
    });
})();
