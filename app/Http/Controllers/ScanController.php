<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    public function show()
    {
        return view('scan');
    }

    /** Menerima isi QR (URL lengkap), kode "BRG-0007", atau cukup angka "7". */
    public function find(Request $request)
    {
        $raw = trim($request->string('kode')->toString());

        if (preg_match('~/barang/([A-Za-z0-9-]+)~', $raw, $m)) {
            $raw = $m[1];
        }
        $code = strtoupper($raw);
        if (ctype_digit($code)) {
            $code = sprintf('BRG-%04d', (int) $code);
        } elseif (preg_match('/^BRG-?(\d+)$/', $code, $m)) {
            $code = sprintf('BRG-%04d', (int) $m[1]);
        }

        $item = $code !== '' ? Item::where('code', $code)->first() : null;

        if (! $item) {
            return redirect()->route('scan')->withInput()
                ->with('toast', "🤔 Kode \"{$raw}\" tidak ditemukan.");
        }

        return redirect()->route('items.show', $item);
    }
}
