<footer class="mt-8 border-t border-neutral-200 bg-white py-6 text-sm text-neutral-700">
    <div class="mx-auto max-w-5xl space-y-1 px-4">
        <p class="font-semibold">{{ $store->name }}</p>
        @if ($settings->address)<p>{{ $settings->address }}</p>@endif
        @if ($settings->opening_hours)<p class="whitespace-pre-line">{{ $settings->opening_hours }}</p>@endif
        @if ($settings->phone)<p><a href="tel:{{ $settings->phone }}" class="underline">{{ $settings->phone }}</a></p>@endif
    </div>
</footer>
