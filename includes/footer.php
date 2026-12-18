<?php $layout = $layout ?? 'public'; $extraJs = $extraJs ?? []; ?>
<?php if ($layout === 'app'): ?>
  </div><!-- /app-content -->
</div><!-- /app-main -->
<?php endif; ?>
<script>window.FLASH = <?= json_encode(flash(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>; window.CSRF = <?= json_encode(csrf_token()) ?>;</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/validation.js"></script>
<?php foreach ($extraJs as $js): ?><script src="assets/js/<?= e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
