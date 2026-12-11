<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'group@example.net',
      'status' => '5.7.133',
      'action' => 'failed',
      'diagnostic' => 
      array (
        'type' => 'smtp',
        'text' => '550 5.7.133 RESOLVER.RST.SenderNotAuthenticatedForGroup; authentication required',
      ),
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Permanent Failure',
          'description' => 'A permanent failure is one which is not likely to be resolved by resending the message in the current form. Some change to the message or the destination must be made for successful delivery.',
        ),
        'subcode' => '7.133',
      ),
    ),
  ),
  'type' => 'bounce',
  'action' => 'failed',
  'status' => '5.7.133',
  'recipient' => 'group@example.net',
  'subject' => 'Undeliverable: Invoice 2026-12',
  'feedbackType' => '',
  'feedback' => 
  array (
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
