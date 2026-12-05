# OceanBite Virtual Kitchen（海味雲端廚房）

> **語言切換：** [English](README.md) | **繁體中文**

**OceanBite Virtual Kitchen** 是一款專為大學生校園外送打造的海洋主題虛擬餐廳網站，採用 **HTML、CSS（W3.CSS）、Vanilla JavaScript、PHP 8.3（PDO）與 MySQL 8.4** 開發。整體以「從海面潛入深海（`0m` → `1200m`）」為視覺敘事主軸，結合統一手繪卡通海景、互動式海洋深度計側邊欄、橫向單軸拉霸點餐機、獨立結帳頁面與後台菜品管理系統。

---

## 第一部分 — 專案特色與使用者體驗（約 30%）

### 1. 海洋深度敘事與統一卡通視覺風格
整個前台首頁依照海水深度由淺入深分為四個沉浸式層次：
- **0m 海蝕洞夕陽岸邊（`#home`）**：採用手繪夕陽海景（`bg-1.jpg`），底部有一隻會左右巡邏的原始螃蟹，雙螯端著鮮蝦義大利麵（`my-friend.png`）並搭配兩段式打字機對話框（*"Look! It's my friend, shrimp!"* ／ *"He's best-selling!"*）；點擊螃蟹會複製並彈跳出純粹的螃蟹分身，同時保留原始螃蟹專屬彩蛋。
- **50m 淺海珊瑚礁（`#menu`）**：陽光穿透的淺海礁岩背景（`bg-2.jpg`），搭配高對比**卡通米白粗描邊篩選列**（`Filter` 徽章與 `All`、`Staples`、`Drinks & Snacks`），內建 25 道餐點、每頁 6 筆自動分頁（共 5 頁）、點擊放大檢視詳情與選購數量彈窗，以及快速加入購物車按鈕。
- **200m 暮光層（Top-Selling）**：捲動進入視窗時觸發動態進度條動畫，呈現學生人氣排行榜。
- **1000m 深海暗礁（`#slotMachine`）**：深海卡通背景（`bg-3.jpg`）搭配**橫向單軸幸運拉霸機**（取代傳統轉盤，完美適應 25 道以上大量菜品），支援先選抽獎分類、按下 `SPIN & ADD TO CART` 後減速停在中央指針並**自動加入購物車**，同時提供「檢視購物車」與「復原移除」快捷鍵。

### 2. 沉浸式海洋深度計側邊欄與細節互動
- **即時深度計（Depth Gauge）**：左側固定導覽列隨頁面捲動即時計算深度（`0m` ～ `1200m`），同步驅動上方數位深度讀數、海域名稱徽章（*Surface Shore* → *Coral Reef* → *Twilight Zone* → *Deep Sea Abyss*）、左側垂直發光水柱刻度尺、當前區塊導覽高亮，以及由淺轉深的側邊欄海洋背景漸層。
- **統一向量圖示與微互動**：全站採用 **Lucide Icons**（線條型 SVG）呼應卡通描邊風格；保留原生系統游標精準定位並附加柔和藍色水花移動軌跡，搭配可切換靜音／播放的海洋背景音樂。

### 3. 獨立結帳流程與後台菜品管理
- **專注結帳頁（`checkout.php`）**：固定於右上角的購物車按鈕可展開預覽抽屜（空車時自動停用結帳按鈕），並作為前往獨立結帳頁的唯一入口；結帳頁移除干擾元素，保留深海章魚、可點擊加速的環繞潛水艇動畫、可微調數量的訂單摘要、校園宿舍外送表單與下單成功動畫彈窗。
- **後台菜品管理系統（`admin.php`）**：透過資料庫帳密登入驗證，提供菜品的新增、編輯、刪除、既有圖庫挑選、即時預覽與 2 MB 圖片上傳驗證。

---

## 第二部分 — 技術架構與實作細節（約 70%）

