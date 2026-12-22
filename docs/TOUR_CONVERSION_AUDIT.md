# Tour discovery and inquiries

Issue #170 compares the English and Vietnamese public site with dev at `9cad2fa`. The review used local data, approved copy and existing photography. No production traffic or customer data was inspected. These findings describe what travelers can see and do. The effect on sales and organic search remains unmeasured.

## Where travelers had to work harder

| Page | Observation | What changed |
| --- | --- | --- |
| Home | The group photo introduced the team but left the landscape small. Separate lines repeated the guide benefit. | A wide photograph shows the ride. One sentence explains the local guide and deposit policy. Travelers can choose a destination and duration, ask on WhatsApp or request a custom trip. |
| Tour results | Rates sat below supporting details. Repeated “View details” links gave little information about the next page. | The rate follows the route name. A labeled itinerary link identifies the trip. Duration, quick filters and detailed filters stay available. |
| Tour detail | Visitors on a phone had to move between route information and the request action. A floating contact control could overlap the form. | Dates and party size are grouped with pricing and the request button. The floating contact control yields to the form. Itineraries, inclusions and conditions remain available. |
| Inquiry | The generic service heading made the selected route harder to check. Optional information competed with the first required fields. | The selected trip is the heading. Pickup and riding format expand on demand, including on validation errors or when prefilled. The team still confirms availability. |
| Rentals | Comparison and filter controls pushed bikes down the page. | Visitors see daily rates and availability actions earlier. Filter and comparison tools use native disclosures and preserve selections. |
| Riding lessons | A title and a small rate gave little sense of the lesson. | The supplied photo, a short description of what riders practise and the published daily rate now appear together. The full frame, price and lesson link were checked at 18 widths per language. |
| Search and sharing | Category metadata saved by editors was ignored. Paged titles repeated and a hero could be used as the organization logo. | Use category overrides, localize catalog titles and page numbers, separate the logo from the share image and keep published media checks. |

The team introduction stays on About. The homepage keeps the story link and guest reviews. The existing archive frame appears in the story as WebP. The hero source is 900 × 600 and looks softer on large screens. A wider original of the same scene with the motorbike on the right would improve it. The current photo remains usable.

## Full catalog preview and About page

The initial base import showed three tours and two rentals. In an isolated **local** preview database with a test Owner, build the assets, then load the approved fleet before the legacy base catalog. This order preserves the $5 Honda Air Blade rate from #97. The fleet importer deliberately keeps existing prices, including an older $50 sample rate if the base import runs first. Do not use these commands to overwrite editor content.

```sh
npm run build
php artisan content:load-approved --rental-fleet
php artisan content:load-approved
php artisan content:load-approved --multi-day-collection
php artisan content:load-approved --da-lat-reviews
```

The combined preview has 10 public tours and 8 rental models, including the CRF300L. The homepage shows three featured entries in each group and the published totals beside the catalog links. Counts follow the same locale and publication filters as the cards. The additional tour draft stays private.

The About story previously used the 56rem legal text width. It now shares both outer edges with the photo, rider team and catalog links. Desktop headings and paragraphs use two aligned columns and stack on mobile. Browser checks confirmed matching edges at 320, 375, 768, 912, 1024, 1280, 1440, 1880 and 1920 pixels in both languages. Both catalogs loaded every cover image.

## Homepage follow-up

The owner requested a shorter homepage. The destination list, team introduction and reasons to ride were removed from Home. The finder still filters by destination and individual tours can still link to published destination guides. Guest reviews follow the journal and sit directly above the ride options, with the FAQ next.

A legacy rule changed only the last card to a horizontal layout at tablet widths. All featured cards now stack on phones, use matching image and text columns on tablets, and share a row on larger screens. A Chrome check covered 23 widths in each language from 320 to 1850 pixels, including 768, 980 and the layout boundaries. The tour photos and itinerary buttons shared their bottom edges throughout the horizontal layout. The final homepage Hallmark render reported zero failures and warnings with 29 instances of the existing style exceptions.

## Verification

- `npm run build`, `node --check resources/js/service-actions.js`, `php vendor/bin/pint --test` and `git diff --check` passed. The build reports an optional font fallback dependency.
- `php artisan test` passed on SQLite with 141 tests and 3,888 assertions. Coverage includes both languages, category metadata, price order, date and group handoff, inquiry validation and duplicate prevention.
- Six category pages shared descriptions with their parent catalogs. Localized descriptions now include the category when no editorial override or introduction exists. The local server-rendered crawl followed linked English and Vietnamese paths without query strings. All 70 returned 200 with one H1, unique titles and unique nonempty descriptions. With indexing enabled for the check, 66 had self-canonicals and reciprocal language links. Search and trip planning stayed noindex in both languages. All 108 JSON-LD blocks parsed. Parsing alone does not establish eligibility for search enhancements.
- The initial Hallmark comparison recorded six before views and checked ten after views across phone, tablet and desktop widths. Before, it reported 14 failures and 67 design findings. After, it reported one comparison failure, no warnings and 108 instances of six documented layout exceptions. These cover compact first screens, wrapped links, spacing, disclosure bounds, booking sidebars and gaps containing controls or photos. Counts span different numbers of pages.
- All 86 recorded links matched before the requested removal of the destination and team sections. Hallmark reported 27/29 fields because a new session changed the values of `_token` and `request_id`. A separate HTML check verified all 29 distinct names in their original forms, including nonempty hidden values for both. Reusing those values would be incorrect. Five headings changed. The 10-day policy and international contact number remain. Only the image format changed for the archival scene.
- The route finder, tour request, contact submission and rental comparison use ordinary links or GET/POST forms. The crawl and Laravel request tests run without browser scripts. A local Chrome check in both languages confirmed that choosing a two- to three-day tour, entering a date and three guests, opening the inquiry, comparing two bikes and opening a rental inquiry work with JavaScript disabled at 375px and enabled at 1024px. No submissions were sent from the browser. Updating totals in place still requires JavaScript.

## What to measure after an approved release

Compare equivalent periods by language, device and landing page. Watch search impressions, clicks and click-through rate for tour and rental searches. Compare visits to itinerary pages with distinct successful inquiries for those tours. Exclude retries, internal traffic and spam. Count WhatsApp and Zalo clicks separately from submitted requests. Use confirmed bookings to evaluate sales where those records are available. No new tracking was added.

Review alongside the open homepage proposal #169 before merging. Both proposals touch the story, navigation and shared styling. The two homepage implementations require reconciliation if both proceed. Deployment requires Owner approval.
