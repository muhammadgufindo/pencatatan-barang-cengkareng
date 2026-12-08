<?php

namespace App\Http\Controllers;

use App\Enums\Condition;
use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\Movement;
use App\Support\PhotoStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MovementController extends Controller
{
    public function index(Request $request)
    {
        $type = MovementType::tryFrom($request->string('jenis')->toString());
        $month = $request->string('bulan')->toString();
        $month = preg_match('/^\d{4}-\d{2}$/', $month) ? $month : null;

        $movements = Movement::query()
            ->with(['item', 'user', 'fromLocation', 'toLocation'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($request->string('barang')->toString(), fn ($q, $code) => $q->whereHas('item', fn ($i) => $i->withTrashed()->where('code', $code)))
            ->when($month, fn ($q) => $q->whereBetween('created_at', [
                now()->parse($month.'-01')->startOfMonth(),
                now()->parse($month.'-01')->endOfMonth(),
            ]))
            ->latest('created_at')->latest('id')
            ->paginate(30)
            ->withQueryString();

        if ($request->header('X-Append')) {
            return view('movements._rows', ['movements' => $movements]);
        }

        return view('movements.index', [
            'movements' => $movements,
            'type' => $type,
            'month' => $month,
            'types' => MovementType::cases(),
            'itemFilter' => Item::withTrashed()->where('code', $request->string('barang')->toString())->first(),
        ]);
    }

    /** Jenis yang bisa dicatat lewat form (Baru & Opname punya alurnya sendiri). */
    public const FORM_TYPES = [
        MovementType::Masuk, MovementType::Keluar, MovementType::Pindah, MovementType::Pinjam,
        MovementType::Kembali, MovementType::Kondisi, MovementType::Koreksi,
    ];

    /** Form mutasi: pilih jenis, pilih barang (cari/scan), isi detail. */
    public function create(Request $request)
    {
        return view('movements.create', [
            'type' => MovementType::tryFrom($request->string('jenis')->toString()) ?? MovementType::Keluar,
            'types' => self::FORM_TYPES,
            'item' => Item::with(['location', 'category'])->where('code', $request->string('barang')->toString())->first(),
            'qty' => max(1, $request->integer('qty', 1)),
            'locations' => Location::orderBy('name')->get(),
            'conditions' => Condition::cases(),
        ]);
    }

    /** Simpan dari menu Mutasi. */
    public function storeFromForm(Request $request)
    {
        $request->validate(['item' => ['required', 'string', 'exists:items,code']], ['item.exists' => 'Barang tidak ditemukan.'], ['item' => 'barang']);
        $item = Item::where('code', $request->string('item')->toString())->firstOrFail();
        $type = MovementType::tryFrom($request->string('type')->toString());

        $movement = $this->apply($request, $item, $type);
        $message = $movement ? $item->fullName().' · '.$movement->summary() : 'Jumlah sudah sama, tidak ada yang dikoreksi';

        if ($request->boolean('again')) {
            return redirect()->route('movements.create', ['jenis' => $type->value])->with('toast', $message);
        }

        return redirect()->route('movements.index')->with('toast', $message);
    }

    /** Jalan pintas dari halaman detail barang (setelah scan). */
    public function store(Request $request, Item $item)
    {
        $movement = $this->apply($request, $item, MovementType::tryFrom($request->string('type')->toString()));
        $toast = $movement ? $movement->summary() : 'Jumlah sudah sama, tidak ada yang dikoreksi';

        // Dari popup hasil scan: kembali ke kamera supaya bisa langsung scan barang berikutnya.
        if ($request->input('kembali') === 'scan') {
            return redirect()->route('scan')->with('toast', $item->name.' · '.$toast.' · sisa '.$item->refresh()->stock.' '.$item->unit);
        }

        return redirect()->route('items.show', $item)->with('toast', $toast);
    }

    private function apply(Request $request, Item $item, ?MovementType $type): ?Movement
    {
        abort_unless(in_array($type, self::FORM_TYPES, true), 422);
        if ($type === MovementType::Koreksi && $request->filled('qty') && (int) $request->input('qty') === $item->stock) {
            return null;
        }
        if ($type === MovementType::Pinjam && $item->isConsumable()) {
            throw ValidationException::withMessages(['type' => 'Barang habis pakai tidak dipinjamkan. Pakai "Keluar".']);
        }
        $relocating = in_array($type, [MovementType::Pindah, MovementType::Pinjam], true);

        $data = $request->validate([
            'qty' => [
                Rule::requiredIf(in_array($type, [MovementType::Masuk, MovementType::Keluar, MovementType::Koreksi], true)), 'nullable', 'integer',
                $type === MovementType::Koreksi ? 'min:0' : 'min:1', 'max:1000000',
            ],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'expires_at' => ['nullable', 'date'],
            'to_location_id' => [
                Rule::requiredIf($relocating), 'nullable', 'integer', 'exists:locations,id',
                Rule::when($relocating, Rule::notIn([$item->location_id])),
            ],
            'handler' => [Rule::requiredIf($type === MovementType::Pinjam), 'nullable', 'string', 'max:80'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
            'condition' => [Rule::requiredIf($type === MovementType::Kondisi), 'nullable', Rule::enum(Condition::class)],
            // Koreksi wajib beralasan supaya selisih stok bisa dipertanggungjawabkan.
            'note' => [Rule::requiredIf($type === MovementType::Koreksi), 'nullable', 'string', 'max:255'],
            'photo' => PhotoStore::RULES,
        ], [
            'to_location_id.not_in' => 'Barang sudah ada di ruangan itu.',
        ], [
            'qty' => 'jumlah',
            'to_location_id' => 'ruangan tujuan',
            'condition' => 'kondisi',
            'handler' => $type === MovementType::Pinjam ? 'nama peminjam' : 'penerima',
            'due_at' => 'batas kembali',
            'unit_price' => 'harga satuan',
            'expires_at' => 'kedaluwarsa',
            'note' => $type === MovementType::Koreksi ? 'alasan' : 'catatan',
        ]);

        $data['photo_path'] = PhotoStore::put($request->file('photo'));
        $movement = $item->record($type, $request->user(), $data);
        $movement->setRelation('item', $item);

        return $movement;
    }
}
