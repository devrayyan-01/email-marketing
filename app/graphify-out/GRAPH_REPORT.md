# Graph Report - app  (2026-12-09)

## Corpus Check
- 113 files · ~16,485 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 704 nodes · 1419 edges · 36 communities (16 shown, 20 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ed050e67`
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
- SendInvitation.php
- Closure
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
- Invitation
- InvitationSignupController.php
- Illuminate\Http\Request
- WorkspaceInvitationStoreRequest
- OutreachWebhookController.php
- WorkspaceActivityController.php
- WorkspacesRepository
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
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (36 total, 20 thin omitted)

### Community 0 - "Controller"
Cohesion: 0.06
Nodes (8): ChangePasswordController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, ChangePasswordRequest

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (10): ApiTokenController, ProfileController, CampaignWorkbenchController, WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest (+2 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (6): OutreachSenderContext, SmtpAdapter, ApiToken, AppServiceProvider, {closure#1}(), {closure#2}()

### Community 5 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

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
Cohesion: 0.13
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "Illuminate\Support\Facades\DB"
Cohesion: 0.05
Nodes (11): CampaignThumbnailController, CampaignEditorController, {closure#1}(), EditorAssetController, AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider (+3 more)

### Community 26 - "EnrollRecipients.php"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 28 - "Invitation"
Cohesion: 0.21
Nodes (4): PendingInvitationController, WorkspaceInvitationsController, Invitation, SendInvitation

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (13): AnalyticsRecordsController, AudienceController, InvitationSignupController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController (+5 more)

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.07
Nodes (11): PublishWorkspaceActivity, PerformanceDashboardController, {closure#1}(), {closure#2}(), WorkspaceActivityController, DashboardPerformance, MessageRateComparison, WorkspaceActivity (+3 more)

### Community 35 - "WorkspacesRepository"
Cohesion: 0.15
Nodes (5): {closure#1}(), SetupController, WorkspacesRepository, {closure#1}(), CreateWorkspace

## Knowledge Gaps
- **20 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `OutreachWebhookController.php`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspacesRepository`, `RegisterController.php`, `Illuminate\Support\Facades\DB`, `EnrollRecipients.php`, `Invitation`, `InvitationSignupController.php`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.111) - this node is a cross-community bridge._
- **Should `Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06342494714587738 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Controller`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspacesRepository`, `AppServiceProvider.php`, `RegisterController.php`, `InstallApplication`, `SendInvitation.php`, `Models/Workspace.php`, `User`, `Invitation`, `InvitationSignupController.php`, `Illuminate\Http\Request`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.102) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05333333333333334 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Controller`, `WorkspacesRepository`, `Workspace`, `RegisterController.php`, `AppServiceProvider.php`, `InstallApplication`, `HorizonServiceProvider.php`, `SendInvitation.php`, `Invitation`, `InvitationSignupController.php`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.099) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.0696969696969697 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07526881720430108 - nodes in this community are weakly interconnected._