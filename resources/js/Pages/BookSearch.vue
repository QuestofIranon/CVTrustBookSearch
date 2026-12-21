<script setup lang="ts">
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    books: {
        title: string;
        key: string;
        first_publish_year?: number;
        number_of_pages_median?: number;
        author_name?: string[];
        first_sentence?: string[];
        cover_i?: number;
    }[];
    title: string;
}>();

const form = useForm({
    title: props.title,
});

const search = () => {
    form.post(route('books.search'));
};
</script>

<template>
    <Head title="Book Search" />

    <div class="mx-auto max-w-2xl p-6">
        <h1 class="mb-4 text-2xl font-semibold text-gray-800">Book Search</h1>

        <form class="flex gap-2" @submit.prevent="search">
            <TextInput
                v-model="form.title"
                type="text"
                class="flex-1"
                placeholder="Search by title"
            />
            <PrimaryButton :disabled="form.processing">Search</PrimaryButton>
        </form>

        <ul class="mt-6 divide-y divide-gray-200">
            <li v-for="book in books" :key="book.key" class="py-2">
                {{ book.title }}
            </li>
        </ul>
    </div>
</template>
