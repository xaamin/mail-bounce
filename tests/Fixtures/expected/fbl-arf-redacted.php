<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'action' => 'failed',
      'status' => '5.7.1',
      'recipient' => 'real.user@example.org',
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
  'recipient' => 'real.user@example.org',
  'subject' => 'Complaint about message from 192.0.2.25',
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
    'Original-rcpt-to' => 'real.user@example.org',
    'Removal-recipient' => 'real.user@example.org',
    'Received-date' => 'Mon, 7 Dec 2026 09:00:00 -0600',
    'Subject' => '',
    'Original-mail-from' => 'deals@example.com',
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
  'warnings' => 
  array (
  ),
);
