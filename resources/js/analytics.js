/* Google Analytics page views for the Inertia SPA.
 *
 * Only the PATH is reported - never the query string. Member filters live in the URL (?search=, hp, ...),
 * so the default page_location would send members' names and phone numbers to Google.
 * Searching/filtering/sorting inside the same page does not count as a new page view. */
let lastPath = null;

export function trackPageView() {
    if (typeof window.gtag !== 'function' || location.pathname === lastPath) return;
    lastPath = location.pathname;
    window.gtag('event', 'page_view', {
        page_location: location.origin + location.pathname,
        page_path: location.pathname,
        page_title: document.title,
    });
}

export function setupAnalytics(router) {
    router.on('navigate', trackPageView);
    trackPageView(); // first page load (a no-op if the navigate event already reported it)
}
