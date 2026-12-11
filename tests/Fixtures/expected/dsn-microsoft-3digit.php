<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'group@example.net',
      'status' => '5.7.13',
      'action' => 'failed',
      'diagnostic' => 
      array (
        'type' => 'smtp',
        'text' => '550 5.7.133 RESOLVER.RST.SenderNotAuthenticatedForGroup',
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
          'title' => 'User Account Disabled',
          'description' => 'Sometimes a system administrator will have to disable a user\'s account (e.g., due to lack of payment, abuse, evidence of a break-in attempt, etc). This error code occurs after a successful authentication to a disabled account. This informs the client that the failure is permanent until the user contacts their system administrator to get the account re-enabled. It differs from a generic authentication failure where the client\'s best option is to present the passphrase entry dialog in case the user simply mistyped their passphrase.',
        ),
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.7.13',
  'recipient' => 'group@example.net',
  'subject' => 'Undeliverable: Invoice 2026-12',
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
