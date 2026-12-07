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

        return view('dashboard', [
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
            'recent' => Movement::with(['item', 'user', 'fromLocation', 'toLocation'])->latest('created_at')->latest('id')->limit(8)->get(),
        ]);
    }
}
