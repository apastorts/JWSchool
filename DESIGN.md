---
name: JWSchool
description: The week as a cloth on the loom, woven in as people are chosen.
colors:
  cochineal: "#b3124f"
  cochineal-deep: "#8d0c3d"
  indigo: "#23306f"
  indigo-deep: "#182253"
  marigold: "#f2a900"
  green: "#12805f"
  ministry-ink: "#7d5200"
  living-ink: "#0c6a4e"
  ground: "#f6f8fc"
  paper: "#ffffff"
  warp: "#dbe2ee"
  thread: "#8e9cba"
  line: "#d3dbea"
  field-border: "#7f8cb0"
  ink: "#1b2453"
  soft: "#4f5c8c"
  bar-muted: "#c6cfee"
  hover: "#e6ebf5"
  disabled: "#e3e8f2"
  selected: "#fff1cc"
  remove-hover: "#f9e3eb"
typography:
  display:
    fontFamily: "'Hanken Grotesk', sans-serif"
    fontSize: "2.875rem"
    fontWeight: 800
    lineHeight: 1.05
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "'Hanken Grotesk', sans-serif"
    fontSize: "1.375rem"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "-0.01em"
  title:
    fontFamily: "'Hanken Grotesk', sans-serif"
    fontSize: "1.1875rem"
    fontWeight: 700
    lineHeight: 1.3
  body:
    fontFamily: "'Hanken Grotesk', sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 400
    lineHeight: 1.45
    fontFeature: "tnum"
  label:
    fontFamily: "'Hanken Grotesk', sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 400
    lineHeight: 1.45
rounded:
  control: "3px"
  dialog: "6px"
  sheet: "12px"
spacing:
  gutter: "44px"
  edge: "48px"
  gutter-medium: "28px"
  edge-medium: "28px"
  gutter-phone: "14px"
  edge-phone: "16px"
components:
  button-main:
    backgroundColor: "{colors.cochineal}"
    textColor: "{colors.paper}"
    rounded: "{rounded.control}"
    padding: "9px 18px"
    height: "44px"
  button-main-hover:
    backgroundColor: "{colors.cochineal-deep}"
  button-main-disabled:
    backgroundColor: "{colors.disabled}"
    textColor: "{colors.soft}"
  button-second:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.cochineal}"
    rounded: "{rounded.control}"
    padding: "9px 18px"
    height: "44px"
  button-second-hover:
    backgroundColor: "{colors.cochineal}"
    textColor: "{colors.paper}"
  button-quiet:
    textColor: "{colors.soft}"
    rounded: "{rounded.control}"
    padding: "9px 18px"
    height: "44px"
  button-quiet-hover:
    backgroundColor: "{colors.hover}"
    textColor: "{colors.ink}"
  button-remove:
    textColor: "{colors.cochineal}"
    rounded: "{rounded.control}"
    padding: "9px 18px"
  button-remove-hover:
    backgroundColor: "{colors.remove-hover}"
    textColor: "{colors.cochineal-deep}"
  field:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "10px 14px"
    height: "48px"
  week-tab-current:
    backgroundColor: "{colors.marigold}"
    textColor: "{colors.indigo-deep}"
    padding: "9px 14px 11px"
  person-row-selected:
    backgroundColor: "{colors.selected}"
    padding: "6px 10px"
    height: "60px"
  notice:
    backgroundColor: "{colors.indigo-deep}"
    textColor: "{colors.paper}"
    rounded: "{rounded.dialog}"
    padding: "6px 6px 6px 18px"
---

# Design System: JWSchool

## Overview

**Creative North Star: "The Week on the Loom"**

A week is a cloth on the loom. Each part of the meeting is a band as tall as the part is long. Choosing a person weaves the band in; a part without a person stays bare thread. The cloth sits on the left and every band lines up with its row on the right, so the gaps are visible before a word is read.

Everything outside the cloth is plain: an indigo bar, a cool pale ground, square-cut controls, one typeface. The colour and pattern belong to the weave. It refuses the grey task list with status chips.

The system covers every screen of the web app. The PDF and the emails are not part of it yet: do not take rules from them or assume these rules apply there.

**Key Characteristics:**
- Cloth drawn thread by thread on canvas, never a picture of cloth.
- The number of people missing is the largest text on the planner.
- One filled action at a time.
- Complete layouts for computer and phone.
- Spanish and English throughout.

## Colors

Saturated dye colours on a cool pale ground.

