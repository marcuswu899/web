<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/meals_repository.php';

$menuItems = [];
$dbLoadError = false;

try {
    $pdo = getDbConnection();
    $menuItems = fetchFrontendMeals($pdo);
} catch (Throwable $e) {
    $dbLoadError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>OceanBite Virtual Kitchen</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://www.w3schools.com/w3css/6/w3.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:300,400,600,700,800">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>

<body>

  <!-- Mobile Menu Toggle Button (Only appears on small screens / w3-hide-large) -->
  <button id="menuToggleBtn" class="w3-hide-large" data-action="menu-open" aria-label="Open Navigation Menu">
    <i class="fa fa-bars" aria-hidden="true"></i>
  </button>

  <!-- Sidebar/menu with Ocean Depth Gauge -->
  <nav class="w3-sidebar w3-collapse depth-sidebar" id="mySidebar" data-depth-zone="surface">
    <button data-action="menu-close" class="w3-button w3-hide-large w3-right w3-large sidebar-close-btn" aria-label="Close menu">&times;</button>

    <div class="depth-ruler" aria-hidden="true">
      <div class="depth-ruler-track">
        <div class="depth-ruler-fill" id="depthRulerFill"></div>
        <div class="depth-ruler-marker" id="depthRulerMarker"></div>
      </div>
      <div class="depth-ruler-ticks">
        <span>0m</span>
        <span>50m</span>
        <span>200m</span>
        <span>1000m</span>
        <span>1200m</span>
      </div>
    </div>

    <div class="sidebar-content-col">
      <div class="sidebar-brand">
        <img src="assets/images/decoration/whale-sidebar.png" alt="" aria-hidden="true">
        <h1>OCEANBITE</h1>
        <p>Campus Virtual Kitchen</p>
      </div>

      <div class="depth-gauge-panel" aria-live="off">
        <div class="depth-gauge-top">
          <span class="depth-gauge-label"><i class="fa fa-tachometer" aria-hidden="true"></i> DEPTH</span>
          <span id="depthZoneLabel" class="depth-zone-badge">Surface Shore</span>
        </div>
        <div class="depth-gauge-readout">
          <span id="depthMetersValue">0</span><small>m</small>
        </div>
        <div class="depth-mini-bar">
          <span id="depthMiniBarFill"></span>
        </div>
      </div>

      <div class="w3-bar-block w3-padding-16">
        <a href="#home" data-action="menu-close" data-depth-section="home" class="w3-bar-item w3-button nav-link is-active-depth">
          <i class="fa fa-home fa-fw w3-margin-right"></i>HOME
        </a>
        <a href="#menu" data-action="menu-close" data-depth-section="menu" class="w3-bar-item w3-button nav-link">
          <i class="fa fa-cutlery fa-fw w3-margin-right"></i>MENU
        </a>
        <a href="#topSellingTitle" data-action="top-selling-nav" data-depth-section="topSelling" class="w3-bar-item w3-button nav-link">
          <img class="sidebar-nav-icon" src="assets/images/decoration/top-selling.png" alt="" aria-hidden="true">TOP-SELLING
        </a>
        <a href="checkout.php" data-action="menu-close" class="w3-bar-item w3-button nav-link">
          <i class="fa fa-credit-card fa-fw w3-margin-right"></i>CHECKOUT
        </a>
        <a href="#contact" data-action="menu-close" data-depth-section="contact" class="w3-bar-item w3-button nav-link">
          <i class="fa fa-phone fa-fw w3-margin-right"></i>CONTACT
        </a>
        <a href="#slotMachine" data-action="slot-nav" data-depth-section="slotMachine" class="w3-bar-item w3-button nav-link sidebar-food-prompt">
          <i class="fa fa-question-circle fa-fw w3-margin-right" aria-hidden="true"></i>DON'T KNOW WHAT TO EAT?
        </a>
        <button id="musicToggleBtn" type="button" data-action="music-toggle" class="w3-bar-item w3-button nav-link">
          <i id="musicToggleIcon" class="fa fa-volume-off fa-fw w3-margin-right" aria-hidden="true"></i><span id="musicToggleLabel">UNMUTE MUSIC</span>
        </button>
      </div>
    </div>
  </nav>

  <!-- Overlay effect when opening sidebar on small screens -->
  <div class="w3-overlay w3-hide-large w3-animate-opacity" data-action="menu-close" style="cursor:pointer; z-index:99;" title="Close side menu" id="myOverlay"></div>

  <!-- Main Content Wrapper -->
  <main class="w3-main">

    <!-- Boxed Content (1600px Max-Width Centered with margins on wide screens) -->
    <div class="boxed-content">
      <div class="boxed-inner">

    <!-- Home Page -->
    <section id="home" class="home-section">
      <div class="home-cta">
        <h1 class="home-brand">OCEANBITE</h1>
        <p class="home-tagline">Pause the Books, Taste the Ocean.</p>
        <a href="#menu" class="start-order-btn">START ORDER</a>
      </div>
      <button type="button" class="home-crab home-crab-original" aria-label="Create another crab">
        <span class="crab-speech-bubble" aria-live="polite">
          <span class="crab-speech-text"></span><span class="crab-speech-cursor" aria-hidden="true">|</span>
        </span>
        <img class="crab-friend-plate" src="assets/images/decoration/my-friend.png" alt="" aria-hidden="true">
        <img class="crab-body" src="assets/images/decoration/crab.png" alt="">
      </button>
    </section>

    <!-- 2. Menu Page Section (Dusk Sunset Theme) -->
    <section id="menu" class="menu-section">
      <div class="section-header">
        <h2 class="section-title">Campus Virtual Menu</h2>
        <p class="section-subtitle">Freshly prepared sea-inspired cuisine, speed-delivered to your dorm entrance.</p>

        <!-- Category Filter -->
        <div class="filter-bar">
          <span class="filter-label"><i class="fa fa-sliders" aria-hidden="true"></i> Filter</span>
          <button type="button" class="filter-btn active" data-category="all">All</button>
          <button type="button" class="filter-btn" data-category="staples">Staples</button>
          <button type="button" class="filter-btn" data-category="drinks-snacks">Drinks & Snacks</button>
        </div>
      </div>

      <?php if ($dbLoadError): ?>
        <p class="w3-panel w3-pale-red w3-border w3-round-large w3-padding" role="alert">
          Unable to load the menu from MySQL right now. Please check your database configuration.
        </p>
      <?php endif; ?>

      <!-- Food Grid (Max 6 per page) -->
      <div id="foodGrid" class="food-grid"></div>

      <!-- Pagination -->
      <div id="pagination" class="pagination-container"></div>
    </section>

    <section class="top-selling-section" aria-labelledby="topSellingTitle">
      <div class="top-selling-content">
        <h2 id="topSellingTitle">Top-selling student meals</h2>
        <p class="top-selling-note">Student favorites at a glance</p>
        <div class="top-selling-list">
          <div class="top-selling-item">
            <h3>Squid Ink Pasta</h3>
            <div class="top-selling-track" role="progressbar" aria-label="Squid Ink Pasta popularity index" aria-valuemin="0" aria-valuemax="100" aria-valuenow="96"><span data-target="96" style="width:0%">0%</span></div>
          </div>
          <div class="top-selling-item">
            <h3>Shrimp Pasta</h3>
            <div class="top-selling-track" role="progressbar" aria-label="Shrimp Pasta popularity index" aria-valuemin="0" aria-valuemax="100" aria-valuenow="88"><span data-target="88" style="width:0%">0%</span></div>
          </div>
          <div class="top-selling-item">
            <h3>Salmon Risotto</h3>
            <div class="top-selling-track" role="progressbar" aria-label="Salmon Risotto popularity index" aria-valuemin="0" aria-valuemax="100" aria-valuenow="82"><span data-target="82" style="width:0%">0%</span></div>
          </div>
          <div class="top-selling-item">
            <h3>Seafood Chowder</h3>
            <div class="top-selling-track" role="progressbar" aria-label="Seafood Chowder popularity index" aria-valuemin="0" aria-valuemax="100" aria-valuenow="74"><span data-target="74" style="width:0%">0%</span></div>
          </div>
        </div>
        <p class="top-selling-disclaimer">Popularity index for featured menu picks.</p>
      </div>
    </section>

    <!-- 3. Deep-Sea Lucky Slot Machine Section -->
    <section id="slotMachine" class="slot-section" aria-labelledby="slotTitle">
      <div class="slot-container">
        <div class="slot-header">
          <span class="slot-depth-tag"><i class="fa fa-compass" aria-hidden="true"></i> 1000m Deep-Sea Lucky Slot</span>
          <h2 id="slotTitle" class="slot-title">Don't Know What to Eat?</h2>
          <p class="slot-subtitle">Pick a category, pull the reel, and we'll drop the winning dish straight into your cart!</p>
        </div>

        <div class="slot-scope-bar" role="group" aria-label="Slot machine category filter">
          <button type="button" class="slot-scope-btn active" data-action="slot-scope" data-slot-category="all">All Meals</button>
          <button type="button" class="slot-scope-btn" data-action="slot-scope" data-slot-category="staples">Staples</button>
          <button type="button" class="slot-scope-btn" data-action="slot-scope" data-slot-category="drinks-snacks">Drinks &amp; Snacks</button>
        </div>

        <div class="slot-machine-shell">
          <div class="slot-pointer slot-pointer-top" aria-hidden="true"></div>
          <div class="slot-pointer slot-pointer-bottom" aria-hidden="true"></div>
          <div class="slot-center-window" aria-hidden="true"></div>

          <div id="slotViewport" class="slot-viewport" role="region" aria-label="Horizontal meal slot reel">
            <div id="slotTrack" class="slot-track"></div>
          </div>
        </div>

        <div class="slot-controls">
          <button id="slotSpinBtn" type="button" class="slot-spin-btn" data-action="slot-spin">
            <i class="fa fa-random" aria-hidden="true"></i> SPIN &amp; ADD TO CART
          </button>
        </div>

        <div id="slotResultBanner" class="slot-result-banner" aria-live="polite">
          <p class="slot-result-idle">Hit <strong>SPIN &amp; ADD TO CART</strong> to let the deep sea choose your next dorm meal.</p>
        </div>
      </div>
    </section>

    <!-- 5. Footer Section -->
    <footer id="contact" class="site-footer">
      <div class="footer-contact">
        <img src="assets/images/decoration/contact.png" alt="Contact Us" class="footer-contact-img">
        <span>0966092556</span>
      </div>
      <div class="footer-credit">
        Powered by <a href="https://www.w3schools.com/w3css/default.asp" target="_blank" rel="noopener noreferrer">w3.css</a>
        <span class="footer-separator" aria-hidden="true">&middot;</span>
        <a href="admin.php" class="footer-admin-link">Admin</a>
      </div>
    </footer>

      </div> <!-- /.boxed-inner -->
    </div> <!-- /.boxed-content -->

  </main>

  <!-- Detail Lightbox Modal -->
  <div id="detailModalOverlay" class="modal-overlay" data-action="modal-overlay">
    <div class="modal-card">
      <button class="modal-close-btn" data-action="modal-close" aria-label="Close details">&times;</button>
      <div class="modal-img-area">
        <img id="modalImage" class="modal-image" src="" alt="">
      </div>
      <div class="modal-body">
        <div class="modal-title-row">
          <h3 id="modalTitle" class="modal-title">Item Title</h3>
          <span id="modalPrice" class="modal-price">NT$0</span>
        </div>
        <span id="modalCategory" class="modal-category-badge">Category</span>
        <p id="modalDesc" class="modal-desc">Detailed food description goes here.</p>

        <div class="modal-actions-row">
          <div class="qty-control">
            <button type="button" class="qty-btn" data-action="modal-qty" data-delta="-1">&minus;</button>
            <span id="modalQtyDisplay" class="qty-display">1</span>
            <button type="button" class="qty-btn" data-action="modal-qty" data-delta="1">&plus;</button>
          </div>
          <button type="button" class="modal-add-btn" data-action="modal-add">
            <i class="fa fa-cart-plus"></i> Add to Cart
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Floating Cart Button -->
  <div id="floatingCartBtn" class="floating-cart-btn" data-action="cart-toggle">
    <div class="cart-icon-wrapper">
      <i class="fa fa-shopping-cart" style="font-size:1.35rem;"></i>
      <span id="cartCountBadge" class="cart-count-badge">0</span>
    </div>
    <span id="cartBtnTotal" class="cart-btn-total">NT$0</span>
  </div>

  <audio id="backgroundMusic" autoplay loop preload="auto" muted>
    <source src="assets/music/Oceans%20(Where%20Feet%20May%20Fail).mp3" type="audio/mpeg">
  </audio>

  <!-- Cart Slide-in Drawer -->
  <div id="cartDrawerOverlay" class="cart-drawer-overlay" data-action="cart-toggle"></div>
  <aside id="cartDrawer" class="cart-drawer">
    <div class="cart-drawer-header">
      <h3 class="cart-drawer-title"><i class="fa fa-shopping-basket"></i> Your Cart</h3>
      <button class="cart-close-btn" data-action="cart-toggle" aria-label="Close cart">&times;</button>
    </div>
    <div id="cartItemsList" class="cart-items-list">
      <!-- Items dynamically populated -->
    </div>
    <div class="cart-drawer-footer">
      <div class="cart-subtotal-row">
        <span>Total:</span>
        <span id="cartDrawerSubtotal">NT$0</span>
      </div>
      <button class="checkout-btn" data-action="cart-checkout">
        Proceed to Checkout <i class="fa fa-arrow-right"></i>
      </button>
    </div>
  </aside>

  <div id="cartToast" class="cart-toast" role="status" aria-live="polite" aria-atomic="true">
    <span class="cart-toast-icon"><i class="fa fa-check" aria-hidden="true"></i></span>
    <span class="cart-toast-copy">
      <strong>Added to your order</strong>
      <span id="cartToastItem"></span>
    </span>
    <span class="cart-toast-progress" aria-hidden="true"></span>
  </div>

  <script>
    window.OCEANBITE_MENU_ITEMS = <?= json_encode($menuItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="assets/js/script.js?v=<?= filemtime(__DIR__ . '/assets/js/script.js') ?>"></script>

</body>
</html>
