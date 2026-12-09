<?php

declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/meals_repository.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function popFlash(): ?array
{
    if (!isset($_SESSION['admin_flash'])) {
        return null;
    }
    $flash = $_SESSION['admin_flash'];
    unset($_SESSION['admin_flash']);
    return $flash;
}

function redirectAdmin(?int $editId = null): never
{
    $location = 'admin.php';
    if ($editId !== null && $editId > 0) {
        $location .= '?edit=' . $editId;
    }
    header('Location: ' . $location);
    exit;
}

/**
 * Validate meal form input and return [errors, sanitizedData].
 */
function validateMealInput(array $post, array $availableImages): array
{
    $errors = [];

    $name = trim((string) ($post['name'] ?? ''));
    $category = (string) ($post['category'] ?? '');
    $priceRaw = trim((string) ($post['price'] ?? ''));
    $description = trim((string) ($post['description'] ?? ''));
    $imagePath = trim((string) ($post['image_path'] ?? DEFAULT_MEAL_IMAGE));

    if ($name === '' || mb_strlen($name) > 120) {
        $errors[] = 'Meal name is required and must be 120 characters or fewer.';
    }

    if (!array_key_exists($category, MEAL_CATEGORIES)) {
        $errors[] = 'Please choose a valid category.';
    }

    if ($priceRaw === '' || !ctype_digit($priceRaw) || (int) $priceRaw <= 0 || (int) $priceRaw > 100000) {
        $errors[] = 'Price must be a positive whole number (NT$).';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    if (!in_array($imagePath, $availableImages, true)) {
        $imagePath = DEFAULT_MEAL_IMAGE;
    }

    return [
        $errors,
        [
            'name' => $name,
            'category' => $category,
            'price' => (int) $priceRaw,
            'description' => $description,
            'image_path' => $imagePath,
        ],
    ];
}

/**
 * Handle an optional uploaded image file and return its relative path under assets/images/meals/.
 */
function handleOptionalImageUpload(array $file, string $mealName, array &$errors): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode !== UPLOAD_ERR_OK) {
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = sprintf(
                'Uploaded image is too large for server limit (max %s).',
                ini_get('upload_max_filesize') ?: '2M'
            );
        } elseif ($errorCode === UPLOAD_ERR_PARTIAL) {
            $errors[] = 'Image upload was interrupted. Please try again.';
        } else {
            $errors[] = sprintf('Image upload failed (error code %d). Please try again.', $errorCode);
        }
        return null;
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $errors[] = 'Uploaded image must be 2 MB or smaller.';
        return null;
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($mimeToExt[$mime])) {
        $errors[] = 'Uploaded image must be a JPG, PNG, or WebP file.';
        return null;
    }

    $safeStem = preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim($mealName)) ?? '';
    $safeStem = trim($safeStem, '-') ?: 'meal';
    $filename = sprintf('%s-%s.%s', substr($safeStem, 0, 50), date('YmdHis'), $mimeToExt[$mime]);
    $targetDir = __DIR__ . '/assets/images/meals';

    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
        $errors[] = 'Unable to prepare assets/images/meals directory for upload.';
        return null;
    }

    if (!move_uploaded_file($tmpPath, $targetDir . '/' . $filename)) {
        $errors[] = 'Unable to save uploaded image file.';
        return null;
    }

    return 'assets/images/meals/' . $filename;
}

$pdo = null;
$dbError = null;
try {
    $pdo = getDbConnection();
} catch (Throwable $e) {
    $dbError = 'Cannot connect to MySQL database. Check config/database.php and make sure MySQL is running.';
}

