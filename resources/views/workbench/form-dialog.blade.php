@php
    // Popup buttons use the same named Laravel routes.
    $actions = [
        'sendportal.subscribers.show' => ['Lead details', 'wide'],
        'sendportal.messages.show' => ['Message details', 'wide'],
        'sendportal.templates.show' => ['Template preview', 'canvas'],
        'replies.show' => ['Reply details', 'wide'],
        'replies.example' => ['Example reply', 'wide'],
        'sendportal.campaigns.create' => ['New campaign', 'wide'],
        'sendportal.campaigns.edit' => ['Edit campaign', 'wide'],
        'sendportal.campaigns.preview' => ['Campaign preview and sending', 'wide'],
        'sendportal.campaigns.confirm-cancel' => ['Cancel campaign', 'compact'],
        'sendportal.campaigns.destroy.confirm' => ['Delete campaign', 'compact'],
        'editor.index' => ['Campaign editor', 'wide'],
        'editor.campaigns.edit' => ['Design campaign', 'canvas'],
        'sendportal.subscribers.create' => ['Add lead', 'compact'],
        'sendportal.subscribers.edit' => ['Edit lead', 'compact'],
        'sendportal.subscribers.import' => ['Import leads', 'wide'],
        'sendportal.tags.create' => ['New list or tag', 'compact'],
        'sendportal.tags.edit' => ['Edit list or tag', 'compact'],
        'sendportal.templates.create' => ['New template', 'canvas'],
        'sendportal.templates.signup' => ['Create signup form', 'canvas'],
        'audience.forms.edit' => ['Edit signup form', 'canvas'],
        'sendportal.templates.edit' => ['Edit template', 'canvas'],
        'sendportal.email_services.create' => ['Add email service', 'compact'],
        'sendportal.email_services.edit' => ['Edit email service', 'compact'],
        'sendportal.email_services.test.create' => ['Test email service', 'compact'],
        'profile.edit' => ['Edit profile', 'compact'],
        'profile.password.edit' => ['Change password', 'compact'],
        'workspaces.edit' => ['Edit workspace', 'compact'],
    ];
    $formRoutes = [];
    foreach ($actions as $name => [$label, $size]) {
        $action = app('router')->getRoutes()->getByName($name);
        $parameters = array_fill_keys($action->parameterNames(), '__record__');
        $formRoutes[] = [route($name, $parameters, false), $label, $size];
    }
@endphp
<script type="application/json" id="wb-form-routes">@json($formRoutes)</script>
<dialog id="wb-form-dialog" aria-labelledby="wb-form-title">
    <header class="wb-form-heading">
        <button type="button" class="wb-form-back" aria-label="Back"><i class="fas fa-arrow-left" aria-hidden="true"></i><span>Back</span></button>
        <h2 id="wb-form-title"></h2>
        <button type="button" class="wb-form-close" aria-label="Close form" autofocus><i class="fas fa-times" aria-hidden="true"></i></button>
    </header>
    <div class="wb-form-body" aria-busy="false"></div>
</dialog>
<div class="wb-form-status" role="status" hidden></div>
