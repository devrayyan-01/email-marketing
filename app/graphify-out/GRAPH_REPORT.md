# Graph Report - app  (2026-12-18)

## Corpus Check
- 134 files · ~23,149 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 896 nodes · 1864 edges · 45 communities (23 shown, 22 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 40 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `316d1441`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- ApiTokenController.php
- CampaignWorkbenchController.php
- AppServiceProvider.php
- ManageDelivery.php
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- CampaignWorkbench.php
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
- Illuminate\Foundation\Http\FormRequest
- Illuminate\Http\RedirectResponse
- Illuminate\Support\Facades\DB
- DeliveryPolicy
- Illuminate\Contracts\View\View
- .request
- AddWorkspaceMember
- RedirectIfAuthenticated.php
- Illuminate\Http\Request
- Controller
- Workspace
- Sendportal\Base\Models\Message
- Sendportal\Base\Facades\Sendportal
- SmtpAdapter.php
- RegisterController.php
- InvitationSignupController.php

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

## Communities (45 total, 22 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.10
Nodes (7): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 6 - "WorkspacesRepository"
Cohesion: 0.16
Nodes (5): {closure#1}(), WorkspacesController, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.05
Nodes (9): InstallApplication, UpgradeApplication, SetupController, User, {closure#1}(), HorizonServiceProvider, {closure#1}(), HasSendportalCommandUtilities (+1 more)

### Community 9 - "Closure"
Cohesion: 0.14
Nodes (6): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (14): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+6 more)

### Community 11 - "Invitation"
Cohesion: 0.25
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

### Community 12 - "CampaignWorkbench.php"
Cohesion: 0.24
Nodes (5): CampaignWorkbench, {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 15 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 25 - "Illuminate\View\View"
Cohesion: 0.11
Nodes (4): AnalyticsRecordsController, ChangePasswordController, WorkspaceTemplateController, ChangePasswordRequest

### Community 26 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 27 - "Carbon\CarbonImmutable"
Cohesion: 0.06
Nodes (9): {closure#1}(), DispatchOutreachFollowups, ImportPermissions, Handler, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule (+1 more)

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 29 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.24
Nodes (3): CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 30 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.09
Nodes (8): CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, SubscriberCountryController, {closure#1}(), SubscriptionController

### Community 31 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (6): CampaignThumbnailController, {closure#2}(), {closure#1}(), AudienceCampaignDispatchService, CampaignApprovalGate, RenderCampaignHtml

### Community 37 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (9): AudienceController, {closure#3}(), CampaignEditorController, EditorAssetController, NotificationController, WorkflowStatusController, TrustProxies, Workspace (+1 more)

### Community 38 - "Controller"
Cohesion: 0.07
Nodes (9): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, RecordSelectionController, WorkspaceUsersController (+1 more)

### Community 39 - "Workspace"
Cohesion: 0.15
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.06
Nodes (12): {closure#6}(), {closure#1}(), OneClickController, OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, MessageReference, OutreachSenderContext (+4 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.11
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), InvitationSignupController, PendingInvitationController, AcceptInvitation

## Knowledge Gaps
- **22 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `ApiTokenController.php`, `Illuminate\Http\Request`, `WorkspacesRepository`, `InstallApplication`, `Sendportal\Base\Models\Message`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `InvitationSignupController.php`, `Illuminate\View\View`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.09915966386554621 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `CampaignWorkbenchController.php`, `AddWorkspaceMember`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Controller`, `Invitation`, `RegisterController.php`, `InvitationSignupController.php`, `Illuminate\View\View`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05990338164251208 - nodes in this community are weakly interconnected._
- **Why does `User` connect `InstallApplication` to `AddWorkspaceMember`, `AppServiceProvider.php`, `Controller`, `Workspace`, `Models/Workspace.php`, `WorkspacesRepository`, `Invitation`, `RegisterController.php`, `InvitationSignupController.php`, `Illuminate\View\View`?**
  _High betweenness centrality (0.075) - this node is a cross-community bridge._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.05004389815627744 - nodes in this community are weakly interconnected._
- **Should `Closure` be split into smaller, more focused modules?**
  _Cohesion score 0.14035087719298245 - nodes in this community are weakly interconnected._