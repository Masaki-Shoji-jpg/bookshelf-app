<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Models\Book;
use App\Http\Resources\BookIndexResource;
use App\Http\Resources\BookShowResource;
use Illuminate\Support\Facades\Gate;
class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(IndexBookRequest $request)
    {
        $validated = $request->validated();

        $books = Book::query()->with('genres:id,name')->withCount('reviews')
        ->withAvg('reviews', 'rating')->orderByDesc('created_at')
        ->paginate(
            perPage: $validated['per_page'],
            page: $validated['page']
        );

        return BookIndexResource::collection($books);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBookRequest $request)
{
    $book = Book::create([
        ...$request->validated(),
        'user_id' => $request->user()->id,
    ]);

    return new BookShowResource($book);
}

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        $book->load([
            'genres:id,name',
            'reviews.user:id,name',
        ]);

        return new BookShowResource($book);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBookRequest $request, Book $book)
{
        Gate::authorize('update', $book);
        $book->update($request->validated());

        return new BookShowResource($book);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        Gate::authorize('update', $book);
        $book->delete();

        return response()->json(null, 204);
    }
}
