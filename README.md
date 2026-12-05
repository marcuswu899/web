# OceanBite Virtual Kitchen

> **Language:** **English** | [繁體中文 (Traditional Chinese)](README.zh-TW.md)

**OceanBite Virtual Kitchen** is a campus-focused virtual seafood restaurant web application built with **HTML, CSS (W3.CSS), Vanilla JavaScript, PHP 8.3 (PDO), and MySQL 8.4**. Designed around an immersive ocean-diving theme (`0m` Surface Shore → `1200m` Deep Sea Abyss), it pairs a playful cartoon-styled storefront with a clean PHP + MySQL backend and an authenticated menu administration console.

---

## Part 1 — Project Highlights & User Experience (~30%)

### 1. Ocean Depth Narrative & Unified Cartoon Aesthetic
The storefront unfolds vertically as a dive from the coastline down to the ocean floor:
- **0m Surface Shore (`#home`)**: Sunset sea-cave illustration (`bg-1.jpg`) featuring an interactive patrolling crab that holds a shrimp pasta platter (`my-friend.png`) with a two-line looping typewriter speech bubble (*"Look! It's my friend, shrimp!"* / *"He's best-selling!"*). Clicking the crab spawns jumping clone crabs while preserving the original crab's easter egg.
- **50m Coral Reef (`#menu`)**: Sunlit shallow-reef backdrop (`bg-2.jpg`) with a high-contrast **cartoon ink-card filter bar** (`All`, `Staples`, `Drinks & Snacks`), paginated 6-card-per-page menu grid (25 seeded dishes across 5 pages), detail lightbox modal with quantity selector, and quick-add buttons.
- **200m Twilight Zone (Top-Selling)**: Scroll-triggered animated popularity progress bars highlighting signature student favorites.
- **1000m Deep Sea Abyss (`#slotMachine`)**: Deep-sea cartoon backdrop (`bg-3.jpg`) hosting a **horizontal single-axis Lucky Slot Machine**. Visitors pick a category scope, spin the reel, and the winning dish is **automatically added to the cart** with instant *View Cart* and *Remove (Undo)* actions.

### 2. Interactive Ocean Depth Gauge Sidebar & Micro-Interactions
- **Live Depth Gauge**: The fixed sidebar tracks scroll depth in real time (`0m` to `1200m`), updating a digital depth readout, ocean zone badge (*Surface Shore*, *Coral Reef*, *Twilight Zone*, *Deep Sea Abyss*), glowing vertical depth ruler, active section highlight, and depth-reactive sidebar background gradient.
- **Unified Iconography & Effects**: All UI icons use **Lucide Icons** (stroke-based SVG) to match the cartoon ink aesthetic, paired with a native OS cursor + subtle glowing blue water-droplet pointer trail and toggleable ambient background music.

### 3. Dedicated E-Commerce Checkout & Menu Admin Console
- **Focused Checkout Flow (`checkout.php`)**: A fixed **top-right Cart Button** opens a slide-in cart drawer (checkout disabled when empty) and routes exclusively to a distraction-free standalone checkout page featuring editable order summary rows, campus dorm delivery selectors, payment options, an animated boostable delivery submarine, and an order confirmation modal.
- **Menu Admin Console (`admin.php`)**: Password-protected back-office for adding, editing, and removing dishes in MySQL with live image preview and validated image uploads.

---

## Part 2 — Technical Architecture & Implementation Details (~70%)

### 1. Tech Stack & Runtime Environment
| Layer | Technology | Notes |
| :--- | :--- | :--- |
| **Frontend** | HTML5, CSS3, W3.CSS 6, Vanilla JS (ES2020+) | Zero frontend build step; direct browser execution |
| **Iconography** | Lucide Icons (`unpkg.com/lucide@latest`) | Inline SVG icons rendered via `lucide.createIcons()` |
| **Backend** | PHP 8.3 (`mod_php` on Apache 2.4) | Strict types, PDO prepared statements, PHP Sessions |
| **Database** | MySQL 8.4 LTS (`InnoDB`, `utf8mb4_unicode_ci`) | Two-table normalized schema (`meals`, `admins`) |
| **Local Infra** | Docker Compose (Dev Container + Shared MySQL & phpMyAdmin) | Optional; `src/` is completely self-contained for deployment |

