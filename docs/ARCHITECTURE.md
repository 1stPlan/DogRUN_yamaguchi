# アーキテクチャドキュメント

## 1. 概要

このプロジェクトは、Laravel フレームワークを使用したドッグラン検索サイトです。  
ユーザーはドッグラン施設（Place）を検索・閲覧し、口コミ投稿や評価を行うことができます。また、イベント機能やタイプ診断（質問形式）機能も提供されています。  
管理者向けの管理画面も含まれており、ユーザー・施設・イベント・お問い合わせの管理が可能です。

---

## 2. 技術スタック

### バックエンド（composer.json より）

| カテゴリ         | パッケージ                                   | バージョン        |
| ---------------- | -------------------------------------------- | ----------------- |
| PHP              | php                                          | ^8.1.13           |
| フレームワーク   | laravel/framework                            | ^9.0              |
| 認証             | laravel/socialite (Google認証用)             | ^5.23             |
| AWS              | aws/aws-sdk-php-laravel                      | ~3.0              |
| ファイルシステム | league/flysystem-aws-s3-v3                   | ^3.0              |
| CSV処理          | goodby/csv                                   | ^1.3              |
| DOMクローラー    | symfony/dom-crawler                          | ^6.4              |
| デバッグ/開発    | laravel/tinker, spatie/laravel-ignition など | -                 |
| テスト           | phpunit/phpunit                              | ^9.0              |
| コードスタイル   | laravel/pint, squizlabs/php_codesniffer      | -                 |

### フロントエンド（package.json より）

| カテゴリ           | パッケージ                 | バージョン  |
| ------------------ | -------------------------- | ----------- |
| ビルドツール       | vite                       | ^7.0.6      |
| Laravel連携        | laravel-vite-plugin        | ^2.0.0      |
| JSフレームワーク   | vue                        | ^2.7.16     |
| CSSフレームワーク  | tailwindcss                | ^4.1.12     |
| CSSフレームワーク  | bootstrap                  | ^5.3.7      |
| CSSプリプロセッサ  | sass                       | ^1.90.0     |
| ユーティリティ     | jquery, lodash, axios      | -           |
| UIコンポーネント   | sweetalert, sweetalert2    | -           |
| カルーセル         | slick-carousel             | ^1.8.1      |
| アニメーション     | scrollreveal               | ^4.0.7      |
| その他             | footable, @popperjs/core   | -           |

---

## 3. ディレクトリ構成の要点

```
/workspace
├── app/                      # アプリケーションのメインコード
│   ├── Console/              # Artisan コマンド
│   │   └── commands/
│   ├── Exceptions/           # 例外ハンドラ
│   ├── Helpers/              # ヘルパー関数（DataFormatter.php など）
│   ├── Http/
│   │   ├── Controllers/      # コントローラー
│   │   │   ├── Admin/        # 管理者用コントローラー
│   │   │   │   ├── Auth/     # 管理者認証
│   │   │   │   ├── Event/    # イベント管理
│   │   │   │   └── Place/    # 施設管理
│   │   │   ├── api/          # API コントローラー
│   │   │   ├── Auth/         # ユーザー認証（Google認証含む）
│   │   │   ├── Place/        # 施設関連
│   │   │   └── User/         # ユーザー向け機能
│   │   │       └── Event/    # イベント機能
│   │   ├── Middleware/       # ミドルウェア（afterAuthenticationMiddleware など）
│   │   └── Requests/         # フォームリクエスト
│   ├── Mail/                 # メール送信
│   │   └── Event/
│   ├── Models/               # Eloquent モデル
│   │   ├── Admin.php         # 管理者モデル
│   │   ├── ContactForm.php   # お問い合わせモデル
│   │   ├── Place.php         # 施設モデル
│   │   ├── User.php          # ユーザーモデル
│   │   ├── Event/            # イベント関連モデル
│   │   ├── Post/             # 投稿・いいね・評価モデル
│   │   └── Type/             # タイプ診断（質問）モデル
│   ├── Notifications/        # 通知
│   ├── Providers/            # サービスプロバイダー
│   ├── Services/             # ビジネスロジック層
│   └── Traits/               # 共有トレイト
├── bootstrap/                # フレームワーク起動処理
├── config/                   # 設定ファイル
├── database/
│   ├── csvs/                 # CSVデータ（シードデータ用と推測）
│   ├── factories/            # ファクトリ
│   ├── migrations/           # マイグレーション
│   └── seeders/              # シーダー
├── public/                   # 公開ディレクトリ（エントリポイント）
│   ├── css/                  # コンパイル済みCSS
│   ├── js/                   # コンパイル済みJS
│   └── images/               # 静的画像
├── resources/
│   ├── css/                  # ソースCSS
│   ├── js/                   # ソースJS（Vue.js含む）
│   ├── lang/                 # 言語ファイル
│   ├── sass/                 # Sassファイル
│   └── views/                # Blade テンプレート
│       ├── admin/            # 管理者画面
│       ├── auth/             # 認証画面
│       ├── emails/           # メールテンプレート
│       ├── place/            # 施設詳細画面
│       ├── user/             # ユーザー向け画面
│       └── vendor/           # ベンダービュー
├── routes/                   # ルート定義
├── storage/                  # ストレージ（ログ、キャッシュなど）
├── tests/                    # テストコード
└── vendor/                   # Composer 依存パッケージ
```

---

## 4. 主要ルート一覧

### 4.1 ユーザー向けルート（web.php）

#### 施設（Place）関連

