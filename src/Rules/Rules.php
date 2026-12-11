<?php

namespace Xaamin\MailBounce\Rules;

use Closure;
use InvalidArgumentException;
use Xaamin\MailBounce\Parsers\AutoReplyParser;
use Xaamin\MailBounce\Parsers\CallbackParser;
use Xaamin\MailBounce\Parsers\DeliveryStatusParser;
use Xaamin\MailBounce\Parsers\EximParser;
use Xaamin\MailBounce\Parsers\FeedbackLoopParser;
use Xaamin\MailBounce\Parsers\MultipartBounceParser;
use Xaamin\MailBounce\Parsers\Parser;
use Xaamin\MailBounce\Parsers\PlainTextBounceParser;
use Xaamin\MailBounce\Parsers\VacationParser;
use Xaamin\MailBounce\Rules\Data\AutoReplySubjects;
use Xaamin\MailBounce\Rules\Data\BounceSubjects;
use Xaamin\MailBounce\Rules\Data\BounceTexts;
use Xaamin\MailBounce\Status\SmtpCodeMap;
use Xaamin\MailBounce\Status\StatusCatalog;

/**
 * Everything the analyzer uses to recognise and classify messages: subject
 * and text patterns, status codes, parsers and beacons. Patterns are PCRE
 * fragments without delimiters, matched case-insensitively.
 */
final class Rules
{
    /**
     * @param list<string> $bounceSubjects
     * @param array<string, string> $bounceTexts pattern => status code ("x" = use the first capture group)
     * @param list<string> $autoReplySubjects
     * @param list<Parser> $parsers
     * @param array<string, Beacon> $beacons
     */
    public function __construct(
        private array $bounceSubjects,
        private array $bounceTexts,
        private array $autoReplySubjects,
        private StatusCatalog $statuses,
        private SmtpCodeMap $smtpCodes,
        private array $parsers,
        private array $beacons = [],
    ) {
    }

    public static function defaults(): self
    {
        return new self(
            BounceSubjects::all(),
            BounceTexts::all(),
            AutoReplySubjects::all(),
            StatusCatalog::defaults(),
            SmtpCodeMap::defaults(),
            [
                new FeedbackLoopParser(),
                new VacationParser(),
                new AutoReplyParser(),
                new DeliveryStatusParser(),
                new EximParser(),
                new MultipartBounceParser(),
                new PlainTextBounceParser(),
            ],
        );
    }

    public function __clone()
    {
        $this->statuses = clone $this->statuses;
        $this->smtpCodes = clone $this->smtpCodes;
    }

    /**
     * Subject pattern (anchored at the start) that marks a message as a bounce.
     */
    public function addBounceSubject(string $pattern): self
    {
        $this->bounceSubjects[] = $pattern;

        return $this;
    }

    /**
     * Body text pattern and the status code it means. Added patterns are
     * checked before the built-in ones. Use "x" as code to take it from the
     * first capture group.
     */
    public function addBounceText(string $pattern, string $status): self
    {
        $this->bounceTexts = [$pattern => $status] + $this->bounceTexts;

        return $this;
    }

    /**
     * Subject pattern that marks a message as an automatic reply.
     */
    public function addAutoReplySubject(string $pattern): self
    {
        $this->autoReplySubjects[] = $pattern;

        return $this;
    }

    public function addStatusCode(string $code, string $title, string $description = ''): self
    {
        $this->statuses->add($code, $title, $description);

        return $this;
    }

    public function addSmtpCode(string $smtpCode, string $status): self
    {
        $this->smtpCodes->add($smtpCode, $status);

        return $this;
    }

    /**
     * Registers a parser. By default it runs before every built-in parser;
     * pass a parser class in $before or $after to place it elsewhere.
     *
     * @param Parser|Closure $parser a Parser, or a closure receiving (Message, Context, ResultBuilder)
     *                               that returns false when the message is not its business
     * @param class-string<Parser>|null $before
     * @param class-string<Parser>|null $after
     */
    public function addParser(Parser|Closure $parser, ?string $before = null, ?string $after = null): self
    {
        if ($parser instanceof Closure) {
            $parser = new CallbackParser($parser);
        }

        if ($before === null && $after === null) {
            array_unshift($this->parsers, $parser);

            return $this;
        }

        $target = $before ?? $after;

        foreach ($this->parsers as $index => $existing) {
            if ($existing instanceof $target) {
                array_splice($this->parsers, $before !== null ? $index : $index + 1, 0, [$parser]);

                return $this;
            }
        }

        throw new InvalidArgumentException("Parser [{$target}] is not registered.");
    }

    /**
     * Removes the registered parsers of the given class.
     *
     * @param class-string<Parser> $class
     */
    public function removeParser(string $class): self
    {
        $this->parsers = array_values(array_filter(
            $this->parsers,
            fn (Parser $parser) => ! $parser instanceof $class
        ));

        return $this;
    }

    public function addBeacon(Beacon $beacon): self
    {
        $this->beacons[$beacon->name] = $beacon;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function bounceSubjects(): array
    {
        return $this->bounceSubjects;
    }

    /**
     * @return array<string, string>
     */
    public function bounceTexts(): array
    {
        return $this->bounceTexts;
    }

    /**
     * @return list<string>
     */
    public function autoReplySubjects(): array
    {
        return $this->autoReplySubjects;
    }

    public function statuses(): StatusCatalog
    {
        return $this->statuses;
    }

    public function smtpCodes(): SmtpCodeMap
    {
        return $this->smtpCodes;
    }

    /**
     * @return list<Parser>
     */
    public function parsers(): array
    {
        return $this->parsers;
    }

    /**
     * @return array<string, Beacon>
     */
    public function beacons(): array
    {
        return $this->beacons;
    }
}
