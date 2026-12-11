<?php

use Xaamin\MailBounce\Analyzer;
use Xaamin\MailBounce\Rules\Beacon;
use Xaamin\MailBounce\Rules\Rules;
use Xaamin\MailBounce\Tests\Characterization\Capture;

/*
 * Behaviour of the original BounceHandler, frozen before the OOP refactor.
 * Expected values live in tests/Fixtures/expected/<fixture>.php. When a
 * change is intended, regenerate them with UPDATE_SNAPSHOTS=1 composer test
 * and review the git diff.
 */

function expectFrozen(string $name, array $actual): void
{
    $file = __DIR__ . '/../Fixtures/expected/' . $name . '.php';

    if (getenv('UPDATE_SNAPSHOTS') || ! file_exists($file)) {
        file_put_contents($file, "<?php\n\nreturn " . var_export($actual, true) . ";\n");
    }

    expect(Capture::normalize($actual))->toBe(Capture::normalize(require $file));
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
    $rules = Rules::defaults()
        ->addBeacon(new Beacon('web', pattern: '/open\.php\?u=([\w-]+)/'))
        ->addBeacon(new Beacon('header', header: 'X-Campaign-Id'));

    expectFrozen('beacons', Capture::run(email('fbl-arf'), $rules));
});

it('does not keep state between analyses', function () {
    $analyzer = new Analyzer(Rules::defaults());
    $analyzer->analyze(email('fbl-arf'));

    expect($analyzer->analyze(email('regular')))->toEqual((new Analyzer(Rules::defaults()))->analyze(email('regular')));
});

it('emits no PHP warnings or deprecations', function (string $name) {
    set_error_handler(function (int $level, string $message) use ($name) {
        throw new ErrorException("{$name}: {$message}", 0, $level);
    });

    try {
        (new Analyzer(Rules::defaults()))->analyze(email($name));
    } finally {
        restore_error_handler();
    }

    expect(true)->toBeTrue();
})->with(fixtureNames());