| メソッド | パス               | 名前           | 説明                   |
| -------- | ------------------ | -------------- | ---------------------- |
| GET      | `/`                | top            | TOPページ（施設一覧）  |
| GET      | `/place/{result}`  | place.result   | 施設検索結果           |
| GET      | `/posts/{place_id}`| post           | 施設の口コミ一覧       |
| GET      | `/post/create`     | post.create    | 口コミ作成画面         |
| POST     | `/post`            | post.store     | 口コミ投稿             |
| DELETE   | `/posts/destroy/{post}/` | post.destroy | 口コミ削除         |

#### 認証関連

| メソッド | パス                           | 名前                   | 説明                   |
| -------- | ------------------------------ | ---------------------- | ---------------------- |
| POST     | `/register`                    | register               | 会員登録               |
| GET      | `/confirm`                     | confirm                | 確認画面               |
| GET      | `/complete`                    | complete               | 登録完了               |
| GET      | `/password/reset`              | password.request       | パスワードリセット申請 |
| GET      | `/auth/google`                 | google.auth            | Google認証開始         |
| GET      | `/auth/google/callback`        | google.callback        | Google認証コールバック |

#### ユーザー機能（/user プレフィックス）

| メソッド | パス                         | 名前                 | 説明                   |
| -------- | ---------------------------- | -------------------- | ---------------------- |
| GET      | `/user/event`                | user.event           | イベント一覧           |
| GET      | `/user/event/{event}`        | user.event.show      | イベント詳細           |
| POST     | `/user/event/{event}/participant` | user.event.participant | イベント参加申込 |
| GET      | `/user/type`                 | user.type            | タイプ診断             |
| GET      | `/user/setting`              | user.setting         | 設定画面               |
| GET      | `/user/contact`              | user.contact         | お問い合わせ           |
| GET      | `/user/privacy-policy`       | user.privacy-policy  | プライバシーポリシー   |
| GET      | `/user/terms`                | user.terms           | 利用規約               |
| GET      | `/user/instagram`            | user.instagram       | Instagram連携ページ   |

### 4.2 管理者向けルート（/admin プレフィックス）

| メソッド | パス                                 | 名前                    | 説明                     |
| -------- | ------------------------------------ | ----------------------- | ------------------------ |
| GET      | `/admin/`                            | admin.root              | 管理者TOP（ユーザー一覧）|
| GET      | `/admin/users`                       | admin.users.index       | ユーザー一覧             |
| GET      | `/admin/user/{user}`                 | admin.users.show        | ユーザー詳細             |
| GET      | `/admin/places`                      | admin.places.index      | 施設一覧                 |
| GET      | `/admin/place/{place}`               | admin.places.show       | 施設詳細                 |
| GET/POST | `/admin/places/create`, `/admin/places/{place}` | admin.places.* | 施設CRUD             |
| RESOURCE | `/admin/events`                      | admin.events.*          | イベントCRUD             |
| GET      | `/admin/event/participant/{event_id}`| admin.participant.index | イベント参加者一覧       |
| RESOURCE | `/admin/contact`                     | admin.contact.*         | お問い合わせ管理         |

### 4.3 APIルート（api.php）

| メソッド | パス                    | 説明                       |
| -------- | ----------------------- | -------------------------- |
| GET      | `/api/place/all`        | 全施設取得                 |
| GET      | `/api/place/rating`     | 施設評価取得               |
| POST     | `/api/like/{post}`      | いいね登録                 |
| DELETE   | `/api/like/delete/{post}`| いいね削除                |

---

## 5. ローカルセットアップ手順

以下は `.env.example` および `README.md` に基づく手順です。

### 前提条件

- PHP 8.1.13 以上
- Composer（[公式サイト](https://getcomposer.org/)からインストール）
- Node.js / npm（フロントエンドビルド用）
- MySQL（DB_CONNECTION=mysql）

### セットアップ手順

```bash
# 1. リポジトリのクローン（developブランチ推奨）
git clone -b develop <リポジトリURL>
cd <プロジェクトディレクトリ>

# 2. PHP依存パッケージのインストール
composer install
# vendor/ ディレクトリが生成されることを確認

# 3. 環境ファイルの設定
cp .env.example .env

# 4. アプリケーションキーの生成
php artisan key:generate
# .env 内の APP_KEY が設定されていることを確認

# 5. .env ファイルの編集
# 以下の項目を環境に合わせて設定：
#   - DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD（MySQL接続情報）
#   - AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET（S3使用時）
#   - その他必要に応じて設定

# 6. データベースマイグレーション
php artisan migrate

# 7. フロントエンド依存パッケージのインストール（未確認：README に記載なし）
npm install

# 8. フロントエンドのビルド（未確認：README に記載なし）
npm run build
# 開発時は npm run dev
```

### 開発サーバーの起動（未確認）

```bash
# Laravel 開発サーバー
php artisan serve

# Vite 開発サーバー（別ターミナル）
npm run dev
```

### 追加設定（未確認）

- **Google認証**: `.env` に Google OAuth クライアント情報の設定が必要と推測されますが、`.env.example` には記載がありません
- **メール送信**: MAIL_* の設定（Mailtrap 等）
- **AWS S3**: 画像アップロード用と推測。AWS_* の設定が必要

---

## 注意事項

- 本ドキュメントはソースコードの静的解析に基づいて作成されています
- 「未確認」と記載された項目は、設定ファイルや README に明記されていない推測箇所です
- 詳細な動作確認は実際に環境を構築して検証してください
