# Ownership without jargon

This lesson goes with the second Laravel to Rust video. Its written notes are not in this snapshot yet, so this page lists the lesson's three standards: goals that tuitor checks in your own project.

## The standards

1. After `stage(request, &mut pending)` runs, say who owns the `Request`.
2. Keep `log` taking its id as a `u32` by value, and show that `main` still has `id` afterwards.
3. Make `cleanup` print before `finished` by ending `pending`'s ownership first.

The first standard is an answer you type. The second and third are checked from your program's source, its output and its exit status.

The video timestamps in this pack are placeholders until the edit gives real times, so a passage that a failed check points to may not line up with the video yet.

## Try it in tuitor

Start the pack in an empty directory of its own:

```sh
mkdir laravel-to-rust-02 && cd laravel-to-rust-02
tuitor start laravel-to-rust-02@1
tuitor next
```

Answer the first standard, then check it:

```sh
tuitor answer s1 "<owner>"
tuitor check s1
```

For the second, run and check. For the third, edit `src/main.rs` first:

```sh
tuitor run s2
tuitor check s2
```

`tuitor hint` shows the next hint. `tuitor progress` lists every standard and its status.

## Sources

- `seeds/packs/laravel-to-rust-02/1/pack.json` in `sifrious/vanilla-php-reference` at `8771a80`: the title, the three standards, how each is submitted, and the note that timestamps are placeholders.
- `src/Tuitor/README.md` at the same commit: one project directory per pack, and starting a pack by name.

## Not verified

- The commands after `tuitor start` were not run for this snapshot. cargo was not installed on the machine that wrote it, so `tuitor start` stopped at its tool check.
