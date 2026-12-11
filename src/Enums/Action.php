<?php

namespace Xaamin\MailBounce\Enums;

/**
 * What happened to the message for a given recipient (RFC 3464 "Action"
 * plus the values the heuristic parsers infer).
 */
enum Action: string
{
    case Failed = 'failed';
    case Transient = 'transient';
    case Delayed = 'delayed';
    case Delivered = 'delivered';
    case Relayed = 'relayed';
    case Expanded = 'expanded';
    case Success = 'success';
    case AutoReply = 'autoreply';

    public static function fromValue(?string $value): ?self
    {
        return $value === null ? null : self::tryFrom(strtolower(trim($value)));
    }
}
