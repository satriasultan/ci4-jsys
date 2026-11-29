<style>
    /* Kartu & warna mengikuti tema (brand #142791, sidebar #94a5ff) */
    .lappajak-card {
        border: 1px solid #e3e6f0;
        border-top: 3px solid #142791;
        border-radius: 0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .10);
    }
    .lappajak-card > .card-header {
        background-color: #142791;
        color: #ffffff;
        padding: .5rem 1rem;
        border-bottom: 0;
    }
    .lappajak-card > .card-header .card-title {
        color: #ffffff;
        font-size: 14px;
        font-weight: 600;
        padding-top: .15rem;
    }
    .lappajak-card > .card-header .card-title > i { margin-right: 6px; }
    .lappajak-card > .card-header .card-tools .badge {
        font-weight: 500;
        font-size: 11px;
    }
    .lappajak-card .col-form-label {
        font-size: 12px;
        font-weight: 600;
        color: #142791;
        padding-top: .45rem;
    }
    .lappajak-card .form-control.input-sm {
        height: 36px;
        font-size: 12px;
        border-radius: 0;
    }
    .lappajak-card > .card-footer {
        background-color: #ffffff;
        border-top: 1px solid #e3e6f0;
        padding: .5rem 1rem;
    }
    .lappajak-sum-card {
        background-color: #ffffff;
        border: 1px solid #e3e6f0;
        border-left: 4px solid #142791;
        border-radius: 0;
        box-shadow: none;
        margin-bottom: 15px;
    }
    .lappajak-sum-label {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .03em;
        text-transform: uppercase;
        color: #6c757d;
    }
    .lappajak-sum-value {
        font-size: 18px;
        font-weight: 700;
        line-height: 1.3;
        color: #142791;
        text-align: right;
    }
    .lappajak-subtitle {
        font-size: 12px;
        font-weight: 700;
        color: #142791;
        text-transform: uppercase;
        letter-spacing: .03em;
        margin: 10px 0 8px;
    }
    #tableRekapPajak th, #tableRekapPajak td,
    #tablePosisiPpn th, #tablePosisiPpn td { font-size: 12px; padding: .35rem .5rem; }
    #tableRekapPajak thead th, #tablePosisiPpn thead th { background-color: #f4f6f9; color: #142791; }
    #tablelappajakTrx th, #tablelappajakTrx td { font-size: 12px; }
    #tablelappajakTrx thead th { background-color: #f4f6f9; color: #142791; }
    #tablelappajakTrx tfoot th { background-color: #eef1f7; color: #142791; }
    /* .ratakanan pada tema hanya aktif di dalam .corp-form-container, jadi ditegaskan di sini */
    .lappajak-card .ratakanan { text-align: right; }
    .lappajak-hidden { display: none !important; }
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

<!-- FILTER -->
<div class="row">
    <div class="col-12">
        <div class="card lappajak-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-filter"></i> Filter Laporan Pajak</h3>
                <div class="card-tools">
                    <span class="badge badge-light d-none d-md-inline-block"><i class="fa fa-check-circle"></i> Hanya transaksi POSTED (F) &amp; baris berpajak</span>
                </div>
            </div>
            <div class="card-body py-3">
                <div class="form-group row mb-0">
                    <label for="typefilter" class="col-md-2 col-sm-3 col-form-label">Tipe Transaksi</label>
                    <div class="col-md-4 col-sm-9 mb-2 mb-md-0">
                        <select class='form-control input-sm' name="typefilter" id="typefilter">
                            <option value="PEMBELIAN">Pembelian (Pajak Masukan)</option>
                            <option value="PENJUALAN">Penjualan (Pajak Keluaran)</option>
                        </select>
                    </div>
                    <label for="tglrange" class="col-md-2 col-sm-3 col-form-label">Tanggal Dokumen</label>
                    <div class="col-md-4 col-sm-9">
                        <input type="text" class="form-control input-sm tglrange" id="tglrange" name="tglrange" value="" data-date-format="dd-mm-yyyy" placeholder="dd-mm-yyyy - dd-mm-yyyy" required>
                    </div>
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="button" id="btn-reset" class="btn btn-default btn-sm"><i class="fa fa-undo"></i> Reset</button>
                <button type="button" id="btn-filter" class="btn btn-primary btn-sm ml-1"><i class="fa fa-search"></i> Tampilkan</button>
            </div>
        </div>
    </div>
