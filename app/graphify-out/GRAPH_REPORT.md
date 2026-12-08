# Graph Report - app  (2026-12-08)

## Corpus Check
- 103 files · ~13,040 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 629 nodes · 1240 edges · 44 communities (13 shown, 31 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 22 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `bb31bbbb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- User
- Illuminate\Support\Facades\DB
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
- ApiTokenController.php
- HorizonServiceProvider.php
- AddWorkspaceMember
- InvitationSignupController.php
- Resources/Workspace.php
- Illuminate\Http\Request
- Illuminate\Contracts\View\View
- Exception
- RuntimeException
- EditorAssetController.php
- ConfirmPasswordController
- LoginController
- VerificationController
- ResetPasswordController
- WorkspacesRepository
- SendInvitation.php
- RedirectIfAuthenticated.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 46 edges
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
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `ConfirmPasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ConfirmPasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (44 total, 31 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (7): ChangePasswordController, WorkspacesController, ApiTokenStoreRequest, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 5 - "Illuminate\Support\Facades\DB"
Cohesion: 0.07
Nodes (10): CampaignEditorController, {closure#1}(), AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider, AudienceCampaignDispatchService (+2 more)

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Invitation"
Cohesion: 0.26
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 9 - "Closure"
Cohesion: 0.17
Nodes (5): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, ReviewerReadOnly

### Community 10 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (7): OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, WebhookSignature, {closure#1}()

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.06
Nodes (8): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, WorkspaceActivityController, {closure#1}(), DispatchWelcomeStep, ReplyState, WorkspaceActivity

### Community 12 - "RegisterController.php"
Cohesion: 0.09
Nodes (8): {closure#1}(), RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.23
Nodes (6): {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}(), EnrollRecipients

### Community 30 - "InvitationSignupController.php"
Cohesion: 0.31
Nodes (3): {closure#1}(), InvitationSignupController, AcceptInvitation

### Community 32 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (9): AudienceController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, SwitchWorkspaceController, TrustProxies (+1 more)

## Knowledge Gaps
- **31 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Http\Request`, `Illuminate\Contracts\View\View`, `Illuminate\Foundation\Http\FormRequest`, `Exception`, `EditorAssetController.php`, `ConfirmPasswordController`, `LoginController`, `VerificationController`, `ResetPasswordController`, `Illuminate\Support\Facades\DB`, `AppServiceProvider.php`, `DispatchWelcomeStep.php`, `RegisterController.php`, `Invitation`, `WorkspaceUsersController.php`, `ApiTokenController.php`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.118) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05673758865248227 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Exception`, `Workspace`, `RuntimeException`, `Illuminate\Foundation\Http\FormRequest`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `WorkspacesRepository`, `AppServiceProvider.php`, `SendInvitation.php`, `RegisterController.php`, `Models/Workspace.php`, `HorizonServiceProvider.php`, `AddWorkspaceMember`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.115) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.08266129032258064 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Http\Request`, `Illuminate\Foundation\Http\FormRequest`, `RuntimeException`, `User`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `WorkspacesRepository`, `SendInvitation.php`, `DispatchWelcomeStep.php`, `RegisterController.php`, `Models/Workspace.php`, `AddWorkspaceMember`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.101) - this node is a cross-community bridge._
- **Should `Illuminate\Support\Facades\DB` be split into smaller, more focused modules?**
  _Cohesion score 0.06868686868686869 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1092436974789916 - nodes in this community are weakly interconnected._