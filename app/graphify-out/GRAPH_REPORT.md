# Graph Report - app  (2026-12-11)

## Corpus Check
- 118 files · ~17,700 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 745 nodes · 1511 edges · 45 communities (21 shown, 24 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 32 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d3af6e2c`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- DispatchWelcomeStep.php
- AppServiceProvider.php
- RegisterController.php
- Invitation
- InstallApplication
- Illuminate\Support\ServiceProvider
- Closure
- CampaignThumbnailController.php
- CountryImportController.php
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
- Illuminate\Http\RedirectResponse
- CampaignWorkbench.php
- Exception
- Workspace
- Illuminate\Http\Request
- RegisterController.php
- CampaignEditorController.php
- Workspace
- Controller
- User
- Sendportal\Base\Models\Campaign
- InvitationSignupController.php
- ApiTokenController.php
- Models/Workspace.php
- WorkspaceUsersController.php
- ConfirmPasswordController
- LoginController
- VerificationController
- ResetPasswordController

## God Nodes (most connected - your core abstractions)
1. `Controller` - 50 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `HasWorkspaces` - 13 edges
7. `AudienceController` - 12 edges
8. `OutreachController` - 12 edges
9. `Setup` - 12 edges
10. `LeadGeography` - 11 edges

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

## Communities (45 total, 24 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (13): {closure#2}(), PerformanceDashboardController, {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}() (+5 more)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.20
Nodes (3): ProfileController, CampaignWorkbenchController, ProfileUpdateRequest

### Community 3 - "DispatchWelcomeStep.php"
Cohesion: 0.13
Nodes (5): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (8): OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, WebhookSignature, {closure#1}(), {closure#2}()

### Community 5 - "RegisterController.php"
Cohesion: 0.07
Nodes (9): ChangePasswordController, RegisterController, ChangePasswordRequest, CreateWorkspaceRequest, {closure#1}(), WorkspaceInvitationStoreRequest, WorkspaceUpdateRequest, ValidInvitation (+1 more)

### Community 6 - "Invitation"
Cohesion: 0.16
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.16
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, AudienceCampaignDispatchService

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.11
Nodes (6): CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, SubscriberCountryController

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 29 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (11): AnalyticsRecordsController, AudienceController, CampaignEditorController, EditorAssetController, {closure#1}(), {closure#2}(), ReplyController, TrustProxies (+3 more)

### Community 31 - "RegisterController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), WorkspacesController, WorkspaceStoreRequest, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 33 - "Workspace"
Cohesion: 0.08
Nodes (8): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, MessageRateComparison, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 34 - "Controller"
Cohesion: 0.26
Nodes (3): ForgotPasswordController, Controller, RecordSelectionController

### Community 36 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.36
Nodes (3): {closure#1}(), EditorServiceProvider, CampaignApprovalGate

### Community 37 - "InvitationSignupController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), InvitationSignupController, PendingInvitationController, AcceptInvitation

### Community 38 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

## Knowledge Gaps
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Workspace`, `Illuminate\Contracts\View\View`, `User`, `Setup.php`, `RegisterController.php`, `Invitation`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `WorkspaceUsersController.php`, `Exception`, `RegisterController.php`?**
  _High betweenness centrality (0.105) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08414634146341464 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `AppServiceProvider.php`, `RegisterController.php`, `Invitation`, `CampaignThumbnailController.php`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\RedirectResponse`, `Exception`, `Illuminate\Http\Request`, `RegisterController.php`, `CampaignEditorController.php`, `Workspace`, `InvitationSignupController.php`, `ApiTokenController.php`, `WorkspaceUsersController.php`, `ConfirmPasswordController`, `LoginController`, `VerificationController`, `ResetPasswordController`?**
  _High betweenness centrality (0.104) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05152394775036284 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `AppServiceProvider.php`, `RegisterController.php`, `InvitationSignupController.php`, `InstallApplication`, `WorkspaceUsersController.php`, `Models/Workspace.php`, `Invitation`, `HorizonServiceProvider.php`, `Exception`, `Workspace`, `RegisterController.php`?**
  _High betweenness centrality (0.091) - this node is a cross-community bridge._
- **Should `DispatchWelcomeStep.php` be split into smaller, more focused modules?**
  _Cohesion score 0.12648221343873517 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06161616161616162 - nodes in this community are weakly interconnected._