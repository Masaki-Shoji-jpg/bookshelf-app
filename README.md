## アプリケーション名
COACHTECH 勤怠管理アプリ

## 概要
本アプリは勤怠情報を登録・修正・管理するアプリです。
一般ユーザーと管理者ユーザーに対応しており、一般ユーザーは出勤・休憩・退勤の打刻、勤怠の修正申請、勤怠情報の閲覧を行うことができます。管理者は一般ユーザーの情報の閲覧、勤怠の修正、修正申請の承認、勤怠のCSV出力を行うことができます。

## 環境構築手順
1. Laravelプロジェクトの作成 (Laravel 10.x)
```
注意: curl -s ""https://laravel.build/..."" は最新版のLaravelをインストールするため、今回は使用しません。

以下のDockerコマンドを実行して、Laravel 10.xを明示的に指定してプロジェクトを作成します。

docker run --rm -u ""$(id -u):$(id -g)"" -v ""$(pwd):/var/www/html"" -w /var/www/html -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest composer create-project laravel/laravel:^10.0 bookshelf-app
```
2. Laravel Sailのインストール
```
プロジェクト作成後、bookshelf-app ディレクトリに移動し、Laravel Sailをインストールします。

# プロジェクトディレクトリに移動
cd bookshelf-app

# Laravel Sailをインストール
docker run --rm -u ""$(id -u):$(id -g)"" -v ""$(pwd):/var/www/html"" -w /var/www/html -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest composer require laravel/sail --dev

# Sailの設定ファイルをパブリッシュ（MySQLを選択）
docker run --rm -u ""$(id -u):$(id -g)"" -v ""$(pwd):/var/www/html"" -w /var/www/html -e COMPOSER_CACHE_DIR=/tmp/composer_cache laravelsail/php82-composer:latest php artisan sail:install --with=mysql

※M1/M2/M3 Mac（Apple Silicon）をお使いの方：
sail up -d 実行時に no matching manifest for linux/arm64/v8 エラーが発生した場合、compose.yaml の mysql サービスに platform: 'linux/amd64' を追加してください。
```
3. .env ファイルの設定
```
.env ファイルを開き、データベース接続情報が以下と一致していることを確認します。

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

重要: DB_HOST は localhost や 127.0.0.1 ではなく、Dockerコンテナ名である mysql を指定します。
```
4. フロントエンドのセットアップ (Vite & Tailwind CSS)
```
本プロジェクトでは、フロントエンドのスタイリングにTailwind CSSを使用します。
以下の手順でセットアップを行ってください。

1. NPM依存パッケージのインストール
sail npm install
※Sailコンテナが起動していることを確認。起動していない場合は ./vendor/bin/sail up -d を実行

2. Alpine.jsのインストール
sail npm install alpinejs

3. Tailwind CSSと @tailwindcss/forms プラグインのインストール
sail npm install -D tailwindcss@^3.4.0 @tailwindcss/forms postcss autoprefixer
※ @tailwindcss/forms はフォーム要素のスタイルをリセットするLaravel標準プラグインです。

4. 設定ファイルの生成
sail npx tailwindcss init -p

5. Tailwind CSSのテンプレートパス設定とforms プラグインの有効化
tailwind.config.js を以下の内容で上書きしてください：

import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },
    plugins: [forms],
};

6. 本プロジェクトのresourcesファイルを coachtech-prepared-file/Preparedblade-mockcase-BookShelf リポジトリ のresourcesファイルと入れ替え
git clone -b advanced https://github.com/coachtech-prepared-file/Preparedblade-mockcase-BookShelf.git

7. Vite開発サーバーの起動
sail npm run dev
注意: 開発中は常にこのコマンドを実行した状態にしておいてください。
```
5. phpMyAdminの追加
```
compose.yaml を開き、mysql サービスの後に以下の設定を追加してください。

phpmyadmin:
    image: 'phpmyadmin:latest'
    ports:
        - '${FORWARD_PHPMYADMIN_PORT:-8080}:80'
    environment:
        PMA_HOST: mysql
        PMA_USER: '${DB_USERNAME}'
        PMA_PASSWORD: '${DB_PASSWORD}'
    networks:
        - sail
    depends_on:
        - mysql
```

6. Sailの起動とエイリアス設定

```
# Sailをバックグラウンドで起動
./vendor/bin/sail up -d

# エイリアスを設定して 'sail' だけでコマンドを実行できるようにする
echo ""alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'"" >> ~/.zshrc

# シェルを再起動するか、新しいターミナルを開いてエイリアスを有効にする
exec $SHELL
```

7. アプリケーションキーの生成

```
ルートで以下のコマンドを実行する
sail artisan key:generate
```

8. データベースのマイグレーションと初期データ投入

```
"以下のコマンドでテーブルを作成し、初期データを投入します。
sail artisan migrate --seed

※既存のデータベースをリセットしたい場合は以下を実行してください。
sail artisan migrate:fresh --seed

※ 日本語化（バリデーション・認証メッセージ）について（基本） :
config/app.php の locale を ja にし、lang/ja/ にメッセージファイルを手動配置して行います。
laravel-lang/lang などの laravel-lang/* 系パッケージ（composer require laravel-lang/...）は導入しないでください。
同系パッケージは 2026年5月のサプライチェーン攻撃でマルウェア配布に悪用された経緯があります。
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
| メソッド | エンドポイント | 説明 |
| :--- | :--- | :--- |
| `GET` | `/api/v1/books` | 書籍一覧取得 |
| `GET` | `/api/v1/books/{book}` | 書籍詳細取得 |
| `POST` | `/api/v1/books` | 書籍新規作成 |
| `PUT` | `/api/v1/books/{book}` | 書籍更新 |
| `DELETE` | `/api/v1/books/{book}` | 書籍削除 |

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
- Mailpit:http://localhost:8025

- 一般ユーザーログイン画面:http://localhost/login

## 作成者
小路　真輝
