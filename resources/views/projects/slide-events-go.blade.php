<x-queued.page
    title="slide-events-go"
    description="A small Go collector that reads a public events calendar within fixed bounds and delivers each event as a draft for editorial review."
    entry="PROJECT — GO"
    line="A calendar collector"
    grad="that knows when to stop"
    lede="A small Go service for The Electric City Slide. It reads a public events calendar within fixed bounds, gives every event a stable identity, and hands each one to an editor as a draft."
>
    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">What it <span class="wr-em">does.</span></h2>
        <ul class="q-list">
            <li><strong>Collects within bounds.</strong> At most 10 pages per run, 1 MiB per page, a 200 ms pause between requests, and 3 retries after a 429. It reads <code>robots.txt</code> first and stops if the calendar path is disallowed.</li>
            <li><strong>Keeps what it read.</strong> Every page is written to disk under its SHA-256 before anything else happens to it.</li>
            <li><strong>Names each event once.</strong> The event ID is a hash of the title, the start instant and the venue, so the same event listed twice gets one ID and one draft with two source references.</li>
            <li><strong>Moves the checkpoint last.</strong> The checkpoint advances only after the receiver confirms it holds every event on the page.</li>
            <li><strong>Drops nothing silently.</strong> A listing it cannot read goes to a quarantine file with the reason and a pointer to the raw bytes.</li>
        </ul>
    </section>

    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">The <span class="wr-em">run.</span></h2>
        <p class="q-note">Run on 2026-12-09 with Go 1.24.7 on linux/amd64 against a fictional calendar and a fixture receiver. The Laravel import has not been run against this collector.</p>
        <ul class="q-list">
            <li>Two events, one duplicate listing, one malformed listing and one 429 produce exactly two draft rows.<span class="q-where">go run ./cmd/acceptance — step 1</span></li>
            <li>Replaying the same batch leaves two rows; all three envelopes answer <code>duplicate</code>.<span class="q-where">step 2</span></li>
            <li>A crash after a page is acquired and before it is delivered leaves no rows, the raw page on disk, and the checkpoint where it was. The next run produces two rows.<span class="q-where">steps 3 and 4</span></li>
            <li>A crash after delivery and before the checkpoint write redelivers the page, and the receiver deduplicates it.<span class="q-where">steps 5 and 6</span></li>
            <li>27 of 27 acceptance checks pass. 16 test functions pass.<span class="q-where">go test -count=1 ./...</span></li>
        </ul>
    </section>

    <section class="wr-wrap wr-section q-section">
        <h2 class="wr-display wr-display--h2">The <span class="wr-em">sources.</span></h2>
        <ul class="q-list">
            <li><strong>slide-events-go</strong>, branch <code>demo/first-slice</code>, commit <code>5444a2a</code>. The repository is not public yet.<span class="q-where">README.md, samples/acceptance-report.json</span></li>
        </ul>
    </section>
</x-queued.page>
