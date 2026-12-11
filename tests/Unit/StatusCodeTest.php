<?php

use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Status\StatusCatalog;
use Xaamin\MailBounce\Status\StatusCode;

it('parses enhanced status codes', function () {
    $code = StatusCode::fromString('5.7.133');

    expect($code->class)->toBe(5)
        ->and($code->subject)->toBe(7)
        ->and($code->detail)->toBe(133)
        ->and((string) $code)->toBe('5.7.133')
        ->and($code->isPermanent())->toBeTrue()
        ->and($code->action())->toBe(Action::Failed);

    expect(StatusCode::fromString('4.2.2'))->isTransient()->toBeTrue()
        ->and(StatusCode::fromString('2.0.0'))->isSuccess()->toBeTrue()
        ->and(StatusCode::fromString('2.0.0')->action())->toBe(Action::Success);
});

it('rejects anything that is not a status code', function (?string $value) {
    expect(StatusCode::fromString($value))->toBeNull();
})->with([null, '', '550', '3.1.1', '5.1', 'x', '5.1.1 user unknown']);

it('extracts status codes from text', function (string $text, string $code) {
    expect((string) StatusCode::extract($text))->toBe($code);
})->with([
    ['5.1.1', '5.1.1'],
    ['5.1.1 (user unknown)', '5.1.1'],
    ['smtp; 550 5.7.26 DMARC', '5.7.26'],
    ['511', '5.1.1'],
]);

it('compares codes', function () {
    expect(StatusCode::fromString('5.1.1')->equals('5.1.1'))->toBeTrue()
        ->and(StatusCode::fromString('5.1.1')->equals(StatusCode::fromString('5.1.2')))->toBeFalse();
});

it('describes codes from the IANA registry', function () {
    $catalog = StatusCatalog::defaults();

    expect($catalog->describe('5.7.26')->title())->toBe('Multiple authentication checks failed')
        ->and($catalog->describe('5.7.30')->title())->toBe('REQUIRETLS support required')
        ->and($catalog->describe('4.9.99')->title())->toBe('Persistent Transient Failure')
        ->and($catalog->describe('4.9.99')->detail)->toBeNull();
});
