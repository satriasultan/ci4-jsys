<?php

namespace App\Models\Sales;

use CodeIgniter\Model;

class M_Presales extends Model
{

var $t_Task_view = "(select a.* from sc_trx.tasksales a) as x";

var $t_Task_view_column = array('id');
var $t_Task_view_order = array("id" => 'desc'); // Default order

private function _get_query_t_Task($nama = null, $role = null, $bagian = null)
{
    $builder = $this->db->table($this->t_Task_view);

    $this->request = \Config\Services::request();
    // ✅ Pencarian (search) di DataTables
    $i = 0;
    foreach ($this->t_Task_view_column as $Capex) {
        if (isset($_POST['search']['value']) && $_POST['search']['value']) {
            if ($i === 0) {
                $builder->groupStart(); // Mulai grup pencarian
                $builder->like("upper(cast(" . strtoupper($Capex) . " as varchar))", strtoupper($_POST['search']['value']));
            } else {
                $builder->orLike("upper(cast(" . strtoupper($Capex) . " as varchar))", strtoupper($_POST['search']['value']));
            }

            if (count($this->t_Task_view_column) - 1 == $i) {
                $builder->groupEnd(); // Akhiri grup pencarian
            }
        }
        $i++;
    }

    // ✅ Sorting di DataTables
    if (isset($_POST['order'])) {
        if ($_POST['order']['0']['column'] != 0) {
            $builder->orderBy($this->t_Task_view_column[$_POST['order']['0']['column'] - 1], $_POST['order']['0']['dir']);
        }
    } elseif (isset($this->t_Task_view_order)) {
        foreach ($this->t_Task_view_order as $key => $Capex) {
            $builder->orderBy($key, $Capex);
        }
    }

    return $builder;
}


