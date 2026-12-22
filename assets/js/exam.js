// exam.js - countdown timer, question navigation and submit confirmation

// ---------- Elements we need ----------
var examForm = document.getElementById('exam-form');
var timerBox = document.getElementById('timer');
var timerText = document.getElementById('timer-text');
var autoSubmitField = document.getElementById('auto-submit');
var submitButton = document.getElementById('submit-btn');
var answeredCount = document.getElementById('answered-count');
var questionCards = document.querySelectorAll('.question-card');

// ---------- Timer ----------
// PHP calculates the seconds left from the start time saved in the database.
// We turn it into an "end time" so the display stays accurate even if the tab is slow.
var secondsAtLoad = parseInt(timerBox.getAttribute('data-remaining'), 10);
var endTime = Date.now() + secondsAtLoad * 1000;
var alreadySubmitting = false;
var timerId = null;

// Add a leading zero: 5 becomes "05"
function twoDigits(number) {
    if (number < 10) {
        return '0' + number;
    }
    return String(number);
}

// Turn seconds into "MM:SS" (or "H:MM:SS" when there is at least one hour)
function formatTime(totalSeconds) {
    var hours = Math.floor(totalSeconds / 3600);
    var minutes = Math.floor((totalSeconds % 3600) / 60);
    var seconds = totalSeconds % 60;

    if (hours > 0) {
        return hours + ':' + twoDigits(minutes) + ':' + twoDigits(seconds);
    }
    return twoDigits(minutes) + ':' + twoDigits(seconds);
}

// Send the exam when the time is over
function submitBecauseTimeIsUp() {
    alreadySubmitting = true;
    clearInterval(timerId);
    timerText.textContent = '00:00';
    autoSubmitField.value = '1';          // tells PHP the timer sent the exam
    submitButton.disabled = true;
    examForm.submit();
}

// Runs every second
function updateTimer() {
    var secondsLeft = Math.round((endTime - Date.now()) / 1000);

    if (secondsLeft <= 0) {
        submitBecauseTimeIsUp();
        return;
    }

    timerText.textContent = formatTime(secondsLeft);

    // Change the color when time is almost over
    if (secondsLeft <= 60) {
        timerBox.className = 'exam-timer timer-danger';
    } else if (secondsLeft <= 300) {
        timerBox.className = 'exam-timer timer-warning';
    }
}

updateTimer();
timerId = setInterval(updateTimer, 1000);

// ---------- Question navigation panel ----------
// Colors the numbered buttons of answered questions and updates the counter
function updateProgress() {
    var answered = 0;

    for (var i = 0; i < questionCards.length; i++) {
        var navButton = document.getElementById('nav-' + (i + 1));
        var selected = questionCards[i].querySelector('input:checked');

        if (selected) {
            answered++;
            navButton.classList.add('answered');
        } else {
            navButton.classList.remove('answered');
        }
    }
    answeredCount.textContent = answered;
}

// Update whenever the student selects or changes an answer
var radioButtons = document.querySelectorAll('input[type="radio"]');
for (var i = 0; i < radioButtons.length; i++) {
    radioButtons[i].addEventListener('change', updateProgress);
}
updateProgress();   // also run once, in case the browser restored selected answers

// ---------- Submit confirmation ----------
examForm.addEventListener('submit', function (event) {
    // The timer already confirmed for the student
    if (alreadySubmitting) {
        return;
    }

    var unanswered = questionCards.length - parseInt(answeredCount.textContent, 10);
    var message = 'Submit your exam now? You cannot change your answers after submitting.';
    if (unanswered > 0) {
        message = 'You have ' + unanswered + ' unanswered question(s). ' + message;
    }

    if (!confirm(message)) {
        event.preventDefault();
        return;
    }

    // Stop a second click from sending the exam twice
    alreadySubmitting = true;
    clearInterval(timerId);
    submitButton.disabled = true;
});
