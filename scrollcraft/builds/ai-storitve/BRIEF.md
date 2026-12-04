# AI Storitve: scroll landing, BRIEF

Interviewed 2026-12-04. The user's answers are quoted verbatim, including the Slovenian typing. Anything not
answered is marked **Authored** with the reason. The page is in Slovenian, matching the live site
(`lang="sl"`).

Original request: "Make a scroll-animated landing page for 'AI storitve', a company offering AI services. Dark, modern look."

## The eight topics

1. **Vibe.** "simple minimalisitc appeling". No references given.
2. **Journey.** "ja happy cusomerje naredi se tekts kako se zavhanljuje njihovi clani ki naj se vrti imena zacni na E S J J N amapk zabluraj potem da ohranjamo entitete"
   (Yes to happy customers. Write text of members thanking them. It should rotate. Names start with E, S, J, J, N but are blurred to protect identities.)
   **Authored:** the rest of the sequence follows the site's own sections (Orodja, Tutoriali, Knjižnica, Uporabniki).
3. **Energy.** "calm everywhere"
4. **Feeling / the one moment.** "the prompts page/library"
5. **What no other site does.** "offeres you to suggest a prompt"
6. **Range.** "minimal but not to minimal"
7. **World or scenes.** "in should have tabs or destinct where fom the starting page you can easily got to every sector and back"
8. **Assets.** "use slike but also generate". The user needs a guide for adding the kie.ai key.

## Evidence vs assumption

- Evidence: the live PHP site has PROMPTI, KNJIŽNICA, ORODJA, TUTORIALS, login/registration and a
  `prompti` table where submissions wait for review (`odobren = 0`). There are 4 approved prompts in the DB.
  Tools: ChatGPT, Gemini, Lovable, Higgsfield, Weavy, Kling, Veo, Sora. Tutorials: Milo, Steven, Georgy.
- Evidence: `slike/img1-3` are three cocktail images shown on the old index next to
  "Zadovoljni uporabniki House of Magic Cocktails".
- **Assumption:** those images are AI Storitve's work for House of Magic Cocktails. The copy says "Delo za
  House of Magic Cocktails" and claims nothing more.
- **Testimonials: the user asked for invented, generic thank-yous ("you make up the zahvale... just some thankyou text").** Earlier note: No real quotes were supplied, so they must be
  replaced with real member messages before going public. They are marked in the source as `DRAFT`.
  No numbers and no statistics appear anywhere.
- `slike/4k_ozadje.jpeg` (a mountain lake) is unrelated to the brand, so it is unused.

## Business defaults (Authored, not interviewed)

- Who: Slovenian creators and small businesses who want working AI prompts, the right tools and short how-tos.
- Believe by the end: "Tukaj najdem prompte, ki delujejo, in lahko dodam svojega."
- One action, one label everywhere: **Predlagaj prompt**.

## Grammar: Tabbed sectors (new, defined here)

- **Nav:** a persistent tab strip with the site's real sections. An indicator slides to the sector in view.
  Tabs are hash links, so the browser Back button returns, and each sector also opens its full PHP page.
- **Sequence:** each sector is a self-contained preview of one real part of the site, on its own ground,
  with hard edges and no colour drift.
- **Ending:** the switchboard. The page closes on a large index of every sector plus the one action. It
  arrives back where you can go anywhere, which is the user's "to every sector and back".
- **Bans:** `scrub` video (calm everywhere), `kinetic` headline stacks, `drift`, `spotlight`,
  section counters, scroll cues.

## Journey

1. Arrival: what this place is, shown through real work.
2. Familiarity: the tools they already know, in one row.
3. Ease: short tutorials, nothing to set up.
4. Wonder → invitation (PEAK): the library unspools, then offers an empty slot.
5. Warmth: members say thank you.
6. Orientation: everything is one click away.

## Feeling curve (written before the score)

| Act | Feeling | What causes it |
|---|---|---|
| Hero | Calm curiosity | Three prints of real work at different depths. The headline sits between them and they separate slowly as you scroll |
| Orodja | Familiarity | Known tool marks pass sideways, labelled plainly |
| Tutoriali | Ease | A short typographic list arrives in order, with one image wiped in |
| Knjižnica | **Wonder, then invitation** | Opens on near-silence (one small line), then real prompts open one after another like a deck. The deck becomes a shelf and an empty slot is left for you |
| Uporabniki | Warmth | One thank-you at a time, rotating slowly, with names blurred |
| Close | Resolve / orientation | The tab strip grown into a full index, and the one action |

**Authored silence:** the first ~12% of the Knjižnica act shows only its ground and one small line. That is intended, not dead scroll.

## The peak

> "You scroll through their prompt library, it leaves one empty slot at the end of the shelf, and when you type your prompt it appears in that slot as if it was already there."

It lives in the Knjižnica act, which has the largest span on the page.

## Tell-someone sentence

It's the site where **the prompt library saves a place on the shelf for you, and your prompt fills it as you type.**

## Signature move

**The reserved slot.** In the peak act, real DB prompts open in turn, then collapse onto a shelf. The
last place on the shelf is an empty dashed slot, which becomes the composer. Typing updates that slot's
title and text live, in the library's own card style, marked "čaka na pregled" (waiting for review).
Submitting posts to the real review queue (`prompti.php`) when the visitor is logged in. Otherwise the draft
is kept in `sessionStorage`, restored when they return after `prijava.php`, and the page says plainly
that they need to log in. It never shows a false success.

## Generated assets (generated 2026-12-04, 2 seedream stills, balance 1080 → 1052)

Preamble (Low-key cinematic, tuned to the client work):

> Cinematic still-life photography, 50mm lens, shallow depth of field, true blacks, matte film grain.
> Low-key lighting: one soft warm key from upper left, faint cool fill, deep falloff into shadow.
> Colour grade of deep oxblood, muted rose, desaturated charcoal mid-tones. Photographic realism.
> NOT 3D render, NOT clay, NOT illustration, NOT CGI, no digital glow, no plastic sheen, no text.

- G1 `hero-far` 16:9 and 9:16: a background plate of dark velvet folds with drifting smoke and a few out-of-focus petals.
  The whole left half is empty shadow. It is used as the hero's far plane, and the page runs without it.
