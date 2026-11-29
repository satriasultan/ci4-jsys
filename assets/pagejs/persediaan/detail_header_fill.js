/* PERSEDIAAN DETAIL - isi header dari data TRX (read-only) */ 
$(function () { 
    var H = window.PSD_HDR ? window.PSD_HDR : {}; 
 
    function fillSel(sel, val, txt) { 
        if (!val) { return; } 
        $(sel).html('<option value="' + val + '" selected>' + (txt ? txt : val) + '</option>').trigger('change'); 
    } 
 
    fillSel('#cabang', H.cabang, H.nmcabang); 
    fillSel('#cabang_sent', H.cabang_sent, H.nmcabang_sent); 
    fillSel('#idlocation_from', H.idlocation_from, H.nmloc_from); 
    fillSel('#idlocation_to', H.idlocation_to, H.nmloc_to); 
    fillSel('#idlocation_transit', H.idlocation_transit, H.nmloc_transit);
 
    if (H.docdate) { $('#docdate').val(H.docdate); } 
    if (H.docref) { $('#docref').val(H.docref); } 
    if (H.description) { $('#keterangan').val(H.description); } 
    if (H.pemohon) { $('#pemohon').val(H.pemohon); } 
 
    var p = (H.docno ? H.docno : '').split('/'); 
    $('#prefix').val(p[0] ? p[0] : ''); 
    $('#infix').val(p[1] ? p[1] : ''); 
    $('#sufix').val(p[2] ? p[2] : ''); 
 
    $('#idlocation_transit').closest('.col-md-6').hide(); 
}); 
