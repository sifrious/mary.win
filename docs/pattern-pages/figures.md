# Pattern-page figures

Pilot of three figures, built 2026-11-29. One figure per pattern page, one instructional objective per figure.

- Scene records (the editable source): `resources/patterns/figures/{slug}.json`
- Page partials (generated): `resources/views/patterns/figures/{slug}.blade.php`, included by `resources/views/patterns/show.blade.php` when the file exists
- Portable variants (generated): `public/img/patterns/{slug}.svg`, `{slug}-dark.svg`, `{slug}.webp`, `{slug}.gif`

The page uses the inline SVG in the partial. Nothing on the site references the files under `public/img/patterns/`; they are for use outside the page.

## What was and was not available

- Rabo was not used. No `sifrious/dep-rabo` checkout is in the connected folders. A `find` under the device mount for `*rabo*`, `articles`, `pattern-scripts` and `patterns-in-the-wild` returned only vault notes (`vault/thoughts/Projects/Rabo/`, an ADR, and two `.inventory/.../vault-updates/Rabo` folders). The figures are hand-specified scene records rendered to semantic SVG by a small script. The Rabo composition and rendering contracts were not read and are not followed.
- `rustvibes/courses/rust-design-patterns/articles/`, `rust-series/pattern-scripts/` and `examples/patterns-in-the-wild/` were not found. `vault/rust-courses/courses/rust-design-patterns/` has no `articles` directory, so there were no existing article diagrams for these three patterns to preserve.
- The existing diagrams on the site are the nine in `resources/views/talks/nativephp-patterns.blade.php` (imported slide artwork on a white canvas with a hardcoded ink). They were not touched.
- The Linear issues named in the handoff (RDP series, MME-7365, MME-7707, MME-7708, MME-7709) were not opened.
- Sources read: `vault/rust-courses/courses/rust-design-patterns/source/twelve-patterns-script.md` (DRAFT-C, exported 2026-11-29 at revision 97), chapters 09, 13, 14 and parts of 03, 10, 12; `examples/cp12-adapters/src/lib.rs`, `Cargo.toml`, `test-output.txt`.
- No Rust was compiled or run in this session. The runner sketch behind chapters 09 and 13 is not in the connected folders; only its description in the script was read.

## Figure inventory

### fig-strategy-01 · `FIG. STRATEGY-01`

| Field | Value |
|---|---|
| Article | `patterns/strategy` |
| Section | figure slot of the show view (after the body, before the talks) |
| Learning objective | See that `Runner<E: Executor>` depends on one narrow trait, and that `main` and a test each pick a different implementation without `Runner` changing. |
| Instructional claim | `Runner` knows only the `Executor` trait. `main` picks `LocalExecutor`, a test picks `FakeExecutor`, and the `Runner` code is the same for either choice. |
| Visualization type | ParticipantDiagram with one swapped relationship |
| Participants | `Runner<E: Executor>`, `«trait» Executor` (`fn execute(&self, task: &ReadyTask)`), `LocalExecutor`, `FakeExecutor` |
| Relationships | `Runner` calls `execute(&ready)`; `LocalExecutor` and `FakeExecutor` implement `Executor`; `main()` picks one, a test picks the other |
| Meaningful states | 1 the shape · 2 `main` picks `LocalExecutor` · 3 a test picks `FakeExecutor` |
| Source references | script 09.4, 09.5, 09.6 (How it works), 09.7; 10.4 (`match self.executor.execute(&ready)`); chapter 03 |
| Existing assets | none |
| Animation | 7.4 s. A dot travels `Runner` → `Executor` → the selected implementation; the other implementation and its connector turn dashed. Loops by crossfade (the swap is reversible). |
| Static equivalent | three panels with captions |
| Output variants | inline SVG partial; `strategy.svg`; `strategy-dark.svg`; `strategy.webp`; `strategy.gif` |
| Evidence class | conceptual illustration of script code; not compiled in this session |

Correspondence, element by element: `resources/patterns/figures/strategy.json`, `participants[].source` and `relationships[].source`.

