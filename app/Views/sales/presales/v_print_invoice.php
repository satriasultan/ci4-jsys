<?php
/**
 * Cetak INVOICE / PROFORMA INVOICE — tema merah.
 * Data: sc_trx/sc_tmp proforma (header) + proformadtl (detail).
 * Dipanggil dari PreSales::show_proforma() (setelah status APPROVED / CETAK-PRINT).
 */
$h    = is_array($header ?? null) ? $header : [];
$rows = is_array($detail ?? null) ? $detail : [];
$br   = is_array($branch ?? null) ? $branch : [];

$fdate = function ($v) {
    $v = trim((string) $v);
    if ($v === '') { return '-'; }
    $t = strtotime($v);
    return $t ? date('d-M-y', $t) : '-';
};

/*
 * Standar digit cetak invoice/proforma:
 * - Selalu 3 digit desimal.
 * - Pemisah desimal: titik (.).
 * - Pemisah ribuan : koma (,).
 * Contoh: 41479863.54 -> 41,479,863.540
 * (Sama dengan format amount pada grid detail proforma di PreSales.php)
 */
$fint = function ($v) {
    return number_format((float) $v, 3, '.', ',');
};

$fprice = function ($v) {
    return number_format((float) $v, 3, '.', ',');
};

$jns       = strtoupper(trim((string) ($h['jnsinvoice'] ?? 'INVOICE')));
$titleText = ($jns === 'PROFORMA') ? 'PROFORMA INVOICE' : 'INVOICE';

$companyName = trim((string) ($br['branchname'] ?? ''));
if ($companyName === '') { $companyName = 'PT Jatim Taman Steel, Mfg.'; }
$companyAddr = trim((string) ($br['address'] ?? ''));

$docno   = trim((string) ($h['docno'] ?? ($docno ?? '')));
$docdate = $fdate($h['docdate'] ?? '');
/* Purchase Order No. = No. PO Customer (sc_trx.salesorder.pocust) via relasi Sales Order. */
$pono    = trim((string) ($pocust ?? ''));
if ($pono === '') { $pono = trim((string) ($h['pono'] ?? '')); }
$podate  = $fdate($h['podate'] ?? '');

$jthtempo = (int) ($h['jthtempo'] ?? 0);
$dueDate  = trim((string) ($h['expdate'] ?? ''));
if ($dueDate === '' && trim((string) ($h['docdate'] ?? '')) !== '') {
    $dueDate = date('Y-m-d', strtotime(trim((string) $h['docdate']) . ' +' . max(0, $jthtempo) . ' days'));
}
$dueDate = $fdate($dueDate);

$curHead = strtoupper(trim((string) ($h['currcode'] ?? '')));
if ($curHead === '') { $curHead = 'IDR'; }

$sumAmount   = 0.0;
$sumPpn      = 0.0;
$totalWeight = 0.0;
$units       = array();

foreach ($rows as $r) {
    $sumAmount   += (float) ($r['nilai'] ?? 0);
    $sumPpn      += (float) ($r['nilaipajak'] ?? 0);
    $totalWeight += (float) ($r['qty'] ?? 0);

    $u = trim((string) ($r['unit'] ?? ''));
    if ($u !== '') { $units[$u] = true; }
}

$unitText = implode(' / ', array_keys($units));

$gross = (float) ($h['grosssales'] ?? 0);
if ($gross <= 0) { $gross = $sumAmount; }

$dp = (float) ($h['downpayment'] ?? 0);

$net = (float) ($h['netsales'] ?? 0);
if ($net <= 0) { $net = $gross - $dp; }

$taxBasis = (float) ($h['taxbasis'] ?? 0);
$vat      = (float) ($h['vat'] ?? 0);
$pph22    = (float) ($h['pph22'] ?? 0);

$total = (float) ($h['ttlprice'] ?? 0);
if ($total <= 0) { $total = (float) ($h['total'] ?? 0); }
if ($total <= 0) { $total = $net + $vat + $pph22; }

