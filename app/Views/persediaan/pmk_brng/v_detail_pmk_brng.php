<?php
/* =====================================================================
   DETAIL PEMAKAIAN BARANG (I.Q.A.5) - VIEW ONLY
   Tampilan disamakan dengan halaman Add (theme pmk_brng_theme.css).
   Sumber : sc_trx.pmk_brng_mst (header) + sc_trx.pmk_brng_dtl (detail)
   ===================================================================== */

$viewDocno = trim((string) ($dtldata['docno'] ?? ($docnoParam ?? '')));
$docParts  = explode('/', $viewDocno);

$vPrefix  = trim($docParts[0] ?? '');
$vInfix   = trim($docParts[1] ?? '');
$vSuffix  = trim($docParts[2] ?? '');

$vCabang  = trim((string) ($nmbranch ?? ($dtldata['cabang'] ?? '')));

/* Bagian / Cost Center ditampilkan sebagai KODE (idcostcenter) agar sama
   dengan header halaman input; nmcostcenter hanya dipakai bila kode kosong. */
$vCc      = trim((string) ($dtldata['idcostcenter'] ?? ''));
if ($vCc === '') {
    $vCc = trim((string) ($nmcostcenter ?? ''));
}

$vPemohon = trim((string) ($dtldata['pemohon'] ?? ($userlogin ?? '')));
$vDesc    = trim((string) ($dtldata['description'] ?? ''));
$vDate    = trim((string) ($dtldata['docdate'] ?? ''));
$vStatus  = trim((string) ($dtldata['status'] ?? ''));

/* ====== HAK HAPUS: HANYA USER PEMOHON (session == pemohon dokumen) ====== */
$vIsPemohon  = !empty($isPemohon);
$vPemohonDoc = trim((string) ($pemohonDoc ?? $vPemohon));

/* ====== PERIODE TUTUP (sc_trx.closeperiod) : EDIT & HAPUS DILARANG ====== */
$vLocked  = !empty($isTransLocked);
$vClosing = trim((string) ($closingLabel ?? ''));
$vLockMsg = $vClosing !== ''
    ? 'Transaksi Pemakaian Barang ini tidak dapat diubah (edit) maupun dihapus, karena periode ' . $vClosing . ' sudah ditutup.'
    : 'Transaksi Pemakaian Barang ini tidak dapat diubah (edit) maupun dihapus, karena periodenya sudah ditutup.';
?>
<link rel="stylesheet" href="<?= base_url('assets/pagejs/persediaan/pmk_brng/pmk_brng_theme.css') ?>?v=<?php
    $pmkThemeRelV = 'assets/pagejs/persediaan/pmk_brng/pmk_brng_theme.css';
    echo is_file(FCPATH . $pmkThemeRelV) ? filemtime(FCPATH . $pmkThemeRelV) : date('YmdHis');
?>">

<style>
    /* Kolom Harga, Nilai, dan Stok Tersedia TIDAK ditampilkan pada halaman
       detail (read-only) agar tampilannya sama dengan halaman input
       Pemakaian Barang. Nilai total (tfoot) tetap dihitung oleh
       pmk_brng_detail_grid.js. */
    #pmkGrid .pmk-col-money,
    #pmkGrid .pmk-col-stock {
        display: none !important;
    }
</style>

