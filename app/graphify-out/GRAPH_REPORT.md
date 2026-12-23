# Graph Report - app  (2026-12-23)

## Corpus Check
- 176 files · ~36,698 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1317 nodes · 2851 edges · 85 communities (33 shown, 52 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 44 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4c88b126`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- LeadRepository
- SubscriberCountryController.php
- AudienceController.php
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
- Controller
- WorkspacesRepository
- WorkspaceInvitationStoreRequest
- DeliveryPolicy
- CampaignToolsController.php
- DnsReadiness
- .handle
- Illuminate\Http\Request
- LeadApiController.php
- PermissionController.php
- Workspace
- LeadCrmController
- MailboxController.php
- Illuminate\Database\Eloquent\Builder
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Exception
- CampaignReadinessController.php
- Exception
- .eligible
- Resources/Workspace.php
- CampaignWorkbench
- TargetedDispatchController.php
- Illuminate\Support\Facades\Validator
- CampaignEditorController.php
- .request
- OutreachWebhookController.php
- ApiTokenController.php
- Sendportal\Base\Models\Message
- WorkspaceUsersController.php
- NotificationController
- TrustProxies.php
- EditorAssetController
- CampaignThumbnailController
- User
- HorizonServiceProvider.php
- MailboxController
- OperationsController
- OperationsController.php
- ConfirmPasswordController
- WorkspaceMailFactory.php
- SubscriptionController.php
- LoginController
- VerificationController
- ResetPasswordController
- AudienceCampaignDispatchService
- RedirectIfAuthenticated.php
- Sendportal\Base\Facades\Sendportal
- ConversationReplies

## God Nodes (most connected - your core abstractions)
1. `Controller` - 59 edges
2. `Workspace` - 48 edges
3. `User` - 37 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `CampaignToolsController` - 22 edges
7. `ConversationController` - 18 edges
8. `OutreachController` - 18 edges
9. `AutomationController` - 17 edges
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

## Communities (85 total, 52 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.05
Nodes (12): CheckMailboxCredentials, {closure#2}(), ImportPermissions, ReconcileSmtpHandoffs, RemindConversationOwners, WorkspaceReports, InsightsController, DeliverabilityHolds (+4 more)

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.20
Nodes (3): ProfileController, CampaignWorkbenchController, {closure#1}()

### Community 4 - "LeadRepository"
Cohesion: 0.24
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 6 - "AudienceController.php"
Cohesion: 0.06
Nodes (7): AnalyticsRecordsController, AudienceController, {closure#3}(), {closure#6}(), WorkspaceTemplateController, AudienceTags, SegmentMembership

### Community 7 - "InstallApplication"
Cohesion: 0.11
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.13
Nodes (6): ConfiguredProviderWebhook, LocaleMiddleware, MarketingAudit, OwnsRequestedWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.12
Nodes (5): WorkspacesController, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "MessageHistoryController.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), MessageHistoryController, TablePageSize

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 29 - "Controller"
Cohesion: 0.26
Nodes (3): ForgotPasswordController, Controller, RecordSelectionController

### Community 30 - "WorkspacesRepository"
Cohesion: 0.16
Nodes (5): {closure#1}(), RegisterController, WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 32 - "DeliveryPolicy"
Cohesion: 0.21
Nodes (3): DeliveryModeController, DeliveryPolicy, {closure#7}()

### Community 33 - "CampaignToolsController.php"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#3}(), {closure#4}()

### Community 34 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 35 - ".handle"
Cohesion: 0.21
Nodes (3): WorkspaceInvitationsController, OwnsCurrentWorkspace, SendInvitation

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.20
Nodes (3): AutomationController, CampaignEditorController, WorkflowStatusController

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 39 - "Workspace"
Cohesion: 0.15
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.26
Nodes (8): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}()

### Community 43 - "AutomationController.php"
Cohesion: 0.05
Nodes (13): Engagement, {closure#3}(), Engine, Schedule, Tree, {closure#1}(), ProcessAutomations, {closure#2}() (+5 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.23
Nodes (3): {closure#1}(), {closure#1}(), CampaignApprovalGate

### Community 48 - "Exception"
Cohesion: 0.18
Nodes (3): PendingInvitationController, Invitation, AcceptInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 60 - "OutreachWebhookController.php"
Cohesion: 0.19
Nodes (3): EditorSettingsController, OutreachWebhookController, WebhookSignature

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 62 - "Sendportal\Base\Models\Message"
Cohesion: 0.05
Nodes (15): {closure#1}(), {closure#2}(), {closure#1}(), OneClickController, ConversationOutbox, {closure#1}(), DispatchSubscribedMessage, GuardedSmtpTransport (+7 more)

### Community 68 - "User"
Cohesion: 0.11
Nodes (4): {closure#1}(), InvitationSignupController, User, AddWorkspaceMember

## Knowledge Gaps
- **52 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `ConversationController`, `Illuminate\Contracts\View\View`, `AudienceController.php`, `EnrollRecipients.php`, `CampaignToolsController`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`, `WorkspacesRepository`, `.handle`, `Illuminate\Http\Request`, `PermissionController.php`, `LeadCrmController`, `Exception`, `Exception`, `Illuminate\Support\Facades\Validator`, `CampaignEditorController.php`, `.request`, `OutreachWebhookController.php`, `ApiTokenController.php`, `Sendportal\Base\Models\Message`, `WorkspaceUsersController.php`, `NotificationController`, `EditorAssetController`, `CampaignThumbnailController`, `User`, `MailboxController`, `ConfirmPasswordController`, `LoginController`, `VerificationController`, `ResetPasswordController`, `EditorSettingsController.php`?**
  _High betweenness centrality (0.083) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Contracts\View\View`, `User`, `SubscriberCountryController.php`, `.handle`, `InstallApplication`, `Models/Workspace.php`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Exception`, `Exception`, `WorkspaceUsersController.php`, `WorkspacesRepository`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Should `Carbon\CarbonImmutable` be split into smaller, more focused modules?**
  _Cohesion score 0.05034965034965035 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `.handle`, `HorizonServiceProvider.php`, `PermissionController.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `AppServiceProvider.php`, `Exception`, `Exception`, `WorkspacesRepository`, `WorkspaceUsersController.php`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08181818181818182 - nodes in this community are weakly interconnected._
- **Should `AudienceController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.056107539450613676 - nodes in this community are weakly interconnected._