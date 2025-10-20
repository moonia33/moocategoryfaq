# Category FAQ JSON-LD (moocategoryfaq)

<a href="https://github.com/moonia33/moocategoryfaq/releases/latest/download/moocategoryfaq.zip">
  <img alt="Download moocategoryfaq.zip" src="https://img.shields.io/badge/download-moocategoryfaq.zip-blue?style=for-the-badge">
</a>

Generates FAQPage JSON‑LD on category pages from Additional Description content. No overrides; uses `displayHeader` hook and server‑side HTML parsing.

## Features
- Toggle on/off in module settings
- Parses H2/H3/H4 (or any element with `.faq-q`) as a question
- Answer = subsequent P/UL/OL/DIV/PRE/BLOCKQUOTE/TABLE elements until the next heading
- Silent when nothing found; 10 min cache keyed by category/lang/shop + cache version
- "Clear module cache" button to bump cache version

## Installation
1. Copy `moocategoryfaq` to `modules/`
2. BO > Modules: find "Category FAQ JSON-LD" and install
3. Configure and enable

## Usage
- In Category Additional Description, write FAQ items:
  - H3 (or H2/H4) = question
  - Next sibling blocks = answer
  - Next heading starts a new question
- Alternatively, mark any element as a question using `.faq-q` class

---

# LT (Lietuviškai)

Sugeneruoja FAQPage JSON‑LD kategorijų puslapiuose iš Additional Description turinio. Jokių override, naudojamas `displayHeader` hook.

## Funkcijos
- Įjungti/išjungti per modulį (BO)
- Klausimas: H2/H3/H4 arba bet kuris elementas su klase `.faq-q`
- Atsakymas: sekantys P/UL/OL/DIV/PRE/BLOCKQUOTE/TABLE iki kitos antraštės
- Tylus režimas, kai nėra turinio; 10 min kešas su (kategorija/kalba/parduotuvė) + cache versija
- Mygtukas „Clear module cache“

## Diegimas
1. Įkelkite `moocategoryfaq` į `modules/`
2. BO > Modules: „Category FAQ JSON-LD“ > Install
3. Įjunkite modulį ir, jei reikia, paspauskite „Clear module cache“
