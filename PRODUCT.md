# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
The one or two brothers who organise the midweek meeting of a Jehovah's Witnesses congregation. They prepare weeks on a computer and on a phone about equally, and both need a complete layout. Publishers do not log in: they receive their assignments by email.

## Product Purpose
Turn the published programme of each midweek meeting into a finished plan with a person on every assignment, then tell those people. Success is seeing at a glance what the current week still lacks, and filling it quickly.

## Positioning
The week's programme arrives already filled in from the Meeting Workbook published on jw.org (`php artisan get:midweek`), so planning is only a matter of choosing people.

## Operating Context
A week starts on Monday. A meeting has an opening prayer, three fixed sections (Treasures From God's Word / Tesoros de la Biblia, Apply Yourself to the Field Ministry / Seamos Mejores Maestros, Living as Christians / Nuestra Vida Cristiana) with 7 to 10 numbered parts, and a closing prayer. Each part has a length in minutes, one person, and sometimes a partner (householder or reader). The finished plan is printed as a PDF and emailed to those assigned.

## Capabilities and Constraints
- Log in, plan a week, change week, add, rename and remove parts, assign a person and a partner, export PDF, email assignments, delete a meeting, manage publishers and the congregation name.
- Confirmed for this redesign: an interface language switch (Spanish / English) that covers screens, PDF and emails; when choosing a person, show when they last had an assignment; confirm who will receive the emails before sending.
- The first screen after login helps finish the current week.
- Not wanted for now: importing a week from inside the app.
- Laravel 13 and PHP 8.6. Some weeks have no midweek meeting or have not been imported yet.

## Evidence on Hand
Real programmes from the workbook, in both languages. No logo, photography or testimonials exist; do not invent them, and do not use jw.org logos or artwork.

## Product Principles
- What is missing is the first thing you see.
- Choosing a person takes the fewest possible steps, on either device.
- Nothing is sent to people without showing who will receive it.
- The official wording of the programme is never altered.

## Accessibility & Inclusion
Users of all ages: readable sizes, full keyboard use, and reduced motion respected. No crosses, church imagery or holiday motifs, which do not belong to this audience.
