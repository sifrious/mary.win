{{-- Real output, not a mock-up. Recorded 2026-12-01 with tuitor from sifrious/vanilla-php-reference
     main at 1783323, pack vanilla-php-01@1, in a fresh project. Only the hint's second copy of the same
     passage list is left out, and the omission is marked.
     If the output format changes, record it again rather than editing it by hand. --}}
<figure class="tt-term" style="margin: 0;">
<pre><code><span class="tt-cmd">$ tuitor answer s1 '[3,5]'</span>
Saved the answer for s1.

Check the standard to see whether it is met.
<span class="tt-cmd">$ tuitor check s1</span>
Not met.
  - Not quite. Work out which keys the 3 and the 5 keep after array_filter drops the 0, and whether those keys still count up from 0 with no gap. Then look up what json_encode writes for an array whose keys have a gap.

Taught in The array is an ordered hash map: tuitor notes vanilla-php-01
  One array type, an ordered map
  Filtering keeps keys
  One array type, an ordered map; Renumber to get a list
<span class="tt-cmd">$ tuitor hint s1</span>
Hint 1: array_filter with no callback removes the falsy 0. Which keys do the 3
and the 5 keep?
<span class="tt-omit">(the same passages again, left out here)</span>
<span class="tt-cmd">$ tuitor answer s1 '{"0":3,"2":5}'</span>
Saved the answer for s1.

Check the standard to see whether it is met.
<span class="tt-cmd">$ tuitor check s1</span>
Met with hints.</code></pre>
    <figcaption class="tt-note">The first Vanilla PHP lesson: a wrong answer, a failed check that says what to work out and where the lesson teaches it, a hint, then a pass.</figcaption>
</figure>
