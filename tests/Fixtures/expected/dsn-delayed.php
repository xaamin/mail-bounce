<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => ' slow@example.net',
      'status' => '4.4.1',
      'action' => 'delayed',
      'diagnostic' => 
      array (
        'type' => 'X-Postfix',
        'text' => 'connect to mx.example.net[192.0.2.10]:25: Connection timed out',
      ),
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Persistent Transient Failure',
          'description' => 'A persistent transient failure is one in which the message as sent is valid, but persistence of some temporary condition has caused abandonment or delay of attempts to send the message. If this code accompanies a delivery failure report, sending in the future may be successful.',
        ),
        'subcode' => 
        array (
          'title' => 'No answer from host',
          'description' => 'The outbound connection attempt was not answered, because either the remote system was busy, or was unable to take a call. This is useful only as a persistent transient error.',
        ),
      ),
    ),
  ),
  'type' => false,
  'action' => 'delayed',
  'status' => '4.4.1',
  'recipient' => ' slow@example.net',
  'subject' => 'Delayed Mail (still being retried)',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
  'warnings' => 
  array (
  ),
);
