<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    protected $table = 'nilais';

    protected $fillable = ['alternatif_id', 'kriteria_id', 'nilai', 'data_asli'];

    protected $casts = ['nilai' => 'float'];
}