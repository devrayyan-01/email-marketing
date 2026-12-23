@extends('sendportal::layouts.app')
@section('title', 'Role guide')
@section('heading', 'Role guide')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading"><h2>Which access should I give?</h2>
            <a class="btn btn-light" href="{{ route('users.index') }}">People &amp; access</a>
        </header>
        <div class="wb-records" tabindex="0" aria-label="Role guide">
            <table class="table">
                <thead><tr><th>Access</th><th>What it allows</th><th>Who assigns it</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Super Admin</th><td>Owns this workspace, invites and removes people, manages delivery and grants access.</td><td>Workspace owner only</td></tr>
                    <tr><th scope="row">Admin</th><td>Member access plus changing ordinary teammates between Member and Reviewer.</td><td>Super Admin</td></tr>
                    <tr><th scope="row">Member</th><td>Works with leads, campaigns and templates. Can draft replies.</td><td>Super Admin or Admin</td></tr>
                    <tr><th scope="row">Reviewer</th><td>Read-only with permission to request design changes. Switching to Reviewer clears manager access and campaign assignments.</td><td>Super Admin or Admin</td></tr>
                    <tr><th scope="row">Automation manager</th><td>Additional access for an Admin or Member to publish journeys, approve emails and send replies.</td><td>Super Admin</td></tr>
                    <tr><th scope="row">Campaign reviewer</th><td>Can request changes for the selected campaign. Approval requires a different authorized teammate.</td><td>Super Admin</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
