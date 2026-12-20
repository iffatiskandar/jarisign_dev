<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Debug panel</h1>
    <p class="mt-1 text-sm text-muted">
        Teacher/admin tool: live camera landmarks overlay, top-k predictions, fps, latency and the pinned model version.
        The model and mode selectors switch per session.
    </p>

    <div wire:ignore class="mt-6">
        <x-capture-widget :models="$models" :debug="true" />
    </div>
</div>
