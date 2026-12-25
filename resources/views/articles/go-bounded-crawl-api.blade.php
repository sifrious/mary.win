{{-- Article scaffold. The prose is Mary's to write: the Laravel Cloud Writer Program
     asks for substantive human authorship. The verified material below is there to write from. --}}
<x-queued.page
    title="A bounded crawl API in Go"
    description="Draft: a standalone Go web service that collects a public calendar within fixed bounds."
    entry="ARTICLE — DRAFT — M23"
    line="A bounded crawl API"
    grad="in Go"
    lede="Working title. Laravel Cloud Writer Program topic M23, Go web service: 1,500 to 2,500 words."
>
    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">The <span class="wr-em">article.</span></h2>
        <div class="q-slot"><span class="wr-label">DISCLOSURE — FIRST THING ON THE PAGE</span>Sponsorship disclosure, in the program's current wording.</div>
        <div class="q-slot"><span class="wr-label">OPENING</span>Why a newsletter needs a collector that stops: the Slide, the events calendar, an editor who approves every item.</div>
        <div class="q-slot"><span class="wr-label">THE ENVELOPE</span>One event, one identity. What goes in the envelope and why the checksum leaves out the observation time.</div>
        <div class="q-slot"><span class="wr-label">THE BOUNDS</span>Pages, bytes, pauses, retries, robots. What each limit protects.</div>
        <div class="q-slot"><span class="wr-label">THE CHECKPOINT RULE</span>Acquire, retain, deliver, then advance. The two crash points and what each one proves.</div>
        <div class="q-slot"><span class="wr-label">THE DEPLOYMENT</span>The service running on Laravel Cloud: configuration, the deploy, what it cost. Not done yet.</div>
        <div class="q-slot"><span class="wr-label">LIMITS</span>What the demo does not do.</div>
    </section>

    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">Verified <span class="wr-em">material.</span></h2>
        <p class="q-note">Each line was run on 2026-12-09 with Go 1.24.7 on linux/amd64. Commands run from the repository root.</p>
        <pre class="q-pre">go test -count=1 ./...     # 4 packages ok, 16 test functions
go run ./cmd/acceptance    # 27 of 27 checks pass

go run ./cmd/fixture-calendar &
go run ./cmd/fixture-receiver &
go run ./cmd/collect       # 2 accepted, 1 duplicate, 1 quarantined
go run ./cmd/collect       # 0 accepted, 3 duplicate</pre>
        <ul class="q-list">
            <li>The event ID is <code>evt_</code> plus 32 hex characters of a SHA-256 over the lowercased, whitespace-collapsed title, the start as UTC RFC 3339, and the venue.<span class="q-where">internal/envelope/envelope.go — EventID</span></li>
            <li>The content checksum covers the source ID and the event only, so a replay has the same checksum.<span class="q-where">internal/envelope/envelope.go — Checksum</span></li>
            <li>A 429 is retried after <code>Retry-After</code>, up to 3 times; a wait longer than 5 seconds stops the run with the checkpoint unchanged.<span class="q-where">internal/calendar/client.go — FetchPage</span></li>
            <li>The checkpoint is written in one place, after every envelope on the page has answered <code>accepted</code>, <code>duplicate</code> or <code>rejected</code>.<span class="q-where">internal/pipeline/pipeline.go — Run</span></li>
            <li>A PHP script recomputes the event ID, key and checksum from the sample envelope: 6 of 6 checks pass, and 2 fail on a copy with the title edited.<span class="q-where">consumer/check-envelope.php</span></li>
            <li>The module has no dependencies outside the Go standard library.<span class="q-where">go.mod</span></li>
        </ul>
    </section>

    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">Before it <span class="wr-em">ships.</span></h2>
        <ul class="q-list">
            <li><strong>Topic.</strong> Confirm M23 is still open in the program's topic list.</li>
            <li><strong>Deployment.</strong> The program asks for a working deployment. The service has only run locally.</li>
            <li><strong>Repository.</strong> <code>slide-events-go</code> is not on GitHub and has no license.</li>
            <li><strong>Links.</strong> Two natural Laravel links; product and pricing links carry <code>rel="sponsored"</code>.</li>
            <li><strong>Listing.</strong> Remove <code>noindex</code>, add the route to the sitemap, and link the page from the site.</li>
        </ul>
    </section>

    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">The <span class="wr-em">sources.</span></h2>
        <ul class="q-list">
            <li><strong>slide-events-go</strong>, branch <code>demo/first-slice</code>, commit <code>5444a2a</code>.<span class="q-where">README.md, samples/</span></li>
            <li><a href="https://laravel.com/cloud/cloud-writer-program">Laravel Cloud Writer Program</a>. Requirements as recorded in Linear MME-9655 on 2026-12-09; check the page again before submitting.</li>
            <li>The project page: <a href="{{ route('projects.slide-events-go') }}">slide-events-go</a>.</li>
        </ul>
    </section>
</x-queued.page>
