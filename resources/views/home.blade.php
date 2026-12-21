<x-layouts.app :title="config('app.name').' — Belajar Bahasa Isyarat Malaysia'">
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="halftone pointer-events-none absolute inset-0 opacity-70" aria-hidden="true"></div>
        <div class="starfield pointer-events-none absolute inset-0 opacity-80" aria-hidden="true"></div>
        <div class="horizon-band pointer-events-none absolute inset-x-0 bottom-0 h-24" aria-hidden="true"></div>

        <div class="relative mx-auto w-full max-w-6xl px-4 pt-16 pb-32 sm:px-6 lg:pt-24 lg:pb-40">
            <div class="max-w-3xl">
                <p class="font-mono text-xs uppercase tracking-widest text-accent">
                    Bahasa Isyarat Malaysia · L1–L4
                </p>

                <h1 class="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">
                    Learn Malaysian Sign Language, star by star.
                </h1>

                <p class="mt-4 max-w-xl text-lg text-muted">
                    Fingerspelling, numbers, daily words and beginner phrases — guided modules,
                    active recall, and a constellation map that lights up as you improve.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Open dashboard</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary">Start learning</a>
                        <a href="{{ route('login') }}" class="btn btn-ghost">Log in</a>
                    @endauth
                    <a href="#motifs" class="btn btn-ghost">See how it works</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Learning loop: one panel, three asymmetric columns, not three equal cards --}}
    <section id="motifs" class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
        <div class="max-w-2xl">
            <p class="font-mono text-xs uppercase tracking-widest text-accent">Watch &middot; try &middot; recall</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight">Three ideas, one loop</h2>
            <p class="mt-2 text-muted">
                Every module runs the same cycle: watch the sign, try it at the camera, review the transcript.
            </p>
        </div>

        <div class="card mt-8 grid gap-8 md:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)_minmax(0,0.85fr)]">
            <article class="md:border-r md:border-line md:pr-8">
                <p class="font-mono text-xs text-accent" aria-hidden="true">01</p>
                <h3 class="mt-2 text-lg font-semibold">Constellation map</h3>
                <p class="mt-2 text-sm text-muted">
                    Published modules sit as stars on your dashboard. Mastered ones light up, the next open module is available,
                    and the rest show the score needed to unlock them.
                </p>
            </article>

            <article class="md:border-r md:border-line md:pr-8">
                <p class="font-mono text-xs text-accent" aria-hidden="true">02</p>
                <h3 class="mt-2 text-lg font-semibold">Sign library</h3>
                <p class="mt-2 text-sm text-muted">
                    Every sign has a searchable card with an ASCII hand diagram, plus video or skeleton media where seeded.
                </p>
            </article>

            <article>
                <p class="font-mono text-xs text-accent" aria-hidden="true">03</p>
                <h3 class="mt-2 text-lg font-semibold">Gloss transcript</h3>
                <p class="mt-2 text-sm text-muted">
                    Every attempt produces a timestamped transcript: the sign, what the model read, its confidence and whether it was a hit or a miss.
                </p>
            </article>
        </div>
    </section>

    {{-- Roles: a typographic register, not a second card grid --}}
    <section id="roles" class="border-t border-line">
        <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-2xl font-semibold tracking-tight">Built for the whole classroom</h2>

            <dl class="mt-8 max-w-4xl divide-y divide-line border-y border-line">
                <div class="grid gap-2 py-5 sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-8">
                    <dt class="text-lg font-semibold">Students</dt>
                    <dd class="text-sm text-muted">
                        Structured modules by level, spaced-repetition reviews and a per-attempt gloss transcript.
                    </dd>
                </div>

                <div class="grid gap-2 py-5 sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-8">
                    <dt class="text-lg font-semibold">Teachers</dt>
                    <dd class="text-sm text-muted">
                        Classes and invites, a module builder from the sign library, deadlines, thresholds and class metrics with CSV/JSON export.
                    </dd>
                </div>

                <div class="grid gap-2 py-5 sm:grid-cols-[10rem_minmax(0,1fr)] sm:gap-8">
                    <dt class="text-lg font-semibold">Parents <span class="font-mono text-xs font-normal text-muted">(Telegram)</span></dt>
                    <dd class="text-sm text-muted">
                        Pull progress, attendance, schedule and reports from the phone; reply feedback straight into the teacher inbox.
                    </dd>
                </div>
            </dl>
        </div>
    </section>
</x-layouts.app>