$availableImages = listAvailableMealImages(__DIR__);
$csrfToken = getCsrfToken();
$formErrors = [];
$openModalOnLoad = false;
$modalMode = 'create';
$editingMealId = 0;
$formValues = [
    'name' => '',
    'category' => 'staples',
    'price' => '',
    'description' => '',
    'image_path' => DEFAULT_MEAL_IMAGE,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        setFlash('error', 'Uploaded payload is too large for server limit (max ' . (ini_get('post_max_size') ?: '8M') . ').');
        redirectAdmin();
    }

    $action = (string) ($_POST['action'] ?? '');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Invalid security token. Please refresh and try again.');
        redirectAdmin();
    }

    if ($action === 'login') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch();

        if ($admin && hash_equals((string) $admin['password'], $password)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = (string) $admin['username'];
            setFlash('success', 'Signed in as ' . $admin['username'] . '.');
            redirectAdmin();
        }

        $formErrors[] = 'Invalid username or password.';
    } elseif ($action === 'logout') {
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_username']);
        session_regenerate_id(true);
        setFlash('success', 'You have signed out.');
        redirectAdmin();
    } elseif (!empty($_SESSION['admin_logged_in'])) {
        if ($action === 'create_meal' || $action === 'update_meal') {
            $editId = $action === 'update_meal' ? (int) ($_POST['meal_id'] ?? 0) : null;
            [$formErrors, $data] = validateMealInput($_POST, $availableImages);
            $uploadedPath = isset($_FILES['image_file'])
                ? handleOptionalImageUpload($_FILES['image_file'], $data['name'], $formErrors)
                : null;

            if ($uploadedPath !== null) {
                $data['image_path'] = $uploadedPath;
            }

            if (empty($formErrors)) {
                if ($action === 'create_meal') {
                    createMeal($pdo, $data);
                    setFlash('success', sprintf('Added "%s" to the menu.', $data['name']));
                    redirectAdmin();
                }

                if ($editId !== null && $editId > 0 && findMealById($pdo, $editId)) {
                    updateMeal($pdo, $editId, $data);
                    setFlash('success', sprintf('Updated "%s".', $data['name']));
                    redirectAdmin();
                }

                $formErrors[] = 'Target meal record was not found.';
            }

            // Re-open modal with submitted values when validation fails
            $openModalOnLoad = true;
            $modalMode = $action === 'update_meal' ? 'edit' : 'create';
            $editingMealId = (int) ($editId ?? 0);
            $formValues = [
                'name' => $data['name'],
                'category' => $data['category'],
                'price' => (string) ($_POST['price'] ?? ''),
                'description' => $data['description'],
                'image_path' => $data['image_path'],
            ];
        } elseif ($action === 'delete_meal') {
            $mealId = (int) ($_POST['meal_id'] ?? 0);
            $existing = $mealId > 0 ? findMealById($pdo, $mealId) : null;
            if ($existing) {
                deleteMeal($pdo, $mealId);
                setFlash('success', sprintf('Removed "%s" from the menu.', $existing['name']));
            } else {
                setFlash('error', 'Meal not found or already deleted.');
            }
            redirectAdmin();
        }
    }
}

$isLoggedIn = !empty($_SESSION['admin_logged_in']);
$flash = popFlash();
$meals = [];

