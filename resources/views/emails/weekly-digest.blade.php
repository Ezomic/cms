<x-mail::message>
# {{ $period }}

## Leads

<x-mail::table>
| | This week | Week before |
| :--- | ----: | ----: |
| Enquiries | {{ number_format($enquiries) }} | {{ number_format($previousEnquiries) }} |
| Calls booked | {{ number_format($bookings) }} | {{ number_format($previousBookings) }} |
</x-mail::table>

@if ($unreadEnquiries > 0)
{{ $unreadEnquiries }} unread {{ Str::plural('enquiry', $unreadEnquiries) }} in the inbox.

<x-mail::button :url="$inboxUrl">
Open the inbox
</x-mail::button>
@endif

## From search engines

**{{ number_format($searchViews) }} {{ Str::plural('visit', $searchViews) }}**, against {{ number_format($previousSearchViews) }} the week before.

@if ($searchPages !== [])
<x-mail::table>
| Landed on | Visits |
| :--- | ----: |
@foreach ($searchPages as $row)
| {{ $row['path'] }} | {{ number_format($row['views']) }} |
@endforeach
</x-mail::table>
@endif

Search visits move slowly: judge copy changes over 6 to 8 weeks, and use Search Console for rankings and clicks.

@if ($referrals !== [])
## Other sites linking here

<x-mail::table>
| Source | Visits |
| :----- | ----: |
@foreach ($referrals as $row)
| {{ $row['host'] }} | {{ number_format($row['views']) }} |
@endforeach
</x-mail::table>
@endif

<x-mail::subcopy>
All page views: {{ number_format($views) }} ({{ number_format($previousViews) }} the week before). Mostly direct visits, including automated traffic that poses as a browser, so this swings for reasons content does not cause. A sudden jump here usually means a bot.
</x-mail::subcopy>

{{ config('app.name') }}
</x-mail::message>
