# Graph Report - app  (2026-12-08)

## Corpus Check
- 104 files · ~13,240 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 639 nodes · 1262 edges · 37 communities (13 shown, 24 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 22 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `899f7efd`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- User
- PublishWorkspaceActivity.php
- WorkspaceUsersController.php
- InstallApplication
- Invitation
- Closure
- AppServiceProvider.php
- DispatchWelcomeStep.php
- RegisterController.php
- RouteServiceProvider
- Kernel
- DnsReadiness
- EventServiceProvider.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Models/Workspace.php
- EnrollRecipients.php
- DispatchOutreachFollowups.php
- HorizonServiceProvider.php
- AddWorkspaceMember
- OutreachWebhookController.php
- Resources/Workspace.php
- Illuminate\Http\Request
- WorkspaceActivityController.php
- TrustProxies.php
- WorkspacesRepository

## God Nodes (most connected - your core abstractions)
1. `Controller` - 47 edges
2. `Workspace` - 41 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `AudienceController` - 12 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `StepInterface` - 11 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Models/User.php

## Import Cycles
- None detected.

## Communities (37 total, 24 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.07
Nodes (8): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, ChangePasswordRequest

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ApiTokenController, ProfileController, WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest (+1 more)

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Invitation"
Cohesion: 0.07
Nodes (9): {closure#1}(), SetupController, PendingInvitationController, WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, AcceptInvitation, {closure#1}() (+1 more)

### Community 9 - "Closure"
Cohesion: 0.12
Nodes (6): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly

### Community 10 - "AppServiceProvider.php"
Cohesion: 0.05
Nodes (13): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, AppServiceProvider, {closure#1}(), {closure#2}(), AudienceServiceProvider (+5 more)

### Community 12 - "RegisterController.php"
Cohesion: 0.12
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.13
Nodes (9): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+1 more)

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), DispatchOutreachFollowups, ReplyState

### Community 32 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (13): AudienceController, InvitationSignupController, CampaignEditorController, {closure#1}(), CampaignReviewController, EditorAssetController, EditorSettingsController, {closure#1}() (+5 more)

### Community 41 - "WorkspacesRepository"
Cohesion: 0.23
Nodes (4): {closure#1}(), WorkspacesRepository, {closure#1}(), CreateWorkspace

## Knowledge Gaps
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Http\Request`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspaceUsersController.php`, `Invitation`, `RegisterController.php`, `EnrollRecipients.php`, `OutreachWebhookController.php`?**
  _High betweenness centrality (0.120) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06533776301218161 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Illuminate\Http\Request`, `Setup.php`, `Workspace`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `WorkspacesRepository`, `AppServiceProvider.php`, `RegisterController.php`, `Models/Workspace.php`, `HorizonServiceProvider.php`, `AddWorkspaceMember`?**
  _High betweenness centrality (0.113) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05411764705882353 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Http\Request`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `Setup.php`, `User`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `WorkspacesRepository`, `RegisterController.php`, `Models/Workspace.php`, `AddWorkspaceMember`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.07435897435897436 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1092436974789916 - nodes in this community are weakly interconnected._