<script>
(function () {
    'use strict';
    if (!window.CKEDITOR) {
        return;
    }
    var browseUrl = window.TIPI_CKEDITOR_MEDIA_BROWSER_URL || '';
    if (browseUrl === '') {
        var path = window.location.pathname || '';
        var match = path.match(/^(\/[^/]+)\//);
        if (match) {
            browseUrl = match[1] + '/settings/ckeditor-media-browser';
        }
    }
    if (browseUrl !== '') {
        CKEDITOR.config.filebrowserBrowseUrl = browseUrl;
    }
})();
</script>
