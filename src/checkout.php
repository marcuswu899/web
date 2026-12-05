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
  <title>Express Checkout — OceanBite Virtual Kitchen</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://www.w3schools.com/w3css/6/w3.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:300,400,600,700,800">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>

<body class="checkout-page-body">

  <header class="checkout-topbar">
    <div class="checkout-topbar-inner">
      <a href="index.php#menu" class="checkout-back-link">
        <i data-lucide="arrow-left" aria-hidden="true"></i> Back to Menu
      </a>
      <a href="index.php#home" class="checkout-brand-link">
        <img src="assets/images/decoration/whale-sidebar.png" alt="" aria-hidden="true">
        <span>OCEANBITE</span>
      </a>
      <span class="checkout-topbar-badge">
        <i data-lucide="shopping-bag" aria-hidden="true"></i>
        <span id="checkoutTopbarCount">0 items</span>
      </span>
    </div>
  </header>

  <main class="checkout-page-main">
    <section id="checkout" class="checkout-section checkout-standalone">
      <div class="checkout-container">
        <div class="checkout-header" id="checkoutHeader">
          <h1 class="checkout-title">Express Checkout</h1>
          <p class="checkout-subtitle">Zero delivery fee on campus. Hot &amp; fresh delivered straight to your dorm building.</p>
        </div>

        <?php if ($dbLoadError): ?>
          <p class="w3-panel w3-pale-red w3-border w3-round-large w3-padding" role="alert">
            Unable to load menu pricing from MySQL right now. Please check your database configuration.
          </p>
        <?php endif; ?>

        <div class="checkout-sea-life" aria-hidden="true">
          <img src="assets/images/decoration/checkout-octopus.svg" alt="" />
        </div>

        <div class="checkout-grid">
          <!-- Order Summary Card -->
          <div class="summary-card">
            <h3><i data-lucide="receipt-text" class="w3-margin-right" aria-hidden="true"></i>Order Summary</h3>
            <div id="checkoutSummaryList" class="summary-items">
              <!-- Dynamically populated from localStorage + MySQL catalog -->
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
            <h3><i data-lucide="truck" class="checkout-details-icon w3-margin-right" aria-hidden="true"></i>Delivery &amp; Payment Details</h3>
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
                    <i data-lucide="banknote" aria-hidden="true"></i>
                    <span>Cash on Delivery</span>
                  </label>
                  <label class="payment-label" data-action="select-payment">
                    <input type="radio" name="paymentMethod" value="Credit Card">
                    <i data-lucide="credit-card" aria-hidden="true"></i>
                    <span>Credit Card</span>
                  </label>
                  <label class="payment-label" data-action="select-payment">
                    <input type="radio" name="paymentMethod" value="Mobile Payment">
                    <i data-lucide="smartphone" aria-hidden="true"></i>
                    <span>Mobile Payment</span>
                  </label>
                </div>
              </div>

              <div class="form-group">
                <label for="orderNotes">Special Instructions (Optional)</label>
                <textarea id="orderNotes" rows="2" placeholder="e.g. Leave at dorm front desk, call upon arrival"></textarea>
              </div>

              <button type="submit" class="place-order-btn">
                <i data-lucide="send" aria-hidden="true"></i> Place Order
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
  </main>

  <!-- Order Success Animated Modal -->
  <div id="orderSuccessOverlay" class="modal-overlay">
    <div class="success-modal-card">
      <div class="success-icon-wrap">
        <i data-lucide="check" aria-hidden="true"></i>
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

  <script>
    window.OCEANBITE_MENU_ITEMS = <?= json_encode($menuItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="assets/js/checkout.js?v=<?= filemtime(__DIR__ . '/assets/js/checkout.js') ?>"></script>

</body>
</html>
