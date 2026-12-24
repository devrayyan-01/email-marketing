# Graph Report - app  (2026-12-24)

## Corpus Check
- 177 files · ~37,163 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1323 nodes · 2864 edges · 87 communities (29 shown, 58 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `07f46359`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- LeadRepository
- SubscriberCountryController.php
- Illuminate\View\View
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- LeadCrmController.php
- CampaignToolsController
- RouteServiceProvider
- Illuminate\Foundation\Http\FormRequest
- PublishWorkspaceActivity.php
- Sendportal\Base\Models\Subscriber
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Illuminate\Http\RedirectResponse
- MessageHistoryController.php
- DispatchOutreachFollowups.php
- Illuminate\Support\Facades\DB
- ChangePasswordController.php
- CountryImportController.php
- WorkspaceInvitationStoreRequest
- DeliveryPolicy
- CampaignToolsController.php
- DnsReadiness
- AudienceController.php
- Illuminate\Http\Request
- LeadApiController.php
- User
- Workspace
- LeadCrmController
- MailboxController.php
- Illuminate\Database\Eloquent\Builder
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Invitation
- CampaignReadinessController.php
- AudienceController
- .eligible
- Resources/Workspace.php
- CampaignWorkbench
- TargetedDispatchController.php
- SmtpAdapter
- CampaignEditorController.php
- .request
- ApiTokenController.php
- Sendportal\Base\Models\Message
- NotificationController
- TrustProxies.php
- Exception
- CampaignThumbnailController.php
- AddWorkspaceMember
- CampaignReviewController
- MailboxController
- OperationsController
- OperationsController.php
- InvitationSignupController.php
- Controller
- WorkspaceMailFactory.php
- SubscriptionController.php
- Illuminate\View\View
- DeliveryModeController.php
- ProfileController.php
- AudienceCampaignDispatchService
- HorizonServiceProvider.php
- LoginController
- VerificationController
- ResetPasswordController
- ConversationOutbox.php
- ConversationReplies

## God Nodes (most connected - your core abstractions)
1. `Controller` - 59 edges
2. `Workspace` - 48 edges
3. `User` - 37 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `CampaignToolsController` - 22 edges
7. `AutomationController` - 18 edges
8. `ConversationController` - 18 edges
9. `OutreachController` - 18 edges
10. `LeadCrmController` - 17 edges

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

## Communities (87 total, 58 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.05
Nodes (12): CheckMailboxCredentials, {closure#2}(), ImportPermissions, ReconcileSmtpHandoffs, RemindConversationOwners, WorkspaceReports, InsightsController, DeliverabilityHolds (+4 more)

### Community 4 - "LeadRepository"
Cohesion: 0.24
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.11
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.09
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, MarketingAudit, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.05
Nodes (22): Engagement, {closure#2}(), Kernel, {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}() (+14 more)

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "MessageHistoryController.php"
Cohesion: 0.31
Nodes (3): {closure#1}(), MessageHistoryController, TablePageSize

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 30 - "CountryImportController.php"
Cohesion: 0.14
Nodes (3): {closure#3}(), CountryImportController, AudienceTags

### Community 33 - "CampaignToolsController.php"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#3}(), {closure#4}()

### Community 34 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.14
Nodes (5): AutomationController, CampaignEditorController, EditorAssetController, RecordSelectionController, WorkflowStatusController

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 38 - "User"
Cohesion: 0.12
Nodes (5): PermissionController, WorkspaceUsersController, User, RemoveUserFromWorkspace, WorkspaceAccess

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 43 - "AutomationController.php"
Cohesion: 0.08
Nodes (10): {closure#3}(), Engine, Schedule, Tree, {closure#1}(), ProcessAutomations, {closure#5}(), {closure#6}() (+2 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 46 - "RegisterController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), RegisterController, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 48 - "Invitation"
Cohesion: 0.13
Nodes (4): WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, SendInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 62 - "Sendportal\Base\Models\Message"
Cohesion: 0.06
Nodes (15): {closure#1}(), {closure#2}(), EditorSettingsController, {closure#1}(), OneClickController, OutreachWebhookController, ConversationOutbox, {closure#1}() (+7 more)

### Community 73 - "InvitationSignupController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), InvitationSignupController, PendingInvitationController, AcceptInvitation

### Community 74 - "Controller"
Cohesion: 0.19
Nodes (3): ConfirmPasswordController, ForgotPasswordController, Controller

## Knowledge Gaps
- **58 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Exception`, `AddWorkspaceMember`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `Invitation`, `HorizonServiceProvider.php`, `ChangePasswordController.php`?**
  _High betweenness centrality (0.066) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `EnrollRecipients.php`, `CampaignToolsController`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`, `ChangePasswordController.php`, `CountryImportController.php`, `Illuminate\Http\Request`, `User`, `LeadCrmController`, `RegisterController.php`, `Invitation`, `AudienceController`, `CampaignEditorController.php`, `ApiTokenController.php`, `Sendportal\Base\Models\Message`, `NotificationController`, `Exception`, `CampaignThumbnailController.php`, `CampaignReviewController`, `MailboxController`, `InvitationSignupController.php`, `Illuminate\View\View`, `ProfileController.php`, `LoginController`, `VerificationController`, `ResetPasswordController`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **Should `Carbon\CarbonImmutable` be split into smaller, more focused modules?**
  _Cohesion score 0.05034965034965035 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Exception`, `Illuminate\Contracts\View\View`, `AddWorkspaceMember`, `SubscriberCountryController.php`, `User`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `RegisterController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `Invitation`, `ChangePasswordController.php`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.051) - this node is a cross-community bridge._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10510510510510511 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._