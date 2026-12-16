<?php
/**
 * Created by PhpStorm.
 *  * User: FIKY-PC
 *  * Date: 7/7/20, 9:42 AM
 *  * Last Modified: 7/7/20, 9:42 AM.
 *  Developed By: Fiky Ashariza Powered By PhpStorm
 *  Copyright© 2020 .All rights reserved.
 *
 */


namespace App\Models\Globals;
use CodeIgniter\Model;


class M_Gobals extends Model
{

    function getTrxerror($param = null)
    {
        $query = $this->db->query("select * from (
								select a.*,b.description from sc_mst.trxerror a
								left outer join sc_mst.errordesc b on a.modul=b.modul and a.errorcode=b.errorcode) as x
								where userid is not null $param");
        return $query;
    }
    function q_deltrxerror($param = null){
        $query = $this->db->query("delete from sc_mst.trxerror where userid is not null $param");
        return $query;
    }

    function ins_trxerror($userid,$errorcode,$nomorakhir1,$nomorakhir2,$modul){
        $this->db->where('userid',$userid);
        $this->db->where('modul',$modul);
        $this->db->delete('sc_mst.trxerror');
        /* error handling */
        $infotrxerror = array (
            'userid' => $userid,
            'errorcode' => $errorcode,
            'nomorakhir1' => $nomorakhir1,
            'nomorakhir2' => $nomorakhir2,
            'modul' => $modul,
        );
        $this->db->insert('sc_mst.trxerror',$infotrxerror);
        return $this->db->affected_rows();
    }

    function q_versidb($param = null){
        $query = $this->db->query("select * from sc_mst.version where kodemenu is not null and kodemenu='$param'");
        return $query;

    }

    /*GET BRANCH/COMPANY*/
    function q_branch(){
        $query = $this->db->query("select * from sc_mst.branch where coalesce(trim(cdefault),'')='YES'");
        return $query;
    }


    function q_branchjob($param){
        $query = $this->db->query("select *,  trim(idbranch) as id from sc_mst.branchjob where coalesce(trim(status),'')='F' $param");
        return $query;
    }


    /* INITIALIZE BREADCRUMB */

    function q_menuprg($kodemenu){
        return $this->db->query("select * from (
                                    select a.*,b.namamenu as namaparent,c.namamenu as namaparentsub from sc_mst.menuprg a
                                    left outer join sc_mst.menuprg b on a.parentmenu=b.kodemenu
                                    left outer join sc_mst.menuprg c on a.parentsub=c.kodemenu) as x
                                    where kodemenu is not null and kodemenu='$kodemenu'");
    }

