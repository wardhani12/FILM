<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Film extends Model
{
    use HasFactory;

    protected $table = 'movies';
    protected $primaryKey = 'movieId';
    public $timestamps = false;

    protected $fillable = [
        'title',
        'genres',
        'description',
        'duration',
        'poster_filename',
        'video_filename',
    ];

    public function penilaian()
    {
        return $this->hasMany(Penilaian::class, 'movieId', 'movieId');
    }

    public function ratings()
    {
        return $this->penilaian();
    }

    public function watchlists()
    {
        return $this->hasMany(Watchlist::class, 'movie_id', 'movieId');
    }

    public function getRataRataPenilaianAttribute()
    {
        if ($this->relationLoaded('penilaian')) {
            $avg = $this->penilaian->avg('rating');
        } else {
            $avg = $this->penilaian()->avg('rating');
        }
        return round($avg, 1) ?: 0;
    }

    public function getAverageRatingAttribute()
    {
        return $this->rata_rata_penilaian;
    }
}
