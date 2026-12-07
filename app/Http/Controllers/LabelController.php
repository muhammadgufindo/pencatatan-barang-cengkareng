<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Support\Qr;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function show(Item $item)
    {
        return view('labels.sheet', ['items' => collect([$item->load('location')]), 'title' => "Label {$item->code}", 'back' => route('items.show', $item)]);
    }

    /** Satu lembar A4 berisi label QR untuk seluruh barang di satu ruangan. */
    public function sheet(Request $request)
    {
        $location = Location::find($request->integer('ruangan'));
        $items = Item::with('location')
            ->when($location, fn ($q) => $q->where('location_id', $location->id))
            ->orderBy('name')
            ->limit(200)
            ->get();

        return view('labels.sheet', [
            'items' => $items,
            'title' => 'Label QR '.($location->name ?? 'semua barang'),
            'back' => $location ? route('locations.show', $location) : route('reports.index'),
        ]);
    }

    public function qr(Item $item)
    {
        return response(Qr::svg(route('items.show', $item), 320), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
