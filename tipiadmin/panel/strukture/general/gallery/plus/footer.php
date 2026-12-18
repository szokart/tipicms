<?php
global $parameters;
if (($parameters[1] ?? null) === 'image'): ?>
<script src="<?php echo framework::getFi('gallery-upload-2.9.2.js', 'dist/js'); ?>"></script>
<?php endif; ?>
