<x-layouts.app :title="config('app.name').' — Belajar Bahasa Isyarat Malaysia'">
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="halftone pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="relative mx-auto grid w-full max-w-6xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:items-center lg:py-24">
            <div>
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
                    <a href="#motifs" class="btn btn-primary">See how it works</a>
                    <a href="#roles" class="btn btn-ghost">For teachers &amp; parents</a>
                </div>
            </div>

            {{-- Placeholder motif until the final ASCII hand-of-god art lands in P4. --}}
            <figure class="card halftone relative">
                <div class="horizon-glow pointer-events-none absolute inset-x-0 bottom-0 h-1.5" aria-hidden="true"></div>
                <pre aria-hidden="true" class="overflow-x-auto font-mono text-xs leading-snug text-ink sm:text-sm">              ·
          .-"""-.
    ✦   .'  ╱╲   '.   ✦
       /   ╱  ╲    \
  ·   |   ╱    ╲    |   ·
      |  ╱  ✦   ╲   |
   ✦   \╱________╲  /   ✦
        |  |  |  |
        |  |  |  |
   ·    |  |  |  |    ·
        '--+--+--'</pre>
                <figcaption class="mt-4 font-mono text-xs text-muted">
                    placeholder motif — skeletal hand, constellation points
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- Learning motifs --}}
    <section id="motifs" class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
        <h2 class="text-2xl font-semibold tracking-tight">Three ideas, one loop</h2>
        <p class="mt-2 max-w-2xl text-muted">
            Every module runs the same cycle: watch, try, recall, repeat at the right moment.
        </p>

        <div class="mt-8 grid gap-4 md:grid-cols-3">
            <article class="card">
                <p class="font-mono text-xs text-accent" aria-hidden="true">✦ ─── ✦ ─── ✦</p>
                <h3 class="mt-3 text-lg font-semibold">Constellation map</h3>
                <p class="mt-2 text-sm text-muted">
                    Modules unlock as stars on a map. Each node shows mastery, deadlines and the next review.
                </p>
            </article>

            <article class="card">
                <p class="font-mono text-xs text-accent" aria-hidden="true">○──○──○──○</p>
                <h3 class="mt-3 text-lg font-semibold">Skeletal overlay</h3>
                <p class="mt-2 text-sm text-muted">
                    Sign library clips carry a hand-landmark skeleton, so handshape and movement are readable at a glance.
                </p>
            </article>

            <article class="card">
                <p class="font-mono text-xs text-accent" aria-hidden="true">GLOSS → text</p>
                <h3 class="mt-3 text-lg font-semibold">Gloss transcript</h3>
                <p class="mt-2 text-sm text-muted">
                    Every attempt produces a timestamped transcript: what the model read, in gloss and in plain Malay or English.
                </p>
            </article>
        </div>
    </section>

    {{-- Roles --}}
    <section id="roles" class="border-t border-line">
        <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-2xl font-semibold tracking-tight">Built for the whole classroom</h2>

            <div class="mt-8 grid gap-4 md:grid-cols-3">
                <article class="card">
                    <h3 class="text-lg font-semibold">Students</h3>
                    <p class="mt-2 text-sm text-muted">
                        Structured modules by level, spaced-repetition reviews, speed blitz and progress check-ins.
                    </p>
                </article>

                <article class="card">
                    <h3 class="text-lg font-semibold">Teachers</h3>
                    <p class="mt-2 text-sm text-muted">
                        Classes and invites, module builder from the sign library, deadlines, thresholds and class metrics.
                    </p>
                </article>

                <article class="card">
                    <h3 class="text-lg font-semibold">Parents <span class="font-mono text-xs text-muted">(Telegram)</span></h3>
                    <p class="mt-2 text-sm text-muted">
                        Pull progress, attendance, schedule and reports from the phone; reply feedback straight into the teacher inbox.
                    </p>
                </article>
            </div>
        </div>
    </section>
</x-layouts.app>
