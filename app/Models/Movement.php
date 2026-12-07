<?php

namespace App\Models;

use App\Enums\Condition;
use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'user_id', 'type', 'qty_change', 'stock_after', 'unit_price', 'from_location_id', 'to_location_id', 'condition', 'handler', 'note', 'photo_path', 'created_at'])]
class Movement extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'condition' => Condition::class,
            'created_at' => 'datetime',
            'unit_price' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    /** Kalimat singkat yang mudah dibaca orang awam. */
    public function summary(): string
    {
        $qty = abs($this->qty_change);
        $unit = $this->item?->unit;

        return match ($this->type) {
            MovementType::Baru => "Didaftarkan · {$this->stock_after} {$unit}",
            MovementType::Masuk => "Masuk {$qty} {$unit}".($this->unit_price ? ' · '.rupiah($this->unit_price).'/'.$unit : ''),
            MovementType::Keluar => "Keluar {$qty} {$unit}".($this->toLocation ? " ke {$this->toLocation->name}" : ''),
            MovementType::Pindah => 'Pindah '.($this->fromLocation?->name ?? '?').' → '.($this->toLocation?->name ?? '?'),
            MovementType::Kondisi => 'Kondisi jadi '.($this->condition?->label() ?? '-'),
            MovementType::Opname => $this->qty_change === 0
                ? 'Cek ruangan: sesuai'
                : 'Cek ruangan: selisih '.($this->qty_change > 0 ? '+' : '−').$qty." {$unit}",
            MovementType::Pinjam => 'Dipinjam ke '.($this->toLocation?->name ?? '?'),
            MovementType::Kembali => 'Kembali ke '.($this->toLocation?->name ?? '?'),
            MovementType::Koreksi => 'Koreksi '.($this->stock_after - $this->qty_change).' → '.$this->stock_after." {$unit}",
        };
    }
}
