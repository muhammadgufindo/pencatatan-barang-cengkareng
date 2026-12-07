<?php

namespace Database\Seeders;

use App\Enums\ItemType;
use App\Enums\MovementType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Data demo Bagian Rumah Tangga rumah sakit, lengkap dengan riwayat ±5 bulan
 * supaya laporan, jejak lokasi, pinjaman, dan daftar belanja langsung terlihat saat demo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $realNow = Carbon::now();
        $start = $realNow->copy()->subMonths(5)->startOfMonth()->setTime(8, 0);

        $admin = User::create(['name' => 'Sri Wahyuni', 'email' => 'admin@rt.test', 'password' => 'password', 'role' => Role::Admin]);
        $agus = User::create(['name' => 'Agus Setiawan', 'email' => 'petugas@rt.test', 'password' => 'password', 'role' => Role::Petugas]);
        $dedi = User::create(['name' => 'Dedi Kurniawan', 'email' => 'dedi@rt.test', 'password' => 'password', 'role' => Role::Petugas]);
        $staff = [$agus, $dedi, $agus, $admin];

        $cat = collect([
            ['Mebel', 'chair'], ['Elektronik', 'plug'], ['Alat Medis Umum', 'medical'], ['Kebersihan', 'drop'],
            ['ATK', 'clip'], ['Linen', 'bed'], ['Dapur & Konsumsi', 'utensils'], ['Lain-lain', 'box'],
        ])->mapWithKeys(fn ($c) => [$c[0] => Category::create(['name' => $c[0], 'icon' => $c[1]])]);

        $loc = collect([
            ['Gudang Umum', 'Gedung A · Lt. 1'], ['IGD', 'Gedung A · Lt. 1'], ['Rawat Inap Melati', 'Gedung B · Lt. 2'],
            ['Rawat Inap Mawar', 'Gedung B · Lt. 3'], ['Poli Anak', 'Gedung A · Lt. 2'], ['Farmasi', 'Gedung A · Lt. 1'],
            ['Laboratorium', 'Gedung C · Lt. 1'], ['Kantor Administrasi', 'Gedung A · Lt. 3'], ['Dapur Gizi', 'Gedung D'],
            ['Bengkel IPSRS', 'Gedung D'],
        ])->mapWithKeys(fn ($l) => [$l[0] => Location::create(['name' => $l[0], 'area' => $l[1]])]);

        // [nama, ukuran, merek/model, kategori, ruangan, jenis, jumlah awal, satuan, min, kondisi]
        $A = ItemType::Aset;
        $H = ItemType::HabisPakai;
        $catalog = [
            ['Kursi roda', 'Standar', 'GEA FS809', 'Alat Medis Umum', 'IGD', $A, 1, 'unit', 0, 'baik'],
            ['Kursi roda', 'Standar', 'GEA FS809', 'Alat Medis Umum', 'Gudang Umum', $A, 1, 'unit', 0, 'baik'],
            ['Kursi roda', 'Anak', 'Sella KY-863', 'Alat Medis Umum', 'Poli Anak', $A, 1, 'unit', 0, 'baik'],
            ['Tiang infus', null, 'Stainless 4 kaki', 'Alat Medis Umum', 'Gudang Umum', $A, 6, 'unit', 0, 'baik'],
            ['Brankar pasien', null, 'Hidrolik', 'Alat Medis Umum', 'IGD', $A, 4, 'unit', 0, 'baik'],
            ['Kursi tunggu 3 dudukan', null, 'Chitose', 'Mebel', 'Poli Anak', $A, 6, 'set', 0, 'baik'],
            ['Lemari arsip', '4 laci', 'Brother', 'Mebel', 'Kantor Administrasi', $A, 5, 'unit', 0, 'baik'],
            ['Meja kerja', '120×60', null, 'Mebel', 'Kantor Administrasi', $A, 8, 'unit', 0, 'baik'],
            ['Kasur pasien', '90×200', 'Busa medis', 'Linen', 'Rawat Inap Melati', $A, 12, 'unit', 0, 'baik'],
            ['AC split', '1 PK', 'Daikin', 'Elektronik', 'Rawat Inap Melati', $A, 4, 'unit', 0, 'baik'],
            ['AC split', '2 PK', 'Panasonic', 'Elektronik', 'IGD', $A, 2, 'unit', 0, 'baik'],
            ['Dispenser air', null, 'Miyako', 'Elektronik', 'Rawat Inap Mawar', $A, 2, 'unit', 0, 'baik'],
            ['Printer', null, 'Epson L3210', 'Elektronik', 'Farmasi', $A, 1, 'unit', 0, 'baik'],
            ['Kulkas', '2 pintu', 'Sharp', 'Elektronik', 'Dapur Gizi', $A, 1, 'unit', 0, 'baik'],
            ['Troli makan pasien', null, null, 'Dapur & Konsumsi', 'Dapur Gizi', $A, 3, 'unit', 0, 'baik'],
            ['Sarung tangan nitril', 'S', 'Sensi', 'Kebersihan', 'Gudang Umum', $H, 20, 'dus', 6, 'baik'],
            ['Sarung tangan nitril', 'M', 'Sensi', 'Kebersihan', 'Gudang Umum', $H, 30, 'dus', 8, 'baik'],
            ['Sarung tangan nitril', 'L', 'Sensi', 'Kebersihan', 'Gudang Umum', $H, 16, 'dus', 5, 'baik'],
            ['Masker medis 3 ply', null, 'OneMed', 'Kebersihan', 'Gudang Umum', $H, 40, 'dus', 10, 'baik'],
            ['Sabun cuci tangan', '500 ml', 'Lifebuoy', 'Kebersihan', 'Gudang Umum', $H, 48, 'botol', 12, 'baik'],
            ['Hand sanitizer', '1 L', 'Antis', 'Kebersihan', 'Gudang Umum', $H, 24, 'botol', 8, 'baik'],
            ['Kantong sampah', 'Hitam 60×100', null, 'Kebersihan', 'Gudang Umum', $H, 30, 'pak', 10, 'baik'],
            ['Kantong sampah', 'Kuning (medis) 60×100', null, 'Kebersihan', 'Gudang Umum', $H, 25, 'pak', 10, 'baik'],
            ['Tisu gulung', null, 'Paseo', 'Kebersihan', 'Gudang Umum', $H, 60, 'roll', 24, 'baik'],
            ['Cairan pel lantai', '800 ml', 'Super Pell', 'Kebersihan', 'Gudang Umum', $H, 20, 'botol', 6, 'baik'],
            ['Kertas HVS', 'A4 70 gr', 'Sinar Dunia', 'ATK', 'Gudang Umum', $H, 30, 'rim', 10, 'baik'],
            ['Kertas HVS', 'F4 70 gr', 'Sinar Dunia', 'ATK', 'Gudang Umum', $H, 20, 'rim', 8, 'baik'],
            ['Tinta printer', 'Hitam', 'Epson 003', 'ATK', 'Gudang Umum', $H, 12, 'botol', 4, 'baik'],
            ['Pulpen', null, 'Standard AE7', 'ATK', 'Gudang Umum', $H, 10, 'pak', 3, 'baik'],
            ['Sprei pasien', '90×200', null, 'Linen', 'Gudang Umum', $H, 80, 'lembar', 30, 'baik'],
            ['Selimut pasien', null, null, 'Linen', 'Gudang Umum', $H, 50, 'lembar', 20, 'baik'],
            ['Galon air mineral', '19 L', 'Aqua', 'Dapur & Konsumsi', 'Gudang Umum', $H, 30, 'galon', 12, 'baik'],
            ['Lampu LED', '18 W', 'Philips', 'Elektronik', 'Bengkel IPSRS', $H, 24, 'pcs', 8, 'baik'],
        ];

        // Harga beli per satuan (perkiraan pasar, Rupiah) dan barcode kemasan untuk sebagian barang.
        $prices = [
            'Kursi roda' => 1850000, 'Tiang infus' => 450000, 'Brankar pasien' => 7500000, 'Kursi tunggu 3 dudukan' => 1650000,
            'Lemari arsip' => 2900000, 'Meja kerja' => 1200000, 'Kasur pasien' => 1350000, 'AC split' => 4200000,
            'Dispenser air' => 650000, 'Printer' => 2450000, 'Kulkas' => 5200000, 'Troli makan pasien' => 2100000,
            'Sarung tangan nitril' => 65000, 'Masker medis 3 ply' => 38000, 'Sabun cuci tangan' => 24000, 'Hand sanitizer' => 72000,
            'Kantong sampah' => 18000, 'Tisu gulung' => 4500, 'Cairan pel lantai' => 21000, 'Kertas HVS' => 52000,
            'Tinta printer' => 95000, 'Pulpen' => 28000, 'Sprei pasien' => 85000, 'Selimut pasien' => 110000,
            'Galon air mineral' => 21000, 'Lampu LED' => 48000,
        ];
        $barcodes = ['Tisu gulung' => '8993053131109', 'Galon air mineral' => '8886008101053', 'Hand sanitizer' => '8992745550013'];
        $expiry = [
            'Hand sanitizer' => $realNow->copy()->addDays(12), 'Sabun cuci tangan' => $realNow->copy()->addMonths(9),
            'Masker medis 3 ply' => $realNow->copy()->subDays(4), 'Cairan pel lantai' => $realNow->copy()->addMonths(14),
            'Sarung tangan nitril' => $realNow->copy()->addMonths(20),
        ];

        Carbon::setTestNow($start);
        $items = collect($catalog)->map(function ($r) use ($cat, $loc, $staff, $prices, $barcodes, $expiry) {
            $item = Item::create([
                'name' => $r[0], 'size' => $r[1], 'brand_model' => $r[2],
                'category_id' => $cat[$r[3]]->id, 'location_id' => $loc[$r[4]]->id,
                'type' => $r[5], 'stock' => $r[6], 'unit' => $r[7], 'min_stock' => $r[8],
                'condition' => $r[9], 'created_by' => $staff[array_rand($staff)]->id,
                'unit_price' => $prices[$r[0]] ?? null, 'barcode' => $barcodes[$r[0]] ?? null,
                'expires_at' => isset($expiry[$r[0]]) ? $expiry[$r[0]]->toDateString() : null,
            ]);
            $item->record(MovementType::Baru, $item->creator, ['note' => 'Pindahan dari spreadsheet lama']);
            Carbon::setTestNow(now()->addMinutes(mt_rand(3, 25)));

            return $item;
        });

        $consumables = $items->filter->isConsumable()->values();
        $wards = $loc->except(['Gudang Umum', 'Bengkel IPSRS'])->values();
        $receivers = ['Ns. Rina', 'Ns. Dimas', 'Bu Yanti', 'Pak Rahmat', 'Ns. Fitri', 'dr. Andi', 'Mbak Lala'];

        // Pemakaian harian: barang habis pakai diambil ruangan, lalu restok dari pembelian.
        for ($day = $start->copy()->addDay(); $day->lt($realNow->copy()->subDays(2)); $day->addDays(mt_rand(1, 2))) {
            foreach (range(1, mt_rand(2, 4)) as $_) {
                $item = $consumables->random()->refresh();
                Carbon::setTestNow($day->copy()->setTime(mt_rand(7, 15), mt_rand(0, 59)));
                $qty = min($item->stock, mt_rand(1, max(2, intdiv($item->min_stock, 2) + 1)));
                if ($qty > 0) {
                    $item->record(MovementType::Keluar, $staff[array_rand($staff)], [
                        'qty' => $qty, 'to_location_id' => $wards->random()->id, 'handler' => $receivers[array_rand($receivers)],
                    ]);
                }
                if ($item->stock <= $item->min_stock && mt_rand(1, 10) <= 8) {
                    Carbon::setTestNow(now()->addDays(mt_rand(1, 2))->setTime(10, mt_rand(0, 59)));
                    $item->record(MovementType::Masuk, $admin, [
                        'qty' => $item->min_stock * 3, 'note' => 'Pembelian rutin, nota #'.mt_rand(1200, 9800),
                        'unit_price' => (int) round((float) $item->unit_price * mt_rand(97, 106) / 100, -2) ?: null,
                    ]);
                }
            }
        }

        // Kondisi akhir yang menarik untuk didemokan.
        $byKey = fn (string $name, ?string $size = null, ?string $loc = null) => $items->first(fn (Item $i) => $i->name === $name && ($size === null || $i->size === $size) && ($loc === null || $i->location->name === $loc))->refresh();

        $at = fn (string $when) => Carbon::setTestNow($realNow->copy()->modify($when));

        // Kursi roda IGD: dibawa ke bengkel, diperbaiki, kembali, lalu dipinjam Melati (telat kembali).
        $wheel = $byKey('Kursi roda', 'Standar', 'IGD');
        $at('-40 days 09:10');
        $wheel->record(MovementType::Kondisi, $agus, ['condition' => 'rusak_ringan', 'note' => 'Rem kiri blong']);
        $at('-39 days 10:00');
        $wheel->record(MovementType::Pindah, $agus, ['to_location_id' => $loc['Bengkel IPSRS']->id, 'handler' => 'Pak Rahmat (IPSRS)', 'note' => 'Perbaikan rem']);
        $at('-33 days 14:20');
        $wheel->record(MovementType::Kondisi, $dedi, ['condition' => 'baik', 'note' => 'Rem sudah diganti']);
        $at('-33 days 14:30');
        $wheel->record(MovementType::Pindah, $dedi, ['to_location_id' => $loc['IGD']->id]);
        $at('-6 days 08:15');
        $wheel->record(MovementType::Pinjam, $agus, ['to_location_id' => $loc['Rawat Inap Melati']->id, 'handler' => 'Ns. Rina (Melati)', 'due_at' => now()->addDays(2)->toDateString()]);

        // Tiang infus dipinjam IGD, masih dalam batas waktu.
        $at('-1 days 13:40');
        $byKey('Tiang infus')->record(MovementType::Pinjam, $dedi, ['to_location_id' => $loc['IGD']->id, 'handler' => 'Ns. Dimas (IGD)', 'due_at' => now()->addDays(3)->toDateString()]);

        // Barang yang perlu perbaikan.
        $at('-3 days 11:05');
        $byKey('AC split', '1 PK')->record(MovementType::Kondisi, $agus, ['condition' => 'rusak_ringan', 'note' => 'Netes air, perlu cuci AC']);
        $at('-9 days 16:30');
        $byKey('Brankar pasien')->record(MovementType::Kondisi, $dedi, ['condition' => 'rusak_berat', 'note' => 'Hidrolik tidak naik']);
        $at('-2 days 15:00');
        $byKey('Printer')->record(MovementType::Kondisi, $agus, ['condition' => 'rusak_ringan', 'note' => 'Kertas sering macet']);

        // Pastikan ada beberapa barang di daftar belanja.
        foreach ([['Tisu gulung', null], ['Sarung tangan nitril', 'M'], ['Galon air mineral', null]] as [$n, $s]) {
            $it = $byKey($n, $s);
            $take = $it->stock - max(0, $it->min_stock - mt_rand(1, 4));
            if ($take > 0) {
                $at('-'.mt_rand(0, 1).' days '.mt_rand(8, 14).':'.mt_rand(10, 59));
                $it->record(MovementType::Keluar, $agus, ['qty' => $take, 'to_location_id' => $wards->random()->id, 'handler' => $receivers[array_rand($receivers)]]);
            }
        }

        // Riwayat cek ruangan.
        $at('-12 days 09:00');
        foreach ($loc['Poli Anak']->items as $it) {
            $it->record(MovementType::Opname, $dedi, ['qty' => $it->stock, 'note' => 'Cek ruangan Poli Anak']);
        }
        $loc['Poli Anak']->update(['last_checked_at' => now()]);
        $at('-4 days 10:30');
        foreach ($loc['Kantor Administrasi']->items as $it) {
            $it->record(MovementType::Opname, $agus, ['qty' => $it->name === 'Meja kerja' ? $it->stock - 1 : $it->stock, 'note' => 'Cek ruangan Kantor Administrasi']);
        }
        $loc['Kantor Administrasi']->update(['last_checked_at' => now()]);

        Carbon::setTestNow();
    }
}
