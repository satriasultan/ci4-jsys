<?php

namespace App\Models\Tools;

use CodeIgniter\Model;

/**
 * Menu I.T.D.8 - UPLOAD M.BARANG.
 *
 * Staging  : sc_im.mbarang_import  (41 kolom TEXT, tanpa kolom status/validasi)
 * Target   : sc_mst.mbarang + sc_mst.mbarang_unit
 * Referensi: DatabaseChanges/DATA-MIGRATION/master_barang_import_query.sql
 *
 * Catatan penting:
 *   * sc_im.mbarang_import tidak memiliki kolom status validasi (struktur tidak
 *     boleh diubah), sehingga status BARU / UBAH / SAMA selalu dihitung dengan
 *     membandingkan btrim(kode) terhadap btrim(sc_mst.mbarang.idbarang).
 *   * Simpan final hanya menyentuh:
 *       - barang yang belum ada di sc_mst.mbarang (INSERT), dan
 *       - barang yang sudah ada tetapi nmbarang berbeda (UPDATE).
 *     Baris lain tidak pernah diubah walaupun masih ada di staging.
 */
class M_MbarangUpload extends Model
{
    private const INSERT_CHUNK = 200;

    /** 41 kolom staging sc_im.mbarang_import (urutan file master_barang.csv). */
    private $importColumns = [
        'kode', 'nama', 'qty_minimum', 'prk_persediaan', 'satuan', 'keterangan',
        'discontinue', 'create_by', 'terakhir_simpan', 'group_', 'berat', 'panjang',
        'lebar', 'tinggi', 'jenis_barang', 'golongan', 'jenis_produk', 'kelompok_barang',
        'launching_date', 'gudang_default', 'spec', 'principal', 'batas_expired_date',
        'fast_moving', 'with_serial_no', 'prk_surat_jalan', 'volume', 'lokasi_reff',
        'satuan_dinkes', 'konversi_dinkes', 'job', 'approval', 'tgl_approved',
        'approved_by', 'prk_revenue', 'prk_hpp', 'prk_produksi', 'kategori_barang',
        'gross_weight', 'kode_barang_tax', 'satuan_tax',
    ];

    /** Kolom angka: nilai kosong / tidak terbaca dianggap 0 (sesuai referensi). */
    private $numericColumns = [
        'qty_minimum', 'berat', 'panjang', 'lebar', 'tinggi', 'volume',
        'gross_weight', 'konversi_dinkes',
    ];

    /** Kolom tanggal: upload menyimpan ISO (Y-m-d / Y-m-d H:i:s) agar aman di-cast. */
    private $dateColumns = [
        'batas_expired_date', 'launching_date', 'tgl_approved', 'terakhir_simpan',
    ];

    /** Kolom staging => kunci kode pada master referensi. */
    private $referenceColumns = [
        'golongan'        => 'golongan',
        'kelompok_barang' => 'kelompok',
        'jenis_produk'    => 'jenis_produk',
        'principal'       => 'principal',
        'kode_barang_tax' => 'tax',
        'satuan'          => 'unit',
    ];

    /**
     * Kolom sc_mst.mbarang yang diperbarui saat nama barang berubah.
     * Daftar ini mengikuti bagian "ON CONFLICT (idbarang) DO UPDATE" pada
     * master_barang_import_query.sql.
     */
    private $updateColumns = [
        'nmbarang', 'idgroup', 'idsubgroup', 'idtype', 'grade', 'lsize', 'deflocation',
        'defarea', 'description', 'unit', 'subunit', 'subunitenable', 'setminstock',
        'minstock', 'defaultcurrency', 'kdtax', 'satuantax', 'volume', 'berat', 'gw',
        'psize', 'tsize', 'lokasireff', 'idgolonganbarang', 'idjenisproduk',
        'idkelompokbarang', 'idprincipal', 'ppersediaan', 'psj', 'salesakun', 'pcogs',
        'phpproduksi', 'discontinue', 'issn', 'grouptype',
    ];

