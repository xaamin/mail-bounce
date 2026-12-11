<?php

namespace Xaamin\MailBounce;

use Xaamin\MailBounce\Support\BounceTextList;
use Xaamin\MailBounce\Support\BounceStatusCodes;
use Xaamin\MailBounce\Support\BounceSubjectList;
use Xaamin\MailBounce\Support\BounceAutoRespondList;

class BounceHandler
{
    // Properties
    protected $headers = [];

    protected $flbs = [];

    protected $bodies = [];

    protected $firstBody = [];

    protected $looksLikeBounce = false;

    protected $looksLikeFbl = false;

    protected $looksLikeAutoResponse = false;

    protected $isHotmailFbl = false;

    // These are for feedback reports, so you can extract uids from the emails
    // eg X-my-custom-header: userId12345
    // eg <img src="http://mysite.com/track.php?u=userId12345">
    protected $webBeaconPreg1 = '';

    protected $webBeaconPreg2 = '';

    protected $xHeaderSearch1 = '';

    protected $xHeaderSearch2 = '';

    protected $webBeacons = [];

    protected $headerbeacons = [];

    // accessors
    protected $type = '';

    protected $feedbackType = '';

    protected $xHeaderBeacon1 = '';

    protected $xHeaderBeacon2 = '';

    // These accessors are useful only for FBL's
    // or if the output array has only one index
    protected $action = '';

    protected $status = '';

    protected $subject = '';

    protected $recipient = '';

    // The raw data set, a multiArray
    protected $output = [];

    public function __construct()
    {
        $this->output[0]['action'] = '';
        $this->output[0]['status'] = '';
        $this->output[0]['recipient'] = '';
    }

    public static function make($email)
    {
        return (new static())->parse($email);
    }