### 2. Directory Structure
```text
/
├── README.md                        # Project overview & technical documentation (EN)
├── README.zh-TW.md                  # Project overview & technical documentation (ZH-TW)
├── docs/                            # Course specifications and design notes
├── example/                         # Original W3.CSS portfolio reference template
├── database/                        # Local Docker Compose for MySQL 8.4 + phpMyAdmin (gitignored)
└── src/                             # Self-contained Apache DocumentRoot / submission package
    ├── index.php                    # Main storefront (Hero, Menu, Top-Selling, Deep-Sea Slot)
    ├── checkout.php                 # Standalone express checkout page
    ├── admin.php                    # Session-authenticated menu CRUD console
    ├── readme.txt                   # Evaluator DB setup, credentials & Admin DB interaction guide
    ├── api/
    │   └── meals.php                # Read-only JSON endpoint returning all meals from MySQL
    ├── config/
    │   └── database.php             # Centralized PDO connection factory & env overrides
    ├── includes/
    │   └── meals_repository.php     # Shared SQL queries, slug generator, CRUD helpers, image scanner
    ├── database/
    │   └── oceanbite.sql            # MySQL schema + 25 seeded meals + default admin account
    └── assets/
        ├── css/
        │   ├── style.css            # Storefront, Depth Gauge, Slot Machine & Checkout styles
        │   └── admin.css            # Isolated Admin Console styles
        ├── js/
        │   ├── script.js            # Storefront menu, cart, slot machine, depth gauge, Lucide refresh
        │   └── checkout.js          # Standalone checkout cart sync, submarine animation, order flow
        ├── images/
        │   ├── background/          # bg-1.jpg (Hero), bg-2.jpg (Menu), bg-3.jpg (Deep Sea/Checkout)
        │   ├── decoration/          # crab.png, my-friend.png, whale-sidebar.png, octopus/submarine/contact
        │   └── meals/               # Dish photos referenced by meals.image_path
        └── music/
            └── Oceans (Where Feet May Fail).mp3
```

### 3. System Architecture & Data Flow
```text
Browser (index.php / checkout.php / admin.php)
   │
   ├── Initial Page Render (SSR Bootstrap)
   │     ├── index.php & checkout.php ──► config/database.php ──► MySQL `meals`
   │     │     └─ Injects `window.OCEANBITE_MENU_ITEMS` JSON (XSS-safe json_encode flags)
   │     └── Fallback: GET /api/meals.php ──► JSON `{ "meals": [...] }`
   │
   ├── Cross-Page Cart Synchronization
   │     └── `localStorage["oceanbite_cart"]` (`{ slug: qty }`) + `window.storage` listener
   │           └─ Authoritative dish names & NT$ prices always resolved from MySQL catalog
   │
   └── Admin Menu Management (POST-Redirect-GET)
         └── admin.php ──► Session Auth (`admins`) + CSRF Token ──► includes/meals_repository.php
               └── INSERT / UPDATE / DELETE on MySQL `meals` + optional upload to `assets/images/meals/`
```

### 4. Database Design (`src/database/oceanbite.sql`)
The database intentionally stores only **menu items** and **administrator credentials** in two `InnoDB` tables using `utf8mb4` / `utf8mb4_unicode_ci`:

#### `meals` Table
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `AUTO_INCREMENT`, `PRIMARY KEY` |
| `slug` | `VARCHAR(120)` | `UNIQUE` (`uk_meals_slug`), stable URL-safe key used by cart & modals |
| `name` | `VARCHAR(120)` | `NOT NULL`, English dish title |
| `category` | `ENUM('staples', 'drinks-snacks')` | Indexed (`idx_meals_category`), maps directly to filter & slot scopes |
| `price` | `INT UNSIGNED` | `NOT NULL`, price in `NT$` |
| `description` | `TEXT` | `NOT NULL`, dish description displayed on cards and detail modal |
| `image_path` | `VARCHAR(255)` | Relative path under `assets/images/meals/` (default: `assets/images/meals/Clam Pasta.jpg`) |
| `created_at` / `updated_at` | `TIMESTAMP` | Automatic creation and update timestamps |

- **Seed Data**: 25 pre-seeded dishes (`15` staples + `10` drinks & snacks), producing 5 storefront menu pages (`6` items/page).

#### `admins` Table
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `AUTO_INCREMENT`, `PRIMARY KEY` |
| `username` | `VARCHAR(64)` | `UNIQUE` (`uk_admins_username`) |
| `password` | `VARCHAR(255)` | Seeded as `admin` (plaintext per course inspection requirement) |
| `created_at` | `TIMESTAMP` | Automatic creation timestamp |

- **Import Portability**: `oceanbite.sql` intentionally leaves `CREATE DATABASE` and `USE` commented out so evaluators can import it cleanly into any pre-selected database name in phpMyAdmin or MySQL CLI without needing `CREATE DATABASE` privileges.

