<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    // Konfigurasi Primary Key Custom (String)
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'latitude',
        'longitude',
        'map_type',
        'map_image_path',
        'map_bounds',
        'map_max_zoom',
        'map_default_opacity',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'map_bounds' => 'array',
        'map_max_zoom' => 'integer',
        'map_default_opacity' => 'float',
    ];

    // Relasi: Satu lokasi punya banyak blok makam
    public function graveBlocks(): HasMany
    {
        return $this->hasMany(GraveBlock::class, 'location_code', 'code');
    }

    // Relasi: Satu lokasi punya banyak penanda (pintu masuk, fasilitas, patokan)
    public function landmarks(): HasMany
    {
        return $this->hasMany(LocationLandmark::class, 'location_code', 'code');
    }

    public function getMapImageUrlAttribute(): ?string
    {
        if (! $this->map_image_path) {
            return null;
        }

        if (str_starts_with($this->map_image_path, 'http://') || str_starts_with($this->map_image_path, 'https://')) {
            return $this->map_image_path;
        }

        return asset($this->map_image_path);
    }
}