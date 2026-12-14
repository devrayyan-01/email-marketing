# Graph Report - app  (2026-12-15)

## Corpus Check
- 123 files · ~19,487 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 804 nodes · 1654 edges · 49 communities (18 shown, 31 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 34 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `1580ab7d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\Request
- AppServiceProvider.php
- CampaignWorkbench.php
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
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
- Illuminate\Support\ServiceProvider
- DispatchOutreachFollowups.php
- WorkspaceActivityController.php
- SequenceSchedule
- PublishWorkspaceActivity.php
- Illuminate\View\View
- DispatchWelcomeStep.php
- InvitationSignupController.php
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- Exception
- Controller
- Workspace
- Resources/Workspace.php
- OutreachWebhookController.php
- Handler
- Sendportal\Base\Models\CampaignStatus
- Sendportal\Base\Models\Campaign
- RegisterController.php
- Carbon\CarbonImmutable
- SendInvitation.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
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

## Communities (49 total, 31 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.06
Nodes (11): ApiTokenController, ProfileController, CampaignWorkbenchController, {closure#1}(), WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest (+3 more)

### Community 3 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (13): AudienceController, CampaignReviewController, EditorAssetController, EditorSettingsController, NotificationController, OutreachController, RecordSelectionController, WorkflowStatusController (+5 more)

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.08
Nodes (6): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}(), {closure#3}()

### Community 6 - "CampaignWorkbench.php"
Cohesion: 0.14
Nodes (7): WorkspacesRepository, CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), TablePageSize

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.10
Nodes (13): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+5 more)

### Community 11 - "Invitation"
Cohesion: 0.20
Nodes (4): WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 15 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 27 - "WorkspaceActivityController.php"
Cohesion: 0.17
Nodes (6): {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 30 - "Illuminate\View\View"
Cohesion: 0.09
Nodes (6): AnalyticsRecordsController, ChangePasswordController, {closure#1}(), MessageHistoryController, WorkspaceTemplateController, ChangePasswordRequest

### Community 33 - "InvitationSignupController.php"
Cohesion: 0.17
Nodes (3): {closure#1}(), InvitationSignupController, AcceptInvitation

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 38 - "Controller"
Cohesion: 0.09
Nodes (6): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller

### Community 46 - "RegisterController.php"
Cohesion: 0.08
Nodes (8): {closure#1}(), RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

## Knowledge Gaps
- **31 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `InvitationSignupController.php`, `Illuminate\Contracts\View\View`, `Illuminate\Http\Request`, `CampaignThumbnailController.php`, `CampaignEditorController.php`, `Exception`, `OutreachWebhookController.php`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `WorkspaceActivityController.php`, `Illuminate\View\View`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07928118393234672 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `InvitationSignupController.php`, `Illuminate\Contracts\View\View`, `Illuminate\Http\Request`, `User`, `CampaignWorkbench.php`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `RegisterController.php`, `SendInvitation.php`, `WorkspaceActivityController.php`, `Illuminate\View\View`?**
  _High betweenness centrality (0.097) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `InvitationSignupController.php`, `Illuminate\Http\Request`, `AppServiceProvider.php`, `Exception`, `CampaignWorkbench.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `HorizonServiceProvider.php`, `RegisterController.php`, `SendInvitation.php`, `Illuminate\View\View`?**
  _High betweenness centrality (0.082) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.06259426847662142 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.06142410015649452 - nodes in this community are weakly interconnected._