if ($isLoggedIn && $pdo instanceof PDO) {
    $meals = fetchAllMeals($pdo);
    if (!$openModalOnLoad && isset($_GET['edit'])) {
        $editParam = (int) $_GET['edit'];
        $editingMeal = $editParam > 0 ? findMealById($pdo, $editParam) : null;
        if ($editingMeal) {
            $openModalOnLoad = true;
            $modalMode = 'edit';
            $editingMealId = (int) $editingMeal['id'];
            $formValues = [
                'name' => (string) $editingMeal['name'],
                'category' => (string) $editingMeal['category'],
                'price' => (string) $editingMeal['price'],
                'description' => (string) $editingMeal['description'],
                'image_path' => (string) $editingMeal['image_path'],
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>OceanBite Admin — Menu Manager</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Raleway:400,600,700,800">
  <link rel="stylesheet" href="assets/css/admin.css?v=<?= filemtime(__DIR__ . '/assets/css/admin.css') ?>">
</head>
<body>

  <header class="admin-header">
    <div class="admin-header-inner">
      <div class="admin-brand">
        <img src="assets/images/decoration/whale-sidebar.png" alt="">
        <div>
          <h1>OCEANBITE ADMIN</h1>
          <span>Menu Management Console</span>
        </div>
      </div>

      <div class="admin-header-actions">
        <a href="index.php" class="btn btn-outline-light">
          <i data-lucide="utensils" aria-hidden="true"></i> Storefront
        </a>
        <?php if ($isLoggedIn): ?>
          <span class="admin-user-pill">
            <i data-lucide="circle-user" aria-hidden="true"></i>
            <?= e((string) ($_SESSION['admin_username'] ?? 'admin')) ?>
          </span>
          <form method="post" action="admin.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn btn-danger btn-sm">
              <i data-lucide="log-out" aria-hidden="true"></i> Logout
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php if ($dbError !== null): ?>
    <main class="admin-container">
      <div class="alert alert-error"><?= e($dbError) ?></div>
    </main>
  <?php elseif (!$isLoggedIn): ?>
    <main class="login-wrapper">
      <section class="card">
        <h2 class="card-title">
          <span><i data-lucide="lock" aria-hidden="true"></i> Administrator Login</span>
        </h2>

        <?php if ($flash): ?>
          <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e((string) $flash['message']) ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($formErrors)): ?>
          <div class="alert alert-error">
            <?= e(implode(' ', $formErrors)) ?>
          </div>
        <?php endif; ?>

        <form method="post" action="admin.php">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="action" value="login">

          <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus autocomplete="username" placeholder="admin">
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="admin">
          </div>

          <div class="form-actions" style="border-top: 0; padding-top: 0;">
            <button type="submit" class="btn btn-primary" style="width: 100%;">
              <i data-lucide="log-in" aria-hidden="true"></i> Sign In
            </button>
          </div>
        </form>
      </section>
    </main>
  <?php else: ?>
    <main class="admin-container">
      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
          <?= e((string) $flash['message']) ?>
        </div>
      <?php endif; ?>

      <div class="admin-toolbar">
        <h2 class="admin-toolbar-title">
          <i data-lucide="layout-grid" aria-hidden="true"></i>
          Menu Items
          <span class="admin-toolbar-count"><?= count($meals) ?></span>
        </h2>
        <button type="button" id="openCreateMealBtn" class="btn btn-success">
          <i data-lucide="plus-circle" aria-hidden="true"></i> Add New Meal
        </button>
      </div>

      <section class="admin-meals-grid" aria-label="Menu items grid">
        <?php if (empty($meals)): ?>
          <div class="admin-empty-state">
            No meals found in database. Click <strong>Add New Meal</strong> to create your first dish.
          </div>
        <?php else: ?>
          <?php foreach ($meals as $meal): ?>
            <article class="admin-meal-card">
              <div class="admin-meal-thumb-wrap" data-open-edit="<?= (int) $meal['id'] ?>" title="Click to edit">
                <img class="admin-meal-thumb" src="<?= e((string) $meal['image_path']) ?>" alt="<?= e((string) $meal['name']) ?>" loading="lazy" decoding="async">
              </div>
              <div class="admin-meal-card-body">
                <h3 class="admin-meal-title"><?= e((string) $meal['name']) ?></h3>
                <div class="admin-meal-actions">
                  <button type="button" class="btn btn-primary btn-sm btn-edit-meal" data-open-edit="<?= (int) $meal['id'] ?>">
                    <i data-lucide="pencil" aria-hidden="true"></i> Edit
                  </button>
                  <form method="post" action="admin.php" class="inline-form"
                        onsubmit="return confirm('Delete <?= e((string) $meal['name']) ?>?');">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete_meal">
                    <input type="hidden" name="meal_id" value="<?= (int) $meal['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete" aria-label="Delete <?= e((string) $meal['name']) ?>">
                      <i data-lucide="trash-2" aria-hidden="true"></i>
                    </button>
                  </form>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </main>

    <!-- Overlay Add / Edit Meal Modal -->
    <div id="mealEditorOverlay" class="admin-modal-overlay<?= $openModalOnLoad ? ' open' : '' ?>" aria-hidden="<?= $openModalOnLoad ? 'false' : 'true' ?>">
      <section class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="mealModalHeading">
        <div class="admin-modal-header">
          <h2 id="mealModalHeading" class="admin-modal-title">
            <i data-lucide="<?= $modalMode === 'edit' ? 'pencil' : 'plus-circle' ?>" aria-hidden="true"></i>
            <span id="mealModalTitleText"><?= $modalMode === 'edit' ? 'Edit Meal #' . $editingMealId : 'Add New Meal' ?></span>
          </h2>
          <button type="button" class="admin-modal-close" data-close-modal aria-label="Close editor">&times;</button>
        </div>

        <?php if (!empty($formErrors)): ?>
          <div class="alert alert-error" id="modalServerErrors">
            <?php foreach ($formErrors as $error): ?>
              <div><?= e($error) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form id="mealEditorForm" method="post" action="admin.php" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" id="mealFormAction" name="action" value="<?= $modalMode === 'edit' ? 'update_meal' : 'create_meal' ?>">
          <input type="hidden" id="mealFormId" name="meal_id" value="<?= $editingMealId > 0 ? $editingMealId : '' ?>">

          <div class="form-group">
            <label for="mealName">Meal Name</label>
            <input type="text" id="mealName" name="name" maxlength="120" required
                   value="<?= e($formValues['name']) ?>" placeholder="e.g. Squid Ink Risotto">
          </div>

          <div class="modal-form-grid">
            <div class="form-group">
              <label for="mealCategory">Category</label>
              <select id="mealCategory" name="category" required>
                <?php foreach (MEAL_CATEGORIES as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $formValues['category'] === $key ? 'selected' : '' ?>>
                    <?= e($label) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="mealPrice">Price (NT$)</label>
              <input type="number" id="mealPrice" name="price" min="1" max="100000" step="1" required
                     value="<?= e($formValues['price']) ?>" placeholder="e.g. 175">
            </div>
          </div>

          <div class="form-group">
            <label for="mealDescription">Description</label>
            <textarea id="mealDescription" name="description" rows="4" required
                      placeholder="English description displayed in the menu detail modal"><?= e($formValues['description']) ?></textarea>
          </div>

          <div class="form-group">
            <label for="mealImageSelect">Existing Meal Image</label>
            <select id="mealImageSelect" name="image_path">
              <?php foreach ($availableImages as $imgPath): ?>
                <option value="<?= e($imgPath) ?>" <?= $formValues['image_path'] === $imgPath ? 'selected' : '' ?>>
                  <?= e(basename($imgPath)) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <div class="image-preview-box">
              <img id="mealImagePreview" src="<?= e($formValues['image_path']) ?>" alt="Preview">
              <span id="mealImagePathLabel" class="image-preview-path"><?= e($formValues['image_path']) ?></span>
            </div>
          </div>

          <div class="form-group">
            <label for="mealImageFile">Or Upload New Image (Optional)</label>
            <input type="file" id="mealImageFile" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <span class="form-hint">Allowed formats: JPG, PNG, or WebP. <strong>Maximum file size: 2 MB.</strong> Leave empty to use the selected image above.</span>
            <span id="mealImageSizeWarning" class="form-error-hint" role="alert" hidden></span>
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
            <button type="submit" id="mealSubmitBtn" class="btn btn-success">
              <i data-lucide="save" aria-hidden="true"></i>
              <span id="mealSubmitLabel"><?= $modalMode === 'edit' ? 'Save Changes' : 'Add Meal' ?></span>
            </button>
          </div>
        </form>
      </section>
    </div>

    <script>
      const ADMIN_MEALS = <?= json_encode($meals, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const DEFAULT_IMAGE = <?= json_encode(DEFAULT_MEAL_IMAGE, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;

      const overlayEl = document.getElementById("mealEditorOverlay");
      const titleTextEl = document.getElementById("mealModalTitleText");
      const actionInput = document.getElementById("mealFormAction");
      const idInput = document.getElementById("mealFormId");
      const nameInput = document.getElementById("mealName");
      const categoryInput = document.getElementById("mealCategory");
      const priceInput = document.getElementById("mealPrice");
      const descInput = document.getElementById("mealDescription");
      const selectEl = document.getElementById("mealImageSelect");
      const fileEl = document.getElementById("mealImageFile");
      const previewEl = document.getElementById("mealImagePreview");
      const pathLabelEl = document.getElementById("mealImagePathLabel");
      const sizeWarningEl = document.getElementById("mealImageSizeWarning");
      const submitBtn = document.getElementById("mealSubmitBtn");
      const submitLabelEl = document.getElementById("mealSubmitLabel");

      const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;

      function resetFileInputState() {
        if (fileEl) fileEl.value = "";
        if (sizeWarningEl) {
          sizeWarningEl.hidden = true;
          sizeWarningEl.textContent = "";
        }
        if (submitBtn) submitBtn.disabled = false;
      }

      function setPreviewPath(path) {
        const safePath = path || DEFAULT_IMAGE;
        if (selectEl) {
          const hasOption = Array.from(selectEl.options).some(opt => opt.value === safePath);
          selectEl.value = hasOption ? safePath : DEFAULT_IMAGE;
        }
        const activeVal = selectEl ? selectEl.value : safePath;
        if (previewEl) previewEl.src = activeVal;
        if (pathLabelEl) pathLabelEl.textContent = activeVal;
      }

      function openMealModal(meal = null) {
        const serverErr = document.getElementById("modalServerErrors");
        if (serverErr) serverErr.remove();
        resetFileInputState();

        if (meal) {
          titleTextEl.textContent = `Edit Meal #${meal.id}`;
          actionInput.value = "update_meal";
          idInput.value = String(meal.id);
          nameInput.value = meal.name || "";
          categoryInput.value = meal.category || "staples";
          priceInput.value = String(meal.price ?? "");
          descInput.value = meal.description || "";
          setPreviewPath(meal.image_path || DEFAULT_IMAGE);
          submitLabelEl.textContent = "Save Changes";
        } else {
          titleTextEl.textContent = "Add New Meal";
          actionInput.value = "create_meal";
          idInput.value = "";
          nameInput.value = "";
          categoryInput.value = "staples";
          priceInput.value = "";
          descInput.value = "";
          setPreviewPath(DEFAULT_IMAGE);
          submitLabelEl.textContent = "Add Meal";
        }

        overlayEl.classList.add("open");
        overlayEl.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";
        nameInput.focus();
      }

      function closeMealModal() {
        overlayEl.classList.remove("open");
        overlayEl.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
        if (window.location.search.includes("edit=")) {
          window.history.replaceState({}, "", "admin.php");
        }
      }

      let mealModalBackdropDown = false;

      overlayEl?.addEventListener("pointerdown", event => {
        mealModalBackdropDown = event.target === overlayEl;
      });

      document.getElementById("openCreateMealBtn")?.addEventListener("click", () => openMealModal(null));

      document.addEventListener("click", event => {
        const editTrigger = event.target.closest("[data-open-edit]");
        if (editTrigger) {
          const mealId = Number(editTrigger.dataset.openEdit);
          const meal = ADMIN_MEALS.find(item => Number(item.id) === mealId);
          if (meal) openMealModal(meal);
          return;
        }

        if (event.target.closest("[data-close-modal]")) {
          mealModalBackdropDown = false;
          closeMealModal();
          return;
        }

        if (event.target === overlayEl && mealModalBackdropDown) {
          mealModalBackdropDown = false;
          closeMealModal();
          return;
        }

        mealModalBackdropDown = false;
      });

      document.addEventListener("keydown", event => {
        if (event.key === "Escape" && overlayEl.classList.contains("open")) {
          closeMealModal();
        }
      });

      if (selectEl && previewEl && pathLabelEl) {
        selectEl.addEventListener("change", () => {
          previewEl.src = selectEl.value;
          pathLabelEl.textContent = selectEl.value;
        });
      }

      if (fileEl && previewEl && pathLabelEl) {
        fileEl.addEventListener("change", () => {
          const file = fileEl.files && fileEl.files[0];
          if (!file) {
            resetFileInputState();
            setPreviewPath(selectEl ? selectEl.value : DEFAULT_IMAGE);
            return;
          }

          if (file.size > MAX_UPLOAD_BYTES) {
            const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            if (sizeWarningEl) {
              sizeWarningEl.textContent = `Selected file is ${sizeMb} MB, which exceeds the 2 MB upload limit. Please choose a smaller image.`;
              sizeWarningEl.hidden = false;
            }
            if (submitBtn) submitBtn.disabled = true;
            setPreviewPath(selectEl ? selectEl.value : DEFAULT_IMAGE);
            return;
          }

          if (sizeWarningEl) {
            sizeWarningEl.hidden = true;
            sizeWarningEl.textContent = "";
          }
          if (submitBtn) submitBtn.disabled = false;
          previewEl.src = URL.createObjectURL(file);
          pathLabelEl.textContent = "New upload: " + file.name;
        });
      }
    </script>
  <?php endif; ?>

  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  </script>
</body>
</html>
