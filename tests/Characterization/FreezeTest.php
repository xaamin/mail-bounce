<?php

use Xaamin\MailBounce\BounceHandler;
use Xaamin\MailBounce\Tests\Characterization\Capture;

/*
 * Frozen behaviour of the original parser. Expected values live in
 * tests/Fixtures/expected/<fixture>.php. Regenerate them on purpose with
 * UPDATE_SNAPSHOTS=1 composer test and review the git diff.
 */

function expectFrozen(string $name, array $actual): void
{
    $file = __DIR__ . '/../Fixtures/expected/' . $name . '.php';

    if (getenv('UPDATE_SNAPSHOTS') || ! file_exists($file)) {
        file_put_contents($file, "<?php\n\nreturn " . var_export($actual, true) . ";\n");
    }

    expect($actual)->toBe(require $file);
}

it('keeps the parsing result of', function (string $name) {
    expectFrozen($name, Capture::run(email($name)));
})->with(fixtureNames());

it('parses LF and CRLF line endings the same way', function (string $name) {
    $lf = email($name);
    $crlf = str_replace("\n", "\r\n", $lf);

    expect(Capture::run($crlf))->toBe(Capture::run($lf));
})->with(['dsn-postfix-hard', 'exim-failed-recipient', 'fbl-arf', 'qmail-plain']);

it('keeps the beacon extraction', function () {
    $handler = new class () extends BounceHandler {
        protected $webBeaconPreg1 = '/open\.php\?u=([\w-]+)/';
        protected $xHeaderSearch1 = 'X-Campaign-Id';
    };

    expectFrozen('beacons', Capture::run(email('fbl-arf'), $handler));
});

it('resets its state between parses', function () {
    $handler = new BounceHandler();
    $handler->parse(email('fbl-arf'));

    expect(Capture::run(email('regular'), $handler))->toBe(Capture::run(email('regular')));
});
