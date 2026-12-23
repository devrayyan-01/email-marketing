from pathlib import Path
import imaplib
import sys

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from imap_replies import reconnect

calls = []
delays = []

def transient(account):
    calls.append(account)
    if len(calls) < 3:
        raise imaplib.IMAP4.abort('fixture disconnect')

reconnect(Path('fixture.json'), transient, delays.append)
assert len(calls) == 3 and delays == [1, 2]

calls.clear()
try:
    reconnect(Path('fixture.json'), lambda account: (_ for _ in ()).throw(ValueError('bad config')), delays.append)
except ValueError:
    pass
else:
    raise AssertionError('configuration errors must not retry')

print('PASS bounded IMAP reconnect and permanent error')
