<?php

namespace Xaamin\MailBounce\Result;

use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Status\StatusCode;
use Xaamin\MailBounce\Support\Macroable;

/**
 * What an analyzed email turned out to be and who it is about.
 */
final class Result
{
    use Macroable;

    /**
     * @param list<Recipient> $recipients
     * @param array<string, string|null> $beacons
     */
    public function __construct(
        public readonly MessageType $type,
        public readonly array $recipients,
        public readonly string $subject,
        public readonly ?FeedbackReport $feedback = null,
        public readonly array $beacons = [],
    ) {
    }

    public function isBounce(): bool
    {
        return $this->type === MessageType::Bounce;
    }

    public function isComplaint(): bool
    {
        return $this->type === MessageType::Complaint;
    }

    public function isAutoReply(): bool
    {
        return $this->type === MessageType::AutoReply;
    }

    public function isDelayed(): bool
    {
        return $this->type === MessageType::Delayed;
    }

    public function isDelivered(): bool
    {
        return $this->type === MessageType::Delivered;
    }

    /**
     * A bounce where some recipient failed permanently.
     */
    public function isHardBounce(): bool
    {
        if (! $this->isBounce()) {
            return false;
        }

        foreach ($this->recipients as $recipient) {
            if ($recipient->isHardBounce()) {
                return true;
            }
        }

        return false;
    }

    /**
     * A bounce or delay warning where every failure is temporary.
     */
    public function isSoftBounce(): bool
    {
        return ($this->isBounce() || $this->isDelayed())
            && ! $this->isHardBounce()
            && array_filter($this->recipients, fn (Recipient $r) => $r->isSoftBounce()) !== [];
    }

    public function first(): ?Recipient
    {
        return $this->recipients[0] ?? null;
    }

    /**
     * Address of the first recipient ("" when there is none).
     */
    public function recipient(): string
    {
        return $this->first()->email ?? '';
    }

    public function action(): ?Action
    {
        return $this->first()?->action;
    }

    public function status(): ?StatusCode
    {
        return $this->first()?->status;
    }

    public function feedbackType(): ?string
    {
        return $this->feedback?->feedbackType();
    }

    public function beacon(string $name): ?string
    {
        return $this->beacons[$name] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'subject' => $this->subject,
            'recipients' => array_map(fn (Recipient $r) => $r->toArray(), $this->recipients),
            'feedback' => $this->feedback?->all(),
            'beacons' => $this->beacons,
        ];
    }
}