    /** Panjang kolom teks sc_mst.mbarang (dipotong dengan LEFT saat simpan final). */
    private $textLimits = [
        'golongan'        => 6,
        'kelompok_barang' => 12,
        'jenis_produk'    => 12,
        'spec'            => 20,
        'gudang_default'  => 12,
        'lokasi_reff'     => 50,
        'principal'       => 20,
        'kode_barang_tax' => 50,
        'satuan_tax'      => 30,
        'create_by'       => 20,
    ];

    /** @var array<string, array<int, string>> cache kolom tabel */
    private $tableColumns = [];

    /* ---------------------------------------------------------------------
     * KOLOM
     * ------------------------------------------------------------------- */

    public function import_columns(): array
    {
        return $this->importColumns;
    }

    public function numeric_columns(): array
    {
        return $this->numericColumns;
    }

    public function date_columns(): array
    {
        return $this->dateColumns;
    }

    /* ---------------------------------------------------------------------
     * PEMBACAAN DATA
     * ------------------------------------------------------------------- */

    /**
     * Ringkasan isi staging terhadap sc_mst.mbarang (dihitung di database).
     *
     * @return array<string, int>
     */
    public function q_summary(): array
    {
        $row = $this->query_row(
            "select count(*)                                                          as baris,
                    count(distinct btrim(coalesce(i.kode, '')))                       as kode_unik,
                    count(*) filter (where btrim(coalesce(i.kode, '')) = '')           as kode_kosong,
                    count(*) filter (where btrim(coalesce(i.nama, '')) = '')           as nama_kosong,
                    count(*) filter (where length(btrim(coalesce(i.kode, ''))) > 20)   as kode_panjang,
                    count(*) filter (where m.idbarang is null)                         as baru,
                    count(*) filter (where m.idbarang is not null
                                       and btrim(coalesce(m.nmbarang, ''))
                                           <> btrim(left(coalesce(i.nama, ''), 150)))  as ubah,
                    count(*) filter (where m.idbarang is not null
                                       and btrim(coalesce(m.nmbarang, ''))
                                           = btrim(left(coalesce(i.nama, ''), 150)))   as sama
               from sc_im.mbarang_import i
               left join sc_mst.mbarang m on btrim(m.idbarang) = btrim(coalesce(i.kode, ''))"
        );

        $master = $this->query_row('select count(*) as total from sc_mst.mbarang');

        return [
            'baris'        => (int) ($row['baris'] ?? 0),
            'kode_unik'    => (int) ($row['kode_unik'] ?? 0),
            'kode_kosong'  => (int) ($row['kode_kosong'] ?? 0),
            'nama_kosong'  => (int) ($row['nama_kosong'] ?? 0),
            'kode_panjang' => (int) ($row['kode_panjang'] ?? 0),
            'baru'         => (int) ($row['baru'] ?? 0),
            'ubah'         => (int) ($row['ubah'] ?? 0),
            'sama'         => (int) ($row['sama'] ?? 0),
            'duplikat'     => max(0, (int) ($row['baris'] ?? 0) - (int) ($row['kode_unik'] ?? 0)),
            'master'       => (int) ($master['total'] ?? 0),
        ];
    }

    /**
     * Baris staging (+ nama barang yang tersimpan di master, untuk pembanding).
     *
     * @return array<int, array<string, mixed>>
     */
    public function q_staging(int $limit = 0): array
    {
        $sql = "select i.*,
                       btrim(coalesce(m.nmbarang, '')) as nama_db,
                       case when m.idbarang is null then 'BARU' else 'UBAH' end as status_data
                  from sc_im.mbarang_import i
                  left join sc_mst.mbarang m on btrim(m.idbarang) = btrim(coalesce(i.kode, ''))
                 order by btrim(coalesce(i.kode, ''))";

        if ($limit > 0) {
            $sql .= ' limit ' . (int) $limit;
        }

        return $this->query_rows($sql);
    }

    /**
     * Peta btrim(idbarang) => btrim(nmbarang) untuk seluruh sc_mst.mbarang.
     *
     * @return array<string, string>
     */
    public function q_existing_items(): array
    {
        $rows = $this->query_rows(
            "select btrim(idbarang) as kode, btrim(coalesce(nmbarang, '')) as nama
               from sc_mst.mbarang
              where coalesce(btrim(idbarang), '') <> ''"
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(string) ($row['kode'] ?? '')] = (string) ($row['nama'] ?? '');
        }

