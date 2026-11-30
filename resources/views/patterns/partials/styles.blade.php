{{-- Pattern-page composition, shared by patterns.index and patterns.show.
     The np- rules are copied from resources/views/talks/nativephp-patterns.blade.php
     (tags, sources list, note, footnote); the pp- rules are local to the pattern
     pages. Winrar tokens only: no new colours, no new fonts. --}}
<style>
    /* ---- copied np- rules ---- */
    .np-note {
        font-size: 12px;
        line-height: 2;
        color: var(--muted);
        max-width: min(72ch, 100%);
        margin: 0 0 18px;
    }

    /* type tags — color never carries the meaning alone; the label does */
    .np-tag {
        display: inline-block;
        font-size: var(--text-label-size);
        letter-spacing: 0.1em;
        text-transform: uppercase;
        font-weight: 600;
        border: 1px solid currentColor;
        padding: 2px 7px;
        line-height: 1.7;
    }

    .np-tag--doc {
        color: var(--accent-2);
    }

    .np-tag--interp {
        color: var(--pop);
    }

    .np-sources {
        list-style: none;
        margin: 0;
    }

    .np-sources li {
        scroll-margin-top: 84px;
    }

    .np-sources__id {
        font-weight: 600;
        color: var(--accent-2);
        width: 30px;
        flex: none;
    }

    .np-footnote {
        font-size: var(--text-caption-size);
        line-height: 1.8;
        color: var(--muted);
        max-width: min(74ch, 100%);
    }

    .np-footnote + .np-footnote {
        margin-top: 8px;
    }

    .np-lineage {
        color: var(--muted);
        font-size: var(--text-caption-size);
        line-height: 1.7;
    }

    /* ---- pattern pages ---- */

    /* pattern names can be one long word; let the hero title shrink and wrap */
    .pp-title {
        font-size: clamp(34px, 9vw, 96px);
        overflow-wrap: break-word;
    }

    .pp-lede {
        max-width: min(60ch, 100%);
    }

    .pp-aka {
        margin: 14px 0 0;
    }

    .pp-section {
        padding-bottom: 54px;
    }

    .pp-section:last-of-type {
        padding-bottom: 80px;
    }

    .pp-h2 {
        font-size: clamp(26px, 5vw, var(--display-md));
        overflow-wrap: break-word;
    }

    .pp-h3 {
        font-family: var(--font-mono);
        font-size: var(--text-body-size);
        font-weight: 600;
        line-height: 1.6;
        color: var(--ink);
        margin: 0;
        overflow-wrap: anywhere;
    }

    .pp-prose {
        display: grid;
        gap: 14px;
        max-width: min(72ch, 100%);
    }

    .pp-prose > *,
    .pp-example > *,
    .pp-item > * {
        min-width: 0;
    }

    .pp-prose p,
    .pp-text {
        margin: 0;
        font-size: var(--text-body-size);
        line-height: 1.9;
        color: var(--soft);
        overflow-wrap: break-word;
    }

    /* the scene is set off by a rule, not by colour */
    .pp-scene {
        border-left: 3px solid var(--line);
        padding-left: 16px;
    }

    .pp-tldr p {
        color: var(--ink);
        font-weight: 500;
    }

    /* inline code may wrap: identifiers like Result<Output, StartError> are
       wider than a 360px column */
    .pp-prose code,
    .pp-lede code,
    .pp-unverified code,
    .pp-text code,
    .pp-item code,
    .pp-h3 code,
    .np-note code {
        font-family: var(--font-mono);
        font-size: 0.95em;
        background: var(--plate-2);
        border: 1px solid var(--hair);
        padding: 1px 5px;
        overflow-wrap: anywhere;
    }

    .pp-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 22px;
    }

    .pp-list--tight {
        gap: 12px;
    }

    .pp-plain {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    /* a list that is itself the plate body keeps the plate's padding */
    .pp-plain.pp-padded {
        padding: 14px 16px;
    }

    .pp-item {
        display: grid;
        gap: 8px;
    }

    .pp-item + .pp-item {
        border-top: 1px dotted var(--hair);
        padding-top: 14px;
    }

    .pp-meta {
        margin: 0;
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 8px 12px;
    }

    .pp-locator {
        margin: 0;
        color: var(--muted);
        font-size: var(--text-caption-size);
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .pp-example {
        display: grid;
        gap: 12px;
        padding: 16px;
    }

    /* the excerpt scrolls sideways inside its own box; it never widens the page */
    .pp-code {
        margin: 0;
        max-width: 100%;
        overflow-x: auto;
        background: var(--plate-2);
        border: 1px solid var(--hair);
        padding: 12px 14px;
        font-family: var(--font-mono);
        font-size: 12px;
        line-height: 1.7;
        color: var(--ink);
        tab-size: 4;
    }

    .pp-code code {
        font: inherit;
        white-space: pre;
    }

    /* catalog rows: name, lineage, talks. The record row wraps instead of
       holding one line, because lineage and talk titles are long. */
    .pp-catalog .wr-row {
        flex-wrap: wrap;
        gap: 4px 12px;
    }

    .pp-catalog .wr-row__status {
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .pp-family {
        display: grid;
        gap: 10px;
    }

    .pp-family + .pp-family {
        border-top: 1px dotted var(--hair);
        padding-top: 14px;
    }

    .pp-family > ul,
    .pp-family > ol {
        display: grid;
        gap: 10px;
    }

    .pp-source {
        flex-wrap: wrap;
        gap: 4px 12px;
    }

    .pp-source__title {
        flex: 1 1 220px;
        min-width: 0;
        overflow-wrap: anywhere;
        line-height: 1.7;
    }

    /* a second line under a record row: talks on the index, the locator in a bibliography */
    .pp-row__sub {
        flex: 1 1 100%;
        color: var(--muted);
        font-size: var(--text-caption-size);
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .pp-row__sub--indent {
        padding-left: 42px;
    }

    .pp-unverified {
        margin: 0;
        padding-left: 18px;
        font-size: var(--text-body-size);
        line-height: 1.9;
        color: var(--soft);
        max-width: min(72ch, 100%);
        overflow-wrap: break-word;
    }

    .pp-unverified li + li {
        margin-top: 8px;
    }

    @media (max-width: 680px) {
        .pp-row__sub--indent {
            padding-left: 0;
        }

        .pp-example {
            padding: 12px;
        }
    }
</style>
