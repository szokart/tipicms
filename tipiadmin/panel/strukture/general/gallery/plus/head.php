<?php
global $parameters;
if (($parameters[1] ?? null) === 'image'): ?>
<style>
.fileupload-progress:not([hidden]) { display: block; opacity: 1; }
#fileupload .files img { width: 96px; height: 72px; object-fit: cover; }
#fileupload .files td { vertical-align: middle; }
</style>
<?php endif; ?>
