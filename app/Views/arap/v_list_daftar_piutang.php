<!-- v_list_daftar_piutang -->
<style>
    /* ===============================
       DATATABLE NO WRAP - DAFTAR PIUTANG
    ================================ */
    #tblDaftarPiutang {
        width: 100% !important;
    }

    #tblDaftarPiutang th,
    #tblDaftarPiutang td {
        white-space: nowrap !important;
        vertical-align: middle;
    }

    #tblDaftarPiutang_wrapper {
        width: 100%;
    }

    #tblDaftarPiutang_wrapper .dataTables_scrollBody,
    div.dataTables_scrollBody {
        overflow-x: auto !important;
    }

    div.dataTables_scrollHead table,
    div.dataTables_scrollBody table {
        margin-bottom: 0 !important;
    }

    /* Footer grid: total mengikuti filter yang aktif (warna sama dengan header) */
    #tblDaftarPiutang tfoot th {
        background: linear-gradient(135deg, #1f2937, #374151) !important;
        color: #ffffff !important;
        border: 1px solid #dee2e6 !important;
        font-weight: 600;
        padding: 10px 8px !important;
        vertical-align: middle;
    }

    #tblDaftarPiutang tfoot th:first-child {
        border-bottom-left-radius: 8px;
    }

    #tblDaftarPiutang tfoot th:last-child {
        border-bottom-right-radius: 8px;
    }

    #tblDaftarPiutang tfoot th.piutang-foot-label {
        text-align: left;
        white-space: nowrap;
    }

    #tblDaftarPiutang tfoot th.piutang-foot-label .piutang-foot-doc {
        margin-left: .3rem;
        font-size: 11px;
        font-weight: 400;
        color: rgba(255, 255, 255, .75) !important;
    }

    #tblDaftarPiutang tfoot th.piutang-foot-num {
        text-align: right;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    /* Tombol filter header ala Excel (kontras pada header terang) */
    #tblDaftarPiutang thead th.cf-col .cf-btn {
        background: #e7f1ff;
        border: 1px solid #b6d4fe;
        color: #0d6efd;
    }

    #tblDaftarPiutang thead th.cf-col .cf-btn:hover {
        background: #cfe2ff;
    }

    #tblDaftarPiutang thead th.cf-col .cf-btn.active {
        background: #0d6efd;
        border-color: #0a58ca;
        color: #fff;
    }

    /* Modal detail: header biru tua, isi biru muda */
    .piutang-modal-header {
        background: linear-gradient(90deg, #052c65 0%, #0d6efd 100%);
        color: #fff;
    }

    .piutang-modal-card {
        border: 1px solid #0d6efd;
        overflow: hidden;
    }

    .piutang-modal-card > .card-header {
        background: linear-gradient(90deg, #0a58ca 0%, #0d6efd 100%);
        color: #fff;
        font-weight: 600;
    }

    .piutang-modal-card > .card-body {
        background: #eef4ff;
    }

    .piutang-modal-card .table thead th {
        background: #dbe7ff !important;
        color: #052c65;
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Kartu ringkasan di dalam modal detail */
    .piutang-sum-card {
        border: 1px solid #0d6efd;
        background: #eef4ff;
    }

    .piutang-sum-card .piutang-sum-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #4b5563;
        font-weight: 600;
        white-space: nowrap;
    }

    .piutang-sum-card .piutang-sum-value {
        font-size: 15px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: #052c65;
        white-space: nowrap;
    }

    #tblPiutangInfo td {
        padding: .25rem .5rem;
        font-size: 12px;
        vertical-align: top;
    }

    #tblPiutangInfo td.piutang-info-label {
        color: #4b5563;
        font-weight: 600;
        width: 150px;
        white-space: nowrap;
    }

    #tblPiutangInfo td.piutang-info-value {
        color: #111827;
    }

    #tblPiutangPayments td,
    #tblPiutangPayCoa td,
    #tblPiutangPayJurnal td {
        vertical-align: middle;
    }

    #tblPiutangPayments td.piutang-ket,
    #tblPiutangPayCoa td.piutang-ket,
    #tblPiutangPayJurnal td.piutang-ket {
        white-space: normal;
        min-width: 180px;
        font-size: 12px;
    }

    #tblPiutangJournal td {
        vertical-align: middle;
    }

    #tblPiutangJournal td.piutang-ket {
        white-space: normal;
        min-width: 220px;
        font-size: 12px;
    }
