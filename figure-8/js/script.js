const GRID_SIZE = 9;
const TOTAL_CARDS = GRID_SIZE * GRID_SIZE; // 81 cards
const INITIAL_TIME = 60; // 60 seconds start
const TIME_BONUS = 3;   // +3s per match

const cardGrid = document.getElementById('cardGrid');
const scoreElement = document.getElementById('score');
const messageElement = document.getElementById('message');
const winModal = document.getElementById('winModal');
const leaderboardModal = document.getElementById('leaderboardModal');
const timerDisplay = document.getElementById('timerDisplay');
const timerStatBox = document.getElementById('timerStatBox');
const matchesStatBox = document.getElementById('matchesStatBox');

let timerInterval;
let timeRemaining = INITIAL_TIME;
let selectedCards = [];
let score = 0;
let isProcessing = false;

// Value pool strictly containing numbers that form pairs totaling 8
const VALUE_POOL = [1, 7, 2, 6, 3, 5, 4, 4, "★"];

// List of fun match emojis to trigger in the finish-bar
const MATCH_EMOJIS = ['🎉', '🔥', '⭐', '⚡', '✨', '🎯', '🥳', '🚀', '💥', '💎'];

/**
 * Seeded PRNG for Daily Challenge
 */
function getDailySeed() {
    const today = new Date();
    return today.getFullYear() * 10000 + (today.getMonth() + 1) * 100 + today.getDate();
}

