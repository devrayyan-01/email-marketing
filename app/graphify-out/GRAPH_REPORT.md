# Graph Report - app  (2026-12-17)

## Corpus Check
- 126 files · ~21,695 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 848 nodes · 1763 edges · 55 communities (20 shown, 35 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 39 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `c2a90a7b`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Http\Request
- AppServiceProvider.php
- AudienceController.php
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- Illuminate\Contracts\View\View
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
- Illuminate\View\View
- PublishWorkspaceActivity.php
- Carbon\CarbonImmutable
- Illuminate\Support\ServiceProvider
- HorizonServiceProvider.php
- Illuminate\Http\RedirectResponse
- SendInvitation.php
- Illuminate\View\View
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- AudienceController
- Controller
- Workspace
- OutreachWebhookController.php
- Sendportal\Base\Models\Campaign
- WorkspaceInvitationStoreRequest
- DispatchSubscribedMessage.php
- SmtpAdapter.php
- RegisterController.php
- MessageHistoryController.php
- Sendportal\Base\Models\Message
- SubscriptionController.php
- SignupAttribution.php
- TrustProxies.php
- Invitation
- Resources/Workspace.php
- .update

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 48 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 17 edges
7. `AudienceController` - 16 edges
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

## Communities (55 total, 35 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.06
Nodes (10): ApiTokenController, ChangePasswordController, WorkspacesController, ApiTokenStoreRequest, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest (+2 more)

### Community 3 - "Illuminate\Http\Request"
Cohesion: 0.21
Nodes (4): CampaignReviewController, NotificationController, WorkflowStatusController, SwitchWorkspaceController

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.12
Nodes (3): AppServiceProvider, {closure#1}(), {closure#4}()

### Community 6 - "WorkspacesRepository"
Cohesion: 0.13
Nodes (5): {closure#1}(), SetupController, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (14): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+6 more)

### Community 11 - "Invitation"
Cohesion: 0.20
Nodes (3): WorkspaceInvitationsController, OwnsCurrentWorkspace, SendInvitation

### Community 12 - "Illuminate\Contracts\View\View"
Cohesion: 0.07
Nodes (10): ProfileController, CampaignWorkbenchController, {closure#1}(), CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}() (+2 more)

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 27 - "Carbon\CarbonImmutable"
Cohesion: 0.08
Nodes (7): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule, MessageRateComparison

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.17
Nodes (4): AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider, AudienceCampaignDispatchService

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 35 - "User"
Cohesion: 0.15
Nodes (3): {closure#1}(), User, AddWorkspaceMember

### Community 38 - "Controller"
Cohesion: 0.05
Nodes (10): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, EditorAssetController, RecordSelectionController (+2 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 52 - "Invitation"
Cohesion: 0.18
Nodes (3): PendingInvitationController, Invitation, AcceptInvitation

## Knowledge Gaps
- **35 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `SendInvitation.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\Request`, `User`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Controller`, `WorkspaceInvitationStoreRequest`, `Illuminate\Contracts\View\View`, `Invitation`, `RegisterController.php`, `Invitation`, `PublishWorkspaceActivity.php`?**
  _High betweenness centrality (0.094) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.080338266384778 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\View\View`, `Illuminate\Foundation\Http\FormRequest`, `User`, `CampaignThumbnailController.php`, `AudienceController`, `CampaignEditorController.php`, `Illuminate\Http\Request`, `OutreachWebhookController.php`, `WorkspacesRepository`, `EnrollRecipients.php`, `Invitation`, `Illuminate\Contracts\View\View`, `RegisterController.php`, `Invitation`, `.update`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.094) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `SendInvitation.php`, `AppServiceProvider.php`, `Controller`, `WorkspacesRepository`, `Models/Workspace.php`, `InstallApplication`, `Workspace`, `Invitation`, `RegisterController.php`, `Invitation`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.078) - this node is a cross-community bridge._
- **Should `Illuminate\Foundation\Http\FormRequest` be split into smaller, more focused modules?**
  _Cohesion score 0.06090808416389812 - nodes in this community are weakly interconnected._
- **Should `AppServiceProvider.php` be split into smaller, more focused modules?**
  _Cohesion score 0.125 - nodes in this community are weakly interconnected._