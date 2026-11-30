<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Review;
use App\Models\User;
class ReviewLikeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reviews = Review::all();
        $userIds = User::pluck('id');

        if ($reviews->isEmpty() || $userIds->isEmpty()) {
            return;
        }
        foreach ($reviews as $review) {
            $likeCount = rand(0, 3);

            if ($likeCount === 0) {
                continue;
            }
            $otherUserIds = $userIds->reject(function ($id) use ($review) {
                return $id === $review->user_id;
            });
            if ($otherUserIds->isEmpty()) {
                continue;
            }
            $actualCount = min($likeCount, $otherUserIds->count());
            $selectedUserIds = $otherUserIds->random($actualCount)->toArray();

            $review->likedByUsers()->syncWithoutDetaching($selectedUserIds);
        }
    }
}