    public function parse($email)
    {
        // Fluff up the email
        $bounce = $this->initBounceHandler($email);

        if (strpos($bounce, "\r\n\r\n") !== false) {
            [$head, $body] = preg_split("/\r\n\r\n/", $bounce, 2);
        } else {
            $head = $bounce;
            $body = '';
        }

        $this->headers = $this->parseHeaders($head);

        // Parse the email into data structures
        $boundary = null;

        if (isset($this->headers['Content-type'])) {
            if (array_key_exists('boundary', $this->headers['Content-type'])) {
                $boundary = $this->headers['Content-type']['boundary'];
            }
        }

        $mimeSections = $this->parseBodyIntoMimeSections($body, $boundary);

        $this->bodies = explode("\r\n", $body);

        if ($mimeSections) {
            $this->firstBody = $this->parseHeaders($mimeSections['first_body_part']);
        }

        $this->looksLikeBounce = $this->isBounce();
        $this->looksLikeFbl = $this->isAnARF();
        $this->looksLikeAutoResponse = ! $this->looksLikeBounce
            && ! $this->looksLikeFbl
            && $this->isAnAutoResponse();

        // Is it a Feedback Loop, in Abuse Feedback Reporting Format (ARF)?
        // http://en.wikipedia.org/wiki/Abuse_Reporting_Format#Abuse_Feedback_Reporting_Format_.28ARF.29
        if ($this->looksLikeFbl) {
            $this->output[0]['action'] = 'failed';
            $this->output[0]['status'] = '5.7.1';
            $this->subject = trim(str_ireplace('Fw:', '', $this->headers['Subject']));

            if ($this->isHotmailFbl === true) {
                // fill in the flbs with sensible values
                $this->flbs['Content-disposition'] = 'inline';
                $this->flbs['Content-type'] = 'message/feedback-report';
                $this->flbs['Feedback-type'] = 'abuse';
                $this->flbs['User-agent'] = 'Hotmail FBL';

                if (isset($this->firstBody['Date'])) {
                    $this->flbs['Received-date'] = $this->firstBody['Date'];
                }

                if (! empty($this->recipient)) {
                    $this->flbs['Original-rcpt-to'] = $this->recipient;
                }

                if (isset($this->firstBody['X-sid-pra'])) {
                    $this->flbs['Original-mail-from'] = $this->firstBody['X-sid-pra'];
                }
            } else {
                $this->flbs = $this->standardParser($mimeSections['machine_parsable_body_part']);

                $result = $this->standardParser($mimeSections['returned_message_body_part']);

                if (! empty($result['Return-path'])) {
                    $this->flbs['Original-mail-from'] = $result['Return-path'];
                } elseif (empty($this->flbs['Original-mail-from']) && ! empty($result['From'])) {
                    $this->flbs['Original-mail-from'] = $result['From'];
                }

                if (empty($this->flbs['Original-rcpt-to']) && ! empty($this->flbs['Removal-recipient'])) {
                    $this->flbs['Original-rcpt-to'] = $this->flbs['Removal-recipient'];
                } elseif (! empty($result['To'])) {
                    $this->flbs['Original-rcpt-to'] = $result['To'];
                }
            }

            // warning, some servers will remove the name of the original intended recipient from the FBL report,
            // replacing it with redacted@rcpt-hostname.com, making it utterly useless, of course (unless you used a web-beacon).
            // here we try our best to give you the actual intended recipient, if possible.
            if (isset($this->flbs['Removal-recipient']) && preg_match('/Undisclosed|redacted/i', $this->flbs['Original-rcpt-to'])) {
                $this->flbs['Original-rcpt-to'] = $this->flbs['Removal-recipient'];
            }

            if (empty($this->flbs['Received-date']) && ! empty($this->flbs['Arrival-date'])) {
                $this->flbs['Received-date'] = $this->flbs['Arrival-date'];
            }

            if (isset($this->flbs['Original-mail-from'])) {
                $this->flbs['Original-mail-from'] = $this->stripAngleBrackets($this->flbs['Original-mail-from']);
            }

            $this->flbs['Original-rcpt-to'] = $this->stripAngleBrackets($this->flbs['Original-rcpt-to']);
            $this->output[0]['recipient'] = $this->flbs['Original-rcpt-to'];
        } elseif (preg_match('/auto.{0,20}reply|vacation|(out|away|on holiday).*office/i', $this->headers['Subject'])) {
            // looks like a vacation autoreply, ignoring
            $this->output[0]['action'] = 'autoreply';
        } elseif ($this->looksLikeAutoResponse) {
            // is this an auto response ?
            $this->output[0]['action'] = 'transient';
            $this->output[0]['status'] = '4.3.2';
            // grab the first recipient and break
            $this->output[0]['recipient'] = isset($this->headers['Return-path'])
                ? $this->stripAngleBrackets($this->headers['Return-path'])
                : '';

            if (empty($this->output[0]['recipient'])) {
                foreach ($this->findEmailAddresses($body) as $key => $email) {
                    $this->output[$key]['recipient'] = trim($email);
                }
            }
        } elseif ($this->isRFC1892MultipartReport($mimeSections) === true) {
            // TODO: this should probably be cached.  It's already parsed in
            //       isRFC1982MultipartReport
            $recipientstArray = $this->parseMachineParsableBodyPart($mimeSections['machine_parsable_body_part']);

            foreach ($recipientstArray['per_recipient'] as $key => $hash) {
                $this->output[$key]['recipient'] = $this->findRecipient($hash);
                $my_code = $this->formatStatusCode($hash['Status']);
                $this->output[$key]['status'] = $my_code['code'];
                $this->output[$key]['action'] = $hash['Action'];

                if (isset($hash['Diagnostic-code'])) {
                    $this->output[$key]['diagnostic'] = $hash['Diagnostic-code'];
                }
            }
        } elseif (isset($this->headers['X-failed-recipients'])) {
            //  Busted Exim MTA
            //  Up to 50 email addresses can be listed on each header.
            //  There can be multiple X-Failed-Recipients: headers. - (not supported)
            $emails = explode(',', $this->headers['X-failed-recipients']);

            foreach ($emails as $key => $email) {
                $this->output[$key]['recipient'] = trim($email);
                $this->output[$key]['status'] = $this->getStatusCodeFromText($this->output[$key]['recipient'], 0);
                $this->output[$key]['action'] = $this->getActionFromStatusCode($this->output[$key]['status']);
            }
        } elseif (! empty($boundary) && $this->looksLikeBounce) {
            // oh god it could be anything, but at least it has mime parts, so let's try anyway
            foreach ($this->findEmailAddresses($mimeSections['first_body_part']) as $key => $email) {
                $this->output[$key]['recipient'] = trim($email);
                $this->output[$key]['status'] = $this->getStatusCodeFromText($this->output[$key]['recipient'], 0);
                $this->output[$key]['action'] = $this->getActionFromStatusCode($this->output[$key]['status']);
            }
        } elseif ($this->looksLikeBounce) {
            // last ditch attempt
            // could possibly produce erroneous output, or be very resource consuming,
            // so be careful.  You should comment out this section if you are very concerned
            // about 100% accuracy or if you want very fast performance.
            // Leave it turned on if you know that all messages to be analyzed are bounces.
            foreach ($this->findEmailAddresses($body) as $key => $email) {
                $this->output[$key]['recipient'] = trim($email);
                $this->output[$key]['status'] = $this->getStatusCodeFromText($this->output[$key]['recipient'], 0);
                $this->output[$key]['action'] = $this->getActionFromStatusCode($this->output[$key]['status']);
            }
        }

        // remove empty array indices
        $tmp = [];

        foreach ($this->output as $arr) {
            if (empty($arr['recipient']) && empty($arr['status']) && empty($arr['action'])) {
                continue;
            }

            $arr['messages'] = $this->fetchStatusMessages($arr['status']);

            $tmp[] = $arr;
        }

        $this->output = $tmp;

        // Accessors
        /* if it is an FBL, you could use the class variables to access the
        data (Unlike Multipart-reports, FBL's report only one bounce)
        */
        $this->type = $this->findType();
        $this->action = isset($this->output[0]['action']) ? $this->output[0]['action'] : '';
        $this->status = isset($this->output[0]['status']) ? $this->output[0]['status'] : '';
        $this->subject = $this->subject ?: $this->headers['Subject'];
        $this->recipient = isset($this->output[0]['recipient']) ? $this->output[0]['recipient'] : '';
        $this->feedbackType = isset($this->flbs['Feedback-type']) ? $this->flbs['Feedback-type'] : '';

        // Sniff out any web beacons
        if ($this->webBeaconPreg1) {
            $this->webBeacon1 = $this->findWebBeacon($body, $this->webBeaconPreg1);
        }

        if ($this->webBeaconPreg2) {
            $this->webBeacon2 = $this->findWebBeacon($body, $this->webBeaconPreg2);
        }

        if ($this->xHeaderSearch1) {
            $this->xHeaderBeacon1 = $this->findXHeader($this->xHeaderSearch1);
        }

        if ($this->xHeaderSearch2) {
            $this->xHeaderBeacon2 = $this->findXHeader($this->xHeaderSearch2);
        }

        return $this->output;
    }