### 1. 技術棧與執行環境
| 層級 | 採用技術 | 說明 |
| :--- | :--- | :--- |
| **前端** | HTML5、CSS3、W3.CSS 6、Vanilla JS（ES2020+） | 零建置工具、不需打包即可直接在瀏覽器運行 |
| **圖示系統** | Lucide Icons（`unpkg.com/lucide@latest`） | 透過 `lucide.createIcons()` 轉為 Inline SVG |
| **後端** | PHP 8.3（Apache 2.4 + `mod_php`） | `strict_types=1`、PDO 預處理查詢、PHP Session |
| **資料庫** | MySQL 8.4 LTS（`InnoDB`、`utf8mb4_unicode_ci`） | 精簡雙表設計（`meals`、`admins`） |
| **本機開發環境** | Docker Compose（Dev Container ＋ 通用 MySQL／phpMyAdmin） | 選用；`src/` 本體完全獨立，可直接打包部署 |

### 2. 專案目錄結構
```text
/
├── README.md                        # 專案總覽與技術文件（英文版）
├── README.zh-TW.md                  # 專案總覽與技術文件（繁體中文版）
├── docs/                            # 課程專案規範與設計筆記
├── example/                         # 原始 W3.CSS 範本參考
├── database/                        # 本機通用 MySQL 8.4 + phpMyAdmin Compose（已 gitignore）
└── src/                             # 獨立網站根目錄（Apache DocumentRoot / 作業繳交包）
    ├── index.php                    # 主前台（Hero、Menu、Top-Selling、深海拉霸機）
    ├── checkout.php                 # 獨立結帳頁面
    ├── admin.php                    # 管理員菜品 CRUD 後台
    ├── readme.txt                   # 給評分者／維運者的資料庫與後台操作手冊（英文）
    ├── api/
    │   └── meals.php                # 唯讀 JSON API，回傳 MySQL 菜品列表
    ├── config/
    │   └── database.php             # 集中式 PDO 連線設定與環境變數支援
    ├── includes/
    │   └── meals_repository.php     # 共用 SQL 查詢、Slug 產生器、CRUD 與圖庫掃描
    ├── database/
    │   └── oceanbite.sql            # MySQL 建表結構 + 25 道預設菜品 + 預設管理員帳密
    └── assets/
        ├── css/
        │   ├── style.css            # 前台、深度計、拉霸機與結帳頁樣式
        │   └── admin.css            # 獨立後台管理介面樣式
        ├── js/
        │   ├── script.js            # 菜單、購物車、拉霸機、深度計與 Lucide 重新渲染
        │   └── checkout.js          # 獨立結帳頁購物車同步、潛水艇動畫與下單流程
        ├── images/
        │   ├── background/          # bg-1.jpg（首頁）、bg-2.jpg（菜單）、bg-3.jpg（深海／結帳）
        │   ├── decoration/          # 螃蟹、朋友盤子、鯨魚 Logo、章魚／潛水艇／聯絡圖示
        │   └── meals/               # 對應 meals.image_path 的菜品照片
        └── music/
            └── Oceans (Where Feet May Fail).mp3
```

### 3. 系統架構與資料流
```text
瀏覽器（index.php / checkout.php / admin.php）
   │
   ├── 初始頁面載入（PHP SSR 注入資料）
   │     ├── index.php 與 checkout.php ──► config/database.php ──► MySQL `meals`
   │     │     └─ 安全序列化為 `window.OCEANBITE_MENU_ITEMS` JSON
   │     └── 備援端點：GET /api/meals.php ──► JSON `{ "meals": [...] }`
   │
   ├── 跨頁購物車狀態同步
   │     └── `localStorage["oceanbite_cart"]`（`{ slug: qty }`）＋ `window.storage` 監聽
   │           └─ 菜名與 NT$ 金額一律以 MySQL 回傳的最新目錄為準
   │
   └── 後台菜品管理（POST-Redirect-GET）
         └── admin.php ──► Session 驗證（`admins`）＋ CSRF 驗證 ──► includes/meals_repository.php
               └── 對 MySQL `meals` 執行 INSERT / UPDATE / DELETE ＋ 圖片上傳至 `assets/images/meals/`
```

