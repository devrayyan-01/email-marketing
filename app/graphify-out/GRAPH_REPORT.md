# Graph Report - app  (2026-12-15)

## Corpus Check
- 123 files · ~19,615 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 805 nodes · 1659 edges · 43 communities (20 shown, 23 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 34 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4c53e1b6`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\Request
- AppServiceProvider.php
- AudienceController.php
- CampaignWorkbench.php
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- RegisterController.php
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
- ChecksInvitations
- DispatchOutreachFollowups.php
- .forRequest
- Illuminate\View\View
- Exception
- CampaignEditorController.php
- User
- CampaignThumbnailController.php
- Invitation
- Controller
- Workspace
- Resources/Workspace.php
- Sendportal\Base\Models\CampaignStatus
- Sendportal\Base\Models\Campaign
- OutreachWebhookController.php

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

## Communities (43 total, 23 thin omitted)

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
Nodes (5): {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, {closure#1}()

### Community 6 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.11
Nodes (7): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (13): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+5 more)

### Community 11 - "Invitation"
Cohesion: 0.21
Nodes (3): WorkspaceInvitationsController, OwnsCurrentWorkspace, SendInvitation

### Community 12 - "RegisterController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), RegisterController, {closure#1}(), CreateWorkspace

### Community 15 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.05
Nodes (13): {closure#1}(), DispatchOutreachFollowups, PublishWorkspaceActivity, Handler, {closure#2}(), WorkspaceActivityController, ReplyState, SequenceSchedule (+5 more)

### Community 30 - "Illuminate\View\View"
Cohesion: 0.08
Nodes (7): AnalyticsRecordsController, ChangePasswordController, InvitationSignupController, {closure#1}(), MessageHistoryController, WorkspaceTemplateController, ChangePasswordRequest

### Community 34 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 35 - "User"
Cohesion: 0.13
Nodes (4): User, {closure#1}(), HorizonServiceProvider, AddWorkspaceMember

### Community 37 - "Invitation"
Cohesion: 0.25
Nodes (4): {closure#1}(), PendingInvitationController, Invitation, AcceptInvitation

### Community 38 - "Controller"
Cohesion: 0.09
Nodes (6): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller

### Community 46 - "OutreachWebhookController.php"
Cohesion: 0.13
Nodes (4): OutreachWebhookController, {closure#1}(), WorkspaceInvitationStoreRequest, WebhookSignature

## Knowledge Gaps
- **23 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Exception`, `Illuminate\Contracts\View\View`, `Illuminate\Http\Request`, `CampaignThumbnailController.php`, `Invitation`, `CampaignEditorController.php`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `OutreachWebhookController.php`, `DispatchOutreachFollowups.php`, `EditorAssetController.php`, `Illuminate\View\View`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.098) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07928118393234672 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Exception`, `Illuminate\Contracts\View\View`, `Illuminate\Http\Request`, `User`, `Invitation`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `RegisterController.php`, `OutreachWebhookController.php`, `DispatchOutreachFollowups.php`, `.forRequest`, `Illuminate\View\View`?**
  _High betweenness centrality (0.097) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Exception`, `Illuminate\Http\Request`, `AppServiceProvider.php`, `Invitation`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `RegisterController.php`, `.forRequest`, `Illuminate\View\View`?**
  _High betweenness centrality (0.082) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.05649350649350649 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.06142410015649452 - nodes in this community are weakly interconnected._