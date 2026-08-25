@php
    $analytics = config('marrakech.analytics');

    // Analytics never runs outside production: local and test traffic would pollute the
    // data, and CI has no business calling Google.
    $enabled = app()->isProduction();
@endphp

@if ($enabled && filled($analytics['search_console_token']))
    <meta name="google-site-verification" content="{{ $analytics['search_console_token'] }}">
@endif

@if ($enabled && filled($analytics['ga4_id']))
    {{--
        Loaded async and after the rest of the head so it cannot block rendering — §32 is
        explicit that analytics must not cost Core Web Vitals.

        IP anonymisation is on and ad-personalisation signals are off by default: a
        travel-guide site has no need for them, and it keeps the deployment closer to
        GDPR-defensible without a consent banner doing the work.
    --}}
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $analytics['ga4_id'] }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'granted'
        });
        gtag('config', @json($analytics['ga4_id']), { anonymize_ip: true });
    </script>
@endif

@if ($enabled && filled($analytics['clarity_id']))
    <script>
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", @json($analytics['clarity_id']));
    </script>
@endif
