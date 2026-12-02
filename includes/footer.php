<?php
$mensajesFlash = tomar_flash();
$cargarEditor = $cargarEditor ?? false;
?>
    </main>

    <footer>
        <div class="container">
            <a class="navbar-brand" href="<?= e(url('index.html')) ?>">F1 <span>APEX</span></a>
            <p>Velocidad, tecnología y pasión por el automovilismo.</p>
            <p>Proyecto académico F1 Apex · 2026</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if ($cargarEditor) { ?>
        <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <?php } ?>
    <?php if ($mensajesFlash) { ?>
        <script>window.FLASH = <?= json_encode($mensajesFlash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <?php } ?>
    <script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