</div>
<!-- RINGKASAN -->
<div class="row lappajak-hidden" id="wrapperSummary">
    <div class="col-12">
        <div class="card lappajak-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-calculator"></i> Ringkasan Pajak</h3>
                <div class="card-tools">
                    <span class="badge badge-light">DPP &amp; pajak dalam IDR</span>
                </div>
            </div>
            <div class="card-body pt-3 pb-2">
                <div class="row">
                    <div class="col-lg-3 col-md-6">
                        <div class="lappajak-sum-card">
                            <div class="card-body p-2">
                                <div class="lappajak-sum-label">Total DPP (IDR)</div>
                                <div class="lappajak-sum-value" id="sum-dpp">0.00</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="lappajak-sum-card">
                            <div class="card-body p-2">
                                <div class="lappajak-sum-label">Total Pajak (IDR)</div>
                                <div class="lappajak-sum-value" id="sum-pajak">0.00</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="lappajak-sum-card">
                            <div class="card-body p-2">
                                <div class="lappajak-sum-label">Total DPP + Pajak (IDR)</div>
                                <div class="lappajak-sum-value" id="sum-total">0.00</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="lappajak-sum-card">
                            <div class="card-body p-2">
                                <div class="lappajak-sum-label">Jumlah Baris Pajak</div>
                                <div class="lappajak-sum-value" id="sum-baris">0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-7">
                        <div class="lappajak-subtitle">Rekap per Kelompok Pajak</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-striped mb-0" id="tableRekapPajak">
                                <thead class="text-center">
                                    <tr>
                                        <th>Kelompok Pajak</th>
                                        <th>Baris</th>
                                        <th>DPP (IDR)</th>
                                        <th>Pajak (IDR)</th>
                                        <th>Total (IDR)</th>
                                    </tr>
                                </thead>
                                <tbody id="rekapBody">
                                    <tr><td colspan="5" class="text-center text-muted">-</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="lappajak-subtitle">Posisi PPN Periode (SPT Masa PPN)</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0" id="tablePosisiPpn">
                                <thead class="text-center">
                                    <tr>
                                        <th>Uraian</th>
                                        <th>DPP (IDR)</th>
                                        <th>PPN (IDR)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>PPN Keluaran (Penjualan)</td>
                                        <td class="text-right" id="ppn-kel-dpp">0.00</td>
                                        <td class="text-right" id="ppn-kel-pajak">0.00</td>
                                    </tr>
                                    <tr>
                                        <td>PPN Masukan (Pembelian)</td>
                                        <td class="text-right" id="ppn-mas-dpp">0.00</td>
                                        <td class="text-right" id="ppn-mas-pajak">0.00</td>
                                    </tr>
                                    <tr class="font-weight-bold">
                                        <td id="ppn-selisih-label">PPN Kurang / (Lebih) Bayar</td>
                                        <td class="text-right">-</td>
                                        <td class="text-right" id="ppn-selisih">0.00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- DETAIL -->
<div class="row lappajak-hidden" id="wrapperTable">
    <div class="col-12">
        <div class="card lappajak-card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-table"></i> Detail Pajak per Transaksi</h3>
                <div class="card-tools">
                    <span class="badge badge-light">Nilai dalam IDR</span>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="overflow-x:auto;">
                    <table id="tablelappajakTrx" class="table table-bordered table-striped table-sm" style="width:100%;" cellspacing="0">
                        <thead class="text-center">
                            <tr>
                                <th style="min-width:120px;">No. Dokumen</th>
                                <th style="min-width:80px;">Tanggal</th>
                                <th style="min-width:90px;">Jatuh Tempo</th>
                                <th style="min-width:90px;">Kode Perusahaan</th>
                                <th style="min-width:180px;">Nama Perusahaan</th>
                                <th style="min-width:120px;">NPWP</th>
                                <th style="min-width:180px;">Alamat</th>
                                <th style="min-width:110px;">ID Barang</th>
                                <th style="min-width:160px;">Nama Barang</th>
                                <th style="min-width:70px;">Qty</th>
                                <th style="min-width:50px;">Unit</th>
                                <th style="min-width:70px;">Kode Pajak</th>
                                <th style="min-width:90px;">Kelompok Pajak</th>
                                <th style="min-width:60px;">Tarif (%)</th>
                                <th style="min-width:60px;">Currency</th>
                                <th style="min-width:70px;">Kurs</th>
                                <th style="min-width:100px;">Harga Satuan</th>
                                <th style="min-width:120px;">DPP (IDR)</th>
                                <th style="min-width:120px;">Pajak (IDR)</th>
                                <th style="min-width:130px;">Total (IDR)</th>
                                <th style="min-width:120px;">No. Faktur Pajak</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                        <tfoot>
                            <tr class="font-weight-bold">
                                <th colspan="17" class="text-right">TOTAL</th>
                                <th class="text-right" id="foot-dpp">0.00</th>
                                <th class="text-right" id="foot-pajak">0.00</th>
                                <th class="text-right" id="foot-total">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script type="application/javascript" src="<?= base_url('assets/pagejs/pajak/lappajak.js') ?>"></script>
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
</script>
