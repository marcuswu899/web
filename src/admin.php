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
    $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        $errors[] = sprintf(
            'Uploaded image exceeds the server size limit (%s).',
            ini_get('upload_max_filesize') ?: '10M'
        );
        return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = sprintf('Image upload failed (error code %d). Please try again.', (int) $uploadError);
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
$formValues = [
    'name' => '',
    'category' => 'staples',
    'price' => '',
    'description' => '',
    'image_path' => DEFAULT_MEAL_IMAGE,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        setFlash(
            'error',
            sprintf('Uploaded file is too large (exceeds server post_max_size of %s).', ini_get('post_max_size') ?: '12M')
        );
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
            } else {
                $formValues = [
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'price' => (string) ($_POST['price'] ?? ''),
                    'description' => $data['description'],
                    'image_path' => $data['image_path'],
                ];
            }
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
$editingMeal = null;

if ($isLoggedIn && $pdo instanceof PDO) {
    $meals = fetchAllMeals($pdo);
    $editParam = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['meal_id']) && ($_POST['action'] ?? '') === 'update_meal') {
        $editParam = (int) $_POST['meal_id'];
    }
    if ($editParam > 0) {
        $editingMeal = findMealById($pdo, $editParam);
        if ($editingMeal && $_SERVER['REQUEST_METHOD'] !== 'POST') {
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

          <div class="form-actions">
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

      <?php if (!empty($formErrors)): ?>
        <div class="alert alert-error">
          <?php foreach ($formErrors as $error): ?>
            <div><?= e($error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="admin-grid">
        <section class="card">
          <h2 class="card-title">
            <span>
              <i data-lucide="<?= $editingMeal ? 'pencil' : 'plus-circle' ?>" aria-hidden="true"></i>
              <?= $editingMeal ? 'Edit Meal #' . (int) $editingMeal['id'] : 'Add New Meal' ?>
            </span>
          </h2>

          <form method="post" action="admin.php<?= $editingMeal ? '?edit=' . (int) $editingMeal['id'] : '' ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editingMeal ? 'update_meal' : 'create_meal' ?>">
            <?php if ($editingMeal): ?>
              <input type="hidden" name="meal_id" value="<?= (int) $editingMeal['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
              <label for="mealName">Meal Name</label>
              <input type="text" id="mealName" name="name" maxlength="120" required
                     value="<?= e($formValues['name']) ?>" placeholder="e.g. Garlic Butter Scallop Pasta">
            </div>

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
                     value="<?= e($formValues['price']) ?>" placeholder="e.g. 160">
            </div>

            <div class="form-group">
              <label for="mealDescription">Description</label>
              <textarea id="mealDescription" name="description" rows="4" required
                        placeholder="Short English description displayed on the menu card and modal"><?= e($formValues['description']) ?></textarea>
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
              <button type="submit" class="btn btn-success">
                <i data-lucide="save" aria-hidden="true"></i>
                <?= $editingMeal ? 'Save Changes' : 'Add Meal' ?>
              </button>
              <?php if ($editingMeal): ?>
                <a href="admin.php" class="btn btn-secondary">Cancel</a>
              <?php endif; ?>
            </div>
          </form>
        </section>

        <section class="card">
          <h2 class="card-title">
            <span><i data-lucide="list" aria-hidden="true"></i> Menu Items (<?= count($meals) ?>)</span>
          </h2>

          <div class="table-wrap">
            <table class="meals-table">
              <thead>
                <tr>
                  <th>Image</th>
                  <th>Meal</th>
                  <th>Category</th>
                  <th>Price</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($meals)): ?>
                  <tr>
                    <td colspan="5" style="text-align:center; color: var(--text-muted); padding: 24px;">
                      No meals found in database. Add your first dish on the left.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($meals as $meal): ?>
                    <tr>
                      <td>
                        <img class="meal-thumb" src="<?= e((string) $meal['image_path']) ?>" alt="<?= e((string) $meal['name']) ?>">
                      </td>
                      <td>
                        <div class="meal-name"><?= e((string) $meal['name']) ?></div>
                        <div class="meal-desc-cell"><?= e((string) $meal['description']) ?></div>
                      </td>
                      <td>
                        <span class="badge badge-<?= e((string) $meal['category']) ?>">
                          <?= e(MEAL_CATEGORIES[$meal['category']] ?? (string) $meal['category']) ?>
                        </span>
                      </td>
                      <td><strong>NT$<?= number_format((int) $meal['price']) ?></strong></td>
                      <td>
                        <div class="row-actions">
                          <a href="admin.php?edit=<?= (int) $meal['id'] ?>" class="btn btn-primary btn-sm" title="Edit">
                            <i data-lucide="pencil" aria-hidden="true"></i> Edit
                          </a>
                          <form method="post" action="admin.php" class="inline-form"
                                onsubmit="return confirm('Delete <?= e((string) $meal['name']) ?>?');">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete_meal">
                            <input type="hidden" name="meal_id" value="<?= (int) $meal['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                              <i data-lucide="trash-2" aria-hidden="true"></i>
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>

    <script>
      const selectEl = document.getElementById("mealImageSelect");
      const fileEl = document.getElementById("mealImageFile");
      const previewEl = document.getElementById("mealImagePreview");
      const pathLabelEl = document.getElementById("mealImagePathLabel");

      if (selectEl && previewEl && pathLabelEl) {
        selectEl.addEventListener("change", () => {
          previewEl.src = selectEl.value;
          pathLabelEl.textContent = selectEl.value;
        });
      }

      if (fileEl && previewEl && pathLabelEl) {
        const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;
        const sizeWarningEl = document.getElementById("mealImageSizeWarning");
        const submitBtn = fileEl.closest("form")?.querySelector('button[type="submit"]');

        fileEl.addEventListener("change", () => {
          const file = fileEl.files && fileEl.files[0];
          if (!file) {
            if (sizeWarningEl) {
              sizeWarningEl.hidden = true;
              sizeWarningEl.textContent = "";
            }
            if (submitBtn) submitBtn.disabled = false;
            if (selectEl) {
              previewEl.src = selectEl.value;
              pathLabelEl.textContent = selectEl.value;
            }
            return;
          }

          if (file.size > MAX_UPLOAD_BYTES) {
            const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            if (sizeWarningEl) {
              sizeWarningEl.textContent = `Selected file is ${sizeMb} MB, which exceeds the 2 MB upload limit. Please choose a smaller image.`;
              sizeWarningEl.hidden = false;
            }
            if (submitBtn) submitBtn.disabled = true;
            if (selectEl) {
              previewEl.src = selectEl.value;
              pathLabelEl.textContent = selectEl.value;
            }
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
