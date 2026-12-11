<?php

use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\MailBounce;

it('classifies each kind of message', function (string $fixture, MessageType $type, string $recipient, ?string $status, ?Action $action) {
    $result = MailBounce::analyze(email($fixture));

    expect($result->type)->toBe($type)
        ->and($result->recipient())->toBe($recipient)
        ->and($result->status() === null ? null : (string) $result->status())->toBe($status)
        ->and($result->action())->toBe($action);
})->with([
    'postfix hard bounce' => ['dsn-postfix-hard', MessageType::Bounce, 'nobody@example.net', '5.1.1', Action::Failed],
    'postfix mailbox full' => ['dsn-postfix-soft', MessageType::Bounce, 'full@example.net', '4.2.2', Action::Failed],
    'temporary diagnostic' => ['dsn-diagnostic-transient', MessageType::Bounce, 'busy@example.net', '4.3.0', Action::Transient],
    'original recipient wins' => ['dsn-original-recipient', MessageType::Bounce, 'alias@example.net', '5.1.1', Action::Failed],
    'microsoft 3 digit detail' => ['dsn-microsoft-3digit', MessageType::Bounce, 'group@example.net', '5.7.133', Action::Failed],
    'office 365 not found' => ['dsn-o365-not-found', MessageType::Bounce, 'unknown@example.net', '5.1.10', Action::Failed],
    'exchange multipart/mixed' => ['exchange-multipart-mixed', MessageType::Bounce, 'former@example.net', '5.1.1', Action::Failed],
    'delay warning' => ['dsn-delayed', MessageType::Delayed, 'slow@example.net', '4.4.1', Action::Delayed],
    'delivery report' => ['dsn-delivered', MessageType::Delivered, 'happy@example.net', '2.0.0', Action::Delivered],
    'exim' => ['exim-failed-recipient', MessageType::Bounce, 'missing@example.net', '5.1.1', Action::Failed],
    'gmail without dsn' => ['gmail-multipart-text', MessageType::Bounce, 'doesnotexist@example.net', '5.1.1', Action::Failed],
    'gmail dmarc' => ['gmail-dmarc', MessageType::Bounce, 'strict@example.net', '5.7.26', Action::Failed],
    'qmail' => ['qmail-plain', MessageType::Bounce, 'nomailbox@example.net', '5.1.1', Action::Failed],
    'yahoo' => ['yahoo-554', MessageType::Bounce, 'gone@example.net', '5.1.1', Action::Failed],
    'sendmail with original' => ['sendmail-with-original', MessageType::Bounce, 'deleted@example.net', '5.2.0', Action::Failed],
    'uppercase daemon' => ['uppercase-daemon-unknown-subject', MessageType::Bounce, 'BIGMAILBOX@EXAMPLE.NET', '5.3.4', Action::Failed],
    'mailbox full text' => ['plain-mailbox-full', MessageType::Bounce, 'stuffed@example.net', '4.2.2', Action::Transient],
    'bounce without recipient' => ['plain-no-recipient', MessageType::Bounce, '', null, null],
    'arf complaint' => ['fbl-arf', MessageType::Complaint, 'complainer@example.org', '5.7.1', Action::Failed],
    'arf redacted recipient' => ['fbl-arf-redacted', MessageType::Complaint, 'real.user@example.org', '5.7.1', Action::Failed],
    'arf without rcpt-to' => ['fbl-arf-named-to', MessageType::Complaint, 'jane@example.org', '5.7.1', Action::Failed],
    'hotmail complaint' => ['fbl-hotmail-header', MessageType::Complaint, 'hotuser@hotmail.example.com', '5.7.1', Action::Failed],
    'out of office' => ['vacation', MessageType::AutoReply, 'boss@example.net', null, Action::AutoReply],
    'auto-submitted header' => ['autoreply-header', MessageType::AutoReply, 'responder@example.net', null, Action::AutoReply],
    'x-autoreply header' => ['autoreply-x-autoreply', MessageType::AutoReply, 'support@example.net', null, Action::AutoReply],
    'precedence auto_reply' => ['precedence-auto-reply', MessageType::AutoReply, 'bot@example.net', null, Action::AutoReply],
    'encoded spanish subject' => ['autoreply-outlook-es', MessageType::AutoReply, 'ana@example.net', null, Action::AutoReply],
    'auto-reply without return-path' => ['autoreply-no-return-path', MessageType::AutoReply, 'responder@example.net', null, Action::AutoReply],
    'person' => ['regular', MessageType::Unknown, '', null, null],
]);

