<?php

namespace Xaamin\MailBounce\Result;

use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Enums\MessageType;
use Xaamin\MailBounce\Status\StatusCatalog;
use Xaamin\MailBounce\Status\StatusCode;

/**
 * Collects what parsers find. Recipients are kept by position so a parser
 * can fill an entry in several steps (address first, status later).
 */
final class ResultBuilder
{
    /**
     * @var array<int, array{email: string, status: StatusCode|null, action: Action|null, diagnostic: Diagnostic|null}>
     */
    private array $recipients = [];

    private ?FeedbackReport $feedback = null;

    /**
     * @var array<string, string|null>
     */
    private array $beacons = [];

    public function __construct(
        private MessageType $type,
        private string $subject,
    ) {
    }

    public function type(MessageType $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function currentType(): MessageType
    {
        return $this->type;
    }

    public function subject(string $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function addRecipient(
        string $email,
        StatusCode|string|null $status = null,
        Action|string|null $action = null,
        ?Diagnostic $diagnostic = null,
    ): self {
        return $this->setRecipient(count($this->recipients), $email, $status, $action, $diagnostic);
    }

    public function setRecipient(
        int $index,
        ?string $email = null,
        StatusCode|string|null $status = null,
        Action|string|null $action = null,
        ?Diagnostic $diagnostic = null,
    ): self {
        $current = $this->recipients[$index] ?? ['email' => '', 'status' => null, 'action' => null, 'diagnostic' => null];

        $this->recipients[$index] = [
            'email' => $email ?? $current['email'],
            'status' => is_string($status) ? StatusCode::fromString($status) : ($status ?? $current['status']),
            'action' => is_string($action) ? Action::fromValue($action) : ($action ?? $current['action']),
            'diagnostic' => $diagnostic ?? $current['diagnostic'],
        ];

        return $this;
    }

    /**
     * Recipients collected so far.
     *
     * @return list<Recipient>
     */
    public function recipients(): array
    {
        return array_values(array_map(
            fn (array $data) => new Recipient($data['email'], $data['status'], $data['action'], $data['diagnostic']),
            $this->recipients
        ));
    }

    public function feedback(FeedbackReport $feedback): self
    {
        $this->feedback = $feedback;

        return $this;
    }

    public function beacon(string $name, ?string $value): self
    {
        $this->beacons[$name] = $value;

        return $this;
    }

    /**
     * Takes everything collected by another builder.
     */
    public function replaceWith(self $other): self
    {
        $this->type = $other->type;
        $this->subject = $other->subject;
        $this->recipients = $other->recipients;
        $this->feedback = $other->feedback;
        $this->beacons = $other->beacons;

        return $this;
    }

    public function build(StatusCatalog $catalog): Result
    {
        $recipients = [];

        foreach ($this->recipients() as $recipient) {
            if (! $recipient->isEmpty()) {
                $recipients[] = $recipient->withDescription(
                    $recipient->status === null ? null : $catalog->describe($recipient->status)
                );
            }
        }

        return new Result($this->type, $recipients, $this->subject, $this->feedback, $this->beacons);
    }
}
