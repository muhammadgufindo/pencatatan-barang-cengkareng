<?php

namespace App\Http\Controllers;

use App\Enums\Condition;
use App\Enums\ItemType;
use App\Enums\MovementType;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Support\PhotoStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public const UNITS = ['pcs', 'unit', 'buah', 'set', 'dus', 'pak', 'rim', 'roll', 'botol', 'galon', 'liter', 'lembar'];

    public function index(Request $request)
    {
        $filter = $request->string('f')->toString() ?: 'semua';

        $items = Item::query()
            ->with(['category', 'location'])
            ->search($request->string('q')->toString())
            ->when($filter === 'habis', fn ($q) => $q->where('type', ItemType::HabisPakai))
            ->when($filter === 'aset', fn ($q) => $q->where('type', ItemType::Aset))
            ->when($filter === 'menipis', fn ($q) => $q->lowStock())
            ->when($filter === 'rusak', fn ($q) => $q->needsRepair())
            ->when($filter === 'dipinjam', fn ($q) => $q->onLoan())
            ->when($request->integer('ruangan'), fn ($q, $id) => $q->where('location_id', $id))
            ->when($request->integer('kategori'), fn ($q, $id) => $q->where('category_id', $id))
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        if ($request->header('X-Partial')) {
            return view('items._list', ['items' => $items]);
        }

        return view('items.index', [
            'items' => $items,
            'filter' => $filter,
            'locations' => Location::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        // "+ Varian lain": salin data barang asal, petugas tinggal ganti ukuran/model & foto.
        if ($source = Item::where('code', $request->string('dari')->toString())->first()) {
            return view('items.form', [
                'item' => new Item([
                    ...$source->only(['name', 'brand_model', 'category_id', 'location_id', 'type', 'unit', 'min_stock']),
                    'size' => null,
                    'stock' => 0,
                    'condition' => Condition::Baik,
                ]),
                'variantOf' => $source,
                ...$this->formOptions(),
            ]);
        }

        return view('items.form', [
            'item' => new Item([
                'type' => ItemType::Aset,
                'unit' => 'pcs',
                'stock' => 1,
                'min_stock' => 0,
                'condition' => Condition::Baik,
                'location_id' => $request->integer('ruangan') ?: $request->session()->get('last_location_id'),
                'category_id' => $request->session()->get('last_category_id'),
            ]),
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, creating: true);

        $item = Item::create([
            ...$data,
            'photo_path' => PhotoStore::put($request->file('photo')),
            'created_by' => $request->user()->id,
        ]);
        $item->record(MovementType::Baru, $request->user(), ['note' => $data['notes'] ?? null]);

        // Petugas biasanya mencatat banyak barang di ruangan yang sama: ingat pilihan terakhir.
        $request->session()->put('last_location_id', $item->location_id);
        $request->session()->put('last_category_id', $item->category_id);

        if ($request->boolean('again')) {
            return redirect()->route('items.create')
                ->with('toast', "✅ {$item->fullName()} tersimpan ({$item->code}). Lanjut jepret berikutnya!");
        }

        return redirect()->route('items.show', $item)->with('toast', '✅ Barang tersimpan. Tempel label QR-nya ya!');
    }

    public function show(Item $item)
    {
        $item->load(['category', 'location', 'creator', 'loanHome']);

        return view('items.show', [
            'item' => $item,
            'variants' => $item->variants(),
            'journey' => $item->journey(),
            'movements' => $item->movements()->with(['user', 'fromLocation', 'toLocation'])->limit(30)->get(),
            'locations' => Location::orderBy('name')->get(),
            'conditions' => Condition::cases(),
        ]);
    }

    public function edit(Item $item)
    {
        return view('items.form', ['item' => $item, ...$this->formOptions()]);
    }

    public function update(Request $request, Item $item)
    {
        $data = $this->validated($request, creating: false);

        if ($request->hasFile('photo')) {
            PhotoStore::delete($item->photo_path);
            $data['photo_path'] = PhotoStore::put($request->file('photo'));
        }

        $item->update($data);

        return redirect()->route('items.show', $item)->with('toast', '✅ Perubahan disimpan.');
    }

    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('items.index')->with('toast', "🗑️ {$item->name} dihapus dari daftar.");
    }

    private function validated(Request $request, bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'size' => ['nullable', 'string', 'max:40'],
            'brand_model' => ['nullable', 'string', 'max:80'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'type' => ['required', Rule::enum(ItemType::class)],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => PhotoStore::RULES,
        ];

        // Lokasi, jumlah, dan kondisi hanya diisi saat pertama dicatat.
        // Setelah itu wajib lewat tombol Masuk/Keluar/Pindah/Kondisi supaya riwayatnya tercatat.
        if ($creating) {
            $rules += [
                'location_id' => ['required', 'integer', 'exists:locations,id'],
                'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
                'condition' => ['required', Rule::enum(Condition::class)],
            ];
        }

        $data = $request->validate($rules, [], [
            'name' => 'nama barang',
            'size' => 'ukuran',
            'brand_model' => 'merek/model',
            'category_id' => 'kategori',
            'location_id' => 'ruangan',
            'stock' => 'jumlah',
            'min_stock' => 'stok minimum',
            'photo' => 'foto',
        ]);
        unset($data['photo']);
        $data['min_stock'] = $data['type'] === ItemType::HabisPakai->value ? (int) ($data['min_stock'] ?? 0) : 0;

        return $data;
    }

    private function formOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'types' => ItemType::cases(),
            'conditions' => array_filter(Condition::cases(), fn ($c) => $c !== Condition::Hilang),
            'units' => self::UNITS,
        ];
    }
}
