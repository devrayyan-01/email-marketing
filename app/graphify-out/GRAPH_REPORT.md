# Graph Report - app  (2026-12-12)

## Corpus Check
- 119 files · ~17,741 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 750 nodes · 1519 edges · 37 communities (18 shown, 19 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 32 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a42bbaaa`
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
- Illuminate\Support\Facades\DB
- Closure
- EnrollRecipients.php
- OutreachWebhookController.php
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
- AddWorkspaceMember
- SendInvitation.php
- CampaignWorkbench.php
- Exception
- Workspace
- Illuminate\Http\Request
- Illuminate\Foundation\Http\FormRequest
- Resources/Workspace.php
- Workspace
- User
- Controller
- Models/Workspace.php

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
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (37 total, 19 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.14
Nodes (4): LoginController, ProfileController, CampaignWorkbenchController, ProfileUpdateRequest

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}(), {closure#2}()

### Community 5 - "RegisterController.php"
Cohesion: 0.12
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

### Community 6 - "Invitation"
Cohesion: 0.16
Nodes (5): PendingInvitationController, WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 8 - "Illuminate\Support\Facades\DB"
Cohesion: 0.05
Nodes (11): CampaignThumbnailController, CampaignEditorController, {closure#1}(), AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, {closure#1}(), EditorServiceProvider (+3 more)

### Community 9 - "Closure"
Cohesion: 0.09
Nodes (8): WorkspaceTemplateController, ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 27 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 28 - "Exception"
Cohesion: 0.16
Nodes (3): {closure#1}(), SetupController, AcceptInvitation

### Community 30 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (12): AnalyticsRecordsController, AudienceController, InvitationSignupController, CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController (+4 more)

### Community 31 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (11): ChangePasswordController, {closure#1}(), WorkspacesController, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest, WorkspacesRepository (+3 more)

### Community 33 - "Workspace"
Cohesion: 0.06
Nodes (11): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, ReplyState, MessageRateComparison, WorkspaceActivity (+3 more)

### Community 35 - "User"
Cohesion: 0.15
Nodes (3): WorkspaceUsersController, User, RemoveUserFromWorkspace

### Community 38 - "Controller"
Cohesion: 0.06
Nodes (9): ApiTokenController, ConfirmPasswordController, ForgotPasswordController, ResetPasswordController, VerificationController, Controller, EditorAssetController, ApiTokenStoreRequest (+1 more)

## Knowledge Gaps
- **19 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Workspace`, `Illuminate\Contracts\View\View`, `User`, `Setup.php`, `RegisterController.php`, `Invitation`, `InstallApplication`, `Models/Workspace.php`, `AddWorkspaceMember`, `SendInvitation.php`, `Exception`, `Illuminate\Http\Request`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.105) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08194905869324474 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Workspace`, `Illuminate\Contracts\View\View`, `User`, `RegisterController.php`, `Invitation`, `Illuminate\Support\Facades\DB`, `EnrollRecipients.php`, `OutreachWebhookController.php`, `Exception`, `Illuminate\Http\Request`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.104) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05152394775036284 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `AppServiceProvider.php`, `RegisterController.php`, `Invitation`, `Models/Workspace.php`, `InstallApplication`, `HorizonServiceProvider.php`, `AddWorkspaceMember`, `SendInvitation.php`, `Exception`, `Workspace`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.091) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.1383399209486166 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07657657657657657 - nodes in this community are weakly interconnected._