<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Support\Icon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function index()
    {
        return view('more', [
            'categories' => Category::withCount('items')->orderBy('name')->get(),
        ]);
    }

    public function storeLocation(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:locations,name'],
            'area' => ['nullable', 'string', 'max:80'],
        ], [], ['name' => 'nama ruangan', 'area' => 'gedung/lantai']);

        $location = Location::create($data);

        return redirect()->route('locations.show', $location)->with('toast', "Ruangan {$location->name} ditambahkan");
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name'],
            'icon' => ['nullable', Rule::in(Icon::CATEGORY)],
        ], [], ['name' => 'nama kategori']);

        Category::create(['name' => $data['name'], 'icon' => $data['icon'] ?? 'box']);

        return back()->with('toast', "Kategori {$data['name']} ditambahkan");
    }
}
