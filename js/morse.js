// ============================================
// MORSE CODE TRAINER - Core Engine
// Adaptive timing for dot/dash detection
// ============================================

const MORSE_TABLE = {
    'A': '.-',    'B': '-...',  'C': '-.-.',  'D': '-..',
    'E': '.',     'F': '..-.',  'G': '--.',   'H': '....',
    'I': '..',    'J': '.---',  'K': '-.-',   'L': '.-..',
    'M': '--',    'N': '-.',    'O': '---',   'P': '.--.',
    'Q': '--.-',  'R': '.-.',   'S': '...',   'T': '-',
    'U': '..-',   'V': '...-',  'W': '.--',   'X': '-..-',
    'Y': '-.--',  'Z': '--..',
    '0': '-----', '1': '.----', '2': '..---', '3': '...--',
    '4': '....-', '5': '.....', '6': '-....', '7': '--...',
    '8': '---..', '9': '----.',
};

// Reverse lookup
const MORSE_REVERSE = {};
for (const [char, code] of Object.entries(MORSE_TABLE)) {
    MORSE_REVERSE[code] = char;
}

function charToMorse(char) {
    return MORSE_TABLE[char.toUpperCase()] || '';
}

function textToMorse(text) {
    return text.toUpperCase().split('').map(ch => {
        if (ch === ' ') return '/';
        return MORSE_TABLE[ch] || '';
    }).filter(Boolean).join(' ');
}

function morseToChar(morse) {
    return MORSE_REVERSE[morse] || '?';
}

// ============================================
// ADAPTIVE TIMING ENGINE
// ============================================

class AdaptiveTiming {
    constructor(initialThreshold = 200) {
        this.threshold = initialThreshold;
        this.dotSamples = [];
        this.dashSamples = [];
        this.gapSamples = [];     // track gaps between taps
        this.lastPressEnd = null;  // timestamp of last key-up
        this.maxSamples = 20;     // rolling window

        // Derived timing (in ms) — these update as you type
        this.avgDot = initialThreshold * 0.5;   // estimated dot duration
        this.letterGap = initialThreshold * 2.5; // gap before finalizing a letter
        this.wordGap = initialThreshold * 6;     // gap before inserting a word space
    }

    // Call this on each key-down to record the gap since last key-up
    recordGap() {
        if (this.lastPressEnd !== null) {
            const gap = Date.now() - this.lastPressEnd;
            this.gapSamples.push(gap);
            if (this.gapSamples.length > this.maxSamples) {
                this.gapSamples.shift();
            }
        }
    }

    // Call this on each key-up
    markPressEnd() {
        this.lastPressEnd = Date.now();
    }

    classify(duration) {
        const isDot = duration < this.threshold;

        if (isDot) {
            this.dotSamples.push(duration);
            if (this.dotSamples.length > this.maxSamples) {
                this.dotSamples.shift();
            }
        } else {
            this.dashSamples.push(duration);
            if (this.dashSamples.length > this.maxSamples) {
                this.dashSamples.shift();
            }
        }

        // Recalculate threshold when we have samples of both
        if (this.dotSamples.length >= 2 && this.dashSamples.length >= 2) {
            const avgDot = this.dotSamples.reduce((a, b) => a + b, 0) / this.dotSamples.length;
            const avgDash = this.dashSamples.reduce((a, b) => a + b, 0) / this.dashSamples.length;
            this.threshold = (avgDot + avgDash) / 2;
            this.avgDot = avgDot;
        } else if (this.dotSamples.length >= 1) {
            this.avgDot = this.dotSamples.reduce((a, b) => a + b, 0) / this.dotSamples.length;
        }

        // Recalculate gap timing based on actual dot speed
        // Standard Morse: letter gap = 3 dot units, word gap = 7 dot units
        // We use the dot duration as our base unit, with comfortable multipliers
        this.letterGap = Math.max(this.avgDot * 4, 180);  // at least 180ms
        this.wordGap = Math.max(this.avgDot * 9, 500);    // at least 500ms

        return isDot ? '.' : '-';
    }

    reset() {
        this.dotSamples = [];
        this.dashSamples = [];
        this.gapSamples = [];
        this.lastPressEnd = null;
    }
}

// ============================================
// AUDIO ENGINE
// ============================================