### Primary
- **Cochineal** (`cochineal`): actions, links, and the first section (Treasures). Its deep shade is the hover and the failed notice.
- **Indigo** (`indigo`, `indigo-deep`): the bar, the strip of weeks, the beam of the loom, the hems between bands and the prayer bands.

### Secondary
- **Marigold** (`marigold`): where you are and what is not saved: the open week, the underline of the current page and language, the focus ring, text selection, the shuttle. Also the second section (Ministry) in cloth.

### Tertiary
- **Loom Green** (`green`): the third section (Living as Christians) in cloth.

### Neutral
- **Ground / Paper** (`ground`, `paper`): page, and dialogs and fields on top of it.
- **Warp / Thread** (`warp`, `thread`): bare warp only.
- **Ink / Soft** (`ink`, `soft`): text, and secondary text.
- **Line** (`line`): 1px separators between rows.

### Cloth colours

The section decides the colours; the person decides the motif. Source: `COLORS` in `resources/js/weave.js`.

| Band | Ground | Figure | Centre |
| --- | --- | --- | --- |
| Prayers | #23306f | #f2a900 | #ffffff |
| Treasures | #b3124f | #f2a900 | #ffffff |
| Ministry | #f2a900 | #23306f | #b3124f |
| Living as Christians | #12805f | #f7d774 | #23306f |

### Named Rules

**The Section Ink Rule.** As heading text, Ministry uses `ministry-ink` and Living as Christians uses `living-ink`. Marigold is never text on the pale ground.

**The Woven Colour Rule.** Section colours fill cloth and tint section headings. They never fill rows, cards or badges.

## Typography

**Font:** Hanken Grotesk (variable, self-hosted in `resources/fonts`), falling back to sans-serif. Hierarchy comes from weight and size, not from a second family. Numbers are tabular everywhere. The import command on the empty week is the only monospace text.

### Hierarchy
- **Display** (800, 2.875rem; 2.25rem up to 1080px; 1.875rem up to 760px): the one h1 of a screen. On the planner it says what is missing.
- **Headline** (800, 1.375rem): section names and dialog titles.
- **Title** (700, 1.1875rem; 1.0625rem on phones): the name of a part. An assigned person is 1.125rem at the same weight.
- **Body** (400, 1.0625rem): text and fields. Buttons use the same size at 700.
- **Label** (400, 0.9375rem, `soft`): minutes, references, hints, last assignment. The smallest text is 0.875rem.

### Named Rules

**The Official Wording Rule.** The app never rewrites, shortens or translates the programme's text. "3. Bible Reading (4 min.) Eze 8:7-18" may be shown as a title and its details, but the stored title stays whole. Only the person planning can edit it.

## Layout

The planner is one grid: `var(--cloth) minmax(0, 1fr) auto` for cloth, part and people. The cloth touches the left edge of the window and is `clamp(200px, 30vw, 430px)` wide. The title row stays at the top while scrolling.

- **Above 1080px:** gutter 44px, edge 48px.
- **761 to 1080px:** gutter and edge 28px; the planner's actions move under the title.
- **Up to 760px:** the cloth is a 52px strip, gutter 14px, edge 16px. People go under their part. Save, send and PDF are fixed at the bottom, and dialogs rise from the bottom.

Other pages are a centred column of 1080px, or 620px for forms. Signed-out pages and errors put a loom of seven bands beside a 480px column; on phones it becomes two bands, 150px tall, on top.

### Named Rules

**The Minutes Rule.** A part's row is at least `max(84, 72 + min(minutes, 30) × 3.6)` px tall: 84 for 3 minutes, 108 for 10, 126 for 15, 180 for 30. Its motif rows are at most `ceil(minutes / 10)`, and only as many as fit whole. Taller text can stretch a band, but never adds motif rows beyond that limit.

## Elevation & Depth

Flat. Rows are separated by 1px lines and cloth by hems. Only things that float above the page cast a shadow.

### Shadow Vocabulary
- **Dialog** (`0 18px 50px -12px rgb(18 26 72 / 0.45)`): picker and sheets, over an indigo backdrop at 42%.
- **Notice** (`0 10px 30px -10px rgb(18 26 72 / 0.6)`): pop-up messages.

## Shapes

Square-cut: controls have 3px corners, dialogs and notices 6px, and bottom sheets on phones 12px at the top only. Cloth, week tabs and hems have square corners. A band ends in a 4px indigo hem and the beam is 10px. The shuttle is the only ellipse. Icons are inline strokes of 1.8 on a 20px grid with square ends.

