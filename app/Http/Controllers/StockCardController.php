<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Movement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Kartu stok (kartu persediaan): saldo awal, mutasi masuk/keluar, dan sisa berjalan per bulan. */
class StockCardController extends Controller
{
    public function __invoke(Request $request, Item $item)
    {
        $value = $request->string('bulan')->toString();
        $month = preg_match('/^\d{4}-\d{2}$/', $value)
            ? CarbonImmutable::createFromFormat('!Y-m', $value)
            : CarbonImmutable::now()->startOfMonth();
        [$from, $to] = [$month->startOfMonth(), $month->endOfMonth()];

        $opening = (int) (Movement::where('item_id', $item->id)->where('created_at', '<', $from)
            ->latest('created_at')->latest('id')->value('stock_after') ?? 0);

        $rows = Movement::with(['user', 'toLocation', 'fromLocation'])
            ->where('item_id', $item->id)
            ->whereBetween('created_at', [$from, $to])
            ->where(fn ($q) => $q->where('qty_change', '!=', 0)->orWhere('type', MovementType::Baru))
            ->oldest('created_at')->oldest('id')
            ->get()
            ->map(function (Movement $m) use ($item) {
                $m->setRelation('item', $item);
                // Pencatatan pertama dianggap "masuk" sebesar stok awalnya.
                $in = $m->type === MovementType::Baru ? $m->stock_after : max(0, $m->qty_change);

                return ['m' => $m, 'in' => $in, 'out' => max(0, -$m->qty_change)];
            });

        return view('items.stock-card', [
            'item' => $item->load(['category', 'location']),
            'month' => $month,
            'opening' => $opening,
            'rows' => $rows,
            'closing' => $rows->isNotEmpty() ? $rows->last()['m']->stock_after : $opening,
        ]);
    }
}