### 4. 資料庫設計（`src/database/oceanbite.sql`）
資料庫精簡只保存**菜品資料**與**管理員帳密**，兩張表皆採用 `InnoDB` 與 `utf8mb4_unicode_ci`：

#### `meals` 資料表
| 欄位 | 型別 | 約束與用途 |
| :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `AUTO_INCREMENT`、`PRIMARY KEY` |
| `slug` | `VARCHAR(120)` | `UNIQUE`（`uk_meals_slug`），購物車與彈窗使用的穩定識別鍵 |
| `name` | `VARCHAR(120)` | `NOT NULL`，英文菜品名稱 |
| `category` | `ENUM('staples', 'drinks-snacks')` | 建有索引（`idx_meals_category`），對應篩選器與拉霸機分類 |
| `price` | `INT UNSIGNED` | `NOT NULL`，餐點單價（`NT$`） |
| `description` | `TEXT` | `NOT NULL`，卡片與詳情彈窗顯示的英文描述 |
| `image_path` | `VARCHAR(255)` | `assets/images/meals/` 下的相對路徑（預設 `Clam Pasta.jpg`） |
| `created_at` / `updated_at` | `TIMESTAMP` | 自動維護建立與最後更新時間 |

- **預設種子資料**：內建 25 道餐點（15 道主食 `staples` ＋ 10 道飲品點心 `drinks-snacks`），前台每頁顯示 6 道共 5 頁。

#### `admins` 資料表
| 欄位 | 型別 | 約束與用途 |
| :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `AUTO_INCREMENT`、`PRIMARY KEY` |
| `username` | `VARCHAR(64)` | `UNIQUE`（`uk_admins_username`） |
| `password` | `VARCHAR(255)` | 依課程檢視需求預設寫入明碼 `admin` |
| `created_at` | `TIMESTAMP` | 自動紀錄建立時間 |

- **匯入相容性設計**：`oceanbite.sql` 特意將 `CREATE DATABASE` 與 `USE` 註解掉，讓老師／助教在 phpMyAdmin 或 CLI 選好任意資料庫名稱就能直接匯入，不會因缺乏建庫權限而報錯。

### 5. PHP 後端與資料存取層
- **PDO 連線工廠（`src/config/database.php`）**：
  - 採用單例 `PDO` 實例，開啟 `ERRMODE_EXCEPTION`、`FETCH_ASSOC` 與 `ATTR_EMULATE_PREPARES => false`。
  - 優先讀取環境變數（`OCEANBITE_DB_HOST`、`OCEANBITE_DB_PORT`、`OCEANBITE_DB_NAME`、`OCEANBITE_DB_USER`、`OCEANBITE_DB_PASS`），未設定時預設連線至 `host=mysql`、`port=3306`、`dbname=oceanbite`、`user=oceanbite_user`、`pass=oceanbite_pass`。
- **資料存取層（`src/includes/meals_repository.php`）**：
  - 統一封裝 `fetchAllMeals()`、`fetchFrontendMeals()`、`findMealById()`、`createMeal()`、`updateMeal()`、`deleteMeal()`、防撞名 `generateUniqueSlug()`（自動補 `-2`、`-3` 後綴）以及 `listAvailableMealImages()`。
- **JSON API（`src/api/meals.php`）**：
  - 回傳 UTF-8 JSON `{ "meals": [...] }`，資料庫連線失敗時回傳 HTTP `500` JSON 錯誤訊息。
- **靜態資源自動防快取（Cache-Busting）**：
  - `index.php`、`checkout.php`、`admin.php` 載入 CSS 與 JS 時皆自動附加 `?v=<?= filemtime(...) ?>`，改檔後一般重整即生效。

