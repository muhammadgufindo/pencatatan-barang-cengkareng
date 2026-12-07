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

        $this->get(route('reports.index'))->assertOk()->assertSee('Per ruangan')->assertSee('IGD');
        $this->get(route('reports.items'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('reports.movements'))->assertOk();
        $this->get(route('labels.sheet'))->assertOk()->assertSee('<svg', false);
        $this->get(route('shopping'))->assertOk()->assertSee('Tisu gulung')->assertSee('+7');
    }

    public function test_scan_accepts_url_code_or_number(): void
    {
        $item = $this->item();
        $this->actingAs($this->petugas);

        foreach ([route('items.show', $item), strtolower($item->code), (string) $item->id, 'BRG'.$item->id] as $input) {
            $this->get(route('scan.find', ['kode' => $input]))->assertRedirect(route('items.show', $item));
        }
        $this->get(route('scan.find', ['kode' => 'BRG-9999']))->assertRedirect(route('scan'));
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
}