### 5. PHP Backend & Repository Layer
- **Connection Factory (`src/config/database.php`)**:
  - Uses a singleton `PDO` instance with `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, and `ATTR_EMULATE_PREPARES => false`.
  - Supports environment variables (`OCEANBITE_DB_HOST`, `OCEANBITE_DB_PORT`, `OCEANBITE_DB_NAME`, `OCEANBITE_DB_USER`, `OCEANBITE_DB_PASS`) with defaults matching the local setup (`host=mysql`, `port=3306`, `dbname=oceanbite`, `user=oceanbite_user`, `pass=oceanbite_pass`).
- **Repository (`src/includes/meals_repository.php`)**:
  - Centralizes `fetchAllMeals()`, `fetchFrontendMeals()`, `findMealById()`, `createMeal()`, `updateMeal()`, `deleteMeal()`, `generateUniqueSlug()` (collision-safe `-2`, `-3` suffixing), and `listAvailableMealImages()`.
- **JSON API (`src/api/meals.php`)**:
  - Returns `{ "meals": [...] }` with UTF-8 JSON encoding and HTTP `500` JSON error handling if MySQL is unreachable.
- **Automatic Asset Cache-Busting**:
  - `index.php`, `checkout.php`, and `admin.php` append `?v=<?= filemtime(...) ?>` to CSS and JS links so browser caches invalidate immediately on file changes.

### 6. Frontend Engineering Details
- **Cross-Page Cart & Empty-Cart Guard**:
  - Both `script.js` and `checkout.js` read/write sanitized `{ itemId: positiveInt }` maps in `localStorage["oceanbite_cart"]` and sync across tabs via the `storage` event.
  - When `totalCount === 0`, the cart drawer's `Proceed to Checkout` button is disabled (`disabled`, `aria-disabled="true"`) and `proceedToCheckoutFromCart()` blocks navigation.
- **Horizontal Single-Axis Slot Machine (`script.js`)**:
  - Dynamically builds a 58-card horizontal reel from the active category pool, placing the randomly selected winner at index `44`.
  - Computes exact pixel centering at spin time using live `card.offsetWidth`, computed `gap`, and `viewport.clientWidth`:
    `targetX = -(TARGET_INDEX * step + cardWidth / 2 - viewportWidth / 2)`
  - Animates via `transform: translate3d(...)` (`4.1s cubic-bezier(0.08, 0.84, 0.14, 1)`), with a `prefers-reduced-motion` instant path and a timeout fallback if `transitionend` is skipped in background tabs.
  - Auto-adds the winner to cart on completion and exposes a one-click `Undo / Remove` action.
- **Scroll-Synced Ocean Depth Gauge (`script.js`)**:
  - Throttled via `requestAnimationFrame` on `scroll` and `resize`. Computes normalized scroll progress (`0..1`), maps it to `0m..1200m`, updates `--depth-progress` CSS custom property, switches `data-depth-zone` (`surface` / `reef` / `twilight` / `abyss`), and highlights the active sidebar section link.
- **Dynamic Lucide Icon Refresh**:
  - A `refreshIcons()` helper invokes `window.lucide.createIcons()` after dynamic DOM renders (menu pagination/filtering, cart drawer updates, slot machine states, and music mute toggle).

### 7. Security & Admin Console (`src/admin.php`)
- **Authentication**: Session cookies configured with `httponly => true` and `samesite => 'Lax'`; `session_regenerate_id(true)` called on login and logout; password comparison via timing-safe `hash_equals()`.
- **CSRF Protection**: Cryptographically random 32-byte hex `csrf_token` stored in `$_SESSION` and verified on every `POST` (`login`, `logout`, `create_meal`, `update_meal`, `delete_meal`).
- **PRG Pattern**: All state-mutating POST actions redirect back to `admin.php` with one-time session flash messages to prevent duplicate form resubmission on refresh.
- **Safe Image Upload (2 MB Limit)**:
  - Aligns with default PHP `upload_max_filesize = 2M`: frontend shows an explicit **2 MB** notice, warns immediately on oversized file selection, and disables submit; backend validates PHP upload error codes (`UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_PARTIAL`, oversized empty `POST`), checks real MIME type via `finfo(FILEINFO_MIME_TYPE)` (`image/jpeg`, `image/png`, `image/webp`), sanitizes filenames, and stores files in `src/assets/images/meals/`.
- **Output Escaping**: All server-rendered HTML uses `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`; all dynamic client-side templates pass DB values through `escapeHtml()`.

### 8. Quick Local Setup
1. Point your Apache `DocumentRoot` to `src/` (in this dev container, `.dev-container/.env` sets `APACHE_DOCROOT=/workspace/src`).
2. Create an empty MySQL database `oceanbite` (`utf8mb4_unicode_ci`) and user `oceanbite_user` / `oceanbite_pass` (or update `src/config/database.php`).
3. Import `src/database/oceanbite.sql` into `oceanbite`.
4. Open the storefront at `http://localhost:3001/` and the admin panel at `http://localhost:3001/admin.php` (`admin` / `admin`).

For detailed database import, login, and admin CRUD documentation, see [src/readme.txt](src/readme.txt).
