<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'action' => 'failed',
      'status' => '5.7.1',
      'recipient' => 'complainer@example.org',
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Permanent Failure',
          'description' => 'A permanent failure is one which is not likely to be resolved by resending the message in the current form. Some change to the message or the destination must be made for successful delivery.',
        ),
        'subcode' => 
        array (
          'title' => 'Delivery not authorized, message refused',
          'description' => 'The sender is not authorized to send to the destination. This can be the result of per-host or per-recipient filtering. This memo does not discuss the merits of any such filtering, but provides a mechanism to report such. This is useful only as a permanent error.',
        ),
      ),
    ),
  ),
  'type' => 'fbl',
  'action' => 'failed',
  'status' => '5.7.1',
  'recipient' => 'complainer@example.org',
  'subject' => 'Weekly deals',
  'feedbackType' => 'abuse',
  'feedback' => 
  array (
    'Received' => 
    array (
      0 => '',
    ),
    'Content-type' => 'message/feedback-report',
    'Feedback-type' => 'abuse',
    'User-agent' => 'ExampleFBL/1.0',
    'Version' => '1',
    'Original-mail-from' => 'bounces@example.com',
    'Original-rcpt-to' => 'complainer@example.org',
    'Arrival-date' => 'Mon, 7 Dec 2026 09:00:00 -0600',
    'Source-ip' => '192.0.2.25',
    'Reported-domain' => 'example.com',
    'Subject' => '',
    'Received-date' => 'Mon, 7 Dec 2026 09:00:00 -0600',
  ),
  'xHeaderBeacon1' => 'cmp-42',
  'webBeacon1' => 'user-777',
  'warnings' => 
  array (
    0 => 'Creation of dynamic property Xaamin\\MailBounce\\BounceHandler@anonymous::$webBeacon1 is deprecated',
  ),
);
