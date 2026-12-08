# Graph Report - app  (2026-12-09)

## Corpus Check
- 112 files · ~16,364 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 701 nodes · 1412 edges · 42 communities (19 shown, 23 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f1a0030f`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- AppServiceProvider.php
- RegisterController.php
- HorizonServiceProvider.php
- InstallApplication
- Exception
- Closure
- Illuminate\Http\RedirectResponse
- DispatchWelcomeStep.php
- User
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
- CampaignThumbnailController.php
- EnrollRecipients.php
- CampaignWorkbench.php
- Invitation
- InvitationSignupController.php
- AudienceController.php
- Illuminate\Http\Request
- Illuminate\Contracts\View\View
- WorkspaceActivityController.php
- Workspace
- WorkspacesRepository
- EditorAssetController.php
- ConfirmPasswordController
- LoginController
- VerificationController
- TrustProxies.php
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 49 edges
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
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (42 total, 23 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.21
Nodes (3): ForgotPasswordController, ResetPasswordController, Controller

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ApiTokenController, ChangePasswordController, ApiTokenStoreRequest, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest (+1 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.05
Nodes (12): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, AppServiceProvider, {closure#1}(), AudienceServiceProvider, BroadcastServiceProvider (+4 more)

### Community 5 - "RegisterController.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), RegisterController, AcceptInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.07
Nodes (10): OutreachWebhookController, ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly (+2 more)

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "CampaignThumbnailController.php"
Cohesion: 0.17
Nodes (3): CampaignThumbnailController, {closure#1}(), RenderCampaignHtml

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.08
Nodes (13): PerformanceDashboardController, {closure#1}(), {closure#2}(), ReplyController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}() (+5 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 28 - "Invitation"
Cohesion: 0.06
Nodes (9): WorkspaceInvitationsController, {closure#1}(), WorkspaceInvitationStoreRequest, ApiToken, Invitation, {closure#2}(), ValidInvitation, SendInvitation (+1 more)

### Community 30 - "AudienceController.php"
Cohesion: 0.09
Nodes (5): AnalyticsRecordsController, AudienceController, {closure#1}(), MessageHistoryController, SegmentMembership

### Community 31 - "Illuminate\Http\Request"
Cohesion: 0.19
Nodes (4): EditorSettingsController, PendingInvitationController, SwitchWorkspaceController, WorkspaceUsersController

### Community 32 - "Illuminate\Contracts\View\View"
Cohesion: 0.18
Nodes (3): ProfileController, CampaignWorkbenchController, WorkspacesController

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.11
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 34 - "Workspace"
Cohesion: 0.18
Nodes (3): Workspace, AddWorkspaceMember, RemoveUserFromWorkspace

### Community 35 - "WorkspacesRepository"
Cohesion: 0.24
Nodes (4): {closure#1}(), WorkspacesRepository, {closure#1}(), CreateWorkspace

## Knowledge Gaps
- **23 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `EditorAssetController.php`, `ConfirmPasswordController`, `LoginController`, `RegisterController.php`, `VerificationController`, `Closure`, `Illuminate\Http\RedirectResponse`, `Exception`, `CampaignThumbnailController.php`, `EnrollRecipients.php`, `Invitation`, `InvitationSignupController.php`, `AudienceController.php`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.112) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Contracts\View\View`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `Workspace`, `WorkspacesRepository`, `RegisterController.php`, `Setup.php`, `InstallApplication`, `Exception`, `User`, `EnrollRecipients.php`, `Invitation`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.102) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.06543385490753911 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `Workspace`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `HorizonServiceProvider.php`, `InstallApplication`, `Exception`, `WorkspacesRepository`, `Invitation`, `InvitationSignupController.php`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.099) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05201636469900643 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1092436974789916 - nodes in this community are weakly interconnected._