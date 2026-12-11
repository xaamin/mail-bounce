<?php

use Xaamin\MailBounce\Analyzer;
use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\MailBounce;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Parsers\DeliveryStatusParser;
use Xaamin\MailBounce\Parsers\FeedbackLoopParser;
use Xaamin\MailBounce\Parsers\Parser;
use Xaamin\MailBounce\Result\Recipient;
use Xaamin\MailBounce\Result\Result;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Rules\Rules;

$customBounce = <<<'EOF'
    From: robot@example.org
    To: sender@example.com
    Subject: Rapport de non-livraison

    <lost@example.net>
    Boite aux lettres supprimee
    EOF;

describe('macros', function () {
    it('adds methods to results', function () {
        Result::macro('recipientDomain', fn () => substr(strrchr($this->recipient(), '@'), 1));

        expect(MailBounce::analyze(email('dsn-postfix-hard'))->recipientDomain())->toBe('example.net');
    });

    it('adds methods to recipients and messages', function () {
        Recipient::macro('localPart', fn () => strstr($this->email, '@', true));
        Message::macro('isFromPostfix', fn () => str_contains((string) $this->header('Received'), 'Postfix'));

        expect(MailBounce::analyze(email('dsn-postfix-hard'))->first()->localPart())->toBe('nobody')
            ->and(Message::fromString(email('dsn-postfix-hard'))->isFromPostfix())->toBeTrue();
    });

    it('adds static methods to the facade', function () {
        MailBounce::macro('isHardBounce', fn (string $raw) => static::analyze($raw)->isHardBounce());

        expect(MailBounce::isHardBounce(email('dsn-postfix-hard')))->toBeTrue()
            ->and(MailBounce::isHardBounce(email('regular')))->toBeFalse();
    });

    it('registers mixins', function () {
        Result::mixin(new class () {
            public function shouldUnsubscribe()
            {
                return fn () => $this->isHardBounce() || $this->isComplaint();
            }
        });

        expect(MailBounce::analyze(email('fbl-arf'))->shouldUnsubscribe())->toBeTrue()
            ->and(MailBounce::analyze(email('regular'))->shouldUnsubscribe())->toBeFalse();
    });

    it('fails on unknown methods', function () {
        MailBounce::analyze(email('regular'))->nope();
    })->throws(BadMethodCallException::class, 'Method Xaamin\MailBounce\Result\Result::nope does not exist.');
});

describe('rules', function () use ($customBounce) {
    it('recognises new bounce subjects and texts', function () use ($customBounce) {
        expect(MailBounce::analyze($customBounce)->isBounce())->toBeFalse();

        MailBounce::bounceSubject('rapport de non-livraison');
        MailBounce::bounceText('boite aux lettres supprimee', '5.1.1');

        $result = MailBounce::analyze($customBounce);

        expect($result->isBounce())->toBeTrue()
            ->and($result->recipient())->toBe('lost@example.net')
            ->and((string) $result->status())->toBe('5.1.1')
            ->and($result->action())->toBe(Action::Failed);
    });

    it('checks added texts before the built-in ones', function () {
        MailBounce::bounceText('Mailbox full', '5.2.2');

        expect((string) MailBounce::analyze(email('plain-mailbox-full'))->status())->toBe('5.2.2');
    });

    it('takes the code from the first capture group when the code is "x"', function () use ($customBounce) {
        MailBounce::bounceSubject('rapport de non-livraison');
        MailBounce::bounceText('supprimee', 'x');
        MailBounce::bounceText('Boite aux lettres (\d\.\d\.\d)?', 'x');

        expect((string) MailBounce::analyze(str_replace('Boite', 'Boite aux lettres 5.2.1 Boite', $customBounce))->status())
            ->toBe('5.2.1');
    });

    it('recognises new auto-reply subjects', function () {
        $raw = "Return-Path: <me@example.net>\nFrom: me@example.net\nSubject: Automatiskt svar: Hej\n\nHej";

        expect(MailBounce::analyze($raw)->type)->toBe(MessageType::Unknown);

        MailBounce::autoReplySubject('^automatiskt svar');

        expect(MailBounce::analyze($raw)->type)->toBe(MessageType::AutoReply)
            ->and(MailBounce::analyze($raw)->first()->action)->toBe(Action::AutoReply);
    });

    it('describes new status codes', function () {
        MailBounce::statusCode('5.1.10', 'Recipient not found', 'Microsoft: the address does not exist.');

        $description = MailBounce::rules()->statuses()->describe('5.1.10');

        expect($description->title())->toBe('Recipient not found')
            ->and($description->description())->toBe('Microsoft: the address does not exist.');
    });

    it('maps new SMTP reply codes', function () {
        $raw = "From: postmaster@example.org\nSubject: Undeliverable\n\n<x@example.net>\n: 571 blocked";

        expect((string) MailBounce::analyze($raw)->status())->toBe('5.5.0');

        MailBounce::smtpCode('571', '5.7.1');

        expect((string) MailBounce::analyze($raw)->status())->toBe('5.7.1');
    });

    it('restores the defaults on flush', function () use ($customBounce) {
        MailBounce::bounceSubject('rapport de non-livraison');
        MailBounce::flush();

        expect(MailBounce::analyze($customBounce)->isBounce())->toBeFalse();
    });

    it('keeps isolated analyzers apart from the global rules', function () use ($customBounce) {
        $rules = Rules::defaults()->addBounceSubject('rapport de non-livraison');

        expect((new Analyzer($rules))->analyze($customBounce)->isBounce())->toBeTrue()
            ->and(MailBounce::analyze($customBounce)->isBounce())->toBeFalse()
            ->and((new Analyzer(Rules::defaults()))->analyze($customBounce)->isBounce())->toBeFalse();
    });

    it('does not share catalogs between cloned rule sets', function () {
        $base = Rules::defaults();
        $copy = (clone $base)->addStatusCode('5.9.9', 'Custom');

        expect($copy->statuses()->has('5.9.9'))->toBeTrue()
            ->and($base->statuses()->has('5.9.9'))->toBeFalse();
    });
});

