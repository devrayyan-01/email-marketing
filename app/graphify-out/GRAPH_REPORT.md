# Graph Report - app  (2026-12-15)

## Corpus Check
- 124 files · ~20,369 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 821 nodes · 1701 edges · 54 communities (22 shown, 32 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 36 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ab05d60a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\RedirectResponse
- AppServiceProvider.php
- AudienceController.php
- Illuminate\Foundation\Http\FormRequest
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- DispatchWelcomeStep.php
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
- OutreachWebhookController.php
- Illuminate\Http\Request
- WorkspaceActivityController.php
- WorkspacesController.php
- HorizonServiceProvider.php
- Illuminate\View\View
- Exception
- Exception
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- AudienceController
- Controller
- Workspace
- DispatchOutreachFollowups.php
- PublishWorkspaceActivity.php
- SequenceSchedule
- Illuminate\Support\ServiceProvider
- Sendportal\Base\Models\Campaign
- RegisterController.php
- Handler
- WorkspaceAnalytics.php
- Carbon\CarbonImmutable
- TrustProxies.php
- RecordSelectionController.php
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `AudienceController` - 16 edges
7. `OutreachController` - 16 edges
8. `NotificationFeed` - 13 edges
9. `HasWorkspaces` - 13 edges
10. `Setup` - 12 edges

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

## Communities (54 total, 32 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.10
Nodes (7): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.08
Nodes (10): ProfileController, CampaignWorkbenchController, {closure#1}(), CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 3 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.11
Nodes (6): CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, SubscriberCountryController

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (5): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}()

### Community 6 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (8): ApiTokenController, ApiTokenStoreRequest, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest, ApiTokenRepository

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (14): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+6 more)

### Community 11 - "Invitation"
Cohesion: 0.26
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 15 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "Illuminate\Http\Request"
Cohesion: 0.21
Nodes (3): EditorAssetController, NotificationController, WorkflowStatusController

### Community 27 - "WorkspaceActivityController.php"
Cohesion: 0.23
Nodes (4): {closure#2}(), WorkspaceActivityController, WorkspaceActivity, WorkspaceAnalytics

### Community 28 - "WorkspacesController.php"
Cohesion: 0.15
Nodes (5): {closure#1}(), WorkspacesController, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 30 - "Illuminate\View\View"
Cohesion: 0.17
Nodes (3): AnalyticsRecordsController, ChangePasswordController, WorkspaceTemplateController

### Community 33 - "Exception"
Cohesion: 0.15
Nodes (4): InvitationSignupController, PendingInvitationController, AcceptInvitation, AddWorkspaceMember

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 38 - "Controller"
Cohesion: 0.07
Nodes (8): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, WorkspaceUsersController, RemoveUserFromWorkspace

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 44 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.16
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, AudienceCampaignDispatchService

### Community 45 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.36
Nodes (3): {closure#1}(), EditorServiceProvider, CampaignApprovalGate

### Community 46 - "RegisterController.php"
Cohesion: 0.10
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

## Knowledge Gaps
- **32 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `Illuminate\Http\RedirectResponse`, `Illuminate\Foundation\Http\FormRequest`, `EnrollRecipients.php`, `Invitation`, `OutreachWebhookController.php`, `Illuminate\Http\Request`, `WorkspaceActivityController.php`, `WorkspacesController.php`, `Illuminate\View\View`, `Illuminate\Support\Facades\DB`, `Exception`, `Exception`, `CampaignEditorController.php`, `User`, `CampaignThumbnailController.php`, `AudienceController`, `RegisterController.php`, `RecordSelectionController.php`?**
  _High betweenness centrality (0.097) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10160427807486631 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Exception`, `Illuminate\Contracts\View\View`, `Exception`, `User`, `Illuminate\Foundation\Http\FormRequest`, `InstallApplication`, `Models/Workspace.php`, `Controller`, `Invitation`, `RegisterController.php`, `WorkspaceActivityController.php`, `WorkspacesController.php`?**
  _High betweenness centrality (0.095) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Exception`, `Exception`, `AppServiceProvider.php`, `Controller`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `RegisterController.php`, `WorkspacesController.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.080) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.08414634146341464 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\RedirectResponse` be split into smaller, more focused modules?**
  _Cohesion score 0.10526315789473684 - nodes in this community are weakly interconnected._