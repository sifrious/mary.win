{{-- Real output, not a mock-up. Recorded 2026-11-30 with tuitor from sifrious/vanilla-php-reference
     branch claude/tuitor-launch-core at 33bfac2 (PR #74), pack laravel-to-rust-01@1, in a fresh project.
     Only the hint's second copy of the same passage is left out, and the omission is marked.
     If the output format changes, record it again rather than editing it by hand. --}}
<figure class="tt-term" style="margin: 0;">
<pre><code><span class="tt-cmd">$ tuitor answer s1 "Run tests"</span>
Saved the answer for s1.

Check the standard to see whether it is met.
<span class="tt-cmd">$ tuitor check s1</span>
Not met.
  - Both PHP variables hold a handle to one object, so the change made through $other shows through $action.

  Read: Laravel to Rust 01: Why Rust feels hard to PHP developers, from "In PHP, $other = $action does not copy…"
    In PHP, $other = $action does not copy the object. It copies a handle, so
    both variables point at the same Action. Change $other-&gt;title and
    $action-&gt;title changes too, because there is only one object. PHP never
    asks who is responsible for it.
<span class="tt-cmd">$ tuitor hint s1</span>
Hint 1: $other = $action copies the handle, not the object. How many Action
objects exist after that line?
<span class="tt-omit">(the same passage again, left out here)</span>
<span class="tt-cmd">$ tuitor answer s1 "Run focused tests"</span>
Saved the answer for s1.

Check the standard to see whether it is met.
<span class="tt-cmd">$ tuitor check s1</span>
Met with hints.</code></pre>
    <figcaption class="tt-note">The first lesson of Laravel to Rust: a wrong answer, a failed check that says why and quotes the passage that teaches it, a hint, then a pass.</figcaption>
</figure>
