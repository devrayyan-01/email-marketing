# Graph Report - app  (2026-12-09)

## Corpus Check
- 111 files · ~16,072 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 698 nodes · 1403 edges · 35 communities (17 shown, 18 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `df56c065`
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
- Illuminate\Http\Request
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
- Illuminate\Support\Facades\DB
- EnrollRecipients.php
- CampaignWorkbench.php
- Models/Workspace.php
- ChangePasswordController.php
- Invitation
- InvitationSignupController.php
- WorkspaceActivityController.php
- OutreachWebhookController.php
- WorkspaceInvitationStoreRequest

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
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (35 total, 18 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.07
Nodes (8): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, WorkspaceUsersController, RemoveUserFromWorkspace

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ApiTokenController, ProfileController, WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest (+1 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.07
Nodes (6): SmtpAdapter, AppServiceProvider, {closure#1}(), AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 5 - "RegisterController.php"
Cohesion: 0.12
Nodes (6): {closure#1}(), RegisterController, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (13): AudienceController, InvitationSignupController, CampaignWorkbenchController, CampaignReviewController, EditorAssetController, EditorSettingsController, {closure#1}(), MessageHistoryController (+5 more)

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.09
Nodes (8): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, ReplyState

### Community 12 - "User"
Cohesion: 0.15
Nodes (3): User, WorkspacesRepository, AddWorkspaceMember

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (8): CampaignThumbnailController, CampaignEditorController, {closure#1}(), {closure#1}(), AudienceCampaignDispatchService, SegmentMembership, CampaignApprovalGate, RenderCampaignHtml

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.08
Nodes (13): PerformanceDashboardController, {closure#1}(), {closure#2}(), ReplyController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}() (+5 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 30 - "Invitation"
Cohesion: 0.26
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 31 - "InvitationSignupController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), PendingInvitationController, AcceptInvitation

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.11
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

## Knowledge Gaps
- **18 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `OutreachWebhookController.php`, `RegisterController.php`, `Exception`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `EnrollRecipients.php`, `ChangePasswordController.php`, `Invitation`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.111) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06951219512195123 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Controller`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspaceInvitationStoreRequest`, `RegisterController.php`, `InstallApplication`, `Exception`, `Illuminate\Http\Request`, `User`, `EnrollRecipients.php`, `Models/Workspace.php`, `ChangePasswordController.php`, `Invitation`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.102) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Controller`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `HorizonServiceProvider.php`, `InstallApplication`, `Exception`, `Models/Workspace.php`, `ChangePasswordController.php`, `Invitation`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.07195121951219512 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07459677419354839 - nodes in this community are weakly interconnected._