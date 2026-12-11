<?php

namespace Xaamin\MailBounce\Enums;

enum MessageType: string
{
    case Bounce = 'bounce';
    case Complaint = 'complaint';
    case Unknown = 'unknown';
}
