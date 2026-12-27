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

@if ($clicks !== [])
## Contact buttons

<x-mail::table>
| Clicked | This week | Week before |
| :--- | ----: | ----: |
@foreach ($clicks as $row)
| {{ $row['label'] }} | {{ number_format($row['clicks']) }} | {{ number_format($row['previous']) }} |
@endforeach
</x-mail::table>

@if ($clickPages !== [])
<x-mail::table>
| Button | On page | Clicks |
| :--- | :--- | ----: |
@foreach ($clickPages as $row)
| {{ $row['label'] }} | {{ $row['path'] }} | {{ number_format($row['clicks']) }} |
@endforeach
</x-mail::table>
@endif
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

@if ($peopleOnly)
## Page views by people

**{{ number_format($views) }} page {{ Str::plural('view', $views) }}**, against {{ number_format($previousViews) }} the week before.@if (! $previousPeopleOnly) The week before still included automated traffic, so the two cannot be compared yet.@endif

@if ($pages !== [])
<x-mail::table>
| Page | Views |
| :--- | ----: |
@foreach ($pages as $row)
| {{ $row['path'] }} | {{ number_format($row['views']) }} |
@endforeach
</x-mail::table>
@endif

<x-mail::subcopy>
Since {{ $peopleOnlySince }} a page view is reported by the visitor's browser, so programs that only fetch a page are not counted. One person opening three pages counts as three views.
</x-mail::subcopy>
@else
<x-mail::subcopy>
All page views: {{ number_format($views) }} ({{ number_format($previousViews) }} the week before). Mostly direct visits, including automated traffic that poses as a browser, so this swings for reasons content does not cause. A sudden jump here usually means a bot.@if ($peopleOnlySince) From {{ $peopleOnlySince }} a page view is reported by the visitor's browser, and programs that only fetch a page are no longer counted.@endif

</x-mail::subcopy>
@endif

{{ config('app.name') }}
</x-mail::message>
