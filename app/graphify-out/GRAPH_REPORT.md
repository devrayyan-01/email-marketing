# Graph Report - app  (2026-12-15)

## Corpus Check
- 121 files · ~19,036 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 787 nodes · 1612 edges · 35 communities (18 shown, 17 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 34 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `3a72279d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Http\Request
- AppServiceProvider.php
- AudienceController.php
- Illuminate\Contracts\View\View
- InstallApplication
- AddWorkspaceMember
- Closure
- EnrollRecipients.php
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
- Illuminate\Http\Request
- Illuminate\View\View
- CreateWorkspace.php
- InvitationSignupController.php
- User
- Illuminate\Support\Facades\DB
- Exception
- Controller
- Invitation
- Resources/Workspace.php
- RegisterController.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 51 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 16 edges
7. `AudienceController` - 14 edges
8. `HasWorkspaces` - 13 edges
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

## Communities (35 total, 17 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (8): ApiTokenController, ChangePasswordController, ApiTokenStoreRequest, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest, ApiTokenRepository

### Community 3 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (12): AudienceController, CampaignReviewController, EditorAssetController, EditorSettingsController, OutreachController, RecordSelectionController, WorkflowStatusController, PendingInvitationController (+4 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (8): OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, WebhookSignature, AppServiceProvider, {closure#1}()

### Community 6 - "Illuminate\Contracts\View\View"
Cohesion: 0.10
Nodes (9): ProfileController, CampaignWorkbenchController, {closure#1}(), ProfileUpdateRequest, CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}() (+1 more)

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.11
Nodes (11): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+3 more)

### Community 15 - "DnsReadiness"
Cohesion: 0.13
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 27 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (12): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, ReplyState, SequenceSchedule, MessageRateComparison (+4 more)

### Community 30 - "Illuminate\View\View"
Cohesion: 0.12
Nodes (5): AnalyticsRecordsController, {closure#1}(), MessageHistoryController, SetupController, WorkspaceTemplateController

### Community 33 - "InvitationSignupController.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), InvitationSignupController, AcceptInvitation

### Community 36 - "Illuminate\Support\Facades\DB"
Cohesion: 0.05
Nodes (10): CampaignThumbnailController, CampaignEditorController, {closure#1}(), AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider, AudienceCampaignDispatchService (+2 more)

### Community 37 - "Exception"
Cohesion: 0.24
Nodes (3): WorkspacesController, WorkspacesRepository, CreateWorkspace

### Community 38 - "Controller"
Cohesion: 0.09
Nodes (6): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller

### Community 39 - "Invitation"
Cohesion: 0.05
Nodes (10): WorkspaceInvitationsController, {closure#1}(), WorkspaceInvitationStoreRequest, ApiToken, Invitation, Workspace, {closure#3}(), {closure#1}() (+2 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

## Knowledge Gaps
- **17 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Invitation` to `CountryImportController.php`, `InvitationSignupController.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\Request`, `User`, `Exception`, `Illuminate\Contracts\View\View`, `InstallApplication`, `AddWorkspaceMember`, `RegisterController.php`, `DnsReadiness`, `Illuminate\Http\Request`, `CreateWorkspace.php`?**
  _High betweenness centrality (0.099) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08194905869324474 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `InvitationSignupController.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `AppServiceProvider.php`, `Illuminate\Contracts\View\View`, `Invitation`, `Exception`, `EnrollRecipients.php`, `RegisterController.php`, `Illuminate\Http\Request`, `Illuminate\View\View`?**
  _High betweenness centrality (0.099) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `InvitationSignupController.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\Request`, `AppServiceProvider.php`, `Exception`, `InstallApplication`, `Invitation`, `AddWorkspaceMember`, `HorizonServiceProvider.php`, `RegisterController.php`, `DnsReadiness`, `Illuminate\View\View`, `CreateWorkspace.php`?**
  _High betweenness centrality (0.084) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.0641025641025641 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.06806526806526807 - nodes in this community are weakly interconnected._