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

test.each([
    ['ten works', Array.from({ length: 10 }, (_, i) => `Book ${i + 1}`)],
    ['fewer than ten works', ['Alpha', 'Bravo', 'Charlie']],
    ['API order', ['Zulu', 'Alpha', 'Bravo']],
    ['duplicate titles', ['Dune', 'Dune']],
    ['a long title', ['A Very Long '.repeat(30) + 'Title']],
] as const)('renders %s in the results list', async (_, titles) => {
    const books = titles.map((title, i) => ({
        key: `/works/OL${i + 1}W`,
        title,
    }));
    const html = await renderToString(
        createSSRApp(BookSearch, { title: '', books }),
    );
    const rows = Array.from(
        html.matchAll(/<li\b[^>]*>(.*?)<\/li>/gs),
        (match) => match[1],
    );

    expect(rows).toEqual(titles);
});
