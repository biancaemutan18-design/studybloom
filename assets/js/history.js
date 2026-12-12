/**
 * history.js - asks before deleting a session, because it cannot be undone.
 */
document.querySelectorAll('.delete-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm('Delete this study session? You cannot undo this.')) {
            event.preventDefault();
        }
    });
});
