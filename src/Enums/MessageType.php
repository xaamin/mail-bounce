<?php

namespace Xaamin\MailBounce\Enums;

enum MessageType: string
{
    /** Delivery failed for at least one recipient. */
    case Bounce = 'bounce';

    /** Delivery is delayed and still being retried (DSN warning). */
    case Delayed = 'delayed';

    /** Positive delivery report (DSN delivered / relayed / expanded). */
    case Delivered = 'delivered';

    /** Abuse / spam complaint from a feedback loop (ARF). */
    case Complaint = 'complaint';

    /** Automatic reply: vacation, out of office, auto-responder. */
    case AutoReply = 'autoreply';

    /** Not a report this package recognises (e.g. a person's reply). */
    case Unknown = 'unknown';
}
