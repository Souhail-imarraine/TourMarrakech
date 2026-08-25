<x-layouts.app :seo="$seo" :schema="$schema">
    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <article class="prose-legal max-w-2xl">
            <h1>{{ $title }}</h1>

            <p class="legal-meta">
                Last updated {{ \Illuminate\Support\Carbon::parse($lastUpdated)->isoFormat('D MMMM YYYY') }}
            </p>

            <p class="legal-intro">
                These terms apply to your use of {{ config('marrakech.brand.name') }}. Using the site means
                accepting them.
            </p>

            <h2>What this site is</h2>
            <p>
                An editorial guide to Marrakech. We describe activities, places, tours, restaurants and
                accommodation, and we pass enquiries to the businesses that run them. Unless a page says
                otherwise, we are not the operator of the experiences described, and a listing here is not
                a contract with us.
            </p>

            <h2>Accuracy</h2>
            <p>
                We check what we publish and date it, but details in Marrakech change constantly — opening
                hours, prices, menus and whether a business is still trading. Information here is offered in
                good faith and without warranty. Confirm anything your trip depends on directly with the
                business before you travel or pay.
            </p>
            <p>
                If you find something wrong, please
                <a href="{{ route('contact') }}" class="underline">tell us</a> — corrections are welcome and
                acted on.
            </p>

            <h2>Enquiries and bookings</h2>
            <p>
                Sending an enquiry reserves nothing and charges nothing. It is a question, and it becomes a
                booking only when the operator confirms availability and you accept their terms. Where a
                booking is made with a partner business, that business is responsible for delivering it, and
                their cancellation and refund terms apply.
            </p>

            <h2>Commission</h2>
            <p>
                We may earn a commission on some bookings made through enquiries sent from this site. This
                never affects what we recommend or the order in which listings appear, and nobody can pay
                for editorial coverage.
            </p>

            <h2>Your contributions</h2>
            <p>
                If you submit a review, you confirm it reflects your genuine experience and that it is yours
                to submit. You give us permission to publish, edit for length and clarity, and remove it. We
                do not publish reviews we believe to be fake, paid for, or written about a business by a
                competitor.
            </p>

            <h2>Our content</h2>
            <p>
                The text, photographs, and design on this site belong to us or are used with permission. You
                are welcome to quote a short extract with a link back. Republishing whole guides, or using
                our material to train a commercial model, requires our written permission.
            </p>

            <h2>Acceptable use</h2>
            <p>
                Do not use this site to break the law, submit false or abusive content, attempt to gain
                access to systems or accounts that are not yours, or scrape it at a rate that degrades it
                for other people. We may withdraw access where any of that happens.
            </p>

            <h2>Liability</h2>
            <p>
                Travel carries risk that no guide can remove. To the extent the law allows, we are not
                liable for loss arising from decisions taken on the basis of information here, from dealings
                with businesses we describe, or from the site being unavailable. Nothing in these terms
                limits liability that cannot lawfully be limited, including for death or personal injury
                caused by negligence, or for fraud.
            </p>

            <h2>Links to other sites</h2>
            <p>
                Where we link elsewhere, we do not control that site and are not responsible for its content
                or its handling of your data.
            </p>

            <h2>Changes and governing law</h2>
            <p>
                We may update these terms; the date above shows when they last changed, and continuing to
                use the site means accepting the current version. These terms are governed by Moroccan law,
                and the courts of Marrakech have jurisdiction, save where consumer protection law in your
                country of residence gives you the right to bring proceedings locally.
            </p>

            <p>
                How we handle personal information is set out separately in our
                <a href="{{ route('privacy') }}" class="underline">privacy policy</a>.
            </p>
        </article>
    </div>
</x-layouts.app>
