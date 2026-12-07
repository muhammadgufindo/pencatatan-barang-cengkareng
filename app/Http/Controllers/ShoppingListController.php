<?php

namespace App\Http\Controllers;

use App\Enums\ItemType;
use App\Models\Item;

/**
 * Daftar belanja otomatis: barang habis pakai yang sudah di bawah batas minimum
 * ATAU menurut pola pemakaian 30 hari terakhir akan habis dalam seminggu.
 */
class ShoppingListController extends Controller
{
    public function __invoke()
    {
        $items = Item::query()->select('items.*')->withUsage()
            ->where('type', ItemType::HabisPakai)
            ->with(['location', 'category'])
            ->get()
            ->filter(fn (Item $item) => $item->isLow() || $item->runningOutSoon())
            ->sortBy(fn (Item $item) => $item->daysLeft() ?? PHP_INT_MAX)
            ->values();

        $estimate = $items->sum(fn (Item $item) => $item->restockSuggestion() * (float) $item->unit_price);

        $lines = $items->map(fn (Item $item, $i) => ($i + 1).". {$item->fullName()} — {$item->restockSuggestion()} {$item->unit} (sisa {$item->stock})");
        $text = "*Daftar belanja Rumah Tangga*\n".now()->translatedFormat('l, j F Y')."\n\n".$lines->implode("\n")
            .($estimate > 0 ? "\n\nPerkiraan biaya: ".rupiah($estimate) : '');

        return view('shopping', [
            'items' => $items,
            'estimate' => $estimate,
            'shareText' => $text,
        ]);
    }
}
