# tlloancy Review QR — User Guide

*Version 1.0.1*

tlloancy Review QR puts a short message and a QR code on a page. People scan the code and land on the review (or feedback) URL you chose. The destination can be Google, another platform, or any page on the web.

It does **not** display existing Google reviews. If you need a review slider, use a display plugin such as Rich Showcase for Google Reviews. This plugin only *collects* visits to a write-a-review link.

## Getting started

1. Activate **tlloancy Review QR**.
2. Open **Settings → tlloancy Review QR**. The search is at the top. No API key.
3. Type a business name or paste a review URL, then click a result. That **saves a QR** to the list on the same page (a small card with a shortcode).
4. On the card, **Download PNG** for a counter / table / window print (about 1024 px). **Download SVG** if a print shop asks for a vector file.
5. Copy `[tlloancy_review_qr id="…"]` onto a page, widget, or page builder if you also want it on the site. **Delete** on the card removes that saved QR.
6. **Save Changes** at the bottom only stores the default heading, QR size, and new-tab option. It does not save or delete QR codes.
7. Or edit a page and insert the **tlloancy Review QR** block. Same search sits at the top of the block; that QR lives in the page, not in the settings list.
8. Click the heading to edit it. Default English text: *Let us know what you think of us!*

On the front, visitors see the heading, the QR, and (optionally) the place name.

## How search works

No Google API key. A review link does not need one.

* **Place ID** (`ChIJ…`) or a Maps URL that contains one → official Google write-a-review URL.
* **Business name** → Photon and Nominatim (OpenStreetMap) list matching places; the QR opens that place on Google Maps.
* **Any https URL** → the QR encodes that URL as-is.

`https://search.google.com/local/writereview?placeid=YOUR_PLACE_ID`

## Any other destination

The QR is just a link. Examples that work as-is:

- Facebook page reviews
- Trustpilot, TripAdvisor, Yelp
- A form on your own site (`https://yoursite.com/feedback/`)
- A booking or NPS page

Paste the URL in the block search field or in **Review URL** in the sidebar. A short Google link is followed only for maps.app.goo.gl and goo.gl.

## Shortcode

Saved cards on the settings page use a short id. The shortcode loads the same stylesheet as the block:

```
[tlloancy_review_qr id="ab12cd34"]
```

You can still write a URL yourself (classic widget, page builder HTML, or any shortcode field):

```
[tlloancy_review_qr url="https://example.com/review"]
```

Optional attributes:

| Attribute | Meaning |
| --- | --- |
| `id` | Saved QR from **Settings → tlloancy Review QR** |
| `heading` | Text above the QR |
| `place_id` | Google Place ID (builds the write-review URL) |
| `name` | Caption under the QR |
| `size` | Width in pixels (80–640) |
| `align` | `left`, `center`, `right`, or `wide` |

If you delete a saved card, shortcodes that only use that `id` stop showing a QR.

## Alignment and theme

The block inherits the theme font and text color. Use the block toolbar alignment (left, center, right, wide). The QR itself stays high-contrast black on white so cameras can read it. On small columns the QR shrinks with the container.

## Translations

Source language is English. A French translation ships in `languages/`. You can add more locales with the same text domain `tlloancy-review-qr`.

## Privacy

The public page does not call Google or OpenStreetMap. Search requests (query text only) leave your site when an editor uses the listing search. Saved QR codes are stored in the WordPress database (`srqr_saved`).