### 6. 前端工程細節
- **跨頁購物車與空車防呆**：
  - `script.js` 與 `checkout.js` 共同讀寫並淨化 `localStorage["oceanbite_cart"]`，並透過 `storage` 事件支援多分頁即時同步。
  - 當購物車總數為 `0` 時，抽屜內的 `Proceed to Checkout` 按鈕會套用 `disabled`／`aria-disabled="true"` 與禁用樣式，且 `proceedToCheckoutFromCart()` 會直接攔截跳轉。
- **橫向單軸拉霸機精準置中演算法（`script.js`）**：
  - 每次抽獎從目前分類池動態生成 58 張卡片，將隨機抽中的得獎餐點固定置於索引 `44`。
  - 啟動瞬間量測實際 DOM 寬度（`card.offsetWidth`、`gap`、`viewport.clientWidth`）計算精準置中位移：
    `targetX = -(TARGET_INDEX * step + cardWidth / 2 - viewportWidth / 2)`
  - 透過 `transform: translate3d(...)` 執行 `4.1s cubic-bezier(0.08, 0.84, 0.14, 1)` 減速動畫（支援 `prefers-reduced-motion` 與背景分頁 `setTimeout` 保底），停下後自動呼叫 `addToCart()` 並顯示復原移除按鈕。
- **捲動同步海洋深度計（`script.js`）**：
  - 透過 `requestAnimationFrame` 節流處理 `scroll` 與 `resize`，將捲動進度（`0..1`）線性對應為 `0m..1200m`，即時更新 CSS 變數 `--depth-progress`、切換 `data-depth-zone`（`surface` / `reef` / `twilight` / `abyss`）並點亮對應導覽連結。
- **動態 Lucide 圖示刷新**：
  - 封裝 `refreshIcons()`，在分頁切換、購物車更新、拉霸狀態變更與靜音切換等動態 DOM 渲染後呼叫 `lucide.createIcons()`。

### 7. 安全性與後台管理系統（`src/admin.php`）
- **登入驗證與 Session**：Session Cookie 啟用 `httponly` 與 `SameSite=Lax`；登入與登出皆呼叫 `session_regenerate_id(true)`；密碼比對使用 `hash_equals()`。
- **CSRF 防護**：使用 `random_bytes(32)` 產生 Session 專屬 `csrf_token`，所有 `POST` 動作（`login`、`logout`、`create_meal`、`update_meal`、`delete_meal`）皆強制驗證。
- **PRG 模式（Post-Redirect-Get）**：所有寫入資料庫的請求完成後皆轉址並以一次性 Flash 訊息顯示結果，避免重新整理重複送出表單。
- **圖片上傳驗證（維持預設 2 MB 上限）**：
  - 前端標註 **2 MB** 上限，選取超過 2 MB 的檔案時立即顯示超限紅框警示並停用送出按鈕；後端同步驗證 `UPLOAD_ERR_INI_SIZE`、超大 `post_max_size` 空請求、使用 PHP `finfo` 檢查真實 MIME（僅限 JPG / PNG / WebP）、過濾檔名後存入 `src/assets/images/meals/`。
- **輸出跳脫防護**：PHP 端全面使用 `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`，前端動態模板字串皆經 `escapeHtml()` 跳脫。

### 8. 本機快速啟動
1. 將 Apache `DocumentRoot` 指向 `src/`（本開發容器已於 `.dev-container/.env` 設定 `APACHE_DOCROOT=/workspace/src`）。
2. 在 MySQL 建立空資料庫 `oceanbite`（`utf8mb4_unicode_ci`）與帳號 `oceanbite_user` / `oceanbite_pass`（或自行修改 `src/config/database.php`）。
3. 將 `src/database/oceanbite.sql` 匯入 `oceanbite` 資料庫。
4. 開啟前台 `http://localhost:3001/`，以及後台 `http://localhost:3001/admin.php`（預設帳密 `admin` / `admin`）。

更完整的資料庫匯入方式、連線除錯與後台資料庫互動細節，請參閱 [src/readme.txt](src/readme.txt)（英文版）。
