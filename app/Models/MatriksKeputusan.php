<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPeriode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatriksKeputusan extends Model
{
    use BelongsToPeriode;

    protected $table = 'matriks_keputusan';

    public $timestamps = false;

    protected $fillable = [
        'periode_id',
        'alternatif_id',
        'kriteria_id',
        'nilai',
    ];

    protected $casts = [
        'nilai' => 'decimal:4',
    ];

    public function alternatif(): BelongsTo
    {
        return $this->belongsTo(Alternatif::class);
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class);
    }
}
