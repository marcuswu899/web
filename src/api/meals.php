<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/meals_repository.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDbConnection();
    $meals = fetchFrontendMeals($pdo);
    echo json_encode(['meals' => $meals], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load menu items from database.']);
}
