<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => ' busy@example.net',
      'status' => '4.3.0',
      'action' => 'transient',
      'diagnostic' => 
      array (
        'type' => 'smtp',
        'text' => '450 4.2.0 Greylisted, please try again later',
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
          'title' => 'Other or undefined mail system status',
          'description' => 'The destination system exists and normally accepts mail, but something about the system has caused the generation of this DSN.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'transient',
  'status' => '4.3.0',
  'recipient' => ' busy@example.net',
  'subject' => 'Undelivered Mail Returned to Sender',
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
