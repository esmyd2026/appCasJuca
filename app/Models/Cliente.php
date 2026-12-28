<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A small, purpose-built bridge table: captures "cliente" records from the
 * mobile app in MySQL first, so an admin can review, select, and push them
 * into Oracle on demand. Not part of BAAN's own schema — this table and its
 * Oracle counterpart are created specifically for this sync mechanism.
 */
#[Fillable(['uuid', 'user_id', 'device_uuid', 'nombre', 'cedula', 'ciudad', 'origen', 'oracle_synced_at', 'oracle_sync_error'])]
class Cliente extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Cliente>  $query
     * @return Builder<Cliente>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('oracle_synced_at');
    }

    /**
     * @param  Builder<Cliente>  $query
     * @return Builder<Cliente>
     */
    public function scopeSynced(Builder $query): Builder
    {
        return $query->whereNotNull('oracle_synced_at');
    }

    protected function casts(): array
    {
        return [
            'oracle_synced_at' => 'datetime',
        ];
    }
}
