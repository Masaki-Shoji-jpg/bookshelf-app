## アプリケーション名
COACHTECH 書籍レビュー管理アプリ

## 概要
書籍レビューアプリケーションです。書籍データの閲覧・登録やレビューの投稿・いいね機能。また、読書計画の登録やCSV出力、レポート機能により、レビュー記録等を閲覧することができます。

## 環境構築手順
1. Laravelプロジェクトの作成 (Laravel 10.x)
```
git clone https://github.com/Masaki-Shoji-jpg/bookshelf-app
cd bookshelf-app
```

2. .env ファイルの設定
```
以下コマンドを実行し内容を確認します。
cp .env.example .env

.env ファイルを開き、データベース接続情報が以下と一致していることを確認します。

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

重要: DB_HOST は localhost や 127.0.0.1 ではなく、Dockerコンテナ名である mysql を指定します。
```
3. Composerパッケージのインストール
```
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest composer install --ignore-platform-reqs

4. Sailの起動とエイリアス設定

```
1. Sailをバックグラウンドで起動
./vendor/bin/sail up -d

2. エイリアスを設定して 'sail' だけでコマンドを実行できるようにする
echo ""alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'"" >> ~/.zshrc

3. シェルを再起動するか、新しいターミナルを開いてエイリアスを有効にする
exec $SHELL
```

5. アプリケーションキーの生成

```
ルートで以下のコマンドを実行する
sail artisan key:generate
```

6. データベースのマイグレーションと初期データ投入

```
以下のコマンドでテーブルを作成し、初期データを投入します。
sail artisan migrate --seed

※既存のデータベースをリセットしたい場合は以下を実行してください。
sail artisan migrate:fresh --seed
```

7. フロントエンドのビルド（Vite）
```
1. NPM依存パッケージのインストール
sail npm install

※Sailコンテナが起動していることを確認。起動していない場合は ./vendor/bin/sail up -d を実行
2. Vite開発サーバーの起動
sail npm run dev
注意: 開発中は常にこのコマンドを実行した状態にしておいてください。
```

## 初期データ
### 1. 山田太郎
```
メールアドレス: yamada@example.com
パスワード: password
```
### 2. 鈴木花子
```
メールアドレス: suzuki@example.com
パスワード: password
```
### 3. 田中一郎
```
メールアドレス: tanaka@example.com
パスワード: password
```
### 4. 佐藤美咲
```
メールアドレス: sato@example.com
パスワード: password
```
### 5. 高橋健太
```
メールアドレス: takahashi@example.com
パスワード: password
```

## 使用技術(実行環境)
-

## ER図


## APIエンドポイント一覧
| メソッド | エンドポイント | 説明 | 認証 |
| :--- | :--- | :--- | :--- | 不要 |
| `GET` | `/api/v1/books` | 書籍一覧取得 | 不要 |
| `GET` | `/api/v1/books/{book}` | 書籍詳細取得 | 不要 |
| `POST` | `/api/v1/books` | 書籍新規作成 | Sanctum |
| `PUT` | `/api/v1/books/{book}` | 書籍更新 | Sanctum + BookPolicy（所有者のみ） |
| `DELETE` | `/api/v1/books/{book}` | 書籍削除 | Sanctum + BookPolicy（所有者のみ） |

## テスト
### 実行コマンド
```
./vendor/bin/sail php artisan test
```

### 実行結果
```

```

### 実行内容
```

```

## URL
- 開発環境:http://localhost
- phpMyAdmin:http://localhost:8080

- 一般ユーザーログイン画面:http://localhost/login

## 作成者
小路　真輝
