<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class M_Balance extends Model
{

    var $t_balance_view = "(select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,coalesce(b.chold,'NO') AS chold,
c.nmlocation,d.nmarea,f.idgroup,f.nmgroup,trim(a.idbarang)||trim(a.batch) as idspec from sc_mst.stkgdw a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea
left outer join sc_mst.mgroup f on b.idgroup=f.idgroup and f.grouptype='BRG'
) as x";
    var $t_balance_view_column = array('idbarang','nmbarang','batch','unit','idlocation','idarea','nmlocation','nmarea','idspec');
    var $t_balance_view_order = array("nmbarang" => 'asc'); // default order
    private function _get_query_t_balance()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));

        $builder = $this->db->table($this->t_balance_view);
        $i = 0;

        $builder->where("chold != 'YES'");
        $builder->where("idlocation = '$loccode'");
        $builder->where("sisa > 0");
        //jika post kosong maka search table di kosongkan
        if(! $_POST['searchfilter']) {
            $builder->where("idbarang = '1'");
        }

        foreach ($this->t_balance_view_column as $item)
        {
            if($_POST['searchfilter']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['searchfilter']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['searchfilter']));
                }

                if(count($this->t_balance_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_balance_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_balance_view_order))
        {
            $order = $this->t_balance_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_balance_view(){
        $builder = $this->_get_query_t_balance();
        ////$this->_get_query_t_balance();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_balance_view_count_filtered()
    {
        $builder = $this->_get_query_t_balance();
        ////$this->_get_query_t_balance();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_balance_view_count_all()
    {
        $builder = $this->_get_query_t_balance();
        return $builder->countAllResults();
    }
    public function get_t_balance_view_by_id($id)
    {
        $builder = $this->_get_query_t_balance();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    function cek_user($nama){
        return $this->db->query("select * from sc_mst.user where username='$nama'");
    }

    function getUser($param){
        $query = $this->db->query("select a.*,b.rolename from sc_mst.user a
        left outer join sc_mst.role b on a.roleid=b.roleid
        where username is not null $param ");
        return $query;
    }

    function q_stkgdw($param){
        return $this->db->query("select * from (select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,
c.nmlocation,d.nmarea from sc_mst.stkgdw a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea) as x
where idbarang is not null $param
");
    }

    function q_stkgdw_batch_selecting($param){
        return $this->db->query("SELECT 
    TRIM(idurut::text)        AS id,
    TRIM(idurut::text)        AS idurut,
    TRIM(idbarang)            AS idbarang,
    TRIM(batch)               AS batch,
    produksi_date             AS produksi_date,
    expired_date              AS expired_date,
    TRIM(status)              AS status,
    created_at                AS created_at,
    TRIM(created_by)          AS created_by
FROM sc_mst.batch where idbarang is not null $param;
");
//
//        return $this->db->query("select trim(batch) as id,trim(idlocation) as idlocation, trim(batch) as batch,trim(idbarang) as idbarang from sc_mst.stkgdw
//where idbarang is not null $param
//group by idlocation ,batch,idbarang
//");
    }

    function q_openingstock_tmp_param($param){
        return $this->db->query("select * from (select a.*,to_char(a.inputdate,'dd-mm-yyyy hh24:mi:ss') as inputdate1,
case when b.nmbarang is null then 'UNIDENTIFIED'
else b.nmbarang end as nmbarang_asal,
case when c.nmlocation is null then 'UNIDENTIFIED'
else c.nmlocation end as nmlocation,
case when d.nmarea is null then 'UNIDENTIFIED'
else d.nmarea end as nmarea
 from sc_tmp.import_opening_stock a 
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
 left outer join sc_mst.marea d on a.idarea=d.idarea
) as x where idbarang is not null $param");
    }

    /* UNIT ITEM */

    var $t_unit_view = "sc_mst.unit";
    var $t_unit_view_column = array('idunit','parentunit','ctype','chold','description');
    var $t_unit_view_order = array("idunit" => 'asc'); // default order
    private function _get_query_t_unit()
    {
        $builder = $this->db->table($this->t_unit_view);
        $i = 0;

        foreach ($this->t_unit_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_unit_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_unit_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_unit_view_order))
        {
            $order = $this->t_unit_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_unit_view(){
        $builder = $this->_get_query_t_unit();
        ////$this->_get_query_t_unit();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_unit_view_count_filtered()
    {
        $builder = $this->_get_query_t_unit();
        ////$this->_get_query_t_unit();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_unit_view_count_all()
    {
        $builder = $this->_get_query_t_unit();
        return $builder->countAllResults();
    }
    public function get_t_unit_view_by_id($id)
    {
        $builder = $this->_get_query_t_unit();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    function q_unit_param($param){
        return $this->db->query("select * from (select *,to_char(inputdate,'dd-mm-yyyy hh24:mi:ss') as inputdate1
from sc_mst.unit ) as x where id is not null $param");
    }

    function q_autoinsert_unit(){
        return $this->db->query("insert into sc_mst.unit
(idunit,parentunit,ctype,conversion_value,chold,inputby,inputdate)
(select unit as idunit,0 as parentunit,'UNIT' as ctype,0,'NO','SYSTEM' as inputby,to_char(now(),'yyyy-mm-dd HH24:mi:ss')::timestamp 
from sc_mst.mbarang where unit not in (select idunit from sc_mst.unit where ctype='UNIT')
group by idunit);");
    }

    /**
     * Query master barang.
     *
     * @param string $param  kondisi where/order by (tanpa limit)
     * @param int    $limit  jumlah baris maksimal (0 = tanpa limit / semua baris)
     * @param int    $offset baris yang dilewati (dipakai bila $limit > 0)
     */
    function q_item_param($param, $limit = 0, $offset = 0){
        $sql = "select * from (select trim(a.idbarang) as id,a.idbarang, a.nmbarang, a.idgroup, a.idsubgroup, a.idtype, a.grade, a.lsize, a.deflocation, a.defarea, a.description, a.unit, a.subunit, a.subunitenable, a.lastprice, a.onhand, a.allocated, a.uninvoiced, a.tmpalloca, a.lastrxdate, a.lastrxdoc, a.idbarcode, a.sku, a.expdate, a.batch, a.mfgdate, a.maks_daystock, a.chold, a.inputby, a.inputdate, a.status,
 to_char(a.inputdate,'dd-mm-yyyy hh24:mi:ss') as inputdate1,to_char(a.expdate,'dd-mm-yyyy hh24:mi:ss') as expdate1,
 c.nmlocation,d.nmarea,b.nmgroup,to_char(a.mfgdate,'dd-mm-yyyy hh24:mi:ss') as mfgdate1
 from sc_mst.mbarang a 
 left outer join sc_mst.mgroup b on a.idgroup=b.idgroup
 left outer join sc_mst.mlocation c on a.deflocation=c.idlocation
 left outer join sc_mst.marea d on a.defarea=d.idarea
) as x where id is not null $param";

        // Batasi hasil hanya bila diminta (untuk select2/typeahead agar tidak menarik semua baris).
        $limit = intval($limit);
        if ($limit > 0) {
            $sql .= " limit " . $limit;
            $offset = intval($offset);
            if ($offset > 0) {
                $sql .= " offset " . $offset;
            }
        }

        return $this->db->query($sql);
    }


    function q_item_std_cost_param($param, $docdate){

        // =========================
        // NORMALISASI FORMAT TANGGAL
        // =========================
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $docdate)) {
            $dt = \DateTime::createFromFormat('d-m-Y', $docdate);
            if ($dt === false) {
                throw new \Exception('Format docdate tidak valid: ' . $docdate);
            }
            $docdate = $dt->format('Y-m-d');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $docdate)) {
            throw new \Exception('Format docdate tidak valid: ' . $docdate);
        }

        // =========================
        // QUERY
        // =========================
        $query = "
        SELECT 
            trim(a.idbarang) as id,
            a.idbarang,
            a.nmbarang,
            a.idgroup,
            a.idsubgroup,
            a.idtype,
            a.grade,
            a.lsize,
            a.deflocation,
            a.defarea,
            a.description,
            a.unit,
            a.subunit,
            a.subunitenable,
            a.lastprice,
            a.onhand,
            a.allocated,
            a.uninvoiced,
            a.tmpalloca,
            a.lastrxdate,
            a.lastrxdoc,
            a.idbarcode,
            a.sku,
            a.expdate,
            a.batch,
            a.mfgdate,
            a.maks_daystock,
            a.chold,
            a.inputby,
            a.inputdate,
            a.status,
            to_char(a.inputdate,'dd-mm-yyyy hh24:mi:ss') as inputdate1,
            to_char(a.expdate,'dd-mm-yyyy hh24:mi:ss') as expdate1,
            c.nmlocation,
            d.nmarea,
            b.nmgroup,
            to_char(a.mfgdate,'dd-mm-yyyy hh24:mi:ss') as mfgdate1,
            
            -- =========================
            -- AMBIL DATA STD COST
            -- Prioritas:
            --   1. Kalau idgroup = 'JSA' → dari biaya_standart_dtl (bs)
            --   2. Selain itu            → dari standart_cost_dtl (s)
            -- =========================
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.docno ELSE s.docno END, ''
            ) as docno,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.doctype ELSE s.doctype END, ''
            ) as doctype,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.cabang ELSE s.cabang END, ''
            ) as cabang,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.pemohon ELSE s.pemohon END, ''
            ) as pemohon,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' 
                     THEN to_char(bs.docdate, 'yyyy-mm-dd') 
                     ELSE to_char(s.docdate, 'yyyy-mm-dd') 
                END, ''
            ) as docdate_std,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' 
                     THEN to_char(bs.activedate, 'yyyy-mm-dd') 
                     ELSE to_char(s.activedate, 'yyyy-mm-dd') 
                END, ''
            ) as activedate,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.actualcost ELSE s.actualcost END,
                a.actualcost
            ) as actualcost,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.newcost ELSE s.newcost END,
                a.lastcost
            ) as lastcost,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.newcost ELSE s.newcost END,
                0
            ) as newcost,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.currcode ELSE s.currcode END, ''
            ) as currcode,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.status ELSE s.status END, ''
            ) as status_std,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.inputby ELSE s.inputby END, ''
            ) as inputby_std,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' 
                     THEN to_char(bs.inputdate, 'yyyy-mm-dd hh24:mi:ss') 
                     ELSE to_char(s.inputdate, 'yyyy-mm-dd hh24:mi:ss') 
                END, ''
            ) as inputdate_std,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.updateby ELSE s.updateby END, ''
            ) as updateby_std,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' 
                     THEN to_char(bs.updatedate, 'yyyy-mm-dd hh24:mi:ss') 
                     ELSE to_char(s.updatedate, 'yyyy-mm-dd hh24:mi:ss') 
                END, ''
            ) as updatedate_std,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.docnotmp ELSE s.docnotmp END, ''
            ) as docnotmp,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.idurut ELSE s.idurut END,
                0
            ) as idurut,
            COALESCE(
                CASE WHEN a.idgroup = 'JSA' THEN bs.uniqueid ELSE s.uniqueid END, ''
            ) as uniqueid
            
        FROM sc_mst.mbarang a 
        LEFT OUTER JOIN sc_mst.mgroup b ON a.idgroup = b.idgroup
        LEFT OUTER JOIN sc_mst.mlocation c ON a.deflocation = c.idlocation
        LEFT OUTER JOIN sc_mst.marea d ON a.defarea = d.idarea
        
        -- =========================
        -- JOIN KE standart_cost_dtl (untuk NON-JSA)
        -- =========================
        LEFT JOIN (
            SELECT 
                s.*,
                ROW_NUMBER() OVER (
                    PARTITION BY s.idbarang 
                    ORDER BY 
                        s.activedate DESC,
                        s.inputdate DESC,
                        s.uniqueid DESC
                ) as rn
            FROM sc_mst.standart_cost_dtl s
            WHERE s.activedate <= TO_DATE('$docdate', 'YYYY-MM-DD')
                AND s.status = 'F'
        ) s ON a.idbarang = s.idbarang AND s.rn = 1
        
        -- =========================
        -- JOIN KE biaya_standart_dtl (untuk JSA)
        -- =========================
        LEFT JOIN (
            SELECT 
                bs.*,
                ROW_NUMBER() OVER (
                    PARTITION BY bs.idbarang 
                    ORDER BY 
                        bs.activedate DESC,
                        bs.inputdate DESC,
                        bs.uniqueid DESC
                ) as rn
            FROM sc_mst.biaya_standart_dtl bs
            WHERE bs.activedate <= TO_DATE('$docdate', 'YYYY-MM-DD')
                AND bs.status = 'F'
        ) bs ON a.idbarang = bs.idbarang AND bs.rn = 1 AND a.idgroup = 'JSA'
        
        WHERE a.idbarang IS NOT NULL 
            AND a.status = 'F'
            $param
    ";

        return $this->db->query($query);
    }

    public function q_item_bom_param($param,$docdate,$wono)
    {
        // =========================
        // NORMALISASI FORMAT TANGGAL
        // =========================
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $docdate)) {
            $dt = \DateTime::createFromFormat('d-m-Y', $docdate);
            if ($dt === false) {
                throw new \Exception('Format docdate tidak valid: ' . $docdate);
            }
            $docdate = $dt->format('Y-m-d');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $docdate)) {
            throw new \Exception('Format docdate tidak valid: ' . $docdate);
        }

        $query="
        SELECT
            trim(a.idbarang) as id,
            a.idbarang,
            a.nmbarang,
            a.unit,
            a.idgroup,
            a.idsubgroup,
            a.idtype,
            a.grade,
            a.lsize,
            a.description,
            COALESCE(s.newcost,0) as newcost,
            b.qty
        FROM sc_mst.mbarang a
        INNER JOIN sc_trx.workingorder_bom_dtl b
        ON trim(a.idbarang)=trim(b.idbarang)
        LEFT JOIN (

            SELECT
                x.*,
                ROW_NUMBER() OVER(
                    PARTITION BY x.idbarang
                    ORDER BY x.activedate DESC
                ) rn
            FROM sc_mst.standart_cost_dtl x
            WHERE x.status='F'
            AND x.activedate<=TO_DATE('$docdate','YYYY-MM-DD')

        )s
        ON a.idbarang=s.idbarang
        AND s.rn=1
        WHERE
        trim(b.docref)=trim('$wono')
        AND a.status='F'
        $param
        ORDER BY a.nmbarang

        ";
        return $this->db->query($query);
    }

    /**
     * Lookup item BOM untuk Penerimaan Barang Produksi (BP):
     * memakai BARANG JADI dari sc_trx.workingorder_bom_mst
     * (bukan komponen dari sc_trx.workingorder_bom_dtl).
     */
    public function q_item_barangjadi_param($param,$docdate,$wono)
    {
        // =========================
        // NORMALISASI FORMAT TANGGAL
        // =========================
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $docdate)) {
            $dt = \DateTime::createFromFormat('d-m-Y', $docdate);
            if ($dt === false) {
                throw new \Exception('Format docdate tidak valid: ' . $docdate);
            }
            $docdate = $dt->format('Y-m-d');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $docdate)) {
            throw new \Exception('Format docdate tidak valid: ' . $docdate);
        }

        $query="
        SELECT
            trim(a.idbarang) as id,
            a.idbarang,
            a.nmbarang,
            a.unit,
            a.idgroup,
            a.idsubgroup,
            a.idtype,
            a.grade,
            a.lsize,
            a.description,
            COALESCE(s.newcost,0) as newcost,
            b.buildfor as qty
        FROM sc_trx.workingorder_bom_mst b
        INNER JOIN sc_mst.mbarang a
        ON trim(a.idbarang)=trim(b.idbarang_jadi)
        LEFT JOIN (

            SELECT
                x.*,
                ROW_NUMBER() OVER(
                    PARTITION BY x.idbarang
                    ORDER BY x.activedate DESC
                ) rn
            FROM sc_mst.standart_cost_dtl x
            WHERE x.status='F'
            AND x.activedate<=TO_DATE('$docdate','YYYY-MM-DD')

        )s
        ON a.idbarang=s.idbarang
        AND s.rn=1
        WHERE
        trim(b.docref)=trim('$wono')
        AND a.status='F'
        $param
        ORDER BY a.nmbarang

        ";
        return $this->db->query($query);
    }

    var $t_balance_moving_view = "(select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,
