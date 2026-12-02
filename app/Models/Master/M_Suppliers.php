<?php

namespace App\Models\Master;

use CodeIgniter\Model;

class M_Suppliers extends Model
{

    /* PERANGKAT */
    var $suppliers_view = "(select a.*,
    b.namaprov, 
    c.namakotakab,
    f.nmmarket,
    case when exists (select 1 from sc_trx.po p where p.kdsupplier = a.kdsupplier) then 'YES' else 'NO' end as haspo
    from sc_mst.mstsupplier a 
    left outer join sc_mst.provinsi b on a.idprovinsi=b.kodeprov
    left outer join sc_mst.kotakab c on a.idkota=c.kodekotakab
    left outer join sc_mst.market f on a.idmarket=f.idmarket
    where COALESCE(status,'') = 'F') as x";
    var $suppliers_view_column = array('kdsupplier', 'nmsupplier','alamat','namakotakab','namaprov','nmmarket','npwp','plafon','jthtempo','phone','cp','pkp_non_pkp','currency','import_local','status');
    var $suppliers_view_order = array("createddate" => 'desc'); // default order
    private function _get_query_t_suppliers()
    {
        // $cek = $this->qauthorization(" and username='$nama' and level_1='YES'")->getNumRows();
        $builder = $this->db->table($this->suppliers_view);

        $i = 0;
        foreach ($this->suppliers_view_column as $item)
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

                if(count($this->suppliers_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            // column index 0 = No. and index 1 = Action, they are not part of suppliers_view_column
            $order_index = (int) $_POST['order']['0']['column'] - 2;
            if (isset($this->suppliers_view_column[$order_index])){
                $builder->orderBy($this->suppliers_view_column[$order_index], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->suppliers_view_order))
        {
            $order = $this->suppliers_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_suppliers_view(){
        $builder = $this->_get_query_t_suppliers();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_suppliers_view_count_filtered()
    {
        $builder = $this->_get_query_t_suppliers();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_suppliers_view_count_all()
    {
        $builder = $this->_get_query_t_suppliers();
        return $builder->countAllResults();
    }
    public function get_t_suppliers_view_by_id($id)
    {
        $builder = $this->_get_query_t_suppliers();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    public function q_mstsuppliers($param){
        return $this->db->query("select * from 
(select a.* from sc_mst.mstsupplier a
) as x where id is not null $param ");
    }

    /* CEK PEMAKAIAN SUPPLIER PADA TRANSAKSI PURCHASE ORDER (PO) */
    public function q_cek_supplier_po($kdsupplier){
        $kd = trim((string) $kdsupplier);
        if ($kd === '') {
            return null;
        }
        return $this->db->table('sc_trx.po')
            ->select('docno, docdate, status')
            ->where('kdsupplier', $kd)
            ->orderBy('docdate', 'desc')
            ->limit(1)
            ->get()
            ->getRowArray();
    }

}

?>