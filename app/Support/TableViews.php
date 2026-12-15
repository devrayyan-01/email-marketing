<?php

namespace App\Support;

final class TableViews
{
    /** First entry is the default view for an existing URL. */
    public static function pages(): array
    {
        return match (request()->route()->getName()) {
            'audience.index' => ['segments'=>'Audience segments', 'lists'=>'Audience lists'],
            'outreach.index' => ['sequences'=>'Follow-up sequences', 'senders'=>'Sender profiles', 'activity'=>'Delivery and reply activity'],
            'outreach.sequences.show' => ['steps'=>'Messages and timing', 'recipients'=>'Recipients', 'performance'=>'Step performance', 'replies'=>'Replies'],
            'sendportal.templates.index' => ['templates'=>'Email templates', 'forms'=>'Signup forms', 'welcome'=>'Welcome sequence steps'],
            'workspaces.index' => ['workspaces'=>'Current workspaces', 'invitations'=>'Invitations'],
            'users.index' => auth()->user()->ownsWorkspace(auth()->user()->currentWorkspace)
                ? ['members'=>'Current members', 'invitations'=>'Pending invitations'] : [],
            default => [],
        };
    }

    public static function active(): ?string
    {
        $pages = self::pages();
        $view = request()->query('view');
        return is_string($view) && isset($pages[$view]) ? $view : array_key_first($pages);
    }
}
