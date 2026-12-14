# Graph Report - app  (2026-12-14)

## Corpus Check
- 120 files · ~18,720 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 775 nodes · 1586 edges · 45 communities (18 shown, 27 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 34 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `f187e223`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- Illuminate\Contracts\View\View
- Illuminate\Http\Request
- AppServiceProvider.php
- Workspace
- CampaignWorkbench.php
- InstallApplication
- AddWorkspaceMember
- Closure
- EnrollRecipients.php
- Illuminate\Http\RedirectResponse
- HorizonServiceProvider.php
- RouteServiceProvider
- Kernel
- DispatchOutreachFollowups.php
- EventServiceProvider.php
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- RecordSelectionController.php
- CampaignReviewController.php
- Illuminate\Http\Request
- ChangePasswordController.php
- OutreachWebhookController.php
- Illuminate\View\View
- CreateWorkspace.php
- WorkspaceInvitationStoreRequest
- InvitationSignupController.php
- ConfirmPasswordController
- User
- Illuminate\Support\Facades\DB
- WorkspacesRepository
- Controller
- Invitation
- Resources/Workspace.php
- LoginController
- VerificationController
- TrustProxies.php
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

## Communities (45 total, 27 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.11
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Illuminate\Contracts\View\View"
Cohesion: 0.06
Nodes (11): ApiTokenController, ProfileController, CampaignWorkbenchController, {closure#1}(), WorkspacesController, ApiTokenStoreRequest, ProfileUpdateRequest, CreateWorkspaceRequest (+3 more)

### Community 3 - "Illuminate\Http\Request"
Cohesion: 0.15
Nodes (5): EditorAssetController, EditorSettingsController, WorkflowStatusController, SwitchWorkspaceController, WorkspaceUsersController

### Community 4 - "AppServiceProvider.php"
Cohesion: 0.05
Nodes (11): {closure#1}(), MessageHistoryController, {closure#1}(), DispatchSubscribedMessage, OutreachSenderContext, SmtpAdapter, AppServiceProvider, {closure#1}() (+3 more)

### Community 6 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.12
Nodes (10): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+2 more)

### Community 15 - "DispatchOutreachFollowups.php"
Cohesion: 0.07
Nodes (9): {closure#1}(), DispatchOutreachFollowups, Handler, {closure#1}(), DispatchWelcomeStep, DnsReadiness, DnsTxtResolver, ReplyState (+1 more)

### Community 27 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (8): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, MessageRateComparison, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 30 - "Illuminate\View\View"
Cohesion: 0.07
Nodes (5): AnalyticsRecordsController, AudienceController, WorkspaceTemplateController, AudienceCampaignDispatchService, SegmentMembership

### Community 31 - "CreateWorkspace.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), {closure#1}(), CreateWorkspace

### Community 33 - "InvitationSignupController.php"
Cohesion: 0.22
Nodes (4): {closure#1}(), InvitationSignupController, PendingInvitationController, AcceptInvitation

### Community 36 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (7): CampaignThumbnailController, CountryImportController, CampaignEditorController, {closure#1}(), {closure#1}(), CampaignApprovalGate, RenderCampaignHtml

### Community 38 - "Controller"
Cohesion: 0.21
Nodes (3): ForgotPasswordController, ResetPasswordController, Controller

### Community 39 - "Invitation"
Cohesion: 0.07
Nodes (7): SetupController, WorkspaceInvitationsController, ApiToken, Invitation, {closure#3}(), {closure#1}(), SendInvitation

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

## Knowledge Gaps
- **27 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `WorkspaceInvitationStoreRequest`, `Illuminate\Contracts\View\View`, `User`, `Illuminate\Http\Request`, `WorkspacesRepository`, `InvitationSignupController.php`, `InstallApplication`, `Invitation`, `AddWorkspaceMember`, `RegisterController.php`, `Illuminate\Http\Request`, `ChangePasswordController.php`, `CreateWorkspace.php`?**
  _High betweenness centrality (0.101) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10588235294117647 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `InvitationSignupController.php`, `Illuminate\Contracts\View\View`, `ConfirmPasswordController`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\Request`, `Invitation`, `LoginController`, `VerificationController`, `Illuminate\Http\RedirectResponse`, `EnrollRecipients.php`, `RegisterController.php`, `RecordSelectionController.php`, `CampaignReviewController.php`, `Illuminate\Http\Request`, `ChangePasswordController.php`, `OutreachWebhookController.php`, `Illuminate\View\View`?**
  _High betweenness centrality (0.100) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05333333333333334 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `InvitationSignupController.php`, `Illuminate\Http\Request`, `AppServiceProvider.php`, `Workspace`, `WorkspacesRepository`, `Invitation`, `InstallApplication`, `AddWorkspaceMember`, `HorizonServiceProvider.php`, `RegisterController.php`, `ChangePasswordController.php`, `CreateWorkspace.php`?**
  _High betweenness centrality (0.086) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.06448979591836734 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.14736842105263157 - nodes in this community are weakly interconnected._