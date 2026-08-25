<x-layouts.app :seo="$seo" :schema="$schema">
    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <article class="prose-legal max-w-2xl">
            <h1>{{ $title }}</h1>

            <p class="legal-meta">
                Last updated {{ \Illuminate\Support\Carbon::parse($lastUpdated)->isoFormat('D MMMM YYYY') }}
            </p>

            <p class="legal-intro">
                This notice explains what personal information {{ config('marrakech.brand.name') }} collects,
                why, how long we keep it, and what you can ask us to do with it. It describes what the site
                actually does — if we change how data is handled, this page changes with it.
            </p>

            <h2>Who is responsible</h2>
            <p>
                {{ App\Domain\Shared\Support\Company::legalName() }} operates this site and decides how the
                information described below is used.
                @if ($line = App\Domain\Shared\Support\Company::addressLine())
                    We are based at {{ $line }}.
                @endif
                @if ($email = App\Domain\Shared\Support\Company::email())
                    You can reach us about anything on this page at
                    <a href="mailto:{{ $email }}" class="underline">{{ $email }}</a>.
                @else
                    You can reach us through our <a href="{{ route('contact') }}" class="underline">contact form</a>.
                @endif
            </p>

            <h2>What we collect, and why</h2>

            <h3>When you send an enquiry or use the contact form</h3>
            <p>
                We store your name, your email address and, if you give one, your phone number, along with
                your message and any travel dates or group size you tell us. Where the enquiry concerns a
                specific tour, riad or restaurant, we record which one. We also log the page you sent it
                from, your IP address and your browser's user-agent string.
            </p>
            <p>
                We use this to answer you, and — where your enquiry concerns a listing run by a partner
                business — to pass your enquiry to that partner so they can reply. The IP address and
                user-agent are kept to identify spam and abuse. Our basis for this is your request that we
                respond to you, and our legitimate interest in keeping the forms usable.
            </p>

            <h3>When you subscribe to the newsletter</h3>
            <p>
                We store your email address and the date you confirmed. Subscribing takes two steps: you
                enter your address, and you are only added once you click the link we email you. Every
                newsletter contains an unsubscribe link, and unsubscribing takes effect immediately.
            </p>

            <h3>When you create an account</h3>
            <p>
                We store your name, your email address and a cryptographic hash of your password — never the
                password itself. An account exists so that the places you save follow you between devices.
            </p>

            <h3>When you save a place without an account</h3>
            <p>
                Your saved list is kept in your own browser's local storage and is not sent to us. Clearing
                your browser data clears the list, and we have no way to recover it.
            </p>

            <h3>When you leave a review</h3>
            <p>
                We store the name and country you enter, your rating and your text. Reviews are held
                unpublished until a member of staff checks them, and the name you choose is shown publicly
                once published.
            </p>

            <h2>Cookies and similar storage</h2>
            <p>
                This site sets a session cookie, which keeps you signed in and protects forms against
                cross-site request forgery. It is required for the site to work and is not used to track
                you across other websites. Your saved places are held in local storage, as described above.
            </p>
            <p>
                We do not currently run advertising or third-party analytics cookies. If that changes, this
                page will say so before the change takes effect.
            </p>

            <h2>Who else sees your information</h2>
            <p>
                We do not sell your personal information, and we do not share it for advertising. It is seen
                by: the partner business your enquiry is about, where that is the point of the enquiry; our
                hosting and email providers, who process it on our instructions in order to run the site and
                deliver our replies; and anyone we are legally obliged to disclose it to.
            </p>
            <p>
                If we begin taking payments online, card details will be handled by the payment provider
                directly and will never reach our servers.
            </p>

            <h2>How long we keep it</h2>
            <p>
                Enquiries and contact messages are kept for
                {{ round(config('marrakech.legal.lead_retention_days') / 365, 1) }} years from your last
                contact with us, then deleted. Newsletter subscriptions are kept until you unsubscribe.
                Account data is kept until you ask us to close the account. Published reviews stay up unless
                you ask us to remove yours.
            </p>

            <h2>Your rights</h2>
            <p>
                You can ask us for a copy of the information we hold about you, ask us to correct it, or ask
                us to delete it. You can object to how we are using it, and ask for it in a portable format.
                You can withdraw consent to marketing email at any time without giving a reason.
            </p>
            <p>
                Ask through the <a href="{{ route('contact') }}" class="underline">contact form</a>
                @if ($email = App\Domain\Shared\Support\Company::email())
                    or by emailing <a href="mailto:{{ $email }}" class="underline">{{ $email }}</a>@endif.
                We will respond within one month. If you are in the European Union or the United Kingdom,
                you may also complain to your national data protection authority; in Morocco, the authority
                is the CNDP.
            </p>

            <h2>Children</h2>
            <p>
                This site is written for adults planning travel and is not directed at children. We do not
                knowingly collect information from anyone under 16.
            </p>

            <h2>Changes to this notice</h2>
            <p>
                When this notice changes, the date at the top changes with it. Material changes to how we use
                information already collected will be announced before they take effect.
            </p>
        </article>
    </div>
</x-layouts.app>
