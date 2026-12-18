// TIPIcms 3.1.0: biblioteka mediów Content Buildera (nie legacy imgbrowser.php).

CKEDITOR.plugins.add('imageuploader', {
    init: function (editor) {
        var browseUrl = window.TIPI_CKEDITOR_MEDIA_BROWSER_URL || '';
        if (browseUrl === '') {
            var path = window.location.pathname || '';
            var match = path.match(/^(\/[^/]+)\//);
            if (match) {
                browseUrl = match[1] + '/settings/ckeditor-media-browser';
            }
        }
        if (browseUrl !== '') {
            editor.config.filebrowserBrowseUrl = browseUrl;
        }
    }
});
