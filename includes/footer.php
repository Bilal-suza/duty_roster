<?php
// ============================================================
//  includes/footer.php
//  Footer ya mfumo — inajumuisha scripts zote
//  Inatumika kwenye pages zote za dashboard
// ============================================================
?>

    </div><!-- end page-content -->
    </div><!-- end main-content -->
</div><!-- end app-wrapper -->

<!-- ========== SCRIPTS ========== -->

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Layout JS — sidebar collapse na interactions zote za layout -->
<script src="<?= BASE_URL ?>/assets/js/layout.js"></script>

<!-- Page-specific scripts zinaongezwa kutoka kwa page husika -->
<?php if (isset($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
        <script src="<?= BASE_URL ?>/assets/js/<?= $script ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Inline scripts kutoka page husika -->
<?php if (isset($inlineScript)): ?>
    <script><?= $inlineScript ?></script>
<?php endif; ?>

</body>
</html>
