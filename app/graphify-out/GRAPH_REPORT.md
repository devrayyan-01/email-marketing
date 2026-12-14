# Graph Report - app  (2026-12-15)

## Corpus Check
- 123 files · ~20,015 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 812 nodes · 1679 edges · 43 communities (19 shown, 24 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 34 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `da9fb590`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\Request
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
- WorkspaceUsersController.php
- DispatchOutreachFollowups.php
- WorkspacesController.php
- HorizonServiceProvider.php
- Illuminate\View\View
- SendInvitation.php
- Exception
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- AddWorkspaceMember
- Controller
- Workspace
- Sendportal\Base\Models\CampaignStatus
- Sendportal\Base\Models\Campaign
- RegisterController.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 47 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `AudienceController` - 16 edges
7. `OutreachController` - 16 edges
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
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (43 total, 24 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.11
Nodes (8): ProfileController, CampaignWorkbenchController, {closure#1}(), CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 3 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (10): AudienceController, CampaignReviewController, EditorSettingsController, NotificationController, OutreachController, RecordSelectionController, WorkflowStatusController, SwitchWorkspaceController (+2 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (9): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, AppServiceProvider, {closure#1}(), AudienceServiceProvider, BroadcastServiceProvider (+1 more)

### Community 6 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.10
Nodes (5): ChangePasswordController, ChangePasswordRequest, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceUpdateRequest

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
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.05
Nodes (12): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, ReplyState, SequenceSchedule, MessageRateComparison (+4 more)

### Community 28 - "WorkspacesController.php"
Cohesion: 0.15
Nodes (4): WorkspacesController, WorkspaceStoreRequest, WorkspacesRepository, CreateWorkspace

### Community 30 - "Illuminate\View\View"
Cohesion: 0.14
Nodes (4): AnalyticsRecordsController, {closure#1}(), MessageHistoryController, WorkspaceTemplateController

### Community 33 - "Exception"
Cohesion: 0.13
Nodes (4): InvitationSignupController, SetupController, PendingInvitationController, AcceptInvitation

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 35 - "User"
Cohesion: 0.18
Nodes (4): {closure#1}(), {closure#1}(), User, {closure#1}()

### Community 38 - "Controller"
Cohesion: 0.05
Nodes (10): ApiTokenController, ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, EditorAssetController (+2 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.12
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

## Knowledge Gaps
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Exception`, `Illuminate\Contracts\View\View`, `User`, `Illuminate\Http\Request`, `CampaignThumbnailController.php`, `Illuminate\Foundation\Http\FormRequest`, `CampaignEditorController.php`, `EnrollRecipients.php`, `Invitation`, `Sendportal\Base\Models\Campaign`, `RegisterController.php`, `OutreachWebhookController.php`, `WorkspaceUsersController.php`, `DispatchOutreachFollowups.php`, `WorkspacesController.php`, `Illuminate\View\View`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08194905869324474 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Exception`, `Illuminate\Contracts\View\View`, `Illuminate\Http\Request`, `User`, `AddWorkspaceMember`, `Illuminate\Foundation\Http\FormRequest`, `InstallApplication`, `Models/Workspace.php`, `SendInvitation.php`, `Invitation`, `RegisterController.php`, `WorkspaceUsersController.php`, `DispatchOutreachFollowups.php`, `WorkspacesController.php`?**
  _High betweenness centrality (0.096) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `SendInvitation.php`, `Exception`, `AppServiceProvider.php`, `AddWorkspaceMember`, `Illuminate\Foundation\Http\FormRequest`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `RegisterController.php`, `WorkspaceUsersController.php`, `WorkspacesController.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.081) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.10887096774193548 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.074034902168165 - nodes in this community are weakly interconnected._