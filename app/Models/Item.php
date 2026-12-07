<?php

namespace App\Models;

use App\Enums\Condition;
use App\Enums\ItemType;
use App\Enums\MovementType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'barcode', 'brand_model', 'size', 'category_id', 'location_id', 'type', 'unit', 'stock', 'min_stock', 'unit_price', 'expires_at', 'condition', 'photo_path', 'notes', 'created_by', 'loan_borrower', 'loan_home_location_id', 'loaned_at', 'loan_due_at'])]
class Item extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        // Kode label dibuat dari id supaya pendek, urut, dan mudah dibacakan: BRG-0007.
        static::created(function (Item $item) {
            $item->forceFill(['code' => sprintf('BRG-%04d', $item->id)])->saveQuietly();
        });
    }

    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'condition' => Condition::class,
            'stock' => 'integer',
            'min_stock' => 'integer',
            'loaned_at' => 'datetime',
            'loan_due_at' => 'date',
            'unit_price' => 'decimal:2',
            'expires_at' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function loanHome(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'loan_home_location_id');
    }

    public function isOnLoan(): bool
    {
        return $this->loaned_at !== null;
    }

    public function isLoanOverdue(): bool
    {
        return $this->isOnLoan() && $this->loan_due_at && $this->loan_due_at->lt(today());
    }

    public function scopeOnLoan(Builder $query): Builder
    {
        return $query->whereNotNull('loaned_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class)->latest('created_at')->latest('id');
    }

    /** Nama + ukuran/model, mis. "Sarung tangan nitril · M · Sensi". */
    public function fullName(): string
    {
        return collect([$this->name, $this->size, $this->brand_model])->filter()->implode(' · ');
    }

    public function variantLabel(): ?string
    {
        return collect([$this->size, $this->brand_model])->filter()->implode(' · ') ?: null;
    }

    /** Barang lain dengan nama sama tapi ukuran/model berbeda. */
    /**
     * Rute perjalanan barang dari catatan riwayat: [['location' => ..., 'at' => ..., 'type' => ..., 'handler' => ...], ...]
     *
     * @return Collection<int, Movement>
     */
    public function journey()
    {
        return Movement::query()
            ->where('item_id', $this->id)
            ->whereIn('type', collect(MovementType::cases())->filter->movesLocation()->map->value->all())
            ->with(['fromLocation', 'toLocation', 'user'])
            ->oldest('created_at')->oldest('id')
            ->get();
    }

    public function variants()
    {
        return static::query()
            ->where('name', $this->name)
            ->whereKeyNot($this->id)
            ->with('location')
            ->orderBy('size')->orderBy('brand_model')
            ->get();
    }

    /** Satu status terpenting untuk pil di kartu: [label, nada] atau null. */
    public function status(): ?array
    {
        return match (true) {
            $this->isLoanOverdue() => ['Telat kembali', 'bad'],
            $this->condition === Condition::Hilang => ['Hilang', 'bad'],
            $this->condition === Condition::RusakBerat => ['Rusak berat', 'bad'],
            $this->isExpired() && $this->stock > 0 => ['Kedaluwarsa', 'bad'],
            $this->isOnLoan() => ['Dipinjam', 'info'],
            $this->condition === Condition::RusakRingan => ['Rusak ringan', 'warn'],
            $this->isLow() => ['Menipis', 'warn'],
            $this->expiresSoon() => ['Exp '.$this->expires_at->translatedFormat('j M'), 'warn'],
            default => null,
        };
    }

    public function isConsumable(): bool
    {
        return $this->type === ItemType::HabisPakai;
    }

    public function isLow(): bool
    {
        return $this->isConsumable() && $this->stock <= $this->min_stock;
    }

    public const USAGE_DAYS = 30;

    /** Rentang hari yang ingin "aman" setelah belanja. */
    public const COVER_DAYS = 14;

    /** Ikutkan jumlah keluar 30 hari terakhir (satu subquery, aman untuk daftar panjang). */
    public function scopeWithUsage(Builder $query): Builder
    {
        return $query->addSelect([
            'used_recent' => Movement::query()
                ->selectRaw('COALESCE(SUM(-qty_change), 0)')
                ->whereColumn('movements.item_id', 'items.id')
                ->where('type', MovementType::Keluar)
                ->where('created_at', '>=', now()->subDays(self::USAGE_DAYS)),
        ]);
    }

    /** Rata-rata pemakaian per hari selama 30 hari terakhir. */
    public function dailyUsage(): float
    {
        $used = $this->used_recent ?? Movement::query()
            ->where('item_id', $this->id)
            ->where('type', MovementType::Keluar)
            ->where('created_at', '>=', now()->subDays(self::USAGE_DAYS))
            ->sum(DB::raw('-qty_change'));
        $this->used_recent = (int) $used;

        return $this->used_recent / self::USAGE_DAYS;
    }

    /** Perkiraan stok habis dalam berapa hari, null bila tidak ada pemakaian. */
    public function daysLeft(): ?int
    {
        $perDay = $this->dailyUsage();

        return $perDay > 0 ? (int) floor($this->stock / $perDay) : null;
    }

    /** Akan habis dalam seminggu menurut pola pemakaian, walau belum menyentuh batas minimum. */
    public function runningOutSoon(): bool
    {
        $days = $this->daysLeft();

        return $this->isConsumable() && $days !== null && $days <= 7;
    }

    /** Saran belanja: cukup untuk 14 hari pemakaian, minimal kembali ke 2× batas minimum. */
    public function restockSuggestion(): int
    {
        $target = max($this->min_stock * 2, (int) ceil($this->dailyUsage() * self::COVER_DAYS));

        return max(1, $target - $this->stock);
    }

    public function stockValue(): ?float
    {
        return $this->unit_price !== null ? $this->stock * (float) $this->unit_price : null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    public function expiresSoon(): bool
    {
        return $this->expires_at !== null && $this->stock > 0 && $this->expires_at->lte(today()->addDays(30));
    }

    public function scopeExpiringSoon(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')->where('stock', '>', 0)->where('expires_at', '<=', today()->addDays(30));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('barcode', $term)
                ->orWhere('brand_model', 'like', $like)
                ->orWhere('size', 'like', $like)
                ->orWhereHas('location', fn (Builder $l) => $l->where('name', 'like', $like));
        });
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('type', ItemType::HabisPakai)->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeNeedsRepair(Builder $query): Builder
    {
        return $query->where('condition', '!=', Condition::Baik);
    }

    /**
     * Satu-satunya pintu untuk mengubah stok, lokasi, atau kondisi.
     * Selalu dikunci per baris supaya dua petugas yang mencatat bersamaan tidak saling timpa.
     *
     * @param  array{qty?: int, to_location_id?: int|null, condition?: string|null, handler?: string|null, due_at?: string|null, unit_price?: float|string|null, expires_at?: string|null, note?: string|null, photo_path?: string|null}  $data
     */
    public function record(MovementType $type, ?User $user, array $data = []): Movement
    {
        return DB::transaction(function () use ($type, $user, $data) {
            /** @var Item $item */
            $item = static::query()->lockForUpdate()->findOrFail($this->id);
            $qty = (int) ($data['qty'] ?? 0);
            $change = 0;
            $from = $item->location_id;
            $to = null;
            $condition = null;

            $price = isset($data['unit_price']) && $data['unit_price'] !== '' ? (float) $data['unit_price'] : null;

            switch ($type) {
                case MovementType::Masuk:
                    $change = $qty;
                    if ($price !== null) {
                        $item->unit_price = $price;
                    }
                    if (! empty($data['expires_at'])) {
                        // Simpan kedaluwarsa terdekat: stok lama yang masih ada biasanya kedaluwarsa lebih dulu.
                        $new = Carbon::parse($data['expires_at']);
                        $item->expires_at = $item->stock > 0 && $item->expires_at && $item->expires_at->lt($new) ? $item->expires_at : $new;
                    }
                    break;
                case MovementType::Koreksi:
                    $change = $qty - $item->stock;
                    break;
                case MovementType::Keluar:
                    if ($qty > $item->stock) {
                        throw ValidationException::withMessages([
                            'qty' => "Stok hanya {$item->stock} {$item->unit}, tidak bisa mengeluarkan {$qty}.",
                        ]);
                    }
                    $change = -$qty;
                    $to = $data['to_location_id'] ?? null;
                    break;
                case MovementType::Opname:
                    $change = $qty - $item->stock;
                    break;
                case MovementType::Pindah:
                    $to = (int) $data['to_location_id'];
                    $item->location_id = $to;
                    // Dipindah permanen saat masih dipinjam = pinjaman dianggap selesai.
                    $item->fill(['loan_borrower' => null, 'loan_home_location_id' => null, 'loaned_at' => null, 'loan_due_at' => null]);
                    break;
                case MovementType::Pinjam:
                    if ($item->isOnLoan()) {
                        throw ValidationException::withMessages(['to_location_id' => 'Barang ini masih dipinjam. Kembalikan dulu.']);
                    }
                    $to = (int) $data['to_location_id'];
                    $item->fill([
                        'loan_borrower' => $data['handler'] ?? null,
                        'loan_home_location_id' => $item->location_id,
                        'loaned_at' => now(),
                        'loan_due_at' => $data['due_at'] ?? null,
                        'location_id' => $to,
                    ]);
                    break;
                case MovementType::Kembali:
                    if (! $item->isOnLoan()) {
                        throw ValidationException::withMessages(['type' => 'Barang ini tidak sedang dipinjam.']);
                    }
                    $to = $item->loan_home_location_id ?? $item->location_id;
                    $item->fill(['location_id' => $to, 'loan_borrower' => null, 'loan_home_location_id' => null, 'loaned_at' => null, 'loan_due_at' => null]);
                    break;
                case MovementType::Kondisi:
                    $condition = Condition::from($data['condition']);
                    $item->condition = $condition;
                    break;
                case MovementType::Baru:
                    break;
            }

            if (isset($data['condition']) && $type === MovementType::Opname) {
                $condition = Condition::from($data['condition']);
                $item->condition = $condition;
            }

            $item->stock += $change;
            $item->save();

            $this->setRawAttributes($item->getAttributes(), true);

            return $item->movements()->create([
                'user_id' => $user?->id,
                'type' => $type,
                'qty_change' => $change,
                'stock_after' => $item->stock,
                'unit_price' => $type === MovementType::Masuk ? $price : null,
                'from_location_id' => $from,
                'to_location_id' => $to,
                'condition' => $condition,
                'handler' => $data['handler'] ?? null,
                'note' => $data['note'] ?? null,
                'photo_path' => $data['photo_path'] ?? null,
            ]);
        });
    }
}
