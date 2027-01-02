# Design

The palette is based on German military RAL colours (vehicle olive, desert sand, signal orange). It reads as robust and calm, not alarmist. Olive and sand carry the interface; orange is used only for things that need attention.

Only the plain RAL / hex values are used: no military logos, insignia or names.

## Colour roles

| Role | Light mode | Dark mode |
|---|---|---|
| Page background | `#FFFFFF` | `#151619` |
| Cards | white with sand border `#BCAE8B` | `#242529` |
| Text | `#242529` | `#D3D8DB` |
| Muted text | `#615E59` | `#928F88` |
| Primary (buttons, links, navigation) | `#4A5342`, white text | `#A7AD6D`, dark text |
| OK / enough stock | `#616847` | `#A7AD6D` |
| Eat soon / low stock | `#FF860F`, always dark text | `#FF860F` |
| Missing / expired | `#D91E00` | `#FF2300` |

Never rely on colour alone: status is always shown with an icon and a label as well.

## Contrast

Normal text needs at least 4.5:1 (WCAG AA), large text and icons 3:1. White text on signal orange (2.4:1) is never used. Automated tests check the button colours and the muted text contrast.

## Landing page photo

The hero of the landing page always lies on a dark photo, in light and dark mode. It uses two fixed colours: sand `#CFC4B2` (`bg-sand`, button and second line of the headline) with dark text, and `#151619` (`bg-ink`) to darken the photo behind white text. The warm light belongs to the photo; signal orange stays reserved for things that need attention.

The photo is a 3D rendering made for Holdout: a pantry shelf in lantern light, with best before dates as the only text on the labels. It shows no brands and needs no photo credit.

## App screenshots on the landing page

`public/landing/app-<language>-<light|dark>.webp` show the real dashboard on a phone with sample data (390 × 844 px at double density, supply for 9 of 14 days, drinks run out first). Take them again when the dashboard or the tab bar changes visibly.

## Phones

- Tab bar at the bottom (`.hd-tab-bar` in the Filament theme): the current place has a filled icon background and bold text, never colour alone. It stays above the home indicator and out of the rounded corners of the screen (`viewport-fit=cover` and `safe-area-inset-*`).
- Actions in list rows have an icon and a word (`.hd-stacked-btn`), at least 44 px high. Lists fit without scrolling sideways.
- Buttons below a form take the full width and name what they do (**Save product**).
- Placeholders keep 4.5:1 contrast: `gray-500` in light mode, `gray-300` in dark mode.

## Waiting

- Waiting is written out, with a spinner next to the words (**Looking up …**, **Camera is starting …**). A button that is working is locked.
- **Loading …** appears at the top when the next page takes longer than 0.3 seconds (`partials/page-loading`): an app on the home screen has no browser bar that would show it.
- No full-screen loader, and no percentages that are not measured. Grey placeholders only for the lists on the dashboard; the days of supply come with the page.
- When something fails, the button offers **Try again**.

## Emails

Emails use the light mode colours above: olive buttons with white text, dark text, a white card with a sand border on light sand `#F8F6F2`, and muted text in the footer. They contain no images, because most mail programs block them. The theme is `resources/views/vendor/mail/html/themes/default.css`; mail programs do not support CSS variables, so the hex values are written out there. When a colour changes in `Palette.php`, change it there too (`MailDesignTest` checks this).

## Logo and icons

The mark is a storage tin with battlements: supplies and a stronghold in one. Sand `#CFC4B2` on olive `#4A5342`, with signal orange only as a narrow label. The word "holdout" is set in Inter Display ExtraBold, converted to outlines, so no web font is needed.

All files are in `public/`:

| File | Use |
|---|---|
| `logo.svg`, `logo-dark.svg` | Mark with wordmark; top bar and the guest pages (dark text `#242529` / light text `#D3D8DB`) |
| `mark.svg`, `mark-dark.svg` | Mark alone without a background, for print or small spaces |
| `favicon.svg`, `favicon.ico` | Browser tab. `favicon.ico` holds 16, 32 and 48 px; the 16 px version leaves out the grooves (`favicon-16.svg`) |
| `icon.svg`, `icon-192.png`, `icon-512.png` | App icon with rounded corners |
| `icon-maskable.svg`, `icon-maskable-*.png`, `apple-touch-icon.png` | Full-bleed icon for Android masks and the iOS home screen (the system rounds the corners) |
| `manifest.json` | Web app manifest: name, colours and icons, for installing Holdout on a phone (#14) |

`resources/views/partials/head-icons.blade.php` adds the icons, the theme colour and the manifest to every page (Filament via a render hook, the guest layout via `@include`). The PNGs and the ICO are rendered from the SVGs; when the mark changes, render them again in the sizes above.

## Implementation

- Filament panel: hand-built palettes in `app/Support/Palette.php`. Filament's `Color::hex()` keeps only the hue and would turn the muted olive into a bright yellow-green.
- Filled buttons: `app/Filament/Support/ButtonComponent.php` assigns the colour roles above instead of Filament's automatic choice.
- Guest pages (sign-in, household setup, invitations): semantic colour tokens in `resources/css/app.css` (`bg-primary`, `text-fg-muted`, …) with a dark-mode variant.
- Avatars are rendered locally as SVG initials; no names are sent to third-party avatar services.
