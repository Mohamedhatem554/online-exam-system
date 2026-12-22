<?php
// Bottom of every page: closes the layout and loads the JavaScript files.
// A page can add its own scripts with: $extra_scripts = ['/assets/js/exam.js'];
if (!isset($no_navbar)) { $no_navbar = false; }
?>
<?php if (!$no_navbar): ?>
</main>
<footer class="app-footer text-center small py-3">Online Exam System &ndash; Web Development practical project</footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php
if (!empty($extra_scripts)) {
    foreach ($extra_scripts as $script) {
        echo '<script src="' . BASE_URL . e($script) . '"></script>' . "\n";
    }
}
?>
</body>
</html>