    protected function initBounceHandler($blob)
    {
        $this->headers = [];
        $this->flbs = [];
        $this->bodies = [];
        $this->looksLikeBounce = false;
        $this->looksLikeFbl = false;
        $this->isHotmailFbl = false;
        $this->type = '';
        $this->feedbackType = '';
        $this->action = '';
        $this->status = '';
        $this->subject = '';
        $this->recipient = '';
        $this->output = [];

        $str = preg_replace("/(?<!\r)\n/", "\r\n", $blob);

        return $str;
    }

    // General purpose recursive heuristic function
    // to try to extract useful info from the bounces produced by busted MTAs
    protected function getStatusCodeFromText($recipient, $index)
    {
        for ($i = $index; $i < count($this->bodies); $i++) {
            $line = trim($this->bodies[$i]);

            /******** Recurse into the email if you find the recipient ********/
            if (stripos($line, $recipient) !== false) {
                // the status code MIGHT be in the next few lines after the recipient line,
                // depending on the message from the foreign host... What a laugh riot!
                $statusCode = $this->getStatusCodeFromText($recipient, $i + 1);

                if ($statusCode) {
                    return $statusCode;
                }
            }

            /******** exit conditions ********/
            // if it's the end of the human readable part in this stupid bounce
            if (stripos($line, '------ This is a copy of the message') !== false) {
                break;
            }

            //if we see an email address other than our current recipient's,
            if (stripos($line, $recipient) === false && strpos($line, 'FROM:<') === false && count($this->findEmailAddresses($line)) >= 1) {
                // Kanon added this line because Hotmail puts the e-mail address too soon and there actually is error message stuff after it.
                break;
            }

            /******** pattern matching ********/
            foreach (BounceTextList::values() as $bounce_text => $bounce_code) {
                if (preg_match("/$bounce_text/i", $line, $matches)) {
                    return isset($matches[1]) ? $matches[1] : $bounce_code;
                }
            }

            // rfc1893 return code
            if (preg_match('/\W([245]\.[01234567]\.[0-9]{1,2})\W/', $line, $matches)) {
                return $matches[1];
            }

            // search for RFC2821 return code
            // thanks to mark.tolman@gmail.com
            // Maybe at some point it should have it's own place within the main parsing scheme (at line 88)
            if (preg_match('/\]?: ([45][01257][012345]) /', $line, $matches) || preg_match('/^([45][01257][012345]) (?:.*?)(?:denied|inactive|deactivated|rejected|disabled|unknown|no such|not (?:our|activated|a valid))+/i', $line, $matches)) {
                $my_code = $matches[1];
                // map RFC2821 -> RFC3463 codes
                if ($my_code === '550' || $my_code === '551' || $my_code === '553' || $my_code === '554') {
                    return '5.1.1';
                } elseif ($my_code === '452' || $my_code === '552') {
                    return '4.2.2';
                } elseif ($my_code === '450' || $my_code === '421') {
                    return '4.3.2';
                }
            }
        }

        return '5.5.0';  //other or unknown status
    }

