<?php
session_start();
require_once __DIR__ . '/../dbconfig.php';

// GET: select profile
if (isset($_GET['action']) && $_GET['action'] === 'select' && isset($_GET['id'])) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM profiles WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $profile = $stmt->fetch();

    if ($profile) {
        $_SESSION['profile_id'] = $profile['id'];
        $_SESSION['profile_name'] = $profile['name'];
        $_SESSION['profile_color'] = $profile['avatar_color'];
    }
    header('Location: /morse/');
    exit;
}

// POST: create or delete profile
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = getDB();

    if ($action === 'create') {
        $name = trim($input['name'] ?? '');
        $color = $input['color'] ?? '#6C63FF';

        if (empty($name) || strlen($name) > 50) {
            echo json_encode(['success' => false, 'error' => 'Name is required (max 50 chars).']);
            exit;
        }

        // Validate color is a hex color
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#6C63FF';
        }

        $stmt = $db->prepare("INSERT INTO profiles (name, avatar_color) VALUES (?, ?)");
        $stmt->execute([$name, $color]);
        $id = $db->lastInsertId();

        // Create default settings
        $stmt = $db->prepare("INSERT INTO user_settings (profile_id) VALUES (?)");
        $stmt->execute([$id]);

        echo json_encode(['success' => true, 'id' => $id]);

    } elseif ($action === 'delete') {
        $id = (int)($input['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM profiles WHERE id = ?");
            $stmt->execute([$id]);

            if ($_SESSION['profile_id'] == $id) {
                unset($_SESSION['profile_id'], $_SESSION['profile_name'], $_SESSION['profile_color']);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid ID.']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Unknown action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
