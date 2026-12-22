import { Config } from 'ziggy-js';

export interface Book {
    title: string;
    key: string;
    first_publish_year?: number;
    number_of_pages_median?: number;
    author_name?: string[];
    first_sentence?: string[];
    cover_i?: number;
}

export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    ziggy: Config & { location: string };
};
