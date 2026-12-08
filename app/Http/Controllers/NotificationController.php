<?php

namespace App\Http\Controllers;

use App\Models\Movement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Notifikasi real-time lewat Server-Sent Events: stok habis / turun ke batas minimum.
 *
 * Stream sengaja pendek (±25 detik) lalu ditutup; EventSource di browser otomatis
 * menyambung lagi membawa Last-Event-ID. Dengan begitu satu tab tidak menahan worker
 * `php artisan serve` selamanya, dan tidak ada notifikasi yang terlewat.
 */
class NotificationController extends Controller
{
    private const WINDOW_SECONDS = 25;

    private const POLL_SECONDS = 2;

    /** Riwayat notifikasi yang disimpan di lonceng. */
    private const KEEP_DAYS = 30;

    /** Halaman lonceng: notifikasi 30 hari terakhir, lalu tandai semuanya sudah dibaca. */
    public function index(Request $request)
    {
        $user = $request->user();
        $alerts = self::alertQuery()
            ->where('movements.created_at', '>=', now()->subDays(self::KEEP_DAYS))
            ->orderByDesc('movements.id')
            ->limit(50)
            ->get(self::COLUMNS)
            ->map(fn ($m) => self::toAlert($m));

        $seen = (int) $user->notifications_seen_id;
        if ($alerts->isNotEmpty() && $alerts->first()['id'] > $seen) {
            $user->forceFill(['notifications_seen_id' => $alerts->first()['id']])->save();
        }

        return view('notifications.index', ['alerts' => $alerts, 'seen' => $seen]);
    }

    public static function unreadCount(User $user): int
    {
        return self::alertQuery()
            ->where('movements.id', '>', (int) $user->notifications_seen_id)
            ->where('movements.created_at', '>=', now()->subDays(self::KEEP_DAYS))
            ->count();
    }

    public function stream(Request $request): StreamedResponse
    {
        $lastId = (int) ($request->header('Last-Event-ID') ?: $request->integer('since'));
        $request->session()->save(); // jangan tahan sesi selama stream terbuka

        return response()->stream(function () use ($lastId) {
            set_time_limit(self::WINDOW_SECONDS + 10);
            echo "retry: 3000\n\n";
            $this->flush();

            $deadline = time() + self::WINDOW_SECONDS;
            while (time() < $deadline && ! connection_aborted()) {
                foreach (self::alertsAfter($lastId) as $alert) {
                    $lastId = $alert['id'];
                    if ($alert['title']) {
                        echo "id: {$alert['id']}\nevent: stok\ndata: ".json_encode($alert)."\n\n";
                    }
                }
                // Majukan kursor walau tidak ada peringatan, supaya kueri berikutnya tetap ringan.
                $max = (int) Movement::max('id');
                if ($max > $lastId) {
                    $lastId = $max;
                    echo "id: {$lastId}\n\n";
                }
                echo ": ping\n\n";
                $this->flush();
                sleep(self::POLL_SECONDS);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Mutasi setelah $lastId yang membuat stok habis atau baru saja menyentuh batas minimum.
     *
     * @return list<array{id:int,title:string,body:string,tone:string,url:string,at:string}>
     */
    public static function alertsAfter(int $lastId): array
    {
        return self::alertQuery()
            ->where('movements.id', '>', $lastId)
            ->orderBy('movements.id')
            ->limit(20)
            ->get(self::COLUMNS)
            ->map(fn ($m) => self::toAlert($m))
            ->all();
    }

    private const COLUMNS = ['movements.id', 'movements.stock_after', 'movements.created_at', 'items.name', 'items.size', 'items.code', 'items.unit', 'items.min_stock', 'users.name as user_name'];

    /** Mutasi keluar yang membuat stok habis, atau baru saja melewati batas minimum. */
    private static function alertQuery(): Builder
    {
        return Movement::query()
            ->join('items', 'items.id', '=', 'movements.item_id')
            ->leftJoin('users', 'users.id', '=', 'movements.user_id')
            ->where('movements.qty_change', '<', 0)
            ->where(fn ($q) => $q->where('movements.stock_after', 0)->orWhere(fn ($w) => $w
                ->where('items.type', 'habis_pakai')
                ->whereColumn('movements.stock_after', '<=', 'items.min_stock')
                // hanya saat melewati batas, bukan setiap pengambilan di bawah batas
                ->whereRaw('movements.stock_after - movements.qty_change > items.min_stock')));
    }

    /** @return array{id:int,title:string,body:string,tone:string,url:string,at:string} */
    private static function toAlert(Movement $m): array
    {
        return [
            'id' => (int) $m->id,
            'title' => $m->stock_after == 0 ? 'Stok habis' : 'Stok menipis',
            'body' => trim($m->name.' '.$m->size).' · '.($m->stock_after == 0 ? 'sisa 0' : "sisa {$m->stock_after} {$m->unit} (min {$m->min_stock})")
                .($m->user_name ? ' · oleh '.strtok($m->user_name, ' ') : ''),
            'tone' => $m->stock_after == 0 ? 'bad' : 'warn',
            'url' => route('items.show', $m->code),
            'at' => $m->created_at->toIso8601String(),
        ];
    }

    private function flush(): void
    {
        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }
}
