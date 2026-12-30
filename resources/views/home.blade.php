<x-layouts.app :title="config('app.name').' — Belajar Bahasa Isyarat Malaysia'">
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b-2 border-line">
        <div class="starfield pointer-events-none absolute inset-0 opacity-70" aria-hidden="true"></div>
        <div class="halftone pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full opacity-70" aria-hidden="true"></div>
        <div class="horizon-band pointer-events-none absolute inset-x-0 bottom-0 h-20" aria-hidden="true"></div>

        <div class="relative mx-auto grid w-full max-w-6xl items-center gap-12 px-4 pt-14 pb-32 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:pt-20 lg:pb-36">
            <div>
                <p class="inline-flex items-center rounded-full bg-accent-soft px-3.5 py-1.5 text-sm font-bold text-ink">
                    Bahasa Isyarat Malaysia
                </p>

                <h1 class="mt-5 text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl">
                    Malaysian Sign Language <span class="font-hand font-bold text-accent">made accessible.</span>
                </h1>

                <p class="mt-5 max-w-xl text-lg text-muted">
                    Guided modules, active recall, and a map that lights up as you improve.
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

                <ul class="mt-8 flex flex-wrap gap-2 text-sm font-semibold">
                    <li class="rounded-full bg-aqua px-3.5 py-1.5 text-plum">Isyarat BIM</li>
                    <li class="rounded-full bg-lavender px-3.5 py-1.5 text-plum">Latihan kamera</li>
                    <li class="rounded-full bg-peach px-3.5 py-1.5 text-plum">Ulang kaji SRS</li>
                </ul>
            </div>

            {{-- Decorative sign tiles: purely visual, matching the playful subject-tile feel of the reference --}}
            <div class="relative hidden lg:block" aria-hidden="true">
                <div class="grid grid-cols-2 gap-4">
                    <div class="translate-y-4 rotate-[-3deg] rounded-3xl bg-lavender p-6 text-plum shadow-[0_4px_0_var(--plum)]">
                        <p class="font-hand text-2xl">Hello!</p>
                        <p class="mt-3 text-6xl leading-none font-extrabold">A</p>
                        <p class="mt-2 text-sm font-bold">Sign &middot; Letter A</p>
                    </div>
                    <div class="rotate-[3deg] rounded-3xl bg-aqua p-6 text-plum shadow-[0_4px_0_var(--plum)]">
                        <p class="font-hand text-2xl">Terima kasih</p>
                        <p class="mt-3 text-6xl leading-none font-extrabold">B</p>
                        <p class="mt-2 text-sm font-bold">Sign &middot; Letter B</p>
                    </div>
                    <div class="rotate-[2deg] rounded-3xl bg-peach p-6 text-plum shadow-[0_4px_0_var(--plum)]">
                        <p class="font-hand text-2xl">Jumpa lagi</p>
                        <p class="mt-3 text-6xl leading-none font-extrabold">C</p>
                        <p class="mt-2 text-sm font-bold">Sign &middot; Letter C</p>
                    </div>
                    <div class="translate-y-4 rotate-[-2deg] rounded-3xl bg-sun p-6 text-plum shadow-[0_4px_0_var(--plum)]">
                        <p class="font-hand text-2xl">Saya</p>
                        <p class="mt-3 text-6xl leading-none font-extrabold">D</p>
                        <p class="mt-2 text-sm font-bold">Sign &middot; Letter D</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Learning loop: three colourful tiles, not three white clones --}}
    <section id="motifs" class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
        <div class="max-w-2xl">
            <p class="font-hand text-xl text-hand">Watch &middot; try &middot; recall</p>
            <h2 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Three ideas, one loop</h2>
            <p class="mt-3 text-muted">
                Every module runs the same cycle: watch the sign, try it at the camera, review the transcript.
            </p>
        </div>

        <div class="mt-8 grid gap-5 md:grid-cols-3">
            <article class="rounded-3xl bg-lavender p-7 text-plum">
                <p class="font-hand text-2xl" aria-hidden="true">01</p>
                <h3 class="mt-2 text-xl font-extrabold">Constellation map</h3>
                <p class="mt-2 text-sm font-medium">
                    Published modules sit as stars on your dashboard. Mastered ones light up, the next open module is available,
                    and the rest show the score needed to unlock them.
                </p>
            </article>

            <article class="rounded-3xl bg-aqua p-7 text-plum">
                <p class="font-hand text-2xl" aria-hidden="true">02</p>
                <h3 class="mt-2 text-xl font-extrabold">Sign library</h3>
                <p class="mt-2 text-sm font-medium">
                    Every sign has a searchable card with an ASCII hand diagram, plus video or skeleton media where seeded.
                </p>
            </article>

            <article class="rounded-3xl bg-peach p-7 text-plum">
                <p class="font-hand text-2xl" aria-hidden="true">03</p>
                <h3 class="mt-2 text-xl font-extrabold">Gloss transcript</h3>
                <p class="mt-2 text-sm font-medium">
                    Every attempt produces a timestamped transcript: the sign, what the model read, its confidence and whether it was a hit or a miss.
                </p>
            </article>
        </div>
    </section>

    {{-- Roles --}}
    <section id="roles" class="border-t-2 border-line">
        <div class="mx-auto w-full max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Built for the whole classroom</h2>

            <div class="mt-8 grid gap-5 md:grid-cols-3">
                <article class="card">
                    <span class="inline-flex rounded-full bg-sun px-3 py-1 text-xs font-extrabold text-plum">Students</span>
                    <h3 class="mt-4 text-xl font-extrabold">Learn at your own pace</h3>
                    <p class="mt-2 text-sm text-muted">
                        Structured modules by level, spaced-repetition reviews and a per-attempt gloss transcript.
                    </p>
                </article>

                <article class="card">
                    <span class="inline-flex rounded-full bg-lavender px-3 py-1 text-xs font-extrabold text-plum">Teachers</span>
                    <h3 class="mt-4 text-xl font-extrabold">Run the whole class</h3>
                    <p class="mt-2 text-sm text-muted">
                        Classes and invites, a module builder from the sign library, deadlines, thresholds and class metrics with CSV/JSON export.
                    </p>
                </article>

                <article class="card">
                    <span class="inline-flex rounded-full bg-aqua px-3 py-1 text-xs font-extrabold text-plum">Parents <span class="ml-1 font-semibold">(Telegram)</span></span>
                    <h3 class="mt-4 text-xl font-extrabold">Follow along from the phone</h3>
                    <p class="mt-2 text-sm text-muted">
                        Pull progress, attendance, schedule and reports from the phone; reply feedback straight into the teacher inbox.
                    </p>
                </article>
            </div>
        </div>
    </section>

    {{-- Closing call to action --}}
    <section class="mx-auto w-full max-w-6xl px-4 pb-16 sm:px-6">
        <div class="flex flex-col items-start gap-6 rounded-[2rem] bg-plum px-7 py-10 text-oat sm:px-12 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-xl">
                <p class="font-hand text-2xl text-peach">Mari mula!</p>
                <h2 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Ready to learn your first sign?</h2>
                <p class="mt-3 text-sm text-oat/80">
                    Join a class with a code from your teacher, or start with the open modules on your dashboard.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Open dashboard</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-primary">Start learning</a>
                    <a href="{{ route('login') }}" class="btn border-oat bg-transparent text-oat hover:bg-oat hover:text-plum">Log in</a>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.app>
