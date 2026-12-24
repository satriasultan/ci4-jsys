<?php

namespace App\Models\Finance;

use CodeIgniter\Model;

class M_Finance extends Model
{

    /* TRX MRP DETAIL */
    var $t_jup_dtl_view = "sc_trx.jup_dtl";
    var $t_jup_dtl_view_column = array('idurut', 'idoca', 'nmcoa', 'dk', 'nilai', 'remarks');
    var $t_jup_dtl_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_jup_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_jup_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_jup_dtl_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_jup_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo jupst column 0
                $builder->orderBy($this->t_jup_dtl_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_jup_dtl_view_order)) {
            $order = $this->t_jup_dtl_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_jup_dtl_view($docnoParam)
    {
        $builder = $this->_get_query_t_jup_dtl($docnoParam);
        ////$this->_get_query_t_jup_dtl();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_jup_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_jup_dtl($docnoParam);
        ////$this->_get_query_t_jup_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_jup_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_jup_dtl($docnoParam);
        return $builder->countAllResults();
    }

    public function get_t_jup_dtl_view_by_id($id, $docnoParam)
    {
        $builder = $this->_get_query_t_jup_dtl($docnoParam);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }



    //WO TEMP
    /* WO DETAIL */
    var $t_jup_dtl_temp_view = "sc_tmp.jup_dtl";
    var $t_jup_dtl_temp_view_column = array('idurut', 'idoca', 'nmcoa', 'dk', 'nilai', 'remarks');
    var $t_jup_dtl_temp_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_jup_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_jup_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_jup_dtl_temp_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_jup_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo post column 0
                $builder->orderBy($this->t_jup_dtl_temp_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_jup_dtl_temp_view_order)) {
            $order = $this->t_jup_dtl_temp_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_jup_dtl_temp_view($docno)
    {
        $builder = $this->_get_query_t_jup_dtl_temp($docno);
        ////$this->_get_query_t_jup_dtl_temp($docno);
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_jup_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_jup_dtl_temp($docno);
        ////$this->_get_query_t_jup_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_jup_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_jup_dtl_temp($docno);
        return $builder->countAllResults();
    }

    public function get_t_jup_dtl_temp_view_by_id($id, $docno)
    {
        $builder = $this->_get_query_t_jup_dtl_temp($docno);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_jup_view = "sc_trx.po";
    var $t_front_jup_view = "(select a.*,
    b.nmbranch,
    z.uraian as status_desc
    from sc_trx.jup a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_jup_view_column = array('docno', 'docdate', 'status_desc', 'keterangan', 'nmbranch');
    var $t_front_jup_view_order = array('inputdate' => 'desc'); // default order

    private function _get_query_front_jup()
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_jup_view);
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
        foreach ($this->t_front_jup_view_column as $mrpgroup) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_front_jup_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo post column 0
                $builder->orderBy($this->t_front_jup_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_front_jup_view_order)) {
            $order = $this->t_front_jup_view_order;
            foreach ($order as $key => $mrpgroup) {
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_jup_view()
    {
        $builder = $this->_get_query_front_jup();
        ////$this->_get_query_t_mstd_usage();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_jup_view_count_filtered()
    {
        $builder = $this->_get_query_front_jup();
        ////$this->_get_query_t_po();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_jup_view_count_all()
    {
        $builder = $this->_get_query_front_jup();
        return $builder->countAllResults();
    }

    public function get_t_front_jup_view_by_id($id)
    {
        $builder = $this->_get_query_front_jup();
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    public function q_jup_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.jup where docno is not null $param");
    }

    public function q_jup_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.jup_dtl where docno is not null $param order by idurut desc");
    }


    public function q_jup_master($param)
    {
        return $this->db->query("select * from sc_trx.jup where docno is not null $param");
    }

    public function q_jup_dtl($param)
    {
        return $this->db->query("select * from sc_trx.jup_dtl where docno is not null $param order by idurut desc");
    }


// ================================== UANG MUKA TITIPAN ==================================================


    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_umt_view = "sc_trx.umt";
    var $t_umt_view_column = array('docno', 'docref', 'description');
    var $t_umt_view_order = array("docname" => 'desc'); // default order

    private function _get_query_t_umt()
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_umt_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_umt_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_umt_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo umtst column 0
                $builder->orderBy($this->t_umt_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_umt_view_order)) {
            $order = $this->t_umt_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_umt_view()
    {
        $builder = $this->_get_query_t_umt();
        ////$this->_get_query_t_umt();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_umt_view_count_filtered()
    {
        $builder = $this->_get_query_t_umt();
        ////$this->_get_query_t_umt();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_umt_view_count_all()
    {
        $builder = $this->_get_query_t_umt();
        return $builder->countAllResults();
    }

    public function get_t_umt_view_by_id($id)
    {
        $builder = $this->_get_query_t_umt();
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_umt_dtl_view = "sc_trx.umt_dtl";
    var $t_umt_dtl_view_column = array('idurut', 'docnopo', 'idbarang', 'nmbarang', 'unit', 'qty', 'descriptionpo', 'descriptionpp');
    var $t_umt_dtl_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_umt_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_umt_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_umt_dtl_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_umt_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo umtst column 0
                $builder->orderBy($this->t_umt_dtl_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_umt_dtl_view_order)) {
            $order = $this->t_umt_dtl_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_umt_dtl_view($docnoParam)
    {
        $builder = $this->_get_query_t_umt_dtl($docnoParam);
        ////$this->_get_query_t_umt_dtl();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_umt_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_umt_dtl($docnoParam);
        ////$this->_get_query_t_umt_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_umt_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_umt_dtl($docnoParam);
        return $builder->countAllResults();
    }

    public function get_t_umt_dtl_view_by_id($id, $docnoParam)
    {
        $builder = $this->_get_query_t_umt_dtl($docnoParam);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_umt_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.umt where docno is not null $param");
    }

    public function q_umt_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.umt_dtl where docno is not null $param order by idurut desc");
    }


    public function q_umt_master($param)
    {
        return $this->db->query("select * from sc_trx.umt where docno is not null $param");
    }

    public function q_umt_dtl($param)
    {
        return $this->db->query("select * from sc_trx.umt_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_umt_dtl_temp_view = "sc_tmp.umt_dtl";
    var $t_umt_dtl_temp_view_column = array('idurut', 'docnopo', 'idbarang', 'nmbarang', 'unit', 'qty', 'descriptionpo', 'descriptionpp');
    var $t_umt_dtl_temp_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_umt_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_umt_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_umt_dtl_temp_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_umt_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo umtst column 0
                $builder->orderBy($this->t_umt_dtl_temp_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_umt_dtl_temp_view_order)) {
            $order = $this->t_umt_dtl_temp_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_umt_dtl_temp_view($docno)
    {
        $builder = $this->_get_query_t_umt_dtl_temp($docno);
        ////$this->_get_query_t_umt_dtl_temp($docno);
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_umt_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_umt_dtl_temp($docno);
        ////$this->_get_query_t_umt_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_umt_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_umt_dtl_temp($docno);
        return $builder->countAllResults();
    }

    public function get_t_umt_dtl_temp_view_by_id($id, $docno)
    {
        $builder = $this->_get_query_t_umt_dtl_temp($docno);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_umt_view = "sc_trx.umt";
    var $t_front_umt_view = "(select a.*,
    coalesce(s.nmsupplier, c.nmcustomer) as nmsplr,
    coalesce(s.alamat, c.alamat_kantor) as alamatsplr,
    b.nmbranch,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.umt a
    left outer join sc_tmp.umt e on trim(e.docno)=trim(a.docno)
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.mstsupplier s on trim(a.kdsupplier)=trim(s.kdsupplier)
    left outer join sc_mst.customer c on trim(a.kdcustomer)=trim(c.kdcustomer)
    left outer join sc_mst.kotakab d on coalesce(s.idkota, c.kota_kantor)=d.kodekotakab
    left outer join sc_mst.trxtype z on z.kdtrx=(case when e.docno is not null then 'E' else a.status end) and z.jenistrx='I.P.A.3') as x";
    var $t_front_umt_view_column = array('docno', 'docdate', 'status_desc', 'tipe_um', 'kdsupplier', 'kdcustomer', 'nmsplr', 'alamatsplr', 'nmkota', 'currcode', 'jthtempo', 'keterangan', 'nmbranch');
    var $t_front_umt_view_order = array('inputdate' => 'desc'); // default order

    private function _get_query_front_umt()
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_umt_view);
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
        foreach ($this->t_front_umt_view_column as $mrpgroup) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_front_umt_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo umtst column 0
                $builder->orderBy($this->t_front_umt_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_front_umt_view_order)) {
            $order = $this->t_front_umt_view_order;
            foreach ($order as $key => $mrpgroup) {
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_umt_view()
    {
        $builder = $this->_get_query_front_umt();
        ////$this->_get_query_t_mstd_usage();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_umt_view_count_filtered()
    {
        $builder = $this->_get_query_front_umt();
        ////$this->_get_query_t_umt();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_umt_view_count_all()
    {
        $builder = $this->_get_query_front_umt();
        return $builder->countAllResults();
    }

    public function get_t_front_umt_view_by_id($id)
    {
        $builder = $this->_get_query_front_umt();
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    // PENERIMAAN KAS BANK


    /* TRX MRP DETAIL */
    var $t_penerimaankb_dtl_view = "sc_trx.penerimaankb_dtl";
    var $t_penerimaankb_dtl_view_column = array('idurut', 'idoca', 'nmcoa', 'dk', 'nilai', 'remarks');
    var $t_penerimaankb_dtl_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_penerimaankb_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_penerimaankb_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_penerimaankb_dtl_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_penerimaankb_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo penerimaankbst column 0
                $builder->orderBy($this->t_penerimaankb_dtl_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_penerimaankb_dtl_view_order)) {
            $order = $this->t_penerimaankb_dtl_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_penerimaankb_dtl_view($docnoParam)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl($docnoParam);
        ////$this->_get_query_t_penerimaankb_dtl();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_penerimaankb_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl($docnoParam);
        ////$this->_get_query_t_penerimaankb_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_penerimaankb_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl($docnoParam);
        return $builder->countAllResults();
    }

    public function get_t_penerimaankb_dtl_view_by_id($id, $docnoParam)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl($docnoParam);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }



    //WO TEMP
    /* WO DETAIL */
    var $t_penerimaankb_dtl_temp_view = "sc_tmp.penerimaankb_dtl";
    var $t_penerimaankb_dtl_temp_view_column = array('idurut', 'idoca', 'nmcoa', 'dk', 'nilai', 'remarks');
    var $t_penerimaankb_dtl_temp_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_penerimaankb_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_penerimaankb_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_penerimaankb_dtl_temp_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_penerimaankb_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo post column 0
                $builder->orderBy($this->t_penerimaankb_dtl_temp_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_penerimaankb_dtl_temp_view_order)) {
            $order = $this->t_penerimaankb_dtl_temp_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_penerimaankb_dtl_temp_view($docno)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl_temp($docno);
        ////$this->_get_query_t_penerimaankb_dtl_temp($docno);
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_penerimaankb_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl_temp($docno);
        ////$this->_get_query_t_penerimaankb_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_penerimaankb_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl_temp($docno);
        return $builder->countAllResults();
    }

    public function get_t_penerimaankb_dtl_temp_view_by_id($id, $docno)
    {
        $builder = $this->_get_query_t_penerimaankb_dtl_temp($docno);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_penerimaankb_view = "sc_trx.po";
    var $t_front_penerimaankb_view = "(select a.*,
    b.nmbranch,
    z.uraian as status_desc,
    c.nmcustomer as nmcustomernew,
    d.namakotakab AS nmkota,
    o.nmcoa as nmcoa
    from sc_trx.penerimaankb a 
    left outer join sc_mst.customer c on a.kdcustomer=c.kdcustomer
    left outer join sc_mst.coa o on a.prkkas=o.idcoa
    left outer join sc_mst.kotakab d on c.kota_kantor=d.kodekotakab
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_penerimaankb_view_column = array('docno', 'docdate', 'status_desc', 'keterangan', 'nmbranch');
    var $t_front_penerimaankb_view_order = array('inputdate' => 'desc'); // default order

    private function _get_query_front_penerimaankb()
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_penerimaankb_view);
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
        foreach ($this->t_front_penerimaankb_view_column as $mrpgroup) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_front_penerimaankb_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo post column 0
                $builder->orderBy($this->t_front_penerimaankb_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_front_penerimaankb_view_order)) {
            $order = $this->t_front_penerimaankb_view_order;
            foreach ($order as $key => $mrpgroup) {
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_penerimaankb_view()
    {
        $builder = $this->_get_query_front_penerimaankb();
        ////$this->_get_query_t_mstd_usage();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_penerimaankb_view_count_filtered()
    {
        $builder = $this->_get_query_front_penerimaankb();
        ////$this->_get_query_t_po();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_penerimaankb_view_count_all()
    {
        $builder = $this->_get_query_front_penerimaankb();
        return $builder->countAllResults();
    }

    public function get_t_front_penerimaankb_view_by_id($id)
    {
        $builder = $this->_get_query_front_penerimaankb();
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    public function q_penerimaankb_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.penerimaankb where docno is not null $param");
    }

    public function q_penerimaankb_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.penerimaankb_dtl where docno is not null $param order by idurut desc");
    }


    public function q_penerimaankb_master($param)
    {
        return $this->db->query("select * from sc_trx.penerimaankb where docno is not null $param");
    }

    public function q_penerimaankb_dtl($param)
    {
        return $this->db->query("select * from sc_trx.penerimaankb_dtl where docno is not null $param order by idurut desc");
    }






    // PENGELUARAN KAS BANK


    /* TRX MRP DETAIL */
    var $t_pengeluarankb_dtl_view = "sc_trx.pengeluarankb_dtl";
    var $t_pengeluarankb_dtl_view_column = array('idurut', 'idoca', 'nmcoa', 'dk', 'nilai', 'remarks');
    var $t_pengeluarankb_dtl_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_pengeluarankb_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_pengeluarankb_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_pengeluarankb_dtl_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_pengeluarankb_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo pengeluarankbst column 0
                $builder->orderBy($this->t_pengeluarankb_dtl_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_pengeluarankb_dtl_view_order)) {
            $order = $this->t_pengeluarankb_dtl_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_pengeluarankb_dtl_view($docnoParam)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl($docnoParam);
        ////$this->_get_query_t_pengeluarankb_dtl();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_pengeluarankb_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl($docnoParam);
        ////$this->_get_query_t_pengeluarankb_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_pengeluarankb_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl($docnoParam);
        return $builder->countAllResults();
    }

    public function get_t_pengeluarankb_dtl_view_by_id($id, $docnoParam)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl($docnoParam);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }



    //WO TEMP
    /* WO DETAIL */
    var $t_pengeluarankb_dtl_temp_view = "sc_tmp.pengeluarankb_dtl";
    var $t_pengeluarankb_dtl_temp_view_column = array('idurut', 'idoca', 'nmcoa', 'dk', 'nilai', 'remarks');
    var $t_pengeluarankb_dtl_temp_view_order = array("idurut" => 'desc'); // default order

    private function _get_query_t_pengeluarankb_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_pengeluarankb_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_pengeluarankb_dtl_temp_view_column as $mrp) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_pengeluarankb_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo post column 0
                $builder->orderBy($this->t_pengeluarankb_dtl_temp_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_pengeluarankb_dtl_temp_view_order)) {
            $order = $this->t_pengeluarankb_dtl_temp_view_order;
            foreach ($order as $key => $mrp) {
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_pengeluarankb_dtl_temp_view($docno)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl_temp($docno);
        ////$this->_get_query_t_pengeluarankb_dtl_temp($docno);
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_pengeluarankb_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl_temp($docno);
        ////$this->_get_query_t_pengeluarankb_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_pengeluarankb_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl_temp($docno);
        return $builder->countAllResults();
    }

    public function get_t_pengeluarankb_dtl_temp_view_by_id($id, $docno)
    {
        $builder = $this->_get_query_t_pengeluarankb_dtl_temp($docno);
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_pengeluarankb_view = "sc_trx.po";
    var $t_front_pengeluarankb_view = "(select a.*,
    b.nmbranch,
    z.uraian as status_desc,
    c.nmsupplier as nmsuppliernew,
    d.namakotakab AS nmkota,
    o.nmcoa as nmcoa
    from sc_trx.pengeluarankb a 
    left outer join sc_mst.mstsupplier c on a.kdsupplier=c.kdsupplier
    left outer join sc_mst.coa o on a.prkkas=o.idcoa
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_pengeluarankb_view_column = array('docno', 'docdate', 'status_desc', 'keterangan', 'nmbranch');
    var $t_front_pengeluarankb_view_order = array('inputdate' => 'desc'); // default order

    private function _get_query_front_pengeluarankb()
    {
        $this->session = \Config\Services::session();
        $loccode = trim($this->session->get('loccode'));
        $nama = trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_pengeluarankb_view);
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
        foreach ($this->t_front_pengeluarankb_view_column as $mrpgroup) {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $builder->like("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                } else {
                    $builder->orLike("upper(cast(" . strtoupper($mrpgroup) . " as varchar))", strtoupper($_POST['search']['value']));
                }

                if (count($this->t_front_pengeluarankb_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column'] != 0) { //diset klo post column 0
                $builder->orderBy($this->t_front_pengeluarankb_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
            }
        } else if (isset($this->t_front_pengeluarankb_view_order)) {
            $order = $this->t_front_pengeluarankb_view_order;
            foreach ($order as $key => $mrpgroup) {
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_pengeluarankb_view()
    {
        $builder = $this->_get_query_front_pengeluarankb();
        ////$this->_get_query_t_mstd_usage();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_pengeluarankb_view_count_filtered()
    {
        $builder = $this->_get_query_front_pengeluarankb();
        ////$this->_get_query_t_po();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_pengeluarankb_view_count_all()
    {
        $builder = $this->_get_query_front_pengeluarankb();
        return $builder->countAllResults();
    }

    public function get_t_front_pengeluarankb_view_by_id($id)
    {
        $builder = $this->_get_query_front_pengeluarankb();
        $builder->where('idmrpgroup', $id);
        $query = $builder->get();
        return $query->getRow();
    }


    public function q_pengeluarankb_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.pengeluarankb where docno is not null $param");
    }

    public function q_pengeluarankb_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.pengeluarankb_dtl where docno is not null $param order by idurut desc");
    }


    public function q_pengeluarankb_master($param)
    {
        return $this->db->query("select * from sc_trx.pengeluarankb where docno is not null $param");
    }

    public function q_pengeluarankb_dtl($param)
    {
        return $this->db->query("select * from sc_trx.pengeluarankb_dtl where docno is not null $param order by idurut desc");
    }

    /**
     * Laporan Jurnal Transaksi Pengeluaran Kas/Bank.
     * Sumber data: sc_trx.jurnal_hd + sc_trx.jurnal_dt,
     * nama supplier diambil dari sc_trx.pengeluarankb (dokumen asal).
     */
    function q_laporan_jurnal_transaksi_pengeluarankb($params = '')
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

                TRIM(pk.kdsupplier) AS kdsupplier,
                TRIM(pk.nmsupplier) AS nmsupplier

            FROM sc_trx.jurnal_dt jd

            INNER JOIN sc_trx.jurnal_hd jh
                ON jh.id = jd.jurnal_id

            LEFT JOIN sc_mst.coa coa
                ON TRIM(coa.idcoa) = TRIM(jd.idcoa)

            LEFT JOIN sc_trx.pengeluarankb pk
                ON TRIM(pk.docno) = COALESCE(
                    NULLIF(TRIM(jd.ref_docno), ''),
                    NULLIF(TRIM(jh.docno), '')
                )

            WHERE 1=1
            AND jh.status = 'POSTED'
            AND jd.status = 'POSTED'
            AND UPPER(TRIM(jh.doctype)) = 'PENGELUARANKB'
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
            kdsupplier,
            nmsupplier,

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
            prioritas_baris,
            trxdate DESC NULLS LAST,
            jurnal_id,
            id
    ");
    }

    /**
     * Laporan Jurnal Transaksi Penerimaan Kas/Bank.
     * Sumber data: sc_trx.jurnal_hd + sc_trx.jurnal_dt,
     * nama customer diambil dari sc_trx.penerimaankb (dokumen asal).
     */
    function q_laporan_jurnal_transaksi_penerimaankb($params = '')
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

                TRIM(pk.kdcustomer) AS kdcustomer,
                TRIM(pk.nmcustomer) AS nmcustomer

            FROM sc_trx.jurnal_dt jd

            INNER JOIN sc_trx.jurnal_hd jh
                ON jh.id = jd.jurnal_id

            LEFT JOIN sc_mst.coa coa
                ON TRIM(coa.idcoa) = TRIM(jd.idcoa)

            LEFT JOIN sc_trx.penerimaankb pk
                ON TRIM(pk.docno) = COALESCE(
                    NULLIF(TRIM(jd.ref_docno), ''),
                    NULLIF(TRIM(jh.docno), '')
                )

            WHERE 1=1
            AND jh.status = 'POSTED'
            AND jd.status = 'POSTED'
            AND UPPER(TRIM(jh.doctype)) = 'PENERIMAANKB'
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
            prioritas_baris,
            trxdate DESC NULLS LAST,
            jurnal_id,
            id
    ");
    }

    /**
     * Laporan Jurnal Transaksi Jurnal Umum Perkiraan (JUP).
     * Sumber data: sc_trx.jurnal_hd + sc_trx.jurnal_dt (POSTED),
     * keterangan diambil dari dokumen asal sc_trx.jup.
     */
    function q_laporan_jurnal_transaksi_jup($params = '')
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

                TRIM(COALESCE(
                    NULLIF(jd.keterangan, ''),
                    NULLIF(jp.keterangan, ''),
                    NULLIF(jh.keterangan, '')
                )) AS keterangan

            FROM sc_trx.jurnal_dt jd

            INNER JOIN sc_trx.jurnal_hd jh
                ON jh.id = jd.jurnal_id

            LEFT JOIN sc_mst.coa coa
                ON TRIM(coa.idcoa) = TRIM(jd.idcoa)

            LEFT JOIN sc_trx.jup jp
                ON TRIM(jp.docno) = COALESCE(
                    NULLIF(TRIM(jd.ref_docno), ''),
                    NULLIF(TRIM(jh.docno), '')
                )

            WHERE 1=1
            AND jh.status = 'POSTED'
            AND jd.status = 'POSTED'
            AND UPPER(TRIM(jh.doctype)) = 'JUP'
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
            keterangan,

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

            1 AS urutan,

            2 AS prioritas_baris

        FROM data_jurnal


        ORDER BY
            urutan,
            prioritas_baris,
            trxdate DESC NULLS LAST,
            jurnal_id,
            id
    ");
    }

    public function loadPerSupplier($kdsupplier)
    {
        return $this->db->query("select * from sc_trx.pengeluarankb where kdsupplier = '$kdsupplier'");
    }

    // ================================== IMPORT JUP ==================================================

    /** Header draft/temporary JUP milik user untuk daftar NOBUKTI hasil upload. */
    public function jupImportStagingHeaders(string $nama, array $docnos)
    {
        if (empty($docnos)) {
            return [];
        }

        return $this->db->table('sc_tmp.jup')
            ->select('idurut, docno, docdate, cabang, keterangan, balance, status, inputby, inputdate')
            ->where('inputby', $nama)
            ->whereIn('docno', $docnos)
            ->orderBy('docno', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** Detail draft/temporary JUP milik user untuk daftar NOBUKTI hasil upload. */
    public function jupImportStagingDetails(string $nama, array $docnos)
    {
        if (empty($docnos)) {
            return [];
        }

        return $this->db->table('sc_tmp.jup_dtl')
            ->select('idurut, docno, idcoa, nmcoa, remarks, dk, cabang, nilai, status')
            ->where('inputby', $nama)
            ->whereIn('docno', $docnos)
            ->orderBy('docno', 'ASC')
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** NOBUKTI yang sudah ada pada transaksi final JUP (kroscek duplikat). */
    public function jupImportExistingDocnos(array $docnos): array
    {
        if (empty($docnos)) {
            return [];
        }

        $rows = $this->db->table('sc_trx.jup')
            ->select('docno')
            ->whereIn('docno', $docnos)
            ->get()
            ->getResultArray();

        $hasil = [];
        foreach ($rows as $row) {
            $docno = trim((string) $row['docno']);
            if ($docno !== '') {
                $hasil[] = $docno;
            }
        }

        return $hasil;
    }

    /** Daftar periode akuntansi yang sudah ditutup (closing). */
    public function jupImportClosedPeriods(): array
    {
        $rows = $this->db->table('sc_trx.closeperiod')
            ->select('periode, flagproses, status_closing')
            ->get()
            ->getResultArray();

        $hasil = [];
        foreach ($rows as $row) {
            $flag   = strtoupper(trim((string) $row['flagproses']));
            $status = strtoupper(trim((string) $row['status_closing']));
            if (in_array($flag, ['TUTUP', 'CLOSED', 'CLOSE'], true)
                || in_array($status, ['CLOSED', 'TUTUP', 'CLOSE'], true)) {
                $periode = trim((string) $row['periode']);
                if ($periode !== '') {
                    $hasil[] = $periode;
                }
            }
        }

        return array_values(array_unique($hasil));
    }

    /** Jumlah baris detail final sebuah NOBUKTI (verifikasi hasil simpan final). */
    public function jupImportFinalDetailCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.jup_dtl')
            ->where('docno', $docno)
            ->countAllResults();
    }

    /** Jumlah baris transaksi jurnal (transaction_dt) hasil generate JUP. */
    public function jupImportTransactionCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.transaction_dt')
            ->where('docno', $docno)
            ->where('journal_type', 'JVGENL')
            ->countAllResults();
    }

    /* =====================================================================
     * IMPORT PENERIMAAN KAS / BANK (staging file JSON)
     * ---------------------------------------------------------------------
     * Staging disimpan sebagai berkas JSON milik tiap pengguna pada
     * writable/uploads/import_penerimaankb/staging/ sehingga fitur import
     * tidak bergantung pada tabel staging tambahan di database dan draft
     * import tidak pernah tercampur dengan sc_tmp (draft input manual).
     * ===================================================================== */

    /** Folder staging import Penerimaan Kas/Bank. */
    private function pkbImportStagingDir(): string
    {
        return WRITEPATH . 'uploads/import_penerimaankb/staging/';
    }

    /** Berkas staging milik satu pengguna. */
    private function pkbImportStagingFile(string $nama): string
    {
        $key = preg_replace('/[^A-Za-z0-9_-]/', '_', trim($nama));
        if ($key === null || $key === '') {
            $key = 'user';
        }

        return $this->pkbImportStagingDir() . $key . '.json';
    }

    /** Pastikan folder staging tersedia dan dapat ditulisi. */
    public function pkbImportStagingInstalled(): bool
    {
        $dir = $this->pkbImportStagingDir();

        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        return is_writable($dir);
    }

    /** Baca isi berkas staging user; selalu mengembalikan struktur lengkap. */
    private function pkbImportStagingRead(string $nama): array
    {
        $empty = ['token' => '', 'inputby' => '', 'inputdate' => '', 'headers' => [], 'details' => []];

        $file = $this->pkbImportStagingFile($nama);
        if (!is_file($file)) {
            return $empty;
        }

        $raw = @file_get_contents($file);
        if ($raw === false || trim($raw) === '') {
            return $empty;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return $empty;
        }

        return [
            'token'     => (string) ($data['token'] ?? ''),
            'inputby'   => (string) ($data['inputby'] ?? ''),
            'inputdate' => (string) ($data['inputdate'] ?? ''),
            'headers'   => is_array($data['headers'] ?? null) ? $data['headers'] : [],
            'details'   => is_array($data['details'] ?? null) ? $data['details'] : [],
        ];
    }

    /** Header staging milik user yang login. */
    public function pkbImportStagingHeaders(string $nama): array
    {
        return $this->pkbImportStagingRead($nama)['headers'];
    }

    /** Detail staging milik user yang login. */
    public function pkbImportStagingDetails(string $nama): array
    {
        return $this->pkbImportStagingRead($nama)['details'];
    }

    /**
     * Simpan hasil parsing file menjadi staging user (menggantikan staging
     * sebelumnya). Mengembalikan jumlah baris detail yang tersimpan.
     */
    public function pkbImportSaveStaging(string $nama, array $docs, string $token = ''): int
    {
        if (!$this->pkbImportStagingInstalled()) {
            throw new \RuntimeException('Folder staging import tidak dapat ditulisi pada server ini.');
        }

        $now     = date('Y-m-d H:i:s');
        $headers = [];
        $details = [];

        foreach ($docs as $doc) {
            $headers[] = [
                'batch_token'    => $token,
                'inputby'        => $nama,
                'inputdate'      => $now,
                'docno'          => (string) ($doc['docno'] ?? ''),
                'docdate'        => (string) ($doc['docdate'] ?? ''),
                'cabang'         => (string) ($doc['cabang'] ?? ''),
                'pp'             => (string) ($doc['pp'] ?? ''),
                'kdcustomer'     => (string) ($doc['kdcustomer'] ?? ''),
                'nmcustomer'     => (string) ($doc['nmcustomer'] ?? ''),
                'alamatcustomer' => (string) ($doc['alamatcustomer'] ?? ''),
                'jthtempo'       => (float) ($doc['jthtempo'] ?? 0),
                'currcode'       => (string) ($doc['currcode'] ?? 'IDR'),
                'kurs'           => (float) ($doc['kurs'] ?? 1),
                'prkkas'         => (string) ($doc['prkkas'] ?? ''),
                'nmprkkas'       => (string) ($doc['nmprkkas'] ?? ''),
                'nilai_header'   => (float) ($doc['nilai_header'] ?? 0),
                'keterangan'     => (string) ($doc['keterangan'] ?? ''),
                'row_no'         => (int) ($doc['row_no'] ?? 0),
                'status'         => 'E',
            ];

            $line = 0;
            foreach ((array) ($doc['details'] ?? []) as $dtl) {
                $line++;
                $details[] = [
                    'batch_token' => $token,
                    'inputby'     => $nama,
                    'inputdate'   => $now,
                    'docno'       => (string) ($doc['docno'] ?? ''),
                    'id'          => $line,
                    'row_no'      => (int) ($dtl['row_no'] ?? 0),
                    'nobukti'     => (string) ($dtl['nobukti'] ?? ''),
                    'idcoa'       => (string) ($dtl['idcoa'] ?? ''),
                    'nmcoa'       => (string) ($dtl['nmcoa'] ?? ''),
                    'remarks'     => (string) ($dtl['remarks'] ?? ''),
                    'dk'          => (string) ($dtl['dk'] ?? ''),
                    'cabang'      => (string) ($dtl['cabang'] ?? ''),
                    'nilai'       => (float) ($dtl['nilai'] ?? 0),
                    'nilaiakhir'  => (float) ($dtl['nilaiakhir'] ?? 0),
                    'currcode'    => (string) ($doc['currcode'] ?? 'IDR'),
                    'kurs'        => (float) ($doc['kurs'] ?? 1),
                    'job'         => (string) ($dtl['job'] ?? ''),
                    'uniqueid'    => (string) ($dtl['uniqueid'] ?? ''),
                    'status'      => 'E',
                ];
            }
        }

        $payload = json_encode(
            [
                'token'     => $token,
                'inputby'   => $nama,
                'inputdate' => $now,
                'headers'   => $headers,
                'details'   => $details,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($payload === false) {
            throw new \RuntimeException('Data staging gagal dikodekan.');
        }

        $file = $this->pkbImportStagingFile($nama);
        $temp = $file . '.tmp';

        if (@file_put_contents($temp, $payload, LOCK_EX) === false) {
            @unlink($temp);
            throw new \RuntimeException('Data staging gagal ditulis ke berkas.');
        }

        if (is_file($file)) {
            @unlink($file);
        }

        if (!@rename($temp, $file)) {
            @unlink($temp);
            throw new \RuntimeException('Data staging gagal dipindahkan ke berkas staging.');
        }

        return count($details);
    }

    /** Hapus seluruh staging import milik user (setelah simpan final / batal). */
    public function pkbImportClearStaging(string $nama): void
    {
        $file = $this->pkbImportStagingFile($nama);

        if (is_file($file)) {
            @unlink($file);
        }

        $temp = $file . '.tmp';
        if (is_file($temp)) {
            @unlink($temp);
        }
    }

    /** Master customer (nama, alamat, jatuh tempo) untuk pelengkap header. */
    public function pkbImportCustomerMap(): array
    {
        $rows = $this->db->query(
            "SELECT btrim(kdcustomer) AS kdcustomer,
                    btrim(coalesce(nmcustomer, '')) AS nmcustomer,
                    btrim(coalesce(alamat1, '')) AS alamat1,
                    jthtempo
               FROM sc_mst.customer
              WHERE btrim(coalesce(kdcustomer, '')) <> ''"
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[trim((string) $row['kdcustomer'])] = [
                'nmcustomer' => trim((string) $row['nmcustomer']),
                'alamat1'    => trim((string) $row['alamat1']),
                'jthtempo'   => (float) $row['jthtempo'],
            ];
        }

        return $map;
    }

    /**
     * NOBUKTI yang sudah ada pada transaksi final Penerimaan Kas/Bank
     * (header maupun detail) — dipakai untuk menolak dokumen duplikat.
     */
    public function pkbImportExistingDocnos(array $docnos): array
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }

        if (empty($clean)) {
            return [];
        }

        $list  = array_values($clean);
        $hold  = implode(',', array_fill(0, count($list), '?'));
        $sql   = "SELECT DISTINCT btrim(docno) AS docno FROM sc_trx.penerimaankb WHERE btrim(docno) IN ($hold)"
               . " UNION "
               . "SELECT DISTINCT btrim(docno) AS docno FROM sc_trx.penerimaankb_dtl WHERE btrim(docno) IN ($hold)";

        $rows = $this->db->query($sql, array_merge($list, $list))->getResultArray();

        $hasil = [];
        foreach ($rows as $row) {
            $docno = trim((string) $row['docno']);
            if ($docno !== '') {
                $hasil[] = $docno;
            }
        }

        return array_values(array_unique($hasil));
    }

    /** Jumlah baris detail final sebuah NOBUKTI (verifikasi simpan final). */
    public function pkbImportFinalDetailCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.penerimaankb_dtl')
            ->where('docno', $docno)
            ->countAllResults();
    }

    /** Header transaksi final hasil posting (verifikasi simpan final). */
    public function pkbImportFinalHeader(string $docno)
    {
        return $this->db->query(
            'SELECT btrim(docno) AS docno, status, total, balance
               FROM sc_trx.penerimaankb
              WHERE btrim(docno) = ?
              LIMIT 1',
            [$docno]
        )->getRowArray();
    }

    /** Jumlah baris jurnal BANKIN hasil generate trigger penerimaan. */
    public function pkbImportTransactionCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.transaction_dt')
            ->where('docno', $docno)
            ->where('journal_type', 'BANKIN')
            ->countAllResults();
    }

    /* =====================================================================
     * IMPORT PENGELUARAN KAS / BANK (staging sc_im)
     * ---------------------------------------------------------------------
     * Staging memakai sc_im.pengeluarankb_mst_imp / pengeluarankb_dtl_imp
     * sehingga draft import tidak pernah tercampur dengan sc_tmp (draft
     * input manual pengguna).
     * ===================================================================== */

    /** Pastikan kedua tabel staging import Pengeluaran Kas/Bank tersedia. */
    public function pkgImportStagingInstalled(): bool
    {
        $rows = $this->db->query(
            "SELECT table_name
               FROM information_schema.tables
              WHERE table_schema = 'sc_im'
                AND table_name IN ('pengeluarankb_mst_imp', 'pengeluarankb_dtl_imp')"
        )->getResultArray();

        return count($rows) === 2;
    }

    /** Header staging milik user yang login. */
    public function pkgImportStagingHeaders(string $nama)
    {
        return $this->db->table('sc_im.pengeluarankb_mst_imp')
            ->where('inputby', $nama)
            ->orderBy('docno', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** Detail staging milik user yang login. */
    public function pkgImportStagingDetails(string $nama)
    {
        return $this->db->table('sc_im.pengeluarankb_dtl_imp')
            ->where('inputby', $nama)
            ->orderBy('docno', 'ASC')
            ->orderBy('idurut', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** Hapus seluruh staging import milik user (setelah simpan final / batal). */
    public function pkgImportClearStaging(string $nama): void
    {
        if (!$this->pkgImportStagingInstalled()) {
            return;
        }

        $this->db->table('sc_im.pengeluarankb_dtl_imp')->where('inputby', $nama)->delete();
        $this->db->table('sc_im.pengeluarankb_mst_imp')->where('inputby', $nama)->delete();
    }

    /** Master supplier (nama, alamat, jatuh tempo) untuk pelengkap header. */
    public function pkgImportSupplierMap(): array
    {
        $rows = $this->db->query(
            "SELECT btrim(kdsupplier) AS kdsupplier,
                    btrim(coalesce(nmsupplier, '')) AS nmsupplier,
                    btrim(coalesce(alamat, '')) AS alamat,
                    jthtempo
               FROM sc_mst.mstsupplier
              WHERE btrim(coalesce(kdsupplier, '')) <> ''"
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[trim((string) $row['kdsupplier'])] = [
                'nmsupplier' => trim((string) $row['nmsupplier']),
                'alamat'     => trim((string) $row['alamat']),
                'jthtempo'   => (float) $row['jthtempo'],
            ];
        }

        return $map;
    }

    /**
     * NOBUKTI yang sudah ada pada transaksi final Pengeluaran Kas/Bank
     * (header maupun detail) — dipakai untuk menolak dokumen duplikat.
     */
    public function pkgImportExistingDocnos(array $docnos): array
    {
        $clean = [];
        foreach ($docnos as $docno) {
            $docno = trim((string) $docno);
            if ($docno !== '') {
                $clean[$docno] = $docno;
            }
        }

        if (empty($clean)) {
            return [];
        }

        $list = array_values($clean);
        $hasil = [];

        // Dipecah agar aman terhadap batas jumlah parameter PostgreSQL.
        foreach (array_chunk($list, 500) as $chunk) {
            $hold = implode(',', array_fill(0, count($chunk), '?'));
            $sql  = "SELECT DISTINCT btrim(docno) AS docno FROM sc_trx.pengeluarankb WHERE btrim(docno) IN ($hold)"
                  . " UNION "
                  . "SELECT DISTINCT btrim(docno) AS docno FROM sc_trx.pengeluarankb_dtl WHERE btrim(docno) IN ($hold)";

            $rows = $this->db->query($sql, array_merge($chunk, $chunk))->getResultArray();

            foreach ($rows as $row) {
                $docno = trim((string) $row['docno']);
                if ($docno !== '') {
                    $hasil[] = $docno;
                }
            }
        }

        return array_values(array_unique($hasil));
    }

    /** Header transaksi final hasil posting (verifikasi simpan final). */
    public function pkgImportFinalHeader(string $docno)
    {
        return $this->db->query(
            'SELECT btrim(docno) AS docno, status, total, balance
               FROM sc_trx.pengeluarankb
              WHERE btrim(docno) = ?
              LIMIT 1',
            [$docno]
        )->getRowArray();
    }

    /** Jumlah baris detail final sebuah NOBUKTI (verifikasi simpan final). */
    public function pkgImportFinalDetailCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.pengeluarankb_dtl')
            ->where('docno', $docno)
            ->countAllResults();
    }

    /** Jumlah baris jurnal BANKOT hasil generate trigger pengeluaran. */
    public function pkgImportTransactionCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.transaction_dt')
            ->where('docno', $docno)
            ->where('journal_type', 'BANKOT')
            ->countAllResults();
    }

    /** Jumlah baris jurnal penggunaan (jurnal_hd_penggunaan) hasil finalisasi. */
    public function pkgImportJurnalPenggunaanCount(string $docno): int
    {
        return (int) $this->db->table('sc_trx.jurnal_hd_penggunaan')
            ->where('docno', $docno)
            ->countAllResults();
    }

    /**
     * Daftar No.Bukti (nobukti) detail yang valid pada menu referensi:
     *   sc_trx.ndk (status bukan C/D) dan sc_trx.lpb (status bukan C/D).
     * Dipakai untuk memastikan No.Bukti detail benar-benar sudah diinput.
     */
    public function pkgImportValidNobuktiMap(array $nobukti): array
    {
        $clean = [];
        foreach ($nobukti as $value) {
            $value = trim((string) $value);
            if ($value !== '') {
                $clean[$value] = $value;
            }
        }

        if (empty($clean)) {
            return [];
        }

        $list = array_values($clean);
        $map  = [];

        // Dipecah agar aman terhadap batas jumlah parameter PostgreSQL.
        foreach (array_chunk($list, 500) as $chunk) {
            $hold = implode(',', array_fill(0, count($chunk), '?'));

            $sql = "SELECT DISTINCT btrim(docno) AS docno
                      FROM sc_trx.ndk
                     WHERE status NOT IN ('C', 'D')
                       AND btrim(docno) IN ($hold)
                    UNION
                    SELECT DISTINCT btrim(docno) AS docno
                      FROM sc_trx.lpb
                     WHERE status NOT IN ('C', 'D')
                       AND btrim(docno) IN ($hold)";

            $rows = $this->db->query($sql, array_merge($chunk, $chunk))->getResultArray();

            foreach ($rows as $row) {
                $docno = trim((string) $row['docno']);
                if ($docno !== '') {
                    $map[$docno] = true;
                }
            }
        }

        return $map;
    }


}