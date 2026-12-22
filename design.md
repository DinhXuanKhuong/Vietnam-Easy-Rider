# Buon Ma Thuot Easy Rider

## Shared system
Keep the editorial travel direction across the bilingual public site. Lead with
the ride, make published prices easy to compare and ask for a request.
The team confirms availability. Respect the editor’s titles and prices.

## Type and colour
Use the self-hosted Lora 600 for titles and Be Vietnam Pro 400 and 600 for
body, navigation and labels. Use sentence case, balanced headings and
tabular figures for prices. Use only the variables in resources/css/site/tokens.css.
Forest headings on warm paper, terracotta for the main action and price,
ink for text, muted for captions, sand for hairlines and stroke-input for fields.

## Composition
Use the shared .wrap at 76rem, responsive 24px gaps, and generous section
spacing. Use one frame per object. Prefer borders or whitespace to shadows.
Use wide documentary photography in the hero. Give metadata less weight
than the route name. Put the price and action near the top on narrow screens.
Never truncate approved names, quotes or terms. Avoid eyebrows, decorative
dots, arrows on links, uppercase labels and middle-dot separators.

## Controls
Maintain 44px touch targets and immediate visible focus. Keep all fields,
routes and script hooks. Use native disclosures for additional detail.
Keep the main flow usable without JavaScript. Support reduced motion and
check both locales at 320, 375, 768, 1280 and 1440px.

## Exports
The Blade views in resources/views/site use the stylesheet assembled by
scripts/build-site.mjs from the existing preview, site tokens, and public
components under resources/css/site. Run npm run build after editing.
