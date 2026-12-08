<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    /**
     * Halaman Scan. Dengan ?kode=… barangnya langsung muncul di popup Keluar/Masuk,
     * jadi petugas tidak perlu membuka halaman detail untuk mencatat.
     */
    public function show(Request $request)
    {
        $raw = trim($request->string('kode')->toString());
        $item = self::resolve($raw);

        if ($raw !== '' && ! $item) {
            return redirect()->route('scan')->withInput()->with('toast', "Kode \"{$raw}\" tidak ditemukan");
        }

        return view('scan', [
            'item' => $item?->load('location', 'category'),
            'locations' => $item ? Location::orderBy('name')->get() : collect(),
            // Contoh label nyata supaya saat demo ada yang bisa langsung di-scan dari HP lain.
            'sample' => Item::with('location')->orderBy('id')->first(),
        ]);
    }

    /** Menerima isi QR (URL lengkap), kode "BRG-0007", angka "7", atau barcode pabrik di kemasan. */
    public function find(Request $request)
    {
        return redirect()->route('scan', ['kode' => trim($request->string('kode')->toString())]);
    }

    /** Versi JSON untuk pemilih barang di form mutasi. */
    public function lookup(Request $request)
    {
        $item = self::resolve(trim($request->string('kode')->toString()));
        abort_unless($item, 404);

        return response()->json(ItemController::pickPayload($item->load('location')));
    }

    public static function resolve(string $raw): ?Item
    {
        if ($raw === '') {
            return null;
        }
        if ($byBarcode = Item::where('barcode', $raw)->first()) {
            return $byBarcode;
        }
        if (preg_match('~/barang/([A-Za-z0-9-]+)~', $raw, $m)) {
            $raw = $m[1];
        }
        $code = strtoupper($raw);
        if (ctype_digit($code)) {
            $code = sprintf('BRG-%04d', (int) $code);
        } elseif (preg_match('/^BRG-?(\d+)$/', $code, $m)) {
            $code = sprintf('BRG-%04d', (int) $m[1]);
        }

        return Item::where('code', $code)->first();
    }
}
