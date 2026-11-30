<?php

return [
    'slug' => 'adapter',
    'name' => 'Adapter',
    'family' => 'structural',
    'lineage' => 'Gang of Four, structural',
    'aka' => [],
    'lede' => 'A class you write speaks your interface on one side and somebody else\'s on the other.',
    'scope' => <<<'TXT'
This page covers adapters at the edge of a program: the two `ReportSink` adapters in chapter 14 of the Rust script and its example crate, the Flysystem adapter Laravel constructs for an S3 disk, and the `BurgerAdapter` in Mary's demo repository. It leaves out Rust's orphan rule and the newtype wrapper, which the newtype page covers, and the full ports-and-adapters architecture, which is the hexagonal page. It assumes you have called a vendor SDK from a controller and wished you had not.
TXT,
    'scene' => <<<'TXT'
The function `on_window_close` knew where reports went. The address was a string literal on L18, the client was `ureq::post`, and the chain ended in `.unwrap()` on L20. A comment above the function read `// tell the dashboard`. The file had one test, named `closing_needs_the_network`, and above the test sat the attribute `#[should_panic]`. The test built a report with one cancelled task, called the function, and passed when the function panicked.
TXT,
    'body' => [
        <<<'TXT'
A vendor client called straight from your own code brings the vendor with it: the URL, the client type, and an error type you now have to handle wherever the call is made. A second destination means a second copy of the function, and a test of your logic needs a network. There's a simpler way. Write down the interface you wish you had, and put the vendor behind a class that implements it. Take a look at Example 1.
TXT,
        <<<'TXT'
The book's Adapter converts the interface of a class into the one a client expects. The Rust chapter's version of that sentence asks for two translations, and its lede says so: "Keep your interface; translate the vendor's calls and the vendor's failures." The trait is `ReportSink`, with one method, `deliver`, returning `Result<(), ReportError>`. Example 2 is a second adapter behind the same trait, over a command-line tool.
TXT,
        <<<'TXT'
You have used this in Laravel already. `Storage::disk()` gives you one API over local disk or S3, and Example 3 is where the S3 half is assembled. Example 4 is the PHP sketch from the older demo, which adapts by inheritance.
TXT,
        <<<'TXT'
If the vendor is called from one place and its errors are handled there, I'd leave the call alone. I'd write the adapter when a second caller, a second vendor or a test without a network shows up.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'chapter 14, Adapters (pattern 12, stop 7, Report out)',
            'said' => 'Starts from a close handler that posts with `ureq` and unwraps, then puts delivery behind `trait ReportSink` with two adapters: `WebhookSink` over a `ureq::Agent` and `CommandSink` over `std::process::Command`. Each maps its vendor\'s failures into one `ReportError`. Seven tests, including one with a fake sink. It names Laravel\'s filesystem adapter as the instinct this comes from.',
            'basis' => 'read',
        ],
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet, entry "Hexagonal"',
            'said' => 'Prices a whole design made of these: every dependency crosses a port and every implementation is an adapter. It pays when swapping the framework or core infrastructure is a live requirement. It charges when you maintain a port and an adapter for something Laravel already abstracts, which the sheet calls "paying twice for one indirection".',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'An adapter over a vendor HTTP client',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'cp12-adapters example crate · src/lib.rs L47–55 (trait ReportSink L29–31; ReportError L22–27; WebhookSink L33–36)',
            'language' => 'rust',
            'code' => <<<'CODE'
impl ReportSink for WebhookSink {
    fn deliver(&self, report: &ShutdownReport) -> Result<(), ReportError> {
        match self.agent.post(&self.url).send_string(&report.summary()) {
            Ok(_) => Ok(()),
            Err(ureq::Error::Status(code, _)) => Err(ReportError::Rejected(code)),
            Err(ureq::Error::Transport(_)) => Err(ReportError::Unreachable),
        }
    }
}
CODE,
            'walkthrough' => 'The first line says `WebhookSink` implements your trait. `deliver` makes the same POST the generated handler made, through the `ureq::Agent` the struct owns. The `match` is the second translation: a status error becomes `ReportError::Rejected` with the code, and a transport error becomes `ReportError::Unreachable`. No `ureq` type appears in the signature. Executed, by the crate\'s own record: `test-output.txt` shows 7 passed, and the unit notes say rustc 1.100.0 with ureq 2.12.1. It was not re-run for this page.',
            'source' => 'S21',
        ],
        [
            'caption' => 'A second adapter, same trait',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'cp12-adapters example crate · src/lib.rs L73–80 (impl ReportSink for CommandSink L71–87)',
            'language' => 'rust',
            'code' => <<<'CODE'
        let status = Command::new(&self.program)
            .args(&self.args)
            .arg(report.summary())
            .status()
            .map_err(|e| match e.kind() {
                ErrorKind::NotFound => ReportError::ToolMissing,
                _ => ReportError::Unreachable,
            })?;
CODE,
            'walkthrough' => 'This adaptee is `std::process::Command`. The report summary is passed as the last argument, and `status()` runs the tool. The closure in `map_err` translates the `io::Error`: a missing program becomes `ReportError::ToolMissing`, and every other kind becomes `ReportError::Unreachable`. After the excerpt, a nonzero exit becomes `ReportError::ToolFailed` with the exit code. `close_window<S: ReportSink>` on L89 takes either adapter.',
            'source' => 'S21',
        ],
        [
            'caption' => 'Laravel assembling a Flysystem adapter',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Filesystem/FilesystemManager.php L271–277 (createS3Driver() L259–278; imports L13–16)',
            'language' => 'php',
            'code' => <<<'CODE'
        $client = new S3Client($s3Config);

        $adapter = new S3Adapter($client, $s3Config['bucket'], $root, $visibility, null, $config['options'] ?? [], $streamReads);

        return new AwsS3V3Adapter(
            $this->createFlysystem($adapter, $config), $adapter, $s3Config, $client
        );
CODE,
            'walkthrough' => '`S3Client` is the AWS SDK\'s class, the adaptee. `S3Adapter` is an alias, on L13, for Flysystem\'s `AwsS3V3Adapter`, which wraps the client. `createFlysystem()` puts a Flysystem `Filesystem` on top of the adapter, and the return value is the disk your code calls `put()` and `get()` on. Flysystem\'s own architecture page names the adapter pattern; that claim is carried here from the existing ledger.',
            'source' => 'S2',
        ],
        [
            'caption' => 'Adapting by inheritance',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'sifrious/design-patterns @1d01800 · BurgerAdapter.php L40–48 (Meal L3–16; usage L56–60)',
            'language' => 'php',
            'code' => <<<'CODE'
class BurgerAdapter extends Meal
{
    private $burger;

    public function __construct(Burger $burger, Drink $drink)
    {
        parent::__construct($drink); // Set the drink for the meal
        $this->burger = $burger; // Store the burger
    }
CODE,
            'walkthrough' => 'The demo\'s problem, from its README, is that a burger ordered alone has no drink, so code that reads meals cannot read it. `BurgerAdapter` extends `Meal`, so anything that accepts a `Meal` accepts it, and it holds the `Burger` it was given. The book calls the inheriting form a class adapter and the holding form an object adapter; this one does a little of each. Read, not run.',
            'source' => 'S18',
        ],
        [
            'caption' => 'Gateway',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Patterns of Enterprise Application Architecture, Chapter 18, Base Patterns: Gateway, "Example: A Gateway to a Proprietary Messaging Service (Java)"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'Fowler\'s Gateway is an object that wraps access to an external system so the rest of the application does not deal with it directly. The same chapter\'s Service Stub is the stand-in used in tests, which is the role `FakeSink` plays in the crate\'s first test.',
            'source' => 'S49',
        ],
    ],
    'turn' => <<<'TXT'
