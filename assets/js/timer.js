/**
 * timer.js - makes the study timer work.
 *
 * The main idea: the variables in section 2 describe the timer (its "state").
 * Buttons change the state, then render() updates the page to match it.
 */

// ===== 1. Settings =====

// Change this to 1000 while testing, so that each "minute" lasts one second.
const MILLISECONDS_PER_MINUTE = 60 * 1000;

const MINIMUM_STUDY_MINUTES = 5;
const ORIGINAL_PAGE_TITLE = document.title;

// ===== 2. Timer state =====

let status = 'idle';     // 'idle', 'running' or 'paused'
let phase = 'study';     // 'study' or 'break'
let totalTime = 0;       // Full length of this phase, in milliseconds
let remainingTime = 0;   // Time left, in milliseconds
let endsAt = 0;          // The clock time when a running timer reaches zero
let studyStartedAt = null;
let intervalId = null;
let audioContext = null;
let unsavedSessions = []; // Finished sessions the server has not saved yet
let isSaving = false;

// ===== 3. Page elements =====

const timerCard = document.querySelector('.timer-card');
const typeText = document.querySelector('#timer-type');
const timeText = document.querySelector('#timer-time');
const phaseText = document.querySelector('#timer-phase');
const progressRing = document.querySelector('#ring-progress');
const messageText = document.querySelector('#timer-message');
const saveMessageText = document.querySelector('#save-message');
const retryButton = document.querySelector('#retry-button');

const startButton = document.querySelector('#start-button');
const pauseButton = document.querySelector('#pause-button');
const resumeButton = document.querySelector('#resume-button');
const resetButton = document.querySelector('#reset-button');
const completeButton = document.querySelector('#complete-button');

const setupForm = document.querySelector('#timer-setup');
const typeInputs = document.querySelectorAll('input[name="session_type"]');
const customStudyInput = document.querySelector('#custom-study');
const customBreakInput = document.querySelector('#custom-break');
const subjectInput = document.querySelector('#subject');

// ===== 4. Reading the user's choices =====

/** Returns the chosen session type and its study and break minutes. */
function getChosenSession() {
    const input = document.querySelector('input[name="session_type"]:checked');
    const isCustom = input.value === 'custom';

    return {
        type: input.value,
        label: isCustom ? 'Custom' : input.dataset.label,
        studyMinutes: Number(isCustom ? customStudyInput.value : input.dataset.study),
        breakMinutes: Number(isCustom ? customBreakInput.value : input.dataset.break),
    };
}

// ===== 5. Updating the page =====

/** Turns milliseconds into "MM:SS". */
function formatTime(milliseconds) {
    const totalSeconds = Math.ceil(milliseconds / 1000);
    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;

    // padStart adds a zero in front of single digits: "5" becomes "05".
    return String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
}

/** Makes the page match the current state. Every change ends by calling this. */
function render() {
    const session = getChosenSession();
    const isIdle = status === 'idle';
    const isBreak = phase === 'break';

    // Clock and ring
    timeText.textContent = formatTime(remainingTime);
    typeText.textContent = session.label;
    phaseText.textContent = (isBreak ? 'Break time' : 'Study time') + (status === 'paused' ? ', paused' : '');
    progressRing.style.strokeDashoffset = 100 - (remainingTime / totalTime) * 100;
    timerCard.classList.toggle('is-break', isBreak);

    // Buttons
    startButton.hidden = !isIdle;
    startButton.textContent = isBreak ? 'Start break' : 'Start';
    pauseButton.hidden = status !== 'running';
    resumeButton.hidden = status !== 'paused';
    resetButton.textContent = isBreak ? 'Skip break' : 'Reset';
    resetButton.disabled = isIdle && !isBreak;
    completeButton.hidden = isBreak;
    completeButton.disabled = isIdle;

    // The session type can only change before a study session starts.
    const isLocked = !isIdle || isBreak;
    typeInputs.forEach((input) => {
        input.disabled = isLocked;
    });
    customStudyInput.disabled = isLocked || session.type !== 'custom';
    customBreakInput.disabled = isLocked || session.type !== 'custom';

    // Show the time in the browser tab while the timer is active.
    document.title = isIdle ? ORIGINAL_PAGE_TITLE : formatTime(remainingTime) + ' - ' + phaseText.textContent;
}

function showMessage(text) {
    messageText.textContent = text;
}

// ===== 6. The countdown =====

/** Prepares a full study or break phase without starting it. */
function preparePhase(newPhase) {
    const session = getChosenSession();
    const minutes = newPhase === 'break' ? session.breakMinutes : session.studyMinutes;

    stopTicking();
    status = 'idle';
    phase = newPhase;
    totalTime = minutes * MILLISECONDS_PER_MINUTE;
    remainingTime = totalTime;
    render();
}

function startTicking() {
    status = 'running';
    endsAt = Date.now() + remainingTime;
    intervalId = setInterval(tick, 250);
    render();
}

function stopTicking() {
    clearInterval(intervalId);
    intervalId = null;
}

/**
 * Runs four times per second while the timer is running.
 * It compares clock times instead of counting ticks, because browsers
 * slow down setInterval in background tabs.
 */
function tick() {
    remainingTime = Math.max(0, endsAt - Date.now());

    if (remainingTime > 0) {
        render();
    } else if (phase === 'study') {
        finishStudy(new Date(endsAt));
    } else {
        finishBreak();
    }
}

// ===== 7. What each button does =====

