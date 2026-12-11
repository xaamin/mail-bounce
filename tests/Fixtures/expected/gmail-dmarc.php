<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'strict@example.net',
      'status' => '5.7.26',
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
          'title' => 'Multiple authentication checks failed',
          'description' => 'This status code is returned when a message failed more than one message authentication check, contrary to local policy requirements. The particular mechanisms that failed are not specified.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.7.26',
  'recipient' => 'strict@example.net',
  'subject' => 'Message not delivered',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
