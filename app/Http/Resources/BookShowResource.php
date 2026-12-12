<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookShowResource extends JsonResource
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
            'genre_names' => $this->whenLoaded('genres', fn () => $this->genres->pluck('name')),
            'reviews' => $this->whenLoaded('reviews', function () {
                return $this->reviews->map(fn ($review) => [
                    'id' => $review->id,
                    'user_name' => $review->user?->name,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at?->isoformat('YYYY-M-D HH:mm'),
                ]);
            }),
        ];
    }
}
