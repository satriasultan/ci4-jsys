<?php

namespace App\Models\Master;

use CodeIgniter\Model;

class M_Customer extends Model
{

    /* PERANGKAT */
    var $customer_view = "(select a.*, 
    b.namaprov, 
    c.namakotakab, 
    d.namakec, 
    e.namakeldesa,
    f.nmmarket
    from sc_mst.customer a 
    left outer join sc_mst.provinsi b on a.provinsi_kantor=b.kodeprov
    left outer join sc_mst.kotakab c on a.kota_kantor=c.kodekotakab
    left outer join sc_mst.kec d on a.kec_kantor=d.kodekec
    left outer join sc_mst.keldesa e on a.kel_kantor=e.kodekeldesa
    left outer join sc_mst.market f on a.idmarket=f.idmarket
    where COALESCE(status,'') = 'F') as x";
    var $customer_view_column = array('kdcustomer', 'customertype', 'nmcustomer','alamat_kantor','namakotakab','namaprov','nmmarket','npwp','plafon','jthtempo','phone','cp');
    var $customer_view_order = array("createddate" => 'desc'); // default order
    private function _get_query_t_customer()
    {
        // $cek = $this->qauthorization(" and username='$nama' and level_1='YES'")->getNumRows();
        $builder = $this->db->table($this->customer_view);
        //$builder->where(array('grouptype ' => 'CIT'));

        $customertype = isset($_POST['customertype']) ? strtoupper(trim($_POST['customertype'])) : '';
        if ($customertype !== '') {
            $builder->where('TRIM(customertype)', $customertype);
        }

        // $tglrange = $this->request->getPost('tglrange');
        // if (!empty($tglrange)) {
        //     $dates = explode(' - ', $tglrange);
        //     if (count($dates) == 2) {
        //         $start = \DateTime::createFromFormat('d-m-Y', trim($dates[0]))->format('Y-m-d');
        //         $end   = \DateTime::createFromFormat('d-m-Y', trim($dates[1]))->format('Y-m-d');
        //         $builder->where("docdate BETWEEN '{$start}' AND '{$end}'");
        //     }
        // }

        // $status_filter = $this->request->getPost('status_filter');
        // if ($status_filter !== 'ALL') {
        //     $builder->where('trim(x.status)', $status_filter);
        // }

        $i = 0;
        foreach ($this->customer_view_column as $item)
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

                if(count($this->customer_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->customer_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->customer_view_order))
        {
            $order = $this->customer_view_order;
            foreach ($order as $key => $item){
                $builder->orderBy($key, $item);
            }
        }
        return $builder;
    }


    function get_t_customer_view(){
        $builder = $this->_get_query_t_customer();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_customer_view_count_filtered()
    {
        $builder = $this->_get_query_t_customer();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_customer_view_count_all()
    {
        $builder = $this->_get_query_t_customer();
        return $builder->countAllResults();
    }
    public function get_t_customer_view_by_id($id)
    {
        $builder = $this->_get_query_t_customer();
        $builder->where('id',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    public function q_mstcustomer($param){
        return $this->db->query("select * from 
(select a.* from sc_mst.customer a
) as x where id is not null $param ");
    }

    /* =========================================================
     * KODE CUSTOMER OTOMATIS PER CUSTOMERTYPE
     * Format: PREFIX + nomor urut 4 digit (contoh C0001, CD0001)
     * ========================================================= */
    public function q_max_nomor_kdcustomer($customertype, $prefix)
    {
        $start = strlen($prefix) + 1;

        return $this->db->query(
            "select coalesce(max(cast(substring(trim(kdcustomer) from {$start}) as integer)), 0) as nomor
             from sc_mst.customer
             where upper(trim(coalesce(customertype, 'CUSTOMER'))) = ?
               and trim(coalesce(kdcustomer, '')) ~ ?",
            [strtoupper(trim((string) $customertype)), '^' . $prefix . '[0-9]+$']
        );
    }

    public function q_cek_kdcustomer($kdcustomer)
    {
        return $this->db->query(
            "select count(*) as jumlah
             from sc_mst.customer
             where upper(trim(coalesce(kdcustomer, ''))) = ?",
            [strtoupper(trim((string) $kdcustomer))]
        );
    }

    public function q_customer_by_name_type($customertype, $nmcustomer)
    {
        return $this->db->query(
            "select trim(kdcustomer) as kdcustomer,
                    trim(nmcustomer) as nmcustomer,
                    trim(coalesce(alamat_kantor, '')) as alamat_kantor,
                    trim(coalesce(grade, '')) as grade,
                    coalesce(jthtempo, 0) as jthtempo,
                    upper(trim(coalesce(customertype, 'CUSTOMER'))) as customertype
             from sc_mst.customer
             where upper(trim(coalesce(customertype, 'CUSTOMER'))) = ?
               and upper(trim(coalesce(nmcustomer, ''))) = ?
               and coalesce(trim(status), '') != 'D'
             order by id asc",
            [strtoupper(trim((string) $customertype)), strtoupper(trim((string) $nmcustomer))]
        );
    }


    /* CEK TRANSAKSI CUSTOMER (PROTEKSI HAPUS) */
    public function q_cek_customer_transaksi($kdcustomer)
    {
        $kd = trim((string) $kdcustomer);
        if ($kd === '') {
            return null;
        }

        $sources = array(
            'sc_trx.salesorder'        => 'Sales Order',
            'sc_trx.proforma'          => 'Proforma',
            'sc_trx.penjualan'         => 'Penjualan',
            'sc_trx.deliveryorder'     => 'Delivery Order',
            'sc_trx.suratjalan'        => 'Surat Jalan',
            'sc_trx.umt'               => 'UMT',
            'sc_trx.penerimaankb'      => 'Penerimaan KB',
            'sc_trx.workingorder_mst'  => 'Working Order',
            'sc_trx.ar_hd'             => 'AR',
            'sc_trx.transaction_dt'    => 'Jurnal Transaksi',
            'sc_im.ar_opening_piutang' => 'Saldo Awal AR',
        );

        foreach ($sources as $table => $modul) {
            $row = $this->db->table($table)
                ->where('TRIM(kdcustomer)', $kd)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (!empty($row)) {
                return array('modul' => $modul, 'table' => $table);
            }
        }

        return null;
    }


}

?>