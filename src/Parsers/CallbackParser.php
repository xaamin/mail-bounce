<?php

namespace Xaamin\MailBounce\Parsers;

use Closure;
use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\ResultBuilder;

/**
 * Wraps closures as a parser. The parse closure receives
 * (Message, Context, ResultBuilder); returning false hands the message over
 * to the next parser.
 */
final class CallbackParser implements Parser
{
    private ?Closure $supports;

    private ?ResultBuilder $attempt = null;

    public function __construct(
        private readonly Closure $parse,
        ?Closure $supports = null,
    ) {
        $this->supports = $supports;
    }

    public function supports(Message $message, Context $context): bool
    {
        if ($this->supports !== null) {
            return (bool) ($this->supports)($message, $context);
        }

        // Without a supports() closure, run it once on a scratch builder and
        // keep that outcome for parse()
        $attempt = new ResultBuilder($context->detectedType(), $message->subject());
        $this->attempt = ($this->parse)($message, $context, $attempt) !== false ? $attempt : null;

        return $this->attempt !== null;
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        if ($this->attempt !== null) {
            $result->replaceWith($this->attempt);
            $this->attempt = null;

            return;
        }

        ($this->parse)($message, $context, $result);
    }
}
