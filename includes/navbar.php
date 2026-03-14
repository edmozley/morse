<nav class="navbar">
    <div class="nav-brand">
        <a href="/morse/">
            <span class="brand-dot">.</span><span class="brand-dash">—</span>
            <span class="brand-text">MORSE TRAINER</span>
        </a>
    </div>
    <div class="nav-links">
        <a href="/morse/" class="nav-link <?= $currentPage === 'home' ? 'active' : '' ?>">Home</a>
        <?php if ($profileId): ?>
            <a href="/morse/exercises/" class="nav-link <?= $currentPage === 'exercises' ? 'active' : '' ?>">Exercises</a>
        <?php endif; ?>
        <a href="/morse/settings/" class="nav-link <?= $currentPage === 'settings' ? 'active' : '' ?>">Settings</a>
        <a href="/morse/db/" class="nav-link <?= $currentPage === 'db' ? 'active' : '' ?>">Database</a>
    </div>
    <?php if ($profileName): ?>
        <div class="nav-profile">
            <div class="nav-avatar" style="background: <?= htmlspecialchars($profileColor) ?>">
                <?= strtoupper(substr($profileName, 0, 1)) ?>
            </div>
            <span class="nav-profile-name"><?= htmlspecialchars($profileName) ?></span>
        </div>
    <?php endif; ?>
</nav>
