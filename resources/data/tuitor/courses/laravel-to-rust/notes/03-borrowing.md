# Borrowing, passing values without losing them

This lesson goes with the third Laravel to Rust video. Its written notes are not in this snapshot yet, so this page lists the lesson's three standards: goals that tuitor checks in your own project.

## The standards

1. `matches` borrows the `Action` and finds `TEST` in `"Run tests"` whatever the case, so the program prints `matches TEST: true`.
2. `rename` edits the `Action` through `&mut`, and the `Request` prepared before the edit keeps the original three args.
3. Keep a shared borrow of `action.title` in use across the call to `rename`, and get the compiler to refuse with E0502.

All three are checked from your program's source, its output and its exit status.

The video timestamps in this pack are placeholders until the edit gives real times, so a passage that a failed check points to may not line up with the video yet.

## Try it in tuitor

Start the pack in an empty directory of its own:

```sh
mkdir laravel-to-rust-03 && cd laravel-to-rust-03
tuitor start laravel-to-rust-03@1
tuitor next
```

For each standard, run and check. For the third, edit `src/main.rs` first:

```sh
tuitor run s1
tuitor check s1
```

`tuitor hint` shows the next hint. `tuitor progress` lists every standard and its status.

## Sources

- `seeds/packs/laravel-to-rust-03/1/pack.json` in `sifrious/vanilla-php-reference` at `8771a80`: the title, the three standards, how each is submitted, and the note that timestamps are placeholders.
- `src/Tuitor/README.md` at the same commit: one project directory per pack, and starting a pack by name.

## Not verified

- The commands after `tuitor start` were not run for this snapshot. cargo was not installed on the machine that wrote it, so `tuitor start` stopped at its tool check.
