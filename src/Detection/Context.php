<?php

namespace Xaamin\MailBounce\Detection;

use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Rules\Rules;
use Xaamin\MailBounce\Support\BounceText;
use Xaamin\MailBounce\Support\Macroable;

/**
 * What the parsers know about the message being analyzed: the rules in use
 * and the (memoized) answers of the detectors.
 */
final class Context
{
    use Macroable;

    private ?bool $bounce = null;

    private ?FeedbackLoop $feedbackLoop = null;

    private ?bool $autoReply = null;

    private ?StatusTextMatcher $matcher = null;

    public function __construct(
        public readonly Message $message,
        public readonly Rules $rules,
    ) {
    }

    public function looksLikeBounce(): bool
    {
        return $this->bounce ??= (new BounceDetector($this->rules))->matches($this->message);
    }

    public function feedbackLoop(): FeedbackLoop
    {
        return $this->feedbackLoop ??= FeedbackLoop::detect($this->message);
    }

    public function looksLikeFeedbackLoop(): bool
    {
        return $this->feedbackLoop()->matches;
    }

    /**
     * Automatic reply that is neither a bounce nor a complaint.
     */
    public function looksLikeAutoReply(): bool
    {
        return $this->autoReply ??= ! $this->looksLikeBounce()
            && ! $this->looksLikeFeedbackLoop()
            && (new AutoReplyDetector($this->rules))->matches($this->message);
    }

    /**
     * Type suggested by the detectors before any parser runs.
     */
    public function detectedType(): MessageType
    {
        return match (true) {
            $this->looksLikeBounce() => MessageType::Bounce,
            $this->looksLikeFeedbackLoop() => MessageType::Complaint,
            default => MessageType::Unknown,
        };
    }

    /**
     * Best status code for a recipient, read from the human readable text.
     */
    public function statusFromText(string $recipient): string
    {
        $this->matcher ??= new StatusTextMatcher(
            $this->rules,
            explode("\r\n", BounceText::withoutOriginalMessage($this->message->body()))
        );

        return $this->matcher->find($recipient);
    }
}
