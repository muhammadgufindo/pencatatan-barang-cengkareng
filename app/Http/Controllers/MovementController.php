<?php

namespace App\Http\Controllers;

use App\Enums\Condition;
use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Movement;
use App\Support\PhotoStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
            ->when($month, fn ($q) => $q->whereBetween('created_at', [
                now()->parse($month.'-01')->startOfMonth(),
                now()->parse($month.'-01')->endOfMonth(),
            ]))
            ->latest('created_at')->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('movements.index', [
            'movements' => $movements,
            'type' => $type,
            'month' => $month,
            'types' => MovementType::cases(),
        ]);
    }

    public function store(Request $request, Item $item)
    {
        $type = MovementType::tryFrom($request->string('type')->toString());
        abort_unless(in_array($type, [MovementType::Masuk, MovementType::Keluar, MovementType::Pindah, MovementType::Kondisi, MovementType::Pinjam, MovementType::Kembali], true), 422);
        $relocating = in_array($type, [MovementType::Pindah, MovementType::Pinjam], true);

        $data = $request->validate([
            'qty' => [Rule::requiredIf(in_array($type, [MovementType::Masuk, MovementType::Keluar], true)), 'nullable', 'integer', 'min:1', 'max:1000000'],
            'to_location_id' => [
                Rule::requiredIf($relocating), 'nullable', 'integer', 'exists:locations,id',
                Rule::when($relocating, Rule::notIn([$item->location_id])),
            ],
            'handler' => [Rule::requiredIf($type === MovementType::Pinjam), 'nullable', 'string', 'max:80'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
            'condition' => [Rule::requiredIf($type === MovementType::Kondisi), 'nullable', Rule::enum(Condition::class)],
            'note' => ['nullable', 'string', 'max:255'],
            'photo' => PhotoStore::RULES,
        ], [
            'to_location_id.not_in' => 'Barang sudah ada di ruangan itu.',
        ], [
            'qty' => 'jumlah',
            'to_location_id' => 'ruangan tujuan',
            'condition' => 'kondisi',
            'handler' => $type === MovementType::Pinjam ? 'nama peminjam' : 'penerima',
            'due_at' => 'batas kembali',
        ]);

        $data['photo_path'] = PhotoStore::put($request->file('photo'));
        $movement = $item->record($type, $request->user(), $data);
        $movement->setRelation('item', $item);

        return redirect()->route('items.show', $item)->with('toast', '✅ '.$movement->summary());
    }
}