</style>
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

<?php echo $message;?>
<?php echo $showUnfinish; ?>
<?php if (isset($sync_state) && $sync_state === 'error') { ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fa fa-exclamation-triangle"></i>
        Sinkronisasi piutang penjualan (<i>sc_trx.fn_ar_sync_penjualan</i>) gagal dijalankan.
        Data yang tampil mungkin belum terbaru.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php } elseif (isset($sync_state) && $sync_state === 'pending') { ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fa fa-exclamation-triangle"></i>
        Masih ada invoice penjualan final/approved yang belum menjadi piutang.
        Jalankan patch <i>assets/sql/daftar_piutang_patch01.sql</i> pada database
        agar status invoice <b>APPROVED (A)</b> ikut ditarik ke Daftar Piutang.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php } ?>
<div class="row">
    <div class="col-sm-12">
        <div class="card">
            <div class="card-header">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-icon" data-bs-toggle="dropdown"><?php echo 'Menu'; ?>
                    </button>
                    <div class="dropdown-menu">
                        <?php if (isset($dtl_akses['a_input']) && trim($dtl_akses['a_input']) === 't'): ?>
                            <a class="dropdown-item" href="<?= base_url('arap/transaksi/import_piutang') ?>"><i class="fa fa-upload"></i><?php echo '   Import Data'; ?> </a>
                        <?php endif; ?>
                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#filter"><i class="fa fa-filter"></i><?php echo '   Filter'; ?></a>
                        <a class="dropdown-item" href="#" onclick="reloadDaftarPiutang()"><i class="fa fa-refresh"></i><?php echo '    Reload'; ?> </a>
                    </div>
                </div>
                <a class="btn btn-outline-primary btn-sm ms-2"
                   href="<?= base_url('report/trans/historynotapiutang') ?>"
                   target="_blank" rel="noopener"
                   title="History inquiry pelunasan piutang">
                    <i class="fa fa-history me-1"></i>History Pelunasan
                </a>
            </div><!-- /.card-header -->

            <div class="card-body">
                <input type="hidden" id="piutangColFilters" value="">

                <div class="row">
                    <div class="col-md-12">
                        <div class="table-responsive" style='overflow-x:auto;'>
                            <table id="tblDaftarPiutang" class="table table-bordered table-striped" style="width:100%;" cellspacing="0">
                                <thead class="text-center">
                                    <tr>
                                        <th style="min-width:10px; text-align:center; vertical-align:middle;">No.</th>
                                        <th style="min-width:50px; text-align:center; vertical-align:middle;">Action</th>
                                        <th data-cf="source_docno" data-cf-label="Sumber Dokumen" style="min-width:130px; text-align:center; vertical-align:middle;">Sumber Dokumen</th>
                                        <th data-cf="docdate" data-cf-label="Tgl Dokumen" style="min-width:115px; text-align:center; vertical-align:middle;">Tgl Dokumen</th>
                                        <th style="min-width:110px; text-align:center; vertical-align:middle;">Tgl Jatuh Tempo</th>
                                        <th data-cf="kdcustomer" data-cf-label="Kode Customer" style="min-width:110px; text-align:center; vertical-align:middle;">Kode Customer</th>
                                        <th data-cf="ncustomer" data-cf-label="Nama Customer" style="min-width:210px; text-align:center; vertical-align:middle;">Nama Customer</th>
                                        <th data-cf="currcode" data-cf-label="Cur" style="min-width:60px; text-align:center; vertical-align:middle;">Cur</th>
                                        <th style="min-width:130px; text-align:center; vertical-align:middle;">Nilai Piutang</th>
                                        <th style="min-width:130px; text-align:center; vertical-align:middle;">Total Bayar</th>
                                        <th style="min-width:130px; text-align:center; vertical-align:middle;">Outstanding</th>
                                        <th style="min-width:90px; text-align:center; vertical-align:middle;">Aging (Hari)</th>
                                        <th data-cf="payment_status" data-cf-label="Status" style="min-width:100px; text-align:center; vertical-align:middle;">Status</th>
                                        <th style="min-width:175px; text-align:center; vertical-align:middle;">Bukti Bayar Terakhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th></th>
                                        <th></th>
                                        <th class="piutang-foot-label">TOTAL<span class="piutang-foot-doc" id="piutangFootCount"></span></th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                        <th class="piutang-foot-num" id="piutangFootPiutang"></th>
                                        <th class="piutang-foot-num" id="piutangFootBayar"></th>
                                        <th class="piutang-foot-num" id="piutangFootSisa"></th>
                                        <th></th>
                                        <th></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div><!-- /.card-body -->
        </div><!-- /.card -->
    </div>
