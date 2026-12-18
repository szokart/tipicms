<!-- CK Editor -->
<script src="<?php echo framework::getFi('ckeditor.js', 'plugins/ckeditor'); ?>"></script>
<?php include __DIR__ . '/ckeditor-media-config.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof CKEDITOR !== 'undefined' && document.getElementById('editor') && !CKEDITOR.instances.editor) {
        var editorOptions = {extraPlugins: 'imageuploader'};
        if (window.TIPI_CKEDITOR_MEDIA_BROWSER_URL) {
            editorOptions.filebrowserBrowseUrl = window.TIPI_CKEDITOR_MEDIA_BROWSER_URL;
        }
        CKEDITOR.replace('editor', editorOptions);
    }
});
</script>
