<?php

namespace App\Models\Tools;

use CodeIgniter\Model;

/**
 * Staging & posting Upload Saldo Awal GL / perkiraan (menu I.T.D.4).
 *
 * Staging disimpan sebagai berkas JSON milik tiap pengguna pada
 * writable/uploads/import_gl/staging/ sehingga fitur import tidak membutuhkan
 * tabel staging tambahan di database (mengikuti pola import Penerimaan Kas/Bank).
 *
 * Simpan final menulis dokumen ke sc_tmp.jup / sc_tmp.jup_dtl lalu mengubah
 * status E -> F. Trigger sc_tmp.tr_jup_finalize() memposting header/detail ke
 * sc_trx.jup / sc_trx.jup_dtl dan trigger sc_trx.fn_sync_jup_detail_jvgenl()
 * membentuk sc_trx.transaction_dt (journal_type JVGENL).
 */
class M_SaldoAwalGL extends Model
{
    /** Folder staging import saldo awal GL. */
    private function stagingDir(): string
    {
        return WRITEPATH . 'uploads/import_gl/staging/';
    }

    /** Berkas staging milik satu pengguna. */
    private function stagingFile(string $nama): string
    {
        $key = preg_replace('/[^A-Za-z0-9_-]/', '_', trim($nama));

        if ($key === null || $key === '') {
            $key = 'user';
        }

        return $this->stagingDir() . $key . '.json';
    }

    /** Pastikan folder staging tersedia dan dapat ditulisi. */
    public function stagingInstalled(): bool
    {
        $dir = $this->stagingDir();

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return false;
        }

