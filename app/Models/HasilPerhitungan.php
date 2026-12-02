<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPeriode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilPerhitungan extends Model
{
    use BelongsToPeriode;

    protected $fillable = [
        'periode_id',
        'alternatif_id',
        'skor',
        'peringkat',
    ];

    protected $casts = [
        'skor' => 'decimal:4',
    ];

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class);
    }
}
