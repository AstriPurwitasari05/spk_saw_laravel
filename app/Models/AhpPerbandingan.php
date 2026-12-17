<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AhpPerbandingan extends Model
{
    protected $table = 'ahp_perbandingans';

    protected $fillable = ['kriteria_a_id', 'kriteria_b_id', 'skala', 'lebih_penting'];
}