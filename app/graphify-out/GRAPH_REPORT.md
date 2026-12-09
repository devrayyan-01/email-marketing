# Graph Report - app  (2026-12-09)

## Corpus Check
- 113 files · ~16,606 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 705 nodes · 1421 edges · 37 communities (15 shown, 22 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `35504fa2`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Controller
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- SmtpAdapter.php
- RegisterController.php
- HorizonServiceProvider.php
- InstallApplication
- Illuminate\Contracts\View\View
- Closure
- WorkspacesRepository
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
- AppServiceProvider.php
- Illuminate\Support\Facades\DB
- CampaignWorkbench.php
- Invitation
- AcceptInvitation
- Illuminate\Http\Request
- WorkspaceInvitationStoreRequest
- OutreachWebhookController.php
- WorkspaceActivityController.php
- AddWorkspaceMember
- RegisterController.php
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 49 edges
2. `Workspace` - 45 edges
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
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (37 total, 22 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.06
Nodes (9): ApiTokenController, ConfirmPasswordController, ForgotPasswordController, ResetPasswordController, VerificationController, Controller, EditorAssetController, ApiTokenStoreRequest (+1 more)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.09
Nodes (6): ChangePasswordController, WorkspacesController, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Illuminate\Contracts\View\View"
Cohesion: 0.10
Nodes (6): LoginController, ProfileController, CampaignWorkbenchController, WorkspaceUsersController, ProfileUpdateRequest, RemoveUserFromWorkspace

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (10): {closure#1}(), DispatchSubscribedMessage, AppServiceProvider, {closure#1}(), AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider (+2 more)

### Community 26 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (14): CampaignThumbnailController, CampaignEditorController, {closure#1}(), {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}() (+6 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 28 - "Invitation"
Cohesion: 0.06
Nodes (8): SetupController, PendingInvitationController, WorkspaceInvitationsController, ApiToken, Invitation, {closure#2}(), {closure#1}(), SendInvitation

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (11): AnalyticsRecordsController, AudienceController, InvitationSignupController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController (+3 more)

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.07
Nodes (11): PublishWorkspaceActivity, PerformanceDashboardController, {closure#1}(), {closure#2}(), WorkspaceActivityController, DashboardPerformance, MessageRateComparison, WorkspaceActivity (+3 more)

### Community 35 - "RegisterController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), RegisterController, {closure#1}(), CreateWorkspace

## Knowledge Gaps
- **22 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `OutreachWebhookController.php`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `RegisterController.php`, `Illuminate\Contracts\View\View`, `AppServiceProvider.php`, `Illuminate\Support\Facades\DB`, `Invitation`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.111) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.05920444033302498 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `RegisterController.php`, `AddWorkspaceMember`, `InstallApplication`, `Illuminate\Contracts\View\View`, `WorkspacesRepository`, `User`, `Invitation`, `AcceptInvitation`, `Illuminate\Http\Request`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.103) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05203619909502263 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `AddWorkspaceMember`, `RegisterController.php`, `Workspace`, `Illuminate\Foundation\Http\FormRequest`, `HorizonServiceProvider.php`, `InstallApplication`, `Illuminate\Contracts\View\View`, `WorkspacesRepository`, `AppServiceProvider.php`, `Invitation`, `AcceptInvitation`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.09113300492610837 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1092436974789916 - nodes in this community are weakly interconnected._