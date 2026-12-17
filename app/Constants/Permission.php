<?php

namespace App\Constants;

use Illuminate\Support\Collection;

class Permission {
    protected array $permissions = [
        ['name' => 'Semua Akses', 'key' => 'manage-all'],

        ['scope' => 'Supplier'],
        ['name' => 'Lihat Supplier', 'key' => 'view-supplier'],
        ['name' => 'Tambah Supplier', 'key' => 'create-supplier'],
        ['name' => 'Ubah Supplier', 'key' => 'update-supplier'],
        ['name' => 'Hapus Supplier', 'key' => 'delete-supplier'],

        ['scope' => 'Jenis Isi Tabung'],
        ['name' => 'Lihat Jenis Isi Tabung', 'key' => 'view-tube-content-type'],
        ['name' => 'Tambah Jenis Isi Tabung', 'key' => 'create-tube-content-type'],
        ['name' => 'Ubah Jenis Isi Tabung', 'key' => 'update-tube-content-type'],
        ['name' => 'Hapus Jenis Isi Tabung', 'key' => 'delete-tube-content-type'],

        ['scope' => 'Member'],
        ['name' => 'Lihat Member', 'key' => 'view-member'],
        ['name' => 'Tambah Member', 'key' => 'create-member'],
        ['name' => 'Ubah Member', 'key' => 'update-member'],
        ['name' => 'Hapus Member', 'key' => 'delete-member'],

        ['scope' => 'Tabung'],
        ['name' => 'Lihat Tabung', 'key' => 'view-tube'],
        ['name' => 'Tambah Tabung', 'key' => 'create-tube'],
        ['name' => 'Ubah Tabung', 'key' => 'update-tube'],
        ['name' => 'Hapus Tabung', 'key' => 'delete-tube'],

        ['scope' => 'Barcode Tabung'],
        ['name' => 'Lihat Barcode Tabung', 'key' => 'view-tube-barcode'],
        ['name' => 'Ubah Barcode Tabung', 'key' => 'update-tube-barcode'],

        ['scope' => 'Transaksi'],
        ['name' => 'Lihat Transaksi', 'key' => 'view-transaction'],
        ['name' => 'Tambah Transaksi', 'key' => 'create-transaction'],
        ['name' => 'Ubah Transaksi', 'key' => 'update-transaction'],
        ['name' => 'Hapus Transaksi', 'key' => 'delete-transaction'],

        ['scope' => 'Transaksi Supplier'],
        ['name' => 'Lihat Transaksi', 'key' => 'view-supplier-transaction'],
        ['name' => 'Tambah Transaksi', 'key' => 'create-supplier-transaction'],
        ['name' => 'Ubah Transaksi', 'key' => 'update-supplier-transaction'],
        ['name' => 'Hapus Transaksi', 'key' => 'delete-supplier-transaction'],

        ['scope' => 'Jaminan'],
        ['name' => 'Lihat Jaminan', 'key' => 'view-collateral'],
        ['name' => 'Tambah Jaminan', 'key' => 'create-collateral'],
        ['name' => 'Tambah Item Jaminan', 'key' => 'create-collateral-item'],
        ['name' => 'Ubah Jaminan', 'key' => 'update-collateral'],
        ['name' => 'Hapus Jaminan', 'key' => 'delete-collateral'],
        ['name' => 'Hapus Item Jaminan', 'key' => 'delete-collateral-item'],

        ['scope' => 'Stock Opname'],
        ['name' => 'Lihat Stock Opname', 'key' => 'view-stock-opname'],
        ['name' => 'Submit Stock Opname', 'key' => 'create-stock-opname'],
        ['name' => 'Hapus Stock Opname', 'key' => 'delete-stock-opname'],

        ['scope' => 'Laporan'],
        ['name' => 'Aktivitas Tabung', 'key' => 'view-tube-activity'],
        ['name' => 'Stock Opname Tabung', 'key' => 'view-tube-stock-opname'],
        ['name' => 'Posisi Tabung Terakhir', 'key' => 'view-last-tube-position'],
    ];

    public function list(): Collection
    {
        return collect($this->permissions)->values();
    }

    public function getName(string $access): string | null
    {
        return collect($this->permissions)->where('key', $access)->value('name');
    }

    public function exist(string $access): bool
    {
        return collect($this->permissions)->where('key', $access)->count() ? true : false;
    }
}