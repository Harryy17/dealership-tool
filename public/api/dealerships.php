<?php
session_start();
require_once '../../src/config.php';
require_once '../../src/db.php';
require_once '../../src/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode([]); exit; }

$brandId = (int) ($_GET['brand_id'] ?? 0);
if (!$brandId) { echo json_encode([]); exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT id, name, slug FROM dealerships WHERE brand_id = ? ORDER BY name");
$stmt->execute([$brandId]);

echo json_encode($stmt->fetchAll());
