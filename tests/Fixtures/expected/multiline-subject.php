<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => ' folded@example.net',
      'status' => '5.2.1',
      'action' => 'failed',
      'diagnostic' => 
      array (
        'type' => 'smtp',
        'text' => '550 5.2.1 Mailbox disabled for this recipient',
      ),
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
  'action' => 'failed',
  'status' => '5.2.1',
  'recipient' => ' folded@example.net',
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
