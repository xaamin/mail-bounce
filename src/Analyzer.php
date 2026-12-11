<?php

namespace Xaamin\MailBounce;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\Result;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Rules\Rules;

/**
 * Runs the parsers of a rule set over an email.
 */
final class Analyzer
{
    public function __construct(private readonly Rules $rules)
    {
    }

    public function analyze(string|Message $email): Result
    {
        $message = $email instanceof Message ? $email : Message::fromString($email);
        $context = new Context($message, $this->rules);
        $result = new ResultBuilder($context->detectedType(), $message->subject());

        foreach ($this->rules->parsers() as $parser) {
            if ($parser->supports($message, $context)) {
                $parser->parse($message, $context, $result);

                break;
            }
        }

        foreach ($this->rules->beacons() as $beacon) {
            $result->beacon($beacon->name, $beacon->find($message));
        }

        return $result->build($this->rules->statuses());
    }

    public function rules(): Rules
    {
        return $this->rules;
    }
}
