<div>
    <noscript><p><a href="{{ route('games.flw.play') }}">Play Four Letter Words without JavaScript</a></p></noscript>
    <div class="flw" wire:ignore x-data="flwComposer()" x-init="init()" @keydown.window="onKey($event)">
        <div class="wr-rainbow" aria-hidden="true"></div>

        <div class="flw__wrap">
            {{-- The real input, and the whole reason a phone raises its keyboard here: taps on
                 a button never do. Invisible and click-through, so the boxes below stay the
                 visible field. It lives outside the stages on purpose — x-show is applied a
                 tick late, and a hidden element cannot take the focus that "play again" hands
                 it while still inside the tap. --}}
            <input class="flw__typing" type="text" x-ref="field"
                   :tabindex="status === 'playing' ? 0 : -1"
                   aria-label="type a four letter word"
                   aria-describedby="flw-keyboard-help"
                   autocomplete="off" autocorrect="off" autocapitalize="characters"
                   spellcheck="false" inputmode="text" enterkeyhint="go"
                   @beforeinput="onEdit($event)"
                   @input="onEditFallback($event)"
                   @keydown="onFieldKey($event)"
                   @focus="fieldFocused = true"
                   @blur="fieldFocused = false">

            <p id="flw-keyboard-help" hidden>Press 1, 2, 3, or 4 to select a box from the left. Type a letter to replace the selected box.</p>

            <header class="flw__head">
                <span class="flw__mark">FOUR·LETTER·WORDS</span>
                <a href="{{ route('home') }}" class="flw__back">← mary.win</a>
            </header>

            <main class="flw__main">
            {{-- What a screen reader hears: each accepted word with the streak, and the loss.
                 It only changes on a submit outcome, never per keystroke. --}}
            <p class="flw__sr" role="status" aria-live="polite" aria-atomic="true" x-text="announcement()"></p>

            {{-- PLAYING --}}
            {{-- A tap anywhere on the stage raises the keyboard; @mousedown.prevent keeps the
                 buttons from stealing focus off the field and dropping it again. --}}
            <section class="flw__stage" aria-label="play" x-show="status === 'playing'" @click="focusField()">
                <p class="flw__prompt" x-text="promptText()"></p>

                <div class="flw__streak" x-show="streak > 0">STREAK&nbsp; <b x-text="streak"></b></div>

                {{-- The field is invisible, so its focus is drawn on the selected box (or on
                     SELECT when that is the selection). --}}
                <div class="flw__boxes" :class="{ 'has-focus': fieldFocused }">
                    <template x-for="(l, i) in letters" :key="i">
                        <button type="button" class="flw__box" tabindex="-1"
                                :class="{ 'is-selected': cursor === i }"
                                :aria-label="'letter ' + (i + 1) + ', ' + (l || 'empty') + (cursor === i ? ', selected' : '')"
                                :aria-current="cursor === i ? 'true' : null"
                                @mousedown.prevent
                                @click="select(i)" x-text="l"></button>
                    </template>
                </div>

                <button type="button" class="flw__submit" x-show="armed" x-cloak
                        :class="{ 'is-focused': cursor === 'submit', 'has-focus': fieldFocused && cursor === 'submit' }"
                        :aria-disabled="submitting ? 'true' : null"
                        @mousedown.prevent
                        @click="trySubmit()">SELECT →</button>
            </section>

            {{-- LOST --}}
            <section class="flw__stage" aria-label="result" x-show="status === 'lost'" x-cloak>
                <p class="flw__over-title">you lost.</p>
                <p class="flw__reason" x-show="lostWord"><b x-text="lostWord"></b> <span x-text="reasonText()"></span></p>
                <p class="flw__over-sub">STREAK&nbsp; <b x-text="finalStreak"></b></p>

                <ol class="flw__log">
                    <template x-for="(e, i) in endLog()" :key="i">
                        <li :class="{ 'is-loss': e.loss, 'is-latest': i === (lostWord ? 1 : 0) }" x-text="e.w"></li>
                    </template>
                </ol>

                <p class="flw__note"><a href="{{ route('games.flw.play') }}">Start a game with account saves</a></p>

                <button type="button" class="flw__again" @mousedown.prevent @click="playAgain()">play again →</button>
            </section>
            </main>

            <footer class="flw__interest">
                <span>LIKE SMALL GAMES?</span>
                <a href="https://clever.mary.win/#subscribe">SIGN UP FOR EMAILS →</a>
            </footer>
        </div>
    </div>
</div>
