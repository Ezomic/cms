<?php

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;

// Content migration (CMS-172, reaches prod via the deploy's migrate step). The
// three client case studies get the role, the team and the figures Robbin gave
// on 2026-12-27:
// - BlueVi: back-end developer and technical lead on parts of the platform;
//   started as the first developer, two teams with about 15 developers when he
//   left. No figure for the outcome.
// - Data-Exchange Portal: main tech lead; the team went from 2 to 5; about 600
//   partners integrated or migrated when he left.
// - Bioscape: tech lead who built the whole system, front end and back end,
//   beside one other person acting as product owner. The copy said the
//   integration and other parts were built by teammates; that is corrected.
// Each column is a compare-and-set: it is only replaced while it still holds
// the value that was live on 2026-12-27, so an edit made in the admin since
// then is left alone. The model is used so BustsHomeCache clears the cached
// home page.
return new class extends Migration
{
    /** @var array<string, array<string, array{0: string, 1: string}>> slug => column => [live value, new value] */
    private const CHANGES = [
        'bluevi' => [
            'description' => [
                'Long-running platform work on a Dutch occupational-health and absence-management (verzuim) SaaS used by employers, arbo services, and case managers.',
                'Back-end developer and technical lead on parts of a Dutch occupational-health and absence-management (verzuim) SaaS used by employers, arbo services, and case managers.',
            ],
            'description_nl' => [
                'Langlopend platformwerk aan een Nederlandse arbo- en verzuim-SaaS die door werkgevers, arbodiensten en casemanagers wordt gebruikt.',
                'Backendontwikkelaar en technisch lead op delen van een Nederlandse arbo- en verzuim-SaaS die door werkgevers, arbodiensten en casemanagers wordt gebruikt.',
            ],
            'outcome' => [
                'A verzuim platform that employers and arbo services rely on every day, kept stable and evolving through years of continuous backend work.',
                'I started as the first developer. When I left in 2022, two teams with about 15 developers worked on a platform that employers and arbo services rely on every day.',
            ],
            'outcome_nl' => [
                'Een verzuimplatform waar werkgevers en arbodiensten dagelijks op vertrouwen, stabiel gehouden en doorontwikkeld met jarenlang doorlopend backendwerk.',
                "Ik begon als eerste developer. Toen ik in 2022 vertrok, werkten twee teams met samen zo'n 15 developers aan een platform waar werkgevers en arbodiensten dagelijks op vertrouwen.",
            ],
            'body' => [
                <<<'HTML'
                    <p>BlueVi is a Dutch occupational-health and absence-management (verzuim) platform. Employers, arbo services, and case managers use it to register absence, follow return-to-work (re-integratie) trajectories, and stay on the right side of the Wet verbetering poortwachter, the legislation that sets the deadlines and obligations around long-term absence.</p>
                    <p>My role was long-running platform work on the Laravel and PHP backend: building and maintaining the features that keep that day-to-day workflow running, and keeping a large, long-lived codebase healthy over several years. It is the kind of product where correctness matters, the rules it encodes are legal obligations, and the people using it are managing real absence cases, so the emphasis was on a stable, dependable system rather than shipping fast and breaking things.</p>
                    HTML,
                <<<'HTML'
                    <p>BlueVi is a Dutch occupational-health and absence-management (verzuim) platform. Employers, arbo services, and case managers use it to register absence, follow return-to-work (re-integratie) trajectories, and stay on the right side of the Wet verbetering poortwachter, the legislation that sets the deadlines and obligations around long-term absence.</p>
                    <h2>My role</h2>
                    <p>I worked on BlueVi from 2018 to 2022 as a back-end developer, and as technical lead on parts of the platform. I started as the first developer. By the time I left, two teams with about 15 developers in total were working on it.</p>
                    <h2>The work</h2>
                    <p>The work was on the Laravel and PHP backend: building and maintaining the features that keep that day-to-day workflow running, and keeping a large, long-lived codebase healthy over several years. It is the kind of product where correctness matters, the rules it encodes are legal obligations, and the people using it are managing real absence cases, so the emphasis was on a stable, dependable system rather than shipping fast and breaking things.</p>
                    HTML,
            ],
            'body_nl' => [
                <<<'HTML'
                    <p>BlueVi is een Nederlands arbo- en verzuimplatform. Werkgevers, arbodiensten en casemanagers gebruiken het om verzuim te registreren, re-integratietrajecten te volgen en te voldoen aan de Wet verbetering poortwachter, de wetgeving die de termijnen en verplichtingen rond langdurig verzuim vastlegt.</p>
                    <p>Mijn rol was langlopend platformwerk op de Laravel- en PHP-backend: het bouwen en onderhouden van de functionaliteit die die dagelijkse workflow draaiende houdt, en het gezond houden van een grote, langlevende codebase over meerdere jaren. Het is het soort product waar correctheid telt, waar de regels die het vastlegt wettelijke verplichtingen zijn en waar de gebruikers echte verzuimdossiers beheren, dus lag de nadruk op een stabiel, betrouwbaar systeem in plaats van snel opleveren en dingen stukmaken.</p>
                    HTML,
                <<<'HTML'
                    <p>BlueVi is een Nederlands arbo- en verzuimplatform. Werkgevers, arbodiensten en casemanagers gebruiken het om verzuim te registreren, re-integratietrajecten te volgen en te voldoen aan de Wet verbetering poortwachter, de wetgeving die de termijnen en verplichtingen rond langdurig verzuim vastlegt.</p>
                    <h2>Mijn rol</h2>
                    <p>Ik werkte van 2018 tot 2022 aan BlueVi als backendontwikkelaar, en als technisch lead op delen van het platform. Ik begon als eerste developer. Toen ik vertrok, werkten er twee teams aan met samen zo'n 15 developers.</p>
                    <h2>Het werk</h2>
                    <p>Het werk zat in de Laravel- en PHP-backend: het bouwen en onderhouden van de functionaliteit die die dagelijkse workflow draaiende houdt, en het gezond houden van een grote, langlevende codebase over meerdere jaren. Het is het soort product waar correctheid telt, waar de regels die het vastlegt wettelijke verplichtingen zijn en waar de gebruikers echte verzuimdossiers beheren, dus lag de nadruk op een stabiel, betrouwbaar systeem in plaats van snel opleveren en dingen stukmaken.</p>
                    HTML,
            ],
        ],
        'data-exchange-portal' => [
            'description' => [
                "A data-exchange portal connecting a Dutch absence-management (verzuim) platform to external HR and payroll systems. It mapped each partner's incoming data into the canonical format our API accepted, so partners could be moved onto it and exchange data every day.",
                "A data-exchange portal connecting a Dutch absence-management (verzuim) platform to external HR and payroll systems, with me as main tech lead. It mapped each partner's incoming data into the canonical format our API accepted, so partners could be moved onto it and exchange data every day.",
            ],
            'description_nl' => [
                'Een uitwisselingsportaal dat een Nederlands verzuimplatform koppelde aan externe HR- en salarissystemen. Het zette de binnenkomende data van elke partner om naar het canonieke formaat dat onze API accepteerde, zodat partners erop overgezet konden worden en dagelijks gegevens uitwisselden.',
                'Een uitwisselingsportaal dat een Nederlands verzuimplatform koppelde aan externe HR- en salarissystemen, met mij als tech lead. Het zette de binnenkomende data van elke partner om naar het canonieke formaat dat onze API accepteerde, zodat partners erop overgezet konden worden en dagelijks gegevens uitwisselden.',
            ],
            'outcome' => [
                'Live within a week, it became the working integration route for onboarding partners at scale.',
                'Live within a week. By the time I left, about 600 partners had been integrated or migrated through it.',
            ],
            'outcome_nl' => [
                'Binnen een week live, en daarna de vaste integratieroute om partners op schaal aan te sluiten.',
                'Binnen een week live. Toen ik vertrok, waren er ongeveer 600 partners mee gekoppeld of gemigreerd.',
            ],
            'body' => [
                <<<'HTML'
                    <h2>The challenge</h2>
                    <p>At the core was a mapping problem: incoming data arrived in each external system's format and had to be translated into ours before our API would accept it. What made that hard wasn't volume. It was that the data couldn't be trusted to be clean or consistent, and there was little time to build for it.</p>
                    <p>Some disagreements were subtle enough to slip past a naive translation. A recurring one was date-range semantics: one system treated a range's end date as exclusive ("up to"), the other as inclusive ("up to and including"). Map it across without accounting for that and every affected record lands off by a day, an error that never throws. It just silently produces a wrong case file. Field-level rules diverged the same way: a field mandatory on our side could be optional or nullable on theirs, and the reverse.</p>
                    <p>On top of that, some incoming data was simply incorrect or corrupt, occasionally describing a state that could not legally exist in our own system. So the layer could not just translate faithfully. It had to recognise impossible input and refuse it rather than force it through.</p>
                    <p>And it all happened against a moving target. New mapping edge cases kept surfacing while partners were already live in production, which meant fixing the mapping and repairing the data it had already written, directly on the production server, under real customers.</p>
                    <h2>What I built</h2>
                    <ul>
                        <li>The mapping layer that transformed each partner's incoming data into the canonical format our API accepted, designed and taken live in roughly a week under a hard deadline.</li>
                        <li>A validation and error-handling layer inside that mapping, reconciling conflicting rules between the two systems (inclusive versus exclusive date ranges, mismatched required and nullable fields) and rejecting corrupt or impossible input instead of letting it corrupt a case file.</li>
                        <li>Integration management on top of the pipeline: tooling to configure and oversee the partner integrations and their data exchange as their number grew.</li>
                        <li>Full-stack work across this feature and the wider platform, from the Laravel/PHP backend through the jQuery and Bootstrap frontend.</li>
                    </ul>
                    HTML,
                <<<'HTML'
                    <h2>The challenge</h2>
                    <p>At the core was a mapping problem: incoming data arrived in each external system's format and had to be translated into ours before our API would accept it. What made that hard wasn't volume. It was that the data couldn't be trusted to be clean or consistent, and there was little time to build for it.</p>
                    <p>Some disagreements were subtle enough to slip past a naive translation. A recurring one was date-range semantics: one system treated a range's end date as exclusive ("up to"), the other as inclusive ("up to and including"). Map it across without accounting for that and every affected record lands off by a day, an error that never throws. It just silently produces a wrong case file. Field-level rules diverged the same way: a field mandatory on our side could be optional or nullable on theirs, and the reverse.</p>
                    <p>On top of that, some incoming data was simply incorrect or corrupt, occasionally describing a state that could not legally exist in our own system. So the layer could not just translate faithfully. It had to recognise impossible input and refuse it rather than force it through.</p>
                    <p>And it all happened against a moving target. New mapping edge cases kept surfacing while partners were already live in production, which meant fixing the mapping and repairing the data it had already written, directly on the production server, under real customers.</p>
                    <h2>My role</h2>
                    <p>I was the main tech lead of the project, from 2021 to 2022. It started with two people, me included; when I left the team was five. By then about 600 partners had been integrated or migrated.</p>
                    <h2>What I built</h2>
                    <ul>
                        <li>The mapping layer that transformed each partner's incoming data into the canonical format our API accepted, designed and taken live in roughly a week under a hard deadline.</li>
                        <li>A validation and error-handling layer inside that mapping, reconciling conflicting rules between the two systems (inclusive versus exclusive date ranges, mismatched required and nullable fields) and rejecting corrupt or impossible input instead of letting it corrupt a case file.</li>
                        <li>Integration management on top of the pipeline: tooling to configure and oversee the partner integrations and their data exchange as their number grew.</li>
                        <li>Full-stack work across this feature and the wider platform, from the Laravel/PHP backend through the jQuery and Bootstrap frontend.</li>
                    </ul>
                    HTML,
            ],
            'body_nl' => [
                <<<'HTML'
                    <h2>De uitdaging</h2>
                    <p>De kern was een mappingprobleem: binnenkomende data kwam binnen in het formaat van elk extern systeem en moest naar dat van ons worden vertaald voordat onze API het accepteerde. Het lastige zat niet in het volume, maar in het feit dat de data niet te vertrouwen was op schoonheid of consistentie, en dat er weinig tijd was om ervoor te bouwen.</p>
                    <p>Sommige verschillen waren subtiel genoeg om door een naïeve vertaling te glippen. Een terugkerend geval was de betekenis van datumranges: het ene systeem behandelde de einddatum als exclusief ("tot"), het andere als inclusief ("tot en met"). Zet je dat over zonder er rekening mee te houden, dan valt elk betrokken record een dag verkeerd, een fout die nooit een melding geeft. Het levert stilletjes een verkeerd dossier op. Veldregels liepen op dezelfde manier uiteen: een veld dat bij ons verplicht was, kon bij hen optioneel of leeg zijn, en andersom.</p>
                    <p>Daarbovenop was sommige binnenkomende data simpelweg onjuist of corrupt, soms met een toestand die in ons eigen systeem helemaal niet kon bestaan. De laag mocht dus niet klakkeloos vertalen. Hij moest onmogelijke invoer herkennen en weigeren in plaats van er doorheen te duwen.</p>
                    <p>En dat alles gebeurde op een bewegend doel. Er bleven nieuwe mapping-uitzonderingen opduiken terwijl partners al live in productie stonden, wat betekende dat de mapping werd gefixt en de al weggeschreven data werd hersteld, rechtstreeks op de productieserver, onder echte klanten.</p>
                    <h2>Wat ik heb gebouwd</h2>
                    <ul>
                        <li>De mappinglaag die de binnenkomende data van elke partner omzette naar het canonieke formaat dat onze API accepteerde, ontworpen en in ongeveer een week live gezet onder een strakke deadline.</li>
                        <li>Een validatie- en foutafhandelingslaag binnen die mapping, die botsende regels tussen de twee systemen met elkaar verzoende (inclusieve versus exclusieve datumranges, verschillen in verplichte en lege velden) en corrupte of onmogelijke invoer weigerde in plaats van er een dossier mee te vervuilen.</li>
                        <li>Integratiebeheer bovenop de pijplijn: tooling om de partnerintegraties en hun data-uitwisseling in te richten en te bewaken naarmate hun aantal groeide.</li>
                        <li>Full-stack werk aan deze functionaliteit en het bredere platform, van de Laravel/PHP-backend tot de frontend in jQuery en Bootstrap.</li>
                    </ul>
                    HTML,
                <<<'HTML'
                    <h2>De uitdaging</h2>
                    <p>De kern was een mappingprobleem: binnenkomende data kwam binnen in het formaat van elk extern systeem en moest naar dat van ons worden vertaald voordat onze API het accepteerde. Het lastige zat niet in het volume, maar in het feit dat de data niet te vertrouwen was op schoonheid of consistentie, en dat er weinig tijd was om ervoor te bouwen.</p>
                    <p>Sommige verschillen waren subtiel genoeg om door een naïeve vertaling te glippen. Een terugkerend geval was de betekenis van datumranges: het ene systeem behandelde de einddatum als exclusief ("tot"), het andere als inclusief ("tot en met"). Zet je dat over zonder er rekening mee te houden, dan valt elk betrokken record een dag verkeerd, een fout die nooit een melding geeft. Het levert stilletjes een verkeerd dossier op. Veldregels liepen op dezelfde manier uiteen: een veld dat bij ons verplicht was, kon bij hen optioneel of leeg zijn, en andersom.</p>
                    <p>Daarbovenop was sommige binnenkomende data simpelweg onjuist of corrupt, soms met een toestand die in ons eigen systeem helemaal niet kon bestaan. De laag mocht dus niet klakkeloos vertalen. Hij moest onmogelijke invoer herkennen en weigeren in plaats van er doorheen te duwen.</p>
                    <p>En dat alles gebeurde op een bewegend doel. Er bleven nieuwe mapping-uitzonderingen opduiken terwijl partners al live in productie stonden, wat betekende dat de mapping werd gefixt en de al weggeschreven data werd hersteld, rechtstreeks op de productieserver, onder echte klanten.</p>
                    <h2>Mijn rol</h2>
                    <p>Ik was van 2021 tot 2022 de tech lead van het project. We begonnen met twee mensen, mijzelf meegerekend; toen ik vertrok, bestond het team uit vijf. Op dat moment waren er ongeveer 600 partners gekoppeld of gemigreerd.</p>
                    <h2>Wat ik heb gebouwd</h2>
                    <ul>
                        <li>De mappinglaag die de binnenkomende data van elke partner omzette naar het canonieke formaat dat onze API accepteerde, ontworpen en in ongeveer een week live gezet onder een strakke deadline.</li>
                        <li>Een validatie- en foutafhandelingslaag binnen die mapping, die botsende regels tussen de twee systemen met elkaar verzoende (inclusieve versus exclusieve datumranges, verschillen in verplichte en lege velden) en corrupte of onmogelijke invoer weigerde in plaats van er een dossier mee te vervuilen.</li>
                        <li>Integratiebeheer bovenop de pijplijn: tooling om de partnerintegraties en hun data-uitwisseling in te richten en te bewaken naarmate hun aantal groeide.</li>
                        <li>Full-stack werk aan deze functionaliteit en het bredere platform, van de Laravel/PHP-backend tot de frontend in jQuery en Bootstrap.</li>
                    </ul>
                    HTML,
            ],
        ],
        'bioscape' => [
            'description' => [
                'A multi-tenant web platform where customers of a Dutch sustainability assessment organisation mark sites on a map, with a backend integration, built by my teammates, that connects to an external urban-planning simulation platform.',
                'A multi-tenant web platform where customers of a Dutch sustainability assessment organisation mark sites on a map. I built the whole system as tech lead, front end and back end, including the backend integration with an external urban-planning simulation platform.',
            ],
            'description_nl' => [
                'Een multi-tenant webplatform waarop klanten van een Nederlandse organisatie voor duurzaamheidsbeoordeling locaties op een kaart vastleggen, met een backendkoppeling, gebouwd door mijn teamgenoten, met een extern simulatieplatform voor ruimtelijke planning.',
                'Een multi-tenant webplatform waarop klanten van een Nederlandse organisatie voor duurzaamheidsbeoordeling locaties op een kaart vastleggen. Ik bouwde het hele systeem als tech lead, frontend en backend, inclusief de backendkoppeling met een extern simulatieplatform voor ruimtelijke planning.',
            ],
            'outcome' => [
                'The foundation we built in about two months (accounts, project administration and map-based site capture) went into the first version, which went live for the client in 2022.',
                'The foundation I built in about two months (accounts, project administration and map-based site capture) went into the first version, which went live for the client in 2022.',
            ],
            'outcome_nl' => [
                'De basis die we in ongeveer twee maanden bouwden (accounts, projectbeheer en het vastleggen van locaties op de kaart) ging mee in de eerste versie, die in 2022 live ging bij de opdrachtgever.',
                'De basis die ik in ongeveer twee maanden bouwde (accounts, projectbeheer en het vastleggen van locaties op de kaart) ging mee in de eerste versie, die in 2022 live ging bij de opdrachtgever.',
            ],
            'body' => [
                <<<'HTML'
                    <h2>The challenge</h2>
                    <p>The client analyses how sites perform on sustainability themes such as climate and greenery. Much of that analysis depends on spatial calculations in an external 3D urban-planning simulation platform. Before those calculations can run, a project has to be set up there with the right location and analysis settings, and afterwards the results have to be collected. Doing that by hand for every site was never going to hold up as the number of sites grew.</p>
                    <p>What they needed was a web platform where their customers could mark a site themselves, by drawing it on a map or uploading a GeoJSON file, with the calculation work handled behind the scenes. That meant a multi-tenant application with customers, organisations, users and roles, a map-based way to capture geometry, and an integration with a third-party API that works through stateful, multi-step workflows. My two teammates handled that integration and the reporting side. My focus was the application foundation, the front end and the map.</p>
                    <p>I worked on it as a freelancer, subcontracted through a small development agency that put together a team of three developers. Over roughly two months we built the foundation of the first version, and the platform went live for the client later that year.</p>
                    <h2>What I built</h2>
                    <ul>
                        <li>The Laravel application foundation: the initial data model for customers, organisations, projects, users and addresses, and the Action class pattern used across the API, with a PaginateAction base class for page, filter and sort input and a small make:action command to scaffold new actions.</li>
                        <li>The Vue 3 single-page app: routing, Pinia state, vue-i18n with Dutch translations for most screens and the groundwork for English, and reusable layout, table and form components built with Tailwind CSS and Tailwind UI patterns.</li>
                        <li>The admin screens for users, customers, organisations and projects, including their API endpoints, form requests and API resources.</li>
                        <li>Authentication for the SPA using Laravel Sanctum's cookie-based sessions: username login with a remember-me option, forgot-password and reset-password endpoints with an emailed reset link, and a profile page where users update their details and preferred language.</li>
                        <li>The project map screen on Google Maps: drawn site polygons saved through the areas API and redrawn on the map, plus a GeoJSON upload wired to a teammate's import logic, which I moved into its own endpoint.</li>
                        <li>Together with a teammate: the role and permission data model with four predefined roles, returned with the signed-in account so the SPA could read a user's permissions.</li>
                    </ul>
                    HTML,
                <<<'HTML'
                    <h2>The challenge</h2>
                    <p>The client analyses how sites perform on sustainability themes such as climate and greenery. Much of that analysis depends on spatial calculations in an external 3D urban-planning simulation platform. Before those calculations can run, a project has to be set up there with the right location and analysis settings, and afterwards the results have to be collected. Doing that by hand for every site was never going to hold up as the number of sites grew.</p>
                    <p>What they needed was a web platform where their customers could mark a site themselves, by drawing it on a map or uploading a GeoJSON file, with the calculation work handled behind the scenes. That meant a multi-tenant application with customers, organisations, users and roles, a map-based way to capture geometry, and an integration with a third-party API that works through stateful, multi-step workflows.</p>
                    <h2>My role</h2>
                    <p>I was the tech lead and built the whole system, front end and back end. I worked with one other person, who acted as product owner. I did this as a freelancer, subcontracted through a small development agency. Over roughly two months I built the foundation of the first version, and the platform went live for the client later that year.</p>
                    <h2>What I built</h2>
                    <ul>
                        <li>The Laravel application foundation: the initial data model for customers, organisations, projects, users and addresses, and the Action class pattern used across the API, with a PaginateAction base class for page, filter and sort input and a small make:action command to scaffold new actions.</li>
                        <li>The Vue 3 single-page app: routing, Pinia state, vue-i18n with Dutch translations for most screens and the groundwork for English, and reusable layout, table and form components built with Tailwind CSS and Tailwind UI patterns.</li>
                        <li>The admin screens for users, customers, organisations and projects, including their API endpoints, form requests and API resources.</li>
                        <li>Authentication for the SPA using Laravel Sanctum's cookie-based sessions: username login with a remember-me option, forgot-password and reset-password endpoints with an emailed reset link, and a profile page where users update their details and preferred language.</li>
                        <li>The project map screen on Google Maps: drawn site polygons saved through the areas API and redrawn on the map, plus a GeoJSON upload with its import logic in its own endpoint.</li>
                        <li>The role and permission data model with four predefined roles, returned with the signed-in account so the SPA could read a user's permissions.</li>
                        <li>The backend integration with the external urban-planning simulation platform, which works through stateful, multi-step API workflows.</li>
                    </ul>
                    HTML,
            ],
            'body_nl' => [
                <<<'HTML'
                    <h2>De uitdaging</h2>
                    <p>De opdrachtgever brengt in kaart hoe locaties scoren op duurzaamheidsthema's zoals klimaat en groen. Een groot deel van dat werk leunt op ruimtelijke berekeningen in een extern 3D-simulatieplatform voor ruimtelijke planning. Voordat die berekeningen kunnen draaien, moet daar een project worden aangemaakt met de juiste locatie en analyse-instellingen, en daarna moeten de resultaten worden opgehaald. Dat handmatig doen voor elke locatie was niet vol te houden naarmate het aantal locaties groeide.</p>
                    <p>De opdrachtgever had een webplatform nodig waarop haar klanten zelf een locatie konden vastleggen, door die op een kaart te tekenen of een GeoJSON-bestand te uploaden, terwijl het rekenwerk op de achtergrond werd afgehandeld. Dat betekende een multi-tenant applicatie met klanten, organisaties, gebruikers en rollen, een kaartinterface om geometrie vast te leggen en een koppeling met een externe API die werkt met stateful workflows in meerdere stappen. Die koppeling en de rapportage lagen bij mijn twee teamgenoten. Ik richtte me op de basis van de applicatie, de frontend en de kaart.</p>
                    <p>Ik werkte eraan als freelancer, ingehuurd via een klein ontwikkelbureau dat een team van drie developers samenstelde. In een periode van ongeveer twee maanden bouwden we de basis van de eerste versie en later dat jaar ging het platform live bij de opdrachtgever.</p>
                    <h2>Wat ik heb gebouwd</h2>
                    <ul>
                        <li>De basis van de Laravel-applicatie: het eerste datamodel voor klanten, organisaties, projecten, gebruikers en adressen, en het patroon met Action-classes dat in de hele API terugkomt, met een PaginateAction-basisclass voor paginering, filters en sortering en een klein make:action-commando om nieuwe actions op te zetten.</li>
                        <li>De Vue 3 single-page app: routing, Pinia-state, vue-i18n met Nederlandse vertalingen voor de meeste schermen en een aanzet voor Engels, en herbruikbare componenten voor layout, tabellen en formulieren, opgemaakt met Tailwind CSS en patronen uit Tailwind UI.</li>
                        <li>De beheerschermen voor gebruikers, klanten, organisaties en projecten, inclusief de bijbehorende API-endpoints, form requests en API resources.</li>
                        <li>Authenticatie voor de SPA met de cookiegebaseerde sessies van Laravel Sanctum: inloggen met gebruikersnaam en een 'onthoud mij'-optie, endpoints voor wachtwoord vergeten en resetten met een resetlink per e-mail, en een profielpagina waarop gebruikers hun gegevens en voorkeurstaal aanpassen.</li>
                        <li>Het kaartscherm van een project op Google Maps: getekende locatiepolygonen worden via de areas-API bewaard en daarna opnieuw op de kaart getoond, plus een GeoJSON-upload die gekoppeld is aan de importlogica van een teamgenoot, die ik naar een eigen endpoint verplaatste.</li>
                        <li>Samen met een teamgenoot: het datamodel voor rollen en rechten met vier standaardrollen, meegestuurd met het ingelogde account zodat de SPA de rechten van een gebruiker kon uitlezen.</li>
                    </ul>
                    HTML,
                <<<'HTML'
                    <h2>De uitdaging</h2>
                    <p>De opdrachtgever brengt in kaart hoe locaties scoren op duurzaamheidsthema's zoals klimaat en groen. Een groot deel van dat werk leunt op ruimtelijke berekeningen in een extern 3D-simulatieplatform voor ruimtelijke planning. Voordat die berekeningen kunnen draaien, moet daar een project worden aangemaakt met de juiste locatie en analyse-instellingen, en daarna moeten de resultaten worden opgehaald. Dat handmatig doen voor elke locatie was niet vol te houden naarmate het aantal locaties groeide.</p>
                    <p>De opdrachtgever had een webplatform nodig waarop haar klanten zelf een locatie konden vastleggen, door die op een kaart te tekenen of een GeoJSON-bestand te uploaden, terwijl het rekenwerk op de achtergrond werd afgehandeld. Dat betekende een multi-tenant applicatie met klanten, organisaties, gebruikers en rollen, een kaartinterface om geometrie vast te leggen en een koppeling met een externe API die werkt met stateful workflows in meerdere stappen.</p>
                    <h2>Mijn rol</h2>
                    <p>Ik was de tech lead en bouwde het hele systeem, frontend en backend. Ik werkte samen met één andere persoon, die de rol van product owner had. Ik deed dit als freelancer, ingehuurd via een klein ontwikkelbureau. In ongeveer twee maanden bouwde ik de basis van de eerste versie en later dat jaar ging het platform live bij de opdrachtgever.</p>
                    <h2>Wat ik heb gebouwd</h2>
                    <ul>
                        <li>De basis van de Laravel-applicatie: het eerste datamodel voor klanten, organisaties, projecten, gebruikers en adressen, en het patroon met Action-classes dat in de hele API terugkomt, met een PaginateAction-basisclass voor paginering, filters en sortering en een klein make:action-commando om nieuwe actions op te zetten.</li>
                        <li>De Vue 3 single-page app: routing, Pinia-state, vue-i18n met Nederlandse vertalingen voor de meeste schermen en een aanzet voor Engels, en herbruikbare componenten voor layout, tabellen en formulieren, opgemaakt met Tailwind CSS en patronen uit Tailwind UI.</li>
                        <li>De beheerschermen voor gebruikers, klanten, organisaties en projecten, inclusief de bijbehorende API-endpoints, form requests en API resources.</li>
                        <li>Authenticatie voor de SPA met de cookiegebaseerde sessies van Laravel Sanctum: inloggen met gebruikersnaam en een 'onthoud mij'-optie, endpoints voor wachtwoord vergeten en resetten met een resetlink per e-mail, en een profielpagina waarop gebruikers hun gegevens en voorkeurstaal aanpassen.</li>
                        <li>Het kaartscherm van een project op Google Maps: getekende locatiepolygonen worden via de areas-API bewaard en daarna opnieuw op de kaart getoond, plus een GeoJSON-upload met de importlogica in een eigen endpoint.</li>
                        <li>Het datamodel voor rollen en rechten met vier standaardrollen, meegestuurd met het ingelogde account zodat de SPA de rechten van een gebruiker kon uitlezen.</li>
                        <li>De backendkoppeling met het externe simulatieplatform voor ruimtelijke planning, dat werkt met stateful API-workflows in meerdere stappen.</li>
                    </ul>
                    HTML,
            ],
        ],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        foreach (self::CHANGES as $slug => $columns) {
            $project = Project::withTrashed()->where('slug', $slug)->first();

            if ($project === null) {
                continue;
            }

            $changes = [];

            foreach ($columns as $column => $values) {
                if ($project->getAttribute($column) === $values[$from]) {
                    $changes[$column] = $values[$to];
                }
            }

            if ($changes !== []) {
                $project->update($changes);
            }
        }
    }
};
