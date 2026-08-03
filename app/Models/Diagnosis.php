<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diagnosis extends Model
{
    protected $table = 'diagnosis';
    protected $fillable = ['tanggal', 'hasil', 'penyakit_id', 'nilai_crisp', 'data_gejala'];

    protected $casts = [
        'data_gejala' => 'array',
        'tanggal' => 'date',
    ];

    public function penyakit()
    {
        return $this->belongsTo(Penyakit::class, 'penyakit_id');
    }

    public function riwayat()
    {
        return $this->hasOne(RiwayatDiagnosis::class, 'id_diagnosis');
    }
}
