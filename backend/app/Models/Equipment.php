<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'category',
        'quantity',
        'condition',
        'location',
        'description',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class);
    }

    /** Stok yang benar-benar bisa dipinjam sekarang. */
    public function stokTersedia(): int
    {
        $dipinjam = (int) $this->loans()->aktif()->sum('quantity');

        return $this->quantity - $dipinjam;
    }
}
