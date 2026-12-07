<?php

namespace App\Http\Controllers;

use App\Enums\Condition;
use App\Enums\ItemType;
use App\Enums\MovementType;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Movement;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    private const IMPORT_COLUMNS = ['nama', 'ukuran', 'merek_model', 'barcode', 'kategori', 'ruangan', 'jenis', 'jumlah', 'satuan', 'stok_minimum', 'harga_satuan', 'kedaluwarsa', 'kondisi', 'catatan'];

    public function index(Request $request)
    {
        $month = $this->month($request);
        $range = [$month->startOfMonth(), $month->endOfMonth()];

        $sumOf = fn (MovementType $type, array $between) => (int) abs(Movement::where('type', $type)->whereBetween('created_at', $between)->sum('qty_change'));

        $trend = collect(range(5, 0))->map(function (int $back) use ($month, $sumOf) {
            $m = $month->subMonthsNoOverflow($back);
            $between = [$m->startOfMonth(), $m->endOfMonth()];

            return ['label' => $m->translatedFormat('M'), 'in' => $sumOf(MovementType::Masuk, $between), 'out' => $sumOf(MovementType::Keluar, $between)];
        });

        $topUsed = Movement::query()
            ->select('item_id', DB::raw('SUM(-qty_change) as total'))
            ->where('type', MovementType::Keluar)->whereBetween('created_at', $range)
            ->groupBy('item_id')->orderByDesc('total')->limit(8)
            ->with('item')->get();

        $byRoom = Movement::query()
            ->select('to_location_id', DB::raw('SUM(-qty_change) as total'), DB::raw('COUNT(*) as times'))
            ->where('type', MovementType::Keluar)->whereBetween('created_at', $range)->whereNotNull('to_location_id')
            ->groupBy('to_location_id')->orderByDesc('total')->limit(8)
            ->with('toLocation')->get();

        $conditions = Item::query()->select('condition', DB::raw('COUNT(*) as total'))->groupBy('condition')->pluck('total', 'condition');

        $spent = (float) Movement::where('type', MovementType::Masuk)->whereBetween('created_at', $range)
            ->sum(DB::raw('qty_change * COALESCE(unit_price, 0)'));
        $valueByCategory = Item::query()
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->whereNull('items.deleted_at')
            ->groupBy('categories.name')
            ->selectRaw('categories.name as name, SUM(items.stock * COALESCE(items.unit_price, 0)) as total')
            ->orderByDesc('total')
            ->pluck('total', 'name')
            ->map(fn ($v) => (float) $v)
            ->filter();

        return view('reports.index', [
            'month' => $month,
            'stockValue' => (float) Item::query()->sum(DB::raw('stock * COALESCE(unit_price, 0)')),
            'spent' => $spent,
            'valueByCategory' => $valueByCategory,
            'summary' => [
                'in' => $sumOf(MovementType::Masuk, $range),
                'out' => $sumOf(MovementType::Keluar, $range),
                'moves' => Movement::whereIn('type', [MovementType::Pindah, MovementType::Pinjam, MovementType::Kembali])->whereBetween('created_at', $range)->count(),
                'checks' => Movement::where('type', MovementType::Opname)->whereBetween('created_at', $range)->count(),
            ],
            'trend' => $trend,
            'topUsed' => $topUsed,
            'byRoom' => $byRoom,
            'conditions' => collect(Condition::cases())->mapWithKeys(fn (Condition $c) => [$c->label() => ['tone' => $c->tone(), 'total' => (int) ($conditions[$c->value] ?? 0)]]),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function items()
    {
        $rows = Item::with(['category', 'location'])->orderBy('name')->lazy();

        return $this->csv('barang-rt-'.now()->format('Y-m-d').'.csv', ['kode', ...self::IMPORT_COLUMNS, 'nilai_stok', 'status_pinjam', 'dicatat'], function ($out) use ($rows) {
            foreach ($rows as $i) {
                fputcsv($out, [
                    $i->code, $i->name, $i->size, $i->brand_model, $i->barcode, $i->category->name, $i->location->name, $i->type->label(),
                    $i->stock, $i->unit, $i->min_stock, $i->unit_price !== null ? (int) $i->unit_price : '', $i->expires_at?->format('Y-m-d'),
                    $i->condition->label(), $i->notes, $i->stockValue() !== null ? (int) $i->stockValue() : '',
                    $i->isOnLoan() ? "Dipinjam {$i->loan_borrower}" : '', $i->created_at->format('Y-m-d H:i'),
                ], ';');
            }
        });
    }

    public function movements(Request $request)
    {
        $month = $this->month($request);
        $rows = Movement::with(['item', 'user', 'fromLocation', 'toLocation'])
            ->whereBetween('created_at', [$month->startOfMonth(), $month->endOfMonth()])
            ->oldest('created_at')->lazy();

        return $this->csv('mutasi-rt-'.$month->format('Y-m').'.csv', ['waktu', 'kode', 'barang', 'jenis', 'perubahan', 'stok_setelah', 'harga_satuan', 'dari', 'ke', 'penerima', 'catatan', 'petugas'], function ($out) use ($rows) {
            foreach ($rows as $m) {
                fputcsv($out, [
                    $m->created_at->format('Y-m-d H:i'), $m->item?->code, $m->item?->fullName(), $m->type->label(),
                    $m->qty_change, $m->stock_after, $m->unit_price !== null ? (int) $m->unit_price : '', $m->fromLocation?->name, $m->toLocation?->name, $m->handler, $m->note, $m->user?->name,
                ], ';');
            }
        });
    }

    public function template()
    {
        return $this->csv('template-impor-barang.csv', self::IMPORT_COLUMNS, function ($out) {
            fputcsv($out, ['Kursi roda', '', 'GEA FS809', '', 'Alat Medis Umum', 'IGD', 'aset', 4, 'unit', '', 1850000, '', 'baik', 'Dari spreadsheet lama'], ';');
            fputcsv($out, ['Sarung tangan nitril', 'M', 'Sensi', '8991234567891', 'Kebersihan', 'Gudang Umum', 'habis pakai', 12, 'dus', 5, 65000, '2027-08-31', 'baik', ''], ';');
        });
    }

    /** Pindahan dari spreadsheet lama: kategori & ruangan yang belum ada dibuat otomatis. */
    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:4096']], [], ['file' => 'file CSV']);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $first = (string) fgets($handle);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => Str::snake(trim(strtolower($h))), str_getcsv($first, $delimiter));

        $created = 0;
        $skipped = [];
        $line = 1;

        DB::transaction(function () use ($handle, $delimiter, $header, $request, &$created, &$skipped, &$line) {
            while (($cols = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;
                if (count(array_filter($cols, fn ($c) => trim((string) $c) !== '')) === 0) {
                    continue;
                }
                $row = array_combine($header, array_pad(array_slice($cols, 0, count($header)), count($header), null));
                $name = trim((string) ($row['nama'] ?? ''));
                if ($name === '') {
                    $skipped[] = "baris {$line}: nama kosong";

                    continue;
                }

                $type = str_contains(strtolower((string) ($row['jenis'] ?? '')), 'habis') ? ItemType::HabisPakai : ItemType::Aset;
                $condition = collect(Condition::cases())->first(
                    fn (Condition $c) => Str::slug($c->label(), '_') === Str::slug((string) ($row['kondisi'] ?? ''), '_') || $c->value === ($row['kondisi'] ?? null)
                ) ?? Condition::Baik;

                $item = Item::create([
                    'name' => Str::limit($name, 120, ''),
                    'size' => Str::limit(trim((string) ($row['ukuran'] ?? '')), 40, '') ?: null,
                    'brand_model' => Str::limit(trim((string) ($row['merek_model'] ?? '')), 80, '') ?: null,
                    'barcode' => Str::limit(trim((string) ($row['barcode'] ?? '')), 64, '') ?: null,
                    'unit_price' => is_numeric($price = str_replace(['Rp', '.', ' '], '', (string) ($row['harga_satuan'] ?? ''))) ? (float) $price : null,
                    'expires_at' => $type === ItemType::HabisPakai && strtotime((string) ($row['kedaluwarsa'] ?? '')) ? Carbon::parse($row['kedaluwarsa'])->toDateString() : null,
                    'category_id' => Category::firstOrCreate(['name' => trim((string) ($row['kategori'] ?? '')) ?: 'Lain-lain'])->id,
                    'location_id' => Location::firstOrCreate(['name' => trim((string) ($row['ruangan'] ?? '')) ?: 'Gudang Umum'])->id,
                    'type' => $type,
                    'unit' => Str::limit(trim((string) ($row['satuan'] ?? '')), 20, '') ?: 'pcs',
                    'stock' => max(0, (int) ($row['jumlah'] ?? 0)),
                    'min_stock' => $type === ItemType::HabisPakai ? max(0, (int) ($row['stok_minimum'] ?? 0)) : 0,
                    'condition' => $condition,
                    'notes' => trim((string) ($row['catatan'] ?? '')) ?: null,
                    'created_by' => $request->user()->id,
                ]);
                $item->record(MovementType::Baru, $request->user(), ['note' => 'Impor dari spreadsheet']);
                $created++;
            }
        });
        fclose($handle);

        $message = "{$created} barang diimpor.";
        if ($skipped) {
            $message .= ' Dilewati: '.implode(', ', array_slice($skipped, 0, 5)).(count($skipped) > 5 ? ', …' : '');
        }

        return redirect()->route('items.index')->with('toast', $message);
    }

    private function month(Request $request): CarbonImmutable
    {
        $value = $request->string('bulan')->toString();

        return preg_match('/^\d{4}-\d{2}$/', $value)
            ? CarbonImmutable::createFromFormat('!Y-m', $value)
            : CarbonImmutable::now()->startOfMonth();
    }

    private function csv(string $filename, array $header, callable $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca huruf/emoji dengan benar
            fputcsv($out, $header, ';');
            $rows($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
