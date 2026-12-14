<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;

class ReviewSeeder extends Seeder
{
    /**
     * 各書籍に対してランダムな件数（2〜4件）と投稿者のレビューデータを登録する
     *
     * @return void
     */
    public function run(): void
    {
        $users = User::all();
        $books = Book::all();

        $commentsByRating = [
            5 => [
                '素晴らしい本でした！',
                '人生が変わりました。',
                '何度も読み返しています。',
            ],
            4 => [
                'とても参考になりました。',
                '読みやすくておすすめです。',
                '期待通りの内容でした。',
            ],
            3 => [
                '普通でした。',
                '可もなく不可もなく。',
                '期待したほどではなかった。',
            ],
            2 => [
                '少し期待外れでした。',
                '内容が薄い印象。',
                'もう少し深掘りしてほしかった。',
            ],
            1 => [
                '残念ながら合いませんでした。',
                '期待と違いました。',
            ],
        ];


        foreach ($books as $book) {
            $reviewCount = rand(2, 4);
            $reviewers = $users->random(min($reviewCount, $users->count()));

            foreach ($reviewers as $reviewer) {
                $rating = rand(1, 5);
                $commentList = $commentsByRating[$rating];

                Review::create([
                    'user_id' => $reviewer->id,
                    'book_id' => $book->id,
                    'rating'  => $rating,
                    'comment' => $commentList[array_rand($commentList)],
                ]);
            }
        }
        
    }
}
