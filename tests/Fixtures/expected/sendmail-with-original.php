<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'deleted@example.net',
      'status' => '5.2.0',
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
          'title' => 'Other or undefined mailbox status',
          'description' => 'The mailbox exists, but something about the destination mailbox has caused the sending of this DSN.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.2.0',
  'recipient' => 'deleted@example.net',
  'subject' => 'Returned mail: see transcript for details',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
