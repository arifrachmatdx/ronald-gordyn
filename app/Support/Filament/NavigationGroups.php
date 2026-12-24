<?php

namespace App\Support\Filament;

use App\Support\PanelAccess;
use Filament\Navigation\NavigationGroup;

class NavigationGroups
{
    /** Laporan omzet */
    public const OMZET = 'Omzet';

    /** @deprecated Gunakan OMZET */
    public const LAPORAN_OMZET = self::OMZET;

    /** Persetujuan laporan (Owner) */
    public const PERSETUJUAN = 'Persetujuan';

    /** @deprecated Gunakan PERSETUJUAN */
    public const LAPORAN = self::PERSETUJUAN;

    /** Produksi & pesanan custom */
    public const PRODUKSI = 'Produksi';

    /** Pesanan pelanggan */
    public const PEMESANAN = 'Pemesanan';

    /** Lihat & kelola jumlah stok */
    public const STOK = 'Stok';

    /** Ajukan / proses restock & pengadaan */
    public const RESTOCK = 'Restock';

    /** @deprecated Dipisah menjadi STOK dan RESTOCK */
    public const STOK_RESTOCK = self::RESTOCK;

    /** Katalog master (bahan, kategori, satuan, pelanggan, supplier) */
    public const DATA_MASTER = 'Data Master';

    /** Pengguna & hak akses */
    public const AKSES = 'Akses';

    /**
     * Urutan sidebar: Omzet → Persetujuan → Produksi → … (menu lain muncul hanya jika role punya permission).
     *
     * @return list<NavigationGroup>
     */
    public static function panelGroups(): array
    {
        return [
            self::group(self::OMZET, 'heroicon-o-banknotes', openFor: ['owner']),
            self::group(self::PERSETUJUAN, 'heroicon-o-document-check', openFor: ['owner', 'pegawai']),
            self::group(self::PRODUKSI, 'heroicon-o-wrench-screwdriver', openFor: ['produksi', 'owner', 'pegawai']),
            self::group(self::PEMESANAN, 'heroicon-o-shopping-bag', openFor: ['pegawai']),
            self::group(self::STOK, 'heroicon-o-archive-box', openFor: ['pegawai', 'produksi']),
            self::group(self::RESTOCK, 'heroicon-o-arrow-path', openFor: ['pegawai', 'produksi']),
            self::group(self::DATA_MASTER, 'heroicon-o-circle-stack', openFor: []),
            self::group(self::AKSES, 'heroicon-o-shield-check', openFor: []),
        ];
    }

    /**
     * @param  list<string>  $openFor  Role keys: owner, pegawai, produksi. Kosong = selalu collapsed untuk role yang punya aturan.
     */
    protected static function group(string $label, string $icon, array $openFor = []): NavigationGroup
    {
        $group = NavigationGroup::make($label)->icon($icon);

        return $group
            ->collapsed(function () use ($openFor): bool {
                if (PanelAccess::isOwnerOrSuperAdmin()) {
                    return ! in_array('owner', $openFor, true);
                }

                if (PanelAccess::isPegawai()) {
                    return ! in_array('pegawai', $openFor, true);
                }

                if (PanelAccess::isBagianProduksi()) {
                    return ! in_array('produksi', $openFor, true);
                }

                return false;
            })
            ->collapsible(true);
    }
}
