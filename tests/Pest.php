<?php

function email(string $name): string
{
    return file_get_contents(__DIR__ . '/Fixtures/emails/' . $name . '.eml');
}

/**
 * @return list<string>
 */
function fixtureNames(): array
{
    return array_map(
        fn (string $path) => basename($path, '.eml'),
        glob(__DIR__ . '/Fixtures/emails/*.eml') ?: []
    );
}

uses()->afterEach(function () {
    \Xaamin\MailBounce\MailBounce::flush();
    \Xaamin\MailBounce\Result\Result::flushMacros();
    \Xaamin\MailBounce\Result\Recipient::flushMacros();
    \Xaamin\MailBounce\Message\Message::flushMacros();
    \Xaamin\MailBounce\Detection\Context::flushMacros();
})->in('Unit');
