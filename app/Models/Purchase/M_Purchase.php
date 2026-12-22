<?php

namespace App\Models\Purchase;

use CodeIgniter\Model;

class M_Purchase extends Model
{
    //PP

    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_pp_view = "sc_trx.pp";
    var $t_pp_view_column = array('docno','docref','description');
    var $t_pp_view_order = array("docname" => 'desc'); // default order

    /** Cache hasil pemeriksaan kolom: 'skema.tabel.kolom' => bool. */
    private $columnCache = [];

    /**
     * Cek apakah sebuah kolom benar-benar ada di database.
     *
     * Dipakai untuk fitur opsional yang bergantung pada patch DB
     * (mis. kolom idurut_view pada sc_tmp.lpb_dtl / sc_trx.lpb_dtl),
     * sehingga aplikasi tetap jalan walau patch belum dipasang.
     *
     * Nama tabel boleh memakai nama skema: 'sc_tmp.lpb_dtl' atau 'lpb_dtl'.
     * Bila skema tidak disebut, dicari pada skema aktif koneksi.
     */
    public function has_column(string $table, string $column): bool
    {
        $table  = trim($table);
        $column = strtolower(trim($column));

        if ($table === '' || $column === '') {
            return false;
        }

        $schema = null;
        if (strpos($table, '.') !== false) {
            [$schema, $table] = explode('.', $table, 2);
            $schema = strtolower(trim($schema, " \t\n\r\0\x0B\""));
        }

        $table = strtolower(trim($table, " \t\n\r\0\x0B\""));
        $key   = ($schema ?? '') . '.' . $table . '.' . $column;

        if (array_key_exists($key, $this->columnCache)) {
            return $this->columnCache[$key];
        }

        $sql   = "SELECT 1
                    FROM information_schema.columns
                   WHERE table_name = ?
                     AND column_name = ?";
        $binds = [$table, $column];

        if ($schema !== null && $schema !== '') {
            $sql    .= " AND table_schema = ?";
            $binds[] = $schema;
        } else {
            $sql .= " AND table_schema = ANY (current_schemas(false))";
        }

        $sql .= " LIMIT 1";

        try {
            $found = $this->db->query($sql, $binds)->getRowArray() !== null;
        } catch (\Throwable $e) {
            log_message('error', 'CEK KOLOM ' . $key . ' GAGAL: ' . $e->getMessage());
            $found = false;
        }

        $this->columnCache[$key] = $found;

        return $found;
    }

