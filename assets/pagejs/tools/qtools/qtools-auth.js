/*
 * QTools - Verifikasi ulang user ERP + Database Authentication PostgreSQL
 * Tidak menyimpan kredensial di localStorage / cookie.
 */
(function ($) {
    'use strict';

    var cfg = window.QTOOLS_AUTH_CONFIG;

    if (!cfg) {
        return;
    }

    function escapeHtml(value) {
        return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
    }

    function showAlert(type, message) {
        var icons = {
            success: 'fa-check-circle',
            danger: 'fa-times-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        var $alert = $('#qt-auth-alert');

        if (!$alert.length) {
            $alert = $('<div class="alert qtools-auth-alert" id="qt-auth-alert"></div>').prependTo('.qtools-auth-body');
        }

        $alert
            .removeClass('alert-success alert-danger alert-warning alert-info')
            .addClass('alert-' + type)
            .html('<i class="fa ' + (icons[type] || icons.info) + '"></i> ' + escapeHtml(message))
            .show();
    }

    function setBusy(busy, which) {
        $('#qt-test-connection, #qt-connect').prop('disabled', busy);
        $('#qt-auth-form input').prop('readonly', busy);

        if (which === 'test') {
            $('#qt-test-connection').html(busy
                ? '<i class="fa fa-circle-o-notch fa-spin"></i> Testing...'
                : '<i class="fa fa-plug"></i> Test Connection');
        } else if (which === 'connect') {
            $('#qt-connect').html(busy
                ? '<i class="fa fa-circle-o-notch fa-spin"></i> Connecting...'
                : '<i class="fa fa-sign-in"></i> Connect');
        }
    }

    function credentials() {
        return {
            erp_username: $.trim($('#qt-erp-username').val()),
            erp_password: $('#qt-erp-password').val(),
            db_username: $.trim($('#qt-db-username').val()),
            db_password: $('#qt-db-password').val(),
            _qtoken: cfg.token
        };
    }

    function post(url) {
        var data = credentials();

        if (data.erp_username === '') {
            showAlert('warning', 'ERP username wajib diisi.');
            $('#qt-erp-username').focus();

            return null;
        }

        if (data.erp_password === '') {
            showAlert('warning', 'Password ERP wajib diisi untuk verifikasi ulang.');
            $('#qt-erp-password').focus();

            return null;
        }

        if (data.db_username === '') {
            showAlert('warning', 'Database username wajib diisi.');
            $('#qt-db-username').focus();

            return null;
        }

        return $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: data,
            headers: {
                'X-QTools-Token': cfg.token,
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
    }

    function handleFailure(xhr, fallback) {
        var res = xhr.responseJSON || null;

        if (xhr.status === 401 && res && res.redirect) {
            window.location.href = res.redirect;
            return;
        }

        showAlert('danger', (res && res.message) ? res.message : fallback);
    }

    $(document).on('click', '#qt-test-connection', function () {
        var request = post(cfg.urlTest);

        if (!request) {
            return;
        }

        setBusy(true, 'test');
        request
            .done(function (res) {
                if (res && res.status) {
                    showAlert('success', res.message);
                } else {
                    showAlert('danger', (res && res.message) ? res.message : 'Koneksi gagal.');
                }
            })
            .fail(function (xhr) {
                handleFailure(xhr, 'Koneksi gagal. Periksa kredensial dan konfigurasi database.');
            })
            .always(function () {
                setBusy(false, 'test');
            });
    });

    $(document).on('submit', '#qt-auth-form', function (event) {
        event.preventDefault();

        var request = post(cfg.urlConnect);

        if (!request) {
            return;
        }

        setBusy(true, 'connect');
        request
            .done(function (res) {
                if (res && res.status) {
                    window.location.href = res.redirect;
                    return;
                }

                showAlert('danger', (res && res.message) ? res.message : 'Autentikasi gagal.');
            })
            .fail(function (xhr) {
                handleFailure(xhr, 'Autentikasi gagal.');
            })
            .always(function () {
                setBusy(false, 'connect');
            });
    });

    $(function () {
        if ($('#qt-erp-username').val() !== '') {
            $('#qt-erp-password').focus();
        } else {
            $('#qt-erp-username').focus();
        }
    });
})(jQuery);
