# Self-hosted galleries + WHCC printing: plan (2026-12-03, draft for Donald)

Sources: repo audit; WHCC findings in ~/Documents/research/whcc-api-2026-12-03.md (WHCC developer docs).

## What exists
Gallery/Photo/Album/ShareToken models, admin CRUD + uploader, password share links, single and zip download, client portal gallery view, image variants (PhotoIngestionService), Square + PayPal gateways, Pic-Time importer.
Gaps: share page is a bare grid (no lightbox, favorites, cart), no store tables, no album flow, prod disk has ~15 GB free (4 photos / 1 gallery today).

## WHCC facts that shape the plan
- API access: test key self-service now; live key needs WHCC review (time unknown), so request early. No API fee stated.
- Prints and simple products: fully headless (catalog -> configured product -> calculate price/shipping/tax -> submit). Drop-ship to the client, WHCC bills Donald wholesale, we collect retail.
- Albums/books: NO headless layout. They use WHCC's own Album Editor via an edit link, so album ordering = our gallery hands photos to WHCC's editor, client designs there, returns to us to pay. We cannot build our own album layout tool.
- Status via webhooks (accepted/rejected/shipped/cancelled).

## Phases
0. **Storage (needs Donald OK, ~$3/TB/mo):** originals on object/bulk storage, web variants served via CDN. Decide where before real galleries load.
1. **Gallery experience:** lightbox, favorites, proper responsive layout, download controls, branding. No spend.
2. **Prints (test key):** product/price map (WHCC cost + markup), cart, address, calculate, Square checkout, submit to WHCC stage, order records + webhook. Low-res warning in cart.
3. **Go live:** request WHCC live key (do this at phase 0), Pic-Time price parity from brain notes, Florida sales-tax check, real order test.
4. **Albums:** edit-link hand-off, return handling, pay, submit. Possibly flat designed spreads as images later.
5. **Migrate clients off Pic-Time** gallery by gallery (importer exists).

## Decisions needed from Donald
1. OK to create/use his WHCC account and request live API access (his account, no cost).
2. Storage: which provider and OK for the monthly cost.
3. Payments: use existing Square (recommended).
4. Pricing: WHCC cost + markup % per product (Pic-Time price list as a starting point).
5. Album approach: WHCC editor hand-off (only option) is acceptable.

## Risks
Live API approval delay; Florida sales-tax treatment unverified; image quality not checked by WHCC so we warn in cart; edit links are credentials (do not store/log).

## Addendum (second research pass, ~/desk/state/out/whcc_api.md)
- Live orders have no hold step: build our own approval/confirm step before submit.
- WHCC's FAQ says headless album flows are "not expected until December", so album options may open up soon. Ask integrations@whcc.com about ROES/PDF/JPG spread import.
- Webhooks are signed (verify signature). Lowest-cost drop ship starts at $7.95 contiguous US, no minimum. Rate limits and formal API terms still unread.

## Correction after Donald's pointer (album + editor hand-off docs, read in full)
- Our own spread layout IS possible as a front end: the editor accepts designs as images, one per spread (single pages for hardcover/softcover books). So we can build the layout UI, export each spread as a JPG, and send them in.
- Limits: images land in the editor's photo pool, not placed on spreads. The editor's Autofill Spreads places them into empty spreads; the client confirms in WHCC's editor, which is also the only place the finished album is confirmed. No PDF import, no API to read the finished design, we can't set spread count at create (editor adds spreads), and a finished album is signalled only by the redirect back (%EDITOR_ID% token), then calculate + submit (unfinished albums are rejected at submit).
- So: our layout tool -> spread JPGs -> editor (hidePricing, disableUploads, markupPercent as needed) -> client approves -> redirect back -> we price, charge, submit. Open question for WHCC: can spreads be auto-placed 1:1? (Autofill Spreads suggests yes.) Test on the stage key before designing the layout tool.