    protected function isRFC1892MultipartReport($mimeSections)
    {
        // Some mail servers dont follow the RFC.  There can still be
        // a delivery status report in multipart/mixed messages
        if (! isset($this->headers['Content-type'])
            || ! isset($this->headers['Content-type']['boundary'])
            || ($this->headers['Content-type']['type'] !== 'multipart/report' && $this->headers['Content-type']['type'] !== 'multipart/mixed')
            || ($this->headers['Content-type']['type'] === 'multipart/report' && $this->headers['Content-type']['report-type'] !== 'delivery-status')) {
            return false;
        }

        if (! array_key_exists('machine_parsable_body_part', $mimeSections)) {
            return false;
        }

        $recipientstArray = $this->parseMachineParsableBodyPart($mimeSections['machine_parsable_body_part']);

        if (isset($recipientstArray['mime_header']['Content-type']) && $recipientstArray['mime_header']['Content-type'] === 'message/delivery-status') {
            return true;
        }

        return false;
    }

    protected function parseHeaders($headers)
    {
        if (! is_array($headers)) {
            $headers = explode("\r\n", $headers);
        }

        $headers = $this->standardParser($headers);

        if (! empty($headers['Content-type'])) {
            $multipartReport = explode(';', $headers['Content-type']);
            $headers['Content-type'] = [];
            $headers['Content-type']['type'] = strtolower(array_shift($multipartReport));

            foreach ($multipartReport as $mr) {
                if (preg_match('/([^=.]*?)=(.*)/i', $mr, $matches)) {
                    // didn't work when the content-type boundary ID contained an equal sign,
                    // that exists in bounces from many Exchange servers
                    $headers['Content-type'][strtolower(trim($matches[1]))] = str_replace('"', '', $matches[2]);
                }
            }
        }

        return $headers;
    }

    protected function parseBodyIntoMimeSections($body, $boundary)
    {
        if (! $boundary) {
            return [];
        }

        if (is_array($body)) {
            $body = implode("\r\n", $body);
        }

        $body = explode($boundary, $body);

        $mimeSections['first_body_part'] = $body[1];
        $mimeSections['machine_parsable_body_part'] = $body[2];

        if (isset($body[3])) {
            $mimeSections['returned_message_body_part'] = $body[3];
        }

        return $mimeSections;
    }