class MorseAudio {
    constructor() {
        this.ctx = null;
        this.oscillator = null;
        this.gainNode = null;
    }

    init() {
        if (!this.ctx) {
            this.ctx = new (window.AudioContext || window.webkitAudioContext)();
        }
    }

    start(frequency = 600, volume = 0.8) {
        this.init();
        this.oscillator = this.ctx.createOscillator();
        this.gainNode = this.ctx.createGain();
        this.oscillator.type = 'sine';
        this.oscillator.frequency.setValueAtTime(frequency, this.ctx.currentTime);
        this.gainNode.gain.setValueAtTime(volume, this.ctx.currentTime);
        this.oscillator.connect(this.gainNode);
        this.gainNode.connect(this.ctx.destination);
        this.oscillator.start();
    }

    stop() {
        if (this.oscillator) {
            try {
                this.gainNode.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.05);
                this.oscillator.stop(this.ctx.currentTime + 0.05);
            } catch (e) {}
            this.oscillator = null;
        }
    }
}

// ============================================
// PRACTICE ENGINE
// ============================================

class MorsePractice {
    constructor() {
        this.exercise = window.EXERCISE || null;
        this.settings = window.USER_SETTINGS || {};
        if (!this.exercise) return;

        this.timing = new AdaptiveTiming(this.settings.dot_threshold_ms || 200);
        this.audio = new MorseAudio();

        // State
        this.pressStart = null;
        this.currentMorse = '';      // morse for current character (e.g., ".-..")
        this.inputChars = [];        // array of decoded characters
        this.inputMorseChars = [];   // array of morse strings per character
        this.currentCharMorse = '';  // building current character's morse
        this.letterGapTimer = null;
        this.wordGapTimer = null;
        this.startTime = null;
        this.isActive = false;
        this.isPressing = false;

        // Timing gaps — these are updated dynamically by AdaptiveTiming
        this.letterGapMs = this.timing.letterGap;
        this.wordGapMs = this.timing.wordGap;

        // Target
        this.targetText = this.exercise.content.toUpperCase();
        this.targetMorse = textToMorse(this.targetText);

        this.init();
    }

