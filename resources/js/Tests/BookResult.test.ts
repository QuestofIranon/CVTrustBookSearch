import BookResult from '@/Components/BookResult.vue';
import type { Book } from '@/types';
import { renderToString } from '@vue/server-renderer';
import { expect, test } from 'vitest';
import { createSSRApp } from 'vue';

function renderBook(fields: Partial<Book> = {}) {
    const book = { key: '/works/OL1W', title: 'Dune', ...fields };
    return renderToString(createSSRApp(BookResult, { book }));
}

test('shows the summary and a small lazy cover without expanded details', async () => {
    const html = await renderBook({
        author_name: ['Frank Herbert'],
        first_publish_year: 1965,
        cover_i: 123,
        first_sentence: ['A beginning is a very delicate time.'],
        number_of_pages_median: 412,
    });

    expect(html).toContain('>Dune</h2>');
    expect(html).toContain('Frank Herbert');
    expect(html).toContain('First published 1965');
    expect(html).toContain(
        'src="https://covers.openlibrary.org/b/id/123-S.jpg?default=false"',
    );
    expect(html).toContain('alt=""');
    expect(html).toContain('loading="lazy"');
    expect(html).toContain('referrerpolicy="no-referrer"');
    expect(html).not.toMatch(/<svg|A beginning|412/);
});

test.each([
    [['Ada'], 'Ada'],
    [['Ada', 'Bob'], 'Ada and 1 more'],
    [[' ', 'Ada', '', 'Bob', '  '], 'Ada and 1 more'],
    [['Ada', 'Bob', 'Cleo', 'Dan', 'Eva'], 'Ada and 4 more'],
] as const)('formats author names %j', async (names, expected) => {
    const html = await renderBook({ author_name: [...names] });
    const byline = html.match(/<p\b[^>]*>(.*?)<\/p>/s)?.[1];
    expect(
        byline
            ?.replace(/<[^>]+>/g, ' ')
            .trim()
            .replace(/\s+/g, ' '),
    ).toBe(expected);
    expect(html).not.toMatch(/Bob|First published/);
});

test.each([
    { author_name: undefined },
    { author_name: [] },
    { author_name: ['  '] },
])(
    'omits unavailable authors $author_name and year',
    async ({ author_name }) => {
        const html = await renderBook({ author_name });
        expect(html).toContain('>Dune</h2>');
        expect(html).not.toMatch(/<p\b/);
    },
);

test.each([undefined, 0, -1, 1.5])(
    'uses a local placeholder for cover ID %s',
    async (cover_i) => {
        const html = await renderBook({ cover_i });
        expect(html).toContain('<svg');
        expect(html).toContain('aria-hidden="true"');
        expect(html).not.toContain('<img');
    },
);

test('escapes the title and author while preserving Unicode', async () => {
    const html = await renderBook({
        title: 'Léa <Book>',
        author_name: ['Zoë & 李'],
    });
    expect(html).toContain('Léa &lt;Book&gt;');
    expect(html).toContain('Zoë &amp; 李');
});

test('limits long text visually while preserving the full title, name and author count', async () => {
    const title = 'A very long title '.repeat(25).trim();
    const author = 'Alexandra'.repeat(30);
    const html = await renderBook({ title, author_name: [author, 'Ada'] });
    expect(html).toContain('line-clamp-2');
    expect(html).toContain(`title="${title}"`);
    expect(html).toContain(`>${title}</h2>`);
    expect(html).toContain(`title="${author}"`);
    expect(html).toContain(`class="truncate">${author}</span>`);
    expect(html).toContain('>and 1 more</span>');
});
