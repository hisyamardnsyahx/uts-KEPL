<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentLoan extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id',
        'borrower_name',
        'quantity',
        'borrowed_at',
        'due_at',
        'returned_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'borrowed_at' => 'datetime',
        'due_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /** Peminjaman aktif = belum dikembalikan. */
    public function scopeAktif($query)
    {
        return $query->whereNull('returned_at');
    }
}