    /**
     * @param  string|array  $content
     * @return array
     */
    protected function standardParser($content)
    {
        // receives email head as array of lines
        // simple parse (Entity: value\n)
        $headers = ['Received' => ''];

        if (! is_array($content)) {
            $content = explode("\r\n", $content);
        }

        foreach ($content as $line) {
            if (preg_match('/^([^\s.]*):\s*(.*)\s*/', $line, $array)) {
                $entity = ucfirst(strtolower($array[1]));

                // decode MIME Header encoding (subject lines etc)
                if (isset($array[2]) && strpos($array[2], '=?') !== false) {
                    $array[2] = iconv_mime_decode($array[2], ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
                }

                if (empty($headers[$entity])) {
                    $headers[$entity] = trim($array[2]);
                } elseif ($headers['Received']) {
                    // grab extra Received headers :(
                    // pile it on with pipe delimiters,
                    // oh well, SMTP is broken in this way
                    if ($entity && $array[2] && $array[2] !== $headers[$entity]) {
                        $headers[$entity] .= '|' . trim($array[2]);
                    }
                }
            } elseif (! empty($entity) && preg_match('/^\s+(.+)\s*/', $line)) {
                $line = trim($line);
                if (isset($array[2]) && strpos($array[2], '=?') !== false) {
                    $line = iconv_mime_decode($array[2], ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
                }

                $headers[$entity] .= ' ' . $line;
            }
        }

        // Special formatting
        $headers['Received'] = explode('|', $headers['Received']);
        $headers['Subject'] = isset($headers['Subject']) ? $headers['Subject'] : '';

        return $headers;
    }

    protected function parseMachineParsableBodyPart($str)
    {
        // Per-Message DSN fields
        $hash = $this->parseDsnFields($str);

        $hash['mime_header'] = $this->standardParser($hash['mime_header']);
        $hash['per_message'] = $this->standardParser($hash['per_message']);

        if (! empty($hash['per_message']['X-postfix-sender'])) {
            $arr = explode(';', $hash['per_message']['X-postfix-sender']);
            $hash['per_message']['X-postfix-sender'] = [];
            $hash['per_message']['X-postfix-sender']['type'] = trim($arr[0]);
            $hash['per_message']['X-postfix-sender']['addr'] = trim($arr[1]);
        }

        if (! empty($hash['per_message']['Reporting-mta'])) {
            $arr = explode(';', $hash['per_message']['Reporting-mta']);
            $hash['per_message']['Reporting-mta'] = [];
            $hash['per_message']['Reporting-mta']['type'] = trim($arr[0]);
            $hash['per_message']['Reporting-mta']['addr'] = trim($arr[1]);
        }

        if (isset($hash['per_recipient'])) {
            // Per-Recipient DSN fields
            foreach ($hash['per_recipient'] as $key => $recipient) {
                $temp = $this->standardParser(explode("\r\n", $recipient));

                if (isset($temp['Final-recipient'])) {
                    $arr = explode(';', $temp['Final-recipient']);
                    $temp['Final-recipient'] = $this->formatFinalRecipientArray($arr);
                }

                if (isset($temp['Original-recipient'])) {
                    $arr = explode(';', $temp['Original-recipient']);

                    $temp['Original-recipient'] = [];

                    if (count($arr) > 1) {
                        $temp['Original-recipient']['type'] = trim($arr[0]);
                        $temp['Original-recipient']['addr'] = trim($arr[1]);
                    } else {
                        $temp['Original-recipient']['type'] = '';
                        // May be in <>
                        $temp['Original-recipient']['addr'] = trim($arr[0]);
                    }
                }

                if (isset($temp['Diagnostic-code'])) {
                    $arr = explode(';', $temp['Diagnostic-code']);

                    $temp['Diagnostic-code'] = [];
                    $temp['Diagnostic-code']['type'] = trim($arr[0]);
                    $temp['Diagnostic-code']['text'] = trim($arr[1]);
                }

                // now this is weird: plenty of times you see the status code is a permanent failure,
                // but the diagnostic code is a temporary failure.  So we will assert the most general
                // temporary failure in this case.
                if (isset($temp['Diagnostic-code'])) {
                    $ddc = $this->decodeDiagnosticCode($temp['Diagnostic-code']['text']);

                    $judgement = $this->getActionFromStatusCode($ddc);

                    if ($judgement === 'transient' && stripos($temp['Action'], 'failed') !== false) {
                        $temp['Action'] = 'transient';
                        $temp['Status'] = '4.3.0';
                    }
                }

                $hash['per_recipient'][$key] = $temp;
            }
        }

        return $hash;
    }

    protected function getHeadFromReturnedMessageBodyPart($mimeSections)
    {
        $temp = explode("\r\n\r\n", $mimeSections['returned_message_body_part']);

        $head = $this->standardParser($temp[1]);

        $head['From'] = $this->extractAddress($head['From']);
        $head['To'] = $this->extractAddress($head['To']);

        return $head;
    }

    protected function extractAddress($str)
    {
        $from = null;
        $fromStuff = preg_split('/[ \"\'\<\>:\(\)\[\]]/', $str);

        foreach ($fromStuff as $things) {
            if (strpos($things, '@') !== false) {
                $from = $things;
            }
        }

        return $from;
    }

    protected function findRecipient($per_rcpt)
    {
        $recipient = '';

        if (isset($per_rcpt['Original-recipient']) && $per_rcpt['Original-recipient']['addr'] !== '') {
            $recipient = $per_rcpt['Original-recipient']['addr'];
        } elseif (isset($per_rcpt['Final-recipient']) && $per_rcpt['Final-recipient']['addr'] !== '') {
            $recipient = $per_rcpt['Final-recipient']['addr'];
        }

        $recipient = $this->stripAngleBrackets($recipient);

        return $recipient;
    }

    protected function findType()
    {
        if ($this->looksLikeBounce) {
            return 'bounce';
        } elseif ($this->looksLikeFbl) {
            return 'fbl';
        } else {
            return false;
        }
    }

    protected function parseDsnFields($dsnFields)
    {
        if (! is_array($dsnFields)) {
            $dsnFields = explode("\r\n\r\n", $dsnFields);
        }

        $j = 0;

        reset($dsnFields);

        $hash = [
            'mime_header' => [],
            'per_message' => [],
            'per_recipient' => [],
        ];

        for ($i = 0; $i < count($dsnFields); $i++) {
            $dsnFields[$i] = trim($dsnFields[$i]);

            if ($i === 0) {
                $hash['mime_header'] = $dsnFields[0];
            } elseif ($i === 1 && ! preg_match('/(Final|Original)-Recipient/', $dsnFields[1])) {
                // some mta's don't output the per_message part, which means
                // the second element in the array should really be
                // per_recipient - test with Final-Recipient - which should always
                // indicate that the part is a per_recipient part
                $hash['per_message'] = $dsnFields[1];
            } else {
                if ($dsnFields[$i] === '--') {
                    continue;
                }

                $hash['per_recipient'][$j] = $dsnFields[$i];
                $j++;
            }
        }

        return $hash;
    }

    protected function formatStatusCode($code)
    {
        $result = [];

        if (preg_match('/([245]\.[01234567]\.\d{1,2})\s*(.*)/', $code, $matches)) {
            $result['code'] = $matches[1];
            $result['text'] = $matches[2];
        } elseif (preg_match('/([245])([01234567])(\d{1,2})[\s\-]*(.*)/', $code, $matches)) {
            $result['code'] = $matches[1] . '.' . $matches[2] . '.' . $matches[3];
            $result['text'] = $matches[4];
        }

        return $result;
    }

    protected function fetchStatusMessages($code)
    {
        $arr = explode('.', $code);

        $return_array = [];
        $return_array['code'] = BounceStatusCodes::codes()[$arr[0]];

        $code = $arr[1] . '.' . $arr[2];
        $return_array['subcode'] = BounceStatusCodes::subcodes()[$code] ?? $code;

        return $return_array;
    }

    protected function getActionFromStatusCode($code)
    {
        if (! $code) {
            return '';
        }

        $ret = $this->formatStatusCode($code);

        if ($ret) {
            $stat = intval($ret['code'][0]);
        } else {
            $stat = 1;
        }

        switch ($stat) {
            case 2:
                return 'success';
                break;
            case 4:
                return 'transient';
                break;
            case 5:
                return 'failed';
                break;
            default:
                return '';
                break;
        }
    }

    protected function decodeDiagnosticCode($diagnostic_code)
    {
        if (preg_match("/(\d\.\d\.\d)\s/", $diagnostic_code, $array)) {
            return $array[1];
        } elseif (preg_match("/(\d\d\d)[\s\-]/", $diagnostic_code, $array)) {
            return $array[1];
        }

        return false;
    }

    public function isBounce()
    {
        foreach (BounceSubjectList::values() as $s) {
            if (preg_match("/^$s/i", $this->headers['Subject'])) {
                return true;
            }
        }

        if (isset($this->headers['Precedence']) && strpos($this->headers['Precedence'], 'auto_reply') !== false) {
            return true;
        }

        $from = $this->findEmailAddresses($this->headers['From']);

        if (count($from) && preg_match("/^(postmaster|mailer-daemon)\@?/i", $from[0])) {
            return true;
        }

        return false;
    }

    /**
     * @param  $string  String to find email addresses in
     * @return array Returns an array of email addresses
     */
    protected function findEmailAddresses($string)
    {
        $regex = '/(?:[a-z0-9!#$%&\'*+\/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&\'*+\/=?^_`{|}~-]+)*|"(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21\x23-\x5b\x5d-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])*")@(?:(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?|\[(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?|[a-z0-9-]*[a-z0-9]:(?:[\x01-\x08\x0b\x0c\x0e-\x1f\x21-\x5a\x53-\x7f]|\\[\x01-\x09\x0b\x0c\x0e-\x7f])+)\])/';
        preg_match_all($regex, $string, $matches);

        if ($matches && ! empty($matches[0])) {
            return $matches[0];
        }

        return [];
    }

    // these functions are for feedback loops
    protected function isAnARF()
    {
        if (isset($this->headers['Content-type']['report-type']) && strpos($this->headers['Content-type']['report-type'], 'feedback-report') !== false) {
            return true;
        }

        if (isset($this->headers['X-loop']) && strpos($this->headers['X-loop'], 'scomp') !== false) {
            return true;
        }

        if (isset($this->headers['X-hmxmroriginalrecipient'])) {
            $this->isHotmailFbl = true;
            $this->recipient = $this->headers['X-hmxmroriginalrecipient'];

            return true;
        }

        if (isset($this->firstBody['X-hmxmroriginalrecipient'])) {
            $this->isHotmailFbl = true;
            $this->recipient = $this->firstBody['X-hmxmroriginalrecipient'];

            return true;
        }

        return false;
    }

    // look for common auto-responders
    protected function isAnAutoResponse()
    {
        $subj = isset($this->headers['Subject']) ? $this->headers['Subject'] : '';

        foreach (BounceAutoRespondList::values() as $a) {
            if (preg_match("/$a/i", $subj)) {
                return true;
            }
        }

        // AOL & gmail autoreply, maybe others.  RFC3834 Sectoin 5.1 suggests
        // other potential matches.
        // https://tools.ietf.org/html/rfc3834#section-5
        if (isset($this->headers['Auto-submitted']) && stripos($this->headers['Auto-submitted'], 'auto-replied') !== false) {
            return true;
        }

        if (isset($this->headers['Delivered-to']) && stripos($this->headers['Delivered-to'], 'autoresponder') !== false) {
            return true;
        }

        return false;
    }

    // use a perl regular expression to find the web beacon
    protected function findWebBeacon($body, $preg)
    {
        if (! $preg) {
            return '';
        }

        if (preg_match($preg, $body, $matches)) {
            return $matches[1];
        }

        return false;
    }

    protected function findXHeader($x_header)
    {
        $x_header = ucfirst(strtolower($x_header));
        // check the header
        if (isset($this->headers[$x_header])) {
            return $this->headers[$x_header];
        }

        // check the body too
        $tmp_bodies = $this->standardParser($this->bodies);
        if (isset($tmp_bodies[$x_header])) {
            return $tmp_bodies[$x_header];
        }

        return '';
    }

    private function stripAngleBrackets($recipient)
    {
        return str_replace(['<', '>'], '', $recipient);
    }

    /*The syntax of the final-recipient field is as follows:
    "Final-Recipient" ":" address-type ";" generic-address
    */
    private function formatFinalRecipientArray(array $recipient)
    {
        $output = ['addr' => '', 'type' => ''];

        if (strpos($recipient[0], '@') !== false) {
            $output['type'] = (! empty($recipient[1])) ? trim($recipient[1]) : 'unknown';
            $output['addr'] = $this->stripAngleBrackets($recipient[0]);
        } else {
            $output['type'] = trim($recipient[0]);
            $output['addr'] = $this->stripAngleBrackets($recipient[1]);
        }

        return $output;
    }
}
