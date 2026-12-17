import datetime
import hashlib
import hmac
import json
import sys
import tempfile
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import imap_replies as bridge

raw = (b'From: Reader <reader@recipient.org>\r\nSubject: Re: hello\r\n'
       b'Message-ID: <incoming@recipient.org>\r\nIn-Reply-To: <outgoing@sender.org>\r\n'
       b'Date: Wed, 10 Jun 2026 10:00:00 +0000\r\n\r\nPlease call me.')
data = bridge.reply(raw, 4)
assert data['message_reference'] == 'outgoing@sender.org' and data['recipient'] == 'reader@recipient.org'
assert data['reply_text'] == 'Please call me.' and data['event_type'] == 'reply'
assert bridge.reply(raw,4)['event_id'] == data['event_id']
assert bridge.reply(b'Auto-Submitted: auto-replied\r\n'+raw,4) is None
assert bridge.reply(b'From: someone@recipient.org\r\n\r\nHello',4) is None
assert bridge.reply(raw.replace(b'In-Reply-To',b'References'),4)['message_reference'] == 'outgoing@sender.org'
key = hashlib.sha256(raw).hexdigest()
req = bridge.signed_request('https://campaigns.sender.org', key, data)
stamp = req.get_header('X-outreach-timestamp')
assert req.get_header('X-outreach-signature') == hmac.new(key.encode(),stamp.encode()+b'.'+req.data,'sha256').hexdigest()
assert json.loads(req.data) == data

class FakeInbox:
    def response(self,name):
        return name, [b'88']
    def uid(self,op,*args):
        if op == 'SEARCH':
            return 'OK', [b'12 13']
        assert op == 'FETCH' and 'BODY.PEEK' in args[-1]
        return 'OK', [(b'RFC822.SIZE 200',raw.replace(b'incoming@',args[0]+b'@'))]

with tempfile.TemporaryDirectory() as work:
    cursor = Path(work)/'checkpoint'
    calls = []
    def submit(payload):
        calls.append(payload['event_id'])
        if len(calls) == 2:
            raise OSError('temporary')
    try:
        bridge.poll(FakeInbox(),4,cursor,submit)
    except OSError:
        pass
    bridge.poll(FakeInbox(),4,cursor,submit)
    bridge.poll(FakeInbox(),4,cursor,submit)
    assert len(calls) == 3 and calls[1] == calls[2] != calls[0]
print('PASS reply headers, automatic replies, signed requests, read-only fetch, checkpoint and retry')