## Components

### Cloth band
The signature. A canvas (`ClothBand.vue`, `weave.js`) with 5px cells, 4px in swatches and on phones.
- **Assigned:** the person's motif repeated across the band. Two people alternate their motifs.
- **Nobody assigned:** bare warp, vertical 1px threads every 10px (8px on phones).
- **Section heading:** plain woven ground in the section's colour, with no motif.
- **Motifs:** eight, in two colourings, chosen by the person's id, so a person keeps the same motif everywhere. With more than sixteen people motifs repeat, so the name is always shown too.
- **Accessibility:** cloth is `aria-hidden`; the row's text says the same thing.

Its smaller forms are the person swatch (52 × 44px in the picker, 76 × 48px in Publishers) and the week strip, with one column per part.

### Shuttle
A marigold ellipse (44 × 12px; 26 × 10px on phones) with an indigo edge, on the right edge of the cloth. It crosses the band while it weaves, then rests there until the week is saved.

### Fringe
Bare threads hang below the cloth while someone is missing. When nobody is, they become marigold tassels tied in cochineal.

### Buttons
44px tall, 700, 2px border. They shrink to 0.975 when pressed.
- **Main:** filled cochineal. In the planner it is Save while there are changes, and Review and send once saved.
- **Second / Choose person:** cochineal outline on paper, filled on hover. Each empty part shows one.
- **Quiet:** text only, `soft`, with a pale hover.
- **Remove:** cochineal text with a pink hover. Deleting a meeting asks first.
- **Disabled:** pale fill or `line` outline with `soft` text.

### Fields
48px tall with a 1.5px border that turns indigo on hover. The label is above, at 700. An error turns the border cochineal at 2px and its message replaces the hint.

### Navigation
The indigo bar holds the logo, three pages, ES / EN and log out. The current page has a 3px marigold line below. The strip of weeks is darker, and the open week is filled with marigold. Each week says how many are missing.

### Person picker
A 420px dialog beside the button that opened it. It has a search field, then people who are free this week first, and among them whoever has waited longest. Each row shows the swatch, name, role and last assignment, or this week's in `ministry-ink`. The current person has the `selected` fill.

### Send sheet
Lists every recipient, their address and their parts before anything is sent. The button says how many emails will go out.

### Notice
A dark indigo message at the bottom centre, above the actions on phones. Failures use `cochineal-deep` and, in the planner, stay until closed.

### Focus
A 3px marigold outline, offset 2px, around a 2px indigo ring.

### Logo
A marigold school book wrapped in a cochineal wool scarf with diamond motifs. `public/favicon.svg` is the same drawing without the motifs, for small sizes.

### Motion
- **Weaving:** 720ms after 120ms when someone is chosen; 288ms to unravel. Saved weeks weave in on opening, each band 28ms after the last.
- **Shuttle:** comes to rest after the band is woven, and leaves to the left on save.
- **Finishing the cloth:** light crosses it once and the tassels drop.
- **Interface:** 160 to 300ms, `cubic-bezier(0.16, 1, 0.3, 1)` for movement.

**The Fades Only Rule.** Under `prefers-reduced-motion`, nothing travels, weaves or scales over time. Changes only fade: a band fades in at 160ms already woven.

## Do's and Don'ts

### Do:
- **Do** leave a part with nobody assigned as bare warp, on every screen that shows cloth.
- **Do** keep band height and motif rows tied to the part's minutes.
- **Do** keep the shuttle on every band changed until the week is saved, and remove it only then.
- **Do** centre every new motif on a diamond, ring or square, and check the whole figure at swatch size.
- **Do** add every interface text to both `resources/lang/es` and `resources/lang/en`.
- **Do** show who will receive an email before sending it.

### Don't:
- **Don't** put a cross in any motif, in the centre or in the outline.
- **Don't** use church or holiday imagery, or jw.org logos or artwork.
- **Don't** use pattern outside cloth and the logo: no patterned backgrounds, borders, buttons or dividers.
- **Don't** use bare warp as decoration or as a loading state; it means nobody is assigned. The loom's own beam and fringe are the exception.
- **Don't** alter the programme's wording.
- **Don't** put two filled cochineal buttons in the same view.
- **Don't** apply this system to the PDF or the emails until they are redesigned.
