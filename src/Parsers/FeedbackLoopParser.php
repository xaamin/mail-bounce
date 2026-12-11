<?php

namespace Xaamin\MailBounce\Parsers;

use Xaamin\MailBounce\Detection\Context;
use Xaamin\MailBounce\Enums\Action;
use Xaamin\MailBounce\Message\HeaderParser;
use Xaamin\MailBounce\Message\Message;
use Xaamin\MailBounce\Result\FeedbackReport;
use Xaamin\MailBounce\Result\ResultBuilder;
use Xaamin\MailBounce\Support\EmailAddress;

/**
 * Abuse reports: ARF (RFC 5965) and Hotmail's legacy format.
 */
final class FeedbackLoopParser implements Parser
{
    public function supports(Message $message, Context $context): bool
    {
        return $context->looksLikeFeedbackLoop();
    }

    public function parse(Message $message, Context $context, ResultBuilder $result): void
    {
        $detection = $context->feedbackLoop();

        $fields = $detection->isHotmail
            ? $this->hotmailFields($message, (string) $detection->hotmailRecipient)
            : $this->arfFields($message);

        // Some providers redact the recipient (redacted@rcpt-hostname.com);
        // Removal-Recipient still has the real one
        if (
            isset($fields['Removal-recipient'])
            && preg_match('/Undisclosed|redacted/i', (string) ($fields['Original-rcpt-to'] ?? ''))
        ) {
            $fields['Original-rcpt-to'] = $fields['Removal-recipient'];
        }

        if (empty($fields['Received-date']) && ! empty($fields['Arrival-date'])) {
            $fields['Received-date'] = $fields['Arrival-date'];
        }

        if (isset($fields['Original-mail-from'])) {
            $fields['Original-mail-from'] = EmailAddress::stripBrackets($fields['Original-mail-from']);
        }

        $fields['Original-rcpt-to'] = EmailAddress::stripBrackets($fields['Original-rcpt-to'] ?? null);

        $result
            ->subject(trim(str_ireplace('Fw:', '', $message->subject())) ?: $message->subject())
            ->feedback(new FeedbackReport($fields))
            ->addRecipient($fields['Original-rcpt-to'], '5.7.1', Action::Failed);
    }

    /**
     * @return array<string, mixed>
     */
    private function hotmailFields(Message $message, string $recipient): array
    {
        $original = $message->firstPartHeaders();

        $fields = [
            'Content-disposition' => 'inline',
            'Content-type' => 'message/feedback-report',
            'Feedback-type' => 'abuse',
            'User-agent' => 'Hotmail FBL',
        ];

        if ($original->has('Date')) {
            $fields['Received-date'] = $original->get('Date');
        }

        if ($recipient !== '') {
            $fields['Original-rcpt-to'] = $recipient;
        }

        if ($original->has('X-SID-PRA')) {
            $fields['Original-mail-from'] = $original->get('X-SID-PRA');
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>
     */
    private function arfFields(Message $message): array
    {
        $fields = HeaderParser::parse((string) $message->reportPart());
        $returned = HeaderParser::parse((string) $message->returnedPart());

        if (! empty($returned['Return-path'])) {
            $fields['Original-mail-from'] = $returned['Return-path'];
        } elseif (empty($fields['Original-mail-from']) && ! empty($returned['From'])) {
            $fields['Original-mail-from'] = $returned['From'];
        }

        if (empty($fields['Original-rcpt-to']) && ! empty($fields['Removal-recipient'])) {
            $fields['Original-rcpt-to'] = $fields['Removal-recipient'];
        } elseif (! empty($returned['To'])) {
            $fields['Original-rcpt-to'] = $returned['To'];
        }

        return $fields;
    }
}
