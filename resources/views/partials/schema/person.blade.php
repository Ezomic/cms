@php
$offeredBy = ['@id' => route('home').'#organization'];
$personSchema = [
    '@context' => 'https://schema.org',
    '@type'    => 'Person',
    '@id'      => route('home').'#person',
    'name'     => $profile->name,
    'jobTitle' => $profile->tagline,
    'url'      => route('home'),
    'email'    => $profile->email,
    'address'  => ['@type' => 'PostalAddress', 'addressLocality' => $profile->city, 'addressCountry' => 'NL'],
    'knowsAbout' => ['Laravel', 'PHP', 'Vue.js', 'REST APIs', 'System integrations'],
    'hasOfferCatalog' => [
        '@type' => 'OfferCatalog',
        'name'  => 'Freelance web development services',
        'itemListElement' => [
            ['@type' => 'Offer', 'offeredBy' => $offeredBy, 'itemOffered' => ['@type' => 'Service', 'name' => 'Full-stack web application development']],
            ['@type' => 'Offer', 'offeredBy' => $offeredBy, 'itemOffered' => ['@type' => 'Service', 'name' => 'API design and integration']],
            ['@type' => 'Offer', 'offeredBy' => $offeredBy, 'itemOffered' => ['@type' => 'Service', 'name' => 'Technical advisory and code review']],
            ['@type' => 'Offer', 'offeredBy' => $offeredBy, 'itemOffered' => ['@type' => 'Service', 'name' => 'Idea session: scoping workshop with plan and prototype']],
            ['@type' => 'Offer', 'offeredBy' => $offeredBy, 'itemOffered' => ['@type' => 'Service', 'name' => 'Rescue and assessment of a stuck software project']],
        ],
    ],
];
$sameAs = array_values(array_filter([$profile->linkedin_url, $profile->github_url]));
if ($sameAs) { $personSchema['sameAs'] = $sameAs; }
@endphp
<script type="application/ld+json">{!! json_encode($personSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>