    function q_menuprg_ext($kodemenu)
    {
        return $this->db->query("select * from (
                                    select * from sc_mst.menuprg where trim(kodemenu) in (select trim(parentmenu) from sc_mst.menuprg where kodemenu='$kodemenu')
                                    union all
                                    select * from sc_mst.menuprg where trim(kodemenu) in (select trim(parentsub) from sc_mst.menuprg where kodemenu='$kodemenu')
                                    union all
                                    select * from sc_mst.menuprg where trim(kodemenu) in (select trim(kodemenu) from sc_mst.menuprg where kodemenu='$kodemenu')
                                    ) as x where kodemenu is not null order by trim(child) desc
        ");
    }
    function insert_version($kodemenu){
        $query = $this->db->query("insert into sc_mst.version
                                    (kodemenu)
                                values
                                    ('$kodemenu');");
        return $query;
    }

    function q_update_version($kodemenu,$data){
        $builder = $this->db->table("sc_mst.version");
        $builder->where('kodemenu',$kodemenu);
        return $builder->update($data);
    }

    function list_aksespermenu($nama,$kmenu){
        return $this->db->query(" select a.kodemenu,a.linkmenu,b.* from sc_mst.menuprg a join sc_mst.akses b on a.kodemenu=b.kodemenu 
								where b.nik='$nama' and a.kodemenu='$kmenu'");
    }


    /* ROLE POIN */
    function list_akses_role($roleid){
        return $this->db->query("select a.kodemenu,a.linkmenu,b.* from sc_mst.menuprg a join sc_mst.role_permissions b on a.kodemenu=b.kodemenu 
								where b.roleid='$roleid'");
    }

    /* END ROLE POIN */


    function q_trxerror($paramtrxerror){
        return $this->db->query("select * from (
								select a.*,b.description from sc_mst.trxerror a
								left outer join sc_mst.errordesc b on a.modul=b.modul and a.errorcode=b.errorcode) as x
								where userid is not null $paramtrxerror");
    }
    function q_trxtype($paramtrxtype){
        return $this->db->query("select coalesce(kdtrx,'') as kdtrx, coalesce (jenistrx,'') as jenistrx,coalesce(uraian,'') as uraian,trim(kdtrx) as id from sc_mst.trxtype where kdtrx is not null $paramtrxtype");
    }
    function q_trxstatus($paramtrxstatus){
        return $this->db->query("select coalesce(kdtrx,'') as kdtrx, coalesce (jenistrx,'') as jenistrx,coalesce(uraian,'') as uraian,trim(kdtrx) as id from sc_mst.trxstatus where kdtrx is not null $paramtrxstatus");
    }
    function q_master_branch(){
        return $this->db->query("select 
								coalesce(branch    ,'')::text as branch      ,
								coalesce(branchname,'')::text as branchname  ,
								coalesce(address   ,'')::text as address     ,
								coalesce(phone1    ,'')::text as phone1      ,
								coalesce(phone2    ,'')::text as phone2      ,
								coalesce(fax       ,'')::text as fax from sc_mst.branch where coalesce(cdefault,'')='YES'");
    }

    function q_customer($param){
        return $this->db->query("select *,coalesce(custcode,'') as id from sc_mst.customer where coalesce(custcode,'')!='' $param ");
    }

    function q_lv_m_karyawan($param){
        return $this->db->query("select *,coalesce(nik,'') as id from sc_mst.lv_m_karyawan where coalesce(statuskepegawaian,'')!='KO' $param ");
    }

    function q_kantorwilayah($param){
        return $this->db->query("select *,coalesce(kdcabang,'') as id from sc_mst.kantorwilayah where coalesce(kdcabang,'')!='' $param ");
    }

    function q_departmen($param){
        return $this->db->query("select *,coalesce(trim(kddept),'') as id from sc_mst.departmen where coalesce(trim(kddept),'')!='' $param ");
    }

    function q_subdepartmen($param){
        return $this->db->query("select *,coalesce(trim(kdsubdept),'') as id from sc_mst.subdepartmen where coalesce(trim(kdsubdept),'')!='' $param ");
    }
    function q_jabatan($param){
        return $this->db->query("select *,coalesce(trim(kdjabatan),'') as id from sc_mst.jabatan where coalesce(trim(kdjabatan),'')!=''  $param ");
    }
    function q_lvljabatan($param){
        return $this->db->query("select *,coalesce(trim(kdlvl),'') as id from sc_mst.lvljabatan where coalesce(trim(kdlvl),'')!=''  $param ");
    }
    function q_regu($param){
        return $this->db->query("select *,coalesce(trim(kdregu),'') as id from sc_mst.regu where coalesce(trim(kdregu),'')!=''  $param ");
    }
    function q_kelamin($param){
        return $this->db->query("select *,idkelamin as id from sc_mst.kelamin where idkelamin is not null $param");
    }
    function q_agama($param){
        return $this->db->query("select *,trim(kdagama) as id from sc_mst.agama where nmagama is not null $param");
    }
    function q_golongandarah($param){
        return $this->db->query("select *,trim(goldarah) as id from sc_mst.golongan_darah where nmgoldarah is not null $param");
    }
    function q_division($param){
        return $this->db->query("select *,trim(iddivision) as id from sc_mst.division where nmdivision is not null $param");
    }
    function q_costcenter($param){
        return $this->db->query("select *,trim(idcostcenter) as id from sc_mst.costcenter where nmcostcenter is not null $param");
    }
    function q_groupgol($param){
        return $this->db->query("select *,trim(idgroupgol) as id from sc_mst.groupgol where nmgroupgol is not null $param");
    }
    function q_mgudang($param){
        return $this->db->query("select *,trim(loccode) as id from sc_mst.mgudang where locaname is not null $param");
    }
    function q_statuspegawai($param){
        return $this->db->query("select *,trim(kdkepegawaian) as id from sc_mst.status_kepegawaian where nmkepegawaian is not null $param");
    }
    function q_ptkp($param){
        return $this->db->query("select *,trim(kodeptkp) as id from sc_mst.ptkp where kodeptkp is not null $param");
    }
    function q_pendidikan($param){
        return $this->db->query("select *,trim(kdpendidikan) as id from sc_mst.pendidikan where kdpendidikan is not null $param");
    }
    function q_bank($param){
        return $this->db->query("select *,trim(kdbank) as id from sc_mst.bank where kdbank is not null $param");
    }


    /* For Geolocation */
    function q_negara($param){
        return $this->db->query("select *,trim(kodenegara) as id from sc_mst.negara where namanegara is not null $param");
    }

    function q_provinsi($param){
        return $this->db->query("select *,trim(kodeprov) as id from sc_mst.provinsi where namaprov is not null $param");
    }

    function q_kotakab($param){
        return $this->db->query("select *,trim(kodekotakab) as id from sc_mst.kotakab where namakotakab is not null $param");
    }

    function q_kecamatan($param){
        return $this->db->query("select *,trim(kodekec) as id from sc_mst.kec where namakec is not null $param");
    }

    function q_keldesa($param){
        return $this->db->query("select *,trim(kodekeldesa) as id from sc_mst.keldesa where namakeldesa is not null $param");
    }

    function q_user_check(){

        $this->session = \Config\Services::session();
        $nik=trim($this->session->get('nik'));
        $username=$this->session->get('nama');
        return $this->db->query("select * from sc_mst.user where nik='$nik' and username='$username'");
    }

    function list_aksesperdep(){
        $this->session = \Config\Services::session();
        $nik=trim($this->session->get('nik'));
        return $this->db->query(" select * from sc_mst.karyawan where nik='$nik' and bag_dept='SDM' and subbag_dept in ('SDM05','SDM01')");
    }

    // WAREHOUSE AREA
    function q_mlocation($param){
        return $this->db->query("select idlocation,nmlocation,idbranchjob,nmbranchjob,chold,description,idcomplex,idbarcode,inputdate,inputby,updatedate,updateby,coalesce(trim(idlocation),'') as id from sc_mst.mlocation where coalesce(trim(idlocation),'')!='' $param ");
    }

    function q_marea($param){
        return $this->db->query("select idlocation,idarea,nmarea,chold,status,description,idcomplex,idbarcode,idtype,inputdate,inputby,updatedate,updateby ,coalesce(trim(idarea),'') as id from sc_mst.marea where coalesce(trim(idarea),'')!='' $param ");
    }

    function q_mgroup($param){
        return $this->db->query("select idgroup,nmgroup,grouptype,chold,description,inputdate,inputby,updatedate,updateby,coalesce(trim(idgroup),'') as id from sc_mst.mgroup where coalesce(trim(idgroup),'')!='' $param ");
    }
    function q_msubgroup($param){
        return $this->db->query("select idsubgroup,nmsubgroup,grouptype,grouphold,keterangan,inputdate,inputby,updatedate,updateby,coalesce(trim(idsubgroup),'') as id from sc_mst.msubgroup where coalesce(trim(idsubgroup),'')!='' $param ");
    }

    function q_unit($param){
        return $this->db->query("select idunit,parentunit,ctype,conversion_value,chold,description,coalesce(trim(idunit),'') as id from sc_mst.unit where idunit is not null $param");
    }

    function q_supplier($param){
        return $this->db->query("select trim(nmsupplier) as id, nmsupplier from sc_mst.msupplier where coalesce(trim(chold),'NO')!='YES' $param order by nmsupplier asc");
    }

    function q_po_outstanding($param){
        return $this->db->query("select docno, docno as id from sc_trx.item_po_dtl
where docno is not null and status in ('A','S') $param
group by docno order by docno asc");
    }

    function q_username($param){
        return $this->db->query("select * from (select *,username as id from sc_mst.user) as x where username is not null $param");
    }


    function q_market($param){
        return $this->db->query("select *, trim(idmarket) as id from sc_mst.market where coalesce(trim(idmarket),'')!='' $param ");
    }


    function q_gradecust($param){
        return $this->db->query("select *, trim(kdgradecust) as id from sc_mst.gradecust where coalesce(trim(kdgradecust),'')!='' $param ");
    }


    function q_salesman($param){
        return $this->db->query("select a.*, k.namakotakab ,trim(a.kdsalesman) as id from sc_mst.salesman a left outer join sc_mst.kotakab k on k.kodekotakab=a.idkota  where coalesce(trim(kdsalesman),'')!='' $param ");
    }

    function q_kolektor($param){
        return $this->db->query("select *, trim(kdkolektor) as id from sc_mst.kolektor where coalesce(trim(kdkolektor),'')!='' $param ");
    }


    function q_coa($param){
        return $this->db->query("select *, trim(idcoa) as id from sc_mst.coa where coalesce(trim(idcoa),'')!='' $param ");
    }

    function q_currency($param, $docdate = null){
        // Jika docdate ada, gunakan untuk filter kurs
        $docdateFilter = "";
        if (!empty($docdate)) {
            $docdateFormatted = date('Y-m-d', strtotime($docdate));
            $docdateFilter = " AND exchangedate <= '$docdateFormatted'::date";
        }

        return $this->db->query("
            select 
                a.*, 
                trim(a.currcode) as id,
                b.nilai as kurs,
                b.exchangedate as tgl_kurs,
                b.idcurr
            from sc_mst.currency a
            left join (
                select distinct on (idcurr) idcurr, nilai, exchangedate
                from sc_mst.exchangerate
                where 1=1 $docdateFilter
                order by idcurr, exchangedate desc
            ) b on b.idcurr = a.id
            where coalesce(trim(a.currcode),'') != '' 
            $param
        ");
    }


    function q_tax($param){
        return $this->db->query("
            select 
                a.*, 
                trim(a.idtax) as id
            from sc_mst.tax_mst a
            where coalesce(trim(a.idtax),'') != '' 
            $param
        ");
    }

    function q_customer_new($param){
        return $this->db->query("select *, trim(kdcustomer) as id from sc_mst.customer where coalesce(trim(chold),'NO')!='YES' AND coalesce(trim(status),'')!='D' and coalesce(trim(kdcustomer),'')!='' $param ");
    }


    function q_golonganbarang($param){
        return $this->db->query("select *, trim(idgolonganbarang) as id from sc_mst.golonganbarang where coalesce(trim(chold),'NO')!='YES' AND coalesce(trim(idgolonganbarang),'')!='' $param ");
    }

    function q_jenisproduk($param){
        return $this->db->query("select *, trim(idjenisproduk) as id from sc_mst.jenisproduk where coalesce(trim(chold),'NO')!='YES' AND coalesce(trim(idjenisproduk),'')!='' $param ");
    }

    function q_kelompokbarang($param){
        return $this->db->query("select *, trim(idkelompokbarang) as id from sc_mst.kelompokbarang where coalesce(trim(chold),'NO')!='YES' AND coalesce(trim(idkelompokbarang),'')!='' $param ");
    }

    function q_principal($param){
        return $this->db->query("select *, trim(idprincipal) as id from sc_mst.principal where coalesce(trim(chold),'NO')!='YES' AND coalesce(trim(idprincipal),'')!='' $param ");
    }

    function q_supplier_new($param){
        return $this->db->query("select *, trim(kdsupplier) as id from sc_mst.mstsupplier where coalesce(trim(chold),'NO')!='YES' AND coalesce(trim(status),'')!='D' and coalesce(trim(kdsupplier),'')!='' $param ");
    }
    function q_cust_and_supplier($param)
    {
        return $this->db->query("
            SELECT *
            FROM (
                SELECT
                    TRIM(kdsupplier) AS kode,
                    TRIM(kdsupplier) AS id,
                    TRIM(nmsupplier) AS nama,
                    TRIM(alamat) AS alamat,
                    COALESCE(jthtempo, 0) AS jthtempo,
                    'SUPPLIER' AS tipe
                FROM sc_mst.mstsupplier
                WHERE COALESCE(TRIM(chold),'NO') != 'YES'
                    AND COALESCE(TRIM(kdsupplier),'') != ''

                UNION ALL

                SELECT
                    TRIM(kdcustomer) AS kode,
                    TRIM(kdcustomer) AS id,
                    TRIM(nmcustomer) AS nama,
                    TRIM(alamat_kantor) AS alamat,
                    COALESCE(jthtempo, 0) AS jthtempo,
                    'CUSTOMER' AS tipe
                FROM sc_mst.customer
                WHERE COALESCE(TRIM(kdcustomer),'') != ''
            ) a
            WHERE 1=1
            $param
        ");
    }



    private function _voidpoHasVoidmode(): bool
    {
        static $has = null;

        if ($has !== null) {
            return $has;
        }

        try {
            $has = (bool) $this->db->query(
                "SELECT 1
                   FROM information_schema.columns
                  WHERE table_schema = 'sc_trx'
                    AND table_name = 'voidpo'
                    AND column_name = 'voidmode'
                  LIMIT 1"
            )->getRowArray();
        } catch (\Throwable $e) {
            $has = false;
        }

        return $has;
    }

    function q_pp($param)
    {
        /* Qty PO yang sudah di-void & DISETUJUI tidak dihitung sebagai pemakaian,
           sehingga PP muncul kembali pada pilihan PO setelah Void PO di-approve. */
        $modeFilter = $this->_voidpoHasVoidmode()
            ? "AND UPPER(BTRIM(COALESCE(v.voidmode, 'N'))) = 'A'"
            : '';

        $p2Sql = "
        LEFT JOIN LATERAL (
            SELECT SUM(GREATEST(pod.qty - COALESCE((
                        SELECT SUM(vd.qty)
                          FROM sc_trx.voidpo_dtl vd
                          JOIN sc_trx.voidpo v ON BTRIM(v.docno) = BTRIM(vd.docno)
                         WHERE BTRIM(vd.docnopo) = BTRIM(pod.docno)
                           AND BTRIM(vd.uniqueid) = BTRIM(pod.uniqueid)
                           AND UPPER(BTRIM(v.status)) = 'A'
                           {$modeFilter}
                    ), 0), 0)) AS qty
              FROM sc_trx.po_dtl pod
             WHERE pod.uniqueid = ppd.uniqueid
        ) p2 ON TRUE";

        return $this->db->query("
        SELECT DISTINCT
            pp.*,
            TRIM(pp.docno) AS id
        FROM sc_trx.pp
        INNER JOIN sc_trx.pp_dtl ppd
                ON pp.docno = ppd.docno
        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_tmp.po_dtl
            WHERE uniqueid = ppd.uniqueid
        ) p1 ON TRUE
        {$p2Sql}
        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_trx.voidpp_dtl
            WHERE uniqueid = ppd.uniqueid
        ) p3 ON TRUE
        WHERE COALESCE(TRIM(pp.docno), '') != ''
          AND ppd.status NOT IN ('C','D')
          AND (
                ppd.qty - COALESCE(
                    p1.qty,
                    p2.qty,
                    p3.qty,
                    COALESCE(ppd.qtypo, 0) + COALESCE(ppd.qtyvoid, 0),
                    0
                )
              ) > 0
          AND (TRIM(pp.status) = 'P' OR TRIM(pp.status) = 'PO')
          $param
    ");
    }

//    function q_pp($param){
//        /* tak ganti karena ketika di load seluruhnya masih muncul */
//        return $this->db->query("
//            SELECT DISTINCT
//                pp.*,
//                trim(pp.docno) as id
//            FROM sc_trx.pp
//            INNER JOIN sc_trx.pp_dtl ON pp.docno = pp_dtl.docno
//            WHERE coalesce(trim(pp.docno),'') != ''
//                AND (pp_dtl.qty - (coalesce(pp_dtl.qtypo, 0) + coalesce(pp_dtl.qtyvoid, 0))) > 0
//                AND (trim(pp.status) = 'P' or trim(pp.status) = 'PO')
//                $param
//        ");
//    }


    function q_po($param)
    {
        return $this->db->query("
        SELECT DISTINCT
            po.*,
            TRIM(po.docno) AS id
        FROM sc_trx.po
        INNER JOIN sc_trx.po_dtl pod
                ON TRIM(po.docno) = TRIM(pod.docno)

        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_tmp.voidpo_dtl
            WHERE TRIM(uniqueid) = TRIM(pod.uniqueid)
        ) p1 ON TRUE

        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_tmp.lpb_dtl
            WHERE TRIM(uniqueid) = TRIM(pod.uniqueid)
        ) p2 ON TRUE

        LEFT JOIN LATERAL (
            SELECT SUM(qty) AS qty
            FROM sc_trx.lpb_dtl
            WHERE TRIM(uniqueid) = TRIM(pod.uniqueid)
        ) p3 ON TRUE

        WHERE COALESCE(TRIM(po.docno), '') != ''
          AND COALESCE(TRIM(pod.status), '') NOT IN ('C','D')
          AND (
                pod.qty - COALESCE(
                    NULLIF(
                        COALESCE(p1.qty, 0) + COALESCE(p2.qty, 0) + COALESCE(p3.qty, 0),
                        0
                    ),
                    COALESCE(pod.qtylpb, 0) + COALESCE(pod.qtyvoid, 0),
                    0
                )
              ) > 0
          AND TRIM(po.status) IN ('P','LPB')
          $param
    ");
    }

//    function q_po($param){
//        return $this->db->query("
//            SELECT DISTINCT
//                po.*,
//                trim(po.docno) as id
//            FROM sc_trx.po
//            INNER JOIN sc_trx.po_dtl ON po.docno = po_dtl.docno
//            WHERE coalesce(trim(po.docno),'') != ''
//                AND (po_dtl.qty - (coalesce(po_dtl.qtylpb, 0) + coalesce(po_dtl.qtyvoid, 0))) > 0
//                AND (trim(po.status) = 'P' or trim(po.status) = 'LPB')
//                $param
//        ");
//    }




    function q_banks($param){
        return $this->db->query("select * from sc_mst.banks where id is not null $param");
    }

    function q_lpb($param){
        return $this->db->query("
            SELECT DISTINCT 
                lpb.*, 
                trim(lpb.docno) as id 
            FROM sc_trx.lpb 
            INNER JOIN sc_trx.lpb_dtl ON lpb.docno = lpb_dtl.docno 
            WHERE coalesce(trim(lpb.docno),'') != '' 
                AND (lpb_dtl.qty - (coalesce(lpb_dtl.qtyretur, 0))) > 0
                AND (trim(lpb.status) = 'F')
                $param
        ");
    }

    function q_so($param){
        // return $this->db->query("select *, trim(docno) as id from sc_trx.salesorder where trim(status)='A' and coalesce(trim(docno),'')!='' $param ");
        return $this->db->query("
            SELECT DISTINCT 
                so.*, 
                trim(so.docno) as id 
            FROM sc_trx.salesorder so 
            INNER JOIN sc_trx.salesorder_dtl so_dtl ON so.docno = so_dtl.docno 
            WHERE coalesce(trim(so.docno),'') != '' 
            AND (so_dtl.qty - coalesce(so_dtl.qtypenjualan, 0)) > 0                
            AND (trim(so.status) = 'P')
                $param
        ");
    }

    function q_do($param){
        // return $this->db->query("select *, trim(docno) as id from sc_trx.deliveryorder where trim(status)='A' and coalesce(trim(docno),'')!='' $param ");
        return $this->db->query("
            SELECT DISTINCT 
                d.*, 
                trim(d.docno) as id 
            FROM sc_trx.deliveryorder d
            INNER JOIN sc_trx.deliveryorder_dtl do_dtl ON d.docno = do_dtl.docno 
            WHERE coalesce(trim(d.docno),'') != '' 
            AND (do_dtl.qty - coalesce(do_dtl.qtysj, 0)) > 0                
            AND (trim(d.status) = 'P' OR trim(d.status) = 'SJ') 
                $param
        ");
    }


    function q_sj($param){
        // return $this->db->query("select *, trim(docno) as id from sc_trx.suratjalan where trim(status)='A' and coalesce(trim(docno),'')!='' $param ");
        return $this->db->query("
            SELECT DISTINCT 
                sj.*, 
                trim(sj.docno) as id 
            FROM sc_trx.suratjalan sj 
            INNER JOIN sc_trx.suratjalan_dtl sj_dtl ON sj.docno = sj_dtl.docno 
            WHERE coalesce(trim(sj.docno),'') != '' 
            AND (sj_dtl.qty - coalesce(sj_dtl.qtypenjualan, 0)) > 0                
            AND (trim(sj.status) = 'P' OR trim(sj.status) = 'PJO' OR trim(sj.status) = 'F') 
                $param
        ");
    }
    function q_bom($param){
        // return $this->db->query("select *, trim(docno) as id from sc_trx.salesorder where trim(status)='A' and coalesce(trim(docno),'')!='' $param ");
        return $this->db->query("
            SELECT DISTINCT 
                bom.*, 
                trim(bom.docno) as id 
            FROM sc_trx.bom_mst bom              
            WHERE (trim(bom.status) = 'A')
                $param
        ");
    }

    function q_woe($param){
        // return $this->db->query("select *, trim(docno) as id from sc_trx.salesorder where trim(status)='A' and coalesce(trim(docno),'')!='' $param ");
        return $this->db->query("
            SELECT DISTINCT 
                woe.*, 
                trim(woe.docno) as id 
            FROM sc_trx.woe woe              
            WHERE (trim(woe.status) = 'F')
                $param
        ");
    }


    function q_wo($param){
        // return $this->db->query("select *, trim(docno) as id from sc_trx.salesorder where trim(status)='A' and coalesce(trim(docno),'')!='' $param ");
        return $this->db->query("
            SELECT DISTINCT 
                wo.*, 
                trim(wo.docno) as id 
            FROM sc_trx.workingorder_mst wo              
            WHERE (trim(wo.status) = 'F')
                $param
        ");
    }

    public function q_workingorder_bom($param)
    {
        return $this->db->query("
            SELECT DISTINCT
                bom.*,
                trim(bom.docno) as id
            FROM sc_trx.workingorder_bom_mst bom
            WHERE 1=1
            $param
        ");
    }

    public function q_workingorder_item($param)
    {
        return $this->db->query("
            SELECT *
            FROM (
                SELECT DISTINCT
                    TRIM(b.idbarang_jadi) AS id,
                    TRIM(b.idbarang_jadi) AS idbarang,
                    COALESCE(
                        NULLIF(TRIM(m.nmbarang), ''),
                        NULLIF(TRIM(b.nmbarang_jadi), ''),
                        TRIM(b.idbarang_jadi)
                    ) AS nmbarang,
                    COALESCE(
                        NULLIF(TRIM(m.unit), ''),
                        NULLIF(TRIM(b.buildunit), '')
                    ) AS unit,
                    b.buildfor AS qty,
                    b.*
                FROM sc_trx.workingorder_bom_mst b
                LEFT JOIN sc_mst.mbarang m
                       ON TRIM(m.idbarang) = TRIM(b.idbarang_jadi)
                WHERE COALESCE(TRIM(b.idbarang_jadi), '') <> ''
            ) x
            WHERE 1=1
            $param
        ");
    }

    function q_master_barang($param){
        return $this->db->query("select *, trim(idbarang) as id from sc_mst.mbarang where coalesce(trim(idbarang),'')!='' $param ");
    }


    function insertlogtrans($docno, $action, $modul, $menu, $uniqueid = null)
    {
        $this->session = \Config\Services::session();
        $fiky_encryption = new \App\Libraries\Fiky_encryption();
        $nama = trim($this->session->get('nama'));
        $ip = $fiky_encryption->getUserIP();
        $db = \Config\Database::connect();

        $db->query("
            SELECT sc_log.fn_log_transaction(
                ?,  -- docno
                ?,  -- uniqueid
                ?,  -- modul (kode module dari menuprg: I.P, I.S, dll)
                ?,  -- menu (kode menu dari menuprg: I.P.A.1, I.P.A.3, dll)
                ?,  -- action (1 huruf: I, U, C, A, dll)
                ?,  -- inputby
                ?,  -- ip
                ?   -- username
            )
        ", [$docno, $uniqueid, $modul, $menu, $action, $nama, $ip, $nama]);
    }


    public function m_barang_unit($param)
    {
        return $this->db->query("
        SELECT
            TRIM(idbarang)||TRIM(idunit)       AS id,
            TRIM(idbarang)                     AS idbarang,
            TRIM(idunit)                       AS idunit,
            TRIM(idunit)                       AS unit_default,   -- 🔥 alias
            TRIM(idunit_tax)                   AS idunit_tax,
            basic_value,
            conv_value,
            inputdate,
            TRIM(inputby)                      AS inputby,
            TRIM(cdefault)                     AS cdefault,
            TRIM(chold)                        AS chold
        FROM sc_mst.mbarang_unit
        WHERE idbarang IS NOT NULL
        $param
    ");
    }
}
