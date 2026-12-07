<?php

namespace App\Http\Controllers;

use App\Models\Item;

/** Daftar belanja otomatis dari barang habis pakai yang stoknya di bawah batas. */
class ShoppingListController extends Controller
{
    public function __invoke()
    {
        $items = Item::lowStock()->with('location')->orderBy('name')->get();

        $lines = $items->values()->map(fn (Item $item, $i) => ($i + 1).". {$item->name} — {$item->restockSuggestion()} {$item->unit} (sisa {$item->stock})");
        $text = "*Daftar belanja Rumah Tangga*\n".now()->translatedFormat('l, j F Y')."\n\n".$lines->implode("\n");

        return view('shopping', [
            'items' => $items,
            'shareText' => $text,
        ]);
    }
}
