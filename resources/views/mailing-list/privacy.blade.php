{{--
    Privacy notice for the email list. Every statement below describes what
    App\Http\Controllers\MailingListController and the
    mailing_list_subscriptions table actually do. Update this page in the same
    change as any change to what is stored or where it is sent (for example
    when a real MailingListSyncer provider is registered).
--}}
<x-layouts.plain title="Privacy notice">
    <h1 tabindex="-1" autofocus>Privacy notice</h1>

    <p>This notice covers the {{ config('app.name') }} email list.</p>

    <h2>What the signup form stores</h2>
    <ul>
        <li>The email address entered in the form.</li>
        <li>The consent sentence shown beside the checkbox, and the time the box was ticked.</li>
        <li>The IP address the form was submitted from.</li>
        <li>Whether the address is waiting for confirmation, subscribed, or unsubscribed, and when each of those changed.</li>
    </ul>

    <h2>How the address is used</h2>
    <p>
        The address receives one confirmation email. Nothing else is sent until
        the link in that email is opened. Opening the link puts the address on
        the email list.
    </p>

    @if (blank(config('mailing-list.syncer')) || config('mailing-list.syncer') === 'null')
        <h2>Where the record is kept</h2>
        <p>The record is kept in this site's own database. The list is not copied to an outside mailing-list provider.</p>
    @endif

    <h2>Leaving the list</h2>
    <p>
        The page shown after confirming carries an unsubscribe link, and that
        link keeps working. Unsubscribing marks the address as opted out of the list.
    </p>

    <p><a href="{{ route('home') }}#mailing-list">Return to the signup form</a>.</p>
</x-layouts.plain>
