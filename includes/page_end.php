</div><!-- end page-content -->
    </div><!-- end main-content -->
</div><!-- end app-wrapper -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Layout JS -->
<script src="<?= BASE_URL ?>/assets/js/layout.js"></script>
<!-- Tables & Forms JS -->
<script src="<?= BASE_URL ?>/assets/js/tables.js"></script>
<?php if (isset($extraScripts)): foreach ($extraScripts as $s): ?>
<script src="<?= BASE_URL ?>/assets/js/<?= $s ?>"></script>
<?php endforeach; endif; ?>
<?php if (isset($inlineScript)): ?>
<script><?= $inlineScript ?></script>
<?php endif; ?>
</body>
</html>