        return $map;
    }

    /**
     * Kode master referensi (golongan / kelompok / jenis produk / principal / tax / unit).
     *
     * @return array<string, array<string, bool>>
     */
    public function q_reference_codes(): array
    {
        return [
            'golongan'     => $this->code_set('sc_mst.golonganbarang', 'idgolonganbarang'),
            'kelompok'     => $this->code_set('sc_mst.kelompokbarang', 'idkelompokbarang'),
            'jenis_produk' => $this->code_set('sc_mst.jenisproduk', 'idjenisproduk'),
            'principal'    => $this->code_set('sc_mst.principal', 'idprincipal'),
            'tax'          => $this->code_set('sc_mst.tax_mst', 'idtax'),
            'unit'         => $this->code_set('sc_mst.unit', 'idunit'),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function code_set(string $table, string $column): array
    {
        $rows = $this->query_rows(
            'select distinct btrim(' . $column . ') as kode'
            . ' from ' . $table
            . ' where coalesce(btrim(' . $column . "), '') <> ''"
        );

        $set = [];

        foreach ($rows as $row) {
            $set[(string) ($row['kode'] ?? '')] = true;
        }

        return $set;
    }

    /* ---------------------------------------------------------------------
     * VALIDASI
     * ------------------------------------------------------------------- */

    /**
     * Validasi satu baris staging.
     *
     * ERROR   = baris tidak boleh disimpan (memblokir simpan final).
     * WARNING = baris tetap disimpan, nilainya disesuaikan (dipotong/dikosongkan)
     *           seperti perilaku referensi master_barang_import_query.sql.
     *
     * @param array<string, mixed>               $values nilai kolom staging (sudah di-trim)
     * @param string|null                        $namaDb nmbarang saat ini (null = barang baru)
     * @param array<string, array<string, bool>> $refs   kode master referensi
     *
     * @return array{status: string, nama_simpan: string, errors: array<int, string>, warnings: array<int, string>}
     */
    public function validate_row(array $values, ?string $namaDb, array $refs): array
    {
        $errors   = [];
        $warnings = [];

        $kode       = trim((string) ($values['kode'] ?? ''));
        $nama       = trim((string) ($values['nama'] ?? ''));
        $namaSimpan = $this->cut($nama, 150);

        $status = $namaDb === null
            ? 'BARU'
            : ($this->sameText($namaDb, $namaSimpan) ? 'SAMA' : 'UBAH');

        if ($kode === '') {
            $errors[] = 'kode wajib diisi';
        } else {
            if (strlen($kode) > 20) {
                $errors[] = 'kode lebih dari 20 karakter (sc_mst.mbarang.idbarang char(20))';
            }

            if (! preg_match('~^[A-Za-z0-9._/-]+$~', $kode)) {
                $errors[] = "kode memuat karakter yang tidak diperbolehkan: '" . $kode . "'";
            }
        }

        if ($nama === '') {
            $errors[] = 'nama barang wajib diisi';
        } elseif ($this->length($nama) > 150) {
            $warnings[] = 'nama lebih dari 150 karakter - dipotong saat simpan final';
        }

        $satuan = trim((string) ($values['satuan'] ?? ''));

        if ($satuan === '') {
            if ($status === 'BARU') {
                $errors[] = 'satuan wajib diisi untuk barang baru (dipakai sc_mst.mbarang_unit.idunit)';
            } else {
                $warnings[] = 'satuan kosong - unit barang lama tidak diubah';
            }
        } elseif (strlen($satuan) > 10) {
            $errors[] = 'satuan lebih dari 10 karakter (sc_mst.mbarang_unit.idunit varchar(10))';
        }

        foreach ($this->numericColumns as $column) {
            $value = trim((string) ($values[$column] ?? ''));

            if ($value === '') {
                continue;
            }

            if (! is_numeric($value)) {
                $errors[] = "kolom {$column} bukan angka: '" . $value . "'";
                continue;
            }

            if ((float) $value < 0) {
                $warnings[] = "kolom {$column} bernilai negatif ({$value})";
            }
        }

        foreach ($this->dateColumns as $column) {
            $value = trim((string) ($values[$column] ?? ''));

            if ($value === '') {
                continue;
            }

            if (! preg_match('~^[0-9]{4}-[0-9]{2}-[0-9]{2}([ T][0-9]{2}:[0-9]{2}(:[0-9]{2})?)?$~', $value)) {
                $warnings[] = "kolom {$column} bukan tanggal ISO (YYYY-MM-DD): '" . $value
                    . "' - dikosongkan saat simpan final";
            }
        }

        // Panjang kolom teks sc_mst.mbarang: nilai lebih panjang dipotong (LEFT).
        foreach ($this->textLimits as $column => $limit) {
            $value = trim((string) ($values[$column] ?? ''));

            if ($value !== '' && strlen($value) > $limit) {
                $warnings[] = "kolom {$column} lebih dari {$limit} karakter - dipotong saat simpan final";
            }
        }

        // Referensi master: tidak memblokir (disimpan apa adanya seperti referensi SQL).
        foreach ($this->referenceColumns as $column => $refKey) {
            $value = trim((string) ($values[$column] ?? ''));

            if ($value === '' || $value === '-' || $value === '0') {
                continue;
            }

            $codes = $refs[$refKey] ?? [];

            if ($codes !== [] && ! isset($codes[$value])) {
                $warnings[] = "kode {$column} '" . $value . "' tidak ada pada master referensi";
            }
        }

        return [
            'status'      => $status,
            'nama_simpan' => $namaSimpan,
            'errors'      => $errors,
            'warnings'    => $warnings,
        ];
    }

    /**
     * Validasi sekumpulan baris staging sekaligus.
     *
     * @param array<int, array<string, mixed>>   $rows
     * @param array<string, string>              $existing peta kode => nama (sc_mst.mbarang)
     * @param array<string, array<string, bool>> $refs
     *
     * @return array{rows: array<int, array<string, mixed>>, baru: int, ubah: int, sama: int,
     *               invalid: int, warning: int, errors: array<int, string>, warnings: array<int, string>}
     */
    public function validate_rows(array $rows, array $existing, array $refs, int $detailLimit = 100): array
    {
        $result = [
            'rows'     => [],
            'baru'     => 0,
            'ubah'     => 0,
            'sama'     => 0,
            'invalid'  => 0,
            'warning'  => 0,
            'errors'   => [],
            'warnings' => [],
        ];

        $seen = [];

        foreach ($rows as $index => $row) {
            $kode   = trim((string) ($row['kode'] ?? ''));
            $namaDb = $kode === '' ? null : ($existing[$kode] ?? null);

            $check = $this->validate_row($row, $namaDb, $refs);

            if ($kode !== '' && isset($seen[$kode])) {
                $check['errors'][] = 'kode duplikat di staging (sudah dipakai baris sebelumnya)';
            }

            if ($kode !== '') {
                $seen[$kode] = true;
            }

            if ($check['status'] === 'BARU') {
                $result['baru']++;
            } elseif ($check['status'] === 'UBAH') {
                $result['ubah']++;
            } else {
                $result['sama']++;
            }

            $label = $kode === '' ? 'baris ' . ($index + 1) : $kode;

            if ($check['errors'] !== []) {
                if ($check['status'] === 'SAMA') {
                    // Baris dengan nama sama tidak ikut disimpan, sehingga
                    // kekurangan datanya tidak boleh memblokir simpan final.
                    $result['warning']++;

                    if (count($result['warnings']) < $detailLimit) {
                        $result['warnings'][] = $label . ' (nama sama, tidak diproses): '
                            . implode('; ', $check['errors']);
                    }
                } else {
                    $result['invalid']++;

                    if (count($result['errors']) < $detailLimit) {
                        $result['errors'][] = $label . ': ' . implode('; ', $check['errors']);
                    }
                }
            }

            if ($check['warnings'] !== []) {
                $result['warning']++;

                if (count($result['warnings']) < $detailLimit) {
                    $result['warnings'][] = $label . ': ' . implode('; ', $check['warnings']);
                }
            }

            $result['rows'][] = [
                'values'   => $row,
                'kode'     => $kode,
                'nama'     => $check['nama_simpan'],
                'nama_db'  => $namaDb === null ? '' : trim($namaDb),
                'status'   => $check['status'],
                'errors'   => $check['errors'],
                'warnings' => $check['warnings'],
            ];
        }

        return $result;
    }

    private function sameText(string $left, string $right): bool
    {
        return trim($left) === trim($right);
    }

    private function cut(string $value, int $limit): string
    {
        if ($limit <= 0 || $value === '') {
            return $value;
        }

        return function_exists('mb_substr') ? mb_substr($value, 0, $limit) : substr($value, 0, $limit);
    }

    private function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }

    /* ---------------------------------------------------------------------
     * PENYIMPANAN
     * ------------------------------------------------------------------- */

    /**
     * Kosongkan staging sc_im.mbarang_import.
     *
     * Selalu dijalankan PALING AWAL pada setiap upload baru sehingga data file
     * lama tidak pernah tercampur / tertinggal bersama data file baru.
     *
     * @return int jumlah baris lama yang dihapus
     */
    public function clear_staging(): int
    {
        $this->db->transStrict(false);
        $this->db->transBegin();

        try {
            if ($this->db->query('delete from sc_im.mbarang_import') === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            $cleared = (int) $this->db->affectedRows();

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Penghapusan staging dibatalkan (rollback) oleh database.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $cleared;
    }

    /**
     * Simpan baris hasil validasi upload ke staging.
     *
     * Tidak menghapus isi tabel — panggil clear_staging() lebih dulu.
     * Hanya baris yang perlu diproses (barang baru / nama berubah) yang dikirim
     * oleh controller; baris lain tidak pernah masuk staging.
     *
     * @param array<int, array<string, mixed>> $records
     *
     * @return int jumlah baris yang tersimpan
     */
    public function insert_staging(array $records): int
    {
        if ($records === []) {
            return 0;
        }

        $columns = array_values(array_intersect($this->importColumns, $this->available_columns('mbarang_import')));

        if ($columns === []) {
            throw new \RuntimeException(
                'Tabel staging sc_im.mbarang_import tidak memiliki kolom yang diharapkan.'
            );
        }

        $this->db->transStrict(false);
        $this->db->transBegin();

        try {
            $inserted = 0;

            $tuple = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

            foreach (array_chunk($records, self::INSERT_CHUNK) as $chunk) {
                $placeholders = [];
                $binds        = [];

                foreach ($chunk as $record) {
                    $placeholders[] = $tuple;

                    foreach ($columns as $column) {
                        $value   = $record[$column] ?? null;
                        $binds[] = $value === null ? null : (string) $value;
                    }
                }

                $sql = 'insert into sc_im.mbarang_import (' . implode(', ', $columns) . ') values '
                    . implode(', ', $placeholders);

                if ($this->db->query($sql, $binds) === false) {
                    throw new \RuntimeException($this->db_error_message());
                }

                $inserted += (int) $this->db->affectedRows();
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Penyimpanan staging dibatalkan (rollback) oleh database.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $inserted;
    }

    /**
     * Simpan final staging ke sc_mst.mbarang (+ sc_mst.mbarang_unit).
     *
     * Urutan eksekusi (satu transaksi):
     *   1. unit default untuk barang baru / nama berubah (dihitung sebelum UPDATE
     *      agar filter "barang baru atau nama berubah" masih berlaku),
     *   2. INSERT barang yang belum ada di sc_mst.mbarang,
     *   3. UPDATE nmbarang (+ kolom lain mengikuti referensi) hanya untuk barang
     *      yang namanya berbeda.
     *
     * @return array{baru: int, ubah: int, unit: int, calon_baru: int, calon_ubah: int, elapsed_ms: int}
     */
    public function exe_final_simpan(string $username = 'SYSTEM'): array
    {
        $started  = microtime(true);
        $username = substr($username === '' ? 'SYSTEM' : $username, 0, 20);

        $counts = $this->query_row(
            "select count(*) filter (where m.idbarang is null)                         as baru,
                    count(*) filter (where m.idbarang is not null
                                       and btrim(coalesce(m.nmbarang, ''))
                                           <> btrim(left(coalesce(i.nama, ''), 150))) as ubah
               from sc_im.mbarang_import i
               left join sc_mst.mbarang m on btrim(m.idbarang) = btrim(coalesce(i.kode, ''))
              where coalesce(btrim(i.kode), '') <> ''"
        );

        $this->db->transStrict(false);
        $this->db->transBegin();

        try {
            if ($this->db->query($this->unitSql(), [$username]) === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            $units = (int) $this->db->affectedRows();

            if ($this->db->query($this->insertNewSql()) === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            $inserted = (int) $this->db->affectedRows();

            if ($this->db->query($this->updateRenamedSql()) === false) {
                throw new \RuntimeException($this->db_error_message());
            }

            $updated = (int) $this->db->affectedRows();

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Simpan final dibatalkan (rollback) oleh database.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return [
            'baru'       => $inserted,
            'ubah'       => $updated,
            'unit'       => $units,
            'calon_baru' => (int) ($counts['baru'] ?? 0),
            'calon_ubah' => (int) ($counts['ubah'] ?? 0),
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    /* ---------------------------------------------------------------------
     * SQL PEMETAAN STAGING -> sc_mst.mbarang
     * Mengikuti master_barang_import_query.sql (bagian 4), dengan LEFT() sesuai
     * panjang kolom tujuan supaya tidak gagal karena "value too long".
     * ------------------------------------------------------------------- */

    /**
     * @return array<string, string> kolom sc_mst.mbarang => ekspresi SELECT
     */
    private function mapping(): array
    {
        return [
            'idbarang'         => 'btrim(i.kode)',
            'nmbarang'         => "left(btrim(coalesce(i.nama, '')), 150)",
            'idgroup'          => "nullif(left(btrim(coalesce(i.golongan, '')), 6), '')",
            'idsubgroup'       => "nullif(left(btrim(coalesce(i.kelompok_barang, '')), 12), '')",
            'idtype'           => "nullif(left(btrim(coalesce(i.jenis_produk, '')), 12), '')",
            'grade'            => "nullif(left(btrim(coalesce(i.spec, '')), 20), '')",
            'lsize'            => $this->numeric('lebar'),
            'deflocation'      => "nullif(left(btrim(coalesce(i.gudang_default, '')), 12), '')",
            'defarea'          => "nullif(left(btrim(coalesce(i.lokasi_reff, '')), 30), '')",
            'description'      => "nullif(btrim(coalesce(i.keterangan, '')), '')",
            'unit'             => "nullif(left(btrim(coalesce(i.satuan, '')), 12), '')",
            'subunit'          => "nullif(left(btrim(coalesce(i.satuan_dinkes, '')), 12), '')",
            'subunitenable'    => "case when btrim(coalesce(i.satuan_dinkes, '')) = '' then 'NO' else 'YES' end",
            'lastprice'        => '0',
            'onhand'           => '0',
            'allocated'        => '0',
            'uninvoiced'       => '0',
            'tmpalloca'        => '0',
            'lastrxdate'       => 'null',
            'lastrxdoc'        => 'null',
            'idbarcode'        => 'null',
            'sku'              => 'null',
            'expdate'          => $this->dateExpr('batas_expired_date'),
            'batch'            => 'null',
            'mfgdate'          => 'null',
            'maks_daystock'    => 'null',
            'chold'            => "'NO'",
            'inputby'          => "nullif(left(btrim(coalesce(i.create_by, '')), 20), '')",
            'inputdate'        => $this->timestampExpr('terakhir_simpan', 'current_timestamp'),
            'status'           => "'F'",
            'setminstock'      => 'case when ' . $this->numeric('qty_minimum') . " > 0 then 'YES' else 'NO' end",
            'minstock'         => $this->numeric('qty_minimum'),
            'defaultcurrency'  => "'IDR'",
            'kdtax'            => "nullif(left(btrim(coalesce(i.kode_barang_tax, '')), 50), '')",
            'originalno'       => 'null',
            'satuantax'        => "nullif(left(btrim(coalesce(i.satuan_tax, '')), 30), '')",
            'volume'           => $this->numeric('volume'),
            'berat'            => $this->numeric('berat'),
            'gw'               => $this->numeric('gross_weight'),
            'psize'            => $this->numeric('panjang'),
            'tsize'            => $this->numeric('tinggi'),
            'lokasireff'       => "nullif(left(btrim(coalesce(i.lokasi_reff, '')), 50), '')",
            'idgolonganbarang' => "nullif(left(btrim(coalesce(i.golongan, '')), 20), '')",
            'idjenisproduk'    => "nullif(left(btrim(coalesce(i.jenis_produk, '')), 20), '')",
            'idkelompokbarang' => "nullif(left(btrim(coalesce(i.kelompok_barang, '')), 20), '')",
            'idprincipal'      => "nullif(left(btrim(coalesce(i.principal, '')), 20), '')",
            'ppersediaan'      => "nullif(left(btrim(coalesce(i.prk_persediaan, '')), 20), '')",
            'psj'              => "nullif(left(btrim(coalesce(i.prk_surat_jalan, '')), 20), '')",
            'salesakun'        => "nullif(left(btrim(coalesce(i.prk_revenue, '')), 20), '')",
            'pcogs'            => "nullif(left(btrim(coalesce(i.prk_hpp, '')), 20), '')",
            'phpproduksi'      => "nullif(left(btrim(coalesce(i.prk_produksi, '')), 20), '')",
            'pjasa'            => 'null',
            'pwaste'           => 'null',
            'discontinue'      => "case when upper(btrim(coalesce(i.discontinue, ''))) = 'DISCONTINUE' then 'YES' else 'NO' end",
            'issn'             => "nullif(left(btrim(coalesce(i.with_serial_no, '')), 6), '')",
            'grouptype'        => "case when upper(btrim(coalesce(i.group_, ''))) = 'JASA' then 'JASA' else 'STOCK' end",
            'actualcost'       => '0',
            'lastcost'         => '0',
        ];
    }

    /**
     * Angka aman: nilai tidak terbaca / kosong menjadi 0 (seperti COALESCE referensi).
     */
    private function numeric(string $column): string
    {
        return "case when btrim(coalesce(i.$column, '')) ~ '^[-+]?[0-9]+(\\.[0-9]+)?$'"
            . " then btrim(i.$column)::numeric else 0 end";
    }

    /**
     * Tanggal aman: hanya nilai ISO (hasil normalisasi upload) yang di-cast.
     */
    private function dateExpr(string $column): string
    {
        return "case when btrim(coalesce(i.$column, '')) ~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}'"
            . " then btrim(i.$column)::date else null end";
    }

    private function timestampExpr(string $column, string $fallback = 'null'): string
    {
        return "case when btrim(coalesce(i.$column, '')) ~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}'"
            . " then btrim(i.$column)::timestamp else $fallback end";
    }

    /**
     * INSERT hanya barang yang belum ada di sc_mst.mbarang.
     */
    private function insertNewSql(): string
    {
        $mapping = $this->mapping();

        return 'insert into sc_mst.mbarang (' . implode(', ', array_keys($mapping)) . ")\n"
            . 'select ' . implode(",\n       ", array_values($mapping)) . "\n"
            . "  from sc_im.mbarang_import i\n"
            . " where coalesce(btrim(i.kode), '') <> ''\n"
            . "   and not exists (select 1 from sc_mst.mbarang m\n"
            . "                    where btrim(m.idbarang) = btrim(i.kode))\n"
            . 'on conflict (idbarang) do nothing';
    }

    /**
     * UPDATE hanya nmbarang (dan kolom lain mengikuti referensi) untuk barang yang
     * namanya berbeda. Barang yang namanya sama tidak disentuh.
     */
    private function updateRenamedSql(): string
    {
        $mapping = $this->mapping();

        $sets = [];

        foreach ($this->updateColumns as $column) {
            if (isset($mapping[$column])) {
                $sets[] = $column . ' = s.' . $column;
            }
        }

        $select = ['btrim(i.kode) as kode'];

        foreach ($mapping as $column => $expression) {
            if ($column === 'idbarang') {
                continue;
            }

            $select[] = $expression . ' as ' . $column;
        }

        return "update sc_mst.mbarang m\n"
            . '   set ' . implode(",\n       ", $sets) . "\n"
            . "  from (\n"
            . '        select ' . implode(",\n               ", $select) . "\n"
            . "          from sc_im.mbarang_import i\n"
            . "         where coalesce(btrim(i.kode), '') <> ''\n"
            . "       ) s\n"
            . " where btrim(m.idbarang) = s.kode\n"
            . "   and btrim(coalesce(m.nmbarang, '')) <> btrim(coalesce(s.nmbarang, ''))";
    }

    /**
     * Unit default (basic_value = 1, conv_value = 1, cdefault = YES, chold = NO)
     * untuk barang baru / barang yang namanya berubah — sama seperti bagian 5
     * referensi master_barang_import_query.sql.
     */
    private function unitSql(): string
    {
        return "insert into sc_mst.mbarang_unit\n"
            . "    (idbarang, idunit, basic_value, conv_value, inputdate, inputby, cdefault, chold)\n"
            . "select distinct\n"
            . "       btrim(i.kode),\n"
            . "       left(btrim(i.satuan), 10),\n"
            . "       1, 1, current_timestamp,\n"
            . "       case when coalesce(btrim(i.create_by), '') = '' then ?"
            . " else left(btrim(i.create_by), 20) end,\n"
            . "       'YES', 'NO'\n"
            . "  from sc_im.mbarang_import i\n"
            . " where coalesce(btrim(i.kode), '') <> ''\n"
            . "   and coalesce(btrim(i.satuan), '') <> ''\n"
            . "   and (not exists (select 1 from sc_mst.mbarang m"
            . " where btrim(m.idbarang) = btrim(i.kode))\n"
            . "        or exists (select 1 from sc_mst.mbarang m\n"
            . "                    where btrim(m.idbarang) = btrim(i.kode)\n"
            . "                      and btrim(coalesce(m.nmbarang, ''))"
            . " <> btrim(left(coalesce(i.nama, ''), 150))))\n"
            . 'on conflict (idbarang, idunit) do nothing';
    }

    /* ---------------------------------------------------------------------
     * HELPER DATABASE
     * ------------------------------------------------------------------- */

    /**
     * Kolom yang benar-benar ada pada sc_im.<tabel>.
     *
     * @return array<int, string>
     */
    public function available_columns(string $table): array
    {
        $table = strtolower(preg_replace('/[^a-z0-9_]/i', '', $table));

        if ($table === '') {
            return [];
        }

        if (! isset($this->tableColumns[$table])) {
            $rows = $this->query_rows(
                "select column_name
                   from information_schema.columns
                  where table_schema = 'sc_im'
                    and table_name = ?
                  order by ordinal_position",
                [$table]
            );

            $this->tableColumns[$table] = array_map(
                static fn ($row) => strtolower((string) ($row['column_name'] ?? '')),
                $rows
            );
        }

        return $this->tableColumns[$table];
    }

    /**
     * Query yang mengembalikan satu baris (mengangkat error driver yang sebenarnya).
     *
     * @param array<int, mixed> $binds
     *
     * @return array<string, mixed>
     */
    private function query_row(string $sql, array $binds = []): array
    {
        $query = $this->db->query($sql, $binds);

        if ($query === false) {
            throw new \RuntimeException($this->db_error_message());
        }

        $row = $query->getRowArray();

        return is_array($row) ? $row : [];
    }

    /**
     * @param array<int, mixed> $binds
     *
     * @return array<int, array<string, mixed>>
     */
    private function query_rows(string $sql, array $binds = []): array
    {
        $query = $this->db->query($sql, $binds);

        if ($query === false) {
            throw new \RuntimeException($this->db_error_message());
        }

        $rows = $query->getResultArray();

        return is_array($rows) ? $rows : [];
    }

    /**
     * Pesan error database terakhir dalam satu baris.
     */
    private function db_error_message(): string
    {
        $error   = $this->db->error();
        $message = trim(preg_replace('/\s+/', ' ', (string) ($error['message'] ?? '')));

        return $message !== '' ? $message : 'Query database gagal dijalankan (pesan driver kosong).';
    }
}
