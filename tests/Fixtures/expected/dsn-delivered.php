<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'recipient' => ' happy@example.net',
      'status' => '2.0.0',
      'action' => 'delivered',
      'diagnostic' => 
      array (
        'type' => 'smtp',
        'text' => '250 2.0.0 Ok: queued as 12345',
      ),
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Success',
          'description' => 'Success specifies that the DSN is reporting a positive delivery action. Detail sub-codes may provide notification of transformations required for delivery.',
        ),
        'subcode' => 
        array (
          'title' => 'Other undefined Status',
          'description' => 'Other undefined status is the only undefined error code. It should be used for all errors for which only the class of the error is known.',
        ),
      ),
    ),
  ),
  'type' => false,
  'action' => 'delivered',
  'status' => '2.0.0',
  'recipient' => ' happy@example.net',
  'subject' => 'Successful Mail Delivery Report',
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
