import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from provider_bridge import from_ses, from_sendgrid, from_mailgun, from_postmark, from_brevo


class ProviderBridgeTest(unittest.TestCase):
    def test_sendgrid_batch_and_required_reference(self):
        event = [{'event': 'delivered', 'sg_event_id': 'sg-1', 'timestamp': 1766320000,
                  'email': 'A@example.org', 'custom_args': {'message_reference': '<ref-1>'}}]
        self.assertEqual('ref-1', list(from_sendgrid(event))[0]['message_reference'])
        self.assertEqual('a@example.org', list(from_sendgrid(event))[0]['recipient'])
        del event[0]['custom_args']
        with self.assertRaises(ValueError):
            list(from_sendgrid(event))

    def test_mailgun_permanent_failure_only(self):
        base = {'event-data': {'id': 'mg-1', 'event': 'failed', 'severity': 'temporary',
                'timestamp': 1766320000, 'recipient': 'a@example.org',
                'user-variables': {'message_reference': 'ref-1'}}}
        self.assertEqual('temporary', list(from_mailgun(base))[0]['bounce_class'])
        base['event-data']['severity'] = 'permanent'
        self.assertEqual('bounce', list(from_mailgun(base))[0]['event_type'])
        self.assertEqual('permanent', list(from_mailgun(base))[0]['bounce_class'])

    def test_postmark_hard_bounce_only(self):
        event = {'RecordType': 'Bounce', 'Type': 'SoftBounce', 'ID': 10,
                 'ReceivedAt': '2026-12-21T12:00:00Z', 'Email': 'a@example.org',
                 'Metadata': {'message_reference': 'ref-1'}}
        self.assertEqual('temporary', list(from_postmark(event))[0]['bounce_class'])
        event['Type'] = 'HardBounce'
        self.assertEqual('bounce', list(from_postmark(event))[0]['event_type'])
        self.assertEqual('permanent', list(from_postmark(event))[0]['bounce_class'])

    def test_ses_transient_bounce_is_reported(self):
        event = {'notificationType': 'Bounce', 'bounce': {'bounceType': 'Transient',
                 'timestamp': '2026-12-21T12:00:00Z', 'bouncedRecipients': [{'emailAddress': 'a@example.org'}]},
                 'mail': {'messageId': 'ses-1', 'headers': [{'name': 'Message-ID', 'value': '<ref-1>'}]}}
        self.assertEqual('temporary', list(from_ses(event))[0]['bounce_class'])

    def test_brevo_requires_original_reference_and_event_id(self):
        event = {'event': 'hard_bounce', 'id': 'br-1', 'date': '2026-12-21T12:00:00Z',
                 'email': 'a@example.org', 'message_reference': 'ref-1'}
        self.assertEqual('bounce', list(from_brevo(event))[0]['event_type'])
        event['event'] = 'soft_bounce'
        self.assertEqual('temporary', list(from_brevo(event))[0]['bounce_class'])
        del event['id']
        with self.assertRaises(ValueError):
            list(from_brevo(event))


if __name__ == '__main__':
    unittest.main()