c.nmlocation,d.nmarea,e.nmgroup,trim(a.idbarang)||trim(a.batch) as idspec from sc_mst.stkgdw a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea
left outer join sc_mst.mgroup e on b.idgroup=e.idgroup
) as x";
    var $t_balance_moving_view_column = array('idbarang','nmbarang','batch','unit','idlocation','idarea','nmlocation','nmarea','idspec');
    var $t_balance_moving_view_order = array("nmbarang" => 'asc'); // default order
    private function _get_query_t_balance_moving()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));

        $builder = $this->db->table($this->t_balance_moving_view);
        $i = 0;

        $builder->where("idlocation = '$loccode'");
        $builder->where("sisa > 0");


        //jika post kosong maka search table di kosongkan
//        if($_POST['idbarang']) {
//            $builder->where("idbarang = '" . $_POST['idbarang'] . "'");
//        } else if ($_POST['idposition']) {
//            $builder->where("idarea = '".$_POST['idposition']."'");
//        } else {
//            $builder->where("idbarang = '1'");
//        }
        //jika post kosong maka search table di kosongkan
        if(! $_POST['searchfilter']) {
            $builder->where("idbarang = '1'");
        }

        foreach ($this->t_balance_moving_view_column as $item)
        {
            if($_POST['searchfilter']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['searchfilter']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['searchfilter']));
                }

                if(count($this->t_balance_moving_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_balance_moving_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_balance_moving_view_order))
        {
            $order = $this->t_balance_moving_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_balance_moving_view(){
        $builder = $this->_get_query_t_balance_moving();
        ////$this->_get_query_t_balance_moving();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_balance_moving_view_count_filtered()
    {
        $builder = $this->_get_query_t_balance_moving();
        ////$this->_get_query_t_balance_moving();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_balance_moving_view_count_all()
    {
        $builder = $this->_get_query_t_balance_moving();
        return $builder->countAllResults();
    }
    public function get_t_balance_moving_view_by_id($id)
    {
        $builder = $this->_get_query_t_balance_moving();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    function q_balance_moving($param){
        return $this->db->query("select * from (select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,
c.nmlocation,d.nmarea from sc_mst.stkgdw a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea) as x where id is not null $param");

    }

    function q_item_move($param){
        return $this->db->query("select * from (
select a.*,b1.nmlocation,b2.nmarea,b3.nmbarang,c1.nmlocation as nmlocationmove,c2.nmarea as nmareamove from sc_trx.item_move a
left outer join sc_mst.mlocation b1 on a.idlocation=b1.idlocation
left outer join sc_mst.marea b2 on a.idarea=b2.idarea
left outer join sc_mst.mbarang b3 on a.idbarang=b3.idbarang
left outer join sc_mst.mlocation c1 on a.idlocationmove=c1.idlocation
left outer join sc_mst.marea c2 on a.idareamove=c2.idarea) as x
where id is not null $param");
    }

    /* Balance Moving Item */
    var $t_item_move_view = "(
select a.*,b1.nmlocation,b2.nmarea,b3.nmbarang,c1.nmlocation as nmlocationmove,c2.nmarea as nmareamove,z.uraian as nmstatus from sc_trx.item_move a
left outer join sc_mst.mlocation b1 on a.idlocation=b1.idlocation
left outer join sc_mst.marea b2 on a.idarea=b2.idarea
left outer join sc_mst.mbarang b3 on a.idbarang=b3.idbarang
left outer join sc_mst.mlocation c1 on a.idlocationmove=c1.idlocation
left outer join sc_mst.marea c2 on a.idareamove=c2.idarea
left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.3') as x";
    var $t_item_move_view_column = array('docno','idbarang','nmbarang','unit','idlocation','idarea','nmlocation','nmarea','nmlocationmove','nmareamove','nmstatus');
    var $t_item_move_view_order = array("docno" => 'desc'); // default order
    private function _get_query_t_item_move()
    {
        $this->request = \Config\Services::request();
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));

        $builder = $this->db->table($this->t_item_move_view);
        $i = 0;

        $builder->where("idlocation = '$loccode'");
        /* OPEN ALL STATUS */
        if($this->request->getPost('status_filter')) {
            $ket = trim($this->request->getPost('status_filter'));
            if ($ket === 'P') {
                $builder->where("status in ('A')");
            } else if ($ket === 'C') {
                $builder->where("status in ('C')");
            } else {
                $builder->where("status ='$ket'");
            }

        }

        if($this->request->getPost('idbarang')) {
            $ket1 = trim($this->request->getPost('idbarang'));
            $builder->where("idbarang ='$ket1'");
        }

        if($this->request->getPost('tglrange')) {
            $tgl=explode(' - ',$this->request->getPost('tglrange'));
            $tgl1= date('Y-m-d',strtotime($tgl[0]));
            $tgl2= date('Y-m-d',strtotime($tgl[1]));
            $builder->where("to_char(lasttrxdate,'yyyy-mm-dd') BETWEEN '$tgl1' AND '$tgl2'");
        } else {
            $datey = date('Y-m-d');
            $tgl1= date('Y-m-d',strtotime($datey . "-120 days"));
            $tgl2= date('Y-m-d',strtotime($datey . "+30 days"));
            $builder->where("to_char(lasttrxdate,'yyyy-mm-dd') BETWEEN '$tgl1' AND '$tgl2'");
        }

        foreach ($this->t_item_move_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_item_move_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_item_move_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_item_move_view_order))
        {
            $order = $this->t_item_move_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_item_move_view(){
        $builder = $this->_get_query_t_item_move();
        ////$this->_get_query_t_balance();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_item_move_view_count_filtered()
    {
        $builder = $this->_get_query_t_item_move();
        ////$this->_get_query_t_balance();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_item_move_view_count_all()
    {
        $builder = $this->_get_query_t_item_move();
        return $builder->countAllResults();
    }
    public function get_t_item_move_view_by_id($id)
    {
        $builder = $this->_get_query_t_item_move();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    // INPUT TRANSFER TRANSACTIONAL
    function q_tmp_item_transfers_mst($param){
        return $this->db->query("select * from (select a.*,to_char(a.docdate,'dd-mm-yyyy') as docdate1,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d2.nmarea as nmareato,z.uraian as nmstatus  from sc_tmp.item_transfers_mst a
left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x where docno is not null $param order by docno desc");
    }

    function q_tmp_item_transfers_dtl($param){
        return $this->db->query("select * from (select a.*,b.nmbarang,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d1.nmarea as nmareafrom , d2.nmarea as nmareato,to_char(a.lasttrxdate,'dd-mm-yyyy') as lasttrxdate1,z.uraian as nmstatus,round(coalesce(e.onhand,0)-(coalesce(e.allocated,0)+coalesce(e.tmpalloca,0)),2) as sisa from sc_tmp.item_transfers_dtl a
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
 left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
 left outer join sc_mst.marea d1 on a.idarea=d1.idarea
 left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
 left outer join sc_mst.stkgdw e on a.idbarang=e.idbarang and a.idlocation=e.idlocation and a.idarea=e.idarea  and a.batch=e.batch
 left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x where docno is not null  $param order by id asc");
    }


    var $t_tmp_transfers_dtl_view = "(select a.*,b.nmbarang,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d1.nmarea as nmareafrom , d2.nmarea as nmareato,to_char(a.lasttrxdate,'dd-mm-yyyy') as lasttrxdate1,z.uraian as nmstatus,round(coalesce(e.onhand,0)-(coalesce(e.allocated,0)+coalesce(e.tmpalloca,0)),2) as sisa from sc_tmp.item_transfers_dtl a
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
 left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
 left outer join sc_mst.marea d1 on a.idarea=d1.idarea
 left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
 left outer join sc_mst.stkgdw e on a.idbarang=e.idbarang and a.idlocation=e.idlocation and a.idarea=e.idarea and a.batch=e.batch
 left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x";
    var $t_tmp_transfers_dtl_view_column = array('idbarang','nmbarang','unit','idlocation','nmlocationfrom');
    var $t_tmp_transfers_dtl_view_order = array("id" => 'asc'); // default order
    private function _get_query_t_tmp_transfers_dtl()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_tmp_transfers_dtl_view);
        $i = 0;

        $builder->where("docno = '$nama'");

        foreach ($this->t_tmp_transfers_dtl_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_tmp_transfers_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_tmp_transfers_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_tmp_transfers_dtl_view_order))
        {
            $order = $this->t_tmp_transfers_dtl_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_tmp_transfers_dtl_view(){
        $builder = $this->_get_query_t_tmp_transfers_dtl();
        ////$this->_get_query_t_balance_moving();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_tmp_transfers_dtl_view_count_filtered()
    {
        $builder = $this->_get_query_t_tmp_transfers_dtl();
        ////$this->_get_query_t_balance_moving();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_tmp_transfers_dtl_view_count_all()
    {
        $builder = $this->_get_query_t_tmp_transfers_dtl();
        return $builder->countAllResults();
    }
    public function get_t_tmp_transfers_dtl_view_by_id($id)
    {
        $builder = $this->_get_query_t_tmp_transfers_dtl();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* BALANCE TRANSACTIONAL */
    var $t_trx_transfers_dtl_view = "(select a.*,b.nmbarang,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d1.nmarea as nmareafrom , d2.nmarea as nmareato,to_char(a.lasttrxdate,'dd-mm-yyyy') as lasttrxdate1,z.uraian as nmstatus,round(coalesce(e.onhand,0)-(coalesce(e.allocated,0)+coalesce(e.tmpalloca,0)),2) as sisa from sc_trx.item_transfers_dtl a
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
 left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
 left outer join sc_mst.marea d1 on a.idarea=d1.idarea
 left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
 left outer join sc_mst.stkgdw e on a.idbarang=e.idbarang and a.idlocation=e.idlocation and a.idarea=e.idarea  and a.batch=e.batch
 left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x";
    var $t_trx_transfers_dtl_view_column = array('docno','idbarang','nmbarang','unit','idlocation','nmlocationfrom');
    var $t_trx_transfers_dtl_view_order = array("inputdate" => 'desc'); // default order
    private function _get_query_t_trx_transfers_dtl()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_trx_transfers_dtl_view);
        $i = 0;



        foreach ($this->t_trx_transfers_dtl_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_trx_transfers_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_trx_transfers_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_trx_transfers_dtl_view_order))
        {
            $order = $this->t_trx_transfers_dtl_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_trx_transfers_dtl_view(){
        $builder = $this->_get_query_t_trx_transfers_dtl();
        ////$this->_get_query_t_balance_moving();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_trx_transfers_dtl_view_count_filtered()
    {
        $builder = $this->_get_query_t_trx_transfers_dtl();
        ////$this->_get_query_t_balance_moving();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_trx_transfers_dtl_view_count_all()
    {
        $builder = $this->_get_query_t_trx_transfers_dtl();
        return $builder->countAllResults();
    }
    public function get_t_trx_transfers_dtl_view_by_id($id)
    {
        $builder = $this->_get_query_t_trx_transfers_dtl();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }




    var $t_trx_transfers_mst_view = "(select a.*,to_char(a.docdate,'dd-mm-yyyy') as docdate1,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d2.nmarea as nmareato,z.uraian as nmstatus  from sc_trx.item_transfers_mst a
left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x";
    var $t_trx_transfers_mst_view_column = array('docno','docdate1','docref','nmlocationfrom','nmlocationto','inputby');
    var $t_trx_transfers_mst_view_order = array("docno" => 'desc'); // default order
    private function _get_query_t_trx_transfers_mst()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_trx_transfers_mst_view);
        $i = 0;

        //diblockir per warehouse seharusnya
        //$builder->where("docno = '$nama'");

        foreach ($this->t_trx_transfers_mst_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_trx_transfers_mst_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_trx_transfers_mst_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_trx_transfers_mst_view_order))
        {
            $order = $this->t_trx_transfers_mst_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_trx_transfers_mst_view(){
        $builder = $this->_get_query_t_trx_transfers_mst();
        ////$this->_get_query_t_balance_moving();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_trx_transfers_mst_view_count_filtered()
    {
        $builder = $this->_get_query_t_trx_transfers_mst();
        ////$this->_get_query_t_balance_moving();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_trx_transfers_mst_view_count_all()
    {
        $builder = $this->_get_query_t_trx_transfers_mst();
        return $builder->countAllResults();
    }
    public function get_t_trx_transfers_mst_view_by_id($id)
    {
        $builder = $this->_get_query_t_trx_transfers_mst();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    function q_trx_item_transfers_mst($param){
        return $this->db->query("select * from (select a.*,to_char(a.docdate,'dd-mm-yyyy') as docdate1,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d2.nmarea as nmareato,z.uraian as nmstatus  from sc_trx.item_transfers_mst a
left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x where docno is not null $param order by docno desc");
    }

    function q_trx_item_transfers_dtl($param){
        return $this->db->query("select * from (select a.*,b.nmbarang,c1.nmlocation as nmlocationfrom,c2.nmlocation as nmlocationto,d1.nmarea as nmareafrom , d2.nmarea as nmareato,to_char(a.lasttrxdate,'dd-mm-yyyy') as lasttrxdate1,z.uraian as nmstatus,round(coalesce(e.onhand,0)-(coalesce(e.allocated,0)+coalesce(e.tmpalloca,0)),2) as sisa from sc_trx.item_transfers_dtl a
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
 left outer join sc_mst.mlocation c2 on a.idlocationtrans=c2.idlocation
 left outer join sc_mst.marea d1 on a.idarea=d1.idarea
 left outer join sc_mst.marea d2 on a.idareatrans=d2.idarea
 left outer join sc_mst.stkgdw e on a.idbarang=e.idbarang and a.idlocation=e.idlocation and a.idarea=e.idarea and a.batch=e.batch
 left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.6') as x where docno is not null  $param order by id asc");
    }

    // AJUSTMENT QUERY
    function q_tmp_item_ajustment_mst($param){
        return $this->db->query("select * from (select a.*,to_char(a.docdate,'dd-mm-yyyy') as docdate1,c1.nmlocation as nmlocationfrom,z.uraian as nmstatus  from sc_tmp.item_ajustment_mst a
left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.4') as x where docno is not null $param order by docno desc");
    }

    function q_tmp_item_ajustment_dtl($param){
        return $this->db->query("select * from (select a.*,b.nmbarang,c1.nmlocation as nmlocationfrom,d1.nmarea as nmareafrom , to_char(a.lasttrxdate,'dd-mm-yyyy') as lasttrxdate1,z.uraian as nmstatus,round(coalesce(e.onhand,0)-(coalesce(e.allocated,0)+coalesce(e.tmpalloca,0)),2) as sisa from sc_tmp.item_ajustment_dtl a
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
 left outer join sc_mst.marea d1 on a.idarea=d1.idarea
 left outer join sc_mst.stkgdw e on a.idbarang=e.idbarang and a.idlocation=e.idlocation and a.idarea=e.idarea  and a.batch=e.batch
 left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.4') as x where docno is not null  $param order by id asc");
    }

    var $t_tmp_ajustment_dtl_view = "(select a.*,b.nmbarang,c1.nmlocation as nmlocationfrom,d1.nmarea as nmareafrom , to_char(a.lasttrxdate,'dd-mm-yyyy') as lasttrxdate1,z.uraian as nmstatus,round(coalesce(e.onhand,0)-(coalesce(e.allocated,0)+coalesce(e.tmpalloca,0)),2) as sisa from sc_tmp.item_ajustment_dtl a
 left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
 left outer join sc_mst.mlocation c1 on a.idlocation=c1.idlocation
 left outer join sc_mst.marea d1 on a.idarea=d1.idarea
 left outer join sc_mst.stkgdw e on a.idbarang=e.idbarang and a.idlocation=e.idlocation and a.idarea=e.idarea and a.batch=e.batch
 left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.4') as x";
    var $t_tmp_ajustment_dtl_view_column = array('idbarang','nmbarang','unit','idlocation','nmlocationfrom');
    var $t_tmp_ajustment_dtl_view_order = array("id" => 'asc'); // default order
    private function _get_query_t_tmp_ajustment_dtl()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_tmp_ajustment_dtl_view);
        $i = 0;

        $builder->where("docno = '$nama'");

        foreach ($this->t_tmp_ajustment_dtl_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_tmp_ajustment_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_tmp_ajustment_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_tmp_ajustment_dtl_view_order))
        {
            $order = $this->t_tmp_ajustment_dtl_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_tmp_ajustment_dtl_view(){
        $builder = $this->_get_query_t_tmp_ajustment_dtl();
        ////$this->_get_query_t_balance_moving();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_tmp_ajustment_dtl_view_count_filtered()
    {
        $builder = $this->_get_query_t_tmp_ajustment_dtl();
        ////$this->_get_query_t_balance_moving();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_tmp_ajustment_dtl_view_count_all()
    {
        $builder = $this->_get_query_t_tmp_ajustment_dtl();
        return $builder->countAllResults();
    }
    public function get_t_tmp_ajustment_dtl_view_by_id($id)
    {
        $builder = $this->_get_query_t_tmp_ajustment_dtl();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* UNTUK BALANCE AJUSTMENT */
    var $t_balance_ajustment_view = "(select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,
c.nmlocation,d.nmarea,trim(a.idbarang)||trim(a.batch) as idspec from sc_mst.stkgdw a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea) as x";
    var $t_balance_ajustment_view_column = array('idbarang','nmbarang','unit','idlocation','idarea','nmlocation','nmarea','idspec');
    var $t_balance_ajustment_view_order = array("nmbarang" => 'asc'); // default order
    private function _get_query_t_balance_ajustment()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));

        $builder = $this->db->table($this->t_balance_ajustment_view);
        $i = 0;

        $builder->where("idlocation = '$loccode'");
        $builder->where("sisa > 0");


        //jika post kosong maka search table di kosongkan
        if($_POST['idbarang']) {
            $builder->where("idbarang = '" . $_POST['idbarang'] . "'");
        } else if ($_POST['idposition']) {
            $builder->where("idarea = '".$_POST['idposition']."'");
        } else {
            $builder->where("idbarang = '1'");
        }
        foreach ($this->t_balance_ajustment_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_balance_ajustment_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_balance_ajustment_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_balance_ajustment_view_order))
        {
            $order = $this->t_balance_ajustment_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_balance_ajustment_view(){
        $builder = $this->_get_query_t_balance_ajustment();
        ////$this->_get_query_t_balance_ajustment();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_balance_ajustment_view_count_filtered()
    {
        $builder = $this->_get_query_t_balance_ajustment();
        ////$this->_get_query_t_balance_ajustment();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_balance_ajustment_view_count_all()
    {
        $builder = $this->_get_query_t_balance_ajustment();
        return $builder->countAllResults();
    }
    public function get_t_balance_ajustment_view_by_id($id)
    {
        $builder = $this->_get_query_t_balance_ajustment();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    function q_t_v_allocation_map($param){
        return $this->db->query("select coalesce(trim(docno::text),'') as docno,
coalesce(trim(idlocation::text),'') as idlocation,
coalesce(trim(idbarang::text),'') as idbarang,
coalesce(trim(defarea::text),'') as defarea,
coalesce(trim(a1::text),'') as a1,
coalesce(trim(a2::text),'') as a2,
coalesce(trim(a3::text),'') as a3,
coalesce(trim(a4::text),'') as a4,
coalesce(trim(a5::text),'') as a5,
coalesce(trim(a6::text),'') as a6,
coalesce(trim(b1::text),'') as b1,
coalesce(trim(b2::text),'') as b2,
coalesce(trim(b3::text),'') as b3,
coalesce(trim(b4::text),'') as b4,
coalesce(trim(b5::text),'') as b5,
coalesce(trim(b6::text),'') as b6,
coalesce(trim(c1::text),'') as c1,
coalesce(trim(c2::text),'') as c2,
coalesce(trim(c3::text),'') as c3,
coalesce(trim(c4::text),'') as c4,
coalesce(trim(c5::text),'') as c5,
coalesce(trim(c6::text),'') as c6,
coalesce(trim(d1::text),'') as d1,
coalesce(trim(d2::text),'') as d2,
coalesce(trim(d3::text),'') as d3,
coalesce(trim(d4::text),'') as d4,
coalesce(trim(d5::text),'') as d5,
coalesce(trim(d6::text),'') as d6,
coalesce(trim(e1::text),'') as e1,
coalesce(trim(e2::text),'') as e2,
coalesce(trim(e3::text),'') as e3,
coalesce(trim(e4::text),'') as e4,
coalesce(trim(e5::text),'') as e5,
coalesce(trim(e6::text),'') as e6,
coalesce(trim(f1::text),'') as f1,
coalesce(trim(f2::text),'') as f2,
coalesce(trim(f3::text),'') as f3,
coalesce(trim(f4::text),'') as f4,
coalesce(trim(f5::text),'') as f5,
coalesce(trim(f6::text),'') as f6,
coalesce(trim(g1::text),'') as g1,
coalesce(trim(g2::text),'') as g2,
coalesce(trim(g3::text),'') as g3,
coalesce(trim(g4::text),'') as g4,
coalesce(trim(g5::text),'') as g5,
coalesce(trim(g6::text),'') as g6,
coalesce(trim(h1::text),'') as h1,
coalesce(trim(h2::text),'') as h2,
coalesce(trim(h3::text),'') as h3,
coalesce(trim(h4::text),'') as h4,
coalesce(trim(h5::text),'') as h5,
coalesce(trim(h6::text),'') as h6,
coalesce(trim(i1::text),'') as i1,
coalesce(trim(i2::text),'') as i2,
coalesce(trim(i3::text),'') as i3,
coalesce(trim(i4::text),'') as i4,
coalesce(trim(i5::text),'') as i5,
coalesce(trim(i6::text),'') as i6,
coalesce(trim(j1::text),'') as j1,
coalesce(trim(j2::text),'') as j2,
coalesce(trim(j3::text),'') as j3,
coalesce(trim(j4::text),'') as j4,
coalesce(trim(j5::text),'') as j5,
coalesce(trim(j6::text),'') as j6,
coalesce(trim(k1::text),'') as k1,
coalesce(trim(k2::text),'') as k2,
coalesce(trim(k3::text),'') as k3,
coalesce(trim(k4::text),'') as k4,
coalesce(trim(k5::text),'') as k5,
coalesce(trim(k6::text),'') as k6,
coalesce(trim(l1::text),'') as l1,
coalesce(trim(l2::text),'') as l2,
coalesce(trim(l3::text),'') as l3,
coalesce(trim(l4::text),'') as l4,
coalesce(trim(l5::text),'') as l5,
coalesce(trim(l6::text),'') as l6,
coalesce(trim(m1::text),'') as m1,
coalesce(trim(m2::text),'') as m2,
coalesce(trim(m3::text),'') as m3,
coalesce(trim(m4::text),'') as m4,
coalesce(trim(m5::text),'') as m5,
coalesce(trim(m6::text),'') as m6,
coalesce(trim(n1::text),'') as n1,
coalesce(trim(n2::text),'') as n2,
coalesce(trim(n3::text),'') as n3,
coalesce(trim(n4::text),'') as n4,
coalesce(trim(n5::text),'') as n5,
coalesce(trim(n6::text),'') as n6,
coalesce(trim(o1::text),'') as o1,
coalesce(trim(o2::text),'') as o2,
coalesce(trim(o3::text),'') as o3,
coalesce(trim(o4::text),'') as o4,
coalesce(trim(o5::text),'') as o5,
coalesce(trim(o6::text),'') as o6,
coalesce(trim(p1::text),'') as p1,
coalesce(trim(p2::text),'') as p2,
coalesce(trim(p3::text),'') as p3,
coalesce(trim(p4::text),'') as p4,
coalesce(trim(p5::text),'') as p5,
coalesce(trim(p6::text),'') as p6,
coalesce(trim(q1::text),'') as q1,
coalesce(trim(q2::text),'') as q2,
coalesce(trim(q3::text),'') as q3,
coalesce(trim(q4::text),'') as q4,
coalesce(trim(q5::text),'') as q5,
coalesce(trim(q6::text),'') as q6,
coalesce(trim(r1::text),'') as r1,
coalesce(trim(r2::text),'') as r2,
coalesce(trim(r3::text),'') as r3,
coalesce(trim(r4::text),'') as r4,
coalesce(trim(r5::text),'') as r5,
coalesce(trim(r6::text),'') as r6,
coalesce(trim(nonident::text),'') as nonident,
coalesce(trim(nonident_idarea::text),'') as nonident_idarea,
coalesce(trim(nonident_nmarea::text),'') as nonident_nmarea from sc_trx.t_v_allocation_map where docno is not null $param");
    }

    /* BALANCE FROM WINACC */
    function q_balance_winacc_tmp_param($param){
        return $this->db->query("select * from sc_tmp.item_balance_winacc where docno is not null $param");
    }

    /* BALANCE FROM WINACC */




    /* STOCK OPNAME */
    /* Balance Moving Item */
    var $t_item_stock_opname_view = "(select a.*,b1.nmlocation,b2.nmarea,b2.description as nmarea_posisi,b3.nmbarang,z.uraian as nmstatus,to_char(lasttrxdate,'dd-mm-yyyy') as lasttrxdate1  from sc_trx.item_stock_opname a
left outer join sc_mst.mlocation b1 on a.idlocation=b1.idlocation
left outer join sc_mst.marea b2 on a.idarea=b2.idarea
left outer join sc_mst.mbarang b3 on a.idbarang=b3.idbarang
left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.D.C.3') as x";
    var $t_item_stock_opname_view_column = array('docno','idbarang','nmbarang','unit','idlocation','idarea','nmlocation','nmarea','nmarea_posisi','nmstatus');
    var $t_item_stock_opname_view_order = array("docno" => 'desc'); // default order
    private function _get_query_t_item_stock_opname()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));

        $builder = $this->db->table($this->t_item_stock_opname_view);
        $i = 0;

        $builder->where("idlocation = '$loccode'");
        //jika post kosong maka search table di kosongkan
//        if(! $_POST['searchfilter']) {
//            $builder->where("idbarang = '1'");
//        }

        foreach ($this->t_item_stock_opname_view_column as $item)
        {
            if($_POST['search']['value']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_item_stock_opname_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_item_stock_opname_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_item_stock_opname_view_order))
        {
            $order = $this->t_item_stock_opname_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_item_stock_opname_view(){
        $builder = $this->_get_query_t_item_stock_opname();
        ////$this->_get_query_t_balance();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_item_stock_opname_view_count_filtered()
    {
        $builder = $this->_get_query_t_item_stock_opname();
        ////$this->_get_query_t_balance();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_item_stock_opname_view_count_all()
    {
        $builder = $this->_get_query_t_item_stock_opname();
        return $builder->countAllResults();
    }
    public function get_t_item_stock_opname_view_by_id($id)
    {
        $builder = $this->_get_query_t_item_stock_opname();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }



    var $t_balance_so_view = "(select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,
c.nmlocation,d.nmarea,e.nmgroup from sc_mst.stkgdw a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea
left outer join sc_mst.mgroup e on b.idgroup=e.idgroup
) as x";
    var $t_balance_so_view_column = array('idbarang','nmbarang','batch','unit','idlocation','idarea','nmlocation','nmarea');
    var $t_balance_so_view_order = array("nmbarang" => 'asc'); // default order
    private function _get_query_t_balance_so()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));

        $builder = $this->db->table($this->t_balance_so_view);
        $i = 0;

        $builder->where("idlocation = '$loccode'");
        //$builder->where("sisa > 0");


        //jika post kosong maka search table di kosongkan
//        if($_POST['idbarang']) {
//            $builder->where("idbarang = '" . $_POST['idbarang'] . "'");
//        } else if ($_POST['idposition']) {
//            $builder->where("idarea = '".$_POST['idposition']."'");
//        } else {
//            $builder->where("idbarang = '1'");
//        }
        //jika post kosong maka search table di kosongkan
        if(! $_POST['searchfilter']) {
            $builder->where("idbarang = '1'");
        }

//        if(! $_POST['dateOpname']) {
//            $builder->where("idbarang = '1'");
//        }

        foreach ($this->t_balance_so_view_column as $item)
        {
            if($_POST['searchfilter']) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['searchfilter']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($item) . " as varchar))", strtoupper($_POST['searchfilter']));
                }

                if(count($this->t_balance_so_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }

            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_balance_so_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_balance_so_view_order))
        {
            $order = $this->t_balance_so_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_balance_so_view(){
        $builder = $this->_get_query_t_balance_so();
        ////$this->_get_query_t_balance_moving();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_balance_so_view_count_filtered()
    {
        $builder = $this->_get_query_t_balance_so();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_balance_so_view_count_all()
    {
        $builder = $this->_get_query_t_balance_so();
        return $builder->countAllResults();
    }
    public function get_t_balance_so_view_by_id($id)
    {
        $builder = $this->_get_query_t_balance_so();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }

//    function q_balance_so($param){
//        return $this->db->query("select * from (select a.*,round(coalesce(a.onhand,0)-(coalesce(a.allocated,0)+coalesce(a.tmpalloca,0)),2) as sisa,b.nmbarang,
//c.nmlocation,d.nmarea from sc_mst.stkgdw a
//left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
//left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
//left outer join sc_mst.marea d on a.idarea=d.idarea) as x where id is not null $param");
//
//    }

    function q_balance_so($param,$paramdate){
        return $this->db->query("select * from (select a.*,round(coalesce(a.saldo,0),2) as sisa,b.nmbarang,
c.nmlocation,d.nmarea from (
select a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,a.docno,a.docref,max(qty_sld) as saldo  from sc_trx.stkblc a,
(select a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,a.docno,a.docref from sc_trx.stkblc a,
(select a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,a.docno,max(a.docref) as docref from sc_trx.stkblc a,
(select a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,max(a.docno) as docno from sc_trx.stkblc a,
(select a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,max(a.doctype) as doctype from sc_trx.stkblc a,
(select idlocation,idarea,batch,idbarang,max(trxdate) as trxdate from sc_trx.stkblc 
where idlocation is not null $param $paramdate
group by idlocation,idarea,batch,idbarang) as b
where a.idlocation=b.idlocation and a.idarea=b.idarea and a.batch=b.batch and a.idbarang=b.idbarang and a.trxdate=b.trxdate
group by  a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate) as b
where a.idlocation=b.idlocation and a.idarea=b.idarea and a.batch=b.batch and a.idbarang=b.idbarang and a.trxdate=b.trxdate and a.doctype=b.doctype
group by  a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype) as b
where a.idlocation=b.idlocation and a.idarea=b.idarea and a.batch=b.batch and a.idbarang=b.idbarang and a.trxdate=b.trxdate and a.doctype=b.doctype and a.docno=b.docno
group by  a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,a.docno) as b
where a.idlocation=b.idlocation and a.idarea=b.idarea and a.batch=b.batch and a.idbarang=b.idbarang and a.trxdate=b.trxdate and a.doctype=b.doctype and a.docno=b.docno and a.docref=b.docref
group by  a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,a.docno,a.docref) as b
where a.idlocation=b.idlocation and a.idarea=b.idarea and a.batch=b.batch and a.idbarang=b.idbarang and a.trxdate=b.trxdate and a.doctype=b.doctype and a.docno=b.docno and a.docref=b.docref
group by  a.idlocation,a.idarea,a.batch,a.idbarang,a.trxdate,a.doctype,a.docno,a.docref) as a
left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
left outer join sc_mst.mlocation c on a.idlocation=c.idlocation
left outer join sc_mst.marea d on a.idarea=d.idarea) as x where idbarang is not null ");

    }
    /* STOCK OPNAME */



    function q_stkblc_avgcost_selecting($param){
        return $this->db->query("SELECT *
FROM (
    SELECT  
        TRIM(a.idbarang)     AS idbarang,
        TRIM(b.nmbarang)     AS nmbarang,
        TRIM(b.idgroup)      AS idgroup,
        TRIM(b.grouptype)    AS grouptype,

        TRIM(a.idlocation)   AS idlocation,
        TRIM(l.nmlocation)   AS nmlocation,

        TRIM(a.batch)        AS batch,

        round(a.qty,2) as qty,
        round(a.total_value,2) as total_value,
        round(a.avg_cost,2) as avg_cost,
        'IDR' AS currcode,
        TRIM(b.unit)         AS unit,
        a.updated_at

    FROM sc_trx.stkblc_avgcost a

    LEFT JOIN sc_mst.mbarang b
        ON TRIM(b.idbarang) = TRIM(a.idbarang)

    LEFT JOIN sc_mst.mlocation l
        ON TRIM(l.idlocation) = TRIM(a.idlocation)
) x where idbarang is not null $param ;");
    }


    /**
     * Kondisi WHERE standar ledger stock.
     *
     * Aturan ini DISAMAKAN dengan laporan Analisa Mutasi Stock
     * (Report::buildQueryAnalisaMutasi):
     *   - status  = 'F'  (hanya transaksi final; draft TMP tidak masuk ledger)
     *   - type_in_out hanya 'IN' / 'OUT'
     *   - kunci dinormalisasi dengan TRIM
     *
     * Tujuannya supaya qty stock yang tampil di lookup barang / batch
     * selalu sama dengan saldo akhir pada laporan mutasi stock.
     */
    private function stockLedgerWhere($idlocation, $idbranch = '', $search = '', $idbarang = '')
    {
        $db = $this->db;

        $where  = " UPPER(TRIM(sb.status)) = 'F'";
        $where .= " AND UPPER(TRIM(sb.type_in_out)) IN ('IN','OUT')";
        $where .= " AND TRIM(COALESCE(NULLIF(TRIM(sb.warehouse), ''), sb.idlocation, '')) = "
                . $db->escape($idlocation);
        $where .= " AND TRIM(sb.idbarang) <> ''";

        if (!empty($idbranch)) {
            $where .= " AND TRIM(COALESCE(sb.idbranch, '')) = " . $db->escape($idbranch);
        }

        if (!empty($idbarang)) {
            /* filter tepat satu barang (dipakai saat memuat batch / mode edit) */
            $where .= " AND TRIM(sb.idbarang) = " . $db->escape($idbarang);
        } elseif (!empty($search)) {
            $s = $db->escape('%' . $search . '%');
            $where .= " AND (
                TRIM(sb.idbarang) ILIKE {$s}
                OR TRIM(COALESCE(sb.batch,'')) ILIKE {$s}
                OR TRIM(COALESCE(sb.lotno,'')) ILIKE {$s}
                OR TRIM(sb.idbarang) IN (
                    SELECT TRIM(mb.idbarang)
                    FROM sc_mst.mbarang mb
                    WHERE TRIM(COALESCE(mb.nmbarang,'')) ILIKE {$s}
                )
            )";
        }

        return $where;
    }

    /**
     * Ekspresi baris ledger (dipakai bersama oleh query stock & count).
     * Grouping sengaja HANYA per idbarang + unit + batch + lotno + idbranch +
     * idlocation (bin / idarea tidak dipakai) supaya saldo yang tampil adalah
     * total per batch di gudang tersebut — sama seperti laporan mutasi stock
     * yang juga tidak memecah per bin / area.
     */
    private function stockLedgerSelect($where)
    {
        return "
        SELECT
            TRIM(sb.idbarang) AS idbarang,
            TRIM(COALESCE(NULLIF(TRIM(sb.unit), ''), sb.idunit, '')) AS unit,
            TRIM(COALESCE(sb.batch, '')) AS batch,
            TRIM(COALESCE(sb.lotno, '')) AS lotno,
            TRIM(COALESCE(sb.idbranch, '')) AS idbranch,
            TRIM(COALESCE(NULLIF(TRIM(sb.warehouse), ''), sb.idlocation, '')) AS idlocation,
            SUM(COALESCE(sb.qty_in, 0)) - SUM(COALESCE(sb.qty_out, 0)) AS on_hand,
            MAX(sb.docdate) AS last_movement
        FROM sc_trx.stkblc sb
        WHERE {$where}
        GROUP BY 1, 2, 3, 4, 5, 6
        ";
    }

    /**
     * Stock on-hand per batch untuk gudang tertentu.
     * Sumber: sc_trx.stkblc (stock ledger).
     *
     * sisaonhand = saldo akhir ledger (SUM qty_in - SUM qty_out) → identik
     * dengan saldo akhir laporan Analisa Mutasi Stock.
     *
     * qty_reserved / qty_available hanya informasi tambahan (reservasi draft
     * TMP). Nilai ini TIDAK lagi mengurangi sisaonhand supaya qty stock yang
     * ditampilkan tidak "salah ambil qty" ketika ada draft berjalan.
     */
    public function q_stock_onhand_by_location(
        $idlocation, $idbranch = '', $search = '', $limit = 30, $offset = 0, $idbarang = ''
    )
    {
        $db = $this->db;

        $where  = $this->stockLedgerWhere($idlocation, $idbranch, $search, $idbarang);
        $ledger = $this->stockLedgerSelect($where);
        $limit  = max(1, (int) $limit);
        $offset = max(0, (int) $offset);

        $sql = "
        WITH ledger AS (
            {$ledger}
            HAVING SUM(COALESCE(sb.qty_in, 0)) - SUM(COALESCE(sb.qty_out, 0)) > 0
        ),
        reserved AS (
            SELECT
                TRIM(tmp.idlocation) AS idlocation,
                TRIM(tmp.idbarang)   AS idbarang,
                TRIM(COALESCE(tmp.batch, '')) AS batch,
                TRIM(COALESCE(tmp.lotno, '')) AS lotno,
                SUM(COALESCE(tmp.qty_reserved, 0)) AS qty_reserved
            FROM sc_tmp.v_all_tmp_reservation tmp
            GROUP BY 1, 2, 3, 4
        )
        SELECT
            l.idbarang || '|' || l.batch || '|' || l.lotno || '||' || l.idlocation AS id,
            l.idbarang,
            l.unit,
            l.batch,
            l.lotno,
            l.idbranch,
            l.idlocation,
            ''::text AS idarea,
            ''::text AS bin,
            l.on_hand,
            l.on_hand AS sisaonhand,
            COALESCE(r.qty_reserved, 0) AS qty_reserved,
            l.on_hand - COALESCE(r.qty_reserved, 0) AS qty_available,
            l.last_movement
        FROM ledger l
        LEFT JOIN reserved r
               ON r.idlocation = l.idlocation
              AND r.idbarang   = l.idbarang
              AND r.batch      = l.batch
              AND r.lotno      = l.lotno
        ORDER BY l.idbarang, l.batch, l.lotno
        LIMIT {$limit} OFFSET {$offset}
        ";

        $query = $db->query($sql);

        if ($query === false) {
            log_message('error',
                '[q_stock_onhand_by_location] SQL Error: ' . json_encode($db->error()));
            return [];
        }

        return $query->getResultArray();
    }

    /**
     * Count total untuk pagination
     * (grouping & filter DISAMAKAN dengan q_stock_onhand_by_location()).
     */
    public function q_stock_onhand_by_location_count(
        $idlocation, $idbranch = '', $search = '', $idbarang = ''
    )
    {
        $db = $this->db;

        $where  = $this->stockLedgerWhere($idlocation, $idbranch, $search, $idbarang);
        $ledger = $this->stockLedgerSelect($where);

        $sql = "
        SELECT COUNT(*) AS total FROM (
            {$ledger}
            HAVING SUM(COALESCE(sb.qty_in, 0)) - SUM(COALESCE(sb.qty_out, 0)) > 0
        ) x
        ";

        $query = $db->query($sql);
        if ($query === false) {
            log_message('error',
                '[q_stock_onhand_by_location_count] SQL Error: '
                . json_encode($db->error()));
            return 0;
        }

        $row = $query->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * SQL dasar saldo akhir ledger mutasi stock (sc_trx.stkblc).
     *
     * Basis perhitungan DISAMAKAN dengan laporan mutasi stock / kartu stock:
     *   - hanya transaksi final  : UPPER(TRIM(status)) = 'F'
     *   - hanya baris IN / OUT   : UPPER(TRIM(type_in_out)) IN ('IN','OUT')
     *   - key dinormalisasi      : TRIM / UPPER
     *   - saldo akhir            : SUM(qty_in) - SUM(qty_out)
     *
     * Catatan gudang: mutasi transfer antar gudang (journal TRFWHS) TETAP
     * dihitung karena mengubah saldo per gudang. Bila dijumlahkan seluruh
     * gudang, hasilnya sama dengan saldo akhir laporan Analisa Mutasi Stock
     * (laporan tersebut company-wide dan netral terhadap transfer).
     *
     * @param  string $idlocation   gudang (warehouse / idlocation)
     * @param  string $idbarang     filter tepat satu barang (opsional)
     * @param  string $search       pencarian kode / nama barang / batch
     * @param  string $groupBy      'item' = per barang, 'batch' = per barang+batch
     * @param  array  $idbarangList filter daftar barang (opsional)
     * @return string SQL (belum LIMIT)
     */
    private function stockAkhirMutasiSql(
        $idlocation, $idbarang = '', $search = '', $groupBy = 'batch', array $idbarangList = []
    ) {
        $db  = $this->db;
        $loc = trim((string) $idlocation);

        $where  = " AND TRIM(COALESCE(NULLIF(TRIM(s.warehouse), ''), s.idlocation, '')) = "
                . $db->escape($loc);
        $where .= " AND TRIM(s.idbarang) <> ''";

        $idbarang = trim((string) $idbarang);

        if ($idbarang !== '') {
            $where .= " AND TRIM(s.idbarang) = " . $db->escape($idbarang);
        } elseif (!empty($idbarangList)) {
            $ids = [];
            foreach ($idbarangList as $v) {
                $v = trim((string) $v);
                if ($v !== '') { $ids[$v] = $db->escape($v); }
            }

            if (!empty($ids)) {
                $where .= " AND TRIM(s.idbarang) IN (" . implode(', ', $ids) . ")";
            }
        } elseif (trim((string) $search) !== '') {
            $like = $db->escape('%' . strtoupper(trim((string) $search)) . '%');

            $where .= " AND (
                UPPER(TRIM(s.idbarang)) LIKE {$like}
                OR UPPER(TRIM(COALESCE(s.batch, ''))) LIKE {$like}
                OR TRIM(s.idbarang) IN (
                    SELECT TRIM(mb.idbarang)
                    FROM sc_mst.mbarang mb
                    WHERE UPPER(TRIM(COALESCE(mb.nmbarang, ''))) LIKE {$like}
                )
            )";
        }

        $isItem    = ($groupBy === 'item');
        $batchExpr = $isItem ? "''::text" : "TRIM(COALESCE(s.batch, ''))";
        $groupExpr = $isItem
            ? "TRIM(s.idbarang)"
            : "TRIM(s.idbarang), TRIM(COALESCE(s.batch, ''))";

        return "
        SELECT
            TRIM(s.idbarang) AS idbarang,
            {$batchExpr} AS batch,
            MAX(TRIM(COALESCE(NULLIF(TRIM(s.unit), ''), s.idunit, ''))) AS unit,
            SUM(COALESCE(s.qty_in, 0)) - SUM(COALESCE(s.qty_out, 0)) AS on_hand
        FROM sc_trx.stkblc s
        WHERE UPPER(TRIM(s.status)) = 'F'
          AND UPPER(TRIM(s.type_in_out)) IN ('IN', 'OUT')
          {$where}
        GROUP BY {$groupExpr}
        ";
    }


    /**
     * Saldo akhir mutasi stock per barang untuk satu gudang.
     * Dipakai dropdown barang pada grid Transfer Antar Lokasi.
     */
    public function stock_akhir_mutasi_item($idlocation, $search = '', $limit = 30, $offset = 0)
    {
        return $this->stockAkhirMutasiRows(
            $this->stockAkhirMutasiSql($idlocation, '', $search, 'item'),
            'idbarang',
            $limit,
            $offset,
            true
        );
    }

    /**
     * Saldo akhir mutasi stock per batch untuk satu barang + gudang.
     * Dipakai pemilihan batch (Qty Stock) pada grid Transfer Antar Lokasi.
     */
    public function stock_akhir_mutasi_batch($idlocation, $idbarang, $limit = 0, $offset = 0)
    {
        return $this->stockAkhirMutasiRows(
            $this->stockAkhirMutasiSql($idlocation, $idbarang, '', 'batch'),
            'batch',
            $limit,
            $offset,
            true
        );
    }

    /**
     * Jumlah baris saldo akhir mutasi (untuk pagination Select2).
     */
    public function stock_akhir_mutasi_count(
        $idlocation, $idbarang = '', $search = '', $groupBy = 'batch', array $idbarangList = []
    ) {
        $ledger = $this->stockAkhirMutasiSql($idlocation, $idbarang, $search, $groupBy, $idbarangList);
        $sql    = "SELECT COUNT(*) AS total FROM ({$ledger}) x WHERE x.on_hand > 0";

        $query = $this->db->query($sql);

        if ($query === false) {
            log_message('error',
                '[stock_akhir_mutasi_count] SQL Error: ' . json_encode($this->db->error()));
            return 0;
        }

        $row = $query->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Eksekusi SQL saldo akhir mutasi + join nama barang.
     *
     * @param string $ledger       hasil stockAkhirMutasiSql()
     * @param string $orderBy      'idbarang' | 'batch' (internal, bukan input user)
     * @param int    $limit        0 = tanpa limit
     * @param int    $offset
     * @param bool   $onlyPositive true = hanya saldo > 0 (lookup stok)
     */
    private function stockAkhirMutasiRows(
        $ledger, $orderBy = 'idbarang', $limit = 0, $offset = 0, $onlyPositive = true
    ) {
        $limit  = max(0, (int) $limit);
        $offset = max(0, (int) $offset);
        $filter = $onlyPositive ? " WHERE x.on_hand > 0" : '';

        $sql = "
        SELECT
            x.idbarang,
            COALESCE(NULLIF(TRIM(mb.nmbarang), ''), x.idbarang) AS nmbarang,
            x.batch,
            x.unit,
            x.on_hand
        FROM ({$ledger}) x
        LEFT JOIN sc_mst.mbarang mb ON TRIM(mb.idbarang) = x.idbarang
        {$filter}
        ORDER BY x.{$orderBy}";

        if ($limit > 0) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }

        $query = $this->db->query($sql);

        if ($query === false) {
            log_message('error',
                '[stockAkhirMutasiRows] SQL Error: ' . json_encode($this->db->error()));
            return [];
        }

        return $query->getResultArray();
    }


    /**
     * Saldo akhir ledger per idbarang + batch untuk beberapa barang sekaligus.
     * Dipakai untuk me-refresh kolom "Qty Stock" baris detail yang sudah
     * tersimpan (snapshot lama) supaya selalu sama dengan saldo akhir
     * laporan mutasi stock (sc_trx.stkblc).
     *
     * @param  string $idlocation
     * @param  array  $idbarangList
     * @return array  ["IDBARANG|BATCH" => float]
     */
    public function stock_onhand_by_item_batch($idlocation, array $idbarangList)
    {
        $ids = [];
        foreach ($idbarangList as $v) {
            $v = trim((string) $v);
            if ($v !== '') { $ids[$v] = $v; }
        }

        if (trim((string) $idlocation) === '' || empty($ids)) {
            return [];
        }

        $rows = $this->stockAkhirMutasiRows(
            $this->stockAkhirMutasiSql($idlocation, '', '', 'batch', array_values($ids)),
            'idbarang',
            0,
            0,
            false
        );

        $map = [];
        foreach ($rows as $row) {
            $key = strtoupper(trim((string) $row['idbarang']))
                 . '|' . strtoupper(trim((string) $row['batch']));

            $map[$key] = (float) ($row['on_hand'] ?? 0);
        }

        return $map;
    }

    /**
     * Ambil stock by location DENGAN include barang walau stok 0.
     * Khusus untuk mode edit: paksa tampil idbarang yang dipilih.
     */
    public function q_stock_by_location_with_zero(
        $idlocation, $idbarang, $search = '', $limit = 30, $offset = 0
    )
    {
        $db = $this->db;

        /* filter sama dengan q_stock_onhand_by_location(): status F + IN/OUT
           sehingga sisaonhand = saldo akhir laporan mutasi stock */
        $where  = $this->stockLedgerWhere($idlocation, '', $search, $idbarang);
        $ledger = $this->stockLedgerSelect($where);

        $limit  = max(1, (int) $limit);
        $offset = max(0, (int) $offset);

        $sql = "
        SELECT
            l.idbarang || '|' || l.batch || '|' || l.lotno || '||' || l.idlocation AS id,
            l.idbarang,
            l.unit,
            l.batch,
            l.lotno,
            l.idbranch,
            l.idlocation,
            ''::text AS bin,
            l.on_hand AS sisaonhand,
            l.last_movement
        FROM ({$ledger}) l
        ORDER BY l.idbarang, l.batch, l.lotno
        LIMIT {$limit} OFFSET {$offset}
        ";

        $query = $db->query($sql);

        if ($query === false) {
            log_message('error',
                '[q_stock_by_location_with_zero] SQL Error: ' . json_encode($db->error()));
            $rows = [];
        } else {
            $rows = $query->getResultArray();
        }

        /* -----------------------------------------------------
           Jika tidak ada baris stkblc sama sekali → fallback
           ke master barang (untuk edit awal)
           ----------------------------------------------------- */
        if (empty($rows)) {

            $barang = $this->db->table('sc_mst.mbarang')
                ->select('idbarang, nmbarang, idunit')
                ->where('TRIM(idbarang)', $idbarang)
                ->get()
                ->getRowArray();

            if ($barang) {
                $rows[] = [
                    'id'         => $idbarang . '|||' . $idlocation,   // dummy id
                    'idbarang'   => $barang['idbarang'],
                    'unit'       => $barang['idunit'] ?? '',
                    'batch'      => '',
                    'lotno'      => '',
                    'idbranch'   => '',
                    'idlocation' => $idlocation,
                    'bin'        => '',
                    'sisaonhand' => 0,
                    'last_movement' => null,
                ];
            }
        }

        return $rows;
    }


    /**
     * Count untuk q_stock_by_location_with_zero
     * (grouping & filter disamakan dengan q_stock_by_location_with_zero()).
     */
    public function q_stock_by_location_with_zero_count(
        $idlocation, $idbarang, $search = ''
    )
    {
        $db = $this->db;

        $where  = $this->stockLedgerWhere($idlocation, '', $search, $idbarang);
        $ledger = $this->stockLedgerSelect($where);

        $sql = "
        SELECT COUNT(*) AS total FROM (
            {$ledger}
        ) x
    ";

        $query = $db->query($sql);

        if ($query === false) {
            log_message('error',
                '[q_stock_by_location_with_zero_count] SQL Error: '
                . json_encode($db->error()));
            return 0;
        }

        $row = $query->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

}
