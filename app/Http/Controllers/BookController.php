<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use App\Http\Requests\BookRequest;
use App\Models\User;
use App\Models\Book;
use App\Models\Genre;
class BookController extends Controller
{
    /**
     * 書籍の一覧を検索・絞り込み・並び替え条件付きで取得し、一覧画面を表示する
     *
     * @param  Request  $request 検索キーワード、ジャンルID、並び順などのリクエスト情報
     * @return View 書籍一覧とジャンルを含むビュー
     */
    public function index(Request $request): View
    {
        $query = Book::withAvg('reviews', 'rating');


        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('author', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('genre')) {
            $genreId = $request->input('genre');
            $query->whereHas('genres', function ($q) use ($genreId) {
                $q->where('genres.id', $genreId);
            });
        }

        $sort = $request->input('sort', 'newest');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc')
                      ->orderBy('id', 'asc');
                break;
            case 'title':
                $query->orderBy('title', 'asc');
                break;
            case 'rating':
                $query->orderByRaw('reviews_avg_rating IS NULL ASC')
                      ->orderBy('reviews_avg_rating', 'desc')
                      ->orderBy('created_at', 'desc')
                      ->orderBy('id', 'desc');
                break;
            case 'newest':
            default:
                $query->orderBy('created_at', 'desc')
                      ->orderBy('id', 'desc');
            break;
        }
        $books = $query->paginate(10)->withQueryString();
        $genres = Genre::all();
        return view('books.index', compact('books','genres'));
    }

    /**
     * 書籍の新規登録画面を表示する
     *
     * @return View ジャンル一覧を含む書籍新規登録ビュー
     */
    public function create(): View
    {
        $genres = Genre::all();
        return view('books.create',compact('genres'));
    }

    /**
     * ISBNコードをもとに外部APIから書籍情報を取得する
     *
     * @param string $isbn 検索対象のISBNコード（13桁）
     * @return JsonResponse 取得した書籍情報（タイトル、著者、概要、表紙画像URL、出版日）またはエラーメッセージのJSONレスポンス
     */
    public function isbn(string $isbn): JsonResponse
    {
        $cleanIsbn = preg_replace('/[^0-9]/', '', $isbn);
        if (strlen($cleanIsbn) !== 13) {
            return response()->json(['error' => 'ISBNは13桁で入力してください。'], 422);
        }
        $googleUrl = 'https://' . 'www.googleapis.com' . '/books/v1/volumes';
        $response = Http::withoutVerifying()->get($googleUrl, [
            'q' => 'isbn:' . $cleanIsbn,
        ]);

        if ($response->successful() && !empty($response->json()['items'])) {
            $info = $response->json()['items'][0]['volumeInfo'] ?? [];
            $imageUrl = $info['imageLinks']['thumbnail'] ?? '';
            if ($imageUrl) {
                $imageUrl = preg_replace('/^http:/', 'https:', $imageUrl);
            }

            return response()->json([
                'title'          => $info['title'] ?? '',
                'author'         => isset($info['authors']) ? implode(', ', $info['authors']) : '',
                'description'    => $info['description'] ?? '',
                'image_url'      => $imageUrl,
                'published_date' => $info['publishedDate'] ?? '',
            ]);
        }
        $openBdUrl = 'https://' . 'api.openbd.jp' . '/v1/get';
        $openBdRes = Http::withoutVerifying()->get($openBdUrl, [
            'isbn' => $cleanIsbn,
        ]);

        if ($openBdRes->successful() && !empty($openBdRes->json()[0])) {
            $summary = $openBdRes->json()[0]['summary'] ?? [];
            $onix    = $openBdRes->json()[0]['onix'] ?? [];

            $description = '';
            $textContents = $onix['CollateralDetail']['TextContent'] ?? [];
            foreach ($textContents as $tc) {
                if (!empty($tc['Text'])) {
                    $description = $tc['Text'];
                    break;
                }
            }
            $pubDate = $summary['pubdate'] ?? '';
            if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $pubDate, $m)) {
                $pubDate = "{$m[1]}-{$m[2]}-{$m[3]}";
            } elseif (preg_match('/^(\d{4})(\d{2})$/', $pubDate, $m)) {
                $pubDate = "{$m[1]}-{$m[2]}-01";
            } elseif (preg_match('/^(\d{4})$/', $pubDate, $m)) {
                $pubDate = "{$m[1]}-01-01";
            }

            $rawAuthor = $summary['author'] ?? '';
            $author = '';
            if ($rawAuthor !== '') {
                $authorsList = preg_split('/\s+/', trim($rawAuthor));
                $formattedAuthors = array_map(function ($item) {
                    $parts = explode(',', $item);

                    $nameParts = array_filter($parts, function ($part) {
                        return !preg_match('/^[0-9\-]+$/', trim($part));
                    });
                    return implode(' ', $nameParts);
                }, $authorsList);

                $author = implode(', ', $formattedAuthors);
            }

            return response()->json([
                'title' => $summary['title'] ?? '',
                'author' => $author,
                'description' => $description,
                'image_url' => $summary['cover'] ?? '',
                'published_date' => $pubDate,
            ]);
        }

        return response()->json([
            'error' => '書籍が見つかりませんでした。',
        ], 404);
    }

    /**
     * 入力された書籍情報を新規登録し、一覧画面へリダイレクトする
     *
     * @param  BookRequest $request  バリデーション済みの書籍登録リクエスト
     * @return RedirectResponse 登録完了メッセージ付きの書籍一覧画面へのリダイレクトレスポンス
     */
    public function store(BookRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = auth()->id();
        Book::create($validated);

        return redirect()->route('books.index')->with('success', '書籍情報を登録しました。');
    }



    /**
     * 指定された書籍の詳細情報とレビュー一覧を取得し、詳細画面を表示する
     *
     * @param int $id 書籍ID
     * @return View 書籍情報とレビュー一覧を含む詳細ビュー
     */
    public function show(int $id): View
    {
        $book = Book::findOrFail($id);
        $reviews = $book->reviews()->with('user')->latest()->get();
        return view('books.show',compact('book','reviews'));
    }

    /**
     * 指定された書籍の編集画面を表示する
     *
     * @param $id 書籍ID
     * @return View 書籍情報とジャンル一覧を含む編集ビュー
     */
    public function edit($id): View
    {
        $book = Book::findOrFail($id);
        $genres = Genre::all();;
        return view('books.edit',compact('book','genres'));
    }

    /**
     * 指定された書籍情報と関連ジャンルを更新し、詳細画面へリダイレクトする
     *
     * @param  BookRequest $request バリデーション済みの書籍更新リクエスト
     * @param  int $id 書籍ID
     * @return RedirectResponse 更新完了メッセージ付きの書籍詳細画面へのリダイレクトレスポンス
     */
    public function update(BookRequest $request,$id): RedirectResponse
    {
        $book = Book::findOrFail($id);

        if ($book->user_id !== auth()->id()) {
            abort(403);
        }

        Gate::authorize('update', $book);

        $validated = $request->validated();
        $book->update($validated);
        $book->genres()->sync($validated['genres']);

        return redirect()->route('books.show', $book)->with('success', '書籍情報を更新しました。');
    }

    /**
     * 指定された書籍情報を削除し、一覧画面へリダイレクトする
     *
     * @param  int  $id 書籍ID
     * @return RedirectResponse 削除完了メッセージ付きの書籍一覧画面へのリダイレクトレスポンス
     */
    public function destroy($id): RedirectResponse
    {
        $book = Book::findOrFail($id);

        if ($book->user_id !== auth()->id()) {
            abort(403);
        }
        $book->delete();
        return redirect()->route('books.index')->with('success', '書籍情報を削除しました。');
    }

    /**
     * レビュー平均評価が高い順に書籍を取得し、ランキング画面を表示する
     *
     * @return View ランキング順の書籍一覧を含むランキングビュー
     */
    public function ranking(): View
    {
        $rankedBooks = Book::withAvg('reviews', 'rating')->withCount('reviews')
                ->orderByDesc('reviews_avg_rating')->paginate(10);

        return view('ranking.index',compact('rankedBooks'));
    }
}
