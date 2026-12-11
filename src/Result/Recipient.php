<?php

namespace Xaamin\MailBounce\Result;

use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Status\StatusCode;
use Xaamin\MailBounce\Status\StatusDescription;
use Xaamin\MailBounce\Support\Macroable;

/**
 * Outcome for one recipient of the original message.
 */
final class Recipient
{
    use Macroable;

    public function __construct(
        public readonly string $email,
        public readonly ?StatusCode $status = null,
        public readonly ?Action $action = null,
        public readonly ?Diagnostic $diagnostic = null,
        public readonly ?StatusDescription $description = null,
    ) {
    }

    public function withDescription(?StatusDescription $description): self
    {
        return new self($this->email, $this->status, $this->action, $this->diagnostic, $description);
    }

    public function isEmpty(): bool
    {
        return $this->email === '' && $this->status === null && $this->action === null;
    }

    /**
     * Permanent failure: stop sending to this address.
     */
    public function isHardBounce(): bool
    {
        return $this->action === Action::Failed && $this->status?->isTransient() !== true;
    }

    /**
     * Temporary failure: the address may work later.
     */
    public function isSoftBounce(): bool
    {
        return in_array($this->action, [Action::Transient, Action::Delayed], true)
            || ($this->action === Action::Failed && $this->status?->isTransient() === true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'recipient' => $this->email,
            'status' => (string) $this->status,
            'action' => $this->action->value ?? '',
        ];

        if ($this->diagnostic !== null) {
            $data['diagnostic'] = $this->diagnostic->toArray();
        }

        $data['messages'] = $this->description?->toArray();

        return $data;
    }
}
