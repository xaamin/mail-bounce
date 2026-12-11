<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'unknown@example.net',
      'status' => '5.1.10',
      'action' => 'failed',
      'diagnostic' => 
      array (
        'type' => 'smtp',
        'text' => '550 5.1.10 RESOLVER.ADR.RecipientNotFound; Recipient not found by SMTP address lookup',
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
          'title' => 'Recipient address has null MX',
          'description' => 'This status code is returned when the associated address is marked as invalid using a null MX.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.1.10',
  'recipient' => 'unknown@example.net',
  'subject' => 'Undeliverable: Hello',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
