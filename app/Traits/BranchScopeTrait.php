<?php

namespace App\Traits;

use Config\Services;

/**
 * BranchScopeTrait
 *
 * Helper untuk menentukan scope cabang berdasarkan session login
 * (session: idbranchjob / nmbranchjob).
 *
 * Aturan:
 *  - User PT JATIM TAMAN STEEL. MFG (idbranchjob = '01') melihat SELURUH cabang.
 *  - User cabang lain hanya melihat data cabang miliknya sendiri.
 *  - Session lama yang belum memiliki data cabang tidak dikunci
 *    (agar user lama tidak kehilangan akses data).
 */
trait BranchScopeTrait
{
    /**
     * ID cabang (idbranchjob) dari session.
     */
    protected function branchScopeId(): string
    {
        return trim((string) Services::session()->get('idbranchjob'));
    }

    /**
     * Nama cabang (nmbranchjob) dari session.
     */
    protected function branchScopeName(): string
    {
        return trim((string) Services::session()->get('nmbranchjob'));
    }

    /**
     * Normalisasi nama cabang agar variasi penulisan tetap dikenali.
     */
    protected function branchScopeCanonicalName($branchName): string
    {
        $key = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $branchName)));

        $aliases = [
            'PTJATIMTAMANSTEEL'    => 'PTJATIMTAMANSTEELMFG',
            'PTJATIMTAMANSTEELMFG' => 'PTJATIMTAMANSTEELMFG',
            'JATIMTAMANSTEEL'      => 'PTJATIMTAMANSTEELMFG',
            'JATIMTAMANSTEELMFG'   => 'PTJATIMTAMANSTEELMFG',
            'PLANI'                => 'PLANTI',
            'PLAN1'                => 'PLANTI',
            'PLANT1'               => 'PLANTI',
            'PLANII'               => 'PLANTII',
            'PLAN2'                => 'PLANTII',
            'PLANT2'               => 'PLANTII',
        ];

        return $aliases[$key] ?? $key;
    }

    /**
     * True bila user berhak melihat data seluruh cabang.
     */
    protected function branchScopeIsAll(): bool
    {
        if ($this->branchScopeId() === '01') {
            return true;
        }

        return $this->branchScopeCanonicalName($this->branchScopeName()) === 'PTJATIMTAMANSTEELMFG';
    }

    /**
     * ID cabang untuk membatasi query.
     * String kosong berarti tidak ada pembatasan (semua cabang).
     */
    protected function branchScopeFilterId(): string
    {
        if ($this->branchScopeIsAll()) {
            return '';
        }

        return $this->branchScopeId();
    }

    /**
     * Info scope cabang untuk dikirim ke view.
     */
    protected function branchScopeInfo(): array
    {
        return [
            'all'  => $this->branchScopeIsAll(),
            'id'   => $this->branchScopeId(),
            'name' => $this->branchScopeName(),
        ];
    }
}
