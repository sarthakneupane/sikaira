<button type="button" x-data="{ dark: document.documentElement.classList.contains('dark') }"
    x-on:click="dark = ! dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
    x-bind:aria-pressed="dark" aria-label="Dark mode"
    {{ $attributes->class('inline-flex h-9 min-w-9 items-center justify-center gap-1.5 rounded-lg border bg-sidebar px-2.5 text-xs font-semibold hover:bg-muted') }}>
    <x-lucide-moon class="size-4 dark:hidden" aria-hidden="true" />
    <x-lucide-sun class="hidden size-4 dark:block" aria-hidden="true" />
    <span class="hidden sm:inline dark:sm:hidden">Dark Mode</span>
    <span class="hidden dark:sm:inline">Light Mode</span>
</button>
