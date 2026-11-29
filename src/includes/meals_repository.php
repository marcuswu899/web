<?php

declare(strict_types=1);

const MEAL_CATEGORIES = [
    'staples' => 'Staples',
    'drinks-snacks' => 'Drinks & Snacks',
];

const DEFAULT_MEAL_IMAGE = 'assets/images/meals/Clam Pasta.jpg';

/**
 * Map a database row from `meals` into the shape expected by storefront JS.
 */
function formatMealForFrontend(array $row): array
{
    $category = (string) $row['category'];

    return [
        'id' => (string) $row['slug'],
        'dbId' => (int) $row['id'],
        'name' => (string) $row['name'],
        'category' => $category,
        'categoryLabel' => MEAL_CATEGORIES[$category] ?? 'Menu',
        'price' => (int) $row['price'],
        'desc' => (string) $row['description'],
        'image' => (string) ($row['image_path'] ?: DEFAULT_MEAL_IMAGE),
    ];
}

/**
 * Fetch all meal records ordered by primary key.
 */
function fetchAllMeals(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT id, slug, name, category, price, description, image_path, created_at, updated_at
         FROM meals
         ORDER BY id ASC'
    );

    return $stmt->fetchAll();
}

/**
 * Fetch all meals formatted for the storefront menu, modal, cart, and wheel.
 */
function fetchFrontendMeals(PDO $pdo): array
{
    return array_map('formatMealForFrontend', fetchAllMeals($pdo));
}

/**
 * Find a single meal by numeric ID.
 */
function findMealById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, slug, name, category, price, description, image_path
         FROM meals
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Generate a URL-safe unique slug for a meal name.
 */
function generateUniqueSlug(PDO $pdo, string $name, ?int $excludeId = null): string
{
    $base = strtolower(trim($name));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
    $base = trim($base, '-');
    if ($base === '') {
        $base = 'meal';
    }
    $base = substr($base, 0, 100);

    $candidate = $base;
    $suffix = 2;

    while (true) {
        $sql = 'SELECT id FROM meals WHERE slug = :slug';
        $params = [':slug' => $candidate];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        if (!$stmt->fetch()) {
            return $candidate;
        }

        $candidate = substr($base, 0, 92) . '-' . $suffix;
        $suffix++;
    }
}

/**
 * Insert a new meal record and return its new ID.
 */
function createMeal(PDO $pdo, array $data): int
{
    $slug = generateUniqueSlug($pdo, $data['name']);
    $stmt = $pdo->prepare(
        'INSERT INTO meals (slug, name, category, price, description, image_path)
         VALUES (:slug, :name, :category, :price, :description, :image_path)'
    );
    $stmt->execute([
        ':slug' => $slug,
        ':name' => $data['name'],
        ':category' => $data['category'],
        ':price' => $data['price'],
        ':description' => $data['description'],
        ':image_path' => $data['image_path'],
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Update an existing meal record (keeping its existing slug stable unless renamed).
 */
function updateMeal(PDO $pdo, int $id, array $data): void
{
    $slug = generateUniqueSlug($pdo, $data['name'], $id);
    $stmt = $pdo->prepare(
        'UPDATE meals
         SET slug = :slug,
             name = :name,
             category = :category,
             price = :price,
             description = :description,
             image_path = :image_path
         WHERE id = :id'
    );
    $stmt->execute([
        ':slug' => $slug,
        ':name' => $data['name'],
        ':category' => $data['category'],
        ':price' => $data['price'],
        ':description' => $data['description'],
        ':image_path' => $data['image_path'],
        ':id' => $id,
    ]);
}

/**
 * Delete a meal record by numeric ID.
 */
function deleteMeal(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('DELETE FROM meals WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

/**
 * List available meal image paths inside assets/images/meals/.
 */
function listAvailableMealImages(string $projectRoot): array
{
    $mealsDir = rtrim($projectRoot, '/\\') . '/assets/images/meals';
    if (!is_dir($mealsDir)) {
        return [DEFAULT_MEAL_IMAGE];
    }

    $entries = scandir($mealsDir);
    if ($entries === false) {
        return [DEFAULT_MEAL_IMAGE];
    }

    $images = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $images[] = 'assets/images/meals/' . $entry;
        }
    }

    sort($images, SORT_NATURAL | SORT_FLAG_CASE);
    if (!in_array(DEFAULT_MEAL_IMAGE, $images, true)) {
        array_unshift($images, DEFAULT_MEAL_IMAGE);
    }

    return $images;
}
