<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
?>
<?php if (is_logged_in()): ?>
        </main>
    </div>
</div>
<?php else: ?>
    </div>
</main>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.setTimeout(() => {
    document.querySelectorAll('.toast-card').forEach((toast) => {
        toast.classList.add('toast-hide');
        window.setTimeout(() => toast.remove(), 500);
    });
}, 4500);
</script>
</body>
</html>
