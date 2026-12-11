<?php

namespace Xaamin\MailBounce\Rules\Data;

/**
 * @internal Default rules shipped with the package.
 */
final class AutoReplySubjects
{
    # triggers for auto responders
    private const VALUES = [
        '^\[?auto.{0,20}reply\]?',
        '^auto[ -]?response',
        '^Yahoo! auto response',
        '^Thank you for your email\.',
        '^Vacation.{0,20}(reply|respon)',
        '^out.?of (the )?office',
        '^(I am|I\'m).{0,20}\s(away|on vacation|on leave|out of office|out of the office)',
        "\350\207\252\345\212\250\345\233\236\345\244\215",   #sino.com,  163.com  UTF8 encoded
        'auto.{0,20}reply',
        '^vacation',
        '(out|away|on holiday).{0,20}office',
        'respuesta autom',                  # es (Outlook)
        'fuera de (la )?oficina',           # es
        'r.{1,2}ponse automatique',         # fr
        'absence du bureau',                # fr
        'automatische antwort',             # de
        'abwesenheitsnotiz',                # de
        'risposta automatica',              # it
        'resposta autom',                   # pt
        'automatisch antwoord',             # nl
    ];

    public static function all(): array
    {
        return self::VALUES;
    }
}
