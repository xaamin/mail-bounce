<?php

return array (
  'output' => 
  array (
    0 => 
    array (
      'action' => 'transient',
      'status' => '4.3.2',
      'recipient' => 'helpdesk@example.net',
      'messages' => 
      array (
        'code' => 
        array (
          'title' => 'Persistent Transient Failure',
          'description' => 'A persistent transient failure is one in which the message as sent is valid, but persistence of some temporary condition has caused abandonment or delay of attempts to send the message. If this code accompanies a delivery failure report, sending in the future may be successful.',
        ),
        'subcode' => 
        array (
          'title' => 'System not accepting network messages',
          'description' => 'The host on which the mailbox is resident is not accepting messages. Examples of such conditions include an imminent shutdown, excessive load, or system maintenance. This is useful for both permanent and persistent transient errors.',
        ),
      ),
    ),
  ),
  'type' => false,
  'action' => 'transient',
  'status' => '4.3.2',
  'recipient' => 'helpdesk@example.net',
  'subject' => 'Thank you for your email.',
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
