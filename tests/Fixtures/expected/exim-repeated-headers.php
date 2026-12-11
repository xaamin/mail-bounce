<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'one@example.net',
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
    1 => 
    array (
      'recipient' => 'two@example.net',
      'status' => '5.2.1',
      'action' => 'failed',
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Permanent Failure',
          'description' => 'A permanent failure is one which is not likely to be resolved by resending the message in the current form. Some change to the message or the destination must be made for successful delivery.',
        ),
        'subcode' => 
        array (
          'title' => 'Mailbox disabled, not accepting messages',
          'description' => 'The mailbox exists, but is not accepting messages. This may be a permanent error if the mailbox will never be re-enabled or a transient error if the mailbox is only temporarily disabled.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'transient',
  'status' => '4.2.2',
  'recipient' => 'one@example.net',
  'subject' => 'Mail delivery failed: returning message to sender',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
