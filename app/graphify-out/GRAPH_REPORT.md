# Graph Report - app  (2026-12-17)

## Corpus Check
- 125 files · ~20,995 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 835 nodes · 1733 edges · 47 communities (20 shown, 27 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 38 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `b1f3bd39`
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
- DispatchOutreachFollowups.php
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
- Illuminate\Http\Request
- Illuminate\Support\Facades\DB
- Illuminate\Support\ServiceProvider
- HorizonServiceProvider.php
- Sendportal\Base\Models\Campaign
- Exception
- Invitation
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- AudienceController
- Controller
- Workspace
- OutreachWebhookController.php
- WorkspaceInvitationStoreRequest
- RegisterController.php
- TrustProxies.php
- Resources/Workspace.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 47 edges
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

## Communities (47 total, 27 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.07
Nodes (11): ProfileController, CampaignWorkbenchController, {closure#1}(), ProfileUpdateRequest, CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

### Community 3 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (8): CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, {closure#1}(), SubscriptionController, SwitchWorkspaceController

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (5): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}()

### Community 6 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ApiTokenController, ChangePasswordController, WorkspacesController, ApiTokenStoreRequest, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest (+1 more)

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (14): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+6 more)

### Community 12 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 26 - "Illuminate\Http\Request"
Cohesion: 0.24
Nodes (3): EditorAssetController, NotificationController, WorkflowStatusController

### Community 27 - "Illuminate\Support\Facades\DB"
Cohesion: 0.08
Nodes (8): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, MessageRateComparison, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.16
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, AudienceCampaignDispatchService

### Community 30 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.27
Nodes (3): {closure#1}(), EditorServiceProvider, CampaignApprovalGate

### Community 33 - "Invitation"
Cohesion: 0.14
Nodes (5): {closure#1}(), InvitationSignupController, PendingInvitationController, Invitation, AcceptInvitation

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 35 - "User"
Cohesion: 0.10
Nodes (6): {closure#1}(), User, WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 38 - "Controller"
Cohesion: 0.07
Nodes (9): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, RecordSelectionController, WorkspaceUsersController (+1 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.15
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

## Knowledge Gaps
- **27 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Exception`, `Invitation`, `Illuminate\Contracts\View\View`, `CampaignEditorController.php`, `CampaignThumbnailController.php`, `AudienceController`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\RedirectResponse`, `OutreachWebhookController.php`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `Illuminate\View\View`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\DB`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.094) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08194905869324474 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Invitation`, `Illuminate\Contracts\View\View`, `User`, `Illuminate\Http\RedirectResponse`, `Exception`, `Illuminate\Foundation\Http\FormRequest`, `InstallApplication`, `Models/Workspace.php`, `WorkspaceInvitationStoreRequest`, `Controller`, `Invitation`, `RegisterController.php`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.093) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05673758865248227 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Exception`, `Invitation`, `AppServiceProvider.php`, `Controller`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `RegisterController.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.079) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.07149758454106281 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\RedirectResponse` be split into smaller, more focused modules?**
  _Cohesion score 0.09871794871794871 - nodes in this community are weakly interconnected._