// Dependency-free JSON syntax highlighter for the playground response viewer.
// Wraps tokens in <span class="tok-*"> so app.css can colour them in light + dark.
function highlightJson(json) {
    if (typeof json !== 'string') {
        json = JSON.stringify(json, null, 2);
    }

    const escaped = json
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    return escaped.replace(
        /("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/g,
        (match) => {
            let cls = 'tok-num';
            if (/^"/.test(match)) {
                cls = /:$/.test(match) ? 'tok-key' : 'tok-str';
            } else if (/true|false/.test(match)) {
                cls = 'tok-bool';
            } else if (/null/.test(match)) {
                cls = 'tok-null';
            }
            return `<span class="${cls}">${match}</span>`;
        }
    );
}

// Expose for inline Alpine usage (x-html="highlightJson(...)").
window.highlightJson = highlightJson;

// Lightweight XML highlighter for the same response viewer.
function highlightXml(xml) {
    if (typeof xml !== 'string') return '';

    const escaped = xml
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    return escaped
        // tag names (opening, closing, self-closing)
        .replace(/(&lt;\/?)([\w.\-:]+)/g, '$1<span class="tok-tag">$2</span>')
        // attributes name="value"
        .replace(/([\w.\-:]+)=(&quot;[^&]*&quot;|"[^"]*")/g,
            '<span class="tok-attr">$1</span>=<span class="tok-str">$2</span>');
}

window.highlightXml = highlightXml;