<div class="corp-form-container">

    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><?php echo ucwords(strtolower(trim($title)));?></h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <div class="float-right" style="margin-right: 10px;vertical-align:middle;padding-top: 0.7%;"><i style="color:transparent;"><?php echo $t; ?></i> Menu ID <?php echo $version; ?></div>
                        <input type="hidden" id="classmenu" value="<?= str_replace('.','_',$kodemenu) ?>" required>
                        <?php foreach ($y as $y1) { ?>
                            <?php if( trim($y1->kodemenu)!=trim($kodemenu)) { ?>
                                <li class="breadcrumb-item"><a href="<?php echo base_url( trim($y1->linkmenu)) ; ?>"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo  trim($y1->namamenu); ?></a></li>
                            <?php } else { ?>
                                <li class="breadcrumb-item active"><i class="fa <?php echo trim($y1->iconmenu); ?>"></i> <?php echo trim($y1->namamenu); ?></li>
                            <?php } ?>
                        <?php } ?>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>

    <?php echo $message; ?>

    <?php if ($vLocked): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fa fa-lock"></i>
            <b> Periode sudah ditutup<?= $vClosing !== '' ? ' (' . esc($vClosing) . ')' : '' ?>.</b>
            Transaksi Pemakaian Barang ini bersifat <b>read only</b> &mdash;
            <b>edit (Update)</b> dan <b>Hapus Transaksi</b> tidak diperbolehkan.
        </div>
    <?php endif; ?>

    <div class="row">
        <form action="#" method="post" id="formPemakaianBarangView">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa fa-shopping-basket"></i> Detail Pemakaian Barang</h3>
                    </div>
                    <div class="card-body">
                        <div class="section-block">
                            <div class="section-header">
                                <i class="fa fa-address-card"></i> Pemakaian Barang
                            </div>
                            <div class="row">

                                <!-- KOLOM 1 -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="cabang">Cabang / Job</label>
                                        <input type="text" name="cabang" id="cabang" class="form-control" readonly
                                               value="<?= esc($vCabang) ?>">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label>No. Jurnal</label>
                                        <div class="d-flex align-items-center">
                                            <input type="text" name="prefix" id="prefix" class="form-control me-1" readonly value="<?= esc($vPrefix) ?>">
                                            <span class="px-2 align-self-center">/</span>
                                            <input type="text" name="infix" id="infix" class="form-control mx-1" readonly value="<?= esc($vInfix) ?>">
                                            <span class="px-2 align-self-center">/</span>
                                            <input type="text" name="suffix" id="suffix" class="form-control ms-1" readonly value="<?= esc($vSuffix) ?>">
                                        </div>
                                    </div>

                                    <input type="hidden" name="docno" id="docno" value="<?= esc($viewDocno) ?>">
                                </div>

                                <!-- KOLOM 2 -->
                                <div class="col-lg-3 col-md-6">
                                    <div class="form-group">
                                        <label for="docdate">Tanggal</label>
                                        <input type="text" name="docdate" id="docdate" class="form-control" readonly
                                               value="<?= esc($vDate) ?>">
                                    </div>

                                    <div class="form-group">
                                        <label for="idcostcenter">Bagian Costcenter</label>
                                        <input type="text" name="idcostcenter" id="idcostcenter" class="form-control" readonly
                                               value="<?= esc($vCc) ?>">
                                    </div>

                                    <div class="form-group mb-0">
                                        <label for="pemohon">Pemohon</label>
                                        <input type="text" name="pemohon" id="pemohon" class="form-control" readonly
                                               value="<?= esc($vPemohon) ?>">
                                    </div>
                                </div>

                                <!-- KOLOM 3 -->
                                <div class="col-lg-6 col-md-12">
                                    <div class="form-group mb-0">
                                        <label for="keterangan">Keterangan</label>
                                        <textarea name="keterangan" id="keterangan" class="form-control" rows="6" readonly
                                                  style="text-transform:uppercase;"><?= esc($vDesc) ?></textarea>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>


                <div class="card mt-3 card-primary">
                    <div class="card-header clearfix">
                        <h3 class="card-title">
                            <i class="fa fa-list-alt"></i> Detail Barang
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="pmk-grid-toolbar">
                            <label class="mr-2 mb-0">Search:</label>
                            <input type="text"
                                   id="pmkGridSearch"
                                   class="form-control form-control-sm"
                                   style="width:260px;"
                                   placeholder="Cari gudang / barang / spec / keterangan..."
                                   autocomplete="off">
                        </div>

                        <div class="pmk-detail-scroll">
                            <table id="pmkGrid" class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th class="pmk-sortable" data-key="idlocation" style="min-width:110px;">Gudang</th>
                                    <th class="pmk-sortable" data-key="idbarang" style="min-width:150px;">ID Barang</th>
                                    <th class="pmk-sortable" data-key="nmbarang" style="min-width:180px;">Nama Barang</th>
                                    <th class="pmk-sortable" data-key="batch" style="min-width:150px;">Batch / Spec</th>
                                    <th class="pmk-sortable" data-key="unit" style="min-width:90px;">Satuan</th>
                                    <th class="pmk-sortable text-end" data-key="qty" style="min-width:100px;">Qty</th>
                                    <th class="pmk-sortable text-end pmk-col-money" data-key="val" style="min-width:120px;">Harga</th>
                                    <th class="pmk-sortable text-end pmk-col-money" data-key="valsum" style="min-width:140px;">Nilai</th>
                                    <th class="pmk-sortable text-end pmk-col-stock" data-key="qtystock" style="min-width:120px;">Stok Tersedia</th>
                                    <th class="pmk-sortable" data-key="description" style="min-width:220px;">Keterangan</th>
                                </tr>
                                </thead>
                                <tbody id="pmkGridBody">
                                </tbody>
                                <tfoot>
                                <tr>
                                    <td colspan="5" class="text-right">GRAND TOTAL :</td>
                                    <td class="text-end" id="totalQty">0</td>
                                    <td class="pmk-col-money"></td>
                                    <td class="text-end pmk-col-money" id="totalNilai">0</td>
                                    <td class="pmk-col-stock"></td>
                                    <td></td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <a href="<?= base_url('persediaan/trans/pmk_brng') ?>"
                           class="btn btn-default float-left">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>
                        <?php
                        /* Hapus Transaksi hanya boleh bila:
                           1. user yang login adalah PEMOHON dokumen
                           2. status FINAL (F)
                           3. periode transaksi BELUM ditutup. */
                        $vCanDelete  = ($vStatus === 'F' && !$vLocked && $vIsPemohon);
                        $vHapusTitle = $vLocked
                            ? $vLockMsg
                            : ($vStatus === 'F'
                                ? 'Hapus transaksi beserta seluruh detailnya'
                                : 'Hapus hanya tersedia untuk transaksi berstatus FINAL (F)');
                        ?>
                        <?php if ($vIsPemohon): ?>
                            <button type="button"
                                    id="btnHapusTrxPmk"
                                    class="btn btn-danger float-left ml-2"
                                    data-docno="<?= esc($viewDocno) ?>"
                                    data-status="<?= esc($vStatus) ?>"
                                    data-locked="<?= $vLocked ? 1 : 0 ?>"
                                    data-owner="1"
                                    <?= $vCanDelete ? '' : 'disabled' ?>
                                    title="<?= esc($vHapusTitle) ?>">
                                <i class="fa fa-trash"></i> Hapus Transaksi
                            </button>
                        <?php else: ?>
                            <span class="badge badge-secondary ml-2 align-self-center p-2"
                                  title="Hapus transaksi hanya dapat dilakukan oleh user pemohon.">
                                <i class="fa fa-user-lock"></i> Hapus hanya oleh pemohon<?= $vPemohonDoc !== '' ? ' (' . esc($vPemohonDoc) . ')' : '' ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($vLocked): ?>
                            <span class="badge badge-warning ml-2 align-self-center p-2">
                                <i class="fa fa-lock"></i> Periode tutup &mdash; tidak dapat diubah / dihapus
                            </span>
                        <?php endif; ?>
                        <button type="button"
                                id="btnLaporanJurnalPmk"
                                class="btn btn-primary float-right">
                            <i class="fa fa-book"></i> Laporan Jurnal Transaksi
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

