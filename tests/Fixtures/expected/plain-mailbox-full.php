<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'stuffed@example.net',
      'status' => '4.2.2',
      'action' => 'transient',
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Persistent Transient Failure',
          'description' => 'A persistent transient failure is one in which the message as sent is valid, but persistence of some temporary condition has caused abandonment or delay of attempts to send the message. If this code accompanies a delivery failure report, sending in the future may be successful.',
        ),
        'subcode' => 
        array (
          'title' => 'Mailbox full',
          'description' => 'The mailbox is full because the user has exceeded a per-mailbox administrative quota or physical capacity. The general semantics implies that the recipient can delete messages to make more space available. This code should be used as a persistent transient failure.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'transient',
  'status' => '4.2.2',
  'recipient' => 'stuffed@example.net',
  'subject' => 'Returned mail: see transcript for details',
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
