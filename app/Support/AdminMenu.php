<?php

namespace App\Support;

/** Sumber tunggal menu super admin untuk sidebar, bottom nav, dan halaman Lainnya. */
final class AdminMenu
{
    /** @return list<array{route: string, active: string, label: string, icon: string, hint: string}> */
    public static function primary(): array
    {
        return [
            ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'hint' => ''],
            ['route' => 'admin.field-reports.index', 'active' => 'admin.field-reports.*', 'label' => 'Laporan sales', 'icon' => 'file-text', 'hint' => 'Periksa laporan titip jual lapangan'],
            ['route' => 'admin.sales.index', 'active' => 'admin.sales.*', 'label' => 'Transaksi', 'icon' => 'receipt-text', 'hint' => ''],
        ];
    }

    /** @return list<array{route: string, active: string, label: string, icon: string, hint: string}> */
    public static function secondary(): array
    {
        return [
            ['route' => 'admin.earnings.index', 'active' => 'admin.earnings.*', 'label' => 'Insentif', 'icon' => 'hand-coins', 'hint' => 'Pendapatan sales lapangan'],
            ['route' => 'admin.stores.index', 'active' => 'admin.stores.*', 'label' => 'Data toko', 'icon' => 'store', 'hint' => 'Kode nota, alamat, dan toko baru'],
            ['route' => 'admin.products.index', 'active' => 'admin.products.*', 'label' => 'Jenis parfum', 'icon' => 'spray-can', 'hint' => 'R8, SP20, SP30 dan harga'],
            ['route' => 'admin.employees.index', 'active' => 'admin.employees.*', 'label' => 'Karyawan', 'icon' => 'users', 'hint' => 'Akun sales dan reset password'],
            ['route' => 'admin.targets.index', 'active' => 'admin.targets.*', 'label' => 'Target', 'icon' => 'target', 'hint' => 'Target omzet bulanan tiap karyawan'],
            ['route' => 'admin.recap.index', 'active' => 'admin.recap.*', 'label' => 'Rekap', 'icon' => 'calendar', 'hint' => 'Total penjualan harian dan bulanan'],
            ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'label' => 'Ekspor rekap', 'icon' => 'download', 'hint' => 'Unduh rekap Excel dan PDF'],
        ];
    }
}
