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

        // Infinite scroll: halaman berikutnya hanya butuh kartu-kartunya.
        if ($request->header('X-Append')) {
            return view('items._tiles', ['items' => $items]);
        }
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

    /** Saran nama saat mengetik + peringatan barang yang sudah ada (cegah data dobel). */
    public function suggest(Request $request)
    {
        $term = trim($request->string('q')->toString());
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }
        $codeLike = '%'.str_replace(['%', '_'], ['\\%', '\\_'], strtoupper($term)).'%';

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

        return Item::query()
            ->with('location')
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $codeLike)->orWhere('barcode', $term))
            ->when($request->integer('except'), fn ($q, $id) => $q->whereKeyNot($id))
            ->orderByRaw('name = ? desc', [$term])->orderBy('name')
            ->limit(6)
            ->get()
            ->map(fn (Item $i) => self::pickPayload($i));
    }

    /** Data ringkas barang untuk saran nama & pemilih barang di form mutasi. */
    public static function pickPayload(Item $i): array
    {
        return [
            'code' => $i->code,
            'name' => $i->name,
            'label' => $i->fullName(),
            'meta' => $i->code.' · '.$i->location->name,
            'stock' => $i->stock,
            'unit' => $i->unit,
            'location' => $i->location->name,
            'location_id' => $i->location_id,
            'on_loan' => $i->isOnLoan(),
            'consumable' => $i->isConsumable(),
            'url' => route('items.show', $i),
            'variant' => route('items.create', ['dari' => $i->code]),
        ];
    }

    public function create(Request $request)
    {
        // "+ Varian lain": salin data barang asal, petugas tinggal ganti ukuran/model & foto.
        if ($source = Item::where('code', $request->string('dari')->toString())->first()) {
            return view('items.form', [
                'item' => new Item([
                    ...$source->only(['name', 'brand_model', 'category_id', 'location_id', 'type', 'unit', 'min_stock', 'unit_price']),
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
                ->with('toast', "{$item->fullName()} tersimpan · {$item->code}");
        }

        return redirect()->route('items.show', $item)->with('toast', 'Tersimpan · {$item->code}');
    }

    public function show(Item $item)
    {
        $item->load(['category', 'location', 'creator', 'loanHome']);
        $item->dailyUsage();

        return view('items.show', [
            'item' => $item,
            'variants' => $item->variants(),
            'lastCondition' => $item->movements()->where('type', MovementType::Kondisi)->with('user')->first(),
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

        return redirect()->route('items.show', $item)->with('toast', 'Perubahan disimpan');
    }

    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()->route('items.index')->with('toast', "{$item->name} dihapus");
    }

    private function validated(Request $request, bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'size' => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'brand_model' => ['nullable', 'string', 'max:80'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'type' => ['required', Rule::enum(ItemType::class)],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'expires_at' => ['nullable', 'date'],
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
            'unit_price' => 'harga satuan',
            'expires_at' => 'kedaluwarsa',
            'photo' => 'foto',
        ]);
        unset($data['photo']);
        $consumable = $data['type'] === ItemType::HabisPakai->value;
        $data['min_stock'] = $consumable ? (int) ($data['min_stock'] ?? 0) : 0;
        $data['expires_at'] = $consumable ? ($data['expires_at'] ?? null) : null;
        $data['unit_price'] = ($data['unit_price'] ?? '') === '' ? null : $data['unit_price'];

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