describe('parsers', function () {
    it('runs custom parsers before the built-in ones', function () {
        MailBounce::extend(new class () implements Parser {
            public function supports(Message $message, Context $context): bool
            {
                return $message->headers()->has('X-Acme-Bounce');
            }

            public function parse(Message $message, Context $context, ResultBuilder $result): void
            {
                $result->type(MessageType::Bounce)
                    ->addRecipient((string) $message->header('X-Acme-Bounce'), '5.1.1', Action::Failed);
            }
        });

        $result = MailBounce::analyze("From: acme@example.org\nX-Acme-Bounce: gone@example.net\nSubject: hi\n\nbody");

        expect($result->isBounce())->toBeTrue()
            ->and($result->recipient())->toBe('gone@example.net')
            ->and($result->isHardBounce())->toBeTrue();
    });

    it('accepts closures that hand over messages they do not handle', function () {
        MailBounce::extend(function (Message $message, Context $context, ResultBuilder $result) {
            if (! $message->headers()->has('X-Acme-Bounce')) {
                return false;
            }

            $result->type(MessageType::Bounce)->addRecipient('closure@example.net', '4.2.2', Action::Transient);
        });

        expect(MailBounce::analyze("X-Acme-Bounce: 1\nSubject: x\n\nbody")->recipient())->toBe('closure@example.net')
            ->and(MailBounce::analyze(email('dsn-postfix-hard'))->recipient())->toBe('nobody@example.net');
    });

    it('runs closures once per message', function () {
        $calls = 0;

        MailBounce::extend(function (Message $m, Context $c, ResultBuilder $r) use (&$calls) {
            $calls++;
            $r->type(MessageType::Bounce)->addRecipient('once@example.net', '5.1.1', Action::Failed);
        });

        expect(MailBounce::analyze(email('regular'))->recipient())->toBe('once@example.net')
            ->and($calls)->toBe(1);
    });

    it('places parsers before or after a built-in one', function () {
        $marker = fn (string $email) => function (Message $m, Context $c, ResultBuilder $r) use ($email) {
            $r->addRecipient($email, '5.0.0', Action::Failed);
        };

        MailBounce::extend($marker('after@example.net'), after: FeedbackLoopParser::class);

        expect(MailBounce::analyze(email('fbl-arf'))->recipient())->toBe('complainer@example.org')
            ->and(MailBounce::analyze(email('dsn-postfix-hard'))->recipient())->toBe('after@example.net');

        MailBounce::flush();
        MailBounce::extend($marker('before@example.net'), before: DeliveryStatusParser::class);

        expect(MailBounce::analyze(email('exim-failed-recipient'))->recipient())->toBe('before@example.net');
    });

    it('removes built-in parsers', function () {
        MailBounce::rules()->removeParser(FeedbackLoopParser::class);

        expect(MailBounce::analyze(email('fbl-arf'))->feedback)->toBeNull();
    });

    it('fails when placing a parser next to one that is not registered', function () {
        MailBounce::rules()->removeParser(FeedbackLoopParser::class);
        MailBounce::extend(fn () => false, before: FeedbackLoopParser::class);
    })->throws(InvalidArgumentException::class);
});

describe('beacons', function () {
    it('extracts identifiers from headers and body', function () {
        MailBounce::beacon('campaign', header: 'X-Campaign-Id');
        MailBounce::beacon('user', pattern: '/open\.php\?u=([\w-]+)/');
        MailBounce::beacon('missing', header: 'X-Nope');

        $result = MailBounce::analyze(email('fbl-arf'));

        expect($result->beacon('campaign'))->toBe('cmp-42')
            ->and($result->beacon('user'))->toBe('user-777')
            ->and($result->beacon('missing'))->toBeNull()
            ->and($result->beacon('never-registered'))->toBeNull();
    });
});
