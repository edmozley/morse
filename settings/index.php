<?php
$pageTitle = 'Settings';
require_once __DIR__ . '/../dbconfig.php';
require_once __DIR__ . '/../includes/header.php';

$settings = [
    'dot_threshold_ms' => 200,
    'sound_enabled' => 1,
    'volume' => 80,
    'tone_frequency' => 600,
    'show_hints' => 1,
];

$saved = false;

if ($profileId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM user_settings WHERE profile_id = ?");
        $stmt->execute([$profileId]);
        $row = $stmt->fetch();
        if ($row) {
            $settings = array_merge($settings, $row);
        }
    } catch (Exception $e) {
        // DB may not be set up
    }

    // Handle save
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $db = getDB();
            $params = [
                'dot_threshold_ms' => max(80, min(500, (int)$_POST['dot_threshold_ms'])),
                'sound_enabled' => isset($_POST['sound_enabled']) ? 1 : 0,
                'volume' => max(0, min(100, (int)$_POST['volume'])),
                'tone_frequency' => max(200, min(1200, (int)$_POST['tone_frequency'])),
                'show_hints' => isset($_POST['show_hints']) ? 1 : 0,
            ];

            if ($row) {
                $stmt = $db->prepare("UPDATE user_settings SET dot_threshold_ms=?, sound_enabled=?, volume=?, tone_frequency=?, show_hints=? WHERE profile_id=?");
                $stmt->execute([...array_values($params), $profileId]);
            } else {
                $stmt = $db->prepare("INSERT INTO user_settings (profile_id, dot_threshold_ms, sound_enabled, volume, tone_frequency, show_hints) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$profileId, ...array_values($params)]);
            }
            $settings = array_merge($settings, $params);
            $saved = true;
        } catch (Exception $e) {
            // Silently fail
        }
    }
}
?>

<div class="settings-page fade-in">
    <h1>Settings</h1>

    <?php if (!$profileId): ?>
        <div class="alert alert-info">Please <a href="/morse/" style="color: var(--accent-cyan); font-weight: 600;">select a profile</a> first to customise settings.</div>
    <?php else: ?>

        <?php if ($saved): ?>
            <div class="alert alert-success">Settings saved successfully!</div>
        <?php endif; ?>

        <form method="post">
            <div class="settings-section">
                <h2>Timing</h2>
                <div class="setting-row">
                    <div>
                        <div class="setting-label">Initial Dot/Dash Threshold</div>
                        <div class="setting-desc">Starting point for adaptive timing (ms). The system will auto-adjust as you practise.</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <input type="range" name="dot_threshold_ms" min="80" max="500" value="<?= $settings['dot_threshold_ms'] ?>" id="thresholdRange" oninput="document.getElementById('thresholdVal').textContent = this.value + 'ms'">
                        <span id="thresholdVal" style="min-width: 50px; color: var(--accent-cyan); font-weight: 600;"><?= $settings['dot_threshold_ms'] ?>ms</span>
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <h2>Audio</h2>
                <div class="setting-row">
                    <div>
                        <div class="setting-label">Sound Effects</div>
                        <div class="setting-desc">Play a tone while keying dots and dashes.</div>
                    </div>
                    <label style="cursor: pointer;">
                        <input type="checkbox" name="sound_enabled" value="1" <?= $settings['sound_enabled'] ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--accent-purple);">
                    </label>
                </div>
                <div class="setting-row">
                    <div>
                        <div class="setting-label">Volume</div>
                        <div class="setting-desc">Tone volume level.</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <input type="range" name="volume" min="0" max="100" value="<?= $settings['volume'] ?>" id="volumeRange" oninput="document.getElementById('volumeVal').textContent = this.value + '%'">
                        <span id="volumeVal" style="min-width: 40px; color: var(--accent-cyan); font-weight: 600;"><?= $settings['volume'] ?>%</span>
                    </div>
                </div>
                <div class="setting-row">
                    <div>
                        <div class="setting-label">Tone Frequency</div>
                        <div class="setting-desc">Pitch of the Morse tone (Hz).</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <input type="range" name="tone_frequency" min="200" max="1200" step="50" value="<?= $settings['tone_frequency'] ?>" id="freqRange" oninput="document.getElementById('freqVal').textContent = this.value + 'Hz'">
                        <span id="freqVal" style="min-width: 50px; color: var(--accent-cyan); font-weight: 600;"><?= $settings['tone_frequency'] ?>Hz</span>
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <h2>Display</h2>
                <div class="setting-row">
                    <div>
                        <div class="setting-label">Show Hints</div>
                        <div class="setting-desc">Display the target Morse code pattern during exercises.</div>
                    </div>
                    <label style="cursor: pointer;">
                        <input type="checkbox" name="show_hints" value="1" <?= $settings['show_hints'] ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--accent-purple);">
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
