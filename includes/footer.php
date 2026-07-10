        </main>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<?php if (!empty($extraScripts)) foreach ($extraScripts as $s): ?>
<script src="<?= APP_URL ?>/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
