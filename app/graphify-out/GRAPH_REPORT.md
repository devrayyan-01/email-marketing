# Graph Report - app  (2026-12-18)

## Corpus Check
- 138 files · ~23,892 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 924 nodes · 1929 edges · 55 communities (24 shown, 31 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 40 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `cf5440d5`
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
- User
- Sendportal\Base\Models\Campaign
- DeliveryPolicy
- Illuminate\Contracts\View\View
- .request
- Illuminate\Support\Facades\DB
- SegmentMembership.php
- Illuminate\Http\Request
- Controller
- Workspace
- Sendportal\Base\Models\Message
- CampaignEditorController.php
- AudienceController.php
- WorkspaceInvitationStoreRequest
- SmtpAdapter.php
- RegisterController.php
- HorizonServiceProvider.php
- CampaignThumbnailController
- SendInvitation.php
- CampaignWorkbench
- InvitationSignupController.php
- RecordSelectionController.php
- Resources/Workspace.php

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

## Communities (55 total, 31 thin omitted)

### Community 0 - "CountryImportController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 6 - "WorkspacesRepository"
Cohesion: 0.12
Nodes (6): {closure#1}(), SetupController, WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.13
Nodes (6): ConfiguredProviderWebhook, LocaleMiddleware, OwnsRequestedWorkspace, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.09
Nodes (13): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+5 more)

### Community 11 - "Invitation"
Cohesion: 0.13
Nodes (4): WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 12 - "CampaignWorkbench.php"
Cohesion: 0.26
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), LeadRepository

### Community 15 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 16 - "EventServiceProvider.php"
Cohesion: 0.21
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 25 - "Illuminate\View\View"
Cohesion: 0.09
Nodes (6): AnalyticsRecordsController, ChangePasswordController, {closure#1}(), MessageHistoryController, WorkspaceTemplateController, ChangePasswordRequest

### Community 26 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 27 - "Carbon\CarbonImmutable"
Cohesion: 0.07
Nodes (8): {closure#1}(), DispatchOutreachFollowups, ImportPermissions, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule, MessageRateComparison

### Community 28 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 29 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 30 - "User"
Cohesion: 0.15
Nodes (3): WorkspaceUsersController, User, RemoveUserFromWorkspace

### Community 31 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.27
Nodes (3): {closure#1}(), AudienceCampaignDispatchService, CampaignApprovalGate

### Community 37 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (14): AudienceController, DeliveryModeController, CampaignReviewController, EditorAssetController, EditorSettingsController, NotificationController, OutreachController, {closure#1}() (+6 more)

### Community 38 - "Controller"
Cohesion: 0.09
Nodes (6): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller

### Community 40 - "Sendportal\Base\Models\Message"
Cohesion: 0.07
Nodes (11): {closure#6}(), {closure#1}(), OutreachWebhookController, {closure#1}(), DispatchSubscribedMessage, MessageReference, OutreachSenderContext, Permission (+3 more)

### Community 41 - "CampaignEditorController.php"
Cohesion: 0.27
Nodes (3): CampaignEditorController, {closure#2}(), RenderCampaignHtml

### Community 46 - "RegisterController.php"
Cohesion: 0.16
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.11
Nodes (5): {closure#1}(), InvitationSignupController, PendingInvitationController, RedirectIfAuthenticated, AcceptInvitation

## Knowledge Gaps
- **31 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `CountryImportController.php`, `Setup.php`, `CampaignWorkbenchController.php`, `Illuminate\Http\Request`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `WorkspaceInvitationStoreRequest`, `RegisterController.php`, `SendInvitation.php`, `InvitationSignupController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `User`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Should `CountryImportController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.07878787878787878 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `Illuminate\Contracts\View\View`, `ApiTokenController.php`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\Request`, `WorkspacesRepository`, `Sendportal\Base\Models\Message`, `CampaignEditorController.php`, `EnrollRecipients.php`, `Illuminate\Validation\ValidationException`, `Invitation`, `RegisterController.php`, `CampaignThumbnailController`, `InvitationSignupController.php`, `RecordSelectionController.php`, `Illuminate\View\View`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `User`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05279034690799397 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `AppServiceProvider.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `Invitation`, `RegisterController.php`, `HorizonServiceProvider.php`, `SendInvitation.php`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.073) - this node is a cross-community bridge._
- **Should `WorkspacesRepository` be split into smaller, more focused modules?**
  _Cohesion score 0.12380952380952381 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1092436974789916 - nodes in this community are weakly interconnected._