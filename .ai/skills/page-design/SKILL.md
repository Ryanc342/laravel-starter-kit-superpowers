---
name: page-design
description: Use when creating, redesigning, laying out or adding something to a page or a visible part of one, such as a list, detail, form, dashboard, report, settings or landing page, or when a page looks ugly, flat, crowded, empty or generic.
---

# Page Design

A page is designed around what its visitor came for, then judged by looking at it. Colours, fonts, radius and components come from the project's preset and shadcn. Your material is everything else: what leads, what is left out, size, weight, grouping, alignment, space, words and pictures.

## How to look at a page

Screenshots come only from the browser tests, which run headless. `composer screenshots` builds the frontend, runs them with the switch on, and leaves `<name>-1440.png` and `<name>-390.png` in `tests/Browser/Screenshots/pages`. Add `-- --filter=<test>` to run one test. Each run clears the folder first. Open the images with Read. After a run of all tests, every page the sweep opens is there as `sweep-<path>` (`/` is `sweep-home`), such as `sweep-settings-profile-1440.png`.

Never open a browser window: no Chrome tool, no `open`, no Playwright command line, no headed or debug mode.

## 1. Write the brief

Write these five lines before any code, and keep them in your plan:

- **Visitor:** who opens this page, and at what moment.
- **Question:** what they want to know or do, in their words.
- **Lead:** the one thing they see first, which answers it.
- **Support:** what they need next, in order.
- **Reference:** what they need rarely.

Then choose the kind. A **working page** gets a job done (lists, details, forms, dashboards, reports, settings). A **showcase page** wins someone over (landing, product, pricing).

## 2a. Working page

First run `composer screenshots`, look at the `sweep-<path>` images of the project's other pages of the same kind, and ask the questions of section 3 about them.

- **One of them passes:** it is the model. Give your page the same structure, reusing its components: the same header, the same order and widths of parts, the same rows, buttons and badges. Only the content differs.
- **None passes:** think of the products people know best for this job, and arrange the page the way they do. It becomes the model for the next one.

Everything that shows on the page is yours to design, including the parts that come from shared components. The menu and frame that every page shares stay as they are.

- **The most important thing is seen first.** What people need next follows, and what they need rarely is quiet or a click away.
- **Importance shows.** Size and weight follow it, and things of equal importance look equal.
- **One action stands out:** the one the visitor came for.
- **What belongs together looks together**, and is clearly apart from the rest.
- **The same kind of thing looks the same**, from the groups on the page to the rows in a list.
- **People know what a thing is at a glance:** what can be pressed, what is a status, what is urgent.
- **The page talks like its visitors:** "4 days late", not a date to work out.

## 2b. Adding to a page

A page that gets something new is designed again as a whole. First run `composer screenshots`, look at its `sweep-<path>` images and write the five lines for the page with the new part in it. That part gets the place its importance earns: it leads, joins a group that is already there, or sits a click away. Then move, shrink or merge what was there before, until the page looks as if it had been made this way from the start. Everything people could see and do on it stays within reach and works as before.

In 2a and here, a page missing from `projectSweptPages()` or `projectSweptGuestPages()` has no sweep screenshots: add it to the list first.

## 2c. Showcase page

When someone can answer, three clearly different directions are shown to them as throwaway mockups while brainstorming, and they pick one. Build that one. When nobody can, write three directions in a sentence each and build the one that could belong to no other company.

- **The first screen is enough to understand the offer:** what the visitor gains, in their words, and the one thing to do next.
- **Show it, rather than describe it:** the product at work, or real pictures of the subject.
- **One idea carries the page**, taken from the subject's own world, from the first screen to the last.
- **Each section answers the visitor's next question.**
- **Contrast is bold:** what matters most is far larger than the rest.
- **Everything it claims is true.**

## 3. Look, then fix

Build, then write the page's browser test. It reaches each state a visitor meets, such as empty, error, result and an open dialog, with `actingAs`, factories and clicks. In each state it asserts what that state must show, then calls `pageScreenshots($page, '<page>-<state>')`: the assertion first, so the state is on screen. States one test passes through belong in that one test. Commit the test with its screenshot calls.

```php
test('the credentials page shows an empty state', function () {
    $this->actingAs(User::factory()->create());

    $page = visit('/settings/credentials');
    $page->assertSee('No credentials yet');
    pageScreenshots($page, 'credentials-empty');
});
```

Run `composer screenshots -- --filter=<the test>` and open both images of each state. Answer each question from the image:

1. With eyes half closed, what stands out first? It has to be the lead.
2. Which areas are empty, crowded or cut off?
3. Which words or buttons could go without anyone missing them?
4. Do edges, baselines and gaps line up, and do things of the same kind look the same?
5. Next to the best product of this kind you know, what looks amateur?

Fix what you found, then look again. Your report ends with this table, with a row for every round. The last row has nothing to fix, so there are at least two:

| Round | Seen at 1440 | Seen at 390 | Fixed |
| ----- | ------------ | ----------- | ----- |
