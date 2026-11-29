import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';
import test from 'node:test';

// Execute the production composer, not a second implementation of its behavior.
const template = readFileSync(new URL('../../resources/views/components/layouts/game.blade.php', import.meta.url), 'utf8');
const script = template.slice(template.indexOf('const FLW_PAD'), template.indexOf('</script>', template.indexOf('const FLW_PAD')));
function game(focused = false) {
    let factory;
    const field = { value: '\u00a0'.repeat(4), setSelectionRange() {}, focus() {}, blur() {} };
    const document = { activeElement: focused ? field : null, addEventListener: (_, callback) => callback() };
    vm.runInNewContext(script, { document, window: { FLW_WORDS: ['CARE', 'CARD', 'CORE'] }, Alpine: { data: (_, value) => { factory = value; } } });
    const editor = factory();
    editor.$refs = { field };
    editor.$wire = { submit() { throw new Error('Selection must not submit'); } };
    editor.init();
    editor.letters = ['C', 'A', 'R', 'E'];
    editor.current = 'CARE';
    editor.streak = 4;
    return editor;
}
function key(value, options = {}) {
    return { key: value, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }, ...options };
}
for (const focused of [false, true]) {
    test(`number keys select without editing or submitting, focused=${focused}`, () => {
        const editor = game(focused);
        const handler = focused ? 'onFieldKey' : 'onKey';
        for (const digit of ['1', '2', '3', '4']) {
            const event = key(digit);
            editor[handler](event);
            assert.equal(editor.cursor, Number(digit) - 1);
            assert.equal(event.defaultPrevented, true);
            assert.equal(editor.word, 'CARE');
            assert.equal(editor.streak, 4);
        }
        editor[handler](key('3'));
        editor.type('s');
        assert.equal(editor.word, 'CASE');
    });
}
test('phone input and fallback use digits as selection commands', () => {
    const editor = game(true);
    editor.onEdit({ inputType: 'insertText', data: '3', preventDefault() {} });
    assert.equal(editor.cursor, 2);
    assert.equal(editor.word, 'CARE');
    editor.type('s');
    assert.equal(editor.word, 'CASE');
    editor.$refs.field.value = '\u00a0'.repeat(4) + '2';
    editor.onEditFallback({ target: editor.$refs.field });
    assert.equal(editor.cursor, 1);
    assert.equal(editor.$refs.field.value, '\u00a0'.repeat(4));
});
test('invalid and modified numbers leave selection alone', () => {
    for (const handler of ['onKey', 'onFieldKey']) {
        const editor = game(handler === 'onFieldKey');
        editor.cursor = 2;
        for (const event of [key('0'), key('5'), key('9'), key('1', { ctrlKey: true }), key('1', { metaKey: true }), key('1', { altKey: true })]) {
            editor[handler](event);
            assert.equal(editor.cursor, 2);
            assert.equal(event.defaultPrevented, false);
        }
    }
});
test('lost games ignore digits, and selecting from submit keeps navigation working', () => {
    const editor = game();
    editor.status = 'lost';
    editor.onKey(key('3'));
    assert.equal(editor.cursor, 0);
    editor.status = 'playing';
    editor.cursor = 'submit';
    editor.onKey(key('3'));
    editor.onKey(key('ArrowLeft'));
    assert.equal(editor.cursor, 1);
    editor.onKey(key('ArrowRight'));
    assert.equal(editor.cursor, 2);
    editor.onKey(key('Backspace'));
    assert.equal(editor.word, 'CAE');
    assert.equal(editor.cursor, 1);
});
test('a loss keeps the losing word and a reason for the end screen', async () => {
    for (const [reason, text] of [['not_a_word', 'is not in the word list'], ['not_one_change', 'does not change exactly one letter'], ['repeat', 'was already played']]) {
        const editor = game();
        editor.letters = ['C', 'O', 'R', 'E'];
        editor.$wire = { submit: async () => ({ ok: false, reason, streak: 4, log: ['CARE', 'CARD'] }) };
        await editor.trySubmit();
        assert.equal(editor.status, 'lost');
        assert.equal(editor.lostWord, 'CORE');
        assert.equal(editor.reasonText(), text);
        assert.equal(JSON.stringify(editor.endLog()), JSON.stringify([{ w: 'CORE', loss: true }, { w: 'CARE', loss: false }, { w: 'CARD', loss: false }]));
    }
});
test('play again clears the losing word', async () => {
    const editor = game();
    editor.letters = ['C', 'O', 'R', 'E'];
    editor.$wire = { submit: async () => ({ ok: false, reason: 'repeat', streak: 4, log: ['CARE'] }), playAgain: async () => {} };
    await editor.trySubmit();
    await editor.playAgain();
    assert.equal(editor.lostWord, '');
    assert.equal(editor.endLog().length, 0);
});
function pending() {
    let resolve, reject;
    const promise = new Promise((ok, fail) => { resolve = ok; reject = fail; });
    return { promise, resolve, reject };
}
test('a second submit while the first is in flight is dropped', async () => {
    const editor = game(true);
    editor.letters = ['C', 'A', 'R', 'D'];
    const calls = [];
    const reply = pending();
    editor.$wire = { submit: (w) => { calls.push(w); return reply.promise; } };
    const first = editor.trySubmit();
    editor.onFieldKey(key('Enter'));
    editor.onEdit({ inputType: 'insertLineBreak', preventDefault() {} });
    assert.equal(calls.length, 1);
    reply.resolve({ ok: true, streak: 5 });
    await first;
    assert.equal(editor.submitting, false);
    assert.equal(editor.current, 'CARD');
    assert.equal(editor.status, 'playing');
});
test('typing, backspace and moves are frozen until the response lands', async () => {
    const editor = game(true);
    editor.letters = ['C', 'A', 'R', 'D'];
    editor.cursor = 'submit';
    const reply = pending();
    editor.$wire = { submit: () => reply.promise };
    const first = editor.trySubmit();
    editor.onEdit({ inputType: 'insertText', data: 'x', preventDefault() {} });
    editor.onEdit({ inputType: 'deleteContentBackward', preventDefault() {} });
    editor.onFieldKey(key('ArrowLeft'));
    editor.onFieldKey(key('2'));
    editor.onKey(key('b'));
    editor.onKey(key('Backspace'));
    editor.select(1);
    assert.equal(editor.word, 'CARD');
    assert.equal(editor.cursor, 'submit');
    reply.resolve({ ok: true, streak: 5 });
    await first;
    assert.equal(editor.cursor, 0);
    editor.type('w');
    assert.equal(editor.word, 'WARD');
});
test('a failed request unfreezes the composer', async () => {
    const editor = game(true);
    editor.letters = ['C', 'A', 'R', 'D'];
    editor.$wire = { submit: async () => { throw new Error('network'); } };
    await assert.rejects(editor.trySubmit());
    assert.equal(editor.submitting, false);
    editor.select(2);
    assert.equal(editor.cursor, 2);
    editor.$wire = { submit: async () => ({ ok: false, ignored: true }) };
    await editor.trySubmit();
    assert.equal(editor.submitting, false);
});
test('the live region announces accepted words and the loss, not keystrokes', async () => {
    const editor = game(true);
    editor.streak = 0;
    editor.current = '';
    editor.letters = ['', '', '', ''];
    assert.equal(editor.announcement(), '');
    for (const ch of 'CARE') editor.type(ch);
    assert.equal(editor.announcement(), '');
    editor.$wire = { submit: async () => ({ ok: true, streak: 1 }) };
    await editor.trySubmit();
    assert.equal(editor.announcement(), 'CARE accepted. streak 1.');
    editor.type('W');
    assert.equal(editor.announcement(), 'CARE accepted. streak 1.');
    editor.letters = ['C', 'O', 'R', 'E'];
    editor.$wire = { submit: async () => ({ ok: false, reason: 'not_one_change', streak: 1, log: ['CARE'] }) };
    await editor.trySubmit();
    assert.equal(editor.announcement(), 'you lost. CORE does not change exactly one letter. streak 1.');
});
test('Enter on a focused link or button is left to the browser', () => {
    const editor = game();
    editor.letters = ['C', 'A', 'R', 'D'];
    const link = { closest: (sel) => (sel.includes('a[href]') ? {} : null) };
    const event = key('Enter', { target: link });
    editor.onKey(event);
    assert.equal(event.defaultPrevented, false);
});
