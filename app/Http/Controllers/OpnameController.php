<?php

namespace App\Http\Controllers;

use App\Enums\Condition;
use App\Enums\MovementType;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** "Cek ruangan" = stock opname versi sederhana: keliling ruangan, cocokkan jumlah & kondisi. */
class OpnameController extends Controller
{
    public function create(Location $location)
    {
        return view('opname.create', [
            'location' => $location,
            'items' => $location->items()->with('category')->orderBy('name')->get(),
            'conditions' => Condition::cases(),
        ]);
    }

    public function store(Request $request, Location $location)
    {
        $items = $location->items()->get()->keyBy('id');

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'items.*.condition' => ['required', Rule::enum(Condition::class)],
        ]);

        $diff = 0;
        DB::transaction(function () use ($data, $items, $request, $location, &$diff) {
            foreach ($data['items'] as $id => $row) {
                $item = $items->get((int) $id);
                if (! $item) {
                    continue;
                }
                $sameCondition = $item->condition->value === $row['condition'];
                // Yang sesuai tidak dicatat satu per satu (tanggal cek ruangan sudah mewakili).
                if ((int) $row['qty'] === $item->stock && $sameCondition) {
                    continue;
                }
                $diff++;
                $item->record(MovementType::Opname, $request->user(), [
                    'qty' => (int) $row['qty'],
                    'condition' => $sameCondition ? null : $row['condition'],
                    'note' => 'Cek ruangan '.$location->name,
                ]);
            }
            $location->update(['last_checked_at' => now()]);
        });

        $checked = count($data['items']);
        $message = $diff === 0
            ? "{$checked} barang dicek · semua sesuai"
            : "{$checked} barang dicek · {$diff} diperbarui";

        return redirect()->route('locations.show', $location)->with('toast', $message);
    }
}
