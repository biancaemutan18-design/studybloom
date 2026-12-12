<?php
/**
 * includes/icons.php - the website's icons, drawn with SVG.
 *
 * Usage: <?= icon('flame') ?>
 * The icons use currentColor, so each one takes the color of the text around it.
 */
function icon(string $name): string
{
    $shapes = [
        'dashboard' => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
        'timer'     => '<circle cx="12" cy="13" r="7.5"/><path d="M12 9v4l2.5 2M9.5 2.5h5"/>',
        'history'   => '<path d="M5 6h14M5 12h14M5 18h9"/>',
        'analytics' => '<path d="M6 20v-6M12 20V4M18 20v-9"/>',
        'settings'  => '<path d="M4 7h8M18 7h2M4 17h2M12 17h8"/><circle cx="15" cy="7" r="2.5"/><circle cx="9" cy="17" r="2.5"/>',
        'flame'     => '<path d="M12 3c.5 3.5 5.5 5.5 5.5 10.5a5.5 5.5 0 0 1-11 0c0-2 1-3.5 2-4.5.3 1.5 1 2.3 2 2.5C10 8.5 10.5 5.5 12 3z"/>',
    ];

    // aria-hidden: screen readers skip the icon, because text always sits beside it.
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' . $shapes[$name] . '</svg>';
}