function seededRandom(seed) {
    return function () {
        let t = seed += 0x6D2B79F5;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/**
 * Timer Functions
 */
function formatTime(totalSeconds) {
    const minutes = Math.floor(Math.max(0, totalSeconds) / 60);
    const seconds = Math.max(0, totalSeconds) % 60;
    const pad = (num) => num.toString().padStart(2, '0');
    return `${pad(minutes)}:${pad(seconds)}`;
}

function updateTimer() {
    timeRemaining--;
    if (timerDisplay) timerDisplay.textContent = formatTime(timeRemaining);

    if (timeRemaining <= 0) {
        endGame();
    }
}

function startTimer() {
    stopTimer();
    timeRemaining = INITIAL_TIME;
    if (timerDisplay) timerDisplay.textContent = formatTime(timeRemaining);
    timerInterval = setInterval(updateTimer, 1000);
}

function stopTimer() {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
}

/**
 * Floating Animations (Score & Emojis)
 */
function showFloatingText(text, containerElement) {
    if (!containerElement) return;
    const floatEl = document.createElement('div');
    floatEl.className = 'floating-float';
    floatEl.textContent = text;
    floatEl.style.top = '-15px';
    floatEl.style.right = '10px';

    containerElement.appendChild(floatEl);

    setTimeout(() => {
        if (floatEl.parentNode) floatEl.parentNode.removeChild(floatEl);
    }, 800);
}

function triggerEmojiPop() {
    const container = document.getElementById('emojiContainer');
    if (!container) return;

    const emojiEl = document.createElement('div');
    emojiEl.className = 'match-emoji';

    // Pick a random emoji from the pool
    emojiEl.textContent = MATCH_EMOJIS[Math.floor(Math.random() * MATCH_EMOJIS.length)];

    container.appendChild(emojiEl);

    setTimeout(() => {
        if (emojiEl.parentNode) emojiEl.parentNode.removeChild(emojiEl);
    }, 800);
}

function addBonusTime(seconds) {
    // Add seconds directly with no upper limit cap
    timeRemaining += seconds;

    if (timerDisplay) {
        timerDisplay.textContent = formatTime(timeRemaining);
        timerDisplay.classList.remove('time-gain');
        void timerDisplay.offsetWidth;
        timerDisplay.classList.add('time-gain');
    }

    showFloatingText(`+${seconds}s`, timerStatBox);
}

/**
 * Dynamic Card Generator for Endless Play
 */
function getRandomCardValue() {
    return VALUE_POOL[Math.floor(Math.random() * VALUE_POOL.length)];
}

function generateInitialCardValues() {
    let values = [];

    for (let i = 0; i < 10; i++) {
        values.push(1, 7, 2, 6, 3, 5, 4, 4);
    }
    values.push("★");

    const seed = getDailySeed();
    const rng = seededRandom(seed);

    for (let i = values.length - 1; i > 0; i--) {
        const j = Math.floor(rng() * (i + 1));
        [values[i], values[j]] = [values[j], values[i]];
    }

    return values;
}

function handleCardClick(event) {
    if (isProcessing || timeRemaining <= 0) return;

    const cardElement = event.currentTarget;
    const cardId = cardElement.dataset.id;
    const cardValue = cardElement.dataset.value;

    if (cardValue === "★") {
        messageElement.textContent = "Bonus Star! +3 Seconds!";
        addBonusTime(TIME_BONUS);
        triggerEmojiPop();
        respawnCard(cardElement);
        return;
    }

    if (selectedCards.some(c => c.id === cardId)) {
        cardElement.classList.remove('selected');
        selectedCards = selectedCards.filter(c => c.id !== cardId);
        messageElement.textContent = "Card deselected.";
        return;
    }

    cardElement.classList.add('selected');
    selectedCards.push({ id: cardId, value: parseInt(cardValue), element: cardElement });

    if (selectedCards.length === 1) {
        messageElement.textContent = `Selected ${cardValue}. Find a card that sums to 8!`;
    }

    if (selectedCards.length === 2) {
        isProcessing = true;
        checkForMatch();
    }
}

function respawnCard(cardElement) {
    const newValue = getRandomCardValue();
    cardElement.classList.remove('selected', 'mismatch');
    cardElement.dataset.value = newValue;
    cardElement.textContent = newValue;

    cardElement.classList.remove('card-respawn');
    void cardElement.offsetWidth;
    cardElement.classList.add('card-respawn');
}

function checkForMatch() {
    const [card1, card2] = selectedCards;

    const isMatch = (card1.value + card2.value === 8);

    if (isMatch) {
        score++;
        if (scoreElement) scoreElement.textContent = score;

        showFloatingText('+1', matchesStatBox);
        addBonusTime(TIME_BONUS);
        triggerEmojiPop(); // Trigger emoji pop animation in finish-bar

        messageElement.textContent = `MATCH! ${card1.value} + ${card2.value} = 8 (+3s)!`;

        setTimeout(() => {
            respawnCard(card1.element);
            respawnCard(card2.element);
            selectedCards = [];
            isProcessing = false;
        }, 300);

    } else {
        messageElement.textContent = "Not a match! Cards must sum to 8.";
        selectedCards.forEach(card => card.element.classList.add('mismatch'));

        setTimeout(() => {
            selectedCards.forEach(card => {
                card.element.classList.remove('selected', 'mismatch');
            });
            selectedCards = [];
            isProcessing = false;
        }, 600);
    }
}

/**
 * End Game & Modal Control
 */
function endGame() {
    stopTimer();

    // Preserve the current score before DOM manipulation
    const finalScore = score;

    const finalDisplay = document.getElementById('finalTimeDisplay');
    if (finalDisplay) {
        finalDisplay.textContent = `${finalScore} ${finalScore === 1 ? 'Pair' : 'Pairs'}`;
    }

    if (winModal) {
        winModal.style.display = 'flex';
        winModal.classList.add('active');
    }

    // Submit final score
    fetch('../save_score.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ score: finalScore })
    })
        .then(res => res.json())
        .then(data => {
            if (data && data.success && data.new_record) {
                const notice = document.getElementById('highScoreNotice');
                if (notice) notice.style.display = 'block';

                const recordDisplay = document.querySelector('#leaderboardModal strong');
                if (recordDisplay) {
                    recordDisplay.textContent = `${data.high_score} Pairs`;
                }
            }
        })
        .catch(err => console.error('Score save error:', err));
}

function openLeaderboard() {
    if (leaderboardModal) {
        leaderboardModal.style.display = 'flex';
        leaderboardModal.classList.add('active');
    }
}

function closeLeaderboard() {
    if (leaderboardModal) {
        leaderboardModal.style.display = 'none';
        leaderboardModal.classList.remove('active');
    }
}

function newGame() {
    if (cardGrid) cardGrid.innerHTML = '';
    selectedCards = [];
    score = 0;
    isProcessing = false;
    if (scoreElement) scoreElement.textContent = score;
    if (messageElement) messageElement.textContent = "Endless Mode! Find pairs that sum to 8.";

    if (winModal) {
        winModal.style.display = 'none';
        winModal.classList.remove('active');
    }

    const notice = document.getElementById('highScoreNotice');
    if (notice) notice.style.display = 'none';

    startTimer();

    const values = generateInitialCardValues();

    values.forEach((value, index) => {
        const card = document.createElement('div');
        const cardId = `card-${index}`;

        card.className = 'card';
        card.textContent = value;
        card.dataset.id = cardId;
        card.dataset.value = value;

        card.addEventListener('click', handleCardClick);
        if (cardGrid) cardGrid.appendChild(card);
    });
}

// Attach functions to global scope
window.openLeaderboard = openLeaderboard;
window.closeLeaderboard = closeLeaderboard;
window.newGame = newGame;
window.endGame = endGame;

window.addEventListener('DOMContentLoaded', () => {
    newGame();

    const resetBtn = document.getElementById('resetButton');
    if (resetBtn) resetBtn.addEventListener('click', newGame);

    const finishBtn = document.getElementById('finishButton');
    if (finishBtn) finishBtn.addEventListener('click', endGame);
});