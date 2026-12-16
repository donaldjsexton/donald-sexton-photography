// WebMCP: expose read-only site navigation tools to in-browser agents.
// No-op where navigator.modelContext is unavailable. Tools never submit forms.
const mc = navigator.modelContext;

if (mc && typeof mc.registerTool === 'function') {
    const pages = {
        weddings: '/weddings',
        collections: '/collections',
        journal: '/journal',
        venues: '/venues',
        inquiry: '/inquire',
    };

    const text = (value) => ({ content: [{ type: 'text', text: value }] });

    try {
        mc.registerTool({
            name: 'list_site_pages',
            description: 'List the main public pages of this photography site with their URLs.',
            inputSchema: { type: 'object', properties: {} },
            annotations: { readOnlyHint: true },
            async execute() {
                return text(JSON.stringify(Object.entries(pages).map(([name, path]) => ({ name, url: location.origin + path }))));
            },
        });

        mc.registerTool({
            name: 'get_site_summary',
            description: 'Read the site llms.txt summary: who the photographer is, key pages and recent content.',
            inputSchema: { type: 'object', properties: {} },
            annotations: { readOnlyHint: true },
            async execute() {
                const res = await fetch('/llms.txt', { headers: { Accept: 'text/plain' } });
                return text(await res.text());
            },
        });
    } catch (e) {
        // Registration is best-effort.
    }
}
