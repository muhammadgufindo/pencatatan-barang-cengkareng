<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;

class LocationController extends Controller
{
    public function index()
    {
        return view('locations.index', [
            'locations' => Location::withCount([
                'items',
                'items as attention_count' => fn ($q) => $q->where(fn ($w) => $w->needsRepair()->orWhere(fn ($l) => $l->lowStock())),
            ])->orderBy('name')->get(),
        ]);
    }

    public function show(Location $location)
    {
        return view('locations.show', [
            'location' => $location,
            'items' => Item::with(['category', 'location'])->where('location_id', $location->id)->orderBy('name')->get(),
        ]);
    }
}
