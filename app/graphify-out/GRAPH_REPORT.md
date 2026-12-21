# Graph Report - app  (2026-12-21)

## Corpus Check
- 139 files · ~24,048 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 932 nodes · 1952 edges · 46 communities (22 shown, 24 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 40 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `654324b3`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- CountryImportController.php
- Setup.php
- PublishWorkspaceActivity.php
- Illuminate\Contracts\View\View
- AppServiceProvider.php
- ManageDelivery.php
- WorkspacesRepository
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
- Illuminate\Http\RedirectResponse
- WorkspaceActivityController.php
- Carbon\CarbonImmutable
- Illuminate\Support\ServiceProvider
- Illuminate\Foundation\Http\FormRequest
- User
- Illuminate\Support\Facades\DB
- DeliveryPolicy
- DispatchOutreachFollowups.php
- Handler
- WorkspaceAnalytics.php
- MessageRateComparison.php
- Illuminate\Http\Request
- Controller
- Workspace
- Sendportal\Base\Models\Message
- DeliveryModeController.php
- SmtpAdapter.php
- RegisterController.php
- Exception
- InvitationSignupController.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 52 edges
2. `Workspace` - 48 edges
3. `User` - 34 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `OutreachController` - 18 edges
7. `AudienceController` - 17 edges
8. `DeliveryPolicy` - 14 edges
9. `NotificationFeed` - 13 edges
10. `HasWorkspaces` - 13 edges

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

## Communities (46 total, 24 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.11
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.06
Nodes (14): ProfileController, CampaignWorkbenchController, {closure#1}(), ProfileUpdateRequest, CreateNewsletterMessages, NewsletterAudience, CampaignWorkbench, {closure#1}() (+6 more)

### Community 6 - "WorkspacesRepository"
Cohesion: 0.14
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.08
Nodes (8): WorkspaceTemplateController, ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (15): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+7 more)

### Community 11 - "Invitation"
Cohesion: 0.20
Nodes (3): WorkspaceInvitationsController, OwnsCurrentWorkspace, SendInvitation

### Community 15 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 16 - "EventServiceProvider.php"
Cohesion: 0.10
Nodes (4): CountryImportController, {closure#1}(), EventServiceProvider, LeadQualification

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.10
Nodes (8): CampaignReviewController, EditorSettingsController, {closure#1}(), MessageHistoryController, OutreachController, {closure#1}(), SubscriptionController, EnrollRecipients

### Community 26 - "WorkspaceActivityController.php"
Cohesion: 0.23
Nodes (4): {closure#2}(), WorkspaceActivityController, WorkspaceActivity, WorkspaceAnalytics

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 29 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.07
Nodes (9): ApiTokenController, ChangePasswordController, WorkspacesController, ApiTokenStoreRequest, ChangePasswordRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest (+1 more)

### Community 30 - "User"
Cohesion: 0.18
Nodes (3): User, {closure#1}(), HorizonServiceProvider

### Community 31 - "Illuminate\Support\Facades\DB"
Cohesion: 0.06
Nodes (7): CampaignThumbnailController, CampaignEditorController, {closure#2}(), {closure#1}(), AudienceCampaignDispatchService, CampaignApprovalGate, RenderCampaignHtml

### Community 37 - "Illuminate\Http\Request"
Cohesion: 0.05
Nodes (11): AnalyticsRecordsController, AudienceController, {closure#3}(), EditorAssetController, NotificationController, OutreachWebhookController, WorkflowStatusController, TrustProxies (+3 more)

### Community 38 - "Controller"
Cohesion: 0.07
Nodes (9): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, RecordSelectionController, WorkspaceUsersController (+1 more)

### Community 39 - "Workspace"
Cohesion: 0.13
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.07
Nodes (10): {closure#6}(), {closure#1}(), OneClickController, {closure#1}(), DispatchSubscribedMessage, MessageReference, OutreachSenderContext, Permission (+2 more)

### Community 46 - "RegisterController.php"
Cohesion: 0.12
Nodes (5): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest, ValidInvitation, ChecksInvitations

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), InvitationSignupController, PendingInvitationController, Invitation, AcceptInvitation

## Knowledge Gaps
- **24 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Setup.php`, `Illuminate\Contracts\View\View`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Controller`, `Invitation`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.1092436974789916 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `Illuminate\Http\Request`, `EnrollRecipients.php`, `Invitation`, `RegisterController.php`, `EventServiceProvider.php`, `Exception`, `InvitationSignupController.php`, `Illuminate\Http\RedirectResponse`, `WorkspaceActivityController.php`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Support\Facades\DB`?**
  _High betweenness centrality (0.084) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05411764705882353 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `AppServiceProvider.php`, `Controller`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `WorkspacesRepository`, `Invitation`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.072) - this node is a cross-community bridge._
- **Should `Illuminate\Contracts\View\View` be split into smaller, more focused modules?**
  _Cohesion score 0.0576271186440678 - nodes in this community are weakly interconnected._
- **Should `WorkspacesRepository` be split into smaller, more focused modules?**
  _Cohesion score 0.1437908496732026 - nodes in this community are weakly interconnected._