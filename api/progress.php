<?php
session_start();
require_once __DIR__ . '/../dbconfig.php';

header('Content-Type: application/json');

$profileId = $_SESSION['profile_id'] ?? null;
if (!$profileId) {
    echo json_encode(['success' => false, 'error' => 'No profile selected.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = getDB();

    if ($action === 'save') {
        $exerciseId = (int)($input['exercise_id'] ?? 0);
        $accuracy = max(0, min(100, (float)($input['accuracy'] ?? 0)));
        $wpm = max(0, (float)($input['wpm'] ?? 0));
        $score = (int)($input['score'] ?? 0);

        if ($exerciseId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid exercise ID.']);
            exit;
        }

        // Check if progress record exists
        $stmt = $db->prepare("SELECT * FROM progress WHERE profile_id = ? AND exercise_id = ?");
        $stmt->execute([$profileId, $exerciseId]);
        $existing = $stmt->fetch();

        $completed = $accuracy >= 80 ? 1 : 0;

        if ($existing) {
            $newBest = max($existing['best_score'], $score);
            $stmt = $db->prepare("
                UPDATE progress
                SET accuracy = ?, wpm = ?, score = ?, best_score = ?,
                    attempts = attempts + 1, completed = GREATEST(completed, ?),
                    last_attempt = NOW()
                WHERE profile_id = ? AND exercise_id = ?
            ");
            $stmt->execute([$accuracy, $wpm, $score, $newBest, $completed, $profileId, $exerciseId]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO progress (profile_id, exercise_id, accuracy, wpm, score, best_score, attempts, completed)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?)
            ");
            $stmt->execute([$profileId, $exerciseId, $accuracy, $wpm, $score, $score, $completed]);
        }

        // Generate encouraging feedback
        $messages = [];
        if ($accuracy == 100) {
            $messages = ['Perfect! Flawless transmission!', 'Incredible! 100% accuracy!', 'You nailed it! Perfect score!'];
        } elseif ($accuracy >= 90) {
            $messages = ['Excellent work! Nearly perfect!', 'Outstanding! Keep it up!', 'Brilliant! So close to perfection!'];
        } elseif ($accuracy >= 80) {
            $messages = ['Great job! You\'ve got this!', 'Well done! Solid performance!', 'Nice work! You\'re getting better!'];
        } elseif ($accuracy >= 60) {
            $messages = ['Good effort! Keep practising!', 'Not bad! You\'re improving!', 'Getting there! Try again!'];
        } elseif ($accuracy >= 40) {
            $messages = ['Keep going! Practice makes perfect!', 'Don\'t give up! You\'re learning!', 'Every attempt makes you better!'];
        } else {
            $messages = ['That\'s okay! Everyone starts somewhere!', 'Take your time — you\'ll get it!', 'Try slowing down a little!'];
        }

        $feedback = $messages[array_rand($messages)];

        echo json_encode([
            'success' => true,
            'completed' => (bool)$completed,
            'best_score' => $existing ? max($existing['best_score'], $score) : $score,
            'attempts' => $existing ? $existing['attempts'] + 1 : 1,
            'feedback' => $feedback,
        ]);

    } elseif ($action === 'get') {
        $exerciseId = (int)($input['exercise_id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM progress WHERE profile_id = ? AND exercise_id = ?");
        $stmt->execute([$profileId, $exerciseId]);
        $row = $stmt->fetch();
        echo json_encode(['success' => true, 'progress' => $row ?: null]);

    } else {
        echo json_encode(['success' => false, 'error' => 'Unknown action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