$remarks  = trim((string) ($h['description'] ?? ''));
$terms    = trim((string) ($h['ketentuan'] ?? ''));
$payInfo  = trim((string) ($h['pembayaran'] ?? ''));
$shipInfo = trim((string) ($h['pengiriman'] ?? ''));
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= esc($titleText) ?> <?= esc($docno) ?></title>
<style>
    @page { size: A4 portrait; margin: 9mm 8mm; }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        background: #eef1f5;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10px;
        color: #000;
    }
    .print-bar { max-width: 210mm; margin: 10px auto 6px; text-align: right; }
    .print-bar .btn {
        display: inline-block; padding: 7px 16px; border: 0; border-radius: 4px;
        background: #d92f28; color: #fff; font-size: 12px; cursor: pointer; text-decoration: none;
    }
    .print-bar .btn-light { background: #6c757d; }
    .sheet {
        width: 210mm; min-height: 290mm; margin: 0 auto 14px;
        padding: 7mm 7mm 5mm; background: #fff;
        box-shadow: 0 2px 10px rgba(0,0,0,.12);
    }
    table { border-collapse: collapse; width: 100%; }
    td, th { border: 1px solid #e8352e; padding: 2px 4px; vertical-align: top; font-size: 9.6px; }
    .hd { background: #e8352e; color: #fff; font-weight: bold; text-align: center; }
    .lbl { background: #e8352e; color: #fff; font-weight: bold; width: 95px; white-space: nowrap; }
    .bold { font-weight: bold; }
    .r { text-align: right; }
    .c { text-align: center; }
    .txt { white-space: pre-line; text-transform: uppercase; }
    .band {
        display: flex; align-items: center; justify-content: space-between;
        background: #e8352e; color: #fff; padding: 5px 10px;
    }
    .band .co { font-size: 18px; font-weight: bold; letter-spacing: .3px; }
    .band .addr { font-size: 9.5px; margin-top: 2px; }
    .band .logo { background: #fff; border-radius: 4px; padding: 4px 6px; }
    .band .logo img { height: 32px; display: block; }
    .title {
        margin: 3px 0 0; padding: 4px 0 5px; text-align: center;
        font-size: 19px; font-weight: bold; letter-spacing: 2px;
        border-top: 2px solid #e8352e; border-bottom: 2px solid #e8352e;
    }
    .items thead th { background: #fff; color: #000; font-weight: bold; text-align: center; }
    .items td { height: 16px; }
    .total-row td { background: #ececec; font-weight: bold; }
    .remarks-head { background: #e8352e; color: #fff; font-weight: bold; text-align: center; }
    .remarks-box { min-height: 96px; white-space: pre-line; }
    .grand-total td { background: #f8dedd; font-weight: bold; }
    .bank-table td { height: 16px; }
    .bank-table .lbl3 { width: 14%; }
    .sign-wrap { margin-top: 16px; display: flex; justify-content: space-between; }
    .sign-box { width: 46%; text-align: center; }
    .sign-space { height: 62px; }
    .sign-line { border-top: 1px solid #e8352e; margin: 0 14px; padding-top: 3px; font-weight: bold; font-size: 9.6px; }
    .sign-title { font-size: 9.2px; margin-top: 2px; }
    @media print {
        body { background: #fff; font-size: 9.2px; }
        .print-bar { display: none !important; }
        .sheet { box-shadow: none; margin: 0; padding: 0; width: auto; min-height: 0; }
        .items td { height: 14px; }
    }
</style>
</head>
<body>
<div class="print-bar">
    <button type="button" class="btn" id="btn-print-invoice" title="Cetak lalu status dokumen menjadi CETAK/PRINT (P)">Cetak / Print</button>
    <a class="btn btn-light" href="<?= base_url('sales/presales/performainvoice') ?>">Kembali</a>
</div>
<div class="sheet">
    <div class="band">
        <div>
            <div class="co"><?= esc($companyName) ?></div>
            <div class="addr"><?= esc($companyAddr) ?></div>
        </div>
        <div class="logo">
            <img src="<?= base_url('assets/img/logo-depan/jts-icon.png') ?>" alt="Logo">
        </div>
    </div>

    <div class="title"><?= esc($titleText) ?></div>

    <table style="margin-top:4px;">
        <tr>
            <td class="lbl">Invoice No.</td>
            <td class="bold" style="width:37%;"><?= esc($docno) ?></td>
            <td class="hd" colspan="2">For Account &amp; Risk of Messers</td>
        </tr>
        <tr>
            <td class="lbl">Date of Invoice</td>
            <td><?= esc($docdate) ?></td>
            <td class="txt" colspan="2" rowspan="3"><?= nl2br(esc(strtoupper(trim((string) ($h['facrisk'] ?? ''))))) ?></td>
        </tr>
        <tr>
            <td class="lbl">Purchase Order No.</td>
            <td><?= esc($pono) ?></td>
        </tr>
        <tr>
            <td class="lbl">Date of PO</td>
            <td><?= esc($podate) ?></td>
        </tr>
    </table>

    <table style="margin-top:2px;">
        <tr>
            <td class="hd" colspan="2">Shipper</td>
            <td class="hd" colspan="2">Consignee</td>
        </tr>
        <tr>
            <td class="txt" colspan="2" style="width:50%; height:34px;"><?= nl2br(esc(strtoupper(trim((string) ($h['shipper'] ?? ''))))) ?></td>
            <td class="txt" colspan="2" style="width:50%;"><?= nl2br(esc(strtoupper(trim((string) ($h['consignee'] ?? ''))))) ?></td>
        </tr>
        <tr>
            <td class="hd" colspan="2">Shipping Mark</td>
            <td class="hd" colspan="2">Destination / Notify Party</td>
        </tr>
        <tr>
            <td class="txt" colspan="2" style="height:34px;"><?= nl2br(esc(strtoupper(trim((string) ($h['shippingmark'] ?? ''))))) ?></td>
            <td class="txt" colspan="2"><?php
                $destTxt = trim((string) ($h['customerdestination'] ?? ''));
                if ($destTxt === '') { $destTxt = trim((string) ($h['notifyparty'] ?? '')); }
                echo nl2br(esc(strtoupper($destTxt)));
            ?></td>
        </tr>
        <tr>
            <td class="hd" colspan="2">Payment Method</td>
            <td class="hd">Due Date</td>
            <td><?= esc($dueDate) ?></td>
        </tr>
        <tr>
            <td class="txt" colspan="2" style="height:20px;"><?= nl2br(esc(strtoupper(trim((string) ($h['paymentmethod'] ?? ''))))) ?></td>
            <td colspan="2"></td>
        </tr>
    </table>

    <table class="items" style="margin-top:4px;">
        <thead>
            <tr>
                <th rowspan="2" style="width:26px;">No.</th>
                <th rowspan="2">DESCRIPTION</th>
                <th colspan="2">Quantity</th>
                <th rowspan="2" style="width:8%;">Curr</th>
                <th rowspan="2" style="width:16%;">Price</th>
                <th rowspan="2" style="width:17%;">Amount</th>
            </tr>
            <tr>
                <th style="width:10%;">Weight</th>
                <th style="width:8%;">Unit</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $idx => $r): ?>
                <?php
                    $cur = strtoupper(trim((string) ($r['currcode'] ?? '')));
                    $cur = ($cur !== '') ? $cur : $curHead;
                    $nm  = trim((string) ($r['nmbarang'] ?? ''));
                ?>
                <tr>
                    <td class="c"><?= $idx + 1 ?></td>
                    <td><?= esc($nm) ?></td>
                    <td class="r"><?= esc($fint($r['qty'] ?? 0)) ?></td>
                    <td class="c"><?= esc(trim((string) ($r['unit'] ?? ''))) ?></td>
                    <td class="c"><?= esc($cur) ?></td>
                    <td class="r"><?= esc($fprice($r['harga'] ?? 0)) ?></td>
                    <td class="r"><?= esc($fint($r['amount'] ?? ($r['nilai'] ?? 0))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = count($rows); $i < 10; $i++): ?>
                <tr><td class="c">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
            <tr class="total-row">
                <td colspan="2" class="c">TOTAL</td>
                <td class="r"><?= esc($fint($totalWeight)) ?></td>
                <td class="c"><?= esc($unitText) ?></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>


    <table style="margin-top:0;">
        <tr>
            <td rowspan="6" style="width:62%; padding:0; vertical-align:top;">
                <div class="remarks-head" style="border:0; border-bottom:1px solid #e8352e; padding:2px 4px;">REMARKS</div>
                <div class="remarks-box" style="padding:3px 5px;">
                    <?= nl2br(esc(strtoupper($remarks))) ?>
                    <?php if ($shipInfo !== ''): ?>
                        <div>*Incoterm : <?= esc(strtoupper($shipInfo)) ?></div>
                    <?php endif; ?>
                    <?php if ($payInfo !== ''): ?>
                        <div><?= nl2br(esc(strtoupper($payInfo))) ?></div>
                    <?php endif; ?>
                    <?php if ($terms !== ''): ?>
                        <div><?= nl2br(esc(strtoupper($terms))) ?></div>
                    <?php endif; ?>
                </div>
            </td>
            <td style="width:20%;">Gross Sales</td>
            <td class="c" style="width:8%;"><?= esc($curHead) ?></td>
            <td class="r" style="width:10%;"><?= esc($fint($gross)) ?></td>
        </tr>
        <tr>
            <td>Down Payment</td>
            <td class="c"><?= esc($curHead) ?></td>
            <td class="r"><?= esc($fint($dp)) ?></td>
        </tr>
        <tr>
            <td>Tax Basis</td>
            <td class="c"><?= esc($curHead) ?></td>
            <td class="r"><?= esc($fint($taxBasis)) ?></td>
        </tr>
        <tr>
            <td>V.A.T</td>
            <td class="c"><?= esc($curHead) ?></td>
            <td class="r"><?= esc($fint($vat)) ?></td>
        </tr>
        <tr>
            <td>PPH 22</td>
            <td class="c"><?= esc($curHead) ?></td>
            <td class="r"><?= esc($fint($pph22)) ?></td>
        </tr>
        <tr class="grand-total">
            <td>Total</td>
            <td class="c"><?= esc($curHead) ?></td>
            <td class="r"><?= esc($fint($total)) ?></td>
        </tr>
    </table>

    <table style="margin-top:0;">
        <tr>
            <td class="hd" style="width:62%;">Detail Payment</td>
            <td class="r bold" style="width:38%;"><?= esc($fint($total)) ?></td>
        </tr>
    </table>

    <table class="bank-table" style="margin-top:0;">
        <tr>
            <td class="lbl3">Bank</td>
            <td style="width:36%;"><?= esc(strtoupper(trim((string) ($h['nmbank'] ?? '')))) ?></td>
            <td class="lbl3">Address</td>
            <td><?= esc(strtoupper(trim((string) ($h['alamatbank'] ?? '')))) ?></td>
        </tr>
        <tr>
            <td class="lbl3">Name Acc</td>
            <td><?= esc(strtoupper(trim((string) ($h['accname'] ?? '')))) ?></td>
            <td class="lbl3">No Acc</td>
            <td><?= esc(strtoupper(trim((string) ($h['accno'] ?? '')))) ?></td>
        </tr>
        <tr>
            <td class="lbl3">Swift</td>
            <td><?= esc(strtoupper(trim((string) ($h['swiftcode'] ?? '')))) ?></td>
            <td class="lbl3">Curr</td>
            <td><?= esc($curHead) ?></td>
        </tr>
    </table>

    <div class="sign-wrap">
        <div class="sign-box">
            <div class="sign-space"></div>
            <div class="sign-line">Finance &amp; Accounting Manager</div>
        </div>
        <div class="sign-box">
            <div class="sign-space"></div>
            <div class="sign-line">Operation Director</div>
        </div>
    </div>
</div>
<script>
/* Klik "Cetak / Print": tandai dokumen CETAK/PRINT (P) lalu buka dialog print. */
(function () {
    var btn = document.getElementById('btn-print-invoice');
    if (!btn) { return; }

    var docno   = <?= json_encode($docno) ?>;
    var markUrl = <?= json_encode(base_url('sales/presales/markProformaPrinted')) ?>;

    function markPrinted() {
        if (typeof window.fetch !== 'function') { return Promise.resolve(null); }

        var body = new FormData();
        body.append('docno', docno);

        return fetch(markUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            return res.json();
        }).catch(function () {
            return null;
        });
    }

    btn.addEventListener('click', function () {
        btn.disabled = true;

        markPrinted().then(function (res) {
            if (res && res.success === false && window.console) {
                console.warn('[proforma] status cetak tidak berubah: ' + (res.message || ''));
            }
            btn.disabled = false;
            window.print();
        });
    });
})();
</script>
</body>
</html>

