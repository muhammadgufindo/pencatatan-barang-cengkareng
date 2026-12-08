<?php

namespace Tests\Feature;

use App\Enums\Condition;
use App\Enums\ItemType;
use App\Enums\MovementType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    private User $admin;

    private Category $category;

    private Location $gudang;

    private Location $igd;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => Role::Admin]);
        $this->petugas = User::factory()->create(['role' => Role::Petugas]);
        $this->category = Category::create(['name' => 'Kebersihan', 'icon' => 'drop']);
        $this->gudang = Location::create(['name' => 'Gudang Umum']);
        $this->igd = Location::create(['name' => 'IGD']);
    }

    private function item(array $attrs = []): Item
    {
        return tap(Item::create([
            'name' => 'Tisu gulung', 'category_id' => $this->category->id, 'location_id' => $this->gudang->id,
            'type' => ItemType::HabisPakai, 'unit' => 'roll', 'stock' => 10, 'min_stock' => 4, 'condition' => Condition::Baik,
            ...$attrs,
        ]), fn (Item $item) => $item->record(MovementType::Baru, $this->petugas));
    }

    public function test_guest_is_sent_to_login_and_demo_login_works(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->post(route('login.demo', 'petugas'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->petugas);
        $this->get('/')->assertOk()->assertSee('Halo,');
    }

    public function test_demo_button_switches_role_even_when_logged_in(): void
    {
        $this->actingAs($this->petugas)->post(route('login.demo', 'admin'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_jepret_creates_item_with_photo_code_and_history(): void
    {
        Storage::fake('local');

        $this->actingAs($this->petugas)->post(route('items.store'), [
            'photo' => UploadedFile::fake()->image('kursi.jpg', 1200, 900),
            'name' => 'Sarung tangan nitril', 'size' => 'M', 'brand_model' => 'Sensi',
            'category_id' => $this->category->id, 'location_id' => $this->gudang->id,
            'type' => 'habis_pakai', 'unit' => 'dus', 'stock' => 12, 'min_stock' => 5, 'condition' => 'baik',
            'again' => 1,
        ])->assertRedirect(route('items.create'));

        $item = Item::sole();
        $this->assertSame(sprintf('BRG-%04d', $item->id), $item->code);
        $this->assertSame('Sarung tangan nitril · M · Sensi', $item->fullName());
        Storage::disk('local')->assertExists($item->photo_path);
        $this->assertSame(MovementType::Baru, $item->movements()->sole()->type);

        $this->get(route('photo', $item->photo_path))->assertOk();
        $this->get(route('items.show', $item))->assertOk()->assertSee($item->code);
        // Halaman berikutnya mengingat ruangan terakhir.
        $this->get(route('items.create'))->assertSee('value="'.$this->gudang->id.'" selected', false);
    }

    public function test_stock_in_and_out_and_cannot_go_negative(): void
    {
        $item = $this->item();
        $this->actingAs($this->petugas);

        $this->post(route('movements.store', $item), ['type' => 'keluar', 'qty' => 7, 'to_location_id' => $this->igd->id, 'handler' => 'Ns. Rina'])->assertRedirect();
        $this->assertSame(3, $item->fresh()->stock);
        $this->assertTrue($item->fresh()->isLow());

        $this->post(route('movements.store', $item), ['type' => 'keluar', 'qty' => 5])->assertSessionHasErrors('qty');
        $this->assertSame(3, $item->fresh()->stock);

        $this->post(route('movements.store', $item), ['type' => 'masuk', 'qty' => 20]);
        $this->assertSame(23, $item->fresh()->stock);
        $this->assertSame([20, -7, 0], $item->movements()->pluck('qty_change')->all());
    }

    public function test_loan_tracks_location_and_returns_home(): void
    {
        $chair = $this->item(['name' => 'Kursi roda', 'type' => ItemType::Aset, 'stock' => 1, 'min_stock' => 0, 'unit' => 'unit']);
        $this->actingAs($this->petugas);

        $this->post(route('movements.store', $chair), [
            'type' => 'pinjam', 'to_location_id' => $this->igd->id, 'handler' => 'Ns. Dimas', 'due_at' => now()->addDays(2)->toDateString(),
        ])->assertRedirect();

        $chair->refresh();
        $this->assertTrue($chair->isOnLoan());
        $this->assertSame($this->igd->id, $chair->location_id);
        $this->assertSame('Ns. Dimas', $chair->loan_borrower);

        // Tidak bisa dipinjam dua kali.
        $this->post(route('movements.store', $chair), ['type' => 'pinjam', 'to_location_id' => $this->gudang->id, 'handler' => 'X'])->assertSessionHasErrors();

        $this->post(route('movements.store', $chair), ['type' => 'kembali'])->assertRedirect();
        $chair->refresh();
        $this->assertFalse($chair->isOnLoan());
        $this->assertSame($this->gudang->id, $chair->location_id);

        $stops = $chair->journey()->map(fn ($m) => $m->toLocation?->name ?? $m->fromLocation?->name)->all();
        $this->assertSame(['Gudang Umum', 'IGD', 'Gudang Umum'], $stops);
    }

    public function test_room_check_updates_quantity_condition_and_timestamp(): void
    {
        $a = $this->item(['stock' => 10]);
        $b = $this->item(['name' => 'Lemari', 'type' => ItemType::Aset, 'stock' => 2, 'min_stock' => 0]);

        $this->actingAs($this->petugas)->post(route('opname.store', $this->gudang), [
            'items' => [
                $a->id => ['qty' => 8, 'condition' => 'baik'],
                $b->id => ['qty' => 2, 'condition' => 'rusak_ringan'],
            ],
        ])->assertRedirect(route('locations.show', $this->gudang))->assertSessionHas('toast', fn ($t) => str_contains($t, '2 diperbarui'));

        $this->assertSame(8, $a->fresh()->stock);
        $this->assertSame(Condition::RusakRingan, $b->fresh()->condition);
        $this->assertNotNull($this->gudang->fresh()->last_checked_at);
        $this->assertSame(-2, $a->movements()->first()->qty_change);
    }

    public function test_variant_form_is_prefilled_and_variants_are_listed(): void
    {
        $m = $this->item(['name' => 'Sarung tangan', 'size' => 'M']);
        $l = $this->item(['name' => 'Sarung tangan', 'size' => 'L']);

        $this->actingAs($this->petugas)->get(route('items.create', ['dari' => $m->code]))
            ->assertOk()->assertSee('value="Sarung tangan"', false)->assertSee('Salinan dari');

        $this->get(route('items.show', $m))->assertSee('Varian lain')->assertSee($l->location->name);
    }

    public function test_import_csv_from_old_spreadsheet(): void
    {
        $csv = "nama;ukuran;merek_model;kategori;ruangan;jenis;jumlah;satuan;stok_minimum;kondisi;catatan\n"
            ."Kursi roda;;GEA;Alat Medis;Ruang Baru;aset;3;unit;;Rusak ringan;\n"
            .";;;;;;;;;;\n"
            ."Masker;;;Kebersihan;Gudang Umum;habis pakai;20;dus;5;baik;\n"
            .";tanpa nama;;;;;;;;;\n";

        $this->actingAs($this->petugas)->post(route('reports.import'), [
            'file' => UploadedFile::fake()->createWithContent('lama.csv', "\xEF\xBB\xBF".$csv),
        ])->assertRedirect(route('items.index'))->assertSessionHas('toast', fn ($t) => str_contains($t, '2 barang diimpor'));

        $chair = Item::where('name', 'Kursi roda')->sole();
        $this->assertSame(Condition::RusakRingan, $chair->condition);
        $this->assertSame('Ruang Baru', $chair->location->name);
        $this->assertSame(ItemType::HabisPakai, Item::where('name', 'Masker')->sole()->type);
    }

    public function test_reports_exports_labels_and_shopping_list(): void
    {
        $item = $this->item(['stock' => 2]);
        $item->record(MovementType::Keluar, $this->petugas, ['qty' => 1, 'to_location_id' => $this->igd->id]);
        $this->actingAs($this->petugas);

        $this->get(route('reports.index'))->assertOk()->assertSee('Pemakaian per ruangan')->assertSee('IGD');
        $this->get(route('reports.items'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('reports.movements'))->assertOk();
        $this->get(route('labels.sheet'))->assertOk()->assertSee('<svg', false);
        $this->get(route('shopping'))->assertOk()->assertSee('Tisu gulung')->assertSeeInOrder(['beli', '7'], false);
    }

    public function test_scan_opens_quick_in_out_popup_and_returns_to_camera(): void
    {
        $item = $this->item();
        $this->actingAs($this->petugas);

        foreach ([route('items.show', $item), strtolower($item->code), (string) $item->id, 'BRG'.$item->id] as $input) {
            $this->get(route('scan', ['kode' => $input]))->assertOk()
                ->assertSee('id="sheet-scan"', false)->assertSee($item->code)->assertSee('value="keluar"', false);
        }
        $this->get(route('scan.find', ['kode' => $item->code]))->assertRedirect(route('scan', ['kode' => $item->code]));
        $this->get(route('scan', ['kode' => 'BRG-9999']))->assertRedirect(route('scan'));
        $this->get(route('scan'))->assertOk()->assertDontSee('id="sheet-scan"', false);

        $stock = $item->stock;
        $this->from(route('scan', ['kode' => $item->code]))
            ->post(route('movements.store', $item), ['type' => 'keluar', 'qty' => 2, 'kembali' => 'scan'])
            ->assertRedirect(route('scan'))
            ->assertSessionHas('toast', $item->name.' · Keluar 2 '.$item->unit.' · sisa '.($stock - 2).' '.$item->unit);

        // Gagal validasi: kembali ke popup yang sama, bukan ke detail.
        $this->from(route('scan', ['kode' => $item->code]))
            ->post(route('movements.store', $item), ['type' => 'keluar', 'qty' => 9999, 'kembali' => 'scan'])
            ->assertRedirect(route('scan', ['kode' => $item->code]))->assertSessionHasErrors('qty');
        $this->assertSame($stock - 2, $item->fresh()->stock);

        // Aksi lain dari popup membuka sheet yang sesuai di halaman detail.
        $this->get(route('items.show', [$item, 'aksi' => 'pindah']))->assertOk()->assertSee('id="sheet-pindah" data-autoshow', false);
    }

    public function test_only_admin_can_delete_and_manage_staff(): void
    {
        $item = $this->item();

        $this->actingAs($this->petugas)->delete(route('items.destroy', $item))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();

        $this->actingAs($this->admin)->delete(route('items.destroy', $item))->assertRedirect();
        $this->assertSoftDeleted($item);
        $this->post(route('users.store'), ['name' => 'Budi', 'email' => 'budi@rt.test', 'password' => 'rahasia123', 'role' => 'petugas'])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'budi@rt.test']);
    }

    public function test_live_search_returns_partial_list(): void
    {
        $this->item(['name' => 'Galon air']);
        $this->item(['name' => 'Tisu gulung']);

        $this->actingAs($this->petugas)->get(route('items.index', ['q' => 'galon']), ['X-Partial' => '1'])
            ->assertOk()->assertSee('Galon air')->assertDontSee('Tisu gulung')->assertDontSee('<html', false);
    }

    public function test_correction_sets_exact_stock_and_requires_reason(): void
    {
        $item = $this->item(['stock' => 10]);
        $this->actingAs($this->petugas);

        $this->post(route('movements.store', $item), ['type' => 'koreksi', 'qty' => 7])->assertSessionHasErrors('note');
        $this->post(route('movements.store', $item), ['type' => 'koreksi', 'qty' => 7, 'note' => 'Salah input kemarin'])->assertRedirect();

        $this->assertSame(7, $item->fresh()->stock);
        $last = $item->movements()->first();
        $this->assertSame(MovementType::Koreksi, $last->type);
        $this->assertSame(-3, $last->qty_change);
        $this->assertSame('Koreksi 10 → 7 roll', $last->summary());
    }

    public function test_usage_forecast_drives_shopping_list(): void
    {
        // Belum di bawah minimum (stok 20, min 4) tapi dipakai 3/hari → habis ±6 hari → masuk daftar belanja.
        $item = $this->item(['name' => 'Galon air', 'stock' => 110, 'min_stock' => 4, 'unit_price' => 21000]);
        $this->travel(-20)->days();
        $item->record(MovementType::Keluar, $this->petugas, ['qty' => 90]);
        $this->travelBack();

        $item = Item::query()->select('items.*')->withUsage()->find($item->id);
        $this->assertSame(20, $item->stock);
        $this->assertSame(6, $item->daysLeft());
        $this->assertTrue($item->runningOutSoon());
        $this->assertSame(22, $item->restockSuggestion()); // 3/hari × 14 hari = 42 − 20

        $this->actingAs($this->petugas)->get(route('shopping'))
            ->assertOk()->assertSee('Galon air')->assertSee('habis ±6 hari')->assertSeeInOrder(['beli', '22'], false)->assertSee('Rp 462.000');
    }

    public function test_purchase_price_updates_value_and_report(): void
    {
        $item = $this->item(['stock' => 0, 'unit_price' => null]);
        $this->actingAs($this->admin)->post(route('movements.store', $item), ['type' => 'masuk', 'qty' => 10, 'unit_price' => 4500])->assertRedirect();

        $item->refresh();
        $this->assertEquals(4500, $item->unit_price);
        $this->assertEquals(45000, $item->stockValue());
        $this->assertEquals(4500, $item->movements()->first()->unit_price);

        $this->get(route('reports.index'))->assertSee('Rp 45.000');
        $this->get(route('dashboard'))->assertSee('Nilai stok Rp 45.000');
    }

    public function test_expiry_keeps_nearest_date_and_shows_on_dashboard(): void
    {
        $item = $this->item(['stock' => 5, 'expires_at' => now()->addDays(10)->toDateString()]);
        $this->actingAs($this->petugas)->post(route('movements.store', $item), ['type' => 'masuk', 'qty' => 5, 'expires_at' => now()->addYear()->toDateString()]);

        $this->assertSame(now()->addDays(10)->toDateString(), $item->fresh()->expires_at->toDateString());
        $this->get(route('dashboard'))->assertSee('Kedaluwarsa')->assertSee('Tisu gulung');
    }

    public function test_stock_card_shows_opening_balance_and_running_total(): void
    {
        $item = $this->item(['stock' => 10]);
        $this->travel(-40)->days();
        $item->record(MovementType::Keluar, $this->petugas, ['qty' => 2]); // bulan lalu → saldo awal 8
        $this->travelBack();
        $item->record(MovementType::Masuk, $this->petugas, ['qty' => 5]);
        $item->record(MovementType::Keluar, $this->petugas, ['qty' => 3]);

        $this->actingAs($this->petugas)->get(route('items.stock-card', $item))
            ->assertOk()->assertSeeInOrder(['Saldo awal', '8', 'Masuk 5', '13', 'Keluar 3', '10'])->assertSee('Mengetahui');
    }

    public function test_movement_menu_records_by_item_code(): void
    {
        $item = $this->item(['stock' => 10]);
        $this->actingAs($this->petugas);

        $this->get(route('movements.create', ['jenis' => 'keluar', 'barang' => $item->code]))->assertOk()->assertSee($item->code);
        $this->post(route('movements.store-form'), ['type' => 'keluar', 'item' => $item->code, 'qty' => 4, 'to_location_id' => $this->igd->id, 'again' => 1])
            ->assertRedirect(route('movements.create', ['jenis' => 'keluar']));
        $this->assertSame(6, $item->fresh()->stock);

        $this->post(route('movements.store-form'), ['type' => 'keluar', 'item' => 'BRG-9999', 'qty' => 1])->assertSessionHasErrors('item');
        $this->get(route('movements.index', ['barang' => $item->code]))->assertOk()->assertSee('Keluar 4 roll ke IGD');
    }

    public function test_suggest_and_scan_lookup_find_items_by_name_code_or_barcode(): void
    {
        $item = $this->item(['name' => 'Galon air', 'barcode' => '8886008101053']);
        $this->actingAs($this->petugas);

        $this->getJson(route('items.suggest', ['q' => 'galon']))->assertOk()->assertJsonPath('0.code', $item->code);
        $this->getJson(route('items.suggest', ['q' => $item->code]))->assertJsonPath('0.name', 'Galon air');
        $this->getJson(route('scan.lookup', ['kode' => '8886008101053']))->assertOk()->assertJsonPath('code', $item->code);
        $this->getJson(route('scan.lookup', ['kode' => route('items.show', $item)]))->assertJsonPath('code', $item->code);
        $this->getJson(route('scan.lookup', ['kode' => 'tidak-ada']))->assertNotFound();
        $this->get(route('scan', ['kode' => '8886008101053']))->assertOk()->assertSee('id="sheet-scan"', false);
    }

    public function test_master_list_has_no_status_badges(): void
    {
        $this->item(['name' => 'Kursi roda', 'type' => ItemType::Aset, 'condition' => Condition::RusakBerat, 'min_stock' => 0]);

        $this->actingAs($this->petugas)->get(route('items.index'))->assertOk()->assertSee('Kursi roda')->assertDontSee('Rusak berat');
        $this->get(route('dashboard'))->assertSee('Perlu perbaikan')->assertSee('Rusak berat');
    }

    public function test_condition_is_recorded_as_mutation_not_master_data(): void
    {
        $this->actingAs($this->petugas)->get(route('items.create'))->assertOk()->assertDontSee('name="condition"', false);

        // Barang baru selalu "Baik" walau ada yang mengirim kondisi lain.
        $this->post(route('items.store'), [
            'name' => 'Kursi tunggu', 'category_id' => $this->category->id, 'location_id' => $this->gudang->id,
            'type' => 'aset', 'unit' => 'unit', 'stock' => 3, 'condition' => 'rusak_berat',
        ])->assertRedirect();
        $item = Item::where('name', 'Kursi tunggu')->firstOrFail();
        $this->assertSame(Condition::Baik, $item->condition);

        $this->post(route('movements.store', $item), ['type' => 'kondisi', 'condition' => 'rusak_ringan', 'note' => 'Kaki patah'])->assertRedirect();
        $this->get(route('items.show', $item))->assertOk()
            ->assertSeeInOrder(['Stok & mutasi', 'Rusak ringan', 'Mutasi kondisi', 'Kaki patah']);
        $this->get(route('movements.index'))->assertSee('Kondisi jadi Rusak ringan');
    }

    public function test_item_detail_separates_stock_tab_from_master_data_tab(): void
    {
        $item = $this->item(['unit_price' => 5000, 'barcode' => '8991234567891']);
        $this->actingAs($this->petugas);

        $this->get(route('items.show', $item))->assertOk()
            ->assertSeeInOrder(['id="tab-stok"', 'Stok sekarang', 'Nilai stok', 'Riwayat mutasi', 'id="tab-data"', 'Kode barang (SKU)', 'Harga / roll', 'Rp 5.000', '8991234567891'], false)
            ->assertDontSee('Jejak lokasi'); // belum pernah pindah

        $this->post(route('movements.store', $item), ['type' => 'pindah', 'to_location_id' => $this->igd->id])->assertRedirect();
        $this->get(route('items.show', $item))->assertSee('Jejak lokasi')->assertSee('1 perpindahan');

        // Form harian pendek: isian opsional dilipat, kecuali saat membuat varian.
        $this->get(route('items.create'))->assertSee('Jumlah awal')->assertSee('<details class="more" >', false);
        $this->get(route('items.create', ['dari' => $item->code]))->assertSee('<details class="more"  open >', false);
    }

    public function test_bell_counts_unread_stock_alerts_and_page_marks_them_read(): void
    {
        $item = $this->item(['stock' => 5, 'min_stock' => 4]);
        $this->actingAs($this->petugas)->get(route('dashboard'))->assertOk()->assertDontSee('belum dibaca');

        $this->actingAs($this->admin)->post(route('movements.store', $item), ['type' => 'keluar', 'qty' => 2])->assertRedirect(); // menipis
        $this->post(route('movements.store', $item), ['type' => 'keluar', 'qty' => 3])->assertRedirect(); // habis

        $this->actingAs($this->petugas)->get(route('dashboard'))->assertSee('2 belum dibaca');
        $this->get(route('notifications.index'))->assertOk()
            ->assertSeeInOrder(['Stok habis', 'Tisu gulung · sisa 0', 'Stok menipis', 'sisa 3 roll (min 4)']);
        $this->get(route('dashboard'))->assertDontSee('belum dibaca');

        // Dibaca per orang: admin masih punya 2 notifikasi baru.
        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('2 belum dibaca');
    }
}