    function get_t_Task_view($nama = null, $role = null, $bagian = null){
        $builder = $this->_get_query_t_Task($nama, $role, $bagian);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    function get_list_task_board($nama = null, $role = null, $bagian = null)
    {
        $builder = $this->db->table($this->t_Task_view);

        // Tambahkan filter jika perlu (misalnya berdasarkan bagian atau role)
        // $builder->where('assignee', $nama); // contoh jika hanya ambil yang ditugaskan ke user

        $builder->orderBy('inputdate', 'desc');
        $query = $builder->get();
        return $query->getResult();
    }


    function t_Task_view_count_filtered($nama, $role, $bagian)
    {
        $builder = $this->_get_query_t_Task($nama, $role, $bagian);
        ////$this->_get_query_t_Task($nama, $role, $bagian);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_Task_view_count_all($nama, $role, $bagian)
    {
        $builder = $this->_get_query_t_Task($nama, $role, $bagian);
        return $builder->countAllResults();
    }
    public function get_t_Task_view_by_id($id,$nama, $role, $bagian)
    {
        $builder = $this->_get_query_t_Task($nama, $role, $bagian);
        $builder->where('idsteelgrade',$id);
        $query = $builder->get();
        return $query->getRow();
    }
    



    //OFFERING

     /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_offering_view = "sc_trx.offering";
    var $t_offering_view_column = array('docno','docref','description');
    var $t_offering_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_offering()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_offering_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_offering_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_offering_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_offering_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_offering_view_order))
        {
            $order = $this->t_offering_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_offering_view(){
        $builder = $this->_get_query_t_offering();
        ////$this->_get_query_t_offering();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_offering_view_count_filtered()
    {
        $builder = $this->_get_query_t_offering();
        ////$this->_get_query_t_offering();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_offering_view_count_all()
    {
        $builder = $this->_get_query_t_offering();
        return $builder->countAllResults();
    }
    public function get_t_offering_view_by_id($id)
    {
        $builder = $this->_get_query_t_offering();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_offering_dtl_view = "sc_trx.offeringdtl";
    var $t_offering_dtl_view_column = array('docno','docref','description');
    var $t_offering_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_offering_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_offering_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_offering_dtl_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_offering_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_offering_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_offering_dtl_view_order))
        {
            $order = $this->t_offering_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_offering_dtl_view($docnoParam){
        $builder = $this->_get_query_t_offering_dtl($docnoParam);
        ////$this->_get_query_t_offering_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    


    function t_offering_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_offering_dtl($docnoParam);
        ////$this->_get_query_t_offering_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_offering_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_offering_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_offering_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_offering_dtl($docnoParam);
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

    public function q_offering_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.offering where docno is not null $param");
    }

    public function q_offering_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.offeringdtl where docno is not null $param order by idurut desc");
    }


    public function q_offering_master($param)
    {
        return $this->db->query("select * from sc_trx.offering where docno is not null $param");
    }

    public function q_offering_dtl($param)
    {
        return $this->db->query("select * from sc_trx.offeringdtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_offering_dtl_temp_view = "sc_tmp.offeringdtl";
    var $t_offering_dtl_temp_view_column = array('docno','docref','description');
    var $t_offering_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_offering_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_offering_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_offering_dtl_temp_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_offering_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_offering_dtl_temp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_offering_dtl_temp_view_order))
        {
            $order = $this->t_offering_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_offering_dtl_temp_view($docno){
        $builder = $this->_get_query_t_offering_dtl_temp($docno);
        ////$this->_get_query_t_offering_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_offering_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_offering_dtl_temp($docno);
        ////$this->_get_query_t_offering_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_offering_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_offering_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_offering_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_offering_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_offering_view = "sc_trx.offering";
    var $t_front_offering_view = "(select b.nmcustomer as nmcust,
                                b.kdcustomer as docnocust,
                                b.alamat_kantor,
                                b.alamat_pengiriman,
                                b.alamat_penagihan,
                                b.email,
                                b.cp,
                                b.jabatan,
                                b.phone,
                                b.fax,

                                a.inputby as offering_inputby,
                                a.status as offering_status,
                                trim(a.status) as trimmed_status,
                                a.* 
                        from sc_trx.offering a
                        left outer join sc_mst.customer b on a.cust = b.kdcustomer
                        ) as x";

    var $t_front_offering_view_column = array('docno','cust','description');
    var $t_front_offering_view_order = array('inputdate' => 'desc'); // default order
    private function _get_query_front_offering()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_offering_view);
        $builder->join(
            "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
            FROM sc_mst.trxtype 
            WHERE jenistrx = 'I.S.A.2' 
            ORDER BY kdtrx, uraian DESC) AS trx", 
            "COALESCE(x.offering_status, '') = COALESCE(trx.kdtrx, '')", 
            "left"
        );
        $builder->select("x.*, trx.uraian AS status_desc");
        $builder->where('offering_inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_offering_view_column as $mrpgroup)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_front_offering_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_offering_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_offering_view_order))
        {
            $order = $this->t_front_offering_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_offering_view(){
        $builder = $this->_get_query_front_offering();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_offering_view_count_filtered()
    {
        $builder = $this->_get_query_front_offering();
        ////$this->_get_query_t_offering();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_offering_view_count_all()
    {
        $builder = $this->_get_query_front_offering();
        return $builder->countAllResults();
    }
    public function get_t_front_offering_view_by_id($id)
    {
        $builder = $this->_get_query_front_offering();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE
    //PROFORMA INVOICE


    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_proforma_view = "sc_trx.proforma";
    var $t_proforma_view_column = array('docno','docref','description');
    var $t_proforma_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_proforma()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_proforma_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_proforma_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_proforma_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_proforma_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_proforma_view_order))
        {
            $order = $this->t_proforma_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_proforma_view(){
        $builder = $this->_get_query_t_proforma();
        ////$this->_get_query_t_proforma();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_proforma_view_count_filtered()
    {
        $builder = $this->_get_query_t_proforma();
        ////$this->_get_query_t_proforma();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_proforma_view_count_all()
    {
        $builder = $this->_get_query_t_proforma();
        return $builder->countAllResults();
    }
    public function get_t_proforma_view_by_id($id)
    {
        $builder = $this->_get_query_t_proforma();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_proforma_dtl_view = "sc_trx.proformadtl";
    var $t_proforma_dtl_view_column = array('docno','idbarang','nmbarang','description');
    var $t_proforma_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_proforma_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_proforma_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_proforma_dtl_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_proforma_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_proforma_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_proforma_dtl_view_order))
        {
            $order = $this->t_proforma_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_proforma_dtl_view($docnoParam){
        $builder = $this->_get_query_t_proforma_dtl($docnoParam);
        ////$this->_get_query_t_proforma_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    


    function t_proforma_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_proforma_dtl($docnoParam);
        ////$this->_get_query_t_proforma_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_proforma_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_proforma_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_proforma_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_proforma_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    // public function get_suppliers()
    // {
    //     $builder = $this->db->table('sc_mst.msupplier'); // Tentukan tabel
    //     $builder->select('idsupplier, nmsupplier'); // Tentukan kolom yang diambil
    //     $query = $builder->get(); // Ambil data
    //     return $query->getResult(); // Kembalikan hasilnya
    // }

    public function q_proforma_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.proforma where docno is not null $param");
    }

    public function q_proforma_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.proformadtl where docno is not null $param order by idurut desc");
    }


    public function q_proforma_master($param)
    {
        return $this->db->query("select * from sc_trx.proforma where docno is not null $param");
    }

    public function q_proforma_dtl($param)
    {
        return $this->db->query("select * from sc_trx.proformadtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_proforma_dtl_temp_view = "sc_tmp.proformadtl";
    var $t_proforma_dtl_temp_view_column = array('docno','idbarang','nmbarang','description');
    var $t_proforma_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_proforma_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_proforma_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_proforma_dtl_temp_view_column as $mrp)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_proforma_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            $ordCol = (int) ($_POST['order']['0']['column'] ?? 0);

            if ($ordCol > 0 && isset($this->t_proforma_dtl_temp_view_column[$ordCol - 1])) {
                $builder->orderBy($this->t_proforma_dtl_temp_view_column[$ordCol - 1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_proforma_dtl_temp_view_order))
        {
            $order = $this->t_proforma_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_proforma_dtl_temp_view($docno){
        $builder = $this->_get_query_t_proforma_dtl_temp($docno);
        ////$this->_get_query_t_proforma_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_proforma_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_proforma_dtl_temp($docno);
        ////$this->_get_query_t_proforma_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_proforma_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_proforma_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_proforma_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_proforma_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_proforma_view = "sc_trx.proforma";
    var $t_front_proforma_view = "(select b.nmcustomer as nmcust,
                                b.kdcustomer as docnocust,
                                b.alamat_kantor,
                                b.alamat_pengiriman,
                                b.alamat_penagihan,
                                b.email,
                                b.cp,
                                b.jabatan,
                                b.phone,
                                b.fax,

                                a.inputby as proforma_inputby,
                                a.status as proforma_status,
                                trim(a.status) as trimmed_status,
                                a.* 
                        from sc_trx.proforma a
                        left outer join sc_mst.customer b on a.cust = b.kdcustomer
                        ) as x";

    var $t_front_proforma_view_column = array('docno','cust','description');
    var $t_front_proforma_view_order = array("inputdate" => 'desc'); // default order
    private function _get_query_front_proforma()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_proforma_view);
        $builder->join(
            "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian 
            FROM sc_mst.trxtype 
            WHERE jenistrx = 'I.S.A.3' 
            ORDER BY kdtrx, uraian DESC) AS trx", 
            "COALESCE(x.proforma_status, '') = COALESCE(trx.kdtrx, '')", 
            "left"
        );
        $builder->select("x.*, trx.uraian AS status_desc");
        $builder->where('proforma_inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_proforma_view_column as $mrpgroup)
        {
            if($_POST['search']['value']) // if datatable send POST for search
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

                if(count($this->t_front_proforma_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_proforma_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_proforma_view_order))
        {
            $order = $this->t_front_proforma_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_proforma_view(){
        $builder = $this->_get_query_front_proforma();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_proforma_view_count_filtered()
    {
        $builder = $this->_get_query_front_proforma();
        ////$this->_get_query_t_proforma();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_proforma_view_count_all()
    {
        $builder = $this->_get_query_front_proforma();
        return $builder->countAllResults();
    }

    /* =====================================================================
     * DAFTAR PROFORMA/INVOICE UNTUK APPROVAL (semua user)
     * Hanya dokumen yang masih menunggu approval, yaitu FINAL USER (F).
     * Status lain (APPROVED, DISAPPROVED, CETAK/PRINT, CANCEL, dll)
     * tidak ditampilkan karena tidak membutuhkan approval.
     * ===================================================================== */
    var $t_front_proforma_apprv_view = "(select a.*,
                                c.nmcustomer as nmcust,
                                c.alamat_kantor as alamatcust,
                                z.uraian as status_desc
                        from sc_trx.proforma a
                        left outer join sc_mst.customer c
                               on BTRIM(a.cust) = BTRIM(c.kdcustomer)
                        left outer join sc_mst.trxtype z
                               on BTRIM(a.status) = BTRIM(z.kdtrx)
                              and z.jenistrx = 'I.S.A.3'
                        where BTRIM(a.status) = 'F'
                        ) as x";

    var $t_front_proforma_apprv_column = array('docno', 'cust', 'jnsinvoice');

    private function _get_query_front_proforma_apprv()
    {
        $builder = $this->db->table($this->t_front_proforma_apprv_view);
        $builder->select('x.*');
        $builder->orderBy('x.docdate', 'DESC');

        if (!empty($_POST['search']['value'])) {
            $s = '%' . strtoupper(trim((string) $_POST['search']['value'])) . '%';

            $builder->groupStart()
                ->where("upper(cast(x.docno as varchar)) LIKE ?", $s)
                ->orWhere("upper(cast(x.nmcust as varchar)) LIKE ?", $s)
                ->orWhere("upper(cast(x.jnsinvoice as varchar)) LIKE ?", $s)
                ->orWhere("upper(cast(x.rolejob as varchar)) LIKE ?", $s)
                ->groupEnd();
        }

        if (isset($_POST['order'])) {
            $ordCol = (int) ($_POST['order']['0']['column'] ?? 0);
            $ordDir = strtolower((string) ($_POST['order']['0']['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
            $ordMap = array(
                2 => 'x.docno',
                3 => 'x.docdate',
                4 => 'x.jnsinvoice',
                5 => 'x.nmcust',
                6 => 'x.alamatcust',
                '7' => 'x.rolejob',
                8 => 'x.total',
                9 => 'x.status',
            );

            if (isset($ordMap[$ordCol])) {
                $builder->orderBy($ordMap[$ordCol], $ordDir);
            }
        }

        return $builder;
    }

    function get_t_front_proforma_apprv_view()
    {
        $builder = $this->_get_query_front_proforma_apprv();

        if (isset($_POST['length']) && $_POST['length'] != -1) {
            $builder->limit((int) $_POST['length'], (int) $_POST['start']);
        }

        return $builder->get()->getResult();
    }

    function t_front_proforma_apprv_view_count_filtered()
    {
        return $this->_get_query_front_proforma_apprv()->get()->getNumRows();
    }

    public function t_front_proforma_apprv_view_count_all()
    {
        return $this->_get_query_front_proforma_apprv()->countAllResults();
    }
    public function get_t_front_proforma_view_by_id($id)
    {
        $builder = $this->_get_query_front_proforma();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }




    // function q_label_stdUsage($param){
    //     return $this->db->query("select trim(batch) as batch,trim(idbarang) as idbarang,trim(nmbarang) as nmbarang,trim(unit) as unit,idspec as id,idspec from (
    //     select '' as batch,idbarang,nmbarang,unit,trim(idbarang)||'' as idspec from sc_mst.mbarang where idbarang is not null and coalesce(chold,'NO') !='YES'
    //     union all
    //     select a.batch,a.idbarang,b.nmbarang,b.unit,trim(a.idbarang)||trim(a.batch) as idspec from sc_mst.stkgdw a
    //     left outer join sc_mst.mbarang b on a.idbarang=b.idbarang
    //     where coalesce(a.batch,'') !=''
    //     group by a.batch,a.idbarang,b.nmbarang,b.unit) as x
    //     where idbarang is not null $param");
    // }

    public function q_label_stdUsage($param)
    {
        return $this->db->query("select * from sc_mst.standart_usage_mst where docno is not null $param");
    }

    public function getRolePO($jobcode, $codemenu)
    {
        return $this->db->query("
            SELECT prefix,infix, suffix 
            FROM sc_mst.rolepo 
            WHERE TRIM(jobcode) = ? AND TRIM(codemenu) = ?
        ", [$jobcode, $codemenu])->getRowArray();
    }


        public function q_view_print_proforma_dtl($param,$nama)
    {
        return $this->db->query("select * from sc_trx.view_print_proforma_dtl where docno is not null and printby='$nama' $param order by inputdate asc,idurut asc");
    }

    /** Detail invoice final untuk cetak HTML (sc_trx / sc_tmp proformadtl). */
    public function q_proformadtl_print($docno, $schema = 'sc_trx')
    {
        $schema = (strtolower($schema) === 'sc_tmp') ? 'sc_tmp' : 'sc_trx';

        return $this->db->query(
            "select * from {$schema}.proformadtl where BTRIM(docno) = BTRIM(?) order by idurut",
            [$docno]
        )->getResultArray();
    }

    /**
     * No. PO Customer (sc_trx.salesorder.pocust) hasil relasi
     * Proforma -> PJO/Penjualan (docnopjo) -> Sales Order (penjualan.docnoso).
     * Fallback: SO langsung dari header proforma.docnoso, lalu penjualan.pocust.
     */
    public function q_proforma_pocust($docno, $schema = 'sc_trx')
    {
        $schema = (strtolower($schema) === 'sc_tmp') ? 'sc_tmp' : 'sc_trx';

        $row = $this->db->query(
            "select TRIM(COALESCE(
                        NULLIF(BTRIM(so1.pocust), ''),
                        NULLIF(BTRIM(so2.pocust), ''),
                        NULLIF(BTRIM(pj.pocust), ''),
                        ''
                    )) as pocust
               from {$schema}.proforma pf
               left join sc_trx.penjualan pj
                      on BTRIM(pj.docno) = BTRIM(COALESCE(pf.docnopjo, ''))
               left join sc_trx.salesorder so1
                      on BTRIM(so1.docno) = BTRIM(COALESCE(pj.docnoso, ''))
               left join sc_trx.salesorder so2
                      on BTRIM(so2.docno) = BTRIM(COALESCE(pf.docnoso, ''))
              where BTRIM(pf.docno) = BTRIM(?)
              limit 1",
            [$docno]
        )->getRowArray();

        return trim((string) ($row['pocust'] ?? ''));
    }

    /**
     * Daftar PJO/Penjualan yang boleh ditarik ke Proforma/Invoice.
     * Syarat: status FINAL (F) atau sudah TERCETAK/terbit (P) dan belum
     * dibuatkan INVOICE aktif. Jurnal SALESX POSTED tidak wajib ada
     * (ditampilkan bila tersedia).
     */
    public function q_list_penjualan_proforma($branch = '', $customer = '', $search = '')
    {
        $sql = "
            SELECT
                BTRIM(p.docno)       AS docno,
                p.docdate,
                BTRIM(p.cabang)      AS cabang,
                UPPER(BTRIM(p.status)) AS status,
                BTRIM(p.kdcustomer)  AS kdcustomer,
                COALESCE(NULLIF(BTRIM(c.nmcustomer), ''), BTRIM(p.nmcustomer), '') AS nmcustomer,
                p.dpp,
                p.jumlahpajak,
                p.total,
                COALESCE(j.jurnalno, '') AS jurnalno,
                COALESCE(NULLIF(BTRIM(p.customerdestination), ''), NULLIF(BTRIM(so.customerdestination), ''), '') AS customerdestination,
                COALESCE(NULLIF(BTRIM(so.customerdestination_addr), ''), '') AS customerdestination_addr,
                COALESCE(NULLIF(BTRIM(p.trader), ''), NULLIF(BTRIM(so.trader), ''), '') AS trader,
                COALESCE(NULLIF(BTRIM(so.trader_addr), ''), '') AS trader_addr,
                COALESCE(NULLIF(BTRIM(p.enduser), ''), NULLIF(BTRIM(so.enduser), ''), '') AS enduser,
                COALESCE(NULLIF(BTRIM(so.enduser_addr), ''), '') AS enduser_addr
            FROM sc_trx.penjualan p
            LEFT JOIN sc_mst.customer c
                   ON BTRIM(c.kdcustomer) = BTRIM(p.kdcustomer)
            /* Referensi SO (trader / customer destination / end user) milik Penjualan */
            LEFT JOIN sc_trx.salesorder so
                   ON BTRIM(so.docno) = COALESCE(
                        NULLIF(BTRIM(p.docnoso), ''),
                        (SELECT BTRIM(d.docnoso)
                           FROM sc_trx.penjualan_dtl d
                          WHERE BTRIM(d.docno) = BTRIM(p.docno)
                            AND COALESCE(BTRIM(d.docnoso), '') <> ''
                          ORDER BY d.idurut
                          LIMIT 1))
            LEFT JOIN LATERAL (
                SELECT BTRIM(jh.uniqueid) AS jurnalno
                FROM sc_trx.transaction_dt td
                JOIN sc_trx.jurnal_hd jh
                  ON BTRIM(jh.source_uniqueid) = BTRIM(td.uniqueid)
                WHERE BTRIM(td.docno) = BTRIM(p.docno)
                  AND BTRIM(td.journal_type) = 'SALESX'
                  AND BTRIM(jh.status) = 'POSTED'
                ORDER BY jh.id DESC
                LIMIT 1
            ) j ON TRUE
            WHERE BTRIM(p.status) IN ('A', 'F', 'P')
              /* Penjualan sudah dibuatkan INVOICE final + masih ada detailnya.
                 Draft (E) yang detailnya sudah dihapus TIDAK lagi mengunci
                 Penjualan, sehingga bisa ditarik ulang. */
              AND NOT EXISTS (
                    SELECT 1
                      FROM sc_trx.proforma pr
                     WHERE BTRIM(pr.docnopjo) = BTRIM(p.docno)
                       AND UPPER(BTRIM(pr.jnsinvoice)) = 'INVOICE'
                       AND BTRIM(pr.status) IN ('E', 'F', 'P')
                       AND (
                            BTRIM(pr.status) IN ('F', 'P')
                            OR EXISTS (
                                SELECT 1 FROM sc_trx.proformadtl pd
                                 WHERE BTRIM(pd.docno) = BTRIM(pr.docno)
                           )
                       )
              )
              AND NOT EXISTS (
                    SELECT 1
                      FROM sc_tmp.proforma pr
                     WHERE BTRIM(pr.docnopjo) = BTRIM(p.docno)
                       AND UPPER(BTRIM(pr.jnsinvoice)) = 'INVOICE'
                       AND BTRIM(pr.status) IN ('E', 'F', 'P')
                       AND EXISTS (
                            SELECT 1 FROM sc_tmp.proformadtl pd
                             WHERE BTRIM(pd.docno) = BTRIM(pr.docno)
                       )
              )
        ";

        $params = [];

        if ($branch !== '') {
            $sql .= " AND BTRIM(p.cabang) = ?";
            $params[] = $branch;
        }

        if ($customer !== '') {
            $sql .= " AND BTRIM(p.kdcustomer) = ?";
            $params[] = $customer;
        }

        if ($search !== '') {
            $sql .= " AND (UPPER(p.docno) LIKE ? OR UPPER(COALESCE(p.keterangan, '')) LIKE ? OR UPPER(COALESCE(p.nmcustomer, '')) LIKE ?)";
            $params[] = '%' . strtoupper($search) . '%';
            $params[] = '%' . strtoupper($search) . '%';
            $params[] = '%' . strtoupper($search) . '%';
        }

        $sql .= " ORDER BY p.docno ASC";

        return $this->db->query($sql, $params)->getResult();
    }

    public function q_penjualan_proforma_header($docno)
    {
        $sql = "
            SELECT
                BTRIM(p.docno)       AS docno,
                p.docdate,
                BTRIM(p.cabang)      AS cabang,
                BTRIM(p.kdcustomer)  AS kdcustomer,
                COALESCE(NULLIF(BTRIM(c.nmcustomer), ''), BTRIM(p.nmcustomer), '') AS nmcustomer,
                COALESCE(NULLIF(BTRIM(p.alamatcustomer), ''), BTRIM(c.alamat_kantor), '') AS address,
                COALESCE(NULLIF(BTRIM(c.phone), ''), '') AS phone,
                COALESCE(NULLIF(BTRIM(c.fax), ''), '') AS fax,
                COALESCE(NULLIF(BTRIM(c.cp), ''), '') AS up,
                BTRIM(p.idtax)       AS idtax,
                BTRIM(p.isinclusive) AS isinclusive,
                BTRIM(p.currcode)    AS currcode,
                p.kurs,
                p.dpp,
                p.jumlahpajak,
                p.total,
                j.jurnalno,
                COALESCE(NULLIF(BTRIM(p.keterangan), ''), '') AS keterangan,
                COALESCE(NULLIF(BTRIM(p.customerdestination), ''), NULLIF(BTRIM(so.customerdestination), ''), '') AS customerdestination,
                COALESCE(NULLIF(BTRIM(so.customerdestination_addr), ''), '') AS customerdestination_addr,
                COALESCE(NULLIF(BTRIM(p.trader), ''), NULLIF(BTRIM(so.trader), ''), '') AS trader,
                COALESCE(NULLIF(BTRIM(so.trader_addr), ''), '') AS trader_addr,
                COALESCE(NULLIF(BTRIM(p.enduser), ''), NULLIF(BTRIM(so.enduser), ''), '') AS enduser,
                COALESCE(NULLIF(BTRIM(so.enduser_addr), ''), '') AS enduser_addr
            FROM sc_trx.penjualan p
            LEFT JOIN sc_mst.customer c
                   ON BTRIM(c.kdcustomer) = BTRIM(p.kdcustomer)
            /* Referensi SO (trader / customer destination / end user) milik Penjualan */
            LEFT JOIN sc_trx.salesorder so
                   ON BTRIM(so.docno) = COALESCE(
                        NULLIF(BTRIM(p.docnoso), ''),
                        (SELECT BTRIM(d.docnoso)
                           FROM sc_trx.penjualan_dtl d
                          WHERE BTRIM(d.docno) = BTRIM(p.docno)
                            AND COALESCE(BTRIM(d.docnoso), '') <> ''
                          ORDER BY d.idurut
                          LIMIT 1))
            LEFT JOIN LATERAL (
                SELECT BTRIM(jh.uniqueid) AS jurnalno
                FROM sc_trx.transaction_dt td
                JOIN sc_trx.jurnal_hd jh
                  ON BTRIM(jh.source_uniqueid) = BTRIM(td.uniqueid)
                WHERE BTRIM(td.docno) = BTRIM(p.docno)
                  AND BTRIM(td.journal_type) = 'SALESX'
                  AND BTRIM(jh.status) = 'POSTED'
                ORDER BY jh.id DESC
                LIMIT 1
            ) j ON TRUE
            WHERE BTRIM(p.docno) = ?
              AND BTRIM(p.status) IN ('A', 'F', 'P')
            LIMIT 1
        ";

        return $this->db->query($sql, [$docno])->getRowArray();
    }

    public function q_penjualan_proforma_dtl($docno)
    {
        return $this->db->query("
            SELECT
                d.idurut,
                BTRIM(d.uniqueid) AS uniqueid,
                BTRIM(d.idbarang) AS idbarang,
                BTRIM(d.nmbarang) AS nmbarang,
                BTRIM(d.unit) AS unit,
                d.qty,
                d.harga,
                d.multidisc,
                d.nilai,
                d.nilaikonversi,
                d.nilaipajak,
                BTRIM(d.idtax) AS idtax,
                BTRIM(d.idgudang) AS idgudang,
                BTRIM(d.idspec) AS idspec,
                d.description,
                BTRIM(COALESCE(d.docnoso, '')) AS docnoso,
                BTRIM(COALESCE(d.uniqueidso, '')) AS uniqueidso,
                /* Keterangan (nama barang PO) dari detail Sales Order terkait */
                BTRIM(COALESCE(so.nameitemcust, '')) AS nameitemcust,
                BTRIM(COALESCE(so.nmbarang, '')) AS nmbarangso
            FROM sc_trx.penjualan_dtl d
            LEFT JOIN LATERAL (
                SELECT BTRIM(sod.nameitemcust) AS nameitemcust,
                       BTRIM(sod.nmbarang) AS nmbarang
                  FROM sc_trx.salesorder_dtl sod
                 WHERE (
                        BTRIM(COALESCE(d.uniqueidso, '')) <> ''
                        AND BTRIM(sod.uniqueid) = BTRIM(d.uniqueidso)
                       )
                    OR (
                        BTRIM(COALESCE(d.docnoso, '')) <> ''
                        AND BTRIM(sod.docno) = BTRIM(d.docnoso)
                        AND BTRIM(sod.idbarang) = BTRIM(d.idbarang)
                       )
                 ORDER BY (BTRIM(sod.uniqueid) = BTRIM(COALESCE(d.uniqueidso, ''))) DESC,
                          sod.idurut
                 LIMIT 1
            ) so ON TRUE
            WHERE BTRIM(d.docno) = ?
            ORDER BY d.idurut
        ", [$docno])->getResult();
    }

    public function q_proforma_by_pjo($docnopjo, $jnsinvoice = 'INVOICE')
    {
        $sql = "
            SELECT docno, status, jnsinvoice, docnopjo
            FROM sc_tmp.proforma
            WHERE BTRIM(docnopjo) = ?
              AND UPPER(BTRIM(jnsinvoice)) = UPPER(?)
              AND BTRIM(status) IN ('E','F','P')
            UNION ALL
            SELECT docno, status, jnsinvoice, docnopjo
            FROM sc_trx.proforma
            WHERE BTRIM(docnopjo) = ?
              AND UPPER(BTRIM(jnsinvoice)) = UPPER(?)
              AND BTRIM(status) IN ('E','F','P')
            LIMIT 1
        ";

        return $this->db->query($sql, [$docnopjo, $jnsinvoice, $docnopjo, $jnsinvoice])->getRowArray();
    }

    public function q_customer_proforma($kdcustomer)
    {
        return $this->db->query("
            SELECT
                BTRIM(kdcustomer) AS kdcustomer,
                nmcustomer,
                COALESCE(alamat_kantor, '') AS alamat_kantor,
                COALESCE(phone, '') AS phone,
                COALESCE(fax, '') AS fax,
                COALESCE(cp, '') AS cp
            FROM sc_mst.customer
            WHERE BTRIM(kdcustomer) = ?
            LIMIT 1
        ", [$kdcustomer])->getRowArray();
    }

}
