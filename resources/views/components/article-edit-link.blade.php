@props(['article', 'variant' => 'light'])

<x-admin-edit-link :href="route('admin.news.edit', $article)" :variant="$variant" />
