<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationLandmark extends Model
{
    use HasFactory;

    public const TYPES = [
        'entrance' => 'Pintu Masuk',
        'parking' => 'Area Parkir',
        'mosque' => 'Mushola / Pendopo',
        'office' => 'Kantor Pengurus',
        'pathway' => 'Jalan Utama',
        'landmark' => 'Patokan Lainnya',
    ];

    protected $fillable = [
        'location_code',
        'name',
        'type',
        'description',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_code', 'code');
    }
}
