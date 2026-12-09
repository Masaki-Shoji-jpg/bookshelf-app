<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReadingPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
class ReportController extends Controller
{
    public function report(Request $request): View
    {
        $user = Auth::user();

        $reviews = Review::with('book.genres')
            ->where('user_id', $user->id)
            ->get();

        $totalReviews = $reviews->count();

        $reviewedBookIds = $reviews->pluck('book_id');
        $completedPlanBookIds = ReadingPlan::where('user_id', $user->id)
            ->where('status', 'completed')->pluck('book_id');
        $booksRead = $reviewedBookIds->merge($completedPlanBookIds)->unique()->count();

        $averageRating = $totalReviews > 0 ? $reviews->avg('rating') : 0;

        $ratingDistribution = collect([1, 2, 3, 4, 5])->map(function ($star) use ($reviews) {
            return $reviews->where('rating', $star)->count();
        });

        $topRatedBooks = $reviews
            ->where('rating', '>=', 4)
            ->sortByDesc('rating')
            ->unique('book_id')
            ->take(5)
            ->map(function ($review) {
                return [
                    'id'     => $review->book->id,
                    'title'  => $review->book->title,
                    'author' => $review->book->author,
                    'rating' => (int) $review->rating,
                ];
            })
            ->values();

        $genreStats = [];
        foreach ($reviews as $review) {
            if (!$review->book) {
                continue;
            }
            foreach ($review->book->genres as $genre) {
                if (!isset($genreStats[$genre->id])) {
                    $genreStats[$genre->id] = [
                        'id'      => $genre->id,
                        'name'    => $genre->name,
                        'count'   => 0,
                        'total'   => 0,
                    ];
                }
                $genreStats[$genre->id]['count']++;
                $genreStats[$genre->id]['total'] += $review->rating;
            }
        }

        $genreRatings = collect($genreStats)
            ->map(function ($item) {
                return [
                    'id'             => $item['id'],
                    'name'           => $item['name'],
                    'count'          => $item['count'],
                    'average_rating' => $item['total'] / $item['count'],
                ];
            })
            ->sortByDesc('average_rating')
            ->take(5)
            ->values();

        $stats = [
            'summary' => [
                'total_reviews'  => $totalReviews,
                'books_read'     => $booksRead,
                'average_rating' => $averageRating,
            ],
            'rating_distribution' => $ratingDistribution,
            'top_rated_books'     => $topRatedBooks,
            'genre_ratings'       => $genreRatings,
        ];
        return view('reports.index',compact('stats'));
    }
}
