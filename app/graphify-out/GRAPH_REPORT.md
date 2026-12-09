# Graph Report - app  (2026-12-10)

## Corpus Check
- 117 files · ~17,396 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 736 nodes · 1490 edges · 44 communities (18 shown, 26 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `582ee815`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- AppServiceProvider.php
- WorkspaceInvitationStoreRequest
- Invitation
- InstallApplication
- Illuminate\Contracts\View\View
- Closure
- SendInvitation.php
- DispatchWelcomeStep.php
- HorizonServiceProvider.php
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
- Models/Workspace.php
- Exception
- Illuminate\Http\Request
- RegisterController.php
- ApiTokenController.php
- WorkspaceActivityController.php
- Controller
- WorkspacesRepository
- ChecksInvitations
- OutreachWebhookController.php
- WorkspaceUsersController.php
- ConfirmPasswordController
- LoginController
- VerificationController
- ResetPasswordController
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 50 edges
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
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (44 total, 26 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.21
Nodes (4): {closure#2}(), {closure#3}(), SubscriberCountryController, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (7): ChangePasswordController, WorkspacesController, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.07
Nodes (8): OutreachSenderContext, SmtpAdapter, AppServiceProvider, {closure#1}(), {closure#2}(), AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 6 - "Invitation"
Cohesion: 0.21
Nodes (4): PendingInvitationController, WorkspaceInvitationsController, Invitation, SendInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.09
Nodes (7): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, {closure#1}(), DispatchSubscribedMessage, ReplyState

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (8): CampaignThumbnailController, CountryImportController, CampaignEditorController, {closure#1}(), {closure#1}(), AudienceCampaignDispatchService, CampaignApprovalGate, RenderCampaignHtml

### Community 26 - "Illuminate\Support\Facades\DB"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 29 - "Exception"
Cohesion: 0.16
Nodes (3): {closure#1}(), SetupController, AcceptInvitation

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (13): AnalyticsRecordsController, AudienceController, InvitationSignupController, CampaignReviewController, EditorAssetController, EditorSettingsController, {closure#1}(), MessageHistoryController (+5 more)

### Community 31 - "RegisterController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), RegisterController, {closure#1}(), CreateWorkspace

### Community 32 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.07
Nodes (11): PublishWorkspaceActivity, PerformanceDashboardController, {closure#1}(), {closure#2}(), WorkspaceActivityController, DashboardPerformance, MessageRateComparison, WorkspaceActivity (+3 more)

### Community 35 - "WorkspacesRepository"
Cohesion: 0.15
Nodes (3): User, WorkspacesRepository, AddWorkspaceMember

## Knowledge Gaps
- **26 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `ApiTokenController.php`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `OutreachWebhookController.php`, `Invitation`, `ConfirmPasswordController`, `LoginController`, `Illuminate\Contracts\View\View`, `ResetPasswordController`, `VerificationController`, `WorkspaceUsersController.php`, `AppServiceProvider.php`, `Illuminate\Support\Facades\DB`, `Exception`, `Illuminate\Http\Request`, `RegisterController.php`?**
  _High betweenness centrality (0.106) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspacesRepository`, `Setup.php`, `WorkspaceInvitationStoreRequest`, `WorkspaceUsersController.php`, `InstallApplication`, `Illuminate\Contracts\View\View`, `Invitation`, `SendInvitation.php`, `Models/Workspace.php`, `Exception`, `Illuminate\Http\Request`, `RegisterController.php`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.07954545454545454 - nodes in this community are weakly interconnected._
- **Why does `User` connect `WorkspacesRepository` to `Setup.php`, `Workspace`, `AppServiceProvider.php`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `SendInvitation.php`, `HorizonServiceProvider.php`, `Models/Workspace.php`, `Exception`, `RegisterController.php`?**
  _High betweenness centrality (0.093) - this node is a cross-community bridge._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06507936507936508 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._