<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPeriode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerbandinganAhp extends Model
{
    use BelongsToPeriode;

    protected $table = 'perbandingan_ahp';

    public $timestamps = false;

    protected $fillable = [
        'periode_id',
        'kriteria_a_id',
        'kriteria_b_id',
        'nilai',
    ];

    protected $casts = [
        'nilai' => 'decimal:4',
    ];

    public function kriteriaA(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_a_id');
    }

    public function kriteriaB(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_b_id');
    }
}