</div><!-- /.corp-form-container -->

<!-- ================= MODAL LAPORAN JURNAL TRANSAKSI ================= -->
<div class="modal fade"
     id="modalLaporanJurnalPmk"
     tabindex="-1"
     aria-labelledby="modalLaporanJurnalPmkLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header">

                <h5 class="modal-title" id="modalLaporanJurnalPmkLabel">
                    <i class="fa fa-book"></i>
                    Laporan Jurnal Transaksi Pemakaian Barang
                </h5>

                <!-- BOOTSTRAP 5 CLOSE -->
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>

            </div>

            <!-- BODY -->
            <div class="modal-body">

                <div class="table-responsive">

                    <table id="tableLaporanJurnalPmk"
                           class="table table-bordered table-striped table-hover w-100">

                        <thead>

                        <tr>

                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Doc No</th>
                            <th>Cost Center</th>

                            <th>COA</th>
                            <th>Nama Perkiraan</th>

                            <th class="text-end">Debet</th>
                            <th class="text-end">Kredit</th>

                        </tr>

                        </thead>

                        <tbody></tbody>

                    </table>

                </div>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                    Close

                </button>

            </div>

        </div>

    </div>

</div>

<script type="text/javascript">
    window.PMK_DTL_ROWS = <?= json_encode($dtldetail ?? []) ?>;

    window.PMK_DETAIL_ENDPOINT = window.PMK_DETAIL_ENDPOINT || {
        master: 'persediaan/trans/showing_pmk_brng_mst',
        detail: 'persediaan/trans/list_trx_pmk_brng_dtl',
        journal: 'persediaan/trans/laporan_jurnal_transaksi_pmk'
    };

    var PMK_DETAIL_ENDPOINT = window.PMK_DETAIL_ENDPOINT;
