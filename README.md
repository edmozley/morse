<div align="center">

# .— MORSE CODE TRAINER

**An interactive, gamified Morse code learning platform**

[![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://docker.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

<img src="https://img.shields.io/badge/·—_Morse-Trainer-FF6B9D?style=for-the-badge" alt="Morse Trainer">

*Learn Morse code from scratch with adaptive timing, real-time feedback, and progress tracking.*

</div>

---

## Table of Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Quick Start](#quick-start)
  - [WAMP / XAMPP](#wamp--xampp)
  - [Docker](#docker)
- [Project Structure](#project-structure)
- [How It Works](#how-it-works)
  - [Adaptive Timing](#adaptive-timing)
  - [Smart Feedback](#smart-feedback)
- [Exercises](#exercises)
- [Configuration](#configuration)
- [Tech Stack](#tech-stack)
- [Contributing](#contributing)
- [License](#license)

---

## Features

- **Netflix-style profiles** — Multiple users can track their own progress independently
- **Adaptive timing engine** — The dot/dash threshold adjusts in real-time to match your speed, whether you're a beginner or an experienced operator
- **Smart diagnostic feedback** — Explains *why* your input was wrong in plain English (e.g. "you paused too long between taps" or "you held the 2nd tap too long — it became a dash")
- **50 exercises across 7 levels** — From single letters (E, T) through the full alphabet, numbers, words, and sentences
- **Audio feedback** — Configurable sine-wave tone plays while keying
- **Progress tracking** — Accuracy, WPM, scores, and best scores stored per user
- **Encouraging messages** — Positive reinforcement that adapts to your performance
- **Per-user settings** — Customise timing threshold, audio pitch, volume, and hint visibility
- **One-click database setup** — Build all tables and seed exercises from the browser
- **Fully responsive** — Works on desktop, tablet, and mobile
- **Docker support** — Get running in seconds with `docker compose up`

---

## Screenshots

> *Coming soon — the app features a vibrant dark theme with neon accents, animated morse symbols, and glowing UI elements.*

---

## Quick Start

### WAMP / XAMPP

1. **Clone** into your web server's document root:

   ```bash
   cd /path/to/www
   git clone https://github.com/edmozley/morse.git
   ```

2. **Configure** your database credentials:

   ```bash
   cp morse/dbconfig.sample.php morse/dbconfig.php
   ```

   Edit `dbconfig.php` with your MySQL username, password, and database name.

3. **Create the database** (if it doesn't exist):

   ```sql
   CREATE DATABASE morse;
   ```

4. **Build tables** — Navigate to `http://localhost/morse/db/` and click **Build Database Tables**. This creates all tables and seeds 50 exercises.

5. **Start learning** — Go to `http://localhost/morse/`, create a profile, and begin!

### Docker

```bash
git clone https://github.com/edmozley/morse.git
cd morse
docker compose up -d
```

Then open `http://localhost:8080/morse/` in your browser.

The Docker setup includes:
- PHP 8.3 + Apache
- MySQL 8.0 (pre-configured, no manual setup needed)
- Persistent data volume for the database

To stop:

```bash
docker compose down
```

To stop and remove all data:

```bash
docker compose down -v
```

---

## Project Structure

```
morse/
├── index.php                 # Home — profile selection & dashboard
├── dbconfig.sample.php       # Sample database config (copy to dbconfig.php)
├── Dockerfile                # Docker image definition
├── docker-compose.yml        # Multi-container Docker setup
│
├── css/
│   └── style.css             # Dark theme with vibrant neon accents
│
├── js/
│   └── morse.js              # Core engine: adaptive timing, audio, practice logic
│
├── includes/
│   ├── header.php            # HTML head, session, shared variables
│   ├── navbar.php            # Top navigation bar
│   └── footer.php            # Footer and script includes
│
├── exercises/
│   └── index.php             # Exercise browser & practice interface
│
├── settings/
│   └── index.php             # Per-user settings (timing, audio, display)
│
├── db/
│   └── index.php             # One-click database builder & seeder
│
├── api/
│   ├── profiles.php          # Create, select, delete profiles
│   └── progress.php          # Save & retrieve exercise progress
│
└── docker/
    ├── apache.conf           # Apache virtual host config
    └── dbconfig.docker.php   # Pre-configured DB settings for Docker
```

---

## How It Works

### Adaptive Timing

The core challenge of Morse input: how do you tell a slow beginner's dot from a fast expert's dash?

**Fixed thresholds don't work.** A beginner might hold a dot for 300ms while an expert's dash is only 100ms. The system uses a rolling average approach:

1. Starts with a configurable default threshold (default: 200ms)
2. Every tap is classified as a dot (below threshold) or dash (above)
3. Running averages for dot and dash durations are maintained
4. The threshold is recalculated as the midpoint between average dot and average dash
5. Letter-gap and word-gap timers scale proportionally to your actual dot speed

The result: the system adapts to **your** speed in real-time. Fast typists get snappy response; beginners get comfortable timing.

### Smart Feedback

When you get an exercise wrong, the system doesn't just say "wrong." It analyses *what* went wrong:

| What happened | Feedback |
|---|---|
| Paused too long between taps (split a letter into two) | *"You tapped the right pattern (..) but paused too long between taps. The letter I needs 2 quick taps without a long gap."* |
| Held a dot too long (became a dash) | *"The 1st tap should be a short DOT but you held it too long (it became a dash)."* |
| Released a dash too early (became a dot) | *"The 2nd tap should be a long DASH but you released too quickly."* |
| Too few taps | *"You only tapped 2 times, but it needs 3."* |
| Extra taps | *"You tapped 4 times, but it only needs 2."* |

---

## Exercises

| Level | Name | Content | Points |
|-------|------|---------|--------|
| 1 | First Steps | Single letters: E, T, I, A, M, N | 10 |
| 2 | Building Blocks | More letters: S, O, H, R, D, U, K, W | 15 |
| 3 | Full Alphabet | Remaining letters: G through Z | 15 |
| 4 | Numbers | Digits 0-9 | 20 |
| 5 | Short Words | IT, ME, AN, SOS, HI, THE | 25-30 |
| 6 | Common Words | HELLO, WORLD, MORSE, CODE, RADIO, SIGNAL | 35-40 |
| 7 | Sentences | HI THERE, SEND HELP, I LOVE MORSE CODE | 50-75 |

---

## Configuration

After creating a profile, visit **Settings** to customise:

| Setting | Description | Range |
|---------|-------------|-------|
| Dot/Dash Threshold | Starting point for adaptive timing | 80–500ms |
| Sound | Toggle audio feedback on/off | On/Off |
| Volume | Tone volume level | 0–100% |
| Tone Frequency | Pitch of the Morse tone | 200–1200Hz |
| Show Hints | Display target Morse pattern during exercises | On/Off |

---

## Tech Stack

- **Backend:** PHP 8.1+ with PDO (MySQL driver)
- **Database:** MySQL 8.0
- **Frontend:** Vanilla JavaScript (ES6+), CSS3 with custom properties
- **Audio:** Web Audio API for real-time tone generation
- **Fonts:** [Orbitron](https://fonts.google.com/specimen/Orbitron) (display) + [Inter](https://fonts.google.com/specimen/Inter) (body)
- **Containerisation:** Docker with Apache + MySQL

---

## Contributing

Contributions are welcome! Some ideas for future development:

- **Games mode** — Timed challenges, streak counters, leaderboards
- **Decode mode** — Listen to Morse audio and type the translation
- **Random practice** — Randomly generated letters/words at your level
- **Multiplayer** — Race against other users in real-time
- **Mobile app** — PWA support for offline practice

---

## License

This project is licensed under the MIT License. See [LICENSE](LICENSE) for details.

---

<div align="center">

**·— ·· -·· ·— -·-·--**

*Built with enthusiasm and too many dots and dashes.*

</div>