    private function _get_query_t_pp()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_pp_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_pp_view_column as $mrp)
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

                if(count($this->t_pp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_pp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_pp_view_order))
        {
            $order = $this->t_pp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_pp_view(){
        $builder = $this->_get_query_t_pp();
        ////$this->_get_query_t_pp();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_pp_view_count_filtered()
    {
        $builder = $this->_get_query_t_pp();
        ////$this->_get_query_t_pp();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_pp_view_count_all()
    {
        $builder = $this->_get_query_t_pp();
        return $builder->countAllResults();
    }
    public function get_t_pp_view_by_id($id)
    {
        $builder = $this->_get_query_t_pp();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_pp_dtl_view = "sc_trx.pp_dtl";
    var $t_pp_dtl_view_column = array('idurut','idbarang','nmbarang','unit','qty','descriptionpo');
    var $t_pp_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_pp_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_pp_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_pp_dtl_view_column as $mrp)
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

                if(count($this->t_pp_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_pp_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            } else {
                // urutan manual detail (idurut_view), fallback urutan input
                $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
                $builder->orderBy('idurut', 'asc');
            }
        }
        else if(isset($this->t_pp_dtl_view_order))
        {
            $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
            $builder->orderBy('idurut', 'asc');
        }
        return $builder;
    }


    function get_t_pp_dtl_view($docnoParam){
        $builder = $this->_get_query_t_pp_dtl($docnoParam);
        ////$this->_get_query_t_pp_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_pp_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_pp_dtl($docnoParam);
        ////$this->_get_query_t_pp_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_pp_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_pp_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_pp_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_pp_dtl($docnoParam);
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

    public function q_pp_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.pp where docno is not null $param");
    }

    public function q_pp_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.pp_dtl where docno is not null $param order by idurut desc");
    }

    /**
     * Baris detail draft PP (sc_tmp.pp_dtl) untuk grid inline halaman INPUT PP.
     * Dibaca apa adanya (tanpa enkripsi DataTables) agar bisa dirender client-side.
     */
    public function q_pp_dtl_temp_grid()
    {
        $session = \Config\Services::session();
        $nama    = trim((string) $session->get('nama'));

        return $this->db->table('sc_tmp.pp_dtl')
            ->select('idurut, docno, idbarang, nmbarang, batch, capexno, unit, qty, description')
            ->where('inputby', $nama)
            // urutan manual (tombol ▲ / ▼) memakai idurut_view; baris lama
            // yang idurut_view-nya masih NULL tetap terurut memakai idurut
            ->orderBy('COALESCE(idurut_view, idurut)', 'asc', false)
            ->orderBy('idurut', 'asc')
            ->get()
            ->getResultArray();
    }

    /**
     * Urutan detail draft PP milik user (dipakai tombol ▲ / ▼).
     * Urutan sama dengan grid: idurut_view, fallback idurut.
     */
    public function get_pp_dtl_temp_order($nama)
    {
        return $this->db->query(
            "SELECT idurut
               FROM sc_tmp.pp_dtl
              WHERE TRIM(inputby) = ?
              ORDER BY COALESCE(idurut_view, idurut) ASC, idurut ASC",
            [trim((string) $nama)]
        )->getResultArray();
    }


    public function q_pp_master($param)
    {
        return $this->db->query("select * from sc_trx.pp where docno is not null $param");
    }

    public function q_pp_dtl($param)
    {
        return $this->db->query("select * from sc_trx.pp_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_pp_dtl_temp_view = "sc_tmp.pp_dtl";
    /* kolom yang ikut dicari pada kotak search grid detail PP
       (WAJIB nama kolom yang benar-benar ada di sc_tmp.pp_dtl) */
    var $t_pp_dtl_temp_view_column = array(
        'idbarang', 'nmbarang', 'batch', 'capexno', 'unit', 'qty', 'description',
    );
    /* pemetaan index kolom DataTables -> kolom sc_tmp.pp_dtl (untuk ORDER BY)
       index 0 = kolom checkbox (tidak diurutkan) */
    var $t_pp_dtl_temp_order_column = array(
        1 => 'idbarang',
        2 => 'nmbarang',
        3 => 'batch',
        4 => 'capexno',
        5 => 'unit',
        6 => 'qty',
        7 => 'description',
    );
    var $t_pp_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_pp_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_pp_dtl_temp_view);

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");

        $keyword = trim((string) ($_POST['search']['value'] ?? ''));

        if ($keyword !== '') // if datatable send POST for search
        {
            $builder->groupStart(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.

            foreach ($this->t_pp_dtl_temp_view_column as $mrp)
            {
                $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($keyword));
            }

            $builder->groupEnd(); //close bracket
        }

        // ORDER BY : hanya kolom yang benar-benar ada di tabel
        if (isset($_POST['order'][0]['column'])) {

            $columnIndex = (int) $_POST['order'][0]['column'];
            $direction   = strtolower($_POST['order'][0]['dir'] ?? 'asc');

            if (
                isset($this->t_pp_dtl_temp_order_column[$columnIndex]) &&
                in_array($direction, ['asc', 'desc'], true)
            ) {
                $builder->orderBy($this->t_pp_dtl_temp_order_column[$columnIndex], $direction);
            }
        }

        // default / tie-breaker : urutan manual detail (idurut_view) lalu urutan input
        // COALESCE dipakai agar baris lama yang idurut_view-nya masih NULL tetap terurut
        $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
        $builder->orderBy('idurut', 'asc');

        return $builder;
    }


    function get_t_pp_dtl_temp_view($docno){
        $builder = $this->_get_query_t_pp_dtl_temp($docno);
        ////$this->_get_query_t_pp_dtl_temp($docno);
        $length = $_POST['length'] ?? -1;
        if($length != -1)
            $builder->limit((int) $length, (int) ($_POST['start'] ?? 0));
        $query = $builder->get();
        return $query->getResult();
    }


    function t_pp_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_pp_dtl_temp($docno);
        ////$this->_get_query_t_pp_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_pp_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_pp_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_pp_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_pp_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_pp_view = "sc_trx.pp";
    var $t_front_pp_view = "(select a.*, 
    b.nmbranch,
    z.uraian as status_desc
    from sc_trx.pp a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.1'
    ) as x";
    var $t_front_pp_view_column = array('docno','docdate','pemohon','keterangan','nmbranch','status_desc');
    var $t_front_pp_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_pp()
    {
        $this->session = \Config\Services::session();
        $this->request = \Config\Services::request();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_pp_view);
        // $builder->join(
        //     "(SELECT DISTINCT ON (kdtrx) kdtrx, uraian
        //     FROM sc_mst.trxtype
        //     WHERE jenistrx = 'I.P.A.2'
        //     ORDER BY kdtrx, uraian DESC) AS trx",
        //     "COALESCE(x.status, '') = COALESCE(trx.kdtrx, '')",
        //     "left"
        // );
        $builder->select("x.*");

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
        // $builder->where('inputby', $nama);

        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_pp_view_column as $mrpgroup)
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

                if(count($this->t_front_pp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_pp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_pp_view_order))
        {
            $order = $this->t_front_pp_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_pp_view(){
        $builder = $this->_get_query_front_pp();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_pp_view_count_filtered()
    {
        $builder = $this->_get_query_front_pp();
        ////$this->_get_query_t_pp();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_pp_view_count_all()
    {
        $builder = $this->_get_query_front_pp();
        return $builder->countAllResults();
    }
    public function get_t_front_pp_view_by_id($id)
    {
        $builder = $this->_get_query_front_pp();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }






    /* UNTUK LIST DEPAN */
    // var $t_front_pp_apprv_view = "sc_trx.pp";
    var $t_front_pp_apprv_view = "(select a.*, 
    b.nmbranch,
    z.uraian as status_desc
    from sc_trx.pp a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.1'
    where z.uraian != 'APPROVED' and z.uraian != 'DITARIK PO' and z.uraian != 'CETAK/PRINT' and z.uraian != 'VOID PP' and z.uraian != 'CANCELED') as x";
    var $t_front_pp_apprv_view_column = array('docno','docdate','pemohon','keterangan','nmbranch','status_desc');
    var $t_front_pp_apprv_view_order = array('docno' => 'asc'); // default order


    /** Peta base kode role baru -> kddept (role UMUM/MANAGER). */
    private function _pp_apprv_role_dept_map()
    {
        return array(
            'QC'   => 'QC',
            'SH'   => 'SH',
            'FA'   => 'FA',
            'M1'   => 'M1',
            'M2'   => 'M2',
            'SM'   => 'SM',
            'RM'   => 'RM',
            'PPIC' => 'PP',
            'PC'   => 'PC',
            'MK'   => 'MK',
            'IRGA' => 'GA',
            'SO'   => 'SO',
            'D1'   => 'D1',
            'D2'   => 'D2',
            'EV'   => 'EV',
            'HC'   => 'HC',
            'EN'   => 'EN',
            'IT'   => 'IT',
        );
    }

    /**
     * Dept penonton daftar approval PP.
     *   - PCU / PCM : null  -> purchasing melihat semua PP (view only)
     *   - role *U/*M: dept sesuai base role (SHU/SHM -> SH, IRGAU/IRGAM -> GA, ...)
     *   - role lain : null  -> tanpa filter (kompatibilitas role lama/admin)
     */
    public function dept_approver_pp($roleid)
    {
        $role = strtoupper(trim((string) $roleid));

        if ($role === '' || in_array($role, array('PCU', 'PCM'), true)) {
            return null;
        }

        $base = preg_replace('/[UMA]$/', '', $role);
        $map  = $this->_pp_apprv_role_dept_map();

        return isset($map[$base]) ? $map[$base] : null;
    }

    /**
     * Dept pembuat PP berdasarkan inputby (NIK).
     * PP lama (inputby = username WinAcc) tidak terpetakan -> null.
     */
    public function dept_pembuat_pp($inputby)
    {
        $inputby = trim((string) $inputby);
        if ($inputby === '') {
            return null;
        }

        $row = $this->db->query(
            "select trim(kddept) as dept from sc_mst.user where trim(nik) = ? limit 1",
            array($inputby)
        )->getRowArray();

        $dept = $row ? trim((string) $row['dept']) : '';

        return ($dept === '') ? null : $dept;
    }

    /**
     * Terapkan filter daftar approval PP sesuai dept penonton.
     * Diabaikan bila dept null (mis. PCU/PCM yang melihat semua).
     */
    private function _apply_pp_apprv_scope($builder)
    {
        $session = \Config\Services::session();
        $dept    = $this->dept_approver_pp($session->get('roleid'));

        if ($dept === null) {
            return;
        }

        $builder->where(
            "exists (
                select 1
                  from sc_mst.user cu
                 where trim(cu.nik) = trim(x.inputby)
                   and trim(cu.kddept) = " . $this->db->escape($dept) . "
             )",
            null,
            false
        );
    }
    private function _get_query_front_pp_apprv()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_pp_apprv_view);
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
        // filter daftar approval sesuai departemen penonton (PCU/PCM lihat semua)
        $this->_apply_pp_apprv_scope($builder);
        $i = 0;

        //$builder->where("docno = '$nama'");
        foreach ($this->t_front_pp_apprv_view_column as $mrpgroup)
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

                if(count($this->t_front_pp_apprv_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_pp_apprv_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_pp_apprv_view_order))
        {
            $order = $this->t_front_pp_apprv_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_pp_apprv_view(){
        $builder = $this->_get_query_front_pp_apprv();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_pp_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_pp_apprv();
        ////$this->_get_query_t_pp();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_pp_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_pp_apprv();
        return $builder->countAllResults();
    }

    /**
     * Hitung jumlah PP yang masih "Belum Approve" tanpa bergantung pada
     * parameter Datatable ($_POST search/order). Dipakai untuk mengisi badge
     * #pending-count langsung dari server saat halaman list di-render.
     */
    public function count_pending_pp_apprv()
    {
        $builder = $this->db->table($this->t_front_pp_apprv_view);
        $this->_apply_pp_apprv_scope($builder);
        return $builder->countAllResults();
    }
    public function get_t_front_pp_apprv_view_by_id($id)
    {
        $builder = $this->_get_query_front_pp_apprv();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }












    // =============================== VOID PP ============================================================




    //VOID PP

    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_voidpp_view = "sc_trx.voidpp";
    var $t_voidpp_view_column = array('docno','docref','description');
    var $t_voidpp_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_voidpp()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_voidpp_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_voidpp_view_column as $mrp)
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

                if(count($this->t_voidpp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_voidpp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_voidpp_view_order))
        {
            $order = $this->t_voidpp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_voidpp_view(){
        $builder = $this->_get_query_t_voidpp();
        ////$this->_get_query_t_voidpp();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_voidpp_view_count_filtered()
    {
        $builder = $this->_get_query_t_voidpp();
        ////$this->_get_query_t_voidpp();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_voidpp_view_count_all()
    {
        $builder = $this->_get_query_t_voidpp();
        return $builder->countAllResults();
    }
    public function get_t_voidpp_view_by_id($id)
    {
        $builder = $this->_get_query_t_voidpp();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_voidpp_dtl_view = "sc_trx.voidpp_dtl";
    var $t_voidpp_dtl_view_column = array('idurut','idbarang','nmbarang','unit','qty','descriptionpo');
    var $t_voidpp_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_voidpp_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_voidpp_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_voidpp_dtl_view_column as $mrp)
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

                if(count($this->t_voidpp_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_voidpp_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_voidpp_dtl_view_order))
        {
            $order = $this->t_voidpp_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_voidpp_dtl_view($docnoParam){
        $builder = $this->_get_query_t_voidpp_dtl($docnoParam);
        ////$this->_get_query_t_voidpp_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_voidpp_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_voidpp_dtl($docnoParam);
        ////$this->_get_query_t_voidpp_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_voidpp_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_voidpp_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_voidpp_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_voidpp_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_voidpp_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.voidpp where docno is not null $param");
    }

    public function q_voidpp_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.voidpp_dtl where docno is not null $param order by idurut desc");
    }

    /**
     * Baris detail draft Void PP untuk grid inline (JSON, tanpa enkripsi DataTables).
     */
    public function q_voidpp_dtl_temp_grid()
    {
        $session = \Config\Services::session();
        $nama    = trim((string) $session->get('nama'));

        return $this->db->table('sc_tmp.voidpp_dtl')
            ->select('idurut, docno, docnopp, idbarang, nmbarang, uniqueid, capexno, unit, qty, description')
            ->where('inputby', $nama)
            ->orderBy('idurut', 'asc')
            ->get()
            ->getResultArray();
    }


    public function q_voidpp_master($param)
    {
        return $this->db->query("select * from sc_trx.voidpp where docno is not null $param");
    }

    public function q_voidpp_dtl($param)
    {
        return $this->db->query("select * from sc_trx.voidpp_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_voidpp_dtl_temp_view = "sc_tmp.voidpp_dtl";
    var $t_voidpp_dtl_temp_view_column = array('idurut','idbarang','nmbarang','unit','qty','descriptionpo');
    var $t_voidpp_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_voidpp_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_voidpp_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_voidpp_dtl_temp_view_column as $mrp)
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

                if(count($this->t_voidpp_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_voidpp_dtl_temp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_voidpp_dtl_temp_view_order))
        {
            $order = $this->t_voidpp_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_voidpp_dtl_temp_view($docno){
        $builder = $this->_get_query_t_voidpp_dtl_temp($docno);
        ////$this->_get_query_t_voidpp_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_voidpp_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_voidpp_dtl_temp($docno);
        ////$this->_get_query_t_voidpp_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_voidpp_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_voidpp_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_voidpp_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_voidpp_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_voidpp_view = "sc_trx.voidpp";
    var $t_front_voidpp_view = "(select a.*, 
    b.nmbranch,
    z.uraian as status_desc
    from sc_trx.voidpp a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.2') as x";
    var $t_front_voidpp_view_column = array('docno','docdate','pemohon','keterangan','nmbranch','status_desc');
    var $t_front_voidpp_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_voidpp()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_voidpp_view);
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
        foreach ($this->t_front_voidpp_view_column as $mrpgroup)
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

                if(count($this->t_front_voidpp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_voidpp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_voidpp_view_order))
        {
            $order = $this->t_front_voidpp_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_voidpp_view(){
        $builder = $this->_get_query_front_voidpp();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_voidpp_view_count_filtered()
    {
        $builder = $this->_get_query_front_voidpp();
        ////$this->_get_query_t_voidpp();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_voidpp_view_count_all()
    {
        $builder = $this->_get_query_front_voidpp();
        return $builder->countAllResults();
    }
    public function get_t_front_voidpp_view_by_id($id)
    {
        $builder = $this->_get_query_front_voidpp();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }





    // ================================== PO ====================================



    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_po_view = "sc_trx.po";
    var $t_po_view_column = array('docno','docref','description');
    var $t_po_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_po()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_po_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_po_view_column as $mrp)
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

                if(count($this->t_po_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_po_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_po_view_order))
        {
            $order = $this->t_po_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_po_view(){
        $builder = $this->_get_query_t_po();
        ////$this->_get_query_t_po();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_po_view_count_filtered()
    {
        $builder = $this->_get_query_t_po();
        ////$this->_get_query_t_po();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_po_view_count_all()
    {
        $builder = $this->_get_query_t_po();
        return $builder->countAllResults();
    }
    public function get_t_po_view_by_id($id)
    {
        $builder = $this->_get_query_t_po();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_po_dtl_view = "sc_trx.po_dtl";
    var $t_po_dtl_view_column = array('idurut','idbarang','nmbarang','unit','qty','descriptionpo');
    var $t_po_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_po_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_po_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_po_dtl_view_column as $mrp)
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

                if(count($this->t_po_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_po_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_po_dtl_view_order))
        {
            $order = $this->t_po_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_po_dtl_view($docnoParam){
        $builder = $this->_get_query_t_po_dtl($docnoParam);
        ////$this->_get_query_t_po_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_po_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_po_dtl($docnoParam);
        ////$this->_get_query_t_po_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_po_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_po_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_po_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_po_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_po_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.po where docno is not null $param");
    }

    public function q_po_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.po_dtl where docno is not null $param order by idurut desc");
    }

    /**
     * Baris detail draft PO untuk grid inline (JSON).
     */
    public function q_po_dtl_temp_grid()
    {
        $session = \Config\Services::session();
        $nama    = trim((string) $session->get('nama'));

        return $this->db->query(
            "SELECT idurut, docno, docnopp, idbarang, nmbarang, unit,
                    COALESCE(qty, 0)          AS qty,
                    COALESCE(harga, 0)        AS harga,
                    COALESCE(nilai, 0)        AS nilai,
                    COALESCE(nilaikonversi, 0) AS nilaikonversi,
                    capexno, COALESCE(batch, '') AS batch,
                    etd, COALESCE(etdnotes, '') AS etdnotes,
                    COALESCE(uniqueid, '')     AS uniqueid,
                    COALESCE(uniqueidpo, '')   AS uniqueidpo,
                    COALESCE(descriptionpo, '') AS descriptionpo,
                    COALESCE(descriptionpp, '') AS descriptionpp,
                    COALESCE(kurs, 0)          AS kurs,
                    COALESCE(idtax, '')        AS idtax,
                    COALESCE(currcode, '')     AS currcode,
                    COALESCE(multidisc, 0)     AS multidisc,
                    COALESCE(multidisctype, '') AS multidisctype,
                    COALESCE(totaldiscount, 0) AS totaldiscount,
                    COALESCE(idhistory_price, '') AS idhistory_price,
                    COALESCE(status, '')       AS status
               FROM sc_tmp.po_dtl
              WHERE docno IS NOT NULL
                AND TRIM(inputby) = ?
              ORDER BY COALESCE(idurut_view, idurut), idurut",
            [$nama]
        )->getResultArray();
    }

    /**
     * Urutan detail draft PO milik user (dipakai tombol ▲ / ▼).
     * Urutan sama dengan grid: idurut_view, fallback idurut.
     */
    public function get_po_dtl_temp_order($nama)
    {
        return $this->db->query(
            "SELECT idurut
               FROM sc_tmp.po_dtl
              WHERE TRIM(inputby) = ?
              ORDER BY COALESCE(idurut_view, idurut) ASC, idurut ASC",
            [trim((string) $nama)]
        )->getResultArray();
    }


    public function q_po_master($param)
    {
        return $this->db->query("select * from sc_trx.po where docno is not null $param");
    }

    public function q_po_dtl($param)
    {
        return $this->db->query("select * from sc_trx.po_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_po_dtl_temp_view = "sc_tmp.po_dtl";
    /* kolom yang ikut dicari pada kotak search grid detail PO
       (WAJIB nama kolom yang benar-benar ada di sc_tmp.po_dtl) */
    var $t_po_dtl_temp_view_column = array(
        'docnopp', 'idbarang', 'nmbarang', 'batch', 'capexno',
        'etdnotes', 'unit', 'qty', 'harga', 'nilai', 'nilaikonversi',
        'descriptionpo', 'descriptionpp',
    );
    /* pemetaan index kolom DataTables -> kolom sc_tmp.po_dtl (untuk ORDER BY) */
    var $t_po_dtl_temp_order_column = array(
        1  => 'docnopp',
        2  => 'idbarang',
        3  => 'nmbarang',
        4  => 'batch',
        5  => 'capexno',
        6  => 'etd',
        7  => 'etdnotes',
        8  => 'unit',
        9  => 'qty',
        10 => 'harga',
        11 => 'nilai',
        12 => 'nilaikonversi',
        13 => 'descriptionpo',
        14 => 'descriptionpp',
    );
    var $t_po_dtl_temp_view_order = array("idurut_view" => 'asc', "idurut" => 'asc'); // urutan manual detail (▲▼)
    private function _get_query_t_po_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_po_dtl_temp_view);

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");

        $keyword = trim((string) ($_POST['search']['value'] ?? ''));

        if ($keyword !== '') // if datatable send POST for search
        {
            $builder->groupStart(); // open bracket. query Where with OR clause better than bracket-less OR.

            foreach ($this->t_po_dtl_temp_view_column as $mrp)
            {
                $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($keyword));
            }

            $builder->groupEnd(); //close bracket
        }

        // ORDER BY : hanya kolom yang benar-benar ada di tabel
        if (isset($_POST['order'][0]['column'])) {

            $columnIndex = (int) $_POST['order'][0]['column'];
            $direction   = strtolower($_POST['order'][0]['dir'] ?? 'asc');

            if (
                isset($this->t_po_dtl_temp_order_column[$columnIndex]) &&
                in_array($direction, ['asc', 'desc'], true)
            ) {
                $builder->orderBy($this->t_po_dtl_temp_order_column[$columnIndex], $direction);
            }
        }

        // default / tie-breaker : urutan manual detail (idurut_view) lalu urutan input
        // COALESCE dipakai agar baris lama yang idurut_view-nya masih NULL tetap terurut
        $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
        $builder->orderBy('idurut', 'asc');

        return $builder;
    }


    function get_t_po_dtl_temp_view($docno){
        $builder = $this->_get_query_t_po_dtl_temp($docno);
        ////$this->_get_query_t_po_dtl_temp($docno);
        $length = $_POST['length'] ?? -1;
        if($length != -1)
            $builder->limit((int) $length, (int) ($_POST['start'] ?? 0));
        $query = $builder->get();
        return $query->getResult();
    }


    function t_po_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_po_dtl_temp($docno);
        ////$this->_get_query_t_po_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    /* total SELURUH detail milik user (tanpa filter search)
       dipakai sebagai recordsTotal -> ditampilkan di footer grid */
    public function t_po_dtl_temp_view_count_all($docno)
    {
        $this->session = \Config\Services::session();
        $nama = trim((string) $this->session->get('nama'));

        return $this->db->table($this->t_po_dtl_temp_view)
            ->where('inputby', $nama)
            ->countAllResults();
    }
    public function get_t_po_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_po_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_po_view = "sc_trx.po";
    var $t_front_po_view = "(select a.*, 
    c.alamat as alamatsplr,
    c.nmsupplier as nmsplr,
    b.nmbranch,
    c.nmsupplier,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.po a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.mstsupplier c on a.kdsupplier=c.kdsupplier
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_po_view_column = array('docno','docdate','status_desc','kdsupplier','nmsplr','alamatsplr','nmkota','currcode','jthtempo','keterangan','nmbranch');
    var $t_front_po_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_po()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_po_view);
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
        foreach ($this->t_front_po_view_column as $mrpgroup)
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

                if(count($this->t_front_po_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_po_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_po_view_order))
        {
            $order = $this->t_front_po_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_po_view(){
        $builder = $this->_get_query_front_po();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_po_view_count_filtered()
    {
        $builder = $this->_get_query_front_po();
        ////$this->_get_query_t_po();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_po_view_count_all()
    {
        $builder = $this->_get_query_front_po();
        return $builder->countAllResults();
    }
    public function get_t_front_po_view_by_id($id)
    {
        $builder = $this->_get_query_front_po();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }







    /* UNTUK LIST DEPAN */
    // var $t_front_po_apprv_view = "sc_trx.po";
    var $t_front_po_apprv_view = "(
        select 
            a.*, 
            c.alamat as alamatsplr,
            c.nmsupplier as nmsplr,
            b.nmbranch,
            c.nmsupplier,
            d.namakotakab AS nmkota,
            z.uraian as status_desc
        from sc_trx.po a 
        left outer join sc_mst.branchjob b 
            on a.cabang = b.idbranch
        left outer join sc_mst.mstsupplier c 
            on a.kdsupplier = c.kdsupplier
        left outer join sc_mst.kotakab d 
            on c.idkota = d.kodekotakab
        left outer join sc_mst.trxtype z 
            on a.status = z.kdtrx 
            and z.jenistrx = 'I.P.A.3'
        where z.uraian != 'APPROVED'
    ) as x";

    var $t_front_po_apprv_view_column = array('docno','docdate','status_desc','kdsupplier','nmsplr','alamatsplr','nmkota','currcode','jthtempo','keterangan','nmbranch');
    var $t_front_po_apprv_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_po_apprv($onlyFinal = false)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_po_apprv_view);
        if ($onlyFinal) {
            $builder->where('x.status_desc', 'FINAL USER');
        }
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
        foreach ($this->t_front_po_apprv_view_column as $mrpgroup)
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

                if(count($this->t_front_po_apprv_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo post column 0
                $builder->orderBy($this->t_front_po_apprv_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_po_apprv_view_order))
        {
            $order = $this->t_front_po_apprv_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_po_apprv_view($onlyFinal = false){
        $builder = $this->_get_query_front_po_apprv($onlyFinal);
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_po_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_po_apprv();
        ////$this->_get_query_t_po();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_po_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_po_apprv();
        return $builder->countAllResults();
    }

    /**
     * Hitung jumlah PO yang masih "Belum Approve" (yang benar-benar tampil di
     * tabel #tablepoapprvTrx, yaitu status FINAL USER). Dipakai untuk mengisi
     * badge #pending-count.
     */
    public function count_pending_po_apprv()
    {
        $builder = $this->db->table($this->t_front_po_apprv_view);
        $builder->where('status_desc', 'FINAL USER');
        return $builder->countAllResults();
    }
    public function get_t_front_po_apprv_view_by_id($id)
    {
        $builder = $this->_get_query_front_po_apprv();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }






    // ================================== VOID PO ====================================



    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_voidpo_view = "sc_trx.voidpo";
    var $t_voidpo_view_column = array('docno','docref','description');
    var $t_voidpo_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_voidpo()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_voidpo_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_voidpo_view_column as $mrp)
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

                if(count($this->t_voidpo_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo voidpost column 0
                $builder->orderBy($this->t_voidpo_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_voidpo_view_order))
        {
            $order = $this->t_voidpo_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_voidpo_view(){
        $builder = $this->_get_query_t_voidpo();
        ////$this->_get_query_t_voidpo();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_voidpo_view_count_filtered()
    {
        $builder = $this->_get_query_t_voidpo();
        ////$this->_get_query_t_voidpo();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_voidpo_view_count_all()
    {
        $builder = $this->_get_query_t_voidpo();
        return $builder->countAllResults();
    }
    public function get_t_voidpo_view_by_id($id)
    {
        $builder = $this->_get_query_t_voidpo();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_voidpo_dtl_view = "sc_trx.voidpo_dtl";
    var $t_voidpo_dtl_view_column = array('idurut','idbarang','nmbarang','unit','qty','descriptionpo');
    var $t_voidpo_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_voidpo_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_voidpo_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_voidpo_dtl_view_column as $mrp)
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

                if(count($this->t_voidpo_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo voidpost column 0
                $builder->orderBy($this->t_voidpo_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_voidpo_dtl_view_order))
        {
            $order = $this->t_voidpo_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_voidpo_dtl_view($docnoParam){
        $builder = $this->_get_query_t_voidpo_dtl($docnoParam);
        ////$this->_get_query_t_voidpo_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_voidpo_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_voidpo_dtl($docnoParam);
        ////$this->_get_query_t_voidpo_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_voidpo_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_voidpo_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_voidpo_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_voidpo_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_voidpo_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.voidpo where docno is not null $param");
    }

    public function q_voidpo_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.voidpo_dtl where docno is not null $param order by idurut desc");
    }

    /**
     * Baris detail draft Void PO untuk grid inline (JSON).
     */
    public function q_voidpo_dtl_temp_grid()
    {
        $session = \Config\Services::session();
        $nama    = trim((string) $session->get('nama'));

        return $this->db->query(
            "SELECT idurut, docno, docnopo, idbarang, nmbarang, uniqueid,
                    capexno, unit, qty, harga, nilai,
                    COALESCE(descriptionpo, '') AS description
               FROM sc_tmp.voidpo_dtl
              WHERE docno IS NOT NULL
                AND TRIM(inputby) = ?
              ORDER BY idurut",
            [$nama]
        )->getResultArray();
    }


    public function q_voidpo_master($param)
    {
        return $this->db->query("select * from sc_trx.voidpo where docno is not null $param");
    }

    public function q_voidpo_dtl($param)
    {
        return $this->db->query("select * from sc_trx.voidpo_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_voidpo_dtl_temp_view = "sc_tmp.voidpo_dtl";
    var $t_voidpo_dtl_temp_view_column = array('idurut','idbarang','nmbarang','unit','qty','descriptionpo');
    var $t_voidpo_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_voidpo_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_voidpo_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_voidpo_dtl_temp_view_column as $mrp)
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

                if(count($this->t_voidpo_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo voidpost column 0
                $builder->orderBy($this->t_voidpo_dtl_temp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_voidpo_dtl_temp_view_order))
        {
            $order = $this->t_voidpo_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_voidpo_dtl_temp_view($docno){
        $builder = $this->_get_query_t_voidpo_dtl_temp($docno);
        ////$this->_get_query_t_voidpo_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_voidpo_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_voidpo_dtl_temp($docno);
        ////$this->_get_query_t_voidpo_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_voidpo_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_voidpo_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_voidpo_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_voidpo_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_voidpo_view = "sc_trx.voidpo";
    var $t_front_voidpo_view = "(select a.*, 
    c.alamat as alamatsplr,
    c.nmsupplier as nmsplr,
    b.nmbranch,
    c.nmsupplier,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.voidpo a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.mstsupplier c on a.kdsupplier=c.kdsupplier
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_voidpo_view_column = array('docno','docdate','status_desc','kdsupplier','nmsplr','alamatsplr','nmkota','currcode','jthtempo','keterangan','nmbranch');
    var $t_front_voidpo_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_voidpo()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_voidpo_view);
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
        foreach ($this->t_front_voidpo_view_column as $mrpgroup)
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

                if(count($this->t_front_voidpo_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order']) && isset($_POST['order']['0']['column'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo voidpost column 0
                $builder->orderBy($this->t_front_voidpo_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_voidpo_view_order))
        {
            $order = $this->t_front_voidpo_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_voidpo_view(){
        $builder = $this->_get_query_front_voidpo();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_voidpo_view_count_filtered()
    {
        $builder = $this->_get_query_front_voidpo();
        ////$this->_get_query_t_voidpo();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_voidpo_view_count_all()
    {
        $builder = $this->_get_query_front_voidpo();
        return $builder->countAllResults();
    }
    public function get_t_front_voidpo_view_by_id($id)
    {
        $builder = $this->_get_query_front_voidpo();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    // ===================================  UANG MUKA PEMBELIAN ========================================


    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_umb_view = "sc_trx.umb";
    var $t_umb_view_column = array('docno','docref','description');
    var $t_umb_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_umb()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_umb_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_umb_view_column as $mrp)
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

                if(count($this->t_umb_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo umbst column 0
                $builder->orderBy($this->t_umb_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_umb_view_order))
        {
            $order = $this->t_umb_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_umb_view(){
        $builder = $this->_get_query_t_umb();
        ////$this->_get_query_t_umb();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_umb_view_count_filtered()
    {
        $builder = $this->_get_query_t_umb();
        ////$this->_get_query_t_umb();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_umb_view_count_all()
    {
        $builder = $this->_get_query_t_umb();
        return $builder->countAllResults();
    }
    public function get_t_umb_view_by_id($id)
    {
        $builder = $this->_get_query_t_umb();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_umb_dtl_view = "sc_trx.umb_dtl";
    var $t_umb_dtl_view_column = array('idurut','docnopo','idbarang','nmbarang','unit','qty','descriptionpo','descriptionpp');
    var $t_umb_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_umb_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_umb_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_umb_dtl_view_column as $mrp)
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

                if(count($this->t_umb_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo umbst column 0
                $builder->orderBy($this->t_umb_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_umb_dtl_view_order))
        {
            $order = $this->t_umb_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_umb_dtl_view($docnoParam){
        $builder = $this->_get_query_t_umb_dtl($docnoParam);
        ////$this->_get_query_t_umb_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_umb_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_umb_dtl($docnoParam);
        ////$this->_get_query_t_umb_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_umb_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_umb_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_umb_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_umb_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_umb_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.umb where docno is not null $param");
    }

    public function q_umb_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.umb_dtl where docno is not null $param order by idurut desc");
    }


    public function q_umb_master($param)
    {
        return $this->db->query("select * from sc_trx.umb where docno is not null $param");
    }

    public function q_umb_dtl($param)
    {
        return $this->db->query("select * from sc_trx.umb_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_umb_dtl_temp_view = "sc_tmp.umb_dtl";
    var $t_umb_dtl_temp_view_column = array('idurut','docnopo','idbarang','nmbarang','unit','qty','descriptionpo','descriptionpp');
    var $t_umb_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_umb_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_umb_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_umb_dtl_temp_view_column as $mrp)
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

                if(count($this->t_umb_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo umbst column 0
                $builder->orderBy($this->t_umb_dtl_temp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_umb_dtl_temp_view_order))
        {
            $order = $this->t_umb_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_umb_dtl_temp_view($docno){
        $builder = $this->_get_query_t_umb_dtl_temp($docno);
        ////$this->_get_query_t_umb_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_umb_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_umb_dtl_temp($docno);
        ////$this->_get_query_t_umb_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_umb_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_umb_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_umb_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_umb_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_umb_view = "sc_trx.umb";
    var $t_front_umb_view = "(select a.*, 
    c.alamat as alamatsplr,
    c.nmsupplier as nmsplr,
    b.nmbranch,
    c.nmsupplier,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.umb a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.mstsupplier c on a.kdsupplier=c.kdsupplier
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_umb_view_column = array('docno','docdate','status_desc','kdsupplier','nmsplr','alamatsplr','nmkota','currcode','jthtempo','keterangan','nmbranch');
    var $t_front_umb_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_umb()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_umb_view);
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
        foreach ($this->t_front_umb_view_column as $mrpgroup)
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

                if(count($this->t_front_umb_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo umbst column 0
                $builder->orderBy($this->t_front_umb_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_umb_view_order))
        {
            $order = $this->t_front_umb_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_umb_view(){
        $builder = $this->_get_query_front_umb();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_umb_view_count_filtered()
    {
        $builder = $this->_get_query_front_umb();
        ////$this->_get_query_t_umb();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_umb_view_count_all()
    {
        $builder = $this->_get_query_front_umb();
        return $builder->countAllResults();
    }
    public function get_t_front_umb_view_by_id($id)
    {
        $builder = $this->_get_query_front_umb();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    //  ============================================== LPB ====================================================


    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_lpb_view = "sc_trx.lpb";
    var $t_lpb_view_column = array('docno','docref','description');
    var $t_lpb_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_lpb()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_lpb_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_lpb_view_column as $mrp)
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

                if(count($this->t_lpb_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo lpbst column 0
                $builder->orderBy($this->t_lpb_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_lpb_view_order))
        {
            $order = $this->t_lpb_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_lpb_view(){
        $builder = $this->_get_query_t_lpb();
        ////$this->_get_query_t_lpb();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_lpb_view_count_filtered()
    {
        $builder = $this->_get_query_t_lpb();
        ////$this->_get_query_t_lpb();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_lpb_view_count_all()
    {
        $builder = $this->_get_query_t_lpb();
        return $builder->countAllResults();
    }
    public function get_t_lpb_view_by_id($id)
    {
        $builder = $this->_get_query_t_lpb();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_lpb_dtl_view = "sc_trx.lpb_dtl";
    var $t_lpb_dtl_view_column = array('idurut','docnopo','idbarang','nmbarang','unit','qty','descriptionpo','descriptionpp');
    var $t_lpb_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_lpb_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_lpb_dtl_view);
        $i = 0;
        // urutan manual hanya dipakai jika kolom idurut_view tersedia (patch DB)
        $orderView = $this->has_column($this->t_lpb_dtl_view, 'idurut_view')
            ? 'COALESCE(idurut_view, idurut)'
            : 'idurut';

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_lpb_dtl_view_column as $mrp)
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

                if(count($this->t_lpb_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo lpbst column 0
                $builder->orderBy($this->t_lpb_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            } else {
                // urutan manual detail (idurut_view), fallback urutan input
                $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
                $builder->orderBy('idurut', 'asc');
            }
        }
        else if(isset($this->t_lpb_dtl_view_order))
        {
            $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
            $builder->orderBy('idurut', 'asc');
        }
        return $builder;
    }


    function get_t_lpb_dtl_view($docnoParam){
        $builder = $this->_get_query_t_lpb_dtl($docnoParam);
        ////$this->_get_query_t_lpb_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_lpb_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_lpb_dtl($docnoParam);
        ////$this->_get_query_t_lpb_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_lpb_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_lpb_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_lpb_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_lpb_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_lpb_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.lpb where docno is not null $param");
    }

    public function q_lpb_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.lpb_dtl where docno is not null $param order by idurut desc");
    }

    /**
     * Baris detail draft LPB untuk grid inline (JSON).
     */
    public function q_lpb_dtl_temp_grid()
    {
        $session = \Config\Services::session();
        $nama    = trim((string) $session->get('nama'));

        return $this->db->query(
            "SELECT idurut, docno, docnopo, idbarang, nmbarang, capexno,
                    COALESCE(idgudang, '')       AS idgudang,
                    COALESCE(batch, '')          AS batch,
                    etd, COALESCE(etdnotes, '')  AS etdnotes,
                    unit,
                    COALESCE(qty, 0)             AS qty,
                    COALESCE(harga, 0)           AS harga,
                    COALESCE(nilai, 0)           AS nilai,
                    COALESCE(nilaikonversi, 0)   AS nilaikonversi,
                    COALESCE(uniqueid, '')       AS uniqueid,
                    COALESCE(uniqueidpo, '')     AS uniqueidpo,
                    COALESCE(descriptionpo, '')  AS descriptionpo,
                    COALESCE(descriptionpp, '')  AS descriptionpp,
                    COALESCE(idprincipal, '')    AS idprincipal,
                    COALESCE(kurs, 0)            AS kurs,
                    COALESCE(idtax, '')          AS idtax,
                    COALESCE(currcode, '')       AS currcode,
                    COALESCE(status, '')         AS status
               FROM sc_tmp.lpb_dtl
              WHERE docno IS NOT NULL
                AND TRIM(inputby) = ?
              ORDER BY COALESCE(idurut_view, idurut) ASC, idurut ASC",
            [$nama]
        )->getResultArray();
    }

    /**
     * Urutan detail draft LPB milik user (dipakai tombol ▲ / ▼).
     * Urutan sama dengan grid: idurut_view, fallback idurut.
     */
    public function get_lpb_dtl_temp_order($nama)
    {
        return $this->db->query(
            "SELECT idurut
               FROM sc_tmp.lpb_dtl
              WHERE TRIM(inputby) = ?
              ORDER BY COALESCE(idurut_view, idurut) ASC, idurut ASC",
            [trim((string) $nama)]
        )->getResultArray();
    }


    public function q_lpb_master($param)
    {
        return $this->db->query("select * from sc_trx.lpb where docno is not null $param");
    }

    public function q_lpb_dtl($param)
    {
        return $this->db->query("select * from sc_trx.lpb_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_lpb_dtl_temp_view = "sc_tmp.lpb_dtl";
    /* kolom yang ikut dicari pada kotak search grid detail LPB
       (WAJIB nama kolom yang benar-benar ada di sc_tmp.lpb_dtl) */
    var $t_lpb_dtl_temp_view_column = array(
        'docnopo', 'idbarang', 'nmbarang', 'capexno', 'idgudang', 'batch',
        'etdnotes', 'unit', 'qty', 'harga', 'nilai', 'nilaikonversi',
        'descriptionpo', 'descriptionpp',
    );
    /* pemetaan index kolom DataTables -> kolom sc_tmp.lpb_dtl (untuk ORDER BY) */
    var $t_lpb_dtl_temp_order_column = array(
        1  => 'docnopo',
        2  => 'idbarang',
        3  => 'nmbarang',
        4  => 'capexno',
        5  => 'idgudang',
        6  => 'batch',
        7  => 'etd',
        8  => 'etdnotes',
        9  => 'unit',
        10 => 'qty',
        11 => 'harga',
        12 => 'nilai',
        13 => 'nilaikonversi',
        14 => 'descriptionpo',
        15 => 'descriptionpp',
    );
    var $t_lpb_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_lpb_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_lpb_dtl_temp_view);

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");

        $keyword = trim((string) ($_POST['search']['value'] ?? ''));

        if ($keyword !== '') // if datatable send POST for search
        {
            $builder->groupStart(); // open bracket. query Where with OR clause better than bracket-less OR.

            foreach ($this->t_lpb_dtl_temp_view_column as $mrp)
            {
                $builder->orLike("upper(cast(" . strtoupper($mrp) . " as varchar))", strtoupper($keyword));
            }

            $builder->groupEnd(); //close bracket
        }

        // ORDER BY : hanya kolom yang benar-benar ada di tabel
        if (isset($_POST['order'][0]['column'])) {

            $columnIndex = (int) $_POST['order'][0]['column'];
            $direction   = strtolower($_POST['order'][0]['dir'] ?? 'asc');

            if (
                isset($this->t_lpb_dtl_temp_order_column[$columnIndex]) &&
                in_array($direction, ['asc', 'desc'], true)
            ) {
                $builder->orderBy($this->t_lpb_dtl_temp_order_column[$columnIndex], $direction);
            }
        }

        // default / tie-breaker : urutan manual detail (idurut_view) lalu urutan input
        // COALESCE dipakai agar baris lama yang idurut_view-nya masih NULL tetap terurut
        $builder->orderBy('COALESCE(idurut_view, idurut)', 'asc', false);
        $builder->orderBy('idurut', 'asc');

        return $builder;
    }


    function get_t_lpb_dtl_temp_view($docno){
        $builder = $this->_get_query_t_lpb_dtl_temp($docno);
        ////$this->_get_query_t_lpb_dtl_temp($docno);
        $length = $_POST['length'] ?? -1;
        if($length != -1)
            $builder->limit((int) $length, (int) ($_POST['start'] ?? 0));
        $query = $builder->get();
        return $query->getResult();
    }


    function t_lpb_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_lpb_dtl_temp($docno);
        ////$this->_get_query_t_lpb_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    /* total SELURUH detail milik user (tanpa filter search)
       dipakai sebagai recordsTotal -> ditampilkan di footer grid */
    public function t_lpb_dtl_temp_view_count_all($docno)
    {
        $this->session = \Config\Services::session();
        $nama = trim((string) $this->session->get('nama'));

        return $this->db->table($this->t_lpb_dtl_temp_view)
            ->where('inputby', $nama)
            ->countAllResults();
    }
    public function get_t_lpb_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_lpb_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_lpb_view = "sc_trx.lpb";
    var $t_front_lpb_view = "(select a.*, 
    c.alamat as alamatsplr,
    c.nmsupplier as nmsplr,
    b.nmbranch,
    c.nmsupplier,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.lpb a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.mstsupplier c on a.kdsupplier=c.kdsupplier
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_lpb_view_column = array('docno','docdate','status_desc','kdsupplier','nmsplr','alamatsplr','nmkota','currcode','jthtempo','keterangan','nmbranch');
    var $t_front_lpb_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_lpb()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_lpb_view);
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
        foreach ($this->t_front_lpb_view_column as $mrpgroup)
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

                if(count($this->t_front_lpb_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo lpbst column 0
                $builder->orderBy($this->t_front_lpb_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_lpb_view_order))
        {
            $order = $this->t_front_lpb_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_lpb_view(){
        $builder = $this->_get_query_front_lpb();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_lpb_view_count_filtered()
    {
        $builder = $this->_get_query_front_lpb();
        ////$this->_get_query_t_lpb();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_lpb_view_count_all()
    {
        $builder = $this->_get_query_front_lpb();
        return $builder->countAllResults();
    }
    public function get_t_front_lpb_view_by_id($id)
    {
        $builder = $this->_get_query_front_lpb();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }





    //  ============================================== RETUR BELI ====================================================


    /* UNTUK LIST DEPAN WO*/
    /* TRX WO*/
    var $t_returbeli_view = "sc_trx.returbeli";
    var $t_returbeli_view_column = array('docno','docref','description');
    var $t_returbeli_view_order = array("docname" => 'desc'); // default order
    private function _get_query_t_returbeli()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_returbeli_view);
        $i = 0;

        $builder->where("docno = '$nama'");
        foreach ($this->t_returbeli_view_column as $mrp)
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

                if(count($this->t_returbeli_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo returbelist column 0
                $builder->orderBy($this->t_returbeli_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_returbeli_view_order))
        {
            $order = $this->t_returbeli_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_returbeli_view(){
        $builder = $this->_get_query_t_returbeli();
        ////$this->_get_query_t_returbeli();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_returbeli_view_count_filtered()
    {
        $builder = $this->_get_query_t_returbeli();
        ////$this->_get_query_t_returbeli();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_returbeli_view_count_all()
    {
        $builder = $this->_get_query_t_returbeli();
        return $builder->countAllResults();
    }
    public function get_t_returbeli_view_by_id($id)
    {
        $builder = $this->_get_query_t_returbeli();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    /* TRX MRP DETAIL */
    var $t_returbeli_dtl_view = "sc_trx.returbeli_dtl";
    var $t_returbeli_dtl_view_column = array('idurut','docnopo','idbarang','nmbarang','unit','qty','descriptionpo','descriptionpp');
    var $t_returbeli_dtl_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_returbeli_dtl($docnoParam)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_returbeli_dtl_view);
        $i = 0;

        $builder->where("docno = '$docnoParam'");
        foreach ($this->t_returbeli_dtl_view_column as $mrp)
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

                if(count($this->t_returbeli_dtl_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo returbelist column 0
                $builder->orderBy($this->t_returbeli_dtl_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_returbeli_dtl_view_order))
        {
            $order = $this->t_returbeli_dtl_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_returbeli_dtl_view($docnoParam){
        $builder = $this->_get_query_t_returbeli_dtl($docnoParam);
        ////$this->_get_query_t_returbeli_dtl();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }




    function t_returbeli_dtl_view_count_filtered($docnoParam)
    {
        $builder = $this->_get_query_t_returbeli_dtl($docnoParam);
        ////$this->_get_query_t_returbeli_dtl();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_returbeli_dtl_view_count_all($docnoParam)
    {
        $builder = $this->_get_query_t_returbeli_dtl($docnoParam);
        return $builder->countAllResults();
    }
    public function get_t_returbeli_dtl_view_by_id($id,$docnoParam)
    {
        $builder = $this->_get_query_t_returbeli_dtl($docnoParam);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    public function q_returbeli_master_temp($param)
    {
        return $this->db->query("select * from sc_tmp.returbeli where docno is not null $param");
    }

    public function q_returbeli_dtl_temp($param)
    {
        return $this->db->query("select * from sc_tmp.returbeli_dtl where docno is not null $param order by idurut desc");
    }


    public function q_returbeli_master($param)
    {
        return $this->db->query("select * from sc_trx.returbeli where docno is not null $param");
    }

    public function q_returbeli_dtl($param)
    {
        return $this->db->query("select * from sc_trx.returbeli_dtl where docno is not null $param order by idurut desc");
    }


    //WO TEMP
    /* WO DETAIL */
    var $t_returbeli_dtl_temp_view = "sc_tmp.returbeli_dtl";
    var $t_returbeli_dtl_temp_view_column = array('idurut','docnopo','idbarang','nmbarang','unit','qty','descriptionpo','descriptionpp');
    var $t_returbeli_dtl_temp_view_order = array("idurut" => 'desc'); // default order
    private function _get_query_t_returbeli_dtl_temp($docno)
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_returbeli_dtl_temp_view);
        $builder->orderBy('idurut');

        $i = 0;

        // $builder->where("docno = '$docno'");
        $builder->where("inputby = '$nama'");
        foreach ($this->t_returbeli_dtl_temp_view_column as $mrp)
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

                if(count($this->t_returbeli_dtl_temp_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo returbelist column 0
                $builder->orderBy($this->t_returbeli_dtl_temp_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_returbeli_dtl_temp_view_order))
        {
            $order = $this->t_returbeli_dtl_temp_view_order;
            foreach ($order as $key => $mrp){
                $builder->orderBy($key, $mrp);
            }
        }
        return $builder;
    }


    function get_t_returbeli_dtl_temp_view($docno){
        $builder = $this->_get_query_t_returbeli_dtl_temp($docno);
        ////$this->_get_query_t_returbeli_dtl_temp($docno);
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_returbeli_dtl_temp_view_count_filtered($docno)
    {
        $builder = $this->_get_query_t_returbeli_dtl_temp($docno);
        ////$this->_get_query_t_returbeli_dtl_temp($docno);
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_returbeli_dtl_temp_view_count_all($docno)
    {
        $builder = $this->_get_query_t_returbeli_dtl_temp($docno);
        return $builder->countAllResults();
    }
    public function get_t_returbeli_dtl_temp_view_by_id($id,$docno)
    {
        $builder = $this->_get_query_t_returbeli_dtl_temp($docno);
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }


    /* UNTUK LIST DEPAN */
    // var $t_front_returbeli_view = "sc_trx.returbeli";
    var $t_front_returbeli_view = "(select a.*, 
    c.alamat as alamatsplr,
    c.nmsupplier as nmsplr,
    b.nmbranch,
    c.nmsupplier,
    d.namakotakab AS nmkota,
    z.uraian as status_desc
    from sc_trx.returbeli a 
    left outer join sc_mst.branchjob b on a.cabang=b.idbranch
    left outer join sc_mst.mstsupplier c on a.kdsupplier=c.kdsupplier
    left outer join sc_mst.kotakab d on c.idkota=d.kodekotakab
    left outer join sc_mst.trxtype z on a.status=z.kdtrx and z.jenistrx='I.P.A.3') as x";
    var $t_front_returbeli_view_column = array('docno','docdate','status_desc','kdsupplier','nmsplr','alamatsplr','nmkota','currcode','jthtempo','keterangan','nmbranch');
    var $t_front_returbeli_view_order = array('docno' => 'asc'); // default order
    private function _get_query_front_returbeli()
    {
        $this->session = \Config\Services::session();
        $loccode=trim($this->session->get('loccode'));
        $nama=trim($this->session->get('nama'));

        $builder = $this->db->table($this->t_front_returbeli_view);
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
        foreach ($this->t_front_returbeli_view_column as $mrpgroup)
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

                if(count($this->t_front_returbeli_view_column) - 1 == $i) //last loop
                    $builder->groupEnd(); //close bracket
            }
            $i++;
        }

        if(isset($_POST['order'])) // here order processing
        {
            if ($_POST['order']['0']['column']!= 0){ //diset klo returbelist column 0
                $builder->orderBy($this->t_front_returbeli_view_column[$_POST['order']['0']['column']-1], $_POST['order']['0']['dir']);
            }
        }
        else if(isset($this->t_front_returbeli_view_order))
        {
            $order = $this->t_front_returbeli_view_order;
            foreach ($order as $key => $mrpgroup){
                $builder->orderBy($key, $mrpgroup);
            }
        }
        return $builder;
    }


    function get_t_front_returbeli_view(){
        $builder = $this->_get_query_front_returbeli();
        ////$this->_get_query_t_mstd_usage();
        if($_POST['length'] != -1)
            $builder->limit($_POST['length'],$_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }


    function t_front_returbeli_view_count_filtered()
    {
        $builder = $this->_get_query_front_returbeli();
        ////$this->_get_query_t_returbeli();
        $query = $builder->get();
        return $query->getNumRows();
    }
    public function t_front_returbeli_view_count_all()
    {
        $builder = $this->_get_query_front_returbeli();
        return $builder->countAllResults();
    }
    public function get_t_front_returbeli_view_by_id($id)
    {
        $builder = $this->_get_query_front_returbeli();
        $builder->where('idmrpgroup',$id);
        $query = $builder->get();
        return $query->getRow();
    }

    function q_laporan_jurnal_transaksi($params = '')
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

                TRIM(lpb.kdsupplier) AS kdsupplier,
                TRIM(lpb.nmsupplier) AS nmsupplier

            FROM sc_trx.jurnal_dt jd

            INNER JOIN sc_trx.jurnal_hd jh
                ON jh.id = jd.jurnal_id

            LEFT JOIN sc_mst.coa coa
                ON TRIM(coa.idcoa) = TRIM(jd.idcoa)

            LEFT JOIN sc_trx.lpb lpb
                ON TRIM(lpb.docno) = COALESCE(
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

    public function q_cek_periode($periode)
    {
        $sql = "SELECT idurut, periode, flagproses, keterangan
                FROM sc_trx.closeperiod
                WHERE TRIM(periode) = ?
                ORDER BY idurut DESC
                LIMIT 1";
        return $this->db->query($sql, [$periode]);
    }


    public function see_stock_itemperbranch($idbranch, $idbarang)
    {
        $sql = "
        SELECT
            ml.idbranchjob,
            ml.nmbranchjob,
            sg.idbarang,
            COUNT(DISTINCT sg.idlocation) AS total_gudang,
            COUNT(DISTINCT sg.batch)      AS total_batch,
            SUM(COALESCE(sg.qty, 0))      AS total_onhand
        FROM sc_trx.stkgdw sg
        LEFT JOIN sc_mst.mlocation ml
               ON TRIM(ml.idlocation) = TRIM(sg.idlocation)
        WHERE TRIM(ml.idbranchjob) = TRIM(?)
          AND TRIM(sg.idbarang)    = TRIM(?)
        GROUP BY
            ml.idbranchjob,
            ml.nmbranchjob,
            sg.idbarang
    ";

        return $this->db->query($sql, [$idbranch, $idbarang]);
    }

    /**
     * Baris detail draft Retur Beli untuk grid inline (JSON).
     */
    public function q_returbeli_dtl_temp_grid($nama)
    {
        /* Baris detail milik header yang sudah dibatalkan (status C)
           tidak boleh tampil di grid halaman input. */
        return $this->db->query(
            "SELECT d.idurut, d.docno, d.docnolpb, d.uniqueid, d.idbarang, d.nmbarang, d.capexno,
                    COALESCE(d.idgudang, '')      AS idgudang,
                    COALESCE(d.idspec, '')        AS idspec,
                    COALESCE(d.unit, '')          AS unit,
                    COALESCE(d.qty, 0)            AS qty,
                    COALESCE(d.harga, 0)          AS harga,
                    COALESCE(d.multidisc, 0)      AS multidisc,
                    COALESCE(d.nilai, 0)          AS nilai,
                    COALESCE(d.descriptionpo, '') AS descriptionpo,
                    COALESCE(d.descriptionpp, '') AS descriptionpp
               FROM sc_tmp.returbeli_dtl d
              WHERE TRIM(d.inputby) = ?
                AND NOT EXISTS (
                        SELECT 1
                          FROM sc_tmp.returbeli h
                         WHERE TRIM(h.docno) = TRIM(d.docno)
                           AND TRIM(COALESCE(h.inputby, '')) = TRIM(COALESCE(d.inputby, ''))
                           AND COALESCE(h.status, '') = 'C'
                    )
              ORDER BY d.idurut ASC",
            [trim((string) $nama)]
        )->getResultArray();
    }
    // ==========================================================
    // DAFTAR APPROVAL: VOID PO (I.P.A.4), LPB (I.P.A.6), RETUR BELI (I.P.A.3)
    // Pola mengikuti t_front_po_apprv_view: dokumen yang status_desc = APPROVED
    // tidak ditampilkan pada daftar approval.
    // ==========================================================

    private function _voidpo_has_voidmode(): bool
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

    private function _get_query_front_voidpo_apprv()
    {
        $builder = $this->_get_query_front_voidpo();

        /* Hanya dokumen yang masih menunggu approve (F). */
        $builder->where("UPPER(BTRIM(COALESCE(x.status, ''))) = 'F'", null, false);

        /* Filter mode hanya jika kolom voidmode sudah ada (belum ALTER -> tab kosong). */
        if ($this->_voidpo_has_voidmode()) {
            $builder->where("UPPER(BTRIM(COALESCE(x.voidmode, 'N'))) = 'O'", null, false);
        } else {
            $builder->where('1 = 0', null, false);
        }

        return $builder;
    }

    function get_t_front_voidpo_apprv_view()
    {
        $builder = $this->_get_query_front_voidpo_apprv();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    function t_front_voidpo_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_voidpo_apprv();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_voidpo_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_voidpo_apprv();
        return $builder->countAllResults();
    }

    /**
     * Jumlah Void PO outstanding (FINAL USER + mode ajukan PP outstanding)
     * untuk badge tab "Daftar Void PO Belum Approve".
     */
    public function count_pending_voidpo_apprv()
    {
        if (! $this->_voidpo_has_voidmode()) {
            return 0;
        }

        $builder = $this->db->table($this->t_front_voidpo_view);
        $builder->where("UPPER(BTRIM(COALESCE(x.status, ''))) = 'F'", null, false);
        $builder->where("UPPER(BTRIM(COALESCE(x.voidmode, 'N'))) = 'O'", null, false);

        return (int) $builder->countAllResults();
    }

    /**
     * Ringkasan outstanding approval Void PO (menu I.P.A.4) untuk lonceng navbar.
     *
     * @return array{count:int, items:array}
     */
    public function get_voidpo_apprv_notif($limit = 5)
    {
        $limit = (int) $limit;
        $count = $this->count_pending_voidpo_apprv();

        $items = array();

        if ($count <= 0) {
            return array('count' => 0, 'items' => array());
        }

        $builder = $this->db->table($this->t_front_voidpo_view);
        $builder->select('x.docno, x.docdate, x.kdsupplier, x.status_desc');
        $builder->where("UPPER(BTRIM(COALESCE(x.status, ''))) = 'F'", null, false);
        $builder->where("UPPER(BTRIM(COALESCE(x.voidmode, 'N'))) = 'O'", null, false);
        $builder->orderBy('x.inputdate', 'desc');

        if ($limit > 0) {
            $builder->limit($limit);
        }

        foreach ($builder->get()->getResult() as $row) {
            $items[] = array(
                'docno'   => trim((string) ($row->docno ?? '')),
                'docdate' => trim((string) ($row->docdate ?? '')),
                'pemohon' => trim((string) ($row->kdsupplier ?? '')),
                'status'  => trim((string) ($row->status_desc ?? '')),
            );
        }

        return array('count' => $count, 'items' => $items);
    }


    private function _get_query_front_lpb_apprv()
    {
        $builder = $this->_get_query_front_lpb();
        $builder->groupStart();
        $builder->where('x.status_desc IS NULL', null, false);
        $builder->orWhere('x.status_desc <>', 'APPROVED');
        $builder->groupEnd();

        return $builder;
    }

    function get_t_front_lpb_apprv_view()
    {
        $builder = $this->_get_query_front_lpb_apprv();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    function t_front_lpb_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_lpb_apprv();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_lpb_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_lpb_apprv();
        return $builder->countAllResults();
    }


    private function _get_query_front_returbeli_apprv()
    {
        $builder = $this->_get_query_front_returbeli();
        $builder->groupStart();
        $builder->where('x.status_desc IS NULL', null, false);
        $builder->orWhere('x.status_desc <>', 'APPROVED');
        $builder->groupEnd();

        return $builder;
    }

    function get_t_front_returbeli_apprv_view()
    {
        $builder = $this->_get_query_front_returbeli_apprv();
        if ($_POST['length'] != -1)
            $builder->limit($_POST['length'], $_POST['start']);
        $query = $builder->get();
        return $query->getResult();
    }

    function t_front_returbeli_apprv_view_count_filtered()
    {
        $builder = $this->_get_query_front_returbeli_apprv();
        $query = $builder->get();
        return $query->getNumRows();
    }

    public function t_front_returbeli_apprv_view_count_all()
    {
        $builder = $this->_get_query_front_returbeli_apprv();
        return $builder->countAllResults();
    }

    // ==========================================================
    // NOTIFIKASI NAVBAR: outstanding approval PP / PO
    // Read-only, tanpa $_POST, dipakai header (lonceng notifikasi).
    // ==========================================================

    /**
     * Ringkasan outstanding approval PP (menu I.P.A.1).
     * Filter dept mengikuti _apply_pp_apprv_scope() (role yang login).
     *
     * @return array{count:int, items:array}
     */
    public function get_pp_apprv_notif($limit = 5)
    {
        $limit = (int) $limit;

        $items   = array();
        $builder = $this->db->table($this->t_front_pp_apprv_view);
        $builder->select('x.docno, x.docdate, x.pemohon, x.status_desc');
        $this->_apply_pp_apprv_scope($builder);
        $builder->orderBy('x.inputdate', 'desc');

        if ($limit > 0) {
            $builder->limit($limit);
        }

        foreach ($builder->get()->getResult() as $row) {
            $items[] = array(
                'docno'   => trim((string) ($row->docno ?? '')),
                'docdate' => trim((string) ($row->docdate ?? '')),
                'pemohon' => trim((string) ($row->pemohon ?? '')),
                'status'  => trim((string) ($row->status_desc ?? '')),
            );
        }

        return array(
            'count' => (int) $this->count_pending_pp_apprv(),
            'items' => $items,
        );
    }

    /**
     * Ringkasan outstanding approval PO (menu I.P.A.3, status FINAL USER).
     *
     * @return array{count:int, items:array}
     */
    public function get_po_apprv_notif($limit = 5)
    {
        $limit = (int) $limit;

        $items   = array();
        $builder = $this->db->table($this->t_front_po_apprv_view);
        $builder->select('x.docno, x.docdate, x.kdsupplier, x.nmsplr, x.status_desc');
        $builder->where('x.status_desc', 'FINAL USER');
        $builder->orderBy('x.inputdate', 'desc');

        if ($limit > 0) {
            $builder->limit($limit);
        }

        foreach ($builder->get()->getResult() as $row) {
            $items[] = array(
                'docno'   => trim((string) ($row->docno ?? '')),
                'docdate' => trim((string) ($row->docdate ?? '')),
                'pemohon' => trim((string) ($row->kdsupplier ?? '')),
                'status'  => trim((string) ($row->status_desc ?? '')),
            );
        }

        return array(
            'count' => (int) $this->count_pending_po_apprv(),
            'items' => $items,
        );
    }

}