        return is_writable($dir);
    }

    /**
     * Baca staging milik pengguna. Selalu mengembalikan struktur lengkap.
     *
     * @return array{header: array<string, mixed>, lines: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function stagingRead(string $nama): array
    {
        $empty = ['header' => [], 'lines' => [], 'meta' => []];

        $file = $this->stagingFile($nama);
        if (! is_file($file)) {
            return $empty;
        }

        $raw = @file_get_contents($file);
        if ($raw === false || trim($raw) === '') {
            return $empty;
        }

        $data = json_decode($raw, true);
        if (! is_array($data)) {
            return $empty;
        }

        return [
            'header' => is_array($data['header'] ?? null) ? $data['header'] : [],
            'lines'  => is_array($data['lines'] ?? null) ? $data['lines'] : [],
            'meta'   => is_array($data['meta'] ?? null) ? $data['meta'] : [],
        ];
    }

    /**
     * Simpan staging milik pengguna (menggantikan staging sebelumnya).
     *
     * @param array<string, mixed>             $header
     * @param array<int, array<string, mixed>> $lines
     * @param array<string, mixed>             $meta
     */
    public function stagingSave(string $nama, array $header, array $lines, array $meta = []): void
    {
        if (! $this->stagingInstalled()) {
            throw new \RuntimeException('Folder staging import saldo awal GL tidak dapat ditulisi pada server ini.');
        }

        $payload = json_encode(
            [
                'inputby'   => $nama,
                'inputdate' => date('Y-m-d H:i:s'),
                'header'    => $header,
                'lines'     => array_values($lines),
                'meta'      => $meta,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($payload === false) {
            throw new \RuntimeException('Data staging saldo awal GL gagal dikodekan.');
        }

        $file = $this->stagingFile($nama);
        $temp = $file . '.tmp';

        if (@file_put_contents($temp, $payload, LOCK_EX) === false) {
            @unlink($temp);

            throw new \RuntimeException('Berkas staging saldo awal GL gagal ditulis.');
        }

        if (! @rename($temp, $file)) {
            @unlink($temp);

            throw new \RuntimeException('Berkas staging saldo awal GL gagal dipasang.');
        }
    }

    /** Hapus staging milik pengguna. */
    public function stagingClear(string $nama): void
    {
        $file = $this->stagingFile($nama);

        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * Master perkiraan: kode (dirapikan) => nama.
     *
     * @return array<string, string>
     */
    public function coaMap(): array
    {
        $rows = $this->db->query(
            "select btrim(idcoa::text) as idcoa, btrim(nmcoa::text) as nmcoa
               from sc_mst.coa
              where btrim(coalesce(idcoa::text, '')) <> ''
              order by btrim(idcoa::text)"
        )->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[strtoupper(trim((string) $row['idcoa']))] = trim((string) $row['nmcoa']);
        }

        return $map;
    }

    /**
     * Master cabang: daftar [idbranch, nmbranch].
     *
     * @return array<int, array{idbranch: string, nmbranch: string}>
     */
    public function branchList(): array
    {
        $rows = $this->db->query(
            "select btrim(idbranch::text) as idbranch, btrim(nmbranch::text) as nmbranch
               from sc_mst.branchjob
              where btrim(coalesce(idbranch::text, '')) <> ''
              order by btrim(idbranch::text)"
        )->getResultArray();

        $list = [];
        foreach ($rows as $row) {
            $id = trim((string) $row['idbranch']);
            if ($id === '') {
                continue;
            }
            $list[] = ['idbranch' => $id, 'nmbranch' => trim((string) $row['nmbranch'])];
        }

        return $list;
    }

    /** Daftar periode akuntansi yang sudah ditutup (closing). */
    public function closedPeriods(): array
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

    /** Apakah NOBUKTI sudah ada pada transaksi final JUP? */
    public function docnoExists(string $docno): bool
    {
        $row = $this->db->query(
            'select 1 as ada from sc_trx.jup where rtrim(docno) = ? limit 1',
            [trim($docno)]
        )->getRowArray();

        return ! empty($row);
    }

    /** Jumlah baris detail final sebuah NOBUKTI (verifikasi hasil simpan final). */
    public function finalDetailCount(string $docno): int
    {
        $row = $this->db->query(
            'select count(*) as jml from sc_trx.jup_dtl where rtrim(docno) = ?',
            [trim($docno)]
        )->getRowArray();

        return (int) ($row['jml'] ?? 0);
    }

    /** Jumlah baris transaksi jurnal (transaction_dt) hasil generate JUP. */
    public function finalTransactionCount(string $docno): int
    {
        $row = $this->db->query(
            "select count(*) as jml
               from sc_trx.transaction_dt
              where rtrim(docno) = ?
                and journal_type = 'JVGENL'",
            [trim($docno)]
        )->getRowArray();

        return (int) ($row['jml'] ?? 0);
    }

    /** Hapus sisa draft sc_tmp milik user untuk NOBUKTI ini. */
    public function deleteDraft(string $docno, string $nama): void
    {
        $this->db->query(
            'delete from sc_tmp.jup_dtl where inputby = ? and rtrim(docno) = ?',
            [$nama, trim($docno)]
        );
        $this->db->query(
            'delete from sc_tmp.jup where inputby = ? and rtrim(docno) = ?',
            [$nama, trim($docno)]
        );
    }

    /**
     * Tulis header draft sc_tmp.jup (status E) dan kembalikan idurut-nya.
     *
     * @param array<string, mixed> $data
     */
    public function insertDraftHeader(array $data): int
    {
        $this->db->table('sc_tmp.jup')->insert($data);

        $row = $this->db->query(
            'select idurut from sc_tmp.jup where inputby = ? and rtrim(docno) = ? order by idurut desc limit 1',
            [(string) $data['inputby'], (string) $data['docno']]
        )->getRowArray();

        return (int) ($row['idurut'] ?? 0);
    }

    /**
     * Tulis detail draft sc_tmp.jup_dtl.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function insertDraftDetails(array $rows, int $chunk = 200): int
    {
        if ($rows === []) {
            return 0;
        }

        $jumlah = 0;
        foreach (array_chunk($rows, max(1, $chunk)) as $bagian) {
            $this->db->table('sc_tmp.jup_dtl')->insertBatch($bagian);
            $jumlah += count($bagian);
        }

        return $jumlah;
    }

    /** Ubah status draft E -> F sehingga trigger finalize memposting dokumen. */
    public function finalizeDraft(string $docno, int $idurut, string $nama): bool
    {
        $this->db->table('sc_tmp.jup')
            ->where('inputby', $nama)
            ->where('docno', $docno)
            ->where('idurut', $idurut)
            ->where('status', 'E')
            ->update([
                'status'     => 'F',
                'updateby'   => $nama,
                'updatedate' => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affectedRows() > 0;
    }
}