The adapter keeps the vendor out of your signatures, and Example 2 shows what that costs. Every `io::Error` that is not `NotFound` becomes `ReportError::Unreachable`, so a tool that exists and cannot be executed for lack of permission reports the same value as a dead network, and a tool killed by a signal, having no exit code, arrives as `ToolFailed(-1)` on L84. Those are choices, and they are reasonable ones. Which of the vendor's failures does your caller need to tell apart? Which did your adapter fold together, and would you know from the caller's side that it had?
TXT,
    'testing' => <<<'TXT'
The crate's test `webhook_refusal_keeps_its_status` is the one to copy. A local listener answers one request with 503, a `WebhookSink` posts to it, and the assertion is `Err(ReportError::Rejected(503))`. If the adapter passed the vendor's error through, the test would not compile against `ReportError`; if it flattened every failure into one value, the 503 would be lost and the assertion would fail. `the_caller_sees_one_interface` runs `close_window` against a `FakeSink` with no network at all.
TXT,
    'tldr' => 'An adapter implements the interface you chose and translates to the one you were given, calls in one direction and failures in the other. `WebhookSink` and `CommandSink` do it behind `ReportSink`; Laravel does it for storage with Flysystem adapters.',
    'related' => ['hexagonal', 'strategy', 'newtype', 'typed-results', 'facade', 'bridge'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Adapter, Intent; Implementation (class and object adapters); Proxy, Related Patterns'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Filesystem/FilesystemManager.php L13–16, L259–278'],
        ['source' => 'S8', 'locator' => 'Architecture page, first sentence (per the existing ledger)'],
        ['source' => 'S18', 'locator' => 'BurgerAdapter.php L3–16, L40–60; README.md, Adapter Pattern'],
        ['source' => 'S20', 'locator' => 'chapter 14, Adapters, frames 14.1–14.9'],
        ['source' => 'S21', 'locator' => 'src/lib.rs L21–94 and tests L132–173; before/src/lib.rs L16–31; test-output.txt; UNIT-12-ADAPTERS.md'],
        ['source' => 'S22', 'locator' => 'PricingSheetContent.php L106–112, entry "Hexagonal"'],
        ['source' => 'S49', 'locator' => 'Chapter 18, Base Patterns: Gateway; Service Stub'],
    ],
    'unverified' => [
        'The crate was compiled and tested for this page on 2026-11-29: `cargo test --locked` on rustc 1.97.0, 7 passed. Its own notes (UNIT-12-ADAPTERS.md) record rustc 1.100.0 and ureq 2.12.1; that toolchain was not used here. The HTTP tests use a local listener and the command tests use `true` and `sh`, so no real endpoint or tool was exercised.',
        'The turn\'s two cases (a permission error, a signal-killed tool) are read from L77–80 and L84 of `src/lib.rs`; no test in the crate exercises them, and they were not run.',
        'The Flysystem documentation and the Flysystem and AWS SDK source were not re-opened; what they say is carried from the existing ledger (S8, S9). Only `FilesystemManager.php` was re-read.',
        'That `Storage::disk()` presents one API over local disk and S3 is the Rust script\'s description of Laravel; the local driver\'s method was not opened here.',
        'The book\'s Intent and the class and object adapter terms were read as the vault\'s term notes, which paraphrase; the book text was not opened.',
        '`BurgerAdapter.php` was read, not executed. The Gateway and Service Stub entries were read as vault notes on the book.',
    ],
];
