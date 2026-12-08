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

  <!-- Sidebar/menu (Reference example.html: w3-sidebar w3-collapse w3-white w3-animate-left) -->
  <nav class="w3-sidebar w3-collapse w3-white" id="mySidebar">
    <button data-action="menu-close" class="w3-button w3-hide-large w3-right w3-large sidebar-close-btn" aria-label="Close menu">&times;</button>
    <div class="sidebar-brand">
      <img src="assets/images/decoration/whale-sidebar.png" alt="" aria-hidden="true">
      <h1>OCEANBITE</h1>
      <p>Campus Virtual Kitchen</p>
    </div>
    <div class="w3-bar-block w3-padding-16">
      <a href="#home" data-action="menu-close" class="w3-bar-item w3-button nav-link">
        <i class="fa fa-home fa-fw w3-margin-right"></i>HOME
      </a>
      <a href="#menu" data-action="menu-close" class="w3-bar-item w3-button nav-link">
        <i class="fa fa-cutlery fa-fw w3-margin-right"></i>MENU
      </a>
      <a href="#topSellingTitle" data-action="top-selling-nav" class="w3-bar-item w3-button nav-link">
        <img class="sidebar-nav-icon" src="assets/images/decoration/top-selling.png" alt="" aria-hidden="true">TOP-SELLING
      </a>
      <a href="#checkoutHeader" data-action="menu-close" class="w3-bar-item w3-button nav-link">
        <i class="fa fa-credit-card fa-fw w3-margin-right"></i>CHECKOUT
      </a>
      <a href="#contact" data-action="menu-close" class="w3-bar-item w3-button nav-link">
        <i class="fa fa-phone fa-fw w3-margin-right"></i>CONTACT
      </a>
      <a href="#menu" data-action="wheel-open" class="w3-bar-item w3-button nav-link sidebar-food-prompt">
        <i class="fa fa-question-circle fa-fw w3-margin-right" aria-hidden="true"></i>DON'T KNOW WHAT TO EAT?
      </a>
      <button id="musicToggleBtn" type="button" data-action="music-toggle" class="w3-bar-item w3-button nav-link">
        <i id="musicToggleIcon" class="fa fa-volume-off fa-fw w3-margin-right" aria-hidden="true"></i><span id="musicToggleLabel">UNMUTE MUSIC</span>
      </button>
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
          <span class="filter-label">Filter:</span>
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

    <!-- 3. Checkout Page Section (Evening Tone Transition) -->
    <section id="checkout" class="checkout-section">
      <div class="checkout-container">
        <div class="checkout-header" id="checkoutHeader">
          <h2 class="checkout-title">Express Checkout</h2>
          <p class="checkout-subtitle">Zero delivery fee on campus. Hot & fresh delivered straight to your dorm building.</p>
        </div>

        <div class="checkout-sea-life" aria-hidden="true">
          <img src="assets/images/decoration/checkout-octopus.svg" alt="" />
        </div>

        <div class="checkout-grid">
          <!-- Order Summary Card -->
          <div class="summary-card">
            <h3><i class="fa fa-book w3-margin-right"></i>Order Summary</h3>
            <div id="checkoutSummaryList" class="summary-items">
              <!-- Dynamically populated -->
            </div>
            <div class="summary-totals">
              <div class="summary-line">
                <span>Subtotal</span>
                <span id="checkoutSubtotal">NT$0</span>
              </div>
              <div class="summary-line">
                <span>Campus Speed Delivery</span>
                <span class="w3-text-green" style="font-weight:700;">FREE</span>
              </div>
              <div class="summary-line grand-total">
                <span>Grand Total</span>
                <span id="checkoutGrandTotal">NT$0</span>
              </div>
            </div>
          </div>

          <!-- Checkout Details Form Card -->
          <div class="checkout-form-card">
            <h3><i class="fa fa-truck checkout-details-icon w3-margin-right" aria-hidden="true"></i>Delivery & Payment Details</h3>
            <form id="checkoutForm">
              <div class="form-group">
                <label for="studentName">Student Full Name</label>
                <input type="text" id="studentName" required placeholder="e.g. Alex Wu">
              </div>

              <div class="form-group">
                <label for="studentPhone">Contact Phone Number</label>
                <input type="tel" id="studentPhone" required placeholder="e.g. 0912-345-678">
              </div>

              <!-- College Dorm Delivery Details -->
              <div class="form-row">
                <div class="form-group">
                  <label for="dormBuilding">Dormitory / Campus Building</label>
                  <select id="dormBuilding" required>
                    <option value="" disabled selected>Select your campus dorm</option>
                    <optgroup label="Wuling Village">
                      <option value="Wuling Village 1">Wuling Village 1</option>
                      <option value="Wuling Village 2">Wuling Village 2</option>
                      <option value="Wuling Village 3">Wuling Village 3</option>
                      <option value="Wuling Village 4">Wuling Village 4</option>
                    </optgroup>
                    <optgroup label="Tsui-heng Dormitory Building">
                      <option value="Tsui-heng Dormitory Building A">Tsui-heng Dormitory Building A</option>
                      <option value="Tsui-heng Dormitory Building B">Tsui-heng Dormitory Building B</option>
                      <option value="Tsui-heng Dormitory Building C">Tsui-heng Dormitory Building C</option>
                      <option value="Tsui-heng Dormitory Building D">Tsui-heng Dormitory Building D</option>
                      <option value="Tsui-heng Dormitory Building E">Tsui-heng Dormitory Building E</option>
                      <option value="Tsui-heng Dormitory Building F">Tsui-heng Dormitory Building F</option>
                      <option value="Tsui-heng Dormitory Building G">Tsui-heng Dormitory Building G</option>
                      <option value="Tsui-heng Dormitory Building H">Tsui-heng Dormitory Building H</option>
                      <option value="Tsui-heng Dormitory Building I">Tsui-heng Dormitory Building I</option>
                      <option value="Tsui-heng Dormitory Building J">Tsui-heng Dormitory Building J</option>
                      <option value="Tsui-heng Dormitory Building K">Tsui-heng Dormitory Building K</option>
                      <option value="Tsui-heng Dormitory Building L">Tsui-heng Dormitory Building L</option>
                    </optgroup>
                  </select>
                </div>
                <div class="form-group">
                  <label for="roomNumber">Room / Unit #</label>
                  <input type="text" id="roomNumber" required placeholder="e.g. Room 402">
                </div>
              </div>

              <!-- Payment Method Selection -->
              <div class="form-group">
                <label>Payment Method</label>
                <div class="payment-options">
                  <label class="payment-label selected" data-action="select-payment">
                    <input type="radio" name="paymentMethod" value="Cash on Delivery" checked>
                    <i class="fa fa-money"></i>
                    <span>Cash on Delivery</span>
                  </label>
                  <label class="payment-label" data-action="select-payment">
                    <input type="radio" name="paymentMethod" value="Credit Card">
                    <i class="fa fa-credit-card"></i>
                    <span>Credit Card</span>
                  </label>
                  <label class="payment-label" data-action="select-payment">
                    <input type="radio" name="paymentMethod" value="Mobile Payment">
                    <i class="fa fa-mobile"></i>
                    <span>Mobile Payment</span>
                  </label>
                </div>
              </div>

              <div class="form-group">
                <label for="orderNotes">Special Instructions (Optional)</label>
                <textarea id="orderNotes" rows="2" placeholder="e.g. Leave at dorm front desk, call upon arrival"></textarea>
              </div>

              <button type="submit" class="place-order-btn">
                <i class="fa fa-paper-plane"></i> Place Order
              </button>
            </form>
          </div>
          <button type="button" class="delivery-submarine" aria-label="Boost submarine">
            <span class="submarine-wake" aria-hidden="true"></span>
            <img src="assets/images/decoration/checkout-submarine.png" alt="">
          </button>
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

  <!-- Order Success Animated Modal -->
  <div id="orderSuccessOverlay" class="modal-overlay">
    <div class="success-modal-card">
      <div class="success-icon-wrap">
        <i class="fa fa-check"></i>
      </div>
      <h2>Order Placed Successfully!</h2>
      <p class="w3-text-grey">OceanBite is firing up the kitchen now.</p>
      
      <div class="success-details" id="successOrderDetails">
        <!-- Order info dynamically populated -->
      </div>

      <button class="success-close-btn" data-action="success-close">
        Back to Menu
      </button>
    </div>
  </div>

  <!-- Food picker wheel -->
  <div id="foodWheelOverlay" class="modal-overlay wheel-overlay" data-action="wheel-overlay" aria-hidden="true">
    <div id="wheelWaterSplash" class="wheel-water-splash" aria-hidden="true"></div>
    <section class="wheel-modal" role="dialog" aria-modal="true" aria-labelledby="wheelTitle">
      <button class="modal-close-btn" data-action="wheel-close" aria-label="Close food wheel">&times;</button>
      <h2 id="wheelTitle">What should you eat?</h2>
      <p>Spin the wheel and let fate choose.</p>
      <div class="wheel-pointer" aria-hidden="true"></div>
      <div class="wheel-frame">
        <svg id="foodWheel" viewBox="0 0 500 500" role="img" aria-label="Wheel with all menu items"></svg>
      </div>
      <button id="spinWheelBtn" type="button" class="spin-wheel-btn" data-action="wheel-spin">SPIN</button>
      <p id="wheelResult" class="wheel-result" aria-live="polite"></p>
    </section>
  </div>

  <div id="volleyballCursor" class="volleyball-cursor" aria-hidden="true">
    <img src="assets/images/decoration/fish-cursor.png" alt="" draggable="false" />
  </div>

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
