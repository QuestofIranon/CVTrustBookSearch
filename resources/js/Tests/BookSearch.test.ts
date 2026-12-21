import BookSearch from '@/Pages/BookSearch.vue';
import { renderToString } from '@vue/server-renderer';
import { expect, test, vi } from 'vitest';
import { createSSRApp } from 'vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: () => null,
    useForm: (data: { title: string }) => data,
}));

test.each([
    ['Dune', 'Dune'],
    ['Pride & Prejudice', 'Pride &amp; Prejudice'],
    ['Les Misérables', 'Les Misérables'],
])('renders %s in the search field and results', async (title, escaped) => {
    const page = createSSRApp(BookSearch, {
        title,
        books: [{ key: '/works/OL1W', title }],
    });

    const html = await renderToString(page);

    expect(html).toContain(`value="${escaped}"`);
    expect(html).toContain(`>${escaped}</li>`);
});
