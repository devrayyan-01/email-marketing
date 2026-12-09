# Graph Report - app  (2026-12-10)

## Corpus Check
- 117 files · ~17,359 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 735 nodes · 1487 edges · 33 communities (20 shown, 13 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 31 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `acb9367e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Workspace
- AppServiceProvider.php
- RegisterController.php
- Invitation
- InstallApplication
- Controller
- Closure
- SendInvitation.php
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
- Models/Workspace.php
- Exception
- Illuminate\Http\Request
- WorkspaceActivityController.php
- WorkspacesRepository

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
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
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

## Communities (33 total, 13 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.13
Nodes (5): {closure#2}(), CountryImportController, {closure#3}(), SubscriberCountryController, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (8): ApiTokenController, ChangePasswordController, ApiTokenStoreRequest, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest, ApiTokenRepository

### Community 3 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (8): OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, WebhookSignature, {closure#1}(), {closure#2}()

### Community 5 - "RegisterController.php"
Cohesion: 0.12
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

### Community 6 - "Invitation"
Cohesion: 0.20
Nodes (4): WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Controller"
Cohesion: 0.05
Nodes (12): ConfirmPasswordController, ForgotPasswordController, LoginController, ProfileController, ResetPasswordController, VerificationController, CampaignWorkbenchController, Controller (+4 more)

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 11 - "DispatchWelcomeStep.php"
Cohesion: 0.08
Nodes (7): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#1}(), DispatchWelcomeStep, ReplyState, WorkspaceActivity

### Community 12 - "User"
Cohesion: 0.16
Nodes (3): User, {closure#1}(), HorizonServiceProvider

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (11): CampaignThumbnailController, CampaignEditorController, {closure#1}(), AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider (+3 more)

### Community 26 - "Illuminate\Support\Facades\DB"
Cohesion: 0.11
Nodes (10): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 29 - "Exception"
Cohesion: 0.15
Nodes (3): SetupController, PendingInvitationController, AcceptInvitation

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (14): AnalyticsRecordsController, AudienceController, {closure#1}(), InvitationSignupController, CampaignReviewController, EditorAssetController, EditorSettingsController, {closure#1}() (+6 more)

### Community 33 - "WorkspaceActivityController.php"
Cohesion: 0.10
Nodes (9): PerformanceDashboardController, {closure#1}(), {closure#2}(), WorkspaceActivityController, DashboardPerformance, MessageRateComparison, {closure#2}(), {closure#4}() (+1 more)

### Community 35 - "WorkspacesRepository"
Cohesion: 0.13
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

## Knowledge Gaps
- **13 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `AppServiceProvider.php`, `RegisterController.php`, `Invitation`, `AppServiceProvider.php`, `Illuminate\Support\Facades\DB`, `Exception`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.106) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.13333333333333333 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `WorkspacesRepository`, `Setup.php`, `RegisterController.php`, `Invitation`, `InstallApplication`, `Controller`, `SendInvitation.php`, `Models/Workspace.php`, `Exception`?**
  _High betweenness centrality (0.097) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05152394775036284 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `WorkspacesRepository`, `InstallApplication`, `Controller`, `Invitation`, `SendInvitation.php`, `Models/Workspace.php`, `Exception`, `Illuminate\Http\Request`?**
  _High betweenness centrality (0.094) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.0784313725490196 - nodes in this community are weakly interconnected._
- **Should `Workspace` be split into smaller, more focused modules?**
  _Cohesion score 0.1422924901185771 - nodes in this community are weakly interconnected._