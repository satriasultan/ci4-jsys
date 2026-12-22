<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class M_Postsales extends Model
{



    //  ============================================== Sales Order ====================================================


    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_salesorder_view = "sc_trx.salesorder";
    var $t_salesorder_view_column = array('docno','docref','description');
    var $t_salesorder_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_salesorder()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_salesorder_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_salesorder_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_salesorder_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_salesorder_view_colmap[$orderColumn])) ? $this->t_salesorder_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_salesorder_view_order)) { foreach ($this->t_salesorder_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_salesorder_view(){
        $builder = $this->_get_query_t_salesorder();
        ////$this->_get_query_t_salesorder();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_salesorder_view_count_filtered()
    {
        $builder = $this->_get_query_t_salesorder();
        ////$this->_get_query_t_salesorder();
        return $builder->countAllResults(false);
    }
    public function t_salesorder_view_count_all()
    {
        $builder = $this->_get_query_t_salesorder();
        return $builder->countAllResults();
    }
    public function get_t_salesorder_view_by_id($id)
    {
        $builder = $this->_get_query_t_salesorder();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_salesorder_dtl_view = "sc_trx.salesorder_dtl";
    var $t_salesorder_dtl_view_column = array('idurut','idbarang','nmbarang','grade','sizes','cutlhmm','unitlh','nameitemcust','idprincipal','idspec','unit','qty','harga','multidisc','nilai','etd','eta','idgudang','bomdesc');
    var $t_salesorder_dtl_view_colmap = [null,'idbarang','nmbarang','grade','sizes','cutlhmm','unitlh','nameitemcust','idprincipal','idspec','unit','qty','harga','multidisc','nilai','etd','eta','idgudang','bomdesc'];
    var $t_salesorder_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_salesorder_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_salesorder_dtl_view);
        $i = 0;

        $builder->where('docno', $docnoParam);
        foreach ($this->t_salesorder_dtl_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_salesorder_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_salesorder_dtl_view_colmap[$orderColumn])) ? $this->t_salesorder_dtl_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_salesorder_dtl_view_order)) { foreach ($this->t_salesorder_dtl_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_salesorder_dtl_view($docnoParam){
        $builder = $this->_get_query_t_salesorder_dtl($docnoParam);
        ////$this->_get_query_t_salesorder_dtl();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }




    function t_salesorder_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_salesorder_dtl($docnoParam);
        ////$this->_get_query_t_salesorder_dtl();
        return $builder->countAllResults(false);
    }
    public function t_salesorder_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_salesorder_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_salesorder_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_salesorder_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_salesorder_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.salesorder where docno is not null $param");
    }

    public function q_salesorder_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.salesorder_dtl where docno is not null $param order by idurut desc");
    }


    public function q_salesorder_master($param)
    {
        return $this->db->query("select * from sc_trx.salesorder where docno is not null $param");
    }

    public function q_salesorder_dtl($param)
    {
        return $this->db->query("select * from sc_trx.salesorder_dtl where docno is not null $param order by idurut desc");
    }

    /* =========================================================
     * OPEN PRICE MENGIKUTI GRADE CUSTOMER
     * ========================================================= */

    /* Grade customer aktual (sc_mst.customer.grade) */
    public function getCustomerGrade($kdcustomer)
    {
        $kdcustomer = trim((string) $kdcustomer);

        if ($kdcustomer === '') {
            return '';
        }

        $row = $this->db->query(
            "select trim(grade) as grade
               from sc_mst.customer
              where trim(kdcustomer) = trim(?)
              limit 1",
            [$kdcustomer]
        )->getRowArray();

        return $row ? trim((string) $row['grade']) : '';
    }

    /* Flag open price dari master grade (sc_mst.gradecust.isopenprice) */
    public function getGradeOpenPrice($grade)
    {
        $grade = strtoupper(trim((string) $grade));

        if ($grade === '') {
            return false;
        }

        $row = $this->db->query(
            "select trim(isopenprice) as isopenprice
               from sc_mst.gradecust
              where upper(trim(kdgradecust)) = ?
                 or upper(trim(nmgradecust)) = ?
              order by case when upper(trim(kdgradecust)) = ? then 0 else 1 end
              limit 1",
            [$grade, $grade, $grade]
        )->getRowArray();

        if (!$row) {
            return false;
        }

        return in_array(strtoupper(trim((string) $row['isopenprice'])), ['1', 'Y', 'YES', 'T', 'TRUE', 'ON'], true);
    }

    /* Daftar uniqueid detail draft sesuai urutan tampilan (idurut_view) */
    public function getSalesOrderDetailOrder($docno, $nama)
    {
        return $this->db->query(
            "select uniqueid
               from sc_tmp.salesorder_dtl
              where trim(docno) = trim(?)
                and inputby = ?
              order by coalesce(idurut_view, idurut), idurut",
            [$docno, $nama]
        )->getResultArray();
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_salesorder_dtl_temp_view = "sc_tmp.salesorder_dtl";
    var $t_salesorder_dtl_temp_view_column = array('idurut','idbarang','nmbarang','grade','sizes','cutlhmm','unitlh','nameitemcust','idspec','unit','qty','harga','nilai','etd','eta','idgudang','bomdesc');
    var $t_salesorder_dtl_temp_view_colmap = [null,'idbarang','nmbarang','grade','sizes','cutlhmm','unitlh','nameitemcust','idspec','unit','qty','harga','nilai','etd','eta','idgudang','bomdesc',null];
    var $t_salesorder_dtl_temp_view_order = array("idurut_view" => 'asc', "idurut" => 'asc'); // urutan manual detail (▲▼)
    private function _get_query_t_salesorder_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_salesorder_dtl_temp_view);
        $i = 0;

        // $builder->where('docno', $docno);
        $builder->where('inputby', $nama);
        foreach ($this->t_salesorder_dtl_temp_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_salesorder_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        $orderField = null;
        $orderDir   = 'asc';

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_salesorder_dtl_temp_view_colmap[$orderColumn])) ? $this->t_salesorder_dtl_temp_view_colmap[$orderColumn] : null;
        }

        if ($orderField !== null && $orderField !== '') {
            $builder->orderBy($orderField, $orderDir);
        }

        /* Urutan default (idurut_view) selalu dipakai agar urutan manual ▲▼ konsisten */
        if (isset($this->t_salesorder_dtl_temp_view_order)) {
            foreach ($this->t_salesorder_dtl_temp_view_order as $key => $dir) {
                if ($key !== $orderField) {
                    $builder->orderBy($key, $dir);
                }
            }
        }

        return $builder;
    }


    function get_t_salesorder_dtl_temp_view($docno){
        $builder = $this->_get_query_t_salesorder_dtl_temp($docno);
        ////$this->_get_query_t_salesorder_dtl_temp($docno);
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_salesorder_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_salesorder_dtl_temp($docno);
        ////$this->_get_query_t_salesorder_dtl_temp($docno);
        return $builder->countAllResults(false);
    }
    public function t_salesorder_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_salesorder_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_salesorder_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_salesorder_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_salesorder_view = "sc_trx.salesorder";
    var $t_front_salesorder_view = "(select a.*, 
    c.alamat_kantor as alamatcust,
    c.nmcustomer as nmcust,
    b.nmbranch,
    c.nmcustomer,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.salesorder a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.1') as x";
    var $t_front_salesorder_view_column = array('docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','pocust','keterangan','nmbranch','status_desc');
    var $t_front_salesorder_view_colmap = [null,null,'docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','pocust','keterangan','nmbranch','status_desc'];
    var $t_front_salesorder_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_salesorder()
    {
        $this->session = \Config\Services::session();
        $this->request = \Config\Services::request();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_salesorder_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $tglrange = $this->request->getPost('tglrange');
        if (!empty($tglrange)) {
            $dates = explode(' - ', $tglrange);
            if (count($dates) == 2) {
                $start = \DateTime::createFromFormat('d-m-Y', trim($dates[0]))->format('Y-m-d');
                $end   = \DateTime::createFromFormat('d-m-Y', trim($dates[1]))->format('Y-m-d');
                $builder->where("docdate BETWEEN '{$start}' AND '{$end}'");
            }
        }


        $status_filter = $this->request->getPost('status_filter');
        if (!empty($status_filter) && $status_filter !== 'ALL') {
            $builder->where('trim(x.status)', $status_filter);
        } else if(($status_filter) == 'ALL'){
            $builder->where('trim(x.status) !=', 'C');
        }

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_salesorder_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_salesorder_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_salesorder_view_colmap[$orderColumn])) ? $this->t_front_salesorder_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_salesorder_view_order)) {
                foreach ($this->t_front_salesorder_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_salesorder_view(){
        $builder = $this->_get_query_front_salesorder();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_salesorder_view_count_filtered()
    {
        $builder = $this->_get_query_front_salesorder();
        ////$this->_get_query_t_salesorder();
        return $builder->countAllResults(false);
    }
    public function t_front_salesorder_view_count_all()
    {
        $builder = $this->_get_query_front_salesorder();
        return $builder->countAllResults();
    }
    public function get_t_front_salesorder_view_by_id($id)
    {
        $builder = $this->_get_query_front_salesorder();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* =========================================================
       LIST SALES ORDER (MONITORING) — satu baris per detail barang.
       Harga (Rp)/Kg = Harga (USD)/MT x Kurs / 1000.
       ========================================================= */
    var $t_front_salesorder_line_view = "(select
        h.docno, h.docdate, h.kdcustomer, h.nmcustomer, h.alamatcustomer,
        h.customerdestination, h.trader, h.enduser,
        h.pocust, h.ordernumber, h.gradecustomer,
        h.kurs, h.delivdate, h.status, h.inputby, h.printby, h.printdate,
        h.inputdate, h.keterangan, h.currcode, h.cabang, h.jthtempo, h.kdsalesman,
        d.idurut as dtl_idurut, d.idbarang, d.nmbarang, d.idspec,
        d.grade, d.sizes, d.cutlhmm, d.unitlh, d.qty, d.unit, d.harga, d.nilai,
        ((coalesce(d.harga, 0) * coalesce(h.kurs, 0)) / 1000.0) as harga_rp_kg,
        s.nmsalesman,
        b.nmbranch,
        z.uraian as status_desc
    from sc_trx.salesorder h
    left join sc_trx.salesorder_dtl d on btrim(d.docno) = btrim(h.docno)
    left join sc_mst.branchjob b on h.cabang = b.idbranch
    left join sc_mst.salesman s on h.kdsalesman = s.kdsalesman
    left join sc_mst.trxtype z on h.status = z.kdtrx and z.jenistrx = 'I.S.B.1') as x";

    var $t_front_salesorder_line_view_column = array(
        'docno', 'docdate', 'nmcustomer', 'customerdestination', 'trader', 'enduser',
        'pocust', 'ordernumber', 'gradecustomer', 'grade', 'sizes', 'cutlhmm',
        'qty', 'harga', 'kurs', 'harga_rp_kg', 'delivdate', 'status_desc',
        'nmbarang', 'idbarang', 'idspec'
    );

    var $t_front_salesorder_line_view_colmap = [
        null, 'docno', 'nmcustomer', 'trader', 'enduser', 'docdate', 'pocust', 'ordernumber',
        'grade', 'sizes', 'cutlhmm', 'qty', 'harga', 'kurs', 'harga_rp_kg', 'delivdate', 'status_desc'
    ];

    var $t_front_salesorder_line_view_order = array('inputdate' => 'desc', 'docno' => 'desc', 'dtl_idurut' => 'asc');

    function get_t_front_salesorder_line_view()
    {
        $builder = $this->_get_query_front_salesorder_line();

        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }

        return $builder->get()->getResult();
    }

    function t_front_salesorder_line_view_count_filtered()
    {
        return $this->_get_query_front_salesorder_line()->countAllResults(false);
    }

    public function t_front_salesorder_line_view_count_all()
    {
        return $this->_get_query_front_salesorder_line()->countAllResults();
    }








    private function _get_query_front_salesorder_line()
    {
        $this->session = \Config\Services::session();
        $this->request = \Config\Services::request();

        $builder = $this->db->table($this->t_front_salesorder_line_view);
        $builder->select('x.*');

        /* Filter Tanggal PO (range) */
        $tglrange = $this->request->getPost('tglrange');
        if (!empty($tglrange)) {
            $dates = explode(' - ', $tglrange);

            if (count($dates) == 2) {
                $start = \DateTime::createFromFormat('d-m-Y', trim($dates[0]));
                $end   = \DateTime::createFromFormat('d-m-Y', trim($dates[1]));

                if ($start && $end) {
                    $builder->where("x.docdate BETWEEN '" . $start->format('Y-m-d') . "' AND '" . $end->format('Y-m-d') . "'", null, false);
                }
            }
        }

        /* Filter status */
        $status_filter = $this->request->getPost('status_filter');
        if (!empty($status_filter) && $status_filter !== 'ALL') {
            $builder->where('trim(x.status)', $status_filter);
        } else if ($status_filter === 'ALL') {
            $builder->where('trim(x.status) !=', 'C');
        }

        /* Filter kolom (modal Filter) */
        $filters = [
            'f_customer' => ["upper(coalesce(x.nmcustomer, ''))", "upper(coalesce(x.customerdestination, ''))"],
            'f_trader'   => ["upper(coalesce(x.trader, ''))"],
            'f_enduser'  => ["upper(coalesce(x.enduser, ''))"],
            'f_pono'     => ["upper(coalesce(x.pocust, ''))"],
            'f_jtsno'    => ["upper(coalesce(x.ordernumber, ''))"],
            'f_grade'    => ["upper(coalesce(x.grade, ''))", "upper(coalesce(x.gradecustomer, ''))"],
        ];

        foreach ($filters as $postKey => $columns) {
            $value = strtoupper(trim((string) $this->request->getPost($postKey)));

            if ($value === '') {
                continue;
            }

            $builder->groupStart();

            foreach ($columns as $idx => $column) {
                if ($idx === 0) {
                    $builder->like($column, $value, 'both', false);
                } else {
                    $builder->orLike($column, $value, 'both', false);
                }
            }

            $builder->groupEnd();
        }

        /* Pencarian global DataTables */
        $i = 0;

        foreach ($this->t_front_salesorder_line_view_column as $field) {
            if (!empty($_POST['search']['value'])) {
                if ($i === 0) {
                    $builder->groupStart();
                    $builder->like("upper(cast({$field} as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast({$field} as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_front_salesorder_line_view_column) - 1 === $i) {
                    $builder->groupEnd();
                }
            }

            $i++;
        }

        /* Urutan (klik header kolom) */
        $orderField = null;
        $orderDir   = 'asc';

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_salesorder_line_view_colmap[$orderColumn])) ? $this->t_front_salesorder_line_view_colmap[$orderColumn] : null;
        }

        if ($orderField !== null && $orderField !== '') {
            $builder->orderBy('x.' . $orderField, $orderDir);
        }

        /* Urutan default agar baris per dokumen konsisten */
        foreach ($this->t_front_salesorder_line_view_order as $key => $dir) {
            if ($key !== $orderField) {
                $builder->orderBy('x.' . $key, $dir);
            }
        }

        return $builder;
    }


    /* =========================================================
       BALANCE ORDER (MONITORING) — satu baris per detail SO.
       Kolom delivery di-pivot dari deliveryorder_dtl (5 kiriman
       pertama). Balance Order = qty SO - total qty delivery.
       Baris yang sudah dijustifikasi tolerance berstatus 'C'.
       ========================================================= */
    var $t_front_salesorder_balance_view = "(select
        btrim(h.docno) as docno, h.docdate, btrim(h.kdcustomer) as kdcustomer, h.nmcustomer,
        btrim(h.pocust) as pocust, btrim(h.status) as status, z.uraian as status_desc,
        d.idurut as dtl_idurut,
        coalesce(nullif(btrim(m.idbarang), ''), btrim(d.idbarang)) as idbarang,
        coalesce(nullif(btrim(m.nmbarang), ''), btrim(d.nmbarang)) as nmbarang,
        btrim(d.idspec) as idspec, btrim(d.grade) as grade, btrim(d.sizes) as sizes,
        btrim(d.unit) as unit, d.qty, coalesce(d.qtydo, 0) as qtydo,
        coalesce(del.total_delivery, 0) as total_delivery,
        greatest(coalesce(d.qty, 0) - coalesce(del.total_delivery, 0), 0) as balance_order,
        coalesce(del.d1_qty, 0) as d1_qty, del.d1_docno,
        coalesce(del.d2_qty, 0) as d2_qty, del.d2_docno,
        coalesce(del.d3_qty, 0) as d3_qty, del.d3_docno,
        coalesce(del.d4_qty, 0) as d4_qty, del.d4_docno,
        coalesce(del.d5_qty, 0) as d5_qty, del.d5_docno,
        btrim(d.status) as dtl_status, btrim(d.description) as description
    from sc_trx.salesorder h
    join sc_trx.salesorder_dtl d on btrim(d.docno) = btrim(h.docno)
    left join sc_mst.mbarang m on btrim(m.idbarang) = btrim(d.idbarang)
    left join sc_mst.trxtype z on h.status = z.kdtrx and z.jenistrx = 'I.S.B.1'
    left join lateral (
        select coalesce(sum(dd.qty), 0) as total_delivery,
               (array_agg(dd.qty order by dh.docdate, btrim(dh.docno)))[1] as d1_qty,
               (array_agg(btrim(dh.docno) order by dh.docdate, btrim(dh.docno)))[1] as d1_docno,
               (array_agg(dd.qty order by dh.docdate, btrim(dh.docno)))[2] as d2_qty,
               (array_agg(btrim(dh.docno) order by dh.docdate, btrim(dh.docno)))[2] as d2_docno,
               (array_agg(dd.qty order by dh.docdate, btrim(dh.docno)))[3] as d3_qty,
               (array_agg(btrim(dh.docno) order by dh.docdate, btrim(dh.docno)))[3] as d3_docno,
               (array_agg(dd.qty order by dh.docdate, btrim(dh.docno)))[4] as d4_qty,
               (array_agg(btrim(dh.docno) order by dh.docdate, btrim(dh.docno)))[4] as d4_docno,
               (array_agg(dd.qty order by dh.docdate, btrim(dh.docno)))[5] as d5_qty,
               (array_agg(btrim(dh.docno) order by dh.docdate, btrim(dh.docno)))[5] as d5_docno
          from sc_trx.deliveryorder_dtl dd
          join sc_trx.deliveryorder dh on btrim(dh.docno) = btrim(dd.docno)
         where btrim(dd.docnoso) = btrim(d.docno)
           and (dd.idurutso = d.idurut or (dd.idurutso is null and btrim(dd.uniqueidso) = btrim(d.uniqueid)))
           and btrim(coalesce(dh.status, '')) in ('F', 'A', 'P', 'SJF', 'SJP')
    ) del on true
    where btrim(coalesce(h.status, '')) not in ('C', 'I')) as x";

    var $t_front_salesorder_balance_view_column = array(
        'docno', 'nmcustomer', 'kdcustomer', 'pocust', 'idbarang', 'nmbarang',
        'idspec', 'grade', 'sizes', 'unit', 'status_desc', 'dtl_status'
    );

    var $t_front_salesorder_balance_view_colmap = [
        null, null, 'docno', 'pocust', 'docdate', 'nmcustomer', 'idbarang', 'nmbarang',
        'grade', 'sizes', 'unit', 'qty', 'd1_qty', 'd2_qty', 'd3_qty', 'd4_qty',
        'd5_qty', 'total_delivery', 'balance_order', 'dtl_status'
    ];

    var $t_front_salesorder_balance_view_order = array('docno' => 'desc', 'dtl_idurut' => 'asc');

    function get_t_front_salesorder_balance_view()
    {
        $builder = $this->_get_query_front_salesorder_balance();

        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }

        return $builder->get()->getResult();
    }

    function t_front_salesorder_balance_view_count_filtered()
    {
        return $this->_get_query_front_salesorder_balance()->countAllResults(false);
    }

    public function t_front_salesorder_balance_view_count_all()
    {
        return $this->_get_query_front_salesorder_balance()->countAllResults();
    }

    private function _get_query_front_salesorder_balance()
    {
        $this->session = \Config\Services::session();
        $this->request = \Config\Services::request();

        $builder = $this->db->table($this->t_front_salesorder_balance_view);
        $builder->select('x.*');

        /* Filter status justifikasi tolerance:
           OUT = outstanding (belum dijustifikasi), C = sudah dijustifikasi,
           ALL = semua status.
           Baris dianggap sudah dijustifikasi bila status detail 'C' atau ada
           catatan '[TOLERANCE ...]' pada description (opsi "Tetap Aktif /
           catat justifikasi saja" tidak mengubah status detail). */
        $statusDtl = strtoupper(trim((string) $this->request->getPost('f_status_dtl')));

        $justified = "(coalesce(trim(x.dtl_status), '') = 'C'"
            . " or upper(coalesce(x.description, '')) like '%[TOLERANCE %')";

        if ($statusDtl === 'C') {
            $builder->where($justified, null, false);
        } else if ($statusDtl !== 'ALL') {
            $builder->where('not ' . $justified, null, false);
        }

        /* Pencarian global DataTables */
        $i = 0;

        foreach ($this->t_front_salesorder_balance_view_column as $field) {
            if (!empty($_POST['search']['value'])) {
                if ($i === 0) {
                    $builder->groupStart();
                    $builder->like("upper(cast(x.{$field} as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(x.{$field} as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_front_salesorder_balance_view_column) - 1 === $i) {
                    $builder->groupEnd();
                }
            }

            $i++;
        }

        /* Urutan (klik header kolom) */
        $orderField = null;
        $orderDir   = 'asc';

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_salesorder_balance_view_colmap[$orderColumn])) ? $this->t_front_salesorder_balance_view_colmap[$orderColumn] : null;
        }

        if ($orderField !== null && $orderField !== '') {
            $builder->orderBy('x.' . $orderField, $orderDir);
        }

        foreach ($this->t_front_salesorder_balance_view_order as $key => $dir) {
            if ($key !== $orderField) {
                $builder->orderBy('x.' . $key, $dir);
            }
        }

        return $builder;
    }

    /* =========================================================
       UPDATE STATUS DETAIL SO (batch).
       $items  : array of ['docno' => ..., 'idurut' => ...]
       $status : 'C' (justifikasi tolerance / tutup baris) atau 'F'
       $note   : keterangan tambahan (di-append ke description)
       Return  : jumlah baris terupdate, -1 jika gagal.
       ========================================================= */
    function update_salesorder_dtl_batch($items, $status, $note, $nama)
    {
        if (!is_array($items) || count($items) === 0) {
            return 0;
        }

        $this->db->transBegin();
        $updated = 0;

        foreach ($items as $item) {
            $docno  = trim((string) ($item['docno'] ?? ''));
            $idurut = (int) ($item['idurut'] ?? 0);

            if ($docno === '' || $idurut <= 0) {
                continue;
            }

            $row = $this->db->query(
                "select btrim(coalesce(description, '')) as description
                   from sc_trx.salesorder_dtl
                  where btrim(docno) = ? and idurut = ?",
                [$docno, $idurut]
            )->getRowArray();

            if (!$row) {
                continue;
            }

            $description = trim((string) $row['description']);

            if ($note !== '') {
                $description = ($description === '') ? $note : $description . ' | ' . $note;
            }

            $this->db->query(
                "update sc_trx.salesorder_dtl
                    set status = ?, description = ?, updateby = ?, updatedate = ?
                  where btrim(docno) = ? and idurut = ?",
                [
                    $status,
                    ($description === '') ? null : $description,
                    $nama,
                    date('Y-m-d H:i:s'),
                    $docno,
                    $idurut,
                ]
            );

            $updated++;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return -1;
        }

        $this->db->transCommit();

        return $updated;
    }


    var $t_front_salesorder_apprv_view = "(select a.*, 
    c.alamat_kantor as alamatcust,
    c.nmcustomer as nmcust,
    b.nmbranch,
    c.nmcustomer,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.salesorder a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.1'
    where z.uraian != 'APPROVED' AND z.uraian != 'CANCEL' AND z.uraian != 'CETAK/PRINT') as x";
    var $t_front_salesorder_apprv_view_column = array('docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','pocust','keterangan','nmbranch','status_desc');
    var $t_front_salesorder_apprv_view_colmap = [null,null,'docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','pocust','keterangan','nmbranch','status_desc'];
    var $t_front_salesorder_apprv_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_salesorder_apprv()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_salesorder_apprv_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $this->request = \Config\Services::request();

        /* Filter tanggal dokumen */
        $tglrange = $this->request->getPost('tglrange');
        if (!empty($tglrange)) {
            $dates = explode(' - ', $tglrange);

            if (count($dates) == 2) {
                $start = \DateTime::createFromFormat('d-m-Y', trim($dates[0]));
                $end   = \DateTime::createFromFormat('d-m-Y', trim($dates[1]));

                if ($start && $end) {
                    $builder->where("x.docdate BETWEEN '" . $start->format('Y-m-d') . "' AND '" . $end->format('Y-m-d') . "'", null, false);
                }
            }
        }

        /* Filter status (tab Belum Approve) */
        $status_filter = $this->request->getPost('status_filter');

        if (empty($status_filter)) {
            $status_filter = $this->request->getPost('status');
        }

        if (!empty($status_filter) && strtoupper($status_filter) !== 'ALL') {
            $builder->where('trim(x.status)', strtoupper($status_filter));
        }

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_salesorder_apprv_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_salesorder_apprv_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_salesorder_apprv_view_colmap[$orderColumn])) ? $this->t_front_salesorder_apprv_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_salesorder_apprv_view_order)) {
                foreach ($this->t_front_salesorder_apprv_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_salesorder_apprv_view(){
        $builder = $this->_get_query_front_salesorder_apprv();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_salesorder_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_salesorder_apprv();
        ////$this->_get_query_t_salesorder_apprv();
        return $builder->countAllResults(false);
    }
    public function t_front_salesorder_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_salesorder_apprv();
        return $builder->countAllResults();
    }
    public function get_t_front_salesorder_apprv_view_by_id($id)
    {
        $builder = $this->_get_query_front_salesorder_apprv();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }





    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_deliveryorder_view = "sc_trx.deliveryorder";
    var $t_deliveryorder_view_column = array('docno','docref','description');
    var $t_deliveryorder_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_deliveryorder()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_deliveryorder_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_deliveryorder_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_deliveryorder_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_deliveryorder_view_colmap[$orderColumn])) ? $this->t_deliveryorder_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_deliveryorder_view_order)) { foreach ($this->t_deliveryorder_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_deliveryorder_view(){
        $builder = $this->_get_query_t_deliveryorder();
        ////$this->_get_query_t_deliveryorder();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_deliveryorder_view_count_filtered()
    {
        $builder = $this->_get_query_t_deliveryorder();
        ////$this->_get_query_t_deliveryorder();
        return $builder->countAllResults(false);
    }
    public function t_deliveryorder_view_count_all()
    {
        $builder = $this->_get_query_t_deliveryorder();
        return $builder->countAllResults();
    }
    public function get_t_deliveryorder_view_by_id($id)
    {
        $builder = $this->_get_query_t_deliveryorder();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_deliveryorder_dtl_view = "sc_trx.deliveryorder_dtl";
    var $t_deliveryorder_dtl_view_column = array('idurut','docnoso','idbarang','nmbarang','idgudang','unit','qty');
    var $t_deliveryorder_dtl_view_colmap = [null,'docnoso','idbarang','nmbarang','idgudang','unit','qty'];
    var $t_deliveryorder_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_deliveryorder_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_deliveryorder_dtl_view);
        $i = 0;

        $builder->where('docno', $docnoParam);
        foreach ($this->t_deliveryorder_dtl_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_deliveryorder_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_deliveryorder_dtl_view_colmap[$orderColumn])) ? $this->t_deliveryorder_dtl_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_deliveryorder_dtl_view_order)) { foreach ($this->t_deliveryorder_dtl_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_deliveryorder_dtl_view($docnoParam){
        $builder = $this->_get_query_t_deliveryorder_dtl($docnoParam);
        ////$this->_get_query_t_deliveryorder_dtl();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }




    function t_deliveryorder_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_deliveryorder_dtl($docnoParam);
        ////$this->_get_query_t_deliveryorder_dtl();
        return $builder->countAllResults(false);
    }
    public function t_deliveryorder_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_deliveryorder_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_deliveryorder_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_deliveryorder_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_deliveryorder_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.deliveryorder where docno is not null $param");
    }

    public function q_deliveryorder_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.deliveryorder_dtl where docno is not null $param order by idurut desc");
    }


    public function q_deliveryorder_master($param)
    {
        return $this->db->query("select * from sc_trx.deliveryorder where docno is not null $param");
    }

    public function q_deliveryorder_dtl($param)
    {
        return $this->db->query("select * from sc_trx.deliveryorder_dtl where docno is not null $param order by idurut desc");
    }

    /* Popup informasi Delivery Order (halaman Balance Order):
       header dari sc_trx.deliveryorder + uraian status, detail dari sc_trx.deliveryorder_dtl */
    public function q_deliveryorder_balance_info($docno)
    {
        $docno = trim((string) $docno);

        if ($docno === '') {
            return null;
        }

        $header = $this->db->query(
            "select * from " . $this->t_front_deliveryorder_view
            . " where trim(docno) = " . $this->db->escape($docno)
        )->getRowArray();

        if (empty($header)) {
            return null;
        }

        $detail = $this->db->query(
            "select * from sc_trx.deliveryorder_dtl where trim(docno) = " . $this->db->escape($docno) . " order by idurut asc"
        )->getResultArray();

        return array('header' => $header, 'detail' => $detail);
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_deliveryorder_dtl_temp_view = "sc_tmp.deliveryorder_dtl";
    var $t_deliveryorder_dtl_temp_view_column = array('idurut','docnoso','idbarang','nmbarang','idgudang','unit','qty');
    var $t_deliveryorder_dtl_temp_view_colmap = [null,'docnoso','idbarang','nmbarang','idgudang','unit','qty'];
    var $t_deliveryorder_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_deliveryorder_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_deliveryorder_dtl_temp_view);
        $i = 0;

        // $builder->where('docno', $docno);
        $builder->where('inputby', $nama);
        foreach ($this->t_deliveryorder_dtl_temp_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_deliveryorder_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_deliveryorder_dtl_temp_view_colmap[$orderColumn])) ? $this->t_deliveryorder_dtl_temp_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_deliveryorder_dtl_temp_view_order)) { foreach ($this->t_deliveryorder_dtl_temp_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_deliveryorder_dtl_temp_view($docno){
        $builder = $this->_get_query_t_deliveryorder_dtl_temp($docno);
        ////$this->_get_query_t_deliveryorder_dtl_temp($docno);
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_deliveryorder_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_deliveryorder_dtl_temp($docno);
        ////$this->_get_query_t_deliveryorder_dtl_temp($docno);
        return $builder->countAllResults(false);
    }
    public function t_deliveryorder_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_deliveryorder_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_deliveryorder_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_deliveryorder_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_deliveryorder_view = "sc_trx.deliveryorder";
    var $t_front_deliveryorder_view = "(select a.*, 
    c.kdcustomer as kdcust,
    c.nmcustomer as nmcust,
    c.alamat_kantor as alamatcust,
    l.kdcustomer as kdcustdeliv,
    l.nmcustomer as nmcustdeliv,
    l.alamat_kantor as alamatcustdeliv,
    b.nmbranch,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    k.namakotakab AS nmkotadeliv,
    z.uraian as status_desc
    from sc_trx.deliveryorder a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.customer l on a.kdcustomerdeliv=l.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.kotakab k on l.kota_kantor=k.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.2') as x";
    var $t_front_deliveryorder_view_column = array('docno','docdate','kdcust','nmcust','alamatcust','nmkota','nmcustdeliv','alamatcustdeliv','nmkotadeliv','nmsalesman','keterangan','nmbranch','status_desc');
    var $t_front_deliveryorder_view_colmap = [null,null,'docno','docdate','kdcust','nmcust','alamatcust','nmkota','nmcustdeliv','alamatcustdeliv','nmkotadeliv','nmsalesman','keterangan','nmbranch','status_desc'];
    var $t_front_deliveryorder_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_deliveryorder()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_deliveryorder_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_deliveryorder_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_deliveryorder_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_deliveryorder_view_colmap[$orderColumn])) ? $this->t_front_deliveryorder_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_deliveryorder_view_order)) {
                foreach ($this->t_front_deliveryorder_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        /* FILTER MODAL: docno / tanggal / customer / status */
        $req = \Config\Services::request();

        $docnoFilter = trim((string) $req->getPost('docno_filter'));
        if ($docnoFilter !== '') {
            $builder->like('upper(cast(x.docno as varchar))', strtoupper($docnoFilter));
        }

        /* Filter item (barang): DO hanya tampil bila punya detail dengan idbarang tsb.
           Dipakai modal "Filtering Item" di halaman list Delivery Order.
           Nilai di-escape manual karena QB CI4 menambah escape lagi bila memakai '?'. */
        $itemFilter = trim((string) $req->getPost('idbarang'));
        if ($itemFilter !== '') {
            $builder->where(
                "exists (select 1 from sc_trx.deliveryorder_dtl d
                          where trim(d.docno) = trim(x.docno)
                            and trim(d.idbarang) = " . $this->db->escape($itemFilter) . ")"
            );
        }

        $tglrange = trim((string) $req->getPost('tglrange'));
        if ($tglrange !== '') {
            $dates = explode(' - ', $tglrange);
            if (count($dates) === 2) {
                $start = date('Y-m-d', strtotime(trim($dates[0])));
                $end   = date('Y-m-d', strtotime(trim($dates[1])));
                $builder->where('x.docdate >=', $start);
                $builder->where('x.docdate <=', $end);
            }
        }

        $customerFilter = trim((string) $req->getPost('namacustomer'));
        if ($customerFilter !== '') {
            $builder->groupStart()
                ->like('upper(cast(x.kdcust as varchar))', strtoupper($customerFilter))
                ->orLike('upper(cast(x.nmcust as varchar))', strtoupper($customerFilter))
                ->groupEnd();
        }

        $statusFilter = trim((string) $req->getPost('status_filter'));
        if ($statusFilter !== '' && strtoupper($statusFilter) !== 'ALL') {
            $builder->where('trim(x.status)', $statusFilter);
        }

        return $builder;
    }

    function get_t_front_deliveryorder_view(){
        $builder = $this->_get_query_front_deliveryorder();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_deliveryorder_view_count_filtered()
    {
        $builder = $this->_get_query_front_deliveryorder();
        ////$this->_get_query_t_deliveryorder();
        return $builder->countAllResults(false);
    }
    public function t_front_deliveryorder_view_count_all()
    {
        $builder = $this->_get_query_front_deliveryorder();
        return $builder->countAllResults();
    }
    public function get_t_front_deliveryorder_view_by_id($id)
    {
        $builder = $this->_get_query_front_deliveryorder();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }








    var $t_front_deliveryorder_apprv_view = "(select a.*, 
    c.alamat_kantor as alamatcust,
    c.nmcustomer as nmcust,
    b.nmbranch,
    c.nmcustomer,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.deliveryorder a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.2'
    where z.uraian != 'APPROVED' AND z.uraian != 'CANCEL' AND a.status <> 'D') as x";
    var $t_front_deliveryorder_apprv_view_column = array('docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc');
    var $t_front_deliveryorder_apprv_view_colmap = [null,null,'docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc'];
    var $t_front_deliveryorder_apprv_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_deliveryorder_apprv()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_deliveryorder_apprv_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_deliveryorder_apprv_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_deliveryorder_apprv_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_deliveryorder_apprv_view_colmap[$orderColumn])) ? $this->t_front_deliveryorder_apprv_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_deliveryorder_apprv_view_order)) {
                foreach ($this->t_front_deliveryorder_apprv_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_deliveryorder_apprv_view(){
        $builder = $this->_get_query_front_deliveryorder_apprv();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_deliveryorder_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_deliveryorder_apprv();
        ////$this->_get_query_t_deliveryorder_apprv();
        return $builder->countAllResults(false);
    }
    public function t_front_deliveryorder_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_deliveryorder_apprv();
        return $builder->countAllResults();
    }
    public function get_t_front_deliveryorder_apprv_view_by_id($id)
    {
        $builder = $this->_get_query_front_deliveryorder_apprv();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }



























    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_suratjalan_view = "sc_trx.suratjalan";
    var $t_suratjalan_view_column = array('docno','docref','description');
    var $t_suratjalan_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_suratjalan()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_suratjalan_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_suratjalan_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_suratjalan_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_suratjalan_view_colmap[$orderColumn])) ? $this->t_suratjalan_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_suratjalan_view_order)) { foreach ($this->t_suratjalan_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_suratjalan_view(){
        $builder = $this->_get_query_t_suratjalan();
        ////$this->_get_query_t_suratjalan();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_suratjalan_view_count_filtered()
    {
        $builder = $this->_get_query_t_suratjalan();
        ////$this->_get_query_t_suratjalan();
        return $builder->countAllResults(false);
    }
    public function t_suratjalan_view_count_all()
    {
        $builder = $this->_get_query_t_suratjalan();
        return $builder->countAllResults();
    }
    public function get_t_suratjalan_view_by_id($id)
    {
        $builder = $this->_get_query_t_suratjalan();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_suratjalan_dtl_view = "sc_trx.suratjalan_dtl";
    var $t_suratjalan_dtl_view_column = array('idurut','docnodo','idbarang','nmbarang','idgudang','unit','qty');
    var $t_suratjalan_dtl_view_colmap = [null,'docnodo','idbarang','nmbarang','idgudang','unit','qty'];
    var $t_suratjalan_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_suratjalan_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_suratjalan_dtl_view);
        $i = 0;

        $builder->where('docno', $docnoParam);
        foreach ($this->t_suratjalan_dtl_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_suratjalan_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_suratjalan_dtl_view_colmap[$orderColumn])) ? $this->t_suratjalan_dtl_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_suratjalan_dtl_view_order)) { foreach ($this->t_suratjalan_dtl_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_suratjalan_dtl_view($docnoParam){
        $builder = $this->_get_query_t_suratjalan_dtl($docnoParam);
        ////$this->_get_query_t_suratjalan_dtl();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }




    function t_suratjalan_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_suratjalan_dtl($docnoParam);
        ////$this->_get_query_t_suratjalan_dtl();
        return $builder->countAllResults(false);
    }
    public function t_suratjalan_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_suratjalan_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_suratjalan_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_suratjalan_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_suratjalan_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.suratjalan where docno is not null $param");
    }

    public function q_suratjalan_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.suratjalan_dtl where docno is not null $param order by idurut desc");
    }


    public function q_suratjalan_master($param)
    {
        return $this->db->query("select * from sc_trx.suratjalan where docno is not null $param");
    }

    public function q_suratjalan_dtl($param)
    {
        return $this->db->query("select * from sc_trx.suratjalan_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_suratjalan_dtl_temp_view = "sc_tmp.suratjalan_dtl";
    var $t_suratjalan_dtl_temp_view_column = array('idurut','docnodo','idbarang','nmbarang','idgudang','unit','qty');
    var $t_suratjalan_dtl_temp_view_colmap = [null,'docnodo','idbarang','nmbarang','idgudang','unit','qty'];
    var $t_suratjalan_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_suratjalan_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_suratjalan_dtl_temp_view);
        $i = 0;

        // $builder->where('docno', $docno);
        $builder->where('inputby', $nama);
        foreach ($this->t_suratjalan_dtl_temp_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_suratjalan_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_suratjalan_dtl_temp_view_colmap[$orderColumn])) ? $this->t_suratjalan_dtl_temp_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_suratjalan_dtl_temp_view_order)) { foreach ($this->t_suratjalan_dtl_temp_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_suratjalan_dtl_temp_view($docno){
        $builder = $this->_get_query_t_suratjalan_dtl_temp($docno);
        ////$this->_get_query_t_suratjalan_dtl_temp($docno);
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_suratjalan_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_suratjalan_dtl_temp($docno);
        ////$this->_get_query_t_suratjalan_dtl_temp($docno);
        return $builder->countAllResults(false);
    }
    public function t_suratjalan_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_suratjalan_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_suratjalan_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_suratjalan_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_suratjalan_view = "sc_trx.suratjalan";
    var $t_front_suratjalan_view = "(select a.*, 
    c.kdcustomer as kdcust,
    c.nmcustomer as nmcust,
    c.alamat_kantor as alamatcust,
    l.kdcustomer as kdcustdeliv,
    l.nmcustomer as nmcustdeliv,
    l.alamat_kantor as alamatcustdeliv,
    b.nmbranch,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    k.namakotakab AS nmkotadeliv,
    z.uraian as status_desc
    from sc_trx.suratjalan a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.customer l on a.kdcustomerdeliv=l.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.kotakab k on l.kota_kantor=k.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.3') as x";
    var $t_front_suratjalan_view_column = array('docno','docdate','kdcust','nmcust','alamatcust','nmkota','nmcustdeliv','alamatcustdeliv','nmkotadeliv','nmsalesman','keterangan','nmbranch','status_desc');
    var $t_front_suratjalan_view_colmap = [null,null,'docno','docdate','kdcust','nmcust','alamatcust','nmkota','nmcustdeliv','alamatcustdeliv','nmkotadeliv','nmsalesman','keterangan','nmbranch','status_desc'];
    var $t_front_suratjalan_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_suratjalan()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_suratjalan_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_suratjalan_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_suratjalan_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_suratjalan_view_colmap[$orderColumn])) ? $this->t_front_suratjalan_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_suratjalan_view_order)) {
                foreach ($this->t_front_suratjalan_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_suratjalan_view(){
        $builder = $this->_get_query_front_suratjalan();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_suratjalan_view_count_filtered()
    {
        $builder = $this->_get_query_front_suratjalan();
        ////$this->_get_query_t_suratjalan();
        return $builder->countAllResults(false);
    }
    public function t_front_suratjalan_view_count_all()
    {
        $builder = $this->_get_query_front_suratjalan();
        return $builder->countAllResults();
    }
    public function get_t_front_suratjalan_view_by_id($id)
    {
        $builder = $this->_get_query_front_suratjalan();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }








    var $t_front_suratjalan_apprv_view = "(select a.*, 
    c.alamat_kantor as alamatcust,
    c.nmcustomer as nmcust,
    b.nmbranch,
    c.nmcustomer,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.suratjalan a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.3'
    where z.uraian != 'APPROVED' AND z.uraian != 'CANCEL') as x";
    var $t_front_suratjalan_apprv_view_column = array('docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc');
    var $t_front_suratjalan_apprv_view_colmap = [null,null,'docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc'];
    var $t_front_suratjalan_apprv_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_suratjalan_apprv()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_suratjalan_apprv_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_suratjalan_apprv_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_suratjalan_apprv_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_suratjalan_apprv_view_colmap[$orderColumn])) ? $this->t_front_suratjalan_apprv_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_suratjalan_apprv_view_order)) {
                foreach ($this->t_front_suratjalan_apprv_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_suratjalan_apprv_view(){
        $builder = $this->_get_query_front_suratjalan_apprv();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_suratjalan_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_suratjalan_apprv();
        ////$this->_get_query_t_suratjalan_apprv();
        return $builder->countAllResults(false);
    }
    public function t_front_suratjalan_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_suratjalan_apprv();
        return $builder->countAllResults();
    }
    public function get_t_front_suratjalan_apprv_view_by_id($id)
    {
        $builder = $this->_get_query_front_suratjalan_apprv();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }











    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_penjualan_view = "sc_trx.penjualan";
    var $t_penjualan_view_column = array('docno','docref','description');
    var $t_penjualan_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_penjualan()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_penjualan_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_penjualan_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_penjualan_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_penjualan_view_colmap[$orderColumn])) ? $this->t_penjualan_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_penjualan_view_order)) { foreach ($this->t_penjualan_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_penjualan_view(){
        $builder = $this->_get_query_t_penjualan();
        ////$this->_get_query_t_penjualan();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_penjualan_view_count_filtered()
    {
        $builder = $this->_get_query_t_penjualan();
        ////$this->_get_query_t_penjualan();
        return $builder->countAllResults(false);
    }
    public function t_penjualan_view_count_all()
    {
        $builder = $this->_get_query_t_penjualan();
        return $builder->countAllResults();
    }
    public function get_t_penjualan_view_by_id($id)
    {
        $builder = $this->_get_query_t_penjualan();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_penjualan_dtl_view = "sc_trx.penjualan_dtl";
    var $t_penjualan_dtl_view_column = array('idurut','docnodo','docnoso','idbarang','nmbarang','idprincipal','idgudang','idspec','unit','qty','harga','multidisc','nilai','description');
    var $t_penjualan_dtl_view_colmap = [null,'docnodo','docnoso','idbarang','nmbarang','idprincipal','idgudang','idspec','unit','qty','harga','multidisc','nilai','description'];
    var $t_penjualan_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_penjualan_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_penjualan_dtl_view);
        $i = 0;

        $builder->where('docno', $docnoParam);
        foreach ($this->t_penjualan_dtl_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_penjualan_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_penjualan_dtl_view_colmap[$orderColumn])) ? $this->t_penjualan_dtl_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_penjualan_dtl_view_order)) { foreach ($this->t_penjualan_dtl_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_penjualan_dtl_view($docnoParam){
        $builder = $this->_get_query_t_penjualan_dtl($docnoParam);
        ////$this->_get_query_t_penjualan_dtl();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }




    function t_penjualan_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_penjualan_dtl($docnoParam);
        ////$this->_get_query_t_penjualan_dtl();
        return $builder->countAllResults(false);
    }
    public function t_penjualan_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_penjualan_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_penjualan_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_penjualan_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_penjualan_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.penjualan where docno is not null $param");
    }

    public function q_penjualan_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.penjualan_dtl where docno is not null $param order by idurut desc");
    }


    public function q_penjualan_master($param)
    {
        return $this->db->query("select * from sc_trx.penjualan where docno is not null $param");
    }

    public function q_penjualan_dtl($param)
    {
        return $this->db->query("select * from sc_trx.penjualan_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_penjualan_dtl_temp_view = "sc_tmp.penjualan_dtl";
    var $t_penjualan_dtl_temp_view_column = array('idurut','docnodo','docnoso','idbarang','nmbarang','idprincipal','idgudang','idspec','unit','qty','harga','multidisc','nilai','description');
    var $t_penjualan_dtl_temp_view_colmap = [null,'docnodo','docnoso','idbarang','nmbarang','idprincipal','idgudang','idspec','unit','qty','harga','multidisc','nilai','description',null];
    var $t_penjualan_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_penjualan_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_penjualan_dtl_temp_view);
        $i = 0;

        // $builder->where('docno', $docno);
        $builder->where('inputby', $nama);
        foreach ($this->t_penjualan_dtl_temp_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_penjualan_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_penjualan_dtl_temp_view_colmap[$orderColumn])) ? $this->t_penjualan_dtl_temp_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_penjualan_dtl_temp_view_order)) { foreach ($this->t_penjualan_dtl_temp_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_penjualan_dtl_temp_view($docno){
        $builder = $this->_get_query_t_penjualan_dtl_temp($docno);
        ////$this->_get_query_t_penjualan_dtl_temp($docno);
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_penjualan_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_penjualan_dtl_temp($docno);
        ////$this->_get_query_t_penjualan_dtl_temp($docno);
        return $builder->countAllResults(false);
    }
    public function t_penjualan_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_penjualan_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_penjualan_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_penjualan_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_penjualan_view = "sc_trx.penjualan";
    var $t_front_penjualan_view = "(select a.*, 
    c.kdcustomer as kdcust,
    c.nmcustomer as nmcust,
    c.alamat_kantor as alamatcust,
    l.kdcustomer as kdcustdeliv,
    l.nmcustomer as nmcustdeliv,
    l.alamat_kantor as alamatcustdeliv,
    b.nmbranch,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    k.namakotakab AS nmkotadeliv,
    z.uraian as status_desc
    from sc_trx.penjualan a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.customer l on a.kdcustomerdeliv=l.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.kotakab k on l.kota_kantor=k.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.1') as x";
    var $t_front_penjualan_view_column = array('docno','docdate','kdcust','nmcust','alamatcust','nmkota','nmcustdeliv','alamatcustdeliv','nmkotadeliv','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc');
    var $t_front_penjualan_view_colmap = [null,null,'docno','docdate','kdcust','nmcust','alamatcust','nmkota','nmcustdeliv','alamatcustdeliv','nmkotadeliv','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc'];
    var $t_front_penjualan_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_penjualan()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_penjualan_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
        //     FROM sc_mst.trxtype 
        //     WHERE jenistrx = 'I.P.A.2' 
        //     ORDER BY kdtrx, uraian DESC) AS trx", 
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')", 
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_penjualan_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_penjualan_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_penjualan_view_colmap[$orderColumn])) ? $this->t_front_penjualan_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_penjualan_view_order)) {
                foreach ($this->t_front_penjualan_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_penjualan_view(){
        $builder = $this->_get_query_front_penjualan();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_penjualan_view_count_filtered()
    {
        $builder = $this->_get_query_front_penjualan();
        ////$this->_get_query_t_penjualan();
        return $builder->countAllResults(false);
    }
    public function t_front_penjualan_view_count_all()
    {
        $builder = $this->_get_query_front_penjualan();
        return $builder->countAllResults();
    }
    public function get_t_front_penjualan_view_by_id($id)
    {
        $builder = $this->_get_query_front_penjualan();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }








    var $t_front_penjualan_apprv_view = "(select a.*, 
    c.kdcustomer as kdcust,
    c.nmcustomer as nmcust,
    c.alamat_kantor as alamatcust,
    l.kdcustomer as kdcustdeliv,
    l.nmcustomer as nmcustdeliv,
    l.alamat_kantor as alamatcustdeliv,
    b.nmbranch,
    s.nmsalesman,
    d.namakotakab AS nmkota,
    k.namakotakab AS nmkotadeliv,
    z.uraian as status_desc
    from sc_trx.penjualan a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.customer l on a.kdcustomerdeliv=l.kdcustomer
    left outer join sc_mst.salesman s on a.kdsalesman=s.kdsalesman
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.kotakab k on l.kota_kantor=k.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.S.B.1'
    where z.uraian != 'APPROVED' AND z.uraian != 'CANCEL') as x";
    var $t_front_penjualan_apprv_view_column = array('docno','docdate','kdcustomer','nmcust','alamatcust','nmkota','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc');
    var $t_front_penjualan_apprv_view_colmap = [null,null,null,'docno','docdate','kdcust','nmcust','alamatcust','nmkota','kdcustdeliv','nmcustdeliv','alamatcustdeliv','nmkotadeliv','currcode','jthtempo','nmsalesman','keterangan','nmbranch','status_desc'];
    var $t_front_penjualan_apprv_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_penjualan_apprv()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_penjualan_apprv_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
        //     FROM sc_mst.trxtype 
        //     WHERE jenistrx = 'I.P.A.2' 
        //     ORDER BY kdtrx, uraian DESC) AS trx", 
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')", 
        //     "left"
        // );
        $builder->select("x.*");
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_penjualan_apprv_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_penjualan_apprv_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_penjualan_apprv_view_colmap[$orderColumn])) ? $this->t_front_penjualan_apprv_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_penjualan_apprv_view_order)) {
                foreach ($this->t_front_penjualan_apprv_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_penjualan_apprv_view(){
        $builder = $this->_get_query_front_penjualan_apprv();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_penjualan_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_penjualan_apprv();
        ////$this->_get_query_t_penjualan_apprv();
        return $builder->countAllResults(false);
    }
    public function t_front_penjualan_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_penjualan_apprv();
        return $builder->countAllResults();
    }
    public function get_t_front_penjualan_apprv_view_by_id($id)
    {
        $builder = $this->_get_query_front_penjualan_apprv();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_laporan_jurnal_transaksi($params = '')
    {
        return $this->db->query("
            WITH data_jurnal AS (

                SELECT
                    jd.id,
                    jd.jurnal_id,

                    TRIM(jd.idcoa) AS idcoa,
                    TRIM(coa.nmcoa) AS nmcoa,

                    jd.debet,
                    jd.kredit,

                    TRIM(jd.ref_docno) AS ref_docno,
                    TRIM(jd.ref_doctype) AS ref_doctype,

                    TRIM(jh.docno) AS docno,
                    TRIM(jh.doctype) AS doctype,

                    jh.trxdate,

                    TRIM(penjualan.kdcustomer) AS kdcustomer,
                    TRIM(penjualan.nmcustomer) AS nmcustomer

                FROM sc_trx.jurnal_dt jd

                INNER JOIN sc_trx.jurnal_hd jh
                    ON jh.id = jd.jurnal_id

                LEFT JOIN sc_mst.coa coa
                    ON TRIM(coa.idcoa) = TRIM(jd.idcoa)

                LEFT JOIN sc_trx.penjualan penjualan
                    ON TRIM(penjualan.docno) = COALESCE(
                        NULLIF(TRIM(jd.ref_docno), ''),
                        NULLIF(TRIM(jh.docno), '')
                    )

                WHERE 1=1
                AND jh.status = 'POSTED'
                AND jd.status = 'POSTED'
                $params
            )

            /* ============================================
            DETAIL JURNAL
            ============================================ */

            SELECT
                id,
                jurnal_id,
                idcoa,
                nmcoa,
                debet,
                kredit,
                ref_docno,
                ref_doctype,
                docno,
                doctype,
                trxdate,
                kdcustomer,
                nmcustomer,

                0 AS urutan,

                /* 0 = baris DEBET, 1 = baris KREDIT (debet selalu di atas) */
                CASE WHEN COALESCE(debet, 0) <> 0 THEN 0 ELSE 1 END AS prioritas_baris

            FROM data_jurnal


            UNION ALL


            /* ============================================
            TOTAL
            ============================================ */

            SELECT
                NULL::BIGINT,
                NULL::BIGINT,

                NULL::VARCHAR,
                'TOTAL'::VARCHAR,

                COALESCE(SUM(debet), 0),
                COALESCE(SUM(kredit), 0),

                NULL::VARCHAR,
                NULL::VARCHAR,

                NULL::VARCHAR,
                NULL::VARCHAR,

                NULL::DATE,

                NULL::VARCHAR,
                NULL::VARCHAR,

                1 AS urutan,

                2 AS prioritas_baris

            FROM data_jurnal


            ORDER BY
                urutan,
                trxdate DESC NULLS LAST,
                jurnal_id,
                prioritas_baris,
                id
        ");
    }


















    //OFFERING
    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_salesorderexternal_view = "sc_trx.salesorderexternal";
    var $t_salesorderexternal_view_column = array('docno','docref','description');
    var $t_salesorderexternal_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_salesorderexternal()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_salesorderexternal_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_salesorderexternal_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_salesorderexternal_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_salesorderexternal_view_colmap[$orderColumn])) ? $this->t_salesorderexternal_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_salesorderexternal_view_order)) { foreach ($this->t_salesorderexternal_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_salesorderexternal_view(){
        $builder = $this->_get_query_t_salesorderexternal();
        ////$this->_get_query_t_salesorderexternal();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_salesorderexternal_view_count_filtered()
    {
        $builder = $this->_get_query_t_salesorderexternal();
        ////$this->_get_query_t_salesorderexternal();
        return $builder->countAllResults(false);
    }
    public function t_salesorderexternal_view_count_all()
    {
        $builder = $this->_get_query_t_salesorderexternal();
        return $builder->countAllResults();
    }
    public function get_t_salesorderexternal_view_by_id($id)
    {
        $builder = $this->_get_query_t_salesorderexternal();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_salesorderexternal_dtl_view = "sc_trx.salesorderexternaldtl";
    var $t_salesorderexternal_dtl_view_column = array('docno','docref','description');
    var $t_salesorderexternal_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_salesorderexternal_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_salesorderexternal_dtl_view);
        $i = 0;

        $builder->where('docno', $docnoParam);
        foreach ($this->t_salesorderexternal_dtl_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_salesorderexternal_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_salesorderexternal_dtl_view_colmap[$orderColumn])) ? $this->t_salesorderexternal_dtl_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_salesorderexternal_dtl_view_order)) { foreach ($this->t_salesorderexternal_dtl_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_salesorderexternal_dtl_view($docnoParam){
        $builder = $this->_get_query_t_salesorderexternal_dtl($docnoParam);
        ////$this->_get_query_t_salesorderexternal_dtl();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }




    function t_salesorderexternal_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_salesorderexternal_dtl($docnoParam);
        ////$this->_get_query_t_salesorderexternal_dtl();
        return $builder->countAllResults(false);
    }
    public function t_salesorderexternal_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_salesorderexternal_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_salesorderexternal_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_salesorderexternal_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function get_suppliers()
    {
        $builder = $this->db->table('sc_mst.msupplier'); // Tentukan tabel
        $builder->select('idsupplier, nmsupplier'); // Tentukan kolom yang diambil
        $query = $builder->get(); // Ambil data
        return $query->getResult(); // Kembalikan hasilnya
    }

    public function q_salesorderexternal_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.salesorderexternal where docno is not null $param");
    }

    public function q_salesorderexternal_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.salesorderexternaldtl where docno is not null $param order by idurut desc");
    }


    public function q_salesorderexternal_master($param)
    {
        return $this->db->query("select * from sc_trx.salesorderexternal where docno is not null $param");
    }

    public function q_salesorderexternal_dtl($param)
    {
        return $this->db->query("select * from sc_trx.salesorderexternaldtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_salesorderexternal_dtl_temp_view = "sc_tmp.salesorderexternaldtl";
    var $t_salesorderexternal_dtl_temp_view_column = array('docno','docref','description');
    var $t_salesorderexternal_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_salesorderexternal_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_salesorderexternal_dtl_temp_view);
        $i = 0;

        $builder->where('docno', $docno);
        $builder->where('inputby', $nama);
        foreach ($this->t_salesorderexternal_dtl_temp_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_salesorderexternal_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_salesorderexternal_dtl_temp_view_colmap[$orderColumn])) ? $this->t_salesorderexternal_dtl_temp_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_salesorderexternal_dtl_temp_view_order)) { foreach ($this->t_salesorderexternal_dtl_temp_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_salesorderexternal_dtl_temp_view($docno){
        $builder = $this->_get_query_t_salesorderexternal_dtl_temp($docno);
        ////$this->_get_query_t_salesorderexternal_dtl_temp($docno);
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_salesorderexternal_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_salesorderexternal_dtl_temp($docno);
        ////$this->_get_query_t_salesorderexternal_dtl_temp($docno);
        return $builder->countAllResults(false);
    }
    public function t_salesorderexternal_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_salesorderexternal_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_salesorderexternal_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_salesorderexternal_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_salesorderexternal_view = "sc_trx.salesorderexternal";
    var $t_front_salesorderexternal_view = "(select b.nama_customer as nmcust,
                                b.docno as docnocust,
                                b.alamat_kantor,
                                b.alamat_pengiriman,
                                b.alamat_penagihan,
                                b.email,
                                b.kontak_pic,
                                b.jabatanpic,
                                b.telepon,
                                b.fax,

                                a.inputby as salesorderexternal_inputby,
                                a.status as salesorderexternal_status,
                                trim(a.status) as trimmed_status,
                                a.* 
                        from sc_trx.salesorderexternal a
                        left outer join sc_mst.customer b on a.cust = b.nama_customer
                        ) as x";

    var $t_front_salesorderexternal_view_column = array('docno','cust','description');
    var $t_front_salesorderexternal_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_salesorderexternal()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_salesorderexternal_view);
        $builder->join(
            "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
            FROM sc_mst.trxtype 
            WHERE jenistrx = 'I.S.B.1' 
            ORDER BY kdtrx, uraian DESC) AS trx",
            "COALESCE(x.salesorderexternal_status, '') = COALESCE(trx.kdtrx, '')",
            "left"
        );
        $builder->select("x.*, trx.uraian AS status_desc");
        $builder->where('salesorderexternal_inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_salesorderexternal_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_salesorderexternal_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_salesorderexternal_view_colmap[$orderColumn])) ? $this->t_front_salesorderexternal_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_salesorderexternal_view_order)) {
                foreach ($this->t_front_salesorderexternal_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_salesorderexternal_view(){
        $builder = $this->_get_query_front_salesorderexternal();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_salesorderexternal_view_count_filtered()
    {
        $builder = $this->_get_query_front_salesorderexternal();
        ////$this->_get_query_t_salesorderexternal();
        return $builder->countAllResults(false);
    }
    public function t_front_salesorderexternal_view_count_all()
    {
        $builder = $this->_get_query_front_salesorderexternal();
        return $builder->countAllResults();
    }
    public function get_t_front_salesorderexternal_view_by_id($id)
    {
        $builder = $this->_get_query_front_salesorderexternal();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function getRolePO($jobcode, $codemenu)
    {
        return $this->db->query("
            SELECT prefix,infix, suffix 
            FROM sc_mst.rolepo 
            WHERE TRIM(jobcode) = ? AND TRIM(codemenu) = ?
        ", [$jobcode, $codemenu])->getRowArray();
    }

    public function getRate(string $currCode, string $docDate)
    {
        $sql = "
            SELECT e.nilai
            FROM sc_mst.exchangerate e
            JOIN sc_mst.currency c ON e.idcurr = c.id
            WHERE c.id = ?                  -- kalau pakai ID currency
            AND e.exchangedate <= ?
            ORDER BY e.exchangedate DESC
            LIMIT 1
        ";

        $query = $this->db->query($sql, [$currCode, $docDate]);
        $row   = $query->getRow();
        return $row ? $row->nilai : null;
    }























    //OFFERING
    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_soi_view = "sc_trx.soi";
    var $t_soi_view_column = array('docno','docref','description');
    var $t_soi_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_soi()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_soi_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_soi_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_soi_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_soi_view_colmap[$orderColumn])) ? $this->t_soi_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_soi_view_order)) { foreach ($this->t_soi_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_soi_view(){
        $builder = $this->_get_query_t_soi();
        ////$this->_get_query_t_soi();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_soi_view_count_filtered()
    {
        $builder = $this->_get_query_t_soi();
        ////$this->_get_query_t_soi();
        return $builder->countAllResults(false);
    }
    public function t_soi_view_count_all()
    {
        $builder = $this->_get_query_t_soi();
        return $builder->countAllResults();
    }
    public function get_t_soi_view_by_id($id)
    {
        $builder = $this->_get_query_t_soi();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_soi_dtl_view = "sc_trx.soidtl";
    var $t_soi_dtl_view_column = array('docno','docref','description');
    var $t_soi_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_soi_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_soi_dtl_view);
        $i = 0;

        $builder->where('docno', $docnoParam);
        foreach ($this->t_soi_dtl_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_soi_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_soi_dtl_view_colmap[$orderColumn])) ? $this->t_soi_dtl_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_soi_dtl_view_order)) { foreach ($this->t_soi_dtl_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_soi_dtl_view($docnoParam){
        $builder = $this->_get_query_t_soi_dtl($docnoParam);
        ////$this->_get_query_t_soi_dtl();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }




    function t_soi_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_soi_dtl($docnoParam);
        ////$this->_get_query_t_soi_dtl();
        return $builder->countAllResults(false);
    }
    public function t_soi_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_soi_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_soi_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_soi_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    public function q_soi_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.soi where docno is not null $param");
    }

    public function q_soi_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.soidtl where docno is not null $param order by idurut desc");
    }


    public function q_soi_master($param)
    {
        return $this->db->query("select * from sc_trx.soi where docno is not null $param");
    }

    public function q_soi_dtl($param)
    {
        return $this->db->query("select * from sc_trx.soidtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_soi_dtl_temp_view = "sc_tmp.soidtl";
    var $t_soi_dtl_temp_view_column = array('docno','docref','description');
    var $t_soi_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_soi_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_soi_dtl_temp_view);
        $i = 0;

        $builder->where('docno', $docno);
        $builder->where('inputby', $nama);
        foreach ($this->t_soi_dtl_temp_view_column as $mrp)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_soi_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_soi_dtl_temp_view_colmap[$orderColumn])) ? $this->t_soi_dtl_temp_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_soi_dtl_temp_view_order)) { foreach ($this->t_soi_dtl_temp_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_soi_dtl_temp_view($docno){
        $builder = $this->_get_query_t_soi_dtl_temp($docno);
        ////$this->_get_query_t_soi_dtl_temp($docno);
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_soi_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_soi_dtl_temp($docno);
        ////$this->_get_query_t_soi_dtl_temp($docno);
        return $builder->countAllResults(false);
    }
    public function t_soi_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_soi_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_soi_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_soi_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_soi_view = "sc_trx.soi";
    var $t_front_soi_view = "(select b.nama_customer as nmcust,
                                b.docno as docnocust,
                                b.alamat_kantor,
                                b.alamat_pengiriman,
                                b.alamat_penagihan,
                                b.email,
                                b.kontak_pic,
                                b.jabatanpic,
                                b.telepon,
                                b.fax,

                                a.inputby as soi_inputby,
                                a.status as soi_status,
                                trim(a.status) as trimmed_status,
                                a.* 
                        from sc_trx.soi a
                        left outer join sc_mst.customer b on a.cust = b.nama_customer
                        ) as x";

    var $t_front_soi_view_column = array('docno','cust','description');
    var $t_front_soi_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_soi()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_soi_view);
        $builder->join(
            "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
            FROM sc_mst.trxtype 
            WHERE jenistrx = 'I.S.B.2' 
            ORDER BY kdtrx, uraian DESC) AS trx",
            "COALESCE(x.soi_status, '') = COALESCE(trx.kdtrx, '')",
            "left"
        );
        $builder->select("x.*, trx.uraian AS status_desc");
        $builder->where('soi_inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_soi_view_column as $mrpgroup)
        {
            if(!empty($_POST['search']['value'])) // if datatable send POST for search
            {

                if($i===0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }
                else
                {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if(count($this->t_front_soi_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) {
            $orderColumn = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
            $orderDir    = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'desc' : 'asc';
            $orderField  = ($orderColumn >= 0 && isset($this->t_front_soi_view_colmap[$orderColumn])) ? $this->t_front_soi_view_colmap[$orderColumn] : null;

            if ($orderField !== null && $orderField !== '') {
                $builder->orderBy($orderField, $orderDir);
            } else if (isset($this->t_front_soi_view_order)) {
                foreach ($this->t_front_soi_view_order as $key => $dir) {
                    $builder->orderBy($key, $dir);
                }
            }
        }
        return $builder;
    }


    function get_t_front_soi_view(){
        $builder = $this->_get_query_front_soi();
        ////$this->_get_query_t_mstd_usage();
        if (isset($_POST['length']) && (int) $_POST['length'] !== -1) {
            $builder->limit((int) $_POST['length'], isset($_POST['start']) ? (int) $_POST['start'] : 0);
        }
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_soi_view_count_filtered()
    {
        $builder = $this->_get_query_front_soi();
        ////$this->_get_query_t_soi();
        return $builder->countAllResults(false);
    }
    public function t_front_soi_view_count_all()
    {
        $builder = $this->_get_query_front_soi();
        return $builder->countAllResults();
    }
    public function get_t_front_soi_view_by_id($id)
    {
        $builder = $this->_get_query_front_soi();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function getRolePOSOI($jobcode, $codemenu)
    {
        return $this->db->query("
            SELECT prefix,infix, suffix 
            FROM sc_mst.rolepo 
            WHERE TRIM(jobcode) = ? AND TRIM(codemenu) = ?
        ", [$jobcode, $codemenu])->getRowArray();
    }

    public function getRateSOI(string $currCode, string $docDate)
    {
        $sql = "
            SELECT e.nilai
            FROM sc_mst.exchangerate e
            JOIN sc_mst.currency c ON e.idcurr = c.id
            WHERE c.id = ?                  -- kalau pakai ID currency
            AND e.exchangedate <= ?
            ORDER BY e.exchangedate DESC
            LIMIT 1
        ";

        $query = $this->db->query($sql, [$currCode, $docDate]);
        $row   = $query->getRow();
        return $row ? $row->nilai : null;
    }

    public function q_view_print_soi_dtl($param,$nama)
    {
        return $this->db->query("select * from sc_trx.view_print_soidtl where docno is not null and printby='$nama' $param order by inputdate asc,idurut asc");
    }


    public function q_cek_periode($periode)
    {
        $sql = "SELECT idurut, periode, flagproses, keterangan
                    FROM sc_trx.closeperiod
                    WHERE TRIM(periode) = ?
                    ORDER BY idurut DESC
                    LIMIT 1";
        return $this->db->query($sql, [$periode]);
    }


}
