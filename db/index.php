<?php
$pageTitle = 'Database Setup';
require_once __DIR__ . '/../dbconfig.php';
require_once __DIR__ . '/../includes/header.php';

$log = [];
$ran = false;

if (isset($_POST['build'])) {
    $ran = true;
    try {
        $db = getDB();
        $log[] = ['info', 'Connected to database server successfully.'];

        // Create database if not exists (run raw for ODBC compat)
        try {
            $db->exec("CREATE DATABASE IF NOT EXISTS " . DB_DATABASE);
            $log[] = ['success', 'Database "' . DB_DATABASE . '" ensured.'];
        } catch (Exception $e) {
            $log[] = ['info', 'Database already exists or auto-selected.'];
        }

        // Profiles table
        $db->exec("CREATE TABLE IF NOT EXISTS profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(50) NOT NULL,
            avatar_color VARCHAR(7) DEFAULT '#6C63FF',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $log[] = ['success', 'Table "profiles" created/verified.'];

        // User settings
        $db->exec("CREATE TABLE IF NOT EXISTS user_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            profile_id INT NOT NULL,
            dot_threshold_ms INT DEFAULT 200,
            sound_enabled TINYINT DEFAULT 1,
            volume INT DEFAULT 80,
            tone_frequency INT DEFAULT 600,
            show_hints TINYINT DEFAULT 1,
            FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE
        )");
        $log[] = ['success', 'Table "user_settings" created/verified.'];

        // Exercises
        $db->exec("CREATE TABLE IF NOT EXISTS exercises (
            id INT AUTO_INCREMENT PRIMARY KEY,
            level INT NOT NULL,
            exercise_order INT NOT NULL,
            type VARCHAR(20) NOT NULL,
            title VARCHAR(100) NOT NULL,
            description TEXT,
            content VARCHAR(255) NOT NULL,
            points INT DEFAULT 10
        )");
        $log[] = ['success', 'Table "exercises" created/verified.'];

        // Progress tracking
        $db->exec("CREATE TABLE IF NOT EXISTS progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            profile_id INT NOT NULL,
            exercise_id INT NOT NULL,
            accuracy DECIMAL(5,2) DEFAULT 0,
            wpm DECIMAL(5,2) DEFAULT 0,
            score INT DEFAULT 0,
            best_score INT DEFAULT 0,
            attempts INT DEFAULT 0,
            completed TINYINT DEFAULT 0,
            last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (profile_id) REFERENCES profiles(id) ON DELETE CASCADE,
            FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
            UNIQUE KEY unique_progress (profile_id, exercise_id)
        )");
        $log[] = ['success', 'Table "progress" created/verified.'];

        // Seed exercises if empty
        $count = $db->query("SELECT COUNT(*) FROM exercises")->fetchColumn();
        if ($count == 0) {
            $log[] = ['info', 'Seeding exercises...'];

            $exercises = [
                // Level 1: Easiest single letters (short morse patterns)
                [1, 1, 'letter', 'Learn E', 'The simplest letter — just one dot!', 'E', 10],
                [1, 2, 'letter', 'Learn T', 'One single dash.', 'T', 10],
                [1, 3, 'letter', 'Learn I', 'Two dots — dit dit!', 'I', 10],
                [1, 4, 'letter', 'Learn A', 'A dot then a dash.', 'A', 10],
                [1, 5, 'letter', 'Learn M', 'Two dashes — dah dah!', 'M', 10],
                [1, 6, 'letter', 'Learn N', 'A dash then a dot.', 'N', 10],

                // Level 2: More single letters
                [2, 1, 'letter', 'Learn S', 'Three dots — dit dit dit!', 'S', 15],
                [2, 2, 'letter', 'Learn O', 'Three dashes — dah dah dah!', 'O', 15],
                [2, 3, 'letter', 'Learn H', 'Four dots — the fastest letter!', 'H', 15],
                [2, 4, 'letter', 'Learn R', 'Dot dash dot.', 'R', 15],
                [2, 5, 'letter', 'Learn D', 'Dash dot dot.', 'D', 15],
                [2, 6, 'letter', 'Learn U', 'Dot dot dash.', 'U', 15],
                [2, 7, 'letter', 'Learn K', 'Dash dot dash.', 'K', 15],
                [2, 8, 'letter', 'Learn W', 'Dot dash dash.', 'W', 15],

                // Level 3: Remaining letters
                [3, 1, 'letter', 'Learn G', 'Dash dash dot.', 'G', 15],
                [3, 2, 'letter', 'Learn L', 'Dot dash dot dot.', 'L', 15],
                [3, 3, 'letter', 'Learn F', 'Dot dot dash dot.', 'F', 15],
                [3, 4, 'letter', 'Learn B', 'Dash dot dot dot.', 'B', 15],
                [3, 5, 'letter', 'Learn C', 'Dash dot dash dot.', 'C', 15],
                [3, 6, 'letter', 'Learn P', 'Dot dash dash dot.', 'P', 15],
                [3, 7, 'letter', 'Learn J', 'Dot dash dash dash.', 'J', 15],
                [3, 8, 'letter', 'Learn Q', 'Dash dash dot dash.', 'Q', 15],
                [3, 9, 'letter', 'Learn V', 'Dot dot dot dash.', 'V', 15],
                [3, 10, 'letter', 'Learn X', 'Dash dot dot dash.', 'X', 15],
                [3, 11, 'letter', 'Learn Y', 'Dash dot dash dash.', 'Y', 15],
                [3, 12, 'letter', 'Learn Z', 'Dash dash dot dot.', 'Z', 15],

                // Level 4: Numbers
                [4, 1, 'letter', 'Learn 1', 'Dot dash dash dash dash.', '1', 20],
                [4, 2, 'letter', 'Learn 2', 'Dot dot dash dash dash.', '2', 20],
                [4, 3, 'letter', 'Learn 3', 'Dot dot dot dash dash.', '3', 20],
                [4, 4, 'letter', 'Learn 4', 'Dot dot dot dot dash.', '4', 20],
                [4, 5, 'letter', 'Learn 5', 'Five dots!', '5', 20],
                [4, 6, 'letter', 'Learn 6', 'Dash dot dot dot dot.', '6', 20],
                [4, 7, 'letter', 'Learn 7', 'Dash dash dot dot dot.', '7', 20],
                [4, 8, 'letter', 'Learn 8', 'Dash dash dash dot dot.', '8', 20],
                [4, 9, 'letter', 'Learn 9', 'Dash dash dash dash dot.', '9', 20],
                [4, 10, 'letter', 'Learn 0', 'Five dashes!', '0', 20],

                // Level 5: Short words (2-3 letters)
                [5, 1, 'word', 'Word: IT', 'Two easy letters together.', 'IT', 25],
                [5, 2, 'word', 'Word: ME', 'Your first short word!', 'ME', 25],
                [5, 3, 'word', 'Word: AN', 'Practise letter transitions.', 'AN', 25],
                [5, 4, 'word', 'Word: AT', 'Quick two-letter word.', 'AT', 25],
                [5, 5, 'word', 'Word: NO', 'Dash-heavy word!', 'NO', 25],
                [5, 6, 'word', 'Word: SOS', 'The most famous Morse code!', 'SOS', 30],
                [5, 7, 'word', 'Word: HI', 'Say hello in Morse!', 'HI', 25],
                [5, 8, 'word', 'Word: THE', 'Most common English word.', 'THE', 30],

                // Level 6: Common words
                [6, 1, 'word', 'Word: HELLO', 'A friendly greeting!', 'HELLO', 35],
                [6, 2, 'word', 'Word: WORLD', 'Pair it with HELLO!', 'WORLD', 35],
                [6, 3, 'word', 'Word: MORSE', 'Spell out the art itself!', 'MORSE', 35],
                [6, 4, 'word', 'Word: CODE', 'You are learning to code!', 'CODE', 35],
                [6, 5, 'word', 'Word: RADIO', 'Where Morse code lives.', 'RADIO', 35],
                [6, 6, 'word', 'Word: SIGNAL', 'Send the signal!', 'SIGNAL', 40],

                // Level 7: Short sentences
                [7, 1, 'sentence', 'HI THERE', 'Your first sentence!', 'HI THERE', 50],
                [7, 2, 'sentence', 'SEND HELP', 'A classic Morse message.', 'SEND HELP', 50],
                [7, 3, 'sentence', 'GOOD JOB', 'You deserve this one!', 'GOOD JOB', 50],
                [7, 4, 'sentence', 'WELL DONE', 'Celebrate your progress!', 'WELL DONE', 50],
                [7, 5, 'sentence', 'I LOVE MORSE CODE', 'The ultimate test!', 'I LOVE MORSE CODE', 75],
            ];

            $stmt = $db->prepare("INSERT INTO exercises (level, exercise_order, type, title, description, content, points) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($exercises as $ex) {
                $stmt->execute($ex);
            }
            $log[] = ['success', 'Seeded ' . count($exercises) . ' exercises across 7 levels.'];
        } else {
            $log[] = ['info', 'Exercises already seeded (' . $count . ' found). Skipping.'];
        }

        $log[] = ['success', '--- All done! Database is ready. ---'];

    } catch (PDOException $e) {
        $log[] = ['error', 'PDO Error: ' . $e->getMessage()];
    } catch (Exception $e) {
        $log[] = ['error', 'Error: ' . $e->getMessage()];
    }
}
?>

<div class="db-page fade-in">
    <h1>Database Setup</h1>
    <p class="subtitle">Build or rebuild the Morse Trainer database tables and seed exercise data.</p>

    <form method="post">
        <button type="submit" name="build" class="btn btn-primary btn-lg">
            Build Database Tables
        </button>
    </form>

    <?php if ($ran): ?>
        <div class="db-log scale-in">
            <?php foreach ($log as $entry): ?>
                <div class="log-line log-<?= $entry[0] ?>">
                    <?php
                    $icon = match($entry[0]) {
                        'success' => '&#10004;',
                        'error'   => '&#10008;',
                        'info'    => '&#9432;',
                    };
                    ?>
                    <?= $icon ?> <?= htmlspecialchars($entry[1]) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card" style="margin-top: 2rem;">
        <div class="card-header">
            <span class="card-title">Connection Info</span>
        </div>
        <table style="width: 100%; font-size: 0.9rem;">
            <tr><td style="padding: 0.4rem; color: var(--text-muted);">Driver</td><td style="padding: 0.4rem;">PDO over ODBC</td></tr>
            <tr><td style="padding: 0.4rem; color: var(--text-muted);">Server</td><td style="padding: 0.4rem;"><?= htmlspecialchars(DB_SERVER) ?></td></tr>
            <tr><td style="padding: 0.4rem; color: var(--text-muted);">Database</td><td style="padding: 0.4rem;"><?= htmlspecialchars(DB_DATABASE) ?></td></tr>
            <tr><td style="padding: 0.4rem; color: var(--text-muted);">Username</td><td style="padding: 0.4rem;"><?= htmlspecialchars(DB_USERNAME) ?></td></tr>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
