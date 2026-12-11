<?php

namespace Xaamin\MailBounce;

use Closure;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Parsers\Parser;
use Xaamin\MailBounce\Result\Result;
use Xaamin\MailBounce\Rules\Beacon;
use Xaamin\MailBounce\Rules\Rules;
use Xaamin\MailBounce\Support\Macroable;

/**
 * Entry point. Analyzes emails with a global rule set that can be extended
 * at runtime, Laravel style:
 *
 *     MailBounce::bounceText('mailbox is disabled', '5.2.1');
 *     $result = MailBounce::analyze($raw);
 *
 * For an isolated rule set use `new Analyzer(Rules::defaults()->...)`.
 */
final class MailBounce
{
    use Macroable;

    private static ?Rules $rules = null;

    public static function analyze(string|Message $email): Result
    {
        return (new Analyzer(self::rules()))->analyze($email);
    }

    /**
     * The global rule set used by analyze().
     */
    public static function rules(): Rules
    {
        return self::$rules ??= Rules::defaults();
    }

    /**
     * Restores the built-in rules (and drops macros).
     */
    public static function flush(): void
    {
        self::$rules = null;
        self::flushMacros();
    }

    /**
     * Subject pattern (anchored at the start) that marks a bounce.
     */
    public static function bounceSubject(string ...$patterns): void
    {
        foreach ($patterns as $pattern) {
            self::rules()->addBounceSubject($pattern);
        }
    }

    /**
     * Body text and the status code it means; checked before the built-in texts.
     * Use "x" as code to take it from the first capture group of the pattern.
     */
    public static function bounceText(string $pattern, string $status): void
    {
        self::rules()->addBounceText($pattern, $status);
    }

    /**
     * Subject pattern that marks an automatic reply.
     */
    public static function autoReplySubject(string ...$patterns): void
    {
        foreach ($patterns as $pattern) {
            self::rules()->addAutoReplySubject($pattern);
        }
    }

    /**
     * Adds or replaces the title and description of an enhanced status code.
     */
    public static function statusCode(string $code, string $title, string $description = ''): void
    {
        self::rules()->addStatusCode($code, $title, $description);
    }

    /**
     * Maps a basic SMTP reply code (e.g. 554) to an enhanced status code.
     */
    public static function smtpCode(string $smtpCode, string $status): void
    {
        self::rules()->addSmtpCode($smtpCode, $status);
    }

    /**
     * Registers a parser; by default it runs before the built-in ones.
     *
     * @param class-string<Parser>|null $before
     * @param class-string<Parser>|null $after
     */
    public static function extend(Parser|Closure $parser, ?string $before = null, ?string $after = null): void
    {
        self::rules()->addParser($parser, $before, $after);
    }

    /**
     * Extracts an identifier you planted in your emails from a header and/or a
     * body pattern; read it with $result->beacon($name).
     */
    public static function beacon(string $name, ?string $header = null, ?string $pattern = null): void
    {
        self::rules()->addBeacon(new Beacon($name, $header, $pattern));
    }
}
