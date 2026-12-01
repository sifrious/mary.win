{{-- A draft course's banner: every item that is not approved, by name (tuitor's R7 rule).
     Receives $course. Renders nothing for a published course. --}}
@unless ($course['published'])
    <div class="wr-status wr-status--error tt-status tt-status--draft" role="note">
        <strong>Draft, not approved.</strong> Shown because <code>TUITOR_SHOW_DRAFTS</code> is on. Not approved:
        <ul>
            @foreach ($course['unapproved'] as $entry)
                <li><code>{{ $entry['item'] }}</code> — {{ $entry['reason'] }}</li>
            @endforeach
        </ul>
    </div>
@endunless
