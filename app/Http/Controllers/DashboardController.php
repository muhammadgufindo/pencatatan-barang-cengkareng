<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\Movement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $low = Item::lowStock()->withUsage()->with(['location', 'category'])->orderByRaw('CAST(stock AS SIGNED) - CAST(min_stock AS SIGNED)')->limit(20)->get();
        $expiring = Item::expiringSoon()->with(['location', 'category'])->orderBy('expires_at')->limit(20)->get();
        $repair = Item::needsRepair()->with(['location', 'category'])
            ->addSelect(['condition_note' => Movement::select('note')->whereColumn('item_id', 'items.id')->where('type', MovementType::Kondisi)->latest('created_at')->latest('id')->limit(1)])
            ->latest('updated_at')->limit(20)->get();
        $loans = Item::onLoan()->with(['location', 'loanHome', 'category'])->orderByRaw('loan_due_at is null')->orderBy('loan_due_at')->limit(20)->get();
        $overdueRooms = Location::query()
            ->where(fn ($q) => $q->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subDays(30)))
            ->has('items')
            ->orderBy('last_checked_at')
            ->limit(3)
            ->get();

        // Ringkasan 7 hari terakhir (satu kueri, dikelompokkan per tanggal).
        $daily = Movement::query()
            ->whereIn('type', [MovementType::Masuk, MovementType::Keluar])
            ->where('created_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(created_at) as d, type, SUM(ABS(qty_change)) as total')
            ->groupByRaw('DATE(created_at), type')
            ->get()
            ->groupBy(fn ($r) => substr((string) $r->d, 0, 10));
        $week = collect(range(6, 0))->map(function (int $back) use ($daily) {
            $day = today()->subDays($back);
            $rows = $daily->get($day->toDateString(), collect());

            return [
                'label' => $back === 0 ? 'Hari ini' : $day->translatedFormat('D'),
                'in' => (int) $rows->firstWhere('type', MovementType::Masuk)?->total,
                'out' => (int) $rows->firstWhere('type', MovementType::Keluar)?->total,
            ];
        });

        $topWeek = Movement::query()
            ->select('item_id', DB::raw('SUM(-qty_change) as total'))
            ->where('type', MovementType::Keluar)->where('created_at', '>=', today()->subDays(6))
            ->groupBy('item_id')->orderByDesc('total')->limit(3)
            ->with('item.category')->get();

        return view('dashboard', [
            'unread' => NotificationController::unreadCount($request->user()),
            'week' => $week,
            'topWeek' => $topWeek,
            'today' => [
                'in' => $week->last()['in'],
                'out' => $week->last()['out'],
                'moves' => Movement::where('created_at', '>=', today())->count(),
                'spent' => (float) Movement::where('type', MovementType::Masuk)->where('created_at', '>=', now()->startOfMonth())->sum(DB::raw('qty_change * COALESCE(unit_price, 0)')),
            ],
            'greeting' => $greeting,
            'stats' => [
                'items' => Item::count(),
                'low' => Item::lowStock()->count(),
                'repair' => Item::needsRepair()->count(),
                'expiring' => Item::expiringSoon()->count(),
                'loans' => Item::onLoan()->count(),
                'value' => (float) Item::query()->sum(DB::raw('stock * COALESCE(unit_price, 0)')),
                'out_today' => (int) -Movement::where('type', MovementType::Keluar)->where('created_at', '>=', today())->sum('qty_change'),
            ],
            'low' => $low,
            'repair' => $repair,
            'overdueRooms' => $overdueRooms,
            'loans' => $loans,
            'expiring' => $expiring,
            'recent' => Movement::with(['item', 'user', 'fromLocation', 'toLocation'])->latest('created_at')->latest('id')->limit(6)->get(),
        ]);
    }
}
