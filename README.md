# Mail bounce parser

Parses the emails that come back after you send mail and tells you what happened: hard and soft bounces (DSN, RFC 3464, and the non-standard formats of Exim, qmail, Gmail, Yahoo, Microsoft 365...), delay warnings, delivery reports, spam complaints from feedback loops (ARF, RFC 5965) and automatic replies (RFC 3834).

Rules, parsers and result objects can be extended at runtime, Laravel style.

## Installation

```bash
composer require xaamin/mail-bounce
```

Requires PHP 8.1+ and `ext-iconv`.

## Usage

Pass the raw email (headers and body, as read from IMAP, a pipe or a webhook):

```php
use Xaamin\MailBounce\MailBounce;

$result = MailBounce::analyze($rawEmail);

if ($result->isHardBounce()) {
    $this->suppress($result->recipient());
}
```

### What the message is

`$result->type` is a `Xaamin\MailBounce\Enums\MessageType`:

| Type        | Meaning                                                        | Helper            |
|-------------|----------------------------------------------------------------|-------------------|
| `Bounce`    | Delivery failed for at least one recipient                     | `isBounce()`      |
| `Delayed`   | Delivery is delayed and still being retried (DSN warning)      | `isDelayed()`     |
| `Delivered` | Positive delivery report (DSN delivered / relayed / expanded)  | `isDelivered()`   |
| `Complaint` | Spam / abuse complaint from a feedback loop                    | `isComplaint()`   |
| `AutoReply` | Vacation, out of office or auto-responder reply                | `isAutoReply()`   |
| `Unknown`   | Anything else, e.g. a person's reply                           |                   |

`isHardBounce()` is true for a bounce where some recipient failed permanently; `isSoftBounce()` for a bounce or delay where every failure is temporary (mailbox full, greylisting, timeouts...).

### Who it is about

```php
foreach ($result->recipients as $recipient) {
    $recipient->email;                     // "nobody@example.net"
    $recipient->action;                    // Action::Failed, Transient, Delayed, Delivered, AutoReply...
    $recipient->status;                    // StatusCode 5.1.1 (null for auto-replies)
    $recipient->status->isPermanent();     // true
    $recipient->diagnostic?->text;         // "550 5.1.1 <nobody@example.net>: User unknown"
    $recipient->description?->title();    // "Bad destination mailbox address"
    $recipient->isHardBounce();
    $recipient->isSoftBounce();
}

// Shortcuts for the first recipient
$result->recipient();   // "nobody@example.net"
$result->status();      // StatusCode|null
$result->action();      // Action|null
```

When the bounce has no machine readable report, the status is read from the text next to the address. If nothing is recognised, the status is `5.5.0`.

### Complaints

```php
$result = MailBounce::analyze($arfReport);

$result->isComplaint();                   // true
$result->recipient();                     // the address that complained
$result->feedbackType();                  // "abuse", "fraud", ...
$result->feedback->originalMailFrom();
$result->feedback->sourceIp();
$result->feedback->get('Reported-Domain');
```

### Serializing

```php
$result->toArray();   // type, subject, recipients (with status descriptions), feedback, beacons
```

## Beacons

Plant an identifier in the emails you send (a header or a tracking URL) and read it back from bounces and complaints, even when the provider redacts the recipient:

```php
MailBounce::beacon('user', header: 'X-User-Id');
MailBounce::beacon('campaign', pattern: '/open\.php\?c=([\w-]+)/');

$result = MailBounce::analyze($raw);
$result->beacon('user');       // "123" or null
```

## Extending

Additions apply to every later `MailBounce::analyze()` call. Register them once, e.g. in a service provider.

### Rules

Patterns are PCRE fragments without delimiters, matched case-insensitively.

```php
// Subjects (anchored at the start) that mark a bounce
MailBounce::bounceSubject('rapport de non-remise', 'olevererbart');

// Body texts and the status they mean; checked before the built-in texts.
// Use "x" to take the code from the first capture group.
MailBounce::bounceText('mailbox has been retired', '5.1.6');
MailBounce::bounceText('codigo ([45]\.\d\.\d{1,3})', 'x');

// Subjects that mark an automatic reply
MailBounce::autoReplySubject('automatiskt svar');

// Titles for status codes and mappings for plain SMTP replies
MailBounce::statusCode('5.7.509', 'Access denied, sending domain does not pass DMARC');
MailBounce::smtpCode('571', '5.7.1');

// Back to the built-in rules
MailBounce::flush();
```

### Parsers

Parsers run in order and the first one that supports the message fills the result. Custom parsers run before the built-in ones unless you place them with `before:` or `after:`.

```php
use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Parsers\Parser;
use Xaamin\MailBounce\Result\ResultBuilder;

final class AcmeRelayParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $message->headers()->has('X-Acme-Bounce');
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        $result->type(MessageType::Bounce)
            ->addRecipient($message->header('X-Acme-Bounce'), '5.1.1', Action::Failed);
    }
}

MailBounce::extend(new AcmeRelayParser());
MailBounce::extend(new AcmeRelayParser(), after: \Xaamin\MailBounce\Parsers\FeedbackLoopParser::class);
```

A closure works too; return `false` to let the next parser handle the message:

```php
MailBounce::extend(function (Message $message, Context $context, ResultBuilder $result) {
    if (! str_contains($message->subject(), 'ACME delivery report')) {
        return false;
    }

    $result->type(MessageType::Bounce);

    foreach ($context->message->deliveryStatus()->perRecipient as $fields) {
        // ...
    }
});
```

`Context` gives parsers the detectors (`looksLikeBounce()`, `looksLikeFeedbackLoop()`, `looksLikeAutoReply()`) and `statusFromText($email)`. `Message` gives the headers, body and MIME parts (`firstPart()`, `reportPart()`, `returnedPart()`, `deliveryStatus()`).

Built-in parsers, in order: `FeedbackLoopParser`, `DeliveryStatusParser`, `EximParser`, `AutoReplyParser`, `MultipartBounceParser`, `PlainTextBounceParser`. Remove one with `MailBounce::rules()->removeParser(EximParser::class)`.

### Macros

`MailBounce`, `Result`, `Recipient`, `Message` and `Context` are macroable:

```php
use Xaamin\MailBounce\Result\Result;

Result::macro('shouldSuppress', function () {
    return $this->isHardBounce() || $this->isComplaint();
});

MailBounce::analyze($raw)->shouldSuppress();

MailBounce::macro('suppressible', fn (string $raw) => static::analyze($raw)->shouldSuppress());
MailBounce::suppressible($raw);
```

`mixin($object)` registers every method of an object that returns a closure, and `flushMacros()` removes them.

### Isolated rule sets

To avoid global state (tests, multi-tenant apps), build an analyzer with its own rules:

```php
use Xaamin\MailBounce\Analyzer;
use Xaamin\MailBounce\Rules\Rules;

$analyzer = new Analyzer(
    Rules::defaults()
        ->addBounceSubject('rapport de non-remise')
        ->addParser(new AcmeRelayParser())
);

$analyzer->analyze($raw);
```

## Testing

```bash
composer test
```

`tests/Characterization` keeps a snapshot per email in `tests/Fixtures/emails`. After an intended change, regenerate them with `UPDATE_SNAPSHOTS=1 composer test` and review the diff.

## Credits

Based on [PHP Bounce Handler](https://github.com/cfortune/PHP-Bounce-Handler) by Chris Fortune.

## License

MIT
