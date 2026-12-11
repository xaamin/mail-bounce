<?php

namespace Xaamin\MailBounce\Rules\Data;

/**
 * @internal Default rules shipped with the package.
 */
final class BounceSubjects
{
    private const VALUES = [
        'deletver reports about your e?mail',
        'delivery errors',
        'delivery failure',
        'delivery has failed',
        'delivery notification',
        'delivery problem',
        'delivery reports about your email',
        // 'delivery status notif',
        'delivery status',
        'failure delivery',
        'failure notice',
        'mail delivery fail',           #catches failure and failed
        'mail delivery system',
        'mailserver notification',
        'mail status report',
        'mail system error',
        'mail transaction failed',
        'mdaemon notification',
        'message delayed',
        'nondeliverable mail',
        'Non[_ ]remis[_ ]',         #fr
        'No[_ ]se[_ ]puede[_ ]entregar',    #es
        'Onbestelbaar',             #nl
        'returned e?mail',
        'returned to sender',
        'returning message to sender',
        'spam eater',
        'undeliverable',
        'undelivered mail',
        'warning: message',
    ];

    public static function all(): array
    {
        return self::VALUES;
    }
}