</div>


<!--Modal untuk Filter-->
<div class="modal fade" id="filter">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="form-filter">
                <div class="modal-header bg-primary text-white">
                    <h4 class="modal-title">Filtering Item</h4>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6" style="margin-bottom: 25px;">
                            <div class="form-group input-sm ">
                                <label class="label-form col-sm-12">Tanggal Dokumen</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm tglrange" id="tglrange" name="tglrange" value="" data-date-format="dd-mm-yyyy">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group input-sm ">
                                <label class="label-form col-sm-12">Status</label>
                                <div class="col-sm-12">
                                    <select class="form-control input-sm" id="status_filter" name="status_filter">
                                        <option value="ALL">Semua Status</option>
                                        <option value="OPEN">OPEN</option>
                                        <option value="PARTIAL">PARTIAL</option>
                                        <option value="OVERDUE">OVERDUE</option>
                                        <option value="PAID">PAID</option>
                                        <option value="VOID">VOID</option>
                                    </select>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" id="show_paid" name="show_paid" value="1">
                                        <label class="form-check-label" for="show_paid"
                                               title="Piutang yang sudah lunas (PAID) dan void (VOID) disembunyikan secara default">
                                            Tampilkan yang sudah lunas / VOID (PAID/VOID)
                                        </label>
                                    </div>
                                    <small class="text-muted">Status PAID dan VOID disembunyikan secara default.</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group input-sm ">
                                <label class="label-form col-sm-12">Customer (Kode / Nama)</label>
                                <div class="col-sm-12">
                                    <input type="text" class="form-control input-sm" id="customer_filter" name="customer_filter" value="" placeholder="Contoh: C-A0001 atau CV MAJU">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" id="btn-reset" class="btn btn-default">Reset</button>
                    <button type="button" id="btn-filter" class="btn btn-primary">Filter</button>
                </div>
            </form>
        </div>
        <!-- /.modal-content -->
    </div>
    <!-- /.modal-dialog -->
</div>
<!-- /.modal -->


