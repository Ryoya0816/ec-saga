# Saga Marche 開発メモ

## 目次

1. [プロジェクト概要](#プロジェクト概要)
2. [やったことの全体像](#やったことの全体像)
3. [DB構造とデータ操作](#db構造とデータ操作)
4. [テンプレートオーバーライドの仕組み](#テンプレートオーバーライドの仕組み)
5. [ブロックシステム](#ブロックシステム)
6. [画像管理](#画像管理)
7. [よく使うコマンド集](#よく使うコマンド集)

---

## プロジェクト概要

| 項目 | 内容 |
|------|------|
| サイト名 | Saga Marche（サガマルシェ） |
| ベース | EC-CUBE 4.3（Symfony 6.4 / PHP 8.1） |
| DB | SQLite（開発環境） |
| コンセプト | 佐賀の名産品お取り寄せサイト |
| ターゲット | 30〜50代の主婦層 |
| カラー | ベージュ・アイボリー系（ナチュラル70% + ミニマル30%） |

---

## やったことの全体像

### 1. インフラ（Docker）

```bash
# コンテナ起動
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d

# EC-CUBEインストール（SQLite + サンプルデータ投入）
docker compose exec -u www-data ec-cube bin/console eccube:install -n
```

- `docker-compose.dev.yml` でローカルのソースコードをコンテナにマウント
- ファイルを編集 → コンテナ内にリアルタイム反映

### 2. DBデータ変更（SQL直接実行）

- ショップ名を「Saga Marche」に変更
- カテゴリを佐賀の4カテゴリに再構成
- サンプル商品（ジェラート）を削除 → 佐賀の商品8件を登録
- ニュースデータを Saga Marche 用に更新

### 3. テンプレートカスタマイズ（Twig）

`app/template/default/` にオーバーライドファイルを配置:

- `index.twig` — トップページ（コンセプト・カテゴリ・メッセージセクション追加）
- `Block/header.twig` — ヘッダーのスタイル変更
- `Block/footer.twig` — フッターのスタイル変更
- `Block/eyecatch.twig` — ABOUT USセクション
- `Block/topic.twig` — 特集セクション
- `Block/category.twig` — カテゴリバナー

### 4. CSSカスタマイズ

- `html/user_data/assets/css/customize.css` でサイト全体のカラーテーマを変更

### 5. ブロック切り替え（DBレベル）

- `new_item`（ハードコード）→ `auto_new_item`（DB自動取得）に切り替え

---

## DB構造とデータ操作

### EC-CUBEの主要テーブル

```
dtb_base_info     … ショップ基本情報（店名、メールなど）
dtb_product       … 商品マスタ
dtb_product_class … 商品規格（価格、在庫、商品コード）
dtb_product_stock … 在庫数
dtb_product_image … 商品画像
dtb_product_category … 商品とカテゴリの紐付け（多対多）
dtb_category      … カテゴリマスタ
dtb_news          … お知らせ
dtb_block         … ブロック定義
dtb_block_position … レイアウト上のブロック配置
dtb_layout        … ページレイアウト
dtb_member        … 管理者ユーザー
dtb_customer      … 会員
dtb_order         … 注文
```

### 実際に実行したSQL

#### ショップ名の変更

```sql
UPDATE dtb_base_info
SET shop_name = 'Saga Marche',
    email01 = 'info@saga-marche.example.com';
```

- `dtb_base_info` は1レコードだけ存在するテーブル
- Twigテンプレートから `{{ BaseInfo.shop_name }}` で参照される

#### カテゴリの再構成

```sql
-- 既存カテゴリを全削除
DELETE FROM dtb_product_category;
DELETE FROM dtb_category;

-- 新カテゴリを挿入
INSERT INTO dtb_category (id, category_name, hierarchy, sort_no, create_date, update_date, discriminator_type)
VALUES
  (1, '和菓子・スイーツ', 1, 1, datetime('now'), datetime('now'), 'category'),
  (2, '佐賀牛・肉類',     1, 2, datetime('now'), datetime('now'), 'category'),
  (3, '有田焼・伊万里焼', 1, 3, datetime('now'), datetime('now'), 'category'),
  (4, '佐賀海苔・乾物',   1, 4, datetime('now'), datetime('now'), 'category');
```

**ポイント:**

- `hierarchy` = 階層の深さ（1 = トップレベル）
- `sort_no` = 表示順
- `discriminator_type` = Doctrine ORM の識別子（EC-CUBE固有。テーブルごとに決まった値を入れる）

#### 商品の登録

```sql
-- 商品マスタ
INSERT INTO dtb_product (id, creator_id, product_status_id, name, description_list, description_detail,
                         create_date, update_date, discriminator_type)
VALUES (1, 1, 1, '丸ぼうろ 12個入', '佐賀を代表する伝統銘菓', '400年以上の歴史を持つ...（詳細説明）',
        datetime('now'), datetime('now'), 'product');

-- 商品規格（価格・在庫）
INSERT INTO dtb_product_class (id, product_id, sale_type_id, product_code, stock, stock_unlimited,
                               price01, price02, visible, create_date, update_date, point_rate, discriminator_type)
VALUES (1, 1, 1, 'saga-maru-001', 100, 0, 1296, 1080, 1,
        datetime('now'), datetime('now'), 1, 'productclass');

-- 在庫
INSERT INTO dtb_product_stock (id, product_class_id, stock, create_date, update_date, discriminator_type)
VALUES (1, 1, 100, datetime('now'), datetime('now'), 'productstock');

-- 商品画像
INSERT INTO dtb_product_image (id, product_id, creator_id, file_name, sort_no, create_date, discriminator_type)
VALUES (1, 1, 1, 'saga_marubolo.jpg', 1, datetime('now'), 'productimage');

-- カテゴリ紐付け
INSERT INTO dtb_product_category (product_id, category_id, discriminator_type)
VALUES (1, 1, 'productcategory');
```

**商品登録に必要な4テーブルの関係:**

```
dtb_product（商品）
  ├── dtb_product_class（価格・商品コード）
  │     └── dtb_product_stock（在庫数）
  ├── dtb_product_image（画像、sort_no=1がメイン画像）
  └── dtb_product_category（カテゴリ紐付け）
```

- `price01` = 通常価格（定価）
- `price02` = 販売価格（実際の売値）
- `product_status_id = 1` → 公開状態
- `sale_type_id = 1` → 通常販売
- `sort_no = 1` の画像がメイン画像として一覧・詳細に表示される

#### ブロック配置の変更

```sql
-- 新着商品ブロックを「ハードコード版」→「自動取得版」に切り替え
UPDATE dtb_block_position
SET block_id = 18          -- auto_new_item（DBから自動取得）
WHERE block_id = 11        -- new_item（ハードコード）
  AND layout_id = 1;       -- トップページレイアウト
```

**なぜこれが必要だったか:**

- `new_item`（id:11）は商品名・価格をテンプレートに直書きするブロック
- `auto_new_item`（id:18）は `use_controller = 1` で、PHPコントローラーがDBから最新商品を取得してテンプレートに渡す
- 管理画面で商品を編集したら自動で反映される

---

## テンプレートオーバーライドの仕組み

### 原則

EC-CUBEは以下の順でテンプレートを探す:

```
1. app/template/default/         ← カスタマイズ用（最優先）
2. src/Eccube/Resource/template/default/  ← コアのデフォルト
```

**コアファイルは絶対に編集しない。** `app/template/default/` に同名ファイルを置けば自動で上書きされる。

### カスタマイズの手順

```bash
# 1. オーバーライド先にコピー
cp src/Eccube/Resource/template/default/Block/topic.twig \
   app/template/default/Block/topic.twig

# 2. コピーしたファイルを編集

# 3. キャッシュクリア
docker compose exec -u www-data ec-cube bin/console cache:clear
```

### 今回オーバーライドしたファイル一覧

```
app/template/default/
├── index.twig                 ← トップページ本体
└── Block/
    ├── header.twig            ← ヘッダー
    ├── footer.twig            ← フッター
    ├── eyecatch.twig          ← ABOUT USセクション
    ├── topic.twig             ← 特集セクション
    └── category.twig          ← カテゴリバナー
```

---

## ブロックシステム

### ブロックとは

EC-CUBEのページは「ブロック」の組み合わせで構成される。ブロックは `dtb_block` テーブルで定義され、`dtb_block_position` で各レイアウトのどこに配置するかが決まる。

### トップページのレイアウト構成（現在）

```
[section 1] HEAD
  └── Googleアナリティクス

[section 3] HEADER
  ├── ヘッダー（検索・ログイン・カート）
  ├── ロゴ
  └── カテゴリナビ(PC)

[section 7] MAIN（メインコンテンツ）
  ├── 新入荷商品特集（eyecatch）    ← ABOUT USセクション
  ├── トピック（topic）             ← 佐賀牛・有田焼特集
  ├── 新着商品・自動取得（auto_new_item） ← DBから自動表示
  ├── カテゴリ（category）          ← カテゴリバナー
  └── 新着情報（news）              ← ニュース一覧

[section 10] FOOTER
  └── フッター

[section 11] DRAWER（SP用サイドメニュー）
  ├── 商品検索
  ├── カテゴリナビ(SP)
  └── ログインナビ(SP)
```

### `use_controller` の意味

| 値 | 意味 | 例 |
|----|------|-----|
| 0 | テンプレートだけで完結（静的） | header, footer, topic |
| 1 | PHPコントローラーがデータを取得してテンプレートに渡す（動的） | auto_new_item, calendar |

`auto_new_item` のコントローラーは商品テーブルから最新商品を取得し、`Products` 変数としてTwigに渡す。

---

## 画像管理

### 画像の配置場所

| 用途 | パス | サイズ |
|------|------|--------|
| ヒーロースライダー | `html/template/default/assets/img/top/img_hero_pc0X.jpg` | 1920×1280 |
| 特集バナー | `html/template/default/assets/img/top/img_bnr0X.jpg` | 800×400 |
| ABOUT画像 | `html/template/default/assets/img/top/img_about.jpg` | 800×500 |
| カテゴリバナー | `html/template/default/assets/img/top/saga_cat_*.jpg` | 355×150 |
| 商品画像 | `html/upload/save_image/*.jpg` | 640×640 |

### 画像のサイズ統一（sipsコマンド）

macOS標準の `sips` コマンドで画像処理:

```bash
# 幅を指定してリサイズ（アスペクト比維持）
sips --resampleWidth 640 image.jpg --out image.jpg

# 高さを指定してリサイズ
sips --resampleHeight 640 image.jpg --out image.jpg

# 中央クロップ
sips --cropToHeightWidth 640 640 image.jpg --out image.jpg

# フォーマット変換（WebP → JPEG）
sips -s format jpeg image.webp --out image.jpg
```

### Twigでの画像参照方法

```twig
{# テーマ内の静的画像 #}
<img src="{{ asset('assets/img/top/img_hero_pc01.jpg') }}">

{# 商品画像（upload/save_image/内） #}
<img src="{{ asset('saga_beef_steak.jpg', 'save_image') }}">

{# 商品のメイン画像（動的に取得する場合） #}
<img src="{{ asset(Product.main_list_image|no_image_product, 'save_image') }}">
```

- `asset()` の第2引数 `'save_image'` は `html/upload/save_image/` を指すエイリアス
- `no_image_product` フィルターは画像がない場合にデフォルト画像を返す

---

## よく使うコマンド集

```bash
# === Docker ===
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d  # 起動
docker compose down      # 停止（データ保持）
docker compose down -v   # 停止＋データ完全削除
docker compose ps        # 状態確認

# === EC-CUBE ===
docker compose exec -u www-data ec-cube bin/console cache:clear       # キャッシュクリア
docker compose exec -u www-data ec-cube bin/console eccube:install -n  # 初期インストール

# === DB操作（SQLite） ===
docker compose exec -u www-data ec-cube bin/console doctrine:query:sql "SELECT * FROM dtb_product"

# === アクセスURL ===
# フロント:    http://localhost:8080
# 管理画面:    http://localhost:8080/admin （admin / password）
# MailCatcher: http://localhost:1080
```

---

## 面接で説明するポイント

1. **テンプレートオーバーライド** — コアを直接編集せず `app/template/default/` で上書きする設計思想を理解している
2. **DB設計の理解** — 商品登録に必要な4テーブルの関係（product → product_class → product_stock、product_image、product_category）を説明できる
3. **ブロックシステム** — ページをブロック単位で構成する仕組みと、`use_controller` による静的/動的ブロックの違い
4. **Dockerでの開発環境** — docker-compose.dev.yml でローカルマウントする開発フロー
5. **画像管理** — サイズ統一の重要性と、コマンドラインでの一括処理
