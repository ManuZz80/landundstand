<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\SnsMessageVerifier;

$topic = 'arn:aws:sns:eu-central-1:123456789012:landundstand-ses-events';
putenv('SES_SNS_TOPIC_ARN=' . $topic);
$_ENV['SES_SNS_TOPIC_ARN'] = $topic;
$key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
assert_true($key !== false, 'Private test key');
$csr = openssl_csr_new(['commonName' => 'sns.eu-central-1.amazonaws.com'], $key, ['digest_alg' => 'sha256']);
$certificateResource = openssl_csr_sign($csr, null, $key, 1, ['digest_alg' => 'sha256']);
assert_true($certificateResource !== false, 'Test certificate');
openssl_x509_export($certificateResource, $certificate);

$message = [
    'Type' => 'Notification',
    'MessageId' => 'security-fixture-message',
    'TopicArn' => $topic,
    'Subject' => 'Local fixture',
    'Message' => '{"eventType":"Delivery"}',
    'Timestamp' => '2026-11-28T10:00:00.000Z',
    'SignatureVersion' => '2',
    'SigningCertURL' => 'https://sns.eu-central-1.amazonaws.com/SimpleNotificationService-security-fixture.pem',
];
$canonical = "Message\n{$message['Message']}\nMessageId\n{$message['MessageId']}\nSubject\n{$message['Subject']}\nTimestamp\n{$message['Timestamp']}\nTopicArn\n{$message['TopicArn']}\nType\n{$message['Type']}\n";
openssl_sign($canonical, $signature, $key, OPENSSL_ALGO_SHA256);
$message['Signature'] = base64_encode($signature);
$verify = new SnsMessageVerifier();
$loader = static fn (string $url): string => $certificate;
assert_true($verify->verify($message, $loader), 'Valid signed notification accepted');
$changed = $message; $changed['Message'] .= 'x';
assert_true(!$verify->verify($changed, $loader), 'Changed message rejected');
$changed = $message; $changed['TopicArn'] = 'arn:aws:sns:eu-central-1:123456789012:other';
assert_true(!$verify->verify($changed, $loader), 'Other topic rejected');
$changed = $message; $changed['SigningCertURL'] = 'https://example.invalid/SimpleNotificationService-security-fixture.pem';
assert_true(!$verify->verify($changed, $loader), 'Other certificate host rejected');
assert_true($verify->trustedSubscribeUrl('https://sns.eu-central-1.amazonaws.com/?Action=ConfirmSubscription&Token=fixture'), 'Regional confirmation URL accepted');
assert_true(!$verify->trustedSubscribeUrl('https://sns.eu-central-1.amazonaws.com.example.invalid/?Action=ConfirmSubscription'), 'Lookalike confirmation host rejected');

echo "PASS 6 checks\n";
