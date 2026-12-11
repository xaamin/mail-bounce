<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => ' odd@example.net',
      'status' => '5.1.1',
      'action' => 'failed',
      'diagnostic' => 
      array (
        'type' => '550 5.1.1 User unknown',
        'text' => '',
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
          'title' => 'Bad destination mailbox address',
          'description' => 'The mailbox specified in the address does not exist. For Internet mail names, this means the address portion to the left of the "@" sign is invalid. This code is only useful for permanent failures.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.1.1',
  'recipient' => ' odd@example.net',
  'subject' => 'Undelivered Mail Returned to Sender',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
  'warnings' => 
  array (
    0 => 'Undefined array key 1',
    1 => 'trim(): Passing null to parameter #1 ($string) of type string is deprecated',
  ),
);
