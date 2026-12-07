<?php

namespace App\Http\Controllers;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\Location;
use App\Models\Movement;
use Illuminate\Http\Request;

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

        $low = Item::lowStock()->with('location')->orderByRaw('CAST(stock AS SIGNED) - CAST(min_stock AS SIGNED)')->limit(5)->get();
        $repair = Item::needsRepair()->with('location')->latest('updated_at')->limit(5)->get();
        $loans = Item::onLoan()->with(['location', 'loanHome'])->orderByRaw('loan_due_at is null')->orderBy('loan_due_at')->limit(5)->get();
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
                'loans' => Item::onLoan()->count(),
                'out_today' => (int) -Movement::where('type', MovementType::Keluar)->where('created_at', '>=', today())->sum('qty_change'),
            ],
            'low' => $low,
            'repair' => $repair,
            'overdueRooms' => $overdueRooms,
            'loans' => $loans,
            'recent' => Movement::with(['item', 'user', 'fromLocation', 'toLocation'])->latest('created_at')->latest('id')->limit(8)->get(),
        ]);
    }
}
