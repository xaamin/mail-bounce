<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'action' => 'failed',
      'status' => '5.7.1',
      'recipient' => 'hotuser@hotmail.example.com',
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
  'recipient' => 'hotuser@hotmail.example.com',
  'subject' => 'Weekly deals',
  'feedbackType' => 'abuse',
  'feedback' => 
  array (
    'Content-disposition' => 'inline',
    'Content-type' => 'message/feedback-report',
    'Feedback-type' => 'abuse',
    'User-agent' => 'Hotmail FBL',
    'Received-date' => 'Mon, 7 Dec 2026 09:00:00 -0600',
    'Original-rcpt-to' => 'hotuser@hotmail.example.com',
    'Original-mail-from' => 'deals@example.com',
  ),
  'xHeaderBeacon1' => '',
  'webBeacon1' => NULL,
  'warnings' => 
  array (
  ),
);
