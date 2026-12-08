# Graph Report - app  (2026-12-09)

## Corpus Check
- 110 files · ~15,896 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 692 nodes · 1392 edges · 41 communities (17 shown, 24 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2c08347d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- AppServiceProvider.php
- RegisterController.php
- User
- InstallApplication
- Exception
- Closure
- Illuminate\Http\Request
- DispatchWelcomeStep.php
- AcceptInvitation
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
- Illuminate\Support\Facades\DB
- EnrollRecipients.php
- CampaignWorkbench.php
- Illuminate\Http\RedirectResponse
- Invitation
- Illuminate\View\View
- WorkspaceActivityController.php
- OutreachController.php
- OutreachWebhookController.php
- WorkspaceInvitationStoreRequest
- Resources/Workspace.php
- .request
- TrustProxies.php
- CampaignReviewController

## God Nodes (most connected - your core abstractions)
1. `Controller` - 48 edges
2. `Workspace` - 44 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `AudienceController` - 12 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `StepInterface` - 11 edges

## Surprising Connections (you probably didn't know these)
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php
- `ProfileController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ProfileController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (41 total, 24 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.07
Nodes (8): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, WorkspaceUsersController, RemoveUserFromWorkspace

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (10): ApiTokenController, ProfileController, CampaignWorkbenchController, WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest (+2 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.07
Nodes (7): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, ApiToken, {closure#1}(), {closure#2}()

### Community 5 - "RegisterController.php"
Cohesion: 0.08
Nodes (5): ChangePasswordController, RegisterController, ChangePasswordRequest, ValidInvitation, ChecksInvitations

### Community 6 - "User"
Cohesion: 0.16
Nodes (4): {closure#1}(), User, {closure#1}(), HorizonServiceProvider

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.12
Nodes (6): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly

### Community 10 - "Illuminate\Http\Request"
Cohesion: 0.18
Nodes (4): InvitationSignupController, EditorAssetController, EditorSettingsController, SwitchWorkspaceController

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.10
Nodes (6): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 12 - "AcceptInvitation"
Cohesion: 0.13
Nodes (6): {closure#1}(), WorkspacesRepository, AcceptInvitation, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (11): CampaignThumbnailController, CampaignEditorController, {closure#1}(), AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider (+3 more)

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.08
Nodes (12): PerformanceDashboardController, {closure#1}(), {closure#2}(), ReplyController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}() (+4 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 30 - "Invitation"
Cohesion: 0.16
Nodes (5): PendingInvitationController, WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.18
Nodes (6): {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

## Knowledge Gaps
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\View\View`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `OutreachWebhookController.php`, `RegisterController.php`, `User`, `CampaignReviewController`, `Exception`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `EnrollRecipients.php`, `Illuminate\Http\RedirectResponse`, `Invitation`?**
  _High betweenness centrality (0.112) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06951219512195123 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Controller`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspaceInvitationStoreRequest`, `RegisterController.php`, `AppServiceProvider.php`, `InstallApplication`, `Exception`, `Illuminate\Http\Request`, `AcceptInvitation`, `EnrollRecipients.php`, `Models/Workspace.php`, `Invitation`?**
  _High betweenness centrality (0.103) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Controller`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `InstallApplication`, `Exception`, `AcceptInvitation`, `Models/Workspace.php`, `Invitation`?**
  _High betweenness centrality (0.101) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.0696969696969697 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07051282051282051 - nodes in this community are weakly interconnected._