</script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/persediaan/pmk_brng/pmk_brng_detail_grid.js') ?>?v=<?php
    $pmkViewGridRel = 'assets/pagejs/persediaan/pmk_brng/pmk_brng_detail_grid.js';
    echo is_file(FCPATH . $pmkViewGridRel) ? filemtime(FCPATH . $pmkViewGridRel) : date('YmdHis');
?>"></script>
<script type="text/javascript">
/* ============================================================
           LAPORAN JURNAL TRANSAKSI PEMAKAIAN BARANG
           Sumber: sc_trx.jurnal_hd + sc_trx.jurnal_dt (status POSTED)
           ============================================================ */
        let tableLaporanJurnalPmk = null;

        function formatNumberPmk(value) {
            return parseFloat(value || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        /* ============================================================
           HAPUS TRANSAKSI PEMAKAIAN BARANG
           Header : sc_trx.pmk_brng_mst
           Detail : sc_trx.pmk_brng_dtl
           Stok & jurnal dibalik otomatis oleh trigger PostgreSQL
           (sc_trx.fn_pmk_dtl_to_transaction -> sc_trx.transaction_dt).
           ============================================================ */
        $('#btnHapusTrxPmk').on('click', function () {

            let btn    = $(this);
            let docno  = $.trim(String(btn.data('docno') || $('#docno').val() || ''));
            let status = $.trim(String(btn.data('status') || ''));

            /* ============================================================
               GUARD PEMILIK : hanya user pemohon yang boleh menghapus
               ============================================================ */
            if (String(btn.data('owner')) !== '1') {
                Swal.fire({
                    icon: 'error',
                    title: 'Tidak dapat dihapus',
                    text: <?= json_encode('Hapus transaksi hanya dapat dilakukan oleh user pemohon'
                        . ($vPemohonDoc !== '' ? ' (' . $vPemohonDoc . ')' : '') . '.') ?>,
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#d33'
                });
                return;
            }

            /* ============================================================
               GUARD PERIODE TUTUP : edit & hapus tidak diperbolehkan
               (flag data-locked dikirim dari server / sc_trx.closeperiod)
               ============================================================ */
            if (String(btn.data('locked')) === '1') {
                Swal.fire({
                    icon: 'error',
                    title: 'PERIODE TUTUP',
                    text: <?= json_encode($vLockMsg) ?>,
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#d33'
                });
                return;
            }

            if (docno === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Dokumen belum dipilih',
                    text: 'Silahkan buka transaksi Pemakaian Barang terlebih dahulu'
                });
                return;
            }

            if (status !== 'F') {
                Swal.fire({
                    icon: 'info',
                    title: 'Tidak dapat dihapus',
                    text: 'Hanya transaksi berstatus FINAL (F) yang dapat dihapus.'
                });
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Hapus transaksi?',
                html: 'Transaksi <b>' + docno + '</b> beserta seluruh detailnya akan dihapus.<br>' +
                      'Stok dan jurnal yang sudah ter-posting akan dibalik otomatis.',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {

                if (!result.isConfirmed) {
                    return;
                }

                btn.prop('disabled', true);

                $.ajax({
                    url: '<?= base_url('persediaan/trans/delete_trx_pmk_brng') ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: { docno: docno },
                    success: function (res) {

                        if (res && (res.status === true || res.success === true)) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: res.messages || 'Transaksi berhasil dihapus.',
                                allowOutsideClick: false
                            }).then(function () {
                                window.location.href = '<?= base_url('persediaan/trans/pmk_brng') ?>';
                            });
                            return;
                        }

                        btn.prop('disabled', false);

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: (res && res.messages) ? res.messages : 'Transaksi gagal dihapus.'
                        });
                    },
                    error: function (xhr) {
                        btn.prop('disabled', false);
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: 'Respon server tidak valid (' + xhr.status + ').'
                        });
                    }
                });
            });
        });

        $('#btnLaporanJurnalPmk').on('click', function () {

            let docno = $.trim($('#docno').val());

            if (docno === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Dokumen belum dipilih',
                    text: 'Silahkan buka transaksi Pemakaian Barang terlebih dahulu'
                });
                return;
            }

            $('#modalLaporanJurnalPmk').modal('show');

            if ($.fn.DataTable.isDataTable('#tableLaporanJurnalPmk')) {
                $('#tableLaporanJurnalPmk').DataTable().destroy();
            }

            $('#tableLaporanJurnalPmk tbody').html(`
                <tr>
                    <td colspan="8" class="text-center">
                        <i class="fa fa-spinner fa-spin"></i> Loading...
                    </td>
                </tr>
            `);

            $.ajax({
                url: HOST_URL + PMK_DETAIL_ENDPOINT.journal,
                type: 'POST',
                dataType: 'json',
                data: {
                    docno: docno
                },

                success: function (response) {

                    if (!response.status) {
                        $('#tableLaporanJurnalPmk tbody').empty();
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: response.messages
                        });
                        return;
                    }

                    tableLaporanJurnalPmk = $('#tableLaporanJurnalPmk').DataTable({
                        data: response.data,
                        destroy: true,
                        paging: false,
                        searching: false,
                        ordering: false,
                        info: false,
                        columns: [
                            {
                                data: null,
                                render: function (data, type, row, meta) {
                                    if (row.urutan == 1) {
                                        return '';
                                    }
                                    return meta.row + 1;
                                }
                            },
                            {
                                data: 'trxdate',
                                render: function (data) {
                                    return data || '';
                                }
                            },
                            {
                                data: 'docno',
                                render: function (data) {
                                    return data || '';
                                }
                            },
                            {
                                data: 'nmcostcenter',
                                render: function (data, type, row) {
                                    return data || (row.idcostcenter || '');
                                }
                            },
                            {
                                data: 'idcoa',
                                render: function (data) {
                                    return data || '';
                                }
                            },
                            {
                                data: 'nmcoa',
                                render: function (data) {
                                    return data || '';
                                }
                            },
                            {
                                data: 'debet',
                                className: 'text-right',
                                render: function (data) {
                                    return formatNumberPmk(data || 0);
                                }
                            },
                            {
                                data: 'kredit',
                                className: 'text-right',
                                render: function (data) {
                                    return formatNumberPmk(data || 0);
                                }
                            }
                        ],
                        createdRow: function (row, data) {
                            if (data.urutan == 1) {
                                $(row).css({
                                    'font-weight': 'bold',
                                    'background-color': '#f1f1f1'
                                });
                            }
                        }
                    });
                },

                error: function (xhr) {
                    console.error(xhr.responseText);
                    $('#tableLaporanJurnalPmk tbody').empty();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal mengambil laporan jurnal'
                    });
                }
            });
        });
</script>

