/* Extracted from settings/vouchereditor.php (Phase 5 batch 5).
 *
 * The legacy inline script looked up #MikhmonSession (which no longer exists in
 * the admin shell) and therefore threw before CodeMirror initialised. This
 * version keeps the same storage/theme options but falls back to the real
 * editor textarea (#editorApp) so the template editor actually boots.
 */
(function () {
    "use strict";

    if (typeof Storage !== 'undefined') {
        var sessionNode = document.getElementById('MikhmonSession');
        if (sessionNode) { sessionStorage.setItem('MikhmonSession', sessionNode.innerHTML); }
    } else {
        alert('Please use Google Chrome');
    }

    if (typeof CodeMirror === 'undefined') { return; }
    var textarea = document.getElementById('editorApp') || document.getElementById('editorMikhmhon');
    if (!textarea) { return; }

    var editor = CodeMirror.fromTextArea(textarea, {
        lineNumbers: true,
        matchBrackets: true,
        mode: 'application/x-httpd-php',
        indentUnit: 4,
        indentWithTabs: true,
        lineWrapping: true,
        viewportMargin: Infinity,
        matchTags: { bothTags: true },
        extraKeys: { 'Ctrl-J': 'toMatchingTag' }
    });
    editor.setOption('theme', 'material');
})();
