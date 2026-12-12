<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookIndexResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'author' => $this->author,
            'isbn' => $this->isbn,
            'image_url' => $this->image_url,
            'published_date' => $this->published_date?->format('Y-m-d'),
            'description' => $this->description,
            'created_at' => $this->created_at?->isoFormat('YYYY-M-D HH:mm'),
            'reviews_count' => $this->reviews_count ?? 0,
            'average_rating' => $this->reviews_avg_rating !== null
                ? round((float) $this->reviews_avg_rating, 1)
                : null,
            'genre_names' => $this->whenLoaded('genres', fn () => $this->genres->pluck('name')),
        ];
    }
}
