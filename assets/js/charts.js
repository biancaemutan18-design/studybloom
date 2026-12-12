/**
 * charts.js - draws the bar charts and shows the activity calendar's details.
 * PHP puts the numbers in each canvas's data-labels and data-minutes.
 */

// ===== 1. Helpers =====

/** Reads a color from style.css, so the charts always match the website. */
function getCssColor(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

/** 90 -> "1h 30m". The same rule as formatMinutes() in functions.php. */
function formatMinutes(totalMinutes) {
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    if (hours === 0) {
        return minutes + 'm';
    }

    return minutes === 0 ? hours + 'h' : hours + 'h ' + minutes + 'm';
}

// ===== 2. Bar charts =====

function drawBarChart(canvas) {
    const minutes = JSON.parse(canvas.dataset.minutes);

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: JSON.parse(canvas.dataset.labels),
            datasets: [{
                data: minutes.map((value) => value / 60), // The axis shows hours.
                backgroundColor: getCssColor('--color-chart'),
                hoverBackgroundColor: getCssColor('--color-primary-dark'),
                borderRadius: 4,
                maxBarThickness: 24,
            }],
        },
        options: {
            maintainAspectRatio: false, // Fill the height that CSS gives the .chart box.
            animation: false,
            interaction: { mode: 'index', intersect: false }, // Pointing near a bar is enough.
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: getCssColor('--color-border') },
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: 1,
                    grid: { color: getCssColor('--color-border') },
                    border: { display: false },
                    ticks: { maxTicksLimit: 5, callback: (hours) => hours + 'h' },
                },
            },
            plugins: {
                legend: { display: false }, // One set of bars: the title already explains it.
                tooltip: {
                    displayColors: false,
                    callbacks: { label: (item) => formatMinutes(minutes[item.dataIndex]) },
                },
            },
        },
    });
}

async function drawAllCharts() {
    const canvases = document.querySelectorAll('.chart canvas');

    if (canvases.length === 0) {
        return; // A new user has no charts yet.
    }

    // Without internet, Chart.js cannot load. Show the tables instead.
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.chart').forEach((chart) => {
            chart.hidden = true;
        });
        document.querySelectorAll('.analytics-grid details').forEach((details) => {
            details.open = true;
        });
        return;
    }

    await document.fonts.ready; // Wait for our font, or the labels use a different one.

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 13;
    Chart.defaults.color = getCssColor('--color-muted');

    canvases.forEach(drawBarChart);
}

// ===== 3. Activity calendar =====

/** One listener on the whole calendar is enough: the event says which day was touched. */
function showDayDetails(event) {
    const details = event.target.dataset.details;

    if (details !== undefined) {
        document.querySelector('#calendar-details').textContent = details;
    }
}

const calendar = document.querySelector('.calendar');

if (calendar !== null) {
    calendar.addEventListener('mouseover', showDayDetails);
    calendar.addEventListener('click', showDayDetails); // For touch screens.
}

drawAllCharts();
