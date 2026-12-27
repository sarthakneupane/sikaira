{{-- Shows the session "status" (success) or "error" flash message. The live region is always present. --}}
<div class="pointer-events-none fixed right-5 bottom-5 z-50 flex max-w-sm flex-col items-end gap-2" aria-live="polite">
    @foreach (['status' => 'circle-check', 'error' => 'circle-alert'] as $key => $icon)
        @if (session($key))
            <div x-data="{ shown: true }" x-show="shown" x-init="setTimeout(() => shown = false, 8000)"
                class="pointer-events-auto flex items-center gap-2.5 rounded-xl border bg-inverse px-4 py-2.5 text-sm font-semibold text-inverse-foreground shadow-lg">
                <x-dynamic-component :component="'lucide-'.$icon" @class(['size-4 shrink-0', 'text-[#FFB4AB]' => $key === 'error', 'text-[#CCBEFF]' => $key !== 'error']) aria-hidden="true" />
                <span>{{ session($key) }}</span>
                <button type="button" x-on:click="shown = false" aria-label="Dismiss"><x-lucide-x class="size-4" /></button>
            </div>
        @endif
    @endforeach
</div>