    init() {
        const tapArea = document.getElementById('tapArea');
        const targetMorseEl = document.getElementById('targetMorse');

        if (!tapArea) return;

        // Display target morse
        if (targetMorseEl) {
            targetMorseEl.textContent = this.targetMorse.replace(/\//g, '  /  ');
        }

        // Populate morse reference sidebar
        this.populateReference();

        // Mouse events
        tapArea.addEventListener('mousedown', (e) => { e.preventDefault(); this.onPressStart(); });
        tapArea.addEventListener('mouseup', (e) => { e.preventDefault(); this.onPressEnd(); });
        tapArea.addEventListener('mouseleave', () => { if (this.isPressing) this.onPressEnd(); });

        // Touch events
        tapArea.addEventListener('touchstart', (e) => { e.preventDefault(); this.onPressStart(); });
        tapArea.addEventListener('touchend', (e) => { e.preventDefault(); this.onPressEnd(); });

        // Keyboard (spacebar)
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Space' && !e.repeat) {
                e.preventDefault();
                this.onPressStart();
            }
        });
        document.addEventListener('keyup', (e) => {
            if (e.code === 'Space') {
                e.preventDefault();
                this.onPressEnd();
            }
        });
    }

    onPressStart() {
        if (this.isPressing) return;
        this.isPressing = true;

        if (!this.startTime) this.startTime = Date.now();

        // Record the gap since last key-up (helps adapt timing)
        this.timing.recordGap();

        this.pressStart = Date.now();
        clearTimeout(this.letterGapTimer);
        clearTimeout(this.wordGapTimer);

        // Visual feedback
        const tapArea = document.getElementById('tapArea');
        if (tapArea) tapArea.classList.add('pressing');

        const display = document.getElementById('inputDisplay');
        if (display) display.classList.add('active');

        // Audio
        if (this.settings.sound_enabled) {
            const vol = (this.settings.volume || 80) / 100;
            const freq = this.settings.tone_frequency || 600;
            this.audio.start(freq, vol * 0.5);
        }
    }

    onPressEnd() {
        if (!this.isPressing || !this.pressStart) return;
        this.isPressing = false;

        const duration = Date.now() - this.pressStart;
        this.pressStart = null;

        // Visual feedback off
        const tapArea = document.getElementById('tapArea');
        if (tapArea) tapArea.classList.remove('pressing');

        // Audio off
        this.audio.stop();

        // Mark press end for gap tracking
        this.timing.markPressEnd();

        // Classify
        const symbol = this.timing.classify(duration);
        this.currentCharMorse += symbol;

        // Update display
        this.updateDisplay();

        // Use adaptive gap timing — speeds up as you get faster
        this.letterGapMs = this.timing.letterGap;
        this.wordGapMs = this.timing.wordGap;

        // Set letter gap timer
        clearTimeout(this.letterGapTimer);
        clearTimeout(this.wordGapTimer);

        this.letterGapTimer = setTimeout(() => {
            this.finalizeLetter();

            // Set word gap timer
            this.wordGapTimer = setTimeout(() => {
                this.finalizeWord();
            }, this.wordGapMs - this.letterGapMs);
        }, this.letterGapMs);
    }

    finalizeLetter() {
        if (this.currentCharMorse.length === 0) return;
        const decoded = morseToChar(this.currentCharMorse);
        this.inputMorseChars.push(this.currentCharMorse);
        this.inputChars.push(decoded);
        this.currentCharMorse = '';
        this.updateDisplay();
        this.checkAutoSubmit();
    }

    finalizeWord() {
        // Add space marker
        if (this.inputChars.length > 0 && this.inputChars[this.inputChars.length - 1] !== ' ') {
            this.inputChars.push(' ');
            this.inputMorseChars.push('/');
            this.updateDisplay();
        }
    }

    checkAutoSubmit() {
        // For single letters, auto-submit after one character
        if (this.exercise.type === 'letter' && this.inputChars.length >= 1) {
            setTimeout(() => this.submit(), 300);
        }
        // For words/sentences, show submit button
        else {
            const btn = document.getElementById('btnSubmit');
            if (btn) btn.style.display = 'inline-flex';
        }
    }

    updateDisplay() {
        const morseInput = document.getElementById('morseInput');
        if (!morseInput) return;

        // Show decoded characters + current in-progress morse
        let display = this.inputChars.join('');
        if (this.currentCharMorse) {
            display += '<span style="color: var(--accent-cyan); opacity: 0.7;"> ' + this.currentCharMorse + '</span>';
        }
        morseInput.innerHTML = display || '<span style="color: var(--text-muted); font-size: 1rem;">Start tapping...</span>';
    }

    // Diagnose what went wrong and return a plain-English explanation
    diagnose(userChars, userMorseChars, targetText) {
        const tips = [];

        // Build target morse per character (excluding spaces)
        const targetChars = targetText.replace(/\s/g, '').split('');
        const targetMorsePerChar = targetChars.map(ch => MORSE_TABLE[ch] || '');

        // Get user's morse without spaces
        const userMorseNoSpaces = userMorseChars.filter(m => m !== '/');
        const userCharsNoSpaces = userChars.filter(c => c !== ' ');

        // --- Check 1: Too many letters (paused too long, splitting one letter into several) ---
        if (userCharsNoSpaces.length > targetChars.length) {
            // Check if the combined user morse matches the target
            // e.g., target "I" = "..", user typed "E","E" = "." + "." = ".."
            const userAllDots = userMorseNoSpaces.join('');
            const targetAllDots = targetMorsePerChar.join('');

            if (userAllDots === targetAllDots) {
                // They got the dots and dashes right, but paused too long between them
                if (targetChars.length === 1) {
                    const letter = targetChars[0];
                    const morse = targetMorsePerChar[0];
                    const count = morse.length;
                    const elements = morse.split('').map(s => s === '.' ? 'dot' : 'dash').join(', ');
                    tips.push(
                        `You tapped the right pattern (${morse}) but paused too long between taps. ` +
                        `The letter "${letter}" needs ${count} quick taps (${elements}) without a long gap. ` +
                        `Try to keep your taps closer together — the gap between parts of the SAME letter should be short.`
                    );
                } else {
                    tips.push(
                        `Your dots and dashes were correct, but you paused too long between parts of a letter. ` +
                        `The system thought you were typing separate letters. ` +
                        `Try to keep taps within the same letter quick and close together.`
                    );
                }
                return tips;
            }
        }

        // --- Check 2: Per-character comparison for dot/dash mix-ups ---
        if (userCharsNoSpaces.length === targetChars.length) {
            for (let i = 0; i < targetChars.length; i++) {
                if (userCharsNoSpaces[i] !== targetChars[i]) {
                    const expected = targetMorsePerChar[i];
                    const got = userMorseNoSpaces[i] || '?';

                    if (expected && got && expected.length === got.length) {
                        // Same length morse but different symbols — dot/dash confusion
                        const diffs = [];
                        for (let j = 0; j < expected.length; j++) {
                            if (expected[j] !== got[j]) {
                                const pos = this.ordinal(j + 1);
                                if (expected[j] === '.' && got[j] === '-') {
                                    diffs.push(`the ${pos} tap should be a short DOT but you held it too long (it became a dash)`);
                                } else {
                                    diffs.push(`the ${pos} tap should be a long DASH but you released too quickly (it became a dot)`);
                                }
                            }
                        }
                        if (diffs.length > 0) {
                            tips.push(
                                `For letter "${targetChars[i]}" (${expected}): ${diffs.join('; ')}. ` +
                                `Remember: a dot is a quick tap, a dash is about 3 times longer.`
                            );
                        }
                    } else if (expected && got && expected.length !== got.length) {
                        // Different length — wrong number of taps
                        if (got.length < expected.length) {
                            tips.push(
                                `For letter "${targetChars[i]}" (${expected}): you only tapped ${got.length} time${got.length === 1 ? '' : 's'}, ` +
                                `but it needs ${expected.length}. You may have paused too long and the letter was submitted early.`
                            );
                        } else {
                            tips.push(
                                `For letter "${targetChars[i]}" (${expected}): you tapped ${got.length} times, ` +
                                `but it only needs ${expected.length}. You added extra taps.`
                            );
                        }
                    }
                }
            }
        }

        // --- Check 3: Too few letters (not enough input) ---
        if (userCharsNoSpaces.length < targetChars.length && tips.length === 0) {
            const missing = targetChars.length - userCharsNoSpaces.length;
            tips.push(
                `You only typed ${userCharsNoSpaces.length} letter${userCharsNoSpaces.length === 1 ? '' : 's'}, ` +
                `but the target has ${targetChars.length}. You're missing ${missing} letter${missing === 1 ? '' : 's'}. ` +
                `Keep tapping!`
            );
        }

        // --- Check 4: Too many letters and morse doesn't match either ---
        if (userCharsNoSpaces.length > targetChars.length && tips.length === 0) {
            const userAllDots = userMorseNoSpaces.join('');
            const targetAllDots = targetMorsePerChar.join('');

            // Check if the raw dots/dashes are at least similar
            if (userAllDots.length > targetAllDots.length) {
                tips.push(
                    `You typed too many taps overall. Expected "${targetText}" which is ${targetAllDots} ` +
                    `(${targetAllDots.length} taps), but you tapped ${userAllDots.length} times. ` +
                    `You may have added extra dots or dashes.`
                );
            } else {
                tips.push(
                    `You typed ${userCharsNoSpaces.length} letters but only ${targetChars.length} were expected. ` +
                    `You probably paused too long between taps, splitting one letter into two. ` +
                    `Try to keep taps for the same letter close together with short gaps.`
                );
            }
        }

        // --- Fallback ---
        if (tips.length === 0) {
            tips.push(
                `You typed "${userCharsNoSpaces.join('')}" but the answer is "${targetText}". ` +
                `The morse for "${targetText}" is ${targetMorsePerChar.join(' ')}. Have another go!`
            );
        }

        return tips;
    }

    populateReference() {
        const refEl = document.getElementById('morseReference');
        if (!refEl) return;

        // Get unique characters from the exercise content
        const chars = [...new Set(this.targetText.replace(/\s/g, '').split(''))];
        let html = '';
        for (const ch of chars) {
            const morse = MORSE_TABLE[ch];
            if (morse) {
                const visual = morse.split('').map(s =>
                    s === '.' ? '<span style="color: var(--accent-yellow);">&#9679;</span>'
                             : '<span style="color: var(--accent-pink);">&#9644;</span>'
                ).join(' ');
                html += `<div class="ref-row">
                    <span class="ref-char">${ch}</span>
                    <span class="ref-code">${morse}</span>
                    <span>${visual}</span>
                </div>`;
            }
        }
        refEl.innerHTML = html;
    }

    ordinal(n) {
        const s = ['th', 'st', 'nd', 'rd'];
        const v = n % 100;
        return n + (s[(v - 20) % 10] || s[v] || s[0]);
    }

    submit() {
        // Finalize any pending letter
        if (this.currentCharMorse) {
            this.finalizeLetter();
        }
        clearTimeout(this.letterGapTimer);
        clearTimeout(this.wordGapTimer);

        const userText = this.inputChars.filter(c => c !== ' ').join('').trim();
        const targetText = this.targetText.replace(/\s/g, '');

        // Calculate accuracy
        let correct = 0;
        const maxLen = Math.max(userText.length, targetText.length);
        if (maxLen === 0) return;

        for (let i = 0; i < maxLen; i++) {
            if (userText[i] && targetText[i] && userText[i] === targetText[i]) {
                correct++;
            }
        }
        const accuracy = Math.round((correct / targetText.length) * 100);

        // Calculate WPM (standard: 1 word = 5 chars)
        const elapsed = (Date.now() - this.startTime) / 1000 / 60; // minutes
        const wpm = elapsed > 0 ? Math.round((targetText.length / 5) / elapsed) : 0;

        // Score = accuracy weighted + speed bonus
        let score = Math.round((accuracy / 100) * this.exercise.points);
        if (accuracy >= 80 && wpm > 5) {
            score += Math.min(Math.round(wpm / 2), this.exercise.points);
        }

        // Update stats display
        document.getElementById('statAccuracy').textContent = accuracy + '%';
        document.getElementById('statWpm').textContent = wpm;
        document.getElementById('statScore').textContent = score;

        // Generate diagnostic feedback for incorrect answers
        let localFeedback = '';
        let isCorrect = accuracy >= 80;

        if (accuracy === 100) {
            localFeedback = 'Perfect! Flawless transmission!';
        } else if (accuracy >= 80) {
            localFeedback = 'Great job! Almost perfect!';
        } else {
            const tips = this.diagnose(this.inputChars, this.inputMorseChars, this.targetText);
            localFeedback = tips.join('\n\n');
        }

        // Show feedback immediately
        const fb = document.getElementById('feedback');
        fb.innerHTML = localFeedback.replace(/\n\n/g, '<br><br>');
        fb.className = 'feedback show ' + (isCorrect ? 'correct' : 'incorrect');

        // Save to server (server feedback will update if it arrives)
        fetch('/morse/api/progress.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save',
                exercise_id: this.exercise.id,
                accuracy,
                wpm,
                score,
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (data.best_score !== undefined) {
                    document.getElementById('statBest').textContent = data.best_score;
                    if (data.attempts !== undefined) {
                        document.getElementById('statAttempts').textContent = data.attempts;
                    }
                }
                // For correct answers, use the server's encouraging message
                if (isCorrect && data.feedback) {
                    fb.innerHTML = data.feedback;
                }
            }
        })
        .catch(() => {});
    }

    reset() {
        this.currentCharMorse = '';
        this.inputChars = [];
        this.inputMorseChars = [];
        this.startTime = null;
        this.isPressing = false;
        this.pressStart = null;
        clearTimeout(this.letterGapTimer);
        clearTimeout(this.wordGapTimer);

        document.getElementById('morseInput').innerHTML = '<span style="color: var(--text-muted); font-size: 1rem;">Start tapping...</span>';
        document.getElementById('inputDisplay').classList.remove('active');
        document.getElementById('tapArea').classList.remove('pressing');
        document.getElementById('statAccuracy').textContent = '-';
        document.getElementById('statWpm').textContent = '-';
        document.getElementById('statScore').textContent = '-';

        const fb = document.getElementById('feedback');
        fb.className = 'feedback';
        fb.textContent = '';

        const btn = document.getElementById('btnSubmit');
        if (btn) btn.style.display = 'none';
    }
}

// ============================================
// INIT
// ============================================

let practice = null;

document.addEventListener('DOMContentLoaded', () => {
    if (window.EXERCISE) {
        practice = new MorsePractice();
    }
});

function resetExercise() {
    if (practice) practice.reset();
}

function submitExercise() {
    if (practice) practice.submit();
}