it('reports every recipient', function () {
    $recipients = MailBounce::analyze(email('dsn-multiple-recipients'))->recipients;

    expect(array_map(fn ($r) => [$r->email, (string) $r->status], $recipients))->toBe([
        ['first@example.net', '5.1.1'],
        ['second@example.org', '5.4.4'],
    ]);
});

it('finds the status of each exim recipient', function () {
    $recipients = MailBounce::analyze(email('exim-repeated-headers'))->recipients;

    expect(array_map(fn ($r) => [$r->email, (string) $r->status], $recipients))->toBe([
        ['one@example.net', '4.2.2'],
        ['two@example.net', '5.2.1'],
    ]);
});

it('ignores the addresses of the copied original message', function () {
    $emails = array_map(fn ($r) => $r->email, MailBounce::analyze(email('sendmail-with-original'))->recipients);

    expect($emails)->toBe(['deleted@example.net']);
});

it('tells hard and soft bounces apart', function () {
    expect(MailBounce::analyze(email('dsn-postfix-hard')))
        ->isHardBounce()->toBeTrue()
        ->isSoftBounce()->toBeFalse();

    expect(MailBounce::analyze(email('dsn-postfix-soft')))
        ->isHardBounce()->toBeFalse()
        ->isSoftBounce()->toBeTrue();

    expect(MailBounce::analyze(email('dsn-delayed')))
        ->isBounce()->toBeFalse()
        ->isDelayed()->toBeTrue()
        ->isSoftBounce()->toBeTrue();

    foreach (['vacation', 'regular', 'dsn-delivered', 'fbl-arf'] as $fixture) {
        expect(MailBounce::analyze(email($fixture)))
            ->isHardBounce()->toBeFalse()
            ->isSoftBounce()->toBeFalse();
    }
});

it('exposes the diagnostic and the meaning of the status', function () {
    $recipient = MailBounce::analyze(email('dsn-postfix-hard'))->first();

    expect($recipient->diagnostic->type)->toBe('smtp')
        ->and($recipient->diagnostic->text)->toStartWith('550 5.1.1 <nobody@example.net>: Recipient address rejected')
        ->and($recipient->description->title())->toBe('Bad destination mailbox address')
        ->and($recipient->description->class['title'])->toBe('Permanent Failure');
});

it('exposes the feedback report', function () {
    $result = MailBounce::analyze(email('fbl-arf'));

    expect($result->subject)->toBe('Weekly deals')
        ->and($result->feedbackType())->toBe('abuse')
        ->and($result->feedback->userAgent())->toBe('ExampleFBL/1.0')
        ->and($result->feedback->originalMailFrom())->toBe('bounces@example.com')
        ->and($result->feedback->originalRecipient())->toBe('complainer@example.org')
        ->and($result->feedback->sourceIp())->toBe('192.0.2.25')
        ->and($result->feedback->receivedDate())->toBe('Mon, 7 Dec 2026 09:00:00 -0600')
        ->and($result->feedback->get('Reported-Domain'))->toBe('example.com');
});

it('decodes folded encoded subjects', function () {
    expect(MailBounce::analyze(email('autoreply-outlook-es'))->subject)
        ->toBe('Respuesta automática: Factura de diciembre');
});

it('serializes to an array', function () {
    $array = MailBounce::analyze(email('dsn-postfix-soft'))->toArray();

    expect($array['type'])->toBe('bounce')
        ->and($array['recipients'][0])->toMatchArray([
            'recipient' => 'full@example.net',
            'status' => '4.2.2',
            'action' => 'failed',
        ])
        ->and($array['recipients'][0]['messages']['subcode']['title'])->toBe('Mailbox full');
});