<!-- Modal Detail Piutang -->
<div class="modal fade" id="modalDetailPiutang" tabindex="-1" aria-labelledby="modalDetailPiutangLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header piutang-modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="modalDetailPiutangLabel">
                        <i class="fa fa-book me-2"></i>Detail Piutang &amp; Pembayaran
                    </h5>
                    <small class="opacity-75" id="piutang_modal_docno">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="piutang_detail_loading" class="text-center text-muted py-4">
                    <i class="fa fa-spinner fa-spin"></i> Memuat detail...
                </div>
                <div id="piutang_detail_error" class="alert alert-danger d-none"></div>
                <div id="piutang_detail_content" class="d-none">
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="card piutang-sum-card h-100 mb-0">
                                <div class="card-body py-2">
                                    <div class="piutang-sum-label">Nilai Piutang</div>
                                    <div class="piutang-sum-value" id="piutangSumPiutang">0.00</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card piutang-sum-card h-100 mb-0">
                                <div class="card-body py-2">
                                    <div class="piutang-sum-label">Total Bayar</div>
                                    <div class="piutang-sum-value text-primary" id="piutangSumBayar">0.00</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card piutang-sum-card h-100 mb-0">
                                <div class="card-body py-2">
                                    <div class="piutang-sum-label">Sisa Piutang</div>
                                    <div class="piutang-sum-value text-danger" id="piutangSumSisa">0.00</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card piutang-sum-card h-100 mb-0">
                                <div class="card-body py-2">
                                    <div class="piutang-sum-label">Status</div>
                                    <div class="piutang-sum-value" id="piutangSumStatus">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card piutang-modal-card mb-3">
                        <div class="card-header">
                            <i class="fa fa-info-circle me-1"></i>Informasi Piutang
                        </div>
                        <div class="card-body p-2">
                            <table class="table table-sm table-borderless mb-0" id="tblPiutangInfo">
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card piutang-modal-card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-money me-1"></i>Riwayat Pembayaran (Penerimaan Kas/Bank)</span>
                            <span class="badge bg-light text-primary" id="piutang_pay_count">0 bukti</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped mb-0" id="tblPiutangPayments">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th>No.</th>
                                            <th>Bukti</th>
                                            <th>Tanggal</th>
                                            <th>Kas / Bank</th>
                                            <th>Keterangan</th>
                                            <th>Nilai Bayar</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="card piutang-modal-card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-sitemap me-1"></i>Rincian COA Pembayaran</span>
                            <span class="badge bg-light text-primary" id="piutang_paycoa_count">0 baris</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped mb-0" id="tblPiutangPayCoa">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th>No.</th>
                                            <th>Bukti</th>
                                            <th>COA</th>
                                            <th>Nama COA</th>
                                            <th>D/K</th>
                                            <th>Nilai</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="card piutang-modal-card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-book me-1"></i>Jurnal Pembayaran (jurnal_hd / jurnal_dt)</span>
                            <span class="badge bg-light text-primary" id="piutang_payjurnal_count">0 baris</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped mb-0" id="tblPiutangPayJurnal">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th>No.</th>
                                            <th>Bukti</th>
                                            <th>Tanggal</th>
                                            <th>Role</th>
                                            <th>COA</th>
                                            <th>Nama COA</th>
                    <div class="card piutang-modal-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-book me-1"></i>Jurnal Piutang (transaction_dt)</span>
                            <span class="badge bg-light text-primary" id="piutang_modal_lines">0 baris</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped mb-0" id="tblPiutangJournal">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th>No.</th>
                                            <th>Jenis</th>
                                            <th>COA</th>
                                            <th>Kode Barang</th>
                                            <th>Nama Barang</th>
                                            <th>Keterangan</th>
                                            <th>Qty</th>
                                            <th>Harga</th>
                                            <th>Nilai</th>
                                            <th>Cur</th>
                                            <th>Kurs</th>
                                            <th>Debet</th>
                                            <th>Kredit</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<!-- /.modal Detail Piutang -->

<script src="<?= base_url('assets/pagejs/report/reportcolfilter.js') ?>"></script>
<script type="application/javascript" src="<?= base_url('assets/pagejs/arap/daftar_piutang.js') ?>"></script>
<script type="text/javascript">
    $(function() {
        $(".tglrange").daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear'
            }
        });

        $(".tglrange").on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
        });

        $(".tglrange").on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });
    });

    /* Filter header ala Excel (distinct + checkbox) */
    $(function () {
        if (!window.ReportColFilter || !$('#tblDaftarPiutang').length) {
            return;
        }

        window.piutangColFilter = new ReportColFilter({
            table:    '#tblDaftarPiutang',
            hidden:   '#piutangColFilters',
            endpoint: '<?= base_url('arap/transaksi/filter_options_daftar_piutang') ?>',
            extraData: function () {
                return {
                    tglrange: $('#tglrange').val() || '',
                    customer: $('#customer_filter').val() || '',
                    status:   $('#status_filter').val() || ''
                };
            },
            onApply: function () {
                reloadDaftarPiutang();
            }
        });
    });
</script>
