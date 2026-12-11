// Sponsor TYPES + offline fallback. SPONSORS below is a static offline list.
// It is not fetched from any API.
//
// Rules before adding anyone:
// - Verify the sponsor's credential (DMW license for agencies, MARINA
//   accreditation for training centers) and put it in `credential`.
// - Host `logo` yourself (e.g. /sponsors/acme.png). Never hot-link a logo from
//   the sponsor's site: that would send your users' IP addresses to a third
//   party, which conflicts with the builder's offline/privacy promise.
// - No ad scripts or tracking pixels. Links are plain outbound links.

export interface Sponsor {
  name: string
  url: string
  tagline?: string
  logo?: string
  credential?: string
}

/** @deprecated Static offline sponsor list. Not fetched from any API. */
export const SPONSORS: Sponsor[] = [
  // {
  //   name: 'Example Maritime Agency',
  //   url: 'https://example.com',
  //   tagline: 'Hiring 3rd Engineers for chemical tankers',
  //   logo: '/sponsors/example.png',
  //   credential: 'DMW License No. XXX-XXXX',
  // },
]