function startTimer() {
    // reportValidity() shows the browser's own message beside an invalid field.
    if (phase === 'study' && !setupForm.reportValidity()) {
        return;
    }

    if (phase === 'study') {
        studyStartedAt = new Date();
    }

    if (unsavedSessions.length === 0) {
        saveMessageText.textContent = '';
    }

    prepareSound();
    showMessage('');
    startTicking();
    pauseButton.focus(); // Start is now hidden, so move keyboard focus to Pause.
}

function pauseTimer() {
    tick(); // Get the exact remaining time first.

    if (status !== 'running') {
        return; // The timer reached zero at the same moment.
    }

    stopTicking();
    status = 'paused';
    showMessage('');
    render();
    resumeButton.focus();
}

function resumeTimer() {
    showMessage('');
    startTicking();
    pauseButton.focus();
}

function resetTimer() {
    showMessage(phase === 'study' ? 'Timer reset. That session was not counted.' : '');
    preparePhase('study');
    startButton.focus();
}

/** Ends a study session early, counting only the minutes actually studied. */
function completeEarly() {
    if (status === 'running') {
        tick();
    }

    if (phase !== 'study' || status === 'idle') {
        return; // The session has already finished, so do not record it twice.
    }

    if (getStudiedMinutes() < MINIMUM_STUDY_MINUTES) {
        showMessage('Study for at least ' + MINIMUM_STUDY_MINUTES + ' minutes to complete a session.');
        return;
    }

    finishStudy(new Date());
    startButton.focus();
}

// ===== 8. Finishing =====

/** Whole minutes studied so far. Paused time is not included. */
function getStudiedMinutes() {
    return Math.floor((totalTime - remainingTime) / MILLISECONDS_PER_MINUTE);
}

function finishStudy(endTime) {
    const session = getChosenSession();
    const finishedSession = {
        sessionType: session.type,
        subject: subjectInput.value.trim(),
        startedAt: toSeconds(studyStartedAt),
        endedAt: toSeconds(endTime),
        durationMinutes: getStudiedMinutes(),
        clientToken: createToken(),
    };

    // Leave the study phase BEFORE saving, so this session cannot finish twice.
    preparePhase('break');
    unsavedSessions.push(finishedSession);
    saveSessions();
    playChime();
    showMessage('Well done! You studied for ' + finishedSession.durationMinutes
        + ' minutes. Time for a ' + session.breakMinutes + '-minute break.');
}

function finishBreak() {
    preparePhase('study');
    playChime();
    showMessage('Your break is over. Ready for another session?');
}

// ===== 9. Saving to the database =====

/** PHP counts time in seconds, JavaScript in milliseconds. */
function toSeconds(date) {
    return Math.floor(date.getTime() / 1000);
}

/** Creates a random ID. The database uses it to reject the same session twice. */
function createToken() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));

    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
}

/** Sends every unsaved session to PHP. If one fails, it stays in the list to try again. */
async function saveSessions() {
    if (isSaving) {
        return; // The loop below is already working through the list.
    }

    isSaving = true;
    retryButton.hidden = true;
    saveMessageText.textContent = 'Saving...';

    try {
        while (unsavedSessions.length > 0) {
            // await pauses this function until PHP answers. The timer keeps running.
            const response = await fetch('../actions/save_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(unsavedSessions[0]),
            });
            const answer = await response.json();

            saveMessageText.textContent = answer.message;

            // 422 means the details are invalid, so trying again would never work.
            if (!response.ok && response.status !== 422) {
                break;
            }

            unsavedSessions.shift(); // Remove the first session from the list.
        }
    } catch (error) {
        console.error(error);
        saveMessageText.textContent = 'The session could not be saved. Check your connection and try again.';
    }

    isSaving = false;
    retryButton.hidden = unsavedSessions.length === 0;
}

// ===== 10. Sound =====

/** Browsers only allow sound after a click, so the Start button calls this. */
function prepareSound() {
    if (audioContext === null) {
        audioContext = new AudioContext();
    }
}

/** Plays two soft notes. */
function playChime() {
    const now = audioContext.currentTime;

    [523, 659].forEach((frequency, index) => {
        const noteStart = now + index * 0.35;
        const oscillator = audioContext.createOscillator();
        const volume = audioContext.createGain();

        oscillator.frequency.value = frequency;
        volume.gain.setValueAtTime(0.2, noteStart);
        volume.gain.exponentialRampToValueAtTime(0.001, noteStart + 1.2);

        oscillator.connect(volume).connect(audioContext.destination);
        oscillator.start(noteStart);
        oscillator.stop(noteStart + 1.2);
    });
}

// ===== 11. Events: connect the page to the functions above =====

startButton.addEventListener('click', startTimer);
pauseButton.addEventListener('click', pauseTimer);
resumeButton.addEventListener('click', resumeTimer);
resetButton.addEventListener('click', resetTimer);
completeButton.addEventListener('click', completeEarly);
retryButton.addEventListener('click', saveSessions);

// Choosing another type or typing custom minutes updates the clock.
setupForm.addEventListener('input', (event) => {
    if (event.target !== subjectInput && status === 'idle' && phase === 'study') {
        render(); // Turns the custom fields on or off first, so they can be checked.

        if (setupForm.checkValidity()) {
            preparePhase('study');
        }
    }
});

// Pressing Enter in a field would normally reload the page and lose the timer.
setupForm.addEventListener('submit', (event) => event.preventDefault());

// Ask before leaving during a study session, or while a session is still unsaved.
window.addEventListener('beforeunload', (event) => {
    const isStudying = phase === 'study' && status !== 'idle';

    if (isStudying || unsavedSessions.length > 0) {
        event.preventDefault();
    }
});

// Show the chosen session when the page opens.
preparePhase('study');
