<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => 'jane@example.org',
      'status' => '5.7.1',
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
          'title' => 'Delivery not authorized, message refused',
          'description' => 'The sender is not authorized to send to the destination. This can be the result of per-host or per-recipient filtering. This memo does not discuss the merits of any such filtering, but provides a mechanism to report such. This is useful only as a permanent error.',
        ),
      ),
    ),
  ),
  'type' => 'complaint',
  'action' => 'failed',
  'status' => '5.7.1',
  'recipient' => 'jane@example.org',
  'subject' => 'Abuse report',
  'feedbackType' => 'fraud',
  'feedback' => 
  array (
    'Received' => 
    array (
      0 => '',
    ),
    'Content-type' => 'message/feedback-report',
    'Feedback-type' => 'fraud',
    'User-agent' => 'ExampleFBL/2.0',
    'Version' => '1',
    'Source-ip' => '192.0.2.30',
    'Subject' => '',
    'Original-mail-from' => 'bounces+u123@example.com',
    'Original-rcpt-to' => 'jane@example.org',
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
);
