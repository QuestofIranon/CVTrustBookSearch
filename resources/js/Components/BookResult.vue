<script setup lang="ts">
import type { Book } from '@/types';
import { computed, ref, watch } from 'vue';

const props = defineProps<{ book: Book }>();
const authors = computed(
    () => props.book.author_name?.filter((name) => name.trim()) ?? [],
);
const coverFailed = ref(false);
const coverUrl = computed(() => {
    const id = props.book.cover_i;
    return id && Number.isSafeInteger(id) && id > 0
        ? `https://covers.openlibrary.org/b/id/${id}-S.jpg?default=false`
        : null;
});

watch(coverUrl, () => {
    coverFailed.value = false;
});
</script>

<template>
    <article class="flex items-start gap-4">
        <div
            class="flex h-20 w-14 shrink-0 items-center justify-center overflow-hidden rounded bg-gray-100"
        >
            <img
                v-if="coverUrl && !coverFailed"
                :key="coverUrl"
                :src="coverUrl"
                alt=""
                loading="lazy"
                referrerpolicy="no-referrer"
                class="h-full w-full object-contain"
                @error="coverFailed = true"
            />
            <svg
                v-else
                aria-hidden="true"
                class="h-7 w-7 text-gray-400"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                stroke-linejoin="round"
            >
                <path
                    d="M5 19V5a2 2 0 0 1 2-2h12v14H7a2 2 0 0 0 0 4h12v-4M9 7h6"
                />
            </svg>
        </div>
        <div class="min-w-0 space-y-1 break-words">
            <h2
                :title="book.title"
                class="line-clamp-2 font-semibold text-gray-900"
            >
                {{ book.title }}
            </h2>
            <p v-if="authors.length" class="flex gap-1 text-sm text-gray-700">
                <span :title="authors[0]" class="truncate">{{
                    authors[0]
                }}</span>
                <span v-if="authors.length > 1" class="shrink-0"
                    >and {{ authors.length - 1 }} more</span
                >
            </p>
            <p v-if="book.first_publish_year" class="text-sm text-gray-600">
                First published {{ book.first_publish_year }}
            </p>
        </div>
    </article>
</template>
