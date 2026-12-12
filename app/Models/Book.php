<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
class Book extends Model
{
    use HasFactory;

    protected $hidden = [
        'created_at',
        'updated_at',
        'reviews_avg_rating',
        'genres',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'author',
        'isbn',
        'image_url',
        'published_date',
    ];

    protected $casts = [
        'published_date' => 'date:Y-m-d',
    ];

    protected $appends = ['average_rating', 'genre_names'];

    protected function averageRating(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->reviews_avg_rating !== null
                ? round((float) $this->reviews_avg_rating, 1)
                : null,
        );
    }

    protected function genreNames(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->genres->pluck('name'),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    public function reviews(): hasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function readingPlans()
    {
        return $this->hasMany(ReadingPlan::class);
    }
}
