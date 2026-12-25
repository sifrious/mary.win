<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title ?? 'license plate game — mary.win' }}</title>
    @include('seo.meta', ['route' => 'games.license-plates', 'title' => 'license plate game — mary.win', 'description' => 'Make words out of the letters on a U.S. license plate. Pick a state or play a random one, with an optional timer.'])

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Playfair+Display:ital,wght@0,700;0,900;1,400;1,700&display=swap"
        rel="stylesheet">

    <script>
        // Restore theme before first paint so it doesn't flash.
        (function () {
            try {
                var t = localStorage.getItem('winrar-theme');
                if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t;
            } catch (e) { }
        })();

        // The game screen: settings mirrors, the current plate, and the round tallies.
        // All rules live on the server (the pure core) — this component only collects
        // input, forwards it, and paints whatever comes back.
        document.addEventListener('alpine:init', () => {
            Alpine.data('lpGame', () => ({
                status: 'idle',        // 'idle' | 'playing' | 'over'
                plate: null,           // {code, name, letters, cells:[{t,ch}]}
                robsAvailable: true,
                draft: '',
                played: [],            // [{word, points}]
                score: 0,
                message: '',
                messageKind: 'ok',
                result: null,          // {score, words} after finish
                announcement: '',      // screen-reader-only round result (aria-live)
                // settings mirrors (server-confirmed)
                stateCode: '',
                exclTwo: false,
                exclMore: false,
                robs: false,
                timerOn: false,
                timerSecs: 60,
                // countdown
                deadline: null,
                remaining: null,
                ticker: null,

                reasonText(reason) {
                    return {
                        no_round: 'press NEW PLATE first.',
                        round_over: 'time! this round is over.',
                        empty: 'type a word.',
                        already_played: 'already played that one.',
                        letters_out_of_order: 'the plate letters must appear in order.',
                        not_a_word: 'not in the word list.',
                        robs_rule: "rob's rule: start with the first plate letter, end with the last.",
                        robs_rule_needs_three_letters: "rob's rule needs a plate with 3+ letters.",
                        timer_needs_positive_seconds: 'the timer needs a positive number of seconds.',
                        no_eligible_states: 'no states match those letter settings.',
                        no_solvable_plate: 'could not deal a playable plate — try again.',
                        unknown_state: 'unknown state.',
                    }[reason] || 'rejected: ' + reason;
                },

                // The matching state's plate background (decoration only, R19), or a plain fallback.
                plateStyle() {
                    if (!this.plate) return '';
                    const url = this.plate.background || '/games/license-plates/plates/generic.svg';
                    const light = this.plate.ink === 'light';
                    const color = light ? '#fff' : '#1a1a1a';
                    const shadow = light
                        ? '0 2px 3px rgba(0, 0, 0, 0.55)'
                        : '0 1px 0 rgba(255, 255, 255, 0.55)';
                    const field = this.plate.field || '#d9d4c8';
                    return [
                        `background-color: ${field}`,
                        `background-image: url('${url}')`,
                        'background-size: cover',
                        'background-position: center',
                        'background-repeat: no-repeat',
                        `color: ${color}`,
                        `--cell-shadow: ${shadow}`,
                    ].join('; ');
                },

                say(text, kind = 'ok') { this.message = text; this.messageKind = kind; },

                // The last settings the server confirmed; the controls snap back to these
                // whenever the server refuses a change.
                confirmed: null,

                init() {
                    this.remember({
                        selected_state_code: this.$wire.selectedStateCode,
                        exclude_two_letter: this.$wire.excludeTwoLetter,
                        exclude_more_than_two_letter: this.$wire.excludeMoreThanTwoLetter,
                        robs_rule_enabled: this.$wire.robsRuleEnabled,
                        timer_enabled: this.$wire.timerEnabled,
                        timer_seconds: this.$wire.timerSeconds,
                    });
                },

                remember(s) {
                    this.confirmed = {
                        stateCode: s.selected_state_code || '',
                        exclTwo: !!s.exclude_two_letter,
                        exclMore: !!s.exclude_more_than_two_letter,
                        robs: !!s.robs_rule_enabled,
                        timerOn: !!s.timer_enabled,
                        // keep the last shown duration while the timer is off
                        timerSecs: s.timer_seconds || this.confirmed?.timerSecs || this.timerSecs,
                    };
                    this.syncBack();
                },

                applySettings(res) {
                    if (!res) return;
                    if (!res.ok) { this.say(this.reasonText(res.reason), 'err'); this.syncBack(); return; }
                    this.remember(res.settings);
                    this.message = '';
                },
                // Restore every settings control to the server-confirmed values.
                syncBack() {
                    if (!this.confirmed) return;
                    const c = this.confirmed;
                    this.stateCode = c.stateCode;
                    this.exclTwo = c.exclTwo;
                    this.exclMore = c.exclMore;
                    this.robs = c.robs;
                    this.timerOn = c.timerOn;
                    this.timerSecs = c.timerSecs;
                },

                async pickState() { this.applySettings(await this.$wire.selectState(this.stateCode || null)); },
                async pickPrefs() { this.applySettings(await this.$wire.setLetterPreference(this.exclTwo, this.exclMore)); },
                async pickRobs() { this.applySettings(await this.$wire.setRobsRule(this.robs)); },
                // The timer controls are disabled during a round (a change applies to the
                // next round anyway: the server fixes each round's timer at the deal).
                async pickTimer() {
                    if (this.status === 'playing') { this.syncBack(); return; }
                    this.applySettings(await this.$wire.setTimer(this.timerOn, Number(this.timerSecs) || null));
                },

                async newPlate() {
                    const res = await this.$wire.newPlate();
                    if (!res.ok) { this.say(this.reasonText(res.reason), 'err'); return; }
                    this.plate = res.plate;
                    this.robsAvailable = res.robs_available;
                    this.played = [];
                    this.score = 0;
                    this.result = null;
                    this.draft = '';
                    this.status = 'playing';
                    this.message = '';
                    this.announcement = '';
                    this.startCountdown(res.timer_seconds);
                    this.$nextTick(() => this.$refs.word?.focus());
                },

                async play() {
                    if (this.status !== 'playing' || !this.draft.trim()) return;
                    const res = await this.$wire.submit(this.draft);
                    if (res.ok) {
                        this.played.push({ word: res.word, points: res.points });
                        this.score = res.score;
                        this.say(`✓ ${res.word} +${res.points}`);
                        this.draft = '';
                    } else {
                        this.say(this.reasonText(res.reason), 'err');
                        if (res.reason === 'round_over') this.endRound('time');
                    }
                },

                // cause: 'time' when the countdown ran out or the server said the round is over.
                async endRound(cause = 'finish') {
                    if (this.status === 'over') return;
                    const res = await this.$wire.finish();
                    if (!res.ok) return;
                    this.stopCountdown();
                    this.result = res;
                    this.score = res.score;
                    this.status = 'over';
                    this.message = '';
                    const n = res.words.length;
                    this.announcement = (cause === 'time' ? "time's up. " : '')
                        + `round over. score ${res.score}, ${n} ${n === 1 ? 'word' : 'words'}.`;
                },

                startCountdown(seconds) {
                    this.stopCountdown();
                    if (!seconds) { this.remaining = null; return; }
                    this.deadline = Date.now() + seconds * 1000;
                    this.remaining = seconds;
                    this.ticker = setInterval(() => {
                        this.remaining = Math.max(0, Math.ceil((this.deadline - Date.now()) / 1000));
                        if (this.remaining <= 0) this.endRound('time'); // server re-checks; this is UX
                    }, 250);
                },
                stopCountdown() {
                    if (this.ticker) clearInterval(this.ticker);
                    this.ticker = null;
                    this.deadline = null;
                },
            }));
        });
    </script>

    @vite(['resources/css/winrar.css'])
    @livewireStyles

    <style>
        [x-cloak] { display: none !important; }

        .lpg {
            min-height: 100vh;
            background: var(--bg);
            color: var(--ink);
            font-family: var(--font-mono);
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        .lpg .wr-rainbow { flex: 0 0 auto; }

        .lpg__wrap {
            flex: 1 1 auto;
            width: 100%;
            max-width: 720px;
            margin: 0 auto;
            padding: 1.4rem 1.25rem 3rem;
            display: flex;
            flex-direction: column;
            gap: 1.4rem;
        }

        .lpg__head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        .lpg__head-links { display: flex; align-items: center; gap: 1rem; }
        .lpg__mark { font-size: 0.72rem; letter-spacing: 0.24em; color: var(--accent); }
        .lpg__back { font-size: 0.72rem; letter-spacing: 0.1em; color: var(--muted); text-decoration: none; }
        .lpg__back:hover { color: var(--pop); }

        .lpg__settings {
            display: flex;
            flex-wrap: wrap;
            gap: 0.9rem 1.4rem;
            align-items: center;
            font-size: 0.8rem;
            color: var(--soft);
            background: var(--plate-2);
            border: 1px solid var(--hair);
            border-radius: 12px;
            padding: 0.8rem 1rem;
        }
        .lpg__settings label { display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; }
        .lpg__settings select, .lpg__settings input[type="number"] {
            font-family: var(--font-mono);
            font-size: 0.8rem;
            color: var(--ink);
            background: var(--plate);
            border: 1px solid var(--hair);
            border-radius: 8px;
            padding: 0.35rem 0.5rem;
        }
        .lpg__settings input[type="number"] { width: 4.2rem; }
        .lpg__hint { color: var(--muted); font-size: 0.7rem; }

        .lpg__main { display: flex; flex-direction: column; gap: 1.4rem; }

        /* visually hidden, still read by assistive technology */
        .lpg__sr {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .lpg__stage { display: flex; flex-direction: column; align-items: center; gap: 1.1rem; text-align: center; }

        .lpg__plate {
            box-sizing: border-box;
            width: min(100%, 420px);
            max-width: 100%;
            aspect-ratio: 2 / 1;
            container-type: inline-size;
            border-radius: 16px;
            padding: 0 0.7rem;
            color: #fff;
            box-shadow: inset 0 0 0 4px rgba(255, 255, 255, 0.5), inset 0 0 0 6px rgba(0, 0, 0, 0.25);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .lpg__plate-state { /* the SVG already carries the state name along the top edge */ display: none; }
        .lpg__plate-chars {
            display: flex;
            gap: clamp(0.2rem, 2cqi, 0.5rem);
            max-width: 100%;
            justify-content: center;
            flex-wrap: nowrap;
        }
        .lpg__cell {
            font-family: var(--font-mono);
            font-weight: 600;
            font-size: clamp(1.25rem, 11.5cqi, 2.7rem);
            line-height: 1;
            text-shadow: var(--cell-shadow, 0 2px 3px rgba(0, 0, 0, 0.55));
        }
        /* Numbers stay decorative (R19) but use the same ink at full opacity so they stay at least 4.5:1. */

        .lpg__prompt {
            font-family: var(--font-display);
            font-size: clamp(1.1rem, 4vw, 1.5rem);
            font-style: italic;
            color: var(--soft);
            margin: 0;
        }
        .lpg__prompt b { letter-spacing: 0.2em; }

        .lpg__entry { display: flex; gap: 0.5rem; width: min(100%, 420px); }
        .lpg__entry input {
            flex: 1 1 auto;
            min-width: 0;
            font-family: var(--font-mono);
            font-size: 1rem;
            color: var(--ink);
            background: var(--plate);
            border: 2px solid var(--hair);
            border-radius: 10px;
            padding: 0.6rem 0.8rem;
        }
        .lpg__entry input:focus { outline: none; border-color: var(--wcol-4); }

        .lpg__btn {
            font-family: var(--font-mono);
            font-size: 0.75rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #fff;
            background: linear-gradient(120deg, var(--wcol-4), var(--wcol-5));
            border: 0;
            border-radius: 999px;
            padding: 0.7rem 1.3rem;
            cursor: pointer;
            transition: transform .08s ease, filter .12s ease;
        }
        .lpg__btn:hover { filter: brightness(1.06); }
        .lpg__btn:active { transform: translateY(1px); }
        .lpg__btn--ghost { background: transparent; color: var(--muted); border: 1px solid var(--hair); }
        .lpg__btn--ghost:hover { color: var(--pop); }

        .lpg__meta { display: flex; gap: 1.6rem; align-items: center; font-size: 0.72rem; letter-spacing: 0.2em; color: var(--muted); }
        .lpg__meta b { color: var(--accent-2); font-size: 1rem; }
        .lpg__timer.low b { color: var(--pop); }

        .lpg__message { min-height: 1.3em; font-size: 0.85rem; color: var(--soft); margin: 0; }
        .lpg__message.err { color: var(--pop); }

        .lpg__chips { list-style: none; display: flex; flex-wrap: wrap; gap: 0.45rem; justify-content: center; margin: 0; padding: 0; }
        .lpg__chips li {
            background: var(--plate);
            border: 1px solid var(--hair);
            border-radius: 999px;
            padding: 0.25rem 0.8rem;
            font-size: 0.85rem;
            color: var(--ink);
        }
        .lpg__chips li b { color: var(--accent-2); font-size: 0.72rem; margin-left: 0.35rem; }

        .lpg__over-title {
            font-family: var(--font-display);
            font-size: clamp(2rem, 8vw, 3rem);
            font-weight: 900;
            color: var(--ink);
            margin: 0;
        }
        .lpg__note { font-size: 0.82rem; color: var(--muted); margin: 0; }
        .lpg__note a { color: var(--pop); }

        @media (prefers-reduced-motion: reduce) {
            .lpg__btn { transition: none; }
        }
    </style>
</head>

<body>
    {{ $slot }}
    @livewireScripts
</body>

</html>
