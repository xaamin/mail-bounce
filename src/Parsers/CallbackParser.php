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

    private bool $handled = false;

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

        // Without a supports() closure, try parsing on a scratch builder
        $scratch = new ResultBuilder($context->detectedType(), $message->subject());
        $this->handled = ($this->parse)($message, $context, $scratch) !== false;

        return $this->handled;
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        ($this->parse)($message, $context, $result);
    }
}
