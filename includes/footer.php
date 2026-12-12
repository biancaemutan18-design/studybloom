<?php
/**
 * includes/footer.php - closes everything that header.php opened.
 *
 * A page that needs JavaScript sets this variable BEFORE including this file:
 *     $pageScripts - a list of files in assets/js, such as ['timer.js']
 */
?>
        </main>
    </div>

    <?php foreach ($pageScripts ?? [] as $script): ?>
        <script src="../assets/js/<?= htmlspecialchars($script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
