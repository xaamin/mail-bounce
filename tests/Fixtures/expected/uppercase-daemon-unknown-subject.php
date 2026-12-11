<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'BIGMAILBOX@EXAMPLE.NET',
      'status' => '5.3.4',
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
          'title' => 'Message too big for system',
          'description' => 'The message is larger than per-message size limit. This limit may either be for physical or administrative reasons. This is useful only as a permanent error.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.3.4',
  'recipient' => 'BIGMAILBOX@EXAMPLE.NET',
  'subject' => 'Rejected: Hello',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
