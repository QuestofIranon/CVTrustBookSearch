import BookSearch from '@/Pages/BookSearch.vue';
import { renderToString } from '@vue/server-renderer';
import { expect, test, vi } from 'vitest';
import { createSSRApp } from 'vue';

const useForm = vi.hoisted(() =>
    vi.fn((data: { title: string }) => ({ ...data, processing: false })),
);

vi.mock('@inertiajs/vue3', () => ({
    Head: () => null,
    useForm,
}));

test('opens with a blank search field and no results', async () => {
    const html = await renderToString(
        createSSRApp(BookSearch, { title: '', books: [] }),
    );
    expect(html).toMatch(/<input\b[^>]*\svalue(?:="")?[\s>]/);
    expect(html).not.toMatch(/<li\b/);
});

test.each([true, false])(
    'sets the search button disabled state when processing is %s',
    async (processing) => {
        useForm.mockReturnValueOnce({ title: 'Dune', processing });
        const html = await renderToString(
            createSSRApp(BookSearch, { title: 'Dune', books: [] }),
        );
        const button = html.match(/<button\b[^>]*>/)?.[0];
        expect(button).toBeDefined();
        expect(button?.includes('disabled')).toBe(processing);
    },
);

test.each([
    ['Dune', 'Dune'],
    ['Pride & Prejudice', 'Pride &amp; Prejudice'],
    ['<Book> "A"', '&lt;Book&gt; &quot;A&quot;'],
    ['Les Misérables', 'Les Misérables'],
])('renders %s in the search field and results', async (title, escaped) => {
    const page = createSSRApp(BookSearch, {
        title,
        books: [{ key: '/works/OL1W', title }],
    });

    const html = await renderToString(page);

    expect(html).toContain(`value="${escaped}"`);
    expect(html).toContain(`>${escaped}</h2>`);
});

test.each([
    ['no works', []],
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
        html.matchAll(/<h2\b[^>]*>(.*?)<\/h2>/gs),
        (match) => match[1],
    );

    expect(html.match(/<li\b/g) ?? []).toHaveLength(titles.length);
    expect(rows).toEqual(titles);
});

test('keeps metadata with each work when titles match', async () => {
    const books = [
        {
            key: '/works/OL1W',
            title: 'Dune',
            author_name: ['Frank Herbert'],
            cover_i: 123,
        },
        { key: '/works/OL2W', title: 'Dune', first_publish_year: 1950 },
    ];
    const html = await renderToString(
        createSSRApp(BookSearch, { title: 'Dune', books }),
    );
    const rows = html.match(/<li\b[^>]*>.*?<\/li>/gs) ?? [];

    expect(rows).toHaveLength(2);
    expect(rows[0]).toContain('Frank Herbert');
    expect(rows[0]).toContain('/123-S.jpg');
    expect(rows[0]).not.toContain('First published');
    expect(rows[1]).toContain('First published 1950');
    expect(rows[1]).toContain('<svg');
    expect(rows[1]).not.toContain('Frank Herbert');
});
