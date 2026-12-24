from pathlib import Path
import sys
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from provider_bridge import from_ses

base = {'mail':{'messageId':'relay-id','headers':[{'name':'Message-ID','value':'<original@sender.org>'}]},
        'notificationType':'Bounce','bounce':{'bounceType':'Transient','timestamp':'2026-12-01T10:00:00Z',
        'bouncedRecipients':[{'emailAddress':'x@recipient.org'}]}}
temporary, = from_ses(base)
assert temporary['event_type'] == 'bounce' and temporary['bounce_class'] == 'temporary'
base['bounce']['bounceType'] = 'Permanent'
permanent, = from_ses(base)
assert permanent['recipient'] == 'x@recipient.org' and permanent['bounce_class'] == 'permanent'
base['notificationType'] = 'Delivery'
base['delivery'] = {'recipients':['x@recipient.org'], 'timestamp':'2026-12-01T10:00:00Z'}
delivery = list(from_ses(base))[0]
assert delivery['message_reference'] == 'original@sender.org' and delivery['event_type'] == 'delivered'
base['notificationType'] = 'Complaint'
base['complaint'] = {'complainedRecipients':[{'emailAddress':'x@recipient.org'}], 'timestamp':'2026-12-01T10:00:00Z'}
assert list(from_ses(base))[0]['event_type'] == 'complaint'
print('PASS provider delivery, permanent bounce, transient failure and complaint mapping')