Source-accuracy notes:
- The return type `Result<Output, RunError>` comes from the 09.4 narration. The script export carries no code listing for the trait, so the token order was not checked against a file.
- Not drawn: what 09.7 says the check does not prove (that `LocalExecutor` behaves like the fake).

### fig-adapter-01 · `FIG. ADAPTER-01`

| Field | Value |
|---|---|
| Article | `patterns/adapter` |
| Section | figure slot of the show view |
| Learning objective | See that `close_window` calls one method on `ReportSink`, that each adapter turns that call into its vendor's call, and that each vendor failure comes back as a `ReportError` variant. |
| Instructional claim | Calls are translated at the adapter on the way out and failures on the way back, so the caller only ever sees `Result<(), ReportError>`. |
| Visualization type | ArchitectureMap with a round trip |
| Participants | `close_window<S: ReportSink>`, `«trait» ReportSink`, `WebhookSink`, `ureq::Agent`, `CommandSink`, `std::process::Command` |
| Relationships | `deliver(report)` out, `Result<(), ReportError>` back; `WebhookSink` owns `ureq::Agent`; `CommandSink` builds `std::process::Command`; five translation lines (`Status(code, _)` → `Rejected(code)`, `Transport(_)` → `Unreachable`, `ErrorKind::NotFound` → `ToolMissing`, exit code ≠ 0 → `ToolFailed(code)`, other `io::Error` → `Unreachable`) |
| Meaningful states | 1 one interface · 2 `WebhookSink` sends the call · 3 a 503 comes back as `Rejected(503)` · 4 `CommandSink` sends the call · 5 exit code 3 comes back as `ToolFailed(3)` |
| Source references | `examples/cp12-adapters/src/lib.rs` L1–94 and tests L96–174; `Cargo.toml` (`ureq = "=2.12.1"`); `test-output.txt` (7 passed, recorded); script 14.4–14.7 |
| Existing assets | none |
| Animation | 9.8 s. One round trip per adapter: a dot (the call) out, a diamond (the vendor's result) back to the adapter, a square (the `ReportError`) back to the caller. Loops by crossfade; each trip ends at the caller. |
| Static equivalent | five panels with captions |
| Output variants | inline SVG partial; `adapter.svg`; `adapter-dark.svg`; `adapter.webp`; `adapter.gif` |
| Evidence class | conceptual illustration of the crate source; not compiled in this session |

Source-accuracy notes:
- The script's 14.6 frame says each adapter owns its client. In the crate that is true of `WebhookSink` (field `agent: ureq::Agent`, L34). `CommandSink` owns `program: String` and `args: Vec<String>` (L58–59) and builds a `Command` inside `deliver` (L73). The figure labels that arrow "builds".
- `lib.rs` L79 maps any `io::Error` other than `NotFound` to `ReportError::Unreachable`. The script does not mention that arm. The figure shows it.
- The script draws calls left to right. The figure runs top to bottom to fit a 320-unit column.
- States 3 and 5 use the values in the crate's own tests (503, exit 3).
- Not drawn: what 14.7 says the tests do not prove (that a real endpoint or tool accepts the report).

### fig-raii-01 · `FIG. RAII-01`

| Field | Value |
|---|---|
| Article | `patterns/raii` |
| Section | figure slot of the show view |
| Learning objective | Tell apart the cleanup that ownership gives you (`WorkspaceGuard` dropping when it leaves scope) from the shutdown that has to be awaited (drop the sender, await the owner, get a `ShutdownReport`). |
| Instructional claim | `Drop` removes the temp directory on every return path, but `Drop` is synchronous and returns nothing, so running work ends through `shutdown()`, which is awaited and returns a `ShutdownReport`. |
| Visualization type | ScopeBoundary over a Timeline |
| Participants | the scope of `check_in_workspace`, `WorkspaceGuard`, the temp directory; five sequence steps: window closes, `drop(self.tx)`, the owner's receive loop ends, the owner awaits every job handle, `self.owner.await` → `ShutdownReport { cancelled, completed }` |
| Relationships | guard owns directory; early return `PermissionDenied` leaves the scope; "the last line drops it too"; "Drop is synchronous: no .await, no report"; four "then" links in the sequence |
| Meaningful states | 1 a guard owns the directory · 2 leaving scope runs Drop · 3 awaited shutdown and a report (the animation adds six transitional states between them) |
| Source references | script 13.4, 13.5, 13.6, 13.7 (How it works), 13.8; 12.4 |
| Existing assets | none |
| Animation | 10.0 s. A dot leaves the scope boundary on the early return, then the guard and directory turn dashed and read "dropped" / "removed". The sequence then lights one step at a time. Neither mechanism returns to its start, so the cycle ends on an "End of the demonstration" state with every element dashed and then starts again. Nothing plays in reverse. |
| Static equivalent | three panels with captions |
| Output variants | inline SVG partial; `raii.svg`; `raii-dark.svg`; `raii.webp`; `raii.gif` |
| Evidence class | conceptual illustration of script code; not compiled in this session |

Source-accuracy notes:
- The script export has no code listing for `check_in_workspace`, `WorkspaceGuard` or `shutdown`. Names come from frame descriptions and narration. The function's parameters and the call `Drop` uses to remove the directory are not shown because the script does not give them.
- Not drawn: 13.6's limits (destructors do not run after an abort or a kill; `unwrap_or_default()` returns an empty report if the owner task panicked), and what 13.8 says the check does not prove.

## Verification record

Checked in this session with headless Google Chrome 153 (Playwright), `rsvg-convert` 2.58.0, `ffmpeg`/`ffprobe` 6.1.1 and Pillow 12.3.0. IBM Plex Mono (Regular, Medium, SemiBold) was installed in the container for rasterizing.

| Item | strategy | adapter | raii |
|---|---|---|---|
| Instructional objective | one (replaceable behavior) | one (translation both ways) | one objective joining two mechanisms (scope exit, awaited sequence) |
| Source accuracy | each element mapped in the scene record; return type from narration only | each element mapped to `lib.rs` lines; two differences from the script recorded above | each element mapped to script frames; no code listing to check against |
| Visual hierarchy | active = 2.4 px stroke; normal = 1.2 px; not selected = dashed | same, plus a bar beside the active translation line | same, plus filled / hollow-dashed step markers and the words "in scope"/"dropped", "exists"/"removed" |
| Readability at 360 px | SVG renders 320 px wide, 1:1; text is 10 px and 11 px | same | same |
| Readability at 1280 px | SVG capped at 400 px wide (text 12.5 px and 13.75 px) | same | same |
| Horizontal overflow | none: `scrollWidth` 360 at a 360 px viewport, playing and paused, both themes | none | none |
| Motion semantics | dot = the call reaching the selected implementation | dot = call, diamond = vendor result, square = `ReportError`; shapes differ, colour is not the only cue | dot = control leaving the scope, then the sequence advancing |
| Loop behavior | crossfade last → first | crossfade last → first | explicit end state, then restart |
| Cycle length | 7.4 s | 9.8 s | 10.0 s |
| Static alternative | stepwise list, 3 panels | stepwise list, 5 panels | stepwise list, 3 panels |
| Reduced motion | Chrome emulation `prefers-reduced-motion: reduce`: moving SVG `display: none`, stepwise list shown, button hidden, 0 running animations | same | same |
| Pause control | click: `is-paused` set, label becomes "Play the animation", stepwise list shown, `animation-play-state: paused` | same | same |
| Inline partial size | 26,522 B | 52,342 B | 37,584 B |
| Scene record size | 9,212 B | 14,694 B | 14,814 B |
| `{slug}.svg` / `-dark.svg` | 12,892 B each | 29,213 B each | 15,137 B each |
| `{slug}.gif` | 180,707 B · 640×704 · 74 frames · 7.4 s | 359,944 B · 640×824 · 98 frames · 9.8 s | 419,866 B · 640×816 · 100 frames · 10.0 s |
| `{slug}.webp` | 154,116 B · 640×704 · 7,400 ms | 306,582 B · 640×824 · 9,800 ms | 364,130 B · 640×816 · 10,000 ms |
| GIF decode | `ffprobe`: codec gif, frame count and duration as above | same | same |
| WebP decode | `ffprobe` 6.1.1 fails ("image data not found"; it has no animated-WebP decoder). Pillow decoded every frame; total duration and loop=0 as above; each frame is pixel-identical to its source PNG (lossless) | same | same |
| GIF fidelity | worst frame: mean absolute difference 0.2 of 255 per channel against the source PNG (64-colour palette, no dither) | 0.2 | 0.3 |
| Background match | corner pixel of GIF and WebP is `rgb(235, 249, 249)` = `--bg` light `#ebf9f9` | same | same |

File sizes are from `ls -l` after the final render.

### Contrast (WCAG ratio, computed from the token values in `resources/css/winrar.css`)

| Token (use in the figure) | Light on `--bg` `#ebf9f9` | Light on the top of `--wash` `#b8e9e8` | Dark on `--bg` `#0c1f1e` |
|---|---|---|---|
| `--ink` (text, normal strokes) | 8.47 | 6.90 | 15.81 |
| `--soft` (captions, text of not-selected elements) | 6.22 | 5.07 | 12.67 |
| `--muted` (dashed strokes of not-selected elements; figcaption) | 4.49 | 3.66 | 6.59 |
| `--accent` (active strokes) | 6.45 | 5.26 | 8.71 |
| `--pop` (fill of the moving markers) | 3.44 | 2.80 | 8.99 |
| `--hair` (rule above the caption; decorative) | 1.18 | 1.04 | 1.63 |

- Text inside the SVG uses `--ink` or `--soft` only. `--muted` was tried for the text of not-selected elements and replaced: 4.49:1 on the light background and 3.66:1 over the wash is below 4.5:1 for 10 px text.
- In the light theme `--accent` (`#1c6363`) is nearly `--ink` (`#165050`). The active state is carried by stroke weight, not hue.
- Every moving marker has an `--ink` outline, so it does not depend on the 2.80:1 of `--pop` over the wash.
- The `<figcaption>` uses `--muted` at 11 px, matching `.np-figcap` and `.pp-locator` on the site. That is 4.49:1 on the light background.
- The dark wash (four radial glows over `#0c1f1e`) was not sampled; dark ratios are against the flat `--bg` only.

### What was looked at

PNG renders opened and inspected:
- the three static light SVGs at 2×, and `raii-dark.svg` at 1×: no overlapping labels, no clipped text;
- contact sheets of eight evenly spaced times of the CSS animation in Chrome at 360 px, light theme, for adapter and raii: markers sit on their connectors, captions change with the state, the raii cycle shows the end state before the first;
- the paused (stepwise) view at 360 px in the dark theme for adapter and strategy, and the reduced-motion view at 360 px light for raii;
- the stepwise grid at 1280 px light for raii (three columns);
- the strategy figure at 1280 px, dark, mid-animation, in the minimal page;
- `/patterns/strategy` served by `php artisan serve` at 1280 px light, figure in place between the body and "Where the talks meet it";
- one frame of each GIF at 45% of its cycle.

Found and fixed while looking: the adapter key row sat on the caption rule; the "builds" label touched both boxes; two stepwise titles wrapped to a second line at 289 px and pushed their panels down.

Adapter and raii pattern data files did not exist yet, so those two partials were rendered through a minimal Blade page (site `<head>` with `@vite(['resources/css/winrar.css'])`, `patterns.partials.styles`, one `wr-wrap pp-section`) by a script outside the repo. No route or view was added to the repo.

### Not checked

- The CSS animation was sampled in headless Chrome by pausing every animation and setting `currentTime`, then taking screenshots. Nobody watched it play in real time, so pacing and the readability of each hold are unjudged. Firefox and Safari were not run.
- Screen readers were not run. `role="img"`, `<title>`, `<desc>` and `aria-describedby` are in the markup; how they are announced is untested.
- Keyboard use of the button was not exercised beyond a scripted click. The button is 36 px high.
- The `IntersectionObserver` pause for off-screen figures was not exercised.
- The static SVG files set `font-family: 'IBM Plex Mono', 'Courier New', monospace` and embed no font. Opened where Plex Mono is not installed they fall back, and the labels were laid out for Plex Mono's 0.6 em advance. Not tested with the fallback.
- The GIF and WebP are matched to the flat `--bg`. The page paints `--wash` over it with `background-attachment: fixed`: near the top of the light viewport the page is closer to `#b8e9e8`, so a matched raster placed on the page would show its rectangle there. The inline SVG has no background and is not affected.
- No dark-theme GIF or WebP was made.
- Colour-vision simulation was not run.

## Render commands

The builder (`build.py`) and the wrapper (`render.sh`) are not in the repo; this task's file list did not include them. They are at `/home/claude/figwork/` in the build container, with a copy at `/mnt/user-data/outputs/pattern-figures/`. They need a home in the repo before anyone else can regenerate the figures.

Per figure (`$s` is `strategy`, `adapter` or `raii`; `$R` is the repo root; `$OUT` is `$R/public/img/patterns`):

```sh
python3 build.py partial $R/resources/patterns/figures/$s.json $R/resources/views/patterns/figures/$s.blade.php
python3 build.py static  $R/resources/patterns/figures/$s.json light $OUT/$s.svg
python3 build.py static  $R/resources/patterns/figures/$s.json dark  $OUT/$s-dark.svg
python3 build.py frames  $R/resources/patterns/figures/$s.json light 10 frames/$s
for f in frames/$s/f*.svg; do rsvg-convert -z 2 "$f" -o "${f%.svg}.png"; done
ffmpeg -v error -y -framerate 10 -i "frames/$s/f%04d.png" \
  -vf "split[a][b];[a]palettegen=max_colors=64:stats_mode=full[p];[b][p]paletteuse=dither=none:diff_mode=rectangle" \
  -loop 0 $OUT/$s.gif
ffmpeg -v error -y -framerate 10 -i "frames/$s/f%04d.png" \
  -c:v libwebp_anim -lossless 1 -compression_level 6 -loop 0 -an $OUT/$s.webp
```

`build.py frames` evaluates the scene at one timestamp per frame (every 100 ms) with the same keyframes it writes into the partial's CSS, and writes one SVG per frame on a `#ebf9f9` rectangle. Frames are 320 units wide, rasterized at 2×.

Checks:

```sh
ffprobe -v error -count_frames -select_streams v:0 \
  -show_entries stream=codec_name,width,height,nb_read_frames,r_frame_rate:format=duration,size $OUT/$s.gif
rsvg-convert -z 2 -b '#ebf9f9' $OUT/$s.svg -o check-$s.png
rsvg-convert -b '#0c1f1e' $OUT/$s-dark.svg -o check-$s-dark.png
```

## Budgets taken from these three

- Inline partial: 27–52 KB uncompressed; about 10 KB per panel of the stepwise list.
- GIF at 640 px wide, 10 fps, 64 colours: 181–420 KB for 7–10 s.
- Lossless animated WebP: 154–364 KB, 13–15% smaller than the GIF.
- Text floor: 10 px at a 360 px viewport.

## Reusable pieces

Extracted because all three figures use them:

- **Scene record** (`mary.win/pattern-figure/1`): semantic fields (objective, claim, participants, relationships, states, sources, verification notes) plus a `layout` block. A state lists which element ids are `active`, `muted` or `hidden`; everything else is normal.
- **Element kinds**: `struct` node, `trait` node (rounded), `scope` node (dash-dot boundary with a corner label), `row` (sequence step with a marker), edge (polyline with a solid or hollow arrowhead and a label beside it), note (anchored text, with a bar when active), glyph (key marker), mover (dot, diamond or square on a path), per-state caption.
- **State encoding**: three stacked stroke layers per shape (solid, dashed, heavy) crossfaded by opacity; text fill crossfaded between `--ink` and `--soft`; text alternatives by state (`"in": [...]`).
- **One timeline, two outputs**: the same keyframes become CSS `@keyframes` in the partial and interpolated values in the raster frames.
- **Figure shell** (in each partial, wrapped in `@once`): `.pf` rules, the stepwise `<ol>`, the reduced-motion rule, the pause button and its script. With one figure per page the `@once` blocks are emitted once; they would be better moved into `patterns/partials/styles.blade.php` or `winrar.css` by whoever owns those files.

Component names follow the handoff's catalogue where they apply (ParticipantDiagram, ArchitectureMap, ScopeBoundary, Timeline, Annotation). They are not Rabo components.

## Backlog

Pattern pages in the catalog without a figure, with the type that would fit. None of these is started.

| Page | Figure type | Mechanism | Motion |
|---|---|---|---|
| `observer` | SequenceField | one `dispatch()` reaching each listener registered with `listen()` | loop |
| `command` | FlowField | a command value built, handed to the dispatcher, handled | loop |
| `builder` | Timeline | configuration accumulating, then one terminal build | end and restart |
| `iterator` | TokenStream | a cursor over the collection behind `getIterator()` | end and restart |
| `factory` | ParticipantDiagram | driver name → `createXDriver()` → instance (Laravel `Manager`) | loop |
| `typestate` | StateMachine | allowed transitions; the missing ones drawn as absent | static or stepwise |
| `actors` | FlowField | senders → bounded mailbox (32) → owner task → jobs, each with a oneshot | loop |
| `composition-root` | ComparisonPanel | before (handler builds `LocalExecutor`) / after (`main()` builds and passes it) | static |
| `functional-core` | ArchitectureMap | pure decision inside, I/O at the edge | static |
| `typed-results` | ComparisonPanel | `RunError` variants → `StartError` variants | static |
| `enums` | StateMachine | the `TaskState` variants | static |
| `newtype` | ComparisonPanel | two same-shaped values the compiler tells apart | static |
| `facade` | SequenceField | static call → `__callStatic` → `getFacadeRoot()` → instance | loop |
| `proxy` | SequenceField | call forwarded through the stand-in | loop |
| `singleton` | ComparisonPanel | first resolve builds, later resolves return the same instance | stepwise |
| `inversion-of-control` | TreeField | `build()` resolving constructor dependencies | stepwise |
| `front-controller` | FlowField | many requests, one entry point, dispatch | loop |
| `interpreter` | TreeField | tag tree evaluated before the boundary | stepwise |
| `composite` | TreeField | one node type, nested | static |
| `structural-sharing` | TreeField | old and new tree sharing unchanged subtrees | stepwise |
| `producer-consumer` | FlowField | producer → queue → consumer | loop |
| `reconciliation` | ComparisonPanel | old tree / new tree / the patch | stepwise |
| `bridge` | ParticipantDiagram | abstraction holding a reference to an implementor family | static |
| `service-layer`, `repository`, `data-mapper`, `cqrs`, `hexagonal` | ArchitectureMap | the boundary each one draws (the pricing sheet's SEAM) | static |

The NativePHP pages (`front-controller`, `interpreter`, `composite`, `structural-sharing`, `producer-consumer`, `reconciliation`, `bridge`, `proxy`) already have slide diagrams on the talk page. A figure for one of those pages should start from that diagram and its caption.

Also open:
- move `build.py` and `render.sh` into the repo;
- move the shared `.pf` rules and script out of the partials;
- decide whether the adapter (9.8 s) and raii (10.0 s) cycles should be shortened or split into two figures each;
- a transparent (alpha) animated WebP, which would avoid the wash mismatch;
- compile the chapter 09 and 13 code, or get the runner sketch, and recheck the exact signatures.
